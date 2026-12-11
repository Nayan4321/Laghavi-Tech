<?php
/**
 * Scroll Snap: snap the page to each top-level container or section while scrolling (strict or gentle), chosen per
 * page in Elementor's page settings and per device. Pure CSS (scroll-snap), printed only on that page.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

use Elementor\Controls_Manager;

/**
 * Scroll Snap.
 */
class LGAEP_Ext_Scroll_Snap {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAEP_Ext_Pro::boot();
		add_action( 'elementor/documents/register_controls', array( __CLASS__, 'document_controls' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'output' ), 30 );
	}

	/**
	 * Page settings controls.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function document_controls( $document ) {
		if ( ! $document instanceof \Elementor\Core\DocumentTypes\PageBase ) {
			return;
		}
		$document->start_controls_section(
			'lgaep_section_snap',
			array(
				'label' => __( 'Scroll Snap', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);
		$document->add_control(
			'lgaep_snap',
			array(
				'label'       => __( 'Snap to sections', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''          => __( 'Off', 'laghavi-addons-pro-for-elementor' ),
					'proximity' => __( 'Gently, when close to a section', 'laghavi-addons-pro-for-elementor' ),
					'mandatory' => __( 'Always', 'laghavi-addons-pro-for-elementor' ),
				),
				'description' => __( 'Each top-level container or section becomes a stop while scrolling. "Always" suits full-screen sections; use "Gently" when sections are taller than the screen. Shown on the live page after saving.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$document->add_control(
			'lgaep_snap_align',
			array(
				'label'     => __( 'Line up', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'start',
				'options'   => array(
					'start'  => __( 'Top of the section with the top of the screen', 'laghavi-addons-pro-for-elementor' ),
					'center' => __( 'Middle of the section with the middle of the screen', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'lgaep_snap!' => '' ),
			)
		);
		$document->add_control(
			'lgaep_snap_devices',
			array(
				'label'       => __( 'Snap on', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => LGAEP_Ext_Pro::devices(),
				'default'     => array( 'desktop', 'tablet', 'mobile' ),
				'condition'   => array( 'lgaep_snap!' => '' ),
			)
		);
		$document->end_controls_section();
	}

	/**
	 * Breakpoints (max widths of mobile and tablet).
	 *
	 * @return array
	 */
	private static function breakpoints() {
		$out = array(
			'mobile' => 767,
			'tablet' => 1024,
		);
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->breakpoints ) ) {
			foreach ( array_keys( $out ) as $k ) {
				$bp = \Elementor\Plugin::$instance->breakpoints->get_breakpoints( $k );
				if ( $bp && $bp->is_enabled() ) {
					$out[ $k ] = (int) $bp->get_value();
				}
			}
		}
		return $out;
	}

	/**
	 * CSS for one page.
	 *
	 * @param int   $id Page ID.
	 * @param array $s  Page settings.
	 * @return string
	 */
	public static function css( $id, $s ) {
		$type    = isset( $s['lgaep_snap'] ) && in_array( $s['lgaep_snap'], array( 'mandatory', 'proximity' ), true ) ? $s['lgaep_snap'] : '';
		$devices = isset( $s['lgaep_snap_devices'] ) && is_array( $s['lgaep_snap_devices'] ) ? $s['lgaep_snap_devices'] : array( 'desktop', 'tablet', 'mobile' );
		$devices = array_values( array_intersect( array( 'desktop', 'tablet', 'mobile' ), $devices ) );
		if ( '' === $type || ! $devices ) {
			return '';
		}
		$align = isset( $s['lgaep_snap_align'] ) && 'center' === $s['lgaep_snap_align'] ? 'center' : 'start';
		$w     = '.elementor-' . absint( $id );
		$rules = 'html{scroll-snap-type:y ' . $type . ';scroll-padding-top:var(--wp-admin--admin-bar--height,0px)}'
			. $w . '>.e-con,' . $w . '>.elementor-section,' . $w . '>.elementor-section-wrap>.elementor-section,' . $w . '>.elementor-section-wrap>.e-con{scroll-snap-align:' . $align . '}';
		$bp    = self::breakpoints();
		$media = array(
			'mobile'  => '(max-width:' . $bp['mobile'] . 'px)',
			'tablet'  => '(min-width:' . ( $bp['mobile'] + 1 ) . 'px) and (max-width:' . $bp['tablet'] . 'px)',
			'desktop' => '(min-width:' . ( $bp['tablet'] + 1 ) . 'px)',
		);
		$css   = '@media (prefers-reduced-motion:no-preference){';
		if ( 3 === count( $devices ) ) {
			$css .= $rules;
		} else {
			foreach ( $devices as $d ) {
				$css .= '@media ' . $media[ $d ] . '{' . $rules . '}';
			}
		}
		return $css . '}';
	}

	/**
	 * Print the CSS on its page.
	 */
	public static function output() {
		if ( ! is_singular() || LGAEP_Ext_Pro::is_editor() ) {
			return;
		}
		$css = self::css( get_queried_object_id(), LGAEP_Ext_Pro::page_settings() );
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'lgaep-scroll-snap', false, array(), LGAEP_VERSION );
		wp_enqueue_style( 'lgaep-scroll-snap' );
		wp_add_inline_style( 'lgaep-scroll-snap', $css );
	}
}
