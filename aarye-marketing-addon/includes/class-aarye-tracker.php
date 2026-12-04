<?php
/**
 * Loads the visitor tracker and reads what it remembered when a form is submitted.
 *
 * @package AaryeMarketingAddon
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tracker.
 */
class AARYE_Tracker {

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 1 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'no_delay' ), 10, 2 );
		add_filter( 'wp_inline_script_attributes', array( __CLASS__, 'no_delay_inline' ) );
		add_filter( 'rocket_delay_js_exclusions', array( __CLASS__, 'exclude' ) );
		add_filter( 'rocket_exclude_defer_js', array( __CLASS__, 'exclude' ) );
	}

	/**
	 * Speed plugins that hold scripts back until the visitor moves the mouse (WP Rocket, LiteSpeed Cache,
	 * Cloudflare Rocket Loader) can keep the tracker from seeing the ad's address before a quick visitor
	 * sends the form. The tracker is tiny: ask them to load it normally.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Handle.
	 * @return string
	 */
	public static function no_delay( $tag, $handle ) {
		if ( 'aarye-tracker' !== $handle || false !== strpos( $tag, 'nowprocket' ) ) {
			return $tag;
		}
		return str_replace( '<script ', '<script data-no-optimize="1" data-no-defer="1" data-cfasync="false" nowprocket ', $tag );
	}

	/**
	 * The same for the tracker's settings (inline script).
	 *
	 * @param array $attributes Attributes.
	 * @return array
	 */
	public static function no_delay_inline( $attributes ) {
		if ( isset( $attributes['id'] ) && 0 === strpos( (string) $attributes['id'], 'aarye-tracker-js-' ) ) {
			$attributes['data-no-optimize'] = '1';
			$attributes['data-no-defer']    = '1';
			$attributes['data-cfasync']     = 'false';
		}
		return $attributes;
	}

	/**
	 * WP Rocket: never delay or defer the tracker.
	 *
	 * @param array $list Excluded scripts.
	 * @return array
	 */
	public static function exclude( $list ) {
		$list   = is_array( $list ) ? $list : array();
		$list[] = 'aarye-marketing-addon/assets/js/tracker.js';
		$list[] = 'aaryeTrack';
		return $list;
	}

	/**
	 * The visit, read from the form submission itself, for when the tracker's cookie is missing (cookies
	 * blocked, consent not given, the tracker held back by a speed plugin, or an in-app browser that
	 * drops cookies). The address of the page the form was sent from still carries the ad's tags
	 * (fbclid, gclid, utm_…). Nothing is stored in the visitor's browser.
	 *
	 * @return array|null Touch, like the tracker's, or null.
	 */
	public static function from_request() {
		$candidates = array();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Read while the form plugin handles its own submission.
		foreach ( array( 'aarye_page', 'referrer', 'page_url', 'current_url' ) as $key ) {
			if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
				$candidates[] = esc_url_raw( wp_unslash( $_POST[ $key ] ) );
			}
		}
		// phpcs:enable
		if ( isset( $_SERVER['HTTP_REFERER'] ) ) {
			$candidates[] = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
		}
		$url = '';
		foreach ( $candidates as $c ) {
			if ( '' === $c || ! AARYE_Sources::is_own( $c ) || false !== strpos( $c, '/wp-admin/' ) || false !== strpos( $c, '/wp-json/' ) ) {
				continue;
			}
			if ( '' === $url ) {
				$url = $c;
			}
			if ( false !== strpos( $c, '?' ) ) {
				$url = $c;
				break;
			}
		}
		if ( '' === $url ) {
			return null;
		}
		$query  = (string) wp_parse_url( $url, PHP_URL_QUERY );
		$args   = array();
		$params = array();
		wp_parse_str( $query, $args );
		$keys = AARYE_Sources::click_params();
		foreach ( $args as $key => $value ) {
			$k = strtolower( (string) $key );
			if ( is_scalar( $value ) && ( 0 === strpos( $k, 'utm_' ) || in_array( $k, $keys, true ) ) ) {
				$params[ sanitize_key( $k ) ] = mb_substr( sanitize_text_field( (string) $value ), 0, 200 );
			}
		}
		return array(
			'time'    => time(),
			'url'     => $url,
			'ref'     => '',
			'params'  => $params,
			'request' => true,
		);
	}

	/**
	 * Fill in the visit from the submission when the cookie has no source, or when the page the form
	 * was sent from carries ad tags the cookie never saw.
	 *
	 * @param array $visit What read() returned.
	 * @return array
	 */
	public static function complete( $visit ) {
		$req = self::from_request();
		if ( ! $req ) {
			return $visit;
		}
		$last = $visit['last'] ? $visit['last'] : $visit['first'];
		if ( ! $last ) {
			$visit['first']  = $req;
			$visit['last']   = $req;
			$visit['visits'] = max( 1, (int) $visit['visits'] );
		} elseif ( $req['params'] && empty( $last['params'] ) ) {
			$visit['last'] = $req;
		} else {
			return $visit;
		}
		if ( '' === $visit['page'] ) {
			$visit['page'] = $req['url'];
		}
		if ( empty( $visit['journey'] ) ) {
			$p     = $req['params'];
			$from  = isset( $p['utm_source'] ) ? 'utm:' . mb_substr( $p['utm_source'], 0, 30 ) : ( isset( $p['gclid'] ) ? 'gclid' : ( isset( $p['fbclid'] ) ? 'fbclid' : '-' ) );
			$parts = wp_parse_url( $req['url'] );
			$query = trim( (string) preg_replace( '/(^|&)(fbclid|gclid|gbraid|wbraid|msclkid|ttclid)=[^&]*/', '', isset( $parts['query'] ) ? $parts['query'] : '' ), '&' );
			$path  = ( isset( $parts['path'] ) ? $parts['path'] : '/' ) . ( '' !== $query ? '?' . $query : '' );
			$visit['journey'] = array(
				array(
					'path'    => mb_substr( $path, 0, 120 ),
					'time'    => time(),
					'seconds' => 0,
					'from'    => $from,
				),
			);
		}
		return $visit;
	}

	/**
	 * Add the tracker to every front-end page.
	 */
	public static function enqueue() {
		wp_enqueue_script(
			'aarye-tracker',
			AARYE_URL . 'assets/js/tracker.js',
			array(),
			aarye_asset_version( 'assets/js/tracker.js' ),
			array(
				'in_footer' => false,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script(
			'aarye-tracker',
			'window.aaryeTrack=' . wp_json_encode(
				array(
					'params'  => AARYE_Sources::click_params(),
					'days'    => (int) AARYE_Settings::get( 'cookie_days' ),
					'consent' => AARYE_Settings::on( 'wait_for_consent' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Clean one remembered visit from the cookie.
	 *
	 * @param mixed $touch Raw value.
	 * @return array|null
	 */
	private static function clean_touch( $touch ) {
		if ( ! is_array( $touch ) ) {
			return null;
		}
		$params = array();
		if ( isset( $touch['p'] ) && is_array( $touch['p'] ) ) {
			foreach ( array_slice( $touch['p'], 0, 40, true ) as $key => $value ) {
				$key = sanitize_key( $key );
				if ( '' !== $key && is_scalar( $value ) ) {
					$params[ $key ] = mb_substr( sanitize_text_field( (string) $value ), 0, 200 );
				}
			}
		}
		$path = isset( $touch['u'] ) ? (string) $touch['u'] : '';
		return array(
			'time'   => isset( $touch['t'] ) ? absint( $touch['t'] ) : 0,
			'url'    => '' !== $path && '/' === $path[0] ? esc_url_raw( home_url( $path ) ) : '',
			'ref'    => isset( $touch['r'] ) ? esc_url_raw( (string) $touch['r'] ) : '',
			'params' => $params,
		);
	}

	/**
	 * What the tracker remembered about the current visitor.
	 *
	 * @return array{first: array|null, last: array|null, visits: int, page: string, lang: string, extra: array, journey: array, visitor: string}
	 */
	public static function read() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, every field is cleaned below.
		$raw  = isset( $_COOKIE['aarye_attr'] ) ? wp_unslash( $_COOKIE['aarye_attr'] ) : '';
		$data = json_decode( (string) $raw, true );
		$data = is_array( $data ) ? $data : array();
		$page = isset( $data['pg'] ) ? (string) $data['pg'] : '';
		return array(
			'first'   => self::clean_touch( isset( $data['f'] ) ? $data['f'] : null ),
			'last'    => self::clean_touch( isset( $data['l'] ) ? $data['l'] : null ),
			'visits'  => isset( $data['n'] ) ? absint( $data['n'] ) : 0,
			'page'    => '' !== $page && '/' === $page[0] ? esc_url_raw( home_url( $page ) ) : '',
			'lang'    => isset( $data['lg'] ) ? sanitize_text_field( (string) $data['lg'] ) : '',
			'extra'   => array(
				'pv' => isset( $data['pv'] ) ? absint( $data['pv'] ) : null,
				'pt' => isset( $data['pt'] ) ? absint( $data['pt'] ) : 0,
				'ia' => isset( $data['ia'] ) ? absint( $data['ia'] ) : null,
				'wd' => isset( $data['wd'] ) ? absint( $data['wd'] ) : null,
				'tz' => isset( $data['tz'] ) ? sanitize_text_field( (string) $data['tz'] ) : '',
				'sc' => isset( $data['sc'] ) ? sanitize_text_field( (string) $data['sc'] ) : '',
			),
			'journey' => self::journey(),
			'visitor' => isset( $_COOKIE['aarye_vid'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( sanitize_text_field( wp_unslash( $_COOKIE['aarye_vid'] ) ) ) ) : '',
		);
	}

	/**
	 * The pages the visitor opened, oldest first (from the tracker's journey cookie).
	 *
	 * @return array<int, array{path: string, time: int, seconds: int, from: string}>
	 */
	public static function journey() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, every field is cleaned below.
		$raw  = isset( $_COOKIE['aarye_j'] ) ? wp_unslash( $_COOKIE['aarye_j'] ) : '';
		$list = json_decode( (string) $raw, true );
		$out  = array();
		$now  = time();
		foreach ( is_array( $list ) ? array_slice( $list, -15 ) : array() as $step ) {
			if ( ! is_array( $step ) || ! isset( $step[0], $step[1] ) ) {
				continue;
			}
			$path = (string) $step[0];
			$time = absint( $step[1] );
			if ( '' === $path || '/' !== $path[0] || ! $time || $time > $now + 60 ) {
				continue;
			}
			$out[] = array(
				'path'    => mb_substr( sanitize_text_field( $path ), 0, 120 ),
				'time'    => $time,
				'seconds' => isset( $step[2] ) ? min( 86400, absint( $step[2] ) ) : 0,
				'from'    => isset( $step[3] ) ? mb_substr( sanitize_text_field( (string) $step[3] ), 0, 90 ) : '',
			);
		}
		return $out;
	}

	/**
	 * Language of the submission: the multilingual plugin's current language, else the page's.
	 *
	 * @param string $page_lang Language the tracker saw on the page (html lang).
	 * @return string e.g. "en", "ar", "fr".
	 */
	public static function language( $page_lang = '' ) {
		$lang = '';
		if ( has_filter( 'wpml_current_language' ) ) {
			$lang = (string) apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
		}
		if ( '' === $lang && function_exists( 'pll_current_language' ) ) {
			$lang = (string) pll_current_language(); // Polylang.
		}
		if ( '' === $lang && ! empty( $GLOBALS['TRP_LANGUAGE'] ) ) {
			$lang = (string) $GLOBALS['TRP_LANGUAGE']; // TranslatePress.
		}
		if ( '' === $lang && function_exists( 'weglot_get_current_language' ) ) {
			$lang = (string) weglot_get_current_language(); // Weglot.
		}
		if ( '' === $lang ) {
			$lang = '' !== $page_lang ? $page_lang : get_locale();
		}
		$lang = strtolower( str_replace( '_', '-', $lang ) );
		return substr( preg_replace( '/[^a-z0-9-]/', '', $lang ), 0, 12 );
	}

	/**
	 * Device type from the browser's user agent.
	 *
	 * @param string $ua User agent.
	 * @return string mobile, tablet or desktop.
	 */
	public static function device( $ua ) {
		$ua = strtolower( $ua );
		if ( preg_match( '/ipad|tablet|kindle|silk|(android(?!.*mobile))/', $ua ) ) {
			return 'tablet';
		}
		if ( preg_match( '/mobi|iphone|ipod|android|blackberry|opera mini|iemobile/', $ua ) ) {
			return 'mobile';
		}
		return 'desktop';
	}

	/**
	 * Browser name from the user agent.
	 *
	 * @param string $ua User agent.
	 * @return string
	 */
	public static function browser( $ua ) {
		$map = array(
			'Edg/'      => 'Edge',
			'OPR/'      => 'Opera',
			'SamsungB'  => 'Samsung Internet',
			'Firefox/'  => 'Firefox',
			'CriOS'     => 'Chrome',
			'Chrome/'   => 'Chrome',
			'FBAN'      => 'Facebook app',
			'FBAV'      => 'Facebook app',
			'Instagram' => 'Instagram app',
			'Safari/'   => 'Safari',
		);
		foreach ( $map as $needle => $name ) {
			if ( false !== stripos( $ua, $needle ) ) {
				return $name;
			}
		}
		return '' !== $ua ? __( 'Other', 'aarye-marketing-addon' ) : '';
	}

	/**
	 * Whether the request looks like a bot (crawler, script) rather than a person.
	 *
	 * @param string $ua User agent.
	 * @return bool
	 */
	public static function is_bot( $ua ) {
		if ( '' === trim( $ua ) ) {
			return true;
		}
		return (bool) preg_match( '/bot|crawl|spider|slurp|curl|wget|python|java\/|go-http|headless|phantom|httpclient|axios|okhttp|scrapy/i', $ua );
	}
}
