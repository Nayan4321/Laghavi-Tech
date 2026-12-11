<?php
/**
 * PayPal Button: a "Buy now" or "Donate" button that sends the visitor to PayPal with the site owner's PayPal email.
 * Uses PayPal's standard payment page (no keys, no PayPal script).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;

/**
 * PayPal button widget.
 */
class LGAEP_Widget_Paypal_Button extends LGAE_Widget {

	const LGAE_KEY = 'paypal-button';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-paypal-button';
	}

	/**
	 * Currencies PayPal accepts.
	 *
	 * @return array code => label
	 */
	private static function currencies() {
		$codes = array( 'USD', 'EUR', 'GBP', 'AUD', 'CAD', 'NZD', 'CHF', 'JPY', 'SGD', 'HKD', 'SEK', 'NOK', 'DKK', 'PLN', 'CZK', 'HUF', 'ILS', 'MXN', 'BRL', 'PHP', 'TWD', 'THB', 'MYR', 'INR' );
		return array_combine( $codes, $codes );
	}

	/**
	 * Price with currency sign.
	 *
	 * @param string $amount Amount.
	 * @param string $code   Currency.
	 * @return string
	 */
	private static function price( $amount, $code ) {
		$signs = array(
			'USD' => '$',
			'EUR' => '€',
			'GBP' => '£',
			'AUD' => 'A$',
			'CAD' => 'C$',
			'NZD' => 'NZ$',
			'JPY' => '¥',
			'INR' => '₹',
			'SGD' => 'S$',
			'HKD' => 'HK$',
		);
		$dec   = 'JPY' === $code || 'HUF' === $code || 'TWD' === $code ? 0 : 2;
		$num   = number_format_i18n( (float) $amount, $dec );
		return isset( $signs[ $code ] ) ? $signs[ $code ] . $num : $num . ' ' . $code;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_payment', array( 'label' => __( 'Payment', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'pay_type',
			array(
				'label'   => __( 'Type', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'buy',
				'options' => array(
					'buy'    => __( 'Buy now', 'laghavi-addons-pro-for-elementor' ),
					'donate' => __( 'Donation', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'business',
			array(
				'label'       => __( 'Your PayPal email', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'payments@example.com',
				'description' => __( 'The email of the PayPal account that receives the money (or its merchant ID).', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'item_name',
			array(
				'label'       => __( 'Item name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Online workshop ticket', 'laghavi-addons-pro-for-elementor' ),
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'item_number',
			array(
				'label'   => __( 'Item number (SKU)', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'amount',
			array(
				'label'       => __( 'Price', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '25.00',
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'For donations, leave empty to let the visitor choose the amount.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'currency',
			array(
				'label'   => __( 'Currency', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'USD',
				'options' => self::currencies(),
			)
		);
		$this->add_control(
			'quantity',
			array(
				'label'     => __( 'Quantity', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'min'       => 1,
				'condition' => array( 'pay_type' => 'buy' ),
			)
		);
		$this->add_control(
			'choose_qty',
			array(
				'label'        => __( 'Let the buyer change the quantity on PayPal', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'pay_type' => 'buy' ),
			)
		);
		$this->add_control(
			'shipping',
			array(
				'label'     => __( 'Shipping address', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1',
				'options'   => array(
					'0' => __( 'Ask, but optional', 'laghavi-addons-pro-for-elementor' ),
					'1' => __( 'Do not ask', 'laghavi-addons-pro-for-elementor' ),
					'2' => __( 'Required', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'pay_type' => 'buy' ),
			)
		);
		$this->add_control(
			'return_url',
			array(
				'label'       => __( 'After paying, go to', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com/thank-you/',
				'options'     => false,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'cancel_url',
			array(
				'label'       => __( 'If cancelled, go to', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com/',
				'options'     => false,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'sandbox',
			array(
				'label'        => __( 'Test mode (PayPal sandbox)', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'new_tab',
			array(
				'label'        => __( 'Open PayPal in a new tab', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_btn', array( 'label' => __( 'Button', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Buy now', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'show_price',
			array(
				'label'        => __( 'Show the price on the button', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'default'     => array(
					'value'   => 'fab fa-paypal',
					'library' => 'fa-brands',
				),
			)
		);
		$this->add_control(
			'note',
			array(
				'label'   => __( 'Small text below', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Secure payment with PayPal or card', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Position', 'laghavi-addons-pro-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'flex-start',
				'options'              => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
					'stretch'    => array(
						'title' => __( 'Full width', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'selectors_dictionary' => array(
					'flex-start' => 'align-items: flex-start; text-align: left;',
					'center'     => 'align-items: center; text-align: center;',
					'flex-end'   => 'align-items: flex-end; text-align: right;',
					'stretch'    => 'align-items: stretch; text-align: center;',
				),
				'selectors'            => array( '{{WRAPPER}} .lgaep-paypal' => '{{VALUE}}' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_type',
				'selector' => '{{WRAPPER}} .lgaep-paypal button.lgaep-paypal__btn:not(#lgaep)',
			)
		);
		foreach ( array(
			'btn_text'       => array( __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-pp-text' ),
			'btn_bg'         => array( __( 'Background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-pp-bg' ),
			'btn_text_hover' => array( __( 'Text colour on hover', 'laghavi-addons-pro-for-elementor' ), '--lgaep-pp-text-hover' ),
			'btn_bg_hover'   => array( __( 'Background on hover', 'laghavi-addons-pro-for-elementor' ), '--lgaep-pp-bg-hover' ),
			'note_color'     => array( __( 'Small text colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-pp-note' ),
		) as $id => $c ) {
			$this->add_control(
				$id,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .lgaep-paypal' => $c[1] . ': {{VALUE}};' ),
				)
			);
		}
		$this->add_responsive_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-paypal' => '--lgaep-pp-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'btn_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-paypal button.lgaep-paypal__btn:not(#lgaep)' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'btn_shadow',
				'selector' => '{{WRAPPER}} .lgaep-paypal button.lgaep-paypal__btn:not(#lgaep)',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$donate   = 'donate' === $s['pay_type'];
		$business = trim( (string) $s['business'] );
		$valid    = is_email( $business ) || preg_match( '/^[A-Z0-9]{8,20}$/', $business );
		$currency = isset( self::currencies()[ $s['currency'] ] ) ? $s['currency'] : 'USD';
		$amount   = preg_replace( '/[^0-9.]/', '', str_replace( ',', '.', (string) $s['amount'] ) );
		$amount   = '' !== $amount && (float) $amount > 0 ? number_format( (float) $amount, 2, '.', '' ) : '';
		$text     = '' !== trim( (string) $s['text'] ) ? $s['text'] : ( $donate ? __( 'Donate', 'laghavi-addons-pro-for-elementor' ) : __( 'Buy now', 'laghavi-addons-pro-for-elementor' ) );
		$action   = 'yes' === $s['sandbox'] ? 'https://www.sandbox.paypal.com/cgi-bin/webscr' : 'https://www.paypal.com/cgi-bin/webscr';
		$fields   = array(
			'cmd'           => $donate ? '_donations' : '_xclick',
			'business'      => $business,
			'item_name'     => wp_strip_all_tags( (string) $s['item_name'] ),
			'currency_code' => $currency,
			'charset'       => 'utf-8',
		);
		if ( '' !== trim( (string) $s['item_number'] ) ) {
			$fields['item_number'] = sanitize_text_field( $s['item_number'] );
		}
		if ( '' !== $amount ) {
			$fields['amount'] = $amount;
		}
		if ( ! $donate ) {
			$fields['quantity']    = (string) max( 1, (int) $s['quantity'] );
			$fields['no_shipping'] = in_array( (string) $s['shipping'], array( '0', '1', '2' ), true ) ? (string) $s['shipping'] : '1';
			if ( 'yes' === $s['choose_qty'] ) {
				$fields['undefined_quantity'] = '1';
				unset( $fields['quantity'] );
			}
		}
		if ( ! empty( $s['return_url']['url'] ) ) {
			$fields['return'] = esc_url_raw( $s['return_url']['url'] );
		}
		if ( ! empty( $s['cancel_url']['url'] ) ) {
			$fields['cancel_return'] = esc_url_raw( $s['cancel_url']['url'] );
		}

		$new_tab = 'yes' === $s['new_tab'];
		echo '<form class="lgaep-paypal" method="post" action="' . esc_url( $action ) . '"' . ( $new_tab ? ' target="_blank" rel="noopener"' : '' ) . '>';
		if ( $valid ) {
			foreach ( $fields as $k => $v ) {
				echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '" />';
			}
		}
		$label = $text;
		if ( 'yes' === $s['show_price'] && '' !== $amount ) {
			$label .= ' · ' . self::price( $amount, $currency );
		}
		$aria = $new_tab ? ' aria-describedby="' . esc_attr( 'lgaep-pp-' . $this->get_id() ) . '"' : '';
		echo '<button type="' . ( $valid ? 'submit' : 'button' ) . '" class="lgaep-paypal__btn"' . ( $valid ? '' : ' aria-disabled="true"' ) . $aria . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed strings and escaped ID.
		if ( ! empty( $s['icon']['value'] ) ) {
			echo '<span class="lgaep-paypal__icon" aria-hidden="true">';
			Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
		}
		echo '<span class="lgaep-paypal__text">' . esc_html( $label ) . '</span></button>';
		if ( $new_tab ) {
			echo '<span class="screen-reader-text" id="' . esc_attr( 'lgaep-pp-' . $this->get_id() ) . '">' . esc_html__( '(opens PayPal in a new tab)', 'laghavi-addons-pro-for-elementor' ) . '</span>';
		}
		if ( '' !== trim( (string) $s['note'] ) ) {
			echo '<p class="lgaep-paypal__note">' . esc_html( $s['note'] ) . '</p>';
		}
		if ( ! $valid && current_user_can( 'edit_posts' ) ) {
			echo '<p class="lgaep-paypal__setup">' . esc_html__( 'Add your PayPal email in the widget settings to make this button work. Only editors see this note.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		}
		echo '</form>';
	}
}
