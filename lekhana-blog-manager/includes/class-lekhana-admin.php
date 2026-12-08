<?php
/**
 * Admin shell: the "Lekhana" menu, a shared page header, shared admin styles and the Settings screen.
 *
 * Modules and add-ons add screens with Lekhana_Admin::add_page(), called from a callback on the
 * "lekhana_admin_pages" action (it runs inside admin_menu, so translations are ready)
 * and settings sections with the "lekhana_settings_sections" action.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class Lekhana_Admin {

	const SLUG = 'lekhana';

	/**
	 * Screens to add: slug => args.
	 *
	 * @var array
	 */
	private static $pages = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LEKHANA_FILE ), array( __CLASS__, 'links' ) );
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
	}

	/**
	 * This module's screens.
	 */
	public static function pages() {
		self::add_page( 'lekhana-settings', __( 'Settings', 'lekhana-blog-manager' ), __( 'Settings', 'lekhana-blog-manager' ), 'manage_options', array( __CLASS__, 'settings_page' ), 90 );
	}

	/**
	 * Capability to manage posts in Lekhana.
	 *
	 * @return string
	 */
	public static function cap() {
		return (string) apply_filters( 'lekhana_capability', 'edit_others_posts' );
	}

	/**
	 * Register a screen under the Lekhana menu.
	 *
	 * Positions used: 0 Dashboard, 10 Posts manager, 20 Calendar (Pro), 22 Board (Pro), 30 Layouts,
	 * 32 Layout builder (Pro), 34 Change layouts, 40 Health, 42 Insights (Pro), 50 Comments (Discussion Pro),
	 * 60 Post types, 70 Move posts, 80 Activity, 90 Settings, 95 License pages, 99 Pro.
	 *
	 * @param string   $slug       Page slug (start it with "lekhana").
	 * @param string   $title      Browser title.
	 * @param string   $menu_title Menu label.
	 * @param string   $cap        Capability ('' = Lekhana_Admin::cap()).
	 * @param callable $callback   Prints the screen.
	 * @param int      $position   Order in the menu.
	 */
	public static function add_page( $slug, $title, $menu_title, $cap, $callback, $position = 50 ) {
		self::$pages[ $slug ] = array(
			'title'      => $title,
			'menu_title' => $menu_title,
			'cap'        => '' === $cap ? self::cap() : $cap,
			'callback'   => $callback,
			'position'   => (int) $position,
		);
	}

	/**
	 * Screen hook suffixes, filled in admin_menu: slug => hook.
	 *
	 * @var array
	 */
	public static $hooks = array();

	/**
	 * Menu.
	 */
	public static function menu() {
		/**
		 * Add Lekhana screens here with Lekhana_Admin::add_page().
		 */
		do_action( 'lekhana_admin_pages' );
		$pages = self::$pages;
		uasort(
			$pages,
			static function ( $a, $b ) {
				return $a['position'] <=> $b['position'];
			}
		);
		$first = isset( $pages[ self::SLUG ] ) ? $pages[ self::SLUG ] : null;
		add_menu_page(
			__( 'Lekhana Blog Manager', 'lekhana-blog-manager' ),
			__( 'Lekhana Blog', 'lekhana-blog-manager' ),
			self::cap(),
			self::SLUG,
			$first ? $first['callback'] : '__return_null',
			'dashicons-welcome-write-blog',
			24
		);
		foreach ( $pages as $slug => $p ) {
			self::$hooks[ $slug ] = add_submenu_page( self::SLUG, $p['title'], $p['menu_title'], $p['cap'], $slug, $p['callback'] );
		}
	}

	/**
	 * Is this a Lekhana screen (or one of the given slugs)?
	 *
	 * @param string|string[] $slugs Optional slugs.
	 * @return bool
	 */
	public static function is_screen( $slugs = array() ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which screen this is.
		if ( $slugs ) {
			return in_array( $page, (array) $slugs, true );
		}
		return 0 === strpos( $page, 'lekhana' );
	}

	/**
	 * Shared admin styles on every Lekhana screen (and screens of add-ons that start with "lekhana").
	 */
	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_style( 'lekhana-admin', LEKHANA_URL . 'assets/css/admin.css', array(), lekhana_asset_version( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'lekhana-admin', LEKHANA_URL . 'assets/js/admin.js', array(), lekhana_asset_version( 'assets/js/admin.js' ), true );
		wp_localize_script(
			'lekhana-admin',
			'lekhanaAdmin',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'rest'  => esc_url_raw( rest_url( 'lekhana/v1/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/**
	 * Links on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Dashboard', 'lekhana-blog-manager' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=lekhana-settings' ) ) . '">' . esc_html__( 'Settings', 'lekhana-blog-manager' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Shared screen header. Print it first inside <div class="wrap lekhana-wrap">.
	 *
	 * @param string $title    Screen title.
	 * @param string $subtitle One line under it.
	 * @param string $actions  Buttons on the right (escaped HTML).
	 */
	public static function header( $title, $subtitle = '', $actions = '' ) {
		echo '<div class="lekhana-head"><div class="lekhana-head__text"><h1 class="lekhana-head__title"><span class="lekhana-logo" aria-hidden="true">M</span>' . esc_html( $title ) . '</h1>';
		if ( '' !== $subtitle ) {
			echo '<p class="lekhana-head__sub">' . esc_html( $subtitle ) . '</p>';
		}
		echo '</div>';
		if ( '' !== $actions ) {
			echo '<div class="lekhana-head__actions">' . $actions . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the caller.
		}
		echo '</div><hr class="wp-header-end" />';
		$msg = isset( $_GET['lekhana_msg'] ) ? sanitize_key( wp_unslash( $_GET['lekhana_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message.
		if ( '' !== $msg ) {
			$texts = (array) apply_filters(
				'lekhana_messages',
				array(
					'saved'   => __( 'Saved.', 'lekhana-blog-manager' ),
					'done'    => __( 'Done.', 'lekhana-blog-manager' ),
					'deleted' => __( 'Deleted.', 'lekhana-blog-manager' ),
					'error'   => __( 'Something went wrong. Please try again.', 'lekhana-blog-manager' ),
				)
			);
			if ( isset( $texts[ $msg ] ) ) {
				printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', 'error' === $msg ? 'error' : 'success', esc_html( $texts[ $msg ] ) );
			}
		}
	}

	/**
	 * Settings screen.
	 */
	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s     = Lekhana_Settings::all();
		$types = get_post_types( array( 'show_ui' => true ), 'objects' );
		unset( $types['attachment'], $types['wp_block'], $types['wp_navigation'], $types['wp_template'], $types['wp_template_part'], $types['wp_global_styles'], $types['wp_font_family'], $types['wp_font_face'] );
		?>
		<div class="wrap lekhana-wrap">
			<?php self::header( __( 'Settings', 'lekhana-blog-manager' ), __( 'What Lekhana manages and how it checks your articles.', 'lekhana-blog-manager' ) ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lekhana-settings">
				<?php wp_nonce_field( 'lekhana_settings' ); ?>
				<input type="hidden" name="action" value="lekhana_settings" />
				<div class="lekhana-card">
					<h2><?php esc_html_e( 'Content', 'lekhana-blog-manager' ); ?></h2>
					<div class="lekhana-field">
						<span class="lekhana-label"><?php esc_html_e( 'Post types', 'lekhana-blog-manager' ); ?></span>
						<div class="lekhana-checks">
							<?php foreach ( $types as $type ) : ?>
								<label><input type="checkbox" name="lekhana[post_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $s['post_types'], true ) ); ?> /> <?php echo esc_html( $type->labels->name ); ?></label>
							<?php endforeach; ?>
						</div>
						<p class="lekhana-help"><?php esc_html_e( 'The posts manager, layouts and health checks cover these.', 'lekhana-blog-manager' ); ?></p>
					</div>
				</div>
				<div class="lekhana-card">
					<h2><?php esc_html_e( 'Health and freshness', 'lekhana-blog-manager' ); ?></h2>
					<div class="lekhana-field">
						<label class="lekhana-label" for="lekhana-stale"><?php esc_html_e( 'An article needs a review after', 'lekhana-blog-manager' ); ?></label>
						<div><input id="lekhana-stale" type="number" min="30" name="lekhana[stale_days]" value="<?php echo esc_attr( $s['stale_days'] ); ?>" class="small-text" /> <?php esc_html_e( 'days without changes or a fact-check', 'lekhana-blog-manager' ); ?></div>
					</div>
					<div class="lekhana-field">
						<label class="lekhana-label" for="lekhana-words"><?php esc_html_e( 'A complete article has at least', 'lekhana-blog-manager' ); ?></label>
						<div><input id="lekhana-words" type="number" min="50" name="lekhana[min_words]" value="<?php echo esc_attr( $s['min_words'] ); ?>" class="small-text" /> <?php esc_html_e( 'words', 'lekhana-blog-manager' ); ?></div>
					</div>
					<div class="lekhana-field">
						<label class="lekhana-label" for="lekhana-years"><?php esc_html_e( 'Years mentioned in the text are outdated after', 'lekhana-blog-manager' ); ?></label>
						<div><input id="lekhana-years" type="number" min="1" name="lekhana[outdated_years]" value="<?php echo esc_attr( $s['outdated_years'] ); ?>" class="small-text" /> <?php esc_html_e( 'years (for example "best tools in 2022")', 'lekhana-blog-manager' ); ?></div>
					</div>
					<div class="lekhana-field">
						<span class="lekhana-label"><?php esc_html_e( 'Links', 'lekhana-blog-manager' ); ?></span>
						<label><input type="checkbox" name="lekhana[check_links]" value="1" <?php checked( ! empty( $s['check_links'] ) ); ?> /> <?php esc_html_e( 'Check the links in articles for broken ones, a few at a time in the background', 'lekhana-blog-manager' ); ?></label>
					</div>
				</div>
				<?php
				/**
				 * More settings sections (each a <div class="lekhana-card">). Fields are named lekhana[...].
				 *
				 * @param array $s Current settings.
				 */
				do_action( 'lekhana_settings_sections', $s );
				?>
				<div class="lekhana-card">
					<h2><?php esc_html_e( 'Activity log and data', 'lekhana-blog-manager' ); ?></h2>
					<div class="lekhana-field">
						<label class="lekhana-label" for="lekhana-log"><?php esc_html_e( 'Keep the activity log for', 'lekhana-blog-manager' ); ?></label>
						<div><input id="lekhana-log" type="number" min="7" name="lekhana[log_days]" value="<?php echo esc_attr( $s['log_days'] ); ?>" class="small-text" /> <?php esc_html_e( 'days', 'lekhana-blog-manager' ); ?></div>
					</div>
					<div class="lekhana-field">
						<span class="lekhana-label"><?php esc_html_e( 'When Lekhana is deleted', 'lekhana-blog-manager' ); ?></span>
						<label><input type="checkbox" name="lekhana[delete_data]" value="1" <?php checked( ! empty( $s['delete_data'] ) ); ?> /> <?php esc_html_e( 'Also delete its settings, layouts, scores, activity log and custom post types (your posts stay)', 'lekhana-blog-manager' ); ?></label>
					</div>
				</div>
				<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save settings', 'lekhana-blog-manager' ); ?></button></p>
			</form>
		</div>
		<?php
	}
}
