<?php
/**
 * Mailchimp Subscribe: a short sign-up form that adds visitors to the site owner's Mailchimp audience.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;

require_once __DIR__ . '/form.php';

/**
 * Mailchimp widget (shares the Form widget's look and script).
 */
class LGAEP_Widget_Mailchimp extends LGAEP_Widget_Form {

	const LGAE_KEY = 'mailchimp';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-mailchimp';
	}

	/**
	 * Styles: the form styles plus the sign-up layouts.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		LGAE_Plugin::register_assets();
		$out = array( 'lgae-common' );
		foreach ( array( 'lgae-form', 'lgae-mailchimp' ) as $h ) {
			if ( wp_style_is( $h, 'registered' ) ) {
				$out[] = $h;
			}
		}
		return $out;
	}

	/**
	 * Script: the Form widget's script.
	 *
	 * @return array
	 */
	public function get_script_depends(): array {
		LGAE_Plugin::register_assets();
		return wp_script_is( 'lgae-form', 'registered' ) ? array( 'lgae-form' ) : array();
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_signup', array( 'label' => __( 'Sign-up form', 'laghavi-addons-pro-for-elementor' ) ) );
		if ( '' === LGAEP_Forms::setting( 'mc_key' ) ) {
			$this->add_control(
				'mc_notice',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'Add your Mailchimp API key and audience ID under Laghavi Addons, Form settings. Until then, sign-ups show an error.', 'laghavi-addons-pro-for-elementor' ),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				)
			);
		}
		$this->add_control(
			'form_name',
			array(
				'label'   => __( 'Form name', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Newsletter', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'inline',
				'options' => array(
					'inline'  => __( 'In one row', 'laghavi-addons-pro-for-elementor' ),
					'stacked' => __( 'Stacked', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'email_label',
			array(
				'label'   => __( 'Email label', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'email_placeholder',
			array(
				'label'   => __( 'Email placeholder', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Your email address', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'show_name',
			array(
				'label'        => __( 'Ask for the first name', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'name_label',
			array(
				'label'     => __( 'Name label', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'First name', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_name' => 'yes' ),
			)
		);
		$this->add_control(
			'name_placeholder',
			array(
				'label'     => __( 'Name placeholder', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'First name', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_name' => 'yes' ),
			)
		);
		$this->add_control(
			'name_required',
			array(
				'label'        => __( 'Name is required', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'show_name' => 'yes' ),
			)
		);
		$this->add_control(
			'show_consent',
			array(
				'label'        => __( 'Consent tick box', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'consent_text',
			array(
				'label'     => __( 'Consent text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => __( 'Yes, send me news and offers. I can unsubscribe at any time.', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_consent' => 'yes' ),
			)
		);
		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show labels', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Subscribe', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'button_icon',
			array(
				'label'       => __( 'Button icon', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_mc', array( 'label' => __( 'Mailchimp', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'mc_list',
			array(
				'label'       => __( 'Audience ID', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => (string) LGAEP_Forms::setting( 'mc_list' ),
				'description' => __( 'Leave empty to use the default audience from Form settings.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'mc_double',
			array(
				'label'        => __( 'Double opt-in (confirmation email from Mailchimp)', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'mc_tags',
			array(
				'label'       => __( 'Tags', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Separate with commas.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'save_entry',
			array(
				'label'        => __( 'Also save sign-ups under Form submissions', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'captcha',
			array(
				'label'   => __( 'Extra spam check', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'      => __( 'None', 'laghavi-addons-pro-for-elementor' ),
					'recaptcha' => __( 'Google reCAPTCHA v3', 'laghavi-addons-pro-for-elementor' ),
					'turnstile' => __( 'Cloudflare Turnstile', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_messages', array( 'label' => __( 'Messages', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'msg_success',
			array(
				'label'       => __( 'Signed up', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Thank you! Please check your inbox to confirm.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'msg_mc_error',
			array(
				'label'       => __( 'Could not sign up', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'We could not add you to the mailing list. Please check your email address and try again later.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'msg_required',
			array(
				'label'       => __( 'Required field is empty', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Please fill in this field.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->end_controls_section();

		$this->style_controls();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$config = LGAEP_Forms::mailchimp_config( $s );
		$icon   = '';
		if ( ! empty( $s['button_icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $s['button_icon'], array( 'aria-hidden' => 'true' ) );
			$icon = (string) ob_get_clean();
		}
		$layout = isset( $s['layout'] ) && 'stacked' === $s['layout'] ? 'stacked' : 'inline';
		echo '<div class="lgaep-form-wrap lgaep-mailchimp">';
		LGAEP_Forms_Render::form(
			$config,
			$this->get_id(),
			array(
				'show_labels' => 'yes' === $s['show_labels'],
				'mark'        => false,
				'button'      => '' !== trim( (string) $s['button_text'] ) ? $s['button_text'] : __( 'Subscribe', 'laghavi-addons-pro-for-elementor' ),
				'button_icon' => $icon,
				'progress'    => 'none',
				'class'       => 'lgaep-form--' . $layout,
			)
		);
		echo '</div>';
	}
}
