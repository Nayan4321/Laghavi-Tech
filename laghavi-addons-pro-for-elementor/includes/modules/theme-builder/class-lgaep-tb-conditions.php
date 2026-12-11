<?php
/**
 * Theme Builder: template types, display conditions and the choice of template for the current request.
 *
 * A condition is array( 'mode' => include|exclude, 'kind' => ..., 'sub' => ..., 'ids' => int[] ).
 * Kinds:
 *   entire    – everywhere the template type applies.
 *   front     – the front page.
 *   singular  – single items; sub = 'any' or a post type; ids = specific items (optional).
 *   in_term   – single items in a taxonomy; sub = taxonomy; ids = terms (optional: any term).
 *   by_author – single items by authors; ids = users (optional: any author).
 *   archive   – archives; sub = any|blog|author|date|pt:<post type>|tax:<taxonomy>; ids = users or terms (optional).
 *   search    – search results.
 *   404       – the "not found" page.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Conditions.
 */
class LGAEP_TB_Conditions {

	/**
	 * Template types.
	 *
	 * @return array key => label
	 */
	public static function types() {
		$types = array(
			'single'  => __( 'Single (post, page or any post type)', 'laghavi-addons-pro-for-elementor' ),
			'archive' => __( 'Archive (blog, category, tag, author, date)', 'laghavi-addons-pro-for-elementor' ),
			'search'  => __( 'Search results', 'laghavi-addons-pro-for-elementor' ),
			'404'     => __( '404 – page not found', 'laghavi-addons-pro-for-elementor' ),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$types['product']         = __( 'Single product (WooCommerce)', 'laghavi-addons-pro-for-elementor' );
			$types['product-archive'] = __( 'Product archive (WooCommerce shop and categories)', 'laghavi-addons-pro-for-elementor' );
		}
		return $types;
	}

