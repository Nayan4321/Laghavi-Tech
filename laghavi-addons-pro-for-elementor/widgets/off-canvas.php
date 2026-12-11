<?php
/**
 * Off-Canvas Panel: a button that slides a panel in from any side, with text or an Elementor template inside.
 * The panel can lie over the page or push the page aside.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Box_Shadow;

require_once __DIR__ . '/parts/marketing-helpers.php';

/**
 * Off-Canvas Panel widget.
 */
class LGAEP_Widget_Off_Canvas extends LGAE_Widget {

	const LGAE_KEY = 'off-canvas';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-sidebar';
	}

	/**
	 * Elementor templates for the content chooser.
	 *
	 * @return array
	 */
	private static function templates() {
		$out   = array( '' => __( '— Choose a template —', 'laghavi-addons-pro-for-elementor' ) );
		$posts = get_posts(
			array(
				'post_type'      => array( 'elementor_library', 'lgae_layout' ),
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $p ) {
			$out[ $p->ID ] = $p->post_title;
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_button', array( 'label' => __( 'Button', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'btn_text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Open panel', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'btn_icon',
			array(
				'label'   => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'menu',
				'options' => array(
					''     => __( 'None', 'laghavi-addons-pro-for-elementor' ),
					'menu' => __( 'Three lines (menu)', 'laghavi-addons-pro-for-elementor' ),
				) + LGAEP_Marketing_Icons::names(),
			)
		);
		$this->add_responsive_control(
			'btn_align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'flex-start',
				'options'   => array(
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
				),
				'selectors' => array( '{{WRAPPER}} .lgaep-oc' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_panel', array( 'label' => __( 'Panel', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Content from', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'     => __( 'Text box', 'laghavi-addons-pro-for-elementor' ),
					'template' => __( 'An Elementor template', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Panel title', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Menu', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'content',
			array(
				'label'     => __( 'Content', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => '<p>' . __( 'Put anything here: links, contact details, a short form or opening hours.', 'laghavi-addons-pro-for-elementor' ) . '</p><ul><li><a href="#">' . __( 'Home', 'laghavi-addons-pro-for-elementor' ) . '</a></li><li><a href="#">' . __( 'About us', 'laghavi-addons-pro-for-elementor' ) . '</a></li><li><a href="#">' . __( 'Services', 'laghavi-addons-pro-for-elementor' ) . '</a></li><li><a href="#">' . __( 'Contact', 'laghavi-addons-pro-for-elementor' ) . '</a></li></ul>',
				'condition' => array( 'source' => 'text' ),
			)
		);
		$this->add_control(
			'template',
			array(
				'label'       => __( 'Template', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => self::templates(),
				'default'     => '',
				'label_block' => true,
				'condition'   => array( 'source' => 'template' ),
			)
		);
		$this->add_control(
			'side',
			array(
				'label'     => __( 'Comes in from', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'right',
				'options'   => array(
					'left'   => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
					'right'  => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
					'top'    => __( 'Top', 'laghavi-addons-pro-for-elementor' ),
					'bottom' => __( 'Bottom', 'laghavi-addons-pro-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Effect', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'overlay',
				'options' => array(
					'overlay' => __( 'Slide over the page', 'laghavi-addons-pro-for-elementor' ),
					'push'    => __( 'Push the page aside', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'size',
			array(
				'label'      => __( 'Panel width (left/right) or height (top/bottom)', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vw', 'vh', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 160,
						'max' => 1200,
					),
				),
				'default'    => array(
					'size' => 360,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-oc' => '--lgaep-oc-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'close_esc',
			array(
				'label'        => __( 'Close with Esc and a click outside', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'lock',
			array(
				'label'        => __( 'Stop the page scrolling while open', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: button ---------- */
		$this->start_controls_section(
			'section_btn_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_type',
				'selector' => '{{WRAPPER}} .lgaep-oc__toggle',
			)
		);
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-oc' => '--lgaep-oc-btn: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-oc' => '--lgaep-oc-btn-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-oc' => '--lgaep-oc-btn-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: panel ---------- */
		$this->start_controls_section(
			'section_panel_style',
			array(
				'label' => __( 'Panel', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'panel_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .lgaep-oc__panel',
			)
		);
		$this->add_control(
			'panel_text',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-oc__panel' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'panel_pad',
			array(
				'label'      => __( 'Inner space', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-oc__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .lgaep-oc__panel',
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Overlay colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-oc' => '--lgaep-oc-overlay: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-oc__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-oc__title',
			)
		);
		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Close button colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-oc__close' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Panel content.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function panel_html( $s ) {
		if ( 'template' === $s['source'] ) {
			$id = absint( $s['template'] );
			if ( ! $id || ! class_exists( '\Elementor\Plugin' ) || 'publish' !== get_post_status( $id ) ) {
				return '<p class="lgaep-oc__empty">' . esc_html__( 'Choose a template for the panel.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			}
			static $depth = 0;
			if ( $depth > 2 ) {
				return '';
			}
			++$depth;
			$html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
			--$depth;
			return (string) $html;
		}
		return $this->parse_text_editor( $s['content'] );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$side   = in_array( $s['side'], array( 'left', 'right', 'top', 'bottom' ), true ) ? $s['side'] : 'right';
		$effect = 'push' === $s['effect'] && in_array( $side, array( 'left', 'right' ), true ) ? 'push' : 'overlay';
		$panel  = 'lgaep-oc-panel-' . $this->get_id();
		$title  = 'lgaep-oc-title-' . $this->get_id();
		$data   = array(
			'esc'  => 'yes' === $s['close_esc'],
			'lock' => 'yes' === $s['lock'],
		);
		echo '<div class="' . esc_attr( 'lgaep-oc lgaep-oc--' . $side . ' lgaep-oc--' . $effect ) . '" data-oc="' . esc_attr( wp_json_encode( $data ) ) . '">';
		$text = (string) $s['btn_text'];
		echo '<button type="button" class="lgaep-oc__toggle" aria-expanded="false" aria-controls="' . esc_attr( $panel ) . '"' . ( '' === $text ? ' aria-label="' . esc_attr( $s['title'] ? $s['title'] : __( 'Open panel', 'laghavi-addons-pro-for-elementor' ) ) . '"' : '' ) . '>';
		if ( '' !== (string) $s['btn_icon'] ) {
			echo '<span class="lgaep-oc__toggle-icon">' . LGAEP_Marketing_Icons::svg( $s['btn_icon'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		if ( '' !== $text ) {
			echo '<span>' . esc_html( $text ) . '</span>';
		}
		echo '</button>';
		echo '<div class="lgaep-oc__layer" hidden>';
		echo '<div class="lgaep-oc__overlay"></div>';
		echo '<div class="lgaep-oc__panel" id="' . esc_attr( $panel ) . '" role="dialog" aria-modal="true"' . ( '' !== (string) $s['title'] ? ' aria-labelledby="' . esc_attr( $title ) . '"' : ' aria-label="' . esc_attr__( 'Panel', 'laghavi-addons-pro-for-elementor' ) . '"' ) . ' tabindex="-1">';
		echo '<div class="lgaep-oc__head">';
		if ( '' !== (string) $s['title'] ) {
			echo '<p class="lgaep-oc__title" id="' . esc_attr( $title ) . '">' . esc_html( $s['title'] ) . '</p>';
		}
		echo '<button type="button" class="lgaep-oc__close" aria-label="' . esc_attr__( 'Close', 'laghavi-addons-pro-for-elementor' ) . '">' . LGAEP_Marketing_Icons::svg( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '</div><div class="lgaep-oc__body">';
		echo $this->panel_html( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Editor content (filtered by Elementor) or Elementor template output.
		echo '</div></div></div></div>';
	}
}
