<?php
/**
 * Login security settings shared by the password, session and suspicious login features, and the
 * "Login security" screen.
 *
 * Emergency switch: `define( 'SLPP_DISABLE_SECURITY', true );` in wp-config.php turns the
 * password, session and suspicious login features off (the settings are kept).
 *
 * @package SaralaLoginPagePro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared settings and helpers.
 */
class SLPP_Security {

	const OPTION = 'slpp_security';
	const PAGE   = 'sarala-login-page-security';

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private static $settings = null;

	/**
	 * Hook up the settings screen (it stays reachable while the emergency switch is on).
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_post_slpp_security', array( __CLASS__, 'handle_form' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush' ) );
	}

	/**
	 * Whether the emergency switch is on.
	 *
	 * @return bool
	 */
	public static function disabled() {
		return defined( 'SLPP_DISABLE_SECURITY' ) && SLPP_DISABLE_SECURITY;
	}

	/**
	 * Roles that get the stricter rules by default.
	 *
	 * @return string[]
	 */
	public static function privileged_roles() {
		return array( 'administrator', 'editor', 'shop_manager', 'author' );
	}

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// Strong passwords.
			'strong_on'            => 1,
			'strong_roles'         => self::privileged_roles(),
			'min_length'           => 12,
			// Expiry.
			'expiry_on'            => 0,
			'expiry_roles'         => self::privileged_roles(),
			'expiry_days'          => 90,
			'history'              => 5,
			'remind_days'          => 7,
			// Reset protection.
			'reset_limit'          => 3,
			'reset_disabled_roles' => array(),
			'reset_expiry_on'      => 0,
			'reset_expiry_hours'   => 2,
			'notify_user'          => 1,
			'notify_admin'         => 0,
			// Sessions: role => number (0 = no limit).
			'max_sessions'         => array(),
			'max_action'           => 'oldest',
			'idle'                 => array(),
			'absolute'             => array(),
			'user_sessions'        => 1,
			// Suspicious logins.
			'suspicious_on'        => 1,
			'notify_admins'        => array(),
			'notify_login_user'    => 1,
			'verify_admin'         => 0,
			'geo_lookup'           => 0,
			'geo_service'          => 'ipapi',
			'failed_threshold'     => 5,
		);
	}

	/**
	 * All settings, or one.
	 *
	 * @param string|null $key Setting.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		if ( null === self::$settings ) {
			$saved          = get_option( self::OPTION, array() );
			self::$settings = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		if ( null === $key ) {
			return self::$settings;
		}
		return isset( self::$settings[ $key ] ) ? self::$settings[ $key ] : null;
	}

	/**
	 * Forget cached settings.
	 */
	public static function flush() {
		self::$settings = null;
	}

	/**
	 * Whether a user has one of the roles.
	 *
	 * @param WP_User|object|null $user  User.
	 * @param string[]            $roles Roles.
	 * @return bool
	 */
	public static function has_role( $user, $roles ) {
		if ( ! $user || empty( $user->roles ) ) {
			return false;
		}
		return (bool) array_intersect( (array) $user->roles, (array) $roles );
	}

	/**
	 * A per-role number for a user (0 = no limit). When a user has several roles the most generous
	 * one wins, and any role without a limit means no limit.
	 *
	 * @param WP_User $user User.
	 * @param string  $key  max_sessions, idle or absolute.
	 * @return int
	 */
	public static function role_value( $user, $key ) {
		$values = (array) self::get( $key );
		$found  = array();
		foreach ( (array) $user->roles as $role ) {
			$found[] = isset( $values[ $role ] ) ? (int) $values[ $role ] : 0;
		}
		if ( ! $found || in_array( 0, $found, true ) ) {
			return 0;
		}
		return max( $found );
	}

	/**
	 * Whether a user is an administrator (or the super admin).
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function is_admin_user( $user ) {
		return $user instanceof WP_User && ( in_array( 'administrator', (array) $user->roles, true ) || user_can( $user, 'manage_options' ) || SLPP_Owner::is_owner( $user->ID ) );
	}

	/**
	 * Whether the user is the site's only administrator: such a user is never locked out.
	 *
	 * @param WP_User|int $user User.
	 * @return bool
	 */
	public static function is_only_admin( $user ) {
		$user = $user instanceof WP_User ? $user : get_userdata( (int) $user );
		if ( ! $user || ! in_array( 'administrator', (array) $user->roles, true ) ) {
			return false;
		}
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'fields' => 'ID',
				'number' => 2,
			)
		);
		return count( $admins ) < 2;
	}

	/**
	 * Administrators to tell about security events.
	 *
	 * @return WP_User[]
	 */
	public static function admins_to_notify() {
		$ids   = array_filter( array_map( 'absint', (array) self::get( 'notify_admins' ) ) );
		$users = $ids ? get_users( array( 'include' => $ids ) ) : get_users( array( 'role' => 'administrator' ) );
		return array_values(
			array_filter(
				$users,
				static function ( $user ) {
					return is_email( $user->user_email );
				}
			)
		);
	}

	/**
	 * Send a plain text email.
	 *
	 * @param string|string[] $to      Recipients.
	 * @param string          $subject Subject (the site name is added).
	 * @param string[]        $lines   Lines.
	 * @return bool
	 */
	public static function mail( $to, $subject, $lines ) {
		$site = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
		return wp_mail( $to, '[' . $site . '] ' . $subject, implode( "\n", $lines ) . "\n\n-- \n" . home_url( '/' ) );
	}

	/**
	 * Write to the Pro activity log.
	 *
	 * @param string $action    Action key.
	 * @param string $title     Detail.
	 * @param int    $user_id   Who.
	 * @param int    $object_id User affected.
	 */
	public static function log( $action, $title, $user_id, $object_id = 0 ) {
		if ( $user_id && class_exists( 'SLPP_Activity' ) ) {
			SLPP_Activity::log( $action, $title, 'user', $object_id ? $object_id : $user_id, $user_id );
		}
	}

	/**
	 * The visitor's IP address, as the free plugin sees it.
	 *
	 * @return string
	 */
	public static function ip() {
		return class_exists( 'SARALOPA_Login_Log' ) ? SARALOPA_Login_Log::client_ip() : '';
	}

	/**
	 * Whether an IP is in a list of addresses and ranges.
	 *
	 * @param string   $ip   IP.
	 * @param string[] $list Addresses and CIDR ranges.
	 * @return bool
	 */
	public static function in_ranges( $ip, $list ) {
		$bin = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : false;
		if ( false === $bin ) {
			return false;
		}
		foreach ( (array) $list as $entry ) {
			$entry = trim( (string) $entry );
			if ( false === strpos( $entry, '/' ) ) {
				if ( $entry === $ip ) {
					return true;
				}
				continue;
			}
			list( $net, $bits ) = explode( '/', $entry, 2 );
			$net_bin            = filter_var( $net, FILTER_VALIDATE_IP ) ? inet_pton( $net ) : false;
			$bits               = (int) $bits;
			if ( false === $net_bin || strlen( $net_bin ) !== strlen( $bin ) || $bits < 0 || $bits > strlen( $bin ) * 8 ) {
				continue;
			}
			$bytes = intdiv( $bits, 8 );
			$rest  = $bits % 8;
			if ( substr( $bin, 0, $bytes ) !== substr( $net_bin, 0, $bytes ) ) {
				continue;
			}
			if ( 0 === $rest || 0 === ( ( ord( $bin[ $bytes ] ) ^ ord( $net_bin[ $bytes ] ) ) & ( 0xFF << ( 8 - $rest ) ) & 0xFF ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether this request comes straight from Cloudflare (or another proxy the site trusts).
	 *
	 * @return bool
	 */
	public static function via_trusted_proxy() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ranges = array(
			'173.245.48.0/20',
			'103.21.244.0/22',
			'103.22.200.0/22',
			'103.31.4.0/22',
			'141.101.64.0/18',
			'108.162.192.0/18',
			'190.93.240.0/20',
			'188.114.96.0/20',
			'197.234.240.0/22',
			'198.41.128.0/17',
			'162.158.0.0/15',
			'104.16.0.0/13',
			'104.24.0.0/14',
			'172.64.0.0/13',
			'131.0.72.0/22',
			'2400:cb00::/32',
			'2606:4700::/32',
			'2803:f800::/32',
			'2405:b500::/32',
			'2405:8100::/32',
			'2a06:98c0::/29',
			'2c0f:f248::/32',
		);
		/**
		 * Proxies whose CF-IPCountry header is trusted (Cloudflare's ranges by default).
		 *
		 * @param string[] $ranges Addresses and CIDR ranges.
		 */
		$ranges = (array) apply_filters( 'slpp_trusted_proxies', $ranges );
		return self::in_ranges( $remote, $ranges );
	}

	/**
	 * Two-letter country of an IP address, or '' when unknown.
	 *
	 * Order: Transara Pro's country database, Cloudflare's CF-IPCountry header (only on requests that
	 * really come from Cloudflare), then the optional free lookup service (off by default, cached
	 * for 30 days).
	 *
	 * @param string $ip IP address.
	 * @return string
	 */
	public static function country( $ip ) {
		$country = '';
		if ( '' !== $ip && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			if ( class_exists( 'TRP_Geo' ) && method_exists( 'TRP_Geo', 'country' ) ) {
				$country = (string) TRP_Geo::country( $ip );
			}
			if ( '' === $country && $ip === self::ip() && isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) && self::via_trusted_proxy() ) {
				$country = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) );
			}
			if ( '' === $country && self::get( 'geo_lookup' ) && filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				$country = self::remote_country( $ip );
			}
		}
		/**
		 * Country code of an IP address ('' when unknown).
		 *
		 * @param string $country Two-letter code.
		 * @param string $ip      IP address.
		 */
		$country = strtoupper( (string) apply_filters( 'slpp_ip_country', $country, $ip ) );
		return preg_match( '/^[A-Z]{2}$/', $country ) && ! in_array( $country, array( 'XX', 'T1' ), true ) ? $country : '';
	}

	/**
	 * The optional outside lookup (ipapi.co or ip-api.com), cached per IP for 30 days.
	 *
	 * @param string $ip Public IP.
	 * @return string
	 */
	private static function remote_country( $ip ) {
		$key    = 'slpp_geo_' . md5( $ip );
		$cached = get_transient( $key );
		if ( false !== $cached ) {
			return (string) $cached;
		}
		if ( 'ip-api' === self::get( 'geo_service' ) ) {
			$url = 'http://ip-api.com/line/' . rawurlencode( $ip ) . '?fields=countryCode';
		} else {
			$url = 'https://ipapi.co/' . rawurlencode( $ip ) . '/country/';
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 3,
				'user-agent' => 'WordPress',
			)
		);
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			// Try again later, but not on every login.
			set_transient( $key, '', HOUR_IN_SECONDS );
			return '';
		}
		$country = strtoupper( trim( wp_remote_retrieve_body( $response ) ) );
		$country = preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '';
		set_transient( $key, $country, 30 * DAY_IN_SECONDS );
		return $country;
	}

	/**
	 * Country name for display.
	 *
	 * @param string $code Two-letter code.
	 * @return string
	 */
	public static function country_name( $code ) {
		if ( '' === (string) $code ) {
			return __( 'Unknown', 'sarala-login-page-pro' );
		}
		if ( class_exists( 'Locale' ) ) {
			$name = Locale::getDisplayRegion( '-' . $code, get_user_locale() );
			if ( $name && $name !== $code ) {
				return $name . ' (' . $code . ')';
			}
		}
		return $code;
	}

	/**
	 * The network of an IP: the IPv4 /16 or the IPv6 /48.
	 *
	 * @param string $ip IP.
	 * @return string
	 */
	public static function network( $ip ) {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$parts = explode( '.', $ip );
			return $parts[0] . '.' . $parts[1] . '.0.0/16';
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$hex = bin2hex( inet_pton( $ip ) );
			return implode( ':', str_split( substr( $hex, 0, 12 ), 4 ) ) . '::/48';
		}
		return '';
	}

	/**
	 * Browser and system of a user agent, e.g. "Chrome on Windows".
	 *
	 * @param string $ua User agent.
	 * @return string
	 */
	public static function device( $ua ) {
		if ( class_exists( 'SARALOPA_Login_Log' ) ) {
			$described = SARALOPA_Login_Log::describe_device( (string) $ua );
			return $described[0];
		}
		return '' !== (string) $ua ? substr( (string) $ua, 0, 60 ) : __( 'Unknown', 'sarala-login-page-pro' );
	}

	/**
	 * The current request's user agent.
	 *
	 * @return string
	 */
	public static function user_agent() {
		return isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '';
	}

	/**
	 * Whether this is an API request (XML-RPC, REST), where screens and redirects make no sense.
	 *
	 * @return bool
	 */
	public static function is_api_request() {
		return ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI );
	}

	/**
	 * Whether this is a normal form post to the login page.
	 *
	 * @return bool
	 */
	public static function is_login_page_post() {
		global $pagenow;
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		return 'wp-login.php' === $pagenow && 'post' === $method && ! wp_doing_ajax();
	}

	/**
	 * Address on the login page.
	 *
	 * @param array $args Query arguments.
	 * @return string
	 */
	public static function login_url( $args = array() ) {
		return add_query_arg( $args, wp_login_url() );
	}

	// ---------------------------------------------------------------- Settings screen.

	/**
	 * Menu entry.
	 */
	public static function menu() {
		if ( ! SLPP_Owner::current_user_is_boss() ) {
			return;
		}
		add_submenu_page(
			'sarala-login-page',
			__( 'Login security', 'sarala-login-page-pro' ),
			__( 'Login security', 'sarala-login-page-pro' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Clean a list of roles.
	 *
	 * @param mixed $roles Submitted roles.
	 * @return string[]
	 */
	private static function clean_roles( $roles ) {
		return array_values( array_intersect( array_map( 'sanitize_key', (array) $roles ), array_keys( wp_roles()->get_names() ) ) );
	}

	/**
	 * Clean per-role numbers.
	 *
	 * @param mixed $values Submitted values.
	 * @param int   $max    Highest value.
	 * @return array
	 */
	private static function clean_role_numbers( $values, $max ) {
		$clean = array();
		foreach ( array_keys( wp_roles()->get_names() ) as $role ) {
			$value = isset( $values[ $role ] ) ? absint( $values[ $role ] ) : 0;
			if ( $value ) {
				$clean[ $role ] = min( $max, $value );
			}
		}
		return $clean;
	}

	/**
	 * Save the settings.
	 */
	public static function handle_form() {
		if ( ! SLPP_Owner::current_user_is_boss() ) {
			wp_die( esc_html__( 'Only the super admin can do this.', 'sarala-login-page-pro' ) );
		}
		check_admin_referer( 'slpp_security' );
		$in  = isset( $_POST['slpp'] ) && is_array( $_POST['slpp'] ) ? map_deep( wp_unslash( $_POST['slpp'] ), 'sanitize_text_field' ) : array();
		$old = self::get();

		$clean = array();
		foreach ( array( 'strong_on', 'expiry_on', 'reset_expiry_on', 'notify_user', 'notify_admin', 'user_sessions', 'suspicious_on', 'notify_login_user', 'verify_admin', 'geo_lookup' ) as $key ) {
			$clean[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		$clean['strong_roles']         = self::clean_roles( isset( $in['strong_roles'] ) ? $in['strong_roles'] : array() );
		$clean['expiry_roles']         = self::clean_roles( isset( $in['expiry_roles'] ) ? $in['expiry_roles'] : array() );
		$clean['reset_disabled_roles'] = self::clean_roles( isset( $in['reset_disabled_roles'] ) ? $in['reset_disabled_roles'] : array() );
		$clean['min_length']           = isset( $in['min_length'] ) ? min( 64, max( 8, absint( $in['min_length'] ) ) ) : 12;
		$clean['expiry_days']          = isset( $in['expiry_days'] ) ? min( 3650, max( 1, absint( $in['expiry_days'] ) ) ) : 90;
		$clean['history']              = isset( $in['history'] ) ? min( 24, absint( $in['history'] ) ) : 5;
		$clean['remind_days']          = isset( $in['remind_days'] ) ? min( 60, absint( $in['remind_days'] ) ) : 7;
		$clean['reset_limit']          = isset( $in['reset_limit'] ) ? min( 100, absint( $in['reset_limit'] ) ) : 3;
		$clean['reset_expiry_hours']   = isset( $in['reset_expiry_hours'] ) ? min( 72, max( 1, absint( $in['reset_expiry_hours'] ) ) ) : 2;
		$clean['max_sessions']         = self::clean_role_numbers( isset( $in['max_sessions'] ) ? $in['max_sessions'] : array(), 100 );
		$clean['idle']                 = self::clean_role_numbers( isset( $in['idle'] ) ? $in['idle'] : array(), 100000 );
		$clean['absolute']             = self::clean_role_numbers( isset( $in['absolute'] ) ? $in['absolute'] : array(), 8760 );
		$clean['max_action']           = isset( $in['max_action'] ) && 'refuse' === $in['max_action'] ? 'refuse' : 'oldest';
		$clean['geo_service']          = isset( $in['geo_service'] ) && 'ip-api' === $in['geo_service'] ? 'ip-api' : 'ipapi';
		$clean['failed_threshold']     = isset( $in['failed_threshold'] ) ? min( 1000, absint( $in['failed_threshold'] ) ) : 5;
		$clean['notify_admins']        = array();
		foreach ( isset( $in['notify_admins'] ) ? (array) $in['notify_admins'] : array() as $id ) {
			$user = get_userdata( absint( $id ) );
			if ( $user && self::is_admin_user( $user ) ) {
				$clean['notify_admins'][] = $user->ID;
			}
		}

		update_option( self::OPTION, $clean, false );
		self::flush();

		// Password expiry was just turned on: everyone's time starts now, so nobody is locked out at once.
		if ( $clean['expiry_on'] && ! $old['expiry_on'] && $clean['expiry_roles'] ) {
			SLPP_Passwords::start_expiry_clock( $clean['expiry_roles'] );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&saved=1' ) );
		exit;
	}

	/**
	 * Role checkboxes.
	 *
	 * @param string   $name    Setting.
	 * @param string[] $checked Checked roles.
	 */
	private static function role_boxes( $name, $checked ) {
		echo '<div class="slpp-grid">';
		foreach ( wp_roles()->get_names() as $role => $label ) {
			printf(
				'<label class="slpp-item"><input type="checkbox" name="slpp[%1$s][]" value="%2$s" %3$s /> %4$s</label>',
				esc_attr( $name ),
				esc_attr( $role ),
				checked( in_array( $role, (array) $checked, true ), true, false ),
				esc_html( translate_user_role( $label ) )
			);
		}
		echo '</div>';
	}

	/**
	 * A checkbox.
	 *
	 * @param string $key   Setting.
	 * @param string $label Label.
	 */
	private static function check( $key, $label ) {
		printf(
			'<label class="saralopa-check"><input type="checkbox" name="slpp[%1$s]" value="1" %2$s /> %3$s</label>',
			esc_attr( $key ),
			checked( 1, (int) self::get( $key ), false ),
			esc_html( $label )
		);
	}

	/**
	 * A number field.
	 *
	 * @param string $key   Setting.
	 * @param string $label Label before.
	 * @param string $after Text after.
	 * @param int    $min   Minimum.
	 */
	private static function number( $key, $label, $after, $min = 0 ) {
		printf(
			'<p><label>%1$s <input type="number" class="small-text" min="%4$d" name="slpp[%2$s]" value="%3$d" /> %5$s</label></p>',
			esc_html( $label ),
			esc_attr( $key ),
			(int) self::get( $key ),
			(int) $min,
			esc_html( $after )
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! SLPP_Owner::current_user_is_boss() ) {
			return;
		}
		$s = self::get();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$saved = ! empty( $_GET['saved'] );
		?>
		<div class="wrap saralopa-admin slpp-security">
			<h1><?php esc_html_e( 'Login security', 'sarala-login-page-pro' ); ?></h1>
			<?php if ( self::disabled() ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'SLPP_DISABLE_SECURITY is set in wp-config.php, so the password, session and suspicious login features are switched off. Remove it to switch them on again.', 'sarala-login-page-pro' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'sarala-login-page-pro' ); ?></p></div>
			<?php endif; ?>
			<p class="description">
				<?php esc_html_e( 'See who is logged in on Active sessions, and suspicious logins on Suspicious logins.', 'sarala-login-page-pro' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . SLPP_Sessions::PAGE ) ); ?>"><?php esc_html_e( 'Active sessions', 'sarala-login-page-pro' ); ?></a> ·
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . SLPP_Suspicious::PAGE ) ); ?>"><?php esc_html_e( 'Suspicious logins', 'sarala-login-page-pro' ); ?></a>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="slpp_security" />
				<?php wp_nonce_field( 'slpp_security' ); ?>

				<div class="saralopa-card" id="slpp-strong">
					<h2><?php esc_html_e( 'Strong passwords', 'sarala-login-page-pro' ); ?></h2>
					<?php self::check( 'strong_on', __( 'Require strong passwords for these roles', 'sarala-login-page-pro' ) ); ?>
					<?php self::role_boxes( 'strong_roles', $s['strong_roles'] ); ?>
					<?php self::number( 'min_length', __( 'At least', 'sarala-login-page-pro' ), __( 'characters', 'sarala-login-page-pro' ), 8 ); ?>
					<p class="description"><?php esc_html_e( 'Checked whenever a password is set: on the profile screen, the reset password screen, sign-up, and WooCommerce\'s account, sign-up, checkout and reset forms. One of the 1,000 most common passwords, or a password containing the username, display name or email name, is refused. The "Confirm use of weak password" box is hidden for these roles.', 'sarala-login-page-pro' ); ?></p>
				</div>

				<div class="saralopa-card" id="slpp-expiry">
					<h2><?php esc_html_e( 'Password expiry', 'sarala-login-page-pro' ); ?></h2>
					<?php self::check( 'expiry_on', __( 'Make passwords expire for these roles', 'sarala-login-page-pro' ) ); ?>
					<?php self::role_boxes( 'expiry_roles', $s['expiry_roles'] ); ?>
					<?php self::number( 'expiry_days', __( 'Passwords expire after', 'sarala-login-page-pro' ), __( 'days', 'sarala-login-page-pro' ), 1 ); ?>
					<?php self::number( 'history', __( 'Do not allow the last', 'sarala-login-page-pro' ), __( 'passwords again (0 = allow)', 'sarala-login-page-pro' ) ); ?>
					<?php self::number( 'remind_days', __( 'Email a reminder', 'sarala-login-page-pro' ), __( 'days before (0 = no reminder)', 'sarala-login-page-pro' ) ); ?>
					<p class="description"><?php esc_html_e( 'When you turn this on, every user\'s clock starts now, so nobody is locked out at once. Someone logging in with an expired password is taken straight to the "choose a new password" screen, and cannot use the dashboard until they have chosen one. This replaces the simpler password expiry of the free plugin while it is on.', 'sarala-login-page-pro' ); ?></p>
				</div>

				<div class="saralopa-card" id="slpp-reset">
					<h2><?php esc_html_e( 'Password reset protection', 'sarala-login-page-pro' ); ?></h2>
					<?php self::number( 'reset_limit', __( 'Allow', 'sarala-login-page-pro' ), __( 'reset requests per hour per IP address and per account (0 = no limit)', 'sarala-login-page-pro' ) ); ?>
					<p class="description"><?php esc_html_e( 'The "Lost your password?" form always shows the same message, whether or not the account exists, so it cannot be used to find out who has an account.', 'sarala-login-page-pro' ); ?></p>
					<?php self::check( 'reset_expiry_on', __( 'Make reset links expire sooner', 'sarala-login-page-pro' ) ); ?>
					<?php self::number( 'reset_expiry_hours', __( 'Reset links work for', 'sarala-login-page-pro' ), __( 'hours (WordPress default: 24)', 'sarala-login-page-pro' ), 1 ); ?>
					<?php self::check( 'notify_user', __( 'Email users when their password was reset', 'sarala-login-page-pro' ) ); ?>
					<?php self::check( 'notify_admin', __( 'Email the administrators below when a user changes their password on the profile or My Account screen', 'sarala-login-page-pro' ) ); ?>
					<h3><?php esc_html_e( 'Turn off password reset by email for', 'sarala-login-page-pro' ); ?></h3>
					<?php self::role_boxes( 'reset_disabled_roles', $s['reset_disabled_roles'] ); ?>
					<p class="description slpp-warning"><strong><?php esc_html_e( 'Careful:', 'sarala-login-page-pro' ); ?></strong> <?php esc_html_e( 'users with these roles can no longer reset a forgotten password themselves; another administrator has to set a new one for them. The site\'s only administrator can always reset their password, so you are never locked out.', 'sarala-login-page-pro' ); ?></p>
				</div>

				<div class="saralopa-card" id="slpp-sessions">
					<h2><?php esc_html_e( 'Sessions', 'sarala-login-page-pro' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Leave a field at 0 for no limit. When a user has several roles, the most generous one counts.', 'sarala-login-page-pro' ); ?></p>
					<table class="widefat striped">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Role', 'sarala-login-page-pro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Devices at the same time', 'sarala-login-page-pro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Log out after idle (minutes)', 'sarala-login-page-pro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Session length (hours)', 'sarala-login-page-pro' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( wp_roles()->get_names() as $role => $label ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( translate_user_role( $label ) ); ?></th>
									<?php foreach ( array( 'max_sessions', 'idle', 'absolute' ) as $key ) : ?>
										<td><input type="number" min="0" class="small-text" name="slpp[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( $role ); ?>]" value="<?php echo esc_attr( isset( $s[ $key ][ $role ] ) ? (int) $s[ $key ][ $role ] : 0 ); ?>" aria-label="<?php echo esc_attr( translate_user_role( $label ) . ' ' . $key ); ?>" /></td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p>
						<label><input type="radio" name="slpp[max_action]" value="oldest" <?php checked( 'oldest', $s['max_action'] ); ?> /> <?php esc_html_e( 'Too many devices: log out the oldest session (recommended)', 'sarala-login-page-pro' ); ?></label><br />
						<label><input type="radio" name="slpp[max_action]" value="refuse" <?php checked( 'refuse', $s['max_action'] ); ?> /> <?php esc_html_e( 'Too many devices: refuse the new login (administrators always get the oldest session logged out instead)', 'sarala-login-page-pro' ); ?></label>
					</p>
					<?php self::check( 'user_sessions', __( 'Show users their own sessions on their profile and in WooCommerce My Account, with "Log out other devices"', 'sarala-login-page-pro' ) ); ?>
				</div>

				<div class="saralopa-card" id="slpp-suspicious">
					<h2><?php esc_html_e( 'Suspicious logins', 'sarala-login-page-pro' ); ?></h2>
					<?php self::check( 'suspicious_on', __( 'Watch for suspicious logins and send alerts', 'sarala-login-page-pro' ) ); ?>
					<p class="description"><?php esc_html_e( 'A login is suspicious when it comes from a new country, from a new network on a new device, from another country than a login less than 2 hours earlier, after many failed attempts, or from an IP address on Transara Pro\'s list of malicious addresses.', 'sarala-login-page-pro' ); ?></p>
					<?php self::number( 'failed_threshold', __( 'Many failed attempts means', 'sarala-login-page-pro' ), __( 'or more in the hour before (0 = ignore)', 'sarala-login-page-pro' ) ); ?>
					<?php self::check( 'notify_login_user', __( 'Email the user too, with a "This wasn\'t me" link that logs out all their sessions and makes them choose a new password', 'sarala-login-page-pro' ) ); ?>
					<h3><?php esc_html_e( 'Administrators who get security emails', 'sarala-login-page-pro' ); ?></h3>
					<div class="slpp-grid">
						<?php foreach ( get_users( array( 'role' => 'administrator' ) ) as $admin ) : ?>
							<label class="slpp-item"><input type="checkbox" name="slpp[notify_admins][]" value="<?php echo esc_attr( $admin->ID ); ?>" <?php checked( in_array( $admin->ID, array_map( 'intval', (array) $s['notify_admins'] ), true ) ); ?> /> <?php echo esc_html( $admin->display_name . ' (' . $admin->user_email . ')' ); ?></label>
						<?php endforeach; ?>
					</div>
					<p class="description"><?php esc_html_e( 'None ticked: all administrators.', 'sarala-login-page-pro' ); ?></p>
					<?php self::check( 'verify_admin', __( 'Hold suspicious administrator logins until a code sent by email is entered', 'sarala-login-page-pro' ) ); ?>
					<p class="description slpp-warning"><?php esc_html_e( 'Only turn this on when this site sends email reliably. If you are ever locked out, add define( \'SLPP_DISABLE_SECURITY\', true ); to wp-config.php.', 'sarala-login-page-pro' ); ?></p>

					<h3><?php esc_html_e( 'Country of an IP address', 'sarala-login-page-pro' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Taken from Transara Pro\'s country database when it is installed, or from Cloudflare when your site is behind it. Otherwise it stays unknown and only the network and device are compared, unless you turn on the lookup below.', 'sarala-login-page-pro' ); ?></p>
					<?php self::check( 'geo_lookup', __( 'Look up unknown countries with a free outside service', 'sarala-login-page-pro' ) ); ?>
					<p>
						<label><input type="radio" name="slpp[geo_service]" value="ipapi" <?php checked( 'ipapi', $s['geo_service'] ); ?> /> ipapi.co (HTTPS)</label><br />
						<label><input type="radio" name="slpp[geo_service]" value="ip-api" <?php checked( 'ip-api', $s['geo_service'] ); ?> /> ip-api.com <?php esc_html_e( '(free plan: plain HTTP)', 'sarala-login-page-pro' ); ?></label>
					</p>
					<p class="description"><?php esc_html_e( 'The visitor\'s IP address is sent to the chosen service once per login from a new address; the answer is kept for 30 days. Mention this in your privacy policy.', 'sarala-login-page-pro' ); ?></p>
				</div>

				<?php submit_button(); ?>
			</form>
			<p class="description"><?php esc_html_e( 'Emergency: add define( \'SLPP_DISABLE_SECURITY\', true ); to wp-config.php to switch off the password, session and suspicious login features at once.', 'sarala-login-page-pro' ); ?></p>
		</div>
		<?php
	}
}