	/**
	 * Condition kinds.
	 *
	 * @return array key => label
	 */
	public static function kinds() {
		return array(
			'entire'    => __( 'Everywhere this type applies', 'laghavi-addons-pro-for-elementor' ),
			'front'     => __( 'Front page', 'laghavi-addons-pro-for-elementor' ),
			'singular'  => __( 'Single items', 'laghavi-addons-pro-for-elementor' ),
			'in_term'   => __( 'Single items in a category or term', 'laghavi-addons-pro-for-elementor' ),
			'by_author' => __( 'Single items by author', 'laghavi-addons-pro-for-elementor' ),
			'archive'   => __( 'Archives', 'laghavi-addons-pro-for-elementor' ),
			'search'    => __( 'Search results', 'laghavi-addons-pro-for-elementor' ),
			'404'       => __( '404 page', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Which kinds make sense for which template type.
	 *
	 * @return array type => kind keys
	 */
	public static function kinds_for_types() {
		return array(
			'single'          => array( 'entire', 'singular', 'in_term', 'by_author', 'front' ),
			'product'         => array( 'entire', 'singular', 'in_term', 'by_author' ),
			'archive'         => array( 'entire', 'archive', 'search', 'front' ),
			'product-archive' => array( 'entire', 'archive', 'search' ),
			'search'          => array( 'entire', 'search' ),
			'404'             => array( 'entire', '404' ),
		);
	}

	/**
	 * Post types a single template can be used for.
	 *
	 * @return array name => label
	 */
	public static function post_types() {
		$out  = array();
		$skip = array( 'attachment', 'elementor_library', 'lgae_layout', LGAEP_Theme_Builder::POST_TYPE, 'e-landing-page' );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( in_array( $pt->name, $skip, true ) ) {
				continue;
			}
			$out[ $pt->name ] = $pt->labels->singular_name;
		}
		return $out;
	}

	/**
	 * Public taxonomies (with the post types they belong to).
	 *
	 * @return array name => label
	 */
	public static function taxonomies() {
		$out = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
			if ( in_array( $tax->name, array( 'post_format', 'elementor_library_type', 'product_visibility', 'product_shipping_class' ), true ) ) {
				continue;
			}
			$out[ $tax->name ] = $tax->labels->singular_name;
		}
		return $out;
	}

	/**
	 * Sub-choices of the "Archives" kind.
	 *
	 * @return array key => label
	 */
	public static function archive_subs() {
		$out = array(
			'any'    => __( 'All archives', 'laghavi-addons-pro-for-elementor' ),
			'blog'   => __( 'Blog (latest posts page)', 'laghavi-addons-pro-for-elementor' ),
			'author' => __( 'Author archives', 'laghavi-addons-pro-for-elementor' ),
			'date'   => __( 'Date archives', 'laghavi-addons-pro-for-elementor' ),
		);
		foreach ( get_post_types(
			array(
				'public'      => true,
				'has_archive' => true,
			),
			'objects'
		) as $pt ) {
			/* translators: %s: post type name, e.g. Products. */
			$out[ 'pt:' . $pt->name ] = sprintf( __( '%s archive', 'laghavi-addons-pro-for-elementor' ), $pt->labels->name );
		}
		foreach ( self::taxonomies() as $name => $label ) {
			/* translators: %s: taxonomy name, e.g. Category. */
			$out[ 'tax:' . $name ] = sprintf( __( '%s archives', 'laghavi-addons-pro-for-elementor' ), $label );
		}
		return $out;
	}

	/**
	 * Settings of one template, with defaults.
	 *
	 * @param int $id Template ID.
	 * @return array type, layout, priority, conditions, preview.
	 */
	public static function meta( $id ) {
		$type   = (string) get_post_meta( $id, '_lgaep_tb_type', true );
		$layout = (string) get_post_meta( $id, '_lgaep_tb_layout', true );
		$conds  = get_post_meta( $id, '_lgaep_tb_conditions', true );
		$prio   = get_post_meta( $id, '_lgaep_tb_priority', true );
		return array(
			'type'       => array_key_exists( $type, self::kinds_for_types() ) ? $type : 'single',
			'layout'     => in_array( $layout, array( 'theme', 'full', 'canvas' ), true ) ? $layout : 'theme',
			'priority'   => '' === $prio ? 10 : (int) $prio,
			'conditions' => is_array( $conds ) ? self::clean( $conds ) : array(),
			'preview'    => (string) get_post_meta( $id, '_lgaep_tb_preview', true ),
		);
	}

	/**
	 * Sensible first condition for a new template of a type.
	 *
	 * @param string $type Template type.
	 * @return array Conditions.
	 */
	public static function defaults( $type ) {
		$map = array(
			'single'          => array( 'singular', 'post' ),
			'product'         => array( 'singular', 'product' ),
			'archive'         => array( 'archive', 'any' ),
			'product-archive' => array( 'entire', '' ),
			'search'          => array( 'search', '' ),
			'404'             => array( '404', '' ),
		);
		$c   = isset( $map[ $type ] ) ? $map[ $type ] : $map['single'];
		return array(
			array(
				'mode' => 'include',
				'kind' => $c[0],
				'sub'  => $c[1],
				'ids'  => array(),
			),
		);
	}

	/**
	 * Sanitise a list of conditions.
	 *
	 * @param array $raw Raw conditions.
	 * @return array
	 */
	public static function clean( $raw ) {
		$out   = array();
		$kinds = self::kinds();
		foreach ( (array) $raw as $c ) {
			if ( ! is_array( $c ) || empty( $c['kind'] ) ) {
				continue;
			}
			$kind = sanitize_key( $c['kind'] );
			if ( '404' === (string) $c['kind'] ) {
				$kind = '404';
			}
			if ( ! isset( $kinds[ $kind ] ) ) {
				continue;
			}
			$sub = isset( $c['sub'] ) ? (string) $c['sub'] : '';
			$sub = preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( $sub ) );
			$ids = isset( $c['ids'] ) ? $c['ids'] : array();
			if ( ! is_array( $ids ) ) {
				$ids = preg_split( '/[\s,]+/', (string) $ids );
			}
			$ids   = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
			$out[] = array(
				'mode' => isset( $c['mode'] ) && 'exclude' === $c['mode'] ? 'exclude' : 'include',
				'kind' => $kind,
				'sub'  => $sub,
				'ids'  => array_slice( $ids, 0, 200 ),
			);
		}
		return array_slice( $out, 0, 50 );
	}

	/**
	 * Template types that can be used on this request, most fitting first.
	 *
	 * @return string[]
	 */
	public static function request_types() {
		$woo = class_exists( 'WooCommerce' );
		if ( is_404() ) {
			return array( '404' );
		}
		if ( is_search() ) {
			return array( 'search', 'archive' );
		}
		if ( is_singular() ) {
			return $woo && is_singular( 'product' ) ? array( 'product' ) : array( 'single' );
		}
		if ( is_archive() || is_home() ) {
			if ( $woo && function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
				return array( 'product-archive', 'archive' );
			}
			return array( 'archive' );
		}
		return array();
	}

