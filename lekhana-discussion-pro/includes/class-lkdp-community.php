<?php
/**
 * Community: points, badges, reputation levels, leaderboard, top commenters, most liked comments, trending
 * discussions, contributor badges next to names, and the "Community" screen (members, reports, settings, tools).
 *
 * Points ledger: {prefix}lkdp_points – one "comment" row per approved comment, one "like" row per comment
 * (points = likes × points per like, rewritten when likes change), one "featured" row, plus "first" (first approved
 * comment bonus) and "manual" adjustments by moderators.
 *
 * API: LKDP_Community::badges_for( $keys ) -> key => {points, comments, likes, featured, level, badges}
 *      LKDP_Community::leaderboard( $period, $count ), ::most_liked( $count, $days ), ::trending( $days, $count ),
 *      ::top_commenters( $count, $days ), ::award( $key, $points, $reason, $comment_id ), ::settings()
 * Shortcodes: [lkdp_leaderboard period="month|week|all" count="10"] [lkdp_top_commenters] [lkdp_most_liked]
 *             [lkdp_trending days="7"]  Block: lekhana/community (show = leaderboard|top_commenters|most_liked|trending).
 * Action: do_action( 'lkdp_points_awarded', $key, $points, $reason, $comment_id ).
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Community.
 */
class LKDP_Community {

