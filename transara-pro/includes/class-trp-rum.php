<?php
/**
 * Real visitor speed: Core Web Vitals measured in the browsers of real visitors (LCP, INP, CLS, FCP,
 * TTFB and page load), collected by a tiny script that works on cached pages, kept for 30 days and
 * shown as the 75th percentile (the number Google uses), per phone and computer, per page and per day.
 *
 * Privacy: no cookies, no IP addresses, no user IDs are stored. Each visit stores only the page path
 * (without the query string), phone or computer, the connection type (like "4g") and the timings.
 *
 * Also owns the Transara › Performance screen, which the slow plugin finder and the object cache
 * add their views to (filter 'trp_performance_views').
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Real visitor speed.
 */
class TRP_Rum {

	const PAGE     = 'transara-performance';
	const DB       = '1';
	const DAYS     = 'trp_rum_days';
	const KEEP     = 30;
	const RATE_MAX = 30;

	/**
	 * Google's thresholds: metric => [ good up to, poor above ].
	 *
	 * @var array
	 */
	private static $limits = array(
		'lcp'  => array( 2500, 4000 ),
		'inp'  => array( 200, 500 ),
		'cls'  => array( 0.1, 0.25 ),
		'fcp'  => array( 1800, 3000 ),
		'ttfb' => array( 800, 1800 ),
	);

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'transara_admin_pages', array( __CLASS__, 'pages' ) );
		add_filter( 'trp_performance_views', array( __CLASS__, 'views' ), 10 );
		add_action( 'init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'trp_rum_daily', array( __CLASS__, 'daily' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/**
	 * Styles of the Performance screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function admin_assets( $hook ) {
		if ( false !== strpos( (string) $hook, self::PAGE ) ) {
			wp_enqueue_style( 'trp-performance', TRP_URL . 'assets/css/performance.css', array(), TRP_VERSION );
		}
	}

	/**
	 * Plugin deactivated.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'trp_rum_daily' );
	}

	/**
	 * Plugin deleted.
	 */
	public static function uninstall() {
		global $wpdb;
		wp_clear_scheduled_hook( 'trp_rum_daily' );
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Own table, removed on uninstall.
		delete_option( 'trp_rum_db' );
		delete_option( self::DAYS );
		$settings = get_option( 'transara_settings' );
		if ( is_array( $settings ) ) {
			unset( $settings['trp_rum'], $settings['trp_rum_sample'], $settings['trp_rum_alert'] );
			update_option( 'transara_settings', $settings );
		}
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'trp_rum';
	}

	/**
	 * Create or update the table (once per version).
	 */
	public static function maybe_install() {
		if ( self::DB === get_option( 'trp_rum_db' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			time int(10) unsigned NOT NULL,
			path varchar(191) NOT NULL DEFAULT '',
			device varchar(7) NOT NULL DEFAULT '',
			conn varchar(8) NOT NULL DEFAULT '',
			lcp int(10) unsigned NULL,
			cls decimal(8,4) NULL,
			inp int(10) unsigned NULL,
			fcp int(10) unsigned NULL,
			ttfb int(10) unsigned NULL,
			pload int(10) unsigned NULL,
			PRIMARY KEY  (id),
			KEY time (time),
			KEY path (path)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'trp_rum_db', self::DB );
	}

	/**
	 * Daily clean-up and summary.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'trp_rum_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'trp_rum_daily' );
		}
	}

	/*
	 * Settings.
	 */

	/**
	 * Settings in Transara › Monitoring.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'monitoring',
			array(
				'trp_rum' => array(
					'title'       => __( 'Real visitor speed (Pro)', 'transara-pro' ),
					'description' => __( 'Measures how fast your pages really are for your visitors (Core Web Vitals) with a tiny script. Privacy-friendly: no cookies, no IP addresses and no personal data are stored, only the page address, phone or computer, the connection type and the timings. Results are under Transara › Performance.', 'transara-pro' ),
					'fields'      => array(
						'trp_rum'        => array(
							'type'    => 'checkbox',
							'label'   => __( 'Measure real visitor speed', 'transara-pro' ),
							'default' => 0,
						),
						'trp_rum_sample' => array(
							'type'        => 'number',
							'label'       => __( 'Share of visits to measure', 'transara-pro' ),
							'unit'        => '%',
							'min'         => 1,
							'max'         => 100,
							'default'     => 100,
							'description' => __( 'On busy sites, 10–25% is plenty and keeps the table small.', 'transara-pro' ),
						),
						'trp_rum_alert'  => array(
							'type'        => 'checkbox',
							'label'       => __( 'Alert me when real visitors had a poor day', 'transara-pro' ),
							'description' => __( 'Sent once when loading (LCP) or reacting to clicks (INP) turns poor for a whole day.', 'transara-pro' ),
							'default'     => 0,
						),
					),
				),
			),
			'speed_reports'
		);
	}

	/*
	 * Collecting.
	 */

	/**
	 * The script on the front end. The same for every visitor, so it works on cached pages.
	 */
	public static function enqueue() {
		if ( ! Transara_Settings::on( 'trp_rum' ) || is_admin() || current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_enqueue_script(
			'trp-rum',
			TRP_URL . 'assets/js/rum.js',
			array(),
			TRP_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script(
			'trp-rum',
			'window.trpRum=' . wp_json_encode(
				array(
					'url'    => esc_url_raw( rest_url( 'trp/v1/rum' ) ),
					'sample' => self::sample(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Share of visits measured (1–100).
	 *
	 * @return int
	 */
	private static function sample() {
		return max( 1, min( 100, (int) Transara_Settings::get( 'trp_rum_sample' ) ) );
	}

	/**
	 * REST route for the beacons.
	 */
	public static function routes() {
		register_rest_route(
			'trp/v1',
			'/rum',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'collect' ),
				// Visitors are anonymous: the data is checked and limited per address in collect().
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * One visit's numbers.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function collect( $request ) {
		if ( ! Transara_Settings::on( 'trp_rum' ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 403 );
		}
		$body = (string) $request->get_body();
		if ( '' === $body || strlen( $body ) > 2048 ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}
		$row = self::validate( json_decode( $body, true ) );
		if ( ! $row ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}
		if ( ! self::rate_ok() ) {
			return new WP_REST_Response( array( 'ok' => false ), 429 );
		}
		self::maybe_install();
		global $wpdb;
		$wpdb->insert( self::table(), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		return new WP_REST_Response( null, 204 );
	}

	/**
	 * Check and clean a beacon.
	 *
	 * @param mixed $d Decoded JSON.
	 * @return array|false Row, or false when it is not valid.
	 */
	public static function validate( $d ) {
		if ( ! is_array( $d ) || empty( $d['p'] ) || ! is_string( $d['p'] ) ) {
			return false;
		}
		$path = (string) wp_parse_url( $d['p'], PHP_URL_PATH );
		if ( '' === $path || '/' !== $path[0] ) {
			return false;
		}
		$path = substr( preg_replace( '#[^A-Za-z0-9\-._~%!$&\'()*+,;=:@/]#', '', $path ), 0, 191 );
		$conn = isset( $d['c'] ) && is_string( $d['c'] ) && preg_match( '/^(slow-2g|2g|3g|4g|5g)$/', $d['c'] ) ? $d['c'] : '';
		$row  = array(
			'time'   => time(),
			'path'   => $path,
			'device' => isset( $d['d'] ) && 'mobile' === $d['d'] ? 'mobile' : 'desktop',
			'conn'   => $conn,
		);
		$max  = array(
			'lcp'  => 120000,
			'inp'  => 60000,
			'fcp'  => 120000,
			'ttfb' => 120000,
			'load' => 300000,
		);
		$any  = false;
		foreach ( $max as $k => $limit ) {
			$col         = 'load' === $k ? 'pload' : $k;
			$row[ $col ] = null;
			if ( isset( $d[ $k ] ) && is_numeric( $d[ $k ] ) && $d[ $k ] >= 0 && $d[ $k ] <= $limit ) {
				$row[ $col ] = (int) round( $d[ $k ] );
				$any         = true;
			}
		}
		$row['cls'] = null;
		if ( isset( $d['cls'] ) && is_numeric( $d['cls'] ) && $d['cls'] >= 0 && $d['cls'] <= 50 ) {
			$row['cls'] = round( (float) $d['cls'], 4 );
			$any        = true;
		}
		return $any ? $row : false;
	}

	/**
	 * At most 30 beacons per visitor address in 10 minutes. The address is only used as a hashed,
	 * short-lived counter key and is never stored with the data.
	 *
	 * @return bool
	 */
	private static function rate_ok() {
		$ip  = class_exists( 'TRP_Firewall' ) ? TRP_Firewall::ip() : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$key = 'trp_rum_rl_' . substr( wp_hash( $ip ), 0, 16 );
		if ( wp_using_ext_object_cache() ) {
			$n = (int) wp_cache_get( $key, 'transara' );
			wp_cache_set( $key, $n + 1, 'transara', 10 * MINUTE_IN_SECONDS );
		} else {
			$n = (int) get_transient( $key );
			set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
		}
		return $n < self::RATE_MAX;
	}

	/*
	 * Numbers.
	 */

	/**
	 * Grade of a value: is-ok, is-warn, is-bad, or '' when there is no Google rating.
	 *
	 * @param string     $metric Metric.
	 * @param float|null $v      Value.
	 * @return string
	 */
	public static function grade( $metric, $v ) {
		if ( null === $v || ! isset( self::$limits[ $metric ] ) ) {
			return '';
		}
		list( $good, $poor ) = self::$limits[ $metric ];
		return $v <= $good ? 'is-ok' : ( $v <= $poor ? 'is-warn' : 'is-bad' );
	}

	/**
	 * Metric labels.
	 *
	 * @return array
	 */
	public static function metrics() {
		return array(
			'lcp'   => __( 'Largest Contentful Paint (LCP): main content shown', 'transara-pro' ),
			'inp'   => __( 'Interaction to Next Paint (INP): reacts to clicks and taps', 'transara-pro' ),
			'cls'   => __( 'Cumulative Layout Shift (CLS): page jumps around', 'transara-pro' ),
			'fcp'   => __( 'First Contentful Paint (FCP): first thing shown', 'transara-pro' ),
			'ttfb'  => __( 'Time to First Byte (TTFB): server answer', 'transara-pro' ),
			'pload' => __( 'Page fully loaded', 'transara-pro' ),
		);
	}

	/**
	 * A value for people.
	 *
	 * @param string     $metric Metric.
	 * @param float|null $v      Value.
	 * @return string
	 */
	public static function show( $metric, $v ) {
		if ( null === $v ) {
			return '—';
		}
		if ( 'cls' === $metric ) {
			return number_format_i18n( (float) $v, 2 );
		}
		return $v >= 1000 ? number_format_i18n( $v / 1000, 1 ) . ' s' : number_format_i18n( (int) $v ) . ' ms';
	}

	/**
	 * 75th percentiles between two times, for all visits and per device.
	 *
	 * @param int      $from    Start (Unix time).
	 * @param int      $to      End (Unix time, excluded).
	 * @param string[] $metrics Columns.
	 * @return array device (all, mobile, desktop) => [ n => visits, metric => p75 or null ].
	 */
	public static function stats( $from, $to, $metrics ) {
		global $wpdb;
		$t      = self::table();
		$counts = array();
		$cols   = implode( ', ', array_fill( 0, count( $metrics ), 'COUNT(%i) AS %i' ) );
		$args   = array();
		foreach ( $metrics as $m ) {
			$args[] = $m;
			$args[] = $m;
		}
		$args[] = $t;
		$args[] = $from;
		$args[] = $to;
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT device, COUNT(*) AS n, ' . $cols . ' FROM %i WHERE time >= %d AND time < %d GROUP BY device', $args ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; only placeholders are added to the query.
		$out    = array();
		foreach ( array( 'all', 'mobile', 'desktop' ) as $dev ) {
			$out[ $dev ] = array( 'n' => 0 );
			foreach ( $metrics as $m ) {
				$counts[ $dev ][ $m ] = 0;
			}
		}
		foreach ( (array) $rows as $r ) {
			$dev               = 'mobile' === $r['device'] ? 'mobile' : 'desktop';
			$out[ $dev ]['n'] += (int) $r['n'];
			$out['all']['n']  += (int) $r['n'];
			foreach ( $metrics as $m ) {
				$counts[ $dev ][ $m ] += (int) $r[ $m ];
				$counts['all'][ $m ]  += (int) $r[ $m ];
			}
		}
		foreach ( $out as $dev => $unused ) {
			foreach ( $metrics as $m ) {
				$n = $counts[ $dev ][ $m ];
				if ( ! $n ) {
					$out[ $dev ][ $m ] = null;
					continue;
				}
				$offset = (int) ceil( 0.75 * $n ) - 1;
				if ( 'all' === $dev ) {
					$v = $wpdb->get_var( $wpdb->prepare( 'SELECT %i FROM %i WHERE time >= %d AND time < %d AND %i IS NOT NULL ORDER BY %i LIMIT 1 OFFSET %d', $m, $t, $from, $to, $m, $m, $offset ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
				} else {
					$v = $wpdb->get_var( $wpdb->prepare( 'SELECT %i FROM %i WHERE time >= %d AND time < %d AND device = %s AND %i IS NOT NULL ORDER BY %i LIMIT 1 OFFSET %d', $m, $t, $from, $to, $dev, $m, $m, $offset ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
				}
				$out[ $dev ][ $m ] = null === $v ? null : ( 'cls' === $m ? (float) $v : (int) $v );
			}
		}
		return $out;
	}

	/**
	 * Pages with the slowest real visits (75th percentile, at least 3 visits).
	 *
	 * @param int $from Start.
	 * @return array[]
	 */
	public static function worst_pages( $from ) {
		global $wpdb;
		$t     = self::table();
		$paths = $wpdb->get_col( $wpdb->prepare( 'SELECT path FROM %i WHERE time >= %d GROUP BY path HAVING COUNT(*) >= 3 ORDER BY COUNT(*) DESC LIMIT 50', $t, $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		if ( ! $paths ) {
			return array();
		}
		$in   = implode( ',', array_fill( 0, count( $paths ), '%s' ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT path, lcp, inp, cls FROM %i WHERE time >= %d AND path IN ({$in}) ORDER BY id DESC LIMIT 20000", array_merge( array( $t, $from ), $paths ) ), ARRAY_N ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; $in holds only %s placeholders, built above.
		$vals = array();
		foreach ( (array) $rows as $r ) {
			$vals[ $r[0] ]['n'] = isset( $vals[ $r[0] ]['n'] ) ? $vals[ $r[0] ]['n'] + 1 : 1;
			foreach ( array(
				1 => 'lcp',
				2 => 'inp',
				3 => 'cls',
			) as $i => $m ) {
				if ( null !== $r[ $i ] ) {
					$vals[ $r[0] ][ $m ][] = (float) $r[ $i ];
				}
			}
		}
		$out = array();
		foreach ( $vals as $path => $v ) {
			$row = array(
				'path' => $path,
				'n'    => $v['n'],
			);
			$bad = 0;
			foreach ( array( 'lcp', 'inp', 'cls' ) as $m ) {
				$row[ $m ] = empty( $v[ $m ] ) ? null : self::p75( $v[ $m ] );
				if ( null !== $row[ $m ] ) {
					$bad = max( $bad, $row[ $m ] / self::$limits[ $m ][1] );
				}
			}
			$row['bad'] = $bad;
			$out[]      = $row;
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['bad'] <=> $a['bad'];
			}
		);
		return array_slice( $out, 0, 15 );
	}

	/**
	 * 75th percentile of a list.
	 *
	 * @param float[] $values Values.
	 * @return float
	 */
	public static function p75( $values ) {
		sort( $values );
		return $values[ max( 0, (int) ceil( 0.75 * count( $values ) ) - 1 ) ];
	}

	/**
	 * Visits per connection type.
	 *
	 * @param int $from Start.
	 * @return array type => visits.
	 */
	private static function connections( $from ) {
		global $wpdb;
		$t    = self::table();
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT conn, COUNT(*) AS n FROM %i WHERE time >= %d GROUP BY conn ORDER BY n DESC', $t, $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ '' === $r->conn ? __( 'unknown', 'transara-pro' ) : $r->conn ] = (int) $r->n;
		}
		return $out;
	}

	/*
	 * Days.
	 */

	/**
	 * Start of the local day that contains a time.
	 *
	 * @param int $time Unix time.
	 * @return int
	 */
	private static function day_start( $time ) {
		$d = new DateTime( '@' . $time );
		$d->setTimezone( wp_timezone() );
		$d->setTime( 0, 0, 0 );
		return $d->getTimestamp();
	}

	/**
	 * Daily summaries for the last 30 days (finished days are kept, missing ones are worked out).
	 *
	 * @return array Y-m-d => summary.
	 */
	public static function days() {
		$days  = get_option( self::DAYS );
		$days  = is_array( $days ) ? $days : array();
		$today = self::day_start( time() );
		$out   = array();
		$start = time();
		for ( $i = self::KEEP - 1; $i >= 1; $i-- ) {
			$from = self::day_start( $today - $i * DAY_IN_SECONDS + 2 * HOUR_IN_SECONDS );
			$key  = wp_date( 'Y-m-d', $from );
			if ( ! isset( $days[ $key ] ) && time() - $start < 15 ) {
				$days[ $key ] = self::stats( $from, self::day_start( $from + DAY_IN_SECONDS + 2 * HOUR_IN_SECONDS ), array( 'lcp', 'inp', 'cls' ) );
			}
			if ( isset( $days[ $key ] ) ) {
				$out[ $key ] = $days[ $key ];
			}
		}
		update_option( self::DAYS, $out, false );
		$out[ wp_date( 'Y-m-d', $today ) ] = self::stats( $today, time() + 1, array( 'lcp', 'inp', 'cls' ) );
		return $out;
	}

	/**
	 * Daily task: remove visits older than 30 days, summarise yesterday and alert when it was poor.
	 */
	public static function daily() {
		global $wpdb;
		if ( self::DB !== get_option( 'trp_rum_db' ) ) {
			return;
		}
		$cut = time() - self::KEEP * DAY_IN_SECONDS;
		for ( $i = 0; $i < 50; $i++ ) {
			$gone = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE time < %d LIMIT 5000', self::table(), $cut ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table, pruned in batches.
			if ( $gone < 5000 ) {
				break;
			}
		}
		$days = self::days();
		if ( ! Transara_Settings::on( 'trp_rum' ) || ! Transara_Settings::on( 'trp_rum_alert' ) ) {
			return;
		}
		$today     = self::day_start( time() );
		$yesterday = wp_date( 'Y-m-d', $today - 12 * HOUR_IN_SECONDS );
		$before    = wp_date( 'Y-m-d', $today - 36 * HOUR_IN_SECONDS );
		self::maybe_alert( $yesterday, isset( $days[ $yesterday ] ) ? $days[ $yesterday ] : null, isset( $days[ $before ] ) ? $days[ $before ] : null );
	}

	/**
	 * Alert when LCP or INP turned poor for a day (and was not poor the day before).
	 *
	 * @param string     $day    Y-m-d.
	 * @param array|null $stats  That day's summary.
	 * @param array|null $before The day before.
	 * @return bool Whether an alert was sent.
	 */
	public static function maybe_alert( $day, $stats, $before ) {
		if ( ! $stats || $stats['all']['n'] < 20 || get_option( 'trp_rum_alerted' ) === $day ) {
			return false;
		}
		$lines = array();
		foreach ( array( 'lcp', 'inp' ) as $m ) {
			$poor_now    = 'is-bad' === self::grade( $m, $stats['all'][ $m ] );
			$poor_before = $before && 'is-bad' === self::grade( $m, $before['all'][ $m ] );
			if ( $poor_now && ! $poor_before ) {
				/* translators: 1: metric, 2: value, 3: limit. */
				$lines[] = sprintf( __( '%1$s was %2$s (75th percentile, the number Google uses). Google calls anything over %3$s poor.', 'transara-pro' ), strtoupper( $m ), self::show( $m, $stats['all'][ $m ] ), self::show( $m, self::$limits[ $m ][1] ) );
			}
		}
		if ( ! $lines ) {
			return false;
		}
		update_option( 'trp_rum_alerted', $day, false );
		array_unshift(
			$lines,
			/* translators: %s: date. */
			sprintf( __( 'Your pages were slow for real visitors on %s.', 'transara-pro' ), $day )
		);
		/* translators: %d: visits. */
		$lines[] = sprintf( __( 'Based on %d visits.', 'transara-pro' ), $stats['all']['n'] );
		/* translators: %s: link. */
		$lines[] = sprintf( __( 'Details: %s', 'transara-pro' ), admin_url( 'admin.php?page=' . self::PAGE ) );
		/* translators: %s: site name. */
		$subject = sprintf( __( 'Slow for real visitors: %s', 'transara-pro' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		Transara_Alerts::send(
			'rum_poor',
			$subject,
			$lines,
			array(
				'day' => $day,
				'lcp' => $stats['all']['lcp'],
				'inp' => $stats['all']['inp'],
			)
		);
		return true;
	}

	/*
	 * Screen.
	 */

	/**
	 * The Performance tab.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function pages( $pages ) {
		$pages[ self::PAGE ] = array( __( 'Performance', 'transara-pro' ), array( __CLASS__, 'page' ) );
		return $pages;
	}

	/**
	 * This module's view.
	 *
	 * @param array $views Views.
	 * @return array
	 */
	public static function views( $views ) {
		$views['visitors'] = array( __( 'Visitor speed', 'transara-pro' ), array( __CLASS__, 'view' ) );
		return $views;
	}

	/**
	 * Address of a view.
	 *
	 * @param string $view View.
	 * @param array  $args More arguments.
	 * @return string
	 */
	public static function url( $view, $args = array() ) {
		return add_query_arg( array_merge( array( 'view' => $view ), $args ), admin_url( 'admin.php?page=' . self::PAGE ) );
	}

	/**
	 * Performance screen: views on the side.
	 */
	public static function page() {
		/**
		 * Views of the Performance screen: key => [ title, callback ].
		 *
		 * @param array $views Views.
		 */
		$views   = (array) apply_filters( 'trp_performance_views', array() );
		$current = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the view to show.
		if ( ! isset( $views[ $current ] ) ) {
			$current = (string) key( $views );
		}
		Transara_Admin::header( self::PAGE );
		echo '<div class="transara-layout trp-perf"><nav class="trp-side" aria-label="' . esc_attr__( 'Sections', 'transara-pro' ) . '">';
		foreach ( $views as $key => $view ) {
			echo '<a href="' . esc_url( self::url( $key ) ) . '"' . ( $key === $current ? ' class="is-on" aria-current="page"' : '' ) . '>' . esc_html( $view[0] ) . '</a>';
		}
		echo '</nav><div class="transara-main">';
		if ( isset( $views[ $current ] ) && is_callable( $views[ $current ][1] ) ) {
			call_user_func( $views[ $current ][1] );
		}
		echo '</div></div>';
		Transara_Admin::footer();
	}

	/**
	 * Visitor speed view.
	 */
	public static function view() {
		$periods = array(
			1  => __( 'Last 24 hours', 'transara-pro' ),
			7  => __( 'Last 7 days', 'transara-pro' ),
			30 => __( 'Last 30 days', 'transara-pro' ),
		);
		$period  = isset( $_GET['period'] ) ? absint( $_GET['period'] ) : 7; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the period to show.
		$period  = isset( $periods[ $period ] ) ? $period : 7;
		$on      = Transara_Settings::on( 'trp_rum' );
		$set_url = admin_url( 'admin.php?page=transara-monitoring#transara-trp_rum' );

		echo '<section class="transara-card"><h2>' . esc_html__( 'Visitor speed', 'transara-pro' ) . '</h2>';
		echo '<p class="transara-card__lead">' . esc_html__( 'How fast your pages are for real visitors, measured in their own browsers. The numbers show the 75th percentile: 3 out of 4 visits were this fast or faster. That is the number Google uses for Core Web Vitals.', 'transara-pro' ) . '</p>';
		if ( ! $on ) {
			echo '<p class="transara-warn">' . esc_html__( 'Measuring is off.', 'transara-pro' ) . ' <a href="' . esc_url( $set_url ) . '">' . esc_html__( 'Turn it on in Monitoring settings', 'transara-pro' ) . '</a></p>';
		} else {
			/* translators: %d: percent. */
			echo '<p>' . esc_html( sprintf( __( 'Measuring %d%% of visits. Privacy-friendly: no cookies, no IP addresses and no personal data are stored. Data older than 30 days is removed.', 'transara-pro' ), self::sample() ) ) . ' <a href="' . esc_url( $set_url ) . '">' . esc_html__( 'Settings', 'transara-pro' ) . '</a></p>';
		}
		echo '<p>';
		foreach ( $periods as $days => $label ) {
			echo $days === $period ? '<strong>' . esc_html( $label ) . '</strong>' : '<a href="' . esc_url( self::url( 'visitors', array( 'period' => $days ) ) ) . '">' . esc_html( $label ) . '</a>';
			echo ' &nbsp; ';
		}
		echo '</p></section>';

		if ( self::DB !== get_option( 'trp_rum_db' ) ) {
			return;
		}
		$from  = time() - $period * DAY_IN_SECONDS;
		$stats = self::stats( $from, time() + 1, array_keys( self::metrics() ) );
		if ( ! $stats['all']['n'] ) {
			echo '<section class="transara-card"><p>' . esc_html__( 'No visits measured in this period yet. Numbers appear after the first visitors leave a page.', 'transara-pro' ) . '</p></section>';
			return;
		}

		// Core Web Vitals per device.
		echo '<section class="transara-card"><h2>' . esc_html__( 'Core Web Vitals', 'transara-pro' ) . '</h2>';
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Measure', 'transara-pro' ) . '</th>';
		$devs = array(
			'mobile'  => __( 'Phones', 'transara-pro' ),
			'desktop' => __( 'Computers', 'transara-pro' ),
			'all'     => __( 'All visits', 'transara-pro' ),
		);
		foreach ( $devs as $dev => $label ) {
			/* translators: %s: number of visits. */
			echo '<th>' . esc_html( $label ) . '<br /><span class="description">' . esc_html( sprintf( _n( '%s visit', '%s visits', $stats[ $dev ]['n'], 'transara-pro' ), number_format_i18n( $stats[ $dev ]['n'] ) ) ) . '</span></th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( self::metrics() as $m => $label ) {
			echo '<tr><td>' . esc_html( $label ) . '</td>';
			foreach ( $devs as $dev => $unused ) {
				$v = $stats[ $dev ][ $m ];
				echo '<td>' . ( null === $v ? '—' : '<span class="transara-pill ' . esc_attr( self::grade( $m, $v ) ) . '">' . esc_html( self::show( $m, $v ) ) . '</span>' ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
		echo '<p class="description"><span class="transara-pill is-ok">' . esc_html__( 'Good', 'transara-pro' ) . '</span> <span class="transara-pill is-warn">' . esc_html__( 'Needs work', 'transara-pro' ) . '</span> <span class="transara-pill is-bad">' . esc_html__( 'Poor', 'transara-pro' ) . '</span> ' . esc_html__( 'Google\'s limits: LCP 2.5 s / 4 s, INP 200 ms / 500 ms, CLS 0.1 / 0.25, FCP 1.8 s / 3 s, TTFB 0.8 s / 1.8 s.', 'transara-pro' ) . '</p>';
		$conns = self::connections( $from );
		if ( $conns ) {
			$parts = array();
			foreach ( $conns as $c => $n ) {
				$parts[] = $c . ' ' . number_format_i18n( 100 * $n / max( 1, $stats['all']['n'] ) ) . '%';
			}
			echo '<p class="description">' . esc_html__( 'Connections:', 'transara-pro' ) . ' ' . esc_html( implode( ', ', $parts ) ) . '</p>';
		}
		echo '</section>';

		// Daily trend.
		$days = self::days();
		echo '<div class="transara-grid transara-grid--wide">';
		echo '<section class="transara-card"><h2>' . esc_html__( 'Main content shown (LCP), per day', 'transara-pro' ) . '</h2>' . self::chart( $days, 'lcp' ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built from numbers and escaped text.
		echo '<section class="transara-card"><h2>' . esc_html__( 'Reacts to clicks (INP), per day', 'transara-pro' ) . '</h2>' . self::chart( $days, 'inp' ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built from numbers and escaped text.
		echo '</div>';

		// Worst pages.
		$worst = self::worst_pages( $from );
		echo '<section class="transara-card"><h2>' . esc_html__( 'Slowest pages', 'transara-pro' ) . '</h2>';
		if ( ! $worst ) {
			echo '<p>' . esc_html__( 'Pages appear here once they have at least 3 measured visits.', 'transara-pro' ) . '</p></section>';
			return;
		}
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Page', 'transara-pro' ) . '</th><th>LCP</th><th>INP</th><th>CLS</th><th>' . esc_html__( 'Visits', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $worst as $r ) {
			echo '<tr><td><a href="' . esc_url( home_url( $r['path'] ) ) . '" target="_blank" rel="noopener">' . esc_html( urldecode( $r['path'] ) ) . '</a></td>';
			foreach ( array( 'lcp', 'inp', 'cls' ) as $m ) {
				echo '<td>' . ( null === $r[ $m ] ? '—' : '<span class="transara-pill ' . esc_attr( self::grade( $m, $r[ $m ] ) ) . '">' . esc_html( self::show( $m, $r[ $m ] ) ) . '</span>' ) . '</td>';
			}
			echo '<td>' . esc_html( number_format_i18n( $r['n'] ) ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	/**
	 * Daily bars (SVG), coloured by Google's limits.
	 *
	 * @param array  $days   Y-m-d => summary.
	 * @param string $metric lcp or inp.
	 * @return string
	 */
	public static function chart( $days, $metric ) {
		$vals = array();
		foreach ( $days as $day => $s ) {
			if ( isset( $s['all'][ $metric ] ) && null !== $s['all'][ $metric ] ) {
				$vals[ $day ] = $s['all'][ $metric ];
			}
		}
		if ( ! $vals ) {
			return '<p class="description">' . esc_html__( 'No data yet.', 'transara-pro' ) . '</p>';
		}
		$w      = 600;
		$h      = 140;
		$slots  = self::KEEP;
		$bw     = $w / $slots;
		$max    = max( max( $vals ), self::$limits[ $metric ][1] * 1.1 );
		$colors = array(
			'is-ok'   => '#16a34a',
			'is-warn' => '#d97706',
			'is-bad'  => '#dc2626',
		);
		$today  = self::day_start( time() );
		$svg    = '<svg viewBox="0 0 ' . $w . ' ' . ( $h + 18 ) . '" style="width:100%;height:auto;max-height:200px" role="img" aria-label="' . esc_attr__( 'Daily chart', 'transara-pro' ) . '">';
		foreach ( array( 0, 1 ) as $i ) {
			$y    = round( $h - self::$limits[ $metric ][ $i ] / $max * $h, 1 );
			$svg .= '<line x1="0" x2="' . $w . '" y1="' . $y . '" y2="' . $y . '" stroke="' . ( $i ? '#dc2626' : '#16a34a' ) . '" stroke-dasharray="4 4" opacity=".5" />';
		}
		for ( $i = 0; $i < $slots; $i++ ) {
			$day = wp_date( 'Y-m-d', self::day_start( $today - ( $slots - 1 - $i ) * DAY_IN_SECONDS + 2 * HOUR_IN_SECONDS ) );
			if ( ! isset( $vals[ $day ] ) ) {
				continue;
			}
			$v    = $vals[ $day ];
			$bh   = max( 2, round( $v / $max * $h, 1 ) );
			$svg .= '<rect x="' . round( $i * $bw + 1, 1 ) . '" y="' . round( $h - $bh, 1 ) . '" width="' . round( $bw - 2, 1 ) . '" height="' . $bh . '" rx="2" fill="' . esc_attr( $colors[ self::grade( $metric, $v ) ] ) . '"><title>' . esc_html( $day . ': ' . self::show( $metric, $v ) . ' (' . number_format_i18n( $days[ $day ]['all']['n'] ) . ')' ) . '</title></rect>';
		}
		$first = wp_date( get_option( 'date_format' ), $today - ( $slots - 1 ) * DAY_IN_SECONDS );
		$svg  .= '<text x="0" y="' . ( $h + 15 ) . '" font-size="11" fill="#5b6476">' . esc_html( $first ) . '</text>';
		$svg  .= '<text x="' . $w . '" y="' . ( $h + 15 ) . '" font-size="11" fill="#5b6476" text-anchor="end">' . esc_html__( 'Today', 'transara-pro' ) . '</text>';
		$svg  .= '<text x="4" y="12" font-size="11" fill="#5b6476">' . esc_html( self::show( $metric, $max ) ) . '</text></svg>';
		return $svg;
	}
}
