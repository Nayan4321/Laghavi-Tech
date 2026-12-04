<?php
/**
 * "Upgrade to Pro" screen: what Vacanam Language Switcher Pro adds, with links to laghavi.site.
 * Hidden once Pro is installed.
 *
 * @package Vacanam
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pro introduction.
 */
class Vacanam_Upgrade {

	const PAGE = 'vacanam-pro';
	const URL  = 'https://laghavi.site/vacanam-language-switcher/';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		if ( self::has_pro() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 100 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( VACANAM_FILE ), array( __CLASS__, 'action_link' ), 20 );
	}

	/**
	 * Is Vacanam Pro installed and active?
	 *
	 * @return bool
	 */
	public static function has_pro() {
		return defined( 'VACANAMPRO_VERSION' );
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
				'utm_source'   => 'vacanam-free',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'upgrade',
				'utm_content'  => sanitize_key( $place ),
			),
			self::URL
		);
		return $url . ( '' !== $hash ? '#' . $hash : '' );
	}

	/**
	 * Menu item under Languages.
	 */
	public static function menu() {
		add_submenu_page(
			Vacanam_Admin::SLUG,
			__( 'Vacanam Pro', 'vacanam-language-switcher' ),
			'<span style="color:#f59e0b;font-weight:600">' . esc_html__( 'Upgrade to Pro', 'vacanam-language-switcher' ) . '</span>',
			Vacanam_Admin::cap(),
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
		if ( false === strpos( (string) $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'vacanam-upgrade', VACANAM_URL . 'assets/css/upgrade.css', array(), vacanam_asset_version( 'assets/css/upgrade.css' ) );
	}

	/**
	 * "Get Pro" on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_link( $links ) {
		$links[] = '<a href="' . esc_url( self::url( 'plugins' ) ) . '" target="_blank" rel="noopener" style="color:#16a34a;font-weight:600">' . esc_html__( 'Get Pro', 'vacanam-language-switcher' ) . '</a>';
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
				'icon'  => 'dashicons-translation',
				'title' => __( 'AI translation', 'vacanam-language-switcher' ),
				'text'  => __( 'Translate pages, Elementor designs, products, menus and texts with Claude, ChatGPT, Gemini or DeepL, using your own key. Tone, Arabic variant and your own glossary, with a translation memory.', 'vacanam-language-switcher' ),
			),
			array(
				'icon'  => 'dashicons-admin-links',
				'title' => __( 'Translated addresses', 'vacanam-language-switcher' ),
				'text'  => __( 'Translated slugs, product and category bases, and a sub-domain or a whole domain per language.', 'vacanam-language-switcher' ),
			),
			array(
				'icon'  => 'dashicons-search',
				'title' => __( 'Multilingual SEO', 'vacanam-language-switcher' ),
				'text'  => __( 'Yoast SEO, Rank Math and SEOPress title templates and SEO fields translated with every page.', 'vacanam-language-switcher' ),
			),
			array(
				'icon'  => 'dashicons-cart',
				'title' => __( 'WooCommerce in every language', 'vacanam-language-switcher' ),
				'text'  => __( 'Variations, attributes and linked products copied, one price and one stock, customer emails and PDF invoices in the order\'s language, and a currency per language.', 'vacanam-language-switcher' ),
			),
			array(
				'icon'  => 'dashicons-format-image',
				'title' => __( 'Text in images', 'vacanam-language-switcher' ),
				'text'  => __( 'Banners redrawn with their text in the page\'s language, reviewed by you before they are used.', 'vacanam-language-switcher' ),
			),
			array(
				'icon'  => 'dashicons-location-alt',
				'title' => __( 'Visitor\'s country', 'vacanam-language-switcher' ),
				'text'  => __( 'Send first-time visitors to their country\'s language (never robots or people who chose a language), and show content per country.', 'vacanam-language-switcher' ),
			),
			array(
				'icon'  => 'dashicons-email-alt',
				'title' => __( 'Forms, emails and log-in pages', 'vacanam-language-switcher' ),
				'text'  => __( 'Contact Form 7 and WPForms forms per language, account emails and log-in pages (Sarala Login Page too) in the visitor\'s language.', 'vacanam-language-switcher' ),
			),
			array(
				'icon'  => 'dashicons-chart-bar',
				'title' => __( 'Language analytics and support', 'vacanam-language-switcher' ),
				'text'  => __( 'Views, language changes, orders and revenue per language, plus advanced switchers, automatic updates and email support from the people who make Vacanam.', 'vacanam-language-switcher' ),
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
			array( __( 'Unlimited languages, right-to-left support', 'vacanam-language-switcher' ), $yes, $yes ),
			array( __( 'One-click copies of Elementor and block pages', 'vacanam-language-switcher' ), $yes, $yes ),
			array( __( 'Language switchers: menu, widget, block, floating', 'vacanam-language-switcher' ), $yes, $yes ),
			array( __( 'hreflang, sitemaps and import from Polylang or WPML', 'vacanam-language-switcher' ), $yes, $yes ),
			array( __( 'AI translation (Claude, ChatGPT, Gemini, DeepL)', 'vacanam-language-switcher' ), '', $yes ),
			array( __( 'Translated slugs, sub-domain or domain per language', 'vacanam-language-switcher' ), '', $yes ),
			array( __( 'Yoast, Rank Math and SEOPress translated', 'vacanam-language-switcher' ), '', $yes ),
			array( __( 'WooCommerce emails, invoices and currency per language', 'vacanam-language-switcher' ), '', $yes ),
			array( __( 'Text in images, country redirect, forms per language', 'vacanam-language-switcher' ), '', $yes ),
			array( __( 'Translation status and language analytics', 'vacanam-language-switcher' ), '', $yes ),
			array( __( 'Email support and automatic updates', 'vacanam-language-switcher' ), '', $yes ),
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( Vacanam_Admin::cap() ) ) {
			return;
		}
		$plans = array(
			array( __( 'Single site', 'vacanam-language-switcher' ), __( '1 website', 'vacanam-language-switcher' ), '$79', false ),
			array( __( '5 sites', 'vacanam-language-switcher' ), __( 'Up to 5 websites', 'vacanam-language-switcher' ), '$159', true ),
			array( __( 'Unlimited sites', 'vacanam-language-switcher' ), __( 'Agencies and freelancers', 'vacanam-language-switcher' ), '$299', false ),
		);
		?>
		<div class="wrap vacanam-pro">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Vacanam Pro', 'vacanam-language-switcher' ); ?></h1>
			<hr class="wp-header-end" />
			<div class="vacanam-pro__hero">
				<span class="vacanam-pro__pill"><?php esc_html_e( 'Vacanam Pro', 'vacanam-language-switcher' ); ?></span>
				<h2 class="vacanam-pro__title"><?php esc_html_e( 'Your whole site, in every language, in minutes', 'vacanam-language-switcher' ); ?></h2>
				<p><?php esc_html_e( 'The free plugin copies your site into new languages with the same design. Pro translates it for you with AI, translates your addresses and SEO, and makes your store, emails and invoices speak your customer\'s language.', 'vacanam-language-switcher' ); ?></p>
				<p class="vacanam-pro__ctas">
					<a class="button button-primary button-hero" href="<?php echo esc_url( self::url( 'hero', 'pricing' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro plans', 'vacanam-language-switcher' ); ?></a>
					<a class="button button-hero" href="<?php echo esc_url( self::url( 'hero' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'vacanam-language-switcher' ); ?></a>
				</p>
			</div>

			<div class="vacanam-pro__features">
				<?php foreach ( self::features() as $f ) : ?>
					<div class="vacanam-pro__feature">
						<span class="dashicons <?php echo esc_attr( $f['icon'] ); ?>" aria-hidden="true"></span>
						<h2><?php echo esc_html( $f['title'] ); ?></h2>
						<p><?php echo esc_html( $f['text'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="vacanam-pro__card">
				<h2><?php esc_html_e( 'Free and Pro', 'vacanam-language-switcher' ); ?></h2>
				<table class="widefat striped vacanam-pro__table">
					<thead><tr><th></th><th><?php esc_html_e( 'Free', 'vacanam-language-switcher' ); ?></th><th><?php esc_html_e( 'Pro', 'vacanam-language-switcher' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( self::rows() as $r ) : ?>
							<tr>
								<td><?php echo esc_html( $r[0] ); ?></td>
								<td class="vacanam-pro__mark"><?php echo '' !== $r[1] ? wp_kses_post( $r[1] ) : '&ndash;'; ?></td>
								<td class="vacanam-pro__mark vacanam-pro__mark--pro"><?php echo wp_kses_post( $r[2] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<h2 class="vacanam-pro__h"><?php esc_html_e( 'Choose your plan', 'vacanam-language-switcher' ); ?></h2>
			<div class="vacanam-pro__plans">
				<?php foreach ( $plans as $p ) : ?>
					<div class="vacanam-pro__plan<?php echo $p[3] ? ' vacanam-pro__plan--pop' : ''; ?>">
						<?php if ( $p[3] ) : ?>
							<span class="vacanam-pro__tag"><?php esc_html_e( 'Most popular', 'vacanam-language-switcher' ); ?></span>
						<?php endif; ?>
						<h3><?php echo esc_html( $p[0] ); ?></h3>
						<div class="vacanam-pro__muted"><?php echo esc_html( $p[1] ); ?></div>
						<div class="vacanam-pro__price"><?php echo esc_html( $p[2] ); ?><span> / <?php esc_html_e( 'year', 'vacanam-language-switcher' ); ?></span></div>
						<a class="button <?php echo $p[3] ? 'button-primary' : ''; ?>" href="<?php echo esc_url( self::url( 'plan-' . sanitize_title( $p[0] ), 'pricing' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'vacanam-language-switcher' ); ?></a>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="vacanam-pro__muted vacanam-pro__fine"><?php esc_html_e( 'Prices in US dollars, billed yearly. Cancel any time: Pro keeps working until the end of the year you paid for. Your translations stay in WordPress either way.', 'vacanam-language-switcher' ); ?></p>
		</div>
		<?php
	}
}
