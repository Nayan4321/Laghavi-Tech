<?php
/**
 * Posts manager: one fast screen for every post of every Lekhana post type, with filters, search
 * scopes, sortable columns, a column chooser, inline quick edit and bulk actions (see Lekhana_Bulk).
 *
 * The table is drawn by assets/js/manager.js from the REST API (namespace lekhana/v1):
 *   GET  manager/posts      list (filters in the query string)
 *   GET  manager/ids        every ID matching the filters (for "select all N")
 *   GET  manager/post/<id>  one row
 *   POST manager/post/<id>  quick edit
 *   GET  manager/terms      term search (tags autocomplete)
 *   POST manager/prefs      columns and rows per page of the current user
 *
 * Extend it with the filters "lekhana_manager_columns", "lekhana_manager_filters",
 * "lekhana_manager_bulk_actions", "lekhana_manager_query", "lekhana_manager_row" and the JS event "lekhana:bulk".
 *
 * Linking: admin.php?page=lekhana-posts&status=draft&fresh=poor&cat=3&s=word&scope=title … opens filtered.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Manager.
 */
class Lekhana_Manager {

	const SLUG  = 'lekhana-posts';
	const PREFS = 'lekhana_manager_prefs';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'posts_search', array( __CLASS__, 'search_scope' ), 10, 2 );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Posts manager', 'lekhana-blog-manager' ), __( 'Posts manager', 'lekhana-blog-manager' ), '', array( __CLASS__, 'page' ), 10 );
	}

	/**
	 * Can the current user use the manager?
	 *
	 * @return bool
	 */
	public static function can() {
		return current_user_can( Lekhana_Admin::cap() );
	}

	/* ------------------------------------------------------------------ */
	/* Definitions                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Freshness bands: key => [label, min, max, color].
	 *
	 * @return array
	 */
	public static function fresh_bands() {
		if ( class_exists( 'Lekhana_Freshness' ) && method_exists( 'Lekhana_Freshness', 'bands' ) ) {
			return Lekhana_Freshness::bands();
		}
		return array(
			'good' => array( __( 'Fresh', 'lekhana-blog-manager' ), 80, 100, '#12b76a' ),
			'fair' => array( __( 'Needs a look', 'lekhana-blog-manager' ), 50, 79, '#f79009' ),
			'poor' => array( __( 'Needs work', 'lekhana-blog-manager' ), 0, 49, '#f04438' ),
		);
	}

	/**
	 * Taxonomies used by the managed post types (with a UI).
	 *
	 * @return WP_Taxonomy[] name => object
	 */
	public static function taxonomies() {
		$out = array();
		foreach ( Lekhana_Settings::post_types() as $type ) {
			foreach ( get_object_taxonomies( $type, 'objects' ) as $tax ) {
				if ( $tax->show_ui && 'post_format' !== $tax->name ) {
					$out[ $tax->name ] = $tax;
				}
			}
		}
		return $out;
	}

	/**
	 * Columns: key => [label, sort (orderby key or ''), default (shown by default), fixed (cannot hide)].
	 *
	 * @return array
	 */
	public static function columns() {
		$cols = array(
			'title'    => array(
				'label'   => __( 'Title', 'lekhana-blog-manager' ),
				'sort'    => 'title',
				'default' => true,
				'fixed'   => true,
			),
			'type'     => array(
				'label'   => __( 'Type', 'lekhana-blog-manager' ),
				'sort'    => 'type',
				'default' => count( Lekhana_Settings::post_types() ) > 1,
			),
			'status'   => array(
				'label'   => __( 'Status', 'lekhana-blog-manager' ),
				'sort'    => '',
				'default' => true,
			),
			'author'   => array(
				'label'   => __( 'Author', 'lekhana-blog-manager' ),
				'sort'    => 'author',
				'default' => true,
			),
		);
		foreach ( self::taxonomies() as $name => $tax ) {
			$cols[ 'tax:' . $name ] = array(
				'label'   => $tax->labels->name,
				'sort'    => '',
				'default' => in_array( $name, array( 'category', 'post_tag' ), true ),
			);
		}
		$cols += array(
			'date'     => array(
				'label'   => __( 'Date', 'lekhana-blog-manager' ),
				'sort'    => 'date',
				'default' => true,
			),
			'modified' => array(
				'label'   => __( 'Last changed', 'lekhana-blog-manager' ),
				'sort'    => 'modified',
				'default' => false,
			),
			'fresh'    => array(
				'label'   => __( 'Freshness', 'lekhana-blog-manager' ),
				'sort'    => 'fresh',
				'default' => true,
			),
			'layout'   => array(
				'label'   => __( 'Layout', 'lekhana-blog-manager' ),
				'sort'    => '',
				'default' => false,
			),
			'expires'  => array(
				'label'   => __( 'Expires', 'lekhana-blog-manager' ),
				'sort'    => 'expires',
				'default' => true,
			),
			'comments' => array(
				'label'   => __( 'Comments', 'lekhana-blog-manager' ),
				'sort'    => 'comments',
				'default' => false,
			),
			'words'    => array(
				'label'   => __( 'Words', 'lekhana-blog-manager' ),
				'sort'    => '',
				'default' => false,
			),
			'id'       => array(
				'label'   => __( 'ID', 'lekhana-blog-manager' ),
				'sort'    => 'id',
				'default' => false,
			),
		);
		/**
		 * Posts manager columns. Add one as key => array( 'label', 'sort' => '' (or an orderby
		 * handled in "lekhana_manager_query"), 'default' => bool, 'render' => callback( WP_Post ): HTML ).
		 *
		 * @param array $cols Columns.
		 */
		$cols = (array) apply_filters( 'lekhana_manager_columns', $cols );
		foreach ( $cols as $k => $c ) {
			$cols[ $k ] = wp_parse_args(
				(array) $c,
				array(
					'label'   => $k,
					'sort'    => '',
					'default' => false,
					'fixed'   => false,
					'render'  => null,
				)
			);
		}
		return $cols;
	}

	/**
	 * Extra filters from add-ons: key => [label, type select|text, options].
	 *
	 * @return array
	 */
	public static function extra_filters() {
		/**
		 * Extra posts manager filters. key => array( 'label' => Text, 'type' => 'select'|'text',
		 * 'options' => array( value => label ) ). The value arrives in "lekhana_manager_query" as $params['x'][ key ].
		 *
		 * @param array $filters Filters.
		 */
		$list = (array) apply_filters( 'lekhana_manager_filters', array() );
		$out  = array();
		foreach ( $list as $k => $f ) {
			$k = sanitize_key( $k );
			if ( '' === $k || ! is_array( $f ) ) {
				continue;
			}
			$opts = array();
			foreach ( isset( $f['options'] ) ? (array) $f['options'] : array() as $v => $l ) {
				$opts[] = array(
					'value' => (string) $v,
					'label' => (string) $l,
				);
			}
			$out[] = array(
				'key'     => $k,
				'label'   => isset( $f['label'] ) ? (string) $f['label'] : $k,
				'type'    => isset( $f['type'] ) && 'text' === $f['type'] ? 'text' : 'select',
				'options' => $opts,
			);
		}
		return $out;
	}

	/**
	 * Bulk actions in the bar (Pro adds more): key => [label, group, confirm].
	 *
	 * @return array
	 */
	public static function bulk_actions() {
		$list = array(
			'edit'      => array(
				'label' => __( 'Edit', 'lekhana-blog-manager' ),
				'group' => 'main',
				'icon'  => 'edit',
			),
			'schedule'  => array(
				'label' => __( 'Schedule', 'lekhana-blog-manager' ),
				'group' => 'main',
				'icon'  => 'calendar-alt',
			),
			'status'    => array(
				'label' => __( 'Status', 'lekhana-blog-manager' ),
				'group' => 'main',
				'icon'  => 'post-status',
			),
			'duplicate' => array(
				'label' => __( 'Duplicate', 'lekhana-blog-manager' ),
				'group' => 'main',
				'icon'  => 'admin-page',
			),
		);
		/**
		 * Posts manager bulk actions. Add one as key => array( 'label' => Text, 'group' => 'more',
		 * 'confirm' => optional question ). When chosen, the JS event "lekhana:bulk" fires on document
		 * (detail: action, label, count, ids() → Promise, run( args ) → Promise); call
		 * event.preventDefault() to show your own dialog, then call detail.run( args ). If nobody
		 * handles it, the selected posts are sent in batches to POST lekhana/v1/bulk and processed
		 * with the "lekhana_bulk_apply" filter.
		 *
		 * @param array $list Actions.
		 */
		$list = (array) apply_filters( 'lekhana_manager_bulk_actions', $list );
		$out  = array();
		foreach ( $list as $k => $a ) {
			if ( is_string( $a ) ) {
				$a = array( 'label' => $a );
			}
			$out[] = array(
				'key'     => sanitize_key( $k ),
				'label'   => isset( $a['label'] ) ? (string) $a['label'] : $k,
				'group'   => isset( $a['group'] ) ? (string) $a['group'] : 'more',
				'icon'    => isset( $a['icon'] ) ? sanitize_html_class( $a['icon'] ) : 'admin-generic',
				'confirm' => isset( $a['confirm'] ) ? (string) $a['confirm'] : '',
			);
		}
		return $out;
	}

	/**
	 * The current user's preferences.
	 *
	 * @return array columns, per_page
	 */
	public static function prefs() {
		$p    = get_user_meta( get_current_user_id(), self::PREFS, true );
		$p    = is_array( $p ) ? $p : array();
		$cols = self::columns();
		if ( empty( $p['columns'] ) || ! is_array( $p['columns'] ) ) {
			$p['columns'] = array_keys( wp_list_filter( $cols, array( 'default' => true ) ) );
		}
		$p['columns']  = array_values( array_intersect( $p['columns'], array_keys( $cols ) ) );
		$p['per_page'] = isset( $p['per_page'] ) && in_array( (int) $p['per_page'], array( 20, 50, 100, 200 ), true ) ? (int) $p['per_page'] : 20;
		return $p;
	}

	/* ------------------------------------------------------------------ */
	/* Screen                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Scripts and styles.
	 */
	public static function assets() {
		if ( ! Lekhana_Admin::is_screen( array( self::SLUG ) ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'lekhana-manager', LEKHANA_URL . 'assets/css/manager.css', array( 'lekhana-admin' ), lekhana_asset_version( 'assets/css/manager.css' ) );
		wp_enqueue_script( 'lekhana-manager', LEKHANA_URL . 'assets/js/manager.js', array( 'lekhana-admin' ), lekhana_asset_version( 'assets/js/manager.js' ), true );
		$params = self::params_from_request();
		$first  = self::list_data( $params );
		wp_add_inline_script( 'lekhana-manager', 'window.lekhanaManager=' . wp_json_encode( self::config() ) . ';window.lekhanaManagerFirst=' . wp_json_encode( array( 'params' => $params, 'data' => $first ) ) . ';', 'before' );
	}

	/**
	 * Filters from the address bar (for links from other screens).
	 *
	 * @return array
	 */
	private static function params_from_request() {
		$keys = array( 'type', 'status', 'author', 'cat', 'tag', 'tax', 'term', 'date_from', 'date_to', 'date_field', 'thumb', 'fresh', 'layout', 'meta_key', 'meta_compare', 'meta_value', 's', 'scope', 'orderby', 'order', 'paged', 'expiring', 'ids' );
		$in   = array();
		foreach ( $keys as $k ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
			if ( isset( $_GET[ $k ] ) && ! is_array( $_GET[ $k ] ) ) {
				$in[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
			}
		}
		$p             = self::clean_params( $in );
		$p['per_page'] = self::prefs()['per_page'];
		return $p;
	}

	/**
	 * Cached config.
	 *
	 * @var array|null
	 */
	private static $config = null;

	/**
	 * Everything the screen and its script need.
	 *
	 * @return array
	 */
	public static function config() {
		if ( null !== self::$config ) {
			return self::$config;
		}
		$types = array();
		foreach ( Lekhana_Settings::post_types() as $t ) {
			$o = get_post_type_object( $t );
			if ( ! $o ) {
				continue;
			}
			$types[] = array(
				'key'      => $t,
				'label'    => $o->labels->name,
				'singular' => $o->labels->singular_name,
				'new'      => current_user_can( $o->cap->create_posts ) ? admin_url( 'post-new.php?post_type=' . $t ) : '',
				'taxes'    => array_values( array_intersect( get_object_taxonomies( $t ), array_keys( self::taxonomies() ) ) ),
				'thumb'    => post_type_supports( $t, 'thumbnail' ),
				'excerpt'  => post_type_supports( $t, 'excerpt' ),
				'formats'  => post_type_supports( $t, 'post-formats' ),
				'sticky'   => 'post' === $t,
				'author'   => post_type_supports( $t, 'author' ),
			);
		}
		$taxes = array();
		foreach ( self::taxonomies() as $name => $tax ) {
			$item = array(
				'key'      => $name,
				'label'    => $tax->labels->name,
				'singular' => $tax->labels->singular_name,
				'hier'     => (bool) $tax->hierarchical,
				'terms'    => array(),
			);
			$terms = get_terms(
				array(
					'taxonomy'   => $name,
					'hide_empty' => false,
					'number'     => $tax->hierarchical ? 1000 : 300,
					'orderby'    => $tax->hierarchical ? 'name' : 'count',
					'order'      => $tax->hierarchical ? 'ASC' : 'DESC',
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $t ) {
					$item['terms'][] = array(
						'id'     => (int) $t->term_id,
						'name'   => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
						'parent' => (int) $t->parent,
						'count'  => (int) $t->count,
					);
				}
			}
			$taxes[] = $item;
		}
		$authors = array();
		foreach ( get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'fields'     => array( 'ID', 'display_name' ),
				'number'     => 500,
				'orderby'    => 'display_name',
			)
		) as $u ) {
			$authors[] = array(
				'id'   => (int) $u->ID,
				'name' => $u->display_name,
			);
		}
		$statuses = array();
		foreach ( Lekhana_Statuses::all() as $k => $s ) {
			$statuses[] = array(
				'key'   => $k,
				'label' => $s['label'],
				'color' => $s['color'],
				'core'  => ! empty( $s['core'] ),
			);
		}
		$layouts = array();
		foreach ( Lekhana_Layouts::single() as $k => $l ) {
			$layouts[] = array(
				'key'   => $k,
				'label' => $l['label'],
			);
		}
		$bands = array();
		foreach ( self::fresh_bands() as $k => $b ) {
			$bands[] = array(
				'key'   => $k,
				'label' => $b[0],
				'color' => $b[3],
			);
		}
		$cols = array();
		foreach ( self::columns() as $k => $c ) {
			$cols[] = array(
				'key'     => $k,
				'label'   => $c['label'],
				'sort'    => $c['sort'],
				'default' => (bool) $c['default'],
				'fixed'   => (bool) $c['fixed'],
			);
		}
		$expire = array();
		foreach ( Lekhana_Expire::actions() as $k => $a ) {
			$expire[] = array(
				'key'   => $k,
				'label' => $a['label'],
				'value' => $a['value'],
			);
		}
		$formats = array();
		foreach ( get_post_format_strings() as $k => $l ) {
			$formats[] = array(
				'key'   => $k,
				'label' => $l,
			);
		}
		self::$config = array(
			'types'      => $types,
			'taxes'      => $taxes,
			'authors'    => $authors,
			'statuses'   => $statuses,
			'layouts'    => $layouts,
			'bands'      => $bands,
			'columns'    => $cols,
			'filters'    => self::extra_filters(),
			'bulk'       => self::bulk_actions(),
			'expire'     => $expire,
			'formats'    => $formats,
			'prefs'      => self::prefs(),
			'user'       => get_current_user_id(),
			'canOthers'  => current_user_can( 'edit_others_posts' ),
			'canDelete'  => current_user_can( 'delete_others_posts' ),
			'canTypes'   => current_user_can( 'manage_options' ),
			'activity'   => admin_url( 'admin.php?page=lekhana-activity' ),
			'typesUrl'   => admin_url( 'admin.php?page=lekhana-post-types' ),
			'now'        => current_time( 'Y-m-d\TH:i' ),
			'gmtOffset'  => (float) get_option( 'gmt_offset' ),
			'weekStart'  => (int) get_option( 'start_of_week', 1 ),
			'batch'      => (int) apply_filters( 'lekhana_bulk_batch_size', 20 ),
			'i18n'       => self::strings(),
		);
		return self::$config;
	}

	/**
	 * Texts used by the script.
	 *
	 * @return array
	 */
	private static function strings() {
		return array(
			'all'            => __( 'All', 'lekhana-blog-manager' ),
			'trash'          => __( 'Trash', 'lekhana-blog-manager' ),
			'allTypes'       => __( 'All types', 'lekhana-blog-manager' ),
			'search'         => __( 'Search posts…', 'lekhana-blog-manager' ),
			'noTitle'        => __( '(no title)', 'lekhana-blog-manager' ),
			'edit'           => __( 'Edit', 'lekhana-blog-manager' ),
			'quickEdit'      => __( 'Quick edit', 'lekhana-blog-manager' ),
			'view'           => __( 'View', 'lekhana-blog-manager' ),
			'preview'        => __( 'Preview', 'lekhana-blog-manager' ),
			'duplicate'      => __( 'Duplicate', 'lekhana-blog-manager' ),
			'history'        => __( 'History', 'lekhana-blog-manager' ),
			'toTrash'        => __( 'Trash', 'lekhana-blog-manager' ),
			'restore'        => __( 'Restore', 'lekhana-blog-manager' ),
			'deleteForever'  => __( 'Delete permanently', 'lekhana-blog-manager' ),
			'sticky'         => __( 'Sticky', 'lekhana-blog-manager' ),
			'notScored'      => __( 'Not scored yet', 'lekhana-blog-manager' ),
			'defaultLayout'  => __( 'Default', 'lekhana-blog-manager' ),
			'never'          => '—',
			'empty'          => __( 'No posts match these filters.', 'lekhana-blog-manager' ),
			'emptyAll'       => __( 'No posts yet.', 'lekhana-blog-manager' ),
			'clearFilters'   => __( 'Clear all filters', 'lekhana-blog-manager' ),
			'loadFailed'     => __( 'The list could not be loaded. Please try again.', 'lekhana-blog-manager' ),
			/* translators: %s: number of posts. */
			'nPosts'         => __( '%s posts', 'lekhana-blog-manager' ),
			/* translators: %s: number of posts. */
			'onePost'        => __( '%s post', 'lekhana-blog-manager' ),
			/* translators: %s: number of selected posts. */
			'nSelected'      => __( '%s selected', 'lekhana-blog-manager' ),
			/* translators: %s: number of posts on this page. */
			'pageSelected'   => __( 'All %s posts on this page are selected.', 'lekhana-blog-manager' ),
			/* translators: %s: number of posts matching the filters. */
			'selectAllN'     => __( 'Select all %s matching posts', 'lekhana-blog-manager' ),
			/* translators: %s: number of posts matching the filters. */
			'allNSelected'   => __( 'All %s matching posts are selected.', 'lekhana-blog-manager' ),
			'clearSelection' => __( 'Clear selection', 'lekhana-blog-manager' ),
			/* translators: 1: first row number, 2: last row number, 3: total. */
			'showing'        => __( '%1$s–%2$s of %3$s', 'lekhana-blog-manager' ),
			'perPage'        => __( 'per page', 'lekhana-blog-manager' ),
			'prev'           => __( 'Previous page', 'lekhana-blog-manager' ),
			'next'           => __( 'Next page', 'lekhana-blog-manager' ),
			/* translators: 1: current page, 2: number of pages. */
			'pageOf'         => __( 'Page %1$s of %2$s', 'lekhana-blog-manager' ),
			'saved'          => __( 'Saved.', 'lekhana-blog-manager' ),
			'save'           => __( 'Save', 'lekhana-blog-manager' ),
			'cancel'         => __( 'Cancel', 'lekhana-blog-manager' ),
			'close'          => __( 'Close', 'lekhana-blog-manager' ),
			'apply'          => __( 'Apply', 'lekhana-blog-manager' ),
			'error'          => __( 'Something went wrong. Please try again.', 'lekhana-blog-manager' ),
			/* translators: %s: time span like "3 days". */
			'inTime'         => __( 'in %s', 'lekhana-blog-manager' ),
			'overdue'        => __( 'due now', 'lekhana-blog-manager' ),
			/* translators: %s: time span like "3 days". */
			'agoTime'        => __( '%s ago', 'lekhana-blog-manager' ),
			'minute'         => __( 'min', 'lekhana-blog-manager' ),
			'hour'           => __( 'h', 'lekhana-blog-manager' ),
			'day'            => __( 'd', 'lekhana-blog-manager' ),
			'working'        => __( 'Working…', 'lekhana-blog-manager' ),
			/* translators: 1: posts done, 2: total posts. */
			'progress'       => __( '%1$s of %2$s done', 'lekhana-blog-manager' ),
			/* translators: %s: number of posts. */
			'doneN'          => __( 'Done: %s posts changed.', 'lekhana-blog-manager' ),
			/* translators: %s: number of posts. */
			'failedN'        => __( '%s could not be changed:', 'lekhana-blog-manager' ),
			'stopped'        => __( 'Stopped. The posts already done keep their changes.', 'lekhana-blog-manager' ),
			'stop'           => __( 'Stop', 'lekhana-blog-manager' ),
			'collecting'     => __( 'Collecting the posts…', 'lekhana-blog-manager' ),
			/* translators: %s: number of posts. */
			'confirmDelete'  => __( 'Delete %s posts permanently? This cannot be undone.', 'lekhana-blog-manager' ),
			/* translators: %s: post title. */
			'confirmDelete1' => __( 'Delete “%s” permanently? This cannot be undone.', 'lekhana-blog-manager' ),
			'pickImage'      => __( 'Choose featured image', 'lekhana-blog-manager' ),
			'useImage'       => __( 'Use this image', 'lekhana-blog-manager' ),
			'removeImage'    => __( 'Remove', 'lekhana-blog-manager' ),
			'noImage'        => __( 'No image', 'lekhana-blog-manager' ),
			'filters'        => __( 'Filters', 'lekhana-blog-manager' ),
			'columns'        => __( 'Columns', 'lekhana-blog-manager' ),
			'any'            => __( 'Any', 'lekhana-blog-manager' ),
			'none'           => __( 'None', 'lekhana-blog-manager' ),
			'noChange'       => __( '— No change —', 'lekhana-blog-manager' ),
			'planEmpty'      => __( 'Choose a start date in the future.', 'lekhana-blog-manager' ),
			/* translators: %s: number of more posts. */
			'andMore'        => __( '…and %s more', 'lekhana-blog-manager' ),
			'pickAction'     => __( 'Choose what to change.', 'lekhana-blog-manager' ),
			'copySuffix'     => __( '(Copy)', 'lekhana-blog-manager' ),
			'searchTerms'    => __( 'Search…', 'lekhana-blog-manager' ),
			'hasImage'       => __( 'Has featured image', 'lekhana-blog-manager' ),
			'noFeatured'     => __( 'No featured image', 'lekhana-blog-manager' ),
			'expiring'       => __( 'Has an expiry date', 'lekhana-blog-manager' ),
			'scopeTitle'     => __( 'Title', 'lekhana-blog-manager' ),
			'scopeContent'   => __( 'Content', 'lekhana-blog-manager' ),
			'scopeBoth'      => __( 'Title and content', 'lekhana-blog-manager' ),
			'scopeAuthor'    => __( 'Author name', 'lekhana-blog-manager' ),
			'scopeTerms'     => __( 'Category or tag name', 'lekhana-blog-manager' ),
			'scopeMeta'      => __( 'Custom field value', 'lekhana-blog-manager' ),
			'from'           => __( 'From', 'lekhana-blog-manager' ),
			'to'             => __( 'to', 'lekhana-blog-manager' ),
			'notScheduled'   => __( 'Not published yet', 'lekhana-blog-manager' ),
			'lastModified'   => __( 'Last changed', 'lekhana-blog-manager' ),
			'published'      => __( 'Published', 'lekhana-blog-manager' ),
			'scheduledFor'   => __( 'Scheduled', 'lekhana-blog-manager' ),
			'idsHelp'        => __( 'Showing chosen posts only.', 'lekhana-blog-manager' ),
			'allSel'         => __( 'Select all posts on this page', 'lekhana-blog-manager' ),
			'more'           => __( 'More', 'lekhana-blog-manager' ),
			'slug'           => __( 'Slug', 'lekhana-blog-manager' ),
			'excerpt'        => __( 'Excerpt', 'lekhana-blog-manager' ),
			'format'         => __( 'Format', 'lekhana-blog-manager' ),
			'image'          => __( 'Featured image', 'lekhana-blog-manager' ),
			'password'       => __( 'Password protected', 'lekhana-blog-manager' ),
		);
	}

	/**
	 * Print the screen (the script fills it).
	 */
	public static function page() {
		if ( ! self::can() ) {
			return;
		}
		$types   = Lekhana_Settings::post_types();
		$actions = '';
		$first   = get_post_type_object( $types[0] );
		if ( $first && current_user_can( $first->cap->create_posts ) ) {
			$actions .= '<a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php?post_type=' . $types[0] ) ) . '">' . esc_html( $first->labels->add_new_item ) . '</a>';
		}
		echo '<div class="wrap lekhana-wrap lekhana-mgr-wrap">';
		Lekhana_Admin::header( __( 'Posts manager', 'lekhana-blog-manager' ), __( 'Find, edit, schedule and tidy up all your articles from one place.', 'lekhana-blog-manager' ), $actions );
		include LEKHANA_DIR . 'templates/manager-screen.php';
		echo '</div>';
	}

	/* ------------------------------------------------------------------ */
	/* Query                                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * Clean list parameters.
	 *
	 * @param array $in Raw.
	 * @return array
	 */
	public static function clean_params( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$types = Lekhana_Settings::post_types();
		$get   = static function ( $k, $d = '' ) use ( $in ) {
			return isset( $in[ $k ] ) && ! is_array( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : $d;
		};
		$p                 = array();
		$p['type']         = in_array( $get( 'type' ), $types, true ) ? $get( 'type' ) : '';
		$status            = sanitize_key( $get( 'status' ) );
		$p['status']       = ( Lekhana_Statuses::valid( $status ) || 'trash' === $status ) ? $status : '';
		$p['author']       = absint( $get( 'author' ) );
		$p['cat']          = absint( $get( 'cat' ) );
		$p['tag']          = absint( $get( 'tag' ) );
		$tax               = sanitize_key( $get( 'tax' ) );
		$p['tax']          = taxonomy_exists( $tax ) ? $tax : '';
		$p['term']         = $p['tax'] ? absint( $get( 'term' ) ) : 0;
		$p['date_from']    = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $get( 'date_from' ) ) ? $get( 'date_from' ) : '';
		$p['date_to']      = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $get( 'date_to' ) ) ? $get( 'date_to' ) : '';
		$p['date_field']   = 'modified' === $get( 'date_field' ) ? 'modified' : 'date';
		$p['thumb']        = in_array( $get( 'thumb' ), array( 'has', 'none' ), true ) ? $get( 'thumb' ) : '';
		$p['fresh']        = in_array( $get( 'fresh' ), array_merge( array_keys( self::fresh_bands() ), array( 'none' ) ), true ) ? $get( 'fresh' ) : '';
		$layout            = sanitize_key( $get( 'layout' ) );
		$p['layout']       = ( 'default' === $layout || Lekhana_Layouts::exists( $layout, 'single' ) ) ? $layout : '';
		$p['meta_key']     = substr( sanitize_text_field( $get( 'meta_key' ) ), 0, 190 ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A filter parameter, not a query.
		$p['meta_compare'] = in_array( $get( 'meta_compare' ), array( 'exists', 'not_exists', 'eq', 'neq', 'like', 'gt', 'lt' ), true ) ? $get( 'meta_compare' ) : 'exists';
		$p['meta_value']   = sanitize_text_field( $get( 'meta_value' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- A filter parameter, not a query.
		$p['s']            = sanitize_text_field( $get( 's' ) );
		$p['scope']        = in_array( $get( 'scope' ), array( 'title', 'content', 'both', 'author', 'terms', 'meta' ), true ) ? $get( 'scope' ) : 'title';
		$p['expiring']     = $get( 'expiring' ) ? 1 : 0;
		$p['ids']          = implode( ',', array_slice( array_filter( array_map( 'absint', explode( ',', $get( 'ids' ) ) ) ), 0, 500 ) );
		$cols              = self::columns();
		$sorts             = array_filter( wp_list_pluck( $cols, 'sort' ) );
		$p['orderby']      = in_array( $get( 'orderby' ), $sorts, true ) ? $get( 'orderby' ) : 'date';
		$p['order']        = 'asc' === strtolower( $get( 'order' ) ) ? 'asc' : 'desc';
		$p['paged']        = max( 1, absint( $get( 'paged', '1' ) ) );
		$per               = absint( $get( 'per_page', '20' ) );
		$p['per_page']     = in_array( $per, array( 20, 50, 100, 200 ), true ) ? $per : 20;
		$x                 = array();
		$raw_x             = isset( $in['x'] ) && is_array( $in['x'] ) ? $in['x'] : array();
		foreach ( self::extra_filters() as $f ) {
			if ( isset( $raw_x[ $f['key'] ] ) && '' !== $raw_x[ $f['key'] ] ) {
				$x[ $f['key'] ] = sanitize_text_field( (string) $raw_x[ $f['key'] ] );
			}
		}
		$p['x'] = $x;
		return $p;
	}

	/**
	 * Parameters from a REST request.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	private static function rest_params( $r ) {
		return self::clean_params( $r->get_params() );
	}

	/**
	 * WP_Query arguments for list parameters.
	 *
	 * @param array $p Clean parameters.
	 * @return array
	 */
	public static function query_args( $p ) {
		$types = '' !== $p['type'] ? array( $p['type'] ) : Lekhana_Settings::post_types();
		$args  = array(
			'post_type'           => $types,
			'post_status'         => '' !== $p['status'] ? $p['status'] : Lekhana_Statuses::listed(),
			'posts_per_page'      => $p['per_page'],
			'paged'               => $p['paged'],
			'ignore_sticky_posts' => true,
			'suppress_filters'    => false,
			'lekhana_manager'       => 1,
		);
		$tax_q  = array();
		$meta_q = array();
		if ( $p['author'] ) {
			$args['author'] = $p['author'];
		}
		if ( $p['cat'] ) {
			$tax_q[] = array(
				'taxonomy' => 'category',
				'terms'    => array( $p['cat'] ),
			);
		}
		if ( $p['tag'] ) {
			$tax_q[] = array(
				'taxonomy' => 'post_tag',
				'terms'    => array( $p['tag'] ),
			);
		}
		if ( $p['tax'] && $p['term'] ) {
			$tax_q[] = array(
				'taxonomy' => $p['tax'],
				'terms'    => array( $p['term'] ),
			);
		}
		if ( $p['date_from'] || $p['date_to'] ) {
			$dq = array(
				'inclusive' => true,
				'column'    => 'modified' === $p['date_field'] ? 'post_modified' : 'post_date',
			);
			if ( $p['date_from'] ) {
				$dq['after'] = $p['date_from'] . ' 00:00:00';
			}
			if ( $p['date_to'] ) {
				$dq['before'] = $p['date_to'] . ' 23:59:59';
			}
			$args['date_query'] = array( $dq );
		}
		if ( 'has' === $p['thumb'] ) {
			$meta_q[] = array(
				'key'     => '_thumbnail_id',
				'value'   => 0,
				'compare' => '>',
				'type'    => 'NUMERIC',
			);
		} elseif ( 'none' === $p['thumb'] ) {
			$meta_q[] = array(
				'relation' => 'OR',
				array(
					'key'     => '_thumbnail_id',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_thumbnail_id',
					'value' => array( '', '0' ),
					'compare' => 'IN',
				),
			);
		}
		if ( '' !== $p['fresh'] ) {
			if ( 'none' === $p['fresh'] ) {
				$meta_q[] = array(
					'key'     => '_lekhana_fresh',
					'compare' => 'NOT EXISTS',
				);
			} else {
				$b        = self::fresh_bands()[ $p['fresh'] ];
				$meta_q[] = array(
					'key'     => '_lekhana_fresh',
					'value'   => array( (int) $b[1], (int) $b[2] ),
					'compare' => 'BETWEEN',
					'type'    => 'NUMERIC',
				);
			}
		}
		if ( 'default' === $p['layout'] ) {
			$meta_q[] = array(
				'relation' => 'OR',
				array(
					'key'     => '_lekhana_layout',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_lekhana_layout',
					'value' => '',
				),
			);
		} elseif ( '' !== $p['layout'] ) {
			$meta_q[] = array(
				'key'   => '_lekhana_layout',
				'value' => $p['layout'],
			);
		}
		if ( '' !== $p['meta_key'] ) {
			$map = array(
				'eq'   => '=',
				'neq'  => '!=',
				'like' => 'LIKE',
				'gt'   => '>',
				'lt'   => '<',
			);
			if ( 'exists' === $p['meta_compare'] ) {
				$meta_q[] = array(
					'key'     => $p['meta_key'],
					'compare' => 'EXISTS',
				);
			} elseif ( 'not_exists' === $p['meta_compare'] ) {
				$meta_q[] = array(
					'key'     => $p['meta_key'],
					'compare' => 'NOT EXISTS',
				);
			} else {
				$clause = array(
					'key'     => $p['meta_key'],
					'value'   => $p['meta_value'],
					'compare' => $map[ $p['meta_compare'] ],
				);
				if ( in_array( $p['meta_compare'], array( 'gt', 'lt' ), true ) && is_numeric( $p['meta_value'] ) ) {
					$clause['type'] = 'NUMERIC';
				}
				$meta_q[] = $clause;
			}
		}
		if ( $p['expiring'] ) {
			$meta_q[] = array(
				'key'     => Lekhana_Expire::AT,
				'compare' => 'EXISTS',
			);
		}
		if ( '' !== $p['ids'] ) {
			$args['post__in'] = array_map( 'intval', explode( ',', $p['ids'] ) );
		}
		// Search.
		if ( '' !== $p['s'] ) {
			switch ( $p['scope'] ) {
				case 'author':
					$users = get_users(
						array(
							'search'         => '*' . $p['s'] . '*',
							'search_columns' => array( 'display_name', 'user_login', 'user_nicename', 'user_email' ),
							'fields'         => 'ID',
							'number'         => 200,
						)
					);
					$args['author__in'] = $users ? array_map( 'intval', $users ) : array( 0 );
					break;
				case 'meta':
					$meta_q[] = array(
						'value'   => $p['s'],
						'compare' => 'LIKE',
					);
					break;
				case 'terms':
					$names = array_keys( self::taxonomies() );
					$terms = $names ? get_terms(
						array(
							'taxonomy'   => $names,
							'name__like' => $p['s'],
							'hide_empty' => false,
							'number'     => 200,
						)
					) : array();
					$by    = array( 'relation' => 'OR' );
					foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
						$by[] = array(
							'taxonomy'         => $t->taxonomy,
							'terms'            => array( (int) $t->term_id ),
							'include_children' => false,
						);
					}
					if ( count( $by ) > 1 ) {
						$tax_q[] = $by;
					} else {
						$args['post__in'] = array( 0 );
					}
					break;
				default:
					$args['s']           = $p['s'];
					$args['lekhana_scope'] = $p['scope'];
			}
		}
		// Sort.
		$order = strtoupper( $p['order'] );
		switch ( $p['orderby'] ) {
			case 'title':
				$args['orderby'] = array(
					'title' => $order,
					'ID'    => $order,
				);
				break;
			case 'modified':
				$args['orderby'] = array(
					'modified' => $order,
					'ID'       => $order,
				);
				break;
			case 'author':
				$args['orderby'] = array(
					'author' => $order,
					'date'   => 'DESC',
				);
				break;
			case 'comments':
				$args['orderby'] = array(
					'comment_count' => $order,
					'date'          => 'DESC',
				);
				break;
			case 'type':
				$args['orderby'] = array(
					'type' => $order,
					'date' => 'DESC',
				);
				break;
			case 'id':
				$args['orderby'] = array( 'ID' => $order );
				break;
			case 'fresh':
			case 'expires':
				$key      = 'fresh' === $p['orderby'] ? '_lekhana_fresh' : Lekhana_Expire::AT;
				$meta_q[] = array(
					'relation'    => 'OR',
					'lekhana_sort'  => array(
						'key'     => $key,
						'compare' => 'EXISTS',
						'type'    => 'NUMERIC',
					),
					'lekhana_nosort' => array(
						'key'     => $key,
						'compare' => 'NOT EXISTS',
					),
				);
				$args['orderby']    = array(
					'lekhana_sort' => $order,
					'date'       => 'DESC',
				);
				break;
			default:
				$args['orderby'] = array(
					'date' => $order,
					'ID'   => $order,
				);
		}
		if ( $tax_q ) {
			$args['tax_query'] = array_merge( array( 'relation' => 'AND' ), $tax_q ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Admin list filters chosen by the user.
		}
		if ( $meta_q ) {
			$args['meta_query'] = array_merge( array( 'relation' => 'AND' ), $meta_q ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin list filters chosen by the user.
		}
		/**
		 * Posts manager query (add-ons apply their filters, columns sorting and extra parameters here).
		 *
		 * @param array $args WP_Query arguments.
		 * @param array $p    Clean list parameters (extra filters in $p['x']).
		 */
		return (array) apply_filters( 'lekhana_manager_query', $args, $p );
	}

	/**
	 * Search only the title or only the content.
	 *
	 * @param string   $search SQL.
	 * @param WP_Query $q      Query.
	 * @return string
	 */
	public static function search_scope( $search, $q ) {
		$scope = $q->get( 'lekhana_scope' );
		if ( ! $scope || 'both' === $scope || '' === (string) $q->get( 's' ) ) {
			return $search;
		}
		global $wpdb;
		$col  = 'content' === $scope ? 'post_content' : 'post_title';
		$word = (string) $q->get( 's' );
		$like = '%' . $wpdb->esc_like( $word ) . '%';
		$sql  = $wpdb->prepare( " AND ({$wpdb->posts}.{$col} LIKE %s) ", $like ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The column is one of two fixed names.
		return $sql;
	}

	/**
	 * List data.
	 *
	 * @param array $p Clean parameters.
	 * @return array rows, total, pages, counts
	 */
	public static function list_data( $p ) {
		$q = new WP_Query( self::query_args( $p ) );
		if ( $q->posts ) {
			update_post_thumbnail_cache( $q );
			cache_users( wp_list_pluck( $q->posts, 'post_author' ) );
		}
		$rows = array();
		foreach ( $q->posts as $post ) {
			$rows[] = self::row( $post );
		}
		return array(
			'rows'   => $rows,
			'total'  => (int) $q->found_posts,
			'pages'  => (int) $q->max_num_pages,
			'counts' => self::counts( $p['type'] ),
		);
	}

	/**
	 * Posts per status (for the tabs).
	 *
	 * @param string $type One type or '' for all.
	 * @return array status => count, plus "all"
	 */
	public static function counts( $type = '' ) {
		$types  = '' !== $type ? array( $type ) : Lekhana_Settings::post_types();
		$listed = Lekhana_Statuses::listed();
		$out    = array( 'all' => 0 );
		foreach ( array_merge( $listed, array( 'trash' ) ) as $s ) {
			$out[ $s ] = 0;
		}
		foreach ( $types as $t ) {
			foreach ( (array) wp_count_posts( $t, 'readable' ) as $s => $n ) {
				if ( isset( $out[ $s ] ) ) {
					$out[ $s ] += (int) $n;
					if ( 'trash' !== $s ) {
						$out['all'] += (int) $n;
					}
				}
			}
		}
		return $out;
	}

	/**
	 * Data of one row.
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	public static function row( $post ) {
		$post   = get_post( $post );
		$type   = get_post_type_object( $post->post_type );
		$author = get_userdata( (int) $post->post_author );
		$terms  = array();
		foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
			if ( 'post_format' === $tax ) {
				continue;
			}
			$list = get_the_terms( $post, $tax );
			if ( $list && ! is_wp_error( $list ) ) {
				$terms[ $tax ] = array();
				foreach ( $list as $t ) {
					$terms[ $tax ][] = array(
						'id'   => (int) $t->term_id,
						'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
					);
				}
			}
		}
		$thumb_id = (int) get_post_thumbnail_id( $post );
		$fresh    = get_post_meta( $post->ID, '_lekhana_fresh', true );
		$can_edit = current_user_can( 'edit_post', $post->ID );
		$status   = $post->post_status;
		$all      = Lekhana_Statuses::all();
		$color    = isset( $all[ $status ] ) ? $all[ $status ]['color'] : ( 'trash' === $status ? '#f04438' : '#98a2b3' );
		$view     = '';
		if ( 'trash' !== $status && $type && $type->public ) {
			$view = in_array( $status, array( 'publish', 'private' ), true ) ? get_permalink( $post ) : get_preview_post_link( $post );
		}
		$date_gmt = '0000-00-00 00:00:00' === $post->post_date_gmt ? '' : $post->post_date_gmt;
		$format   = get_post_format( $post );
		$row      = array(
			'id'        => (int) $post->ID,
			'title'     => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'rawTitle'  => $post->post_title,
			'slug'      => '' !== $post->post_name ? urldecode( $post->post_name ) : '',
			'type'      => $post->post_type,
			'typeLabel' => $type ? $type->labels->singular_name : $post->post_type,
			'status'    => $status,
			'statusLabel' => Lekhana_Statuses::label( $status ),
			'statusColor' => $color,
			'author'    => (int) $post->post_author,
			'authorName' => $author ? $author->display_name : '—',
			'date'      => mysql2date( 'Y-m-d\TH:i', $post->post_date, false ),
			'dateNice'  => mysql2date( get_option( 'date_format' ), $post->post_date ),
			'time'      => mysql2date( get_option( 'time_format' ), $post->post_date ),
			'dateSet'   => '' !== $date_gmt || in_array( $status, array( 'publish', 'future', 'private' ), true ),
			'modified'  => mysql2date( get_option( 'date_format' ), $post->post_modified ),
			'modifiedTs' => (int) mysql2date( 'U', $post->post_modified_gmt, false ),
			'terms'     => (object) $terms,
			'thumb'     => $thumb_id ? (string) wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) : '',
			'thumbId'   => $thumb_id,
			'excerpt'   => $post->post_excerpt,
			'fresh'     => '' === $fresh ? null : (int) $fresh,
			'freshBand' => '' === $fresh ? 'none' : ( (int) $fresh >= 80 ? 'good' : ( (int) $fresh >= 50 ? 'fair' : 'poor' ) ),
			'layout'    => (string) get_post_meta( $post->ID, '_lekhana_layout', true ),
			'expire'    => Lekhana_Expire::for_row( $post->ID ),
			'comments'  => (int) $post->comment_count,
			'commentStatus' => $post->comment_status,
			'words'     => self::word_count( $post->post_content ),
			'sticky'    => 'post' === $post->post_type && is_sticky( $post->ID ),
			'format'    => $format ? $format : 'standard',
			'password'  => '' !== $post->post_password,
			'canEdit'   => $can_edit,
			'canDelete' => current_user_can( 'delete_post', $post->ID ),
			'canPublish' => $type ? current_user_can( $type->cap->publish_posts ) : false,
			'editUrl'   => $can_edit && 'trash' !== $status ? (string) get_edit_post_link( $post->ID, 'raw' ) : '',
			'viewUrl'   => (string) $view,
			'cols'      => new stdClass(),
		);
		if ( class_exists( 'Lekhana_Freshness' ) && method_exists( 'Lekhana_Freshness', 'band' ) ) {
			$row['freshBand'] = Lekhana_Freshness::band( '' === $fresh ? null : $fresh );
		}
		$extra = array();
		foreach ( self::columns() as $key => $c ) {
			if ( is_callable( $c['render'] ) ) {
				$extra[ $key ] = wp_kses_post( (string) call_user_func( $c['render'], $post ) );
			}
		}
		if ( $extra ) {
			$row['cols'] = $extra;
		}
		/**
		 * Data of one posts manager row (sent to the browser).
		 *
		 * @param array   $row  Row.
		 * @param WP_Post $post Post.
		 */
		return (array) apply_filters( 'lekhana_manager_row', $row, $post );
	}

	/**
	 * Words in content.
	 *
	 * @param string $content Content.
	 * @return int
	 */
	public static function word_count( $content ) {
		$text = trim( wp_strip_all_tags( strip_shortcodes( (string) $content ) ) );
		if ( '' === $text ) {
			return 0;
		}
		return (int) count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
	}

	/**
	 * Every ID matching the parameters.
	 *
	 * @param array $p   Clean parameters.
	 * @param int   $max Most IDs.
	 * @return int[]
	 */
	public static function all_ids( $p, $max = 50000 ) {
		$args                   = self::query_args( $p );
		$args['fields']         = 'ids';
		$args['posts_per_page'] = $max;
		$args['paged']          = 1;
		$args['no_found_rows']  = true;
		$q                      = new WP_Query( $args );
		return array_map( 'intval', $q->posts );
	}

	/* ------------------------------------------------------------------ */
	/* REST                                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Routes.
	 */
	public static function routes() {
		$can = array( __CLASS__, 'can' );
		register_rest_route(
			'lekhana/v1',
			'/manager/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_list' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/manager/ids',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_ids' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/manager/post/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_get' ),
					'permission_callback' => static function ( $r ) {
						return self::can() && current_user_can( 'edit_post', (int) $r['id'] );
					},
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_save' ),
					'permission_callback' => static function ( $r ) {
						return self::can() && current_user_can( 'edit_post', (int) $r['id'] );
					},
				),
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/manager/terms',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_terms' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/manager/prefs',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_prefs' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * GET manager/posts.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_list( $r ) {
		return self::list_data( self::rest_params( $r ) );
	}

	/**
	 * GET manager/ids.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_ids( $r ) {
		$ids = self::all_ids( self::rest_params( $r ) );
		return array(
			'ids'   => $ids,
			'total' => count( $ids ),
		);
	}

	/**
	 * GET manager/post/<id>.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_get( $r ) {
		$post = get_post( (int) $r['id'] );
		if ( ! $post ) {
			return new WP_Error( 'lekhana_missing', __( 'That post no longer exists.', 'lekhana-blog-manager' ), array( 'status' => 404 ) );
		}
		return self::row( $post );
	}

	/**
	 * GET manager/terms.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_terms( $r ) {
		$tax = sanitize_key( (string) $r->get_param( 'taxonomy' ) );
		if ( ! isset( self::taxonomies()[ $tax ] ) ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'search'     => sanitize_text_field( (string) $r->get_param( 'search' ) ),
				'number'     => 20,
			)
		);
		$out   = array();
		foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
			$out[] = array(
				'id'   => (int) $t->term_id,
				'name' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			);
		}
		return $out;
	}

	/**
	 * POST manager/prefs.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_prefs( $r ) {
		$p    = self::prefs();
		$cols = $r->get_param( 'columns' );
		if ( is_array( $cols ) ) {
			$p['columns'] = array_values( array_intersect( array_map( 'sanitize_text_field', $cols ), array_keys( self::columns() ) ) );
		}
		$per = (int) $r->get_param( 'per_page' );
		if ( in_array( $per, array( 20, 50, 100, 200 ), true ) ) {
			$p['per_page'] = $per;
		}
		update_user_meta( get_current_user_id(), self::PREFS, $p );
		return $p;
	}

	/**
	 * Local date-time string (Y-m-d\TH:i) to [post_date, post_date_gmt], or null.
	 *
	 * @param string $local Local date-time.
	 * @return array|null
	 */
	public static function parse_local( $local ) {
		$local = str_replace( 'T', ' ', trim( (string) $local ) );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $local ) ) {
			$local .= ':00';
		}
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2}) \d{2}:\d{2}:\d{2}$/', $local, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return null;
		}
		return array( $local, get_gmt_from_date( $local ) );
	}

	/**
	 * POST manager/post/<id>: quick edit.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_save( $r ) {
		$post = get_post( (int) $r['id'] );
		if ( ! $post || 'trash' === $post->post_status ) {
			return new WP_Error( 'lekhana_missing', __( 'That post no longer exists.', 'lekhana-blog-manager' ), array( 'status' => 404 ) );
		}
		$type = get_post_type_object( $post->post_type );
		$in   = (array) $r->get_json_params();
		$data = array( 'ID' => $post->ID );
		Lekhana_Activity_Tracker::$via = 'quick_edit';

		if ( isset( $in['title'] ) ) {
			$data['post_title'] = sanitize_text_field( (string) $in['title'] );
		}
		if ( isset( $in['slug'] ) ) {
			$data['post_name'] = sanitize_title( (string) $in['slug'] );
		}
		if ( isset( $in['excerpt'] ) && post_type_supports( $post->post_type, 'excerpt' ) ) {
			$data['post_excerpt'] = sanitize_textarea_field( (string) $in['excerpt'] );
		}
		if ( isset( $in['author'] ) && (int) $in['author'] !== (int) $post->post_author ) {
			$u = get_userdata( (int) $in['author'] );
			if ( ! $u || ! current_user_can( 'edit_others_posts' ) || ! user_can( $u, 'edit_posts' ) ) {
				return new WP_Error( 'lekhana_author', __( 'You cannot give this post to that author.', 'lekhana-blog-manager' ), array( 'status' => 403 ) );
			}
			$data['post_author'] = $u->ID;
		}
		$status = isset( $in['status'] ) ? sanitize_key( (string) $in['status'] ) : $post->post_status;
		if ( ! Lekhana_Statuses::valid( $status ) ) {
			return new WP_Error( 'lekhana_status', __( 'Unknown status.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
		}
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && $status !== $post->post_status && ! current_user_can( $type->cap->publish_posts ) ) {
			return new WP_Error( 'lekhana_publish', __( 'You are not allowed to publish this post.', 'lekhana-blog-manager' ), array( 'status' => 403 ) );
		}
		if ( isset( $in['date'] ) && '' !== $in['date'] ) {
			$d = self::parse_local( (string) $in['date'] );
			if ( ! $d ) {
				return new WP_Error( 'lekhana_date', __( 'Please enter a valid date.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
			}
			if ( $d[0] !== $post->post_date || 'future' === $status || 'publish' === $status ) {
				$data['post_date']     = $d[0];
				$data['post_date_gmt'] = $d[1];
				$data['edit_date']     = true;
			}
		}
		$future = isset( $data['post_date_gmt'] ) ? strtotime( $data['post_date_gmt'] . ' UTC' ) > time() : strtotime( $post->post_date_gmt . ' UTC' ) > time();
		if ( 'future' === $status ) {
			if ( ! $future ) {
				return new WP_Error( 'lekhana_future', __( 'To schedule a post, choose a date in the future.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
			}
			$status = 'publish';
		} elseif ( 'publish' === $status && $future && ! isset( $data['post_date'] ) && 'future' === $post->post_status ) {
			// "Published" chosen for a scheduled post: publish it now.
			$now                   = current_time( 'mysql' );
			$data['post_date']     = $now;
			$data['post_date_gmt'] = get_gmt_from_date( $now );
			$data['edit_date']     = true;
		}
		$data['post_status'] = $status;
		if ( isset( $in['comments'] ) && in_array( $in['comments'], array( 'open', 'closed' ), true ) ) {
			$data['comment_status'] = $in['comments'];
		}
		$terms = isset( $in['terms'] ) && is_array( $in['terms'] ) ? $in['terms'] : array();
		$r2    = wp_update_post( wp_slash( $data ), true );
		if ( is_wp_error( $r2 ) ) {
			return $r2;
		}
		foreach ( $terms as $tax => $value ) {
			$tax = sanitize_key( $tax );
			if ( ! is_object_in_taxonomy( $post->post_type, $tax ) ) {
				continue;
			}
			$tobj = get_taxonomy( $tax );
			if ( ! current_user_can( $tobj->cap->assign_terms ) ) {
				continue;
			}
			if ( $tobj->hierarchical ) {
				$ids = array_filter( array_map( 'absint', (array) $value ) );
				wp_set_object_terms( $post->ID, array_values( $ids ), $tax );
			} else {
				$names = is_array( $value ) ? $value : explode( ',', (string) $value );
				$names = array_values( array_filter( array_map( 'trim', array_map( 'sanitize_text_field', $names ) ) ) );
				wp_set_object_terms( $post->ID, $names, $tax );
			}
		}
		if ( isset( $in['thumbnail'] ) && post_type_supports( $post->post_type, 'thumbnail' ) ) {
			$tid = absint( $in['thumbnail'] );
			if ( $tid && wp_attachment_is_image( $tid ) ) {
				set_post_thumbnail( $post->ID, $tid );
			} elseif ( ! $tid ) {
				delete_post_thumbnail( $post->ID );
			}
		}
		if ( isset( $in['layout'] ) ) {
			$layout = sanitize_key( (string) $in['layout'] );
			if ( '' === $layout || 'default' === $layout ) {
				delete_post_meta( $post->ID, '_lekhana_layout' );
			} elseif ( Lekhana_Layouts::exists( $layout, 'single' ) ) {
				update_post_meta( $post->ID, '_lekhana_layout', $layout );
			}
		}
		if ( isset( $in['sticky'] ) && 'post' === $post->post_type && current_user_can( $type->cap->publish_posts ) ) {
			if ( $in['sticky'] ) {
				stick_post( $post->ID );
			} else {
				unstick_post( $post->ID );
			}
		}
		if ( isset( $in['format'] ) && post_type_supports( $post->post_type, 'post-formats' ) ) {
			set_post_format( $post->ID, 'standard' === $in['format'] ? '' : sanitize_key( (string) $in['format'] ) );
		}
		if ( isset( $in['expire'] ) && is_array( $in['expire'] ) ) {
			$e = Lekhana_Expire::from_input( $in['expire'] );
			if ( null === $e ) {
				Lekhana_Expire::set( $post->ID, 0 );
			} elseif ( false !== $e ) {
				$old = Lekhana_Expire::get( $post->ID );
				if ( ! $old || $old['time'] !== $e['time'] || $old['action'] !== $e['action'] || $old['value'] !== $e['value'] ) {
					if ( ! Lekhana_Expire::set( $post->ID, $e['time'], $e['action'], $e['value'] ) ) {
						return new WP_Error( 'lekhana_expire', __( 'Please choose what should happen when the post expires.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
					}
				}
			} else {
				return new WP_Error( 'lekhana_expire', __( 'Please enter a valid expiry date.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
			}
		}
		/**
		 * Quick edit saved (add-ons save their own fields here).
		 *
		 * @param int   $post_id Post.
		 * @param array $in      Submitted values.
		 */
		do_action( 'lekhana_quick_edit_save', $post->ID, $in );
		clean_post_cache( $post->ID );
		return self::row( get_post( $post->ID ) );
	}
}
