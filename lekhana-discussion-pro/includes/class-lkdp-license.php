<?php
/**
 * License key activation and automatic updates from laghavi.site.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pro license.
 */
class LKDP_License {

	const OPTION = 'lkdp_license';
	const PAGE   = 'lekhana-discussion-pro-license';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'admin_post_lkdp_license', array( __CLASS__, 'handle_form' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'lkdp_daily', array( __CLASS__, 'check' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );

		// WordPress 5.8+ asks plugins with an "Update URI" header for their own updates.
		add_filter( 'update_plugins_laghavi.site', array( __CLASS__, 'update_info' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_details' ), 10, 3 );
	}

	/**
	 * Daily license check, scheduled once WordPress is ready (scheduling earlier makes other plugins
	 * load their translations too soon).
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'lkdp_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lkdp_daily' );
		}
	}

	/**
	 * Saved license data.
	 *
	 * @return array
	 */
	public static function data() {
		$data = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $data ) ? $data : array(),
			array(
				'key'        => '',
				'status'     => '',
				'expires'    => '',
				'message'    => '',
				'last_check' => 0,
			)
		);
	}

	/**
	 * Whether Pro features are switched on.
	 *
	 * A key must have been activated once. After it expires, features keep working and only updates stop;
	 * a revoked key (for example after a refund) switches them off.
	 *
	 * @return bool
	 */
	public static function is_valid() {
		$status = self::data()['status'];
		return (bool) apply_filters( 'lkdp_license_is_valid', in_array( $status, array( 'active', 'expired' ), true ) );
	}

	/**
	 * This site's address as saved in Settings > General. home_url() is not used: language and
	 * multisite plugins filter it (for example /ar/), and the license server would then see another site.
	 *
	 * @return string
	 */
	public static function site() {
		return untrailingslashit( (string) get_option( 'home' ) );
	}

