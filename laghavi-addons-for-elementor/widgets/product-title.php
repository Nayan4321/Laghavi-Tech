<?php
/**
 * Product Title: the name of the current (or a chosen) product.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Text_Shadow;

/**
 * Product title widget.
 */
class LGAE_Widget_Product_Title extends LGAE_Woo_Single_Widget {

	const LGAE_KEY = 'product-title';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-title';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_product_section( __( 'Title', 'laghavi-addons-for-elementor' ) );
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h1',
				'options' => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'p'    => 'p',
					'span' => 'span',
				),
			)
		);
		$this->sw( 'link', __( 'Link to the product', 'laghavi-addons-for-elementor' ), '' );
		$this->end_controls_section();

		$this->text_style_section( '{{WRAPPER}} .lgae-product-title, {{WRAPPER}} .lgae-product-title a', __( 'Title', 'laghavi-addons-for-elementor' ) );
		$this->start_injection(
			array(
				'of' => 'text_type_typography',
				'at' => 'before',
			)
		);
		$this->colour( 'hover_color', __( 'Link colour on hover', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}} .lgae-product-title a:hover, {{WRAPPER}} .lgae-product-title a:focus' => 'color: {{VALUE}};' ), array( 'condition' => array( 'link' => 'yes' ) ) );
		$this->end_injection();
		$this->start_controls_section(
			'section_shadow',
			array(
				'label' => __( 'Text shadow', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'text_shadow',
				'selector' => '{{WRAPPER}} .lgae-product-title',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Add a product to see its title.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$tag  = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p', 'span' ), true ) ? $s['tag'] : 'h1';
		$name = esc_html( $p->get_name() );
		if ( ! empty( $s['link'] ) ) {
			$name = '<a href="' . esc_url( $p->get_permalink() ) . '">' . $name . '</a>';
		}
		echo '<' . esc_html( $tag ) . ' class="lgae-product-title">' . $name . '</' . esc_html( $tag ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	}
}
