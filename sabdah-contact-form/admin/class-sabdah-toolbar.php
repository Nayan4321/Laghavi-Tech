<?php
/**
 * Admin bar "Sabdah" menu: New Form, Entries, Settings and the forms opened last.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Toolbar.
 */
class Sabdah_Toolbar {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_bar_menu', array( __CLASS__, 'menu' ), 75 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'style' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'style' ) );
	}

	/**
	 * Show the menu for this user?
	 *
	 * @return bool
	 */
	public static function enabled() {
		if ( ! is_user_logged_in() || ! current_user_can( Sabdah_Admin::CAP ) ) {
			return false;
		}
		$on = class_exists( 'Sabdah_Settings' ) ? Sabdah_Settings::get( 'toolbar_menu' ) : 1;
		return (bool) apply_filters( 'sabdah_toolbar_menu', (bool) $on );
	}

	/**
	 * Icon in the admin bar.
	 */
	public static function style() {
		if ( ! is_admin_bar_showing() || ! self::enabled() ) {
			return;
		}
		wp_add_inline_style( 'admin-bar', '#wpadminbar #wp-admin-bar-sabdah > .ab-item .ab-icon:before{content:"\f175";top:2px}#wpadminbar #wp-admin-bar-sabdah-recent > .ab-item{opacity:.75;pointer-events:none}' );
	}

	/**
	 * Recent forms of this user (not in the trash), newest first.
	 *
	 * @return array id => title
	 */
	public static function recent() {
		global $wpdb;
		$ids = get_user_meta( get_current_user_id(), 'sabdah_recent_forms', true );
		$ids = is_array( $ids ) ? array_slice( array_values( array_filter( array_map( 'absint', $ids ) ) ), 0, 10 ) : array();
		if ( ! $ids ) {
			return array();
		}
		$f     = Sabdah_Install::table( 'forms' );
		$place = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table, %d placeholders built above.
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, title FROM %i WHERE is_trash = 0 AND id IN ({$place})", array_merge( array( $f ), $ids ) ), ARRAY_A );
		$names = array();
		foreach ( (array) $rows as $r ) {
			$names[ (int) $r['id'] ] = (string) $r['title'];
		}
		$out = array();
		foreach ( $ids as $id ) {
			if ( isset( $names[ $id ] ) ) {
				$out[ $id ] = $names[ $id ];
			}
		}
		return $out;
	}

	/**
	 * Build the menu.
	 *
	 * @param WP_Admin_Bar $bar Admin bar.
	 */
	public static function menu( $bar ) {
		if ( ! self::enabled() ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'sabdah',
				'title' => '<span class="ab-icon dashicons-before" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'Sabdah', 'sabdah-contact-form' ) . '</span>',
				'href'  => Sabdah_Admin::url(),
				'meta'  => array( 'title' => __( 'Sabdah forms', 'sabdah-contact-form' ) ),
			)
		);
		$items = array(
			'sabdah-new'      => array( __( 'New Form', 'sabdah-contact-form' ), Sabdah_Admin::url( array( 'new' => 1 ) ) ),
			'sabdah-forms'    => array( __( 'All Forms', 'sabdah-contact-form' ), Sabdah_Admin::url() ),
			'sabdah-entries'  => array( __( 'Entries', 'sabdah-contact-form' ), Sabdah_Admin::url( array( 'page' => 'sabdah_entries' ) ) ),
			'sabdah-settings' => array( __( 'Settings', 'sabdah-contact-form' ), Sabdah_Admin::url( array( 'page' => 'sabdah_settings' ) ) ),
		);
		foreach ( $items as $id => $item ) {
			$bar->add_node(
				array(
					'parent' => 'sabdah',
					'id'     => $id,
					'title'  => esc_html( $item[0] ),
					'href'   => $item[1],
				)
			);
		}
		$recent = self::recent();
		if ( ! $recent ) {
			return;
		}
		$bar->add_group(
			array(
				'parent' => 'sabdah',
				'id'     => 'sabdah-recent-group',
				'meta'   => array( 'class' => 'ab-sub-secondary' ),
			)
		);
		$bar->add_node(
			array(
				'parent' => 'sabdah-recent-group',
				'id'     => 'sabdah-recent',
				'title'  => esc_html__( 'Recent forms', 'sabdah-contact-form' ),
				'href'   => false,
			)
		);
		foreach ( $recent as $id => $title ) {
			$node = 'sabdah-form-' . $id;
			$bar->add_node(
				array(
					'parent' => 'sabdah-recent-group',
					'id'     => $node,
					'title'  => esc_html( '' !== $title ? $title : __( '(no title)', 'sabdah-contact-form' ) ),
					'href'   => Sabdah_Admin::url( array( 'id' => $id ) ),
				)
			);
			$preview = class_exists( 'Sabdah_Forms_List' ) ? Sabdah_Forms_List::preview_url( $id ) : add_query_arg( 'sabdah_preview', $id, home_url( '/' ) );
			$entries = class_exists( 'Sabdah_Forms_List' ) ? Sabdah_Forms_List::entries_url( $id ) : Sabdah_Admin::url(
				array(
					'page' => 'sabdah_entries',
					'id'   => $id,
				)
			);
			$subs = array(
				'edit'     => array( __( 'Edit', 'sabdah-contact-form' ), Sabdah_Admin::url( array( 'id' => $id ) ), array() ),
				'settings' => array(
					__( 'Settings', 'sabdah-contact-form' ),
					Sabdah_Admin::url(
						array(
							'id'   => $id,
							'view' => 'settings',
						)
					),
					array(),
				),
				'entries'  => array( __( 'Entries', 'sabdah-contact-form' ), $entries, array() ),
				'preview'  => array( __( 'Preview', 'sabdah-contact-form' ), $preview, array( 'target' => '_blank' ) ),
			);
			foreach ( $subs as $key => $sub ) {
				$bar->add_node(
					array(
						'parent' => $node,
						'id'     => $node . '-' . $key,
						'title'  => esc_html( $sub[0] ),
						'href'   => $sub[1],
						'meta'   => $sub[2],
					)
				);
			}
		}
	}
}
