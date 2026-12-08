<?php
/**
 * Editorial calendar: month and week views of every post with a date, drag and drop to reschedule
 * (the time of day is kept), unscheduled drafts in a side list that can be dropped on a day,
 * quick-create a draft on a day, filters and colors by status.
 *
 * Drafts (and custom statuses) without a date of their own are "unscheduled": WordPress keeps their
 * GMT date at 0000-00-00 until someone picks a date.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Calendar.
 */
class LKBP_Calendar {

	const SLUG = 'lekhana-calendar';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'posts_where', array( __CLASS__, 'fixed_date_where' ), 10, 2 );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Editorial calendar', 'lekhana-blogger-pro' ), __( 'Calendar', 'lekhana-blogger-pro' ), 'edit_posts', array( __CLASS__, 'page' ), 20 );
	}

	/**
	 * Post types on the calendar.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$types = class_exists( 'Lekhana_Settings' ) ? Lekhana_Settings::post_types() : array( 'post' );
		return array_values(
			array_filter(
				$types,
				static function ( $t ) {
					$o = get_post_type_object( $t );
					return $o && current_user_can( $o->cap->edit_posts );
				}
			)
		);
	}

	/**
	 * Statuses shown on the calendar.
	 *
	 * @return string[]
	 */
	public static function statuses() {
		return array_keys( LKBP_Statuses::stages() );
	}

	/**
	 * Shared data for the calendar and board scripts.
	 *
	 * @return array
	 */
	public static function shared_data() {
		$types = array();
		foreach ( self::post_types() as $t ) {
			$o       = get_post_type_object( $t );
			$types[] = array(
				'key'   => $t,
				'label' => $o->labels->singular_name,
			);
		}
		$authors = array();
		$users   = get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'number'     => 300,
				'orderby'    => 'display_name',
				'fields'     => array( 'ID', 'display_name' ),
			)
		);
		foreach ( $users as $u ) {
			$authors[] = array(
				'id'     => (int) $u->ID,
				'name'   => $u->display_name,
				'avatar' => get_avatar_url( $u->ID, array( 'size' => 48 ) ),
			);
		}
		$cats = array();
		foreach ( get_categories(
			array(
				'hide_empty' => false,
				'number'     => 500,
			)
		) as $c ) {
			$cats[] = array(
				'id'   => (int) $c->term_id,
				'name' => $c->name,
			);
		}
		$stages = array();
		foreach ( LKBP_Statuses::stages() as $key => $s ) {
			$stages[] = array(
				'key'   => $key,
				'label' => $s['label'],
				'color' => $s['color'],
				'core'  => $s['core'],
			);
		}
		return array(
			'rest'        => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'types'       => $types,
			'authors'     => $authors,
			'cats'        => $cats,
			'stages'      => $stages,
			'me'          => get_current_user_id(),
			'canManage'   => current_user_can( LKBP_Statuses::manage_cap() ),
			'today'       => wp_date( 'Y-m-d' ),
			'now'         => wp_date( 'Y-m-d H:i' ),
			'startOfWeek' => (int) get_option( 'start_of_week', 1 ),
			'dateFormat'  => get_option( 'date_format' ),
			'adminUrl'    => admin_url(),
		);
	}

	/**
	 * Scripts and styles.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( ! Lekhana_Admin::is_screen( self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'lkbp-editorial', LKBP_URL . 'assets/css/editorial.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/editorial.css' ) );
		wp_enqueue_style( 'lkbp-calendar', LKBP_URL . 'assets/css/calendar.css', array( 'lkbp-editorial' ), lkbp_asset_version( 'assets/css/calendar.css' ) );
		wp_enqueue_script( 'lkbp-drag', LKBP_URL . 'assets/js/editorial-drag.js', array(), lkbp_asset_version( 'assets/js/editorial-drag.js' ), true );
		wp_enqueue_script( 'lkbp-calendar', LKBP_URL . 'assets/js/calendar.js', array( 'lekhana-admin', 'lkbp-drag', 'wp-i18n' ), lkbp_asset_version( 'assets/js/calendar.js' ), true );
		wp_set_script_translations( 'lkbp-calendar', 'lekhana-blogger-pro' );
		$data             = self::shared_data();
		$data['weekdays'] = array();
		global $wp_locale;
		for ( $i = 0; $i < 7; $i++ ) {
			$data['weekdays'][] = $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $i ) );
		}
		$data['months'] = array_values( $wp_locale->month );
		wp_localize_script( 'lkbp-calendar', 'lkbpCal', $data );
	}

	/**
	 * The screen. The calendar itself is drawn by calendar.js.
	 */
	public static function page() {
		$data = self::shared_data();
		?>
		<div class="wrap lekhana-wrap lkbp-cal-wrap">
			<?php Lekhana_Admin::header( __( 'Editorial calendar', 'lekhana-blogger-pro' ), __( 'Drag posts to another day to reschedule them. Drag drafts from the right onto a day to plan them.', 'lekhana-blogger-pro' ) ); ?>
			<div class="lkbp-cal-bar">
				<div class="lkbp-cal-nav">
					<button type="button" class="button" data-cal="prev" aria-label="<?php esc_attr_e( 'Previous', 'lekhana-blogger-pro' ); ?>">&lsaquo;</button>
					<button type="button" class="button" data-cal="today"><?php esc_html_e( 'Today', 'lekhana-blogger-pro' ); ?></button>
					<button type="button" class="button" data-cal="next" aria-label="<?php esc_attr_e( 'Next', 'lekhana-blogger-pro' ); ?>">&rsaquo;</button>
					<h2 class="lkbp-cal-title" aria-live="polite"></h2>
					<span class="lekhana-spinner lkbp-cal-loading" hidden></span>
				</div>
				<div class="lkbp-seg" role="group" aria-label="<?php esc_attr_e( 'View', 'lekhana-blogger-pro' ); ?>">
					<button type="button" data-view="month"><?php esc_html_e( 'Month', 'lekhana-blogger-pro' ); ?></button>
					<button type="button" data-view="week"><?php esc_html_e( 'Week', 'lekhana-blogger-pro' ); ?></button>
				</div>
			</div>
			<div class="lekhana-toolbar lkbp-cal-filters">
				<?php self::filters( $data ); ?>
			</div>
			<div class="lkbp-cal-layout">
				<div class="lkbp-cal-main">
					<div class="lkbp-cal-grid" role="grid"></div>
					<div class="lkbp-cal-legend"></div>
				</div>
				<aside class="lkbp-cal-side lekhana-card" aria-label="<?php esc_attr_e( 'Unscheduled drafts', 'lekhana-blogger-pro' ); ?>">
					<h2><?php esc_html_e( 'Unscheduled', 'lekhana-blogger-pro' ); ?> <span class="lekhana-badge lkbp-side-count">0</span></h2>
					<p class="lekhana-help"><?php esc_html_e( 'Drafts without a date. Drag one onto a day. Drop a planned draft here to take its date away.', 'lekhana-blogger-pro' ); ?></p>
					<input type="search" class="lkbp-side-search" placeholder="<?php esc_attr_e( 'Search drafts…', 'lekhana-blogger-pro' ); ?>" />
					<div class="lkbp-cal-side__drop">
						<div class="lkbp-side-list"></div>
						<button type="button" class="button lkbp-side-more" hidden><?php esc_html_e( 'Show more', 'lekhana-blogger-pro' ); ?></button>
					</div>
				</aside>
			</div>

			<div class="lekhana-modal" id="lkbp-cal-new" aria-hidden="true">
				<form class="lekhana-modal__box lkbp-small-modal" novalidate>
					<div class="lekhana-modal__head"><h2><?php esc_html_e( 'New draft', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
					<div class="lekhana-modal__body">
						<p><label class="lekhana-label" for="lkbp-new-title"><?php esc_html_e( 'Title', 'lekhana-blogger-pro' ); ?></label><br /><input type="text" id="lkbp-new-title" name="title" class="widefat" required /></p>
						<div class="lkbp-form-row">
							<p><label class="lekhana-label" for="lkbp-new-date"><?php esc_html_e( 'Day', 'lekhana-blogger-pro' ); ?></label><br /><input type="date" id="lkbp-new-date" name="date" required /></p>
							<p><label class="lekhana-label" for="lkbp-new-time"><?php esc_html_e( 'Time', 'lekhana-blogger-pro' ); ?></label><br /><input type="time" id="lkbp-new-time" name="time" value="09:00" /></p>
						</div>
						<div class="lkbp-form-row">
							<p><label class="lekhana-label" for="lkbp-new-type"><?php esc_html_e( 'Type', 'lekhana-blogger-pro' ); ?></label><br />
								<select id="lkbp-new-type" name="type">
									<?php foreach ( $data['types'] as $t ) : ?>
										<option value="<?php echo esc_attr( $t['key'] ); ?>"><?php echo esc_html( $t['label'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
							<p><label class="lekhana-label" for="lkbp-new-status"><?php esc_html_e( 'Status', 'lekhana-blogger-pro' ); ?></label><br />
								<select id="lkbp-new-status" name="status">
									<?php foreach ( LKBP_Statuses::choices_for_editor() as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( 'draft', $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						</div>
					</div>
					<div class="lekhana-modal__foot">
						<button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blogger-pro' ); ?></button>
						<button type="submit" class="button button-primary" name="open" value="0"><?php esc_html_e( 'Add to calendar', 'lekhana-blogger-pro' ); ?></button>
						<button type="submit" class="button button-primary" name="open" value="1"><?php esc_html_e( 'Add and edit', 'lekhana-blogger-pro' ); ?></button>
					</div>
				</form>
			</div>

			<div class="lekhana-modal" id="lkbp-cal-post" aria-hidden="true">
				<div class="lekhana-modal__box lkbp-small-modal">
					<div class="lekhana-modal__head"><h2 class="lkbp-pop-title"></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
					<div class="lekhana-modal__body">
						<p class="lkbp-pop-meta"></p>
						<div class="lkbp-form-row">
							<p><label class="lekhana-label" for="lkbp-pop-date"><?php esc_html_e( 'Day', 'lekhana-blogger-pro' ); ?></label><br /><input type="date" id="lkbp-pop-date" /></p>
							<p><label class="lekhana-label" for="lkbp-pop-time"><?php esc_html_e( 'Time', 'lekhana-blogger-pro' ); ?></label><br /><input type="time" id="lkbp-pop-time" /></p>
						</div>
						<p class="lekhana-help lkbp-pop-note"></p>
					</div>
					<div class="lekhana-modal__foot lkbp-pop-actions">
						<button type="button" class="button lkbp-pop-unschedule"><?php esc_html_e( 'Remove the date', 'lekhana-blogger-pro' ); ?></button>
						<a class="button lkbp-pop-view" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'lekhana-blogger-pro' ); ?></a>
						<a class="button lkbp-pop-edit"><?php esc_html_e( 'Edit', 'lekhana-blogger-pro' ); ?></a>
						<button type="button" class="button button-primary lkbp-pop-save"><?php esc_html_e( 'Save date', 'lekhana-blogger-pro' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Filter selects (shared with the board).
	 *
	 * @param array $data       shared_data().
	 * @param bool  $with_stat  Show the status filter.
	 */
	public static function filters( $data, $with_stat = true ) {
		?>
		<label class="screen-reader-text" for="lkbp-f-type"><?php esc_html_e( 'Type', 'lekhana-blogger-pro' ); ?></label>
		<select id="lkbp-f-type" data-filter="type" <?php echo count( $data['types'] ) < 2 ? 'hidden' : ''; ?>>
			<option value=""><?php esc_html_e( 'All types', 'lekhana-blogger-pro' ); ?></option>
			<?php foreach ( $data['types'] as $t ) : ?>
				<option value="<?php echo esc_attr( $t['key'] ); ?>"><?php echo esc_html( $t['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<label class="screen-reader-text" for="lkbp-f-author"><?php esc_html_e( 'Author', 'lekhana-blogger-pro' ); ?></label>
		<select id="lkbp-f-author" data-filter="author">
			<option value=""><?php esc_html_e( 'All authors', 'lekhana-blogger-pro' ); ?></option>
			<?php foreach ( $data['authors'] as $a ) : ?>
				<option value="<?php echo esc_attr( $a['id'] ); ?>"><?php echo esc_html( $a['name'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<label class="screen-reader-text" for="lkbp-f-cat"><?php esc_html_e( 'Category', 'lekhana-blogger-pro' ); ?></label>
		<select id="lkbp-f-cat" data-filter="cat">
			<option value=""><?php esc_html_e( 'All categories', 'lekhana-blogger-pro' ); ?></option>
			<?php foreach ( $data['cats'] as $c ) : ?>
				<option value="<?php echo esc_attr( $c['id'] ); ?>"><?php echo esc_html( $c['name'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php if ( $with_stat ) : ?>
			<label class="screen-reader-text" for="lkbp-f-status"><?php esc_html_e( 'Status', 'lekhana-blogger-pro' ); ?></label>
			<select id="lkbp-f-status" data-filter="status">
				<option value=""><?php esc_html_e( 'All statuses', 'lekhana-blogger-pro' ); ?></option>
				<?php foreach ( $data['stages'] as $s ) : ?>
					<option value="<?php echo esc_attr( $s['key'] ); ?>"><?php echo esc_html( $s['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>
		<?php
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		$can = static function () {
			return current_user_can( 'edit_posts' );
		};
		register_rest_route(
			'lkbp/v1',
			'/calendar',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_posts' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/calendar/unscheduled',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_unscheduled' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/calendar/move',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_move' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/calendar/unschedule',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_unschedule' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/calendar/create',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_create' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * WP_Query arguments from the filters.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function query_args( $req ) {
		$types = self::post_types();
		$type  = sanitize_key( (string) $req->get_param( 'type' ) );
		$args  = array(
			'post_type'              => in_array( $type, $types, true ) ? array( $type ) : ( $types ? $types : array( 'post' ) ),
			'post_status'            => self::statuses(),
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
			'suppress_filters'       => false,
		);
		$status = sanitize_key( (string) $req->get_param( 'status' ) );
		if ( '' !== $status && in_array( $status, self::statuses(), true ) ) {
			$args['post_status'] = array( $status );
		}
		$author = absint( $req->get_param( 'author' ) );
		if ( $author ) {
			$args['lkbp_author'] = $author;
		}
		$cat = absint( $req->get_param( 'cat' ) );
		if ( $cat ) {
			$args['cat'] = $cat;
		}
		$search = trim( sanitize_text_field( (string) $req->get_param( 'search' ) ) );
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		return $args;
	}

	/**
	 * Extra WHERE parts: only posts with a date of their own (lkbp_dated = 1) or only floating ones
	 * (lkbp_dated = -1); an author filter that includes co-authors (lkbp_author).
	 *
	 * @param string   $where WHERE.
	 * @param WP_Query $q     Query.
	 * @return string
	 */
	public static function fixed_date_where( $where, $q ) {
		global $wpdb;
		$dated = (int) $q->get( 'lkbp_dated' );
		if ( 1 === $dated ) {
			$where .= " AND ( {$wpdb->posts}.post_status IN ('publish','future','private') OR {$wpdb->posts}.post_date_gmt <> '0000-00-00 00:00:00' )";
		} elseif ( -1 === $dated ) {
			$where .= " AND {$wpdb->posts}.post_status NOT IN ('publish','future','private') AND {$wpdb->posts}.post_date_gmt = '0000-00-00 00:00:00'";
		}
		$author = (int) $q->get( 'lkbp_author' );
		if ( $author ) {
			$where .= $wpdb->prepare( " AND ( {$wpdb->posts}.post_author = %d OR {$wpdb->posts}.ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_lkbp_coauthor' AND meta_value = %s ) )", $author, (string) $author );
		}
		return $where;
	}

	/**
	 * GET /calendar?start=Y-m-d&end=Y-m-d (+ filters).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_posts( $req ) {
		$start = self::ymd( $req->get_param( 'start' ) );
		$end   = self::ymd( $req->get_param( 'end' ) );
		if ( ! $start || ! $end || $end < $start ) {
			return new WP_Error( 'lkbp_dates', __( 'Please choose a valid date range.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		// At most about three months at a time.
		if ( strtotime( $end ) - strtotime( $start ) > 100 * DAY_IN_SECONDS ) {
			$end = gmdate( 'Y-m-d', strtotime( $start ) + 100 * DAY_IN_SECONDS );
		}
		$args                   = self::query_args( $req );
		$args['posts_per_page'] = 2000;
		$args['orderby']        = 'date';
		$args['order']          = 'ASC';
		$args['lkbp_dated']     = 1;
		$args['date_query']     = array(
			array(
				'column'    => 'post_date',
				'after'     => $start . ' 00:00:00',
				'before'    => $end . ' 23:59:59',
				'inclusive' => true,
			),
		);
		$q   = new WP_Query( $args );
		$out = array();
		foreach ( $q->posts as $p ) {
			$out[] = self::item( $p );
		}
		return array(
			'posts' => $out,
			'start' => $start,
			'end'   => $end,
		);
	}

	/**
	 * GET /calendar/unscheduled?search=&page=.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_unscheduled( $req ) {
		$args                   = self::query_args( $req );
		$args['post_status']    = array_values( array_diff( $args['post_status'], array( 'publish', 'future', 'private' ) ) );
		$args['posts_per_page'] = 40;
		$args['paged']          = max( 1, absint( $req->get_param( 'page' ) ) );
		$args['no_found_rows']  = false;
		$args['orderby']        = 'modified';
		$args['order']          = 'DESC';
		$args['lkbp_dated']     = -1;
		if ( ! $args['post_status'] ) {
			return array(
				'posts' => array(),
				'total' => 0,
				'more'  => false,
			);
		}
		$q   = new WP_Query( $args );
		$out = array();
		foreach ( $q->posts as $p ) {
			$out[] = self::item( $p );
		}
		return array(
			'posts' => $out,
			'total' => (int) $q->found_posts,
			'more'  => $args['paged'] < $q->max_num_pages,
		);
	}

	/**
	 * Is the post's date floating (no date of its own yet)?
	 *
	 * @param WP_Post $p Post.
	 * @return bool
	 */
	public static function is_floating( $p ) {
		return ! in_array( $p->post_status, array( 'publish', 'future', 'private' ), true ) && '0000-00-00 00:00:00' === $p->post_date_gmt;
	}

	/**
	 * One post for the browser.
	 *
	 * @param WP_Post $p Post.
	 * @return array
	 */
	public static function item( $p ) {
		$cats = array();
		if ( is_object_in_taxonomy( $p->post_type, 'category' ) ) {
			foreach ( (array) get_the_category( $p->ID ) as $c ) {
				$cats[] = $c->name;
			}
		}
		$type     = get_post_type_object( $p->post_type );
		$floating = self::is_floating( $p );
		$title    = '' === trim( $p->post_title ) ? __( '(no title)', 'lekhana-blogger-pro' ) : $p->post_title;
		$item     = array(
			'id'       => (int) $p->ID,
			'title'    => html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ),
			'status'   => $p->post_status,
			'label'    => LKBP_Statuses::label( $p->post_status ),
			'color'    => LKBP_Statuses::color( $p->post_status ),
			'date'     => $floating ? '' : substr( $p->post_date, 0, 10 ),
			'time'     => $floating ? '' : substr( $p->post_date, 11, 5 ),
			'floating' => $floating,
			'type'     => $p->post_type,
			'typeName' => $type ? $type->labels->singular_name : $p->post_type,
			'author'   => (int) $p->post_author,
			'authorName' => get_the_author_meta( 'display_name', $p->post_author ),
			'cats'     => $cats,
			'canEdit'  => current_user_can( 'edit_post', $p->ID ),
			'edit'     => get_edit_post_link( $p->ID, 'raw' ),
			'view'     => 'publish' === $p->post_status ? get_permalink( $p ) : get_preview_post_link( $p ),
		);
		/**
		 * One post as the calendar and board show it.
		 *
		 * @param array   $item Data.
		 * @param WP_Post $p    Post.
		 */
		return apply_filters( 'lkbp_calendar_item', $item, $p );
	}

	/**
	 * A Y-m-d string or ''.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function ymd( $v ) {
		$v = (string) $v;
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) && checkdate( (int) substr( $v, 5, 2 ), (int) substr( $v, 8, 2 ), (int) substr( $v, 0, 4 ) ) ? $v : '';
	}

	/**
	 * A H:i string or ''.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function hi( $v ) {
		$v = (string) $v;
		return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ? $v : '';
	}

	/**
	 * A post the current user may change, or an error.
	 *
	 * @param int $id Post ID.
	 * @return WP_Post|WP_Error
	 */
	public static function editable( $id ) {
		$p = get_post( absint( $id ) );
		if ( ! $p || ! in_array( $p->post_type, self::post_types(), true ) ) {
			return new WP_Error( 'lkbp_post', __( 'That post was not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_post', $p->ID ) ) {
			return new WP_Error( 'lkbp_cap', __( 'Sorry, you are not allowed to change this post.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
		}
		return $p;
	}

	/**
	 * Set a post's date (local time). Published posts moved to the future become scheduled; scheduled
	 * posts moved to the past are published.
	 *
	 * @param WP_Post $p     Post.
	 * @param string  $local Y-m-d H:i:s in the site's time zone.
	 * @return WP_Post|WP_Error Updated post.
	 */
	public static function set_date( $p, $local ) {
		$gmt    = get_gmt_from_date( $local );
		$future = strtotime( $gmt . ' UTC' ) > time() + MINUTE_IN_SECONDS;
		$status = $p->post_status;
		if ( 'future' === $status && ! $future ) {
			$status = 'publish';
		} elseif ( 'publish' === $status && $future ) {
			$status = 'future';
		}
		if ( in_array( $status, array( 'publish', 'future' ), true ) && $status !== $p->post_status ) {
			$type = get_post_type_object( $p->post_type );
			if ( ! current_user_can( $type->cap->publish_posts ) ) {
				return new WP_Error( 'lkbp_cap', __( 'Sorry, you are not allowed to publish or schedule this post.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
			}
		}
		$old = $p->post_date;
		$res = wp_update_post(
			array(
				'ID'            => $p->ID,
				'post_date'     => $local,
				'post_date_gmt' => $gmt,
				'edit_date'     => true,
				'post_status'   => $status,
			),
			true
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log(
				$p->ID,
				'rescheduled',
				array(
					'from'   => self::is_floating( $p ) ? '' : $old,
					'to'     => $local,
					'status' => $status,
					'via'    => 'calendar',
				)
			);
		}
		return get_post( $p->ID );
	}

	/**
	 * POST /calendar/move { id, date, time? }.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_move( $req ) {
		$p = self::editable( $req->get_param( 'id' ) );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		$date = self::ymd( $req->get_param( 'date' ) );
		if ( ! $date ) {
			return new WP_Error( 'lkbp_dates', __( 'Please choose a valid day.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		$time = self::hi( $req->get_param( 'time' ) );
		if ( '' === $time ) {
			// Keep the time of day; drafts without a date get the default time.
			$time = self::is_floating( $p ) ? (string) apply_filters( 'lkbp_calendar_default_time', '09:00' ) : substr( $p->post_date, 11, 5 );
		}
		$seconds = self::is_floating( $p ) ? '00' : substr( $p->post_date, 17, 2 );
		$res     = self::set_date( $p, $date . ' ' . $time . ':' . ( $seconds ? $seconds : '00' ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array( 'post' => self::item( $res ) );
	}

	/**
	 * POST /calendar/unschedule { id } – a draft goes back to "no date".
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_unschedule( $req ) {
		global $wpdb;
		$p = self::editable( $req->get_param( 'id' ) );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		if ( in_array( $p->post_status, array( 'publish', 'future', 'private' ), true ) ) {
			return new WP_Error( 'lkbp_status', __( 'Published and scheduled posts keep their date. Move them to draft first.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		// wp_update_post() can't clear a date, so the GMT date is reset directly, as WordPress stores it for new drafts.
		$wpdb->update( $wpdb->posts, array( 'post_date_gmt' => '0000-00-00 00:00:00' ), array( 'ID' => $p->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No API clears a date; the cache is cleaned next.
		clean_post_cache( $p->ID );
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $p->ID, 'unscheduled', array( 'from' => $p->post_date ) );
		}
		return array( 'post' => self::item( get_post( $p->ID ) ) );
	}

	/**
	 * POST /calendar/create { title, date, time, type, status }.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_create( $req ) {
		$type  = sanitize_key( (string) $req->get_param( 'type' ) );
		$types = self::post_types();
		if ( ! in_array( $type, $types, true ) ) {
			$type = $types ? $types[0] : 'post';
		}
		$obj = get_post_type_object( $type );
		if ( ! $obj || ! current_user_can( $obj->cap->create_posts ) ) {
			return new WP_Error( 'lkbp_cap', __( 'Sorry, you are not allowed to add posts.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
		}
		$title = trim( sanitize_text_field( (string) $req->get_param( 'title' ) ) );
		if ( '' === $title ) {
			return new WP_Error( 'lkbp_title', __( 'Please give the draft a title.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		$status = sanitize_key( (string) $req->get_param( 'status' ) );
		if ( ! array_key_exists( $status, LKBP_Statuses::choices_for_editor() ) ) {
			$status = 'draft';
		}
		$date = self::ymd( $req->get_param( 'date' ) );
		$time = self::hi( $req->get_param( 'time' ) );
		$args = array(
			'post_title'  => $title,
			'post_status' => $status,
			'post_type'   => $type,
			'post_author' => get_current_user_id(),
		);
		if ( $date ) {
			$local                 = $date . ' ' . ( $time ? $time : '09:00' ) . ':00';
			$args['post_date']     = $local;
			$args['post_date_gmt'] = get_gmt_from_date( $local );
			$args['edit_date']     = true;
		}
		$id = wp_insert_post( $args, true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $id, 'created', array( 'via' => 'calendar' ) );
		}
		return array( 'post' => self::item( get_post( $id ) ) );
	}
}
