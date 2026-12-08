<?php
/**
 * Article cards: the pieces a card is made of (image, categories, title, meta, excerpt, read more…)
 * and the HTML of one card. Archive layouts, the [matam_posts] shortcode, related posts and the
 * Pro layouts and builder all print cards through Matam_Cards::card().
 *
 * Add-ons add card elements with the "matam_card_elements" filter and meta items (the small
 * facts under a title) with the "matam_meta_items" filter.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cards.
 */
class Matam_Cards {

	/**
	 * Cached element and meta item lists.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action(
			'init',
			static function () {
				self::$cache = array();
			},
			99
		);
	}

	/**
	 * Card elements: key => array( label, callback( $post, $design, $index ): string ).
	 *
	 * @return array
	 */
	public static function elements() {
		if ( isset( self::$cache['elements'] ) && did_action( 'init' ) ) {
			return self::$cache['elements'];
		}
		$list = array(
			'image'      => array( __( 'Featured image', 'matam-blog-manager' ), array( __CLASS__, 'el_image' ) ),
			'categories' => array( __( 'Categories', 'matam-blog-manager' ), array( __CLASS__, 'el_categories' ) ),
			'title'      => array( __( 'Title', 'matam-blog-manager' ), array( __CLASS__, 'el_title' ) ),
			'meta'       => array( __( 'Author, date and more', 'matam-blog-manager' ), array( __CLASS__, 'el_meta' ) ),
			'excerpt'    => array( __( 'Excerpt', 'matam-blog-manager' ), array( __CLASS__, 'el_excerpt' ) ),
			'read_more'  => array( __( 'Read more link', 'matam-blog-manager' ), array( __CLASS__, 'el_read_more' ) ),
			'tags'       => array( __( 'Tags', 'matam-blog-manager' ), array( __CLASS__, 'el_tags' ) ),
			'comments'   => array( __( 'Comments count', 'matam-blog-manager' ), array( __CLASS__, 'el_comments' ) ),
		);
		/**
		 * Card elements. Add your own: key => array( label, callback( WP_Post $post, array $design, int $index ): string ).
		 *
		 * @param array $list Elements.
		 */
		$list = (array) apply_filters( 'matam_card_elements', $list );
		if ( did_action( 'init' ) ) {
			self::$cache['elements'] = $list;
		}
		return $list;
	}

	/**
	 * Meta items (shown by the "meta" element): key => array( label, callback( $post, $design ): string ).
	 *
	 * @return array
	 */
	public static function meta_items() {
		if ( isset( self::$cache['meta'] ) && did_action( 'init' ) ) {
			return self::$cache['meta'];
		}
		$list = array(
			'author'       => array( __( 'Author', 'matam-blog-manager' ), array( __CLASS__, 'meta_author' ) ),
			'date'         => array( __( 'Date', 'matam-blog-manager' ), array( __CLASS__, 'meta_date' ) ),
			'reading_time' => array( __( 'Reading time', 'matam-blog-manager' ), array( __CLASS__, 'meta_reading_time' ) ),
			'comments'     => array( __( 'Comments', 'matam-blog-manager' ), array( __CLASS__, 'meta_comments' ) ),
		);
		/**
		 * Meta items. Add your own: key => array( label, callback( WP_Post $post, array $design ): string ).
		 *
		 * @param array $list Items.
		 */
		$list = (array) apply_filters( 'matam_meta_items', $list );
		if ( did_action( 'init' ) ) {
			self::$cache['meta'] = $list;
		}
		return $list;
	}

	/**
	 * HTML of one element of a card.
	 *
	 * @param string  $key    Element key.
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @param int     $index  Position in the list (0 = first).
	 * @return string
	 */
	public static function element( $key, $post, $design, $index = 0 ) {
		$all = self::elements();
		if ( ! isset( $all[ $key ][1] ) || ! is_callable( $all[ $key ][1] ) ) {
			return '';
		}
		return (string) call_user_func( $all[ $key ][1], $post, $design, (int) $index );
	}

	/**
	 * HTML of one card.
	 *
	 * @param int|WP_Post $post   Post.
	 * @param array       $design Design (missing keys get defaults).
	 * @param int         $index  Position in the list (0 = first).
	 * @return string
	 */
	public static function card( $post, $design, $index = 0 ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return '';
		}
		$design   = wp_parse_args( (array) $design, Matam_Design::defaults() );
		$elements = array_values( array_unique( (array) $design['elements'] ) );
		$position = (string) $design['image_position'];
		$has_img  = in_array( 'image', $elements, true ) && 'none' !== $position;
		$media    = '';
		$body     = '';

