<?php
/**
 * Email checks: a log of every email the site sends (recipients masked, no message text), an alert
 * when emails keep failing, DNS checks of the sending domain (SPF, DMARC, DKIM, MX), the SMTP plugin
 * in use and a test email. It also owns the Transara › Checks screen that the form and journey checks
 * add their tabs to (filter trp_checks_tabs, action trp_checks_page).
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Email checks.
 */
class TRP_Email {

	const PAGE       = 'transara-checks';
	const DB_VERSION = '1';
	const DNS        = 'trp_email_dns';
	const TEST       = 'trp_email_test';
	const LAST_ALERT = 'trp_email_last_alert';
	const KEEP_DAYS  = 30;

	/**
	 * Row of the email being sent now.
	 *
	 * @var int
	 */
	private static $row = 0;

	/**
	 * Last error from wp_mail_failed in this request.
	 *
	 * @var string
	 */
	private static $last_error = '';

	/**
	 * Sending our own failure alert right now.
	 *
	 * @var bool
	 */
	private static $alerting = false;

	/**
	 * Why the next email is held back (set by tests that stop real emails).
	 *
	 * @var string
	 */
	private static $hold = '';

	/**
	 * Hook up.
	 */
	public static function init() {
		// Settings read before Pro added its fields were cached without them: read them again.
		add_action( 'init', array( 'Transara_Settings', 'flush' ), 0 );
		add_action( 'init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'init', array( __CLASS__, 'schedule_events' ) );
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'transara_admin_pages', array( __CLASS__, 'register' ) );
		add_filter( 'trp_checks_tabs', array( __CLASS__, 'tab' ), 5 );
		add_action( 'trp_checks_page', array( __CLASS__, 'render' ) );
		add_filter( 'wp_mail', array( __CLASS__, 'on_mail' ), PHP_INT_MAX );
		add_filter( 'pre_wp_mail', array( __CLASS__, 'skip_for_alert' ), PHP_INT_MAX - 1 );
		add_filter( 'pre_wp_mail', array( __CLASS__, 'on_pre' ), PHP_INT_MAX );
		add_action( 'wp_mail_succeeded', array( __CLASS__, 'on_success' ) );
		add_action( 'wp_mail_failed', array( __CLASS__, 'on_failed' ) );
		add_action( 'trp_email_daily', array( __CLASS__, 'daily' ) );
		add_filter( 'transara_health_results', array( __CLASS__, 'health' ) );
		add_action( 'admin_post_trp_email_test', array( __CLASS__, 'handle_test' ) );
		add_action( 'admin_post_trp_email_dns', array( __CLASS__, 'handle_dns' ) );
	}

