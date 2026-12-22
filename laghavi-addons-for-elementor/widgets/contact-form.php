<?php
/**
 * Contact Form: a simple form that works without another form plugin. Sent forms are emailed.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

/**
 * Contact Form widget.
 */
class LGAE_Widget_Contact_Form extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'contact-form';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	/**
	 * One default field.
	 *
	 * @param string $label Label.
	 * @param string $type  Type.
	 * @param string $width 100, 50 or 33.
	 * @param string $req   'yes' when required.
	 * @return array
	 */
	private static function field( $label, $type, $width, $req = 'yes' ) {
		return array(
			'field_label'       => $label,
			'field_type'        => $type,
			'field_width'       => $width,
			'field_required'    => $req,
			'field_placeholder' => '',
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Fields ---------- */
		$this->start_controls_section( 'section_fields', array( 'label' => __( 'Fields', 'laghavi-addons-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'field_label',
			array(
				'label'   => __( 'Label', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Your name', 'laghavi-addons-for-elementor' ),
			)
		);
		$r->add_control(
			'field_type',
			array(
				'label'   => __( 'Type', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'     => __( 'Text', 'laghavi-addons-for-elementor' ),
					'email'    => __( 'Email', 'laghavi-addons-for-elementor' ),
					'tel'      => __( 'Phone', 'laghavi-addons-for-elementor' ),
					'number'   => __( 'Number', 'laghavi-addons-for-elementor' ),
					'url'      => __( 'Website address', 'laghavi-addons-for-elementor' ),
					'textarea' => __( 'Long text', 'laghavi-addons-for-elementor' ),
					'select'   => __( 'Drop-down list', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'field_options',
			array(
				'label'       => __( 'Choices', 'laghavi-addons-for-elementor' ),
				'description' => __( 'One choice per line.', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => "Option 1\nOption 2",
				'condition'   => array( 'field_type' => 'select' ),
			)
		);
		$r->add_control(
			'field_placeholder',
			array(
				'label' => __( 'Placeholder', 'laghavi-addons-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$r->add_control(
			'field_required',
			array(
				'label'        => __( 'Required', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);
		$r->add_control(
			'field_width',
			array(
				'label'   => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '100',
				'options' => array(
					'100' => __( 'Full width', 'laghavi-addons-for-elementor' ),
					'50'  => __( 'Half', 'laghavi-addons-for-elementor' ),
					'33'  => __( 'One third', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'field_rows',
			array(
				'label'     => __( 'Rows', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 2,
				'max'       => 20,
				'default'   => 4,
				'condition' => array( 'field_type' => 'textarea' ),
			)
		);
		$this->add_control(
			'fields',
			array(
				'label'       => __( 'Fields', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ field_label || field_placeholder }}}',
				'default'     => array(
					self::field( __( 'Your name', 'laghavi-addons-for-elementor' ), 'text', '50' ),
					self::field( __( 'Email', 'laghavi-addons-for-elementor' ), 'email', '50' ),
					self::field( __( 'Message', 'laghavi-addons-for-elementor' ), 'textarea', '100' ),
				),
			)
		);
		$this->add_control(
			'show_labels',
			array(
				'label'        => __( 'Show labels', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'mark_required',
			array(
				'label'        => __( 'Star on required fields', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'show_labels' => 'yes' ),
			)
		);
		$this->add_control(
			'stack_mobile',
			array(
				'label'        => __( 'Full-width fields on phones', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Button ---------- */
		$this->start_controls_section( 'section_button', array( 'label' => __( 'Send button', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Send message', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'button_icon',
			array(
				'label' => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'  => Controls_Manager::ICONS,
			)
		);
		$this->add_responsive_control(
			'button_width',
			array(
				'label'                => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => 'auto',
				'options'              => array(
					'auto' => __( 'Fit the text', 'laghavi-addons-for-elementor' ),
					'full' => __( 'Full width', 'laghavi-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					'auto' => 'auto',
					'full' => '100%',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-cf__button' => 'width: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => self::align_options(),
				'default'   => 'left',
				'selectors' => array( '{{WRAPPER}} .lgae-cf__submit' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Email ---------- */
		$this->start_controls_section( 'section_email', array( 'label' => __( 'Email and messages', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'email_to',
			array(
				'label'       => __( 'Send to', 'laghavi-addons-for-elementor' ),
				'description' => __( 'Email address that gets the messages. Separate more than one with commas. Empty: the site\'s admin email.', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => get_option( 'admin_email' ),
			)
		);
		$this->add_control(
			'email_subject',
			array(
				'label'       => __( 'Email subject', 'laghavi-addons-for-elementor' ),
				'description' => __( '{site} is replaced with the site name.', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'New message from {site}', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'success_message',
			array(
				'label'   => __( 'Thank-you message', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Thank you. Your message has been sent.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'error_message',
			array(
				'label'   => __( 'Message when sending fails', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => __( 'Sorry, the message could not be sent. Please try again later.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'email_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Messages are sent with your site\'s email (wp_mail). If they do not arrive, set up an SMTP plugin.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: layout and labels ---------- */
		$this->start_controls_section(
			'section_style_layout',
			array(
				'label' => __( 'Layout and labels', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->size_control( 'col_gap', __( 'Space between columns', 'laghavi-addons-for-elementor' ), '.lgae-cf', '--lgae-cf-col', 60, 16 );
		$this->size_control( 'row_gap', __( 'Space between rows', 'laghavi-addons-for-elementor' ), '.lgae-cf', '--lgae-cf-row', 60, 16 );
		$this->size_control( 'label_gap', __( 'Space under labels', 'laghavi-addons-for-elementor' ), '.lgae-cf__label', 'margin-bottom', 30, 6 );
		$this->color_control( 'label_color', __( 'Label colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__label', 'color', '', array( 'separator' => 'before' ) );
		$this->font_control( 'label_type', __( 'Label font', 'laghavi-addons-for-elementor' ), '.lgae-cf__label' );
		$this->color_control( 'star_color', __( 'Star colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__star', 'color', '#d63638', array( 'condition' => array( 'mark_required' => 'yes' ) ) );
		$this->end_controls_section();

		/* ---------- Style: fields ---------- */
		$this->start_controls_section(
			'section_style_fields',
			array(
				'label' => __( 'Fields', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->font_control( 'field_type_font', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-cf__input' );
		$this->color_control( 'field_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__input', 'color' );
		$this->color_control( 'field_ph', __( 'Placeholder colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__input::placeholder', 'color' );
		$this->color_control( 'field_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-cf__input', 'background-color' );
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'field_border',
				'selector' => '{{WRAPPER}} .lgae-cf__input',
			)
		);
		$this->add_responsive_control(
			'field_radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-cf__input' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'field_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-cf__input' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->size_control( 'field_height', __( 'Height (one-line fields)', 'laghavi-addons-for-elementor' ), '.lgae-cf__input:not(textarea)', 'height', 100 );
		$this->color_control( 'field_focus', __( 'Border colour when typing', 'laghavi-addons-for-elementor' ), '.lgae-cf__input:focus', 'border-color', '', array( 'separator' => 'before' ) );
		$this->color_control( 'field_focus_bg', __( 'Background when typing', 'laghavi-addons-for-elementor' ), '.lgae-cf__input:focus', 'background-color' );
		$this->end_controls_section();

		/* ---------- Style: button ---------- */
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Send button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->font_control( 'button_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-cf__button' );
		$this->start_controls_tabs( 'button_tabs' );
		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'button_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__button', 'color' );
		$this->color_control( 'button_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-cf__button', 'background-color' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'button_color_h', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__button:hover, {{WRAPPER}} .lgae-cf__button:focus-visible', 'color' );
		$this->color_control( 'button_bg_h', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-cf__button:hover, {{WRAPPER}} .lgae-cf__button:focus-visible', 'background-color' );
		$this->color_control( 'button_bd_h', __( 'Border colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__button:hover, {{WRAPPER}} .lgae-cf__button:focus-visible', 'border-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'button_border',
				'selector'  => '{{WRAPPER}} .lgae-cf__button',
				'separator' => 'before',
			)
		);
		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-cf__button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'button_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-cf__button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'button_shadow',
				'selector' => '{{WRAPPER}} .lgae-cf__button',
			)
		);
		$this->size_control( 'button_space', __( 'Space above', 'laghavi-addons-for-elementor' ), '.lgae-cf__submit', 'margin-top', 60, 8 );
		$this->end_controls_section();

		/* ---------- Style: messages ---------- */
		$this->start_controls_section(
			'section_style_msg',
			array(
				'label' => __( 'Messages', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->font_control( 'msg_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-cf__msg' );
		$this->color_control( 'msg_ok', __( 'Thank-you colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__msg--ok', 'color', '#1e7d43' );
		$this->color_control( 'msg_err', __( 'Error colour', 'laghavi-addons-for-elementor' ), '.lgae-cf__msg--error, {{WRAPPER}} .lgae-cf__error', 'color', '#b32d2e' );
		$this->end_controls_section();
	}

	/**
	 * Id of the page that holds this widget.
	 *
	 * @return int
	 */
	private function page_id() {
		$doc = \Elementor\Plugin::$instance->documents->get_current();
		return $doc ? (int) $doc->get_main_id() : (int) get_the_ID();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$fields = is_array( $s['fields'] ) ? $s['fields'] : array();
		$uid    = 'lgae-cf-' . $this->get_id();
		$labels = 'yes' === $s['show_labels'];
		$star   = $labels && 'yes' === $s['mark_required'];

		echo '<form class="lgae-cf' . ( 'yes' === $s['stack_mobile'] ? ' lgae-cf--stack' : '' ) . '" method="post" novalidate data-lgae-cf="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-lgae-cf-error="' . esc_attr( $s['error_message'] ) . '">';
		echo '<input type="hidden" name="action" value="lgae_contact_form" />';
		echo '<input type="hidden" name="post_id" value="' . esc_attr( $this->page_id() ) . '" />';
		echo '<input type="hidden" name="widget_id" value="' . esc_attr( $this->get_id() ) . '" />';
		echo '<input type="hidden" name="nonce" value="' . esc_attr( wp_create_nonce( 'lgae_contact_form' ) ) . '" />';
		echo '<input type="hidden" name="lgae_t" value="' . esc_attr( time() ) . '" />';
		echo '<div class="lgae-cf__trap" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'laghavi-addons-for-elementor' ) . ' <input type="text" name="lgae_website" tabindex="-1" autocomplete="off" /></label></div>';
		echo '<div class="lgae-cf__fields">';
		foreach ( $fields as $i => $f ) {
			$id    = isset( $f['_id'] ) ? sanitize_key( $f['_id'] ) : 'f' . $i;
			$type  = in_array( $f['field_type'], LGAE_Contact_Form::types(), true ) ? $f['field_type'] : 'text';
			$width = in_array( (string) $f['field_width'], array( '100', '50', '33' ), true ) ? (string) $f['field_width'] : '100';
			$req   = 'yes' === $f['field_required'];
			$fid   = $uid . '-' . $id;
			$label = (string) $f['field_label'];
			$ph    = (string) $f['field_placeholder'];
			$attr  = ' id="' . esc_attr( $fid ) . '" name="lgae_f[' . esc_attr( $id ) . ']" class="lgae-cf__input"' . ( $req ? ' required aria-required="true"' : '' );
			if ( ! $labels && '' !== $label ) {
				$attr .= ' aria-label="' . esc_attr( $label ) . '"';
			}
			echo '<div class="lgae-cf__field lgae-cf__field--w' . esc_attr( $width ) . ' elementor-repeater-item-' . esc_attr( $id ) . '">';
			if ( $labels && '' !== $label ) {
				echo '<label class="lgae-cf__label" for="' . esc_attr( $fid ) . '">' . esc_html( $label ) . ( $star && $req ? ' <span class="lgae-cf__star" aria-hidden="true">*</span>' : '' ) . '</label>';
			}
			if ( 'textarea' === $type ) {
				$rows = max( 2, min( 20, (int) $f['field_rows'] ) );
				echo '<textarea' . $attr . ' rows="' . esc_attr( $rows ) . '" placeholder="' . esc_attr( $ph ) . '"></textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
			} elseif ( 'select' === $type ) {
				echo '<select' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
				if ( '' !== $ph ) {
					echo '<option value="">' . esc_html( $ph ) . '</option>';
				}
				foreach ( LGAE_Contact_Form::options( $f['field_options'] ) as $opt ) {
					echo '<option value="' . esc_attr( $opt ) . '">' . esc_html( $opt ) . '</option>';
				}
				echo '</select>';
			} else {
				$auto = array(
					'email' => 'email',
					'tel'   => 'tel',
					'url'   => 'url',
				);
				echo '<input type="' . esc_attr( $type ) . '"' . $attr . ' placeholder="' . esc_attr( $ph ) . '"' . ( isset( $auto[ $type ] ) ? ' autocomplete="' . esc_attr( $auto[ $type ] ) . '"' : '' ) . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
			}
			echo '<span class="lgae-cf__error" hidden></span>';
			echo '</div>';
		}
		echo '</div>';
		echo '<div class="lgae-cf__submit"><button type="submit" class="lgae-cf__button"><span class="lgae-cf__button-text">' . esc_html( $s['button_text'] ) . '</span>';
		echo self::icon_html( $s['button_icon'], 'lgae-cf__button-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor's icon markup.
		echo '</button></div>';
		echo '<div class="lgae-cf__msg" role="status" aria-live="polite" hidden></div>';
		echo '</form>';
	}
}
