<?php
/**
 * Bulk changes for the posts manager: edit (terms, author, status, date, featured image, layout,
 * comments, format, sticky, expiry), status changes (publish, draft, pending, private, archive,
 * trash, restore, delete), scheduling with intervals, and duplication. The browser sends the
 * selected posts in small batches, so hundreds or thousands of posts never time out.
 *
 * REST (namespace matam/v1):
 *   POST bulk       { action, ids: [..up to 100], args }  → { done: [ids], failed: [{id,title,error}], created: [ids] }
 *   POST bulk/plan  { ids: [...], options }                → { plan: [{id,title,date,nice}] }
 *   POST bulk/log   { action, label, count, failed }       → writes one summary entry in the activity log
 *
 * Add-ons handle their own bulk actions with the filter "matam_bulk_apply".
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bulk.
 */
class Matam_Bulk {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Routes.
	 */
	public static function routes() {
		$can = array( 'Matam_Manager', 'can' );
		register_rest_route(
			'matam/v1',
			'/bulk',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_bulk' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'matam/v1',
			'/bulk/plan',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_plan' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'matam/v1',
			'/bulk/log',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_log' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * POST bulk: one batch.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_bulk( $r ) {
		$in     = (array) $r->get_json_params();
		$action = isset( $in['action'] ) ? sanitize_key( $in['action'] ) : '';
		$ids    = array_slice( array_filter( array_map( 'absint', isset( $in['ids'] ) ? (array) $in['ids'] : array() ) ), 0, 100 );
		$args   = isset( $in['args'] ) && is_array( $in['args'] ) ? $in['args'] : array();
		if ( '' === $action || ! $ids ) {
			return new WP_Error( 'matam_bulk', __( 'Nothing to do.', 'matam-blog-manager' ), array( 'status' => 400 ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Some hosts disable it.
		}
		Matam_Activity_Tracker::$via = 'schedule' === $action ? 'schedule' : ( 'duplicate' === $action ? 'duplicate' : 'bulk' );
		wp_defer_term_counting( true );
		$out = array(
			'done'    => array(),
			'failed'  => array(),
			'created' => array(),
		);
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post || ! in_array( $post->post_type, Matam_Settings::post_types(), true ) ) {
				$out['failed'][] = array(
					'id'    => $id,
					'title' => '#' . $id,
					'error' => __( 'That post no longer exists.', 'matam-blog-manager' ),
				);
				continue;
			}
			if ( ! current_user_can( 'edit_post', $id ) ) {
				$result = new WP_Error( 'matam_cap', __( 'You are not allowed to change this post.', 'matam-blog-manager' ) );
			} else {
				$result = self::apply( $action, $post, $args );
			}
			if ( is_wp_error( $result ) ) {
				$out['failed'][] = array(
					'id'    => $id,
					'title' => '' !== $post->post_title ? $post->post_title : '#' . $id,
					'error' => $result->get_error_message(),
				);
			} else {
				$out['done'][] = $id;
				if ( is_int( $result ) && $result > 0 && $result !== $id ) {
					$out['created'][] = $result;
				}
			}
		}
		wp_defer_term_counting( false );
		return $out;
	}

	/**
	 * Apply one action to one post.
	 *
	 * @param string  $action Action.
	 * @param WP_Post $post   Post.
	 * @param array   $args   Arguments.
	 * @return true|int|WP_Error True, a new post ID (duplicate) or an error.
	 */
	public static function apply( $action, $post, $args ) {
		switch ( $action ) {
			case 'edit':
				return self::edit( $post, $args );
			case 'status':
				return self::status( $post, isset( $args['status'] ) ? sanitize_key( (string) $args['status'] ) : '' );
			case 'schedule':
				$dates = isset( $args['dates'] ) && is_array( $args['dates'] ) ? $args['dates'] : array();
				if ( ! isset( $dates[ $post->ID ] ) ) {
					return new WP_Error( 'matam_plan', __( 'No date was planned for this post.', 'matam-blog-manager' ) );
				}
				return self::schedule( $post, (string) $dates[ $post->ID ] );
			case 'duplicate':
				return Matam_Duplicate::duplicate( $post, Matam_Duplicate::sanitize( isset( $args['options'] ) ? $args['options'] : array() ) );
		}
		/**
		 * Run a bulk action added with "matam_manager_bulk_actions". Return true (or a WP_Error).
		 * The current user can edit the post (checked before).
		 *
		 * @param null|true|WP_Error $result Result (null = not handled).
		 * @param string             $action Action key.
		 * @param WP_Post            $post   Post.
		 * @param array              $args   Arguments sent by your script (unsanitized).
		 */
		$result = apply_filters( 'matam_bulk_apply', null, $action, $post, $args );
		if ( null === $result ) {
			return new WP_Error( 'matam_unknown', __( 'Unknown bulk action.', 'matam-blog-manager' ) );
		}
		return $result;
	}

	/**
	 * Change status (also trash, restore, delete).
	 *
	 * @param WP_Post $post   Post.
	 * @param string  $status Target.
	 * @return true|WP_Error
	 */
	public static function status( $post, $status ) {
		$type = get_post_type_object( $post->post_type );
		switch ( $status ) {
			case 'trash':
				if ( 'trash' === $post->post_status ) {
					return true;
				}
				if ( ! current_user_can( 'delete_post', $post->ID ) ) {
					return new WP_Error( 'matam_cap', __( 'You are not allowed to move this post to the trash.', 'matam-blog-manager' ) );
				}
				return wp_trash_post( $post->ID ) ? true : new WP_Error( 'matam_trash', __( 'Could not move it to the trash.', 'matam-blog-manager' ) );
			case 'restore':
				if ( 'trash' !== $post->post_status ) {
					return true;
				}
				if ( ! current_user_can( 'delete_post', $post->ID ) ) {
					return new WP_Error( 'matam_cap', __( 'You are not allowed to restore this post.', 'matam-blog-manager' ) );
				}
				add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
				$ok = wp_untrash_post( $post->ID );
				remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );
				return $ok ? true : new WP_Error( 'matam_restore', __( 'Could not restore it.', 'matam-blog-manager' ) );
			case 'delete':
				if ( ! current_user_can( 'delete_post', $post->ID ) ) {
					return new WP_Error( 'matam_cap', __( 'You are not allowed to delete this post.', 'matam-blog-manager' ) );
				}
				return wp_delete_post( $post->ID, true ) ? true : new WP_Error( 'matam_delete', __( 'Could not delete it.', 'matam-blog-manager' ) );
		}
		if ( 'archive' === $status ) {
			$status = Matam_Statuses::ARCHIVED;
		}
		if ( ! Matam_Statuses::valid( $status ) || 'future' === $status ) {
			return new WP_Error( 'matam_status', __( 'Unknown status.', 'matam-blog-manager' ) );
		}
		if ( 'trash' === $post->post_status ) {
			return new WP_Error( 'matam_trashed', __( 'Restore it from the trash first.', 'matam-blog-manager' ) );
		}
		if ( $status === $post->post_status ) {
			return true;
		}
		if ( in_array( $status, array( 'publish', 'private' ), true ) && ! current_user_can( $type->cap->publish_posts ) ) {
			return new WP_Error( 'matam_publish', __( 'You are not allowed to publish this post.', 'matam-blog-manager' ) );
		}
		$data = array(
			'ID'          => $post->ID,
			'post_status' => $status,
		);
		if ( 'publish' === $status && 'future' === $post->post_status ) {
			// Publish a scheduled post now.
			$now                   = current_time( 'mysql' );
			$data['post_date']     = $now;
			$data['post_date_gmt'] = get_gmt_from_date( $now );
			$data['edit_date']     = true;
		}
		$r = wp_update_post( wp_slash( $data ), true );
		return is_wp_error( $r ) ? $r : true;
	}

