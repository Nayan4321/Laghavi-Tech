<?php
/**
 * Stacked Cards: cards that stay put and pile up on each other as the visitor scrolls,
 * either down the page or sliding in from the side.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Stacked Cards widget.
 */
class LGAEP_Widget_Stacked_Cards extends LGAE_Widget {

	use LGAEP_Creative_A;

	const LGAE_KEY = 'stacked-cards';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-flip-box';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_cards', array( 'label' => __( 'Cards', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'kicker',
			array(
				'label'       => __( 'Small text above the title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Card title', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'btn_text',
			array(
				'label' => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$r->add_control(
			'btn_link',
			array(
				'label'       => __( 'Button link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$r->add_control(
			'bg',
			array(
				'label'     => __( 'Card colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
			)
		);
		$r->add_control(
			'fg',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
			)
		);
		$samples = array(
			array( __( 'Step 1', 'laghavi-addons-pro-for-elementor' ), __( 'Tell us your goal', 'laghavi-addons-pro-for-elementor' ), __( 'A short call to understand what you sell, who buys it and what a win looks like.', 'laghavi-addons-pro-for-elementor' ), '#1b1449', '#ffffff', 1 ),
			array( __( 'Step 2', 'laghavi-addons-pro-for-elementor' ), __( 'We design the pages', 'laghavi-addons-pro-for-elementor' ), __( 'Clear layouts, real content and quick feedback rounds until it feels right.', 'laghavi-addons-pro-for-elementor' ), '#e2156b', '#ffffff', 2 ),
			array( __( 'Step 3', 'laghavi-addons-pro-for-elementor' ), __( 'Build and test', 'laghavi-addons-pro-for-elementor' ), __( 'Fast, accessible pages checked on every screen size before anyone sees them.', 'laghavi-addons-pro-for-elementor' ), '#f5f0ff', '#1b1449', 3 ),
			array( __( 'Step 4', 'laghavi-addons-pro-for-elementor' ), __( 'Launch and grow', 'laghavi-addons-pro-for-elementor' ), __( 'We go live, watch the numbers and keep improving what matters.', 'laghavi-addons-pro-for-elementor' ), '#0b3954', '#ffffff', 6 ),
		);
		$default = array();
		foreach ( $samples as $x ) {
			$default[] = array(
				'kicker' => $x[0],
				'title'  => $x[1],
				'text'   => $x[2],
				'bg'     => $x[3],
				'fg'     => $x[4],
				'image'  => array(
					'url' => self::lgaep_sample( 'photo-' . $x[5] ),
					'id'  => '',
				),
			);
		}
		$this->add_control(
			'cards',
			array(
				'label'       => __( 'Cards', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $default,
				'title_field' => '{{{ title }}}',
			)
		);
		$this->lgaep_select( 'title_tag', __( 'Title HTML tag', 'laghavi-addons-pro-for-elementor' ), self::lgaep_tags(), 'h3', array( 'separator' => 'before' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_stack', array( 'label' => __( 'Stacking', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'direction',
			__( 'Cards arrive', 'laghavi-addons-pro-for-elementor' ),
			array(
				'vertical'   => __( 'From below (page scrolls down)', 'laghavi-addons-pro-for-elementor' ),
				'horizontal' => __( 'From the side (section stays while cards slide in)', 'laghavi-addons-pro-for-elementor' ),
			),
			'vertical'
		);
		$this->lgaep_slider( 'top', __( 'Distance from the top of the screen', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-sc' => '--lgaep-sc-top: {{SIZE}}{{UNIT}};' ), 400, 90, array( 'px' ), array( 'description' => __( 'Leave room for a sticky header.', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_slider( 'step', __( 'Visible edge of the cards below', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-sc' => '--lgaep-sc-step: {{SIZE}}{{UNIT}};' ), 80, 18 );
		$this->lgaep_slider( 'scroll', __( 'Scroll distance for each card', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-sc' => '--lgaep-sc-scroll: {{SIZE}}{{UNIT}};' ), 1200, 60, array( 'vh', 'px' ), array( 'condition' => array( 'direction' => 'horizontal' ) ) );
		$this->lgaep_switch( 'shrink', __( 'Shrink the cards behind', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_select(
			'image_pos',
			__( 'Image', 'laghavi-addons-pro-for-elementor' ),
			array(
				'right' => __( 'Right of the text', 'laghavi-addons-pro-for-elementor' ),
				'left'  => __( 'Left of the text', 'laghavi-addons-pro-for-elementor' ),
				'none'  => __( 'No image', 'laghavi-addons-pro-for-elementor' ),
			),
			'right',
			array( 'separator' => 'before' )
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-sc';
		$this->lgaep_slider( 'card_h', __( 'Card height', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-sc-h: {{SIZE}}{{UNIT}};' ), 900, null, array( 'px', 'vh' ) );
		$this->lgaep_slider( 'card_gap', __( 'Space between cards', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-sc-gap: {{SIZE}}{{UNIT}};' ), 200, null, array( 'px', 'vh' ), array( 'condition' => array( 'direction' => 'vertical' ) ) );
		$this->lgaep_slider( 'card_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-sc-r: {{SIZE}}{{UNIT}};' ), 60 );
		$this->lgaep_slider( 'card_pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-sc-pad: {{SIZE}}{{UNIT}};' ), 120 );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .lgaep-sc__card',
			)
		);
		$this->lgaep_type( 'kicker_type', __( 'Small text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-sc__kicker', array( 'separator' => 'before' ) );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-sc__title' );
		$this->lgaep_type( 'text_type', __( 'Text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-sc__text' );
		$this->lgaep_colour( 'btn_bg', __( 'Button background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-sc-btn-bg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'btn_color', __( 'Button text', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-sc-btn: {{VALUE}};' ) );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$cards = isset( $s['cards'] ) && is_array( $s['cards'] ) ? $s['cards'] : array();
		if ( ! $cards ) {
			return;
		}
		$dir   = $this->lgaep_pick( $s, 'direction', array( 'vertical', 'horizontal' ) );
		$img   = $this->lgaep_pick( $s, 'image_pos', array( 'right', 'left', 'none' ) );
		$tag   = $this->lgaep_pick( $s, 'title_tag', array_keys( self::lgaep_tags() ) );
		$data  = array(
			'dir'    => $dir,
			'shrink' => 'yes' === $s['shrink'],
		);
		$count = count( $cards );
		echo '<div class="lgaep-sc lgaep-sc--' . esc_attr( $dir ) . ' lgaep-sc--img-' . esc_attr( $img ) . '" style="--lgaep-sc-n:' . esc_attr( (string) $count ) . '" data-lgaep-sc="' . esc_attr( wp_json_encode( $data ) ) . '">';
		echo '<div class="lgaep-sc__stage"><ol class="lgaep-sc__list">';
		foreach ( $cards as $i => $c ) {
			$style = self::lgaep_style_attr(
				array(
					'--lgaep-sc-i'  => (string) $i,
					'--lgaep-sc-bg' => self::lgaep_item_colour( $c, 'bg' ),
					'--lgaep-sc-fg' => self::lgaep_item_colour( $c, 'fg' ),
				)
			);
			echo '<li class="lgaep-sc__card elementor-repeater-item-' . esc_attr( isset( $c['_id'] ) ? $c['_id'] : '' ) . '"' . $style . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_style_attr().
			echo '<div class="lgaep-sc__body">';
			if ( '' !== (string) $c['kicker'] ) {
				echo '<p class="lgaep-sc__kicker">' . esc_html( $c['kicker'] ) . '</p>';
			}
			if ( '' !== (string) $c['title'] ) {
				echo '<' . esc_html( $tag ) . ' class="lgaep-sc__title">' . esc_html( $c['title'] ) . '</' . esc_html( $tag ) . '>';
			}
			if ( '' !== (string) $c['text'] ) {
				echo '<div class="lgaep-sc__text">' . wp_kses_post( wpautop( $c['text'] ) ) . '</div>';
			}
			if ( '' !== (string) $c['btn_text'] && ! empty( $c['btn_link']['url'] ) ) {
				$key = 'btn_' . $i;
				$this->add_link_attributes( $key, $c['btn_link'] );
				$this->add_render_attribute( $key, 'class', 'lgaep-sc__btn' );
				echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $c['btn_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
			}
			echo '</div>';
			if ( 'none' !== $img && ( ! empty( $c['image']['url'] ) || ! empty( $c['image']['id'] ) ) ) {
				echo '<div class="lgaep-sc__media">' . $this->lgaep_img( $c['image'], 'large', 'lgaep-sc__img', '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
			}
			echo '</li>';
		}
		echo '</ol></div></div>';
	}
}