	const OPTION = 'lkdp_community';

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private static $settings = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'comment_post', array( __CLASS__, 'on_comment' ), 30, 2 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_status' ), 20, 3 );
		add_action( 'delete_comment', array( __CLASS__, 'on_delete' ) );
		add_action( 'lkdp_voted', array( __CLASS__, 'on_vote' ), 10, 4 );
		add_action( 'lkdp_comment_featured', array( __CLASS__, 'on_featured' ), 10, 2 );
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_lkdp_community', array( __CLASS__, 'save' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'widgets_init', array( __CLASS__, 'widget' ) );
	}

	/* ---------------------------------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'p_comment'   => 5,
			'p_like'      => 1,
			'p_featured'  => 10,
			'p_first'     => 5,
			'helpful'     => 25,
			'expert'      => 3,
			'show_badges' => 1,
			'show_level'  => 1,
			'levels'      => array(
				array( 0, 'Newcomer' ),
				array( 50, 'Regular' ),
				array( 200, 'Contributor' ),
				array( 500, 'Expert' ),
				array( 1000, 'Legend' ),
			),
		);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		if ( null === self::$settings ) {
			$saved          = get_option( self::OPTION, array() );
			self::$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$settings;
	}

	/**
	 * Levels sorted by points: [[min, label], …] with translatable defaults.
	 *
	 * @return array
	 */
	public static function levels() {
		$labels = array(
			'Newcomer'    => __( 'Newcomer', 'lekhana-discussion-pro' ),
			'Regular'     => __( 'Regular', 'lekhana-discussion-pro' ),
			'Contributor' => __( 'Contributor', 'lekhana-discussion-pro' ),
			'Expert'      => __( 'Expert', 'lekhana-discussion-pro' ),
			'Legend'      => __( 'Legend', 'lekhana-discussion-pro' ),
		);
		$out    = array();
		foreach ( (array) self::settings()['levels'] as $i => $l ) {
			$label = isset( $labels[ $l[1] ] ) ? $labels[ $l[1] ] : $l[1];
			$out[] = array( (int) $l[0], apply_filters( 'lekhana_string', $label, 'lkdp_level_' . $i ) );
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $a[0] - $b[0];
			}
		);
		return $out;
	}

	/**
	 * Level for points: [key, label, index].
	 *
	 * @param int $points Points.
	 * @return array
	 */
	public static function level_for( $points ) {
		$cur = array( 0, '', 0 );
		foreach ( self::levels() as $i => $l ) {
			if ( $points >= $l[0] ) {
				$cur = array( $l[0], $l[1], $i );
			}
		}
		return array(
			'key'   => 'l' . $cur[2],
			'label' => $cur[1],
			'index' => $cur[2],
		);
	}

	/* ---------------------------------------------------------------------------------------------
	 * Points ledger
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Table.
	 *
	 * @return string
	 */
	private static function table() {
		return LKDP_Install::table( 'points' );
	}

	/**
	 * Add a ledger row.
	 *
	 * @param string $key        Author key.
	 * @param int    $points     Points (may be negative).
	 * @param string $reason     comment, like, featured, first, manual.
	 * @param int    $comment_id Comment.
	 * @param string $email      E-mail.
	 * @param int    $user_id    User.
	 */
	public static function award( $key, $points, $reason, $comment_id = 0, $email = '', $user_id = 0 ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
			self::table(),
			array(
				'user_key'   => $key,
				'email'      => (string) $email,
				'user_id'    => (int) $user_id,
				'points'     => (int) $points,
				'reason'     => $reason,
				'comment_id' => (int) $comment_id,
				'created'    => current_time( 'mysql', true ),
			)
		);
		wp_cache_delete( 'lkdp_lb', 'lkdp' );
		/**
		 * Points were given (or taken).
		 *
		 * @param string $key        Person.
		 * @param int    $points     Points.
		 * @param string $reason     Why.
		 * @param int    $comment_id Comment.
		 */
		do_action( 'lkdp_points_awarded', $key, (int) $points, $reason, (int) $comment_id );
	}

	/**
	 * Remove rows of a comment (all or one reason).
	 *
	 * @param int    $comment_id Comment.
	 * @param string $reason     Reason or '' for all.
	 */
	private static function revoke( $comment_id, $reason = '' ) {
		global $wpdb;
		$where = array( 'comment_id' => (int) $comment_id );
		if ( '' !== $reason ) {
			$where['reason'] = $reason;
		}
		$wpdb->delete( self::table(), $where ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
	}

	/**
	 * Points for one approved comment (idempotent).
	 *
	 * @param WP_Comment $c Comment.
	 */
	public static function score_comment( $c ) {
		global $wpdb;
		if ( ! $c || '1' !== (string) $c->comment_approved || ! in_array( $c->comment_type, array( '', 'comment' ), true ) ) {
			return;
		}
		$s     = self::settings();
		$key   = LKDP_Discussion::author_key( $c );
		$table = self::table();
		$has   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE comment_id = %d AND reason = 'comment'", $c->comment_ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		if ( ! $has ) {
			$first = ! (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_key = %s AND reason = 'first'", $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
			self::award( $key, (int) $s['p_comment'], 'comment', $c->comment_ID, $c->comment_author_email, $c->user_id );
			if ( $first ) {
				self::award( $key, (int) $s['p_first'], 'first', $c->comment_ID, $c->comment_author_email, $c->user_id );
			}
		}
		self::score_likes( $c );
		if ( get_comment_meta( $c->comment_ID, '_lkdp_featured', true ) ) {
			$f = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE comment_id = %d AND reason = 'featured'", $c->comment_ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
			if ( ! $f ) {
				self::award( $key, (int) $s['p_featured'], 'featured', $c->comment_ID, $c->comment_author_email, $c->user_id );
			}
		}
	}

	/**
	 * Rewrite the "like" row of a comment.
	 *
	 * @param WP_Comment $c Comment.
	 */
	private static function score_likes( $c ) {
		self::revoke( $c->comment_ID, 'like' );
		$likes = class_exists( 'LKDP_Votes' ) ? LKDP_Votes::likes( $c->comment_ID ) : 0;
		$per   = (int) self::settings()['p_like'];
		if ( $likes > 0 && $per > 0 && '1' === (string) $c->comment_approved ) {
			self::award( LKDP_Discussion::author_key( $c ), $likes * $per, 'like', $c->comment_ID, $c->comment_author_email, $c->user_id );
		}
	}

	/**
	 * New comment.
	 *
	 * @param int        $id       Comment.
	 * @param int|string $approved Status.
	 */
	public static function on_comment( $id, $approved ) {
		if ( 1 === $approved || '1' === $approved ) {
			self::score_comment( get_comment( $id ) );
		}
	}

	/**
	 * Status change.
	 *
	 * @param string     $new New.
	 * @param string     $old Old.
	 * @param WP_Comment $c   Comment.
	 */
	public static function on_status( $new, $old, $c ) {
		if ( 'approved' === $new ) {
			self::score_comment( get_comment( $c->comment_ID ) );
		} elseif ( 'approved' === $old ) {
			self::revoke( $c->comment_ID );
		}
	}

	/**
	 * Deleted comment.
	 *
	 * @param int $id Comment.
	 */
	public static function on_delete( $id ) {
		self::revoke( $id );
	}

	/**
	 * Votes changed.
	 *
	 * @param int    $comment_id Comment.
	 * @param string $key        Voter.
	 * @param int    $value      Value.
	 * @param string $reaction   Reaction.
	 */
	public static function on_vote( $comment_id, $key, $value, $reaction ) {
		if ( '' === $reaction || 'like' === $reaction ) {
			$c = get_comment( $comment_id );
			if ( $c ) {
				self::score_likes( $c );
			}
		}
		unset( $key, $value );
	}

	/**
	 * Featured on/off.
	 *
	 * @param int  $id Comment.
	 * @param bool $on On.
	 */
	public static function on_featured( $id, $on ) {
		self::revoke( $id, 'featured' );
		$c = get_comment( $id );
		if ( $on && $c && '1' === (string) $c->comment_approved ) {
			self::award( LKDP_Discussion::author_key( $c ), (int) self::settings()['p_featured'], 'featured', $id, $c->comment_author_email, $c->user_id );
		}
	}

	/* ---------------------------------------------------------------------------------------------
	 * Stats and badges
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Badge definitions: key => [label, description, icon].
	 *
	 * @return array
	 */
	public static function badge_defs() {
		$s = self::settings();
		return (array) apply_filters(
			'lkdp_badges',
			array(
				'top_month' => array( __( 'Top contributor', 'lekhana-discussion-pro' ), __( 'Most points last month', 'lekhana-discussion-pro' ), "\u{1F3C6}" ),
				'expert'    => array(
					__( 'Expert', 'lekhana-discussion-pro' ),
					/* translators: %d: number. */
					sprintf( __( '%d or more featured answers', 'lekhana-discussion-pro' ), (int) $s['expert'] ),
					"\u{1F393}",
				),
				'helpful'   => array(
					__( 'Helpful', 'lekhana-discussion-pro' ),
					/* translators: %d: number. */
					sprintf( __( '%d or more likes received', 'lekhana-discussion-pro' ), (int) $s['helpful'] ),
					"\u{1F49A}",
				),
				'c100'      => array( __( '100 comments', 'lekhana-discussion-pro' ), __( 'Wrote 100 approved comments', 'lekhana-discussion-pro' ), "\u{1F4AF}" ),
				'c50'       => array( __( '50 comments', 'lekhana-discussion-pro' ), __( 'Wrote 50 approved comments', 'lekhana-discussion-pro' ), "\u{1F4AC}" ),
				'c10'       => array( __( '10 comments', 'lekhana-discussion-pro' ), __( 'Wrote 10 approved comments', 'lekhana-discussion-pro' ), "\u{1F5E8}\u{FE0F}" ),
				'first'     => array( __( 'First comment', 'lekhana-discussion-pro' ), __( 'Joined the conversation', 'lekhana-discussion-pro' ), "\u{1F331}" ),
			)
		);
	}

	/**
	 * Top contributors of last month (computed once a month).
	 *
	 * @return string[] keys
	 */
	public static function top_last_month() {
		global $wpdb;
		$month = gmdate( 'Y-m', strtotime( 'first day of last month' ) );
		$saved = get_option( 'lkdp_top_month', array() );
		if ( is_array( $saved ) && isset( $saved['month'] ) && $saved['month'] === $month ) {
			return (array) $saved['keys'];
		}
		$from  = $month . '-01 00:00:00';
		$to    = gmdate( 'Y-m-01 00:00:00' );
		$table = self::table();
		$keys  = $wpdb->get_col( $wpdb->prepare( "SELECT user_key FROM {$table} WHERE created >= %s AND created < %s GROUP BY user_key HAVING SUM(points) > 0 ORDER BY SUM(points) DESC LIMIT 3", $from, $to ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		update_option(
			'lkdp_top_month',
			array(
				'month' => $month,
				'keys'  => $keys,
			),
			false
		);
		return $keys;
	}

	/**
	 * Stats, level and badges for several people in one query.
	 *
	 * @param string[] $keys Author keys.
	 * @param bool     $all  All badges (profile) or the two most important (next to names).
	 * @return array key => data
	 */
	public static function badges_for( $keys, $all = false ) {
		global $wpdb;
		$keys = array_values( array_unique( array_filter( array_map( 'strval', (array) $keys ) ) ) );
		if ( ! $keys ) {
			return array();
		}
		$s     = self::settings();
		$table = self::table();
		$in    = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Own table; placeholders built above.
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT user_key, SUM(points) AS pts, SUM(reason = 'comment') AS n, SUM(IF(reason = 'like', points, 0)) AS lp, SUM(reason = 'featured') AS f FROM {$table} WHERE user_key IN ({$in}) GROUP BY user_key", $keys ), OBJECT_K );
		$top   = self::top_last_month();
		$defs  = self::badge_defs();
		$per   = max( 0, (int) $s['p_like'] );
		$out   = array();
		foreach ( $keys as $k ) {
			$r     = isset( $rows[ $k ] ) ? $rows[ $k ] : null;
			$pts   = $r ? (int) $r->pts : 0;
			$n     = $r ? (int) $r->n : 0;
			$likes = ( $r && $per ) ? (int) floor( (int) $r->lp / $per ) : 0;
			$f     = $r ? (int) $r->f : 0;
			$earn  = array();
			if ( in_array( $k, $top, true ) ) {
				$earn[] = 'top_month';
			}
			if ( $s['expert'] > 0 && $f >= (int) $s['expert'] ) {
				$earn[] = 'expert';
			}
			if ( $s['helpful'] > 0 && $per && $likes >= (int) $s['helpful'] ) {
				$earn[] = 'helpful';
			}
			if ( $n >= 100 ) {
				$earn[] = 'c100';
			} elseif ( $n >= 50 ) {
				$earn[] = 'c50';
			} elseif ( $n >= 10 ) {
				$earn[] = 'c10';
			}
			if ( $all && $n >= 1 ) {
				$earn[] = 'first';
			}
			$badges = array();
			foreach ( $earn as $b ) {
				if ( isset( $defs[ $b ] ) ) {
					$badges[] = array(
						'key'   => $b,
						'label' => $defs[ $b ][0],
						'desc'  => $defs[ $b ][1],
						'icon'  => $defs[ $b ][2],
					);
				}
			}
			if ( ! $all ) {
				$badges = $s['show_badges'] ? array_slice( $badges, 0, 2 ) : array();
			}
			$out[ $k ] = array(
				'points'   => $pts,
				'comments' => $n,
				'likes'    => $likes,
				'featured' => $f,
				'level'    => ( $s['show_level'] || $all ) && $n ? self::level_for( $pts ) : null,
				'badges'   => $badges,
			);
		}
		return $out;
	}

	/**
	 * Name and avatar for a key.
	 *
	 * @param string $key Key.
	 * @return array{name:string, avatar:string, url:string}
	 */
	public static function person( $key ) {
		if ( 0 === strpos( $key, 'u:' ) ) {
			$u = get_userdata( (int) substr( $key, 2 ) );
			return array(
				'name'   => $u ? $u->display_name : __( 'Former member', 'lekhana-discussion-pro' ),
				'avatar' => get_avatar_url( $u ? $u->ID : 0, array( 'size' => 64 ) ),
				'url'    => LKDP_Discussion::profile_url( $key ),
			);
		}
		$c = get_comments(
			array(
				'number'     => 1,
				'status'     => 'approve',
				'meta_key'   => '_lkdp_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One row.
				'meta_value' => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One row.
			)
		);
		return array(
			'name'   => $c ? $c[0]->comment_author : __( 'Visitor', 'lekhana-discussion-pro' ),
			'avatar' => get_avatar_url( $c ? $c[0] : '', array( 'size' => 64 ) ),
			'url'    => LKDP_Discussion::profile_url( $key ),
		);
	}

	/**
	 * Leaderboard rows: key, points, name, avatar, url, level.
	 *
	 * @param string $period week, month, all.
	 * @param int    $count  Rows.
	 * @return array
	 */
	public static function leaderboard( $period = 'month', $count = 10 ) {
		global $wpdb;
		$count = min( 100, max( 1, (int) $count ) );
		$ck    = 'lkdp_lb_' . $period . '_' . $count;
		$hit   = get_transient( $ck );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		$table = self::table();
		$since = 'week' === $period ? gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS ) : ( 'month' === $period ? gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) : '1970-01-01 00:00:00' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT user_key, SUM(points) AS pts FROM {$table} WHERE created >= %s GROUP BY user_key HAVING pts > 0 ORDER BY pts DESC LIMIT %d", $since, $count ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$stats = self::badges_for( wp_list_pluck( $rows, 'user_key' ) );
		$out   = array();
		foreach ( $rows as $r ) {
			$p     = self::person( $r->user_key );
			$out[] = array_merge(
				$p,
				array(
					'key'    => $r->user_key,
					'points' => (int) $r->pts,
					'stats'  => isset( $stats[ $r->user_key ] ) ? $stats[ $r->user_key ] : array(),
				)
			);
		}
		set_transient( $ck, $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}

	/**
	 * People with the most approved comments.
	 *
	 * @param int $count Rows.
	 * @param int $days  0 = all time.
	 * @return array
	 */
	public static function top_commenters( $count = 10, $days = 0 ) {
		global $wpdb;
		$since = $days ? gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) : '1970-01-01 00:00:00';
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT user_key, COUNT(*) AS n FROM {$table} WHERE reason = 'comment' AND created >= %s GROUP BY user_key ORDER BY n DESC LIMIT %d", $since, min( 100, max( 1, (int) $count ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$out   = array();
		foreach ( $rows as $r ) {
			$out[] = array_merge(
				self::person( $r->user_key ),
				array(
					'key'      => $r->user_key,
					'comments' => (int) $r->n,
				)
			);
		}
		return $out;
	}

	/**
	 * Most liked comments.
	 *
	 * @param int $count Rows.
	 * @param int $days  0 = all time.
	 * @return WP_Comment[]
	 */
	public static function most_liked( $count = 5, $days = 0 ) {
		$q = array(
			'status'     => 'approve',
			'type'       => 'comment',
			'number'     => min( 50, max( 1, (int) $count ) ),
			'meta_key'   => '_lkdp_score', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Sorting by votes.
			'orderby'    => 'meta_value_num',
			'order'      => 'DESC',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only positive scores.
				array(
					'key'     => '_lkdp_score',
					'value'   => 0,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
			),
			'post_status' => 'publish',
		);
		if ( $days ) {
			$q['date_query'] = array( array( 'after' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ), 'column' => 'comment_date_gmt' ) );
		}
		return get_comments( $q );
	}

	/**
	 * Posts with the most new comments lately.
	 *
	 * @param int $days  Days.
	 * @param int $count Rows.
	 * @return array [post_id, comments]
	 */
	public static function trending( $days = 7, $count = 5 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT c.comment_post_ID AS post_id, COUNT(*) AS n FROM {$wpdb->comments} c INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID WHERE c.comment_approved = '1' AND c.comment_type IN ('', 'comment') AND p.post_status = 'publish' AND p.post_password = '' AND c.comment_date_gmt >= %s GROUP BY c.comment_post_ID ORDER BY n DESC LIMIT %d", gmdate( 'Y-m-d H:i:s', time() - max( 1, (int) $days ) * DAY_IN_SECONDS ), min( 50, max( 1, (int) $count ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Grouped count, cached by callers where needed.
		return array_map(
			static function ( $r ) {
				return array( (int) $r->post_id, (int) $r->n );
			},
			$rows
		);
	}

	/* ---------------------------------------------------------------------------------------------
	 * Shortcodes, block, widget
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Shortcodes and the block.
	 */
	public static function register() {
		add_shortcode( 'lkdp_leaderboard', array( __CLASS__, 'sc_leaderboard' ) );
		add_shortcode( 'lkdp_top_commenters', array( __CLASS__, 'sc_top' ) );
		add_shortcode( 'lkdp_most_liked', array( __CLASS__, 'sc_liked' ) );
		add_shortcode( 'lkdp_trending', array( __CLASS__, 'sc_trending' ) );
		wp_register_script( 'lkdp-community-block', LKDP_URL . 'assets/js/community-block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), lkdp_asset_version( 'assets/js/community-block.js' ), true );
		register_block_type(
			'lekhana/community',
			array(
				'api_version'     => 3,
				'title'           => __( 'Community (Lekhana)', 'lekhana-discussion-pro' ),
				'description'     => __( 'Leaderboard, top commenters, most liked comments or trending discussions.', 'lekhana-discussion-pro' ),
				'category'        => 'widgets',
				'icon'            => 'groups',
				'editor_script'   => 'lkdp-community-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'show'   => array(
						'type'    => 'string',
						'default' => 'leaderboard',
					),
					'count'  => array(
						'type'    => 'number',
						'default' => 5,
					),
					'period' => array(
						'type'    => 'string',
						'default' => 'month',
					),
					'title'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
			)
		);
	}

	/**
	 * Block output.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	public static function render_block( $a ) {
		$a     = wp_parse_args(
			$a,
			array(
				'show'   => 'leaderboard',
				'count'  => 5,
				'period' => 'month',
				'title'  => '',
			)
		);
		$attrs = array(
			'count'  => $a['count'],
			'period' => $a['period'],
			'title'  => $a['title'],
			'days'   => 'week' === $a['period'] ? 7 : ( 'month' === $a['period'] ? 30 : 0 ),
		);
		if ( '' === $attrs['title'] ) {
			unset( $attrs['title'] );
		}
		switch ( $a['show'] ) {
			case 'top_commenters':
				return self::sc_top( $attrs );
			case 'most_liked':
				return self::sc_liked( $attrs );
			case 'trending':
				$attrs['days'] = $attrs['days'] ? $attrs['days'] : 7;
				return self::sc_trending( $attrs );
		}
		return self::sc_leaderboard( $attrs );
	}

	/**
	 * Box around a list.
	 *
	 * @param string $title Title.
	 * @param string $body  HTML.
	 * @param string $kind  Kind class.
	 * @return string
	 */
	private static function box( $title, $body, $kind ) {
		if ( class_exists( 'LKDP_Discussion' ) ) {
			LKDP_Discussion::enqueue();
		}
		$attr = class_exists( 'LKDP_Designer' ) ? LKDP_Designer::wrapper_attrs() : array(
			'class' => 'lkdp',
			'style' => '',
		);
		return '<section class="' . esc_attr( $attr['class'] . ' lkdp-cbox lkdp-cbox--' . $kind ) . '" style="' . esc_attr( $attr['style'] ) . '">' . ( '' !== $title ? '<h2 class="lkdp-cbox__title">' . esc_html( $title ) . '</h2>' : '' ) . $body . '</section>';
	}

	/**
	 * [lkdp_leaderboard].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function sc_leaderboard( $atts ) {
		$a    = shortcode_atts(
			array(
				'period' => 'month',
				'count'  => 10,
				'title'  => __( 'Leaderboard', 'lekhana-discussion-pro' ),
			),
			$atts,
			'lkdp_leaderboard'
		);
		$rows = self::leaderboard( in_array( $a['period'], array( 'week', 'month', 'all' ), true ) ? $a['period'] : 'month', (int) $a['count'] );
		if ( ! $rows ) {
			return self::box( $a['title'], '<p class="lkdp-cbox__empty">' . esc_html__( 'No points yet. Join the conversation!', 'lekhana-discussion-pro' ) . '</p>', 'leaderboard' );
		}
		$html = '<ol class="lkdp-rank">';
		foreach ( $rows as $i => $r ) {
			$level = ! empty( $r['stats']['level'] ) ? $r['stats']['level']['label'] : '';
			$html .= '<li class="lkdp-rank__row' . ( $i < 3 ? ' is-top is-top-' . ( $i + 1 ) : '' ) . '"><span class="lkdp-rank__pos" aria-hidden="true">' . (int) ( $i + 1 ) . '</span>'
				. '<img class="lkdp-rank__avatar" src="' . esc_url( $r['avatar'] ) . '" alt="" width="36" height="36" loading="lazy" />'
				. '<span class="lkdp-rank__who"><a href="' . esc_url( $r['url'] ) . '" data-lkdp-profile="' . esc_attr( $r['key'] ) . '">' . esc_html( $r['name'] ) . '</a>' . ( '' !== $level ? '<span class="lkdp-rank__level">' . esc_html( $level ) . '</span>' : '' ) . '</span>'
				/* translators: %s: number of points. */
				. '<span class="lkdp-rank__pts">' . esc_html( sprintf( _n( '%s point', '%s points', $r['points'], 'lekhana-discussion-pro' ), number_format_i18n( $r['points'] ) ) ) . '</span></li>';
		}
		return self::box( $a['title'], $html . '</ol>', 'leaderboard' );
	}

	/**
	 * [lkdp_top_commenters].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function sc_top( $atts ) {
		$a    = shortcode_atts(
			array(
				'count' => 10,
				'days'  => 0,
				'title' => __( 'Top commenters', 'lekhana-discussion-pro' ),
			),
			$atts,
			'lkdp_top_commenters'
		);
		$rows = self::top_commenters( (int) $a['count'], (int) $a['days'] );
		if ( ! $rows ) {
			return self::box( $a['title'], '<p class="lkdp-cbox__empty">' . esc_html__( 'No comments yet.', 'lekhana-discussion-pro' ) . '</p>', 'top' );
		}
		$html = '<ol class="lkdp-rank">';
		foreach ( $rows as $i => $r ) {
			$html .= '<li class="lkdp-rank__row"><span class="lkdp-rank__pos" aria-hidden="true">' . (int) ( $i + 1 ) . '</span><img class="lkdp-rank__avatar" src="' . esc_url( $r['avatar'] ) . '" alt="" width="36" height="36" loading="lazy" /><span class="lkdp-rank__who"><a href="' . esc_url( $r['url'] ) . '" data-lkdp-profile="' . esc_attr( $r['key'] ) . '">' . esc_html( $r['name'] ) . '</a></span>'
				/* translators: %s: number of comments. */
				. '<span class="lkdp-rank__pts">' . esc_html( sprintf( _n( '%s comment', '%s comments', $r['comments'], 'lekhana-discussion-pro' ), number_format_i18n( $r['comments'] ) ) ) . '</span></li>';
		}
		return self::box( $a['title'], $html . '</ol>', 'top' );
	}

	/**
	 * [lkdp_most_liked].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function sc_liked( $atts ) {
		$a    = shortcode_atts(
			array(
				'count' => 5,
				'days'  => 0,
				'title' => __( 'Most liked comments', 'lekhana-discussion-pro' ),
			),
			$atts,
			'lkdp_most_liked'
		);
		$list = self::most_liked( (int) $a['count'], (int) $a['days'] );
		if ( ! $list ) {
			return self::box( $a['title'], '<p class="lkdp-cbox__empty">' . esc_html__( 'No liked comments yet.', 'lekhana-discussion-pro' ) . '</p>', 'liked' );
		}
		$html = '<ul class="lkdp-quotes">';
		foreach ( $list as $c ) {
			$score = (int) get_comment_meta( $c->comment_ID, '_lkdp_score', true );
			$html .= '<li class="lkdp-quotes__item"><blockquote><p>' . esc_html( wp_html_excerpt( wp_strip_all_tags( $c->comment_content ), 180, '…' ) ) . '</p></blockquote>'
				. '<p class="lkdp-quotes__meta"><span class="lkdp-quotes__score" aria-label="' . esc_attr(
					/* translators: %d: score. */
					sprintf( __( 'Score %d', 'lekhana-discussion-pro' ), $score )
				) . '">▲ ' . (int) $score . '</span> <strong>' . esc_html( $c->comment_author ) . '</strong> · <a href="' . esc_url( get_comment_link( $c ) ) . '">' . esc_html( get_the_title( $c->comment_post_ID ) ) . '</a></p></li>';
		}
		return self::box( $a['title'], $html . '</ul>', 'liked' );
	}

	/**
	 * [lkdp_trending].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function sc_trending( $atts ) {
		$a    = shortcode_atts(
			array(
				'count' => 5,
				'days'  => 7,
				'title' => __( 'Trending discussions', 'lekhana-discussion-pro' ),
			),
			$atts,
			'lkdp_trending'
		);
		$rows = self::trending( (int) $a['days'], (int) $a['count'] );
		if ( ! $rows ) {
			return self::box( $a['title'], '<p class="lkdp-cbox__empty">' . esc_html__( 'Quiet for now.', 'lekhana-discussion-pro' ) . '</p>', 'trending' );
		}
		$html = '<ol class="lkdp-trend">';
		foreach ( $rows as $r ) {
			$html .= '<li><a href="' . esc_url( get_permalink( $r[0] ) . '#lkdp-comments' ) . '">' . esc_html( get_the_title( $r[0] ) ) . '</a> <span class="lkdp-trend__n">'
				/* translators: %s: number of comments. */
				. esc_html( sprintf( _n( '%s new comment', '%s new comments', $r[1], 'lekhana-discussion-pro' ), number_format_i18n( $r[1] ) ) ) . '</span></li>';
		}
		return self::box( $a['title'], $html . '</ol>', 'trending' );
	}

	/**
	 * Classic widget.
	 */
	public static function widget() {
		require_once LKDP_DIR . 'includes/class-lkdp-community-widget.php';
		register_widget( 'LKDP_Community_Widget' );
	}

	/* ---------------------------------------------------------------------------------------------
	 * Admin screen
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-community', __( 'Community', 'lekhana-discussion-pro' ), __( 'Community', 'lekhana-discussion-pro' ), 'moderate_comments', array( __CLASS__, 'screen' ), 54 );
	}

	/**
	 * Admin assets.
	 */
	public static function admin_assets() {
		if ( ! Lekhana_Admin::is_screen( array( 'lekhana-community' ) ) ) {
			return;
		}
		wp_enqueue_script( 'lkdp-community-admin', LKDP_URL . 'assets/js/community-admin.js', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/js/community-admin.js' ), true );
		wp_localize_script(
			'lkdp-community-admin',
			'lkdpCommunity',
			array(
				'rest'    => esc_url_raw( rest_url( 'lkdp/v1/' ) ),
				'done'    => __( 'Done. Points are up to date.', 'lekhana-discussion-pro' ),
				/* translators: 1: done, 2: total. */
				'working' => __( 'Working… %1$s of %2$s comments', 'lekhana-discussion-pro' ),
				'confirm' => __( 'Recalculate all points from your comments now? Manual adjustments stay.', 'lekhana-discussion-pro' ),
			)
		);
	}

	/**
	 * Save settings / manual points.
	 */
	public static function save() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		check_admin_referer( 'lkdp_community' );
		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : '';
		if ( 'manual' === $what ) {
			$key    = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
			$points = isset( $_POST['points'] ) ? (int) $_POST['points'] : 0;
			if ( LKDP_Discussion::valid_key( $key ) && $points ) {
				self::award( $key, $points, 'manual', 0, '', 0 === strpos( $key, 'u:' ) ? (int) substr( $key, 2 ) : 0 );
				self::flush();
			}
			wp_safe_redirect( add_query_arg( array( 'page' => 'lekhana-community', 'tab' => 'members', 'lekhana_msg' => 'saved' ), admin_url( 'admin.php' ) ) );
			exit;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		$in     = isset( $_POST['lkdp'] ) && is_array( $_POST['lkdp'] ) ? map_deep( wp_unslash( $_POST['lkdp'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep.
		$levels = array();
		if ( isset( $in['levels'] ) && is_array( $in['levels'] ) ) {
			foreach ( $in['levels'] as $l ) {
				if ( isset( $l['label'] ) && '' !== trim( $l['label'] ) ) {
					$levels[] = array( absint( isset( $l['min'] ) ? $l['min'] : 0 ), trim( $l['label'] ) );
				}
			}
		}
		if ( ! $levels ) {
			$levels = self::defaults()['levels'];
		}
		$out = array( 'levels' => $levels );
		foreach ( array( 'p_comment', 'p_like', 'p_featured', 'p_first', 'helpful', 'expert' ) as $k ) {
			$out[ $k ] = min( 10000, absint( isset( $in[ $k ] ) ? $in[ $k ] : 0 ) );
		}
		$out['show_badges'] = empty( $in['show_badges'] ) ? 0 : 1;
		$out['show_level']  = empty( $in['show_level'] ) ? 0 : 1;
		update_option( self::OPTION, $out );
		self::$settings = null;
		self::flush();
		wp_safe_redirect( add_query_arg( array( 'page' => 'lekhana-community', 'tab' => 'settings', 'lekhana_msg' => 'saved' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Forget cached lists.
	 */
	private static function flush() {
		foreach ( array( 'week', 'month', 'all' ) as $p ) {
			foreach ( array( 3, 5, 10, 20, 50 ) as $n ) {
				delete_transient( 'lkdp_lb_' . $p . '_' . $n );
			}
		}
	}

	/**
	 * REST for the screen.
	 */
	public static function routes() {
		$can = static function () {
			return current_user_can( 'moderate_comments' );
		};
		register_rest_route(
			'lkdp/v1',
			'/community/recount',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_recount' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/community/report',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_report' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * Recalculate points in batches: POST {offset}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_recount( $req ) {
		global $wpdb;
		$offset = absint( $req['offset'] );
		$table  = self::table();
		if ( 0 === $offset ) {
			$wpdb->query( "DELETE FROM {$table} WHERE reason IN ('comment','like','featured','first')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, full recount.
		}
		$total = (int) get_comments(
			array(
				'status' => 'approve',
				'type'   => 'comment',
				'count'  => true,
			)
		);
		$batch = get_comments(
			array(
				'status'  => 'approve',
				'type'    => 'comment',
				'number'  => 200,
				'offset'  => $offset,
				'orderby' => 'comment_ID',
				'order'   => 'ASC',
			)
		);
		foreach ( $batch as $c ) {
			if ( '' === get_comment_meta( $c->comment_ID, '_lkdp_key', true ) ) {
				update_comment_meta( $c->comment_ID, '_lkdp_key', LKDP_Discussion::author_key( $c ) );
			}
			self::score_comment( $c );
		}
		$next = $offset + count( $batch );
		if ( $next >= $total || ! $batch ) {
			delete_option( 'lkdp_top_month' );
			self::flush();
		}
		return array(
			'next'  => $next,
			'total' => $total,
			'done'  => $next >= $total || ! $batch,
		);
	}

	/**
	 * Handle a report: POST {id, action: dismiss|hold|trash|restore}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_report( $req ) {
		global $wpdb;
		$table = LKDP_Install::table( 'reports' );
		$id    = absint( $req['id'] );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		if ( ! $row || ! current_user_can( 'edit_comment', $row->comment_id ) ) {
			return new WP_Error( 'lkdp_report', __( 'Report not found.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		$action = sanitize_key( (string) $req['action'] );
		$status = 'dismissed';
		if ( 'hold' === $action ) {
			wp_set_comment_status( $row->comment_id, 'hold' );
			$status = 'resolved';
		} elseif ( 'trash' === $action ) {
			wp_trash_comment( $row->comment_id );
			$status = 'resolved';
		} elseif ( 'approve' === $action ) {
			wp_set_comment_status( $row->comment_id, 'approve' );
			$status = 'dismissed';
		}
		$wpdb->update( $table, array( 'status' => $status ), array( 'comment_id' => $row->comment_id, 'status' => 'open' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
		do_action( 'lkdp_report_handled', (int) $row->comment_id, $action, get_current_user_id() );
		return array( 'ok' => true );
	}

	/**
	 * The Community screen.
	 */
	public static function screen() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			return;
		}
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab choice.
		$tabs = array(
			'overview' => __( 'Overview', 'lekhana-discussion-pro' ),
			'members'  => __( 'Members', 'lekhana-discussion-pro' ),
			'reports'  => __( 'Reports', 'lekhana-discussion-pro' ),
			'blocks'   => __( 'Blocks', 'lekhana-discussion-pro' ),
		);
		if ( current_user_can( 'manage_options' ) ) {
			$tabs['settings'] = __( 'Points & badges', 'lekhana-discussion-pro' );
		}
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'overview';
		echo '<div class="wrap lekhana-wrap lkdp-admin">';
		Lekhana_Admin::header( __( 'Community', 'lekhana-discussion-pro' ), __( 'Points, badges and levels for your commenters, and what readers report.', 'lekhana-discussion-pro' ) );
		echo '<nav class="lekhana-tabs">';
		foreach ( $tabs as $k => $label ) {
			echo '<a href="' . esc_url( add_query_arg( array( 'page' => 'lekhana-community', 'tab' => $k ), admin_url( 'admin.php' ) ) ) . '" class="' . ( $k === $tab ? 'is-active' : '' ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		call_user_func( array( __CLASS__, 'tab_' . $tab ) );
		echo '</div>';
	}

	/**
	 * Overview tab.
	 */
	private static function tab_overview() {
		global $wpdb;
		$table   = self::table();
		$since   = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$pts     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(points),0) FROM {$table} WHERE created >= %s", $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$members = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_key) FROM {$table} WHERE created >= %s", $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$rt      = LKDP_Install::table( 'reports' );
		$open    = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT comment_id) FROM {$rt} WHERE status = 'open'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$vt      = LKDP_Install::table( 'votes' );
		$votes   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$vt} WHERE created >= %s", $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		?>
		<div class="lekhana-grid lekhana-grid--4" style="margin-bottom:16px">
			<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Points given', 'lekhana-discussion-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( $pts ) ); ?></div><div class="lekhana-stat__note"><?php esc_html_e( 'last 30 days', 'lekhana-discussion-pro' ); ?></div></div>
			<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Active members', 'lekhana-discussion-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( $members ) ); ?></div><div class="lekhana-stat__note"><?php esc_html_e( 'earned points in 30 days', 'lekhana-discussion-pro' ); ?></div></div>
			<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Votes and reactions', 'lekhana-discussion-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( $votes ) ); ?></div><div class="lekhana-stat__note"><?php esc_html_e( 'last 30 days', 'lekhana-discussion-pro' ); ?></div></div>
			<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Reported comments', 'lekhana-discussion-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( $open ) ); ?></div><div class="lekhana-stat__note"><a href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-community&tab=reports' ) ); ?>"><?php esc_html_e( 'Review reports', 'lekhana-discussion-pro' ); ?></a></div></div>
		</div>
		<div class="lekhana-grid lekhana-grid--2 lkdp-admin-boxes">
			<div class="lekhana-card"><?php echo self::sc_leaderboard( array( 'title' => __( 'Leaderboard (30 days)', 'lekhana-discussion-pro' ), 'count' => 10 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?></div>
			<div class="lekhana-card"><?php echo self::sc_trending( array( 'days' => 7, 'count' => 10 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?></div>
			<div class="lekhana-card"><?php echo self::sc_liked( array( 'count' => 5 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?></div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Show it on your site', 'lekhana-discussion-pro' ); ?></h2>
				<p><?php esc_html_e( 'Add the "Community (Lekhana)" block to any page or widget area, or use a shortcode:', 'lekhana-discussion-pro' ); ?></p>
				<p><code>[lkdp_leaderboard period="month" count="10"]</code><br /><code>[lkdp_top_commenters count="10"]</code><br /><code>[lkdp_most_liked count="5"]</code><br /><code>[lkdp_trending days="7" count="5"]</code></p>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<hr />
					<h2><?php esc_html_e( 'Recalculate points', 'lekhana-discussion-pro' ); ?></h2>
					<p class="lekhana-help"><?php esc_html_e( 'Gives points for comments written before Discussion Pro was installed, or after you change the point values.', 'lekhana-discussion-pro' ); ?></p>
					<p class="lekhana-row"><button type="button" class="button" id="lkdp-recount"><?php esc_html_e( 'Recalculate now', 'lekhana-discussion-pro' ); ?></button> <span id="lkdp-recount-status" class="lekhana-muted" role="status"></span></p>
					<div class="lekhana-bar" id="lkdp-recount-bar" hidden><span style="width:0"></span></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Members tab.
	 */
	private static function tab_members() {
		$rows = self::leaderboard( 'all', 50 );
		?>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table">
				<thead><tr><th>#</th><th><?php esc_html_e( 'Member', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Level', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Points', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Comments', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Likes', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Featured', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Badges', 'lekhana-discussion-pro' ); ?></th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="8" class="lekhana-empty"><?php esc_html_e( 'No points yet. Use "Recalculate now" on the Overview tab to count existing comments.', 'lekhana-discussion-pro' ); ?></td></tr>
				<?php endif; ?>
				<?php
				$all = self::badges_for( wp_list_pluck( $rows, 'key' ), true );
				foreach ( $rows as $i => $r ) :
					$s = isset( $all[ $r['key'] ] ) ? $all[ $r['key'] ] : array();
					?>
					<tr>
						<td><?php echo (int) ( $i + 1 ); ?></td>
						<td><span class="lekhana-row"><img src="<?php echo esc_url( $r['avatar'] ); ?>" alt="" width="28" height="28" style="border-radius:50%" /> <a href="<?php echo esc_url( $r['url'] ); ?>" target="_blank"><?php echo esc_html( $r['name'] ); ?></a></span></td>
						<td><?php echo ! empty( $s['level'] ) ? '<span class="lekhana-badge lekhana-badge--brand">' . esc_html( $s['level']['label'] ) . '</span>' : ''; ?></td>
						<td><strong><?php echo esc_html( number_format_i18n( $r['points'] ) ); ?></strong></td>
						<td><?php echo esc_html( number_format_i18n( isset( $s['comments'] ) ? $s['comments'] : 0 ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( isset( $s['likes'] ) ? $s['likes'] : 0 ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( isset( $s['featured'] ) ? $s['featured'] : 0 ) ); ?></td>
						<td>
							<?php
							foreach ( isset( $s['badges'] ) ? $s['badges'] : array() as $b ) {
								echo '<span class="lekhana-badge" title="' . esc_attr( $b['desc'] ) . '">' . esc_html( $b['icon'] . ' ' . $b['label'] ) . '</span> ';
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'Give or take points', 'lekhana-discussion-pro' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lekhana-row">
				<?php wp_nonce_field( 'lkdp_community' ); ?>
				<input type="hidden" name="action" value="lkdp_community" /><input type="hidden" name="what" value="manual" />
				<label class="screen-reader-text" for="lkdp-man-key"><?php esc_html_e( 'Member', 'lekhana-discussion-pro' ); ?></label>
				<select id="lkdp-man-key" name="key">
					<?php foreach ( $rows as $r ) : ?>
						<option value="<?php echo esc_attr( $r['key'] ); ?>"><?php echo esc_html( $r['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<label class="screen-reader-text" for="lkdp-man-pts"><?php esc_html_e( 'Points', 'lekhana-discussion-pro' ); ?></label>
				<input id="lkdp-man-pts" type="number" name="points" value="10" class="small-text" />
				<button class="button" <?php disabled( ! $rows ); ?>><?php esc_html_e( 'Apply', 'lekhana-discussion-pro' ); ?></button>
				<span class="lekhana-help"><?php esc_html_e( 'Use a negative number to take points away.', 'lekhana-discussion-pro' ); ?></span>
			</form>
		</div>
		<?php
	}

	/**
	 * Reports tab.
	 */
	private static function tab_reports() {
		global $wpdb;
		$table   = LKDP_Install::table( 'reports' );
		$rows    = $wpdb->get_results( "SELECT MIN(id) AS id, comment_id, COUNT(*) AS n, GROUP_CONCAT(DISTINCT reason) AS reasons, MAX(created) AS last FROM {$table} WHERE status = 'open' GROUP BY comment_id ORDER BY n DESC, last DESC LIMIT 100" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$reasons = LKDP_Discussion::report_reasons();
		?>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table" id="lkdp-reports">
				<thead><tr><th><?php esc_html_e( 'Comment', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Why', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Reports', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Status', 'lekhana-discussion-pro' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="5" class="lekhana-empty"><?php esc_html_e( 'Nothing reported. Nice and calm.', 'lekhana-discussion-pro' ); ?></td></tr>
				<?php endif; ?>
				<?php
				foreach ( $rows as $r ) :
					$c = get_comment( $r->comment_id );
					if ( ! $c ) {
						continue;
					}
					$notes = $wpdb->get_col( $wpdb->prepare( "SELECT note FROM {$table} WHERE comment_id = %d AND status = 'open' AND note <> '' LIMIT 5", $r->comment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
					$why   = array();
					foreach ( explode( ',', (string) $r->reasons ) as $k ) {
						$why[] = isset( $reasons[ $k ] ) ? $reasons[ $k ] : $k;
					}
					$st = wp_get_comment_status( $c );
					?>
					<tr data-report="<?php echo (int) $r->id; ?>">
						<td style="max-width:460px"><strong><?php echo esc_html( $c->comment_author ); ?></strong> · <a href="<?php echo esc_url( get_comment_link( $c ) ); ?>" target="_blank"><?php echo esc_html( get_the_title( $c->comment_post_ID ) ); ?></a><br /><span class="lekhana-muted"><?php echo esc_html( wp_html_excerpt( wp_strip_all_tags( $c->comment_content ), 200, '…' ) ); ?></span>
							<?php foreach ( $notes as $n ) : ?>
								<br /><em>“<?php echo esc_html( $n ); ?>”</em>
							<?php endforeach; ?>
						</td>
						<td><?php echo esc_html( implode( ', ', $why ) ); ?></td>
						<td><span class="lekhana-badge lekhana-badge--<?php echo $r->n > 2 ? 'bad' : 'warn'; ?>"><?php echo (int) $r->n; ?></span></td>
						<td><?php echo esc_html( 'approved' === $st ? __( 'Visible', 'lekhana-discussion-pro' ) : ( 'unapproved' === $st ? __( 'Hidden, waiting for review', 'lekhana-discussion-pro' ) : $st ) ); ?></td>
						<td class="lekhana-row">
							<button type="button" class="button button-small" data-act="dismiss"><?php esc_html_e( 'Keep it', 'lekhana-discussion-pro' ); ?></button>
							<?php if ( 'approved' !== $st ) : ?>
								<button type="button" class="button button-small" data-act="approve"><?php esc_html_e( 'Approve', 'lekhana-discussion-pro' ); ?></button>
							<?php else : ?>
								<button type="button" class="button button-small" data-act="hold"><?php esc_html_e( 'Hide', 'lekhana-discussion-pro' ); ?></button>
							<?php endif; ?>
							<button type="button" class="button button-small" data-act="trash"><?php esc_html_e( 'Trash', 'lekhana-discussion-pro' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Blocks tab: who readers hide most often (a hint for moderators).
	 */
	private static function tab_blocks() {
		global $wpdb;
		$table = LKDP_Install::table( 'blocks' );
		$rows  = $wpdb->get_results( "SELECT blocked_key, COUNT(*) AS n, MAX(created) AS last FROM {$table} GROUP BY blocked_key ORDER BY n DESC LIMIT 50" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		?>
		<p class="lekhana-help"><?php esc_html_e( 'Readers can hide someone\'s comments just for themselves. When many readers hide the same person, it may be worth a look.', 'lekhana-discussion-pro' ); ?></p>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table">
				<thead><tr><th><?php esc_html_e( 'Person', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Hidden by', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Last time', 'lekhana-discussion-pro' ); ?></th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="3" class="lekhana-empty"><?php esc_html_e( 'Nobody has been blocked.', 'lekhana-discussion-pro' ); ?></td></tr>
				<?php endif; ?>
				<?php
				foreach ( $rows as $r ) :
					$p = self::person( $r->blocked_key );
					?>
					<tr><td><a href="<?php echo esc_url( $p['url'] ); ?>" target="_blank"><?php echo esc_html( $p['name'] ); ?></a></td><td>
					<?php
					/* translators: %s: number of readers. */
					echo esc_html( sprintf( _n( '%s reader', '%s readers', (int) $r->n, 'lekhana-discussion-pro' ), number_format_i18n( (int) $r->n ) ) );
					?>
					</td><td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $r->last . ' UTC' ) ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Settings tab.
	 */
	private static function tab_settings() {
		$s      = self::settings();
		$levels = (array) $s['levels'];
		while ( count( $levels ) < 7 ) {
			$levels[] = array( '', '' );
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lkdp_community' ); ?>
			<input type="hidden" name="action" value="lkdp_community" />
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Points', 'lekhana-discussion-pro' ); ?></h2>
				<?php
				$fields = array(
					'p_comment'  => __( 'Approved comment', 'lekhana-discussion-pro' ),
					'p_first'    => __( 'Bonus for the first approved comment', 'lekhana-discussion-pro' ),
					'p_like'     => __( 'Each like or up-vote received', 'lekhana-discussion-pro' ),
					'p_featured' => __( 'Comment featured by a moderator', 'lekhana-discussion-pro' ),
				);
				foreach ( $fields as $k => $label ) :
					?>
					<div class="lekhana-field"><label class="lekhana-label" for="lkdp-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label><div><input id="lkdp-<?php echo esc_attr( $k ); ?>" type="number" min="0" name="lkdp[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $s[ $k ] ); ?>" class="small-text" /> <?php esc_html_e( 'points', 'lekhana-discussion-pro' ); ?></div></div>
				<?php endforeach; ?>
				<p class="lekhana-help"><?php esc_html_e( 'Points go away again when a comment is unapproved, marked as spam or deleted. After changing values, recalculate on the Overview tab.', 'lekhana-discussion-pro' ); ?></p>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Badges', 'lekhana-discussion-pro' ); ?></h2>
				<div class="lekhana-field"><label class="lekhana-label" for="lkdp-helpful"><?php esc_html_e( '"Helpful" after', 'lekhana-discussion-pro' ); ?></label><div><input id="lkdp-helpful" type="number" min="0" name="lkdp[helpful]" value="<?php echo esc_attr( $s['helpful'] ); ?>" class="small-text" /> <?php esc_html_e( 'likes received', 'lekhana-discussion-pro' ); ?></div></div>
				<div class="lekhana-field"><label class="lekhana-label" for="lkdp-expert"><?php esc_html_e( '"Expert" after', 'lekhana-discussion-pro' ); ?></label><div><input id="lkdp-expert" type="number" min="0" name="lkdp[expert]" value="<?php echo esc_attr( $s['expert'] ); ?>" class="small-text" /> <?php esc_html_e( 'featured comments', 'lekhana-discussion-pro' ); ?></div></div>
				<div class="lekhana-field"><span class="lekhana-label"><?php esc_html_e( 'Also', 'lekhana-discussion-pro' ); ?></span><div class="lekhana-muted"><?php esc_html_e( 'First comment, 10 / 50 / 100 comments and "Top contributor" (most points last month) are given automatically.', 'lekhana-discussion-pro' ); ?></div></div>
				<div class="lekhana-field"><span class="lekhana-label"><?php esc_html_e( 'Next to names', 'lekhana-discussion-pro' ); ?></span><div class="lekhana-checks">
					<label><input type="checkbox" name="lkdp[show_badges]" value="1" <?php checked( $s['show_badges'] ); ?> /> <?php esc_html_e( 'Show badges', 'lekhana-discussion-pro' ); ?></label>
					<label><input type="checkbox" name="lkdp[show_level]" value="1" <?php checked( $s['show_level'] ); ?> /> <?php esc_html_e( 'Show level', 'lekhana-discussion-pro' ); ?></label>
				</div></div>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Reputation levels', 'lekhana-discussion-pro' ); ?></h2>
				<p class="lekhana-help"><?php esc_html_e( 'A commenter reaches a level at this many points. Leave a name empty to remove a level.', 'lekhana-discussion-pro' ); ?></p>
				<table class="lekhana-table" style="max-width:520px"><thead><tr><th><?php esc_html_e( 'From points', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Level name', 'lekhana-discussion-pro' ); ?></th></tr></thead><tbody>
				<?php foreach ( $levels as $i => $l ) : ?>
					<tr><td><input type="number" min="0" name="lkdp[levels][<?php echo (int) $i; ?>][min]" value="<?php echo esc_attr( $l[0] ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'From points', 'lekhana-discussion-pro' ); ?>" /></td><td><input type="text" name="lkdp[levels][<?php echo (int) $i; ?>][label]" value="<?php echo esc_attr( $l[1] ); ?>" aria-label="<?php esc_attr_e( 'Level name', 'lekhana-discussion-pro' ); ?>" /></td></tr>
				<?php endforeach; ?>
				</tbody></table>
			</div>
			<p><button class="button button-primary button-large"><?php esc_html_e( 'Save', 'lekhana-discussion-pro' ); ?></button></p>
		</form>
		<?php
	}
}
