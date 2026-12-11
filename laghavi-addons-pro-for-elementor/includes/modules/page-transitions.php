<?php
/**
 * Page Transitions: a coloured layer that reveals each page as it opens and covers it when the visitor follows a
 * link to another page of the site, with an optional preloader (spinner, dots, bar or logo).
 * Site-wide under Laghavi Addons › Extensions settings, and per page in Elementor's page settings.
 * Visitors who ask for less motion get no animation; without JavaScript the layer hides itself.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;

/**
 * Page Transitions.
 */
class LGAEP_Ext_Page_Transitions {

	const GROUP = 'lgaep_pt';

	/**
	 * Printed already.
	 *
	 * @var bool
	 */
	private static $printed = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		if ( ! LGAEP_Ext_Pro::load_ext_settings() ) {
			return;
		}
		LGAE_Ext_Settings::add_group(
			self::GROUP,
			__( 'Page transitions', 'laghavi-addons-pro-for-elementor' ),
			array(
				'enable'   => array(
					'type'    => 'checkbox',
					'label'   => __( 'Use page transitions', 'laghavi-addons-pro-for-elementor' ),
					'default' => 0,
				),
				'where'    => array(
					'type'    => 'select',
					'label'   => __( 'Use on', 'laghavi-addons-pro-for-elementor' ),
					'default' => 'all',
					'options' => array(
						'all'       => __( 'Every page of the site', 'laghavi-addons-pro-for-elementor' ),
						'elementor' => __( 'Only pages built with Elementor', 'laghavi-addons-pro-for-elementor' ),
					),
				),
				'effect'   => array(
					'type'    => 'select',
					'label'   => __( 'Effect', 'laghavi-addons-pro-for-elementor' ),
					'default' => 'fade',
					'options' => self::effects(),
				),
				'duration' => array(
					'type'    => 'number',
					'label'   => __( 'Duration (milliseconds)', 'laghavi-addons-pro-for-elementor' ),
					'default' => 500,
					'min'     => 100,
					'max'     => 2000,
				),
				'color'    => array(
					'type'    => 'color',
					'label'   => __( 'Layer colour', 'laghavi-addons-pro-for-elementor' ),
					'default' => '#111827',
				),
				'loader'   => array(
					'type'    => 'select',
					'label'   => __( 'Preloader', 'laghavi-addons-pro-for-elementor' ),
					'default' => 'spinner',
					'options' => self::loaders(),
				),
				'loader_color' => array(
					'type'    => 'color',
					'label'   => __( 'Preloader colour', 'laghavi-addons-pro-for-elementor' ),
					'default' => '#ffffff',
				),
				'logo'     => array(
					'type'    => 'text',
					'label'   => __( 'Logo image URL (for the logo preloader)', 'laghavi-addons-pro-for-elementor' ),
					'default' => '',
					'help'    => __( 'Copy the file URL of an image from the Media Library.', 'laghavi-addons-pro-for-elementor' ),
				),
			),
			array( __CLASS__, 'document_controls' )
		);
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'wp_body_open', array( __CLASS__, 'output' ), 0 );
		add_action( 'wp_footer', array( __CLASS__, 'output' ), 0 );
	}

	/**
	 * Effects.
	 *
	 * @return array
	 */
	public static function effects() {
		return array(
			'fade'        => __( 'Fade', 'laghavi-addons-pro-for-elementor' ),
			'slide-up'    => __( 'Slide up', 'laghavi-addons-pro-for-elementor' ),
			'slide-down'  => __( 'Slide down', 'laghavi-addons-pro-for-elementor' ),
			'slide-left'  => __( 'Slide to the left', 'laghavi-addons-pro-for-elementor' ),
			'slide-right' => __( 'Slide to the right', 'laghavi-addons-pro-for-elementor' ),
			'circle'      => __( 'Circle', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Preloaders.
	 *
	 * @return array
	 */
	public static function loaders() {
		return array(
			'none'    => __( 'None', 'laghavi-addons-pro-for-elementor' ),
			'spinner' => __( 'Spinner', 'laghavi-addons-pro-for-elementor' ),
			'dots'    => __( 'Bouncing dots', 'laghavi-addons-pro-for-elementor' ),
			'bar'     => __( 'Progress bar', 'laghavi-addons-pro-for-elementor' ),
			'logo'    => __( 'Pulsing logo', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Per-page controls (inside "Laghavi page extras").
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function document_controls( $document ) {
		LGAE_Ext_Settings::switch_control( $document, 'lgaep_pt_page', __( 'Page transitions', 'laghavi-addons-pro-for-elementor' ) );
		$document->add_control(
			'lgaep_pt_effect',
			array(
				'label'     => __( 'Transition effect', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array( '' => __( 'Site setting', 'laghavi-addons-pro-for-elementor' ) ) + self::effects(),
				'condition' => array( 'lgaep_pt_page!' => 'off' ),
			)
		);
		$document->add_control(
			'lgaep_pt_loader',
			array(
				'label'     => __( 'Preloader', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array( '' => __( 'Site setting', 'laghavi-addons-pro-for-elementor' ) ) + self::loaders(),
				'condition' => array( 'lgaep_pt_page!' => 'off' ),
			)
		);
	}

	/**
	 * Settings for this request, or null when off.
	 *
	 * @return array|null
	 */
	public static function current() {
		static $cache = false;
		if ( false !== $cache ) {
			return $cache;
		}
		$cache = null;
		if ( is_admin() || LGAEP_Ext_Pro::is_editor() || is_feed() || is_embed() ) {
			return null;
		}
		$s  = LGAE_Ext_Settings::get( self::GROUP );
		$on = ! empty( $s['enable'] );
		if ( $on && 'elementor' === $s['where'] ) {
			$on = is_singular() && 'builder' === get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true );
		}
		if ( ! LGAE_Ext_Settings::is_on( 'lgaep_pt_page', $on ) ) {
			return null;
		}
		$effect = LGAE_Ext_Settings::page( 'lgaep_pt_effect' );
		$loader = LGAE_Ext_Settings::page( 'lgaep_pt_loader' );
		if ( $effect && isset( self::effects()[ $effect ] ) ) {
			$s['effect'] = $effect;
		}
		if ( $loader && isset( self::loaders()[ $loader ] ) ) {
			$s['loader'] = $loader;
		}
		$cache = $s;
		return $cache;
	}

	/**
	 * Files.
	 */
	public static function assets() {
		if ( self::current() ) {
			LGAEP_Ext_Pro::enqueue( 'page-transitions' );
		}
	}

	/**
	 * The layer, right after <body> (or in the footer for themes without wp_body_open).
	 */
	public static function output() {
		$s = self::current();
		if ( ! $s || self::$printed ) {
			return;
		}
		self::$printed = true;
		$effect = isset( self::effects()[ $s['effect'] ] ) ? $s['effect'] : 'fade';
		$loader = isset( self::loaders()[ $s['loader'] ] ) ? $s['loader'] : 'none';
		$dur    = max( 100, min( 2000, (int) $s['duration'] ) );
		$style  = '--lgaep-pt-bg:' . ( sanitize_hex_color( $s['color'] ) ? sanitize_hex_color( $s['color'] ) : '#111827' ) . ';--lgaep-pt-fg:' . ( sanitize_hex_color( $s['loader_color'] ) ? sanitize_hex_color( $s['loader_color'] ) : '#ffffff' ) . ';--lgaep-pt-dur:' . $dur . 'ms;';
		echo '<div class="lgaep-pt lgaep-pt--' . esc_attr( $effect ) . '" style="' . esc_attr( $style ) . '" data-duration="' . esc_attr( $dur ) . '" aria-hidden="true">';
		if ( 'logo' === $loader && '' !== trim( (string) $s['logo'] ) ) {
			echo '<img class="lgaep-pt__logo" src="' . esc_url( $s['logo'] ) . '" alt="" />';
		} elseif ( 'dots' === $loader ) {
			echo '<span class="lgaep-pt__dots"><i></i><i></i><i></i></span>';
		} elseif ( 'none' !== $loader && 'logo' !== $loader ) {
			echo '<span class="lgaep-pt__' . esc_attr( $loader ) . '"></span>';
		}
		echo '</div><noscript><style>.lgaep-pt{display:none!important}</style></noscript>';
	}
}
