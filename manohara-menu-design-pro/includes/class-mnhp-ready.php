<?php
/**
 * Ready mega menus: finished designs with their own animation. The layout and the motion are set;
 * people only change the texts, links, icons and images in a simple form (no page builder).
 * A ready mega menu is a normal "Mega Menu" post with its content kept in post meta, so it works
 * everywhere the built ones do: theme menus, menus drawn by Manohara and the Pro header.
 *
 * @package ManoharaMenuDesignPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ready mega menus.
 */
class MNHP_Ready {

	const META_DESIGN = '_mnhp_ready';
	const META_DATA   = '_mnhp_ready_data';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'use_block_editor_for_post', array( __CLASS__, 'no_block_editor' ), 20, 2 );
		add_action( 'load-post.php', array( __CLASS__, 'edit_screen' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'editor' ) );
		add_action( 'save_post_' . MNHP_Panels::TYPE, array( __CLASS__, 'save' ), 20, 2 );
		add_action( 'wp_ajax_mnhp_ready_preview', array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 44 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register' ), 5 );
		add_filter( 'display_post_states', array( __CLASS__, 'post_state' ), 10, 2 );
	}

	/*
	 * Designs.
	 */

	/**
	 * The ready designs.
	 *
	 * @return array key => title, desc, look (inspired layout), sections, labels, motion.
	 */
	public static function designs() {
		return array(
			'columns'   => array(
				'title'    => __( 'Product sections', 'manohara-menu-design-pro' ),
				'desc'     => __( 'White panel with labelled sections of links (icon, name, short text) in three columns, divided by thin lines, and a tall colourful card on the right. Items glide in one after another.', 'manohara-menu-design-pro' ),
				'sections' => array( 'groups', 'feature' ),
				'groups'   => __( 'Sections (each group is one labelled row)', 'manohara-menu-design-pro' ),
				'motion'   => 'drop',
			),
			'spotlight' => array(
				'title'    => __( 'Studio showcase', 'manohara-menu-design-pro' ),
				'desc'     => __( 'Dark panel: big links on the left, small link columns in the middle and a case-study picture on the right that changes with the big link under the mouse. Opens like a curtain.', 'manohara-menu-design-pro' ),
				'sections' => array( 'intro', 'groups', 'feature' ),
				'groups'   => __( 'First group: the big links (give each one a picture). Other groups: the small columns.', 'manohara-menu-design-pro' ),
				'motion'   => 'curtain',
			),
			'minimal'   => array(
				'title'    => __( 'Minimal list', 'manohara-menu-design-pro' ),
				'desc'     => __( 'Quiet, full-width list: small uppercase labels, names with a grey line under each. The page behind softly blurs while the menu is open.', 'manohara-menu-design-pro' ),
				'sections' => array( 'groups' ),
				'groups'   => __( 'Columns', 'manohara-menu-design-pro' ),
				'motion'   => 'fade',
			),
			'glass'     => array(
				'title'    => __( 'Dark icon grid', 'manohara-menu-design-pro' ),
				'desc'     => __( 'Rounded dark panel floating under the header, groups of small icon links in four columns. Pops in, items light up when pointed at.', 'manohara-menu-design-pro' ),
				'sections' => array( 'groups', 'footer' ),
				'groups'   => __( 'Groups', 'manohara-menu-design-pro' ),
				'motion'   => 'pop',
			),
			'store'     => array(
				'title'    => __( 'Beauty store', 'manohara-menu-design-pro' ),
				'desc'     => __( 'Soft blush panel with elegant link columns and product or collection pictures that zoom gently on hover.', 'manohara-menu-design-pro' ),
				'sections' => array( 'groups', 'tiles' ),
				'groups'   => __( 'Link columns', 'manohara-menu-design-pro' ),
				'tiles'    => __( 'Picture tiles', 'manohara-menu-design-pro' ),
				'motion'   => 'fade',
			),
			'fleet'     => array(
				'title'    => __( 'Clean tech', 'manohara-menu-design-pro' ),
				'desc'     => __( 'Light panel with monospaced labels, links with square icon tiles and a picture card with a small status label. Slides down with a soft blur.', 'manohara-menu-design-pro' ),
				'sections' => array( 'groups', 'feature' ),
				'groups'   => __( 'Link groups', 'manohara-menu-design-pro' ),
				'motion'   => 'blur',
			),
			'outline'   => array(
				'title'    => __( 'Outlined cards', 'manohara-menu-design-pro' ),
				'desc'     => __( 'Deep navy, full width, with thin outlined cards in two columns and a side list. Cards light up their border when pointed at.', 'manohara-menu-design-pro' ),
				'sections' => array( 'groups', 'footer' ),
				'groups'   => __( 'First groups: cards. Last group: the side list.', 'manohara-menu-design-pro' ),
				'motion'   => 'slide',
			),
			'editorial' => array(
				'title'    => __( 'Fashion editorial', 'manohara-menu-design-pro' ),
				'desc'     => __( 'Full-width white panel: link columns (the first one larger) and tall campaign pictures with captions on them. The page behind dims; the panel unfolds and the pictures fade in.', 'manohara-menu-design-pro' ),
				'sections' => array( 'groups', 'tiles' ),
				'groups'   => __( 'Link columns', 'manohara-menu-design-pro' ),
				'tiles'    => __( 'Campaign pictures', 'manohara-menu-design-pro' ),
				'motion'   => 'unfold',
			),
			'tabs'      => array(
				'title'    => __( 'Tabs with preview', 'manohara-menu-design-pro' ),
				'desc'     => __( 'Topics on the left; pointing at one slides its links in on the right, with a featured card below.', 'manohara-menu-design-pro' ),
				'sections' => array( 'groups', 'feature' ),
				'groups'   => __( 'Tabs (each group is one tab)', 'manohara-menu-design-pro' ),
				'motion'   => 'slide',
			),
			'account'   => array(
				'title'    => __( 'Customer login', 'manohara-menu-design-pro' ),
				'desc'     => __( 'A login form with the social login buttons of Sarala Login Page, and the benefits of an account. Logged-in customers see their account links instead.', 'manohara-menu-design-pro' ),
				'sections' => array( 'intro', 'groups', 'account' ),
				'groups'   => __( 'First group: benefits shown next to the form. Second group: links for logged-in customers.', 'manohara-menu-design-pro' ),
				'motion'   => 'drop',
			),
		);
	}

	/**
	 * Animations people can choose.
	 *
	 * @return array
	 */
	public static function motions() {
		return array(
			'auto'    => __( 'The design’s own', 'manohara-menu-design-pro' ),
			'drop'    => __( 'Glide down, items one by one', 'manohara-menu-design-pro' ),
			'curtain' => __( 'Curtain', 'manohara-menu-design-pro' ),
			'slide'   => __( 'Slide in from the side', 'manohara-menu-design-pro' ),
			'pop'     => __( 'Pop in', 'manohara-menu-design-pro' ),
			'fade'    => __( 'Fade', 'manohara-menu-design-pro' ),
			'blur'    => __( 'Blur in', 'manohara-menu-design-pro' ),
			'bounce'  => __( 'Bounce', 'manohara-menu-design-pro' ),
			'unfold'  => __( 'Unfold', 'manohara-menu-design-pro' ),
			'none'    => __( 'No animation', 'manohara-menu-design-pro' ),
		);
	}

	/**
	 * Empty item.
	 *
	 * @return array
	 */
	private static function blank_item() {
		return array(
			'title' => '',
			'text'  => '',
			'url'   => '',
			'icon'  => '',
			'image' => 0,
			'badge' => '',
		);
	}

	/**
	 * Example content of a design, so a new one looks finished at once.
	 *
	 * @param string $design Design.
	 * @return array
	 */
	public static function sample( $design ) {
		$i  = static function ( $title, $text = '', $icon = '', $badge = '' ) {
			return array(
				'title' => $title,
				'text'  => $text,
				'url'   => '#',
				'icon'  => '' !== $icon ? 'svg:' . $icon : '',
				'image' => 0,
				'badge' => $badge,
			);
		};
		$d  = array(
			'accent'  => '',
			'bg'      => '',
			'text'    => '',
			'motion'  => 'auto',
			'intro'   => array(
				'title'  => __( 'Explore', 'manohara-menu-design-pro' ),
				'text'   => __( 'Everything you need, in one place.', 'manohara-menu-design-pro' ),
				'button' => __( 'Get started', 'manohara-menu-design-pro' ),
				'url'    => '#',
			),
			'groups'  => array(),
			'tiles'   => array(),
			'feature' => array(
				'image'   => 0,
				'eyebrow' => __( 'New', 'manohara-menu-design-pro' ),
				'title'   => __( 'See what’s new this month', 'manohara-menu-design-pro' ),
				'text'    => __( 'A short line about your latest launch, guide or offer.', 'manohara-menu-design-pro' ),
				'button'  => __( 'Read more', 'manohara-menu-design-pro' ),
				'url'     => '#',
			),
			'footer'  => array(
				'text' => __( 'Not sure where to start?', 'manohara-menu-design-pro' ),
				'link' => __( 'Talk to us', 'manohara-menu-design-pro' ),
				'url'  => '#',
			),
		);
		$t3 = array(
			array(
				'title' => __( 'New arrivals', 'manohara-menu-design-pro' ),
				'text'  => __( 'Shop now', 'manohara-menu-design-pro' ),
				'url'   => '#',
				'image' => 0,
				'badge' => '',
			),
			array(
				'title' => __( 'Best sellers', 'manohara-menu-design-pro' ),
				'text'  => __( 'Shop now', 'manohara-menu-design-pro' ),
				'url'   => '#',
				'image' => 0,
				'badge' => __( 'Popular', 'manohara-menu-design-pro' ),
			),
			array(
				'title' => __( 'Gift sets', 'manohara-menu-design-pro' ),
				'text'  => __( 'Shop now', 'manohara-menu-design-pro' ),
				'url'   => '#',
				'image' => 0,
				'badge' => '',
			),
		);
		switch ( $design ) {
			case 'spotlight':
				$d['intro']   = array(
					'title'  => __( 'Capabilities', 'manohara-menu-design-pro' ),
					'text'   => '',
					'button' => __( 'Get in touch', 'manohara-menu-design-pro' ),
					'url'    => '#',
				);
				$d['feature'] = array(
					'image'   => 0,
					'eyebrow' => '',
					'title'   => __( 'Featured project', 'manohara-menu-design-pro' ),
					'text'    => '',
					'button'  => __( 'Read the case study', 'manohara-menu-design-pro' ),
					'url'     => '#',
				);
				$d['groups']  = array(
					array(
						'title' => __( 'What we build', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Branding', 'manohara-menu-design-pro' ) ), $i( __( 'Product design', 'manohara-menu-design-pro' ) ), $i( __( 'Mobile apps', 'manohara-menu-design-pro' ) ) ),
					),
					array(
						'title' => __( 'Product', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'UX audits', 'manohara-menu-design-pro' ) ), $i( __( 'Design systems', 'manohara-menu-design-pro' ) ), $i( __( 'Prototyping', 'manohara-menu-design-pro' ) ) ),
					),
					array(
						'title' => __( 'Websites', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Landing pages', 'manohara-menu-design-pro' ) ), $i( __( 'Online stores', 'manohara-menu-design-pro' ) ), $i( __( 'Web apps', 'manohara-menu-design-pro' ) ) ),
					),
				);
				break;
			case 'outline':
				$d['groups'] = array(
					array(
						'title' => __( 'Popular connections', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Sheets + WordPress', 'manohara-menu-design-pro' ), '', 'layers' ), $i( __( 'Notion + WordPress', 'manohara-menu-design-pro' ), '', 'book' ), $i( __( 'Airtable + Shop', 'manohara-menu-design-pro' ), '', 'cart' ), $i( __( 'CRM + Sheets', 'manohara-menu-design-pro' ), '', 'users' ) ),
					),
					array(
						'title' => __( 'Use cases', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Internal tools', 'manohara-menu-design-pro' ), '', 'gear' ), $i( __( 'Job boards', 'manohara-menu-design-pro' ), '', 'briefcase' ), $i( __( 'Reporting', 'manohara-menu-design-pro' ), '', 'chart' ), $i( __( 'Docs', 'manohara-menu-design-pro' ), '', 'doc' ) ),
					),
				);
				$d['footer'] = array(
					'text' => __( 'Browse all connections', 'manohara-menu-design-pro' ),
					'link' => __( 'See all', 'manohara-menu-design-pro' ),
					'url'  => '#',
				);
				break;
			case 'tabs':
				$d['groups'] = array(
					array(
						'title' => __( 'Features', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Forms', 'manohara-menu-design-pro' ), __( 'Collect answers in minutes', 'manohara-menu-design-pro' ), 'doc' ), $i( __( 'Automations', 'manohara-menu-design-pro' ), __( 'Let the busywork run itself', 'manohara-menu-design-pro' ), 'bolt' ), $i( __( 'Reports', 'manohara-menu-design-pro' ), __( 'See what is working', 'manohara-menu-design-pro' ), 'chart' ), $i( __( 'Security', 'manohara-menu-design-pro' ), __( 'Safe by default', 'manohara-menu-design-pro' ), 'shield' ) ),
					),
					array(
						'title' => __( 'Solutions', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'For teams', 'manohara-menu-design-pro' ), __( 'Work together in real time', 'manohara-menu-design-pro' ), 'users' ), $i( __( 'For agencies', 'manohara-menu-design-pro' ), __( 'Manage every client', 'manohara-menu-design-pro' ), 'briefcase' ), $i( __( 'For shops', 'manohara-menu-design-pro' ), __( 'Sell more online', 'manohara-menu-design-pro' ), 'cart' ) ),
					),
					array(
						'title' => __( 'Resources', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Guides', 'manohara-menu-design-pro' ), __( 'Step by step', 'manohara-menu-design-pro' ), 'book' ), $i( __( 'Templates', 'manohara-menu-design-pro' ), __( 'Start faster', 'manohara-menu-design-pro' ), 'layers' ), $i( __( 'Help centre', 'manohara-menu-design-pro' ), __( 'Answers to common questions', 'manohara-menu-design-pro' ), 'help' ) ),
					),
				);
				break;
			case 'store':
			case 'editorial':
				$cols        = 'editorial' === $design ? array( __( 'Women', 'manohara-menu-design-pro' ), __( 'Men', 'manohara-menu-design-pro' ) ) : array( __( 'Shop by need', 'manohara-menu-design-pro' ), __( 'Collections', 'manohara-menu-design-pro' ) );
				$d['groups'] = array(
					array(
						'title' => $cols[0],
						'items' => array( $i( __( 'New in', 'manohara-menu-design-pro' ), '', '', __( 'New', 'manohara-menu-design-pro' ) ), $i( __( 'Best sellers', 'manohara-menu-design-pro' ) ), $i( __( 'Everyday essentials', 'manohara-menu-design-pro' ) ), $i( __( 'Bundles and sets', 'manohara-menu-design-pro' ) ), $i( __( 'Sale', 'manohara-menu-design-pro' ) ) ),
					),
					array(
						'title' => $cols[1],
						'items' => array( $i( __( 'Summer edit', 'manohara-menu-design-pro' ) ), $i( __( 'Gifts', 'manohara-menu-design-pro' ) ), $i( __( 'Limited edition', 'manohara-menu-design-pro' ) ), $i( __( 'Shop all', 'manohara-menu-design-pro' ) ) ),
					),
				);
				$d['tiles']  = 'editorial' === $design ? array_slice( $t3, 0, 3 ) : array_slice( $t3, 0, 2 );
				break;
			case 'account':
				$d['intro']  = array(
					'title'  => __( 'Welcome back', 'manohara-menu-design-pro' ),
					'text'   => __( 'Log in to see your orders, save favourites and check out faster.', 'manohara-menu-design-pro' ),
					'button' => __( 'Create an account', 'manohara-menu-design-pro' ),
					'url'    => wp_registration_url(),
				);
				$d['groups'] = array(
					array(
						'title' => __( 'Why create an account', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Track your orders', 'manohara-menu-design-pro' ), '', 'truck' ), $i( __( 'Faster checkout', 'manohara-menu-design-pro' ), '', 'bolt' ), $i( __( 'Members-only offers', 'manohara-menu-design-pro' ), '', 'gift' ) ),
					),
					array(
						'title' => __( 'Your account', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Orders', 'manohara-menu-design-pro' ), '', 'bag' ), $i( __( 'Addresses', 'manohara-menu-design-pro' ), '', 'map' ), $i( __( 'Account details', 'manohara-menu-design-pro' ), '', 'user' ) ),
					),
				);
				break;
			case 'fleet':
				$d['feature']['eyebrow'] = __( 'Live', 'manohara-menu-design-pro' );
				$d['groups'] = array(
					array(
						'title' => __( 'Vehicles', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Electric', 'manohara-menu-design-pro' ), __( 'Quiet, clean and quick', 'manohara-menu-design-pro' ), 'bolt' ), $i( __( 'Hybrid', 'manohara-menu-design-pro' ), __( 'The best of both', 'manohara-menu-design-pro' ), 'layers' ), $i( __( 'Commercial', 'manohara-menu-design-pro' ), __( 'Built for work', 'manohara-menu-design-pro' ), 'truck' ) ),
					),
					array(
						'title' => __( 'Company', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'About us', 'manohara-menu-design-pro' ), '', 'info' ), $i( __( 'Careers', 'manohara-menu-design-pro' ), '', 'briefcase', __( 'Hiring', 'manohara-menu-design-pro' ) ), $i( __( 'Press', 'manohara-menu-design-pro' ), '', 'doc' ) ),
					),
				);
				break;
			default:
				$d['groups'] = array(
					array(
						'title' => __( 'Products', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Payroll', 'manohara-menu-design-pro' ), __( 'Pay your team anywhere, on time', 'manohara-menu-design-pro' ), 'wallet' ), $i( __( 'Hiring', 'manohara-menu-design-pro' ), __( 'Find and onboard great people', 'manohara-menu-design-pro' ), 'users', __( 'New', 'manohara-menu-design-pro' ) ), $i( __( 'Analytics', 'manohara-menu-design-pro' ), __( 'Reports you can act on', 'manohara-menu-design-pro' ), 'chart' ) ),
					),
					array(
						'title' => __( 'Platform', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Integrations', 'manohara-menu-design-pro' ), __( 'Connect the tools you use', 'manohara-menu-design-pro' ), 'link' ), $i( __( 'Security', 'manohara-menu-design-pro' ), __( 'Your data, protected', 'manohara-menu-design-pro' ), 'shield' ), $i( __( 'Developers', 'manohara-menu-design-pro' ), __( 'Build on our API', 'manohara-menu-design-pro' ), 'code' ) ),
					),
					array(
						'title' => __( 'Ecosystem', 'manohara-menu-design-pro' ),
						'items' => array( $i( __( 'Partners', 'manohara-menu-design-pro' ), __( 'Grow with us', 'manohara-menu-design-pro' ), 'globe' ), $i( __( 'Marketplace', 'manohara-menu-design-pro' ), __( 'Add-ons and apps', 'manohara-menu-design-pro' ), 'grid' ) ),
					),
				);
		}
		return $d;
	}

	/*
	 * Data.
	 */

	/**
	 * Design of a mega menu, or '' when it is built with the editor.
	 *
	 * @param int $id Post.
	 * @return string
	 */
	public static function design_of( $id ) {
		$d = (string) get_post_meta( (int) $id, self::META_DESIGN, true );
		return isset( self::designs()[ $d ] ) ? $d : '';
	}

	/**
	 * Content of a ready mega menu.
	 *
	 * @param int $id Post.
	 * @return array
	 */
	public static function data( $id ) {
		$data = get_post_meta( (int) $id, self::META_DATA, true );
		return self::clean( is_array( $data ) ? $data : self::sample( self::design_of( $id ) ) );
	}

	/**
	 * Clean posted or stored content.
	 *
	 * @param array $in Values.
	 * @return array
	 */
	public static function clean( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$text = static function ( $a, $k, $multi = false ) {
			$v = isset( $a[ $k ] ) && is_scalar( $a[ $k ] ) ? (string) $a[ $k ] : '';
			return $multi ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		};
		$url  = static function ( $a, $k ) {
			return isset( $a[ $k ] ) && is_scalar( $a[ $k ] ) ? esc_url_raw( trim( (string) $a[ $k ] ) ) : '';
		};
		$num  = static function ( $a, $k ) {
			return isset( $a[ $k ] ) ? absint( $a[ $k ] ) : 0;
		};
		$out  = array(
			'accent' => isset( $in['accent'] ) ? (string) sanitize_hex_color( (string) $in['accent'] ) : '',
			'bg'     => isset( $in['bg'] ) ? (string) sanitize_hex_color( (string) $in['bg'] ) : '',
			'text'   => isset( $in['text'] ) ? (string) sanitize_hex_color( (string) $in['text'] ) : '',
			'motion' => isset( $in['motion'] ) && isset( self::motions()[ $in['motion'] ] ) ? $in['motion'] : 'auto',
		);
		$i    = isset( $in['intro'] ) && is_array( $in['intro'] ) ? $in['intro'] : array();

		$out['intro'] = array(
			'title'  => $text( $i, 'title' ),
			'text'   => $text( $i, 'text', true ),
			'button' => $text( $i, 'button' ),
			'url'    => $url( $i, 'url' ),
		);
		$f            = isset( $in['feature'] ) && is_array( $in['feature'] ) ? $in['feature'] : array();

		$out['feature'] = array(
			'image'   => $num( $f, 'image' ),
			'eyebrow' => $text( $f, 'eyebrow' ),
			'title'   => $text( $f, 'title' ),
			'text'    => $text( $f, 'text', true ),
			'button'  => $text( $f, 'button' ),
			'url'     => $url( $f, 'url' ),
		);
		$f              = isset( $in['footer'] ) && is_array( $in['footer'] ) ? $in['footer'] : array();

		$out['footer'] = array(
			'text' => $text( $f, 'text' ),
			'link' => $text( $f, 'link' ),
			'url'  => $url( $f, 'url' ),
		);
		$out['groups'] = array();
		foreach ( array_slice( isset( $in['groups'] ) && is_array( $in['groups'] ) ? array_values( $in['groups'] ) : array(), 0, 8 ) as $g ) {
			if ( ! is_array( $g ) ) {
				continue;
			}
			$items = array();
			foreach ( array_slice( isset( $g['items'] ) && is_array( $g['items'] ) ? array_values( $g['items'] ) : array(), 0, 16 ) as $it ) {
				if ( ! is_array( $it ) ) {
					continue;
				}
				$row = array(
					'title' => $text( $it, 'title' ),
					'text'  => $text( $it, 'text' ),
					'url'   => $url( $it, 'url' ),
					'icon'  => MNHP_Items::clean_icon( isset( $it['icon'] ) && is_scalar( $it['icon'] ) ? (string) $it['icon'] : '' ),
					'image' => $num( $it, 'image' ),
					'badge' => $text( $it, 'badge' ),
				);
				if ( '' !== $row['title'] || '' !== $row['text'] || $row['image'] ) {
					$items[] = $row;
				}
			}
			$out['groups'][] = array(
				'title' => $text( $g, 'title' ),
				'items' => $items,
			);
		}
		$out['tiles'] = array();
		foreach ( array_slice( isset( $in['tiles'] ) && is_array( $in['tiles'] ) ? array_values( $in['tiles'] ) : array(), 0, 6 ) as $t ) {
			if ( ! is_array( $t ) ) {
				continue;
			}
			$row = array(
				'title' => $text( $t, 'title' ),
				'text'  => $text( $t, 'text' ),
				'url'   => $url( $t, 'url' ),
				'image' => $num( $t, 'image' ),
				'badge' => $text( $t, 'badge' ),
			);
			if ( '' !== $row['title'] || $row['image'] ) {
				$out['tiles'][] = $row;
			}
		}
		return $out;
	}

	/*
	 * Rendering.
	 */

	/**
	 * HTML of a ready mega menu.
	 *
	 * @param int $id Post.
	 * @return string
	 */
	public static function render_post( $id ) {
		$design = self::design_of( $id );
		return '' === $design ? '' : self::render( $design, self::data( $id ), (int) $id );
	}

	/**
	 * HTML of a design with content.
	 *
	 * @param string $design Design.
	 * @param array  $d      Content (clean).
	 * @param int    $uid    Unique number for IDs.
	 * @return string
	 */
	public static function render( $design, $d, $uid = 0 ) {
		$designs = self::designs();
		if ( ! isset( $designs[ $design ] ) ) {
			return '';
		}
		self::enqueue();
		$motion = 'auto' === $d['motion'] ? $designs[ $design ]['motion'] : $d['motion'];
		$style  = '' !== $d['accent'] ? '--mnhr-accent:' . $d['accent'] . ';' : '';
		$bg     = isset( $d['bg'] ) ? (string) $d['bg'] : '';
		$ink    = isset( $d['text'] ) ? (string) $d['text'] : '';
		if ( '' !== $ink ) {
			$style .= '--mnhr-ink:' . $ink . ';--mnhr-mute:color-mix(in srgb,' . $ink . ' 62%,transparent);';
		}
		if ( '' !== $bg ) {
			// Hover, card and line shades follow the chosen background.
			$style .= '--mnhr-bg:' . $bg . ';--mnhr-hover:color-mix(in srgb,var(--mnhr-ink) 7%,' . $bg . ');--mnhr-line:color-mix(in srgb,var(--mnhr-ink) 14%,' . $bg . ');';
		}
		$method = 'html_' . $design;
		$html   = '<div class="mnhr-wrap"><div class="' . esc_attr( 'mnhr mnhr-' . $design . ' mnhr-m-' . $motion ) . '"' . ( '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . ' data-mnhr="' . esc_attr( $design ) . '">';
		$html  .= self::$method( $d, $uid ? $uid : wp_rand( 1000, 999999 ) );
		$html  .= '</div></div>';
		if ( is_admin() ) {
			// Admin previews sit inside a button (the picker) or a form: no nested buttons.
			$html = str_replace( array( '<button ', '</button>' ), array( '<span ', '</span>' ), $html );
		}
		return $html;
	}

	/**
	 * Styles and script.
	 */
	public static function register() {
		if ( ! wp_style_is( 'mnhp-ready', 'registered' ) ) {
			wp_register_style( 'mnhp-ready', MNHP_URL . 'assets/css/mnhp-ready.css', array(), MNHP_VERSION );
			wp_register_script(
				'mnhp-ready',
				MNHP_URL . 'assets/js/mnhp-ready.js',
				array(),
				MNHP_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	/**
	 * Load them (also when the mega menu is printed after the head).
	 */
	public static function enqueue() {
		self::register();
		wp_enqueue_style( 'mnhp-ready' );
		wp_enqueue_script( 'mnhp-ready' );
	}

	/**
	 * Link start tag.
	 *
	 * @param string $url   Address.
	 * @param string $class Class.
	 * @param string $extra More attributes (escaped).
	 * @return string
	 */
	private static function a( $url, $class, $extra = '' ) {
		$url = '' !== $url ? $url : '#';
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . $extra . '>';
	}

	/**
	 * Icon of an item.
	 *
	 * @param array $it Item.
	 * @return string
	 */
	private static function icon( $it ) {
		// A picture chosen for the item wins over its icon.
		if ( ! empty( $it['image'] ) ) {
			$img = wp_get_attachment_image(
				(int) $it['image'],
				'thumbnail',
				false,
				array(
					'class'   => 'mnhr-ico-img',
					'loading' => 'lazy',
					'alt'     => '',
				)
			);
			if ( '' !== $img ) {
				return '<span class="mnhr-ico has-img">' . $img . '</span>';
			}
		}
		$icon = isset( $it['icon'] ) ? MNHP_Icons::html( $it['icon'] ) : '';
		return '' !== $icon ? '<span class="mnhr-ico">' . $icon . '</span>' : '';
	}

	/**
	 * Picture, or a soft colour block when there is none.
	 *
	 * @param int    $id   Attachment.
	 * @param string $size Size.
	 * @param string $class Class.
	 * @return string
	 */
	private static function img( $id, $size = 'large', $class = 'mnhr-img' ) {
		$img = $id ? wp_get_attachment_image(
			(int) $id,
			$size,
			false,
			array(
				'class'   => $class,
				'loading' => 'lazy',
				'alt'     => '',
			)
		) : '';
		return '' !== $img ? $img : '<span class="' . esc_attr( $class . ' mnhr-ph' ) . '" aria-hidden="true"></span>';
	}

	/**
	 * Badge.
	 *
	 * @param array $it Item.
	 * @return string
	 */
	private static function badge( $it ) {
		return ! empty( $it['badge'] ) ? '<span class="mnhr-badge">' . esc_html( $it['badge'] ) . '</span>' : '';
	}

	/**
	 * An item: icon, title, text.
	 *
	 * @param array $it Item.
	 * @param int   $n  Position, for the stagger.
	 * @return string
	 */
	private static function item( $it, $n ) {
		$h  = self::a( $it['url'], 'mnhr-item', ' style="--i:' . (int) $n . '"' );
		$h .= self::icon( $it );
		$h .= '<span class="mnhr-tx"><span class="mnhr-t">' . esc_html( $it['title'] ) . self::badge( $it ) . '</span>';
		if ( '' !== $it['text'] ) {
			$h .= '<span class="mnhr-d">' . esc_html( $it['text'] ) . '</span>';
		}
		return $h . '</span></a>';
	}

	/**
	 * Featured card.
	 *
	 * @param array $f Feature.
	 * @param int   $n Position.
	 * @return string
	 */
	private static function feature( $f, $n = 0 ) {
		if ( '' === $f['title'] && ! $f['image'] ) {
			return '';
		}
		$h = self::a( $f['url'], 'mnhr-feature', ' style="--i:' . (int) $n . '"' ) . '<span class="mnhr-feature-media">' . self::img( $f['image'] ) . '</span><span class="mnhr-feature-body">';
		if ( '' !== $f['eyebrow'] ) {
			$h .= '<span class="mnhr-eyebrow">' . esc_html( $f['eyebrow'] ) . '</span>';
		}
		$h .= '<span class="mnhr-feature-title">' . esc_html( $f['title'] ) . '</span>';
		if ( '' !== $f['text'] ) {
			$h .= '<span class="mnhr-feature-text">' . esc_html( $f['text'] ) . '</span>';
		}
		if ( '' !== $f['button'] ) {
			$h .= '<span class="mnhr-more">' . esc_html( $f['button'] ) . ' <span aria-hidden="true">→</span></span>';
		}
		return $h . '</span></a>';
	}

	/**
	 * Strip at the bottom.
	 *
	 * @param array $f Footer.
	 * @return string
	 */
	private static function footer( $f ) {
		if ( '' === $f['text'] && '' === $f['link'] ) {
			return '';
		}
		$h = '<div class="mnhr-foot"><span>' . esc_html( $f['text'] ) . '</span>';
		if ( '' !== $f['link'] ) {
			$h .= ' ' . self::a( $f['url'], 'mnhr-foot-link' ) . esc_html( $f['link'] ) . ' <span aria-hidden="true">→</span></a>';
		}
		return $h . '</div>';
	}

	/**
	 * Group heading.
	 *
	 * @param array $g Group.
	 * @return string
	 */
	private static function head( $g ) {
		return '' !== $g['title'] ? '<p class="mnhr-head">' . esc_html( $g['title'] ) . '</p>' : '';
	}

	/**
	 * Items of a group.
	 *
	 * @param array $g Group.
	 * @param int   $n Stagger counter.
	 * @return string
	 */
	private static function items( $g, &$n ) {
		$h = '';
		foreach ( $g['items'] as $it ) {
			$h .= self::item( $it, $n++ );
		}
		return $h;
	}

	/**
	 * "Product sections": labelled rows of three columns and a tall card.
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_columns( $d, $uid ) {
		unset( $uid );
		$n = 0;
		$h = '<div class="mnhr-sections">';
		foreach ( $d['groups'] as $g ) {
			$h .= '<section class="mnhr-section">' . self::head( $g ) . '<div class="mnhr-grid">' . self::items( $g, $n ) . '</div></section>';
		}
		return $h . '</div>' . self::feature( $d['feature'], 2 );
	}

	/**
	 * "Studio showcase".
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_spotlight( $d, $uid ) {
		unset( $uid );
		$groups = $d['groups'];
		$big    = $groups ? array_shift( $groups ) : array(
			'title' => '',
			'items' => array(),
		);
		$h      = '<div class="mnhr-bigcol">' . ( '' !== $big['title'] ? '<p class="mnhr-head">' . esc_html( $big['title'] ) . '</p>' : '' ) . '<ul class="mnhr-big">';
		foreach ( $big['items'] as $k => $it ) {
			$h .= '<li style="--i:' . (int) $k . '">' . self::a( $it['url'], 'mnhr-big-link', ' data-mnhr-key="' . (int) $k . '"' ) . '<span class="mnhr-big-t" data-text="' . esc_attr( $it['title'] ) . '"><span>' . esc_html( $it['title'] ) . '</span></span></a></li>';
		}
		$h .= '</ul>';
		if ( '' !== $d['intro']['button'] ) {
			$h .= self::a( $d['intro']['url'], 'mnhr-btn' ) . esc_html( $d['intro']['button'] ) . ' <span class="mnhr-btn-dot" aria-hidden="true">↗</span></a>';
		}
		$h .= '</div>';
		if ( $groups ) {
			$n  = 3;
			$h .= '<div class="mnhr-midcol">' . ( '' !== $d['intro']['title'] ? '<p class="mnhr-head">' . esc_html( $d['intro']['title'] ) . '</p>' : '' ) . self::link_cols( $groups, $n ) . '</div>';
		}
		$f  = $d['feature'];
		$h .= self::a( '' !== $f['url'] ? $f['url'] : '#', 'mnhr-stage' ) . '<span class="mnhr-stage-media" aria-hidden="true">';
		$shots = 0;
		foreach ( $big['items'] as $k => $it ) {
			if ( $it['image'] ) {
				$h .= '<span class="mnhr-shot' . ( 0 === $shots ? ' is-on' : '' ) . '" data-mnhr-show="' . (int) $k . '">' . self::img( $it['image'] ) . '</span>';
				++$shots;
			}
		}
		if ( ! $shots ) {
			$h .= '<span class="mnhr-shot is-on">' . self::img( $f['image'] ) . '</span>';
		}
		$h .= '</span>';
		if ( '' !== $f['title'] ) {
			$h .= '<span class="mnhr-stage-title">' . esc_html( $f['title'] ) . '</span>';
		}
		if ( '' !== $f['button'] ) {
			$h .= '<span class="mnhr-stage-more"><span aria-hidden="true">›</span> ' . esc_html( $f['button'] ) . '</span>';
		}
		return $h . '</a>';
	}

	/**
	 * "Minimal list".
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_minimal( $d, $uid ) {
		unset( $uid );
		$n = 0;
		$h = '<div class="mnhr-cols" style="--cols:' . max( 1, count( $d['groups'] ) ) . '">';
		foreach ( $d['groups'] as $g ) {
			$h .= '<div class="mnhr-col">' . self::head( $g ) . self::items( $g, $n ) . '</div>';
		}
		return $h . '</div>';
	}

	/**
	 * "Dark icon grid".
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_glass( $d, $uid ) {
		unset( $uid );
		$n = 0;
		$h = '<div class="mnhr-groups">';
		foreach ( $d['groups'] as $g ) {
			$h .= '<div class="mnhr-group">' . self::head( $g ) . '<div class="mnhr-grid">' . self::items( $g, $n ) . '</div></div>';
		}
		return $h . '</div>' . self::footer( $d['footer'] );
	}

	/**
	 * Picture tiles.
	 *
	 * @param array $tiles Tiles.
	 * @param int   $start Stagger start.
	 * @return string
	 */
	private static function tiles( $tiles, $start ) {
		$h = '<div class="mnhr-tiles" style="--tiles:' . max( 1, count( $tiles ) ) . '">';
		foreach ( $tiles as $k => $t ) {
			$h .= self::a( $t['url'], 'mnhr-tile', ' style="--i:' . (int) ( $start + $k ) . '"' ) . '<span class="mnhr-tile-media">' . self::img( $t['image'] ) . self::badge( $t ) . '</span><span class="mnhr-tile-cap"><span class="mnhr-tile-t">' . esc_html( $t['title'] ) . '</span>' . ( '' !== $t['text'] ? '<span class="mnhr-tile-d">' . esc_html( $t['text'] ) . '</span>' : '' ) . '</span></a>';
		}
		return $h . '</div>';
	}

	/**
	 * Plain link columns.
	 *
	 * @param array $groups Groups.
	 * @param int   $n      Stagger counter.
	 * @return string
	 */
	private static function link_cols( $groups, &$n ) {
		$h = '<div class="mnhr-cols" style="--cols:' . max( 1, count( $groups ) ) . '">';
		foreach ( $groups as $g ) {
			$h .= '<div class="mnhr-col">' . self::head( $g ) . '<ul class="mnhr-links">';
			foreach ( $g['items'] as $it ) {
				$h .= '<li style="--i:' . (int) $n++ . '">' . self::a( $it['url'], 'mnhr-link' ) . esc_html( $it['title'] ) . self::badge( $it ) . '</a></li>';
			}
			$h .= '</ul></div>';
		}
		return $h . '</div>';
	}

	/**
	 * "Beauty store".
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_store( $d, $uid ) {
		unset( $uid );
		$n = 0;
		return self::link_cols( $d['groups'], $n ) . self::tiles( $d['tiles'], 2 );
	}

	/**
	 * "Fashion editorial".
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_editorial( $d, $uid ) {
		unset( $uid );
		$n = 0;
		return self::link_cols( $d['groups'], $n ) . self::tiles( $d['tiles'], 1 );
	}

	/**
	 * "Clean tech".
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_fleet( $d, $uid ) {
		return self::html_minimal( $d, $uid ) . self::feature( $d['feature'], 2 );
	}

	/**
	 * "Outlined cards": card groups, the last group as a side list.
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_outline( $d, $uid ) {
		unset( $uid );
		$groups = $d['groups'];
		$side   = count( $groups ) > 1 ? array_pop( $groups ) : null;
		$n      = 0;
		$h      = '<div class="mnhr-groups">';
		foreach ( $groups as $g ) {
			$h .= '<div class="mnhr-group">' . self::head( $g ) . '<div class="mnhr-grid">' . self::items( $g, $n ) . '</div></div>';
		}
		$h .= '</div>';
		if ( $side ) {
			$h .= '<div class="mnhr-side">' . self::head( $side );
			foreach ( $side['items'] as $it ) {
				$h .= self::a( $it['url'], 'mnhr-side-link', ' style="--i:' . (int) $n++ . '"' ) . self::icon( $it ) . '<span>' . esc_html( $it['title'] ) . '</span>' . self::badge( $it ) . '</a>';
			}
			$h .= '</div>';
		}
		return $h . self::footer( $d['footer'] );
	}

	/**
	 * "Tabs with preview": each group is a tab; its links show on the right.
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_tabs( $d, $uid ) {
		$id     = 'mnhr-' . (int) $uid;
		$tabs   = '<div class="mnhr-tablist" role="tablist" aria-orientation="vertical">';
		$panels = '<div class="mnhr-tabpanels">';
		foreach ( $d['groups'] as $k => $g ) {
			$on      = 0 === $k;
			$tabs   .= '<button type="button" class="mnhr-tab' . ( $on ? ' is-on' : '' ) . '" role="tab" id="' . esc_attr( $id . '-t' . $k ) . '" aria-controls="' . esc_attr( $id . '-p' . $k ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $on ? '0' : '-1' ) . '" data-mnhr-key="' . (int) $k . '" style="--i:' . (int) $k . '"><span>' . esc_html( $g['title'] ) . '</span><span class="mnhr-tab-arrow" aria-hidden="true">→</span></button>';
			$n       = 0;
			$panels .= '<div class="mnhr-tabpanel' . ( $on ? ' is-on' : '' ) . '" role="tabpanel" id="' . esc_attr( $id . '-p' . $k ) . '" aria-labelledby="' . esc_attr( $id . '-t' . $k ) . '" data-mnhr-show="' . (int) $k . '"' . ( $on ? '' : ' hidden' ) . '><div class="mnhr-grid">' . self::items( $g, $n ) . '</div></div>';
		}
		$tabs   .= '</div>';
		$panels .= self::feature( $d['feature'], 4 ) . '</div>';
		return $tabs . $panels;
	}

	/**
	 * "Customer login": the WordPress (or WooCommerce) login form with Sarala's social buttons.
	 *
	 * @param array $d   Content.
	 * @param int   $uid Unique number.
	 * @return string
	 */
	private static function html_account( $d, $uid ) {
		$benefits = isset( $d['groups'][0] ) ? $d['groups'][0] : array(
			'title' => '',
			'items' => array(),
		);
		$links    = isset( $d['groups'][1] ) ? $d['groups'][1] : array(
			'title' => '',
			'items' => array(),
		);
		if ( is_user_logged_in() && ! self::$previewing && ! is_admin() ) {
			$user = wp_get_current_user();
			$h    = '<div class="mnhr-acc-in"><div class="mnhr-acc-hello">' . get_avatar( $user->ID, 56, '', '', array( 'class' => 'mnhr-avatar' ) ) . '<p class="mnhr-intro-title">' . esc_html(
				sprintf(
					/* translators: %s: first name or display name. */
					__( 'Hello, %s', 'manohara-menu-design-pro' ),
					$user->first_name ? $user->first_name : $user->display_name
				)
			) . '</p></div><div class="mnhr-grid">';
			$items = $links['items'] ? $links['items'] : self::account_links();
			foreach ( $items as $k => $it ) {
				$h .= self::item( $it, $k );
			}
			return $h . '</div>' . self::a( wp_logout_url( home_url( '/' ) ), 'mnhr-link mnhr-logout' ) . esc_html__( 'Log out', 'manohara-menu-design-pro' ) . '</a></div>';
		}
		$h = '<div class="mnhr-acc-form">';
		if ( '' !== $d['intro']['title'] ) {
			$h .= '<p class="mnhr-intro-title">' . esc_html( $d['intro']['title'] ) . '</p>';
		}
		if ( '' !== $d['intro']['text'] ) {
			$h .= '<p class="mnhr-intro-text">' . esc_html( $d['intro']['text'] ) . '</p>';
		}
		$h .= self::login_form( 'mnhr-' . $uid );
		if ( '' !== $d['intro']['button'] && get_option( 'users_can_register' ) || ( '' !== $d['intro']['button'] && class_exists( 'WooCommerce' ) && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) ) {
			$h .= '<p class="mnhr-acc-reg">' . self::a( '' !== $d['intro']['url'] ? $d['intro']['url'] : wp_registration_url(), 'mnhr-link' ) . esc_html( $d['intro']['button'] ) . ' <span aria-hidden="true">→</span></a></p>';
		}
		$h .= '</div><div class="mnhr-acc-side">' . self::head( $benefits ) . '<ul class="mnhr-benefits">';
		foreach ( $benefits['items'] as $k => $it ) {
			$h .= '<li style="--i:' . (int) $k . '">' . self::icon( $it ) . '<span>' . esc_html( $it['title'] ) . '</span></li>';
		}
		return $h . '</ul></div>';
	}

	/**
	 * Showing the editor preview (always as a visitor).
	 *
	 * @var bool
	 */
	public static $previewing = false;

	/**
	 * Default links for logged-in customers.
	 *
	 * @return array
	 */
	public static function account_links() {
		$mk = static function ( $title, $url, $icon ) {
			return array(
				'title' => $title,
				'text'  => '',
				'url'   => $url,
				'icon'  => 'svg:' . $icon,
				'image' => 0,
				'badge' => '',
			);
		};
		if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
			return array(
				$mk( __( 'Orders', 'manohara-menu-design-pro' ), wc_get_account_endpoint_url( 'orders' ), 'bag' ),
				$mk( __( 'Addresses', 'manohara-menu-design-pro' ), wc_get_account_endpoint_url( 'edit-address' ), 'map' ),
				$mk( __( 'Account details', 'manohara-menu-design-pro' ), wc_get_account_endpoint_url( 'edit-account' ), 'user' ),
			);
		}
		return array( $mk( __( 'Your profile', 'manohara-menu-design-pro' ), admin_url( 'profile.php' ), 'user' ) );
	}

	/**
	 * The login form (WordPress's, posting to wp-login.php, so Sarala's protection and limits apply)
	 * with Sarala Login Page's social buttons when it is active.
	 *
	 * @param string $id_base IDs prefix.
	 * @return string
	 */
	public static function login_form( $id_base ) {
		$redirect = is_singular() || is_front_page() ? get_permalink() : home_url( add_query_arg( array() ) );
		if ( function_exists( 'wc_get_page_permalink' ) && ! $redirect ) {
			$redirect = wc_get_page_permalink( 'myaccount' );
		}
		$form = wp_login_form(
			array(
				'echo'           => false,
				'redirect'       => $redirect ? $redirect : home_url( '/' ),
				'form_id'        => $id_base . '-login',
				'id_username'    => $id_base . '-user',
				'id_password'    => $id_base . '-pass',
				'id_remember'    => $id_base . '-remember',
				'id_submit'      => $id_base . '-submit',
				'label_username' => __( 'Email or username', 'manohara-menu-design-pro' ),
			)
		);
		if ( is_admin() ) {
			// Editor preview: inside the edit form, so a picture of the form only (no nested form, nothing sent).
			$form = str_replace( array( '<form', '</form>', ' name="', 'type="submit"' ), array( '<div', '</div>', ' data-name="', 'type="button"' ), (string) $form );
		}
		$h    = '<div class="mnhr-login">' . $form;
		$h   .= '<p class="mnhr-lost">' . self::a( wp_lostpassword_url(), 'mnhr-link' ) . esc_html__( 'Forgot your password?', 'manohara-menu-design-pro' ) . '</a></p>';
		if ( class_exists( 'SARALOPA_Buttons' ) && method_exists( 'SARALOPA_Buttons', 'render' ) ) {
			$h .= (string) SARALOPA_Buttons::render( $redirect ? esc_url_raw( $redirect ) : '', 'manohara-menu', __( 'or continue with', 'manohara-menu-design-pro' ) );
		}
		return $h . '</div>';
	}

	/*
	 * Admin.
	 */

	/**
	 * Ready mega menus are edited with the form, not the block editor.
	 *
	 * @param bool    $use  Use it.
	 * @param WP_Post $post Post.
	 * @return bool
	 */
	public static function no_block_editor( $use, $post ) {
		if ( $post && MNHP_Panels::TYPE === $post->post_type && '' !== self::design_of( $post->ID ) ) {
			return false;
		}
		return $use;
	}

	/**
	 * Classic screen without the content editor; the form's scripts.
	 */
	public static function edit_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which post is opened.
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! $id || MNHP_Panels::TYPE !== get_post_type( $id ) || '' === self::design_of( $id ) ) {
			return;
		}
		remove_post_type_support( MNHP_Panels::TYPE, 'editor' );
		remove_post_type_support( MNHP_Panels::TYPE, 'elementor' );
		add_filter( 'elementor/utils/is_post_support', '__return_false' );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/**
	 * Scripts of the form.
	 */
	public static function admin_assets() {
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'mnhp-items', MNHP_URL . 'assets/css/admin-items.css', array(), MNHP_VERSION );
		wp_enqueue_style( 'mnhp-panels', MNHP_URL . 'assets/css/mnhp-panels.css', array(), MNHP_VERSION );
		self::register();
		wp_enqueue_style( 'mnhp-ready' );
		wp_enqueue_script( 'mnhp-ready' );
		wp_enqueue_style( 'mnhp-admin-ready', MNHP_URL . 'assets/css/admin-ready.css', array( 'mnhp-ready' ), MNHP_VERSION );
		wp_enqueue_script( 'mnhp-items', MNHP_URL . 'assets/js/admin-items.js', array( 'jquery' ), MNHP_VERSION, true );
		wp_localize_script(
			'mnhp-items',
			'mnhpItems',
			array(
				'icons' => array_keys( MNHP_Icons::set() ),
				'svgs'  => MNHP_Icons::set(),
				'i18n'  => array(
					'choose' => __( 'Choose image', 'manohara-menu-design-pro' ),
					'use'    => __( 'Use this image', 'manohara-menu-design-pro' ),
					'remove' => __( 'Remove', 'manohara-menu-design-pro' ),
				),
			)
		);
		wp_enqueue_script( 'mnhp-admin-ready', MNHP_URL . 'assets/js/admin-ready.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker', 'mnhp-items' ), MNHP_VERSION, true );
		wp_localize_script(
			'mnhp-admin-ready',
			'mnhpReady',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'mnhp_ready_preview' ),
				'i18n'  => array(
					'remove' => __( 'Remove this?', 'manohara-menu-design-pro' ),
				),
			)
		);
	}

	/**
	 * Label in the list of mega menus.
	 *
	 * @param string[] $states States.
	 * @param WP_Post  $post   Post.
	 * @return string[]
	 */
	public static function post_state( $states, $post ) {
		if ( MNHP_Panels::TYPE === $post->post_type ) {
			$d = self::design_of( $post->ID );
			if ( '' !== $d ) {
				$states['mnhp_ready'] = sprintf(
					/* translators: %s: design name. */
					__( 'Ready design: %s', 'manohara-menu-design-pro' ),
					self::designs()[ $d ]['title']
				);
			}
		}
		return $states;
	}

	/**
	 * The form under the title.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function editor( $post ) {
		if ( MNHP_Panels::TYPE !== $post->post_type ) {
			return;
		}
		$design = self::design_of( $post->ID );
		if ( '' === $design ) {
			return;
		}
		$d       = self::data( $post->ID );
		$designs = self::designs();
		$spec    = $designs[ $design ];
		wp_nonce_field( 'mnhp_ready_save', 'mnhp_ready_nonce' );
		?>
		<div class="mnhr-editor" data-design="<?php echo esc_attr( $design ); ?>">
			<div class="mnhr-ed-top">
				<label><strong><?php esc_html_e( 'Design', 'manohara-menu-design-pro' ); ?></strong>
					<select name="mnhr_design" class="mnhr-ed-design">
						<?php foreach ( $designs as $k => $s ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $design, $k ); ?>><?php echo esc_html( $s['title'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><strong><?php esc_html_e( 'Animation', 'manohara-menu-design-pro' ); ?></strong>
					<select name="mnhr[motion]">
						<?php foreach ( self::motions() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $d['motion'], $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<div class="mnhr-ed-accent"><strong><?php esc_html_e( 'Accent colour', 'manohara-menu-design-pro' ); ?></strong>
					<input type="text" class="mnhr-color" name="mnhr[accent]" value="<?php echo esc_attr( $d['accent'] ); ?>" data-default-color="" />
				</div>
				<div class="mnhr-ed-accent"><strong><?php esc_html_e( 'Background colour', 'manohara-menu-design-pro' ); ?></strong>
					<input type="text" class="mnhr-color" name="mnhr[bg]" value="<?php echo esc_attr( isset( $d['bg'] ) ? $d['bg'] : '' ); ?>" data-default-color="" />
				</div>
				<div class="mnhr-ed-accent"><strong><?php esc_html_e( 'Text colour', 'manohara-menu-design-pro' ); ?></strong>
					<input type="text" class="mnhr-color" name="mnhr[text]" value="<?php echo esc_attr( isset( $d['text'] ) ? $d['text'] : '' ); ?>" data-default-color="" />
				</div>
			</div>
			<p class="description"><?php echo esc_html( $spec['desc'] ); ?> <?php esc_html_e( 'Change the texts, links, icons and pictures below; the layout and the animation are ready. Changing the design keeps your content.', 'manohara-menu-design-pro' ); ?></p>

			<h3 class="mnhr-ed-h"><?php esc_html_e( 'Live preview', 'manohara-menu-design-pro' ); ?> <button type="button" class="button button-small mnhr-replay"><?php esc_html_e( 'Play the animation again', 'manohara-menu-design-pro' ); ?></button></h3>
			<div class="mnhr-ed-preview"><div class="mnhp-panel mnhp-static mnhp-shadow"><div class="mnhp-panel-body"><?php echo self::render( $design, $d, (int) $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built. ?></div></div></div>

			<?php
			self::section_intro( $d, $design );
			self::section_groups( $d, $design, $spec );
			self::section_tiles( $d, $design, $spec );
			self::section_feature( $d, $design );
			self::section_footer( $d, $design );
			?>
			<template class="mnhr-tpl-item"><?php self::item_row( 'mnhr[groups][__g__][items][__i__]', self::blank_item() ); ?></template>
			<template class="mnhr-tpl-group"><?php self::group_box( 'mnhr[groups][__g__]', array( 'title' => '', 'items' => array( self::blank_item() ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short. ?></template>
			<template class="mnhr-tpl-tile"><?php self::tile_row( 'mnhr[tiles][__t__]', self::blank_item() ); ?></template>
		</div>
		<?php
	}

	/**
	 * Which sections a design shows (others stay in the form, hidden, so switching keeps them).
	 *
	 * @param string $section Section.
	 * @param string $design  Design.
	 * @return string
	 */
	private static function shown( $section, $design ) {
		$all = array();
		foreach ( self::designs() as $k => $s ) {
			if ( in_array( $section, $s['sections'], true ) || ( 'intro' === $section && in_array( 'account', $s['sections'], true ) ) ) {
				$all[] = $k;
			}
		}
		return ' data-for="' . esc_attr( implode( ' ', $all ) ) . '"' . ( in_array( $design, $all, true ) ? '' : ' hidden' );
	}

	/**
	 * Text input.
	 *
	 * @param string $name  Name.
	 * @param string $value Value.
	 * @param string $label Label.
	 * @param string $type  text, url or textarea.
	 */
	private static function input( $name, $value, $label, $type = 'text' ) {
		echo '<label class="mnhr-f"><span>' . esc_html( $label ) . '</span>';
		if ( 'textarea' === $type ) {
			echo '<textarea name="' . esc_attr( $name ) . '" rows="2">' . esc_textarea( $value ) . '</textarea>';
		} else {
			// Links stay plain text boxes: the browser would refuse to save the form over "#" or "/page" in an address box.
			$attrs = 'url' === $type ? ' inputmode="url" spellcheck="false" class="code" placeholder="https://"' : '';
			echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $attrs . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed attributes.
		}
		echo '</label>';
	}

	/**
	 * Image chooser (same as on menu items).
	 *
	 * @param string $name  Name.
	 * @param int    $value Attachment.
	 * @param string $label Label.
	 */
	private static function image( $name, $value, $label ) {
		?>
		<div class="mnhr-f"><span><?php echo esc_html( $label ); ?></span>
			<span class="mnhp-media"><input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo (int) $value; ?>" /><span class="mnhp-thumb"><?php echo $value ? wp_get_attachment_image( (int) $value, array( 48, 48 ) ) : ''; ?></span><button type="button" class="button mnhp-media-open"><?php esc_html_e( 'Choose', 'manohara-menu-design-pro' ); ?></button> <button type="button" class="button-link mnhp-media-clear"><?php esc_html_e( 'Remove', 'manohara-menu-design-pro' ); ?></button></span>
		</div>
		<?php
	}

	/**
	 * Intro.
	 *
	 * @param array  $d      Content.
	 * @param string $design Design.
	 */
	private static function section_intro( $d, $design ) {
		echo '<div class="mnhr-ed-sec"' . self::shown( 'intro', $design ) . '><h3 class="mnhr-ed-h">' . esc_html__( 'Introduction', 'manohara-menu-design-pro' ) . '</h3><div class="mnhr-row">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped in shown().
		self::input( 'mnhr[intro][title]', $d['intro']['title'], __( 'Title', 'manohara-menu-design-pro' ) );
		self::input( 'mnhr[intro][text]', $d['intro']['text'], __( 'Text', 'manohara-menu-design-pro' ), 'textarea' );
		self::input( 'mnhr[intro][button]', $d['intro']['button'], __( 'Button text (on the login design: the sign-up link)', 'manohara-menu-design-pro' ) );
		self::input( 'mnhr[intro][url]', $d['intro']['url'], __( 'Button link', 'manohara-menu-design-pro' ), 'url' );
		echo '</div></div>';
	}

	/**
	 * Groups of items.
	 *
	 * @param array  $d      Content.
	 * @param string $design Design.
	 * @param array  $spec   Design.
	 */
	private static function section_groups( $d, $design, $spec ) {
		echo '<div class="mnhr-ed-sec"' . self::shown( 'groups', $design ) . '><h3 class="mnhr-ed-h mnhr-groups-label">' . esc_html( isset( $spec['groups'] ) ? $spec['groups'] : __( 'Links', 'manohara-menu-design-pro' ) ) . '</h3><div class="mnhr-groups-list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped in shown().
		foreach ( $d['groups'] as $g => $group ) {
			self::group_box( 'mnhr[groups][' . (int) $g . ']', $group );
		}
		echo '</div><button type="button" class="button mnhr-add-group">' . esc_html__( '+ Add a group', 'manohara-menu-design-pro' ) . '</button></div>';
	}

	/**
	 * One group.
	 *
	 * @param string $base  Name base.
	 * @param array  $group Group.
	 */
	private static function group_box( $base, $group ) {
		echo '<div class="mnhr-group-box"><div class="mnhr-group-top"><span class="mnhr-handle dashicons dashicons-move" aria-hidden="true"></span>';
		self::input( $base . '[title]', $group['title'], __( 'Group title', 'manohara-menu-design-pro' ) );
		echo '<button type="button" class="button-link mnhr-del-group">' . esc_html__( 'Remove group', 'manohara-menu-design-pro' ) . '</button></div><div class="mnhr-items">';
		foreach ( $group['items'] as $i => $it ) {
			self::item_row( $base . '[items][' . (int) $i . ']', $it );
		}
		echo '</div><button type="button" class="button button-small mnhr-add-item">' . esc_html__( '+ Add a link', 'manohara-menu-design-pro' ) . '</button></div>';
	}

	/**
	 * One item.
	 *
	 * @param string $base Name base.
	 * @param array  $it   Item.
	 */
	private static function item_row( $base, $it ) {
		echo '<div class="mnhr-item-row"><span class="mnhr-handle dashicons dashicons-menu" aria-hidden="true"></span><div class="mnhr-row">';
		self::input( $base . '[title]', $it['title'], __( 'Name', 'manohara-menu-design-pro' ) );
		self::input( $base . '[text]', $it['text'], __( 'Short text', 'manohara-menu-design-pro' ) );
		self::input( $base . '[url]', $it['url'], __( 'Link', 'manohara-menu-design-pro' ), 'url' );
		echo '<label class="mnhr-f"><span>' . esc_html__( 'Icon', 'manohara-menu-design-pro' ) . '</span><span class="mnhp-icon-pick"><input type="text" class="mnhp-icon-value code" name="' . esc_attr( $base . '[icon]' ) . '" value="' . esc_attr( $it['icon'] ) . '" placeholder="svg:star" /><button type="button" class="button mnhp-icon-open">' . esc_html__( 'Choose', 'manohara-menu-design-pro' ) . '</button></span></label>';
		self::image( $base . '[image]', (int) $it['image'], __( 'Picture', 'manohara-menu-design-pro' ) );
		self::input( $base . '[badge]', $it['badge'], __( 'Badge', 'manohara-menu-design-pro' ) );
		echo '</div><button type="button" class="mnhr-del-item" aria-label="' . esc_attr__( 'Remove this link', 'manohara-menu-design-pro' ) . '">×</button></div>';
	}

	/**
	 * Picture tiles.
	 *
	 * @param array  $d      Content.
	 * @param string $design Design.
	 * @param array  $spec   Design.
	 */
	private static function section_tiles( $d, $design, $spec ) {
		echo '<div class="mnhr-ed-sec"' . self::shown( 'tiles', $design ) . '><h3 class="mnhr-ed-h">' . esc_html( isset( $spec['tiles'] ) ? $spec['tiles'] : __( 'Picture tiles', 'manohara-menu-design-pro' ) ) . '</h3><div class="mnhr-tiles-list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped in shown().
		foreach ( $d['tiles'] as $t => $tile ) {
			self::tile_row( 'mnhr[tiles][' . (int) $t . ']', $tile );
		}
		echo '</div><button type="button" class="button mnhr-add-tile">' . esc_html__( '+ Add a picture', 'manohara-menu-design-pro' ) . '</button></div>';
	}

	/**
	 * One tile.
	 *
	 * @param string $base Name base.
	 * @param array  $t    Tile.
	 */
	private static function tile_row( $base, $t ) {
		echo '<div class="mnhr-item-row mnhr-tile-row"><span class="mnhr-handle dashicons dashicons-menu" aria-hidden="true"></span><div class="mnhr-row">';
		self::image( $base . '[image]', (int) $t['image'], __( 'Picture', 'manohara-menu-design-pro' ) );
		self::input( $base . '[title]', $t['title'], __( 'Caption', 'manohara-menu-design-pro' ) );
		self::input( $base . '[text]', $t['text'], __( 'Small text', 'manohara-menu-design-pro' ) );
		self::input( $base . '[url]', $t['url'], __( 'Link', 'manohara-menu-design-pro' ), 'url' );
		self::input( $base . '[badge]', $t['badge'], __( 'Badge', 'manohara-menu-design-pro' ) );
		echo '</div><button type="button" class="mnhr-del-item" aria-label="' . esc_attr__( 'Remove this picture', 'manohara-menu-design-pro' ) . '">×</button></div>';
	}

	/**
	 * Featured card.
	 *
	 * @param array  $d      Content.
	 * @param string $design Design.
	 */
	private static function section_feature( $d, $design ) {
		echo '<div class="mnhr-ed-sec"' . self::shown( 'feature', $design ) . '><h3 class="mnhr-ed-h">' . esc_html__( 'Featured card', 'manohara-menu-design-pro' ) . '</h3><div class="mnhr-row">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped in shown().
		self::image( 'mnhr[feature][image]', $d['feature']['image'], __( 'Picture', 'manohara-menu-design-pro' ) );
		self::input( 'mnhr[feature][eyebrow]', $d['feature']['eyebrow'], __( 'Small label', 'manohara-menu-design-pro' ) );
		self::input( 'mnhr[feature][title]', $d['feature']['title'], __( 'Title', 'manohara-menu-design-pro' ) );
		self::input( 'mnhr[feature][text]', $d['feature']['text'], __( 'Text', 'manohara-menu-design-pro' ), 'textarea' );
		self::input( 'mnhr[feature][button]', $d['feature']['button'], __( 'Link text', 'manohara-menu-design-pro' ) );
		self::input( 'mnhr[feature][url]', $d['feature']['url'], __( 'Link', 'manohara-menu-design-pro' ), 'url' );
		echo '</div><p class="description">' . esc_html__( 'Leave the title and picture empty to hide the card.', 'manohara-menu-design-pro' ) . '</p></div>';
	}

	/**
	 * Strip at the bottom.
	 *
	 * @param array  $d      Content.
	 * @param string $design Design.
	 */
	private static function section_footer( $d, $design ) {
		echo '<div class="mnhr-ed-sec"' . self::shown( 'footer', $design ) . '><h3 class="mnhr-ed-h">' . esc_html__( 'Bottom strip', 'manohara-menu-design-pro' ) . '</h3><div class="mnhr-row">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped in shown().
		self::input( 'mnhr[footer][text]', $d['footer']['text'], __( 'Text', 'manohara-menu-design-pro' ) );
		self::input( 'mnhr[footer][link]', $d['footer']['link'], __( 'Link text', 'manohara-menu-design-pro' ) );
		self::input( 'mnhr[footer][url]', $d['footer']['url'], __( 'Link', 'manohara-menu-design-pro' ), 'url' );
		echo '</div></div>';
	}

	/**
	 * Posted form, cleaned.
	 *
	 * @return array
	 */
	private static function posted() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Callers verify the nonce; clean() sanitizes every value.
		return self::clean( isset( $_POST['mnhr'] ) && is_array( $_POST['mnhr'] ) ? wp_unslash( $_POST['mnhr'] ) : array() );
	}

	/**
	 * Save the form.
	 *
	 * @param int     $id   Post.
	 * @param WP_Post $post Post.
	 */
	public static function save( $id, $post ) {
		unset( $post );
		if ( ! isset( $_POST['mnhp_ready_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mnhp_ready_nonce'] ) ), 'mnhp_ready_save' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) ) {
			return;
		}
		$design = isset( $_POST['mnhr_design'] ) ? sanitize_key( wp_unslash( $_POST['mnhr_design'] ) ) : '';
		if ( isset( self::designs()[ $design ] ) ) {
			update_post_meta( $id, self::META_DESIGN, $design );
		}
		update_post_meta( $id, self::META_DATA, self::posted() );
	}

	/**
	 * Live preview of the form.
	 */
	public static function ajax_preview() {
		check_ajax_referer( 'mnhp_ready_preview', 'nonce' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_send_json_error( null, 403 );
		}
		$design = isset( $_POST['mnhr_design'] ) ? sanitize_key( wp_unslash( $_POST['mnhr_design'] ) ) : '';
		if ( ! isset( self::designs()[ $design ] ) ) {
			wp_send_json_error();
		}
		self::$previewing = true;
		wp_send_json_success( array( 'html' => self::render( $design, self::posted(), 1 ) ) );
	}

	/**
	 * Create a ready mega menu from the picker.
	 *
	 * @param string $design Design.
	 * @param string $title  Title.
	 * @return int|WP_Error
	 */
	/**
	 * Switch an existing mega menu to a ready design.
	 *
	 * @param int    $id     Mega menu.
	 * @param string $design Design.
	 * @return true|WP_Error
	 */
	public static function convert( $id, $design ) {
		if ( ! isset( self::designs()[ $design ] ) ) {
			return new WP_Error( 'mnhp_design', __( 'Unknown design.', 'manohara-menu-design-pro' ) );
		}
		update_post_meta( $id, self::META_DESIGN, $design );
		update_post_meta( $id, self::META_DATA, self::sample( $design ) );
		// Elementor would otherwise keep drawing its own version of this mega menu.
		delete_post_meta( $id, '_elementor_edit_mode' );
		return true;
	}

	/**
	 * New mega menu from a ready design.
	 *
	 * @param string $design Design.
	 * @param string $title  Name.
	 * @return int|WP_Error
	 */
	public static function create( $design, $title ) {
		$designs = self::designs();
		if ( ! isset( $designs[ $design ] ) ) {
			return new WP_Error( 'mnhp_design', __( 'Unknown design.', 'manohara-menu-design-pro' ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'   => MNHP_Panels::TYPE,
				'post_status' => 'draft',
				'post_title'  => '' !== $title ? $title : $designs[ $design ]['title'],
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			update_post_meta( $id, self::META_DESIGN, $design );
			update_post_meta( $id, self::META_DATA, self::sample( $design ) );
			if ( in_array( $design, array( 'editorial', 'minimal', 'outline', 'spotlight' ), true ) ) {
				update_post_meta(
					$id,
					MNHP_Panels::META,
					array(
						'width'    => 'spotlight' === $design ? 'content' : 'full',
						'width_px' => 1200,
						'align'    => 'center',
						'shadow'   => 1,
						'mobile'   => 0,
					)
				);
			}
		}
		return $id;
	}
}
