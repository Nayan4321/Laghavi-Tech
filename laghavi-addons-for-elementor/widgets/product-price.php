<?php
/**
 * Product Price: the price of the current (or a chosen) product, with the old price and an optional saving note.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product price widget.
 */
class LGAE_Widget_Product_Price extends LGAE_Woo_Single_Widget {

	const LGAE_KEY = 'product-price';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-price';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_product_section( __( 'Price', 'laghavi-addons-for-elementor' ) );
		$this->add_control(
			'old_layout',
			array(
				'label'   => __( 'Old price', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before the new price', 'laghavi-addons-for-elementor' ),
					'after'  => __( 'After the new price', 'laghavi-addons-for-elementor' ),
					'above'  => __( 'Above the new price', 'laghavi-addons-for-elementor' ),
					'hide'   => __( 'Hide', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->sw( 'show_saving', __( 'Show the saving', 'laghavi-addons-for-elementor' ), '' );
		$this->add_control(
			'saving_text',
			array(
				'label'       => __( 'Saving text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				/* translators: Keep %s, it becomes the percentage saved. */
				'default'     => __( 'Save %s', 'laghavi-addons-for-elementor' ),
				/* translators: %s: stays as written; it stands for the percentage. */
				'description' => __( '%s becomes the percentage, e.g. 20%.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'show_saving' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$w = '{{WRAPPER}}';
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Price', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->align( 'align', array( $w => 'text-align: {{VALUE}};' ) );
		$this->colour( 'price_color', __( 'Price colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-price: {{VALUE}};' ) );
		$this->typo( 'price_type', __( 'Price font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-price' );
		$this->colour( 'old_color', __( 'Old price colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-price-old: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->typo( 'old_type', __( 'Old price font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-price del' );
		$this->slider( 'old_gap', __( 'Space between prices', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-price-gap: {{SIZE}}{{UNIT}};' ), 40 );
		$this->colour( 'saving_bg', __( 'Saving background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-price-save-bg: {{VALUE}};' ), array( 'separator' => 'before', 'condition' => array( 'show_saving' => 'yes' ) ) );
		$this->colour( 'saving_color', __( 'Saving text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-price-save: {{VALUE}};' ), array( 'condition' => array( 'show_saving' => 'yes' ) ) );
		$this->typo( 'saving_type', __( 'Saving font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-price__save', array( 'condition' => array( 'show_saving' => 'yes' ) ) );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Add a product to see its price.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$html = $p->get_price_html();
		if ( '' === $html ) {
			return;
		}
		$layout = in_array( $s['old_layout'], array( 'before', 'after', 'above', 'hide' ), true ) ? $s['old_layout'] : 'before';
		echo '<div class="lgae-product-price lgae-product-price--old-' . esc_attr( $layout ) . '">';
		echo '<span class="lgae-product-price__amount">' . wp_kses_post( $html ) . '</span>';
		if ( ! empty( $s['show_saving'] ) && $p->is_on_sale() ) {
			$pct = 0;
			$ids = $p->is_type( 'variable' ) ? $p->get_visible_children() : array( $p->get_id() );
			foreach ( $ids as $cid ) {
				$c = $p->is_type( 'variable' ) ? wc_get_product( $cid ) : $p;
				if ( $c && (float) $c->get_regular_price() > 0 && '' !== $c->get_sale_price() ) {
					$pct = max( $pct, round( ( (float) $c->get_regular_price() - (float) $c->get_sale_price() ) / (float) $c->get_regular_price() * 100 ) );
				}
			}
			if ( $pct > 0 ) {
				$fmt = '' !== (string) $s['saving_text'] ? (string) $s['saving_text'] : '-%s';
				echo '<span class="lgae-product-price__save">' . esc_html( str_replace( '%s', $pct . '%', $fmt ) ) . '</span>';
			}
		}
		echo '</div>';
	}
}
