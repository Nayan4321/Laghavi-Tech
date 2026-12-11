<?php
/**
 * Product Stock: in stock / out of stock / on backorder with an icon, the quantity left and an optional stock bar.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product stock widget.
 */
class LGAE_Widget_Product_Stock extends LGAE_Woo_Single_Widget {

	const LGAE_KEY = 'product-stock';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-stock';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_product_section( __( 'Stock', 'laghavi-addons-for-elementor' ) );
		$this->add_control(
			'in_text',
			array(
				'label'   => __( 'In stock text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'In stock', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'count_text',
			array(
				'label'       => __( 'Text with quantity', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				/* translators: Keep %s, it becomes the quantity in stock. */
				'default'     => __( 'Only %s left in stock', 'laghavi-addons-for-elementor' ),
				/* translators: %s: stays as written; it stands for the quantity. */
				'description' => __( 'Used when the product manages its stock. %s becomes the quantity.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'out_text',
			array(
				'label'   => __( 'Out of stock text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Out of stock', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'back_text',
			array(
				'label'   => __( 'Backorder text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Available on backorder', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->sw( 'show_icon', __( 'Icon', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_bar', __( 'Stock bar (when the stock is managed)', 'laghavi-addons-for-elementor' ), '' );
		$this->add_control(
			'bar_full',
			array(
				'label'       => __( 'A full bar means', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'default'     => 50,
				'description' => __( 'Number of items in stock that fills the bar.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'show_bar' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$w = '{{WRAPPER}}';
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Stock', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->align( 'align', array( $w => 'text-align: {{VALUE}};' ) );
		$this->colour( 'in_color', __( 'In stock colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-stock-in: {{VALUE}};' ) );
		$this->colour( 'out_color', __( 'Out of stock colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-stock-out: {{VALUE}};' ) );
		$this->colour( 'back_color', __( 'Backorder colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-stock-back: {{VALUE}};' ) );
		$this->typo( 'text_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-stock__text' );
		$this->slider( 'icon_size', __( 'Icon size', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-stock-icon: {{SIZE}}{{UNIT}};' ), 40, array( 'condition' => array( 'show_icon' => 'yes' ) ) );
		$this->colour( 'bar_bg', __( 'Bar background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-stock-bar-bg: {{VALUE}};' ), array( 'separator' => 'before', 'condition' => array( 'show_bar' => 'yes' ) ) );
		$this->slider( 'bar_height', __( 'Bar height', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-stock-bar-h: {{SIZE}}{{UNIT}};' ), 20, array( 'condition' => array( 'show_bar' => 'yes' ) ) );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Add a product to see its stock.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$status = $p->get_stock_status();
		$qty    = $p->managing_stock() ? (int) $p->get_stock_quantity() : null;
		if ( 'outofstock' === $status ) {
			$state = 'out';
			$text  = $s['out_text'];
			$icon  = '<path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>';
		} elseif ( 'onbackorder' === $status ) {
			$state = 'back';
			$text  = $s['back_text'];
			$icon  = '<path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/>';
		} else {
			$state = 'in';
			$text  = ( null !== $qty && $qty > 0 && '' !== (string) $s['count_text'] ) ? str_replace( '%s', number_format_i18n( $qty ), (string) $s['count_text'] ) : $s['in_text'];
			$icon  = '<path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>';
		}
		echo '<div class="lgae-product-stock lgae-product-stock--' . esc_attr( $state ) . '">';
		echo '<p class="lgae-product-stock__text">';
		if ( ! empty( $s['show_icon'] ) ) {
			echo '<svg class="lgae-product-stock__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $icon . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG markup above.
		}
		echo '<span>' . esc_html( $text ) . '</span></p>';
		if ( ! empty( $s['show_bar'] ) && 'in' === $state && null !== $qty ) {
			$full = max( 1, absint( $s['bar_full'] ) );
			$pct  = max( 2, min( 100, round( $qty / $full * 100 ) ) );
			echo '<div class="lgae-product-stock__bar" aria-hidden="true"><span style="width:' . esc_attr( $pct ) . '%"></span></div>';
		}
		echo '</div>';
	}
}
