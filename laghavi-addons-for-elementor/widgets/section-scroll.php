<?php
/**
 * Section Scroll Dots: a fixed column of dots that jump between page sections (by CSS ID), highlights the one in view, optional full-page snap.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Section scroll widget.
 */
class LGAE_Widget_Section_Scroll extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'section-scroll';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-navigation-vertical';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_dots', array( 'label' => __( 'Sections', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Give each section (container) a CSS ID under Advanced › CSS ID, then type the same ID here. Put this widget anywhere on the page – the dots stay fixed at the side of the screen.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$r = new Repeater();
		$r->add_control(
			'target',
			array(
				'label'       => __( 'Section CSS ID', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'about',
				'description' => __( 'Without the # sign.', 'laghavi-addons-for-elementor' ),
			)
		);
		$r->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Section', 'laghavi-addons-for-elementor' ),
			)
		);
		$def = array();
		foreach ( array(
			array( 'home', __( 'Home', 'laghavi-addons-for-elementor' ) ),
			array( 'about', __( 'About', 'laghavi-addons-for-elementor' ) ),
			array( 'services', __( 'Services', 'laghavi-addons-for-elementor' ) ),
			array( 'contact', __( 'Contact', 'laghavi-addons-for-elementor' ) ),
		) as $d ) {
			$def[] = array(
				'target' => $d[0],
				'label'  => $d[1],
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Sections', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $def,
				'title_field' => '{{{ label }}} (#{{{ target }}})',
			)
		);
		$this->add_control(
			'labels',
			array(
				'label'   => __( 'Labels', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover'  => __( 'Show on hover', 'laghavi-addons-for-elementor' ),
					'always' => __( 'Always show', 'laghavi-addons-for-elementor' ),
					'active' => __( 'Show for the current section', 'laghavi-addons-for-elementor' ),
					'none'   => __( 'Hide (screen readers only)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'side',
			array(
				'label'   => __( 'Side of the screen', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'right',
				'options' => array(
					'right' => __( 'Right', 'laghavi-addons-for-elementor' ),
					'left'  => __( 'Left', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'snap',
			array(
				'label'       => __( 'Snap to sections when scrolling', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'none',
				'options'     => array(
					'none'      => __( 'No', 'laghavi-addons-for-elementor' ),
					'proximity' => __( 'Gently (when close to a section)', 'laghavi-addons-for-elementor' ),
					'mandatory' => __( 'Always (full-page sections)', 'laghavi-addons-for-elementor' ),
				),
				'description' => __( '"Always" works best when every section is one screen tall. Not used in the editor.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'offset',
			array(
				'label'   => __( 'Space for a sticky header (px)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 400,
				'default' => 0,
			)
		);
		$this->add_control(
			'dots_hide_phone',
			array(
				'label'        => __( 'Hide on phones', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_dot_style',
			array(
				'label' => __( 'Dots', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->size_control( 'dot', __( 'Dot size', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll', '--lgae-ss-dot', 30, 12 );
		$this->size_control( 'dot_gap', __( 'Space between dots', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll', '--lgae-ss-gap', 40, 10 );
		$this->size_control( 'edge', __( 'Distance from the edge', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll', '--lgae-ss-edge', 120, 24 );
		$this->color_control( 'dot_color', __( 'Dot colour', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll', '--lgae-ss-color', 'rgba(17, 24, 39, 0.35)' );
		$this->color_control( 'dot_active', __( 'Current dot colour', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll', '--lgae-ss-active', '#e2156b' );
		$this->color_control( 'panel_bg', __( 'Background behind the dots', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll', '--lgae-ss-bg', 'rgba(255, 255, 255, 0.7)' );
		$this->color_control( 'label_color', __( 'Label text colour', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll', '--lgae-ss-label-c', '#ffffff', array( 'separator' => 'before' ) );
		$this->color_control( 'label_bg', __( 'Label background', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll', '--lgae-ss-label-bg', '#111827' );
		$this->font_control( 'label_type', __( 'Label font', 'laghavi-addons-for-elementor' ), '.lgae-section-scroll__label' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		$list  = array();
		foreach ( $items as $it ) {
			$id = sanitize_html_class( ltrim( trim( (string) $it['target'] ), '#' ) );
			if ( '' !== $id ) {
				$list[] = array( $id, '' !== (string) $it['label'] ? $it['label'] : $id, $it['_id'] );
			}
		}
		if ( ! $list ) {
			return;
		}
		$labels = in_array( $s['labels'], array( 'hover', 'always', 'active', 'none' ), true ) ? $s['labels'] : 'hover';
		$snap   = in_array( $s['snap'], array( 'proximity', 'mandatory' ), true ) && ! $this->is_editor() ? $s['snap'] : 'none';
		$data   = array(
			'snap'   => $snap,
			'offset' => max( 0, (int) $s['offset'] ),
		);
		$cls    = 'lgae-section-scroll lgae-section-scroll--' . ( 'left' === $s['side'] ? 'left' : 'right' ) . ' lgae-section-scroll--labels-' . $labels . ( 'yes' === $s['dots_hide_phone'] ? ' lgae-section-scroll--hide-mobile' : '' );

		echo '<nav class="' . esc_attr( $cls ) . '" aria-label="' . esc_attr__( 'Page sections', 'laghavi-addons-for-elementor' ) . '" data-lgae-scroll="' . esc_attr( wp_json_encode( $data ) ) . '"><ul class="lgae-section-scroll__list">';
		foreach ( $list as $l ) {
			echo '<li class="elementor-repeater-item-' . esc_attr( $l[2] ) . '"><a class="lgae-section-scroll__dot" href="#' . esc_attr( $l[0] ) . '" data-target="' . esc_attr( $l[0] ) . '"><span class="lgae-section-scroll__label">' . esc_html( $l[1] ) . '</span></a></li>';
		}
		echo '</ul></nav>';
		if ( $this->is_editor() ) {
			echo '<p class="lgae-section-scroll__note">' . esc_html__( 'Section dots: they show at the side of the screen.', 'laghavi-addons-for-elementor' ) . '</p>';
		}
	}
}
