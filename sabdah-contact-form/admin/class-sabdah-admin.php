<?php
/**
 * Admin menu, screen routing and the shared header bar.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class Sabdah_Admin {

	const CAP = 'manage_options';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 5 );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SABDAH_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Menu icon as a data URI.
	 *
	 * @return string
	 */
	public static function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M10 1.5c-4.7 0-8.5 3.3-8.5 7.4 0 2.3 1.2 4.3 3 5.7L3.8 18.5l4-2.1c.7.2 1.4.2 2.2.2 4.7 0 8.5-3.3 8.5-7.4S14.7 1.5 10 1.5zm2.9 9.8c-.4.9-1.5 1.6-3.1 1.6-1.3 0-2.4-.4-3.2-1l.8-1.3c.7.5 1.5.8 2.3.8.8 0 1.2-.3 1.2-.7 0-.5-.6-.7-1.6-1-1.4-.4-2.4-.9-2.4-2.2 0-1.3 1.1-2.2 2.8-2.2 1.1 0 2.1.3 2.8.8l-.7 1.3c-.6-.4-1.4-.6-2.1-.6-.7 0-1 .3-1 .6 0 .4.5.6 1.5.9 1.4.4 2.6.9 2.6 2.2 0 .3 0 .6-.1.8z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Menu icon data URI.
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		$unread = self::unread_total();
		$badge  = $unread ? ' <span class="awaiting-mod sabdah-menu-count"><span class="pending-count">' . esc_html( number_format_i18n( $unread ) ) . '</span></span>' : '';
		add_menu_page( __( 'Sabdah Forms', 'sabdah-contact-form' ), __( 'Sabdah', 'sabdah-contact-form' ) . $badge, self::CAP, 'sabdah', array( __CLASS__, 'route_forms' ), self::menu_icon(), '16.9' );
		add_submenu_page( 'sabdah', __( 'Forms', 'sabdah-contact-form' ), __( 'Forms', 'sabdah-contact-form' ), self::CAP, 'sabdah', array( __CLASS__, 'route_forms' ) );
		add_submenu_page( 'sabdah', __( 'New Form', 'sabdah-contact-form' ), __( 'New Form', 'sabdah-contact-form' ), self::CAP, 'admin.php?page=sabdah&new=1' );
		add_submenu_page( 'sabdah', __( 'Entries', 'sabdah-contact-form' ), __( 'Entries', 'sabdah-contact-form' ), self::CAP, 'sabdah_entries', array( __CLASS__, 'route_entries' ) );
		add_submenu_page( 'sabdah', __( 'Settings', 'sabdah-contact-form' ), __( 'Settings', 'sabdah-contact-form' ), self::CAP, 'sabdah_settings', array( __CLASS__, 'route_settings' ) );
		add_submenu_page( 'sabdah', __( 'Import/Export', 'sabdah-contact-form' ), __( 'Import/Export', 'sabdah-contact-form' ), self::CAP, 'sabdah_export', array( __CLASS__, 'route_export' ) );
		add_submenu_page( 'sabdah', __( 'Add-Ons', 'sabdah-contact-form' ), __( 'Add-Ons', 'sabdah-contact-form' ), self::CAP, 'sabdah_addons', array( __CLASS__, 'route_addons' ) );
	}

	/**
	 * Unread entries in all active forms (for the menu badge).
	 *
	 * @return int
	 */
	public static function unread_total() {
		global $wpdb;
		$cached = wp_cache_get( 'sabdah_unread_total', 'sabdah' );
		if ( false !== $cached ) {
			return (int) $cached;
		}
		$e = Sabdah_Install::table( 'entries' );
		$f = Sabdah_Install::table( 'forms' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own tables, cached above.
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i e INNER JOIN %i f ON f.id = e.form_id AND f.is_trash = 0 WHERE e.status = 'active' AND e.is_read = 0", $e, $f ) );
		wp_cache_set( 'sabdah_unread_total', $n, 'sabdah', 60 );
		return $n;
	}

	/**
	 * Settings and Forms links on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=sabdah' ) ) . '">' . esc_html__( 'Forms', 'sabdah-contact-form' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=sabdah_settings' ) ) . '">' . esc_html__( 'Settings', 'sabdah-contact-form' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Current screen arguments (sanitized).
	 *
	 * @return array page, id, view, subview, lid, cid, nid
	 */
	public static function current() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reading the screen location only.
		return array(
			'page'    => isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '',
			'id'      => isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0,
			'view'    => isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '',
			'subview' => isset( $_GET['subview'] ) ? sanitize_key( wp_unslash( $_GET['subview'] ) ) : '',
			'lid'     => isset( $_GET['lid'] ) ? absint( $_GET['lid'] ) : 0,
			'cid'     => isset( $_GET['cid'] ) ? sanitize_key( wp_unslash( $_GET['cid'] ) ) : '',
			'nid'     => isset( $_GET['nid'] ) ? sanitize_key( wp_unslash( $_GET['nid'] ) ) : '',
		);
		// phpcs:enable
	}

	/**
	 * Is this a Sabdah admin screen.
	 *
	 * @return bool
	 */
	public static function is_sabdah_screen() {
		$c = self::current();
		return in_array( $c['page'], array( 'sabdah', 'sabdah_entries', 'sabdah_settings', 'sabdah_export', 'sabdah_addons' ), true );
	}

	/**
	 * Admin URL on a Sabdah page.
	 *
	 * @param array $args Query args (page defaults to sabdah).
	 * @return string
	 */
	public static function url( $args = array() ) {
		$args = array_merge( array( 'page' => 'sabdah' ), (array) $args );
		return add_query_arg( array_filter( $args, static function ( $v ) { return '' !== $v && null !== $v; } ), admin_url( 'admin.php' ) );
	}

	/**
	 * Shared CSS.
	 */
	public static function assets() {
		wp_register_style( 'sabdah-admin', SABDAH_URL . 'assets/css/admin.css', array(), SABDAH_VERSION );
		wp_register_script( 'sabdah-admin', SABDAH_URL . 'assets/js/admin.js', array(), SABDAH_VERSION, true );
		if ( self::is_sabdah_screen() ) {
			wp_enqueue_style( 'sabdah-admin' );
			wp_enqueue_script( 'sabdah-admin' );
		}
	}

	/**
	 * Body class on Sabdah screens.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		if ( self::is_sabdah_screen() ) {
			$c        = self::current();
			$classes .= ' sabdah-screen sabdah-screen--' . $c['page'];
			if ( 'sabdah' === $c['page'] && $c['id'] && '' === $c['view'] ) {
				$classes .= ' sabdah-screen--editor';
			}
		}
		return $classes;
	}

	/**
	 * Call a screen renderer when its class exists.
	 *
	 * @param string $class  Class.
	 * @param string $method Method.
	 * @param array  $args   Arguments.
	 */
	private static function call( $class, $method, $args = array() ) {
		if ( class_exists( $class ) && method_exists( $class, $method ) ) {
			call_user_func_array( array( $class, $method ), $args );
			return;
		}
		echo '<div class="wrap"><p>' . esc_html__( 'This screen is not available.', 'sabdah-contact-form' ) . '</p></div>';
	}

	/**
	 * Forms page router.
	 */
	public static function route_forms() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$c = self::current();
		if ( $c['id'] ) {
			$form = Sabdah_Forms::get( $c['id'] );
			if ( ! $form ) {
				echo '<div class="wrap"><p>' . esc_html__( 'This form does not exist.', 'sabdah-contact-form' ) . '</p></div>';
				return;
			}
			if ( 'settings' === $c['view'] ) {
				$sub = '' !== $c['subview'] ? $c['subview'] : 'settings';
				if ( 'design' === $sub ) {
					self::call( 'Sabdah_Design_Admin', 'render', array( $form ) );
				} elseif ( 'embed' === $sub && class_exists( 'Sabdah_Embed' ) ) {
					self::call( 'Sabdah_Embed', 'render_tab', array( $form ) );
				} else {
					self::call( 'Sabdah_Form_Settings', 'render', array( $form, $sub ) );
				}
				return;
			}
			self::touch_recent( $form['id'] );
			self::call( 'Sabdah_Editor', 'render', array( $form ) );
			return;
		}
		self::call( 'Sabdah_Forms_List', 'render' );
	}

	/**
	 * Entries page.
	 */
	public static function route_entries() {
		if ( current_user_can( self::CAP ) ) {
			self::call( 'Sabdah_Entries_Admin', 'render' );
		}
	}

	/**
	 * Settings page.
	 */
	public static function route_settings() {
		if ( current_user_can( self::CAP ) ) {
			self::call( 'Sabdah_Settings_Page', 'render' );
		}
	}

	/**
	 * Import/Export page.
	 */
	public static function route_export() {
		if ( current_user_can( self::CAP ) ) {
			self::call( 'Sabdah_Import_Export', 'render' );
		}
	}

	/**
	 * Add-Ons page.
	 */
	public static function route_addons() {
		if ( current_user_can( self::CAP ) ) {
			self::call( 'Sabdah_Addons', 'render' );
		}
	}

	/**
	 * Remember the forms a user opened last (for the toolbar menu).
	 *
	 * @param int $form_id Form id.
	 */
	public static function touch_recent( $form_id ) {
		$user = get_current_user_id();
		if ( ! $user ) {
			return;
		}
		$list = get_user_meta( $user, 'sabdah_recent_forms', true );
		$list = is_array( $list ) ? array_map( 'absint', $list ) : array();
		$list = array_values( array_diff( $list, array( absint( $form_id ) ) ) );
		array_unshift( $list, absint( $form_id ) );
		update_user_meta( $user, 'sabdah_recent_forms', array_slice( $list, 0, 10 ) );
	}

	/**
	 * Logo markup.
	 *
	 * @return string
	 */
	public static function logo() {
		return '<span class="sabdah-logo"><img src="' . esc_url( SABDAH_URL . 'assets/images/logo.svg' ) . '" alt="" width="28" height="28" /><span class="sabdah-logo__name">Sabdah</span><span class="sabdah-logo__sub">' . esc_html__( 'Contact Form', 'sabdah-contact-form' ) . '</span></span>';
	}

	/**
	 * Form switcher dropdown.
	 *
	 * @param array  $form   Current form.
	 * @param string $target edit|settings|entries.
	 * @return string HTML.
	 */
	public static function form_switcher( $form, $target = 'edit' ) {
		$forms = Sabdah_Forms::all();
		$c     = self::current();
		$out   = '<div class="sabdah-switcher"><label class="screen-reader-text" for="sabdah-switcher">' . esc_html__( 'Switch form', 'sabdah-contact-form' ) . '</label>';
		$out  .= '<select id="sabdah-switcher" class="sabdah-switcher__select" data-sabdah-switcher="1">';
		foreach ( $forms as $f ) {
			if ( 'entries' === $target ) {
				$url = self::url(
					array(
						'page' => 'sabdah_entries',
						'id'   => $f['id'],
					)
				);
			} elseif ( 'settings' === $target ) {
				$url = self::url(
					array(
						'id'      => $f['id'],
						'view'    => 'settings',
						'subview' => '' !== $c['subview'] ? $c['subview'] : 'settings',
					)
				);
			} else {
				$url = self::url( array( 'id' => $f['id'] ) );
			}
			$out .= '<option value="' . esc_url( $url ) . '"' . selected( (int) $f['id'], (int) $form['id'], false ) . '>' . esc_html( $f['title'] ) . '</option>';
		}
		$out .= '</select></div>';
		return $out;
	}

	/**
	 * Top chrome for form screens (settings, design, entries) and simple pages.
	 *
	 * @param array|null $form   Form, or null on pages without a form.
	 * @param string     $active edit|settings|entries.
	 * @param string     $title  Page title when there is no form.
	 */
	public static function header( $form = null, $active = '', $title = '' ) {
		echo '<div class="sabdah-page">';
		echo '<div class="sabdah-masthead">' . self::logo() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in logo().
		if ( $form ) {
			$tabs = array(
				'edit'     => array( __( 'Edit', 'sabdah-contact-form' ), self::url( array( 'id' => $form['id'] ) ) ),
				'settings' => array(
					__( 'Settings', 'sabdah-contact-form' ),
					self::url(
						array(
							'id'   => $form['id'],
							'view' => 'settings',
						)
					),
				),
				'entries'  => array(
					__( 'Entries', 'sabdah-contact-form' ),
					self::url(
						array(
							'page' => 'sabdah_entries',
							'id'   => $form['id'],
						)
					),
				),
			);
			echo '<div class="sabdah-toolbar">';
			echo self::form_switcher( $form, $active ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in form_switcher().
			echo '<nav class="sabdah-toolbar__tabs" aria-label="' . esc_attr__( 'Form menu', 'sabdah-contact-form' ) . '">';
			foreach ( $tabs as $key => $tab ) {
				echo '<a class="sabdah-toolbar__tab' . ( $key === $active ? ' is-active' : '' ) . '" href="' . esc_url( $tab[1] ) . '"' . ( $key === $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $tab[0] ) . '</a>';
			}
			echo '</nav><div class="sabdah-toolbar__end">';
			if ( class_exists( 'Sabdah_Embed' ) && method_exists( 'Sabdah_Embed', 'chip' ) ) {
				echo Sabdah_Embed::chip( $form['id'], 'sabdah-chip--bar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in chip().
			}
			$preview = class_exists( 'Sabdah_Preview' ) ? Sabdah_Preview::url( $form['id'] ) : '';
			if ( $preview ) {
				echo '<a class="sabdah-btn sabdah-btn--ghost" href="' . esc_url( $preview ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-visibility" aria-hidden="true"></span> ' . esc_html__( 'Preview', 'sabdah-contact-form' ) . '</a>';
			}
			echo '</div></div>';
		} elseif ( '' !== $title ) {
			echo '<div class="sabdah-toolbar sabdah-toolbar--title"><h1 class="sabdah-toolbar__title">' . esc_html( $title ) . '</h1></div>';
		}
		echo '<div class="sabdah-body">';
		echo '<hr class="wp-header-end" />';
	}

	/**
	 * Close the chrome.
	 */
	public static function footer() {
		echo '</div></div>';
	}

	/**
	 * Inline notice markup.
	 *
	 * @param string $text Text.
	 * @param string $type success|error|warning|info.
	 * @return string
	 */
	public static function notice( $text, $type = 'success' ) {
		return '<div class="sabdah-notice sabdah-notice--' . esc_attr( $type ) . '" role="' . ( 'error' === $type ? 'alert' : 'status' ) . '"><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * Format a stored UTC date for display in site time.
	 *
	 * @param string $mysql_utc Date.
	 * @param bool   $time      Include the time.
	 * @return string
	 */
	public static function date( $mysql_utc, $time = true ) {
		if ( ! $mysql_utc || 0 === strpos( $mysql_utc, '0000' ) ) {
			return '';
		}
		$ts = strtotime( $mysql_utc . ' UTC' );
		$f  = get_option( 'date_format' ) . ( $time ? ' ' . get_option( 'time_format' ) : '' );
		return wp_date( $f, $ts );
	}
}
