<?php
/**
 * Author Box: photo, name, biography and links of the author of the current post (or of the author archive).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

/**
 * Author Box widget.
 */
class LGAEP_Widget_Author_Box extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'author-box';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-person';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_author', array( 'label' => __( 'Author', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Photo position', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'left',
				'options' => array(
					'left'  => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
					'top'   => __( 'Above', 'laghavi-addons-pro-for-elementor' ),
					'right' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'show_avatar',
			array(
				'label'        => __( 'Photo', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'label',
			array(
				'label'   => __( 'Small label', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Written by', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'name_tag',
			array(
				'label'   => __( 'Name HTML tag', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => self::tags(),
			)
		);
		$this->add_control(
			'name_link',
			array(
				'label'        => __( 'Link the name to their posts', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_bio',
			array(
				'label'        => __( 'Biography', 'laghavi-addons-pro-for-elementor' ),
				'description'  => __( 'From “Biographical info” on the user’s profile.', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_website',
			array(
				'label'        => __( 'Website link', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'button',
			array(
				'label'       => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'A link to all their posts. Leave empty for none.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'All posts by this author', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_box',
			array(
				'label' => __( 'Box', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-author-box' => '--lgaep-ab-bg: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-author-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-author-box' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .lgaep-author-box',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgaep-author-box',
			)
		);
		$this->add_control(
			'accent',
			array(
				'label'     => __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-author-box' => '--lgaep-ab-accent: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_photo',
			array(
				'label'     => __( 'Photo', 'laghavi-addons-pro-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'show_avatar' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'avatar_size',
			array(
				'label'      => __( 'Size', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 32,
						'max' => 240,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-author-box' => '--lgaep-ab-avatar: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'avatar_radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%', 'px' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-author-box__avatar img' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'name_typo',
				'label'    => __( 'Name typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-author-box__name',
			)
		);
		$this->add_control(
			'name_color',
			array(
				'label'     => __( 'Name colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-author-box__name, {{WRAPPER}} .lgaep-author-box__name a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bio_typo',
				'label'    => __( 'Biography typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-author-box__bio',
			)
		);
		$this->add_control(
			'bio_color',
			array(
				'label'     => __( 'Biography colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-author-box__bio' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Button text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-author-box' => '--lgaep-ab-btn-text: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * The author to show.
	 *
	 * @return WP_User|null
	 */
	private function author() {
		if ( is_author() ) {
			$u = get_queried_object();
			if ( $u instanceof WP_User ) {
				return $u;
			}
		}
		$post = $this->post();
		if ( $post && $post->post_author ) {
			$u = get_userdata( (int) $post->post_author );
			if ( $u ) {
				return $u;
			}
		}
		return $this->designing() ? wp_get_current_user() : null;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$u = $this->author();
		if ( ! $u || ! $u->ID ) {
			return;
		}
		$layout = in_array( $s['layout'], array( 'left', 'top', 'right' ), true ) ? $s['layout'] : 'left';
		$url    = get_author_posts_url( $u->ID );
		$tag    = self::tag( $s['name_tag'], 'h3' );
		$name   = esc_html( $u->display_name );
		if ( 'yes' === $s['name_link'] ) {
			$name = '<a href="' . esc_url( $url ) . '">' . $name . '</a>';
		}
		echo '<div class="lgaep-author-box lgaep-author-box--' . esc_attr( $layout ) . '">';
		if ( 'yes' === $s['show_avatar'] ) {
			echo '<div class="lgaep-author-box__avatar">' . get_avatar( $u->ID, 192, '', '', array( 'loading' => 'lazy' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core avatar markup.
		}
		echo '<div class="lgaep-author-box__body">';
		if ( '' !== (string) $s['label'] ) {
			echo '<span class="lgaep-author-box__label">' . esc_html( $s['label'] ) . '</span>';
		}
		echo '<' . $tag . ' class="lgaep-author-box__name">' . $name . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag from a fixed list, name escaped.
		$bio = (string) get_the_author_meta( 'description', $u->ID );
		if ( 'yes' === $s['show_bio'] ) {
			if ( '' !== trim( $bio ) ) {
				echo '<div class="lgaep-author-box__bio">' . wp_kses_post( wpautop( $bio ) ) . '</div>';
			} elseif ( $this->designing() ) {
				echo '<div class="lgaep-author-box__bio"><p>' . esc_html__( 'The author’s biography shows here. Add it under Users › Profile › Biographical info.', 'laghavi-addons-pro-for-elementor' ) . '</p></div>';
			}
		}
		$links = '';
		if ( '' !== (string) $s['button'] ) {
			$links .= '<a class="lgaep-author-box__btn" href="' . esc_url( $url ) . '">' . esc_html( $s['button'] ) . '</a>';
		}
		$site = (string) $u->user_url;
		if ( 'yes' === $s['show_website'] && '' !== $site ) {
			$links .= '<a class="lgaep-author-box__site" href="' . esc_url( $site ) . '" rel="noopener">' . esc_html( wp_parse_url( $site, PHP_URL_HOST ) ? wp_parse_url( $site, PHP_URL_HOST ) : $site ) . '</a>';
		}
		if ( '' !== $links ) {
			echo '<div class="lgaep-author-box__links">' . $links . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
		echo '</div></div>';
	}
}
