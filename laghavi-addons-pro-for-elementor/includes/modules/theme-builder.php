<?php
/**
 * Theme Builder: design single, archive, search, 404 and WooCommerce product templates with Elementor,
 * choose where each one is used, and show it in place of the theme's content area.
 *
 * The theme's header and footer stay (get_header() / get_footer() are called around the template),
 * or the template can use a blank full-width canvas. In the editor, templates are previewed with a
 * sample post or term, so the theme widgets show real content.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/theme-builder/class-lgaep-tb-conditions.php';
require_once __DIR__ . '/theme-builder/class-lgaep-tb-admin.php';

/**
 * Theme Builder.
 */
class LGAEP_Theme_Builder {

	const POST_TYPE = 'lgaep_theme';

	const DOC_TYPE = 'lgaep-theme';

	/**
	 * Template chosen for this request.
	 *
	 * @var int
	 */
	private static $template = 0;

	/**
	 * Pre-rendered template HTML.
	 *
	 * @var string|null
	 */
	private static $html = null;

	/**
	 * Depth of preview query switches (so nested calls switch once).
	 *
	 * @var int
	 */
	private static $switched = 0;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'elementor_support' ), 20 );
		add_action( 'elementor/documents/register', array( __CLASS__, 'register_document' ) );
		add_action( 'template_redirect', array( __CLASS__, 'setup' ), 30 );
		add_filter( 'template_include', array( __CLASS__, 'template_include' ), 99 );
		LGAEP_TB_Admin::init();
	}

	/**
	 * Post type that holds the templates.
	 */
	public static function register() {
		$cap    = 'edit_theme_options';
		$labels = array(
			'name'               => __( 'Theme Builder', 'laghavi-addons-pro-for-elementor' ),
			'singular_name'      => __( 'Theme template', 'laghavi-addons-pro-for-elementor' ),
			'menu_name'          => __( 'Theme Builder', 'laghavi-addons-pro-for-elementor' ),
			'all_items'          => __( 'Theme Builder', 'laghavi-addons-pro-for-elementor' ),
			'add_new'            => __( 'Add new', 'laghavi-addons-pro-for-elementor' ),
			'add_new_item'       => __( 'Add new theme template', 'laghavi-addons-pro-for-elementor' ),
			'edit_item'          => __( 'Edit theme template', 'laghavi-addons-pro-for-elementor' ),
			'new_item'           => __( 'New theme template', 'laghavi-addons-pro-for-elementor' ),
			'view_item'          => __( 'Preview theme template', 'laghavi-addons-pro-for-elementor' ),
			'search_items'       => __( 'Search theme templates', 'laghavi-addons-pro-for-elementor' ),
			'not_found'          => __( 'No theme templates yet. Add a single post or archive template to get started.', 'laghavi-addons-pro-for-elementor' ),
			'not_found_in_trash' => __( 'No theme templates in the bin.', 'laghavi-addons-pro-for-elementor' ),
		);
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => class_exists( 'LGAE_Admin' ) ? LGAE_Admin::SLUG : true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				// Elementor previews the template on the front end, so it must be viewable (for editors only, see template_include()).
				'publicly_queryable'  => true,
				'query_var'           => true,
				'rewrite'             => false,
				'has_archive'         => false,
				'hierarchical'        => false,
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'delete_private_posts'   => $cap,
					'edit_published_posts'   => $cap,
					'edit_private_posts'     => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'create_posts'           => $cap,
					'read'                   => 'read',
				),
				'supports'            => array( 'title', 'elementor', 'revisions' ),
			)
		);
		add_post_type_support( self::POST_TYPE, 'elementor' );
	}

	/**
	 * Make sure Elementor lists our post type in its "Post types" setting (only writes when it is missing).
	 */
	public static function elementor_support() {
		$types = get_option( 'elementor_cpt_support', array( 'post', 'page' ) );
		$types = is_array( $types ) ? $types : array( 'post', 'page' );
		if ( ! in_array( self::POST_TYPE, $types, true ) ) {
			$types[] = self::POST_TYPE;
			update_option( 'elementor_cpt_support', $types );
		}
	}

	/**
	 * Our Elementor document type (it switches to the preview post or term while the editor renders).
	 *
	 * @param \Elementor\Core\Documents_Manager $manager Documents manager.
	 */
	public static function register_document( $manager ) {
		require_once __DIR__ . '/theme-builder/class-lgaep-tb-document.php';
		$manager->register_document_type( self::DOC_TYPE, 'LGAEP_TB_Document' );
	}

	/* ------------------------------------------------------------------
	 * Preview with a sample post or term.
	 * ------------------------------------------------------------------ */

	/**
	 * Query arguments that make the editor preview behave like the page the template is for.
	 *
	 * @param int $template_id Template ID.
	 * @return array
	 */
	public static function preview_query_args( $template_id ) {
		$m      = LGAEP_TB_Conditions::meta( $template_id );
		$sample = $m['preview'];
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$doc = \Elementor\Plugin::$instance->documents->get( $template_id );
			if ( $doc ) {
				$from_panel = (string) $doc->get_settings( 'lgaep_preview' );
				if ( '' !== $from_panel ) {
					$sample = $from_panel;
				}
			}
		}
		$parts = explode( ':', $sample, 2 );
		$what  = $parts[0];
		$value = isset( $parts[1] ) ? $parts[1] : '';

		if ( 'post' === $what && get_post( (int) $value ) ) {
			return array(
				'p'           => (int) $value,
				'post_type'   => get_post_type( (int) $value ),
				'post_status' => 'any',
			);
		}
		if ( 'term' === $what ) {
			$term = get_term( (int) $value );
			if ( $term instanceof WP_Term ) {
				return self::term_query_args( $term );
			}
		}
		if ( 'author' === $what && get_userdata( (int) $value ) ) {
			return array( 'author' => (int) $value );
		}
		if ( 'pt' === $what && post_type_exists( $value ) ) {
			return array( 'post_type' => $value );
		}
		if ( 'search' === $what && '' !== $value ) {
			return array( 's' => $value );
		}
		return self::auto_preview_args( $m );
	}

	/**
	 * Query arguments for a term archive.
	 *
	 * @param WP_Term $term Term.
	 * @return array
	 */
	private static function term_query_args( $term ) {
		if ( 'category' === $term->taxonomy ) {
			return array( 'cat' => $term->term_id );
		}
		if ( 'post_tag' === $term->taxonomy ) {
			return array( 'tag_id' => $term->term_id );
		}
		$tax = get_taxonomy( $term->taxonomy );
		if ( $tax && $tax->query_var ) {
			return array( $tax->query_var => $term->slug );
		}
		return array(
			'taxonomy' => $term->taxonomy,
			'term'     => $term->slug,
		);
	}

	/**
	 * When no sample is chosen: the newest item or first term that fits the template's first condition.
	 *
	 * @param array $m Template settings.
	 * @return array
	 */
	private static function auto_preview_args( $m ) {
		$first = array(
			'kind' => '',
			'sub'  => '',
			'ids'  => array(),
		);
		foreach ( $m['conditions'] as $c ) {
			if ( 'include' === $c['mode'] ) {
				$first = $c;
				break;
			}
		}
		switch ( $m['type'] ) {
			case '404':
				return array(
					'name'      => 'lgaep-preview-not-found',
					'post_type' => 'post',
				);
			case 'search':
				return array( 's' => self::sample_word() );
			case 'archive':
			case 'product-archive':
				if ( 'archive' === $first['kind'] && 0 === strpos( $first['sub'], 'tax:' ) ) {
					$tax   = substr( $first['sub'], 4 );
					$terms = $first['ids'] ? array( get_term( $first['ids'][0] ) ) : get_terms(
						array(
							'taxonomy'   => $tax,
							'number'     => 1,
							'orderby'    => 'count',
							'order'      => 'DESC',
							'hide_empty' => true,
						)
					);
					if ( ! is_wp_error( $terms ) && ! empty( $terms[0] ) && $terms[0] instanceof WP_Term ) {
						return self::term_query_args( $terms[0] );
					}
				}
				if ( 'archive' === $first['kind'] && 'author' === $first['sub'] ) {
					return array( 'author' => $first['ids'] ? $first['ids'][0] : get_current_user_id() );
				}
				if ( 'archive' === $first['kind'] && 0 === strpos( $first['sub'], 'pt:' ) ) {
					return array( 'post_type' => substr( $first['sub'], 3 ) );
				}
				if ( 'search' === $first['kind'] ) {
					return array( 's' => self::sample_word() );
				}
				if ( 'product-archive' === $m['type'] ) {
					return array( 'post_type' => 'product' );
				}
				return array( 'post_type' => 'post' );
		}
		// Single and product templates.
		$pt = 'product' === $m['type'] ? 'product' : 'post';
		if ( 'singular' === $first['kind'] ) {
			if ( $first['ids'] ) {
				return array(
					'p'           => $first['ids'][0],
					'post_type'   => 'any',
					'post_status' => 'any',
				);
			}
			if ( '' !== $first['sub'] && 'any' !== $first['sub'] ) {
				$pt = $first['sub'];
			}
		}
		$args = array(
			'post_type'      => $pt,
			'posts_per_page' => 1,
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		if ( 'in_term' === $first['kind'] && taxonomy_exists( $first['sub'] ) ) {
			$args['post_type'] = 'any';
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_tax_query -- One row, editor preview only.
				$first['ids'] ? array(
					'taxonomy' => $first['sub'],
					'terms'    => $first['ids'],
				) : array(
					'taxonomy' => $first['sub'],
					'operator' => 'EXISTS',
				),
			);
		}
		$found = get_posts( $args );
		if ( ! $found && 'post' !== $pt ) {
			$args['post_type'] = 'post';
			unset( $args['tax_query'] );
			$found = get_posts( $args );
		}
		if ( $found ) {
			return array(
				'p'         => (int) $found[0],
				'post_type' => get_post_type( (int) $found[0] ),
			);
		}
		return array( 'post_type' => $pt );
	}

	/**
	 * A word that finds something, for previewing search results.
	 *
	 * @return string
	 */
	private static function sample_word() {
		$latest = get_posts(
			array(
				'numberposts' => 1,
				'post_status' => 'publish',
			)
		);
		if ( $latest ) {
			$words = preg_split( '/\s+/', wp_strip_all_tags( $latest[0]->post_title ) );
			foreach ( (array) $words as $w ) {
				if ( function_exists( 'mb_strlen' ) ? mb_strlen( $w ) > 3 : strlen( $w ) > 3 ) {
					return $w;
				}
			}
		}
		return 'a';
	}

	/**
	 * Switch the global query to the sample (editor and template preview only).
	 *
	 * @param int $template_id Template ID.
	 */
	public static function switch_to_preview( $template_id ) {
		++self::$switched;
		if ( 1 < self::$switched || ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		\Elementor\Plugin::$instance->db->switch_to_query( self::preview_query_args( $template_id ), true );
		$m = LGAEP_TB_Conditions::meta( $template_id );
		if ( '404' === $m['type'] && isset( $GLOBALS['wp_query'] ) ) {
			// Widgets ask is_404() to show their "not found" text.
			$GLOBALS['wp_query']->set_404();
		}
	}

	/**
	 * Undo switch_to_preview().
	 */
	public static function restore_preview() {
		if ( self::$switched < 1 ) {
			return;
		}
		--self::$switched;
		if ( 0 === self::$switched && class_exists( '\Elementor\Plugin' ) ) {
			\Elementor\Plugin::$instance->db->restore_current_query();
		}
	}

	/**
	 * Is the query switched to a sample right now?
	 *
	 * @return bool
	 */
	public static function in_preview() {
		return self::$switched > 0;
	}

	/* ------------------------------------------------------------------
	 * Front end.
	 * ------------------------------------------------------------------ */

	/**
	 * Requests we stay out of.
	 *
	 * @return bool
	 */
	private static function skip() {
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_trackback() || is_singular( self::POST_TYPE ) ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check for Elementor's own previews.
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['elementor_library'] ) || is_singular( array( 'elementor_library', 'lgae_layout' ) ) ) {
			return true;
		}
		// A page set to Elementor's blank canvas asked for no theme at all.
		if ( is_singular() && 'elementor_canvas' === get_page_template_slug( get_queried_object_id() ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Choose the template for this request.
	 */
	public static function setup() {
		if ( self::skip() ) {
			return;
		}
		self::$template = LGAEP_TB_Conditions::find();
		if ( ! self::$template ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'prepare' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Template ID used on this request (0 for none).
	 *
	 * @return int
	 */
	public static function current() {
		return self::$template;
	}

	/**
	 * Build the template's markup before wp_head, so every widget can queue its files in the head.
	 */
	public static function prepare() {
		wp_enqueue_style( 'lgaep-theme-builder', LGAEP_URL . 'assets/css/theme-builder.css', array(), LGAEP_VERSION );
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		$elementor = \Elementor\Plugin::instance();
		$elementor->frontend->enqueue_styles();
		if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
			\Elementor\Core\Files\CSS\Post::create( self::$template )->enqueue();
		}
		self::$html = self::render( self::$template );
	}

	/**
	 * Template markup for the current request.
	 *
	 * @param int $id Template ID.
	 * @return string
	 */
	private static function render( $id ) {
		global $wp_query;
		if ( is_singular() && ! empty( $wp_query->post ) ) {
			// Sets the global post (and WooCommerce's global product, on "the_post") as the theme's loop would.
			$GLOBALS['post'] = $wp_query->post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Same post the main query holds.
			setup_postdata( $wp_query->post );
		}
		$html = (string) \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id );
		if ( is_singular() ) {
			wp_reset_postdata();
		}
		return $html;
	}

	/**
	 * Body classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		$m         = LGAEP_TB_Conditions::meta( self::$template );
		$classes[] = 'lgaep-tb';
		$classes[] = 'lgaep-tb-' . sanitize_html_class( $m['type'] );
		$classes[] = 'lgaep-tb-layout-' . $m['layout'];
		$classes[] = 'lgaep-tb-template-' . self::$template;
		return $classes;
	}

	/**
	 * Use our page file when a template was chosen (and for the template's own preview).
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function template_include( $template ) {
		if ( is_singular( self::POST_TYPE ) ) {
			if ( ! current_user_can( 'edit_theme_options' ) ) {
				global $wp_query;
				$wp_query->set_404();
				status_header( 404 );
				nocache_headers();
				$t = get_404_template();
				return $t ? $t : $template;
			}
			$m = LGAEP_TB_Conditions::meta( get_queried_object_id() );
			return __DIR__ . '/theme-builder/' . ( 'canvas' === $m['layout'] ? 'canvas.php' : 'page.php' );
		}
		if ( ! self::$template ) {
			return $template;
		}
		$m = LGAEP_TB_Conditions::meta( self::$template );
		return __DIR__ . '/theme-builder/' . ( 'canvas' === $m['layout'] ? 'canvas.php' : 'page.php' );
	}

	/**
	 * Print the template content (called from page.php and canvas.php).
	 */
	public static function print_content() {
		if ( is_singular( self::POST_TYPE ) ) {
			// The template's own page: Elementor's editor needs the_content() of this post.
			while ( have_posts() ) {
				the_post();
				echo '<div class="lgaep-tb-content lgaep-tb-content--preview">';
				the_content();
				echo '</div>';
			}
			return;
		}
		if ( null === self::$html && self::$template && class_exists( '\Elementor\Plugin' ) ) {
			self::$html = self::render( self::$template );
		}
		$m = LGAEP_TB_Conditions::meta( self::$template );
		echo '<div class="lgaep-tb-content lgaep-tb-content--' . esc_attr( $m['type'] ) . '">';
		if ( in_array( $m['type'], array( 'product', 'product-archive' ), true ) && function_exists( 'woocommerce_output_all_notices' ) ) {
			echo '<div class="woocommerce lgaep-tb-notices">';
			woocommerce_output_all_notices();
			echo '</div>';
		}
		echo (string) self::$html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
		echo '</div>';
	}

	/**
	 * Use block template parts instead of header.php / footer.php (block themes have none).
	 *
	 * @return bool
	 */
	public static function block_theme() {
		$block = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
		/**
		 * Filters whether the theme builder prints block template parts for the header and footer.
		 *
		 * @param bool $block Block theme.
		 */
		return (bool) apply_filters( 'lgaep_theme_builder_block_parts', $block );
	}
}
