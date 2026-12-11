<?php
/**
 * Popup builder: popups, slide-ins, bars, full-screen and side panels designed with Elementor.
 *
 * The server decides which popups belong on a page (pages, login state, roles) and prints only those.
 * The browser script runs the triggers (time, scroll, element, click, inactivity, exit intent), the
 * advanced rules (devices, visits, URL parameter, referrer) and the frequency (kept in localStorage).
 * Any link to "#lgaep-popup-<id>" opens that popup, and "#lgaep-popup-close" closes it.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/popup-builder/class-lgaep-popup-rules.php';
require_once __DIR__ . '/popup-builder/class-lgaep-popup-admin.php';

/**
 * Popup builder.
 */
class LGAEP_Popup_Builder {

	const POST_TYPE = 'lgaep_popup';

	/**
	 * Popups chosen by their rules for this request: id => settings.
	 *
	 * @var array
	 */
	private static $chosen = array();

	/**
	 * Popups asked for by a link on the page: id => true.
	 *
	 * @var array
	 */
	private static $linked = array();

	/**
	 * Pre-rendered markup: id => html.
	 *
	 * @var array
	 */
	private static $html = array();

	/**
	 * Popups already printed.
	 *
	 * @var array
	 */
	private static $printed = array();

	/**
	 * Whether the visit counter must run on this page.
	 *
	 * @var bool
	 */
	private static $count = false;

