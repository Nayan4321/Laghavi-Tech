<?php
/**
 * Debug log: writes to a private file in uploads/sabdah-logs/ when the Logging setting is on.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Logger.
 */
class Sabdah_Logger {

	const KEY_OPTION = 'sabdah_log_key';
	const MAX_SIZE   = 2097152; // 2 MB, then the file starts again.

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Is logging on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return class_exists( 'Sabdah_Settings' ) && (bool) Sabdah_Settings::get( 'logging' );
	}

	/**
	 * Log folder path (trailing slash).
	 *
	 * @return string
	 */
	public static function dir() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . 'sabdah-logs/';
	}

	/**
	 * Full path of the log file (random name, kept in an option).
	 *
	 * @return string
	 */
	public static function file() {
		$key = get_option( self::KEY_OPTION );
		if ( ! is_string( $key ) || ! preg_match( '/^[a-z0-9]{20,}$/', $key ) ) {
			$key = strtolower( wp_generate_password( 24, false, false ) );
			update_option( self::KEY_OPTION, $key, false );
		}
		return self::dir() . 'sabdah-' . $key . '.log';
	}

	/**
	 * Create the folder with guard files.
	 *
	 * @return bool
	 */
	private static function prepare_dir() {
		$dir = self::dir();
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		if ( ! file_exists( $dir . 'index.php' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Guard file in our own folder.
			file_put_contents( $dir . 'index.php', "<?php\n// Silence is golden.\n" );
		}
		if ( ! file_exists( $dir . '.htaccess' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Deny web access to the logs on Apache.
			file_put_contents( $dir . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\nOptions -Indexes\n" );
		}
		return true;
	}

	/**
	 * Write a line to the log.
	 *
	 * @param string $message Message.
	 * @param string $level   debug|info|warning|error.
	 */
	public static function log( $message, $level = 'debug' ) {
		if ( ! self::enabled() || ! self::prepare_dir() ) {
			return;
		}
		$file = self::file();
		if ( file_exists( $file ) && filesize( $file ) > self::MAX_SIZE ) {
			wp_delete_file( $file );
		}
		if ( ! is_scalar( $message ) ) {
			$message = wp_json_encode( $message );
		}
		$line = sprintf( "%s [%s] %s\n", gmdate( 'Y-m-d H:i:s' ), strtoupper( sanitize_key( $level ) ), str_replace( array( "\r", "\n" ), ' ', (string) $message ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Appending to our own log file.
		file_put_contents( $file, $line, FILE_APPEND | LOCK_EX );
	}

	/**
	 * Does the log file exist.
	 *
	 * @return bool
	 */
	public static function exists() {
		return file_exists( self::file() );
	}

	/**
	 * Log size in bytes.
	 *
	 * @return int
	 */
	public static function size() {
		return self::exists() ? (int) filesize( self::file() ) : 0;
	}

	/**
	 * Read the end of the log.
	 *
	 * @param int $max_bytes Bytes from the end.
	 * @return string
	 */
	public static function read( $max_bytes = 204800 ) {
		if ( ! self::exists() ) {
			return '';
		}
		$file = self::file();
		$size = filesize( $file );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Reading part of our own file.
		$h = fopen( $file, 'rb' );
		if ( ! $h ) {
			return '';
		}
		if ( $size > $max_bytes ) {
			fseek( $h, -1 * $max_bytes, SEEK_END );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Reading part of our own file.
		$out = (string) fread( $h, $max_bytes );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing our own file.
		fclose( $h );
		return $out;
	}

	/**
	 * Delete the log file.
	 */
	public static function delete() {
		if ( self::exists() ) {
			wp_delete_file( self::file() );
		}
	}
}
