<?php
/**
 * "Go Pro" screen: what the two Pro add-ons add, with links to laghavi.site.
 * Each add-on's card says "Active" once it is installed; the screen and the Plugins link go away when both are.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pro introduction.
 */
class Lekhana_Upgrade {

	const PAGE = 'lekhana-pro';
	const URL  = 'https://laghavi.site/lekhana-blog-manager/';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		if ( self::has_blogger() && self::has_discussion() ) {
			return;
		}
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LEKHANA_FILE ), array( __CLASS__, 'action_link' ), 20 );
	}

	/**
	 * Is Lekhana Blogger Pro active?
	 *
	 * @return bool
	 */
	public static function has_blogger() {
		return defined( 'LKBP_VERSION' );
	}

	/**
	 * Is Lekhana Comment & Discussion Manager Pro active?
	 *
	 * @return bool
	 */
	public static function has_discussion() {
		return defined( 'LKDP_VERSION' );
	}

	/**
	 * Address on laghavi.site, tagged so the visit shows where it came from.
	 *
	 * @param string $place Where the link is.
	 * @param string $hash  Part of the page to open.
	 * @return string
	 */
	public static function url( $place = 'page', $hash = '' ) {
		$url = add_query_arg(
			array(
				'utm_source'   => 'lekhana-free',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'upgrade',
				'utm_content'  => sanitize_key( $place ),
			),
			self::URL
		);
		return $url . ( '' !== $hash ? '#' . $hash : '' );
	}

	/**
	 * Menu item.
	 */
	public static function menu() {
		Lekhana_Admin::add_page( self::PAGE, __( 'Lekhana Pro', 'lekhana-blog-manager' ), '<span style="color:#f59e0b;font-weight:600">' . esc_html__( 'Go Pro', 'lekhana-blog-manager' ) . '</span>', '', array( __CLASS__, 'page' ), 99 );
	}

	/**
	 * Style of the screen.
	 */
	public static function assets() {
		if ( Lekhana_Admin::is_screen( self::PAGE ) ) {
			wp_enqueue_style( 'lekhana-upgrade', LEKHANA_URL . 'assets/css/upgrade.css', array(), lekhana_asset_version( 'assets/css/upgrade.css' ) );
		}
	}

	/**
	 * "Get Pro" on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_link( $links ) {
		$links[] = '<a href="' . esc_url( self::url( 'plugins' ) ) . '" target="_blank" rel="noopener" style="color:#16a34a;font-weight:600">' . esc_html__( 'Get Pro', 'lekhana-blog-manager' ) . '</a>';
		return $links;
	}

	/**
	 * The two add-ons.
	 *
	 * @return array[]
	 */
	private static function products() {
		return array(
			array(
				'id'       => 'blogger-pro',
				'name'     => __( 'Lekhana Blogger Pro', 'lekhana-blog-manager' ),
				'tagline'  => __( 'Plan, design and improve your whole blog.', 'lekhana-blog-manager' ),
				'active'   => self::has_blogger(),
				'features' => array(
					__( 'Editorial calendar and Kanban board with drag and drop', 'lekhana-blog-manager' ),
					__( 'Custom statuses (Idea, Research, Writing, Review), series, campaigns and collections', 'lekhana-blog-manager' ),
					__( 'Co-authors, private editorial notes, revision and design comparison', 'lekhana-blog-manager' ),
					__( 'Visual drag-and-drop blog builder for blog pages, articles and cards', 'lekhana-blog-manager' ),
					__( '9 more blog layouts: Magazine, Newspaper, Carousel, Timeline, Cover and more', 'lekhana-blog-manager' ),
					__( 'Article layouts with sticky table of contents, reading progress, author boxes', 'lekhana-blog-manager' ),
					__( 'Different layouts per category, tag, author, post format or device', 'lekhana-blog-manager' ),
					__( 'Load more, infinite scroll and filters without reloading the page', 'lekhana-blog-manager' ),
					__( 'Content monitor with suggested fixes, topic and cannibalization finder', 'lekhana-blog-manager' ),
					__( 'Search Console and Analytics: find posts losing traffic and what to update', 'lekhana-blog-manager' ),
				),
			),
			array(
				'id'       => 'discussion-pro',
				'name'     => __( 'Lekhana Comment & Discussion Manager Pro', 'lekhana-blog-manager' ),
				'tagline'  => __( 'Turn comments into a community, without the spam.', 'lekhana-blog-manager' ),
				'active'   => self::has_discussion(),
				'features' => array(
					__( 'One dashboard for every comment: bulk moderation, quick reply, notes, assignment', 'lekhana-blog-manager' ),
					__( 'Trust scores, spam and abuse protection, flood limits, bot detection', 'lekhana-blog-manager' ),
					__( 'Threaded discussions with votes, reactions, mentions, pinned and featured comments', 'lekhana-blog-manager' ),
					__( 'Follow a discussion, reply and mention emails, daily and weekly digests', 'lekhana-blog-manager' ),
					__( 'Six comment designs with a visual designer, light and dark', 'lekhana-blog-manager' ),
					__( 'Community points, badges, leaderboards and profiles', 'lekhana-blog-manager' ),
					__( 'Discussion analytics: most discussed articles, reply rate, moderation time', 'lekhana-blog-manager' ),
					__( 'Discussion-to-content: questions readers ask become your next articles', 'lekhana-blog-manager' ),
				),
			),
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		?>
		<div class="wrap lekhana-wrap lekhana-pro">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Lekhana Pro', 'lekhana-blog-manager' ); ?></h1>
			<hr class="wp-header-end" />
			<div class="lekhana-pro__hero">
				<span class="lekhana-pro__pill"><?php esc_html_e( 'Lekhana Pro', 'lekhana-blog-manager' ); ?></span>
				<h2 class="lekhana-pro__title"><?php esc_html_e( 'Two add-ons. Take one, or both.', 'lekhana-blog-manager' ); ?></h2>
				<p><?php esc_html_e( 'Lekhana Blog Manager stays free. Add Blogger Pro to plan and design your blog, Discussion Pro to run its comments, or both for the whole blog in one place. Each works on its own.', 'lekhana-blog-manager' ); ?></p>
				<p class="lekhana-pro__ctas">
					<a class="button button-primary button-hero" href="<?php echo esc_url( self::url( 'hero', 'pricing' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See plans and prices', 'lekhana-blog-manager' ); ?></a>
					<a class="button button-hero" href="<?php echo esc_url( self::url( 'hero' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the demos', 'lekhana-blog-manager' ); ?></a>
				</p>
			</div>
			<div class="lekhana-pro__products">
				<?php foreach ( self::products() as $p ) : ?>
					<div class="lekhana-pro__product" id="<?php echo esc_attr( $p['id'] ); ?>">
						<span class="lekhana-pro__pill"><?php echo esc_html( $p['active'] ? __( 'Installed', 'lekhana-blog-manager' ) : __( 'Add-on', 'lekhana-blog-manager' ) ); ?></span>
						<h2><?php echo esc_html( $p['name'] ); ?></h2>
						<p class="lekhana-pro__muted"><?php echo esc_html( $p['tagline'] ); ?></p>
						<ul>
							<?php foreach ( $p['features'] as $f ) : ?>
								<li><?php echo esc_html( $f ); ?></li>
							<?php endforeach; ?>
						</ul>
						<?php if ( $p['active'] ) : ?>
							<span class="lekhana-pro__active"><?php esc_html_e( 'Active on this site', 'lekhana-blog-manager' ); ?></span>
						<?php else : ?>
							<a class="button button-primary" href="<?php echo esc_url( self::url( $p['id'], $p['id'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get it on laghavi.site', 'lekhana-blog-manager' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="lekhana-pro__muted lekhana-pro__fine"><?php esc_html_e( 'Pro add-ons need this free plugin. Your posts, layouts and comments stay in WordPress whatever you choose.', 'lekhana-blog-manager' ); ?></p>
		</div>
		<?php
	}
}