	/**
	 * Whether this request shows popups at all.
	 *
	 * @var bool
	 */
	private static $live = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'elementor_support' ), 20 );
		add_filter( 'template_include', array( __CLASS__, 'popup_template' ), 99 );
		add_action( 'template_redirect', array( __CLASS__, 'setup' ), 30 );
		add_action( 'elementor/dynamic_tags/register', array( __CLASS__, 'dynamic_tag' ) );
		add_shortcode( 'lgaep_popup_link', array( __CLASS__, 'shortcode' ) );
		LGAEP_Popup_Admin::init();
	}

	/**
	 * The post type that holds the popups (under the Laghavi Addons menu).
	 */
	public static function register() {
		$labels = array(
			'name'               => __( 'Popups', 'laghavi-addons-pro-for-elementor' ),
			'singular_name'      => __( 'Popup', 'laghavi-addons-pro-for-elementor' ),
			'menu_name'          => __( 'Popups', 'laghavi-addons-pro-for-elementor' ),
			'all_items'          => __( 'Popups', 'laghavi-addons-pro-for-elementor' ),
			'add_new'            => __( 'Add new', 'laghavi-addons-pro-for-elementor' ),
			'add_new_item'       => __( 'Add new popup', 'laghavi-addons-pro-for-elementor' ),
			'edit_item'          => __( 'Edit popup', 'laghavi-addons-pro-for-elementor' ),
			'new_item'           => __( 'New popup', 'laghavi-addons-pro-for-elementor' ),
			'view_item'          => __( 'Preview popup', 'laghavi-addons-pro-for-elementor' ),
			'search_items'       => __( 'Search popups', 'laghavi-addons-pro-for-elementor' ),
			'not_found'          => __( 'No popups yet. Add one to get started.', 'laghavi-addons-pro-for-elementor' ),
			'not_found_in_trash' => __( 'No popups in the bin.', 'laghavi-addons-pro-for-elementor' ),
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
				'exclude_from_search' => true,
				// Elementor previews the popup on the front end, so it must be viewable (editors only, see popup_template()).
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
	 * Make sure Elementor lists our post type in its "Post types" setting (writes only when missing).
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
	 * A single popup opens on Elementor's blank canvas for editors (the editor preview); visitors get a 404.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function popup_template( $template ) {
		if ( ! is_singular( self::POST_TYPE ) ) {
			return $template;
		}
		if ( ! current_user_can( 'edit_post', get_queried_object_id() ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			$t = get_404_template();
			return $t ? $t : $template;
		}
		add_action( 'wp_head', array( __CLASS__, 'preview_style' ), 99 );
		add_filter(
			'body_class',
			static function ( $c ) {
				$c[] = 'lgaep-popup-preview';
				return $c;
			}
		);
		if ( defined( 'ELEMENTOR_PATH' ) && is_readable( ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php' ) ) {
			return ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';
		}
		return $template;
	}

	/**
	 * In the editor preview, show the content at the popup's width and colours.
	 */
	public static function preview_style() {
		$id  = (int) get_queried_object_id();
		$m   = LGAEP_Popup_Rules::get( $id );
		$w   = in_array( $m['layout'], array( 'bar-top', 'bar-bottom', 'fullscreen' ), true ) ? '100%' : ( $m['width'] ? $m['width'] . $m['width_unit'] : '600px' );
		$css = 'body.lgaep-popup-preview{background:#e5e7eb;}'
			. 'body.lgaep-popup-preview .elementor-' . $id . '{max-width:' . $w . ';margin:40px auto;background:' . $m['bg'] . ';border-radius:' . $m['radius'] . 'px;padding:' . $m['padding'] . 'px;box-shadow:0 20px 50px rgba(15,23,42,.2);overflow:hidden;}';
		echo '<style id="lgaep-popup-preview">' . wp_strip_all_tags( $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from cleaned settings, tags stripped.
	}

	/**
	 * Requests where popups stay out of the way.
	 *
	 * @return bool
	 */
	private static function skip() {
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_singular( self::POST_TYPE ) ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only checks for Elementor's editor preview.
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['elementor_library'] ) || is_singular( 'elementor_library' ) ) {
			return true;
		}
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return true;
		}
		/**
		 * Filters whether popups are left out of this request.
		 *
		 * @param bool $skip Skip.
		 */
		return (bool) apply_filters( 'lgaep_popups_skip', false );
	}

	/**
	 * All published popups.
	 *
	 * @return int[]
	 */
	public static function all_ids() {
		static $ids = null;
		if ( null === $ids ) {
			$ids = get_posts(
				array(
					'post_type'        => self::POST_TYPE,
					'post_status'      => 'publish',
					'posts_per_page'   => 200,
					'orderby'          => array(
						'menu_order' => 'ASC',
						'date'       => 'DESC',
					),
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => false,
				)
			);
			$ids = array_map( 'intval', (array) $ids );
			if ( $ids ) {
				update_postmeta_cache( $ids );
			}
		}
		return $ids;
	}

	/**
	 * Choose the popups for this page.
	 */
	public static function setup() {
		if ( self::skip() ) {
			return;
		}
		self::$live = true;
		foreach ( self::all_ids() as $id ) {
			$m = LGAEP_Popup_Rules::get( $id );
			if ( $m['r_views'] || $m['r_sessions'] ) {
				self::$count = true;
			}
			if ( LGAEP_Popup_Rules::has_trigger( $m ) && LGAEP_Popup_Rules::matches( $m ) ) {
				self::$chosen[ $id ] = $m;
			}
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'prepare' ), 20 );
		add_filter( 'elementor/frontend/the_content', array( __CLASS__, 'scan' ) );
		add_filter( 'the_content', array( __CLASS__, 'scan' ), 99 );
		add_filter( 'wp_nav_menu', array( __CLASS__, 'scan' ) );
		add_filter( 'widget_text', array( __CLASS__, 'scan' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_popups' ), 5 );
	}

	/**
	 * Note popups linked from some markup ("#lgaep-popup-12").
	 *
	 * @param string $html Markup.
	 * @return string Unchanged markup.
	 */
	public static function scan( $html ) {
		if ( is_string( $html ) && false !== strpos( $html, 'lgaep-popup-' ) && preg_match_all( '/#lgaep-popup-(\d+)/', $html, $m ) ) {
			foreach ( $m[1] as $id ) {
				self::need( (int) $id );
			}
		}
		return $html;
	}

	/**
	 * Ask for a popup on this page (used by links, the dynamic tag and the shortcode).
	 *
	 * @param int $id Popup ID.
	 */
	public static function need( $id ) {
		$id = (int) $id;
		if ( $id > 0 && ! isset( self::$chosen[ $id ] ) ) {
			self::$linked[ $id ] = true;
		}
	}

	/**
	 * Styles, scripts and the Elementor markup of chosen popups, built before wp_head so their files load in the head.
	 */
	public static function prepare() {
		self::assets();
		if ( ! self::$chosen ) {
			if ( self::$count ) {
				wp_enqueue_script( 'lgaep-popup-builder' );
			}
			return;
		}
		self::enqueue();
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		$elementor = \Elementor\Plugin::instance();
		$elementor->frontend->enqueue_styles();
		foreach ( array_keys( self::$chosen ) as $id ) {
			if ( class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
				$css = \Elementor\Core\Files\CSS\Post::create( $id );
				$css->enqueue();
			}
			self::$html[ $id ] = self::content( $id, false );
		}
	}

	/**
	 * Register our files.
	 */
	private static function assets() {
		if ( wp_script_is( 'lgaep-popup-builder', 'registered' ) ) {
			return;
		}
		wp_register_style( 'lgaep-popup-builder', LGAEP_URL . 'assets/css/popup-builder.css', array(), LGAEP_VERSION );
		wp_register_script( 'lgaep-popup-builder', LGAEP_URL . 'assets/js/popup-builder.js', array(), LGAEP_VERSION, true );
		wp_localize_script(
			'lgaep-popup-builder',
			'LGAEP_POPUP_I18N',
			array(
				'close' => __( 'Close', 'laghavi-addons-pro-for-elementor' ),
			)
		);
	}

	/**
	 * Queue our files.
	 */
	private static function enqueue() {
		self::assets();
		wp_enqueue_style( 'lgaep-popup-builder' );
		wp_enqueue_script( 'lgaep-popup-builder' );
	}

	/**
	 * Elementor markup of a popup.
	 *
	 * @param int  $id       Popup ID.
	 * @param bool $with_css Print its CSS inline (when it was not queued in the head).
	 * @return string
	 */
	private static function content( $id, $with_css ) {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}
		static $depth = 0;
		if ( $depth > 2 ) {
			return '';
		}
		++$depth;
		$html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, $with_css );
		--$depth;
		return (string) $html;
	}

	/**
	 * Print the popups at the end of the page.
	 */
	public static function print_popups() {
		foreach ( self::$chosen as $id => $m ) {
			self::print_one( $id, $m );
		}
		// Popups opened by links: they may add links to more popups, so go round a few times.
		for ( $round = 0; $round < 3 && self::$linked; $round++ ) {
			$ids          = array_keys( self::$linked );
			self::$linked = array();
			foreach ( $ids as $id ) {
				if ( isset( self::$printed[ $id ] ) ) {
					continue;
				}
				$post = get_post( $id );
				if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
					continue;
				}
				$m = LGAEP_Popup_Rules::get( $id );
				// A linked popup is only opened by its links; its automatic triggers run only where its rules match.
				if ( ! LGAEP_Popup_Rules::matches( $m ) ) {
					foreach ( array( 't_load', 't_scroll', 't_element', 't_click', 't_idle', 't_exit' ) as $k ) {
						$m[ $k ] = '';
					}
				}
				self::print_one( $id, $m );
			}
		}
	}

	/**
	 * One popup.
	 *
	 * @param int   $id Popup ID.
	 * @param array $m  Settings.
	 */
	private static function print_one( $id, $m ) {
		if ( isset( self::$printed[ $id ] ) ) {
			return;
		}
		self::$printed[ $id ] = true;
		self::enqueue();
		$html = isset( self::$html[ $id ] ) ? self::$html[ $id ] : self::content( $id, true );
		if ( '' === trim( $html ) ) {
			return;
		}
		self::scan( $html );
		echo self::wrap( $id, $m, $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wrap(); Elementor output.
	}

	/**
	 * Popup frame around the Elementor content.
	 *
	 * @param int    $id   Popup ID.
	 * @param array  $m    Settings.
	 * @param string $html Elementor markup.
	 * @return string
	 */
	public static function wrap( $id, $m, $html ) {
		$layout = $m['layout'];
		$cls    = array( 'lgaep-popup', 'lgaep-popup--' . $layout, 'lgaep-popup--close-' . $m['close_position'] );
		if ( 'slide' === $layout ) {
			$cls[] = 'lgaep-popup--' . $m['corner'];
		}
		if ( 'yes' === $m['overlay'] ) {
			$cls[] = 'lgaep-popup--overlay';
		}
		if ( 'yes' === $m['shadow'] ) {
			$cls[] = 'lgaep-popup--shadow';
		}
		$vars = array(
			'--lgaep-pp-w'       => $m['width'] ? $m['width'] . $m['width_unit'] : '',
			'--lgaep-pp-h'       => $m['height'] ? $m['height'] . $m['height_unit'] : '',
			'--lgaep-pp-bg'      => $m['bg'],
			'--lgaep-pp-radius'  => $m['radius'] . 'px',
			'--lgaep-pp-pad'     => $m['padding'] . 'px',
			'--lgaep-pp-overlay' => self::rgba( $m['overlay_color'], $m['overlay_alpha'] ),
			'--lgaep-pp-close'   => $m['close_color'],
			'--lgaep-pp-speed'   => $m['anim_speed'] . 'ms',
		);
		$style  = '';
		foreach ( $vars as $k => $v ) {
			if ( '' !== $v ) {
				$style .= $k . ':' . $v . ';';
			}
		}
		$title = get_the_title( $id );
		$label = '' !== $title ? $title : __( 'Popup', 'laghavi-addons-pro-for-elementor' );
		$modal = in_array( $layout, array( 'modal', 'fullscreen', 'panel-left', 'panel-right' ), true );

		$out  = '<div id="lgaep-popup-' . esc_attr( $id ) . '" class="' . esc_attr( implode( ' ', $cls ) ) . '" style="' . esc_attr( $style ) . '"';
		$out .= ' data-lgaep-popup="' . esc_attr( wp_json_encode( LGAEP_Popup_Rules::for_js( $id, $m ) ) ) . '"';
		$out .= ' data-anim-in="' . esc_attr( $m['anim_in'] ) . '" data-anim-out="' . esc_attr( $m['anim_out'] ) . '" hidden>';
		if ( 'yes' === $m['overlay'] ) {
			$out .= '<div class="lgaep-popup__overlay"></div>';
		}
		$out .= '<div class="lgaep-popup__dialog" role="dialog" aria-modal="' . ( $modal ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $label ) . '" tabindex="-1">';
		if ( 'yes' === $m['close_button'] ) {
			$out .= '<button type="button" class="lgaep-popup__close" aria-label="' . esc_attr__( 'Close', 'laghavi-addons-pro-for-elementor' ) . '"' . ( $m['close_delay'] ? ' hidden' : '' ) . '>'
				. '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" fill="none"/></svg></button>';
		}
		$out .= '<div class="lgaep-popup__content">' . $html . '</div>';
		$out .= '</div></div>';
		return $out;
	}

	/**
	 * Hex colour plus opacity as rgba().
	 *
	 * @param string $hex   #rrggbb.
	 * @param int    $alpha 0–100.
	 * @return string
	 */
	private static function rgba( $hex, $alpha ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return 'rgba(15,23,42,.6)';
		}
		return sprintf( 'rgba(%d,%d,%d,%s)', hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ), round( max( 0, min( 100, (int) $alpha ) ) / 100, 2 ) );
	}

	/**
	 * Popup titles for choosers: id => title.
	 *
	 * @return array
	 */
	public static function options() {
		$out   = array();
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $p ) {
			/* translators: %d: popup ID. */
			$out[ $p->ID ] = '' !== $p->post_title ? $p->post_title : sprintf( __( 'Popup #%d', 'laghavi-addons-pro-for-elementor' ), $p->ID );
		}
		return $out;
	}

	/**
	 * "Popup" dynamic tag for link fields.
	 *
	 * @param \Elementor\Core\DynamicTags\Manager $tags Dynamic tags manager.
	 */
	public static function dynamic_tag( $tags ) {
		require_once __DIR__ . '/popup-builder/class-lgaep-popup-tag.php';
		$tags->register_group( 'lgaep', array( 'title' => __( 'Laghavi Addons', 'laghavi-addons-pro-for-elementor' ) ) );
		$tags->register( new LGAEP_Popup_Tag() );
	}

	/**
	 * [lgaep_popup_link id="12" text="Open"] – a link that opens a popup.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'text'  => __( 'Open', 'laghavi-addons-pro-for-elementor' ),
				'class' => '',
			),
			$atts,
			'lgaep_popup_link'
		);
		$id   = absint( $atts['id'] );
		if ( ! $id ) {
			return '';
		}
		self::need( $id );
		$cls = trim( 'lgaep-popup-link ' . sanitize_html_class( $atts['class'] ) );
		return '<a href="#lgaep-popup-' . esc_attr( $id ) . '" class="' . esc_attr( $cls ) . '">' . esc_html( $atts['text'] ) . '</a>';
	}
}
