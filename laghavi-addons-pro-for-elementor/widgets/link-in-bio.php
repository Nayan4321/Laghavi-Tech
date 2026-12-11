<?php
/**
 * Link in Bio: profile photo, name, short bio, a list of link buttons and social icons, as a phone-sized card
 * or as a plain block.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;
use Elementor\Repeater;

require_once __DIR__ . '/parts/marketing-helpers.php';

/**
 * Link in Bio widget.
 */
class LGAEP_Widget_Link_In_Bio extends LGAE_Widget {

	const LGAE_KEY = 'link-in-bio';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-link';
	}

	/**
	 * Social networks.
	 *
	 * @return array
	 */
	private static function socials() {
		return array(
			'instagram' => 'Instagram',
			'tiktok'    => 'TikTok',
			'youtube'   => 'YouTube',
			'facebook'  => 'Facebook',
			'x'         => 'X',
			'linkedin'  => 'LinkedIn',
			'pinterest' => 'Pinterest',
			'whatsapp'  => 'WhatsApp',
			'telegram'  => 'Telegram',
			'email'     => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
			'website'   => __( 'Website', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_profile', array( 'label' => __( 'Profile', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'photo',
			array(
				'label'   => __( 'Photo', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => LGAEP_URL . 'assets/img/marketing-avatar.svg' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'name',
			array(
				'label'   => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Maya Fernández', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'handle',
			array(
				'label'   => __( 'Handle or job title', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '@maya.makes',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'verified',
			array(
				'label'        => __( 'Tick next to the name', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'bio',
			array(
				'label'   => __( 'Bio', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => __( 'Ceramic artist and teacher in Lisbon. New pieces every Friday – classes, shop and free guides below.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_links', array( 'label' => __( 'Links', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'My link', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'sub',
			array(
				'label'       => __( 'Small text under it (optional)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$r->add_control(
			'link',
			array(
				'label'   => __( 'Link', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '#' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array( '' => __( 'None', 'laghavi-addons-pro-for-elementor' ) ) + LGAEP_Marketing_Icons::names(),
			)
		);
		$r->add_control(
			'highlight',
			array(
				'label'        => __( 'Highlight this link', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'links',
			array(
				'label'       => __( 'Links', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'text'      => __( 'Book a pottery class', 'laghavi-addons-pro-for-elementor' ),
						'sub'       => __( 'Saturdays, beginners welcome', 'laghavi-addons-pro-for-elementor' ),
						'icon'      => 'gift',
						'highlight' => 'yes',
						'link'      => array( 'url' => '#' ),
					),
					array(
						'text' => __( 'Shop new pieces', 'laghavi-addons-pro-for-elementor' ),
						'icon' => 'globe',
						'link' => array( 'url' => '#' ),
					),
					array(
						'text' => __( 'Free glazing guide', 'laghavi-addons-pro-for-elementor' ),
						'icon' => 'mail',
						'link' => array( 'url' => '#' ),
					),
					array(
						'text' => __( 'Watch my latest video', 'laghavi-addons-pro-for-elementor' ),
						'icon' => 'youtube',
						'link' => array( 'url' => '#' ),
					),
				),
				'title_field' => '{{{ text }}}',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_social', array( 'label' => __( 'Social icons', 'laghavi-addons-pro-for-elementor' ) ) );
		$s = new Repeater();
		$s->add_control(
			'network',
			array(
				'label'   => __( 'Network', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'instagram',
				'options' => self::socials(),
			)
		);
		$s->add_control(
			'url',
			array(
				'label'       => __( 'Address (or email)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'https://',
				'label_block' => true,
			)
		);
		$this->add_control(
			'social',
			array(
				'label'       => __( 'Icons', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $s->get_controls(),
				'default'     => array(
					array(
						'network' => 'instagram',
						'url'     => 'https://www.instagram.com/',
					),
					array(
						'network' => 'tiktok',
						'url'     => 'https://www.tiktok.com/',
					),
					array(
						'network' => 'youtube',
						'url'     => 'https://www.youtube.com/',
					),
					array(
						'network' => 'email',
						'url'     => 'hello@example.com',
					),
				),
				'title_field' => '{{{ network }}}',
			)
		);
		$this->add_control(
			'social_place',
			array(
				'label'   => __( 'Place', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'    => __( 'Under the bio', 'laghavi-addons-pro-for-elementor' ),
					'bottom' => __( 'Under the links', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'card',
				'options' => array(
					'card'  => __( 'Phone-sized card with a cover', 'laghavi-addons-pro-for-elementor' ),
					'plain' => __( 'Plain (no card)', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 260,
						'max' => 900,
					),
				),
				'default'    => array(
					'size' => 440,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-bio' => '--lgaep-bio-w: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'           => 'cover',
				'label'          => __( 'Cover', 'laghavi-addons-pro-for-elementor' ),
				'types'          => array( 'classic', 'gradient' ),
				'selector'       => '{{WRAPPER}} .lgaep-bio__cover',
				'fields_options' => array(
					'background' => array( 'label' => __( 'Cover', 'laghavi-addons-pro-for-elementor' ) ),
				),
				'condition'      => array( 'layout' => 'card' ),
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Card colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-bio' => '--lgaep-bio-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-bio' => '--lgaep-bio-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'accent',
			array(
				'label'     => __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-bio' => '--lgaep-bio-accent: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'photo_size',
			array(
				'label'      => __( 'Photo size', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 56,
						'max' => 200,
					),
				),
				'default'    => array(
					'size' => 104,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-bio' => '--lgaep-bio-photo: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'name_type',
				'label'    => __( 'Name font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-bio__name',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bio_type',
				'label'    => __( 'Bio font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-bio__text',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_links_style',
			array(
				'label' => __( 'Link buttons', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'btn_style',
			array(
				'label'   => __( 'Look', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'soft',
				'options' => array(
					'soft'    => __( 'Soft', 'laghavi-addons-pro-for-elementor' ),
					'solid'   => __( 'Filled', 'laghavi-addons-pro-for-elementor' ),
					'outline' => __( 'Outline', 'laghavi-addons-pro-for-elementor' ),
					'shadow'  => __( 'White with shadow', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'btn_shape',
			array(
				'label'   => __( 'Shape', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rounded',
				'options' => array(
					'pill'    => __( 'Pill', 'laghavi-addons-pro-for-elementor' ),
					'rounded' => __( 'Rounded', 'laghavi-addons-pro-for-elementor' ),
					'square'  => __( 'Square', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Button colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-bio' => '--lgaep-bio-btn: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_text',
			array(
				'label'     => __( 'Button text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-bio' => '--lgaep-bio-btn-text: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'btn_type',
				'label'    => __( 'Button font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-bio__link-text',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$layout = 'plain' === $s['layout'] ? 'plain' : 'card';
		$style  = in_array( $s['btn_style'], array( 'soft', 'solid', 'outline', 'shadow' ), true ) ? $s['btn_style'] : 'soft';
		$shape  = in_array( $s['btn_shape'], array( 'pill', 'rounded', 'square' ), true ) ? $s['btn_shape'] : 'rounded';
		echo '<div class="' . esc_attr( 'lgaep-bio lgaep-bio--' . $layout . ' lgaep-bio--btn-' . $style . ' lgaep-bio--' . $shape ) . '">';
		if ( 'card' === $layout ) {
			echo '<div class="lgaep-bio__cover" aria-hidden="true"></div>';
		}
		echo '<div class="lgaep-bio__head">';
		$photo = ! empty( $s['photo']['url'] ) ? $s['photo']['url'] : '';
		if ( $photo ) {
			$id  = ! empty( $s['photo']['id'] ) ? (int) $s['photo']['id'] : 0;
			$img = $id ? wp_get_attachment_image(
				$id,
				'medium',
				false,
				array(
					'class' => 'lgaep-bio__photo',
					'alt'   => (string) $s['name'],
				)
			) : '';
			if ( ! $img ) {
				$img = '<img class="lgaep-bio__photo" src="' . esc_url( $photo ) . '" alt="' . esc_attr( $s['name'] ) . '" width="104" height="104" />';
			}
			echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above or by WordPress.
		}
		if ( '' !== (string) $s['name'] ) {
			echo '<h2 class="lgaep-bio__name">' . esc_html( $s['name'] );
			if ( 'yes' === $s['verified'] ) {
				echo '<span class="lgaep-bio__tick" role="img" aria-label="' . esc_attr__( 'Verified', 'laghavi-addons-pro-for-elementor' ) . '">' . LGAEP_Marketing_Icons::svg( 'check' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			}
			echo '</h2>';
		}
		if ( '' !== (string) $s['handle'] ) {
			echo '<p class="lgaep-bio__handle">' . esc_html( $s['handle'] ) . '</p>';
		}
		if ( '' !== (string) $s['bio'] ) {
			echo '<p class="lgaep-bio__text">' . esc_html( $s['bio'] ) . '</p>';
		}
		echo '</div>';
		if ( 'top' === $s['social_place'] ) {
			$this->socials_html( $s );
		}
		$links = isset( $s['links'] ) && is_array( $s['links'] ) ? $s['links'] : array();
		if ( $links ) {
			echo '<ul class="lgaep-bio__links">';
			foreach ( $links as $i => $l ) {
				if ( empty( $l['link']['url'] ) || '' === (string) $l['text'] ) {
					continue;
				}
				$key = 'link_' . $i;
				$this->add_link_attributes( $key, $l['link'] );
				$this->add_render_attribute( $key, 'class', 'lgaep-bio__link' . ( 'yes' === $l['highlight'] ? ' is-highlight' : '' ) );
				echo '<li class="elementor-repeater-item-' . esc_attr( $l['_id'] ) . '"><a ' . $this->get_render_attribute_string( $key ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				if ( '' !== (string) $l['icon'] ) {
					echo '<span class="lgaep-bio__link-icon">' . LGAEP_Marketing_Icons::svg( $l['icon'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
				}
				echo '<span class="lgaep-bio__link-text">' . esc_html( $l['text'] );
				if ( '' !== (string) $l['sub'] ) {
					echo '<small>' . esc_html( $l['sub'] ) . '</small>';
				}
				echo '</span></a></li>';
			}
			echo '</ul>';
		}
		if ( 'bottom' === $s['social_place'] ) {
			$this->socials_html( $s );
		}
		echo '</div>';
	}

	/**
	 * Social icons.
	 *
	 * @param array $s Settings.
	 */
	private function socials_html( $s ) {
		$items = isset( $s['social'] ) && is_array( $s['social'] ) ? $s['social'] : array();
		$names = self::socials();
		$out   = '';
		foreach ( $items as $it ) {
			$n = isset( $names[ $it['network'] ] ) ? $it['network'] : '';
			$v = trim( (string) $it['url'] );
			if ( '' === $n || '' === $v || 'https://' === $v ) {
				continue;
			}
			$href = 'email' === $n ? ( is_email( $v ) ? 'mailto:' . $v : '' ) : $v;
			if ( '' === $href ) {
				continue;
			}
			$out .= '<li><a href="' . esc_url( $href ) . '" aria-label="' . esc_attr( $names[ $n ] ) . '"' . ( 'email' === $n ? '' : ' target="_blank" rel="noopener me"' ) . '>' . LGAEP_Marketing_Icons::svg( $n ) . '</a></li>';
		}
		if ( '' !== $out ) {
			echo '<ul class="lgaep-bio__social">' . $out . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
	}
}
