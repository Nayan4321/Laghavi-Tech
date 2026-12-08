<?php
/**
 * Privacy-friendly view counter.
 *
 * A tiny script on article pages sends one ping per browser per article per day to a public REST
 * route, so counts keep working behind page caches. No cookies, no IP addresses stored, bots skipped.
 * Counts are kept per day in {prefix}lkbp_views and as a running total in post meta "_lkbp_views"
 * (used for "most viewed" sorting). When Laghavi Performance Insight is active its cookieless counts
 * are used instead and our ping is not printed.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Views.
 */
class LKBP_Views {

	/**
	 * Post meta with the total views (kept in step with the table).
	 */
	const META = '_lkbp_views';

	/**
	 * Per-request cache: post id => views.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'script' ) );
		add_filter( 'lekhana_post_views', array( __CLASS__, 'filter_views' ), 10, 2 );
		add_action( 'lkbp_hourly', array( __CLASS__, 'sync' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'orderby' ), 20 );
		add_filter( 'lekhana_default_settings', array( __CLASS__, 'defaults' ) );
		add_action( 'lekhana_settings_sections', array( __CLASS__, 'settings' ) );
		add_filter( 'lekhana_save_settings', array( __CLASS__, 'save_settings' ), 10, 2 );
		foreach ( array( 'post', 'page' ) as $type ) {
			add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'column' ) );
			add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
			add_filter( 'manage_edit-' . $type . '_sortable_columns', array( __CLASS__, 'sortable' ) );
		}
	}

	/**
	 * Settings defaults.
	 *
	 * @param array $d Defaults.
	 * @return array
	 */
	public static function defaults( $d ) {
		$d['lkbp_views']      = 1;
		$d['lkbp_views_team'] = 0;
		return $d;
	}

	/**
	 * Is the counter on?
	 *
	 * @return bool
	 */
	public static function enabled() {
		return ! empty( Lekhana_Settings::get( 'lkbp_views', 1 ) );
	}

