<?php
/**
 * Archive Title: the name of the current category, tag, author, date, post type archive or search.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Group_Control_Typography;

/**
 * Archive Title widget.
 */
class LGAEP_Widget_Archive_Title extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'archive-title';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-archive-title';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_title', array( 'label' => __( 'Title', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'prefix',
			array(
				'label'        => __( 'Show the kind of archive', 'laghavi-addons-pro-for-elementor' ),
				'description'  => __( 'For example “Category:” before the name.', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'prefix_style',
			array(
				'label'     => __( 'Kind shown as', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'above',
				'options'   => array(
					'above'  => __( 'Small label above', 'laghavi-addons-pro-for-elementor' ),
					'inline' => __( 'Before the name', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'prefix' => 'yes' ),
			)
		);
		$this->add_control(
			'search_text',
			array(
				'label'       => __( 'Search results title', 'laghavi-addons-pro-for-elementor' ),
				/* translators: Keep %s: it is replaced with the search words. */
				'description' => __( '%s is replaced with the search words.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				/* translators: %s: search words. */
				'default'     => __( 'Results for “%s”', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'not_found_text',
			array(
				'label'       => __( '404 page title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Page not found', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h1',
				'options' => self::tags(),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-title' => 'text-align: {{VALUE}};' ),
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
				'selector' => '{{WRAPPER}} .lgaep-archive-title__text',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-title__text' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgaep-archive-title__text',
			)
		);
		$this->add_control(
			'kind_color',
			array(
				'label'     => __( 'Kind label colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-title__kind' => 'color: {{VALUE}};' ),
				'condition' => array( 'prefix' => 'yes' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'kind_typo',
				'label'     => __( 'Kind label typography', 'laghavi-addons-pro-for-elementor' ),
				'selector'  => '{{WRAPPER}} .lgaep-archive-title__kind',
				'condition' => array( 'prefix' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Kind and name of the current page.
	 *
	 * @param array $s Settings.
	 * @return array kind, name.
	 */
	private function parts( $s ) {
		if ( is_search() ) {
			$text = (string) $s['search_text'];
			$q    = get_search_query( false );
			return array( __( 'Search', 'laghavi-addons-pro-for-elementor' ), false !== strpos( $text, '%s' ) ? str_replace( '%s', $q, $text ) : $text );
		}
		if ( is_404() ) {
			return array( '', (string) $s['not_found_text'] );
		}
		if ( is_home() ) {
			$page = (int) get_option( 'page_for_posts' );
			return array( __( 'Blog', 'laghavi-addons-pro-for-elementor' ), $page ? get_the_title( $page ) : __( 'Latest posts', 'laghavi-addons-pro-for-elementor' ) );
		}
		if ( is_archive() ) {
			$prefix = '';
			$title  = get_the_archive_title();
			$plain  = wp_strip_all_tags( $title );
			// Split "Category: News" into its two parts, using the core prefix filter.
			$catch = function ( $p ) use ( &$prefix ) {
				$prefix = wp_strip_all_tags( (string) $p );
				return '';
			};
			add_filter( 'get_the_archive_title_prefix', $catch, 999 );
			$name = wp_strip_all_tags( get_the_archive_title() );
			remove_filter( 'get_the_archive_title_prefix', $catch, 999 );
			if ( '' === $name ) {
				$name = $plain;
			}
			return array( rtrim( trim( $prefix ), ':' ), trim( $name ) );
		}
		if ( is_singular() ) {
			return array( '', get_the_title() );
		}
		return array( __( 'Category', 'laghavi-addons-pro-for-elementor' ), __( 'Archive title', 'laghavi-addons-pro-for-elementor' ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		list( $kind, $name ) = $this->parts( $s );
		if ( '' === (string) $name ) {
			return;
		}
		$tag  = self::tag( $s['tag'], 'h1' );
		$show = 'yes' === $s['prefix'] && '' !== $kind;
		$out  = '<div class="lgaep-archive-title">';
		if ( $show && 'inline' !== $s['prefix_style'] ) {
			$out .= '<span class="lgaep-archive-title__kind lgaep-archive-title__kind--above">' . esc_html( $kind ) . '</span>';
		}
		$out .= '<' . $tag . ' class="lgaep-archive-title__text">';
		if ( $show && 'inline' === $s['prefix_style'] ) {
			$out .= '<span class="lgaep-archive-title__kind">' . esc_html( $kind ) . ':</span> ';
		}
		$out .= esc_html( $name ) . '</' . $tag . '></div>';
		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts, tag from a fixed list.
	}
}
