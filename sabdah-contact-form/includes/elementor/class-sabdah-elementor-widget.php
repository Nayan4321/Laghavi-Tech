<?php
/**
 * Elementor widget "Sabdah Form". Loaded only from Sabdah_Elementor::register_widget().
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

/**
 * Widget.
 */
class Sabdah_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sabdah-form';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Sabdah Form', 'sabdah-contact-form' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'form', 'contact', 'sabdah' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return wp_style_is( 'sabdah-form', 'registered' ) ? array( 'sabdah-form' ) : array();
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'section_form',
			array(
				'label' => __( 'Form', 'sabdah-contact-form' ),
			)
		);
		$this->add_control(
			'form_id',
			array(
				'label'   => __( 'Form', 'sabdah-contact-form' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => Sabdah_Elementor::form_options(),
				'default' => '0',
			)
		);
		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Show form title', 'sabdah-contact-form' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'sabdah-contact-form' ),
				'label_off'    => __( 'Hide', 'sabdah-contact-form' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'show_description',
			array(
				'label'        => __( 'Show form description', 'sabdah-contact-form' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'sabdah-contact-form' ),
				'label_off'    => __( 'Hide', 'sabdah-contact-form' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'ajax',
			array(
				'label'        => __( 'Send without page reload (AJAX)', 'sabdah-contact-form' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'sabdah-contact-form' ),
				'label_off'    => __( 'No', 'sabdah-contact-form' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		if ( class_exists( 'Sabdah_Admin' ) && current_user_can( Sabdah_Admin::CAP ) ) {
			$this->add_control(
				'design_note',
				array(
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'Colours, fonts and sizes are set in Sabdah > Forms > Settings > Design.', 'sabdah-contact-form' ),
					'content_classes' => 'elementor-descriptor',
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s  = $this->get_settings_for_display();
		$id = isset( $s['form_id'] ) ? absint( $s['form_id'] ) : 0;
		if ( ! $id || ! function_exists( 'sabdah_get_form' ) ) {
			if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="sabdah-elementor-empty" style="padding:24px;border:1px dashed #c9c0fb;border-radius:8px;text-align:center;color:#3b2fb3;">' . esc_html__( 'Choose a Sabdah form in the widget settings.', 'sabdah-contact-form' ) . '</div>';
			}
			return;
		}
		$edit = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		if ( $edit ) {
			add_filter( 'sabdah_count_view', '__return_false' );
		}
		echo sabdah_get_form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form markup is escaped by the renderer.
			$id,
			array(
				'title'       => isset( $s['show_title'] ) && 'yes' === $s['show_title'],
				'description' => isset( $s['show_description'] ) && 'yes' === $s['show_description'],
				'ajax'        => isset( $s['ajax'] ) && 'yes' === $s['ajax'],
			)
		);
		if ( $edit ) {
			remove_filter( 'sabdah_count_view', '__return_false' );
		}
	}
}
