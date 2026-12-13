<?php
/**
 * Small helpers for changing tags in a page: read and set attributes, keep scripts and comments out
 * of the way while images are changed, and turn local URLs into file paths.
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTML helpers.
 */
class Transara_Html {

	/**
	 * Blocks set aside by protect().
	 *
	 * @var array
	 */
	private static $kept = array();

	/**
	 * Replace scripts, styles, noscript, textarea, pre and comments with placeholders.
	 *
	 * @param string   $html Page.
	 * @param string[] $tags Tags to protect.
	 * @param string   $drop Pattern of comments to remove instead of setting aside ('' = keep all).
	 * @return string
	 */
	public static function protect( $html, $tags = array( 'script', 'noscript', 'textarea', 'pre', 'style' ), $drop = '' ) {
		$pattern = '#<!--.*?-->|<(' . implode( '|', array_map( 'preg_quote', $tags ) ) . ')\b[^>]*>.*?</\1\s*>#is';
		return (string) preg_replace_callback(
			$pattern,
			static function ( $m ) use ( $drop ) {
				if ( '' !== $drop && 0 === strpos( $m[0], '<!--' ) && preg_match( $drop, $m[0] ) ) {
					return '';
				}
				$key                = '%%TRANSARA_KEPT_' . count( self::$kept ) . '%%';
				self::$kept[ $key ] = $m[0];
				return $key;
			},
			$html
		);
	}

	/**
	 * Put protected blocks back.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function restore( $html ) {
		if ( self::$kept ) {
			$html       = strtr( $html, self::$kept );
			self::$kept = array();
		}
		return $html;
	}

	/**
	 * An attribute's value ('' when absent; null for no attribute at all).
	 *
	 * @param string $tag  Tag.
	 * @param string $name Attribute.
	 * @return string|null
	 */
	public static function attr( $tag, $name ) {
		if ( preg_match( '#\s' . preg_quote( $name, '#' ) . '\s*=\s*(["\'])(.*?)\1#is', $tag, $m ) ) {
			return html_entity_decode( $m[2], ENT_QUOTES );
		}
		if ( preg_match( '#\s' . preg_quote( $name, '#' ) . '\s*=\s*([^\s>"\']+)#is', $tag, $m ) ) {
			return html_entity_decode( $m[1], ENT_QUOTES );
		}
		if ( preg_match( '#\s' . preg_quote( $name, '#' ) . '(?=[\s/>])#i', $tag ) ) {
			return '';
		}
		return null;
	}

	/**
	 * Whether a tag has an attribute.
	 *
	 * @param string $tag  Tag.
	 * @param string $name Attribute.
	 * @return bool
	 */
	public static function has( $tag, $name ) {
		return null !== self::attr( $tag, $name );
	}

	/**
	 * Remove an attribute.
	 *
	 * @param string $tag  Tag.
	 * @param string $name Attribute.
	 * @return string
	 */
	public static function remove( $tag, $name ) {
		$q = preg_quote( $name, '#' );
		return (string) preg_replace( array( '#\s' . $q . '\s*=\s*(["\']).*?\1#is', '#\s' . $q . '\s*=\s*[^\s>"\']+#is', '#\s' . $q . '(?=[\s/>])#i' ), '', $tag, 1 );
	}

	/**
	 * Set an attribute (replacing it).
	 *
	 * @param string      $tag   Tag.
	 * @param string      $name  Attribute.
	 * @param string|null $value Value (null = attribute without value).
	 * @return string
	 */
	public static function set( $tag, $name, $value ) {
		$tag = self::remove( $tag, $name );
		$add = ' ' . $name . ( null === $value ? '' : '="' . esc_attr( $value ) . '"' );
		if ( ! preg_match( '#^<[a-z0-9\-]+#i', $tag, $m ) ) {
			return $tag;
		}
		return $m[0] . $add . substr( $tag, strlen( $m[0] ) );
	}

	/**
	 * Whether a string contains any of the patterns (plain text, one per line).
	 *
	 * @param string   $haystack Text.
	 * @param string[] $patterns Patterns.
	 * @return bool
	 */
	public static function matches( $haystack, $patterns ) {
		foreach ( $patterns as $p ) {
			if ( '' !== $p && false !== stripos( $haystack, $p ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Full URL for an address found in a page: protocol-relative and root-relative addresses are
	 * resolved against the site's origin (so a site in a subfolder doesn't get its path twice).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function absolute( $url ) {
		$url = (string) $url;
		if ( '' === $url || preg_match( '#^[a-z][a-z0-9+.\-]*:#i', $url ) ) {
			return $url;
		}
		if ( ! class_exists( 'WP_Http', false ) ) {
			_wp_http_get_object();
		}
		return WP_Http::make_absolute_url( $url, home_url( '/' ) );
	}

	/**
	 * Folders this plugin may read files from, with their web addresses: uploads, themes, plugins,
	 * must-use plugins, the content folder and WordPress's own scripts and styles.
	 *
	 * @return array URL path => folder, most specific first.
	 */
	private static function roots() {
		static $roots = null;
		if ( null !== $roots ) {
			return $roots;
		}
		$uploads = wp_upload_dir( null, false );
		$list    = array(
			array( $uploads['baseurl'], $uploads['basedir'] ),
			array( get_theme_root_uri(), get_theme_root() ),
			array( plugins_url(), WP_PLUGIN_DIR ),
			array( plugins_url( '', WPMU_PLUGIN_DIR . '/index.php' ), WPMU_PLUGIN_DIR ),
			array( content_url(), WP_CONTENT_DIR ),
			array( includes_url(), ABSPATH . WPINC ), // WordPress core: no function returns this folder.
		);
		$roots = array();
		foreach ( $list as $item ) {
			$path = untrailingslashit( (string) wp_parse_url( (string) $item[0], PHP_URL_PATH ) );
			if ( '' !== $path && ! isset( $roots[ $path ] ) && '' !== (string) $item[1] ) {
				$roots[ $path ] = untrailingslashit( wp_normalize_path( (string) $item[1] ) );
			}
		}
		uksort(
			$roots,
			static function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		return $roots;
	}

	/**
	 * Local file for a URL of this site, or ''.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function local_path( $url ) {
		$url  = self::absolute( html_entity_decode( (string) $url, ENT_QUOTES ) );
		$url  = (string) strtok( $url, '?#' );
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! $host || strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return '';
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		foreach ( self::roots() as $prefix => $dir ) {
			if ( 0 === strpos( $path, $prefix . '/' ) ) {
				$real = realpath( $dir . '/' . ltrim( rawurldecode( substr( $path, strlen( $prefix ) ) ), '/' ) );
				if ( ! $real || ! is_file( $real ) || ! self::inside( $real, $dir ) ) {
					return '';
				}
				return $real;
			}
		}
		return '';
	}

	/**
	 * Whether a file is inside a folder (compared on whole folder names, so "/site-old" is not inside "/site").
	 *
	 * @param string $file Resolved file path.
	 * @param string $dir  Folder.
	 * @return bool
	 */
	public static function inside( $file, $dir ) {
		$root = realpath( $dir );
		if ( ! $root ) {
			return false;
		}
		$root = trailingslashit( wp_normalize_path( $root ) );
		return 0 === strpos( wp_normalize_path( $file ), $root );
	}
}
