<?php
/**
 * Front-end REST routes: the visitor's choice, the Google answer, return visits and withdrawal.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST API.
 */
class Parichaya_Rest {

	const NS = 'parichaya/v1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Routes. They are public: visitors are not logged in. Each is rate-limited per IP.
	 */
	public static function routes() {
		$open = '__return_true';
		register_rest_route(
			self::NS,
			'/decide',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'decide' ),
				'args'                => array(
					'choice' => array(
						'type'     => 'string',
						'enum'     => array( 'allow', 'deny' ),
						'required' => true,
					),
					'page'   => array( 'type' => 'string' ),
					'email'  => array( 'type' => 'string' ),
					'name'   => array( 'type' => 'string' ),
					'first'  => array( 'type' => 'string' ),
					'last'   => array( 'type' => 'string' ),
					'phone'  => array( 'type' => 'string' ),
					'sync'   => array( 'type' => 'boolean' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/google',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'google' ),
				'args'                => array(
					'credential' => array(
						'type'     => 'string',
						'required' => true,
					),
					'page'       => array( 'type' => 'string' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/oauth/start',
			array(
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'oauth_start' ),
				'args'                => array(
					'provider' => array(
						'type'     => 'string',
						'enum'     => array_keys( Parichaya_Oauth::providers() ),
						'required' => true,
					),
					'page'     => array( 'type' => 'string' ),
					'mode'     => array( 'type' => 'string' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/oauth/(?P<provider>microsoft|apple|yahoo)',
			array(
				'methods'             => array( 'GET', 'POST' ),
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'oauth_back' ),
			)
		);
		register_rest_route(
			self::NS,
			'/none',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'none' ),
			)
		);
		register_rest_route(
			self::NS,
			'/view',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'view' ),
				'args'                => array(
					'kind' => array(
						'type' => 'string',
						'enum' => array( 'shown', 'closed' ),
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/seen',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'seen' ),
			)
		);
		register_rest_route(
			self::NS,
			'/me',
			array(
				'methods'             => 'GET',
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'me' ),
			)
		);
		register_rest_route(
			self::NS,
			'/withdraw',
			array(
				'methods'             => 'POST',
				'permission_callback' => $open,
				'callback'            => array( __CLASS__, 'withdraw' ),
			)
		);
	}

	/**
	 * Hashed visitor IP for rate limits (the IP itself is never stored).
	 *
	 * @return string
	 */
	private static function ip_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 16 );
	}

	/**
	 * Allow at most $max calls per hour per IP for a bucket.
	 *
	 * @param string $bucket Name.
	 * @param int    $max    Calls.
	 * @return bool True when over the limit.
	 */
	private static function limited( $bucket, $max ) {
		$key = 'parichaya_rl_' . $bucket . '_' . self::ip_key();
		$n   = (int) get_transient( $key );
		if ( $n >= $max ) {
			return true;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return false;
	}

	/**
	 * Rate-limit error.
	 *
	 * @return WP_Error
	 */
	private static function too_many() {
		return new WP_Error( 'parichaya_rate', __( 'Too many requests. Please try again later.', 'parichaya' ), array( 'status' => 429 ) );
	}

	/**
	 * Details this website already has about the visitor, in order of trust.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|null email, name, source, verified, user_id.
	 */
	public static function known( $req ) {
		$s = Parichaya_Settings::all();
		// 1. Logged in.
		$user = wp_get_current_user();
		if ( $s['src_account'] && $user && $user->exists() && is_email( $user->user_email ) ) {
			$name  = trim( $user->first_name . ' ' . $user->last_name );
			$phone = (string) get_user_meta( $user->ID, 'billing_phone', true );
			return array(
				'email'      => $user->user_email,
				'name'       => '' !== $name ? $name : $user->display_name,
				'first_name' => $user->first_name,
				'last_name'  => $user->last_name,
				'phone'      => '' !== $phone ? $phone : (string) get_user_meta( $user->ID, 'phone', true ),
				'source'     => class_exists( 'WooCommerce' ) && in_array( 'customer', (array) $user->roles, true ) ? 'woocommerce' : 'account',
				'verified'   => 1,
				'user_id'    => $user->ID,
			);
		}
		// 2. A WooCommerce guest who already gave a billing email in this browser.
		if ( $s['src_woocommerce'] && function_exists( 'WC' ) ) {
			$wc = self::woo_guest();
			if ( $wc ) {
				return $wc;
			}
		}
		// 3. Name and email WordPress saved when the visitor commented and ticked "Save my name".
		if ( $s['src_comment'] && defined( 'COOKIEHASH' ) ) {
			$email = isset( $_COOKIE[ 'comment_author_email_' . COOKIEHASH ] ) ? sanitize_email( wp_unslash( $_COOKIE[ 'comment_author_email_' . COOKIEHASH ] ) ) : '';
			if ( is_email( $email ) ) {
				return array(
					'email'    => $email,
					'name'     => isset( $_COOKIE[ 'comment_author_' . COOKIEHASH ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ 'comment_author_' . COOKIEHASH ] ) ) : '',
					'source'   => 'comment',
					'verified' => 0,
				);
			}
		}
		// 4. Arrived from a newsletter link that carried the reader's email.
		if ( $s['src_email_link'] ) {
			$email = sanitize_email( (string) $req->get_param( 'email' ) );
			if ( is_email( $email ) ) {
				return array(
					'email'      => $email,
					'name'       => sanitize_text_field( (string) $req->get_param( 'name' ) ),
					'first_name' => sanitize_text_field( (string) $req->get_param( 'first' ) ),
					'last_name'  => sanitize_text_field( (string) $req->get_param( 'last' ) ),
					'phone'      => sanitize_text_field( (string) $req->get_param( 'phone' ) ),
					'source'     => 'email_link',
					'verified'   => 0,
				);
			}
		}
		return null;
	}

	/**
	 * WooCommerce guest customer from the store's own session cookie.
	 *
	 * @return array|null
	 */
	private static function woo_guest() {
		try {
			if ( ! WC()->session && method_exists( WC(), 'initialize_session' ) ) {
				WC()->initialize_session();
			}
			if ( ! WC()->session ) {
				return null;
			}
			$customer = WC()->session->get( 'customer' );
			$email    = is_array( $customer ) && isset( $customer['email'] ) ? sanitize_email( $customer['email'] ) : '';
			if ( ! is_email( $email ) ) {
				return null;
			}
			$first = isset( $customer['first_name'] ) ? $customer['first_name'] : '';
			$last  = isset( $customer['last_name'] ) ? $customer['last_name'] : '';
			return array(
				'email'      => $email,
				'name'       => sanitize_text_field( trim( $first . ' ' . $last ) ),
				'first_name' => $first,
				'last_name'  => $last,
				'phone'      => isset( $customer['phone'] ) ? (string) $customer['phone'] : '',
				'source'     => 'woocommerce',
				'verified'   => 0,
			);
		} catch ( Exception $e ) {
			return null;
		}
	}

	/**
	 * First name for the thank-you line.
	 *
	 * @param string $name Full name.
	 * @return string
	 */
	private static function first( $name ) {
		$parts = preg_split( '/\s+/', trim( (string) $name ) );
		return $parts && '' !== $parts[0] ? $parts[0] : '';
	}

	/**
	 * Page the visitor was on.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return string
	 */
	private static function page( $req ) {
		$page = esc_url_raw( (string) $req->get_param( 'page' ) );
		return 0 === strpos( $page, home_url() ) ? $page : '';
	}

	/**
	 * Allow or Deny.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function decide( $req ) {
		if ( ! Parichaya_Settings::get( 'enabled' ) ) {
			return new WP_Error( 'parichaya_off', __( 'Not available.', 'parichaya' ), array( 'status' => 403 ) );
		}
		if ( self::limited( 'decide', 30 ) ) {
			return self::too_many();
		}
		$page = self::page( $req );
		if ( ! $req->get_param( 'sync' ) ) {
			Parichaya_Store::count( 'answered' );
		}
		if ( 'deny' === $req->get_param( 'choice' ) ) {
			Parichaya_Store::log( 'deny', '', $page );
			return array( 'status' => 'denied' );
		}
		$known = self::known( $req );
		if ( $known ) {
			$known['page'] = $page;
			$id            = Parichaya_Store::save_visitor( $known );
			if ( $id ) {
				Parichaya_Store::set_cookie( $id );
				return array(
					'status' => 'saved',
					'first'  => ! empty( $known['first_name'] ) ? $known['first_name'] : self::first( $known['name'] ),
				);
			}
		}
		$sync   = (bool) $req->get_param( 'sync' );
		$others = Parichaya_Oauth::ready_providers();
		if ( Parichaya_Google::ready() ) {
			return array(
				'status' => 'google',
				'client' => Parichaya_Settings::get( 'google_client' ),
				'nonce'  => Parichaya_Google::nonce(),
				'script' => Parichaya_Google::SCRIPT,
				'others' => $sync ? array() : self::others( $others ),
			);
		}
		if ( $sync ) {
			return array( 'status' => 'none' );
		}
		if ( $others ) {
			return array(
				'status' => 'others',
				'others' => self::others( $others ),
			);
		}
		Parichaya_Store::log( 'none', '', $page );
		return array( 'status' => 'none' );
	}

	/**
	 * Other providers for the popup: key and button text.
	 *
	 * @param string[] $keys Providers.
	 * @return array
	 */
	private static function others( $keys ) {
		$out = array();
		foreach ( $keys as $k ) {
			$out[] = array(
				'id'    => $k,
				/* translators: %s: Microsoft, Apple or Yahoo. */
				'label' => sprintf( __( 'Continue with %s', 'parichaya' ), Parichaya_Oauth::label( $k ) ),
				'name'  => Parichaya_Oauth::label( $k ),
			);
		}
		return $out;
	}

	/**
	 * Send the visitor's window to Microsoft, Apple or Yahoo.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function oauth_start( $req ) {
		$p = (string) $req->get_param( 'provider' );
		if ( ! Parichaya_Settings::get( 'enabled' ) || ! Parichaya_Oauth::ready( $p ) ) {
			return new WP_Error( 'parichaya_off', __( 'Not available.', 'parichaya' ), array( 'status' => 403 ) );
		}
		if ( self::limited( 'oauth', 30 ) ) {
			return self::too_many();
		}
		$url = Parichaya_Oauth::start( $p, self::page( $req ), (string) $req->get_param( 'mode' ) );
		$res = new WP_REST_Response( null, 302 );
		$res->header( 'Location', $url );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/**
	 * The provider sends the visitor back here.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function oauth_back( $req ) {
		$p = (string) $req['provider'];
		if ( self::limited( 'oauth_back', 30 ) || ! Parichaya_Oauth::ready( $p ) ) {
			Parichaya_Oauth::respond(
				array(
					'status' => 'none',
					'first'  => '',
					'page'   => '',
					'mode'   => 'popup',
				)
			);
		}
		Parichaya_Oauth::respond( Parichaya_Oauth::finish( $p, $req->get_params() ) );
	}

	/**
	 * Google's signed answer.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function google( $req ) {
		if ( ! Parichaya_Google::ready() ) {
			return new WP_Error( 'parichaya_off', __( 'Not available.', 'parichaya' ), array( 'status' => 403 ) );
		}
		if ( self::limited( 'google', 20 ) ) {
			return self::too_many();
		}
		$info = Parichaya_Google::verify( (string) $req->get_param( 'credential' ) );
		if ( is_wp_error( $info ) ) {
			$info->add_data( array( 'status' => 400 ) );
			return $info;
		}
		$user_id = self::maybe_account( $info );
		$id      = Parichaya_Store::save_visitor(
			array(
				'email'      => $info['email'],
				'name'       => $info['name'],
				'first_name' => $info['first_name'],
				'last_name'  => $info['last_name'],
				'hd'         => $info['hd'],
				'source'     => 'google',
				'verified'   => 1,
				'google_sub' => $info['sub'],
				'user_id'    => $user_id,
				'page'       => self::page( $req ),
			)
		);
		if ( ! $id ) {
			return new WP_Error( 'parichaya_save', __( 'Could not save. Please try again.', 'parichaya' ), array( 'status' => 500 ) );
		}
		Parichaya_Store::set_cookie( $id );
		return array(
			'status' => 'saved',
			'first'  => '' !== $info['first_name'] ? $info['first_name'] : self::first( $info['name'] ),
		);
	}

	/**
	 * When the owner switched it on: give the visitor a simple account and log them in.
	 * Never touches accounts that can do more than read (editors, admins, shop managers…).
	 *
	 * @param array $info Verified Google details.
	 * @return int User ID or 0.
	 */
	private static function maybe_account( $info ) {
		if ( ! Parichaya_Settings::get( 'create_accounts' ) || is_user_logged_in() ) {
			return 0;
		}
		$user = get_user_by( 'email', $info['email'] );
		if ( $user ) {
			if ( user_can( $user, 'edit_posts' ) || user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'list_users' ) ) {
				return (int) $user->ID;
			}
		} else {
			/**
			 * Create an account for this Google visitor (the owner switched account creation on).
			 *
			 * @param bool  $create Create it.
			 * @param array $info   Verified Google details.
			 */
			if ( ! apply_filters( 'parichaya_create_account', true, $info ) ) {
				return 0;
			}
			$base  = sanitize_user( current( explode( '@', $info['email'] ) ), true );
			$base  = '' !== $base ? $base : 'visitor';
			$login = $base;
			$i     = 1;
			while ( username_exists( $login ) ) {
				$login = $base . ( ++$i );
			}
			$role = get_option( 'default_role', 'subscriber' );
			$obj  = get_role( $role );
			if ( ! $obj || ! empty( $obj->capabilities['edit_posts'] ) ) {
				$role = 'subscriber';
			}
			$uid = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_email'   => $info['email'],
					'user_pass'    => wp_generate_password( 24 ),
					'display_name' => $info['name'],
					'first_name'   => $info['first_name'],
					'last_name'    => $info['last_name'],
					'role'         => class_exists( 'WooCommerce' ) && get_role( 'customer' ) ? 'customer' : $role,
				)
			);
			if ( is_wp_error( $uid ) ) {
				return 0;
			}
			$user = get_user_by( 'id', $uid );
		}
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		return (int) $user->ID;
	}

	/**
	 * Allowed, but there was nothing to share (no Google account in the browser).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function none( $req ) {
		if ( self::limited( 'none', 30 ) ) {
			return self::too_many();
		}
		Parichaya_Store::log( 'none', '', self::page( $req ) );
		return array( 'status' => 'ok' );
	}

	/**
	 * The popup was shown, or closed without an answer. Only a daily number is kept.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function view( $req ) {
		$kind = (string) $req->get_param( 'kind' );
		if ( ! self::limited( 'view', 60 ) ) {
			Parichaya_Store::count( $kind );
		}
		return array( 'status' => 'ok' );
	}

	/**
	 * A page viewed by a visitor who allowed: keeps the last page they saw, and counts a new visit once
	 * per browser session.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function seen( $req ) {
		$id = Parichaya_Store::cookie_visitor();
		if ( $id && ! self::limited( 'seen', 600 ) ) {
			$title = sanitize_text_field( (string) $req->get_param( 'title' ) );
			Parichaya_Store::seen( $id, (bool) $req->get_param( 'visit' ), self::page( $req ), function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 191 ) : substr( $title, 0, 191 ) );
		}
		return array( 'known' => (bool) $id );
	}

	/**
	 * What we hold about this browser's visitor (for the privacy box).
	 *
	 * @return array
	 */
	public static function me() {
		$id  = Parichaya_Store::cookie_visitor();
		$row = $id ? Parichaya_Store::get( $id ) : null;
		nocache_headers();
		if ( ! $row ) {
			return array( 'known' => false );
		}
		$sources = Parichaya_Store::sources();
		return array(
			'known'    => true,
			'name'     => $row->name,
			'email'    => $row->email,
			'phone'    => $row->phone,
			'company'  => $row->company,
			'location' => Parichaya_Geo::label( $row ),
			'ip'       => $row->ip,
			'source'   => isset( $sources[ $row->source ] ) ? $sources[ $row->source ] : $row->source,
			'since'    => mysql2date( get_option( 'date_format' ), get_date_from_gmt( $row->first_seen ) ),
		);
	}

	/**
	 * Remove my details.
	 *
	 * @return array|WP_Error
	 */
	public static function withdraw() {
		if ( self::limited( 'withdraw', 20 ) ) {
			return self::too_many();
		}
		$id = Parichaya_Store::cookie_visitor();
		if ( $id ) {
			Parichaya_Store::delete( $id, true );
		}
		Parichaya_Store::set_cookie( 0 );
		return array( 'status' => 'removed' );
	}
}
