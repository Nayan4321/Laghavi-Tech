<?php
/**
 * Custom Code: site-wide code snippets (tracking codes, meta tags, scripts, styles) printed in the page head,
 * at the start of the body or in the footer, on the whole site or on chosen pages, in priority order.
 *
 * Safety: snippets are a post type only administrators who may post unfiltered HTML can create or change.
 * Snippets are printed as HTML, never run as PHP, and only when they were saved by such a user.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

/**
 * Custom Code.
 */
class LGAEP_Ext_Custom_Code {

	const POST_TYPE = 'lgaep_code';
	const CAP       = 'manage_options';

	/**
	 * Hooks.
	 */
	public static function init() {
		self::register();
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'user_has_cap', array( __CLASS__, 'caps' ), 10, 4 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_head' ), 99 );
		add_action( 'wp_body_open', array( __CLASS__, 'print_body' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'print_footer' ), 99 );
	}

	/**
	 * The post type (no front-end URL, no REST, no block editor).
	 */
	public static function register() {
		$cap = self::CAP;
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Custom Code', 'laghavi-addons-pro-for-elementor' ),
					'singular_name' => __( 'Code snippet', 'laghavi-addons-pro-for-elementor' ),
					'add_new'       => __( 'Add snippet', 'laghavi-addons-pro-for-elementor' ),
					'add_new_item'  => __( 'Add code snippet', 'laghavi-addons-pro-for-elementor' ),
					'edit_item'     => __( 'Edit code snippet', 'laghavi-addons-pro-for-elementor' ),
					'all_items'     => __( 'Custom Code', 'laghavi-addons-pro-for-elementor' ),
					'not_found'     => __( 'No snippets yet.', 'laghavi-addons-pro-for-elementor' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'lgae',
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'query_var'           => false,
				'rewrite'             => false,
				'supports'            => array( 'title' ),
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'create_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'edit_published_posts'   => $cap,
				),
			)
		);
	}

	/**
	 * Only users who may post unfiltered HTML may touch snippets: without it, the snippet capabilities are refused.
	 *
	 * @param array   $allcaps All caps of the user.
	 * @param array   $caps    Required caps.
	 * @param array   $args    Requested cap and args.
	 * @param WP_User $user    User.
	 * @return array
	 */
	public static function caps( $allcaps, $caps, $args, $user ) {
		unset( $user );
		if ( empty( $args[0] ) || empty( $args[2] ) ) {
			return $allcaps;
		}
		if ( in_array( $args[0], array( 'edit_post', 'delete_post' ), true ) && self::POST_TYPE === get_post_type( (int) $args[2] ) && empty( $allcaps['unfiltered_html'] ) ) {
			foreach ( $caps as $c ) {
				$allcaps[ $c ] = false;
			}
		}
		return $allcaps;
	}

	/**
	 * Places the code can go.
	 *
	 * @return array
	 */
	public static function locations() {
		return array(
			'head'   => __( 'Page head (before </head>)', 'laghavi-addons-pro-for-elementor' ),
			'body'   => __( 'Start of the body (after <body>)', 'laghavi-addons-pro-for-elementor' ),
			'footer' => __( 'Footer (before </body>)', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Settings of one snippet.
	 *
	 * @param int $id Post ID.
	 * @return array
	 */
	public static function meta( $id ) {
		$loc  = (string) get_post_meta( $id, '_lgaep_code_location', true );
		$show = (string) get_post_meta( $id, '_lgaep_code_show', true );
		return array(
			'code'     => (string) get_post_meta( $id, '_lgaep_code', true ),
			'location' => isset( self::locations()[ $loc ] ) ? $loc : 'head',
			'priority' => (int) get_post_meta( $id, '_lgaep_code_priority', true ),
			'show'     => in_array( $show, array( 'all', 'include', 'exclude' ), true ) ? $show : 'all',
			'ids'      => array_values( array_filter( array_map( 'absint', (array) get_post_meta( $id, '_lgaep_code_ids', true ) ) ) ),
			'hash'     => (string) get_post_meta( $id, '_lgaep_code_hash', true ),
		);
	}

	/**
	 * Code editor on the edit screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}
		$settings = wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
		if ( false !== $settings ) {
			wp_add_inline_script( 'code-editor', 'jQuery(function(){var t=document.getElementById("lgaep-code");if(t){wp.codeEditor.initialize(t,' . wp_json_encode( $settings ) . ');}});' );
		}
	}

	/**
	 * Meta box.
	 */
	public static function add_box() {
		add_meta_box( 'lgaep-code-box', __( 'Code and where it goes', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Meta box content.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function box( $post ) {
		$m = self::meta( $post->ID );
		wp_nonce_field( 'lgaep_code_save', 'lgaep_code_nonce' );
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your account may not add unfiltered HTML, so it cannot change code snippets.', 'laghavi-addons-pro-for-elementor' ) . '</p></div>';
		}
		echo '<p><label for="lgaep-code"><strong>' . esc_html__( 'Code', 'laghavi-addons-pro-for-elementor' ) . '</strong></label><br />';
		echo '<textarea id="lgaep-code" name="lgaep_code" rows="14" class="large-text code">' . esc_textarea( $m['code'] ) . '</textarea></p>';
		echo '<p class="description">' . esc_html__( 'HTML, <script> or <style> tags, exactly as the service gave them to you. The code is added to the page as it is; it is never run as PHP.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row"><label for="lgaep-code-location">' . esc_html__( 'Location', 'laghavi-addons-pro-for-elementor' ) . '</label></th><td><select id="lgaep-code-location" name="lgaep_code_location">';
		foreach ( self::locations() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $m['location'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th scope="row"><label for="lgaep-code-priority">' . esc_html__( 'Priority', 'laghavi-addons-pro-for-elementor' ) . '</label></th><td><input type="number" class="small-text" id="lgaep-code-priority" name="lgaep_code_priority" min="1" max="100" value="' . esc_attr( $m['priority'] ? $m['priority'] : 10 ) . '" /><p class="description">' . esc_html__( 'Lower numbers print first.', 'laghavi-addons-pro-for-elementor' ) . '</p></td></tr>';
		$shows = array(
			'all'     => __( 'Whole site', 'laghavi-addons-pro-for-elementor' ),
			'include' => __( 'Only on the pages below', 'laghavi-addons-pro-for-elementor' ),
			'exclude' => __( 'Whole site except the pages below', 'laghavi-addons-pro-for-elementor' ),
		);
		echo '<tr><th scope="row"><label for="lgaep-code-show">' . esc_html__( 'Show on', 'laghavi-addons-pro-for-elementor' ) . '</label></th><td><select id="lgaep-code-show" name="lgaep_code_show">';
		foreach ( $shows as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $m['show'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th scope="row"><label for="lgaep-code-ids">' . esc_html__( 'Pages', 'laghavi-addons-pro-for-elementor' ) . '</label></th><td><select id="lgaep-code-ids" name="lgaep_code_ids[]" multiple size="8" style="min-width:320px">';
		$pages = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => 300,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $pages as $p ) {
			echo '<option value="' . esc_attr( $p->ID ) . '" ' . selected( in_array( (int) $p->ID, $m['ids'], true ), true, false ) . '>' . esc_html( get_the_title( $p ) . ' (' . $p->post_type . ' #' . $p->ID . ')' ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'Hold Ctrl (Cmd on a Mac) to choose more than one.', 'laghavi-addons-pro-for-elementor' ) . '</p></td></tr>';
		echo '</tbody></table>';
	}

	/**
	 * Save the meta box.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		unset( $post );
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['lgaep_code_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lgaep_code_nonce'] ) ), 'lgaep_code_save' ) ) {
			return;
		}
		if ( ! current_user_can( self::CAP ) || ! current_user_can( 'unfiltered_html' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw code from a user allowed to post unfiltered HTML; stored as written, printed only as HTML.
		$code = isset( $_POST['lgaep_code'] ) ? trim( (string) wp_unslash( $_POST['lgaep_code'] ) ) : '';
		$loc  = isset( $_POST['lgaep_code_location'] ) ? sanitize_key( wp_unslash( $_POST['lgaep_code_location'] ) ) : 'head';
		$show = isset( $_POST['lgaep_code_show'] ) ? sanitize_key( wp_unslash( $_POST['lgaep_code_show'] ) ) : 'all';
		$ids  = isset( $_POST['lgaep_code_ids'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['lgaep_code_ids'] ) ) ) ) : array();
		$prio = isset( $_POST['lgaep_code_priority'] ) ? max( 1, min( 100, absint( wp_unslash( $_POST['lgaep_code_priority'] ) ) ) ) : 10;
		self::store( $post_id, $code, $loc, $show, $ids, $prio );
	}

	/**
	 * Store a snippet's settings and mark the code as saved by a trusted user.
	 *
	 * @param int    $post_id Post.
	 * @param string $code    Code.
	 * @param string $loc     head|body|footer.
	 * @param string $show    all|include|exclude.
	 * @param int[]  $ids     Page IDs.
	 * @param int    $prio    Priority.
	 */
	public static function store( $post_id, $code, $loc, $show, $ids, $prio ) {
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			return;
		}
		update_post_meta( $post_id, '_lgaep_code', wp_slash( $code ) );
		update_post_meta( $post_id, '_lgaep_code_location', isset( self::locations()[ $loc ] ) ? $loc : 'head' );
		update_post_meta( $post_id, '_lgaep_code_show', in_array( $show, array( 'all', 'include', 'exclude' ), true ) ? $show : 'all' );
		update_post_meta( $post_id, '_lgaep_code_ids', array_map( 'absint', (array) $ids ) );
		update_post_meta( $post_id, '_lgaep_code_priority', max( 1, min( 100, (int) $prio ) ) );
		update_post_meta( $post_id, '_lgaep_code_hash', wp_hash( $code ) );
	}

	/**
	 * List columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function columns( $cols ) {
		$date = isset( $cols['date'] ) ? $cols['date'] : '';
		unset( $cols['date'] );
		$cols['lgaep_location'] = __( 'Location', 'laghavi-addons-pro-for-elementor' );
		$cols['lgaep_priority'] = __( 'Priority', 'laghavi-addons-pro-for-elementor' );
		if ( $date ) {
			$cols['date'] = $date;
		}
		return $cols;
	}

	/**
	 * List column values.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post.
	 */
	public static function column( $col, $post_id ) {
		$m = self::meta( $post_id );
		if ( 'lgaep_location' === $col ) {
			echo esc_html( self::locations()[ $m['location'] ] );
		} elseif ( 'lgaep_priority' === $col ) {
			echo esc_html( (string) ( $m['priority'] ? $m['priority'] : 10 ) );
		}
	}

	/**
	 * Published snippets, sorted by priority.
	 *
	 * @return array
	 */
	private static function snippets() {
		static $list = null;
		if ( null !== $list ) {
			return $list;
		}
		$ids  = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 200,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$list = array();
		foreach ( $ids as $id ) {
			$m = self::meta( $id );
			if ( '' === trim( $m['code'] ) || ! hash_equals( $m['hash'], wp_hash( $m['code'] ) ) ) {
				continue;
			}
			$m['id'] = $id;
			$list[]  = $m;
		}
		usort(
			$list,
			function ( $a, $b ) {
				return ( $a['priority'] - $b['priority'] ) ? $a['priority'] - $b['priority'] : $a['id'] - $b['id'];
			}
		);
		return $list;
	}

	/**
	 * Does a snippet apply to this request?
	 *
	 * @param array $m Snippet.
	 * @return bool
	 */
	private static function matches( $m ) {
		if ( 'all' === $m['show'] ) {
			return true;
		}
		$current = is_singular() ? (int) get_queried_object_id() : 0;
		if ( is_home() && ! is_front_page() ) {
			$current = (int) get_option( 'page_for_posts' );
		}
		$in = $current && in_array( $current, $m['ids'], true );
		return 'include' === $m['show'] ? $in : ! $in;
	}

	/**
	 * Print the snippets for one location.
	 *
	 * @param string $loc Location.
	 */
	private static function output( $loc ) {
		if ( is_admin() || LGAEP_Ext_Pro::is_editor() || is_feed() ) {
			return;
		}
		foreach ( self::snippets() as $m ) {
			if ( $loc === $m['location'] && self::matches( $m ) ) {
				// Saved by an administrator allowed to post unfiltered HTML (checked by hash); printed as written, like a theme's code box.
				echo "\n" . $m['code'] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted snippet, see above.
			}
		}
	}

	/**
	 * Head.
	 */
	public static function print_head() {
		self::output( 'head' );
	}

	/**
	 * Body start.
	 */
	public static function print_body() {
		self::output( 'body' );
	}

	/**
	 * Footer.
	 */
	public static function print_footer() {
		self::output( 'footer' );
	}
}
