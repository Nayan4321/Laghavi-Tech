<?php
/**
 * Dashboard widget: forms with unread and total entries.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard widget.
 */
class Sabdah_Dashboard_Widget {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register' ) );
	}

	/**
	 * Add the widget when the setting is on.
	 */
	public static function register() {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		if ( class_exists( 'Sabdah_Settings' ) && ! Sabdah_Settings::get( 'dashboard_widget' ) ) {
			return;
		}
		wp_add_dashboard_widget( 'sabdah_dashboard', __( 'Sabdah Forms', 'sabdah-contact-form' ), array( __CLASS__, 'render' ) );
		wp_add_inline_style( 'dashboard', self::css() );
	}

	/**
	 * Small CSS for the widget.
	 *
	 * @return string
	 */
	private static function css() {
		return '#sabdah_dashboard .inside{margin:0;padding:0}'
			. '.sabdah-dw{width:100%;border-collapse:collapse}'
			. '.sabdah-dw th,.sabdah-dw td{padding:9px 12px;text-align:start;border-bottom:1px solid #f0f0f1}'
			. '.sabdah-dw thead th{font-weight:600;color:#1c1640;background:#f6f7fb}'
			. '.sabdah-dw .sabdah-dw__num{text-align:end;width:70px}'
			. '.sabdah-dw tr.is-unread td{font-weight:600}'
			. '.sabdah-dw a{color:#4527e0;text-decoration:none}.sabdah-dw a:hover{text-decoration:underline}'
			. '.sabdah-dw__foot{display:flex;justify-content:space-between;gap:8px;padding:10px 12px}'
			. '.sabdah-dw__empty{padding:12px}';
	}

	/**
	 * Widget body.
	 */
	public static function render() {
		$forms = Sabdah_Forms::all( array( 'status' => 'active' ) );
		if ( ! $forms ) {
			echo '<p class="sabdah-dw__empty">' . esc_html__( 'You have no active forms yet.', 'sabdah-contact-form' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=sabdah&new=1' ) ) . '">' . esc_html__( 'Create a form', 'sabdah-contact-form' ) . '</a></p>';
			return;
		}
		usort(
			$forms,
			static function ( $a, $b ) {
				if ( $a['unread'] !== $b['unread'] ) {
					return $b['unread'] - $a['unread'];
				}
				return strcasecmp( $a['title'], $b['title'] );
			}
		);
		$total = count( $forms );
		$forms = array_slice( $forms, 0, 10 );
		echo '<table class="sabdah-dw"><thead><tr><th scope="col">' . esc_html__( 'Form', 'sabdah-contact-form' ) . '</th><th scope="col" class="sabdah-dw__num">' . esc_html__( 'Unread', 'sabdah-contact-form' ) . '</th><th scope="col" class="sabdah-dw__num">' . esc_html__( 'Total', 'sabdah-contact-form' ) . '</th></tr></thead><tbody>';
		foreach ( $forms as $f ) {
			$list = class_exists( 'Sabdah_Entries_Admin' ) ? Sabdah_Entries_Admin::url( $f['id'] ) : admin_url( 'admin.php?page=sabdah_entries&id=' . absint( $f['id'] ) );
			echo '<tr' . ( $f['unread'] ? ' class="is-unread"' : '' ) . '><td><a href="' . esc_url( $list ) . '">' . esc_html( $f['title'] ) . '</a></td>';
			echo '<td class="sabdah-dw__num">';
			if ( $f['unread'] ) {
				/* translators: 1: number of unread entries, 2: form title. */
				echo '<a href="' . esc_url( add_query_arg( 'filter', 'unread', $list ) ) . '" aria-label="' . esc_attr( sprintf( __( '%1$s unread entries in %2$s', 'sabdah-contact-form' ), number_format_i18n( $f['unread'] ), $f['title'] ) ) . '">' . esc_html( number_format_i18n( $f['unread'] ) ) . '</a>';
			} else {
				echo '0';
			}
			echo '</td><td class="sabdah-dw__num">' . esc_html( number_format_i18n( $f['entries'] ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<div class="sabdah-dw__foot"><a href="' . esc_url( admin_url( 'admin.php?page=sabdah' ) ) . '">';
		/* translators: %s: number of forms. */
		echo esc_html( $total > 10 ? sprintf( __( 'View all %s forms', 'sabdah-contact-form' ), number_format_i18n( $total ) ) : __( 'View all forms', 'sabdah-contact-form' ) );
		echo '</a><a href="' . esc_url( admin_url( 'admin.php?page=sabdah&new=1' ) ) . '">' . esc_html__( 'New form', 'sabdah-contact-form' ) . '</a></div>';
	}
}
