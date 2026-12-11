<?php
/**
 * Coverflow Carousel: images in a 3D coverflow, flat or wheel carousel, with a caption under the one in the middle.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-carousel.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Coverflow Carousel widget.
 */
class LGAEP_Widget_Flip_Carousel extends LGAE_Widget {

	use LGAEP_Creative_A;
	use LGAEP_Carousel;

	const LGAE_KEY = 'flip-carousel';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-media-carousel';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_images', array( 'label' => __( 'Images', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'effect',
			__( 'Effect', 'laghavi-addons-pro-for-elementor' ),
			array(
				'coverflow' => __( 'Coverflow (turned in 3D)', 'laghavi-addons-pro-for-elementor' ),
				'flat'      => __( 'Flat (smaller at the sides)', 'laghavi-addons-pro-for-elementor' ),
				'wheel'     => __( 'Wheel (on a curve)', 'laghavi-addons-pro-for-elementor' ),
			),
			'coverflow'
		);
		$r = new Repeater();
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Caption title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Caption text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'alt',
			array(
				'label'       => __( 'Image description (alt text)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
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
		$samples = array(
			array( __( 'Golden hills', 'laghavi-addons-pro-for-elementor' ), __( 'Warm evening light over the valley.', 'laghavi-addons-pro-for-elementor' ) ),
			array( __( 'City morning', 'laghavi-addons-pro-for-elementor' ), __( 'Quiet streets before the rush.', 'laghavi-addons-pro-for-elementor' ) ),
			array( __( 'Pine forest', 'laghavi-addons-pro-for-elementor' ), __( 'A walk among tall green trees.', 'laghavi-addons-pro-for-elementor' ) ),
			array( __( 'Sea breeze', 'laghavi-addons-pro-for-elementor' ), __( 'Soft waves under a pastel sky.', 'laghavi-addons-pro-for-elementor' ) ),
			array( __( 'Desert dunes', 'laghavi-addons-pro-for-elementor' ), __( 'Sand shaped by the wind.', 'laghavi-addons-pro-for-elementor' ) ),
			array( __( 'Snow peaks', 'laghavi-addons-pro-for-elementor' ), __( 'Cold air and clear views.', 'laghavi-addons-pro-for-elementor' ) ),
		);
		$default = array();
		foreach ( $samples as $n => $x ) {
			$default[] = array(
				'title' => $x[0],
				'text'  => $x[1],
				'image' => array(
					'url' => self::lgaep_sample( 'photo-' . ( $n + 1 ) ),
					'id'  => '',
				),
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Images', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $default,
				'title_field' => '{{{ title }}}',
			)
		);
		$this->add_responsive_control(
			'slide_w',
			array(
				'label'          => __( 'Width of each image', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( '%', 'px' ),
				'range'          => array(
					'%'  => array(
						'min' => 20,
						'max' => 100,
					),
					'px' => array(
						'min' => 120,
						'max' => 1000,
					),
				),
				'default'        => array(
					'size' => 42,
					'unit' => '%',
				),
				'tablet_default' => array(
					'size' => 56,
					'unit' => '%',
				),
				'mobile_default' => array(
					'size' => 74,
					'unit' => '%',
				),
				'selectors'      => array( '{{WRAPPER}} .lgaep-fc' => '--lgaep-fc-w: {{SIZE}}{{UNIT}};' ),
				'separator'      => 'before',
			)
		);
		$this->lgaep_select(
			'ratio',
			__( 'Image shape', 'laghavi-addons-pro-for-elementor' ),
			array(
				'4 / 3'  => __( 'Landscape 4:3', 'laghavi-addons-pro-for-elementor' ),
				'16 / 9' => __( 'Wide 16:9', 'laghavi-addons-pro-for-elementor' ),
				'1 / 1'  => __( 'Square', 'laghavi-addons-pro-for-elementor' ),
				'3 / 4'  => __( 'Portrait 3:4', 'laghavi-addons-pro-for-elementor' ),
			),
			'4 / 3',
			array( 'selectors' => array( '{{WRAPPER}} .lgaep-fc' => '--lgaep-fc-ratio: {{VALUE}};' ) )
		);
		$this->lgaep_select(
			'image_size',
			__( 'Image file size', 'laghavi-addons-pro-for-elementor' ),
			array(
				'large'        => __( 'Large', 'laghavi-addons-pro-for-elementor' ),
				'medium_large' => __( 'Medium large', 'laghavi-addons-pro-for-elementor' ),
				'full'         => __( 'Full', 'laghavi-addons-pro-for-elementor' ),
			),
			'large'
		);
		$this->lgaep_select(
			'caption',
			__( 'Caption', 'laghavi-addons-pro-for-elementor' ),
			array(
				'below'   => __( 'Below the middle image', 'laghavi-addons-pro-for-elementor' ),
				'overlay' => __( 'On the middle image', 'laghavi-addons-pro-for-elementor' ),
				'none'    => __( 'None', 'laghavi-addons-pro-for-elementor' ),
			),
			'below'
		);
		$this->end_controls_section();

		$this->lgaep_car_controls(
			array(
				'per_view' => false,
				'gap'      => 0,
				'dots'     => 'yes',
			)
		);

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_image_style',
			array(
				'label' => __( 'Images', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-fc';
		$this->lgaep_slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-fc-r: {{SIZE}}{{UNIT}};' ), 60, 14 );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'image_shadow',
				'selector' => '{{WRAPPER}} .lgaep-fc__frame',
			)
		);
		$this->lgaep_slider( 'side_opacity', __( 'Opacity of the side images', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-fc-dim: calc({{SIZE}} / 100);' ), 100, 70, array( '%' ) );
		$this->lgaep_colour( 'title_color', __( 'Caption title colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-fc__title' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'title_type', __( 'Caption title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-fc__title' );
		$this->lgaep_colour( 'text_color', __( 'Caption text colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-fc__text' => 'color: {{VALUE}};' ) );
		$this->lgaep_type( 'text_type', __( 'Caption text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-fc__text' );
		$this->end_controls_section();

		$this->lgaep_car_style_controls();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return;
		}
		$effect  = $this->lgaep_pick( $s, 'effect', array( 'coverflow', 'flat', 'wheel' ) );
		$caption = $this->lgaep_pick( $s, 'caption', array( 'below', 'overlay', 'none' ) );
		$size    = $this->lgaep_pick( $s, 'image_size', array( 'large', 'medium_large', 'full' ) );
		$start   = (int) floor( ( count( $items ) - 1 ) / 2 );
		echo '<div class="lgaep-fc lgaep-fc--' . esc_attr( $effect ) . ' lgaep-fc--cap-' . esc_attr( $caption ) . '" data-effect="' . esc_attr( $effect ) . '">';
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper / clean SVG.
		echo $this->lgaep_car_open( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_open().
			$s,
			array(
				'label' => __( 'Image carousel', 'laghavi-addons-pro-for-elementor' ),
				'align' => 'center',
				'data'  => array( 'start' => $start ),
			)
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( $items as $i => $it ) {
			$alt = '' !== (string) $it['alt'] ? $it['alt'] : (string) $it['title'];
			$img = $this->lgaep_img( $it['image'], $size, 'lgaep-fc__img', $alt, self::lgaep_sample( 'photo-1' ), abs( $i - $start ) > 1 );
			echo '<div class="lgaep-car__slide elementor-repeater-item-' . esc_attr( $it['_id'] ) . '"><figure class="lgaep-fc__item">';
			if ( ! empty( $it['link']['url'] ) ) {
				$key = 'link_' . $i;
				$this->add_link_attributes( $key, $it['link'] );
				$this->add_render_attribute( $key, 'class', 'lgaep-fc__frame' );
				echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts.
			} else {
				echo '<div class="lgaep-fc__frame">' . $img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
			}
			if ( 'none' !== $caption && ( '' !== (string) $it['title'] || '' !== (string) $it['text'] ) ) {
				echo '<figcaption class="lgaep-fc__caption">';
				if ( '' !== (string) $it['title'] ) {
					echo '<span class="lgaep-fc__title">' . esc_html( $it['title'] ) . '</span>';
				}
				if ( '' !== (string) $it['text'] ) {
					echo '<span class="lgaep-fc__text">' . esc_html( $it['text'] ) . '</span>';
				}
				echo '</figcaption>';
			}
			echo '</figure></div>';
		}
		echo $this->lgaep_car_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_close().
		echo '</div>';
	}
}
