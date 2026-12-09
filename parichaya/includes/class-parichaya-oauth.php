<?php
/**
 * Microsoft, Apple and Yahoo: the visitor clicks "Continue with …", the provider's own window
 * asks them, and the provider sends back their name and email (OpenID Connect, code flow).
 *
 * The ID token comes straight from the provider's token endpoint over HTTPS, with our client
 * secret, so it is checked by that connection (OpenID Connect Core 3.1.3.7); issuer, audience,
 * expiry and the one-time nonce are checked as well.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Other account providers.
 */
class Parichaya_Oauth {

	const STATE_TTL = 900;
	const BIND      = 'parichaya_oauth';
	const MS_PUBLIC = '9188040d-6c67-4c5b-b112-36a304b66dad';

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Providers, in the order they are offered.
	 *
	 * @return array key => endpoints.
	 */
	public static function providers() {
		return array(
			'microsoft' => array(
				'label'     => 'Microsoft',
				'authorize' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
				'token'     => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
				'userinfo'  => 'https://graph.microsoft.com/oidc/userinfo',
				'scope'     => 'openid email profile',
			),
			'apple'     => array(
				'label'     => 'Apple',
				'authorize' => 'https://appleid.apple.com/auth/authorize',
				'token'     => 'https://appleid.apple.com/auth/token',
				'userinfo'  => '',
				'scope'     => 'name email',
			),
			'yahoo'     => array(
				'label'     => 'Yahoo',
				'authorize' => 'https://api.login.yahoo.com/oauth2/request_auth',
				'token'     => 'https://api.login.yahoo.com/oauth2/get_token',
				'userinfo'  => 'https://api.login.yahoo.com/openid/v1/userinfo',
				'scope'     => 'openid email profile',
			),
		);
	}

	/**
	 * Provider name.
	 *
	 * @param string $p Key.
	 * @return string
	 */
	public static function label( $p ) {
		$all = self::providers();
		return isset( $all[ $p ] ) ? $all[ $p ]['label'] : '';
	}

	/**
	 * Is a provider switched on and set up?
	 *
	 * @param string $p Key.
	 * @return bool
	 */
	public static function ready( $p ) {
		$s = Parichaya_Settings::all();
		switch ( $p ) {
			case 'microsoft':
				return $s['src_microsoft'] && '' !== $s['ms_client'] && '' !== $s['ms_secret'];
			case 'apple':
				return $s['src_apple'] && '' !== $s['apple_client'] && '' !== $s['apple_team'] && '' !== $s['apple_key_id'] && '' !== $s['apple_p8'] && function_exists( 'openssl_sign' );
			case 'yahoo':
				return $s['src_yahoo'] && '' !== $s['yahoo_client'] && '' !== $s['yahoo_secret'];
		}
		return false;
	}

	/**
	 * Providers ready to offer, in order.
	 *
	 * @return string[]
	 */
	public static function ready_providers() {
		return array_values( array_filter( array_keys( self::providers() ), array( __CLASS__, 'ready' ) ) );
	}

	/**
	 * Address the provider sends the visitor back to (enter it in the provider's settings).
	 *
	 * @param string $p Key.
	 * @return string
	 */
	public static function redirect_uri( $p ) {
		return rest_url( Parichaya_Rest::NS . '/oauth/' . $p );
	}

	/**
	 * Client ID.
	 *
	 * @param string $p Key.
	 * @return string
	 */
	private static function client( $p ) {
		$map = array(
			'microsoft' => 'ms_client',
			'apple'     => 'apple_client',
			'yahoo'     => 'yahoo_client',
		);
		return (string) Parichaya_Settings::get( $map[ $p ] );
	}

	/**
	 * Base64url.
	 *
	 * @param string $s Bytes.
	 * @return string
	 */
	private static function b64u( $s ) {
		return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- JWT encoding.
	}