	/**
	 * Call the license server.
	 *
	 * @param string $endpoint activate, deactivate, check or update.
	 * @param array  $args     Extra fields.
	 * @param string $method   HTTP method.
	 * @return array|WP_Error Decoded reply.
	 */
	public static function request( $endpoint, $args = array(), $method = 'POST' ) {
		$body = array_merge(
			array(
				'license_key' => self::data()['key'],
				'site_url'    => self::site(),
				'slug'        => LKDP_SLUG,
				'version'     => LKDP_VERSION,
			),
			$args
		);
		$url  = trailingslashit( LKDP_LICENSE_SERVER ) . $endpoint;

		$response = 'GET' === $method
			? wp_remote_get( add_query_arg( array_map( 'rawurlencode', $body ), $url ), array( 'timeout' => 15 ) )
			: wp_remote_post(
				$url,
				array(
					'timeout' => 15,
					'body'    => $body,
				)
			);

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'lkdp_bad_reply', __( 'The license server sent an unexpected reply. Please try again later.', 'lekhana-discussion-pro' ) );
		}
		return $data;
	}

	/**
	 * Daily check, so refunds and renewals are picked up.
	 */
	public static function check() {
		$data = self::data();
		if ( '' === $data['key'] ) {
			return;
		}
		$reply = self::request( 'check' );
		$known = array( 'active', 'expired', 'revoked', 'invalid', 'inactive' );
		if ( is_wp_error( $reply ) || empty( $reply['status'] ) || ! in_array( $reply['status'], $known, true ) ) {
			// Server unreachable or busy: keep the last known status.
			return;
		}
		$status = sanitize_key( $reply['status'] );

		// The server does not know this site (its address changed, or the activation was removed):
		// activate it again, so Pro features never stop on their own.
		if ( 'inactive' === $status ) {
			$again = self::request( 'activate' );
			if ( ! is_wp_error( $again ) && ! empty( $again['success'] ) && ! empty( $again['status'] ) ) {
				$reply  = $again;
				$status = sanitize_key( $again['status'] );
			}
		}

		$data['expires']    = isset( $reply['expires'] ) ? sanitize_text_field( (string) $reply['expires'] ) : $data['expires'];
		$data['message']    = isset( $reply['message'] ) ? sanitize_text_field( $reply['message'] ) : '';
		$data['last_check'] = time();
		// Only a revoked key (refund) or a deleted key switches Pro off. Any other answer keeps the
		// last good status and shows a notice, instead of silently switching menus back.
		if ( in_array( $status, array( 'active', 'expired', 'revoked', 'invalid' ), true ) || ! in_array( $data['status'], array( 'active', 'expired' ), true ) ) {
			$data['status'] = $status;
		} else {
			$data['problem'] = $status;
		}
		if ( in_array( $status, array( 'active', 'expired' ), true ) ) {
			unset( $data['problem'] );
		}
		update_option( self::OPTION, $data );
	}

	/**
	 * Who may manage the license: the super admin when there is one, otherwise any administrator.
	 *
	 * @return bool
	 */
	public static function current_user_can_manage() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Submenu under Appearance.
	 */
	public static function menu() {
		if ( ! self::current_user_can_manage() ) {
			return;
		}
		add_submenu_page(
			'lekhana',
			__( 'Lekhana Discussion Pro license', 'lekhana-discussion-pro' ),
			__( 'Lekhana Discussion Pro license', 'lekhana-discussion-pro' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Reminder to enter a key.
	 */
	public static function notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && false !== strpos( $screen->id, self::PAGE ) ) {
			return;
		}
		$data = self::data();
		if ( self::is_valid() ) {
			if ( ! empty( $data['problem'] ) ) {
				printf(
					'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
					esc_html__( 'Lekhana Comment & Discussion Manager Pro: the license server could not confirm this site, so Pro keeps working with the last known license. Please check the key.', 'lekhana-discussion-pro' ),
					esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
					esc_html__( 'License', 'lekhana-discussion-pro' )
				);
			}
			return;
		}
		if ( '' !== $data['key'] ) {
			printf(
				'<div class="notice notice-error"><p>%s %s <a href="%s">%s</a></p></div>',
				esc_html__( 'Lekhana Comment & Discussion Manager Pro features are switched off:', 'lekhana-discussion-pro' ),
				esc_html( '' !== $data['message'] ? $data['message'] : $data['status'] ),
				esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
				esc_html__( 'License', 'lekhana-discussion-pro' )
			);
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Lekhana Comment & Discussion Manager Pro is installed but not activated yet.', 'lekhana-discussion-pro' ),
			esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
			esc_html__( 'Enter your license key', 'lekhana-discussion-pro' )
		);
	}

	/**
	 * Activate or deactivate the key.
	 */
	public static function handle_form() {
		if ( ! self::current_user_can_manage() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		check_admin_referer( 'lkdp_license' );

		$data = self::data();
		$todo = isset( $_POST['todo'] ) ? sanitize_key( wp_unslash( $_POST['todo'] ) ) : '';

		if ( 'activate' === $todo ) {
			$key   = isset( $_POST['license_key'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['license_key'] ) ) ) : '';
			$reply = self::request( 'activate', array( 'license_key' => $key ) );
			if ( is_wp_error( $reply ) ) {
				$data['message'] = $reply->get_error_message();
			} elseif ( empty( $reply['success'] ) ) {
				$data['message'] = isset( $reply['message'] ) ? sanitize_text_field( $reply['message'] ) : __( 'This key could not be activated.', 'lekhana-discussion-pro' );
			} else {
				$data = array(
					'key'        => $key,
					'status'     => sanitize_key( $reply['status'] ),
					'expires'    => isset( $reply['expires'] ) ? sanitize_text_field( (string) $reply['expires'] ) : '',
					'message'    => '',
					'last_check' => time(),
				);
			}
		} elseif ( 'deactivate' === $todo ) {
			self::request( 'deactivate' );
			$data = array(
				'key'        => '',
				'status'     => '',
				'expires'    => '',
				'message'    => __( 'The key was removed from this site. You can use it on another site now.', 'lekhana-discussion-pro' ),
				'last_check' => 0,
			);
		}

		update_option( self::OPTION, $data );
		delete_site_transient( 'update_plugins' );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * The license page.
	 */
	public static function page() {
		if ( ! self::current_user_can_manage() ) {
			return;
		}
		$data   = self::data();
		$labels = array(
			'active'   => __( 'Active', 'lekhana-discussion-pro' ),
			'expired'  => __( 'Expired: Pro keeps working, but updates have stopped. Renew on laghavi.site to get updates again.', 'lekhana-discussion-pro' ),
			'revoked'  => __( 'Revoked: this key is no longer valid.', 'lekhana-discussion-pro' ),
			'invalid'  => __( 'Invalid key.', 'lekhana-discussion-pro' ),
			'inactive' => __( 'This site is not activated for this key.', 'lekhana-discussion-pro' ),
		);
		?>
		<div class="wrap lekhana-wrap">
			<h1><?php esc_html_e( 'Lekhana Comment & Discussion Manager Pro license', 'lekhana-discussion-pro' ); ?></h1>
			<?php if ( '' !== $data['message'] ) : ?>
				<div class="notice notice-info"><p><?php echo esc_html( $data['message'] ); ?></p></div>
			<?php endif; ?>
			<div class="saralopa-card">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="lkdp_license" />
					<?php wp_nonce_field( 'lkdp_license' ); ?>
					<?php if ( '' === $data['key'] ) : ?>
						<p><?php esc_html_e( 'Enter the license key from your purchase email or from My Account > Licenses on laghavi.site.', 'lekhana-discussion-pro' ); ?></p>
						<p>
							<input type="text" name="license_key" class="regular-text code" placeholder="XXXXX-XXXXX-XXXXX-XXXXX" required autocomplete="off" />
							<button type="submit" name="todo" value="activate" class="button button-primary"><?php esc_html_e( 'Activate', 'lekhana-discussion-pro' ); ?></button>
						</p>
						<p><a href="https://laghavi.site/" target="_blank" rel="noopener"><?php esc_html_e( 'Buy a license on laghavi.site', 'lekhana-discussion-pro' ); ?></a></p>
					<?php else : ?>
						<table class="form-table" role="presentation">
							<tr><th scope="row"><?php esc_html_e( 'License key', 'lekhana-discussion-pro' ); ?></th><td><code><?php echo esc_html( substr( $data['key'], 0, 5 ) . str_repeat( '•', 12 ) . substr( $data['key'], -5 ) ); ?></code></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Status', 'lekhana-discussion-pro' ); ?></th><td><?php echo esc_html( isset( $labels[ $data['status'] ] ) ? $labels[ $data['status'] ] : $data['status'] ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Updates until', 'lekhana-discussion-pro' ); ?></th><td><?php echo esc_html( '' !== $data['expires'] ? mysql2date( get_option( 'date_format' ), $data['expires'] ) : __( 'Lifetime', 'lekhana-discussion-pro' ) ); ?></td></tr>
						</table>
						<p><button type="submit" name="todo" value="deactivate" class="button"><?php esc_html_e( 'Deactivate on this site', 'lekhana-discussion-pro' ); ?></button></p>
					<?php endif; ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Tell WordPress about a new version.
	 *
	 * @param array|false $update      Update data so far.
	 * @param array       $plugin_data Plugin headers.
	 * @param string      $plugin_file Plugin file.
	 * @return array|false
	 */
	public static function update_info( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( LKDP_FILE ) !== $plugin_file || '' === self::data()['key'] ) {
			return $update;
		}

		$info = get_transient( 'lkdp_update_info' );
		if ( false === $info ) {
			$info = self::request( 'update', array(), 'GET' );
			$info = is_wp_error( $info ) ? array() : $info;
			set_transient( 'lkdp_update_info', $info, 12 * HOUR_IN_SECONDS );
		}
		if ( empty( $info['version'] ) ) {
			return $update;
		}

		return array(
			'id'           => 'laghavi.site/' . LKDP_SLUG,
			'slug'         => LKDP_SLUG,
			'version'      => $info['version'],
			'url'          => 'https://laghavi.site/',
			'package'      => isset( $info['package'] ) ? $info['package'] : '',
			'tested'       => isset( $info['tested'] ) ? $info['tested'] : '',
			'requires_php' => isset( $info['requires_php'] ) ? $info['requires_php'] : '',
			'icons'        => ! empty( $info['icon'] ) ? array( '1x' => esc_url_raw( $info['icon'] ) ) : array(),
		);
	}

	/**
	 * "View details" popup on the Plugins screen.
	 *
	 * @param false|object $result Result so far.
	 * @param string       $action API action.
	 * @param object       $args   Arguments.
	 * @return false|object
	 */
	public static function plugin_details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || LKDP_SLUG !== $args->slug ) {
			return $result;
		}
		$info = self::request( 'update', array(), 'GET' );
		if ( is_wp_error( $info ) || empty( $info['version'] ) ) {
			return $result;
		}
		return (object) array(
			'name'          => 'Lekhana Comment & Discussion Manager Pro',
			'slug'          => LKDP_SLUG,
			'version'       => $info['version'],
			'author'        => '<a href="https://laghavi.site/">Laghavi Digital</a>',
			'homepage'      => 'https://laghavi.site/',
			'requires'      => isset( $info['requires'] ) ? $info['requires'] : '',
			'tested'        => isset( $info['tested'] ) ? $info['tested'] : '',
			'requires_php'  => isset( $info['requires_php'] ) ? $info['requires_php'] : '',
			'download_link' => isset( $info['package'] ) ? $info['package'] : '',
			'sections'      => array(
				'description' => esc_html__( 'Comment dashboard with bulk moderation, notes, assignment and stages, trust scores and advanced spam protection, threaded discussions with votes, reactions, mentions and subscriptions, six comment designs, community points and badges, notifications and digests, discussion analytics and discussion-to-content intelligence.', 'lekhana-discussion-pro' ),
				'changelog'   => isset( $info['changelog'] ) ? wp_kses_post( $info['changelog'] ) : '',
			),
		);
	}
}
