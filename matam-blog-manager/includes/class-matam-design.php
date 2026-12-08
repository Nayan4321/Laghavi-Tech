<?php
/**
 * Design settings: everything about how a list of posts or an article looks, as one array.
 *
 * The free plugin keeps one design for lists ("archive") and one for articles ("single") in the
 * "matam_designs" option. Matam Blogger Pro adds saved designs, per-category designs and conditional
 * designs through the "matam_design" filter. Templates read values with Matam_Design::current().
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Design.
 */
class Matam_Design {

	const OPTION = 'matam_designs';

	/**
	 * The design being printed (set by the renderer).
	 *
	 * @var array|null
	 */
	private static $current = null;

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Every setting with its default. Types: int, text, color, choice (with "choices"), bool, list.
	 *
	 * @return array key => array( default, type, choices? )
	 */
	public static function schema() {
		return apply_filters(
			'matam_design_schema',
			array(
				// Page.
				'container_width'   => array( 1200, 'int' ),
				'content_width'     => array( 760, 'int' ),
				'sidebar_width'     => array( 320, 'int' ),
				'page_bg'           => array( '', 'color' ),
				'section_margin'    => array( 48, 'int' ),
				// Grid.
				'columns'           => array( 3, 'int' ),
				'columns_tablet'    => array( 2, 'int' ),
				'columns_mobile'    => array( 1, 'int' ),
				'gap'               => array( 28, 'int' ),
				'per_page'          => array( 0, 'int' ), // 0 = Settings › Reading.
				'pagination'        => array( 'numbers', 'choice', array( 'numbers', 'prev_next', 'load_more', 'infinite', 'none' ) ),
				// Cards.
				'card_bg'           => array( '#ffffff', 'color' ),
				'card_padding'      => array( 20, 'int' ),
				'card_shadow'       => array( 'soft', 'choice', array( 'none', 'soft', 'medium', 'strong' ) ),
				'border_width'      => array( 1, 'int' ),
				'border_color'      => array( '#e6e8ee', 'color' ),
				'radius'            => array( 14, 'int' ),
				'hover'             => array( 'lift', 'choice', array( 'none', 'lift', 'zoom', 'shadow', 'tint' ) ),
				// Image.
				'image_ratio'       => array( '16/9', 'choice', array( '16/9', '3/2', '4/3', '1/1', '4/5', '21/9', 'auto' ) ),
				'image_position'    => array( 'top', 'choice', array( 'top', 'left', 'right', 'background', 'none' ) ),
				'image_radius'      => array( 10, 'int' ),
				'image_size'        => array( 'medium_large', 'text' ),
				// Text.
				'font_family'       => array( 'inherit', 'text' ),
				'heading_font'      => array( 'inherit', 'text' ),
				'title_size'        => array( 22, 'int' ),
				'title_weight'      => array( 700, 'int' ),
				'title_align'       => array( 'left', 'choice', array( 'left', 'center', 'right' ) ),
				'text_size'         => array( 16, 'int' ),
				'meta_size'         => array( 13, 'int' ),
				'title_color'       => array( '#111827', 'color' ),
				'text_color'        => array( '#4b5563', 'color' ),
				'meta_color'        => array( '#6b7280', 'color' ),
				'accent_color'      => array( '#4f46e5', 'color' ),
				'heading_style'     => array( 'plain', 'choice', array( 'plain', 'underline', 'bar', 'uppercase' ) ),
				// Parts of a card, in order. Keys from Matam_Cards::elements().
				'elements'          => array( array( 'image', 'categories', 'title', 'meta', 'excerpt', 'read_more' ), 'list' ),
				'meta_items'        => array( array( 'author', 'date', 'reading_time' ), 'list' ),
				'date_type'         => array( 'published', 'choice', array( 'published', 'modified' ) ),
				'category_style'    => array( 'badge', 'choice', array( 'text', 'badge', 'colored' ) ),
				'excerpt_length'    => array( 22, 'int' ),
				'read_more_text'    => array( '', 'text' ), // '' = "Read more".
				'button_style'      => array( 'link', 'choice', array( 'link', 'solid', 'outline', 'pill' ) ),
				'custom_fields'     => array( array(), 'list' ),
				'share_networks'    => array( array( 'facebook', 'x', 'linkedin', 'whatsapp', 'copy' ), 'list' ),
				// Article page.
				'single_image'      => array( 'above', 'choice', array( 'above', 'wide', 'full', 'beside', 'overlay', 'none' ) ),
				'single_header'     => array( 'standard', 'choice', array( 'standard', 'magazine', 'author', 'minimal' ) ),
				'sidebar'           => array( 'none', 'choice', array( 'none', 'left', 'right' ) ),
				'sticky_sidebar'    => array( false, 'bool' ),
				'toc'               => array( 'none', 'choice', array( 'none', 'top', 'sticky' ) ),
				'progress_bar'      => array( false, 'bool' ),
				'breadcrumbs'       => array( 'none', 'choice', array( 'none', 'above_title', 'above_image' ) ),
				'share_position'    => array( 'none', 'choice', array( 'none', 'top', 'bottom', 'both', 'floating' ) ),
				'related_position'  => array( 'none', 'choice', array( 'none', 'after_content', 'sidebar' ) ),
				'prev_next'         => array( false, 'bool' ),
				'author_bio'        => array( 'none', 'choice', array( 'none', 'top', 'bottom' ) ),
				'two_columns'       => array( false, 'bool' ),
				// Screens.
				'breakpoint_tablet' => array( 1024, 'int' ),
				'breakpoint_mobile' => array( 767, 'int' ),
			)
		);
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		$out = array();
		foreach ( self::schema() as $key => $def ) {
			$out[ $key ] = $def[0];
		}
		return $out;
	}

