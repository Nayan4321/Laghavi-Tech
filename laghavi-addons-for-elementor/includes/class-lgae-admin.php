<?php
/**
 * Admin screens: turn widgets and extensions on or off, and import templates.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class LGAE_Admin {

	const SLUG = 'lgae';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_lgae_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LGAE_FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_menu_page( __( 'Laghavi Addons', 'laghavi-addons-for-elementor' ), __( 'Laghavi Addons', 'laghavi-addons-for-elementor' ), 'manage_options', self::SLUG, array( __CLASS__, 'widgets_page' ), 'dashicons-screenoptions', 58.6 );
		add_submenu_page( self::SLUG, __( 'Widgets and extensions', 'laghavi-addons-for-elementor' ), __( 'Widgets', 'laghavi-addons-for-elementor' ), 'manage_options', self::SLUG, array( __CLASS__, 'widgets_page' ) );
		add_submenu_page( self::SLUG, __( 'Templates', 'laghavi-addons-for-elementor' ), __( 'Templates', 'laghavi-addons-for-elementor' ), 'edit_posts', 'lgae-templates', array( __CLASS__, 'templates_page' ) );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Widgets', 'laghavi-addons-for-elementor' ) . '</a>' );
		return $links;
	}

	/**
	 * Styles for our screens.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'lgae-admin', LGAE_URL . 'assets/css/admin.css', array(), LGAE_VERSION );
		wp_enqueue_script( 'lgae-admin', LGAE_URL . 'assets/js/admin.js', array(), LGAE_VERSION, true );
	}

	/**
	 * Page header.
	 *
	 * @param string $title Title.
	 */
	private static function header( $title ) {
		echo '<div class="wrap lgae-wrap"><h1>' . esc_html( $title ) . '</h1>';
		if ( ! did_action( 'elementor/loaded' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Elementor is not active. Install and activate the free Elementor plugin to use these widgets.', 'laghavi-addons-for-elementor' ) . '</p></div>';
		}
	}

	/**
	 * Widgets and extensions.
	 */
	public static function widgets_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		self::header( __( 'Laghavi Addons for Elementor', 'laghavi-addons-for-elementor' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag.
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'laghavi-addons-for-elementor' ) . '</p></div>';
		}
		$widgets = LGAE_Registry::widgets();
		$groups  = LGAE_Registry::groups();
		?>
		<p class="lgae-intro"><?php esc_html_e( 'Turn off what you do not use: switched-off widgets load no code at all. Widgets that need another plugin show which one.', 'laghavi-addons-for-elementor' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lgae_save' ); ?>
			<input type="hidden" name="action" value="lgae_save" />
			<p class="lgae-bulk">
				<button type="button" class="button" data-lgae-all="1"><?php esc_html_e( 'Turn all on', 'laghavi-addons-for-elementor' ); ?></button>
				<button type="button" class="button" data-lgae-all="0"><?php esc_html_e( 'Turn all off', 'laghavi-addons-for-elementor' ); ?></button>
				<input type="search" class="lgae-filter" placeholder="<?php esc_attr_e( 'Find a widget', 'laghavi-addons-for-elementor' ); ?>" aria-label="<?php esc_attr_e( 'Find a widget', 'laghavi-addons-for-elementor' ); ?>" />
			</p>
			<?php
			foreach ( $groups as $g => $label ) :
				$in = array_filter(
					$widgets,
					function ( $w ) use ( $g ) {
						return isset( $w['group'] ) && $w['group'] === $g;
					}
				);
				if ( ! $in ) {
					continue;
				}
				?>
				<h2><?php echo esc_html( $label ); ?> <span class="lgae-count"><?php echo esc_html( number_format_i18n( count( $in ) ) ); ?></span></h2>
				<div class="lgae-grid">
					<?php
					foreach ( $in as $key => $w ) :
						$req = isset( $w['requires'] ) ? $w['requires'] : '';
						$ok  = LGAE_Registry::available( $req );
						?>
						<label class="lgae-item<?php echo $ok ? '' : ' is-missing'; ?>" data-name="<?php echo esc_attr( strtolower( $w['title'] ) ); ?>">
							<input type="checkbox" name="lgae_widgets[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( LGAE_Settings::widget_on( $key ) ); ?> />
							<span class="lgae-item__title"><?php echo esc_html( $w['title'] ); ?><?php echo empty( $w['pro'] ) ? '' : ' <span class="lgae-pro">' . esc_html__( 'Pro', 'laghavi-addons-for-elementor' ) . '</span>'; ?></span>
							<?php if ( ! $ok ) : ?>
								<span class="lgae-item__note">
									<?php
									/* translators: %s: plugin name. */
									echo esc_html( sprintf( __( 'Needs %s', 'laghavi-addons-for-elementor' ), LGAE_Registry::requirement_label( $req ) ) );
									?>
								</span>
							<?php endif; ?>
						</label>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>

			<?php $ext = LGAE_Registry::extensions(); ?>
			<?php if ( $ext ) : ?>
				<h2><?php esc_html_e( 'Extensions', 'laghavi-addons-for-elementor' ); ?> <span class="lgae-count"><?php echo esc_html( number_format_i18n( count( $ext ) ) ); ?></span></h2>
				<p class="description"><?php esc_html_e( 'Extensions add options to every Elementor section, container or widget (look in their Advanced tab).', 'laghavi-addons-for-elementor' ); ?></p>
				<div class="lgae-grid">
					<?php foreach ( $ext as $key => $e ) : ?>
						<label class="lgae-item" data-name="<?php echo esc_attr( strtolower( $e['title'] ) ); ?>">
							<input type="checkbox" name="lgae_extensions[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( LGAE_Settings::extension_on( $key ) ); ?> <?php disabled( ! empty( $e['always'] ) ); ?> />
							<span class="lgae-item__title"><?php echo esc_html( $e['title'] ); ?><?php echo empty( $e['pro'] ) ? '' : ' <span class="lgae-pro">' . esc_html__( 'Pro', 'laghavi-addons-for-elementor' ) . '</span>'; ?></span>
							<?php if ( ! empty( $e['description'] ) ) : ?>
								<span class="lgae-item__note"><?php echo esc_html( $e['description'] ); ?></span>
							<?php endif; ?>
						</label>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php submit_button(); ?>
		</form>
		</div>
		<?php
	}

	/**
	 * Save toggles.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'laghavi-addons-for-elementor' ) );
		}
		check_admin_referer( 'lgae_save' );
		$w = isset( $_POST['lgae_widgets'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['lgae_widgets'] ) ) : array();
		$e = isset( $_POST['lgae_extensions'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['lgae_extensions'] ) ) : array();
		LGAE_Settings::save( $w, $e );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&saved=1' ) );
		exit;
	}

	/**
	 * Templates.
	 */
	public static function templates_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		self::header( __( 'Templates', 'laghavi-addons-for-elementor' ) );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice flags.
		if ( isset( $_GET['lgae_imported'] ) ) {
			$id = absint( $_GET['lgae_imported'] );
			echo '<div class="notice notice-success is-dismissible"><p>';
			echo esc_html__( 'Imported. In Elementor, open the folder icon (Add Template) › My Templates and insert it, or edit it now:', 'laghavi-addons-for-elementor' ) . ' ';
			echo '<a href="' . esc_url( add_query_arg( array( 'post' => $id, 'action' => 'elementor' ), admin_url( 'post.php' ) ) ) . '">' . esc_html__( 'Edit with Elementor', 'laghavi-addons-for-elementor' ) . '</a>';
			echo '</p></div>';
		} elseif ( isset( $_GET['lgae_error'] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The template could not be imported. Is Elementor active?', 'laghavi-addons-for-elementor' ) . '</p></div>';
		}
		// phpcs:enable
		$all = LGAE_Templates::all();
		$cat = array_unique( wp_list_pluck( $all, 'category' ) );
		sort( $cat );
		?>
		<p class="lgae-intro"><?php esc_html_e( 'Ready-made sections. Import one, then insert it on any page from Elementor › My Templates, and change the text, photos and colours.', 'laghavi-addons-for-elementor' ); ?></p>
		<p class="lgae-cats">
			<button type="button" class="button is-active" data-lgae-cat=""><?php esc_html_e( 'All', 'laghavi-addons-for-elementor' ); ?></button>
			<?php foreach ( $cat as $c ) : ?>
				<button type="button" class="button" data-lgae-cat="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $c ); ?></button>
			<?php endforeach; ?>
		</p>
		<div class="lgae-templates">
			<?php foreach ( $all as $slug => $t ) : ?>
				<div class="lgae-tpl" data-cat="<?php echo esc_attr( $t['category'] ); ?>">
					<div class="lgae-tpl__thumb">
						<?php if ( $t['thumb'] ) : ?>
							<img src="<?php echo esc_url( $t['thumb'] ); ?>" alt="" loading="lazy" />
						<?php else : ?>
							<span><?php echo esc_html( $t['title'] ); ?></span>
						<?php endif; ?>
					</div>
					<div class="lgae-tpl__foot">
						<strong><?php echo esc_html( $t['title'] ); ?><?php echo empty( $t['pro'] ) ? '' : ' <span class="lgae-pro">' . esc_html__( 'Pro', 'laghavi-addons-for-elementor' ) . '</span>'; ?></strong>
						<span class="description"><?php echo esc_html( $t['category'] ); ?></span>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'lgae_import' ); ?>
							<input type="hidden" name="action" value="lgae_import" />
							<input type="hidden" name="template" value="<?php echo esc_attr( $slug ); ?>" />
							<button class="button button-primary"><?php esc_html_e( 'Import', 'laghavi-addons-for-elementor' ); ?></button>
						</form>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		</div>
		<?php
	}
}