	/**
	 * Does one condition match the current request? Returns its weight (how specific it is), 0 when it does not match.
	 *
	 * @param array $c Condition.
	 * @return int
	 */
	public static function match( $c ) {
		$ids = $c['ids'];
		$sub = $c['sub'];
		switch ( $c['kind'] ) {
			case 'entire':
				return 10;
			case 'front':
				return is_front_page() ? 95 : 0;
			case 'search':
				return is_search() ? 60 : 0;
			case '404':
				return is_404() ? 60 : 0;
			case 'singular':
				if ( ! is_singular() ) {
					return 0;
				}
				$post = get_queried_object();
				if ( ! $post instanceof WP_Post ) {
					return 0;
				}
				if ( '' !== $sub && 'any' !== $sub && $post->post_type !== $sub ) {
					return 0;
				}
				if ( $ids ) {
					return in_array( (int) $post->ID, $ids, true ) ? 90 : 0;
				}
				return ( '' === $sub || 'any' === $sub ) ? 20 : 30;
			case 'in_term':
				if ( ! is_singular() || '' === $sub || ! taxonomy_exists( $sub ) ) {
					return 0;
				}
				$terms = wp_get_post_terms( get_queried_object_id(), $sub, array( 'fields' => 'ids' ) );
				if ( is_wp_error( $terms ) || ! $terms ) {
					return 0;
				}
				if ( ! $ids ) {
					return 40;
				}
				return array_intersect( array_map( 'intval', $terms ), $ids ) ? 60 : 0;
			case 'by_author':
				if ( ! is_singular() ) {
					return 0;
				}
				$post = get_queried_object();
				if ( ! $post instanceof WP_Post ) {
					return 0;
				}
				if ( ! $ids ) {
					return 35;
				}
				return in_array( (int) $post->post_author, $ids, true ) ? 50 : 0;
			case 'archive':
				return self::match_archive( $sub, $ids );
		}
		return 0;
	}

	/**
	 * Archive conditions.
	 *
	 * @param string $sub Sub-choice.
	 * @param int[]  $ids Users or terms.
	 * @return int
	 */
	private static function match_archive( $sub, $ids ) {
		$is_archive = is_archive() || is_home() || is_search();
		if ( ! $is_archive ) {
			return 0;
		}
		if ( '' === $sub || 'any' === $sub ) {
			return is_search() ? 0 : 20;
		}
		if ( 'blog' === $sub ) {
			return is_home() ? 50 : 0;
		}
		if ( 'date' === $sub ) {
			return is_date() ? 40 : 0;
		}
		if ( 'author' === $sub ) {
			if ( ! is_author() ) {
				return 0;
			}
			if ( ! $ids ) {
				return 40;
			}
			$user = get_queried_object();
			return $user instanceof WP_User && in_array( (int) $user->ID, $ids, true ) ? 70 : 0;
		}
		if ( 0 === strpos( $sub, 'pt:' ) ) {
			$pt = substr( $sub, 3 );
			return is_post_type_archive( $pt ) ? 45 : 0;
		}
		if ( 0 === strpos( $sub, 'tax:' ) ) {
			$tax = substr( $sub, 4 );
			if ( ! ( 'category' === $tax ? is_category() : ( 'post_tag' === $tax ? is_tag() : is_tax( $tax ) ) ) ) {
				return 0;
			}
			if ( ! $ids ) {
				return 50;
			}
			$term = get_queried_object();
			if ( ! $term instanceof WP_Term ) {
				return 0;
			}
			if ( in_array( (int) $term->term_id, $ids, true ) ) {
				return 80;
			}
			// A child of a chosen term counts too, a little less specific.
			foreach ( $ids as $parent ) {
				if ( term_is_ancestor_of( $parent, $term, $tax ) ) {
					return 75;
				}
			}
		}
		return 0;
	}

	/**
	 * Score of a template for this request (0 = not used).
	 *
	 * @param array $conditions Conditions.
	 * @return int
	 */
	public static function score( $conditions ) {
		$best = 0;
		foreach ( $conditions as $c ) {
			$w = self::match( $c );
			if ( ! $w ) {
				continue;
			}
			if ( 'exclude' === $c['mode'] ) {
				return 0;
			}
			$best = max( $best, $w );
		}
		return $best;
	}

