<?php
/**
 * "Manohara Pro" screen: what Manohara Menu Design Pro adds, with links to laghavi.site.
 * Hidden once Pro is installed.
 *
 * @package ManoharaMenuDesign
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pro introduction.
 */
class Manohara_Upgrade {

	const PAGE = 'manohara-pro';
	const URL  = 'https://laghavi.site/manohara-menu-design/';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		if ( self::has_pro() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MANOHARA_FILE ), array( __CLASS__, 'action_link' ), 20 );
	}

	/**
	 * Is Manohara Menu Design Pro installed and active?
	 *
	 * @return bool
	 */
	public static function has_pro() {
		return defined( 'MNHP_VERSION' );
	}

	/**
	 * Address of the Pro page on laghavi.site, tagged so the visit shows where it came from.
	 *
	 * @param string $place Where the link is (page, plans, plugins…).
	 * @param string $hash  Part of the page to open.
	 * @return string
	 */
	public static function url( $place = 'page', $hash = '' ) {
		$url = add_query_arg(
			array(
				'utm_source'   => 'manohara-free',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'upgrade',
				'utm_content'  => sanitize_key( $place ),
			),
			self::URL
		);
		return $url . ( '' !== $hash ? '#' . $hash : '' );
	}

	/**
	 * Menu item under Appearance, after Manohara Menu.
	 */
	public static function menu() {
		add_theme_page(
			__( 'Manohara Pro', 'manohara-menu-design' ),
			'<span style="color:#f59e0b;font-weight:600">' . esc_html__( 'Manohara Pro', 'manohara-menu-design' ) . '</span>',
			Manohara_Admin::cap(),
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Style of the screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( 'appearance_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'manohara-upgrade', MANOHARA_URL . 'assets/css/upgrade.css', array(), manohara_asset_version( 'assets/css/upgrade.css' ) );
	}

	/**
	 * "Get Pro" on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_link( $links ) {
		$links[] = '<a href="' . esc_url( self::url( 'plugins' ) ) . '" target="_blank" rel="noopener" style="color:#16a34a;font-weight:600">' . esc_html__( 'Get Pro', 'manohara-menu-design' ) . '</a>';
		return $links;
	}

	/**
	 * Pro features.
	 *
	 * @return array[]
	 */
	private static function features() {
		return array(
			array(
				'icon'  => 'dashicons-screenoptions',
				'title' => __( 'Mega menus', 'manohara-menu-design' ),
				'text'  => __( 'Build a mega menu like a page with the block editor or Elementor, from 10 starting designs, and open it under any item of your theme\'s own menu.', 'manohara-menu-design' ),
			),
			array(
				'icon'  => 'dashicons-art',
				'title' => __( 'Ready animated mega menus', 'manohara-menu-design' ),
				'text'  => __( 'Ten finished designs with their animation set up. Change the names, links, icons and pictures in a simple form, with a live preview.', 'manohara-menu-design' ),
			),
			array(
				'icon'  => 'dashicons-align-wide',
				'title' => __( 'Header & footer sets', 'manohara-menu-design' ),
				'text'  => __( 'Replace your theme\'s header and footer with one of nine designed sets, with your colours, fonts, logo, buttons, search and cart.', 'manohara-menu-design' ),
			),
			array(
				'icon'  => 'dashicons-star-filled',
				'title' => __( 'Icons, images and badges', 'manohara-menu-design' ),
				'text'  => __( '57 line icons, Dashicons, Font Awesome or your own image on any menu item, with a description and a "New" or "-20%" badge.', 'manohara-menu-design' ),
			),
			array(
				'icon'  => 'dashicons-sticky',
				'title' => __( 'Sticky header', 'manohara-menu-design' ),
				'text'  => __( 'Stays at the top, gets smaller, or hides going down and comes back going up. Eight animated menu buttons and a logo per device.', 'manohara-menu-design' ),
			),
			array(
				'icon'  => 'dashicons-smartphone',
				'title' => __( 'Phones and tablets', 'manohara-menu-design' ),
				'text'  => __( 'Mega menus open inside the phone menu, swipe to close, tap to open sub-menus, and hide items or page parts per device.', 'manohara-menu-design' ),
			),
			array(
				'icon'  => 'dashicons-cart',
				'title' => __( 'WooCommerce', 'manohara-menu-design' ),
				'text'  => __( 'Cart button with its live count, My account button, and WooCommerce product and category blocks inside mega menus.', 'manohara-menu-design' ),
			),
			array(
				'icon'  => 'dashicons-sos',
				'title' => __( 'Updates and support', 'manohara-menu-design' ),
				'text'  => __( 'Automatic updates and email support from the people who make Manohara.', 'manohara-menu-design' ),
			),
		);
	}

	/**
	 * Free vs Pro rows: label, free, pro.
	 *
	 * @return array[]
	 */
	private static function rows() {
		$yes = '&#10003;';
		return array(
			array( __( 'Menu designs for desktop, tablet and mobile', 'manohara-menu-design' ), $yes, $yes ),
			array( __( 'A different menu on each device', 'manohara-menu-design' ), $yes, $yes ),
			array( __( 'Your colours and fonts, live preview', 'manohara-menu-design' ), $yes, $yes ),
			array( __( 'Elementor widget, block and shortcode', 'manohara-menu-design' ), $yes, $yes ),
			array( __( 'Multilingual and right-to-left', 'manohara-menu-design' ), $yes, $yes ),
			array( __( 'Mega menus (built or ready with animation)', 'manohara-menu-design' ), '', $yes ),
			array( __( 'Header & footer sets', 'manohara-menu-design' ), '', $yes ),
			array( __( 'Icons, images, badges and descriptions on items', 'manohara-menu-design' ), '', $yes ),
			array( __( 'Sticky header and animated menu buttons', 'manohara-menu-design' ), '', $yes ),
			array( __( 'WooCommerce cart and account buttons', 'manohara-menu-design' ), '', $yes ),
			array( __( 'Email support and automatic updates', 'manohara-menu-design' ), '', $yes ),
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( Manohara_Admin::cap() ) ) {
			return;
		}
		$plans = array(
			array( __( 'Single site', 'manohara-menu-design' ), __( '1 website', 'manohara-menu-design' ), '$49', false ),
			array( __( '5 sites', 'manohara-menu-design' ), __( 'Businesses with a few websites', 'manohara-menu-design' ), '$99', true ),
			array( __( 'Unlimited sites', 'manohara-menu-design' ), __( 'Agencies and freelancers', 'manohara-menu-design' ), '$199', false ),
		);
		?>
		<div class="wrap manohara-pro">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Manohara Pro', 'manohara-menu-design' ); ?></h1>
			<hr class="wp-header-end" />
			<div class="manohara-pro__hero">
				<span class="manohara-pro__pill"><?php esc_html_e( 'Manohara Menu Design Pro', 'manohara-menu-design' ); ?></span>
				<h2 class="manohara-pro__title"><?php esc_html_e( 'Mega menus and a header that sells', 'manohara-menu-design' ); ?></h2>
				<p><?php esc_html_e( 'The free plugin gives every device a beautiful menu. Pro adds animated mega menus, complete header and footer designs, icons and badges, a sticky header and WooCommerce buttons, on top of your theme.', 'manohara-menu-design' ); ?></p>
				<p class="manohara-pro__ctas">
					<a class="button button-primary button-hero" href="<?php echo esc_url( self::url( 'hero', 'pricing' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro plans', 'manohara-menu-design' ); ?></a>
					<a class="button button-hero" href="<?php echo esc_url( self::url( 'hero' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the demos', 'manohara-menu-design' ); ?></a>
				</p>
			</div>

			<div class="manohara-pro__features">
				<?php foreach ( self::features() as $f ) : ?>
					<div class="manohara-pro__feature">
						<span class="dashicons <?php echo esc_attr( $f['icon'] ); ?>" aria-hidden="true"></span>
						<h2><?php echo esc_html( $f['title'] ); ?></h2>
						<p><?php echo esc_html( $f['text'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="manohara-pro__card">
				<h2><?php esc_html_e( 'Free and Pro', 'manohara-menu-design' ); ?></h2>
				<table class="widefat striped manohara-pro__table">
					<thead><tr><th></th><th><?php esc_html_e( 'Free', 'manohara-menu-design' ); ?></th><th><?php esc_html_e( 'Pro', 'manohara-menu-design' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( self::rows() as $r ) : ?>
							<tr>
								<td><?php echo esc_html( $r[0] ); ?></td>
								<td class="manohara-pro__mark"><?php echo '' !== $r[1] ? wp_kses_post( $r[1] ) : '&ndash;'; ?></td>
								<td class="manohara-pro__mark manohara-pro__mark--pro"><?php echo wp_kses_post( $r[2] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<h2 class="manohara-pro__h"><?php esc_html_e( 'Choose your plan', 'manohara-menu-design' ); ?></h2>
			<div class="manohara-pro__plans">
				<?php foreach ( $plans as $p ) : ?>
					<div class="manohara-pro__plan<?php echo $p[3] ? ' manohara-pro__plan--pop' : ''; ?>">
						<?php if ( $p[3] ) : ?>
							<span class="manohara-pro__tag"><?php esc_html_e( 'Most popular', 'manohara-menu-design' ); ?></span>
						<?php endif; ?>
						<h3><?php echo esc_html( $p[0] ); ?></h3>
						<div class="manohara-pro__muted"><?php echo esc_html( $p[1] ); ?></div>
						<div class="manohara-pro__price"><?php echo esc_html( $p[2] ); ?><span> / <?php esc_html_e( 'year', 'manohara-menu-design' ); ?></span></div>
						<a class="button <?php echo $p[3] ? 'button-primary' : ''; ?>" href="<?php echo esc_url( self::url( 'plan-' . sanitize_title( $p[0] ), 'pricing' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'manohara-menu-design' ); ?></a>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="manohara-pro__muted manohara-pro__fine"><?php esc_html_e( 'Prices in US dollars, billed yearly. Pro is an add-on: it needs this free plugin. If you don\'t renew, Pro keeps working; only updates and support stop.', 'manohara-menu-design' ); ?></p>
		</div>
		<?php
	}
}
