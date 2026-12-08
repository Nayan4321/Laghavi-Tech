<?php
/**
 * Change layouts (Matam Blog › Change layouts): give one post, chosen posts, a whole category or all
 * posts a new single layout – now (in batches with a progress bar) or at a planned time (the
 * "matam_tick" cron picks it up) – and roll any finished change back. Only the layout changes, never
 * the content.
 *
 * Jobs live in the "matam_layout_jobs" option. Before a post changes, its previous value is kept in
 * post meta "_matam_layout_prev_{job id}" ("__none__" when it had none), so a roll back restores
 * every post exactly and a job that stops half way can carry on where it stopped.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layout migration.
 */
class Matam_Migrate_Layouts {

	const SLUG   = 'matam-change-layouts';
	const OPTION = 'matam_layout_jobs';
	const PREV   = '_matam_layout_prev_';
	const NONE   = '__none__';
	const SKIP   = '__skip__';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'matam_tick', array( __CLASS__, 'tick' ) );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Matam_Admin::add_page( self::SLUG, __( 'Change layouts', 'matam-blog-manager' ), __( 'Change layouts', 'matam-blog-manager' ), '', array( __CLASS__, 'page' ), 34 );
	}

	/* ---------------------------------------------------------------------
	 * Jobs.
	 * ------------------------------------------------------------------- */

	/**
	 * All jobs, newest first.
	 *
	 * @return array id => job
	 */
	public static function jobs() {
		$jobs = get_option( self::OPTION, array() );
		$jobs = is_array( $jobs ) ? $jobs : array();
		uasort(
			$jobs,
			static function ( $a, $b ) {
				return (int) $b['created'] <=> (int) $a['created'];
			}
		);
		return $jobs;
	}

	/**
	 * One job.
	 *
	 * @param string $id Job id.
	 * @return array|null
	 */
	public static function job( $id ) {
		wp_cache_delete( self::OPTION, 'options' );
		$jobs = get_option( self::OPTION, array() );
		return is_array( $jobs ) && isset( $jobs[ $id ] ) ? $jobs[ $id ] : null;
	}

	/**
	 * Save one job.
	 *
	 * @param array $job Job.
	 */
	private static function put( $job ) {
		wp_cache_delete( self::OPTION, 'options' );
		$jobs               = get_option( self::OPTION, array() );
		$jobs               = is_array( $jobs ) ? $jobs : array();
		$jobs[ $job['id'] ] = $job;
		// Keep the 100 newest.
		if ( count( $jobs ) > 100 ) {
			uasort(
				$jobs,
				static function ( $a, $b ) {
					return (int) $b['created'] <=> (int) $a['created'];
				}
			);
			$jobs = array_slice( $jobs, 0, 100, true );
		}
		update_option( self::OPTION, $jobs, false );
	}

	/**
	 * Clean a scope from the browser.
	 *
	 * @param mixed $in Scope.
	 * @return array|WP_Error
	 */
	public static function clean_scope( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$type  = isset( $in['type'] ) ? sanitize_key( $in['type'] ) : '';
		$types = isset( $in['post_types'] ) ? array_map( 'sanitize_key', (array) $in['post_types'] ) : array();
		$types = array_values( array_intersect( $types, Matam_Settings::post_types() ) );
		$scope = array(
			'type'       => $type,
			'post_types' => $types ? $types : Matam_Settings::post_types(),
			'ids'        => array(),
			'term_id'    => 0,
			'children'   => ! empty( $in['children'] ),
		);
		if ( in_array( $type, array( 'post', 'posts' ), true ) ) {
			$ids = array_values( array_unique( array_filter( array_map( 'absint', isset( $in['ids'] ) ? (array) $in['ids'] : array() ) ) ) );
			$ids = array_values(
				array_filter(
					$ids,
					static function ( $id ) {
						return current_user_can( 'edit_post', $id );
					}
				)
			);
			if ( 'post' === $type ) {
				$ids = array_slice( $ids, 0, 1 );
			}
			if ( ! $ids ) {
				return new WP_Error( 'matam_no_posts', __( 'Choose at least one post.', 'matam-blog-manager' ), array( 'status' => 400 ) );
			}
			$scope['ids']        = $ids;
			$scope['post_types'] = array_values( array_unique( array_map( 'get_post_type', $ids ) ) );
		} elseif ( 'category' === $type ) {
			$term = get_term( isset( $in['term_id'] ) ? absint( $in['term_id'] ) : 0 );
			if ( ! $term || is_wp_error( $term ) ) {
				return new WP_Error( 'matam_no_term', __( 'Choose a category.', 'matam-blog-manager' ), array( 'status' => 400 ) );
			}
			$scope['term_id']  = (int) $term->term_id;
			$scope['taxonomy'] = $term->taxonomy;
		} elseif ( 'all' !== $type ) {
			return new WP_Error( 'matam_bad_scope', __( 'Choose which posts to change.', 'matam-blog-manager' ), array( 'status' => 400 ) );
		}
		return $scope;
	}

	/**
	 * Query arguments for the posts of a scope.
	 *
	 * @param array  $scope Scope.
	 * @param string $from  '' any, '__default__' posts without their own layout, or a layout key.
	 * @param string $job   Only posts this job has not handled yet ('' = no such limit).
	 * @return array
	 */
	public static function query_args( $scope, $from = '', $job = '' ) {
		$args = array(
			'post_type'              => $scope['post_types'],
			'post_status'            => array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft', 'inherit' ) ) ),
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'ignore_sticky_posts'    => true,
			'suppress_filters'       => true,
			'update_post_term_cache' => false,
		);
		if ( ! empty( $scope['ids'] ) ) {
			$args['post__in'] = $scope['ids'];
		}
		if ( 'category' === $scope['type'] ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Runs in admin batches.
				array(
					'taxonomy'         => isset( $scope['taxonomy'] ) ? $scope['taxonomy'] : 'category',
					'terms'            => array( (int) $scope['term_id'] ),
					'include_children' => ! empty( $scope['children'] ),
				),
			);
		}
		$meta = array( 'relation' => 'AND' );
		if ( '__default__' === $from ) {
			$meta[] = array(
				'relation' => 'OR',
				array(
					'key'     => Matam_Layouts::META,
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => Matam_Layouts::META,
					'value' => '',
				),
			);
		} elseif ( '' !== $from ) {
			$meta[] = array(
				'key'   => Matam_Layouts::META,
				'value' => $from,
			);
		}
		if ( '' !== $job ) {
			$meta[] = array(
				'key'     => self::PREV . $job,
				'compare' => 'NOT EXISTS',
			);
		}
		if ( count( $meta ) > 1 ) {
			$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs in admin batches.
		}
		return $args;
	}

	/**
	 * Number of posts in a scope, plus up to three samples.
	 *
	 * @param array  $scope Scope.
	 * @param string $from  From filter.
	 * @return array count, samples (id, title, url).
	 */
	public static function count( $scope, $from = '' ) {
		$q       = new WP_Query(
			array_merge(
				self::query_args( $scope, $from ),
				array(
					'posts_per_page' => 30,
					'fields'         => 'ids',
				)
			)
		);
		$samples = array();
		$ids     = array_map( 'intval', (array) $q->posts );
		// Pick up to three published posts spread over the list.
		$pub = array_values(
			array_filter(
				$ids,
				static function ( $id ) {
					return 'publish' === get_post_status( $id );
				}
			)
		);
		$n   = count( $pub );
		$pos = $n > 2 ? array( 0, (int) floor( $n / 2 ), $n - 1 ) : array_keys( $pub );
		foreach ( array_unique( $pos ) as $p ) {
			$id        = $pub[ $p ];
			$samples[] = array(
				'id'     => $id,
				'title'  => wp_strip_all_tags( get_the_title( $id ) ),
				'url'    => get_permalink( $id ),
				'layout' => Matam_Layouts::for_post( $id ),
			);
		}
		return array(
			'count'   => (int) $q->found_posts,
			'samples' => $samples,
		);
	}

	/**
	 * Create a job.
	 *
	 * @param array  $scope  Clean scope.
	 * @param string $from   From filter.
	 * @param string $to     New layout ('' = site default).
	 * @param int    $run_at UTC timestamp (0 = now).
	 * @return array Job.
	 */
	public static function create( $scope, $from, $to, $run_at = 0 ) {
		$count = self::count( $scope, $from );
		$id    = strtolower( wp_generate_password( 8, false ) );
		$job   = array(
			'id'       => $id,
			'created'  => time(),
			'user'     => get_current_user_id(),
			'scope'    => $scope,
			'from'     => $from,
			'to'       => $to,
			'status'   => $run_at > time() ? 'planned' : 'running',
			'run_at'   => $run_at > time() ? (int) $run_at : time(),
			'counts'   => array(
				'total'   => $count['count'],
				'done'    => 0,
				'skipped' => 0,
				'rolled'  => 0,
			),
			'started'  => 0,
			'finished' => 0,
			'rolled'   => 0,
			'touched'  => 0,
		);
		self::put( $job );
		Matam_Activity::log(
			0,
			'planned' === $job['status'] ? 'layout_job_planned' : 'layout_job_started',
			array(
				'job'    => $id,
				'title'  => self::describe( $job ),
				'to'     => $to,
				'total'  => $count['count'],
				'run_at' => gmdate( 'Y-m-d H:i:s', $job['run_at'] ),
			),
			'layout'
		);
		return $job;
	}

	/**
	 * Lock a job for one batch (so the browser and the cron never work on it together).
	 *
	 * @param string $id Job id.
	 * @return bool
	 */
	private static function lock( $id ) {
		$key = 'matam_job_lock_' . $id;
		if ( add_option( $key, time(), '', false ) ) {
			return true;
		}
		$since = (int) get_option( $key );
		if ( $since && $since < time() - 120 ) {
			update_option( $key, time(), false );
			return true;
		}
		return false;
	}

	/**
	 * Release a job lock.
	 *
	 * @param string $id Job id.
	 */
	private static function unlock( $id ) {
		delete_option( 'matam_job_lock_' . $id );
	}

	/**
	 * Change the next batch of posts of a job.
	 *
	 * @param string $id   Job id.
	 * @param int    $size Posts per batch.
	 * @return array|WP_Error Job.
	 */
	public static function run_batch( $id, $size = 40 ) {
		$job = self::job( $id );
		if ( ! $job ) {
			return new WP_Error( 'matam_no_job', __( 'This change no longer exists.', 'matam-blog-manager' ), array( 'status' => 404 ) );
		}
		if ( ! in_array( $job['status'], array( 'planned', 'running' ), true ) ) {
			return $job;
		}
		if ( ! self::lock( $id ) ) {
			return $job;
		}
		if ( 'planned' === $job['status'] ) {
			$job['status'] = 'running';
		}
		if ( ! $job['started'] ) {
			$job['started'] = time();
		}
		$ids = get_posts(
			array_merge(
				self::query_args( $job['scope'], $job['from'], $id ),
				array(
					'posts_per_page' => max( 1, (int) $size ),
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			)
		);
		self::track( true );
		foreach ( $ids as $post_id ) {
			$post_id = (int) $post_id;
			if ( ! user_can( (int) $job['user'], 'edit_post', $post_id ) ) {
				add_post_meta( $post_id, self::PREV . $id, self::SKIP, true );
				++$job['counts']['skipped'];
				continue;
			}
			$had  = metadata_exists( 'post', $post_id, Matam_Layouts::META );
			$prev = $had ? (string) get_post_meta( $post_id, Matam_Layouts::META, true ) : self::NONE;
			add_post_meta( $post_id, self::PREV . $id, $prev, true );
			if ( '' === $job['to'] ) {
				delete_post_meta( $post_id, Matam_Layouts::META );
			} else {
				update_post_meta( $post_id, Matam_Layouts::META, $job['to'] );
			}
			clean_post_cache( $post_id );
			++$job['counts']['done'];
			/**
			 * A post's layout was changed by a layout change job.
			 *
			 * @param int    $post_id Post.
			 * @param string $prev    Previous own layout ('__none__' = none).
			 * @param string $to      New own layout ('' = site default).
			 * @param string $id      Job id.
			 */
			do_action( 'matam_layout_changed', $post_id, $prev, $job['to'], $id );
		}
		self::track( false );
		$job['touched'] = time();
		if ( count( $ids ) < max( 1, (int) $size ) ) {
			// Nothing (or the last few) left.
			$left = $ids ? (int) ( new WP_Query(
				array_merge(
					self::query_args( $job['scope'], $job['from'], $id ),
					array(
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				)
			) )->found_posts : 0;
			if ( 0 === $left ) {
				$job['status']          = 'done';
				$job['finished']        = time();
				$job['counts']['total'] = max( (int) $job['counts']['total'], $job['counts']['done'] + $job['counts']['skipped'] );
				Matam_Activity::log(
					0,
					'layout_job_done',
					array(
						'job'   => $id,
						'title' => self::describe( $job ),
						'done'  => $job['counts']['done'],
					),
					'layout',
					(int) $job['user']
				);
			}
		}
		$job['counts']['total'] = max( (int) $job['counts']['total'], $job['counts']['done'] + $job['counts']['skipped'] );
		self::put( $job );
		self::unlock( $id );
		return $job;
	}

	/**
	 * Put back the previous layout of the next batch of posts of a finished job.
	 *
	 * @param string $id   Job id.
	 * @param int    $size Posts per batch.
	 * @return array|WP_Error Job.
	 */
	public static function rollback_batch( $id, $size = 60 ) {
		$job = self::job( $id );
		if ( ! $job ) {
			return new WP_Error( 'matam_no_job', __( 'This change no longer exists.', 'matam-blog-manager' ), array( 'status' => 404 ) );
		}
		if ( ! in_array( $job['status'], array( 'done', 'rolling_back', 'running' ), true ) ) {
			return $job;
		}
		if ( ! self::lock( $id ) ) {
			return $job;
		}
		$job['status'] = 'rolling_back';
		$ids           = get_posts(
			array(
				'post_type'        => 'any',
				'post_status'      => array_values( array_diff( get_post_stati(), array( 'auto-draft', 'inherit' ) ) ),
				'posts_per_page'   => max( 1, (int) $size ),
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs in admin batches.
					array(
						'key'     => self::PREV . $id,
						'compare' => 'EXISTS',
					),
				),
			)
		);
		self::track( true );
		foreach ( $ids as $post_id ) {
			$post_id = (int) $post_id;
			$prev    = (string) get_post_meta( $post_id, self::PREV . $id, true );
			if ( self::SKIP !== $prev ) {
				if ( self::NONE === $prev ) {
					delete_post_meta( $post_id, Matam_Layouts::META );
				} else {
					update_post_meta( $post_id, Matam_Layouts::META, $prev );
				}
				++$job['counts']['rolled'];
				/** This action is documented in run_batch(). */
				do_action( 'matam_layout_changed', $post_id, $job['to'], self::NONE === $prev ? '' : $prev, $id );
			}
			delete_post_meta( $post_id, self::PREV . $id );
			clean_post_cache( $post_id );
		}
		self::track( false );
		$job['touched'] = time();
		if ( count( $ids ) < max( 1, (int) $size ) ) {
			$job['status'] = 'rolled_back';
			$job['rolled'] = time();
			Matam_Activity::log(
				0,
				'layout_job_rolled_back',
				array(
					'job'    => $id,
					'title'  => self::describe( $job ),
					'rolled' => $job['counts']['rolled'],
				),
				'layout'
			);
		}
		self::put( $job );
		self::unlock( $id );
		return $job;
	}

	/**
	 * Tell the activity tracker these changes come from a layout change.
	 *
	 * @param bool $on Start or stop.
	 */
	private static function track( $on ) {
		static $before = '';
		if ( ! class_exists( 'Matam_Activity_Tracker' ) || ! property_exists( 'Matam_Activity_Tracker', 'via' ) ) {
			return;
		}
		if ( $on ) {
			$before                       = Matam_Activity_Tracker::$via;
			Matam_Activity_Tracker::$via = 'layout_change';
		} else {
			Matam_Activity_Tracker::$via = $before;
		}
	}

	/**
	 * Background work (every five minutes): start planned jobs that are due and finish jobs a closed
	 * browser left half done.
	 */
	public static function tick() {
		$start = time();
		$me    = get_current_user_id();
		foreach ( self::jobs() as $id => $job ) {
			$due       = 'planned' === $job['status'] && (int) $job['run_at'] <= time();
			$abandoned = in_array( $job['status'], array( 'running', 'rolling_back' ), true ) && (int) $job['touched'] < time() - 3 * MINUTE_IN_SECONDS && (int) $job['run_at'] <= time();
			if ( ! $due && ! $abandoned ) {
				continue;
			}
			wp_set_current_user( (int) $job['user'] );
			do {
				$job = 'rolling_back' === $job['status'] ? self::rollback_batch( $id, 100 ) : self::run_batch( $id, 100 );
			} while ( ! is_wp_error( $job ) && in_array( $job['status'], array( 'running', 'rolling_back' ), true ) && time() - $start < 20 && (int) $job['touched'] >= $start );
			if ( time() - $start >= 20 ) {
				break;
			}
		}
		wp_set_current_user( $me );
	}

	/**
	 * One line about a job ("12 posts in News → Wide image").
	 *
	 * @param array $job Job.
	 * @return string
	 */
	public static function describe( $job ) {
		$s = $job['scope'];
		switch ( $s['type'] ) {
			case 'post':
				$what = isset( $s['ids'][0] ) ? '“' . wp_strip_all_tags( get_the_title( $s['ids'][0] ) ) . '”' : __( 'One post', 'matam-blog-manager' );
				break;
			case 'posts':
				/* translators: %d: number of posts */
				$what = sprintf( _n( '%d chosen post', '%d chosen posts', count( $s['ids'] ), 'matam-blog-manager' ), count( $s['ids'] ) );
				break;
			case 'category':
				$term = get_term( (int) $s['term_id'] );
				/* translators: %s: category name */
				$what = sprintf( __( 'Category “%s”', 'matam-blog-manager' ), $term && ! is_wp_error( $term ) ? $term->name : '#' . (int) $s['term_id'] );
				break;
			default:
				$what = __( 'All posts', 'matam-blog-manager' );
		}
		return $what . ' → ' . self::layout_label( $job['to'] );
	}

	/**
	 * Name of a single layout ('' = the site default).
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function layout_label( $key ) {
		$all = Matam_Layouts::single();
		if ( '' === $key ) {
			return __( 'Site default', 'matam-blog-manager' );
		}
		if ( '__default__' === $key ) {
			return __( 'Site default (no own layout)', 'matam-blog-manager' );
		}
		return isset( $all[ $key ] ) ? $all[ $key ]['label'] : $key;
	}

	/**
	 * Job data for the screen.
	 *
	 * @param array $job Job.
	 * @return array
	 */
	public static function export( $job ) {
		$user = get_userdata( (int) $job['user'] );
		$fmt  = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		return array(
			'id'       => $job['id'],
			'title'    => self::describe( $job ),
			'from'     => '' === $job['from'] ? '' : self::layout_label( $job['from'] ),
			'to'       => self::layout_label( $job['to'] ),
			'status'   => $job['status'],
			'user'     => $user ? $user->display_name : '',
			'created'  => wp_date( $fmt, (int) $job['created'] ),
			'run_at'   => wp_date( $fmt, (int) $job['run_at'] ),
			'finished' => $job['finished'] ? wp_date( $fmt, (int) $job['finished'] ) : '',
			'counts'   => $job['counts'],
		);
	}

	/* ---------------------------------------------------------------------
	 * REST.
	 * ------------------------------------------------------------------- */

	/**
	 * Routes.
	 */
	public static function routes() {
		$can = static function () {
			return current_user_can( Matam_Admin::cap() );
		};
		register_rest_route(
			'matam/v1',
			'/layout-posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_posts' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'matam/v1',
			'/layout-count',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_count' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'matam/v1',
			'/layout-jobs',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_jobs' ),
					'permission_callback' => $can,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_create' ),
					'permission_callback' => $can,
				),
			)
		);
		register_rest_route(
			'matam/v1',
			'/layout-jobs/(?P<id>[a-z0-9]+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'rest_cancel' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'matam/v1',
			'/layout-jobs/(?P<id>[a-z0-9]+)/run',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_run' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'matam/v1',
			'/layout-jobs/(?P<id>[a-z0-9]+)/rollback',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_rollback' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * Search posts for the picker.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response
	 */
	public static function rest_posts( $r ) {
		$types = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $r['types'] ? explode( ',', (string) $r['types'] ) : array() ) ), Matam_Settings::post_types() ) );
		$args  = array(
			'post_type'      => $types ? $types : Matam_Settings::post_types(),
			'post_status'    => array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft', 'inherit' ) ) ),
			'posts_per_page' => 20,
			'paged'          => max( 1, (int) $r['page'] ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( '' !== (string) $r['search'] ) {
			$args['s'] = sanitize_text_field( (string) $r['search'] );
		}
		$q   = new WP_Query( $args );
		$out = array();
		foreach ( $q->posts as $p ) {
			$own   = (string) get_post_meta( $p->ID, Matam_Layouts::META, true );
			$out[] = array(
				'id'     => $p->ID,
				'title'  => '' !== $p->post_title ? wp_strip_all_tags( $p->post_title ) : __( '(no title)', 'matam-blog-manager' ),
				'date'   => get_the_date( '', $p ),
				'status' => $p->post_status,
				'layout' => '' !== $own ? self::layout_label( $own ) : self::layout_label( '' ),
				'url'    => get_permalink( $p ),
			);
		}
		return rest_ensure_response(
			array(
				'posts' => $out,
				'total' => (int) $q->found_posts,
				'pages' => (int) $q->max_num_pages,
			)
		);
	}

	/**
	 * From filter from the browser.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	private static function clean_from( $v ) {
		$v = sanitize_key( (string) $v );
		return '__default__' === $v || Matam_Layouts::exists( $v, 'single' ) ? $v : '';
	}

	/**
	 * Count the posts of a scope.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_count( $r ) {
		$scope = self::clean_scope( $r['scope'] );
		if ( is_wp_error( $scope ) ) {
			return $scope;
		}
		return rest_ensure_response( self::count( $scope, self::clean_from( $r['from'] ) ) );
	}

	/**
	 * List jobs.
	 *
	 * @return WP_REST_Response
	 */
	public static function rest_jobs() {
		return rest_ensure_response( array_values( array_map( array( __CLASS__, 'export' ), self::jobs() ) ) );
	}

	/**
	 * Create a job.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_create( $r ) {
		$scope = self::clean_scope( $r['scope'] );
		if ( is_wp_error( $scope ) ) {
			return $scope;
		}
		$to = sanitize_key( (string) $r['to'] );
		if ( '' !== $to && ! Matam_Layouts::exists( $to, 'single' ) ) {
			return new WP_Error( 'matam_bad_layout', __( 'Choose the new layout.', 'matam-blog-manager' ), array( 'status' => 400 ) );
		}
		$run_at = 0;
		if ( 'later' === $r['when'] ) {
			$local = sanitize_text_field( (string) $r['run_at'] );
			try {
				$dt     = new DateTimeImmutable( $local, wp_timezone() );
				$run_at = $dt->getTimestamp();
			} catch ( Exception $e ) {
				$run_at = 0;
			}
			if ( $run_at <= time() ) {
				return new WP_Error( 'matam_bad_time', __( 'Choose a date and time in the future.', 'matam-blog-manager' ), array( 'status' => 400 ) );
			}
		}
		$job = self::create( $scope, self::clean_from( $r['from'] ), $to, $run_at );
		return rest_ensure_response( self::export( $job ) );
	}

	/**
	 * Cancel a planned job.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_cancel( $r ) {
		$job = self::job( (string) $r['id'] );
		if ( ! $job || 'planned' !== $job['status'] ) {
			return new WP_Error( 'matam_not_planned', __( 'Only planned changes can be cancelled.', 'matam-blog-manager' ), array( 'status' => 400 ) );
		}
		$job['status'] = 'cancelled';
		self::put( $job );
		Matam_Activity::log(
			0,
			'layout_job_cancelled',
			array(
				'job'   => $job['id'],
				'title' => self::describe( $job ),
			),
			'layout'
		);
		return rest_ensure_response( self::export( $job ) );
	}

	/**
	 * Run one batch.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_run( $r ) {
		$job = self::run_batch( (string) $r['id'] );
		return is_wp_error( $job ) ? $job : rest_ensure_response( self::export( $job ) );
	}

	/**
	 * Roll back one batch.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_rollback( $r ) {
		$job = self::rollback_batch( (string) $r['id'] );
		return is_wp_error( $job ) ? $job : rest_ensure_response( self::export( $job ) );
	}

	/* ---------------------------------------------------------------------
	 * Screen.
	 * ------------------------------------------------------------------- */

	/**
	 * The screen: four steps, then the history of changes.
	 */
	public static function page() {
		if ( ! current_user_can( Matam_Admin::cap() ) ) {
			return;
		}
		$layouts = Matam_Layouts::single();
		$types   = Matam_Settings::post_types();
		$cats    = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'number'     => 500,
			)
		);
		$tz      = wp_timezone_string();
		?>
		<div class="wrap matam-wrap matam-mig-wrap">
			<?php Matam_Admin::header( __( 'Change layouts', 'matam-blog-manager' ), __( 'Give many posts a new layout at once: preview it, apply it now or later, and roll it back whenever you like. Your content is never touched.', 'matam-blog-manager' ) ); ?>
			<div id="matam-mig" class="matam-mig">
				<section class="matam-card matam-mig__step" data-step="1">
					<h2><span class="matam-mig__num">1</span> <?php esc_html_e( 'Which posts?', 'matam-blog-manager' ); ?></h2>
					<div class="matam-mig__scope" role="radiogroup" aria-label="<?php esc_attr_e( 'Which posts', 'matam-blog-manager' ); ?>">
						<label><input type="radio" name="matam_scope" value="all" checked /> <strong><?php esc_html_e( 'All posts', 'matam-blog-manager' ); ?></strong></label>
						<label><input type="radio" name="matam_scope" value="category" /> <strong><?php esc_html_e( 'A category', 'matam-blog-manager' ); ?></strong></label>
						<label><input type="radio" name="matam_scope" value="posts" /> <strong><?php esc_html_e( 'Posts I choose', 'matam-blog-manager' ); ?></strong></label>
						<label><input type="radio" name="matam_scope" value="post" /> <strong><?php esc_html_e( 'One post', 'matam-blog-manager' ); ?></strong></label>
					</div>
					<div class="matam-mig__opt" data-for="all category">
						<?php if ( count( $types ) > 1 ) : ?>
							<div class="matam-checks matam-mig__types">
								<?php foreach ( $types as $t ) : ?>
									<?php $o = get_post_type_object( $t ); ?>
									<label><input type="checkbox" name="matam_types" value="<?php echo esc_attr( $t ); ?>" checked /> <?php echo esc_html( $o ? $o->labels->name : $t ); ?></label>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
					<div class="matam-mig__opt" data-for="category" hidden>
						<label for="matam-mig-cat" class="matam-label"><?php esc_html_e( 'Category', 'matam-blog-manager' ); ?></label>
						<select id="matam-mig-cat">
							<option value=""><?php esc_html_e( '— Choose —', 'matam-blog-manager' ); ?></option>
							<?php foreach ( (array) $cats as $c ) : ?>
								<option value="<?php echo (int) $c->term_id; ?>"><?php echo esc_html( $c->name . ' (' . (int) $c->count . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
						<label><input type="checkbox" id="matam-mig-children" checked /> <?php esc_html_e( 'Include its sub-categories', 'matam-blog-manager' ); ?></label>
					</div>
					<div class="matam-mig__opt" data-for="posts post" hidden>
						<div class="matam-mig__picker">
							<div class="matam-mig__search">
								<label class="matam-sr" for="matam-mig-search"><?php esc_html_e( 'Search posts', 'matam-blog-manager' ); ?></label>
								<input type="search" id="matam-mig-search" placeholder="<?php esc_attr_e( 'Search posts by title…', 'matam-blog-manager' ); ?>" autocomplete="off" />
								<ul id="matam-mig-results" class="matam-mig__results" aria-live="polite"></ul>
								<p class="matam-mig__resacts">
									<button type="button" class="button" id="matam-mig-all"><?php esc_html_e( 'Choose all shown', 'matam-blog-manager' ); ?></button>
									<button type="button" class="button" id="matam-mig-more" hidden><?php esc_html_e( 'Show more', 'matam-blog-manager' ); ?></button>
								</p>
							</div>
							<div class="matam-mig__chosen">
								<p class="matam-label"><?php esc_html_e( 'Chosen', 'matam-blog-manager' ); ?> <span id="matam-mig-chosen-n" class="matam-badge">0</span></p>
								<ul id="matam-mig-chosen"></ul>
							</div>
						</div>
					</div>
					<div class="matam-field matam-mig__from">
						<label class="matam-label" for="matam-mig-from"><?php esc_html_e( 'Only posts that now use', 'matam-blog-manager' ); ?></label>
						<div>
							<select id="matam-mig-from">
								<option value=""><?php esc_html_e( 'Any layout', 'matam-blog-manager' ); ?></option>
								<option value="__default__"><?php esc_html_e( 'The site default (no own layout)', 'matam-blog-manager' ); ?></option>
								<?php foreach ( $layouts as $key => $def ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $def['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<p class="matam-mig__count" id="matam-mig-count" role="status" aria-live="polite"></p>
				</section>

				<section class="matam-card matam-mig__step" data-step="2">
					<h2><span class="matam-mig__num">2</span> <?php esc_html_e( 'New layout', 'matam-blog-manager' ); ?></h2>
					<div class="matam-pick matam-lay__pick">
						<label>
							<input type="radio" name="matam_to" value="" />
							<span class="matam-lay__icon"><?php echo Matam_Layout_Admin::icon( 'default' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
							<span class="matam-pick__name"><?php echo esc_html( Matam_Layout_Admin::default_label() ); ?></span>
							<span class="matam-pick__desc"><?php esc_html_e( 'Remove the posts\' own layout so they follow the site default.', 'matam-blog-manager' ); ?></span>
						</label>
						<?php foreach ( $layouts as $key => $def ) : ?>
							<label>
								<input type="radio" name="matam_to" value="<?php echo esc_attr( $key ); ?>" />
								<span class="matam-lay__icon"><?php echo Matam_Layout_Admin::icon( $key, $def ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG or an add-on's icon. ?></span>
								<span class="matam-pick__name"><?php echo esc_html( $def['label'] ); ?></span>
								<span class="matam-pick__desc"><?php echo esc_html( isset( $def['desc'] ) ? $def['desc'] : '' ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</section>

				<section class="matam-card matam-mig__step" data-step="3">
					<h2><span class="matam-mig__num">3</span> <?php esc_html_e( 'Preview', 'matam-blog-manager' ); ?></h2>
					<p class="matam-help"><?php esc_html_e( 'See a few of the chosen posts in the new layout before anything changes.', 'matam-blog-manager' ); ?></p>
					<div class="matam-mig__samples" id="matam-mig-samples"><p class="matam-muted"><?php esc_html_e( 'Choose posts and a layout first.', 'matam-blog-manager' ); ?></p></div>
					<div class="matam-mig__frame" hidden><iframe id="matam-mig-frame" title="<?php esc_attr_e( 'Preview', 'matam-blog-manager' ); ?>" src="about:blank" loading="lazy"></iframe></div>
				</section>

				<section class="matam-card matam-mig__step" data-step="4">
					<h2><span class="matam-mig__num">4</span> <?php esc_html_e( 'Apply', 'matam-blog-manager' ); ?></h2>
					<div class="matam-mig__when">
						<label><input type="radio" name="matam_when" value="now" checked /> <?php esc_html_e( 'Now', 'matam-blog-manager' ); ?></label>
						<label><input type="radio" name="matam_when" value="later" /> <?php esc_html_e( 'Later, at', 'matam-blog-manager' ); ?></label>
						<input type="datetime-local" id="matam-mig-at" aria-label="<?php esc_attr_e( 'Date and time', 'matam-blog-manager' ); ?>" />
						<?php /* translators: %s: time zone name */ ?>
						<span class="matam-muted"><?php echo esc_html( sprintf( __( 'Site time (%s)', 'matam-blog-manager' ), $tz ) ); ?></span>
					</div>
					<p><button type="button" class="button button-primary button-large" id="matam-mig-apply"><?php esc_html_e( 'Change layouts', 'matam-blog-manager' ); ?></button></p>
					<div class="matam-mig__progress" id="matam-mig-progress" hidden>
						<div class="matam-bar"><span style="width:0"></span></div>
						<p class="matam-muted" role="status" aria-live="polite"></p>
					</div>
				</section>

				<section class="matam-card matam-card--flush matam-mig__history">
					<h2 class="matam-mig__htitle"><?php esc_html_e( 'Changes so far', 'matam-blog-manager' ); ?></h2>
					<div class="matam-mig__tablewrap">
						<table class="matam-table" id="matam-mig-jobs">
							<thead><tr>
								<th><?php esc_html_e( 'Change', 'matam-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'Status', 'matam-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'Posts', 'matam-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'When', 'matam-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'By', 'matam-blog-manager' ); ?></th>
								<th><span class="matam-sr"><?php esc_html_e( 'Actions', 'matam-blog-manager' ); ?></span></th>
							</tr></thead>
							<tbody><tr><td colspan="6" class="matam-muted"><?php esc_html_e( 'Loading…', 'matam-blog-manager' ); ?></td></tr></tbody>
						</table>
					</div>
				</section>
			</div>
		</div>
		<?php
	}

	/**
	 * Status names.
	 *
	 * @return array
	 */
	public static function status_labels() {
		return array(
			'planned'      => __( 'Planned', 'matam-blog-manager' ),
			'running'      => __( 'Running', 'matam-blog-manager' ),
			'done'         => __( 'Done', 'matam-blog-manager' ),
			'rolling_back' => __( 'Rolling back', 'matam-blog-manager' ),
			'rolled_back'  => __( 'Rolled back', 'matam-blog-manager' ),
			'cancelled'    => __( 'Cancelled', 'matam-blog-manager' ),
		);
	}
}
