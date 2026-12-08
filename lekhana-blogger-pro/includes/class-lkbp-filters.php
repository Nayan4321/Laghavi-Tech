<?php
/**
 * Filter bar: visitors narrow a list by category, tag, author, month, words and order without reloading the
 * page. Works as a plain GET form without JavaScript (the main query and the shortcode's own list read the
 * mf_* query args), and through REST with JavaScript.
 *
 * Query args (shared with the builder's Filter bar widget): mf_s, mf_cat (slug or id), mf_tag (slug),
 * mf_author (id), mf_m (YYYYMM), mf_sort, mf_group (id of a series/campaign).
 *
 * Public API:
 * - LKBP_Filters::bar( $args )           HTML of a filter bar.
 * - LKBP_Filters::request( $src )        Clean filter values from an array (default $_GET).
 * - LKBP_Filters::apply( $query, $f )    Add filter values to WP_Query arguments.
 * - REST GET lkbp/v1/filter              state, sig, mf_* → { html, found, label } of the filtered list.
 * - Shortcode [lekhana_filters] and block "lekhana/filters".
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Filters.
 */
class LKBP_Filters {

	/**
	 * Bars printed on this request.
	 *
	 * @var int
	 */
	private static $count = 0;

	/**
	 * The main query's own arguments before the visitor's filters were added.
	 *
	 * @var array|null
	 */
	private static $base = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'main_query' ), 12 );
		add_action( 'pre_get_posts', array( __CLASS__, 'sort_query' ), 40 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'lekhana_archive_header', array( __CLASS__, 'archive_header' ), 10, 2 );
		add_action( 'save_post', array( __CLASS__, 'flush' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'early_assets' ), 20 );
	}

	/**
	 * Queue the styles in the head when the page's content holds the shortcode or block (classic themes).
	 */
	public static function early_assets() {
		global $wp_query;
		if ( ! $wp_query || empty( $wp_query->posts ) || ! class_exists( 'Lekhana_Render' ) ) {
			return;
		}
		foreach ( array_slice( (array) $wp_query->posts, 0, 20 ) as $p ) {
			if ( $p instanceof WP_Post && ( has_shortcode( $p->post_content, 'lekhana_filters' ) || has_block( 'lekhana/filters', $p ) ) ) {
				Lekhana_Render::enqueue( 'grid', Lekhana_Design::saved( 'archive' ) );
				self::enqueue();
				return;
			}
		}
	}

	/**
	 * Shortcode, block and the editor script of the block.
	 */
	public static function register() {
		add_shortcode( 'lekhana_filters', array( __CLASS__, 'shortcode' ) );
		wp_register_script( 'lkbp-filters-block', LKBP_URL . 'assets/js/filters-block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ), lkbp_asset_version( 'assets/js/filters-block.js' ), true );
		wp_set_script_translations( 'lkbp-filters-block', 'lekhana-blogger-pro' );
		$layouts = array();
		if ( class_exists( 'Lekhana_Layouts' ) ) {
			foreach ( Lekhana_Layouts::archive() as $k => $l ) {
				if ( 'theme' !== $k ) {
					$layouts[] = array(
						'value' => $k,
						'label' => $l['label'],
					);
				}
			}
		}
		wp_localize_script(
			'lkbp-filters-block',
			'lkbpFiltersBlock',
			array(
				'fields'  => self::fields(),
				'layouts' => $layouts,
			)
		);
		register_block_type(
			'lekhana/filters',
			array(
				'api_version'     => 3,
				'title'           => __( 'Lekhana filters', 'lekhana-blogger-pro' ),
				'description'     => __( 'A filter bar for a list of articles: category, tag, author, month, words and order.', 'lekhana-blogger-pro' ),
				'category'        => 'widgets',
				'icon'            => 'filter',
				'editor_script'   => 'lkbp-filters-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
				'attributes'      => array(
					'fields'   => array(
						'type'    => 'array',
						'default' => array( 'search', 'category', 'tag', 'author', 'date', 'sort' ),
					),
					'style'    => array(
						'type'    => 'string',
						'default' => 'select',
					),
					'live'     => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'showList' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'layout'   => array(
						'type'    => 'string',
						'default' => 'grid',
					),
					'count'    => array(
						'type'    => 'number',
						'default' => 9,
					),
					'postType' => array(
						'type'    => 'string',
						'default' => 'post',
					),
					'category' => array(
						'type'    => 'string',
						'default' => '',
					),
					'align'    => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Filters a bar can show.
	 *
	 * @return array key => label
	 */
	public static function fields() {
		return array(
			'search'   => __( 'Search words', 'lekhana-blogger-pro' ),
			'category' => __( 'Category', 'lekhana-blogger-pro' ),
			'tag'      => __( 'Tag', 'lekhana-blogger-pro' ),
			'author'   => __( 'Author', 'lekhana-blogger-pro' ),
			'date'     => __( 'Month', 'lekhana-blogger-pro' ),
			'sort'     => __( 'Order', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Orders a visitor can choose.
	 *
	 * @return array key => label
	 */
	public static function sorts() {
		$all = class_exists( 'LKBP_Archives' ) ? LKBP_Archives::sorts() : array( 'date' => __( 'Newest first', 'lekhana-blogger-pro' ) );
		unset( $all['menu_order'], $all['random'] );
		return $all;
	}

	/* ---------------------------------------------------------------------
	 * Values and queries.
	 * ------------------------------------------------------------------- */

	/**
	 * Clean filter values.
	 *
	 * @param array|null $src Source (default: the query string).
	 * @return array s, cat, tag, author, m, sort, group
	 */
	public static function request( $src = null ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only list filters.
		$src = is_array( $src ) ? $src : wp_unslash( $_GET );
		$get = static function ( $k ) use ( $src ) {
			return isset( $src[ $k ] ) && is_scalar( $src[ $k ] ) ? trim( (string) $src[ $k ] ) : '';
		};
		$f = array(
			's'      => sanitize_text_field( $get( 'mf_s' ) ),
			'cat'    => sanitize_title( $get( 'mf_cat' ) ),
			'tag'    => sanitize_title( $get( 'mf_tag' ) ),
			'author' => absint( $get( 'mf_author' ) ),
			'm'      => preg_replace( '/[^0-9]/', '', $get( 'mf_m' ) ),
			'sort'   => sanitize_key( $get( 'mf_sort' ) ),
			'group'  => absint( $get( 'mf_group' ) ),
		);
		$f['s']    = function_exists( 'mb_substr' ) ? mb_substr( $f['s'], 0, 100 ) : substr( $f['s'], 0, 100 );
		$f['m']    = 6 === strlen( (string) $f['m'] ) ? (string) $f['m'] : '';
		$f['sort'] = isset( self::sorts()[ $f['sort'] ] ) ? $f['sort'] : '';
		return $f;
	}

	/**
	 * Any filter set?
	 *
	 * @param array $f Values.
	 * @return bool
	 */
	public static function active( $f ) {
		return (bool) array_filter( (array) $f );
	}

	/**
	 * Tax query clauses for filter values.
	 *
	 * @param array $f Values.
	 * @return array
	 */
	private static function tax_clauses( $f ) {
		$tax = array();
		if ( '' !== $f['cat'] ) {
			$tax[] = array(
				'taxonomy' => 'category',
				'field'    => ctype_digit( $f['cat'] ) ? 'term_id' : 'slug',
				'terms'    => array( ctype_digit( $f['cat'] ) ? (int) $f['cat'] : $f['cat'] ),
			);
		}
		if ( '' !== $f['tag'] ) {
			$tax[] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'slug',
				'terms'    => array( $f['tag'] ),
			);
		}
		if ( $f['group'] && taxonomy_exists( 'lekhana_group' ) ) {
			$tax[] = array(
				'taxonomy' => 'lekhana_group',
				'field'    => 'term_id',
				'terms'    => array( $f['group'] ),
			);
		}
		return $tax;
	}

	/**
	 * Add filter values to WP_Query arguments.
	 *
	 * @param array $args WP_Query arguments.
	 * @param array $f    Values from request().
	 * @return array
	 */
	public static function apply( $args, $f ) {
		$args = (array) $args;
		$tax  = self::tax_clauses( $f );
		if ( $tax ) {
			$old = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : array();
			unset( $old['relation'] );
			$args['tax_query'] = array_merge( array( 'relation' => 'AND' ), array_values( $old ), $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Visitor filters.
		}
		if ( $f['author'] ) {
			unset( $args['author_name'] );
			$args['author'] = (int) $f['author'];
		}
		if ( '' !== $f['m'] ) {
			$args['m'] = $f['m'];
		}
		if ( '' !== $f['s'] ) {
			$args['s'] = $f['s'];
		}
		if ( '' !== $f['sort'] ) {
			unset( $args['orderby'], $args['order'] );
			$args['lkbp_sort'] = $f['sort'];
		}
		return $args;
	}

	/**
	 * The page's main list follows the filters in the address (also without JavaScript).
	 *
	 * @param WP_Query $q Query.
	 */
	public static function main_query( $q ) {
		if ( is_admin() || ! $q->is_main_query() || $q->is_feed() || ! ( $q->is_home() || $q->is_archive() || $q->is_search() ) ) {
			return;
		}
		$f = self::request();
		if ( ! self::active( $f ) ) {
			return;
		}
		// Do not narrow the author page by another author, or a tag page by another tag.
		if ( $q->is_author() ) {
			$f['author'] = 0;
		}
		self::$base = (array) $q->query;
		$args       = self::apply(
			array(
				'tax_query' => $q->get( 'tax_query' ) ? $q->get( 'tax_query' ) : array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Visitor filters.
			),
			$f
		);
		foreach ( $args as $k => $v ) {
			$q->set( $k, $v );
			// Also in the public query, so "load more" pages (built from it) stay filtered.
			$q->query[ $k ] = $v;
		}
		if ( '' !== $f['sort'] ) {
			$q->set( 'orderby', '' );
		}
	}

	/**
	 * Any query with "lkbp_sort" gets that order (main query, filtered lists, their "load more" pages).
	 *
	 * @param WP_Query $q Query.
	 */
	public static function sort_query( $q ) {
		$sort = (string) $q->get( 'lkbp_sort' );
		if ( '' === $sort || ! class_exists( 'LKBP_Archives' ) || $q->get( 'lkbp_sorted' ) ) {
			return;
		}
		$q->set( 'lkbp_sorted', 1 );
		if ( 'date' === $sort ) {
			$q->set( 'orderby', 'date' );
			$q->set( 'order', 'DESC' );
			return;
		}
		LKBP_Archives::apply_sort( $q, $sort );
	}

	/* ---------------------------------------------------------------------
	 * Signed state of a list.
	 * ------------------------------------------------------------------- */

	/**
	 * Signature of a state.
	 *
	 * @param string $state State.
	 * @return string
	 */
	private static function sign( $state ) {
		return wp_hash( 'lkbp_filter|' . $state, 'nonce' );
	}

	/**
	 * Encode what the REST endpoint needs to print a list.
	 *
	 * @param array  $query   WP_Query arguments without the filters.
	 * @param string $layout  Archive layout.
	 * @param array  $design  Design.
	 * @param string $heading h2, h3 or h4.
	 * @return array state, sig
	 */
	public static function state( $query, $layout, $design, $heading = 'h2' ) {
		$diff = array();
		foreach ( Lekhana_Design::defaults() as $k => $v ) {
			if ( array_key_exists( $k, $design ) && $design[ $k ] !== $v ) {
				$diff[ $k ] = $design[ $k ];
			}
		}
		unset( $query['paged'], $query['page'] );
		$state = base64_encode( (string) wp_json_encode( array( 'q' => $query, 'l' => $layout, 'd' => $diff, 'h' => $heading ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Transport encoding of a signed state.
		return array( $state, self::sign( $state ) );
	}

	/**
	 * State of the page's main list (when it uses a Lekhana layout).
	 *
	 * @return array|null state, sig
	 */
	public static function main_state() {
		global $wp_query;
		$cur = class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'current' ) ? Lekhana_Render::current() : null;
		if ( ! $cur || 'archive' !== $cur['kind'] || ! $wp_query instanceof WP_Query ) {
			return null;
		}
		$query = null !== self::$base ? self::$base : (array) $wp_query->query;
		foreach ( array_keys( $query ) as $k ) {
			if ( 0 === strpos( (string) $k, 'mf_' ) ) {
				unset( $query[ $k ] );
			}
		}
		$query['posts_per_page'] = (int) $wp_query->get( 'posts_per_page' );
		if ( $wp_query->get( 'post_type' ) ) {
			$query['post_type'] = $wp_query->get( 'post_type' );
		} elseif ( $wp_query->is_home() || $wp_query->is_archive() ) {
			$query['post_type'] = Lekhana_Settings::post_types();
		}
		if ( $wp_query->get( 'post__not_in' ) ) {
			$query['post__not_in'] = array_map( 'intval', (array) $wp_query->get( 'post__not_in' ) );
		}
		// The page's own order (category setting), unless the visitor chose one.
		$own_sort = class_exists( 'LKBP_Archives' ) ? LKBP_Archives::own( LKBP_Archives::current_object() ) : array();
		$sort     = ! empty( $own_sort['sort'] ) ? $own_sort['sort'] : ( class_exists( 'LKBP_Archives' ) ? (string) LKBP_Archives::settings()['sort'] : '' );
		if ( '' !== $sort && 'date' !== $sort ) {
			$query['lkbp_sort'] = $sort;
		}
		return self::state( $query, $cur['layout'], (array) $cur['design'], 'h2' );
	}

	/* ---------------------------------------------------------------------
	 * REST.
	 * ------------------------------------------------------------------- */

	/**
	 * Routes.
	 */
	public static function routes() {
		register_rest_route(
			'lkbp/v1',
			'/filter',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_filter' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'state' => array(
						'type'     => 'string',
						'required' => true,
					),
					'sig'   => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * The filtered list (public, read-only; the list's own settings travel signed).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_filter( $req ) {
		$state = (string) $req['state'];
		if ( ! hash_equals( self::sign( $state ), (string) $req['sig'] ) ) {
			return new WP_Error( 'lkbp_bad_state', __( 'This list has changed. Please reload the page.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		$data = json_decode( (string) base64_decode( $state ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Signed state made by state().
		if ( ! is_array( $data ) || ! isset( $data['q'], $data['l'] ) || ! class_exists( 'Lekhana_Render' ) ) {
			return new WP_Error( 'lkbp_bad_state', __( 'This list has changed. Please reload the page.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		$f     = self::request( $req->get_query_params() );
		$query = self::apply( (array) $data['q'], $f );
		$per   = isset( $query['posts_per_page'] ) ? (int) $query['posts_per_page'] : (int) get_option( 'posts_per_page' );

		$query['posts_per_page']      = max( 1, min( 100, $per > 0 ? $per : 10 ) );
		$query['post_status']         = 'publish';
		$query['ignore_sticky_posts'] = true;
		$query['paged']               = 1;

		$layout = Lekhana_Layouts::exists( (string) $data['l'], 'archive' ) && 'theme' !== $data['l'] ? (string) $data['l'] : 'grid';
		$design = Lekhana_Design::sanitize( wp_parse_args( (array) $data['d'], Lekhana_Design::defaults() ) );
		// Page links of a list printed here could not point anywhere: use "load more" instead.
		if ( in_array( $design['pagination'], array( 'numbers', 'prev_next' ), true ) ) {
			$design['pagination'] = 'load_more';
		}
		$q    = new WP_Query( $query );
		$html = Lekhana_Render::posts(
			$q,
			$layout,
			$design,
			array(
				'heading' => isset( $data['h'] ) ? (string) $data['h'] : 'h2',
				'query'   => $query,
				'class'   => 'lkbp-filtered-list',
				'empty'   => __( 'No articles match these filters. Try fewer filters.', 'lekhana-blogger-pro' ),
			)
		);
		wp_reset_postdata();
		$found = (int) $q->found_posts;
		return rest_ensure_response(
			array(
				'html'   => $html,
				'found'  => $found,
				/* translators: %s: number of articles */
				'label'  => sprintf( _n( '%s article', '%s articles', $found, 'lekhana-blogger-pro' ), number_format_i18n( $found ) ),
				'active' => self::active( $f ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * The bar.
	 * ------------------------------------------------------------------- */

	/**
	 * Months that have articles (newest first).
	 *
	 * @return array YYYYMM => label
	 */
	private static function months() {
		$rows = get_transient( 'lkbp_filter_months' );
		if ( false === $rows ) {
			global $wpdb;
			$types = Lekhana_Settings::post_types();
			$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders built above; cached in a transient.
			$rows = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT DATE_FORMAT(post_date, '%%Y%%m') AS ym FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) ORDER BY ym DESC LIMIT 60", $types ) );
			set_transient( 'lkbp_filter_months', $rows, DAY_IN_SECONDS );
		}
		$out = array();
		foreach ( (array) $rows as $ym ) {
			$ym = (string) $ym;
			if ( 6 === strlen( $ym ) ) {
				$out[ $ym ] = date_i18n( 'F Y', (int) mktime( 0, 0, 0, (int) substr( $ym, 4, 2 ), 1, (int) substr( $ym, 0, 4 ) ) );
			}
		}
		return $out;
	}

	/**
	 * Forget cached choices when content changes.
	 */
	public static function flush() {
		delete_transient( 'lkbp_filter_months' );
	}

	/**
	 * Categories to offer.
	 *
	 * @param WP_Term|null $parent Only children of this category.
	 * @return WP_Term[]
	 */
	private static function categories( $parent = null ) {
		$s    = class_exists( 'LKBP_Archives' ) ? LKBP_Archives::settings() : array(
			'hide_empty' => 1,
			'exclude'    => array(),
		);
		$args = array(
			'taxonomy'   => 'category',
			'hide_empty' => ! empty( $s['hide_empty'] ),
			'exclude'    => array_map( 'intval', (array) $s['exclude'] ),
			'number'     => 80,
			'orderby'    => 'name',
		);
		if ( $parent instanceof WP_Term ) {
			$args['child_of'] = $parent->term_id;
		}
		$terms = get_terms( $args );
		return is_array( $terms ) ? $terms : array();
	}

	/**
	 * A labelled select.
	 *
	 * @param string $id      Id.
	 * @param string $name    Field name.
	 * @param string $label   Label.
	 * @param array  $choices value => label (the first is "all").
	 * @param string $current Current value.
	 * @return string
	 */
	private static function select( $id, $name, $label, $choices, $current ) {
		$out = '<div class="lkbp-filters__field"><label class="lkbp-filters__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $choices as $v => $l ) {
			$out .= '<option value="' . esc_attr( (string) $v ) . '"' . selected( (string) $current, (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $out . '</select></div>';
	}

	/**
	 * HTML of a filter bar.
	 *
	 * @param array $args fields (keys of fields()), style (select|chips: categories as buttons), live (bool),
	 *                    submit (button text), target (CSS selector of the list; '' = the list after the bar),
	 *                    state / sig (signed list for the REST endpoint; 'main' = the page's main list),
	 *                    action (form URL), label (name of the bar for screen readers), class.
	 * @return string
	 */
	public static function bar( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'fields' => array_keys( self::fields() ),
				'style'  => 'select',
				'live'   => true,
				'submit' => '',
				'target' => '',
				'state'  => '',
				'sig'    => '',
				'action' => '',
				'label'  => __( 'Filter articles', 'lekhana-blogger-pro' ),
				'class'  => '',
			)
		);
		$fields = array_values( array_intersect( array_map( 'sanitize_key', (array) $args['fields'] ), array_keys( self::fields() ) ) );
		if ( ! $fields ) {
			return '';
		}
		if ( 'main' === $args['state'] ) {
			$main          = self::main_state();
			$args['state'] = $main ? $main[0] : '';
			$args['sig']   = $main ? $main[1] : '';
		}
		++self::$count;
		$n   = self::$count;
		$f   = self::request();
		$obj = is_admin() || wp_is_json_request() ? null : get_queried_object();
		if ( '' === $args['action'] ) {
			$args['action'] = remove_query_arg( array_merge( array_map( static function ( $k ) { return 'mf_' . $k; }, array( 's', 'cat', 'tag', 'author', 'm', 'sort', 'group' ) ), array( 'paged', 'mpg' ) ) );
			$args['action'] = preg_replace( '#/page/\d+/?#', '/', (string) $args['action'] );
		}

		$html = '';
		foreach ( $fields as $field ) {
			switch ( $field ) {
				case 'search':
					$html .= '<div class="lkbp-filters__field lkbp-filters__field--search"><label class="lkbp-filters__label" for="lkbp-f' . $n . '-s">' . esc_html__( 'Search', 'lekhana-blogger-pro' ) . '</label><input type="search" id="lkbp-f' . $n . '-s" name="mf_s" value="' . esc_attr( $f['s'] ) . '" placeholder="' . esc_attr__( 'Words in the article…', 'lekhana-blogger-pro' ) . '" autocomplete="off" /></div>';
					break;
				case 'category':
					$parent = $obj instanceof WP_Term && 'category' === $obj->taxonomy ? $obj : null;
					$cats   = self::categories( $parent );
					if ( count( $cats ) < ( $parent ? 1 : 2 ) ) {
						break;
					}
					if ( 'chips' === $args['style'] ) {
						$html .= '<fieldset class="lkbp-filters__chips"><legend class="lkbp-filters__label">' . esc_html__( 'Category', 'lekhana-blogger-pro' ) . '</legend>';
						$html .= '<label class="lkbp-chip"><input type="radio" name="mf_cat" value=""' . checked( $f['cat'], '', false ) . ' /><span>' . esc_html__( 'All', 'lekhana-blogger-pro' ) . '</span></label>';
						foreach ( $cats as $c ) {
							$on    = $f['cat'] === $c->slug || $f['cat'] === (string) $c->term_id;
							$html .= '<label class="lkbp-chip"><input type="radio" name="mf_cat" value="' . esc_attr( $c->slug ) . '"' . checked( $on, true, false ) . ' /><span>' . esc_html( $c->name ) . '</span></label>';
						}
						$html .= '</fieldset>';
					} else {
						$choices = array( '' => $parent ? __( 'All subcategories', 'lekhana-blogger-pro' ) : __( 'All categories', 'lekhana-blogger-pro' ) );
						foreach ( $cats as $c ) {
							$choices[ $c->slug ] = $c->name;
						}
						$html .= self::select( 'lkbp-f' . $n . '-cat', 'mf_cat', __( 'Category', 'lekhana-blogger-pro' ), $choices, $f['cat'] );
					}
					break;
				case 'tag':
					if ( $obj instanceof WP_Term && 'post_tag' === $obj->taxonomy ) {
						break;
					}
					$tags = get_terms(
						array(
							'taxonomy'   => 'post_tag',
							'hide_empty' => true,
							'number'     => 60,
							'orderby'    => 'count',
							'order'      => 'DESC',
						)
					);
					if ( ! is_array( $tags ) || ! $tags ) {
						break;
					}
					usort(
						$tags,
						static function ( $a, $b ) {
							return strcasecmp( $a->name, $b->name );
						}
					);
					$choices = array( '' => __( 'All tags', 'lekhana-blogger-pro' ) );
					foreach ( $tags as $t ) {
						$choices[ $t->slug ] = $t->name;
					}
					$html .= self::select( 'lkbp-f' . $n . '-tag', 'mf_tag', __( 'Tag', 'lekhana-blogger-pro' ), $choices, $f['tag'] );
					break;
				case 'author':
					if ( $obj instanceof WP_User ) {
						break;
					}
					$users = get_users(
						array(
							'has_published_posts' => Lekhana_Settings::post_types(),
							'fields'              => array( 'ID', 'display_name' ),
							'orderby'             => 'display_name',
							'number'              => 100,
						)
					);
					if ( count( $users ) < 2 ) {
						break;
					}
					$choices = array( '' => __( 'All authors', 'lekhana-blogger-pro' ) );
					foreach ( $users as $u ) {
						$choices[ (int) $u->ID ] = $u->display_name;
					}
					$html .= self::select( 'lkbp-f' . $n . '-author', 'mf_author', __( 'Author', 'lekhana-blogger-pro' ), $choices, $f['author'] ? (string) $f['author'] : '' );
					break;
				case 'date':
					if ( is_date() ) {
						break;
					}
					$months = self::months();
					if ( count( $months ) < 2 ) {
						break;
					}
					$html .= self::select( 'lkbp-f' . $n . '-m', 'mf_m', __( 'Month', 'lekhana-blogger-pro' ), array( '' => __( 'Any time', 'lekhana-blogger-pro' ) ) + $months, $f['m'] );
					break;
				case 'sort':
					$sorts = self::sorts();
					$first = array( '' => __( 'Default order', 'lekhana-blogger-pro' ) );
					$html .= self::select( 'lkbp-f' . $n . '-sort', 'mf_sort', __( 'Order', 'lekhana-blogger-pro' ), $first + $sorts, $f['sort'] );
					break;
			}
		}
		if ( '' === $html ) {
			return '';
		}
		$submit = '' !== (string) $args['submit'] ? (string) apply_filters( 'lekhana_string', (string) $args['submit'], 'filters_submit' ) : __( 'Show articles', 'lekhana-blogger-pro' );
		$class  = 'lkbp-filters' . ( 'chips' === $args['style'] ? ' lkbp-filters--chips' : '' ) . ( '' !== $args['class'] ? ' ' . implode( ' ', array_map( 'sanitize_html_class', explode( ' ', (string) $args['class'] ) ) ) : '' );

		$out  = '<div class="' . esc_attr( $class ) . '" data-lkbp-filters';
		$out .= ' data-live="' . ( $args['live'] ? '1' : '0' ) . '"';
		$out .= '' !== $args['target'] ? ' data-target="' . esc_attr( (string) $args['target'] ) . '"' : '';
		$out .= '' !== $args['state'] ? ' data-state="' . esc_attr( (string) $args['state'] ) . '" data-sig="' . esc_attr( (string) $args['sig'] ) . '"' : '';
		$out .= '>';
		$out .= '<form class="lkbp-filters__form" method="get" action="' . esc_url( (string) $args['action'] ) . '" role="search" aria-label="' . esc_attr( (string) $args['label'] ) . '">';
		$out .= $html;
		$out .= '<div class="lkbp-filters__actions"><button type="submit" class="lkbp-filters__go">' . esc_html( $submit ) . '</button>';
		$out .= '<a class="lkbp-filters__reset" href="' . esc_url( (string) $args['action'] ) . '"' . ( self::active( $f ) ? '' : ' hidden' ) . '>' . esc_html__( 'Clear', 'lekhana-blogger-pro' ) . '</a></div>';
		$out .= '<p class="lkbp-filters__status" role="status" aria-live="polite"></p>';
		$out .= '</form></div>';
		self::enqueue();
		return $out;
	}

	/**
	 * Front-end assets of the bar.
	 */
	private static function enqueue() {
		if ( class_exists( 'LKBP_Layouts' ) ) {
			LKBP_Layouts::enqueue();
		}
	}

	/* ---------------------------------------------------------------------
	 * Where the bar appears.
	 * ------------------------------------------------------------------- */

	/**
	 * Archive pages: the Pro header, pinned posts and (when on) the filter bar.
	 *
	 * @param string $html Header of the free plugin.
	 * @param array  $ctx  Context.
	 * @return string
	 */
	public static function archive_header( $html, $ctx ) {
		if ( class_exists( 'LKBP_Archives' ) ) {
			$obj = isset( $ctx['object'] ) ? $ctx['object'] : null;
			if ( $obj instanceof WP_Term || $obj instanceof WP_User ) {
				$cur    = class_exists( 'Lekhana_Render' ) ? Lekhana_Render::current() : null;
				$design = $cur ? (array) $cur['design'] : array();
				$html   = LKBP_Archives::header_html( $ctx ) . LKBP_Archives::pinned_html( $ctx, $design );
			}
			$s = LKBP_Archives::settings();
			if ( ! empty( $s['filters'] ) && isset( $ctx['type'] ) && in_array( $ctx['type'], (array) $s['filter_on'], true ) ) {
				$html .= self::bar(
					array(
						'fields' => (array) $s['fields'],
						'state'  => 'main',
					)
				);
			}
		}
		return $html;
	}

	/**
	 * [lekhana_filters fields="search,category,tag,author,date,sort" style="select|chips" live="yes" submit=""
	 * target="" list="no"] – with list="yes" (or a layout) the bar prints its own list below it and accepts the
	 * attributes of [lekhana_posts]: layout, count, post_type, category, tag, author, orderby, order, pagination,
	 * heading, and any design setting.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = is_array( $atts ) ? $atts : array();
		$a    = wp_parse_args(
			$atts,
			array(
				'fields'     => 'search,category,tag,author,date,sort',
				'style'      => 'select',
				'live'       => 'yes',
				'submit'     => '',
				'target'     => '',
				'list'       => isset( $atts['layout'] ) ? 'yes' : 'no',
				'layout'     => 'grid',
				'count'      => 9,
				'post_type'  => 'post',
				'category'   => '',
				'tag'        => '',
				'author'     => '',
				'orderby'    => 'date',
				'order'      => 'DESC',
				'pagination' => 'load_more',
				'heading'    => 'h3',
			)
		);
		$bar = array(
			'fields' => array_map( 'trim', explode( ',', (string) $a['fields'] ) ),
			'style'  => 'chips' === $a['style'] ? 'chips' : 'select',
			'live'   => ! in_array( strtolower( (string) $a['live'] ), array( 'no', '0', 'false', 'off' ), true ),
			'submit' => (string) $a['submit'],
			'target' => sanitize_text_field( (string) $a['target'] ),
		);
		$own = in_array( strtolower( (string) $a['list'] ), array( 'yes', '1', 'true', 'on' ), true ) && class_exists( 'Lekhana_Render' );
		if ( ! $own ) {
			$bar['state'] = 'main';
			return self::bar( $bar );
		}

		$layout = Lekhana_Layouts::exists( (string) $a['layout'], 'archive' ) && 'theme' !== $a['layout'] ? (string) $a['layout'] : 'grid';
		$design = Lekhana_Design::resolve(
			'archive',
			$layout,
			array(
				'type'   => 'shortcode',
				'object' => null,
			)
		);
		$schema = Lekhana_Design::schema();
		foreach ( $atts as $key => $value ) {
			if ( isset( $schema[ $key ] ) && 'pagination' !== $key ) {
				$design[ $key ] = 'list' === $schema[ $key ][1] ? array_map( 'trim', explode( ',', (string) $value ) ) : $value;
			}
		}
		$design['pagination'] = in_array( $a['pagination'], array( 'load_more', 'infinite', 'none' ), true ) ? $a['pagination'] : 'load_more';
		$design               = Lekhana_Design::sanitize( $design );

		$types = array_values(
			array_filter(
				array_map( 'sanitize_key', explode( ',', (string) $a['post_type'] ) ),
				static function ( $t ) {
					$o = get_post_type_object( $t );
					return $o && $o->public;
				}
			)
		);
		$query = array(
			'post_type'           => $types ? $types : array( 'post' ),
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 50, (int) $a['count'] ) ),
			'orderby'             => in_array( $a['orderby'], array( 'date', 'modified', 'title', 'comment_count', 'menu_order' ), true ) ? $a['orderby'] : 'date',
			'order'               => 'ASC' === strtoupper( (string) $a['order'] ) ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
		);
		if ( '' !== (string) $a['category'] ) {
			$query['category_name'] = implode( ',', array_map( 'sanitize_title', explode( ',', (string) $a['category'] ) ) );
		}
		if ( '' !== (string) $a['tag'] ) {
			$query['tag'] = implode( ',', array_map( 'sanitize_title', explode( ',', (string) $a['tag'] ) ) );
		}
		if ( '' !== (string) $a['author'] ) {
			$query['author'] = absint( $a['author'] );
		}
		$heading = in_array( $a['heading'], array( 'h2', 'h3', 'h4' ), true ) ? (string) $a['heading'] : 'h3';
		$signed  = self::state( $query, $layout, $design, $heading );

		$run = self::apply( $query, self::request() );
		$q   = new WP_Query( $run );
		$box = 'lkbp-filtered-' . ( self::$count + 1 );

		$bar['state']  = $signed[0];
		$bar['sig']    = $signed[1];
		$bar['target'] = '#' . $box . ' .lekhana-posts';
		$out           = '<div class="lkbp-filtered" id="' . esc_attr( $box ) . '">' . self::bar( $bar );
		$out          .= Lekhana_Render::posts(
			$q,
			$layout,
			$design,
			array(
				'heading' => $heading,
				'query'   => $run,
				'class'   => 'lekhana-posts--embed lkbp-filtered-list',
				'empty'   => __( 'No articles match these filters. Try fewer filters.', 'lekhana-blogger-pro' ),
			)
		);
		wp_reset_postdata();
		return $out . '</div>';
	}

	/**
	 * The block.
	 *
	 * @param array $attr Attributes.
	 * @return string
	 */
	public static function render_block( $attr ) {
		$attr  = (array) $attr;
		$atts  = array(
			'fields'    => implode( ',', array_map( 'sanitize_key', isset( $attr['fields'] ) ? (array) $attr['fields'] : array() ) ),
			'style'     => isset( $attr['style'] ) && 'chips' === $attr['style'] ? 'chips' : 'select',
			'live'      => ! isset( $attr['live'] ) || ! empty( $attr['live'] ) ? 'yes' : 'no',
			'list'      => ! isset( $attr['showList'] ) || ! empty( $attr['showList'] ) ? 'yes' : 'no',
			'layout'    => isset( $attr['layout'] ) ? sanitize_key( (string) $attr['layout'] ) : 'grid',
			'count'     => isset( $attr['count'] ) ? (int) $attr['count'] : 9,
			'post_type' => isset( $attr['postType'] ) ? sanitize_key( (string) $attr['postType'] ) : 'post',
			'category'  => isset( $attr['category'] ) ? sanitize_text_field( (string) $attr['category'] ) : '',
		);
		if ( 'no' === $atts['list'] ) {
			unset( $atts['layout'] );
		}
		$html = self::shortcode( $atts );
		if ( '' === $html && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<p>' . esc_html__( 'The filter bar appears on lists of articles. Turn on "Show its own list" or place it on a category or blog page.', 'lekhana-blogger-pro' ) . '</p>';
		}
		$class = 'wp-block-lekhana-filters' . ( ! empty( $attr['align'] ) ? ' align' . sanitize_html_class( (string) $attr['align'] ) : '' );
		return '<div class="' . esc_attr( $class ) . '">' . $html . '</div>';
	}
}
