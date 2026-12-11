<?php
/**
 * Testimonial Slider: one large quote at a time with photo, name and rating, and photo thumbnails to move between them.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-carousel.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Testimonial Slider widget.
 */
class LGAEP_Widget_Testimonial_Slider extends LGAE_Widget {

	use LGAEP_Creative_A;
	use LGAEP_Carousel;

	const LGAE_KEY = 'testimonial-slider';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-testimonial-carousel';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_quotes', array( 'label' => __( 'Testimonials', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'layout',
			__( 'Layout', 'laghavi-addons-pro-for-elementor' ),
			array(
				'centre' => __( 'Centred quote, person below', 'laghavi-addons-pro-for-elementor' ),
				'side'   => __( 'Large photo beside the quote', 'laghavi-addons-pro-for-elementor' ),
			),
			'centre'
		);
		$r = new Repeater();
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Photo', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Quote', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 5,
				'default' => __( 'Write what the customer said here.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Full Name', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Job title and company', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'rating',
			array(
				'label'   => __( 'Rating (0 to 5, empty for none)', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 5,
				'step'    => 0.5,
				'default' => 5,
			)
		);
		$samples = array(
			array( __( 'We tried three page builders before this. Now our landing pages are ready in hours, not weeks, and they look better than ever.', 'laghavi-addons-pro-for-elementor' ), 'Hannah Clarke', __( 'Founder, Northbeam Studio', 'laghavi-addons-pro-for-elementor' ), 3 ),
			array( __( 'Our customers notice the difference. Everything is quick on mobile, and the team can change content without calling a developer.', 'laghavi-addons-pro-for-elementor' ), 'Marcus Webb', __( 'Head of Digital, Fieldstone', 'laghavi-addons-pro-for-elementor' ), 2 ),
			array( __( 'Beautiful designs out of the box and support that actually answers. It has become the base of every site we build.', 'laghavi-addons-pro-for-elementor' ), 'Aisha Bello', __( 'Agency Owner', 'laghavi-addons-pro-for-elementor' ), 5 ),
		);
		$default = array();
		foreach ( $samples as $x ) {
			$default[] = array(
				'text'  => $x[0],
				'name'  => $x[1],
				'title' => $x[2],
				'image' => array(
					'url' => self::lgaep_sample( 'person-' . $x[3] ),
					'id'  => '',
				),
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Testimonials', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $default,
				'title_field' => '{{{ name }}}',
			)
		);
		$this->lgaep_switch( 'show_quote', __( 'Show quote mark', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->lgaep_switch( 'show_rating', __( 'Show stars', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_switch( 'thumbs', __( 'Photo thumbnails to move between quotes', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_select( 'name_tag', __( 'Name HTML tag', 'laghavi-addons-pro-for-elementor' ), self::lgaep_tags(), 'div' );
		$this->end_controls_section();

		$this->lgaep_car_controls(
			array(
				'per_view'  => false,
				'gap'       => 24,
				'autoplay'  => 'yes',
				'delay'     => 7,
				'dots'      => '',
				'arrow_pos' => 'outside',
				'fade'      => true,
				'effect'    => 'fade',
			)
		);

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-ts';
		$this->lgaep_colour( 'box_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-bg: {{VALUE}};' ) );
		$this->lgaep_slider( 'box_pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-pad: {{SIZE}}{{UNIT}};' ), 120 );
		$this->lgaep_slider( 'box_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-r: {{SIZE}}{{UNIT}};' ), 60 );
		$this->lgaep_slider( 'max_w', __( 'Quote width', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-w: {{SIZE}}{{UNIT}};' ), 1400, null, array( 'px', '%' ) );
		$this->lgaep_colour( 'quote_mark', __( 'Quote mark colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-mark: {{VALUE}};' ), array( 'condition' => array( 'show_quote' => 'yes' ) ) );
		$this->lgaep_slider( 'photo_size', __( 'Photo size', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-photo: {{SIZE}}{{UNIT}};' ), 200, null, array( 'px' ), array( 'condition' => array( 'layout' => 'centre' ) ) );
		$this->lgaep_colour( 'star_color', __( 'Star colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-stars' => '--lgaep-star: {{VALUE}};' ), array( 'condition' => array( 'show_rating' => 'yes' ) ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->lgaep_colour( 'text_color', __( 'Quote colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-ts__text' => 'color: {{VALUE}};' ) );
		$this->lgaep_type( 'text_type', __( 'Quote font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ts__text' );
		$this->lgaep_colour( 'name_color', __( 'Name colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-ts__name' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'name_type', __( 'Name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ts__name' );
		$this->lgaep_colour( 'title_color', __( 'Job title colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-ts__title' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'title_type', __( 'Job title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ts__title' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_thumbs_style',
			array(
				'label'     => __( 'Thumbnails', 'laghavi-addons-pro-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'thumbs' => 'yes' ),
			)
		);
		$this->lgaep_slider( 'thumb_size', __( 'Size', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-thumb: {{SIZE}}{{UNIT}};' ), 140 );
		$this->lgaep_colour( 'thumb_ring', __( 'Ring around the current one', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-ring: {{VALUE}};' ) );
		$this->lgaep_slider( 'thumb_gap', __( 'Space above the thumbnails', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ts-tgap: {{SIZE}}{{UNIT}};' ), 80 );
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
		$layout = $this->lgaep_pick( $s, 'layout', array( 'centre', 'side' ) );
		$tag    = $this->lgaep_pick( $s, 'name_tag', array( 'div', 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ) );
		echo '<div class="lgaep-ts lgaep-ts--' . esc_attr( $layout ) . '">';
		echo $this->lgaep_car_open( $s, array( 'label' => __( 'Testimonials', 'laghavi-addons-pro-for-elementor' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_open().
		foreach ( $items as $it ) {
			$has_img = ! empty( $it['image']['url'] ) || ! empty( $it['image']['id'] );
			echo '<div class="lgaep-car__slide elementor-repeater-item-' . esc_attr( $it['_id'] ) . '"><figure class="lgaep-ts__item">';
			if ( 'side' === $layout && $has_img ) {
				echo '<div class="lgaep-ts__media">' . $this->lgaep_img( $it['image'], 'medium_large', 'lgaep-ts__img', '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
			}
			echo '<div class="lgaep-ts__main">';
			if ( 'yes' === $s['show_quote'] ) {
				echo '<span class="lgaep-ts__mark" aria-hidden="true">' . self::lgaep_platform_svg( 'quote' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			}
			if ( 'yes' === $s['show_rating'] && '' !== (string) $it['rating'] ) {
				echo $this->lgaep_stars( $it['rating'], 'lgaep-stars lgaep-ts__stars' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_stars().
			}
			echo '<blockquote class="lgaep-ts__text">' . wp_kses_post( wpautop( $it['text'] ) ) . '</blockquote>';
			echo '<figcaption class="lgaep-ts__person">';
			if ( 'centre' === $layout && $has_img ) {
				echo '<span class="lgaep-ts__photo">' . $this->lgaep_img( $it['image'], 'thumbnail', 'lgaep-ts__img', '' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
			}
			echo '<span class="lgaep-ts__who">';
			if ( '' !== (string) $it['name'] ) {
				echo '<' . esc_html( $tag ) . ' class="lgaep-ts__name">' . esc_html( $it['name'] ) . '</' . esc_html( $tag ) . '>';
			}
			if ( '' !== (string) $it['title'] ) {
				echo '<span class="lgaep-ts__title">' . esc_html( $it['title'] ) . '</span>';
			}
			echo '</span></figcaption></div></figure></div>';
		}
		echo $this->lgaep_car_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_close().
		if ( 'yes' === $s['thumbs'] && count( $items ) > 1 ) {
			echo '<div class="lgaep-ts__thumbs" role="group" aria-label="' . esc_attr__( 'Choose a testimonial', 'laghavi-addons-pro-for-elementor' ) . '">';
			foreach ( $items as $i => $it ) {
				/* translators: %s: person's name. */
				$label = sprintf( __( 'Show the quote from %s', 'laghavi-addons-pro-for-elementor' ), '' !== (string) $it['name'] ? $it['name'] : ( $i + 1 ) );
				echo '<button type="button" class="lgaep-ts__thumb" aria-label="' . esc_attr( $label ) . '"' . ( 0 === $i ? ' aria-current="true"' : '' ) . '>';
				echo $this->lgaep_img( $it['image'], 'thumbnail', 'lgaep-ts__thumb-img', '', self::lgaep_sample( 'person-1' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
				echo '</button>';
			}
			echo '</div>';
		}
		echo '</div>';
	}
}
