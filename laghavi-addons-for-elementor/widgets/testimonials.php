<?php
/**
 * Testimonials: grid or a light slider (arrows, dots, autoplay, swipe) with photo, name, job, star rating and quote icon. Optional Review schema.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Testimonials widget.
 */
class LGAE_Widget_Testimonials extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'testimonials';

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

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Testimonials', 'laghavi-addons-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Testimonial', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 5,
				'default' => __( 'Working with this team was easy from day one. Clear plans, quick replies and a result we are proud of.', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Photo', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'name',
			array(
				'label'   => __( 'Name', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Customer Name', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'job',
			array(
				'label'   => __( 'Job title or company', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Company', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'rating',
			array(
				'label'   => __( 'Rating (0–5)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 5,
				'step'    => 0.5,
				'default' => 5,
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link on the name (optional)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$sample = array(
			array( 'Amelia Hart', __( 'Founder, Bloom Studio', 'laghavi-addons-for-elementor' ), __( 'Our new site loads fast, looks great on phones and brought in twice as many enquiries in the first month.', 'laghavi-addons-for-elementor' ), 5 ),
			array( 'Daniel Osei', __( 'Marketing Lead, Northline', 'laghavi-addons-for-elementor' ), __( 'Clear plans, honest advice and quick replies. They felt like part of our own team from the first call.', 'laghavi-addons-for-elementor' ), 5 ),
			array( 'Sofia Lindqvist', __( 'Owner, Café Lumen', 'laghavi-addons-for-elementor' ), __( 'I can finally change my menu and photos myself. Simple to use and the support is friendly and patient.', 'laghavi-addons-for-elementor' ), 4.5 ),
			array( 'Ravi Menon', __( 'CTO, Fieldwork', 'laghavi-addons-for-elementor' ), __( 'Tidy code, good tests and no surprises at launch. We will work with them again on the next product.', 'laghavi-addons-for-elementor' ), 5 ),
		);
		$def    = array();
		foreach ( $sample as $n => $t ) {
			$def[] = array(
				'name'   => $t[0],
				'job'    => $t[1],
				'text'   => $t[2],
				'rating' => $t[3],
				'image'  => array( 'url' => LGAE_URL . 'assets/img/interactive-avatar-' . ( $n + 1 ) . '.svg' ),
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Testimonials', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $def,
				'title_field' => '{{{ name }}}',
			)
		);
		$this->add_control(
			'show_rating',
			array(
				'label'        => __( 'Show star rating', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_quote',
			array(
				'label'        => __( 'Show quote icon', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_photo',
			array(
				'label'        => __( 'Show photo', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'schema',
			array(
				'label'        => __( 'Add Review schema for search engines', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Only for real reviews of one product, service or business. Search engines may ignore reviews a business writes about itself.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'schema_name',
			array(
				'label'       => __( 'What is reviewed', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_bloginfo( 'name' ),
				'condition'   => array( 'schema' => 'yes' ),
			)
		);
		$this->add_control(
			'schema_type',
			array(
				'label'     => __( 'Type', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'Organization',
				'options'   => array(
					'Organization'        => __( 'Organisation', 'laghavi-addons-for-elementor' ),
					'LocalBusiness'       => __( 'Local business', 'laghavi-addons-for-elementor' ),
					'Product'             => __( 'Product', 'laghavi-addons-for-elementor' ),
					'Course'              => __( 'Course', 'laghavi-addons-for-elementor' ),
					'SoftwareApplication' => __( 'Software', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'schema' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Layout ---------- */
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'slider',
				'options' => array(
					'slider' => __( 'Slider', 'laghavi-addons-for-elementor' ),
					'grid'   => __( 'Grid', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'design',
			array(
				'label'   => __( 'Design', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'card',
				'options' => array(
					'card'   => __( 'Card', 'laghavi-addons-for-elementor' ),
					'bubble' => __( 'Speech bubble', 'laghavi-addons-for-elementor' ),
					'centre' => __( 'Centred with photo on top', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Per row / per slide', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .lgae-testimonials' => '--lgae-tm-cols: {{VALUE}};' ),
			)
		);
		$this->size_control( 'gap', __( 'Space between', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-gap', 80, 24 );
		$this->add_control(
			'arrows',
			array(
				'label'        => __( 'Arrows', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
				'condition'    => array( 'layout' => 'slider' ),
			)
		);
		$this->add_control(
			'dots',
			array(
				'label'        => __( 'Dots', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'layout' => 'slider' ),
			)
		);
		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Autoplay', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'layout' => 'slider' ),
			)
		);
		$this->add_control(
			'interval',
			array(
				'label'     => __( 'Time per slide (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1000,
				'max'       => 20000,
				'step'      => 500,
				'default'   => 5000,
				'condition' => array(
					'layout'   => 'slider',
					'autoplay' => 'yes',
				),
			)
		);
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Go back to the start at the end', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'layout' => 'slider' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: card ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgae-testimonials__item' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->color_control( 'card_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-bg', '#ffffff' );
		$this->add_responsive_control(
			'card_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-testimonials__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->size_control( 'card_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-radius', 60, 16 );
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .lgae-testimonials__card',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .lgae-testimonials__card',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text, name and stars', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'text_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials__text', 'color' );
		$this->font_control( 'text_type', __( 'Text font', 'laghavi-addons-for-elementor' ), '.lgae-testimonials__text' );
		$this->color_control( 'name_color', __( 'Name colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials__name, {{WRAPPER}} .lgae-testimonials__name a', 'color' );
		$this->font_control( 'name_type', __( 'Name font', 'laghavi-addons-for-elementor' ), '.lgae-testimonials__name' );
		$this->color_control( 'job_color', __( 'Job title colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials__job', 'color' );
		$this->font_control( 'job_type', __( 'Job title font', 'laghavi-addons-for-elementor' ), '.lgae-testimonials__job' );
		$this->size_control( 'photo_size', __( 'Photo size', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-photo', 160, 52, array( 'separator' => 'before' ) );
		$this->color_control( 'star_color', __( 'Star colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-star', '#f59e0b' );
		$this->color_control( 'star_empty', __( 'Empty star colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-star-off', '#d1d5db' );
		$this->size_control( 'star_size', __( 'Star size', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-star-size', 40, 18 );
		$this->color_control( 'quote_color', __( 'Quote icon colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-quote', '#e2156b' );
		$this->end_controls_section();

		/* ---------- Style: slider ---------- */
		$this->start_controls_section(
			'section_nav_style',
			array(
				'label'     => __( 'Arrows and dots', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => 'slider' ),
			)
		);
		$this->color_control( 'nav_color', __( 'Arrow colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-nav', '#111827' );
		$this->color_control( 'nav_bg', __( 'Arrow background', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-nav-bg', '#ffffff' );
		$this->color_control( 'dot_color', __( 'Dot colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-dot', '#d1d5db' );
		$this->color_control( 'dot_active', __( 'Active dot colour', 'laghavi-addons-for-elementor' ), '.lgae-testimonials', '--lgae-tm-dot-a', '#e2156b' );
		$this->end_controls_section();
	}

	/**
	 * Stars.
	 *
	 * @param float $rating 0–5.
	 * @return string
	 */
	private static function stars( $rating ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		/* translators: %s: rating number. */
		$label = sprintf( __( 'Rated %s out of 5', 'laghavi-addons-for-elementor' ), number_format_i18n( $rating, floor( $rating ) === $rating ? 0 : 1 ) );
		return '<div class="lgae-testimonials__stars" role="img" aria-label="' . esc_attr( $label ) . '" style="--lgae-tm-rate: ' . esc_attr( (string) ( $rating * 20 ) ) . '%;"><span aria-hidden="true">★★★★★</span><span class="lgae-testimonials__stars-on" aria-hidden="true">★★★★★</span></div>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		if ( ! $items ) {
			return;
		}
		$slider = 'slider' === $s['layout'];
		$design = in_array( $s['design'], array( 'card', 'bubble', 'centre' ), true ) ? $s['design'] : 'card';
		$opts   = array(
			'autoplay' => 'yes' === $s['autoplay'],
			'interval' => max( 1000, (int) $s['interval'] ),
			'loop'     => 'yes' === $s['loop'],
			/* translators: %d: slide number. */
			'label'    => __( 'Go to slide %d', 'laghavi-addons-for-elementor' ),
		);
		$uid    = 'lgae-tm-' . $this->get_id();

		echo '<div class="lgae-testimonials lgae-testimonials--' . ( $slider ? 'slider' : 'grid' ) . ' lgae-testimonials--' . esc_attr( $design ) . '"' . ( $slider ? ' data-lgae-slider="' . esc_attr( wp_json_encode( $opts ) ) . '"' : '' ) . '>';
		if ( $slider ) {
			echo '<div class="lgae-testimonials__viewport" id="' . esc_attr( $uid ) . '" role="region" aria-roledescription="' . esc_attr__( 'carousel', 'laghavi-addons-for-elementor' ) . '" aria-label="' . esc_attr__( 'Testimonials', 'laghavi-addons-for-elementor' ) . '" tabindex="0">';
		}
		echo '<div class="lgae-testimonials__track" role="list">';
		$reviews = array();
		foreach ( $items as $i => $t ) {
			echo '<figure class="lgae-testimonials__item elementor-repeater-item-' . esc_attr( $t['_id'] ) . '" role="listitem"' . ( $slider ? ' aria-label="' . esc_attr( sprintf( '%d / %d', $i + 1, count( $items ) ) ) . '"' : '' ) . '>';
			$photo = '';
			if ( 'yes' === $s['show_photo'] && ! empty( $t['image']['url'] ) ) {
				$photo = ! empty( $t['image']['id'] ) ? wp_get_attachment_image(
					(int) $t['image']['id'],
					'thumbnail',
					false,
					array(
						'class'   => 'lgae-testimonials__photo',
						'alt'     => '',
						'loading' => 'lazy',
					)
				) : '';
				if ( ! $photo ) {
					$photo = '<img class="lgae-testimonials__photo" src="' . esc_url( $t['image']['url'] ) . '" alt="" loading="lazy" />';
				}
			}
			if ( 'centre' === $design && $photo ) {
				echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
			}
			echo '<div class="lgae-testimonials__card">';
			if ( 'yes' === $s['show_quote'] ) {
				echo '<svg class="lgae-testimonials__quote" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="M13 6C7 8 3 12.5 3 19v7h10V16H7.5c.4-3.7 2.6-6.1 6.5-7.3Zm16 0c-6 2-10 6.5-10 13v7h10V16h-5.5c.4-3.7 2.6-6.1 6.5-7.3Z"/></svg>';
			}
			if ( 'yes' === $s['show_rating'] && '' !== (string) $t['rating'] ) {
				echo self::stars( $t['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in stars().
			}
			echo '<blockquote class="lgae-testimonials__text"><p>' . nl2br( esc_html( $t['text'] ) ) . '</p></blockquote>';
			echo '</div>';
			echo '<figcaption class="lgae-testimonials__author">';
			if ( 'centre' !== $design && $photo ) {
				echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
			}
			echo '<span class="lgae-testimonials__who"><span class="lgae-testimonials__name">';
			if ( ! empty( $t['link']['url'] ) ) {
				$k = 'link_' . $i;
				$this->add_link_attributes( $k, $t['link'] );
				echo '<a ' . $this->get_render_attribute_string( $k ) . '>' . esc_html( $t['name'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes attributes.
			} else {
				echo esc_html( $t['name'] );
			}
			echo '</span>';
			if ( '' !== (string) $t['job'] ) {
				echo '<span class="lgae-testimonials__job">' . esc_html( $t['job'] ) . '</span>';
			}
			echo '</span></figcaption></figure>';

			if ( 'yes' === $s['schema'] && '' !== trim( (string) $t['name'] ) && '' !== trim( (string) $t['text'] ) ) {
				$review = array(
					'@type'      => 'Review',
					'author'     => array(
						'@type' => 'Person',
						'name'  => $t['name'],
					),
					'reviewBody' => $t['text'],
				);
				if ( '' !== (string) $t['rating'] ) {
					$review['reviewRating'] = array(
						'@type'       => 'Rating',
						'ratingValue' => max( 0, min( 5, (float) $t['rating'] ) ),
						'bestRating'  => 5,
					);
				}
				$reviews[] = $review;
			}
		}
		echo '</div>';
		if ( $slider ) {
			echo '</div>';
			if ( 'yes' === $s['arrows'] || 'yes' === $s['dots'] ) {
				echo '<div class="lgae-testimonials__nav">';
				if ( 'yes' === $s['arrows'] ) {
					echo '<button type="button" class="lgae-testimonials__arrow lgae-testimonials__arrow--prev" aria-controls="' . esc_attr( $uid ) . '" aria-label="' . esc_attr__( 'Previous', 'laghavi-addons-for-elementor' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12Z"/></svg></button>';
				}
				if ( 'yes' === $s['dots'] ) {
					echo '<div class="lgae-testimonials__dots"></div>';
				}
				if ( 'yes' === $s['arrows'] ) {
					echo '<button type="button" class="lgae-testimonials__arrow lgae-testimonials__arrow--next" aria-controls="' . esc_attr( $uid ) . '" aria-label="' . esc_attr__( 'Next', 'laghavi-addons-for-elementor' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8.6 5.4 10 4l8 8-8 8-1.4-1.4 6.6-6.6Z"/></svg></button>';
				}
				echo '</div>';
			}
		}
		echo '</div>';

		if ( $reviews ) {
			$type = in_array( $s['schema_type'], array( 'Organization', 'LocalBusiness', 'Product', 'Course', 'SoftwareApplication' ), true ) ? $s['schema_type'] : 'Organization';
			$name = '' !== trim( (string) $s['schema_name'] ) ? $s['schema_name'] : get_bloginfo( 'name' );
			$data = array(
				'@context' => 'https://schema.org',
				'@type'    => $type,
				'name'     => wp_strip_all_tags( $name ),
				'review'   => $reviews,
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with </ escaped by JSON_HEX_TAG.
		}
	}
}
