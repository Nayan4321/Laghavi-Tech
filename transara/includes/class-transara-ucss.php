<?php
/**
 * Remove unused CSS and critical CSS, done in PHP (no headless browser): the page's tags, classes and
 * ids are compared with the rules of its local stylesheets. The rules the page uses go inline in one
 * style tag; the full stylesheets still load, later, so classes that scripts add keep working.
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Used CSS.
 */
class Transara_Ucss {

	/**
	 * Tokens that matter when splitting CSS into rules: strings, unquoted url() values, braces, semicolons.
	 */
	const TOKENS = '/"(?:[^"\\\\]++|\\\\.)*+"|\'(?:[^\'\\\\]++|\\\\.)*+\'|url\(\s*[^\s"\')][^)]*\)|[{};]/is';

	/**
	 * At-rules whose content is filtered rule by rule.
	 *
	 * @var string[]
	 */
	private static $group_rules = array( 'media', 'supports', 'layer', 'container', 'document', '-moz-document', 'scope', 'starting-style' );

	/**
	 * Tags that scripts often add to a page after it loads; rules for them are always kept.
	 *
	 * @var string[]
	 */
	private static $js_tags = array( 'iframe', 'video', 'audio', 'canvas', 'source', 'track', 'img', 'picture', 'svg', 'dialog', 'embed', 'object', 'use', 'path', 'g', 'input', 'button', 'label', 'select', 'option', 'textarea', 'form', 'span', 'div', 'a', 'ul', 'li', 'p' );

	/**
	 * @import and @namespace rules found while filtering (they must come first in the style tag).
	 *
	 * @var string[]
	 */
	private static $imports = array();

	/**
	 * What the page (or its first screen) contains: tags, classes, ids, frameworks, safelist.
	 *
	 * @var array
	 */
	private static $page = array();

	/**
	 * Results per selector.
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * When the work started (to give up on very slow pages).
	 *
	 * @var float
	 */
	private static $started = 0.0;

	/**
	 * Key of the used CSS that WordPress enqueued for this page ('' = none).
	 *
	 * @var string
	 */
	private static $enqueued = '';