	/**
	 * Clean a submitted design against the schema (unknown keys dropped, missing keys get defaults).
	 *
	 * @param array $in Values.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		foreach ( self::schema() as $key => $def ) {
			$v = array_key_exists( $key, $in ) ? $in[ $key ] : $def[0];
			switch ( $def[1] ) {
				case 'int':
					$v = (int) $v;
					break;
				case 'bool':
					$v = ! empty( $v ) && 'false' !== $v && '0' !== $v;
					break;
				case 'color':
					$v = '' === (string) $v ? '' : (string) sanitize_hex_color( (string) $v );
					if ( '' === $v && '' !== (string) $def[0] && array_key_exists( $key, $in ) && '' !== (string) $in[ $key ] ) {
						$v = $def[0];
					}
					break;
				case 'choice':
					$v = in_array( (string) $v, (array) $def[2], true ) ? (string) $v : $def[0];
					break;
				case 'list':
					$v = is_array( $v ) ? array_values( array_filter( array_map( 'sanitize_text_field', $v ), 'strlen' ) ) : $def[0];
					break;
				default:
					$v = sanitize_text_field( (string) $v );
			}
			$out[ $key ] = $v;
		}
		return $out;
	}

	/**
	 * Saved free designs: archive and single.
	 *
	 * @param string $scope archive or single.
	 * @return array Full design.
	 */
	public static function saved( $scope ) {
		$all = get_option( self::OPTION, array() );
		$one = is_array( $all ) && isset( $all[ $scope ] ) && is_array( $all[ $scope ] ) ? $all[ $scope ] : array();
		return wp_parse_args( $one, self::defaults() );
	}

	/**
	 * Save a free design.
	 *
	 * @param string $scope  archive or single.
	 * @param array  $design Values (sanitized here).
	 */
	public static function save( $scope, $design ) {
		$all           = get_option( self::OPTION, array() );
		$all           = is_array( $all ) ? $all : array();
		$all[ $scope ] = self::sanitize( $design );
		update_option( self::OPTION, $all );
	}

	/**
	 * The design to use for a layout in a context.
	 *
	 * @param string $scope   archive or single.
	 * @param string $layout  Layout key.
	 * @param array  $context For archive: Matam_Layouts::context(); for single: array( 'post' => WP_Post ).
	 * @return array Full design.
	 */
	public static function resolve( $scope, $layout, $context = array() ) {
		/**
		 * Design for this layout and context (saved designs, per-category designs and conditional designs).
		 *
		 * @param array  $design  Full design.
		 * @param string $scope   archive or single.
		 * @param string $layout  Layout key.
		 * @param array  $context Context.
		 */
		return wp_parse_args( (array) apply_filters( 'matam_design', self::saved( $scope ), $scope, $layout, $context ), self::defaults() );
	}

	/**
	 * Set or read the design being printed.
	 *
	 * @param array|null $design Design to set; null to read.
	 * @return array
	 */
	public static function current( $design = null ) {
		if ( null !== $design ) {
			self::$current = $design;
		}
		return null === self::$current ? self::defaults() : self::$current;
	}

