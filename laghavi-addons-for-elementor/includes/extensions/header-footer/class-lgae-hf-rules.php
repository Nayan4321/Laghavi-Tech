<?php
/**
 * Header & Footer builder: layout settings and the "where does it show" rules.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Display rules.
 */
class LGAE_HF_Rules {

	/**
	 * Layout types.
	 *
	 * @return array key => label
	 */
	public static function types() {
		return array(
			'header'        => __( 'Header', 'laghavi-addons-for-elementor' ),
			'footer'        => __( 'Footer', 'laghavi-addons-for-elementor' ),
			'before_footer' => __( 'Before footer block', 'laghavi-addons-for-elementor' ),
			'custom'        => __( 'Custom block (shortcode only)', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Places a layout can show on (or be kept off).
	 *
	 * @return array key => label
	 */
	public static function locations() {
		return array(
			'entire'   => __( 'Entire site', 'laghavi-addons-for-elementor' ),
			'front'    => __( 'Front page', 'laghavi-addons-for-elementor' ),
			'blog'     => __( 'Blog posts page', 'laghavi-addons-for-elementor' ),
			'posts'    => __( 'All posts', 'laghavi-addons-for-elementor' ),
			'pages'    => __( 'All pages', 'laghavi-addons-for-elementor' ),
			'singular' => __( 'All single items (any post type)', 'laghavi-addons-for-elementor' ),
			'archives' => __( 'All archives', 'laghavi-addons-for-elementor' ),
			'404'      => __( '404 page', 'laghavi-addons-for-elementor' ),
			'search'   => __( 'Search results', 'laghavi-addons-for-elementor' ),
			'specific' => __( 'Specific pages or posts', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Settings of one layout, with defaults.
	 *
	 * @param int $id Layout ID.
	 * @return array
	 */
	public static function meta( $id ) {
		$get     = function ( $key, $fallback ) use ( $id ) {
			$v = get_post_meta( $id, '_lgae_hf_' . $key, true );
			return '' === $v || null === $v ? $fallback : $v;
		};
		$display = $get( 'display', array() );
		$exclude = $get( 'exclude', array() );
		return array(
			'type'        => (string) $get( 'type', 'header' ),
			'display'     => is_array( $display ) ? $display : array(),
			'display_ids' => self::ids( $get( 'display_ids', '' ) ),
			'exclude'     => is_array( $exclude ) ? $exclude : array(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Not a query argument.
			'exclude_ids' => self::ids( $get( 'exclude_ids', '' ) ),
			'users'       => (string) $get( 'users', 'all' ),
			'sticky'      => 'yes' === $get( 'sticky', '' ),
			'transparent' => 'yes' === $get( 'transparent', '' ),
			'sticky_bg'   => (string) $get( 'sticky_bg', '' ),
		);
	}

	/**
	 * Turn "12, 40 7" into array( 12, 40, 7 ).
	 *
	 * @param string|array $raw Raw value.
	 * @return int[]
	 */
	public static function ids( $raw ) {
		if ( is_array( $raw ) ) {
			$raw = implode( ',', $raw );
		}
		$out = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $raw ) ) );
		return array_values( array_unique( $out ) );
	}

	/**
	 * Does one location match the current request?
	 *
	 * @param string $loc Location key.
	 * @param int[]  $ids Specific IDs.
	 * @return bool
	 */
	private static function is( $loc, $ids ) {
		switch ( $loc ) {
			case 'entire':
				return true;
			case 'front':
				return is_front_page();
			case 'blog':
				return is_home();
			case 'posts':
				return is_singular( 'post' );
			case 'pages':
				return is_page() && ! is_front_page();
			case 'singular':
				return is_singular();
			case 'archives':
				return is_archive() || ( is_home() && ! is_front_page() );
			case '404':
				return is_404();
			case 'search':
				return is_search();
			case 'specific':
				if ( ! $ids ) {
					return false;
				}
				$current = (int) get_queried_object_id();
				if ( is_home() && ! is_front_page() ) {
					$current = (int) get_option( 'page_for_posts' );
				}
				return $current && ( is_singular() || is_home() ) && in_array( $current, $ids, true );
		}
		return false;
	}

	/**
	 * How specific a location is (the most specific matching layout wins).
	 *
	 * @param string $loc Location key.
	 * @return int
	 */
	private static function weight( $loc ) {
		$w = array(
			'specific' => 60,
			'front'    => 50,
			'404'      => 50,
			'search'   => 50,
			'blog'     => 50,
			'posts'    => 40,
			'pages'    => 40,
			'archives' => 40,
			'singular' => 30,
			'entire'   => 10,
		);
		return isset( $w[ $loc ] ) ? $w[ $loc ] : 0;
	}

	/**
	 * Score of a layout for this request (0 = does not show).
	 *
	 * @param array $m Layout settings.
	 * @return int
	 */
	public static function score( $m ) {
		if ( 'in' === $m['users'] && ! is_user_logged_in() ) {
			return 0;
		}
		if ( 'out' === $m['users'] && is_user_logged_in() ) {
			return 0;
		}
		foreach ( $m['exclude'] as $loc ) {
			if ( self::is( $loc, $m['exclude_ids'] ) ) {
				return 0;
			}
		}
		$best = 0;
		foreach ( $m['display'] as $loc ) {
			if ( self::is( $loc, $m['display_ids'] ) ) {
				$best = max( $best, self::weight( $loc ) );
			}
		}
		return $best;
	}

	/**
	 * The published layout of a type that fits this request best.
	 *
	 * @param string $type header|footer|before_footer.
	 * @return int Post ID or 0.
	 */
	public static function find( $type ) {
		static $layouts = null;
		if ( null === $layouts ) {
			$layouts = get_posts(
				array(
					'post_type'        => LGAE_Header_Footer::POST_TYPE,
					'post_status'      => 'publish',
					'posts_per_page'   => 100,
					'orderby'          => array(
						'menu_order' => 'ASC',
						'date'       => 'DESC',
					),
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => false,
				)
			);
		}
		$best    = 0;
		$best_id = 0;
		foreach ( $layouts as $id ) {
			$m = self::meta( $id );
			if ( $m['type'] !== $type ) {
				continue;
			}
			$score = self::score( $m );
			if ( $score > $best ) {
				$best    = $score;
				$best_id = (int) $id;
			}
		}
		/**
		 * Filters the layout used for a slot on this request.
		 *
		 * @param int    $best_id Layout ID (0 for none).
		 * @param string $type    header|footer|before_footer.
		 */
		return (int) apply_filters( 'lgae_header_footer_layout', $best_id, $type );
	}
}
