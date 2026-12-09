<?php
/**
 * Google: checks the signed ID token Google gives the browser after the visitor agrees, so
 * nobody can post a made-up name and email in its place.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Google ID token verification.
 */
class Parichaya_Google {

	const CERTS     = 'https://www.googleapis.com/oauth2/v3/certs';
	const SCRIPT    = 'https://accounts.google.com/gsi/client';
	const NONCE_TTL = 900;

	/**
	 * Hooks.
	 */
	public static function init() {}

	/**
	 * Is Google ready to use?
	 *
	 * @return bool
	 */
	public static function ready() {
		return (bool) Parichaya_Settings::get( 'src_google' ) && '' !== (string) Parichaya_Settings::get( 'google_client' ) && function_exists( 'openssl_verify' );
	}

	/**
	 * A one-time value that Google copies into the token, so a token made for another request
	 * cannot be reused here.
	 *
	 * @return string
	 */
	public static function nonce() {
		$t    = time();
		$rand = wp_generate_password( 12, false );
		return $t . '-' . $rand . '-' . substr( hash_hmac( 'sha256', $t . '|' . $rand, wp_salt( 'nonce' ) ), 0, 24 );
	}

	/**
	 * Check a nonce from a token.
	 *
	 * @param string $nonce Nonce.
	 * @return bool
	 */
	public static function nonce_ok( $nonce ) {
		if ( ! preg_match( '/^(\d+)-([A-Za-z0-9]{12})-([a-f0-9]{24})$/', (string) $nonce, $m ) ) {
			return false;
		}
		if ( abs( time() - (int) $m[1] ) > self::NONCE_TTL ) {
			return false;
		}
		if ( ! hash_equals( substr( hash_hmac( 'sha256', $m[1] . '|' . $m[2], wp_salt( 'nonce' ) ), 0, 24 ), $m[3] ) ) {
			return false;
		}
		// Single use.
		$key = 'parichaya_n_' . md5( $nonce );
		if ( get_transient( $key ) ) {
			return false;
		}
		set_transient( $key, 1, self::NONCE_TTL + 60 );
		return true;
	}

