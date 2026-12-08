<?php
/**
 * Moderation and reply history, kept in {prefix}lkdp_log.
 *
 * Every submission (with the protection decision), status change, edit, delete, reply, note, assignment,
 * stage change and scheduled review is recorded with the user and the time. Attempts that protection
 * refused before a comment existed are stored with comment_id 0 and action "rejected".
 *
 * Use: LKDP_Comment_Log::add( $comment_id, $action, $details ), ::for_comment( $id ), ::query( $args ).
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Comment log.
 */
class LKDP_Comment_Log {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'comment_post', array( __CLASS__, 'on_post' ), 30, 3 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_status' ), 10, 3 );
		add_action( 'edit_comment', array( __CLASS__, 'on_edit' ), 10, 1 );
		add_action( 'delete_comment', array( __CLASS__, 'on_delete' ), 10, 2 );
		add_action( 'lkdp_daily', array( __CLASS__, 'prune' ) );
	}

	/**
	 * Labels of the actions.
	 *
	 * @return array
	 */
	public static function actions() {
		return (array) apply_filters(
			'lkdp_log_actions',
			array(
				'submitted' => __( 'Submitted', 'lekhana-discussion-pro' ),
				'status'    => __( 'Status changed', 'lekhana-discussion-pro' ),
				'edited'    => __( 'Edited', 'lekhana-discussion-pro' ),
				'deleted'   => __( 'Deleted permanently', 'lekhana-discussion-pro' ),
				'replied'   => __( 'Replied', 'lekhana-discussion-pro' ),
				'note'      => __( 'Note', 'lekhana-discussion-pro' ),
				'assigned'  => __( 'Assigned', 'lekhana-discussion-pro' ),
				'stage'     => __( 'Stage', 'lekhana-discussion-pro' ),
				'review'    => __( 'Review scheduled', 'lekhana-discussion-pro' ),
				'flagged'   => __( 'Flagged', 'lekhana-discussion-pro' ),
				'reports'   => __( 'Reports', 'lekhana-discussion-pro' ),
				'rejected'  => __( 'Refused by protection', 'lekhana-discussion-pro' ),
				'exported'  => __( 'Exported', 'lekhana-discussion-pro' ),
			)
		);
	}

	/**
	 * Status names.
	 *
	 * @param string $status Status (0, 1, spam, trash, approve, hold…).
	 * @return string
	 */
	public static function status_label( $status ) {
		$map = array(
			'0'         => __( 'Pending', 'lekhana-discussion-pro' ),
			'hold'      => __( 'Pending', 'lekhana-discussion-pro' ),
			'unapproved' => __( 'Pending', 'lekhana-discussion-pro' ),
			'1'         => __( 'Approved', 'lekhana-discussion-pro' ),
			'approve'   => __( 'Approved', 'lekhana-discussion-pro' ),
			'approved'  => __( 'Approved', 'lekhana-discussion-pro' ),
			'spam'      => __( 'Spam', 'lekhana-discussion-pro' ),
			'trash'     => __( 'Trash', 'lekhana-discussion-pro' ),
			'delete'    => __( 'Deleted', 'lekhana-discussion-pro' ),
			'reject'    => __( 'Refused', 'lekhana-discussion-pro' ),
			'post-trashed' => __( 'Post in trash', 'lekhana-discussion-pro' ),
		);
		$status = (string) $status;
		return isset( $map[ $status ] ) ? $map[ $status ] : $status;
	}

	/**
	 * Record an entry.
	 *
	 * @param int      $comment_id Comment (0 for a refused attempt).
	 * @param string   $action     Action key.
	 * @param array    $details    Extra data.
	 * @param int|null $user_id    Who (default: current user).
	 * @return int Entry ID.
	 */
	public static function add( $comment_id, $action, $details = array(), $user_id = null ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Our own log table.
		$wpdb->insert(
			LKDP_Install::table( 'log' ),
			array(
				'comment_id' => (int) $comment_id,
				'user_id'    => null === $user_id ? get_current_user_id() : (int) $user_id,
				'action'     => substr( sanitize_key( $action ), 0, 40 ),
				'details'    => $details ? wp_json_encode( $details ) : null,
				'created'    => current_time( 'mysql', true ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * A new comment.
	 *
	 * @param int        $comment_id Comment.
	 * @param int|string $approved   Status.
	 * @param array      $data       Comment data.
	 */
	public static function on_post( $comment_id, $approved, $data = array() ) {
		$flags   = get_comment_meta( $comment_id, '_lkdp_flags', true );
		$details = array(
			'status' => (string) $approved,
			'post'   => isset( $data['comment_post_ID'] ) ? (int) $data['comment_post_ID'] : 0,
		);
		if ( ! empty( $data['comment_parent'] ) ) {
			$details['parent'] = (int) $data['comment_parent'];
		}
		if ( is_array( $flags ) && $flags ) {
			$details['reasons'] = wp_list_pluck( $flags, 'label' );
		}
		$trust = get_comment_meta( $comment_id, '_lkdp_trust', true );
		if ( '' !== $trust ) {
			$details['trust'] = (int) $trust;
		}
		$user_id = isset( $data['user_id'] ) ? (int) $data['user_id'] : 0;
		self::add( $comment_id, 'submitted', $details, $user_id );
		// A reply from the team is a moderation step on the parent too.
		if ( ! empty( $data['comment_parent'] ) && $user_id && user_can( $user_id, 'moderate_comments' ) ) {
			self::add( (int) $data['comment_parent'], 'replied', array( 'reply' => (int) $comment_id ), $user_id );
		}
	}

	/**
	 * Status changes.
	 *
	 * @param string     $new     New status.
	 * @param string     $old     Old status.
	 * @param WP_Comment $comment Comment.
	 */
	public static function on_status( $new, $old, $comment ) {
		if ( $new === $old ) {
			return;
		}
		$details = array(
			'from' => $old,
			'to'   => $new,
		);
		$by = LKDP_Comment_Log::$system_reason;
		if ( '' !== $by ) {
			$details['by'] = $by;
		}
		self::add( $comment->comment_ID, 'status', $details, '' !== $by ? 0 : null );
	}

	/**
	 * Set while protection (not a person) changes a status, so the log says why.
	 *
	 * @var string
	 */
	public static $system_reason = '';

	/**
	 * Edits.
	 *
	 * @param int $comment_id Comment.
	 */
	public static function on_edit( $comment_id ) {
		self::add( $comment_id, 'edited' );
	}

	/**
	 * Permanent delete.
	 *
	 * @param int        $comment_id Comment.
	 * @param WP_Comment $comment    Comment.
	 */
	public static function on_delete( $comment_id, $comment = null ) {
		self::add(
			$comment_id,
			'deleted',
			array(
				'author' => $comment ? $comment->comment_author : '',
				'email'  => $comment ? strtolower( $comment->comment_author_email ) : '',
				'from'   => $comment ? (string) $comment->comment_approved : '',
				'post'   => $comment ? (int) $comment->comment_post_ID : 0,
			)
		);
	}

	/**
	 * Entries for one comment, oldest first.
	 *
	 * @param int $comment_id Comment.
	 * @return array Rows (details decoded).
	 */
	public static function for_comment( $comment_id ) {
		global $wpdb;
		$table = LKDP_Install::table( 'log' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table; name from the install class.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE comment_id = %d ORDER BY id ASC LIMIT 200", $comment_id ) );
		return self::decode( $rows );
	}

	/**
	 * Search the log.
	 *
	 * @param array $args action, user_id, comment_id, since, until (Y-m-d), per_page, page.
	 * @return array rows, total.
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'action'     => '',
				'user_id'    => 0,
				'comment_id' => 0,
				'since'      => '',
				'until'      => '',
				'per_page'   => 50,
				'page'       => 1,
			)
		);
		$table = LKDP_Install::table( 'log' );
		$where = array( 'id > %d' );
		$vals  = array( 0 );
		if ( '' !== $args['action'] ) {
			$where[] = 'action = %s';
			$vals[]  = $args['action'];
		}
		if ( $args['user_id'] ) {
			$where[] = 'user_id = %d';
			$vals[]  = (int) $args['user_id'];
		}
		if ( $args['comment_id'] ) {
			$where[] = 'comment_id = %d';
			$vals[]  = (int) $args['comment_id'];
		}
		if ( '' !== $args['since'] ) {
			$where[] = 'created >= %s';
			$vals[]  = get_gmt_from_date( $args['since'] . ' 00:00:00' );
		}
		if ( '' !== $args['until'] ) {
			$where[] = 'created <= %s';
			$vals[]  = get_gmt_from_date( $args['until'] . ' 23:59:59' );
		}
		$per    = max( 1, min( 200, (int) $args['per_page'] ) );
		$offset = ( max( 1, (int) $args['page'] ) - 1 ) * $per;
		$sql    = implode( ' AND ', $where );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Our own table; the WHERE clause is built from placeholders above.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$sql}", $vals ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$sql} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $vals, array( $per, $offset ) ) ) );
		// phpcs:enable
		return array(
			'rows'  => self::decode( $rows ),
			'total' => $total,
		);
	}

	/**
	 * Decode details.
	 *
	 * @param array $rows Rows.
	 * @return array
	 */
	private static function decode( $rows ) {
		foreach ( (array) $rows as $r ) {
			$d          = $r->details ? json_decode( $r->details, true ) : array();
			$r->details = is_array( $d ) ? $d : array();
		}
		return (array) $rows;
	}

	/**
	 * One line describing an entry.
	 *
	 * @param object $r Row.
	 * @return string Plain text.
	 */
	public static function describe( $r ) {
		$d = $r->details;
		switch ( $r->action ) {
			case 'submitted':
				$text = sprintf(
					/* translators: %s: status such as Approved or Pending. */
					__( 'Comment received → %s', 'lekhana-discussion-pro' ),
					self::status_label( isset( $d['status'] ) ? $d['status'] : '' )
				);
				if ( ! empty( $d['reasons'] ) ) {
					$text .= ' · ' . implode( ', ', (array) $d['reasons'] );
				}
				if ( isset( $d['trust'] ) ) {
					/* translators: %d: trust score. */
					$text .= ' · ' . sprintf( __( 'trust %d', 'lekhana-discussion-pro' ), (int) $d['trust'] );
				}
				return $text;
			case 'status':
				$text = sprintf(
					/* translators: 1: old status, 2: new status. */
					__( '%1$s → %2$s', 'lekhana-discussion-pro' ),
					self::status_label( isset( $d['from'] ) ? $d['from'] : '' ),
					self::status_label( isset( $d['to'] ) ? $d['to'] : '' )
				);
				if ( ! empty( $d['by'] ) ) {
					$text .= ' · ' . $d['by'];
				}
				return $text;
			case 'replied':
				/* translators: %d: reply comment ID. */
				return sprintf( __( 'Replied (reply #%d)', 'lekhana-discussion-pro' ), isset( $d['reply'] ) ? (int) $d['reply'] : 0 );
			case 'note':
				return ( ! empty( $d['removed'] ) ? __( 'Note removed: ', 'lekhana-discussion-pro' ) : __( 'Note added: ', 'lekhana-discussion-pro' ) ) . ( isset( $d['text'] ) ? wp_html_excerpt( $d['text'], 120, '…' ) : '' );
			case 'assigned':
				$u = ! empty( $d['to'] ) ? get_userdata( (int) $d['to'] ) : null;
				return $u ? sprintf(
					/* translators: %s: user name. */
					__( 'Assigned to %s', 'lekhana-discussion-pro' ),
					$u->display_name
				) : __( 'Unassigned', 'lekhana-discussion-pro' );
			case 'stage':
				$s = ! empty( $d['to'] ) && class_exists( 'LKDP_Stages' ) ? LKDP_Stages::get( $d['to'] ) : null;
				return $s ? sprintf(
					/* translators: %s: stage name. */
					__( 'Moved to stage "%s"', 'lekhana-discussion-pro' ),
					$s['label']
				) : __( 'Removed from its stage', 'lekhana-discussion-pro' );
			case 'review':
				return ! empty( $d['at'] ) ? sprintf(
					/* translators: %s: date and time. */
					__( 'Review scheduled for %s', 'lekhana-discussion-pro' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $d['at'] )
				) : ( ! empty( $d['emailed'] ) ? __( 'Review is due (reminder sent)', 'lekhana-discussion-pro' ) : __( 'Scheduled review removed', 'lekhana-discussion-pro' ) );
			case 'flagged':
				return __( 'Flagged: ', 'lekhana-discussion-pro' ) . ( isset( $d['reasons'] ) ? implode( ', ', (array) $d['reasons'] ) : '' );
			case 'reports':
				return __( 'Reports dismissed', 'lekhana-discussion-pro' );
			case 'rejected':
				return __( 'Refused: ', 'lekhana-discussion-pro' ) . ( isset( $d['reasons'] ) ? implode( ', ', (array) $d['reasons'] ) : '' );
			case 'deleted':
				return __( 'Deleted permanently', 'lekhana-discussion-pro' );
			case 'edited':
				return __( 'Comment text edited', 'lekhana-discussion-pro' );
			case 'exported':
				/* translators: %d: number of comments. */
				return sprintf( __( 'Exported %d comments to CSV', 'lekhana-discussion-pro' ), isset( $d['count'] ) ? (int) $d['count'] : 0 );
		}
		$labels = self::actions();
		return isset( $labels[ $r->action ] ) ? $labels[ $r->action ] : $r->action;
	}

	/**
	 * Who did it.
	 *
	 * @param object $r Row.
	 * @return string
	 */
	public static function who( $r ) {
		if ( $r->user_id ) {
			$u = get_userdata( (int) $r->user_id );
			if ( $u ) {
				return $u->display_name;
			}
		}
		return 'submitted' === $r->action ? __( 'Visitor', 'lekhana-discussion-pro' ) : __( 'Automatic', 'lekhana-discussion-pro' );
	}

	/**
	 * Timeline HTML for one comment.
	 *
	 * @param int $comment_id Comment.
	 * @return string
	 */
	public static function timeline( $comment_id ) {
		$rows = self::for_comment( $comment_id );
		if ( ! $rows ) {
			return '<p class="lekhana-muted">' . esc_html__( 'No history yet.', 'lekhana-discussion-pro' ) . '</p>';
		}
		$html = '<ol class="moderation-timeline">';
		foreach ( array_reverse( $rows ) as $r ) {
			$html .= '<li class="moderation-timeline__item moderation-timeline__item--' . esc_attr( $r->action ) . '"><span class="moderation-timeline__what">' . esc_html( self::describe( $r ) ) . '</span><span class="moderation-timeline__meta">' . esc_html( self::who( $r ) ) . ' · ' . esc_html( self::when( $r->created ) ) . '</span></li>';
		}
		return $html . '</ol>';
	}

	/**
	 * Local date and time of a UTC datetime.
	 *
	 * @param string $gmt UTC datetime.
	 * @return string
	 */
	public static function when( $gmt ) {
		$ts = strtotime( $gmt . ' UTC' );
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts );
	}

	/**
	 * The "History" tab of the Comments screen.
	 */
	public static function screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$action = isset( $_GET['log_action'] ) ? sanitize_key( wp_unslash( $_GET['log_action'] ) ) : '';
		$user   = isset( $_GET['log_user'] ) ? absint( $_GET['log_user'] ) : 0;
		$cid    = isset( $_GET['log_comment'] ) ? absint( $_GET['log_comment'] ) : 0;
		$since  = isset( $_GET['log_from'] ) ? sanitize_text_field( wp_unslash( $_GET['log_from'] ) ) : '';
		$until  = isset( $_GET['log_to'] ) ? sanitize_text_field( wp_unslash( $_GET['log_to'] ) ) : '';
		$page   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$since = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $since ) ? $since : '';
		$until = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ? $until : '';
		$res   = self::query(
			array(
				'action'     => $action,
				'user_id'    => $user,
				'comment_id' => $cid,
				'since'      => $since,
				'until'      => $until,
				'page'       => $page,
				'per_page'   => 50,
			)
		);
		$users = get_users(
			array(
				'capability' => 'moderate_comments',
				'fields'     => array( 'ID', 'display_name' ),
				'number'     => 200,
			)
		);
		?>
		<form method="get" class="lekhana-toolbar">
			<input type="hidden" name="page" value="lekhana-comments" />
			<input type="hidden" name="view" value="history" />
			<select name="log_action" aria-label="<?php esc_attr_e( 'Action', 'lekhana-discussion-pro' ); ?>">
				<option value=""><?php esc_html_e( 'All actions', 'lekhana-discussion-pro' ); ?></option>
				<?php foreach ( self::actions() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $action, $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="log_user" aria-label="<?php esc_attr_e( 'User', 'lekhana-discussion-pro' ); ?>">
				<option value="0"><?php esc_html_e( 'Anyone', 'lekhana-discussion-pro' ); ?></option>
				<?php foreach ( $users as $u ) : ?>
					<option value="<?php echo (int) $u->ID; ?>" <?php selected( $user, (int) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="number" min="0" name="log_comment" value="<?php echo $cid ? (int) $cid : ''; ?>" placeholder="<?php esc_attr_e( 'Comment ID', 'lekhana-discussion-pro' ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Comment ID', 'lekhana-discussion-pro' ); ?>" />
			<label><?php esc_html_e( 'From', 'lekhana-discussion-pro' ); ?> <input type="date" name="log_from" value="<?php echo esc_attr( $since ); ?>" /></label>
			<label><?php esc_html_e( 'To', 'lekhana-discussion-pro' ); ?> <input type="date" name="log_to" value="<?php echo esc_attr( $until ); ?>" /></label>
			<button class="button"><?php esc_html_e( 'Filter', 'lekhana-discussion-pro' ); ?></button>
		</form>
		<div class="lekhana-card lekhana-card--flush">
			<?php if ( ! $res['rows'] ) : ?>
				<p class="lekhana-empty"><?php esc_html_e( 'Nothing in the history matches.', 'lekhana-discussion-pro' ); ?></p>
			<?php else : ?>
				<table class="lekhana-table moderation-history">
					<thead><tr><th><?php esc_html_e( 'When', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Who', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Comment', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'What happened', 'lekhana-discussion-pro' ); ?></th></tr></thead>
					<tbody>
					<?php
					foreach ( $res['rows'] as $r ) :
						$c = $r->comment_id ? get_comment( $r->comment_id ) : null;
						?>
						<tr>
							<td data-label="<?php esc_attr_e( 'When', 'lekhana-discussion-pro' ); ?>"><?php echo esc_html( self::when( $r->created ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Who', 'lekhana-discussion-pro' ); ?>"><?php echo esc_html( self::who( $r ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Comment', 'lekhana-discussion-pro' ); ?>">
								<?php if ( $c ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-comments&view=all&open=' . $c->comment_ID ) ); ?>">#<?php echo (int) $c->comment_ID; ?></a> <?php echo esc_html( $c->comment_author ); ?>
									<span class="lekhana-muted"><?php echo esc_html( wp_html_excerpt( $c->comment_content, 60, '…' ) ); ?></span>
								<?php elseif ( $r->comment_id ) : ?>
									#<?php echo (int) $r->comment_id; ?> <span class="lekhana-muted"><?php esc_html_e( '(deleted)', 'lekhana-discussion-pro' ); ?></span>
								<?php else : ?>
									<span class="lekhana-muted"><?php echo esc_html( isset( $r->details['author'] ) ? $r->details['author'] . ' · ' : '' ); ?><?php echo esc_html( isset( $r->details['ip'] ) ? $r->details['ip'] : '' ); ?></span>
								<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'What happened', 'lekhana-discussion-pro' ); ?>"><?php echo esc_html( self::describe( $r ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
		$pages = (int) ceil( $res['total'] / 50 );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $page,
						'total'   => $pages,
					)
				)
			);
			echo '</div></div>';
		}
	}

	/**
	 * Remove old entries (keeps at least a year, or longer when the Lekhana activity log is kept longer).
	 */
	public static function prune() {
		global $wpdb;
		$days  = max( 365, class_exists( 'Lekhana_Settings' ) ? (int) Lekhana_Settings::get( 'log_days' ) : 0 );
		$table = LKDP_Install::table( 'log' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
		// Refused attempts are only useful for a month.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE action = 'rejected' AND created < %s", gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) );
	}
}
