<?php
/**
 * Settings.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings store.
 */
class Parichaya_Settings {

	const OPTION = 'parichaya_settings';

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
	 * Forget the cache.
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Defaults. Texts are empty here; the front end falls back to the translated defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'         => 1,
			'title'           => '',
			'message'         => '',
			'allow_label'     => '',
			'deny_label'      => '',
			'show_deny'       => 1,
			'thanks'          => '',
			'position'        => 'bottom-left',
			'accent'          => '#2563eb',
			'background'      => '#ffffff',
			'text_color'      => '#1f2937',
			'radius'          => 14,
			'delay'           => 3,
			'reask_days'      => 30,
			'src_account'     => 1,
			'src_woocommerce' => 1,
			'src_comment'     => 1,
			'src_email_link'  => 1,
			'src_google'      => 1,
			'email_param'     => 'email',
			'name_param'      => 'name',
			'first_param'     => 'first_name',
			'last_param'      => 'last_name',
			'phone_param'     => 'phone',
			'store_phone'     => 1,
			'store_company'   => 1,
			'store_ip'        => 1,
			'store_location'  => 1,
			'ip_header'       => '',
			'maxmind_account' => '',
			'maxmind_key'     => '',
			'src_microsoft'   => 1,
			'src_apple'       => 1,
			'src_yahoo'       => 1,
			'ms_client'       => '',
			'ms_secret'       => '',
			'apple_client'    => '',
			'apple_team'      => '',
			'apple_key_id'    => '',
			'apple_p8'        => '',
			'yahoo_client'    => '',
			'yahoo_secret'    => '',
			'sync_return'     => 1,
			'google_client'   => '',
			'create_accounts' => 0,
			'respect_gpc'     => 1,
			'exclude'         => '',
			'privacy_link'    => 1,
			'retention_days'  => 0,
			'delete_data'     => 0,
		);
	}

	/**
	 * Settings that hold secrets: never printed back into a page, kept when posted empty.
	 *
	 * @return string[]
	 */
	public static function secret_keys() {
		return array( 'maxmind_key', 'ms_secret', 'apple_p8', 'yahoo_secret' );
	}

	/**
	 * Names of the accounts visitors can share through, as "Google, Microsoft or Apple".
	 *
	 * @return string
	 */
	public static function account_names() {
		$names = array();
		if ( Parichaya_Google::ready() ) {
			$names[] = 'Google';
		}
		foreach ( Parichaya_Oauth::ready_providers() as $p ) {
			$names[] = Parichaya_Oauth::label( $p );
		}
		if ( ! $names ) {
			$names[] = 'Google';
		}
		if ( 1 === count( $names ) ) {
			return $names[0];
		}
		$last = array_pop( $names );
		/* translators: 1: list like "Google, Microsoft", 2: last name like "Apple". */
		return sprintf( __( '%1$s or %2$s', 'parichaya' ), implode( ', ', $names ), $last );
	}

	/**
	 * Translated default texts.
	 *
	 * @return array
	 */
	public static function default_texts() {
		return array(
			/* translators: %s: site name. */
			'title'       => sprintf( __( 'Can %s say hello?', 'parichaya' ), get_bloginfo( 'name' ) ),
			/* translators: %s: accounts, like "Google, Microsoft or Apple". */
			'message'     => sprintf( __( 'We would like to know who you are, so we know who is visiting and can stay in touch. If you allow it, we save your first and last name, email address, company website (from a work email), phone number if you already gave it to us, your IP address and your approximate location (city, region, country). We use details you already gave this website, or ask your %s account to share your name and email with us. We never ask for passwords or card details. No account is created, and you can withdraw at any time.', 'parichaya' ), self::account_names() ),
			'allow_label' => __( 'Allow', 'parichaya' ),
			'deny_label'  => __( 'Deny', 'parichaya' ),
			/* translators: %s: visitor's first name (may be empty). */
			'thanks'      => __( 'Thank you %s, nice to meet you!', 'parichaya' ),
		);
	}

	/**
	 * All settings.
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
	 * A popup text, with the translated default when empty.
	 *
	 * @param string $key title|message|allow_label|deny_label|thanks.
	 * @return string
	 */
	public static function text( $key ) {
		$v = (string) self::get( $key );
		if ( '' !== trim( $v ) ) {
			return $v;
		}
		$d = self::default_texts();
		return isset( $d[ $key ] ) ? $d[ $key ] : '';
	}

	/**
	 * Version of the consent wording, so each record shows which text the visitor saw.
	 *
	 * @return string
	 */
	public static function consent_version() {
		return substr( md5( self::text( 'title' ) . '|' . self::text( 'message' ) . '|' . self::text( 'allow_label' ) ), 0, 8 );
	}

	/**
	 * Clean posted values.
	 *
	 * @param array $in Raw.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$d   = self::defaults();
		$out = array();
		foreach ( array( 'enabled', 'src_account', 'src_woocommerce', 'src_comment', 'src_email_link', 'src_google', 'create_accounts', 'respect_gpc', 'privacy_link', 'delete_data', 'store_phone', 'store_company', 'store_ip', 'store_location', 'src_microsoft', 'src_apple', 'src_yahoo', 'sync_return', 'show_deny' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		foreach ( array( 'title', 'allow_label', 'deny_label', 'thanks' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
		}
		$out['message']  = isset( $in['message'] ) ? sanitize_textarea_field( $in['message'] ) : '';
		$pos             = isset( $in['position'] ) ? sanitize_key( $in['position'] ) : '';
		$out['position'] = in_array( $pos, array( 'bottom-left', 'bottom-right', 'center', 'bottom-bar' ), true ) ? $pos : $d['position'];
		foreach ( array( 'accent', 'background', 'text_color' ) as $k ) {
			$c         = isset( $in[ $k ] ) ? sanitize_hex_color( $in[ $k ] ) : '';
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		$out['radius']         = isset( $in['radius'] ) ? max( 0, min( 32, (int) $in['radius'] ) ) : $d['radius'];
		$out['delay']          = isset( $in['delay'] ) ? max( 0, min( 120, (int) $in['delay'] ) ) : $d['delay'];
		$out['reask_days']     = isset( $in['reask_days'] ) ? max( 1, min( 365, (int) $in['reask_days'] ) ) : $d['reask_days'];
		$out['retention_days'] = isset( $in['retention_days'] ) ? max( 0, min( 3650, (int) $in['retention_days'] ) ) : 0;
		foreach ( array( 'email_param', 'name_param', 'first_param', 'last_param', 'phone_param' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $in[ $k ] ) : '';
			$out[ $k ] = '' !== $v ? substr( $v, 0, 40 ) : $d[ $k ];
		}
		$client                 = isset( $in['google_client'] ) ? trim( sanitize_text_field( $in['google_client'] ) ) : '';
		$out['google_client']   = preg_match( '/^[A-Za-z0-9\-_.]+\.apps\.googleusercontent\.com$/', $client ) ? $client : '';
		$header                 = isset( $in['ip_header'] ) ? sanitize_key( $in['ip_header'] ) : '';
		$out['ip_header']       = in_array( $header, array( 'x-forwarded-for', 'x-real-ip' ), true ) ? $header : '';
		$out['maxmind_account'] = isset( $in['maxmind_account'] ) ? preg_replace( '/\D/', '', (string) $in['maxmind_account'] ) : '';
		$out['maxmind_key']     = isset( $in['maxmind_key'] ) ? preg_replace( '/[^A-Za-z0-9_]/', '', (string) $in['maxmind_key'] ) : '';
		foreach ( array( 'ms_client', 'ms_secret', 'apple_client', 'apple_team', 'apple_key_id', 'yahoo_client', 'yahoo_secret' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? substr( preg_replace( '/[^A-Za-z0-9_.~\-]/', '', (string) $in[ $k ] ), 0, 255 ) : '';
		}
		$p8              = isset( $in['apple_p8'] ) ? trim( str_replace( "\r", '', (string) $in['apple_p8'] ) ) : '';
		$out['apple_p8'] = preg_match( '/^-----BEGIN PRIVATE KEY-----\n[A-Za-z0-9+\/=\n]+\n-----END PRIVATE KEY-----$/', $p8 ) ? $p8 : '';
		$ids             = isset( $in['exclude'] ) ? array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $in['exclude'] ) ) ) : array();
		$out['exclude']  = implode( ',', array_unique( $ids ) );
		return $out;
	}

	/**
	 * Save.
	 *
	 * @param array $in Raw values.
	 */
	public static function save( $in ) {
		update_option( self::OPTION, self::sanitize( $in ), false );
		self::flush();
	}
}
