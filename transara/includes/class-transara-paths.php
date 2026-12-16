<?php
/**
 * Where WordPress's own folders and files are, worked out from WordPress itself.
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Folder and file locations.
 */
class Transara_Paths {

	/**
	 * A file WordPress has already loaded in this request, found by its name.
	 *
	 * @param string $name File name, for example "wp-settings.php".
	 * @return string Normalised path, '' when not loaded.
	 */
	private static function loaded( $name ) {
		static $found = array();
		if ( ! isset( $found[ $name ] ) ) {
			$found[ $name ] = '';
			foreach ( get_included_files() as $file ) {
				$file = wp_normalize_path( $file );
				if ( basename( $file ) === $name ) {
					$found[ $name ] = $file;
					break;
				}
			}
		}
		return $found[ $name ];
	}

	/**
	 * The WordPress folder (where wp-admin and wp-includes are): the folder of the wp-settings.php
	 * WordPress loaded for this request.
	 *
	 * @return string With a trailing slash, '' when unknown.
	 */
	public static function wordpress() {
		$settings = self::loaded( 'wp-settings.php' );
		return '' === $settings ? '' : trailingslashit( dirname( $settings ) );
	}

	/**
	 * The wp-config.php WordPress loaded for this request. WP-CLI reads that file without including
	 * it; then it is looked for where wp-load.php looks: in the WordPress folder, or one folder up when
	 * that folder is not another WordPress install.
	 *
	 * @return string '' when unknown.
	 */
	public static function wp_config() {
		$file = self::loaded( 'wp-config.php' );
		$root = self::wordpress();
		if ( '' === $file && '' !== $root ) {
			$up = trailingslashit( dirname( $root ) );
			if ( file_exists( $root . 'wp-config.php' ) ) {
				$file = $root . 'wp-config.php';
			} elseif ( file_exists( $up . 'wp-config.php' ) && ! file_exists( $up . 'wp-settings.php' ) ) {
				$file = $up . 'wp-config.php';
			}
		}
		return $file;
	}

	/**
	 * The plugins folder: the folder Transara itself is in.
	 *
	 * @return string Without a trailing slash.
	 */
	public static function plugins() {
		return untrailingslashit( wp_normalize_path( dirname( plugin_dir_path( TRANSARA_FILE ) ) ) );
	}

	/**
	 * The content folder. WordPress loads its drop-ins (advanced-cache.php) only from WP_CONTENT_DIR
	 * (see wp-settings.php), and no function returns that folder, so this is the one place it is read.
	 *
	 * @return string Without a trailing slash.
	 */
	public static function content() {
		return untrailingslashit( wp_normalize_path( WP_CONTENT_DIR ) );
	}

	/**
	 * The main site's uploads folder and its address (Transara's cache is shared by every site of a network).
	 *
	 * @return array basedir, baseurl.
	 */
	public static function uploads() {
		static $up = null;
		if ( null === $up ) {
			$switched = is_multisite() && ! is_main_site();
			if ( $switched ) {
				switch_to_blog( get_main_site_id() );
			}
			$u = wp_upload_dir( null, false );
			if ( $switched ) {
				restore_current_blog();
			}
			$up = array(
				'basedir' => untrailingslashit( wp_normalize_path( (string) $u['basedir'] ) ),
				'baseurl' => untrailingslashit( set_url_scheme( (string) $u['baseurl'] ) ),
			);
		}
		return $up;
	}
}
