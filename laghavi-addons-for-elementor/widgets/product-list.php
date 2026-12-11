<?php
/**
 * Product List: a compact list of products with a small image on the left – good for sidebars and footers.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product list widget.
 */
class LGAE_Widget_Product_List extends LGAE_Woo_Products_Widget {

	const LGAE_KEY = 'product-list';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-bullet-list';
	}

	/**
	 * Styles: own file plus the shared star styles.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		$out = parent::get_style_depends();
		if ( wp_style_is( 'lgae-product-rating', 'registered' ) ) {
			$out[] = 'lgae-product-rating';
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$w = '{{WRAPPER}}';
		$this->query_controls( 4 );

		$this->start_controls_section( 'section_items', array( 'label' => __( 'List items', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'heading',
			array(
				'label'       => __( 'Heading', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'e.g. Best sellers', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '1',
				'options' => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
			)
		);
		$this->sw( 'show_image', __( 'Image', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_category', __( 'Category', 'laghavi-addons-for-elementor' ), '' );
		$this->sw( 'show_rating', __( 'Rating', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_empty_rating', __( 'Show stars without reviews too', 'laghavi-addons-for-elementor' ), '', array( 'condition' => array( 'show_rating' => 'yes' ) ) );
		$this->sw( 'show_price', __( 'Price', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_cart', __( 'Add to cart link', 'laghavi-addons-for-elementor' ), '' );
		$this->sw( 'dividers', __( 'Lines between items', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_item_style',
			array(
				'label' => __( 'Items', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->slider( 'image_size', __( 'Image size', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-img: {{SIZE}}{{UNIT}};' ), 200 );
		$this->slider( 'image_radius', __( 'Image roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-img-radius: {{SIZE}}{{UNIT}};' ), 100 );
		$this->slider( 'gap', __( 'Space between items', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-gap: {{SIZE}}{{UNIT}};' ), 60 );
		$this->colour( 'item_bg', __( 'Item background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-bg: {{VALUE}};' ) );
		$this->colour( 'item_hover_bg', __( 'Item background on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-hover-bg: {{VALUE}};' ) );
		$this->slider( 'item_pad', __( 'Item inner space', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-pad: {{SIZE}}{{UNIT}};' ), 40 );
		$this->slider( 'item_radius', __( 'Item roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-radius: {{SIZE}}{{UNIT}};' ), 30 );
		$this->colour( 'divider', __( 'Line colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-line: {{VALUE}};' ), array( 'condition' => array( 'dividers' => 'yes' ) ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'heading_color', __( 'Heading colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}} .lgae-product-list__heading' => 'color: {{VALUE}};' ) );
		$this->typo( 'heading_type', __( 'Heading font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-list__heading' );
		$this->colour( 'title_color', __( 'Title colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-title: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'title_hover', __( 'Title colour on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-title-hover: {{VALUE}};' ) );
		$this->typo( 'title_type', __( 'Title font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-list__title' );
		$this->colour( 'price_color', __( 'Price colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-price: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->typo( 'price_type', __( 'Price font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-list__price' );
		$this->colour( 'cat_color', __( 'Category colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-cat: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'star_color', __( 'Star colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-star: {{VALUE}};' ) );
		$this->colour( 'link_color', __( 'Add to cart link colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pl-link: {{VALUE}};' ) );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$q = $this->query( $s, 1 );
		if ( ! $q->have_posts() ) {
			self::editor_note( __( 'No products match these settings.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$cols = in_array( (string) $s['columns'], array( '1', '2', '3' ), true ) ? (string) $s['columns'] : '1';
		echo '<div class="lgae-product-list lgae-product-list--cols-' . esc_attr( $cols ) . ( ! empty( $s['dividers'] ) ? ' lgae-product-list--lines' : '' ) . '">';
		if ( '' !== (string) $s['heading'] ) {
			echo '<h3 class="lgae-product-list__heading">' . esc_html( $s['heading'] ) . '</h3>';
		}
		echo '<ul class="lgae-product-list__items">';
		foreach ( $q->posts as $post ) {
			$p = wc_get_product( $post );
			if ( ! $p ) {
				continue;
			}
			$link = $p->get_permalink();
			echo '<li class="lgae-product-list__item">';
			if ( ! empty( $s['show_image'] ) ) {
				$img = $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) ) : wc_placeholder_img( 'woocommerce_gallery_thumbnail' );
				echo '<a class="lgae-product-list__image" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . wp_kses_post( $img ) . '</a>';
			}
			echo '<div class="lgae-product-list__body">';
			if ( ! empty( $s['show_category'] ) ) {
				$terms = get_the_terms( $p->get_id(), 'product_cat' );
				if ( is_array( $terms ) && $terms ) {
					echo '<span class="lgae-product-list__cat">' . esc_html( $terms[0]->name ) . '</span>';
				}
			}
			echo '<a class="lgae-product-list__title" href="' . esc_url( $link ) . '">' . esc_html( $p->get_name() ) . '</a>';
			if ( ! empty( $s['show_rating'] ) && ( $p->get_rating_count() > 0 || ! empty( $s['show_empty_rating'] ) ) ) {
				echo '<span class="lgae-product-list__rating">' . self::stars( $p->get_average_rating() ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in stars().
			}
			if ( ! empty( $s['show_price'] ) && '' !== $p->get_price_html() ) {
				echo '<span class="lgae-product-list__price">' . wp_kses_post( $p->get_price_html() ) . '</span>';
			}
			if ( ! empty( $s['show_cart'] ) ) {
				echo self::cart_button( $p, 'lgae-product-list__cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cart_button().
			}
			echo '</div></li>';
		}
		echo '</ul></div>';
	}
}