	/**
	 * Schedule one post for a local date-time.
	 *
	 * @param WP_Post $post  Post.
	 * @param string  $local Y-m-d H:i:s in the site's time zone.
	 * @return true|WP_Error
	 */
	public static function schedule( $post, $local ) {
		$type = get_post_type_object( $post->post_type );
		if ( ! current_user_can( $type->cap->publish_posts ) ) {
			return new WP_Error( 'matam_publish', __( 'You are not allowed to publish this post.', 'matam-blog-manager' ) );
		}
		if ( 'trash' === $post->post_status ) {
			return new WP_Error( 'matam_trashed', __( 'Restore it from the trash first.', 'matam-blog-manager' ) );
		}
		$d = Matam_Manager::parse_local( $local );
		if ( ! $d ) {
			return new WP_Error( 'matam_date', __( 'Invalid date.', 'matam-blog-manager' ) );
		}
		$r = wp_update_post(
			wp_slash(
				array(
					'ID'            => $post->ID,
					'post_status'   => 'publish',
					'post_date'     => $d[0],
					'post_date_gmt' => $d[1],
					'edit_date'     => true,
				)
			),
			true
		);
		return is_wp_error( $r ) ? $r : true;
	}

	/**
	 * Bulk edit one post.
	 *
	 * @param WP_Post $post Post.
	 * @param array   $a    Arguments.
	 * @return true|WP_Error
	 */
	public static function edit( $post, $a ) {
		$type    = get_post_type_object( $post->post_type );
		$data    = array();
		$skipped = array();
		// Author.
		if ( ! empty( $a['author'] ) ) {
			$u = get_userdata( absint( $a['author'] ) );
			if ( $u && user_can( $u, 'edit_posts' ) && current_user_can( 'edit_others_posts' ) && post_type_supports( $post->post_type, 'author' ) ) {
				$data['post_author'] = $u->ID;
			}
		}
		// Comments.
		if ( ! empty( $a['comments'] ) && in_array( $a['comments'], array( 'open', 'closed' ), true ) ) {
			$data['comment_status'] = $a['comments'];
		}
		// Date: set or shift.
		if ( ! empty( $a['date']['mode'] ) && 'trash' !== $post->post_status ) {
			$new = null;
			if ( 'set' === $a['date']['mode'] && ! empty( $a['date']['value'] ) ) {
				$new = Matam_Manager::parse_local( (string) $a['date']['value'] );
				if ( ! $new ) {
					return new WP_Error( 'matam_date', __( 'Please enter a valid date.', 'matam-blog-manager' ) );
				}
			} elseif ( 'shift' === $a['date']['mode'] && ! empty( $a['date']['days'] ) ) {
				$days = (int) $a['date']['days'];
				$base = '0000-00-00 00:00:00' === $post->post_date_gmt && ! in_array( $post->post_status, array( 'publish', 'future', 'private' ), true ) ? current_time( 'mysql' ) : $post->post_date;
				$ts   = strtotime( $base . ' UTC' ) + $days * DAY_IN_SECONDS;
				$new  = array( gmdate( 'Y-m-d H:i:s', $ts ), get_gmt_from_date( gmdate( 'Y-m-d H:i:s', $ts ) ) );
			}
			if ( $new ) {
				$data['post_date']     = $new[0];
				$data['post_date_gmt'] = $new[1];
				$data['edit_date']     = true;
				// A published post moved into the future becomes scheduled; a scheduled one moved into the past is published.
				if ( in_array( $post->post_status, array( 'publish', 'future' ), true ) && current_user_can( $type->cap->publish_posts ) ) {
					$data['post_status'] = 'publish';
				}
			}
		}
		// Status.
		if ( ! empty( $a['status'] ) ) {
			$st = sanitize_key( (string) $a['status'] );
			if ( 'archive' === $st ) {
				$st = Matam_Statuses::ARCHIVED;
			}
			if ( Matam_Statuses::valid( $st ) && 'future' !== $st && 'trash' !== $post->post_status ) {
				if ( in_array( $st, array( 'publish', 'private' ), true ) && ! current_user_can( $type->cap->publish_posts ) ) {
					return new WP_Error( 'matam_publish', __( 'You are not allowed to publish this post.', 'matam-blog-manager' ) );
				}
				$data['post_status'] = $st;
				if ( 'publish' === $st && 'future' === $post->post_status && ! isset( $data['post_date'] ) ) {
					$now                   = current_time( 'mysql' );
					$data['post_date']     = $now;
					$data['post_date_gmt'] = get_gmt_from_date( $now );
					$data['edit_date']     = true;
				}
			}
		}
		if ( $data ) {
			$data['ID'] = $post->ID;
			$r          = wp_update_post( wp_slash( $data ), true );
			if ( is_wp_error( $r ) ) {
				return $r;
			}
		}
		// Terms: tax => [mode add|remove|set, ids, names].
		foreach ( isset( $a['terms'] ) && is_array( $a['terms'] ) ? $a['terms'] : array() as $tax => $t ) {
			$tax = sanitize_key( $tax );
			if ( ! is_array( $t ) || empty( $t['mode'] ) || ! is_object_in_taxonomy( $post->post_type, $tax ) ) {
				continue;
			}
			$tobj = get_taxonomy( $tax );
			if ( ! current_user_can( $tobj->cap->assign_terms ) ) {
				continue;
			}
			$terms = array_values( array_filter( array_map( 'absint', isset( $t['ids'] ) ? (array) $t['ids'] : array() ) ) );
			if ( ! empty( $t['names'] ) ) {
				foreach ( array_filter( array_map( 'trim', explode( ',', sanitize_text_field( (string) $t['names'] ) ) ) ) as $name ) {
					$found = term_exists( $name, $tax );
					if ( ! $found && 'remove' !== $t['mode'] ) {
						$found = wp_insert_term( $name, $tax );
					}
					if ( $found && ! is_wp_error( $found ) ) {
						$terms[] = (int) $found['term_id'];
					}
				}
			}
			$terms = array_values( array_unique( $terms ) );
			if ( 'remove' === $t['mode'] ) {
				if ( $terms ) {
					wp_remove_object_terms( $post->ID, $terms, $tax );
				}
			} elseif ( 'set' === $t['mode'] ) {
				wp_set_object_terms( $post->ID, $terms, $tax, false );
			} elseif ( $terms ) {
				wp_set_object_terms( $post->ID, $terms, $tax, true );
			}
		}
		// Featured image.
		if ( ! empty( $a['image']['mode'] ) && post_type_supports( $post->post_type, 'thumbnail' ) ) {
			if ( 'remove' === $a['image']['mode'] ) {
				delete_post_thumbnail( $post->ID );
			} elseif ( 'set' === $a['image']['mode'] && ! empty( $a['image']['id'] ) && wp_attachment_is_image( absint( $a['image']['id'] ) ) ) {
				set_post_thumbnail( $post->ID, absint( $a['image']['id'] ) );
			} elseif ( 'missing' === $a['image']['mode'] && ! empty( $a['image']['id'] ) && ! has_post_thumbnail( $post ) && wp_attachment_is_image( absint( $a['image']['id'] ) ) ) {
				set_post_thumbnail( $post->ID, absint( $a['image']['id'] ) );
			}
		}
		// Layout.
		if ( isset( $a['layout'] ) && '' !== $a['layout'] ) {
			$layout = sanitize_key( (string) $a['layout'] );
			if ( 'default' === $layout ) {
				delete_post_meta( $post->ID, '_matam_layout' );
			} elseif ( Matam_Layouts::exists( $layout, 'single' ) ) {
				update_post_meta( $post->ID, '_matam_layout', $layout );
			}
		}
		// Format.
		if ( ! empty( $a['format'] ) && post_type_supports( $post->post_type, 'post-formats' ) ) {
			set_post_format( $post->ID, 'standard' === $a['format'] ? '' : sanitize_key( (string) $a['format'] ) );
		}
		// Sticky.
		if ( ! empty( $a['sticky'] ) && 'post' === $post->post_type && current_user_can( $type->cap->publish_posts ) ) {
			if ( 'stick' === $a['sticky'] ) {
				stick_post( $post->ID );
			} else {
				unstick_post( $post->ID );
			}
		}
		// Expiry.
		if ( ! empty( $a['expire']['mode'] ) ) {
			if ( 'clear' === $a['expire']['mode'] ) {
				Matam_Expire::set( $post->ID, 0 );
			} else {
				$e = Matam_Expire::from_input( (array) $a['expire'] );
				if ( ! $e || ! Matam_Expire::set( $post->ID, $e['time'], $e['action'], $e['value'] ) ) {
					return new WP_Error( 'matam_expire', __( 'Please enter a valid expiry date and action.', 'matam-blog-manager' ) );
				}
			}
		}
		/**
		 * Bulk edit applied to a post (add-ons apply their own fields here).
		 *
		 * @param WP_Post $post Post.
		 * @param array   $a    Arguments.
		 */
		do_action( 'matam_bulk_edit', $post, $a );
		return true;
	}

