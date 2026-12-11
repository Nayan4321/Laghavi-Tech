<?php
/**
 * Team Members: a grid of people with three designs – photo card with a colour fade, round photo with an outer ring, and classic.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use Elementor\Utils;

/**
 * Team widget.
 */
class LGAE_Widget_Team extends LGAE_Widget {

	const LGAE_KEY = 'team';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-person';
	}

	/**
	 * Social networks offered for each person.
	 *
	 * @return array key => label
	 */
	private static function networks() {
		return array(
			'linkedin'  => 'LinkedIn',
			'x'         => 'X (Twitter)',
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'email'     => __( 'Email', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_team', array( 'label' => __( 'Team', 'laghavi-addons-for-elementor' ) ) );

		$this->add_control(
			'design',
			array(
				'label'   => __( 'Design', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'circle',
				'options' => array(
					'circle'  => __( 'Round photo with outer ring', 'laghavi-addons-for-elementor' ),
					'card'    => __( 'Photo card with colour fade', 'laghavi-addons-for-elementor' ),
					'classic' => __( 'Classic (photo above text)', 'laghavi-addons-for-elementor' ),
				),
			)
		);

		$r = new Repeater();
		$r->add_control(
			'image',
			array(
				'label'   => __( 'Photo', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => Utils::get_placeholder_image_src() ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'name',
			array(
				'label'       => __( 'Name', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Full Name', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'role',
			array(
				'label'       => __( 'Job title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Job Title', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'bio',
			array(
				'label'   => __( 'Short bio', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link (profile page)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		foreach ( self::networks() as $k => $label ) {
			$r->add_control(
				'social_' . $k,
				array(
					'label'       => $label,
					'type'        => Controls_Manager::TEXT,
					'placeholder' => 'email' === $k ? 'name@example.com' : 'https://',
					'label_block' => true,
				)
			);
		}

		$people = array();
		foreach ( array( array( 'Lyn Bryan', 'CEO' ), array( 'Lauren Pybus', 'Head of Growth' ), array( 'Raelene Thomas', 'Finance & Operations' ), array( 'Mitchell Fawcett', 'Strategy' ) ) as $p ) {
			$people[] = array(
				'name' => $p[0],
				'role' => $p[1],
			);
		}
		$this->add_control(
			'members',
			array(
				'label'       => __( 'People', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $people,
				'title_field' => '{{{ name }}}',
			)
		);

		$this->add_control(
			'name_tag',
			array(
				'label'   => __( 'Name HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'p'    => 'p',
				),
			)
		);
		$this->add_control(
			'show_bio',
			array(
				'label'        => __( 'Show bio', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_social',
			array(
				'label'        => __( 'Show social icons', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Photo file size', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'medium_large',
				'options' => array(
					'thumbnail'    => __( 'Thumbnail', 'laghavi-addons-for-elementor' ),
					'medium'       => __( 'Medium', 'laghavi-addons-for-elementor' ),
					'medium_large' => __( 'Medium large', 'laghavi-addons-for-elementor' ),
					'large'        => __( 'Large', 'laghavi-addons-for-elementor' ),
					'full'         => __( 'Full', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		/* ---------- Layout ---------- */
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'People per row', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 4,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}} .lgae-team' => '--lgae-cols: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap_x',
			array(
				'label'      => __( 'Space between columns', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 120 ) ),
				'default'    => array(
					'size' => 24,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team' => '--lgae-gap-x: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'gap_y',
			array(
				'label'      => __( 'Space between rows', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 160 ) ),
				'default'    => array(
					'size' => 36,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team' => '--lgae-gap-y: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'last_row',
			array(
				'label'     => __( 'Last row', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-team' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-team' => '--lgae-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: photo ---------- */
		$this->start_controls_section(
			'section_photo_style',
			array(
				'label' => __( 'Photo', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'photo_size',
			array(
				'label'      => __( 'Photo size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 40,
						'max' => 320,
					),
				),
				'default'    => array(
					'size' => 110,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team' => '--lgae-photo: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'design' => 'circle' ),
			)
		);
		$this->add_control(
			'ring_heading',
			array(
				'label'     => __( 'Outer ring', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'design' => 'circle' ),
			)
		);
		$this->add_control(
			'ring_width',
			array(
				'label'      => __( 'Ring thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 12 ) ),
				'default'    => array(
					'size' => 2,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team' => '--lgae-ring-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'design' => 'circle' ),
			)
		);
		$this->add_control(
			'ring_gap',
			array(
				'label'      => __( 'Space between photo and ring', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 24 ) ),
				'default'    => array(
					'size' => 6,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team' => '--lgae-ring-gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'design' => 'circle' ),
			)
		);
		$this->add_control(
			'ring_color',
			array(
				'label'     => __( 'Ring colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#d1d5db',
				'selectors' => array( '{{WRAPPER}} .lgae-team' => '--lgae-ring: {{VALUE}};' ),
				'condition' => array( 'design' => 'circle' ),
			)
		);
		$this->add_control(
			'ring_hover',
			array(
				'label'     => __( 'Ring colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-team' => '--lgae-ring-hover: {{VALUE}};' ),
				'condition' => array( 'design' => 'circle' ),
			)
		);
		$this->add_control(
			'photo_bg',
			array(
				'label'     => __( 'Behind the photo', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array( '{{WRAPPER}} .lgae-team' => '--lgae-photo-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Photo shape', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '4 / 5',
				'options'   => array(
					'1 / 1'  => __( 'Square', 'laghavi-addons-for-elementor' ),
					'4 / 5'  => __( 'Portrait 4:5', 'laghavi-addons-for-elementor' ),
					'3 / 4'  => __( 'Portrait 3:4', 'laghavi-addons-for-elementor' ),
					'2 / 3'  => __( 'Tall 2:3', 'laghavi-addons-for-elementor' ),
					'16 / 9' => __( 'Wide 16:9', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-team' => '--lgae-ratio: {{VALUE}};' ),
				'condition' => array( 'design!' => 'circle' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'design!' => 'circle' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'card_shadow',
				'selector'  => '{{WRAPPER}} .lgae-team--card .lgae-team__member, {{WRAPPER}} .lgae-team--classic .lgae-team__photo',
				'condition' => array( 'design!' => 'circle' ),
			)
		);
		$this->add_control(
			'fade_heading',
			array(
				'label'     => __( 'Colour fade', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array( 'design' => 'card' ),
			)
		);
		$this->add_control(
			'fade_color',
			array(
				'label'     => __( 'Fade colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-team' => '--lgae-fade: {{VALUE}};' ),
				'condition' => array( 'design' => 'card' ),
			)
		);
		$this->add_control(
			'fade_height',
			array(
				'label'      => __( 'Fade height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 20,
						'max' => 100,
					),
				),
				'default'    => array(
					'size' => 55,
					'unit' => '%',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team' => '--lgae-fade-h: {{SIZE}}%;' ),
				'condition'  => array( 'design' => 'card' ),
			)
		);
		$this->add_control(
			'hover_zoom',
			array(
				'label'        => __( 'Zoom photo on hover', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Name and job title', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'text_gap',
			array(
				'label'      => __( 'Space below the photo', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team' => '--lgae-text-gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'design!' => 'card' ),
			)
		);
		$this->add_control(
			'name_color',
			array(
				'label'     => __( 'Name colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-team__name, {{WRAPPER}} .lgae-team__name a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'name_type',
				'label'    => __( 'Name font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-team__name',
			)
		);
		$this->add_control(
			'role_color',
			array(
				'label'     => __( 'Job title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-team__role' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'role_type',
				'label'    => __( 'Job title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-team__role',
			)
		);
		$this->add_control(
			'bio_color',
			array(
				'label'     => __( 'Bio colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-team__bio' => 'color: {{VALUE}};' ),
				'condition' => array( 'show_bio' => 'yes' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'bio_type',
				'label'     => __( 'Bio font', 'laghavi-addons-for-elementor' ),
				'selector'  => '{{WRAPPER}} .lgae-team__bio',
				'condition' => array( 'show_bio' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: social ---------- */
		$this->start_controls_section(
			'section_social_style',
			array(
				'label'     => __( 'Social icons', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_social' => 'yes' ),
			)
		);
		$this->add_control(
			'social_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 40,
					),
				),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-team__social' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'social_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-team__social a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'social_hover',
			array(
				'label'     => __( 'Colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-team__social a:hover, {{WRAPPER}} .lgae-team__social a:focus' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Photo markup.
	 *
	 * @param array  $m    Member.
	 * @param string $size Image size.
	 * @return string
	 */
	private function photo( $m, $size ) {
		$alt = isset( $m['name'] ) ? $m['name'] : '';
		$id  = isset( $m['image']['id'] ) ? (int) $m['image']['id'] : 0;
		if ( $id ) {
			$img = wp_get_attachment_image(
				$id,
				$size,
				false,
				array(
					'class'   => 'lgae-team__img',
					'alt'     => $alt,
					'loading' => 'lazy',
				)
			);
			if ( $img ) {
				return $img;
			}
		}
		$url = ! empty( $m['image']['url'] ) ? $m['image']['url'] : Utils::get_placeholder_image_src();
		return '<img class="lgae-team__img" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$design  = in_array( $s['design'], array( 'circle', 'card', 'classic' ), true ) ? $s['design'] : 'circle';
		$tag     = in_array( $s['name_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['name_tag'] : 'h3';
		$size    = in_array( $s['image_size'], array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' ), true ) ? $s['image_size'] : 'medium_large';
		$members = isset( $s['members'] ) && is_array( $s['members'] ) ? $s['members'] : array();
		if ( ! $members ) {
			return;
		}
		$cls = 'lgae-team lgae-team--' . $design . ( 'yes' === $s['hover_zoom'] ? ' lgae-team--zoom' : '' );
		echo '<div class="' . esc_attr( $cls ) . '" role="list">';
		foreach ( $members as $i => $m ) {
			$link_key = 'link_' . $i;
			$has_link = ! empty( $m['link']['url'] );
			if ( $has_link ) {
				$this->add_link_attributes( $link_key, $m['link'] );
			}
			echo '<div class="lgae-team__member elementor-repeater-item-' . esc_attr( $m['_id'] ) . '" role="listitem">';
			echo '<div class="lgae-team__photo">';
			if ( $has_link ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				echo '<a class="lgae-team__ring" ' . $this->get_render_attribute_string( $link_key ) . ' tabindex="-1" aria-hidden="true">';
			} else {
				echo '<span class="lgae-team__ring">';
			}
			echo $this->photo( $m, $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in photo().
			echo $has_link ? '</a>' : '</span>';
			echo '</div>';

			echo '<div class="lgae-team__body">';
			if ( '' !== (string) $m['name'] ) {
				echo '<' . esc_html( $tag ) . ' class="lgae-team__name">';
				if ( $has_link ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
					echo '<a ' . $this->get_render_attribute_string( $link_key ) . '>' . esc_html( $m['name'] ) . '</a>';
				} else {
					echo esc_html( $m['name'] );
				}
				echo '</' . esc_html( $tag ) . '>';
			}
			if ( '' !== (string) $m['role'] ) {
				echo '<p class="lgae-team__role">' . esc_html( $m['role'] ) . '</p>';
			}
			if ( 'yes' === $s['show_bio'] && '' !== (string) $m['bio'] ) {
				echo '<p class="lgae-team__bio">' . esc_html( $m['bio'] ) . '</p>';
			}
			if ( 'yes' === $s['show_social'] ) {
				$links = '';
				foreach ( self::networks() as $k => $label ) {
					$v = isset( $m[ 'social_' . $k ] ) ? trim( (string) $m[ 'social_' . $k ] ) : '';
					if ( '' === $v ) {
						continue;
					}
					$href = 'email' === $k ? ( is_email( $v ) ? 'mailto:' . $v : '' ) : esc_url( $v );
					if ( '' === $href ) {
						continue;
					}
					/* translators: 1: network, 2: person's name. */
					$aria   = sprintf( __( '%1$s of %2$s', 'laghavi-addons-for-elementor' ), $label, $m['name'] );
					$links .= '<li><a href="' . esc_url( $href ) . '" aria-label="' . esc_attr( $aria ) . '"' . ( 'email' === $k ? '' : ' target="_blank" rel="noopener"' ) . '>' . self::social_svg( $k ) . '</a></li>';
				}
				if ( '' !== $links ) {
					echo '<ul class="lgae-team__social">' . $links . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
				}
			}
			echo '</div></div>';
		}
		echo '</div>';
	}
}
