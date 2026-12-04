<?php
/**
 * Vulnerability auto-fix: after the security scan finds plugins or themes with known security holes, it
 * can update them when the update fixes the hole, turn off a plugin with a serious hole and no fix, and
 * block direct requests to the files of such plugins through the firewall ("virtual patch").
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Vulnerability auto-fix.
 */
class TRP_Vulnfix {

	const LOG     = 'trp_vulnfix_log';
	const PATCHED = 'trp_vulnfix_patched';
	const STATUS  = 'trp_vulnfix_status';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ), 30 );
		add_filter( 'trp_firewall_labels', array( __CLASS__, 'labels' ) );
		add_action( 'update_option_' . Transara_Scanner::STATE, array( __CLASS__, 'scan_saved' ), 20, 2 );
		add_action( 'trp_vulnfix_run', array( __CLASS__, 'run' ) );
		add_action( 'admin_post_trp_vulnfix_run', array( __CLASS__, 'handle_run' ) );
		add_action( 'trp_repair_cards', array( __CLASS__, 'card' ), 40 );
	}

	/**
	 * Clear the scheduled task.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'trp_vulnfix_run' );
	}

	/**
	 * Remove stored data.
	 */
	public static function uninstall() {
		self::deactivate();
		foreach ( array( self::LOG, self::PATCHED, self::STATUS ) as $o ) {
			delete_option( $o );
		}
	}

	/**
	 * Settings in Transara › Security.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'security',
			array(
				'trp_vulnfix' => array(
					'title'       => __( 'Auto-fix vulnerabilities (Pro)', 'transara-pro' ),
					'description' => __( 'What to do when the security scan finds a plugin or theme with a known security hole. Needs "Check for known vulnerabilities" above.', 'transara-pro' ),
					'fields'      => array(
						'trp_vulnfix_mode'   => array(
							'type'        => 'select',
							'label'       => __( 'Automatic action', 'transara-pro' ),
							'options'     => array(
								'off'               => __( 'Only tell me', 'transara-pro' ),
								'update'            => __( 'Update when the update fixes the hole', 'transara-pro' ),
								'update_deactivate' => __( 'Update, or turn the plugin off when there is no fix (serious holes only)', 'transara-pro' ),
								'deactivate'        => __( 'Turn the plugin off when there is no fix (serious holes only)', 'transara-pro' ),
							),
							'description' => __( 'Transara itself, WooCommerce and your active theme are never turned off; you get a warning instead. Turning a plugin off can remove features from your site.', 'transara-pro' ),
							'default'     => 'off',
						),
						'trp_vulnfix_vpatch' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Block direct requests to the files of plugins with an unfixed hole', 'transara-pro' ),
							'description' => __( 'A "virtual patch": visitors cannot call the PHP files of such plugins directly (logged-in administrators still can). Needs the Pro firewall to be on.', 'transara-pro' ),
							'default'     => 0,
						),
					),
				),
			),
			'activity'
		);
	}

	/**
	 * Firewall rule name.
	 *
	 * @param array $labels Labels.
	 * @return array
	 */
	public static function labels( $labels ) {
		$labels['vpatch'] = __( 'Plugin with a known hole', 'transara-pro' );
		return $labels;
	}

	/**
	 * When a scan finishes, act a little later (in the background).
	 *
	 * @param mixed $old Old state.
	 * @param mixed $new New state.
	 */
	public static function scan_saved( $old, $new ) {
		if ( is_array( $old ) && is_array( $new ) && isset( $old['status'], $new['status'] ) && 'running' === $old['status'] && 'done' === $new['status'] && ! wp_next_scheduled( 'trp_vulnfix_run' ) ) {
			wp_schedule_single_event( time() + 30, 'trp_vulnfix_run' );
		}
	}

	/*
	 * Logic.
	 */

	/**
	 * Plugins and themes never turned off.
	 *
	 * @return string[] Plugin folders.
	 */
	public static function protected_slugs() {
		/**
		 * Plugin folders auto-fix never turns off.
		 *
		 * @param string[] $slugs Folders.
		 */
		return (array) apply_filters( 'trp_vulnfix_protected', array( 'transara', 'transara-pro', 'woocommerce', dirname( plugin_basename( TRP_FILE ) ), dirname( plugin_basename( TRANSARA_FILE ) ) ) );
	}

	/**
	 * Vulnerable items from the last scan, grouped.
	 *
	 * @return array key => [ kind, slug, file, name, version, severity, names ].
	 */
	public static function items() {
		global $wp_version;
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$by = array();
		foreach ( get_plugins() as $file => $p ) {
			$by[ $p['Name'] . ' ' . $p['Version'] ] = array( 'plugin', dirname( $file ), $file, $p['Name'], (string) $p['Version'] );
		}
		foreach ( wp_get_themes() as $slug => $t ) {
			$by[ $t->get( 'Name' ) . ' ' . $t->get( 'Version' ) ] = array( 'theme', $slug, $slug, $t->get( 'Name' ), (string) $t->get( 'Version' ) );
		}
		$by[ 'WordPress ' . $wp_version ] = array( 'core', $wp_version, '', 'WordPress', $wp_version );
		$out = array();
		foreach ( Transara_Scanner::state()['findings'] as $f ) {
			if ( 'vuln' !== $f['type'] || ! isset( $by[ $f['item'] ] ) ) {
				continue;
			}
			$c   = $by[ $f['item'] ];
			$key = $c[0] . ':' . $c[1];
			if ( ! isset( $out[ $key ] ) ) {
				$out[ $key ] = array(
					'kind'     => $c[0],
					'slug'     => $c[1],
					'file'     => $c[2],
					'name'     => $c[3],
					'version'  => $c[4],
					'severity' => $f['severity'],
					'names'    => array(),
				);
			}
			$out[ $key ]['names'][] = $f['message'];
			if ( 'high' === $f['severity'] ) {
				$out[ $key ]['severity'] = 'high';
			}
		}
		return $out;
	}

	/**
	 * Whether a vulnerability affects a version (same rules as the free scan).
	 *
	 * @param string $version Version.
	 * @param array  $v       Vulnerability.
	 * @return bool
	 */
	private static function affects( $version, $v ) {
		$op = isset( $v['operator'] ) && is_array( $v['operator'] ) ? $v['operator'] : array();
		$ok = array( 'lt', 'le', 'gt', 'ge', 'eq' );
		if ( ! empty( $op['min_version'] ) && ! empty( $op['min_operator'] ) && in_array( $op['min_operator'], $ok, true ) && ! version_compare( $version, $op['min_version'], $op['min_operator'] ) ) {
			return false;
		}
		if ( ! empty( $op['max_version'] ) && ! empty( $op['max_operator'] ) && in_array( $op['max_operator'], $ok, true ) ) {
			return version_compare( $version, $op['max_version'], $op['max_operator'] );
		}
		return false;
	}

	/**
	 * Whether the update fixes every known hole of the installed version.
	 *
	 * @param array  $item Item.
	 * @param string $new  Version of the available update ('' when none).
	 * @return string yes, no (no fix known or the update does not fix it) or unknown (no data).
	 */
	public static function update_fixes( $item, $new ) {
		$data = get_transient( 'transara_vuln_' . md5( $item['kind'] . $item['slug'] ) );
		if ( ! is_array( $data ) ) {
			return 'unknown';
		}
		$any = false;
		foreach ( $data as $v ) {
			if ( ! self::affects( $item['version'], $v ) ) {
				continue;
			}
			$any = true;
			$op  = isset( $v['operator'] ) ? (array) $v['operator'] : array();
			if ( '' === $new || ! empty( $op['unfixed'] ) || empty( $op['max_version'] ) || ! in_array( isset( $op['max_operator'] ) ? $op['max_operator'] : '', array( 'lt', 'le' ), true ) ) {
				return 'no';
			}
			// "lt 2.1" means 2.1 is fixed; "le 2.0" means only versions after 2.0 are.
			if ( ! version_compare( $new, $op['max_version'], 'lt' === $op['max_operator'] ? '>=' : '>' ) || self::affects( $new, $v ) ) {
				return 'no';
			}
		}
		return $any ? 'yes' : 'unknown';
	}

	/**
	 * Version of the waiting update.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	public static function available( $item ) {
		if ( 'plugin' === $item['kind'] ) {
			$u = get_site_transient( 'update_plugins' );
			return is_object( $u ) && isset( $u->response[ $item['file'] ] ) ? (string) ( (object) $u->response[ $item['file'] ] )->new_version : '';
		}
		if ( 'theme' === $item['kind'] ) {
			$u = get_site_transient( 'update_themes' );
			return is_object( $u ) && isset( $u->response[ $item['slug'] ]['new_version'] ) ? (string) $u->response[ $item['slug'] ]['new_version'] : '';
		}
		$u = get_site_transient( 'update_core' );
		return is_object( $u ) && ! empty( $u->updates[0]->current ) && version_compare( $u->updates[0]->current, $item['version'], '>' ) ? (string) $u->updates[0]->current : '';
	}

	/**
	 * Add history entries (newest first, 100 kept).
	 *
	 * @param array $entries Entries.
	 */
	private static function remember( $entries ) {
		$log = get_option( self::LOG, array() );
		$log = array_slice( array_merge( $entries, is_array( $log ) ? $log : array() ), 0, 100 );
		update_option( self::LOG, $log, false );
	}

	/**
	 * Whether this action was already taken for this version.
	 *
	 * @param string $item    Item key.
	 * @param string $version Version.
	 * @param string $action  Action.
	 * @return bool
	 */
	private static function done_before( $item, $version, $action ) {
		$log = get_option( self::LOG, array() );
		foreach ( is_array( $log ) ? $log : array() as $e ) {
			if ( $e['item'] === $item && $e['version'] === $version && $e['action'] === $action ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Decide and act on every vulnerable item.
	 *
	 * @param bool $dry Only work out what would happen (for tests and the screen).
	 * @return array Plan: key => [ item, action, note ].
	 */
	public static function run( $dry = false ) {
		$mode    = (string) Transara_Settings::get( 'trp_vulnfix_mode' );
		$update  = in_array( $mode, array( 'update', 'update_deactivate' ), true );
		$off     = in_array( $mode, array( 'deactivate', 'update_deactivate' ), true );
		$keep    = self::protected_slugs();
		$theme   = array( get_stylesheet(), get_template() );
		$plan    = array();
		$patched = array();
		foreach ( self::items() as $key => $it ) {
			$new   = self::available( $it );
			$fixes = self::update_fixes( $it, $new );
			$serious = 'high' === $it['severity'];
			$action  = 'report';
			$note    = '';
			if ( 'core' === $it['kind'] ) {
				$note = '' !== $new ? __( 'Update WordPress in Dashboard › Updates.', 'transara-pro' ) : __( 'No WordPress update is available yet.', 'transara-pro' );
			} elseif ( 'yes' === $fixes ) {
				$action = $update ? 'update' : 'report';
				/* translators: %s: version */
				$note = sprintf( __( 'Version %s fixes this.', 'transara-pro' ), $new );
			} else {
				$note = 'unknown' === $fixes ? __( 'It is not known which version fixes this.', 'transara-pro' ) : __( 'No update fixes this yet.', 'transara-pro' );
				if ( 'plugin' === $it['kind'] ) {
					$patched[] = $it['slug'];
					if ( $off && $serious ) {
						if ( in_array( $it['slug'], $keep, true ) ) {
							$action = 'protected';
						} elseif ( is_plugin_active( $it['file'] ) ) {
							$action = self::done_before( $key, $it['version'], 'deactivated' ) ? 'reactivated' : 'deactivate';
						}
					}
				} elseif ( 'theme' === $it['kind'] && $off && $serious && in_array( $it['slug'], $theme, true ) ) {
					$action = 'protected';
				}
			}
			$plan[ $key ] = array( $it, $action, $note, $new );
		}
		if ( $dry ) {
			return $plan;
		}
		update_option( self::PATCHED, array_values( array_unique( $patched ) ), false );
		$history = array();
		$lines   = array();
		$warn    = array();
		foreach ( $plan as $key => $p ) {
			list( $it, $action, $note, $new ) = $p;
			$entry = array(
				'time'    => time(),
				'item'    => $key,
				'name'    => $it['name'],
				'version' => $it['version'],
				'action'  => $action,
				'detail'  => $note,
			);
			if ( 'update' === $action ) {
				$res = self::upgrade( $it );
				if ( true === $res ) {
					$entry['action'] = 'updated';
					/* translators: 1: old version, 2: new version */
					$entry['detail'] = sprintf( __( 'Updated from %1$s to %2$s.', 'transara-pro' ), $it['version'], $new );
					/* translators: 1: name, 2: version */
					$lines[] = '- ' . sprintf( __( '%1$s was updated to %2$s, which fixes a known security hole.', 'transara-pro' ), $it['name'], $new );
					Transara_Activity::log( 'updated', $it['name'], __( 'Updated by auto-fix to close a known security hole', 'transara-pro' ) );
				} else {
					$entry['action'] = 'update_failed';
					$entry['detail'] = is_wp_error( $res ) ? $res->get_error_message() : __( 'The update failed.', 'transara-pro' );
					/* translators: 1: name, 2: error */
					$warn[] = '- ' . sprintf( __( '%1$s could not be updated: %2$s', 'transara-pro' ), $it['name'], $entry['detail'] );
				}
			} elseif ( 'deactivate' === $action ) {
				deactivate_plugins( $it['file'], false, is_multisite() && is_plugin_active_for_network( $it['file'] ) );
				$entry['action'] = 'deactivated';
				$entry['detail'] = __( 'Turned off: serious security hole with no fix.', 'transara-pro' );
				/* translators: %s: name */
				$lines[] = '- ' . sprintf( __( '%s was turned off because it has a serious security hole and no fix yet.', 'transara-pro' ), $it['name'] );
				Transara_Activity::log( 'plugin_off', $it['name'], __( 'Turned off by auto-fix: serious security hole with no fix', 'transara-pro' ) );
			} elseif ( 'protected' === $action ) {
				/* translators: %s: name */
				$warn[] = '- ' . sprintf( __( '%s has a serious security hole with no fix, but Transara does not turn it off because your site depends on it. Watch for an update.', 'transara-pro' ), $it['name'] );
			} elseif ( 'reactivated' === $action ) {
				/* translators: %s: name */
				$warn[] = '- ' . sprintf( __( '%s was turned back on after auto-fix turned it off. It still has a serious security hole.', 'transara-pro' ), $it['name'] );
			}
			if ( 'report' !== $entry['action'] && ! self::done_before( $key, $it['version'], $entry['action'] ) ) {
				$history[] = $entry;
			}
		}
		if ( $history ) {
			self::remember( $history );
		}
		update_option(
			self::STATUS,
			array(
				'time'  => time(),
				'count' => count( $plan ),
			),
			false
		);
		$new_warn = array_filter(
			$history,
			static function ( $e ) {
				return in_array( $e['action'], array( 'protected', 'reactivated', 'update_failed' ), true );
			}
		);
		if ( $lines || $new_warn ) {
			$body = array_merge( array( __( 'Transara auto-fix handled known security holes on your site.', 'transara-pro' ) ), $lines, $new_warn ? array_merge( array( '', __( 'Needs your attention:', 'transara-pro' ) ), $warn ) : array() );
			Transara_Alerts::send(
				'vulnfix',
				/* translators: %d: number */
				sprintf( _n( 'Auto-fix: %d security action', 'Auto-fix: %d security actions', count( $history ), 'transara-pro' ), count( $history ) ),
				$body,
				array( 'actions' => $history )
			);
		}
		return $plan;
	}

	/**
	 * Update one plugin or theme without asking (as WordPress does for automatic updates).
	 *
	 * @param array $it Item.
	 * @return true|WP_Error
	 */
	private static function upgrade( $it ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		if ( ! WP_Filesystem() || 'direct' !== get_filesystem_method() ) {
			return new WP_Error( 'trp_fs', __( 'WordPress cannot write files on this server without a password, so automatic updates are not possible.', 'transara-pro' ) );
		}
		// An automatic skin that collects errors instead of printing them.
		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = 'plugin' === $it['kind'] ? new Plugin_Upgrader( $skin ) : new Theme_Upgrader( $skin );
		$active   = 'plugin' === $it['kind'] && is_plugin_active( $it['file'] );
		try {
			$result = $upgrader->upgrade( $it['file'] );
		} catch ( Throwable $e ) {
			return new WP_Error( 'trp_update', $e->getMessage() );
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( true !== $result ) {
			$errors = $skin->get_errors();
			return $errors->has_errors() ? new WP_Error( 'trp_update', $skin->get_error_messages() ) : new WP_Error( 'trp_update', __( 'The update failed.', 'transara-pro' ) );
		}
		if ( $active && ! is_plugin_active( $it['file'] ) ) {
			activate_plugin( $it['file'], '', false, true );
		}
		return true;
	}

	/**
	 * Run now (button).
	 */
	public static function handle_run() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_vulnfix_run' );
		self::run();
		Transara_Admin::flash( __( 'Auto-fix ran. See the history below.', 'transara-pro' ) );
		Transara_Admin::back( 'transara-repair' );
	}

	/*
	 * Virtual patch.
	 */

	/**
	 * Refuse direct requests to PHP files of plugins with an unfixed hole (runs in the Pro firewall).
	 */
	public static function virtual_patch() {
		if ( ! class_exists( 'Transara_Settings' ) || ! Transara_Settings::on( 'trp_vulnfix_vpatch' ) ) {
			return;
		}
		$slugs = get_option( self::PATCHED, array() );
		if ( ! is_array( $slugs ) || ! $slugs || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$path = (string) wp_parse_url( rawurldecode( (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only matched, never output or stored.
		$base = rtrim( (string) wp_parse_url( WP_PLUGIN_URL, PHP_URL_PATH ), '/' ) . '/';
		if ( 0 !== stripos( $path, $base ) || ! preg_match( '/\.(php\d?|phtml)$/i', $path ) ) {
			return;
		}
		$slug = strtok( substr( $path, strlen( $base ) ), '/' );
		if ( ! in_array( $slug, $slugs, true ) || in_array( $slug, self::protected_slugs(), true ) ) {
			return;
		}
		// Administrators are never blocked.
		if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return;
		}
		TRP_Firewall::block( 'vpatch', substr( $path, 0, 200 ) );
	}

	/*
	 * Screen.
	 */

	/**
	 * Card on the Repair screen.
	 */
	public static function card() {
		echo '<section class="transara-card" id="trp-autofix"><h2>' . esc_html__( 'Auto-fix', 'transara-pro' ) . ' ' . Transara_Admin::action_button( 'trp_vulnfix_run', __( 'Run now', 'transara-pro' ), 'secondary' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		if ( ! Transara_Settings::on( 'scan_vulns' ) ) {
			echo '<p class="transara-warn">' . esc_html__( 'The scan does not check for known vulnerabilities yet. Turn on "Check for known vulnerabilities" in Transara › Security.', 'transara-pro' ) . '</p>';
		}
		$modes = array(
			'off'               => __( 'Only tell me', 'transara-pro' ),
			'update'            => __( 'Update when the update fixes the hole', 'transara-pro' ),
			'update_deactivate' => __( 'Update, or turn off when there is no fix', 'transara-pro' ),
			'deactivate'        => __( 'Turn off when there is no fix', 'transara-pro' ),
		);
		$mode  = (string) Transara_Settings::get( 'trp_vulnfix_mode' );
		/* translators: 1: mode, 2: on or off */
		echo '<p class="transara-card__lead">' . esc_html( sprintf( __( 'Automatic action: %1$s. Virtual patch: %2$s.', 'transara-pro' ), isset( $modes[ $mode ] ) ? $modes[ $mode ] : $mode, Transara_Settings::on( 'trp_vulnfix_vpatch' ) ? __( 'on', 'transara-pro' ) : __( 'off', 'transara-pro' ) ) ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=transara-security#transara-trp_vulnfix' ) ) . '">' . esc_html__( 'Change', 'transara-pro' ) . '</a></p>';
		$plan = self::run( true );
		if ( $plan ) {
			$words = array(
				'report'      => __( 'Waiting for you', 'transara-pro' ),
				'update'      => __( 'Will be updated', 'transara-pro' ),
				'deactivate'  => __( 'Will be turned off', 'transara-pro' ),
				'protected'   => __( 'Kept on (your site needs it)', 'transara-pro' ),
				'reactivated' => __( 'Turned back on by you', 'transara-pro' ),
			);
			echo '<table class="transara-table"><thead><tr><th>' . esc_html__( 'Item', 'transara-pro' ) . '</th><th>' . esc_html__( 'Hole', 'transara-pro' ) . '</th><th>' . esc_html__( 'Fix', 'transara-pro' ) . '</th><th>' . esc_html__( 'Auto-fix', 'transara-pro' ) . '</th></tr></thead><tbody>';
			foreach ( $plan as $p ) {
				$warn = in_array( $p[1], array( 'protected', 'reactivated' ), true );
				echo '<tr><td>' . esc_html( $p[0]['name'] . ' ' . $p[0]['version'] ) . '</td><td>' . esc_html( implode( ' ', array_slice( $p[0]['names'], 0, 2 ) ) ) . '</td><td>' . esc_html( $p[2] ) . '</td><td><span class="transara-pill ' . ( $warn ? 'is-bad' : '' ) . '">' . esc_html( $words[ $p[1] ] ) . '</span></td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p><span class="transara-pill is-ok">' . esc_html__( 'No known vulnerabilities in the last scan', 'transara-pro' ) . '</span></p>';
		}
		$log = get_option( self::LOG, array() );
		if ( is_array( $log ) && $log ) {
			$names = array(
				'updated'       => __( 'Updated', 'transara-pro' ),
				'update_failed' => __( 'Update failed', 'transara-pro' ),
				'deactivated'   => __( 'Turned off', 'transara-pro' ),
				'protected'     => __( 'Kept on', 'transara-pro' ),
				'reactivated'   => __( 'Turned back on', 'transara-pro' ),
			);
			echo '<h3>' . esc_html__( 'History', 'transara-pro' ) . '</h3><table class="transara-table"><tbody>';
			foreach ( array_slice( $log, 0, 30 ) as $e ) {
				echo '<tr><td>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $e['time'] ) ) . '</td><td>' . esc_html( $e['name'] . ' ' . $e['version'] ) . '</td><td><span class="transara-pill">' . esc_html( isset( $names[ $e['action'] ] ) ? $names[ $e['action'] ] : $e['action'] ) . '</span></td><td>' . esc_html( $e['detail'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</section>';
	}
}

// The firewall runs before modules start, so the virtual patch is hooked as soon as this file loads.
add_action( 'trp_firewall_early', array( 'TRP_Vulnfix', 'virtual_patch' ) );
