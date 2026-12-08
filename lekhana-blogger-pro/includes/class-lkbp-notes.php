<?php
/**
 * Private editorial notes per post: a box in the editor (classic and block editor), on the board's
 * cards and in the posts manager. Notes have an author and a time, can be resolved, and @mentions
 * email the person mentioned. They are never shown on the site.
 *
 * Post meta: _lkbp_notes (list of notes), _lkbp_notes_open (number of open notes, for lists).
 * API: LKBP_Notes::all( $post_id ), ::count( $post_id ), ::add( $post_id, $text, $user_id ).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Notes.
 */
class LKBP_Notes {

	const META  = '_lkbp_notes';
	const COUNT = '_lkbp_notes_open';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'editor_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'lekhana_manager_columns', array( __CLASS__, 'manager_column' ) );
		add_filter( 'is_protected_meta', array( __CLASS__, 'protect' ), 10, 2 );
	}

	/**
	 * Keep notes out of the Custom Fields box and any meta output.
	 *
	 * @param bool   $protected Protected.
	 * @param string $key       Meta key.
	 * @return bool
	 */
	public static function protect( $protected, $key ) {
		return in_array( $key, array( self::META, self::COUNT ), true ) ? true : $protected;
	}

	/**
	 * Notes of a post, oldest first.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function all( $post_id ) {
		$notes = get_post_meta( $post_id, self::META, true );
		return is_array( $notes ) ? array_values( $notes ) : array();
	}

	/**
	 * Number of open notes.
	 *
	 * @param int $post_id Post ID.
	 * @return int
	 */
	public static function count( $post_id ) {
		return (int) get_post_meta( $post_id, self::COUNT, true );
	}

	/**
	 * Save the list and the open count.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $notes   Notes.
	 */
	private static function store( $post_id, $notes ) {
		$open = 0;
		foreach ( $notes as $n ) {
			$open += empty( $n['resolved'] ) ? 1 : 0;
		}
		if ( $notes ) {
			update_post_meta( $post_id, self::META, array_values( $notes ) );
			update_post_meta( $post_id, self::COUNT, $open );
		} else {
			delete_post_meta( $post_id, self::META );
			delete_post_meta( $post_id, self::COUNT );
		}
	}

	/**
	 * Add a note.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $text    Text (plain).
	 * @param int    $user_id Author.
	 * @return array The note.
	 */
	public static function add( $post_id, $text, $user_id ) {
		$notes    = self::all( $post_id );
		$mentions = self::mentions( $text, $post_id );
		$note     = array(
			'id'       => wp_generate_password( 10, false ),
			'user'     => (int) $user_id,
			'time'     => time(),
			'text'     => $text,
			'resolved' => 0,
			'mentions' => wp_list_pluck( $mentions, 'ID' ),
		);
		$notes[]  = $note;
		self::store( $post_id, $notes );
		self::notify( $post_id, $note, $mentions );
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $post_id, 'note', array( 'excerpt' => wp_html_excerpt( $text, 80, '…' ) ) );
		}
		return $note;
	}

	/**
	 * Users mentioned as @login (or @nicename) who can edit the post.
	 *
	 * @param string $text    Text.
	 * @param int    $post_id Post ID.
	 * @return WP_User[]
	 */
	public static function mentions( $text, $post_id ) {
		$out = array();
		if ( ! preg_match_all( '/(?<![\w@])@([A-Za-z0-9._-]{2,60})/', $text, $m ) ) {
			return $out;
		}
		foreach ( array_unique( $m[1] ) as $name ) {
			$name = rtrim( $name, '.' );
			$u    = get_user_by( 'login', $name );
			if ( ! $u ) {
				$u = get_user_by( 'slug', sanitize_title( $name ) );
			}
			if ( $u && user_can( $u, 'edit_post', $post_id ) ) {
				$out[ $u->ID ] = $u;
			}
		}
		return array_values( $out );
	}

	/**
	 * Email the people mentioned.
	 *
	 * @param int       $post_id  Post ID.
	 * @param array     $note     Note.
	 * @param WP_User[] $mentions Users.
	 */
	private static function notify( $post_id, $note, $mentions ) {
		$author = get_userdata( $note['user'] );
		$post   = get_post( $post_id );
		foreach ( $mentions as $u ) {
			if ( (int) $u->ID === (int) $note['user'] || ! is_email( $u->user_email ) ) {
				continue;
			}
			$subject = sprintf(
				/* translators: 1: site name, 2: person, 3: post title. */
				__( '[%1$s] %2$s mentioned you in a note on “%3$s”', 'lekhana-blogger-pro' ),
				wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				$author ? $author->display_name : __( 'Someone', 'lekhana-blogger-pro' ),
				wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES )
			);
			$body = sprintf(
				/* translators: 1: person, 2: post title, 3: note, 4: link. */
				__( "%1\$s wrote a note on “%2\$s”:\n\n%3\$s\n\nOpen the post: %4\$s\n", 'lekhana-blogger-pro' ),
				$author ? $author->display_name : __( 'Someone', 'lekhana-blogger-pro' ),
				wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES ),
				$note['text'],
				admin_url( 'post.php?post=' . $post_id . '&action=edit' )
			);
			/**
			 * Email to a person mentioned in an editorial note.
			 *
			 * @param array   $mail    to, subject, message.
			 * @param WP_User $u       Person mentioned.
			 * @param array   $note    Note.
			 * @param int     $post_id Post.
			 */
			$mail = apply_filters(
				'lkbp_note_mention_email',
				array(
					'to'      => $u->user_email,
					'subject' => $subject,
					'message' => $body,
				),
				$u,
				$note,
				$post_id
			);
			wp_mail( $mail['to'], $mail['subject'], $mail['message'] );
		}
	}

	/**
	 * A note for the browser.
	 *
	 * @param array $n       Note.
	 * @param int   $post_id Post ID.
	 * @return array
	 */
	public static function for_js( $n, $post_id ) {
		$u    = get_userdata( (int) $n['user'] );
		$html = esc_html( (string) $n['text'] );
		$html = preg_replace( '/(?<![\w@])@([A-Za-z0-9._-]{2,60})/', '<span class="lkbp-mention">@$1</span>', $html );
		$res  = ! empty( $n['resolved_by'] ) ? get_userdata( (int) $n['resolved_by'] ) : null;
		return array(
			'id'         => (string) $n['id'],
			'user'       => (int) $n['user'],
			'name'       => $u ? $u->display_name : __( 'Someone', 'lekhana-blogger-pro' ),
			'avatar'     => get_avatar_url( (int) $n['user'], array( 'size' => 40 ) ),
			'time'       => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $n['time'] ),
			'ago'        => sprintf(
				/* translators: %s: time span like "3 hours". */
				__( '%s ago', 'lekhana-blogger-pro' ),
				human_time_diff( (int) $n['time'] )
			),
			'html'       => $html,
			'resolved'   => ! empty( $n['resolved'] ),
			'resolvedBy' => $res ? $res->display_name : '',
			'canDelete'  => (int) $n['user'] === get_current_user_id() || current_user_can( 'edit_others_posts' ),
		);
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		$can_post = static function ( $req ) {
			return current_user_can( 'edit_post', (int) $req['id'] );
		};
		register_rest_route(
			'lkbp/v1',
			'/notes/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_list' ),
					'permission_callback' => $can_post,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_add' ),
					'permission_callback' => $can_post,
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/notes/(?P<id>\d+)/(?P<note>[A-Za-z0-9]+)',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_resolve' ),
					'permission_callback' => $can_post,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_delete' ),
					'permission_callback' => $can_post,
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/notes/users',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_users' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * List response.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private static function response( $post_id ) {
		$out = array();
		foreach ( self::all( $post_id ) as $n ) {
			$out[] = self::for_js( $n, $post_id );
		}
		return array(
			'notes' => $out,
			'open'  => self::count( $post_id ),
		);
	}

	/**
	 * GET /notes/{id}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_list( $req ) {
		return self::response( (int) $req['id'] );
	}

	/**
	 * POST /notes/{id} { text }.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_add( $req ) {
		$id   = (int) $req['id'];
		$text = trim( sanitize_textarea_field( (string) $req->get_param( 'text' ) ) );
		if ( ! get_post( $id ) ) {
			return new WP_Error( 'lkbp_post', __( 'That post was not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		if ( '' === $text ) {
			return new WP_Error( 'lkbp_text', __( 'Please write a note first.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		self::add( $id, substr( $text, 0, 5000 ), get_current_user_id() );
		return self::response( $id );
	}

	/**
	 * POST /notes/{id}/{note} { resolved: bool }.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_resolve( $req ) {
		$id    = (int) $req['id'];
		$notes = self::all( $id );
		$found = false;
		foreach ( $notes as &$n ) {
			if ( (string) $n['id'] === (string) $req['note'] ) {
				$found         = true;
				$n['resolved'] = $req->get_param( 'resolved' ) ? 1 : 0;
				if ( $n['resolved'] ) {
					$n['resolved_by'] = get_current_user_id();
					$n['resolved_at'] = time();
				} else {
					unset( $n['resolved_by'], $n['resolved_at'] );
				}
			}
		}
		unset( $n );
		if ( ! $found ) {
			return new WP_Error( 'lkbp_note', __( 'That note was not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		self::store( $id, $notes );
		return self::response( $id );
	}

	/**
	 * DELETE /notes/{id}/{note}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_delete( $req ) {
		$id    = (int) $req['id'];
		$notes = self::all( $id );
		foreach ( $notes as $i => $n ) {
			if ( (string) $n['id'] === (string) $req['note'] ) {
				if ( (int) $n['user'] !== get_current_user_id() && ! current_user_can( 'edit_others_posts' ) ) {
					return new WP_Error( 'lkbp_cap', __( 'You can only delete your own notes.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
				}
				unset( $notes[ $i ] );
				self::store( $id, array_values( $notes ) );
				return self::response( $id );
			}
		}
		return new WP_Error( 'lkbp_note', __( 'That note was not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
	}

	/**
	 * GET /notes/users?search= – people who can be mentioned.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_users( $req ) {
		$search = trim( sanitize_text_field( (string) $req->get_param( 'search' ) ) );
		$args   = array(
			'capability' => array( 'edit_posts' ),
			'number'     => 10,
			'orderby'    => 'display_name',
		);
		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_nicename', 'display_name' );
		}
		$out = array();
		foreach ( get_users( $args ) as $u ) {
			$out[] = array(
				'id'     => (int) $u->ID,
				'login'  => $u->user_login,
				'name'   => $u->display_name,
				'avatar' => get_avatar_url( $u->ID, array( 'size' => 40 ) ),
			);
		}
		return array( 'users' => $out );
	}

	/**
	 * The notes box in the editor (side column; in the block editor it shows in the sidebar).
	 *
	 * @param string $post_type Post type.
	 */
	public static function meta_box( $post_type ) {
		if ( ! in_array( $post_type, LKBP_Statuses::post_types(), true ) ) {
			return;
		}
		add_meta_box( 'lkbp-notes', __( 'Editorial notes', 'lekhana-blogger-pro' ), array( __CLASS__, 'render_box' ), $post_type, 'side', 'default' );
	}

	/**
	 * Box content: filled by editorial-notes.js.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_box( $post ) {
		echo '<div class="lkbp-box lkbp-notes-mount" data-post="' . esc_attr( $post->ID ) . '"><span class="lekhana-spinner"></span></div>';
		echo '<p class="description">' . esc_html__( 'Only your team sees these notes. Type @ to mention someone; they get an email.', 'lekhana-blogger-pro' ) . '</p>';
	}

	/**
	 * Load the notes script.
	 */
	public static function enqueue() {
		wp_enqueue_style( 'lkbp-editorial', LKBP_URL . 'assets/css/editorial.css', array(), lkbp_asset_version( 'assets/css/editorial.css' ) );
		wp_enqueue_script( 'lkbp-notes', LKBP_URL . 'assets/js/editorial-notes.js', array( 'wp-i18n' ), lkbp_asset_version( 'assets/js/editorial-notes.js' ), true );
		wp_set_script_translations( 'lkbp-notes', 'lekhana-blogger-pro' );
		wp_localize_script(
			'lkbp-notes',
			'lkbpNotesCfg',
			array(
				'rest'  => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/**
	 * Editor screens and the board.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function editor_assets( $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			$screen = get_current_screen();
			if ( $screen && in_array( $screen->post_type, LKBP_Statuses::post_types(), true ) ) {
				self::enqueue();
			}
		} elseif ( class_exists( 'Lekhana_Admin' ) && Lekhana_Admin::is_screen( array( 'lekhana-board', 'lekhana-posts' ) ) ) {
			self::enqueue();
		}
	}

	/**
	 * "Notes" column in the posts manager.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function manager_column( $cols ) {
		$cols['lkbp_notes'] = array(
			'label'    => __( 'Notes', 'lekhana-blogger-pro' ),
			'render'   => static function ( $post ) {
				$post = get_post( $post );
				$n    = $post ? self::count( $post->ID ) : 0;
				return $n ? '<span class="lekhana-badge lekhana-badge--warn" title="' . esc_attr__( 'Open editorial notes', 'lekhana-blogger-pro' ) . '">' . (int) $n . '</span>' : '<span class="lekhana-muted">–</span>';
			},
		);
		return $cols;
	}
}
