<?php
/**
 * Snapshots: a saved state of a post (text, SEO, featured image, terms, internal links, layout and
 * design) taken on every publish/update (at most one per editing session) and when its layout changes.
 * The "Compare versions" screen shows what changed between two snapshots (or a snapshot and now)
 * and restores any part of a snapshot.
 *
 * Table: {prefix}lkbp_snapshots (id, post_id, created UTC, user_id, kind content|design|auto, data JSON).
 * API:   LKBP_Snapshots::take( $post_id, $kind ), ::data_for( $post ), ::get( $id ), ::for_post( $post_id ),
 *        ::previous( $post_id, $before_id ), ::restore( $post_id, $data, $parts ), ::seo( $meta ).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Snapshots.
 */
class LKBP_Snapshots {

	const SLUG     = 'lekhana-versions';
	const THROTTLE = 600; // Edits by the same person within 10 minutes update one snapshot.
	const KEEP     = 60;  // Snapshots kept per post.

	/**
	 * Posts whose layout changed during this request.
	 *
	 * @var array
	 */
	private static $layout_changed = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_after_insert_post', array( __CLASS__, 'on_save' ), 20, 4 );
		add_action( 'added_post_meta', array( __CLASS__, 'on_meta' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'on_meta' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'on_meta_deleted' ), 10, 3 );
		add_action( 'shutdown', array( __CLASS__, 'flush_layouts' ) );
		add_action( 'deleted_post', array( __CLASS__, 'on_delete' ) );
		add_action( 'lkbp_daily', array( __CLASS__, 'prune' ) );
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_lkbp_restore_snapshot', array( __CLASS__, 'handle_restore' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_filter( 'lekhana_messages', array( __CLASS__, 'messages' ) );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	private static function table() {
		return LKBP_Install::table( 'snapshots' );
	}

	/**
	 * SEO meta keys we know: key => [plugin, field].
	 *
	 * @return array
	 */
	public static function seo_keys() {
		return apply_filters(
			'lkbp_seo_keys',
			array(
				'_yoast_wpseo_title'      => array( 'Yoast SEO', 'title' ),
				'_yoast_wpseo_metadesc'   => array( 'Yoast SEO', 'description' ),
				'_yoast_wpseo_focuskw'    => array( 'Yoast SEO', 'keyword' ),
				'rank_math_title'         => array( 'Rank Math', 'title' ),
				'rank_math_description'   => array( 'Rank Math', 'description' ),
				'rank_math_focus_keyword' => array( 'Rank Math', 'keyword' ),
				'_seopress_titles_title'  => array( 'SEOPress', 'title' ),
				'_seopress_titles_desc'   => array( 'SEOPress', 'description' ),
				'_aioseo_title'           => array( 'All in One SEO', 'title' ),
				'_aioseo_description'     => array( 'All in One SEO', 'description' ),
			)
		);
	}

	/**
	 * Meta kept in a snapshot: SEO, Lekhana keys, featured image and the post's own custom fields.
	 *
	 * @param int $post_id Post ID.
	 * @return array key => value
	 */
	public static function meta_for( $post_id ) {
		$all  = get_post_meta( $post_id );
		$keep = array_merge(
			array_keys( self::seo_keys() ),
			array( '_thumbnail_id', '_lekhana_layout', '_lekhana_fact_checked', '_lekhana_expire', '_lkbp_coauthors', '_lkbp_series_order', '_lkbp_due' )
		);
		$keep = (array) apply_filters( 'lkbp_snapshot_meta_keys', $keep, $post_id );
		$out  = array();
		foreach ( (array) $all as $key => $values ) {
			if ( in_array( $key, $keep, true ) || ( '_' !== substr( $key, 0, 1 ) && ! is_protected_meta( $key, 'post' ) ) ) {
				$out[ $key ] = maybe_unserialize( count( $values ) === 1 ? $values[0] : $values );
			}
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Internal links in a text.
	 *
	 * @param string $html HTML.
	 * @return string[] URLs.
	 */
	public static function internal_links( $html ) {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$out  = array();
		if ( preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', (string) $html, $m ) ) {
			foreach ( $m[1] as $url ) {
				$url = html_entity_decode( $url, ENT_QUOTES, 'UTF-8' );
				$h   = wp_parse_url( $url, PHP_URL_HOST );
				if ( ( ! $h && 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) || ( $h && strtolower( $h ) === strtolower( (string) $host ) ) ) {
					$out[] = $url;
				}
			}
		}
		$out = array_values( array_unique( $out ) );
		sort( $out );
		return $out;
	}

	/**
	 * Everything a snapshot keeps about a post.
	 *
	 * @param WP_Post|int $post Post.
	 * @return array
	 */
	public static function data_for( $post ) {
		$post  = get_post( $post );
		$terms = array();
		foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
			if ( 'post_format' === $tax ) {
				continue;
			}
			$list = get_the_terms( $post->ID, $tax );
			if ( is_array( $list ) ) {
				$terms[ $tax ] = array();
				foreach ( $list as $t ) {
					$terms[ $tax ][] = array(
						'id'   => (int) $t->term_id,
						'name' => $t->name,
					);
				}
			}
		}
		$meta   = self::meta_for( $post->ID );
		$thumb  = isset( $meta['_thumbnail_id'] ) ? (int) $meta['_thumbnail_id'] : 0;
		$layout = class_exists( 'Lekhana_Layouts' ) ? Lekhana_Layouts::for_post( $post ) : '';
		$design = array();
		if ( class_exists( 'Lekhana_Design' ) && $layout && 'theme' !== $layout ) {
			$design = Lekhana_Design::resolve( 'single', $layout, array( 'post' => $post ) );
		}
		$data = array(
			'title'       => $post->post_title,
			'content'     => $post->post_content,
			'excerpt'     => $post->post_excerpt,
			'status'      => $post->post_status,
			'slug'        => $post->post_name,
			'date'        => $post->post_date,
			'author'      => (int) $post->post_author,
			'format'      => (string) get_post_format( $post ),
			'meta'        => $meta,
			'thumb'       => array(
				'id'  => $thumb,
				'url' => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'medium' ) : '',
			),
			'terms'       => $terms,
			'layout'      => $layout,
			'layout_meta' => (string) get_post_meta( $post->ID, '_lekhana_layout', true ),
			'design'      => $design,
			'links'       => self::internal_links( $post->post_content ),
		);
		/**
		 * Data saved in a snapshot.
		 *
		 * @param array   $data Data.
		 * @param WP_Post $post Post.
		 */
		return apply_filters( 'lkbp_snapshot_data', $data, $post );
	}

	/**
	 * Take a snapshot.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $kind    content, design or auto.
	 * @param bool   $force   Always add a new row (no throttling, even when nothing changed).
	 * @return int Snapshot ID (0 when nothing changed).
	 */
	public static function take( $post_id, $kind = 'content', $force = false ) {
		global $wpdb;
		$post = get_post( $post_id );
		if ( ! $post || 'revision' === $post->post_type || ! in_array( $post->post_type, LKBP_Statuses::post_types(), true ) ) {
			return 0;
		}
		$data = self::data_for( $post );
		$json = wp_json_encode( $data );
		$last = self::latest( $post_id );
		$user = get_current_user_id();
		if ( ! $force && $last ) {
			if ( self::fingerprint( $last['data'] ) === self::fingerprint( $data ) ) {
				return 0;
			}
			$recent = time() - strtotime( $last['created'] . ' UTC' ) < self::THROTTLE;
			if ( $recent && (int) $last['user_id'] === $user && $last['kind'] === $kind && 'auto' !== $kind && ! self::big_loss( $last['data'], $data ) ) {
				// Same editing session: keep one snapshot with the newest state (but never overwrite
				// the state before a big loss, so Recovery can bring it back).
				$wpdb->update( self::table(), array( 'data' => $json, 'created' => current_time( 'mysql', true ) ), array( 'id' => (int) $last['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
				return (int) $last['id'];
			}
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			self::table(),
			array(
				'post_id' => $post_id,
				'created' => current_time( 'mysql', true ),
				'user_id' => $user,
				'kind'    => in_array( $kind, array( 'content', 'design', 'auto' ), true ) ? $kind : 'content',
				'data'    => $json,
			),
			array( '%d', '%s', '%d', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Did the post lose most of its text or its featured image?
	 *
	 * @param array $old Older data.
	 * @param array $new Newer data.
	 * @return bool
	 */
	private static function big_loss( $old, $new ) {
		$count = static function ( $html ) {
			$text = trim( wp_strip_all_tags( (string) $html ) );
			return '' === $text ? 0 : count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
		};
		$before = $count( isset( $old['content'] ) ? $old['content'] : '' );
		$after  = $count( isset( $new['content'] ) ? $new['content'] : '' );
		if ( $before >= 20 && $after < $before / 2 ) {
			return true;
		}
		return ! empty( $old['thumb']['id'] ) && empty( $new['thumb']['id'] );
	}

	/**
	 * What counts as "changed" (the status and date alone don't).
	 *
	 * @param array $d Data.
	 * @return string
	 */
	private static function fingerprint( $d ) {
		unset( $d['status'], $d['date'], $d['thumb']['url'] );
		return md5( wp_json_encode( $d ) );
	}

	/**
	 * One snapshot.
	 *
	 * @param int $id ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own table.
		if ( ! $row ) {
			return null;
		}
		$row['data'] = json_decode( $row['data'], true );
		return $row;
	}

	/**
	 * Newest snapshot of a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	public static function latest( $post_id ) {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE post_id = %d ORDER BY created DESC, id DESC LIMIT 1', $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own table.
		return $id ? self::get( (int) $id ) : null;
	}

	/**
	 * The snapshot before another one.
	 *
	 * @param int $post_id   Post ID.
	 * @param int $before_id Snapshot ID.
	 * @return array|null
	 */
	public static function previous( $post_id, $before_id ) {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE post_id = %d AND id < %d ORDER BY id DESC LIMIT 1', $post_id, $before_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own table.
		return $id ? self::get( (int) $id ) : null;
	}

	/**
	 * Snapshots of a post (without data), newest first.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function for_post( $post_id ) {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, post_id, created, user_id, kind, LENGTH(data) AS size FROM ' . self::table() . ' WHERE post_id = %d ORDER BY id DESC LIMIT 200', $post_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own table.
	}

	/**
	 * After a post is saved (meta and terms included): snapshot published posts.
	 *
	 * @param int          $post_id Post ID.
	 * @param WP_Post      $post    Post.
	 * @param bool         $update  Update.
	 * @param WP_Post|null $before  Post before.
	 */
	public static function on_save( $post_id, $post, $update, $before ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! in_array( $post->post_type, LKBP_Statuses::post_types(), true ) ) {
			return;
		}
		if ( 'publish' === $post->post_status || ( $before && 'publish' === $before->post_status ) ) {
			self::take( $post_id, 'content' );
		}
	}

	/**
	 * Layout of a post changed.
	 *
	 * @param int    $meta_id Meta ID.
	 * @param int    $post_id Post ID.
	 * @param string $key     Key.
	 */
	public static function on_meta( $meta_id, $post_id, $key ) {
		if ( '_lekhana_layout' === $key ) {
			self::$layout_changed[ (int) $post_id ] = true;
		}
	}

	/**
	 * Layout removed (back to the default).
	 *
	 * @param array  $ids     Meta IDs.
	 * @param int    $post_id Post ID.
	 * @param string $key     Key.
	 */
	public static function on_meta_deleted( $ids, $post_id, $key ) {
		self::on_meta( 0, $post_id, $key );
	}

	/**
	 * Snapshot posts whose layout changed, once the request is done.
	 */
	public static function flush_layouts() {
		foreach ( array_keys( self::$layout_changed ) as $post_id ) {
			$p = get_post( $post_id );
			if ( $p && ! in_array( $p->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) ) {
				self::take( $post_id, 'design' );
			}
		}
		self::$layout_changed = array();
	}

	/**
	 * Remove snapshots of deleted posts.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_delete( $post_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'post_id' => (int) $post_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Keep the newest snapshots of each post.
	 */
	public static function prune() {
		global $wpdb;
		$t = self::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$posts = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$t} GROUP BY post_id HAVING COUNT(*) > %d LIMIT 500", self::KEEP ) );
		foreach ( $posts as $post_id ) {
			$cut = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE post_id = %d ORDER BY id DESC LIMIT 1 OFFSET %d", $post_id, self::KEEP - 1 ) );
			if ( $cut ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE post_id = %d AND id < %d", $post_id, $cut ) );
			}
		}
		// phpcs:enable
	}

	/**
	 * SEO title and description from snapshot meta.
	 *
	 * @param array $meta Meta.
	 * @return array label => value
	 */
	public static function seo( $meta ) {
		$out = array();
		foreach ( self::seo_keys() as $key => $info ) {
			if ( isset( $meta[ $key ] ) && '' !== $meta[ $key ] ) {
				$label         = $info[0] . ' – ' . ( 'title' === $info[1] ? __( 'title', 'lekhana-blogger-pro' ) : ( 'description' === $info[1] ? __( 'description', 'lekhana-blogger-pro' ) : __( 'focus keyword', 'lekhana-blogger-pro' ) ) );
				$out[ $label ] = is_scalar( $meta[ $key ] ) ? (string) $meta[ $key ] : wp_json_encode( $meta[ $key ] );
			}
		}
		return $out;
	}

	/**
	 * Restore parts of a snapshot. A safety snapshot of the current state is taken first.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $data    Snapshot data.
	 * @param array $parts   Any of text, seo, image, terms, layout, fields.
	 * @return true|WP_Error
	 */
	public static function restore( $post_id, $data, $parts ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'lkbp_cap', __( 'Sorry, you are not allowed to change this post.', 'lekhana-blogger-pro' ) );
		}
		self::take( $post_id, 'auto', true );
		$meta = isset( $data['meta'] ) && is_array( $data['meta'] ) ? $data['meta'] : array();
		if ( in_array( 'text', $parts, true ) ) {
			$res = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post_id,
						'post_title'   => (string) $data['title'],
						'post_content' => (string) $data['content'],
						'post_excerpt' => (string) $data['excerpt'],
					)
				),
				true
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}
		$set = static function ( $key ) use ( $post_id, $meta ) {
			if ( array_key_exists( $key, $meta ) && '' !== $meta[ $key ] && null !== $meta[ $key ] ) {
				update_post_meta( $post_id, $key, wp_slash( $meta[ $key ] ) );
			} else {
				delete_post_meta( $post_id, $key );
			}
		};
		if ( in_array( 'seo', $parts, true ) ) {
			foreach ( array_keys( self::seo_keys() ) as $key ) {
				$set( $key );
			}
		}
		if ( in_array( 'image', $parts, true ) ) {
			$thumb = isset( $data['thumb']['id'] ) ? (int) $data['thumb']['id'] : 0;
			if ( $thumb && get_post( $thumb ) ) {
				set_post_thumbnail( $post_id, $thumb );
			} elseif ( ! $thumb ) {
				delete_post_thumbnail( $post_id );
			}
		}
		if ( in_array( 'terms', $parts, true ) && ! empty( $data['terms'] ) ) {
			foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
				if ( 'post_format' === $tax ) {
					continue;
				}
				$ids = array();
				foreach ( isset( $data['terms'][ $tax ] ) ? (array) $data['terms'][ $tax ] : array() as $t ) {
					if ( term_exists( (int) $t['id'], $tax ) ) {
						$ids[] = (int) $t['id'];
					} else {
						$found = term_exists( $t['name'], $tax );
						if ( $found ) {
							$ids[] = (int) $found['term_id'];
						} elseif ( ! is_taxonomy_hierarchical( $tax ) ) {
							$new = wp_insert_term( $t['name'], $tax );
							if ( ! is_wp_error( $new ) ) {
								$ids[] = (int) $new['term_id'];
							}
						}
					}
				}
				wp_set_object_terms( $post_id, $ids, $tax );
			}
		}
		if ( in_array( 'layout', $parts, true ) ) {
			if ( ! empty( $data['layout_meta'] ) ) {
				update_post_meta( $post_id, '_lekhana_layout', $data['layout_meta'] );
			} else {
				delete_post_meta( $post_id, '_lekhana_layout' );
			}
		}
		if ( in_array( 'fields', $parts, true ) ) {
			$known = array_merge( array_keys( self::seo_keys() ), array( '_thumbnail_id', '_lekhana_layout' ) );
			$now   = self::meta_for( $post_id );
			foreach ( array_unique( array_merge( array_keys( $meta ), array_keys( $now ) ) ) as $key ) {
				if ( ! in_array( $key, $known, true ) ) {
					$set( $key );
				}
			}
		}
		clean_post_cache( $post_id );
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $post_id, 'restored', array( 'parts' => array_values( $parts ) ) );
		}
		return true;
	}

	// ---------------------------------------------------------------------------------------------
	// Screen.
	// ---------------------------------------------------------------------------------------------

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Compare versions', 'lekhana-blogger-pro' ), __( 'Versions', 'lekhana-blogger-pro' ), 'edit_posts', array( __CLASS__, 'page' ), 83 );
	}

	/**
	 * Styles.
	 */
	public static function assets() {
		if ( Lekhana_Admin::is_screen( array( self::SLUG, 'lekhana-revisions', 'lekhana-recovery' ) ) ) {
			wp_enqueue_style( 'lkbp-editorial', LKBP_URL . 'assets/css/editorial.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/editorial.css' ) );
		}
	}

	/**
	 * "Versions" link in the posts list.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( in_array( $post->post_type, LKBP_Statuses::post_types(), true ) && current_user_can( 'edit_post', $post->ID ) && 'trash' !== $post->post_status ) {
			$actions['lkbp_versions'] = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&post=' . $post->ID ) ) . '">' . esc_html__( 'Versions', 'lekhana-blogger-pro' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Messages.
	 *
	 * @param array $m Messages.
	 * @return array
	 */
	public static function messages( $m ) {
		$m['restored']    = __( 'Restored. The state before was saved as a snapshot, so you can undo this.', 'lekhana-blogger-pro' );
		$m['nothing']     = __( 'Please choose what to restore.', 'lekhana-blogger-pro' );
		return $m;
	}

	/**
	 * Kind labels.
	 *
	 * @return array
	 */
	private static function kinds() {
		return array(
			'content' => __( 'Saved', 'lekhana-blogger-pro' ),
			'design'  => __( 'Layout change', 'lekhana-blogger-pro' ),
			'auto'    => __( 'Before a restore', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen.
		echo '<div class="wrap lekhana-wrap lkbp-versions-wrap">';
		if ( ! $post_id ) {
			Lekhana_Admin::header( __( 'Compare versions', 'lekhana-blogger-pro' ), __( 'Every time a published post is saved or its layout changes, a snapshot is kept. Compare any two and restore what you need.', 'lekhana-blogger-pro' ) );
			self::overview();
			echo '</div>';
			return;
		}
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Sorry, you are not allowed to see this post.', 'lekhana-blogger-pro' ) . '</p></div></div>';
			return;
		}
		$actions = '<a class="button" href="' . esc_url( get_edit_post_link( $post_id ) ) . '">' . esc_html__( 'Edit post', 'lekhana-blogger-pro' ) . '</a>';
		if ( class_exists( 'LKBP_Revisions' ) ) {
			$actions .= ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=lekhana-revisions&post=' . $post_id ) ) . '">' . esc_html__( 'Revisions', 'lekhana-blogger-pro' ) . '</a>';
		}
		$actions .= ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'All posts', 'lekhana-blogger-pro' ) . '</a>';
		/* translators: %s: post title. */
		Lekhana_Admin::header( sprintf( __( 'Versions of “%s”', 'lekhana-blogger-pro' ), get_the_title( $post ) ), __( 'Pick two versions to see what changed: text, SEO, featured image, links, layout and design.', 'lekhana-blogger-pro' ), $actions );
		$list = self::for_post( $post_id );
		if ( ! $list ) {
			if ( 'publish' === $post->post_status ) {
				self::take( $post_id, 'content', true );
				$list = self::for_post( $post_id );
			} else {
				echo '<div class="lekhana-card lekhana-empty"><p>' . esc_html__( 'No snapshots yet. They start when the post is published.', 'lekhana-blogger-pro' ) . '</p></div></div>';
				return;
			}
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only choice of versions.
		$to   = isset( $_GET['to'] ) ? sanitize_key( wp_unslash( $_GET['to'] ) ) : 'now';
		$from = isset( $_GET['from'] ) ? absint( $_GET['from'] ) : ( 'now' === $to ? (int) $list[0]['id'] : 0 );
		// phpcs:enable
		if ( 'now' === $to && $from === (int) $list[0]['id'] && isset( $list[1] ) && self::fingerprint( self::get( $from )['data'] ) === self::fingerprint( self::data_for( $post ) ) ) {
			// The newest snapshot is the current state: compare with the one before.
			$from = (int) $list[1]['id'];
		}
		if ( ! $from && isset( $list[1] ) ) {
			$from = (int) $list[1]['id'];
		}
		$kinds = self::kinds();
		?>
		<form method="get" class="lekhana-card lekhana-card--flush">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<input type="hidden" name="post" value="<?php echo esc_attr( $post_id ); ?>" />
			<table class="lekhana-table lkbp-rev-table">
				<thead><tr><th><?php esc_html_e( 'Old', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'New', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'When', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Who', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Why', 'lekhana-blogger-pro' ); ?></th></tr></thead>
				<tbody>
					<tr>
						<td></td>
						<td><input type="radio" name="to" value="now" <?php checked( 'now', $to ); ?> aria-label="<?php esc_attr_e( 'Now', 'lekhana-blogger-pro' ); ?>" /></td>
						<td><strong><?php esc_html_e( 'Now (live)', 'lekhana-blogger-pro' ); ?></strong></td>
						<td></td><td></td>
					</tr>
					<?php foreach ( $list as $row ) : ?>
						<?php $u = get_userdata( (int) $row['user_id'] ); ?>
						<tr>
							<td><input type="radio" name="from" value="<?php echo esc_attr( $row['id'] ); ?>" <?php checked( (int) $row['id'], $from ); ?> aria-label="<?php esc_attr_e( 'Old', 'lekhana-blogger-pro' ); ?>" /></td>
							<td><input type="radio" name="to" value="<?php echo esc_attr( $row['id'] ); ?>" <?php checked( (string) $row['id'], $to ); ?> aria-label="<?php esc_attr_e( 'New', 'lekhana-blogger-pro' ); ?>" /></td>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row['created'] . ' UTC' ) ) ); ?></td>
							<td><?php echo $u ? esc_html( $u->display_name ) : esc_html__( 'The system', 'lekhana-blogger-pro' ); ?></td>
							<td><span class="lekhana-badge <?php echo 'design' === $row['kind'] ? 'lekhana-badge--brand' : ( 'auto' === $row['kind'] ? 'lekhana-badge--warn' : '' ); ?>"><?php echo esc_html( isset( $kinds[ $row['kind'] ] ) ? $kinds[ $row['kind'] ] : $row['kind'] ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p style="padding:0 16px 8px"><button type="submit" class="button button-primary"><?php esc_html_e( 'Compare', 'lekhana-blogger-pro' ); ?></button></p>
		</form>
		<?php
		$a = $from ? self::get( $from ) : null;
		$b = 'now' === $to ? array(
			'id'      => 0,
			'created' => current_time( 'mysql', true ),
			'data'    => self::data_for( $post ),
		) : self::get( absint( $to ) );
		if ( ! $a || ! $b || (int) $a['post_id'] !== $post_id || ( $b['id'] && (int) $b['post_id'] !== $post_id ) ) {
			echo '<div class="lekhana-card lekhana-empty"><p>' . esc_html__( 'Only one version so far. Edit and update the post to see changes here.', 'lekhana-blogger-pro' ) . '</p></div></div>';
			return;
		}
		self::compare( $post, $a, $b );
		echo '</div>';
	}

	/**
	 * Posts with snapshots.
	 */
	private static function overview() {
		global $wpdb;
		$t    = self::table();
		$rows = $wpdb->get_results( "SELECT post_id, COUNT(*) AS n, MAX(created) AS last FROM {$t} GROUP BY post_id ORDER BY last DESC LIMIT 100" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, no input.
		?>
		<form method="get" class="lekhana-toolbar">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<label class="screen-reader-text" for="lkbp-v-post"><?php esc_html_e( 'Post ID', 'lekhana-blogger-pro' ); ?></label>
			<input type="number" id="lkbp-v-post" name="post" placeholder="<?php esc_attr_e( 'Post ID', 'lekhana-blogger-pro' ); ?>" class="small-text" min="1" />
			<button class="button"><?php esc_html_e( 'Open', 'lekhana-blogger-pro' ); ?></button>
			<span class="lekhana-muted"><?php esc_html_e( 'Or use “Versions” under a post in any posts list.', 'lekhana-blogger-pro' ); ?></span>
		</form>
		<div class="lekhana-card lekhana-card--flush">
			<table class="lekhana-table">
				<thead><tr><th><?php esc_html_e( 'Post', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Snapshots', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Last change', 'lekhana-blogger-pro' ); ?></th></tr></thead>
				<tbody>
				<?php
				$shown = 0;
				foreach ( (array) $rows as $r ) :
					$p = get_post( (int) $r->post_id );
					if ( ! $p || ! current_user_can( 'edit_post', $p->ID ) ) {
						continue;
					}
					++$shown;
					?>
					<tr>
						<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&post=' . $p->ID ) ); ?>"><strong><?php echo esc_html( get_the_title( $p ) ); ?></strong></a></td>
						<td><?php echo esc_html( number_format_i18n( (int) $r->n ) ); ?></td>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $r->last . ' UTC' ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $shown ) : ?>
					<tr><td colspan="3" class="lekhana-empty"><?php esc_html_e( 'No snapshots yet. They start when a published post is updated.', 'lekhana-blogger-pro' ); ?></td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * A value for display.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	private static function show( $v ) {
		if ( is_bool( $v ) ) {
			return $v ? 'yes' : 'no';
		}
		return is_scalar( $v ) || null === $v ? (string) $v : (string) wp_json_encode( $v );
	}

	/**
	 * Key/value differences as a table.
	 *
	 * @param array $old Old values.
	 * @param array $new New values.
	 * @return string HTML ('' when the same).
	 */
	private static function kv_diff( $old, $new ) {
		$rows = '';
		foreach ( array_unique( array_merge( array_keys( $old ), array_keys( $new ) ) ) as $k ) {
			$o = isset( $old[ $k ] ) ? self::show( $old[ $k ] ) : '';
			$n = isset( $new[ $k ] ) ? self::show( $new[ $k ] ) : '';
			if ( $o !== $n ) {
				$rows .= '<tr><th>' . esc_html( $k ) . '</th><td class="is-old">' . ( '' === $o ? '<em>' . esc_html__( '(empty)', 'lekhana-blogger-pro' ) . '</em>' : esc_html( $o ) ) . '</td><td class="is-new">' . ( '' === $n ? '<em>' . esc_html__( '(empty)', 'lekhana-blogger-pro' ) . '</em>' : esc_html( $n ) ) . '</td></tr>';
			}
		}
		return '' === $rows ? '' : '<table class="lkbp-kv"><thead><tr><th></th><th>' . esc_html__( 'Old', 'lekhana-blogger-pro' ) . '</th><th>' . esc_html__( 'New', 'lekhana-blogger-pro' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>';
	}

	/**
	 * Names of terms by taxonomy.
	 *
	 * @param array $terms tax => list.
	 * @return array tax label => names
	 */
	private static function term_names( $terms ) {
		$out = array();
		foreach ( (array) $terms as $tax => $list ) {
			$obj         = get_taxonomy( $tax );
			$names       = wp_list_pluck( (array) $list, 'name' );
			sort( $names );
			$out[ $obj ? $obj->labels->name : $tax ] = implode( ', ', $names );
		}
		return $out;
	}

	/**
	 * Compare two versions and offer restore.
	 *
	 * @param WP_Post $post Post.
	 * @param array   $a    Old snapshot (id, created, data).
	 * @param array   $b    New snapshot (id 0 = now).
	 */
	private static function compare( $post, $a, $b ) {
		$da    = (array) $a['data'];
		$db    = (array) $b['data'];
		$when  = static function ( $s ) {
			return $s['id'] ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $s['created'] . ' UTC' ) ) : __( 'Now (live)', 'lekhana-blogger-pro' );
		};
		$diff  = static function ( $left, $right ) use ( $a, $b, $when ) {
			$html = wp_text_diff(
				(string) $left,
				(string) $right,
				array(
					'title_left'      => $when( $a ),
					'title_right'     => $when( $b ),
					'show_split_view' => true,
				)
			);
			return $html ? $html : '<p class="lkbp-diff-same">' . esc_html__( 'No change.', 'lekhana-blogger-pro' ) . '</p>';
		};
		$meta_a = isset( $da['meta'] ) ? (array) $da['meta'] : array();
		$meta_b = isset( $db['meta'] ) ? (array) $db['meta'] : array();
		?>
		<div class="lekhana-card lkbp-diff">
			<h2><?php esc_html_e( 'Text', 'lekhana-blogger-pro' ); ?></h2>
			<h3><?php esc_html_e( 'Title', 'lekhana-blogger-pro' ); ?></h3>
			<?php echo $diff( $da['title'], $db['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_text_diff() escapes. ?>
			<h3><?php esc_html_e( 'Content', 'lekhana-blogger-pro' ); ?></h3>
			<?php echo $diff( $da['content'], $db['content'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<h3><?php esc_html_e( 'Excerpt', 'lekhana-blogger-pro' ); ?></h3>
			<?php echo $diff( $da['excerpt'], $db['excerpt'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<div class="lekhana-grid lekhana-grid--2">
			<div class="lekhana-card lkbp-diff">
				<h2><?php esc_html_e( 'SEO title and description', 'lekhana-blogger-pro' ); ?></h2>
				<?php
				$seo = self::kv_diff( self::seo( $meta_a ), self::seo( $meta_b ) );
				echo '' !== $seo ? $seo : '<p class="lkbp-diff-same">' . esc_html__( 'No change.', 'lekhana-blogger-pro' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
				?>
			</div>
			<div class="lekhana-card lkbp-diff">
				<h2><?php esc_html_e( 'Featured image', 'lekhana-blogger-pro' ); ?></h2>
				<?php
				$ta = isset( $da['thumb'] ) ? (array) $da['thumb'] : array( 'id' => 0 );
				$tb = isset( $db['thumb'] ) ? (array) $db['thumb'] : array( 'id' => 0 );
				if ( (int) $ta['id'] === (int) $tb['id'] ) {
					echo '<p class="lkbp-diff-same">' . esc_html__( 'No change.', 'lekhana-blogger-pro' ) . '</p>';
				}
				?>
				<div class="lkbp-thumbs">
					<?php foreach ( array( $ta, $tb ) as $i => $t ) : ?>
						<figure>
							<?php
							$url = ! empty( $t['id'] ) ? wp_get_attachment_image_url( (int) $t['id'], 'medium' ) : '';
							$url = $url ? $url : ( ! empty( $t['url'] ) ? $t['url'] : '' );
							if ( $url ) {
								echo '<img src="' . esc_url( $url ) . '" alt="" />';
								if ( ! wp_get_attachment_image_url( (int) $t['id'], 'medium' ) ) {
									echo '<figcaption class="lekhana-badge lekhana-badge--bad">' . esc_html__( 'This image was deleted from the media library', 'lekhana-blogger-pro' ) . '</figcaption>';
								}
							} else {
								echo '<p class="lekhana-muted">' . esc_html__( 'No featured image', 'lekhana-blogger-pro' ) . '</p>';
							}
							?>
							<figcaption class="lekhana-muted"><?php echo 0 === $i ? esc_html__( 'Old', 'lekhana-blogger-pro' ) : esc_html__( 'New', 'lekhana-blogger-pro' ); ?></figcaption>
						</figure>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="lekhana-card lkbp-diff">
				<h2><?php esc_html_e( 'Internal links', 'lekhana-blogger-pro' ); ?></h2>
				<?php
				$la      = isset( $da['links'] ) ? (array) $da['links'] : array();
				$lb      = isset( $db['links'] ) ? (array) $db['links'] : array();
				$added   = array_diff( $lb, $la );
				$removed = array_diff( $la, $lb );
				if ( ! $added && ! $removed ) {
					/* translators: %d: number of links. */
					echo '<p class="lkbp-diff-same">' . esc_html( sprintf( _n( 'No change (%d internal link).', 'No change (%d internal links).', count( $lb ), 'lekhana-blogger-pro' ), count( $lb ) ) ) . '</p>';
				} else {
					echo '<ul class="lkbp-links-diff">';
					foreach ( $added as $l ) {
						echo '<li class="is-added">+ ' . esc_html( $l ) . '</li>';
					}
					foreach ( $removed as $l ) {
						echo '<li class="is-removed">− ' . esc_html( $l ) . '</li>';
					}
					echo '</ul>';
				}
				?>
			</div>
			<div class="lekhana-card lkbp-diff">
				<h2><?php esc_html_e( 'Layout and design', 'lekhana-blogger-pro' ); ?></h2>
				<?php
				$lay = self::kv_diff(
					array(
						__( 'Layout', 'lekhana-blogger-pro' )            => isset( $da['layout'] ) ? $da['layout'] : '',
						__( 'Own layout choice', 'lekhana-blogger-pro' ) => isset( $da['layout_meta'] ) ? $da['layout_meta'] : '',
					),
					array(
						__( 'Layout', 'lekhana-blogger-pro' )            => isset( $db['layout'] ) ? $db['layout'] : '',
						__( 'Own layout choice', 'lekhana-blogger-pro' ) => isset( $db['layout_meta'] ) ? $db['layout_meta'] : '',
					)
				);
				$des = self::kv_diff( isset( $da['design'] ) ? (array) $da['design'] : array(), isset( $db['design'] ) ? (array) $db['design'] : array() );
				echo '' === $lay . $des ? '<p class="lkbp-diff-same">' . esc_html__( 'No change.', 'lekhana-blogger-pro' ) . '</p>' : $lay . $des; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
				?>
			</div>
		</div>

		<div class="lekhana-card lkbp-diff">
			<h2><?php esc_html_e( 'Other details', 'lekhana-blogger-pro' ); ?></h2>
			<?php
			$seo_keys = array_keys( self::seo_keys() );
			$strip    = static function ( $m ) use ( $seo_keys ) {
				foreach ( array_merge( $seo_keys, array( '_thumbnail_id', '_lekhana_layout' ) ) as $k ) {
					unset( $m[ $k ] );
				}
				return $m;
			};
			$basic    = static function ( $d ) {
				$u = get_userdata( isset( $d['author'] ) ? (int) $d['author'] : 0 );
				return array(
					__( 'Status', 'lekhana-blogger-pro' ) => isset( $d['status'] ) ? LKBP_Statuses::label( $d['status'] ) : '',
					__( 'Slug', 'lekhana-blogger-pro' )   => isset( $d['slug'] ) ? $d['slug'] : '',
					__( 'Date', 'lekhana-blogger-pro' )   => isset( $d['date'] ) ? $d['date'] : '',
					__( 'Author', 'lekhana-blogger-pro' ) => $u ? $u->display_name : '',
					__( 'Format', 'lekhana-blogger-pro' ) => isset( $d['format'] ) ? $d['format'] : '',
				);
			};
			$other    = self::kv_diff( $basic( $da ), $basic( $db ) ) . self::kv_diff( self::term_names( isset( $da['terms'] ) ? $da['terms'] : array() ), self::term_names( isset( $db['terms'] ) ? $db['terms'] : array() ) ) . self::kv_diff( $strip( $meta_a ), $strip( $meta_b ) );
			echo '' === $other ? '<p class="lkbp-diff-same">' . esc_html__( 'No change.', 'lekhana-blogger-pro' ) . '</p>' : $other; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
			?>
		</div>

		<?php
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		$targets = array( $a );
		if ( $b['id'] ) {
			$targets[] = $b;
		}
		?>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'Restore', 'lekhana-blogger-pro' ); ?></h2>
			<p class="lekhana-help"><?php esc_html_e( 'Choose a version and the parts to bring back. The current state is saved first, so you can always undo.', 'lekhana-blogger-pro' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'lkbp_restore_snapshot_' . $post->ID ); ?>
				<input type="hidden" name="action" value="lkbp_restore_snapshot" />
				<input type="hidden" name="post" value="<?php echo esc_attr( $post->ID ); ?>" />
				<p class="lekhana-checks">
					<?php foreach ( $targets as $i => $s ) : ?>
						<label><input type="radio" name="snapshot" value="<?php echo esc_attr( $s['id'] ); ?>" <?php checked( 0, $i ); ?> /> <?php echo esc_html( 0 === $i ? __( 'Old version', 'lekhana-blogger-pro' ) : __( 'New version', 'lekhana-blogger-pro' ) ); ?> (<?php echo esc_html( $when( $s ) ); ?>)</label>
					<?php endforeach; ?>
				</p>
				<p class="lekhana-checks">
					<label><input type="checkbox" name="parts[]" value="text" checked /> <?php esc_html_e( 'Title, content and excerpt', 'lekhana-blogger-pro' ); ?></label>
					<label><input type="checkbox" name="parts[]" value="seo" /> <?php esc_html_e( 'SEO title and description', 'lekhana-blogger-pro' ); ?></label>
					<label><input type="checkbox" name="parts[]" value="image" /> <?php esc_html_e( 'Featured image', 'lekhana-blogger-pro' ); ?></label>
					<label><input type="checkbox" name="parts[]" value="terms" /> <?php esc_html_e( 'Categories, tags and groups', 'lekhana-blogger-pro' ); ?></label>
					<label><input type="checkbox" name="parts[]" value="layout" /> <?php esc_html_e( 'Layout', 'lekhana-blogger-pro' ); ?></label>
					<label><input type="checkbox" name="parts[]" value="fields" /> <?php esc_html_e( 'Other custom fields', 'lekhana-blogger-pro' ); ?></label>
				</p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Restore', 'lekhana-blogger-pro' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Restore form.
	 */
	public static function handle_restore() {
		$post_id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		check_admin_referer( 'lkbp_restore_snapshot_' . $post_id );
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-blogger-pro' ) );
		}
		$snap  = self::get( isset( $_POST['snapshot'] ) ? absint( $_POST['snapshot'] ) : 0 );
		$parts = isset( $_POST['parts'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['parts'] ) ) : array();
		$back  = admin_url( 'admin.php?page=' . self::SLUG . '&post=' . $post_id );
		if ( ! $snap || (int) $snap['post_id'] !== $post_id ) {
			wp_safe_redirect( add_query_arg( 'lekhana_msg', 'error', $back ) );
			exit;
		}
		if ( ! $parts ) {
			wp_safe_redirect( add_query_arg( 'lekhana_msg', 'nothing', $back ) );
			exit;
		}
		$res = self::restore( $post_id, $snap['data'], $parts );
		wp_safe_redirect( add_query_arg( 'lekhana_msg', is_wp_error( $res ) ? 'error' : 'restored', $back ) );
		exit;
	}
}