		// The image sits outside the padded body when it leads the card or stands beside/behind it.
		$outside = $has_img && ( 'top' !== $position || 'image' === reset( $elements ) );
		if ( $outside ) {
			$media = self::element( 'image', $post, $design, $index );
		}
		foreach ( $elements as $key ) {
			if ( 'image' === $key ) {
				if ( $has_img && ! $outside ) {
					$body .= self::element( 'image', $post, $design, $index );
				}
				continue;
			}
			$body .= self::element( $key, $post, $design, $index );
		}

		$classes = array( 'matam-card-item', 'matam-card-item--' . $post->post_type );
		$classes[] = '' !== $media ? 'has-media' : 'no-media';
		if ( is_sticky( $post->ID ) ) {
			$classes[] = 'is-sticky';
		}
		if ( has_post_thumbnail( $post ) ) {
			$classes[] = 'has-thumb';
		}
		$html = sprintf(
			'<article class="%1$s" data-id="%2$d">%3$s<div class="matam-card-item__body">%4$s</div></article>',
			esc_attr( implode( ' ', array_map( 'sanitize_html_class', $classes ) ) ),
			(int) $post->ID,
			$media,
			$body
		);
		/**
		 * HTML of one card.
		 *
		 * @param string  $html   Card HTML.
		 * @param WP_Post $post   Post.
		 * @param array   $design Design.
		 * @param int     $index  Position in the list.
		 */
		return (string) apply_filters( 'matam_card_html', $html, $post, $design, $index );
	}

	/* ---------------------------------------------------------------------
	 * Elements.
	 * ------------------------------------------------------------------- */

	/**
	 * Featured image (or a soft placeholder so rows stay even).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @param int     $index  Position.
	 * @return string
	 */
	public static function el_image( $post, $design, $index = 0 ) {
		$size  = '' !== (string) $design['image_size'] ? (string) $design['image_size'] : 'medium_large';
		$attrs = array(
			'class'    => 'matam-card-item__img',
			'alt'      => '',
			'loading'  => $index < 2 ? 'eager' : 'lazy',
			'decoding' => 'async',
			'sizes'    => '(max-width: 767px) 100vw, (max-width: 1024px) 50vw, 33vw',
		);
		if ( 0 === (int) $index ) {
			$attrs['fetchpriority'] = 'high';
		}
		$img = has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, $size, $attrs ) : '';
		if ( '' === $img ) {
			$title = trim( wp_strip_all_tags( get_the_title( $post ) ) );
			$first = preg_match( '/[\p{L}\p{N}]/u', preg_replace( '/^\[[^\]]*\]\s*/u', '', $title ), $fm ) ? $fm[0] : '';
			$img   = '<span class="matam-card-item__ph" aria-hidden="true"><span>' . esc_html( $first ) . '</span></span>';
		}
		return '<a class="matam-card-item__media" href="' . esc_url( get_permalink( $post ) ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>';
	}

	/**
	 * Category labels.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_categories( $post, $design ) {
		$tax = self::category_taxonomy( $post );
		if ( '' === $tax ) {
			return '';
		}
		$terms = get_the_terms( $post, $tax );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$out   = '';
		$style = (string) $design['category_style'];
		foreach ( array_slice( $terms, 0, 2 ) as $term ) {
			$color = 'colored' === $style ? self::term_color( $term ) : '';
			$link  = get_term_link( $term );
			$out  .= sprintf(
				'<a class="matam-cat" href="%1$s"%2$s>%3$s</a>',
				esc_url( is_wp_error( $link ) ? '' : $link ),
				'' !== $color ? ' style="--matam-cat:' . esc_attr( $color ) . '"' : '',
				esc_html( $term->name )
			);
		}
		return '<div class="matam-card-item__cats">' . $out . '</div>';
	}

	/**
	 * Title.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_title( $post, $design ) {
		$tag   = isset( $design['_heading'] ) && in_array( $design['_heading'], array( 'h2', 'h3', 'h4' ), true ) ? $design['_heading'] : 'h2';
		$title = get_the_title( $post );
		if ( '' === trim( wp_strip_all_tags( $title ) ) ) {
			$title = __( '(no title)', 'matam-blog-manager' );
		}
		return sprintf( '<%1$s class="matam-card-item__title"><a href="%2$s">%3$s</a></%1$s>', $tag, esc_url( get_permalink( $post ) ), wp_kses_post( $title ) );
	}

	/**
	 * Meta row: the design's meta items.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_meta( $post, $design ) {
		$html = self::meta_html( $post, $design );
		return '' === $html ? '' : '<div class="matam-card-item__meta">' . $html . '</div>';
	}

	/**
	 * The meta items of a design as <span>s (used by cards and the article meta part).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function meta_html( $post, $design ) {
		$all = self::meta_items();
		$out = '';
		foreach ( (array) $design['meta_items'] as $key ) {
			if ( ! isset( $all[ $key ][1] ) || ! is_callable( $all[ $key ][1] ) ) {
				continue;
			}
			$item = (string) call_user_func( $all[ $key ][1], $post, $design );
			if ( '' !== $item ) {
				$out .= '<span class="matam-meta matam-meta--' . esc_attr( sanitize_html_class( $key ) ) . '">' . $item . '</span>';
			}
		}
		return $out;
	}

	/**
	 * Excerpt.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_excerpt( $post, $design ) {
		$words = (int) $design['excerpt_length'];
		if ( $words <= 0 || post_password_required( $post ) ) {
			return '';
		}
		$text = self::excerpt( $post, $words );
		return '' === $text ? '' : '<p class="matam-card-item__excerpt">' . esc_html( $text ) . '</p>';
	}

	/**
	 * Read more link.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_read_more( $post, $design ) {
		return sprintf(
			'<div class="matam-card-item__more"><a class="matam-more" href="%1$s">%2$s<span class="matam-sr">: %3$s</span><span class="matam-more__arrow" aria-hidden="true">&rarr;</span></a></div>',
			esc_url( get_permalink( $post ) ),
			esc_html( self::read_more_text( $design ) ),
			esc_html( wp_strip_all_tags( get_the_title( $post ) ) )
		);
	}

	/**
	 * Tags.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function el_tags( $post ) {
		if ( ! is_object_in_taxonomy( $post->post_type, 'post_tag' ) ) {
			return '';
		}
		$terms = get_the_terms( $post, 'post_tag' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$out = '';
		foreach ( array_slice( $terms, 0, 4 ) as $term ) {
			$link = get_term_link( $term );
			$out .= '<a class="matam-tag" href="' . esc_url( is_wp_error( $link ) ? '' : $link ) . '">#' . esc_html( $term->name ) . '</a>';
		}
		return '<div class="matam-card-item__tags">' . $out . '</div>';
	}

	/**
	 * Comments count (as its own element).
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function el_comments( $post ) {
		$count = (int) get_comments_number( $post );
		if ( ! $count && ! comments_open( $post ) ) {
			return '';
		}
		return '<div class="matam-card-item__comments"><a href="' . esc_url( get_comments_link( $post ) ) . '">' . self::icon( 'comment' ) . esc_html( self::comments_text( $count ) ) . '</a></div>';
	}

	/* ---------------------------------------------------------------------
	 * Meta items.
	 * ------------------------------------------------------------------- */

	/**
	 * Author name.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function meta_author( $post ) {
		$name = get_the_author_meta( 'display_name', $post->post_author );
		if ( '' === (string) $name ) {
			return '';
		}
		return '<a href="' . esc_url( get_author_posts_url( $post->post_author ) ) . '">' . esc_html( $name ) . '</a>';
	}

	/**
	 * Date (published or last updated).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function meta_date( $post, $design ) {
		$modified = 'modified' === $design['date_type'];
		$iso      = $modified ? get_the_modified_date( DATE_W3C, $post ) : get_the_date( DATE_W3C, $post );
		$shown    = $modified ? get_the_modified_date( '', $post ) : get_the_date( '', $post );
		if ( $modified ) {
			/* translators: %s: date */
			$shown = sprintf( __( 'Updated %s', 'matam-blog-manager' ), $shown );
		}
		return '<time datetime="' . esc_attr( $iso ) . '">' . esc_html( $shown ) . '</time>';
	}

	/**
	 * Reading time.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function meta_reading_time( $post ) {
		$min = self::reading_time( $post );
		/* translators: %s: number of minutes */
		return esc_html( sprintf( _n( '%s min read', '%s min read', $min, 'matam-blog-manager' ), number_format_i18n( $min ) ) );
	}

	/**
	 * Comments.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function meta_comments( $post ) {
		$count = (int) get_comments_number( $post );
		if ( ! $count && ! comments_open( $post ) ) {
			return '';
		}
		return '<a href="' . esc_url( get_comments_link( $post ) ) . '">' . esc_html( self::comments_text( $count ) ) . '</a>';
	}

	/* ---------------------------------------------------------------------
	 * Helpers (public API).
	 * ------------------------------------------------------------------- */

	/**
	 * Reading time in minutes (at least 1). Cached in post meta until the post changes.
	 *
	 * @param int|WP_Post $post Post.
	 * @return int
	 */
	public static function reading_time( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return 1;
		}
		$text  = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		$words = preg_match_all( '/[\p{L}\p{N}\'’-]+/u', $text );
		// Scripts written without spaces (Chinese, Japanese, Thai…): count characters instead.
		if ( $words < 50 && function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 400 ) {
			$words = (int) ( mb_strlen( preg_replace( '/\s+/u', '', $text ) ) / 2.5 );
		}
		$wpm = max( 100, (int) apply_filters( 'matam_words_per_minute', 220 ) );
		$min = max( 1, (int) ceil( (int) $words / $wpm ) );
		/**
		 * Reading time of a post in minutes.
		 *
		 * @param int     $min  Minutes.
		 * @param WP_Post $post Post.
		 */
		return max( 1, (int) apply_filters( 'matam_reading_time', $min, $post ) );
	}

	/**
	 * Plain-text excerpt of about $words words (the post's own excerpt when it has one).
	 *
	 * @param int|WP_Post $post  Post.
	 * @param int         $words Words.
	 * @return string
	 */
	public static function excerpt( $post, $words = 22 ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return '';
		}
		$text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
		$text = excerpt_remove_blocks( $text );
		$text = strip_shortcodes( $text );
		$text = wp_strip_all_tags( $text, true );
		$text = html_entity_decode( $text, ENT_QUOTES, get_bloginfo( 'charset' ) );
		return trim( wp_trim_words( $text, max( 1, (int) $words ), '…' ) );
	}

	/**
	 * Page views of a post. Uses Laghavi Performance Insight when it is active; add-ons change it with
	 * the "matam_post_views" filter.
	 *
	 * @param int|WP_Post $post Post.
	 * @return int
	 */
	public static function views( $post ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return 0;
		}
		$views = 0;
		if ( defined( 'LGPI_VERSION' ) ) {
			$cached = wp_cache_get( 'views_' . $post->ID, 'matam' );
			if ( false !== $cached ) {
				$views = (int) $cached;
			} else {
				global $wpdb;
				$views = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(views) FROM %i WHERE obj_type = %s AND obj_id = %d', $wpdb->prefix . 'lgpi_daily', substr( $post->post_type, 0, 20 ), $post->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Read-only count from Laghavi Performance Insight's table; cached below.
				wp_cache_set( 'views_' . $post->ID, $views, 'matam', HOUR_IN_SECONDS );
			}
		}
		/**
		 * Page views of a post.
		 *
		 * @param int     $views Views.
		 * @param WP_Post $post  Post.
		 */
		return (int) apply_filters( 'matam_post_views', $views, $post );
	}

	/**
	 * Read-more text of a design.
	 *
	 * @param array $design Design.
	 * @return string
	 */
	public static function read_more_text( $design ) {
		$text = isset( $design['read_more_text'] ) ? trim( (string) $design['read_more_text'] ) : '';
		if ( '' === $text ) {
			$text = __( 'Read more', 'matam-blog-manager' );
		}
		return (string) apply_filters( 'matam_string', $text, 'read_more_text' );
	}

	/**
	 * "3 comments".
	 *
	 * @param int $count Count.
	 * @return string
	 */
	public static function comments_text( $count ) {
		if ( ! $count ) {
			return __( 'No comments yet', 'matam-blog-manager' );
		}
		/* translators: %s: number of comments */
		return sprintf( _n( '%s comment', '%s comments', $count, 'matam-blog-manager' ), number_format_i18n( $count ) );
	}

	/**
	 * The category-like taxonomy of a post type ('category' for posts, the first hierarchical one otherwise).
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function category_taxonomy( $post ) {
		if ( is_object_in_taxonomy( $post->post_type, 'category' ) ) {
			return 'category';
		}
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
			if ( $tax->hierarchical && $tax->public ) {
				return $tax->name;
			}
		}
		return '';
	}

	/**
	 * A colour for a term: its own (term meta "_mtbp_color" or "_matam_color") or one picked from a calm palette.
	 *
	 * @param WP_Term $term Term.
	 * @return string Hex colour.
	 */
	public static function term_color( $term ) {
		foreach ( array( '_mtbp_color', '_matam_color' ) as $key ) {
			$own = sanitize_hex_color( (string) get_term_meta( $term->term_id, $key, true ) );
			if ( $own ) {
				return $own;
			}
		}
		$palette = array( '#4f46e5', '#0891b2', '#059669', '#d97706', '#db2777', '#7c3aed', '#2563eb', '#dc2626', '#0d9488', '#9333ea' );
		return (string) apply_filters( 'matam_term_color', $palette[ abs( crc32( $term->slug ) ) % count( $palette ) ], $term );
	}

	/**
	 * Small inline SVG icon (decorative).
	 *
	 * @param string $name comment, clock, user, calendar.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'comment'  => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.9A8 8 0 1 1 21 12z"/>',
			'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg class="matam-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}
}
