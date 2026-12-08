<?php
/**
 * Link checker. Links are read from posts when they are saved (no web requests then) and checked
 * a few at a time in the background. Each address is checked once for all posts that use it.
 *
 * Status in the links table: 0 = not checked yet, -1 = the site could not be reached, otherwise the HTTP code.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Links.
 */
class Lekhana_Links {

	/**
	 * Option holding the highest post ID already read by the background indexer.
	 */
	const CURSOR = 'lekhana_links_cursor';

	/**
	 * Whether the last check_url() call made a web request (used to limit requests per website).
	 *
	 * @var bool
	 */
	private static $web_request = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'save_post', array( __CLASS__, 'on_save' ), 20, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'on_delete' ) );
		add_action( 'lekhana_tick', array( __CLASS__, 'tick' ) );
		add_action( 'lekhana_daily', array( __CLASS__, 'daily' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Reading links from posts                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Is the link checker switched on?
	 *
	 * @return bool
	 */
	public static function enabled() {
		return (bool) Lekhana_Settings::get( 'check_links', 1 );
	}

	/**
	 * A post was saved: store its links (cheap, no web requests).
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! in_array( $post->post_type, Lekhana_Settings::post_types(), true ) ) {
			return;
		}
		if ( in_array( $post->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) ) {
			self::on_delete( $post_id );
			return;
		}
		self::extract( $post );
	}

	/**
	 * A post was deleted: forget its links.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_delete( $post_id ) {
		global $wpdb;
		$wpdb->delete( Lekhana_Install::table( 'links' ), array( 'post_id' => (int) $post_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * The addresses linked from some HTML (absolute, without duplicates).
	 *
	 * @param string $html HTML.
	 * @return string[]
	 */
	public static function find_urls( $html ) {
		$urls = array();
		if ( ! is_string( $html ) || false === stripos( $html, 'href' ) ) {
			return $urls;
		}
		if ( preg_match_all( '/<a\s[^>]*?href\s*=\s*(["\'])(.*?)\1/is', $html, $m ) ) {
			foreach ( $m[2] as $raw ) {
				$url = self::normalize( $raw );
				if ( '' !== $url ) {
					$urls[ $url ] = true;
				}
			}
		}
		return array_keys( $urls );
	}

	/**
	 * Make an address absolute; '' for addresses that are not web pages (mailto:, tel:, #…).
	 *
	 * @param string $raw Address as written.
	 * @return string
	 */
	public static function normalize( $raw ) {
		$url = trim( html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $url || '#' === $url[0] || preg_match( '/^(mailto|tel|sms|javascript|data|ftp|file|skype|whatsapp|callto):/i', $url ) || false !== strpos( $url, '{' ) ) {
			return '';
		}
		if ( 0 === strpos( $url, '//' ) ) {
			$url = ( is_ssl() ? 'https:' : 'http:' ) . $url;
		} elseif ( '/' === $url[0] ) {
			$url = home_url( $url );
		} elseif ( ! preg_match( '#^https?://#i', $url ) ) {
			if ( preg_match( '/^[a-z][a-z0-9+.-]*:/i', $url ) ) {
				return '';
			}
			$url = home_url( '/' . ltrim( $url, './' ) );
		}
		$url = preg_replace( '/#.*$/', '', $url );
		if ( strlen( $url ) > 2000 || ! wp_parse_url( $url, PHP_URL_HOST ) ) {
			return '';
		}
		return $url;
	}

	/**
	 * Is an address on this site?
	 *
	 * @param string $url Address.
	 * @return bool
	 */
	public static function is_internal( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$port = wp_parse_url( $url, PHP_URL_PORT );
		$home = wp_parse_url( home_url() );
		$h    = isset( $home['host'] ) ? strtolower( $home['host'] ) : '';
		$hp   = isset( $home['port'] ) ? $home['port'] : null;
		$host = preg_replace( '/^www\./', '', $host );
		$h    = preg_replace( '/^www\./', '', $h );
		return $host === $h && $port === $hp;
	}

	/**
	 * Store the links of one post: new links are added, removed links deleted. A link that was already
	 * checked for another post takes that result straight away.
	 *
	 * @param WP_Post|int $post Post.
	 * @return int Number of links.
	 */
	public static function extract( $post ) {
		global $wpdb;
		$post = get_post( $post );
		if ( ! $post ) {
			return 0;
		}
		$table = Lekhana_Install::table( 'links' );
		$urls  = self::find_urls( $post->post_content );
		$want  = array();
		foreach ( $urls as $url ) {
			$want[ md5( $url ) ] = $url;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$have = $wpdb->get_col( $wpdb->prepare( "SELECT url_hash FROM {$table} WHERE post_id = %d", $post->ID ) );
		$gone = array_diff( $have, array_keys( $want ) );
		if ( $gone ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE post_id = %d AND url_hash IN (" . implode( ',', array_fill( 0, count( $gone ), '%s' ) ) . ')', array_merge( array( $post->ID ), array_values( $gone ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders built above.
		}
		foreach ( array_diff( array_keys( $want ), $have ) as $hash ) {
			$known = $wpdb->get_row( $wpdb->prepare( "SELECT status, checked FROM {$table} WHERE url_hash = %s AND checked IS NOT NULL ORDER BY checked DESC LIMIT 1", $hash ) );
			$wpdb->insert(
				$table,
				array(
					'post_id'  => $post->ID,
					'url'      => $want[ $hash ],
					'url_hash' => $hash,
					'internal' => self::is_internal( $want[ $hash ] ) ? 1 : 0,
					'status'   => $known ? (int) $known->status : 0,
					'checked'  => $known ? $known->checked : null,
				),
				array( '%d', '%s', '%s', '%d', '%d', '%s' )
			);
		}
		// phpcs:enable
		return count( $want );
	}

	/* ------------------------------------------------------------------ */
	/* Checking                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Is a status a broken link? (Not found, gone, server errors, site unreachable.)
	 * 401/403/429 mean the other site refused our check – shown as "blocked", not broken.
	 *
	 * @param int $status Status.
	 * @return bool
	 */
	public static function is_broken( $status ) {
		$status = (int) $status;
		return -1 === $status || ( $status >= 400 && ! in_array( $status, array( 401, 403, 429 ), true ) );
	}

	/**
	 * Plain words for a status.
	 *
	 * @param int $status Status.
	 * @return string
	 */
	public static function status_label( $status ) {
		$status = (int) $status;
		if ( 0 === $status ) {
			return __( 'Not checked yet', 'lekhana-blog-manager' );
		}
		if ( -1 === $status ) {
			return __( 'Site not reachable', 'lekhana-blog-manager' );
		}
		$names = array(
			404 => __( 'Not found', 'lekhana-blog-manager' ),
			410 => __( 'Gone', 'lekhana-blog-manager' ),
			401 => __( 'Needs a login', 'lekhana-blog-manager' ),
			403 => __( 'Blocked our check', 'lekhana-blog-manager' ),
			429 => __( 'Too many requests', 'lekhana-blog-manager' ),
			500 => __( 'Server error', 'lekhana-blog-manager' ),
			502 => __( 'Bad gateway', 'lekhana-blog-manager' ),
			503 => __( 'Unavailable', 'lekhana-blog-manager' ),
		);
		if ( isset( $names[ $status ] ) ) {
			/* translators: 1: HTTP status code, 2: its meaning. */
			return sprintf( __( '%1$d %2$s', 'lekhana-blog-manager' ), $status, $names[ $status ] );
		}
		if ( $status < 400 ) {
			/* translators: %d: HTTP status code. */
			return sprintf( __( '%d OK', 'lekhana-blog-manager' ), $status );
		}
		/* translators: %d: HTTP status code. */
		return sprintf( __( 'Error %d', 'lekhana-blog-manager' ), $status );
	}

	/**
	 * Check one address. Internal post links are looked up in the database; everything else gets a HEAD
	 * request (GET when the server does not like HEAD), 10 second time-out.
	 *
	 * @param string $url Address.
	 * @return int Status (HTTP code, or -1 when the site could not be reached).
	 */
	public static function check_url( $url ) {
		self::$web_request = false;
		if ( self::is_internal( $url ) ) {
			$id = url_to_postid( $url );
			if ( $id ) {
				$p = get_post( $id );
				if ( $p && 'publish' === $p->post_status ) {
					return 200;
				}
			}
		}
		$args = array(
			'timeout'             => (int) apply_filters( 'lekhana_link_timeout', 10 ),
			'redirection'         => 5,
			'user-agent'          => 'Mozilla/5.0 (compatible; LekhanaLinkCheck/' . LEKHANA_VERSION . '; +' . home_url( '/' ) . ')',
			'limit_response_size' => 65536,
		);
		self::$web_request = true;
		$res               = wp_safe_remote_head( $url, $args );
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		if ( ! $code || in_array( $code, array( 400, 403, 404, 405, 406, 429, 500, 501, 503 ), true ) ) {
			$res  = wp_safe_remote_get( $url, $args );
			$code = is_wp_error( $res ) ? -1 : (int) wp_remote_retrieve_response_code( $res );
		}
		/**
		 * Status of a checked link.
		 *
		 * @param int    $code Status.
		 * @param string $url  Address.
		 */
		return (int) apply_filters( 'lekhana_link_status', $code ? $code : -1, $url );
	}

	/**
	 * Check the next few addresses that are due. Good links are rechecked every two weeks, broken and
	 * unreachable ones after a day. At most two addresses per website in one run.
	 *
	 * @param int $limit Addresses to check.
	 * @return int Addresses checked.
	 */
	public static function check_batch( $limit = 0 ) {
		global $wpdb;
		$limit = $limit ? (int) $limit : (int) apply_filters( 'lekhana_links_per_run', 6 );
		$table = Lekhana_Install::table( 'links' );
		$good  = gmdate( 'Y-m-d H:i:s', time() - 14 * DAY_IN_SECONDS );
		$bad   = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$due = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT url_hash, MIN(url) AS url, MIN(checked) AS checked FROM {$table}
				WHERE checked IS NULL OR ( status BETWEEN 1 AND 399 AND checked < %s ) OR ( ( status < 1 OR status >= 400 ) AND checked < %s )
				GROUP BY url_hash ORDER BY ( MIN(checked) IS NULL ) DESC, MIN(checked) ASC LIMIT %d",
				$good,
				$bad,
				$limit * 4
			)
		);
		$hosts = array();
		$done  = 0;
		foreach ( (array) $due as $row ) {
			if ( $done >= $limit ) {
				break;
			}
			$host = (string) wp_parse_url( $row->url, PHP_URL_HOST );
			if ( isset( $hosts[ $host ] ) && $hosts[ $host ] >= 2 ) {
				continue;
			}
			$status = self::check_url( $row->url );
			if ( self::$web_request ) {
				$hosts[ $host ] = isset( $hosts[ $host ] ) ? $hosts[ $host ] + 1 : 1;
			}
			$wpdb->update(
				$table,
				array(
					'status'  => $status,
					'checked' => current_time( 'mysql', true ),
				),
				array( 'url_hash' => $row->url_hash ),
				array( '%d', '%s' ),
				array( '%s' )
			);
			++$done;
		}
		// phpcs:enable
		if ( $done ) {
			update_option( 'lekhana_links_last_check', time(), false );
		}
		return $done;
	}

	/**
	 * Read links of posts that were never read (for example posts written before Lekhana was installed).
	 *
	 * @param int $limit Posts per run.
	 * @return int Posts read.
	 */
	public static function index_batch( $limit = 40 ) {
		$cursor = (int) get_option( self::CURSOR, 0 );
		if ( $cursor < 0 ) {
			return 0;
		}
		global $wpdb;
		$types = Lekhana_Settings::post_types();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders built from the list.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ") AND post_status IN ('publish','future','draft','pending','private') ORDER BY ID ASC LIMIT %d", array_merge( array( $cursor ), $types, array( (int) $limit ) ) ) );
		foreach ( $ids as $id ) {
			self::extract( (int) $id );
		}
		update_option( self::CURSOR, $ids ? (int) end( $ids ) : -1, false );
		return count( $ids );
	}

	/**
	 * Every five minutes: read a few posts, check a few links.
	 */
	public static function tick() {
		self::index_batch();
		if ( self::enabled() ) {
			self::check_batch();
		}
	}

	/**
	 * Once a day: read all posts again (so links changed outside WordPress are noticed) and check more links.
	 */
	public static function daily() {
		update_option( self::CURSOR, 0, false );
		if ( self::enabled() ) {
			self::check_batch( (int) apply_filters( 'lekhana_links_per_day', 20 ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Reading results                                                      */
	/* ------------------------------------------------------------------ */

	/**
	 * SQL condition for broken links.
	 *
	 * @return string
	 */
	private static function broken_sql() {
		return '( status = -1 OR ( status >= 400 AND status NOT IN (401,403,429) ) )';
	}

	/**
	 * Totals for the whole site.
	 *
	 * @return array { links, urls, checked, waiting, broken, broken_urls, blocked, posts_with_broken, last_check }
	 */
	public static function counts() {
		global $wpdb;
		$table  = Lekhana_Install::table( 'links' );
		$broken = self::broken_sql();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table; values change all the time.
		$row = $wpdb->get_row(
			"SELECT COUNT(*) AS links, COUNT(DISTINCT url_hash) AS urls,
			SUM( checked IS NOT NULL ) AS checked, SUM( checked IS NULL ) AS waiting,
			SUM( {$broken} ) AS broken, COUNT( DISTINCT CASE WHEN {$broken} THEN url_hash END ) AS broken_urls,
			SUM( status IN (401,403,429) ) AS blocked, COUNT( DISTINCT CASE WHEN {$broken} THEN post_id END ) AS posts_with_broken
			FROM {$table}"
		);
		// phpcs:enable
		$out = array();
		foreach ( array( 'links', 'urls', 'checked', 'waiting', 'broken', 'broken_urls', 'blocked', 'posts_with_broken' ) as $k ) {
			$out[ $k ] = $row ? (int) $row->$k : 0;
		}
		$out['last_check'] = (int) get_option( 'lekhana_links_last_check', 0 );
		return $out;
	}

	/**
	 * Link figures for one post.
	 *
	 * @param int $post_id Post.
	 * @return array { total, internal, external, broken, broken_internal, broken_external, waiting }
	 */
	public static function post_counts( $post_id ) {
		global $wpdb;
		$table  = Lekhana_Install::table( 'links' );
		$broken = self::broken_sql();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS total, SUM(internal) AS internal, SUM({$broken}) AS broken, SUM({$broken} AND internal = 1) AS broken_internal, SUM(checked IS NULL) AS waiting FROM {$table} WHERE post_id = %d", $post_id ) );
		$out = array(
			'total'           => $row ? (int) $row->total : 0,
			'internal'        => $row ? (int) $row->internal : 0,
			'broken'          => $row ? (int) $row->broken : 0,
			'broken_internal' => $row ? (int) $row->broken_internal : 0,
			'waiting'         => $row ? (int) $row->waiting : 0,
		);
		$out['external']        = $out['total'] - $out['internal'];
		$out['broken_external'] = $out['broken'] - $out['broken_internal'];
		return $out;
	}

	/**
	 * Links of one post.
	 *
	 * @param int $post_id Post.
	 * @return object[]
	 */
	public static function for_post( $post_id ) {
		global $wpdb;
		$table = Lekhana_Install::table( 'links' );
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id = %d ORDER BY id", $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
	}

	/**
	 * List links for the screen.
	 *
	 * @param array $args show (broken|blocked|waiting|all), where (all|internal|external), search, page, per_page.
	 * @return array { rows, total }
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'show'     => 'broken',
				'where'    => 'all',
				'search'   => '',
				'page'     => 1,
				'per_page' => 25,
			)
		);
		$table = Lekhana_Install::table( 'links' );
		$w     = array( "p.post_status NOT IN ('trash','auto-draft','inherit')" );
		$vals  = array();
		if ( 'broken' === $args['show'] ) {
			$w[] = str_replace( 'status', 'l.status', self::broken_sql() );
		} elseif ( 'blocked' === $args['show'] ) {
			$w[] = 'l.status IN (401,403,429)';
		} elseif ( 'waiting' === $args['show'] ) {
			$w[] = 'l.checked IS NULL';
		}
		if ( 'internal' === $args['where'] ) {
			$w[] = 'l.internal = 1';
		} elseif ( 'external' === $args['where'] ) {
			$w[] = 'l.internal = 0';
		}
		if ( '' !== $args['search'] ) {
			$like   = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$w[]    = '( l.url LIKE %s OR p.post_title LIKE %s )';
			$vals[] = $like;
			$vals[] = $like;
		}
		$where = implode( ' AND ', $w );
		$per   = max( 1, min( 200, (int) $args['per_page'] ) );
		$off   = ( max( 1, (int) $args['page'] ) - 1 ) * $per;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; WHERE parts are fixed strings with placeholders.
		$sql   = "FROM {$table} l INNER JOIN {$wpdb->posts} p ON p.ID = l.post_id WHERE {$where}";
		$total = (int) ( $vals ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) {$sql}", $vals ) ) : $wpdb->get_var( "SELECT COUNT(*) {$sql}" ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT l.*, p.post_title, p.post_status, p.post_type {$sql} ORDER BY l.checked IS NULL, l.status DESC, l.id DESC LIMIT %d OFFSET %d", array_merge( $vals, array( $per, $off ) ) ) );
		// phpcs:enable
		$hashes = array();
		foreach ( (array) $rows as $r ) {
			$hashes[ $r->url_hash ] = true;
		}
		$uses = array();
		if ( $hashes ) {
			$keys = array_keys( $hashes );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Own table; placeholders built from the list.
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT url_hash, COUNT(*) AS n FROM {$table} WHERE url_hash IN (" . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ') GROUP BY url_hash', $keys ) ) as $u ) {
				$uses[ $u->url_hash ] = (int) $u->n;
			}
		}
		foreach ( (array) $rows as $r ) {
			$r->uses = isset( $uses[ $r->url_hash ] ) ? $uses[ $r->url_hash ] : 1;
		}
		return array(
			'rows'  => (array) $rows,
			'total' => $total,
		);
	}

	/* ------------------------------------------------------------------ */
	/* Fixing                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Regex that finds a link to an address inside HTML (the address as written may be relative or encoded).
	 *
	 * @param string $html HTML.
	 * @param string $url  Absolute address.
	 * @return string[] The href values in the HTML that point to the address.
	 */
	private static function written_forms( $html, $url ) {
		$forms = array();
		if ( preg_match_all( '/<a\s[^>]*?href\s*=\s*(["\'])(.*?)\1/is', $html, $m ) ) {
			foreach ( $m[2] as $raw ) {
				if ( self::normalize( $raw ) === $url ) {
					$forms[ $raw ] = true;
				}
			}
		}
		return array_keys( $forms );
	}

	/**
	 * Remove links to an address from HTML but keep their text.
	 *
	 * @param string $html HTML.
	 * @param string $url  Address.
	 * @return string
	 */
	public static function unlink_html( $html, $url ) {
		foreach ( self::written_forms( $html, $url ) as $raw ) {
			$q    = preg_quote( $raw, '/' );
			$html = preg_replace( '/<a\s[^>]*?href\s*=\s*(["\'])' . $q . '\1[^>]*>(.*?)<\/a>/is', '$2', $html );
		}
		return $html;
	}

	/**
	 * Point links to an address at a new address.
	 *
	 * @param string $html HTML.
	 * @param string $url  Old address.
	 * @param string $new  New address.
	 * @return string
	 */
	public static function replace_html( $html, $url, $new ) {
		foreach ( self::written_forms( $html, $url ) as $raw ) {
			$q    = preg_quote( $raw, '/' );
			$html = preg_replace_callback(
				'/(<a\s[^>]*?href\s*=\s*)(["\'])' . $q . '\2/is',
				static function ( $m ) use ( $new ) {
					return $m[1] . $m[2] . esc_url( $new ) . $m[2];
				},
				$html
			);
		}
		return $html;
	}

	/**
	 * Change the content of a post with a callback and save it (a revision keeps the old text).
	 *
	 * @param int      $post_id Post.
	 * @param callable $change  Receives content, returns content.
	 * @return bool Changed.
	 */
	private static function change_content( $post_id, $change ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}
		$new = call_user_func( $change, $post->post_content );
		if ( $new === $post->post_content ) {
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
		if ( is_wp_error( $res ) ) {
			return false;
		}
		self::extract( $post->ID );
		return true;
	}

	/* ------------------------------------------------------------------ */
	/* REST                                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Routes under lekhana/v1/links.
	 */
	public static function routes() {
		$can = static function () {
			return current_user_can( Lekhana_Admin::cap() );
		};
		register_rest_route(
			'lekhana/v1',
			'/links',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => array( __CLASS__, 'rest_list' ),
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/links/check',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => array( __CLASS__, 'rest_check' ),
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/links/unlink',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => array( __CLASS__, 'rest_unlink' ),
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/links/replace',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => array( __CLASS__, 'rest_replace' ),
			)
		);
	}

	/**
	 * GET links.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_list( $r ) {
		$res = self::query(
			array(
				'show'   => sanitize_key( (string) $r->get_param( 'show' ) ),
				'where'  => sanitize_key( (string) $r->get_param( 'where' ) ),
				'search' => sanitize_text_field( (string) $r->get_param( 'search' ) ),
				'page'   => absint( $r->get_param( 'page' ) ),
			)
		);
		return array(
			'total' => $res['total'],
			'rows'  => array_map(
				static function ( $l ) {
					return array(
						'id'       => (int) $l->id,
						'post_id'  => (int) $l->post_id,
						'title'    => get_the_title( (int) $l->post_id ),
						'url'      => $l->url,
						'status'   => (int) $l->status,
						'label'    => self::status_label( $l->status ),
						'internal' => (bool) $l->internal,
						'uses'     => (int) $l->uses,
					);
				},
				$res['rows']
			),
		);
	}

	/**
	 * POST links/check – index a few posts and check a few links now; or recheck one link (id).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_check( $r ) {
		global $wpdb;
		$id = absint( $r->get_param( 'id' ) );
		if ( $id ) {
			$table = Lekhana_Install::table( 'links' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
			if ( ! $row ) {
				return new WP_Error( 'lekhana_link', __( 'That link no longer exists.', 'lekhana-blog-manager' ), array( 'status' => 404 ) );
			}
			$status = self::check_url( $row->url );
			$wpdb->update( $table, array( 'status' => $status, 'checked' => current_time( 'mysql', true ) ), array( 'url_hash' => $row->url_hash ), array( '%d', '%s' ), array( '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			Lekhana_Freshness::queue( (int) $row->post_id );
			return array(
				'status' => $status,
				'label'  => self::status_label( $status ),
				'broken' => self::is_broken( $status ),
			);
		}
		$indexed = self::index_batch( 100 );
		$checked = self::check_batch( 5 );
		$counts  = self::counts();
		return array(
			'indexed' => $indexed,
			'checked' => $checked,
			'counts'  => $counts,
		);
	}

	/**
	 * Read the link row from a request.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return object|WP_Error
	 */
	private static function row_from( $r ) {
		global $wpdb;
		$table = Lekhana_Install::table( 'links' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $r->get_param( 'id' ) ) ) );
		if ( ! $row ) {
			return new WP_Error( 'lekhana_link', __( 'That link no longer exists.', 'lekhana-blog-manager' ), array( 'status' => 404 ) );
		}
		return $row;
	}

	/**
	 * POST links/unlink {id, all} – remove the link but keep its text, in one post or (all) every post.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_unlink( $r ) {
		$row = self::row_from( $r );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		$ids     = $r->get_param( 'all' ) ? self::posts_using( $row->url_hash ) : array( (int) $row->post_id );
		$changed = 0;
		foreach ( $ids as $pid ) {
			$url = $row->url;
			if ( self::change_content(
				$pid,
				static function ( $html ) use ( $url ) {
					return Lekhana_Links::unlink_html( $html, $url );
				}
			) ) {
				++$changed;
				Lekhana_Activity::log( $pid, 'link_removed', array( 'url' => $url ) );
				Lekhana_Freshness::queue( $pid );
			}
		}
		return array(
			'changed' => $changed,
			/* translators: %d: number of posts. */
			'message' => sprintf( _n( 'Link removed from %d post.', 'Link removed from %d posts.', $changed, 'lekhana-blog-manager' ), $changed ),
		);
	}

	/**
	 * Posts that link to an address.
	 *
	 * @param string $hash md5 of the address.
	 * @return int[]
	 */
	public static function posts_using( $hash ) {
		global $wpdb;
		$table = Lekhana_Install::table( 'links' );
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$table} WHERE url_hash = %s", $hash ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
	}

	/**
	 * POST links/replace {id, new} – point every link to that address (in all posts) at a new address.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_replace( $r ) {
		$row = self::row_from( $r );
		if ( is_wp_error( $row ) ) {
			return $row;
		}
		$new = esc_url_raw( trim( (string) $r->get_param( 'new' ) ) );
		if ( '' === $new || ! preg_match( '#^https?://#i', $new ) ) {
			return new WP_Error( 'lekhana_link', __( 'Please enter a full address, starting with https://', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
		}
		$changed = 0;
		$skipped = 0;
		$url     = $row->url;
		foreach ( self::posts_using( $row->url_hash ) as $pid ) {
			if ( ! current_user_can( 'edit_post', $pid ) ) {
				++$skipped;
				continue;
			}
			if ( self::change_content(
				$pid,
				static function ( $html ) use ( $url, $new ) {
					return Lekhana_Links::replace_html( $html, $url, $new );
				}
			) ) {
				++$changed;
				Lekhana_Activity::log(
					$pid,
					'link_replaced',
					array(
						'from' => $url,
						'to'   => $new,
					)
				);
				Lekhana_Freshness::queue( $pid );
			}
		}
		return array(
			'changed' => $changed,
			'skipped' => $skipped,
			/* translators: %d: number of posts. */
			'message' => sprintf( _n( 'Link replaced in %d post.', 'Link replaced in %d posts.', $changed, 'lekhana-blog-manager' ), $changed ),
		);
	}
}
