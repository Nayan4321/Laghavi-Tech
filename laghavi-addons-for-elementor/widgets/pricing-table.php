<?php
/**
 * Pricing Table: plan name, price with old price and period, a feature list with included and excluded items, button, ribbon and featured style.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Pricing table widget.
 */
class LGAE_Widget_Pricing_Table extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'pricing-table';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-price-table';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Header ---------- */
		$this->start_controls_section( 'section_header', array( 'label' => __( 'Plan', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'icon',
			array(
				'label' => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'  => Controls_Manager::ICONS,
				'skin'  => 'inline',
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Plan name', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Business', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'subtitle',
			array(
				'label'       => __( 'Short description', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'For growing teams that need more.', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Plan name HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => self::tag_options(),
			)
		);
		$this->end_controls_section();

		/* ---------- Price ---------- */
		$this->start_controls_section( 'section_price', array( 'label' => __( 'Price', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'currency',
			array(
				'label'   => __( 'Currency symbol', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '$',
			)
		);
		$this->add_control(
			'currency_pos',
			array(
				'label'   => __( 'Symbol position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before the price', 'laghavi-addons-for-elementor' ),
					'after'  => __( 'After the price', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'price',
			array(
				'label'   => __( 'Price', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '49.99',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'small_cents',
			array(
				'label'        => __( 'Small raised decimals', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'old_price',
			array(
				'label'   => __( 'Old price (crossed out)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '69',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'period',
			array(
				'label'   => __( 'Period', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( '/month', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'period_pos',
			array(
				'label'   => __( 'Period position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'beside',
				'options' => array(
					'beside' => __( 'Beside the price', 'laghavi-addons-for-elementor' ),
					'below'  => __( 'Below the price', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		/* ---------- Features ---------- */
		$this->start_controls_section( 'section_features', array( 'label' => __( 'Features', 'laghavi-addons-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Feature', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'included',
			array(
				'label'        => __( 'Included', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$r->add_control(
			'tip',
			array(
				'label'       => __( 'Tooltip (optional)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$r->add_control(
			'custom_icon',
			array(
				'label' => __( 'Own icon (optional)', 'laghavi-addons-for-elementor' ),
				'type'  => Controls_Manager::ICONS,
				'skin'  => 'inline',
			)
		);
		$feat = array();
		foreach ( array(
			array( __( 'Unlimited projects', 'laghavi-addons-for-elementor' ), 'yes', '' ),
			array( __( '50 GB storage', 'laghavi-addons-for-elementor' ), 'yes', '' ),
			array( __( 'Priority support', 'laghavi-addons-for-elementor' ), 'yes', __( 'Answers within 4 working hours.', 'laghavi-addons-for-elementor' ) ),
			array( __( 'Custom domain', 'laghavi-addons-for-elementor' ), 'yes', '' ),
			array( __( 'Dedicated manager', 'laghavi-addons-for-elementor' ), '', '' ),
		) as $f ) {
			$feat[] = array(
				'text'     => $f[0],
				'included' => $f[1],
				'tip'      => $f[2],
			);
		}
		$this->add_control(
			'features',
			array(
				'label'       => __( 'Features', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $feat,
				'title_field' => '{{{ text }}}',
			)
		);
		$this->add_control(
			'icon_yes',
			array(
				'label'   => __( 'Icon for included', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-check',
					'library' => 'fa-solid',
				),
				'skin'    => 'inline',
			)
		);
		$this->add_control(
			'icon_no',
			array(
				'label'   => __( 'Icon for not included', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-times',
					'library' => 'fa-solid',
				),
				'skin'    => 'inline',
			)
		);
		$this->add_control(
			'no_style',
			array(
				'label'   => __( 'Not included items', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fade',
				'options' => array(
					'fade'   => __( 'Faded', 'laghavi-addons-for-elementor' ),
					'strike' => __( 'Faded and crossed out', 'laghavi-addons-for-elementor' ),
					'normal' => __( 'Normal', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'dividers',
			array(
				'label'        => __( 'Lines between features', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Button ---------- */
		$this->start_controls_section( 'section_button', array( 'label' => __( 'Button', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'btn_text',
			array(
				'label'   => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Get started', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'btn_link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'default'     => array( 'url' => '#' ),
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$this->add_control(
			'btn_pos',
			array(
				'label'   => __( 'Button position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bottom',
				'options' => array(
					'bottom' => __( 'Below the features', 'laghavi-addons-for-elementor' ),
					'top'    => __( 'Above the features', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'footnote',
			array(
				'label'   => __( 'Small note under the button', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'No credit card needed', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->end_controls_section();

		/* ---------- Ribbon ---------- */
		$this->start_controls_section( 'section_ribbon', array( 'label' => __( 'Ribbon and featured', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'featured',
			array(
				'label'        => __( 'Featured plan (stands out)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'ribbon',
			array(
				'label'   => __( 'Ribbon', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'   => __( 'None', 'laghavi-addons-for-elementor' ),
					'corner' => __( 'Corner ribbon', 'laghavi-addons-for-elementor' ),
					'badge'  => __( 'Badge on the top edge', 'laghavi-addons-for-elementor' ),
					'flag'   => __( 'Flag on the side', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'ribbon_text',
			array(
				'label'     => __( 'Ribbon text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Popular', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'ribbon!' => 'none' ),
			)
		);
		$this->add_control(
			'ribbon_side',
			array(
				'label'     => __( 'Side', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'left'  => __( 'Left', 'laghavi-addons-for-elementor' ),
					'right' => __( 'Right', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'ribbon' => array( 'corner', 'flag' ) ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: box ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'align',
			array(
				'label'        => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::CHOOSE,
				'default'      => 'center',
				'options'      => self::align_options(),
				'prefix_class' => 'lgae-pricing-align-',
			)
		);
		$this->color_control( 'accent', __( 'Main colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-accent', '#e2156b' );
		$this->color_control( 'box_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-bg', '#ffffff' );
		$this->color_control( 'text_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-text', '#4b5563' );
		$this->add_responsive_control(
			'box_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-pricing-table' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->size_control( 'box_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-radius', 60, 18 );
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .lgae-pricing-table',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgae-pricing-table',
			)
		);
		$this->add_control(
			'featured_heading',
			array(
				'label'     => __( 'Featured plan', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'featured' => 'yes' ),
			)
		);
		$this->color_control( 'featured_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table--featured', '--lgae-pt-bg', '#1b1449', array( 'condition' => array( 'featured' => 'yes' ) ) );
		$this->color_control( 'featured_text', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table--featured', '--lgae-pt-text', 'rgba(255, 255, 255, 0.8)', array( 'condition' => array( 'featured' => 'yes' ) ) );
		$this->color_control( 'featured_title', __( 'Plan name and price colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table--featured', '--lgae-pt-strong', '#ffffff', array( 'condition' => array( 'featured' => 'yes' ) ) );
		$this->add_control(
			'featured_lift',
			array(
				'label'      => __( 'Lift up', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-pricing-table--featured' => '--lgae-pt-lift: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'featured' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: header and price ---------- */
		$this->start_controls_section(
			'section_head_style',
			array(
				'label' => __( 'Plan name and price', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'title_color', __( 'Plan name colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__title', 'color' );
		$this->font_control( 'title_type', __( 'Plan name font', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__title' );
		$this->font_control( 'sub_type', __( 'Description font', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__sub' );
		$this->size_control( 'icon_size', __( 'Icon size', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-icon', 120, 36 );
		$this->color_control( 'price_color', __( 'Price colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__amount', 'color', '', array( 'separator' => 'before' ) );
		$this->font_control( 'price_type', __( 'Price font', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__amount' );
		$this->color_control( 'old_color', __( 'Old price colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__old', 'color' );
		$this->color_control( 'period_color', __( 'Period colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__period', 'color' );
		$this->font_control( 'period_type', __( 'Period font', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__period' );
		$this->end_controls_section();

		/* ---------- Style: features ---------- */
		$this->start_controls_section(
			'section_feat_style',
			array(
				'label' => __( 'Features', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'feat_align',
			array(
				'label'     => __( 'Feature alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgae-pricing-table' => '--lgae-pt-feat-align: {{VALUE}};' ),
			)
		);
		$this->font_control( 'feat_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__features li' );
		$this->size_control( 'feat_gap', __( 'Space between features', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-feat-gap', 40, 12 );
		$this->color_control( 'yes_color', __( 'Included icon colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-yes', '#16a34a' );
		$this->color_control( 'no_color', __( 'Not included icon colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-no', '#9ca3af' );
		$this->color_control( 'divider_color', __( 'Line colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-line', '', array( 'condition' => array( 'dividers' => 'yes' ) ) );
		$this->end_controls_section();

		/* ---------- Style: button ---------- */
		$this->start_controls_section(
			'section_btn_style',
			array(
				'label' => __( 'Button and ribbon', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->font_control( 'btn_type', __( 'Button font', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table__btn' );
		$this->start_controls_tabs( 'btn_states' );
		$this->start_controls_tab( 'btn_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'btn_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-btn-c' );
		$this->color_control( 'btn_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-btn-bg' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'btn_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'btn_color_h', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-btn-c-h' );
		$this->color_control( 'btn_bg_h', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-btn-bg-h' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->size_control( 'btn_radius', __( 'Button corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-btn-r', 60 );
		$this->add_control(
			'btn_full',
			array(
				'label'        => __( 'Full-width button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->color_control( 'ribbon_color', __( 'Ribbon text colour', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-ribbon-c', '', array( 'separator' => 'before' ) );
		$this->color_control( 'ribbon_bg', __( 'Ribbon background', 'laghavi-addons-for-elementor' ), '.lgae-pricing-table', '--lgae-pt-ribbon-bg' );
		$this->end_controls_section();
	}

	/**
	 * Price markup.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function price_html( $s ) {
		$price = trim( (string) $s['price'] );
		if ( '' === $price ) {
			return '';
		}
		$main  = $price;
		$cents = '';
		if ( 'yes' === $s['small_cents'] && preg_match( '/^(.*?)([.,])(\d{1,2})$/', $price, $m ) ) {
			$main  = $m[1];
			$cents = $m[3];
		}
		$cur    = '' !== (string) $s['currency'] ? '<span class="lgae-pricing-table__currency">' . esc_html( $s['currency'] ) . '</span>' : '';
		$amount = '<span class="lgae-pricing-table__amount">' . ( 'after' !== $s['currency_pos'] ? $cur : '' ) . '<span class="lgae-pricing-table__main">' . esc_html( $main ) . '</span>';
		if ( '' !== $cents ) {
			$amount .= '<span class="lgae-pricing-table__cents">' . esc_html( $cents ) . '</span>';
		}
		$amount .= ( 'after' === $s['currency_pos'] ? $cur : '' ) . '</span>';

		$out = '<div class="lgae-pricing-table__price lgae-pricing-table__price--' . ( 'below' === $s['period_pos'] ? 'below' : 'beside' ) . '">';
		if ( '' !== trim( (string) $s['old_price'] ) ) {
			$old  = 'after' === $s['currency_pos'] ? $s['old_price'] . $s['currency'] : $s['currency'] . $s['old_price'];
			$out .= '<del class="lgae-pricing-table__old"><span class="lgae-sr-only">' . esc_html__( 'Was', 'laghavi-addons-for-elementor' ) . ' </span>' . esc_html( $old ) . '</del>';
			$out .= '<span class="lgae-sr-only">' . esc_html__( 'Now', 'laghavi-addons-for-elementor' ) . ' </span>';
		}
		$out .= $amount;
		if ( '' !== (string) $s['period'] ) {
			$out .= '<span class="lgae-pricing-table__period">' . esc_html( $s['period'] ) . '</span>';
		}
		return $out . '</div>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$tag    = self::safe_tag( $s['title_tag'], 'h3' );
		$ribbon = in_array( $s['ribbon'], array( 'corner', 'badge', 'flag' ), true ) && '' !== (string) $s['ribbon_text'] ? $s['ribbon'] : '';
		$side   = 'left' === $s['ribbon_side'] ? 'left' : 'right';
		$cls    = 'lgae-pricing-table lgae-pricing-table--no-' . ( in_array( $s['no_style'], array( 'fade', 'strike', 'normal' ), true ) ? $s['no_style'] : 'fade' );
		$cls   .= 'yes' === $s['featured'] ? ' lgae-pricing-table--featured' : '';
		$cls   .= 'yes' === $s['dividers'] ? ' lgae-pricing-table--lines' : '';
		$cls   .= 'yes' === $s['btn_full'] ? ' lgae-pricing-table--btn-full' : '';
		$cls   .= $ribbon ? ' lgae-pricing-table--has-' . $ribbon : '';

		echo '<div class="' . esc_attr( $cls ) . '">';
		if ( $ribbon ) {
			echo '<div class="lgae-pricing-table__ribbon-clip"><div class="lgae-pricing-table__ribbon lgae-pricing-table__ribbon--' . esc_attr( $ribbon . ' lgae-pricing-table__ribbon--' . $side ) . '"><span>' . esc_html( $s['ribbon_text'] ) . '</span></div></div>';
		}
		echo '<div class="lgae-pricing-table__header">';
		echo self::icon_html( $s['icon'], 'lgae-pricing-table__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
		if ( '' !== (string) $s['title'] ) {
			echo '<' . esc_html( $tag ) . ' class="lgae-pricing-table__title">' . esc_html( $s['title'] ) . '</' . esc_html( $tag ) . '>';
		}
		if ( '' !== (string) $s['subtitle'] ) {
			echo '<p class="lgae-pricing-table__sub">' . esc_html( $s['subtitle'] ) . '</p>';
		}
		echo $this->price_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in price_html().
		echo '</div>';

		$button = '';
		if ( '' !== (string) $s['btn_text'] ) {
			$button = '<div class="lgae-pricing-table__action">';
			if ( ! empty( $s['btn_link']['url'] ) ) {
				$this->add_link_attributes( 'btn', $s['btn_link'] );
				$this->add_render_attribute( 'btn', 'class', 'lgae-pricing-table__btn' );
				$button .= '<a ' . $this->get_render_attribute_string( 'btn' ) . '>' . esc_html( $s['btn_text'] ) . '</a>';
			} else {
				$button .= '<span class="lgae-pricing-table__btn">' . esc_html( $s['btn_text'] ) . '</span>';
			}
			if ( '' !== (string) $s['footnote'] ) {
				$button .= '<p class="lgae-pricing-table__note">' . esc_html( $s['footnote'] ) . '</p>';
			}
			$button .= '</div>';
		}
		if ( 'top' === $s['btn_pos'] ) {
			echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
		}

		$features = isset( $s['features'] ) && is_array( $s['features'] ) ? $s['features'] : array();
		if ( $features ) {
			$yes = self::icon_html( $s['icon_yes'], 'lgae-pricing-table__mark' );
			$no  = self::icon_html( $s['icon_no'], 'lgae-pricing-table__mark' );
			echo '<ul class="lgae-pricing-table__features">';
			foreach ( $features as $f ) {
				$in   = 'yes' === $f['included'];
				$mark = ! empty( $f['custom_icon']['value'] ) ? self::icon_html( $f['custom_icon'], 'lgae-pricing-table__mark' ) : ( $in ? $yes : $no );
				echo '<li class="elementor-repeater-item-' . esc_attr( $f['_id'] ) . ' ' . ( $in ? 'is-yes' : 'is-no' ) . '">';
				echo $mark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
				echo '<span class="lgae-pricing-table__feat">' . esc_html( $f['text'] );
				if ( ! $in ) {
					echo '<span class="lgae-sr-only"> ' . esc_html__( '(not included)', 'laghavi-addons-for-elementor' ) . '</span>';
				}
				echo '</span>';
				if ( '' !== trim( (string) $f['tip'] ) ) {
					echo '<span class="lgae-pricing-table__tip" tabindex="0" role="img" aria-label="' . esc_attr( $f['tip'] ) . '"><span aria-hidden="true">?</span><span class="lgae-pricing-table__tip-text" aria-hidden="true">' . esc_html( $f['tip'] ) . '</span></span>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}
		if ( 'top' !== $s['btn_pos'] ) {
			echo $button; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
		}
		echo '</div>';
	}
}
