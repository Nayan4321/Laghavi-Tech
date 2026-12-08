<?php
/**
 * The central comments dashboard (Matam Blog → Comments).
 *
 * One screen for the comments of every post: queues (Pending, Flagged, Approved, Spam, Trash, All,
 * Assigned to me, Due for review and one per custom stage), filters, search, bulk actions processed in
 * batches, inline quick reply, private notes, assignment with email, scheduled reviews and keyboard
 * shortcuts. Native comments stay the source of truth; extra data lives in comment meta.
 *
 * Hooks for other modules:
 *   filter mtdp_moderation_columns      key => [label, callback( WP_Comment ): escaped HTML]
 *   filter mtdp_moderation_bulk_actions key => label; handle with action "mtdp_moderation_bulk_{key}" ( $id, $value )
 *   action mtdp_quick_reply_tools       prints tools inside the quick reply box (JS event "mtdp:quickreply" on
 *                                       document with detail { id, box, textarea } when it opens)
 *   action mtdp_moderation_detail       ( WP_Comment ) prints extra sections in the comment detail panel
 *
 * REST: mtdp/v1/comments…
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Moderation.
 */
class MTDP_Moderation {

	const SLUG = 'matam-comments';

	/**
	 * Comment types that are not reader comments.
	 *
	 * @var string[]
	 */
	public static $skip_types = array( 'note', 'order_note', 'webhook_delivery', 'action_log' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'comments_clauses', array( __CLASS__, 'clauses' ), 10, 2 );
		add_action( 'mtdp_hourly', array( __CLASS__, 'due_reviews' ) );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		$pending = (int) get_comment_count()['awaiting_moderation'];
		$label   = __( 'Comments', 'matam-discussion-pro' );
		if ( $pending ) {
			$label .= ' <span class="awaiting-mod count-' . (int) $pending . '"><span class="pending-count">' . esc_html( number_format_i18n( $pending ) ) . '</span></span>';
		}
		Matam_Admin::add_page( self::SLUG, __( 'Comments', 'matam-discussion-pro' ), $label, 'moderate_comments', array( __CLASS__, 'screen' ), 50 );
	}

	/* ---------------------------------------------------------------------
	 * Queues, filters and the query.
	 * ------------------------------------------------------------------ */

	/**
	 * Queues: key => label.
	 *
	 * @return array
	 */
	public static function views() {
		$views = array(
			'pending'  => __( 'Pending', 'matam-discussion-pro' ),
			'flagged'  => __( 'Flagged', 'matam-discussion-pro' ),
			'approved' => __( 'Approved', 'matam-discussion-pro' ),
			'spam'     => __( 'Spam', 'matam-discussion-pro' ),
			'trash'    => __( 'Trash', 'matam-discussion-pro' ),
			'all'      => __( 'All', 'matam-discussion-pro' ),
			'mine'     => __( 'Assigned to me', 'matam-discussion-pro' ),
			'due'      => __( 'Due for review', 'matam-discussion-pro' ),
		);
		foreach ( MTDP_Stages::all() as $key => $s ) {
			$views[ 'stage-' . $key ] = $s['label'];
		}
		return $views;
	}

	/**
	 * Filter keys read from the request.
	 *
	 * @return array key => sanitizer type.
	 */
	public static function filter_keys() {
		return array(
			'view'     => 'key',
			's'        => 'text',
			'post'     => 'int',
			'author'   => 'text',
			'email'    => 'text',
			'from'     => 'date',
			'to'       => 'date',
			'status'   => 'key',
			'trust'    => 'key',
			'notes'    => 'key',
			'stage'    => 'key',
			'assignee' => 'key',
			'order'    => 'key',
			'per_page' => 'int',
			'paged'    => 'int',
		);
	}

	/**
	 * Clean filter values.
	 *
	 * @param array $in Raw values (already unslashed).
	 * @return array
	 */
	public static function clean_filters( $in ) {
		$out = array();
		foreach ( self::filter_keys() as $k => $type ) {
			$v = isset( $in[ $k ] ) && ! is_array( $in[ $k ] ) ? (string) $in[ $k ] : '';
			switch ( $type ) {
				case 'int':
					$v = absint( $v );
					break;
				case 'key':
					$v = sanitize_key( $v );
					break;
				case 'date':
					$v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
					break;
				default:
					$v = sanitize_text_field( $v );
			}
			$out[ $k ] = $v;
		}
		$views = self::views();
		if ( ! isset( $views[ $out['view'] ] ) ) {
			$out['view'] = 'pending';
		}
		$out['order']    = 'asc' === $out['order'] ? 'asc' : 'desc';
		$out['per_page'] = in_array( (int) $out['per_page'], array( 20, 50, 100, 200 ), true ) ? (int) $out['per_page'] : 20;
		$out['paged']    = max( 1, (int) $out['paged'] );
		return $out;
	}

	/**
	 * Filters from the current request ($_GET).
	 *
	 * @return array
	 */
	public static function request_filters() {
		$in = array();
		foreach ( array_keys( self::filter_keys() ) as $k ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only list filters, sanitized in clean_filters().
			$in[ $k ] = isset( $_GET[ $k ] ) && ! is_array( $_GET[ $k ] ) ? wp_unslash( $_GET[ $k ] ) : '';
		}
		return self::clean_filters( $in );
	}

	/**
	 * IDs of flagged comments: held by protection or reported by readers (open reports).
	 *
	 * @return int[]
	 */
	public static function flagged_ids() {
		global $wpdb;
		$reports = MTDP_Install::table( 'reports' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Live queue; reports is our own table.
		$ids = $wpdb->get_col( "SELECT m.comment_id FROM {$wpdb->commentmeta} m INNER JOIN {$wpdb->comments} c ON c.comment_ID = m.comment_id WHERE m.meta_key = '_mtdp_flags' AND c.comment_approved = '0' AND ( m.meta_value LIKE '%s:6:\"action\";s:4:\"hold\"%' OR m.meta_value LIKE '%s:6:\"action\";s:4:\"spam\"%' ) UNION SELECT r.comment_id FROM {$reports} r INNER JOIN {$wpdb->comments} c2 ON c2.comment_ID = r.comment_id WHERE r.status IN ('open','new','') AND c2.comment_approved IN ('0','1')" );
		return array_map( 'intval', (array) $ids );
	}

	/**
	 * WP_Comment_Query arguments for filters.
	 *
	 * @param array $f      Clean filters.
	 * @param bool  $paged  Limit to one page.
	 * @return array
	 */
	public static function query_args( $f, $paged = true ) {
		$args = array(
			'status'        => 'all',
			'type__not_in'  => self::$skip_types,
			'orderby'       => 'comment_date_gmt',
			'order'         => strtoupper( $f['order'] ),
			'meta_query'    => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Filters by our comment meta.
			'no_found_rows' => false,
		);
		$view = $f['view'];
		switch ( $view ) {
			case 'pending':
				$args['status'] = 'hold';
				break;
			case 'approved':
				$args['status'] = 'approve';
				break;
			case 'spam':
				$args['status'] = 'spam';
				break;
			case 'trash':
				$args['status'] = 'trash';
				break;
			case 'flagged':
				$ids                 = self::flagged_ids();
				$args['comment__in'] = $ids ? $ids : array( 0 );
				break;
			case 'mine':
				$args['meta_query'][] = array(
					'key'   => '_mtdp_assignee',
					'value' => get_current_user_id(),
					'type'  => 'NUMERIC',
				);
				break;
			case 'due':
				$args['meta_query'][] = array(
					'key'     => '_mtdp_review_at',
					'value'   => time(),
					'compare' => '<=',
					'type'    => 'NUMERIC',
				);
				break;
			default:
				if ( 0 === strpos( $view, 'stage-' ) ) {
					$args['meta_query'][] = array(
						'key'   => '_mtdp_stage',
						'value' => substr( $view, 6 ),
					);
				}
		}
		if ( in_array( $view, array( 'all', 'flagged', 'mine', 'due' ), true ) || 0 === strpos( $view, 'stage-' ) ) {
			$map = array(
				'pending'  => 'hold',
				'approved' => 'approve',
				'spam'     => 'spam',
				'trash'    => 'trash',
			);
			if ( isset( $map[ $f['status'] ] ) ) {
				$args['status'] = $map[ $f['status'] ];
			}
		}
		if ( '' !== $f['s'] ) {
			$args['search'] = $f['s'];
		}
		if ( $f['post'] ) {
			$args['post_id'] = $f['post'];
		}
		if ( '' !== $f['author'] ) {
			$args['mtdp_author_name'] = $f['author'];
		}
		if ( '' !== $f['email'] ) {
			$args['mtdp_email'] = $f['email'];
		}
		if ( '' !== $f['from'] || '' !== $f['to'] ) {
			$dq = array( 'inclusive' => true );
			if ( '' !== $f['from'] ) {
				$dq['after'] = $f['from'] . ' 00:00:00';
			}
			if ( '' !== $f['to'] ) {
				$dq['before'] = $f['to'] . ' 23:59:59';
			}
			$args['date_query'] = array( $dq );
		}
		$bands = MTDP_Trust::bands();
		if ( isset( $bands[ $f['trust'] ] ) ) {
			$args['meta_query'][] = array(
				'key'     => '_mtdp_trust',
				'value'   => array( $bands[ $f['trust'] ][1], $bands[ $f['trust'] ][2] ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			);
		}
		if ( 'with' === $f['notes'] ) {
			$args['meta_query'][] = array(
				'key'     => '_mtdp_note',
				'compare' => 'EXISTS',
			);
		} elseif ( 'without' === $f['notes'] ) {
			$args['meta_query'][] = array(
				'key'     => '_mtdp_note',
				'compare' => 'NOT EXISTS',
			);
		}
		if ( 'none' === $f['stage'] ) {
			$args['meta_query'][] = array(
				'key'     => '_mtdp_stage',
				'compare' => 'NOT EXISTS',
			);
		} elseif ( '' !== $f['stage'] ) {
			$args['meta_query'][] = array(
				'key'   => '_mtdp_stage',
				'value' => $f['stage'],
			);
		}
		if ( 'none' === $f['assignee'] ) {
			$args['meta_query'][] = array(
				'key'     => '_mtdp_assignee',
				'compare' => 'NOT EXISTS',
			);
		} elseif ( '' !== $f['assignee'] && ctype_digit( $f['assignee'] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_mtdp_assignee',
				'value' => (int) $f['assignee'],
				'type'  => 'NUMERIC',
			);
		}
		if ( ! $args['meta_query'] ) {
			unset( $args['meta_query'] );
		} elseif ( count( $args['meta_query'] ) > 1 ) {
			$args['meta_query']['relation'] = 'AND';
		}
		if ( $paged ) {
			$args['number'] = $f['per_page'];
			$args['paged']  = $f['paged'];
		}
		/**
		 * Change the comments dashboard query.
		 *
		 * @param array $args Query arguments.
		 * @param array $f    Filters.
		 */
		return (array) apply_filters( 'mtdp_moderation_query', $args, $f );
	}

	/**
	 * Name and email filters (partial match).
	 *
	 * @param array            $clauses Clauses.
	 * @param WP_Comment_Query $query   Query.
	 * @return array
	 */
	public static function clauses( $clauses, $query ) {
		global $wpdb;
		$qv = $query->query_vars;
		if ( ! empty( $qv['mtdp_author_name'] ) ) {
			$clauses['where'] .= $wpdb->prepare( " AND {$wpdb->comments}.comment_author LIKE %s", '%' . $wpdb->esc_like( $qv['mtdp_author_name'] ) . '%' );
		}
		if ( ! empty( $qv['mtdp_email'] ) ) {
			$clauses['where'] .= $wpdb->prepare( " AND {$wpdb->comments}.comment_author_email LIKE %s", '%' . $wpdb->esc_like( $qv['mtdp_email'] ) . '%' );
		}
		return $clauses;
	}

	/**
	 * Run the list query.
	 *
	 * @param array $f Clean filters.
	 * @return array comments, total, pages.
	 */
	public static function run( $f ) {
		$q        = new WP_Comment_Query();
		$comments = $q->query( self::query_args( $f ) );
		// Prime meta for all rows in one go.
		$ids = wp_list_pluck( $comments, 'comment_ID' );
		if ( $ids ) {
			update_meta_cache( 'comment', $ids );
		}
		return array(
			'comments' => $comments,
			'total'    => (int) $q->found_comments,
			'pages'    => (int) $q->max_num_pages,
		);
	}

	/**
	 * All matching IDs (for "select all matching").
	 *
	 * @param array $f Clean filters.
	 * @return int[]
	 */
	public static function all_ids( $f ) {
		$args           = self::query_args( $f, false );
		$args['fields'] = 'ids';
		$args['number'] = 20000;
		$q              = new WP_Comment_Query();
		return array_map( 'intval', (array) $q->query( $args ) );
	}

	/**
	 * Counts for every queue.
	 *
	 * @return array view => count.
	 */
	public static function counts() {
		global $wpdb;
		$skip = "'" . implode( "','", array_map( 'esc_sql', self::$skip_types ) ) . "'";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Live counts; $skip is a fixed escaped list.
		$rows = $wpdb->get_results( "SELECT comment_approved AS st, COUNT(*) AS n FROM {$wpdb->comments} WHERE comment_type NOT IN ({$skip}) GROUP BY comment_approved" );
		$by   = array();
		foreach ( (array) $rows as $r ) {
			$by[ (string) $r->st ] = (int) $r->n;
		}
		$out = array(
			'pending'  => isset( $by['0'] ) ? $by['0'] : 0,
			'approved' => isset( $by['1'] ) ? $by['1'] : 0,
			'spam'     => isset( $by['spam'] ) ? $by['spam'] : 0,
			'trash'    => isset( $by['trash'] ) ? $by['trash'] : 0,
			'flagged'  => count( self::flagged_ids() ),
		);
		$out['all'] = $out['pending'] + $out['approved'];
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live counts.
		$out['mine'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->commentmeta} m INNER JOIN {$wpdb->comments} c ON c.comment_ID = m.comment_id WHERE m.meta_key = '_mtdp_assignee' AND m.meta_value = %s AND c.comment_approved IN ('0','1')", (string) get_current_user_id() ) );
		$out['due']  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->commentmeta} m INNER JOIN {$wpdb->comments} c ON c.comment_ID = m.comment_id WHERE m.meta_key = '_mtdp_review_at' AND CAST(m.meta_value AS UNSIGNED) <= %d AND c.comment_approved IN ('0','1','spam')", time() ) );
		// phpcs:enable
		foreach ( MTDP_Stages::counts() as $k => $n ) {
			$out[ 'stage-' . $k ] = $n;
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Rows.
	 * ------------------------------------------------------------------ */

	/**
	 * Columns: key => [label, callback].
	 *
	 * @return array
	 */
	public static function columns() {
		$cols = array(
			'author'  => array(
				'label'    => __( 'Author', 'matam-discussion-pro' ),
				'callback' => array( __CLASS__, 'col_author' ),
			),
			'comment' => array(
				'label'    => __( 'Comment', 'matam-discussion-pro' ),
				'callback' => array( __CLASS__, 'col_comment' ),
			),
			'trust'   => array(
				'label'    => __( 'Trust', 'matam-discussion-pro' ),
				'callback' => array( 'MTDP_Trust', 'badge' ),
			),
			'post'    => array(
				'label'    => __( 'In response to', 'matam-discussion-pro' ),
				'callback' => array( __CLASS__, 'col_post' ),
			),
			'date'    => array(
				'label'    => __( 'Received', 'matam-discussion-pro' ),
				'callback' => array( __CLASS__, 'col_date' ),
			),
		);
		/**
		 * Columns of the comments dashboard.
		 *
		 * @param array $cols key => [label, callback( WP_Comment $c ): string escaped HTML].
		 */
		$cols = (array) apply_filters( 'mtdp_moderation_columns', $cols );
		foreach ( $cols as $k => $c ) {
			if ( ! is_array( $c ) || empty( $c['callback'] ) || ! is_callable( $c['callback'] ) ) {
				unset( $cols[ $k ] );
			}
		}
		return $cols;
	}

	/**
	 * Status key of a comment.
	 *
	 * @param WP_Comment $c Comment.
	 * @return string pending, approved, spam, trash.
	 */
	public static function status_key( $c ) {
		$map = array(
			'0'     => 'pending',
			'1'     => 'approved',
			'spam'  => 'spam',
			'trash' => 'trash',
		);
		return isset( $map[ (string) $c->comment_approved ] ) ? $map[ (string) $c->comment_approved ] : 'pending';
	}

	/**
	 * One table row.
	 *
	 * @param WP_Comment $c    Comment.
	 * @param array|null $cols Columns.
	 * @return string
	 */
	public static function row( $c, $cols = null ) {
		$cols   = null === $cols ? self::columns() : $cols;
		$status = self::status_key( $c );
		$html   = '<tr class="moderation-row is-' . esc_attr( $status ) . '" id="moderation-c' . (int) $c->comment_ID . '" data-id="' . (int) $c->comment_ID . '" data-status="' . esc_attr( $status ) . '" data-post="' . (int) $c->comment_post_ID . '" tabindex="-1">';
		$html  .= '<th scope="row" class="check-column moderation-cb"><input type="checkbox" class="moderation-check" value="' . (int) $c->comment_ID . '" aria-label="' . esc_attr(
			sprintf(
				/* translators: %s: comment author. */
				__( 'Select comment by %s', 'matam-discussion-pro' ),
				$c->comment_author
			)
		) . '" /></th>';
		foreach ( $cols as $key => $col ) {
			$html .= '<td class="moderation-col moderation-col--' . esc_attr( $key ) . '" data-label="' . esc_attr( $col['label'] ) . '">' . call_user_func( $col['callback'], $c ) . '</td>';
		}
		return $html . '</tr>';
	}

	/**
	 * Author column.
	 *
	 * @param WP_Comment $c Comment.
	 * @return string
	 */
	public static function col_author( $c ) {
		$html = '<div class="moderation-author">' . get_avatar( $c, 36, '', '', array( 'class' => 'moderation-avatar' ) ) . '<div><strong class="moderation-author__name">' . esc_html( '' !== $c->comment_author ? $c->comment_author : __( 'Anonymous', 'matam-discussion-pro' ) ) . '</strong>';
		if ( $c->user_id ) {
			$html .= ' <span class="matam-badge matam-badge--brand">' . esc_html__( 'Member', 'matam-discussion-pro' ) . '</span>';
		}
		if ( '' !== $c->comment_author_email ) {
			$html .= '<a class="moderation-author__line" href="' . esc_url( self::filter_url( array( 'email' => $c->comment_author_email ) ) ) . '" title="' . esc_attr__( 'Show all comments from this email', 'matam-discussion-pro' ) . '">' . esc_html( $c->comment_author_email ) . '</a>';
		}
		if ( '' !== $c->comment_author_url && 'http://' !== $c->comment_author_url ) {
			$html .= '<span class="moderation-author__line moderation-author__url">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $c->comment_author_url ) ) ) . '</span>';
		}
		if ( '' !== $c->comment_author_IP ) {
			$html .= '<a class="moderation-author__line moderation-author__ip" href="' . esc_url( self::filter_url( array( 's' => $c->comment_author_IP ) ) ) . '">' . esc_html( $c->comment_author_IP ) . '</a>';
		}
		return $html . '</div></div>';
	}

	/**
	 * Comment column: text, badges and row actions.
	 *
	 * @param WP_Comment $c Comment.
	 * @return string
	 */
	public static function col_comment( $c ) {
		$id     = (int) $c->comment_ID;
		$status = self::status_key( $c );
		$html   = '';
		if ( $c->comment_parent ) {
			$parent = get_comment( $c->comment_parent );
			if ( $parent ) {
				$html .= '<div class="moderation-inreply">' . esc_html(
					sprintf(
						/* translators: %s: author of the parent comment. */
						__( 'In reply to %s', 'matam-discussion-pro' ),
						$parent->comment_author
					)
				) . '</div>';
			}
		}
		$html  .= '<div class="moderation-badges">';
		$labels = array(
			'pending'  => array( __( 'Pending', 'matam-discussion-pro' ), 'warn' ),
			'approved' => array( __( 'Approved', 'matam-discussion-pro' ), 'ok' ),
			'spam'     => array( __( 'Spam', 'matam-discussion-pro' ), 'bad' ),
			'trash'    => array( __( 'Trash', 'matam-discussion-pro' ), '' ),
		);
		$html  .= '<span class="matam-badge moderation-status' . ( $labels[ $status ][1] ? ' matam-badge--' . $labels[ $status ][1] : '' ) . '">' . esc_html( $labels[ $status ][0] ) . '</span>';
		if ( in_array( $c->comment_type, array( 'pingback', 'trackback' ), true ) ) {
			$html .= '<span class="matam-badge">' . esc_html( ucfirst( $c->comment_type ) ) . '</span>';
		}
		$stage = get_comment_meta( $id, '_mtdp_stage', true );
		$s     = '' !== $stage ? MTDP_Stages::get( $stage ) : null;
		if ( $s ) {
			$html .= '<span class="matam-badge moderation-stage" style="--stage:' . esc_attr( $s['color'] ) . '">' . esc_html( $s['label'] ) . '</span>';
		}
		$flags = get_comment_meta( $id, '_mtdp_flags', true );
		if ( is_array( $flags ) ) {
			$serious = array_filter(
				$flags,
				static function ( $f ) {
					return isset( $f['action'] ) && in_array( $f['action'], array( 'hold', 'spam', 'reject' ), true );
				}
			);
			if ( $serious ) {
				$html .= '<span class="matam-badge matam-badge--bad moderation-flag" title="' . esc_attr( implode( "\n", wp_list_pluck( $serious, 'label' ) ) ) . '">⚑ ' . esc_html( wp_html_excerpt( reset( $serious )['label'], 48, '…' ) ) . ( count( $serious ) > 1 ? ' +' . ( count( $serious ) - 1 ) : '' ) . '</span>';
			}
		}
		$reports = self::open_reports( $id );
		if ( $reports ) {
			/* translators: %d: number of reports. */
			$html .= '<span class="matam-badge matam-badge--bad">' . esc_html( sprintf( _n( '%d report', '%d reports', $reports, 'matam-discussion-pro' ), $reports ) ) . '</span>';
		}
		$assignee = (int) get_comment_meta( $id, '_mtdp_assignee', true );
		if ( $assignee ) {
			$u = get_userdata( $assignee );
			if ( $u ) {
				/* translators: %s: user name. */
				$html .= '<span class="matam-badge matam-badge--brand moderation-assignee">' . esc_html( sprintf( __( '→ %s', 'matam-discussion-pro' ), $u->display_name ) ) . '</span>';
			}
		}
		$review = (int) get_comment_meta( $id, '_mtdp_review_at', true );
		if ( $review ) {
			$due   = $review <= time();
			$html .= '<span class="matam-badge ' . ( $due ? 'matam-badge--warn' : '' ) . ' moderation-review">' . esc_html(
				$due ? __( 'Review due', 'matam-discussion-pro' ) : sprintf(
					/* translators: %s: date. */
					__( 'Review %s', 'matam-discussion-pro' ),
					wp_date( 'M j, H:i', $review )
				)
			) . '</span>';
		}
		$notes = get_comment_meta( $id, '_mtdp_note', true );
		if ( is_array( $notes ) && $notes ) {
			/* translators: %d: number of notes. */
			$html .= '<span class="matam-badge moderation-notes-count" title="' . esc_attr( wp_html_excerpt( end( $notes )['text'], 200, '…' ) ) . '">✎ ' . esc_html( sprintf( _n( '%d note', '%d notes', count( $notes ), 'matam-discussion-pro' ), count( $notes ) ) ) . '</span>';
		}
		$html .= '</div>';
		$text  = get_comment_text( $c );
		$html .= '<div class="moderation-text">' . wp_kses_post( wpautop( make_clickable( $text ) ) ) . '</div>';

		// Row actions.
		$acts = array();
		if ( 'approved' !== $status && 'trash' !== $status && 'spam' !== $status ) {
			$acts[] = array( 'approve', __( 'Approve', 'matam-discussion-pro' ), 'ok', 'a' );
		}
		if ( 'approved' === $status ) {
			$acts[] = array( 'unapprove', __( 'Unapprove', 'matam-discussion-pro' ), 'warn', 'u' );
		}
		if ( 'trash' !== $status && 'spam' !== $status ) {
			$acts[] = array( 'reply', __( 'Reply', 'matam-discussion-pro' ), '', 'r' );
		}
		$acts[] = array( 'details', __( 'Details & notes', 'matam-discussion-pro' ), '', 'd' );
		if ( 'spam' === $status ) {
			$acts[] = array( 'unspam', __( 'Not spam', 'matam-discussion-pro' ), 'ok', '' );
		} elseif ( 'trash' !== $status ) {
			$acts[] = array( 'spam', __( 'Spam', 'matam-discussion-pro' ), 'bad', 's' );
		}
		if ( 'trash' === $status ) {
			$acts[] = array( 'untrash', __( 'Restore', 'matam-discussion-pro' ), 'ok', '' );
		} elseif ( 'spam' !== $status ) {
			$acts[] = array( 'trash', __( 'Trash', 'matam-discussion-pro' ), 'bad', 't' );
		}
		if ( 'trash' === $status || 'spam' === $status ) {
			$acts[] = array( 'delete', __( 'Delete permanently', 'matam-discussion-pro' ), 'bad', '' );
		}
		$html .= '<div class="moderation-actions">';
		foreach ( $acts as $a ) {
			$html .= '<button type="button" class="moderation-act' . ( $a[2] ? ' moderation-act--' . $a[2] : '' ) . '" data-act="' . esc_attr( $a[0] ) . '"' . ( $a[3] ? ' aria-keyshortcuts="' . esc_attr( $a[3] ) . '" title="' . esc_attr( $a[1] . ' (' . $a[3] . ')' ) . '"' : '' ) . '>' . esc_html( $a[1] ) . '</button>';
		}
		$html .= '<a class="moderation-act" href="' . esc_url( admin_url( 'comment.php?action=editcomment&c=' . $id ) ) . '">' . esc_html__( 'Edit', 'matam-discussion-pro' ) . '</a>';
		if ( 'approved' === $status ) {
			$html .= '<a class="moderation-act" href="' . esc_url( get_comment_link( $c ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'matam-discussion-pro' ) . '</a>';
		}
		return $html . '</div>';
	}

	/**
	 * Post column.
	 *
	 * @param WP_Comment $c Comment.
	 * @return string
	 */
	public static function col_post( $c ) {
		$post = get_post( $c->comment_post_ID );
		if ( ! $post ) {
			return '<span class="matam-muted">' . esc_html__( '(no post)', 'matam-discussion-pro' ) . '</span>';
		}
		$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'matam-discussion-pro' );
		$html  = '<a class="moderation-post" href="' . esc_url( self::filter_url( array( 'post' => $post->ID ) ) ) . '" title="' . esc_attr__( 'Show comments on this article', 'matam-discussion-pro' ) . '">' . esc_html( $title ) . '</a>';
		$html .= '<div class="moderation-post__meta"><span class="matam-muted">' . esc_html(
			sprintf(
				/* translators: %s: number of comments. */
				_n( '%s comment', '%s comments', (int) $post->comment_count, 'matam-discussion-pro' ),
				number_format_i18n( (int) $post->comment_count )
			)
		) . '</span>';
		if ( 'publish' === $post->post_status ) {
			$html .= ' · <a href="' . esc_url( get_permalink( $post ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'matam-discussion-pro' ) . '</a>';
		}
		return $html . '</div>';
	}

	/**
	 * Date column.
	 *
	 * @param WP_Comment $c Comment.
	 * @return string
	 */
	public static function col_date( $c ) {
		$ts = strtotime( $c->comment_date_gmt . ' UTC' );
		return '<time datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '" title="' . esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) ) . '">' . esc_html(
			sprintf(
				/* translators: %s: time difference such as "2 hours". */
				__( '%s ago', 'matam-discussion-pro' ),
				human_time_diff( $ts )
			)
		) . '</time><div class="matam-muted">' . esc_html( wp_date( get_option( 'date_format' ), $ts ) ) . '</div>';
	}

	/**
	 * Number of open reports on a comment.
	 *
	 * @param int $id Comment.
	 * @return int
	 */
	public static function open_reports( $id ) {
		global $wpdb;
		static $cache = null;
		if ( null === $cache ) {
			$t = MTDP_Install::table( 'reports' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table, read once per request.
			$rows  = $wpdb->get_results( "SELECT comment_id, COUNT(*) AS n FROM {$t} WHERE status IN ('open','new','') GROUP BY comment_id" );
			$cache = array();
			foreach ( (array) $rows as $r ) {
				$cache[ (int) $r->comment_id ] = (int) $r->n;
			}
		}
		return isset( $cache[ (int) $id ] ) ? $cache[ (int) $id ] : 0;
	}

	/**
	 * Dashboard URL with filters.
	 *
	 * @param array $args Filters.
	 * @return string
	 */
	public static function filter_url( $args ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG, 'view' => 'all' ), $args ), admin_url( 'admin.php' ) );
	}

	/* ---------------------------------------------------------------------
	 * Screen.
	 * ------------------------------------------------------------------ */

	/**
	 * Moderators who can be assigned.
	 *
	 * @return WP_User[]
	 */
	public static function moderators() {
		return get_users(
			array(
				'capability' => 'moderate_comments',
				'fields'     => array( 'ID', 'display_name', 'user_email' ),
				'number'     => 300,
				'orderby'    => 'display_name',
			)
		);
	}

	/**
	 * Assets.
	 */
	public static function assets() {
		if ( ! Matam_Admin::is_screen( array( self::SLUG ) ) ) {
			return;
		}
		wp_enqueue_style( 'mtdp-moderation', MTDP_URL . 'assets/css/moderation.css', array( 'matam-admin' ), mtdp_asset_version( 'assets/css/moderation.css' ) );
		wp_enqueue_script( 'mtdp-moderation', MTDP_URL . 'assets/js/moderation.js', array( 'matam-admin' ), mtdp_asset_version( 'assets/js/moderation.js' ), true );
		$bulk = self::bulk_actions();
		wp_localize_script(
			'mtdp-moderation',
			'mtdpMod',
			array(
				'rest'  => esc_url_raw( rest_url( 'mtdp/v1/' ) ),
				'batch' => 50,
				'bulk'  => $bulk,
				'i18n'  => array(
					'error'        => __( 'Something went wrong. Please try again.', 'matam-discussion-pro' ),
					/* translators: %d: number of comments. */
					'selected'     => __( '%d selected', 'matam-discussion-pro' ),
					/* translators: %d: number of comments. */
					'selectAll'    => __( 'Select all %d matching comments', 'matam-discussion-pro' ),
					'loadingIds'   => __( 'Finding the matching comments…', 'matam-discussion-pro' ),
					/* translators: 1: done, 2: total. */
					'progress'     => __( '%1$d of %2$d done', 'matam-discussion-pro' ),
					/* translators: %d: number of comments. */
					'finished'     => __( 'Done: %d comments updated.', 'matam-discussion-pro' ),
					/* translators: %d: number of comments. */
					'confirmDelete' => __( 'Delete %d comments permanently? This cannot be undone.', 'matam-discussion-pro' ),
					'chooseAction' => __( 'Choose what to do first.', 'matam-discussion-pro' ),
					'chooseSome'   => __( 'Select some comments first.', 'matam-discussion-pro' ),
					'replyEmpty'   => __( 'Write your reply first.', 'matam-discussion-pro' ),
					'replied'      => __( 'Reply posted.', 'matam-discussion-pro' ),
					'saved'        => __( 'Saved.', 'matam-discussion-pro' ),
					'approved'     => __( 'Approved.', 'matam-discussion-pro' ),
					'updated'      => __( 'Updated.', 'matam-discussion-pro' ),
					'noteEmpty'    => __( 'Write a note first.', 'matam-discussion-pro' ),
					'ruleAdded'    => __( 'Rule added.', 'matam-discussion-pro' ),
					'checking'     => __( 'Asking AI…', 'matam-discussion-pro' ),
					'empty'        => __( 'Nothing here. Nice work!', 'matam-discussion-pro' ),
					'loading'      => __( 'Loading…', 'matam-discussion-pro' ),
				),
			)
		);
	}

	/**
	 * Bulk actions: key => [label, value type].
	 *
	 * @return array
	 */
	public static function bulk_actions() {
		$out = array(
			'approve'   => array( __( 'Approve', 'matam-discussion-pro' ), '' ),
			'unapprove' => array( __( 'Unapprove', 'matam-discussion-pro' ), '' ),
			'spam'      => array( __( 'Mark as spam', 'matam-discussion-pro' ), '' ),
			'unspam'    => array( __( 'Not spam', 'matam-discussion-pro' ), '' ),
			'trash'     => array( __( 'Move to trash', 'matam-discussion-pro' ), '' ),
			'untrash'   => array( __( 'Restore from trash', 'matam-discussion-pro' ), '' ),
			'delete'    => array( __( 'Delete permanently', 'matam-discussion-pro' ), 'confirm' ),
			'assign'    => array( __( 'Assign to…', 'matam-discussion-pro' ), 'user' ),
			'stage'     => array( __( 'Set stage…', 'matam-discussion-pro' ), 'stage' ),
			'review'    => array( __( 'Schedule a review…', 'matam-discussion-pro' ), 'datetime' ),
			'reviewed'  => array( __( 'Mark as reviewed', 'matam-discussion-pro' ), '' ),
			'note'      => array( __( 'Add a note…', 'matam-discussion-pro' ), 'text' ),
			'dismiss'   => array( __( 'Dismiss reports', 'matam-discussion-pro' ), '' ),
		);
		/**
		 * Extra bulk actions: key => label. Handle each comment with the
		 * "mtdp_moderation_bulk_{key}" action ( int $comment_id, string $value ).
		 *
		 * @param array $extra key => label.
		 */
		$extra = (array) apply_filters( 'mtdp_moderation_bulk_actions', array() );
		foreach ( $extra as $k => $label ) {
			$k = sanitize_key( $k );
			if ( ! isset( $out[ $k ] ) ) {
				$out[ $k ] = array( (string) $label, '' );
			}
		}
		return $out;
	}

	/**
	 * The screen.
	 */
	public static function screen() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			return;
		}
		$f    = self::request_filters();
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'pending'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab choice.
		$open = isset( $_GET['open'] ) ? absint( $_GET['open'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Opens a comment's details.
		$actions  = '<button type="button" class="button" data-moderation-open="moderation-export">' . esc_html__( 'Export CSV', 'matam-discussion-pro' ) . '</button>';
		$actions .= '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=matam-protection' ) ) . '">' . esc_html__( 'Protection', 'matam-discussion-pro' ) . '</a>';
		$actions .= '<button type="button" class="button moderation-keys-btn" data-moderation-open="moderation-keys" title="' . esc_attr__( 'Keyboard shortcuts', 'matam-discussion-pro' ) . '">⌨ <span class="screen-reader-text">' . esc_html__( 'Keyboard shortcuts', 'matam-discussion-pro' ) . '</span></button>';
		?>
		<div class="wrap matam-wrap moderation-wrap" data-open="<?php echo (int) $open; ?>">
			<?php Matam_Admin::header( __( 'Comments', 'matam-discussion-pro' ), __( 'Every comment on every article, in one place. Approve, reply, assign and keep notes.', 'matam-discussion-pro' ), $actions ); ?>
			<?php
			if ( 'history' === $view ) {
				self::tabs( 'history', self::counts() );
				MTDP_Comment_Log::screen();
				echo '</div>';
				return;
			}
			if ( 'stages' === $view ) {
				self::tabs( 'stages', self::counts() );
				MTDP_Stages::editor();
				echo '</div>';
				return;
			}
			$res    = self::run( $f );
			$counts = self::counts();
			self::tabs( $f['view'], $counts );
			self::filters_form( $f );
			$cols = self::columns();
			?>
			<div class="moderation-bulkbar" id="moderation-bulkbar">
				<label class="moderation-bulkbar__all"><input type="checkbox" id="moderation-check-all" /> <span class="screen-reader-text"><?php esc_html_e( 'Select all on this page', 'matam-discussion-pro' ); ?></span></label>
				<span class="moderation-bulkbar__count" id="moderation-selcount"></span>
				<button type="button" class="button-link moderation-bulkbar__matching" id="moderation-select-matching" hidden data-total="<?php echo (int) $res['total']; ?>"></button>
				<select id="moderation-bulk-action" aria-label="<?php esc_attr_e( 'Bulk action', 'matam-discussion-pro' ); ?>">
					<option value=""><?php esc_html_e( 'Bulk actions', 'matam-discussion-pro' ); ?></option>
					<?php foreach ( self::bulk_actions() as $k => $a ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" data-type="<?php echo esc_attr( $a[1] ); ?>"><?php echo esc_html( $a[0] ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="moderation-bulk-user" class="moderation-bulk-value" data-for="user" hidden aria-label="<?php esc_attr_e( 'Assign to', 'matam-discussion-pro' ); ?>">
					<option value="0"><?php esc_html_e( 'Nobody (unassign)', 'matam-discussion-pro' ); ?></option>
					<?php foreach ( self::moderators() as $u ) : ?>
						<option value="<?php echo (int) $u->ID; ?>"><?php echo esc_html( $u->display_name ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="moderation-bulk-stage" class="moderation-bulk-value" data-for="stage" hidden aria-label="<?php esc_attr_e( 'Stage', 'matam-discussion-pro' ); ?>">
					<option value=""><?php esc_html_e( 'No stage', 'matam-discussion-pro' ); ?></option>
					<?php foreach ( MTDP_Stages::all() as $k => $s ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $s['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="datetime-local" id="moderation-bulk-datetime" class="moderation-bulk-value" data-for="datetime" hidden aria-label="<?php esc_attr_e( 'Review on', 'matam-discussion-pro' ); ?>" value="<?php echo esc_attr( wp_date( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS ) ); ?>" />
				<input type="text" id="moderation-bulk-text" class="moderation-bulk-value" data-for="text" hidden placeholder="<?php esc_attr_e( 'Your note', 'matam-discussion-pro' ); ?>" aria-label="<?php esc_attr_e( 'Note', 'matam-discussion-pro' ); ?>" />
				<button type="button" class="button button-primary" id="moderation-bulk-apply"><?php esc_html_e( 'Apply', 'matam-discussion-pro' ); ?></button>
				<span class="moderation-bulkbar__total matam-muted" id="moderation-total">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: number of comments. */
							_n( '%s comment', '%s comments', $res['total'], 'matam-discussion-pro' ),
							number_format_i18n( $res['total'] )
						)
					);
					?>
				</span>
			</div>
			<div class="matam-card matam-card--flush moderation-tablewrap">
				<table class="matam-table moderation-table" id="moderation-table">
					<thead><tr><td class="check-column moderation-cb"></td>
					<?php foreach ( $cols as $k => $col ) : ?>
						<th scope="col" class="moderation-col--<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $col['label'] ); ?></th>
					<?php endforeach; ?>
					</tr></thead>
					<tbody id="moderation-rows">
						<?php echo self::rows_html( $res['comments'], $cols ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts in row(). ?>
					</tbody>
				</table>
			</div>
			<div class="moderation-pages" id="moderation-pages"><?php echo self::pagination( $res['pages'], $f['paged'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links() output. ?></div>
			<?php self::templates( $f ); ?>
		</div>
		<?php
	}

	/**
	 * Rows or an empty message.
	 *
	 * @param WP_Comment[] $comments Comments.
	 * @param array        $cols     Columns.
	 * @return string
	 */
	public static function rows_html( $comments, $cols ) {
		if ( ! $comments ) {
			return '<tr class="moderation-empty"><td colspan="' . ( count( $cols ) + 1 ) . '"><div class="matam-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><p>' . esc_html__( 'Nothing here. Nice work!', 'matam-discussion-pro' ) . '</p></div></td></tr>';
		}
		$html = '';
		foreach ( $comments as $c ) {
			$html .= self::row( $c, $cols );
		}
		return $html;
	}

	/**
	 * Pagination links.
	 *
	 * @param int $pages   Pages.
	 * @param int $current Current page.
	 * @param string $base Base URL.
	 * @return string
	 */
	public static function pagination( $pages, $current, $base = '' ) {
		if ( $pages < 2 ) {
			return '';
		}
		$base = '' !== $base ? $base : remove_query_arg( array( 'paged', 'open', 'matam_msg' ) );
		return (string) paginate_links(
			array(
				'base'      => add_query_arg( 'paged', '%#%', $base ),
				'format'    => '',
				'current'   => $current,
				'total'     => $pages,
				'mid_size'  => 1,
				'prev_text' => '‹',
				'next_text' => '›',
			)
		);
	}

	/**
	 * Queue tabs.
	 *
	 * @param string $active Active view.
	 * @param array  $counts Counts.
	 */
	private static function tabs( $active, $counts ) {
		$base = admin_url( 'admin.php?page=' . self::SLUG );
		echo '<nav class="matam-tabs moderation-tabs" id="moderation-tabs">';
		foreach ( self::views() as $k => $label ) {
			$n   = isset( $counts[ $k ] ) ? (int) $counts[ $k ] : 0;
			$cls = $k === $active ? 'is-active' : '';
			if ( 0 === strpos( $k, 'stage-' ) ) {
				$s    = MTDP_Stages::get( substr( $k, 6 ) );
				$cls .= ' moderation-tab--stage';
				echo '<a class="' . esc_attr( $cls ) . '" style="--stage:' . esc_attr( $s ? $s['color'] : '#667085' ) . '" href="' . esc_url( add_query_arg( 'view', $k, $base ) ) . '" data-view="' . esc_attr( $k ) . '">' . esc_html( $label ) . ' <span class="moderation-count">' . esc_html( number_format_i18n( $n ) ) . '</span></a>';
				continue;
			}
			$hot = in_array( $k, array( 'pending', 'flagged', 'due', 'mine' ), true ) && $n > 0 ? ' is-hot' : '';
			echo '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( add_query_arg( 'view', $k, $base ) ) . '" data-view="' . esc_attr( $k ) . '">' . esc_html( $label ) . ( 'all' !== $k || $n ? ' <span class="moderation-count' . esc_attr( $hot ) . '">' . esc_html( number_format_i18n( $n ) ) . '</span>' : '' ) . '</a>';
		}
		echo '<span class="moderation-tabs__spacer"></span>';
		echo '<a class="' . ( 'history' === $active ? 'is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'view', 'history', $base ) ) . '">' . esc_html__( 'History', 'matam-discussion-pro' ) . '</a>';
		echo '<a class="' . ( 'stages' === $active ? 'is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'view', 'stages', $base ) ) . '">' . esc_html__( 'Stages', 'matam-discussion-pro' ) . '</a>';
		echo '</nav>';
	}

	/**
	 * Filters form.
	 *
	 * @param array $f Filters.
	 */
	private static function filters_form( $f ) {
		global $wpdb;
		// Articles with comments, most discussed first.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Short list for the article filter.
		$posts = $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE comment_count > 0 AND post_type NOT IN ('revision','attachment') ORDER BY comment_count DESC LIMIT 150" );
		$has_more = '' !== $f['author'] || '' !== $f['email'] || '' !== $f['from'] || '' !== $f['to'] || '' !== $f['trust'] || '' !== $f['notes'] || '' !== $f['stage'] || '' !== $f['assignee'] || '' !== $f['status'];
		$status_ok = in_array( $f['view'], array( 'all', 'flagged', 'mine', 'due' ), true ) || 0 === strpos( $f['view'], 'stage-' );
		?>
		<form method="get" class="moderation-filters" id="moderation-filters">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<input type="hidden" name="view" value="<?php echo esc_attr( $f['view'] ); ?>" />
			<div class="matam-toolbar">
				<input type="search" name="s" value="<?php echo esc_attr( $f['s'] ); ?>" placeholder="<?php esc_attr_e( 'Search text, name, email or IP', 'matam-discussion-pro' ); ?>" aria-label="<?php esc_attr_e( 'Search comments', 'matam-discussion-pro' ); ?>" class="moderation-search" />
				<select name="post" aria-label="<?php esc_attr_e( 'Article', 'matam-discussion-pro' ); ?>" class="moderation-postsel">
					<option value="0"><?php esc_html_e( 'All articles', 'matam-discussion-pro' ); ?></option>
					<?php
					$found = false;
					foreach ( (array) $posts as $p ) :
						$found = $found || (int) $p->ID === $f['post'];
						?>
						<option value="<?php echo (int) $p->ID; ?>" <?php selected( $f['post'], (int) $p->ID ); ?>><?php echo esc_html( wp_html_excerpt( '' !== $p->post_title ? $p->post_title : '#' . $p->ID, 60, '…' ) ); ?></option>
					<?php endforeach; ?>
					<?php if ( $f['post'] && ! $found ) : ?>
						<option value="<?php echo (int) $f['post']; ?>" selected><?php echo esc_html( get_the_title( $f['post'] ) ); ?></option>
					<?php endif; ?>
				</select>
				<button type="button" class="button moderation-more" aria-expanded="<?php echo $has_more ? 'true' : 'false'; ?>" aria-controls="moderation-morefilters"><?php esc_html_e( 'More filters', 'matam-discussion-pro' ); ?></button>
				<select name="per_page" aria-label="<?php esc_attr_e( 'Comments per page', 'matam-discussion-pro' ); ?>">
					<?php foreach ( array( 20, 50, 100, 200 ) as $n ) : ?>
						<option value="<?php echo (int) $n; ?>" <?php selected( $f['per_page'], $n ); ?>>
							<?php
							/* translators: %d: number per page. */
							echo esc_html( sprintf( __( '%d per page', 'matam-discussion-pro' ), $n ) );
							?>
						</option>
					<?php endforeach; ?>
				</select>
				<select name="order" aria-label="<?php esc_attr_e( 'Order', 'matam-discussion-pro' ); ?>">
					<option value="desc" <?php selected( $f['order'], 'desc' ); ?>><?php esc_html_e( 'Newest first', 'matam-discussion-pro' ); ?></option>
					<option value="asc" <?php selected( $f['order'], 'asc' ); ?>><?php esc_html_e( 'Oldest first', 'matam-discussion-pro' ); ?></option>
				</select>
				<button class="button button-primary"><?php esc_html_e( 'Filter', 'matam-discussion-pro' ); ?></button>
				<?php if ( $has_more || '' !== $f['s'] || $f['post'] ) : ?>
					<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&view=' . $f['view'] ) ); ?>"><?php esc_html_e( 'Clear filters', 'matam-discussion-pro' ); ?></a>
				<?php endif; ?>
			</div>
			<div class="moderation-morefilters" id="moderation-morefilters" <?php echo $has_more ? '' : 'hidden'; ?>>
				<label><?php esc_html_e( 'Name', 'matam-discussion-pro' ); ?><input type="text" name="author" value="<?php echo esc_attr( $f['author'] ); ?>" /></label>
				<label><?php esc_html_e( 'Email', 'matam-discussion-pro' ); ?><input type="text" name="email" value="<?php echo esc_attr( $f['email'] ); ?>" /></label>
				<label><?php esc_html_e( 'From', 'matam-discussion-pro' ); ?><input type="date" name="from" value="<?php echo esc_attr( $f['from'] ); ?>" /></label>
				<label><?php esc_html_e( 'To', 'matam-discussion-pro' ); ?><input type="date" name="to" value="<?php echo esc_attr( $f['to'] ); ?>" /></label>
				<?php if ( $status_ok ) : ?>
				<label><?php esc_html_e( 'Status', 'matam-discussion-pro' ); ?><select name="status">
					<option value=""><?php esc_html_e( 'Pending and approved', 'matam-discussion-pro' ); ?></option>
					<option value="pending" <?php selected( $f['status'], 'pending' ); ?>><?php esc_html_e( 'Pending', 'matam-discussion-pro' ); ?></option>
					<option value="approved" <?php selected( $f['status'], 'approved' ); ?>><?php esc_html_e( 'Approved', 'matam-discussion-pro' ); ?></option>
					<option value="spam" <?php selected( $f['status'], 'spam' ); ?>><?php esc_html_e( 'Spam', 'matam-discussion-pro' ); ?></option>
					<option value="trash" <?php selected( $f['status'], 'trash' ); ?>><?php esc_html_e( 'Trash', 'matam-discussion-pro' ); ?></option>
				</select></label>
				<?php endif; ?>
				<label><?php esc_html_e( 'Trust', 'matam-discussion-pro' ); ?><select name="trust">
					<option value=""><?php esc_html_e( 'Any', 'matam-discussion-pro' ); ?></option>
					<?php foreach ( MTDP_Trust::bands() as $k => $b ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['trust'], $k ); ?>><?php echo esc_html( $b[0] ); ?></option>
					<?php endforeach; ?>
				</select></label>
				<label><?php esc_html_e( 'Notes', 'matam-discussion-pro' ); ?><select name="notes">
					<option value=""><?php esc_html_e( 'Any', 'matam-discussion-pro' ); ?></option>
					<option value="with" <?php selected( $f['notes'], 'with' ); ?>><?php esc_html_e( 'Has notes', 'matam-discussion-pro' ); ?></option>
					<option value="without" <?php selected( $f['notes'], 'without' ); ?>><?php esc_html_e( 'No notes', 'matam-discussion-pro' ); ?></option>
				</select></label>
				<label><?php esc_html_e( 'Stage', 'matam-discussion-pro' ); ?><select name="stage">
					<option value=""><?php esc_html_e( 'Any', 'matam-discussion-pro' ); ?></option>
					<option value="none" <?php selected( $f['stage'], 'none' ); ?>><?php esc_html_e( 'No stage', 'matam-discussion-pro' ); ?></option>
					<?php foreach ( MTDP_Stages::all() as $k => $s ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['stage'], $k ); ?>><?php echo esc_html( $s['label'] ); ?></option>
					<?php endforeach; ?>
				</select></label>
				<label><?php esc_html_e( 'Assigned to', 'matam-discussion-pro' ); ?><select name="assignee">
					<option value=""><?php esc_html_e( 'Anyone', 'matam-discussion-pro' ); ?></option>
					<option value="none" <?php selected( $f['assignee'], 'none' ); ?>><?php esc_html_e( 'Nobody', 'matam-discussion-pro' ); ?></option>
					<?php foreach ( self::moderators() as $u ) : ?>
						<option value="<?php echo (int) $u->ID; ?>" <?php selected( $f['assignee'], (string) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option>
					<?php endforeach; ?>
				</select></label>
			</div>
		</form>
		<?php
	}

	/**
	 * Hidden templates: quick reply box, detail panel, progress, export, shortcuts.
	 *
	 * @param array $f Filters.
	 */
	private static function templates( $f ) {
		?>
		<template id="moderation-reply-tpl">
			<tr class="moderation-replyrow"><td colspan="<?php echo count( self::columns() ) + 1; ?>">
				<div class="moderation-reply" role="group" aria-label="<?php esc_attr_e( 'Quick reply', 'matam-discussion-pro' ); ?>">
					<label class="moderation-reply__label"><?php esc_html_e( 'Your reply', 'matam-discussion-pro' ); ?> <span class="matam-muted moderation-reply__to"></span></label>
					<textarea class="moderation-reply__text widefat" rows="4"></textarea>
					<div class="moderation-reply__tools">
						<?php
						/**
						 * Tools inside the quick reply box (for example an AI reply assistant).
						 * When the box opens, JS fires the "mtdp:quickreply" event on document with
						 * detail { id: commentId, box: element, textarea: element }.
						 */
						do_action( 'mtdp_quick_reply_tools' );
						?>
					</div>
					<div class="moderation-reply__foot">
						<span class="matam-muted moderation-reply__hint"><?php esc_html_e( 'Ctrl+Enter to send. Replying approves the comment.', 'matam-discussion-pro' ); ?></span>
						<button type="button" class="button moderation-reply__cancel"><?php esc_html_e( 'Cancel', 'matam-discussion-pro' ); ?></button>
						<button type="button" class="button button-primary moderation-reply__send"><?php esc_html_e( 'Reply and approve', 'matam-discussion-pro' ); ?></button>
					</div>
				</div>
			</td></tr>
		</template>

		<div class="matam-modal moderation-drawer" id="moderation-detail" aria-hidden="true">
			<div class="matam-modal__box" role="dialog" aria-modal="true" aria-labelledby="moderation-detail-title">
				<div class="matam-modal__head"><h2 id="moderation-detail-title"><?php esc_html_e( 'Comment details', 'matam-discussion-pro' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-discussion-pro' ); ?>">×</button></div>
				<div class="matam-modal__body" id="moderation-detail-body"></div>
			</div>
		</div>

		<div class="matam-modal" id="moderation-progress">
			<div class="matam-modal__box moderation-progressbox" role="dialog" aria-modal="true" aria-labelledby="moderation-progress-title">
				<div class="matam-modal__head"><h2 id="moderation-progress-title"><?php esc_html_e( 'Working on it…', 'matam-discussion-pro' ); ?></h2></div>
				<div class="matam-modal__body">
					<div class="matam-bar"><span id="moderation-progress-bar" style="width:0"></span></div>
					<p id="moderation-progress-text" class="matam-muted" aria-live="polite"></p>
				</div>
				<div class="matam-modal__foot"><button type="button" class="button" id="moderation-progress-stop"><?php esc_html_e( 'Stop', 'matam-discussion-pro' ); ?></button><button type="button" class="button button-primary" id="moderation-progress-close" hidden data-matam-close><?php esc_html_e( 'Close', 'matam-discussion-pro' ); ?></button></div>
			</div>
		</div>

		<?php
		if ( class_exists( 'MTDP_Export' ) ) {
			MTDP_Export::modal( $f );
		}
		?>

		<div class="matam-modal" id="moderation-keys">
			<div class="matam-modal__box moderation-keysbox" role="dialog" aria-modal="true" aria-labelledby="moderation-keys-title">
				<div class="matam-modal__head"><h2 id="moderation-keys-title"><?php esc_html_e( 'Keyboard shortcuts', 'matam-discussion-pro' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-discussion-pro' ); ?>">×</button></div>
				<div class="matam-modal__body">
					<dl class="moderation-keys">
						<dt><kbd>j</kbd> / <kbd>k</kbd></dt><dd><?php esc_html_e( 'Next / previous comment', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>a</kbd></dt><dd><?php esc_html_e( 'Approve', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>u</kbd></dt><dd><?php esc_html_e( 'Unapprove', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>s</kbd></dt><dd><?php esc_html_e( 'Spam', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>t</kbd></dt><dd><?php esc_html_e( 'Trash', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>r</kbd></dt><dd><?php esc_html_e( 'Reply', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>d</kbd> / <kbd>Enter</kbd></dt><dd><?php esc_html_e( 'Details and notes', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>x</kbd></dt><dd><?php esc_html_e( 'Select / unselect', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>/</kbd></dt><dd><?php esc_html_e( 'Search', 'matam-discussion-pro' ); ?></dd>
						<dt><kbd>?</kbd></dt><dd><?php esc_html_e( 'This help', 'matam-discussion-pro' ); ?></dd>
					</dl>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Detail panel HTML.
	 *
	 * @param WP_Comment $c Comment.
	 * @return string
	 */
	public static function detail_html( $c ) {
		$id       = (int) $c->comment_ID;
		$post     = get_post( $c->comment_post_ID );
		$flags    = get_comment_meta( $id, '_mtdp_flags', true );
		$notes    = get_comment_meta( $id, '_mtdp_note', true );
		$stage    = (string) get_comment_meta( $id, '_mtdp_stage', true );
		$assignee = (int) get_comment_meta( $id, '_mtdp_assignee', true );
		$review   = (int) get_comment_meta( $id, '_mtdp_review_at', true );
		$spam     = get_comment_meta( $id, '_mtdp_spam', true );
		$tox      = get_comment_meta( $id, '_mtdp_toxicity', true );
		ob_start();
		?>
		<div class="moderation-detail" data-id="<?php echo (int) $id; ?>">
			<div class="moderation-detail__comment">
				<div class="moderation-author"><?php echo get_avatar( $c, 48 ); ?><div>
					<strong><?php echo esc_html( $c->comment_author ); ?></strong>
					<div class="matam-muted"><?php echo esc_html( $c->comment_author_email ); ?><?php echo '' !== $c->comment_author_url ? ' · ' . esc_html( $c->comment_author_url ) : ''; ?></div>
					<div class="matam-muted"><?php echo '' !== $c->comment_author_IP ? esc_html( $c->comment_author_IP ) . ' · ' : ''; ?><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $c->comment_date_gmt . ' UTC' ) ) ); ?></div>
				</div></div>
				<?php if ( $post ) : ?>
					<p class="matam-muted">
						<?php
						/* translators: %s: article title. */
						echo esc_html( sprintf( __( 'On "%s"', 'matam-discussion-pro' ), get_the_title( $post ) ) );
						?>
					</p>
				<?php endif; ?>
				<div class="moderation-detail__text"><?php echo wp_kses_post( wpautop( make_clickable( get_comment_text( $c ) ) ) ); ?></div>
				<?php if ( '' !== $c->comment_agent ) : ?>
					<p class="moderation-detail__agent matam-muted"><?php echo esc_html( $c->comment_agent ); ?></p>
				<?php endif; ?>
			</div>

			<div class="moderation-detail__grid">
				<section>
					<h3><?php esc_html_e( 'Trust', 'matam-discussion-pro' ); ?></h3>
					<?php echo MTDP_Trust::panel( $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in panel(). ?>
				</section>
				<section>
					<h3><?php esc_html_e( 'Protection', 'matam-discussion-pro' ); ?></h3>
					<p class="moderation-detail__scores">
						<?php if ( '' !== $spam ) : ?>
							<span class="matam-badge <?php echo (int) $spam >= 40 ? 'matam-badge--bad' : ''; ?>">
								<?php
								/* translators: %d: spam score. */
								echo esc_html( sprintf( __( 'Spam score %d/100', 'matam-discussion-pro' ), (int) $spam ) );
								?>
							</span>
						<?php endif; ?>
						<?php if ( '' !== $tox ) : ?>
							<span class="matam-badge <?php echo (float) $tox >= 0.6 ? 'matam-badge--bad' : ''; ?>">
								<?php
								/* translators: %d: percentage. */
								echo esc_html( sprintf( __( 'Hurtful language %d%%', 'matam-discussion-pro' ), round( (float) $tox * 100 ) ) );
								?>
							</span>
						<?php endif; ?>
					</p>
					<?php if ( is_array( $flags ) && $flags ) : ?>
						<ul class="moderation-flags">
							<?php foreach ( $flags as $fl ) : ?>
								<li class="moderation-flags__item is-<?php echo esc_attr( isset( $fl['action'] ) ? $fl['action'] : 'note' ); ?>"><?php echo esc_html( isset( $fl['label'] ) ? $fl['label'] : '' ); ?><?php echo ! empty( $fl['points'] ) ? ' <em>+' . (int) $fl['points'] . '</em>' : ''; ?></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="matam-muted"><?php esc_html_e( 'No warning signs were found.', 'matam-discussion-pro' ); ?></p>
					<?php endif; ?>
					<?php if ( class_exists( 'MTDP_AI' ) && MTDP_AI::ready() ) : ?>
						<p><button type="button" class="button button-small" data-detail="ai"><?php esc_html_e( 'Check tone with AI', 'matam-discussion-pro' ); ?></button> <span class="moderation-detail__ai matam-muted"></span></p>
					<?php endif; ?>
					<?php echo self::reports_html( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in reports_html(). ?>
					<div class="moderation-detail__rules">
						<span class="matam-muted"><?php esc_html_e( 'From now on:', 'matam-discussion-pro' ); ?></span>
						<?php if ( '' !== $c->comment_author_email ) : ?>
							<button type="button" class="button button-small" data-rule="approve" data-type="email" data-value="<?php echo esc_attr( $c->comment_author_email ); ?>"><?php esc_html_e( 'Always approve this email', 'matam-discussion-pro' ); ?></button>
							<button type="button" class="button button-small" data-rule="hold" data-type="email" data-value="<?php echo esc_attr( $c->comment_author_email ); ?>"><?php esc_html_e( 'Always hold', 'matam-discussion-pro' ); ?></button>
							<button type="button" class="button button-small" data-rule="block" data-type="email" data-value="<?php echo esc_attr( $c->comment_author_email ); ?>"><?php esc_html_e( 'Block email', 'matam-discussion-pro' ); ?></button>
						<?php endif; ?>
						<?php if ( MTDP_Guard::ip_checks( $c->comment_author_IP ) ) : ?>
							<button type="button" class="button button-small" data-rule="block" data-type="ip" data-value="<?php echo esc_attr( $c->comment_author_IP ); ?>"><?php esc_html_e( 'Block IP address', 'matam-discussion-pro' ); ?></button>
						<?php endif; ?>
					</div>
				</section>
			</div>

			<section class="moderation-detail__manage">
				<h3><?php esc_html_e( 'Manage', 'matam-discussion-pro' ); ?></h3>
				<div class="moderation-detail__fields">
					<label><?php esc_html_e( 'Assigned to', 'matam-discussion-pro' ); ?>
						<select data-field="assign">
							<option value="0"><?php esc_html_e( 'Nobody', 'matam-discussion-pro' ); ?></option>
							<?php foreach ( self::moderators() as $u ) : ?>
								<option value="<?php echo (int) $u->ID; ?>" <?php selected( $assignee, (int) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Stage', 'matam-discussion-pro' ); ?>
						<select data-field="stage">
							<option value=""><?php esc_html_e( 'No stage', 'matam-discussion-pro' ); ?></option>
							<?php foreach ( MTDP_Stages::all() as $k => $s ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $stage, $k ); ?>><?php echo esc_html( $s['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Review on', 'matam-discussion-pro' ); ?>
						<span class="matam-row"><input type="datetime-local" data-field="review" value="<?php echo $review ? esc_attr( wp_date( 'Y-m-d\TH:i', $review ) ) : ''; ?>" />
						<button type="button" class="button button-small" data-detail="review-set"><?php esc_html_e( 'Set', 'matam-discussion-pro' ); ?></button>
						<?php if ( $review ) : ?><button type="button" class="button-link" data-detail="review-clear"><?php esc_html_e( 'Clear', 'matam-discussion-pro' ); ?></button><?php endif; ?></span>
					</label>
				</div>
				<p class="matam-help"><?php esc_html_e( 'The person you assign gets an email. On the review date the comment shows under "Due for review" and the assignee (or you) gets a reminder.', 'matam-discussion-pro' ); ?></p>
			</section>

			<section class="moderation-detail__notes">
				<h3><?php esc_html_e( 'Private notes', 'matam-discussion-pro' ); ?></h3>
				<p class="matam-help"><?php esc_html_e( 'Only your team sees these. They are never shown on the site.', 'matam-discussion-pro' ); ?></p>
				<div class="moderation-notes"><?php echo self::notes_html( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notes_html(). ?></div>
				<textarea rows="2" class="widefat moderation-note-text" aria-label="<?php esc_attr_e( 'New note', 'matam-discussion-pro' ); ?>" placeholder="<?php esc_attr_e( 'Add a note for your team…', 'matam-discussion-pro' ); ?>"></textarea>
				<p><button type="button" class="button" data-detail="note-add"><?php esc_html_e( 'Add note', 'matam-discussion-pro' ); ?></button></p>
			</section>

			<?php
			/**
			 * Extra sections in the comment detail panel.
			 *
			 * @param WP_Comment $c Comment.
			 */
			do_action( 'mtdp_moderation_detail', $c );
			?>

			<section class="moderation-detail__history">
				<h3><?php esc_html_e( 'History', 'matam-discussion-pro' ); ?></h3>
				<?php echo MTDP_Comment_Log::timeline( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in timeline(). ?>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Notes list HTML.
	 *
	 * @param int $id Comment.
	 * @return string
	 */
	public static function notes_html( $id ) {
		$notes = get_comment_meta( $id, '_mtdp_note', true );
		if ( ! is_array( $notes ) || ! $notes ) {
			return '<p class="matam-muted">' . esc_html__( 'No notes yet.', 'matam-discussion-pro' ) . '</p>';
		}
		$html = '<ul class="moderation-noteslist">';
		foreach ( array_reverse( $notes ) as $n ) {
			$u     = get_userdata( (int) $n['user'] );
			$html .= '<li><div class="moderation-note__text">' . nl2br( esc_html( $n['text'] ) ) . '</div><div class="moderation-note__meta">' . esc_html( ( $u ? $u->display_name : __( 'Someone', 'matam-discussion-pro' ) ) . ' · ' . wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $n['time'] ) );
			if ( (int) $n['user'] === get_current_user_id() || current_user_can( 'manage_options' ) ) {
				$html .= ' · <button type="button" class="button-link button-link-delete" data-note="' . esc_attr( $n['id'] ) . '">' . esc_html__( 'Remove', 'matam-discussion-pro' ) . '</button>';
			}
			$html .= '</div></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Reports on a comment.
	 *
	 * @param int $id Comment.
	 * @return string
	 */
	public static function reports_html( $id ) {
		global $wpdb;
		$t = MTDP_Install::table( 'reports' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT reason, note, status, created FROM {$t} WHERE comment_id = %d ORDER BY id DESC LIMIT 20", $id ) );
		if ( ! $rows ) {
			return '';
		}
		$open = 0;
		$html = '<h4>' . esc_html__( 'Reader reports', 'matam-discussion-pro' ) . '</h4><ul class="moderation-reports">';
		foreach ( $rows as $r ) {
			$is_open = in_array( $r->status, array( 'open', 'new', '' ), true );
			$open   += $is_open ? 1 : 0;
			$html   .= '<li class="' . ( $is_open ? 'is-open' : '' ) . '"><strong>' . esc_html( '' !== $r->reason ? $r->reason : __( 'Reported', 'matam-discussion-pro' ) ) . '</strong>' . ( $r->note ? ' – ' . esc_html( wp_html_excerpt( $r->note, 200, '…' ) ) : '' ) . ' <span class="matam-muted">' . esc_html( MTDP_Comment_Log::when( $r->created ) . ( $is_open ? '' : ' · ' . $r->status ) ) . '</span></li>';
		}
		$html .= '</ul>';
		if ( $open ) {
			$html .= '<p><button type="button" class="button button-small" data-detail="dismiss">' . esc_html__( 'Dismiss reports', 'matam-discussion-pro' ) . '</button></p>';
		}
		return $html;
	}

	/* ---------------------------------------------------------------------
	 * Actions.
	 * ------------------------------------------------------------------ */

	/**
	 * Add a private note.
	 *
	 * @param int    $id   Comment.
	 * @param string $text Text.
	 * @return bool
	 */
	public static function add_note( $id, $text ) {
		$text = trim( sanitize_textarea_field( $text ) );
		if ( '' === $text ) {
			return false;
		}
		$notes   = get_comment_meta( $id, '_mtdp_note', true );
		$notes   = is_array( $notes ) ? $notes : array();
		$notes[] = array(
			'id'   => substr( md5( uniqid( '', true ) ), 0, 10 ),
			'user' => get_current_user_id(),
			'text' => $text,
			'time' => time(),
		);
		update_comment_meta( $id, '_mtdp_note', $notes );
		MTDP_Comment_Log::add( $id, 'note', array( 'text' => wp_html_excerpt( $text, 200, '…' ) ) );
		return true;
	}

	/**
	 * Remove a note.
	 *
	 * @param int    $id      Comment.
	 * @param string $note_id Note.
	 * @return bool
	 */
	public static function remove_note( $id, $note_id ) {
		$notes = get_comment_meta( $id, '_mtdp_note', true );
		if ( ! is_array( $notes ) ) {
			return false;
		}
		$keep    = array();
		$removed = null;
		foreach ( $notes as $n ) {
			if ( $n['id'] === $note_id && ( (int) $n['user'] === get_current_user_id() || current_user_can( 'manage_options' ) ) ) {
				$removed = $n;
				continue;
			}
			$keep[] = $n;
		}
		if ( ! $removed ) {
			return false;
		}
		if ( $keep ) {
			update_comment_meta( $id, '_mtdp_note', $keep );
		} else {
			delete_comment_meta( $id, '_mtdp_note' );
		}
		MTDP_Comment_Log::add(
			$id,
			'note',
			array(
				'removed' => 1,
				'text'    => wp_html_excerpt( $removed['text'], 200, '…' ),
			)
		);
		return true;
	}

	/**
	 * Assign a comment.
	 *
	 * @param int $id      Comment.
	 * @param int $user_id User (0 = nobody).
	 * @return bool Changed.
	 */
	public static function assign( $id, $user_id ) {
		$user_id = (int) $user_id;
		$old     = (int) get_comment_meta( $id, '_mtdp_assignee', true );
		if ( $old === $user_id ) {
			return false;
		}
		if ( $user_id && ! user_can( $user_id, 'moderate_comments' ) ) {
			return false;
		}
		if ( $user_id ) {
			update_comment_meta( $id, '_mtdp_assignee', $user_id );
		} else {
			delete_comment_meta( $id, '_mtdp_assignee' );
		}
		MTDP_Comment_Log::add(
			$id,
			'assigned',
			array(
				'from' => $old,
				'to'   => $user_id,
			)
		);
		/**
		 * A comment was assigned.
		 *
		 * @param int $id      Comment.
		 * @param int $user_id User (0 = nobody).
		 * @param int $old     Previous user.
		 */
		do_action( 'mtdp_comment_assigned', $id, $user_id, $old );
		return true;
	}

	/**
	 * Schedule (or clear) a review.
	 *
	 * @param int $id Comment.
	 * @param int $ts UTC timestamp (0 clears).
	 */
	public static function set_review( $id, $ts ) {
		$ts = (int) $ts;
		if ( $ts ) {
			update_comment_meta( $id, '_mtdp_review_at', $ts );
			update_comment_meta( $id, '_mtdp_review_by', get_current_user_id() );
			delete_comment_meta( $id, '_mtdp_review_sent' );
		} else {
			delete_comment_meta( $id, '_mtdp_review_at' );
			delete_comment_meta( $id, '_mtdp_review_by' );
			delete_comment_meta( $id, '_mtdp_review_sent' );
		}
		MTDP_Comment_Log::add( $id, 'review', array( 'at' => $ts ) );
	}

	/**
	 * Email an assignee about new comments (one email per person per batch run).
	 *
	 * @param int   $user_id User.
	 * @param int[] $ids     Comments.
	 * @param bool  $review  This is a review reminder.
	 * @return bool
	 */
	public static function mail_assignee( $user_id, $ids, $review = false ) {
		$u = get_userdata( (int) $user_id );
		if ( ! $u || ! $ids ) {
			return false;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$n    = count( $ids );
		if ( $review ) {
			/* translators: 1: site name, 2: number of comments. */
			$subject = sprintf( _n( '[%1$s] %2$d comment is due for review', '[%1$s] %2$d comments are due for review', $n, 'matam-discussion-pro' ), $site, $n );
			$intro   = __( 'These comments are due for review today:', 'matam-discussion-pro' );
			$link    = admin_url( 'admin.php?page=' . self::SLUG . '&view=due' );
		} else {
			/* translators: 1: site name, 2: number of comments. */
			$subject = sprintf( _n( '[%1$s] %2$d comment was assigned to you', '[%1$s] %2$d comments were assigned to you', $n, 'matam-discussion-pro' ), $site, $n );
			$intro   = sprintf(
				/* translators: %s: user name. */
				__( '%s assigned these comments to you:', 'matam-discussion-pro' ),
				wp_get_current_user()->exists() ? wp_get_current_user()->display_name : __( 'Someone', 'matam-discussion-pro' )
			);
			$link    = admin_url( 'admin.php?page=' . self::SLUG . '&view=mine' );
		}
		$lines = array(
			/* translators: %s: user name. */
			sprintf( __( 'Hi %s,', 'matam-discussion-pro' ), $u->display_name ),
			'',
			$intro,
			'',
		);
		foreach ( array_slice( $ids, 0, 20 ) as $id ) {
			$c = get_comment( $id );
			if ( ! $c ) {
				continue;
			}
			$lines[] = '• ' . $c->comment_author . ' – "' . wp_html_excerpt( wp_strip_all_tags( $c->comment_content ), 100, '…' ) . '"';
			$lines[] = '  ' . get_the_title( $c->comment_post_ID ) . ' · ' . admin_url( 'admin.php?page=' . self::SLUG . '&view=all&open=' . (int) $id );
		}
		if ( $n > 20 ) {
			/* translators: %d: number of comments. */
			$lines[] = sprintf( __( '…and %d more.', 'matam-discussion-pro' ), $n - 20 );
		}
		$lines[] = '';
		/* translators: %s: link. */
		$lines[] = sprintf( __( 'Open your list: %s', 'matam-discussion-pro' ), $link );
		return wp_mail( $u->user_email, $subject, implode( "\n", $lines ) );
	}

	/**
	 * Hourly: reviews that became due → remind the assignee (or whoever scheduled it).
	 */
	public static function due_reviews() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Due reviews not reminded yet.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT m.comment_id FROM {$wpdb->commentmeta} m LEFT JOIN {$wpdb->commentmeta} s ON s.comment_id = m.comment_id AND s.meta_key = '_mtdp_review_sent' WHERE m.meta_key = '_mtdp_review_at' AND CAST(m.meta_value AS UNSIGNED) <= %d AND s.meta_id IS NULL LIMIT 500", time() ) );
		$by  = array();
		foreach ( $ids as $id ) {
			$id   = (int) $id;
			$user = (int) get_comment_meta( $id, '_mtdp_assignee', true );
			if ( ! $user ) {
				$user = (int) get_comment_meta( $id, '_mtdp_review_by', true );
			}
			update_comment_meta( $id, '_mtdp_review_sent', time() );
			MTDP_Comment_Log::add( $id, 'review', array( 'emailed' => $user ), 0 );
			if ( $user ) {
				$by[ $user ][] = $id;
			}
		}
		foreach ( $by as $user => $list ) {
			self::mail_assignee( $user, $list, true );
		}
	}

	/**
	 * Apply one action to one comment.
	 *
	 * @param int    $id    Comment.
	 * @param string $do    Action.
	 * @param string $value Value.
	 * @return bool Done.
	 */
	public static function apply( $id, $do, $value = '' ) {
		$c = get_comment( $id );
		if ( ! $c || ! current_user_can( 'edit_comment', $id ) ) {
			return false;
		}
		switch ( $do ) {
			case 'approve':
				return '1' === $c->comment_approved ? true : (bool) wp_set_comment_status( $id, 'approve' );
			case 'unapprove':
				return '0' === $c->comment_approved ? true : (bool) wp_set_comment_status( $id, 'hold' );
			case 'spam':
				return 'spam' === $c->comment_approved ? true : (bool) wp_spam_comment( $id );
			case 'unspam':
				return 'spam' !== $c->comment_approved ? true : (bool) wp_unspam_comment( $id );
			case 'trash':
				return 'trash' === $c->comment_approved ? true : (bool) wp_trash_comment( $id );
			case 'untrash':
				return 'trash' !== $c->comment_approved ? true : (bool) wp_untrash_comment( $id );
			case 'delete':
				return (bool) wp_delete_comment( $id, true );
			case 'assign':
				self::assign( $id, (int) $value );
				return true;
			case 'stage':
				MTDP_Stages::set( $id, (string) $value );
				return true;
			case 'review':
				$ts = '' !== $value ? strtotime( get_gmt_from_date( str_replace( 'T', ' ', $value ) . ':00' ) . ' UTC' ) : 0;
				self::set_review( $id, $ts ? $ts : 0 );
				return true;
			case 'reviewed':
				if ( get_comment_meta( $id, '_mtdp_review_at', true ) ) {
					self::set_review( $id, 0 );
				}
				return true;
			case 'note':
				return self::add_note( $id, (string) $value );
			case 'dismiss':
				return self::dismiss_reports( $id );
		}
		$extra = (array) apply_filters( 'mtdp_moderation_bulk_actions', array() );
		if ( isset( $extra[ $do ] ) ) {
			/**
			 * A custom bulk action for one comment.
			 *
			 * @param int    $id    Comment.
			 * @param string $value Value.
			 */
			do_action( 'mtdp_moderation_bulk_' . $do, $id, $value );
			return true;
		}
		return false;
	}

	/**
	 * Mark open reports on a comment as dismissed.
	 *
	 * @param int $id Comment.
	 * @return bool
	 */
	public static function dismiss_reports( $id ) {
		global $wpdb;
		$t = MTDP_Install::table( 'reports' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own table.
		$n = $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'dismissed' WHERE comment_id = %d AND status IN ('open','new','')", $id ) );
		if ( $n ) {
			MTDP_Comment_Log::add( $id, 'reports', array( 'dismissed' => (int) $n ) );
			$c = get_comment( $id );
			if ( $c && class_exists( 'MTDP_Trust' ) ) {
				MTDP_Trust::flush( $c->comment_author_email );
			}
		}
		return true;
	}

	/* ---------------------------------------------------------------------
	 * REST.
	 * ------------------------------------------------------------------ */

	/**
	 * Routes.
	 */
	public static function routes() {
		$perm    = static function () {
			return current_user_can( 'moderate_comments' );
		};
		$perm_id = static function ( $r ) {
			return current_user_can( 'moderate_comments' ) && current_user_can( 'edit_comment', (int) $r['id'] );
		};
		register_rest_route(
			'mtdp/v1',
			'/comments',
			array(
				'methods'             => 'GET',
				'permission_callback' => $perm,
				'callback'            => array( __CLASS__, 'rest_list' ),
			)
		);
		register_rest_route(
			'mtdp/v1',
			'/comments/ids',
			array(
				'methods'             => 'GET',
				'permission_callback' => $perm,
				'callback'            => array( __CLASS__, 'rest_ids' ),
			)
		);
		register_rest_route(
			'mtdp/v1',
			'/comments/bulk',
			array(
				'methods'             => 'POST',
				'permission_callback' => $perm,
				'callback'            => array( __CLASS__, 'rest_bulk' ),
			)
		);
		register_rest_route(
			'mtdp/v1',
			'/comments/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => $perm_id,
				'callback'            => array( __CLASS__, 'rest_detail' ),
			)
		);
		register_rest_route(
			'mtdp/v1',
			'/comments/(?P<id>\d+)/reply',
			array(
				'methods'             => 'POST',
				'permission_callback' => $perm_id,
				'callback'            => array( __CLASS__, 'rest_reply' ),
			)
		);
		register_rest_route(
			'mtdp/v1',
			'/comments/(?P<id>\d+)/notes',
			array(
				'methods'             => 'POST',
				'permission_callback' => $perm_id,
				'callback'            => array( __CLASS__, 'rest_note' ),
			)
		);
		register_rest_route(
			'mtdp/v1',
			'/comments/(?P<id>\d+)/notes/(?P<note>[a-z0-9]+)',
			array(
				'methods'             => 'DELETE',
				'permission_callback' => $perm_id,
				'callback'            => array( __CLASS__, 'rest_note_delete' ),
			)
		);
	}

	/**
	 * Filters from a REST request.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	private static function rest_filters( $r ) {
		$in = array();
		foreach ( array_keys( self::filter_keys() ) as $k ) {
			$v        = $r->get_param( $k );
			$in[ $k ] = is_scalar( $v ) ? (string) $v : '';
		}
		return self::clean_filters( $in );
	}

	/**
	 * List rows.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_list( $r ) {
		$f    = self::rest_filters( $r );
		$res  = self::run( $f );
		$cols = self::columns();
		$base = (string) $r->get_param( 'base' );
		$base = '' !== $base && 0 === strpos( $base, admin_url() ) ? $base : admin_url( 'admin.php?page=' . self::SLUG );
		if ( $f['paged'] > 1 && ! $res['comments'] && $res['total'] ) {
			$f['paged'] = max( 1, $res['pages'] );
			$res        = self::run( $f );
		}
		return array(
			'rows'   => self::rows_html( $res['comments'], $cols ),
			'total'  => $res['total'],
			'pages'  => $res['pages'],
			'page'   => $f['paged'],
			'paging' => self::pagination( $res['pages'], $f['paged'], remove_query_arg( array( 'paged', 'open', 'matam_msg' ), $base ) ),
			'counts' => self::counts(),
			/* translators: %s: number of comments. */
			'label'  => sprintf( _n( '%s comment', '%s comments', $res['total'], 'matam-discussion-pro' ), number_format_i18n( $res['total'] ) ),
		);
	}

	/**
	 * All matching IDs.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_ids( $r ) {
		return array( 'ids' => self::all_ids( self::rest_filters( $r ) ) );
	}

	/**
	 * Bulk action on up to 100 comments.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_bulk( $r ) {
		$do  = sanitize_key( (string) $r['do'] );
		$ids = array_slice( array_filter( array_map( 'absint', (array) $r['ids'] ) ), 0, 100 );
		if ( ! isset( self::bulk_actions()[ $do ] ) || ! $ids ) {
			return new WP_Error( 'mtdp_bulk', __( 'Choose an action and some comments.', 'matam-discussion-pro' ), array( 'status' => 400 ) );
		}
		$value = is_scalar( $r['value'] ) ? (string) $r['value'] : '';
		$value = 'note' === $do ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		if ( 'note' === $do && '' === trim( $value ) ) {
			return new WP_Error( 'mtdp_bulk', __( 'Write a note first.', 'matam-discussion-pro' ), array( 'status' => 400 ) );
		}
		if ( 'assign' === $do && (int) $value && ! user_can( (int) $value, 'moderate_comments' ) ) {
			return new WP_Error( 'mtdp_bulk', __( 'That person cannot moderate comments.', 'matam-discussion-pro' ), array( 'status' => 400 ) );
		}
		$done   = 0;
		$failed = array();
		wp_defer_comment_counting( true );
		foreach ( $ids as $id ) {
			if ( self::apply( $id, $do, $value ) ) {
				++$done;
			} else {
				$failed[] = $id;
			}
		}
		wp_defer_comment_counting( false );

		// Assignment emails: collected over all batches of one run, sent after the last batch.
		if ( 'assign' === $do && (int) $value && (int) $value !== get_current_user_id() ) {
			$run  = sanitize_key( (string) $r['run'] );
			$key  = 'mtdp_assign_' . md5( $run . '|' . $value );
			$list = get_transient( $key );
			$list = is_array( $list ) ? $list : array();
			$list = array_merge( $list, array_diff( $ids, $failed ) );
			if ( '' === $run || ! empty( $r['last'] ) ) {
				self::mail_assignee( (int) $value, $list );
				delete_transient( $key );
			} else {
				set_transient( $key, $list, HOUR_IN_SECONDS );
			}
		}
		if ( class_exists( 'Matam_Activity' ) && ! empty( $r['last'] ) ) {
			Matam_Activity::log(
				0,
				'comments_bulk',
				array(
					'action' => $do,
					'count'  => (int) $r['total'],
				),
				'comment'
			);
		}
		$rows = array();
		if ( ! empty( $r['rows'] ) ) {
			$cols = self::columns();
			foreach ( $ids as $id ) {
				$c           = get_comment( $id );
				$rows[ $id ] = $c ? self::row( $c, $cols ) : '';
			}
		}
		return array(
			'done'   => $done,
			'failed' => $failed,
			'rows'   => $rows,
			'counts' => ! empty( $r['counts'] ) ? self::counts() : null,
		);
	}

	/**
	 * Detail panel.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_detail( $r ) {
		$c = get_comment( (int) $r['id'] );
		if ( ! $c ) {
			return new WP_Error( 'mtdp_none', __( 'That comment no longer exists.', 'matam-discussion-pro' ), array( 'status' => 404 ) );
		}
		return array(
			'html' => self::detail_html( $c ),
			'row'  => self::row( $c ),
		);
	}

	/**
	 * Quick reply as the current user; approves the parent.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_reply( $r ) {
		$parent = get_comment( (int) $r['id'] );
		$text   = trim( (string) $r['content'] );
		if ( ! $parent || '' === $text ) {
			return new WP_Error( 'mtdp_reply', __( 'Write your reply first.', 'matam-discussion-pro' ), array( 'status' => 400 ) );
		}
		$post = get_post( $parent->comment_post_ID );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) && ! current_user_can( 'moderate_comments' ) ) {
			return new WP_Error( 'mtdp_reply', __( 'Sorry, you can\'t reply here.', 'matam-discussion-pro' ), array( 'status' => 403 ) );
		}
		if ( in_array( $parent->comment_approved, array( 'spam', 'trash' ), true ) ) {
			return new WP_Error( 'mtdp_reply', __( 'Restore this comment before replying.', 'matam-discussion-pro' ), array( 'status' => 400 ) );
		}
		if ( '0' === $parent->comment_approved ) {
			wp_set_comment_status( $parent->comment_ID, 'approve' );
		}
		$user = wp_get_current_user();
		$data = array(
			'comment_post_ID'      => (int) $post->ID,
			'comment_parent'       => (int) $parent->comment_ID,
			'comment_content'      => $text,
			'comment_type'         => 'comment',
			'user_id'              => (int) $user->ID,
			'comment_author'       => $user->display_name,
			'comment_author_email' => $user->user_email,
			'comment_author_url'   => $user->user_url,
			'comment_author_IP'    => '',
			'comment_agent'        => 'Matam Discussion Pro',
		);
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$data['comment_content'] = wp_kses_post( $data['comment_content'] );
		}
		$new = wp_new_comment( wp_slash( $data ), true );
		if ( is_wp_error( $new ) ) {
			return new WP_Error( 'mtdp_reply', $new->get_error_message(), array( 'status' => 400 ) );
		}
		if ( '1' !== (string) wp_get_comment_status( $new ) ) {
			wp_set_comment_status( $new, 'approve' );
		}
		$parent = get_comment( $parent->comment_ID );
		$reply  = get_comment( $new );
		return array(
			'id'    => (int) $new,
			'row'   => self::row( $parent ),
			'reply' => $reply ? self::row( $reply ) : '',
		);
	}

	/**
	 * Add a note.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_note( $r ) {
		if ( ! self::add_note( (int) $r['id'], (string) $r['text'] ) ) {
			return new WP_Error( 'mtdp_note', __( 'Write a note first.', 'matam-discussion-pro' ), array( 'status' => 400 ) );
		}
		$c = get_comment( (int) $r['id'] );
		return array(
			'html' => self::notes_html( (int) $r['id'] ),
			'row'  => self::row( $c ),
		);
	}

	/**
	 * Remove a note.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_note_delete( $r ) {
		if ( ! self::remove_note( (int) $r['id'], sanitize_key( (string) $r['note'] ) ) ) {
			return new WP_Error( 'mtdp_note', __( 'That note could not be removed.', 'matam-discussion-pro' ), array( 'status' => 400 ) );
		}
		$c = get_comment( (int) $r['id'] );
		return array(
			'html' => self::notes_html( (int) $r['id'] ),
			'row'  => self::row( $c ),
		);
	}
}