	/**
	 * One value of the design being printed.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function v( $key ) {
		$d = self::current();
		return array_key_exists( $key, $d ) ? $d[ $key ] : null;
	}

	/**
	 * The design as CSS custom properties for a style="" attribute (all values are cleaned).
	 *
	 * @param array $d Design.
	 * @return string
	 */
	public static function css_vars( $d ) {
		$d       = wp_parse_args( $d, self::defaults() );
		$shadows = array(
			'none'   => 'none',
			'soft'   => '0 1px 2px rgba(16,24,40,.05),0 4px 14px rgba(16,24,40,.06)',
			'medium' => '0 6px 20px rgba(16,24,40,.10)',
			'strong' => '0 14px 40px rgba(16,24,40,.18)',
		);
		$px      = static function ( $v ) {
			return max( 0, (int) $v ) . 'px';
		};
		$font    = static function ( $v ) {
			$v = trim( preg_replace( '/[^a-zA-Z0-9 ,\'"\-]/', '', (string) $v ) );
			return '' === $v ? 'inherit' : $v;
		};
		$vars    = array(
			'--matam-container'     => $px( $d['container_width'] ),
			'--matam-content'       => $px( $d['content_width'] ),
			'--matam-sidebar'       => $px( $d['sidebar_width'] ),
			'--matam-cols'          => max( 1, min( 6, (int) $d['columns'] ) ),
			'--matam-cols-t'        => max( 1, min( 4, (int) $d['columns_tablet'] ) ),
			'--matam-cols-m'        => max( 1, min( 2, (int) $d['columns_mobile'] ) ),
			'--matam-gap'           => $px( $d['gap'] ),
			'--matam-section'       => $px( $d['section_margin'] ),
			'--matam-card-bg'       => '' !== $d['card_bg'] ? $d['card_bg'] : 'transparent',
			'--matam-page-bg'       => '' !== $d['page_bg'] ? $d['page_bg'] : 'transparent',
			'--matam-pad'           => $px( $d['card_padding'] ),
			'--matam-shadow'        => isset( $shadows[ $d['card_shadow'] ] ) ? $shadows[ $d['card_shadow'] ] : 'none',
			'--matam-border'        => $px( $d['border_width'] ) . ' solid ' . ( '' !== $d['border_color'] ? $d['border_color'] : 'transparent' ),
			'--matam-radius'        => $px( $d['radius'] ),
			'--matam-img-radius'    => $px( $d['image_radius'] ),
			'--matam-ratio'         => 'auto' === $d['image_ratio'] ? 'auto' : str_replace( '/', ' / ', $d['image_ratio'] ),
			'--matam-font'          => $font( $d['font_family'] ),
			'--matam-heading-font'  => $font( $d['heading_font'] ),
			'--matam-title-size'    => $px( $d['title_size'] ),
			'--matam-title-weight'  => max( 100, min( 900, (int) $d['title_weight'] ) ),
			'--matam-title-align'   => $d['title_align'],
			'--matam-text-size'     => $px( $d['text_size'] ),
			'--matam-meta-size'     => $px( $d['meta_size'] ),
			'--matam-title-color'   => '' !== $d['title_color'] ? $d['title_color'] : 'inherit',
			'--matam-text-color'    => '' !== $d['text_color'] ? $d['text_color'] : 'inherit',
			'--matam-meta-color'    => '' !== $d['meta_color'] ? $d['meta_color'] : 'inherit',
			'--matam-accent'        => '' !== $d['accent_color'] ? $d['accent_color'] : '#4f46e5',
		);
		$out     = '';
		foreach ( $vars as $k => $v ) {
			$out .= $k . ':' . $v . ';';
		}
		return $out;
	}

	/**
	 * Classes describing the design (hover, image position, button style…), for the list wrapper.
	 *
	 * @param array $d Design.
	 * @return string
	 */
	public static function classes( $d ) {
		$d = wp_parse_args( $d, self::defaults() );
		return implode(
			' ',
			array_map(
				'sanitize_html_class',
				array(
					'matam-hover-' . $d['hover'],
					'matam-img-' . $d['image_position'],
					'matam-btn-' . $d['button_style'],
					'matam-cat-' . $d['category_style'],
					'matam-h-' . $d['heading_style'],
					'matam-title-' . $d['title_align'],
				)
			)
		);
	}
}
