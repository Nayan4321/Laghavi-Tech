<?php
/**
 * Table of Contents: a list of the page's headings, either inline at the top of the content or in a sticky box,
 * with smooth scrolling and the current section highlighted. Site-wide setting with a per-page switch.
 * The list is built in the browser from the headings on the page, so it works with any builder or theme.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';
require_once __DIR__ . '/ext-settings.php';

use Elementor\Controls_Manager;

/**
 * Table of Contents.
 */
class LGAE_Ext_Table_Of_Contents {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		add_action( 'init', array( __CLASS__, 'settings' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'output' ), 5 );
	}

	/**
	 * Post types people may want a table of contents on.
	 *
	 * @return array
	 */
	private static function post_types() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( in_array( $pt->name, array( 'attachment', 'elementor_library', 'e-landing-page', 'lgae_layout' ), true ) ) {
				continue;
			}
			$out[ $pt->name ] = $pt->labels->name;
		}
		return $out;
	}

	/**
	 * Settings fields (after post types exist).
	 */
	public static function settings() {
		LGAE_Ext_Settings::add_group(
			'toc',
			__( 'Table of contents', 'laghavi-addons-for-elementor' ),
			array(
				'enable'     => array(
					'type'    => 'checkbox',
					'label'   => __( 'Add a table of contents', 'laghavi-addons-for-elementor' ),
					'default' => 0,
				),
				'types'      => array(
					'type'    => 'multi',
					'label'   => __( 'On', 'laghavi-addons-for-elementor' ),
					'default' => array( 'post' ),
					'options' => self::post_types(),
				),
				'layout'     => array(
					'type'    => 'select',
					'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
					'default' => 'inline',
					'options' => array(
						'inline' => __( 'Box at the top of the content', 'laghavi-addons-for-elementor' ),
						'sticky' => __( 'Sticky box at the side of the window', 'laghavi-addons-for-elementor' ),
					),
				),
				'side'       => array(
					'type'    => 'select',
					'label'   => __( 'Sticky box side', 'laghavi-addons-for-elementor' ),
					'default' => 'right',
					'options' => array(
						'right' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'left'  => __( 'Left', 'laghavi-addons-for-elementor' ),
					),
				),
				'levels'     => array(
					'type'    => 'multi',
					'label'   => __( 'Headings to list', 'laghavi-addons-for-elementor' ),
					'default' => array( 'h2', 'h3' ),
					'options' => array(
						'h1' => 'H1',
						'h2' => 'H2',
						'h3' => 'H3',
						'h4' => 'H4',
						'h5' => 'H5',
						'h6' => 'H6',
					),
				),
				'min'        => array(
					'type'    => 'number',
					'label'   => __( 'Only when there are at least this many headings', 'laghavi-addons-for-elementor' ),
					'default' => 3,
					'min'     => 1,
					'max'     => 20,
				),
				'title'      => array(
					'type'    => 'text',
					'label'   => __( 'Title', 'laghavi-addons-for-elementor' ),
					'default' => __( 'On this page', 'laghavi-addons-for-elementor' ),
				),
				'numbers'    => array(
					'type'    => 'checkbox',
					'label'   => __( 'Number the items', 'laghavi-addons-for-elementor' ),
					'default' => 0,
				),
				'collapse'   => array(
					'type'    => 'checkbox',
					'label'   => __( 'Can be folded away', 'laghavi-addons-for-elementor' ),
					'default' => 1,
				),
				'collapsed'  => array(
					'type'    => 'checkbox',
					'label'   => __( 'Start folded', 'laghavi-addons-for-elementor' ),
					'default' => 0,
				),
				'highlight'  => array(
					'type'    => 'checkbox',
					'label'   => __( 'Highlight the section being read', 'laghavi-addons-for-elementor' ),
					'default' => 1,
				),
				'offset'     => array(
					'type'    => 'number',
					'label'   => __( 'Space above a heading after the jump (px)', 'laghavi-addons-for-elementor' ),
					'default' => 90,
					'max'     => 400,
					'help'    => __( 'Set this to the height of a sticky header.', 'laghavi-addons-for-elementor' ),
				),
				'selector'   => array(
					'type'    => 'text',
					'label'   => __( 'Content area (CSS selector, optional)', 'laghavi-addons-for-elementor' ),
					'default' => '',
					'help'    => __( 'Empty: the post content or the Elementor page is used.', 'laghavi-addons-for-elementor' ),
				),
				'accent'     => array(
					'type'    => 'color',
					'label'   => __( 'Accent colour', 'laghavi-addons-for-elementor' ),
					'default' => '#7c3aed',
				),
				'background' => array(
					'type'    => 'color',
					'label'   => __( 'Box background', 'laghavi-addons-for-elementor' ),
					'default' => '#ffffff',
				),
			),
			array( __CLASS__, 'document_controls' )
		);
	}

	/**
	 * Page settings.
	 *
	 * @param \Elementor\Core\Base\Document $d Document.
	 */
	public static function document_controls( $d ) {
		LGAE_Ext_Settings::switch_control( $d, 'lgae_toc', __( 'Table of contents', 'laghavi-addons-for-elementor' ) );
		$d->add_control(
			'lgae_toc_layout',
			array(
				'label'     => __( 'Table of contents layout', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array(
					''       => __( 'Site setting', 'laghavi-addons-for-elementor' ),
					'inline' => __( 'Box at the top of the content', 'laghavi-addons-for-elementor' ),
					'sticky' => __( 'Sticky box at the side', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'lgae_toc!' => 'off' ),
			)
		);
	}

	/**
	 * Is it on for this request?
	 *
	 * @return bool
	 */
	private static function active() {
		if ( is_admin() || ! is_singular() || is_feed() || is_embed() ) {
			return false;
		}
		$o    = LGAE_Ext_Settings::get( 'toc' );
		$here = ! empty( $o['enable'] ) && in_array( get_post_type(), (array) $o['types'], true );
		return LGAE_Ext_Settings::is_on( 'lgae_toc', $here );
	}

	/**
	 * Files and colours.
	 */
	public static function assets() {
		if ( ! self::active() ) {
			return;
		}
		$o = LGAE_Ext_Settings::get( 'toc' );
		LGAE_Ext::enqueue( 'table-of-contents' );
		wp_add_inline_style( 'lgae-ext-table-of-contents', sprintf( '.lgae-toc{--lgae-toc-accent:%1$s;--lgae-toc-bg:%2$s;}', esc_attr( $o['accent'] ), esc_attr( $o['background'] ) ) );
	}

	/**
	 * The empty box; the script fills it with the headings and moves it into place.
	 */
	public static function output() {
		if ( ! self::active() ) {
			return;
		}
		$o      = LGAE_Ext_Settings::get( 'toc' );
		$layout = LGAE_Ext_Settings::page( 'lgae_toc_layout' );
		$layout = in_array( $layout, array( 'inline', 'sticky' ), true ) ? $layout : $o['layout'];
		$levels = array_values( array_intersect( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), (array) $o['levels'] ) );
		$config = array(
			'levels'    => $levels ? $levels : array( 'h2', 'h3' ),
			'min'       => (int) $o['min'],
			'offset'    => (int) $o['offset'],
			'highlight' => ! empty( $o['highlight'] ),
			'selector'  => (string) $o['selector'],
			'layout'    => $layout,
		);
		$open   = ! ( ! empty( $o['collapse'] ) && ! empty( $o['collapsed'] ) );
		$cls    = 'lgae-toc lgae-toc--' . $layout . ( 'sticky' === $layout ? ' lgae-toc--' . ( 'left' === $o['side'] ? 'left' : 'right' ) : '' ) . ( ! empty( $o['numbers'] ) ? ' lgae-toc--numbers' : '' ) . ( $open ? '' : ' is-closed' );
		$title  = '' !== trim( (string) $o['title'] ) ? $o['title'] : __( 'On this page', 'laghavi-addons-for-elementor' );
		echo '<nav class="' . esc_attr( $cls ) . '" aria-labelledby="lgae-toc-title" data-lgae-toc="' . esc_attr( wp_json_encode( $config ) ) . '" hidden>';
		echo '<div class="lgae-toc__head"><p class="lgae-toc__title" id="lgae-toc-title">' . esc_html( $title ) . '</p>';
		if ( ! empty( $o['collapse'] ) || 'sticky' === $layout ) {
			echo '<button type="button" class="lgae-toc__toggle" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="lgae-toc-body"><span class="lgae-sr-only">' . esc_html__( 'Show or hide the table of contents', 'laghavi-addons-for-elementor' ) . '</span><svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
		}
		echo '</div><div class="lgae-toc__body" id="lgae-toc-body"' . ( $open ? '' : ' hidden' ) . '></div></nav>';
	}
}
