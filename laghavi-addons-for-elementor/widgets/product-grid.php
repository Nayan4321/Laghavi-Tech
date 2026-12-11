<?php
/**
 * Product Grid: WooCommerce products in a grid or list with four card designs, quick view and paging (numbers, load more or infinite scroll).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product grid widget.
 */
class LGAE_Widget_Product_Grid extends LGAE_Woo_Products_Widget {

	const LGAE_KEY = 'product-grid';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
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
		$this->query_controls( 8 );

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid' => __( 'Grid', 'laghavi-addons-for-elementor' ),
					'list' => __( 'List (image on the left)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Products per row', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 4,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}}' => '--lgae-pg-cols: {{VALUE}};' ),
			)
		);
		$this->slider(
			'gap',
			__( 'Space between products', 'laghavi-addons-for-elementor' ),
			array( '{{WRAPPER}}' => '--lgae-pg-gap: {{SIZE}}{{UNIT}};' ),
			80,
			array(
				'default' => array(
					'size' => 24,
					'unit' => 'px',
				),
			)
		);
		$this->slider(
			'list_image',
			__( 'Image width in the list', 'laghavi-addons-for-elementor' ),
			array( '{{WRAPPER}}' => '--lgae-pg-list-img: {{SIZE}}%;' ),
			60,
			array(
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 15,
						'max' => 60,
					),
				),
				'condition'  => array( 'layout' => 'list' ),
			)
		);
		$this->add_control(
			'pagination',
			array(
				'label'     => __( 'More products', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'separator' => 'before',
				'options'   => array(
					'none'     => __( 'None', 'laghavi-addons-for-elementor' ),
					'numbers'  => __( 'Page numbers', 'laghavi-addons-for-elementor' ),
					'load'     => __( '"Load more" button', 'laghavi-addons-for-elementor' ),
					'infinite' => __( 'Load more while scrolling', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'load_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load more', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'pagination' => array( 'load', 'infinite' ) ),
			)
		);
		$this->add_control(
			'max_pages',
			array(
				'label'       => __( 'Most pages', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'description' => __( '0 = all products.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'pagination!' => 'none' ),
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'     => __( 'Text when no products match', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'No products found.', 'laghavi-addons-for-elementor' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		$this->card_controls( true );
		$this->card_style_controls();

		$this->start_controls_section(
			'section_paging_style',
			array(
				'label'     => __( 'Page numbers and "Load more"', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'pagination!' => 'none' ),
			)
		);
		$this->slider( 'paging_space', __( 'Space above', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-pg-paging-space: {{SIZE}}{{UNIT}};' ), 120 );
		$this->colour( 'paging_bg', __( 'Background', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-pg-paging-bg: {{VALUE}};' ) );
		$this->colour( 'paging_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-pg-paging: {{VALUE}};' ) );
		$this->colour( 'paging_active_bg', __( 'Current page / hover background', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-pg-paging-active-bg: {{VALUE}};' ) );
		$this->colour( 'paging_active', __( 'Current page / hover text colour', 'laghavi-addons-for-elementor' ), array( '{{WRAPPER}}' => '--lgae-pg-paging-active: {{VALUE}};' ) );
		$this->typo( 'paging_type', __( 'Font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-grid__paging a, {{WRAPPER}} .lgae-product-grid__paging span, {{WRAPPER}} .lgae-product-grid__more-btn' );
		$this->end_controls_section();
	}

	/**
	 * Name of this widget's page number in the URL.
	 *
	 * @return string
	 */
	private function page_var() {
		return 'lgae-pg-' . $this->get_id();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$paging = in_array( $s['pagination'], array( 'numbers', 'load', 'infinite' ), true ) ? $s['pagination'] : 'none';
		$var    = $this->page_var();
		$page   = 1;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page number of a public product list.
		if ( 'none' !== $paging && isset( $_GET[ $var ] ) ) {
			$page = max( 1, absint( wp_unslash( $_GET[ $var ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page number.
		}
		$q = $this->query( $s, $page );
		if ( ! $q->have_posts() ) {
			if ( '' !== (string) $s['empty_text'] ) {
				echo '<p class="lgae-product-grid__empty">' . esc_html( $s['empty_text'] ) . '</p>';
			}
			return;
		}
		$per   = max( 1, absint( $s['per_page'] ) );
		$total = max( 0, (int) $q->found_posts - absint( $s['offset'] ) );
		$max   = (int) ceil( $total / $per );
		if ( absint( $s['max_pages'] ) > 0 ) {
			$max = min( $max, absint( $s['max_pages'] ) );
		}
		$layout = 'list' === $s['layout'] ? 'list' : 'grid';

		echo '<div class="lgae-product-grid lgae-product-grid--' . esc_attr( $layout ) . ' ' . esc_attr( self::card_classes( $s ) ) . '">';
		echo '<ul class="lgae-product-grid__items">';
		foreach ( $q->posts as $post ) {
			$p = wc_get_product( $post );
			if ( ! $p ) {
				continue;
			}
			echo '<li class="lgae-product-grid__item">' . self::card( $p, $s ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in card().
		}
		echo '</ul>';

		if ( 'numbers' === $paging && $max > 1 ) {
			$links = paginate_links(
				array(
					'base'      => str_replace( '999999999', '%#%', esc_url( add_query_arg( $var, '999999999' ) ) ),
					'format'    => '',
					'current'   => $page,
					'total'     => $max,
					'type'      => 'plain',
					'prev_text' => '&larr;<span class="lgae-sr-only">' . esc_html__( 'Previous page', 'laghavi-addons-for-elementor' ) . '</span>',
					'next_text' => '<span class="lgae-sr-only">' . esc_html__( 'Next page', 'laghavi-addons-for-elementor' ) . '</span>&rarr;',
				)
			);
			if ( $links ) {
				echo '<nav class="lgae-product-grid__paging" aria-label="' . esc_attr__( 'Product pages', 'laghavi-addons-for-elementor' ) . '">' . wp_kses_post( $links ) . '</nav>';
			}
		} elseif ( ( 'load' === $paging || 'infinite' === $paging ) && $page < $max ) {
			echo '<div class="lgae-product-grid__more" data-mode="' . esc_attr( $paging ) . '" data-page="' . esc_attr( $page ) . '" data-max="' . esc_attr( $max ) . '" data-var="' . esc_attr( $var ) . '" data-done="' . esc_attr__( 'More products loaded.', 'laghavi-addons-for-elementor' ) . '">';
			echo '<a class="lgae-product-grid__more-btn" href="' . esc_url( add_query_arg( $var, $page + 1 ) ) . '">' . esc_html( $s['load_text'] ? $s['load_text'] : __( 'Load more', 'laghavi-addons-for-elementor' ) ) . '</a>';
			echo '<span class="lgae-sr-only" aria-live="polite"></span>';
			echo '</div>';
		}
		echo self::quick_view_dialog( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in quick_view_dialog().
		echo '</div>';
	}
}
