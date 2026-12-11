<?php
/**
 * Store Notices: shows WooCommerce's messages ("added to your cart", errors, info) where you place it,
 * styled to match the page.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Store Notices widget.
 */
class LGAEP_Widget_Woo_Notices extends LGAE_Woo_Widget {

	const LGAE_KEY = 'woo-notices';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-info-circle-o';
	}

	/**
	 * Notices belong to the visitor.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-pro-for-elementor/';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Store notices', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->sw( 'icons', __( 'Icons', 'laghavi-addons-pro-for-elementor' ) );
		$this->sw( 'dismiss', __( 'Close button', 'laghavi-addons-pro-for-elementor' ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Visitors only see this when the shop has something to tell them. In the editor you see examples.', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Notices', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->typo( 'text_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-woo-notices__item' );
		$this->slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-wn-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->padding( 'pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-woo-notices__item' );
		foreach ( array(
			'success' => __( 'Success', 'laghavi-addons-pro-for-elementor' ),
			'info'    => __( 'Information', 'laghavi-addons-pro-for-elementor' ),
			'error'   => __( 'Error', 'laghavi-addons-pro-for-elementor' ),
		) as $type => $label ) {
			$this->add_control(
				'head_' . $type,
				array(
					'label'     => $label,
					'type'      => Controls_Manager::HEADING,
					'separator' => 'before',
				)
			);
			/* translators: %s: notice type, e.g. Success. */
			$this->colour( $type . '_bg', sprintf( __( '%s background', 'laghavi-addons-pro-for-elementor' ), $label ), array( '{{WRAPPER}}' => '--lgaep-wn-' . $type . '-bg: {{VALUE}};' ) );
			/* translators: %s: notice type, e.g. Success. */
			$this->colour( $type . '_text', sprintf( __( '%s text', 'laghavi-addons-pro-for-elementor' ), $label ), array( '{{WRAPPER}}' => '--lgaep-wn-' . $type . '-text: {{VALUE}};' ) );
			/* translators: %s: notice type, e.g. Success. */
			$this->colour( $type . '_accent', sprintf( __( '%s accent', 'laghavi-addons-pro-for-elementor' ), $label ), array( '{{WRAPPER}}' => '--lgaep-wn-' . $type . '-accent: {{VALUE}};' ) );
		}
		$this->end_controls_section();
	}

	/**
	 * Notices waiting for this visitor, taken from WooCommerce's queue so they show only here.
	 *
	 * @return array type => list of notices (each with 'notice' and 'data').
	 */
	private static function queued() {
		if ( ! function_exists( 'wc_get_notices' ) || ! WC()->session ) {
			return array();
		}
		$all = wc_get_notices();
		wc_clear_notices();
		return is_array( $all ) ? $all : array();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$notices = self::in_editor()
			? array(
				'success' => array( array( 'notice' => esc_html__( '"Linen shirt" has been added to your cart.', 'laghavi-addons-pro-for-elementor' ) ) ),
				'notice'  => array( array( 'notice' => esc_html__( 'Free delivery on orders over 50.', 'laghavi-addons-pro-for-elementor' ) ) ),
				'error'   => array( array( 'notice' => esc_html__( 'Please enter a valid email address.', 'laghavi-addons-pro-for-elementor' ) ) ),
			)
			: self::queued();
		$roles   = array(
			'success' => 'status',
			'notice'  => 'status',
			'error'   => 'alert',
		);
		$icons   = array(
			'success' => 'M5 12.5l4.5 4.5L19 7.5',
			'notice'  => 'M12 8h.01M11 12h1v5h1',
			'error'   => 'M12 7v6m0 4h.01',
		);
		echo '<div class="lgaep-woo-notices woocommerce-notices-wrapper" data-lgaep-notices>';
		foreach ( $notices as $type => $list ) {
			if ( ! isset( $roles[ $type ] ) || ! $list ) {
				continue;
			}
			$css = 'notice' === $type ? 'info' : $type;
			echo '<ul class="lgaep-woo-notices__list" role="' . esc_attr( $roles[ $type ] ) . '">';
			foreach ( $list as $n ) {
				$text = is_array( $n ) && isset( $n['notice'] ) ? $n['notice'] : (string) $n;
				echo '<li class="lgaep-woo-notices__item lgaep-woo-notices__item--' . esc_attr( $css ) . '">';
				if ( 'yes' === $s['icons'] ) {
					echo '<svg class="lgaep-woo-notices__icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10" fill="currentColor" opacity=".16"/><path d="' . esc_attr( $icons[ $type ] ) . '" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
				}
				echo '<div class="lgaep-woo-notices__text">' . wp_kses_post( $text ) . '</div>';
				if ( 'yes' === $s['dismiss'] ) {
					echo '<button type="button" class="lgaep-woo-notices__close" aria-label="' . esc_attr__( 'Close message', 'laghavi-addons-pro-for-elementor' ) . '"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}
		echo '</div>';
	}
}
