<?php
/**
 * Team Carousel: people in a carousel, with three designs – round photo with an outer ring,
 * photo card with a colour fade, and classic.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-carousel.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Team Carousel widget.
 */
class LGAEP_Widget_Team_Carousel extends LGAE_Widget {

	use LGAEP_Creative_A;
	use LGAEP_Carousel;

	const LGAE_KEY = 'team-carousel';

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
			'email'     => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_team', array( 'label' => __( 'Team', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'design',
			__( 'Design', 'laghavi-addons-pro-for-elementor' ),
			array(
				'circle'  => __( 'Round photo with outer ring', 'laghavi-addons-pro-for-elementor' ),
				'card'    => __( 'Photo card with colour fade', 'laghavi-addons-pro-for-elementor' ),
				'classic' => __( 'Classic (photo above text)', 'laghavi-addons-pro-for-elementor' ),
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
			'role',
			array(
				'label'       => __( 'Job title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Job Title', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'bio',
			array(
				'label'   => __( 'Short bio', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link (profile page)', 'laghavi-addons-pro-for-elementor' ),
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
		$people  = array(
			array( 'Lyn Bryan', __( 'Founder', 'laghavi-addons-pro-for-elementor' ), 1 ),
			array( 'Kofi Mensah', __( 'Lead Developer', 'laghavi-addons-pro-for-elementor' ), 2 ),
			array( 'Mei Tanaka', __( 'Design Director', 'laghavi-addons-pro-for-elementor' ), 3 ),
			array( 'Ravi Kapoor', __( 'Head of Growth', 'laghavi-addons-pro-for-elementor' ), 4 ),
			array( 'Sofia Rossi', __( 'Product Manager', 'laghavi-addons-pro-for-elementor' ), 5 ),
			array( 'Sam Becker', __( 'Support Lead', 'laghavi-addons-pro-for-elementor' ), 6 ),
		);
		$default = array();
		foreach ( $people as $p ) {
			$default[] = array(
				'name'            => $p[0],
				'role'            => $p[1],
				'image'           => array(
					'url' => self::lgaep_sample( 'person-' . $p[2] ),
					'id'  => '',
				),
				'social_linkedin' => 'https://www.linkedin.com/',
				'social_email'    => 'hello@example.com',
			);
		}
		$this->add_control(
			'members',
			array(
				'label'       => __( 'People', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $default,
				'title_field' => '{{{ name }}}',
			)
		);
		$this->lgaep_select( 'name_tag', __( 'Name HTML tag', 'laghavi-addons-pro-for-elementor' ), self::lgaep_tags(), 'h3', array( 'separator' => 'before' ) );
		$this->lgaep_switch( 'show_bio', __( 'Show bio', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_switch( 'show_social', __( 'Show social icons', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_select(
			'image_size',
			__( 'Photo file size', 'laghavi-addons-pro-for-elementor' ),
			array(
				'thumbnail'    => __( 'Thumbnail', 'laghavi-addons-pro-for-elementor' ),
				'medium'       => __( 'Medium', 'laghavi-addons-pro-for-elementor' ),
				'medium_large' => __( 'Medium large', 'laghavi-addons-pro-for-elementor' ),
				'large'        => __( 'Large', 'laghavi-addons-pro-for-elementor' ),
				'full'         => __( 'Full', 'laghavi-addons-pro-for-elementor' ),
			),
			'medium_large'
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgaep-tc' => '--lgaep-tc-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->lgaep_car_controls(
			array(
				'per_view'        => 4,
				'per_view_tablet' => 3,
				'per_view_mobile' => 1.3,
				'arrow_pos'       => 'outside',
			)
		);

		/* ---------- Style: photo ---------- */
		$this->start_controls_section(
			'section_photo_style',
			array(
				'label' => __( 'Photo', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-tc';
		$this->lgaep_slider( 'photo_size', __( 'Photo size', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-photo: {{SIZE}}{{UNIT}};' ), 320, null, array( 'px' ), array( 'condition' => array( 'design' => 'circle' ) ) );
		$this->lgaep_slider( 'ring_width', __( 'Ring thickness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-ring-w: {{SIZE}}{{UNIT}};' ), 12, null, array( 'px' ), array( 'condition' => array( 'design' => 'circle' ) ) );
		$this->lgaep_slider( 'ring_gap', __( 'Space between photo and ring', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-ring-gap: {{SIZE}}{{UNIT}};' ), 24, null, array( 'px' ), array( 'condition' => array( 'design' => 'circle' ) ) );
		$this->lgaep_colour( 'ring_color', __( 'Ring colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-ring: {{VALUE}};' ), array( 'condition' => array( 'design' => 'circle' ) ) );
		$this->lgaep_colour( 'ring_hover', __( 'Ring colour on hover', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-ring-hover: {{VALUE}};' ), array( 'condition' => array( 'design' => 'circle' ) ) );
		$this->lgaep_colour( 'photo_bg', __( 'Behind the photo', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-photo-bg: {{VALUE}};' ) );
		$this->lgaep_select(
			'ratio',
			__( 'Photo shape', 'laghavi-addons-pro-for-elementor' ),
			array(
				'1 / 1'  => __( 'Square', 'laghavi-addons-pro-for-elementor' ),
				'4 / 5'  => __( 'Portrait 4:5', 'laghavi-addons-pro-for-elementor' ),
				'3 / 4'  => __( 'Portrait 3:4', 'laghavi-addons-pro-for-elementor' ),
				'2 / 3'  => __( 'Tall 2:3', 'laghavi-addons-pro-for-elementor' ),
			),
			'4 / 5',
			array(
				'selectors' => array( $sel => '--lgaep-tc-ratio: {{VALUE}};' ),
				'condition' => array( 'design!' => 'circle' ),
			)
		);
		$this->lgaep_slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-radius: {{SIZE}}{{UNIT}};' ), 60, null, array( 'px' ), array( 'condition' => array( 'design!' => 'circle' ) ) );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'card_shadow',
				'selector'  => '{{WRAPPER}} .lgaep-tc--card .lgaep-tc__member, {{WRAPPER}} .lgaep-tc--classic .lgaep-tc__photo',
				'condition' => array( 'design!' => 'circle' ),
			)
		);
		$this->lgaep_colour( 'fade_color', __( 'Fade colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-fade: {{VALUE}};' ), array( 'condition' => array( 'design' => 'card' ) ) );
		$this->lgaep_slider( 'fade_height', __( 'Fade height', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-tc-fade-h: {{SIZE}}%;' ), 100, null, array( '%' ), array( 'condition' => array( 'design' => 'card' ) ) );
		$this->lgaep_switch( 'hover_zoom', __( 'Zoom photo on hover', 'laghavi-addons-pro-for-elementor' ), 'yes', array( 'separator' => 'before' ) );
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Name and job title', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->lgaep_colour( 'name_color', __( 'Name colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-tc__name, {{WRAPPER}} .lgaep-tc__name a' => 'color: {{VALUE}};' ) );
		$this->lgaep_type( 'name_type', __( 'Name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-tc__name' );
		$this->lgaep_colour( 'role_color', __( 'Job title colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-tc__role' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'role_type', __( 'Job title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-tc__role' );
		$this->lgaep_colour( 'bio_color', __( 'Bio colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-tc__bio' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'bio_type', __( 'Bio font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-tc__bio' );
		$this->lgaep_slider( 'social_size', __( 'Social icon size', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-tc__social' => 'font-size: {{SIZE}}{{UNIT}};' ), 40, null, array( 'px' ), array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'social_color', __( 'Social icon colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-tc__social a' => 'color: {{VALUE}};' ) );
		$this->end_controls_section();

		$this->lgaep_car_style_controls();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$members = isset( $s['members'] ) && is_array( $s['members'] ) ? $s['members'] : array();
		if ( ! $members ) {
			return;
		}
		$design = $this->lgaep_pick( $s, 'design', array( 'circle', 'card', 'classic' ) );
		$tag    = $this->lgaep_pick( $s, 'name_tag', array_keys( self::lgaep_tags() ) );
		$size   = $this->lgaep_pick( $s, 'image_size', array( 'medium_large', 'thumbnail', 'medium', 'large', 'full' ) );
		$cls    = 'lgaep-tc lgaep-tc--' . $design . ( 'yes' === $s['hover_zoom'] ? ' lgaep-tc--zoom' : '' );

		echo '<div class="' . esc_attr( $cls ) . '">';
		echo $this->lgaep_car_open( $s, array( 'label' => __( 'Team', 'laghavi-addons-pro-for-elementor' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_open().
		foreach ( $members as $i => $m ) {
			$key      = 'link_' . $i;
			$has_link = ! empty( $m['link']['url'] );
			if ( $has_link ) {
				$this->add_link_attributes( $key, $m['link'] );
			}
			echo '<div class="lgaep-car__slide elementor-repeater-item-' . esc_attr( $m['_id'] ) . '"><div class="lgaep-tc__member">';
			echo '<div class="lgaep-tc__photo">';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
			echo $has_link ? '<a class="lgaep-tc__ring" ' . $this->get_render_attribute_string( $key ) . ' tabindex="-1" aria-hidden="true">' : '<span class="lgaep-tc__ring">';
			echo $this->lgaep_img( $m['image'], $size, 'lgaep-tc__img', (string) $m['name'], self::lgaep_sample( 'person-1' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
			echo $has_link ? '</a>' : '</span>';
			echo '</div><div class="lgaep-tc__body">';
			if ( '' !== (string) $m['name'] ) {
				echo '<' . esc_html( $tag ) . ' class="lgaep-tc__name">';
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				echo $has_link ? '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $m['name'] ) . '</a>' : esc_html( $m['name'] );
				echo '</' . esc_html( $tag ) . '>';
			}
			if ( '' !== (string) $m['role'] ) {
				echo '<p class="lgaep-tc__role">' . esc_html( $m['role'] ) . '</p>';
			}
			if ( 'yes' === $s['show_bio'] && '' !== (string) $m['bio'] ) {
				echo '<p class="lgaep-tc__bio">' . esc_html( $m['bio'] ) . '</p>';
			}
			if ( 'yes' === $s['show_social'] ) {
				$links = '';
				foreach ( self::networks() as $k => $label ) {
					$v = isset( $m[ 'social_' . $k ] ) ? trim( (string) $m[ 'social_' . $k ] ) : '';
					if ( '' === $v ) {
						continue;
					}
					$href = 'email' === $k ? ( is_email( $v ) ? 'mailto:' . $v : '' ) : $v;
					if ( '' === $href ) {
						continue;
					}
					/* translators: 1: network, 2: person's name. */
					$aria   = sprintf( __( '%1$s of %2$s', 'laghavi-addons-pro-for-elementor' ), $label, $m['name'] );
					$links .= '<li><a href="' . esc_url( $href ) . '" aria-label="' . esc_attr( $aria ) . '"' . ( 'email' === $k ? '' : ' target="_blank" rel="noopener"' ) . '>' . self::social_svg( $k ) . '</a></li>';
				}
				if ( '' !== $links ) {
					echo '<ul class="lgaep-tc__social">' . $links . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
				}
			}
			echo '</div></div></div>';
		}
		echo $this->lgaep_car_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_close().
		echo '</div>';
	}
}