	/**
	 * Apple's client secret: a short-lived JWT signed (ES256) with the owner's .p8 key.
	 *
	 * @return string '' on failure.
	 */
	public static function apple_secret() {
		$s   = Parichaya_Settings::all();
		$key = openssl_pkey_get_private( $s['apple_p8'] );
		if ( ! $key ) {
			return '';
		}
		$now   = time();
		$input = self::b64u(
			wp_json_encode(
				array(
					'alg' => 'ES256',
					'kid' => $s['apple_key_id'],
				)
			)
		) . '.' . self::b64u(
			wp_json_encode(
				array(
					'iss' => $s['apple_team'],
					'iat' => $now,
					'exp' => $now + 600,
					'aud' => 'https://appleid.apple.com',
					'sub' => $s['apple_client'],
				)
			)
		);
		$der   = '';
		if ( ! openssl_sign( $input, $der, $key, OPENSSL_ALGO_SHA256 ) ) {
			return '';
		}
		$raw = self::der_to_raw( $der );
		return '' === $raw ? '' : $input . '.' . self::b64u( $raw );
	}

	/**
	 * ECDSA signature from DER to the 64-byte r||s form JWTs use.
	 *
	 * @param string $der DER.
	 * @return string
	 */
	public static function der_to_raw( $der ) {
		$pos = 2;
		if ( strlen( $der ) < 8 || "\x30" !== $der[0] ) {
			return '';
		}
		if ( ord( $der[1] ) & 0x80 ) {
			$pos += ord( $der[1] ) & 0x7f;
		}
		$out = '';
		for ( $i = 0; $i < 2; $i++ ) {
			if ( "\x02" !== $der[ $pos ] ) {
				return '';
			}
			$len  = ord( $der[ $pos + 1 ] );
			$int  = ltrim( substr( $der, $pos + 2, $len ), "\x00" );
			$out .= str_pad( $int, 32, "\x00", STR_PAD_LEFT );
			$pos += 2 + $len;
		}
		return 64 === strlen( $out ) ? $out : '';
	}

	/**
	 * Start: remember the request and send the visitor's window to the provider.
	 *
	 * @param string $p    Provider.
	 * @param string $page Page they were on.
	 * @param string $mode popup|redirect.
	 * @return string Provider URL.
	 */
	public static function start( $p, $page, $mode ) {
		$state = wp_generate_password( 32, false );
		$nonce = wp_generate_password( 32, false );
		$bind  = wp_generate_password( 32, false );
		set_transient(
			'parichaya_os_' . $state,
			array(
				'p'     => $p,
				'nonce' => $nonce,
				'bind'  => hash( 'sha256', $bind ),
				'page'  => $page,
				'mode'  => 'redirect' === $mode ? 'redirect' : 'popup',
			),
			self::STATE_TTL
		);
		self::bind_cookie( $bind );
		$prov = self::providers()[ $p ];
		$args = array(
			'client_id'     => self::client( $p ),
			'redirect_uri'  => self::redirect_uri( $p ),
			'response_type' => 'code',
			'scope'         => $prov['scope'],
			'state'         => $state,
			'nonce'         => $nonce,
		);
		if ( 'apple' === $p ) {
			$args['response_mode'] = 'form_post';
		} elseif ( 'microsoft' === $p ) {
			$args['prompt'] = 'select_account';
		}
		return $prov['authorize'] . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Cookie tying the answer to the browser that asked (Apple answers with a cross-site POST,
	 * so on HTTPS the cookie is SameSite=None).
	 *
	 * @param string $value Value, '' to remove.
	 */
	private static function bind_cookie( $value ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			self::BIND,
			$value,
			array(
				'expires'  => $value ? time() + self::STATE_TTL : time() - HOUR_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => is_ssl() ? 'None' : 'Lax',
			)
		);
	}

