<?php
/**
 * Login / Register Form: front-end login and (when the site allows it) registration,
 * with a lost password link, redirect after login and a message for people who are logged in.
 * The forms are handled by LGAE_Posts_Requests::handle_auth() (nonce, honeypot, IP rate limit).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/extensions/posts-requests.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

/**
 * Login / Register widget.
 */
class LGAE_Widget_Login_Register extends LGAE_Widget {

	const LGAE_KEY = 'login-register';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-lock-user';
	}

	/**
	 * Depends on who is looking and on the nonce, so Elementor must not cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_forms', array( 'label' => __( 'Forms', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'show_register',
			array(
				'label'        => __( 'Registration form', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => get_option( 'users_can_register' ) ? '' : __( 'Shown only when "Anyone can register" is ticked in Settings → General.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'first',
			array(
				'label'     => __( 'Show first', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'login',
				'options'   => array(
					'login'    => __( 'Login', 'laghavi-addons-for-elementor' ),
					'register' => __( 'Registration', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'show_register' => 'yes' ),
			)
		);
		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Form titles', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'login_title',
			array(
				'label'     => __( 'Login title', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Welcome back', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_title' => 'yes' ),
			)
		);
		$this->add_control(
			'register_title',
			array(
				'label'     => __( 'Registration title', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Create an account', 'laghavi-addons-for-elementor' ),
				'condition' => array(
					'show_title'    => 'yes',
					'show_register' => 'yes',
				),
			)
		);
		$this->add_control(
			'user_label',
			array(
				'label'     => __( 'Username label', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Username or email', 'laghavi-addons-for-elementor' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'pass_label',
			array(
				'label'   => __( 'Password label', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Password', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'show_remember',
			array(
				'label'        => __( '"Remember me" box', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'login_button',
			array(
				'label'   => __( 'Login button', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Log in', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'show_lost',
			array(
				'label'        => __( '"Lost your password?" link', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_toggle',
			array(
				'label'        => __( 'Show / hide password button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_register',
			array(
				'label'     => __( 'Registration', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'show_register' => 'yes' ),
			)
		);
		$this->add_control(
			'reg_username',
			array(
				'label'        => __( 'Ask for a username', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'If off, the username is made from the email address.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'reg_password',
			array(
				'label'        => __( 'Let people choose a password', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'If off, WordPress emails a link to set the password.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'reg_autologin',
			array(
				'label'        => __( 'Log in right after registering', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'reg_password' => 'yes' ),
			)
		);
		$this->add_control(
			'reg_terms',
			array(
				'label'        => __( 'Ask to accept the terms', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'terms_text',
			array(
				'label'     => __( 'Terms text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'I accept the terms and the privacy policy', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'reg_terms' => 'yes' ),
			)
		);
		$this->add_control(
			'terms_link',
			array(
				'label'       => __( 'Terms page', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'condition'   => array( 'reg_terms' => 'yes' ),
			)
		);
		$this->add_control(
			'register_button',
			array(
				'label'   => __( 'Registration button', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Create account', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_after', array( 'label' => __( 'After login', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'redirect',
			array(
				'label'   => __( 'Then go to', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'stay',
				'options' => array(
					'stay'   => __( 'The same page', 'laghavi-addons-for-elementor' ),
					'home'   => __( 'The home page', 'laghavi-addons-for-elementor' ),
					'custom' => __( 'Another page', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'redirect_url',
			array(
				'label'       => __( 'Page address', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => home_url( '/my-account/' ),
				'description' => __( 'Must be on this website.', 'laghavi-addons-for-elementor' ),
				'options'     => false,
				'condition'   => array( 'redirect' => 'custom' ),
			)
		);
		$this->add_control(
			'logged_in',
			array(
				'label'       => __( 'For people who are logged in', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'message',
				'options'     => array(
					'message' => __( 'Show "You are logged in"', 'laghavi-addons-for-elementor' ),
					'nothing' => __( 'Show nothing', 'laghavi-addons-for-elementor' ),
				),
				'description' => __( 'In the editor the forms are always shown so you can style them.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'box_width',
			array(
				'label'      => __( 'Most width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 260,
						'max' => 900,
					),
				),
				'default'    => array(
					'size' => 440,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-login-register' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'box_align',
			array(
				'label'     => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'auto',
				'options'   => array(
					'0 auto 0 0' => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'auto'       => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'0 0 0 auto' => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-login-register' => 'margin: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'box_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-login-register' => '--lgae-bg: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'box_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-login-register' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'box_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 18,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-login-register' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgae-login-register',
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1f2937',
				'selectors' => array( '{{WRAPPER}} .lgae-login-register' => '--lgae-text: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-login-register__title',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_type',
				'label'    => __( 'Label font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-login-register__label',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_field_style',
			array(
				'label' => __( 'Fields and button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$colours = array(
			'field_bg'     => array( __( 'Field background', 'laghavi-addons-for-elementor' ), '#f9fafb', '--lgae-field-bg' ),
			'field_border' => array( __( 'Field border', 'laghavi-addons-for-elementor' ), '#d1d5db', '--lgae-field-border' ),
			'accent'       => array( __( 'Button and focus colour', 'laghavi-addons-for-elementor' ), '#e2156b', '--lgae-accent' ),
			'button_text'  => array( __( 'Button text', 'laghavi-addons-for-elementor' ), '#ffffff', '--lgae-button-text' ),
			'link_color'   => array( __( 'Links and tabs', 'laghavi-addons-for-elementor' ), '#1b1449', '--lgae-link' ),
		);
		foreach ( $colours as $k => $c ) {
			$this->add_control(
				$k,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::COLOR,
					'default'   => $c[1],
					'selectors' => array( '{{WRAPPER}} .lgae-login-register' => $c[2] . ': {{VALUE}};' ),
				)
			);
		}
		$this->add_control(
			'field_radius',
			array(
				'label'      => __( 'Field and button roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 30 ) ),
				'default'    => array(
					'size' => 10,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-login-register' => '--lgae-field-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_type',
				'label'    => __( 'Button font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-login-register__submit',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Message for a result code from the form handler.
	 *
	 * @param string $code Code.
	 * @return array [ text, is_error ] or empty.
	 */
	private static function message( $code ) {
		$m = array(
			'login_failed'   => array( __( 'That did not work. Please check your details and try again.', 'laghavi-addons-for-elementor' ), true ),
			'too_many'       => array( __( 'Too many tries. Please wait a few minutes and try again.', 'laghavi-addons-for-elementor' ), true ),
			'expired'        => array( __( 'The form expired. Please try again.', 'laghavi-addons-for-elementor' ), true ),
			'reg_closed'     => array( __( 'Registration is closed.', 'laghavi-addons-for-elementor' ), true ),
			'reg_failed'     => array( __( 'We could not create the account. The details may already be in use, or something is missing.', 'laghavi-addons-for-elementor' ), true ),
			'reg_email'      => array( __( 'Please enter a valid email address.', 'laghavi-addons-for-elementor' ), true ),
			'reg_pass'       => array( __( 'Passwords must match and be at least 8 characters long.', 'laghavi-addons-for-elementor' ), true ),
			'reg_terms'      => array( __( 'Please accept the terms to continue.', 'laghavi-addons-for-elementor' ), true ),
			'reg_done'       => array( __( 'Thank you! Please check your email for a link to set your password.', 'laghavi-addons-for-elementor' ), false ),
			'reg_done_login' => array( __( 'Your account is ready. You can log in now.', 'laghavi-addons-for-elementor' ), false ),
		);
		return isset( $m[ $code ] ) ? $m[ $code ] : array();
	}

	/**
	 * Hidden fields shared by both forms.
	 *
	 * @param string $action login|register.
	 */
	private function hidden_fields( $action ) {
		$id = $this->get_id();
		echo '<input type="hidden" name="lgae_auth" value="' . esc_attr( $action ) . '" />';
		echo '<input type="hidden" name="lgae_el" value="' . esc_attr( $id ) . '" />';
		echo '<input type="hidden" name="lgae_doc" value="' . esc_attr( LGAE_Posts_Requests::document_id() ) . '" />';
		echo '<input type="hidden" name="lgae_nonce" value="' . esc_attr( wp_create_nonce( 'lgae_auth_' . $action . '_' . $id ) ) . '" />';
		// Page to come back to after the form is handled.
		echo '<input type="hidden" name="lgae_back" value="' . esc_url( remove_query_arg( array( 'lgae-auth', 'lgae-form' ) ) ) . '" />';
		// Honeypot: hidden from people, bots tend to fill it in.
		echo '<div class="lgae-login-register__hp" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'laghavi-addons-for-elementor' ) . ' <input type="text" name="lgae_website" value="" tabindex="-1" autocomplete="off" /></label></div>';
	}

	/**
	 * Password field with an optional show / hide button.
	 *
	 * @param string $id    Field ID.
	 * @param string $name  Field name.
	 * @param string $label Label.
	 * @param string $auto  Autocomplete value.
	 * @param bool   $eye   Show / hide button.
	 */
	private static function password_field( $id, $name, $label, $auto, $eye ) {
		echo '<p class="lgae-login-register__field"><label class="lgae-login-register__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		echo '<span class="lgae-login-register__pass"><input class="lgae-login-register__input" type="password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" autocomplete="' . esc_attr( $auto ) . '" required' . ( 'new-password' === $auto ? ' minlength="8"' : '' ) . ' />';
		if ( $eye ) {
			echo '<button type="button" class="lgae-login-register__eye" aria-controls="' . esc_attr( $id ) . '" aria-pressed="false" aria-label="' . esc_attr__( 'Show password', 'laghavi-addons-for-elementor' ) . '"><svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 5C6.5 5 2.7 9.2 1.5 12c1.2 2.8 5 7 10.5 7s9.3-4.2 10.5-7C21.3 9.2 17.5 5 12 5Zm0 11.5A4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 0 1 0 9Zm0-7a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z"/></svg></button>';
		}
		echo '</span></p>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$id       = $this->get_id();
		$uid      = 'lgae-lr-' . $id;
		$editing  = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
		$can_reg  = (bool) get_option( 'users_can_register' );
		$show_reg = $can_reg && 'yes' === $s['show_register'];

		if ( is_user_logged_in() && ! $editing ) {
			if ( 'nothing' === $s['logged_in'] ) {
				return;
			}
			$user = wp_get_current_user();
			echo '<div class="lgae-login-register lgae-login-register--in">';
			/* translators: %s: the person's display name. */
			echo '<p class="lgae-login-register__hello">' . esc_html( sprintf( __( 'You are logged in as %s.', 'laghavi-addons-for-elementor' ), $user->display_name ) ) . '</p>';
			$here = get_permalink();
			echo '<a class="lgae-login-register__submit" href="' . esc_url( wp_logout_url( $here ? $here : home_url( '/' ) ) ) . '">' . esc_html__( 'Log out', 'laghavi-addons-for-elementor' ) . '</a>';
			echo '</div>';
			return;
		}

		// Result of the last post, for this form only.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only reads which message to show.
		$code = isset( $_GET['lgae-auth'], $_GET['lgae-form'] ) && sanitize_key( wp_unslash( $_GET['lgae-form'] ) ) === $id ? sanitize_key( wp_unslash( $_GET['lgae-auth'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$msg   = $code ? self::message( $code ) : array();
		$first = $show_reg && 'register' === $s['first'] ? 'register' : 'login';
		if ( $code && 0 === strpos( $code, 'reg_' ) && 'reg_done_login' !== $code && $show_reg ) {
			$first = 'register';
		}
		if ( in_array( $code, array( 'reg_done_login', 'login_failed' ), true ) ) {
			$first = 'login';
		}
		$eye = 'yes' === $s['show_toggle'];

		echo '<div class="lgae-login-register" id="lgae-auth-' . esc_attr( $id ) . '">';
		if ( $editing && ! LGAE_Posts_Requests::active() ) {
			echo '<p class="lgae-login-register__note">' . esc_html__( 'Turn on the "Load more, filters and front-end login" extension (Laghavi Addons → Widgets) so this form can log people in.', 'laghavi-addons-for-elementor' ) . '</p>';
		}
		if ( $editing && 'yes' === $s['show_register'] && ! $can_reg ) {
			echo '<p class="lgae-login-register__note">' . esc_html__( 'The registration form is hidden because "Anyone can register" is off in Settings → General.', 'laghavi-addons-for-elementor' ) . '</p>';
		}
		if ( $show_reg ) {
			echo '<div class="lgae-login-register__tabs" role="tablist">';
			foreach ( array(
				'login'    => __( 'Log in', 'laghavi-addons-for-elementor' ),
				'register' => __( 'Register', 'laghavi-addons-for-elementor' ),
			) as $k => $label ) {
				$on = $first === $k;
				echo '<button type="button" role="tab" class="lgae-login-register__tab" id="' . esc_attr( $uid . '-tab-' . $k ) . '" aria-controls="' . esc_attr( $uid . '-' . $k ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $on ? '0' : '-1' ) . '">' . esc_html( $label ) . '</button>';
			}
			echo '</div>';
		}
		if ( $msg ) {
			echo '<p class="lgae-login-register__msg' . ( $msg[1] ? ' is-error' : ' is-ok' ) . '" role="' . ( $msg[1] ? 'alert' : 'status' ) . '">' . esc_html( $msg[0] ) . '</p>';
		}
		$action = remove_query_arg( array( 'lgae-auth', 'lgae-form' ) );

		/* Login */
		echo '<form class="lgae-login-register__form" id="' . esc_attr( $uid . '-login' ) . '" method="post" action="' . esc_url( $action ) . '"' . ( $show_reg ? ' role="tabpanel" aria-labelledby="' . esc_attr( $uid . '-tab-login' ) . '"' : '' ) . ( 'login' !== $first ? ' hidden' : '' ) . '>';
		if ( 'yes' === $s['show_title'] && '' !== (string) $s['login_title'] ) {
			echo '<h3 class="lgae-login-register__title">' . esc_html( $s['login_title'] ) . '</h3>';
		}
		$this->hidden_fields( 'login' );
		echo '<p class="lgae-login-register__field"><label class="lgae-login-register__label" for="' . esc_attr( $uid ) . '-user">' . esc_html( $s['user_label'] ) . '</label>';
		echo '<input class="lgae-login-register__input" type="text" id="' . esc_attr( $uid ) . '-user" name="lgae_user" autocomplete="username" autocapitalize="off" spellcheck="false" required /></p>';
		self::password_field( $uid . '-pass', 'lgae_pass', $s['pass_label'], 'current-password', $eye );
		echo '<div class="lgae-login-register__row">';
		if ( 'yes' === $s['show_remember'] ) {
			echo '<label class="lgae-login-register__check"><input type="checkbox" name="lgae_remember" value="1" /> ' . esc_html__( 'Remember me', 'laghavi-addons-for-elementor' ) . '</label>';
		}
		if ( 'yes' === $s['show_lost'] ) {
			echo '<a class="lgae-login-register__lost" href="' . esc_url( wp_lostpassword_url( get_permalink() ) ) . '">' . esc_html__( 'Lost your password?', 'laghavi-addons-for-elementor' ) . '</a>';
		}
		echo '</div>';
		echo '<button type="submit" class="lgae-login-register__submit">' . esc_html( $s['login_button'] ) . '</button>';
		echo '</form>';

		/* Registration */
		if ( $show_reg ) {
			echo '<form class="lgae-login-register__form" id="' . esc_attr( $uid . '-register' ) . '" method="post" action="' . esc_url( $action ) . '" role="tabpanel" aria-labelledby="' . esc_attr( $uid . '-tab-register' ) . '"' . ( 'register' !== $first ? ' hidden' : '' ) . '>';
			if ( 'yes' === $s['show_title'] && '' !== (string) $s['register_title'] ) {
				echo '<h3 class="lgae-login-register__title">' . esc_html( $s['register_title'] ) . '</h3>';
			}
			$this->hidden_fields( 'register' );
			if ( 'yes' === $s['reg_username'] ) {
				echo '<p class="lgae-login-register__field"><label class="lgae-login-register__label" for="' . esc_attr( $uid ) . '-ruser">' . esc_html__( 'Username', 'laghavi-addons-for-elementor' ) . '</label>';
				echo '<input class="lgae-login-register__input" type="text" id="' . esc_attr( $uid ) . '-ruser" name="lgae_user" autocomplete="username" autocapitalize="off" spellcheck="false" required /></p>';
			}
			echo '<p class="lgae-login-register__field"><label class="lgae-login-register__label" for="' . esc_attr( $uid ) . '-email">' . esc_html__( 'Email', 'laghavi-addons-for-elementor' ) . '</label>';
			echo '<input class="lgae-login-register__input" type="email" id="' . esc_attr( $uid ) . '-email" name="lgae_email" autocomplete="email" required /></p>';
			if ( 'yes' === $s['reg_password'] ) {
				self::password_field( $uid . '-rpass', 'lgae_pass', $s['pass_label'], 'new-password', $eye );
				self::password_field( $uid . '-rpass2', 'lgae_pass2', __( 'Repeat password', 'laghavi-addons-for-elementor' ), 'new-password', false );
			}
			if ( 'yes' === $s['reg_terms'] ) {
				$text = esc_html( $s['terms_text'] );
				if ( ! empty( $s['terms_link']['url'] ) ) {
					$text = '<a href="' . esc_url( $s['terms_link']['url'] ) . '" target="_blank" rel="noopener">' . $text . '</a>';
				}
				echo '<p class="lgae-login-register__field"><label class="lgae-login-register__check"><input type="checkbox" name="lgae_terms" value="1" required /> ' . $text . '</label></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			}
			echo '<button type="submit" class="lgae-login-register__submit">' . esc_html( $s['register_button'] ) . '</button>';
			echo '</form>';
		}
		echo '</div>';
	}
}
