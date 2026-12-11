<?php
/**
 * Interactive Promo: an image box with a title and text and a hover effect – zoom, text sliding up,
 * a border that draws itself, or shutters that open.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-helpers.php';

use Elementor\Controls_Manager;

/**
 * Interactive Promo widget.
 */
class LGAEP_Widget_Interactive_Promo extends LGAE_Widget {

	use LGAEP_Creative_A;

	const LGAE_KEY = 'interactive-promo';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image-box';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_promo', array( 'label' => __( 'Promo', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'design',
			__( 'Hover effect', 'laghavi-addons-pro-for-elementor' ),
			array(
				'zoom'    => __( 'Zoom: the image grows, the text appears', 'laghavi-addons-pro-for-elementor' ),
				'slide'   => __( 'Slide up: the text rises from the bottom', 'laghavi-addons-pro-for-elementor' ),
				'border'  => __( 'Border: a frame draws itself', 'laghavi-addons-pro-for-elementor' ),
				'shutter' => __( 'Shutter: two panels open', 'laghavi-addons-pro-for-elementor' ),
			),
			'slide'
		);
		$this->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => self::lgaep_sample( 'photo-4' ) ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'New collection', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Summer by the sea', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'   => __( 'Text (shown on hover)', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => __( 'Light fabrics and easy colours for long days outside.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'cta',
			array(
				'label'   => __( 'Link text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Shop now', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link (the whole box)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'default'     => array( 'url' => '#' ),
			)
		);
		$this->lgaep_select( 'title_tag', __( 'Title HTML tag', 'laghavi-addons-pro-for-elementor' ), self::lgaep_tags(), 'h3' );
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-ip';
		$this->lgaep_slider( 'height', __( 'Height', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ip-h: {{SIZE}}{{UNIT}};' ), 1000, null, array( 'px', 'vh' ) );
		$this->lgaep_slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ip-r: {{SIZE}}{{UNIT}};' ), 60 );
		$this->lgaep_slider( 'pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ip-pad: {{SIZE}}{{UNIT}};' ), 100 );
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( $sel => '--lgaep-ip-align: {{VALUE}};' ),
			)
		);
		$this->lgaep_colour( 'overlay', __( 'Shade over the image', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ip-shade: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'overlay_hover', __( 'Shade on hover', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ip-shade-h: {{VALUE}};' ) );
		$this->lgaep_colour( 'accent', __( 'Frame and shutter colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ip-accent: {{VALUE}};' ), array( 'condition' => array( 'design' => array( 'border', 'shutter' ) ) ) );
		$this->lgaep_colour( 'text_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ip-fg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'label_type', __( 'Label font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ip__label' );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ip__title' );
		$this->lgaep_type( 'text_type', __( 'Text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ip__text' );
		$this->lgaep_type( 'cta_type', __( 'Link text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ip__cta' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$design = $this->lgaep_pick( $s, 'design', array( 'slide', 'zoom', 'border', 'shutter' ) );
		$tag    = $this->lgaep_pick( $s, 'title_tag', array_keys( self::lgaep_tags() ) );
		$linked = ! empty( $s['link']['url'] );
		$this->add_render_attribute( 'box', 'class', 'lgaep-ip lgaep-ip--' . $design );
		if ( $linked ) {
			$this->add_link_attributes( 'box', $s['link'] );
		}
		$open  = $linked ? 'a' : 'div';
		$arrow = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

		echo '<' . esc_html( $open ) . ' ' . $this->get_render_attribute_string( 'box' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
		echo '<span class="lgaep-ip__media" aria-hidden="true">' . $this->lgaep_img( $s['image'], 'large', 'lgaep-ip__img', '', self::lgaep_sample( 'photo-4' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
		echo '<span class="lgaep-ip__shade" aria-hidden="true"></span>';
		if ( 'shutter' === $design ) {
			echo '<span class="lgaep-ip__shutter lgaep-ip__shutter--a" aria-hidden="true"></span><span class="lgaep-ip__shutter lgaep-ip__shutter--b" aria-hidden="true"></span>';
		}
		if ( 'border' === $design ) {
			echo '<span class="lgaep-ip__frame" aria-hidden="true"><i></i><i></i><i></i><i></i></span>';
		}
		echo '<span class="lgaep-ip__content">';
		if ( '' !== (string) $s['label'] ) {
			echo '<span class="lgaep-ip__label">' . esc_html( $s['label'] ) . '</span>';
		}
		if ( '' !== (string) $s['title'] ) {
			echo '<' . esc_html( $tag ) . ' class="lgaep-ip__title">' . esc_html( $s['title'] ) . '</' . esc_html( $tag ) . '>';
		}
		echo '<span class="lgaep-ip__reveal"><span class="lgaep-ip__reveal-in">';
		if ( '' !== (string) $s['text'] ) {
			echo '<span class="lgaep-ip__text">' . esc_html( $s['text'] ) . '</span>';
		}
		if ( $linked && '' !== (string) $s['cta'] ) {
			echo '<span class="lgaep-ip__cta">' . esc_html( $s['cta'] ) . $arrow . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		echo '</span></span></span></' . esc_html( $open ) . '>';
	}
}
