<?php
/**
 * Post Excerpt: the summary of the current post (its own excerpt, or the start of its text).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Post Excerpt widget.
 */
class LGAEP_Widget_Post_Excerpt extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'post-excerpt';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-excerpt';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_excerpt', array( 'label' => __( 'Excerpt', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'    => __( 'The excerpt, or the start of the post when it has none', 'laghavi-addons-pro-for-elementor' ),
					'excerpt' => __( 'Only a written excerpt', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'words',
			array(
				'label'       => __( 'Length in words', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( '0 shows a written excerpt in full.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 300,
				'default'     => 40,
			)
		);
		$this->add_control(
			'more',
			array(
				'label'       => __( 'Read more link', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Leave empty for no link.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options( true ),
				'selectors' => array( '{{WRAPPER}} .lgaep-post-excerpt' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .lgaep-post-excerpt',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-excerpt' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'more_color',
			array(
				'label'     => __( 'Link colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-excerpt a' => 'color: {{VALUE}};' ),
				'condition' => array( 'more!' => '' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$post = $this->post();
		if ( ! $post || post_password_required( $post ) ) {
			return;
		}
		$words = max( 0, (int) $s['words'] );
		$text  = trim( (string) $post->post_excerpt );
		if ( '' === $text && 'auto' === $s['source'] ) {
			$text = wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( (string) $post->post_content ) ) );
			$text = wp_trim_words( $text, $words ? $words : 55, '…' );
		} elseif ( '' !== $text && $words ) {
			$text = wp_trim_words( $text, $words, '…' );
		}
		if ( '' === $text ) {
			if ( $this->designing() ) {
				echo '<p class="lgaep-post-excerpt">' . esc_html__( 'This post has no excerpt. Add one in the post editor, or choose “The excerpt, or the start of the post”.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			}
			return;
		}
		$more = '';
		if ( '' !== (string) $s['more'] ) {
			$more = ' <a class="lgaep-post-excerpt__more" href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( $s['more'] ) . '<span class="lgae-sr-only"> ' . esc_html( get_the_title( $post ) ) . '</span></a>';
		}
		echo '<p class="lgaep-post-excerpt">' . esc_html( $text ) . $more . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $more is built from escaped parts.
	}
}
