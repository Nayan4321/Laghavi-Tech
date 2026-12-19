<?php
/**
 * Where a request's cached page lives. Shared by the advanced-cache.php drop-in (which runs before
 * WordPress, so no WordPress functions here) and the plugin, so both always agree.
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'transara_cache_request_file' ) ) {

	/**
	 * Is this a phone?
	 *
	 * @param string $ua User agent.
	 * @return bool
	 */
	function transara_cache_is_mobile( $ua ) {
		return (bool) preg_match( '/Mobile|Android|iPhone|iPod|BlackBerry|IEMobile|Opera Mini|webOS|Windows Phone/i', (string) $ua ) && ! preg_match( '/iPad|Tablet/i', (string) $ua );
	}

	/**
	 * A host name as used for its cache folder ('' when it cannot be one).
	 *
	 * @param string $host Host, with an optional port.
	 * @return string
	 */
	function transara_cache_host( $host ) {
		$host = strtolower( (string) preg_replace( '/[^a-z0-9.\-]/i', '', (string) $host ) );
		return '' === trim( $host, '.' ) ? '' : $host;
	}

	/**
	 * Name of Transara's own cookie for logged-in visitors. It holds a random value Transara makes when a
	 * user logs in (nothing from WordPress's log-in cookies), so each user gets their own cached copies.
	 *
	 * @return string
	 */
	function transara_cache_session_cookie() {
		return 'transara_session';
	}

	/**
	 * The cache file for a request, or '' when the request must not be cached or served from cache.
	 *
	 * @param array $config  Cache settings (from the drop-in or the plugin).
	 * @param array $request host, uri, https, method, cookies, ua.
	 * @param bool  $ignored Set to true when an ignored (tracking) parameter was removed from the address.
	 * @return string Absolute path without extension ('' = don't cache).
	 */
	function transara_cache_request_file( $config, $request, &$ignored = null ) {
		$ignored = false;
		if ( empty( $config['enabled'] ) || ! in_array( $request['method'], array( 'GET', 'HEAD' ), true ) ) {
			return '';
		}
		// Only the site's own host names get a cache folder (any other Host header is not cached).
		$host = transara_cache_host( $request['host'] );
		if ( '' === $host || ( ! empty( $config['hosts'] ) && ! in_array( $host, (array) $config['hosts'], true ) ) ) {
			return '';
		}
		$uri = (string) $request['uri'];
		// Very long addresses are never cached (they are not real page visits, and must not share a page's file).
		if ( strlen( $uri ) > 2048 ) {
			return '';
		}
		$path = (string) parse_url( $uri, PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Runs before WordPress loads.
		if ( false === parse_url( $uri ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Runs before WordPress loads.
			return '';
		}
		$path    = '' === $path ? '/' : $path;
		$decoded = rawurldecode( $path );
		if ( preg_match( '#/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|wp-cron\.php|wp-content|wp-includes)(/|$)|\.(php|xml|txt|xsl|json|ico|png|jpe?g|gif|webp|avif|svg|css|js|map|woff2?|ttf|pdf|zip)$|/feed/?$#i', $path ) ) {
			return '';
		}
		foreach ( (array) $config['reject_uri'] as $pattern ) {
			// Patterns may be typed with %-encoded or with plain (for example Arabic) characters.
			if ( '' !== $pattern && ( @preg_match( '#^' . $pattern . '$#i', $path ) || ( $decoded !== $path && @preg_match( '#^' . $pattern . '$#iu', $decoded ) ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Patterns typed by the site owner may be invalid.
				return '';
			}
		}
		$ua = (string) $request['ua'];
		foreach ( (array) $config['reject_ua'] as $part ) {
			if ( '' !== $part && false !== stripos( $ua, $part ) ) {
				return '';
			}
		}
		$session   = '';
		$logged_in = false;
		foreach ( (array) $request['cookies'] as $name => $value ) {
			$name = (string) $name;
			if ( transara_cache_session_cookie() === $name ) {
				$session = (string) $value;
				continue;
			}
			// Only the cookie's name is compared (its value is never read).
			if ( 0 === strpos( $name, 'wordpress_logged_in_' ) ) {
				$logged_in = true;
				continue;
			}
			foreach ( (array) $config['reject_cookies'] as $prefix ) {
				if ( '' !== $prefix && 0 === strpos( $name, $prefix ) ) {
					return '';
				}
			}
		}
		/*
		 * Visitors who are (or look) logged in. A cookie never decides on its own which cached page is
		 * sent: 'user' is only set by the plugin, after WordPress has checked the visitor's log-in
		 * (is_user_logged_in(), which also rejects expired or revoked sessions). Without it, as in
		 * advanced-cache.php that runs before WordPress, such a visit is never served from or saved
		 * to the cache. A user's copy is named from their user ID and Transara's random value for
		 * their browser, hashed with the site's own secret key.
		 */
		$user = '';
		if ( $logged_in || '' !== $session ) {
			$user_id = isset( $request['user'] ) ? (int) $request['user'] : 0;
			if ( $user_id < 1 || '' === $session || empty( $config['logged_in'] ) || empty( $config['key'] ) ) {
				return '';
			}
			$user = substr( md5( $user_id . '|' . $session . '|' . $config['key'] ), 0, 16 );
		}
		// Query strings: tracking parameters are ignored; allowed ones get their own file; any other skips the cache.
		$query = '';
		$qs    = (string) parse_url( $uri, PHP_URL_QUERY ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Runs before WordPress loads.
		if ( '' !== $qs ) {
			// PHP reads at most max_input_vars parameters; with that many, later ones could be lost. Skip the cache.
			if ( substr_count( $qs, '&' ) >= 100 ) {
				return '';
			}
			parse_str( $qs, $params );
			foreach ( array_keys( $params ) as $k ) {
				foreach ( (array) $config['ignore_params'] as $ignore ) {
					if ( $k === $ignore || ( '*' === substr( $ignore, -1 ) && 0 === strpos( $k, substr( $ignore, 0, -1 ) ) ) ) {
						unset( $params[ $k ] );
						$ignored = true;
						break;
					}
				}
			}
			if ( $params ) {
				if ( array_diff( array_keys( $params ), (array) $config['query_strings'] ) ) {
					return '';
				}
				ksort( $params );
				$query = '-q' . substr( md5( http_build_query( $params ) ), 0, 12 );
			}
		}
		$dirs = array();
		foreach ( explode( '/', trim( $decoded, '/' ) ) as $part ) {
			if ( '' === $part || '.' === $part || '..' === $part ) {
				continue;
			}
			$clean = (string) preg_replace( '/[^\p{L}\p{M}\p{N}_\-.~@]/u', '_', $part );
			if ( $clean !== $part ) {
				// Characters were replaced: add a short hash of the real name, so "/a+b" and "/a_b" get different files.
				$clean .= '~' . substr( md5( $part ), 0, 8 );
			}
			$dirs[] = $clean;
		}
		$name = 'index'
			. ( ! empty( $config['mobile'] ) && transara_cache_is_mobile( $ua ) ? '-mobile' : '' )
			. ( ! empty( $request['https'] ) ? '-https' : '' )
			. $query
			. ( '' !== $user ? '-u' . $user : '' );
		return rtrim( $config['dir'], '/' ) . '/' . $host . ( $dirs ? '/' . implode( '/', $dirs ) : '' ) . '/' . $name;
	}

	/**
	 * The current request, read from the server variables.
	 *
	 * @param array $config Cache settings (not used; kept for older drop-ins).
	 * @return array
	 */
	function transara_cache_current_request( $config = array() ) {
		/*
		 * This runs in advanced-cache.php, before WordPress (and its sanitize_* functions) is loaded,
		 * so every value is cleaned here with plain PHP as soon as it is read. The values only decide
		 * whether a cached file is served and build its (further cleaned) file name; nothing is printed.
		 */
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- Sanitized below with plain PHP (WordPress is not loaded yet).
		$text = static function ( $v, $max = 2048 ) {
			$v = preg_replace( '/[\x00-\x1F\x7F]/', '', is_scalar( $v ) ? (string) $v : '' );
			return substr( (string) $v, 0, $max );
		};
		$cookies = array();
		$session = transara_cache_session_cookie();
		if ( is_array( $_COOKIE ) ) {
			foreach ( $_COOKIE as $name => $value ) {
				$name = preg_replace( '/[^A-Za-z0-9_\-.]/', '', (string) $name );
				if ( '' === $name ) {
					continue;
				}
				// Only Transara's own cookie's value is used (a random value, hashed into the file name).
				$cookies[ $name ] = $session === $name ? (string) preg_replace( '/[^A-Za-z0-9]/', '', $text( $value, 64 ) ) : '';
			}
		}
		$https = isset( $_SERVER['HTTPS'] ) ? strtolower( $text( $_SERVER['HTTPS'], 10 ) ) : '';
		$req   = array(
			'host'    => isset( $_SERVER['HTTP_HOST'] ) ? preg_replace( '/[^A-Za-z0-9.\-:]/', '', $text( $_SERVER['HTTP_HOST'], 255 ) ) : '',
			// Not shortened: a cut address could hide later query parameters. Very long ones skip the cache.
			'uri'     => isset( $_SERVER['REQUEST_URI'] ) ? $text( $_SERVER['REQUEST_URI'], PHP_INT_MAX ) : '/',
			// Same test as is_ssl(): a client-sent X-Forwarded-Proto header is not trusted. Sites behind
			// a proxy that ends HTTPS set $_SERVER['HTTPS'] in wp-config.php, which runs before this file.
			'https'   => ( '' !== $https && 'off' !== $https ) || ( isset( $_SERVER['SERVER_PORT'] ) && 443 === (int) $_SERVER['SERVER_PORT'] ),
			'method'  => isset( $_SERVER['REQUEST_METHOD'] ) ? preg_replace( '/[^A-Z]/', '', strtoupper( $text( $_SERVER['REQUEST_METHOD'], 10 ) ) ) : 'GET',
			'cookies' => $cookies,
			'ua'      => isset( $_SERVER['HTTP_USER_AGENT'] ) ? $text( $_SERVER['HTTP_USER_AGENT'], 512 ) : '',
			// Never read from the request: only the plugin sets it, after WordPress checked the log-in.
			'user'    => 0,
		);
		// phpcs:enable
		return $req;
	}

	/**
	 * Send a request's cached page and stop, or note that there is none so this visit's page is saved.
	 * Used by advanced-cache.php (visitors who are not logged in) and by the plugin (logged-in users,
	 * once WordPress has checked their log-in).
	 *
	 * @param array  $config  Cache settings.
	 * @param string $file    Cache file without extension (from transara_cache_request_file()).
	 * @param bool   $ignored Whether a tracking parameter was removed from the address.
	 */
	function transara_cache_serve( $config, $file, $ignored = false ) {
		if ( '' === (string) $file || defined( 'TRANSARA_CACHE_FILE' ) ) {
			return;
		}
		define( 'TRANSARA_CACHE_FILE', $file );
		if ( $ignored ) {
			// A tracking parameter was ignored: a cached copy may be sent, but this visit's page is not saved.
			define( 'TRANSARA_CACHE_IGNORED', true );
		}
		$vary = 'Vary: Accept-Encoding, Cookie' . ( empty( $config['mobile'] ) ? '' : ', User-Agent' );
		$html = $file . '.html';
		if ( ! is_file( $html ) ) {
			header( $vary );
			header( 'X-Transara-Cache: MISS' );
			return;
		}
		$time = (int) filemtime( $html );
		if ( ! empty( $config['lifespan'] ) && $time + (int) $config['lifespan'] < time() ) {
			header( $vary );
			header( 'X-Transara-Cache: EXPIRED' );
			return;
		}
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- Only compared, never printed (WordPress may not be loaded yet).
		$since = isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ? strtotime( (string) $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) : false;
		$gzip  = isset( $_SERVER['HTTP_ACCEPT_ENCODING'] ) && false !== strpos( (string) $_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip' ) && is_file( $html . '.gz' ) && ! ini_get( 'zlib.output_compression' );
		$head  = isset( $_SERVER['REQUEST_METHOD'] ) && 'HEAD' === $_SERVER['REQUEST_METHOD'];
		// phpcs:enable
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $time ) . ' GMT' );
		header( $vary );
		header( 'X-Transara-Cache: HIT' );
		foreach ( isset( $config['headers'] ) ? (array) $config['headers'] : array() as $header ) {
			header( $header );
		}
		// Headers other plugins sent with the page (X-Robots-Tag, Link…), saved beside it.
		if ( is_file( $file . '.json' ) ) {
			$saved = json_decode( (string) file_get_contents( $file . '.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file (WordPress may not be loaded yet).
			foreach ( is_array( $saved ) ? $saved : array() as $header ) {
				if ( is_string( $header ) && ! preg_match( '/[\r\n]/', $header ) ) {
					header( $header, false );
				}
			}
		}
		if ( $since && $since >= $time ) {
			http_response_code( 304 );
			exit;
		}
		if ( $gzip ) {
			header( 'Content-Encoding: gzip' );
			$html .= '.gz';
		}
		header( 'Content-Length: ' . filesize( $html ) );
		if ( ! $head ) {
			readfile( $html ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Sends the cached page.
		}
		exit;
	}
}
