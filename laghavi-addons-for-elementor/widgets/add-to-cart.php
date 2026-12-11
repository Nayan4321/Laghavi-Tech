<?php
/**
 * Add to Cart Button: adds a chosen (or the current) product to the cart through WooCommerce's own AJAX script, with an optional quantity field.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Add to cart widget.
 */
class LGAE_Widget_Add_To_Cart extends LGAE_Woo_Widget {

	const LGAE_KEY = 'add-to-cart';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-add-to-cart';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$w = '{{WRAPPER}}';
		$this->start_controls_section( 'section_button', array( 'label' => __( 'Button', 'laghavi-addons-for-elementor' ) ) );
		$this->product_source_controls();
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Add to cart', 'laghavi-addons-for-elementor' ),
				'description' => __( 'Leave empty for the WooCommerce text. Products with options (e.g. sizes) link to the product page.', 'laghavi-addons-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$this->sw( 'show_qty', __( 'Quantity field', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'show_icon', __( 'Cart icon', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'icon_pos',
			array(
				'label'     => __( 'Icon position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'before',
				'options'   => array(
					'before' => __( 'Before the text', 'laghavi-addons-for-elementor' ),
					'after'  => __( 'After the text', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'show_icon' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'flex-start',
				'options'              => array(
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
					'stretch'    => array(
						'title' => __( 'Full width', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-justify',
					),
				),
				'selectors_dictionary' => array(
					'flex-start' => 'flex-start; --lgae-atc-grow: 0',
					'center'     => 'center; --lgae-atc-grow: 0',
					'flex-end'   => 'flex-end; --lgae-atc-grow: 0',
					'stretch'    => 'stretch; --lgae-atc-grow: 1',
				),
				'selectors'            => array( $w => '--lgae-atc-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->typo( 'btn_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-add-to-cart__button' );
		$this->padding( 'btn_pad', __( 'Padding', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-add-to-cart .lgae-add-to-cart__button' );
		$this->slider( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-radius: {{SIZE}}{{UNIT}};' ), 60 );
		$this->slider( 'icon_size', __( 'Icon size', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-icon: {{SIZE}}{{UNIT}};' ), 40, array( 'condition' => array( 'show_icon' => 'yes' ) ) );
		$this->border( 'btn_border', '{{WRAPPER}} .lgae-add-to-cart .lgae-add-to-cart__button' );
		$this->shadow( 'btn_shadow', '{{WRAPPER}} .lgae-add-to-cart .lgae-add-to-cart__button' );
		$this->start_controls_tabs( 'btn_tabs' );
		$this->start_controls_tab( 'btn_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->colour( 'btn_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-bg: {{VALUE}};' ) );
		$this->colour( 'btn_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-color: {{VALUE}};' ) );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->colour( 'btn_hover_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-hover-bg: {{VALUE}};' ) );
		$this->colour( 'btn_hover_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-hover: {{VALUE}};' ) );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		$this->start_controls_section(
			'section_qty_style',
			array(
				'label'     => __( 'Quantity field', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_qty' => 'yes' ),
			)
		);
		$this->slider( 'qty_gap', __( 'Space before the button', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-gap: {{SIZE}}{{UNIT}};' ), 40 );
		$this->colour( 'qty_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-qty-bg: {{VALUE}};' ) );
		$this->colour( 'qty_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-qty: {{VALUE}};' ) );
		$this->colour( 'qty_border', __( 'Border colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-atc-qty-border: {{VALUE}};' ) );
		$this->end_controls_section();
	}

	/**
	 * Small cart icon.
	 *
	 * @return string
	 */
	private static function icon() {
		return '<svg class="lgae-add-to-cart__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 4h2.2l2.3 10.4a1.5 1.5 0 0 0 1.5 1.1h8.4a1.5 1.5 0 0 0 1.4-1l2-6.5H6.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9.5" cy="19.5" r="1.5" fill="currentColor"/><circle cx="17" cy="19.5" r="1.5" fill="currentColor"/></svg>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Choose a product for the button.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$ajax  = $p->supports( 'ajax_add_to_cart' ) && $p->is_purchasable() && $p->is_in_stock();
		$label = ( $ajax && '' !== (string) $s['text'] ) ? (string) $s['text'] : $p->add_to_cart_text();
		$qty   = $ajax && ! empty( $s['show_qty'] ) && ! $p->is_sold_individually();
		$cls   = array( 'button', 'lgae-add-to-cart__button', 'product_type_' . $p->get_type() );
		if ( $p->is_purchasable() && $p->is_in_stock() ) {
			$cls[] = 'add_to_cart_button';
		}
		if ( $ajax ) {
			$cls[] = 'ajax_add_to_cart';
			wp_enqueue_script( 'wc-add-to-cart' );
		}
		$min  = max( 1, (int) $p->get_min_purchase_quantity() );
		$max  = (int) $p->get_max_purchase_quantity();
		$icon = ! empty( $s['show_icon'] ) ? self::icon() : '';
		$text = '<span class="lgae-add-to-cart__text">' . esc_html( $label ) . '</span>';
		$text = 'after' === $s['icon_pos'] ? $text . $icon : $icon . $text;

		echo '<div class="lgae-add-to-cart' . ( $qty ? ' lgae-add-to-cart--qty' : '' ) . '">';
		if ( $qty ) {
			$id = 'lgae-qty-' . $this->get_id();
			echo '<div class="lgae-add-to-cart__qty">';
			echo '<label class="lgae-sr-only" for="' . esc_attr( $id ) . '">' . esc_html__( 'Quantity', 'laghavi-addons-for-elementor' ) . '</label>';
			echo '<button type="button" class="lgae-add-to-cart__step" data-step="-1" aria-label="' . esc_attr__( 'One less', 'laghavi-addons-for-elementor' ) . '" aria-controls="' . esc_attr( $id ) . '">&minus;</button>';
			echo '<input type="number" class="lgae-add-to-cart__input" id="' . esc_attr( $id ) . '" value="' . esc_attr( $min ) . '" min="' . esc_attr( $min ) . '"' . ( $max > 0 ? ' max="' . esc_attr( $max ) . '"' : '' ) . ' step="1" inputmode="numeric" />';
			echo '<button type="button" class="lgae-add-to-cart__step" data-step="1" aria-label="' . esc_attr__( 'One more', 'laghavi-addons-for-elementor' ) . '" aria-controls="' . esc_attr( $id ) . '">+</button>';
			echo '</div>';
		}
		$url = $p->add_to_cart_url();
		if ( $qty && $min > 1 ) {
			$url = add_query_arg( 'quantity', $min, $url );
		}
		printf(
			'<a href="%1$s" data-quantity="%2$d" class="%3$s" data-product_id="%4$d" data-product_sku="%5$s" aria-label="%6$s" rel="nofollow">%7$s</a>',
			esc_url( $url ),
			(int) $min,
			esc_attr( implode( ' ', $cls ) ),
			(int) $p->get_id(),
			esc_attr( $p->get_sku() ),
			esc_attr( wp_strip_all_tags( $p->add_to_cart_description() ) ),
			$text // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped text + fixed SVG.
		);
		echo '</div>';
	}
}
