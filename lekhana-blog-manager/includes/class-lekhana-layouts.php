<?php
/**
 * Layout registry and resolution.
 *
 * Archive layouts style lists of posts (blog page, categories, tags, authors, dates, search).
 * Single layouts style one article. Add-ons register more with the "lekhana_archive_layouts" and
 * "lekhana_single_layouts" filters, and decide per request with "lekhana_archive_layout" and
 * "lekhana_single_layout" (conditional layouts).
 *
 * Every layout is: key => array(
 *   'label' => Name,
 *   'desc'  => One line,
 *   'file'  => Absolute path of the PHP template that prints the list or the article ('' for "theme"),
 *   'icon'  => Small inline SVG for pickers (optional),
 *   'group' => 'free' or the add-on's name,
 * )
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layouts.
 */
class Lekhana_Layouts {

	/**
	 * Post meta: the single layout chosen for one post ('' = follow the default).
	 */
	const META = '_lekhana_layout';

	/**
	 * Term meta: the archive layout of one category or tag ('' = follow the default).
	 */
	const TERM_META = '_lekhana_layout';

	/**
	 * User meta: the archive layout of one author's page.
	 */
	const USER_META = '_lekhana_author_layout';

	/**
	 * Hooks.
	 */
	public static function init() {
		register_post_meta(
			'',
			self::META,
			array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => static function ( $allowed, $key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	/**
	 * Archive layouts.
	 *
	 * @return array
	 */
	public static function archive() {
		$dir = LEKHANA_DIR . 'templates/archive/';
		return apply_filters(
			'lekhana_archive_layouts',
			array(
				'theme'   => array(
					'label' => __( 'Theme default', 'lekhana-blog-manager' ),
					'desc'  => __( 'Your theme shows the posts as it does now.', 'lekhana-blog-manager' ),
					'file'  => '',
					'group' => 'free',
				),
				'grid'    => array(
					'label' => __( 'Grid', 'lekhana-blog-manager' ),
					'desc'  => __( 'Article cards in columns.', 'lekhana-blog-manager' ),
					'file'  => $dir . 'grid.php',
					'group' => 'free',
				),
				'list'    => array(
					'label' => __( 'List', 'lekhana-blog-manager' ),
					'desc'  => __( 'Image beside the title and excerpt, one article per row.', 'lekhana-blog-manager' ),
					'file'  => $dir . 'list.php',
					'group' => 'free',
				),
				'masonry' => array(
					'label' => __( 'Masonry', 'lekhana-blog-manager' ),
					'desc'  => __( 'Pinterest-style columns of cards with their own heights.', 'lekhana-blog-manager' ),
					'file'  => $dir . 'masonry.php',
					'group' => 'free',
				),
			)
		);
	}

	/**
	 * Single post layouts.
	 *
	 * @return array
	 */
	public static function single() {
		$dir = LEKHANA_DIR . 'templates/single/';
		return apply_filters(
			'lekhana_single_layouts',
			array(
				'theme'      => array(
					'label' => __( 'Theme default', 'lekhana-blog-manager' ),
					'desc'  => __( 'Your theme shows the article as it does now.', 'lekhana-blog-manager' ),
					'file'  => '',
					'group' => 'free',
				),
				'centered'   => array(
					'label' => __( 'Centered reading', 'lekhana-blog-manager' ),
					'desc'  => __( 'A calm, centered reading column with the featured image on top.', 'lekhana-blog-manager' ),
					'file'  => $dir . 'centered.php',
					'group' => 'free',
				),
				'wide-image' => array(
					'label' => __( 'Wide image', 'lekhana-blog-manager' ),
					'desc'  => __( 'Full-width featured image, then the title and the article.', 'lekhana-blog-manager' ),
					'file'  => $dir . 'wide-image.php',
					'group' => 'free',
				),
			)
		);
	}

	/**
	 * Is this a known layout key?
	 *
	 * @param string $key  Key.
	 * @param string $kind archive or single.
	 * @return bool
	 */
	public static function exists( $key, $kind = 'single' ) {
		$all = 'archive' === $kind ? self::archive() : self::single();
		return '' !== (string) $key && isset( $all[ $key ] );
	}

	/**
	 * The layout one post uses on its own page.
	 *
	 * @param int|WP_Post $post Post.
	 * @return string Layout key ('theme' = leave it to the theme).
	 */
	public static function for_post( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return 'theme';
		}
		$own = (string) get_post_meta( $post->ID, self::META, true );
		$key = self::exists( $own, 'single' ) ? $own : (string) Lekhana_Settings::get( 'single_layout', 'theme' );
		/**
		 * Layout of this post's page (conditional layouts change it here).
		 *
		 * @param string  $key  Layout key.
		 * @param WP_Post $post Post.
		 * @param string  $own  The post's own choice ('' = none).
		 */
		$key = (string) apply_filters( 'lekhana_single_layout', $key, $post, $own );
		return self::exists( $key, 'single' ) ? $key : 'theme';
	}

	/**
	 * What kind of list page this request is.
	 *
	 * @return array { type: home|category|tag|author|date|search|post_type|taxonomy|'' , object: WP_Term|WP_User|string|null }
	 */
	public static function context() {
		if ( is_home() ) {
			return array(
				'type'   => 'home',
				'object' => null,
			);
		}
		if ( is_category() ) {
			return array(
				'type'   => 'category',
				'object' => get_queried_object(),
			);
		}
		if ( is_tag() ) {
			return array(
				'type'   => 'tag',
				'object' => get_queried_object(),
			);
		}
		if ( is_author() ) {
			return array(
				'type'   => 'author',
				'object' => get_queried_object(),
			);
		}
		if ( is_date() ) {
			return array(
				'type'   => 'date',
				'object' => null,
			);
		}
		if ( is_search() ) {
			return array(
				'type'   => 'search',
				'object' => null,
			);
		}
		if ( is_post_type_archive( Lekhana_Settings::post_types() ) ) {
			return array(
				'type'   => 'post_type',
				'object' => get_query_var( 'post_type' ),
			);
		}
		if ( is_tax() ) {
			return array(
				'type'   => 'taxonomy',
				'object' => get_queried_object(),
			);
		}
		return array(
			'type'   => '',
			'object' => null,
		);
	}

	/**
	 * The archive layout for this request.
	 *
	 * @return string Layout key ('theme' = leave it to the theme).
	 */
	public static function for_archive() {
		$ctx = self::context();
		if ( '' === $ctx['type'] || ( is_search() && ! in_array( 'search', (array) Lekhana_Settings::get( 'archive_contexts' ), true ) ) ) {
			return 'theme';
		}
		$key = 'theme';
		if ( in_array( $ctx['type'], (array) Lekhana_Settings::get( 'archive_contexts' ), true ) || 'taxonomy' === $ctx['type'] ) {
			$key = (string) Lekhana_Settings::get( 'archive_layout', 'theme' );
		}
		// A layout chosen for this category, tag or author.
		if ( $ctx['object'] instanceof WP_Term ) {
			$own = (string) get_term_meta( $ctx['object']->term_id, self::TERM_META, true );
			$key = self::exists( $own, 'archive' ) ? $own : $key;
		} elseif ( $ctx['object'] instanceof WP_User ) {
			$own = (string) get_user_meta( $ctx['object']->ID, self::USER_META, true );
			$key = self::exists( $own, 'archive' ) ? $own : $key;
		}
		/**
		 * Archive layout of this request.
		 *
		 * @param string $key Layout key.
		 * @param array  $ctx type and object (see Lekhana_Layouts::context()).
		 */
		$key = (string) apply_filters( 'lekhana_archive_layout', $key, $ctx );
		return self::exists( $key, 'archive' ) ? $key : 'theme';
	}
}
