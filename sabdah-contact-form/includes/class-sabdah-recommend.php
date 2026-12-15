<?php
/**
 * "More free plugins from Laghavi" box at the bottom of the Sabdah forms list.
 * Shown only to people who can install plugins, only on that screen, and only for plugins that are
 * not active yet. Each card can be hidden. Installing uses WordPress's own plugin installer.
 * Aarye is not listed here: it has its own box (Sabdah_Aarye).
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recommendations.
 */
class Sabdah_Recommend {

	const META = 'sabdah_dismissed_recommendations';
	const MAX  = 3;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_sabdah_dismiss_recommendation', array( __CLASS__, 'dismiss' ) );
	}

	/**
	 * The plugins: slug => name, text, icon.
	 *
	 * @return array
	 */
	public static function plugins() {
		return array(
			'transara'                  => array(
				'name' => 'Laghavi Transara',
				'text' => __( 'Page cache, speed fixes, uptime and SSL alerts and a security scan, in one plugin.', 'sabdah-contact-form' ),
				'icon' => 'dashicons-performance',
			),
			'sarala-login-page'         => array(
				'name' => 'Sarala Login Page',
				'text' => __( 'Designed log-in and sign-up pages with social log-ins, to match your forms.', 'sabdah-contact-form' ),
				'icon' => 'dashicons-admin-users',
			),
			'vacanam-language-switcher' => array(
				'name' => 'Vacanam Language Switcher',
				'text' => __( 'Your site in many languages, so visitors can read your forms in their own language.', 'sabdah-contact-form' ),
				'icon' => 'dashicons-translation',
			),
			'manohara-menu-design'      => array(
				'name' => 'Manohara Menu Design',
				'text' => __( 'Beautiful, animated menus for desktop, tablet and phone.', 'sabdah-contact-form' ),
				'icon' => 'dashicons-menu-alt',
			),
			'parichaya'                 => array(
				'name' => 'Parichaya Visitor Consent',
				'text' => __( 'A clear Allow / Deny popup that asks visitors to share their name and email, with consent logged.', 'sabdah-contact-form' ),
				'icon' => 'dashicons-id',
			),
			'lekhana-blog-manager'      => array(
				'name' => 'Lekhana Blog Manager',
				'text' => __( 'Manage every post from one screen, with health scores and beautiful blog layouts.', 'sabdah-contact-form' ),
				'icon' => 'dashicons-edit-page',
			),
		);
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
	 * Print the box (called by the forms list).
	 */
	public static function box() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		/**
		 * Show the "More free plugins" box on the forms list.
		 *
		 * @param bool $show Show.
		 */
		if ( ! apply_filters( 'sabdah_show_recommendations', true ) ) {
			return;
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all   = get_plugins();
		$gone  = (array) get_user_meta( get_current_user_id(), self::META, true );
		$cards = '';
		$shown = 0;
		foreach ( self::plugins() as $slug => $p ) {
			$file = self::installed( $slug, $all );
			if ( in_array( $slug, $gone, true ) || ( '' !== $file && is_plugin_active( $file ) ) ) {
				continue;
			}
			if ( '' !== $file ) {
				if ( ! current_user_can( 'activate_plugins' ) ) {
					continue;
				}
				$button = '<a class="sabdah-btn sabdah-btn--small" href="' . esc_url( wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ) . '">' . esc_html__( 'Activate', 'sabdah-contact-form' ) . '</a>';
			} else {
				$button = '<a class="sabdah-btn sabdah-btn--small" href="' . esc_url( wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( $slug ) ), 'install-plugin_' . $slug ) ) . '">' . esc_html__( 'Install now', 'sabdah-contact-form' ) . '</a>';
			}
			$details = '<a class="sabdah-link thickbox open-plugin-details-modal" href="' . esc_url( self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) . '&TB_iframe=true&width=772&height=700' ) ) . '">' . esc_html__( 'Details', 'sabdah-contact-form' ) . '</a>';
			$dismiss = '<a class="sabdah-recommend__hide" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sabdah_dismiss_recommendation&plugin=' . rawurlencode( $slug ) ), 'sabdah_dismiss_recommendation' ) ) . '">' . esc_html__( 'Not now', 'sabdah-contact-form' ) . '</a>';
			$cards  .= '<div class="sabdah-recommend__card"><span class="sabdah-recommend__icon dashicons ' . esc_attr( $p['icon'] ) . '" aria-hidden="true"></span><div class="sabdah-recommend__body"><strong class="sabdah-recommend__name">' . esc_html( $p['name'] ) . '</strong><p>' . esc_html( $p['text'] ) . '</p><p class="sabdah-recommend__actions">' . $button . ' ' . $details . ' ' . $dismiss . '</p></div></div>';
			if ( ++$shown >= self::MAX ) {
				break;
			}
		}
		if ( '' === $cards ) {
			return;
		}
		add_thickbox();
		echo '<section class="sabdah-recommend" aria-labelledby="sabdah-recommend-title"><h2 class="sabdah-recommend__title" id="sabdah-recommend-title">' . esc_html__( 'More free plugins from Laghavi', 'sabdah-contact-form' ) . '</h2><div class="sabdah-recommend__grid">' . $cards . '</div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
	}

	/**
	 * Hide one card for this user.
	 */
	public static function dismiss() {
		check_admin_referer( 'sabdah_dismiss_recommendation' );
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
		$slug = isset( $_GET['plugin'] ) ? sanitize_key( wp_unslash( $_GET['plugin'] ) ) : '';
		$gone = (array) get_user_meta( get_current_user_id(), self::META, true );
		if ( isset( self::plugins()[ $slug ] ) && ! in_array( $slug, $gone, true ) ) {
			$gone[] = $slug;
			update_user_meta( get_current_user_id(), self::META, array_values( array_filter( $gone ) ) );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=sabdah' ) );
		exit;
	}
}
