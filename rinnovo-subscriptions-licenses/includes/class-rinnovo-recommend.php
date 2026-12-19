<?php
/**
 * Recommended plugins: the other free Laghavi plugins on WordPress.org. A page in Rinnovo Subscriptions & Licenses's menu lists
 * them all, and a small box on Rinnovo Subscriptions & Licenses's own screens shows the ones not active yet (each card can be
 * dismissed). Shown only to people who can install plugins. Installing uses WordPress's own installer;
 * nothing is installed or activated without a click.
 *
 * @package RinnovoSubscriptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recommendations.
 */
class RINNOVO_Recommend {

	const META = 'rinnovo_dismissed_recommendations';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 99 );
		add_action( 'admin_notices', array( __CLASS__, 'show' ) );
		add_action( 'admin_post_rinnovo_dismiss_recommendation', array( __CLASS__, 'dismiss' ) );
	}

	/**
	 * Slug of the page.
	 *
	 * @return string
	 */
	public static function page_slug() {
		return 'rinnovo-recommended';
	}

	/**
	 * The plugins: slug => name, text.
	 *
	 * @return array
	 */
	public static function plugins() {
		return array(
			'sarala-login-page' => array(
				'name' => 'Sarala Login Page',
				'text' => __( 'Social login with Google, Facebook, Apple, Microsoft and more, plus limit login attempts and a custom login URL.', 'rinnovo-subscriptions-licenses' ),
			),
			'manohara-menu-design' => array(
				'name' => 'Manohara Menu Design',
				'text' => __( 'Animated menu designs for any theme and page builder, with a separate menu and design for desktop, tablet and mobile.', 'rinnovo-subscriptions-licenses' ),
			),
			'aarye-marketing-addon' => array(
				'name' => 'Aarye Marketing Addon',
				'text' => __( 'See which ad, campaign or keyword brought every lead from your forms, and whether the lead is real. No fields to add.', 'rinnovo-subscriptions-licenses' ),
			),
			'vacanam-language-switcher' => array(
				'name' => 'Vacanam Language Switcher',
				'text' => __( 'Make your site multilingual: right-to-left support, one-click copies of Elementor and block pages, language switchers and multilingual SEO.', 'rinnovo-subscriptions-licenses' ),
			),
			'laghavi-performance-insight-for-woocommerce' => array(
				'name' => 'Performance Insight for WooCommerce',
				'text' => __( 'Cookieless WooCommerce analytics with customer journeys: where each buyer came from and every product they viewed.', 'rinnovo-subscriptions-licenses' ),
			),
		);
	}

	/**
	 * The page, in Rinnovo Subscriptions & Licenses's menu.
	 */
	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'Recommended plugins', 'rinnovo-subscriptions-licenses' ), __( 'Rinnovo: more plugins', 'rinnovo-subscriptions-licenses' ), 'install_plugins', self::page_slug(), array( __CLASS__, 'page' ) );
	}

	/**
	 * Is this one of Rinnovo Subscriptions & Licenses's screens (where the box shows).
	 *
	 * @return bool
	 */
	private static function on_screen() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return in_array( $page, array( 'rinnovo-subscriptions', 'rinnovo-licenses', 'rinnovo-license-guide' ), true );
	}

	/**
	 * Installed plugin file of a slug, or ''.
	 *
	 * @param string $slug Slug.
	 * @param array  $all  get_plugins().
	 * @return string
	 */
	private static function installed( $slug, $all ) {
		foreach ( array_keys( $all ) as $file ) {
			if ( dirname( $file ) === $slug ) {
				return $file;
			}
		}
		return '';
	}

	/**
	 * One card.
	 *
	 * @param string $slug    Slug.
	 * @param array  $p       Name and text.
	 * @param string $file    Installed plugin file ('' = not installed).
	 * @param bool   $dismiss Add a "Not now" link.
	 * @return string
	 */
	private static function card( $slug, $p, $file, $dismiss ) {
		if ( '' !== $file && is_plugin_active( $file ) ) {
			$button = '<span class="button" aria-disabled="true" style="pointer-events:none;opacity:.7">' . esc_html__( 'Active', 'rinnovo-subscriptions-licenses' ) . '</span>';
		} elseif ( '' !== $file ) {
			$button = current_user_can( 'activate_plugins' ) ? '<a class="button button-primary" href="' . esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ) . '">' . esc_html__( 'Activate', 'rinnovo-subscriptions-licenses' ) . '</a>' : '';
		} else {
			$button = '<a class="button button-primary" href="' . esc_url( wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( $slug ) ), 'install-plugin_' . $slug ) ) . '">' . esc_html__( 'Install now', 'rinnovo-subscriptions-licenses' ) . '</a>';
		}
		$details = '<a href="' . esc_url( self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) . '&TB_iframe=true&width=772&height=700' ) ) . '" class="thickbox open-plugin-details-modal">' . esc_html__( 'Details', 'rinnovo-subscriptions-licenses' ) . '</a>';
		$hide    = $dismiss ? ' <a style="color:#646970" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rinnovo_dismiss_recommendation&plugin=' . rawurlencode( $slug ) ), 'rinnovo_dismiss_recommendation' ) ) . '">' . esc_html__( 'Not now', 'rinnovo-subscriptions-licenses' ) . '</a>' : '';
		return '<div style="flex:1 1 260px;max-width:420px;border:1px solid #dcdcde;border-radius:8px;padding:12px 14px;background:#fff"><strong>' . esc_html( $p['name'] ) . '</strong><p style="margin:6px 0 10px">' . esc_html( $p['text'] ) . '</p><p style="margin:0;display:flex;gap:12px;align-items:center">' . $button . ' ' . $details . $hide . '</p></div>';
	}

	/**
	 * The page: every recommended plugin, with its state.
	 */
	public static function page() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		add_thickbox();
		$all   = get_plugins();
		$cards = '';
		foreach ( self::plugins() as $slug => $p ) {
			$cards .= self::card( $slug, $p, self::installed( $slug, $all ), false );
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Recommended plugins', 'rinnovo-subscriptions-licenses' ) . '</h1><p>' . esc_html__( 'More free plugins from Laghavi on WordPress.org.', 'rinnovo-subscriptions-licenses' ) . '</p><div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:12px">' . $cards . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
	}

	/**
	 * The box on Rinnovo Subscriptions & Licenses's screens: plugins not active yet and not dismissed.
	 */
	public static function show() {
		if ( ! self::on_screen() || self::page_slug() === ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' ) || ! current_user_can( 'install_plugins' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all   = get_plugins();
		$gone  = (array) get_user_meta( get_current_user_id(), self::META, true );
		$cards = '';
		foreach ( self::plugins() as $slug => $p ) {
			$file = self::installed( $slug, $all );
			if ( in_array( $slug, $gone, true ) || ( '' !== $file && is_plugin_active( $file ) ) ) {
				continue;
			}
			$cards .= self::card( $slug, $p, $file, true );
		}
		if ( '' === $cards ) {
			return;
		}
		add_thickbox();
		$more = '<a href="' . esc_url( menu_page_url( self::page_slug(), false ) ) . '">' . esc_html__( 'All recommended plugins', 'rinnovo-subscriptions-licenses' ) . '</a>';
		echo '<div class="notice rinnovo-recommend" style="padding:12px 14px;background:#f6f7f7;border-left:4px solid #2271b1"><p style="margin:0 0 10px;font-weight:600">' . esc_html__( 'More free plugins from Laghavi', 'rinnovo-subscriptions-licenses' ) . ' &middot; ' . $more . '</p><div style="display:flex;flex-wrap:wrap;gap:12px">' . $cards . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
	}

	/**
	 * Hide one card in the box for this user.
	 */
	public static function dismiss() {
		check_admin_referer( 'rinnovo_dismiss_recommendation' );
		$slug = isset( $_GET['plugin'] ) ? sanitize_key( wp_unslash( $_GET['plugin'] ) ) : '';
		$gone = (array) get_user_meta( get_current_user_id(), self::META, true );
		if ( isset( self::plugins()[ $slug ] ) && ! in_array( $slug, $gone, true ) ) {
			$gone[] = $slug;
			update_user_meta( get_current_user_id(), self::META, array_values( array_filter( $gone ) ) );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}
