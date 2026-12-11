<?php
/**
 * Hero Slides: full-width slides with a background image or colour, overlay, heading, text and button,
 * Ken Burns zoom, content position, slide or fade transition and a height for each device.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-carousel.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Hero Slides widget.
 */
class LGAEP_Widget_Slides extends LGAE_Widget {

	use LGAEP_Creative_A;
	use LGAEP_Carousel;

	const LGAE_KEY = 'slides';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-slides';
	}

	/**
	 * Position options for the content.
	 *
	 * @param bool $vertical Vertical (top/middle/bottom) instead of horizontal.
	 * @return array
	 */
	private static function positions( $vertical ) {
		if ( $vertical ) {
			return array(
				'flex-start' => array(
					'title' => __( 'Top', 'laghavi-addons-pro-for-elementor' ),
					'icon'  => 'eicon-v-align-top',
				),
				'center'     => array(
					'title' => __( 'Middle', 'laghavi-addons-pro-for-elementor' ),
					'icon'  => 'eicon-v-align-middle',
				),
				'flex-end'   => array(
					'title' => __( 'Bottom', 'laghavi-addons-pro-for-elementor' ),
					'icon'  => 'eicon-v-align-bottom',
				),
			);
		}
		return array(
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
		);
	}

	/**
	 * Text alignment options.
	 *
	 * @return array
	 */
	private static function aligns() {
		return array(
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
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_slides', array( 'label' => __( 'Slides', 'laghavi-addons-pro-for-elementor' ) ) );

		$r = new Repeater();
		$r->start_controls_tabs( 'slide_tabs' );
		$r->start_controls_tab( 'slide_tab_content', array( 'label' => __( 'Content', 'laghavi-addons-pro-for-elementor' ) ) );
		$r->add_control(
			'heading',
			array(
				'label'       => __( 'Heading', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Slide heading', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'btn_text',
			array(
				'label'   => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Learn more', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'btn_link',
			array(
				'label'       => __( 'Button link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'default'     => array( 'url' => '#' ),
			)
		);
		$r->end_controls_tab();

		$r->start_controls_tab( 'slide_tab_bg', array( 'label' => __( 'Background', 'laghavi-addons-pro-for-elementor' ) ) );
		$r->add_control(
			'bg_color',
			array(
				'label'     => __( 'Background colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1b1449',
			)
		);
		$r->add_control(
			'bg_image',
			array(
				'label'     => __( 'Background image', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
			)
		);
		$r->add_control(
			'bg_pos',
			array(
				'label'     => __( 'Image position', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center center',
				'options'   => array(
					'center center' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
					'center top'    => __( 'Top', 'laghavi-addons-pro-for-elementor' ),
					'center bottom' => __( 'Bottom', 'laghavi-addons-pro-for-elementor' ),
					'left center'   => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
					'right center'  => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'overlay',
			array(
				'label'     => __( 'Overlay colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17, 12, 46, 0.45)',
			)
		);
		$r->end_controls_tab();

		$r->start_controls_tab( 'slide_tab_style', array( 'label' => __( 'Style', 'laghavi-addons-pro-for-elementor' ) ) );
		$r->add_control(
			'own_position',
			array(
				'label'        => __( 'Own content position', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$r->add_control(
			'h_pos',
			array(
				'label'     => __( 'Across', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::positions( false ),
				'condition' => array( 'own_position' => 'yes' ),
			)
		);
		$r->add_control(
			'v_pos',
			array(
				'label'     => __( 'Up and down', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::positions( true ),
				'condition' => array( 'own_position' => 'yes' ),
			)
		);
		$r->add_control(
			'text_align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::aligns(),
				'condition' => array( 'own_position' => 'yes' ),
			)
		);
		$r->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
			)
		);
		$r->end_controls_tab();
		$r->end_controls_tabs();

		$samples = array(
			array( __( 'Build pages people remember', 'laghavi-addons-pro-for-elementor' ), __( 'Bold slides with a gentle zoom, clear text and one button that matters.', 'laghavi-addons-pro-for-elementor' ), __( 'Get started', 'laghavi-addons-pro-for-elementor' ), '#1b1449', 'slide-1' ),
			array( __( 'Fast, light and accessible', 'laghavi-addons-pro-for-elementor' ), __( 'No heavy libraries. Swipe, keyboard and screen readers all work.', 'laghavi-addons-pro-for-elementor' ), __( 'See how', 'laghavi-addons-pro-for-elementor' ), '#0b3954', 'slide-2' ),
			array( __( 'Made to fit every screen', 'laghavi-addons-pro-for-elementor' ), __( 'Set a height for desktop, tablet and phone, and place the text where you like.', 'laghavi-addons-pro-for-elementor' ), __( 'Explore', 'laghavi-addons-pro-for-elementor' ), '#3a1c32', 'slide-3' ),
		);
		$default = array();
		foreach ( $samples as $x ) {
			$default[] = array(
				'heading'  => $x[0],
				'text'     => $x[1],
				'btn_text' => $x[2],
				'bg_color' => $x[3],
				'bg_image' => array(
					'url' => self::lgaep_sample( $x[4] ),
					'id'  => '',
				),
			);
		}
		$this->add_control(
			'slides',
			array(
				'label'       => __( 'Slides', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $default,
				'title_field' => '{{{ heading }}}',
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'          => __( 'Height', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', 'vh' ),
				'range'          => array(
					'px' => array(
						'min' => 200,
						'max' => 1200,
					),
					'vh' => array(
						'min' => 20,
						'max' => 100,
					),
				),
				'default'        => array(
					'size' => 580,
					'unit' => 'px',
				),
				'tablet_default' => array(
					'size' => 500,
					'unit' => 'px',
				),
				'mobile_default' => array(
					'size' => 460,
					'unit' => 'px',
				),
				'selectors'      => array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-sl-h: {{SIZE}}{{UNIT}};' ),
				'separator'      => 'before',
			)
		);
		$this->lgaep_select( 'heading_tag', __( 'Heading HTML tag', 'laghavi-addons-pro-for-elementor' ), self::lgaep_tags(), 'h2' );
		$this->end_controls_section();

		/* ---------- Effects ---------- */
		$this->start_controls_section( 'section_effects', array( 'label' => __( 'Motion', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_switch( 'ken_burns', __( 'Ken Burns zoom on the background', 'laghavi-addons-pro-for-elementor' ), 'yes' );
		$this->lgaep_select(
			'kb_dir',
			__( 'Zoom', 'laghavi-addons-pro-for-elementor' ),
			array(
				'in'  => __( 'Zoom in', 'laghavi-addons-pro-for-elementor' ),
				'out' => __( 'Zoom out', 'laghavi-addons-pro-for-elementor' ),
			),
			'in',
			array( 'condition' => array( 'ken_burns' => 'yes' ) )
		);
		$this->lgaep_select(
			'content_anim',
			__( 'Content entrance', 'laghavi-addons-pro-for-elementor' ),
			array(
				'up'    => __( 'Fade up', 'laghavi-addons-pro-for-elementor' ),
				'fade'  => __( 'Fade', 'laghavi-addons-pro-for-elementor' ),
				'zoom'  => __( 'Zoom', 'laghavi-addons-pro-for-elementor' ),
				'side'  => __( 'Slide in from the side', 'laghavi-addons-pro-for-elementor' ),
				'none'  => __( 'None', 'laghavi-addons-pro-for-elementor' ),
			),
			'up'
		);
		$this->end_controls_section();

		$this->lgaep_car_controls(
			array(
				'per_view' => false,
				'gap'      => 0,
				'autoplay' => 'yes',
				'delay'    => 6,
				'fade'     => true,
			)
		);

		/* ---------- Style: layout ---------- */
		$this->start_controls_section(
			'section_layout_style',
			array(
				'label' => __( 'Slide layout', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'h_pos',
			array(
				'label'     => __( 'Content across', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::positions( false ),
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-sl-x: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'v_pos',
			array(
				'label'     => __( 'Content up and down', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::positions( true ),
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-sl-y: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'text_align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::aligns(),
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-sl-align: {{VALUE}};' ),
			)
		);
		$this->lgaep_slider( 'content_width', __( 'Content width', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-sl-w: {{SIZE}}{{UNIT}};' ), 1400, 720, array( 'px', '%' ) );
		$this->add_responsive_control(
			'content_pad',
			array(
				'label'      => __( 'Space around the content', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-slides__inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->lgaep_slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-sl-r: {{SIZE}}{{UNIT}};' ), 60, 0 );
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Heading and text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->lgaep_colour( 'heading_color', __( 'Heading colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-slides__heading' => 'color: {{VALUE}};' ) );
		$this->lgaep_type( 'heading_type', __( 'Heading font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-slides__heading' );
		$this->lgaep_slider( 'heading_gap', __( 'Space below the heading', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-sl-hgap: {{SIZE}}{{UNIT}};' ), 80 );
		$this->lgaep_colour( 'text_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-slides__text' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'text_type', __( 'Text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-slides__text' );
		$this->lgaep_slider( 'text_gap', __( 'Space below the text', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-sl-tgap: {{SIZE}}{{UNIT}};' ), 80 );
		$this->end_controls_section();

		/* ---------- Style: button ---------- */
		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->lgaep_type( 'btn_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-slides .lgaep-slides__btn' );
		$sel = '{{WRAPPER}} .lgaep-slides';
		$this->lgaep_colour( 'btn_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-btn-c: {{VALUE}};' ) );
		$this->lgaep_colour( 'btn_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-btn-bg: {{VALUE}};' ) );
		$this->lgaep_colour( 'btn_border', __( 'Border colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-btn-bc: {{VALUE}};' ) );
		$this->lgaep_colour( 'btn_hcolor', __( 'Text colour on hover', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-btn-hc: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'btn_hbg', __( 'Background on hover', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-btn-hbg: {{VALUE}};' ) );
		$this->lgaep_slider( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-btn-r: {{SIZE}}{{UNIT}};' ), 60, null, array( 'px' ), array( 'separator' => 'before' ) );
		$this->lgaep_slider( 'btn_border_w', __( 'Border thickness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-btn-bw: {{SIZE}}{{UNIT}};' ), 8 );
		$this->add_responsive_control(
			'btn_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-slides' => '--lgaep-btn-pad: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->lgaep_car_style_controls();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$slides = isset( $s['slides'] ) && is_array( $s['slides'] ) ? $s['slides'] : array();
		if ( ! $slides ) {
			return;
		}
		$tag   = $this->lgaep_pick( $s, 'heading_tag', array_keys( self::lgaep_tags() ) );
		$anim  = $this->lgaep_pick( $s, 'content_anim', array( 'up', 'fade', 'zoom', 'side', 'none' ) );
		$kb    = 'yes' === $s['ken_burns'] ? ( 'out' === $s['kb_dir'] ? 'out' : 'in' ) : '';
		$delay = isset( $s['car_delay'] ) ? max( 1, min( 30, (float) $s['car_delay'] ) ) : 6;
		$cls   = 'lgaep-slides lgaep-slides--anim-' . $anim . ( $kb ? ' lgaep-slides--kb lgaep-slides--kb-' . $kb : '' );

		echo '<div class="' . esc_attr( $cls ) . '" style="--lgaep-kb-t:' . esc_attr( (string) ( $delay + 3 ) ) . 's">';
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper / clean SVG.
		echo $this->lgaep_car_open( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_open().
			$s,
			array(
				'label'       => __( 'Slides', 'laghavi-addons-pro-for-elementor' ),
				'dots_inside' => true,
			)
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( $slides as $i => $sl ) {
			$own   = isset( $sl['own_position'] ) && 'yes' === $sl['own_position'];
			$pos   = array( 'flex-start', 'center', 'flex-end' );
			$style = self::lgaep_style_attr(
				array(
					'background-color' => self::lgaep_item_colour( $sl, 'bg_color' ),
					'--lgaep-sl-text'  => self::lgaep_item_colour( $sl, 'text_color' ),
					'--lgaep-sl-x'     => $own && in_array( $sl['h_pos'], $pos, true ) ? $sl['h_pos'] : '',
					'--lgaep-sl-y'     => $own && in_array( $sl['v_pos'], $pos, true ) ? $sl['v_pos'] : '',
					'--lgaep-sl-align' => $own && in_array( $sl['text_align'], array( 'left', 'center', 'right' ), true ) ? $sl['text_align'] : '',
				)
			);
			$img   = '';
			if ( ! empty( $sl['bg_image']['id'] ) ) {
				$img = (string) wp_get_attachment_image_url( (int) $sl['bg_image']['id'], 'full' );
			}
			if ( '' === $img && ! empty( $sl['bg_image']['url'] ) ) {
				$img = $sl['bg_image']['url'];
			}
			$bg_pos   = in_array( $sl['bg_pos'], array( 'center center', 'center top', 'center bottom', 'left center', 'right center' ), true ) ? $sl['bg_pos'] : '';
			$bg_style = self::lgaep_style_attr(
				array(
					'background-image'    => '' !== $img ? 'url("' . esc_url( $img ) . '")' : '',
					'background-position' => $bg_pos,
				)
			);
			$ov_style = self::lgaep_style_attr( array( 'background-color' => self::lgaep_item_colour( $sl, 'overlay' ) ) );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Styles escaped in lgaep_style_attr().
			echo '<div class="lgaep-car__slide lgaep-slides__slide elementor-repeater-item-' . esc_attr( isset( $sl['_id'] ) ? $sl['_id'] : '' ) . '"' . $style . '>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Styles escaped in lgaep_style_attr().
			echo '<div class="lgaep-slides__bg" aria-hidden="true"' . $bg_style . '></div><div class="lgaep-slides__overlay" aria-hidden="true"' . $ov_style . '></div>';
			echo '<div class="lgaep-slides__inner"><div class="lgaep-slides__content">';
			if ( '' !== (string) $sl['heading'] ) {
				echo '<' . esc_html( $tag ) . ' class="lgaep-slides__heading">' . esc_html( $sl['heading'] ) . '</' . esc_html( $tag ) . '>';
			}
			if ( '' !== (string) $sl['text'] ) {
				echo '<div class="lgaep-slides__text">' . wp_kses_post( nl2br( $sl['text'] ) ) . '</div>';
			}
			if ( '' !== (string) $sl['btn_text'] && ! empty( $sl['btn_link']['url'] ) ) {
				$key = 'btn_' . $i;
				$this->add_link_attributes( $key, $sl['btn_link'] );
				$this->add_render_attribute( $key, 'class', 'lgaep-slides__btn' );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				echo '<div class="lgaep-slides__actions"><a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $sl['btn_text'] ) . '</a></div>';
			}
			echo '</div></div></div>';
		}
		echo $this->lgaep_car_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_close().
		echo '</div>';
	}
}
