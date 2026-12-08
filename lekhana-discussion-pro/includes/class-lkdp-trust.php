<?php
/**
 * Comment trust score (0–100) for a commenter, with a plain explanation.
 *
 * Built from what the person did on this site: approved comments, spam and removed comments,
 * reports against them, their account (registered, linked social login, verified purchase), how long
 * they have been taking part (first approved comment), their link habits and the votes they received.
 * Never from an IP address or account age alone.
 *
 * Public API:
 *   LKDP_Trust::score( $comment_or_email )   int 0–100
 *   LKDP_Trust::explain( $comment_or_email ) array score, band, label, color, lines[], factors[]
 *   LKDP_Trust::band( $score )               array key, label, color
 * Accepts a WP_Comment, a comment ID, an email address or a WP_User.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Trust.
 */
class LKDP_Trust {

	const BASE = 30;

	/**
	 * Request cache: md5(email) => explanation.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'transition_comment_status', array( __CLASS__, 'on_status' ), 20, 3 );
		add_action( 'comment_post', array( __CLASS__, 'on_post' ), 40, 1 );
		add_action( 'lkdp_hourly', array( __CLASS__, 'backfill' ) );
	}

	/**
	 * Score.
	 *
	 * @param WP_Comment|int|string|WP_User $who Comment, comment ID, email or user.
	 * @return int
	 */
	public static function score( $who ) {
		$e = self::explain( $who );
		return (int) $e['score'];
	}

	/**
	 * Band for a score.
	 *
	 * @param int $score Score.
	 * @return array key, label, color.
	 */
	public static function band( $score ) {
		$score = (int) $score;
		if ( $score >= 80 ) {
			return array(
				'key'   => 'trusted',
				'label' => __( 'Trusted commenter', 'lekhana-discussion-pro' ),
				'color' => '#12b76a',
			);
		}
		if ( $score >= 60 ) {
			return array(
				'key'   => 'good',
				'label' => __( 'Good standing', 'lekhana-discussion-pro' ),
				'color' => '#0ba5ec',
			);
		}
		if ( $score >= 40 ) {
			return array(
				'key'   => 'neutral',
				'label' => __( 'Getting started', 'lekhana-discussion-pro' ),
				'color' => '#667085',
			);
		}
		if ( $score >= 20 ) {
			return array(
				'key'   => 'watch',
				'label' => __( 'Little or no history', 'lekhana-discussion-pro' ),
				'color' => '#f79009',
			);
		}
		return array(
			'key'   => 'risky',
			'label' => __( 'Risky', 'lekhana-discussion-pro' ),
			'color' => '#f04438',
		);
	}

	/**
	 * Bands for filters: key => [label, min, max].
	 *
	 * @return array
	 */
	public static function bands() {
		return array(
			'trusted' => array( __( 'Trusted (80+)', 'lekhana-discussion-pro' ), 80, 100 ),
			'good'    => array( __( 'Good (60–79)', 'lekhana-discussion-pro' ), 60, 79 ),
			'neutral' => array( __( 'Getting started (40–59)', 'lekhana-discussion-pro' ), 40, 59 ),
			'watch'   => array( __( 'Little history (20–39)', 'lekhana-discussion-pro' ), 20, 39 ),
			'risky'   => array( __( 'Risky (below 20)', 'lekhana-discussion-pro' ), 0, 19 ),
		);
	}

	/**
	 * Work out who is meant.
	 *
	 * @param mixed $who Comment, comment ID, email or user.
	 * @return array email, user_id.
	 */
	private static function identity( $who ) {
		$email   = '';
		$user_id = 0;
		if ( is_numeric( $who ) ) {
			$who = get_comment( (int) $who );
		}
		if ( $who instanceof WP_Comment ) {
			$email   = $who->comment_author_email;
			$user_id = (int) $who->user_id;
		} elseif ( $who instanceof WP_User ) {
			$email   = $who->user_email;
			$user_id = (int) $who->ID;
		} elseif ( is_string( $who ) ) {
			$email = $who;
		}
		$email = strtolower( trim( (string) $email ) );
		if ( ! $user_id && is_email( $email ) ) {
			$u = get_user_by( 'email', $email );
			if ( $u ) {
				$user_id = (int) $u->ID;
			}
		}
		if ( '' === $email && $user_id ) {
			$u     = get_userdata( $user_id );
			$email = $u ? strtolower( $u->user_email ) : '';
		}
		return array( $email, $user_id );
	}

