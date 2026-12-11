<?php
/**
 * Progress Bar: line, line with steps, circle or half circle. Fills up when it scrolls into view.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;

/**
 * Progress bar widget.
 */
class LGAE_Widget_Progress_Bar extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'progress-bar';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-skill-bar';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_bar', array( 'label' => __( 'Progress bar', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Type', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'line',
				'options' => array(
					'line'   => __( 'Line', 'laghavi-addons-for-elementor' ),
					'steps'  => __( 'Line with steps', 'laghavi-addons-for-elementor' ),
					'circle' => __( 'Circle', 'laghavi-addons-for-elementor' ),
					'half'   => __( 'Half circle', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Web design', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'value',
			array(
				'label'   => __( 'Value (%)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SLIDER,
				'range'   => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default' => array( 'size' => 75 ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'steps',
			array(
				'label'     => __( 'Number of steps', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 40,
				'default'   => 10,
				'condition' => array( 'type' => 'steps' ),
			)
		);
		$this->add_control(
			'show_pct',
			array(
				'label'        => __( 'Show percentage', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'pct_place',
			array(
				'label'     => __( 'Percentage position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'head',
				'options'   => array(
					'head'   => __( 'Next to the title', 'laghavi-addons-for-elementor' ),
					'inside' => __( 'Inside the bar', 'laghavi-addons-for-elementor' ),
					'follow' => __( 'Bubble that follows the bar', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array(
					'type'     => 'line',
					'show_pct' => 'yes',
				),
			)
		);
		$this->add_control(
			'inner_text',
			array(
				'label'     => __( 'Text under the number', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'condition' => array( 'type' => array( 'circle', 'half' ) ),
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'   => __( 'Fill time (ms)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 10000,
				'step'    => 100,
				'default' => 1500,
			)
		);
		$this->add_control(
			'stripes',
			array(
				'label'        => __( 'Moving stripes', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'type' => 'line' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => self::align_options(),
				'selectors_dictionary' => array(
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-progress-bar' => '--lgae-pb-items: {{VALUE}};' ),
				'condition'            => array( 'type' => array( 'circle', 'half' ) ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: bar ---------- */
		$this->start_controls_section(
			'section_bar_style',
			array(
				'label' => __( 'Bar', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->size_control( 'height', __( 'Thickness', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar', '--lgae-pb-h', 60, 12, array( 'condition' => array( 'type' => array( 'line', 'steps' ) ) ) );
		$this->size_control( 'radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar', '--lgae-pb-r', 50, 50, array( 'condition' => array( 'type' => array( 'line', 'steps' ) ) ) );
		$this->size_control( 'step_gap', __( 'Space between steps', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar', '--lgae-pb-gap', 20, 4, array( 'condition' => array( 'type' => 'steps' ) ) );
		$this->size_control( 'size', __( 'Circle size', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar', '--lgae-pb-size', 500, 200, array( 'condition' => array( 'type' => array( 'circle', 'half' ) ) ) );
		$this->add_control(
			'stroke',
			array(
				'label'     => __( 'Ring thickness', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 1,
						'max' => 30,
					),
				),
				'default'   => array( 'size' => 8 ),
				'selectors' => array( '{{WRAPPER}} .lgae-progress-bar' => '--lgae-pb-stroke: {{SIZE}};' ),
				'condition' => array( 'type' => array( 'circle', 'half' ) ),
			)
		);
		$this->color_control( 'track', __( 'Track colour', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar', '--lgae-pb-track', '#e5e7eb' );
		$this->color_control( 'fill', __( 'Fill colour', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar', '--lgae-pb-fill', '#e2156b' );
		$this->color_control( 'fill_2', __( 'Second fill colour (gradient)', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar', '--lgae-pb-fill-2', '', array( 'condition' => array( 'type' => array( 'line', 'steps' ) ) ) );
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Title and percentage', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'title_color', __( 'Title colour', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar__title', 'color' );
		$this->font_control( 'title_type', __( 'Title font', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar__title' );
		$this->color_control( 'pct_color', __( 'Percentage colour', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar', '--lgae-pb-pct' );
		$this->font_control( 'pct_type', __( 'Percentage font', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar__pct' );
		$this->color_control( 'inner_color', __( 'Text under the number colour', 'laghavi-addons-for-elementor' ), '.lgae-progress-bar__sub', 'color', '', array( 'condition' => array( 'type' => array( 'circle', 'half' ) ) ) );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$type  = in_array( $s['type'], array( 'line', 'steps', 'circle', 'half' ), true ) ? $s['type'] : 'line';
		$value = isset( $s['value']['size'] ) && is_numeric( $s['value']['size'] ) ? max( 0, min( 100, (float) $s['value']['size'] ) ) : 0;
		$place = 'line' === $type && in_array( $s['pct_place'], array( 'head', 'inside', 'follow' ), true ) ? $s['pct_place'] : 'head';
		$pct   = 'yes' === $s['show_pct'] ? '<span class="lgae-progress-bar__pct"><span class="lgae-progress-bar__num">' . esc_html( (string) round( $value ) ) . '</span>%</span>' : '';
		$title = '' !== (string) $s['title'] ? '<span class="lgae-progress-bar__title">' . esc_html( $s['title'] ) . '</span>' : '';
		$data  = array(
			'value'    => $value,
			'duration' => max( 0, (int) $s['duration'] ),
		);
		$cls   = 'lgae-progress-bar lgae-progress-bar--' . $type . ( 'line' === $type ? ' lgae-progress-bar--pct-' . $place : '' ) . ( 'line' === $type && 'yes' === $s['stripes'] ? ' lgae-progress-bar--stripes' : '' );
		$steps = max( 2, min( 40, (int) $s['steps'] ) );

		printf(
			'<div class="%1$s" style="--lgae-pb-now: %2$s; --lgae-pb-steps: %3$d;" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%2$s"%4$s data-lgae-progress="%5$s">',
			esc_attr( $cls ),
			esc_attr( (string) $value ),
			(int) $steps,
			'' !== (string) $s['title'] ? ' aria-label="' . esc_attr( $s['title'] ) . '"' : '',
			esc_attr( wp_json_encode( $data ) )
		);

		if ( 'line' === $type || 'steps' === $type ) {
			if ( '' !== $title || ( '' !== $pct && 'head' === $place ) ) {
				echo '<div class="lgae-progress-bar__head">' . $title . ( 'head' === $place ? $pct : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
			}
			echo '<div class="lgae-progress-bar__track"><div class="lgae-progress-bar__fill">';
			if ( 'head' !== $place ) {
				echo $pct; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
			}
			echo '</div></div>';
		} else {
			$shape = 'half' === $type
				? '<path class="lgae-progress-bar__ring-track" d="M5 50 A45 45 0 0 1 95 50" pathLength="100"/><path class="lgae-progress-bar__ring-fill" d="M5 50 A45 45 0 0 1 95 50" pathLength="100"/>'
				: '<circle class="lgae-progress-bar__ring-track" cx="50" cy="50" r="45" pathLength="100"/><circle class="lgae-progress-bar__ring-fill" cx="50" cy="50" r="45" pathLength="100"/>';
			echo '<div class="lgae-progress-bar__circle">';
			echo '<svg class="lgae-progress-bar__svg" viewBox="' . ( 'half' === $type ? '0 0 100 55' : '0 0 100 100' ) . '" aria-hidden="true" focusable="false">' . $shape . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			echo '<div class="lgae-progress-bar__inner">' . $pct; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
			if ( '' !== (string) $s['inner_text'] ) {
				echo '<span class="lgae-progress-bar__sub">' . esc_html( $s['inner_text'] ) . '</span>';
			}
			echo '</div></div>';
			if ( '' !== $title ) {
				echo '<div class="lgae-progress-bar__head">' . $title . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
			}
		}
		echo '</div>';
	}
}
