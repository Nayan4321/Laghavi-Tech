<?php
/**
 * Google Search Console and Google Analytics 4, connected with the site owner's own Google Cloud OAuth client.
 *
 * Flow: OAuth 2.0 authorization code with state and PKCE (S256), offline access (refresh token), tokens and the
 * client secret encrypted with LKBP_AI::encrypt (AES-256-GCM from this site's salts), disconnect revokes the token.
 * Daily sync: Search Console clicks/impressions/CTR/position per page and day, GA4 sessions and engaged sessions per
 * page path and day, both stored in the lkbp_gsc table by post ID (url_to_postid). Top searches per article are kept
 * in post meta _lkbp_gsc_queries for the overlap detector.
 * No account? Import a Search Console "Pages" CSV export (or the whole ZIP) instead.
 *
 * Parsing is in pure static functions (parse_*) so it can be tested without Google.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Google connection.
 */
class LKBP_Google {

	const OPTION = 'lkbp_google';
	const JOB    = 'lkbp_google_job';
	const SCOPES = 'https://www.googleapis.com/auth/webmasters.readonly https://www.googleapis.com/auth/analytics.readonly';

	const AUTH_URL   = 'https://accounts.google.com/o/oauth2/v2/auth';
	const TOKEN_URL  = 'https://oauth2.googleapis.com/token';
	const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';
	const GSC_API    = 'https://www.googleapis.com/webmasters/v3/';
	const GA_ADMIN   = 'https://analyticsadmin.googleapis.com/v1beta/';
	const GA_DATA    = 'https://analyticsdata.googleapis.com/v1beta/';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'callback' ) );
		add_action( 'admin_post_lkbp_google', array( __CLASS__, 'handle_form' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'lkbp_daily', array( __CLASS__, 'cron' ), 10 );
	}

	/* ------------------------------------------------------------------
	 * Settings and tokens.
	 * ------------------------------------------------------------------ */

	/**
	 * Saved data (secrets stay encrypted here).
	 *
	 * @return array
	 */
	public static function data() {
		$d = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $d ) ? $d : array(),
			array(
				'client_id'     => '',
				'client_secret' => '',
				'access_token'  => '',
				'refresh_token' => '',
				'expires'       => 0,
				'scope'         => '',
				'connected'     => 0,
				'gsc_site'      => '',
				'ga4_property'  => '',
				'last_sync'     => 0,
				'last_error'    => '',
				'synced_until'  => '',
				'ga_synced'     => '',
			)
		);
	}

	/**
	 * Save data.
	 *
	 * @param array $changes Values to change.
	 */
	public static function save( $changes ) {
		update_option( self::OPTION, array_merge( self::data(), $changes ), false );
	}

	/**
	 * Encrypt a secret.
	 *
	 * @param string $plain Text.
	 * @return string
	 */
	private static function enc( $plain ) {
		return class_exists( 'LKBP_AI' ) ? LKBP_AI::encrypt( $plain ) : $plain;
	}

	/**
	 * Decrypt a secret.
	 *
	 * @param string $stored Stored.
	 * @return string
	 */
	private static function dec( $stored ) {
		return class_exists( 'LKBP_AI' ) ? LKBP_AI::decrypt( $stored ) : (string) $stored;
	}

	/**
	 * The address Google sends the owner back to (enter it in Google Cloud exactly like this).
	 *
	 * @return string
	 */
	public static function redirect_uri() {
		return admin_url( 'admin.php?page=lekhana-google' );
	}

	/**
	 * Are client ID and secret entered?
	 *
	 * @return bool
	 */
	public static function has_client() {
		$d = self::data();
		return '' !== $d['client_id'] && '' !== $d['client_secret'];
	}

	/**
	 * Is a Google account connected (refresh token stored)?
	 *
	 * @return bool
	 */
	public static function connected() {
		$d = self::data();
		return ! empty( $d['connected'] ) && '' !== $d['refresh_token'];
	}

	/**
	 * Base64url without padding.
	 *
	 * @param string $bytes Bytes.
	 * @return string
	 */
	public static function b64url( $bytes ) {
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE needs base64url.
	}

	/**
	 * PKCE code challenge for a verifier (RFC 7636, S256).
	 *
	 * @param string $verifier Verifier.
	 * @return string
	 */
	public static function pkce_challenge( $verifier ) {
		return self::b64url( hash( 'sha256', $verifier, true ) );
	}

	/**
	 * Google's consent page address, with a fresh state and PKCE verifier remembered for this user.
	 *
	 * @return string
	 */
	public static function auth_url() {
		$d        = self::data();
		$state    = self::b64url( random_bytes( 24 ) );
		$verifier = self::b64url( random_bytes( 48 ) );
		set_transient(
			'lkbp_g_oauth_' . get_current_user_id(),
			array(
				'state'    => $state,
				'verifier' => $verifier,
			),
			15 * MINUTE_IN_SECONDS
		);
		return add_query_arg(
			array_map(
				'rawurlencode',
				array(
					'client_id'              => $d['client_id'],
					'redirect_uri'           => self::redirect_uri(),
					'response_type'          => 'code',
					'scope'                  => self::SCOPES,
					'access_type'            => 'offline',
					'prompt'                 => 'consent',
					'include_granted_scopes' => 'true',
					'state'                  => $state,
					'code_challenge'         => self::pkce_challenge( $verifier ),
					'code_challenge_method'  => 'S256',
				)
			),
			self::AUTH_URL
		);
	}

	/**
	 * Read a token response from Google.
	 *
	 * @param int    $code HTTP status.
	 * @param string $body Body.
	 * @return array|WP_Error access_token, refresh_token ('' when not sent), expires_in, scope.
	 */
	public static function parse_token_response( $code, $body ) {
		$data = json_decode( (string) $body, true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'lkbp_google_token', __( 'Google sent an answer that could not be read.', 'lekhana-blogger-pro' ) );
		}
		if ( $code >= 400 || isset( $data['error'] ) ) {
			$err  = isset( $data['error'] ) ? (string) $data['error'] : 'http_' . $code;
			$desc = isset( $data['error_description'] ) ? (string) $data['error_description'] : '';
			$help = array(
				'invalid_grant'  => __( 'Google no longer accepts this connection (it was revoked, expired, or the app is still in "Testing" mode, which ends connections after 7 days). Connect again.', 'lekhana-blogger-pro' ),
				'invalid_client' => __( 'Google does not recognise the client ID or secret. Check that you copied both from the same OAuth client.', 'lekhana-blogger-pro' ),
				'redirect_uri_mismatch' => __( 'The redirect address in Google Cloud does not match. Copy it again from this screen.', 'lekhana-blogger-pro' ),
			);
			return new WP_Error( 'lkbp_google_' . sanitize_key( $err ), isset( $help[ $err ] ) ? $help[ $err ] : trim( $err . ' ' . $desc ) );
		}
		if ( empty( $data['access_token'] ) ) {
			return new WP_Error( 'lkbp_google_token', __( 'Google did not send an access token.', 'lekhana-blogger-pro' ) );
		}
		return array(
			'access_token'  => (string) $data['access_token'],
			'refresh_token' => isset( $data['refresh_token'] ) ? (string) $data['refresh_token'] : '',
			'expires_in'    => isset( $data['expires_in'] ) ? (int) $data['expires_in'] : 3600,
			'scope'         => isset( $data['scope'] ) ? (string) $data['scope'] : '',
		);
	}

	/**
	 * Store tokens.
	 *
	 * @param array $t From parse_token_response().
	 */
	private static function store_tokens( $t ) {
		$changes = array(
			'access_token' => self::enc( $t['access_token'] ),
			'expires'      => time() + max( 60, (int) $t['expires_in'] ) - 60,
			'last_error'   => '',
		);
		if ( '' !== $t['refresh_token'] ) {
			$changes['refresh_token'] = self::enc( $t['refresh_token'] );
			$changes['connected']     = 1;
		}
		if ( '' !== $t['scope'] ) {
			$changes['scope'] = $t['scope'];
		}
		self::save( $changes );
	}

	/**
	 * Google sent the owner back: check the state, swap the code for tokens.
	 */
	public static function callback() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- OAuth callback: protected by the single-use "state" value instead of a nonce.
		if ( ! isset( $_GET['page'] ) || 'lekhana-google' !== $_GET['page'] || ( ! isset( $_GET['code'] ) && ! isset( $_GET['error'] ) ) || ! isset( $_GET['state'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$saved = get_transient( 'lkbp_g_oauth_' . get_current_user_id() );
		delete_transient( 'lkbp_g_oauth_' . get_current_user_id() );
		$state = sanitize_text_field( wp_unslash( $_GET['state'] ) );
		$back  = admin_url( 'admin.php?page=lekhana-google' );
		if ( ! is_array( $saved ) || ! hash_equals( (string) $saved['state'], $state ) ) {
			self::save( array( 'last_error' => __( 'The connection request expired or did not come from this screen. Click "Connect with Google" again.', 'lekhana-blogger-pro' ) ) );
			wp_safe_redirect( add_query_arg( 'lkbp_g', 'error', $back ) );
			exit;
		}
		if ( isset( $_GET['error'] ) ) {
			$err = sanitize_key( wp_unslash( $_GET['error'] ) );
			self::save( array( 'last_error' => 'access_denied' === $err ? __( 'You cancelled the connection on Google\'s page.', 'lekhana-blogger-pro' ) : $err ) );
			wp_safe_redirect( add_query_arg( 'lkbp_g', 'error', $back ) );
			exit;
		}
		$code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$d   = self::data();
		$res = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'code'          => $code,
					'client_id'     => $d['client_id'],
					'client_secret' => self::dec( $d['client_secret'] ),
					'redirect_uri'  => self::redirect_uri(),
					'grant_type'    => 'authorization_code',
					'code_verifier' => $saved['verifier'],
				),
			)
		);
		$t = is_wp_error( $res ) ? $res : self::parse_token_response( (int) wp_remote_retrieve_response_code( $res ), wp_remote_retrieve_body( $res ) );
		if ( is_wp_error( $t ) ) {
			self::save( array( 'last_error' => $t->get_error_message() ) );
			wp_safe_redirect( add_query_arg( 'lkbp_g', 'error', $back ) );
			exit;
		}
		if ( '' === $t['refresh_token'] && '' === $d['refresh_token'] ) {
			self::save( array( 'last_error' => __( 'Google did not send a long-term (refresh) token. Remove this site\'s access in your Google account (Security › Third-party access) and connect again.', 'lekhana-blogger-pro' ) ) );
			wp_safe_redirect( add_query_arg( 'lkbp_g', 'error', $back ) );
			exit;
		}
		self::store_tokens( $t );
		if ( '' === $t['refresh_token'] ) {
			self::save( array( 'connected' => 1 ) );
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( 0, 'google_connected', array(), 'site' );
		}
		self::auto_pick();
		wp_safe_redirect( add_query_arg( 'lkbp_g', 'connected', $back ) );
		exit;
	}

	/**
	 * A valid access token (refreshed when needed).
	 *
	 * @return string|WP_Error
	 */
	public static function access_token() {
		$d = self::data();
		if ( ! self::connected() ) {
			return new WP_Error( 'lkbp_google_off', __( 'Google is not connected.', 'lekhana-blogger-pro' ) );
		}
		if ( '' !== $d['access_token'] && (int) $d['expires'] > time() ) {
			return self::dec( $d['access_token'] );
		}
		$res = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'client_id'     => $d['client_id'],
					'client_secret' => self::dec( $d['client_secret'] ),
					'refresh_token' => self::dec( $d['refresh_token'] ),
					'grant_type'    => 'refresh_token',
				),
			)
		);
		$t = is_wp_error( $res ) ? $res : self::parse_token_response( (int) wp_remote_retrieve_response_code( $res ), wp_remote_retrieve_body( $res ) );
		if ( is_wp_error( $t ) ) {
			$changes = array( 'last_error' => $t->get_error_message() );
			if ( 'lkbp_google_invalid_grant' === $t->get_error_code() ) {
				$changes['connected']     = 0;
				$changes['refresh_token'] = '';
				$changes['access_token']  = '';
			}
			self::save( $changes );
			return $t;
		}
		self::store_tokens( $t );
		return $t['access_token'];
	}

	/**
	 * Call a Google API.
	 *
	 * @param string     $method GET or POST.
	 * @param string     $url    Address.
	 * @param array|null $body   JSON body.
	 * @return array|WP_Error Decoded JSON.
	 */
	public static function api( $method, $url, $body = null ) {
		$token = self::access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$args = array(
			'method'  => $method,
			'timeout' => 30,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$res = wp_remote_request( $url, $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return self::parse_api_response( (int) wp_remote_retrieve_response_code( $res ), wp_remote_retrieve_body( $res ) );
	}

	/**
	 * Read an API answer (errors explained in plain words).
	 *
	 * @param int    $code HTTP status.
	 * @param string $body Body.
	 * @return array|WP_Error
	 */
	public static function parse_api_response( $code, $body ) {
		$data = json_decode( (string) $body, true );
		if ( $code >= 200 && $code < 300 ) {
			return is_array( $data ) ? $data : array();
		}
		$msg    = is_array( $data ) && isset( $data['error']['message'] ) ? (string) $data['error']['message'] : '';
		$status = is_array( $data ) && isset( $data['error']['status'] ) ? (string) $data['error']['status'] : '';
		if ( 403 === $code && ( false !== stripos( $msg, 'has not been used' ) || false !== stripos( $msg, 'is disabled' ) || 'PERMISSION_DENIED' === $status && false !== stripos( $msg, 'API' ) ) ) {
			/* translators: %s: Google's message. */
			return new WP_Error( 'lkbp_google_api_off', sprintf( __( 'An API is not switched on in your Google Cloud project. Open APIs & Services › Library and enable it. Google says: %s', 'lekhana-blogger-pro' ), $msg ) );
		}
		if ( 403 === $code ) {
			/* translators: %s: Google's message. */
			return new WP_Error( 'lkbp_google_forbidden', sprintf( __( 'Your Google account has no access to this property. Google says: %s', 'lekhana-blogger-pro' ), $msg ) );
		}
		if ( 401 === $code ) {
			return new WP_Error( 'lkbp_google_auth', __( 'Google did not accept the access token. Try again; if it keeps happening, disconnect and connect again.', 'lekhana-blogger-pro' ) );
		}
		if ( 429 === $code ) {
			return new WP_Error( 'lkbp_google_quota', __( 'Google says too many requests were made. The next daily sync will try again.', 'lekhana-blogger-pro' ) );
		}
		/* translators: 1: HTTP status, 2: message. */
		return new WP_Error( 'lkbp_google_http', sprintf( __( 'Google error %1$d: %2$s', 'lekhana-blogger-pro' ), $code, '' !== $msg ? $msg : __( 'no details', 'lekhana-blogger-pro' ) ) );
	}

	/**
	 * Disconnect: revoke the token at Google and forget it here.
	 */
	public static function disconnect() {
		$d     = self::data();
		$token = '' !== $d['refresh_token'] ? self::dec( $d['refresh_token'] ) : self::dec( $d['access_token'] );
		if ( '' !== $token ) {
			wp_remote_post(
				self::REVOKE_URL,
				array(
					'timeout' => 10,
					'body'    => array( 'token' => $token ),
				)
			);
		}
		self::save(
			array(
				'access_token'  => '',
				'refresh_token' => '',
				'expires'       => 0,
				'connected'     => 0,
				'scope'         => '',
				'last_error'    => '',
			)
		);
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( 0, 'google_disconnected', array(), 'site' );
		}
	}

	/* ------------------------------------------------------------------
	 * Properties.
	 * ------------------------------------------------------------------ */

	/**
	 * Search Console sites from a sites.list answer.
	 *
	 * @param array $json Decoded answer.
	 * @return array List of [url, permission].
	 */
	public static function parse_sites( $json ) {
		$out = array();
		foreach ( isset( $json['siteEntry'] ) ? (array) $json['siteEntry'] : array() as $s ) {
			if ( empty( $s['siteUrl'] ) || ( isset( $s['permissionLevel'] ) && 'siteUnverifiedUser' === $s['permissionLevel'] ) ) {
				continue;
			}
			$out[] = array(
				'url'        => (string) $s['siteUrl'],
				'permission' => isset( $s['permissionLevel'] ) ? (string) $s['permissionLevel'] : '',
			);
		}
		return $out;
	}

	/**
	 * GA4 properties from an accountSummaries.list answer.
	 *
	 * @param array $json Decoded answer.
	 * @return array List of [id (properties/123), name, account].
	 */
	public static function parse_properties( $json ) {
		$out = array();
		foreach ( isset( $json['accountSummaries'] ) ? (array) $json['accountSummaries'] : array() as $acc ) {
			foreach ( isset( $acc['propertySummaries'] ) ? (array) $acc['propertySummaries'] : array() as $p ) {
				if ( empty( $p['property'] ) ) {
					continue;
				}
				$out[] = array(
					'id'      => (string) $p['property'],
					'name'    => isset( $p['displayName'] ) ? (string) $p['displayName'] : (string) $p['property'],
					'account' => isset( $acc['displayName'] ) ? (string) $acc['displayName'] : '',
				);
			}
		}
		return $out;
	}

	/**
	 * Which Search Console property is this site? (exact URL first, then the domain property)
	 *
	 * @param array  $sites From parse_sites().
	 * @param string $home  Home URL.
	 * @return string
	 */
	public static function match_site( $sites, $home ) {
		$home = trailingslashit( $home );
		$host = (string) wp_parse_url( $home, PHP_URL_HOST );
		$bare = preg_replace( '/^www\./', '', strtolower( $host ) );
		foreach ( $sites as $s ) {
			if ( strtolower( $s['url'] ) === strtolower( $home ) ) {
				return $s['url'];
			}
		}
		foreach ( $sites as $s ) {
			if ( 'sc-domain:' . $bare === strtolower( $s['url'] ) ) {
				return $s['url'];
			}
		}
		foreach ( $sites as $s ) {
			$h = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $s['url'], PHP_URL_HOST ) ) );
			if ( $h === $bare ) {
				return $s['url'];
			}
		}
		return '';
	}

	/**
	 * Lists of properties the account can see (cached for 10 minutes).
	 *
	 * @param bool $fresh Skip the cache.
	 * @return array sites, properties, errors.
	 */
	public static function properties( $fresh = false ) {
		$cached = get_transient( 'lkbp_google_props' );
		if ( ! $fresh && is_array( $cached ) ) {
			return $cached;
		}
		$out    = array(
			'sites'      => array(),
			'properties' => array(),
			'errors'     => array(),
		);
		$sites = self::api( 'GET', self::GSC_API . 'sites' );
		if ( is_wp_error( $sites ) ) {
			$out['errors'][] = 'Search Console: ' . $sites->get_error_message();
		} else {
			$out['sites'] = self::parse_sites( $sites );
		}
		$token = '';
		do {
			$url  = self::GA_ADMIN . 'accountSummaries?pageSize=200' . ( '' !== $token ? '&pageToken=' . rawurlencode( $token ) : '' );
			$json = self::api( 'GET', $url );
			if ( is_wp_error( $json ) ) {
				$out['errors'][] = 'Analytics: ' . $json->get_error_message();
				break;
			}
			$out['properties'] = array_merge( $out['properties'], self::parse_properties( $json ) );
			$token             = isset( $json['nextPageToken'] ) ? (string) $json['nextPageToken'] : '';
		} while ( '' !== $token );
		set_transient( 'lkbp_google_props', $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}

	/**
	 * After connecting: pick this site's Search Console property, and the only GA4 property if there is one.
	 */
	public static function auto_pick() {
		$d     = self::data();
		$props = self::properties( true );
		$set   = array();
		if ( '' === $d['gsc_site'] ) {
			$set['gsc_site'] = self::match_site( $props['sites'], home_url( '/' ) );
		}
		if ( '' === $d['ga4_property'] && 1 === count( $props['properties'] ) ) {
			$set['ga4_property'] = $props['properties'][0]['id'];
		}
		if ( $set ) {
			self::save( $set );
		}
	}

	/* ------------------------------------------------------------------
	 * Turning Google's rows into per-post numbers.
	 * ------------------------------------------------------------------ */

	/**
	 * Post ID of a page address (cached per request; ignores ?query and #fragment).
	 *
	 * @param string $url Absolute URL or path.
	 * @return int
	 */
	public static function post_id( $url ) {
		static $cache = array();
		$url = preg_replace( '/[#?].*$/', '', (string) $url );
		if ( '' !== $url && '/' === $url[0] ) {
			$url = home_url( $url );
		}
		if ( isset( $cache[ $url ] ) ) {
			return $cache[ $url ];
		}
		$id = url_to_postid( $url );
		if ( ! $id ) {
			// Address of the site but another host spelling (www / http): try the path on this site.
			$path = (string) wp_parse_url( $url, PHP_URL_PATH );
			if ( '' !== $path && '/' !== $path ) {
				$id = url_to_postid( home_url( $path ) );
			}
		}
		/**
		 * Post ID for a URL from Google data (e.g. translated addresses).
		 *
		 * @param int    $id  Post ID (0 = none).
		 * @param string $url URL.
		 */
		$cache[ $url ] = (int) apply_filters( 'lkbp_google_url_to_post', $id, $url );
		return $cache[ $url ];
	}

	/**
	 * Search Console searchAnalytics.query rows (dimensions date, page) → day/post totals.
	 *
	 * @param array    $json   Decoded answer.
	 * @param callable $mapper URL → post ID (default: post_id()).
	 * @return array "day|post" => [day, post_id, clicks, impressions, pos_sum (position × impressions)]
	 */
	public static function parse_gsc_rows( $json, $mapper = null ) {
		$mapper = $mapper ? $mapper : array( __CLASS__, 'post_id' );
		$out    = array();
		foreach ( isset( $json['rows'] ) ? (array) $json['rows'] : array() as $row ) {
			if ( ! isset( $row['keys'][0], $row['keys'][1] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $row['keys'][0] ) ) {
				continue;
			}
			$post = (int) call_user_func( $mapper, (string) $row['keys'][1] );
			if ( ! $post ) {
				continue;
			}
			$day = (string) $row['keys'][0];
			$k   = $day . '|' . $post;
			if ( ! isset( $out[ $k ] ) ) {
				$out[ $k ] = array(
					'day'         => $day,
					'post_id'     => $post,
					'clicks'      => 0,
					'impressions' => 0,
					'pos_sum'     => 0.0,
				);
			}
			$impr                     = isset( $row['impressions'] ) ? (int) round( (float) $row['impressions'] ) : 0;
			$out[ $k ]['clicks']      += isset( $row['clicks'] ) ? (int) round( (float) $row['clicks'] ) : 0;
			$out[ $k ]['impressions'] += $impr;
			$out[ $k ]['pos_sum']     += ( isset( $row['position'] ) ? (float) $row['position'] : 0 ) * max( 1, $impr );
		}
		return $out;
	}

	/**
	 * Search Console rows (dimensions page, query) → top searches per post.
	 *
	 * @param array    $json   Decoded answer.
	 * @param callable $mapper URL → post ID.
	 * @param int      $top    Searches kept per post.
	 * @return array post_id => [query => [clicks, impressions, position]]
	 */
	public static function parse_gsc_queries( $json, $mapper = null, $top = 25 ) {
		$mapper = $mapper ? $mapper : array( __CLASS__, 'post_id' );
		$out    = array();
		foreach ( isset( $json['rows'] ) ? (array) $json['rows'] : array() as $row ) {
			if ( ! isset( $row['keys'][0], $row['keys'][1] ) ) {
				continue;
			}
			$post = (int) call_user_func( $mapper, (string) $row['keys'][0] );
			if ( ! $post ) {
				continue;
			}
			$q = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string) $row['keys'][1] ), 'UTF-8' ) : strtolower( trim( (string) $row['keys'][1] ) );
			if ( '' === $q ) {
				continue;
			}
			if ( ! isset( $out[ $post ][ $q ] ) ) {
				$out[ $post ][ $q ] = array(
					'clicks'      => 0,
					'impressions' => 0,
					'position'    => 0.0,
				);
			}
			$impr                                = isset( $row['impressions'] ) ? (int) $row['impressions'] : 0;
			$prev                                = $out[ $post ][ $q ];
			$total                               = $prev['impressions'] + $impr;
			$out[ $post ][ $q ]['position']      = $total > 0 ? round( ( $prev['position'] * $prev['impressions'] + ( isset( $row['position'] ) ? (float) $row['position'] : 0 ) * $impr ) / $total, 1 ) : 0.0;
			$out[ $post ][ $q ]['clicks']       += isset( $row['clicks'] ) ? (int) $row['clicks'] : 0;
			$out[ $post ][ $q ]['impressions']   = $total;
		}
		foreach ( $out as $post => $queries ) {
			uasort(
				$queries,
				static function ( $a, $b ) {
					return $b['impressions'] <=> $a['impressions'];
				}
			);
			$out[ $post ] = array_slice( $queries, 0, $top, true );
		}
		return $out;
	}

	/**
	 * GA4 runReport rows (dimensions date, pagePath; metrics sessions, engagedSessions) → day/post totals.
	 *
	 * @param array    $json   Decoded answer.
	 * @param callable $mapper Path → post ID.
	 * @return array "day|post" => [day, post_id, sessions, engaged]
	 */
	public static function parse_ga4( $json, $mapper = null ) {
		$mapper = $mapper ? $mapper : array( __CLASS__, 'post_id' );
		$dims   = array();
		$mets   = array();
		foreach ( isset( $json['dimensionHeaders'] ) ? (array) $json['dimensionHeaders'] : array() as $i => $h ) {
			$dims[ $h['name'] ] = $i;
		}
		foreach ( isset( $json['metricHeaders'] ) ? (array) $json['metricHeaders'] : array() as $i => $h ) {
			$mets[ $h['name'] ] = $i;
		}
		$di = isset( $dims['date'] ) ? $dims['date'] : 0;
		$pi = isset( $dims['pagePath'] ) ? $dims['pagePath'] : ( isset( $dims['pagePathPlusQueryString'] ) ? $dims['pagePathPlusQueryString'] : 1 );
		$si = isset( $mets['sessions'] ) ? $mets['sessions'] : 0;
		$ei = isset( $mets['engagedSessions'] ) ? $mets['engagedSessions'] : 1;
		$out = array();
		foreach ( isset( $json['rows'] ) ? (array) $json['rows'] : array() as $row ) {
			$date = isset( $row['dimensionValues'][ $di ]['value'] ) ? (string) $row['dimensionValues'][ $di ]['value'] : '';
			$path = isset( $row['dimensionValues'][ $pi ]['value'] ) ? (string) $row['dimensionValues'][ $pi ]['value'] : '';
			if ( ! preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $date, $m ) || '' === $path || '(not set)' === $path ) {
				continue;
			}
			$post = (int) call_user_func( $mapper, $path );
			if ( ! $post ) {
				continue;
			}
			$day = $m[1] . '-' . $m[2] . '-' . $m[3];
			$k   = $day . '|' . $post;
			if ( ! isset( $out[ $k ] ) ) {
				$out[ $k ] = array(
					'day'      => $day,
					'post_id'  => $post,
					'sessions' => 0,
					'engaged'  => 0,
				);
			}
			$out[ $k ]['sessions'] += isset( $row['metricValues'][ $si ]['value'] ) ? (int) $row['metricValues'][ $si ]['value'] : 0;
			$out[ $k ]['engaged']  += isset( $row['metricValues'][ $ei ]['value'] ) ? (int) $row['metricValues'][ $ei ]['value'] : 0;
		}
		return $out;
	}

	/**
	 * Write Search Console totals (keeps Analytics columns).
	 *
	 * @param array $rows From parse_gsc_rows().
	 * @return int Rows written.
	 */
	public static function store_gsc( $rows ) {
		global $wpdb;
		$table = LKBP_Topics::table( 'gsc' );
		$n     = 0;
		foreach ( array_chunk( $rows, 200 ) as $chunk ) {
			$values = array();
			$args   = array();
			foreach ( $chunk as $r ) {
				$ctr      = $r['impressions'] > 0 ? $r['clicks'] / $r['impressions'] : 0;
				$pos      = $r['impressions'] > 0 ? $r['pos_sum'] / $r['impressions'] : 0;
				$values[] = '(%s,%d,%d,%d,%f,%f)';
				array_push( $args, $r['day'], $r['post_id'], $r['clicks'], $r['impressions'], round( $ctr, 5 ), round( $pos, 2 ) );
			}
			$sql = 'INSERT INTO %i (day, post_id, clicks, impressions, ctr, position) VALUES ' . implode( ',', $values ) . ' ON DUPLICATE KEY UPDATE clicks = VALUES(clicks), impressions = VALUES(impressions), ctr = VALUES(ctr), position = VALUES(position)';
			$wpdb->query( $wpdb->prepare( $sql, array_merge( array( $table ), $args ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Own table; placeholders built for the batch.
			$n += count( $chunk );
		}
		return $n;
	}

	/**
	 * Write Analytics totals (keeps Search Console columns).
	 *
	 * @param array $rows From parse_ga4().
	 * @return int Rows written.
	 */
	public static function store_ga( $rows ) {
		global $wpdb;
		$table = LKBP_Topics::table( 'gsc' );
		$n     = 0;
		foreach ( array_chunk( $rows, 200 ) as $chunk ) {
			$values = array();
			$args   = array();
			foreach ( $chunk as $r ) {
				$values[] = '(%s,%d,%d,%d)';
				array_push( $args, $r['day'], $r['post_id'], $r['sessions'], $r['engaged'] );
			}
			$sql = 'INSERT INTO %i (day, post_id, sessions, engaged) VALUES ' . implode( ',', $values ) . ' ON DUPLICATE KEY UPDATE sessions = VALUES(sessions), engaged = VALUES(engaged)';
			$wpdb->query( $wpdb->prepare( $sql, array_merge( array( $table ), $args ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Own table; placeholders built for the batch.
			$n += count( $chunk );
		}
		return $n;
	}

	/**
	 * Save top searches per post.
	 *
	 * @param array $per_post From parse_gsc_queries().
	 */
	public static function store_queries( $per_post ) {
		foreach ( $per_post as $post => $queries ) {
			update_post_meta( $post, '_lkbp_gsc_queries', $queries );
		}
	}

	/* ------------------------------------------------------------------
	 * Sync (batched: one Google request per step).
	 * ------------------------------------------------------------------ */

	/**
	 * Plan the requests of a sync.
	 *
	 * @param bool $full Load the last 16 weeks (first sync) instead of the last few days.
	 * @return array Job.
	 */
	public static function plan( $full ) {
		$d     = self::data();
		$tasks = array();
		// Search Console data is final after about 3 days; refresh the last 5 days every time.
		$end   = gmdate( 'Y-m-d', time() - 2 * DAY_IN_SECONDS );
		$days  = $full || '' === $d['synced_until'] ? 112 : max( 5, (int) floor( ( time() - strtotime( $d['synced_until'] . ' UTC' ) ) / DAY_IN_SECONDS ) + 4 );
		$days  = min( 480, $days );
		$start = gmdate( 'Y-m-d', strtotime( $end . ' UTC' ) - ( $days - 1 ) * DAY_IN_SECONDS );
		if ( '' !== $d['gsc_site'] ) {
			// Windows of 14 days keep each answer small.
			for ( $t = strtotime( $start . ' UTC' ); $t <= strtotime( $end . ' UTC' ); $t += 14 * DAY_IN_SECONDS ) {
				$tasks[] = array(
					'type'  => 'gsc',
					'start' => gmdate( 'Y-m-d', $t ),
					'end'   => gmdate( 'Y-m-d', min( strtotime( $end . ' UTC' ), $t + 13 * DAY_IN_SECONDS ) ),
					'row'   => 0,
				);
			}
			$tasks[] = array(
				'type'  => 'queries',
				'start' => gmdate( 'Y-m-d', strtotime( $end . ' UTC' ) - 27 * DAY_IN_SECONDS ),
				'end'   => $end,
				'row'   => 0,
			);
		}
		if ( '' !== $d['ga4_property'] ) {
			$ga_end   = gmdate( 'Y-m-d', time() - DAY_IN_SECONDS );
			$ga_start = gmdate( 'Y-m-d', strtotime( $ga_end . ' UTC' ) - ( $days - 1 ) * DAY_IN_SECONDS );
			$tasks[]  = array(
				'type'  => 'ga',
				'start' => $ga_start,
				'end'   => $ga_end,
				'row'   => 0,
			);
		}
		return array(
			'tasks' => $tasks,
			'pos'   => 0,
			'end'   => $end,
			'rows'  => 0,
		);
	}

	/**
	 * One sync step (one request to Google).
	 *
	 * @param bool $restart Start a new sync.
	 * @param bool $full    Full history.
	 * @return array|WP_Error done, percent, message.
	 */
	public static function sync_step( $restart = false, $full = false ) {
		if ( ! self::connected() ) {
			return new WP_Error( 'lkbp_google_off', __( 'Connect Google first.', 'lekhana-blogger-pro' ) );
		}
		if ( ! LKBP_Topics::table_ready( 'gsc' ) ) {
			return new WP_Error( 'lkbp_tables', __( 'Blogger Pro is still setting up its database tables. Try again in a moment.', 'lekhana-blogger-pro' ) );
		}
		$job = get_option( self::JOB );
		if ( $restart || ! is_array( $job ) || ! isset( $job['tasks'] ) ) {
			$job = self::plan( $full );
		}
		if ( ! $job['tasks'] ) {
			delete_option( self::JOB );
			return new WP_Error( 'lkbp_google_props', __( 'Choose your Search Console site or GA4 property first.', 'lekhana-blogger-pro' ) );
		}
		$d    = self::data();
		$task = $job['tasks'][ $job['pos'] ];
		$more = false;
		if ( 'gsc' === $task['type'] || 'queries' === $task['type'] ) {
			$body = array(
				'startDate' => $task['start'],
				'endDate'   => $task['end'],
				'dimensions' => 'gsc' === $task['type'] ? array( 'date', 'page' ) : array( 'page', 'query' ),
				'rowLimit'  => 25000,
				'startRow'  => (int) $task['row'],
				'dataState' => 'all',
				'type'      => 'web',
			);
			$json = self::api( 'POST', self::GSC_API . 'sites/' . rawurlencode( $d['gsc_site'] ) . '/searchAnalytics/query', $body );
			if ( is_wp_error( $json ) ) {
				self::fail( $json );
				return $json;
			}
			$count = isset( $json['rows'] ) ? count( $json['rows'] ) : 0;
			if ( 'gsc' === $task['type'] ) {
				$job['rows'] += self::store_gsc( self::parse_gsc_rows( $json ) );
			} else {
				self::store_queries( self::parse_gsc_queries( $json ) );
			}
			$more = 25000 === $count;
		} else {
			$body = array(
				'dateRanges' => array(
					array(
						'startDate' => $task['start'],
						'endDate'   => $task['end'],
					),
				),
				'dimensions' => array( array( 'name' => 'date' ), array( 'name' => 'pagePath' ) ),
				'metrics'    => array( array( 'name' => 'sessions' ), array( 'name' => 'engagedSessions' ) ),
				'limit'      => 25000,
				'offset'     => (int) $task['row'],
			);
			$prop = preg_match( '/^properties\/\d+$/', $d['ga4_property'] ) ? $d['ga4_property'] : 'properties/' . preg_replace( '/\D/', '', $d['ga4_property'] );
			$json = self::api( 'POST', self::GA_DATA . $prop . ':runReport', $body );
			if ( is_wp_error( $json ) ) {
				self::fail( $json );
				return $json;
			}
			$job['rows'] += self::store_ga( self::parse_ga4( $json ) );
			$more         = isset( $json['rowCount'] ) && (int) $json['rowCount'] > (int) $task['row'] + 25000;
		}
		if ( $more ) {
			$job['tasks'][ $job['pos'] ]['row'] += 25000;
		} else {
			++$job['pos'];
		}
		if ( $job['pos'] >= count( $job['tasks'] ) ) {
			delete_option( self::JOB );
			self::save(
				array(
					'last_sync'    => time(),
					'last_error'   => '',
					'synced_until' => $job['end'],
				)
			);
			return array(
				'done'    => true,
				'percent' => 100,
				/* translators: %s: number of rows. */
				'message' => sprintf( __( 'Synced. %s daily rows saved.', 'lekhana-blogger-pro' ), number_format_i18n( $job['rows'] ) ),
			);
		}
		update_option( self::JOB, $job, false );
		return array(
			'done'    => false,
			'percent' => (int) floor( 100 * $job['pos'] / count( $job['tasks'] ) ),
			/* translators: 1: start date, 2: end date. */
			'message' => sprintf( __( 'Loading %1$s – %2$s…', 'lekhana-blogger-pro' ), $task['start'], $task['end'] ),
		);
	}

	/**
	 * Remember a sync error.
	 *
	 * @param WP_Error $e Error.
	 */
	private static function fail( $e ) {
		delete_option( self::JOB );
		self::save( array( 'last_error' => $e->get_error_message() ) );
	}

	/**
	 * Daily sync in the background.
	 */
	public static function cron() {
		if ( ! self::connected() || ! LKBP_Topics::table_ready( 'gsc' ) ) {
			return;
		}
		$until = time() + 40;
		$r     = self::sync_step( true );
		while ( is_array( $r ) && ! $r['done'] && time() < $until ) {
			$r = self::sync_step();
		}
	}

	/* ------------------------------------------------------------------
	 * CSV import (Search Console › Performance › Export › Download CSV).
	 * ------------------------------------------------------------------ */

	/**
	 * Read a number as Search Console writes it ("1,234", "1.234", "3.4%", "3,4 %", "12.3").
	 *
	 * @param string $v   Value.
	 * @param bool   $pct Percentage (returns a 0–1 fraction).
	 * @param bool   $int A whole number is expected (so "1,234" means 1234).
	 * @return float
	 */
	public static function number( $v, $pct = false, $int = false ) {
		$v      = trim( str_replace( array( "\xC2\xA0", ' ', "\xE2\x80\xAF", "'" ), '', (string) $v ) );
		$is_pct = false !== strpos( $v, '%' );
		$v      = str_replace( '%', '', $v );
		if ( preg_match( '/^-?\d{1,3}([.,]\d{3})+$/', $v ) && ( $int || ! preg_match( '/^-?\d{1,3}[.,]\d{3}$/', $v ) ) ) {
			// 1,234,567 or 1.234.567.
			$v = preg_replace( '/[.,]/', '', $v );
		} elseif ( preg_match( '/^-?\d+,\d+$/', $v ) ) {
			$v = str_replace( ',', '.', $v );
		} elseif ( preg_match( '/^-?\d{1,3}(,\d{3})+\.\d+$/', $v ) ) {
			$v = str_replace( ',', '', $v );
		} elseif ( preg_match( '/^-?\d{1,3}(\.\d{3})+,\d+$/', $v ) ) {
			$v = str_replace( array( '.', ',' ), array( '', '.' ), $v );
		}
		$n = (float) $v;
		return ( $pct || $is_pct ) ? $n / 100 : $n;
	}

	/**
	 * Parse a Search Console "Pages" CSV.
	 *
	 * Handles the normal export (Top pages, Clicks, Impressions, CTR, Position), the comparison export
	 * ("Last 28 days Clicks", "Previous 28 days Clicks", …), a UTF-8 byte order mark, comma/semicolon/tab
	 * separators and decimal commas.
	 *
	 * @param string $csv Text.
	 * @return array|WP_Error compare (bool), periods (labels), rows: list of [url, cur => [clicks, impressions, ctr, position], prev => same|null].
	 */
	public static function parse_pages_csv( $csv ) {
		$csv = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $csv );
		if ( '' === trim( $csv ) ) {
			return new WP_Error( 'lkbp_csv', __( 'The file is empty.', 'lekhana-blogger-pro' ) );
		}
		$first = strtok( $csv, "\n" );
		$delim = ',';
		foreach ( array( "\t", ';' ) as $d ) {
			if ( substr_count( $first, $d ) > substr_count( $first, $delim ) ) {
				$delim = $d;
			}
		}
		$lines = array();
		$fh    = fopen( 'php://memory', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- In-memory stream for the CSV parser.
		fwrite( $fh, $csv ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- In-memory stream.
		rewind( $fh );
		while ( false !== ( $line = fgetcsv( $fh, 0, $delim, '"', '\\' ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition -- Reading rows.
			if ( array( null ) !== $line ) {
				$lines[] = $line;
			}
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.
		if ( count( $lines ) < 2 ) {
			return new WP_Error( 'lkbp_csv', __( 'The file has no rows.', 'lekhana-blogger-pro' ) );
		}
		$head = array_map(
			static function ( $h ) {
				return strtolower( trim( (string) $h ) );
			},
			$lines[0]
		);
		// Column roles. Search Console labels in English; other languages are matched by common words.
		$names = array(
			'page'        => array( 'top pages', 'page', 'pages', 'url', 'landing page', 'seiten', 'páginas', 'pages principales', 'principales páginas', 'pagine', 'top-seiten' ),
			'clicks'      => array( 'clicks', 'klicks', 'clics', 'cliques', 'clic' ),
			'impressions' => array( 'impressions', 'impressionen', 'impresiones', 'impressões', 'impressioni' ),
			'ctr'         => array( 'ctr' ),
			'position'    => array( 'position', 'posición', 'posição', 'posizione', 'avg. position', 'average position' ),
		);
		$cols = array(
			'page'        => array(),
			'clicks'      => array(),
			'impressions' => array(),
			'ctr'         => array(),
			'position'    => array(),
		);
		$periods = array();
		foreach ( $head as $i => $h ) {
			foreach ( $names as $role => $words ) {
				foreach ( $words as $w ) {
					if ( $h === $w || ( 'page' !== $role && preg_match( '/(^|\s)' . preg_quote( $w, '/' ) . '$/u', $h ) ) ) {
						$cols[ $role ][] = $i;
						if ( 'clicks' === $role && $h !== $w ) {
							$periods[] = trim( substr( $lines[0][ $i ], 0, -strlen( $w ) ) );
						}
						break 2;
					}
				}
			}
		}
		if ( ! $cols['page'] ) {
			// The first column is the page in every Search Console export.
			$cols['page'] = array( 0 );
		}
		if ( ! $cols['clicks'] || ! $cols['impressions'] ) {
			return new WP_Error( 'lkbp_csv', __( 'This does not look like a Search Console "Pages" export: no Clicks and Impressions columns were found.', 'lekhana-blogger-pro' ) );
		}
		$compare = count( $cols['clicks'] ) >= 2;
		// Comparison exports list the newer period first; swap if a file has "Previous …" first.
		if ( $compare && preg_match( '/^(previous|prev|vorherige|anterior|précédente|precedente)/i', isset( $periods[0] ) ? $periods[0] : '' ) ) {
			foreach ( array( 'clicks', 'impressions', 'ctr', 'position' ) as $role ) {
				if ( count( $cols[ $role ] ) >= 2 ) {
					$cols[ $role ] = array( $cols[ $role ][1], $cols[ $role ][0] );
				}
			}
			$periods = array_reverse( $periods );
		}
		$rows    = array();
		$count   = count( $lines );
		for ( $i = 1; $i < $count; $i++ ) {
			$l   = $lines[ $i ];
			$url = isset( $l[ $cols['page'][0] ] ) ? trim( (string) $l[ $cols['page'][0] ] ) : '';
			if ( '' === $url || ! preg_match( '/^(https?:\/\/|\/)/i', $url ) ) {
				continue;
			}
			$get = static function ( $role, $n ) use ( $cols, $l ) {
				return isset( $cols[ $role ][ $n ], $l[ $cols[ $role ][ $n ] ] ) ? (string) $l[ $cols[ $role ][ $n ] ] : '';
			};
			$period = static function ( $n ) use ( $get ) {
				$clicks = self::number( $get( 'clicks', $n ), false, true );
				$impr   = self::number( $get( 'impressions', $n ), false, true );
				$ctr    = '' !== $get( 'ctr', $n ) ? self::number( $get( 'ctr', $n ), true ) : ( $impr > 0 ? $clicks / $impr : 0 );
				return array(
					'clicks'      => (int) round( $clicks ),
					'impressions' => (int) round( $impr ),
					'ctr'         => round( $ctr, 5 ),
					'position'    => round( self::number( $get( 'position', $n ) ), 2 ),
				);
			};
			$rows[] = array(
				'url'  => $url,
				'cur'  => $period( 0 ),
				'prev' => $compare ? $period( 1 ) : null,
			);
		}
		if ( ! $rows ) {
			return new WP_Error( 'lkbp_csv', __( 'No page addresses were found in the file.', 'lekhana-blogger-pro' ) );
		}
		return array(
			'compare' => $compare,
			'periods' => $periods,
			'rows'    => $rows,
		);
	}

	/**
	 * Take Pages.csv out of a Search Console ZIP export.
	 *
	 * @param string $file Path to the uploaded ZIP.
	 * @return string|WP_Error CSV text.
	 */
	public static function csv_from_zip( $file ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'lkbp_zip', __( 'This server cannot open ZIP files. Unzip the export and upload Pages.csv instead.', 'lekhana-blogger-pro' ) );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $file ) ) {
			return new WP_Error( 'lkbp_zip', __( 'The ZIP file could not be opened.', 'lekhana-blogger-pro' ) );
		}
		$csv = '';
		for ( $i = 0; $i < $zip->numFiles; $i++ ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive property.
			$name = (string) $zip->getNameIndex( $i );
			if ( preg_match( '/(^|\/)(pages|seiten|páginas|pagine)\.csv$/i', $name ) ) {
				$csv = (string) $zip->getFromIndex( $i );
				break;
			}
		}
		$zip->close();
		return '' !== $csv ? $csv : new WP_Error( 'lkbp_zip', __( 'No Pages.csv was found in the ZIP file.', 'lekhana-blogger-pro' ) );
	}

	/**
	 * Save an imported export.
	 *
	 * Search Console exports give totals for a period, not days. Each period total is stored on the period's
	 * last day, so "last 28 days vs the 28 days before" comparisons work when you export 28-day periods.
	 *
	 * @param array  $parsed From parse_pages_csv().
	 * @param string $end    Last day of the (current) period, Y-m-d.
	 * @param int    $days   Length of the period in days.
	 * @return array matched, unmatched, rows.
	 */
	public static function import( $parsed, $end, $days ) {
		$cur     = array();
		$prev    = array();
		$matched = 0;
		$missed  = array();
		$prev_end = gmdate( 'Y-m-d', strtotime( $end . ' UTC' ) - $days * DAY_IN_SECONDS );
		foreach ( $parsed['rows'] as $r ) {
			$post = self::post_id( $r['url'] );
			if ( ! $post ) {
				if ( count( $missed ) < 20 ) {
					$missed[] = $r['url'];
				}
				continue;
			}
			++$matched;
			foreach ( array( 'cur', 'prev' ) as $which ) {
				if ( empty( $r[ $which ] ) ) {
					continue;
				}
				$day = 'cur' === $which ? $end : $prev_end;
				$k   = $day . '|' . $post;
				$ref = 'cur' === $which ? $cur : $prev;
				if ( ! isset( $ref[ $k ] ) ) {
					$ref[ $k ] = array(
						'day'         => $day,
						'post_id'     => $post,
						'clicks'      => 0,
						'impressions' => 0,
						'pos_sum'     => 0.0,
					);
				}
				$ref[ $k ]['clicks']      += $r[ $which ]['clicks'];
				$ref[ $k ]['impressions'] += $r[ $which ]['impressions'];
				$ref[ $k ]['pos_sum']     += $r[ $which ]['position'] * max( 1, $r[ $which ]['impressions'] );
				if ( 'cur' === $which ) {
					$cur = $ref;
				} else {
					$prev = $ref;
				}
			}
		}
		$n = self::store_gsc( $cur ) + self::store_gsc( $prev );
		$imports   = (array) get_option( 'lkbp_gsc_imports', array() );
		$imports[] = array(
			'time'    => time(),
			'end'     => $end,
			'days'    => $days,
			'compare' => (bool) $parsed['compare'],
			'pages'   => $matched,
		);
		update_option( 'lkbp_gsc_imports', array_slice( $imports, -20 ), false );
		return array(
			'matched'   => $matched,
			'unmatched' => $missed,
			'rows'      => $n,
		);
	}

	/* ------------------------------------------------------------------
	 * Admin screen.
	 * ------------------------------------------------------------------ */

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-google', __( 'Google Search Console and Analytics', 'lekhana-blogger-pro' ), __( 'Google data', 'lekhana-blogger-pro' ), 'manage_options', array( __CLASS__, 'render' ), 46 );
	}

	/**
	 * Assets.
	 */
	public static function admin_assets() {
		if ( class_exists( 'Lekhana_Admin' ) && Lekhana_Admin::is_screen( array( 'lekhana-google' ) ) ) {
			LKBP_Topics::enqueue();
		}
	}

	/**
	 * Save the client form, connect, disconnect, choose properties, import.
	 */
	public static function handle_form() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-blogger-pro' ) );
		}
		check_admin_referer( 'lkbp_google' );
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$back = admin_url( 'admin.php?page=lekhana-google' );
		$msg  = 'saved';
		switch ( $do ) {
			case 'client':
				$id     = isset( $_POST['client_id'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['client_id'] ) ) ) : '';
				$secret = isset( $_POST['client_secret'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['client_secret'] ) ) ) : '';
				$d      = self::data();
				$set    = array( 'client_id' => $id );
				if ( '' !== $secret ) {
					$set['client_secret'] = self::enc( $secret );
				}
				if ( $id !== $d['client_id'] && self::connected() ) {
					// Another client: the old tokens belong to the old one.
					self::disconnect();
				}
				self::save( $set );
				break;
			case 'connect':
				if ( ! self::has_client() ) {
					wp_safe_redirect( add_query_arg( 'lekhana_msg', 'error', $back ) );
					exit;
				}
				wp_redirect( self::auth_url() ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Google's consent page is on another domain.
				exit;
			case 'disconnect':
				self::disconnect();
				$msg = 'done';
				break;
			case 'forget':
				self::disconnect();
				delete_option( self::OPTION );
				delete_transient( 'lkbp_google_props' );
				$msg = 'deleted';
				break;
			case 'props':
				$site = isset( $_POST['gsc_site'] ) ? sanitize_text_field( wp_unslash( $_POST['gsc_site'] ) ) : '';
				$ga   = isset( $_POST['ga4_property'] ) ? sanitize_text_field( wp_unslash( $_POST['ga4_property'] ) ) : '';
				$ga   = '' === $ga ? '' : ( preg_match( '/^properties\/\d+$/', $ga ) ? $ga : ( preg_replace( '/\D/', '', $ga ) ? 'properties/' . preg_replace( '/\D/', '', $ga ) : '' ) );
				self::save(
					array(
						'gsc_site'     => $site,
						'ga4_property' => $ga,
					)
				);
				break;
			case 'import':
				$msg = self::handle_import();
				break;
		}
		wp_safe_redirect( add_query_arg( 'lekhana_msg', $msg, $back ) );
		exit;
	}

	/**
	 * Handle a CSV/ZIP upload.
	 *
	 * @return string Message key.
	 */
	private static function handle_import() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in handle_form().
		if ( empty( $_FILES['csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['csv']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary upload path checked with is_uploaded_file().
			set_transient( 'lkbp_import_result_' . get_current_user_id(), array( 'error' => __( 'Choose a file to upload.', 'lekhana-blogger-pro' ) ), 300 );
			return 'error';
		}
		$tmp  = $_FILES['csv']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary upload path checked with is_uploaded_file().
		$name = isset( $_FILES['csv']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['csv']['name'] ) ) : '';
		$end  = isset( $_POST['end'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_POST['end'] ) ) ) ? sanitize_text_field( wp_unslash( $_POST['end'] ) ) : gmdate( 'Y-m-d', time() - DAY_IN_SECONDS );
		$days = isset( $_POST['days'] ) ? max( 1, min( 480, absint( $_POST['days'] ) ) ) : 28;
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( ! LKBP_Topics::table_ready( 'gsc' ) ) {
			set_transient( 'lkbp_import_result_' . get_current_user_id(), array( 'error' => __( 'Blogger Pro is still setting up its database tables. Try again in a moment.', 'lekhana-blogger-pro' ) ), 300 );
			return 'error';
		}
		$text = preg_match( '/\.zip$/i', $name ) ? self::csv_from_zip( $tmp ) : file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the uploaded file.
		$res  = is_wp_error( $text ) ? $text : self::parse_pages_csv( $text );
		if ( is_wp_error( $res ) ) {
			set_transient( 'lkbp_import_result_' . get_current_user_id(), array( 'error' => $res->get_error_message() ), 300 );
			return 'error';
		}
		$out            = self::import( $res, $end, $days );
		$out['compare'] = $res['compare'];
		$out['total']   = count( $res['rows'] );
		set_transient( 'lkbp_import_result_' . get_current_user_id(), $out, 300 );
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( 0, 'gsc_import', array( 'pages' => $out['matched'], 'end' => $end, 'days' => $days ), 'site' );
		}
		return 'done';
	}

	/**
	 * Print the screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$d      = self::data();
		$conn   = self::connected();
		$client = self::has_client();
		$props  = $conn ? self::properties() : null;
		$import = get_transient( 'lkbp_import_result_' . get_current_user_id() );
		delete_transient( 'lkbp_import_result_' . get_current_user_id() );
		$flag = isset( $_GET['lkbp_g'] ) ? sanitize_key( wp_unslash( $_GET['lkbp_g'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Message only.
		?>
		<div class="wrap lekhana-wrap lkbp-intel" data-lkbp-screen="google">
			<?php Lekhana_Admin::header( __( 'Google Search Console and Analytics', 'lekhana-blogger-pro' ), __( 'See which articles Google sends readers to, and which ones are losing them.', 'lekhana-blogger-pro' ) ); ?>
			<?php if ( 'connected' === $flag ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Google is connected. Check the properties below, then click "Sync now".', 'lekhana-blogger-pro' ); ?></p></div>
			<?php endif; ?>
			<?php if ( '' !== $d['last_error'] ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $d['last_error'] ); ?></p></div>
			<?php endif; ?>
			<?php if ( is_array( $import ) ) : ?>
				<?php if ( isset( $import['error'] ) ) : ?>
					<div class="notice notice-error"><p><?php echo esc_html( $import['error'] ); ?></p></div>
				<?php else : ?>
					<div class="notice notice-success"><p>
						<?php
						/* translators: 1: matched pages, 2: pages in file. */
						echo esc_html( sprintf( __( 'Imported: %1$d of %2$d pages in the file are articles on this site.', 'lekhana-blogger-pro' ), $import['matched'], $import['total'] ) );
						if ( $import['compare'] ) {
							echo ' ' . esc_html__( 'Both periods of the comparison were saved.', 'lekhana-blogger-pro' );
						}
						?>
					</p>
					<?php if ( ! empty( $import['unmatched'] ) ) : ?>
						<details><summary><?php esc_html_e( 'Pages that are not articles here (home page, categories, other sites…)', 'lekhana-blogger-pro' ); ?></summary><ul>
						<?php foreach ( $import['unmatched'] as $u ) : ?>
							<li><code><?php echo esc_html( $u ); ?></code></li>
						<?php endforeach; ?>
						</ul></details>
					<?php endif; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<div class="lekhana-grid lekhana-grid--2 lkbp-google">
				<div>
					<div class="lekhana-card">
						<h2><?php esc_html_e( 'Connection', 'lekhana-blogger-pro' ); ?>
							<?php if ( $conn ) : ?>
								<span class="lekhana-badge lekhana-badge--ok"><?php esc_html_e( 'Connected', 'lekhana-blogger-pro' ); ?></span>
							<?php elseif ( $client ) : ?>
								<span class="lekhana-badge lekhana-badge--warn"><?php esc_html_e( 'Not connected', 'lekhana-blogger-pro' ); ?></span>
							<?php else : ?>
								<span class="lekhana-badge"><?php esc_html_e( 'Not set up', 'lekhana-blogger-pro' ); ?></span>
							<?php endif; ?>
						</h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'lkbp_google' ); ?>
							<input type="hidden" name="action" value="lkbp_google" />
							<input type="hidden" name="do" value="client" />
							<div class="lekhana-field">
								<label class="lekhana-label" for="lkbp-g-redirect"><?php esc_html_e( 'Redirect address', 'lekhana-blogger-pro' ); ?></label>
								<div>
									<div class="lekhana-row"><input id="lkbp-g-redirect" type="text" readonly class="large-text code" value="<?php echo esc_attr( self::redirect_uri() ); ?>" /><button type="button" class="button" data-lkbp-copy="#lkbp-g-redirect"><?php esc_html_e( 'Copy', 'lekhana-blogger-pro' ); ?></button></div>
									<p class="lekhana-help"><?php esc_html_e( 'Paste this into "Authorized redirect URIs" of your OAuth client (step 4 of the guide).', 'lekhana-blogger-pro' ); ?></p>
								</div>
							</div>
							<div class="lekhana-field">
								<label class="lekhana-label" for="lkbp-g-id"><?php esc_html_e( 'Client ID', 'lekhana-blogger-pro' ); ?></label>
								<input id="lkbp-g-id" type="text" class="large-text code" name="client_id" value="<?php echo esc_attr( $d['client_id'] ); ?>" placeholder="1234567890-abc123.apps.googleusercontent.com" autocomplete="off" />
							</div>
							<div class="lekhana-field">
								<label class="lekhana-label" for="lkbp-g-secret"><?php esc_html_e( 'Client secret', 'lekhana-blogger-pro' ); ?></label>
								<div>
									<input id="lkbp-g-secret" type="password" class="large-text code" name="client_secret" value="" autocomplete="off" placeholder="<?php echo '' !== $d['client_secret'] ? esc_attr__( 'Saved (encrypted). Type a new secret to replace it.', 'lekhana-blogger-pro' ) : 'GOCSPX-…'; ?>" />
									<p class="lekhana-help"><?php esc_html_e( 'Stored encrypted with this site\'s security keys.', 'lekhana-blogger-pro' ); ?></p>
								</div>
							</div>
							<p><button type="submit" class="button"><?php esc_html_e( 'Save client', 'lekhana-blogger-pro' ); ?></button></p>
						</form>
						<?php if ( $client ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lekhana-row">
								<?php wp_nonce_field( 'lkbp_google' ); ?>
								<input type="hidden" name="action" value="lkbp_google" />
								<?php if ( $conn ) : ?>
									<button type="submit" name="do" value="disconnect" class="button" onclick="return confirm(this.dataset.confirm)" data-confirm="<?php esc_attr_e( 'Disconnect Google? Data already synced stays.', 'lekhana-blogger-pro' ); ?>"><?php esc_html_e( 'Disconnect', 'lekhana-blogger-pro' ); ?></button>
									<button type="submit" name="do" value="connect" class="button-link"><?php esc_html_e( 'Connect again (another account)', 'lekhana-blogger-pro' ); ?></button>
								<?php else : ?>
									<button type="submit" name="do" value="connect" class="button button-primary"><?php esc_html_e( 'Connect with Google', 'lekhana-blogger-pro' ); ?></button>
								<?php endif; ?>
								<button type="submit" name="do" value="forget" class="button-link-delete" onclick="return confirm(this.dataset.confirm)" data-confirm="<?php esc_attr_e( 'Remove the client ID, secret and connection from this site?', 'lekhana-blogger-pro' ); ?>"><?php esc_html_e( 'Remove all Google settings', 'lekhana-blogger-pro' ); ?></button>
							</form>
						<?php endif; ?>
					</div>

					<?php if ( $conn ) : ?>
						<div class="lekhana-card">
							<h2><?php esc_html_e( 'Properties', 'lekhana-blogger-pro' ); ?></h2>
							<?php foreach ( $props['errors'] as $e ) : ?>
								<div class="notice notice-warning inline"><p><?php echo esc_html( $e ); ?></p></div>
							<?php endforeach; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'lkbp_google' ); ?>
								<input type="hidden" name="action" value="lkbp_google" />
								<input type="hidden" name="do" value="props" />
								<div class="lekhana-field">
									<label class="lekhana-label" for="lkbp-g-site"><?php esc_html_e( 'Search Console site', 'lekhana-blogger-pro' ); ?></label>
									<select id="lkbp-g-site" name="gsc_site">
										<option value=""><?php esc_html_e( '— Do not use Search Console —', 'lekhana-blogger-pro' ); ?></option>
										<?php foreach ( $props['sites'] as $s ) : ?>
											<option value="<?php echo esc_attr( $s['url'] ); ?>" <?php selected( $d['gsc_site'], $s['url'] ); ?>><?php echo esc_html( $s['url'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="lekhana-field">
									<label class="lekhana-label" for="lkbp-g-ga"><?php esc_html_e( 'GA4 property', 'lekhana-blogger-pro' ); ?></label>
									<div>
										<?php if ( $props['properties'] ) : ?>
											<select id="lkbp-g-ga" name="ga4_property">
												<option value=""><?php esc_html_e( '— Do not use Analytics —', 'lekhana-blogger-pro' ); ?></option>
												<?php foreach ( $props['properties'] as $p ) : ?>
													<option value="<?php echo esc_attr( $p['id'] ); ?>" <?php selected( $d['ga4_property'], $p['id'] ); ?>><?php echo esc_html( $p['name'] . ' (' . str_replace( 'properties/', '', $p['id'] ) . ')' . ( '' !== $p['account'] ? ' – ' . $p['account'] : '' ) ); ?></option>
												<?php endforeach; ?>
											</select>
										<?php else : ?>
											<input id="lkbp-g-ga" type="text" name="ga4_property" value="<?php echo esc_attr( str_replace( 'properties/', '', $d['ga4_property'] ) ); ?>" placeholder="123456789" class="regular-text" />
											<p class="lekhana-help"><?php esc_html_e( 'Your property ID: in Google Analytics, Admin › Property details.', 'lekhana-blogger-pro' ); ?></p>
										<?php endif; ?>
									</div>
								</div>
								<p><button type="submit" class="button"><?php esc_html_e( 'Save properties', 'lekhana-blogger-pro' ); ?></button></p>
							</form>
						</div>
						<div class="lekhana-card">
							<h2><?php esc_html_e( 'Sync', 'lekhana-blogger-pro' ); ?></h2>
							<p>
								<?php
								echo $d['last_sync']
									/* translators: 1: time ago, 2: date of the newest data. */
									? esc_html( sprintf( __( 'Last sync %1$s ago (data up to %2$s). New data is loaded every day.', 'lekhana-blogger-pro' ), human_time_diff( (int) $d['last_sync'] ), $d['synced_until'] ) )
									: esc_html__( 'Not synced yet. The first sync loads the last 16 weeks.', 'lekhana-blogger-pro' );
								?>
							</p>
							<div class="lkbp-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><p class="lkbp-progress__text lekhana-muted"></p></div>
							<p class="lekhana-row">
								<button type="button" class="button button-primary" data-lkbp-run="google/sync"><?php esc_html_e( 'Sync now', 'lekhana-blogger-pro' ); ?></button>
								<button type="button" class="button" data-lkbp-run="google/sync" data-full="1"><?php esc_html_e( 'Reload the last 16 weeks', 'lekhana-blogger-pro' ); ?></button>
								<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-performance' ) ); ?>"><?php esc_html_e( 'See article performance →', 'lekhana-blogger-pro' ); ?></a>
							</p>
						</div>
					<?php endif; ?>

					<div class="lekhana-card">
						<h2><?php esc_html_e( 'No Google account connection? Import a file instead', 'lekhana-blogger-pro' ); ?></h2>
						<ol class="lkbp-steps">
							<li><?php esc_html_e( 'In Google Search Console, open Performance › Search results.', 'lekhana-blogger-pro' ); ?></li>
							<li><?php esc_html_e( 'Choose a date range, for example "Last 28 days". To see which articles are losing clicks, use "Compare" › "Compare last 28 days to previous period".', 'lekhana-blogger-pro' ); ?></li>
							<li><?php esc_html_e( 'Click Export › Download CSV. Upload the ZIP file as it is, or the Pages.csv inside it.', 'lekhana-blogger-pro' ); ?></li>
						</ol>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
							<?php wp_nonce_field( 'lkbp_google' ); ?>
							<input type="hidden" name="action" value="lkbp_google" />
							<input type="hidden" name="do" value="import" />
							<div class="lekhana-field">
								<label class="lekhana-label" for="lkbp-g-csv"><?php esc_html_e( 'Export file', 'lekhana-blogger-pro' ); ?></label>
								<input id="lkbp-g-csv" type="file" name="csv" accept=".csv,.zip,text/csv,application/zip" required />
							</div>
							<div class="lekhana-field">
								<label class="lekhana-label" for="lkbp-g-end"><?php esc_html_e( 'Last day in the export', 'lekhana-blogger-pro' ); ?></label>
								<div>
									<input id="lkbp-g-end" type="date" name="end" value="<?php echo esc_attr( gmdate( 'Y-m-d', time() - 2 * DAY_IN_SECONDS ) ); ?>" />
									<p class="lekhana-help"><?php esc_html_e( 'Search Console\'s "Last 28 days" usually ends two days before today.', 'lekhana-blogger-pro' ); ?></p>
								</div>
							</div>
							<div class="lekhana-field">
								<label class="lekhana-label" for="lkbp-g-days"><?php esc_html_e( 'Days in the period', 'lekhana-blogger-pro' ); ?></label>
								<div><input id="lkbp-g-days" type="number" name="days" value="28" min="1" max="480" class="small-text" /> <span class="lekhana-muted"><?php esc_html_e( 'For a comparison export: the length of each period.', 'lekhana-blogger-pro' ); ?></span></div>
							</div>
							<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Import', 'lekhana-blogger-pro' ); ?></button></p>
						</form>
					</div>
				</div>

				<div class="lekhana-card lkbp-guide">
					<h2><?php esc_html_e( 'Setup guide (about 10 minutes, once)', 'lekhana-blogger-pro' ); ?></h2>
					<p><?php esc_html_e( 'Lekhana talks to Google through your own Google Cloud "OAuth client". Your data goes straight from Google to this site – it never passes through Laghavi Digital. Google does not charge for this.', 'lekhana-blogger-pro' ); ?></p>
					<ol class="lkbp-steps">
						<li>
							<strong><?php esc_html_e( 'Create a project.', 'lekhana-blogger-pro' ); ?></strong>
							<?php esc_html_e( 'Go to console.cloud.google.com, sign in with the Google account that can see your Search Console and Analytics, and create a new project (for example "My blog data").', 'lekhana-blogger-pro' ); ?>
						</li>
						<li>
							<strong><?php esc_html_e( 'Switch on three APIs.', 'lekhana-blogger-pro' ); ?></strong>
							<?php esc_html_e( 'In APIs & Services › Library, search for and enable: "Google Search Console API", "Google Analytics Data API" and "Google Analytics Admin API".', 'lekhana-blogger-pro' ); ?>
						</li>
						<li>
							<strong><?php esc_html_e( 'Set up the consent screen.', 'lekhana-blogger-pro' ); ?></strong>
							<?php esc_html_e( 'In Google Auth Platform (or APIs & Services › OAuth consent screen): choose "External", give the app a name and your email address. Under Audience, add your own Google account as a test user. Then click "Publish app" so the connection does not stop after 7 days – you do not need Google\'s verification for your own use; Google will show a "not verified" warning that you can pass with Advanced › Continue.', 'lekhana-blogger-pro' ); ?>
						</li>
						<li>
							<strong><?php esc_html_e( 'Create the OAuth client.', 'lekhana-blogger-pro' ); ?></strong>
							<?php esc_html_e( 'In Clients (or Credentials › Create credentials › OAuth client ID) choose "Web application". Under "Authorized redirect URIs" add the redirect address shown on the left, exactly as it is. Click Create.', 'lekhana-blogger-pro' ); ?>
						</li>
						<li>
							<strong><?php esc_html_e( 'Copy the ID and secret.', 'lekhana-blogger-pro' ); ?></strong>
							<?php esc_html_e( 'Paste the Client ID and Client secret into the boxes on the left and click "Save client".', 'lekhana-blogger-pro' ); ?>
						</li>
						<li>
							<strong><?php esc_html_e( 'Connect.', 'lekhana-blogger-pro' ); ?></strong>
							<?php esc_html_e( 'Click "Connect with Google", choose your account and allow read-only access to Search Console and Analytics. You come back here, and your site is picked automatically.', 'lekhana-blogger-pro' ); ?>
						</li>
					</ol>
					<p class="lekhana-help"><?php esc_html_e( 'Read-only: Lekhana can only read your reports; it cannot change anything in your Google accounts. Disconnect any time here or in your Google account under Security › Third-party access.', 'lekhana-blogger-pro' ); ?></p>
					<p class="lekhana-help"><?php esc_html_e( 'Search Console shows data from about 3 days ago. Analytics engagement uses "engaged sessions" (visits longer than 10 seconds, with 2+ pages or a conversion).', 'lekhana-blogger-pro' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		register_rest_route(
			'lkbp/v1',
			'/google/sync',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => static function ( WP_REST_Request $r ) {
					return self::sync_step( (bool) $r->get_param( 'restart' ), (bool) $r->get_param( 'full' ) );
				},
			)
		);
	}
}
