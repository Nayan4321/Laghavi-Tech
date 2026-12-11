<?php
/**
 * Tooltip: text, an icon, an image or a button that shows a small tip on hover or click.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

/**
 * Tooltip widget.
 */
class LGAE_Widget_Tooltip extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'tooltip';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-alert';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Tooltip', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Show the tooltip on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'   => __( 'Text', 'laghavi-addons-for-elementor' ),
					'icon'   => __( 'Icon', 'laghavi-addons-for-elementor' ),
					'image'  => __( 'Image', 'laghavi-addons-for-elementor' ),
					'button' => __( 'Button', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Hover over me', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'type' => array( 'text', 'button' ) ),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-info-circle',
					'library' => 'fa-solid',
				),
				'condition' => array( 'type' => array( 'icon', 'button' ) ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => LGAE_URL . 'assets/img/interactive-avatar-1.svg' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'type' => 'image' ),
			)
		);
		$this->add_control(
			'label',
			array(
				'label'       => __( 'Label for screen readers', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'More information', 'laghavi-addons-for-elementor' ),
				'description' => __( 'Read out for an icon or image.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'type' => array( 'icon', 'image' ) ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link (optional)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'condition'   => array( 'trigger' => 'hover' ),
			)
		);
		$this->add_control(
			'tip',
			array(
				'label'     => __( 'Tooltip text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => __( 'A short, helpful tip shows here.', 'laghavi-addons-for-elementor' ),
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'position',
			array(
				'label'   => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'    => __( 'Top', 'laghavi-addons-for-elementor' ),
					'right'  => __( 'Right', 'laghavi-addons-for-elementor' ),
					'bottom' => __( 'Bottom', 'laghavi-addons-for-elementor' ),
					'left'   => __( 'Left', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Show on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover' => __( 'Hover and keyboard focus', 'laghavi-addons-for-elementor' ),
					'click' => __( 'Click', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'tip_anim',
			array(
				'label'   => __( 'Animation', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slide',
				'options' => array(
					'slide' => __( 'Fade and slide', 'laghavi-addons-for-elementor' ),
					'fade'  => __( 'Fade', 'laghavi-addons-for-elementor' ),
					'zoom'  => __( 'Zoom', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgae-tooltip' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: element ---------- */
		$this->start_controls_section(
			'section_el_style',
			array(
				'label' => __( 'Text, icon, image or button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->font_control( 'el_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-tooltip__trigger', array( 'condition' => array( 'type' => array( 'text', 'button' ) ) ) );
		$this->add_control(
			'el_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-tooltip' => '--lgae-tip-el-c: {{VALUE}}; --lgae-tip-btn-c: {{VALUE}};' ),
			)
		);
		$this->color_control( 'el_bg', __( 'Button background', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-el-bg', '', array( 'condition' => array( 'type' => 'button' ) ) );
		$this->size_control( 'icon_size', __( 'Icon size', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-icon', 200, null, array( 'condition' => array( 'type' => array( 'icon', 'button' ) ) ) );
		$this->size_control( 'image_w', __( 'Image width', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-img', 800, null, array( 'condition' => array( 'type' => 'image' ) ) );
		$this->size_control( 'el_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-el-r', 200, null, array( 'condition' => array( 'type' => array( 'image', 'button' ) ) ) );
		$this->end_controls_section();

		/* ---------- Style: bubble ---------- */
		$this->start_controls_section(
			'section_tip_style',
			array(
				'label' => __( 'Tooltip', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->size_control( 'tip_w', __( 'Maximum width', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-w', 600, 240 );
		$this->size_control( 'tip_dist', __( 'Distance', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-dist', 60, 12 );
		$this->color_control( 'tip_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-bg', '#111827' );
		$this->color_control( 'tip_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-c', '#ffffff' );
		$this->font_control( 'tip_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-tooltip__bubble' );
		$this->size_control( 'tip_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-tooltip', '--lgae-tip-r', 30, 8 );
		$this->add_responsive_control(
			'tip_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-tooltip__bubble' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'arrow',
			array(
				'label'        => __( 'Show arrow', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'tip_shadow',
				'selector' => '{{WRAPPER}} .lgae-tooltip__bubble',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$type    = in_array( $s['type'], array( 'text', 'icon', 'image', 'button' ), true ) ? $s['type'] : 'text';
		$pos     = in_array( $s['position'], array( 'top', 'right', 'bottom', 'left' ), true ) ? $s['position'] : 'top';
		$trigger = 'click' === $s['trigger'] ? 'click' : 'hover';
		$anim    = in_array( $s['tip_anim'], array( 'slide', 'fade', 'zoom' ), true ) ? $s['tip_anim'] : 'slide';
		$uid     = 'lgae-tip-' . $this->get_id();
		$cls     = 'lgae-tooltip lgae-tooltip--' . $pos . ' lgae-tooltip--' . $trigger . ' lgae-tooltip--' . $anim . ( 'yes' === $s['arrow'] ? ' lgae-tooltip--arrow' : '' );

		/* What the visitor sees. */
		$inner = '';
		$label = '';
		if ( 'text' === $type ) {
			$inner = esc_html( $s['text'] );
		} elseif ( 'button' === $type ) {
			$inner = self::icon_html( $s['icon'], 'lgae-tooltip__icon' ) . '<span>' . esc_html( $s['text'] ) . '</span>';
		} elseif ( 'icon' === $type ) {
			$inner = self::icon_html( $s['icon'], 'lgae-tooltip__icon' );
			$label = $s['label'];
		} else {
			$url = ! empty( $s['image']['id'] ) ? wp_get_attachment_image_url( (int) $s['image']['id'], 'medium_large' ) : '';
			if ( ! $url ) {
				$url = isset( $s['image']['url'] ) ? $s['image']['url'] : '';
			}
			$inner = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $s['label'] ) . '" loading="lazy" />';
		}

		$tcls = 'lgae-tooltip__trigger lgae-tooltip__trigger--' . $type;
		$aria = ( '' !== (string) $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		echo '<div class="' . esc_attr( $cls ) . '"><span class="lgae-tooltip__wrap">';
		if ( 'click' === $trigger ) {
			echo '<button type="button" class="' . esc_attr( $tcls ) . '" aria-expanded="false" aria-controls="' . esc_attr( $uid ) . '"' . $aria . '>' . $inner . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		} elseif ( ! empty( $s['link']['url'] ) ) {
			$this->add_link_attributes( 'link', $s['link'] );
			$this->add_render_attribute( 'link', 'class', $tcls );
			$this->add_render_attribute( 'link', 'aria-describedby', $uid );
			if ( '' !== (string) $label ) {
				$this->add_render_attribute( 'link', 'aria-label', $label );
			}
			echo '<a ' . $this->get_render_attribute_string( 'link' ) . '>' . $inner . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes attributes; inner built from escaped parts.
		} else {
			echo '<span class="' . esc_attr( $tcls ) . '" tabindex="0" aria-describedby="' . esc_attr( $uid ) . '"' . ( '' !== (string) $label ? ' role="img"' : '' ) . $aria . '>' . $inner . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
		echo '<span class="lgae-tooltip__bubble" id="' . esc_attr( $uid ) . '" role="tooltip">' . wp_kses_post( nl2br( $s['tip'] ) ) . '</span>';
		echo '</span></div>';
	}
}
