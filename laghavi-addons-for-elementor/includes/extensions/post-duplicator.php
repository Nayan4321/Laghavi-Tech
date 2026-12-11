<?php
/**
 * Duplicate Posts: a "Duplicate" link for posts, pages and Elementor templates.
 * The copy is a draft owned by the current user, with the same content, terms and custom fields
 * (Elementor's layout included); Elementor's cached CSS is left out so it is built fresh.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Duplicate Posts.
 */
class LGAE_Ext_Post_Duplicator {

	const ACTION = 'lgae_duplicate';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Post types that get the link.
	 *
	 * @return array
	 */
	private static function types() {
		return (array) apply_filters( 'lgae_duplicate_post_types', array( 'post', 'page', 'elementor_library', 'lgae_layout' ) );
	}

	/**
	 * May the current user copy this post?
	 *
	 * @param WP_Post $post Post.
	 * @return bool
	 */
	private static function allowed( $post ) {
		if ( ! $post instanceof WP_Post || ! in_array( $post->post_type, self::types(), true ) ) {
			return false;
		}
		$type = get_post_type_object( $post->post_type );
		if ( ! $type ) {
			return false;
		}
		return current_user_can( 'edit_post', $post->ID ) && current_user_can( $type->cap->create_posts );
	}

	/**
	 * The link in the list of posts.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( ! self::allowed( $post ) || 'trash' === $post->post_status ) {
			return $actions;
		}
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'post'   => $post->ID,
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION . '_' . $post->ID
		);
		/* translators: %s: post title. */
		$label                   = sprintf( __( 'Duplicate “%s”', 'laghavi-addons-for-elementor' ), get_the_title( $post ) );
		$actions['lgae_duplicate'] = '<a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html__( 'Duplicate', 'laghavi-addons-for-elementor' ) . '</a>';
		return $actions;
	}

	/**
	 * Make the copy.
	 */
	public static function handle() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( self::ACTION . '_' . $id );
		$post = get_post( $id );
		if ( ! self::allowed( $post ) ) {
			wp_die( esc_html__( 'You are not allowed to copy this item.', 'laghavi-addons-for-elementor' ), '', array( 'response' => 403 ) );
		}
		$new_id = self::copy( $post );
		$back   = wp_get_referer();
		$back   = $back ? $back : admin_url( 'edit.php?post_type=' . $post->post_type );
		$back   = remove_query_arg( array( 'lgae_duplicated', 'lgae_duplicate_error' ), $back );
		if ( is_wp_error( $new_id ) ) {
			wp_safe_redirect( add_query_arg( 'lgae_duplicate_error', 1, $back ) );
		} else {
			wp_safe_redirect( add_query_arg( 'lgae_duplicated', $new_id, $back ) );
		}
		exit;
	}

	/**
	 * Copy a post with its terms and custom fields.
	 *
	 * @param WP_Post $post Post.
	 * @return int|WP_Error New post ID.
	 */
	public static function copy( $post ) {
		$new_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => $post->post_type,
					'post_status'    => 'draft',
					'post_author'    => get_current_user_id(),
					/* translators: %s: original title. */
					'post_title'     => sprintf( __( '%s (copy)', 'laghavi-addons-for-elementor' ), $post->post_title ),
					'post_content'   => $post->post_content,
					'post_excerpt'   => $post->post_excerpt,
					'post_parent'    => $post->post_parent,
					'menu_order'     => $post->menu_order,
					'comment_status' => $post->comment_status,
					'ping_status'    => $post->ping_status,
					'post_password'  => $post->post_password,
				)
			),
			true
		);
		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}

		foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
			$terms = wp_get_object_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) && $terms ) {
				wp_set_object_terms( $new_id, array_map( 'intval', $terms ), $tax );
			}
		}

		$skip = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_elementor_css', '_elementor_element_cache', '_elementor_page_assets', '_elementor_screenshot', '_elementor_screenshot_failed' );
		foreach ( get_post_meta( $post->ID ) as $key => $values ) {
			if ( in_array( $key, $skip, true ) ) {
				continue;
			}
			foreach ( $values as $value ) {
				// Values come back serialised; add_post_meta() slashes are needed for JSON such as _elementor_data.
				add_post_meta( $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}
		/**
		 * After a post was duplicated.
		 *
		 * @param int     $new_id New post ID.
		 * @param WP_Post $post   Original.
		 */
		do_action( 'lgae_post_duplicated', $new_id, $post );
		return $new_id;
	}

	/**
	 * Result message.
	 */
	public static function notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice flags.
		if ( isset( $_GET['lgae_duplicate_error'] ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'The copy could not be made.', 'laghavi-addons-for-elementor' ) . '</p></div>';
			return;
		}
		if ( empty( $_GET['lgae_duplicated'] ) ) {
			return;
		}
		$id = absint( $_GET['lgae_duplicated'] );
		// phpcs:enable
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Copy made as a draft.', 'laghavi-addons-for-elementor' ) . ' <a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html__( 'Edit the copy', 'laghavi-addons-for-elementor' ) . '</a></p></div>';
	}
}