	/**
	 * Clear scheduled tasks.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'trp_email_daily' );
	}

	/**
	 * Remove everything.
	 */
	public static function uninstall() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing our own table on uninstall.
		foreach ( array( 'trp_email_db', self::DNS, self::TEST, self::LAST_ALERT ) as $option ) {
			delete_option( $option );
		}
		delete_transient( 'trp_email_alerted' );
		wp_clear_scheduled_hook( 'trp_email_daily' );
		self::remove_settings( array( 'trp_email_log', 'trp_email_alert_failures', 'trp_email_dns_alert' ) );
	}

	/**
	 * Remove some keys from Transara's settings option.
	 *
	 * @param string[] $keys Keys.
	 */
	public static function remove_settings( $keys ) {
		$saved = get_option( 'transara_settings' );
		if ( is_array( $saved ) ) {
			update_option( 'transara_settings', array_diff_key( $saved, array_flip( $keys ) ) );
		}
	}

	/**
	 * Log table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'trp_mail';
	}

	/**
	 * Create the table when needed.
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION === get_option( 'trp_email_db' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				time int(10) unsigned NOT NULL DEFAULT 0,
				recipients varchar(255) NOT NULL DEFAULT '',
				subject varchar(255) NOT NULL DEFAULT '',
				status varchar(20) NOT NULL DEFAULT '',
				error varchar(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY time (time),
				KEY status (status)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'trp_email_db', self::DB_VERSION );
	}

	/**
	 * Background events.
	 */
	public static function schedule_events() {
		if ( ! wp_next_scheduled( 'trp_email_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'trp_email_daily' );
		}
	}

	/**
	 * Settings (shown on Checks › Email).
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		$schema['trp_email'] = array(
			'title'    => __( 'Email', 'transara-pro' ),
			'sections' => array(
				'trp_email' => array(
					'title'       => __( 'Email checks', 'transara-pro' ),
					'description' => __( 'Contact forms, orders and password resets all depend on email. Transara keeps a short log and tells you when sending breaks.', 'transara-pro' ),
					'fields'      => array(
						'trp_email_log'            => array(
							'type'        => 'checkbox',
							'label'       => __( 'Keep a log of the emails your site sends', 'transara-pro' ),
							'description' => __( 'Only the time, the subject, whether it worked and a masked address (j***@example.com) are kept, for 30 days. Never the message itself.', 'transara-pro' ),
							'default'     => 1,
						),
						'trp_email_alert_failures' => array(
							'type'    => 'number',
							'label'   => __( 'Alert when emails fail', 'transara-pro' ),
							'unit'    => __( 'failures within an hour (0 = off)', 'transara-pro' ),
							'min'     => 0,
							'max'     => 100,
							'default' => 3,
						),
						'trp_email_dns_alert'      => array(
							'type'        => 'checkbox',
							'label'       => __( 'Alert when the SPF or DMARC record of your domain disappears', 'transara-pro' ),
							'description' => __( 'Checked once a day. Without them, your emails are much more likely to land in spam.', 'transara-pro' ),
							'default'     => 1,
						),
					),
				),
			),
		);
		return $schema;
	}

	/*
	 * The Checks screen (shared with the form and journey checks).
	 */

	/**
	 * Add the Checks page.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function register( $pages ) {
		$pages[ self::PAGE ] = array( __( 'Checks', 'transara-pro' ), array( __CLASS__, 'page' ) );
		return $pages;
	}

	/**
	 * Our tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['email'] = __( 'Email', 'transara-pro' );
		return $tabs;
	}

	/**
	 * Tabs of the Checks page.
	 *
	 * @return array key => title.
	 */
	public static function tabs() {
		/**
		 * Tabs of Transara › Checks.
		 *
		 * @param array $tabs key => title.
		 */
		return (array) apply_filters( 'trp_checks_tabs', array() );
	}

	/**
	 * Address of a tab.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args More arguments.
	 * @return string
	 */
	public static function url( $tab, $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page' => self::PAGE,
					'tab'  => $tab,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the tab to show.
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = (string) key( $tabs );
		}
		Transara_Admin::header( self::PAGE );
		echo '<ul class="subsubsub" style="float:none;margin:8px 0 12px">';
		$i = 0;
		foreach ( $tabs as $key => $title ) {
			echo '<li>' . ( $i++ ? ' | ' : '' ) . '<a href="' . esc_url( self::url( $key ) ) . '"' . ( $key === $tab ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $title ) . '</a></li>';
		}
		echo '</ul>';
		/**
		 * Show a tab of Transara › Checks.
		 *
		 * @param string $tab Tab.
		 */
		do_action( 'trp_checks_page', $tab );
		Transara_Admin::footer();
	}

	/**
	 * A status pill.
	 *
	 * @param string $status ok, warn, bad or info.
	 * @param string $text   Text (default: the status name).
	 * @return string
	 */
	public static function pill( $status, $text = '' ) {
		$names = array(
			'ok'   => __( 'Pass', 'transara-pro' ),
			'warn' => __( 'Warning', 'transara-pro' ),
			'bad'  => __( 'Fail', 'transara-pro' ),
			'info' => __( 'Unknown', 'transara-pro' ),
		);
		if ( '' === $text ) {
			$text = isset( $names[ $status ] ) ? $names[ $status ] : $status;
		}
		return '<span class="transara-pill is-' . esc_attr( $status ) . '">' . esc_html( $text ) . '</span>';
	}

	/*
	 * The log.
	 */

	/**
	 * Mask email addresses: john@example.com → j***@example.com.
	 *
	 * @param string|string[] $to Recipients.
	 * @return string
	 */
	public static function mask( $to ) {
		$to  = is_array( $to ) ? implode( ',', $to ) : (string) $to;
		$out = array();
		if ( preg_match_all( '/([^\s<>",;:@]+)@([A-Za-z0-9.\-]+\.[A-Za-z]{2,})/', $to, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $e ) {
				$out[] = mb_substr( $e[1], 0, 1 ) . '***@' . strtolower( $e[2] );
			}
		}
		return mb_substr( implode( ', ', array_unique( $out ) ), 0, 250 );
	}

	/**
	 * Whether to log.
	 *
	 * @return bool
	 */
	private static function logging() {
		return Transara_Settings::on( 'trp_email_log' ) && self::DB_VERSION === get_option( 'trp_email_db' );
	}

	/**
	 * An email is about to be sent (last wp_mail filter): log it as pending.
	 *
	 * @param array $atts to, subject, message, headers, attachments.
	 * @return array
	 */
	public static function on_mail( $atts ) {
		self::$row = 0;
		if ( ! self::logging() || ! is_array( $atts ) ) {
			return $atts;
		}
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			self::table(),
			array(
				'time'       => time(),
				'recipients' => self::mask( isset( $atts['to'] ) ? $atts['to'] : '' ),
				'subject'    => mb_substr( sanitize_text_field( isset( $atts['subject'] ) ? (string) $atts['subject'] : '' ), 0, 190 ),
				'status'     => 'pending',
			)
		);
		self::$row = (int) $wpdb->insert_id;
		return $atts;
	}

	/**
	 * Set the outcome of the current email.
	 *
	 * @param string $status sent, failed, skipped or test.
	 * @param string $error  Error or note.
	 */
	private static function finish( $status, $error = '' ) {
		if ( ! self::$row ) {
			return;
		}
		global $wpdb;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			self::table(),
			array(
				'status' => $status,
				'error'  => mb_substr( wp_strip_all_tags( $error ), 0, 250 ),
			),
			array( 'id' => self::$row )
		);
		self::$row = 0;
	}

	/**
	 * Hold the next emails back (used by the form tests, which must not email anyone).
	 *
	 * @param string $note Why, shown in the log ('' to stop holding).
	 */
	public static function hold( $note ) {
		self::$hold = (string) $note;
	}

	/**
	 * While our own failure alert is sent and a webhook is set, don't try email again.
	 *
	 * @param null|bool $short Short-circuit value.
	 * @return null|bool
	 */
	public static function skip_for_alert( $short ) {
		if ( self::$alerting && '' !== (string) Transara_Settings::get( 'alert_webhook' ) ) {
			return false;
		}
		return $short;
	}

	/**
	 * Another plugin (or a test) answered for wp_mail.
	 *
	 * @param null|bool $short Short-circuit value.
	 * @return null|bool
	 */
	public static function on_pre( $short ) {
		if ( null === $short ) {
			return $short;
		}
		if ( '' !== self::$hold ) {
			self::finish( 'test', self::$hold );
		} elseif ( self::$alerting && false === $short ) {
			self::finish( 'skipped', __( 'Email is failing, so this alert went to the webhook only.', 'transara-pro' ) );
		} else {
			self::finish( $short ? 'sent' : 'failed', $short ? __( 'Sent by another plugin.', 'transara-pro' ) : __( 'Stopped or failed in another plugin.', 'transara-pro' ) );
		}
		return $short;
	}

	/**
	 * Sent.
	 */
	public static function on_success() {
		self::finish( 'sent' );
	}

	/**
	 * Failed.
	 *
	 * @param WP_Error $error Error.
	 */
	public static function on_failed( $error ) {
		$msg              = is_wp_error( $error ) ? $error->get_error_message() : __( 'Unknown error', 'transara-pro' );
		self::$last_error = $msg;
		if ( ! self::$row && self::logging() && is_wp_error( $error ) ) {
			// wp_mail was replaced by a plugin that skipped the wp_mail filter: log from the error.
			$data = (array) $error->get_error_data();
			global $wpdb;
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
				self::table(),
				array(
					'time'       => time(),
					'recipients' => self::mask( isset( $data['to'] ) ? $data['to'] : '' ),
					'subject'    => mb_substr( sanitize_text_field( isset( $data['subject'] ) ? (string) $data['subject'] : '' ), 0, 190 ),
					'status'     => 'pending',
				)
			);
			self::$row = (int) $wpdb->insert_id;
		}
		self::finish( 'failed', $msg );
		self::maybe_alert();
	}

	/**
	 * Emails by status since a time.
	 *
	 * @param int $since Unix time.
	 * @return array status => count.
	 */
	public static function counts( $since ) {
		if ( self::DB_VERSION !== get_option( 'trp_email_db' ) ) {
			return array();
		}
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS n FROM %i WHERE time >= %d GROUP BY status', self::table(), $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table, live counts.
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r->status ] = (int) $r->n;
		}
		return $out;
	}

	/**
	 * The last failure.
	 *
	 * @return object|null
	 */
	private static function last_failure() {
		if ( self::DB_VERSION !== get_option( 'trp_email_db' ) ) {
			return null;
		}
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE status = %s ORDER BY id DESC LIMIT 1', self::table(), 'failed' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Alert when too many emails failed within an hour (at most once an hour).
	 */
	private static function maybe_alert() {
		$limit = (int) Transara_Settings::get( 'trp_email_alert_failures' );
		if ( self::$alerting || $limit < 1 || get_transient( 'trp_email_alerted' ) ) {
			return;
		}
		$counts = self::counts( time() - HOUR_IN_SECONDS );
		$failed = isset( $counts['failed'] ) ? $counts['failed'] : 0;
		if ( $failed < $limit ) {
			return;
		}
		set_transient( 'trp_email_alerted', 1, HOUR_IN_SECONDS );
		$hook  = '' !== (string) Transara_Settings::get( 'alert_webhook' );
		$lines = array(
			/* translators: %d: number of emails */
			sprintf( _n( '%d email from your site failed to send in the last hour.', '%d emails from your site failed to send in the last hour.', $failed, 'transara-pro' ), $failed ),
			/* translators: %s: error */
			sprintf( __( 'Last error: %s', 'transara-pro' ), '' !== self::$last_error ? self::$last_error : __( 'Unknown', 'transara-pro' ) ),
			__( 'Contact form messages, order emails and password resets may not arrive. Check your SMTP plugin settings, or ask your host whether outgoing email works.', 'transara-pro' ),
		);
		if ( $hook ) {
			$lines[] = __( 'This alert was sent to your webhook only, because email from the site is failing.', 'transara-pro' );
		}
		self::$alerting = true;
		$sent           = Transara_Alerts::send(
			'email_failing',
			/* translators: %s: site name */
			sprintf( __( 'Emails are failing on %s', 'transara-pro' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			$lines,
			array(
				'failed_last_hour' => $failed,
				'last_error'       => self::$last_error,
			),
			true
		);
		self::$alerting = false;
		update_option(
			self::LAST_ALERT,
			array(
				'time'   => time(),
				'failed' => $failed,
				'sent'   => (bool) $sent,
			),
			false
		);
	}

	/*
	 * DNS.
	 */

	/**
	 * The domain the site sends email from.
	 *
	 * @return string
	 */
	public static function domain() {
		$host = strtolower( (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
		if ( 'www.' === substr( $host, 0, 4 ) ) {
			$host = substr( $host, 4 );
		}
		$from   = (string) apply_filters( 'wp_mail_from', 'wordpress@' . $host ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter: the address SMTP plugins set.
		$domain = false !== strpos( $from, '@' ) ? strtolower( substr( strrchr( $from, '@' ), 1 ) ) : '';
		if ( '' === $domain || filter_var( $domain, FILTER_VALIDATE_IP ) || false === strpos( $domain, '.' ) || 'localhost' === $domain ) {
			$admin  = (string) get_option( 'admin_email' );
			$domain = false !== strpos( $admin, '@' ) ? strtolower( substr( strrchr( $admin, '@' ), 1 ) ) : '';
		}
		/**
		 * The domain whose SPF, DMARC, DKIM and MX records are checked.
		 *
		 * @param string $domain Domain.
		 */
		return (string) apply_filters( 'trp_email_domain', $domain );
	}

	/**
	 * DNS records of a type (empty array when there are none or the lookup failed).
	 *
	 * @param string $host Host.
	 * @param int    $type DNS_* constant.
	 * @return array
	 */
	private static function records( $host, $type ) {
		if ( ! function_exists( 'dns_get_record' ) ) {
			return array();
		}
		$r = @dns_get_record( $host, $type ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Warns on every failed lookup.
		return is_array( $r ) ? $r : array();
	}

	/**
	 * TXT records as strings.
	 *
	 * @param string $host Host.
	 * @return string[]
	 */
	private static function txt( $host ) {
		$out = array();
		foreach ( self::records( $host, DNS_TXT ) as $r ) {
			if ( isset( $r['entries'] ) && is_array( $r['entries'] ) ) {
				$out[] = implode( '', $r['entries'] );
			} elseif ( isset( $r['txt'] ) ) {
				$out[] = (string) $r['txt'];
			}
		}
		return $out;
	}

	/**
	 * Whether DNS lookups work from this server for this domain (a real domain has name servers,
	 * here or on its parent domain).
	 *
	 * @param string $domain Domain.
	 * @return bool
	 */
	private static function resolver_works( $domain ) {
		$labels = explode( '.', $domain );
		$n      = count( $labels );
		while ( $n >= 2 ) {
			$name = implode( '.', $labels );
			if ( self::records( $name, DNS_NS ) || self::records( $name, DNS_SOA ) ) {
				return true;
			}
			array_shift( $labels );
			--$n;
		}
		return (bool) self::records( $domain, DNS_A );
	}

	/**
	 * DKIM selectors to try (we can't know the real one).
	 *
	 * @return string[]
	 */
	public static function selectors() {
		/**
		 * DKIM selectors to look for.
		 *
		 * @param string[] $selectors Selectors.
		 */
		return (array) apply_filters( 'trp_email_dkim_selectors', array( 'default', 'google', 'k1', 'k2', 'selector1', 'selector2', 's1', 's2', 'mail', 'dkim', 'smtp', 'mandrill', 'mxvault', 'hostingermail1', 'hostingermail2', 'hostingermail3' ) );
	}

	/**
	 * Check the domain's records.
	 *
	 * @param string $domain Domain ('' = the sending domain).
	 * @return array
	 */
	public static function check_dns( $domain = '' ) {
		$domain = '' !== $domain ? $domain : self::domain();
		$out    = array(
			'time'        => time(),
			'domain'      => $domain,
			'resolver_ok' => false,
			'spf'         => '',
			'dmarc'       => '',
			'policy'      => '',
			'dkim'        => array(),
			'mx'          => array(),
			'checks'      => array(),
		);
		if ( '' === $domain ) {
			$out['checks']['domain'] = array( 'info', __( 'Sending domain', 'transara-pro' ), __( 'Transara could not work out which domain your emails are sent from.', 'transara-pro' ), '' );
			return $out;
		}
		if ( ! function_exists( 'dns_get_record' ) || ! self::resolver_works( $domain ) ) {
			$out['checks']['domain'] = array( 'info', __( 'DNS lookup', 'transara-pro' ), sprintf( /* translators: %s: domain */ __( 'This server could not look up the DNS records of %s. The checks will try again tomorrow.', 'transara-pro' ), $domain ), __( 'If this keeps happening, your host may block DNS lookups from PHP.', 'transara-pro' ) );
			return $out;
		}
		$out['resolver_ok'] = true;

		// MX.
		$mx = array();
		foreach ( self::records( $domain, DNS_MX ) as $r ) {
			if ( ! empty( $r['target'] ) ) {
				$mx[ (string) $r['target'] ] = isset( $r['pri'] ) ? (int) $r['pri'] : 0;
			}
		}
		asort( $mx );
		$out['mx'] = array_keys( $mx );

		// SPF.
		$spf  = array_values(
			array_filter(
				self::txt( $domain ),
				static function ( $t ) {
					return 0 === stripos( trim( $t ), 'v=spf1' );
				}
			)
		);
		$hint = self::spf_hint( $out['mx'] );
		if ( ! $spf ) {
			$out['checks']['spf'] = array( 'bad', __( 'SPF', 'transara-pro' ), __( 'No SPF record. Mail servers can\'t tell which servers may send email for your domain, so your emails often land in spam.', 'transara-pro' ), sprintf( /* translators: 1: domain, 2: record */ __( 'Add an SPF record: a TXT record on %1$s with the value %2$s (your email provider tells you the exact "include").', 'transara-pro' ), $domain, $hint ) );
		} elseif ( count( $spf ) > 1 ) {
			$out['spf']           = $spf[0];
			$out['checks']['spf'] = array( 'bad', __( 'SPF', 'transara-pro' ), sprintf( /* translators: %d: number */ __( '%d SPF records found. Only one is allowed, so mail servers ignore all of them.', 'transara-pro' ), count( $spf ) ), __( 'Merge them into one TXT record that starts with v=spf1 and lists every "include".', 'transara-pro' ) );
		} else {
			$rec        = trim( $spf[0] );
			$out['spf'] = $rec;
			$includes   = preg_match_all( '/(?:^|\s)[+?~-]?include:/i', $rec );
			$lookups    = preg_match_all( '/(?:^|\s)[+?~-]?(?:include:|a(?=[\s:\/]|$)|mx(?=[\s:\/]|$)|ptr|exists:|redirect=)/i', $rec );
			/* translators: 1: number of includes, 2: record */
			$detail = sprintf( _n( 'Found, with %1$d include: %2$s', 'Found, with %1$d includes: %2$s', $includes, 'transara-pro' ), $includes, $rec );
			if ( preg_match( '/(?:^|\s)\+?all(?:\s|$)/i', $rec ) ) {
				$out['checks']['spf'] = array( 'bad', __( 'SPF', 'transara-pro' ), $detail, __( 'It ends with "+all", which lets any server in the world send as you. Change the end to ~all.', 'transara-pro' ) );
			} elseif ( $lookups > 10 ) {
				$out['checks']['spf'] = array( 'bad', __( 'SPF', 'transara-pro' ), $detail, sprintf( /* translators: %d: number */ __( 'It needs %d DNS lookups; the limit is 10, after which the record fails. Remove services you no longer use.', 'transara-pro' ), $lookups ) );
			} elseif ( ! preg_match( '/(?:^|\s)[~-]all(?:\s|$)|redirect=/i', $rec ) ) {
				$out['checks']['spf'] = array( 'warn', __( 'SPF', 'transara-pro' ), $detail, __( 'End the record with ~all (or -all) so other servers are not trusted.', 'transara-pro' ) );
			} else {
				$advice               = $lookups > 8 ? sprintf( /* translators: %d: number */ __( 'It uses %d of the 10 allowed DNS lookups (includes inside includes count too).', 'transara-pro' ), $lookups ) : '';
				$out['checks']['spf'] = array( 'ok', __( 'SPF', 'transara-pro' ), $detail, $advice );
			}
		}

		// DMARC (a subdomain is covered by its main domain's record).
		$dmarc = '';
		$parts = explode( '.', $domain );
		$n     = count( $parts );
		while ( $n >= 2 && '' === $dmarc ) {
			foreach ( self::txt( '_dmarc.' . implode( '.', $parts ) ) as $t ) {
				if ( 0 === stripos( trim( $t ), 'v=DMARC1' ) ) {
					$dmarc = trim( $t );
				}
			}
			array_shift( $parts );
			--$n;
		}
		$out['dmarc'] = $dmarc;
		if ( '' === $dmarc ) {
			$out['checks']['dmarc'] = array( 'warn', __( 'DMARC', 'transara-pro' ), __( 'No DMARC record. Gmail and Yahoo expect one, and it stops others from faking your address.', 'transara-pro' ), sprintf( /* translators: 1: host, 2: domain */ __( 'Add a TXT record named %1$s with the value v=DMARC1; p=none; rua=mailto:dmarc@%2$s — then move to p=quarantine once reports look right.', 'transara-pro' ), '_dmarc.' . $domain, $domain ) );
		} else {
			$policy        = preg_match( '/(?:^|;)\s*p\s*=\s*(\w+)/i', $dmarc, $pm ) ? strtolower( $pm[1] ) : '';
			$out['policy'] = $policy;
			/* translators: 1: policy, 2: record */
			$detail = sprintf( __( 'Found, policy "%1$s": %2$s', 'transara-pro' ), '' !== $policy ? $policy : '?', $dmarc );
			if ( 'quarantine' === $policy || 'reject' === $policy ) {
				$out['checks']['dmarc'] = array( 'ok', __( 'DMARC', 'transara-pro' ), $detail, '' );
			} else {
				$out['checks']['dmarc'] = array( 'warn', __( 'DMARC', 'transara-pro' ), $detail, __( 'p=none only watches. When your reports show that your own emails pass, change it to p=quarantine so fake emails go to spam.', 'transara-pro' ) );
			}
		}

		// DKIM: common selectors.
		foreach ( self::selectors() as $sel ) {
			$host = sanitize_key( $sel ) . '._domainkey.' . $domain;
			$hit  = false;
			foreach ( self::records( $host, DNS_TXT | DNS_CNAME ) as $r ) {
				if ( ( isset( $r['type'] ) && 'CNAME' === $r['type'] ) || ( isset( $r['txt'] ) && preg_match( '/v=DKIM1|(?:^|;)\s*p=/i', (string) $r['txt'] ) ) ) {
					$hit = true;
				}
			}
			if ( $hit ) {
				$out['dkim'][] = $sel;
			}
		}
		if ( $out['dkim'] ) {
			/* translators: %s: selector names */
			$out['checks']['dkim'] = array( 'ok', __( 'DKIM', 'transara-pro' ), sprintf( __( 'Signing key found (selector: %s).', 'transara-pro' ), implode( ', ', $out['dkim'] ) ), '' );
		} else {
			$out['checks']['dkim'] = array( 'warn', __( 'DKIM', 'transara-pro' ), __( 'No DKIM key found under the usual names. Your provider may use another name, so this is not certain.', 'transara-pro' ), __( 'In your email provider\'s settings (or your SMTP plugin\'s), check that DKIM signing is turned on and its DNS record is added.', 'transara-pro' ) );
		}

		// MX.
		if ( $out['mx'] ) {
			/* translators: %s: mail servers */
			$out['checks']['mx'] = array( 'ok', __( 'MX', 'transara-pro' ), sprintf( __( 'Mail servers: %s', 'transara-pro' ), implode( ', ', array_slice( $out['mx'], 0, 3 ) ) ), '' );
		} else {
			$out['checks']['mx'] = array( 'warn', __( 'MX', 'transara-pro' ), __( 'No MX records, so replies and bounces to this domain can\'t be delivered. Some mail servers refuse email from domains without them.', 'transara-pro' ), __( 'Add the MX records your email provider gives you.', 'transara-pro' ) );
		}
		return $out;
	}

	/**
	 * An SPF record to suggest, from the mail servers.
	 *
	 * @param string[] $mx Mail servers.
	 * @return string
	 */
	private static function spf_hint( $mx ) {
		$mx  = strtolower( implode( ' ', $mx ) );
		$map = array(
			'google.com'     => 'include:_spf.google.com',
			'googlemail.com' => 'include:_spf.google.com',
			'outlook.com'    => 'include:spf.protection.outlook.com',
			'zoho.'          => 'include:zoho.com',
			'hostinger'      => 'include:_spf.mail.hostinger.com',
			'mxroute'        => 'include:mxroute.com',
		);
		foreach ( $map as $needle => $include ) {
			if ( false !== strpos( $mx, $needle ) ) {
				return 'v=spf1 a mx ' . $include . ' ~all';
			}
		}
		return 'v=spf1 a mx include:<your email provider> ~all';
	}

	/**
	 * Saved DNS results.
	 *
	 * @return array
	 */
	public static function dns() {
		$d = get_option( self::DNS );
		return is_array( $d ) ? $d : array();
	}

	/**
	 * Run the DNS checks, save them and alert when SPF or DMARC disappeared.
	 *
	 * @return array
	 */
	public static function refresh_dns() {
		$old = self::dns();
		$new = self::check_dns();
		update_option( self::DNS, $new, false );
		if ( ! empty( $old['resolver_ok'] ) && ! empty( $new['resolver_ok'] ) && $old['domain'] === $new['domain'] && Transara_Settings::on( 'trp_email_dns_alert' ) ) {
			$gone = array();
			if ( '' !== $old['spf'] && '' === $new['spf'] ) {
				$gone[] = __( 'The SPF record is gone.', 'transara-pro' );
			}
			if ( '' !== $old['dmarc'] && '' === $new['dmarc'] ) {
				$gone[] = __( 'The DMARC record is gone.', 'transara-pro' );
			}
			if ( $gone ) {
				Transara_Alerts::send(
					'email_dns',
					/* translators: %s: domain */
					sprintf( __( 'Email records removed from %s', 'transara-pro' ), $new['domain'] ),
					array_merge(
						array( sprintf( /* translators: %s: domain */ __( 'An email record of %s disappeared from its DNS.', 'transara-pro' ), $new['domain'] ) ),
						$gone,
						array( __( 'Without it your emails are much more likely to land in spam. Ask whoever manages your domain (often after a move to new name servers) to add it back.', 'transara-pro' ) )
					),
					array(
						'domain'    => $new['domain'],
						'old_spf'   => $old['spf'],
						'old_dmarc' => $old['dmarc'],
					)
				);
			}
		}
		return $new;
	}

	/**
	 * Daily: DNS checks and log clean-up.
	 */
	public static function daily() {
		self::refresh_dns();
		if ( self::DB_VERSION === get_option( 'trp_email_db' ) ) {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE time < %d', self::table(), time() - self::KEEP_DAYS * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		}
	}

	/*
	 * SMTP plugins.
	 */

	/**
	 * Email plugins that are active.
	 *
	 * @return array name => note.
	 */
	public static function smtp_plugins() {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$known = array(
			'wp-mail-smtp/wp_mail_smtp.php'     => 'WP Mail SMTP',
			'wp-mail-smtp-pro/wp_mail_smtp.php' => 'WP Mail SMTP Pro',
			'fluent-smtp/fluent-smtp.php'       => 'FluentSMTP',
			'post-smtp/postman-smtp.php'        => 'Post SMTP',
			'easy-wp-smtp/easy-wp-smtp.php'     => 'Easy WP SMTP',
		);
		$out   = array();
		foreach ( $known as $file => $name ) {
			if ( in_array( $file, $active, true ) ) {
				$out[ $name ] = '';
			}
		}
		if ( isset( $out['WP Mail SMTP'] ) || isset( $out['WP Mail SMTP Pro'] ) ) {
			$o      = get_option( 'wp_mail_smtp' );
			$mailer = is_array( $o ) && isset( $o['mail']['mailer'] ) ? (string) $o['mail']['mailer'] : '';
			$name   = isset( $out['WP Mail SMTP Pro'] ) ? 'WP Mail SMTP Pro' : 'WP Mail SMTP';
			/* translators: %s: mailer */
			$out[ $name ] = 'mail' === $mailer || '' === $mailer ? __( 'set to the default PHP mailer, so it changes nothing yet', 'transara-pro' ) : sprintf( __( 'sends with: %s', 'transara-pro' ), $mailer );
		}
		if ( isset( $out['FluentSMTP'] ) ) {
			$o = get_option( 'fluentmail-settings' );
			if ( is_array( $o ) && empty( $o['connections'] ) ) {
				$out['FluentSMTP'] = __( 'no connection set up yet', 'transara-pro' );
			}
		}
		return $out;
	}

	/**
	 * SMTP status: [status, text].
	 *
	 * @return array
	 */
	public static function smtp_status() {
		$plugins = self::smtp_plugins();
		if ( ! $plugins ) {
			return array( 'warn', __( 'No SMTP plugin found. WordPress sends with your server\'s own mail function, which often lands in spam. An SMTP plugin (WP Mail SMTP, FluentSMTP, Post SMTP…) that sends through your email provider is more reliable.', 'transara-pro' ) );
		}
		$names = array();
		foreach ( $plugins as $name => $note ) {
			$names[] = $name . ( '' !== $note ? ' (' . $note . ')' : '' );
		}
		if ( count( $plugins ) > 1 ) {
			/* translators: %s: plugin names */
			return array( 'warn', sprintf( __( 'More than one email plugin is active: %s. They can get in each other\'s way; keep one.', 'transara-pro' ), implode( ', ', $names ) ) );
		}
		$note = reset( $plugins );
		/* translators: %s: plugin name */
		return array( false !== strpos( (string) $note, 'PHP' ) || false !== strpos( (string) $note, 'no connection' ) ? 'warn' : 'ok', sprintf( __( 'Emails are sent with %s.', 'transara-pro' ), $names[0] ) );
	}

	/*
	 * Health checks.
	 */

	/**
	 * Add email results to Transara's health checks.
	 *
	 * @param array $results Results.
	 * @return array
	 */
	public static function health( $results ) {
		$counts = self::counts( time() - DAY_IN_SECONDS );
		$failed = isset( $counts['failed'] ) ? $counts['failed'] : 0;
		$sent   = isset( $counts['sent'] ) ? $counts['sent'] : 0;
		$label  = __( 'Email sending', 'transara-pro' );
		if ( $failed ) {
			$last                         = self::last_failure();
			$results['trp_email_sending'] = array( 'warn', $label, sprintf( /* translators: 1: number, 2: error */ _n( '%1$d email failed in the last 24 hours. Last error: %2$s', '%1$d emails failed in the last 24 hours. Last error: %2$s', $failed, 'transara-pro' ), $failed, $last ? $last->error : '' ) );
		} elseif ( $counts ) {
			$results['trp_email_sending'] = array( 'ok', $label, sprintf( /* translators: %d: number */ _n( '%d email sent in the last 24 hours, none failed.', '%d emails sent in the last 24 hours, none failed.', $sent, 'transara-pro' ), $sent ) );
		}
		$dns = self::dns();
		if ( ! empty( $dns['checks'] ) ) {
			// DNS problems are warnings here: the daily check sends its own alert when a record disappears.
			$rank  = array(
				'ok'   => 0,
				'info' => 1,
				'warn' => 2,
				'bad'  => 2,
			);
			$worst = 'ok';
			$notes = array();
			foreach ( $dns['checks'] as $c ) {
				if ( 'ok' !== $c[0] ) {
					$notes[] = $c[1] . ': ' . ( '' !== $c[3] ? $c[3] : $c[2] );
				}
				if ( isset( $rank[ $c[0] ] ) && $rank[ $c[0] ] > $rank[ $worst ] ) {
					$worst = 'bad' === $c[0] ? 'warn' : $c[0];
				}
			}
			/* translators: %s: domain */
			$results['trp_email_dns'] = array( $worst, __( 'Email DNS records', 'transara-pro' ), $notes ? implode( ' ', $notes ) : sprintf( __( 'SPF, DMARC, DKIM and MX of %s look good.', 'transara-pro' ), $dns['domain'] ) );
		}
		return $results;
	}

	/*
	 * Admin.
	 */

	/**
	 * Admin action: send a test email to the admin.
	 */
	public static function handle_test() {
		check_admin_referer( 'trp_email_test' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		$to               = (string) get_option( 'admin_email' );
		self::$last_error = '';
		$ok               = wp_mail(
			$to,
			/* translators: %s: site name */
			sprintf( __( 'Test email from %s', 'transara-pro' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			__( 'This is a test email sent by Transara. If you got it, your site can send email.', 'transara-pro' ) . "\n\n" . home_url()
		);
		update_option(
			self::TEST,
			array(
				'time'  => time(),
				'ok'    => (bool) $ok,
				'to'    => self::mask( $to ),
				'error' => self::$last_error,
			),
			false
		);
		/* translators: %s: email address */
		Transara_Admin::flash( $ok ? sprintf( __( 'Test email sent to %s. Check the inbox (and the spam folder).', 'transara-pro' ), $to ) : sprintf( __( 'The test email could not be sent: %s', 'transara-pro' ), '' !== self::$last_error ? self::$last_error : __( 'unknown error', 'transara-pro' ) ), $ok ? 'success' : 'error' );
		Transara_Admin::back();
	}

	/**
	 * Admin action: check DNS now.
	 */
	public static function handle_dns() {
		check_admin_referer( 'trp_email_dns' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		self::refresh_dns();
		Transara_Admin::flash( __( 'Email DNS records checked.', 'transara-pro' ) );
		Transara_Admin::back();
	}

	/**
	 * Status names for the log.
	 *
	 * @return array
	 */
	private static function statuses() {
		return array(
			'sent'    => array( 'ok', __( 'Sent', 'transara-pro' ) ),
			'failed'  => array( 'bad', __( 'Failed', 'transara-pro' ) ),
			'test'    => array( 'info', __( 'Test (not sent)', 'transara-pro' ) ),
			'skipped' => array( 'warn', __( 'Not sent', 'transara-pro' ) ),
			'pending' => array( 'info', __( 'Unknown', 'transara-pro' ) ),
		);
	}

	/**
	 * The Email tab.
	 *
	 * @param string $tab Tab.
	 */
	public static function render( $tab ) {
		if ( 'email' !== $tab ) {
			return;
		}
		$day    = self::counts( time() - DAY_IN_SECONDS );
		$smtp   = self::smtp_status();
		$test   = get_option( self::TEST );
		$alert  = get_option( self::LAST_ALERT );
		$failed = isset( $day['failed'] ) ? $day['failed'] : 0;

		echo '<div class="transara-grid">';
		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Emails in the last 24 hours', 'transara-pro' ) . '</h2><p class="transara-big">' . esc_html( number_format_i18n( isset( $day['sent'] ) ? $day['sent'] : 0 ) ) . '</p><p>' . esc_html__( 'sent', 'transara-pro' ) . '</p>';
		echo '<p class="' . ( $failed ? 'transara-warn' : '' ) . '">' . esc_html( sprintf( /* translators: %d: number */ _n( '%d failed', '%d failed', $failed, 'transara-pro' ), $failed ) ) . '</p>';
		if ( is_array( $alert ) && ! empty( $alert['time'] ) ) {
			/* translators: %s: time */
			echo '<p class="description">' . esc_html( sprintf( __( 'Last failure alert: %s ago', 'transara-pro' ), human_time_diff( (int) $alert['time'] ) ) ) . '</p>';
		}
		echo '</section>';

		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'How email is sent', 'transara-pro' ) . '</h2><p>' . self::pill( $smtp[0] ) . '</p><p>' . esc_html( $smtp[1] ) . '</p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().

		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Test email', 'transara-pro' ) . '</h2>';
		if ( is_array( $test ) && ! empty( $test['time'] ) ) {
			echo '<p>' . self::pill( $test['ok'] ? 'ok' : 'bad', $test['ok'] ? __( 'Sent', 'transara-pro' ) : __( 'Failed', 'transara-pro' ) ) . ' ' . esc_html( sprintf( /* translators: 1: address, 2: time */ __( 'to %1$s, %2$s ago', 'transara-pro' ), $test['to'], human_time_diff( (int) $test['time'] ) ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
			if ( ! $test['ok'] && '' !== $test['error'] ) {
				echo '<p class="transara-warn">' . esc_html( $test['error'] ) . '</p>';
			}
		} else {
			echo '<p>' . esc_html__( 'Send an email to the site\'s admin address to see that it arrives.', 'transara-pro' ) . '</p>';
		}
		echo '<p>' . Transara_Admin::action_button( 'trp_email_test', __( 'Send test email', 'transara-pro' ), 'secondary' ) . '</p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		echo '</div>';

		self::dns_card();
		self::log_card();
		Transara_Admin::settings_form( 'trp_email' );
	}

	/**
	 * DNS results.
	 */
	private static function dns_card() {
		$dns = self::dns();
		echo '<section class="transara-card"><h2>' . esc_html__( 'Email records (DNS)', 'transara-pro' ) . ' ' . Transara_Admin::action_button( 'trp_email_dns', __( 'Check now', 'transara-pro' ), 'secondary' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		echo '<p class="transara-card__lead">' . esc_html__( 'These records in your domain\'s DNS tell other mail servers that emails from your site are real. Missing records are the most common reason emails land in spam. They are checked once a day.', 'transara-pro' ) . '</p>';
		if ( empty( $dns['checks'] ) ) {
			echo '<p>' . esc_html__( 'Not checked yet.', 'transara-pro' ) . '</p></section>';
			return;
		}
		/* translators: 1: domain, 2: time */
		echo '<p>' . esc_html( sprintf( __( 'Domain: %1$s · checked %2$s ago', 'transara-pro' ), $dns['domain'], human_time_diff( (int) $dns['time'] ) ) ) . '</p>';
		echo '<table class="transara-table"><tbody>';
		foreach ( $dns['checks'] as $c ) {
			echo '<tr><td style="width:140px"><strong>' . esc_html( $c[1] ) . '</strong></td><td style="width:90px">' . self::pill( $c[0] ) . '</td><td><span style="word-break:break-all">' . esc_html( $c[2] ) . '</span>' . ( '' !== $c[3] ? '<br /><span class="description">' . esc_html( $c[3] ) . '</span>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
		}
		echo '</tbody></table></section>';
	}

	/**
	 * Latest emails.
	 */
	private static function log_card() {
		echo '<section class="transara-card"><h2>' . esc_html__( 'Email log', 'transara-pro' ) . '</h2>';
		if ( self::DB_VERSION !== get_option( 'trp_email_db' ) ) {
			echo '<p>' . esc_html__( 'The log is being set up.', 'transara-pro' ) . '</p></section>';
			return;
		}
		global $wpdb;
		$only = isset( $_GET['failed'] ) && '1' === $_GET['failed']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A view filter only.
		if ( $only ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE status = %s ORDER BY id DESC LIMIT 100', self::table(), 'failed' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT 100', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		}
		echo '<p class="transara-card__lead">' . esc_html__( 'The last 100 emails (30 days are kept). Addresses are masked and message text is never stored.', 'transara-pro' ) . ' ';
		echo $only ? '<a href="' . esc_url( self::url( 'email' ) ) . '">' . esc_html__( 'Show all', 'transara-pro' ) . '</a>' : '<a href="' . esc_url( self::url( 'email', array( 'failed' => 1 ) ) ) . '">' . esc_html__( 'Show only failures', 'transara-pro' ) . '</a>';
		echo '</p>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No emails yet.', 'transara-pro' ) . '</p></section>';
			return;
		}
		$names = self::statuses();
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Time', 'transara-pro' ) . '</th><th>' . esc_html__( 'To', 'transara-pro' ) . '</th><th>' . esc_html__( 'Subject', 'transara-pro' ) . '</th><th>' . esc_html__( 'Result', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$status = 'pending' === $r->status && (int) $r->time > time() - 60 ? array( 'info', __( 'Sending', 'transara-pro' ) ) : ( isset( $names[ $r->status ] ) ? $names[ $r->status ] : array( 'info', $r->status ) );
			echo '<tr><td>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $r->time ) ) . '</td><td>' . esc_html( $r->recipients ) . '</td><td>' . esc_html( $r->subject ) . '</td><td>' . self::pill( $status[0], $status[1] ) . ( '' !== $r->error ? '<br /><span class="description">' . esc_html( $r->error ) . '</span>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
		}
		echo '</tbody></table></section>';
	}
}
