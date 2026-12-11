<?php
/**
 * Form: a form builder with many field types, multi-step forms, file uploads, spam checks and actions after sending
 * (email, confirmation email, saved entries, redirect, webhook, Mailchimp, popup).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;
use Elementor\Repeater;

/**
 * Form widget.
 */
class LGAEP_Widget_Form extends LGAE_Widget {

	const LGAE_KEY = 'form';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	/**
	 * Width choices for fields.
	 *
	 * @return array
	 */
	private static function widths() {
		return array(
			''       => __( 'Default', 'laghavi-addons-pro-for-elementor' ),
			'100'    => '100%',
			'80'     => '80%',
			'75'     => '75%',
			'66.666' => '66%',
			'60'     => '60%',
			'50'     => '50%',
			'40'     => '40%',
			'33.333' => '33%',
			'25'     => '25%',
			'20'     => '20%',
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->content_controls();
		$this->action_controls();
		$this->style_controls();
	}

	/**
	 * Fields, steps, button.
	 */
	private function content_controls() {
		$this->start_controls_section( 'section_fields', array( 'label' => __( 'Form fields', 'laghavi-addons-pro-for-elementor' ) ) );

		$this->add_control(
			'form_name',
			array(
				'label'       => __( 'Form name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Contact form', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Shown on the Form submissions screen and in emails as [form-name].', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);

		$text_like = array( 'text', 'email', 'textarea', 'url', 'tel', 'number', 'password', 'select', 'date', 'time' );
		$r         = new Repeater();
		$r->add_control(
			'field_type',
			array(
				'label'   => __( 'Type', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => LGAEP_Forms::field_types(),
			)
		);
		$r->add_control(
			'field_label',
			array(
				'label'       => __( 'Label', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'condition'   => array( 'field_type!' => array( 'html', 'honeypot' ) ),
			)
		);
		$r->add_control(
			'custom_id',
			array(
				'label'       => __( 'Field ID', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Letters, numbers, _ and - only. Use it in emails as [field-id], for example [email].', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'field_type!' => array( 'html', 'step' ) ),
			)
		);
		$r->add_control(
			'placeholder',
			array(
				'label'       => __( 'Placeholder', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'condition'   => array( 'field_type' => array( 'text', 'email', 'textarea', 'url', 'tel', 'number', 'password', 'select' ) ),
			)
		);
		$r->add_control(
			'required',
			array(
				'label'        => __( 'Required', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'field_type!' => array( 'html', 'step', 'honeypot', 'hidden' ) ),
			)
		);
		$r->add_control(
			'field_options',
			array(
				'label'       => __( 'Choices', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => "Option one\nOption two\nOption three",
				'description' => __( 'One per line. To send a different value, write Label|value.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'field_type' => array( 'select', 'radio', 'checkbox' ) ),
			)
		);
		$r->add_control(
			'multiple',
			array(
				'label'        => __( 'Allow more than one', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'field_type' => array( 'select', 'upload' ) ),
			)
		);
		$r->add_control(
			'inline_list',
			array(
				'label'        => __( 'Choices side by side', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'field_type' => array( 'radio', 'checkbox' ) ),
			)
		);
		$r->add_control(
			'rows',
			array(
				'label'     => __( 'Rows', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 4,
				'min'       => 2,
				'max'       => 20,
				'condition' => array( 'field_type' => 'textarea' ),
			)
		);
		$r->add_control(
			'field_min',
			array(
				'label'       => __( 'Lowest', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'For dates use YYYY-MM-DD.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'field_type' => array( 'number', 'date' ) ),
			)
		);
		$r->add_control(
			'field_max',
			array(
				'label'     => __( 'Highest', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'field_type' => array( 'number', 'date' ) ),
			)
		);
		$r->add_control(
			'file_types',
			array(
				'label'       => __( 'Allowed file types', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'jpg,jpeg,png,gif,webp,pdf,doc,docx,txt',
				'description' => __( 'File endings, separated by commas. Scripts and web pages are never allowed.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'condition'   => array( 'field_type' => 'upload' ),
			)
		);
		$r->add_control(
			'file_size',
			array(
				'label'       => __( 'Largest file (MB)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 5,
				'min'         => 0.1,
				'step'        => 0.1,
				/* translators: %s: size in MB. */
				'description' => sprintf( __( 'Your server accepts up to %s MB.', 'laghavi-addons-pro-for-elementor' ), number_format_i18n( wp_max_upload_size() / MB_IN_BYTES, 1 ) ),
				'condition'   => array( 'field_type' => 'upload' ),
			)
		);
		$r->add_control(
			'file_count',
			array(
				'label'     => __( 'Most files', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 3,
				'min'       => 1,
				'max'       => 10,
				'condition' => array(
					'field_type' => 'upload',
					'multiple'   => 'yes',
				),
			)
		);
		$r->add_control(
			'field_html',
			array(
				'label'     => __( 'HTML', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => '<p>Some text between fields.</p>',
				'condition' => array( 'field_type' => 'html' ),
			)
		);
		$r->add_control(
			'acceptance_text',
			array(
				'label'       => __( 'Text next to the box', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => __( 'I agree to the privacy policy.', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Links, bold and italic are allowed.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'field_type' => 'acceptance' ),
			)
		);
		$r->add_control(
			'previous_label',
			array(
				'label'     => __( 'Back button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'field_type' => 'step' ),
			)
		);
		$r->add_control(
			'next_label',
			array(
				'label'     => __( 'Next button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'field_type' => 'step' ),
			)
		);
		$r->add_control(
			'field_value',
			array(
				'label'       => __( 'Default value', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'description' => __( 'For tick boxes and lists use the values, separated by commas. For acceptance type yes.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'field_type!' => array( 'upload', 'html', 'step', 'honeypot', 'password' ) ),
			)
		);
		$r->add_responsive_control(
			'width',
			array(
				'label'          => __( 'Width', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::SELECT,
				'options'        => self::widths(),
				'default'        => '100',
				'mobile_default' => '100',
				'selectors'      => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--lgaep-w: {{VALUE}}%;' ),
				'condition'      => array( 'field_type!' => array( 'hidden', 'step', 'honeypot' ) ),
			)
		);
		$r->add_control(
			'css_class',
			array(
				'label'     => __( 'Extra CSS class', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'field_type!' => array( 'hidden', 'step', 'honeypot' ) ),
			)
		);

		$this->add_control(
			'form_fields',
			array(
				'label'       => __( 'Fields', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'field_type'  => 'text',
						'field_label' => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
						'custom_id'   => 'name',
						'placeholder' => __( 'Your name', 'laghavi-addons-pro-for-elementor' ),
						'required'    => 'yes',
						'width'       => '50',
					),
					array(
						'field_type'  => 'email',
						'field_label' => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
						'custom_id'   => 'email',
						'placeholder' => 'you@example.com',
						'required'    => 'yes',
						'width'       => '50',
					),
					array(
						'field_type'  => 'textarea',
						'field_label' => __( 'Message', 'laghavi-addons-pro-for-elementor' ),
						'custom_id'   => 'message',
						'placeholder' => __( 'How can we help?', 'laghavi-addons-pro-for-elementor' ),
						'required'    => 'yes',
						'width'       => '100',
					),
				),
				'title_field' => '{{{ field_label || field_type }}} <span style="opacity:.6">[{{{ custom_id || field_type }}}]</span>',
			)
		);
		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show labels', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'required_mark',
			array(
				'label'        => __( 'Mark required fields with *', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'show_labels' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_steps', array( 'label' => __( 'Steps', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'steps_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Add a field of the type "Step" to start a new step. The form then shows one step at a time with Back and Next buttons.', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);
		$this->add_control(
			'progress',
			array(
				'label'   => __( 'Progress', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'steps',
				'options' => array(
					'steps' => __( 'Numbered steps', 'laghavi-addons-pro-for-elementor' ),
					'bar'   => __( 'Progress bar', 'laghavi-addons-pro-for-elementor' ),
					'both'  => __( 'Both', 'laghavi-addons-pro-for-elementor' ),
					'none'  => __( 'None', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'prev_text',
			array(
				'label'   => __( 'Back button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Back', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'next_text',
			array(
				'label'   => __( 'Next button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Next', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_button', array( 'label' => __( 'Send button', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Send message', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'button_icon',
			array(
				'label'       => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);
		$this->add_responsive_control(
			'button_align',
			array(
				'label'                => __( 'Position', 'laghavi-addons-pro-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'flex-start',
				'options'              => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
					'stretch'    => array(
						'title' => __( 'Full width', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-h-align-stretch',
					),
				),
				'selectors_dictionary' => array(
					'flex-start' => '--lgaep-btn-align: flex-start; --lgaep-btn-grow: 0 1 auto;',
					'center'     => '--lgaep-btn-align: center; --lgaep-btn-grow: 0 1 auto;',
					'flex-end'   => '--lgaep-btn-align: flex-end; --lgaep-btn-grow: 0 1 auto;',
					'stretch'    => '--lgaep-btn-align: stretch; --lgaep-btn-grow: 1 1 0;',
				),
				'selectors'            => array( '{{WRAPPER}} .lgaep-form' => '{{VALUE}}' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Actions after sending, spam check and messages.
	 */
	private function action_controls() {
		$set = LGAEP_Forms::setting();

		$this->start_controls_section( 'section_actions', array( 'label' => __( 'Actions after sending', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'submit_actions',
			array(
				'label'       => __( 'Do this when the form is sent', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => LGAEP_Forms::action_types(),
				'default'     => array( 'save', 'email' ),
			)
		);
		$this->add_control(
			'actions_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Each action has its own section below. On success the page also fires the JavaScript event lgaep:form-sent, which popups and your own scripts can listen to.', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		/* Email */
		$this->start_controls_section(
			'section_email',
			array(
				'label'     => __( 'Email', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'submit_actions' => 'email' ),
			)
		);
		$this->email_controls( 'email' );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_email2',
			array(
				'label'     => __( 'Email 2 (confirmation)', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'submit_actions' => 'email2' ),
			)
		);
		$this->email_controls( 'email2' );
		$this->end_controls_section();

		/* Redirect */
		$this->start_controls_section(
			'section_redirect',
			array(
				'label'     => __( 'Redirect', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'submit_actions' => 'redirect' ),
			)
		);
		$this->add_control(
			'redirect_to',
			array(
				'label'       => __( 'Go to this address', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://example.com/thank-you/',
				'dynamic'     => array( 'active' => true ),
				'label_block' => true,
				'description' => __( 'Field values can be added, for example ?name=[name].', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* Webhook */
		$this->start_controls_section(
			'section_webhook',
			array(
				'label'     => __( 'Webhook', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'submit_actions' => 'webhook' ),
			)
		);
		$this->add_control(
			'webhook_url',
			array(
				'label'       => __( 'Webhook address', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'https://hooks.example.com/…',
				'label_block' => true,
				'description' => __( 'The entry is sent here as JSON (POST) – for example to Zapier, Make or your own app.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'webhook_full',
			array(
				'label'        => __( 'Also send labels and field types', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* Mailchimp */
		$this->start_controls_section(
			'section_mailchimp',
			array(
				'label'     => __( 'Mailchimp', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'submit_actions' => 'mailchimp' ),
			)
		);
		if ( '' === $set['mc_key'] ) {
			$this->add_control(
				'mc_notice',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'Add your Mailchimp API key under Laghavi Addons, Form settings first.', 'laghavi-addons-pro-for-elementor' ),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				)
			);
		}
		$this->mailchimp_controls();
		$this->end_controls_section();

		/* Popup */
		$this->start_controls_section(
			'section_popup',
			array(
				'label'     => __( 'Popup', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'submit_actions' => 'popup' ),
			)
		);
		$this->add_control(
			'popup_action',
			array(
				'label'   => __( 'After sending', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'close',
				'options' => array(
					'close' => __( 'Close the popup this form is in', 'laghavi-addons-pro-for-elementor' ),
					'open'  => __( 'Open a popup', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'popup_id',
			array(
				'label'     => __( 'Popup ID', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'condition' => array( 'popup_action' => 'open' ),
			)
		);
		$this->add_control(
			'popup_delay',
			array(
				'label'       => __( 'Wait before (milliseconds)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 1500,
				'min'         => 0,
				'max'         => 10000,
				'description' => __( 'Gives visitors time to read the thank-you message.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* Spam */
		$this->start_controls_section( 'section_spam', array( 'label' => __( 'Spam protection', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'spam_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Every form has a hidden spam trap and a limit on how often one visitor can send. You can add Google reCAPTCHA v3 or Cloudflare Turnstile with your own keys (Laghavi Addons, Form settings).', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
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
		foreach ( array( 'recaptcha', 'turnstile' ) as $c ) {
			if ( ! LGAEP_Forms::captcha_ready( $c ) ) {
				$this->add_control(
					'captcha_notice_' . $c,
					array(
						'type'            => Controls_Manager::RAW_HTML,
						'raw'             => esc_html__( 'The keys for this service are not saved yet, so the check is skipped. Add them under Laghavi Addons, Form settings.', 'laghavi-addons-pro-for-elementor' ),
						'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
						'condition'       => array( 'captcha' => $c ),
					)
				);
			}
		}
		$this->end_controls_section();

		/* Messages */
		$this->start_controls_section( 'section_messages', array( 'label' => __( 'Messages', 'laghavi-addons-pro-for-elementor' ) ) );
		$d = LGAEP_Forms::messages( array() );
		foreach ( array(
			'success'  => __( 'Sent', 'laghavi-addons-pro-for-elementor' ),
			'error'    => __( 'Error', 'laghavi-addons-pro-for-elementor' ),
			'required' => __( 'Required field is empty', 'laghavi-addons-pro-for-elementor' ),
			'invalid'  => __( 'Field is not valid', 'laghavi-addons-pro-for-elementor' ),
		) as $k => $label ) {
			$this->add_control(
				'msg_' . $k,
				array(
					'label'       => $label,
					'type'        => Controls_Manager::TEXT,
					'placeholder' => $d[ $k ],
					'label_block' => true,
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Controls for one email action.
	 *
	 * @param string $p email|email2.
	 */
	private function email_controls( $p ) {
		$main = 'email' === $p;
		$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$this->add_control(
			$p . '_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Use [field-id] for a field (for example [name]), [all-fields] for every field, and [form-name], [page-url], [page-title], [site-name], [date], [time].', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control(
			$p . '_to',
			array(
				'label'       => __( 'To', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $main ? get_option( 'admin_email' ) : '[email]',
				'description' => __( 'Separate more addresses with commas.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			$p . '_subject',
			array(
				'label'       => __( 'Subject', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $main ? __( 'New entry from [form-name]', 'laghavi-addons-pro-for-elementor' ) : __( 'Thank you for your message', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			$p . '_message',
			array(
				'label'   => __( 'Message', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 6,
				'default' => $main ? '[all-fields]' : __( "Hi [name],\n\nThank you for getting in touch. We have your message and will reply soon.\n\n[all-fields]\n\n[site-name]", 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			$p . '_from',
			array(
				'label'       => __( 'From email', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'noreply@' . $host,
				'label_block' => true,
			)
		);
		$this->add_control(
			$p . '_from_name',
			array(
				'label'       => __( 'From name', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'label_block' => true,
			)
		);
		$this->add_control(
			$p . '_reply_to',
			array(
				'label'       => __( 'Reply to', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $main ? '[email]' : '',
				'label_block' => true,
			)
		);
		if ( $main ) {
			$this->add_control(
				$p . '_cc',
				array(
					'label'       => __( 'Cc', 'laghavi-addons-pro-for-elementor' ),
					'type'        => Controls_Manager::TEXT,
					'label_block' => true,
				)
			);
			$this->add_control(
				$p . '_bcc',
				array(
					'label'       => __( 'Bcc', 'laghavi-addons-pro-for-elementor' ),
					'type'        => Controls_Manager::TEXT,
					'label_block' => true,
				)
			);
		}
		$this->add_control(
			$p . '_format',
			array(
				'label'   => __( 'Send as', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'html',
				'options' => array(
					'html'  => __( 'HTML', 'laghavi-addons-pro-for-elementor' ),
					'plain' => __( 'Plain text', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		if ( $main ) {
			$this->add_control(
				$p . '_attach',
				array(
					'label'        => __( 'Attach uploaded files', 'laghavi-addons-pro-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}
	}

	/**
	 * Mailchimp options.
	 */
	private function mailchimp_controls() {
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
				'label_block' => true,
			)
		);
		$this->add_control(
			'mc_map_heading',
			array(
				'label'     => __( 'Which field goes where', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		foreach ( array(
			'mc_email_field' => array( __( 'Email field ID', 'laghavi-addons-pro-for-elementor' ), 'email' ),
			'mc_fname_field' => array( __( 'First name field ID (FNAME)', 'laghavi-addons-pro-for-elementor' ), 'name' ),
			'mc_lname_field' => array( __( 'Last name field ID (LNAME)', 'laghavi-addons-pro-for-elementor' ), '' ),
			'mc_phone_field' => array( __( 'Phone field ID (PHONE)', 'laghavi-addons-pro-for-elementor' ), '' ),
			'mc_consent'     => array( __( 'Only when this acceptance field is ticked', 'laghavi-addons-pro-for-elementor' ), '' ),
		) as $k => $v ) {
			$this->add_control(
				$k,
				array(
					'label'   => $v[0],
					'type'    => Controls_Manager::TEXT,
					'default' => $v[1],
				)
			);
		}
		$this->add_control(
			'mc_map',
			array(
				'label'       => __( 'More merge fields', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'placeholder' => "COMPANY=company\nCITY=city",
				'description' => __( 'One per line: MERGETAG=field-id.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
	}

	/**
	 * Style controls.
	 */
	protected function style_controls() {
		/* Form */
		$this->start_controls_section(
			'section_style_form',
			array(
				'label' => __( 'Form', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->slider( 'col_gap', __( 'Space between columns', 'laghavi-addons-pro-for-elementor' ), '--lgaep-col-gap', 16, 60 );
		$this->slider( 'row_gap', __( 'Space between rows', 'laghavi-addons-pro-for-elementor' ), '--lgaep-row-gap', 18, 60 );
		$this->slider( 'label_gap', __( 'Space below labels', 'laghavi-addons-pro-for-elementor' ), '--lgaep-label-gap', 6, 30 );
		$this->colour( 'accent', __( 'Accent colour (focus, ticks, steps)', 'laghavi-addons-pro-for-elementor' ), '--lgaep-accent', '#e2156b' );
		$this->end_controls_section();

		/* Labels */
		$this->start_controls_section(
			'section_style_labels',
			array(
				'label' => __( 'Labels', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'label_color', __( 'Colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-label', '' );
		$this->colour( 'mark_color', __( 'Required mark colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-mark', '' );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_type',
				'selector' => '{{WRAPPER}} .lgaep-form .lgaep-form__label, {{WRAPPER}} .lgaep-form .lgaep-form__choice',
			)
		);
		$this->end_controls_section();

		/* Fields */
		$this->start_controls_section(
			'section_style_fields',
			array(
				'label' => __( 'Fields', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'field_text', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-field-text', '' );
		$this->colour( 'field_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-field-bg', '' );
		$this->colour( 'field_border', __( 'Border colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-field-border', '' );
		$this->slider( 'field_border_w', __( 'Border width', 'laghavi-addons-pro-for-elementor' ), '--lgaep-field-bw', 1, 6 );
		$this->slider( 'field_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), '--lgaep-field-radius', 8, 40 );
		$this->slider( 'field_pad', __( 'Inner space', 'laghavi-addons-pro-for-elementor' ), '--lgaep-field-pad', 12, 30 );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'field_type_font',
				'selector' => '{{WRAPPER}} .lgaep-form .lgaep-form__input:not(#lgaep)',
			)
		);
		$this->end_controls_section();

		/* Button */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Buttons', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_type',
				'selector' => '{{WRAPPER}} .lgaep-form button.lgaep-form__btn:not(#lgaep)',
			)
		);
		$this->colour( 'btn_text', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-btn-text', '' );
		$this->colour( 'btn_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-btn-bg', '' );
		$this->colour( 'btn_text_hover', __( 'Text colour on hover', 'laghavi-addons-pro-for-elementor' ), '--lgaep-btn-text-hover', '' );
		$this->colour( 'btn_bg_hover', __( 'Background on hover', 'laghavi-addons-pro-for-elementor' ), '--lgaep-btn-bg-hover', '' );
		$this->slider( 'btn_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), '--lgaep-btn-radius', 8, 60 );
		$this->add_responsive_control(
			'btn_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-form button.lgaep-form__btn:not(#lgaep)' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'btn_shadow',
				'selector' => '{{WRAPPER}} .lgaep-form button.lgaep-form__submit:not(#lgaep)',
			)
		);
		$this->end_controls_section();

		/* Messages */
		$this->start_controls_section(
			'section_style_msg',
			array(
				'label' => __( 'Messages and steps', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour( 'ok_color', __( 'Sent message colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-ok', '' );
		$this->colour( 'ok_bg', __( 'Sent message background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-ok-bg', '' );
		$this->colour( 'err_color', __( 'Error colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-err', '' );
		$this->colour( 'step_idle', __( 'Steps not reached yet', 'laghavi-addons-pro-for-elementor' ), '--lgaep-step-idle', '' );
		$this->end_controls_section();
	}

	/**
	 * Colour control that sets a CSS variable.
	 *
	 * @param string $id      Control ID.
	 * @param string $label   Label.
	 * @param string $css_var  CSS variable.
	 * @param string $fallback Default.
	 */
	protected function colour( $id, $label, $css_var, $fallback ) {
		$this->add_control(
			$id,
			array(
				'label'     => $label,
				'type'      => Controls_Manager::COLOR,
				'default'   => $fallback,
				'selectors' => array( '{{WRAPPER}} .lgaep-form' => $css_var . ': {{VALUE}};' ),
			)
		);
	}

	/**
	 * Pixel slider that sets a CSS variable.
	 *
	 * @param string $id      Control ID.
	 * @param string $label   Label.
	 * @param string $css_var CSS variable.
	 * @param int    $fallback Default px.
	 * @param int    $max     Max px.
	 */
	protected function slider( $id, $label, $css_var, $fallback, $max ) {
		$this->add_responsive_control(
			$id,
			array(
				'label'      => $label,
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => $max ) ),
				'default'    => array(
					'size' => $fallback,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-form' => $css_var . ': {{SIZE}}{{UNIT}};' ),
			)
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$config = LGAEP_Forms::form_config( $s );
		$icon   = '';
		if ( ! empty( $s['button_icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $s['button_icon'], array( 'aria-hidden' => 'true' ) );
			$icon = (string) ob_get_clean();
		}
		echo '<div class="lgaep-form-wrap">';
		LGAEP_Forms_Render::form(
			$config,
			$this->get_id(),
			array(
				'show_labels' => 'yes' === $s['show_labels'],
				'mark'        => 'yes' === $s['show_labels'] && 'yes' === $s['required_mark'],
				'button'      => '' !== trim( (string) $s['button_text'] ) ? $s['button_text'] : __( 'Send', 'laghavi-addons-pro-for-elementor' ),
				'button_icon' => $icon,
				'progress'    => in_array( $s['progress'], array( 'bar', 'steps', 'both', 'none' ), true ) ? $s['progress'] : 'steps',
				'prev'        => '' !== trim( (string) $s['prev_text'] ) ? $s['prev_text'] : __( 'Back', 'laghavi-addons-pro-for-elementor' ),
				'next'        => '' !== trim( (string) $s['next_text'] ) ? $s['next_text'] : __( 'Next', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		echo '</div>';
	}
}
