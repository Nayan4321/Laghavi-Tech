<?php
/**
 * Votes (up/down) and reactions on comments.
 *
 * Storage: {prefix}lkdp_votes – one row per person per comment for the vote (reaction = '') and one row per
 * reaction. Totals are kept in comment meta so lists never count rows: _lkdp_score (up minus down),
 * _lkdp_up, _lkdp_down and _lkdp_reactions (reaction => count).
 *
 * REST: POST lkdp/v1/vote {comment, value: 1|-1|0}   POST lkdp/v1/react {comment, reaction, on}
 * Hook: do_action( 'lkdp_voted', $comment_id, $user_key, $value, $reaction, $previous ) – $reaction '' for votes.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Votes.
 */
class LKDP_Votes {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'delete_comment', array( __CLASS__, 'forget' ) );
	}

	/**
	 * Routes.
	 */
	public static function routes() {
		register_rest_route(
			'lkdp/v1',
			'/vote',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_vote' ),
				'permission_callback' => array( 'LKDP_Discussion', 'same_origin' ),
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/react',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_react' ),
				'permission_callback' => array( 'LKDP_Discussion', 'same_origin' ),
			)
		);
	}

	/**
	 * Common checks; returns the comment or an error.
	 *
	 * @param int $id Comment ID.
	 * @return WP_Comment|WP_Error
	 */
	private static function check( $id ) {
		$c = get_comment( absint( $id ) );
		if ( ! $c || '1' !== (string) $c->comment_approved || ! LKDP_Discussion::visible( $c ) ) {
			return new WP_Error( 'lkdp_vote', __( 'Comment not found.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		if ( ! is_user_logged_in() && ! LKDP_Discussion::get( 'guest_votes' ) ) {
			return new WP_Error( 'lkdp_login', __( 'Please log in to vote.', 'lekhana-discussion-pro' ), array( 'status' => 401 ) );
		}
		if ( LKDP_Discussion::is_mine( $c ) ) {
			return new WP_Error( 'lkdp_own', __( 'You can\'t vote on your own comment.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		if ( ! LKDP_Discussion::rate_ok( 'vote', 120 ) ) {
			return new WP_Error( 'lkdp_slow', __( 'Please slow down a little.', 'lekhana-discussion-pro' ), array( 'status' => 429 ) );
		}
		return $c;
	}

	/**
	 * POST /vote.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_vote( $req ) {
		$mode = LKDP_Discussion::get( 'vote_mode' );
		if ( 'none' === $mode ) {
			return new WP_Error( 'lkdp_vote', __( 'Votes are turned off.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$c = self::check( $req['comment'] );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		$value = (int) $req['value'];
		$value = $value > 0 ? 1 : ( $value < 0 ? -1 : 0 );
		if ( -1 === $value && 'updown' !== $mode ) {
			$value = 0;
		}
		self::set_vote( (int) $c->comment_ID, LKDP_Discussion::viewer_key( true ), $value );
		return array(
			'ok'    => true,
			'value' => $value,
			'score' => (int) get_comment_meta( $c->comment_ID, '_lkdp_score', true ),
		);
	}

	/**
	 * POST /react.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_react( $req ) {
		$reaction = sanitize_key( (string) $req['reaction'] );
		if ( ! isset( LKDP_Discussion::reactions()[ $reaction ] ) ) {
			return new WP_Error( 'lkdp_vote', __( 'Unknown reaction.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$c = self::check( $req['comment'] );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		$on = ! empty( $req['on'] );
		self::set_reaction( (int) $c->comment_ID, LKDP_Discussion::viewer_key( true ), $reaction, $on );
		$counts = get_comment_meta( $c->comment_ID, '_lkdp_reactions', true );
		return array(
			'ok'        => true,
			'on'        => $on,
			'reactions' => (object) ( is_array( $counts ) ? array_filter( $counts ) : array() ),
		);
	}

	/**
	 * Save a vote (0 removes it).
	 *
	 * @param int    $comment_id Comment.
	 * @param string $key        Voter.
	 * @param int    $value      -1, 0, 1.
	 */
	public static function set_vote( $comment_id, $key, $value ) {
		global $wpdb;
		$table = LKDP_Install::table( 'votes' );
		$prev  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$table} WHERE comment_id = %d AND user_key = %s AND reaction = ''", $comment_id, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		if ( $prev === $value ) {
			return;
		}
		if ( 0 === $value ) {
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$table,
				array(
					'comment_id' => $comment_id,
					'user_key'   => $key,
					'reaction'   => '',
				)
			);
		} else {
			$wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$table,
				array(
					'comment_id' => $comment_id,
					'user_key'   => $key,
					'value'      => $value,
					'reaction'   => '',
					'created'    => current_time( 'mysql', true ),
				)
			);
		}
		self::recount( $comment_id );
		/**
		 * A vote or reaction changed.
		 *
		 * @param int    $comment_id Comment.
		 * @param string $user_key   Voter.
		 * @param int    $value      New value (-1, 0, 1; reactions 1 or 0).
		 * @param string $reaction   '' for votes, else reaction key.
		 * @param int    $previous   Previous value.
		 */
		do_action( 'lkdp_voted', $comment_id, $key, $value, '', $prev );
	}

	/**
	 * Add or remove a reaction.
	 *
	 * @param int    $comment_id Comment.
	 * @param string $key        Person.
	 * @param string $reaction   Reaction key.
	 * @param bool   $on         Add (true) or remove.
	 */
	public static function set_reaction( $comment_id, $key, $reaction, $on ) {
		global $wpdb;
		$table = LKDP_Install::table( 'votes' );
		$had   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE comment_id = %d AND user_key = %s AND reaction = %s", $comment_id, $key, $reaction ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		if ( (bool) $had === (bool) $on ) {
			return;
		}
		if ( $on ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$table,
				array(
					'comment_id' => $comment_id,
					'user_key'   => $key,
					'value'      => 1,
					'reaction'   => $reaction,
					'created'    => current_time( 'mysql', true ),
				)
			);
		} else {
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$table,
				array(
					'comment_id' => $comment_id,
					'user_key'   => $key,
					'reaction'   => $reaction,
				)
			);
		}
		self::recount( $comment_id );
		do_action( 'lkdp_voted', $comment_id, $key, $on ? 1 : 0, $reaction, $had ? 1 : 0 );
	}

	/**
	 * Recount a comment's totals into meta.
	 *
	 * @param int $comment_id Comment.
	 */
	public static function recount( $comment_id ) {
		global $wpdb;
		$table = LKDP_Install::table( 'votes' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT reaction, SUM(value > 0) AS up, SUM(value < 0) AS down, COUNT(*) AS n FROM {$table} WHERE comment_id = %d GROUP BY reaction", $comment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$up    = 0;
		$down  = 0;
		$reac  = array();
		foreach ( $rows as $r ) {
			if ( '' === $r->reaction ) {
				$up   = (int) $r->up;
				$down = (int) $r->down;
			} else {
				$reac[ $r->reaction ] = (int) $r->n;
			}
		}
		update_comment_meta( $comment_id, '_lkdp_up', $up );
		update_comment_meta( $comment_id, '_lkdp_down', $down );
		update_comment_meta( $comment_id, '_lkdp_score', $up - $down );
		update_comment_meta( $comment_id, '_lkdp_reactions', $reac );
	}

	/**
	 * A person's votes and reactions on one post: comment_id => {v: -1|0|1, r: [keys]}.
	 *
	 * @param int    $post_id Post.
	 * @param string $key     Person.
	 * @return array
	 */
	public static function mine( $post_id, $key ) {
		global $wpdb;
		$table = LKDP_Install::table( 'votes' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT v.comment_id, v.value, v.reaction FROM {$table} v INNER JOIN {$wpdb->comments} c ON c.comment_ID = v.comment_id WHERE v.user_key = %s AND c.comment_post_ID = %d", $key, $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$out   = array();
		foreach ( $rows as $r ) {
			$id = (int) $r->comment_id;
			if ( ! isset( $out[ $id ] ) ) {
				$out[ $id ] = array(
					'v' => 0,
					'r' => array(),
				);
			}
			if ( '' === $r->reaction ) {
				$out[ $id ]['v'] = (int) $r->value;
			} else {
				$out[ $id ]['r'][] = $r->reaction;
			}
		}
		return $out;
	}

	/**
	 * Likes received by a comment (up votes + "like" reactions).
	 *
	 * @param int $comment_id Comment.
	 * @return int
	 */
	public static function likes( $comment_id ) {
		$r = get_comment_meta( $comment_id, '_lkdp_reactions', true );
		return (int) get_comment_meta( $comment_id, '_lkdp_up', true ) + ( is_array( $r ) && isset( $r['like'] ) ? (int) $r['like'] : 0 );
	}

	/**
	 * Remove rows when a comment is deleted.
	 *
	 * @param int $comment_id Comment.
	 */
	public static function forget( $comment_id ) {
		global $wpdb;
		$wpdb->delete( LKDP_Install::table( 'votes' ), array( 'comment_id' => (int) $comment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
	}
}
