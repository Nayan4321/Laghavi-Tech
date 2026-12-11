<?php
/**
 * Post Title: the title of the current post, page or product, as a heading.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;

/**
 * Post Title widget.
 */
class LGAEP_Widget_Post_Title extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'post-title';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-title';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_title', array( 'label' => __( 'Title', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h1',
				'options' => self::tags(),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'        => __( 'Link to the post', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'before',
			array(
				'label'       => __( 'Text before', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options( true ),
				'selectors' => array( '{{WRAPPER}} .lgaep-post-title' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .lgaep-post-title',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-title, {{WRAPPER}} .lgaep-post-title a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'hover_color',
			array(
				'label'     => __( 'Colour on hover', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-title a:hover, {{WRAPPER}} .lgaep-post-title a:focus' => 'color: {{VALUE}};' ),
				'condition' => array( 'link' => 'yes' ),
			)
		);
		$this->add_control(
			'before_color',
			array(
				'label'     => __( 'Text before colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-title__before' => 'color: {{VALUE}};' ),
				'condition' => array( 'before!' => '' ),
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgaep-post-title',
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
		if ( ! $post ) {
			return;
		}
		$tag   = self::tag( $s['tag'], 'h1' );
		$title = esc_html( get_the_title( $post ) );
		if ( 'yes' === $s['link'] ) {
			$title = '<a href="' . esc_url( get_permalink( $post ) ) . '">' . $title . '</a>';
		}
		$before = '' !== (string) $s['before'] ? '<span class="lgaep-post-title__before">' . esc_html( $s['before'] ) . '</span> ' : '';
		echo '<' . $tag . ' class="lgaep-post-title">' . $before . $title . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag from a fixed list, parts escaped.
	}
}
