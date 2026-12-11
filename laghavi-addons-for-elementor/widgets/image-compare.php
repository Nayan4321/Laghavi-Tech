<?php
/**
 * Before and After: two images on top of each other with a handle to drag (or move with the keyboard)
 * between them, side to side or up and down, with labels.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

/**
 * Image Compare widget.
 */
class LGAE_Widget_Image_Compare extends LGAE_Widget {

	const LGAE_KEY = 'image-compare';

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
		$this->start_controls_section( 'section_images', array( 'label' => __( 'Images', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'before',
			array(
				'label'   => __( 'Before image', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => LGAE_URL . 'assets/img/media-before.svg' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'before_label',
			array(
				'label'   => __( 'Before label', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Before', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'after',
			array(
				'label'     => __( 'After image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'default'   => array( 'url' => LGAE_URL . 'assets/img/media-after.svg' ),
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'after_label',
			array(
				'label'   => __( 'After label', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'After', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Image file size', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'large',
				'separator' => 'before',
				'options'   => array(
					'medium'       => __( 'Medium', 'laghavi-addons-for-elementor' ),
					'medium_large' => __( 'Medium large', 'laghavi-addons-for-elementor' ),
					'large'        => __( 'Large', 'laghavi-addons-for-elementor' ),
					'full'         => __( 'Full', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_settings', array( 'label' => __( 'Slider', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'orientation',
			array(
				'label'   => __( 'Direction', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Side by side (left and right)', 'laghavi-addons-for-elementor' ),
					'vertical'   => __( 'Top and bottom', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'start',
			array(
				'label'   => __( 'Start position (%)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SLIDER,
				'range'   => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default' => array( 'size' => 50 ),
			)
		);
		$this->add_control(
			'move_on_hover',
			array(
				'label'        => __( 'Follow the mouse (no click needed)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'labels',
			array(
				'label'   => __( 'Show labels', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'always',
				'options' => array(
					'always' => __( 'Always', 'laghavi-addons-for-elementor' ),
					'hover'  => __( 'On hover', 'laghavi-addons-for-elementor' ),
					'none'   => __( 'Never', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Shape', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'auto',
				'options'   => array(
					'auto'   => __( 'Same as the before image', 'laghavi-addons-for-elementor' ),
					'1 / 1'  => __( 'Square', 'laghavi-addons-for-elementor' ),
					'4 / 3'  => __( 'Landscape 4:3', 'laghavi-addons-for-elementor' ),
					'16 / 9' => __( 'Wide 16:9', 'laghavi-addons-for-elementor' ),
					'3 / 4'  => __( 'Portrait 3:4', 'laghavi-addons-for-elementor' ),
				),
				'render_type' => 'template', // Read in render(): keep it in the front-end settings.
				'selectors' => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-ratio: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Largest width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 1600,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-image-compare' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'default'    => array(
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-image-compare',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_handle_style',
			array(
				'label' => __( 'Divider and handle', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'line_width',
			array(
				'label'      => __( 'Divider thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 10,
					),
				),
				'default'    => array(
					'size' => 3,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-line: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Divider colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-line-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'handle_size',
			array(
				'label'      => __( 'Handle size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 24,
						'max' => 90,
					),
				),
				'default'    => array(
					'size' => 48,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-handle: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'handle_bg',
			array(
				'label'     => __( 'Handle background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-handle-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'handle_color',
			array(
				'label'     => __( 'Handle arrow colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-handle-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_label_style',
			array(
				'label'     => __( 'Labels', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'labels!' => 'none' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_type',
				'selector' => '{{WRAPPER}} .lgae-image-compare__label',
			)
		);
		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-label: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'label_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17,24,39,0.6)',
				'selectors' => array( '{{WRAPPER}} .lgae-image-compare' => '--lgae-label-bg: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * One image.
	 *
	 * @param array  $media Media setting.
	 * @param string $size  Size.
	 * @param string $cls   Class.
	 * @param string $alt   Fallback alt.
	 * @return string
	 */
	private function img( $media, $size, $cls, $alt ) {
		$id = isset( $media['id'] ) ? (int) $media['id'] : 0;
		if ( $id ) {
			$a   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			$img = wp_get_attachment_image(
				$id,
				$size,
				false,
				array(
					'class'     => $cls,
					'alt'       => '' !== $a ? $a : $alt,
					'draggable' => 'false',
				)
			);
			if ( $img ) {
				return $img;
			}
		}
		$url = ! empty( $media['url'] ) ? $media['url'] : \Elementor\Utils::get_placeholder_image_src();
		return '<img class="' . esc_attr( $cls ) . '" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" draggable="false" />';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$vert   = 'vertical' === $s['orientation'];
		$size   = in_array( $s['image_size'], array( 'medium', 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'large';
		$start  = isset( $s['start']['size'] ) ? max( 0, min( 100, (float) $s['start']['size'] ) ) : 50;
		$labels = in_array( $s['labels'], array( 'always', 'hover', 'none' ), true ) ? $s['labels'] : 'always';
		$bl     = trim( (string) $s['before_label'] );
		$al     = trim( (string) $s['after_label'] );
		$cls    = 'lgae-image-compare lgae-image-compare--' . ( $vert ? 'vertical' : 'horizontal' ) . ' lgae-image-compare--labels-' . $labels;
		if ( ! empty( $s['ratio'] ) && 'auto' !== $s['ratio'] ) {
			$cls .= ' lgae-image-compare--fixed';
		}
		$opts = array( 'hover' => 'yes' === $s['move_on_hover'] );

		echo '<div class="' . esc_attr( $cls ) . '" style="--lgae-pos:' . esc_attr( (string) $start ) . '%" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		echo $this->img( $s['before'], $size, 'lgae-image-compare__img lgae-image-compare__before', '' !== $bl ? $bl : __( 'Before', 'laghavi-addons-for-elementor' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in img().
		echo '<div class="lgae-image-compare__top">';
		echo $this->img( $s['after'], $size, 'lgae-image-compare__img lgae-image-compare__after', '' !== $al ? $al : __( 'After', 'laghavi-addons-for-elementor' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in img().
		echo '</div>';
		if ( 'none' !== $labels ) {
			if ( '' !== $bl ) {
				echo '<span class="lgae-image-compare__label lgae-image-compare__label--before" aria-hidden="true">' . esc_html( $bl ) . '</span>';
			}
			if ( '' !== $al ) {
				echo '<span class="lgae-image-compare__label lgae-image-compare__label--after" aria-hidden="true">' . esc_html( $al ) . '</span>';
			}
		}
		/* translators: 1: before label, 2: after label. */
		$name = sprintf( __( 'Compare %1$s and %2$s', 'laghavi-addons-for-elementor' ), '' !== $bl ? $bl : __( 'before', 'laghavi-addons-for-elementor' ), '' !== $al ? $al : __( 'after', 'laghavi-addons-for-elementor' ) );
		echo '<div class="lgae-image-compare__handle" role="slider" tabindex="0" aria-label="' . esc_attr( $name ) . '" aria-orientation="' . ( $vert ? 'vertical' : 'horizontal' ) . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) round( $start ) ) . '" aria-valuetext="' . esc_attr( round( $start ) . '%' ) . '">';
		echo '<span class="lgae-image-compare__knob"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
		echo '</div></div>';
	}
}
