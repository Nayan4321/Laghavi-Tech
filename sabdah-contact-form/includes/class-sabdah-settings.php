<?php
/**
 * Global settings (one option).
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class Sabdah_Settings {

	const OPTION = 'sabdah_settings';

	/**
	 * Cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'disable_css'              => 0,
			'toolbar_menu'             => 1,
			'dashboard_widget'         => 1,
			'no_conflict'              => 0,
			'background_notifications' => 0,
			'logging'                  => 0,
			'akismet'                  => 1,
			'html5'                    => 1,
			'delete_data'              => 0,
			'default_design'           => array(),
			'date_display'             => 'site',
			'embed_anywhere'           => 1,
			'embed_sites'              => '',
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Save one setting.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 */
	public static function set( $key, $value ) {
		$all         = self::all();
		$all[ $key ] = $value;
		update_option( self::OPTION, $all, false );
		self::$cache = $all;
	}

	/**
	 * Save many settings at once.
	 *
	 * @param array $values Key => value.
	 */
	public static function set_many( $values ) {
		$all = array_merge( self::all(), (array) $values );
		update_option( self::OPTION, $all, false );
		self::$cache = $all;
	}

	/**
	 * Forget the cache.
	 */
	public static function flush() {
		self::$cache = null;
	}
}
