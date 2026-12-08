<?php
/**
 * "Go Pro" screen: what the two Pro add-ons add, with links to laghavi.site.
 * Each add-on's card says "Active" once it is installed; the screen and the Plugins link go away when both are.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pro introduction.
 */
class Matam_Upgrade {

	const PAGE = 'matam-pro';
	const URL  = 'https://laghavi.site/matam-blog-manager/';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		if ( self::has_blogger() && self::has_discussion() ) {
			return;
		}
		add_action( 'matam_admin_pages', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MATAM_FILE ), array( __CLASS__, 'action_link' ), 20 );
	}

	/**
	 * Is Matam Blogger Pro active?
	 *
	 * @return bool
	 */
	public static function has_blogger() {
		return defined( 'MTBP_VERSION' );
	}

	/**
	 * Is Matam Comment & Discussion Manager Pro active?
	 *
	 * @return bool
	 */
	public static function has_discussion() {
		return defined( 'MTDP_VERSION' );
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
				'utm_source'   => 'matam-free',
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
		Matam_Admin::add_page( self::PAGE, __( 'Matam Pro', 'matam-blog-manager' ), '<span style="color:#f59e0b;font-weight:600">' . esc_html__( 'Go Pro', 'matam-blog-manager' ) . '</span>', '', array( __CLASS__, 'page' ), 99 );
	}

	/**
	 * Style of the screen.
	 */
	public static function assets() {
		if ( Matam_Admin::is_screen( self::PAGE ) ) {
			wp_enqueue_style( 'matam-upgrade', MATAM_URL . 'assets/css/upgrade.css', array(), matam_asset_version( 'assets/css/upgrade.css' ) );
		}
	}

	/**
	 * "Get Pro" on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_link( $links ) {
		$links[] = '<a href="' . esc_url( self::url( 'plugins' ) ) . '" target="_blank" rel="noopener" style="color:#16a34a;font-weight:600">' . esc_html__( 'Get Pro', 'matam-blog-manager' ) . '</a>';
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
				'name'     => __( 'Matam Blogger Pro', 'matam-blog-manager' ),
				'tagline'  => __( 'Plan, design and improve your whole blog.', 'matam-blog-manager' ),
				'active'   => self::has_blogger(),
				'features' => array(
					__( 'Editorial calendar and Kanban board with drag and drop', 'matam-blog-manager' ),
					__( 'Custom statuses (Idea, Research, Writing, Review), series, campaigns and collections', 'matam-blog-manager' ),
					__( 'Co-authors, private editorial notes, revision and design comparison', 'matam-blog-manager' ),
					__( 'Visual drag-and-drop blog builder for blog pages, articles and cards', 'matam-blog-manager' ),
					__( '9 more blog layouts: Magazine, Newspaper, Carousel, Timeline, Cover and more', 'matam-blog-manager' ),
					__( 'Article layouts with sticky table of contents, reading progress, author boxes', 'matam-blog-manager' ),
					__( 'Different layouts per category, tag, author, post format or device', 'matam-blog-manager' ),
					__( 'Load more, infinite scroll and filters without reloading the page', 'matam-blog-manager' ),
					__( 'Content monitor with suggested fixes, topic and cannibalization finder', 'matam-blog-manager' ),
					__( 'Search Console and Analytics: find posts losing traffic and what to update', 'matam-blog-manager' ),
				),
			),
			array(
				'id'       => 'discussion-pro',
				'name'     => __( 'Matam Comment & Discussion Manager Pro', 'matam-blog-manager' ),
				'tagline'  => __( 'Turn comments into a community, without the spam.', 'matam-blog-manager' ),
				'active'   => self::has_discussion(),
				'features' => array(
					__( 'One dashboard for every comment: bulk moderation, quick reply, notes, assignment', 'matam-blog-manager' ),
					__( 'Trust scores, spam and abuse protection, flood limits, bot detection', 'matam-blog-manager' ),
					__( 'Threaded discussions with votes, reactions, mentions, pinned and featured comments', 'matam-blog-manager' ),
					__( 'Follow a discussion, reply and mention emails, daily and weekly digests', 'matam-blog-manager' ),
					__( 'Six comment designs with a visual designer, light and dark', 'matam-blog-manager' ),
					__( 'Community points, badges, leaderboards and profiles', 'matam-blog-manager' ),
					__( 'Discussion analytics: most discussed articles, reply rate, moderation time', 'matam-blog-manager' ),
					__( 'Discussion-to-content: questions readers ask become your next articles', 'matam-blog-manager' ),
				),
			),
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		?>
		<div class="wrap matam-wrap matam-pro">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Matam Pro', 'matam-blog-manager' ); ?></h1>
			<hr class="wp-header-end" />
			<div class="matam-pro__hero">
				<span class="matam-pro__pill"><?php esc_html_e( 'Matam Pro', 'matam-blog-manager' ); ?></span>
				<h2 class="matam-pro__title"><?php esc_html_e( 'Two add-ons. Take one, or both.', 'matam-blog-manager' ); ?></h2>
				<p><?php esc_html_e( 'Matam Blog Manager stays free. Add Blogger Pro to plan and design your blog, Discussion Pro to run its comments, or both for the whole blog in one place. Each works on its own.', 'matam-blog-manager' ); ?></p>
				<p class="matam-pro__ctas">
					<a class="button button-primary button-hero" href="<?php echo esc_url( self::url( 'hero', 'pricing' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See plans and prices', 'matam-blog-manager' ); ?></a>
					<a class="button button-hero" href="<?php echo esc_url( self::url( 'hero' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the demos', 'matam-blog-manager' ); ?></a>
				</p>
			</div>
			<div class="matam-pro__products">
				<?php foreach ( self::products() as $p ) : ?>
					<div class="matam-pro__product" id="<?php echo esc_attr( $p['id'] ); ?>">
						<span class="matam-pro__pill"><?php echo esc_html( $p['active'] ? __( 'Installed', 'matam-blog-manager' ) : __( 'Add-on', 'matam-blog-manager' ) ); ?></span>
						<h2><?php echo esc_html( $p['name'] ); ?></h2>
						<p class="matam-pro__muted"><?php echo esc_html( $p['tagline'] ); ?></p>
						<ul>
							<?php foreach ( $p['features'] as $f ) : ?>
								<li><?php echo esc_html( $f ); ?></li>
							<?php endforeach; ?>
						</ul>
						<?php if ( $p['active'] ) : ?>
							<span class="matam-pro__active"><?php esc_html_e( 'Active on this site', 'matam-blog-manager' ); ?></span>
						<?php else : ?>
							<a class="button button-primary" href="<?php echo esc_url( self::url( $p['id'], $p['id'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get it on laghavi.site', 'matam-blog-manager' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="matam-pro__muted matam-pro__fine"><?php esc_html_e( 'Pro add-ons need this free plugin. Your posts, layouts and comments stay in WordPress whatever you choose.', 'matam-blog-manager' ); ?></p>
		</div>
		<?php
	}
}
