<?php
/**
 * The Pro archive layouts (magazine, newspaper, featured + grid, carousel, timeline, minimal, cover,
 * split, compact) and the Pro article layouts, their assets, and the shared helpers their templates use.
 *
 * Archive templates (templates/archive/<key>.php) get $q, $design, $args, $layout from
 * Lekhana_Render::items(). Single templates (templates/single/<key>.php) get $post, $design, $layout from
 * Lekhana_Render::article().
 *
 * Responsive rules live in assets/css/pro-layouts-responsive.css, scoped to ".lkbp-bpd" for the default
 * breakpoints (1024 / 767). When a design uses other breakpoints the same rules are printed again for
 * that one list or article with its own numbers.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layouts.
 */
class LKBP_Layouts {

	/**
	 * Counter for unique ids.
	 *
	 * @var int
	 */
	private static $n = 0;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'lekhana_archive_layouts', array( __CLASS__, 'archive_layouts' ) );
		add_filter( 'lekhana_single_layouts', array( __CLASS__, 'single_layouts' ) );
		add_action( 'lekhana_enqueue', array( __CLASS__, 'enqueue' ), 10, 2 );
		add_filter( 'lekhana_needs_js', array( __CLASS__, 'needs_js' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 5 );
		add_filter( 'lekhana_article_parts', array( __CLASS__, 'parts' ) );
	}

	/**
	 * Small icon for layout pickers.
	 *
	 * @param string $rects Inner SVG.
	 * @return string
	 */
	private static function icon( $rects ) {
		return '<svg viewBox="0 0 48 36" width="48" height="36" aria-hidden="true" focusable="false" fill="currentColor">' . $rects . '</svg>';
	}

	/**
	 * Pro archive layouts.
	 *
	 * @param array $list Layouts.
	 * @return array
	 */
	public static function archive_layouts( $list ) {
		$dir  = LKBP_DIR . 'templates/archive/';
		$pro  = array(
			'magazine'      => array( __( 'Magazine', 'lekhana-blogger-pro' ), __( 'A big lead story with top stories beside it, then a grid.', 'lekhana-blogger-pro' ), '<rect x="2" y="2" width="28" height="20" rx="2"/><rect x="32" y="2" width="14" height="6" rx="1" opacity=".6"/><rect x="32" y="9" width="14" height="6" rx="1" opacity=".6"/><rect x="32" y="16" width="14" height="6" rx="1" opacity=".6"/><rect x="2" y="25" width="13" height="9" rx="1" opacity=".4"/><rect x="17.5" y="25" width="13" height="9" rx="1" opacity=".4"/><rect x="33" y="25" width="13" height="9" rx="1" opacity=".4"/>' ),
			'newspaper'     => array( __( 'Newspaper', 'lekhana-blogger-pro' ), __( 'Dense columns with rules, headlines first – like a front page.', 'lekhana-blogger-pro' ), '<rect x="2" y="2" width="44" height="2"/><rect x="2" y="7" width="24" height="14" rx="1"/><rect x="29" y="7" width="8" height="2" opacity=".6"/><rect x="29" y="11" width="8" height="1" opacity=".4"/><rect x="29" y="15" width="8" height="2" opacity=".6"/><rect x="40" y="7" width="6" height="14" opacity=".3"/><rect x="2" y="24" width="10" height="10" opacity=".4"/><rect x="14" y="24" width="10" height="10" opacity=".4"/><rect x="26" y="24" width="10" height="10" opacity=".4"/><rect x="38" y="24" width="8" height="10" opacity=".4"/>' ),
			'featured-grid' => array( __( 'Featured + grid', 'lekhana-blogger-pro' ), __( 'The newest article large with its title on the image, then a grid.', 'lekhana-blogger-pro' ), '<rect x="2" y="2" width="44" height="16" rx="2"/><rect x="2" y="21" width="13" height="13" rx="1" opacity=".5"/><rect x="17.5" y="21" width="13" height="13" rx="1" opacity=".5"/><rect x="33" y="21" width="13" height="13" rx="1" opacity=".5"/>' ),
			'carousel'      => array( __( 'Carousel', 'lekhana-blogger-pro' ), __( 'A row of cards that slides sideways, with arrows and swipe.', 'lekhana-blogger-pro' ), '<rect x="6" y="6" width="11" height="24" rx="2"/><rect x="19" y="6" width="11" height="24" rx="2" opacity=".7"/><rect x="32" y="6" width="11" height="24" rx="2" opacity=".5"/><path d="M1 18l3-3v6zM47 18l-3-3v6z"/>' ),
			'timeline'      => array( __( 'Timeline', 'lekhana-blogger-pro' ), __( 'Articles along a line by date, grouped by month.', 'lekhana-blogger-pro' ), '<rect x="23" y="1" width="2" height="34" opacity=".5"/><circle cx="24" cy="7" r="2.5"/><rect x="4" y="4" width="16" height="7" rx="1" opacity=".6"/><circle cx="24" cy="18" r="2.5"/><rect x="28" y="15" width="16" height="7" rx="1" opacity=".6"/><circle cx="24" cy="29" r="2.5"/><rect x="4" y="26" width="16" height="7" rx="1" opacity=".6"/>' ),
			'minimal'       => array( __( 'Minimal', 'lekhana-blogger-pro' ), __( 'Quiet text list: date, title and a line of text. No clutter.', 'lekhana-blogger-pro' ), '<rect x="2" y="4" width="8" height="2" opacity=".5"/><rect x="14" y="3" width="30" height="4"/><rect x="14" y="9" width="24" height="1.5" opacity=".4"/><rect x="2" y="16" width="8" height="2" opacity=".5"/><rect x="14" y="15" width="26" height="4"/><rect x="14" y="21" width="22" height="1.5" opacity=".4"/><rect x="2" y="28" width="8" height="2" opacity=".5"/><rect x="14" y="27" width="28" height="4"/>' ),
			'cover'         => array( __( 'Cover', 'lekhana-blogger-pro' ), __( 'Image tiles with the title on the photo, the first one big.', 'lekhana-blogger-pro' ), '<rect x="2" y="2" width="28" height="32" rx="2"/><rect x="32" y="2" width="14" height="15" rx="2" opacity=".6"/><rect x="32" y="19" width="14" height="15" rx="2" opacity=".6"/>' ),
			'split'         => array( __( 'Split', 'lekhana-blogger-pro' ), __( 'Big image on one side, text on the other, alternating.', 'lekhana-blogger-pro' ), '<rect x="2" y="2" width="21" height="14" rx="2"/><rect x="26" y="5" width="18" height="3" opacity=".7"/><rect x="26" y="10" width="14" height="2" opacity=".4"/><rect x="25" y="20" width="21" height="14" rx="2"/><rect x="2" y="23" width="18" height="3" opacity=".7"/><rect x="2" y="28" width="14" height="2" opacity=".4"/>' ),
			'compact'       => array( __( 'Compact', 'lekhana-blogger-pro' ), __( 'Small thumbnails and titles in tidy columns – lots of articles at a glance.', 'lekhana-blogger-pro' ), '<rect x="2" y="3" width="7" height="7" rx="1"/><rect x="11" y="4" width="11" height="2" opacity=".6"/><rect x="26" y="3" width="7" height="7" rx="1"/><rect x="35" y="4" width="11" height="2" opacity=".6"/><rect x="2" y="14" width="7" height="7" rx="1"/><rect x="11" y="15" width="11" height="2" opacity=".6"/><rect x="26" y="14" width="7" height="7" rx="1"/><rect x="35" y="15" width="11" height="2" opacity=".6"/><rect x="2" y="25" width="7" height="7" rx="1"/><rect x="11" y="26" width="11" height="2" opacity=".6"/><rect x="26" y="25" width="7" height="7" rx="1"/><rect x="35" y="26" width="11" height="2" opacity=".6"/>' ),
		);
		foreach ( $pro as $key => $l ) {
			$list[ $key ] = array(
				'label' => $l[0],
				'desc'  => $l[1],
				'file'  => $dir . $key . '.php',
				'icon'  => self::icon( $l[2] ),
				'group' => 'pro',
			);
		}
		return $list;
	}

	/**
	 * Pro single layouts: key => [label, description, forced design values].
	 *
	 * @return array
	 */
	public static function single_defs() {
		return array(
			'full-image'      => array( __( 'Full-width image', 'lekhana-blogger-pro' ), __( 'The featured image from edge to edge, then the article.', 'lekhana-blogger-pro' ), array( 'single_image' => 'full' ) ),
			'full-width'      => array( __( 'Full-width content', 'lekhana-blogger-pro' ), __( 'Text as wide as the page container – good for visual or data-heavy posts.', 'lekhana-blogger-pro' ), array( '_full' => true ) ),
			'column'          => array( __( 'Centered column', 'lekhana-blogger-pro' ), __( 'One narrow, centered column with a centered heading.', 'lekhana-blogger-pro' ), array( 'single_image' => 'above', 'sidebar' => 'none' ) ),
			'sidebar-right'   => array( __( 'Right sidebar', 'lekhana-blogger-pro' ), __( 'Article with a sidebar on the right.', 'lekhana-blogger-pro' ), array( 'sidebar' => 'right' ) ),
			'sidebar-left'    => array( __( 'Left sidebar', 'lekhana-blogger-pro' ), __( 'Article with a sidebar on the left.', 'lekhana-blogger-pro' ), array( 'sidebar' => 'left' ) ),
			'two-column'      => array( __( 'Two-column article', 'lekhana-blogger-pro' ), __( 'Heading, image and contents stay on the left while the text scrolls on the right.', 'lekhana-blogger-pro' ), array( 'sidebar' => 'none' ) ),
			'image-above'     => array( __( 'Image above the title', 'lekhana-blogger-pro' ), __( 'The featured image first, then a clear heading.', 'lekhana-blogger-pro' ), array( 'single_image' => 'above' ) ),
			'image-beside'    => array( __( 'Image beside the title', 'lekhana-blogger-pro' ), __( 'Heading on one side and the featured image on the other.', 'lekhana-blogger-pro' ), array( 'single_image' => 'beside' ) ),
			'overlay'         => array( __( 'Title on the image', 'lekhana-blogger-pro' ), __( 'A large photo with the title, category and byline on top of it.', 'lekhana-blogger-pro' ), array( 'single_image' => 'overlay' ) ),
			'author-header'   => array( __( 'Author profile header', 'lekhana-blogger-pro' ), __( 'Starts with the writer: photo, name, role and bio – for personal and expert blogs.', 'lekhana-blogger-pro' ), array( 'single_header' => 'author' ) ),
			'magazine-header' => array( __( 'Magazine header', 'lekhana-blogger-pro' ), __( 'A big headline, intro and byline across the page, then a wide image.', 'lekhana-blogger-pro' ), array( 'single_header' => 'magazine', 'single_image' => 'wide' ) ),
			'minimal-type'    => array( __( 'Minimal typography', 'lekhana-blogger-pro' ), __( 'Just beautiful text: no image, quiet details, a comfortable reading size.', 'lekhana-blogger-pro' ), array( 'single_header' => 'minimal', 'single_image' => 'none' ) ),
		);
	}

	/**
	 * Pro single layouts.
	 *
	 * @param array $list Layouts.
	 * @return array
	 */
	public static function single_layouts( $list ) {
		$icons = array(
			'full-image'      => '<rect x="0" y="0" width="48" height="14"/><rect x="12" y="17" width="24" height="3" opacity=".7"/><rect x="12" y="23" width="24" height="1.5" opacity=".4"/><rect x="12" y="27" width="24" height="1.5" opacity=".4"/><rect x="12" y="31" width="20" height="1.5" opacity=".4"/>',
			'full-width'      => '<rect x="3" y="3" width="30" height="4"/><rect x="3" y="10" width="42" height="1.5" opacity=".4"/><rect x="3" y="14" width="42" height="1.5" opacity=".4"/><rect x="3" y="18" width="42" height="1.5" opacity=".4"/><rect x="3" y="22" width="42" height="1.5" opacity=".4"/><rect x="3" y="26" width="36" height="1.5" opacity=".4"/>',
			'column'          => '<rect x="14" y="2" width="20" height="10" rx="1"/><rect x="14" y="15" width="20" height="3" opacity=".7"/><rect x="14" y="21" width="20" height="1.5" opacity=".4"/><rect x="14" y="25" width="20" height="1.5" opacity=".4"/><rect x="14" y="29" width="16" height="1.5" opacity=".4"/>',
			'sidebar-right'   => '<rect x="2" y="2" width="30" height="10" rx="1"/><rect x="2" y="15" width="30" height="3" opacity=".7"/><rect x="2" y="21" width="30" height="1.5" opacity=".4"/><rect x="2" y="25" width="30" height="1.5" opacity=".4"/><rect x="36" y="2" width="10" height="30" rx="1" opacity=".35"/>',
			'sidebar-left'    => '<rect x="16" y="2" width="30" height="10" rx="1"/><rect x="16" y="15" width="30" height="3" opacity=".7"/><rect x="16" y="21" width="30" height="1.5" opacity=".4"/><rect x="16" y="25" width="30" height="1.5" opacity=".4"/><rect x="2" y="2" width="10" height="30" rx="1" opacity=".35"/>',
			'two-column'      => '<rect x="2" y="2" width="18" height="10" rx="1"/><rect x="2" y="15" width="18" height="3" opacity=".7"/><rect x="2" y="21" width="12" height="1.5" opacity=".5"/><rect x="24" y="3" width="22" height="1.5" opacity=".4"/><rect x="24" y="7" width="22" height="1.5" opacity=".4"/><rect x="24" y="11" width="22" height="1.5" opacity=".4"/><rect x="24" y="15" width="22" height="1.5" opacity=".4"/><rect x="24" y="19" width="22" height="1.5" opacity=".4"/><rect x="24" y="23" width="18" height="1.5" opacity=".4"/>',
			'image-above'     => '<rect x="8" y="2" width="32" height="14" rx="1"/><rect x="8" y="19" width="26" height="3" opacity=".7"/><rect x="8" y="25" width="32" height="1.5" opacity=".4"/><rect x="8" y="29" width="28" height="1.5" opacity=".4"/>',
			'image-beside'    => '<rect x="2" y="6" width="20" height="3" opacity=".8"/><rect x="2" y="11" width="16" height="2" opacity=".5"/><rect x="26" y="2" width="20" height="16" rx="1"/><rect x="8" y="23" width="32" height="1.5" opacity=".4"/><rect x="8" y="27" width="32" height="1.5" opacity=".4"/><rect x="8" y="31" width="24" height="1.5" opacity=".4"/>',
			'overlay'         => '<rect x="0" y="0" width="48" height="22"/><rect x="8" y="12" width="26" height="3" fill="#fff"/><rect x="8" y="17" width="16" height="1.5" fill="#fff" opacity=".8"/><rect x="12" y="26" width="24" height="1.5" opacity=".4"/><rect x="12" y="30" width="22" height="1.5" opacity=".4"/>',
			'author-header'   => '<circle cx="9" cy="8" r="5"/><rect x="17" y="5" width="16" height="2.5" opacity=".7"/><rect x="17" y="9.5" width="24" height="1.5" opacity=".4"/><rect x="4" y="18" width="34" height="3"/><rect x="4" y="25" width="40" height="1.5" opacity=".4"/><rect x="4" y="29" width="36" height="1.5" opacity=".4"/>',
			'magazine-header' => '<rect x="2" y="2" width="10" height="2" opacity=".6"/><rect x="2" y="6" width="44" height="5"/><rect x="2" y="13" width="32" height="1.5" opacity=".5"/><rect x="2" y="18" width="44" height="16" rx="1" opacity=".75"/>',
			'minimal-type'    => '<rect x="18" y="4" width="12" height="1.5" opacity=".5"/><rect x="10" y="8" width="28" height="4"/><rect x="12" y="18" width="24" height="1.5" opacity=".4"/><rect x="12" y="22" width="24" height="1.5" opacity=".4"/><rect x="12" y="26" width="24" height="1.5" opacity=".4"/><rect x="12" y="30" width="18" height="1.5" opacity=".4"/>',
		);
		foreach ( self::single_defs() as $key => $l ) {
			$list[ $key ] = array(
				'label' => $l[0],
				'desc'  => $l[1],
				'file'  => LKBP_DIR . 'templates/single/' . $key . '.php',
				'icon'  => isset( $icons[ $key ] ) ? self::icon( $icons[ $key ] ) : '',
				'group' => 'pro',
			);
		}
		return $list;
	}

	/**
	 * Is this one of our layouts?
	 *
	 * @param string $layout Key.
	 * @return bool
	 */
	public static function is_pro( $layout ) {
		static $keys = null;
		if ( null === $keys ) {
			$keys = array_merge( array( 'magazine', 'newspaper', 'featured-grid', 'carousel', 'timeline', 'minimal', 'cover', 'split', 'compact' ), array_keys( self::single_defs() ) );
		}
		return in_array( $layout, $keys, true );
	}

	/**
	 * Register assets.
	 */
	public static function register() {
		wp_register_style( 'lkbp-pro-layouts', LKBP_URL . 'assets/css/pro-layouts.css', array( 'lekhana' ), lkbp_asset_version( 'assets/css/pro-layouts.css' ) );
		wp_register_style( 'lkbp-pro-layouts-responsive', LKBP_URL . 'assets/css/pro-layouts-responsive.css', array( 'lkbp-pro-layouts' ), lkbp_asset_version( 'assets/css/pro-layouts-responsive.css' ) );
		wp_register_script(
			'lkbp-pro-layouts',
			LKBP_URL . 'assets/js/pro-layouts.js',
			array(),
			lkbp_asset_version( 'assets/js/pro-layouts.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'lkbp-pro-layouts',
			'lkbpFront',
			array(
				'views'  => esc_url_raw( rest_url( 'lkbp/v1/views' ) ),
				'filter' => esc_url_raw( rest_url( 'lkbp/v1/filter' ) ),
				'posts'  => esc_url_raw( rest_url( 'lekhana/v1/posts' ) ),
				'i18n'   => array(
					'prev'    => __( 'Previous articles', 'lekhana-blogger-pro' ),
					'next'    => __( 'Next articles', 'lekhana-blogger-pro' ),
					/* translators: 1: first visible, 2: last visible, 3: total */
					'pos'     => __( '%1$s–%2$s of %3$s', 'lekhana-blogger-pro' ),
					'copied'  => __( 'Link copied', 'lekhana-blogger-pro' ),
					'loading' => __( 'Loading articles…', 'lekhana-blogger-pro' ),
					'error'   => __( 'The articles could not be loaded. Please try again.', 'lekhana-blogger-pro' ),
					'more'    => __( 'Loading…', 'lekhana-blogger-pro' ),
					/* translators: %d: number of articles added */
					'added'   => __( '%d more articles shown.', 'lekhana-blogger-pro' ),
					'end'     => __( 'You have seen all the articles.', 'lekhana-blogger-pro' ),
				),
			)
		);
	}

	/**
	 * Queue the Pro styles and script when a Lekhana layout is on the page.
	 *
	 * @param string $layout Layout.
	 * @param array  $design Design.
	 */
	public static function enqueue( $layout = '', $design = array() ) {
		if ( ! wp_style_is( 'lkbp-pro-layouts', 'registered' ) ) {
			self::register();
		}
		wp_enqueue_style( 'lkbp-pro-layouts' );
		wp_enqueue_style( 'lkbp-pro-layouts-responsive' );
		wp_enqueue_script( 'lkbp-pro-layouts' );
	}

	/**
	 * The free script is needed for load more / infinite on our layouts too (it already decides that); keep it on for carousels with paging.
	 *
	 * @param bool   $js     Needed.
	 * @param string $layout Layout.
	 * @param array  $design Design.
	 * @return bool
	 */
	public static function needs_js( $js, $layout, $design ) {
		return $js || in_array( (string) $layout, array( 'carousel', 'timeline' ), true );
	}

	/**
	 * Extra article parts.
	 *
	 * @param array $parts Parts.
	 * @return array
	 */
	public static function parts( $parts ) {
		$parts['author_header'] = array( __CLASS__, 'part_author_header' );
		$parts['byline']        = array( __CLASS__, 'part_byline' );
		if ( class_exists( 'LKBP_Elements' ) ) {
			$parts['share_pro'] = static function ( $post, $design ) {
				return LKBP_Elements::share_html( $post, $design, 'article' );
			};
		}
		return $parts;
	}

	/* ---------------------------------------------------------------------
	 * Helpers for archive templates.
	 * ------------------------------------------------------------------- */

	/**
	 * Is this the first page of the list (so lead/hero sections show)?
	 *
	 * @param WP_Query $q    Query.
	 * @param array    $args Arguments from Lekhana_Render::items().
	 * @return bool
	 */
	public static function is_first( $q, $args ) {
		if ( ! empty( $args['offset'] ) ) {
			return false;
		}
		$paged = ! empty( $args['main'] ) ? (int) get_query_var( 'paged' ) : (int) $q->get( 'paged' );
		return $paged < 2;
	}

	/**
	 * Index of the first post on this page (for numbering).
	 *
	 * @param WP_Query $q    Query.
	 * @param array    $args Arguments.
	 * @return int
	 */
	public static function start( $q, $args ) {
		if ( ! empty( $args['offset'] ) ) {
			return (int) $args['offset'];
		}
		$paged = max( 1, ! empty( $args['main'] ) ? (int) get_query_var( 'paged' ) : (int) $q->get( 'paged' ) );
		return ( $paged - 1 ) * max( 1, (int) $q->get( 'posts_per_page' ) );
	}

	/**
	 * A variant of the design for one slot of a layout (keeps the owner's choices, drops what does not fit).
	 *
	 * @param array $design Design.
	 * @param array $drop   Elements to leave out.
	 * @param array $set    Values to set.
	 * @return array
	 */
	public static function slot( $design, $drop = array(), $set = array() ) {
		$d             = $design;
		$d['elements'] = array_values( array_diff( (array) $design['elements'], $drop ) );
		foreach ( $set as $k => $v ) {
			$d[ $k ] = $v;
		}
		return $d;
	}

	/**
	 * Cards of the remaining posts of a query.
	 *
	 * @param WP_Query $q      Query.
	 * @param array    $design Design.
	 * @param int      $i      Running index (by reference).
	 * @param int      $limit  Most cards (0 = all).
	 * @return string
	 */
	public static function cards( $q, $design, &$i, $limit = 0 ) {
		$out = '';
		$n   = 0;
		while ( $q->have_posts() && ( 0 === $limit || $n < $limit ) ) {
			$q->the_post();
			$out .= Lekhana_Cards::card( get_post(), $design, $i++ );
			++$n;
		}
		return $out;
	}

	/**
	 * Opening classes and inline breakpoint rules of a Pro block.
	 *
	 * @param array  $design Design.
	 * @param string $class  Classes.
	 * @return array [ attributes string, style tag ]
	 */
	public static function open( $design, $class ) {
		$t = (int) $design['breakpoint_tablet'];
		$m = (int) $design['breakpoint_mobile'];
		if ( ( 1024 === $t && 767 === $m ) || $t < 320 || $m < 240 || $m >= $t ) {
			return array( ' class="' . esc_attr( $class . ' lkbp-bpd' ) . '"', '' );
		}
		$id = 'lkbp-b' . ( ++self::$n ) . '-' . substr( md5( uniqid( '', true ) ), 0, 5 );
		return array( ' id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '"', self::responsive_css( '#' . $id, $t, $m ) );
	}

	/**
	 * The responsive rules for one block with its own breakpoints.
	 *
	 * @param string $scope  CSS selector of the block.
	 * @param int    $tablet Tablet breakpoint.
	 * @param int    $mobile Mobile breakpoint.
	 * @return string <style> tag.
	 */
	public static function responsive_css( $scope, $tablet, $mobile ) {
		static $src = null;
		if ( null === $src ) {
			$file = LKBP_DIR . 'assets/css/pro-layouts-responsive.css';
			$src  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
			$src  = (string) preg_replace( '#/\*.*?\*/#s', '', $src );
		}
		if ( '' === $src ) {
			return '';
		}
		$css = str_replace(
			array( '.lkbp-bpd', '(max-width:1024px)', '(max-width:767px)', '(min-width:1025px)', '(min-width:768px)' ),
			array( $scope, '(max-width:' . (int) $tablet . 'px)', '(max-width:' . (int) $mobile . 'px)', '(min-width:' . ( (int) $tablet + 1 ) . 'px)', '(min-width:' . ( (int) $mobile + 1 ) . 'px)' ),
			$src
		);
		return '<style>' . wp_strip_all_tags( $css ) . '</style>';
	}

	/* ---------------------------------------------------------------------
	 * Single layouts.
	 * ------------------------------------------------------------------- */

	/**
	 * The design with a single layout's own values applied.
	 *
	 * @param array  $design Design.
	 * @param string $layout Layout key.
	 * @return array
	 */
	public static function single_design( $design, $layout ) {
		$defs = self::single_defs();
		if ( isset( $defs[ $layout ] ) ) {
			foreach ( $defs[ $layout ][2] as $k => $v ) {
				$design[ $k ] = $v;
			}
		}
		if ( ! empty( $design['_full'] ) ) {
			$design['content_width'] = (int) $design['container_width'] - ( in_array( $design['sidebar'], array( 'left', 'right' ), true ) ? (int) $design['sidebar_width'] + 48 : 0 );
		}
		return $design;
	}

	/**
	 * Byline: author photos and names, then the design's other meta items.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_byline( $post, $design ) {
		$items = (array) $design['meta_items'];
		$show  = in_array( 'author', $items, true ) || in_array( 'author_photo', $items, true );
		$who   = '';
		if ( $show && class_exists( 'LKBP_Elements' ) ) {
			$photos = '';
			$names  = array();
			foreach ( array_slice( LKBP_Elements::post_authors( $post ), 0, 3 ) as $uid ) {
				$a = LKBP_Elements::author( $uid, 48 );
				if ( '' === $a['name'] ) {
					continue;
				}
				$photos .= '<img class="lkbp-byline__photo" src="' . esc_url( $a['photo'] ) . '" alt="" width="44" height="44" />';
				$names[] = '<a href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['name'] ) . '</a>';
			}
			if ( $names ) {
				/* translators: %s: author names */
				$who = '<span class="lkbp-byline__photos">' . $photos . '</span><span class="lkbp-byline__by">' . sprintf( esc_html__( 'By %s', 'lekhana-blogger-pro' ), implode( ' <span class="lkbp-and">&amp;</span> ', $names ) ) . '</span>';
			}
		}
		$rest              = $design;
		$rest['meta_items'] = array_values( array_diff( $items, array( 'author', 'author_photo' ) ) );
		$meta              = Lekhana_Cards::meta_html( $post, $rest );
		if ( '' === $who && '' === $meta ) {
			return '';
		}
		return '<div class="lkbp-byline">' . $who . ( '' !== $meta ? '<div class="lkbp-byline__meta lekhana-byline__meta">' . $meta . '</div>' : '' ) . '</div>';
	}

	/**
	 * Author profile header (photo, name, role, short bio, links).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_author_header( $post, $design ) {
		if ( ! class_exists( 'LKBP_Elements' ) ) {
			return '';
		}
		$a = LKBP_Elements::author( (int) $post->post_author, 120 );
		if ( '' === $a['name'] ) {
			return '';
		}
		$bio = wp_trim_words( wp_strip_all_tags( $a['bio'] ), 40, '…' );
		$out = '<div class="lkbp-ahead"><img class="lkbp-ahead__photo" src="' . esc_url( $a['photo'] ) . '" alt="" width="96" height="96" /><div class="lkbp-ahead__text">';
		$out .= '<p class="lkbp-ahead__name"><a href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['name'] ) . '</a></p>';
		if ( '' !== $a['job'] ) {
			$out .= '<p class="lkbp-ahead__job">' . esc_html( $a['job'] ) . '</p>';
		}
		if ( '' !== $bio ) {
			$out .= '<p class="lkbp-ahead__bio">' . esc_html( $bio ) . '</p>';
		}
		if ( class_exists( 'LKBP_Archives' ) ) {
			$out .= LKBP_Archives::social_html( $a['social'] );
		}
		/* translators: %s: author name */
		$out .= '<a class="lkbp-ahead__more" href="' . esc_url( $a['url'] ) . '">' . esc_html( sprintf( __( 'All articles by %s', 'lekhana-blogger-pro' ), $a['name'] ) ) . ' <span aria-hidden="true">&rarr;</span></a>';
		return $out . '</div></div>';
	}

	/**
	 * Print a Pro article.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @param string  $layout Layout key.
	 */
	public static function article( $post, $design, $layout ) {
		$design = self::single_design( $design, $layout );
		Lekhana_Design::current( $design );
		$file = LKBP_DIR . 'templates/single/_article.php';
		include $file;
	}
}
