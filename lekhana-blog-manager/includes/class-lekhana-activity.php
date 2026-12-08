<?php
/**
 * Activity log storage: who did what, and when. Other modules and the Pro add-ons write with
 * Lekhana_Activity::log() and read with Lekhana_Activity::query().
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Activity log.
 */
class Lekhana_Activity {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_daily', array( __CLASS__, 'prune' ) );
	}

	/**
	 * Write one entry.
	 *
	 * @param int    $object_id   Post (or comment, term…) ID.
	 * @param string $action      Short key, for example created, updated, published, trashed, layout, expired.
	 * @param array  $details     Anything useful to show later (stored as JSON).
	 * @param string $object_type post, comment, term, layout…
	 * @param int    $user_id     Who did it (default: the current user; 0 = the system).
	 * @return int Entry ID.
	 */
	public static function log( $object_id, $action, $details = array(), $object_type = 'post', $user_id = null ) {
		global $wpdb;
		/**
		 * Skip an entry (return false).
		 *
		 * @param bool   $log         Whether to log.
		 * @param int    $object_id   Object.
		 * @param string $action      Action.
		 * @param string $object_type Type.
		 */
		if ( ! apply_filters( 'lekhana_log_activity', true, $object_id, $action, $object_type ) ) {
			return 0;
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
			Lekhana_Install::table( 'activity' ),
			array(
				'object_type' => substr( sanitize_key( $object_type ), 0, 20 ),
				'object_id'   => absint( $object_id ),
				'user_id'     => null === $user_id ? get_current_user_id() : absint( $user_id ),
				'action'      => substr( sanitize_key( $action ), 0, 40 ),
				'details'     => $details ? wp_json_encode( $details ) : null,
				'created'     => current_time( 'mysql', true ),
			),
			array( '%s', '%d', '%d', '%s', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Read entries.
	 *
	 * @param array $args object_type, object_id, user_id, action (string or array), since (Y-m-d), until (Y-m-d), per_page, page.
	 * @return array { rows: object[] (details decoded to arrays, created in UTC), total: int }
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'object_type' => '',
				'object_id'   => 0,
				'user_id'     => 0,
				'action'      => '',
				'since'       => '',
				'until'       => '',
				'per_page'    => 50,
				'page'        => 1,
			)
		);
		$where = array( 'id > %d' );
		$vals  = array( 0 );
		if ( '' !== $args['object_type'] ) {
			$where[] = 'object_type = %s';
			$vals[]  = $args['object_type'];
		}
		if ( $args['object_id'] ) {
			$where[] = 'object_id = %d';
			$vals[]  = (int) $args['object_id'];
		}
		if ( $args['user_id'] ) {
			$where[] = 'user_id = %d';
			$vals[]  = (int) $args['user_id'];
		}
		if ( $args['action'] ) {
			$actions = array_map( 'sanitize_key', (array) $args['action'] );
			$where[] = 'action IN (' . implode( ',', array_fill( 0, count( $actions ), '%s' ) ) . ')';
			$vals    = array_merge( $vals, $actions );
		}
		if ( $args['since'] ) {
			$where[] = 'created >= %s';
			$vals[]  = $args['since'] . ' 00:00:00';
		}
		if ( $args['until'] ) {
			$where[] = 'created <= %s';
			$vals[]  = $args['until'] . ' 23:59:59';
		}
		$table = Lekhana_Install::table( 'activity' );
		$sql   = implode( ' AND ', $where );
		$per   = max( 1, min( 500, (int) $args['per_page'] ) );
		$off   = ( max( 1, (int) $args['page'] ) - 1 ) * $per;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; the WHERE parts are fixed strings with placeholders.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$sql}", $vals ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$sql} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $vals, array( $per, $off ) ) ) );
		// phpcs:enable
		foreach ( (array) $rows as $r ) {
			$r->details = $r->details ? (array) json_decode( $r->details, true ) : array();
		}
		return array(
			'rows'  => (array) $rows,
			'total' => $total,
		);
	}

	/**
	 * Remove entries older than the kept number of days.
	 */
	public static function prune() {
		global $wpdb;
		$days  = max( 7, (int) Lekhana_Settings::get( 'log_days', 180 ) );
		$table = Lekhana_Install::table( 'activity' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
	}
}
