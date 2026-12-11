<?php
/**
 * Marketing helper (always on): checks Protected Content passwords on the server.
 *
 * The password lives only in the widget settings (never in the page). A correct password sets a cookie
 * holding a keyed hash of the page, the widget and the password, so changing the password locks it again.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Marketing helper.
 */
class LGAEP_Marketing_Core {

	const WIDGET = 'lgae-protected-content';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'unlock' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'no_cache' ), 2 );
	}

	/**
	 * Cookie name for one widget.
	 *
	 * @param string $el Widget element ID.
	 * @return string
	 */
	public static function cookie_name( $el ) {
		return 'lgaep_pc_' . preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $el ) );
	}

	/**
	 * Expected cookie value.
	 *
	 * @param int    $post_id  Document ID.
	 * @param string $el       Widget element ID.
	 * @param string $password Password set on the widget.
	 * @return string
	 */
	public static function token( $post_id, $el, $password ) {
		return hash_hmac( 'sha256', (int) $post_id . '|' . $el . '|' . $password, wp_salt( 'auth' ) );
	}

	/**
	 * Whether the visitor unlocked a widget.
	 *
	 * @param int    $post_id  Document ID.
	 * @param string $el       Widget element ID.
	 * @param string $password Password.
	 * @return bool
	 */
	public static function is_unlocked( $post_id, $el, $password ) {
		if ( '' === (string) $password ) {
			return false;
		}
		$name = self::cookie_name( $el );
		$have = isset( $_COOKIE[ $name ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) : '';
		return '' !== $have && hash_equals( self::token( $post_id, $el, $password ), $have );
	}

	/**
	 * Find an element by ID in Elementor data.
	 *
	 * @param array  $elements Elements.
	 * @param string $id       Element ID.
	 * @return array|null
	 */
	public static function find( $elements, $id ) {
		foreach ( (array) $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( isset( $el['id'] ) && (string) $el['id'] === $id ) {
				return $el;
			}
			if ( ! empty( $el['elements'] ) ) {
				$found = self::find( $el['elements'], $id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * Handle the password form.
	 */
	public static function unlock() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Public password form: the password is the secret, and a nonce would expire on cached pages.
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_POST['lgaep_pc_el'] ) || ! isset( $_POST['lgaep_pc_doc'], $_POST['lgaep_pc_password'] ) ) {
			return;
		}
		$el    = preg_replace( '/[^a-z0-9]/', '', strtolower( sanitize_text_field( wp_unslash( $_POST['lgaep_pc_el'] ) ) ) );
		$doc   = absint( $_POST['lgaep_pc_doc'] );
		$given = (string) wp_unslash( $_POST['lgaep_pc_password'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared as-is with hash_equals(), never stored or printed.
		$back  = isset( $_POST['lgaep_pc_back'] ) ? esc_url_raw( wp_unslash( $_POST['lgaep_pc_back'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$back = remove_query_arg( 'lgaep_pc_error', wp_validate_redirect( $back, home_url( '/' ) ) );
		if ( '' === $el || ! $doc ) {
			return;
		}
		$s = self::settings( $doc, $el );
		if ( ! $s || 'password' !== ( isset( $s['mode'] ) ? $s['mode'] : 'password' ) ) {
			return;
		}
		$password = isset( $s['password'] ) ? (string) $s['password'] : '';

		// Slow down guessing: 10 wrong tries per 15 minutes per visitor and widget.
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'lgaep_pc_' . substr( md5( $ip . '|' . $doc . '|' . $el ), 0, 20 );
		$tries = (int) get_transient( $key );
		if ( $tries >= 10 ) {
			wp_safe_redirect( add_query_arg( 'lgaep_pc_error', $el . '-wait', $back ) . '#lgaep-pc-' . $el );
			exit;
		}

		if ( '' !== $password && hash_equals( $password, $given ) ) {
			delete_transient( $key );
			$days   = isset( $s['remember'] ) ? max( 0, min( 365, (int) $s['remember'] ) ) : 1;
			$expire = $days ? time() + $days * DAY_IN_SECONDS : 0;
			setcookie(
				self::cookie_name( $el ),
				self::token( $doc, $el, $password ),
				array(
					'expires'  => $expire,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
			wp_safe_redirect( $back . '#lgaep-pc-' . $el );
			exit;
		}
		set_transient( $key, $tries + 1, 15 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'lgaep_pc_error', $el, $back ) . '#lgaep-pc-' . $el );
		exit;
	}

	/**
	 * Settings of a Protected Content widget, read from the saved Elementor data.
	 *
	 * @param int    $doc Document ID.
	 * @param string $el  Element ID.
	 * @return array|null
	 */
	public static function settings( $doc, $el ) {
		$post = get_post( $doc );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return null;
		}
		$raw  = get_post_meta( $doc, '_elementor_data', true );
		$data = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
		if ( ! is_array( $data ) ) {
			return null;
		}
		$found = self::find( $data, $el );
		if ( ! $found || ! isset( $found['widgetType'] ) || self::WIDGET !== $found['widgetType'] ) {
			return null;
		}
		return isset( $found['settings'] ) && is_array( $found['settings'] ) ? $found['settings'] : array();
	}

	/**
	 * Pages with a Protected Content widget must not be stored by page caches.
	 */
	public static function no_cache() {
		if ( ! is_singular() ) {
			return;
		}
		$raw = get_post_meta( get_queried_object_id(), '_elementor_data', true );
		if ( is_string( $raw ) && false !== strpos( $raw, '"' . self::WIDGET . '"' ) ) {
			nocache_headers();
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
		}
	}
}
