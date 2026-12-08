<?php
/**
 * Duplicate posts with chosen parts (content, excerpt, featured image, taxonomies, custom fields,
 * author, status, date, layout). Used by the posts manager (single and bulk) and by the
 * "Duplicate" link in WordPress's own posts list.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Duplicate.
 */
class Lekhana_Duplicate {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_action( 'admin_post_lekhana_duplicate', array( __CLASS__, 'handle_link' ) );
		add_action( 'admin_init', array( __CLASS__, 'list_bulk_hooks' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Default options.
	 *
	 * @return array
	 */
	public static function defaults() {
		/**
		 * Default duplicate options.
		 *
		 * @param array $defaults Options.
		 */
		return (array) apply_filters(
			'lekhana_duplicate_defaults',
			array(
				'content'    => 1,
				'suffix'     => __( '(Copy)', 'lekhana-blog-manager' ),
				'excerpt'    => 1,
				'image'      => 1,
				'taxonomies' => 1,
				'meta'       => 1,
				'author'     => 'current',
				'status'     => 'draft',
				'date'       => 'now',
				'layout'     => 1,
			)
		);
	}

	/**
	 * Clean options from the browser.
	 *
	 * @param array $in Raw options.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$d   = self::defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		foreach ( array( 'content', 'excerpt', 'image', 'taxonomies', 'meta', 'layout' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? ( empty( $in[ $k ] ) ? 0 : 1 ) : $d[ $k ];
		}
		$out['suffix'] = isset( $in['suffix'] ) ? sanitize_text_field( $in['suffix'] ) : $d['suffix'];
		$out['author'] = isset( $in['author'] ) && 'same' === $in['author'] ? 'same' : 'current';
		$out['date']   = isset( $in['date'] ) && 'same' === $in['date'] ? 'same' : 'now';
		$status        = isset( $in['status'] ) ? sanitize_key( $in['status'] ) : $d['status'];
		$out['status'] = ( 'same' === $status || Lekhana_Statuses::valid( $status ) ) && 'future' !== $status ? $status : 'draft';
		return $out;
	}

	/**
	 * Meta keys never copied.
	 *
	 * @return string[]
	 */
	private static function skip_meta() {
		/**
		 * Post meta keys a duplicate never copies.
		 *
		 * @param string[] $keys Keys.
		 */
		return (array) apply_filters(
			'lekhana_duplicate_skip_meta',
			array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug', '_encloseme', '_pingme', '_lekhana_expire', '_lekhana_expire_at', '_lekhana_fresh', '_lekhana_fresh_data', '_lekhana_fresh_time', '_thumbnail_id', '_lekhana_layout' )
		);
	}

	/**
	 * Duplicate one post.
	 *
	 * @param int|WP_Post $post Source.
	 * @param array       $opts Options (see defaults()).
	 * @return int|WP_Error New post ID.
	 */
	public static function duplicate( $post, $opts = array() ) {
		$post = get_post( $post );
		if ( ! $post || 'revision' === $post->post_type ) {
			return new WP_Error( 'lekhana_missing', __( 'That post no longer exists.', 'lekhana-blog-manager' ) );
		}
		$type = get_post_type_object( $post->post_type );
		if ( ! current_user_can( 'edit_post', $post->ID ) || ! $type || ! current_user_can( $type->cap->create_posts ) ) {
			return new WP_Error( 'lekhana_cap', __( 'You are not allowed to copy this post.', 'lekhana-blog-manager' ) );
		}
		$o      = wp_parse_args( $opts, self::defaults() );
		$status = 'same' === $o['status'] ? $post->post_status : $o['status'];
		if ( 'trash' === $status || 'auto-draft' === $status ) {
			$status = 'draft';
		}
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && ! current_user_can( $type->cap->publish_posts ) ) {
			$status = 'pending';
		}
		$title = $post->post_title;
		if ( '' !== trim( (string) $o['suffix'] ) ) {
			$title = trim( $title . ' ' . $o['suffix'] );
		}
		$data = array(
			'post_type'      => $post->post_type,
			'post_title'     => $title,
			'post_content'   => $o['content'] ? $post->post_content : '',
			'post_excerpt'   => $o['excerpt'] ? $post->post_excerpt : '',
			'post_status'    => $status,
			'post_author'    => 'same' === $o['author'] ? (int) $post->post_author : get_current_user_id(),
			'post_parent'    => (int) $post->post_parent,
			'menu_order'     => (int) $post->menu_order,
			'comment_status' => $post->comment_status,
			'ping_status'    => $post->ping_status,
			'post_password'  => $post->post_password,
		);
		if ( 'same' === $o['date'] ) {
			$data['post_date']     = $post->post_date;
			$data['post_date_gmt'] = $post->post_date_gmt;
			if ( 'publish' === $status && strtotime( $post->post_date_gmt . ' UTC' ) > time() ) {
				$data['post_status'] = 'future';
			}
		}
		if ( 'future' === $data['post_status'] && 'same' !== $o['date'] ) {
			$data['post_status'] = 'draft';
		}
		Lekhana_Activity_Tracker::pause();
		$new_id = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $new_id ) ) {
			Lekhana_Activity_Tracker::resume();
			return $new_id;
		}
		if ( $o['taxonomies'] ) {
			foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
				$terms = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
				if ( ! is_wp_error( $terms ) && $terms ) {
					wp_set_object_terms( $new_id, array_map( 'intval', $terms ), $tax );
				}
			}
		}
		if ( $o['meta'] ) {
			$skip = self::skip_meta();
			foreach ( get_post_meta( $post->ID ) as $key => $values ) {
				if ( in_array( $key, $skip, true ) || 0 === strpos( $key, '_lekhana_layout_prev_' ) ) {
					continue;
				}
				foreach ( $values as $value ) {
					add_post_meta( $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
				}
			}
		}
		if ( $o['image'] ) {
			$thumb = (int) get_post_thumbnail_id( $post );
			if ( $thumb ) {
				set_post_thumbnail( $new_id, $thumb );
			}
		}
		if ( $o['layout'] ) {
			$layout = (string) get_post_meta( $post->ID, '_lekhana_layout', true );
			if ( '' !== $layout ) {
				update_post_meta( $new_id, '_lekhana_layout', $layout );
			}
		}
		if ( is_sticky( $post->ID ) && 'publish' === $data['post_status'] && $o['meta'] ) {
			stick_post( $new_id );
		}
		Lekhana_Activity_Tracker::resume();
		$via = Lekhana_Activity_Tracker::$via;
		Lekhana_Activity::log(
			$new_id,
			'duplicated',
			array_filter(
				array(
					'title' => $title,
					'from'  => $post->ID,
					'via'   => $via,
				)
			)
		);
		Lekhana_Activity::log(
			$post->ID,
			'duplicated',
			array_filter(
				array(
					'title' => $post->post_title,
					'copy'  => $new_id,
					'via'   => $via,
				)
			)
		);
		/**
		 * A post was duplicated.
		 *
		 * @param int     $new_id New post.
		 * @param WP_Post $post   Source.
		 * @param array   $o      Options.
		 */
		do_action( 'lekhana_post_duplicated', $new_id, $post, $o );
		return (int) $new_id;
	}

	/**
	 * Post types that get the "Duplicate" link.
	 *
	 * @return string[]
	 */
	private static function types() {
		/**
		 * Post types with a "Duplicate" link in the WordPress posts list.
		 *
		 * @param string[] $types Types.
		 */
		return (array) apply_filters( 'lekhana_duplicate_post_types', array_unique( array_merge( Lekhana_Settings::post_types(), array( 'post', 'page' ) ) ) );
	}

	/**
	 * "Duplicate" link under each post in the WordPress posts list.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( 'trash' === $post->post_status || ! in_array( $post->post_type, self::types(), true ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}
		$url                        = wp_nonce_url( admin_url( 'admin-post.php?action=lekhana_duplicate&post=' . $post->ID ), 'lekhana_duplicate_' . $post->ID );
		$actions['lekhana_duplicate'] = '<a href="' . esc_url( $url ) . '" aria-label="' . esc_attr(
			/* translators: %s: post title. */
			sprintf( __( 'Duplicate “%s”', 'lekhana-blog-manager' ), get_the_title( $post ) )
		) . '">' . esc_html__( 'Duplicate', 'lekhana-blog-manager' ) . '</a>';
		return $actions;
	}

	/**
	 * Handle the "Duplicate" link: copy and go back to the list.
	 */
	public static function handle_link() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'lekhana_duplicate_' . $id );
		Lekhana_Activity_Tracker::$via = 'duplicate';
		$new = self::duplicate( $id );
		if ( is_wp_error( $new ) ) {
			wp_die( esc_html( $new->get_error_message() ) );
		}
		$back = wp_get_referer();
		if ( ! $back ) {
			$back = admin_url( 'edit.php?post_type=' . get_post_type( $id ) );
		}
		wp_safe_redirect( add_query_arg( 'lekhana_duplicated', $new, remove_query_arg( array( 'lekhana_duplicated', 'lekhana_duplicated_n' ), $back ) ) );
		exit;
	}

	/**
	 * "Duplicate" in the bulk actions dropdown of the WordPress posts lists.
	 */
	public static function list_bulk_hooks() {
		foreach ( self::types() as $type ) {
			add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'bulk_option' ) );
			add_filter( 'handle_bulk_actions-edit-' . $type, array( __CLASS__, 'bulk_handle' ), 10, 3 );
		}
	}

	/**
	 * Add the option.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function bulk_option( $actions ) {
		$actions['lekhana_duplicate'] = __( 'Duplicate', 'lekhana-blog-manager' );
		return $actions;
	}

	/**
	 * Run it.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $ids      Posts.
	 * @return string
	 */
	public static function bulk_handle( $redirect, $action, $ids ) {
		if ( 'lekhana_duplicate' !== $action ) {
			return $redirect;
		}
		Lekhana_Activity_Tracker::$via = 'duplicate';
		$done                        = 0;
		foreach ( array_slice( array_map( 'intval', (array) $ids ), 0, 100 ) as $id ) {
			if ( ! is_wp_error( self::duplicate( $id ) ) ) {
				++$done;
			}
		}
		return add_query_arg( 'lekhana_duplicated_n', $done, $redirect );
	}

	/**
	 * Notice after duplicating from the WordPress list.
	 */
	public static function notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only shows a message.
		$new = isset( $_GET['lekhana_duplicated'] ) ? absint( $_GET['lekhana_duplicated'] ) : 0;
		$n   = isset( $_GET['lekhana_duplicated_n'] ) ? absint( $_GET['lekhana_duplicated_n'] ) : 0;
		// phpcs:enable
		if ( $new && get_post( $new ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
				esc_html__( 'Copy created as a draft.', 'lekhana-blog-manager' ),
				esc_url( get_edit_post_link( $new ) ),
				esc_html__( 'Edit the copy', 'lekhana-blog-manager' )
			);
		} elseif ( $n ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				/* translators: %s: number of posts. */
				esc_html( sprintf( _n( '%s copy created.', '%s copies created.', $n, 'lekhana-blog-manager' ), number_format_i18n( $n ) ) )
			);
		}
	}
}
