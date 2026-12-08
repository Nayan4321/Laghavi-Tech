<?php
/**
 * Discussion analytics: totals, comments over time (hand-made SVG), most discussed articles, most active
 * commenters, moderation speed, spam rate, replies per discussion, engagement by category and author,
 * growth over twelve months, with a date range picker and CSV downloads.
 *
 * Reads WordPress's own comments table, plus {prefix}lkdp_log for moderation times when the moderation
 * module keeps it. Results are cached for ten minutes per range.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Analytics.
 */
class LKDP_Analytics {

	const CACHE_GROUP = 'lkdp_analytics';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_lkdp_analytics_csv', array( __CLASS__, 'csv' ) );
		add_action( 'transition_comment_status', array( __CLASS__, 'remember_moderation' ), 5, 3 );
		add_action( 'comment_post', array( __CLASS__, 'flush' ) );
		add_action( 'wp_set_comment_status', array( __CLASS__, 'flush' ) );
	}

	/**
	 * Register the screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-discussions', __( 'Discussion analytics', 'lekhana-discussion-pro' ), __( 'Discussion analytics', 'lekhana-discussion-pro' ), 'moderate_comments', array( __CLASS__, 'page' ), 51 );
	}

	/**
	 * Assets.
	 */
	public static function assets() {
		if ( ! Lekhana_Admin::is_screen( array( 'lekhana-discussions' ) ) ) {
			return;
		}
		wp_enqueue_style( 'lkdp-analytics', LKDP_URL . 'assets/css/analytics-admin.css', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/css/analytics-admin.css' ) );
		wp_enqueue_script( 'lkdp-analytics', LKDP_URL . 'assets/js/analytics-admin.js', array(), lkdp_asset_version( 'assets/js/analytics-admin.js' ), true );
	}

	/**
	 * When a moderator first changes a held comment's status (used when the moderation log is missing).
	 *
	 * @param string     $new_status New.
	 * @param string     $old_status Old.
	 * @param WP_Comment $comment    Comment.
	 */
	public static function remember_moderation( $new_status, $old_status, $comment ) {
		if ( 'unapproved' === $old_status && $new_status !== $old_status && get_current_user_id() && ! get_comment_meta( $comment->comment_ID, '_lkdp_moderated', true ) ) {
			update_comment_meta( $comment->comment_ID, '_lkdp_moderated', time() );
		}
	}

	/**
	 * Clear cached numbers.
	 */
	public static function flush() {
		update_option( 'lkdp_analytics_rev', time(), false );
	}

	/* ------------------------------------------------------------------ *
	 * Range
	 * ------------------------------------------------------------------ */

	/**
	 * Range from the request: preset days or from/to dates (site time zone).
	 *
	 * @return array from, to (Y-m-d local), start, end (UTC datetimes), days, preset, prev_start, prev_end.
	 */
	public static function range() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$preset = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '30';
		$from   = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to     = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		// phpcs:enable
		$tz    = wp_timezone();
		$today = new DateTimeImmutable( 'today', $tz );
		if ( 'custom' === $preset && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
			$a = new DateTimeImmutable( $from, $tz );
			$b = new DateTimeImmutable( $to, $tz );
			if ( $a > $b ) {
				list( $a, $b ) = array( $b, $a );
			}
		} else {
			$preset = in_array( $preset, array( '7', '30', '90', '365' ), true ) ? $preset : '30';
			$b      = $today;
			$a      = $today->modify( '-' . ( (int) $preset - 1 ) . ' days' );
		}
		$days  = (int) $a->diff( $b )->days + 1;
		$utc   = new DateTimeZone( 'UTC' );
		$start = $a->setTime( 0, 0 )->setTimezone( $utc );
		$end   = $b->setTime( 23, 59, 59 )->setTimezone( $utc );
		return array(
			'preset'     => $preset,
			'from'       => $a->format( 'Y-m-d' ),
			'to'         => $b->format( 'Y-m-d' ),
			'days'       => $days,
			'start'      => $start->format( 'Y-m-d H:i:s' ),
			'end'        => $end->format( 'Y-m-d H:i:s' ),
			'prev_start' => $start->modify( '-' . $days . ' days' )->format( 'Y-m-d H:i:s' ),
			'prev_end'   => $start->modify( '-1 second' )->format( 'Y-m-d H:i:s' ),
		);
	}

	/* ------------------------------------------------------------------ *
	 * Numbers
	 * ------------------------------------------------------------------ */

	/**
	 * All numbers for a range (cached).
	 *
	 * @param array $r Range.
	 * @return array
	 */
	public static function data( $r ) {
		$key  = 'lkdp_an_' . md5( wp_json_encode( array( $r['start'], $r['end'], get_option( 'lkdp_analytics_rev' ), LKDP_VERSION ) ) );
		$data = get_transient( $key );
		if ( is_array( $data ) ) {
			return $data;
		}
		$data = array(
			'totals'     => self::totals( $r['start'], $r['end'] ),
			'previous'   => self::totals( $r['prev_start'], $r['prev_end'], true ),
			'series'     => self::series( $r ),
			'posts'      => self::top_posts( $r['start'], $r['end'] ),
			'people'     => self::top_people( $r['start'], $r['end'] ),
			'categories' => self::by_category( $r['start'], $r['end'] ),
			'authors'    => self::by_author( $r['start'], $r['end'] ),
			'growth'     => self::growth(),
		);
		set_transient( $key, $data, 10 * MINUTE_IN_SECONDS );
		return $data;
	}

	/**
	 * Staff user IDs (people who can moderate or write).
	 *
	 * @return int[]
	 */
	public static function staff_ids() {
		static $ids = null;
		if ( null === $ids ) {
			$ids = array_map(
				'intval',
				get_users(
					array(
						'capability' => 'edit_posts',
						'fields'     => 'ID',
						'number'     => 500,
					)
				)
			);
		}
		return $ids;
	}

	/**
	 * Totals for a period.
	 *
	 * @param string $start UTC start.
	 * @param string $end   UTC end.
	 * @param bool   $light Only the basic counts (for the comparison period).
	 * @return array
	 */
	public static function totals( $start, $end, $light = false ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT comment_approved AS s, comment_parent > 0 AS reply, COUNT(*) AS n FROM {$wpdb->comments} WHERE comment_date_gmt BETWEEN %s AND %s AND comment_type IN ('', 'comment') GROUP BY comment_approved, comment_parent > 0", $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$t    = array(
			'received' => 0,
			'approved' => 0,
			'pending'  => 0,
			'spam'     => 0,
			'trash'    => 0,
			'top'      => 0,
			'replies'  => 0,
		);
		foreach ( (array) $rows as $row ) {
			$n              = (int) $row->n;
			$t['received'] += $n;
			if ( '1' === (string) $row->s ) {
				$t['approved'] += $n;
				$t[ $row->reply ? 'replies' : 'top' ] += $n;
			} elseif ( '0' === (string) $row->s ) {
				$t['pending'] += $n;
			} elseif ( 'spam' === $row->s ) {
				$t['spam'] += $n;
			} elseif ( 'trash' === $row->s || 'post-trashed' === $row->s ) {
				$t['trash'] += $n;
			}
		}
		$t['active'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT comment_post_ID) FROM {$wpdb->comments} WHERE comment_date_gmt BETWEEN %s AND %s AND comment_approved = '1' AND comment_type IN ('', 'comment')", $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$t['people'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT comment_author_email) FROM {$wpdb->comments} WHERE comment_date_gmt BETWEEN %s AND %s AND comment_approved = '1' AND comment_type IN ('', 'comment')", $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$t['spam_rate'] = $t['received'] ? round( 100 * $t['spam'] / $t['received'], 1 ) : 0;
		$t['per_disc']  = $t['top'] ? round( $t['replies'] / $t['top'], 2 ) : 0;
		if ( $light ) {
			return $t;
		}
		// Threads started in the period that got at least one approved reply (from anyone / from the team).
		$answered       = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(DISTINCT p.comment_ID) AS any_reply FROM {$wpdb->comments} p INNER JOIN {$wpdb->comments} r ON r.comment_parent = p.comment_ID AND r.comment_approved = '1' WHERE p.comment_parent = 0 AND p.comment_approved = '1' AND p.comment_type IN ('', 'comment') AND p.comment_date_gmt BETWEEN %s AND %s", $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$staff          = self::staff_ids();
		$staff_replied  = 0;
		if ( $staff ) {
			$in            = implode( ',', array_map( 'intval', $staff ) );
			$staff_replied = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT p.comment_ID) FROM {$wpdb->comments} p INNER JOIN {$wpdb->comments} r ON r.comment_parent = p.comment_ID AND r.comment_approved = '1' AND r.user_id IN ({$in}) WHERE p.comment_parent = 0 AND p.comment_approved = '1' AND p.comment_type IN ('', 'comment') AND p.comment_date_gmt BETWEEN %s AND %s", $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Integer list; aggregates, cached by the caller.
		}
		$t['reply_rate']      = $t['top'] ? round( 100 * (int) $answered->any_reply / $t['top'], 1 ) : 0;
		$t['team_reply_rate'] = $t['top'] ? round( 100 * $staff_replied / $t['top'], 1 ) : 0;
		$t['mod_time']        = self::moderation_time( $start, $end );
		$t['pending_now']     = (int) wp_count_comments()->moderated;
		$t['pending_old']     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = '0' AND comment_type IN ('', 'comment') AND comment_date_gmt < %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		return $t;
	}

	/**
	 * Average and median time from a held comment's arrival to a moderator's first decision.
	 *
	 * @param string $start UTC start.
	 * @param string $end   UTC end.
	 * @return array avg, median (seconds), count, source.
	 */
	public static function moderation_time( $start, $end ) {
		global $wpdb;
		$secs    = array();
		$source  = 'log';
		$log     = $wpdb->prefix . 'lkdp_log';
		$has_log = $log === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $log ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One check per request.
		if ( $has_log ) {
			// Comments held at submission, and the first status change or team reply made by a person.
			$secs = $wpdb->get_col( $wpdb->prepare( "SELECT TIMESTAMPDIFF(SECOND, c.comment_date_gmt, MIN(l.created)) FROM %i s INNER JOIN {$wpdb->comments} c ON c.comment_ID = s.comment_id INNER JOIN %i l ON l.comment_id = s.comment_id AND l.action IN ('status', 'replied') AND l.user_id > 0 WHERE s.action = 'submitted' AND s.details LIKE %s AND c.comment_date_gmt BETWEEN %s AND %s GROUP BY c.comment_ID", $log, $log, '%"status":"0"%', $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		}
		if ( ! $secs ) {
			$source = 'meta';
			$secs   = $wpdb->get_col( $wpdb->prepare( "SELECT CAST(m.meta_value AS SIGNED) - UNIX_TIMESTAMP(c.comment_date_gmt) FROM {$wpdb->commentmeta} m INNER JOIN {$wpdb->comments} c ON c.comment_ID = m.comment_id WHERE m.meta_key = '_lkdp_moderated' AND c.comment_date_gmt BETWEEN %s AND %s", $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Aggregates, cached by the caller.
		}
		$secs = array_values( array_filter( array_map( 'intval', (array) $secs ), static function ( $s ) {
			return $s >= 0;
		} ) );
		if ( ! $secs ) {
			return array(
				'avg'    => null,
				'median' => null,
				'count'  => 0,
				'source' => $source,
			);
		}
		sort( $secs );
		$n = count( $secs );
		return array(
			'avg'    => (int) round( array_sum( $secs ) / $n ),
			'median' => $n % 2 ? $secs[ (int) floor( $n / 2 ) ] : (int) round( ( $secs[ $n / 2 - 1 ] + $secs[ $n / 2 ] ) / 2 ),
			'count'  => $n,
			'source' => $source,
		);
	}

	/**
	 * Comments over time, bucketed by day, week or month depending on the range length.
	 *
	 * @param array $r Range.
	 * @return array unit, points [label, start, approved, held, spam].
	 */
	public static function series( $r ) {
		global $wpdb;
		$unit   = $r['days'] <= 62 ? 'day' : ( $r['days'] <= 370 ? 'week' : 'month' );
		$tz     = wp_timezone();
		$offset = ( new DateTimeImmutable( 'now', $tz ) )->getOffset();
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(DATE_ADD(comment_date_gmt, INTERVAL %d SECOND)) AS d, comment_approved AS s, COUNT(*) AS n FROM {$wpdb->comments} WHERE comment_date_gmt BETWEEN %s AND %s AND comment_type IN ('', 'comment') GROUP BY d, comment_approved", $offset, $r['start'], $r['end'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$points = array();
		$cursor = new DateTimeImmutable( $r['from'], $tz );
		$last   = new DateTimeImmutable( $r['to'], $tz );
		while ( $cursor <= $last ) {
			$key = self::bucket( $cursor, $unit );
			if ( ! isset( $points[ $key ] ) ) {
				$points[ $key ] = array(
					'label'    => self::bucket_label( $cursor, $unit ),
					'start'    => $key,
					'approved' => 0,
					'held'     => 0,
					'spam'     => 0,
				);
			}
			$cursor = $cursor->modify( '+1 day' );
		}
		foreach ( (array) $rows as $row ) {
			$key = self::bucket( new DateTimeImmutable( $row->d, $tz ), $unit );
			if ( ! isset( $points[ $key ] ) ) {
				continue;
			}
			if ( '1' === (string) $row->s ) {
				$points[ $key ]['approved'] += (int) $row->n;
			} elseif ( 'spam' === $row->s ) {
				$points[ $key ]['spam'] += (int) $row->n;
			} else {
				$points[ $key ]['held'] += (int) $row->n;
			}
		}
		return array(
			'unit'   => $unit,
			'points' => array_values( $points ),
		);
	}

	/**
	 * Bucket key of a date.
	 *
	 * @param DateTimeImmutable $d    Date.
	 * @param string            $unit day, week, month.
	 * @return string
	 */
	private static function bucket( $d, $unit ) {
		if ( 'month' === $unit ) {
			return $d->format( 'Y-m' );
		}
		if ( 'week' === $unit ) {
			$start_of_week = (int) get_option( 'start_of_week', 1 );
			$back          = ( (int) $d->format( 'w' ) - $start_of_week + 7 ) % 7;
			return $d->modify( '-' . $back . ' days' )->format( 'Y-m-d' );
		}
		return $d->format( 'Y-m-d' );
	}

	/**
	 * Readable bucket label.
	 *
	 * @param DateTimeImmutable $d    Date.
	 * @param string            $unit Unit.
	 * @return string
	 */
	private static function bucket_label( $d, $unit ) {
		if ( 'month' === $unit ) {
			return wp_date( 'M Y', $d->getTimestamp() );
		}
		if ( 'week' === $unit ) {
			$key = self::bucket( $d, 'week' );
			/* translators: %s: date the week starts. */
			return sprintf( __( 'Week of %s', 'lekhana-discussion-pro' ), wp_date( 'j M', ( new DateTimeImmutable( $key, wp_timezone() ) )->getTimestamp() ) );
		}
		return wp_date( 'j M', $d->getTimestamp() );
	}

	/**
	 * Most discussed articles in the period.
	 *
	 * @param string $start UTC start.
	 * @param string $end   UTC end.
	 * @param int    $limit Rows.
	 * @return array
	 */
	public static function top_posts( $start, $end, $limit = 10 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT comment_post_ID AS id, COUNT(*) AS n, SUM(comment_parent > 0) AS replies, COUNT(DISTINCT comment_author_email) AS people, MAX(comment_date_gmt) AS last FROM {$wpdb->comments} WHERE comment_date_gmt BETWEEN %s AND %s AND comment_approved = '1' AND comment_type IN ('', 'comment') GROUP BY comment_post_ID ORDER BY n DESC LIMIT %d", $start, $end, $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$post = get_post( (int) $row->id );
			if ( ! $post ) {
				continue;
			}
			$views = ( class_exists( 'Lekhana_Cards' ) && method_exists( 'Lekhana_Cards', 'views' ) ) ? (int) Lekhana_Cards::views( $post ) : 0;
			$out[] = array(
				'id'       => (int) $row->id,
				'title'    => get_the_title( $post ),
				'link'     => get_permalink( $post ),
				'edit'     => get_edit_post_link( $post, 'raw' ),
				'comments' => (int) $row->n,
				'replies'  => (int) $row->replies,
				'people'   => (int) $row->people,
				'total'    => (int) $post->comment_count,
				'last'     => $row->last,
				'views'    => $views,
				'per_1k'   => $views ? round( 1000 * (int) $post->comment_count / $views, 1 ) : null,
			);
		}
		return $out;
	}

	/**
	 * Most active commenters in the period.
	 *
	 * @param string $start UTC start.
	 * @param string $end   UTC end.
	 * @param int    $limit Rows.
	 * @return array
	 */
	public static function top_people( $start, $end, $limit = 10 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT LOWER(comment_author_email) AS email, MAX(comment_author) AS name, MAX(user_id) AS uid, COUNT(*) AS n, SUM(comment_approved = '1') AS approved, SUM(comment_parent > 0) AS replies, COUNT(DISTINCT comment_post_ID) AS posts, MAX(comment_date_gmt) AS last FROM {$wpdb->comments} WHERE comment_date_gmt BETWEEN %s AND %s AND comment_approved IN ('0', '1') AND comment_type IN ('', 'comment') AND comment_author_email <> '' GROUP BY LOWER(comment_author_email) ORDER BY approved DESC, n DESC LIMIT %d", $start, $end, $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[] = array(
				'email'    => $row->email,
				'name'     => $row->name,
				'user'     => (int) $row->uid,
				'staff'    => in_array( (int) $row->uid, self::staff_ids(), true ),
				'comments' => (int) $row->n,
				'approved' => (int) $row->approved,
				'replies'  => (int) $row->replies,
				'posts'    => (int) $row->posts,
				'last'     => $row->last,
			);
		}
		return $out;
	}

	/**
	 * Engagement by category.
	 *
	 * @param string $start UTC start.
	 * @param string $end   UTC end.
	 * @return array
	 */
	public static function by_category( $start, $end ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT tt.term_id, COUNT(c.comment_ID) AS n, COUNT(DISTINCT c.comment_post_ID) AS posts, SUM(c.comment_parent > 0) AS replies FROM {$wpdb->comments} c INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = c.comment_post_ID INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'category' WHERE c.comment_date_gmt BETWEEN %s AND %s AND c.comment_approved = '1' AND c.comment_type IN ('', 'comment') GROUP BY tt.term_id ORDER BY n DESC LIMIT 15", $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$term = get_term( (int) $row->term_id, 'category' );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			$out[] = array(
				'id'       => (int) $term->term_id,
				'name'     => $term->name,
				'link'     => get_term_link( $term ),
				'comments' => (int) $row->n,
				'posts'    => (int) $row->posts,
				'replies'  => (int) $row->replies,
				'per_post' => $row->posts ? round( $row->n / $row->posts, 1 ) : 0,
			);
		}
		return $out;
	}

	/**
	 * Engagement by article author.
	 *
	 * @param string $start UTC start.
	 * @param string $end   UTC end.
	 * @return array
	 */
	public static function by_author( $start, $end ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.post_author AS uid, COUNT(c.comment_ID) AS n, COUNT(DISTINCT c.comment_post_ID) AS posts, SUM(c.user_id = p.post_author) AS own FROM {$wpdb->comments} c INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID WHERE c.comment_date_gmt BETWEEN %s AND %s AND c.comment_approved = '1' AND c.comment_type IN ('', 'comment') GROUP BY p.post_author ORDER BY n DESC LIMIT 15", $start, $end ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$u     = get_userdata( (int) $row->uid );
			$out[] = array(
				'id'       => (int) $row->uid,
				'name'     => $u ? $u->display_name : __( 'Unknown', 'lekhana-discussion-pro' ),
				'comments' => (int) $row->n,
				'posts'    => (int) $row->posts,
				'own'      => (int) $row->own,
				'readers'  => (int) $row->n - (int) $row->own,
			);
		}
		return $out;
	}

	/**
	 * Last twelve months: approved comments, new commenters, active discussions.
	 *
	 * @return array
	 */
	public static function growth() {
		global $wpdb;
		$tz     = wp_timezone();
		$first  = ( new DateTimeImmutable( 'first day of this month', $tz ) )->setTime( 0, 0 )->modify( '-11 months' );
		$start  = $first->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		$offset = $first->getOffset();
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT DATE_FORMAT(DATE_ADD(comment_date_gmt, INTERVAL %d SECOND), '%%Y-%%m') AS m, COUNT(*) AS n, COUNT(DISTINCT comment_post_ID) AS posts FROM {$wpdb->comments} WHERE comment_date_gmt >= %s AND comment_approved = '1' AND comment_type IN ('', 'comment') GROUP BY m", $offset, $start ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$fresh  = $wpdb->get_results( $wpdb->prepare( "SELECT DATE_FORMAT(DATE_ADD(f, INTERVAL %d SECOND), '%%Y-%%m') AS m, COUNT(*) AS n FROM (SELECT MIN(comment_date_gmt) AS f FROM {$wpdb->comments} WHERE comment_approved = '1' AND comment_type IN ('', 'comment') AND comment_author_email <> '' GROUP BY LOWER(comment_author_email)) x WHERE f >= %s GROUP BY m", $offset, $start ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregates, cached by the caller.
		$by     = array();
		foreach ( (array) $rows as $row ) {
			$by[ $row->m ] = array( (int) $row->n, (int) $row->posts );
		}
		$new = array();
		foreach ( (array) $fresh as $row ) {
			$new[ $row->m ] = (int) $row->n;
		}
		$out  = array();
		$prev = null;
		for ( $i = 0; $i < 12; $i++ ) {
			$m     = $first->modify( '+' . $i . ' months' );
			$key   = $m->format( 'Y-m' );
			$n     = isset( $by[ $key ] ) ? $by[ $key ][0] : 0;
			$out[] = array(
				'month'    => $key,
				'label'    => wp_date( 'M Y', $m->getTimestamp() ),
				'comments' => $n,
				'active'   => isset( $by[ $key ] ) ? $by[ $key ][1] : 0,
				'new'      => isset( $new[ $key ] ) ? $new[ $key ] : 0,
				'change'   => ( null !== $prev && $prev > 0 ) ? round( 100 * ( $n - $prev ) / $prev ) : null,
			);
			$prev  = $n;
		}
		return $out;
	}

	/* ------------------------------------------------------------------ *
	 * Screen
	 * ------------------------------------------------------------------ */

	/**
	 * Human duration.
	 *
	 * @param int|null $secs Seconds.
	 * @return string
	 */
	public static function duration( $secs ) {
		if ( null === $secs ) {
			return '–';
		}
		if ( $secs < HOUR_IN_SECONDS ) {
			/* translators: %s: minutes. */
			return sprintf( __( '%s min', 'lekhana-discussion-pro' ), number_format_i18n( max( 1, round( $secs / 60 ) ) ) );
		}
		if ( $secs < 2 * DAY_IN_SECONDS ) {
			/* translators: %s: hours. */
			return sprintf( __( '%s h', 'lekhana-discussion-pro' ), number_format_i18n( $secs / HOUR_IN_SECONDS, 1 ) );
		}
		/* translators: %s: days. */
		return sprintf( __( '%s days', 'lekhana-discussion-pro' ), number_format_i18n( $secs / DAY_IN_SECONDS, 1 ) );
	}

	/**
	 * Change against the previous period.
	 *
	 * @param int|float $now  This period.
	 * @param int|float $then Previous period.
	 * @return string HTML.
	 */
	private static function delta( $now, $then ) {
		if ( ! $then ) {
			return $now ? '<span class="lkdp-an__delta">' . esc_html__( 'new this period', 'lekhana-discussion-pro' ) . '</span>' : '';
		}
		$pct   = round( 100 * ( $now - $then ) / $then );
		$class = $pct > 0 ? 'is-up' : ( $pct < 0 ? 'is-down' : '' );
		$arrow = $pct > 0 ? '▲' : ( $pct < 0 ? '▼' : '' );
		/* translators: 1: arrow, 2: percent change. */
		return '<span class="lkdp-an__delta ' . esc_attr( $class ) . '"><span aria-hidden="true">' . esc_html( $arrow ) . '</span> ' . esc_html( sprintf( __( '%1$s%2$s%% vs previous period', 'lekhana-discussion-pro' ), $pct > 0 ? '+' : '', number_format_i18n( $pct ) ) ) . '</span>';
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			return;
		}
		$r    = self::range();
		$d    = self::data( $r );
		$t    = $d['totals'];
		$p    = $d['previous'];
		$base = admin_url( 'admin.php?page=lekhana-discussions' );
		$csv  = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'lkdp_analytics_csv',
					'range'  => $r['preset'],
					'from'   => $r['from'],
					'to'     => $r['to'],
				),
				admin_url( 'admin-post.php' )
			),
			'lkdp_analytics_csv'
		);
		$actions = '<a class="button" href="' . esc_url( $csv ) . '">' . esc_html__( 'Download CSV', 'lekhana-discussion-pro' ) . '</a>';
		?>
		<div class="wrap lekhana-wrap lkdp-an">
			<?php Lekhana_Admin::header( __( 'Discussion analytics', 'lekhana-discussion-pro' ), __( 'How people talk on your site: volume, replies, moderation speed and where discussions happen.', 'lekhana-discussion-pro' ), $actions ); ?>

			<form method="get" class="lekhana-toolbar lkdp-an__range" aria-label="<?php esc_attr_e( 'Date range', 'lekhana-discussion-pro' ); ?>">
				<input type="hidden" name="page" value="lekhana-discussions" />
				<div class="lkdp-an__presets" role="group" aria-label="<?php esc_attr_e( 'Quick ranges', 'lekhana-discussion-pro' ); ?>">
					<?php
					foreach ( array(
						'7'   => __( '7 days', 'lekhana-discussion-pro' ),
						'30'  => __( '30 days', 'lekhana-discussion-pro' ),
						'90'  => __( '90 days', 'lekhana-discussion-pro' ),
						'365' => __( '12 months', 'lekhana-discussion-pro' ),
					) as $k => $label ) :
						?>
						<a class="button <?php echo $r['preset'] === (string) $k ? 'button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'range', $k, $base ) ); ?>" <?php echo $r['preset'] === (string) $k ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</div>
				<input type="hidden" name="range" value="custom" />
				<label for="lkdp-an-from" class="screen-reader-text"><?php esc_html_e( 'From', 'lekhana-discussion-pro' ); ?></label>
				<input id="lkdp-an-from" type="date" name="from" value="<?php echo esc_attr( $r['from'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" />
				<span aria-hidden="true">–</span>
				<label for="lkdp-an-to" class="screen-reader-text"><?php esc_html_e( 'To', 'lekhana-discussion-pro' ); ?></label>
				<input id="lkdp-an-to" type="date" name="to" value="<?php echo esc_attr( $r['to'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" />
				<button type="submit" class="button"><?php esc_html_e( 'Show', 'lekhana-discussion-pro' ); ?></button>
				<span class="lekhana-muted">
					<?php
					/* translators: 1: start date, 2: end date, 3: number of days. */
					echo esc_html( sprintf( __( '%1$s – %2$s (%3$s days)', 'lekhana-discussion-pro' ), wp_date( get_option( 'date_format' ), strtotime( $r['from'] . ' 12:00' ) ), wp_date( get_option( 'date_format' ), strtotime( $r['to'] . ' 12:00' ) ), number_format_i18n( $r['days'] ) ) );
					?>
				</span>
			</form>

			<div class="lekhana-grid lekhana-grid--4">
				<?php
				self::stat( __( 'Comments received', 'lekhana-discussion-pro' ), number_format_i18n( $t['received'] ), self::delta( $t['received'], $p['received'] ) );
				self::stat( __( 'Approved', 'lekhana-discussion-pro' ), number_format_i18n( $t['approved'] ), self::delta( $t['approved'], $p['approved'] ) );
				self::stat( __( 'Active discussions', 'lekhana-discussion-pro' ), number_format_i18n( $t['active'] ), esc_html__( 'Articles with new approved comments', 'lekhana-discussion-pro' ) );
				/* translators: %s: percent. */
				self::stat( __( 'Reply rate', 'lekhana-discussion-pro' ), number_format_i18n( $t['reply_rate'], 1 ) . '%', esc_html( sprintf( __( 'Your team replied to %s%% of new threads', 'lekhana-discussion-pro' ), number_format_i18n( $t['team_reply_rate'], 1 ) ) ) );
				self::stat( __( 'Average moderation time', 'lekhana-discussion-pro' ), self::duration( $t['mod_time']['avg'] ), $t['mod_time']['count'] ? esc_html( sprintf( /* translators: 1: median time, 2: number of comments. */ __( 'Median %1$s over %2$s held comments', 'lekhana-discussion-pro' ), self::duration( $t['mod_time']['median'] ), number_format_i18n( $t['mod_time']['count'] ) ) ) : esc_html__( 'No held comments were reviewed in this period', 'lekhana-discussion-pro' ) );
				self::stat( __( 'Waiting for review', 'lekhana-discussion-pro' ), number_format_i18n( $t['pending_now'] ), $t['pending_old'] ? esc_html( sprintf( /* translators: %s: number. */ __( '%s waiting more than a day', 'lekhana-discussion-pro' ), number_format_i18n( $t['pending_old'] ) ) ) : esc_html__( 'Nothing older than a day', 'lekhana-discussion-pro' ) );
				/* translators: %s: number of spam comments. */
				self::stat( __( 'Spam caught', 'lekhana-discussion-pro' ), number_format_i18n( $t['spam_rate'], 1 ) . '%', esc_html( sprintf( __( '%s comments marked as spam', 'lekhana-discussion-pro' ), number_format_i18n( $t['spam'] ) ) ) );
				/* translators: 1: number of replies, 2: number of threads. */
				self::stat( __( 'Replies per discussion', 'lekhana-discussion-pro' ), number_format_i18n( $t['per_disc'], 2 ), esc_html( sprintf( __( '%1$s replies to %2$s new threads', 'lekhana-discussion-pro' ), number_format_i18n( $t['replies'] ), number_format_i18n( $t['top'] ) ) ) );
				?>
			</div>

			<div class="lekhana-card">
				<h2 id="lkdp-an-time"><?php esc_html_e( 'Comments over time', 'lekhana-discussion-pro' ); ?></h2>
				<?php self::time_chart( $d['series'] ); ?>
			</div>

			<div class="lekhana-grid lekhana-grid--2">
				<div class="lekhana-card lekhana-card--flush">
					<h2 class="lkdp-an__h"><?php esc_html_e( 'Most discussed articles', 'lekhana-discussion-pro' ); ?></h2>
					<?php self::table_posts( $d['posts'] ); ?>
				</div>
				<div class="lekhana-card lekhana-card--flush">
					<h2 class="lkdp-an__h"><?php esc_html_e( 'Most active commenters', 'lekhana-discussion-pro' ); ?></h2>
					<?php self::table_people( $d['people'] ); ?>
				</div>
			</div>

			<div class="lekhana-grid lekhana-grid--2">
				<div class="lekhana-card">
					<h2><?php esc_html_e( 'Engagement by category', 'lekhana-discussion-pro' ); ?></h2>
					<?php
					self::bars(
						$d['categories'],
						'comments',
						static function ( $row ) {
							/* translators: 1: comments, 2: articles, 3: comments per article. */
							return sprintf( __( '%1$s comments on %2$s articles · %3$s per article', 'lekhana-discussion-pro' ), number_format_i18n( $row['comments'] ), number_format_i18n( $row['posts'] ), number_format_i18n( $row['per_post'], 1 ) );
						},
						__( 'No comments on categorised articles in this period.', 'lekhana-discussion-pro' )
					);
					?>
				</div>
				<div class="lekhana-card">
					<h2><?php esc_html_e( 'Engagement by author', 'lekhana-discussion-pro' ); ?></h2>
					<?php
					self::bars(
						$d['authors'],
						'comments',
						static function ( $row ) {
							/* translators: 1: reader comments, 2: articles, 3: author's own replies. */
							return sprintf( __( '%1$s reader comments on %2$s articles · %3$s replies by the author', 'lekhana-discussion-pro' ), number_format_i18n( $row['readers'] ), number_format_i18n( $row['posts'] ), number_format_i18n( $row['own'] ) );
						},
						__( 'No comments in this period.', 'lekhana-discussion-pro' )
					);
					?>
				</div>
			</div>

			<div class="lekhana-card">
				<h2 id="lkdp-an-growth"><?php esc_html_e( 'Growth over the last 12 months', 'lekhana-discussion-pro' ); ?></h2>
				<?php self::growth_chart( $d['growth'] ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * One number tile.
	 *
	 * @param string $label Label.
	 * @param string $value Value (plain).
	 * @param string $note  Note (escaped HTML).
	 */
	private static function stat( $label, $value, $note ) {
		echo '<div class="lekhana-stat"><div class="lekhana-stat__label">' . esc_html( $label ) . '</div><div class="lekhana-stat__value">' . esc_html( $value ) . '</div><div class="lekhana-stat__note">' . wp_kses_post( $note ) . '</div></div>';
	}

	/**
	 * Nice axis maximum and step.
	 *
	 * @param int $max Largest value.
	 * @return array max, step.
	 */
	private static function nice( $max ) {
		$max = max( 1, (int) $max );
		$raw = $max / 4;
		$mag = pow( 10, floor( log10( $raw ) ) );
		foreach ( array( 1, 2, 2.5, 5, 10 ) as $m ) {
			if ( $raw <= $m * $mag ) {
				$step = max( 1, (int) ceil( $m * $mag ) );
				break;
			}
		}
		$step = isset( $step ) ? $step : (int) ceil( $raw );
		return array( $step * (int) ceil( $max / $step ), $step );
	}

	/**
	 * Stacked bars of comments over time, as accessible SVG with a table view.
	 *
	 * @param array $series unit, points.
	 */
	public static function time_chart( $series ) {
		$points = $series['points'];
		$keys   = array(
			'approved' => __( 'Approved', 'lekhana-discussion-pro' ),
			'held'     => __( 'Waiting or removed', 'lekhana-discussion-pro' ),
			'spam'     => __( 'Spam', 'lekhana-discussion-pro' ),
		);
		$max    = 0;
		$total  = 0;
		foreach ( $points as $pt ) {
			$sum   = $pt['approved'] + $pt['held'] + $pt['spam'];
			$max   = max( $max, $sum );
			$total += $sum;
		}
		if ( ! $total ) {
			echo '<div class="lekhana-empty"><span class="dashicons dashicons-admin-comments" aria-hidden="true"></span><p>' . esc_html__( 'No comments in this period yet.', 'lekhana-discussion-pro' ) . '</p></div>';
			return;
		}
		list( $top, $step ) = self::nice( $max );
		$w      = 900;
		$h      = 260;
		$left   = 40;
		$right  = 10;
		$bottom = 28;
		$plot_w = $w - $left - $right;
		$plot_h = $h - $bottom - 10;
		$n      = count( $points );
		$slot   = $plot_w / max( 1, $n );
		$bar_w  = max( 2, min( 28, $slot * 0.7 ) );
		$every  = max( 1, (int) ceil( $n / 10 ) );
		$unit   = array(
			'day'   => __( 'day', 'lekhana-discussion-pro' ),
			'week'  => __( 'week', 'lekhana-discussion-pro' ),
			'month' => __( 'month', 'lekhana-discussion-pro' ),
		);
		/* translators: 1: total comments, 2: number of bars, 3: day/week/month, 4: busiest count. */
		$desc = sprintf( __( '%1$s comments in %2$s bars, one per %3$s. The busiest %3$s had %4$s comments.', 'lekhana-discussion-pro' ), number_format_i18n( $total ), number_format_i18n( $n ), $unit[ $series['unit'] ], number_format_i18n( $max ) );
		?>
		<ul class="lkdp-an__legend" aria-hidden="true">
			<?php foreach ( $keys as $k => $label ) : ?>
				<li><span class="lkdp-an__key lkdp-an__key--<?php echo esc_attr( $k ); ?>"></span><?php echo esc_html( $label ); ?></li>
			<?php endforeach; ?>
		</ul>
		<div class="lkdp-an__chart" data-lkdp-chart>
			<svg viewBox="0 0 <?php echo esc_attr( $w ); ?> <?php echo esc_attr( $h ); ?>" role="img" aria-labelledby="lkdp-an-time lkdp-an-time-desc" preserveAspectRatio="none" class="lkdp-an__svg">
				<desc id="lkdp-an-time-desc"><?php echo esc_html( $desc ); ?></desc>
				<?php
				for ( $v = 0; $v <= $top; $v += $step ) {
					$y = 10 + $plot_h - ( $v / $top ) * $plot_h;
					echo '<line class="lkdp-an__grid" x1="' . esc_attr( $left ) . '" x2="' . esc_attr( $w - $right ) . '" y1="' . esc_attr( round( $y, 1 ) ) . '" y2="' . esc_attr( round( $y, 1 ) ) . '" />';
					echo '<text class="lkdp-an__tick" x="' . esc_attr( $left - 6 ) . '" y="' . esc_attr( round( $y + 4, 1 ) ) . '" text-anchor="end">' . esc_html( number_format_i18n( $v ) ) . '</text>';
				}
				foreach ( $points as $i => $pt ) {
					$x    = $left + $slot * $i + ( $slot - $bar_w ) / 2;
					$base = 10 + $plot_h;
					/* translators: 1: period label, 2: approved, 3: waiting/removed, 4: spam. */
					$tip  = sprintf( __( '%1$s: %2$s approved, %3$s waiting or removed, %4$s spam', 'lekhana-discussion-pro' ), $pt['label'], number_format_i18n( $pt['approved'] ), number_format_i18n( $pt['held'] ), number_format_i18n( $pt['spam'] ) );
					echo '<g class="lkdp-an__col" tabindex="0" data-tip="' . esc_attr( $tip ) . '"><title>' . esc_html( $tip ) . '</title>';
					// Hit area bigger than the bar.
					echo '<rect class="lkdp-an__hit" x="' . esc_attr( round( $left + $slot * $i, 1 ) ) . '" y="10" width="' . esc_attr( round( $slot, 1 ) ) . '" height="' . esc_attr( $plot_h ) . '" />';
					$y     = $base;
					$parts = array_filter(
						array(
							'approved' => $pt['approved'],
							'held'     => $pt['held'],
							'spam'     => $pt['spam'],
						)
					);
					$last  = array_key_last( $parts );
					foreach ( $parts as $k => $val ) {
						$bh = ( $val / $top ) * $plot_h;
						$y  -= $bh;
						$hh  = max( 1, $bh - ( $k === $last ? 0 : 2 ) );
						$yy  = $k === $last ? $y : $y + 2;
						if ( $k === $last ) {
							// Rounded top on the last segment only.
							$rad = min( 4, $bar_w / 2, $hh );
							$x2  = $x + $bar_w;
							$yb  = $yy + $hh;
							$d   = sprintf( 'M%1$.1f %2$.1f V%3$.1f Q%1$.1f %4$.1f %5$.1f %4$.1f H%6$.1f Q%7$.1f %4$.1f %7$.1f %3$.1f V%2$.1f Z', $x, $yb, $yy + $rad, $yy, $x + $rad, $x2 - $rad, $x2 );
							echo '<path class="lkdp-an__bar lkdp-an__bar--' . esc_attr( $k ) . '" d="' . esc_attr( $d ) . '" />';
						} else {
							echo '<rect class="lkdp-an__bar lkdp-an__bar--' . esc_attr( $k ) . '" x="' . esc_attr( round( $x, 1 ) ) . '" y="' . esc_attr( round( $yy, 1 ) ) . '" width="' . esc_attr( round( $bar_w, 1 ) ) . '" height="' . esc_attr( round( $hh, 1 ) ) . '" />';
						}
					}
					echo '</g>';
					if ( 0 === $i % $every ) {
						echo '<text class="lkdp-an__tick" x="' . esc_attr( round( $left + $slot * $i + $slot / 2, 1 ) ) . '" y="' . esc_attr( $h - 8 ) . '" text-anchor="middle">' . esc_html( 'week' === $series['unit'] ? wp_date( 'j M', strtotime( $pt['start'] . ' 12:00' ) ) : $pt['label'] ) . '</text>';
					}
				}
				echo '<line class="lkdp-an__axis" x1="' . esc_attr( $left ) . '" x2="' . esc_attr( $w - $right ) . '" y1="' . esc_attr( 10 + $plot_h ) . '" y2="' . esc_attr( 10 + $plot_h ) . '" />';
				?>
			</svg>
			<div class="lkdp-an__tip" role="status" aria-live="polite" hidden></div>
		</div>
		<details class="lkdp-an__table">
			<summary><?php esc_html_e( 'Show as a table', 'lekhana-discussion-pro' ); ?></summary>
			<div class="lkdp-an__scroll">
				<table class="lekhana-table">
					<thead><tr><th scope="col"><?php esc_html_e( 'Period', 'lekhana-discussion-pro' ); ?></th><?php foreach ( $keys as $label ) : ?><th scope="col"><?php echo esc_html( $label ); ?></th><?php endforeach; ?></tr></thead>
					<tbody>
					<?php foreach ( $points as $pt ) : ?>
						<tr><th scope="row"><?php echo esc_html( $pt['label'] ); ?></th><td><?php echo esc_html( number_format_i18n( $pt['approved'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $pt['held'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $pt['spam'] ) ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</details>
		<?php
	}

	/**
	 * Twelve-month growth: bars of approved comments with a dot row for new commenters, plus a table.
	 *
	 * @param array $rows Months.
	 */
	public static function growth_chart( $rows ) {
		$max = 0;
		foreach ( $rows as $row ) {
			$max = max( $max, $row['comments'] );
		}
		if ( ! $max ) {
			echo '<div class="lekhana-empty"><p>' . esc_html__( 'Not enough history yet.', 'lekhana-discussion-pro' ) . '</p></div>';
			return;
		}
		list( $top, $step ) = self::nice( $max );
		$w      = 900;
		$h      = 220;
		$left   = 40;
		$plot_w = $w - $left - 10;
		$plot_h = $h - 38;
		$slot   = $plot_w / 12;
		$bar_w  = min( 36, $slot * 0.6 );
		$first  = $rows[0]['comments'];
		$lastv  = $rows[11]['comments'];
		/* translators: 1: first month count, 2: last month count, 3: total new commenters. */
		$desc = sprintf( __( 'Approved comments per month. %1$s twelve months ago, %2$s this month. %3$s people commented for the first time.', 'lekhana-discussion-pro' ), number_format_i18n( $first ), number_format_i18n( $lastv ), number_format_i18n( array_sum( wp_list_pluck( $rows, 'new' ) ) ) );
		?>
		<div class="lkdp-an__chart" data-lkdp-chart>
			<svg viewBox="0 0 <?php echo esc_attr( $w ); ?> <?php echo esc_attr( $h ); ?>" role="img" aria-labelledby="lkdp-an-growth lkdp-an-growth-desc" preserveAspectRatio="none" class="lkdp-an__svg lkdp-an__svg--growth">
				<desc id="lkdp-an-growth-desc"><?php echo esc_html( $desc ); ?></desc>
				<?php
				for ( $v = 0; $v <= $top; $v += $step ) {
					$y = 10 + $plot_h - ( $v / $top ) * $plot_h;
					echo '<line class="lkdp-an__grid" x1="' . esc_attr( $left ) . '" x2="' . esc_attr( $w - 10 ) . '" y1="' . esc_attr( round( $y, 1 ) ) . '" y2="' . esc_attr( round( $y, 1 ) ) . '" />';
					echo '<text class="lkdp-an__tick" x="' . esc_attr( $left - 6 ) . '" y="' . esc_attr( round( $y + 4, 1 ) ) . '" text-anchor="end">' . esc_html( number_format_i18n( $v ) ) . '</text>';
				}
				foreach ( $rows as $i => $row ) {
					$bh  = ( $row['comments'] / $top ) * $plot_h;
					$x   = $left + $slot * $i + ( $slot - $bar_w ) / 2;
					$y   = 10 + $plot_h - $bh;
					/* translators: 1: month, 2: comments, 3: new commenters, 4: active articles. */
					$tip = sprintf( __( '%1$s: %2$s comments, %3$s new commenters, %4$s active articles', 'lekhana-discussion-pro' ), $row['label'], number_format_i18n( $row['comments'] ), number_format_i18n( $row['new'] ), number_format_i18n( $row['active'] ) );
					echo '<g class="lkdp-an__col" tabindex="0" data-tip="' . esc_attr( $tip ) . '"><title>' . esc_html( $tip ) . '</title>';
					echo '<rect class="lkdp-an__hit" x="' . esc_attr( round( $left + $slot * $i, 1 ) ) . '" y="10" width="' . esc_attr( round( $slot, 1 ) ) . '" height="' . esc_attr( $plot_h ) . '" />';
					if ( $bh > 0 ) {
						$rad = min( 4, $bh );
						$d   = sprintf( 'M%1$.1f %2$.1f V%3$.1f Q%1$.1f %4$.1f %5$.1f %4$.1f H%6$.1f Q%7$.1f %4$.1f %7$.1f %3$.1f V%2$.1f Z', $x, $y + $bh, $y + $rad, $y, $x + $rad, $x + $bar_w - $rad, $x + $bar_w );
						echo '<path class="lkdp-an__bar lkdp-an__bar--approved" d="' . esc_attr( $d ) . '" />';
					}
					echo '</g>';
					echo '<text class="lkdp-an__tick" x="' . esc_attr( round( $left + $slot * $i + $slot / 2, 1 ) ) . '" y="' . esc_attr( $h - 12 ) . '" text-anchor="middle">' . esc_html( wp_date( 'M', strtotime( $row['month'] . '-15' ) ) ) . '</text>';
				}
				echo '<line class="lkdp-an__axis" x1="' . esc_attr( $left ) . '" x2="' . esc_attr( $w - 10 ) . '" y1="' . esc_attr( 10 + $plot_h ) . '" y2="' . esc_attr( 10 + $plot_h ) . '" />';
				?>
			</svg>
			<div class="lkdp-an__tip" role="status" aria-live="polite" hidden></div>
		</div>
		<details class="lkdp-an__table" open>
			<summary><?php esc_html_e( 'Month by month', 'lekhana-discussion-pro' ); ?></summary>
			<div class="lkdp-an__scroll">
				<table class="lekhana-table">
					<thead><tr><th scope="col"><?php esc_html_e( 'Month', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Approved comments', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Change', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'New commenters', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Active articles', 'lekhana-discussion-pro' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( array_reverse( $rows ) as $row ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
							<td><?php echo esc_html( number_format_i18n( $row['comments'] ) ); ?></td>
							<td><?php echo null === $row['change'] ? '–' : '<span class="lkdp-an__delta ' . esc_attr( $row['change'] > 0 ? 'is-up' : ( $row['change'] < 0 ? 'is-down' : '' ) ) . '">' . esc_html( ( $row['change'] > 0 ? '+' : '' ) . number_format_i18n( $row['change'] ) . '%' ) . '</span>'; ?></td>
							<td><?php echo esc_html( number_format_i18n( $row['new'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $row['active'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</details>
		<?php
	}

	/**
	 * Horizontal bars (HTML) for ranked lists.
	 *
	 * @param array    $rows  Rows with name and the value key.
	 * @param string   $key   Value key.
	 * @param callable $note  Returns the note for a row.
	 * @param string   $empty Text when empty.
	 */
	private static function bars( $rows, $key, $note, $empty ) {
		if ( ! $rows ) {
			echo '<p class="lekhana-muted">' . esc_html( $empty ) . '</p>';
			return;
		}
		$max = max( 1, max( wp_list_pluck( $rows, $key ) ) );
		echo '<ol class="lkdp-an__bars">';
		foreach ( $rows as $row ) {
			$pct  = round( 100 * $row[ $key ] / $max, 1 );
			$name = isset( $row['link'] ) && is_string( $row['link'] ) ? '<a href="' . esc_url( $row['link'] ) . '">' . esc_html( $row['name'] ) . '</a>' : esc_html( $row['name'] );
			echo '<li><div class="lkdp-an__barhead"><span>' . $name . '</span><strong>' . esc_html( number_format_i18n( $row[ $key ] ) ) . '</strong></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			echo '<div class="lekhana-bar" aria-hidden="true"><span style="width:' . esc_attr( $pct ) . '%"></span></div>';
			echo '<div class="lekhana-help">' . esc_html( call_user_func( $note, $row ) ) . '</div></li>';
		}
		echo '</ol>';
	}

	/**
	 * Most discussed articles table.
	 *
	 * @param array $rows Rows.
	 */
	private static function table_posts( $rows ) {
		if ( ! $rows ) {
			echo '<p class="lekhana-empty">' . esc_html__( 'No approved comments in this period.', 'lekhana-discussion-pro' ) . '</p>';
			return;
		}
		$views = array_sum( wp_list_pluck( $rows, 'views' ) ) > 0;
		?>
		<div class="lkdp-an__scroll">
		<table class="lekhana-table">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Article', 'lekhana-discussion-pro' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Comments', 'lekhana-discussion-pro' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'People', 'lekhana-discussion-pro' ); ?></th>
				<?php if ( $views ) : ?>
					<th scope="col" class="num"><?php esc_html_e( 'Per 1,000 views', 'lekhana-discussion-pro' ); ?></th>
				<?php endif; ?>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td>
						<a href="<?php echo esc_url( $row['link'] ); ?>"><?php echo esc_html( $row['title'] ); ?></a>
						<div class="lekhana-help">
							<?php
							/* translators: 1: replies, 2: all-time comments. */
							echo esc_html( sprintf( __( '%1$s replies · %2$s comments all time', 'lekhana-discussion-pro' ), number_format_i18n( $row['replies'] ), number_format_i18n( $row['total'] ) ) );
							?>
						</div>
					</td>
					<td class="num"><?php echo esc_html( number_format_i18n( $row['comments'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $row['people'] ) ); ?></td>
					<?php if ( $views ) : ?>
						<td class="num"><?php echo esc_html( null === $row['per_1k'] ? '–' : number_format_i18n( $row['per_1k'], 1 ) ); ?></td>
					<?php endif; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	/**
	 * Most active commenters table.
	 *
	 * @param array $rows Rows.
	 */
	private static function table_people( $rows ) {
		if ( ! $rows ) {
			echo '<p class="lekhana-empty">' . esc_html__( 'Nobody commented in this period.', 'lekhana-discussion-pro' ) . '</p>';
			return;
		}
		?>
		<div class="lkdp-an__scroll">
		<table class="lekhana-table">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Person', 'lekhana-discussion-pro' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Comments', 'lekhana-discussion-pro' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Replies', 'lekhana-discussion-pro' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Articles', 'lekhana-discussion-pro' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td>
						<span class="lkdp-an__person"><?php echo get_avatar( $row['email'], 28, '', '' ); ?><span><?php echo esc_html( $row['name'] ); ?>
						<?php if ( $row['staff'] ) : ?>
							<span class="lekhana-badge lekhana-badge--brand"><?php esc_html_e( 'Team', 'lekhana-discussion-pro' ); ?></span>
						<?php endif; ?>
						<span class="lekhana-help"><?php echo esc_html( $row['email'] ); ?></span></span></span>
					</td>
					<td class="num">
						<?php echo esc_html( number_format_i18n( $row['approved'] ) ); ?>
						<?php if ( $row['comments'] > $row['approved'] ) : ?>
							<span class="lekhana-help">
								<?php
								/* translators: %s: number of held comments. */
								echo esc_html( sprintf( __( '+%s held', 'lekhana-discussion-pro' ), number_format_i18n( $row['comments'] - $row['approved'] ) ) );
								?>
							</span>
						<?php endif; ?>
					</td>
					<td class="num"><?php echo esc_html( number_format_i18n( $row['replies'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $row['posts'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ *
	 * CSV
	 * ------------------------------------------------------------------ */

	/**
	 * Download all sections as one CSV.
	 */
	public static function csv() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		check_admin_referer( 'lkdp_analytics_csv' );
		$r    = self::range();
		$d    = self::data( $r );
		$t    = $d['totals'];
		$rows = array(
			array( __( 'Discussion analytics', 'lekhana-discussion-pro' ), $r['from'], $r['to'] ),
			array(),
			array( __( 'Totals', 'lekhana-discussion-pro' ) ),
			array( __( 'Comments received', 'lekhana-discussion-pro' ), $t['received'] ),
			array( __( 'Approved', 'lekhana-discussion-pro' ), $t['approved'] ),
			array( __( 'Active discussions', 'lekhana-discussion-pro' ), $t['active'] ),
			array( __( 'Reply rate (%)', 'lekhana-discussion-pro' ), $t['reply_rate'] ),
			array( __( 'Team reply rate (%)', 'lekhana-discussion-pro' ), $t['team_reply_rate'] ),
			array( __( 'Average moderation time (minutes)', 'lekhana-discussion-pro' ), null === $t['mod_time']['avg'] ? '' : round( $t['mod_time']['avg'] / 60 ) ),
			array( __( 'Waiting for review now', 'lekhana-discussion-pro' ), $t['pending_now'] ),
			array( __( 'Spam', 'lekhana-discussion-pro' ), $t['spam'] ),
			array( __( 'Spam rate (%)', 'lekhana-discussion-pro' ), $t['spam_rate'] ),
			array( __( 'Replies per discussion', 'lekhana-discussion-pro' ), $t['per_disc'] ),
			array(),
			array( __( 'Period', 'lekhana-discussion-pro' ), __( 'Approved', 'lekhana-discussion-pro' ), __( 'Waiting or removed', 'lekhana-discussion-pro' ), __( 'Spam', 'lekhana-discussion-pro' ) ),
		);
		foreach ( $d['series']['points'] as $pt ) {
			$rows[] = array( $pt['start'], $pt['approved'], $pt['held'], $pt['spam'] );
		}
		$rows[] = array();
		$rows[] = array( __( 'Article', 'lekhana-discussion-pro' ), __( 'URL', 'lekhana-discussion-pro' ), __( 'Comments', 'lekhana-discussion-pro' ), __( 'Replies', 'lekhana-discussion-pro' ), __( 'People', 'lekhana-discussion-pro' ), __( 'Views', 'lekhana-discussion-pro' ) );
		foreach ( $d['posts'] as $p ) {
			$rows[] = array( $p['title'], $p['link'], $p['comments'], $p['replies'], $p['people'], $p['views'] );
		}
		$rows[] = array();
		$rows[] = array( __( 'Person', 'lekhana-discussion-pro' ), __( 'Email', 'lekhana-discussion-pro' ), __( 'Approved comments', 'lekhana-discussion-pro' ), __( 'All comments', 'lekhana-discussion-pro' ), __( 'Replies', 'lekhana-discussion-pro' ), __( 'Articles', 'lekhana-discussion-pro' ) );
		foreach ( $d['people'] as $p ) {
			$rows[] = array( $p['name'], $p['email'], $p['approved'], $p['comments'], $p['replies'], $p['posts'] );
		}
		$rows[] = array();
		$rows[] = array( __( 'Category', 'lekhana-discussion-pro' ), __( 'Comments', 'lekhana-discussion-pro' ), __( 'Articles', 'lekhana-discussion-pro' ), __( 'Per article', 'lekhana-discussion-pro' ) );
		foreach ( $d['categories'] as $c ) {
			$rows[] = array( $c['name'], $c['comments'], $c['posts'], $c['per_post'] );
		}
		$rows[] = array();
		$rows[] = array( __( 'Author', 'lekhana-discussion-pro' ), __( 'Comments', 'lekhana-discussion-pro' ), __( 'Articles', 'lekhana-discussion-pro' ), __( 'Replies by the author', 'lekhana-discussion-pro' ) );
		foreach ( $d['authors'] as $a ) {
			$rows[] = array( $a['name'], $a['comments'], $a['posts'], $a['own'] );
		}
		$rows[] = array();
		$rows[] = array( __( 'Month', 'lekhana-discussion-pro' ), __( 'Approved comments', 'lekhana-discussion-pro' ), __( 'New commenters', 'lekhana-discussion-pro' ), __( 'Active articles', 'lekhana-discussion-pro' ) );
		foreach ( $d['growth'] as $g ) {
			$rows[] = array( $g['month'], $g['comments'], $g['new'], $g['active'] );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="discussion-analytics-' . $r['from'] . '-' . $r['to'] . '.csv"' );
		echo "\xEF\xBB\xBF"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- UTF-8 byte order mark for spreadsheets.
		foreach ( $rows as $row ) {
			echo self::csv_line( $row ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML.
		}
		exit;
	}

	/**
	 * One CSV line (with formula-injection protection).
	 *
	 * @param array $row Cells.
	 * @return string
	 */
	public static function csv_line( $row ) {
		$cells = array();
		foreach ( $row as $cell ) {
			$cell = (string) $cell;
			if ( '' !== $cell && in_array( $cell[0], array( '=', '+', '-', '@' ), true ) && ! is_numeric( $cell ) ) {
				$cell = "'" . $cell;
			}
			$cells[] = '"' . str_replace( '"', '""', $cell ) . '"';
		}
		return implode( ',', $cells ) . "\r\n";
	}
}
