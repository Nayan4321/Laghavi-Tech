<?php
/**
 * Progress Tracker: how far a visitor has read the page, the surrounding container or any element – as a bar or a circle,
 * in place or fixed to the edge of the screen, with an optional percentage.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;

/**
 * Progress Tracker widget.
 */
class LGAEP_Widget_Progress_Tracker extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'progress-tracker';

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
		$this->start_controls_section( 'section_tracker', array( 'label' => __( 'Progress tracker', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'target',
			array(
				'label'   => __( 'Track reading of', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'page',
				'options' => array(
					'page'     => __( 'The whole page', 'laghavi-addons-pro-for-elementor' ),
					'parent'   => __( 'The container this widget is in', 'laghavi-addons-pro-for-elementor' ),
					'selector' => __( 'An element (CSS selector)', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'selector',
			array(
				'label'       => __( 'CSS selector', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '.entry-content',
				'description' => __( 'For example #article or .entry-content. The first match is used.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'target' => 'selector' ),
			)
		);
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Shape', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bar',
				'options' => array(
					'bar'    => __( 'Bar', 'laghavi-addons-pro-for-elementor' ),
					'circle' => __( 'Circle', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'place_bar',
			array(
				'label'     => __( 'Position', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inline',
				'options'   => array(
					'inline' => __( 'Where the widget is', 'laghavi-addons-pro-for-elementor' ),
					'top'    => __( 'Fixed to the top of the screen', 'laghavi-addons-pro-for-elementor' ),
					'bottom' => __( 'Fixed to the bottom of the screen', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'type' => 'bar' ),
			)
		);
		$this->add_control(
			'place_circle',
			array(
				'label'     => __( 'Position', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inline',
				'options'   => array(
					'inline'       => __( 'Where the widget is', 'laghavi-addons-pro-for-elementor' ),
					'bottom-right' => __( 'Fixed, bottom right', 'laghavi-addons-pro-for-elementor' ),
					'bottom-left'  => __( 'Fixed, bottom left', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'type' => 'circle' ),
			)
		);
		$this->add_control(
			'label',
			array(
				'label'       => __( 'Label', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Reading progress', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Read out by screen readers; shown next to an in-place bar.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'show_label',
			array(
				'label'        => __( 'Show the label', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'percent',
			array(
				'label'        => __( 'Show percentage', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'to_top',
			array(
				'label'        => __( 'Click the circle to go back to the top', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'type' => 'circle' ),
			)
		);
		$this->add_control(
			'hide_start',
			array(
				'label'        => __( 'Hide a fixed tracker until reading starts', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_style', __( 'Tracker', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'fill', __( 'Progress colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker', '--lgaep-pt-fill', '#E2156B' );
		$this->lgaep_color( 'fill2', __( 'Second colour (gradient)', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker', '--lgaep-pt-fill2', '#5B3DF5' );
		$this->lgaep_color( 'track', __( 'Track colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker', '--lgaep-pt-track', 'rgba(27,20,73,0.12)' );
		$this->lgaep_color( 'text', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker', '--lgaep-pt-text' );
		$this->lgaep_px( 'thickness', __( 'Bar thickness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker', '--lgaep-pt-h', 8, 40, false, array( 'condition' => array( 'type' => 'bar' ) ) );
		$this->lgaep_px( 'size', __( 'Circle size', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker', '--lgaep-pt-size', 72, 240, false, array( 'condition' => array( 'type' => 'circle' ) ) );
		$this->lgaep_color( 'circle_bg', __( 'Circle background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker', '--lgaep-pt-bg', '#FFFFFF', array( 'condition' => array( 'type' => 'circle' ) ) );
		$this->lgaep_px( 'offset', __( 'Distance from the screen edge', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker', '--lgaep-pt-edge', 24, 120 );
		$this->lgaep_type( 'text_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-progress-tracker__label, {{WRAPPER}} .lgaep-progress-tracker__pct' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$type  = self::lgaep_pick( $s, 'type', array( 'bar', 'circle' ), 'bar' );
		$place = 'bar' === $type
			? self::lgaep_pick( $s, 'place_bar', array( 'inline', 'top', 'bottom' ), 'inline' )
			: self::lgaep_pick( $s, 'place_circle', array( 'inline', 'bottom-right', 'bottom-left' ), 'inline' );
		// The editor shows a fixed tracker in place, so it can be styled.
		if ( $this->lgaep_is_editor() ) {
			$place = 'inline';
		}
		$label = self::lgaep_val( $s, 'label' );
		if ( '' === $label ) {
			$label = __( 'Reading progress', 'laghavi-addons-pro-for-elementor' );
		}
		$pct   = 'yes' === self::lgaep_val( $s, 'percent' );
		$top   = 'circle' === $type && 'yes' === self::lgaep_val( $s, 'to_top' );
		$data  = array(
			'target' => self::lgaep_pick( $s, 'target', array( 'page', 'parent', 'selector' ), 'page' ),
			'sel'    => self::lgaep_val( $s, 'selector' ),
			'hide'   => 'inline' !== $place && 'yes' === self::lgaep_val( $s, 'hide_start' ),
		);
		$cls   = 'lgaep-progress-tracker lgaep-progress-tracker--' . $type . ' lgaep-progress-tracker--at-' . $place . ( $data['hide'] ? ' is-waiting' : '' );
		$state = ' role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="' . esc_attr( $label ) . '"';

		echo '<div class="' . esc_attr( $cls ) . '" data-lgaep="' . esc_attr( wp_json_encode( $data ) ) . '" style="--lgaep-pt-p:0">';
		if ( 'bar' === $type ) {
			if ( 'inline' === $place && ( 'yes' === self::lgaep_val( $s, 'show_label' ) || $pct ) ) {
				echo '<div class="lgaep-progress-tracker__head">';
				if ( 'yes' === self::lgaep_val( $s, 'show_label' ) ) {
					echo '<span class="lgaep-progress-tracker__label" aria-hidden="true">' . esc_html( $label ) . '</span>';
				}
				if ( $pct ) {
					echo '<span class="lgaep-progress-tracker__pct" aria-hidden="true">0%</span>';
				}
				echo '</div>';
			}
			echo '<div class="lgaep-progress-tracker__track"' . $state . '><span class="lgaep-progress-tracker__fill"></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $state is built from escaped parts.
			if ( 'inline' !== $place && $pct ) {
				echo '<span class="lgaep-progress-tracker__pct lgaep-progress-tracker__pct--float" aria-hidden="true">0%</span>';
			}
		} else {
			echo '<div class="lgaep-progress-tracker__circle-wrap">';
			echo '<div class="lgaep-progress-tracker__circle"' . $state . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $state is built from escaped parts.
			echo '<svg viewBox="0 0 100 100" aria-hidden="true" focusable="false"><defs><linearGradient id="' . esc_attr( 'lgaep-pt-g-' . $this->get_id() ) . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" class="lgaep-progress-tracker__stop1"/><stop offset="1" class="lgaep-progress-tracker__stop2"/></linearGradient></defs>';
			echo '<circle class="lgaep-progress-tracker__ring-bg" cx="50" cy="50" r="44" />';
			echo '<circle class="lgaep-progress-tracker__ring" cx="50" cy="50" r="44" pathLength="100" stroke="url(#' . esc_attr( 'lgaep-pt-g-' . $this->get_id() ) . ')" /></svg>';
			if ( $pct ) {
				echo '<span class="lgaep-progress-tracker__pct" aria-hidden="true">0%</span>';
			} elseif ( $top ) {
				echo '<svg class="lgaep-progress-tracker__arrow" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
			}
			echo '</div>';
			if ( $top ) {
				echo '<button type="button" class="lgaep-progress-tracker__top"><span class="lgae-sr-only">' . esc_html__( 'Back to the top', 'laghavi-addons-pro-for-elementor' ) . '</span></button>';
			}
			echo '</div>';
			if ( 'inline' === $place && 'yes' === self::lgaep_val( $s, 'show_label' ) ) {
				echo '<span class="lgaep-progress-tracker__label" aria-hidden="true">' . esc_html( $label ) . '</span>';
			}
		}
		echo '</div>';
	}
}
