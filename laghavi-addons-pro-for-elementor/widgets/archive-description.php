<?php
/**
 * Archive Description: the description of the current category, tag or term, the author's biography,
 * or the post type archive description.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Archive Description widget.
 */
class LGAEP_Widget_Archive_Description extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'archive-description';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-text';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_text', array( 'label' => __( 'Description', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'search_text',
			array(
				'label'       => __( 'Text on search results', 'laghavi-addons-pro-for-elementor' ),
				/* translators: Keep %d: it is replaced with the number of results. */
				'description' => __( '%d is replaced with the number of results. Leave empty for none.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				/* translators: %d: number of results. */
				'default'     => __( 'We found %d matching results.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'       => __( 'Text when there is no description', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Leave empty to show nothing.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => '',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => self::align_options( true ),
				'selectors_dictionary' => array(
					'left'    => 'text-align: left; margin-left: 0; margin-right: auto;',
					'center'  => 'text-align: center; margin-left: auto; margin-right: auto;',
					'right'   => 'text-align: right; margin-left: auto; margin-right: 0;',
					'justify' => 'text-align: justify;',
				),
				'selectors'            => array( '{{WRAPPER}} .lgaep-archive-description' => '{{VALUE}}' ),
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
				'selector' => '{{WRAPPER}} .lgaep-archive-description',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-description' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-description a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Maximum width', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'ch', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 200,
						'max' => 1400,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-archive-description' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = '';
		if ( is_search() ) {
			global $wp_query;
			$text = (string) $s['search_text'];
			if ( '' !== $text ) {
				$html = '<p>' . esc_html( false !== strpos( $text, '%d' ) ? str_replace( '%d', number_format_i18n( (int) $wp_query->found_posts ), $text ) : $text ) . '</p>';
			}
		} elseif ( is_author() ) {
			$u = get_queried_object();
			if ( $u instanceof WP_User ) {
				$bio  = (string) get_the_author_meta( 'description', $u->ID );
				$html = '' !== trim( $bio ) ? wpautop( $bio ) : '';
			}
		} elseif ( is_archive() ) {
			$html = (string) get_the_archive_description();
		} elseif ( is_home() && get_option( 'page_for_posts' ) ) {
			$html = (string) get_post_field( 'post_excerpt', (int) get_option( 'page_for_posts' ) );
			$html = '' !== $html ? wpautop( $html ) : '';
		}
		if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
			$html = '';
			if ( '' !== (string) $s['empty_text'] ) {
				$html = wpautop( esc_html( $s['empty_text'] ) );
			} elseif ( $this->designing() ) {
				$html = '<p>' . esc_html__( 'The category, tag or author description shows here. Add it under Posts › Categories, or on the user’s profile.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			}
		}
		if ( '' === $html ) {
			return;
		}
		echo '<div class="lgaep-archive-description">' . wp_kses_post( $html ) . '</div>';
	}
}