	/**
	 * Score with the reasons.
	 *
	 * @param WP_Comment|int|string|WP_User $who Comment, comment ID, email or user.
	 * @return array score, band, label, color, lines (strings), factors (key => [label, value text, points]).
	 */
	public static function explain( $who ) {
		list( $email, $user_id ) = self::identity( $who );
		$key                     = md5( $email . '|' . $user_id );
		if ( isset( self::$cache[ $key ] ) ) {
			return self::$cache[ $key ];
		}
		$stored = '' !== $email ? get_transient( 'lkdp_trust_' . md5( $email ) ) : false;
		if ( is_array( $stored ) && isset( $stored['score'] ) ) {
			self::$cache[ $key ] = $stored;
			return $stored;
		}
		$e                   = self::compute( $email, $user_id );
		self::$cache[ $key ] = $e;
		if ( '' !== $email ) {
			set_transient( 'lkdp_trust_' . md5( $email ), $e, 12 * HOUR_IN_SECONDS );
		}
		return $e;
	}

	/**
	 * Forget the cached score of an email.
	 *
	 * @param string $email Email.
	 */
	public static function flush( $email ) {
		$email = strtolower( trim( (string) $email ) );
		if ( '' !== $email ) {
			delete_transient( 'lkdp_trust_' . md5( $email ) );
		}
		self::$cache = array();
	}

	/**
	 * Calculate.
	 *
	 * @param string $email   Email (lowercase).
	 * @param int    $user_id User ID or 0.
	 * @return array
	 */
	private static function compute( $email, $user_id ) {
		global $wpdb;
		$factors = array();
		$score   = self::BASE;
		$stats   = array(
			'approved' => 0,
			'pending'  => 0,
			'spam'     => 0,
			'trash'    => 0,
			'first'    => '',
			'links'    => 0,
		);
		if ( '' !== $email || $user_id ) {
			$where   = $user_id ? $wpdb->prepare( '(comment_author_email = %s OR user_id = %d)', $email, $user_id ) : $wpdb->prepare( 'comment_author_email = %s', $email );
			$where_c = $user_id ? $wpdb->prepare( '(c.comment_author_email = %s OR c.user_id = %d)', $email, $user_id ) : $wpdb->prepare( 'c.comment_author_email = %s', $email );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- One grouped count over the commenter's comments; $where is prepared above. Cached in a transient by explain().
			$rows = $wpdb->get_results( "SELECT comment_approved AS st, COUNT(*) AS n, MIN(comment_date_gmt) AS first, SUM(comment_content LIKE '%http%' OR comment_content LIKE '%www.%') AS links FROM {$wpdb->comments} WHERE {$where} AND comment_type NOT IN ('pingback','trackback','note') GROUP BY comment_approved" );
			foreach ( (array) $rows as $r ) {
				if ( '1' === (string) $r->st ) {
					$stats['approved'] = (int) $r->n;
					$stats['first']    = $r->first;
					$stats['links']    = (int) $r->links;
				} elseif ( '0' === (string) $r->st ) {
					$stats['pending'] = (int) $r->n;
				} elseif ( 'spam' === $r->st ) {
					$stats['spam'] = (int) $r->n;
				} elseif ( 'trash' === $r->st || 'post-trashed' === $r->st ) {
					$stats['trash'] += (int) $r->n;
				}
			}
			// Spam comments that were later deleted for good still count (a moderator's "Not spam" does not).
			$log = LKDP_Install::table( 'log' );
			if ( '' !== $email ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Our own log table.
				$past_spam = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$log} WHERE action = 'deleted' AND details LIKE %s AND details LIKE %s", '%' . $wpdb->esc_like( '"email":' . wp_json_encode( $email ) ) . '%', '%' . $wpdb->esc_like( '"from":"spam"' ) . '%' ) );
			} else {
				$past_spam = 0;
			}
			$stats['spam'] += $past_spam;
		}

