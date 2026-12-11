<?php
/**
 * Product Rating: stars, average and review count of the current (or a chosen) product.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product rating widget.
 */
class LGAE_Widget_Product_Rating extends LGAE_Woo_Single_Widget {

	const LGAE_KEY = 'product-rating';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-rating';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_product_section( __( 'Rating', 'laghavi-addons-for-elementor' ) );
		$this->sw( 'show_value', __( 'Show the average number', 'laghavi-addons-for-elementor' ), '' );
		$this->sw( 'show_count', __( 'Show the number of reviews', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'count_text',
			array(
				'label'       => __( 'Review count text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '(%s)',
				/* translators: %s: stays as written; it stands for the number of reviews. */
				'description' => __( '%s becomes the number of reviews. Leave empty for "(1 review)" / "(3 reviews)".', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'show_count' => 'yes' ),
			)
		);
		$this->sw( 'link_reviews', __( 'Link to the reviews', 'laghavi-addons-for-elementor' ), 'yes', array( 'condition' => array( 'show_count' => 'yes' ) ) );
		$this->sw( 'show_empty', __( 'Show when there are no reviews yet', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Rating', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}}' => '--lgae-rating-align: {{VALUE}};' ),
			)
		);
		$this->colour( 'star_color', __( 'Star colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-star: {{VALUE}};' ) );
		$this->colour( 'star_empty', __( 'Empty star colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-star-empty: {{VALUE}};' ) );
		$this->slider(
			'star_size',
			__( 'Star size', 'laghavi-addons-for-elementor' ),
			array( '{{WRAPPER}}' => '--lgae-star-size: {{SIZE}}{{UNIT}};' ),
			60,
			array(
				'default' => array(
					'size' => 18,
					'unit' => 'px',
				),
			)
		);
		$this->slider( 'gap', __( 'Space between stars and text', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-rating-gap: {{SIZE}}{{UNIT}};' ), 40 );
		$this->colour( 'text_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-rating-text: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->typo( 'text_type', __( 'Text font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-rating__count, {{WRAPPER}} .lgae-product-rating__value' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Add a product to see the rating.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$count = (int) $p->get_review_count();
		if ( ! $count && empty( $s['show_empty'] ) ) {
			return;
		}
		$avg = (float) $p->get_average_rating();
		echo '<div class="lgae-product-rating">';
		echo self::stars( $avg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in stars().
		if ( ! empty( $s['show_value'] ) ) {
			echo '<span class="lgae-product-rating__value">' . esc_html( number_format_i18n( $avg, 1 ) ) . '</span>';
		}
		if ( ! empty( $s['show_count'] ) ) {
			/* translators: %s: number of reviews. */
			$fmt  = '' !== (string) $s['count_text'] ? (string) $s['count_text'] : '(' . _n( '%s review', '%s reviews', $count, 'laghavi-addons-for-elementor' ) . ')';
			$text = false !== strpos( $fmt, '%s' ) ? str_replace( '%s', number_format_i18n( $count ), $fmt ) : $fmt;
			if ( ! empty( $s['link_reviews'] ) ) {
				$url = is_singular( 'product' ) && get_queried_object_id() === $p->get_id() ? '#reviews' : $p->get_permalink() . '#reviews';
				echo '<a class="lgae-product-rating__count" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
			} else {
				echo '<span class="lgae-product-rating__count">' . esc_html( $text ) . '</span>';
			}
		}
		echo '</div>';
	}
}