	/**
	 * Base64url decode.
	 *
	 * @param string $s Input.
	 * @return string
	 */
	private static function b64( $s ) {
		$s = strtr( (string) $s, '-_', '+/' );
		$p = strlen( $s ) % 4;
		if ( $p ) {
			$s .= str_repeat( '=', 4 - $p );
		}
		return (string) base64_decode( $s, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- JWT parts are base64url.
	}

	/**
	 * Google's public keys (cached as long as Google allows).
	 *
	 * @param bool $fresh Skip the cache.
	 * @return array|WP_Error kid => PEM.
	 */
	public static function keys( $fresh = false ) {
		$cached = get_transient( 'parichaya_google_keys' );
		if ( ! $fresh && is_array( $cached ) && $cached ) {
			return $cached;
		}
		$res = wp_safe_remote_get( self::CERTS, array( 'timeout' => 10 ) );
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return new WP_Error( 'parichaya_keys', __( 'Could not reach Google to check the sign-in. Please try again.', 'parichaya' ) );
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		$out  = array();
		foreach ( isset( $body['keys'] ) ? (array) $body['keys'] : array() as $k ) {
			if ( isset( $k['kid'], $k['n'], $k['e'] ) && 'RSA' === ( isset( $k['kty'] ) ? $k['kty'] : 'RSA' ) ) {
				$pem = self::pem( self::b64( $k['n'] ), self::b64( $k['e'] ) );
				if ( $pem ) {
					$out[ $k['kid'] ] = $pem;
				}
			}
		}
		if ( ! $out ) {
			return new WP_Error( 'parichaya_keys', __( 'Google sent no usable keys.', 'parichaya' ) );
		}
		$ttl = HOUR_IN_SECONDS;
		if ( preg_match( '/max-age=(\d+)/', (string) wp_remote_retrieve_header( $res, 'cache-control' ), $m ) ) {
			$ttl = max( 300, min( DAY_IN_SECONDS, (int) $m[1] ) );
		}
		set_transient( 'parichaya_google_keys', $out, $ttl );
		return $out;
	}

	/**
	 * DER length.
	 *
	 * @param int $len Length.
	 * @return string
	 */
	private static function der_len( $len ) {
		if ( $len < 128 ) {
			return chr( $len );
		}
		$b = '';
		while ( $len > 0 ) {
			$b   = chr( $len & 0xff ) . $b;
			$len = $len >> 8;
		}
		return chr( 0x80 | strlen( $b ) ) . $b;
	}

	/**
	 * DER integer.
	 *
	 * @param string $bin Big-endian bytes.
	 * @return string
	 */
	private static function der_int( $bin ) {
		$bin = ltrim( $bin, "\x00" );
		if ( '' === $bin || ord( $bin[0] ) > 0x7f ) {
			$bin = "\x00" . $bin;
		}
		return "\x02" . self::der_len( strlen( $bin ) ) . $bin;
	}

	/**
	 * RSA public key (modulus, exponent) to PEM.
	 *
	 * @param string $n Modulus bytes.
	 * @param string $e Exponent bytes.
	 * @return string
	 */
	public static function pem( $n, $e ) {
		if ( '' === $n || '' === $e ) {
			return '';
		}
		$rsa  = self::der_int( $n ) . self::der_int( $e );
		$rsa  = "\x30" . self::der_len( strlen( $rsa ) ) . $rsa;
		$bits = "\x03" . self::der_len( strlen( $rsa ) + 1 ) . "\x00" . $rsa;
		$alg  = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
		$spki = "\x30" . self::der_len( strlen( $alg . $bits ) ) . $alg . $bits;
		return "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $spki ), 64, "\n" ) . "-----END PUBLIC KEY-----\n"; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PEM encoding.
	}

	/**
	 * Check an ID token and return its details.
	 *
	 * @param string $jwt Token.
	 * @return array|WP_Error email, name, first_name, last_name, hd, sub.
	 */
	public static function verify( $jwt ) {
		$fail  = new WP_Error( 'parichaya_token', __( 'The Google answer could not be checked. Nothing was saved.', 'parichaya' ) );
		$parts = explode( '.', (string) $jwt );
		if ( 3 !== count( $parts ) || strlen( (string) $jwt ) > 8192 ) {
			return $fail;
		}
		$head = json_decode( self::b64( $parts[0] ), true );
		$body = json_decode( self::b64( $parts[1] ), true );
		$sig  = self::b64( $parts[2] );
		if ( ! is_array( $head ) || ! is_array( $body ) || '' === $sig || 'RS256' !== ( isset( $head['alg'] ) ? $head['alg'] : '' ) || empty( $head['kid'] ) ) {
			return $fail;
		}
		$keys = self::keys();
		if ( is_wp_error( $keys ) ) {
			return $keys;
		}
		if ( ! isset( $keys[ $head['kid'] ] ) ) {
			// Google rotated its keys.
			$keys = self::keys( true );
			if ( is_wp_error( $keys ) || ! isset( $keys[ $head['kid'] ] ) ) {
				return $fail;
			}
		}
		if ( 1 !== openssl_verify( $parts[0] . '.' . $parts[1], $sig, $keys[ $head['kid'] ], OPENSSL_ALGO_SHA256 ) ) {
			return $fail;
		}
		$now = time();
		$iss = isset( $body['iss'] ) ? $body['iss'] : '';
		if ( ! in_array( $iss, array( 'accounts.google.com', 'https://accounts.google.com' ), true )
			|| ( isset( $body['aud'] ) ? $body['aud'] : '' ) !== Parichaya_Settings::get( 'google_client' )
			|| empty( $body['exp'] ) || (int) $body['exp'] < $now - 60
			|| ( ! empty( $body['iat'] ) && (int) $body['iat'] > $now + 300 )
			|| empty( $body['sub'] ) ) {
			return $fail;
		}
		if ( ! self::nonce_ok( isset( $body['nonce'] ) ? $body['nonce'] : '' ) ) {
			return new WP_Error( 'parichaya_nonce', __( 'This Google answer was already used or is too old. Please try again.', 'parichaya' ) );
		}
		if ( empty( $body['email'] ) || empty( $body['email_verified'] ) || ! is_email( $body['email'] ) ) {
			return new WP_Error( 'parichaya_email', __( 'Google did not share a confirmed email address.', 'parichaya' ) );
		}
		$name = isset( $body['name'] ) ? (string) $body['name'] : trim( ( isset( $body['given_name'] ) ? $body['given_name'] : '' ) . ' ' . ( isset( $body['family_name'] ) ? $body['family_name'] : '' ) );
		return array(
			'email'      => (string) $body['email'],
			'name'       => $name,
			'first_name' => isset( $body['given_name'] ) ? (string) $body['given_name'] : '',
			'last_name'  => isset( $body['family_name'] ) ? (string) $body['family_name'] : '',
			'hd'         => isset( $body['hd'] ) && is_string( $body['hd'] ) ? $body['hd'] : '',
			'sub'        => (string) $body['sub'],
		);
	}
}
