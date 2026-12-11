<?php
/**
 * Saved Widget: shows a saved Elementor template (from Templates › Saved Templates) in place. Edit the template once
 * and every page that uses it changes too. Templates that would show themselves (directly or through other saved
 * widgets) are skipped, and nesting stops after a few levels.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/ext-pro-helpers.php';

use Elementor\Controls_Manager;

/**
 * Saved Widget.
 */
class LGAEP_Widget_Global_Widget extends LGAE_Widget {

	const LGAE_KEY  = 'global-widget';
	const MAX_DEPTH = 4;

	/**
	 * Templates being rendered right now (recursion guard).
	 *
	 * @var int[]
	 */
	private static $stack = array();

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-global-settings';
	}

	/**
	 * Never cache the output: it must follow changes to the saved template.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Saved templates: id => "Title (type)".
	 *
	 * @return array
	 */
	public static function templates() {
		$out   = array( '' => __( '– Choose a saved template –', 'laghavi-addons-pro-for-elementor' ) );
		$posts = get_posts(
			array(
				'post_type'        => 'elementor_library',
				'post_status'      => 'publish',
				'posts_per_page'   => 300,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small admin list, editor only.
				'meta_query'       => array(
					array(
						'key'     => '_elementor_template_type',
						'value'   => array( 'kit', 'popup', 'lgaep-popup' ),
						'compare' => 'NOT IN',
					),
				),
			)
		);
		foreach ( $posts as $p ) {
			$type            = (string) get_post_meta( $p->ID, '_elementor_template_type', true );
			$out[ $p->ID ] = sprintf( '%1$s (%2$s)', get_the_title( $p ) ? get_the_title( $p ) : '#' . $p->ID, $type ? $type : 'template' );
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_saved', array( 'label' => __( 'Saved widget', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'template_id',
			array(
				'label'       => __( 'Saved template', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || LGAEP_Ext_Pro::is_editor() ? self::templates() : array(),
				'default'     => '',
				'label_block' => true,
			)
		);
		$this->add_control(
			'saved_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Build the part once (for example a call-to-action or a contact strip), save it with "Save as template", then pick it here on any page. Changing the saved template updates every page that shows it. Edit it from Templates › Saved Templates.', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * A note for editors (never shown to visitors).
	 *
	 * @param string $text Text.
	 */
	private function note( $text ) {
		if ( ! LGAEP_Ext_Pro::is_editor() && ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		echo '<div class="lgaep-global-widget__note"><span class="lgaep-global-widget__icon" aria-hidden="true">&#9851;</span><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$id = absint( $this->get_settings_for_display( 'template_id' ) );
		if ( ! $id ) {
			$this->note( __( 'Saved Widget: choose a saved template in the panel. Its content appears here and stays in sync everywhere it is used.', 'laghavi-addons-pro-for-elementor' ) );
			return;
		}
		$post = get_post( $id );
		if ( ! $post || 'elementor_library' !== $post->post_type || ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $id ) ) ) {
			$this->note( __( 'The saved template could not be found. It may have been deleted or is not published.', 'laghavi-addons-pro-for-elementor' ) );
			return;
		}
		$doc     = \Elementor\Plugin::$instance->documents->get_current();
		$current = $doc ? (int) $doc->get_main_id() : 0;
		if ( $id === $current || in_array( $id, self::$stack, true ) || count( self::$stack ) >= self::MAX_DEPTH ) {
			$this->note( __( 'This saved template is not shown here because it would include itself.', 'laghavi-addons-pro-for-elementor' ) );
			return;
		}
		self::$stack[] = $id;
		$html          = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, LGAEP_Ext_Pro::is_editor() );
		array_pop( self::$stack );
		if ( '' === trim( (string) $html ) ) {
			$this->note( __( 'The saved template is empty.', 'laghavi-addons-pro-for-elementor' ) );
			return;
		}
		echo '<div class="lgaep-global-widget" data-template="' . esc_attr( $id ) . '">';
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's own rendered and escaped template output.
		if ( LGAEP_Ext_Pro::is_editor() ) {
			echo '<a class="lgaep-global-widget__edit" href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=elementor' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Edit saved template', 'laghavi-addons-pro-for-elementor' ) . '</a>';
		}
		echo '</div>';
	}
}
