<?php
/**
 * Links and "not found" pages: a log of the addresses visitors could not find (with the page they came
 * from), a redirect manager (301, 302 and 410, exact addresses or everything under a folder, CSV import
 * and export), automatic redirects when a page's address changes, and a weekly background check of the
 * links and images in your posts, pages and products, with one-click "Unlink" and "Edit URL".
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Broken links, 404 log and redirects.
 */
class TRP_Links {

	const DB_VERSION = 1;
	const PAGE       = 'transara-links';
	const CRAWL      = 'trp_links_crawl';
	const MAP        = 'trp_redirect_map';
	const HOURS      = 'trp_404_hours';
	const SUMMARY_AT = 'trp_links_summary_at';
	const PROBE_RE   = '#(wp-config|\.env(\.|$|/)|/\.git|/\.svn|/\.hg|\.htaccess|\.htpasswd|\.ds_store|phpmyadmin|/pma/|\.sql(\.|$)|\.bak$|\.old$|\.swp$|\.ini$|\.log$|/cgi-bin/|/\.aws|/vendor/|/node_modules/|\.aspx?$|\.jsp$|\.cgi$|\.php\d?(/|$)|/wp-includes/|/wp-admin/|/xmlrpc|/\.well-known/(?!assetlinks|apple|security|change-password))#i';
	const BOT_RE     = '#bot|crawl|spider|slurp|curl|wget|python|java/|go-http|httpclient|okhttp|axios|scrapy|headless|facebookexternalhit|preview|monitor|libwww|php/|^$#i';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'transara_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'template_redirect', array( __CLASS__, 'apply_redirects' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'log_404' ), 20 );
		add_action( 'post_updated', array( __CLASS__, 'on_post_updated' ), 10, 3 );
		add_action( 'save_post', array( __CLASS__, 'on_save_post' ), 20, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'on_deleted_post' ) );
		add_action( 'trp_links_weekly', array( __CLASS__, 'weekly' ) );
		add_action( 'trp_links_daily', array( __CLASS__, 'prune' ) );
		add_action( 'trp_links_batch', array( __CLASS__, 'batch' ) );
		foreach ( array( 'redirect_add', 'redirect_delete', 'export', 'import', '404_delete', '404_clear', 'crawl', 'unlink', 'edit', 'recheck' ) as $action ) {
			add_action( 'admin_post_trp_links_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
	}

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
				'trp_links' => array(
					'title'       => __( 'Links and "not found" pages (Pro)', 'transara-pro' ),
					'description' => __( 'Find broken links in your content and addresses visitors could not find, and send them to the right page. See Transara › Links & 404s.', 'transara-pro' ),
					'fields'      => array(
						'trp_404_log'          => array(
							'type'    => 'checkbox',
							'label'   => __( 'Keep a list of "not found" (404) pages', 'transara-pro' ),
							'default' => 1,
						),
						'trp_404_probes'       => array(
							'type'        => 'select',
							'label'       => __( 'Attack probes', 'transara-pro' ),
							'description' => __( 'Bots try addresses such as wp-config.php or .env to find weak sites. They are not real broken links.', 'transara-pro' ),
							'options'     => array(
								'hide' => __( 'Keep them, hidden from the list', 'transara-pro' ),
								'skip' => __( 'Don\'t keep them', 'transara-pro' ),
							),
							'default'     => 'hide',
						),
						'trp_links_crawl'      => array(
							'type'        => 'checkbox',
							'label'       => __( 'Check the links and images in my content every week', 'transara-pro' ),
							'description' => __( 'Runs in the background, a few links at a time.', 'transara-pro' ),
							'default'     => 1,
						),
						'trp_links_external'   => array(
							'type'        => 'checkbox',
							'label'       => __( 'Also check links to other websites', 'transara-pro' ),
							'description' => __( 'Each linked website gets a short request from your server, about once a week.', 'transara-pro' ),
							'default'     => 1,
						),
						'trp_links_page_slugs' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Add a redirect when the address of a published page changes', 'transara-pro' ),
							'description' => __( 'WordPress already does this for posts.', 'transara-pro' ),
							'default'     => 1,
						),
						'trp_links_weekly'     => array(
							'type'    => 'checkbox',
							'label'   => __( 'Send a weekly summary of new broken links and top "not found" pages', 'transara-pro' ),
							'default' => 1,
						),
						'trp_404_spike'        => array(
							'type'    => 'checkbox',
							'label'   => __( 'Alert me when "not found" pages suddenly jump (10 times more than usual in an hour)', 'transara-pro' ),
							'default' => 1,
						),
					),
				),
			)
		);
	}

	/**
	 * Page in the Transara menu.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function pages( $pages ) {
		$pages[ self::PAGE ] = array( __( 'Links & 404s', 'transara-pro' ), array( __CLASS__, 'page' ) );
		return $pages;
	}

	/*
	 * Tables and events.
	 */

	/**
	 * Table name.
	 *
	 * @param string $name 404, redirects or links.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'trp_' . $name;
	}

	/**
	 * Create the tables when needed.
	 */
	public static function maybe_install() {
		if ( (int) get_option( 'trp_links_db' ) >= self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta(
			'CREATE TABLE ' . self::table( '404' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			path varchar(200) NOT NULL DEFAULT '',
			referrer varchar(255) NOT NULL DEFAULT '',
			bot tinyint(1) NOT NULL DEFAULT 0,
			probe tinyint(1) NOT NULL DEFAULT 0,
			hits int(10) unsigned NOT NULL DEFAULT 0,
			first_seen int(10) unsigned NOT NULL DEFAULT 0,
			last_seen int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY path (path(191)),
			KEY last_seen (last_seen)
			) $c;
			CREATE TABLE " . self::table( 'redirects' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			source varchar(255) NOT NULL DEFAULT '',
			target varchar(500) NOT NULL DEFAULT '',
			type smallint(3) unsigned NOT NULL DEFAULT 301,
			hits int(10) unsigned NOT NULL DEFAULT 0,
			last_hit int(10) unsigned NOT NULL DEFAULT 0,
			auto tinyint(1) NOT NULL DEFAULT 0,
			created int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY source (source(191))
			) $c;
			CREATE TABLE " . self::table( 'links' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url_hash char(32) NOT NULL DEFAULT '',
			url text NOT NULL,
			kind varchar(10) NOT NULL DEFAULT 'link',
			internal tinyint(1) NOT NULL DEFAULT 0,
			state varchar(10) NOT NULL DEFAULT 'new',
			status smallint(5) NOT NULL DEFAULT 0,
			error varchar(255) NOT NULL DEFAULT '',
			posts text NOT NULL,
			last_checked int(10) unsigned NOT NULL DEFAULT 0,
			first_broken int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY url_hash (url_hash),
			KEY state (state)
			) $c;"
		);
		update_option( 'trp_links_db', self::DB_VERSION, false );
	}

	/**
	 * Background events.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'trp_links_weekly' ) ) {
			wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'weekly', 'trp_links_weekly' );
		}
		if ( ! wp_next_scheduled( 'trp_links_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'trp_links_daily' );
		}
	}

	/**
	 * Stop the background work.
	 */
	public static function deactivate() {
		foreach ( array( 'trp_links_weekly', 'trp_links_daily', 'trp_links_batch' ) as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}
	}

	/**
	 * Remove the tables and options.
	 */
	public static function uninstall() {
		global $wpdb;
		self::deactivate();
		foreach ( array( '404', 'redirects', 'links' ) as $name ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table( $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Removing our own tables on uninstall.
		}
		foreach ( array( 'trp_links_db', self::CRAWL, self::MAP, self::HOURS, self::SUMMARY_AT ) as $option ) {
			delete_option( $option );
		}
	}

	/**
	 * Whether our tables exist.
	 *
	 * @return bool
	 */
	private static function ready() {
		return (int) get_option( 'trp_links_db' ) >= self::DB_VERSION;
	}

	/*
	 * Redirects.
	 */

	/**
	 * Clean a path for matching: starts with /, no trailing slash, lower case.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	public static function norm_path( $path ) {
		$path = strtolower( rawurldecode( (string) $path ) );
		$path = '/' . ltrim( $path, '/' );
		return '/' === $path ? '/' : untrailingslashit( $path );
	}

	/**
	 * Turn what the site owner typed into a source path ("/old-page/", "/old/*", or a full address on this site).
	 *
	 * @param string $source Source.
	 * @return string '' when not valid.
	 */
	public static function clean_source( $source ) {
		$source = trim( sanitize_text_field( (string) $source ) );
		if ( preg_match( '#^https?://#i', $source ) ) {
			if ( self::host( $source ) !== self::host( home_url() ) ) {
				return '';
			}
			$query  = (string) wp_parse_url( $source, PHP_URL_QUERY );
			$source = (string) wp_parse_url( $source, PHP_URL_PATH ) . ( '' !== $query ? '?' . $query : '' );
		}
		if ( '' === $source ) {
			return '';
		}
		$source = '/' . ltrim( $source, '/' );
		return substr( preg_replace( '/\s+/', '', $source ), 0, 255 );
	}

	/**
	 * Clean a target address (relative paths become full addresses on this site).
	 *
	 * @param string $target Target.
	 * @return string
	 */
	public static function clean_target( $target ) {
		$target = trim( (string) $target );
		if ( '' === $target ) {
			return '';
		}
		if ( 0 === strpos( $target, '/' ) && 0 !== strpos( $target, '//' ) ) {
			$target = self::origin() . $target;
		}
		return substr( esc_url_raw( $target, array( 'http', 'https' ) ), 0, 500 );
	}

	/**
	 * Scheme and host of the site ("https://example.com").
	 *
	 * @return string
	 */
	private static function origin() {
		$home = wp_parse_url( home_url() );
		return ( isset( $home['scheme'] ) ? $home['scheme'] : 'https' ) . '://' . ( isset( $home['host'] ) ? $home['host'] : '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	}

	/**
	 * Host without "www.".
	 *
	 * @param string $url Address.
	 * @return string
	 */
	private static function host( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
	}

	/**
	 * Add a redirect.
	 *
	 * @param string $source Source path.
	 * @param string $target Target address.
	 * @param int    $type   301, 302 or 410.
	 * @param int    $auto   Added automatically.
	 * @return int|false ID.
	 */
	public static function add_redirect( $source, $target, $type = 301, $auto = 0 ) {
		global $wpdb;
		self::maybe_install();
		$source = self::clean_source( $source );
		$type   = in_array( (int) $type, array( 301, 302, 410 ), true ) ? (int) $type : 301;
		$target = 410 === $type ? '' : self::clean_target( $target );
		if ( '' === $source || ( 410 !== $type && '' === $target ) ) {
			return false;
		}
		// Never send a page to itself.
		if ( 410 !== $type && self::host( $target ) === self::host( home_url() ) && self::norm_path( (string) wp_parse_url( $target, PHP_URL_PATH ) ) === self::norm_path( strtok( $source, '?' ) ) ) {
			return false;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own table.
		$wpdb->delete( self::table( 'redirects' ), array( 'source' => $source ) );
		$wpdb->insert(
			self::table( 'redirects' ),
			array(
				'source'  => $source,
				'target'  => $target,
				'type'    => $type,
				'auto'    => (int) $auto,
				'created' => time(),
			)
		);
		// phpcs:enable
		$id = (int) $wpdb->insert_id;
		self::rebuild_map();
		// The old address may be in the page cache.
		if ( class_exists( 'Transara_Cache' ) ) {
			$url = self::origin() . strtok( rtrim( $source, '*' ), '?' );
			if ( '*' === substr( $source, -1 ) ) {
				Transara_Cache::purge_tree( $url );
			} else {
				Transara_Cache::purge_url( $url );
			}
		}
		return $id;
	}

	/**
	 * Delete a redirect.
	 *
	 * @param int $id ID.
	 */
	public static function delete_redirect( $id ) {
		global $wpdb;
		$wpdb->delete( self::table( 'redirects' ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		self::rebuild_map();
	}

	/**
	 * All redirects.
	 *
	 * @return object[]
	 */
	public static function redirects() {
		global $wpdb;
		if ( ! self::ready() ) {
			return array();
		}
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY source', self::table( 'redirects' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Keep a fast lookup of the redirects in one option.
	 */
	public static function rebuild_map() {
		$map = array(
			'exact'  => array(),
			'prefix' => array(),
		);
		foreach ( self::redirects() as $r ) {
			$src = (string) $r->source;
			if ( '*' === substr( $src, -1 ) ) {
				$map['prefix'][ strtolower( rawurldecode( rtrim( $src, '*' ) ) ) ] = (int) $r->id;
			} elseif ( false !== strpos( $src, '?' ) ) {
				$map['exact'][ self::norm_path( strtok( $src, '?' ) ) . '?' . substr( $src, strpos( $src, '?' ) + 1 ) ] = (int) $r->id;
			} else {
				$map['exact'][ self::norm_path( $src ) ] = (int) $r->id;
			}
		}
		// Longest folder first.
		uksort(
			$map['prefix'],
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		update_option( self::MAP, $map, true );
	}

	/**
	 * Find the redirect for a request.
	 *
	 * @param string $uri Request URI (path and query).
	 * @return array|null id, rest (for folder redirects).
	 */
	public static function match( $uri ) {
		$map = get_option( self::MAP );
		if ( ! is_array( $map ) || ( empty( $map['exact'] ) && empty( $map['prefix'] ) ) ) {
			return null;
		}
		$path  = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
		$norm  = self::norm_path( $path );
		if ( '' !== $query && isset( $map['exact'][ $norm . '?' . $query ] ) ) {
			return array( $map['exact'][ $norm . '?' . $query ], '' );
		}
		if ( isset( $map['exact'][ $norm ] ) ) {
			return array( $map['exact'][ $norm ], '' );
		}
		$lower = strtolower( rawurldecode( $path ) );
		foreach ( (array) $map['prefix'] as $prefix => $id ) {
			if ( 0 === strpos( $lower, (string) $prefix ) ) {
				return array( $id, substr( $path, strlen( (string) $prefix ) ) );
			}
		}
		return null;
	}

	/**
	 * Send the visitor on (runs first on every front-end page, and before a "not found" page).
	 */
	public static function apply_redirects() {
		if ( is_admin() || ! self::ready() ) {
			return;
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$hit = '' !== $uri ? self::match( $uri ) : null;
		if ( ! $hit ) {
			return;
		}
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table( 'redirects' ), $hit[0] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table, a redirect was matched.
		if ( ! $r ) {
			return;
		}
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET hits = hits + 1, last_hit = %d WHERE id = %d', self::table( 'redirects' ), time(), $r->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table, hit counter.
		if ( 410 === (int) $r->type ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 410 );
			nocache_headers();
			$template = get_404_template();
			if ( $template ) {
				include $template;
			} else {
				echo esc_html__( 'This page has been removed.', 'transara-pro' );
			}
			exit;
		}
		$target = (string) $r->target;
		if ( '*' === substr( $target, -1 ) ) {
			$target = substr( $target, 0, -1 ) . ltrim( $hit[1], '/' );
		}
		// The site owner chose this address, which may be on another website.
		wp_redirect( $target, (int) $r->type, 'Transara' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Target set by an administrator.
		exit;
	}

	/**
	 * A published page's address changed: send the old address to the new one.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $after   Post after.
	 * @param WP_Post $before  Post before.
	 */
	public static function on_post_updated( $post_id, $after, $before ) {
		if ( ! Transara_Settings::on( 'trp_links_page_slugs' ) || 'publish' !== $after->post_status || 'publish' !== $before->post_status || ! is_post_type_hierarchical( $after->post_type ) || ! is_post_type_viewable( $after->post_type ) ) {
			return;
		}
		if ( $after->post_name === $before->post_name && (int) $after->post_parent === (int) $before->post_parent ) {
			return;
		}
		$old = (string) get_permalink( $before );
		$new = (string) get_permalink( $after );
		if ( '' === $old || '' === $new || $old === $new ) {
			return;
		}
		$old_path = (string) wp_parse_url( $old, PHP_URL_PATH );
		$new_path = (string) wp_parse_url( $new, PHP_URL_PATH );
		if ( '' === trim( $old_path, '/' ) ) {
			return;
		}
		// A page moved back to an old address: drop the redirect that now points away from it.
		global $wpdb;
		self::maybe_install();
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE source IN (%s, %s)', self::table( 'redirects' ), untrailingslashit( $new_path ), trailingslashit( $new_path ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		self::add_redirect( $old_path, $new, 301, 1 );
		// Child pages move with it.
		if ( get_children(
			array(
				'post_parent' => $post_id,
				'post_type'   => $after->post_type,
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		) ) {
			self::add_redirect( trailingslashit( $old_path ) . '*', trailingslashit( $new ) . '*', 301, 1 );
		}
	}

	/*
	 * 404 log.
	 */

	/**
	 * Whether a path looks like an attack probe.
	 *
	 * @param string $path Path.
	 * @return bool
	 */
	public static function is_probe( $path ) {
		return (bool) preg_match( self::PROBE_RE, (string) $path );
	}

	/**
	 * Record a "not found" page. Transara never caches these, so each one reaches WordPress.
	 */
	public static function log_404() {
		if ( ! is_404() || ! self::ready() || ! Transara_Settings::on( 'trp_404_log' ) ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned below.
		$path = (string) wp_parse_url( (string) $uri, PHP_URL_PATH );
		$path = substr( sanitize_text_field( '/' . ltrim( rawurldecode( $path ), '/' ) ), 0, 200 );
		$ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		self::record_404( $path, (string) wp_get_raw_referer(), $ua );
	}

	/**
	 * Save one "not found" hit.
	 *
	 * @param string $path     Path.
	 * @param string $referrer Referrer.
	 * @param string $ua       User agent.
	 */
	public static function record_404( $path, $referrer, $ua ) {
		global $wpdb;
		$probe = self::is_probe( $path ) ? 1 : 0;
		if ( $probe && 'skip' === Transara_Settings::get( 'trp_404_probes' ) ) {
			return;
		}
		$bot      = preg_match( self::BOT_RE, (string) $ua ) ? 1 : 0;
		$referrer = substr( esc_url_raw( (string) $referrer ), 0, 255 );
		$now      = time();
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (path, referrer, bot, probe, hits, first_seen, last_seen) VALUES (%s, %s, %d, %d, 1, %d, %d) ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = %d, bot = LEAST(bot, %d), referrer = IF(%s = \'\', referrer, %s)', self::table( '404' ), $path, $referrer, $bot, $probe, $now, $now, $now, $bot, $referrer, $referrer ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table, one row per address.
		if ( ! $probe ) {
			self::count_hour();
		}
	}

	/**
	 * Count "not found" pages per hour and alert on a sudden jump.
	 */
	private static function count_hour() {
		$h               = (int) floor( time() / HOUR_IN_SECONDS );
		$data            = get_option( self::HOURS );
		$data            = is_array( $data ) ? $data : array(
			'h'       => array(),
			'alerted' => 0,
			'since'   => $h,
		);
		$data['h'][ $h ] = isset( $data['h'][ $h ] ) ? (int) $data['h'][ $h ] + 1 : 1;
		foreach ( array_keys( $data['h'] ) as $k ) {
			if ( $k < $h - 168 ) {
				unset( $data['h'][ $k ] );
			}
		}
		$now   = $data['h'][ $h ];
		$hours = max( 24, min( 168, $h - (int) $data['since'] ) );
		$avg   = ( array_sum( $data['h'] ) - $now ) / $hours;
		$limit = max( 30, (int) ceil( 10 * $avg ) );
		$alert = $now >= $limit && (int) $data['alerted'] < $h - 5 && Transara_Settings::on( 'trp_404_spike' ) && $h - (int) $data['since'] >= 24;
		if ( $alert ) {
			$data['alerted'] = $h;
		}
		update_option( self::HOURS, $data, false );
		if ( $alert ) {
			Transara_Alerts::send(
				'404_spike',
				/* translators: %s: site name. */
				sprintf( __( 'Many "not found" pages on %s', 'transara-pro' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
				array(
					/* translators: 1: count this hour, 2: usual count. */
					sprintf( __( '%1$d visits to missing pages in the last hour (usually about %2$s an hour).', 'transara-pro' ), $now, number_format_i18n( $avg, 1 ) ),
					__( 'A link may be broken somewhere (a menu, an email, an ad), or a bot is scanning your site.', 'transara-pro' ),
					admin_url( 'admin.php?page=' . self::PAGE ),
				),
				array(
					'count'   => $now,
					'average' => round( $avg, 1 ),
				)
			);
		}
	}

	/**
	 * Daily: remove "not found" rows not seen for 90 days (attack probes after 14 days).
	 */
	public static function prune() {
		global $wpdb;
		if ( ! self::ready() ) {
			return;
		}
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE last_seen < %d OR ( probe = 1 AND last_seen < %d )', self::table( '404' ), time() - 90 * DAY_IN_SECONDS, time() - 14 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Pages that may be what a missing address meant.
	 *
	 * @param string $path Missing path.
	 * @return string[] Addresses, best first.
	 */
	public static function suggest( $path ) {
		static $slugs = null;
		global $wpdb, $wp_query;
		$parts = array_values( array_filter( explode( '/', strtolower( rawurldecode( (string) $path ) ) ), 'strlen' ) );
		$slug  = $parts ? sanitize_title( preg_replace( '/\.[a-z0-9]+$/', '', end( $parts ) ) ) : '';
		if ( '' === $slug ) {
			return array();
		}
		$out = array();
		// WordPress's own guess, as used on "not found" pages.
		if ( function_exists( 'redirect_guess_404_permalink' ) && $wp_query instanceof WP_Query ) {
			$saved = $wp_query->query_vars;
			$wp_query->set( 'name', $slug );
			$guess                = redirect_guess_404_permalink();
			$wp_query->query_vars = $saved;
			if ( $guess ) {
				$out[] = (string) $guess;
			}
		}
		if ( null === $slugs ) {
			$types = array_values( get_post_types( array( 'public' => true ) ) );
			$types = array_values( array_diff( $types, array( 'attachment' ) ) );
			$slugs = (array) $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_name FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') ORDER BY ID DESC LIMIT 3000', $types ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders built for each post type.
		}
		$scores = array();
		foreach ( $slugs as $row ) {
			$name = substr( (string) $row->post_name, 0, 255 );
			if ( '' === $name ) {
				continue;
			}
			$dist = levenshtein( substr( $slug, 0, 255 ), $name );
			$rel  = $dist / max( strlen( $slug ), strlen( $name ) );
			if ( $rel <= 0.5 || false !== strpos( $name, $slug ) || false !== strpos( $slug, $name ) ) {
				$scores[ (int) $row->ID ] = $rel;
			}
		}
		asort( $scores );
		foreach ( array_slice( $scores, 0, 5, true ) as $id => $score ) {
			$link = get_permalink( $id );
			if ( $link && ! in_array( $link, $out, true ) ) {
				$out[] = $link;
			}
		}
		return array_slice( $out, 0, 3 );
	}

	/*
	 * Broken link check.
	 */

	/**
	 * Post types whose content is checked.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$types = array( 'post', 'page' );
		if ( post_type_exists( 'product' ) ) {
			$types[] = 'product';
		}
		/**
		 * Post types whose links are checked.
		 *
		 * @param string[] $types Post types.
		 */
		return (array) apply_filters( 'trp_links_post_types', $types );
	}

	/**
	 * Turn a link in a post into a full address ('' for links that are not web addresses).
	 *
	 * @param string $raw  Link as written.
	 * @param string $base Address of the post.
	 * @return string
	 */
	public static function absolute( $raw, $base ) {
		$url = trim( html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $url || '#' === $url[0] || preg_match( '#^(mailto|tel|sms|javascript|data|skype|whatsapp|callto|ftp|file):#i', $url ) || false !== strpos( $url, '{' ) ) {
			return '';
		}
		if ( 0 === strpos( $url, '//' ) ) {
			$url = ( is_ssl() ? 'https:' : 'http:' ) . $url;
		} elseif ( ! preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $url ) ) {
			$url = WP_Http::make_absolute_url( $url, $base );
		}
		if ( ! preg_match( '#^https?://[^/]#i', $url ) ) {
			return '';
		}
		$url = (string) strtok( $url, '#' );
		return strlen( $url ) > 2000 ? '' : $url;
	}

	/**
	 * Links and images in some content.
	 *
	 * @param string $content Content.
	 * @param string $base    Address of the post.
	 * @return array url => kind (link or image).
	 */
	public static function extract( $content, $base ) {
		$out = array();
		if ( preg_match_all( '#<(a|img)\b[^>]*?\s(href|src)\s*=\s*(["\'])(.*?)\3#is', (string) $content, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $tag ) {
				$is_link = 'a' === strtolower( $tag[1] );
				if ( ( 'href' === strtolower( $tag[2] ) ) !== $is_link ) {
					continue;
				}
				$url = self::absolute( $tag[4], $base );
				if ( '' !== $url && ! isset( $out[ $url ] ) ) {
					$out[ $url ] = $is_link ? 'link' : 'image';
				}
			}
		}
		return $out;
	}

	/**
	 * Read one post's links into the table.
	 *
	 * @param int  $post_id     Post.
	 * @param bool $remove_only Only forget the post (it was deleted).
	 * @return int Links found.
	 */
	public static function index_post( $post_id, $remove_only = false ) {
		global $wpdb;
		$post_id = (int) $post_id;
		$table   = self::table( 'links' );
		$tag     = ',' . $post_id . ',';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own table.
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET posts = REPLACE(posts, %s, %s) WHERE posts LIKE %s', $table, $tag, ',', '%' . $wpdb->esc_like( $tag ) . '%' ) );
		$post = $remove_only ? null : get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, self::post_types(), true ) ) {
			return 0;
		}
		$links = self::extract( $post->post_content, (string) get_permalink( $post ) );
		$home  = self::host( home_url() );
		foreach ( array_slice( $links, 0, 500, true ) as $url => $kind ) {
			$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (url_hash, url, kind, internal, posts) VALUES (%s, %s, %s, %d, %s) ON DUPLICATE KEY UPDATE posts = IF(LOCATE(%s, posts) > 0 OR LENGTH(posts) > 2000, posts, CONCAT(IF(posts = \'\', \',\', posts), %s))', $table, md5( $url ), $url, $kind, self::host( $url ) === $home ? 1 : 0, $tag, $tag, $post_id . ',' ) );
		}
		// phpcs:enable
		return count( $links );
	}

	/**
	 * Remove links no post uses any more.
	 */
	private static function drop_orphans() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE posts IN (%s, %s)', self::table( 'links' ), '', ',' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * A post was saved: read its links again and check new ones soon.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function on_save_post( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! self::ready() || ! in_array( $post->post_type, self::post_types(), true ) ) {
			return;
		}
		self::index_post( $post_id );
		self::drop_orphans();
		if ( 'publish' === $post->post_status && Transara_Settings::on( 'trp_links_crawl' ) ) {
			$state = self::state();
			if ( 'running' !== $state['status'] ) {
				$state['status'] = 'running';
				$state['phase']  = 'check';
				update_option( self::CRAWL, $state, false );
			}
			if ( ! wp_next_scheduled( 'trp_links_batch' ) ) {
				wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'trp_links_batch' );
			}
		}
	}

	/**
	 * A post was deleted.
	 *
	 * @param int $post_id Post.
	 */
	public static function on_deleted_post( $post_id ) {
		if ( self::ready() ) {
			self::index_post( $post_id, true );
			self::drop_orphans();
		}
	}

	/**
	 * Crawl state.
	 *
	 * @return array
	 */
	public static function state() {
		$s = get_option( self::CRAWL );
		return array_merge(
			array(
				'status'   => 'idle',
				'phase'    => 'scan',
				'last'     => 0,
				'started'  => 0,
				'finished' => 0,
				'posts'    => 0,
				'checked'  => 0,
			),
			is_array( $s ) ? $s : array()
		);
	}

	/**
	 * Start a full check of every link.
	 */
	public static function start() {
		self::maybe_install();
		update_option(
			self::CRAWL,
			array(
				'status'   => 'running',
				'phase'    => 'scan',
				'last'     => 0,
				'started'  => time(),
				'finished' => 0,
				'posts'    => 0,
				'checked'  => 0,
			),
			false
		);
		wp_clear_scheduled_hook( 'trp_links_batch' );
		wp_schedule_single_event( time(), 'trp_links_batch' );
	}

	/**
	 * One small step of the check (WP-Cron): read 25 posts, or check 20 links.
	 */
	public static function batch() {
		global $wpdb;
		$state = self::state();
		if ( 'running' !== $state['status'] || ! self::ready() ) {
			return;
		}
		if ( 'scan' === $state['phase'] ) {
			$types = self::post_types();
			$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND ID > %d AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') ORDER BY ID LIMIT 25', array_merge( array( (int) $state['last'] ), $types ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders built for each post type.
			foreach ( $ids as $id ) {
				self::index_post( (int) $id );
				$state['last'] = (int) $id;
				++$state['posts'];
			}
			if ( ! $ids ) {
				self::drop_orphans();
				$state['phase'] = 'check';
			}
		} else {
			$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE last_checked < %d OR last_checked = 0 ORDER BY id LIMIT 20', self::table( 'links' ), (int) $state['started'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			if ( $rows ) {
				$state['checked'] += self::check_rows( $rows );
			} else {
				$state['status']   = 'done';
				$state['finished'] = time();
			}
		}
		update_option( self::CRAWL, $state, false );
		if ( 'running' === $state['status'] ) {
			wp_schedule_single_event( time() + 10, 'trp_links_batch' );
		}
	}

	/**
	 * Check some links and save the results.
	 *
	 * @param object[] $rows Rows.
	 * @return int Checked.
	 */
	public static function check_rows( $rows ) {
		global $wpdb;
		$results  = array();
		$http     = array();
		$external = Transara_Settings::on( 'trp_links_external' );
		$up       = wp_get_upload_dir();
		foreach ( $rows as $row ) {
			$url = (string) $row->url;
			if ( (int) $row->internal ) {
				$res = self::check_internal( $url, $up );
				if ( null !== $res ) {
					$results[ $row->id ] = $res;
					continue;
				}
			} elseif ( ! $external ) {
				$results[ $row->id ] = array( 'unknown', 0, __( 'Links to other websites are not checked (see settings).', 'transara-pro' ) );
				continue;
			}
			$http[ $row->id ] = $url;
		}
		foreach ( array_chunk( $http, 5, true ) as $chunk ) {
			$results += self::check_http( $chunk );
		}
		$now = time();
		foreach ( $rows as $row ) {
			if ( ! isset( $results[ $row->id ] ) ) {
				continue;
			}
			list( $state, $code, $error ) = $results[ $row->id ];
			$first                        = 'broken' === $state ? ( (int) $row->first_broken ? (int) $row->first_broken : $now ) : 0;
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
				self::table( 'links' ),
				array(
					'state'        => $state,
					'status'       => (int) $code,
					'error'        => substr( (string) $error, 0, 255 ),
					'last_checked' => $now,
					'first_broken' => $first,
				),
				array( 'id' => (int) $row->id )
			);
		}
		return count( $results );
	}

	/**
	 * Check a link to this site without a web request when possible.
	 *
	 * @param string $url Address.
	 * @param array  $up  Uploads folder.
	 * @return array|null state, code, error; null to check over the web.
	 */
	private static function check_internal( $url, $up ) {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$base = (string) wp_parse_url( $up['baseurl'], PHP_URL_PATH );
		if ( '' !== $base && 0 === strpos( $path, trailingslashit( $base ) ) ) {
			$rel = rawurldecode( substr( $path, strlen( trailingslashit( $base ) ) ) );
			if ( false === strpos( $rel, '..' ) ) {
				return is_file( trailingslashit( $up['basedir'] ) . $rel ) ? array( 'ok', 200, '' ) : array( 'broken', 404, __( 'File not found in the media folder', 'transara-pro' ) );
			}
		}
		$id = url_to_postid( $url );
		if ( $id ) {
			$status = get_post_status( $id );
			if ( 'publish' === $status ) {
				return array( 'ok', 200, '' );
			}
			if ( in_array( $status, array( 'draft', 'pending', 'private', 'trash', 'future' ), true ) ) {
				/* translators: %s: post status. */
				return array( 'broken', 404, sprintf( __( 'Links to content that is not published (%s)', 'transara-pro' ), $status ) );
			}
		}
		return null;
	}

	/**
	 * Check addresses over the web, a few at a time: HEAD first, then GET when HEAD is refused.
	 *
	 * @param array $urls id => address.
	 * @return array id => [state, code, error].
	 */
	private static function check_http( $urls ) {
		$out   = self::http_round( $urls, 'HEAD' );
		$again = array();
		foreach ( $out as $id => $res ) {
			if ( 'retry' === $res[0] ) {
				$again[ $id ] = $urls[ $id ];
			}
		}
		if ( $again ) {
			$out = self::http_round( $again, 'GET' ) + $out;
		}
		foreach ( $out as $id => $res ) {
			if ( 'retry' === $res[0] ) {
				$out[ $id ][0] = 'unknown';
			}
		}
		return $out;
	}

	/**
	 * One round of parallel requests.
	 *
	 * @param array  $urls   id => address.
	 * @param string $method HEAD or GET.
	 * @return array id => [state, code, error] (state "retry" = try GET).
	 */
	private static function http_round( $urls, $method ) {
		$class    = class_exists( '\WpOrg\Requests\Requests' ) ? '\WpOrg\Requests\Requests' : ( class_exists( 'Requests' ) ? 'Requests' : '' );
		$home     = self::host( home_url() );
		$requests = array();
		foreach ( $urls as $id => $url ) {
			$local           = self::host( $url ) === $home;
			$requests[ $id ] = array(
				'url'     => $url,
				'type'    => $method,
				'headers' => array(
					'User-Agent' => 'Mozilla/5.0 (compatible; Transara-Link-Checker; +' . home_url() . ')',
					'Accept'     => 'text/html,application/xhtml+xml,*/*;q=0.8',
				),
				'options' => array(
					'timeout'          => 5,
					'connect_timeout'  => 5,
					'follow_redirects' => true,
					'redirects'        => 5,
					'max_bytes'        => 'GET' === $method ? 32768 : false,
					/** This filter is documented in wp-includes/class-wp-http-streams.php */
					'verify'           => $local ? (bool) apply_filters( 'https_local_ssl_verify', false ) : ABSPATH . WPINC . '/certificates/ca-bundle.crt',
				),
			);
		}
		$responses = array();
		if ( '' !== $class ) {
			try {
				$responses = call_user_func( array( $class, 'request_multiple' ), $requests, array( 'timeout' => 5 ) );
			} catch ( \Exception $e ) {
				$responses = array();
			}
		}
		$out = array();
		foreach ( $urls as $id => $url ) {
			$r = isset( $responses[ $id ] ) ? $responses[ $id ] : null;
			if ( is_object( $r ) && isset( $r->status_code ) && ! $r instanceof \Exception ) {
				$code = (int) $r->status_code;
				if ( $code >= 200 && $code < 400 ) {
					$out[ $id ] = array( 'ok', $code, '' );
				} elseif ( in_array( $code, array( 404, 410 ), true ) ) {
					$out[ $id ] = array( 'broken', $code, 404 === $code ? __( 'Page not found', 'transara-pro' ) : __( 'Page removed', 'transara-pro' ) );
				} elseif ( 'HEAD' === $method ) {
					$out[ $id ] = array( 'retry', $code, '' );
				} elseif ( 500 === $code ) {
					$out[ $id ] = array( 'broken', $code, __( 'Server error', 'transara-pro' ) );
				} else {
					/* translators: %d: HTTP status code. */
					$out[ $id ] = array( 'unknown', $code, sprintf( __( 'The website answered %d (it may block automatic checks)', 'transara-pro' ), $code ) );
				}
				continue;
			}
			$msg = $r instanceof \Exception ? $r->getMessage() : __( 'No answer', 'transara-pro' );
			if ( preg_match( '/resolve host|getaddrinfo|Name or service not known|nodename nor servname/i', $msg ) ) {
				$out[ $id ] = array( 'broken', 0, __( 'This domain does not exist', 'transara-pro' ) );
			} elseif ( preg_match( '/timed? ?out/i', $msg ) ) {
				$out[ $id ] = array( 'unknown', 0, __( 'No answer within 5 seconds', 'transara-pro' ) );
			} else {
				/* translators: %s: error message. */
				$out[ $id ] = array( 'unknown', 0, sprintf( __( 'Could not check: %s', 'transara-pro' ), substr( wp_strip_all_tags( $msg ), 0, 150 ) ) );
			}
		}
		return $out;
	}

	/*
	 * Weekly.
	 */

	/**
	 * Weekly: summary email, then check every link again.
	 */
	public static function weekly() {
		self::maybe_install();
		self::summary();
		if ( Transara_Settings::on( 'trp_links_crawl' ) ) {
			self::start();
		}
	}

	/**
	 * Email new broken links and the top "not found" pages of the week.
	 *
	 * @return bool Sent.
	 */
	public static function summary() {
		global $wpdb;
		$since = (int) get_option( self::SUMMARY_AT, 0 );
		update_option( self::SUMMARY_AT, time(), false );
		if ( ! Transara_Settings::on( 'trp_links_weekly' ) || ! self::ready() ) {
			return false;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own tables.
		$broken = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT url, status, error, posts FROM %i WHERE state = %s AND first_broken > %d ORDER BY first_broken DESC LIMIT 20', self::table( 'links' ), 'broken', $since ) );
		$top    = Transara_Settings::on( 'trp_404_log' ) ? (array) $wpdb->get_results( $wpdb->prepare( 'SELECT path, hits FROM %i WHERE probe = 0 AND last_seen >= %d ORDER BY hits DESC LIMIT 10', self::table( '404' ), time() - WEEK_IN_SECONDS ) ) : array();
		// phpcs:enable
		if ( ! $broken && ! $top ) {
			return false;
		}
		$lines = array( __( 'Your weekly links report.', 'transara-pro' ) );
		if ( $broken ) {
			$lines[] = '';
			$lines[] = __( 'New broken links:', 'transara-pro' );
			foreach ( $broken as $b ) {
				$ids     = array_filter( array_map( 'intval', explode( ',', (string) $b->posts ) ) );
				$title   = $ids ? get_the_title( (int) reset( $ids ) ) : '';
				$lines[] = '- ' . $b->url . ( $title ? ' (' . sprintf( /* translators: %s: post title. */ __( 'in "%s"', 'transara-pro' ), $title ) . ')' : '' ) . ( '' !== $b->error ? ' – ' . $b->error : '' );
			}
		}
		if ( $top ) {
			$lines[] = '';
			$lines[] = __( 'Most visited missing pages:', 'transara-pro' );
			foreach ( $top as $t ) {
				/* translators: 1: path, 2: visits. */
				$lines[] = sprintf( __( '- %1$s (%2$d visits)', 'transara-pro' ), $t->path, (int) $t->hits );
			}
		}
		$lines[] = '';
		$lines[] = admin_url( 'admin.php?page=' . self::PAGE );
		return Transara_Alerts::send(
			'links_weekly',
			/* translators: %s: site name. */
			sprintf( __( 'Weekly links report for %s', 'transara-pro' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			$lines,
			array(
				'broken'   => count( $broken ),
				'top_404s' => wp_list_pluck( $top, 'hits', 'path' ),
			)
		);
	}

	/*
	 * Fixing links in content.
	 */

	/**
	 * Remove a link from a post (its text stays) or change its address. Saved as a normal update, so a revision is kept.
	 *
	 * @param int    $post_id Post.
	 * @param string $url     Address (as stored).
	 * @param string $new_url New address ('' = unlink).
	 * @return bool Changed.
	 */
	public static function fix_post( $post_id, $url, $new_url = '' ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}
		$base    = (string) get_permalink( $post );
		$content = (string) $post->post_content;
		if ( '' === $new_url ) {
			$new = preg_replace_callback(
				'#<a\b([^>]*)>(.*?)</a>#is',
				static function ( $m ) use ( $url, $base ) {
					if ( preg_match( '#\shref\s*=\s*(["\'])(.*?)\1#is', ' ' . $m[1], $h ) && self::absolute( $h[2], $base ) === $url ) {
						return $m[2];
					}
					return $m[0];
				},
				$content
			);
		} else {
			$new = $content;
			if ( preg_match_all( '#<(?:a|img)\b[^>]*?\s(?:href|src)\s*=\s*(["\'])(.*?)\1#is', $content, $m, PREG_SET_ORDER ) ) {
				foreach ( $m as $attr ) {
					if ( self::absolute( $attr[2], $base ) === $url ) {
						$new = str_replace( $attr[1] . $attr[2] . $attr[1], $attr[1] . esc_url( $new_url ) . $attr[1], $new );
					}
				}
			}
		}
		if ( ! is_string( $new ) || $new === $content ) {
			return false;
		}
		$res = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => $new,
				)
			),
			true
		);
		return ! is_wp_error( $res ) && $res;
	}

	/**
	 * One link row.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	private static function link( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table( 'links' ), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Posts of a link row.
	 *
	 * @param object $row Row.
	 * @return int[]
	 */
	private static function row_posts( $row ) {
		return array_values( array_unique( array_filter( array_map( 'intval', explode( ',', (string) $row->posts ) ) ) ) );
	}

	/*
	 * Admin actions.
	 */

	/**
	 * Check the user (each action then checks its nonce).
	 */
	private static function guard() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		self::maybe_install();
	}

	/**
	 * Back to a tab.
	 *
	 * @param string $tab Tab.
	 */
	private static function back( $tab ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&tab=' . $tab ) );
		exit;
	}

	/**
	 * Add a redirect.
	 */
	public static function handle_redirect_add() {
		self::guard();
		check_admin_referer( 'trp_links_redirect_add' );
		$source = isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '';
		$target = isset( $_POST['target'] ) ? sanitize_text_field( wp_unslash( $_POST['target'] ) ) : '';
		$type   = isset( $_POST['type'] ) ? absint( $_POST['type'] ) : 301;
		$id     = self::add_redirect( $source, $target, $type );
		Transara_Admin::flash( $id ? __( 'Redirect saved.', 'transara-pro' ) : __( 'The redirect could not be saved. Check both addresses (the old one must be on this site, and they must be different).', 'transara-pro' ), $id ? 'success' : 'error' );
		self::back( isset( $_POST['from'] ) && '404' === sanitize_key( wp_unslash( $_POST['from'] ) ) ? '404' : 'redirects' );
	}

	/**
	 * Delete a redirect.
	 */
	public static function handle_redirect_delete() {
		self::guard();
		check_admin_referer( 'trp_links_redirect_delete' );
		self::delete_redirect( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );
		Transara_Admin::flash( __( 'Redirect deleted.', 'transara-pro' ) );
		self::back( 'redirects' );
	}

	/**
	 * One CSV cell (formulas are neutralised for spreadsheet apps).
	 *
	 * @param string $v Value.
	 * @return string
	 */
	private static function csv_cell( $v ) {
		$v = (string) $v;
		if ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) ) {
			$v = "'" . $v;
		}
		return '"' . str_replace( '"', '""', $v ) . '"';
	}

	/**
	 * Download the redirects as CSV.
	 */
	public static function handle_export() {
		self::guard();
		check_admin_referer( 'trp_links_export' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="redirects-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$csv = "source,target,type,hits\n";
		foreach ( self::redirects() as $r ) {
			$csv .= self::csv_cell( $r->source ) . ',' . self::csv_cell( $r->target ) . ',' . (int) $r->type . ',' . (int) $r->hits . "\n";
		}
		echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV file download, not HTML; cells are quoted.
		exit;
	}

	/**
	 * Import redirects from CSV (source,target,type).
	 */
	public static function handle_import() {
		self::guard();
		check_admin_referer( 'trp_links_import' );
		$text = isset( $_POST['csv'] ) ? sanitize_textarea_field( wp_unslash( $_POST['csv'] ) ) : '';
		if ( isset( $_FILES['file']['tmp_name'], $_FILES['file']['size'] ) && (int) $_FILES['file']['size'] > 0 && (int) $_FILES['file']['size'] < 2 * MB_IN_BYTES ) {
			$tmp = sanitize_text_field( wp_unslash( $_FILES['file']['tmp_name'] ) );
			if ( is_uploaded_file( $tmp ) ) {
				$text .= "\n" . sanitize_textarea_field( (string) file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the uploaded CSV file.
			}
		}
		$added   = 0;
		$skipped = 0;
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$cells = array_map( 'trim', str_getcsv( $line ) );
			if ( 'source' === strtolower( $cells[0] ) ) {
				continue;
			}
			$cells  = array_map(
				static function ( $c ) {
					return 0 === strpos( $c, "'" ) ? substr( $c, 1 ) : $c;
				},
				$cells
			);
			$type   = isset( $cells[2] ) && '' !== $cells[2] ? (int) $cells[2] : 301;
			$target = isset( $cells[1] ) ? $cells[1] : '';
			if ( self::add_redirect( $cells[0], $target, $type ) ) {
				++$added;
			} else {
				++$skipped;
			}
			if ( $added + $skipped >= 5000 ) {
				break;
			}
		}
		/* translators: 1: added, 2: skipped. */
		Transara_Admin::flash( sprintf( __( '%1$d redirects imported, %2$d lines skipped.', 'transara-pro' ), $added, $skipped ), $added ? 'success' : 'warning' );
		self::back( 'redirects' );
	}

	/**
	 * Delete a 404 row.
	 */
	public static function handle_404_delete() {
		global $wpdb;
		self::guard();
		check_admin_referer( 'trp_links_404_delete' );
		$wpdb->delete( self::table( '404' ), array( 'id' => isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		self::back( '404' );
	}

	/**
	 * Clear the 404 log.
	 */
	public static function handle_404_clear() {
		global $wpdb;
		self::guard();
		check_admin_referer( 'trp_links_404_clear' );
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', self::table( '404' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		delete_option( self::HOURS );
		Transara_Admin::flash( __( 'The list of "not found" pages was cleared.', 'transara-pro' ) );
		self::back( '404' );
	}

	/**
	 * Check all links now.
	 */
	public static function handle_crawl() {
		self::guard();
		check_admin_referer( 'trp_links_crawl' );
		self::start();
		Transara_Admin::flash( __( 'Checking your links in the background. This page shows the results as they come in.', 'transara-pro' ) );
		self::back( 'links' );
	}

	/**
	 * Remove a broken link from every post that has it (the text stays).
	 */
	public static function handle_unlink() {
		self::guard();
		check_admin_referer( 'trp_links_unlink' );
		$row = self::link( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );
		$n   = 0;
		if ( $row && 'link' === $row->kind ) {
			foreach ( self::row_posts( $row ) as $post_id ) {
				$n += self::fix_post( $post_id, $row->url ) ? 1 : 0;
			}
		}
		/* translators: %d: number of posts. */
		Transara_Admin::flash( $n ? sprintf( _n( 'Link removed from %d post. Its text is still there.', 'Link removed from %d posts. Its text is still there.', $n, 'transara-pro' ), $n ) : __( 'The link was not found in the content any more.', 'transara-pro' ), $n ? 'success' : 'warning' );
		self::back( 'links' );
	}

	/**
	 * Change a link's address in every post that has it.
	 */
	public static function handle_edit() {
		self::guard();
		check_admin_referer( 'trp_links_edit' );
		$row = self::link( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		$new = isset( $_POST['url'] ) ? esc_url_raw( trim( sanitize_text_field( wp_unslash( $_POST['url'] ) ) ) ) : '';
		$n   = 0;
		if ( $row && '' !== $new ) {
			foreach ( self::row_posts( $row ) as $post_id ) {
				$n += self::fix_post( $post_id, $row->url, $new ) ? 1 : 0;
			}
		}
		/* translators: %d: number of posts. */
		Transara_Admin::flash( $n ? sprintf( _n( 'Address changed in %d post.', 'Address changed in %d posts.', $n, 'transara-pro' ), $n ) : __( 'Nothing was changed. Check the new address.', 'transara-pro' ), $n ? 'success' : 'warning' );
		self::back( 'links' );
	}

	/**
	 * Check one link again now.
	 */
	public static function handle_recheck() {
		self::guard();
		check_admin_referer( 'trp_links_recheck' );
		$row = self::link( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 );
		if ( $row ) {
			self::check_rows( array( $row ) );
			$row = self::link( (int) $row->id );
			Transara_Admin::flash( 'ok' === $row->state ? __( 'The link works now.', 'transara-pro' ) : __( 'Checked again. See the result below.', 'transara-pro' ), 'ok' === $row->state ? 'success' : 'info' );
		}
		self::back( 'links' );
	}

	/*
	 * Screen.
	 */

	/**
	 * The "Links & 404s" screen.
	 */
	public static function page() {
		self::maybe_install();
		$tabs = array(
			'404'       => __( 'Not found (404)', 'transara-pro' ),
			'redirects' => __( 'Redirects', 'transara-pro' ),
			'links'     => __( 'Broken links', 'transara-pro' ),
		);
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '404'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch.
		$tab  = isset( $tabs[ $tab ] ) ? $tab : '404';
		Transara_Admin::header( self::PAGE );
		echo '<ul class="subsubsub" style="float:none;margin:0 0 12px">';
		$i = 0;
		foreach ( $tabs as $key => $label ) {
			echo '<li>' . ( $i++ ? ' | ' : '' ) . '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&tab=' . $key ) ) . '"' . ( $key === $tab ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul>';
		if ( '404' === $tab ) {
			self::tab_404();
		} elseif ( 'redirects' === $tab ) {
			self::tab_redirects();
		} else {
			self::tab_links();
		}
		Transara_Admin::footer();
	}

	/**
	 * Date for the screen.
	 *
	 * @param int $time Time.
	 * @return string
	 */
	private static function when( $time ) {
		return $time ? wp_date( get_option( 'date_format' ) . ' H:i', (int) $time ) : '—';
	}

	/**
	 * Tab: not found pages.
	 */
	private static function tab_404() {
		global $wpdb;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$probes = ! empty( $_GET['probes'] );
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$per   = 50;
		$table = self::table( '404' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own table.
		$total   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE probe = %d', $table, $probes ? 1 : 0 ) );
		$nprobes = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE probe = 1', $table ) );
		$rows    = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE probe = %d ORDER BY hits DESC, last_seen DESC LIMIT %d OFFSET %d', $table, $probes ? 1 : 0, $per, ( $paged - 1 ) * $per ) );
		// phpcs:enable
		echo '<section class="transara-card"><h2>' . esc_html__( 'Pages visitors could not find', 'transara-pro' ) . '</h2>';
		echo '<p class="transara-card__lead">' . esc_html__( 'Send a missing address to the right page with "Redirect". Suggestions are pages with a similar address.', 'transara-pro' ) . '</p>';
		if ( ! Transara_Settings::on( 'trp_404_log' ) ) {
			echo '<p class="transara-warn">' . esc_html__( 'The list is turned off in Transara › Monitoring.', 'transara-pro' ) . '</p>';
		}
		echo '<p>';
		if ( $probes ) {
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&tab=404' ) ) . '">' . esc_html__( 'Back to real pages', 'transara-pro' ) . '</a>';
		} elseif ( $nprobes ) {
			/* translators: %d: number of addresses. */
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&tab=404&probes=1' ) ) . '">' . esc_html( sprintf( _n( 'Show %d hidden attack probe', 'Show %d hidden attack probes', $nprobes, 'transara-pro' ), $nprobes ) ) . '</a>';
		}
		echo ' ' . Transara_Admin::action_button( 'trp_links_404_clear', __( 'Clear the list', 'transara-pro' ), 'secondary' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No "not found" pages recorded yet.', 'transara-pro' ) . '</p></section>';
			return;
		}
		echo '<table class="transara-table widefat striped"><thead><tr><th>' . esc_html__( 'Address', 'transara-pro' ) . '</th><th>' . esc_html__( 'Visits', 'transara-pro' ) . '</th><th>' . esc_html__( 'Who', 'transara-pro' ) . '</th><th>' . esc_html__( 'Came from', 'transara-pro' ) . '</th><th>' . esc_html__( 'First seen', 'transara-pro' ) . '</th><th>' . esc_html__( 'Last seen', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
		$origin = self::origin();
		foreach ( $rows as $i => $r ) {
			$matched = self::match( $r->path );
			echo '<tr><td><code>' . esc_html( $r->path ) . '</code>' . ( $matched ? ' <span class="transara-pill is-ok">' . esc_html__( 'Redirected', 'transara-pro' ) . '</span>' : '' ) . '</td><td>' . esc_html( number_format_i18n( (int) $r->hits ) ) . '</td><td>' . esc_html( (int) $r->bot ? __( 'Bots', 'transara-pro' ) : __( 'People', 'transara-pro' ) ) . '</td>';
			echo '<td>' . ( '' !== $r->referrer ? '<a href="' . esc_url( $r->referrer ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_html_excerpt( $r->referrer, 60, '…' ) ) . '</a>' : '—' ) . '</td>';
			echo '<td>' . esc_html( self::when( $r->first_seen ) ) . '</td><td>' . esc_html( self::when( $r->last_seen ) ) . '</td><td>';
			if ( ! $matched && ! $probes ) {
				$suggest = self::suggest( $r->path );
				$list    = 'trp-sug-' . (int) $r->id;
				echo '<details><summary class="button button-small">' . esc_html__( 'Redirect', 'transara-pro' ) . '</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:6px"><input type="hidden" name="action" value="trp_links_redirect_add" /><input type="hidden" name="from" value="404" /><input type="hidden" name="source" value="' . esc_attr( $r->path ) . '" /><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'trp_links_redirect_add' ) ) . '" />';
				echo '<input type="text" class="regular-text" name="target" list="' . esc_attr( $list ) . '" value="' . esc_attr( $suggest ? $suggest[0] : '' ) . '" placeholder="' . esc_attr( $origin . '/' ) . '" aria-label="' . esc_attr__( 'Send visitors to', 'transara-pro' ) . '" /><datalist id="' . esc_attr( $list ) . '">';
				foreach ( $suggest as $s ) {
					echo '<option value="' . esc_attr( $s ) . '"></option>';
				}
				echo '</datalist> <select name="type"><option value="301">' . esc_html__( 'Moved for good (301)', 'transara-pro' ) . '</option><option value="302">' . esc_html__( 'Moved for now (302)', 'transara-pro' ) . '</option><option value="410">' . esc_html__( 'Removed (410)', 'transara-pro' ) . '</option></select> ';
				submit_button( __( 'Save', 'transara-pro' ), 'primary small', 'submit', false );
				if ( count( $suggest ) > 1 ) {
					echo '<br /><span class="description">' . esc_html__( 'Other suggestions:', 'transara-pro' ) . ' ' . esc_html( implode( ', ', array_slice( $suggest, 1 ) ) ) . '</span>';
				}
				echo '</form></details>';
			}
			echo ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=trp_links_404_delete&id=' . (int) $r->id ), 'trp_links_404_delete' ) ) . '">' . esc_html__( 'Delete', 'transara-pro' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
		if ( $total > $per ) {
			echo '<p>' . paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core pagination links.
				array(
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => (int) ceil( $total / $per ),
				)
			) . '</p>';
		}
		echo '</section>';
	}

	/**
	 * Tab: redirects.
	 */
	private static function tab_redirects() {
		$types = array(
			301 => __( 'Moved for good (301)', 'transara-pro' ),
			302 => __( 'Moved for now (302)', 'transara-pro' ),
			410 => __( 'Removed (410)', 'transara-pro' ),
		);
		echo '<section class="transara-card"><h2>' . esc_html__( 'Add a redirect', 'transara-pro' ) . '</h2><p class="transara-card__lead">' . esc_html__( 'Old address: a path on this site such as /old-page/. End it with * to redirect everything under a folder (/old-blog/*); end the new address with * too to keep the rest of the path.', 'transara-pro' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_links_redirect_add" />';
		wp_nonce_field( 'trp_links_redirect_add' );
		echo '<table class="form-table" role="presentation"><tr><th scope="row"><label for="trp-src">' . esc_html__( 'Old address', 'transara-pro' ) . '</label></th><td><input type="text" class="regular-text" id="trp-src" name="source" placeholder="/old-page/" required /></td></tr>';
		echo '<tr><th scope="row"><label for="trp-tgt">' . esc_html__( 'New address', 'transara-pro' ) . '</label></th><td><input type="text" class="regular-text" id="trp-tgt" name="target" placeholder="' . esc_attr( home_url( '/new-page/' ) ) . '" /><p class="description">' . esc_html__( 'Leave empty for "Removed (410)".', 'transara-pro' ) . '</p></td></tr>';
		echo '<tr><th scope="row"><label for="trp-type">' . esc_html__( 'Type', 'transara-pro' ) . '</label></th><td><select id="trp-type" name="type">';
		foreach ( $types as $v => $label ) {
			echo '<option value="' . esc_attr( (string) $v ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr></table>';
		submit_button( __( 'Add redirect', 'transara-pro' ), 'primary', 'submit', false );
		echo '</form></section>';

		$rows = self::redirects();
		echo '<section class="transara-card"><h2>' . esc_html__( 'Redirects', 'transara-pro' ) . ' ' . Transara_Admin::action_button( 'trp_links_export', __( 'Download CSV', 'transara-pro' ), 'secondary' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No redirects yet.', 'transara-pro' ) . '</p>';
		} else {
			echo '<table class="transara-table widefat striped"><thead><tr><th>' . esc_html__( 'Old address', 'transara-pro' ) . '</th><th>' . esc_html__( 'New address', 'transara-pro' ) . '</th><th>' . esc_html__( 'Type', 'transara-pro' ) . '</th><th>' . esc_html__( 'Used', 'transara-pro' ) . '</th><th>' . esc_html__( 'Last used', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				echo '<tr><td><code>' . esc_html( $r->source ) . '</code>' . ( (int) $r->auto ? ' <span class="transara-pill">' . esc_html__( 'automatic', 'transara-pro' ) . '</span>' : '' ) . '</td><td>' . ( '' !== $r->target ? esc_html( $r->target ) : '—' ) . '</td><td>' . esc_html( isset( $types[ (int) $r->type ] ) ? $types[ (int) $r->type ] : (string) $r->type ) . '</td><td>' . esc_html( number_format_i18n( (int) $r->hits ) ) . '</td><td>' . esc_html( self::when( $r->last_hit ) ) . '</td>';
				echo '<td><a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=trp_links_redirect_delete&id=' . (int) $r->id ), 'trp_links_redirect_delete' ) ) . '">' . esc_html__( 'Delete', 'transara-pro' ) . '</a></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</section>';

		echo '<section class="transara-card"><h2>' . esc_html__( 'Import redirects', 'transara-pro' ) . '</h2><p class="transara-card__lead">' . esc_html__( 'A CSV file or pasted lines: old address, new address, type (301, 302 or 410). A redirect with the same old address is replaced.', 'transara-pro' ) . '</p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_links_import" />';
		wp_nonce_field( 'trp_links_import' );
		echo '<p><input type="file" name="file" accept=".csv,text/csv" /></p><p><textarea class="large-text code" rows="4" name="csv" placeholder="/old-page/,/new-page/,301"></textarea></p>';
		submit_button( __( 'Import', 'transara-pro' ), 'secondary', 'submit', false );
		echo '</form></section>';
	}

	/**
	 * Tab: broken links.
	 */
	private static function tab_links() {
		global $wpdb;
		$show  = isset( $_GET['show'] ) && 'unknown' === $_GET['show'] ? 'unknown' : 'broken'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		$table = self::table( 'links' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Own table.
		$counts = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT state, COUNT(*) AS n FROM %i GROUP BY state', $table ) ) as $c ) {
			$counts[ $c->state ] = (int) $c->n;
		}
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE state = %s ORDER BY first_broken DESC, id DESC LIMIT 200', $table, $show ) );
		// phpcs:enable
		$state = self::state();
		$get   = static function ( $k ) use ( $counts ) {
			return isset( $counts[ $k ] ) ? $counts[ $k ] : 0;
		};
		echo '<div class="transara-grid">';
		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Broken links', 'transara-pro' ) . '</h2><p class="transara-big ' . ( $get( 'broken' ) ? 'is-bad' : 'is-ok' ) . '">' . esc_html( number_format_i18n( $get( 'broken' ) ) ) . '</p><p>' . esc_html( sprintf( /* translators: 1: links that work, 2: links not checked. */ __( '%1$d work · %2$d could not be checked', 'transara-pro' ), $get( 'ok' ), $get( 'unknown' ) ) ) . '</p></section>';
		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Link check', 'transara-pro' ) . '</h2>';
		if ( 'running' === $state['status'] ) {
			/* translators: 1: posts read, 2: links checked. */
			echo '<p class="transara-big">…</p><p>' . esc_html( sprintf( __( 'Running: %1$d posts read, %2$d links checked.', 'transara-pro' ), (int) $state['posts'], (int) $state['checked'] ) ) . '</p>';
		} else {
			/* translators: %s: date. */
			echo '<p class="transara-big">✓</p><p>' . esc_html( $state['finished'] ? sprintf( __( 'Last full check: %s', 'transara-pro' ), self::when( $state['finished'] ) ) : __( 'Not checked yet.', 'transara-pro' ) ) . '</p>';
		}
		echo '<p>' . Transara_Admin::action_button( 'trp_links_crawl', __( 'Check all links now', 'transara-pro' ), 'secondary' ) . '</p></section></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().

		echo '<section class="transara-card"><h2>' . esc_html( 'broken' === $show ? __( 'Broken links', 'transara-pro' ) : __( 'Links that could not be checked', 'transara-pro' ) ) . '</h2>';
		echo '<p class="transara-card__lead">' . esc_html__( '"Unlink" removes the link from your content and keeps its text; "Edit URL" changes the address. Both save a normal revision, so you can undo them from the post editor.', 'transara-pro' ) . ' ';
		if ( 'broken' === $show ) {
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&tab=links&show=unknown' ) ) . '">' . esc_html__( 'Show links that could not be checked', 'transara-pro' ) . '</a>';
		} else {
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&tab=links' ) ) . '">' . esc_html__( 'Show broken links', 'transara-pro' ) . '</a>';
		}
		echo '</p>';
		if ( ! $rows ) {
			echo '<p>' . esc_html( 'broken' === $show ? __( 'No broken links found.', 'transara-pro' ) : __( 'Nothing here.', 'transara-pro' ) ) . '</p></section>';
			return;
		}
		echo '<table class="transara-table widefat striped"><thead><tr><th>' . esc_html__( 'Link', 'transara-pro' ) . '</th><th>' . esc_html__( 'Problem', 'transara-pro' ) . '</th><th>' . esc_html__( 'Found in', 'transara-pro' ) . '</th><th>' . esc_html__( 'Last check', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><td><a href="' . esc_url( $r->url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_html_excerpt( $r->url, 80, '…' ) ) . '</a><br /><span class="description">' . esc_html( 'image' === $r->kind ? __( 'Image', 'transara-pro' ) : __( 'Link', 'transara-pro' ) ) . '</span></td>';
			echo '<td>' . esc_html( ( (int) $r->status ? (int) $r->status . ' · ' : '' ) . $r->error ) . '</td><td>';
			foreach ( array_slice( self::row_posts( $r ), 0, 5 ) as $pid ) {
				$edit = get_edit_post_link( $pid );
				echo $edit ? '<a href="' . esc_url( $edit ) . '">' . esc_html( get_the_title( $pid ) ? get_the_title( $pid ) : '#' . $pid ) . '</a><br />' : esc_html( get_the_title( $pid ) ) . '<br />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts.
			}
			echo '</td><td>' . esc_html( self::when( $r->last_checked ) ) . '</td><td>';
			if ( 'link' === $r->kind ) {
				echo '<a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=trp_links_unlink&id=' . (int) $r->id ), 'trp_links_unlink' ) ) . '">' . esc_html__( 'Unlink', 'transara-pro' ) . '</a> ';
			}
			echo '<a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=trp_links_recheck&id=' . (int) $r->id ), 'trp_links_recheck' ) ) . '">' . esc_html__( 'Check again', 'transara-pro' ) . '</a>';
			echo '<details><summary>' . esc_html__( 'Edit URL', 'transara-pro' ) . '</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_links_edit" /><input type="hidden" name="id" value="' . esc_attr( (string) (int) $r->id ) . '" /><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'trp_links_edit' ) ) . '" />';
			echo '<input type="url" class="regular-text" name="url" value="' . esc_attr( $r->url ) . '" aria-label="' . esc_attr__( 'New address', 'transara-pro' ) . '" required /> ';
			submit_button( __( 'Replace', 'transara-pro' ), 'primary small', 'submit', false );
			echo '</form></details></td></tr>';
		}
		echo '</tbody></table></section>';
	}
}
