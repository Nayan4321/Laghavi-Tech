<?php
/**
 * Product Categories: WooCommerce categories with their images and product counts, as a grid or a carousel.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product Categories widget.
 */
class LGAEP_Widget_Product_Categories extends LGAE_Woo_Widget {

	const LGAE_KEY = 'product-categories';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-product-categories';
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-pro-for-elementor/';
	}

	/**
	 * Category options: term ID => name.
	 *
	 * @return array
	 */
	private static function category_options() {
		$out   = array();
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 300,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$out[ (string) $t->term_id ] = $t->name;
			}
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_query', array( 'label' => __( 'Categories', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Show', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'     => __( 'Top-level categories', 'laghavi-addons-pro-for-elementor' ),
					'all'     => __( 'All categories', 'laghavi-addons-pro-for-elementor' ),
					'chosen'  => __( 'Categories I choose', 'laghavi-addons-pro-for-elementor' ),
					'current' => __( 'Sub-categories of the category being viewed', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'chosen',
			array(
				'label'       => __( 'Categories', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => self::category_options(),
				'condition'   => array( 'source' => 'chosen' ),
			)
		);
		$this->add_control(
			'number',
			array(
				'label'   => __( 'Most categories', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'default' => 6,
			)
		);
		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order by', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'menu_order',
				'options' => array(
					'menu_order' => __( 'Shop order (drag and drop)', 'laghavi-addons-pro-for-elementor' ),
					'name'       => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
					'count'      => __( 'Most products first', 'laghavi-addons-pro-for-elementor' ),
					'include'    => __( 'As chosen', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->sw( 'hide_empty', __( 'Hide empty categories', 'laghavi-addons-pro-for-elementor' ), 'yes' );
		$this->sw( 'hide_uncat', __( 'Hide "Uncategorised"', 'laghavi-addons-pro-for-elementor' ), 'yes' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'     => __( 'Grid', 'laghavi-addons-pro-for-elementor' ),
					'carousel' => __( 'Carousel', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'design',
			array(
				'label'   => __( 'Design', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'card',
				'options' => array(
					'card'    => __( 'Name under the image', 'laghavi-addons-pro-for-elementor' ),
					'overlay' => __( 'Name on the image', 'laghavi-addons-pro-for-elementor' ),
					'circle'  => __( 'Round image', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Categories in view', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 3,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}}' => '--lgaep-pc-cols: {{VALUE}};' ),
			)
		);
		$this->slider(
			'gap',
			__( 'Space between', 'laghavi-addons-pro-for-elementor' ),
			array( '{{WRAPPER}}' => '--lgaep-pc-gap: {{SIZE}}{{UNIT}};' ),
			80,
			array(
				'default' => array(
					'size' => 20,
					'unit' => 'px',
				),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Image shape', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '4 / 5',
				'options'   => array(
					'1 / 1'  => __( 'Square', 'laghavi-addons-pro-for-elementor' ),
					'4 / 5'  => __( 'Portrait 4:5', 'laghavi-addons-pro-for-elementor' ),
					'4 / 3'  => '4:3',
					'16 / 9' => '16:9',
				),
				'selectors' => array( '{{WRAPPER}}' => '--lgaep-pc-ratio: {{VALUE}};' ),
				'condition' => array( 'design!' => 'circle' ),
			)
		);
		$this->sw( 'show_count', __( 'Number of products', 'laghavi-addons-pro-for-elementor' ), 'yes' );
		$this->sw( 'show_desc', __( 'Description', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->add_control(
			'button_text',
			array(
				'label'       => __( 'Link text', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Shop now', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Leave empty for no link text (the whole card is still a link).', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Name tag', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'div' => 'div',
				),
			)
		);
		$this->sw( 'arrows', __( 'Arrows', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'condition' => array( 'layout' => 'carousel' ) ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->align( 'align', array( '{{WRAPPER}}' => '--lgaep-pc-align: {{VALUE}};' ) );
		$this->colour( 'card_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pc-bg: {{VALUE}};' ) );
		$this->slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pc-radius: {{SIZE}}{{UNIT}};' ), 40 );
		$this->colour( 'overlay', __( 'Shade over the image', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pc-shade: {{VALUE}};' ), array( 'condition' => array( 'design' => 'overlay' ) ) );
		$this->shadow( 'card_shadow', '{{WRAPPER}} .lgaep-product-categories__card' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'name_color', __( 'Name colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pc-name: {{VALUE}};' ) );
		$this->typo( 'name_type', __( 'Name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-product-categories__name' );
		$this->colour( 'count_color', __( 'Count and description colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pc-muted: {{VALUE}};' ) );
		$this->typo( 'count_type', __( 'Count font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-product-categories__count' );
		$this->colour( 'link_color', __( 'Link text colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-pc-link: {{VALUE}};' ) );
		$this->end_controls_section();
	}

	/**
	 * Categories to show.
	 *
	 * @param array $s Settings.
	 * @return WP_Term[]
	 */
	private function terms( $s ) {
		$by   = in_array( $s['orderby'], array( 'menu_order', 'name', 'count', 'include' ), true ) ? $s['orderby'] : 'menu_order';
		$args = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => 'yes' === $s['hide_empty'],
			'number'     => max( 1, min( 50, absint( $s['number'] ) ) ),
			'orderby'    => 'include' === $by && 'chosen' !== $s['source'] ? 'name' : $by,
			'order'      => 'count' === $by ? 'DESC' : 'ASC',
		);
		switch ( $s['source'] ) {
			case 'top':
				$args['parent'] = 0;
				break;
			case 'chosen':
				$ids = array_filter( array_map( 'absint', (array) $s['chosen'] ) );
				if ( $ids ) {
					$args['include'] = $ids;
				} else {
					$args['parent'] = 0;
				}
				break;
			case 'current':
				$obj            = get_queried_object();
				$args['parent'] = $obj instanceof WP_Term && 'product_cat' === $obj->taxonomy ? (int) $obj->term_id : 0;
				break;
		}
		if ( 'yes' === $s['hide_uncat'] ) {
			$args['exclude'] = array( (int) get_option( 'default_product_cat', 0 ) );
		}
		$terms = get_terms( $args );
		return is_array( $terms ) ? $terms : array();
	}

	/**
	 * Category image (or a soft placeholder).
	 *
	 * @param WP_Term $t Term.
	 * @return string
	 */
	private static function image( $t ) {
		$id = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
		if ( $id ) {
			$img = wp_get_attachment_image(
				$id,
				'woocommerce_thumbnail',
				false,
				array(
					'class'   => 'lgaep-product-categories__img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
			if ( $img ) {
				return $img;
			}
		}
		$hue = ( absint( crc32( $t->slug ) ) % 360 );
		return '<span class="lgaep-product-categories__ph" style="--lgaep-pc-hue:' . esc_attr( (string) $hue ) . '" aria-hidden="true">' . esc_html( function_exists( 'mb_substr' ) ? mb_substr( $t->name, 0, 1 ) : substr( $t->name, 0, 1 ) ) . '</span>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$terms = $this->terms( $s );
		if ( ! $terms ) {
			self::editor_note( __( 'No product categories match these settings yet.', 'laghavi-addons-pro-for-elementor' ) );
			return;
		}
		$layout = 'carousel' === $s['layout'] ? 'carousel' : 'grid';
		$design = in_array( $s['design'], array( 'card', 'overlay', 'circle' ), true ) ? $s['design'] : 'card';
		$tag    = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'div' ), true ) ? $s['title_tag'] : 'h3';
		$uid    = 'lgaep-pc-' . $this->get_id();
		echo '<div class="lgaep-product-categories lgaep-product-categories--' . esc_attr( $layout ) . ' lgaep-product-categories--' . esc_attr( $design ) . '">';
		echo '<ul class="lgaep-product-categories__list" id="' . esc_attr( $uid ) . '"' . ( 'carousel' === $layout ? ' tabindex="0" aria-label="' . esc_attr__( 'Product categories', 'laghavi-addons-pro-for-elementor' ) . '"' : '' ) . '>';
		foreach ( $terms as $t ) {
			$link = get_term_link( $t );
			$link = is_wp_error( $link ) ? '#' : $link;
			echo '<li class="lgaep-product-categories__item"><a class="lgaep-product-categories__card" href="' . esc_url( $link ) . '">';
			echo '<span class="lgaep-product-categories__media">' . self::image( $t ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in image().
			echo '<span class="lgaep-product-categories__text">';
			echo '<' . esc_attr( $tag ) . ' class="lgaep-product-categories__name">' . esc_html( $t->name ) . '</' . esc_attr( $tag ) . '>';
			if ( 'yes' === $s['show_count'] ) {
				/* translators: %s: number of products. */
				echo '<span class="lgaep-product-categories__count">' . esc_html( sprintf( _n( '%s product', '%s products', (int) $t->count, 'laghavi-addons-pro-for-elementor' ), number_format_i18n( (int) $t->count ) ) ) . '</span>';
			}
			if ( 'yes' === $s['show_desc'] && '' !== trim( $t->description ) ) {
				echo '<span class="lgaep-product-categories__desc">' . esc_html( wp_trim_words( wp_strip_all_tags( $t->description ), 16 ) ) . '</span>';
			}
			if ( '' !== (string) $s['button_text'] ) {
				echo '<span class="lgaep-product-categories__link">' . esc_html( $s['button_text'] ) . ' <span aria-hidden="true">→</span></span>';
			}
			echo '</span></a></li>';
		}
		echo '</ul>';
		if ( 'carousel' === $layout && 'yes' === $s['arrows'] ) {
			echo '<div class="lgaep-product-categories__nav">';
			echo '<button type="button" class="lgaep-product-categories__arrow" data-dir="-1" aria-controls="' . esc_attr( $uid ) . '" aria-label="' . esc_attr__( 'Previous', 'laghavi-addons-pro-for-elementor' ) . '"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
			echo '<button type="button" class="lgaep-product-categories__arrow" data-dir="1" aria-controls="' . esc_attr( $uid ) . '" aria-label="' . esc_attr__( 'Next', 'laghavi-addons-pro-for-elementor' ) . '"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
			echo '</div>';
		}
		echo '</div>';
	}
}
