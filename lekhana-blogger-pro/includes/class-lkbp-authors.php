<?php
/**
 * Authors: co-authors per post, bylines with every author, author archives that include co-authored
 * posts, bulk assignment, an author management screen and author profiles (photo, job title, bio,
 * social links) used by the author box and author archive headers.
 *
 * Post meta: _lkbp_coauthors (list of user IDs; the main author is the post author) and one
 *            _lkbp_coauthor row per co-author (kept in sync, used for queries).
 * User meta: _lkbp_photo (attachment ID), _lkbp_job (job title), _lkbp_social (network => URL);
 *            the bio is WordPress's own "Biographical Info".
 * API:       LKBP_Authors::coauthors( $post_id ), ::set_coauthors( $post_id, $ids ), ::all_authors( $post_id ),
 *            ::profile_html( $user_id ), ::social( $user_id ), ::networks().
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Authors.
 */
class LKBP_Authors {

	const SLUG   = 'lekhana-authors';
	const META   = '_lkbp_coauthors';
	const LOOKUP = '_lkbp_coauthor';

	/**
	 * Busy syncing (prevents loops).
	 *
	 * @var bool
	 */
	private static $syncing = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_box' ), 10, 2 );
		add_action( 'added_post_meta', array( __CLASS__, 'sync_lookup' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'sync_lookup' ), 10, 4 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'sync_deleted' ), 10, 4 );
		// Posts lists.
		add_action( 'admin_init', array( __CLASS__, 'list_columns' ) );
		add_action( 'bulk_edit_custom_box', array( __CLASS__, 'bulk_box' ), 10, 2 );
		add_action( 'bulk_edit_posts', array( __CLASS__, 'bulk_save' ), 10, 2 );
		add_filter( 'lekhana_manager_bulk_actions', array( __CLASS__, 'manager_bulk' ) );
		add_filter( 'lekhana_bulk_apply', array( __CLASS__, 'manager_apply' ), 10, 4 );
		add_action( 'admin_footer', array( __CLASS__, 'manager_modal' ) );
		// Profiles.
		add_action( 'show_user_profile', array( __CLASS__, 'profile_fields' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'profile_fields' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_profile_fields' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_profile_fields' ) );
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'avatar' ), 10, 2 );
		// Site.
		add_filter( 'the_author', array( __CLASS__, 'byline' ) );
		add_action( 'get_template_part', array( __CLASS__, 'template_part' ) );
		add_filter( 'render_block_core/post-author-name', array( __CLASS__, 'block_author_name' ), 10, 3 );
		add_filter( 'render_block_core/post-author', array( __CLASS__, 'block_author' ), 10, 3 );
		add_filter( 'posts_where', array( __CLASS__, 'archive_where' ), 20, 2 );
		add_filter( 'lekhana_article_parts', array( __CLASS__, 'article_parts' ) );
		add_filter( 'get_the_archive_description', array( __CLASS__, 'archive_header' ) );
	}

	/**
	 * Co-authors meta, readable in the REST API for people who can edit the post.
	 */
	public static function register_meta() {
		foreach ( LKBP_Statuses::post_types() as $type ) {
			register_post_meta(
				$type,
				self::META,
				array(
					'type'          => 'array',
					'single'        => true,
					'show_in_rest'  => array(
						'schema' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
					),
					'auth_callback' => static function ( $allowed, $key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
					'sanitize_callback' => array( __CLASS__, 'clean_ids' ),
				)
			);
		}
	}

	/**
	 * Clean a list of user IDs.
	 *
	 * @param mixed $ids IDs (array or comma list).
	 * @return int[]
	 */
	public static function clean_ids( $ids ) {
		if ( is_string( $ids ) ) {
			$ids = explode( ',', $ids );
		}
		$out = array();
		foreach ( (array) $ids as $id ) {
			$id = absint( $id );
			if ( $id && get_userdata( $id ) && ! in_array( $id, $out, true ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/**
	 * Co-authors of a post (without the main author).
	 *
	 * @param int $post_id Post ID.
	 * @return int[]
	 */
	public static function coauthors( $post_id ) {
		$ids  = get_post_meta( $post_id, self::META, true );
		$post = get_post( $post_id );
		$main = $post ? (int) $post->post_author : 0;
		$out  = array();
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			$id = (int) $id;
			if ( $id && $id !== $main && ! in_array( $id, $out, true ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/**
	 * Main author first, then co-authors.
	 *
	 * @param int $post_id Post ID.
	 * @return int[]
	 */
	public static function all_authors( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array();
		}
		return array_values( array_unique( array_merge( array( (int) $post->post_author ), self::coauthors( $post_id ) ) ) );
	}

	/**
	 * Set co-authors.
	 *
	 * @param int   $post_id Post ID.
	 * @param int[] $ids     User IDs.
	 */
	public static function set_coauthors( $post_id, $ids ) {
		$post = get_post( $post_id );
		$ids  = array_values(
			array_diff( self::clean_ids( $ids ), array( $post ? (int) $post->post_author : 0 ) )
		);
		$old  = self::coauthors( $post_id );
		if ( $ids ) {
			update_post_meta( $post_id, self::META, $ids );
		} else {
			delete_post_meta( $post_id, self::META );
		}
		if ( $old !== $ids && class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $post_id, 'coauthors', array( 'from' => $old, 'to' => $ids ) );
		}
	}

	/**
	 * Keep one lookup row per co-author so archives and filters can query them.
	 *
	 * @param int    $meta_id Meta ID.
	 * @param int    $post_id Post ID.
	 * @param string $key     Key.
	 * @param mixed  $value   Value.
	 */
	public static function sync_lookup( $meta_id, $post_id, $key, $value ) {
		if ( self::META !== $key || self::$syncing ) {
			return;
		}
		self::$syncing = true;
		delete_post_meta( $post_id, self::LOOKUP );
		foreach ( self::clean_ids( maybe_unserialize( $value ) ) as $id ) {
			add_post_meta( $post_id, self::LOOKUP, (string) $id );
		}
		self::$syncing = false;
	}

	/**
	 * Co-authors removed.
	 *
	 * @param array  $meta_ids IDs.
	 * @param int    $post_id  Post ID.
	 * @param string $key      Key.
	 */
	public static function sync_deleted( $meta_ids, $post_id, $key ) {
		if ( self::META === $key && ! self::$syncing ) {
			self::$syncing = true;
			delete_post_meta( $post_id, self::LOOKUP );
			self::$syncing = false;
		}
	}

	// ---------------------------------------------------------------------------------------------
	// Editor box.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Add the "Co-authors" box.
	 *
	 * @param string $post_type Post type.
	 */
	public static function meta_box( $post_type ) {
		if ( in_array( $post_type, LKBP_Statuses::post_types(), true ) && post_type_supports( $post_type, 'author' ) ) {
			add_meta_box( 'lkbp-coauthors', __( 'Co-authors', 'lekhana-blogger-pro' ), array( __CLASS__, 'render_box' ), $post_type, 'side', 'default' );
		}
	}

	/**
	 * Box content.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_box( $post ) {
		$ids   = self::coauthors( $post->ID );
		$users = array();
		foreach ( $ids as $id ) {
			$u = get_userdata( $id );
			if ( $u ) {
				$users[] = array(
					'id'     => $id,
					'name'   => $u->display_name,
					'avatar' => get_avatar_url( $id, array( 'size' => 40 ) ),
				);
			}
		}
		wp_nonce_field( 'lkbp_coauthors', 'lkbp_coauthors_nonce' );
		?>
		<div class="lkbp-box lkbp-user-pick" data-users="<?php echo esc_attr( wp_json_encode( $users ) ); ?>">
			<input type="hidden" name="lkbp_coauthors" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" />
			<div class="lkbp-user-chips"></div>
			<label class="screen-reader-text" for="lkbp-coauthor-search"><?php esc_html_e( 'Add a co-author', 'lekhana-blogger-pro' ); ?></label>
			<input type="search" id="lkbp-coauthor-search" placeholder="<?php esc_attr_e( 'Add a co-author…', 'lekhana-blogger-pro' ); ?>" autocomplete="off" />
			<ul class="lkbp-user-results" role="listbox"></ul>
			<p class="description"><?php esc_html_e( 'The main author is set in the Author box. Co-authors are shown in the byline and on their author pages.', 'lekhana-blogger-pro' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Save the box (classic editor form, and the block editor's meta box save).
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save_box( $post_id, $post ) {
		if ( ! isset( $_POST['lkbp_coauthors_nonce'], $_POST['lkbp_coauthors'] ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['lkbp_coauthors_nonce'] ) ), 'lkbp_coauthors' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		self::set_coauthors( $post_id, sanitize_text_field( wp_unslash( $_POST['lkbp_coauthors'] ) ) );
	}

	// ---------------------------------------------------------------------------------------------
	// Posts lists: column + bulk edit.
	// ---------------------------------------------------------------------------------------------

	/**
	 * "Co-authors" column on the WordPress posts lists (also needed for the bulk edit box).
	 */
	public static function list_columns() {
		foreach ( LKBP_Statuses::post_types() as $type ) {
			add_filter(
				'manage_' . $type . '_posts_columns',
				static function ( $cols ) {
					$out = array();
					foreach ( $cols as $k => $v ) {
						$out[ $k ] = $v;
						if ( 'author' === $k ) {
							$out['lkbp_coauthors'] = __( 'Co-authors', 'lekhana-blogger-pro' );
						}
					}
					if ( ! isset( $out['lkbp_coauthors'] ) ) {
						$out['lkbp_coauthors'] = __( 'Co-authors', 'lekhana-blogger-pro' );
					}
					return $out;
				}
			);
			add_action(
				'manage_' . $type . '_posts_custom_column',
				static function ( $col, $post_id ) {
					if ( 'lkbp_coauthors' !== $col ) {
						return;
					}
					$names = array();
					foreach ( self::coauthors( $post_id ) as $id ) {
						$u = get_userdata( $id );
						if ( $u ) {
							$names[] = $u->display_name;
						}
					}
					echo $names ? esc_html( implode( ', ', $names ) ) : '<span aria-hidden="true">—</span>';
				},
				10,
				2
			);
		}
	}

	/**
	 * Bulk edit: add or remove a co-author on all selected posts.
	 *
	 * @param string $column    Column.
	 * @param string $post_type Post type.
	 */
	public static function bulk_box( $column, $post_type ) {
		if ( 'lkbp_coauthors' !== $column || ! in_array( $post_type, LKBP_Statuses::post_types(), true ) ) {
			return;
		}
		?>
		<fieldset class="inline-edit-col-right"><div class="inline-edit-col">
			<label class="inline-edit-group">
				<span class="title"><?php esc_html_e( 'Co-author', 'lekhana-blogger-pro' ); ?></span>
				<select name="lkbp_bulk_coauthor_action">
					<option value=""><?php esc_html_e( '— No change —', 'lekhana-blogger-pro' ); ?></option>
					<option value="add"><?php esc_html_e( 'Add', 'lekhana-blogger-pro' ); ?></option>
					<option value="remove"><?php esc_html_e( 'Remove', 'lekhana-blogger-pro' ); ?></option>
					<option value="clear"><?php esc_html_e( 'Remove all co-authors', 'lekhana-blogger-pro' ); ?></option>
				</select>
				<?php
				wp_dropdown_users(
					array(
						'name'       => 'lkbp_bulk_coauthor',
						'capability' => array( 'edit_posts' ),
						'show'       => 'display_name',
					)
				);
				?>
			</label>
		</div></fieldset>
		<?php
	}

	/**
	 * Save bulk edit (WordPress checks the bulk edit nonce before this runs).
	 *
	 * @param int[] $updated Post IDs.
	 * @param array $data    Submitted data.
	 */
	public static function bulk_save( $updated, $data ) {
		$action = isset( $data['lkbp_bulk_coauthor_action'] ) ? sanitize_key( $data['lkbp_bulk_coauthor_action'] ) : '';
		$user   = isset( $data['lkbp_bulk_coauthor'] ) ? absint( $data['lkbp_bulk_coauthor'] ) : 0;
		if ( '' === $action ) {
			return;
		}
		self::apply( (array) $updated, $action, $user );
	}

	/**
	 * Apply a co-author change to many posts.
	 *
	 * @param int[]  $ids    Post IDs.
	 * @param string $action add, remove, clear, set (replace co-authors with $user) or main (make $user the main author).
	 * @param int    $user   User ID.
	 * @return int Posts changed.
	 */
	public static function apply( $ids, $action, $user ) {
		$n = 0;
		foreach ( $ids as $id ) {
			$id = absint( $id );
			if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$list = self::coauthors( $id );
			switch ( $action ) {
				case 'add':
					if ( $user && ! in_array( $user, $list, true ) ) {
						$list[] = $user;
					}
					break;
				case 'remove':
					$list = array_values( array_diff( $list, array( $user ) ) );
					break;
				case 'clear':
					$list = array();
					break;
				case 'set':
					$list = $user ? array( $user ) : array();
					break;
				case 'main':
					if ( $user && current_user_can( 'edit_others_posts' ) ) {
						wp_update_post(
							array(
								'ID'          => $id,
								'post_author' => $user,
							)
						);
						$list = array_values( array_diff( $list, array( $user ) ) );
					}
					break;
				default:
					continue 2;
			}
			self::set_coauthors( $id, $list );
			++$n;
		}
		return $n;
	}

	/**
	 * Posts manager bulk actions.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function manager_bulk( $actions ) {
		$actions['lkbp_coauthor_add']    = __( 'Add a co-author', 'lekhana-blogger-pro' );
		$actions['lkbp_coauthor_remove'] = __( 'Remove a co-author', 'lekhana-blogger-pro' );
		return $actions;
	}

	/**
	 * Run the co-author bulk actions of the Posts manager (one post per call).
	 *
	 * @param null|true|WP_Error $result Result.
	 * @param string             $action Action key.
	 * @param WP_Post            $post   Post.
	 * @param array              $args   Arguments from editorial-admin.js.
	 * @return null|true|WP_Error
	 */
	public static function manager_apply( $result, $action, $post, $args ) {
		if ( ! in_array( $action, array( 'lkbp_coauthor_add', 'lkbp_coauthor_remove' ), true ) ) {
			return $result;
		}
		$user = isset( $args['user'] ) ? absint( $args['user'] ) : 0;
		if ( ! $user || ! user_can( $user, 'edit_posts' ) ) {
			return new WP_Error( 'lkbp_user', __( 'Please choose a person who can write posts.', 'lekhana-blogger-pro' ) );
		}
		self::apply( array( $post->ID ), 'lkbp_coauthor_add' === $action ? 'add' : 'remove', $user );
		return true;
	}

	/**
	 * Person picker used by the co-author bulk actions on the Posts manager.
	 */
	public static function manager_modal() {
		if ( ! class_exists( 'Lekhana_Admin' ) || ! Lekhana_Admin::is_screen( array( 'lekhana-posts' ) ) ) {
			return;
		}
		$users = get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'number'     => 300,
				'orderby'    => 'display_name',
				'fields'     => array( 'ID', 'display_name' ),
			)
		);
		?>
		<div class="lekhana-modal" id="lkbp-bulk-coauthor" aria-hidden="true">
			<form class="lekhana-modal__box">
				<div class="lekhana-modal__head"><h2 class="lkbp-bc-title"><?php esc_html_e( 'Co-author', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
				<div class="lekhana-modal__body">
					<p class="lkbp-bc-count lekhana-muted"></p>
					<p><label class="lekhana-label" for="lkbp-bc-user"><?php esc_html_e( 'Person', 'lekhana-blogger-pro' ); ?></label><br />
					<select id="lkbp-bc-user" name="user" class="widefat" required>
						<option value=""><?php esc_html_e( 'Choose a person…', 'lekhana-blogger-pro' ); ?></option>
						<?php foreach ( $users as $u ) : ?>
							<option value="<?php echo (int) $u->ID; ?>"><?php echo esc_html( $u->display_name ); ?></option>
						<?php endforeach; ?>
					</select></p>
				</div>
				<div class="lekhana-modal__foot"><button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blogger-pro' ); ?></button><button type="submit" class="button button-primary"><?php esc_html_e( 'Apply', 'lekhana-blogger-pro' ); ?></button></div>
			</form>
		</div>
		<?php
	}

	// ---------------------------------------------------------------------------------------------
	// Profiles.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Social networks for profiles.
	 *
	 * @return array key => label
	 */
	public static function networks() {
		return apply_filters(
			'lkbp_social_networks',
			array(
				'website'   => __( 'Website', 'lekhana-blogger-pro' ),
				'x'         => 'X',
				'facebook'  => 'Facebook',
				'instagram' => 'Instagram',
				'linkedin'  => 'LinkedIn',
				'youtube'   => 'YouTube',
				'tiktok'    => 'TikTok',
				'github'    => 'GitHub',
				'mastodon'  => 'Mastodon',
				'bluesky'   => 'Bluesky',
				'threads'   => 'Threads',
			)
		);
	}

	/**
	 * Social links of a user.
	 *
	 * @param int $user_id User ID.
	 * @return array network => URL
	 */
	public static function social( $user_id ) {
		$s   = get_user_meta( $user_id, '_lkbp_social', true );
		$out = array();
		foreach ( self::networks() as $k => $label ) {
			if ( is_array( $s ) && ! empty( $s[ $k ] ) ) {
				$out[ $k ] = (string) $s[ $k ];
			}
		}
		return $out;
	}

	/**
	 * Profile data of a user.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	public static function profile( $user_id ) {
		$u     = get_userdata( $user_id );
		$photo = (int) get_user_meta( $user_id, '_lkbp_photo', true );
		return array(
			'id'       => (int) $user_id,
			'name'     => $u ? $u->display_name : '',
			'job'      => (string) get_user_meta( $user_id, '_lkbp_job', true ),
			'bio'      => $u ? (string) $u->description : '',
			'photo'    => $photo,
			'photoUrl' => $photo ? (string) wp_get_attachment_image_url( $photo, 'thumbnail' ) : '',
			'avatar'   => get_avatar_url( $user_id, array( 'size' => 96 ) ),
			'social'   => self::social( $user_id ),
			'url'      => get_author_posts_url( $user_id ),
		);
	}

	/**
	 * Save profile data.
	 *
	 * @param int   $user_id User ID.
	 * @param array $in      job, bio, photo, social.
	 */
	public static function save_profile( $user_id, $in ) {
		if ( isset( $in['job'] ) ) {
			update_user_meta( $user_id, '_lkbp_job', sanitize_text_field( $in['job'] ) );
		}
		if ( isset( $in['bio'] ) ) {
			wp_update_user(
				array(
					'ID'          => $user_id,
					'description' => wp_kses_post( $in['bio'] ),
				)
			);
		}
		if ( isset( $in['photo'] ) ) {
			$photo = absint( $in['photo'] );
			if ( $photo && wp_attachment_is_image( $photo ) ) {
				update_user_meta( $user_id, '_lkbp_photo', $photo );
			} else {
				delete_user_meta( $user_id, '_lkbp_photo' );
			}
		}
		if ( isset( $in['social'] ) && is_array( $in['social'] ) ) {
			$social = array();
			foreach ( self::networks() as $k => $label ) {
				$url = isset( $in['social'][ $k ] ) ? esc_url_raw( trim( (string) $in['social'][ $k ] ) ) : '';
				if ( '' !== $url ) {
					$social[ $k ] = $url;
				}
			}
			update_user_meta( $user_id, '_lkbp_social', $social );
		}
	}

	/**
	 * Fields on the user profile screen.
	 *
	 * @param WP_User $user User.
	 */
	public static function profile_fields( $user ) {
		if ( ! user_can( $user, 'edit_posts' ) ) {
			return;
		}
		$p = self::profile( $user->ID );
		wp_enqueue_media();
		wp_nonce_field( 'lkbp_profile', 'lkbp_profile_nonce' );
		?>
		<h2><?php esc_html_e( 'Author profile (Lekhana)', 'lekhana-blogger-pro' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="lkbp-job"><?php esc_html_e( 'Job title', 'lekhana-blogger-pro' ); ?></label></th>
				<td><input type="text" id="lkbp-job" name="lkbp_profile[job]" value="<?php echo esc_attr( $p['job'] ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Author photo', 'lekhana-blogger-pro' ); ?></th>
				<td class="lkbp-photo-field">
					<img src="<?php echo esc_url( $p['photoUrl'] ? $p['photoUrl'] : $p['avatar'] ); ?>" alt="" width="64" height="64" style="border-radius:50%;object-fit:cover;vertical-align:middle" />
					<input type="hidden" name="lkbp_profile[photo]" value="<?php echo esc_attr( $p['photo'] ); ?>" />
					<button type="button" class="button lkbp-photo-pick"><?php esc_html_e( 'Choose photo', 'lekhana-blogger-pro' ); ?></button>
					<button type="button" class="button-link lkbp-photo-clear"><?php esc_html_e( 'Use Gravatar', 'lekhana-blogger-pro' ); ?></button>
					<p class="description"><?php esc_html_e( 'Shown in author boxes and author pages instead of the Gravatar.', 'lekhana-blogger-pro' ); ?></p>
				</td>
			</tr>
			<?php foreach ( self::networks() as $k => $label ) : ?>
				<tr>
					<th><label for="lkbp-social-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td><input type="url" id="lkbp-social-<?php echo esc_attr( $k ); ?>" name="lkbp_profile[social][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( isset( $p['social'][ $k ] ) ? $p['social'][ $k ] : '' ); ?>" class="regular-text" placeholder="https://" /></td>
				</tr>
			<?php endforeach; ?>
		</table>
		<script>
		( function () {
			var f = document.querySelector( '.lkbp-photo-field' );
			if ( ! f ) { return; }
			var input = f.querySelector( 'input' ), img = f.querySelector( 'img' );
			f.querySelector( '.lkbp-photo-pick' ).addEventListener( 'click', function () {
				var frame = wp.media( { title: <?php echo wp_json_encode( __( 'Author photo', 'lekhana-blogger-pro' ) ); ?>, library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					input.value = a.id;
					img.src = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
				} );
				frame.open();
			} );
			f.querySelector( '.lkbp-photo-clear' ).addEventListener( 'click', function () {
				input.value = '';
				img.src = <?php echo wp_json_encode( get_avatar_url( $user->ID, array( 'size' => 96, 'force_default' => false ) ) ); ?>;
			} );
		}() );
		</script>
		<?php
	}

	/**
	 * Save the profile screen fields.
	 *
	 * @param int $user_id User ID.
	 */
	public static function save_profile_fields( $user_id ) {
		if ( ! isset( $_POST['lkbp_profile_nonce'], $_POST['lkbp_profile'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['lkbp_profile_nonce'] ) ), 'lkbp_profile' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		$in = map_deep( wp_unslash( (array) $_POST['lkbp_profile'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep.
		unset( $in['bio'] ); // The bio field is WordPress's own on this screen.
		self::save_profile( $user_id, $in );
	}

	/**
	 * Use the author photo instead of the Gravatar.
	 *
	 * @param array $args        Avatar args.
	 * @param mixed $id_or_email User.
	 * @return array
	 */
	public static function avatar( $args, $id_or_email ) {
		$user_id = 0;
		if ( is_numeric( $id_or_email ) ) {
			$user_id = (int) $id_or_email;
		} elseif ( $id_or_email instanceof WP_User ) {
			$user_id = $id_or_email->ID;
		} elseif ( $id_or_email instanceof WP_Post ) {
			$user_id = (int) $id_or_email->post_author;
		} elseif ( $id_or_email instanceof WP_Comment ) {
			$user_id = (int) $id_or_email->user_id;
		}
		if ( ! $user_id ) {
			return $args;
		}
		$photo = (int) get_user_meta( $user_id, '_lkbp_photo', true );
		if ( $photo ) {
			$size = isset( $args['size'] ) ? (int) $args['size'] : 96;
			$src  = wp_get_attachment_image_src( $photo, $size > 150 ? 'medium' : 'thumbnail' );
			if ( $src ) {
				$args['url'] = $src[0];
			}
		}
		return $args;
	}

	// ---------------------------------------------------------------------------------------------
	// The site.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Is this a front-end request where bylines should list every author?
	 *
	 * @return bool
	 */
	private static function front() {
		return ! is_admin() && ! is_feed() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	/**
	 * "Anna, Ben and Chris" for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string Plain text.
	 */
	public static function names( $post_id ) {
		$names = array();
		foreach ( self::all_authors( $post_id ) as $id ) {
			$u = get_userdata( $id );
			if ( $u ) {
				$names[] = $u->display_name;
			}
		}
		return wp_sprintf( '%l', $names );
	}

	/**
	 * Post whose author bio template is being printed (its the_author() means the main author only).
	 *
	 * @var int
	 */
	private static $bio_post = 0;

	/**
	 * Themes print an author bio with get_template_part( '…author-bio' ): stop listing every author there.
	 *
	 * @param string $slug Template slug.
	 */
	public static function template_part( $slug ) {
		if ( false !== strpos( (string) $slug, 'author' ) ) {
			self::$bio_post = (int) get_the_ID();
		}
	}

	/**
	 * Bylines (classic themes): the_author() lists every author.
	 *
	 * @param string $name Main author's name.
	 * @return string
	 */
	public static function byline( $name ) {
		$post = get_post();
		if ( ! $post || ! self::front() || ! in_array( $post->post_type, LKBP_Statuses::post_types(), true ) ) {
			return $name;
		}
		if ( ! self::coauthors( $post->ID ) || self::$bio_post === (int) $post->ID ) {
			return $name;
		}
		// Only when the name asked for is this post's main author (not an author archive title, for example).
		if ( get_the_author_meta( 'display_name', $post->post_author ) !== $name ) {
			return $name;
		}
		return self::names( $post->ID );
	}

	/**
	 * Linked names of every author of a post.
	 *
	 * @param int  $post_id Post ID.
	 * @param bool $links   Link to author pages.
	 * @return string HTML.
	 */
	public static function linked_names( $post_id, $links = true ) {
		$parts = array();
		foreach ( self::all_authors( $post_id ) as $id ) {
			$u = get_userdata( $id );
			if ( ! $u ) {
				continue;
			}
			$parts[] = $links ? '<a href="' . esc_url( get_author_posts_url( $id ) ) . '" rel="author">' . esc_html( $u->display_name ) . '</a>' : esc_html( $u->display_name );
		}
		return wp_sprintf( '%l', $parts );
	}

	/**
	 * Block themes: the Post Author Name block shows every author.
	 *
	 * @param string   $html  Block HTML.
	 * @param array    $block Block.
	 * @param WP_Block $inst  Instance.
	 * @return string
	 */
	public static function block_author_name( $html, $block, $inst ) {
		$post_id = isset( $inst->context['postId'] ) ? (int) $inst->context['postId'] : get_the_ID();
		if ( ! $post_id || ! self::coauthors( $post_id ) || '' === $html ) {
			return $html;
		}
		$links = ! empty( $block['attrs']['isLink'] );
		$names = self::linked_names( $post_id, $links );
		// Replace the inner content of the wrapper.
		return preg_replace( '#^(<[^>]+>).*(</[a-z0-9]+>)\s*$#s', '$1' . str_replace( '$', '\$', $names ) . '$2', trim( $html ) );
	}

	/**
	 * Block themes: the Post Author block adds "with …" for co-authors.
	 *
	 * @param string   $html  Block HTML.
	 * @param array    $block Block.
	 * @param WP_Block $inst  Instance.
	 * @return string
	 */
	public static function block_author( $html, $block, $inst ) {
		$post_id = isset( $inst->context['postId'] ) ? (int) $inst->context['postId'] : get_the_ID();
		if ( ! $post_id || '' === $html ) {
			return $html;
		}
		$co = self::coauthors( $post_id );
		if ( ! $co ) {
			return $html;
		}
		$parts = array();
		foreach ( $co as $id ) {
			$u = get_userdata( $id );
			if ( $u ) {
				$parts[] = '<a href="' . esc_url( get_author_posts_url( $id ) ) . '">' . esc_html( $u->display_name ) . '</a>';
			}
		}
		/* translators: %s: names of co-authors. */
		$with = '<p class="wp-block-post-author__coauthors lkbp-byline-sep">' . sprintf( esc_html__( 'with %s', 'lekhana-blogger-pro' ), wp_sprintf( '%l', $parts ) ) . '</p>';
		$pos  = strrpos( $html, '</div>' );
		if ( false === $pos ) {
			return $html . $with;
		}
		// Inside the content column of the block (its last inner </div>).
		$inner = strrpos( substr( $html, 0, $pos ), '</div>' );
		$at    = false !== $inner ? $inner : $pos;
		return substr( $html, 0, $at ) . $with . substr( $html, $at );
	}

	/**
	 * Author archives include posts where the person is a co-author.
	 *
	 * @param string   $where WHERE.
	 * @param WP_Query $q     Query.
	 * @return string
	 */
	public static function archive_where( $where, $q ) {
		global $wpdb;
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_author() ) {
			return $where;
		}
		$posts = preg_quote( $wpdb->posts, '/' );
		$sub   = static function ( $id ) use ( $wpdb ) {
			$id = (int) $id;
			return $wpdb->prepare( " AND ({$wpdb->posts}.post_author = %d OR {$wpdb->posts}.ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s ))", $id, self::LOOKUP, (string) $id );
		};
		$where = preg_replace_callback(
			'/ AND \(\s*' . $posts . '\.post_author = (\d+)\s*\)/',
			static function ( $m ) use ( $sub ) {
				return $sub( $m[1] );
			},
			$where,
			1,
			$count
		);
		if ( ! $count ) {
			$where = preg_replace_callback(
				'/ AND ' . $posts . '\.post_author IN \((\d+)\)/',
				static function ( $m ) use ( $sub ) {
					return $sub( $m[1] );
				},
				$where,
				1
			);
		}
		return $where;
	}

	/**
	 * Author profile box HTML.
	 *
	 * @param int  $user_id User ID.
	 * @param bool $heading Name as a heading with a link.
	 * @return string
	 */
	public static function profile_html( $user_id, $heading = true ) {
		$p = self::profile( $user_id );
		if ( '' === $p['name'] ) {
			return '';
		}
		wp_enqueue_style( 'lkbp-editorial-front', LKBP_URL . 'assets/css/editorial-front.css', array(), lkbp_asset_version( 'assets/css/editorial-front.css' ) );
		$img    = get_avatar( $user_id, 144, '', $p['name'], array( 'class' => 'lkbp-author-box__photo' ) );
		$social = '';
		if ( $p['social'] ) {
			$nets   = self::networks();
			$social = '<ul class="lkbp-social">';
			foreach ( $p['social'] as $k => $url ) {
				$social .= '<li><a href="' . esc_url( $url ) . '" rel="me noopener" target="_blank">' . esc_html( $nets[ $k ] ) . '</a></li>';
			}
			$social .= '</ul>';
		}
		$name = $heading ? '<p class="lkbp-author-box__name"><a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a></p>' : '<p class="lkbp-author-box__name">' . esc_html( $p['name'] ) . '</p>';
		$html = '<div class="lkbp-author-box">' . $img . '<div class="lkbp-author-box__text">' . $name .
			( '' !== $p['job'] ? '<p class="lkbp-author-box__job">' . esc_html( $p['job'] ) . '</p>' : '' ) .
			( '' !== $p['bio'] ? '<div class="lkbp-author-box__bio">' . wpautop( wp_kses_post( $p['bio'] ) ) . '</div>' : '' ) .
			$social . '</div></div>';
		/**
		 * Author profile box.
		 *
		 * @param string $html    HTML.
		 * @param int    $user_id User.
		 */
		return apply_filters( 'lkbp_author_box', $html, $user_id );
	}

	/**
	 * Article parts: the author bio lists every author with photo, job title, bio and links.
	 *
	 * @param array $parts name => callback( $post, $design ).
	 * @return array
	 */
	public static function article_parts( $parts ) {
		$parts['author_bio'] = static function ( $post ) {
			$post = get_post( $post );
			if ( ! $post ) {
				return '';
			}
			$html = '';
			foreach ( self::all_authors( $post->ID ) as $id ) {
				$html .= self::profile_html( $id );
			}
			return '' === $html ? '' : '<section class="lekhana-part lekhana-part-author_bio lkbp-authors">' . $html . '</section>';
		};
		$parts['authors'] = static function ( $post ) {
			$post = get_post( $post );
			return $post ? '<span class="lkbp-byline">' . self::linked_names( $post->ID ) . '</span>' : '';
		};
		return $parts;
	}

	/**
	 * Author archive header: photo, job title, bio and social links.
	 *
	 * @param string $desc Description.
	 * @return string
	 */
	public static function archive_header( $desc ) {
		if ( ! is_author() || is_admin() ) {
			return $desc;
		}
		$user = get_queried_object();
		if ( ! $user instanceof WP_User ) {
			return $desc;
		}
		$p = self::profile( $user->ID );
		if ( '' === $p['job'] && ! $p['social'] && ! $p['photo'] && '' === $p['bio'] ) {
			return $desc;
		}
		return self::profile_html( $user->ID, false );
	}

	// ---------------------------------------------------------------------------------------------
	// Authors screen.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Authors', 'lekhana-blogger-pro' ), __( 'Authors', 'lekhana-blogger-pro' ), '', array( __CLASS__, 'page' ), 26 );
	}

	/**
	 * Scripts for the editor box and the screen.
	 *
	 * @param string $hook Hook.
	 */
	public static function assets( $hook ) {
		$editor  = in_array( $hook, array( 'post.php', 'post-new.php' ), true );
		$screen  = class_exists( 'Lekhana_Admin' ) && Lekhana_Admin::is_screen( self::SLUG );
		$manager = class_exists( 'Lekhana_Admin' ) && Lekhana_Admin::is_screen( array( 'lekhana-posts' ) );
		if ( ! $editor && ! $screen && ! $manager ) {
			return;
		}
		if ( $screen ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'lkbp-editorial', LKBP_URL . 'assets/css/editorial.css', array(), lkbp_asset_version( 'assets/css/editorial.css' ) );
		wp_enqueue_script( 'lkbp-editorial-admin', LKBP_URL . 'assets/js/editorial-admin.js', array( 'wp-i18n' ), lkbp_asset_version( 'assets/js/editorial-admin.js' ), true );
		wp_set_script_translations( 'lkbp-editorial-admin', 'lekhana-blogger-pro' );
		wp_localize_script(
			'lkbp-editorial-admin',
			'lkbpEd',
			array(
				'rest'     => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'networks' => self::networks(),
			)
		);
	}

	/**
	 * Numbers per author.
	 *
	 * @return array user ID => stats
	 */
	public static function stats() {
		global $wpdb;
		$types  = LKBP_Statuses::post_types();
		$in     = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$drafts = array_merge( array( 'draft', 'pending' ), array_keys( LKBP_Statuses::custom() ) );
		$din    = implode( ',', array_fill( 0, count( $drafts ), '%s' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Grouped counts for one screen; placeholders are built above.
		$pub   = $wpdb->get_results( $wpdb->prepare( "SELECT post_author AS u, COUNT(*) AS n, MAX(post_date) AS last FROM {$wpdb->posts} WHERE post_type IN ($in) AND post_status = 'publish' GROUP BY post_author", $types ), OBJECT_K );
		$dra   = $wpdb->get_results( $wpdb->prepare( "SELECT post_author AS u, COUNT(*) AS n FROM {$wpdb->posts} WHERE post_type IN ($in) AND post_status IN ($din) GROUP BY post_author", array_merge( $types, $drafts ) ), OBJECT_K );
		$co    = $wpdb->get_results( $wpdb->prepare( "SELECT pm.meta_value AS u, COUNT(*) AS n FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish' AND p.post_type IN ($in) GROUP BY pm.meta_value", array_merge( array( self::LOOKUP ), $types ) ), OBJECT_K );
		$fresh = $wpdb->get_results( $wpdb->prepare( "SELECT p.post_author AS u, AVG(CAST(pm.meta_value AS UNSIGNED)) AS a, COUNT(*) AS n FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_lekhana_fresh' AND p.post_status = 'publish' AND p.post_type IN ($in) GROUP BY p.post_author", $types ), OBJECT_K );
		// phpcs:enable
		$out = array();
		foreach ( get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'number'     => 500,
				'orderby'    => 'display_name',
			)
		) as $u ) {
			$id         = (int) $u->ID;
			$out[ $id ] = array(
				'user'      => $u,
				'published' => isset( $pub[ $id ] ) ? (int) $pub[ $id ]->n : 0,
				'last'      => isset( $pub[ $id ] ) ? $pub[ $id ]->last : '',
				'drafts'    => isset( $dra[ $id ] ) ? (int) $dra[ $id ]->n : 0,
				'coauthor'  => isset( $co[ (string) $id ] ) ? (int) $co[ (string) $id ]->n : 0,
				'fresh'     => isset( $fresh[ $id ] ) ? (int) round( $fresh[ $id ]->a ) : null,
			);
		}
		return $out;
	}

	/**
	 * The screen: tabs Authors and Assign.
	 */
	public static function page() {
		$tab = isset( $_GET['tab'] ) && 'assign' === $_GET['tab'] ? 'assign' : 'authors'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a tab.
		?>
		<div class="wrap lekhana-wrap lkbp-authors-wrap">
			<?php Lekhana_Admin::header( __( 'Authors', 'lekhana-blogger-pro' ), __( 'Who writes what, author profiles, and co-authors for many posts at once.', 'lekhana-blogger-pro' ) ); ?>
			<nav class="lekhana-tabs">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ); ?>" class="<?php echo 'authors' === $tab ? 'is-active' : ''; ?>"><?php esc_html_e( 'Authors', 'lekhana-blogger-pro' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&tab=assign' ) ); ?>" class="<?php echo 'assign' === $tab ? 'is-active' : ''; ?>"><?php esc_html_e( 'Assign authors', 'lekhana-blogger-pro' ); ?></a>
			</nav>
			<?php
			if ( 'assign' === $tab ) {
				self::assign_tab();
			} else {
				self::authors_tab();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Authors table.
	 */
	private static function authors_tab() {
		$stats = self::stats();
		uasort(
			$stats,
			static function ( $a, $b ) {
				return ( $b['published'] + $b['coauthor'] ) <=> ( $a['published'] + $a['coauthor'] );
			}
		);
		$base = admin_url( class_exists( 'Lekhana_Manager' ) ? 'admin.php?page=lekhana-posts' : 'edit.php' );
		?>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table lkbp-authors-table">
				<thead><tr>
					<th><?php esc_html_e( 'Author', 'lekhana-blogger-pro' ); ?></th>
					<th><?php esc_html_e( 'Published', 'lekhana-blogger-pro' ); ?></th>
					<th><?php esc_html_e( 'Co-authored', 'lekhana-blogger-pro' ); ?></th>
					<th><?php esc_html_e( 'Drafts', 'lekhana-blogger-pro' ); ?></th>
					<th><?php esc_html_e( 'Last post', 'lekhana-blogger-pro' ); ?></th>
					<th><?php esc_html_e( 'Average freshness', 'lekhana-blogger-pro' ); ?></th>
					<th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'lekhana-blogger-pro' ); ?></span></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $stats as $id => $s ) : ?>
					<?php
					$u   = $s['user'];
					$job = (string) get_user_meta( $id, '_lkbp_job', true );
					$f   = $s['fresh'];
					$fc  = null === $f ? '' : ( $f >= 75 ? '#12b76a' : ( $f >= 50 ? '#f79009' : '#f04438' ) );
					?>
					<tr data-user="<?php echo esc_attr( $id ); ?>">
						<td>
							<div class="lekhana-row">
								<?php echo get_avatar( $id, 36, '', '', array( 'style' => 'border-radius:50%' ) ); ?>
								<div><strong><?php echo esc_html( $u->display_name ); ?></strong><br /><span class="lekhana-muted lkbp-job"><?php echo esc_html( '' !== $job ? $job : $u->user_login ); ?></span></div>
							</div>
						</td>
						<td><a href="<?php echo esc_url( add_query_arg( array( 'author' => $id, 'post_status' => 'publish' ), $base ) ); ?>"><?php echo esc_html( number_format_i18n( $s['published'] ) ); ?></a></td>
						<td><?php echo esc_html( number_format_i18n( $s['coauthor'] ) ); ?></td>
						<td><a href="<?php echo esc_url( add_query_arg( array( 'author' => $id, 'post_status' => 'draft' ), $base ) ); ?>"><?php echo esc_html( number_format_i18n( $s['drafts'] ) ); ?></a></td>
						<td><?php echo $s['last'] ? esc_html( mysql2date( get_option( 'date_format' ), $s['last'] ) ) : '<span class="lekhana-muted">–</span>'; ?></td>
						<td><?php echo null === $f ? '<span class="lekhana-muted">–</span>' : '<span class="lekhana-score" style="--v:' . (int) $f . ';--c:' . esc_attr( $fc ) . '"><span>' . (int) $f . '</span></span>'; ?></td>
						<td class="lekhana-row">
							<button type="button" class="button lkbp-edit-profile" data-user="<?php echo esc_attr( $id ); ?>" <?php disabled( ! current_user_can( 'edit_user', $id ) ); ?>><?php esc_html_e( 'Edit profile', 'lekhana-blogger-pro' ); ?></button>
							<a class="button-link" href="<?php echo esc_url( get_author_posts_url( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Author page', 'lekhana-blogger-pro' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="lekhana-modal" id="lkbp-profile-modal" aria-hidden="true">
			<form class="lekhana-modal__box">
				<div class="lekhana-modal__head"><h2><?php esc_html_e( 'Author profile', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
				<div class="lekhana-modal__body">
					<div class="lekhana-row" style="margin-bottom:12px">
						<img class="lkbp-pf-photo" src="" alt="" width="72" height="72" style="border-radius:50%;object-fit:cover" />
						<div><button type="button" class="button lkbp-pf-pick"><?php esc_html_e( 'Choose photo', 'lekhana-blogger-pro' ); ?></button> <button type="button" class="button-link lkbp-pf-clear"><?php esc_html_e( 'Use Gravatar', 'lekhana-blogger-pro' ); ?></button>
						<input type="hidden" name="photo" /></div>
					</div>
					<p><label class="lekhana-label" for="lkbp-pf-job"><?php esc_html_e( 'Job title', 'lekhana-blogger-pro' ); ?></label><br /><input type="text" id="lkbp-pf-job" name="job" class="widefat" /></p>
					<p><label class="lekhana-label" for="lkbp-pf-bio"><?php esc_html_e( 'Bio', 'lekhana-blogger-pro' ); ?></label><br /><textarea id="lkbp-pf-bio" name="bio" rows="4" class="widefat"></textarea></p>
					<h3><?php esc_html_e( 'Social links', 'lekhana-blogger-pro' ); ?></h3>
					<div class="lkbp-pf-social lekhana-grid lekhana-grid--2"></div>
				</div>
				<div class="lekhana-modal__foot"><button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blogger-pro' ); ?></button><button type="submit" class="button button-primary"><?php esc_html_e( 'Save profile', 'lekhana-blogger-pro' ); ?></button></div>
			</form>
		</div>
		<?php
	}

	/**
	 * Bulk assignment tab: pick posts, then add/remove a co-author or change the main author.
	 */
	private static function assign_tab() {
		$data = LKBP_Calendar::shared_data();
		?>
		<div class="lekhana-card lkbp-assign" data-ready="0">
			<div class="lekhana-toolbar">
				<label class="screen-reader-text" for="lkbp-as-search"><?php esc_html_e( 'Search', 'lekhana-blogger-pro' ); ?></label>
				<input type="search" id="lkbp-as-search" data-f="search" placeholder="<?php esc_attr_e( 'Search titles…', 'lekhana-blogger-pro' ); ?>" />
				<?php LKBP_Calendar::filters( $data, true ); ?>
			</div>
			<div class="lekhana-toolbar lkbp-assign-actions">
				<label class="screen-reader-text" for="lkbp-as-action"><?php esc_html_e( 'Change', 'lekhana-blogger-pro' ); ?></label>
				<select id="lkbp-as-action">
					<option value="add"><?php esc_html_e( 'Add co-author', 'lekhana-blogger-pro' ); ?></option>
					<option value="remove"><?php esc_html_e( 'Remove co-author', 'lekhana-blogger-pro' ); ?></option>
					<option value="set"><?php esc_html_e( 'Replace co-authors with', 'lekhana-blogger-pro' ); ?></option>
					<option value="clear"><?php esc_html_e( 'Remove all co-authors', 'lekhana-blogger-pro' ); ?></option>
					<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
						<option value="main"><?php esc_html_e( 'Make main author', 'lekhana-blogger-pro' ); ?></option>
					<?php endif; ?>
				</select>
				<label class="screen-reader-text" for="lkbp-as-user"><?php esc_html_e( 'Person', 'lekhana-blogger-pro' ); ?></label>
				<select id="lkbp-as-user">
					<?php foreach ( $data['authors'] as $a ) : ?>
						<option value="<?php echo esc_attr( $a['id'] ); ?>"><?php echo esc_html( $a['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="button button-primary lkbp-as-apply" disabled><?php esc_html_e( 'Apply to selected', 'lekhana-blogger-pro' ); ?></button>
				<label><input type="checkbox" class="lkbp-as-all-matching" /> <?php esc_html_e( 'All posts matching the filters', 'lekhana-blogger-pro' ); ?> (<span class="lkbp-as-total">0</span>)</label>
			</div>
			<div class="lkbp-as-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><p class="lekhana-muted lkbp-as-progress-text"></p></div>
			<table class="lekhana-table">
				<thead><tr><th style="width:28px"><input type="checkbox" class="lkbp-as-check-all" aria-label="<?php esc_attr_e( 'Select all on this page', 'lekhana-blogger-pro' ); ?>" /></th><th><?php esc_html_e( 'Title', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Author', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Co-authors', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Status', 'lekhana-blogger-pro' ); ?></th></tr></thead>
				<tbody class="lkbp-as-rows"><tr><td colspan="5"><span class="lekhana-spinner"></span></td></tr></tbody>
			</table>
			<p class="lekhana-row lkbp-as-pager"><button type="button" class="button" data-page="prev">&lsaquo;</button><span class="lkbp-as-page"></span><button type="button" class="button" data-page="next">&rsaquo;</button></p>
		</div>
		<?php
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		register_rest_route(
			'lkbp/v1',
			'/authors/users',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_users' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/authors/profile/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_profile' ),
					'permission_callback' => static function ( $req ) {
						return current_user_can( 'edit_user', (int) $req['id'] );
					},
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_save_profile' ),
					'permission_callback' => static function ( $req ) {
						return current_user_can( 'edit_user', (int) $req['id'] );
					},
				),
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/authors/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_posts' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
		register_rest_route(
			'lkbp/v1',
			'/authors/assign',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_assign' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * GET /authors/users?search=.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_users( $req ) {
		$search = trim( sanitize_text_field( (string) $req->get_param( 'search' ) ) );
		$args   = array(
			'capability' => array( 'edit_posts' ),
			'number'     => 12,
			'orderby'    => 'display_name',
		);
		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_nicename', 'display_name', 'user_email' );
		}
		$out = array();
		foreach ( get_users( $args ) as $u ) {
			$out[] = array(
				'id'     => (int) $u->ID,
				'name'   => $u->display_name,
				'avatar' => get_avatar_url( $u->ID, array( 'size' => 40 ) ),
			);
		}
		return array( 'users' => $out );
	}

	/**
	 * GET /authors/profile/{id}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_profile( $req ) {
		return array( 'profile' => self::profile( (int) $req['id'] ) );
	}

	/**
	 * POST /authors/profile/{id}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_save_profile( $req ) {
		$id = (int) $req['id'];
		$in = array();
		foreach ( array( 'job', 'photo' ) as $k ) {
			if ( null !== $req->get_param( $k ) ) {
				$in[ $k ] = sanitize_text_field( (string) $req->get_param( $k ) );
			}
		}
		if ( null !== $req->get_param( 'bio' ) ) {
			$in['bio'] = wp_kses_post( (string) $req->get_param( 'bio' ) );
		}
		if ( is_array( $req->get_param( 'social' ) ) ) {
			$in['social'] = array_map( 'sanitize_text_field', array_map( 'strval', $req->get_param( 'social' ) ) );
		}
		self::save_profile( $id, $in );
		return array( 'profile' => self::profile( $id ) );
	}

	/**
	 * GET /authors/posts – posts for the assign tab (page of 30, or only IDs with ids_only=1).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array
	 */
	public static function rest_posts( $req ) {
		$args                   = LKBP_Calendar::query_args( $req );
		$args['posts_per_page'] = $req->get_param( 'ids_only' ) ? 5000 : 30;
		$args['paged']          = max( 1, absint( $req->get_param( 'page' ) ) );
		$args['no_found_rows']  = false;
		$args['orderby']        = 'date';
		$args['order']          = 'DESC';
		if ( $req->get_param( 'ids_only' ) ) {
			$args['fields'] = 'ids';
			$q              = new WP_Query( $args );
			return array( 'ids' => array_map( 'intval', $q->posts ) );
		}
		$q    = new WP_Query( $args );
		$rows = array();
		foreach ( $q->posts as $p ) {
			$co = array();
			foreach ( self::coauthors( $p->ID ) as $uid ) {
				$u = get_userdata( $uid );
				if ( $u ) {
					$co[] = $u->display_name;
				}
			}
			$rows[] = array(
				'id'        => (int) $p->ID,
				'title'     => '' === $p->post_title ? __( '(no title)', 'lekhana-blogger-pro' ) : html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
				'author'    => get_the_author_meta( 'display_name', $p->post_author ),
				'coauthors' => $co,
				'status'    => LKBP_Statuses::label( $p->post_status ),
				'color'     => LKBP_Statuses::color( $p->post_status ),
				'canEdit'   => current_user_can( 'edit_post', $p->ID ),
			);
		}
		return array(
			'posts' => $rows,
			'total' => (int) $q->found_posts,
			'pages' => (int) $q->max_num_pages,
		);
	}

	/**
	 * POST /authors/assign { ids, action, user } – one batch (the browser sends batches of 25).
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_assign( $req ) {
		$ids    = array_slice( array_map( 'absint', (array) $req->get_param( 'ids' ) ), 0, 100 );
		$action = sanitize_key( (string) $req->get_param( 'action' ) );
		$user   = absint( $req->get_param( 'user' ) );
		if ( ! in_array( $action, array( 'add', 'remove', 'set', 'clear', 'main' ), true ) ) {
			return new WP_Error( 'lkbp_action', __( 'Unknown change.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		if ( 'clear' !== $action && ( ! $user || ! user_can( $user, 'edit_posts' ) ) ) {
			return new WP_Error( 'lkbp_user', __( 'Please choose a person who can write posts.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		return array( 'changed' => self::apply( $ids, $action, $user ) );
	}
}
