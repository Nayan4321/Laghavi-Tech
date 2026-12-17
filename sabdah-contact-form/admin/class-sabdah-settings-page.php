<?php
/**
 * Global Settings screen, log viewer and No-Conflict mode.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings page.
 */
class Sabdah_Settings_Page {

	const NONCE = 'sabdah_global_settings';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'no_conflict' ), 999 );
		add_action( 'admin_print_footer_scripts', array( __CLASS__, 'no_conflict' ), 1 );
		add_action( 'admin_post_sabdah_log_download', array( __CLASS__, 'log_download' ) );
		add_action( 'admin_post_sabdah_log_delete', array( __CLASS__, 'log_delete' ) );
	}

	/**
	 * Is this the settings screen.
	 *
	 * @return bool
	 */
	private static function is_screen() {
		$c = Sabdah_Admin::current();
		return 'sabdah_settings' === $c['page'];
	}

	/**
	 * CSS and JS.
	 */
	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_style( 'sabdah-form-settings', SABDAH_URL . 'assets/css/form-settings.css', array( 'sabdah-admin' ), SABDAH_VERSION );
	}

	/**
	 * No-Conflict mode: on Sabdah screens, remove scripts and styles added by other plugins and themes.
	 */
	public static function no_conflict() {
		if ( ! class_exists( 'Sabdah_Settings' ) || ! Sabdah_Settings::get( 'no_conflict' ) || ! Sabdah_Admin::is_sabdah_screen() ) {
			return;
		}
		$roots = array(
			wp_normalize_path( (string) wp_parse_url( content_url( '/plugins/' ), PHP_URL_PATH ) ),
			wp_normalize_path( (string) wp_parse_url( content_url( '/themes/' ), PHP_URL_PATH ) ),
			wp_normalize_path( (string) wp_parse_url( content_url( '/mu-plugins/' ), PHP_URL_PATH ) ),
			wp_normalize_path( (string) wp_parse_url( plugins_url( '/' ), PHP_URL_PATH ) ),
		);
		$own   = (string) wp_parse_url( SABDAH_URL, PHP_URL_PATH );
		/**
		 * Handles that No-Conflict mode keeps on Sabdah screens.
		 *
		 * @param array $handles Handles.
		 */
		$allowed = (array) apply_filters( 'sabdah_no_conflict_allowed', array( 'query-monitor', 'admin-bar' ) );
		foreach ( array( wp_scripts(), wp_styles() ) as $deps ) {
			foreach ( (array) $deps->queue as $handle ) {
				if ( in_array( $handle, $allowed, true ) || ! isset( $deps->registered[ $handle ] ) ) {
					continue;
				}
				$src = (string) $deps->registered[ $handle ]->src;
				if ( '' === $src ) {
					continue;
				}
				$path = (string) wp_parse_url( $src, PHP_URL_PATH );
				if ( '' !== $own && 0 === strpos( $path, $own ) ) {
					continue;
				}
				foreach ( array_unique( array_filter( $roots ) ) as $root ) {
					if ( '/' !== $root && 0 === strpos( $path, $root ) ) {
						if ( $deps instanceof WP_Scripts ) {
							wp_dequeue_script( $handle );
						} else {
							wp_dequeue_style( $handle );
						}
						break;
					}
				}
			}
		}
	}

	/**
	 * Toggle card.
	 *
	 * @param string $title Title.
	 * @param string $text  Text.
	 * @param string $key   Setting key.
	 * @param bool   $on    Checked.
	 * @param string $label Toggle label.
	 * @param string $class Card class.
	 */
	private static function toggle_card( $title, $text, $key, $on, $label, $class = '' ) {
		echo '<section class="sabdah-card ' . esc_attr( $class ) . '" id="sabdah-gs-' . esc_attr( $key ) . '"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html( $title ) . '</h2></div><div class="sabdah-card__body"><p>' . esc_html( $text ) . '</p>';
		Sabdah_Form_Settings::toggle( 'sabdah_gs[' . $key . ']', $on, $label, 'sabdah-gs-input-' . $key );
		echo '</div></section>';
	}

	/**
	 * Save posted settings.
	 */
	private static function save() {
		check_admin_referer( self::NONCE, '_sabdah_nonce' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each key is turned into 0/1 or checked against a list below.
		$in     = isset( $_POST['sabdah_gs'] ) && is_array( $_POST['sabdah_gs'] ) ? wp_unslash( $_POST['sabdah_gs'] ) : array();
		$values = array(
			'disable_css'              => empty( $in['use_css'] ) ? 1 : 0,
			'background_notifications' => empty( $in['background_notifications'] ) ? 0 : 1,
			'logging'                  => empty( $in['logging'] ) ? 0 : 1,
			'toolbar_menu'             => empty( $in['toolbar_menu'] ) ? 0 : 1,
			'dashboard_widget'         => empty( $in['dashboard_widget'] ) ? 0 : 1,
			'no_conflict'              => empty( $in['no_conflict'] ) ? 0 : 1,
			'delete_data'              => empty( $in['delete_data'] ) ? 0 : 1,
			'embed_anywhere'           => empty( $in['embed_anywhere'] ) ? 0 : 1,
			'embed_sites'              => isset( $in['embed_sites'] ) && class_exists( 'Sabdah_Frame' ) ? Sabdah_Frame::sanitize_sites( sanitize_textarea_field( (string) $in['embed_sites'] ) ) : '',
		);
		if ( isset( $in['akismet_shown'] ) ) {
			$values['akismet'] = empty( $in['akismet'] ) ? 0 : 1;
		}
		$presets = self::presets();
		if ( $presets && isset( $in['default_preset'] ) ) {
			$preset = sanitize_key( $in['default_preset'] );
			if ( isset( $presets[ $preset ] ) ) {
				$design                   = Sabdah_Settings::get( 'default_design' );
				$design                   = is_array( $design ) ? $design : array();
				$design['preset']         = $preset;
				$values['default_design'] = $design;
			}
		}
		$was_logging = (bool) Sabdah_Settings::get( 'logging' );
		Sabdah_Settings::set_many( $values );
		if ( $values['logging'] && ! $was_logging && class_exists( 'Sabdah_Logger' ) ) {
			Sabdah_Logger::log( 'Logging turned on.', 'info' );
		}
		/**
		 * Global settings were saved.
		 *
		 * @param array $values Saved values.
		 */
		do_action( 'sabdah_settings_saved', $values );
	}

	/**
	 * Design presets from the design module: key => label.
	 *
	 * @return array
	 */
	private static function presets() {
		if ( ! class_exists( 'Sabdah_Design' ) || ! method_exists( 'Sabdah_Design', 'presets' ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) Sabdah_Design::presets() as $key => $p ) {
			if ( is_array( $p ) ) {
				$label = isset( $p['label'] ) ? $p['label'] : ( isset( $p['name'] ) ? $p['name'] : ( isset( $p['title'] ) ? $p['title'] : $key ) );
			} else {
				$label = is_string( $p ) ? $p : $key;
			}
			$out[ sanitize_key( $key ) ] = (string) $label;
		}
		return $out;
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		$notices = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce is checked in save().
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['sabdah_gs_save'] ) ) {
			self::save();
			$notices[] = array( __( 'Settings saved.', 'sabdah-contact-form' ), 'success' );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Fixed messages and screen choice only.
		$msg  = isset( $_GET['sabdah_msg'] ) ? sanitize_key( wp_unslash( $_GET['sabdah_msg'] ) ) : '';
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
		// phpcs:enable
		if ( 'log_deleted' === $msg ) {
			$notices[] = array( __( 'The log file was deleted.', 'sabdah-contact-form' ), 'success' );
		}
		$s = Sabdah_Settings::all();

		Sabdah_Admin::header( null, '', __( 'Settings', 'sabdah-contact-form' ) );
		$has_log = class_exists( 'Sabdah_Logger' ) && ( Sabdah_Logger::exists() || ! empty( $s['logging'] ) );
		echo '<div class="sabdah-split sabdah-gs"><nav aria-label="' . esc_attr__( 'Settings menu', 'sabdah-contact-form' ) . '"><ul class="sabdah-subnav">';
		$items = array(
			''    => array( __( 'Settings', 'sabdah-contact-form' ), 'dashicons-admin-generic' ),
			'log' => array( __( 'Logs', 'sabdah-contact-form' ), 'dashicons-media-text' ),
		);
		foreach ( $items as $key => $item ) {
			if ( 'log' === $key && ! $has_log ) {
				continue;
			}
			$is = $key === $view || ( 'log' !== $view && '' === $key );
			echo '<li><a class="' . ( $is ? 'is-active' : '' ) . '"' . ( $is ? ' aria-current="page"' : '' ) . ' href="' . esc_url(
				Sabdah_Admin::url(
					array(
						'page' => 'sabdah_settings',
						'view' => $key,
					)
				)
			) . '"><span class="dashicons ' . esc_attr( $item[1] ) . '" aria-hidden="true"></span> ' . esc_html( $item[0] ) . '</a></li>';
		}
		echo '</ul></nav><div class="sabdah-gs__main">';
		foreach ( $notices as $n ) {
			echo Sabdah_Admin::notice( $n[0], $n[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
		}
		if ( 'log' === $view && $has_log ) {
			self::render_log();
		} else {
			self::render_settings( $s );
		}
		echo '</div></div>';
		Sabdah_Admin::footer();
	}

	/**
	 * Settings cards.
	 *
	 * @param array $s Settings.
	 */
	private static function render_settings( $s ) {
		echo '<form method="post" action="' . esc_url( Sabdah_Admin::url( array( 'page' => 'sabdah_settings' ) ) ) . '">';
		wp_nonce_field( self::NONCE, '_sabdah_nonce' );
		echo '<input type="hidden" name="sabdah_gs_save" value="1" /><div class="sabdah-gs__grid">';

		self::toggle_card(
			__( 'Form Styles', 'sabdah-contact-form' ),
			__( 'Sabdah adds its own CSS so forms look clean in any theme. Turn this off only if your theme or your own CSS styles the forms. The Design settings of each form also need these styles.', 'sabdah-contact-form' ),
			'use_css',
			empty( $s['disable_css'] ),
			__( 'Use Sabdah\'s form styles', 'sabdah-contact-form' )
		);

		// Default design.
		echo '<section class="sabdah-card" id="sabdah-gs-design"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Default Form Design', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
		$presets = self::presets();
		if ( $presets ) {
			$current = is_array( $s['default_design'] ) && isset( $s['default_design']['preset'] ) ? $s['default_design']['preset'] : 'default';
			echo '<p>' . esc_html__( 'New forms start with this design. You can change colours, fonts and sizes of each form under Settings > Design.', 'sabdah-contact-form' ) . '</p>';
			echo '<label class="screen-reader-text" for="sabdah-gs-preset">' . esc_html__( 'Default design', 'sabdah-contact-form' ) . '</label><select id="sabdah-gs-preset" name="sabdah_gs[default_preset]" class="sabdah-wide">';
			foreach ( $presets as $k => $label ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $current, $k, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<p>' . esc_html__( 'Each form has its own Design screen for colours, fonts and sizes. Open a form, then Settings > Design.', 'sabdah-contact-form' ) . '</p>';
		}
		echo '</div></section>';

		self::toggle_card(
			__( 'Background Notifications', 'sabdah-contact-form' ),
			__( 'Send notification emails in a separate background request, so visitors see the confirmation faster. Your site must run WP-Cron.', 'sabdah-contact-form' ),
			'background_notifications',
			! empty( $s['background_notifications'] ),
			__( 'Send notifications in the background', 'sabdah-contact-form' )
		);

		// Logging.
		echo '<section class="sabdah-card" id="sabdah-gs-logging"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Logging', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
		echo '<p>' . esc_html__( 'Write a debug log of sent emails, spam checks and errors. It helps to find problems. The log is a private file in the uploads folder. Turn it off when you are done.', 'sabdah-contact-form' ) . '</p>';
		Sabdah_Form_Settings::toggle( 'sabdah_gs[logging]', ! empty( $s['logging'] ), __( 'Enable logging', 'sabdah-contact-form' ), 'sabdah-gs-input-logging' );
		if ( class_exists( 'Sabdah_Logger' ) && Sabdah_Logger::exists() ) {
			self::log_buttons();
		}
		echo '</div></section>';

		self::toggle_card(
			__( 'Toolbar Menu', 'sabdah-contact-form' ),
			__( 'Show a Sabdah menu in the top admin toolbar with the ten forms you opened last.', 'sabdah-contact-form' ),
			'toolbar_menu',
			! empty( $s['toolbar_menu'] ),
			__( 'Show the toolbar menu', 'sabdah-contact-form' )
		);
		self::toggle_card(
			__( 'Dashboard Widget', 'sabdah-contact-form' ),
			__( 'Show a widget on the WordPress Dashboard with your forms and their new entries.', 'sabdah-contact-form' ),
			'dashboard_widget',
			! empty( $s['dashboard_widget'] ),
			__( 'Show the dashboard widget', 'sabdah-contact-form' )
		);
		self::toggle_card(
			__( 'No-Conflict Mode', 'sabdah-contact-form' ),
			__( 'Stop scripts and styles of other plugins and themes from loading on Sabdah screens. Use this if a Sabdah screen looks or works wrong.', 'sabdah-contact-form' ),
			'no_conflict',
			! empty( $s['no_conflict'] ),
			__( 'Enable No-Conflict mode', 'sabdah-contact-form' )
		);

		// Embedding on other websites (HTML code / iframe).
		echo '<section class="sabdah-card" id="sabdah-gs-embed"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Embedding on Other Websites', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
		echo '<p>' . esc_html__( 'The HTML code and iframe on each form\'s Embed tab show the form on any page, also on other websites. Turn this off to allow them only on this site.', 'sabdah-contact-form' ) . '</p>';
		Sabdah_Form_Settings::toggle( 'sabdah_gs[embed_anywhere]', ! empty( $s['embed_anywhere'] ), __( 'Allow embedding on other websites', 'sabdah-contact-form' ), 'sabdah-gs-input-embed_anywhere' );
		echo '<div class="sabdah-sub"><label class="sabdah-label" for="sabdah-gs-embed-sites">' . esc_html__( 'Only these websites (optional)', 'sabdah-contact-form' ) . '</label>';
		echo '<textarea id="sabdah-gs-embed-sites" name="sabdah_gs[embed_sites]" rows="3" class="sabdah-wide" placeholder="https://example.com&#10;*.example.org" spellcheck="false">' . esc_textarea( (string) $s['embed_sites'] ) . '</textarea>';
		echo '<p class="description">' . esc_html__( 'One website per line. Leave empty to allow every website.', 'sabdah-contact-form' ) . '</p></div>';
		echo '</div></section>';

		if ( class_exists( 'Sabdah_Akismet' ) && Sabdah_Akismet::plugin_active() ) {
			echo '<section class="sabdah-card" id="sabdah-gs-akismet"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Akismet Integration', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
			echo '<p>' . esc_html__( 'Check entries for spam with the Akismet plugin. The entry text, name, email, IP address and browser details are sent to the Akismet service (Automattic). Each form can turn this off in its Spam Detection settings.', 'sabdah-contact-form' ) . '</p>';
			echo '<input type="hidden" name="sabdah_gs[akismet_shown]" value="1" />';
			Sabdah_Form_Settings::toggle( 'sabdah_gs[akismet]', ! empty( $s['akismet'] ), __( 'Protect forms with Akismet', 'sabdah-contact-form' ), 'sabdah-gs-input-akismet' );
			if ( ! Sabdah_Akismet::plugin_ready() ) {
				echo '<p class="description">' . esc_html__( 'Akismet has no API key yet. Set it up in Settings > Akismet Anti-spam.', 'sabdah-contact-form' ) . '</p>';
			}
			echo '</div></section>';
		}

		self::toggle_card(
			__( 'Remove Data on Delete', 'sabdah-contact-form' ),
			__( 'When you delete the Sabdah plugin, also delete all forms, entries, uploaded files and settings. This cannot be undone. Leave it off to keep your data if you install Sabdah again.', 'sabdah-contact-form' ),
			'delete_data',
			! empty( $s['delete_data'] ),
			__( 'Delete all Sabdah data when the plugin is deleted', 'sabdah-contact-form' ),
			'sabdah-gs__danger'
		);

		echo '</div><p class="sabdah-fs__submit"><button type="submit" class="sabdah-btn sabdah-btn--save">' . esc_html__( 'Save Settings', 'sabdah-contact-form' ) . ' <span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span></button></p></form>';

		if ( class_exists( 'Sabdah_Aarye' ) && method_exists( 'Sabdah_Aarye', 'box' ) ) {
			echo '<div class="sabdah-gs__aarye">';
			Sabdah_Aarye::box( 'settings' );
			echo '</div>';
		}
	}

	/**
	 * View / download / delete buttons.
	 */
	private static function log_buttons() {
		$size = size_format( Sabdah_Logger::size(), 1 );
		echo '<div class="sabdah-gs__log-actions">';
		echo '<a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" href="' . esc_url(
			Sabdah_Admin::url(
				array(
					'page' => 'sabdah_settings',
					'view' => 'log',
				)
			)
		) . '"><span class="dashicons dashicons-visibility" aria-hidden="true"></span> ' . esc_html__( 'View log', 'sabdah-contact-form' ) . '</a>';
		echo '<a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sabdah_log_download' ), 'sabdah_log_download' ) ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span> ' . esc_html(
			sprintf(
				/* translators: %s: file size. */
				__( 'Download (%s)', 'sabdah-contact-form' ),
				$size
			)
		) . '</a>';
		echo '<a class="sabdah-btn sabdah-btn--danger sabdah-btn--small" data-sabdah-confirm="' . esc_attr__( 'Delete the log file?', 'sabdah-contact-form' ) . '" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sabdah_log_delete' ), 'sabdah_log_delete' ) ) . '"><span class="dashicons dashicons-trash" aria-hidden="true"></span> ' . esc_html__( 'Delete log', 'sabdah-contact-form' ) . '</a>';
		echo '</div>';
	}

	/**
	 * Log viewer.
	 */
	private static function render_log() {
		echo '<section class="sabdah-card"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Log', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
		if ( ! Sabdah_Logger::exists() ) {
			echo '<p>' . esc_html__( 'The log is empty. New lines show here when logging is on.', 'sabdah-contact-form' ) . '</p>';
		} else {
			echo '<p class="description">' . esc_html__( 'Newest lines are at the bottom. Times are UTC. Large logs show only the last part here; download the file to see all of it.', 'sabdah-contact-form' ) . '</p>';
			echo '<pre class="sabdah-gs__log" tabindex="0">' . esc_html( Sabdah_Logger::read() ) . '</pre>';
			self::log_buttons();
		}
		echo '</div></section>';
	}

	/**
	 * Download the log file.
	 */
	public static function log_download() {
		check_admin_referer( 'sabdah_log_download' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ) );
		}
		if ( ! Sabdah_Logger::exists() ) {
			wp_safe_redirect( Sabdah_Admin::url( array( 'page' => 'sabdah_settings' ) ) );
			exit;
		}
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="sabdah-log-' . gmdate( 'Y-m-d' ) . '.txt"' );
		echo Sabdah_Logger::read( Sabdah_Logger::MAX_SIZE * 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text file download.
		exit;
	}

	/**
	 * Delete the log file.
	 */
	public static function log_delete() {
		check_admin_referer( 'sabdah_log_delete' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ) );
		}
		Sabdah_Logger::delete();
		wp_safe_redirect(
			Sabdah_Admin::url(
				array(
					'page'       => 'sabdah_settings',
					'sabdah_msg' => 'log_deleted',
				)
			)
		);
		exit;
	}
}
