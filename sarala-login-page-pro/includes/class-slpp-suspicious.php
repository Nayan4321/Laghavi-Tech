<?php
/**
 * Suspicious logins: remember each user's known countries, networks and devices, flag logins that
 * don't fit, alert the administrators and the user (with a "This wasn't me" link), and optionally
 * hold suspicious administrator logins until a code sent by email is entered.
 *
 * @package SaralaLoginPagePro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Suspicious login detection.
 */
class SLPP_Suspicious {

	const PAGE    = 'sarala-login-page-suspicious';
	const KNOWN   = '_slpp_known_logins';
	const NOTME   = '_slpp_notme';
	const LOG     = 'slpp_suspicious_log';
	const KEEP    = 20;
	const MAX_LOG = 100;

	/**
	 * Skip checks (while a held login is being completed).
	 *
	 * @var bool
	 */
	private static $skip = false;

	/**
	 * Failed attempts from this IP counted before the free plugin clears them on login.
	 *
	 * @var int
	 */
	private static $ip_failures = 0;

	/**
	 * Result of the check for this request, by user ID.
	 *
	 * @var array
	 */
	private static $checked = array();

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 27 );
		add_action( 'admin_post_slpp_suspicious', array( __CLASS__, 'handle_form' ) );
		if ( SLPP_Security::disabled() || ! SLPP_Security::get( 'suspicious_on' ) ) {
			return;
		}
		add_filter( 'authenticate', array( __CLASS__, 'count_ip_failures' ), 100 );
		if ( SLPP_Security::get( 'verify_admin' ) ) {
			add_filter( 'authenticate', array( __CLASS__, 'hold' ), 140 );
		}
		add_action( 'login_form_slpp_verify', array( __CLASS__, 'verify_screen' ) );
		add_action( 'wp_login', array( __CLASS__, 'on_login' ), 30, 2 );
		add_action( 'init', array( __CLASS__, 'not_me' ), 1 );
	}

	/**
	 * What is switched on, for other plugins (for example Transara's security screen).
	 *
	 * @return array<string, bool|string|int> Keys: on, email_verification, country_source, events (stored), disabled.
	 */
	public static function status() {
		$s = SLPP_Security::get();
		if ( class_exists( 'TRP_Geo' ) && method_exists( 'TRP_Geo', 'country' ) ) {
			$source = 'transara';
		} elseif ( $s['geo_lookup'] ) {
			$source = 'ip-api' === $s['geo_service'] ? 'ip-api.com' : 'ipapi.co';
		} else {
			$source = 'cloudflare';
		}
		return array(
			'on'                 => ! SLPP_Security::disabled() && (bool) $s['suspicious_on'],
			'email_verification' => ! SLPP_Security::disabled() && (bool) $s['verify_admin'],
			'country_source'     => $source,
			'events'             => count( self::events() ),
			'disabled'           => SLPP_Security::disabled(),
		);
	}

	// ---------------------------------------------------------------- Detection.

	/**
	 * Where this login comes from.
	 *
	 * @return array ip, country, network, device, time.
	 */
	public static function context() {
		$ip = SLPP_Security::ip();
		return array(
			'ip'      => $ip,
			'country' => SLPP_Security::country( $ip ),
			'network' => SLPP_Security::network( $ip ),
			'device'  => SLPP_Security::device( SLPP_Security::user_agent() ),
			'time'    => time(),
		);
	}

	/**
	 * Remember the free plugin's failure counter for this IP before a login clears it.
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function count_ip_failures( $user ) {
		$ip = SLPP_Security::ip();
		if ( '' !== $ip ) {
			self::$ip_failures = (int) get_transient( 'saralopa_fails_' . md5( $ip ) );
		}
		return $user;
	}

	/**
	 * Failed logins for this account (or from this IP) in the last hour.
	 *
	 * @param WP_User $user User.
	 * @return int
	 */
	private static function recent_failures( $user ) {
		global $wpdb;
		$count = self::$ip_failures;
		if ( class_exists( 'SARALOPA_Login_Log' ) && get_option( 'saralopa_log_db_version' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The free plugin's log table.
			$logged = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE created_at > %s AND ( user_id = %d OR username = %s OR username = %s )',
					SARALOPA_Login_Log::table(),
					gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ),
					$user->ID,
					$user->user_login,
					$user->user_email
				)
			);
			$count  = max( $count, $logged );
		}
		return $count;
	}

	/**
	 * Whether Transara Pro lists the IP as malicious.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public static function is_malicious( $ip ) {
		$bad = false;
		if ( '' !== $ip ) {
			foreach ( array( 'TRP_Waf', 'TRP_Geo' ) as $class ) {
				if ( ! class_exists( $class ) ) {
					continue;
				}
				foreach ( array( 'is_malicious', 'is_malicious_ip', 'ip_is_malicious', 'is_bad_ip', 'reputation_bad' ) as $method ) {
					if ( method_exists( $class, $method ) ) {
						$bad = (bool) call_user_func( array( $class, $method ), $ip );
						break 2;
					}
				}
			}
			// Transara Pro's firewall: addresses on its block list or banned right now.
			if ( ! $bad && class_exists( 'TRP_Firewall' ) && method_exists( 'TRP_Firewall', 'settings' ) && method_exists( 'TRP_Firewall', 'in_list' ) ) {
				$fw  = TRP_Firewall::settings();
				$bad = ( ! empty( $fw['block'] ) && TRP_Firewall::in_list( $ip, (array) $fw['block'] ) ) || false !== get_transient( 'trp_fw_ban_' . md5( $ip ) );
			}
		}
		/**
		 * Whether an IP address is known to be malicious.
		 *
		 * @param bool   $bad Malicious.
		 * @param string $ip  IP.
		 */
		return (bool) apply_filters( 'slpp_ip_is_malicious', $bad, $ip );
	}

	/**
	 * Labels for the reasons.
	 *
	 * @return array<string, string>
	 */
	public static function reason_labels() {
		return array(
			'new_country'        => __( 'New country', 'sarala-login-page-pro' ),
			'new_network_device' => __( 'New network and new device', 'sarala-login-page-pro' ),
			'impossible_travel'  => __( 'Another country than a login less than 2 hours ago', 'sarala-login-page-pro' ),
			'failed_attempts'    => __( 'After many failed attempts', 'sarala-login-page-pro' ),
			'malicious_ip'       => __( 'IP address on the malicious list', 'sarala-login-page-pro' ),
		);
	}

	/**
	 * Why a login is suspicious (empty when it isn't).
	 *
	 * @param WP_User $user User.
	 * @param array   $ctx  Context.
	 * @return string[]
	 */
	public static function evaluate( $user, $ctx ) {
		if ( isset( self::$checked[ $user->ID ] ) ) {
			return self::$checked[ $user->ID ];
		}
		$known   = get_user_meta( $user->ID, self::KNOWN, true );
		$known   = is_array( $known ) ? $known : array();
		$reasons = array();

		if ( $known ) {
			$countries = array_filter( wp_list_pluck( $known, 'country' ) );
			$networks  = wp_list_pluck( $known, 'network' );
			$devices   = wp_list_pluck( $known, 'device' );
			if ( '' !== $ctx['country'] && $countries && ! in_array( $ctx['country'], $countries, true ) ) {
				$reasons[] = 'new_country';
			}
			if ( ! in_array( $ctx['network'], $networks, true ) && ! in_array( $ctx['device'], $devices, true ) ) {
				$reasons[] = 'new_network_device';
			}
			$last = $known[0];
			if ( '' !== $ctx['country'] && ! empty( $last['country'] ) && $last['country'] !== $ctx['country'] && $ctx['time'] - (int) $last['time'] < 2 * HOUR_IN_SECONDS ) {
				$reasons[] = 'impossible_travel';
			}
		}
		$threshold = (int) SLPP_Security::get( 'failed_threshold' );
		if ( $threshold > 0 && self::recent_failures( $user ) >= $threshold ) {
			$reasons[] = 'failed_attempts';
		}
		if ( self::is_malicious( $ctx['ip'] ) ) {
			$reasons[] = 'malicious_ip';
		}
		/**
		 * Why a login is suspicious.
		 *
		 * @param string[] $reasons Reason keys.
		 * @param WP_User  $user    User.
		 * @param array    $ctx     ip, country, network, device, time.
		 */
		$reasons                     = (array) apply_filters( 'slpp_suspicious_reasons', $reasons, $user, $ctx );
		self::$checked[ $user->ID ] = $reasons;
		return $reasons;
	}

	/**
	 * Add this login to the user's known places (the last 20).
	 *
	 * @param WP_User $user User.
	 * @param array   $ctx  Context.
	 */
	public static function remember( $user, $ctx ) {
		$known = get_user_meta( $user->ID, self::KNOWN, true );
		$known = is_array( $known ) ? $known : array();
		array_unshift(
			$known,
			array(
				'ip'      => $ctx['ip'],
				'country' => $ctx['country'],
				'network' => $ctx['network'],
				'device'  => $ctx['device'],
				'time'    => (int) $ctx['time'],
			)
		);
		update_user_meta( $user->ID, self::KNOWN, array_slice( $known, 0, self::KEEP ) );
	}

	/**
	 * Every successful login.
	 *
	 * @param string  $login User login.
	 * @param WP_User $user  User.
	 */
	public static function on_login( $login, $user ) {
		if ( self::$skip || ! $user instanceof WP_User ) {
			return;
		}
		$ctx     = self::context();
		$reasons = self::evaluate( $user, $ctx );
		self::remember( $user, $ctx );
		if ( $reasons ) {
			self::report( $user, $ctx, $reasons, 'notified' );
		}
	}

	// ---------------------------------------------------------------- Alerts.

	/**
	 * Stored events, newest first.
	 *
	 * @return array
	 */
	public static function events() {
		$list = get_option( self::LOG, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Change an event's status.
	 *
	 * @param string $id     Event ID.
	 * @param string $status New status.
	 */
	private static function set_status( $id, $status ) {
		$list = self::events();
		foreach ( $list as $i => $event ) {
			if ( isset( $event['id'] ) && $event['id'] === $id ) {
				$list[ $i ]['status'] = $status;
			}
		}
		update_option( self::LOG, $list, false );
	}

	/**
	 * Description lines for emails and alerts.
	 *
	 * @param WP_User  $user    User.
	 * @param array    $ctx     Context.
	 * @param string[] $reasons Reasons.
	 * @return string[]
	 */
	private static function lines( $user, $ctx, $reasons ) {
		$labels = self::reason_labels();
		$why    = array();
		foreach ( $reasons as $reason ) {
			$why[] = isset( $labels[ $reason ] ) ? $labels[ $reason ] : $reason;
		}
		return array(
			/* translators: 1: user login, 2: email. */
			sprintf( __( 'Account: %1$s (%2$s)', 'sarala-login-page-pro' ), $user->user_login, $user->user_email ),
			/* translators: %s: date and time. */
			sprintf( __( 'Time: %s', 'sarala-login-page-pro' ), wp_date( 'Y-m-d H:i T', (int) $ctx['time'] ) ),
			/* translators: %s: IP address. */
			sprintf( __( 'IP address: %s', 'sarala-login-page-pro' ), $ctx['ip'] ),
			/* translators: %s: country. */
			sprintf( __( 'Country: %s', 'sarala-login-page-pro' ), SLPP_Security::country_name( $ctx['country'] ) ),
			/* translators: %s: device, e.g. Chrome on Windows. */
			sprintf( __( 'Device: %s', 'sarala-login-page-pro' ), $ctx['device'] ),
			/* translators: %s: reasons. */
			sprintf( __( 'Why: %s', 'sarala-login-page-pro' ), implode( '; ', $why ) ),
		);
	}

	/**
	 * Save, log and send alerts for a suspicious login.
	 *
	 * @param WP_User  $user    User.
	 * @param array    $ctx     Context.
	 * @param string[] $reasons Reasons.
	 * @param string   $status  notified or held.
	 * @return string Event ID.
	 */
	public static function report( $user, $ctx, $reasons, $status ) {
		$id   = strtolower( wp_generate_password( 12, false ) );
		$list = self::events();

		// The same alert within the hour (same user, IP, device and reasons) is listed, not sent again.
		$repeat = false;
		foreach ( $list as $event ) {
			if ( (int) $event['user_id'] === $user->ID && $event['ip'] === $ctx['ip'] && $event['device'] === $ctx['device'] && (array) $event['reasons'] === array_values( $reasons ) && (int) $ctx['time'] - (int) $event['time'] < HOUR_IN_SECONDS && 'held' !== $status ) {
				$repeat = true;
				break;
			}
		}
		array_unshift(
			$list,
			array(
				'id'      => $id,
				'user_id' => $user->ID,
				'ip'      => $ctx['ip'],
				'country' => $ctx['country'],
				'network' => $ctx['network'],
				'device'  => $ctx['device'],
				'time'    => (int) $ctx['time'],
				'reasons' => array_values( $reasons ),
				'status'  => $status,
			)
		);
		update_option( self::LOG, array_slice( $list, 0, self::MAX_LOG ), false );

		$labels = self::reason_labels();
		SLPP_Security::log( 'suspicious_login', implode( ', ', array_map( static function ( $r ) use ( $labels ) {
			return isset( $labels[ $r ] ) ? $labels[ $r ] : $r;
		}, $reasons ) ), $user->ID );

		if ( $repeat ) {
			return $id;
		}

		$lines = self::lines( $user, $ctx, $reasons );
		$held  = 'held' === $status;

		// The administrators.
		$admin_lines = array_merge(
			array(
				$held ? __( 'A suspicious administrator login was held until it is confirmed with a code sent by email:', 'sarala-login-page-pro' ) : __( 'A suspicious login just happened on your site:', 'sarala-login-page-pro' ),
				'',
			),
			$lines,
			array(
				'',
				/* translators: %s: link. */
				sprintf( __( 'All suspicious logins: %s', 'sarala-login-page-pro' ), admin_url( 'admin.php?page=' . self::PAGE ) ),
				/* translators: %s: link. */
				sprintf( __( 'End this user\'s sessions: %s', 'sarala-login-page-pro' ), admin_url( 'admin.php?page=' . SLPP_Sessions::PAGE ) ),
			)
		);
		$to          = array_diff( wp_list_pluck( SLPP_Security::admins_to_notify(), 'user_email' ), array( $user->user_email ) );
		/* translators: %s: user login. */
		$subject = sprintf( __( 'Suspicious login: %s', 'sarala-login-page-pro' ), $user->user_login );
		if ( $to ) {
			SLPP_Security::mail( array_values( $to ), $subject, $admin_lines );
		}

		// The user, with "This wasn't me".
		if ( SLPP_Security::get( 'notify_login_user' ) && is_email( $user->user_email ) && ! $held ) {
			SLPP_Security::mail(
				$user->user_email,
				__( 'New login to your account', 'sarala-login-page-pro' ),
				array_merge(
					array(
						/* translators: %s: user's name. */
						sprintf( __( 'Hi %s,', 'sarala-login-page-pro' ), $user->display_name ),
						'',
						__( 'Your account was just used to log in from a place or device we have not seen before:', 'sarala-login-page-pro' ),
						'',
					),
					$lines,
					array(
						'',
						__( 'If this was you, you can ignore this email.', 'sarala-login-page-pro' ),
						__( 'If it wasn\'t you, open this link. It logs out every session of your account and asks you to choose a new password:', 'sarala-login-page-pro' ),
						self::not_me_url( $user, $id ),
					)
				)
			);
		}

		// Transara: webhooks, Slack, Discord and Teams.
		if ( class_exists( 'Transara_Alerts' ) && method_exists( 'Transara_Alerts', 'send' ) ) {
			Transara_Alerts::send(
				'sarala_suspicious_login',
				$subject,
				array_merge( array( $subject ), $lines ),
				array(
					'user'    => $user->user_login,
					'ip'      => $ctx['ip'],
					'country' => $ctx['country'],
					'device'  => $ctx['device'],
					'reasons' => array_values( $reasons ),
					'status'  => $status,
				)
			);
		}

		/**
		 * A suspicious login was found.
		 *
		 * @param WP_User  $user    User.
		 * @param array    $ctx     ip, country, network, device, time.
		 * @param string[] $reasons Reasons.
		 * @param string   $status  notified or held.
		 */
		do_action( 'slpp_suspicious_login', $user, $ctx, $reasons, $status );
		return $id;
	}

	// ---------------------------------------------------------------- "This wasn't me".

	/**
	 * A signed, single-use "This wasn't me" link (valid for 7 days).
	 *
	 * @param WP_User $user  User.
	 * @param string  $event Event ID.
	 * @return string
	 */
	private static function not_me_url( $user, $event ) {
		$token = wp_generate_password( 32, false );
		$list  = get_user_meta( $user->ID, self::NOTME, true );
		$list  = is_array( $list ) ? array_filter(
			$list,
			static function ( $item ) {
				return is_array( $item ) && $item['until'] > time();
			}
		) : array();
		$list[ hash_hmac( 'sha256', $token, wp_salt( 'auth' ) ) ] = array(
			'until' => time() + WEEK_IN_SECONDS,
			'event' => $event,
		);
		update_user_meta( $user->ID, self::NOTME, array_slice( $list, -10, 10, true ) );
		return add_query_arg(
			array(
				'slpp_notme' => $token,
				'u'          => $user->ID,
			),
			home_url( '/' )
		);
	}

	/**
	 * Handle "This wasn't me": confirm first (so mail scanners opening the link do nothing), then
	 * log out every session, make the user choose a new password and alert the administrators.
	 */
	public static function not_me() {
		// phpcs:disable WordPress.Security.NonceVerification -- The single-use token is the proof.
		if ( empty( $_REQUEST['slpp_notme'] ) || empty( $_REQUEST['u'] ) ) {
			return;
		}
		$token   = sanitize_text_field( wp_unslash( $_REQUEST['slpp_notme'] ) );
		$user_id = absint( $_REQUEST['u'] );
		$confirm = isset( $_POST['slpp_notme_confirm'] );
		// phpcs:enable
		$user  = get_userdata( $user_id );
		$list  = $user ? get_user_meta( $user_id, self::NOTME, true ) : array();
		$hash  = hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
		$entry = is_array( $list ) && isset( $list[ $hash ] ) && $list[ $hash ]['until'] > time() ? $list[ $hash ] : null;
		$title = __( 'Secure your account', 'sarala-login-page-pro' );

		if ( ! $entry ) {
			wp_die( esc_html__( 'This link has expired or was already used. If you still think someone else used your account, use "Lost your password?" on the login page, or contact the site administrator.', 'sarala-login-page-pro' ), esc_html( $title ), array( 'response' => 410 ) );
		}
		if ( ! $confirm ) {
			$form = '<p>' . esc_html__( 'Log out every session of your account and choose a new password?', 'sarala-login-page-pro' ) . '</p>'
				. '<form method="post"><input type="hidden" name="slpp_notme" value="' . esc_attr( $token ) . '" /><input type="hidden" name="u" value="' . esc_attr( $user_id ) . '" />'
				. '<p><button type="submit" name="slpp_notme_confirm" value="1" class="button button-primary">' . esc_html__( 'Yes, secure my account', 'sarala-login-page-pro' ) . '</button></p></form>';
			wp_die( $form, esc_html( $title ), array( 'response' => 200 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}

		// Single use.
		unset( $list[ $hash ] );
		update_user_meta( $user_id, self::NOTME, $list );

		WP_Session_Tokens::get_instance( $user_id )->destroy_all();
		if ( SLPP_Security::is_only_admin( $user ) ) {
			// Never lock out the only administrator: the old password only leads to "choose a new password".
			update_user_meta( $user_id, SLPP_Passwords::FORCE_RESET, 1 );
		} else {
			wp_set_password( wp_generate_password( 32, true, true ), $user_id );
		}
		$url = SLPP_Passwords::reset_url( $user, 'reset' );
		SLPP_Security::mail(
			$user->user_email,
			__( 'Choose a new password', 'sarala-login-page-pro' ),
			array(
				/* translators: %s: user's name. */
				sprintf( __( 'Hi %s,', 'sarala-login-page-pro' ), $user->display_name ),
				'',
				__( 'You reported a login you did not make. We logged out every session of your account. Choose a new password here:', 'sarala-login-page-pro' ),
				$url,
			)
		);
		self::set_status( (string) $entry['event'], 'reported' );
		SLPP_Security::log( 'not_me', '', $user_id );

		// Forget the place of the reported login.
		foreach ( self::events() as $event ) {
			if ( $event['id'] === $entry['event'] ) {
				$known = get_user_meta( $user_id, self::KNOWN, true );
				if ( is_array( $known ) ) {
					$known = array_values(
						array_filter(
							$known,
							static function ( $item ) use ( $event ) {
								return (int) $item['time'] !== (int) $event['time'];
							}
						)
					);
					update_user_meta( $user_id, self::KNOWN, $known );
				}
			}
		}

		$to = array_diff( wp_list_pluck( SLPP_Security::admins_to_notify(), 'user_email' ), array( $user->user_email ) );
		/* translators: %s: user login. */
		$subject = sprintf( __( '%s reported a login they did not make', 'sarala-login-page-pro' ), $user->user_login );
		$lines   = array(
			/* translators: 1: user login, 2: email. */
			sprintf( __( '%1$s (%2$s) clicked "This wasn\'t me" in a suspicious login alert.', 'sarala-login-page-pro' ), $user->user_login, $user->user_email ),
			__( 'All their sessions were ended and they were asked to choose a new password.', 'sarala-login-page-pro' ),
			/* translators: %s: link. */
			sprintf( __( 'Suspicious logins: %s', 'sarala-login-page-pro' ), admin_url( 'admin.php?page=' . self::PAGE ) ),
		);
		if ( $to ) {
			SLPP_Security::mail( array_values( $to ), $subject, $lines );
		}
		if ( class_exists( 'Transara_Alerts' ) && method_exists( 'Transara_Alerts', 'send' ) ) {
			Transara_Alerts::send( 'sarala_login_reported', $subject, array_merge( array( $subject ), $lines ), array( 'user' => $user->user_login ) );
		}

		wp_die( esc_html__( 'Done. Every session of your account was logged out. We emailed you a link to choose a new password.', 'sarala-login-page-pro' ), esc_html( $title ), array( 'response' => 200 ) );
	}

	// ---------------------------------------------------------------- Email verification.

	/**
	 * Cookie that ties a held login to the browser it started in.
	 *
	 * @return string
	 */
	private static function cookie_name() {
		return 'slpp_verify_' . COOKIEHASH;
	}

	/**
	 * Hold a suspicious administrator login until the code from the email is entered.
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function hold( $user ) {
		if ( self::$skip || ! $user instanceof WP_User || SLPP_Security::is_api_request() || ! SLPP_Security::is_admin_user( $user ) ) {
			return $user;
		}
		$ctx     = self::context();
		$reasons = self::evaluate( $user, $ctx );
		if ( ! $reasons ) {
			return $user;
		}

		$token = wp_generate_password( 32, false );
		$code  = (string) wp_rand( 100000, 999999 );
		// phpcs:disable WordPress.Security.NonceVerification -- The login form has no nonce.
		$remember = ! empty( $_POST['rememberme'] );
		$redirect = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
		// phpcs:enable
		$event = self::report( $user, $ctx, $reasons, 'held' );
		set_transient(
			'slpp_verify_' . md5( $token ),
			array(
				'user_id'  => $user->ID,
				'code'     => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ),
				'remember' => $remember,
				'redirect' => $redirect,
				'tries'    => 0,
				'ctx'      => $ctx,
				'event'    => $event,
			),
			15 * MINUTE_IN_SECONDS
		);
		setcookie( self::cookie_name(), $token, time() + 15 * MINUTE_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true ); // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie

		$url = network_site_url( 'wp-login.php?action=slpp_verify&t=' . rawurlencode( $token ), 'login' );
		SLPP_Security::mail(
			$user->user_email,
			__( 'Confirm your login', 'sarala-login-page-pro' ),
			array_merge(
				array(
					/* translators: %s: user's name. */
					sprintf( __( 'Hi %s,', 'sarala-login-page-pro' ), $user->display_name ),
					'',
					__( 'Someone just logged in to your administrator account from a place or device we have not seen before. To finish logging in, enter this code:', 'sarala-login-page-pro' ),
					'',
					$code,
					'',
					__( 'Or open this link in the same browser:', 'sarala-login-page-pro' ),
					add_query_arg( 'c', $code, $url ),
					'',
					__( 'The code works for 15 minutes. If this wasn\'t you, change your password right away.', 'sarala-login-page-pro' ),
					'',
				),
				self::lines( $user, $ctx, $reasons )
			)
		);

		if ( SLPP_Security::is_login_page_post() ) {
			wp_safe_redirect( $url );
			exit;
		}
		return new WP_Error( 'slpp_verify_login', '<strong>' . esc_html__( 'Please confirm this login.', 'sarala-login-page-pro' ) . '</strong> ' . esc_html__( 'We emailed you a code. Open the link in that email in this browser to finish logging in.', 'sarala-login-page-pro' ) );
	}

	/**
	 * The "enter the code" screen on the login page.
	 */
	public static function verify_screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The token and the browser cookie are the proof; the form has a nonce.
		$token   = isset( $_REQUEST['t'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['t'] ) ) : '';
		$prefill = isset( $_GET['c'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_GET['c'] ) ) ) : '';
		// phpcs:enable
		$cookie  = isset( $_COOKIE[ self::cookie_name() ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::cookie_name() ] ) ) : '';
		$key     = 'slpp_verify_' . md5( $token );
		$pending = '' !== $token ? get_transient( $key ) : false;
		$errors  = new WP_Error();

		if ( ! is_array( $pending ) ) {
			$errors->add( 'expired', __( 'This confirmation has expired. Please log in again.', 'sarala-login-page-pro' ) );
		} elseif ( ! hash_equals( $token, $cookie ) ) {
			$errors->add( 'browser', __( 'Please open the link in the browser where you logged in, or type the code there.', 'sarala-login-page-pro' ) );
		} elseif ( isset( $_POST['slpp_code'] ) ) {
			check_admin_referer( 'slpp_verify_' . $token );
			$code = preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST['slpp_code'] ) ) );
			if ( hash_equals( $pending['code'], hash_hmac( 'sha256', (string) $code, wp_salt( 'auth' ) ) ) ) {
				delete_transient( $key );
				setcookie( self::cookie_name(), '', time() - HOUR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true ); // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie
				$user = get_userdata( (int) $pending['user_id'] );
				if ( $user ) {
					self::$skip = true;
					wp_set_auth_cookie( $user->ID, (bool) $pending['remember'], is_ssl() );
					self::remember( $user, $pending['ctx'] );
					self::set_status( (string) $pending['event'], 'verified' );
					SLPP_Security::log( 'login_verified', '', $user->ID );
					/** This action is documented in wp-includes/user.php */
					do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
					$to = wp_validate_redirect( (string) $pending['redirect'], admin_url() );
					wp_safe_redirect( apply_filters( 'login_redirect', $to, (string) $pending['redirect'], $user ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
					exit;
				}
			}
			++$pending['tries'];
			if ( $pending['tries'] >= 5 ) {
				delete_transient( $key );
				$errors->add( 'tries', __( 'Too many wrong codes. Please log in again.', 'sarala-login-page-pro' ) );
				$pending = false;
			} else {
				set_transient( $key, $pending, 15 * MINUTE_IN_SECONDS );
				$errors->add( 'code', __( 'That code is not right. Please try again.', 'sarala-login-page-pro' ) );
			}
		}

		login_header( __( 'Confirm login', 'sarala-login-page-pro' ), '', $errors );
		if ( is_array( $pending ) ) {
			?>
			<p class="message"><?php esc_html_e( 'This login looks unusual, so we emailed you a 6-digit code. Enter it to finish logging in.', 'sarala-login-page-pro' ); ?></p>
			<form name="slpp_verify" id="loginform" method="post" action="<?php echo esc_url( network_site_url( 'wp-login.php?action=slpp_verify&t=' . rawurlencode( $token ), 'login_post' ) ); ?>">
				<?php wp_nonce_field( 'slpp_verify_' . $token ); ?>
				<p>
					<label for="slpp_code"><?php esc_html_e( 'Code from the email', 'sarala-login-page-pro' ); ?></label>
					<input type="text" name="slpp_code" id="slpp_code" class="input" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="6" value="<?php echo esc_attr( $prefill ); ?>" required />
				</p>
				<p class="submit"><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Confirm', 'sarala-login-page-pro' ); ?></button></p>
			</form>
			<?php
		} else {
			echo '<p id="nav"><a href="' . esc_url( wp_login_url() ) . '">' . esc_html__( 'Log in', 'sarala-login-page-pro' ) . '</a></p>';
		}
		login_footer();
		exit;
	}

	// ---------------------------------------------------------------- Screen.

	/**
	 * Menu entry.
	 */
	public static function menu() {
		if ( ! SLPP_Activity::current_user_can_view() ) {
			return;
		}
		add_submenu_page(
			'sarala-login-page',
			__( 'Suspicious logins', 'sarala-login-page-pro' ),
			__( 'Suspicious logins', 'sarala-login-page-pro' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Clear the list.
	 */
	public static function handle_form() {
		if ( ! SLPP_Owner::current_user_is_boss() ) {
			wp_die( esc_html__( 'Only the super admin can do this.', 'sarala-login-page-pro' ) );
		}
		check_admin_referer( 'slpp_suspicious' );
		delete_option( self::LOG );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * The "Suspicious logins" screen: the last 100 events.
	 */
	public static function page() {
		if ( ! SLPP_Activity::current_user_can_view() ) {
			return;
		}
		$events   = self::events();
		$labels   = self::reason_labels();
		$statuses = array(
			'notified' => __( 'Alert sent', 'sarala-login-page-pro' ),
			'held'     => __( 'Held: waiting for the code', 'sarala-login-page-pro' ),
			'verified' => __( 'Confirmed by email', 'sarala-login-page-pro' ),
			'reported' => __( 'User said "This wasn\'t me"', 'sarala-login-page-pro' ),
		);
		?>
		<div class="wrap saralopa-admin">
			<h1><?php esc_html_e( 'Suspicious logins', 'sarala-login-page-pro' ); ?></h1>
			<?php if ( SLPP_Security::disabled() || ! SLPP_Security::get( 'suspicious_on' ) ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'Suspicious login checks are switched off.', 'sarala-login-page-pro' ); ?></p></div>
			<?php endif; ?>
			<p class="description">
				<?php esc_html_e( 'The last 100 logins that came from a new country, a new network on a new device, another country than a login shortly before, after many failed attempts, or from a malicious IP address.', 'sarala-login-page-pro' ); ?>
				<?php if ( SLPP_Owner::current_user_is_boss() ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . SLPP_Security::PAGE . '#slpp-suspicious' ) ); ?>"><?php esc_html_e( 'Settings', 'sarala-login-page-pro' ); ?></a>
				<?php endif; ?>
			</p>
			<?php if ( ! $events ) : ?>
				<div class="saralopa-card"><p><?php esc_html_e( 'No suspicious logins so far.', 'sarala-login-page-pro' ); ?></p></div>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Time', 'sarala-login-page-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'User', 'sarala-login-page-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'IP address', 'sarala-login-page-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Country', 'sarala-login-page-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Device', 'sarala-login-page-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Why', 'sarala-login-page-pro' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'sarala-login-page-pro' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $events as $event ) : ?>
							<?php $user = get_userdata( (int) $event['user_id'] ); ?>
							<tr>
								<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $event['time'] ) ); ?></td>
								<td><?php echo $user ? '<a href="' . esc_url( get_edit_user_link( $user->ID ) ) . '">' . esc_html( $user->display_name ) . '</a>' : '#' . (int) $event['user_id']; ?></td>
								<td><code><?php echo esc_html( $event['ip'] ); ?></code><br /><span class="description"><?php echo esc_html( $event['network'] ); ?></span></td>
								<td><?php echo esc_html( SLPP_Security::country_name( $event['country'] ) ); ?></td>
								<td><?php echo esc_html( $event['device'] ); ?></td>
								<td>
									<?php
									echo esc_html(
										implode(
											'; ',
											array_map(
												static function ( $r ) use ( $labels ) {
													return isset( $labels[ $r ] ) ? $labels[ $r ] : $r;
												},
												(array) $event['reasons']
											)
										)
									);
									?>
								</td>
								<td><?php echo esc_html( isset( $statuses[ $event['status'] ] ) ? $statuses[ $event['status'] ] : $event['status'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php if ( SLPP_Owner::current_user_is_boss() ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="slpp_suspicious" />
						<?php wp_nonce_field( 'slpp_suspicious' ); ?>
						<p><button type="submit" class="button" onclick="return confirm( this.dataset.confirm );" data-confirm="<?php esc_attr_e( 'Clear the list?', 'sarala-login-page-pro' ); ?>"><?php esc_html_e( 'Clear the list', 'sarala-login-page-pro' ); ?></button></p>
					</form>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
