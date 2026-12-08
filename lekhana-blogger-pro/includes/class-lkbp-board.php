<?php
/**
 * Kanban board: one column per workflow stage (Draft, Writing, Review, Approved, Published by default,
 * plus custom statuses). Drag cards between columns to change their status, and within a column to
 * order them. Cards show authors, due date, notes count, checklist progress and category.
 *
 * Post meta: _lkbp_due (Y-m-d), _lkbp_checklist (list of [t => text, d => 0|1]), _lkbp_rank (float order).
 * Option:    lkbp_board ( columns => status keys in order, wip => status => limit ).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Board.
 */
class LKBP_Board {

	const SLUG   = 'lekhana-board';
	const OPTION = 'lkbp_board';
	const PER    = 50;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'posts_clauses', array( __CLASS__, 'rank_order' ), 10, 2 );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Editorial board', 'lekhana-blogger-pro' ), __( 'Board', 'lekhana-blogger-pro' ), 'edit_posts', array( __CLASS__, 'page' ), 22 );
	}

	/**
	 * Board settings.
	 *
	 * @return array columns, wip
	 */
	public static function settings() {
		$saved  = get_option( self::OPTION, array() );
		$saved  = is_array( $saved ) ? $saved : array();
		$stages = LKBP_Statuses::stages();
		if ( empty( $saved['columns'] ) || ! is_array( $saved['columns'] ) ) {
			$cols = array();
			foreach ( array_keys( $stages ) as $key ) {
				if ( ! in_array( $key, array( 'pending', 'future', 'private' ), true ) ) {
					$cols[] = $key;
				}
			}
		} else {
			$cols = array_values( array_intersect( array_keys( $stages ), $saved['columns'] ) );
			// New custom statuses show up on the board until someone hides them.
			$known = isset( $saved['known'] ) ? (array) $saved['known'] : array();
			foreach ( array_keys( LKBP_Statuses::custom() ) as $key ) {
				if ( ! in_array( $key, $known, true ) && ! in_array( $key, $cols, true ) ) {
					$cols = array_values( array_intersect( array_keys( $stages ), array_merge( $cols, array( $key ) ) ) );
				}
			}
		}
		// "future" is shown inside the Published column.
		$cols = array_values( array_diff( $cols, array( 'future' ) ) );
		return array(
			'columns' => $cols,
			'wip'     => isset( $saved['wip'] ) && is_array( $saved['wip'] ) ? array_map( 'absint', $saved['wip'] ) : array(),
		);
	}

	/**
	 * Scripts and styles.
	 */
	public static function assets() {
		if ( ! Lekhana_Admin::is_screen( self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'lkbp-editorial', LKBP_URL . 'assets/css/editorial.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/editorial.css' ) );
		wp_enqueue_style( 'lkbp-board', LKBP_URL . 'assets/css/board.css', array( 'lkbp-editorial' ), lkbp_asset_version( 'assets/css/board.css' ) );
		wp_enqueue_script( 'lkbp-drag', LKBP_URL . 'assets/js/editorial-drag.js', array(), lkbp_asset_version( 'assets/js/editorial-drag.js' ), true );
		wp_enqueue_script( 'lkbp-board', LKBP_URL . 'assets/js/board.js', array( 'lekhana-admin', 'lkbp-drag', 'wp-i18n' ), lkbp_asset_version( 'assets/js/board.js' ), true );
		wp_set_script_translations( 'lkbp-board', 'lekhana-blogger-pro' );
		$data             = LKBP_Calendar::shared_data();
		$data['board']    = self::settings();
		$data['allStages'] = LKBP_Statuses::for_js();
		$data['notes']    = class_exists( 'LKBP_Notes' );
		$data['openStages'] = isset( $_GET['stages'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only opens a dialog.
		wp_localize_script( 'lkbp-board', 'lkbpBoard', $data );
	}

	/**
	 * The screen. Columns are drawn by board.js.
	 */
	public static function page() {
		$data    = LKBP_Calendar::shared_data();
		$manage  = current_user_can( LKBP_Statuses::manage_cap() );
		$actions = '';
		if ( $manage ) {
			$actions = '<button type="button" class="button" data-board="columns">' . esc_html__( 'Columns', 'lekhana-blogger-pro' ) . '</button> <button type="button" class="button" data-board="stages">' . esc_html__( 'Edit statuses', 'lekhana-blogger-pro' ) . '</button>';
		}
		?>
		<div class="wrap lekhana-wrap lkbp-board-wrap">
			<?php Lekhana_Admin::header( __( 'Editorial board', 'lekhana-blogger-pro' ), __( 'Drag a card to another column to change its status. Drag up or down to set the order.', 'lekhana-blogger-pro' ), $actions ); ?>
			<div class="lekhana-toolbar lkbp-board-filters">
				<label class="screen-reader-text" for="lkbp-b-search"><?php esc_html_e( 'Search', 'lekhana-blogger-pro' ); ?></label>
				<input type="search" id="lkbp-b-search" data-filter="search" placeholder="<?php esc_attr_e( 'Search titles…', 'lekhana-blogger-pro' ); ?>" />
				<?php LKBP_Calendar::filters( $data, false ); ?>
				<label class="lkbp-mine"><input type="checkbox" data-filter="mine" value="1" /> <?php esc_html_e( 'Only mine', 'lekhana-blogger-pro' ); ?></label>
				<span class="lekhana-spinner lkbp-board-loading" hidden></span>
			</div>
			<div class="lkbp-board" role="list" aria-label="<?php esc_attr_e( 'Workflow columns', 'lekhana-blogger-pro' ); ?>"></div>

			<div class="lekhana-modal" id="lkbp-card-modal" aria-hidden="true">
				<div class="lekhana-modal__box">
					<div class="lekhana-modal__head"><h2 class="lkbp-cm-title"></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
					<div class="lekhana-modal__body">
						<p class="lkbp-cm-meta"></p>
						<div class="lkbp-form-row">
							<p><label class="lekhana-label" for="lkbp-cm-status"><?php esc_html_e( 'Status', 'lekhana-blogger-pro' ); ?></label><br /><select id="lkbp-cm-status"></select></p>
							<p><label class="lekhana-label" for="lkbp-cm-due"><?php esc_html_e( 'Due date', 'lekhana-blogger-pro' ); ?></label><br /><input type="date" id="lkbp-cm-due" /></p>
						</div>
						<h3 class="lkbp-cm-h"><?php esc_html_e( 'Checklist', 'lekhana-blogger-pro' ); ?> <span class="lekhana-muted lkbp-cm-progress"></span></h3>
						<ul class="lkbp-checklist"></ul>
						<form class="lkbp-check-add lekhana-row">
							<label class="screen-reader-text" for="lkbp-cm-check"><?php esc_html_e( 'New checklist item', 'lekhana-blogger-pro' ); ?></label>
							<input type="text" id="lkbp-cm-check" placeholder="<?php esc_attr_e( 'Add an item, for example “Add sources”', 'lekhana-blogger-pro' ); ?>" />
							<button type="submit" class="button"><?php esc_html_e( 'Add', 'lekhana-blogger-pro' ); ?></button>
						</form>
						<?php if ( class_exists( 'LKBP_Notes' ) ) : ?>
							<h3 class="lkbp-cm-h"><?php esc_html_e( 'Editorial notes', 'lekhana-blogger-pro' ); ?></h3>
							<div class="lkbp-box lkbp-notes-mount"></div>
						<?php endif; ?>
					</div>
					<div class="lekhana-modal__foot">
						<a class="button lkbp-cm-view" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'lekhana-blogger-pro' ); ?></a>
						<a class="button lkbp-cm-edit"><?php esc_html_e( 'Edit post', 'lekhana-blogger-pro' ); ?></a>
						<button type="button" class="button button-primary lkbp-cm-save"><?php esc_html_e( 'Save', 'lekhana-blogger-pro' ); ?></button>
					</div>
				</div>
			</div>

			<?php if ( $manage ) : ?>
				<div class="lekhana-modal" id="lkbp-columns-modal" aria-hidden="true">
					<form class="lekhana-modal__box lkbp-small-modal">
						<div class="lekhana-modal__head"><h2><?php esc_html_e( 'Board columns', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
						<div class="lekhana-modal__body">
							<p class="lekhana-help"><?php esc_html_e( 'Choose which statuses show as columns. A limit warns you when a column holds too many posts (work in progress). 0 = no limit.', 'lekhana-blogger-pro' ); ?></p>
							<table class="lekhana-table lkbp-columns-table"><thead><tr><th><?php esc_html_e( 'Column', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Show', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Limit', 'lekhana-blogger-pro' ); ?></th></tr></thead><tbody></tbody></table>
						</div>
						<div class="lekhana-modal__foot"><button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blogger-pro' ); ?></button><button type="submit" class="button button-primary"><?php esc_html_e( 'Save columns', 'lekhana-blogger-pro' ); ?></button></div>
					</form>
				</div>
				<div class="lekhana-modal" id="lkbp-stages-modal" aria-hidden="true">
					<form class="lekhana-modal__box">
						<div class="lekhana-modal__head"><h2><?php esc_html_e( 'Editorial statuses', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
						<div class="lekhana-modal__body">
							<p class="lekhana-help"><?php esc_html_e( 'Drag to change the order of your workflow. WordPress statuses (grey names) can be moved and recolored but not renamed or deleted.', 'lekhana-blogger-pro' ); ?></p>
							<ul class="lkbp-stage-list"></ul>
							<p><button type="button" class="button lkbp-stage-add">+ <?php esc_html_e( 'Add a status', 'lekhana-blogger-pro' ); ?></button></p>
							<p class="lkbp-stage-moveto" hidden>
								<label for="lkbp-stage-moveto"><?php esc_html_e( 'Posts in deleted statuses move to:', 'lekhana-blogger-pro' ); ?></label>
								<select id="lkbp-stage-moveto"></select>
							</p>
						</div>
						<div class="lekhana-modal__foot"><button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blogger-pro' ); ?></button><button type="submit" class="button button-primary"><?php esc_html_e( 'Save statuses', 'lekhana-blogger-pro' ); ?></button></div>
					</form>
				</div>
			<?php endif; ?>
		</div>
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
			'/board',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_board' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/board/column',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_column' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/board/move',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_move' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/board/card',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_card' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/board/settings',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_settings' ),
				'permission_callback' => static function () {
					return current_user_can( LKBP_Statuses::manage_cap() );
				},
			)
		);
	}

	/**
	 * Order board columns by rank: posts someone placed keep their place; others come first by last change.
	 *
	 * @param array    $clauses Clauses.
	 * @param WP_Query $q       Query.
	 * @return array
	 */
	public static function rank_order( $clauses, $q ) {
		global $wpdb;
		if ( ! $q->get( 'lkbp_rank' ) ) {
			return $clauses;
		}
		if ( 'publish' === $q->get( 'lkbp_rank' ) ) {
			$clauses['orderby'] = "( {$wpdb->posts}.post_status = 'future' ) DESC, CASE WHEN {$wpdb->posts}.post_status = 'future' THEN {$wpdb->posts}.post_date END ASC, {$wpdb->posts}.post_date DESC";
			return $clauses;
		}
		$clauses['join']   .= " LEFT JOIN {$wpdb->postmeta} AS lkbp_rank ON ( lkbp_rank.post_id = {$wpdb->posts}.ID AND lkbp_rank.meta_key = '_lkbp_rank' )";
		$clauses['orderby'] = "COALESCE( CAST( lkbp_rank.meta_value AS DECIMAL(24,6) ), -UNIX_TIMESTAMP( {$wpdb->posts}.post_modified ) ) ASC, {$wpdb->posts}.ID DESC";
		return $clauses;
	}

	/**
	 * Effective rank of a post.
	 *
	 * @param WP_Post $p Post.
	 * @return float
	 */
	public static function rank( $p ) {
		global $wpdb;
		$r = get_post_meta( $p->ID, '_lkbp_rank', true );
		if ( '' !== $r ) {
			return (float) $r;
		}
		// Same fallback as the ORDER BY above, computed by the database so both agree.
		return (float) $wpdb->get_var( $wpdb->prepare( "SELECT -UNIX_TIMESTAMP( post_modified ) FROM {$wpdb->posts} WHERE ID = %d", $p->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One value, must match the ORDER BY.
	}

	/**
	 * Posts of one column.
	 *
	 * @param string          $key    Status key.
	 * @param WP_REST_Request $req    Filters.
	 * @param int             $offset Offset.
	 * @return array cards, total, more
	 */
	public static function column( $key, $req, $offset = 0 ) {
		$args = LKBP_Calendar::query_args( $req );
		if ( $req->get_param( 'mine' ) ) {
			$args['lkbp_author'] = get_current_user_id();
		}
		$args['post_status']    = 'publish' === $key ? array( 'future', 'publish' ) : array( $key );
		$args['posts_per_page'] = self::PER;
		$args['offset']         = max( 0, (int) $offset );
		$args['no_found_rows']  = false;
		if ( 'publish' === $key ) {
			// Scheduled first (soonest on top), then the most recently published.
			$args['lkbp_rank'] = 'publish';
		} else {
			$args['lkbp_rank'] = 1;
		}
		$q     = new WP_Query( $args );
		$cards = array();
		foreach ( $q->posts as $p ) {
			$cards[] = self::card( $p );
		}
		return array(
			'cards' => $cards,
			'total' => (int) $q->found_posts,
			'more'  => $offset + count( $cards ) < (int) $q->found_posts,
		);
	}

	/**
	 * One card.
	 *
	 * @param WP_Post $p Post.
	 * @return array
	 */
	public static function card( $p ) {
		$item    = LKBP_Calendar::item( $p );
		$people  = array( (int) $p->post_author );
		if ( class_exists( 'LKBP_Authors' ) ) {
			$people = array_values( array_unique( array_merge( $people, LKBP_Authors::coauthors( $p->ID ) ) ) );
		}
		$avatars = array();
		foreach ( $people as $uid ) {
			$u = get_userdata( $uid );
			if ( $u ) {
				$avatars[] = array(
					'id'     => $uid,
					'name'   => $u->display_name,
					'avatar' => get_avatar_url( $uid, array( 'size' => 48 ) ),
				);
			}
		}
		$check = self::checklist( $p->ID );
		$done  = 0;
		foreach ( $check as $c ) {
			$done += $c['d'] ? 1 : 0;
		}
		$item['people']    = $avatars;
		$item['due']       = (string) get_post_meta( $p->ID, '_lkbp_due', true );
		$item['checklist'] = $check;
		$item['checkDone'] = $done;
		$item['notes']     = class_exists( 'LKBP_Notes' ) ? LKBP_Notes::count( $p->ID ) : 0;
		$item['rank']      = self::rank( $p );
		$item['modified']  = mysql2date( get_option( 'date_format' ), $p->post_modified );
		/**
		 * One board card.
		 *
		 * @param array   $item Data.
		 * @param WP_Post $p    Post.
		 */
		return apply_filters( 'lkbp_board_card', $item, $p );
	}

	/**
	 * Checklist of a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array List of [t, d].
	 */
	public static function checklist( $post_id ) {
		$list = get_post_meta( $post_id, '_lkbp_checklist', true );
		$out  = array();
		foreach ( is_array( $list ) ? $list : array() as $row ) {
			if ( isset( $row['t'] ) && '' !== $row['t'] ) {
				$out[] = array(
					't' => (string) $row['t'],
					'd' => empty( $row['d'] ) ? 0 : 1,
				);
			}
		}
		return $out;
	}

	/**
	 * GET /board.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_board( $req ) {
		$set  = self::settings();
		$cols = array();
		foreach ( $set['columns'] as $key ) {
			$col    = self::column( $key, $req );
			$cols[] = array(
				'key'   => $key,
				'label' => LKBP_Statuses::label( $key ),
				'color' => LKBP_Statuses::color( $key ),
				'wip'   => isset( $set['wip'][ $key ] ) ? (int) $set['wip'][ $key ] : 0,
				'cards' => $col['cards'],
				'total' => $col['total'],
				'more'  => $col['more'],
			);
		}
		return array( 'columns' => $cols );
	}

	/**
	 * GET /board/column?key=&offset=.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_column( $req ) {
		$key = sanitize_key( (string) $req->get_param( 'key' ) );
		if ( ! array_key_exists( $key, LKBP_Statuses::stages() ) ) {
			return new WP_Error( 'lkbp_status', __( 'Unknown status.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		return self::column( $key, $req, absint( $req->get_param( 'offset' ) ) );
	}

	/**
	 * POST /board/move { id, status, before, after } – before/after are the neighbouring card IDs.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_move( $req ) {
		$p = LKBP_Calendar::editable( $req->get_param( 'id' ) );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		$status = sanitize_key( (string) $req->get_param( 'status' ) );
		if ( ! array_key_exists( $status, LKBP_Statuses::stages() ) ) {
			return new WP_Error( 'lkbp_status', __( 'Unknown status.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		$same = $status === $p->post_status || ( 'publish' === $status && 'future' === $p->post_status );
		if ( ! $same ) {
			$res = self::set_status( $p, $status );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$p = $res;
		}
		// Order inside the column.
		if ( 'publish' !== $status ) {
			$before = absint( $req->get_param( 'before' ) );
			$after  = absint( $req->get_param( 'after' ) );
			$rb     = $before && get_post( $before ) ? self::rank( get_post( $before ) ) : null;
			$ra     = $after && get_post( $after ) ? self::rank( get_post( $after ) ) : null;
			if ( null !== $ra && null !== $rb ) {
				$rank = ( $ra + $rb ) / 2;
			} elseif ( null !== $ra ) {
				$rank = $ra + 1000;
			} elseif ( null !== $rb ) {
				$rank = $rb - 1000;
			} else {
				$rank = -1 * (float) time();
			}
			update_post_meta( $p->ID, '_lkbp_rank', (string) round( $rank, 6 ) );
		}
		return array( 'card' => self::card( get_post( $p->ID ) ) );
	}

	/**
	 * Change a post's status with the right checks.
	 *
	 * @param WP_Post $p      Post.
	 * @param string  $status New status.
	 * @return WP_Post|WP_Error
	 */
	public static function set_status( $p, $status ) {
		$type = get_post_type_object( $p->post_type );
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && ! current_user_can( $type->cap->publish_posts ) ) {
			return new WP_Error( 'lkbp_cap', __( 'Sorry, you are not allowed to publish this post.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
		}
		$args = array(
			'ID'          => $p->ID,
			'post_status' => $status,
		);
		if ( 'publish' === $status && LKBP_Calendar::is_floating( $p ) ) {
			// No date of its own yet: publish it now.
			$args['post_date']     = current_time( 'mysql' );
			$args['post_date_gmt'] = current_time( 'mysql', true );
			$args['edit_date']     = true;
		}
		if ( in_array( $p->post_status, array( 'publish', 'future', 'private' ), true ) && ! in_array( $status, array( 'publish', 'future', 'private' ), true ) ) {
			// Back to the workflow: keep the date as a planned date.
			$args['edit_date'] = true;
		}
		$res = wp_update_post( $args, true );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$new = get_post( $p->ID );
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log(
				$p->ID,
				'status',
				array(
					'from' => $p->post_status,
					'to'   => $new->post_status,
					'via'  => 'board',
				)
			);
		}
		return $new;
	}

	/**
	 * POST /board/card { id, due?, checklist? }.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_card( $req ) {
		$p = LKBP_Calendar::editable( $req->get_param( 'id' ) );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		if ( null !== $req->get_param( 'due' ) ) {
			$due = LKBP_Calendar::ymd( $req->get_param( 'due' ) );
			if ( $due ) {
				update_post_meta( $p->ID, '_lkbp_due', $due );
			} else {
				delete_post_meta( $p->ID, '_lkbp_due' );
			}
		}
		if ( null !== $req->get_param( 'checklist' ) ) {
			$list = array();
			foreach ( (array) $req->get_param( 'checklist' ) as $row ) {
				$row = (array) $row;
				$t   = isset( $row['t'] ) ? sanitize_text_field( $row['t'] ) : '';
				if ( '' !== $t ) {
					$list[] = array(
						't' => substr( $t, 0, 200 ),
						'd' => empty( $row['d'] ) ? 0 : 1,
					);
				}
			}
			if ( $list ) {
				update_post_meta( $p->ID, '_lkbp_checklist', array_slice( $list, 0, 50 ) );
			} else {
				delete_post_meta( $p->ID, '_lkbp_checklist' );
			}
		}
		$status = sanitize_key( (string) $req->get_param( 'status' ) );
		if ( '' !== $status && $status !== $p->post_status && array_key_exists( $status, LKBP_Statuses::stages() ) && ! ( 'publish' === $status && 'future' === $p->post_status ) ) {
			$res = self::set_status( $p, $status );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}
		return array( 'card' => self::card( get_post( $p->ID ) ) );
	}

	/**
	 * POST /board/settings { columns: [keys], wip: {key: n} }.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_settings( $req ) {
		$stages = array_keys( LKBP_Statuses::stages() );
		$cols   = array_values( array_intersect( $stages, array_map( 'sanitize_key', (array) $req->get_param( 'columns' ) ) ) );
		$wip    = array();
		foreach ( (array) $req->get_param( 'wip' ) as $k => $n ) {
			$k = sanitize_key( $k );
			if ( in_array( $k, $stages, true ) && absint( $n ) > 0 ) {
				$wip[ $k ] = min( 999, absint( $n ) );
			}
		}
		update_option(
			self::OPTION,
			array(
				'columns' => $cols ? $cols : array( 'draft', 'publish' ),
				'wip'     => $wip,
				'known'   => array_keys( LKBP_Statuses::custom() ),
			),
			false
		);
		return array( 'board' => self::settings() );
	}
}
