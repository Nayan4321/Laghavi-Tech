<?php
/**
 * Pro card elements, meta items, design controls for every design setting, and saved designs.
 *
 * Saved designs live in the "lkbp_designs" option: id => array( name, scope (archive|single), design ).
 * A saved design can be picked per layout (option "lkbp_design_map": scope => layout => id), per category,
 * tag or author (LKBP_Archives) and per conditional rule (LKBP_Conditions).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elements.
 */
class LKBP_Elements {

	const OPTION = 'lkbp_designs';
	const MAP    = 'lkbp_design_map';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'lekhana_card_elements', array( __CLASS__, 'elements' ) );
		add_filter( 'lekhana_meta_items', array( __CLASS__, 'meta_items' ) );
		add_filter( 'lekhana_design', array( __CLASS__, 'design_for_layout' ), 5, 4 );
		add_action( 'lekhana_layout_controls', array( __CLASS__, 'controls' ), 10, 3 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ), 20 );
	}

	/* ---------------------------------------------------------------------
	 * Card elements and meta items.
	 * ------------------------------------------------------------------- */

	/**
	 * Add Pro card elements.
	 *
	 * @param array $list Elements.
	 * @return array
	 */
	public static function elements( $list ) {
		$list['author']        = array( __( 'Author (photo and name)', 'lekhana-blogger-pro' ), array( __CLASS__, 'el_author' ) );
		$list['date']          = array( __( 'Date', 'lekhana-blogger-pro' ), array( __CLASS__, 'el_date' ) );
		$list['reading_time']  = array( __( 'Reading time', 'lekhana-blogger-pro' ), array( __CLASS__, 'el_reading_time' ) );
		$list['views']         = array( __( 'Views', 'lekhana-blogger-pro' ), array( __CLASS__, 'el_views' ) );
		$list['share']         = array( __( 'Share buttons', 'lekhana-blogger-pro' ), array( __CLASS__, 'el_share' ) );
		$list['number']        = array( __( 'Number (ranking)', 'lekhana-blogger-pro' ), array( __CLASS__, 'el_number' ) );
		$list['custom_fields'] = array( __( 'Custom fields', 'lekhana-blogger-pro' ), array( __CLASS__, 'el_custom_fields' ) );
		if ( ! isset( $list['comments'] ) ) {
			$list['comments'] = array( __( 'Comments count', 'lekhana-blogger-pro' ), array( __CLASS__, 'el_comments' ) );
		}
		return $list;
	}

	/**
	 * Add Pro meta items.
	 *
	 * @param array $list Items.
	 * @return array
	 */
	public static function meta_items( $list ) {
		$list['author_photo']  = array( __( 'Author with photo', 'lekhana-blogger-pro' ), array( __CLASS__, 'meta_author_photo' ) );
		$list['views']         = array( __( 'Views', 'lekhana-blogger-pro' ), array( __CLASS__, 'meta_views' ) );
		$list['modified']      = array( __( 'Last updated', 'lekhana-blogger-pro' ), array( __CLASS__, 'meta_modified' ) );
		$list['category']      = array( __( 'Main category', 'lekhana-blogger-pro' ), array( __CLASS__, 'meta_category' ) );
		$list['words']         = array( __( 'Word count', 'lekhana-blogger-pro' ), array( __CLASS__, 'meta_words' ) );
		$list['custom_fields'] = array( __( 'Custom fields', 'lekhana-blogger-pro' ), array( __CLASS__, 'meta_custom_fields' ) );
		return $list;
	}

	/**
	 * Small inline SVG icons.
	 *
	 * @param string $name Icon.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'comment'  => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.9A8 8 0 1 1 21 12z"/>',
			'share'    => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/>',
			'link'     => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
			'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg class="lkbp-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Brand icons for share buttons (simple filled shapes).
	 *
	 * @param string $net Network.
	 * @return string
	 */
	public static function brand_icon( $net ) {
		$paths = array(
			'facebook'  => '<path d="M14 8h3V4h-3c-2.8 0-4.5 1.8-4.5 4.6V11H7v4h2.5v9h4v-9h3l.5-4h-3.5V8.8c0-.5.3-.8.5-.8z"/>',
			'x'         => '<path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.3L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5z"/>',
			'linkedin'  => '<path d="M4.5 3.5a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM3 9h3v12H3zM9 9h2.9v1.7h.1c.4-.8 1.4-1.9 3.2-1.9 3.4 0 4 2.2 4 5.1V21h-3v-6.2c0-1.5 0-3.3-2-3.3s-2.3 1.6-2.3 3.2V21H9z"/>',
			'whatsapp'  => '<path d="M12 2.2A9.8 9.8 0 0 0 3.6 17l-1.4 5 5.1-1.3A9.8 9.8 0 1 0 12 2.2zm0 17.9a8.1 8.1 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.1 8.1 0 1 1 12 20.1zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.1 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/>',
			'pinterest' => '<path d="M12 2a10 10 0 0 0-3.6 19.3c-.1-.8-.2-2 0-2.9l1.3-5.4s-.3-.7-.3-1.6c0-1.5.9-2.7 2-2.7.9 0 1.4.7 1.4 1.5 0 .9-.6 2.3-.9 3.6-.3 1.1.5 2 1.6 2 1.9 0 3.4-2 3.4-5 0-2.6-1.9-4.4-4.5-4.4a4.7 4.7 0 0 0-4.9 4.7c0 .9.4 1.9.8 2.5l.1.4-.3 1.2c0 .2-.2.3-.4.2-1.4-.7-2.3-2.7-2.3-4.4 0-3.6 2.6-6.9 7.5-6.9 3.9 0 7 2.8 7 6.6 0 3.9-2.5 7.1-5.9 7.1-1.2 0-2.2-.6-2.6-1.3l-.7 2.7c-.3 1-1 2.2-1.4 2.9A10 10 0 1 0 12 2z"/>',
			'reddit'    => '<path d="M22 12.1a2.2 2.2 0 0 0-3.7-1.6 10.8 10.8 0 0 0-5.8-1.8l1-4.6 3.2.7a1.6 1.6 0 1 0 .2-1l-3.6-.8a.5.5 0 0 0-.6.4l-1.1 5.3a10.8 10.8 0 0 0-5.9 1.8 2.2 2.2 0 1 0-2.4 3.6v.6c0 3.3 3.8 5.9 8.6 5.9s8.6-2.6 8.6-5.9v-.6a2.2 2.2 0 0 0 1.5-2zM7.6 13.6a1.6 1.6 0 1 1 3.2 0 1.6 1.6 0 0 1-3.2 0zm8.9 4.2a5.6 5.6 0 0 1-4.5 1.4 5.6 5.6 0 0 1-4.5-1.4.4.4 0 0 1 .6-.6 4.8 4.8 0 0 0 3.9 1.1 4.8 4.8 0 0 0 3.9-1.1.4.4 0 0 1 .6.6zm-.3-2.6a1.6 1.6 0 1 1 0-3.2 1.6 1.6 0 0 1 0 3.2z"/>',
			'telegram'  => '<path d="M21.5 3.6L2.9 10.8c-1.3.5-1.2 1.2-.2 1.5l4.8 1.5 1.8 5.6c.2.6.4.8.9.8.4 0 .6-.2.9-.4l2.3-2.2 4.7 3.5c.9.5 1.5.2 1.7-.8l3.1-14.6c.3-1.3-.5-1.8-1.4-1.5zM9.5 14.1l8.9-5.6c.4-.3.8-.1.5.2l-7.6 6.9-.3 3.2z"/>',
		);
		if ( ! isset( $paths[ $net ] ) ) {
			return self::icon( 'email' === $net ? 'mail' : 'link' );
		}
		return '<svg class="lkbp-icon" viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true" focusable="false">' . $paths[ $net ] . '</svg>';
	}

	/**
	 * Share networks: key => [label, url pattern with {url} and {title}].
	 *
	 * @return array
	 */
	public static function networks() {
		return (array) apply_filters(
			'lkbp_share_networks',
			array(
				'facebook'  => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u={url}' ),
				'x'         => array( 'X', 'https://x.com/intent/post?url={url}&text={title}' ),
				'linkedin'  => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url={url}' ),
				'whatsapp'  => array( 'WhatsApp', 'https://wa.me/?text={title}%20{url}' ),
				'pinterest' => array( 'Pinterest', 'https://pinterest.com/pin/create/button/?url={url}&description={title}' ),
				'reddit'    => array( 'Reddit', 'https://www.reddit.com/submit?url={url}&title={title}' ),
				'telegram'  => array( 'Telegram', 'https://t.me/share/url?url={url}&text={title}' ),
				'email'     => array( __( 'Email', 'lekhana-blogger-pro' ), 'mailto:?subject={title}&body={url}' ),
				'copy'      => array( __( 'Copy link', 'lekhana-blogger-pro' ), '' ),
			)
		);
	}

	/**
	 * Share buttons for a post (used by the card element and by the article share part).
	 *
	 * @param WP_Post $post    Post.
	 * @param array   $design  Design.
	 * @param string  $variant Extra class (card, article, floating).
	 * @return string
	 */
	public static function share_html( $post, $design, $variant = 'card' ) {
		$nets  = self::networks();
		$url   = get_permalink( $post );
		$title = wp_strip_all_tags( get_the_title( $post ) );
		$out   = '';
		foreach ( (array) $design['share_networks'] as $net ) {
			if ( ! isset( $nets[ $net ] ) ) {
				continue;
			}
			/* translators: %s: network name, e.g. Facebook */
			$label = 'copy' === $net ? $nets[ $net ][0] : sprintf( __( 'Share on %s', 'lekhana-blogger-pro' ), $nets[ $net ][0] );
			if ( 'copy' === $net ) {
				$out .= '<button type="button" class="lkbp-share__btn lkbp-share__btn--copy" data-lkbp-copy="' . esc_url( $url ) . '" data-done="' . esc_attr__( 'Link copied', 'lekhana-blogger-pro' ) . '" title="' . esc_attr( $label ) . '"><span class="lkbp-share__icon">' . self::icon( 'link' ) . '</span><span class="lkbp-share__label">' . esc_html( $label ) . '</span></button>';
				continue;
			}
			$href = str_replace( array( '{url}', '{title}' ), array( rawurlencode( $url ), rawurlencode( $title ) ), $nets[ $net ][1] );
			$out .= '<a class="lkbp-share__btn lkbp-share__btn--' . esc_attr( $net ) . '" href="' . esc_url( $href, array( 'https', 'http', 'mailto' ) ) . '" target="_blank" rel="noopener noreferrer nofollow" title="' . esc_attr( $label ) . '"><span class="lkbp-share__icon">' . self::brand_icon( $net ) . '</span><span class="lkbp-share__label">' . esc_html( $nets[ $net ][0] ) . '</span><span class="lekhana-sr"> ' . esc_html__( '(opens in a new tab)', 'lekhana-blogger-pro' ) . '</span></a>';
		}
		if ( '' === $out ) {
			return '';
		}
		return '<div class="lkbp-share lkbp-share--' . esc_attr( $variant ) . '" role="group" aria-label="' . esc_attr__( 'Share this article', 'lekhana-blogger-pro' ) . '">' . $out . '</div>';
	}

	/**
	 * Author profile bits (photo url, job title, social links) – from Blogger Pro's author profiles when present.
	 *
	 * @param int $user_id User.
	 * @param int $size    Photo size.
	 * @return array photo, job, social, bio, name, url
	 */
	public static function author( $user_id, $size = 96 ) {
		$user_id = (int) $user_id;
		$p       = array();
		if ( class_exists( 'LKBP_Authors' ) && method_exists( 'LKBP_Authors', 'profile' ) ) {
			$p = (array) LKBP_Authors::profile( $user_id );
		}
		$photo = isset( $p['photo'] ) ? (string) $p['photo'] : '';
		if ( '' === $photo ) {
			$att   = (int) get_user_meta( $user_id, '_lkbp_photo', true );
			$photo = $att ? (string) wp_get_attachment_image_url( $att, array( $size, $size ) ) : '';
		}
		if ( '' === $photo ) {
			$photo = (string) get_avatar_url( $user_id, array( 'size' => $size * 2 ) );
		}
		$social = isset( $p['social'] ) ? (array) $p['social'] : (array) get_user_meta( $user_id, '_lkbp_social', true );
		return array(
			'name'   => (string) get_the_author_meta( 'display_name', $user_id ),
			'url'    => get_author_posts_url( $user_id ),
			'photo'  => $photo,
			'job'    => isset( $p['job'] ) ? (string) $p['job'] : (string) get_user_meta( $user_id, '_lkbp_job', true ),
			'bio'    => isset( $p['bio'] ) && '' !== (string) $p['bio'] ? (string) $p['bio'] : (string) get_the_author_meta( 'description', $user_id ),
			'social' => array_filter( array_map( 'strval', $social ) ),
		);
	}

	/**
	 * The authors of a post (main author plus co-authors from Blogger Pro).
	 *
	 * @param WP_Post $post Post.
	 * @return int[]
	 */
	public static function post_authors( $post ) {
		$ids = array( (int) $post->post_author );
		$co  = get_post_meta( $post->ID, '_lkbp_coauthors', true );
		if ( is_array( $co ) ) {
			$ids = array_merge( $ids, array_map( 'intval', $co ) );
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Element: author photo and name.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_author( $post, $design ) {
		$out = '';
		foreach ( array_slice( self::post_authors( $post ), 0, 3 ) as $uid ) {
			$a = self::author( $uid, 40 );
			if ( '' === $a['name'] ) {
				continue;
			}
			$out .= '<a class="lkbp-author" href="' . esc_url( $a['url'] ) . '"><img class="lkbp-author__photo" src="' . esc_url( $a['photo'] ) . '" alt="" width="32" height="32" loading="lazy" decoding="async" /><span class="lkbp-author__text"><span class="lkbp-author__name">' . esc_html( $a['name'] ) . '</span>' . ( '' !== $a['job'] ? '<span class="lkbp-author__job">' . esc_html( $a['job'] ) . '</span>' : '' ) . '</span></a>';
		}
		return '' === $out ? '' : '<div class="lkbp-el lkbp-el--author">' . $out . '</div>';
	}

	/**
	 * Element: date.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_date( $post, $design ) {
		return '<div class="lkbp-el lkbp-el--date">' . self::icon( 'calendar' ) . Lekhana_Cards::meta_date( $post, $design ) . '</div>';
	}

	/**
	 * Element: reading time.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function el_reading_time( $post ) {
		return '<div class="lkbp-el lkbp-el--reading">' . self::icon( 'clock' ) . '<span>' . Lekhana_Cards::meta_reading_time( $post ) . '</span></div>';
	}

	/**
	 * "1,234 views".
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function views_text( $post ) {
		$n = Lekhana_Cards::views( $post );
		/* translators: %s: number of views */
		return sprintf( _n( '%s view', '%s views', $n, 'lekhana-blogger-pro' ), number_format_i18n( $n ) );
	}

	/**
	 * Element: views.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function el_views( $post ) {
		return '<div class="lkbp-el lkbp-el--views">' . self::icon( 'eye' ) . '<span data-lkbp-views="' . (int) $post->ID . '">' . esc_html( self::views_text( $post ) ) . '</span></div>';
	}

	/**
	 * Element: share buttons.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_share( $post, $design ) {
		$html = self::share_html( $post, $design, 'card' );
		return '' === $html ? '' : '<div class="lkbp-el lkbp-el--share">' . $html . '</div>';
	}

	/**
	 * Element: number (position in the list, continues across pages).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @param int     $index  Position.
	 * @return string
	 */
	public static function el_number( $post, $design, $index = 0 ) {
		$offset = isset( $design['_offset'] ) ? (int) $design['_offset'] : 0;
		$n      = $offset + (int) $index + 1;
		return '<div class="lkbp-el lkbp-el--number" aria-hidden="true"><span>' . esc_html( str_pad( (string) $n, 2, '0', STR_PAD_LEFT ) ) . '</span></div>';
	}

	/**
	 * Custom fields of a design: "key" or "key|Label" entries => [label, value] pairs with a value.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return array
	 */
	public static function field_values( $post, $design ) {
		$out = array();
		foreach ( (array) $design['custom_fields'] as $entry ) {
			$parts = array_map( 'trim', explode( '|', (string) $entry, 2 ) );
			$key   = $parts[0];
			if ( '' === $key || is_protected_meta( $key, 'post' ) && 0 !== strpos( $key, '_lkbp_' ) ) {
				continue;
			}
			$val = get_post_meta( $post->ID, $key, true );
			if ( is_array( $val ) ) {
				$val = implode( ', ', array_filter( array_map( 'strval', array_filter( $val, 'is_scalar' ) ) ) );
			}
			if ( ! is_scalar( $val ) || '' === trim( (string) $val ) ) {
				continue;
			}
			$label = isset( $parts[1] ) && '' !== $parts[1] ? $parts[1] : ucwords( str_replace( array( '_', '-' ), ' ', ltrim( $key, '_' ) ) );
			$out[] = array( (string) apply_filters( 'lekhana_string', $label, 'field_' . $key ), (string) $val );
		}
		return $out;
	}

	/**
	 * Element: custom fields.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function el_custom_fields( $post, $design ) {
		$rows = self::field_values( $post, $design );
		if ( ! $rows ) {
			return '';
		}
		$out = '';
		foreach ( $rows as $r ) {
			$out .= '<div class="lkbp-fields__row"><dt>' . esc_html( $r[0] ) . '</dt><dd>' . esc_html( $r[1] ) . '</dd></div>';
		}
		return '<dl class="lkbp-el lkbp-el--fields lkbp-fields">' . $out . '</dl>';
	}

	/**
	 * Element: comments count (only when the free plugin has none).
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function el_comments( $post ) {
		$count = (int) get_comments_number( $post );
		return '<div class="lkbp-el lkbp-el--comments">' . self::icon( 'comment' ) . '<a href="' . esc_url( get_comments_link( $post ) ) . '">' . esc_html( Lekhana_Cards::comments_text( $count ) ) . '</a></div>';
	}

	/**
	 * Meta: author with photo.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function meta_author_photo( $post ) {
		$out = array();
		foreach ( array_slice( self::post_authors( $post ), 0, 3 ) as $uid ) {
			$a = self::author( $uid, 28 );
			if ( '' !== $a['name'] ) {
				$out[] = '<a class="lkbp-meta-author" href="' . esc_url( $a['url'] ) . '"><img src="' . esc_url( $a['photo'] ) . '" alt="" width="22" height="22" loading="lazy" decoding="async" />' . esc_html( $a['name'] ) . '</a>';
			}
		}
		return implode( '<span class="lkbp-and">&amp;</span>', $out );
	}

	/**
	 * Meta: views.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function meta_views( $post ) {
		return '<span data-lkbp-views="' . (int) $post->ID . '">' . esc_html( self::views_text( $post ) ) . '</span>';
	}

	/**
	 * Meta: last updated (only when it differs from the publish day).
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function meta_modified( $post ) {
		if ( get_the_modified_date( 'Y-m-d', $post ) === get_the_date( 'Y-m-d', $post ) ) {
			return '';
		}
		/* translators: %s: date */
		return '<time datetime="' . esc_attr( get_the_modified_date( DATE_W3C, $post ) ) . '">' . esc_html( sprintf( __( 'Updated %s', 'lekhana-blogger-pro' ), get_the_modified_date( '', $post ) ) ) . '</time>';
	}

	/**
	 * Meta: first category.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function meta_category( $post ) {
		$tax = Lekhana_Cards::category_taxonomy( $post );
		if ( '' === $tax ) {
			return '';
		}
		$terms = get_the_terms( $post, $tax );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$link = get_term_link( $terms[0] );
		return '<a href="' . esc_url( is_wp_error( $link ) ? '' : $link ) . '">' . esc_html( $terms[0]->name ) . '</a>';
	}

	/**
	 * Meta: word count.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function meta_words( $post ) {
		$n = (int) preg_match_all( '/[\p{L}\p{N}\'’-]+/u', wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );
		/* translators: %s: number of words */
		return esc_html( sprintf( _n( '%s word', '%s words', $n, 'lekhana-blogger-pro' ), number_format_i18n( $n ) ) );
	}

	/**
	 * Meta: custom fields as "Label: value".
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function meta_custom_fields( $post, $design ) {
		$out = array();
		foreach ( self::field_values( $post, $design ) as $r ) {
			$out[] = esc_html( $r[0] . ': ' . $r[1] );
		}
		return implode( ' · ', $out );
	}

	/* ---------------------------------------------------------------------
	 * Saved designs.
	 * ------------------------------------------------------------------- */

	/**
	 * All saved designs.
	 *
	 * @param string $scope Only this scope ('' = all).
	 * @return array id => array( name, scope, design )
	 */
	public static function designs( $scope = '' ) {
		$all = get_option( self::OPTION, array() );
		$all = is_array( $all ) ? $all : array();
		if ( '' !== $scope ) {
			$all = array_filter(
				$all,
				static function ( $d ) use ( $scope ) {
					return isset( $d['scope'] ) && $d['scope'] === $scope;
				}
			);
		}
		return $all;
	}

	/**
	 * One saved design (full design array) or null.
	 *
	 * @param string $id Id.
	 * @return array|null
	 */
	public static function design( $id ) {
		$all = self::designs();
		return isset( $all[ $id ]['design'] ) && is_array( $all[ $id ]['design'] ) ? wp_parse_args( $all[ $id ]['design'], Lekhana_Design::defaults() ) : null;
	}

	/**
	 * Saved design chosen for a layout.
	 *
	 * @param array  $design  Design.
	 * @param string $scope   archive or single.
	 * @param string $layout  Layout.
	 * @param array  $context Context.
	 * @return array
	 */
	public static function design_for_layout( $design, $scope, $layout, $context ) {
		$map = get_option( self::MAP, array() );
		$id  = is_array( $map ) && isset( $map[ $scope ][ $layout ] ) ? (string) $map[ $scope ][ $layout ] : '';
		if ( '' !== $id ) {
			$saved = self::design( $id );
			if ( $saved ) {
				return array_merge( (array) $design, $saved );
			}
		}
		return $design;
	}

	/**
	 * REST routes for saved designs.
	 */
	public static function routes() {
		$can = static function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route(
			'lkbp/v1',
			'/designs',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_list' ),
					'permission_callback' => $can,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_save' ),
					'permission_callback' => $can,
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/designs/(?P<id>[a-z0-9_-]+)',
			array(
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_delete' ),
					'permission_callback' => $can,
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/designs/map',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_map' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * List for the screen.
	 *
	 * @return array
	 */
	public static function rest_list() {
		$out = array();
		foreach ( self::designs() as $id => $d ) {
			$out[] = array(
				'id'     => $id,
				'name'   => $d['name'],
				'scope'  => $d['scope'],
				'design' => wp_parse_args( (array) $d['design'], Lekhana_Design::defaults() ),
			);
		}
		$map = get_option( self::MAP, array() );
		return array(
			'designs' => $out,
			'map'     => is_array( $map ) ? $map : array(),
		);
	}

	/**
	 * Save (create or update) a design.
	 *
	 * @param WP_REST_Request $req Request: id (optional), name, scope, design.
	 * @return array|WP_Error
	 */
	public static function rest_save( $req ) {
		$name = sanitize_text_field( (string) $req->get_param( 'name' ) );
		if ( '' === $name ) {
			return new WP_Error( 'lkbp_name', __( 'Please give the design a name.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		$scope = 'single' === $req->get_param( 'scope' ) ? 'single' : 'archive';
		$id    = sanitize_key( (string) $req->get_param( 'id' ) );
		$all   = self::designs();
		if ( '' === $id || ! isset( $all[ $id ] ) ) {
			$id = 'd' . strtolower( wp_generate_password( 8, false ) );
		}
		$all[ $id ] = array(
			'name'   => $name,
			'scope'  => $scope,
			'design' => Lekhana_Design::sanitize( (array) $req->get_param( 'design' ) ),
		);
		update_option( self::OPTION, $all, false );
		return array_merge( array( 'saved' => $id ), self::rest_list() );
	}

	/**
	 * Delete a design (and every place it was picked).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_delete( $req ) {
		$id  = sanitize_key( (string) $req['id'] );
		$all = self::designs();
		unset( $all[ $id ] );
		update_option( self::OPTION, $all, false );
		$map = get_option( self::MAP, array() );
		if ( is_array( $map ) ) {
			foreach ( $map as $scope => $layouts ) {
				foreach ( (array) $layouts as $layout => $d ) {
					if ( $d === $id ) {
						unset( $map[ $scope ][ $layout ] );
					}
				}
			}
			update_option( self::MAP, $map, false );
		}
		return self::rest_list();
	}

	/**
	 * Pick a saved design for a layout.
	 *
	 * @param WP_REST_Request $req Request: scope, layout, id ('' = none).
	 * @return array
	 */
	public static function rest_map( $req ) {
		$scope  = 'single' === $req->get_param( 'scope' ) ? 'single' : 'archive';
		$layout = sanitize_key( (string) $req->get_param( 'layout' ) );
		$id     = sanitize_key( (string) $req->get_param( 'id' ) );
		$map    = get_option( self::MAP, array() );
		$map    = is_array( $map ) ? $map : array();
		if ( '' === $id || ! isset( self::designs()[ $id ] ) ) {
			unset( $map[ $scope ][ $layout ] );
		} elseif ( Lekhana_Layouts::exists( $layout, $scope ) ) {
			$map[ $scope ][ $layout ] = $id;
		}
		update_option( self::MAP, $map, false );
		return self::rest_list();
	}

	/* ---------------------------------------------------------------------
	 * Controls on the Layouts screen.
	 * ------------------------------------------------------------------- */

	/**
	 * Font choices: system stacks and the fonts the theme registers.
	 *
	 * @return array value => label
	 */
	public static function fonts() {
		$fonts = array(
			'inherit'                                                                             => __( 'Same as your theme', 'lekhana-blogger-pro' ),
			'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif'   => __( 'System sans-serif', 'lekhana-blogger-pro' ),
			'"Seravek", "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", sans-serif'             => __( 'Humanist sans-serif', 'lekhana-blogger-pro' ),
			'Avenir, Montserrat, Corbel, "URW Gothic", sans-serif'                                => __( 'Geometric sans-serif', 'lekhana-blogger-pro' ),
			'Inter, Roboto, "Helvetica Neue", "Arial Nova", "Nimbus Sans", Arial, sans-serif'     => __( 'Neo-grotesque', 'lekhana-blogger-pro' ),
			'Charter, "Bitstream Charter", "Sitka Text", Cambria, serif'                          => __( 'Transitional serif', 'lekhana-blogger-pro' ),
			'"Iowan Old Style", "Palatino Linotype", "URW Palladio L", P052, serif'                => __( 'Old-style serif', 'lekhana-blogger-pro' ),
			'Georgia, "Times New Roman", Times, serif'                                             => __( 'Classic serif (Georgia)', 'lekhana-blogger-pro' ),
			'Rockwell, "Rockwell Nova", "Roboto Slab", "DejaVu Serif", "Sitka Small", serif'      => __( 'Slab serif', 'lekhana-blogger-pro' ),
			'ui-monospace, "Cascadia Code", "Source Code Pro", Menlo, Consolas, monospace'        => __( 'Monospace', 'lekhana-blogger-pro' ),
		);
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$theme = wp_get_global_settings( array( 'typography', 'fontFamilies' ) );
			foreach ( array( 'custom', 'theme', 'default' ) as $origin ) {
				if ( empty( $theme[ $origin ] ) || ! is_array( $theme[ $origin ] ) ) {
					continue;
				}
				foreach ( $theme[ $origin ] as $f ) {
					if ( ! empty( $f['fontFamily'] ) ) {
						$value = trim( preg_replace( '/[^a-zA-Z0-9 ,\'"\-]/', '', (string) $f['fontFamily'] ) );
						if ( '' !== $value && ! isset( $fonts[ $value ] ) ) {
							/* translators: %s: font name from the theme */
							$fonts[ $value ] = sprintf( __( 'Theme: %s', 'lekhana-blogger-pro' ), isset( $f['name'] ) ? $f['name'] : $value );
						}
					}
				}
			}
		}
		return (array) apply_filters( 'lkbp_fonts', $fonts );
	}

	/**
	 * Print the Pro controls (hooked to "lekhana_layout_controls"): every design setting the free screen
	 * does not show, plus the saved designs.
	 *
	 * @param string $scope  archive or single.
	 * @param array  $design Design being edited.
	 * @param array  $free   Keys the free screen already shows.
	 */
	public static function controls( $scope = 'archive', $design = array(), $free = array() ) {
		if ( ! class_exists( 'Lekhana_Layout_Admin' ) || ! method_exists( 'Lekhana_Layout_Admin', 'number' ) ) {
			return;
		}
		$d     = wp_parse_args( (array) $design, Lekhana_Design::defaults() );
		$free  = (array) $free;
		$show  = static function ( $key ) use ( $free ) {
			return ! in_array( $key, $free, true ) && array_key_exists( $key, Lekhana_Design::schema() );
		};
		$fonts = self::fonts();
		foreach ( array( 'font_family', 'heading_font' ) as $fk ) {
			if ( ! isset( $fonts[ $d[ $fk ] ] ) ) {
				$fonts[ $d[ $fk ] ] = $d[ $fk ];
			}
		}
		echo '<details class="lekhana-card lekhana-lay__group lkbp-ctl"><summary>' . esc_html__( 'Page and fonts', 'lekhana-blogger-pro' ) . ' <span class="lekhana-badge lekhana-badge--pro">Pro</span></summary><div class="lekhana-lay__fields">';
		if ( $show( 'single_header' ) && 'single' === $scope ) {
			Lekhana_Layout_Admin::select(
				$d,
				'single_header',
				__( 'Article header', 'lekhana-blogger-pro' ),
				array(
					'standard' => __( 'Standard', 'lekhana-blogger-pro' ),
					'magazine' => __( 'Magazine (large title, byline and share in one row)', 'lekhana-blogger-pro' ),
					'author'   => __( 'Author profile first', 'lekhana-blogger-pro' ),
					'minimal'  => __( 'Minimal typography', 'lekhana-blogger-pro' ),
				)
			);
		}
		foreach (
			array(
				'container_width' => array( __( 'Page width', 'lekhana-blogger-pro' ), 600, 1920 ),
				'content_width'   => array( __( 'Text width', 'lekhana-blogger-pro' ), 480, 1200 ),
				'sidebar_width'   => array( __( 'Sidebar width', 'lekhana-blogger-pro' ), 200, 480 ),
				'section_margin'  => array( __( 'Space between sections', 'lekhana-blogger-pro' ), 0, 160 ),
			) as $key => $c
		) {
			if ( $show( $key ) ) {
				Lekhana_Layout_Admin::number( $d, $key, $c[0], $c[1], $c[2] );
			}
		}
		if ( $show( 'page_bg' ) ) {
			Lekhana_Layout_Admin::color( $d, 'page_bg', __( 'Background of the list or article', 'lekhana-blogger-pro' ) );
		}
		if ( $show( 'font_family' ) ) {
			Lekhana_Layout_Admin::select( $d, 'font_family', __( 'Text font', 'lekhana-blogger-pro' ), $fonts );
		}
		if ( $show( 'heading_font' ) ) {
			Lekhana_Layout_Admin::select( $d, 'heading_font', __( 'Title font', 'lekhana-blogger-pro' ), $fonts );
		}
		if ( $show( 'title_weight' ) ) {
			Lekhana_Layout_Admin::select(
				$d,
				'title_weight',
				__( 'Title weight', 'lekhana-blogger-pro' ),
				array(
					'400' => __( 'Regular', 'lekhana-blogger-pro' ),
					'500' => __( 'Medium', 'lekhana-blogger-pro' ),
					'600' => __( 'Semi-bold', 'lekhana-blogger-pro' ),
					'700' => __( 'Bold', 'lekhana-blogger-pro' ),
					'800' => __( 'Extra bold', 'lekhana-blogger-pro' ),
					'900' => __( 'Black', 'lekhana-blogger-pro' ),
				)
			);
		}
		if ( $show( 'text_size' ) ) {
			Lekhana_Layout_Admin::number( $d, 'text_size', __( 'Text size', 'lekhana-blogger-pro' ), 12, 24 );
		}
		if ( $show( 'meta_size' ) ) {
			Lekhana_Layout_Admin::number( $d, 'meta_size', __( 'Small text size (date, author)', 'lekhana-blogger-pro' ), 10, 18 );
		}
		if ( $show( 'heading_style' ) ) {
			Lekhana_Layout_Admin::select(
				$d,
				'heading_style',
				__( 'Section headings', 'lekhana-blogger-pro' ),
				array(
					'plain'     => __( 'Plain', 'lekhana-blogger-pro' ),
					'underline' => __( 'Underlined', 'lekhana-blogger-pro' ),
					'bar'       => __( 'Coloured bar', 'lekhana-blogger-pro' ),
					'uppercase' => __( 'Small capitals', 'lekhana-blogger-pro' ),
				)
			);
		}
		if ( $show( 'image_size' ) ) {
			$sizes = array();
			foreach ( get_intermediate_image_sizes() as $size ) {
				$sizes[ $size ] = ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
			}
			$sizes['full'] = __( 'Original size', 'lekhana-blogger-pro' );
			Lekhana_Layout_Admin::select( $d, 'image_size', __( 'Image file size', 'lekhana-blogger-pro' ), $sizes );
		}
		echo '</div></details>';

		if ( $show( 'share_networks' ) || $show( 'custom_fields' ) ) {
			echo '<details class="lekhana-card lekhana-lay__group lkbp-ctl"><summary>' . esc_html__( 'Share buttons and custom fields', 'lekhana-blogger-pro' ) . ' <span class="lekhana-badge lekhana-badge--pro">Pro</span></summary><div class="lekhana-lay__fields">';
			if ( $show( 'share_networks' ) ) {
				$nets = array();
				foreach ( self::networks() as $k => $n ) {
					$nets[ $k ] = $n[0];
				}
				Lekhana_Layout_Admin::checklist( $d, 'share_networks', __( 'Share buttons (shown when "Share buttons" is on)', 'lekhana-blogger-pro' ), $nets );
			}
			if ( $show( 'custom_fields' ) ) {
				$rows = array_values( (array) $d['custom_fields'] );
				$rows = array_pad( $rows, max( 3, count( $rows ) + 1 ), '' );
				echo '<div class="lekhana-lay__f lkbp-ctl__fields"><span class="lekhana-lay__label">' . esc_html__( 'Custom fields to show', 'lekhana-blogger-pro' ) . '</span>';
				echo '<input type="hidden" name="design[custom_fields][]" value="" />';
				foreach ( $rows as $i => $row ) {
					/* translators: %d: row number */
					echo '<input type="text" class="regular-text" list="lkbp-field-keys" name="design[custom_fields][]" value="' . esc_attr( $row ) . '" placeholder="' . esc_attr__( 'field_name|Label', 'lekhana-blogger-pro' ) . '" aria-label="' . esc_attr( sprintf( __( 'Custom field %d', 'lekhana-blogger-pro' ), $i + 1 ) ) . '" />';
				}
				echo '<datalist id="lkbp-field-keys">';
				foreach ( self::field_keys() as $fk ) {
					echo '<option value="' . esc_attr( $fk ) . '"></option>';
				}
				echo '</datalist>';
				echo '<p class="lekhana-help">' . esc_html__( 'One field per box: the field name, then optionally | and the label to show. Turn on "Custom fields" in the card parts or meta items.', 'lekhana-blogger-pro' ) . '</p></div>';
			}
			echo '</div></details>';
		}

		if ( $show( 'breakpoint_tablet' ) || $show( 'breakpoint_mobile' ) ) {
			echo '<details class="lekhana-card lekhana-lay__group lkbp-ctl"><summary>' . esc_html__( 'Screen sizes', 'lekhana-blogger-pro' ) . ' <span class="lekhana-badge lekhana-badge--pro">Pro</span></summary><div class="lekhana-lay__fields">';
			Lekhana_Layout_Admin::number( $d, 'breakpoint_tablet', __( 'Tablet layout below', 'lekhana-blogger-pro' ), 600, 1400 );
			Lekhana_Layout_Admin::number( $d, 'breakpoint_mobile', __( 'Phone layout below', 'lekhana-blogger-pro' ), 360, 900 );
			echo '<p class="lekhana-help">' . esc_html__( 'Widths where the layout switches to the tablet and phone columns.', 'lekhana-blogger-pro' ) . '</p>';
			echo '</div></details>';
		}

		// Saved designs.
		echo '<details class="lekhana-card lekhana-lay__group lkbp-ctl lkbp-designs" data-scope="' . esc_attr( $scope ) . '"><summary>' . esc_html__( 'Saved designs', 'lekhana-blogger-pro' ) . ' <span class="lekhana-badge lekhana-badge--pro">Pro</span></summary><div class="lekhana-lay__fields">';
		echo '<p class="lekhana-help">' . esc_html__( 'Keep the current settings as a named design, load it later, or give one layout its own design everywhere it appears.', 'lekhana-blogger-pro' ) . '</p>';
		echo '<div class="lkbp-designs__new"><label class="lekhana-sr" for="lkbp-design-name">' . esc_html__( 'Name for this design', 'lekhana-blogger-pro' ) . '</label><input type="text" id="lkbp-design-name" class="regular-text" placeholder="' . esc_attr__( 'For example: Dark magazine', 'lekhana-blogger-pro' ) . '" /> <button type="button" class="button" data-lkbp-design-save>' . esc_html__( 'Save current design', 'lekhana-blogger-pro' ) . '</button></div>';
		echo '<ul class="lkbp-designs__list" data-lkbp-designs aria-live="polite"><li class="lekhana-help">' . esc_html__( 'Loading…', 'lekhana-blogger-pro' ) . '</li></ul>';
		echo '</div></details>';
	}

	/**
	 * Custom field names used on posts (for suggestions).
	 *
	 * @return string[]
	 */
	public static function field_keys() {
		$keys = get_transient( 'lkbp_field_keys' );
		if ( false === $keys ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Cached in a transient.
			$keys = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key NOT LIKE %s ORDER BY meta_key LIMIT 60", $wpdb->esc_like( '_' ) . '%' ) );
			set_transient( 'lkbp_field_keys', $keys, HOUR_IN_SECONDS );
		}
		return array_map( 'strval', (array) $keys );
	}

	/**
	 * Assets for the controls on the Layouts screen.
	 */
	public static function admin_assets() {
		if ( ! Lekhana_Admin::is_screen( array( 'lekhana-layouts' ) ) ) {
			return;
		}
		wp_enqueue_style( 'lkbp-pro-admin', LKBP_URL . 'assets/css/pro-admin.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/pro-admin.css' ) );
		wp_enqueue_script( 'lkbp-pro-designs', LKBP_URL . 'assets/js/pro-designs.js', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/js/pro-designs.js' ), true );
		$layouts = array();
		foreach ( array( 'archive', 'single' ) as $kind ) {
			foreach ( 'archive' === $kind ? Lekhana_Layouts::archive() : Lekhana_Layouts::single() as $k => $l ) {
				if ( 'theme' !== $k ) {
					$layouts[ $kind ][] = array( $k, $l['label'] );
				}
			}
		}
		wp_localize_script(
			'lkbp-pro-designs',
			'lkbpDesigns',
			array(
				'rest'    => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
				'layouts' => $layouts,
				'i18n'    => array(
					'name'     => __( 'Name for this design', 'lekhana-blogger-pro' ),
					'saved'    => __( 'Design saved.', 'lekhana-blogger-pro' ),
					'deleted'  => __( 'Design deleted.', 'lekhana-blogger-pro' ),
					'loaded'   => __( 'Design loaded into the controls. Save the layout settings to use it as your default.', 'lekhana-blogger-pro' ),
					'confirm'  => __( 'Delete this design? Places that use it go back to the default design.', 'lekhana-blogger-pro' ),
					'none'     => __( 'No saved designs yet.', 'lekhana-blogger-pro' ),
					'load'     => __( 'Load', 'lekhana-blogger-pro' ),
					'update'   => __( 'Update', 'lekhana-blogger-pro' ),
					'delete'   => __( 'Delete', 'lekhana-blogger-pro' ),
					'useFor'   => __( 'Use for layout', 'lekhana-blogger-pro' ),
					'noLayout' => __( '— not tied to a layout —', 'lekhana-blogger-pro' ),
					'lists'    => __( 'Lists', 'lekhana-blogger-pro' ),
					'articles' => __( 'Articles', 'lekhana-blogger-pro' ),
					'mapped'   => __( 'Saved. This layout now uses the design everywhere it appears.', 'lekhana-blogger-pro' ),
				),
			)
		);
	}
}
