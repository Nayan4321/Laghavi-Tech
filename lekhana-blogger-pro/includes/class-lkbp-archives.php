<?php
/**
 * Category, tag and author pages: layout and design per page, header style, cover image, colour,
 * pinned (featured) posts, sorting, posts per page, pagination type, statistics, author bios, social
 * links and article collections, and hiding empty categories in lists.
 *
 * Term meta: _lekhana_layout (shared with the free plugin), _lkbp_design, _lkbp_header, _lkbp_cover,
 * _lkbp_color, _lkbp_pinned (ids), _lkbp_sort, _lkbp_pagination, _lkbp_per_page, _lkbp_stats.
 * User meta (author pages): _lekhana_author_layout (free) and the same keys with "_lkbp_a_" in place of "_lkbp_".
 * Settings: option "lkbp_archives".
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Archives.
 */
class LKBP_Archives {

	const OPTION = 'lkbp_archives';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_meta' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'term_hooks' ) );
		add_action( 'show_user_profile', array( __CLASS__, 'user_fields' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'user_fields' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_user' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_user' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_post_lkbp_archives', array( __CLASS__, 'save_settings' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'query' ), 15 );
		add_filter( 'posts_orderby', array( __CLASS__, 'random_order' ), 10, 2 );
		add_filter( 'lekhana_design', array( __CLASS__, 'design' ), 10, 4 );
		add_action( 'save_post', array( __CLASS__, 'flush_stats' ) );
		// Hide empty / excluded categories in lists.
		add_filter( 'widget_categories_args', array( __CLASS__, 'list_args' ) );
		add_filter( 'widget_categories_dropdown_args', array( __CLASS__, 'list_args' ) );
		add_filter( 'render_block_data', array( __CLASS__, 'block_args' ) );
	}

	/**
	 * Settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $s ) ? $s : array(),
			array(
				'header'      => 'banner',
				'stats'       => 1,
				'pinned_max'  => 3,
				'sort'        => 'date',
				'hide_empty'  => 1,
				'exclude'     => array(),
				'collections' => 1,
				'subterms'    => 1,
				'filters'     => 0,
				'filter_on'   => array( 'home', 'category', 'tag', 'author' ),
				'fields'      => array( 'search', 'category', 'tag', 'author', 'date', 'sort' ),
			)
		);
	}

	/**
	 * Pages that can show the filter bar.
	 *
	 * @return array
	 */
	public static function filter_pages() {
		return array(
			'home'     => __( 'Blog page', 'lekhana-blogger-pro' ),
			'category' => __( 'Category pages', 'lekhana-blogger-pro' ),
			'tag'      => __( 'Tag pages', 'lekhana-blogger-pro' ),
			'author'   => __( 'Author pages', 'lekhana-blogger-pro' ),
			'taxonomy' => __( 'Other topic pages', 'lekhana-blogger-pro' ),
			'date'     => __( 'Date pages', 'lekhana-blogger-pro' ),
			'search'   => __( 'Search results', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Header styles.
	 *
	 * @return array
	 */
	public static function headers() {
		return array(
			'none'     => __( 'No header (only the posts)', 'lekhana-blogger-pro' ),
			'simple'   => __( 'Simple title and description', 'lekhana-blogger-pro' ),
			'centered' => __( 'Centered with accent line', 'lekhana-blogger-pro' ),
			'banner'   => __( 'Coloured banner', 'lekhana-blogger-pro' ),
			'cover'    => __( 'Cover image with title on top', 'lekhana-blogger-pro' ),
			'split'    => __( 'Image beside the title', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Sort choices.
	 *
	 * @return array
	 */
	public static function sorts() {
		return array(
			'date'       => __( 'Newest first', 'lekhana-blogger-pro' ),
			'date_asc'   => __( 'Oldest first', 'lekhana-blogger-pro' ),
			'modified'   => __( 'Recently updated', 'lekhana-blogger-pro' ),
			'title'      => __( 'Title A–Z', 'lekhana-blogger-pro' ),
			'comments'   => __( 'Most commented', 'lekhana-blogger-pro' ),
			'views'      => __( 'Most viewed', 'lekhana-blogger-pro' ),
			'random'     => __( 'Random (changes daily)', 'lekhana-blogger-pro' ),
			'menu_order' => __( 'Custom order (page order)', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Taxonomies with archive pages we manage.
	 *
	 * @return string[]
	 */
	public static function taxonomies() {
		$out = array();
		foreach ( Lekhana_Settings::post_types() as $type ) {
			foreach ( get_object_taxonomies( $type, 'objects' ) as $tax ) {
				if ( $tax->public && $tax->show_ui && 'post_format' !== $tax->name ) {
					$out[] = $tax->name;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Register term meta (plain meta, so translation plugins can copy it).
	 */
	public static function register_meta() {
		foreach ( array( '_lkbp_design', '_lkbp_header', '_lkbp_color', '_lkbp_sort', '_lkbp_pagination', '_lkbp_stats' ) as $key ) {
			register_meta(
				'term',
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
		}
		foreach ( array( '_lkbp_cover', '_lkbp_per_page' ) as $key ) {
			register_meta(
				'term',
				$key,
				array(
					'type'   => 'integer',
					'single' => true,
				)
			);
		}
	}

	/* ---------------------------------------------------------------------
	 * Values for the current page.
	 * ------------------------------------------------------------------- */

	/**
	 * Settings of a term or author page (own values, '' = default).
	 *
	 * @param WP_Term|WP_User $obj Term or user.
	 * @return array layout, design, header, cover, color, pinned, sort, pagination, per_page, stats
	 */
	public static function own( $obj ) {
		$keys = array( 'design', 'header', 'cover', 'color', 'pinned', 'sort', 'pagination', 'per_page', 'stats' );
		$out  = array();
		if ( $obj instanceof WP_Term ) {
			$out['layout'] = (string) get_term_meta( $obj->term_id, Lekhana_Layouts::TERM_META, true );
			foreach ( $keys as $k ) {
				$out[ $k ] = get_term_meta( $obj->term_id, '_lkbp_' . $k, true );
			}
		} elseif ( $obj instanceof WP_User ) {
			$out['layout'] = (string) get_user_meta( $obj->ID, Lekhana_Layouts::USER_META, true );
			foreach ( $keys as $k ) {
				$out[ $k ] = get_user_meta( $obj->ID, '_lkbp_a_' . $k, true );
			}
		} else {
			foreach ( array_merge( array( 'layout' ), $keys ) as $k ) {
				$out[ $k ] = '';
			}
		}
		$out['pinned']   = array_values( array_filter( array_map( 'absint', is_array( $out['pinned'] ) ? $out['pinned'] : array() ) ) );
		$out['cover']    = absint( $out['cover'] );
		$out['per_page'] = absint( $out['per_page'] );
		$out['color']    = (string) sanitize_hex_color( (string) $out['color'] );
		foreach ( array( 'design', 'header', 'sort', 'pagination', 'stats' ) as $k ) {
			$out[ $k ] = (string) $out[ $k ];
		}
		return $out;
	}

	/**
	 * Context object of this request (term or user) on a managed archive.
	 *
	 * @return WP_Term|WP_User|null
	 */
	public static function current_object() {
		$obj = get_queried_object();
		if ( $obj instanceof WP_Term && in_array( $obj->taxonomy, self::taxonomies(), true ) ) {
			return $obj;
		}
		if ( $obj instanceof WP_User ) {
			return $obj;
		}
		return null;
	}

	/**
	 * Main query: sorting, posts per page and pinned posts.
	 *
	 * @param WP_Query $q Query.
	 */
	public static function query( $q ) {
		if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_category() || $q->is_tag() || $q->is_tax() || $q->is_author() || $q->is_home() ) ) {
			return;
		}
		$obj = $q->get_queried_object();
		$own = self::own( $obj instanceof WP_Term || $obj instanceof WP_User ? $obj : null );
		if ( $own['per_page'] > 0 ) {
			$q->set( 'posts_per_page', $own['per_page'] );
		}
		// The visitor's own choice from the filter bar wins (LKBP_Filters sets it the same way).
		if ( ! $q->get( 'lkbp_sort' ) && ! $q->get( 'orderby' ) ) {
			$sort = '' !== $own['sort'] ? $own['sort'] : (string) self::settings()['sort'];
			if ( 'date' !== $sort ) {
				$q->set( 'lkbp_sort', $sort );
				// Also in the public query, so "load more" pages (built from it) keep the order.
				$q->query['lkbp_sort'] = $sort;
			}
		}
		if ( $own['pinned'] && ( $obj instanceof WP_Term || $obj instanceof WP_User ) ) {
			$not_in = array_values( array_unique( array_merge( (array) $q->get( 'post__not_in' ), array_slice( $own['pinned'], 0, self::pinned_max() ) ) ) );
			$q->set( 'post__not_in', $not_in ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- A few pinned posts.
			$q->query['post__not_in'] = $not_in; // Kept by "load more" pages.

		}
	}

	/**
	 * Most pinned posts per page.
	 *
	 * @return int
	 */
	public static function pinned_max() {
		return max( 1, min( 12, (int) self::settings()['pinned_max'] ) );
	}

	/**
	 * Apply a sort key to a query.
	 *
	 * @param WP_Query $q    Query.
	 * @param string   $sort Sort key.
	 */
	public static function apply_sort( $q, $sort ) {
		switch ( $sort ) {
			case 'date_asc':
				$q->set( 'orderby', 'date' );
				$q->set( 'order', 'ASC' );
				break;
			case 'modified':
				$q->set( 'orderby', 'modified' );
				$q->set( 'order', 'DESC' );
				break;
			case 'title':
				$q->set( 'orderby', 'title' );
				$q->set( 'order', 'ASC' );
				break;
			case 'comments':
				$q->set( 'orderby', array( 'comment_count' => 'DESC', 'date' => 'DESC' ) );
				break;
			case 'views':
				if ( class_exists( 'LKBP_Views' ) ) {
					LKBP_Views::apply_order( $q, 'DESC' );
				}
				break;
			case 'random':
				$q->set( 'lkbp_random', 1 );
				break;
			case 'menu_order':
				$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
				break;
		}
	}

	/**
	 * Daily-seeded random order (stable across pages of the same day).
	 *
	 * @param string   $orderby ORDER BY.
	 * @param WP_Query $q       Query.
	 * @return string
	 */
	public static function random_order( $orderby, $q ) {
		if ( $q->get( 'lkbp_random' ) ) {
			return 'RAND(' . (int) gmdate( 'Ymd' ) . ')';
		}
		return $orderby;
	}

	/**
	 * Design for a category, tag or author page.
	 *
	 * @param array  $design  Design.
	 * @param string $scope   archive or single.
	 * @param string $layout  Layout.
	 * @param array  $context Context.
	 * @return array
	 */
	public static function design( $design, $scope, $layout, $context ) {
		if ( 'archive' !== $scope || empty( $context['object'] ) || ! ( $context['object'] instanceof WP_Term || $context['object'] instanceof WP_User ) ) {
			return $design;
		}
		$own = self::own( $context['object'] );
		if ( '' !== $own['design'] && class_exists( 'LKBP_Elements' ) ) {
			$saved = LKBP_Elements::design( $own['design'] );
			if ( $saved ) {
				$design = array_merge( (array) $design, $saved );
			}
		}
		if ( '' !== $own['pagination'] ) {
			$design['pagination'] = $own['pagination'];
		}
		if ( $own['per_page'] > 0 ) {
			$design['per_page'] = $own['per_page'];
		}
		if ( '' !== $own['color'] ) {
			$design['accent_color'] = $own['color'];
		}
		return $design;
	}

	/* ---------------------------------------------------------------------
	 * Front end: header, featured posts, collections.
	 * ------------------------------------------------------------------- */

	/**
	 * Statistics of a term or author (cached for an hour).
	 *
	 * @param WP_Term|WP_User $obj Term or user.
	 * @return array posts, updated (timestamp), views
	 */
	public static function stats( $obj ) {
		$key = $obj instanceof WP_Term ? 'lkbp_ts_t' . $obj->term_id : 'lkbp_ts_u' . $obj->ID;
		$out = get_transient( $key );
		if ( is_array( $out ) ) {
			return $out;
		}
		$args = array(
			'post_type'      => Lekhana_Settings::post_types(),
			'post_status'    => 'publish',
			'posts_per_page' => 2000,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'modified',
		);
		if ( $obj instanceof WP_Term ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Cached statistics.
				array(
					'taxonomy' => $obj->taxonomy,
					'terms'    => $obj->term_id,
				),
			);
		} else {
			$args['author'] = $obj->ID;
		}
		$ids = get_posts( $args );
		$out = array(
			'posts'   => count( $ids ),
			'updated' => $ids ? (int) get_post_modified_time( 'U', true, $ids[0] ) : 0,
			'views'   => class_exists( 'LKBP_Views' ) ? LKBP_Views::sum( $ids ) : 0,
		);
		set_transient( $key, $out, HOUR_IN_SECONDS );
		return $out;
	}

	/**
	 * Forget cached statistics when a post changes.
	 *
	 * @param int $post_id Post.
	 */
	public static function flush_stats( $post_id ) {
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		$post = get_post( $post_id );
		if ( ! $post ) {
			return;
		}
		delete_transient( 'lkbp_ts_u' . $post->post_author );
		foreach ( self::taxonomies() as $tax ) {
			$terms = wp_get_object_terms( $post_id, $tax, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					delete_transient( 'lkbp_ts_t' . $t );
				}
			}
		}
	}

	/**
	 * Show the statistics on this page?
	 *
	 * @param array $own Own settings.
	 * @return bool
	 */
	private static function show_stats( $own ) {
		if ( 'show' === $own['stats'] ) {
			return true;
		}
		if ( 'hide' === $own['stats'] ) {
			return false;
		}
		return ! empty( self::settings()['stats'] );
	}

	/**
	 * Statistics line.
	 *
	 * @param WP_Term|WP_User $obj Term or user.
	 * @return string
	 */
	public static function stats_html( $obj ) {
		$s     = self::stats( $obj );
		$items = array();
		/* translators: %s: number of articles */
		$items[] = sprintf( _n( '%s article', '%s articles', $s['posts'], 'lekhana-blogger-pro' ), '<strong>' . esc_html( number_format_i18n( $s['posts'] ) ) . '</strong>' );
		if ( $s['updated'] ) {
			/* translators: %s: date */
			$items[] = sprintf( esc_html__( 'Updated %s', 'lekhana-blogger-pro' ), '<strong>' . esc_html( wp_date( get_option( 'date_format' ), $s['updated'] ) ) . '</strong>' );
		}
		if ( $s['views'] > 0 ) {
			/* translators: %s: number of views */
			$items[] = sprintf( _n( '%s view', '%s views', $s['views'], 'lekhana-blogger-pro' ), '<strong>' . esc_html( number_format_i18n( $s['views'] ) ) . '</strong>' );
		}
		return '<ul class="lkbp-ah__stats"><li>' . implode( '</li><li>', $items ) . '</li></ul>';
	}

	/**
	 * Header style of this page.
	 *
	 * @param array $own Own settings.
	 * @return string
	 */
	public static function header_style( $own ) {
		$h = '' !== $own['header'] ? $own['header'] : (string) self::settings()['header'];
		return isset( self::headers()[ $h ] ) ? $h : 'banner';
	}

	/**
	 * Header of a category, tag or author page (and a plain one for other list pages).
	 *
	 * @param array $ctx Lekhana_Layouts::context() (default: this request).
	 * @return string
	 */
	public static function header_html( $ctx = null ) {
		$ctx = null === $ctx ? Lekhana_Layouts::context() : $ctx;
		$obj = isset( $ctx['object'] ) ? $ctx['object'] : null;
		if ( $obj instanceof WP_User ) {
			return self::author_header( $obj );
		}
		if ( ! $obj instanceof WP_Term ) {
			return self::plain_header( $ctx );
		}
		$own   = self::own( $obj );
		$style = self::header_style( $own );
		if ( 'none' === $style ) {
			return '<h1 class="lekhana-sr">' . esc_html( single_term_title( '', false ) ? single_term_title( '', false ) : $obj->name ) . '</h1>';
		}
		$color = '' !== $own['color'] ? $own['color'] : ( class_exists( 'Lekhana_Cards' ) ? Lekhana_Cards::term_color( $obj ) : '' );
		$cover = $own['cover'] ? wp_get_attachment_image( $own['cover'], 'full', false, array( 'class' => 'lkbp-ah__img', 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async' ) ) : '';
		if ( '' === $cover && in_array( $style, array( 'cover', 'split' ), true ) ) {
			$style = 'banner';
		}
		$tax   = get_taxonomy( $obj->taxonomy );
		$kind  = $tax ? $tax->labels->singular_name : '';
		$desc  = term_description( $obj );
		$html  = '<header class="lkbp-ah lkbp-ah--' . esc_attr( $style ) . '" style="--lkbp-term:' . esc_attr( '' !== $color ? $color : 'var(--lekhana-accent,#4f46e5)' ) . '">';
		$html .= in_array( $style, array( 'cover', 'split' ), true ) ? '<div class="lkbp-ah__media">' . $cover . '</div>' : '';
		$html .= '<div class="lkbp-ah__inner">';
		if ( $obj->parent && is_taxonomy_hierarchical( $obj->taxonomy ) ) {
			$parent = get_term( $obj->parent, $obj->taxonomy );
			if ( $parent && ! is_wp_error( $parent ) ) {
				$html .= '<a class="lkbp-ah__parent" href="' . esc_url( get_term_link( $parent ) ) . '">' . esc_html( $parent->name ) . '</a>';
			}
		} else {
			$html .= '<span class="lkbp-ah__kind">' . esc_html( $kind ) . '</span>';
		}
		$html .= '<h1 class="lkbp-ah__title">' . esc_html( $obj->name ) . '</h1>';
		if ( '' !== trim( wp_strip_all_tags( (string) $desc ) ) ) {
			$html .= '<div class="lkbp-ah__desc">' . wp_kses_post( $desc ) . '</div>';
		}
		if ( self::show_stats( $own ) ) {
			$html .= self::stats_html( $obj );
		}
		if ( ! empty( self::settings()['subterms'] ) && is_taxonomy_hierarchical( $obj->taxonomy ) ) {
			$kids = get_terms(
				array(
					'taxonomy'   => $obj->taxonomy,
					'parent'     => $obj->term_id,
					'hide_empty' => true,
					'number'     => 12,
				)
			);
			if ( $kids && ! is_wp_error( $kids ) ) {
				$html .= '<nav class="lkbp-chips" aria-label="' . esc_attr__( 'Subcategories', 'lekhana-blogger-pro' ) . '">';
				foreach ( $kids as $k ) {
					$html .= '<a class="lkbp-chip" href="' . esc_url( get_term_link( $k ) ) . '">' . esc_html( $k->name ) . '</a>';
				}
				$html .= '</nav>';
			}
		}
		$html .= '</div></header>';
		return $html;
	}

	/**
	 * Header for the blog page, dates and search.
	 *
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function plain_header( $ctx ) {
		$title = '';
		$sub   = '';
		switch ( isset( $ctx['type'] ) ? $ctx['type'] : '' ) {
			case 'home':
				$page  = (int) get_option( 'page_for_posts' );
				$title = $page ? get_the_title( $page ) : get_bloginfo( 'name' );
				$sub   = $page ? '' : get_bloginfo( 'description' );
				break;
			case 'search':
				/* translators: %s: search words */
				$title = sprintf( __( 'Search results for “%s”', 'lekhana-blogger-pro' ), get_search_query() );
				break;
			default:
				$title = wp_strip_all_tags( get_the_archive_title() );
				$sub   = wp_strip_all_tags( get_the_archive_description() );
		}
		if ( '' === $title ) {
			return '';
		}
		return '<header class="lkbp-ah lkbp-ah--simple"><div class="lkbp-ah__inner"><h1 class="lkbp-ah__title">' . esc_html( $title ) . '</h1>' . ( '' !== $sub ? '<p class="lkbp-ah__desc">' . esc_html( $sub ) . '</p>' : '' ) . '</div></header>';
	}

	/**
	 * Author page header: photo, name, job, bio, social links, statistics, collections.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	public static function author_header( $user ) {
		$own   = self::own( $user );
		$style = self::header_style( $own );
		$a     = class_exists( 'LKBP_Elements' ) ? LKBP_Elements::author( $user->ID, 160 ) : array(
			'name'   => $user->display_name,
			'photo'  => get_avatar_url( $user->ID, array( 'size' => 320 ) ),
			'job'    => '',
			'bio'    => $user->description,
			'social' => array(),
		);
		if ( 'none' === $style ) {
			return '<h1 class="lekhana-sr">' . esc_html( $a['name'] ) . '</h1>';
		}
		$color = '' !== $own['color'] ? $own['color'] : 'var(--lekhana-accent,#4f46e5)';
		$cover = $own['cover'] ? wp_get_attachment_image( $own['cover'], 'full', false, array( 'class' => 'lkbp-ah__img', 'alt' => '', 'decoding' => 'async' ) ) : '';
		$html  = '<header class="lkbp-ah lkbp-ah--author lkbp-ah--' . esc_attr( 'cover' === $style && '' !== $cover ? 'author-cover' : 'author-' . ( 'banner' === $style ? 'banner' : 'plain' ) ) . '" style="--lkbp-term:' . esc_attr( $color ) . '">';
		if ( 'cover' === $style && '' !== $cover ) {
			$html .= '<div class="lkbp-ah__media">' . $cover . '</div>';
		}
		$html .= '<div class="lkbp-ah__inner"><img class="lkbp-ah__photo" src="' . esc_url( $a['photo'] ) . '" alt="" width="112" height="112" />';
		$html .= '<div class="lkbp-ah__who"><span class="lkbp-ah__kind">' . esc_html__( 'Author', 'lekhana-blogger-pro' ) . '</span><h1 class="lkbp-ah__title">' . esc_html( $a['name'] ) . '</h1>';
		if ( '' !== $a['job'] ) {
			$html .= '<p class="lkbp-ah__job">' . esc_html( $a['job'] ) . '</p>';
		}
		if ( '' !== trim( $a['bio'] ) ) {
			$html .= '<div class="lkbp-ah__desc">' . wp_kses_post( wpautop( $a['bio'] ) ) . '</div>';
		}
		$html .= self::social_html( $a['social'] );
		if ( self::show_stats( $own ) ) {
			$html .= self::stats_html( $user );
		}
		$html .= '</div></div>';
		if ( ! empty( self::settings()['collections'] ) ) {
			$html .= self::collections_html( $user );
		}
		$html .= '</header>';
		return $html;
	}

	/**
	 * Social links.
	 *
	 * @param array $social network => url.
	 * @return string
	 */
	public static function social_html( $social ) {
		$out = '';
		foreach ( (array) $social as $net => $url ) {
			$url = esc_url( (string) $url );
			if ( '' === $url ) {
				continue;
			}
			$label = ucfirst( is_string( $net ) ? $net : wp_parse_url( $url, PHP_URL_HOST ) );
			$icon  = class_exists( 'LKBP_Elements' ) ? LKBP_Elements::brand_icon( is_string( $net ) ? $net : '' ) : '';
			$out  .= '<a class="lkbp-social__link" href="' . $url . '" rel="me noopener" target="_blank">' . $icon . '<span>' . esc_html( $label ) . '</span></a>';
		}
		return '' === $out ? '' : '<div class="lkbp-social">' . $out . '</div>';
	}

	/**
	 * Author article collections: the categories and series the author writes in, as filter links.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	public static function collections_html( $user ) {
		$key  = 'lkbp_coll_' . $user->ID;
		$data = get_transient( $key );
		if ( ! is_array( $data ) ) {
			$ids  = get_posts(
				array(
					'post_type'      => Lekhana_Settings::post_types(),
					'author'         => $user->ID,
					'posts_per_page' => 500,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			$data = array();
			foreach ( array( 'lekhana_group', 'category' ) as $tax ) {
				if ( ! taxonomy_exists( $tax ) || ! $ids ) {
					continue;
				}
				$terms = wp_get_object_terms( $ids, $tax, array( 'fields' => 'all_with_object_id' ) );
				if ( is_wp_error( $terms ) ) {
					continue;
				}
				foreach ( $terms as $t ) {
					$k = $tax . ':' . $t->term_id;
					if ( ! isset( $data[ $k ] ) ) {
						$data[ $k ] = array( $tax, $t->term_id, $t->name, 0 );
					}
					$data[ $k ][3]++;
				}
			}
			uasort(
				$data,
				static function ( $a, $b ) {
					return $b[3] <=> $a[3];
				}
			);
			$data = array_slice( $data, 0, 12, true );
			set_transient( $key, $data, HOUR_IN_SECONDS );
		}
		if ( count( $data ) < 2 ) {
			return '';
		}
		$base    = get_author_posts_url( $user->ID );
		$current = isset( $_GET['mf_cat'] ) ? absint( $_GET['mf_cat'] ) : ( isset( $_GET['mf_group'] ) ? absint( $_GET['mf_group'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$out     = '<nav class="lkbp-chips lkbp-ah__collections" aria-label="' . esc_attr__( 'Article collections', 'lekhana-blogger-pro' ) . '"><a class="lkbp-chip' . ( $current ? '' : ' is-active' ) . '" href="' . esc_url( $base ) . '"' . ( $current ? '' : ' aria-current="page"' ) . '>' . esc_html__( 'All articles', 'lekhana-blogger-pro' ) . '</a>';
		foreach ( $data as $d ) {
			$param  = 'lekhana_group' === $d[0] ? 'mf_group' : 'mf_cat';
			$active = (int) $d[1] === $current;
			$out   .= '<a class="lkbp-chip' . ( $active ? ' is-active' : '' ) . ( 'lekhana_group' === $d[0] ? ' lkbp-chip--series' : '' ) . '" href="' . esc_url( add_query_arg( $param, $d[1], $base ) ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $d[2] ) . ' <span class="lkbp-chip__n">' . esc_html( number_format_i18n( $d[3] ) ) . '</span></a>';
		}
		return $out . '</nav>';
	}

	/**
	 * Pinned (featured) posts block for the first page of a category, tag or author page.
	 *
	 * @param array $ctx    Context.
	 * @param array $design Design of the list.
	 * @return string
	 */
	public static function pinned_html( $ctx = null, $design = array() ) {
		$ctx = null === $ctx ? Lekhana_Layouts::context() : $ctx;
		$obj = isset( $ctx['object'] ) ? $ctx['object'] : null;
		if ( ! ( $obj instanceof WP_Term || $obj instanceof WP_User ) || is_paged() || ! class_exists( 'Lekhana_Cards' ) ) {
			return '';
		}
		$own = self::own( $obj );
		$ids = array_slice( $own['pinned'], 0, self::pinned_max() );
		if ( ! $ids ) {
			return '';
		}
		$posts = get_posts(
			array(
				'post_type'      => Lekhana_Settings::post_types(),
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $ids ),
				'no_found_rows'  => true,
			)
		);
		if ( ! $posts ) {
			return '';
		}
		$d                   = wp_parse_args( (array) $design, Lekhana_Design::defaults() );
		$d['image_position'] = 'background';
		$d['elements']       = array( 'image', 'categories', 'title', 'meta' );
		$d['_heading']       = 'h3';
		$out                 = '';
		foreach ( $posts as $i => $p ) {
			$out .= Lekhana_Cards::card( $p, $d, $i );
		}
		$count = count( $posts );
		return '<section class="lkbp-pinned lkbp-pinned--' . (int) min( 3, $count ) . ' lekhana-img-background lekhana-hover-' . esc_attr( sanitize_html_class( $d['hover'] ) ) . '" aria-label="' . esc_attr__( 'Featured articles', 'lekhana-blogger-pro' ) . '"><h2 class="lkbp-pinned__label">' . esc_html__( 'Featured', 'lekhana-blogger-pro' ) . '</h2><div class="lkbp-pinned__grid">' . $out . '</div></section>';
	}

	/* ---------------------------------------------------------------------
	 * Hide empty and excluded categories in lists.
	 * ------------------------------------------------------------------- */

	/**
	 * Category widget arguments.
	 *
	 * @param array $args Args.
	 * @return array
	 */
	public static function list_args( $args ) {
		$s = self::settings();
		if ( ! empty( $s['hide_empty'] ) ) {
			$args['hide_empty'] = 1;
		}
		if ( ! empty( $s['exclude'] ) ) {
			$args['exclude'] = array_merge( wp_parse_id_list( isset( $args['exclude'] ) ? $args['exclude'] : array() ), array_map( 'absint', (array) $s['exclude'] ) );
		}
		return $args;
	}

	/**
	 * Categories block: hide empty ones.
	 *
	 * @param array $block Parsed block.
	 * @return array
	 */
	public static function block_args( $block ) {
		if ( isset( $block['blockName'] ) && 'core/categories' === $block['blockName'] && ! empty( self::settings()['hide_empty'] ) ) {
			$block['attrs']['showEmpty'] = false;
		}
		return $block;
	}

	/* ---------------------------------------------------------------------
	 * Admin: term fields, author fields.
	 * ------------------------------------------------------------------- */

	/**
	 * Hook the fields onto every managed taxonomy.
	 */
	public static function term_hooks() {
		foreach ( self::taxonomies() as $tax ) {
			add_action( $tax . '_edit_form_fields', array( __CLASS__, 'term_fields' ), 20 );
			add_action( 'edited_' . $tax, array( __CLASS__, 'save_term' ) );
			add_action( 'created_' . $tax, array( __CLASS__, 'save_term' ) );
		}
	}

	/**
	 * Select of saved designs.
	 *
	 * @param string $name  Field name.
	 * @param string $value Current.
	 * @param string $id    Field id.
	 */
	private static function design_select( $name, $value, $id ) {
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '"><option value="">' . esc_html__( 'Default design', 'lekhana-blogger-pro' ) . '</option>';
		if ( class_exists( 'LKBP_Elements' ) ) {
			foreach ( LKBP_Elements::designs( 'archive' ) as $did => $d ) {
				echo '<option value="' . esc_attr( $did ) . '"' . selected( $value, $did, false ) . '>' . esc_html( $d['name'] ) . '</option>';
			}
		}
		echo '</select>';
	}

	/**
	 * The shared fields (term and author forms).
	 *
	 * @param array  $own    Values.
	 * @param string $layout Current layout.
	 * @param string $prefix Field name prefix.
	 * @param bool   $table  Print as form-table rows.
	 * @param string $search Data attribute for the pinned-post search (term id or author id).
	 */
	private static function fields( $own, $layout, $prefix, $table, $search ) {
		$s      = self::settings();
		$rows   = array();
		$layout_opts = '<option value="">' . esc_html__( 'Same as the blog', 'lekhana-blogger-pro' ) . '</option>';
		foreach ( Lekhana_Layouts::archive() as $k => $l ) {
			$layout_opts .= '<option value="' . esc_attr( $k ) . '"' . selected( $layout, $k, false ) . '>' . esc_html( $l['label'] ) . '</option>';
		}
		ob_start();
		echo '<select name="' . esc_attr( $prefix ) . '[layout]" id="lkbp-ar-layout">' . $layout_opts . '</select>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		$rows['lkbp-ar-layout'] = array( __( 'Layout', 'lekhana-blogger-pro' ), ob_get_clean() );
		ob_start();
		self::design_select( $prefix . '[design]', $own['design'], 'lkbp-ar-design' );
		echo '<p class="description">' . esc_html__( 'Saved designs are made on the Layouts screen.', 'lekhana-blogger-pro' ) . '</p>';
		$rows['lkbp-ar-design'] = array( __( 'Design', 'lekhana-blogger-pro' ), ob_get_clean() );
		ob_start();
		echo '<select name="' . esc_attr( $prefix ) . '[header]" id="lkbp-ar-header"><option value="">' . esc_html(
			/* translators: %s: header style name */
			sprintf( __( 'Default (%s)', 'lekhana-blogger-pro' ), self::headers()[ self::header_style( array( 'header' => '' ) ) ] )
		) . '</option>';
		foreach ( self::headers() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $own['header'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		$rows['lkbp-ar-header'] = array( __( 'Header style', 'lekhana-blogger-pro' ), ob_get_clean() );
		ob_start();
		$img = $own['cover'] ? wp_get_attachment_image_url( $own['cover'], 'medium' ) : '';
		echo '<div class="lkbp-media" data-lkbp-media><input type="hidden" name="' . esc_attr( $prefix ) . '[cover]" value="' . esc_attr( (string) $own['cover'] ) . '" /><img src="' . esc_url( (string) $img ) . '" alt="" class="lkbp-media__img"' . ( $img ? '' : ' hidden' ) . ' /> <button type="button" class="button lkbp-media__pick" id="lkbp-ar-cover" data-title="' . esc_attr__( 'Choose a cover image', 'lekhana-blogger-pro' ) . '">' . esc_html__( 'Choose image', 'lekhana-blogger-pro' ) . '</button> <button type="button" class="button-link lkbp-media__clear"' . ( $img ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'lekhana-blogger-pro' ) . '</button></div>';
		echo '<p class="description">' . esc_html__( 'Used by the “Cover image” and “Image beside the title” header styles.', 'lekhana-blogger-pro' ) . '</p>';
		$rows['lkbp-ar-cover'] = array( __( 'Cover image', 'lekhana-blogger-pro' ), ob_get_clean() );
		ob_start();
		echo '<span class="lkbp-color"><input type="color" id="lkbp-ar-color" value="' . esc_attr( '' !== $own['color'] ? $own['color'] : '#4f46e5' ) . '" data-target="lkbp-ar-color-v" /> <input type="text" class="small-text code" id="lkbp-ar-color-v" name="' . esc_attr( $prefix ) . '[color]" value="' . esc_attr( $own['color'] ) . '" placeholder="#4f46e5" pattern="#[0-9a-fA-F]{6}" aria-label="' . esc_attr__( 'Colour code', 'lekhana-blogger-pro' ) . '" /> <button type="button" class="button-link" data-lkbp-clear="lkbp-ar-color-v">' . esc_html__( 'Clear', 'lekhana-blogger-pro' ) . '</button></span>';
		echo '<p class="description">' . esc_html__( 'Colours the header, the category labels on cards (when the card design uses coloured labels) and links on this page.', 'lekhana-blogger-pro' ) . '</p>';
		$rows['lkbp-ar-color'] = array( __( 'Colour', 'lekhana-blogger-pro' ), ob_get_clean() );
		ob_start();
		echo '<div class="lkbp-pin" data-lkbp-pin data-search="' . esc_attr( $search ) . '" data-max="' . (int) self::pinned_max() . '"><ul class="lkbp-pin__list">';
		foreach ( $own['pinned'] as $pid ) {
			if ( get_post( $pid ) ) {
				echo '<li><input type="hidden" name="' . esc_attr( $prefix ) . '[pinned][]" value="' . (int) $pid . '" /><span>' . esc_html( get_the_title( $pid ) ) . '</span> <button type="button" class="button-link lkbp-pin__rm" aria-label="' . esc_attr__( 'Remove', 'lekhana-blogger-pro' ) . '">×</button></li>';
			}
		}
		echo '</ul><input type="search" class="regular-text lkbp-pin__search" id="lkbp-ar-pinned" placeholder="' . esc_attr__( 'Search articles to pin…', 'lekhana-blogger-pro' ) . '" autocomplete="off" data-name="' . esc_attr( $prefix ) . '[pinned][]" /><ul class="lkbp-pin__results" role="listbox"></ul></div>';
		/* translators: %d: number of posts */
		echo '<p class="description">' . esc_html( sprintf( __( 'Shown big at the top of the first page (up to %d). Change the number in Lekhana Blog › Category pages.', 'lekhana-blogger-pro' ), self::pinned_max() ) ) . '</p>';
		$rows['lkbp-ar-pinned'] = array( __( 'Featured articles', 'lekhana-blogger-pro' ), ob_get_clean() );
		ob_start();
		echo '<select name="' . esc_attr( $prefix ) . '[sort]" id="lkbp-ar-sort"><option value="">' . esc_html(
			/* translators: %s: sort name */
			sprintf( __( 'Default (%s)', 'lekhana-blogger-pro' ), self::sorts()[ isset( self::sorts()[ $s['sort'] ] ) ? $s['sort'] : 'date' ] )
		) . '</option>';
		foreach ( self::sorts() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $own['sort'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		$rows['lkbp-ar-sort'] = array( __( 'Order of articles', 'lekhana-blogger-pro' ), ob_get_clean() );
		ob_start();
		$pag = array(
			'numbers'   => __( 'Page numbers', 'lekhana-blogger-pro' ),
			'prev_next' => __( 'Older / newer links', 'lekhana-blogger-pro' ),
			'load_more' => __( 'Load more button', 'lekhana-blogger-pro' ),
			'infinite'  => __( 'Infinite scroll', 'lekhana-blogger-pro' ),
			'none'      => __( 'None', 'lekhana-blogger-pro' ),
		);
		echo '<select name="' . esc_attr( $prefix ) . '[pagination]" id="lkbp-ar-pagination"><option value="">' . esc_html__( 'Same as the design', 'lekhana-blogger-pro' ) . '</option>';
		foreach ( $pag as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $own['pagination'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> <label>' . esc_html__( 'Articles per page', 'lekhana-blogger-pro' ) . ' <input type="number" min="0" max="100" class="small-text" name="' . esc_attr( $prefix ) . '[per_page]" value="' . esc_attr( $own['per_page'] ? (string) $own['per_page'] : '' ) . '" placeholder="' . esc_attr( (string) get_option( 'posts_per_page' ) ) . '" /></label>';
		$rows['lkbp-ar-pagination'] = array( __( 'Pagination', 'lekhana-blogger-pro' ), ob_get_clean() );
		ob_start();
		echo '<select name="' . esc_attr( $prefix ) . '[stats]" id="lkbp-ar-stats"><option value="">' . esc_html__( 'Default', 'lekhana-blogger-pro' ) . '</option><option value="show"' . selected( $own['stats'], 'show', false ) . '>' . esc_html__( 'Show', 'lekhana-blogger-pro' ) . '</option><option value="hide"' . selected( $own['stats'], 'hide', false ) . '>' . esc_html__( 'Hide', 'lekhana-blogger-pro' ) . '</option></select>';
		echo '<p class="description">' . esc_html__( 'Number of articles, last update and total views, shown in the header.', 'lekhana-blogger-pro' ) . '</p>';
		$rows['lkbp-ar-stats'] = array( __( 'Statistics', 'lekhana-blogger-pro' ), ob_get_clean() );

		foreach ( $rows as $id => $r ) {
			if ( $table ) {
				echo '<tr class="form-field lkbp-ar-row"><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $r[0] ) . '</label></th><td>' . $r[1] . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
			}
		}
	}

	/**
	 * Fields on the term edit screen.
	 *
	 * @param WP_Term $term Term.
	 */
	public static function term_fields( $term ) {
		$own = self::own( $term );
		echo '<tr class="lkbp-ar-head"><th colspan="2"><h2 id="lkbp-archive">' . esc_html__( 'Page design (Lekhana Blogger Pro)', 'lekhana-blogger-pro' ) . '</h2>';
		wp_nonce_field( 'lkbp_archive_term', 'lkbp_archive_nonce' );
		echo '</th></tr>';
		self::fields( $own, $own['layout'], 'lkbp_ar', true, 't' . $term->term_id );
	}

	/**
	 * Clean submitted fields.
	 *
	 * @param array $in Input.
	 * @return array
	 */
	private static function clean( $in ) {
		$pag  = array( 'numbers', 'prev_next', 'load_more', 'infinite', 'none' );
		$out  = array(
			'layout'     => isset( $in['layout'] ) && Lekhana_Layouts::exists( sanitize_key( $in['layout'] ), 'archive' ) ? sanitize_key( $in['layout'] ) : '',
			'design'     => isset( $in['design'] ) ? sanitize_key( $in['design'] ) : '',
			'header'     => isset( $in['header'] ) && isset( self::headers()[ $in['header'] ] ) ? (string) $in['header'] : '',
			'cover'      => isset( $in['cover'] ) ? absint( $in['cover'] ) : 0,
			'color'      => isset( $in['color'] ) ? (string) sanitize_hex_color( (string) $in['color'] ) : '',
			'pinned'     => isset( $in['pinned'] ) ? array_slice( array_values( array_unique( array_filter( array_map( 'absint', (array) $in['pinned'] ) ) ) ), 0, 12 ) : array(),
			'sort'       => isset( $in['sort'] ) && isset( self::sorts()[ $in['sort'] ] ) ? (string) $in['sort'] : '',
			'pagination' => isset( $in['pagination'] ) && in_array( $in['pagination'], $pag, true ) ? (string) $in['pagination'] : '',
			'per_page'   => isset( $in['per_page'] ) ? min( 100, absint( $in['per_page'] ) ) : 0,
			'stats'      => isset( $in['stats'] ) && in_array( $in['stats'], array( 'show', 'hide' ), true ) ? (string) $in['stats'] : '',
		);
		return $out;
	}

	/**
	 * Save values on a term or user.
	 *
	 * @param string $type term or user.
	 * @param int    $id   Id.
	 * @param array  $v    Clean values (only the keys given are saved).
	 */
	public static function store( $type, $id, $v ) {
		foreach ( $v as $k => $val ) {
			if ( 'layout' === $k ) {
				$meta = 'term' === $type ? Lekhana_Layouts::TERM_META : Lekhana_Layouts::USER_META;
			} else {
				$meta = ( 'term' === $type ? '_lkbp_' : '_lkbp_a_' ) . $k;
			}
			$empty = is_array( $val ) ? ! $val : ( '' === (string) $val || 0 === $val );
			if ( 'term' === $type ) {
				$empty ? delete_term_meta( $id, $meta ) : update_term_meta( $id, $meta, $val );
			} else {
				$empty ? delete_user_meta( $id, $meta ) : update_user_meta( $id, $meta, $val );
			}
		}
		delete_transient( 'term' === $type ? 'lkbp_ts_t' . $id : 'lkbp_ts_u' . $id );
	}

	/**
	 * Save the term fields.
	 *
	 * @param int $term_id Term.
	 */
	public static function save_term( $term_id ) {
		if ( ! isset( $_POST['lkbp_archive_nonce'], $_POST['lkbp_ar'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['lkbp_archive_nonce'] ) ), 'lkbp_archive_term' ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$in = map_deep( wp_unslash( (array) $_POST['lkbp_ar'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep and clean().
		self::store( 'term', $term_id, self::clean( $in ) );
	}

	/**
	 * Fields on the user profile screen (author page design).
	 *
	 * @param WP_User $user User.
	 */
	public static function user_fields( $user ) {
		if ( ! current_user_can( Lekhana_Admin::cap() ) || ! user_can( $user, 'edit_posts' ) ) {
			return;
		}
		$own = self::own( $user );
		echo '<h2 id="lkbp-archive">' . esc_html__( 'Author page design (Lekhana Blogger Pro)', 'lekhana-blogger-pro' ) . '</h2>';
		echo '<p>' . esc_html__( 'How this author’s page with all their articles looks. Photo, job title, bio and social links come from the author profile fields.', 'lekhana-blogger-pro' ) . ' <a href="' . esc_url( get_author_posts_url( $user->ID ) ) . '" target="_blank">' . esc_html__( 'View author page', 'lekhana-blogger-pro' ) . '</a></p>';
		wp_nonce_field( 'lkbp_archive_user', 'lkbp_archive_nonce' );
		echo '<table class="form-table lkbp-ar-table" role="presentation">';
		self::fields( $own, $own['layout'], 'lkbp_ar', true, 'u' . $user->ID );
		echo '</table>';
	}

	/**
	 * Save the author fields.
	 *
	 * @param int $user_id User.
	 */
	public static function save_user( $user_id ) {
		if ( ! isset( $_POST['lkbp_archive_nonce'], $_POST['lkbp_ar'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['lkbp_archive_nonce'] ) ), 'lkbp_archive_user' ) || ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( Lekhana_Admin::cap() ) ) {
			return;
		}
		$in = map_deep( wp_unslash( (array) $_POST['lkbp_ar'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep and clean().
		self::store( 'user', $user_id, self::clean( $in ) );
		delete_transient( 'lkbp_coll_' . $user_id );
	}

	/**
	 * Admin assets: term screens, profile screens and the Category pages screen.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function admin_assets( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$term   = $screen && 'term' === $screen->base && in_array( $screen->taxonomy, self::taxonomies(), true );
		$user   = in_array( $hook, array( 'profile.php', 'user-edit.php' ), true );
		$page   = Lekhana_Admin::is_screen( array( 'lekhana-archives' ) );
		if ( ! $term && ! $user && ! $page ) {
			return;
		}
		if ( $term || $user ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'lkbp-pro-admin', LKBP_URL . 'assets/css/pro-admin.css', array(), lkbp_asset_version( 'assets/css/pro-admin.css' ) );
		wp_enqueue_script( 'lkbp-archives-admin', LKBP_URL . 'assets/js/archives-admin.js', array(), lkbp_asset_version( 'assets/js/archives-admin.js' ), true );
		wp_localize_script(
			'lkbp-archives-admin',
			'lkbpArchives',
			array(
				'rest'  => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array(
					'remove' => __( 'Remove', 'lekhana-blogger-pro' ),
					'full'   => __( 'That is the most you can pin. Remove one first.', 'lekhana-blogger-pro' ),
					'none'   => __( 'No articles found.', 'lekhana-blogger-pro' ),
					'use'    => __( 'Use this image', 'lekhana-blogger-pro' ),
					'saved'  => __( 'Saved.', 'lekhana-blogger-pro' ),
					'error'  => __( 'Could not save. Please try again.', 'lekhana-blogger-pro' ),
				),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Admin: "Category pages" screen.
	 * ------------------------------------------------------------------- */

	/**
	 * Register the screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-archives', __( 'Category pages', 'lekhana-blogger-pro' ), __( 'Category pages', 'lekhana-blogger-pro' ), '', array( __CLASS__, 'screen' ), 36 );
	}

	/**
	 * Screen.
	 */
	public static function screen() {
		if ( ! current_user_can( Lekhana_Admin::cap() ) ) {
			return;
		}
		$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'category'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab choice.
		$taxes = self::taxonomies();
		$tabs  = array();
		foreach ( $taxes as $tax ) {
			$o            = get_taxonomy( $tax );
			$tabs[ $tax ] = $o ? $o->labels->name : $tax;
		}
		$tabs['authors']  = __( 'Authors', 'lekhana-blogger-pro' );
		$tabs['settings'] = __( 'Settings', 'lekhana-blogger-pro' );
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'category';
		}
		?>
		<div class="wrap lekhana-wrap lkbp-archives">
			<?php Lekhana_Admin::header( __( 'Category, tag and author pages', 'lekhana-blogger-pro' ), __( 'Give each category, tag or author its own layout, header, colour, featured articles and order.', 'lekhana-blogger-pro' ) ); ?>
			<nav class="lekhana-tabs">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'lekhana-archives', 'tab' => $k ), admin_url( 'admin.php' ) ) ); ?>" class="<?php echo $k === $tab ? 'is-active' : ''; ?>"<?php echo $k === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			if ( 'settings' === $tab ) {
				self::settings_tab();
			} elseif ( 'authors' === $tab ) {
				self::authors_tab();
			} else {
				self::terms_tab( $tab );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Inline select for the table.
	 *
	 * @param string $field   Field.
	 * @param string $value   Current.
	 * @param array  $choices value => label.
	 * @param string $label   Accessible label.
	 * @return string
	 */
	private static function inline_select( $field, $value, $choices, $label ) {
		$h = '<select data-field="' . esc_attr( $field ) . '" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $choices as $k => $l ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $value, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $h . '</select>';
	}

	/**
	 * Choices for the inline selects.
	 *
	 * @return array
	 */
	private static function choices() {
		$layouts = array( '' => __( 'Same as the blog', 'lekhana-blogger-pro' ) );
		foreach ( Lekhana_Layouts::archive() as $k => $l ) {
			$layouts[ $k ] = $l['label'];
		}
		$designs = array( '' => __( 'Default design', 'lekhana-blogger-pro' ) );
		if ( class_exists( 'LKBP_Elements' ) ) {
			foreach ( LKBP_Elements::designs( 'archive' ) as $k => $d ) {
				$designs[ $k ] = $d['name'];
			}
		}
		$headers = array_merge( array( '' => __( 'Default header', 'lekhana-blogger-pro' ) ), self::headers() );
		$sorts   = array_merge( array( '' => __( 'Default order', 'lekhana-blogger-pro' ) ), self::sorts() );
		return array( $layouts, $designs, $headers, $sorts );
	}

	/**
	 * Terms table.
	 *
	 * @param string $tax Taxonomy.
	 */
	private static function terms_tab( $tax ) {
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Paging.
		$s     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Search.
		$per   = 30;
		$args  = array(
			'taxonomy'   => $tax,
			'hide_empty' => false,
			'number'     => $per,
			'offset'     => ( $paged - 1 ) * $per,
			'search'     => $s,
			'orderby'    => 'count',
			'order'      => 'DESC',
		);
		$terms = get_terms( $args );
		$total = (int) wp_count_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'search'     => $s,
			)
		);
		list( $layouts, $designs, $headers, $sorts ) = self::choices();
		?>
		<form method="get" class="lekhana-toolbar">
			<input type="hidden" name="page" value="lekhana-archives" /><input type="hidden" name="tab" value="<?php echo esc_attr( $tax ); ?>" />
			<label class="screen-reader-text" for="lkbp-ar-s"><?php esc_html_e( 'Search', 'lekhana-blogger-pro' ); ?></label>
			<input type="search" id="lkbp-ar-s" name="s" value="<?php echo esc_attr( $s ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'lekhana-blogger-pro' ); ?>" />
			<button class="button"><?php esc_html_e( 'Search', 'lekhana-blogger-pro' ); ?></button>
		</form>
		<div class="lekhana-card lkbp-ar-tablewrap">
		<table class="lekhana-table lkbp-ar-table-list" data-kind="term">
			<thead><tr>
				<th><?php esc_html_e( 'Name', 'lekhana-blogger-pro' ); ?></th>
				<th class="num"><?php esc_html_e( 'Articles', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Last update', 'lekhana-blogger-pro' ); ?></th>
				<th class="num"><?php esc_html_e( 'Views', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Layout', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Design', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Header', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Order', 'lekhana-blogger-pro' ); ?></th>
				<th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'lekhana-blogger-pro' ); ?></span></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $terms || is_wp_error( $terms ) ) : ?>
				<tr><td colspan="9" class="lekhana-empty"><?php esc_html_e( 'Nothing here yet.', 'lekhana-blogger-pro' ); ?></td></tr>
			<?php else : ?>
				<?php
				foreach ( $terms as $t ) :
					$own   = self::own( $t );
					$st    = self::stats( $t );
					$color = '' !== $own['color'] ? $own['color'] : Lekhana_Cards::term_color( $t );
					?>
					<tr data-id="<?php echo (int) $t->term_id; ?>">
						<td><span class="lkbp-swatch" style="background:<?php echo esc_attr( $color ); ?>"></span> <strong><?php echo esc_html( $t->name ); ?></strong><?php echo $own['pinned'] ? ' <span class="lekhana-badge lekhana-badge--brand">' . esc_html( sprintf( /* translators: %d: number of pinned posts */ _n( '%d pinned', '%d pinned', count( $own['pinned'] ), 'lekhana-blogger-pro' ), count( $own['pinned'] ) ) ) . '</span>' : ''; ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $st['posts'] ) ); ?></td>
						<td><?php echo $st['updated'] ? esc_html( wp_date( get_option( 'date_format' ), $st['updated'] ) ) : '—'; ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $st['views'] ) ); ?></td>
						<td><?php echo self::inline_select( 'layout', $own['layout'], $layouts, __( 'Layout', 'lekhana-blogger-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
						<td><?php echo self::inline_select( 'design', $own['design'], $designs, __( 'Design', 'lekhana-blogger-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
						<td><?php echo self::inline_select( 'header', $own['header'], $headers, __( 'Header', 'lekhana-blogger-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
						<td><?php echo self::inline_select( 'sort', $own['sort'], $sorts, __( 'Order', 'lekhana-blogger-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
						<td class="lkbp-ar-actions"><a href="<?php echo esc_url( get_edit_term_link( $t, $tax ) . '#lkbp-archive' ); ?>"><?php esc_html_e( 'All settings', 'lekhana-blogger-pro' ); ?></a> · <a href="<?php echo esc_url( get_term_link( $t ) ); ?>" target="_blank"><?php esc_html_e( 'View', 'lekhana-blogger-pro' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
		</div>
		<?php
		self::pager( $total, $per, $paged );
	}

	/**
	 * Simple pager.
	 *
	 * @param int $total Total.
	 * @param int $per   Per page.
	 * @param int $paged Current.
	 */
	private static function pager( $total, $per, $paged ) {
		$pages = (int) ceil( $total / $per );
		if ( $pages < 2 ) {
			return;
		}
		echo '<p class="lkbp-pager">';
		for ( $i = 1; $i <= $pages; $i++ ) {
			echo $i === $paged ? '<strong>' . (int) $i . '</strong> ' : '<a href="' . esc_url( add_query_arg( 'paged', $i ) ) . '">' . (int) $i . '</a> ';
		}
		echo '</p>';
	}

	/**
	 * Authors table.
	 */
	private static function authors_tab() {
		$users = get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'number'     => 100,
				'orderby'    => 'post_count',
				'order'      => 'DESC',
			)
		);
		list( $layouts, $designs, $headers, $sorts ) = self::choices();
		?>
		<div class="lekhana-card lkbp-ar-tablewrap">
		<table class="lekhana-table lkbp-ar-table-list" data-kind="user">
			<thead><tr>
				<th><?php esc_html_e( 'Author', 'lekhana-blogger-pro' ); ?></th>
				<th class="num"><?php esc_html_e( 'Articles', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Last update', 'lekhana-blogger-pro' ); ?></th>
				<th class="num"><?php esc_html_e( 'Views', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Layout', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Design', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Header', 'lekhana-blogger-pro' ); ?></th>
				<th><?php esc_html_e( 'Order', 'lekhana-blogger-pro' ); ?></th>
				<th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'lekhana-blogger-pro' ); ?></span></th>
			</tr></thead>
			<tbody>
			<?php
			foreach ( $users as $u ) :
				$own = self::own( $u );
				$st  = self::stats( $u );
				$a   = LKBP_Elements::author( $u->ID, 32 );
				?>
				<tr data-id="<?php echo (int) $u->ID; ?>">
					<td><img src="<?php echo esc_url( $a['photo'] ); ?>" alt="" width="28" height="28" class="lkbp-ar-avatar" /> <strong><?php echo esc_html( $u->display_name ); ?></strong><?php echo '' !== $a['job'] ? '<br><span class="lekhana-muted">' . esc_html( $a['job'] ) . '</span>' : ''; ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $st['posts'] ) ); ?></td>
					<td><?php echo $st['updated'] ? esc_html( wp_date( get_option( 'date_format' ), $st['updated'] ) ) : '—'; ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $st['views'] ) ); ?></td>
					<td><?php echo self::inline_select( 'layout', $own['layout'], $layouts, __( 'Layout', 'lekhana-blogger-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
					<td><?php echo self::inline_select( 'design', $own['design'], $designs, __( 'Design', 'lekhana-blogger-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
					<td><?php echo self::inline_select( 'header', $own['header'], $headers, __( 'Header', 'lekhana-blogger-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
					<td><?php echo self::inline_select( 'sort', $own['sort'], $sorts, __( 'Order', 'lekhana-blogger-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
					<td class="lkbp-ar-actions"><a href="<?php echo esc_url( get_edit_user_link( $u->ID ) . '#lkbp-archive' ); ?>"><?php esc_html_e( 'All settings', 'lekhana-blogger-pro' ); ?></a> · <a href="<?php echo esc_url( get_author_posts_url( $u->ID ) ); ?>" target="_blank"><?php esc_html_e( 'View', 'lekhana-blogger-pro' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	/**
	 * Settings tab.
	 */
	private static function settings_tab() {
		$s    = self::settings();
		$cats = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'number'     => 300,
			)
		);
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lkbp_archives' ); ?>
			<input type="hidden" name="action" value="lkbp_archives" />
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Defaults for every category, tag and author page', 'lekhana-blogger-pro' ); ?></h2>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkbp-s-header"><?php esc_html_e( 'Header style', 'lekhana-blogger-pro' ); ?></label>
					<select id="lkbp-s-header" name="lkbp[header]">
						<?php foreach ( self::headers() as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['header'], $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkbp-s-sort"><?php esc_html_e( 'Order of articles', 'lekhana-blogger-pro' ); ?></label>
					<select id="lkbp-s-sort" name="lkbp[sort]">
						<?php foreach ( self::sorts() as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['sort'], $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkbp-s-pinned"><?php esc_html_e( 'Featured articles at the top, at most', 'lekhana-blogger-pro' ); ?></label>
					<input type="number" id="lkbp-s-pinned" min="1" max="12" class="small-text" name="lkbp[pinned_max]" value="<?php echo esc_attr( (string) $s['pinned_max'] ); ?>" />
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Show in the header', 'lekhana-blogger-pro' ); ?></span>
					<label><input type="checkbox" name="lkbp[stats]" value="1" <?php checked( ! empty( $s['stats'] ) ); ?> /> <?php esc_html_e( 'Statistics: number of articles, last update and total views', 'lekhana-blogger-pro' ); ?></label><br />
					<label><input type="checkbox" name="lkbp[subterms]" value="1" <?php checked( ! empty( $s['subterms'] ) ); ?> /> <?php esc_html_e( 'Links to subcategories', 'lekhana-blogger-pro' ); ?></label><br />
					<label><input type="checkbox" name="lkbp[collections]" value="1" <?php checked( ! empty( $s['collections'] ) ); ?> /> <?php esc_html_e( 'On author pages: the author’s article collections (their categories and series) as quick filters', 'lekhana-blogger-pro' ); ?></label>
				</div>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Filter bar', 'lekhana-blogger-pro' ); ?></h2>
				<p class="lekhana-help"><?php esc_html_e( 'Lets visitors narrow the list by category, tag, author, month or words, without reloading the page. You can also place it anywhere with the [lekhana_filters] shortcode or the "Lekhana filters" block.', 'lekhana-blogger-pro' ); ?></p>
				<div class="lekhana-field">
					<label><input type="checkbox" name="lkbp[filters]" value="1" <?php checked( ! empty( $s['filters'] ) ); ?> /> <?php esc_html_e( 'Show the filter bar above lists that use a Lekhana layout', 'lekhana-blogger-pro' ); ?></label>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'On these pages', 'lekhana-blogger-pro' ); ?></span>
					<div class="lekhana-checks">
						<?php foreach ( self::filter_pages() as $k => $l ) : ?>
							<label><input type="checkbox" name="lkbp[filter_on][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $s['filter_on'], true ) ); ?> /> <?php echo esc_html( $l ); ?></label>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Filters', 'lekhana-blogger-pro' ); ?></span>
					<div class="lekhana-checks">
						<?php foreach ( class_exists( 'LKBP_Filters' ) ? LKBP_Filters::fields() : array() as $k => $l ) : ?>
							<label><input type="checkbox" name="lkbp[fields][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $s['fields'], true ) ); ?> /> <?php echo esc_html( $l ); ?></label>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Category lists', 'lekhana-blogger-pro' ); ?></h2>
				<p class="lekhana-help"><?php esc_html_e( 'For the Categories widget and block on your site, and the filter bar.', 'lekhana-blogger-pro' ); ?></p>
				<div class="lekhana-field">
					<label><input type="checkbox" name="lkbp[hide_empty]" value="1" <?php checked( ! empty( $s['hide_empty'] ) ); ?> /> <?php esc_html_e( 'Hide categories that have no published articles', 'lekhana-blogger-pro' ); ?></label>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Never list these categories', 'lekhana-blogger-pro' ); ?></span>
					<div class="lekhana-checks lkbp-checks-scroll">
						<?php foreach ( (array) $cats as $c ) : ?>
							<label><input type="checkbox" name="lkbp[exclude][]" value="<?php echo (int) $c->term_id; ?>" <?php checked( in_array( (int) $c->term_id, array_map( 'intval', (array) $s['exclude'] ), true ) ); ?> /> <?php echo esc_html( $c->name ); ?></label>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'lekhana-blogger-pro' ); ?></button></p>
		</form>
		<?php
	}

	/**
	 * Save the settings tab.
	 */
	public static function save_settings() {
		if ( ! current_user_can( Lekhana_Admin::cap() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-blogger-pro' ) );
		}
		check_admin_referer( 'lkbp_archives' );
		$in = isset( $_POST['lkbp'] ) ? map_deep( wp_unslash( (array) $_POST['lkbp'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep.
		update_option(
			self::OPTION,
			array(
				'header'      => isset( $in['header'] ) && isset( self::headers()[ $in['header'] ] ) ? $in['header'] : 'banner',
				'sort'        => isset( $in['sort'] ) && isset( self::sorts()[ $in['sort'] ] ) ? $in['sort'] : 'date',
				'pinned_max'  => isset( $in['pinned_max'] ) ? max( 1, min( 12, absint( $in['pinned_max'] ) ) ) : 3,
				'stats'       => empty( $in['stats'] ) ? 0 : 1,
				'subterms'    => empty( $in['subterms'] ) ? 0 : 1,
				'collections' => empty( $in['collections'] ) ? 0 : 1,
				'hide_empty'  => empty( $in['hide_empty'] ) ? 0 : 1,
				'exclude'     => isset( $in['exclude'] ) ? array_values( array_filter( array_map( 'absint', (array) $in['exclude'] ) ) ) : array(),
				'filters'     => empty( $in['filters'] ) ? 0 : 1,
				'filter_on'   => isset( $in['filter_on'] ) ? array_values( array_intersect( (array) $in['filter_on'], array_keys( self::filter_pages() ) ) ) : array(),
				'fields'      => isset( $in['fields'] ) && class_exists( 'LKBP_Filters' ) ? array_values( array_intersect( (array) $in['fields'], array_keys( LKBP_Filters::fields() ) ) ) : array(),
			),
			false
		);
		wp_safe_redirect( add_query_arg( array( 'page' => 'lekhana-archives', 'tab' => 'settings', 'lekhana_msg' => 'saved' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * REST: inline edits and the pinned-post search.
	 * ------------------------------------------------------------------- */

	/**
	 * Routes.
	 */
	public static function routes() {
		register_rest_route(
			'lkbp/v1',
			'/archives/item',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_item' ),
				'permission_callback' => static function () {
					return current_user_can( Lekhana_Admin::cap() );
				},
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/archives/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_posts' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Save one field of a term or author.
	 *
	 * @param WP_REST_Request $req kind (term|user), id, field, value.
	 * @return array|WP_Error
	 */
	public static function rest_item( $req ) {
		$kind  = 'user' === $req->get_param( 'kind' ) ? 'user' : 'term';
		$id    = absint( $req->get_param( 'id' ) );
		$field = sanitize_key( (string) $req->get_param( 'field' ) );
		if ( ! in_array( $field, array( 'layout', 'design', 'header', 'sort' ), true ) ) {
			return new WP_Error( 'lkbp_field', __( 'Unknown field.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		if ( 'term' === $kind ? ! current_user_can( 'edit_term', $id ) : ! current_user_can( 'edit_user', $id ) ) {
			return new WP_Error( 'lkbp_forbidden', __( 'Sorry, you are not allowed to do that.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
		}
		$clean = self::clean( array( $field => sanitize_text_field( (string) $req->get_param( 'value' ) ) ) );
		self::store( $kind, $id, array( $field => $clean[ $field ] ) );
		return array(
			'ok'    => true,
			'value' => $clean[ $field ],
		);
	}

	/**
	 * Search posts to pin: within the term or by the author.
	 *
	 * @param WP_REST_Request $req s, in (t123 / u4).
	 * @return array
	 */
	public static function rest_posts( $req ) {
		$in   = sanitize_key( (string) $req->get_param( 'in' ) );
		$args = array(
			'post_type'      => Lekhana_Settings::post_types(),
			'post_status'    => 'publish',
			's'              => sanitize_text_field( (string) $req->get_param( 's' ) ),
			'posts_per_page' => 10,
			'no_found_rows'  => true,
		);
		if ( preg_match( '/^t(\d+)$/', $in, $m ) ) {
			$term = get_term( (int) $m[1] );
			if ( $term && ! is_wp_error( $term ) ) {
				$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Small admin search.
					array(
						'taxonomy' => $term->taxonomy,
						'terms'    => $term->term_id,
					),
				);
			}
		} elseif ( preg_match( '/^u(\d+)$/', $in, $m ) ) {
			$args['author'] = (int) $m[1];
		}
		$out = array();
		foreach ( get_posts( $args ) as $p ) {
			$out[] = array(
				'id'    => $p->ID,
				'title' => wp_strip_all_tags( get_the_title( $p ) ),
				'date'  => get_the_date( '', $p ),
			);
		}
		return $out;
	}
}
