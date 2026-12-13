<?php
/**
 * Hardening: switches that close common doors (file editor, user lists, author scans,
 * version numbers, PHP in uploads, sensitive files), and security headers.
 *
 * @package Transara
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hardening.
 */
class Transara_Hardening {

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_action( 'init', array( __CLASS__, 'setup' ) );
		add_filter( 'transara_htaccess_lines', array( __CLASS__, 'htaccess' ) );
		add_action( 'transara_settings_saved', array( __CLASS__, 'uploads_rules' ) );
		add_filter( 'transara_cache_config', array( __CLASS__, 'cache_headers' ) );
	}

	/**
	 * Security headers as lines.
	 *
	 * @return string[]
	 */
	public static function header_lines() {
		$out = array();
		if ( Transara_Settings::on( 'headers_basic' ) ) {
			$out[] = 'X-Content-Type-Options: nosniff';
			$out[] = 'X-Frame-Options: SAMEORIGIN';
			$out[] = 'Referrer-Policy: strict-origin-when-cross-origin';
			// The site itself keeps camera, microphone and location (store locators, scanners, chat); frames from other sites do not.
			$out[] = 'Permissions-Policy: camera=(self), microphone=(self), geolocation=(self)';
		}
		if ( Transara_Settings::on( 'headers_hsts' ) && 0 === strpos( home_url(), 'https://' ) ) {
			$out[] = 'Strict-Transport-Security: max-age=31536000; includeSubDomains';
		}
		return $out;
	}

	/**
	 * Cached pages send the same headers (they are served before WordPress runs).
	 *
	 * @param array $config Cache config.
	 * @return array
	 */
	public static function cache_headers( $config ) {
		$config['headers'] = array_merge( isset( $config['headers'] ) ? (array) $config['headers'] : array(), self::header_lines() );
		return $config;
	}

	/**
	 * Settings (Security tab).
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		$f                  = static function ( $label, $desc, $default = 0 ) {
			return array(
				'type'        => 'checkbox',
				'label'       => $label,
				'description' => $desc,
				'default'     => $default,
			);
		};
		$schema['security'] = array(
			'title'    => __( 'Security', 'laghavi-transara' ),
			'sections' => array(
				'hardening' => array(
					'title'       => __( 'Hardening', 'laghavi-transara' ),
					'description' => __( 'Each switch closes a door that attackers try first. Every change can be undone here.', 'laghavi-transara' ),
					'fields'      => array(
						'hide_version'        => $f( __( 'Hide the WordPress version', 'laghavi-transara' ), __( 'Removes the version from the page source and feeds, and replaces it in file addresses with a code that still changes on every update, so visitors always get fresh files.', 'laghavi-transara' ), 1 ),
						'disable_file_edit'   => $f( __( 'Turn off the theme and plugin file editor', 'laghavi-transara' ), __( 'Code can no longer be changed from the dashboard, even with a stolen admin password.', 'laghavi-transara' ) ),
						'hide_users'          => $f( __( 'Hide the user list from the REST API', 'laghavi-transara' ), __( 'Visitors who are not logged in can no longer read usernames at /wp-json/wp/v2/users. Logged-in users (the block editor needs it) are not affected.', 'laghavi-transara' ), 1 ),
						'block_author_scan'   => $f( __( 'Stop username discovery through ?author=1', 'laghavi-transara' ), __( 'Visitors who try author numbers are sent to the home page.', 'laghavi-transara' ), 1 ),
						'generic_login_error' => $f( __( 'One login error message', 'laghavi-transara' ), __( 'Says "wrong username or password" instead of telling which one was wrong.', 'laghavi-transara' ), 1 ),
						'block_php_uploads'   => $f( __( 'Block PHP files in the uploads folder', 'laghavi-transara' ), __( 'A planted script in wp-content/uploads can\'t run (Apache and LiteSpeed).', 'laghavi-transara' ) ),
						'protect_files'       => $f( __( 'Block access to sensitive files', 'laghavi-transara' ), __( 'wp-config.php, .htaccess, debug.log, readme.html, license.txt, backups and logs can\'t be downloaded (Apache and LiteSpeed).', 'laghavi-transara' ) ),
						'no_directory_list'   => $f( __( 'Turn off folder listings', 'laghavi-transara' ), __( 'Folders without an index file show an error instead of their files (Apache and LiteSpeed).', 'laghavi-transara' ) ),
					),
				),
				'headers'   => array(
					'title'       => __( 'Security headers', 'laghavi-transara' ),
					'description' => __( 'Instructions your site sends to browsers with every page.', 'laghavi-transara' ),
					'fields'      => array(
						'headers_basic' => $f( __( 'Basic security headers', 'laghavi-transara' ), __( 'Stops other sites from showing your pages in a frame (clickjacking), stops browsers from guessing file types, sends less data in the referrer, and lets only your own site, not content embedded from other sites, ask for the camera, microphone and location.', 'laghavi-transara' ), 1 ),
						'headers_hsts'  => $f( __( 'Always use HTTPS (HSTS)', 'laghavi-transara' ), __( 'Browsers remember to use HTTPS for a year. Turn on only when HTTPS works on every page and subdomain: it is hard to undo.', 'laghavi-transara' ) ),
					),
				),
			),
		);
		return $schema;
	}

	/**
	 * Hooks for the switches that are on.
	 */
	public static function setup() {
		if ( Transara_Settings::on( 'hide_version' ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
			add_filter( 'style_loader_src', array( __CLASS__, 'strip_version' ), 99 );
			add_filter( 'script_loader_src', array( __CLASS__, 'strip_version' ), 99 );
		}
		if ( Transara_Settings::on( 'disable_file_edit' ) ) {
			add_filter( 'map_meta_cap', array( __CLASS__, 'no_file_edit' ), 10, 2 );
		}
		if ( Transara_Settings::on( 'hide_users' ) ) {
			add_filter( 'rest_endpoints', array( __CLASS__, 'hide_user_endpoints' ) );
		}
		if ( Transara_Settings::on( 'block_author_scan' ) ) {
			add_action( 'template_redirect', array( __CLASS__, 'block_author_scan' ), 1 );
		}
		if ( Transara_Settings::on( 'generic_login_error' ) ) {
			add_filter( 'wp_login_errors', array( __CLASS__, 'login_error' ) );
		}
		if ( Transara_Settings::on( 'headers_basic' ) || Transara_Settings::on( 'headers_hsts' ) ) {
			add_action( 'send_headers', array( __CLASS__, 'headers' ) );
			add_action( 'login_init', array( __CLASS__, 'headers' ) );
			add_action( 'admin_init', array( __CLASS__, 'headers' ) );
		}
	}

	/**
	 * Hide the WordPress version in file addresses without breaking cache busting: "ver=6.x" is replaced
	 * by a short hash of the version and this site's salt. It still changes on every WordPress update,
	 * so browsers fetch the new files, but it does not show which version runs.
	 *
	 * @param string $src Address.
	 * @return string
	 */
	public static function strip_version( $src ) {
		$ver = (string) get_bloginfo( 'version' );
		if ( is_string( $src ) && '' !== $ver && preg_match( '/[?&]ver=' . preg_quote( rawurlencode( $ver ), '/' ) . '(&|$)/', $src ) ) {
			$src = add_query_arg( 'ver', substr( wp_hash( 'transara-ver-' . $ver ), 0, 10 ), $src );
		}
		return $src;
	}

	/**
	 * No file editor.
	 *
	 * @param string[] $caps Capabilities.
	 * @param string   $cap  Capability asked.
	 * @return string[]
	 */
	public static function no_file_edit( $caps, $cap ) {
		if ( in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ) {
			$caps[] = 'do_not_allow';
		}
		return $caps;
	}

	/**
	 * Hide user endpoints from visitors who are not logged in (the block editor of authors and editors
	 * uses /wp/v2/users/me and the author lookup).
	 *
	 * @param array $endpoints Endpoints.
	 * @return array
	 */
	public static function hide_user_endpoints( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $endpoints ) as $route ) {
				if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}

	/**
	 * ?author=N scans go to the home page.
	 */
	public static function block_author_scan() {
		if ( ! is_user_logged_in() && isset( $_GET['author'] ) && ! is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect of a public query.
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * One message for a wrong username, email or password on the log-in form, decided by WordPress's
	 * error codes (so it works in every language). Other messages stay as they are.
	 *
	 * @param WP_Error $errors Errors of the log-in form.
	 * @return WP_Error
	 */
	public static function login_error( $errors ) {
		// Only the log-in form: "invalid_email" also means "no such account" on the lost-password form.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which wp-login.php screen this is.
		if ( ! $errors instanceof WP_Error || 'login' !== $action ) {
			return $errors;
		}
		$codes = array( 'invalid_username', 'invalid_email', 'incorrect_password' );
		if ( ! array_intersect( $codes, $errors->get_error_codes() ) ) {
			return $errors;
		}
		foreach ( $codes as $code ) {
			$errors->remove( $code );
		}
		$errors->add( 'incorrect_password', __( '<strong>Error:</strong> The username or password is not correct.', 'laghavi-transara' ) );
		return $errors;
	}

	/**
	 * Security headers.
	 */
	public static function headers() {
		if ( headers_sent() ) {
			return;
		}
		foreach ( self::header_lines() as $line ) {
			if ( 0 !== strpos( $line, 'Strict-Transport-Security' ) || is_ssl() ) {
				header( $line );
			}
		}
	}

	/**
	 * Lines for the root .htaccess.
	 *
	 * @param string[] $lines Lines.
	 * @return string[]
	 */
	public static function htaccess( $lines ) {
		if ( Transara_Settings::on( 'no_directory_list' ) ) {
			$lines[] = 'Options -Indexes';
		}
		if ( Transara_Settings::on( 'protect_files' ) ) {
			$lines[] = '<FilesMatch "^(wp-config\.php|\.htaccess|\.htpasswd|readme\.html|license\.txt|debug\.log|error_log|php_errorlog|wp-config-sample\.php)$|\.(sql|bak|log|ini|sh|swp)$">';
			$lines[] = '	<IfModule mod_authz_core.c>';
			$lines[] = '		Require all denied';
			$lines[] = '	</IfModule>';
			$lines[] = '	<IfModule !mod_authz_core.c>';
			$lines[] = '		Order allow,deny';
			$lines[] = '		Deny from all';
			$lines[] = '	</IfModule>';
			$lines[] = '</FilesMatch>';
		}
		return $lines;
	}

	/**
	 * Remove Transara's block from the uploads .htaccess completely (markers included), on deactivation.
	 * The file itself is deleted when nothing else is left in it.
	 */
	public static function remove_uploads_rules() {
		$up   = wp_upload_dir( null, false );
		$path = trailingslashit( $up['basedir'] ) . '.htaccess';
		if ( ! is_file( $path ) || ! wp_is_writable( $path ) ) {
			return;
		}
		$fs  = Transara_Cache::fs();
		$old = (string) $fs->get_contents( $path );
		if ( false === strpos( $old, '# BEGIN Transara' ) ) {
			return;
		}
		$new = (string) preg_replace( '/\n?# BEGIN Transara\r?\n.*?# END Transara\r?\n?/s', "\n", "\n" . $old );
		$new = ltrim( $new, "\r\n" );
		if ( '' === trim( $new ) ) {
			wp_delete_file( $path );
			return;
		}
		$fs->put_contents( $path, $new );
	}

	/**
	 * .htaccess in the uploads folder that stops PHP from running.
	 */
	public static function uploads_rules() {
		if ( ! Transara_Server_Rules::apache() ) {
			return;
		}
		$up   = wp_upload_dir( null, false );
		$path = trailingslashit( $up['basedir'] ) . '.htaccess';
		if ( ( file_exists( $path ) && ! wp_is_writable( $path ) ) || ( ! file_exists( $path ) && ! wp_is_writable( $up['basedir'] ) ) ) {
			return;
		}
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		$lines = Transara_Settings::on( 'block_php_uploads' ) ? array(
			'<FilesMatch "\.(php|phtml|php[0-9]|phar|phps)$">',
			'	<IfModule mod_authz_core.c>',
			'		Require all denied',
			'	</IfModule>',
			'	<IfModule !mod_authz_core.c>',
			'		Order allow,deny',
			'		Deny from all',
			'	</IfModule>',
			'</FilesMatch>',
		) : array();
		insert_with_markers( $path, 'Transara', $lines );
	}
}
