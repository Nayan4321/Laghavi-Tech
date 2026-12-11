<?php
/**
 * Loop Carousel: the Loop Grid's query and loop items in a swipeable carousel with arrows, dots and autoplay.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/loop-builder/class-lgaep-loop-widget.php';

use Elementor\Controls_Manager;

/**
 * Loop Carousel widget.
 */
class LGAEP_Widget_Loop_Carousel extends LGAEP_Loop_Widget {

	const LGAE_KEY = 'loop-carousel';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-loop-builder';
	}

	/**
	 * Styles: own file plus the built-in card from the Loop Grid.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		$out = parent::get_style_depends();
		if ( wp_style_is( 'lgae-loop-grid', 'registered' ) ) {
			$out[] = 'lgae-loop-grid';
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->template_controls();
		$this->loop_query_controls( 8 );

		$this->start_controls_section( 'section_carousel', array( 'label' => __( 'Carousel', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_responsive_control(
			'per_view',
			array(
				'label'          => __( 'Items in view', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'step'           => 0.1,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1.15,
				'selectors'      => array( '{{WRAPPER}}' => '--lgaep-lc-view: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between items', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 24,
				),
				'selectors'  => array( '{{WRAPPER}}' => '--lgaep-lc-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'arrows',
			array(
				'label'        => __( 'Arrows', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'dots',
			array(
				'label'        => __( 'Dots', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'Stops while the mouse or keyboard focus is on the carousel, and for visitors who prefer less motion.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'delay',
			array(
				'label'     => __( 'Seconds per slide', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 20,
				'default'   => 5,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);
		$this->add_control(
			'rewind',
			array(
				'label'        => __( 'Go back to the start at the end', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'label',
			array(
				'label'   => __( 'Label for screen readers', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Latest posts', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'   => __( 'Text when nothing is found', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Nothing found.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->card_style_controls();

		$this->start_controls_section(
			'section_nav_style',
			array(
				'label' => __( 'Arrows and dots', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour_var( 'arrow_bg', __( 'Arrow background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-lc-arrow-bg' );
		$this->colour_var( 'arrow_color', __( 'Arrow colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-lc-arrow' );
		$this->colour_var( 'dot_color', __( 'Dot colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-lc-dot' );
		$this->colour_var( 'dot_active', __( 'Current dot colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-lc-dot-active' );
		$this->end_controls_section();
	}

	/**
	 * Arrow icon.
	 *
	 * @param string $dir prev|next.
	 * @return string
	 */
	private static function arrow( $dir ) {
		$d = 'prev' === $dir ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7';
		return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . esc_attr( $d ) . '" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$cur     = LGAE_Posts_Requests::current_post_id();
		$s       = $this->query_settings( $cur );
		$current = isset( $s['q_source'] ) && 'current' === $s['q_source'];
		$q       = new WP_Query( LGAEP_Loop_Builder::query_args( $s, 1, array(), $current ? LGAEP_Loop_Builder::current_context() : array() ) );
		if ( ! $q->have_posts() ) {
			echo '<p class="lgaep-loop-carousel__empty">' . esc_html( (string) $s['empty_text'] ) . '</p>';
			return;
		}
		$tpl   = LGAEP_Loop_Builder::resolve_template( $s['template'] );
		$uid   = 'lgaep-lc-' . $this->get_id();
		$label = '' !== (string) $s['label'] ? $s['label'] : __( 'Carousel', 'laghavi-addons-pro-for-elementor' );
		$opts  = array(
			'autoplay' => 'yes' === $s['autoplay'],
			'delay'    => max( 2, min( 20, absint( $s['delay'] ) ) ) * 1000,
			'rewind'   => 'yes' === $s['rewind'],
			/* translators: 1: slide group number, 2: number of groups. */
			'dot'      => __( 'Go to group %1$d of %2$d', 'laghavi-addons-pro-for-elementor' ),
		);
		echo '<div class="lgaep-loop-carousel" data-lgaep="' . esc_attr( (string) wp_json_encode( $opts ) ) . '" role="region" aria-roledescription="' . esc_attr__( 'carousel', 'laghavi-addons-pro-for-elementor' ) . '" aria-label="' . esc_attr( $label ) . '">';
		echo '<div class="lgaep-loop-carousel__track" id="' . esc_attr( $uid ) . '" tabindex="0">';
		echo LGAEP_Loop_Builder::render_items( $q, $tpl, $s, 'div', 'lgaep-loop-carousel__slide' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output and escaped card markup.
		echo '</div>';
		if ( 'yes' === $s['arrows'] ) {
			echo '<button type="button" class="lgaep-loop-carousel__arrow lgaep-loop-carousel__arrow--prev" aria-controls="' . esc_attr( $uid ) . '" aria-label="' . esc_attr__( 'Previous', 'laghavi-addons-pro-for-elementor' ) . '">' . self::arrow( 'prev' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			echo '<button type="button" class="lgaep-loop-carousel__arrow lgaep-loop-carousel__arrow--next" aria-controls="' . esc_attr( $uid ) . '" aria-label="' . esc_attr__( 'Next', 'laghavi-addons-pro-for-elementor' ) . '">' . self::arrow( 'next' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		}
		if ( 'yes' === $s['dots'] ) {
			echo '<div class="lgaep-loop-carousel__dots" role="group" aria-label="' . esc_attr__( 'Choose slides', 'laghavi-addons-pro-for-elementor' ) . '"></div>';
		}
		if ( 'yes' === $s['autoplay'] ) {
			echo '<button type="button" class="lgaep-loop-carousel__pause" data-play="' . esc_attr__( 'Play', 'laghavi-addons-pro-for-elementor' ) . '" data-pause="' . esc_attr__( 'Pause', 'laghavi-addons-pro-for-elementor' ) . '">' . esc_html__( 'Pause', 'laghavi-addons-pro-for-elementor' ) . '</button>';
		}
		echo '</div>';
	}
}
