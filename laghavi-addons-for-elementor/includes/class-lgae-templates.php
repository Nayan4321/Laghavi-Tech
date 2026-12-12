<?php
/**
 * Ready-made section templates (templates/*.json), inserted from the Laghavi library in the Elementor editor.
 * Preview pictures: templates/thumbs/<slug>.jpg.
 *
 * Template file: { "title": "...", "category": "Team", "widgets": ["team"], "content": [ Elementor elements ] }.
 * In "content", {{LGAE_URL}} is replaced with this plugin's URL when read (add-ons use their own token).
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
		add_action( 'wp_ajax_lgae_library_template', array( __CLASS__, 'ajax_template' ) );
	}

	/**
	 * Folders that hold templates: this plugin's, plus any an add-on adds.
	 *
	 * @return array List of dir, url, token (the placeholder replaced with url in the content).
	 */
	public static function sources() {
		$out = array(
			array(
				'dir'   => LGAE_DIR . 'templates/',
				'url'   => LGAE_URL,
				'token' => '{{LGAE_URL}}',
			),
		);
		return (array) apply_filters( 'lgae_template_sources', $out );
	}

	/**
	 * All templates.
	 *
	 * @return array slug => title, category, widgets, thumb, pro.
	 */
	public static function all() {
		$out = array();
		foreach ( self::sources() as $src ) {
			$files = glob( trailingslashit( $src['dir'] ) . '*.json' );
			sort( $files );
			foreach ( (array) $files as $file ) {
				$slug = basename( $file, '.json' );
				$data = self::read( $slug );
				if ( ! $data || isset( $out[ $slug ] ) ) {
					continue;
				}
				$jpg          = trailingslashit( $src['dir'] ) . 'thumbs/' . $slug . '.jpg';
				$out[ $slug ] = array(
					'title'    => isset( $data['title'] ) ? (string) $data['title'] : $slug,
					'category' => isset( $data['category'] ) ? (string) $data['category'] : '',
					'widgets'  => isset( $data['widgets'] ) ? (array) $data['widgets'] : array(),
					'thumb'    => is_readable( $jpg ) ? trailingslashit( $src['url'] ) . 'templates/thumbs/' . $slug . '.jpg' : '',
					'pro'      => ! empty( $src['pro'] ),
				);
			}
		}
		return $out;
	}

	/**
	 * One template file, with its placeholders already replaced.
	 *
	 * @param string $slug File name without .json.
	 * @return array|null
	 */
	public static function read( $slug ) {
		$slug = sanitize_file_name( $slug );
		if ( '' === $slug ) {
			return null;
		}
		foreach ( self::sources() as $src ) {
			$file = trailingslashit( $src['dir'] ) . $slug . '.json';
			if ( ! is_readable( $file ) ) {
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file shipped with the plugin.
			$raw  = (string) file_get_contents( $file );
			$raw  = str_replace( $src['token'], str_replace( '/', '\\/', untrailingslashit( $src['url'] ) ), $raw );
			$data = json_decode( $raw, true );
			return is_array( $data ) && isset( $data['content'] ) && is_array( $data['content'] ) ? $data : null;
		}
		return null;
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
	 * Editor library: send one template's elements (fresh ids) to the editor, which inserts them on the page.
	 */
	public static function ajax_template() {
		check_ajax_referer( 'lgae_library', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'laghavi-addons-for-elementor' ) ), 403 );
		}
		$slug = isset( $_POST['template'] ) ? sanitize_file_name( wp_unslash( $_POST['template'] ) ) : '';
		$all  = self::all();
		$data = isset( $all[ $slug ] ) ? self::read( $slug ) : null;
		if ( ! $data ) {
			wp_send_json_error( array( 'message' => __( 'Template not found.', 'laghavi-addons-for-elementor' ) ), 404 );
		}
		wp_send_json_success(
			array(
				'title'   => $data['title'],
				'content' => self::fresh_ids( $data['content'] ),
			)
		);
	}
}
