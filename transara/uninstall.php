<?php
/**
 * Remove everything Transara added when the plugin is deleted: settings, monitoring history, the
 * activity log, scheduled tasks, cached pages, copied fonts, the scanner's working files and its
 * server rules. On a multisite network, every site is cleaned up. (Deactivation already removed the
 * cache drop-in and the WP_CACHE line; they are removed here too, in case Transara was still active
 * on other sites of a network.)
 *
 * @package Transara
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The plugin's own helpers: the same direct file access as the plugin (cache files belong to the web
// server's user, and FTP details are not available here), its task list and its server rules.
require_once __DIR__ . '/includes/class-transara-paths.php';
require_once __DIR__ . '/includes/class-transara-cache.php';
require_once __DIR__ . '/includes/class-transara-server-rules.php';

/**
 * Delete a folder with everything in it.
 *
 * @param string $dir Folder.
 */
function transara_uninstall_rmdir( $dir ) {
	if ( is_dir( $dir ) ) {
		Transara_Cache::fs()->delete( $dir, true );
	}
}

/**
 * Clean up the current site.
 */
function transara_uninstall_site() {
	global $wpdb;
	foreach ( Transara_Cache::cron_hooks() as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}
	foreach ( array( 'monitors', 'checks', 'incidents', 'activity' ) as $table ) {
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'transara_' . $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing our own tables.
	}
	// Every option and transient starting with transara_ (settings, state, transara_htaccess_failed…).
	$like   = $wpdb->esc_like( 'transara_' ) . '%';
	$tlike  = $wpdb->esc_like( '_transient_transara_' ) . '%';
	$tolike = $wpdb->esc_like( '_transient_timeout_transara_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $like, $tlike, $tolike ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removing our own options and transients.
	wp_cache_flush();

	$up = wp_upload_dir( null, false );
	transara_uninstall_rmdir( trailingslashit( $up['basedir'] ) . 'transara-fonts' );
	transara_uninstall_rmdir( trailingslashit( $up['basedir'] ) . 'transara' );

	// The rule in the uploads folder that stops PHP from running there (markers included).
	Transara_Server_Rules::remove_block( trailingslashit( $up['basedir'] ) . '.htaccess', 'Transara' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'number' => 0,
			'fields' => 'ids',
		)
	) as $transara_site_id ) {
		switch_to_blog( (int) $transara_site_id );
		transara_uninstall_site();
		restore_current_blog();
	}
	unset( $transara_site_id );
} else {
	transara_uninstall_site();
}

// Files shared by every site: the drop-in (only if it is Transara's), the WP_CACHE line and the .htaccess rules.
if ( Transara_Cache::dropin_is_ours() && file_exists( Transara_Cache::dropin_path() ) ) {
	wp_delete_file( Transara_Cache::dropin_path() );
}
Transara_Cache::set_wp_cache( false );
Transara_Server_Rules::remove();

// Cached pages and minified files of every site (and the folder used before 1.2.3, if still there).
transara_uninstall_rmdir( Transara_Cache::dir() );
$transara_old = Transara_Paths::content() . '/cache/transara';
if ( is_dir( $transara_old ) ) {
	transara_uninstall_rmdir( $transara_old );
	// wp-content/cache is shared with other plugins: remove it only when Transara left it empty.
	$transara_parent = dirname( $transara_old );
	if ( is_dir( $transara_parent ) && ! array_diff( (array) scandir( $transara_parent ), array( '.', '..' ) ) ) {
		Transara_Cache::fs()->rmdir( $transara_parent );
	}
	unset( $transara_parent );
}
unset( $transara_old );
