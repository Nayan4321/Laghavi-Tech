<?php
/**
 * Logo Carousel: client or partner logos as a carousel or a steady ticker, grey until hovered.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-carousel.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Repeater;

/**
 * Logo Carousel widget.
 */
class LGAEP_Widget_Logo_Carousel extends LGAE_Widget {

	use LGAEP_Creative_A;
	use LGAEP_Carousel;

	const LGAE_KEY = 'logo-carousel';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-logo';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_logos', array( 'label' => __( 'Logos', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Logo', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Company', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Used as the image description for screen readers, and shown when captions are on.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$names   = array( 'Lumora', 'Orbitra', 'Kestrell', 'Fernvale', 'Quantix', 'Halloak', 'Brightlyn', 'Novaro' );
		$default = array();
		foreach ( $names as $n => $name ) {
			$default[] = array(
				'name'  => $name,
				'image' => array(
					'url' => self::lgaep_sample( 'logo-' . ( $n + 1 ) ),
					'id'  => '',
				),
			);
		}
		$this->add_control(
			'logos',
			array(
				'label'       => __( 'Logos', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $default,
				'title_field' => '{{{ name }}}',
			)
		);
		$this->lgaep_switch( 'captions', __( 'Show names below the logos', 'laghavi-addons-pro-for-elementor' ), '', array( 'separator' => 'before' ) );
		$this->lgaep_select(
			'image_size',
			__( 'Logo file size', 'laghavi-addons-pro-for-elementor' ),
			array(
				'medium'       => __( 'Medium', 'laghavi-addons-pro-for-elementor' ),
				'thumbnail'    => __( 'Thumbnail', 'laghavi-addons-pro-for-elementor' ),
				'medium_large' => __( 'Medium large', 'laghavi-addons-pro-for-elementor' ),
				'full'         => __( 'Full', 'laghavi-addons-pro-for-elementor' ),
			),
			'medium'
		);
		$this->end_controls_section();

		$this->lgaep_car_controls(
			array(
				'per_view'        => 5,
				'per_view_tablet' => 4,
				'per_view_mobile' => 2,
				'gap'             => 32,
				'autoplay'        => 'yes',
				'delay'           => 3,
				'arrows'          => '',
				'dots'            => '',
				'ticker'          => true,
			)
		);

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_logo_style',
			array(
				'label' => __( 'Logos', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-logos';
		$this->lgaep_slider( 'logo_h', __( 'Logo height', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-logo-h: {{SIZE}}{{UNIT}};' ), 200, 56 );
		$this->lgaep_slider( 'logo_w', __( 'Width of each logo in ticker mode', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-logo-w: {{SIZE}}{{UNIT}};' ), 500, 190, array( 'px' ), array( 'condition' => array( 'car_mode' => 'ticker' ) ) );
		$this->lgaep_switch( 'grey', __( 'Grey until hovered', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->lgaep_slider( 'opacity', __( 'Opacity', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-logo-o: calc({{SIZE}} / 100);' ), 100, 70, array( '%' ) );
		$this->lgaep_slider( 'opacity_hover', __( 'Opacity on hover', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-logo-ho: calc({{SIZE}} / 100);' ), 100, 100, array( '%' ) );
		$this->lgaep_switch( 'boxed', __( 'Logos in boxes', 'laghavi-addons-pro-for-elementor' ), '', array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'box_bg', __( 'Box background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-logo-bg: {{VALUE}};' ), array( 'condition' => array( 'boxed' => 'yes' ) ) );
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'box_border',
				'selector'  => '{{WRAPPER}} .lgaep-logos--boxed .lgaep-logos__item',
				'condition' => array( 'boxed' => 'yes' ),
			)
		);
		$this->lgaep_slider( 'box_radius', __( 'Box corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-logo-r: {{SIZE}}{{UNIT}};' ), 60, null, array( 'px' ), array( 'condition' => array( 'boxed' => 'yes' ) ) );
		$this->lgaep_slider( 'box_pad', __( 'Box padding', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-logo-pad: {{SIZE}}{{UNIT}};' ), 80, null, array( 'px' ), array( 'condition' => array( 'boxed' => 'yes' ) ) );
		$this->lgaep_colour( 'caption_color', __( 'Name colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-logos__name' => 'color: {{VALUE}};' ), array( 'condition' => array( 'captions' => 'yes' ), 'separator' => 'before' ) );
		$this->lgaep_type( 'caption_type', __( 'Name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-logos__name', array( 'condition' => array( 'captions' => 'yes' ) ) );
		$this->lgaep_switch( 'edge_fade', __( 'Fade the left and right edges', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->end_controls_section();

		$this->lgaep_car_style_controls();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$logos = isset( $s['logos'] ) && is_array( $s['logos'] ) ? $s['logos'] : array();
		if ( ! $logos ) {
			return;
		}
		$size = $this->lgaep_pick( $s, 'image_size', array( 'medium', 'thumbnail', 'medium_large', 'full' ) );
		$cls  = 'lgaep-logos';
		foreach ( array(
			'grey'      => 'grey',
			'boxed'     => 'boxed',
			'edge_fade' => 'fade',
		) as $k => $c ) {
			if ( isset( $s[ $k ] ) && 'yes' === $s[ $k ] ) {
				$cls .= ' lgaep-logos--' . $c;
			}
		}
		echo '<div class="' . esc_attr( $cls ) . '">';
		echo $this->lgaep_car_open( $s, array( 'label' => __( 'Logos', 'laghavi-addons-pro-for-elementor' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_open().
		foreach ( $logos as $i => $l ) {
			$name = (string) $l['name'];
			$img  = $this->lgaep_img( $l['image'], $size, 'lgaep-logos__img', $name, self::lgaep_sample( 'logo-1' ) );
			$cap  = 'yes' === $s['captions'] && '' !== $name ? '<span class="lgaep-logos__name">' . esc_html( $name ) . '</span>' : '';
			echo '<div class="lgaep-car__slide elementor-repeater-item-' . esc_attr( $l['_id'] ) . '">';
			if ( ! empty( $l['link']['url'] ) ) {
				$key = 'link_' . $i;
				$this->add_link_attributes( $key, $l['link'] );
				$this->add_render_attribute( $key, 'class', 'lgaep-logos__item' );
				echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . $img . $cap . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts.
			} else {
				echo '<div class="lgaep-logos__item">' . $img . $cap . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts.
			}
			echo '</div>';
		}
		echo $this->lgaep_car_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_close().
		echo '</div>';
	}
}
