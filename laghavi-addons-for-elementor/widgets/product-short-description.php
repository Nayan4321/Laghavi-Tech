<?php
/**
 * Product Short Description: the short description (excerpt) of the current (or a chosen) product.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product Short Description widget.
 */
class LGAE_Widget_Product_Short_Description extends LGAE_Woo_Single_Widget {

	const LGAE_KEY = 'product-short-description';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-description';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_product_section( __( 'Text', 'laghavi-addons-for-elementor' ) );
		$this->add_control(
			'words',
			array(
				'label'       => __( 'Shorten to (words)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'description' => __( '0 = show all the text with its formatting.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->text_style_section( '{{WRAPPER}} .lgae-product-short-description', __( 'Text', 'laghavi-addons-for-elementor' ) );
		$this->start_injection(
			array(
				'of' => 'text_type_typography',
				'at' => 'after',
			)
		);
		$this->colour( 'link_color', __( 'Link colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}} .lgae-product-short-description a' => 'color: {{VALUE}};' ) );
		$this->slider( 'para_space', __( 'Space between paragraphs', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}} .lgae-product-short-description p' => 'margin-bottom: {{SIZE}}{{UNIT}};' ), 60 );
		$this->end_injection();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Add a product to see its text.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$text = (string) $p->get_short_description();
		if ( '' === trim( $text ) ) {
			self::editor_note( __( 'This product has no text here yet.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$words = absint( $s['words'] );
		echo '<div class="lgae-product-short-description">';
		if ( $words > 0 ) {
			echo '<p>' . esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), $words ) ) . '</p>';
		} else {
			echo wp_kses_post( wc_format_content( $text ) );
		}
		echo '</div>';
	}
}
