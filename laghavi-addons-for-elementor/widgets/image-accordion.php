<?php
/**
 * Image Accordion: image panels that open on hover or click and show a title, text and button.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Image accordion widget.
 */
class LGAE_Widget_Image_Accordion extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'image-accordion';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image-before-after';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Images', 'laghavi-addons-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => LGAE_URL . 'assets/img/interactive-1.svg' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Image title', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'button',
			array(
				'label'   => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);

		$defaults = array();
		$sample   = array(
			array( __( 'Mountains', 'laghavi-addons-for-elementor' ), __( 'Wake up above the clouds.', 'laghavi-addons-for-elementor' ) ),
			array( __( 'Forest', 'laghavi-addons-for-elementor' ), __( 'Quiet trails and fresh air.', 'laghavi-addons-for-elementor' ) ),
			array( __( 'Coast', 'laghavi-addons-for-elementor' ), __( 'Long walks by the sea.', 'laghavi-addons-for-elementor' ) ),
			array( __( 'Desert', 'laghavi-addons-for-elementor' ), __( 'Warm days and starry nights.', 'laghavi-addons-for-elementor' ) ),
		);
		foreach ( $sample as $n => $row ) {
			$defaults[] = array(
				'image'  => array( 'url' => LGAE_URL . 'assets/img/interactive-' . ( $n + 1 ) . '.svg' ),
				'title'  => $row[0],
				'text'   => $row[1],
				'button' => __( 'Explore', 'laghavi-addons-for-elementor' ),
				'link'   => array( 'url' => '#' ),
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Images', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $defaults,
				'title_field' => '{{{ title }}}',
			)
		);
		$this->add_control(
			'direction',
			array(
				'label'   => __( 'Direction', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal (side by side)', 'laghavi-addons-for-elementor' ),
					'vertical'   => __( 'Vertical (stacked)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'stack_mobile',
			array(
				'label'        => __( 'Stack on phones', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'direction' => 'horizontal' ),
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Open on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover' => __( 'Hover', 'laghavi-addons-for-elementor' ),
					'click' => __( 'Click', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'active',
			array(
				'label'       => __( 'Open image when the page loads', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 1,
				'description' => __( '0 keeps all images the same size.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => self::tag_options(),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: panels ---------- */
		$this->start_controls_section(
			'section_panel_style',
			array(
				'label' => __( 'Images', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->size_control( 'height', __( 'Height', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion', '--lgae-ia-h', 1000, 460 );
		$this->add_control(
			'grow',
			array(
				'label'     => __( 'Size of the open image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 1.5,
						'max'  => 8,
						'step' => 0.5,
					),
				),
				'default'   => array( 'size' => 3.5 ),
				'selectors' => array( '{{WRAPPER}} .lgae-image-accordion' => '--lgae-ia-grow: {{SIZE}};' ),
			)
		);
		$this->size_control( 'gap', __( 'Space between images', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion', '--lgae-ia-gap', 40, 10 );
		$this->size_control( 'radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion', '--lgae-ia-radius', 60, 14 );
		$this->color_control( 'overlay', __( 'Overlay colour', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion', '--lgae-ia-overlay', 'rgba(17, 24, 39, 0.35)' );
		$this->color_control( 'overlay_active', __( 'Overlay colour when open', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion', '--lgae-ia-overlay-a', 'rgba(17, 24, 39, 0.1)' );
		$this->add_control(
			'speed',
			array(
				'label'     => __( 'Animation speed (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 3000,
				'default'   => 500,
				'selectors' => array( '{{WRAPPER}} .lgae-image-accordion' => '--lgae-ia-speed: {{VALUE}}ms;' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: content ---------- */
		$this->start_controls_section(
			'section_content_style',
			array(
				'label' => __( 'Title, text and button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'v_align',
			array(
				'label'     => __( 'Vertical position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'flex-end',
				'options'   => array(
					'flex-start' => __( 'Top', 'laghavi-addons-for-elementor' ),
					'center'     => __( 'Middle', 'laghavi-addons-for-elementor' ),
					'flex-end'   => __( 'Bottom', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-image-accordion' => '--lgae-ia-v: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgae-image-accordion__content' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->color_control( 'title_color', __( 'Title colour', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__title', 'color', '#ffffff' );
		$this->font_control( 'title_type', __( 'Title font', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__title' );
		$this->color_control( 'text_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__text', 'color', '#ffffff' );
		$this->font_control( 'text_type', __( 'Text font', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__text' );
		$this->color_control( 'btn_color', __( 'Button text colour', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__btn', 'color', '#111827', array( 'separator' => 'before' ) );
		$this->color_control( 'btn_bg', __( 'Button background', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__btn', 'background-color', '#ffffff' );
		$this->color_control( 'btn_color_h', __( 'Button text colour on hover', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__btn:hover, {{WRAPPER}} .lgae-image-accordion__btn:focus', 'color', '#ffffff' );
		$this->color_control( 'btn_bg_h', __( 'Button background on hover', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__btn:hover, {{WRAPPER}} .lgae-image-accordion__btn:focus', 'background-color', '#e2156b' );
		$this->font_control( 'btn_type', __( 'Button font', 'laghavi-addons-for-elementor' ), '.lgae-image-accordion__btn' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		if ( ! $items ) {
			return;
		}
		$dir     = 'vertical' === $s['direction'] ? 'vertical' : 'horizontal';
		$trigger = 'click' === $s['trigger'] ? 'click' : 'hover';
		$active  = (int) $s['active'] - 1;
		$tag     = self::safe_tag( $s['title_tag'], 'h3' );
		$cls     = 'lgae-image-accordion lgae-image-accordion--' . $dir . ' lgae-image-accordion--' . $trigger;
		if ( 'horizontal' === $dir && 'yes' === $s['stack_mobile'] ) {
			$cls .= ' lgae-image-accordion--stack';
		}
		if ( $active >= 0 && $active < count( $items ) ) {
			$cls .= ' has-active';
		}
		echo '<div class="' . esc_attr( $cls ) . '" data-trigger="' . esc_attr( $trigger ) . '">';
		foreach ( $items as $i => $it ) {
			$url = '';
			if ( ! empty( $it['image']['id'] ) ) {
				$url = wp_get_attachment_image_url( (int) $it['image']['id'], 'large' );
			}
			if ( ! $url && ! empty( $it['image']['url'] ) ) {
				$url = $it['image']['url'];
			}
			$on = $i === $active;
			echo '<div class="lgae-image-accordion__item elementor-repeater-item-' . esc_attr( $it['_id'] ) . ( $on ? ' is-active' : '' ) . '" tabindex="0">';
			if ( $url ) {
				echo '<img class="lgae-image-accordion__img" src="' . esc_url( $url ) . '" alt="" loading="lazy" />';
			}
			echo '<div class="lgae-image-accordion__content">';
			if ( '' !== (string) $it['title'] ) {
				echo '<' . esc_html( $tag ) . ' class="lgae-image-accordion__title">' . esc_html( $it['title'] ) . '</' . esc_html( $tag ) . '>';
			}
			if ( '' !== (string) $it['text'] ) {
				echo '<p class="lgae-image-accordion__text">' . esc_html( $it['text'] ) . '</p>';
			}
			if ( '' !== (string) $it['button'] && ! empty( $it['link']['url'] ) ) {
				$k = 'btn_' . $i;
				$this->add_link_attributes( $k, $it['link'] );
				$this->add_render_attribute( $k, 'class', 'lgae-image-accordion__btn' );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				echo '<a ' . $this->get_render_attribute_string( $k ) . '>' . esc_html( $it['button'] ) . '</a>';
			}
			echo '</div></div>';
		}
		echo '</div>';
	}
}
