<?php
/**
 * Lottie Animation: plays a Lottie (Bodymovin) JSON file from a link or the media library,
 * on load, when visible, on hover, on click or linked to scrolling. Uses the bundled lottie-web (MIT).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Css_Filter;

/**
 * Lottie widget.
 */
class LGAE_Widget_Lottie extends LGAE_Widget {

	const LGAE_KEY = 'lottie';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-lottie';
	}

	/**
	 * Scripts. The library handle 'lgae-lottie' is the same as this widget's automatic script handle,
	 * so the widget script is registered here under its own name.
	 *
	 * @return array
	 */
	public function get_script_depends(): array {
		LGAE_Plugin::register_assets();
		if ( ! wp_script_is( 'lgae-lottie-player', 'registered' ) ) {
			wp_register_script( 'lgae-lottie-player', LGAE_URL . 'assets/js/lottie.js', array( 'lgae-common', 'lgae-lottie' ), LGAE_VERSION, true );
		}
		return array( 'lgae-lottie-player' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_lottie', array( 'label' => __( 'Animation', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Animation file', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'sample',
				'options' => array(
					'sample' => __( 'Sample animation', 'laghavi-addons-for-elementor' ),
					'url'    => __( 'Link to a JSON file', 'laghavi-addons-for-elementor' ),
					'file'   => __( 'Upload a JSON file', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'json_url',
			array(
				'label'       => __( 'JSON file link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'input_type'  => 'url',
				'placeholder' => 'https://example.com/animation.json',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'The other site must allow loading (CORS). Files on your own site always work.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'source' => 'url' ),
			)
		);
		$this->add_control(
			'json_file',
			array(
				'label'       => __( 'JSON file', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'application/json' ),
				'description' => __( 'WordPress blocks JSON uploads unless they are allowed (Elementor > Settings > Advanced > Enable Unfiltered File Uploads). You can also upload the file elsewhere and use a link.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'source' => 'file' ),
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'     => __( 'Play', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'view',
				'separator' => 'before',
				'options'   => array(
					'load'   => __( 'As soon as the page loads', 'laghavi-addons-for-elementor' ),
					'view'   => __( 'When it scrolls into view', 'laghavi-addons-for-elementor' ),
					'hover'  => __( 'On mouse hover', 'laghavi-addons-for-elementor' ),
					'click'  => __( 'On click', 'laghavi-addons-for-elementor' ),
					'scroll' => __( 'Linked to page scrolling', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'leave',
			array(
				'label'     => __( 'When the mouse leaves', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'pause',
				'options'   => array(
					'pause'   => __( 'Pause', 'laghavi-addons-for-elementor' ),
					'reverse' => __( 'Play backwards', 'laghavi-addons-for-elementor' ),
					'reset'   => __( 'Go back to the start', 'laghavi-addons-for-elementor' ),
					'none'    => __( 'Keep playing', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'trigger' => 'hover' ),
			)
		);
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'trigger!' => 'scroll' ),
			)
		);
		$this->add_control(
			'speed',
			array(
				'label'     => __( 'Speed', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 5,
						'step' => 0.1,
					),
				),
				'default'   => array( 'size' => 1 ),
				'condition' => array( 'trigger!' => 'scroll' ),
			)
		);
		$this->add_control(
			'reverse',
			array(
				'label'        => __( 'Play backwards', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'scroll_start',
			array(
				'label'       => __( 'Start when the top is at (% of screen height)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'     => array( 'size' => 100 ),
				'description' => __( '100 = the animation starts when it enters at the bottom of the screen.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'trigger' => 'scroll' ),
			)
		);
		$this->add_control(
			'scroll_end',
			array(
				'label'     => __( 'End when the top is at (% of screen height)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'   => array( 'size' => 20 ),
				'condition' => array( 'trigger' => 'scroll' ),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'separator'   => 'before',
				'condition'   => array( 'trigger!' => 'click' ),
			)
		);
		$this->add_control(
			'label',
			array(
				'label'       => __( 'Description for screen readers', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Leave empty if it is only decoration', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Animation', 'laghavi-addons-for-elementor' ),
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
						'min' => 20,
						'max' => 1200,
					),
				),
				'default'    => array(
					'size' => 300,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-lottie' => '--lgae-w: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'left'   => 'margin-right: auto; margin-left: 0;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right'  => 'margin-left: auto; margin-right: 0;',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-lottie' => '{{VALUE}}' ),
			)
		);
		$this->add_control(
			'opacity',
			array(
				'label'     => __( 'Opacity', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-lottie' => 'opacity: {{SIZE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'filter',
				'selector' => '{{WRAPPER}} .lgae-lottie',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * The JSON address to load.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function src( $s ) {
		if ( 'url' === $s['source'] ) {
			return trim( (string) $s['json_url'] );
		}
		if ( 'file' === $s['source'] ) {
			$id = isset( $s['json_file']['id'] ) ? (int) $s['json_file']['id'] : 0;
			if ( $id ) {
				$u = wp_get_attachment_url( $id );
				if ( $u ) {
					return $u;
				}
			}
			return isset( $s['json_file']['url'] ) ? (string) $s['json_file']['url'] : '';
		}
		return LGAE_URL . 'assets/img/media-sample-animation.json';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s   = $this->get_settings_for_display();
		$src = $this->src( $s );
		$src = esc_url_raw( $src, array( 'http', 'https' ) );
		if ( '' === $src ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="lgae-lottie__empty">' . esc_html__( 'Add a link to a Lottie JSON file.', 'laghavi-addons-for-elementor' ) . '</p>';
			}
			return;
		}
		$trigger = in_array( $s['trigger'], array( 'load', 'view', 'hover', 'click', 'scroll' ), true ) ? $s['trigger'] : 'view';
		$opts    = array(
			'src'     => $src,
			'trigger' => $trigger,
			'loop'    => 'yes' === $s['loop'],
			'speed'   => isset( $s['speed']['size'] ) ? max( 0.1, min( 5, (float) $s['speed']['size'] ) ) : 1,
			'reverse' => 'yes' === $s['reverse'],
			'leave'   => in_array( $s['leave'], array( 'pause', 'reverse', 'reset', 'none' ), true ) ? $s['leave'] : 'pause',
			'start'   => isset( $s['scroll_start']['size'] ) ? (float) $s['scroll_start']['size'] : 100,
			'end'     => isset( $s['scroll_end']['size'] ) ? (float) $s['scroll_end']['size'] : 20,
		);
		$label   = trim( (string) $s['label'] );
		$a11y    = '' !== $label ? ' role="img" aria-label="' . esc_attr( $label ) . '"' : ' aria-hidden="true"';
		$box     = '<div class="lgae-lottie__box"' . $a11y . '></div>';

		echo '<div class="lgae-lottie lgae-lottie--' . esc_attr( $trigger ) . '" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		if ( 'click' === $trigger ) {
			echo '<button type="button" class="lgae-lottie__play" aria-label="' . esc_attr( '' !== $label ? $label : __( 'Play the animation', 'laghavi-addons-for-elementor' ) ) . '">' . $box . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $box is built from escaped parts.
		} elseif ( ! empty( $s['link']['url'] ) ) {
			$this->add_link_attributes( 'link', $s['link'] );
			$this->add_render_attribute( 'link', 'class', 'lgae-lottie__link' );
			if ( '' !== $label ) {
				$this->add_render_attribute( 'link', 'aria-label', $label );
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes; $box is built from escaped parts.
			echo '<a ' . $this->get_render_attribute_string( 'link' ) . '>' . $box . '</a>';
		} else {
			echo $box; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
		echo '</div>';
	}
}
