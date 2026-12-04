<?php
/**
 * Journeys (step-by-step checks): Transara walks through your site like a visitor, step by step, with
 * cookies kept between steps — log in, or open the shop, add a product to the cart and open the
 * checkout (no order is placed), or search. Runs every hour, keeps the last 50 runs with the time of
 * each step and alerts you with the step that failed and why.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Journeys.
 */
class TRP_Journeys {

	const OPTION = 'trp_journeys';
	const RUNS   = 'trp_journey_runs';
	const USER   = 'trp_journey_user';
	const SECRET = 'trp_journey_secret';
	const KEEP   = 50;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'init', array( 'Transara_Settings', 'flush' ), 0 );
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'trp_checks_tabs', array( __CLASS__, 'tab' ), 20 );
		add_action( 'trp_checks_page', array( __CLASS__, 'render' ) );
		add_action( 'init', array( __CLASS__, 'schedule_events' ) );
		add_action( 'trp_journeys_run', array( __CLASS__, 'cron' ) );
		add_action( 'admin_post_trp_journeys_run', array( __CLASS__, 'handle_run' ) );
		add_action( 'admin_post_trp_journeys_add', array( __CLASS__, 'handle_add' ) );
		add_action( 'admin_post_trp_journeys_remove', array( __CLASS__, 'handle_remove' ) );
		add_action( 'admin_post_trp_journeys_toggle', array( __CLASS__, 'handle_toggle' ) );
		self::detect_journey();
	}

	/**
	 * Clear scheduled tasks.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'trp_journeys_run' );
	}

	/**
	 * Remove everything (the test user too).
	 */
	public static function uninstall() {
		self::delete_user();
		foreach ( array( self::OPTION, self::RUNS, self::USER, self::SECRET ) as $option ) {
			delete_option( $option );
		}
		delete_transient( 'trp_journeys_lock' );
		wp_clear_scheduled_hook( 'trp_journeys_run' );
		$saved = get_option( 'transara_settings' );
		if ( is_array( $saved ) ) {
			unset( $saved['trp_journeys_on'], $saved['trp_journeys_max'] );
			update_option( 'transara_settings', $saved );
		}
	}

	/**
	 * Run every hour while turned on.
	 */
	public static function schedule_events() {
		$on   = Transara_Settings::on( 'trp_journeys_on' );
		$next = wp_next_scheduled( 'trp_journeys_run' );
		if ( $on && ! $next ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'hourly', 'trp_journeys_run' );
		} elseif ( ! $on && $next ) {
			wp_clear_scheduled_hook( 'trp_journeys_run' );
		}
	}

	/**
	 * Settings (shown on Checks › Journeys).
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		$schema['trp_journeys'] = array(
			'title'    => __( 'Journeys', 'transara-pro' ),
			'sections' => array(
				'trp_journeys' => array(
					'title'       => __( 'Journey checks', 'transara-pro' ),
					'description' => __( 'An uptime check only sees that a page loads. A journey checks that visitors can really do things: log in, add to cart, reach the checkout.', 'transara-pro' ),
					'fields'      => array(
						'trp_journeys_on'  => array(
							'type'    => 'checkbox',
							'label'   => __( 'Run the journeys every hour', 'transara-pro' ),
							'default' => 0,
						),
						'trp_journeys_max' => array(
							'type'    => 'number',
							'label'   => __( 'A step fails when it takes longer than', 'transara-pro' ),
							'unit'    => __( 'seconds', 'transara-pro' ),
							'min'     => 2,
							'max'     => 60,
							'default' => 10,
						),
					),
				),
			),
		);
		return $schema;
	}

	/**
	 * Our tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['journeys'] = __( 'Journeys', 'transara-pro' );
		return $tabs;
	}

	/*
	 * Journey requests.
	 */

	/**
	 * Secret for signing our own requests.
	 *
	 * @return string
	 */
	private static function secret() {
		$s = (string) get_option( self::SECRET );
		if ( strlen( $s ) < 32 ) {
			$s = wp_generate_password( 64, false, false );
			update_option( self::SECRET, $s, false );
		}
		return $s;
	}

	/**
	 * Header value that marks our requests ("timestamp.signature").
	 *
	 * @return string
	 */
	private static function signature() {
		$ts = (string) time();
		return $ts . '.' . hash_hmac( 'sha256', 'trp-journey|' . $ts, self::secret() );
	}

	/**
	 * A signed journey request: the test user's log-ins are not written to the activity log.
	 */
	private static function detect_journey() {
		$raw = isset( $_SERVER['HTTP_X_TRANSARA_JOURNEY'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_TRANSARA_JOURNEY'] ) ) : '';
		if ( '' === $raw || ! preg_match( '/^(\d{10})\.([a-f0-9]{64})$/', $raw, $m ) || abs( time() - (int) $m[1] ) > 600 ) {
			return;
		}
		if ( hash_equals( hash_hmac( 'sha256', 'trp-journey|' . $m[1], self::secret() ), $m[2] ) && class_exists( 'Transara_Activity' ) ) {
			remove_action( 'wp_login', array( 'Transara_Activity', 'on_login' ) );
			remove_action( 'wp_logout', array( 'Transara_Activity', 'on_logout' ) );
		}
	}

	/*
	 * The test user.
	 */

	/**
	 * Encrypt a secret with the site's keys.
	 *
	 * @param string $plain Text.
	 * @return string
	 */
	private static function encrypt( $plain ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'b64:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Only when OpenSSL is missing; still stored with autoload off.
		}
		$key = hash( 'sha256', wp_salt( 'secure_auth' ) . 'trp-journey', true );
		$iv  = random_bytes( 16 );
		return 'enc1:' . base64_encode( $iv . openssl_encrypt( $plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Storing encrypted bytes.
	}

	/**
	 * Decrypt.
	 *
	 * @param string $stored Stored value.
	 * @return string '' when it can't be read (the site's keys changed).
	 */
	private static function decrypt( $stored ) {
		$stored = (string) $stored;
		if ( 0 === strpos( $stored, 'b64:' ) ) {
			return (string) base64_decode( substr( $stored, 4 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- See encrypt().
		}
		if ( 0 !== strpos( $stored, 'enc1:' ) || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$raw = base64_decode( substr( $stored, 5 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- See encrypt().
		if ( strlen( (string) $raw ) < 17 ) {
			return '';
		}
		$key   = hash( 'sha256', wp_salt( 'secure_auth' ) . 'trp-journey', true );
		$plain = openssl_decrypt( substr( $raw, 16 ), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, substr( $raw, 0, 16 ) );
		return false === $plain ? '' : $plain;
	}

	/**
	 * The test user's login and password, made when needed (role: subscriber).
	 *
	 * @return array|WP_Error login, pass.
	 */
	public static function user() {
		$saved = get_option( self::USER );
		$user  = is_array( $saved ) && ! empty( $saved['id'] ) ? get_userdata( (int) $saved['id'] ) : false;
		if ( $user && get_user_meta( $user->ID, '_trp_journey_user', true ) ) {
			// Never use an account that was given more rights than a subscriber.
			if ( $user->has_cap( 'edit_posts' ) ) {
				return new WP_Error( 'role', __( 'The test user has more rights than a subscriber, so Transara won\'t log in with it. Remove the log-in check and add it again.', 'transara-pro' ) );
			}
			$pass = self::decrypt( $saved['pass'] );
			if ( '' === $pass ) {
				// The site's security keys changed: set a new password.
				$pass = wp_generate_password( 24, false, false );
				wp_set_password( $pass, $user->ID );
				update_option(
					self::USER,
					array(
						'id'   => $user->ID,
						'pass' => self::encrypt( $pass ),
					),
					false
				);
			}
			return array(
				'login' => $user->user_login,
				'pass'  => $pass,
			);
		}
		$login = 'transara-check';
		while ( username_exists( $login ) ) {
			$login = 'transara-check-' . strtolower( wp_generate_password( 4, false, false ) );
		}
		$pass = wp_generate_password( 24, false, false );
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$id   = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => $pass,
				'user_email'   => $login . '@' . ( false !== strpos( $host, '.' ) && ! filter_var( $host, FILTER_VALIDATE_IP ) ? $host : 'example.com' ),
				'display_name' => __( 'Transara check (test user)', 'transara-pro' ),
				'role'         => 'subscriber',
			)
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_user_meta( $id, '_trp_journey_user', 1 );
		update_option(
			self::USER,
			array(
				'id'   => $id,
				'pass' => self::encrypt( $pass ),
			),
			false
		);
		return array(
			'login' => $login,
			'pass'  => $pass,
		);
	}

	/**
	 * Delete the test user (only one Transara made).
	 */
	private static function delete_user() {
		$saved = get_option( self::USER );
		if ( is_array( $saved ) && ! empty( $saved['id'] ) && get_user_meta( (int) $saved['id'], '_trp_journey_user', true ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( (int) $saved['id'] );
		}
		delete_option( self::USER );
	}

	/*
	 * Journeys and their steps.
	 */

	/**
	 * Saved journeys.
	 *
	 * @return array id => journey.
	 */
	public static function journeys() {
		$j = get_option( self::OPTION );
		return is_array( $j ) ? $j : array();
	}

	/**
	 * Preset names.
	 *
	 * @return array
	 */
	public static function presets() {
		$out = array(
			'login'  => __( 'Log in', 'transara-pro' ),
			'search' => __( 'Search', 'transara-pro' ),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$out['woo'] = __( 'WooCommerce shop', 'transara-pro' );
		}
		return $out;
	}

	/**
	 * A word to search for: from the newest post.
	 *
	 * @return string
	 */
	private static function search_term() {
		$posts = get_posts(
			array(
				'numberposts' => 1,
				'post_type'   => 'post',
				'post_status' => 'publish',
			)
		);
		if ( $posts ) {
			$words = preg_split( '/[^\p{L}\p{N}]+/u', wp_strip_all_tags( $posts[0]->post_title ) );
			usort(
				$words,
				static function ( $a, $b ) {
					return mb_strlen( $b ) - mb_strlen( $a );
				}
			);
			if ( ! empty( $words[0] ) && mb_strlen( $words[0] ) >= 3 ) {
				return $words[0];
			}
		}
		return 'a';
	}

	/**
	 * A product to buy: the newest in-stock simple product.
	 *
	 * @return WC_Product|null
	 */
	private static function product() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return null;
		}
		$products = wc_get_products(
			array(
				'type'         => 'simple',
				'status'       => 'publish',
				'stock_status' => 'instock',
				'visibility'   => 'catalog',
				'limit'        => 10,
			)
		);
		foreach ( $products as $p ) {
			if ( $p->is_purchasable() && '' !== (string) $p->get_price() && ! $p->is_sold_individually() ) {
				return $p;
			}
		}
		return $products ? $products[0] : null;
	}

	/**
	 * Steps and variables of a journey.
	 *
	 * @param array $journey Journey.
	 * @return array|WP_Error steps, vars.
	 */
	public static function steps( $journey ) {
		$max = max( 2, (int) Transara_Settings::get( 'trp_journeys_max' ) ) * 1000;
		switch ( $journey['preset'] ) {
			case 'login':
				$user = self::user();
				if ( is_wp_error( $user ) ) {
					return $user;
				}
				return array(
					'vars'  => array(
						'user' => $user['login'],
						'pass' => $user['pass'],
					),
					'steps' => array(
						array(
							'name'   => __( 'Open the log-in page', 'transara-pro' ),
							'method' => 'GET',
							'url'    => wp_login_url(),
							'expect' => array(
								'status'   => 200,
								'contains' => array( 'name="log"' ),
								'max_ms'   => $max,
							),
						),
						array(
							'name'   => __( 'Log in as the test user', 'transara-pro' ),
							'method' => 'POST',
							'url'    => wp_login_url(),
							'fields' => array(
								'log'         => '{{user}}',
								'pwd'         => '{{pass}}',
								'wp-submit'   => 'Log In',
								'redirect_to' => admin_url( 'profile.php' ),
								'testcookie'  => '1',
							),
							'expect' => array(
								'status' => 200,
								'any'    => array( 'id="your-profile"', 'logged-in' ),
								'absent' => array( 'id="login_error"', 'id="loginform"' ),
								'max_ms' => $max,
							),
						),
					),
				);
			case 'woo':
				if ( ! function_exists( 'wc_get_page_permalink' ) ) {
					return new WP_Error( 'woo', __( 'WooCommerce is not active.', 'transara-pro' ) );
				}
				$product = self::product();
				if ( ! $product ) {
					return new WP_Error( 'product', __( 'There is no published, in-stock simple product to add to the cart.', 'transara-pro' ) );
				}
				$id = $product->get_id();
				return array(
					'vars'  => array( 'product_id' => (string) $id ),
					'steps' => array(
						array(
							'name'   => __( 'Shop page', 'transara-pro' ),
							'method' => 'GET',
							'url'    => wc_get_page_permalink( 'shop' ),
							'expect' => array(
								'status' => 200,
								'absent' => array( 'wp-block-woocommerce-coming-soon' ),
								'max_ms' => $max,
							),
						),
						array(
							/* translators: %s: product name */
							'name'   => sprintf( __( 'Product page: %s', 'transara-pro' ), $product->get_name() ),
							'method' => 'GET',
							'url'    => get_permalink( $id ),
							'expect' => array(
								'status' => 200,
								'any'    => array( 'add-to-cart', 'add_to_cart' ),
								'max_ms' => $max,
							),
						),
						array(
							'name'   => __( 'Add to cart', 'transara-pro' ),
							'method' => 'GET',
							'url'    => add_query_arg( 'add-to-cart', '{{product_id}}', home_url( '/' ) ),
							'expect' => array(
								'status' => 200,
								'max_ms' => $max,
							),
						),
						array(
							'name'   => __( 'The cart has the product', 'transara-pro' ),
							'method' => 'GET',
							'url'    => rest_url( 'wc/store/v1/cart' ),
							'expect' => array(
								'status'   => 200,
								'contains' => array( '"id":{{product_id}},' ),
								'max_ms'   => $max,
							),
						),
						array(
							'name'   => __( 'Cart page', 'transara-pro' ),
							'method' => 'GET',
							'url'    => wc_get_cart_url(),
							'expect' => array(
								'status' => 200,
								'max_ms' => $max,
							),
						),
						array(
							'name'   => __( 'Checkout page with payment methods', 'transara-pro' ),
							'method' => 'GET',
							'url'    => wc_get_checkout_url(),
							'expect' => array(
								'status'   => 200,
								'any'      => array( 'payment_method_', 'wp-block-woocommerce-checkout', 'wc-block-checkout' ),
								'absent'   => array( 'cart-empty' ),
								'max_ms'   => $max,
								'gateways' => 1,
							),
						),
					),
				);
			case 'search':
				$term = isset( $journey['term'] ) && '' !== $journey['term'] ? $journey['term'] : 'a';
				return array(
					'vars'  => array( 'term' => $term ),
					'steps' => array(
						array(
							/* translators: %s: search term */
							'name'   => sprintf( __( 'Search for "%s"', 'transara-pro' ), $term ),
							'method' => 'GET',
							'url'    => add_query_arg( 's', rawurlencode( $term ), home_url( '/' ) ),
							'expect' => array(
								'status'   => 200,
								'contains' => array( 'search-results' ),
								'absent'   => array( 'search-no-results' ),
								'max_ms'   => $max,
							),
						),
					),
				);
			default:
				return array(
					'vars'  => array(),
					'steps' => isset( $journey['steps'] ) && is_array( $journey['steps'] ) ? $journey['steps'] : array(),
				);
		}
	}

	/**
	 * Clean steps given as JSON (custom journeys).
	 *
	 * @param string $json JSON.
	 * @return array|WP_Error
	 */
	public static function parse_steps( $json ) {
		$raw = json_decode( $json, true );
		if ( ! is_array( $raw ) || ! $raw ) {
			return new WP_Error( 'json', __( 'The steps are not valid JSON (a list of steps is expected).', 'transara-pro' ) );
		}
		$out = array();
		foreach ( array_slice( array_values( $raw ), 0, 15 ) as $i => $s ) {
			if ( ! is_array( $s ) || empty( $s['url'] ) ) {
				/* translators: %d: step number */
				return new WP_Error( 'step', sprintf( __( 'Step %d has no "url".', 'transara-pro' ), $i + 1 ) );
			}
			$clean_list = static function ( $v ) {
				return array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'strval', (array) $v ) ), 'strlen' ) );
			};
			$step       = array(
				/* translators: %d: step number */
				'name'   => isset( $s['name'] ) ? sanitize_text_field( (string) $s['name'] ) : sprintf( __( 'Step %d', 'transara-pro' ), $i + 1 ),
				'method' => isset( $s['method'] ) && 'POST' === strtoupper( (string) $s['method'] ) ? 'POST' : 'GET',
				'url'    => sanitize_text_field( (string) $s['url'] ),
				'fields' => array(),
				'expect' => array(),
				'save'   => array(),
			);
			foreach ( isset( $s['fields'] ) && is_array( $s['fields'] ) ? $s['fields'] : array() as $k => $v ) {
				$step['fields'][ sanitize_text_field( (string) $k ) ] = sanitize_text_field( (string) $v );
			}
			$e = isset( $s['expect'] ) && is_array( $s['expect'] ) ? $s['expect'] : array();
			if ( isset( $e['status'] ) ) {
				$step['expect']['status'] = absint( $e['status'] );
			}
			foreach ( array( 'contains', 'any', 'absent' ) as $k ) {
				if ( isset( $e[ $k ] ) ) {
					$step['expect'][ $k ] = $clean_list( $e[ $k ] );
				}
			}
			if ( isset( $e['max_ms'] ) ) {
				$step['expect']['max_ms'] = absint( $e['max_ms'] );
			}
			foreach ( isset( $s['save'] ) && is_array( $s['save'] ) ? $s['save'] : array() as $var => $how ) {
				$var = sanitize_key( (string) $var );
				if ( '' === $var || ! is_array( $how ) ) {
					continue;
				}
				if ( isset( $how['input'] ) ) {
					$step['save'][ $var ] = array( 'input' => sanitize_text_field( (string) $how['input'] ) );
				} elseif ( isset( $how['regex'] ) ) {
					$step['save'][ $var ] = array( 'regex' => (string) $how['regex'] );
				}
			}
			$out[] = $step;
		}
		return $out;
	}

	/**
	 * Replace {{var}} placeholders.
	 *
	 * @param string $text Text.
	 * @param array  $vars Variables.
	 * @return string
	 */
	private static function fill( $text, $vars ) {
		return (string) preg_replace_callback(
			'/\{\{\s*([a-z0-9_]+)\s*\}\}/i',
			static function ( $m ) use ( $vars ) {
				$k = strtolower( $m[1] );
				return isset( $vars[ $k ] ) ? (string) $vars[ $k ] : $m[0];
			},
			(string) $text
		);
	}

	/**
	 * Full address of a step: absolute, or relative to the site.
	 *
	 * @param string $url  Address.
	 * @param string $base Address to resolve against ('' = the site).
	 * @return string
	 */
	private static function absolute( $url, $base = '' ) {
		if ( preg_match( '#^https?://#i', $url ) ) {
			return $url;
		}
		if ( '' !== $base && 0 === strpos( $url, '//' ) ) {
			return wp_parse_url( $base, PHP_URL_SCHEME ) . ':' . $url;
		}
		if ( '' !== $base && 0 === strpos( $url, '/' ) ) {
			$p = wp_parse_url( $base );
			return $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' ) . $url;
		}
		$path = ltrim( $url, '/' );
		// Log-in and admin pages live under the WordPress address, everything else under the site address.
		if ( preg_match( '#^(wp-login\.php|wp-admin/|wp-json/)#', $path ) ) {
			return site_url( $path );
		}
		return home_url( '/' . $path );
	}

	/**
	 * Value of a named input in HTML (for example a nonce).
	 *
	 * @param string $html HTML.
	 * @param string $name Input name.
	 * @return string|null
	 */
	private static function input_value( $html, $name ) {
		if ( ! preg_match_all( '/<input\b[^>]*>/i', $html, $m ) ) {
			return null;
		}
		foreach ( $m[0] as $tag ) {
			if ( preg_match( '/\bname\s*=\s*(["\'])' . preg_quote( $name, '/' ) . '\1/i', $tag ) ) {
				return preg_match( '/\bvalue\s*=\s*(["\'])(.*?)\1/is', $tag, $v ) ? html_entity_decode( $v[2], ENT_QUOTES ) : '';
			}
		}
		return null;
	}

	/**
	 * Add response cookies to the jar.
	 *
	 * @param array $jar Cookies (name|path => WP_Http_Cookie).
	 * @param array $res Response.
	 * @return array
	 */
	private static function keep_cookies( $jar, $res ) {
		foreach ( wp_remote_retrieve_cookies( $res ) as $c ) {
			if ( ! $c instanceof WP_Http_Cookie ) {
				continue;
			}
			$key = $c->name . '|' . ( isset( $c->path ) ? $c->path : '/' );
			if ( ( ! empty( $c->expires ) && (int) $c->expires < time() ) || 'deleted' === $c->value ) {
				unset( $jar[ $key ] );
			} else {
				$jar[ $key ] = $c;
			}
		}
		return $jar;
	}

	/**
	 * Run one journey.
	 *
	 * @param array $journey Journey.
	 * @return array time, ok, ms, steps, failed.
	 */
	public static function run_journey( $journey ) {
		$run  = array(
			'time'   => time(),
			'ok'     => false,
			'ms'     => 0,
			'steps'  => array(),
			'failed' => '',
		);
		$plan = self::steps( $journey );
		if ( is_wp_error( $plan ) ) {
			$run['failed']  = __( 'Preparing', 'transara-pro' );
			$run['steps'][] = array( __( 'Preparing', 'transara-pro' ), 0, 0, 0, $plan->get_error_message() );
			return $run;
		}
		if ( ! $plan['steps'] ) {
			$run['failed']  = __( 'Preparing', 'transara-pro' );
			$run['steps'][] = array( __( 'Preparing', 'transara-pro' ), 0, 0, 0, __( 'This journey has no steps.', 'transara-pro' ) );
			return $run;
		}
		$vars    = $plan['vars'];
		$jar     = array();
		$failed  = false;
		$started = microtime( true );
		foreach ( $plan['steps'] as $step ) {
			$name = isset( $step['name'] ) ? (string) $step['name'] : '';
			if ( $failed || microtime( true ) - $started > 120 ) {
				$run['steps'][] = array( $name, -1, 0, 0, __( 'Not run', 'transara-pro' ) );
				continue;
			}
			$r              = self::run_step( $step, $vars, $jar );
			$vars           = $r['vars'];
			$jar            = $r['jar'];
			$run['ms']     += $r['ms'];
			$run['steps'][] = array( $name, $r['ok'] ? 1 : 0, $r['ms'], $r['code'], $r['message'] );
			if ( ! $r['ok'] ) {
				$failed        = true;
				$run['failed'] = $name;
			}
		}
		$run['ok'] = ! $failed;
		return $run;
	}

	/**
	 * Run one step.
	 *
	 * @param array $step Step.
	 * @param array $vars Variables.
	 * @param array $jar  Cookies.
	 * @return array ok, ms, code, message, vars, jar.
	 */
	private static function run_step( $step, $vars, $jar ) {
		$out    = array(
			'ok'      => false,
			'ms'      => 0,
			'code'    => 0,
			'message' => '',
			'vars'    => $vars,
			'jar'     => $jar,
		);
		$method = isset( $step['method'] ) && 'POST' === $step['method'] ? 'POST' : 'GET';
		$url    = self::absolute( self::fill( $step['url'], $vars ) );
		$body   = null;
		if ( 'POST' === $method ) {
			$body = array();
			foreach ( isset( $step['fields'] ) ? (array) $step['fields'] : array() as $k => $v ) {
				$body[ $k ] = self::fill( $v, $vars );
			}
		}
		$start = microtime( true );
		$res   = null;
		for ( $hop = 0; $hop <= 5; $hop++ ) {
			$args = array(
				'method'      => $method,
				'timeout'     => 20,
				'redirection' => 0,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter for requests to the own site.
				'cookies'     => array_values( $jar ),
				'headers'     => array(
					'User-Agent'         => 'Mozilla/5.0 (compatible; Transara-Journey/' . TRP_VERSION . '; +' . home_url() . ')',
					'X-Transara-Journey' => self::signature(),
					'Cache-Control'      => 'no-cache',
				),
			);
			if ( null !== $body ) {
				$args['body'] = $body;
			}
			$res = wp_remote_request( $url, $args );
			if ( is_wp_error( $res ) ) {
				break;
			}
			$jar  = self::keep_cookies( $jar, $res );
			$code = (int) wp_remote_retrieve_response_code( $res );
			$loc  = (string) wp_remote_retrieve_header( $res, 'location' );
			if ( $code < 300 || $code > 399 || '' === $loc || ( isset( $step['follow'] ) && ! $step['follow'] ) ) {
				break;
			}
			$url = self::absolute( $loc, $url );
			if ( 307 !== $code && 308 !== $code ) {
				$method = 'GET';
				$body   = null;
			}
		}
		$out['ms']  = (int) round( ( microtime( true ) - $start ) * 1000 );
		$out['jar'] = $jar;
		if ( is_wp_error( $res ) ) {
			/* translators: %s: error */
			$out['message'] = sprintf( __( 'No answer: %s', 'transara-pro' ), $res->get_error_message() );
			return $out;
		}
		$code        = (int) wp_remote_retrieve_response_code( $res );
		$html        = (string) wp_remote_retrieve_body( $res );
		$out['code'] = $code;
		$e           = isset( $step['expect'] ) ? (array) $step['expect'] : array();
		if ( ! empty( $e['status'] ) && (int) $e['status'] !== $code ) {
			/* translators: 1: status code, 2: expected status code */
			$out['message'] = sprintf( __( 'The page answered with status %1$d (expected %2$d).', 'transara-pro' ), $code, (int) $e['status'] );
			return $out;
		}
		foreach ( isset( $e['absent'] ) ? (array) $e['absent'] : array() as $text ) {
			$text = self::fill( $text, $out['vars'] );
			if ( false !== stripos( $html, $text ) ) {
				/* translators: %s: text */
				$out['message'] = false !== strpos( $text, 'coming-soon' ) ? __( 'The store shows its "coming soon" page, so visitors can\'t shop. Turn it off in WooCommerce › Settings › Site visibility.', 'transara-pro' ) : sprintf( __( '"%s" is on the page, which means something went wrong.', 'transara-pro' ), $text );
				if ( preg_match( '/<div id="login_error"[^>]*>(.*?)<\/div>/is', $html, $m ) ) {
					/* translators: %s: error shown on the log-in page */
					$out['message'] = sprintf( __( 'The log-in page refused the test user: %s', 'transara-pro' ), trim( wp_strip_all_tags( $m[1] ) ) );
				}
				return $out;
			}
		}
		foreach ( isset( $e['contains'] ) ? (array) $e['contains'] : array() as $text ) {
			$text = self::fill( $text, $out['vars'] );
			if ( false === stripos( $html, $text ) ) {
				/* translators: %s: text */
				$out['message'] = sprintf( __( '"%s" was not found on the page.', 'transara-pro' ), $text );
				return $out;
			}
		}
		if ( ! empty( $e['any'] ) ) {
			$found = false;
			foreach ( (array) $e['any'] as $text ) {
				if ( false !== stripos( $html, self::fill( $text, $out['vars'] ) ) ) {
					$found = true;
				}
			}
			if ( ! $found ) {
				/* translators: %s: texts */
				$out['message'] = sprintf( __( 'None of these was found on the page: %s', 'transara-pro' ), implode( ', ', (array) $e['any'] ) );
				return $out;
			}
		}
		if ( ! empty( $e['gateways'] ) && function_exists( 'WC' ) && WC()->payment_gateways() ) {
			$available = array_filter(
				WC()->payment_gateways()->payment_gateways(),
				static function ( $g ) {
					return 'yes' === $g->enabled;
				}
			);
			if ( ! $available ) {
				$out['message'] = __( 'The checkout page loads, but no payment method is turned on, so nobody can pay.', 'transara-pro' );
				return $out;
			}
		}
		if ( ! empty( $e['max_ms'] ) && $out['ms'] > (int) $e['max_ms'] ) {
			/* translators: 1: seconds, 2: limit in seconds */
			$out['message'] = sprintf( __( 'Too slow: %1$s s (limit %2$s s).', 'transara-pro' ), number_format_i18n( $out['ms'] / 1000, 1 ), number_format_i18n( (int) $e['max_ms'] / 1000, 1 ) );
			return $out;
		}
		foreach ( isset( $step['save'] ) ? (array) $step['save'] : array() as $var => $how ) {
			$value = null;
			if ( isset( $how['input'] ) ) {
				$value = self::input_value( $html, $how['input'] );
			} elseif ( isset( $how['regex'] ) ) {
				$re = '~' . str_replace( '~', '\~', $how['regex'] ) . '~is';
				if ( false !== @preg_match( $re, '' ) && preg_match( $re, $html, $m ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Testing a pattern typed by the site owner.
					$value = isset( $m[1] ) ? $m[1] : $m[0];
				}
			}
			if ( null === $value ) {
				/* translators: %s: variable name */
				$out['message'] = sprintf( __( 'Could not find the value for {{%s}} on the page.', 'transara-pro' ), $var );
				return $out;
			}
			$out['vars'][ $var ] = $value;
		}
		$out['ok'] = true;
		return $out;
	}

	/**
	 * Run journeys, keep the results and send alerts.
	 *
	 * @param string $only Run only this journey ('' = all that are on).
	 * @param bool   $alert Send alerts.
	 * @return array id => run.
	 */
	public static function run( $only = '', $alert = true ) {
		if ( get_transient( 'trp_journeys_lock' ) ) {
			return array();
		}
		set_transient( 'trp_journeys_lock', 1, 5 * MINUTE_IN_SECONDS );
		$all  = get_option( self::RUNS );
		$all  = is_array( $all ) ? $all : array();
		$out  = array();
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		foreach ( self::journeys() as $id => $j ) {
			if ( '' !== $only ? $only !== $id : empty( $j['on'] ) ) {
				continue;
			}
			$runs  = isset( $all[ $id ] ) ? (array) $all[ $id ] : array();
			$prev  = $runs ? end( $runs ) : null;
			$run   = self::run_journey( $j );
			$fail  = null;
			$retry = false;
			if ( ! $run['ok'] ) {
				foreach ( $run['steps'] as $s ) {
					if ( 0 === $s[1] ) {
						$fail = $s;
					}
				}
			}
			$alerted = $prev && ! empty( $prev['alerted'] ) ? (int) $prev['alerted'] : 0;
			if ( ! $run['ok'] ) {
				// Alert on the first failure, then once a day while it keeps failing.
				$retry = ! $prev || ! empty( $prev['ok'] ) || ! $alerted || $alerted < time() - DAY_IN_SECONDS;
				if ( $alert && $retry ) {
					Transara_Alerts::send(
						'journey_failed',
						/* translators: 1: journey name, 2: site name */
						sprintf( __( 'Journey failed: %1$s (%2$s)', 'transara-pro' ), $j['name'], $site ),
						array(
							__( 'A step-by-step check of your site failed. Visitors may not be able to do this either.', 'transara-pro' ),
							/* translators: %s: journey name */
							sprintf( __( 'Journey: %s', 'transara-pro' ), $j['name'] ),
							/* translators: %s: step name */
							sprintf( __( 'Failed step: %s', 'transara-pro' ), $run['failed'] ),
							/* translators: %s: reason */
							sprintf( __( 'Reason: %s', 'transara-pro' ), $fail ? $fail[4] : '' ),
						),
						array(
							'journey' => $j['name'],
							'step'    => $run['failed'],
							'reason'  => $fail ? $fail[4] : '',
						)
					);
					$alerted = time();
				}
				$run['alerted'] = $alerted;
			} elseif ( $prev && empty( $prev['ok'] ) && $alert && $alerted ) {
				Transara_Alerts::send(
					'journey_ok',
					/* translators: 1: journey name, 2: site name */
					sprintf( __( 'Journey working again: %1$s (%2$s)', 'transara-pro' ), $j['name'], $site ),
					/* translators: %s: journey name */
					array( sprintf( __( 'The journey "%s" works again.', 'transara-pro' ), $j['name'] ) ),
					array( 'journey' => $j['name'] )
				);
			}
			$runs[]     = $run;
			$all[ $id ] = array_slice( $runs, -self::KEEP );
			$out[ $id ] = $run;
		}
		update_option( self::RUNS, array_intersect_key( $all, self::journeys() ), false );
		delete_transient( 'trp_journeys_lock' );
		return $out;
	}

	/**
	 * Hourly task.
	 */
	public static function cron() {
		if ( Transara_Settings::on( 'trp_journeys_on' ) ) {
			self::run();
		}
	}

	/**
	 * Add a journey.
	 *
	 * @param string $preset Preset or "custom".
	 * @param array  $extra  name, term, steps.
	 * @return string|WP_Error ID.
	 */
	public static function add( $preset, $extra = array() ) {
		$all     = self::journeys();
		$presets = self::presets();
		if ( 'custom' !== $preset && ! isset( $presets[ $preset ] ) ) {
			return new WP_Error( 'preset', __( 'Unknown journey.', 'transara-pro' ) );
		}
		if ( 'custom' !== $preset && isset( $all[ $preset ] ) && 'search' !== $preset ) {
			return new WP_Error( 'exists', __( 'This journey is already added.', 'transara-pro' ) );
		}
		$journey = array(
			'preset' => $preset,
			'name'   => 'custom' === $preset ? ( ! empty( $extra['name'] ) ? $extra['name'] : __( 'Custom journey', 'transara-pro' ) ) : $presets[ $preset ],
			'on'     => 1,
		);
		if ( 'login' === $preset ) {
			$user = self::user();
			if ( is_wp_error( $user ) ) {
				return $user;
			}
		} elseif ( 'search' === $preset ) {
			$journey['term'] = ! empty( $extra['term'] ) ? $extra['term'] : self::search_term();
			/* translators: %s: search term */
			$journey['name'] = sprintf( __( 'Search for "%s"', 'transara-pro' ), $journey['term'] );
		} elseif ( 'custom' === $preset ) {
			$steps = self::parse_steps( isset( $extra['steps'] ) ? $extra['steps'] : '' );
			if ( is_wp_error( $steps ) ) {
				return $steps;
			}
			$journey['steps'] = $steps;
		}
		$id         = in_array( $preset, array( 'login', 'woo' ), true ) ? $preset : $preset . '-' . strtolower( wp_generate_password( 6, false, false ) );
		$all[ $id ] = $journey;
		update_option( self::OPTION, $all, false );
		return $id;
	}

	/**
	 * Remove a journey (and the test user with the log-in journey).
	 *
	 * @param string $id Journey.
	 */
	public static function remove( $id ) {
		$all = self::journeys();
		if ( isset( $all[ $id ] ) && 'login' === $all[ $id ]['preset'] ) {
			self::delete_user();
		}
		unset( $all[ $id ] );
		update_option( self::OPTION, $all, false );
		$runs = get_option( self::RUNS );
		if ( is_array( $runs ) ) {
			unset( $runs[ $id ] );
			update_option( self::RUNS, $runs, false );
		}
	}

	/*
	 * Admin.
	 */

	/**
	 * Check the nonce and the user's rights.
	 *
	 * @param string $action Action.
	 */
	private static function guard( $action ) {
		check_admin_referer( $action );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
	}

	/**
	 * Admin action: run now.
	 */
	public static function handle_run() {
		self::guard( 'trp_journeys_run' );
		$id  = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked in guard().
		$res = self::run( $id, false );
		if ( ! $res ) {
			Transara_Admin::flash( __( 'Nothing was run. Add a journey first, or wait a minute if one is already running.', 'transara-pro' ), 'warning' );
		} else {
			$bad = count(
				array_filter(
					$res,
					static function ( $r ) {
						return ! $r['ok'];
					}
				)
			);
			Transara_Admin::flash( $bad ? sprintf( /* translators: %d: number */ _n( '%d journey failed. See below.', '%d journeys failed. See below.', $bad, 'transara-pro' ), $bad ) : __( 'Every journey worked.', 'transara-pro' ), $bad ? 'error' : 'success' );
		}
		Transara_Admin::back();
	}

	/**
	 * Admin action: add a journey.
	 */
	public static function handle_add() {
		self::guard( 'trp_journeys_add' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in guard().
		$preset = isset( $_POST['preset'] ) ? sanitize_key( wp_unslash( $_POST['preset'] ) ) : '';
		$extra  = array(
			'name'  => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'term'  => isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '',
			'steps' => isset( $_POST['steps'] ) ? trim( (string) wp_unslash( $_POST['steps'] ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON; every value is cleaned in parse_steps().
		);
		// phpcs:enable
		$id = self::add( $preset, $extra );
		if ( is_wp_error( $id ) ) {
			Transara_Admin::flash( $id->get_error_message(), 'error' );
		} else {
			Transara_Admin::flash( __( 'Journey added. Run it now to see that it works.', 'transara-pro' ) );
		}
		Transara_Admin::back();
	}

	/**
	 * Admin action: remove a journey.
	 */
	public static function handle_remove() {
		self::guard( 'trp_journeys_remove' );
		self::remove( isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked in guard().
		Transara_Admin::flash( __( 'Journey removed.', 'transara-pro' ) );
		Transara_Admin::back();
	}

	/**
	 * Admin action: pause or resume a journey.
	 */
	public static function handle_toggle() {
		self::guard( 'trp_journeys_toggle' );
		$id  = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked in guard().
		$all = self::journeys();
		if ( isset( $all[ $id ] ) ) {
			$all[ $id ]['on'] = empty( $all[ $id ]['on'] ) ? 1 : 0;
			update_option( self::OPTION, $all, false );
		}
		Transara_Admin::back();
	}

	/**
	 * The Journeys tab.
	 *
	 * @param string $tab Tab.
	 */
	public static function render( $tab ) {
		if ( 'journeys' !== $tab ) {
			return;
		}
		$journeys = self::journeys();
		$runs     = get_option( self::RUNS );
		$runs     = is_array( $runs ) ? $runs : array();
		echo '<section class="transara-card"><h2>' . esc_html__( 'Journeys', 'transara-pro' ) . ( $journeys ? ' ' . Transara_Admin::action_button( 'trp_journeys_run', __( 'Run all now', 'transara-pro' ), 'secondary' ) : '' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		echo '<p class="transara-card__lead">' . esc_html__( 'Transara goes through these steps like a visitor, keeping cookies between steps. Nothing is bought and no order is made.', 'transara-pro' ) . '</p>';
		if ( ! Transara_Settings::on( 'trp_journeys_on' ) ) {
			echo '<p class="transara-warn">' . esc_html__( 'Hourly runs are off. Turn them on in the settings below; "Run now" always works.', 'transara-pro' ) . '</p>';
		}
		if ( ! $journeys ) {
			echo '<p>' . esc_html__( 'No journeys yet. Add one below.', 'transara-pro' ) . '</p>';
		}
		foreach ( $journeys as $id => $j ) {
			$list = isset( $runs[ $id ] ) ? (array) $runs[ $id ] : array();
			$last = $list ? end( $list ) : null;
			echo '<div style="border-top:1px solid #dcdcde;padding:12px 0">';
			echo '<h3 style="margin:0 0 6px">' . esc_html( $j['name'] ) . ' ';
			if ( empty( $j['on'] ) ) {
				echo TRP_Email::pill( 'info', __( 'Paused', 'transara-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
			} elseif ( $last ) {
				echo TRP_Email::pill( $last['ok'] ? 'ok' : 'bad', $last['ok'] ? __( 'Working', 'transara-pro' ) : __( 'Failing', 'transara-pro' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
			}
			echo '</h3><p class="description">';
			if ( $last ) {
				/* translators: 1: time, 2: seconds */
				echo esc_html( sprintf( __( 'Last run %1$s ago, %2$s s in total.', 'transara-pro' ), human_time_diff( (int) $last['time'] ), number_format_i18n( $last['ms'] / 1000, 1 ) ) ) . ' ';
			}
			echo Transara_Admin::action_button( 'trp_journeys_run', __( 'Run now', 'transara-pro' ), 'secondary', array( 'id' => $id ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
			echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=trp_journeys_toggle&id=' . rawurlencode( $id ) ), 'trp_journeys_toggle' ) ) . '">' . esc_html( empty( $j['on'] ) ? __( 'Resume', 'transara-pro' ) : __( 'Pause', 'transara-pro' ) ) . '</a> · ';
			echo '<a class="button-link-delete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=trp_journeys_remove&id=' . rawurlencode( $id ) ), 'trp_journeys_remove' ) ) . '" data-transara-confirm="' . esc_attr( 'login' === $j['preset'] ? __( 'Remove this journey? Its test user is deleted too.', 'transara-pro' ) : __( 'Remove this journey and its history?', 'transara-pro' ) ) . '">' . esc_html__( 'Remove', 'transara-pro' ) . '</a></p>';
			if ( $list ) {
				self::timeline( $list );
				self::steps_table( $last );
			}
			echo '</div>';
		}
		echo '</section>';
		self::add_card( $journeys );
		Transara_Admin::settings_form( 'trp_journeys' );
	}

	/**
	 * The last runs as bars (height = time, red = failed).
	 *
	 * @param array $runs Runs.
	 */
	private static function timeline( $runs ) {
		$max = max( 1000, max( wp_list_pluck( $runs, 'ms' ) ) );
		echo '<div style="display:flex;gap:2px;align-items:flex-end;height:40px;margin:6px 0 2px" aria-label="' . esc_attr__( 'Last runs', 'transara-pro' ) . '">';
		foreach ( $runs as $r ) {
			$h     = max( 4, (int) round( 40 * $r['ms'] / $max ) );
			$title = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $r['time'] ) . ' · ' . number_format_i18n( $r['ms'] / 1000, 1 ) . ' s' . ( $r['ok'] ? '' : ' · ' . $r['failed'] );
			echo '<span title="' . esc_attr( $title ) . '" style="flex:1;max-width:12px;height:' . esc_attr( (string) $h ) . 'px;border-radius:2px;background:' . ( $r['ok'] ? '#00a32a' : '#d63638' ) . '"></span>';
		}
		echo '</div><p class="description" style="margin-top:0">' . esc_html( sprintf( /* translators: %d: number */ _n( 'Last %d run (taller = slower).', 'Last %d runs (taller = slower).', count( $runs ), 'transara-pro' ), count( $runs ) ) ) . '</p>';
	}

	/**
	 * Steps of a run with their times.
	 *
	 * @param array $run Run.
	 */
	private static function steps_table( $run ) {
		$max = max( 1, max( wp_list_pluck( $run['steps'], 2 ) ) );
		echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Step', 'transara-pro' ) . '</th><th style="width:90px">' . esc_html__( 'Result', 'transara-pro' ) . '</th><th style="width:30%">' . esc_html__( 'Time', 'transara-pro' ) . '</th><th>' . esc_html__( 'Details', 'transara-pro' ) . '</th></tr></thead><tbody>';
		foreach ( $run['steps'] as $s ) {
			$state = 1 === (int) $s[1] ? array( 'ok', __( 'Pass', 'transara-pro' ) ) : ( -1 === (int) $s[1] ? array( 'info', __( 'Not run', 'transara-pro' ) ) : array( 'bad', __( 'Fail', 'transara-pro' ) ) );
			$w     = max( 1, (int) round( 100 * $s[2] / $max ) );
			echo '<tr><td>' . esc_html( $s[0] ) . '</td><td>' . TRP_Email::pill( $state[0], $state[1] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
			echo '<td>' . ( $s[2] ? '<span style="display:inline-block;vertical-align:middle;height:8px;border-radius:4px;background:#2271b1;width:' . esc_attr( (string) $w ) . '%;max-width:70%"></span> ' . esc_html( number_format_i18n( $s[2] ) . ' ms' ) : '—' ) . '</td>';
			echo '<td>' . esc_html( ( $s[3] ? 'HTTP ' . $s[3] . ( '' !== $s[4] ? ' · ' : '' ) : '' ) . $s[4] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Add a journey.
	 *
	 * @param array $journeys Current journeys.
	 */
	private static function add_card( $journeys ) {
		$presets = self::presets();
		$form    = static function ( $preset, $label, $more = '' ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0"><input type="hidden" name="action" value="trp_journeys_add" /><input type="hidden" name="preset" value="' . esc_attr( $preset ) . '" />';
			wp_nonce_field( 'trp_journeys_add' );
			echo $more; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts below.
			submit_button( $label, 'secondary', 'submit', false );
			echo '</form>';
		};
		echo '<section class="transara-card"><h2>' . esc_html__( 'Add a journey', 'transara-pro' ) . '</h2>';
		echo '<p class="transara-card__lead">' . esc_html__( 'Log in: Transara makes a test user with the "subscriber" role (it can\'t change anything) and a random password, kept encrypted. Shop: opens the shop, a product, adds it to the cart and opens the checkout, without ordering. Search: searches for a word and expects results.', 'transara-pro' ) . '</p><div>';
		if ( ! isset( $journeys['login'] ) ) {
			$form( 'login', __( 'Add "Log in"', 'transara-pro' ) );
		}
		if ( isset( $presets['woo'] ) && ! isset( $journeys['woo'] ) ) {
			$form( 'woo', __( 'Add "WooCommerce shop"', 'transara-pro' ) );
		}
		$form( 'search', __( 'Add "Search"', 'transara-pro' ), '<input type="text" name="term" class="regular-text" style="width:12em" placeholder="' . esc_attr( self::search_term() ) . '" aria-label="' . esc_attr__( 'Word to search for', 'transara-pro' ) . '" /> ' );
		echo '</div>';
		echo '<details style="margin-top:8px"><summary>' . esc_html__( 'Custom journey (advanced)', 'transara-pro' ) . '</summary>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="trp_journeys_add" /><input type="hidden" name="preset" value="custom" />';
		wp_nonce_field( 'trp_journeys_add' );
		$example = '[{"name":"Contact page","url":"/contact/","expect":{"status":200,"contains":["<form"]},"save":{"nonce":{"input":"_wpnonce"}}},' . "\n" . ' {"name":"Send","method":"POST","url":"/contact/","fields":{"_wpnonce":"{{nonce}}"},"expect":{"status":200,"absent":["error"],"max_ms":5000}}]';
		echo '<p><label>' . esc_html__( 'Name', 'transara-pro' ) . '<br /><input type="text" name="name" class="regular-text" /></label></p>';
		echo '<p><label>' . esc_html__( 'Steps (JSON)', 'transara-pro' ) . '<br /><textarea name="steps" class="large-text code" rows="6" placeholder="' . esc_attr( $example ) . '"></textarea></label></p>';
		echo '<p class="description">' . esc_html__( 'Each step: name, method (GET or POST), url (relative to your site), fields (for POST), expect (status, contains, any, absent, max_ms) and save (a value for later steps as {{name}}: from a hidden input by its name, or a regex with one group).', 'transara-pro' ) . '</p>';
		submit_button( __( 'Add custom journey', 'transara-pro' ), 'secondary', 'submit', false );
		echo '</form></details></section>';
	}
}