		// Approved comments.
		$n = $stats['approved'];
		$p = $n ? (int) min( 35, round( 8 * log( 1 + $n, 2 ) ) ) : 0;
		$score              += $p;
		$factors['approved'] = array( __( 'Previously approved', 'lekhana-discussion-pro' ), number_format_i18n( $n ), $p );

		// Spam and removed comments.
		$p                = - min( 60, 20 * $stats['spam'] );
		$score           += $p;
		$factors['spam']  = array( __( 'Previous spam flags', 'lekhana-discussion-pro' ), number_format_i18n( $stats['spam'] ), $p );
		$p                = - min( 24, 8 * $stats['trash'] );
		$score           += $p;
		$factors['trash'] = array( __( 'Removed by a moderator', 'lekhana-discussion-pro' ), number_format_i18n( $stats['trash'] ), $p );

		// Reports against their comments.
		$reports = 0;
		if ( '' !== $email || $user_id ) {
			$where_c = $user_id ? $wpdb->prepare( '(c.comment_author_email = %s OR c.user_id = %d)', $email, $user_id ) : $wpdb->prepare( 'c.comment_author_email = %s', $email );
			$rt = LKDP_Install::table( 'reports' );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Reports table joined with the commenter's comments; $where_c is prepared above.
			$reports = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$rt} r INNER JOIN {$wpdb->comments} c ON c.comment_ID = r.comment_id WHERE {$where_c} AND r.status NOT IN ('dismissed','rejected')" );
		}
		$p                  = - min( 24, 6 * $reports );
		$score             += $p;
		$factors['reports'] = array( __( 'Reports against', 'lekhana-discussion-pro' ), number_format_i18n( $reports ), $p );

		// Account.
		$acc_points = 0;
		$acc_bits   = array();
		if ( $user_id ) {
			$acc_points += 10;
			$acc_bits[]  = __( 'Registered user', 'lekhana-discussion-pro' );
			if ( class_exists( 'SARALOPA_Account' ) && method_exists( 'SARALOPA_Account', 'linked' ) && SARALOPA_Account::linked( $user_id ) ) {
				$acc_points += 5;
				$acc_bits[]  = __( 'linked social login', 'lekhana-discussion-pro' );
			}
		}
		if ( function_exists( 'wc_customer_bought_product' ) && ( '' !== $email || $user_id ) && self::is_customer( $email, $user_id ) ) {
			$acc_points += 10;
			$acc_bits[]  = __( 'verified customer', 'lekhana-discussion-pro' );
		}
		/**
		 * Extra account points (for example membership plugins).
		 *
		 * @param int    $acc_points Points.
		 * @param string $email      Email.
		 * @param int    $user_id    User.
		 */
		$acc_points         = (int) apply_filters( 'lkdp_trust_account_points', $acc_points, $email, $user_id );
		$score             += $acc_points;
		$factors['account'] = array( __( 'Account', 'lekhana-discussion-pro' ), $acc_bits ? implode( ', ', $acc_bits ) : __( 'Guest', 'lekhana-discussion-pro' ), $acc_points );

		// History: how long since their first approved comment.
		$p    = 0;
		$hist = __( 'No history', 'lekhana-discussion-pro' );
		if ( $stats['first'] ) {
			$days = ( time() - strtotime( $stats['first'] . ' UTC' ) ) / DAY_IN_SECONDS;
			if ( $days >= 365 && $n >= 3 ) {
				$p    = 15;
				$hist = __( 'Established', 'lekhana-discussion-pro' );
			} elseif ( $days >= 90 ) {
				$p    = 10;
				$hist = __( 'Regular', 'lekhana-discussion-pro' );
			} elseif ( $days >= 30 ) {
				$p    = 5;
				$hist = __( 'Recent', 'lekhana-discussion-pro' );
			} else {
				$hist = __( 'New', 'lekhana-discussion-pro' );
			}
		}
		$score             += $p;
		$factors['history'] = array( __( 'Account history', 'lekhana-discussion-pro' ), $hist, $p );

		// Link behaviour.
		$p    = 0;
		$link = __( 'No links', 'lekhana-discussion-pro' );
		if ( $n > 0 ) {
			$share = $stats['links'] / $n;
			if ( $share > 0.5 && $n >= 2 ) {
				$p    = -10;
				$link = __( 'Links in most comments', 'lekhana-discussion-pro' );
			} elseif ( $share > 0 ) {
				$link = __( 'Links now and then', 'lekhana-discussion-pro' );
			}
		}
		$score           += $p;
		$factors['links'] = array( __( 'Link behaviour', 'lekhana-discussion-pro' ), $link, $p );

		// Votes received and featured comments.
		$votes    = 0;
		$featured = 0;
		if ( $n > 0 ) {
			$where2 = $user_id ? $wpdb->prepare( '(c.comment_author_email = %s OR c.user_id = %d)', $email, $user_id ) : $wpdb->prepare( 'c.comment_author_email = %s', $email );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Sum of vote and featured meta over the commenter's approved comments; $where2 is prepared above.
			$row      = $wpdb->get_row( "SELECT SUM(CASE WHEN m.meta_key = '_lkdp_score' THEN CAST(m.meta_value AS SIGNED) ELSE 0 END) AS votes, SUM(CASE WHEN m.meta_key = '_lkdp_featured' THEN 1 ELSE 0 END) AS featured FROM {$wpdb->commentmeta} m INNER JOIN {$wpdb->comments} c ON c.comment_ID = m.comment_id WHERE {$where2} AND c.comment_approved = '1' AND m.meta_key IN ('_lkdp_score','_lkdp_featured')" );
			$votes    = $row ? (int) $row->votes : 0;
			$featured = $row ? (int) $row->featured : 0;
		}
		$p                = $votes > 0 ? min( 10, (int) ceil( $votes / 2 ) ) : max( -10, $votes );
		$p               += min( 10, 5 * $featured );
		$score           += $p;
		$vote_text        = ( $votes > 0 ? '+' : '' ) . number_format_i18n( $votes );
		if ( $featured ) {
			/* translators: %s: number of featured comments. */
			$vote_text .= ' · ' . sprintf( _n( '%s featured', '%s featured', $featured, 'lekhana-discussion-pro' ), number_format_i18n( $featured ) );
		}
		$factors['votes'] = array( __( 'Votes received', 'lekhana-discussion-pro' ), $vote_text, $p );

		/**
		 * Change a trust score.
		 *
		 * @param int    $score   Score before clamping.
		 * @param array  $factors Factors.
		 * @param string $email   Email.
		 * @param int    $user_id User.
		 */
		$score = (int) apply_filters( 'lkdp_trust_score', $score, $factors, $email, $user_id );
		$score = max( 0, min( 100, $score ) );
		$band  = self::band( $score );
		$lines = array();
		foreach ( $factors as $f ) {
			$lines[] = $f[0] . ' ' . $f[1];
		}
		return array(
			'score'   => $score,
			'band'    => $band['key'],
			'label'   => $band['label'],
			'color'   => $band['color'],
			'lines'   => $lines,
			'factors' => $factors,
			'email'   => $email,
		);
	}

	/**
	 * Has this person bought something in the WooCommerce shop?
	 *
	 * @param string $email   Email.
	 * @param int    $user_id User.
	 * @return bool
	 */
	private static function is_customer( $email, $user_id ) {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return false;
		}
		$args = array(
			'limit'  => 1,
			'status' => array( 'wc-completed', 'wc-processing' ),
			'return' => 'ids',
		);
		if ( $user_id ) {
			$args['customer_id'] = $user_id;
		} else {
			$args['billing_email'] = $email;
		}
		$orders = wc_get_orders( $args );
		return ! empty( $orders );
	}

	/**
	 * Small HTML badge: ring + band, with the explanation in a tooltip.
	 *
	 * @param WP_Comment|int|string $who Comment or email.
	 * @return string
	 */
	public static function badge( $who ) {
		$e = self::explain( $who );
		return '<span class="moderation-trust" title="' . esc_attr( implode( "\n", $e['lines'] ) ) . '"><span class="lekhana-score moderation-trust__ring" style="--v:' . (int) $e['score'] . ';--c:' . esc_attr( $e['color'] ) . '"><span>' . (int) $e['score'] . '</span></span><span class="moderation-trust__label">' . esc_html( $e['label'] ) . '</span></span>';
	}

	/**
	 * Explanation panel HTML, like "92/100 Trusted commenter · Previously approved 45 · …".
	 *
	 * @param WP_Comment|int|string $who Comment or email.
	 * @return string
	 */
	public static function panel( $who ) {
		$e    = self::explain( $who );
		$html = '<div class="moderation-trustpanel"><div class="moderation-trustpanel__head"><span class="lekhana-score" style="--v:' . (int) $e['score'] . ';--c:' . esc_attr( $e['color'] ) . '"><span>' . (int) $e['score'] . '</span></span><div><strong>' . esc_html( (int) $e['score'] . '/100 ' . $e['label'] ) . '</strong>';
		if ( $who instanceof WP_Comment ) {
			$at = get_comment_meta( $who->comment_ID, '_lkdp_trust', true );
			if ( '' !== $at && (int) $at !== (int) $e['score'] ) {
				/* translators: %d: score when the comment was sent. */
				$html .= '<div class="lekhana-muted">' . esc_html( sprintf( __( 'When this comment was sent: %d', 'lekhana-discussion-pro' ), (int) $at ) ) . '</div>';
			}
		}
		$html .= '</div></div><ul class="moderation-trustpanel__list">';
		foreach ( $e['factors'] as $f ) {
			$cls   = $f[2] > 0 ? 'is-up' : ( $f[2] < 0 ? 'is-down' : '' );
			$html .= '<li class="' . esc_attr( $cls ) . '"><span>' . esc_html( $f[0] ) . '</span><strong>' . esc_html( $f[1] ) . '</strong><em>' . esc_html( ( $f[2] > 0 ? '+' : '' ) . (int) $f[2] ) . '</em></li>';
		}
		return $html . '</ul></div>';
	}

	/**
	 * A comment changed status: the commenter's score changes.
	 *
	 * @param string     $new     New status.
	 * @param string     $old     Old status.
	 * @param WP_Comment $comment Comment.
	 */
	public static function on_status( $new, $old, $comment ) {
		self::flush( $comment->comment_author_email );
	}

	/**
	 * A new comment: forget the cached score and store the score at submit if protection did not.
	 *
	 * @param int $comment_id Comment.
	 */
	public static function on_post( $comment_id ) {
		$c = get_comment( $comment_id );
		if ( ! $c ) {
			return;
		}
		if ( '' === get_comment_meta( $comment_id, '_lkdp_trust', true ) ) {
			update_comment_meta( $comment_id, '_lkdp_trust', self::score( $c ) );
		}
		self::flush( $c->comment_author_email );
	}

	/**
	 * Give older comments a stored score so they can be filtered by trust (a few hundred per run).
	 *
	 * @param int $limit Comments per run.
	 * @return int Comments scored.
	 */
	public static function backfill( $limit = 400 ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Finds comments without a stored score, in batches.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT c.comment_ID FROM {$wpdb->comments} c LEFT JOIN {$wpdb->commentmeta} m ON m.comment_id = c.comment_ID AND m.meta_key = '_lkdp_trust' WHERE m.meta_id IS NULL AND c.comment_type NOT IN ('pingback','trackback','note') ORDER BY c.comment_ID DESC LIMIT %d",
				(int) $limit
			)
		);
		foreach ( $ids as $id ) {
			update_comment_meta( (int) $id, '_lkdp_trust', self::score( (int) $id ) );
		}
		return count( $ids );
	}
}
