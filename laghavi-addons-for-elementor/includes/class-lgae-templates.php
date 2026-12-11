<?php
/**
 * Ready-made section templates: listed from templates/*.json and imported into Elementor's "My Templates".
 *
 * Template file: { "title": "...", "category": "Team", "widgets": ["team"], "content": [ Elementor elements ] }.
 * In "content", {{LGAE_URL}} is replaced with this plugin's URL on import.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Templates.
 */
class LGAE_Templates {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_lgae_import', array( __CLASS__, 'handle_import' ) );
	}

	/**
	 * All templates.
	 *
	 * @return array slug => title, category, widgets, file, thumb.
	 */
	public static function all() {
		$out   = array();
		$files = glob( LGAE_DIR . 'templates/*.json' );
		sort( $files );
		foreach ( (array) $files as $file ) {
			$slug = basename( $file, '.json' );
			$data = self::read( $slug );
			if ( ! $data ) {
				continue;
			}
			$thumb        = is_readable( LGAE_DIR . 'templates/' . $slug . '.png' ) ? LGAE_URL . 'templates/' . $slug . '.png' : '';
			$out[ $slug ] = array(
				'title'    => isset( $data['title'] ) ? (string) $data['title'] : $slug,
				'category' => isset( $data['category'] ) ? (string) $data['category'] : '',
				'widgets'  => isset( $data['widgets'] ) ? (array) $data['widgets'] : array(),
				'thumb'    => $thumb,
			);
		}
		return $out;
	}

	/**
	 * One template file.
	 *
	 * @param string $slug File name without .json.
	 * @return array|null
	 */
	public static function read( $slug ) {
		$slug = sanitize_file_name( $slug );
		$file = LGAE_DIR . 'templates/' . $slug . '.json';
		if ( '' === $slug || ! is_readable( $file ) ) {
			return null;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file in this plugin.
		$data = json_decode( (string) file_get_contents( $file ), true );
		return is_array( $data ) && isset( $data['content'] ) && is_array( $data['content'] ) ? $data : null;
	}

	/**
	 * Give every element a fresh 7-character id, as Elementor does.
	 *
	 * @param array $elements Elements.
	 * @return array
	 */
	private static function fresh_ids( $elements ) {
		foreach ( $elements as $i => $el ) {
			$elements[ $i ]['id'] = substr( md5( wp_generate_password( 12, false ) . $i ), 0, 7 );
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$elements[ $i ]['elements'] = self::fresh_ids( $el['elements'] );
			}
		}
		return $elements;
	}

	/**
	 * Create an Elementor library entry from a template.
	 *
	 * @param string $slug Template.
	 * @return int|WP_Error Post ID.
	 */
	public static function import( $slug ) {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return new WP_Error( 'lgae_no_elementor', __( 'Elementor is not active.', 'laghavi-addons-for-elementor' ) );
		}
		$data = self::read( $slug );
		if ( ! $data ) {
			return new WP_Error( 'lgae_no_template', __( 'Template not found.', 'laghavi-addons-for-elementor' ) );
		}
		$json = wp_json_encode( self::fresh_ids( $data['content'] ) );
		$json = str_replace( '{{LGAE_URL}}', str_replace( '/', '\/', untrailingslashit( LGAE_URL ) ), $json );
		$id   = wp_insert_post(
			array(
				'post_type'   => 'elementor_library',
				'post_status' => 'publish',
				'post_title'  => $data['title'],
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'section' );
		update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '' );
		update_post_meta( $id, '_elementor_data', wp_slash( $json ) );
		update_post_meta( $id, '_lgae_template', sanitize_key( $slug ) );
		wp_set_object_terms( $id, 'section', 'elementor_library_type' );
		return $id;
	}

	/**
	 * Import button on the Templates screen.
	 */
	public static function handle_import() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'laghavi-addons-for-elementor' ) );
		}
		check_admin_referer( 'lgae_import' );
		$slug = isset( $_POST['template'] ) ? sanitize_file_name( wp_unslash( $_POST['template'] ) ) : '';
		$id   = self::import( $slug );
		$args = array( 'page' => 'lgae-templates' );
		if ( is_wp_error( $id ) ) {
			$args['lgae_error'] = $id->get_error_code();
		} else {
			$args['lgae_imported'] = $id;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}
}
