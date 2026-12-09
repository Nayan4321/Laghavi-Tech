<?php
/**
 * "More plugins from Laghavi" box on the Parichaya visitors screen: recommends other Laghavi plugins from WordPress.org.
 * Shown only to people who can install plugins, only on that screen, and only for plugins that are
 * not active yet. Each card can be dismissed. Installing uses WordPress's own plugin installer.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recommendations.
 */
class Parichaya_Recommend {

	const META = 'parichaya_dismissed_recommendations';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'show' ) );
		add_action( 'admin_post_parichaya_dismiss_recommendation', array( __CLASS__, 'dismiss' ) );
	}

	/**
	 * The plugins: slug => name, text.
	 *
	 * @return array
	 */
	public static function plugins() {
		return array(
			'sarala-login-page'                           => array(
				'name' => 'Sarala Login Page',
				'text' => __( 'Designed log-in and sign-up pages with social log-ins, for visitors who want a full account.', 'parichaya' ),
			),
			'lekhana-blog-manager'                        => array(
				'name' => 'Lekhana Blog Manager',
				'text' => __( 'Manage every post from one screen, with health scores and beautiful blog layouts.', 'parichaya' ),
			),
			'laghavi-performance-insight-for-woocommerce' => array(
				'name' => 'Performance Insight',
				'text' => __( 'Cookieless analytics and SEO scores, to see which pages your known visitors read.', 'parichaya' ),
			),
			'vacanam-language-switcher'                   => array(
				'name' => 'Vacanam Language Switcher',
				'text' => __( 'Your site in many languages; the Parichaya popup follows the visitor\'s language.', 'parichaya' ),
			),
			'manohara-menu-design'                        => array(
				'name' => 'Manohara Menu Design',
				'text' => __( 'Beautiful, animated menus for desktop, tablet and phone.', 'parichaya' ),
			),
		);
	}

	/**
	 * Is this the Parichaya visitors screen.
	 *
	 * @return bool
	 */
	private static function on_screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only decides where the box shows.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:enable
		return Parichaya_Admin::SLUG === $page;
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
	 * The box.
	 */
	public static function show() {
		if ( ! self::on_screen() || ! current_user_can( 'install_plugins' ) ) {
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
			if ( '' !== $file ) {
				$button = current_user_can( 'activate_plugins' ) ? '<a class="button button-primary" href="' . esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ) . '">' . esc_html__( 'Activate', 'parichaya' ) . '</a>' : '';
			} else {
				$button = '<a class="button button-primary" href="' . esc_url( wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( $slug ) ), 'install-plugin_' . $slug ) ) . '">' . esc_html__( 'Install now', 'parichaya' ) . '</a>';
			}
			$details = '<a href="' . esc_url( self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) . '&TB_iframe=true&width=772&height=700' ) ) . '" class="thickbox open-plugin-details-modal">' . esc_html__( 'Details', 'parichaya' ) . '</a>';
			$dismiss = '<a style="color:#646970" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=parichaya_dismiss_recommendation&plugin=' . rawurlencode( $slug ) ), 'parichaya_dismiss_recommendation' ) ) . '">' . esc_html__( 'Not now', 'parichaya' ) . '</a>';
			$cards  .= '<div style="flex:1 1 260px;border:1px solid #dcdcde;border-radius:8px;padding:12px 14px;background:#fff"><strong>' . esc_html( $p['name'] ) . '</strong><p style="margin:6px 0 10px">' . esc_html( $p['text'] ) . '</p><p style="margin:0;display:flex;gap:12px;align-items:center">' . $button . ' ' . $details . ' ' . $dismiss . '</p></div>';
		}
		if ( '' === $cards ) {
			return;
		}
		add_thickbox();
		echo '<div class="notice parichaya-recommend" style="padding:12px 14px;background:#f6f7f7;border-left:4px solid #2271b1"><p style="margin:0 0 10px;font-weight:600">' . esc_html__( 'More free plugins from Laghavi', 'parichaya' ) . '</p><div style="display:flex;flex-wrap:wrap;gap:12px">' . $cards . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
	}

	/**
	 * Hide one card for this user.
	 */
	public static function dismiss() {
		check_admin_referer( 'parichaya_dismiss_recommendation' );
		$slug = isset( $_GET['plugin'] ) ? sanitize_key( wp_unslash( $_GET['plugin'] ) ) : '';
		$gone = (array) get_user_meta( get_current_user_id(), self::META, true );
		if ( isset( self::plugins()[ $slug ] ) && ! in_array( $slug, $gone, true ) ) {
			$gone[] = $slug;
			update_user_meta( get_current_user_id(), self::META, array_values( array_filter( $gone ) ) );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . Parichaya_Admin::SLUG ) );
		exit;
	}
}