	/**
	 * Finish: check the answer, get the details, save the visitor.
	 *
	 * @param string $p      Provider.
	 * @param array  $params Request parameters.
	 * @return array status (saved|none), first, page, mode, reason.
	 */
	public static function finish( $p, $params ) {
		$state = isset( $params['state'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) $params['state'] ) : '';
		$saved = '' !== $state ? get_transient( 'parichaya_os_' . $state ) : false;
		$out   = array(
			'status' => 'none',
			'first'  => '',
			'page'   => '',
			'mode'   => 'popup',
			'reason' => 'state',
		);
		if ( ! is_array( $saved ) ) {
			return $out;
		}
		delete_transient( 'parichaya_os_' . $state );
		$out['page'] = $saved['page'];
		$out['mode'] = $saved['mode'];
		$bind        = isset( $_COOKIE[ self::BIND ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::BIND ] ) ) : '';
		self::bind_cookie( '' );
		if ( $saved['p'] !== $p || '' === $bind || ! hash_equals( $saved['bind'], hash( 'sha256', $bind ) ) ) {
			return $out;
		}
		if ( ! empty( $params['error'] ) || empty( $params['code'] ) ) {
			$out['reason'] = 'cancelled';
			return $out;
		}
		$info = self::exchange( $p, (string) $params['code'], $saved['nonce'] );
		if ( is_wp_error( $info ) ) {
			$out['reason'] = $info->get_error_code();
			return $out;
		}
		// Apple sends the name only the first time, alongside the code.
		if ( 'apple' === $p && ! empty( $params['user'] ) ) {
			$user = json_decode( (string) $params['user'], true );
			if ( is_array( $user ) && isset( $user['name'] ) && is_array( $user['name'] ) ) {
				$info['first_name'] = isset( $user['name']['firstName'] ) ? (string) $user['name']['firstName'] : '';
				$info['last_name']  = isset( $user['name']['lastName'] ) ? (string) $user['name']['lastName'] : '';
				$info['name']       = trim( $info['first_name'] . ' ' . $info['last_name'] );
			}
		}
		$id = Parichaya_Store::save_visitor(
			array(
				'email'      => $info['email'],
				'name'       => $info['name'],
				'first_name' => $info['first_name'],
				'last_name'  => $info['last_name'],
				'source'     => $p,
				'verified'   => $info['verified'],
				'page'       => $saved['page'],
			)
		);
		if ( ! $id ) {
			$out['reason'] = 'save';
			return $out;
		}
		Parichaya_Store::set_cookie( $id );
		$out['status'] = 'saved';
		$out['reason'] = '';
		$out['first']  = '' !== $info['first_name'] ? $info['first_name'] : Parichaya_Store::split_name( $info['name'] )[0];
		return $out;
	}

	/**
	 * Swap the code for the visitor's details.
	 *
	 * @param string $p     Provider.
	 * @param string $code  Code.
	 * @param string $nonce Expected nonce.
	 * @return array|WP_Error email, name, first_name, last_name, verified.
	 */
	public static function exchange( $p, $code, $nonce ) {
		$prov   = self::providers()[ $p ];
		$client = self::client( $p );
		$body   = array(
			'grant_type'   => 'authorization_code',
			'code'         => $code,
			'redirect_uri' => self::redirect_uri( $p ),
			'client_id'    => $client,
		);
		$head   = array( 'Accept' => 'application/json' );
		if ( 'microsoft' === $p ) {
			$body['client_secret'] = (string) Parichaya_Settings::get( 'ms_secret' );
			$body['scope']         = $prov['scope'];
		} elseif ( 'apple' === $p ) {
			$body['client_secret'] = self::apple_secret();
			if ( '' === $body['client_secret'] ) {
				return new WP_Error( 'apple_key', 'Apple key could not sign.' );
			}
		} else {
			$head['Authorization'] = 'Basic ' . base64_encode( $client . ':' . (string) Parichaya_Settings::get( 'yahoo_secret' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP basic authentication.
		}
		$res = wp_remote_post(
			$prov['token'],
			array(
				'timeout' => 15,
				'headers' => $head,
				'body'    => $body,
			)
		);
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'token_http', $res->get_error_message() );
		}
		$tok = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== (int) wp_remote_retrieve_response_code( $res ) || ! is_array( $tok ) || empty( $tok['id_token'] ) ) {
			return new WP_Error( 'token', 'No ID token.' );
		}
		$parts  = explode( '.', (string) $tok['id_token'] );
		$claims = 3 === count( $parts ) ? json_decode( (string) base64_decode( strtr( $parts[1], '-_', '+/' ) ), true ) : null; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- JWT decoding.
		if ( ! is_array( $claims ) ) {
			return new WP_Error( 'claims', 'Bad ID token.' );
		}
		$now = time();
		$aud = isset( $claims['aud'] ) ? (array) $claims['aud'] : array();
		$iss = isset( $claims['iss'] ) ? (string) $claims['iss'] : '';
		if ( 'microsoft' === $p ) {
			$tid    = isset( $claims['tid'] ) ? (string) $claims['tid'] : '';
			$iss_ok = '' !== $tid && 'https://login.microsoftonline.com/' . $tid . '/v2.0' === $iss;
		} elseif ( 'apple' === $p ) {
			$iss_ok = 'https://appleid.apple.com' === $iss;
		} else {
			$iss_ok = 'https://api.login.yahoo.com' === $iss;
		}
		if ( ! $iss_ok || ! in_array( $client, $aud, true ) || empty( $claims['exp'] ) || (int) $claims['exp'] < $now - 60
			|| empty( $claims['nonce'] ) || ! hash_equals( $nonce, (string) $claims['nonce'] ) || empty( $claims['sub'] ) ) {
			return new WP_Error( 'claims', 'ID token did not match.' );
		}
		$email = isset( $claims['email'] ) ? (string) $claims['email'] : '';
		if ( 'microsoft' === $p && ! is_email( $email ) && isset( $claims['preferred_username'] ) && is_email( $claims['preferred_username'] ) ) {
			$email = (string) $claims['preferred_username'];
		}
		if ( ! is_email( $email ) && '' !== $prov['userinfo'] && ! empty( $tok['access_token'] ) ) {
			$ui = wp_remote_get(
				$prov['userinfo'],
				array(
					'timeout' => 10,
					'headers' => array( 'Authorization' => 'Bearer ' . $tok['access_token'] ),
				)
			);
			$ui = is_wp_error( $ui ) ? null : json_decode( wp_remote_retrieve_body( $ui ), true );
			if ( is_array( $ui ) && ( ! isset( $ui['sub'] ) || (string) $ui['sub'] === (string) $claims['sub'] ) ) {
				$claims = array_merge( $ui, $claims );
				$email  = isset( $ui['email'] ) ? (string) $ui['email'] : '';
			}
		}
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'email', 'No email shared.' );
		}
		$ev = isset( $claims['email_verified'] ) ? $claims['email_verified'] : null;
		if ( 'microsoft' === $p ) {
			// Personal Microsoft accounts own their address; work accounts may set any address.
			$verified = self::MS_PUBLIC === $claims['tid'];
		} else {
			$verified = true === $ev || 'true' === $ev;
		}
		$name  = isset( $claims['name'] ) ? (string) $claims['name'] : '';
		$first = isset( $claims['given_name'] ) ? (string) $claims['given_name'] : '';
		$last  = isset( $claims['family_name'] ) ? (string) $claims['family_name'] : '';
		if ( '' === $name ) {
			$name = trim( $first . ' ' . $last );
		}
		return array(
			'email'      => $email,
			'name'       => $name,
			'first_name' => $first,
			'last_name'  => $last,
			'verified'   => $verified ? 1 : 0,
		);
	}

	/**
	 * Small page shown in the provider window: tells the page that opened it, then closes.
	 * With no opener (pop-ups blocked), goes back to the page the visitor was on.
	 *
	 * @param array $out Result of finish().
	 */
	public static function respond( $out ) {
		$home = wp_parse_url( home_url() );
		$orig = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
		$page = '' !== $out['page'] && 0 === strpos( $out['page'], home_url() ) ? $out['page'] : home_url( '/' );
		if ( 'redirect' === $out['mode'] ) {
			$page = add_query_arg( 'parichaya_done', 'saved' === $out['status'] ? 'saved' : 'none', $page );
		}
		$msg = array(
			'parichaya' => 'oauth',
			'status'    => $out['status'],
			'first'     => $out['first'],
		);
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		$text = 'saved' === $out['status'] ? __( 'Thank you! You can close this window.', 'parichaya' ) : __( 'Nothing was shared. You can close this window.', 'parichaya' );
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded values for a script.
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>' . esc_html( get_bloginfo( 'name' ) ) . '</title></head><body style="font:16px/1.5 system-ui,sans-serif;padding:2em;text-align:center"><p>' . esc_html( $text ) . '</p><script>';
		echo '(function(){var m=' . wp_json_encode( $msg ) . ',o=' . wp_json_encode( $orig ) . ',back=' . wp_json_encode( esc_url_raw( $page ) ) . ';';
		echo 'try{if(window.opener&&!window.opener.closed){window.opener.postMessage(m,o);window.close();return;}}catch(e){}';
		echo 'location.replace(back);})();</script></body></html>';
		// phpcs:enable
		exit;
	}
}
