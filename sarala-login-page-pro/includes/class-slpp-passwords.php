<?php
/**
 * Passwords: strong passwords per role, password expiry with history and reminders, and password
 * reset protection (rate limits, no user enumeration, shorter links, notifications).
 *
 * @package SaralaLoginPagePro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Password rules.
 */
class SLPP_Passwords {

	const CHANGED     = '_slpp_pw_changed';
	const HISTORY     = '_slpp_pw_history';
	const REMINDED    = '_slpp_pw_reminded';
	const FORCE_RESET = '_slpp_force_reset';

	/**
	 * Set while Pro itself makes a reset key (expired password, "This wasn't me"), so turning off
	 * reset by email for a role never blocks those.
	 *
	 * @var bool
	 */
	private static $internal_key = false;

	/**
	 * The common password list.
	 *
	 * @var array|null
	 */
	private static $common = null;

	/**
	 * Hook everything up.
	 */
	public static function init() {
		// Remember when passwords change, whatever made the change.
		add_action( 'user_register', array( __CLASS__, 'mark_changed' ) );
		add_action( 'password_reset', array( __CLASS__, 'on_password_reset' ) );
		add_action( 'after_password_reset', array( __CLASS__, 'after_reset' ), 20, 2 );
		add_action( 'profile_update', array( __CLASS__, 'on_profile_update' ), 20, 2 );
		add_action( 'wp_set_password', array( __CLASS__, 'on_set_password' ), 20, 2 );

		// Strong passwords and password history.
		add_action( 'user_profile_update_errors', array( __CLASS__, 'check_profile' ), 20, 3 );
		add_action( 'validate_password_reset', array( __CLASS__, 'check_reset' ), 20, 2 );
		add_filter( 'registration_errors', array( __CLASS__, 'check_registration' ), 20, 3 );
		add_action( 'woocommerce_save_account_details_errors', array( __CLASS__, 'check_wc_account' ), 20, 2 );
		add_filter( 'woocommerce_process_registration_errors', array( __CLASS__, 'check_wc_registration' ), 20, 4 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'check_wc_checkout' ), 20, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'profile_assets' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'login_assets' ) );
		add_action( 'resetpass_form', array( __CLASS__, 'reset_hint' ) );

		// Expired passwords (and resets forced after "This wasn't me").
		add_filter( 'authenticate', array( __CLASS__, 'check_expired' ), 125 );
		add_action( 'admin_init', array( __CLASS__, 'guard_admin' ), 1 );
		add_filter( 'login_message', array( __CLASS__, 'login_message' ) );
		add_action( 'slpp_daily', array( __CLASS__, 'send_reminders' ) );
		if ( SLPP_Security::get( 'expiry_on' ) ) {
			// Pro's expiry replaces the free plugin's simpler one.
			remove_filter( 'authenticate', array( 'SARALOPA_Security', 'check_expiry' ), 120 );
		}

		// Reset protection.
		add_action( 'lostpassword_post', array( __CLASS__, 'protect_reset' ), 5, 2 );
		add_filter( 'allow_password_reset', array( __CLASS__, 'allow_reset' ), 20, 2 );
		add_filter( 'password_reset_expiration', array( __CLASS__, 'reset_expiration' ) );
	}

	/**
	 * What is switched on, for other plugins (for example Transara's security screen).
	 *
	 * @return array<string, bool|int|string[]> Keys: strong_passwords, min_length, strong_roles,
	 *                                          expiry, expiry_days, history, reset_rate_limit,
	 *                                          reset_disabled_roles, short_reset_links, disabled.
	 */
	public static function status() {
		$s   = SLPP_Security::get();
		$off = SLPP_Security::disabled();
		return array(
			'strong_passwords'     => ! $off && (bool) $s['strong_on'],
			'min_length'           => (int) $s['min_length'],
			'strong_roles'         => (array) $s['strong_roles'],
			'expiry'               => ! $off && (bool) $s['expiry_on'],
			'expiry_days'          => (int) $s['expiry_days'],
			'history'              => (int) $s['history'],
			'reset_rate_limit'     => $off ? 0 : (int) $s['reset_limit'],
			'reset_disabled_roles' => (array) $s['reset_disabled_roles'],
			'short_reset_links'    => ! $off && (bool) $s['reset_expiry_on'],
			'disabled'             => $off,
		);
	}

	// ---------------------------------------------------------------- Change tracking.

	/**
	 * Remember when a user's password was set.
	 *
	 * @param int $user_id User ID.
	 */
	public static function mark_changed( $user_id ) {
		update_user_meta( (int) $user_id, self::CHANGED, time() );
		delete_user_meta( (int) $user_id, self::FORCE_RESET );
	}

	/**
	 * Start the expiry clock now for everyone with these roles.
	 *
	 * @param string[] $roles Roles.
	 */
	public static function start_expiry_clock( $roles ) {
		$ids = get_users(
			array(
				'role__in' => (array) $roles,
				'fields'   => 'ID',
			)
		);
		foreach ( $ids as $id ) {
			update_user_meta( (int) $id, self::CHANGED, time() );
			delete_user_meta( (int) $id, self::REMINDED );
		}
	}

	/**
	 * Password reset through the reset screen (before it is saved).
	 *
	 * @param WP_User $user User.
	 */
	public static function on_password_reset( $user ) {
		if ( $user instanceof WP_User ) {
			self::mark_changed( $user->ID );
		}
	}

	/**
	 * Any password change through wp_set_password().
	 *
	 * @param string $password New password.
	 * @param int    $user_id  User ID.
	 */
	public static function on_set_password( $password, $user_id ) {
		self::mark_changed( $user_id );
		self::remember_hash( $user_id );
	}

	/**
	 * Password changed on the profile screen, My Account or by an administrator.
	 *
	 * @param int     $user_id  User ID.
	 * @param WP_User $old_user Before.
	 */
	public static function on_profile_update( $user_id, $old_user = null ) {
		$user = get_userdata( $user_id );
		if ( ! $user || ! $old_user instanceof WP_User || $old_user->user_pass === $user->user_pass ) {
			return;
		}
		self::mark_changed( $user_id );
		self::remember_hash( $user_id );

		$by = get_current_user_id();
		SLPP_Security::log( 'password_changed', $user->display_name, $by ? $by : $user_id, $user_id );

		// WordPress itself emails the user; tell the administrators when asked.
		if ( SLPP_Security::get( 'notify_admin' ) && ! SLPP_Security::disabled() ) {
			$to = wp_list_pluck( SLPP_Security::admins_to_notify(), 'user_email' );
			$to = array_diff( $to, array( $user->user_email ) );
			if ( $to ) {
				SLPP_Security::mail(
					array_values( $to ),
					/* translators: %s: user name. */
					sprintf( __( 'Password changed for %s', 'sarala-login-page-pro' ), $user->user_login ),
					array(
						/* translators: 1: user name, 2: email. */
						sprintf( __( 'The password of %1$s (%2$s) was changed.', 'sarala-login-page-pro' ), $user->user_login, $user->user_email ),
						/* translators: %s: date and time. */
						sprintf( __( 'Time: %s', 'sarala-login-page-pro' ), wp_date( 'Y-m-d H:i T' ) ),
						/* translators: %s: IP address. */
						sprintf( __( 'IP address: %s', 'sarala-login-page-pro' ), SLPP_Security::ip() ),
					)
				);
			}
		}
	}

	/**
	 * Keep the hash of the current password for the "don't reuse" rule.
	 *
	 * @param int $user_id User ID.
	 */
	private static function remember_hash( $user_id ) {
		$keep = (int) SLPP_Security::get( 'history' );
		if ( ! SLPP_Security::get( 'expiry_on' ) || $keep < 1 ) {
			return;
		}
		clean_user_cache( $user_id );
		$user = get_userdata( $user_id );
		if ( ! $user || ! SLPP_Security::has_role( $user, SLPP_Security::get( 'expiry_roles' ) ) ) {
			return;
		}
		$list = get_user_meta( $user_id, self::HISTORY, true );
		$list = is_array( $list ) ? $list : array();
		if ( in_array( $user->user_pass, $list, true ) ) {
			return;
		}
		array_unshift( $list, $user->user_pass );
		update_user_meta( $user_id, self::HISTORY, array_slice( $list, 0, $keep ) );
	}

	/**
	 * After a reset through "Lost your password?": tell the user and log it.
	 *
	 * @param WP_User $user User.
	 */
	public static function after_reset( $user ) {
		if ( ! $user instanceof WP_User ) {
			return;
		}
		self::mark_changed( $user->ID );
		self::remember_hash( $user->ID );
		SLPP_Security::log( 'password_reset', '', $user->ID );

		if ( SLPP_Security::get( 'notify_user' ) && ! SLPP_Security::disabled() ) {
			SLPP_Security::mail(
				$user->user_email,
				__( 'Your password was reset', 'sarala-login-page-pro' ),
				array(
					/* translators: %s: user's name. */
					sprintf( __( 'Hi %s,', 'sarala-login-page-pro' ), $user->display_name ),
					'',
					__( 'The password of your account was just reset.', 'sarala-login-page-pro' ),
					/* translators: %s: date and time. */
					sprintf( __( 'Time: %s', 'sarala-login-page-pro' ), wp_date( 'Y-m-d H:i T' ) ),
					/* translators: %s: IP address. */
					sprintf( __( 'IP address: %s', 'sarala-login-page-pro' ), SLPP_Security::ip() ),
					'',
					__( 'If you did not do this, contact the site administrator right away.', 'sarala-login-page-pro' ),
				)
			);
		}
	}

	// ---------------------------------------------------------------- Strong passwords.

	/**
	 * The common password list.
	 *
	 * @return array<string, int>
	 */
	private static function common() {
		if ( null === self::$common ) {
			$list         = include SLPP_DIR . 'includes/common-passwords.php';
			self::$common = array_flip( is_array( $list ) ? $list : array() );
		}
		return self::$common;
	}

	/**
	 * Whether a password is (based on) a very common one, e.g. "dragon", "Dragon2024!".
	 *
	 * @param string $password Password.
	 * @return bool
	 */
	public static function is_common( $password ) {
		$lower  = strtolower( $password );
		$common = self::common();
		if ( isset( $common[ $lower ] ) ) {
			return true;
		}
		$core = preg_replace( '/^[\d\W_]+|[\d\W_]+$/', '', $lower );
		return strlen( (string) $core ) >= 4 && isset( $common[ $core ] );
	}

	/**
	 * Whether the strong password rules apply to these roles.
	 *
	 * @param string[] $roles Roles.
	 * @return bool
	 */
	private static function strong_applies( $roles ) {
		return SLPP_Security::get( 'strong_on' ) && ! SLPP_Security::disabled() && (bool) array_intersect( (array) $roles, (array) SLPP_Security::get( 'strong_roles' ) );
	}

	/**
	 * Check a new password.
	 *
	 * @param string $password New password (plain).
	 * @param object $user     User or a stand-in with user_login, user_email, display_name, ID.
	 * @param array  $roles    Roles the user has (or will have).
	 * @return string[] Problems; empty when fine.
	 */
	public static function problems( $password, $user, $roles ) {
		$problems = array();
		$password = (string) $password;
		if ( '' === $password || SLPP_Security::disabled() ) {
			return $problems;
		}

		if ( self::strong_applies( $roles ) ) {
			$min = (int) SLPP_Security::get( 'min_length' );
			if ( mb_strlen( $password ) < $min ) {
				/* translators: %d: number of characters. */
				$problems[] = sprintf( _n( 'The password must be at least %d character long.', 'The password must be at least %d characters long.', $min, 'sarala-login-page-pro' ), $min );
			}
			if ( self::is_common( $password ) ) {
				$problems[] = __( 'This password is one of the most common passwords. Please choose another one.', 'sarala-login-page-pro' );
			}
			$lower = strtolower( $password );
			$names = array();
			if ( ! empty( $user->user_login ) ) {
				$names[] = $user->user_login;
			}
			if ( ! empty( $user->user_email ) ) {
				$names[] = strstr( $user->user_email, '@', true );
			}
			if ( ! empty( $user->display_name ) ) {
				$names[] = str_replace( ' ', '', $user->display_name );
				foreach ( preg_split( '/\s+/', $user->display_name ) as $word ) {
					if ( mb_strlen( $word ) >= 4 ) {
						$names[] = $word;
					}
				}
			}
			foreach ( $names as $name ) {
				$name = strtolower( (string) $name );
				if ( mb_strlen( $name ) >= 3 && false !== strpos( $lower, $name ) ) {
					$problems[] = __( 'The password must not contain your username, name or email address.', 'sarala-login-page-pro' );
					break;
				}
			}
		}

		// Password history.
		$keep = (int) SLPP_Security::get( 'history' );
		if ( ! empty( $user->ID ) && $keep > 0 && SLPP_Security::get( 'expiry_on' ) && array_intersect( (array) $roles, (array) SLPP_Security::get( 'expiry_roles' ) ) ) {
			$hashes = get_user_meta( $user->ID, self::HISTORY, true );
			$hashes = is_array( $hashes ) ? $hashes : array();
			$stored = get_userdata( $user->ID );
			if ( $stored ) {
				array_unshift( $hashes, $stored->user_pass );
			}
			foreach ( array_slice( array_unique( $hashes ), 0, $keep ) as $hash ) {
				if ( wp_check_password( $password, $hash, $user->ID ) ) {
					/* translators: %d: number of passwords. */
					$problems[] = sprintf( _n( 'Please choose a password other than your last %d password.', 'Please choose a password that is not one of your last %d passwords.', $keep, 'sarala-login-page-pro' ), $keep );
					break;
				}
			}
		}

		return array_unique( $problems );
	}

	/**
	 * Add problems to an error object.
	 *
	 * @param WP_Error $errors   Errors.
	 * @param string[] $problems Problems.
	 */
	private static function add_errors( $errors, $problems ) {
		foreach ( $problems as $i => $problem ) {
			$errors->add( 'slpp_weak_password_' . $i, '<strong>' . esc_html__( 'Error:', 'sarala-login-page-pro' ) . '</strong> ' . esc_html( $problem ), array( 'form-field' => 'pass1' ) );
		}
	}

	/**
	 * A stand-in for a user that does not exist yet.
	 *
	 * @param string $login Username.
	 * @param string $email Email.
	 * @return object
	 */
	private static function new_user( $login, $email ) {
		return (object) array(
			'ID'           => 0,
			'user_login'   => (string) $login,
			'user_email'   => (string) $email,
			'display_name' => '',
		);
	}

	/**
	 * Profile screen, Users > Add New and admin edits.
	 *
	 * @param WP_Error $errors Errors.
	 * @param bool     $update Whether an existing user is updated.
	 * @param object   $user   User data (user_pass holds the new plain password when one was set).
	 */
	public static function check_profile( $errors, $update, $user ) {
		if ( empty( $user->user_pass ) ) {
			return;
		}
		$roles = array();
		$check = $user;
		if ( $update && ! empty( $user->ID ) ) {
			$existing = get_userdata( $user->ID );
			if ( $existing ) {
				$roles = (array) $existing->roles;
				$check = (object) array(
					'ID'           => $existing->ID,
					'user_login'   => $existing->user_login,
					'user_email'   => ! empty( $user->user_email ) ? $user->user_email : $existing->user_email,
					'display_name' => ! empty( $user->display_name ) ? $user->display_name : $existing->display_name,
				);
			}
		}
		if ( ! empty( $user->role ) ) {
			$roles[] = $user->role;
		}
		self::add_errors( $errors, self::problems( $user->user_pass, $check, $roles ) );
	}

	/**
	 * The reset password screen (WordPress and WooCommerce).
	 *
	 * @param WP_Error         $errors Errors.
	 * @param WP_User|WP_Error $user   User.
	 */
	public static function check_reset( $errors, $user ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WordPress and WooCommerce check the reset key and nonce themselves.
		if ( isset( $_POST['pass1'] ) ) {
			$password = (string) wp_unslash( $_POST['pass1'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords are not sanitized.
		} elseif ( isset( $_POST['password_1'] ) ) {
			$password = (string) wp_unslash( $_POST['password_1'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords are not sanitized.
		} else {
			return;
		}
		// phpcs:enable
		if ( ! $user instanceof WP_User || '' === $password ) {
			return;
		}
		self::add_errors( $errors, self::problems( $password, $user, (array) $user->roles ) );
	}

	/**
	 * WordPress sign-up (when a plugin adds a password field to it).
	 *
	 * @param WP_Error $errors Errors.
	 * @param string   $login  Username.
	 * @param string   $email  Email.
	 * @return WP_Error
	 */
	public static function check_registration( $errors, $login, $email ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Core sign-up has no nonce; passwords are not sanitized.
		$password = '';
		foreach ( array( 'pass1', 'user_pass', 'password' ) as $field ) {
			if ( isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ) {
				$password = (string) wp_unslash( $_POST[ $field ] );
				break;
			}
		}
		// phpcs:enable
		if ( '' !== $password ) {
			self::add_errors( $errors, self::problems( $password, self::new_user( $login, $email ), array( get_option( 'default_role', 'subscriber' ) ) ) );
		}
		return $errors;
	}

	/**
	 * WooCommerce My Account > Account details.
	 *
	 * @param WP_Error $errors Errors.
	 * @param object   $user   User data (user_pass holds the new plain password when one was set).
	 */
	public static function check_wc_account( $errors, $user ) {
		if ( empty( $user->user_pass ) || empty( $user->ID ) ) {
			return;
		}
		$existing = get_userdata( $user->ID );
		if ( ! $existing ) {
			return;
		}
		$check = (object) array(
			'ID'           => $existing->ID,
			'user_login'   => $existing->user_login,
			'user_email'   => ! empty( $user->user_email ) ? $user->user_email : $existing->user_email,
			'display_name' => ! empty( $user->display_name ) ? $user->display_name : $existing->display_name,
		);
		self::add_errors( $errors, self::problems( $user->user_pass, $check, (array) $existing->roles ) );
	}

	/**
	 * WooCommerce sign-up.
	 *
	 * @param WP_Error $errors   Errors.
	 * @param string   $username Username.
	 * @param string   $password Password.
	 * @param string   $email    Email.
	 * @return WP_Error
	 */
	public static function check_wc_registration( $errors, $username, $password, $email ) {
		if ( is_wp_error( $errors ) && '' !== (string) $password ) {
			self::add_errors( $errors, self::problems( $password, self::new_user( $username, $email ), array( 'customer' ) ) );
		}
		return $errors;
	}

	/**
	 * WooCommerce checkout with "Create an account".
	 *
	 * @param array    $data   Posted checkout data.
	 * @param WP_Error $errors Errors.
	 */
	public static function check_wc_checkout( $data, $errors ) {
		if ( is_user_logged_in() || empty( $data['account_password'] ) || ( empty( $data['createaccount'] ) && ! ( function_exists( 'WC' ) && WC()->checkout() && WC()->checkout()->is_registration_required() ) ) ) {
			return;
		}
		$user = self::new_user( isset( $data['account_username'] ) ? $data['account_username'] : '', isset( $data['billing_email'] ) ? $data['billing_email'] : '' );
		foreach ( self::problems( $data['account_password'], $user, array( 'customer' ) ) as $i => $problem ) {
			$errors->add( 'slpp_weak_password_' . $i, esc_html( $problem ) );
		}
	}

	/**
	 * The requirement in words.
	 *
	 * @return string
	 */
	private static function hint_text() {
		$min = (int) SLPP_Security::get( 'min_length' );
		/* translators: %d: number of characters. */
		return sprintf( __( 'Use at least %d characters. Very common passwords and passwords containing your name or email are not accepted.', 'sarala-login-page-pro' ), $min );
	}

	/**
	 * Profile screens: hide "Confirm use of weak password" and show the requirement.
	 *
	 * @param string $hook Admin page.
	 */
	public static function profile_assets( $hook ) {
		if ( ! in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$user = 'user-edit.php' === $hook && isset( $_GET['user_id'] ) ? get_userdata( absint( $_GET['user_id'] ) ) : wp_get_current_user();
		if ( ! $user || ! self::strong_applies( (array) $user->roles ) ) {
			return;
		}
		wp_add_inline_style( 'wp-admin', '.pw-weak{display:none!important}' );
		wp_add_inline_script(
			'user-profile',
			'document.addEventListener("DOMContentLoaded",function(){var w=document.querySelector(".user-pass1-wrap .wp-pwd");if(w){var p=document.createElement("p");p.className="description";p.textContent=' . wp_json_encode( self::hint_text() ) . ';w.parentNode.appendChild(p);}});'
		);
	}

	/**
	 * The user on the reset password screen, from WordPress's reset cookie.
	 *
	 * @return WP_User|null
	 */
	private static function reset_user() {
		$cookie = 'wp-resetpass-' . COOKIEHASH;
		if ( empty( $_COOKIE[ $cookie ] ) || false === strpos( sanitize_text_field( wp_unslash( $_COOKIE[ $cookie ] ) ), ':' ) ) {
			return null;
		}
		list( $login ) = explode( ':', sanitize_text_field( wp_unslash( $_COOKIE[ $cookie ] ) ), 2 );
		$user          = get_user_by( 'login', $login );
		return $user ? $user : null;
	}

	/**
	 * Reset password screen: hide "Confirm use of weak password" for these roles.
	 */
	public static function login_assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		if ( ! in_array( $action, array( 'rp', 'resetpass' ), true ) ) {
			return;
		}
		$user = self::reset_user();
		if ( $user && self::strong_applies( (array) $user->roles ) ) {
			wp_add_inline_style( 'login', '.pw-weak{display:none!important}' );
		}
	}

	/**
	 * Requirement under the new password field.
	 *
	 * @param WP_User $user User.
	 */
	public static function reset_hint( $user ) {
		if ( $user instanceof WP_User && self::strong_applies( (array) $user->roles ) ) {
			echo '<p class="description slpp-password-hint">' . esc_html( self::hint_text() ) . '</p>';
		}
	}

	// ---------------------------------------------------------------- Expiry.

	/**
	 * Whether expiry applies to a user.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function expiry_applies( $user ) {
		return SLPP_Security::get( 'expiry_on' ) && ! SLPP_Security::disabled() && SLPP_Security::has_role( $user, SLPP_Security::get( 'expiry_roles' ) );
	}

	/**
	 * Days until the password expires (negative when it has), or null.
	 *
	 * @param WP_User $user User.
	 * @return int|null
	 */
	public static function days_left( $user ) {
		if ( ! self::expiry_applies( $user ) ) {
			return null;
		}
		$changed = (int) get_user_meta( $user->ID, self::CHANGED, true );
		if ( ! $changed ) {
			return null;
		}
		$days = max( 1, (int) SLPP_Security::get( 'expiry_days' ) );
		return (int) floor( ( $changed + $days * DAY_IN_SECONDS - time() ) / DAY_IN_SECONDS );
	}

	/**
	 * Whether the user must choose a new password before going on.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function must_change( $user ) {
		if ( ! $user instanceof WP_User || SLPP_Security::disabled() ) {
			return false;
		}
		if ( get_user_meta( $user->ID, self::FORCE_RESET, true ) ) {
			return true;
		}
		if ( ! self::expiry_applies( $user ) ) {
			return false;
		}
		$changed = (int) get_user_meta( $user->ID, self::CHANGED, true );
		if ( ! $changed ) {
			// Accounts that got the role later: their time starts now.
			update_user_meta( $user->ID, self::CHANGED, time() );
			return false;
		}
		return time() - $changed >= max( 1, (int) SLPP_Security::get( 'expiry_days' ) ) * DAY_IN_SECONDS;
	}

	/**
	 * Make a reset key without the "reset by email turned off" rule getting in the way.
	 *
	 * @param WP_User $user User.
	 * @return string|WP_Error
	 */
	public static function reset_key( $user ) {
		self::$internal_key = true;
		$key                = get_password_reset_key( $user );
		self::$internal_key = false;
		return $key;
	}

	/**
	 * Address of the "choose a new password" screen for a user.
	 *
	 * @param WP_User $user   User.
	 * @param string  $reason expired or reset.
	 * @return string
	 */
	public static function reset_url( $user, $reason = 'expired' ) {
		$key = self::reset_key( $user );
		if ( is_wp_error( $key ) ) {
			return wp_lostpassword_url();
		}
		return network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ) . '&slpp_notice=' . rawurlencode( $reason ), 'login' );
	}

	/**
	 * Correct password, but it has expired: go to the "choose a new password" screen.
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function check_expired( $user ) {
		if ( ! $user instanceof WP_User || SLPP_Security::is_api_request() || ! self::must_change( $user ) ) {
			return $user;
		}
		$forced = (bool) get_user_meta( $user->ID, self::FORCE_RESET, true );
		SLPP_Security::log( 'password_expired', '', $user->ID );
		$url = self::reset_url( $user, $forced ? 'reset' : 'expired' );

		if ( SLPP_Security::is_login_page_post() ) {
			wp_safe_redirect( $url );
			exit;
		}
		// WooCommerce, the login widget and other forms: a link to the same screen.
		return new WP_Error(
			'saralopa_password_expired',
			'<strong>' . esc_html( $forced ? __( 'Please choose a new password.', 'sarala-login-page-pro' ) : __( 'Your password has expired.', 'sarala-login-page-pro' ) ) . '</strong> <a href="' . esc_url( $url ) . '">' . esc_html__( 'Choose a new password', 'sarala-login-page-pro' ) . '</a>'
		);
	}

	/**
	 * Someone already logged in whose password expired: no dashboard until it is changed.
	 */
	public static function guard_admin() {
		if ( wp_doing_ajax() || ! is_user_logged_in() ) {
			return;
		}
		$user = wp_get_current_user();
		if ( self::must_change( $user ) ) {
			wp_safe_redirect( self::reset_url( $user, get_user_meta( $user->ID, self::FORCE_RESET, true ) ? 'reset' : 'expired' ) );
			exit;
		}
	}

	/**
	 * Messages on the login screens.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	public static function login_message( $message ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$notice = isset( $_GET['slpp_notice'] ) ? sanitize_key( wp_unslash( $_GET['slpp_notice'] ) ) : '';
		$texts  = array(
			'expired' => sprintf(
				/* translators: %d: number of days. */
				_n( 'Your password has expired. For your security, passwords on this site must be changed every %d day. Choose a new password below to continue.', 'Your password has expired. For your security, passwords on this site must be changed every %d days. Choose a new password below to continue.', (int) SLPP_Security::get( 'expiry_days' ), 'sarala-login-page-pro' ),
				(int) SLPP_Security::get( 'expiry_days' )
			),
			'reset'   => __( 'For your security, please choose a new password to continue.', 'sarala-login-page-pro' ),
			'idle'    => __( 'You were logged out because you were not active for a while. Please log in again.', 'sarala-login-page-pro' ),
		);
		if ( isset( $texts[ $notice ] ) ) {
			$message .= '<p class="message">' . esc_html( $texts[ $notice ] ) . '</p>';
		}
		return $message;
	}

	/**
	 * Daily: remind users whose password expires soon.
	 */
	public static function send_reminders() {
		$before = (int) SLPP_Security::get( 'remind_days' );
		if ( ! SLPP_Security::get( 'expiry_on' ) || SLPP_Security::disabled() || $before < 1 ) {
			return;
		}
		$users = get_users( array( 'role__in' => (array) SLPP_Security::get( 'expiry_roles' ) ) );
		foreach ( $users as $user ) {
			$left    = self::days_left( $user );
			$changed = (int) get_user_meta( $user->ID, self::CHANGED, true );
			if ( null === $left || $left < 0 || $left > $before || (int) get_user_meta( $user->ID, self::REMINDED, true ) === $changed ) {
				continue;
			}
			update_user_meta( $user->ID, self::REMINDED, $changed );
			SLPP_Security::mail(
				$user->user_email,
				__( 'Your password expires soon', 'sarala-login-page-pro' ),
				array(
					/* translators: %s: user's name. */
					sprintf( __( 'Hi %s,', 'sarala-login-page-pro' ), $user->display_name ),
					'',
					/* translators: %d: number of days. */
					sprintf( _n( 'Your password expires in %d day. Please choose a new one before then:', 'Your password expires in %d days. Please choose a new one before then:', max( 1, $left ), 'sarala-login-page-pro' ), max( 1, $left ) ),
					admin_url( 'profile.php#password' ),
					'',
					__( 'If you do nothing, you will be asked to choose a new password the next time you log in.', 'sarala-login-page-pro' ),
				)
			);
		}
	}

	// ---------------------------------------------------------------- Reset protection.

	/**
	 * Whether reset by email is turned off for a user. Never for the only administrator.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public static function reset_disabled_for( $user ) {
		return ! SLPP_Security::disabled() && SLPP_Security::has_role( $user, SLPP_Security::get( 'reset_disabled_roles' ) ) && ! SLPP_Security::is_only_admin( $user );
	}

	/**
	 * Count a request in an hourly window; returns the new count.
	 *
	 * @param string $key Counter key.
	 * @return int
	 */
	private static function bump( $key ) {
		$key  = 'slpp_rl_' . md5( $key );
		$data = get_transient( $key );
		$data = is_array( $data ) && isset( $data['n'], $data['t'] ) && $data['t'] > time() - HOUR_IN_SECONDS ? $data : array(
			'n' => 0,
			't' => time(),
		);
		++$data['n'];
		set_transient( $key, $data, max( 60, $data['t'] + HOUR_IN_SECONDS - time() ) );
		return (int) $data['n'];
	}

	/**
	 * Rate limits, no user enumeration and reset by email turned off for some roles.
	 *
	 * @param WP_Error      $errors    Errors.
	 * @param WP_User|false $user_data The account, or false.
	 */
	public static function protect_reset( $errors, $user_data ) {
		if ( SLPP_Security::disabled() || current_user_can( 'edit_users' ) || $errors->get_error_code() === 'empty_username' ) {
			// Administrators sending reset links from the Users screen are not limited.
			return;
		}
		$limit  = (int) SLPP_Security::get( 'reset_limit' );
		$silent = false;

		if ( $limit > 0 ) {
			if ( self::bump( 'ip|' . SLPP_Security::ip() ) > $limit ) {
				if ( $user_data instanceof WP_User ) {
					SLPP_Security::log( 'password_reset_blocked', __( 'too many requests from this IP address', 'sarala-login-page-pro' ), $user_data->ID );
				}
				$errors->add( 'slpp_reset_limit', '<strong>' . esc_html__( 'Error:', 'sarala-login-page-pro' ) . '</strong> ' . esc_html__( 'Too many reset requests. Please try again in an hour.', 'sarala-login-page-pro' ) );
				return;
			}
			if ( $user_data instanceof WP_User && self::bump( 'user|' . $user_data->ID ) > $limit ) {
				SLPP_Security::log( 'password_reset_blocked', __( 'too many requests for this account', 'sarala-login-page-pro' ), $user_data->ID );
				$silent = true;
			}
		}
		if ( $user_data instanceof WP_User && ! $silent && self::reset_disabled_for( $user_data ) ) {
			SLPP_Security::log( 'password_reset_blocked', __( 'reset by email is turned off for this role', 'sarala-login-page-pro' ), $user_data->ID );
			$silent = true;
		}
		if ( ! $user_data instanceof WP_User ) {
			$silent = true;
		} elseif ( ! $silent ) {
			SLPP_Security::log( 'password_reset_requested', '', $user_data->ID );
		}

		if ( $silent ) {
			self::same_answer( $errors );
		}
	}

	/**
	 * Answer exactly as if a reset email was sent, so nobody learns whether the account exists.
	 *
	 * @param WP_Error $errors Errors.
	 */
	private static function same_answer( $errors ) {
		// phpcs:disable WordPress.Security.NonceVerification -- WooCommerce's nonce is checked below; core's form has none.
		if ( isset( $_POST['wc_reset_password'], $_POST['woocommerce-lost-password-nonce'] ) && function_exists( 'wc_get_account_endpoint_url' ) ) {
			if ( wp_verify_nonce( sanitize_key( wp_unslash( $_POST['woocommerce-lost-password-nonce'] ) ), 'lost_password' ) ) {
				wp_safe_redirect( add_query_arg( 'reset-link-sent', 'true', wc_get_account_endpoint_url( 'lost-password' ) ) );
				exit;
			}
		}
		if ( SLPP_Security::is_login_page_post() ) {
			// Exactly what WordPress answers after sending a reset email.
			$to = ! empty( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : 'wp-login.php?checkemail=confirm';
			wp_safe_redirect( $to );
			exit;
		}
		// phpcs:enable
		// Other forms: stop the email with a neutral message.
		$errors->remove( 'invalid_email' );
		$errors->remove( 'invalidcombo' );
		$errors->add( 'slpp_reset_neutral', esc_html__( 'If an account with that username or email exists, a password reset link has been sent to its email address.', 'sarala-login-page-pro' ) );
	}

	/**
	 * Reset by email turned off for chosen roles.
	 *
	 * @param bool|WP_Error $allow   Allowed.
	 * @param int           $user_id User ID.
	 * @return bool|WP_Error
	 */
	public static function allow_reset( $allow, $user_id ) {
		if ( self::$internal_key || true !== $allow ) {
			return $allow;
		}
		$user = get_userdata( $user_id );
		return $user && self::reset_disabled_for( $user ) ? false : $allow;
	}

	/**
	 * Shorter reset links.
	 *
	 * @param int $seconds Seconds.
	 * @return int
	 */
	public static function reset_expiration( $seconds ) {
		if ( SLPP_Security::get( 'reset_expiry_on' ) && ! SLPP_Security::disabled() ) {
			return max( 1, (int) SLPP_Security::get( 'reset_expiry_hours' ) ) * HOUR_IN_SECONDS;
		}
		return $seconds;
	}
}
