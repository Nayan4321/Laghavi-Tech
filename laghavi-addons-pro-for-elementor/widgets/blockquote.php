<?php
/**
 * Blockquote: a styled quote with the author, an optional photo and a "share on X" link (a plain intent link, no script).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;

/**
 * Blockquote widget.
 */
class LGAEP_Widget_Blockquote extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'blockquote';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-blockquote';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_quote', array( 'label' => __( 'Quote', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'design',
			array(
				'label'   => __( 'Design', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'mark',
				'options' => array(
					'mark'   => __( 'Large quote mark', 'laghavi-addons-pro-for-elementor' ),
					'line'   => __( 'Line on the side', 'laghavi-addons-pro-for-elementor' ),
					'card'   => __( 'Card', 'laghavi-addons-pro-for-elementor' ),
					'bubble' => __( 'Speech bubble', 'laghavi-addons-pro-for-elementor' ),
					'centre' => __( 'Centred with photo', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'quote',
			array(
				'label'   => __( 'Quote', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 5,
				'default' => __( 'Simple things done well beat clever things done halfway. Our pages are faster, our team is calmer and our customers notice.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'author',
			array(
				'label'   => __( 'Author', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Maya Fernandes', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'role',
			array(
				'label'   => __( 'Author job title or source', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Founder, Northwind Studio', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'photo',
			array(
				'label'   => __( 'Photo', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => LGAEP_URL . 'assets/img/creative-b-avatar.svg' ),
			)
		);
		$this->add_control(
			'cite',
			array(
				'label'       => __( 'Source link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'description' => __( 'Where the quote comes from. Makes the author name a link.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'share',
			array(
				'label'        => __( 'Share on X link', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'share_text',
			array(
				'label'     => __( 'Link text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Share', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'share' => 'yes' ),
			)
		);
		$this->add_control(
			'via',
			array(
				'label'       => __( 'Your X username (without @)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'condition'   => array( 'share' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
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
				'selectors' => array( '{{WRAPPER}} .lgaep-blockquote' => 'text-align: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_box_style', __( 'Box', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'accent', __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote', '--lgaep-bq-accent', '#E2156B' );
		$this->lgaep_color( 'bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote', '--lgaep-bq-bg' );
		$this->lgaep_px( 'pad', __( 'Inner space', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote', '--lgaep-bq-pad', null, 100, true );
		$this->lgaep_px( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote', '--lgaep-bq-radius', null, 60 );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_text_style', __( 'Text', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'quote_color', __( 'Quote colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote__text', 'color' );
		$this->lgaep_type( 'quote_type', __( 'Quote font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote__text' );
		$this->lgaep_color( 'author_color', __( 'Author colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote__author, {{WRAPPER}} .lgaep-blockquote__author a', 'color' );
		$this->lgaep_type( 'author_type', __( 'Author font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote__author' );
		$this->lgaep_type( 'role_type', __( 'Job title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote__role' );
		$this->lgaep_px( 'photo_size', __( 'Photo size', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-blockquote', '--lgaep-bq-photo', 52, 160 );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$design = self::lgaep_pick( $s, 'design', array( 'mark', 'line', 'card', 'bubble', 'centre' ), 'mark' );
		$quote  = self::lgaep_val( $s, 'quote' );
		if ( '' === trim( $quote ) ) {
			return;
		}
		$author = self::lgaep_val( $s, 'author' );
		$role   = self::lgaep_val( $s, 'role' );
		$cite   = ! empty( $s['cite']['url'] ) ? $s['cite']['url'] : '';

		$photo = '';
		if ( ! empty( $s['photo']['url'] ) ) {
			$id    = isset( $s['photo']['id'] ) ? (int) $s['photo']['id'] : 0;
			$photo = $id ? wp_get_attachment_image(
				$id,
				'thumbnail',
				false,
				array(
					'class'   => 'lgaep-blockquote__photo',
					'alt'     => '',
					'loading' => 'lazy',
				)
			) : '';
			if ( ! $photo ) {
				$photo = '<img class="lgaep-blockquote__photo" src="' . esc_url( $s['photo']['url'] ) . '" alt="" loading="lazy" />';
			}
		}

		echo '<figure class="lgaep-blockquote lgaep-blockquote--' . esc_attr( $design ) . '">';
		if ( 'centre' === $design && $photo ) {
			echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts / core function.
		}
		echo '<blockquote class="lgaep-blockquote__quote"' . ( $cite ? ' cite="' . esc_url( $cite ) . '"' : '' ) . '>';
		echo '<p class="lgaep-blockquote__text">' . nl2br( esc_html( $quote ) ) . '</p>';
		echo '</blockquote>';

		$share = 'yes' === self::lgaep_val( $s, 'share' );
		if ( '' !== $author || '' !== $role || $share ) {
			echo '<figcaption class="lgaep-blockquote__foot">';
			if ( 'centre' !== $design && $photo && '' !== $author ) {
				echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts / core function.
			}
			echo '<span class="lgaep-blockquote__who">';
			if ( '' !== $author ) {
				echo '<cite class="lgaep-blockquote__author">';
				if ( $cite ) {
					$this->add_link_attributes( 'cite_link', $s['cite'] );
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
					echo '<a ' . $this->get_render_attribute_string( 'cite_link' ) . '>' . esc_html( $author ) . '</a>';
				} else {
					echo esc_html( $author );
				}
				echo '</cite>';
			}
			if ( '' !== $role ) {
				echo '<span class="lgaep-blockquote__role">' . esc_html( $role ) . '</span>';
			}
			echo '</span>';
			if ( $share ) {
				$text = wp_strip_all_tags( $quote );
				if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 240 ) {
					$text = mb_substr( $text, 0, 237 ) . '…';
				}
				$text = '“' . $text . '”' . ( '' !== $author ? ' – ' . $author : '' );
				$args = array(
					'text' => $text,
					'url'  => get_permalink() ? get_permalink() : home_url( '/' ),
				);
				$via  = preg_replace( '/[^A-Za-z0-9_]/', '', self::lgaep_val( $s, 'via' ) );
				if ( '' !== $via ) {
					$args['via'] = $via;
				}
				$href = 'https://twitter.com/intent/tweet?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
				echo '<a class="lgaep-blockquote__share" href="' . esc_url( $href ) . '" target="_blank" rel="noopener nofollow">' . self::social_svg( 'x' ) . '<span>' . esc_html( self::lgaep_val( $s, 'share_text' ) ) . '</span><span class="lgae-sr-only"> ' . esc_html__( 'on X (opens in a new tab)', 'laghavi-addons-pro-for-elementor' ) . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			}
			echo '</figcaption>';
		}
		echo '</figure>';
	}
}
