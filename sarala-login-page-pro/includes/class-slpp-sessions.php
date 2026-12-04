<?php
/**
 * Sessions: see who is logged in where, log out single sessions or everyone, and limit sessions
 * per role (devices at the same time, idle timeout, session length).
 *
 * Sessions are WordPress's own login sessions (WP_Session_Tokens, user meta "session_tokens").
 *
 * @package SaralaLoginPagePro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Session management.
 */
class SLPP_Sessions {

	const PAGE    = 'sarala-login-page-sessions';
	const TRIMMED = '_slpp_sessions_trimmed';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
		add_action( 'admin_post_slpp_sessions', array( __CLASS__, 'handle' ) );
		if ( SLPP_Security::disabled() ) {
			// Emergency switch: no limits, but sessions can still be seen and ended.
			return;
		}
		add_filter( 'attach_session_information', array( __CLASS__, 'attach' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'touch' ), 2 );
		add_filter( 'authenticate', array( __CLASS__, 'refuse_if_full' ), 130 );
		add_action( 'wp_login', array( __CLASS__, 'enforce_limit' ), 20, 2 );
		add_filter( 'auth_cookie_expiration', array( __CLASS__, 'cookie_length' ), 20, 3 );

		add_action( 'admin_notices', array( __CLASS__, 'trimmed_notice' ) );
		if ( SLPP_Security::get( 'user_sessions' ) ) {
			add_action( 'show_user_profile', array( __CLASS__, 'profile_section' ), 5 );
			add_action( 'edit_user_profile', array( __CLASS__, 'profile_section' ), 5 );
			add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'account_section' ), 20 );
		}
	}

	/**
	 * What is switched on, for other plugins (for example Transara's security screen).
	 *
	 * @return array<string, array|string|bool> Keys: max_sessions, idle_minutes, length_hours (role => number),
	 *                                          when_full ("oldest" or "refuse"), user_screen, disabled.
	 */
	public static function status() {
		$s   = SLPP_Security::get();
		$off = SLPP_Security::disabled();
		return array(
			'max_sessions' => $off ? array() : (array) $s['max_sessions'],
			'idle_minutes' => $off ? array() : (array) $s['idle'],
			'length_hours' => $off ? array() : (array) $s['absolute'],
			'when_full'    => (string) $s['max_action'],
			'user_screen'  => ! $off && (bool) $s['user_sessions'],
			'disabled'     => $off,
		);
	}

	// ---------------------------------------------------------------- Storage.

	/**
	 * A user's live sessions, keyed by verifier.
	 *
	 * @param int $user_id User ID.
	 * @return array
	 */
	public static function sessions( $user_id ) {
		$all = get_user_meta( $user_id, 'session_tokens', true );
		if ( ! is_array( $all ) ) {
			return array();
		}
		return array_filter(
			$all,
			static function ( $session ) {
				return is_array( $session ) && isset( $session['expiration'] ) && $session['expiration'] >= time();
			}
		);
	}

	/**
	 * Save sessions.
	 *
	 * @param int   $user_id  User ID.
	 * @param array $sessions Sessions keyed by verifier.
	 */
	private static function save( $user_id, $sessions ) {
		if ( $sessions ) {
			update_user_meta( $user_id, 'session_tokens', $sessions );
		} else {
			delete_user_meta( $user_id, 'session_tokens' );
		}
	}

	/**
	 * This browser's session verifier.
	 *
	 * @return string
	 */
	public static function current_verifier() {
		$token = wp_get_session_token();
		return $token ? hash( 'sha256', $token ) : '';
	}

	/**
	 * End one session.
	 *
	 * @param int    $user_id  User ID.
	 * @param string $verifier Verifier.
	 * @return bool
	 */
	public static function destroy( $user_id, $verifier ) {
		$sessions = self::sessions( $user_id );
		if ( ! isset( $sessions[ $verifier ] ) ) {
			return false;
		}
		unset( $sessions[ $verifier ] );
		self::save( $user_id, $sessions );
		return true;
	}

	/**
	 * End all of a user's sessions, or all but one.
	 *
	 * @param int    $user_id User ID.
	 * @param string $keep    Verifier to keep.
	 * @return int Sessions ended.
	 */
	public static function destroy_all( $user_id, $keep = '' ) {
		$sessions = self::sessions( $user_id );
		$left     = '' !== $keep && isset( $sessions[ $keep ] ) ? array( $keep => $sessions[ $keep ] ) : array();
		self::save( $user_id, $left );
		return count( $sessions ) - count( $left );
	}

	// ---------------------------------------------------------------- Tracking and limits.

	/**
	 * Store the country and "last seen" with each new session.
	 *
	 * @param array $session Session data.
	 * @param int   $user_id User ID.
	 * @return array
	 */
	public static function attach( $session, $user_id ) {
		$session['last_seen']    = time();
		$session['slpp_country'] = SLPP_Security::country( SLPP_Security::ip() );
		return $session;
	}

	/**
	 * Update "last seen" (at most every 5 minutes) and log out idle sessions.
	 */
	public static function touch() {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return;
		}
		$verifier = self::current_verifier();
		$all      = get_user_meta( $user_id, 'session_tokens', true );
		if ( '' === $verifier || ! is_array( $all ) || ! isset( $all[ $verifier ] ) ) {
			return;
		}
		$session = $all[ $verifier ];
		$last    = isset( $session['last_seen'] ) ? (int) $session['last_seen'] : ( isset( $session['login'] ) ? (int) $session['login'] : time() );
		$idle    = SLPP_Security::role_value( wp_get_current_user(), 'idle' );

		if ( $idle > 0 && time() - $last > $idle * MINUTE_IN_SECONDS ) {
			unset( $all[ $verifier ] );
			self::save( $user_id, $all );
			SLPP_Security::log( 'session_idle', '', $user_id );
			wp_clear_auth_cookie();
			wp_set_current_user( 0 );
			if ( ! wp_doing_ajax() && ! SLPP_Security::is_api_request() ) {
				$here = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
				wp_safe_redirect(
					SLPP_Security::login_url(
						array(
							'slpp_notice' => 'idle',
							'redirect_to' => rawurlencode( home_url( $here ) ),
						)
					)
				);
				exit;
			}
			return;
		}

		// Short idle limits need a fresher "last seen".
		$every = $idle > 0 ? min( 5 * MINUTE_IN_SECONDS, max( 30, (int) ( $idle * MINUTE_IN_SECONDS / 4 ) ) ) : 5 * MINUTE_IN_SECONDS;
		if ( time() - $last >= $every || ! isset( $session['last_seen'] ) ) {
			$all[ $verifier ]['last_seen'] = time();
			update_user_meta( $user_id, 'session_tokens', $all );
		}
	}

	/**
	 * Whether a user is exempt from refusing new logins (administrators, so they are never locked out).
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	private static function never_refuse( $user ) {
		return SLPP_Security::is_admin_user( $user );
	}

	/**
	 * "Refuse the new login" when the user already has as many sessions as allowed.
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function refuse_if_full( $user ) {
		if ( ! $user instanceof WP_User || SLPP_Security::disabled() || 'refuse' !== SLPP_Security::get( 'max_action' ) || SLPP_Security::is_api_request() || self::never_refuse( $user ) ) {
			return $user;
		}
		$max = SLPP_Security::role_value( $user, 'max_sessions' );
		if ( $max < 1 || count( self::sessions( $user->ID ) ) < $max ) {
			return $user;
		}
		SLPP_Security::log( 'login_refused', __( 'too many devices', 'sarala-login-page-pro' ), $user->ID );
		return new WP_Error(
			'slpp_too_many_sessions',
			'<strong>' . esc_html__( 'Error:', 'sarala-login-page-pro' ) . '</strong> ' . esc_html(
				sprintf(
					/* translators: %d: number of devices. */
					_n( 'You are already logged in on %d device, the most allowed for your account. Log out there first, or ask an administrator to end that session.', 'You are already logged in on %d devices, the most allowed for your account. Log out on one of them first, or ask an administrator to end a session.', $max, 'sarala-login-page-pro' ),
					$max
				)
			)
		);
	}

	/**
	 * After login: end the oldest sessions above the limit.
	 *
	 * @param string  $login User login.
	 * @param WP_User $user  User.
	 */
	public static function enforce_limit( $login, $user ) {
		if ( ! $user instanceof WP_User || SLPP_Security::disabled() ) {
			return;
		}
		$max = SLPP_Security::role_value( $user, 'max_sessions' );
		if ( $max < 1 ) {
			return;
		}
		$sessions = self::sessions( $user->ID );
		if ( count( $sessions ) <= $max ) {
			return;
		}
		uasort(
			$sessions,
			static function ( $a, $b ) {
				return ( isset( $b['login'] ) ? (int) $b['login'] : 0 ) - ( isset( $a['login'] ) ? (int) $a['login'] : 0 );
			}
		);
		$ended = count( $sessions ) - $max;
		self::save( $user->ID, array_slice( $sessions, 0, $max, true ) );
		update_user_meta( $user->ID, self::TRIMMED, $ended );
		/* translators: %d: number of sessions. */
		SLPP_Security::log( 'session_limit', sprintf( _n( '%d older session', '%d older sessions', $ended, 'sarala-login-page-pro' ), $ended ), $user->ID );
	}

	/**
	 * Tell the user once that older sessions were ended.
	 */
	public static function trimmed_notice() {
		$user_id = get_current_user_id();
		$ended   = $user_id ? (int) get_user_meta( $user_id, self::TRIMMED, true ) : 0;
		if ( ! $ended ) {
			return;
		}
		delete_user_meta( $user_id, self::TRIMMED );
		echo '<div class="notice notice-info is-dismissible"><p>' . esc_html(
			sprintf(
				/* translators: %d: number of sessions. */
				_n( 'You were logged out on %d other device, because your account may only be logged in on a limited number of devices at the same time.', 'You were logged out on %d other devices, because your account may only be logged in on a limited number of devices at the same time.', $ended, 'sarala-login-page-pro' ),
				$ended
			)
		) . '</p></div>';
	}

	/**
	 * Session length per role.
	 *
	 * @param int  $length   Seconds.
	 * @param int  $user_id  User ID.
	 * @param bool $remember Remember me.
	 * @return int
	 */
	public static function cookie_length( $length, $user_id, $remember ) {
		$user = get_userdata( $user_id );
		if ( ! $user || SLPP_Security::disabled() ) {
			return $length;
		}
		$hours = SLPP_Security::role_value( $user, 'absolute' );
		return $hours > 0 ? $hours * HOUR_IN_SECONDS : $length;
	}

	// ---------------------------------------------------------------- Actions.

	/**
	 * Whether the current user may end a user's sessions (the super admin rules apply through edit_user).
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function can_manage( $user_id ) {
		return get_current_user_id() === (int) $user_id || ( current_user_can( 'manage_options' ) && current_user_can( 'edit_user', $user_id ) );
	}

	/**
	 * Action link.
	 *
	 * @param string $todo     one, user, others or everyone.
	 * @param int    $user_id  User ID.
	 * @param string $verifier Session.
	 * @return string
	 */
	public static function action_url( $todo, $user_id = 0, $verifier = '' ) {
		return wp_nonce_url(
			add_query_arg(
				array_filter(
					array(
						'action'   => 'slpp_sessions',
						'todo'     => $todo,
						'user_id'  => (int) $user_id,
						'session'  => $verifier,
					)
				),
				admin_url( 'admin-post.php' )
			),
			'slpp_sessions_' . $todo . '_' . (int) $user_id
		);
	}

	/**
	 * Log out a session, a user, other devices or everyone.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Checked with check_admin_referer below.
		$todo     = isset( $_GET['todo'] ) ? sanitize_key( wp_unslash( $_GET['todo'] ) ) : '';
		$user_id  = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
		$verifier = isset( $_GET['session'] ) ? sanitize_key( wp_unslash( $_GET['session'] ) ) : '';
		// phpcs:enable
		check_admin_referer( 'slpp_sessions_' . $todo . '_' . $user_id );
		$me   = get_current_user_id();
		$mine = self::current_verifier();
		$back = wp_get_referer() ? wp_get_referer() : admin_url( 'profile.php' );

		if ( 'everyone' === $todo ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'sarala-login-page-pro' ) );
			}
			$ended = 0;
			foreach ( self::users_with_sessions() as $user ) {
				if ( $user->ID === $me ) {
					$ended += self::destroy_all( $me, $mine );
				} elseif ( self::can_manage( $user->ID ) ) {
					$ended += self::destroy_all( $user->ID );
				}
			}
			/* translators: %d: number of sessions. */
			SLPP_Security::log( 'sessions_ended', sprintf( __( 'everyone (%d sessions)', 'sarala-login-page-pro' ), $ended ), $me );
		} else {
			if ( ! $user_id || ! self::can_manage( $user_id ) ) {
				wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'sarala-login-page-pro' ) );
			}
			$user = get_userdata( $user_id );
			$name = $user ? $user->display_name : '#' . $user_id;
			if ( 'one' === $todo && '' !== $verifier ) {
				if ( self::destroy( $user_id, $verifier ) ) {
					SLPP_Security::log( 'session_ended', $name, $me, $user_id );
				}
			} elseif ( 'user' === $todo ) {
				self::destroy_all( $user_id, $user_id === $me ? $mine : '' );
				SLPP_Security::log( 'sessions_ended', $name, $me, $user_id );
			} elseif ( 'others' === $todo && $user_id === $me ) {
				self::destroy_all( $me, $mine );
				SLPP_Security::log( 'sessions_ended', __( 'their other devices', 'sarala-login-page-pro' ), $me );
			}
		}

		wp_safe_redirect( add_query_arg( 'slpp_sessions_done', 1, $back ) );
		exit;
	}

	// ---------------------------------------------------------------- Screens.

	/**
	 * Users that have stored sessions.
	 *
	 * @return WP_User[]
	 */
	private static function users_with_sessions() {
		return get_users(
			array(
				'meta_key'     => 'session_tokens', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only users with sessions.
				'meta_compare' => 'EXISTS',
				'number'       => 1000,
			)
		);
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_submenu_page(
			'sarala-login-page',
			__( 'Active sessions', 'sarala-login-page-pro' ),
			__( 'Active sessions', 'sarala-login-page-pro' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Date and time for a timestamp.
	 *
	 * @param int $time Timestamp.
	 * @return string
	 */
	private static function when( $time ) {
		if ( ! $time ) {
			return '—';
		}
		$text = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $time );
		if ( $time <= time() ) {
			/* translators: %s: time difference. */
			$ago = sprintf( __( '%s ago', 'sarala-login-page-pro' ), human_time_diff( (int) $time ) );
		} else {
			/* translators: %s: time difference. */
			$ago = sprintf( __( 'in %s', 'sarala-login-page-pro' ), human_time_diff( (int) $time ) );
		}
		return '<span title="' . esc_attr( $text ) . '">' . esc_html( $ago ) . '</span>';
	}

	/**
	 * Session rows for one user.
	 *
	 * @param int  $user_id User ID.
	 * @param bool $admin   Admin screen (more columns).
	 */
	private static function session_table( $user_id, $admin = false ) {
		$sessions = self::sessions( $user_id );
		$mine     = get_current_user_id() === (int) $user_id ? self::current_verifier() : '';
		uasort(
			$sessions,
			static function ( $a, $b ) {
				return ( isset( $b['login'] ) ? (int) $b['login'] : 0 ) - ( isset( $a['login'] ) ? (int) $a['login'] : 0 );
			}
		);
		?>
		<table class="widefat striped slpp-sessions">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Device', 'sarala-login-page-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'IP address', 'sarala-login-page-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Location', 'sarala-login-page-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Logged in', 'sarala-login-page-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Last seen', 'sarala-login-page-pro' ); ?></th>
					<?php if ( $admin ) : ?>
						<th scope="col"><?php esc_html_e( 'Expires', 'sarala-login-page-pro' ); ?></th>
					<?php endif; ?>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'sarala-login-page-pro' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $sessions as $verifier => $session ) : ?>
					<tr>
						<td>
							<?php echo esc_html( SLPP_Security::device( isset( $session['ua'] ) ? (string) $session['ua'] : '' ) ); ?>
							<?php if ( $verifier === $mine ) : ?>
								<strong>(<?php esc_html_e( 'this device', 'sarala-login-page-pro' ); ?>)</strong>
							<?php endif; ?>
						</td>
						<td><code><?php echo esc_html( isset( $session['ip'] ) ? $session['ip'] : '' ); ?></code></td>
						<td><?php echo esc_html( SLPP_Security::country_name( isset( $session['slpp_country'] ) ? (string) $session['slpp_country'] : '' ) ); ?></td>
						<td><?php echo wp_kses_post( self::when( isset( $session['login'] ) ? (int) $session['login'] : 0 ) ); ?></td>
						<td><?php echo wp_kses_post( self::when( isset( $session['last_seen'] ) ? (int) $session['last_seen'] : 0 ) ); ?></td>
						<?php if ( $admin ) : ?>
							<td><?php echo wp_kses_post( self::when( (int) $session['expiration'] ) ); ?></td>
						<?php endif; ?>
						<td>
							<?php if ( $verifier !== $mine ) : ?>
								<a class="button button-small" href="<?php echo esc_url( self::action_url( 'one', $user_id, $verifier ) ); ?>"><?php esc_html_e( 'Log out', 'sarala-login-page-pro' ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * The "Active sessions" screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$rows = array();
		foreach ( self::users_with_sessions() as $user ) {
			$count = count( self::sessions( $user->ID ) );
			if ( $count && self::can_manage( $user->ID ) ) {
				$rows[] = array( $user, $count );
			}
		}
		$total = array_sum( wp_list_pluck( $rows, 1 ) );
		?>
		<div class="wrap saralopa-admin">
			<h1><?php esc_html_e( 'Active sessions', 'sarala-login-page-pro' ); ?></h1>
			<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
			<?php if ( ! empty( $_GET['slpp_sessions_done'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Done. Those devices are logged out.', 'sarala-login-page-pro' ); ?></p></div>
			<?php endif; ?>
			<?php if ( SLPP_Security::disabled() ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'SLPP_DISABLE_SECURITY is set: session limits are off, but you can still see and end sessions here.', 'sarala-login-page-pro' ); ?></p></div>
			<?php endif; ?>
			<p class="description">
				<?php
				printf(
					/* translators: 1: number of users, 2: number of sessions. */
					esc_html__( '%1$d users logged in, %2$d sessions in all. "Last seen" is updated at most every 5 minutes.', 'sarala-login-page-pro' ),
					count( $rows ),
					(int) $total
				);
				?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . SLPP_Security::PAGE . '#slpp-sessions' ) ); ?>"><?php esc_html_e( 'Session limits', 'sarala-login-page-pro' ); ?></a>
			</p>
			<p>
				<a class="button" href="<?php echo esc_url( self::action_url( 'everyone' ) ); ?>" onclick="return confirm( this.dataset.confirm );" data-confirm="<?php esc_attr_e( 'Log out everyone except you?', 'sarala-login-page-pro' ); ?>"><?php esc_html_e( 'Log out everyone except me', 'sarala-login-page-pro' ); ?></a>
			</p>
			<?php foreach ( $rows as $row ) : ?>
				<?php list( $user, $count ) = $row; ?>
				<div class="saralopa-card slpp-session-user">
					<h2 class="slpp-user-card">
						<?php echo get_avatar( $user->ID, 32 ); ?>
						<a href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>"><?php echo esc_html( $user->display_name ); ?></a>
						<span class="description">
							<?php
							$names = array();
							foreach ( (array) $user->roles as $role ) {
								$names[] = isset( wp_roles()->role_names[ $role ] ) ? translate_user_role( wp_roles()->role_names[ $role ] ) : $role;
							}
							echo esc_html( implode( ', ', $names ) . ' · ' . sprintf( /* translators: %d: number of sessions. */ _n( '%d session', '%d sessions', $count, 'sarala-login-page-pro' ), $count ) );
							?>
						</span>
						<a class="button button-small" href="<?php echo esc_url( self::action_url( 'user', $user->ID ) ); ?>"><?php echo esc_html( get_current_user_id() === $user->ID ? __( 'Log out my other devices', 'sarala-login-page-pro' ) : __( 'Log out all sessions', 'sarala-login-page-pro' ) ); ?></a>
					</h2>
					<?php self::session_table( $user->ID, true ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Sessions on the profile screen.
	 *
	 * @param WP_User $user User.
	 */
	public static function profile_section( $user ) {
		if ( ! self::can_manage( $user->ID ) || ! self::sessions( $user->ID ) ) {
			return;
		}
		$own = get_current_user_id() === $user->ID;
		?>
		<h2 id="slpp-sessions"><?php echo esc_html( $own ? __( 'Your sessions', 'sarala-login-page-pro' ) : __( 'Sessions', 'sarala-login-page-pro' ) ); ?></h2>
		<p class="description"><?php esc_html_e( 'Devices where this account is logged in now.', 'sarala-login-page-pro' ); ?></p>
		<?php self::session_table( $user->ID ); ?>
		<p><a class="button" href="<?php echo esc_url( self::action_url( $own ? 'others' : 'user', $user->ID ) ); ?>"><?php echo esc_html( $own ? __( 'Log out other devices', 'sarala-login-page-pro' ) : __( 'Log out all sessions', 'sarala-login-page-pro' ) ); ?></a></p>
		<?php
	}

	/**
	 * Sessions on WooCommerce My Account.
	 */
	public static function account_section() {
		$user_id  = get_current_user_id();
		$sessions = $user_id ? self::sessions( $user_id ) : array();
		if ( ! $sessions ) {
			return;
		}
		$mine = self::current_verifier();
		?>
		<h3><?php esc_html_e( 'Where you are logged in', 'sarala-login-page-pro' ); ?></h3>
		<ul class="slpp-account-sessions">
			<?php foreach ( $sessions as $verifier => $session ) : ?>
				<li>
					<?php
					echo esc_html(
						SLPP_Security::device( isset( $session['ua'] ) ? (string) $session['ua'] : '' ) . ' · ' .
						( isset( $session['ip'] ) ? $session['ip'] : '' ) . ' · ' .
						wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), isset( $session['login'] ) ? (int) $session['login'] : time() )
					);
					if ( $verifier === $mine ) {
						echo ' <strong>(' . esc_html__( 'this device', 'sarala-login-page-pro' ) . ')</strong>';
					}
					?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( count( $sessions ) > 1 ) : ?>
			<p><a class="button" href="<?php echo esc_url( self::action_url( 'others', $user_id ) ); ?>"><?php esc_html_e( 'Log out other devices', 'sarala-login-page-pro' ); ?></a></p>
		<?php endif; ?>
		<?php
	}
}
