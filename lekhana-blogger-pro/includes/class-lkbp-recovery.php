<?php
/**
 * Recovery: one screen to get lost work back.
 *
 * Tabs: Trash (restore many posts, back to where they were), Forgotten drafts, Unsaved changes
 * (autosaves newer than the post), Shrunk posts (published posts that lost most of their text),
 * Missing images and Big changes (a post rewritten by someone who rarely edits it, or at night).
 *
 * The last three come from a check that runs in batches (button or daily cron) and is stored in
 * the option "lkbp_recovery". Hidden items are kept in "lkbp_recovery_dismissed".
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recovery.
 */
class LKBP_Recovery {

	const SLUG      = 'lekhana-recovery';
	const OPTION    = 'lkbp_recovery';
	const DISMISSED = 'lkbp_recovery_dismissed';
	const SETTINGS  = 'lkbp_recovery_settings';
	const BATCH     = 40;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_post_lkbp_recovery', array( __CLASS__, 'handle' ) );
		add_action( 'lkbp_daily', array( __CLASS__, 'cron' ) );
		add_filter( 'lekhana_messages', array( __CLASS__, 'messages' ) );
	}

	/**
	 * Admin page.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Recovery', 'lekhana-blogger-pro' ), __( 'Recovery', 'lekhana-blogger-pro' ), 'edit_posts', array( __CLASS__, 'page' ), 84 );
	}

	/**
	 * Script for the "Check now" button.
	 */
	public static function assets() {
		if ( ! class_exists( 'Lekhana_Admin' ) || ! Lekhana_Admin::is_screen( array( self::SLUG ) ) ) {
			return;
		}
		wp_enqueue_script( 'lkbp-editorial-recovery', LKBP_URL . 'assets/js/editorial-recovery.js', array( 'wp-i18n' ), lkbp_asset_version( 'assets/js/editorial-recovery.js' ), true );
		wp_set_script_translations( 'lkbp-editorial-recovery', 'lekhana-blogger-pro' );
		wp_localize_script(
			'lkbp-editorial-recovery',
			'lkbpRecovery',
			array(
				'rest'  => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/**
	 * Messages after an action.
	 *
	 * @param array $m Messages.
	 * @return array
	 */
	public static function messages( $m ) {
		$m['rec_restored']  = __( 'The posts were restored.', 'lekhana-blogger-pro' );
		$m['rec_deleted']   = __( 'The posts were deleted for good.', 'lekhana-blogger-pro' );
		$m['rec_trashed']   = __( 'The drafts were moved to the trash.', 'lekhana-blogger-pro' );
		$m['rec_used']      = __( 'The unsaved changes are now part of the post.', 'lekhana-blogger-pro' );
		$m['rec_discarded'] = __( 'The unsaved changes were thrown away.', 'lekhana-blogger-pro' );
		$m['rec_reverted']  = __( 'The earlier version is back. The version before was kept, so you can undo this.', 'lekhana-blogger-pro' );
		$m['rec_hidden']    = __( 'Hidden from this list.', 'lekhana-blogger-pro' );
		$m['rec_none']      = __( 'Please choose at least one post.', 'lekhana-blogger-pro' );
		$m['rec_saved']     = __( 'Settings saved.', 'lekhana-blogger-pro' );
		return $m;
	}

	// ---------------------------------------------------------------------------------------------
	// Helpers.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Words in some HTML.
	 *
	 * @param string $html HTML.
	 * @return int
	 */
	public static function words( $html ) {
		$text = trim( wp_strip_all_tags( strip_shortcodes( (string) $html ) ) );
		return '' === $text ? 0 : count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
	}

	/**
	 * How alike two texts are (0 = nothing in common, 1 = the same), using 4-word shingles.
	 *
	 * @param string $a HTML.
	 * @param string $b HTML.
	 * @return float
	 */
	public static function similarity( $a, $b ) {
		$sa = self::shingles( $a );
		$sb = self::shingles( $b );
		if ( ! $sa && ! $sb ) {
			return 1.0;
		}
		if ( ! $sa || ! $sb ) {
			return 0.0;
		}
		$inter = count( array_intersect_key( $sa, $sb ) );
		$union = count( $sa + $sb );
		return $union ? $inter / $union : 1.0;
	}

	/**
	 * Shingles of a text.
	 *
	 * @param string $html HTML.
	 * @return array hash => true
	 */
	private static function shingles( $html ) {
		$text  = function_exists( 'mb_strtolower' ) ? mb_strtolower( wp_strip_all_tags( strip_shortcodes( (string) $html ) ) ) : strtolower( wp_strip_all_tags( strip_shortcodes( (string) $html ) ) );
		$words = preg_split( '/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		$n     = count( $words );
		if ( $n && $n < 4 ) {
			$out[ md5( implode( ' ', $words ) ) ] = true;
		}
		for ( $i = 0; $i + 4 <= $n; $i++ ) {
			$out[ md5( implode( ' ', array_slice( $words, $i, 4 ) ) ) ] = true;
		}
		return $out;
	}

	/**
	 * Stored check results.
	 *
	 * @return array
	 */
	public static function results() {
		$r = get_option( self::OPTION, array() );
		$r = is_array( $r ) ? $r : array();
		return wp_parse_args(
			$r,
			array(
				'time'    => 0,
				'shrunk'  => array(),
				'images'  => array(),
				'changes' => array(),
			)
		);
	}

	/**
	 * Hidden items.
	 *
	 * @return array key => time
	 */
	private static function dismissed() {
		$d = get_option( self::DISMISSED, array() );
		return is_array( $d ) ? $d : array();
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::SETTINGS, array() );
		return wp_parse_args(
			is_array( $s ) ? $s : array(),
			array(
				'external' => false,
			)
		);
	}

	/**
	 * Results of one kind, without hidden items or posts the user may not edit.
	 *
	 * @param string $kind shrunk, images or changes.
	 * @return array
	 */
	public static function visible( $kind ) {
		$all  = self::results();
		$hide = self::dismissed();
		$out  = array();
		foreach ( (array) $all[ $kind ] as $item ) {
			if ( isset( $hide[ $item['key'] ] ) || ! current_user_can( 'edit_post', $item['post'] ) ) {
				continue;
			}
			$p = get_post( $item['post'] );
			if ( ! $p || 'trash' === $p->post_status ) {
				continue;
			}
			$out[] = $item;
		}
		return $out;
	}

	// ---------------------------------------------------------------------------------------------
	// The check.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Published posts to check, by ID.
	 *
	 * @param int $offset Offset.
	 * @param int $limit  Limit.
	 * @return array [ ids, total ]
	 */
	private static function batch_ids( $offset, $limit ) {
		$q = new WP_Query(
			array(
				'post_type'      => LKBP_Statuses::post_types(),
				'post_status'    => 'publish',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'posts_per_page' => $limit,
				'offset'         => $offset,
				'fields'         => 'ids',
				'no_found_rows'  => false,
			)
		);
		return array( array_map( 'intval', $q->posts ), (int) $q->found_posts );
	}

	/**
	 * Check one batch of posts. The first batch starts a new list; the last one saves it.
	 *
	 * @param int $offset Offset.
	 * @return array { done, next, total }
	 */
	public static function scan( $offset = 0 ) {
		list( $ids, $total ) = self::batch_ids( $offset, self::BATCH );
		$tmp                 = 0 === $offset ? array() : get_option( self::OPTION . '_tmp', array() );
		$tmp                 = wp_parse_args(
			is_array( $tmp ) ? $tmp : array(),
			array(
				'shrunk'   => array(),
				'images'   => array(),
				'changes'  => array(),
				'external' => 0,
			)
		);
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post ) {
				continue;
			}
			$s = self::check_shrunk( $post );
			if ( $s ) {
				$tmp['shrunk'][] = $s;
			}
			foreach ( self::check_images( $post, $tmp['external'] ) as $img ) {
				$tmp['images'][] = $img;
			}
			$c = self::check_change( $post );
			if ( $c ) {
				$tmp['changes'][] = $c;
			}
		}
		$next = $offset + count( $ids );
		$done = ! $ids || $next >= $total;
		if ( $done ) {
			unset( $tmp['external'] );
			$tmp['time'] = time();
			update_option( self::OPTION, $tmp, false );
			delete_option( self::OPTION . '_tmp' );
		} else {
			update_option( self::OPTION . '_tmp', $tmp, false );
		}
		return array(
			'done'  => $done,
			'next'  => $next,
			'total' => $total,
		);
	}

	/**
	 * Daily check (stops after 20 seconds and keeps what it found so far).
	 */
	public static function cron() {
		$start  = microtime( true );
		$offset = 0;
		do {
			$r      = self::scan( $offset );
			$offset = $r['next'];
		} while ( ! $r['done'] && microtime( true ) - $start < 20 );
		if ( ! $r['done'] ) {
			$tmp         = get_option( self::OPTION . '_tmp', array() );
			$tmp         = is_array( $tmp ) ? $tmp : array();
			$tmp['time'] = time();
			unset( $tmp['external'] );
			update_option( self::OPTION, $tmp, false );
			delete_option( self::OPTION . '_tmp' );
		}
		// Forget hidden items after a year.
		$hide = self::dismissed();
		foreach ( $hide as $k => $t ) {
			if ( $t < time() - YEAR_IN_SECONDS ) {
				unset( $hide[ $k ] );
			}
		}
		update_option( self::DISMISSED, $hide, false );
	}

	/**
	 * Earlier full versions of a post: revisions (not autosaves), then snapshots.
	 *
	 * @param WP_Post $post      Post.
	 * @param bool    $snapshots Also look at snapshots (always when there are no revisions).
	 * @return array List of [ source, id, content, time, user ]; revisions first, newest first.
	 */
	private static function earlier( $post, $snapshots = false ) {
		$out = array();
		foreach ( wp_get_post_revisions(
			$post->ID,
			array(
				'order'          => 'DESC',
				'posts_per_page' => 8,
				'check_enabled'  => false,
			)
		) as $rev ) {
			if ( wp_is_post_autosave( $rev ) ) {
				continue;
			}
			$out[] = array(
				'source'  => 'revision',
				'id'      => (int) $rev->ID,
				'content' => $rev->post_content,
				'time'    => strtotime( $rev->post_date_gmt . ' UTC' ),
				'user'    => (int) $rev->post_author,
			);
		}
		if ( ( $snapshots || ! $out ) && class_exists( 'LKBP_Snapshots' ) && method_exists( 'LKBP_Snapshots', 'for_post' ) ) {
			foreach ( array_slice( LKBP_Snapshots::for_post( $post->ID ), 0, 8 ) as $row ) {
				$snap = LKBP_Snapshots::get( (int) $row['id'] );
				if ( $snap && isset( $snap['data']['content'] ) ) {
					$out[] = array(
						'source'  => 'snapshot',
						'id'      => (int) $snap['id'],
						'content' => (string) $snap['data']['content'],
						'time'    => strtotime( $snap['created'] . ' UTC' ),
						'user'    => (int) $snap['user_id'],
					);
				}
			}
		}
		return $out;
	}

	/**
	 * A published post that lost more than 70% of its words (or all of them).
	 *
	 * @param WP_Post $post Post.
	 * @return array|null
	 */
	private static function check_shrunk( $post ) {
		$now  = self::words( $post->post_content );
		$best = null;
		foreach ( self::earlier( $post, true ) as $v ) {
			$w = self::words( $v['content'] );
			if ( ! $best || $w > $best['words'] ) {
				$best          = $v;
				$best['words'] = $w;
			}
		}
		if ( ! $best ) {
			return null;
		}
		$min   = (int) apply_filters( 'lkbp_recovery_shrunk_min_words', 80 );
		$ratio = (float) apply_filters( 'lkbp_recovery_shrunk_ratio', 0.3 );
		$empty = 0 === $now && $best['words'] >= 10;
		if ( ! $empty && ( $best['words'] < $min || $now >= $best['words'] * $ratio ) ) {
			return null;
		}
		return array(
			'key'    => 'shrunk:' . $post->ID . ':' . $best['source'] . $best['id'],
			'post'   => (int) $post->ID,
			'now'    => $now,
			'before' => $best['words'],
			'source' => $best['source'],
			'ref'    => $best['id'],
			'time'   => $best['time'],
		);
	}

	/**
	 * Missing images of a post.
	 *
	 * @param WP_Post $post     Post.
	 * @param int     $external External checks made so far in this run (updated).
	 * @return array
	 */
	private static function check_images( $post, &$external ) {
		$out   = array();
		$add   = static function ( $what, $ref, $label ) use ( $post, &$out ) {
			$out[] = array(
				'key'   => 'image:' . $post->ID . ':' . md5( $what . $ref ),
				'post'  => (int) $post->ID,
				'what'  => $what,
				'ref'   => $ref,
				'label' => $label,
			);
		};
		$thumb = (int) get_post_meta( $post->ID, '_thumbnail_id', true );
		if ( $thumb ) {
			$att = get_post( $thumb );
			if ( ! $att || 'attachment' !== $att->post_type ) {
				$add( 'featured', (string) $thumb, '' );
			} else {
				$file = get_attached_file( $thumb );
				if ( $file && ! file_exists( $file ) ) {
					$add( 'featured_file', (string) $thumb, wp_basename( $file ) );
				}
			}
		}
		$html = (string) $post->post_content;
		if ( false === strpos( $html, '<img' ) ) {
			return $out;
		}
		$seen = array();
		if ( preg_match_all( '/wp-image-(\d+)/', $html, $m ) ) {
			foreach ( array_unique( array_map( 'intval', $m[1] ) ) as $aid ) {
				$att = get_post( $aid );
				if ( ! $att || 'attachment' !== $att->post_type ) {
					$add( 'deleted', (string) $aid, '' );
					$seen[ $aid ] = true;
				}
			}
		}
		$up       = wp_get_upload_dir();
		$base     = set_url_scheme( $up['baseurl'], 'http' );
		$settings = self::settings();
		if ( preg_match_all( '/<img[^>]+src=(["\'])([^"\']+)\1/i', $html, $m ) ) {
			foreach ( array_unique( $m[2] ) as $src ) {
				$src  = html_entity_decode( $src, ENT_QUOTES );
				$norm = set_url_scheme( strtok( $src, '?' ), 'http' );
				if ( 0 === strpos( $norm, $base . '/' ) ) {
					$path = $up['basedir'] . substr( $norm, strlen( $base ) );
					if ( false === strpos( $path, '..' ) && ! file_exists( rawurldecode( $path ) ) ) {
						$add( 'file', $src, wp_basename( $path ) );
					}
				} elseif ( $settings['external'] && preg_match( '#^https?://#i', $src ) && $external < 30 ) {
					++$external;
					$res  = wp_safe_remote_head(
						$src,
						array(
							'timeout'     => 5,
							'redirection' => 3,
						)
					);
					$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
					if ( 404 === $code || 410 === $code ) {
						$add( 'external', $src, wp_parse_url( $src, PHP_URL_HOST ) );
					}
				}
			}
		}
		return $out;
	}

	/**
	 * A big rewrite in the last 30 days that looks unexpected.
	 *
	 * @param WP_Post $post Post.
	 * @return array|null
	 */
	private static function check_change( $post ) {
		if ( (int) get_post_timestamp( $post, 'modified' ) < time() - 30 * DAY_IN_SECONDS ) {
			return null;
		}
		$list = self::earlier( $post );
		if ( count( $list ) < 2 || 'revision' !== $list[0]['source'] ) {
			return null;
		}
		$new = $list[0];
		$old = $list[1];
		if ( max( self::words( $new['content'] ), self::words( $old['content'] ) ) < 80 ) {
			return null;
		}
		$sim = self::similarity( $old['content'], $new['content'] );
		if ( $sim >= 0.5 ) {
			return null;
		}
		$reasons = array();
		$user    = $new['user'];
		if ( $user && (int) $post->post_author !== $user ) {
			$by_user = 0;
			foreach ( $list as $v ) {
				$by_user += $v['user'] === $user ? 1 : 0;
			}
			if ( $by_user <= 1 ) {
				$reasons[] = 'rare';
			}
		}
		$hour = (int) wp_date( 'G', $new['time'] );
		$day  = (int) wp_date( 'N', $new['time'] );
		if ( $hour < 7 || $hour >= 22 ) {
			$reasons[] = 'night';
		} elseif ( $day >= 6 ) {
			$reasons[] = 'weekend';
		}
		if ( ! $reasons && $sim >= 0.15 ) {
			return null;
		}
		return array(
			'key'     => 'change:' . $post->ID . ':' . $new['id'],
			'post'    => (int) $post->ID,
			'new'     => $new['id'],
			'old'     => $old['id'],
			'same'    => (int) round( $sim * 100 ),
			'user'    => $user,
			'time'    => $new['time'],
			'reasons' => $reasons,
		);
	}

	// ---------------------------------------------------------------------------------------------
	// Lists that need no check.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Unsaved changes: autosaves newer than their post and different from it.
	 *
	 * @return array rows: autosave ID, post ID, autosave time, user
	 */
	public static function autosaves() {
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Needs a join that WP_Query cannot do; read-only and limited.
			"SELECT a.ID AS id, a.post_parent AS post, a.post_modified_gmt AS saved, a.post_author AS user, CHAR_LENGTH(a.post_content) AS alen, CHAR_LENGTH(p.post_content) AS plen
			FROM {$wpdb->posts} a JOIN {$wpdb->posts} p ON p.ID = a.post_parent
			WHERE a.post_type = 'revision' AND a.post_name LIKE '%-autosave-v1'
			AND a.post_modified_gmt > p.post_modified_gmt
			AND p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )
			AND ( a.post_content <> p.post_content OR a.post_title <> p.post_title OR a.post_excerpt <> p.post_excerpt )
			ORDER BY a.post_modified_gmt DESC LIMIT 200"
		);
		$out  = array();
		foreach ( (array) $rows as $r ) {
			if ( current_user_can( 'edit_post', (int) $r->post ) ) {
				$out[] = $r;
			}
		}
		return $out;
	}

	/**
	 * Number of posts in the trash (that the user can edit).
	 *
	 * @param array $args Extra query args.
	 * @return WP_Query
	 */
	private static function trash_query( $args = array() ) {
		return new WP_Query(
			array_merge(
				array(
					'post_type'      => LKBP_Statuses::post_types(),
					'post_status'    => 'trash',
					'orderby'        => 'modified',
					'order'          => 'DESC',
					'posts_per_page' => 50,
					'perm'           => 'editable',
				),
				$args
			)
		);
	}

	/**
	 * Forgotten drafts.
	 *
	 * @param int   $months Months without changes.
	 * @param array $args   Extra query args.
	 * @return WP_Query
	 */
	private static function drafts_query( $months, $args = array() ) {
		return new WP_Query(
			array_merge(
				array(
					'post_type'      => LKBP_Statuses::post_types(),
					'post_status'    => array_merge( array( 'draft', 'pending' ), array_keys( LKBP_Statuses::custom() ) ),
					'orderby'        => 'modified',
					'order'          => 'ASC',
					'posts_per_page' => 50,
					'perm'           => 'editable',
					'date_query'     => array(
						array(
							// New drafts have no GMT modified date, so use the local one.
							'column' => 'post_modified',
							'before' => wp_date( 'Y-m-d H:i:s', time() - $months * 30 * DAY_IN_SECONDS ),
						),
					),
				),
				$args
			)
		);
	}

	// ---------------------------------------------------------------------------------------------
	// REST.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Routes.
	 */
	public static function routes() {
		register_rest_route(
			'lkbp/v1',
			'/recovery/scan',
			array(
				'methods'             => 'POST',
				'callback'            => static function ( WP_REST_Request $r ) {
					return rest_ensure_response( self::scan( absint( $r['offset'] ) ) );
				},
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'offset' => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
				),
			)
		);
	}

	// ---------------------------------------------------------------------------------------------
	// Actions.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Form handler for all tabs.
	 */
	public static function handle() {
		check_admin_referer( 'lkbp_recovery' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-blogger-pro' ) );
		}
		$tab  = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'trash';
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $tab );
		$back = remove_query_arg( 'lekhana_msg', $back );
		// A button on one row ("do:id") wins over the bulk action.
		$row = isset( $_POST['row'] ) ? sanitize_text_field( wp_unslash( $_POST['row'] ) ) : '';
		if ( $row && false !== strpos( $row, ':' ) ) {
			list( $do, $one ) = explode( ':', $row, 2 );
			$ids              = array( $one );
		} else {
			$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
			$ids = isset( $_POST['ids'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['ids'] ) ) : array();
		}
		$do = sanitize_key( $do );
		if ( 'settings' === $do ) {
			if ( current_user_can( 'manage_options' ) ) {
				update_option( self::SETTINGS, array( 'external' => ! empty( $_POST['external'] ) ), false );
			}
			wp_safe_redirect( add_query_arg( 'lekhana_msg', 'rec_saved', $back ) );
			exit;
		}
		if ( ! $ids ) {
			wp_safe_redirect( add_query_arg( 'lekhana_msg', 'rec_none', $back ) );
			exit;
		}
		$msg = 'error';
		switch ( $do ) {
			case 'restore':
				$keep = ! empty( $_POST['previous'] );
				if ( $keep ) {
					add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
				}
				foreach ( array_map( 'absint', $ids ) as $id ) {
					if ( current_user_can( 'delete_post', $id ) && 'trash' === get_post_status( $id ) ) {
						wp_untrash_post( $id );
					}
				}
				if ( $keep ) {
					remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );
				}
				$msg = 'rec_restored';
				break;
			case 'delete':
				foreach ( array_map( 'absint', $ids ) as $id ) {
					if ( current_user_can( 'delete_post', $id ) && 'trash' === get_post_status( $id ) ) {
						wp_delete_post( $id, true );
					}
				}
				$msg = 'rec_deleted';
				break;
			case 'trash':
				foreach ( array_map( 'absint', $ids ) as $id ) {
					if ( current_user_can( 'delete_post', $id ) ) {
						wp_trash_post( $id );
					}
				}
				$msg = 'rec_trashed';
				break;
			case 'use':
			case 'discard':
				foreach ( array_map( 'absint', $ids ) as $id ) {
					$rev = wp_get_post_revision( $id );
					if ( ! $rev || ! wp_is_post_autosave( $rev ) || ! current_user_can( 'edit_post', $rev->post_parent ) ) {
						continue;
					}
					if ( 'use' === $do ) {
						wp_restore_post_revision( $id );
					}
					wp_delete_post_revision( $id );
				}
				$msg = 'use' === $do ? 'rec_used' : 'rec_discarded';
				break;
			case 'revert':
				$msg = self::revert( $ids, $tab );
				break;
			case 'hide':
				$hide = self::dismissed();
				foreach ( $ids as $key ) {
					$hide[ sanitize_text_field( $key ) ] = time();
				}
				update_option( self::DISMISSED, $hide, false );
				$msg = 'rec_hidden';
				break;
		}
		wp_safe_redirect( add_query_arg( 'lekhana_msg', $msg, $back ) );
		exit;
	}

	/**
	 * Bring back the earlier version for shrunk posts or big changes.
	 *
	 * @param array  $keys Item keys.
	 * @param string $tab  shrunk or changes.
	 * @return string Message key.
	 */
	private static function revert( $keys, $tab ) {
		$kind  = 'changes' === $tab ? 'changes' : 'shrunk';
		$items = array();
		foreach ( self::visible( $kind ) as $it ) {
			$items[ $it['key'] ] = $it;
		}
		$ok = false;
		foreach ( $keys as $key ) {
			if ( ! isset( $items[ $key ] ) ) {
				continue;
			}
			$it = $items[ $key ];
			if ( 'changes' === $kind ) {
				$source = 'revision';
				$ref    = $it['old'];
			} else {
				$source = $it['source'];
				$ref    = $it['ref'];
			}
			// Keep the current state first, so this can be undone.
			if ( class_exists( 'LKBP_Snapshots' ) ) {
				LKBP_Snapshots::take( $it['post'], 'auto', true );
			}
			if ( 'revision' === $source && class_exists( 'LKBP_Revisions' ) ) {
				$res = LKBP_Revisions::restore( $it['post'], $ref, 'content' );
			} elseif ( 'snapshot' === $source && class_exists( 'LKBP_Snapshots' ) ) {
				$snap = LKBP_Snapshots::get( $ref );
				$res  = $snap && (int) $snap['post_id'] === (int) $it['post'] ? LKBP_Snapshots::restore( $it['post'], $snap['data'], array( 'text' ) ) : new WP_Error( 'lkbp_snap', 'missing' );
			} else {
				$res = new WP_Error( 'lkbp_rec', 'missing' );
			}
			if ( ! is_wp_error( $res ) ) {
				$ok   = true;
				$hide = self::dismissed();
				$hide[ $key ] = time();
				update_option( self::DISMISSED, $hide, false );
			}
		}
		return $ok ? 'rec_reverted' : 'error';
	}

	// ---------------------------------------------------------------------------------------------
	// Screen.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Tabs: key => label.
	 *
	 * @return array
	 */
	private static function tabs() {
		return array(
			'trash'    => __( 'Trash', 'lekhana-blogger-pro' ),
			'drafts'   => __( 'Forgotten drafts', 'lekhana-blogger-pro' ),
			'autosave' => __( 'Unsaved changes', 'lekhana-blogger-pro' ),
			'shrunk'   => __( 'Shrunk posts', 'lekhana-blogger-pro' ),
			'images'   => __( 'Missing images', 'lekhana-blogger-pro' ),
			'changes'  => __( 'Big changes', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Months for "forgotten".
	 *
	 * @return int
	 */
	private static function months() {
		$m = isset( $_GET['months'] ) ? absint( $_GET['months'] ) : 6; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only a list filter.
		return in_array( $m, array( 1, 3, 6, 12, 24 ), true ) ? $m : 6;
	}

	/**
	 * The screen.
	 */
	public static function page() {
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'trash'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a tab.
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'trash';
		$res  = self::results();
		$counts = array(
			'trash'    => (int) self::trash_query( array( 'fields' => 'ids', 'posts_per_page' => 1 ) )->found_posts,
			'drafts'   => (int) self::drafts_query( self::months(), array( 'fields' => 'ids', 'posts_per_page' => 1 ) )->found_posts,
			'autosave' => count( self::autosaves() ),
			'shrunk'   => count( self::visible( 'shrunk' ) ),
			'images'   => count( self::visible( 'images' ) ),
			'changes'  => count( self::visible( 'changes' ) ),
		);
		$when = $res['time'] ? sprintf(
			/* translators: %s: time ago, like "3 hours". */
			__( 'Last check: %s ago.', 'lekhana-blogger-pro' ),
			human_time_diff( (int) $res['time'] )
		) : __( 'Not checked yet.', 'lekhana-blogger-pro' );
		$check = '<button type="button" class="button lkbp-rec-scan">' . esc_html__( 'Check now', 'lekhana-blogger-pro' ) . '</button>';
		echo '<div class="wrap lekhana-wrap lkbp-recovery">';
		Lekhana_Admin::header( __( 'Recovery', 'lekhana-blogger-pro' ), __( 'Get lost work back: deleted posts, unsaved changes, posts that lost their text or images, and big changes nobody expected.', 'lekhana-blogger-pro' ), $check );
		?>
		<div class="lkbp-progress lkbp-rec-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><p class="lkbp-progress__text lekhana-muted"></p></div>
		<p class="lekhana-muted lkbp-rec-when"><?php echo esc_html( $when ); ?> <?php esc_html_e( 'Shrunk posts, missing images and big changes are checked once a day.', 'lekhana-blogger-pro' ); ?></p>
		<nav class="lekhana-tabs lkbp-rec-tabs">
			<?php foreach ( $tabs as $k => $label ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $k ) ); ?>" class="<?php echo $k === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?> <span class="lekhana-badge<?php echo $counts[ $k ] && in_array( $k, array( 'shrunk', 'images', 'changes', 'autosave' ), true ) ? ' lekhana-badge--warn' : ''; ?>"><?php echo esc_html( number_format_i18n( $counts[ $k ] ) ); ?></span></a>
			<?php endforeach; ?>
		</nav>
		<?php
		$back = admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $tab );
		if ( 'drafts' === $tab ) {
			$back = add_query_arg( 'months', self::months(), $back );
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lkbp-rec-form">
			<input type="hidden" name="action" value="lkbp_recovery" />
			<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>" />
			<input type="hidden" name="back" value="<?php echo esc_url( $back ); ?>" />
			<?php
			wp_nonce_field( 'lkbp_recovery' );
			call_user_func( array( __CLASS__, 'tab_' . $tab ) );
			?>
		</form>
		</div>
		<?php
	}

	/**
	 * Bulk bar.
	 *
	 * @param array  $actions do => label.
	 * @param string $extra   Extra HTML (escaped).
	 */
	private static function bulk_bar( $actions, $extra = '' ) {
		?>
		<div class="lekhana-toolbar lkbp-rec-bar">
			<label class="screen-reader-text" for="lkbp-rec-do"><?php esc_html_e( 'Action', 'lekhana-blogger-pro' ); ?></label>
			<select name="do" id="lkbp-rec-do">
				<?php foreach ( $actions as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Apply to selected', 'lekhana-blogger-pro' ); ?></button>
			<?php echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts by the caller. ?>
		</div>
		<?php
	}

	/**
	 * Table head with a "select all" box.
	 *
	 * @param array $cols Column labels.
	 */
	private static function head( $cols ) {
		echo '<thead><tr><td class="check-column"><label class="screen-reader-text" for="lkbp-rec-all">' . esc_html__( 'Select all', 'lekhana-blogger-pro' ) . '</label><input type="checkbox" id="lkbp-rec-all" class="lkbp-rec-all" /></td>';
		foreach ( $cols as $c ) {
			echo '<th>' . esc_html( $c ) . '</th>';
		}
		echo '</tr></thead>';
	}

	/**
	 * Checkbox cell.
	 *
	 * @param string $value Value.
	 */
	private static function check( $value ) {
		echo '<th scope="row" class="check-column"><input type="checkbox" name="ids[]" value="' . esc_attr( $value ) . '" /></th>';
	}

	/**
	 * Empty row.
	 *
	 * @param int    $cols Columns.
	 * @param string $text Text.
	 */
	private static function empty_row( $cols, $text ) {
		echo '<tr><td colspan="' . (int) $cols . '" class="lekhana-empty">' . esc_html( $text ) . '</td></tr>';
	}

	/**
	 * Post title cell.
	 *
	 * @param WP_Post $p    Post.
	 * @param bool    $edit Link to the editor.
	 */
	private static function title_cell( $p, $edit = true ) {
		$title = get_the_title( $p );
		$title = '' === $title ? __( '(no title)', 'lekhana-blogger-pro' ) : $title;
		$link  = $edit ? get_edit_post_link( $p->ID ) : '';
		echo '<td data-label="' . esc_attr__( 'Post', 'lekhana-blogger-pro' ) . '">';
		echo $link ? '<a href="' . esc_url( $link ) . '"><strong>' . esc_html( $title ) . '</strong></a>' : '<strong>' . esc_html( $title ) . '</strong>';
		echo '</td>';
	}

	/**
	 * A date.
	 *
	 * @param int $ts Timestamp.
	 * @return string
	 */
	private static function date( $ts ) {
		return $ts ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) : '–';
	}

	/**
	 * Page links.
	 *
	 * @param WP_Query $q Query.
	 */
	private static function pager( $q ) {
		if ( $q->max_num_pages < 2 ) {
			return;
		}
		$links = paginate_links(
			array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => max( 1, (int) $q->get( 'paged' ) ),
				'total'   => (int) $q->max_num_pages,
			)
		);
		echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
	}

	/**
	 * Current page.
	 *
	 * @return int
	 */
	private static function paged() {
		return isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only a page number.
	}

	/**
	 * Trash tab.
	 */
	private static function tab_trash() {
		$q      = self::trash_query( array( 'paged' => self::paged() ) );
		$labels = class_exists( 'LKBP_Statuses' ) ? LKBP_Statuses::all_labels() : array();
		$extra  = '<label class="lkbp-rec-opt"><input type="checkbox" name="previous" value="1" checked /> ' . esc_html__( 'Put posts back where they were (published posts go live again)', 'lekhana-blogger-pro' ) . '</label>';
		self::bulk_bar(
			array(
				'restore' => __( 'Restore', 'lekhana-blogger-pro' ),
				'delete'  => __( 'Delete for good', 'lekhana-blogger-pro' ),
			),
			$extra
		);
		?>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table lkbp-rec-table">
				<?php self::head( array( __( 'Post', 'lekhana-blogger-pro' ), __( 'Was', 'lekhana-blogger-pro' ), __( 'Deleted', 'lekhana-blogger-pro' ), __( 'Author', 'lekhana-blogger-pro' ), '' ) ); ?>
				<tbody>
				<?php
				foreach ( $q->posts as $p ) :
					$was  = (string) get_post_meta( $p->ID, '_wp_trash_meta_status', true );
					$time = (int) get_post_meta( $p->ID, '_wp_trash_meta_time', true );
					?>
					<tr>
						<?php self::check( (string) $p->ID ); ?>
						<?php self::title_cell( $p, false ); ?>
						<td data-label="<?php esc_attr_e( 'Was', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( isset( $labels[ $was ] ) ? $labels[ $was ] : ( $was ? $was : '–' ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Deleted', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( self::date( $time ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Author', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( get_the_author_meta( 'display_name', (int) $p->post_author ) ); ?></td>
						<td class="lkbp-rec-actions"><button type="submit" class="button button-small" name="row" value="restore:<?php echo (int) $p->ID; ?>"><?php esc_html_e( 'Restore', 'lekhana-blogger-pro' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
				<?php
				if ( ! $q->posts ) {
					self::empty_row( 6, __( 'The trash is empty.', 'lekhana-blogger-pro' ) );
				}
				?>
				</tbody>
			</table>
		</div>
		<?php
		self::pager( $q );
	}

	/**
	 * Forgotten drafts tab.
	 */
	private static function tab_drafts() {
		$months = self::months();
		$q      = self::drafts_query( $months, array( 'paged' => self::paged() ) );
		$labels = LKBP_Statuses::all_labels();
		$pick   = '<span class="lkbp-rec-opt">' . esc_html__( 'Not changed for', 'lekhana-blogger-pro' ) . ' ';
		foreach ( array( 1, 3, 6, 12, 24 ) as $m ) {
			$url   = admin_url( 'admin.php?page=' . self::SLUG . '&tab=drafts&months=' . $m );
			$text  = sprintf(
				/* translators: %d: number of months. */
				_n( '%d month', '%d months', $m, 'lekhana-blogger-pro' ),
				$m
			);
			$pick .= $m === $months ? '<strong class="lekhana-badge lekhana-badge--brand">' . esc_html( $text ) . '</strong> ' : '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a> ';
		}
		$pick .= '</span>';
		self::bulk_bar( array( 'trash' => __( 'Move to trash', 'lekhana-blogger-pro' ) ), $pick );
		?>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table lkbp-rec-table">
				<?php self::head( array( __( 'Post', 'lekhana-blogger-pro' ), __( 'Status', 'lekhana-blogger-pro' ), __( 'Last change', 'lekhana-blogger-pro' ), __( 'Words', 'lekhana-blogger-pro' ), __( 'Author', 'lekhana-blogger-pro' ) ) ); ?>
				<tbody>
				<?php foreach ( $q->posts as $p ) : ?>
					<tr>
						<?php self::check( (string) $p->ID ); ?>
						<?php self::title_cell( $p ); ?>
						<td data-label="<?php esc_attr_e( 'Status', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( isset( $labels[ $p->post_status ] ) ? $labels[ $p->post_status ] : $p->post_status ); ?></td>
						<td data-label="<?php esc_attr_e( 'Last change', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( self::date( (int) get_post_timestamp( $p, 'modified' ) ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Words', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( number_format_i18n( self::words( $p->post_content ) ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Author', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( get_the_author_meta( 'display_name', (int) $p->post_author ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php
				if ( ! $q->posts ) {
					self::empty_row( 6, __( 'No forgotten drafts. Nice and tidy!', 'lekhana-blogger-pro' ) );
				}
				?>
				</tbody>
			</table>
		</div>
		<?php
		self::pager( $q );
	}

	/**
	 * Unsaved changes tab.
	 */
	private static function tab_autosave() {
		$rows = self::autosaves();
		self::bulk_bar(
			array(
				'use'     => __( 'Use the unsaved changes', 'lekhana-blogger-pro' ),
				'discard' => __( 'Throw them away', 'lekhana-blogger-pro' ),
			)
		);
		?>
		<p class="lekhana-muted"><?php esc_html_e( 'WordPress saves your writing every minute while you edit. These posts have newer text that was never saved, for example after a closed tab or a crash.', 'lekhana-blogger-pro' ); ?></p>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table lkbp-rec-table">
				<?php self::head( array( __( 'Post', 'lekhana-blogger-pro' ), __( 'Unsaved since', 'lekhana-blogger-pro' ), __( 'By', 'lekhana-blogger-pro' ), __( 'Size', 'lekhana-blogger-pro' ), '' ) ); ?>
				<tbody>
				<?php
				foreach ( $rows as $r ) :
					$p = get_post( (int) $r->post );
					if ( ! $p ) {
						continue;
					}
					$delta = (int) $r->alen - (int) $r->plen;
					?>
					<tr>
						<?php self::check( (string) $r->id ); ?>
						<?php self::title_cell( $p ); ?>
						<td data-label="<?php esc_attr_e( 'Unsaved since', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( self::date( strtotime( $r->saved . ' UTC' ) ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'By', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( get_the_author_meta( 'display_name', (int) $r->user ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Size', 'lekhana-blogger-pro' ); ?>"><span class="lekhana-badge <?php echo $delta < 0 ? 'lekhana-badge--bad' : 'lekhana-badge--ok'; ?>"><?php echo esc_html( ( $delta > 0 ? '+' : '' ) . number_format_i18n( $delta ) ); ?></span></td>
						<td class="lkbp-rec-actions">
							<a class="button button-small" href="<?php echo esc_url( admin_url( 'revision.php?revision=' . (int) $r->id ) ); ?>"><?php esc_html_e( 'Compare', 'lekhana-blogger-pro' ); ?></a>
							<button type="submit" class="button button-small button-primary" name="row" value="use:<?php echo (int) $r->id; ?>"><?php esc_html_e( 'Use', 'lekhana-blogger-pro' ); ?></button>
							<button type="submit" class="button button-small" name="row" value="discard:<?php echo (int) $r->id; ?>"><?php esc_html_e( 'Throw away', 'lekhana-blogger-pro' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php
				if ( ! $rows ) {
					self::empty_row( 6, __( 'No unsaved changes. Everything you wrote is saved.', 'lekhana-blogger-pro' ) );
				}
				?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Shrunk posts tab.
	 */
	private static function tab_shrunk() {
		$items = self::visible( 'shrunk' );
		self::bulk_bar(
			array(
				'revert' => __( 'Bring back the longer version', 'lekhana-blogger-pro' ),
				'hide'   => __( 'Hide (it was on purpose)', 'lekhana-blogger-pro' ),
			)
		);
		?>
		<p class="lekhana-muted"><?php esc_html_e( 'Published posts that lost most of their text compared with an earlier version.', 'lekhana-blogger-pro' ); ?></p>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table lkbp-rec-table">
				<?php self::head( array( __( 'Post', 'lekhana-blogger-pro' ), __( 'Words before', 'lekhana-blogger-pro' ), __( 'Words now', 'lekhana-blogger-pro' ), __( 'Longer version from', 'lekhana-blogger-pro' ), '' ) ); ?>
				<tbody>
				<?php
				foreach ( $items as $it ) :
					$p       = get_post( $it['post'] );
					$compare = 'revision' === $it['source']
						? admin_url( 'admin.php?page=lekhana-revisions&post=' . $p->ID . '&from=' . $it['ref'] . '&to=' . $p->ID )
						: admin_url( 'admin.php?page=lekhana-versions&post=' . $p->ID );
					?>
					<tr>
						<?php self::check( $it['key'] ); ?>
						<?php self::title_cell( $p ); ?>
						<td data-label="<?php esc_attr_e( 'Words before', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( number_format_i18n( $it['before'] ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Words now', 'lekhana-blogger-pro' ); ?>"><span class="lekhana-badge lekhana-badge--bad"><?php echo esc_html( number_format_i18n( $it['now'] ) ); ?></span></td>
						<td data-label="<?php esc_attr_e( 'Longer version from', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( self::date( (int) $it['time'] ) ); ?></td>
						<td class="lkbp-rec-actions">
							<a class="button button-small" href="<?php echo esc_url( $compare ); ?>"><?php esc_html_e( 'Compare', 'lekhana-blogger-pro' ); ?></a>
							<button type="submit" class="button button-small button-primary" name="row" value="revert:<?php echo esc_attr( $it['key'] ); ?>"><?php esc_html_e( 'Bring back', 'lekhana-blogger-pro' ); ?></button>
							<button type="submit" class="button button-small" name="row" value="hide:<?php echo esc_attr( $it['key'] ); ?>"><?php esc_html_e( 'Hide', 'lekhana-blogger-pro' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php
				if ( ! $items ) {
					self::empty_row( 6, __( 'No published post lost its text.', 'lekhana-blogger-pro' ) );
				}
				?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Missing images tab.
	 */
	private static function tab_images() {
		$items = self::visible( 'images' );
		$what  = array(
			'featured'      => __( 'The featured image was deleted from the Media Library.', 'lekhana-blogger-pro' ),
			'featured_file' => __( 'The featured image file is missing on the server.', 'lekhana-blogger-pro' ),
			'deleted'       => __( 'An image in the text was deleted from the Media Library.', 'lekhana-blogger-pro' ),
			'file'          => __( 'An image file in the text is missing on the server.', 'lekhana-blogger-pro' ),
			'external'      => __( 'An image from another site no longer loads.', 'lekhana-blogger-pro' ),
		);
		self::bulk_bar( array( 'hide' => __( 'Hide (fixed or not needed)', 'lekhana-blogger-pro' ) ) );
		?>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table lkbp-rec-table">
				<?php self::head( array( __( 'Post', 'lekhana-blogger-pro' ), __( 'Problem', 'lekhana-blogger-pro' ), __( 'Image', 'lekhana-blogger-pro' ), '' ) ); ?>
				<tbody>
				<?php
				foreach ( $items as $it ) :
					$p = get_post( $it['post'] );
					?>
					<tr>
						<?php self::check( $it['key'] ); ?>
						<?php self::title_cell( $p ); ?>
						<td data-label="<?php esc_attr_e( 'Problem', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( isset( $what[ $it['what'] ] ) ? $what[ $it['what'] ] : $it['what'] ); ?></td>
						<td data-label="<?php esc_attr_e( 'Image', 'lekhana-blogger-pro' ); ?>" class="lkbp-rec-ref"><code><?php echo esc_html( $it['label'] ? $it['label'] : '#' . $it['ref'] ); ?></code></td>
						<td class="lkbp-rec-actions">
							<a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php esc_html_e( 'Fix in editor', 'lekhana-blogger-pro' ); ?></a>
							<button type="submit" class="button button-small" name="row" value="hide:<?php echo esc_attr( $it['key'] ); ?>"><?php esc_html_e( 'Hide', 'lekhana-blogger-pro' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php
				if ( ! $items ) {
					self::empty_row( 5, __( 'No missing images found.', 'lekhana-blogger-pro' ) );
				}
				?>
				</tbody>
			</table>
		</div>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<div class="lekhana-card lkbp-rec-settings">
				<label><input type="checkbox" name="external" value="1" <?php checked( self::settings()['external'] ); ?> /> <?php esc_html_e( 'Also check images that come from other sites (slower, up to 30 per check)', 'lekhana-blogger-pro' ); ?></label>
				<button type="submit" class="button" name="row" value="settings:1"><?php esc_html_e( 'Save', 'lekhana-blogger-pro' ); ?></button>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Big changes tab.
	 */
	private static function tab_changes() {
		$items   = self::visible( 'changes' );
		$reasons = array(
			'rare'    => __( 'by someone who rarely edits it', 'lekhana-blogger-pro' ),
			'night'   => __( 'at night', 'lekhana-blogger-pro' ),
			'weekend' => __( 'on a weekend', 'lekhana-blogger-pro' ),
		);
		self::bulk_bar(
			array(
				'hide'   => __( 'Hide (the change is fine)', 'lekhana-blogger-pro' ),
				'revert' => __( 'Bring back the version before', 'lekhana-blogger-pro' ),
			)
		);
		?>
		<p class="lekhana-muted"><?php esc_html_e( 'Posts that were mostly rewritten in the last 30 days, especially by someone who rarely edits them or outside working hours.', 'lekhana-blogger-pro' ); ?></p>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table lkbp-rec-table">
				<?php self::head( array( __( 'Post', 'lekhana-blogger-pro' ), __( 'Text kept', 'lekhana-blogger-pro' ), __( 'Changed', 'lekhana-blogger-pro' ), __( 'Why it stands out', 'lekhana-blogger-pro' ), '' ) ); ?>
				<tbody>
				<?php
				foreach ( $items as $it ) :
					$p   = get_post( $it['post'] );
					$why = array();
					foreach ( (array) $it['reasons'] as $r ) {
						if ( isset( $reasons[ $r ] ) ) {
							$why[] = $reasons[ $r ];
						}
					}
					?>
					<tr>
						<?php self::check( $it['key'] ); ?>
						<?php self::title_cell( $p ); ?>
						<td data-label="<?php esc_attr_e( 'Text kept', 'lekhana-blogger-pro' ); ?>"><span class="lekhana-badge lekhana-badge--warn"><?php echo esc_html( $it['same'] . '%' ); ?></span></td>
						<td data-label="<?php esc_attr_e( 'Changed', 'lekhana-blogger-pro' ); ?>">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: date, 2: person. */
									__( '%1$s by %2$s', 'lekhana-blogger-pro' ),
									self::date( (int) $it['time'] ),
									$it['user'] ? get_the_author_meta( 'display_name', (int) $it['user'] ) : __( 'someone', 'lekhana-blogger-pro' )
								)
							);
							?>
						</td>
						<td data-label="<?php esc_attr_e( 'Why it stands out', 'lekhana-blogger-pro' ); ?>"><?php echo esc_html( $why ? implode( ', ', $why ) : __( 'almost all text is new', 'lekhana-blogger-pro' ) ); ?></td>
						<td class="lkbp-rec-actions">
							<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-revisions&post=' . $p->ID . '&from=' . $it['old'] . '&to=' . $it['new'] ) ); ?>"><?php esc_html_e( 'Compare', 'lekhana-blogger-pro' ); ?></a>
							<button type="submit" class="button button-small" name="row" value="hide:<?php echo esc_attr( $it['key'] ); ?>"><?php esc_html_e( 'Looks fine', 'lekhana-blogger-pro' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php
				if ( ! $items ) {
					self::empty_row( 6, __( 'No unexpected big changes.', 'lekhana-blogger-pro' ) );
				}
				?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
