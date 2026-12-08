<?php
/**
 * "More plugins from Laghavi" box on the Matam dashboard: recommends other Laghavi plugins from WordPress.org.
 * Shown only to people who can install plugins, only on Matam's dashboard, and only for plugins that are
 * not active yet. Each card can be dismissed. Installing uses WordPress's own plugin installer.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recommendations.
 */
class Matam_Recommend {

	const META = 'matam_dismissed_recommendations';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'show' ) );
		add_action( 'admin_post_matam_dismiss_recommendation', array( __CLASS__, 'dismiss' ) );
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
				'text' => __( 'Designed log-in and sign-up pages with social log-ins, so readers can comment and follow your blog in one click.', 'matam-blog-manager' ),
			),
			'laghavi-performance-insight-for-woocommerce' => array(
				'name' => 'Performance Insight',
				'text' => __( 'Cookieless analytics and SEO scores. Matam shows its page views on your articles and in its reports.', 'matam-blog-manager' ),
			),
			'vacanam-language-switcher'                   => array(
				'name' => 'Vacanam Language Switcher',
				'text' => __( 'Your blog in many languages with the same design; Matam layouts work in every language.', 'matam-blog-manager' ),
			),
			'manohara-menu-design'                        => array(
				'name' => 'Manohara Menu Design',
				'text' => __( 'Beautiful, animated menus for desktop, tablet and phone, to match your new blog layout.', 'matam-blog-manager' ),
			),
			'aarye-marketing-addon'                       => array(
				'name' => 'Aarye Marketing Addon',
				'text' => __( 'See which ad, campaign and keyword brought every lead from your forms.', 'matam-blog-manager' ),
			),
		);
	}

	/**
	 * Is this Matam's dashboard.
	 *
	 * @return bool
	 */
	private static function on_screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only decides where the box shows.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:enable
		return Matam_Admin::SLUG === $page;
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
				$button = current_user_can( 'activate_plugins' ) ? '<a class="button button-primary" href="' . esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ) . '">' . esc_html__( 'Activate', 'matam-blog-manager' ) . '</a>' : '';
			} else {
				$button = '<a class="button button-primary" href="' . esc_url( wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( $slug ) ), 'install-plugin_' . $slug ) ) . '">' . esc_html__( 'Install now', 'matam-blog-manager' ) . '</a>';
			}
			$details = '<a href="' . esc_url( self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) . '&TB_iframe=true&width=772&height=700' ) ) . '" class="thickbox open-plugin-details-modal">' . esc_html__( 'Details', 'matam-blog-manager' ) . '</a>';
			$dismiss = '<a style="color:#646970" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=matam_dismiss_recommendation&plugin=' . rawurlencode( $slug ) ), 'matam_dismiss_recommendation' ) ) . '">' . esc_html__( 'Not now', 'matam-blog-manager' ) . '</a>';
			$cards  .= '<div style="flex:1 1 260px;border:1px solid #dcdcde;border-radius:8px;padding:12px 14px;background:#fff"><strong>' . esc_html( $p['name'] ) . '</strong><p style="margin:6px 0 10px">' . esc_html( $p['text'] ) . '</p><p style="margin:0;display:flex;gap:12px;align-items:center">' . $button . ' ' . $details . ' ' . $dismiss . '</p></div>';
		}
		if ( '' === $cards ) {
			return;
		}
		add_thickbox();
		echo '<div class="notice matam-recommend" style="padding:12px 14px;background:#f6f7f7;border-left:4px solid #2271b1"><p style="margin:0 0 10px;font-weight:600">' . esc_html__( 'More free plugins from Laghavi', 'matam-blog-manager' ) . '</p><div style="display:flex;flex-wrap:wrap;gap:12px">' . $cards . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
	}

	/**
	 * Hide one card for this user.
	 */
	public static function dismiss() {
		check_admin_referer( 'matam_dismiss_recommendation' );
		$slug = isset( $_GET['plugin'] ) ? sanitize_key( wp_unslash( $_GET['plugin'] ) ) : '';
		$gone = (array) get_user_meta( get_current_user_id(), self::META, true );
		if ( isset( self::plugins()[ $slug ] ) && ! in_array( $slug, $gone, true ) ) {
			$gone[] = $slug;
			update_user_meta( get_current_user_id(), self::META, array_values( array_filter( $gone ) ) );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . Matam_Admin::SLUG ) );
		exit;
	}
}
