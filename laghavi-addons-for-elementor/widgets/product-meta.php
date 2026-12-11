<?php
/**
 * Product Meta: SKU, categories and tags of the current (or a chosen) product.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product meta widget.
 */
class LGAE_Widget_Product_Meta extends LGAE_Woo_Single_Widget {

	const LGAE_KEY = 'product-meta';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-meta';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_product_section( __( 'Meta', 'laghavi-addons-for-elementor' ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'stacked',
				'options' => array(
					'stacked' => __( 'One per line', 'laghavi-addons-for-elementor' ),
					'inline'  => __( 'In a row', 'laghavi-addons-for-elementor' ),
					'table'   => __( 'Two columns', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->sw( 'show_sku', __( 'SKU', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'sku_label',
			array(
				'label'     => __( 'SKU label', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'SKU:', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_sku' => 'yes' ),
			)
		);
		$this->add_control(
			'sku_empty',
			array(
				'label'     => __( 'When there is no SKU', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'N/A', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_sku' => 'yes' ),
			)
		);
		$this->sw( 'show_cats', __( 'Categories', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'cats_label',
			array(
				'label'     => __( 'Categories label', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Categories:', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_cats' => 'yes' ),
			)
		);
		$this->sw( 'show_tags', __( 'Tags', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'tags_label',
			array(
				'label'     => __( 'Tags label', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Tags:', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_tags' => 'yes' ),
			)
		);
		$this->add_control(
			'separator_text',
			array(
				'label'   => __( 'Between categories / tags', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => ', ',
			)
		);
		$this->end_controls_section();

		$w = '{{WRAPPER}}';
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Meta', 'laghavi-addons-for-elementor' ),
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
				'selectors' => array( $w => '--lgae-meta-align: {{VALUE}};' ),
			)
		);
		$this->slider( 'gap', __( 'Space between items', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-meta-gap: {{SIZE}}{{UNIT}};' ), 60 );
		$this->colour( 'label_color', __( 'Label colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-meta-label: {{VALUE}};' ) );
		$this->typo( 'label_type', __( 'Label font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-meta__label' );
		$this->colour( 'value_color', __( 'Value colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-meta-value: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'link_hover', __( 'Link colour on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-meta-hover: {{VALUE}};' ) );
		$this->typo( 'value_type', __( 'Value font', 'laghavi-addons-for-elementor' ), '{{WRAPPER}} .lgae-product-meta__value' );
		$this->colour( 'divider', __( 'Divider colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-meta-divider: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->end_controls_section();
	}

	/**
	 * Term links.
	 *
	 * @param int    $id  Product id.
	 * @param string $tax Taxonomy.
	 * @param string $sep Separator.
	 * @return string
	 */
	private static function terms( $id, $tax, $sep ) {
		$terms = get_the_terms( $id, $tax );
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}
		$out = array();
		foreach ( $terms as $t ) {
			$link  = get_term_link( $t );
			$out[] = is_wp_error( $link ) ? esc_html( $t->name ) : '<a href="' . esc_url( $link ) . '" rel="tag">' . esc_html( $t->name ) . '</a>';
		}
		return implode( esc_html( $sep ), $out );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$p = $this->get_product( $s );
		if ( ! $p ) {
			self::editor_note( __( 'Add a product to see its details.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$rows = array();
		$sep  = (string) $s['separator_text'];
		if ( ! empty( $s['show_sku'] ) && wc_product_sku_enabled() ) {
			$sku = $p->get_sku();
			if ( '' !== $sku || '' !== (string) $s['sku_empty'] ) {
				$rows[] = array( 'sku', $s['sku_label'], esc_html( '' !== $sku ? $sku : $s['sku_empty'] ) );
			}
		}
		if ( ! empty( $s['show_cats'] ) ) {
			$v = self::terms( $p->get_id(), 'product_cat', $sep );
			if ( '' !== $v ) {
				$rows[] = array( 'cats', $s['cats_label'], $v );
			}
		}
		if ( ! empty( $s['show_tags'] ) ) {
			$v = self::terms( $p->get_id(), 'product_tag', $sep );
			if ( '' !== $v ) {
				$rows[] = array( 'tags', $s['tags_label'], $v );
			}
		}
		if ( ! $rows ) {
			return;
		}
		$layout = in_array( $s['layout'], array( 'stacked', 'inline', 'table' ), true ) ? $s['layout'] : 'stacked';
		echo '<ul class="lgae-product-meta lgae-product-meta--' . esc_attr( $layout ) . '">';
		foreach ( $rows as $r ) {
			echo '<li class="lgae-product-meta__item lgae-product-meta__item--' . esc_attr( $r[0] ) . '">';
			if ( '' !== (string) $r[1] ) {
				echo '<span class="lgae-product-meta__label">' . esc_html( $r[1] ) . '</span> ';
			}
			echo '<span class="lgae-product-meta__value">' . $r[2] . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		echo '</ul>';
	}
}