	/**
	 * Is Laghavi Performance Insight providing the numbers?
	 *
	 * @return bool
	 */
	public static function lgpi() {
		global $wpdb;
		if ( ! defined( 'LGPI_VERSION' ) ) {
			return false;
		}
		static $has = null;
		if ( null === $has ) {
			$has = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'lgpi_daily' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Checks a companion plugin's table once per request.
		}
		return $has;
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return class_exists( 'LKBP_Install' ) ? LKBP_Install::table( 'views' ) : $wpdb->prefix . 'lkbp_views';
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		register_rest_route(
			'lkbp/v1',
			'/view',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'ping' ),
				'permission_callback' => '__return_true', // Public: counting a page view, nothing else.
				'args'                => array(
					'id' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/views',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_counts' ),
				'permission_callback' => '__return_true', // Public numbers already shown on the site.
				'args'                => array(
					'ids' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Is this request from a bot?
	 *
	 * @return bool
	 */
	public static function is_bot() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
		if ( '' === $ua ) {
			return true;
		}
		$bots = (array) apply_filters( 'lkbp_bot_words', array( 'bot', 'crawl', 'spider', 'slurp', 'headless', 'lighthouse', 'pingdom', 'preview', 'facebookexternalhit', 'curl', 'wget', 'python', 'java/', 'httpclient', 'scrapy', 'phantom', 'monitor', 'uptime', 'feed', 'validator' ) );
		foreach ( $bots as $word ) {
			if ( '' !== $word && false !== strpos( $ua, $word ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Count one view.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function ping( $req ) {
		$id   = absint( $req['id'] );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || 'publish' !== $post->post_status || ! is_post_type_viewable( $post->post_type ) || ! empty( $post->post_password ) ) {
			return new WP_REST_Response( array( 'counted' => false ), 200 );
		}
		if ( ! self::enabled() || self::lgpi() || self::is_bot() ) {
			return new WP_REST_Response( array( 'counted' => false ), 200 );
		}
		self::add( $id );
		$res = new WP_REST_Response(
			array(
				'counted' => true,
				'views'   => self::get( $id, true ),
			),
			200
		);
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/**
	 * Add a view for today.
	 *
	 * @param int $id  Post id.
	 * @param int $num How many.
	 */
	public static function add( $id, $num = 1 ) {
		global $wpdb;
		$day = current_time( 'Y-m-d' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Our own counter table; an atomic upsert is the whole point.
		$wpdb->query( $wpdb->prepare( 'INSERT INTO %i (post_id, day, views) VALUES (%d, %s, %d) ON DUPLICATE KEY UPDATE views = views + %d', self::table(), $id, $day, $num, $num ) );
		$total = (int) get_post_meta( $id, self::META, true );
		update_post_meta( $id, self::META, $total + $num );
		unset( self::$cache[ $id ] );
	}

	/**
	 * Views for several posts (comma separated ids) – lets cached pages show fresh numbers.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_counts( $req ) {
		$ids = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $req['ids'] ) ) ), 0, 50 );
		$out = array();
		foreach ( $ids as $id ) {
			$p = get_post( $id );
			if ( $p && 'publish' === $p->post_status ) {
				$n          = class_exists( 'Lekhana_Cards' ) ? (int) Lekhana_Cards::views( $p ) : self::get( $id );
				$out[ $id ] = array(
					'n' => $n,
					/* translators: %s: number of views */
					't' => sprintf( _n( '%s view', '%s views', $n, 'lekhana-blogger-pro' ), number_format_i18n( $n ) ),
				);
			}
		}
		return $out;
	}

	/**
	 * Total views of a post.
	 *
	 * @param int  $id    Post id.
	 * @param bool $fresh Skip the cache.
	 * @return int
	 */
	public static function get( $id, $fresh = false ) {
		$id = (int) $id;
		if ( ! $fresh && isset( self::$cache[ $id ] ) ) {
			return self::$cache[ $id ];
		}
		if ( self::lgpi() ) {
			$v = self::lgpi_total( $id );
		} else {
			$v = (int) get_post_meta( $id, self::META, true );
		}
		self::$cache[ $id ] = $v;
		return $v;
	}

	/**
	 * Total from Laghavi Performance Insight.
	 *
	 * @param int $id Post id.
	 * @return int
	 */
	private static function lgpi_total( $id ) {
		global $wpdb;
		$post = get_post( $id );
		if ( ! $post ) {
			return 0;
		}
		$key = 'lgpi_' . $id;
		$v   = wp_cache_get( $key, 'lkbp_views' );
		if ( false === $v ) {
			$v = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(views) FROM %i WHERE obj_type = %s AND obj_id = %d', $wpdb->prefix . 'lgpi_daily', substr( $post->post_type, 0, 20 ), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Reads the companion plugin's counts, cached below.
			wp_cache_set( $key, $v, 'lkbp_views', 600 );
		}
		return (int) $v;
	}

	/**
	 * Views over a period (for category statistics and reports).
	 *
	 * @param int[] $ids   Post ids ([] = all).
	 * @param int   $days  Days back (0 = all time).
	 * @return int
	 */
	public static function sum( $ids = array(), $days = 0 ) {
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( ! $ids ) {
			return 0;
		}
		if ( 0 === (int) $days ) {
			$total = 0;
			foreach ( $ids as $id ) {
				$total += self::get( $id );
			}
			return $total;
		}
		global $wpdb;
		$since = gmdate( 'Y-m-d', time() - (int) $days * DAY_IN_SECONDS );
		if ( self::lgpi() ) {
			$total = 0;
			foreach ( array_chunk( $ids, 200 ) as $chunk ) {
				$total += (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(views) FROM %i WHERE day >= %s AND obj_id IN (' . implode( ',', array_fill( 0, count( $chunk ), '%d' ) ) . ')', array_merge( array( $wpdb->prefix . 'lgpi_daily', $since ), $chunk ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders built for each id.
			}
			return $total;
		}
		$total = 0;
		foreach ( array_chunk( $ids, 200 ) as $chunk ) {
			$total += (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(views) FROM %i WHERE day >= %s AND post_id IN (' . implode( ',', array_fill( 0, count( $chunk ), '%d' ) ) . ')', array_merge( array( self::table(), $since ), $chunk ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders built for each id.
		}
		return $total;
	}

	/**
	 * Feeds Lekhana_Cards::views().
	 *
	 * @param int          $views Views so far.
	 * @param int|WP_Post  $post  Post.
	 * @return int
	 */
	public static function filter_views( $views, $post ) {
		$post = get_post( $post );
		if ( ! $post || self::lgpi() ) {
			return (int) $views; // With Laghavi Performance Insight the free plugin already counted.
		}
		return max( (int) $views, self::get( $post->ID ) );
	}

	/**
	 * Hourly: with Laghavi Performance Insight, copy its totals into post meta so "most viewed" sorting works.
	 */
	public static function sync() {
		global $wpdb;
		if ( ! self::lgpi() ) {
			return;
		}
		$types = Lekhana_Settings::post_types();
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT obj_type, obj_id, SUM(views) AS v FROM %i WHERE obj_type IN (' . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') GROUP BY obj_type, obj_id', array_merge( array( $wpdb->prefix . 'lgpi_daily' ), array_map( static function ( $t ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders built for each type.
			return substr( $t, 0, 20 );
		}, $types ) ) ) );
		foreach ( (array) $rows as $r ) {
			update_post_meta( (int) $r->obj_id, self::META, (int) $r->v );
		}
	}

	/**
	 * Print the ping script on article pages.
	 */
	public static function script() {
		if ( ! is_singular( Lekhana_Settings::post_types() ) || ! self::enabled() || self::lgpi() || is_preview() ) {
			return;
		}
		if ( is_user_logged_in() && current_user_can( 'edit_posts' ) && empty( Lekhana_Settings::get( 'lkbp_views_team', 0 ) ) ) {
			return;
		}
		$id = (int) get_queried_object_id();
		wp_register_script( 'lkbp-views', LKBP_URL . 'assets/js/views-ping.js', array(), lkbp_asset_version( 'assets/js/views-ping.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'lkbp-views',
			'lkbpViews',
			array(
				'url' => esc_url_raw( rest_url( 'lkbp/v1/view' ) ),
				'id'  => $id,
			)
		);
		wp_enqueue_script( 'lkbp-views' );
	}

	/**
	 * Sort by views: orderby=views (front end lists and the admin posts list).
	 *
	 * @param WP_Query $q Query.
	 */
	public static function orderby( $q ) {
		if ( 'views' !== $q->get( 'orderby' ) && 'lkbp_views' !== $q->get( 'orderby' ) ) {
			return;
		}
		self::apply_order( $q, $q->get( 'order' ) ? $q->get( 'order' ) : 'DESC' );
	}

	/**
	 * Make a query sort by views (posts without views last).
	 *
	 * @param WP_Query $q     Query.
	 * @param string   $order ASC or DESC.
	 */
	public static function apply_order( $q, $order = 'DESC' ) {
		$mq   = (array) $q->get( 'meta_query' );
		$mq[] = array(
			'relation'        => 'OR',
			'lkbp_views_have' => array(
				'key'  => self::META,
				'type' => 'NUMERIC',
			),
			'lkbp_views_none' => array(
				'key'     => self::META,
				'compare' => 'NOT EXISTS',
			),
		);
		$q->set( 'meta_query', $mq );
		$q->set(
			'orderby',
			array(
				'lkbp_views_have' => 'ASC' === strtoupper( (string) $order ) ? 'ASC' : 'DESC',
				'date'            => 'DESC',
			)
		);
	}

	/**
	 * Posts list column.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function column( $cols ) {
		if ( self::enabled() || self::lgpi() ) {
			$cols['lkbp_views'] = __( 'Views', 'lekhana-blogger-pro' );
		}
		return $cols;
	}

	/**
	 * Column value.
	 *
	 * @param string $col Column.
	 * @param int    $id  Post id.
	 */
	public static function column_value( $col, $id ) {
		if ( 'lkbp_views' === $col ) {
			echo esc_html( number_format_i18n( self::get( $id ) ) );
		}
	}

	/**
	 * Sortable column.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function sortable( $cols ) {
		$cols['lkbp_views'] = 'views';
		return $cols;
	}

	/**
	 * Settings section.
	 *
	 * @param array $s Settings.
	 */
	public static function settings( $s ) {
		?>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'Article views', 'lekhana-blogger-pro' ); ?> <span class="lekhana-badge lekhana-badge--pro">Pro</span></h2>
			<?php if ( self::lgpi() ) : ?>
				<p class="lekhana-help"><?php esc_html_e( 'Laghavi Performance Insight is active, so its cookieless page views are used for views and “most viewed” sorting.', 'lekhana-blogger-pro' ); ?></p>
			<?php endif; ?>
			<div class="lekhana-field">
				<span class="lekhana-label"><?php esc_html_e( 'View counter', 'lekhana-blogger-pro' ); ?></span>
				<label><input type="checkbox" name="lekhana[lkbp_views]" value="1" <?php checked( ! empty( $s['lkbp_views'] ) ); ?> /> <?php esc_html_e( 'Count how often each article is read', 'lekhana-blogger-pro' ); ?></label>
				<p class="lekhana-help"><?php esc_html_e( 'No cookies and no IP addresses are stored. Search engines and other bots are skipped. It keeps working when your pages are cached.', 'lekhana-blogger-pro' ); ?></p>
			</div>
			<div class="lekhana-field">
				<span class="lekhana-label"><?php esc_html_e( 'Your team', 'lekhana-blogger-pro' ); ?></span>
				<label><input type="checkbox" name="lekhana[lkbp_views_team]" value="1" <?php checked( ! empty( $s['lkbp_views_team'] ) ); ?> /> <?php esc_html_e( 'Also count visits by logged-in editors and authors', 'lekhana-blogger-pro' ); ?></label>
			</div>
		</div>
		<?php
	}

	/**
	 * Save the settings section.
	 *
	 * @param array $values Clean values.
	 * @param array $in     Submitted values.
	 * @return array
	 */
	public static function save_settings( $values, $in ) {
		$values['lkbp_views']      = empty( $in['lkbp_views'] ) ? 0 : 1;
		$values['lkbp_views_team'] = empty( $in['lkbp_views_team'] ) ? 0 : 1;
		return $values;
	}
}
