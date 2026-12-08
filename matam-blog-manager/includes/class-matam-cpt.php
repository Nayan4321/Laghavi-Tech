<?php
/**
 * Custom post types and taxonomies made in the "Post types" screen. Stored in the options
 * "matam_cpts" and "matam_taxonomies" and registered on every request.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Custom post types.
 */
class Matam_CPT {

	const TYPES = 'matam_cpts';
	const TAXES = 'matam_taxonomies';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 4 );
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_post_matam_cpt_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_matam_cpt_delete', array( __CLASS__, 'delete' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'matam_messages', array( __CLASS__, 'messages' ) );
	}

	/**
	 * Saved post types.
	 *
	 * @return array key => settings
	 */
	public static function types() {
		$v = get_option( self::TYPES, array() );
		return is_array( $v ) ? $v : array();
	}

	/**
	 * Saved taxonomies.
	 *
	 * @return array key => settings
	 */
	public static function taxonomies() {
		$v = get_option( self::TAXES, array() );
		return is_array( $v ) ? $v : array();
	}

	/**
	 * Defaults of a post type.
	 *
	 * @return array
	 */
	public static function type_defaults() {
		return array(
			'singular'     => '',
			'plural'       => '',
			'description'  => '',
			'public'       => 1,
			'has_archive'  => 1,
			'hierarchical' => 0,
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'comments', 'revisions' ),
			'menu_icon'    => 'dashicons-admin-post',
			'show_in_rest' => 1,
			'rewrite'      => '',
			'taxonomies'   => array(),
			'manage'       => 1,
		);
	}

	/**
	 * Defaults of a taxonomy.
	 *
	 * @return array
	 */
	public static function tax_defaults() {
		return array(
			'singular'     => '',
			'plural'       => '',
			'description'  => '',
			'public'       => 1,
			'hierarchical' => 1,
			'show_in_rest' => 1,
			'admin_column' => 1,
			'rewrite'      => '',
			'post_types'   => array( 'post' ),
		);
	}

	/**
	 * Editor features a post type can support.
	 *
	 * @return array key => label
	 */
	public static function supports() {
		return array(
			'title'           => __( 'Title', 'matam-blog-manager' ),
			'editor'          => __( 'Content editor', 'matam-blog-manager' ),
			'excerpt'         => __( 'Excerpt', 'matam-blog-manager' ),
			'thumbnail'       => __( 'Featured image', 'matam-blog-manager' ),
			'author'          => __( 'Author', 'matam-blog-manager' ),
			'comments'        => __( 'Comments', 'matam-blog-manager' ),
			'revisions'       => __( 'Revisions', 'matam-blog-manager' ),
			'custom-fields'   => __( 'Custom fields', 'matam-blog-manager' ),
			'page-attributes' => __( 'Order and parent', 'matam-blog-manager' ),
			'post-formats'    => __( 'Post formats', 'matam-blog-manager' ),
			'trackbacks'      => __( 'Trackbacks', 'matam-blog-manager' ),
		);
	}

	/**
	 * Names WordPress keeps for itself.
	 *
	 * @param string $kind type or tax.
	 * @return string[]
	 */
	private static function reserved( $kind ) {
		$common = array( 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wp_font_family', 'wp_font_face', 'action', 'author', 'order', 'theme', 'type', 'name', 'category', 'tag', 'post_tag', 'post_format', 'nav_menu', 'link_category', 'wp_theme', 'wp_pattern_category', 'matam_template' );
		if ( 'tax' === $kind ) {
			$common = array_merge( $common, array( 'attachment_id', 'calendar', 'cat', 'category__and', 'category__in', 'category__not_in', 'category_name', 'comments_per_page', 'comments_popup', 'customize_messenger_channel', 'customized', 'cpage', 'day', 'debug', 'error', 'exact', 'feed', 'fields', 'hour', 'm', 'minute', 'monthnum', 'more', 'nopaging', 'offset', 'p', 'page_id', 'paged', 'pagename', 'pb', 'perm', 'post__in', 'post__not_in', 'post_mime_type', 'post_status', 'post_type', 'posts', 'posts_per_archive_page', 'posts_per_page', 'preview', 'robots', 's', 'search', 'second', 'sentence', 'showposts', 'static', 'status', 'subpost', 'subpost_id', 'tag__and', 'tag__in', 'tag__not_in', 'tag_id', 'tag_slug__and', 'tag_slug__in', 'taxonomy', 'tb', 'term', 'terms', 'title', 'w', 'withcomments', 'withoutcomments', 'year' ) );
		}
		return $common;
	}

	/**
	 * Full label set from a singular and plural name.
	 *
	 * @param string $s    Singular.
	 * @param string $p    Plural.
	 * @param string $kind type or tax.
	 * @return array
	 */
	public static function labels( $s, $p, $kind = 'type' ) {
		$l = array(
			'name'          => $p,
			'singular_name' => $s,
			'menu_name'     => $p,
			/* translators: %s: plural name. */
			'all_items'     => sprintf( __( 'All %s', 'matam-blog-manager' ), $p ),
			/* translators: %s: singular name. */
			'edit_item'     => sprintf( __( 'Edit %s', 'matam-blog-manager' ), $s ),
			/* translators: %s: singular name. */
			'view_item'     => sprintf( __( 'View %s', 'matam-blog-manager' ), $s ),
			/* translators: %s: singular name. */
			'update_item'   => sprintf( __( 'Update %s', 'matam-blog-manager' ), $s ),
			/* translators: %s: singular name. */
			'add_new_item'  => sprintf( __( 'Add New %s', 'matam-blog-manager' ), $s ),
			/* translators: %s: plural name. */
			'search_items'  => sprintf( __( 'Search %s', 'matam-blog-manager' ), $p ),
			/* translators: %s: plural name. */
			'not_found'     => sprintf( __( 'No %s found.', 'matam-blog-manager' ), strtolower( $p ) ),
			/* translators: %s: singular name. */
			'parent_item'   => sprintf( __( 'Parent %s', 'matam-blog-manager' ), $s ),
			/* translators: %s: singular name. */
			'item_link'     => sprintf( __( '%s Link', 'matam-blog-manager' ), $s ),
		);
		if ( 'type' === $kind ) {
			$l += array(
				'add_new'               => __( 'Add New', 'matam-blog-manager' ),
				/* translators: %s: singular name. */
				'new_item'              => sprintf( __( 'New %s', 'matam-blog-manager' ), $s ),
				/* translators: %s: plural name. */
				'view_items'            => sprintf( __( 'View %s', 'matam-blog-manager' ), $p ),
				/* translators: %s: plural name. */
				'not_found_in_trash'    => sprintf( __( 'No %s found in Trash.', 'matam-blog-manager' ), strtolower( $p ) ),
				/* translators: %s: plural name. */
				'archives'              => sprintf( __( '%s Archives', 'matam-blog-manager' ), $s ),
				/* translators: %s: singular name. */
				'attributes'            => sprintf( __( '%s Attributes', 'matam-blog-manager' ), $s ),
				/* translators: %s: singular name. */
				'insert_into_item'      => sprintf( __( 'Insert into %s', 'matam-blog-manager' ), strtolower( $s ) ),
				/* translators: %s: singular name. */
				'uploaded_to_this_item' => sprintf( __( 'Uploaded to this %s', 'matam-blog-manager' ), strtolower( $s ) ),
				/* translators: %s: plural name. */
				'filter_items_list'     => sprintf( __( 'Filter %s list', 'matam-blog-manager' ), strtolower( $p ) ),
				/* translators: %s: plural name. */
				'items_list'            => sprintf( __( '%s list', 'matam-blog-manager' ), $p ),
				/* translators: %s: singular name. */
				'item_published'        => sprintf( __( '%s published.', 'matam-blog-manager' ), $s ),
				/* translators: %s: singular name. */
				'item_scheduled'        => sprintf( __( '%s scheduled.', 'matam-blog-manager' ), $s ),
				/* translators: %s: singular name. */
				'item_updated'          => sprintf( __( '%s updated.', 'matam-blog-manager' ), $s ),
			);
		} else {
			$l += array(
				/* translators: %s: singular name. */
				'new_item_name'              => sprintf( __( 'New %s Name', 'matam-blog-manager' ), $s ),
				/* translators: %s: plural name. */
				'popular_items'              => sprintf( __( 'Popular %s', 'matam-blog-manager' ), $p ),
				/* translators: %s: plural name. */
				'separate_items_with_commas' => sprintf( __( 'Separate %s with commas', 'matam-blog-manager' ), strtolower( $p ) ),
				/* translators: %s: plural name. */
				'add_or_remove_items'        => sprintf( __( 'Add or remove %s', 'matam-blog-manager' ), strtolower( $p ) ),
				/* translators: %s: plural name. */
				'choose_from_most_used'      => sprintf( __( 'Choose from the most used %s', 'matam-blog-manager' ), strtolower( $p ) ),
				/* translators: %s: plural name. */
				'back_to_items'              => sprintf( __( '← Back to %s', 'matam-blog-manager' ), $p ),
			);
		}
		return $l;
	}

	/**
	 * Register the saved post types and taxonomies.
	 */
	public static function register() {
		foreach ( self::types() as $key => $t ) {
			$t = wp_parse_args( $t, self::type_defaults() );
			if ( post_type_exists( $key ) || '' === $t['singular'] ) {
				continue;
			}
			$supports = array_values( array_intersect( (array) $t['supports'], array_keys( self::supports() ) ) );
			$args     = array(
				'labels'              => self::labels( $t['singular'], $t['plural'] ? $t['plural'] : $t['singular'], 'type' ),
				'description'         => (string) $t['description'],
				'public'              => (bool) $t['public'],
				'publicly_queryable'  => (bool) $t['public'],
				'exclude_from_search' => ! $t['public'],
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => (bool) $t['public'],
				'show_in_rest'        => (bool) $t['show_in_rest'],
				'has_archive'         => $t['has_archive'] ? ( '' !== $t['rewrite'] ? $t['rewrite'] : true ) : false,
				'hierarchical'        => (bool) $t['hierarchical'],
				'supports'            => $supports ? $supports : false,
				'menu_icon'           => self::icon_ok( $t['menu_icon'] ) ? $t['menu_icon'] : 'dashicons-admin-post',
				'menu_position'       => 25,
				'taxonomies'          => array_values( array_filter( (array) $t['taxonomies'], 'is_string' ) ),
				'rewrite'             => $t['public'] ? array(
					'slug'       => '' !== $t['rewrite'] ? $t['rewrite'] : $key,
					'with_front' => false,
				) : false,
				'query_var'           => (bool) $t['public'],
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			);
			/**
			 * Arguments of a post type made in Matam.
			 *
			 * @param array  $args Arguments for register_post_type().
			 * @param string $key  Post type key.
			 * @param array  $t    Saved settings.
			 */
			register_post_type( $key, apply_filters( 'matam_cpt_args', $args, $key, $t ) );
		}
		foreach ( self::taxonomies() as $key => $t ) {
			$t = wp_parse_args( $t, self::tax_defaults() );
			if ( taxonomy_exists( $key ) || '' === $t['singular'] ) {
				continue;
			}
			$args = array(
				'labels'            => self::labels( $t['singular'], $t['plural'] ? $t['plural'] : $t['singular'], 'tax' ),
				'description'       => (string) $t['description'],
				'public'            => (bool) $t['public'],
				'publicly_queryable' => (bool) $t['public'],
				'show_ui'           => true,
				'show_in_rest'      => (bool) $t['show_in_rest'],
				'show_admin_column' => (bool) $t['admin_column'],
				'hierarchical'      => (bool) $t['hierarchical'],
				'rewrite'           => $t['public'] ? array(
					'slug'         => '' !== $t['rewrite'] ? $t['rewrite'] : $key,
					'with_front'   => false,
					'hierarchical' => (bool) $t['hierarchical'],
				) : false,
				'query_var'         => (bool) $t['public'],
			);
			/**
			 * Arguments of a taxonomy made in Matam.
			 *
			 * @param array  $args Arguments for register_taxonomy().
			 * @param string $key  Taxonomy key.
			 * @param array  $t    Saved settings.
			 */
			register_taxonomy( $key, array_values( array_filter( (array) $t['post_types'], 'is_string' ) ), apply_filters( 'matam_taxonomy_args', $args, $key, $t ) );
		}
		// Built-in taxonomies chosen on a post type.
		foreach ( self::types() as $key => $t ) {
			foreach ( isset( $t['taxonomies'] ) ? (array) $t['taxonomies'] : array() as $tax ) {
				if ( taxonomy_exists( $tax ) && post_type_exists( $key ) ) {
					register_taxonomy_for_object_type( $tax, $key );
				}
			}
		}
	}

	/**
	 * Valid dashicon class?
	 *
	 * @param string $icon Icon.
	 * @return bool
	 */
	private static function icon_ok( $icon ) {
		return (bool) preg_match( '/^dashicons-[a-z0-9-]+$/', (string) $icon );
	}

	/**
	 * Dashicons offered in the picker.
	 *
	 * @return string[]
	 */
	public static function icons() {
		return array( 'admin-post', 'admin-page', 'welcome-write-blog', 'edit', 'edit-page', 'media-document', 'media-text', 'text-page', 'book', 'book-alt', 'portfolio', 'archive', 'category', 'tag', 'paperclip', 'admin-links', 'format-aside', 'format-image', 'format-gallery', 'format-video', 'format-audio', 'format-chat', 'format-quote', 'format-status', 'camera', 'images-alt2', 'video-alt3', 'microphone', 'playlist-audio', 'album', 'megaphone', 'testimonial', 'format-chat', 'groups', 'businessman', 'businesswoman', 'businessperson', 'admin-users', 'id', 'id-alt', 'awards', 'star-filled', 'heart', 'thumbs-up', 'lightbulb', 'calendar', 'calendar-alt', 'clock', 'location', 'location-alt', 'admin-site', 'admin-site-alt3', 'store', 'cart', 'products', 'money-alt', 'tickets-alt', 'building', 'admin-home', 'food', 'coffee', 'carrot', 'pets', 'palmtree', 'airplane', 'car', 'bank', 'hammer', 'admin-tools', 'admin-generic', 'shield', 'lock', 'unlock', 'chart-bar', 'chart-line', 'chart-pie', 'chart-area', 'analytics', 'performance', 'clipboard', 'list-view', 'grid-view', 'excerpt-view', 'feedback', 'email', 'phone', 'smartphone', 'desktop', 'laptop', 'tablet', 'cloud', 'database', 'networking', 'code-standards', 'editor-code', 'html', 'rss', 'share', 'twitter', 'facebook', 'instagram', 'youtube', 'linkedin', 'podio', 'welcome-learn-more', 'welcome-widgets-menus', 'superhero', 'universal-access', 'translation', 'flag', 'warning', 'info', 'sos', 'search', 'visibility', 'art', 'admin-appearance', 'buddicons-activity', 'buddicons-groups', 'buddicons-community', 'buddicons-forums', 'beer', 'drumstick', 'open-folder', 'portfolio', 'saved', 'schedule', 'yes-alt', 'games', 'tide', 'rest-api', 'block-default', 'layout' );
	}

	/**
	 * Screens.
	 */
	public static function pages() {
		Matam_Admin::add_page( 'matam-post-types', __( 'Post types', 'matam-blog-manager' ), __( 'Post types', 'matam-blog-manager' ), 'manage_options', array( __CLASS__, 'page' ), 60 );
	}

	/**
	 * Assets for the screen.
	 */
	public static function assets() {
		if ( ! Matam_Admin::is_screen( array( 'matam-post-types' ) ) ) {
			return;
		}
		wp_enqueue_style( 'matam-manager', MATAM_URL . 'assets/css/manager.css', array( 'matam-admin' ), matam_asset_version( 'assets/css/manager.css' ) );
		wp_enqueue_script( 'matam-manager-types', MATAM_URL . 'assets/js/manager-types.js', array( 'matam-admin' ), matam_asset_version( 'assets/js/manager-types.js' ), true );
	}

	/**
	 * Messages.
	 *
	 * @param array $m Messages.
	 * @return array
	 */
	public static function messages( $m ) {
		$m['cpt_taken'] = __( 'That name is already used by WordPress or another plugin. Please choose another one.', 'matam-blog-manager' );
		$m['cpt_name']  = __( 'Please type a name.', 'matam-blog-manager' );
		return $m;
	}

	/**
	 * Count posts of a type (all statuses but trash).
	 *
	 * @param string $type Type.
	 * @return int
	 */
	private static function count_posts( $type ) {
		if ( ! post_type_exists( $type ) ) {
			return 0;
		}
		$c     = wp_count_posts( $type );
		$total = 0;
		foreach ( (array) $c as $status => $n ) {
			if ( 'trash' !== $status && 'auto-draft' !== $status ) {
				$total += (int) $n;
			}
		}
		return $total;
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks the view.
		$tab  = isset( $_GET['tab'] ) && 'taxonomies' === $_GET['tab'] ? 'taxonomies' : 'types';
		$edit = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
		$new  = isset( $_GET['new'] );
		// phpcs:enable
		$base = admin_url( 'admin.php?page=matam-post-types' );
		echo '<div class="wrap matam-wrap matam-types">';
		$add = '<a class="button button-primary" href="' . esc_url( add_query_arg( array( 'tab' => $tab, 'new' => 1 ), $base ) ) . '">' . esc_html( 'types' === $tab ? __( 'Add post type', 'matam-blog-manager' ) : __( 'Add taxonomy', 'matam-blog-manager' ) ) . '</a>';
		Matam_Admin::header( __( 'Post types', 'matam-blog-manager' ), __( 'Create your own kinds of content (like Recipes or Reviews) and ways to group them.', 'matam-blog-manager' ), ( $edit || $new ) ? '' : $add );
		echo '<nav class="matam-tabs">';
		printf( '<a href="%1$s" class="%2$s">%3$s</a>', esc_url( $base ), 'types' === $tab ? 'is-active' : '', esc_html__( 'Post types', 'matam-blog-manager' ) );
		printf( '<a href="%1$s" class="%2$s">%3$s</a>', esc_url( add_query_arg( 'tab', 'taxonomies', $base ) ), 'taxonomies' === $tab ? 'is-active' : '', esc_html__( 'Taxonomies', 'matam-blog-manager' ) );
		echo '</nav>';
		if ( $edit || $new ) {
			if ( 'types' === $tab ) {
				self::type_form( $edit );
			} else {
				self::tax_form( $edit );
			}
		} elseif ( 'types' === $tab ) {
			self::type_list();
		} else {
			self::tax_list();
		}
		echo '</div>';
	}

	/**
	 * Delete link.
	 *
	 * @param string $kind type or tax.
	 * @param string $key  Key.
	 * @return string
	 */
	private static function delete_url( $kind, $key ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=matam_cpt_delete&kind=' . $kind . '&key=' . $key ), 'matam_cpt_delete_' . $key );
	}

	/**
	 * List of post types.
	 */
	private static function type_list() {
		$types = self::types();
		$base  = admin_url( 'admin.php?page=matam-post-types' );
		if ( ! $types ) {
			echo '<div class="matam-card"><div class="matam-empty"><span class="dashicons dashicons-admin-post"></span><p>' . esc_html__( 'You have not made any post types yet. A post type is a new kind of content with its own menu, like Recipes, Events or Case studies.', 'matam-blog-manager' ) . '</p><p><a class="button button-primary" href="' . esc_url( add_query_arg( 'new', 1, $base ) ) . '">' . esc_html__( 'Add your first post type', 'matam-blog-manager' ) . '</a></p></div></div>';
			return;
		}
		echo '<div class="matam-types__grid">';
		foreach ( $types as $key => $t ) {
			$t     = wp_parse_args( $t, self::type_defaults() );
			$count = self::count_posts( $key );
			echo '<div class="matam-card matam-types__item">';
			echo '<div class="matam-types__icon"><span class="dashicons ' . esc_attr( $t['menu_icon'] ) . '"></span></div>';
			echo '<div class="matam-types__body"><h2>' . esc_html( $t['plural'] ) . '</h2><p class="matam-muted"><code>' . esc_html( $key ) . '</code> · ';
			/* translators: %s: number of posts. */
			echo esc_html( sprintf( _n( '%s item', '%s items', $count, 'matam-blog-manager' ), number_format_i18n( $count ) ) ) . '</p><p>';
			echo $t['public'] ? '<span class="matam-badge matam-badge--ok">' . esc_html__( 'Public', 'matam-blog-manager' ) . '</span> ' : '<span class="matam-badge">' . esc_html__( 'Private', 'matam-blog-manager' ) . '</span> ';
			if ( $t['has_archive'] && $t['public'] ) {
				echo '<span class="matam-badge">' . esc_html__( 'Archive page', 'matam-blog-manager' ) . '</span> ';
			}
			if ( in_array( $key, Matam_Settings::post_types(), true ) ) {
				echo '<span class="matam-badge matam-badge--brand">' . esc_html__( 'In Matam', 'matam-blog-manager' ) . '</span>';
			}
			echo '</p><div class="matam-row">';
			echo '<a class="button" href="' . esc_url( add_query_arg( 'edit', $key, $base ) ) . '">' . esc_html__( 'Edit', 'matam-blog-manager' ) . '</a>';
			if ( post_type_exists( $key ) ) {
				echo '<a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . $key ) ) . '">' . esc_html__( 'View items', 'matam-blog-manager' ) . '</a>';
			}
			echo '<a class="button-link matam-danger" data-matam-confirm="' . esc_attr__( 'Remove this post type? Its items stay in your database and come back if you create a post type with the same key again.', 'matam-blog-manager' ) . '" href="' . esc_url( self::delete_url( 'type', $key ) ) . '">' . esc_html__( 'Delete', 'matam-blog-manager' ) . '</a>';
			echo '</div></div></div>';
		}
		echo '</div>';
	}

	/**
	 * List of taxonomies.
	 */
	private static function tax_list() {
		$taxes = self::taxonomies();
		$base  = admin_url( 'admin.php?page=matam-post-types&tab=taxonomies' );
		if ( ! $taxes ) {
			echo '<div class="matam-card"><div class="matam-empty"><span class="dashicons dashicons-category"></span><p>' . esc_html__( 'No taxonomies yet. A taxonomy is a way to group content, like Categories and Tags – for example Cuisines for recipes or Locations for events.', 'matam-blog-manager' ) . '</p><p><a class="button button-primary" href="' . esc_url( add_query_arg( 'new', 1, $base ) ) . '">' . esc_html__( 'Add your first taxonomy', 'matam-blog-manager' ) . '</a></p></div></div>';
			return;
		}
		echo '<div class="matam-card matam-card--flush"><table class="matam-table"><thead><tr><th>' . esc_html__( 'Name', 'matam-blog-manager' ) . '</th><th>' . esc_html__( 'Key', 'matam-blog-manager' ) . '</th><th>' . esc_html__( 'Used by', 'matam-blog-manager' ) . '</th><th>' . esc_html__( 'Terms', 'matam-blog-manager' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $taxes as $key => $t ) {
			$t     = wp_parse_args( $t, self::tax_defaults() );
			$names = array();
			foreach ( (array) $t['post_types'] as $pt ) {
				$o       = get_post_type_object( $pt );
				$names[] = $o ? $o->labels->name : $pt;
			}
			$count = taxonomy_exists( $key ) ? (int) wp_count_terms(
				array(
					'taxonomy'   => $key,
					'hide_empty' => false,
				)
			) : 0;
			echo '<tr><td><strong>' . esc_html( $t['plural'] ) . '</strong> <span class="matam-badge">' . esc_html( $t['hierarchical'] ? __( 'Like categories', 'matam-blog-manager' ) : __( 'Like tags', 'matam-blog-manager' ) ) . '</span></td>';
			echo '<td><code>' . esc_html( $key ) . '</code></td><td>' . esc_html( implode( ', ', $names ) ) . '</td><td>' . esc_html( number_format_i18n( $count ) ) . '</td><td class="matam-row" style="justify-content:flex-end">';
			echo '<a class="button" href="' . esc_url( add_query_arg( 'edit', $key, $base ) ) . '">' . esc_html__( 'Edit', 'matam-blog-manager' ) . '</a>';
			if ( taxonomy_exists( $key ) && $t['post_types'] ) {
				echo '<a class="button" href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . $key . '&post_type=' . reset( $t['post_types'] ) ) ) . '">' . esc_html__( 'Terms', 'matam-blog-manager' ) . '</a>';
			}
			echo '<a class="button-link matam-danger" data-matam-confirm="' . esc_attr__( 'Remove this taxonomy? Its terms stay in your database and come back if you create it again with the same key.', 'matam-blog-manager' ) . '" href="' . esc_url( self::delete_url( 'tax', $key ) ) . '">' . esc_html__( 'Delete', 'matam-blog-manager' ) . '</a>';
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Post type form.
	 *
	 * @param string $key Key being edited ('' = new).
	 */
	private static function type_form( $key ) {
		$types = self::types();
		$t     = wp_parse_args( isset( $types[ $key ] ) ? $types[ $key ] : array(), self::type_defaults() );
		$is    = '' !== $key && isset( $types[ $key ] );
		$taxes = get_taxonomies( array( 'show_ui' => true ), 'objects' );
		unset( $taxes['nav_menu'], $taxes['link_category'], $taxes['wp_pattern_category'] );
		$back = admin_url( 'admin.php?page=matam-post-types' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="matam-types__form" data-kind="type">
			<?php wp_nonce_field( 'matam_cpt_save' ); ?>
			<input type="hidden" name="action" value="matam_cpt_save" />
			<input type="hidden" name="kind" value="type" />
			<input type="hidden" name="original" value="<?php echo esc_attr( $is ? $key : '' ); ?>" />
			<div class="matam-card">
				<h2><?php echo esc_html( $is ? __( 'Edit post type', 'matam-blog-manager' ) : __( 'New post type', 'matam-blog-manager' ) ); ?></h2>
				<div class="matam-field">
					<label class="matam-label" for="matam-t-singular"><?php esc_html_e( 'Name of one item', 'matam-blog-manager' ); ?></label>
					<div><input type="text" class="regular-text" id="matam-t-singular" name="t[singular]" value="<?php echo esc_attr( $t['singular'] ); ?>" placeholder="<?php esc_attr_e( 'Recipe', 'matam-blog-manager' ); ?>" required data-matam-singular /></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="matam-t-plural"><?php esc_html_e( 'Name of many items', 'matam-blog-manager' ); ?></label>
					<div><input type="text" class="regular-text" id="matam-t-plural" name="t[plural]" value="<?php echo esc_attr( $t['plural'] ); ?>" placeholder="<?php esc_attr_e( 'Recipes', 'matam-blog-manager' ); ?>" data-matam-plural />
					<p class="matam-help"><?php esc_html_e( 'All menu texts and buttons (like “Add New Recipe”) are made from these two names.', 'matam-blog-manager' ); ?> <span class="matam-types__labels" data-matam-labels></span></p></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="matam-t-key"><?php esc_html_e( 'Key', 'matam-blog-manager' ); ?></label>
					<div><input type="text" class="regular-text code" id="matam-t-key" name="t[key]" value="<?php echo esc_attr( $is ? $key : '' ); ?>" maxlength="20" pattern="[a-z0-9_\-]{1,20}" <?php echo $is ? 'readonly' : 'required'; ?> data-matam-key />
					<p class="matam-help"><?php echo esc_html( $is ? __( 'The key cannot change, because your items are stored under it.', 'matam-blog-manager' ) : __( 'Lowercase letters, numbers, - and _ only, up to 20 characters. It cannot be changed later.', 'matam-blog-manager' ) ); ?></p></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="matam-t-rewrite"><?php esc_html_e( 'Web address part', 'matam-blog-manager' ); ?></label>
					<div><code><?php echo esc_html( trailingslashit( home_url() ) ); ?></code><input type="text" class="regular-text code" id="matam-t-rewrite" name="t[rewrite]" value="<?php echo esc_attr( $t['rewrite'] ); ?>" placeholder="<?php echo esc_attr( $is ? $key : 'recipes' ); ?>" data-matam-rewrite /><code>/…</code>
					<p class="matam-help"><?php esc_html_e( 'Leave empty to use the key.', 'matam-blog-manager' ); ?></p></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="matam-t-desc"><?php esc_html_e( 'Description', 'matam-blog-manager' ); ?></label>
					<div><input type="text" class="large-text" id="matam-t-desc" name="t[description]" value="<?php echo esc_attr( $t['description'] ); ?>" /></div>
				</div>
			</div>
			<div class="matam-card">
				<h2><?php esc_html_e( 'Visibility', 'matam-blog-manager' ); ?></h2>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Options', 'matam-blog-manager' ); ?></span>
					<div class="matam-types__opts">
						<label><input type="checkbox" name="t[public]" value="1" <?php checked( $t['public'] ); ?> /> <?php esc_html_e( 'Public – visitors can see these items on your site', 'matam-blog-manager' ); ?></label>
						<label><input type="checkbox" name="t[has_archive]" value="1" <?php checked( $t['has_archive'] ); ?> /> <?php esc_html_e( 'Has an archive page listing all items', 'matam-blog-manager' ); ?></label>
						<label><input type="checkbox" name="t[hierarchical]" value="1" <?php checked( $t['hierarchical'] ); ?> /> <?php esc_html_e( 'Items can have parent items (like pages)', 'matam-blog-manager' ); ?></label>
						<label><input type="checkbox" name="t[show_in_rest]" value="1" <?php checked( $t['show_in_rest'] ); ?> /> <?php esc_html_e( 'Use the block editor and show in the REST API', 'matam-blog-manager' ); ?></label>
						<label><input type="checkbox" name="t[manage]" value="1" <?php checked( $is ? in_array( $key, Matam_Settings::post_types(), true ) : true ); ?> /> <?php esc_html_e( 'Manage with Matam (posts manager, layouts and health checks)', 'matam-blog-manager' ); ?></label>
					</div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Editor features', 'matam-blog-manager' ); ?></span>
					<div class="matam-checks">
						<?php foreach ( self::supports() as $k => $label ) : ?>
							<label><input type="checkbox" name="t[supports][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $t['supports'], true ) ); ?> /> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Taxonomies', 'matam-blog-manager' ); ?></span>
					<div>
						<div class="matam-checks">
							<?php foreach ( $taxes as $tx ) : ?>
								<label><input type="checkbox" name="t[taxonomies][]" value="<?php echo esc_attr( $tx->name ); ?>" <?php checked( in_array( $tx->name, (array) $t['taxonomies'], true ) ); ?> /> <?php echo esc_html( $tx->labels->name ); ?></label>
							<?php endforeach; ?>
						</div>
						<p class="matam-help"><?php esc_html_e( 'Ways to group these items. You can make new ones in the Taxonomies tab.', 'matam-blog-manager' ); ?></p>
					</div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Menu icon', 'matam-blog-manager' ); ?></span>
					<div class="matam-icons" data-matam-icons>
						<input type="hidden" name="t[menu_icon]" value="<?php echo esc_attr( $t['menu_icon'] ); ?>" data-matam-icon-value />
						<div class="matam-row">
							<span class="matam-icons__current"><span class="dashicons <?php echo esc_attr( $t['menu_icon'] ); ?>" data-matam-icon-preview></span></span>
							<input type="search" placeholder="<?php esc_attr_e( 'Search icons…', 'matam-blog-manager' ); ?>" data-matam-icon-search aria-label="<?php esc_attr_e( 'Search icons', 'matam-blog-manager' ); ?>" />
						</div>
						<div class="matam-icons__grid" role="listbox" aria-label="<?php esc_attr_e( 'Icons', 'matam-blog-manager' ); ?>">
							<?php foreach ( array_unique( self::icons() ) as $icon ) : ?>
								<button type="button" class="<?php echo 'dashicons-' . esc_attr( $icon ) === $t['menu_icon'] ? 'is-active' : ''; ?>" data-icon="dashicons-<?php echo esc_attr( $icon ); ?>" title="<?php echo esc_attr( $icon ); ?>" role="option" aria-selected="<?php echo 'dashicons-' . esc_attr( $icon ) === $t['menu_icon'] ? 'true' : 'false'; ?>"><span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span></button>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			</div>
			<p class="matam-row">
				<button type="submit" class="button button-primary button-large"><?php echo esc_html( $is ? __( 'Save post type', 'matam-blog-manager' ) : __( 'Create post type', 'matam-blog-manager' ) ); ?></button>
				<a class="button button-large" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Cancel', 'matam-blog-manager' ); ?></a>
			</p>
		</form>
		<?php
	}

	/**
	 * Taxonomy form.
	 *
	 * @param string $key Key being edited ('' = new).
	 */
	private static function tax_form( $key ) {
		$taxes = self::taxonomies();
		$t     = wp_parse_args( isset( $taxes[ $key ] ) ? $taxes[ $key ] : array(), self::tax_defaults() );
		$is    = '' !== $key && isset( $taxes[ $key ] );
		$types = get_post_types( array( 'show_ui' => true ), 'objects' );
		unset( $types['attachment'], $types['wp_block'], $types['wp_navigation'], $types['wp_template'], $types['wp_template_part'], $types['wp_global_styles'], $types['wp_font_family'], $types['wp_font_face'], $types['matam_template'] );
		$back = admin_url( 'admin.php?page=matam-post-types&tab=taxonomies' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="matam-types__form" data-kind="tax">
			<?php wp_nonce_field( 'matam_cpt_save' ); ?>
			<input type="hidden" name="action" value="matam_cpt_save" />
			<input type="hidden" name="kind" value="tax" />
			<input type="hidden" name="original" value="<?php echo esc_attr( $is ? $key : '' ); ?>" />
			<div class="matam-card">
				<h2><?php echo esc_html( $is ? __( 'Edit taxonomy', 'matam-blog-manager' ) : __( 'New taxonomy', 'matam-blog-manager' ) ); ?></h2>
				<div class="matam-field">
					<label class="matam-label" for="matam-x-singular"><?php esc_html_e( 'Name of one term', 'matam-blog-manager' ); ?></label>
					<div><input type="text" class="regular-text" id="matam-x-singular" name="t[singular]" value="<?php echo esc_attr( $t['singular'] ); ?>" placeholder="<?php esc_attr_e( 'Cuisine', 'matam-blog-manager' ); ?>" required data-matam-singular /></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="matam-x-plural"><?php esc_html_e( 'Name of many terms', 'matam-blog-manager' ); ?></label>
					<div><input type="text" class="regular-text" id="matam-x-plural" name="t[plural]" value="<?php echo esc_attr( $t['plural'] ); ?>" placeholder="<?php esc_attr_e( 'Cuisines', 'matam-blog-manager' ); ?>" data-matam-plural />
					<p class="matam-help"><span class="matam-types__labels" data-matam-labels></span></p></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="matam-x-key"><?php esc_html_e( 'Key', 'matam-blog-manager' ); ?></label>
					<div><input type="text" class="regular-text code" id="matam-x-key" name="t[key]" value="<?php echo esc_attr( $is ? $key : '' ); ?>" maxlength="32" pattern="[a-z0-9_\-]{1,32}" <?php echo $is ? 'readonly' : 'required'; ?> data-matam-key />
					<p class="matam-help"><?php esc_html_e( 'Lowercase letters, numbers, - and _ only. It cannot be changed later.', 'matam-blog-manager' ); ?></p></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="matam-x-rewrite"><?php esc_html_e( 'Web address part', 'matam-blog-manager' ); ?></label>
					<div><code><?php echo esc_html( trailingslashit( home_url() ) ); ?></code><input type="text" class="regular-text code" id="matam-x-rewrite" name="t[rewrite]" value="<?php echo esc_attr( $t['rewrite'] ); ?>" data-matam-rewrite /><code>/…</code></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="matam-x-desc"><?php esc_html_e( 'Description', 'matam-blog-manager' ); ?></label>
					<div><input type="text" class="large-text" id="matam-x-desc" name="t[description]" value="<?php echo esc_attr( $t['description'] ); ?>" /></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Options', 'matam-blog-manager' ); ?></span>
					<div class="matam-types__opts">
						<label><input type="checkbox" name="t[hierarchical]" value="1" <?php checked( $t['hierarchical'] ); ?> /> <?php esc_html_e( 'Terms can have parents (like categories). Untick for tags.', 'matam-blog-manager' ); ?></label>
						<label><input type="checkbox" name="t[public]" value="1" <?php checked( $t['public'] ); ?> /> <?php esc_html_e( 'Public – each term has its own page on the site', 'matam-blog-manager' ); ?></label>
						<label><input type="checkbox" name="t[show_in_rest]" value="1" <?php checked( $t['show_in_rest'] ); ?> /> <?php esc_html_e( 'Show in the block editor and the REST API', 'matam-blog-manager' ); ?></label>
						<label><input type="checkbox" name="t[admin_column]" value="1" <?php checked( $t['admin_column'] ); ?> /> <?php esc_html_e( 'Show a column in the posts lists', 'matam-blog-manager' ); ?></label>
					</div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Use it for', 'matam-blog-manager' ); ?></span>
					<div class="matam-checks">
						<?php foreach ( $types as $pt ) : ?>
							<label><input type="checkbox" name="t[post_types][]" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( in_array( $pt->name, (array) $t['post_types'], true ) ); ?> /> <?php echo esc_html( $pt->labels->name ); ?></label>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<p class="matam-row">
				<button type="submit" class="button button-primary button-large"><?php echo esc_html( $is ? __( 'Save taxonomy', 'matam-blog-manager' ) : __( 'Create taxonomy', 'matam-blog-manager' ) ); ?></button>
				<a class="button button-large" href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Cancel', 'matam-blog-manager' ); ?></a>
			</p>
		</form>
		<?php
	}

	/**
	 * Save a post type or taxonomy.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'matam-blog-manager' ) );
		}
		check_admin_referer( 'matam_cpt_save' );
		$kind     = isset( $_POST['kind'] ) && 'tax' === $_POST['kind'] ? 'tax' : 'type';
		$original = isset( $_POST['original'] ) ? sanitize_key( wp_unslash( $_POST['original'] ) ) : '';
		$in       = isset( $_POST['t'] ) && is_array( $_POST['t'] ) ? map_deep( wp_unslash( $_POST['t'] ), 'sanitize_text_field' ) : array();
		$tab      = 'tax' === $kind ? '&tab=taxonomies' : '';
		$back     = admin_url( 'admin.php?page=matam-post-types' . $tab );
		$singular = isset( $in['singular'] ) ? trim( $in['singular'] ) : '';
		$plural   = isset( $in['plural'] ) && '' !== trim( $in['plural'] ) ? trim( $in['plural'] ) : $singular;
		if ( '' === $singular ) {
			wp_safe_redirect( add_query_arg( 'matam_msg', 'cpt_name', wp_get_referer() ? wp_get_referer() : $back ) );
			exit;
		}
		$store = 'tax' === $kind ? self::taxonomies() : self::types();
		if ( '' !== $original && isset( $store[ $original ] ) ) {
			$key = $original;
		} else {
			$key = isset( $in['key'] ) && '' !== $in['key'] ? $in['key'] : $singular;
			$key = substr( str_replace( '-', '_', sanitize_title( $key ) ), 0, 'tax' === $kind ? 32 : 20 );
			$key = sanitize_key( $key );
			$taken = '' === $key || in_array( $key, self::reserved( $kind ), true ) || isset( $store[ $key ] ) || ( 'tax' === $kind ? taxonomy_exists( $key ) : post_type_exists( $key ) );
			if ( $taken ) {
				wp_safe_redirect( add_query_arg( 'matam_msg', 'cpt_taken', wp_get_referer() ? wp_get_referer() : $back ) );
				exit;
			}
		}
		$rewrite = isset( $in['rewrite'] ) ? trim( sanitize_title_with_dashes( $in['rewrite'] ) ) : '';
		if ( 'tax' === $kind ) {
			$types   = array_values( array_filter( array_map( 'sanitize_key', isset( $in['post_types'] ) ? (array) $in['post_types'] : array() ), 'post_type_exists' ) );
			$item    = array(
				'singular'     => $singular,
				'plural'       => $plural,
				'description'  => isset( $in['description'] ) ? $in['description'] : '',
				'public'       => empty( $in['public'] ) ? 0 : 1,
				'hierarchical' => empty( $in['hierarchical'] ) ? 0 : 1,
				'show_in_rest' => empty( $in['show_in_rest'] ) ? 0 : 1,
				'admin_column' => empty( $in['admin_column'] ) ? 0 : 1,
				'rewrite'      => $rewrite,
				'post_types'   => $types,
			);
			$store[ $key ] = $item;
			update_option( self::TAXES, $store );
			// Keep the post types made here in step.
			$my_types = self::types();
			foreach ( $my_types as $pk => $pt ) {
				$list = isset( $pt['taxonomies'] ) ? (array) $pt['taxonomies'] : array();
				if ( in_array( $pk, $types, true ) && ! in_array( $key, $list, true ) ) {
					$list[] = $key;
				} elseif ( ! in_array( $pk, $types, true ) ) {
					$list = array_values( array_diff( $list, array( $key ) ) );
				}
				$my_types[ $pk ]['taxonomies'] = $list;
			}
			update_option( self::TYPES, $my_types );
		} else {
			$supports = array_values( array_intersect( isset( $in['supports'] ) ? (array) $in['supports'] : array(), array_keys( self::supports() ) ) );
			$taxes    = array_values( array_filter( array_map( 'sanitize_key', isset( $in['taxonomies'] ) ? (array) $in['taxonomies'] : array() ) ) );
			$icon     = isset( $in['menu_icon'] ) && self::icon_ok( $in['menu_icon'] ) ? $in['menu_icon'] : 'dashicons-admin-post';
			$item     = array(
				'singular'     => $singular,
				'plural'       => $plural,
				'description'  => isset( $in['description'] ) ? $in['description'] : '',
				'public'       => empty( $in['public'] ) ? 0 : 1,
				'has_archive'  => empty( $in['has_archive'] ) ? 0 : 1,
				'hierarchical' => empty( $in['hierarchical'] ) ? 0 : 1,
				'show_in_rest' => empty( $in['show_in_rest'] ) ? 0 : 1,
				'supports'     => $supports,
				'menu_icon'    => $icon,
				'rewrite'      => $rewrite,
				'taxonomies'   => $taxes,
			);
			$store[ $key ] = $item;
			update_option( self::TYPES, $store );
			// Taxonomies made here that should include this type.
			$my_taxes = self::taxonomies();
			$changed  = false;
			foreach ( $my_taxes as $tk => $tx ) {
				$has  = in_array( $key, (array) $tx['post_types'], true );
				$want = in_array( $tk, $taxes, true );
				if ( $want && ! $has ) {
					$my_taxes[ $tk ]['post_types'][] = $key;
					$changed                         = true;
				} elseif ( ! $want && $has ) {
					$my_taxes[ $tk ]['post_types'] = array_values( array_diff( (array) $tx['post_types'], array( $key ) ) );
					$changed                       = true;
				}
			}
			if ( $changed ) {
				update_option( self::TAXES, $my_taxes );
			}
			$managed = (array) Matam_Settings::get( 'post_types', array( 'post' ) );
			if ( ! empty( $in['manage'] ) && ! in_array( $key, $managed, true ) ) {
				$managed[] = $key;
				Matam_Settings::update( array( 'post_types' => array_values( $managed ) ) );
			} elseif ( empty( $in['manage'] ) && in_array( $key, $managed, true ) ) {
				$managed = array_values( array_diff( $managed, array( $key ) ) );
				Matam_Settings::update( array( 'post_types' => $managed ? $managed : array( 'post' ) ) );
			}
		}
		update_option( 'matam_flush_rewrite', 1, false );
		Matam_Activity::log(
			0,
			'tax' === $kind ? 'taxonomy_saved' : 'post_type_saved',
			array(
				'key'     => $key,
				'message' => $plural,
			),
			'tax' === $kind ? 'taxonomy' : 'post_type'
		);
		wp_safe_redirect( add_query_arg( 'matam_msg', 'saved', $back ) );
		exit;
	}

	/**
	 * Delete a post type or taxonomy definition (content stays).
	 */
	public static function delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'matam-blog-manager' ) );
		}
		$key = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
		check_admin_referer( 'matam_cpt_delete_' . $key );
		$kind = isset( $_GET['kind'] ) && 'tax' === $_GET['kind'] ? 'tax' : 'type';
		if ( 'tax' === $kind ) {
			$store = self::taxonomies();
			unset( $store[ $key ] );
			update_option( self::TAXES, $store );
			$types = self::types();
			foreach ( $types as $tk => $t ) {
				$types[ $tk ]['taxonomies'] = array_values( array_diff( isset( $t['taxonomies'] ) ? (array) $t['taxonomies'] : array(), array( $key ) ) );
			}
			update_option( self::TYPES, $types );
		} else {
			$store = self::types();
			unset( $store[ $key ] );
			update_option( self::TYPES, $store );
			$managed = array_values( array_diff( (array) Matam_Settings::get( 'post_types', array( 'post' ) ), array( $key ) ) );
			Matam_Settings::update( array( 'post_types' => $managed ? $managed : array( 'post' ) ) );
		}
		update_option( 'matam_flush_rewrite', 1, false );
		wp_safe_redirect( add_query_arg( 'matam_msg', 'deleted', admin_url( 'admin.php?page=matam-post-types' . ( 'tax' === $kind ? '&tab=taxonomies' : '' ) ) ) );
		exit;
	}
}
