<?php
/**
 * Header & footer sets: replace the theme's header and footer with one of nine designed sets,
 * keeping the theme's pages, content and features.
 *
 * Classic themes: on "get_header" our document start and header are printed, then the theme's header.php
 * is loaded once into a buffer and thrown away, so WordPress's own require_once of it does nothing.
 * The footer works the same way on "get_footer". Block themes: the header and footer template parts are
 * swapped while the page is rendered.
 *
 * @package Manohara_Menu_Design_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Header & footer sets.
 */
class MNHP_Site {

	const OPTION = 'mnhp_site';
	const PAGE   = 'mnhp-header-footer';
	const GROUP  = 'Manohara Header & Footer';

	/**
	 * Settings in use on this request (with a preview applied).
	 *
	 * @var array|null
	 */
	private static $current = null;

	/**
	 * Parts already printed.
	 *
	 * @var array
	 */
	private static $done = array();

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'locations' ), 20 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_mnhp_site_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_strings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'template_redirect', array( __CLASS__, 'front' ), 1 );
	}

	/*
	 * Settings.
	 */

	/**
	 * The sets.
	 *
	 * @return array
	 */
	public static function sets() {
		static $sets = null;
		if ( null === $sets ) {
			$sets = require MNHP_DIR . 'includes/site-sets.php';
		}
		return $sets;
	}

	/**
	 * Font choices: system fonts, nothing is downloaded from other sites.
	 *
	 * @return array key => array( label, stack ).
	 */
	public static function fonts() {
		return array(
			'theme'     => array( __( 'The theme’s font', 'manohara-menu-design-pro' ), 'inherit' ),
			'sans'      => array( __( 'Clean sans-serif', 'manohara-menu-design-pro' ), 'system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif' ),
			'grotesk'   => array( __( 'Modern grotesque', 'manohara-menu-design-pro' ), '"Inter","Helvetica Neue",Helvetica,Arial,system-ui,sans-serif' ),
			'serif'     => array( __( 'Book serif', 'manohara-menu-design-pro' ), '"Iowan Old Style","Palatino Linotype",Palatino,"Book Antiqua",Georgia,serif' ),
			'display'   => array( __( 'High-contrast serif', 'manohara-menu-design-pro' ), 'Didot,"Bodoni 72","Bodoni MT","Playfair Display",Georgia,serif' ),
			'mono'      => array( __( 'Typewriter (monospace)', 'manohara-menu-design-pro' ), 'ui-monospace,"SFMono-Regular","JetBrains Mono",Menlo,Consolas,monospace' ),
			'condensed' => array( __( 'Tall condensed', 'manohara-menu-design-pro' ), '"Oswald","Bebas Neue","Arial Narrow","Roboto Condensed",Impact,sans-serif' ),
			'custom'    => array( __( 'Another font your site loads (type its name)', 'manohara-menu-design-pro' ), '' ),
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'        => 'off',
			'set'            => 'island',
			'logo'           => 0,
			'logo_width'     => 140,
			'name'           => '',
			'bg'             => '',
			'text'           => '',
			'accent'         => '',
			'accent_text'    => '',
			'footer_bg'      => '',
			'footer_text'    => '',
			'font_body'      => '',
			'font_head'      => '',
			'font_custom'    => '',
			'sticky'         => '',
			'transparent'    => '',
			'breakpoint'     => 0,
			'announce'       => '',
			'announce_url'   => '',
			'announce_style' => 'auto',
			'btn_text'       => '',
			'btn_url'        => '',
			'btn2_text'      => '',
			'btn2_url'       => '',
			'menu_label'     => '',
			'search'         => 1,
			'lang'           => 1,
			'account'        => 0,
			'cart'           => 1,
			'tagline'        => '',
			'statement'      => '',
			'cta_title'      => '',
			'cta_text'       => '',
			'cta_button'     => '',
			'cta_url'        => '',
			'contact'        => '',
			'social'         => '',
			'wordmark'       => '',
			'copyright'      => '© {year} {site}',
			'top'            => 1,
			'hide_leftovers' => 1,
			'footer_logo'    => 0,
			'logo_light'     => 1,
			'menu_size'      => 0,
			'menu_weight'    => '',
			'menu_case'      => '',
			'menu_space'     => 0,
			'bar_height'     => 0,
			'buttons'        => 'auto',
			'icon_search'    => '',
			'icon_account'   => '',
			'icon_cart'      => '',
		);
	}

	/**
	 * Saved settings.
	 *
	 * @return array
	 */
	public static function saved() {
		$s = get_option( self::OPTION, array() );
		$s = array_merge( self::defaults(), is_array( $s ) ? $s : array() );
		if ( ! isset( self::sets()[ $s['set'] ] ) ) {
			$s['set'] = 'island';
		}
		return $s;
	}

	/**
	 * Settings for this page: saved, with a preview applied and the set's defaults filled in.
	 *
	 * @return array
	 */
	public static function current() {
		if ( null !== self::$current ) {
			return self::$current;
		}
		$s       = self::saved();
		$preview = self::preview_key();
		if ( '' !== $preview ) {
			$s['set']     = $preview;
			$s['enabled'] = 'both';
			// A preview shows the set as designed, not the colours chosen for another set.
			foreach ( array( 'bg', 'text', 'accent', 'accent_text', 'footer_bg', 'footer_text', 'font_body', 'font_head', 'sticky', 'transparent' ) as $k ) {
				$s[ $k ] = '';
			}
		}
		self::$current = self::fill( $s );
		return self::$current;
	}

	/**
	 * Fill blank values with the set's own.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	public static function fill( $s ) {
		$set = self::sets()[ $s['set'] ];
		$def = array_merge(
			array(
				'transparent' => 'off',
			),
			$set['defaults']
		);
		foreach ( $def as $k => $v ) {
			if ( ! isset( $s[ $k ] ) || '' === $s[ $k ] ) {
				$s[ $k ] = $v;
			}
		}
		if ( ! $s['breakpoint'] ) {
			$free            = class_exists( 'Manohara_Store' ) ? Manohara_Store::settings() : array( 'tablet_max' => 1024 );
			$s['breakpoint'] = max( 480, (int) $free['tablet_max'] );
		}
		return $s;
	}

	/**
	 * Set being previewed by a user who may change the design.
	 *
	 * @return string
	 */
	public static function preview_key() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview for users who can change the theme.
		$key = isset( $_GET['mnhs_preview'] ) ? sanitize_key( wp_unslash( $_GET['mnhs_preview'] ) ) : '';
		if ( '' === $key || ! isset( self::sets()[ $key ] ) || ! current_user_can( 'edit_theme_options' ) ) {
			return '';
		}
		return $key;
	}

	/**
	 * Whether a part replaces the theme's.
	 *
	 * @param string $part header or footer.
	 * @return bool
	 */
	public static function replaces( $part ) {
		$on = self::current()['enabled'];
		return 'both' === $on || $part === $on;
	}

	/**
	 * Menu locations: assign menus per language with Vacanam, Polylang or WPML like any theme location.
	 */
	public static function locations() {
		register_nav_menus(
			array(
				'mnhp-header'       => __( 'Header & Footer set: main menu', 'manohara-menu-design-pro' ),
				'mnhp-footer'       => __( 'Header & Footer set: footer columns', 'manohara-menu-design-pro' ),
				'mnhp-footer-legal' => __( 'Header & Footer set: footer legal links', 'manohara-menu-design-pro' ),
			)
		);
	}

	/*
	 * Translations.
	 */

	/**
	 * Texts that are translated.
	 *
	 * @return string[]
	 */
	public static function text_fields() {
		return array( 'name', 'announce', 'announce_url', 'btn_text', 'btn_url', 'btn2_text', 'btn2_url', 'menu_label', 'tagline', 'statement', 'cta_title', 'cta_text', 'cta_button', 'cta_url', 'contact', 'wordmark', 'copyright' );
	}

	/**
	 * Register the texts with the translation plugin.
	 */
	public static function register_strings() {
		$plugin = class_exists( 'Manohara_I18n' ) ? Manohara_I18n::plugin() : '';
		if ( '' === $plugin ) {
			return;
		}
		$s = self::saved();
		foreach ( self::text_fields() as $f ) {
			if ( '' === trim( (string) $s[ $f ] ) ) {
				continue;
			}
			$name  = 'Header & footer: ' . $f;
			$multi = 'contact' === $f || 'cta_text' === $f;
			if ( 'vacanam' === $plugin && function_exists( 'vacanam_register_string' ) ) {
				vacanam_register_string( $name, $s[ $f ], self::GROUP, $multi );
			} elseif ( 'polylang' === $plugin && function_exists( 'pll_register_string' ) ) {
				pll_register_string( $name, $s[ $f ], self::GROUP, $multi );
			} elseif ( 'wpml' === $plugin ) {
				do_action( 'wpml_register_single_string', self::GROUP, $name, $s[ $f ] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own action.
			}
		}
	}

	/**
	 * A text in the current language.
	 *
	 * @param string $field Field.
	 * @return string
	 */
	public static function t( $field ) {
		$s     = self::current();
		$value = isset( $s[ $field ] ) ? (string) $s[ $field ] : '';
		if ( '' === $value || ! class_exists( 'Manohara_I18n' ) ) {
			return $value;
		}
		switch ( Manohara_I18n::plugin() ) {
			case 'vacanam':
				return function_exists( 'vacanam__' ) ? (string) vacanam__( $value ) : $value;
			case 'polylang':
				return function_exists( 'pll__' ) ? (string) pll__( $value ) : $value;
			case 'wpml':
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
				return (string) apply_filters( 'wpml_translate_single_string', $value, self::GROUP, 'Header & footer: ' . $field );
		}
		return $value;
	}

	/**
	 * Home page in the current language.
	 *
	 * @return string
	 */
	public static function home() {
		return class_exists( 'Manohara_I18n' ) ? Manohara_I18n::home() : home_url( '/' );
	}

	/*
	 * Front end.
	 */

	/**
	 * Take over the theme's header and footer on this page.
	 */
	public static function front() {
		if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || is_robots() || 'off' === self::current()['enabled'] ) {
			return;
		}
		/**
		 * Whether the set replaces the theme's header and footer on this page.
		 *
		 * @param bool $replace Replace.
		 */
		if ( ! apply_filters( 'mnhp_site_replace', true ) ) {
			return;
		}
		if ( '' !== self::preview_key() ) {
			nocache_headers();
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 50 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		if ( wp_is_block_theme() ) {
			add_filter( 'render_block_core/template-part', array( __CLASS__, 'block_part' ), 10, 2 );
		} else {
			if ( self::replaces( 'header' ) ) {
				add_action( 'get_header', array( __CLASS__, 'classic_header' ), 1000 );
			}
			if ( self::replaces( 'footer' ) ) {
				add_action( 'get_footer', array( __CLASS__, 'classic_footer' ), 1000 );
			}
		}
		if ( self::replaces( 'header' ) && class_exists( 'Manohara_Frontend' ) ) {
			// The free plugin's own header bars would sit above or below the set's header.
			remove_action( 'wp_body_open', array( 'Manohara_Frontend', 'bars' ), 5 );
			remove_action( 'wp_footer', array( 'Manohara_Frontend', 'bars_fallback' ), 5 );
		}
		if ( class_exists( 'WooCommerce' ) ) {
			add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'cart_fragment' ) );
		}
	}

	/**
	 * Body classes.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		$s         = self::current();
		$classes[] = 'mnhs-on';
		$classes[] = 'mnhs-set-' . $s['set'];
		if ( self::replaces( 'header' ) && self::is_transparent() ) {
			$classes[] = 'mnhs-has-transparent';
		}
		return $classes;
	}

	/**
	 * Whether the header lies over the first section of this page.
	 *
	 * @return bool
	 */
	public static function is_transparent() {
		$t = self::current()['transparent'];
		return 'all' === $t || ( 'front' === $t && is_front_page() );
	}

	/**
	 * Styles and script, with the chosen colours and fonts.
	 */
	public static function assets() {
		wp_enqueue_style( 'mnhs', MNHP_URL . 'assets/css/mnhs.css', array(), MNHP_VERSION );
		wp_enqueue_script(
			'mnhs',
			MNHP_URL . 'assets/js/mnhs.js',
			array(),
			MNHP_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_style( 'mnhs', self::inline_css() );
		wp_add_inline_script( 'mnhs', 'window.mnhsSite=' . wp_json_encode( array( 'bp' => (int) self::current()['breakpoint'] ) ) . ';', 'before' );
	}

	/**
	 * Colours, fonts and the switch to the phone layout.
	 *
	 * @return string
	 */
	public static function inline_css() {
		$s     = self::current();
		$fonts = self::fonts();
		$font  = static function ( $key ) use ( $fonts, $s ) {
			if ( 'custom' === $key ) {
				$name = preg_replace( '/[^A-Za-z0-9 \-_]/', '', (string) $s['font_custom'] );
				return '' !== $name ? '"' . $name . '",system-ui,sans-serif' : 'inherit';
			}
			return isset( $fonts[ $key ] ) ? $fonts[ $key ][1] : 'inherit';
		};
		$vars = array(
			'--mnhs-bg'       => $s['bg'],
			'--mnhs-text'     => $s['text'],
			'--mnhs-accent'   => $s['accent'],
			'--mnhs-on-accent' => $s['accent_text'],
			'--mnhs-fbg'      => $s['footer_bg'],
			'--mnhs-ftext'    => $s['footer_text'],
			'--mnhs-font'     => $font( $s['font_body'] ),
			'--mnhs-head'     => $font( $s['font_head'] ),
			'--mnhs-logo-w'   => max( 40, (int) $s['logo_width'] ) . 'px',
		);
		$css  = ':root{';
		foreach ( $vars as $k => $v ) {
			$css .= $k . ':' . $v . ';';
		}
		$css .= '}';
		// Before the script runs: the phone layout already hides the long menu.
		$a = array();
		if ( $s['menu_size'] ) {
			$a[] = 'font-size:' . (int) $s['menu_size'] . 'px';
		}
		if ( '' !== $s['menu_weight'] ) {
			$a[] = 'font-weight:' . (int) $s['menu_weight'];
		}
		if ( '' !== $s['menu_case'] ) {
			$a[] = 'text-transform:' . ( 'uppercase' === $s['menu_case'] ? 'uppercase;letter-spacing:.06em' : 'none;letter-spacing:normal' );
		}
		if ( $s['menu_space'] ) {
			$a[] = 'padding-inline:' . (int) $s['menu_space'] . 'px';
		}
		if ( $a ) {
			// The menu text as chosen, over the set's own.
			$css .= '#mnhs-header .mnhs-h-bar-nav .mnhs-menu>li>a{' . implode( ';', $a ) . '}';
		}
		if ( $s['bar_height'] ) {
			$css .= '#mnhs-header{--mnhs-pad-y:' . (int) $s['bar_height'] . 'px}#mnhs-header.mnhs-sticky-shrink.is-scrolled{--mnhs-pad-y:' . max( 2, (int) floor( $s['bar_height'] / 2 ) ) . 'px}';
		}
		$css .= '@media (max-width:' . (int) $s['breakpoint'] . 'px){.mnhs-header:not(.mnhs-compact) .mnhs-h-bar-nav{display:none}.mnhs-header:not(.mnhs-compact) .mnhs-burger{display:inline-flex}.mnhs-header:not(.mnhs-compact) .mnhs-hide-compact{display:none}}';
		if ( $s['hide_leftovers'] ) {
			if ( self::replaces( 'header' ) ) {
				$css .= 'body.mnhs-on :is(.elementor-location-header,#masthead,.site-header,#site-header,header.wp-block-template-part):not(.mnhs-header):not(.mnhs-header *){display:none!important}';
			}
			if ( self::replaces( 'footer' ) ) {
				$css .= 'body.mnhs-on :is(.elementor-location-footer,#colophon,.site-footer,#site-footer,footer.wp-block-template-part):not(.mnhs-footer):not(.mnhs-footer *){display:none!important}';
			}
		}
		return $css;
	}

	/**
	 * Classic themes: our document start and header instead of the theme's header.php.
	 *
	 * @param string|null $name Header name.
	 */
	public static function classic_header( $name = null ) {
		if ( isset( self::$done['header'] ) ) {
			return;
		}
		self::$done['header'] = true;
		if ( ! did_action( 'wp_head' ) ) {
			?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="profile" href="https://gmpg.org/xfn/11" />
			<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
			<?php
			wp_body_open();
		}
		echo self::header_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
		echo '<div id="mnhs-content" class="mnhs-content">';
		self::discard_template( 'header', $name, 'wp_head' );
	}

	/**
	 * Classic themes: our footer and document end instead of the theme's footer.php.
	 *
	 * @param string|null $name Footer name.
	 */
	public static function classic_footer( $name = null ) {
		if ( isset( self::$done['footer'] ) ) {
			return;
		}
		self::$done['footer'] = true;
		if ( isset( self::$done['header'] ) ) {
			echo '</div>';
		}
		echo self::footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
		wp_footer();
		echo "\n</body>\n</html>\n";
		self::discard_template( 'footer', $name, 'wp_footer' );
	}

	/**
	 * Load the theme's template once and throw its output away, so WordPress's require_once skips it.
	 *
	 * @param string      $part header or footer.
	 * @param string|null $name Part name.
	 * @param string      $hook Hook that already ran.
	 */
	private static function discard_template( $part, $name, $hook ) {
		$templates = array();
		$name      = (string) $name;
		if ( '' !== $name ) {
			$templates[] = $part . '-' . $name . '.php';
		}
		$templates[] = $part . '.php';
		remove_all_actions( $hook );
		if ( 'wp_head' === $hook ) {
			remove_all_actions( 'wp_body_open' );
		}
		ob_start();
		locate_template( $templates, true, true );
		ob_end_clean();
	}

	/**
	 * Block themes: swap the header and footer template parts.
	 *
	 * @param string $html  Part HTML.
	 * @param array  $block Block.
	 * @return string
	 */
	public static function block_part( $html, $block ) {
		$a    = isset( $block['attrs'] ) ? $block['attrs'] : array();
		$slug = isset( $a['slug'] ) ? (string) $a['slug'] : '';
		$area = isset( $a['area'] ) ? (string) $a['area'] : '';
		$tag  = isset( $a['tagName'] ) ? (string) $a['tagName'] : '';
		if ( '' === $area && '' !== $slug && function_exists( 'get_block_template' ) ) {
			$tpl  = get_block_template( get_stylesheet() . '//' . $slug, 'wp_template_part' );
			$area = $tpl && isset( $tpl->area ) ? (string) $tpl->area : '';
		}
		$is = static function ( $what ) use ( $slug, $area, $tag ) {
			return $what === $area || $what === $tag || ( '' === $area && false !== strpos( $slug, $what ) );
		};
		if ( $is( 'header' ) && self::replaces( 'header' ) && ! isset( self::$done['header'] ) ) {
			self::$done['header'] = true;
			return self::header_html();
		}
		if ( $is( 'footer' ) && self::replaces( 'footer' ) && ! isset( self::$done['footer'] ) ) {
			self::$done['footer'] = true;
			return self::footer_html();
		}
		return $html;
	}

	/*
	 * Parts.
	 */

	/**
	 * Logo or name.
	 *
	 * @param string $class Class.
	 * @return string
	 */
	private static function brand( $class = 'mnhs-brand', $footer = false ) {
		$s     = self::current();
		$name  = '' !== self::t( 'name' ) ? self::t( 'name' ) : get_bloginfo( 'name' );
		$image = $footer && $s['footer_logo'] ? (int) $s['footer_logo'] : (int) $s['logo'];
		$mime  = $image ? (string) get_post_mime_type( $image ) : '';
		// Only logos with a see-through background (PNG, SVG, WebP, GIF): a photo would turn into a white box.
		if ( $footer && ! $s['footer_logo'] && $s['logo_light'] && self::is_dark( $s['footer_bg'] ) && in_array( $mime, array( 'image/png', 'image/svg+xml', 'image/webp', 'image/gif' ), true ) ) {
			// A dark logo would vanish on a dark footer: shown in white there.
			$class .= ' mnhs-logo-light';
		}
		$logo = $image ? wp_get_attachment_image(
			$image,
			'medium',
			false,
			array(
				'class'   => 'mnhs-logo',
				'alt'     => $name,
				'loading' => 'eager',
			)
		) : '';
		if ( ! $logo && has_custom_logo() ) {
			$logo = wp_get_attachment_image(
				(int) get_theme_mod( 'custom_logo' ),
				'medium',
				false,
				array(
					'class' => 'mnhs-logo',
					'alt'   => $name,
				)
			);
		}
		$inner = $logo ? $logo : '<span class="mnhs-name">' . esc_html( $name ) . '</span>';
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( self::home() ) . '" rel="home">' . $inner . '</a>';
	}

	/**
	 * Whether a colour is dark.
	 *
	 * @param string $hex #rrggbb or #rgb.
	 * @return bool
	 */
	private static function is_dark( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return false;
		}
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
		return ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) < 128;
	}

	/**
	 * A button link.
	 *
	 * @param string $text  Text field.
	 * @param string $url   URL field.
	 * @param string $class Class.
	 * @return string
	 */
	private static function button( $text, $url, $class ) {
		$t = self::t( $text );
		$u = self::t( $url );
		if ( '' === $t || '' === $u ) {
			return '';
		}
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $u ) . '"><span>' . esc_html( $t ) . '</span></a>';
	}

	/**
	 * Small icon.
	 *
	 * @param string $name Icon.
	 * @return string
	 */
	private static function icon( $name ) {
		$paths = array(
			'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
			'close'  => '<path d="M6 6l12 12M18 6L6 18"/>',
			'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
			'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'cart'   => '<path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
			'down'   => '<path d="M6 9l6 6 6-6"/>',
			'up'     => '<path d="M12 19V5M6 11l6-6 6 6"/>',
			'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		);
		return '<svg class="mnhs-i" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : '' ) . '</svg>';
	}

	/**
	 * Icon of a header button: the one chosen on the settings page, or the set's.
	 *
	 * @param string $which search, account or cart.
	 * @return string
	 */
	private static function btn_icon( $which ) {
		$chosen = (string) self::current()[ 'icon_' . $which ];
		if ( '' !== $chosen ) {
			$html = MNHP_Icons::html( $chosen, 'mnhs-i' );
			if ( '' !== $html ) {
				return $html;
			}
		}
		$own = array(
			'search'  => 'search',
			'account' => 'user',
			'cart'    => 'cart',
		);
		return self::icon( $own[ $which ] );
	}

	/**
	 * The main menu.
	 *
	 * @return string
	 */
	private static function nav_menu() {
		$args = array(
			'echo'        => false,
			'container'   => false,
			'menu_class'  => 'mnhs-menu',
			'menu_id'     => 'mnhs-menu-list',
			'depth'       => 3,
			'fallback_cb' => false,
		);
		if ( has_nav_menu( 'mnhp-header' ) ) {
			$args['theme_location'] = 'mnhp-header';
		} else {
			// Until a menu is chosen for the set: the theme's own main menu, so its mega menus keep working.
			$found = '';
			foreach ( array_keys( get_registered_nav_menus() ) as $loc ) {
				if ( 0 === strpos( $loc, 'mnhp-' ) ) {
					continue;
				}
				if ( has_nav_menu( $loc ) ) {
					$found = $loc;
					break;
				}
			}
			if ( '' === $found ) {
				return current_user_can( 'edit_theme_options' ) ? '<ul class="mnhs-menu"><li class="menu-item"><a href="' . esc_url( admin_url( 'nav-menus.php?action=locations' ) ) . '">' . esc_html__( 'Choose a menu', 'manohara-menu-design-pro' ) . '</a></li></ul>' : '';
			}
			$args['theme_location'] = $found;
		}
		// The set styles its own menu: without the free plugin's design for that location, which brings
		// its own bar, colours and phone button into the set's header.
		$takeover = array( 'Manohara_Frontend', 'takeover' );
		$priority = has_filter( 'pre_wp_nav_menu', $takeover );
		if ( false !== $priority ) {
			remove_filter( 'pre_wp_nav_menu', $takeover, $priority );
		}
		$html = (string) wp_nav_menu( $args );
		if ( false !== $priority ) {
			add_filter( 'pre_wp_nav_menu', $takeover, $priority, 2 );
		}
		return $html;
	}

	/**
	 * Language switcher (Vacanam, or Polylang's).
	 *
	 * @param string $style dropdown or list.
	 * @return string
	 */
	private static function lang( $style = 'dropdown' ) {
		if ( ! self::current()['lang'] ) {
			return '';
		}
		if ( function_exists( 'vacanam_switcher' ) ) {
			return '<div class="mnhs-lang">' . vacanam_switcher(
				array(
					'echo'  => false,
					'style' => 'dropdown' === $style ? 'dropdown' : 'pills',
					'class' => 'mnhs-lang-switcher',
				)
			) . '</div>';
		}
		if ( function_exists( 'pll_the_languages' ) ) {
			$list = pll_the_languages(
				array(
					'echo'          => 0,
					'dropdown'      => 'dropdown' === $style ? 1 : 0,
					'hide_if_empty' => 1,
				)
			);
			return $list ? '<div class="mnhs-lang">' . ( 'dropdown' === $style ? $list : '<ul>' . $list . '</ul>' ) . '</div>' : '';
		}
		return '';
	}

	/**
	 * Account button with a login dropdown (with Sarala's social buttons) or the customer's links.
	 *
	 * @return string
	 */
	private static function account() {
		if ( ! self::current()['account'] ) {
			return '';
		}
		$id = 'mnhs-acc-' . wp_rand( 100, 99999 );
		if ( is_user_logged_in() ) {
			$user  = wp_get_current_user();
			$label = ( '' !== self::current()['icon_account'] ? self::btn_icon( 'account' ) : get_avatar( $user->ID, 28, '', '', array( 'class' => 'mnhs-avatar' ) ) ) . '<span class="mnhs-btn-label mnhs-acc-label mnhs-hide-compact">' . esc_html( $user->display_name ) . '</span>';
			$body  = '<p class="mnhs-acc-hi">' . esc_html( sprintf( /* translators: %s: name. */ __( 'Hello, %s', 'manohara-menu-design-pro' ), $user->display_name ) ) . '</p><ul class="mnhs-acc-links">';
			foreach ( MNHP_Ready::account_links() as $l ) {
				$body .= '<li><a href="' . esc_url( $l['url'] ) . '">' . MNHP_Icons::html( $l['icon'] ) . '<span>' . esc_html( $l['title'] ) . '</span></a></li>';
			}
			$body .= '<li><a href="' . esc_url( wp_logout_url( self::home() ) ) . '"><span>' . esc_html__( 'Log out', 'manohara-menu-design-pro' ) . '</span></a></li></ul>';
		} else {
			$label = self::btn_icon( 'account' ) . '<span class="mnhs-btn-label mnhs-acc-label mnhs-hide-compact">' . esc_html__( 'Log in', 'manohara-menu-design-pro' ) . '</span>';
			$body  = '<p class="mnhs-acc-hi">' . esc_html__( 'Welcome back', 'manohara-menu-design-pro' ) . '</p>' . MNHP_Ready::login_form( $id );
			if ( get_option( 'users_can_register' ) || ( function_exists( 'wc_get_page_permalink' ) && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) ) {
				$reg   = function_exists( 'wc_get_page_permalink' ) && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ? wc_get_page_permalink( 'myaccount' ) : wp_registration_url();
				$body .= '<p class="mnhs-acc-reg">' . esc_html__( 'New here?', 'manohara-menu-design-pro' ) . ' <a href="' . esc_url( $reg ) . '">' . esc_html__( 'Create an account', 'manohara-menu-design-pro' ) . '</a></p>';
			}
		}
		return '<div class="mnhs-acc"><button type="button" class="mnhs-icon-btn mnhs-acc-btn" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" data-mnhs-toggle="acc" aria-label="' . esc_attr( is_user_logged_in() ? __( 'Your account', 'manohara-menu-design-pro' ) : __( 'Log in', 'manohara-menu-design-pro' ) ) . '">' . $label . '</button><div class="mnhs-acc-panel" id="' . esc_attr( $id ) . '" hidden>' . $body . '</div></div>';
	}

	/**
	 * Cart link with its count.
	 *
	 * @return string
	 */
	private static function cart() {
		if ( ! self::current()['cart'] || ! function_exists( 'wc_get_cart_url' ) ) {
			return '';
		}
		return '<a class="mnhs-icon-btn mnhs-cart" href="' . esc_url( wc_get_cart_url() ) . '" aria-label="' . esc_attr__( 'Cart', 'manohara-menu-design-pro' ) . '">' . self::btn_icon( 'cart' ) . '<span class="mnhs-btn-label mnhs-hide-compact">' . esc_html__( 'Cart', 'manohara-menu-design-pro' ) . '</span>' . self::cart_count() . '</a>';
	}

	/**
	 * Cart count bubble.
	 *
	 * @return string
	 */
	private static function cart_count() {
		$n = function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
		return '<span class="mnhs-cart-count"' . ( $n ? '' : ' hidden' ) . '>' . $n . '</span>';
	}

	/**
	 * Update the count after "add to cart".
	 *
	 * @param array $fragments Fragments.
	 * @return array
	 */
	public static function cart_fragment( $fragments ) {
		$fragments['.mnhs-cart-count'] = self::cart_count();
		return $fragments;
	}

	/**
	 * Header.
	 *
	 * @return string
	 */
	public static function header_html() {
		$s      = self::current();
		$set    = self::sets()[ $s['set'] ];
		$layout = $set['header'];
		$logo   = isset( $set['logo'] ) ? $set['logo'] : 'left';
		$label  = '' !== self::t( 'menu_label' ) ? self::t( 'menu_label' ) : __( 'Menu', 'manohara-menu-design-pro' );
		$class  = 'mnhs-header mnhs-' . $s['set'] . ' mnhs-h-' . $layout . ' mnhs-nav-' . $set['nav'] . ' mnhs-logo-' . $logo . ' mnhs-m-' . $set['motion'] . ' mnhs-sticky-' . $s['sticky'] . ' mnhs-btns-' . $s['buttons'];
		if ( self::is_transparent() ) {
			$class .= ' mnhs-transparent';
		}
		if ( ! empty( $set['numbered'] ) ) {
			$class .= ' mnhs-numbered';
		}
		$h = '<header class="' . esc_attr( $class ) . '" id="mnhs-header" data-mnhs-sticky="' . esc_attr( $s['sticky'] ) . '" data-sub-label="' . esc_attr__( 'show or hide the sub-menu', 'manohara-menu-design-pro' ) . '">';
		$h .= '<a class="mnhs-skip" href="#mnhs-content">' . esc_html__( 'Skip to content', 'manohara-menu-design-pro' ) . '</a>';

		// Announcement strip, or a moving ticker.
		$announce = self::t( 'announce' );
		if ( '' !== $announce ) {
			$ticker = 'ticker' === $s['announce_style'] || ( 'auto' === $s['announce_style'] && ! empty( $set['ticker'] ) );
			$url    = self::t( 'announce_url' );
			$text   = '<span>' . esc_html( $announce ) . '</span>';
			if ( $ticker ) {
				$run  = str_repeat( '<span class="mnhs-tick">' . esc_html( $announce ) . '</span><span class="mnhs-tick-dot" aria-hidden="true">✦</span>', 6 );
				$text = '<span class="screen-reader-text">' . esc_html( $announce ) . '</span><span class="mnhs-ticker-track" aria-hidden="true">' . $run . $run . '</span>';
			}
			$h .= '<div class="mnhs-announce' . ( $ticker ? ' is-ticker' : '' ) . '">' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $text . ( $ticker ? '' : ' <span aria-hidden="true">→</span>' ) . '</a>' : $text ) . '</div>';
		}

		$menu_btn = '<button type="button" class="mnhs-burger" aria-expanded="false" aria-controls="mnhs-nav" data-mnhs-toggle="menu"><span class="mnhs-burger-box" aria-hidden="true"><span></span><span></span><span></span></span><span class="mnhs-burger-label">' . esc_html( $label ) . '</span></button>';

		$h .= '<div class="mnhs-bar"><div class="mnhs-bar-in">';
		if ( 'center' === $logo ) {
			$h .= '<div class="mnhs-start">' . $menu_btn . '</div>';
		}
		$h .= self::brand();

		// The menu: in the bar on wide screens for "bar" sets; otherwise a full-screen menu, a card or a drawer.
		$nav  = '<nav class="mnhs-nav' . ( 'bar' === $layout ? ' mnhs-h-bar-nav' : ' is-panel' ) . '" id="mnhs-nav" aria-label="' . esc_attr__( 'Main menu', 'manohara-menu-design-pro' ) . '">';
		$nav .= '<div class="mnhs-nav-in">';
		$nav .= '<div class="mnhs-nav-top">' . self::brand( 'mnhs-brand mnhs-nav-brand' ) . '<button type="button" class="mnhs-close" data-mnhs-toggle="menu" aria-label="' . esc_attr__( 'Close menu', 'manohara-menu-design-pro' ) . '">' . self::icon( 'close' ) . '</button></div>';
		$nav .= self::nav_menu();
		$extra = self::button( 'btn2_text', 'btn2_url', 'mnhs-btn mnhs-btn-ghost' ) . self::button( 'btn_text', 'btn_url', 'mnhs-btn mnhs-btn-main' );
		$nav  .= '<div class="mnhs-nav-extra">' . ( '' !== $extra ? '<div class="mnhs-nav-btns">' . $extra . '</div>' : '' ) . self::lang( 'list' ) . self::social_html( 'mnhs-nav-social' ) . '</div>';
		$nav  .= '</div></nav>';
		$h    .= $nav;

		$h .= '<div class="mnhs-actions">';
		if ( $s['search'] ) {
			$h .= '<button type="button" class="mnhs-icon-btn mnhs-search-btn" aria-expanded="false" aria-controls="mnhs-search" data-mnhs-toggle="search" aria-label="' . esc_attr__( 'Search', 'manohara-menu-design-pro' ) . '">' . self::btn_icon( 'search' ) . '<span class="mnhs-btn-label mnhs-hide-compact">' . esc_html__( 'Search', 'manohara-menu-design-pro' ) . '</span></button>';
		}
		$h .= '<span class="mnhs-hide-compact">' . self::lang( 'dropdown' ) . '</span>';
		$h .= self::account() . self::cart();
		$h .= '<span class="mnhs-btns mnhs-hide-compact">' . self::button( 'btn2_text', 'btn2_url', 'mnhs-btn mnhs-btn-ghost' ) . self::button( 'btn_text', 'btn_url', 'mnhs-btn mnhs-btn-main' ) . '</span>';
		if ( 'center' !== $logo ) {
			$h .= $menu_btn;
		}
		$h .= '</div></div></div>';

		if ( $s['search'] ) {
			$h .= '<div class="mnhs-search" id="mnhs-search" hidden><form role="search" method="get" action="' . esc_url( self::home() ) . '"><label class="screen-reader-text" for="mnhs-s">' . esc_html__( 'Search for:', 'manohara-menu-design-pro' ) . '</label>' . self::icon( 'search' ) . '<input type="search" id="mnhs-s" name="s" placeholder="' . esc_attr__( 'Search…', 'manohara-menu-design-pro' ) . '" value="' . esc_attr( get_search_query() ) . '" /><button type="submit" class="mnhs-btn mnhs-btn-main">' . esc_html__( 'Search', 'manohara-menu-design-pro' ) . '</button></form></div>';
		}
		$h .= '<div class="mnhs-scrim" data-mnhs-toggle="menu" hidden></div>';
		return $h . '</header>';
	}

	/**
	 * Social links: one address per line, shown by the site's name.
	 *
	 * @param string $class Class.
	 * @return string
	 */
	private static function social_html( $class = 'mnhs-social' ) {
		$lines = array_filter( array_map( 'trim', preg_split( '/\R/', (string) self::current()['social'] ) ) );
		if ( ! $lines ) {
			return '';
		}
		$names = array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'x.com'     => 'X',
			'twitter'   => 'X',
			'linkedin'  => 'LinkedIn',
			'youtube'   => 'YouTube',
			'tiktok'    => 'TikTok',
			'pinterest' => 'Pinterest',
			'github'    => 'GitHub',
			'threads'   => 'Threads',
			'dribbble'  => 'Dribbble',
			'behance'   => 'Behance',
			'vimeo'     => 'Vimeo',
			'whatsapp'  => 'WhatsApp',
			'wa.me'     => 'WhatsApp',
			't.me'      => 'Telegram',
			'discord'   => 'Discord',
		);
		$h = '<ul class="' . esc_attr( $class ) . '">';
		foreach ( $lines as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			$url   = $parts[0];
			$label = isset( $parts[1] ) ? $parts[1] : '';
			if ( '' === $label ) {
				$host  = (string) wp_parse_url( $url, PHP_URL_HOST );
				$label = preg_replace( '/^www\./', '', $host );
				foreach ( $names as $needle => $name ) {
					if ( false !== strpos( $host, $needle ) ) {
						$label = $name;
						break;
					}
				}
			}
			$h .= '<li><a href="' . esc_url( $url ) . '" rel="noopener me" target="_blank">' . esc_html( $label ) . '<span aria-hidden="true">↗</span></a></li>';
		}
		return $h . '</ul>';
	}

	/**
	 * Footer columns: top-level items of the footer menu are headings, their sub-items the links.
	 *
	 * @return string
	 */
	private static function columns() {
		$loc = has_nav_menu( 'mnhp-footer' ) ? 'mnhp-footer' : '';
		if ( '' === $loc ) {
			return '';
		}
		$locations = get_nav_menu_locations();
		$items     = wp_get_nav_menu_items( $locations[ $loc ] );
		if ( ! $items ) {
			return '';
		}
		_wp_menu_item_classes_by_context( $items );
		$tops = array();
		$kids = array();
		foreach ( $items as $it ) {
			if ( ! $it->menu_item_parent ) {
				$tops[] = $it;
			} else {
				$kids[ (int) $it->menu_item_parent ][] = $it;
			}
		}
		$link   = static function ( $it ) {
			return '<a href="' . esc_url( $it->url ) . '"' . ( $it->target ? ' target="' . esc_attr( $it->target ) . '"' : '' ) . ( $it->current ? ' aria-current="page"' : '' ) . '>' . esc_html( $it->title ) . '</a>';
		};
		$h      = '';
		$single = '';
		$i      = 0;
		foreach ( $tops as $top ) {
			if ( empty( $kids[ $top->ID ] ) ) {
				$single .= '<li>' . $link( $top ) . '</li>';
				continue;
			}
			$head = ( '' === $top->url || '#' === $top->url ) ? esc_html( $top->title ) : $link( $top );
			$h   .= '<div class="mnhs-fcol" style="--i:' . (int) $i++ . '"><p class="mnhs-fhead">' . $head . '</p><ul>';
			foreach ( $kids[ $top->ID ] as $k ) {
				$h .= '<li>' . $link( $k ) . '</li>';
			}
			$h .= '</ul></div>';
		}
		if ( '' !== $single ) {
			$h = '<div class="mnhs-fcol mnhs-fcol-main" style="--i:' . (int) $i . '"><ul>' . $single . '</ul></div>' . $h;
		}
		return $h;
	}

	/**
	 * Footer.
	 *
	 * @return string
	 */
	public static function footer_html() {
		$s     = self::current();
		$set   = self::sets()[ $s['set'] ];
		$parts = $set['footer'];
		$name  = '' !== self::t( 'name' ) ? self::t( 'name' ) : get_bloginfo( 'name' );
		$tag   = '' !== self::t( 'tagline' ) ? self::t( 'tagline' ) : get_bloginfo( 'description' );
		$h     = '<footer class="' . esc_attr( 'mnhs-footer mnhs-' . $s['set'] . ' mnhs-m-' . $set['motion'] ) . '" id="mnhs-footer">';

		if ( in_array( 'cta', $parts, true ) && '' !== self::t( 'cta_title' ) ) {
			$h .= '<div class="mnhs-fcta mnhs-reveal"><div class="mnhs-fcta-tx"><h2 class="mnhs-fcta-title">' . esc_html( self::t( 'cta_title' ) ) . '</h2>';
			if ( '' !== self::t( 'cta_text' ) ) {
				$h .= '<p>' . nl2br( esc_html( self::t( 'cta_text' ) ) ) . '</p>';
			}
			$h .= '</div>' . self::button( 'cta_button', 'cta_url', 'mnhs-btn mnhs-btn-main mnhs-btn-big' ) . '</div>';
		}
		if ( in_array( 'statement', $parts, true ) ) {
			$st = '' !== self::t( 'statement' ) ? self::t( 'statement' ) : $tag;
			if ( '' !== $st ) {
				$h .= '<p class="mnhs-statement mnhs-reveal">' . esc_html( $st ) . '</p>';
			}
		}

		$h .= '<div class="mnhs-fmain">';
		$h .= '<div class="mnhs-fbrand mnhs-reveal">' . self::brand( 'mnhs-brand mnhs-fbrand-logo', true );
		if ( '' !== $tag && ! in_array( 'statement', $parts, true ) ) {
			$h .= '<p class="mnhs-tagline">' . esc_html( $tag ) . '</p>';
		}
		if ( in_array( 'contact', $parts, true ) || '' !== self::t( 'contact' ) ) {
			$contact = self::t( 'contact' );
			if ( '' !== $contact ) {
				$h .= '<address class="mnhs-contact">' . nl2br( make_clickable( esc_html( $contact ) ) ) . '</address>';
			}
		}
		$h .= self::lang( 'list' );
		$h .= '</div>';
		$h .= '<div class="mnhs-fcols">' . self::columns() . '</div>';
		$h .= '</div>';

		if ( in_array( 'wordmark', $parts, true ) ) {
			$word = '' !== self::t( 'wordmark' ) ? self::t( 'wordmark' ) : $name;
			$h   .= '<div class="mnhs-wordmark" aria-hidden="true">';
			foreach ( preg_split( '//u', $word, -1, PREG_SPLIT_NO_EMPTY ) as $k => $ch ) {
				$h .= '<span style="--i:' . (int) $k . '">' . ( ' ' === $ch ? '&nbsp;' : esc_html( $ch ) ) . '</span>';
			}
			$h .= '</div>';
		}

		$h   .= '<div class="mnhs-flegal">';
		$copy = strtr(
			self::t( 'copyright' ),
			array(
				'{year}' => wp_date( 'Y' ),
				'{site}' => $name,
			)
		);
		$h   .= '<p class="mnhs-copy">' . esc_html( $copy ) . '</p>';
		if ( has_nav_menu( 'mnhp-footer-legal' ) ) {
			$h .= (string) wp_nav_menu(
				array(
					'theme_location' => 'mnhp-footer-legal',
					'echo'           => false,
					'container'      => 'nav',
					'container_class' => 'mnhs-legal',
					'container_aria_label' => __( 'Legal', 'manohara-menu-design-pro' ),
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
		}
		if ( in_array( 'social', $parts, true ) ) {
			$h .= self::social_html();
		}
		if ( $s['top'] ) {
			$h .= '<a class="mnhs-top" href="#mnhs-header">' . esc_html__( 'Back to top', 'manohara-menu-design-pro' ) . self::icon( 'up' ) . '</a>';
		}
		$h .= '</div>';
		return $h . '</footer>';
	}

	/*
	 * Admin.
	 */

	/**
	 * Appearance › Header & Footer.
	 */
	public static function menu() {
		add_theme_page( __( 'Header & Footer', 'manohara-menu-design-pro' ), __( 'Header & Footer', 'manohara-menu-design-pro' ), 'edit_theme_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/**
	 * Admin styles and scripts.
	 *
	 * @param string $hook Screen.
	 */
	public static function admin_assets( $hook ) {
		if ( 'appearance_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'mnhs', MNHP_URL . 'assets/css/mnhs.css', array(), MNHP_VERSION );
		wp_enqueue_style( 'mnhs-admin', MNHP_URL . 'assets/css/admin-site.css', array( 'mnhs' ), MNHP_VERSION );
		wp_enqueue_script( 'mnhs-admin', MNHP_URL . 'assets/js/admin-site.js', array( 'jquery', 'wp-color-picker' ), MNHP_VERSION, true );
		MNHP_Items::picker_assets();
		wp_localize_script(
			'mnhs-admin',
			'mnhsAdmin',
			array(
				'pick'   => __( 'Choose a logo', 'manohara-menu-design-pro' ),
				'use'    => __( 'Use this picture', 'manohara-menu-design-pro' ),
				'sets'   => array_map(
					static function ( $set ) {
						return $set['defaults'];
					},
					self::sets()
				),
			)
		);
	}

	/**
	 * Save.
	 */
	public static function save() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change this.', 'manohara-menu-design-pro' ) );
		}
		check_admin_referer( 'mnhp_site_save' );
		$in  = isset( $_POST['mnhs'] ) && is_array( $_POST['mnhs'] ) ? wp_unslash( $_POST['mnhs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is cleaned below.
		$out = self::clean( $in );
		update_option( self::OPTION, $out, true );
		// Menus chosen on this page go to the set's menu locations.
		if ( isset( $_POST['mnhs_loc'] ) && is_array( $_POST['mnhs_loc'] ) ) {
			$locs = (array) get_theme_mod( 'nav_menu_locations', array() );
			foreach ( array( 'mnhp-header', 'mnhp-footer', 'mnhp-footer-legal' ) as $loc ) {
				$id = isset( $_POST['mnhs_loc'][ $loc ] ) ? absint( wp_unslash( $_POST['mnhs_loc'][ $loc ] ) ) : 0;
				if ( $id && is_nav_menu( $id ) ) {
					$locs[ $loc ] = $id;
				} else {
					unset( $locs[ $loc ] );
				}
			}
			set_theme_mod( 'nav_menu_locations', $locs );
		}
		$back = add_query_arg(
			array(
				'page'    => self::PAGE,
				'updated' => 1,
			),
			admin_url( 'themes.php' )
		);
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Clean submitted settings.
	 *
	 * @param array $in Input.
	 * @return array
	 */
	public static function clean( $in ) {
		$d     = self::defaults();
		$out   = array();
		$pick  = static function ( $value, $allowed, $fallback ) {
			return in_array( $value, $allowed, true ) ? $value : $fallback;
		};
		$get   = static function ( $k ) use ( $in ) {
			return isset( $in[ $k ] ) ? $in[ $k ] : '';
		};
		$out['enabled']        = $pick( (string) $get( 'enabled' ), array( 'off', 'both', 'header', 'footer' ), 'off' );
		$out['set']            = $pick( (string) $get( 'set' ), array_keys( self::sets() ), 'island' );
		$out['logo']           = absint( $get( 'logo' ) );
		$out['footer_logo']    = absint( $get( 'footer_logo' ) );
		$num                   = static function ( $v, $min, $max ) {
			$v = absint( $v );
			return $v ? min( $max, max( $min, $v ) ) : 0;
		};
		$out['menu_size']      = $num( $get( 'menu_size' ), 10, 40 );
		$out['menu_space']     = $num( $get( 'menu_space' ), 1, 60 );
		$out['bar_height']     = $num( $get( 'bar_height' ), 2, 60 );
		$out['menu_weight']    = $pick( (string) $get( 'menu_weight' ), array( '', '300', '400', '500', '600', '700' ), '' );
		$out['menu_case']      = $pick( (string) $get( 'menu_case' ), array( '', 'none', 'uppercase' ), '' );
		$out['buttons']        = $pick( (string) $get( 'buttons' ), array( 'auto', 'icons', 'both', 'text' ), 'auto' );
		foreach ( array( 'icon_search', 'icon_account', 'icon_cart' ) as $k ) {
			$v         = trim( (string) $get( $k ) );
			$out[ $k ] = preg_match( '/^(svg:[a-z0-9_-]+|img:\d+|dashicons-[a-z0-9-]+)$/', $v ) ? $v : '';
		}
		$out['logo_width']     = min( 600, max( 40, absint( $get( 'logo_width' ) ? $get( 'logo_width' ) : $d['logo_width'] ) ) );
		$out['breakpoint']     = absint( $get( 'breakpoint' ) );
		$out['breakpoint']     = $out['breakpoint'] ? min( 2000, max( 480, $out['breakpoint'] ) ) : 0;
		foreach ( array( 'bg', 'text', 'accent', 'accent_text', 'footer_bg', 'footer_text' ) as $k ) {
			$out[ $k ] = (string) sanitize_hex_color( (string) $get( $k ) );
		}
		$fonts            = array_merge( array( '' ), array_keys( self::fonts() ) );
		$out['font_body'] = $pick( (string) $get( 'font_body' ), $fonts, '' );
		$out['font_head'] = $pick( (string) $get( 'font_head' ), $fonts, '' );
		$out['font_custom'] = sanitize_text_field( (string) $get( 'font_custom' ) );
		$out['sticky']      = $pick( (string) $get( 'sticky' ), array( '', 'none', 'sticky', 'shrink', 'smart' ), '' );
		$out['transparent'] = $pick( (string) $get( 'transparent' ), array( '', 'off', 'front', 'all' ), '' );
		$out['announce_style'] = $pick( (string) $get( 'announce_style' ), array( 'auto', 'bar', 'ticker' ), 'auto' );
		foreach ( array( 'name', 'announce', 'btn_text', 'btn2_text', 'menu_label', 'tagline', 'statement', 'cta_title', 'cta_button', 'wordmark', 'copyright' ) as $k ) {
			$out[ $k ] = sanitize_text_field( (string) $get( $k ) );
		}
		foreach ( array( 'announce_url', 'btn_url', 'btn2_url', 'cta_url' ) as $k ) {
			$out[ $k ] = esc_url_raw( trim( (string) $get( $k ) ) );
		}
		foreach ( array( 'cta_text', 'contact' ) as $k ) {
			$out[ $k ] = sanitize_textarea_field( (string) $get( $k ) );
		}
		$social = array();
		foreach ( preg_split( '/\R/', (string) $get( 'social' ) ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 2 ) );
			$url   = esc_url_raw( $parts[0] );
			if ( '' !== $url ) {
				$social[] = $url . ( isset( $parts[1] ) && '' !== $parts[1] ? ' | ' . sanitize_text_field( $parts[1] ) : '' );
			}
		}
		$out['social'] = implode( "\n", array_slice( $social, 0, 12 ) );
		foreach ( array( 'search', 'lang', 'account', 'cart', 'top', 'hide_leftovers', 'logo_light' ) as $k ) {
			$out[ $k ] = $get( $k ) ? 1 : 0;
		}
		return $out;
	}

	/**
	 * Settings page.
	 */
	public static function page() {
		$s     = self::saved();
		$sets  = self::sets();
		$fonts = self::fonts();
		foreach ( array( 'breakpoint', 'menu_size', 'menu_space', 'bar_height' ) as $k ) {
			if ( ! $s[ $k ] ) {
				$s[ $k ] = '';
			}
		}
		$field = static function ( $key, $label, $type = 'text', $help = '', $placeholder = '' ) use ( $s ) {
			echo '<p class="mnhs-f"><label for="mnhs-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
			if ( 'textarea' === $type ) {
				echo '<textarea id="mnhs-' . esc_attr( $key ) . '" name="mnhs[' . esc_attr( $key ) . ']" rows="3" placeholder="' . esc_attr( $placeholder ) . '">' . esc_textarea( (string) $s[ $key ] ) . '</textarea>';
			} else {
				// Links are plain text boxes ("#", "/page" are fine); numbers keep their box.
				echo '<input type="' . esc_attr( 'url' === $type ? 'text' : $type ) . '"' . ( 'url' === $type ? ' inputmode="url" spellcheck="false"' : '' ) . ' id="mnhs-' . esc_attr( $key ) . '" name="mnhs[' . esc_attr( $key ) . ']" value="' . esc_attr( (string) $s[ $key ] ) . '" placeholder="' . esc_attr( $placeholder ) . '" class="' . ( 'url' === $type ? 'code regular-text' : 'regular-text' ) . '" />';
			}
			if ( '' !== $help ) {
				echo '<span class="description">' . esc_html( $help ) . '</span>';
			}
			echo '</p>';
		};
		$check = static function ( $key, $label ) use ( $s ) {
			echo '<p class="mnhs-c"><label><input type="checkbox" name="mnhs[' . esc_attr( $key ) . ']" value="1" ' . checked( (int) $s[ $key ], 1, false ) . ' /> ' . esc_html( $label ) . '</label></p>';
		};
		$select = static function ( $key, $label, $choices, $help = '' ) use ( $s ) {
			echo '<p class="mnhs-f"><label for="mnhs-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><select id="mnhs-' . esc_attr( $key ) . '" name="mnhs[' . esc_attr( $key ) . ']">';
			foreach ( $choices as $v => $l ) {
				echo '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $s[ $key ], (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select>';
			if ( '' !== $help ) {
				echo '<span class="description">' . esc_html( $help ) . '</span>';
			}
			echo '</p>';
		};
		$font_choices = array( '' => __( 'The set’s own', 'manohara-menu-design-pro' ) );
		foreach ( $fonts as $k => $f ) {
			$font_choices[ $k ] = $f[0];
		}
		$menus_url = admin_url( 'nav-menus.php?action=locations' );
		?>
		<div class="wrap mnhs-admin">
			<h1><?php esc_html_e( 'Header & Footer', 'manohara-menu-design-pro' ); ?></h1>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a notice.
			if ( isset( $_GET['updated'] ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'manohara-menu-design-pro' ) . '</p></div>';
			}
			?>
			<p class="mnhs-lead"><?php esc_html_e( 'Replace your theme’s header and footer with a designed set. Your pages, posts, shop and everything inside them stay as they are; only the top and the bottom of every page change. Switch it off at any time to get the theme’s own back.', 'manohara-menu-design-pro' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mnhs-form">
				<input type="hidden" name="action" value="mnhp_site_save" />
				<?php wp_nonce_field( 'mnhp_site_save' ); ?>

				<div class="mnhs-box">
					<h2><?php esc_html_e( '1. Replace', 'manohara-menu-design-pro' ); ?></h2>
					<div class="mnhs-seg">
						<?php
						$modes = array(
							'off'    => __( 'Off: the theme’s own', 'manohara-menu-design-pro' ),
							'both'   => __( 'Header and footer', 'manohara-menu-design-pro' ),
							'header' => __( 'Header only (the theme’s footer stays)', 'manohara-menu-design-pro' ),
							'footer' => __( 'Footer only (the theme’s header stays)', 'manohara-menu-design-pro' ),
						);
						foreach ( $modes as $v => $l ) {
							echo '<label><input type="radio" name="mnhs[enabled]" value="' . esc_attr( $v ) . '" ' . checked( $s['enabled'], $v, false ) . ' /><span>' . esc_html( $l ) . '</span></label>';
						}
						?>
					</div>
				</div>

				<div class="mnhs-box">
					<h2><?php esc_html_e( '2. Pick a set', 'manohara-menu-design-pro' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Each set comes with its own layout, animation, colours and fonts. Change the colours and fonts below; “Preview on my site” shows the set on your home page without saving anything.', 'manohara-menu-design-pro' ); ?></p>
					<div class="mnhs-sets">
						<?php
						foreach ( $sets as $key => $set ) {
							$d = $set['defaults'];
							?>
							<label class="mnhs-set <?php echo $key === $s['set'] ? 'is-on' : ''; ?>">
								<input type="radio" name="mnhs[set]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['set'], $key ); ?> />
								<span class="mnhs-thumb mnhs-thumb-<?php echo esc_attr( $key ); ?>" style="<?php echo esc_attr( '--t-bg:' . $d['bg'] . ';--t-text:' . $d['text'] . ';--t-accent:' . $d['accent'] . ';--t-fbg:' . $d['footer_bg'] . ';--t-ftext:' . $d['footer_text'] . ';--t-head:' . $fonts[ $d['font_head'] ][1] ); ?>" aria-hidden="true">
									<span class="mnhs-thumb-head"><b><?php echo esc_html( get_bloginfo( 'name' ) ); ?></b><i></i><i></i><i></i><em></em></span>
									<span class="mnhs-thumb-page"></span>
									<span class="mnhs-thumb-foot"><i></i><i></i><i></i></span>
								</span>
								<span class="mnhs-set-tx">
									<strong><?php echo esc_html( $set['title'] ); ?></strong>
									<span><?php echo esc_html( $set['desc'] ); ?></span>
									<a href="<?php echo esc_url( add_query_arg( 'mnhs_preview', $key, home_url( '/' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview on my site', 'manohara-menu-design-pro' ); ?> ↗</a>
								</span>
							</label>
							<?php
						}
						?>
					</div>
				</div>

				<div class="mnhs-box mnhs-cols2">
					<div>
						<h2><?php esc_html_e( '3. Name and logo', 'manohara-menu-design-pro' ); ?></h2>
						<p class="mnhs-f"><span class="mnhs-lab"><?php esc_html_e( 'Logo', 'manohara-menu-design-pro' ); ?></span>
							<span class="mnhs-logo-pick">
								<span class="mnhs-logo-prev"><?php echo $s['logo'] ? wp_get_attachment_image( (int) $s['logo'], 'thumbnail' ) : ''; ?></span>
								<input type="hidden" name="mnhs[logo]" value="<?php echo esc_attr( (string) $s['logo'] ); ?>" class="mnhs-logo-id" />
								<button type="button" class="button mnhs-logo-choose"><?php esc_html_e( 'Choose', 'manohara-menu-design-pro' ); ?></button>
								<button type="button" class="button-link mnhs-logo-remove"><?php esc_html_e( 'Remove', 'manohara-menu-design-pro' ); ?></button>
							</span>
							<span class="description"><?php esc_html_e( 'Empty: the theme’s logo, or else the site name in the set’s font.', 'manohara-menu-design-pro' ); ?></span>
						</p>
						<?php
						$field( 'logo_width', __( 'Logo width (px)', 'manohara-menu-design-pro' ), 'number' );
						$field( 'name', __( 'Name shown', 'manohara-menu-design-pro' ), 'text', '', get_bloginfo( 'name' ) );
						$field( 'tagline', __( 'Short line in the footer', 'manohara-menu-design-pro' ), 'text', '', get_bloginfo( 'description' ) );
						?>
					</div>
					<div>
						<h2><?php esc_html_e( '4. Colours and fonts', 'manohara-menu-design-pro' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Empty: the set’s own colour.', 'manohara-menu-design-pro' ); ?></p>
						<div class="mnhs-colors">
							<?php
							$colors = array(
								'bg'          => __( 'Header background', 'manohara-menu-design-pro' ),
								'text'        => __( 'Header text', 'manohara-menu-design-pro' ),
								'accent'      => __( 'Accent (buttons)', 'manohara-menu-design-pro' ),
								'accent_text' => __( 'Text on accent', 'manohara-menu-design-pro' ),
								'footer_bg'   => __( 'Footer background', 'manohara-menu-design-pro' ),
								'footer_text' => __( 'Footer text', 'manohara-menu-design-pro' ),
							);
							foreach ( $colors as $k => $l ) {
								echo '<p class="mnhs-f"><label>' . esc_html( $l ) . '</label><input type="text" class="mnhs-color" data-key="' . esc_attr( $k ) . '" name="mnhs[' . esc_attr( $k ) . ']" value="' . esc_attr( (string) $s[ $k ] ) . '" /></p>';
							}
							?>
						</div>
						<?php
						$select( 'font_body', __( 'Text font', 'manohara-menu-design-pro' ), $font_choices );
						$select( 'font_head', __( 'Name and heading font', 'manohara-menu-design-pro' ), $font_choices );
						$field( 'font_custom', __( 'Font name (for “Another font your site loads”)', 'manohara-menu-design-pro' ), 'text', __( 'For example a font your theme or a font plugin already loads. Nothing is downloaded from other sites by this plugin.', 'manohara-menu-design-pro' ) );
						?>
					</div>
				</div>

				<div class="mnhs-box mnhs-cols2">
					<div>
						<h2><?php esc_html_e( '5. Header', 'manohara-menu-design-pro' ); ?></h2>
						<?php
						$select(
							'sticky',
							__( 'When scrolling', 'manohara-menu-design-pro' ),
							array(
								''       => __( 'The set’s own', 'manohara-menu-design-pro' ),
								'none'   => __( 'Scrolls away with the page', 'manohara-menu-design-pro' ),
								'sticky' => __( 'Stays at the top', 'manohara-menu-design-pro' ),
								'shrink' => __( 'Stays at the top and gets slimmer', 'manohara-menu-design-pro' ),
								'smart'  => __( 'Hides going down, comes back going up', 'manohara-menu-design-pro' ),
							)
						);
						$select(
							'transparent',
							__( 'See-through over the first section', 'manohara-menu-design-pro' ),
							array(
								''      => __( 'The set’s own', 'manohara-menu-design-pro' ),
								'off'   => __( 'No', 'manohara-menu-design-pro' ),
								'front' => __( 'On the home page', 'manohara-menu-design-pro' ),
								'all'   => __( 'On every page', 'manohara-menu-design-pro' ),
							),
							__( 'The header lies over a big first picture and gets its colour back after scrolling.', 'manohara-menu-design-pro' )
						);
						$field( 'breakpoint', __( 'Phone and tablet layout up to (px)', 'manohara-menu-design-pro' ), 'number', __( 'Empty: the tablet width from Manohara Menu’s settings.', 'manohara-menu-design-pro' ) );
						$field( 'announce', __( 'Announcement', 'manohara-menu-design-pro' ), 'text', '', __( 'Free shipping this week', 'manohara-menu-design-pro' ) );
						$field( 'announce_url', __( 'Announcement link', 'manohara-menu-design-pro' ), 'url' );
						$select(
							'announce_style',
							__( 'Announcement style', 'manohara-menu-design-pro' ),
							array(
								'auto'   => __( 'The set’s own', 'manohara-menu-design-pro' ),
								'bar'    => __( 'Still strip', 'manohara-menu-design-pro' ),
								'ticker' => __( 'Moving ticker', 'manohara-menu-design-pro' ),
							)
						);
						$field( 'btn_text', __( 'Main button', 'manohara-menu-design-pro' ), 'text', '', __( 'Get started', 'manohara-menu-design-pro' ) );
						$field( 'btn_url', __( 'Main button link', 'manohara-menu-design-pro' ), 'url' );
						$field( 'btn2_text', __( 'Second button', 'manohara-menu-design-pro' ), 'text', '', __( 'Contact', 'manohara-menu-design-pro' ) );
						$field( 'btn2_url', __( 'Second button link', 'manohara-menu-design-pro' ), 'url' );
						$field( 'menu_label', __( 'Menu button text', 'manohara-menu-design-pro' ), 'text', '', __( 'Menu', 'manohara-menu-design-pro' ) );
						$check( 'search', __( 'Search button', 'manohara-menu-design-pro' ) );
						$check( 'lang', __( 'Language switcher (Vacanam or Polylang)', 'manohara-menu-design-pro' ) );
						$check( 'account', __( 'Account button: a login form with Sarala Login Page’s social buttons; logged-in customers see their account links', 'manohara-menu-design-pro' ) );
						$check( 'cart', __( 'Cart with its count (WooCommerce)', 'manohara-menu-design-pro' ) );
						$select(
							'buttons',
							__( 'Search, account and cart buttons', 'manohara-menu-design-pro' ),
							array(
								'auto'  => __( 'The set’s own (icons; account with “Log in”)', 'manohara-menu-design-pro' ),
								'icons' => __( 'Icons only', 'manohara-menu-design-pro' ),
								'both'  => __( 'Icons and text', 'manohara-menu-design-pro' ),
								'text'  => __( 'Text only', 'manohara-menu-design-pro' ),
							),
							__( 'On phones the buttons always show their icons.', 'manohara-menu-design-pro' )
						);
						$icons = array(
							'icon_search'  => __( 'Search icon', 'manohara-menu-design-pro' ),
							'icon_account' => __( 'Account icon', 'manohara-menu-design-pro' ),
							'icon_cart'    => __( 'Cart icon', 'manohara-menu-design-pro' ),
						);
						foreach ( $icons as $k => $l ) {
							echo '<p class="mnhs-f"><label for="mnhs-' . esc_attr( $k ) . '">' . esc_html( $l ) . '</label><span class="mnhp-icon-pick"><input type="text" id="mnhs-' . esc_attr( $k ) . '" class="mnhp-icon-value code" name="mnhs[' . esc_attr( $k ) . ']" value="' . esc_attr( (string) $s[ $k ] ) . '" placeholder="' . esc_attr__( 'The set’s own', 'manohara-menu-design-pro' ) . '" /><button type="button" class="button mnhp-icon-open">' . esc_html__( 'Choose', 'manohara-menu-design-pro' ) . '</button></span></p>';
						}
						?>
						<h3 class="mnhs-sub"><?php esc_html_e( 'Menu text and spacing', 'manohara-menu-design-pro' ); ?></h3>
						<p class="description"><?php esc_html_e( 'Empty: the set’s own. These apply to the menu in the header bar.', 'manohara-menu-design-pro' ); ?></p>
						<?php
						$field( 'menu_size', __( 'Menu text size (px)', 'manohara-menu-design-pro' ), 'number', '', '15' );
						$select(
							'menu_weight',
							__( 'Menu text weight', 'manohara-menu-design-pro' ),
							array(
								''    => __( 'The set’s own', 'manohara-menu-design-pro' ),
								'300' => __( 'Light', 'manohara-menu-design-pro' ),
								'400' => __( 'Regular', 'manohara-menu-design-pro' ),
								'500' => __( 'Medium', 'manohara-menu-design-pro' ),
								'600' => __( 'Semi-bold', 'manohara-menu-design-pro' ),
								'700' => __( 'Bold', 'manohara-menu-design-pro' ),
							)
						);
						$select(
							'menu_case',
							__( 'Capitals', 'manohara-menu-design-pro' ),
							array(
								''          => __( 'The set’s own', 'manohara-menu-design-pro' ),
								'none'      => __( 'As typed', 'manohara-menu-design-pro' ),
								'uppercase' => __( 'ALL CAPITALS', 'manohara-menu-design-pro' ),
							)
						);
						$field( 'menu_space', __( 'Space on each side of a menu item (px)', 'manohara-menu-design-pro' ), 'number', '', '13' );
						$field( 'bar_height', __( 'Space above and below the header bar (px)', 'manohara-menu-design-pro' ), 'number', __( 'Makes the header taller or slimmer.', 'manohara-menu-design-pro' ), '16' );
						?>
						<p class="description"><?php esc_html_e( 'Which menu shows in the header and footer: see “7. Menus” below.', 'manohara-menu-design-pro' ); ?></p>
					</div>
					<div>
						<h2><?php esc_html_e( '6. Footer', 'manohara-menu-design-pro' ); ?></h2>
						<p class="mnhs-f"><span class="mnhs-lab"><?php esc_html_e( 'Footer logo', 'manohara-menu-design-pro' ); ?></span>
							<span class="mnhs-logo-pick">
								<span class="mnhs-logo-prev"><?php echo $s['footer_logo'] ? wp_get_attachment_image( (int) $s['footer_logo'], 'thumbnail' ) : ''; ?></span>
								<input type="hidden" name="mnhs[footer_logo]" value="<?php echo esc_attr( (string) $s['footer_logo'] ); ?>" class="mnhs-logo-id" />
								<button type="button" class="button mnhs-logo-choose"><?php esc_html_e( 'Choose', 'manohara-menu-design-pro' ); ?></button>
								<button type="button" class="button-link mnhs-logo-remove"><?php esc_html_e( 'Remove', 'manohara-menu-design-pro' ); ?></button>
							</span>
							<span class="description"><?php esc_html_e( 'For example a light version of your logo for a dark footer. Empty: the header logo.', 'manohara-menu-design-pro' ); ?></span>
						</p>
						<?php
						$check( 'logo_light', __( 'Without a footer logo: show the logo in white when the footer is dark', 'manohara-menu-design-pro' ) );
						$field( 'cta_title', __( 'Call-to-action heading', 'manohara-menu-design-pro' ), 'text', __( 'Shown by sets with a call-to-action block.', 'manohara-menu-design-pro' ), __( 'Ready to start?', 'manohara-menu-design-pro' ) );
						$field( 'cta_text', __( 'Call-to-action text', 'manohara-menu-design-pro' ), 'textarea' );
						$field( 'cta_button', __( 'Call-to-action button', 'manohara-menu-design-pro' ), 'text', '', __( 'Talk to us', 'manohara-menu-design-pro' ) );
						$field( 'cta_url', __( 'Call-to-action link', 'manohara-menu-design-pro' ), 'url' );
						$field( 'statement', __( 'Large line (Nocturne, Heritage)', 'manohara-menu-design-pro' ), 'text', __( 'Empty: the short line from section 3.', 'manohara-menu-design-pro' ) );
						$field( 'contact', __( 'Contact (address, email, phone)', 'manohara-menu-design-pro' ), 'textarea' );
						$field( 'social', __( 'Social links, one per line', 'manohara-menu-design-pro' ), 'textarea', __( 'Shown by the site’s name. To choose the text: address | text.', 'manohara-menu-design-pro' ), "https://instagram.com/yourname\nhttps://www.linkedin.com/company/yourname" );
						$field( 'wordmark', __( 'Giant name (Manifesto, Suite, Ticker)', 'manohara-menu-design-pro' ), 'text', '', get_bloginfo( 'name' ) );
						$field( 'copyright', __( 'Copyright line', 'manohara-menu-design-pro' ), 'text', __( '{year} becomes the year and {site} the name.', 'manohara-menu-design-pro' ) );
						$check( 'top', __( '“Back to top” link', 'manohara-menu-design-pro' ) );
						$check( 'hide_leftovers', __( 'Also hide headers and footers added by page builders', 'manohara-menu-design-pro' ) );
						?>
						<p class="description"><?php esc_html_e( 'All texts here can be translated in Vacanam’s, Polylang’s or WPML’s string translations (group “Manohara Header & Footer”).', 'manohara-menu-design-pro' ); ?></p>
					</div>
				</div>
				<div class="mnhs-box">
					<h2><?php esc_html_e( '7. Menus', 'manohara-menu-design-pro' ); ?></h2>
					<p class="description">
						<?php
						printf(
							/* translators: 1: link to the menus screen. */
							esc_html__( 'Make or change menus in %1$s. Footer columns: each top-level item becomes a column heading and its sub-items the links under it; items without sub-items make a first column. Mega menus set on main menu items show in the header too.', 'manohara-menu-design-pro' ),
							'<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Appearance › Menus', 'manohara-menu-design-pro' ) . '</a>'
						);
						?>
					</p>
					<?php
					$all_menus = wp_get_nav_menus();
					$assigned  = (array) get_nav_menu_locations();
					$slots     = array(
						'mnhp-header'       => array( __( 'Main menu (header)', 'manohara-menu-design-pro' ), __( '— The theme’s main menu —', 'manohara-menu-design-pro' ) ),
						'mnhp-footer'       => array( __( 'Footer columns', 'manohara-menu-design-pro' ), __( '— None —', 'manohara-menu-design-pro' ) ),
						'mnhp-footer-legal' => array( __( 'Footer legal links (privacy, terms…)', 'manohara-menu-design-pro' ), __( '— None —', 'manohara-menu-design-pro' ) ),
					);
					foreach ( $slots as $loc => $labels ) {
						$cur = isset( $assigned[ $loc ] ) ? (int) $assigned[ $loc ] : 0;
						echo '<p class="mnhs-f"><label for="mnhs-loc-' . esc_attr( $loc ) . '">' . esc_html( $labels[0] ) . '</label><select id="mnhs-loc-' . esc_attr( $loc ) . '" name="mnhs_loc[' . esc_attr( $loc ) . ']">';
						echo '<option value="0">' . esc_html( $labels[1] ) . '</option>';
						foreach ( $all_menus as $m ) {
							echo '<option value="' . esc_attr( (string) $m->term_id ) . '" ' . selected( $cur, (int) $m->term_id, false ) . '>' . esc_html( $m->name ) . '</option>';
						}
						echo '</select></p>';
					}
					?>
					<p class="description">
						<?php
						printf(
							/* translators: %s: link to the menu locations screen. */
							esc_html__( 'A different menu per language (Vacanam, Polylang or WPML): choose it in %s under “Header & Footer set: …”.', 'manohara-menu-design-pro' ),
							'<a href="' . esc_url( $menus_url ) . '">' . esc_html__( 'Appearance › Menus › Manage locations', 'manohara-menu-design-pro' ) . '</a>'
						);
						?>
					</p>
				</div>
				<?php submit_button( __( 'Save', 'manohara-menu-design-pro' ) ); ?>
			</form>
		</div>
		<?php
	}
}
