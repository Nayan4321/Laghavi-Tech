<?php
/**
 * Theme Builder: Elementor document type for theme templates.
 *
 * While the editor (or the template's own preview page) renders the template, the WordPress query is
 * switched to a sample post, term or search, so post and archive widgets show real content.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Theme template document.
 */
class LGAEP_TB_Document extends \Elementor\Core\DocumentTypes\Post {

	/**
	 * Properties.
	 *
	 * @return array
	 */
	public static function get_properties() {
		$p                              = parent::get_properties();
		$p['cpt']                       = array( LGAEP_Theme_Builder::POST_TYPE );
		$p['support_kit']               = true;
		$p['support_wp_page_templates'] = false;
		$p['show_in_finder']            = false;
		$p['show_on_admin_bar']         = false;
		return $p;
	}

	/**
	 * Type.
	 *
	 * @return string
	 */
	public static function get_type() {
		return LGAEP_Theme_Builder::DOC_TYPE;
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public static function get_title() {
		return __( 'Theme template', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Plural title.
	 *
	 * @return string
	 */
	public static function get_plural_title() {
		return __( 'Theme templates', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * The template is shown inside other pages, so its page styles hang on its own wrapper, not on the body.
	 *
	 * @return string
	 */
	public function get_css_wrapper_selector() {
		return '.elementor-' . $this->get_main_id();
	}

	/**
	 * Should the query be switched to the sample now? Only in the editor, its AJAX renders and the template's own page.
	 *
	 * @return bool
	 */
	private function previewing() {
		if ( ! $this->post ) {
			return false;
		}
		if ( is_singular( LGAEP_Theme_Builder::POST_TYPE ) ) {
			return (int) get_queried_object_id() === (int) $this->get_main_id();
		}
		return is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	/**
	 * Editor data, rendered with the sample.
	 *
	 * @param array|null $data              Elements.
	 * @param bool       $with_html_content With the rendered HTML.
	 * @return array
	 */
	public function get_elements_raw_data( $data = null, $with_html_content = false ) {
		if ( ! $this->previewing() ) {
			return parent::get_elements_raw_data( $data, $with_html_content );
		}
		LGAEP_Theme_Builder::switch_to_preview( $this->get_main_id() );
		try {
			$out = parent::get_elements_raw_data( $data, $with_html_content );
		} finally {
			LGAEP_Theme_Builder::restore_preview();
		}
		return $out;
	}

	/**
	 * One widget re-rendered in the editor, with the sample.
	 *
	 * @param array $data Widget data.
	 * @return string
	 */
	public function render_element( $data ) {
		LGAEP_Theme_Builder::switch_to_preview( $this->get_main_id() );
		try {
			$out = parent::render_element( $data );
		} finally {
			LGAEP_Theme_Builder::restore_preview();
		}
		return $out;
	}

	/**
	 * The template's own page (outside the editor) shows it with the sample too.
	 *
	 * @param array|null $elements_data Elements.
	 */
	public function print_elements_with_wrapper( $elements_data = null ) {
		$switch = is_singular( LGAEP_Theme_Builder::POST_TYPE ) && (int) get_queried_object_id() === (int) $this->get_main_id();
		if ( $switch ) {
			LGAEP_Theme_Builder::switch_to_preview( $this->get_main_id() );
		}
		try {
			parent::print_elements_with_wrapper( $elements_data );
		} finally {
			if ( $switch ) {
				LGAEP_Theme_Builder::restore_preview();
			}
		}
	}

	/**
	 * Controls: the usual page settings plus "Preview with".
	 */
	protected function register_controls() {
		parent::register_controls();

		$type    = LGAEP_TB_Conditions::meta( $this->post ? $this->get_main_id() : 0 );
		$groups  = array(
			array(
				'label'   => __( 'Automatic', 'laghavi-addons-pro-for-elementor' ),
				'options' => array( '' => __( 'Newest that fits the conditions', 'laghavi-addons-pro-for-elementor' ) ),
			),
		);
		$choices = LGAEP_TB_Admin::preview_choices( $type['type'] );
		foreach ( $choices as $label => $options ) {
			$groups[] = array(
				'label'   => $label,
				'options' => $options,
			);
		}

		$this->start_controls_section(
			'lgaep_preview_section',
			array(
				'label' => __( 'Preview with', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);
		$this->add_control(
			'lgaep_preview',
			array(
				'label'       => __( 'Show this content while editing', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => $type['preview'],
				'groups'      => $groups,
				'label_block' => true,
				'description' => __( 'Theme widgets show this post, term or search while you design. Save, then reload the editor to see it.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();
	}
}
