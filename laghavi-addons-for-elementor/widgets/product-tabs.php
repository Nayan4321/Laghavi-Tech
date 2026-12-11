<?php
/**
 * Product Tabs: description, additional information, reviews (and tabs other plugins add) as accessible tabs.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product tabs widget.
 */
class LGAE_Widget_Product_Tabs extends LGAE_Woo_Single_Widget {

	const LGAE_KEY = 'product-tabs';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-tabs';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$w = '{{WRAPPER}}';
		$this->start_product_section( __( 'Tabs', 'laghavi-addons-for-elementor' ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Tabs above the text', 'laghavi-addons-for-elementor' ),
					'vertical'   => __( 'Tabs left of the text', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->sw( 'tab_description', __( 'Description tab', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'title_description',
			array(
				'label'       => __( 'Description tab title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Description', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'tab_description' => 'yes' ),
			)
		);
		$this->sw( 'tab_additional_information', __( 'Additional information tab', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'title_additional_information',
			array(
				'label'       => __( 'Additional information tab title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Additional information', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'tab_additional_information' => 'yes' ),
			)
		);
		$this->sw( 'tab_reviews', __( 'Reviews tab', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'tab_other', __( 'Tabs added by other plugins', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_tabs_style',
			array(
				'label' => __( 'Tabs', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->typo( 'tab_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-tabs__tab' );
		$this->slider( 'tab_gap', __( 'Space between tabs', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-gap: {{SIZE}}{{UNIT}};' ), 60 );
		$this->padding( 'tab_pad', __( 'Padding', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-tabs__tab' );
		$this->slider( 'tab_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-radius: {{SIZE}}{{UNIT}};' ), 30 );
		$this->start_controls_tabs( 'tab_states' );
		$this->start_controls_tab( 'tab_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->colour( 'tab_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-tab: {{VALUE}};' ) );
		$this->colour( 'tab_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-tab-bg: {{VALUE}};' ) );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_active', array( 'label' => __( 'Active', 'laghavi-addons-for-elementor' ) ) );
		$this->colour( 'tab_active_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-active: {{VALUE}};' ) );
		$this->colour( 'tab_active_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-active-bg: {{VALUE}};' ) );
		$this->colour( 'tab_line', __( 'Underline colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-line: {{VALUE}};' ) );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->colour( 'border', __( 'Border colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-border: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_panel_style',
			array(
				'label' => __( 'Content', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'panel_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pt-panel-bg: {{VALUE}};' ) );
		$this->colour( 'panel_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}} .lgae-product-tabs__panel' => 'color: {{VALUE}};' ) );
		$this->colour( 'heading_color', __( 'Heading colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}} .lgae-product-tabs__panel h2, {{WRAPPER}} .lgae-product-tabs__panel h3' => 'color: {{VALUE}};' ) );
		$this->typo( 'panel_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-tabs__panel' );
		$this->padding( 'panel_pad', __( 'Padding', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-tabs__panel' );
		$this->end_controls_section();
	}

	/**
	 * Panel content of one tab.
	 *
	 * @param string     $key Tab key.
	 * @param array      $tab Tab.
	 * @param WC_Product $p   Product.
	 * @return string
	 */
	private static function panel( $key, $tab, $p ) {
		if ( 'description' === $key ) {
			return wp_kses_post( wc_format_content( $p->get_description() ) );
		}
		return (string) self::with_product(
			$p,
			function () use ( $key, $tab, $p ) {
				ob_start();
				if ( 'additional_information' === $key ) {
					wc_display_product_attributes( $p );
				} elseif ( 'reviews' === $key ) {
					global $withcomments;
					$withcomments = true; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Lets comments_template() run outside single posts (editor, other pages).
					comments_template();
				} elseif ( isset( $tab['callback'] ) && is_callable( $tab['callback'] ) ) {
					call_user_func( $tab['callback'], $key, $tab );
				}
				return ob_get_clean();
			}
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Add a product to see its tabs.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$tabs = self::with_product(
			$p,
			function () {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.
				return apply_filters( 'woocommerce_product_tabs', array() );
			}
		);
		$out  = array();
		foreach ( (array) $tabs as $key => $tab ) {
			$key = sanitize_key( $key );
			if ( in_array( $key, array( 'description', 'additional_information', 'reviews' ), true ) ) {
				if ( empty( $s[ 'tab_' . $key ] ) ) {
					continue;
				}
			} elseif ( empty( $s['tab_other'] ) ) {
				continue;
			}
			$title = isset( $tab['title'] ) ? $tab['title'] : $key;
			if ( isset( $s[ 'title_' . $key ] ) && '' !== (string) $s[ 'title_' . $key ] ) {
				$title = $s[ 'title_' . $key ];
			}
			$out[ $key ] = array(
				'title' => wp_strip_all_tags( $title ),
				'tab'   => $tab,
			);
		}
		if ( ! $out ) {
			self::editor_note( __( 'This product has no tabs to show yet (no description, attributes or reviews).', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$layout = 'vertical' === $s['layout'] ? 'vertical' : 'horizontal';
		$base   = 'lgae-pt-' . $this->get_id();
		echo '<div class="lgae-product-tabs lgae-product-tabs--' . esc_attr( $layout ) . '">';
		echo '<div class="lgae-product-tabs__list" role="tablist" aria-orientation="' . esc_attr( $layout ) . '">';
		$first = true;
		foreach ( $out as $key => $t ) {
			echo '<button type="button" role="tab" class="lgae-product-tabs__tab" id="' . esc_attr( $base . '-' . $key ) . '" data-key="' . esc_attr( $key ) . '" aria-controls="' . esc_attr( $base . '-' . $key . '-panel' ) . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '" tabindex="' . ( $first ? '0' : '-1' ) . '">' . esc_html( $t['title'] ) . '</button>';
			$first = false;
		}
		echo '</div>';
		$first = true;
		foreach ( $out as $key => $t ) {
			echo '<div class="lgae-product-tabs__panel lgae-product-tabs__panel--' . esc_attr( $key ) . '" role="tabpanel" id="' . esc_attr( $base . '-' . $key . '-panel' ) . '" aria-labelledby="' . esc_attr( $base . '-' . $key ) . '" tabindex="0"' . ( $first ? '' : ' hidden' ) . '>';
			echo self::panel( $key, $t['tab'], $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce template output / escaped description.
			echo '</div>';
			$first = false;
		}
		echo '</div>';
	}
}
