<?php
/**
 * My Account: the WooCommerce account area with styled tabs or side navigation, and WooCommerce's
 * login (and registration) form for visitors who are not logged in.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * My Account widget.
 */
class LGAEP_Widget_My_Account extends LGAE_Woo_Widget {

	const LGAE_KEY = 'my-account';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-my-account';
	}

	/**
	 * The output depends on the visitor.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-pro-for-elementor/';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => __( 'Account area', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Menu', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'side',
				'options' => array(
					'side' => __( 'On the side', 'laghavi-addons-pro-for-elementor' ),
					'tabs' => __( 'Tabs on top', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->sw( 'icons', __( 'Icons in the menu', 'laghavi-addons-pro-for-elementor' ), 'yes' );
		$this->sw( 'greeting', __( 'Greeting with picture', 'laghavi-addons-pro-for-elementor' ), 'yes' );
		$this->add_control(
			'greeting_text',
			array(
				'label'       => __( 'Greeting', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				/* translators: keep {name}: it becomes the customer's name. */
				'default'     => __( 'Hello, {name}', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( '{name} becomes the customer\'s name.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'greeting' => 'yes' ),
			)
		);
		$items = function_exists( 'wc_get_account_menu_items' ) ? wc_get_account_menu_items() : array();
		$this->add_control(
			'hide_items',
			array(
				'label'       => __( 'Hide menu items', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $items,
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'logged_out',
			array(
				'label'     => __( 'Visitors who are not logged in see', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'login',
				'options'   => array(
					'login'   => __( 'The login form (and registration, if allowed)', 'laghavi-addons-pro-for-elementor' ),
					'nothing' => __( 'Nothing', 'laghavi-addons-pro-for-elementor' ),
				),
				'separator' => 'before',
			)
		);
		$this->sw( 'preview_logged_out', __( 'Preview the login form while editing', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_nav_style',
			array(
				'label' => __( 'Menu', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->slider( 'nav_width', __( 'Menu width', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-nav-w: {{SIZE}}{{UNIT}};' ), 420, array( 'condition' => array( 'layout' => 'side' ) ) );
		$this->colour( 'nav_bg', __( 'Menu background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-nav-bg: {{VALUE}};' ) );
		$this->colour( 'nav_color', __( 'Item colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-item: {{VALUE}};' ) );
		$this->colour( 'nav_active_bg', __( 'Current item background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-active-bg: {{VALUE}};' ) );
		$this->colour( 'nav_active', __( 'Current item colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-active: {{VALUE}};' ) );
		$this->typo( 'nav_type', __( 'Item font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-my-account__link' );
		$this->slider( 'nav_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-radius: {{SIZE}}{{UNIT}};' ), 30 );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_content_style',
			array(
				'label' => __( 'Content', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'panel_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-panel-bg: {{VALUE}};' ) );
		$this->colour( 'text_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-text: {{VALUE}};' ) );
		$this->colour( 'accent', __( 'Buttons and links', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}}' => '--lgaep-ma-accent: {{VALUE}};' ) );
		$this->typo( 'content_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-my-account__content, {{WRAPPER}} .lgaep-my-account__login' );
		$this->padding( 'panel_pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-my-account__content' );
		$this->end_controls_section();
	}

	/**
	 * Small line icon per account endpoint.
	 *
	 * @param string $endpoint Endpoint.
	 * @return string
	 */
	private static function icon( $endpoint ) {
		$paths = array(
			'dashboard'       => 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
			'orders'          => 'M6 3h12l1 18H5L6 3zm3 4a3 3 0 0 0 6 0',
			'downloads'       => 'M12 4v11m0 0l-4-4m4 4l4-4M5 20h14',
			'edit-address'    => 'M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11zm0-8a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
			'payment-methods' => 'M3 6h18v12H3zM3 10h18',
			'edit-account'    => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-8 9a8 8 0 0 1 16 0',
			'customer-logout' => 'M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10',
		);
		$d = isset( $paths[ $endpoint ] ) ? $paths[ $endpoint ] : 'M5 12h14M12 5l7 7-7 7';
		return '<svg class="lgaep-my-account__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="' . esc_attr( $d ) . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	/**
	 * Address of an account page: on the account page itself WooCommerce's own address,
	 * on any other page the same endpoint on this page.
	 *
	 * @param string $endpoint Endpoint.
	 * @return string
	 */
	private static function endpoint_url( $endpoint ) {
		if ( 'customer-logout' === $endpoint ) {
			return wc_logout_url();
		}
		$here = is_page() ? (int) get_queried_object_id() : 0;
		$base = ( $here && wc_get_page_id( 'myaccount' ) !== $here ) ? get_permalink( $here ) : wc_get_page_permalink( 'myaccount' );
		if ( 'dashboard' === $endpoint ) {
			return $base;
		}
		return wc_get_endpoint_url( $endpoint, '', $base );
	}

	/**
	 * Login or registration (WooCommerce's own forms and handlers).
	 *
	 * @param array $s Settings.
	 */
	private function render_logged_out( $s ) {
		if ( 'nothing' === $s['logged_out'] && ! self::in_editor() ) {
			return;
		}
		echo '<div class="lgaep-my-account lgaep-my-account--login"><div class="lgaep-my-account__login woocommerce">';
		if ( class_exists( 'WC_Shortcode_My_Account' ) && ! is_user_logged_in() ) {
			WC_Shortcode_My_Account::output( array() );
		} else {
			// Editor preview for a logged-in designer.
			wc_get_template( 'myaccount/form-login.php' );
		}
		echo '</div></div>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		if ( ! function_exists( 'wc_get_account_menu_items' ) ) {
			return;
		}
		$s = $this->get_settings_for_display();
		if ( ! is_user_logged_in() || ( 'yes' === $s['preview_logged_out'] && self::in_editor() ) ) {
			$this->render_logged_out( $s );
			return;
		}
		$user    = wp_get_current_user();
		$items   = wc_get_account_menu_items();
		$hide    = is_array( $s['hide_items'] ) ? $s['hide_items'] : array();
		$current = WC()->query->get_current_endpoint();
		$current = '' === $current ? 'dashboard' : $current;
		$layout  = 'tabs' === $s['layout'] ? 'tabs' : 'side';

		echo '<div class="lgaep-my-account lgaep-my-account--' . esc_attr( $layout ) . ' woocommerce">';
		echo '<nav class="lgaep-my-account__nav" aria-label="' . esc_attr__( 'Account pages', 'laghavi-addons-pro-for-elementor' ) . '">';
		if ( 'yes' === $s['greeting'] && 'side' === $layout ) {
			$text = str_replace( '{name}', '' !== $user->first_name ? $user->first_name : $user->display_name, (string) $s['greeting_text'] );
			echo '<div class="lgaep-my-account__hello">' . get_avatar( $user->ID, 48, '', '', array( 'class' => 'lgaep-my-account__avatar' ) ) . '<span>' . esc_html( $text ) . '</span></div>';
		}
		echo '<ul class="lgaep-my-account__menu">';
		foreach ( $items as $endpoint => $label ) {
			if ( in_array( $endpoint, $hide, true ) ) {
				continue;
			}
			$is = $endpoint === $current || ( 'orders' === $endpoint && 'view-order' === $current );
			echo '<li class="lgaep-my-account__entry lgaep-my-account__entry--' . esc_attr( $endpoint ) . '"><a class="lgaep-my-account__link" href="' . esc_url( self::endpoint_url( $endpoint ) ) . '"' . ( $is ? ' aria-current="page"' : '' ) . '>';
			if ( 'yes' === $s['icons'] ) {
				echo self::icon( $endpoint ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in icon().
			}
			echo '<span>' . esc_html( $label ) . '</span></a></li>';
		}
		echo '</ul></nav>';
		echo '<div class="lgaep-my-account__content">';
		if ( 'yes' === $s['greeting'] && 'tabs' === $layout ) {
			$text = str_replace( '{name}', '' !== $user->first_name ? $user->first_name : $user->display_name, (string) $s['greeting_text'] );
			echo '<p class="lgaep-my-account__hello lgaep-my-account__hello--inline">' . get_avatar( $user->ID, 40, '', '', array( 'class' => 'lgaep-my-account__avatar' ) ) . '<span>' . esc_html( $text ) . '</span></p>';
		}
		if ( function_exists( 'woocommerce_output_all_notices' ) ) {
			woocommerce_output_all_notices();
		}
		/**
		 * WooCommerce's own account content (dashboard, orders, addresses …) for the endpoint being viewed.
		 */
		do_action( 'woocommerce_account_content' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
		echo '</div></div>';
	}
}