	/**
	 * Name of this request's map file (null = not worked out yet, '' = this address gets no used CSS).
	 *
	 * @var string|null
	 */
	private static $page_key = null;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'transara_buffer', array( __CLASS__, 'process' ), 25 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 1 );
		add_action( 'transara_purged_all', array( __CLASS__, 'clear' ) );
		add_action( 'transara_cache_gc', array( __CLASS__, 'garbage_collect' ) );
		add_action( 'transara_tools_cards', array( __CLASS__, 'tools_card' ), 20 );
		add_action( 'admin_post_transara_ucss_clear', array( __CLASS__, 'handle_clear' ) );
	}

	/**
	 * Settings, in a section right after "CSS and JavaScript".
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'speed',
			array(
				'ucss' => array(
					'title'       => __( 'Unused CSS and critical CSS', 'laghavi-transara' ),
					'description' => __( 'Pages show sooner when the browser does not have to download all your CSS first. The styles a page needs are put into the page, and the full CSS files load right after. Check your pages after turning this on.', 'laghavi-transara' ),
					'fields'      => array(
						'ucss_on'       => array(
							'type'        => 'checkbox',
							'label'       => __( 'Remove unused CSS', 'laghavi-transara' ),
							'description' => __( 'Each page gets only the styles it uses. Works with your theme and plugin CSS files on this site.', 'laghavi-transara' ),
							'default'     => 0,
						),
						'ucss_safelist' => array(
							'type'        => 'lines',
							'label'       => __( 'Styles to always keep', 'laghavi-transara' ),
							'description' => __( 'A class name, part of a class name or a CSS selector, one per line, for example .popup or slider-. Add styles for things that appear after a click if they look wrong at first.', 'laghavi-transara' ),
							'default'     => array(),
						),
						'ucss_exclude'  => array(
							'type'        => 'lines',
							'label'       => __( 'Pages and CSS files to leave alone', 'laghavi-transara' ),
							'description' => __( 'Part of a page address (for example /contact/) or of a CSS file address (for example /plugins/some-plugin/), one per line.', 'laghavi-transara' ),
							'default'     => array(),
						),
						'critical_on'   => array(
							'type'        => 'checkbox',
							'label'       => __( 'Critical CSS', 'laghavi-transara' ),
							'description' => __( 'Used when "Remove unused CSS" is off: only the styles for the top of the page are put into the page. Lower parts of the page may look plain for a moment while the CSS files load.', 'laghavi-transara' ),
							'default'     => 0,
						),
					),
				),
			),
			isset( $schema['speed']['sections']['media'] ) ? 'media' : 'preload'
		);
	}

	/*
	 * The page.
	 */

	/**
	 * Inline the used (or critical) CSS and load the full stylesheets later.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function process( $html ) {
		$mode = self::mode();
		if ( '' === $mode || self::skip( $html ) ) {
			return $html;
		}
		try {
			$new = self::run( $html, $mode );
		} catch ( \Throwable $e ) {
			$new = '';
		}
		self::$memo = array();
		self::$page = array();
		return '' !== $new ? $new : $html;
	}

	/**
	 * Pages that are left alone: logged-in users, admin, feeds, previews, AMP and excluded pages.
	 *
	 * @param string $html Page.
	 * @return bool
	 */
	private static function skip( $html ) {
		if ( self::request_skipped() ) {
			return true;
		}
		if ( preg_match( '#<html\b[^>]*\s(?:amp|\x{26A1})(?=[\s>=])#iu', substr( $html, 0, 3000 ) ) || false === stripos( $html, '</head>' ) ) {
			return true;
		}
		/**
		 * Skip unused CSS and critical CSS for this page.
		 *
		 * @param bool   $skip Skip.
		 * @param string $html Page.
		 */
		return (bool) apply_filters( 'transara_ucss_skip', false, $html );
	}

	/**
	 * Requests that are left alone, known before the page is made.
	 *
	 * @return bool
	 */
	private static function request_skipped() {
		// Search results and missing pages differ on every request: they are never cached, so their used CSS is not kept either.
		if ( is_user_logged_in() || is_admin() || is_feed() || is_404() || is_search() || is_preview() || is_customize_preview() || Transara_Cache::builder_preview() ) {
			return true;
		}
		if ( ( function_exists( 'amp_is_request' ) && amp_is_request() ) || ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) ) {
			return true;
		}
		$uri = self::request_uri();
		if ( '' !== $uri && Transara_Html::matches( $uri, Transara_Settings::lines( 'ucss_exclude' ) ) ) {
			return true;
		}
		return '' === self::page_key();
	}

	/**
	 * Key of this address, taken from the page cache's file name for it, so addresses the page cache
	 * treats as one page (tracking parameters left out) share their used CSS, and addresses it would
	 * not store (unknown query strings, very long addresses) get none. The file name includes the host;
	 * the site's id is added for networks.
	 *
	 * @return string '' = no used CSS for this address.
	 */
	private static function page_key() {
		if ( null === self::$page_key ) {
			self::$page_key = '';
			if ( function_exists( 'transara_cache_request_file' ) && function_exists( 'transara_cache_current_request' ) ) {
				$config = Transara_Cache::config();
				// Used CSS also works when the page cache is off; the address rules are the same.
				$config['enabled'] = true;
				$request           = transara_cache_current_request( $config );
				$request['user']   = get_current_user_id();
				$file              = (string) transara_cache_request_file( $config, $request );
				if ( '' !== $file ) {
					self::$page_key = md5( get_current_blog_id() . '|' . strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '|' . $file );
				}
			}
		}
		return self::$page_key;
	}

	/**
	 * Address of this request (path and query).
	 *
	 * @return string
	 */
	private static function request_uri() {
		return isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	}

	/**
	 * File that remembers which used CSS belongs to this address and mode.
	 *
	 * @param string $mode ucss or critical.
	 * @return string
	 */
	private static function map_file( $mode ) {
		return self::dir() . '/map/' . md5( $mode . '|' . self::page_key() ) . '.txt';
	}

	/**
	 * The current mode ('' = off).
	 *
	 * @return string
	 */
	private static function mode() {
		if ( Transara_Settings::on( 'ucss_on' ) ) {
			return 'ucss';
		}
		return Transara_Settings::on( 'critical_on' ) ? 'critical' : '';
	}

	/**
	 * Enqueue the used CSS made for this address on an earlier visit, so WordPress prints it before
	 * the other stylesheets. The page is checked again when it is made: the full stylesheets are only
	 * loaded without blocking when the enqueued CSS still matches the page.
	 */
	public static function enqueue() {
		$mode = self::mode();
		if ( '' === $mode || self::request_skipped() ) {
			return;
		}
		$map = self::map_file( $mode );
		if ( ! is_file( $map ) ) {
			return;
		}
		$key  = trim( (string) Transara_Cache::fs()->get_contents( $map ) );
		$file = self::dir() . '/' . $key . '.css';
		$base = Transara_Cache::url();
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $key ) || '' === $base || ! is_file( $file ) || ! filesize( $file ) ) {
			return;
		}
		wp_enqueue_style( 'transara-ucss', $base . '/ucss/' . $key . '.css', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The file name is a hash of its content.
		self::$enqueued = $key;
	}

	/**
	 * Do the work.
	 *
	 * @param string $html Page.
	 * @param string $mode ucss or critical.
	 * @return string New page, or '' to keep the page as it is.
	 */
	private static function run( $html, $mode ) {
		self::$started = microtime( true );
		$exclude       = Transara_Settings::lines( 'ucss_exclude' );
		$work          = Transara_Html::protect( $html, array( 'script', 'noscript', 'textarea', 'template', 'style' ) );
		$links         = array();
		if ( preg_match_all( '#<link\b[^>]*>#i', $work, $m ) ) {
			foreach ( $m[0] as $tag ) {
				$info = self::candidate( $tag, $exclude );
				if ( $info ) {
					$links[ $tag ] = $info;
				}
			}
		}
		if ( ! $links ) {
			Transara_Html::restore( $work );
			return '';
		}

		// The page as it is without the enqueued used CSS, so the key is the same with or without it.
		$plain = (string) preg_replace( '#<link\b[^>]*\bid=[\'"]transara-ucss-css[\'"][^>]*>\s*#i', '', $html );
		$scope = 'ucss' === $mode ? $plain : self::first_screen( $plain );
		if ( '' === $scope ) {
			Transara_Html::restore( $work );
			return '';
		}
		self::$page = self::collect( $scope );

		// One entry per file and media.
		$sheets = array();
		foreach ( $links as $info ) {
			$sheets[ $info['path'] . '|' . $info['media'] ] = $info;
		}
		$sheets = array_values( $sheets );
		$parts  = array();
		foreach ( $sheets as $info ) {
			$parts[] = array( $info['path'], (int) filemtime( $info['path'] ), $info['media'], $info['base'] );
		}
		$key = md5(
			(string) wp_json_encode(
				array(
					$mode,
					self::$page['tags'],
					self::stable_names( self::$page['classes'] ),
					self::stable_names( self::$page['ids'] ),
					$parts,
					Transara_Settings::lines( 'ucss_safelist' ),
					TRANSARA_VERSION,
				)
			)
		);

		$css = self::read_cache( $key );
		if ( null === $css ) {
			$css = self::build( $sheets );
			self::write_cache( $key, $css );
		} elseif ( filemtime( self::dir() . '/' . $key . '.css' ) < time() - DAY_IN_SECONDS ) {
			// Still in use: keep it from the weekly clean-up.
			Transara_Cache::fs()->touch( self::dir() . '/' . $key . '.css' );
		}
		if ( '' === trim( $css ) || ! is_file( self::dir() . '/' . $key . '.css' ) ) {
			Transara_Html::restore( $work );
			return '';
		}
		// Remember the used CSS for this address; WordPress enqueues it on the next visit.
		$map = self::map_file( $mode );
		$old = is_file( $map ) ? trim( (string) Transara_Cache::fs()->get_contents( $map ) ) : '';
		if ( ( $old !== $key || filemtime( $map ) < time() - DAY_IN_SECONDS ) && wp_mkdir_p( dirname( $map ) ) ) {
			Transara_Cache::fs()->put_contents( $map, $key );
		}
		if ( self::$enqueued !== $key ) {
			// The used CSS is not on this page yet: keep the stylesheets as they are. When none was
			// enqueued (a page seen for the first time, or its CSS file was cleaned up), the page is not
			// saved in the cache, so the next visit saves it with the used CSS.
			if ( '' === self::$enqueued && ( '' === $old || $old === $key ) && ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard constant that cache plugins read.
			}
			Transara_Html::restore( $work );
			return '';
		}

		$work = (string) preg_replace_callback(
			'#<link\b[^>]*>#i',
			static function ( $m ) use ( $links ) {
				if ( ! isset( $links[ $m[0] ] ) ) {
					return $m[0];
				}
				return self::async_tag( $m[0], $links[ $m[0] ]['media'] );
			},
			$work
		);
		return Transara_Html::restore( $work );
	}

	/**
	 * Class or id names for the cache key, with numbers left out: themes and plugins often add a
	 * random or counting number to ids (a form id that changes on every visit), which would otherwise
	 * give every visit its own key.
	 *
	 * @param array $names Names (as keys).
	 * @return string[]
	 */
	private static function stable_names( $names ) {
		$out = array();
		foreach ( array_keys( (array) $names ) as $name ) {
			$out[ (string) preg_replace( '/\d+/', '0', (string) $name ) ] = true;
		}
		ksort( $out );
		return array_keys( $out );
	}

	/**
	 * Whether a link tag is a local stylesheet this feature handles.
	 *
	 * @param string   $tag     Link tag.
	 * @param string[] $exclude Excluded files.
	 * @return array|null path, base URL, media.
	 */
	private static function candidate( $tag, $exclude ) {
		$rel = preg_split( '/\s+/', strtolower( trim( (string) Transara_Html::attr( $tag, 'rel' ) ) ) );
		if ( ! in_array( 'stylesheet', $rel, true ) || in_array( 'alternate', $rel, true ) ) {
			return null;
		}
		$href  = trim( (string) Transara_Html::attr( $tag, 'href' ) );
		$media = strtolower( trim( (string) Transara_Html::attr( $tag, 'media' ) ) );
		if ( 'transara-ucss-css' === Transara_Html::attr( $tag, 'id' ) ) {
			return null;
		}
		if ( '' === $href || 'print' === $media || Transara_Html::has( $tag, 'onload' ) || Transara_Html::has( $tag, 'disabled' ) || Transara_Html::has( $tag, 'data-transara-skip' ) || Transara_Html::has( $tag, 'data-transara-ucss' ) ) {
			return null;
		}
		if ( Transara_Html::matches( $href, $exclude ) ) {
			return null;
		}
		// Only files on this site: remote stylesheets stay as they are.
		$path = Transara_Html::local_path( $href );
		if ( '' === $path || '.css' !== strtolower( substr( $path, -4 ) ) ) {
			return null;
		}
		$href = Transara_Html::absolute( $href );
		return array(
			'path'  => $path,
			'base'  => (string) strtok( $href, '?#' ),
			'media' => '' === $media ? 'all' : $media,
		);
	}

	/**
	 * The stylesheet tag, loaded without blocking the page, with a fallback for browsers without JavaScript.
	 *
	 * @param string $tag   Original tag.
	 * @param string $media Original media.
	 * @return string
	 */
	private static function async_tag( $tag, $media ) {
		$media = (string) preg_replace( '/[^a-z0-9\s(),:.\-]/i', '', $media );
		$new   = Transara_Html::set( $tag, 'media', 'print' );
		$new   = Transara_Html::set( $new, 'onload', "this.onload=null;this.media='" . ( '' === $media ? 'all' : $media ) . "'" );
		$new   = Transara_Html::set( $new, 'data-transara-ucss', null );
		return $new . '<noscript>' . $tag . '</noscript>';
	}

	/**
	 * Markup of roughly the first screen: the opening of the body, the header and menus, and the start
	 * of the main content.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	private static function first_screen( $html ) {
		if ( ! preg_match( '#<body\b[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			return '';
		}
		$out  = preg_match( '#<html\b[^>]*>#i', $html, $h ) ? $h[0] : '';
		$out .= $m[0][0];
		$body = substr( $html, $m[0][1] + strlen( $m[0][0] ) );
		$body = (string) preg_replace( '#<!--.*?-->|<(script|style|noscript|template)\b[^>]*>.*?</\1\s*>#is', '', $body );
		/**
		 * How many characters of markup at the start of the page count as the first screen.
		 *
		 * @param int $length Characters.
		 */
		$length = max( 500, (int) apply_filters( 'transara_critical_length', 3000 ) );
		$out   .= substr( $body, 0, $length );
		foreach ( array( 'header', 'nav' ) as $tag ) {
			if ( preg_match( '#<' . $tag . '\b.*?</' . $tag . '\s*>#is', $body, $t ) ) {
				$out .= substr( $t[0], 0, 30000 );
			}
		}
		if ( preg_match( '#<main\b[^>]*>#i', $body, $t, PREG_OFFSET_CAPTURE ) || preg_match( '#<section\b[^>]*>#i', $body, $t, PREG_OFFSET_CAPTURE ) ) {
			$out .= substr( $body, $t[0][1], $length + 1000 );
		}
		return $out;
	}

	/**
	 * Tags, classes and ids in some markup, plus the safelists.
	 *
	 * @param string $html Markup.
	 * @return array
	 */
	private static function collect( $html ) {
		$tags    = array(
			'html' => true,
			'body' => true,
		);
		$classes = array();
		$ids     = array();
		if ( preg_match_all( '#<([a-zA-Z][a-zA-Z0-9\-]*)[\s/>]#', $html, $m ) ) {
			foreach ( $m[1] as $t ) {
				$tags[ strtolower( $t ) ] = true;
			}
		}
		// Quoted values, also inside JSON or JavaScript templates (class=\"...\").
		foreach ( array( 'class', 'id' ) as $attr ) {
			$found = array();
			if ( preg_match_all( '#[\s"\'\\\\]' . $attr . '\s*=\s*\\\\?["\']([^"\'\\\\>]*)#i', $html, $m ) ) {
				$found = $m[1];
			}
			if ( preg_match_all( '#\s' . $attr . '\s*=\s*([^\s>"\'\\\\]+)#i', $html, $m ) ) {
				$found = array_merge( $found, $m[1] );
			}
			foreach ( $found as $value ) {
				foreach ( preg_split( '/\s+/', html_entity_decode( $value, ENT_QUOTES ), -1, PREG_SPLIT_NO_EMPTY ) as $name ) {
					if ( 'class' === $attr ) {
						$classes[ $name ] = true;
					} else {
						$ids[ $name ] = true;
					}
				}
			}
		}
		ksort( $tags );
		ksort( $classes );
		ksort( $ids );

		/**
		 * Parts of class names that scripts add after the page loads (open menus, sliders, pop-ups…).
		 * Entries ending in "-" are prefixes; the others are found anywhere in a class name.
		 *
		 * @param string[] $states Parts of class names that are always kept.
		 */
		$states = (array) apply_filters( 'transara_ucss_states', array( 'is-', 'has-', 'active', 'open', 'show', 'current', 'focus', 'hover', 'visible', 'toggled', 'menu', 'sticky', 'selected', 'expanded', 'collapsed', 'loaded', 'loading', 'animated', 'hidden', 'js' ) );
		/**
		 * Parts of class names of scripts and plugins that add their own classes. Kept when the page
		 * uses the plugin (some class on the page contains the same part).
		 *
		 * @param string[] $frameworks Parts of class names.
		 */
		$frameworks = (array) apply_filters( 'transara_ucss_frameworks', array( 'swiper-', 'slick-', 'e-con', 'elementor-motion', 'elementor-sticky', 'elementor-lightbox', 'elementor-invisible', 'elementor-animation', 'woocommerce', 'wc-block', 'select2', 'lightbox', 'modal', 'popup', 'wpcf7', 'wpforms', 'aarye', 'mnh', 'vacanam', 'owl-', 'fancybox', 'glightbox', 'flickity', 'splide', 'tns-', 'mfp-', 'pswp' ) );
		$used       = array();
		foreach ( $frameworks as $fw ) {
			foreach ( $classes as $name => $unused ) {
				if ( false !== stripos( $name, $fw ) ) {
					$used[] = $fw;
					break;
				}
			}
		}
		// Block and Elementor families on the page (wp-block-navigation for wp-block-navigation__container…).
		$families = array();
		foreach ( $classes as $name => $unused ) {
			$family = self::family( strtolower( $name ) );
			if ( '' !== $family ) {
				$families[ $family ] = true;
			}
		}
		return array(
			'tags'       => $tags,
			'classes'    => $classes,
			'ids'        => $ids,
			'states'     => $states,
			'frameworks' => $used,
			'families'   => $families,
			'safelist'   => Transara_Settings::lines( 'ucss_safelist' ),
		);
	}

	/**
	 * Family of a block or Elementor class (wp-block-navigation for wp-block-navigation-item__content,
	 * elementor-widget-image for elementor-widget-image-carousel…), or ''.
	 *
	 * @param string $name Class.
	 * @return string
	 */
	private static function family( $name ) {
		foreach ( array(
			'wp-block-'         => 1,
			'elementor-widget-' => 1,
			'elementor-'        => 1,
		) as $prefix => $words ) {
			if ( 0 === strpos( $name, $prefix ) ) {
				$rest = explode( '__', substr( $name, strlen( $prefix ) ) );
				$rest = explode( '-', $rest[0] );
				return $prefix . implode( '-', array_slice( $rest, 0, $words ) );
			}
		}
		return '';
	}

	/*
	 * The CSS.
	 */

	/**
	 * Used CSS of a set of stylesheets.
	 *
	 * @param array $sheets path, base, media.
	 * @return string
	 */
	private static function build( $sheets ) {
		self::$imports = array();
		$fs            = Transara_Cache::fs();
		$out           = '';
		$total         = 0;
		foreach ( $sheets as $info ) {
			$css    = (string) $fs->get_contents( $info['path'] );
			$total += strlen( $css );
			if ( $total > 5 * MB_IN_BYTES ) {
				throw new Exception( 'Too much CSS.' );
			}
			$before        = count( self::$imports );
			$used          = self::filter( self::strip_comments( $css ) );
			$used          = self::absolute_urls( $used, $info['base'] );
			$count_imports = count( self::$imports );
			for ( $i = $before; $i < $count_imports; $i++ ) {
				self::$imports[ $i ] = self::import_rule( self::$imports[ $i ], $info );
			}
			if ( '' === trim( $used ) ) {
				continue;
			}
			$out .= 'all' === $info['media'] ? $used : '@media ' . $info['media'] . '{' . $used . '}';
		}
		if ( '' === trim( $out ) ) {
			return '';
		}
		return implode( '', self::$imports ) . $out;
	}

	/**
	 * An @import or @namespace rule ready to go first in the style tag.
	 *
	 * @param string $rule Rule (without ;).
	 * @param array  $info Stylesheet.
	 * @return string
	 */
	private static function import_rule( $rule, $info ) {
		if ( 0 === stripos( $rule, '@import' ) ) {
			$rule = (string) preg_replace_callback(
				'#^@import\s+(["\'])([^"\']+)\1#i',
				static function ( $m ) use ( $info ) {
					return '@import url(' . $m[1] . self::absolute( $m[2], $info['base'] ) . $m[1] . ')';
				},
				$rule
			);
			$rule = self::absolute_urls( $rule, $info['base'] );
			if ( 'all' !== $info['media'] && preg_match( '#^@import\s+url\([^)]*\)\s*$#i', $rule ) ) {
				$rule .= ' ' . $info['media'];
			}
		}
		return $rule . ';';
	}

	/**
	 * Remove comments (but not text in strings that looks like one).
	 *
	 * @param string $css CSS.
	 * @return string
	 */
	private static function strip_comments( $css ) {
		$out = preg_replace_callback(
			'#("(?:[^"\\\\]++|\\\\.)*+"|\'(?:[^\'\\\\]++|\\\\.)*+\')|/\*.*?\*/#s',
			static function ( $m ) {
				return isset( $m[1] ) && '' !== $m[1] ? $m[1] : '';
			},
			$css
		);
		if ( null === $out ) {
			throw new Exception( 'CSS could not be read.' );
		}
		return $out;
	}

	/**
	 * Keep the rules the page uses (a small tokenizer: strings, url(), braces and semicolons).
	 *
	 * @param string $css CSS without comments.
	 * @return string
	 */
	private static function filter( $css ) {
		if ( microtime( true ) - self::$started > 8 ) {
			throw new Exception( 'Too slow.' );
		}
		if ( false === preg_match_all( self::TOKENS, $css, $m, PREG_OFFSET_CAPTURE ) ) {
			throw new Exception( 'CSS could not be read.' );
		}
		$out   = '';
		$depth = 0;
		$start = 0;
		$open  = 0;
		foreach ( $m[0] as $token ) {
			$t   = $token[0];
			$pos = $token[1];
			if ( '{' === $t ) {
				if ( 0 === $depth ) {
					$open = $pos;
				}
				++$depth;
			} elseif ( '}' === $t ) {
				--$depth;
				if ( $depth < 0 ) {
					throw new Exception( 'Unbalanced braces.' );
				}
				if ( 0 === $depth ) {
					$out  .= self::block( substr( $css, $start, $open - $start ), substr( $css, $open + 1, $pos - $open - 1 ) );
					$start = $pos + 1;
				}
			} elseif ( ';' === $t && 0 === $depth ) {
				$out  .= self::statement( substr( $css, $start, $pos - $start ) );
				$start = $pos + 1;
			}
		}
		if ( 0 !== $depth ) {
			throw new Exception( 'Unbalanced braces.' );
		}
		return $out;
	}

	/**
	 * A statement outside braces (@import, @charset, @layer a, b; …).
	 *
	 * @param string $text Statement without ;.
	 * @return string
	 */
	private static function statement( $text ) {
		$text = self::tidy( $text );
		if ( '' === $text || '@' !== $text[0] ) {
			return '';
		}
		if ( 0 === stripos( $text, '@charset' ) ) {
			return '';
		}
		if ( 0 === stripos( $text, '@import' ) || 0 === stripos( $text, '@namespace' ) ) {
			self::$imports[] = $text;
			return '';
		}
		return $text . ';';
	}

	/**
	 * A rule with braces.
	 *
	 * @param string $prelude Selector or at-rule.
	 * @param string $body    Content.
	 * @return string
	 */
	private static function block( $prelude, $body ) {
		$prelude = self::tidy( $prelude );
		if ( '' === $prelude ) {
			return '';
		}
		if ( '@' === $prelude[0] ) {
			$name = strtolower( (string) preg_replace( '/^@([\w\-]+).*$/s', '$1', $prelude ) );
			if ( in_array( $name, self::$group_rules, true ) ) {
				$inner = self::filter( $body );
				return '' === trim( $inner ) ? '' : $prelude . '{' . $inner . '}';
			}
			// @font-face, @keyframes, @page, @property, @counter-style… are kept.
			return $prelude . '{' . self::tidy( $body ) . '}';
		}
		// :root and rules that set custom properties (--color: …) are kept.
		if ( false !== stripos( $prelude, ':root' ) || preg_match( '/(?:^|[;{\s])--[\w\-]+\s*:/', $body ) ) {
			return $prelude . '{' . self::tidy( $body ) . '}';
		}
		$selectors = self::split_selectors( $prelude );
		$keep      = array();
		foreach ( $selectors as $selector ) {
			if ( self::used( $selector ) ) {
				$keep[] = $selector;
			}
		}
		if ( ! $keep ) {
			return '';
		}
		// A list with a browser-specific selector is kept whole: one unknown selector makes a browser
		// ignore the whole rule, and dropping it would change what the rule does.
		if ( count( $keep ) !== count( $selectors ) && false !== strpos( $prelude, ':-' ) ) {
			$keep = $selectors;
		}
		return implode( ',', $keep ) . '{' . self::tidy( $body ) . '}';
	}

	/**
	 * Collapse line breaks and indentation.
	 *
	 * @param string $text CSS.
	 * @return string
	 */
	private static function tidy( $text ) {
		$text = trim( (string) preg_replace( '/\s*[\r\n]\s*/', ' ', $text ) );
		// Old HTML comment markers at the start of a stylesheet.
		return trim( (string) preg_replace( '/^(?:<!--|-->|\s)+/', '', $text ) );
	}

	/**
	 * Split a selector list at the commas between selectors.
	 *
	 * @param string $prelude Selector list.
	 * @return string[]
	 */
	private static function split_selectors( $prelude ) {
		if ( false === strpbrk( $prelude, '(["\'' ) ) {
			return array_values( array_filter( array_map( 'trim', explode( ',', $prelude ) ), 'strlen' ) );
		}
		$out   = array();
		$depth = 0;
		$quote = '';
		$cur   = '';
		$len   = strlen( $prelude );
		for ( $i = 0; $i < $len; $i++ ) {
			$c = $prelude[ $i ];
			if ( '' !== $quote ) {
				if ( '\\' === $c && $i + 1 < $len ) {
					$cur .= $c . $prelude[ ++$i ];
					continue;
				}
				if ( $c === $quote ) {
					$quote = '';
				}
			} elseif ( '"' === $c || "'" === $c ) {
				$quote = $c;
			} elseif ( '(' === $c || '[' === $c ) {
				++$depth;
			} elseif ( ')' === $c || ']' === $c ) {
				--$depth;
			} elseif ( ',' === $c && 0 === $depth ) {
				$out[] = trim( $cur );
				$cur   = '';
				continue;
			}
			$cur .= $c;
		}
		$out[] = trim( $cur );
		return array_values( array_filter( $out, 'strlen' ) );
	}

	/**
	 * Whether the page uses a selector: every class and id in it is on the page (or always kept), and
	 * its tags are on the page. Pseudo-classes, pseudo-elements and attribute parts are not checked.
	 *
	 * @param string $selector Selector.
	 * @return bool
	 */
	private static function used( $selector ) {
		if ( isset( self::$memo[ $selector ] ) ) {
			return self::$memo[ $selector ];
		}
		$result                  = self::check( $selector );
		self::$memo[ $selector ] = $result;
		return $result;
	}

	/**
	 * See used().
	 *
	 * @param string $selector Selector.
	 * @return bool
	 */
	private static function check( $selector ) {
		$page = self::$page;
		if ( Transara_Html::matches( $selector, $page['safelist'] ) ) {
			return true;
		}
		// Escaped characters (.md\:flex) are hard to compare: keep such rules.
		if ( false !== strpos( $selector, '\\' ) ) {
			return true;
		}
		$s = (string) preg_replace( '/\[(?:[^\]"\']|"[^"]*"|\'[^\']*\')*\]/', '', $selector );
		do {
			$before = $s;
			$s      = (string) preg_replace( '/::?[a-zA-Z\-]+\([^()]*\)/', '', $s );
		} while ( $s !== $before );
		$s = (string) preg_replace( '/::?[a-zA-Z\-]+/', '', $s );
		if ( '' === trim( $s ) ) {
			return true;
		}
		$names = 0;
		$found = 0;
		if ( preg_match_all( '/([.#])(-?[_a-zA-Z\x80-\xff][\w\x80-\xff\-]*)/', $s, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $part ) {
				++$names;
				if ( isset( $page[ '.' === $part[1] ? 'classes' : 'ids' ][ $part[2] ] ) ) {
					++$found;
				} elseif ( ! self::kept_name( $part[2] ) ) {
					return false;
				}
			}
		}
		// Two or more classes that scripts may add, and none of the selector's classes on the page:
		// the part of the page the rule is for is not there.
		if ( $names > 1 && 0 === $found ) {
			return false;
		}
		if ( preg_match_all( '/(?:^|[\s>+~])([a-zA-Z][a-zA-Z0-9\-]*)/', $s, $m ) ) {
			foreach ( $m[1] as $tag ) {
				$tag = strtolower( $tag );
				if ( ! isset( $page['tags'][ $tag ] ) && false === strpos( $tag, '-' ) && ! in_array( $tag, self::$js_tags, true ) ) {
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * Whether a class or id that is not on the page is kept anyway (added by scripts).
	 *
	 * @param string $name Class or id.
	 * @return bool
	 */
	private static function kept_name( $name ) {
		$page  = self::$page;
		$lower = strtolower( $name );
		// Classes WordPress blocks write into the page (colours, sizes, styles) are never added by scripts.
		$server = (bool) preg_match( '/^(?:is-style-|is-layout-|is-content-justification-|is-vertically-aligned-|is-nowrap|has-text-align-|has-(?:text-color|background|link-color|border-color|global-padding|parallax)$)|-(?:color|background-color|gradient-background|font-size|font-family|border-color)$/', $lower );
		if ( ! $server ) {
			foreach ( $page['states'] as $part ) {
				$part = strtolower( (string) $part );
				if ( '' === $part ) {
					continue;
				}
				if ( '-' === substr( $part, -1 ) ? 0 === strpos( $lower, $part ) : false !== strpos( $lower, $part ) ) {
					return true;
				}
			}
		}
		foreach ( $page['frameworks'] as $part ) {
			if ( false !== stripos( $lower, $part ) ) {
				return true;
			}
		}
		$family = self::family( $lower );
		return '' !== $family && isset( $page['families'][ $family ] );
	}

	/**
	 * Make url() addresses absolute, so they work from inside the page.
	 *
	 * @param string $css  CSS.
	 * @param string $base Stylesheet address.
	 * @return string
	 */
	private static function absolute_urls( $css, $base ) {
		if ( false === stripos( $css, 'url(' ) ) {
			return $css;
		}
		return (string) preg_replace_callback(
			'#url\(\s*(["\']?)([^"\')]+)\1\s*\)#i',
			static function ( $m ) use ( $base ) {
				return 'url(' . $m[1] . self::absolute( trim( $m[2] ), $base ) . $m[1] . ')';
			},
			$css
		);
	}

	/**
	 * One absolute address.
	 *
	 * @param string $url  Address.
	 * @param string $base Stylesheet address.
	 * @return string
	 */
	private static function absolute( $url, $base ) {
		if ( '' === $url || preg_match( '#^(?:[a-z][a-z0-9+.\-]*:|//|/|\#|%23)#i', $url ) ) {
			return $url;
		}
		return WP_Http::make_absolute_url( $url, $base );
	}

	/*
	 * Stored results.
	 */

	/**
	 * Folder of the stored used CSS.
	 *
	 * @return string
	 */
	public static function dir() {
		return Transara_Cache::dir() . '/ucss';
	}

	/**
	 * Stored CSS for a key (null when not stored).
	 *
	 * @param string $key Key.
	 * @return string|null
	 */
	private static function read_cache( $key ) {
		$file = self::dir() . '/' . $key . '.css';
		if ( ! is_file( $file ) ) {
			return null;
		}
		$css = Transara_Cache::fs()->get_contents( $file );
		return false === $css ? null : (string) $css;
	}

	/**
	 * Store CSS for a key (an empty file means "nothing to inline").
	 *
	 * @param string $key Key.
	 * @param string $css CSS.
	 */
	private static function write_cache( $key, $css ) {
		$fs  = Transara_Cache::fs();
		$dir = self::dir();
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return;
		}
		if ( ! is_file( $dir . '/index.php' ) ) {
			$fs->put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
		}
		$tmp = $dir . '/' . $key . '.' . wp_generate_password( 6, false ) . '.tmp';
		if ( $fs->put_contents( $tmp, $css ) ) {
			$fs->move( $tmp, $dir . '/' . $key . '.css', true );
		}
	}

	/**
	 * Delete the stored used CSS.
	 */
	public static function clear() {
		$dir = self::dir();
		if ( is_dir( $dir ) ) {
			Transara_Cache::fs()->delete( $dir, true );
		}
	}

	/**
	 * Delete stored CSS that no cached page can still use (pages make it again when needed).
	 *
	 * A file's time is renewed when a page using it is made (at most a day late), and a cached page
	 * lives for the cache lifespan, so files are kept for at least the lifespan plus two days, and for
	 * a week at the least. When cached pages never expire, used CSS is never deleted here.
	 */
	public static function garbage_collect() {
		$dir  = self::dir();
		$life = Transara_Cache::lifespan();
		$keep = $life > 0 ? max( WEEK_IN_SECONDS, $life + 2 * DAY_IN_SECONDS ) : 0;
		// Unfinished writes and address maps can always go: a missing map only means the CSS is worked out again.
		$files = array_merge( (array) glob( $dir . '/*.tmp' ), (array) glob( $dir . '/map/*.txt' ) );
		foreach ( $files as $file ) {
			if ( is_file( $file ) && filemtime( $file ) < time() - WEEK_IN_SECONDS ) {
				wp_delete_file( $file );
			}
		}
		if ( $keep <= 0 ) {
			return;
		}
		foreach ( (array) glob( $dir . '/*.css' ) as $file ) {
			if ( is_file( $file ) && filemtime( $file ) < time() - $keep ) {
				wp_delete_file( $file );
			}
		}
	}

	/**
	 * Number and size of stored files.
	 *
	 * @return array files, bytes.
	 */
	public static function stats() {
		$stats = array(
			'files' => 0,
			'bytes' => 0,
		);
		foreach ( (array) glob( self::dir() . '/*.css' ) as $file ) {
			if ( is_file( $file ) ) {
				++$stats['files'];
				$stats['bytes'] += (int) filesize( $file );
			}
		}
		return $stats;
	}

	/*
	 * Tools.
	 */

	/**
	 * Tools card.
	 */
	public static function tools_card() {
		$stats = self::stats();
		echo '<section class="transara-card"><h2>' . esc_html__( 'Used CSS', 'laghavi-transara' ) . '</h2><p>' . esc_html__( 'The styles each page uses are saved, so they are worked out only once. Clear them after you change your theme\'s CSS if a page looks wrong. Cached pages are cleared too.', 'laghavi-transara' ) . '</p>';
		echo '<p>' . esc_html(
			sprintf(
				/* translators: 1: number of files, 2: size such as 2 MB */
				_n( '%1$s saved file, %2$s.', '%1$s saved files, %2$s.', $stats['files'], 'laghavi-transara' ),
				number_format_i18n( $stats['files'] ),
				size_format( $stats['bytes'] ? $stats['bytes'] : 0 )
			)
		) . '</p>';
		echo '<p>' . Transara_Admin::action_button( 'transara_ucss_clear', __( 'Clear used-CSS files', 'laghavi-transara' ), 'secondary' ) . '</p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
	}

	/**
	 * Admin action: clear the stored used CSS (and the page cache, which has it inside the pages).
	 */
	public static function handle_clear() {
		check_admin_referer( 'transara_ucss_clear' );
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'laghavi-transara' ), 403 );
		}
		self::clear();
		Transara_Cache::purge_all();
		if ( class_exists( 'Transara_Preload' ) ) {
			Transara_Preload::start();
		}
		Transara_Admin::flash( __( 'The used-CSS files and the cached pages were cleared. They are made again as pages are visited.', 'laghavi-transara' ) );
		Transara_Admin::back();
	}
}
