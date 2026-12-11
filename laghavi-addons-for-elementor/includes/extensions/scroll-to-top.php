<?php
/**
 * Scroll to Top: a button that appears after the visitor scrolls down and takes them back to the top.
 * Site-wide setting with a per-page switch in Elementor's page settings.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-helpers.php';
require_once __DIR__ . '/ext-settings.php';

/**
 * Scroll to Top.
 */
class LGAE_Ext_Scroll_To_Top {

	/**
	 * Hooks.
	 */
	public static function init() {
		LGAE_Ext::boot();
		LGAE_Ext_Settings::add_group(
			'stt',
			__( 'Scroll to top button', 'laghavi-addons-for-elementor' ),
			array(
				'enable'   => array(
					'type'    => 'checkbox',
					'label'   => __( 'Show the button', 'laghavi-addons-for-elementor' ),
					'default' => 0,
				),
				'icon'     => array(
					'type'    => 'select',
					'label'   => __( 'Icon', 'laghavi-addons-for-elementor' ),
					'default' => 'arrow',
					'options' => array(
						'arrow'   => __( 'Arrow', 'laghavi-addons-for-elementor' ),
						'chevron' => __( 'Chevron', 'laghavi-addons-for-elementor' ),
						'double'  => __( 'Double chevron', 'laghavi-addons-for-elementor' ),
						'caret'   => __( 'Solid triangle', 'laghavi-addons-for-elementor' ),
					),
				),
				'position' => array(
					'type'    => 'select',
					'label'   => __( 'Position', 'laghavi-addons-for-elementor' ),
					'default' => 'right',
					'options' => array(
						'right' => __( 'Bottom right', 'laghavi-addons-for-elementor' ),
						'left'  => __( 'Bottom left', 'laghavi-addons-for-elementor' ),
					),
				),
				'offset_x' => array(
					'type'    => 'number',
					'label'   => __( 'Distance from the side (px)', 'laghavi-addons-for-elementor' ),
					'default' => 24,
					'max'     => 300,
				),
				'offset_y' => array(
					'type'    => 'number',
					'label'   => __( 'Distance from the bottom (px)', 'laghavi-addons-for-elementor' ),
					'default' => 24,
					'max'     => 300,
				),
				'after'    => array(
					'type'    => 'number',
					'label'   => __( 'Show after scrolling (px)', 'laghavi-addons-for-elementor' ),
					'default' => 400,
					'max'     => 10000,
				),
				'size'     => array(
					'type'    => 'number',
					'label'   => __( 'Button size (px)', 'laghavi-addons-for-elementor' ),
					'default' => 48,
					'min'     => 28,
					'max'     => 120,
				),
				'shape'    => array(
					'type'    => 'select',
					'label'   => __( 'Shape', 'laghavi-addons-for-elementor' ),
					'default' => 'circle',
					'options' => array(
						'circle'  => __( 'Circle', 'laghavi-addons-for-elementor' ),
						'rounded' => __( 'Rounded square', 'laghavi-addons-for-elementor' ),
						'square'  => __( 'Square', 'laghavi-addons-for-elementor' ),
					),
				),
				'bg'       => array(
					'type'    => 'color',
					'label'   => __( 'Background', 'laghavi-addons-for-elementor' ),
					'default' => '#111827',
				),
				'fg'       => array(
					'type'    => 'color',
					'label'   => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
					'default' => '#ffffff',
				),
				'bg_hover' => array(
					'type'    => 'color',
					'label'   => __( 'Background on hover', 'laghavi-addons-for-elementor' ),
					'default' => '#7c3aed',
				),
				'mobile'   => array(
					'type'    => 'checkbox',
					'label'   => __( 'Show on phones', 'laghavi-addons-for-elementor' ),
					'default' => 1,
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
		LGAE_Ext_Settings::switch_control( $d, 'lgae_stt', __( 'Scroll to top button', 'laghavi-addons-for-elementor' ) );
	}

	/**
	 * Is the button on for this request?
	 *
	 * @return bool
	 */
	private static function active() {
		if ( is_admin() || is_feed() || is_embed() ) {
			return false;
		}
		$o = LGAE_Ext_Settings::get( 'stt' );
		return LGAE_Ext_Settings::is_on( 'lgae_stt', ! empty( $o['enable'] ) );
	}

	/**
	 * Files and colours.
	 */
	public static function assets() {
		if ( ! self::active() ) {
			return;
		}
		$o = LGAE_Ext_Settings::get( 'stt' );
		LGAE_Ext::enqueue( 'scroll-to-top' );
		$css = sprintf(
			'.lgae-stt{--lgae-stt-bg:%1$s;--lgae-stt-fg:%2$s;--lgae-stt-bg-hover:%3$s;--lgae-stt-size:%4$dpx;--lgae-stt-x:%5$dpx;--lgae-stt-y:%6$dpx;}',
			esc_attr( $o['bg'] ),
			esc_attr( $o['fg'] ),
			esc_attr( $o['bg_hover'] ),
			(int) $o['size'],
			(int) $o['offset_x'],
			(int) $o['offset_y']
		);
		wp_add_inline_style( 'lgae-ext-scroll-to-top', $css );
	}

	/**
	 * Icon SVG.
	 *
	 * @param string $icon Icon key.
	 * @return string
	 */
	private static function icon( $icon ) {
		$paths = array(
			'arrow'   => '<path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>',
			'chevron' => '<path d="M6 15l6-6 6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>',
			'double'  => '<path d="M6 13l6-6 6 6M6 19l6-6 6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>',
			'caret'   => '<path d="M12 7l7 9H5z" fill="currentColor"/>',
		);
		$p     = isset( $paths[ $icon ] ) ? $paths[ $icon ] : $paths['arrow'];
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false">' . $p . '</svg>';
	}

	/**
	 * The button.
	 */
	public static function output() {
		if ( ! self::active() ) {
			return;
		}
		$o   = LGAE_Ext_Settings::get( 'stt' );
		$cls = 'lgae-stt lgae-stt--' . ( 'left' === $o['position'] ? 'left' : 'right' ) . ' lgae-stt--' . sanitize_html_class( $o['shape'] ) . ( empty( $o['mobile'] ) ? ' lgae-stt--no-mobile' : '' );
		echo '<button type="button" class="' . esc_attr( $cls ) . '" data-after="' . esc_attr( (int) $o['after'] ) . '" aria-label="' . esc_attr__( 'Back to the top', 'laghavi-addons-for-elementor' ) . '">';
		echo self::icon( $o['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG markup.
		echo '</button>';
	}
}
