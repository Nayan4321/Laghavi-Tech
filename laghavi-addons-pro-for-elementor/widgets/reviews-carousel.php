<?php
/**
 * Reviews Carousel: review cards with photo, name, title, star rating, text and the site the review came from.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-carousel.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Repeater;

/**
 * Reviews Carousel widget.
 */
class LGAEP_Widget_Reviews_Carousel extends LGAE_Widget {

	use LGAEP_Creative_A;
	use LGAEP_Carousel;

	const LGAE_KEY = 'reviews-carousel';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-review';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_reviews', array( 'label' => __( 'Reviews', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'design',
			__( 'Design', 'laghavi-addons-pro-for-elementor' ),
			array(
				'card'   => __( 'Card with the person at the top', 'laghavi-addons-pro-for-elementor' ),
				'bubble' => __( 'Speech bubble, person below', 'laghavi-addons-pro-for-elementor' ),
				'quote'  => __( 'Large quote, no box', 'laghavi-addons-pro-for-elementor' ),
			),
			'card'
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
				'label'       => __( 'Title or handle', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'rating',
			array(
				'label'   => __( 'Rating (0 to 5)', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 5,
				'step'    => 0.5,
				'default' => 5,
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Review', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 5,
				'default' => __( 'Write what the customer said here.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'platform',
			array(
				'label'   => __( 'Posted on', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'google',
				'options' => self::lgaep_platforms(),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link to the review', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$samples = array(
			array( 'Amara Okafor', __( 'Shop owner', 'laghavi-addons-pro-for-elementor' ), 5, __( 'Our new site went live in a week. Pages load fast and customers keep telling us how easy it is to book.', 'laghavi-addons-pro-for-elementor' ), 'google', 1 ),
			array( 'Tom Lindqvist', '@tomlind', 5, __( 'Clean design, friendly support and not a single plugin conflict. Exactly what we needed.', 'laghavi-addons-pro-for-elementor' ), 'x', 2 ),
			array( 'Priya Raman', __( 'Marketing lead', 'laghavi-addons-pro-for-elementor' ), 4.5, __( 'The carousels feel smooth on phones and the editor controls are simple. Our bounce rate dropped.', 'laghavi-addons-pro-for-elementor' ), 'facebook', 3 ),
			array( 'Diego Alvarez', __( 'Café owner', 'laghavi-addons-pro-for-elementor' ), 5, __( 'Set up our menu and reviews in an afternoon. Looks great and is easy to keep up to date.', 'laghavi-addons-pro-for-elementor' ), 'star', 4 ),
		);
		$default = array();
		foreach ( $samples as $x ) {
			$default[] = array(
				'name'     => $x[0],
				'title'    => $x[1],
				'rating'   => $x[2],
				'text'     => $x[3],
				'platform' => $x[4],
				'image'    => array(
					'url' => self::lgaep_sample( 'person-' . $x[5] ),
					'id'  => '',
				),
			);
		}
		$this->add_control(
			'reviews',
			array(
				'label'       => __( 'Reviews', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $default,
				'title_field' => '{{{ name }}}',
			)
		);
		$this->lgaep_switch( 'show_image', __( 'Show photos', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->lgaep_switch( 'show_rating', __( 'Show stars', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_switch( 'show_platform', __( 'Show where it was posted', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_switch( 'brand_colours', __( 'Icons in their own colours', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'condition' => array( 'show_platform' => 'yes' ) ) );
		$this->lgaep_select( 'name_tag', __( 'Name HTML tag', 'laghavi-addons-pro-for-elementor' ), self::lgaep_tags(), 'div' );
		$this->end_controls_section();

		$this->lgaep_car_controls( array( 'arrow_pos' => 'outside' ) );

		/* ---------- Style: card ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-reviews';
		$this->lgaep_colour( 'card_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-rv-bg: {{VALUE}};' ) );
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .lgaep-reviews__card',
			)
		);
		$this->lgaep_slider( 'card_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-rv-r: {{SIZE}}{{UNIT}};' ), 60 );
		$this->lgaep_slider( 'card_pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-rv-pad: {{SIZE}}{{UNIT}};' ), 80 );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .lgaep-reviews__card',
			)
		);
		$this->lgaep_slider( 'photo_size', __( 'Photo size', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-rv-photo: {{SIZE}}{{UNIT}};' ), 160, null, array( 'px' ), array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'star_color', __( 'Star colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-stars' => '--lgaep-star: {{VALUE}};' ) );
		$this->lgaep_colour( 'star_off', __( 'Empty star colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-stars' => '--lgaep-star-off: {{VALUE}};' ) );
		$this->lgaep_slider( 'star_size', __( 'Star size', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-stars' => 'font-size: {{SIZE}}{{UNIT}};' ), 40 );
		$this->lgaep_slider( 'icon_size', __( 'Site icon size', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-rv-icon: {{SIZE}}{{UNIT}};' ), 48 );
		$this->lgaep_colour( 'icon_color', __( 'Site icon colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-reviews__platform' => 'color: {{VALUE}};' ), array( 'condition' => array( 'brand_colours!' => 'yes' ) ) );
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->lgaep_colour( 'name_color', __( 'Name colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-reviews__name, {{WRAPPER}} .lgaep-reviews__name a' => 'color: {{VALUE}};' ) );
		$this->lgaep_type( 'name_type', __( 'Name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-reviews__name' );
		$this->lgaep_colour( 'title_color', __( 'Title colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-reviews__title' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-reviews__title' );
		$this->lgaep_colour( 'text_color', __( 'Review colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-reviews__text' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'text_type', __( 'Review font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-reviews__text' );
		$this->end_controls_section();

		$this->lgaep_car_style_controls();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$reviews = isset( $s['reviews'] ) && is_array( $s['reviews'] ) ? $s['reviews'] : array();
		if ( ! $reviews ) {
			return;
		}
		$design = $this->lgaep_pick( $s, 'design', array( 'card', 'bubble', 'quote' ) );
		$tag    = $this->lgaep_pick( $s, 'name_tag', array( 'div', 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ) );
		$cls    = 'lgaep-reviews lgaep-reviews--' . $design . ( 'yes' === $s['brand_colours'] ? '' : ' lgaep-reviews--mono' );
		$plats  = self::lgaep_platforms();

		echo '<div class="' . esc_attr( $cls ) . '">';
		echo $this->lgaep_car_open( $s, array( 'label' => __( 'Reviews', 'laghavi-addons-pro-for-elementor' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_open().
		foreach ( $reviews as $i => $rv ) {
			$name     = (string) $rv['name'];
			$has_link = ! empty( $rv['link']['url'] );
			$key      = 'link_' . $i;
			if ( $has_link ) {
				$this->add_link_attributes( $key, $rv['link'] );
			}
			$person = '<div class="lgaep-reviews__person">';
			if ( 'yes' === $s['show_image'] && ( ! empty( $rv['image']['url'] ) || ! empty( $rv['image']['id'] ) ) ) {
				$person .= '<span class="lgaep-reviews__photo">' . $this->lgaep_img( $rv['image'], 'thumbnail', 'lgaep-reviews__img', '' ) . '</span>';
			}
			$person .= '<div class="lgaep-reviews__who">';
			if ( '' !== $name ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				$person .= '<' . $tag . ' class="lgaep-reviews__name">' . ( $has_link ? '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $name ) . '</a>' : esc_html( $name ) ) . '</' . $tag . '>';
			}
			if ( '' !== (string) $rv['title'] ) {
				$person .= '<div class="lgaep-reviews__title">' . esc_html( $rv['title'] ) . '</div>';
			}
			$person .= '</div>';
			$plat    = isset( $rv['platform'] ) && isset( $plats[ $rv['platform'] ] ) ? $rv['platform'] : '';
			if ( 'yes' === $s['show_platform'] && '' !== $plat ) {
				/* translators: %s: site name such as Google. */
				$label   = 'quote' === $plat ? '' : sprintf( __( 'Posted on %s', 'laghavi-addons-pro-for-elementor' ), $plats[ $plat ] );
				$person .= '<span class="lgaep-reviews__platform lgaep-reviews__platform--' . esc_attr( $plat ) . '"' . ( $label ? ' role="img" aria-label="' . esc_attr( $label ) . '"' : ' aria-hidden="true"' ) . '>' . self::lgaep_platform_svg( $plat ) . '</span>';
			}
			$person .= '</div>';

			$body = '';
			if ( 'yes' === $s['show_rating'] && '' !== (string) $rv['rating'] ) {
				$body .= $this->lgaep_stars( $rv['rating'], 'lgaep-stars lgaep-reviews__stars' );
			}
			if ( '' !== (string) $rv['text'] ) {
				$body .= '<div class="lgaep-reviews__text">' . wp_kses_post( wpautop( $rv['text'] ) ) . '</div>';
			}

			echo '<div class="lgaep-car__slide elementor-repeater-item-' . esc_attr( $rv['_id'] ) . '">';
			echo '<figure class="lgaep-reviews__card">';
			if ( 'card' === $design ) {
				echo $person . '<div class="lgaep-reviews__body">' . $body . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
			} else {
				echo '<div class="lgaep-reviews__body">' . $body . '</div><figcaption class="lgaep-reviews__caption">' . $person . '</figcaption>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
			}
			echo '</figure></div>';
		}
		echo $this->lgaep_car_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_close().
		echo '</div>';
	}
}
