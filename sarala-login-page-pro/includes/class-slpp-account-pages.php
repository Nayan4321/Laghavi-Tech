<?php
/**
 * One log-in page for the whole site: the Sarala login page (wp-login.php, or its custom address).
 * Logged-out visitors who open WooCommerce My Account, or a theme link to it, go to the Sarala page and
 * come back afterwards. "Lost your password?" uses the Sarala screens as well.
 *
 * Setting: Sarala Login Page › Login design › "Use this login page everywhere" (on by default).
 *
 * @package SaralaLoginPagePro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Account pages.
 */
class SLPP_Account_Pages {

	/**
	 * Hooks (only while the setting is on).
	 */
	public static function init() {
		if ( ! self::enabled() ) {
			return;
		}
		add_action( 'init', array( __CLASS__, 'own_lost_password' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'redirect' ), 5 );
	}

	/**
	 * Is the setting on? Read straight from the saved option (no translated defaults this early).
	 *
	 * @return bool
	 */
	public static function enabled() {
		$saved = get_option( SLPP_Login_Design::OPTION, array() );
		$on    = ! is_array( $saved ) || ! isset( $saved['own_pages'] ) || ! empty( $saved['own_pages'] );
		/**
		 * Send visitors to the Sarala login page instead of the WooCommerce My Account log-in form.
		 *
		 * @param bool $on On.
		 */
		return (bool) apply_filters( 'slpp_use_own_login_pages', $on );
	}

	/**
	 * WooCommerce points "Lost your password?" to its own form; use the Sarala screens instead.
	 */
	public static function own_lost_password() {
		remove_filter( 'lostpassword_url', 'wc_lostpassword_url', 10 );
	}

	/**
	 * Logged-out visitors on My Account (log-in, sign-up or lost password) go to the Sarala page.
	 */
	public static function redirect() {
		if ( is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! is_account_page() || wp_doing_ajax() || is_customize_preview() ) {
			return;
		}
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only routing.
		// Password reset links sent earlier by WooCommerce (…/lost-password/?key=…&id=…) keep working.
		if ( isset( $_GET['key'] ) || isset( $_GET['show-reset-form'] ) || isset( $_GET['reset-link-sent'] ) || isset( $_GET['password-reset'] ) ) {
			return;
		}
		$lost = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' );
		$back = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
		$wants_register = isset( $_GET['action'] ) && 'register' === sanitize_key( wp_unslash( $_GET['action'] ) );
		// phpcs:enable
		$back = $back && wp_validate_redirect( $back, '' ) ? $back : wc_get_page_permalink( 'myaccount' );
		if ( $lost ) {
			$url = wp_lostpassword_url( $back );
		} elseif ( $wants_register && get_option( 'users_can_register' ) ) {
			$url = add_query_arg( 'redirect_to', rawurlencode( $back ), wp_registration_url() );
		} else {
			$url = wp_login_url( $back );
		}
		/**
		 * Where logged-out visitors of My Account are sent.
		 *
		 * @param string $url  Sarala login, registration or lost-password address.
		 * @param string $back Page to return to.
		 */
		$url = (string) apply_filters( 'slpp_account_login_url', $url, $back );
		if ( '' === $url ) {
			return;
		}
		nocache_headers();
		wp_safe_redirect( $url );
		exit;
	}
}
