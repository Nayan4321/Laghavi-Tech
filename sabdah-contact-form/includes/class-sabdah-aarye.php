<?php
/**
 * Aarye Marketing Addon box: Sabdah does not track lead sources, block IPs or send entries to CRMs.
 * Those jobs belong to the owner's other plugin, Aarye. This class shows one clear box that sends
 * people to install it (free) or to get Aarye Pro.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Aarye box.
 */
class Sabdah_Aarye {

	const SLUG       = 'aarye-marketing-addon';
	const FILE       = 'aarye-marketing-addon/aarye-marketing-addon.php';
	const PRO_FILE   = 'aarye-marketing-addon-for-forms-pro/aarye-marketing-addon-for-forms-pro.php';
	const PRO_URL    = 'https://laghavi.site/aarye-marketing-addon/';
	const ADMIN_PAGE = 'aarye-leads';
	const DISMISS    = 'sabdah_aarye_dismissed';
	const DAYS       = 90;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_sabdah_aarye_dismiss', array( __CLASS__, 'dismiss' ) );
		add_action( 'wp_ajax_sabdah_aarye_dismiss', array( __CLASS__, 'dismiss' ) );
	}

	/**
	 * Load the plugin functions when needed.
	 */
	private static function load_plugin_functions() {
		if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
	}

	/**
	 * Installed plugin file of the free plugin, or ''. Finds it in any folder name the site used.
	 *
	 * @return string
	 */
	public static function plugin_file() {
		self::load_plugin_functions();
		$all = get_plugins();
		if ( isset( $all[ self::FILE ] ) ) {
			return self::FILE;
		}
		foreach ( array_keys( $all ) as $file ) {
			if ( self::SLUG === dirname( $file ) ) {
				return $file;
			}
		}
		return '';
	}

	/**
	 * Status of the free plugin.
	 *
	 * @return string not_installed|inactive|active
	 */
	public static function status() {
		$file = self::plugin_file();
		if ( '' === $file ) {
			return 'not_installed';
		}
		return is_plugin_active( $file ) ? 'active' : 'inactive';
	}

	/**
	 * Is Aarye Pro active.
	 *
	 * @return bool
	 */
	public static function pro_active() {
		self::load_plugin_functions();
		return is_plugin_active( self::PRO_FILE );
	}

	/**
	 * Is Aarye Pro installed (active or not).
	 *
	 * @return bool
	 */
	public static function pro_installed() {
		self::load_plugin_functions();
		$all = get_plugins();
		return isset( $all[ self::PRO_FILE ] );
	}

	/**
	 * Install link (WordPress's own installer), or '' when the user may not install plugins.
	 *
	 * @return string
	 */
	public static function install_url() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			return '';
		}
		return wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . self::SLUG ), 'install-plugin_' . self::SLUG );
	}

	/**
	 * Activate link, or '' when not installed or not allowed.
	 *
	 * @return string
	 */
	public static function activate_url() {
		$file = self::plugin_file();
		if ( '' === $file || ! current_user_can( 'activate_plugins' ) ) {
			return '';
		}
		return wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file );
	}

	/**
	 * Activate link for an installed but inactive Aarye Pro, or ''.
	 *
	 * @return string
	 */
	public static function pro_activate_url() {
		if ( ! self::pro_installed() || self::pro_active() || ! current_user_can( 'activate_plugins' ) ) {
			return '';
		}
		return wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( self::PRO_FILE ) ), 'activate-plugin_' . self::PRO_FILE );
	}

	/**
	 * Aarye's own admin page.
	 *
	 * @return string
	 */
	public static function admin_url() {
		return admin_url( 'admin.php?page=' . self::ADMIN_PAGE );
	}

	/**
	 * Aarye Pro page with campaign tags.
	 *
	 * @param string $context Where the link was clicked.
	 * @return string
	 */
	public static function pro_url( $context = 'addons' ) {
		return add_query_arg(
			array(
				'utm_source'   => 'sabdah',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'aarye_pro',
				'utm_content'  => sanitize_key( $context ),
			),
			self::PRO_URL
		);
	}

	/**
	 * WordPress.org details popup link (inside wp-admin).
	 *
	 * @return string
	 */
	public static function details_url() {
		return self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . self::SLUG . '&TB_iframe=true&width=772&height=700' );
	}

	/**
	 * Free plugin features.
	 *
	 * @return array
	 */
	public static function free_features() {
		return array(
			__( 'See which ad, campaign and keyword brought each entry: Google, Meta, TikTok, LinkedIn and 20+ more.', 'sabdah-contact-form' ),
			__( 'Search engines, AI assistants, social sites, email and direct visits, with first and last visit.', 'sabdah-contact-form' ),
			__( 'Customer journey: every page the visitor opened before sending the form.', 'sabdah-contact-form' ),
			__( 'Spam security question above the submit button, and IP blocking with one click.', 'sabdah-contact-form' ),
			__( 'A spam score that explains why an entry looks fake.', 'sabdah-contact-form' ),
			__( 'Send each new entry to Google Sheets, and export leads to CSV.', 'sabdah-contact-form' ),
		);
	}

	/**
	 * Pro features.
	 *
	 * @return array
	 */
	public static function pro_features() {
		return array(
			__( 'Send entries with their ad source to HubSpot, Zoho CRM, Airtable and Notion.', 'sabdah-contact-form' ),
			__( 'Webhooks for Zapier, Make, n8n or your own CRM.', 'sabdah-contact-form' ),
			__( 'Form analytics: views, starts, abandons and the field where people give up.', 'sabdah-contact-form' ),
			__( 'reCAPTCHA or Turnstile, blocked words and disposable emails.', 'sabdah-contact-form' ),
			__( 'Automations, WhatsApp and call button clicks, and the cost per real lead.', 'sabdah-contact-form' ),
		);
	}

	/**
	 * Is the box hidden by this user (forms list only).
	 *
	 * @param string $context Context.
	 * @return bool
	 */
	public static function is_dismissed( $context ) {
		if ( 'forms' !== $context ) {
			return false;
		}
		$until = (int) get_user_meta( get_current_user_id(), self::DISMISS, true );
		return $until > time();
	}

	/**
	 * Hide the forms list box for 90 days.
	 */
	public static function dismiss() {
		check_admin_referer( 'sabdah_aarye_dismiss' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
		update_user_meta( get_current_user_id(), self::DISMISS, time() + self::DAYS * DAY_IN_SECONDS );
		if ( wp_doing_ajax() ) {
			wp_send_json_success();
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : Sabdah_Admin::url() );
		exit;
	}

	/**
	 * The main button for the free plugin, for the current state.
	 *
	 * @param string $class Extra button class.
	 * @return string HTML.
	 */
	public static function main_button( $class = '' ) {
		$status = self::status();
		$cls    = trim( 'sabdah-btn ' . $class );
		if ( 'active' === $status ) {
			return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( self::admin_url() ) . '"><span class="dashicons dashicons-chart-area" aria-hidden="true"></span> ' . esc_html__( 'Open Aarye', 'sabdah-contact-form' ) . '</a>';
		}
		if ( 'inactive' === $status ) {
			$url = self::activate_url();
			if ( '' === $url ) {
				return '<span class="sabdah-aarye__note">' . esc_html__( 'Aarye is installed. Ask an administrator to activate it.', 'sabdah-contact-form' ) . '</span>';
			}
			return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '"><span class="dashicons dashicons-yes" aria-hidden="true"></span> ' . esc_html__( 'Activate Aarye', 'sabdah-contact-form' ) . '</a>';
		}
		$url = self::install_url();
		if ( '' === $url ) {
			return '<span class="sabdah-aarye__note">' . esc_html__( 'Ask an administrator to install Aarye Marketing Addon (free).', 'sabdah-contact-form' ) . '</span>';
		}
		return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '" data-sabdah-aarye-install="1"><span class="dashicons dashicons-download" aria-hidden="true"></span> ' . esc_html__( 'Install Aarye free', 'sabdah-contact-form' ) . '</a>';
	}

	/**
	 * The Pro button for the current state.
	 *
	 * @param string $context Context.
	 * @param string $class   Extra button class.
	 * @return string HTML.
	 */
	public static function pro_button( $context, $class = 'sabdah-btn--ghost' ) {
		$cls = trim( 'sabdah-btn ' . $class );
		if ( self::pro_active() ) {
			return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( admin_url( 'admin.php?page=' . self::ADMIN_PAGE . '-connections' ) ) . '"><span class="dashicons dashicons-randomize" aria-hidden="true"></span> ' . esc_html__( 'Open Aarye Pro connections', 'sabdah-contact-form' ) . '</a>';
		}
		$activate = self::pro_activate_url();
		if ( '' !== $activate ) {
			return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $activate ) . '">' . esc_html__( 'Activate Aarye Pro', 'sabdah-contact-form' ) . '</a>';
		}
		return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( self::pro_url( $context ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get Aarye Pro', 'sabdah-contact-form' ) . ' <span class="screen-reader-text">' . esc_html__( '(opens in a new tab)', 'sabdah-contact-form' ) . '</span><span class="dashicons dashicons-external" aria-hidden="true"></span></a>';
	}

	/**
	 * Print the box.
	 *
	 * @param string $context forms|entries|entry|addons|settings.
	 */
	public static function box( $context = 'forms' ) {
		$context = in_array( $context, array( 'forms', 'entries', 'entry', 'addons', 'settings' ), true ) ? $context : 'forms';
		if ( ! current_user_can( Sabdah_Admin::CAP ) || self::is_dismissed( $context ) ) {
			return;
		}
		$status = self::status();
		/**
		 * Show the Aarye box (return false to hide it).
		 *
		 * @param bool   $show    Show.
		 * @param string $context Where.
		 * @param string $status  not_installed|inactive|active.
		 */
		if ( ! apply_filters( 'sabdah_show_aarye_box', true, $context, $status ) ) {
			return;
		}
		self::styles();
		if ( 'addons' === $context ) {
			self::cards();
			return;
		}
		if ( 'entry' === $context ) {
			self::compact();
			return;
		}
		$pro = self::pro_active();
		if ( 'active' === $status && $pro ) {
			$title = __( 'Aarye and Aarye Pro are active', 'sabdah-contact-form' );
			$text  = __( 'Each Sabdah entry is saved in Aarye with the ad, campaign or website that brought it, and sent on to your connections.', 'sabdah-contact-form' );
		} elseif ( 'active' === $status ) {
			$title = __( 'Aarye is tracking your leads', 'sabdah-contact-form' );
			$text  = __( 'Open Aarye to see which ad brought each entry. With Aarye Pro, send entries to your CRM, Airtable, Notion or any webhook.', 'sabdah-contact-form' );
		} elseif ( 'inactive' === $status ) {
			$title = __( 'Which ad brought this lead?', 'sabdah-contact-form' );
			$text  = __( 'Aarye Marketing Addon is installed but not active. Activate it to see where each entry came from.', 'sabdah-contact-form' );
		} else {
			$title = __( 'Which ad brought this lead?', 'sabdah-contact-form' );
			$text  = __( 'Install Aarye Marketing Addon, free from the makers of Sabdah. There is nothing to add to your forms.', 'sabdah-contact-form' );
		}
		$features = 'active' === $status ? self::pro_features() : self::free_features();
		if ( 'settings' === $context || 'entries' === $context ) {
			$features = array_slice( $features, 0, 4 );
		}
		echo '<section class="sabdah-aarye sabdah-aarye--' . esc_attr( $context ) . ' sabdah-aarye--' . esc_attr( $status ) . '" aria-labelledby="sabdah-aarye-title-' . esc_attr( $context ) . '">';
		echo '<div class="sabdah-aarye__art" aria-hidden="true">' . self::art() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		echo '<div class="sabdah-aarye__main">';
		echo '<p class="sabdah-aarye__kicker">' . esc_html( 'active' === $status ? __( 'Aarye Marketing Addon', 'sabdah-contact-form' ) : __( 'Free add-on: Aarye Marketing Addon', 'sabdah-contact-form' ) ) . '</p>';
		echo '<h2 class="sabdah-aarye__title" id="sabdah-aarye-title-' . esc_attr( $context ) . '">' . esc_html( $title ) . '</h2>';
		echo '<p class="sabdah-aarye__text">' . esc_html( $text ) . '</p>';
		echo '<ul class="sabdah-aarye__list">';
		foreach ( $features as $f ) {
			echo '<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html( $f ) . '</li>';
		}
		echo '</ul>';
		echo '<div class="sabdah-aarye__actions">';
		echo self::main_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in main_button().
		if ( ! ( 'active' === $status && $pro ) ) {
			echo self::pro_button( $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pro_button().
		}
		if ( 'not_installed' === $status ) {
			add_thickbox();
			echo '<a class="sabdah-link thickbox open-plugin-details-modal" href="' . esc_url( self::details_url() ) . '">' . esc_html__( 'More details', 'sabdah-contact-form' ) . '</a>';
		}
		echo '</div></div>';
		if ( 'forms' === $context ) {
			$url = wp_nonce_url( admin_url( 'admin-post.php?action=sabdah_aarye_dismiss' ), 'sabdah_aarye_dismiss' );
			echo '<a class="sabdah-aarye__close" href="' . esc_url( $url ) . '" data-sabdah-aarye-dismiss="1" title="' . esc_attr__( 'Hide for 90 days', 'sabdah-contact-form' ) . '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Hide for 90 days', 'sabdah-contact-form' ) . '</span></a>';
		}
		echo '</section>';
	}

	/**
	 * Small sidebar version (entry detail).
	 */
	private static function compact() {
		$status = self::status();
		echo '<div class="sabdah-aarye-mini sabdah-aarye-mini--' . esc_attr( $status ) . '">';
		echo '<div class="sabdah-aarye-mini__head"><span class="sabdah-aarye-mini__icon" aria-hidden="true"><span class="dashicons dashicons-location-alt"></span></span><strong>' . esc_html__( 'Lead source', 'sabdah-contact-form' ) . '</strong></div>';
		if ( 'active' === $status ) {
			echo '<p>' . esc_html__( 'Aarye saves the ad, campaign and keyword of this entry. Open Aarye Leads to see it.', 'sabdah-contact-form' ) . '</p>';
		} elseif ( 'inactive' === $status ) {
			echo '<p>' . esc_html__( 'Want to know which ad, campaign or keyword brought this person? Activate Aarye Marketing Addon.', 'sabdah-contact-form' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'Want to know which ad, campaign or keyword brought this person? Install the free Aarye Marketing Addon.', 'sabdah-contact-form' ) . '</p>';
		}
		echo '<p class="sabdah-aarye-mini__actions">' . self::main_button( 'sabdah-btn--small' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in main_button().
		if ( ! self::pro_active() ) {
			echo '<p class="sabdah-aarye-mini__pro"><a class="sabdah-link" href="' . esc_url( self::pro_url( 'entry' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Send entries to HubSpot, Zoho or Zapier with Aarye Pro', 'sabdah-contact-form' ) . '</a></p>';
		}
		echo '</div>';
	}

	/**
	 * Two big cards for the Add-Ons screen.
	 */
	private static function cards() {
		$status = self::status();
		$pro    = self::pro_active();
		$badges = array(
			'not_installed' => array( __( 'Not installed', 'sabdah-contact-form' ), '' ),
			'inactive'      => array( __( 'Installed, not active', 'sabdah-contact-form' ), 'sabdah-badge--warning' ),
			'active'        => array( __( 'Active', 'sabdah-contact-form' ), 'sabdah-badge--success' ),
		);
		echo '<div class="sabdah-aarye-cards">';

		// Free.
		echo '<article class="sabdah-aarye-card">';
		echo '<header class="sabdah-aarye-card__head"><div class="sabdah-aarye-card__logo" aria-hidden="true">' . self::art() . '</div><div>';
		echo '<h2 class="sabdah-aarye-card__title">' . esc_html__( 'Aarye Marketing Addon', 'sabdah-contact-form' ) . ' <span class="sabdah-badge sabdah-badge--primary">' . esc_html__( 'Free', 'sabdah-contact-form' ) . '</span></h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- art() is fixed markup.
		echo '<p class="sabdah-aarye-card__sub">' . esc_html__( 'Lead source tracking and spam protection for your forms.', 'sabdah-contact-form' ) . '</p>';
		echo '<span class="sabdah-badge ' . esc_attr( $badges[ $status ][1] ) . '">' . esc_html( $badges[ $status ][0] ) . '</span>';
		echo '</div></header>';
		echo '<ul class="sabdah-aarye__list">';
		foreach ( self::free_features() as $f ) {
			echo '<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html( $f ) . '</li>';
		}
		echo '</ul><footer class="sabdah-aarye-card__foot">' . self::main_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in main_button().
		add_thickbox();
		echo '<a class="sabdah-link thickbox open-plugin-details-modal" href="' . esc_url( self::details_url() ) . '">' . esc_html__( 'More details', 'sabdah-contact-form' ) . '</a>';
		echo '</footer></article>';

		// Pro.
		echo '<article class="sabdah-aarye-card sabdah-aarye-card--pro">';
		echo '<header class="sabdah-aarye-card__head"><div class="sabdah-aarye-card__logo sabdah-aarye-card__logo--pro" aria-hidden="true"><span class="dashicons dashicons-randomize"></span></div><div>';
		echo '<h2 class="sabdah-aarye-card__title">' . esc_html__( 'Aarye Marketing Addon Pro', 'sabdah-contact-form' ) . ' <span class="sabdah-badge sabdah-badge--pro">' . esc_html__( 'Pro', 'sabdah-contact-form' ) . '</span></h2>';
		echo '<p class="sabdah-aarye-card__sub">' . esc_html__( 'Put your leads to work: CRMs, webhooks and form analytics.', 'sabdah-contact-form' ) . '</p>';
		if ( $pro ) {
			echo '<span class="sabdah-badge sabdah-badge--success">' . esc_html__( 'Active', 'sabdah-contact-form' ) . '</span>';
		} elseif ( self::pro_installed() ) {
			echo '<span class="sabdah-badge sabdah-badge--warning">' . esc_html__( 'Installed, not active', 'sabdah-contact-form' ) . '</span>';
		} elseif ( 'active' === $status ) {
			echo '<span class="sabdah-badge">' . esc_html__( 'Not installed', 'sabdah-contact-form' ) . '</span>';
		} else {
			echo '<span class="sabdah-badge">' . esc_html__( 'Needs the free Aarye plugin', 'sabdah-contact-form' ) . '</span>';
		}
		echo '</div></header>';
		echo '<ul class="sabdah-aarye__list">';
		foreach ( self::pro_features() as $f ) {
			echo '<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>' . esc_html( $f ) . '</li>';
		}
		echo '</ul><footer class="sabdah-aarye-card__foot">' . self::pro_button( 'addons', '' ) . '</footer>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pro_button().
		echo '</article>';

		echo '</div>';
	}

	/**
	 * Small CSS/SVG illustration: a funnel of ad sources into a form.
	 *
	 * @return string
	 */
	private static function art() {
		return '<svg viewBox="0 0 64 64" width="64" height="64" focusable="false"><rect x="4" y="6" width="56" height="52" rx="12" fill="#efeaff"/><circle cx="18" cy="20" r="5" fill="#5b3df5"/><circle cx="32" cy="16" r="5" fill="#0f9d58"/><circle cx="46" cy="20" r="5" fill="#f29900"/><path d="M18 26l10 10M32 22v14M46 26L36 36" stroke="#1c1640" stroke-width="2" stroke-linecap="round" fill="none"/><rect x="20" y="38" width="24" height="14" rx="3" fill="#fff" stroke="#1c1640" stroke-width="2"/><path d="M25 44h14M25 48h9" stroke="#5b3df5" stroke-width="2" stroke-linecap="round"/></svg>';
	}

	/**
	 * Styles for the box. Loaded with the forms-list stylesheet (shared on every Sabdah screen).
	 */
	private static function styles() {
		if ( wp_style_is( 'sabdah-forms-list', 'registered' ) && ! wp_style_is( 'sabdah-forms-list', 'done' ) && ! wp_style_is( 'sabdah-forms-list', 'enqueued' ) ) {
			// Too late for the head on most screens; Sabdah_Forms_List enqueues it on every Sabdah screen.
			wp_enqueue_style( 'sabdah-forms-list' );
		}
	}
}
