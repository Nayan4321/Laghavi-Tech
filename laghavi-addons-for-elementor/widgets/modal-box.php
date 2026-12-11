<?php
/**
 * Popup Box: a button, image or text (or the page loading) opens a popup with text or a saved template.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

/**
 * Popup box widget.
 */
class LGAE_Widget_Modal_Box extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'modal-box';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-lightbox';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Trigger ---------- */
		$this->start_controls_section( 'section_trigger', array( 'label' => __( 'Opens with', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Open the popup with', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'button',
				'options' => array(
					'button' => __( 'A button', 'laghavi-addons-for-elementor' ),
					'image'  => __( 'An image', 'laghavi-addons-for-elementor' ),
					'text'   => __( 'A text link', 'laghavi-addons-for-elementor' ),
					'load'   => __( 'The page loading (after a delay)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'btn_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Open popup', 'laghavi-addons-for-elementor' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'trigger' => array( 'button', 'text' ) ),
			)
		);
		$this->add_control(
			'btn_icon',
			array(
				'label'     => __( 'Button icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'skin'      => 'inline',
				'condition' => array( 'trigger' => 'button' ),
			)
		);
		$this->add_control(
			'trigger_image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => LGAE_URL . 'assets/img/interactive-2.svg' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'trigger' => 'image' ),
			)
		);
		$this->add_control(
			'image_alt',
			array(
				'label'     => __( 'Image description (for screen readers)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Open popup', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'trigger' => 'image' ),
			)
		);
		$this->add_control(
			'delay',
			array(
				'label'     => __( 'Delay (seconds)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 600,
				'default'   => 3,
				'condition' => array( 'trigger' => 'load' ),
			)
		);
		$this->add_control(
			'once_days',
			array(
				'label'       => __( 'Show again after (days)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 365,
				'default'     => 1,
				'description' => __( '0 shows the popup on every visit. The browser remembers it; no cookie is sent to the server.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'trigger' => 'load' ),
			)
		);
		$this->add_responsive_control(
			'trigger_align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'left',
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgae-modal-box' => 'text-align: {{VALUE}};' ),
				'condition' => array( 'trigger!' => 'load' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Popup content ---------- */
		$this->start_controls_section( 'section_popup', array( 'label' => __( 'Popup', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Hello there!', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		self::add_content_controls( $this, '<p>' . __( 'This is a popup. Put a short message, an offer or a form here. Press Esc or click outside to close it.', 'laghavi-addons-for-elementor' ) . '</p>' );
		$this->add_control(
			'popup_anim',
			array(
				'label'     => __( 'Animation', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'zoom',
				'separator' => 'before',
				'options'   => array(
					'fade'       => __( 'Fade', 'laghavi-addons-for-elementor' ),
					'zoom'       => __( 'Zoom in', 'laghavi-addons-for-elementor' ),
					'slide-up'   => __( 'Slide up', 'laghavi-addons-for-elementor' ),
					'slide-down' => __( 'Slide down', 'laghavi-addons-for-elementor' ),
					'none'       => __( 'None', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'position',
			array(
				'label'   => __( 'Position on screen', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'center',
				'options' => array(
					'center' => __( 'Middle', 'laghavi-addons-for-elementor' ),
					'top'    => __( 'Top', 'laghavi-addons-for-elementor' ),
					'bottom' => __( 'Bottom', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'close_esc',
			array(
				'label'        => __( 'Close with the Esc key', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'close_overlay',
			array(
				'label'        => __( 'Close when clicking outside', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'close_btn',
			array(
				'label'   => __( 'Close button', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'inside',
				'options' => array(
					'inside'  => __( 'Inside the popup', 'laghavi-addons-for-elementor' ),
					'outside' => __( 'Outside, in the corner of the screen', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: trigger ---------- */
		$this->start_controls_section(
			'section_trigger_style',
			array(
				'label'     => __( 'Button or link', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'trigger' => array( 'button', 'text', 'image' ) ),
			)
		);
		$this->font_control( 'btn_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-modal-box__trigger', array( 'condition' => array( 'trigger' => array( 'button', 'text' ) ) ) );
		$this->color_control( 'btn_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-modal-box', '--lgae-modal-btn-c', '', array( 'condition' => array( 'trigger' => array( 'button', 'text' ) ) ) );
		$this->color_control( 'btn_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-modal-box', '--lgae-modal-btn-bg', '', array( 'condition' => array( 'trigger' => 'button' ) ) );
		$this->color_control( 'btn_color_h', __( 'Text colour on hover', 'laghavi-addons-for-elementor' ), '.lgae-modal-box', '--lgae-modal-btn-c-h', '', array( 'condition' => array( 'trigger' => array( 'button', 'text' ) ) ) );
		$this->color_control( 'btn_bg_h', __( 'Background on hover', 'laghavi-addons-for-elementor' ), '.lgae-modal-box', '--lgae-modal-btn-bg-h', '', array( 'condition' => array( 'trigger' => 'button' ) ) );
		$this->add_responsive_control(
			'btn_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-modal-box__trigger--button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'condition'  => array( 'trigger' => 'button' ),
			)
		);
		$this->size_control( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-modal-box', '--lgae-modal-btn-r', 60, null, array( 'condition' => array( 'trigger' => array( 'button', 'image' ) ) ) );
		$this->size_control( 'image_w', __( 'Image width', 'laghavi-addons-for-elementor' ), '.lgae-modal-box__trigger--image', 'width', 1200, 320, array( 'condition' => array( 'trigger' => 'image' ) ) );
		$this->end_controls_section();

		/* ---------- Style: popup ---------- */
		$this->start_controls_section(
			'section_popup_style',
			array(
				'label' => __( 'Popup', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%', 'vw' ),
				'range'      => array(
					'px' => array(
						'min' => 200,
						'max' => 1400,
					),
				),
				'default'    => array(
					'size' => 560,
					'unit' => 'px',
				),
				'selectors'  => array( '.lgae-modal-box__overlay[data-owner="{{ID}}"]' => '--lgae-modal-w: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->color_control( 'popup_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-modal-box__dialog', 'background-color', '', array( 'selectors' => array( '.lgae-modal-box__overlay[data-owner="{{ID}}"] .lgae-modal-box__dialog' => 'background-color: {{VALUE}};' ) ) );
		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Screen overlay colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17, 24, 39, 0.6)',
				'selectors' => array( '.lgae-modal-box__overlay[data-owner="{{ID}}"]' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'popup_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '.lgae-modal-box__overlay[data-owner="{{ID}}"] .lgae-modal-box__dialog' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'popup_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '.lgae-modal-box__overlay[data-owner="{{ID}}"] .lgae-modal-box__dialog' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'popup_border',
				'selector' => '.lgae-modal-box__overlay[data-owner="{{ID}}"] .lgae-modal-box__dialog',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'popup_shadow',
				'selector' => '.lgae-modal-box__overlay[data-owner="{{ID}}"] .lgae-modal-box__dialog',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '.lgae-modal-box__overlay[data-owner="{{ID}}"] .lgae-modal-box__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '.lgae-modal-box__overlay[data-owner="{{ID}}"] .lgae-modal-box__title',
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '.lgae-modal-box__overlay[data-owner="{{ID}}"] .lgae-modal-box__body' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'close_color',
			array(
				'label'     => __( 'Close button colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '.lgae-modal-box__overlay[data-owner="{{ID}}"]' => '--lgae-modal-close: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$trigger = in_array( $s['trigger'], array( 'button', 'image', 'text', 'load' ), true ) ? $s['trigger'] : 'button';
		$anim    = in_array( $s['popup_anim'], array( 'fade', 'zoom', 'slide-up', 'slide-down', 'none' ), true ) ? $s['popup_anim'] : 'zoom';
		$pos     = in_array( $s['position'], array( 'center', 'top', 'bottom' ), true ) ? $s['position'] : 'center';
		$id      = $this->get_id();
		$uid     = 'lgae-modal-' . $id;
		$opts    = array(
			'trigger' => $trigger,
			'delay'   => max( 0, (int) $s['delay'] ),
			'days'    => max( 0, (int) $s['once_days'] ),
			'esc'     => 'yes' === $s['close_esc'],
			'overlay' => 'yes' === $s['close_overlay'],
		);

		echo '<div class="lgae-modal-box" data-lgae-modal="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		$aria = ' aria-haspopup="dialog" aria-controls="' . esc_attr( $uid ) . '"';
		if ( 'button' === $trigger ) {
			echo '<button type="button" class="lgae-modal-box__trigger lgae-modal-box__trigger--button"' . $aria . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			echo self::icon_html( $s['btn_icon'], 'lgae-modal-box__btn-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
			echo '<span>' . esc_html( $s['btn_text'] ) . '</span></button>';
		} elseif ( 'text' === $trigger ) {
			echo '<button type="button" class="lgae-modal-box__trigger lgae-modal-box__trigger--text"' . $aria . '>' . esc_html( $s['btn_text'] ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		} elseif ( 'image' === $trigger ) {
			$url = ! empty( $s['trigger_image']['id'] ) ? wp_get_attachment_image_url( (int) $s['trigger_image']['id'], 'large' ) : '';
			if ( ! $url ) {
				$url = isset( $s['trigger_image']['url'] ) ? $s['trigger_image']['url'] : '';
			}
			echo '<button type="button" class="lgae-modal-box__trigger lgae-modal-box__trigger--image"' . $aria . '><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $s['image_alt'] ) . '" loading="lazy" /></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		} elseif ( $this->is_editor() ) {
			echo '<button type="button" class="lgae-modal-box__trigger lgae-modal-box__trigger--button"' . $aria . '>' . esc_html__( 'Preview popup (opens on page load)', 'laghavi-addons-for-elementor' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}

		$has_title = '' !== trim( (string) $s['title'] );
		echo '<div class="lgae-modal-box__overlay lgae-modal-box--' . esc_attr( $anim ) . ' lgae-modal-box--' . esc_attr( $pos ) . ' lgae-modal-box--close-' . ( 'outside' === $s['close_btn'] ? 'outside' : 'inside' ) . '" data-owner="' . esc_attr( $id ) . '" hidden>';
		echo '<div class="lgae-modal-box__dialog" id="' . esc_attr( $uid ) . '" role="dialog" aria-modal="true" tabindex="-1"' . ( $has_title ? ' aria-labelledby="' . esc_attr( $uid . '-t' ) . '"' : ' aria-label="' . esc_attr__( 'Popup', 'laghavi-addons-for-elementor' ) . '"' ) . '>';
		echo '<button type="button" class="lgae-modal-box__close" aria-label="' . esc_attr__( 'Close', 'laghavi-addons-for-elementor' ) . '"><span aria-hidden="true">&times;</span></button>';
		if ( $has_title ) {
			echo '<h2 class="lgae-modal-box__title" id="' . esc_attr( $uid . '-t' ) . '">' . esc_html( $s['title'] ) . '</h2>';
		}
		echo '<div class="lgae-modal-box__body">';
		echo $this->item_content( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Text is run through wp_kses_post(); templates are Elementor's own output.
		echo '</div></div></div></div>';
	}
}
