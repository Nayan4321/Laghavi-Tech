<?php
/**
 * Header & Footer builder: design the site header, the footer and a block before the footer with Elementor,
 * choose where each one shows, and print it in place of the theme's own.
 *
 * Classic themes: our header.php / footer.php replace the theme's (hooked on get_header / get_footer).
 * Block themes, or themes that never call get_header(): the theme's header and footer are hidden with CSS
 * and ours are printed on wp_body_open / wp_footer.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/header-footer/class-lgae-hf-rules.php';
require_once __DIR__ . '/header-footer/class-lgae-hf-admin.php';

/**
 * Header & Footer builder.
 */
class LGAE_Header_Footer {

	const POST_TYPE = 'lgae_layout';

	/**
	 * Layout chosen for this request: header, footer, before_footer => post ID.
	 *
	 * @var array
	 */
	private static $chosen = array();

	/**
	 * Pre-rendered HTML per slot.
	 *
	 * @var array
	 */
	private static $html = array();

	/**
	 * What has been printed already.
	 *
	 * @var array
	 */
	private static $done = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'elementor_support' ), 20 );
		add_shortcode( 'lgae_layout', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'setup' ), 20 );
		add_filter( 'template_include', array( __CLASS__, 'layout_template' ), 99 );
		LGAE_HF_Admin::init();
	}

	/**
	 * The post type that holds the layouts.
	 */
	public static function register() {
		$labels = array(
			'name'               => __( 'Header & Footer', 'laghavi-addons-for-elementor' ),
			'singular_name'      => __( 'Layout', 'laghavi-addons-for-elementor' ),
			'menu_name'          => __( 'Header & Footer', 'laghavi-addons-for-elementor' ),
			'all_items'          => __( 'Header & Footer', 'laghavi-addons-for-elementor' ),
			'add_new'            => __( 'Add new', 'laghavi-addons-for-elementor' ),
			'add_new_item'       => __( 'Add new layout', 'laghavi-addons-for-elementor' ),
			'edit_item'          => __( 'Edit layout', 'laghavi-addons-for-elementor' ),
			'new_item'           => __( 'New layout', 'laghavi-addons-for-elementor' ),
			'view_item'          => __( 'View layout', 'laghavi-addons-for-elementor' ),
			'search_items'       => __( 'Search layouts', 'laghavi-addons-for-elementor' ),
			'not_found'          => __( 'No layouts yet. Add a header or a footer to get started.', 'laghavi-addons-for-elementor' ),
			'not_found_in_trash' => __( 'No layouts in the bin.', 'laghavi-addons-for-elementor' ),
		);
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => LGAE_Admin::SLUG,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'exclude_from_search' => true,
				// Elementor previews the layout on the front end, so it must be viewable (for editors only, see layout_template()).
				'publicly_queryable'  => true,
				'query_var'           => true,
				'rewrite'             => false,
				'has_archive'         => false,
				'hierarchical'        => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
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
	 * Single layouts open on Elementor's blank canvas (for the editor preview); visitors get a 404.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function layout_template( $template ) {
		if ( ! is_singular( self::POST_TYPE ) ) {
			return $template;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			$t = get_404_template();
			return $t ? $t : $template;
		}
		if ( defined( 'ELEMENTOR_PATH' ) && is_readable( ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php' ) ) {
			return ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';
		}
		return $template;
	}

	/**
	 * How to put our header and footer in: 'replace' (theme files swapped on get_header/get_footer) or 'css'
	 * (theme parts hidden, ours printed on wp_body_open/wp_footer).
	 *
	 * @return string
	 */
	public static function method() {
		$method = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? 'css' : 'replace';
		/**
		 * Filters how the header and footer are put in place: 'replace' or 'css'.
		 *
		 * @param string $method Method.
		 */
		$method = apply_filters( 'lgae_header_footer_method', $method );
		return in_array( $method, array( 'replace', 'css' ), true ) ? $method : 'replace';
	}

	/**
	 * Is this request one where we must stay out of the way?
	 *
	 * @return bool
	 */
	private static function skip() {
		if ( is_admin() || is_feed() || is_embed() || is_singular( self::POST_TYPE ) ) {
			return true;
		}
		// Elementor's blank canvas has no header or footer on purpose.
		if ( is_singular() && 'elementor_canvas' === get_page_template_slug( get_queried_object_id() ) ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check for the editor preview of a template.
		if ( isset( $_GET['elementor_library'] ) || is_singular( 'elementor_library' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Choose the layouts for this page and hook them in.
	 */
	public static function setup() {
		if ( self::skip() ) {
			return;
		}
		foreach ( array( 'header', 'before_footer', 'footer' ) as $type ) {
			$id = LGAE_HF_Rules::find( $type );
			if ( $id ) {
				self::$chosen[ $type ] = $id;
			}
		}
		if ( ! self::$chosen ) {
			return;
		}
		$method = self::method();
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'prepare' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );

		if ( isset( self::$chosen['header'] ) ) {
			if ( 'replace' === $method ) {
				add_action( 'get_header', array( __CLASS__, 'replace_header' ), 99 );
			}
			// Fallback (and the only way for block themes): print on wp_body_open.
			add_action( 'wp_body_open', array( __CLASS__, 'print_header' ), 1 );
		}
		if ( isset( self::$chosen['footer'] ) ) {
			if ( 'replace' === $method ) {
				add_action( 'get_footer', array( __CLASS__, 'replace_footer' ), 99 );
			}
			add_action( 'wp_footer', array( __CLASS__, 'print_footer_late' ), 1 );
		} elseif ( isset( self::$chosen['before_footer'] ) ) {
			if ( 'replace' === $method ) {
				add_action( 'get_footer', array( __CLASS__, 'print_before_footer' ), 99 );
			}
			add_action( 'wp_footer', array( __CLASS__, 'print_before_footer' ), 1 );
		}
		if ( 'css' === $method ) {
			add_action( 'wp_head', array( __CLASS__, 'hide_theme_parts' ), 99 );
		}
	}

	/**
	 * Styles, scripts and the Elementor markup, built before wp_head so every widget can queue its files in the head.
	 */
	public static function prepare() {
		$v = LGAE_VERSION;
		wp_enqueue_style( 'lgae-header-footer', LGAE_URL . 'assets/css/header-footer.css', array(), $v );
		wp_enqueue_script( 'lgae-header-footer', LGAE_URL . 'assets/js/header-footer.js', array(), $v, true );
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		$elementor = \Elementor\Plugin::instance();
		$elementor->frontend->enqueue_styles();
		foreach ( self::$chosen as $slot => $id ) {
			if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
				$css = \Elementor\Core\Files\CSS\Post::create( $id );
				$css->enqueue();
			}
			self::$html[ $slot ] = $elementor->frontend->get_builder_content_for_display( $id );
		}
	}

	/**
	 * Body classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		foreach ( array_keys( self::$chosen ) as $slot ) {
			$classes[] = 'lgae-has-' . str_replace( '_', '-', $slot );
		}
		if ( isset( self::$chosen['header'] ) ) {
			$meta = LGAE_HF_Rules::meta( self::$chosen['header'] );
			if ( $meta['transparent'] ) {
				$classes[] = 'lgae-has-transparent-header';
			}
		}
		return $classes;
	}

	/**
	 * Markup for one slot (rendered on demand if prepare() did not run).
	 *
	 * @param string $slot header|before_footer|footer.
	 * @return string
	 */
	private static function html( $slot ) {
		if ( ! isset( self::$chosen[ $slot ] ) ) {
			return '';
		}
		if ( ! isset( self::$html[ $slot ] ) && class_exists( '\Elementor\Plugin' ) ) {
			self::$html[ $slot ] = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( self::$chosen[ $slot ], true );
		}
		return isset( self::$html[ $slot ] ) ? (string) self::$html[ $slot ] : '';
	}

	/**
	 * Our header, wrapped in a <header> landmark with the sticky and transparent options.
	 */
	public static function print_header() {
		if ( ! empty( self::$done['header'] ) || ! isset( self::$chosen['header'] ) ) {
			return;
		}
		self::$done['header'] = true;
		$meta                 = LGAE_HF_Rules::meta( self::$chosen['header'] );
		$cls                  = 'lgae-hf-header';
		$attr                 = '';
		if ( $meta['sticky'] ) {
			$cls .= ' lgae-hf-header--sticky';
		}
		if ( $meta['transparent'] ) {
			$cls .= ' lgae-hf-header--transparent';
		}
		if ( '' !== $meta['sticky_bg'] ) {
			$attr = ' style="--lgae-hf-scrolled-bg: ' . esc_attr( $meta['sticky_bg'] ) . ';"';
		}
		echo '<a class="lgae-hf-skip lgae-sr-only" href="#lgae-hf-content">' . esc_html__( 'Skip to content', 'laghavi-addons-for-elementor' ) . '</a>';
		echo '<header id="lgae-masthead" class="' . esc_attr( $cls ) . '"' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr is escaped above.
		echo self::html( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
		echo '</header><span id="lgae-hf-content" tabindex="-1"></span>';
	}

	/**
	 * The block shown just before the footer.
	 */
	public static function print_before_footer() {
		if ( ! empty( self::$done['before_footer'] ) || ! isset( self::$chosen['before_footer'] ) ) {
			return;
		}
		self::$done['before_footer'] = true;
		echo '<div class="lgae-hf-before-footer">';
		echo self::html( 'before_footer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
		echo '</div>';
	}

	/**
	 * Our footer (with the block before it).
	 */
	public static function print_footer() {
		if ( ! empty( self::$done['footer'] ) || ! isset( self::$chosen['footer'] ) ) {
			return;
		}
		self::print_before_footer();
		self::$done['footer'] = true;
		echo '<footer id="lgae-colophon" class="lgae-hf-footer">';
		echo self::html( 'footer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output.
		echo '</footer>';
	}

	/**
	 * Fallback when the theme never called get_footer(): print the footer at the start of wp_footer.
	 */
	public static function print_footer_late() {
		self::print_footer();
	}

	/**
	 * Swap the theme's header.php for ours. The theme file is still loaded (some themes set things up there),
	 * but its output is thrown away.
	 *
	 * @param string|null $name Header name passed to get_header().
	 */
	public static function replace_header( $name ) {
		if ( ! empty( self::$done['header_template'] ) ) {
			return;
		}
		self::$done['header_template'] = true;
		require __DIR__ . '/header-footer/header.php';
		$templates = array();
		$name      = (string) $name;
		if ( '' !== $name ) {
			$templates[] = 'header-' . $name . '.php';
		}
		$templates[] = 'header.php';
		remove_all_actions( 'wp_head' );
		remove_all_actions( 'wp_body_open' );
		ob_start();
		locate_template( $templates, true );
		ob_end_clean();
	}

	/**
	 * Swap the theme's footer.php for ours.
	 *
	 * @param string|null $name Footer name passed to get_footer().
	 */
	public static function replace_footer( $name ) {
		if ( ! empty( self::$done['footer_template'] ) ) {
			return;
		}
		self::$done['footer_template'] = true;
		require __DIR__ . '/header-footer/footer.php';
		$templates = array();
		$name      = (string) $name;
		if ( '' !== $name ) {
			$templates[] = 'footer-' . $name . '.php';
		}
		$templates[] = 'footer.php';
		remove_all_actions( 'wp_footer' );
		ob_start();
		locate_template( $templates, true );
		ob_end_clean();
	}

	/**
	 * Hide the theme's own header/footer (block themes and the CSS method).
	 */
	public static function hide_theme_parts() {
		$sel = array();
		if ( isset( self::$chosen['header'] ) ) {
			$sel[] = 'body.lgae-has-header .wp-site-blocks > header';
			$sel[] = 'body.lgae-has-header .wp-site-blocks > .wp-block-template-part:first-child';
			$sel[] = 'body.lgae-has-header #masthead:not(#lgae-masthead)';
			$sel[] = 'body.lgae-has-header .site-header:not(.lgae-hf-header)';
		}
		if ( isset( self::$chosen['footer'] ) ) {
			$sel[] = 'body.lgae-has-footer .wp-site-blocks > footer';
			$sel[] = 'body.lgae-has-footer .wp-site-blocks > .wp-block-template-part:last-child';
			$sel[] = 'body.lgae-has-footer #colophon:not(#lgae-colophon)';
			$sel[] = 'body.lgae-has-footer .site-footer:not(.lgae-hf-footer)';
		}
		/**
		 * Filters the CSS selectors of theme parts hidden when our header or footer is used.
		 *
		 * @param array $sel Selectors.
		 */
		$sel = apply_filters( 'lgae_header_footer_hide_selectors', $sel );
		if ( ! $sel ) {
			return;
		}
		$css = implode( ',', array_map( 'wp_strip_all_tags', (array) $sel ) ) . '{display:none !important}';
		echo '<style id="lgae-hf-hide">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain selectors, tags stripped.
	}

	/**
	 * [lgae_layout id="123"] – show a layout (or any Elementor template) anywhere.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'lgae_layout' );
		$id   = absint( $atts['id'] );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || ! in_array( $post->post_type, array( self::POST_TYPE, 'elementor_library' ), true ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $id ) ) {
			return '';
		}
		static $depth = 0;
		if ( $depth > 2 ) {
			return '';
		}
		++$depth;
		$html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
		--$depth;
		return '<div class="lgae-hf-layout lgae-hf-layout-' . esc_attr( $id ) . '">' . $html . '</div>';
	}
}