	/**
	 * The template to use on this request.
	 *
	 * Order: template type that fits best (a "Search results" template beats an archive template on search),
	 * then the higher priority number, then the more specific condition, then the newer template.
	 *
	 * @return int Template ID or 0.
	 */
	public static function find() {
		$types = self::request_types();
		$best  = 0;
		if ( $types ) {
			$ids  = get_posts(
				array(
					'post_type'        => LGAEP_Theme_Builder::POST_TYPE,
					'post_status'      => 'publish',
					'posts_per_page'   => 200,
					'orderby'          => 'date',
					'order'            => 'DESC',
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => false,
				)
			);
			$rank = null;
			foreach ( $ids as $id ) {
				$m   = self::meta( $id );
				$pos = array_search( $m['type'], $types, true );
				if ( false === $pos ) {
					continue;
				}
				$score = self::score( $m['conditions'] );
				if ( ! $score ) {
					continue;
				}
				$this_rank = array( -$pos, $m['priority'], $score );
				if ( null === $rank || $this_rank > $rank ) {
					$rank = $this_rank;
					$best = (int) $id;
				}
			}
		}
		/**
		 * Filters the theme template used on this request.
		 *
		 * @param int      $best  Template ID (0 for none: the theme's own layout is used).
		 * @param string[] $types Template types that fit this request.
		 */
		return (int) apply_filters( 'lgaep_theme_template', $best, $types );
	}

	/**
	 * Short text for a condition, for the list screen.
	 *
	 * @param array $c Condition.
	 * @return string
	 */
	public static function describe( $c ) {
		$kinds = self::kinds();
		$text  = isset( $kinds[ $c['kind'] ] ) ? $kinds[ $c['kind'] ] : $c['kind'];
		if ( 'singular' === $c['kind'] ) {
			$pts  = self::post_types();
			$text = '' === $c['sub'] || 'any' === $c['sub'] ? __( 'All single items', 'laghavi-addons-pro-for-elementor' ) : ( isset( $pts[ $c['sub'] ] ) ? $pts[ $c['sub'] ] : $c['sub'] );
		} elseif ( 'in_term' === $c['kind'] ) {
			$tax  = self::taxonomies();
			/* translators: %s: taxonomy name. */
			$text = sprintf( __( 'In %s', 'laghavi-addons-pro-for-elementor' ), isset( $tax[ $c['sub'] ] ) ? $tax[ $c['sub'] ] : $c['sub'] );
		} elseif ( 'archive' === $c['kind'] ) {
			$subs = self::archive_subs();
			$text = isset( $subs[ $c['sub'] ] ) ? $subs[ $c['sub'] ] : $subs['any'];
		}
		if ( $c['ids'] ) {
			$names = array();
			foreach ( array_slice( $c['ids'], 0, 4 ) as $id ) {
				$names[] = self::label( $c, $id );
			}
			$text .= ': ' . implode( ', ', $names ) . ( count( $c['ids'] ) > 4 ? '…' : '' );
		}
		return ( 'exclude' === $c['mode'] ? __( 'Not', 'laghavi-addons-pro-for-elementor' ) . ' ' : '' ) . $text;
	}

	/**
	 * What a condition's IDs are: post, term or user (and the taxonomy for terms).
	 *
	 * @param array $c Condition.
	 * @return array object, sub.
	 */
	public static function id_object( $c ) {
		if ( 'singular' === $c['kind'] ) {
			return array( 'post', $c['sub'] );
		}
		if ( 'in_term' === $c['kind'] ) {
			return array( 'term', $c['sub'] );
		}
		if ( 'by_author' === $c['kind'] || ( 'archive' === $c['kind'] && 'author' === $c['sub'] ) ) {
			return array( 'user', '' );
		}
		if ( 'archive' === $c['kind'] && 0 === strpos( $c['sub'], 'tax:' ) ) {
			return array( 'term', substr( $c['sub'], 4 ) );
		}
		return array( '', '' );
	}

	/**
	 * Name of one chosen item.
	 *
	 * @param array $c  Condition.
	 * @param int   $id Item ID.
	 * @return string
	 */
	public static function label( $c, $id ) {
		list( $object ) = self::id_object( $c );
		if ( 'post' === $object ) {
			$t = get_the_title( $id );
			return '' !== $t ? $t : '#' . $id;
		}
		if ( 'term' === $object ) {
			$t = get_term( $id );
			return $t instanceof WP_Term ? $t->name : '#' . $id;
		}
		if ( 'user' === $object ) {
			$u = get_userdata( $id );
			return $u ? $u->display_name : '#' . $id;
		}
		return '#' . $id;
	}
}
