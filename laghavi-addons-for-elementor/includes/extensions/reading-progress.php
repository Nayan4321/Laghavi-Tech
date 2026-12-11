<?php
/**
 * Reading Progress Bar: a thin bar at the top or bottom of the window that fills as the visitor scrolls.
 * Site-wide setting with a per-page switch in Elementor's page settings.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';
require_once __DIR__ . '/ext-settings.php';

use Elementor\Controls_Manager;

/**
 * Reading Progress Bar.
 */
class LGAE_Ext_Reading_Progress {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext_Settings::add_group(
			'rp',
			__( 'Reading progress bar', 'laghavi-addons-for-elementor' ),
			array(
				'enable'   => array(
					'type'    => 'checkbox',
					'label'   => __( 'Show the bar', 'laghavi-addons-for-elementor' ),
					'default' => 0,
				),
				'where'    => array(
					'type'    => 'select',
					'label'   => __( 'Show on', 'laghavi-addons-for-elementor' ),
					'default' => 'post',
					'options' => array(
						'post'     => __( 'Blog posts', 'laghavi-addons-for-elementor' ),
						'singular' => __( 'All single posts and pages', 'laghavi-addons-for-elementor' ),
						'all'      => __( 'Every page of the site', 'laghavi-addons-for-elementor' ),
					),
				),
				'position' => array(
					'type'    => 'select',
					'label'   => __( 'Position', 'laghavi-addons-for-elementor' ),
					'default' => 'top',
					'options' => array(
						'top'    => __( 'Top of the window', 'laghavi-addons-for-elementor' ),
						'bottom' => __( 'Bottom of the window', 'laghavi-addons-for-elementor' ),
					),
				),
				'height'   => array(
					'type'    => 'number',
					'label'   => __( 'Height (px)', 'laghavi-addons-for-elementor' ),
					'default' => 4,
					'min'     => 1,
					'max'     => 20,
				),
				'color'    => array(
					'type'    => 'color',
					'label'   => __( 'Bar colour', 'laghavi-addons-for-elementor' ),
					'default' => '#7c3aed',
				),
				'track'    => array(
					'type'    => 'color',
					'label'   => __( 'Track colour', 'laghavi-addons-for-elementor' ),
					'default' => '#e5e7eb',
				),
				'show_track' => array(
					'type'    => 'checkbox',
					'label'   => __( 'Show the track', 'laghavi-addons-for-elementor' ),
					'default' => 0,
				),
			),
			array( __CLASS__, 'document_controls' )
		);
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'output' ), 5 );
	}

	/**
	 * Page settings.
	 *
	 * @param \Elementor\Core\Base\Document $d Document.
	 */
	public static function document_controls( $d ) {
		LGAE_Ext_Settings::switch_control( $d, 'lgae_rp', __( 'Reading progress bar', 'laghavi-addons-for-elementor' ) );
		$d->add_control(
			'lgae_rp_color',
			array(
				'label'     => __( 'Bar colour on this page', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'condition' => array( 'lgae_rp!' => 'off' ),
			)
		);
	}

	/**
	 * Is the bar on for this request?
	 *
	 * @return bool
	 */
	private static function active() {
		if ( is_admin() || is_feed() || is_embed() ) {
			return false;
		}
		$o = LGAE_Ext_Settings::get( 'rp' );
		switch ( $o['where'] ) {
			case 'all':
				$here = true;
				break;
			case 'singular':
				$here = is_singular();
				break;
			default:
				$here = is_singular( 'post' );
		}
		return LGAE_Ext_Settings::is_on( 'lgae_rp', ! empty( $o['enable'] ) && $here );
	}

	/**
	 * Files and colours.
	 */
	public static function assets() {
		if ( ! self::active() ) {
			return;
		}
		$o     = LGAE_Ext_Settings::get( 'rp' );
		$color = sanitize_hex_color( (string) LGAE_Ext_Settings::page( 'lgae_rp_color' ) );
		$color = $color ? $color : $o['color'];
		LGAE_Ext::enqueue( 'reading-progress' );
		$css = sprintf(
			':root{--lgae-rp-color:%1$s;--lgae-rp-track:%2$s;--lgae-rp-h:%3$dpx;}',
			esc_attr( $color ),
			esc_attr( empty( $o['show_track'] ) ? 'transparent' : $o['track'] ),
			(int) $o['height']
		);
		wp_add_inline_style( 'lgae-ext-reading-progress', $css );
	}

	/**
	 * The bar.
	 */
	public static function output() {
		if ( ! self::active() ) {
			return;
		}
		$o   = LGAE_Ext_Settings::get( 'rp' );
		$pos = 'bottom' === $o['position'] ? 'bottom' : 'top';
		echo '<div class="lgae-rp lgae-rp--' . esc_attr( $pos ) . '" role="progressbar" aria-label="' . esc_attr__( 'Reading progress', 'laghavi-addons-for-elementor' ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span class="lgae-rp__bar"></span></div>';
	}
}