	/**
	 * POST bulk/plan: planned dates for bulk scheduling.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_plan( $r ) {
		$in  = (array) $r->get_json_params();
		$ids = array_slice( array_filter( array_map( 'absint', isset( $in['ids'] ) ? (array) $in['ids'] : array() ) ), 0, 20000 );
		$o   = isset( $in['options'] ) && is_array( $in['options'] ) ? $in['options'] : array();
		$res = self::plan( $ids, $o );
		if ( is_wp_error( $res ) ) {
			$res->add_data( array( 'status' => 400 ) );
		}
		return $res;
	}

	/**
	 * Plan publishing dates.
	 *
	 * @param int[] $ids Posts in the order they were selected.
	 * @param array $o   start (local Y-m-d\TH:i), every (int), unit (minutes|hours|days), from (hour), to (hour),
	 *                   days (0 = Sunday … 6), order (current|oldest|newest|random).
	 * @return array|WP_Error plan
	 */
	public static function plan( $ids, $o ) {
		$tz    = wp_timezone();
		$start = Matam_Manager::parse_local( isset( $o['start'] ) ? (string) $o['start'] : '' );
		if ( ! $start ) {
			return new WP_Error( 'matam_start', __( 'Please choose a start date and time.', 'matam-blog-manager' ) );
		}
		if ( strtotime( $start[1] . ' UTC' ) <= time() ) {
			return new WP_Error( 'matam_start', __( 'Please choose a start date and time in the future.', 'matam-blog-manager' ) );
		}
		$every = max( 1, absint( isset( $o['every'] ) ? $o['every'] : 1 ) );
		$unit  = isset( $o['unit'] ) && in_array( $o['unit'], array( 'minutes', 'hours', 'days' ), true ) ? $o['unit'] : 'days';
		$step  = $every * ( 'minutes' === $unit ? MINUTE_IN_SECONDS : ( 'hours' === $unit ? HOUR_IN_SECONDS : DAY_IN_SECONDS ) );
		$from  = isset( $o['from'] ) && '' !== $o['from'] && null !== $o['from'] ? max( 0, min( 23, (int) $o['from'] ) ) : null;
		$to    = isset( $o['to'] ) && '' !== $o['to'] && null !== $o['to'] ? max( 1, min( 24, (int) $o['to'] ) ) : null;
		if ( null !== $from && null !== $to && $to <= $from ) {
			return new WP_Error( 'matam_window', __( 'The end hour must be after the start hour.', 'matam-blog-manager' ) );
		}
		if ( null !== $from && null === $to ) {
			$to = 24;
		}
		if ( null === $from && null !== $to ) {
			$from = 0;
		}
		$days = isset( $o['days'] ) && is_array( $o['days'] ) ? array_values( array_unique( array_map( 'intval', $o['days'] ) ) ) : array();
		$days = array_values( array_intersect( $days, range( 0, 6 ) ) );
		if ( ! $days ) {
			$days = range( 0, 6 );
		}
		// Posts and order.
		$posts = array();
		foreach ( $ids as $id ) {
			$p = get_post( $id );
			if ( $p && current_user_can( 'edit_post', $id ) && 'trash' !== $p->post_status ) {
				$posts[] = $p;
			}
		}
		$order = isset( $o['order'] ) ? (string) $o['order'] : 'current';
		if ( 'oldest' === $order || 'newest' === $order ) {
			usort(
				$posts,
				static function ( $a, $b ) use ( $order ) {
					$c = strcmp( $a->post_date, $b->post_date );
					return 'oldest' === $order ? $c : -$c;
				}
			);
		} elseif ( 'random' === $order ) {
			shuffle( $posts );
		}
		$t    = new DateTimeImmutable( $start[0], $tz );
		$plan = array();
		$fmt  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		foreach ( $posts as $p ) {
			$t      = self::fit( $t, $from, $to, $days );
			$plan[] = array(
				'id'    => (int) $p->ID,
				'title' => '' !== $p->post_title ? html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) : __( '(no title)', 'matam-blog-manager' ),
				'date'  => $t->format( 'Y-m-d H:i:s' ),
				'nice'  => wp_date( $fmt, $t->getTimestamp() ),
				'day'   => wp_date( 'D', $t->getTimestamp() ),
			);
			$t = $t->modify( '+' . $step . ' seconds' );
		}
		return array(
			'plan'  => $plan,
			'first' => $plan ? $plan[0]['nice'] : '',
			'last'  => $plan ? $plan[ count( $plan ) - 1 ]['nice'] : '',
		);
	}

	/**
	 * Move a time forward until it fits the allowed hours and weekdays.
	 *
	 * @param DateTimeImmutable $t    Time.
	 * @param int|null          $from First allowed hour.
	 * @param int|null          $to   Hour the window ends (exclusive).
	 * @param int[]             $days Allowed weekdays.
	 * @return DateTimeImmutable
	 */
	private static function fit( $t, $from, $to, $days ) {
		for ( $i = 0; $i < 400; $i++ ) {
			$dow = (int) $t->format( 'w' );
			if ( ! in_array( $dow, $days, true ) ) {
				$t = $t->modify( '+1 day' )->setTime( null === $from ? 0 : $from, 0 );
				continue;
			}
			if ( null !== $from ) {
				$h = (int) $t->format( 'G' );
				if ( $h < $from ) {
					$t = $t->setTime( $from, 0 );
				} elseif ( $h >= $to ) {
					$t = $t->modify( '+1 day' )->setTime( $from, 0 );
					continue;
				}
			}
			break;
		}
		return $t;
	}

	/**
	 * POST bulk/log: one summary line in the activity log.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_log( $r ) {
		$in    = (array) $r->get_json_params();
		$count = absint( isset( $in['count'] ) ? $in['count'] : 0 );
		if ( ! $count ) {
			return array( 'ok' => false );
		}
		$id = Matam_Activity::log(
			0,
			'bulk',
			array(
				'action' => sanitize_key( isset( $in['action'] ) ? $in['action'] : '' ),
				'label'  => sanitize_text_field( isset( $in['label'] ) ? (string) $in['label'] : '' ),
				'count'  => $count,
				'failed' => absint( isset( $in['failed'] ) ? $in['failed'] : 0 ),
			),
			'bulk'
		);
		return array( 'ok' => (bool) $id );
	}
}
