<?php
/**
 * Protected Content: show content only with a password, or only to logged-in users or chosen roles.
 * The password is checked on the server (see includes/modules/marketing-core.php) and never sent to the page.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

require_once __DIR__ . '/parts/marketing-helpers.php';

/**
 * Protected Content widget.
 */
class LGAEP_Widget_Protected_Content extends LGAE_Widget {

	const LGAE_KEY = 'protected-content';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-lock-user';
	}

	/**
	 * Output depends on the visitor, so Elementor must not cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Elementor templates for the content chooser.
	 *
	 * @return array
	 */
	public static function templates() {
		$out   = array( '' => __( '— Choose a template —', 'laghavi-addons-pro-for-elementor' ) );
		$posts = get_posts(
			array(
				'post_type'      => 'elementor_library',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $p ) {
			$out[ $p->ID ] = $p->post_title;
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_access', array( 'label' => __( 'Who can see it', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Protect with', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'password',
				'options' => array(
					'password'  => __( 'A password', 'laghavi-addons-pro-for-elementor' ),
					'logged_in' => __( 'Logged-in users only', 'laghavi-addons-pro-for-elementor' ),
					'roles'     => __( 'Chosen user roles only', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'password',
			array(
				'label'       => __( 'Password', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'input_type'  => 'password',
				'default'     => '',
				'description' => __( 'Checked on the server and never shown on the page. Changing it locks the content again for everyone.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'mode' => 'password' ),
			)
		);
		$this->add_control(
			'remember',
			array(
				'label'       => __( 'Remember for (days)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 365,
				'default'     => 1,
				'description' => __( '0 = until the browser is closed.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'mode' => 'password' ),
			)
		);
		$roles = array();
		if ( function_exists( 'wp_roles' ) ) {
			foreach ( wp_roles()->get_names() as $k => $name ) {
				$roles[ $k ] = translate_user_role( $name );
			}
		}
		$this->add_control(
			'roles',
			array(
				'label'       => __( 'Roles', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $roles,
				'default'     => array( 'administrator' ),
				'label_block' => true,
				'condition'   => array( 'mode' => 'roles' ),
			)
		);
		$this->add_control(
			'preview',
			array(
				'label'       => __( 'In the editor, show', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'locked',
				'options'     => array(
					'locked'   => __( 'What visitors see before access', 'laghavi-addons-pro-for-elementor' ),
					'unlocked' => __( 'The protected content', 'laghavi-addons-pro-for-elementor' ),
				),
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_content', array( 'label' => __( 'Protected content', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Content from', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'     => __( 'Text box', 'laghavi-addons-pro-for-elementor' ),
					'template' => __( 'An Elementor template', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'content',
			array(
				'label'     => __( 'Content', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => '<h3>' . __( 'Members’ area', 'laghavi-addons-pro-for-elementor' ) . '</h3><p>' . __( 'Thank you for joining. Here are the download links and the notes from this month’s session.', 'laghavi-addons-pro-for-elementor' ) . '</p>',
				'condition' => array( 'source' => 'text' ),
			)
		);
		$this->add_control(
			'template',
			array(
				'label'       => __( 'Template', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => self::templates(),
				'default'     => '',
				'label_block' => true,
				'condition'   => array( 'source' => 'template' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_locked', array( 'label' => __( 'Before access', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'show_icon',
			array(
				'label'        => __( 'Show a lock icon', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'locked_title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'This content is protected', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'locked_text',
			array(
				'label'   => __( 'Message', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default'   => __( 'Enter the password to see it.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'mode' => 'password' ),
			)
		);
		$this->add_control(
			'login_message',
			array(
				'label'     => __( 'Message', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'rows'      => 3,
				'default'   => __( 'Please log in with a member account to see it.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'mode!' => 'password' ),
			)
		);
		$this->add_control(
			'placeholder',
			array(
				'label'     => __( 'Password box placeholder', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Password', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'mode' => 'password' ),
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Unlock', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'mode' => 'password' ),
			)
		);
		$this->add_control(
			'error_text',
			array(
				'label'     => __( 'Wrong password message', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'That password is not right. Please try again.', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'mode' => 'password' ),
			)
		);
		$this->add_control(
			'login_link',
			array(
				'label'        => __( 'Show a log-in button', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'mode!' => 'password' ),
			)
		);
		$this->add_control(
			'login_text',
			array(
				'label'     => __( 'Log-in button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Log in', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array(
					'mode!'      => 'password',
					'login_link' => 'yes',
				),
			)
		);
		$this->add_control(
			'hide_locked',
			array(
				'label'        => __( 'Show nothing at all to visitors without access', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'mode!' => 'password' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Locked box', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'box_align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'start'  => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgaep-protected' => '--lgaep-pc-align: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'box_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-protected__locked' => 'background: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'box_pad',
			array(
				'label'      => __( 'Inner space', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-protected__locked' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .lgaep-protected__locked',
			)
		);
		$this->add_control(
			'box_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-protected__locked' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgaep-protected__locked',
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Lock icon colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-protected__icon' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-protected__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-protected__title',
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Message colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-protected__text' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => __( 'Button', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-protected' => '--lgaep-pc-btn: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-protected' => '--lgaep-pc-btn-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-protected' => '--lgaep-pc-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * The protected content.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function protected_html( $s ) {
		if ( 'template' === $s['source'] ) {
			$id = absint( $s['template'] );
			if ( ! $id || ! class_exists( '\Elementor\Plugin' ) ) {
				return '';
			}
			static $depth = 0;
			if ( $depth > 2 || get_post_status( $id ) !== 'publish' ) {
				return '';
			}
			++$depth;
			$html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $id, true );
			--$depth;
			return (string) $html;
		}
		return $this->parse_text_editor( $s['content'] );
	}

	/**
	 * Current page address (for the login link and the form).
	 *
	 * @return string
	 */
	private static function current_url() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return remove_query_arg( 'lgaep_pc_error', home_url( $uri ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$mode    = in_array( $s['mode'], array( 'password', 'logged_in', 'roles' ), true ) ? $s['mode'] : 'password';
		$el      = $this->get_id();
		$editor  = class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		$preview = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode();
		$doc     = 0;
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$current = \Elementor\Plugin::$instance->documents->get_current();
			$doc     = $current ? (int) $current->get_main_id() : 0;
		}
		if ( ! $doc ) {
			$doc = (int) get_the_ID();
		}

		if ( $editor || $preview ) {
			$open = 'unlocked' === $s['preview'];
		} elseif ( 'password' === $mode ) {
			$open = LGAEP_Marketing_Core::is_unlocked( $doc, $el, isset( $s['password'] ) ? (string) $s['password'] : '' );
		} elseif ( 'logged_in' === $mode ) {
			$open = is_user_logged_in();
		} else {
			$want = is_array( $s['roles'] ) ? $s['roles'] : array();
			$user = wp_get_current_user();
			$open = is_user_logged_in() && array_intersect( $want, (array) $user->roles );
		}

		echo '<div class="lgaep-protected" id="lgaep-pc-' . esc_attr( $el ) . '">';
		if ( $open ) {
			echo '<div class="lgaep-protected__content">' . $this->protected_html( $s ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Editor content (filtered by Elementor) or Elementor template output.
			return;
		}
		if ( 'password' !== $mode && 'yes' === $s['hide_locked'] && ! $editor && ! $preview ) {
			echo '</div>';
			return;
		}

		echo '<div class="lgaep-protected__locked">';
		if ( 'yes' === $s['show_icon'] ) {
			echo '<span class="lgaep-protected__icon">' . LGAEP_Marketing_Icons::svg( 'lock' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		}
		if ( '' !== (string) $s['locked_title'] ) {
			echo '<p class="lgaep-protected__title">' . esc_html( $s['locked_title'] ) . '</p>';
		}
		$message = 'password' === $mode ? (string) $s['locked_text'] : (string) $s['login_message'];
		if ( '' !== $message ) {
			echo '<p class="lgaep-protected__text">' . esc_html( $message ) . '</p>';
		}
		if ( 'password' === $mode ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag set by our own redirect.
			$err   = isset( $_GET['lgaep_pc_error'] ) ? sanitize_key( wp_unslash( $_GET['lgaep_pc_error'] ) ) : '';
			$input = 'lgaep-pc-input-' . $el;
			$msg   = 'lgaep-pc-msg-' . $el;
			echo '<form class="lgaep-protected__form" method="post" action="' . esc_url( self::current_url() ) . '#lgaep-pc-' . esc_attr( $el ) . '">';
			echo '<input type="hidden" name="lgaep_pc_el" value="' . esc_attr( $el ) . '" />';
			echo '<input type="hidden" name="lgaep_pc_doc" value="' . esc_attr( $doc ) . '" />';
			echo '<input type="hidden" name="lgaep_pc_back" value="' . esc_url( self::current_url() ) . '" />';
			echo '<label class="lgaep-sr-only elementor-screen-only" for="' . esc_attr( $input ) . '">' . esc_html( $s['placeholder'] ? $s['placeholder'] : __( 'Password', 'laghavi-addons-pro-for-elementor' ) ) . '</label>';
			echo '<input class="lgaep-protected__input" type="password" id="' . esc_attr( $input ) . '" name="lgaep_pc_password" required autocomplete="current-password" placeholder="' . esc_attr( $s['placeholder'] ) . '"' . ( $err === $el || $err === $el . '-wait' ? ' aria-invalid="true" aria-describedby="' . esc_attr( $msg ) . '"' : '' ) . ' />';
			echo '<button type="submit" class="lgaep-protected__btn">' . esc_html( $s['button_text'] ? $s['button_text'] : __( 'Unlock', 'laghavi-addons-pro-for-elementor' ) ) . '</button>';
			echo '</form>';
			if ( $err === $el ) {
				echo '<p class="lgaep-protected__error" id="' . esc_attr( $msg ) . '" role="alert">' . esc_html( $s['error_text'] ) . '</p>';
			} elseif ( $err === $el . '-wait' ) {
				echo '<p class="lgaep-protected__error" id="' . esc_attr( $msg ) . '" role="alert">' . esc_html__( 'Too many tries. Please wait a few minutes and try again.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			}
		} elseif ( 'yes' === $s['login_link'] && ! is_user_logged_in() ) {
			echo '<a class="lgaep-protected__btn" href="' . esc_url( wp_login_url( self::current_url() ) ) . '">' . esc_html( $s['login_text'] ) . '</a>';
		}
		echo '</div></div>';
	}
}
