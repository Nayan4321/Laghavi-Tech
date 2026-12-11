<?php
/**
 * Which widgets and extensions are on.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class LGAE_Settings {

	const OPTION = 'lgae_settings';

	/**
	 * Stored values.
	 *
	 * @return array widgets, extensions (key => 0|1; missing keys are on).
	 */
	public static function all() {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		return wp_parse_args(
			$s,
			array(
				'widgets'    => array(),
				'extensions' => array(),
			)
		);
	}

	/**
	 * Is a widget on? New widgets are on until turned off.
	 *
	 * @param string $key Widget key.
	 * @return bool
	 */
	public static function widget_on( $key ) {
		$s = self::all();
		return ! isset( $s['widgets'][ $key ] ) || ! empty( $s['widgets'][ $key ] );
	}

	/**
	 * Is an extension on?
	 *
	 * @param string $key Extension key.
	 * @return bool
	 */
	public static function extension_on( $key ) {
		$ext = LGAE_Registry::extensions();
		if ( ! empty( $ext[ $key ]['always'] ) ) {
			return true;
		}
		$s = self::all();
		return ! isset( $s['extensions'][ $key ] ) || ! empty( $s['extensions'][ $key ] );
	}

	/**
	 * Save from the settings form.
	 *
	 * @param array $posted_widgets    Keys that are ticked.
	 * @param array $posted_extensions Keys that are ticked.
	 */
	public static function save( $posted_widgets, $posted_extensions ) {
		$out = array(
			'widgets'    => array(),
			'extensions' => array(),
		);
		foreach ( array_keys( LGAE_Registry::widgets() ) as $k ) {
			$out['widgets'][ $k ] = in_array( $k, $posted_widgets, true ) ? 1 : 0;
		}
		foreach ( array_keys( LGAE_Registry::extensions() ) as $k ) {
			$out['extensions'][ $k ] = in_array( $k, $posted_extensions, true ) ? 1 : 0;
		}
		update_option( self::OPTION, $out );
	}
}
