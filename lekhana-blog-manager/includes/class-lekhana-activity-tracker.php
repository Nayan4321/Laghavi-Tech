<?php
/**
 * Activity tracker: writes who created, changed, published, scheduled, trashed, restored, deleted
 * or duplicated a post (and which fields changed), shows the "Activity" screen and a small
 * "History" box in the post editor.
 *
 * Changes made in one request are gathered and written once at the end of the request, so one
 * save gives one "updated" entry listing every field that changed.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Activity tracker.
 */
class Lekhana_Activity_Tracker {

	/**
	 * Pause depth (see pause()).
	 *
	 * @var int
	 */
	private static $paused = 0;

	/**
	 * Gathered changes: post ID => [ actions => [action => details], fields => [key => change], title, type ].
	 *
	 * @var array
	 */
	private static $buffer = array();

	/**
	 * What started the changes in this request (bulk, quick_edit, expiry, duplicate…). Stored with each entry.
	 *
	 * @var string
	 */
	public static $via = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'transition' ), 10, 3 );
		add_action( 'post_updated', array( __CLASS__, 'updated' ), 10, 3 );
		add_action( 'set_object_terms', array( __CLASS__, 'terms' ), 10, 6 );
		add_action( 'added_post_meta', array( __CLASS__, 'meta_added' ), 10, 4 );
		add_action( 'update_postmeta', array( __CLASS__, 'meta_updating' ), 10, 4 );
		add_action( 'delete_post_meta', array( __CLASS__, 'meta_deleting' ), 10, 4 );
		add_action( 'before_delete_post', array( __CLASS__, 'deleting' ), 10, 2 );
		add_action( 'shutdown', array( __CLASS__, 'flush' ), 1 );
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Stop recording (for jobs that write their own summary). Call resume() afterwards.
	 */
	public static function pause() {
		++self::$paused;
	}

	/**
	 * Start recording again after pause().
	 */
	public static function resume() {
		self::$paused = max( 0, self::$paused - 1 );
	}

	/**
	 * Should changes to this post be recorded?
	 *
	 * @param WP_Post|null $post Post.
	 * @return bool
	 */
	private static function watch( $post ) {
		if ( self::$paused || ! $post instanceof WP_Post ) {
			return false;
		}
		if ( in_array( $post->post_status, array( 'auto-draft', 'inherit' ), true ) || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return false;
		}
		/**
		 * Post types whose changes are logged.
		 *
		 * @param string[] $types Post types.
		 */
		$types = (array) apply_filters( 'lekhana_tracked_post_types', Lekhana_Settings::post_types() );
		return in_array( $post->post_type, $types, true );
	}

	/**
	 * Buffer entry for a post.
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	private static function &entry( $post ) {
		if ( ! isset( self::$buffer[ $post->ID ] ) ) {
			self::$buffer[ $post->ID ] = array(
				'actions' => array(),
				'fields'  => array(),
				'title'   => $post->post_title,
				'type'    => $post->post_type,
				'user'    => get_current_user_id(),
				'via'     => self::$via,
			);
		}
		self::$buffer[ $post->ID ]['title'] = $post->post_title;
		return self::$buffer[ $post->ID ];
	}

	/**
	 * Remember one action for a post.
	 *
	 * @param WP_Post $post    Post.
	 * @param string  $action  Action key.
	 * @param array   $details Details.
	 */
	public static function add( $post, $action, $details = array() ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return;
		}
		$e                       = &self::entry( $post );
		$e['actions'][ $action ] = $details;
	}

	/**
	 * Remember a field change (first "from" and last "to" win).
	 *
	 * @param WP_Post $post  Post.
	 * @param string  $field Field key.
	 * @param mixed   $from  Before.
	 * @param mixed   $to    After.
	 */
	private static function field( $post, $field, $from, $to ) {
		$e = &self::entry( $post );
		if ( isset( $e['fields'][ $field ] ) ) {
			$e['fields'][ $field ]['to'] = $to;
		} else {
			$e['fields'][ $field ] = array(
				'from' => $from,
				'to'   => $to,
			);
		}
	}

	/**
	 * Status changes: created, published, unpublished, scheduled, trashed, restored.
	 *
	 * @param string  $new  New status.
	 * @param string  $old  Old status.
	 * @param WP_Post $post Post.
	 */
	public static function transition( $new, $old, $post ) {
		if ( $new === $old || ! self::watch( $post ) || 'auto-draft' === $new ) {
			return;
		}
		if ( 'new' === $old || 'auto-draft' === $old ) {
			self::add( $post, 'created', array( 'status' => $new ) );
		}
		if ( 'trash' === $new ) {
			self::add( $post, 'trashed', array( 'from' => $old ) );
			return;
		}
		if ( 'trash' === $old ) {
			self::add( $post, 'restored', array( 'to' => $new ) );
		}
		if ( 'publish' === $new ) {
			self::add( $post, 'published', array( 'from' => $old ) );
		} elseif ( 'future' === $new ) {
			self::add( $post, 'scheduled', array( 'date' => $post->post_date ) );
		} elseif ( 'publish' === $old ) {
			self::add(
				$post,
				'unpublished',
				array(
					'from' => $old,
					'to'   => $new,
				)
			);
		} elseif ( ! in_array( $old, array( 'new', 'auto-draft', 'trash' ), true ) ) {
			self::add(
				$post,
				'status',
				array(
					'from' => $old,
					'to'   => $new,
				)
			);
		}
	}

	/**
	 * Field changes on update.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $after   After.
	 * @param WP_Post $before  Before.
	 */
	public static function updated( $post_id, $after, $before ) {
		if ( ! self::watch( $after ) || 'auto-draft' === $before->post_status ) {
			return;
		}
		$map = array(
			'post_title'   => 'title',
			'post_name'    => 'slug',
			'post_excerpt' => 'excerpt',
			'post_author'  => 'author',
			'post_date'    => 'date',
			'post_parent'  => 'parent',
		);
		$floating = '0000-00-00 00:00:00' === $before->post_date_gmt;
		foreach ( $map as $col => $field ) {
			if ( (string) $before->$col !== (string) $after->$col ) {
				// WordPress moves the date of undated drafts to "now" on every save, and makes slugs by itself.
				if ( 'date' === $field && $floating && abs( strtotime( $after->post_date ) - strtotime( current_time( 'mysql' ) ) ) < 300 ) {
					continue;
				}
				if ( 'slug' === $field && ( '' === (string) $before->post_name || str_replace( '__trashed', '', $before->post_name ) === str_replace( '__trashed', '', $after->post_name ) ) ) {
					continue;
				}
				$from = $before->$col;
				$to   = $after->$col;
				if ( 'excerpt' === $field ) {
					$from = wp_html_excerpt( $from, 80, '…' );
					$to   = wp_html_excerpt( $to, 80, '…' );
				}
				self::field( $after, $field, $from, $to );
			}
		}
		if ( $before->post_content !== $after->post_content ) {
			$e = &self::entry( $after );
			$a = self::words( $before->post_content );
			$b = self::words( $after->post_content );
			if ( isset( $e['fields']['content'] ) ) {
				$e['fields']['content']['to'] = $b;
			} else {
				$e['fields']['content'] = array(
					'from' => $a,
					'to'   => $b,
				);
			}
		}
	}

	/**
	 * Word count of post content.
	 *
	 * @param string $content Content.
	 * @return int
	 */
	private static function words( $content ) {
		$text = wp_strip_all_tags( strip_shortcodes( (string) $content ) );
		return (int) count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
	}

	/**
	 * Category, tag and taxonomy changes.
	 *
	 * @param int    $object_id  Post ID.
	 * @param array  $terms      Terms given.
	 * @param array  $tt_ids     New term taxonomy IDs.
	 * @param string $taxonomy   Taxonomy.
	 * @param bool   $append     Appended.
	 * @param array  $old_tt_ids Old term taxonomy IDs.
	 */
	public static function terms( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
		$post = get_post( $object_id );
		if ( ! self::watch( $post ) ) {
			return;
		}
		$tax = get_taxonomy( $taxonomy );
		if ( ! $tax || ! $tax->show_ui && 'post_format' !== $taxonomy ) {
			return;
		}
		$new     = array_map( 'intval', (array) $tt_ids );
		$old     = array_map( 'intval', (array) $old_tt_ids );
		$added   = array_diff( $new, $old );
		$removed = array_diff( $old, $new );
		if ( ! $added && ! $removed ) {
			return;
		}
		$e   = &self::entry( $post );
		$key = 'tax:' . $taxonomy;
		if ( ! isset( $e['fields'][ $key ] ) ) {
			$e['fields'][ $key ] = array(
				'added'   => array(),
				'removed' => array(),
			);
		}
		foreach ( $added as $tt ) {
			$name = self::term_name( $tt, $taxonomy );
			if ( in_array( $name, $e['fields'][ $key ]['removed'], true ) ) {
				$e['fields'][ $key ]['removed'] = array_values( array_diff( $e['fields'][ $key ]['removed'], array( $name ) ) );
			} else {
				$e['fields'][ $key ]['added'][] = $name;
			}
		}
		foreach ( $removed as $tt ) {
			$name = self::term_name( $tt, $taxonomy );
			if ( in_array( $name, $e['fields'][ $key ]['added'], true ) ) {
				$e['fields'][ $key ]['added'] = array_values( array_diff( $e['fields'][ $key ]['added'], array( $name ) ) );
			} else {
				$e['fields'][ $key ]['removed'][] = $name;
			}
		}
	}

	/**
	 * Term name from a term taxonomy ID.
	 *
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 * @return string
	 */
	private static function term_name( $tt_id, $taxonomy ) {
		$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, $taxonomy );
		return $term ? $term->name : '#' . (int) $tt_id;
	}

	/**
	 * Post meta keys that are logged as field changes.
	 *
	 * @return array key => field name
	 */
	private static function tracked_meta() {
		/**
		 * Post meta keys whose changes are logged: meta key => field name.
		 *
		 * @param array $keys Keys.
		 */
		return (array) apply_filters(
			'lekhana_tracked_meta',
			array(
				'_thumbnail_id' => 'image',
				'_lekhana_layout' => 'layout',
				'_lekhana_expire' => 'expiry',
			)
		);
	}

	/**
	 * Meta change (shared).
	 *
	 * @param int    $post_id Post.
	 * @param string $key     Meta key.
	 * @param mixed  $from    Old value.
	 * @param mixed  $to      New value.
	 */
	private static function meta_change( $post_id, $key, $from, $to ) {
		$keys = self::tracked_meta();
		if ( ! isset( $keys[ $key ] ) ) {
			return;
		}
		$post = get_post( $post_id );
		if ( ! self::watch( $post ) ) {
			return;
		}
		if ( '_lekhana_expire' === $key ) {
			$from = is_array( $from ) && ! empty( $from['time'] ) ? (int) $from['time'] : '';
			$to   = is_array( $to ) && ! empty( $to['time'] ) ? (int) $to['time'] : '';
		}
		if ( maybe_serialize( $from ) === maybe_serialize( $to ) ) {
			return;
		}
		self::field( $post, $keys[ $key ], is_scalar( $from ) ? (string) $from : '', is_scalar( $to ) ? (string) $to : '' );
	}

	/**
	 * Meta added.
	 *
	 * @param int    $meta_id Meta ID.
	 * @param int    $post_id Post.
	 * @param string $key     Key.
	 * @param mixed  $value   Value.
	 */
	public static function meta_added( $meta_id, $post_id, $key, $value ) {
		self::meta_change( $post_id, $key, '', $value );
	}

	/**
	 * Meta about to be updated.
	 *
	 * @param int    $meta_id Meta ID.
	 * @param int    $post_id Post.
	 * @param string $key     Key.
	 * @param mixed  $value   New value.
	 */
	public static function meta_updating( $meta_id, $post_id, $key, $value ) {
		if ( isset( self::tracked_meta()[ $key ] ) ) {
			self::meta_change( $post_id, $key, get_post_meta( $post_id, $key, true ), maybe_unserialize( $value ) );
		}
	}

	/**
	 * Meta about to be deleted.
	 *
	 * @param array  $meta_ids Meta IDs.
	 * @param int    $post_id  Post.
	 * @param string $key      Key.
	 * @param mixed  $value    Value.
	 */
	public static function meta_deleting( $meta_ids, $post_id, $key, $value ) {
		if ( isset( self::tracked_meta()[ $key ] ) && $post_id ) {
			self::meta_change( $post_id, $key, get_post_meta( $post_id, $key, true ), '' );
		}
	}

	/**
	 * Deleted for good.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function deleting( $post_id, $post = null ) {
		$post = $post ? $post : get_post( $post_id );
		if ( ! self::watch( $post ) || 'trash' !== $post->post_status && 'auto-draft' === $post->post_status ) {
			return;
		}
		$e            = &self::entry( $post );
		$e['fields']  = array();
		$e['actions'] = array( 'deleted' => array( 'status' => $post->post_status ) );
	}

	/**
	 * Write everything gathered in this request.
	 */
	public static function flush() {
		$buffer       = self::$buffer;
		self::$buffer = array();
		foreach ( $buffer as $post_id => $e ) {
			$base = array( 'title' => $e['title'] );
			$via = '' !== $e['via'] ? $e['via'] : self::$via;
			if ( '' !== $via ) {
				$base['via'] = $via;
			}
			$fields = array();
			foreach ( $e['fields'] as $key => $change ) {
				if ( 0 === strpos( $key, 'tax:' ) ) {
					if ( $change['added'] || $change['removed'] ) {
						$fields[ $key ] = $change;
					}
				} elseif ( $change['from'] !== $change['to'] ) {
					$fields[ $key ] = $change;
				}
			}
			$actions = $e['actions'];
			if ( isset( $actions['created'] ) || isset( $actions['deleted'] ) ) {
				$fields = array();
			}
			if ( $fields ) {
				if ( array( 'layout' ) === array_keys( $fields ) ) {
					$actions['layout'] = $fields['layout'];
				} elseif ( array( 'expiry' ) === array_keys( $fields ) ) {
					$actions['expiry_set'] = $fields['expiry'];
				} else {
					$actions['updated'] = array( 'fields' => $fields );
				}
			}
			foreach ( $actions as $action => $details ) {
				Lekhana_Activity::log( $post_id, $action, array_merge( $base, (array) $details ), 'post', $e['user'] );
			}
		}
	}

	/**
	 * Action names for the screen.
	 *
	 * @return array key => label
	 */
	public static function actions() {
		/**
		 * Activity actions shown in the Activity screen's filter.
		 *
		 * @param array $actions key => label.
		 */
		return (array) apply_filters(
			'lekhana_activity_actions',
			array(
				'created'     => __( 'Created', 'lekhana-blog-manager' ),
				'updated'     => __( 'Updated', 'lekhana-blog-manager' ),
				'published'   => __( 'Published', 'lekhana-blog-manager' ),
				'unpublished' => __( 'Unpublished', 'lekhana-blog-manager' ),
				'scheduled'   => __( 'Scheduled', 'lekhana-blog-manager' ),
				'status'      => __( 'Status changed', 'lekhana-blog-manager' ),
				'trashed'     => __( 'Moved to trash', 'lekhana-blog-manager' ),
				'restored'    => __( 'Restored', 'lekhana-blog-manager' ),
				'deleted'     => __( 'Deleted', 'lekhana-blog-manager' ),
				'duplicated'  => __( 'Duplicated', 'lekhana-blog-manager' ),
				'layout'      => __( 'Layout changed', 'lekhana-blog-manager' ),
				'expiry_set'  => __( 'Expiry changed', 'lekhana-blog-manager' ),
				'expired'     => __( 'Expired', 'lekhana-blog-manager' ),
				'bulk'        => __( 'Bulk action', 'lekhana-blog-manager' ),
				'post_type_saved' => __( 'Post type saved', 'lekhana-blog-manager' ),
				'taxonomy_saved'  => __( 'Taxonomy saved', 'lekhana-blog-manager' ),
				'layout_job_planned'     => __( 'Layout change planned', 'lekhana-blog-manager' ),
				'layout_job_started'     => __( 'Layout change started', 'lekhana-blog-manager' ),
				'layout_job_done'        => __( 'Layout change finished', 'lekhana-blog-manager' ),
				'layout_job_rolled_back' => __( 'Layout change rolled back', 'lekhana-blog-manager' ),
			)
		);
	}

	/**
	 * Field names.
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	private static function field_label( $key ) {
		$labels = array(
			'title'   => __( 'title', 'lekhana-blog-manager' ),
			'slug'    => __( 'slug', 'lekhana-blog-manager' ),
			'excerpt' => __( 'excerpt', 'lekhana-blog-manager' ),
			'author'  => __( 'author', 'lekhana-blog-manager' ),
			'date'    => __( 'date', 'lekhana-blog-manager' ),
			'parent'  => __( 'parent', 'lekhana-blog-manager' ),
			'content' => __( 'content', 'lekhana-blog-manager' ),
			'image'   => __( 'featured image', 'lekhana-blog-manager' ),
			'layout'  => __( 'layout', 'lekhana-blog-manager' ),
			'expiry'  => __( 'expiry', 'lekhana-blog-manager' ),
		);
		if ( 0 === strpos( $key, 'tax:' ) ) {
			$tax = get_taxonomy( substr( $key, 4 ) );
			return $tax ? strtolower( $tax->labels->name ) : substr( $key, 4 );
		}
		return isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
	}

	/**
	 * Layout name.
	 *
	 * @param string $key Layout key.
	 * @return string
	 */
	private static function layout_name( $key ) {
		if ( '' === (string) $key ) {
			return __( 'Default', 'lekhana-blog-manager' );
		}
		$all = Lekhana_Layouts::single();
		return isset( $all[ $key ] ) ? $all[ $key ]['label'] : $key;
	}

	/**
	 * Plain sentence describing one entry.
	 *
	 * @param object $row Activity row.
	 * @return string
	 */
	public static function describe( $row ) {
		$d    = (array) $row->details;
		$text = '';
		switch ( $row->action ) {
			case 'created':
				/* translators: %s: status name. */
				$text = sprintf( __( 'Created as %s.', 'lekhana-blog-manager' ), Lekhana_Statuses::label( isset( $d['status'] ) ? $d['status'] : 'draft' ) );
				break;
			case 'published':
				$text = __( 'Published on the site.', 'lekhana-blog-manager' );
				break;
			case 'unpublished':
				/* translators: %s: status name. */
				$text = sprintf( __( 'Taken off the site (now %s).', 'lekhana-blog-manager' ), Lekhana_Statuses::label( isset( $d['to'] ) ? $d['to'] : '' ) );
				break;
			case 'scheduled':
				/* translators: %s: date and time. */
				$text = sprintf( __( 'Scheduled for %s.', 'lekhana-blog-manager' ), isset( $d['date'] ) ? mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $d['date'] ) : '' );
				break;
			case 'status':
				/* translators: 1: old status, 2: new status. */
				$text = sprintf( __( 'Status changed from %1$s to %2$s.', 'lekhana-blog-manager' ), Lekhana_Statuses::label( isset( $d['from'] ) ? $d['from'] : '' ), Lekhana_Statuses::label( isset( $d['to'] ) ? $d['to'] : '' ) );
				break;
			case 'trashed':
				$text = __( 'Moved to the trash.', 'lekhana-blog-manager' );
				break;
			case 'restored':
				$text = __( 'Restored from the trash.', 'lekhana-blog-manager' );
				break;
			case 'deleted':
				$text = __( 'Deleted permanently.', 'lekhana-blog-manager' );
				break;
			case 'duplicated':
				if ( ! empty( $d['from'] ) ) {
					/* translators: %d: post ID. */
					$text = sprintf( __( 'Created as a copy of post #%d.', 'lekhana-blog-manager' ), (int) $d['from'] );
				} else {
					/* translators: %d: post ID. */
					$text = sprintf( __( 'Copied to post #%d.', 'lekhana-blog-manager' ), isset( $d['copy'] ) ? (int) $d['copy'] : 0 );
				}
				break;
			case 'layout':
				/* translators: 1: old layout, 2: new layout. */
				$text = sprintf( __( 'Layout changed from %1$s to %2$s.', 'lekhana-blog-manager' ), self::layout_name( isset( $d['from'] ) ? $d['from'] : '' ), self::layout_name( isset( $d['to'] ) ? $d['to'] : '' ) );
				break;
			case 'expiry_set':
				$to   = isset( $d['to'] ) ? (int) $d['to'] : 0;
				$text = $to
					/* translators: %s: date and time. */
					? sprintf( __( 'Set to expire on %s.', 'lekhana-blog-manager' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $to ) )
					: __( 'Expiry removed.', 'lekhana-blog-manager' );
				break;
			case 'expired':
				/* translators: %s: what happened. */
				$text = sprintf( __( 'Expired: %s.', 'lekhana-blog-manager' ), isset( $d['label'] ) ? $d['label'] : '' );
				break;
			case 'bulk':
				/* translators: 1: action name, 2: number of posts. */
				$text = sprintf( _n( '%1$s on %2$s post.', '%1$s on %2$s posts.', isset( $d['count'] ) ? (int) $d['count'] : 0, 'lekhana-blog-manager' ), isset( $d['label'] ) ? $d['label'] : '', number_format_i18n( isset( $d['count'] ) ? (int) $d['count'] : 0 ) );
				if ( ! empty( $d['failed'] ) ) {
					/* translators: %s: number of posts. */
					$text .= ' ' . sprintf( __( '%s could not be changed.', 'lekhana-blog-manager' ), number_format_i18n( (int) $d['failed'] ) );
				}
				break;
			case 'updated':
				$parts = array();
				foreach ( isset( $d['fields'] ) ? (array) $d['fields'] : array() as $key => $c ) {
					if ( 'content' === $key ) {
						$delta = (int) $c['to'] - (int) $c['from'];
						/* translators: %s: signed number of words, like +120 or -40. */
						$parts[] = sprintf( __( 'content (%s words)', 'lekhana-blog-manager' ), ( $delta >= 0 ? '+' : '−' ) . number_format_i18n( abs( $delta ) ) );
					} elseif ( 0 === strpos( $key, 'tax:' ) ) {
						$bits = array();
						foreach ( (array) $c['added'] as $n ) {
							$bits[] = '+' . $n;
						}
						foreach ( (array) $c['removed'] as $n ) {
							$bits[] = '−' . $n;
						}
						$parts[] = self::field_label( $key ) . ' (' . implode( ', ', $bits ) . ')';
					} elseif ( 'author' === $key ) {
						$u       = get_userdata( (int) $c['to'] );
						$parts[] = self::field_label( $key ) . ( $u ? ' (' . $u->display_name . ')' : '' );
					} elseif ( 'layout' === $key ) {
						$parts[] = self::field_label( $key ) . ' (' . self::layout_name( $c['to'] ) . ')';
					} elseif ( 'title' === $key || 'slug' === $key ) {
						$parts[] = self::field_label( $key ) . ' (“' . wp_html_excerpt( (string) $c['to'], 60, '…' ) . '”)';
					} else {
						$parts[] = self::field_label( $key );
					}
				}
				/* translators: %s: list of changed fields. */
				$text = sprintf( __( 'Changed %s.', 'lekhana-blog-manager' ), implode( ', ', $parts ) );
				break;
			default:
				$text = isset( $d['message'] ) ? (string) $d['message'] : '';
		}
		/**
		 * Text shown for one activity entry.
		 *
		 * @param string $text Text.
		 * @param object $row  Entry.
		 */
		return (string) apply_filters( 'lekhana_activity_describe', $text, $row );
	}

	/**
	 * How it was done, as a short label.
	 *
	 * @param string $via Key.
	 * @return string
	 */
	public static function via_label( $via ) {
		$labels = array(
			'bulk'       => __( 'bulk change', 'lekhana-blog-manager' ),
			'quick_edit' => __( 'quick edit', 'lekhana-blog-manager' ),
			'expiry'     => __( 'expiry', 'lekhana-blog-manager' ),
			'duplicate'  => __( 'duplicate', 'lekhana-blog-manager' ),
			'schedule'   => __( 'bulk schedule', 'lekhana-blog-manager' ),
			'layout_change' => __( 'layout change', 'lekhana-blog-manager' ),
		);
		return isset( $labels[ $via ] ) ? $labels[ $via ] : $via;
	}

	/**
	 * Screens.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-activity', __( 'Activity', 'lekhana-blog-manager' ), __( 'Activity', 'lekhana-blog-manager' ), '', array( __CLASS__, 'page' ), 80 );
	}

	/**
	 * Styles for the Activity screen.
	 */
	public static function assets() {
		if ( Lekhana_Admin::is_screen( array( 'lekhana-activity' ) ) ) {
			wp_enqueue_style( 'lekhana-manager', LEKHANA_URL . 'assets/css/manager.css', array( 'lekhana-admin' ), lekhana_asset_version( 'assets/css/manager.css' ) );
		}
	}

	/**
	 * Badge class per action.
	 *
	 * @param string $action Action.
	 * @return string
	 */
	private static function badge( $action ) {
		$map = array(
			'published'  => 'ok',
			'restored'   => 'ok',
			'created'    => 'brand',
			'duplicated' => 'brand',
			'scheduled'  => 'brand',
			'trashed'    => 'bad',
			'deleted'    => 'bad',
			'expired'    => 'warn',
			'unpublished' => 'warn',
		);
		return isset( $map[ $action ] ) ? 'lekhana-badge--' . $map[ $action ] : '';
	}

	/**
	 * Activity screen.
	 */
	public static function page() {
		if ( ! current_user_can( Lekhana_Admin::cap() ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$f = array(
			'user'   => isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0,
			'action' => isset( $_GET['act'] ) ? sanitize_key( wp_unslash( $_GET['act'] ) ) : '',
			'post'   => isset( $_GET['post'] ) ? sanitize_text_field( wp_unslash( $_GET['post'] ) ) : '',
			'since'  => isset( $_GET['since'] ) ? sanitize_text_field( wp_unslash( $_GET['since'] ) ) : '',
			'until'  => isset( $_GET['until'] ) ? sanitize_text_field( wp_unslash( $_GET['until'] ) ) : '',
			'paged'  => isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1,
		);
		// phpcs:enable
		foreach ( array( 'since', 'until' ) as $k ) {
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f[ $k ] ) ) {
				$f[ $k ] = '';
			}
		}
		$post_id   = 0;
		$post_note = '';
		if ( '' !== $f['post'] ) {
			if ( ctype_digit( $f['post'] ) ) {
				$post_id = (int) $f['post'];
			} else {
				$found = get_posts(
					array(
						's'              => $f['post'],
						'post_type'      => Lekhana_Settings::post_types(),
						'post_status'    => 'any',
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				);
				$post_id   = $found ? (int) $found[0] : -1;
				$post_note = $found ? get_the_title( $found[0] ) : '';
			}
		}
		$per    = 40;
		$result = $post_id < 0 ? array(
			'rows'  => array(),
			'total' => 0,
		) : Lekhana_Activity::query(
			array(
				'object_type' => $post_id ? 'post' : '',
				'object_id'   => $post_id,
				'user_id'     => $f['user'],
				'action'      => $f['action'],
				'since'       => $f['since'],
				'until'       => $f['until'],
				'per_page'    => $per,
				'page'        => $f['paged'],
			)
		);
		$users   = get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'fields'     => array( 'ID', 'display_name' ),
				'number'     => 300,
			)
		);
		$actions = self::actions();
		$base    = admin_url( 'admin.php?page=lekhana-activity' );
		$title   = __( 'Activity', 'lekhana-blog-manager' );
		$sub     = __( 'Who created, changed, published or removed each article, and when.', 'lekhana-blog-manager' );
		if ( $post_id > 0 ) {
			$p = get_post( $post_id );
			/* translators: %s: post title. */
			$sub = sprintf( __( 'History of “%s”.', 'lekhana-blog-manager' ), $p ? get_the_title( $p ) : '#' . $post_id );
		}
		?>
		<div class="wrap lekhana-wrap lekhana-activity">
			<?php Lekhana_Admin::header( $title, $sub ); ?>
			<form method="get" class="lekhana-card lekhana-activity__filters">
				<input type="hidden" name="page" value="lekhana-activity" />
				<div class="lekhana-toolbar">
					<label class="screen-reader-text" for="lekhana-act-post"><?php esc_html_e( 'Post', 'lekhana-blog-manager' ); ?></label>
					<input type="search" id="lekhana-act-post" name="post" value="<?php echo esc_attr( $f['post'] ); ?>" placeholder="<?php esc_attr_e( 'Post ID or title', 'lekhana-blog-manager' ); ?>" />
					<label class="screen-reader-text" for="lekhana-act-user"><?php esc_html_e( 'User', 'lekhana-blog-manager' ); ?></label>
					<select id="lekhana-act-user" name="user">
						<option value="0"><?php esc_html_e( 'Everyone', 'lekhana-blog-manager' ); ?></option>
						<?php foreach ( $users as $u ) : ?>
							<option value="<?php echo esc_attr( $u->ID ); ?>" <?php selected( $f['user'], (int) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option>
						<?php endforeach; ?>
					</select>
					<label class="screen-reader-text" for="lekhana-act-action"><?php esc_html_e( 'Action', 'lekhana-blog-manager' ); ?></label>
					<select id="lekhana-act-action" name="act">
						<option value=""><?php esc_html_e( 'All actions', 'lekhana-blog-manager' ); ?></option>
						<?php foreach ( $actions as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['action'], $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<label><span class="lekhana-muted"><?php esc_html_e( 'From', 'lekhana-blog-manager' ); ?></span> <input type="date" name="since" value="<?php echo esc_attr( $f['since'] ); ?>" /></label>
					<label><span class="lekhana-muted"><?php esc_html_e( 'to', 'lekhana-blog-manager' ); ?></span> <input type="date" name="until" value="<?php echo esc_attr( $f['until'] ); ?>" /></label>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'lekhana-blog-manager' ); ?></button>
					<?php if ( array_filter( array( $f['user'], $f['action'], $f['post'], $f['since'], $f['until'] ) ) ) : ?>
						<a class="button-link" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Clear', 'lekhana-blog-manager' ); ?></a>
					<?php endif; ?>
				</div>
				<?php if ( '' !== $post_note ) : ?>
					<p class="lekhana-help">
						<?php
						/* translators: %s: post title. */
						printf( esc_html__( 'Showing the post that best matches: %s', 'lekhana-blog-manager' ), esc_html( $post_note ) );
						?>
					</p>
				<?php endif; ?>
			</form>
			<div class="lekhana-card lekhana-card--flush">
				<?php if ( ! $result['rows'] ) : ?>
					<div class="lekhana-empty"><span class="dashicons dashicons-backup"></span><p><?php esc_html_e( 'Nothing here yet. Changes to your articles will show up in this list.', 'lekhana-blog-manager' ); ?></p></div>
				<?php else : ?>
					<table class="lekhana-table lekhana-activity__table">
						<thead><tr>
							<th><?php esc_html_e( 'When', 'lekhana-blog-manager' ); ?></th>
							<th><?php esc_html_e( 'Who', 'lekhana-blog-manager' ); ?></th>
							<th><?php esc_html_e( 'What', 'lekhana-blog-manager' ); ?></th>
							<th><?php esc_html_e( 'Article', 'lekhana-blog-manager' ); ?></th>
							<th><?php esc_html_e( 'Details', 'lekhana-blog-manager' ); ?></th>
						</tr></thead>
						<tbody>
						<?php
						foreach ( $result['rows'] as $row ) {
							self::row( $row, $actions );
						}
						?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
			<?php
			$pages = (int) ceil( $result['total'] / $per );
			if ( $pages > 1 ) {
				echo '<div class="lekhana-pages">';
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $f['paged'],
							'total'   => $pages,
						)
					)
				);
				echo '</div>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * One row of the Activity table.
	 *
	 * @param object $row     Entry.
	 * @param array  $actions Action labels.
	 */
	private static function row( $row, $actions ) {
		$time = strtotime( $row->created . ' UTC' );
		$user = $row->user_id ? get_userdata( (int) $row->user_id ) : null;
		$d    = (array) $row->details;
		$post = 'post' === $row->object_type && $row->object_id ? get_post( (int) $row->object_id ) : null;
		?>
		<tr>
			<td class="lekhana-activity__when" data-label="<?php esc_attr_e( 'When', 'lekhana-blog-manager' ); ?>">
				<span title="<?php echo esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) ); ?>">
					<?php
					/* translators: %s: time span like "5 minutes". */
					echo esc_html( sprintf( __( '%s ago', 'lekhana-blog-manager' ), human_time_diff( $time ) ) );
					?>
				</span>
			</td>
			<td data-label="<?php esc_attr_e( 'Who', 'lekhana-blog-manager' ); ?>">
				<span class="lekhana-who">
					<?php if ( $user ) : ?>
						<?php echo get_avatar( $user->ID, 24 ); ?>
						<a href="<?php echo esc_url( add_query_arg( 'user', $user->ID, admin_url( 'admin.php?page=lekhana-activity' ) ) ); ?>"><?php echo esc_html( $user->display_name ); ?></a>
					<?php else : ?>
						<span class="lekhana-who__system" aria-hidden="true">⚙</span><span class="lekhana-muted"><?php esc_html_e( 'Automatic', 'lekhana-blog-manager' ); ?></span>
					<?php endif; ?>
				</span>
			</td>
			<td data-label="<?php esc_attr_e( 'What', 'lekhana-blog-manager' ); ?>"><span class="lekhana-badge <?php echo esc_attr( self::badge( $row->action ) ); ?>"><?php echo esc_html( isset( $actions[ $row->action ] ) ? $actions[ $row->action ] : ucfirst( str_replace( '_', ' ', $row->action ) ) ); ?></span></td>
			<td data-label="<?php esc_attr_e( 'Article', 'lekhana-blog-manager' ); ?>">
				<?php if ( $post ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'post', $post->ID, admin_url( 'admin.php?page=lekhana-activity' ) ) ); ?>"><strong><?php echo esc_html( '' !== $post->post_title ? $post->post_title : __( '(no title)', 'lekhana-blog-manager' ) ); ?></strong></a>
					<?php if ( current_user_can( 'edit_post', $post->ID ) && 'trash' !== $post->post_status ) : ?>
						<a class="lekhana-muted" href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Edit', 'lekhana-blog-manager' ); ?></a>
					<?php endif; ?>
				<?php elseif ( 'post' === $row->object_type && $row->object_id ) : ?>
					<span><?php echo esc_html( isset( $d['title'] ) ? $d['title'] : '#' . $row->object_id ); ?></span> <span class="lekhana-muted"><?php esc_html_e( '(deleted)', 'lekhana-blog-manager' ); ?></span>
				<?php else : ?>
					<span class="lekhana-muted">—</span>
				<?php endif; ?>
			</td>
			<td class="lekhana-activity__details" data-label="<?php esc_attr_e( 'Details', 'lekhana-blog-manager' ); ?>">
				<?php echo esc_html( self::describe( $row ) ); ?>
				<?php if ( ! empty( $d['via'] ) ) : ?>
					<span class="lekhana-badge"><?php echo esc_html( self::via_label( $d['via'] ) ); ?></span>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * "History" box in the post editor.
	 *
	 * @param string  $post_type Post type.
	 * @param WP_Post $post      Post.
	 */
	public static function meta_box( $post_type, $post = null ) {
		if ( ! $post instanceof WP_Post || ! in_array( $post_type, Lekhana_Settings::post_types(), true ) || ! current_user_can( Lekhana_Admin::cap() ) ) {
			return;
		}
		add_meta_box( 'lekhana-history', __( 'History', 'lekhana-blog-manager' ), array( __CLASS__, 'render_box' ), $post_type, 'side', 'low' );
	}

	/**
	 * Print the History box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_box( $post ) {
		$result = Lekhana_Activity::query(
			array(
				'object_type' => 'post',
				'object_id'   => $post->ID,
				'per_page'    => 8,
			)
		);
		if ( ! $result['rows'] ) {
			echo '<p class="description">' . esc_html__( 'No changes recorded yet.', 'lekhana-blog-manager' ) . '</p>';
			return;
		}
		echo '<ul class="lekhana-history" style="margin:0">';
		foreach ( $result['rows'] as $row ) {
			$user = $row->user_id ? get_userdata( (int) $row->user_id ) : null;
			$time = strtotime( $row->created . ' UTC' );
			echo '<li style="margin:0 0 8px;padding:0 0 8px;border-bottom:1px solid #f0f0f1"><span>' . esc_html( self::describe( $row ) ) . '</span><br /><span class="description">';
			echo esc_html( $user ? $user->display_name : __( 'Automatic', 'lekhana-blog-manager' ) );
			echo ' · <span title="' . esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) ) . '">';
			/* translators: %s: time span like "5 minutes". */
			echo esc_html( sprintf( __( '%s ago', 'lekhana-blog-manager' ), human_time_diff( $time ) ) );
			echo '</span></span></li>';
		}
		echo '</ul>';
		echo '<p style="margin:0"><a href="' . esc_url( add_query_arg( 'post', $post->ID, admin_url( 'admin.php?page=lekhana-activity' ) ) ) . '">';
		/* translators: %s: number of entries. */
		echo esc_html( sprintf( _n( 'See the full history (%s entry)', 'See the full history (%s entries)', $result['total'], 'lekhana-blog-manager' ), number_format_i18n( $result['total'] ) ) );
		echo '</a></p>';
	}
}
