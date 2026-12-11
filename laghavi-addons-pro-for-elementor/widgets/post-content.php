<?php
/**
 * Post Content: the full content of the current post or page (also when the post itself is built with Elementor).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Post Content widget.
 */
class LGAEP_Widget_Post_Content extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'post-content';

	/**
	 * Posts being printed right now (stops a post from printing itself).
	 *
	 * @var int[]
	 */
	private static $printing = array();

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-content';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Content', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Shows the content of the post, page or product this template is used for. In the editor you see the post chosen under “Preview with”.', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control(
			'pages',
			array(
				'label'        => __( 'Page links for split posts', 'laghavi-addons-pro-for-elementor' ),
				'description'  => __( 'For posts split with the “Page break” block.', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options( true ),
				'selectors' => array( '{{WRAPPER}} .lgaep-post-content' => 'text-align: {{VALUE}};' ),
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
				'selector' => '{{WRAPPER}} .lgaep-post-content',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-content' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-content a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Heading colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-content :is(h1,h2,h3,h4,h5,h6)' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Reading width', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'ch', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 320,
						'max' => 1400,
					),
					'ch' => array(
						'min' => 40,
						'max' => 120,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-post-content' => 'max-width: {{SIZE}}{{UNIT}}; margin-left: auto; margin-right: auto;' ),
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
		if ( ! $post || in_array( (int) $post->ID, self::$printing, true ) ) {
			return;
		}
		$current = class_exists( '\Elementor\Plugin' ) ? \Elementor\Plugin::$instance->documents->get_current() : null;
		if ( $current && (int) $current->get_main_id() === (int) $post->ID ) {
			// The widget sits in the very post it would print: printing it would repeat the page inside itself.
			if ( $this->designing() ) {
				echo '<div class="lgaep-post-content"><p>' . esc_html__( 'Post Content shows the content of the post a theme template is used for. Add it to a template under Laghavi Addons › Theme Builder.', 'laghavi-addons-pro-for-elementor' ) . '</p></div>';
			}
			return;
		}
		if ( post_password_required( $post ) ) {
			echo '<div class="lgaep-post-content">' . get_the_password_form( $post ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core form.
			return;
		}
		self::$printing[] = (int) $post->ID;
		$pages            = 'yes' === $s['pages'];
		$built            = false;
		$html             = $this->with_post(
			$post,
			function ( $p ) use ( $pages, &$built ) {
				$doc = class_exists( '\Elementor\Plugin' ) ? \Elementor\Plugin::$instance->documents->get( $p->ID ) : null;
				if ( $doc && $doc->is_built_with_elementor() ) {
					// The post was designed with Elementor: print its Elementor content.
					$built = true;
					return \Elementor\Plugin::$instance->frontend->get_builder_content( $p->ID, true );
				}
				$content = apply_filters( 'the_content', get_the_content( null, false, $p ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
				$content = str_replace( ']]>', ']]&gt;', $content );
				if ( $pages ) {
					$content .= wp_link_pages(
						array(
							'before' => '<nav class="lgaep-post-content__pages" aria-label="' . esc_attr__( 'Pages of this post', 'laghavi-addons-pro-for-elementor' ) . '">',
							'after'  => '</nav>',
							'echo'   => 0,
						)
					);
				}
				return $content;
			}
		);
		array_pop( self::$printing );
		if ( '' === trim( (string) $html ) && $this->designing() ) {
			$html = '<p>' . esc_html__( 'This post has no content yet. Its text will show here.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		}
		// Without Elementor the theme's own content styles apply (images, quotes, galleries).
		$cls = $built ? 'lgaep-post-content lgaep-post-content--elementor' : 'lgaep-post-content entry-content';
		echo '<div class="' . esc_attr( $cls ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Post content, filtered by WordPress.
	}
}
