<?php
/**
 * Shared base for the form styler widgets (Contact Form 7, WPForms, Fluent Forms, Gravity Forms, Ninja Forms, weForms):
 * pick a form, print it, and style the container, labels, fields, focus, placeholders, radio buttons and checkboxes,
 * the submit button and the messages.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

/**
 * Base form styler.
 */
abstract class LGAE_Form_Widget extends LGAE_Widget {

	/**
	 * Name of the form plugin, e.g. "Contact Form 7".
	 *
	 * @return string
	 */
	abstract protected function plugin_name();

	/**
	 * Forms to choose from.
	 *
	 * @return array id => title
	 */
	abstract protected function forms();

	/**
	 * HTML of one form.
	 *
	 * @param int   $id Form ID.
	 * @param array $s  Widget settings.
	 * @return string
	 */
	abstract protected function form_html( $id, $s );

	/**
	 * CSS selectors of the plugin's markup, relative to the widget.
	 * Keys: label, check_label, submit, error, invalid, success, failure, title, description.
	 *
	 * @return array
	 */
	abstract protected function parts();

	/**
	 * Where to make a new form.
	 *
	 * @return string Admin URL.
	 */
	protected function new_form_url() {
		return admin_url();
	}

	/**
	 * Can the form plugin hide its title and description?
	 *
	 * @return bool
	 */
	protected function has_title_option() {
		return false;
	}

	/**
	 * Forms, read once per request.
	 *
	 * @return array id => title
	 */
	protected function form_list() {
		static $cache = array();
		$k = static::LGAE_KEY;
		if ( ! isset( $cache[ $k ] ) ) {
			$cache[ $k ] = $this->forms();
		}
		return $cache[ $k ];
	}

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-form-horizontal';
	}

	/**
	 * Shared stylesheet for every form widget.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		$out = parent::get_style_depends();
		if ( ! wp_style_is( 'lgae-forms', 'registered' ) ) {
			wp_register_style( 'lgae-forms', LGAE_URL . 'assets/css/forms.css', array( 'lgae-common' ), LGAE_VERSION );
		}
		$out[] = 'lgae-forms';
		return $out;
	}

	/**
	 * Selector list inside the widget.
	 *
	 * @param string $selectors Comma-separated selectors.
	 * @param string $suffix    Added to each one, e.g. ':hover'.
	 * @return string
	 */
	protected function sel( $selectors, $suffix = '' ) {
		$out = array();
		foreach ( explode( ',', $selectors ) as $one ) {
			$one = trim( $one );
			if ( '' !== $one ) {
				$out[] = '{{WRAPPER}} .lgae-form ' . $one . $suffix;
			}
		}
		return implode( ', ', $out );
	}

	/**
	 * Text, email, number... fields, drop-downs and text areas.
	 *
	 * @return string
	 */
	protected function fields() {
		return 'input:not([type=submit]):not([type=button]):not([type=checkbox]):not([type=radio]):not([type=hidden]):not([type=file]):not([type=image]):not([type=reset]):not([type=range]), select, textarea';
	}

	/**
	 * One part's selector.
	 *
	 * @param string $key Part key.
	 * @return string
	 */
	protected function part( $key ) {
		$p = $this->parts();
		return isset( $p[ $key ] ) ? $p[ $key ] : '';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$forms = $this->form_list();

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_form', array( 'label' => __( 'Form', 'laghavi-addons-for-elementor' ) ) );
		if ( $forms ) {
			$this->add_control(
				'form_id',
				array(
					'label'       => __( 'Form', 'laghavi-addons-for-elementor' ),
					'type'        => Controls_Manager::SELECT,
					'options'     => array( '' => __( '— Pick a form —', 'laghavi-addons-for-elementor' ) ) + $forms,
					'default'     => (string) key( $forms ),
					'label_block' => true,
				)
			);
		} else {
			$this->add_control(
				'form_id',
				array(
					'type'    => Controls_Manager::HIDDEN,
					'default' => '',
				)
			);
			$this->add_control(
				'no_forms',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					/* translators: %s: plugin name. */
					'raw'             => esc_html( sprintf( __( 'There are no %s forms yet. Make one first, then come back.', 'laghavi-addons-for-elementor' ), $this->plugin_name() ) ) . ' <a href="' . esc_url( $this->new_form_url() ) . '" target="_blank">' . esc_html__( 'Make a form', 'laghavi-addons-for-elementor' ) . '</a>',
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				)
			);
		}
		if ( $this->has_title_option() ) {
			$this->add_control(
				'show_title',
				array(
					'label'        => __( 'Show form title', 'laghavi-addons-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
				)
			);
			$this->add_control(
				'show_description',
				array(
					'label'        => __( 'Show form description', 'laghavi-addons-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
				)
			);
		}
		$this->add_control(
			'hide_labels',
			array(
				'label'        => __( 'Hide labels (screen readers still hear them)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'full_width',
			array(
				'label'        => __( 'Fields fill the width', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'custom_checks',
			array(
				'label'        => __( 'Restyle radio buttons and checkboxes', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->end_controls_section();

		$this->style_container();
		if ( $this->has_title_option() || '' !== $this->part( 'title' ) ) {
			$this->style_title();
		}
		$this->style_labels();
		$this->style_fields();
		$this->style_checks();
		$this->style_submit();
		$this->style_messages();
	}

	/**
	 * Style: form box.
	 */
	protected function style_container() {
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Form box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'box_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .lgae-form',
			)
		);
		$this->add_responsive_control(
			'box_max',
			array(
				'label'      => __( 'Widest', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 200,
						'max' => 1400,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-form' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'box_align',
			array(
				'label'                => __( 'Box position', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'left'   => 'margin-left: 0; margin-right: auto;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right'  => 'margin-left: auto; margin-right: 0;',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-form' => '{{VALUE}}' ),
			)
		);
		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-form' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .lgae-form',
			)
		);
		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-form' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgae-form',
			)
		);
		$this->add_control(
			'box_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-form' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'box_type',
				'label'    => __( 'Text font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-form',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style: form title and description.
	 */
	protected function style_title() {
		$this->start_controls_section(
			'section_title_style',
			array(
				'label' => __( 'Form title and description', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( $this->part( 'title' ) ) => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => $this->sel( $this->part( 'title' ) ),
			)
		);
		$this->add_control(
			'desc_color',
			array(
				'label'     => __( 'Description colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( $this->part( 'description' ) ) => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'desc_type',
				'label'    => __( 'Description font', 'laghavi-addons-for-elementor' ),
				'selector' => $this->sel( $this->part( 'description' ) ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style: labels.
	 */
	protected function style_labels() {
		$label = $this->sel( $this->part( 'label' ) );
		$this->start_controls_section(
			'section_label_style',
			array(
				'label'     => __( 'Labels', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'hide_labels!' => 'yes' ),
			)
		);
		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $label => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_type',
				'selector' => $label,
			)
		);
		$this->add_responsive_control(
			'label_gap',
			array(
				'label'      => __( 'Space below a label', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-form' => '--lgae-form-label-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		if ( '' !== $this->part( 'required' ) ) {
			$this->add_control(
				'required_color',
				array(
					'label'     => __( 'Required mark colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $this->sel( $this->part( 'required' ) ) => 'color: {{VALUE}};' ),
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Style: fields, focus and placeholders.
	 */
	protected function style_fields() {
		$f = $this->sel( $this->fields() );
		$this->start_controls_section(
			'section_field_style',
			array(
				'label' => __( 'Fields', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'field_type',
				'selector' => $f,
			)
		);
		$this->add_responsive_control(
			'field_padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $f => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'field_height',
			array(
				'label'      => __( 'Field height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 24,
						'max' => 100,
					),
				),
				'selectors'  => array( $this->sel( 'input:not([type=submit]):not([type=button]):not([type=checkbox]):not([type=radio]):not([type=hidden]):not([type=file]):not([type=image]):not([type=reset]):not([type=range]), select:not([multiple])' ) => 'height: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'textarea_height',
			array(
				'label'      => __( 'Text area height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 40,
						'max' => 600,
					),
				),
				'selectors'  => array( $this->sel( 'textarea' ) => 'height: {{SIZE}}{{UNIT}}; min-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'field_gap',
			array(
				'label'      => __( 'Space between fields', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-form' => '--lgae-form-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'field_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $f => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);

		$this->start_controls_tabs( 'field_tabs' );
		$this->start_controls_tab( 'field_tab_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'field_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $f => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'field_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $f => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'field_border',
				'selector' => $f,
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'field_shadow',
				'selector' => $f,
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'field_tab_focus', array( 'label' => __( 'Focus', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'field_focus_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( $this->fields(), ':focus' ) => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'field_focus_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( $this->fields(), ':focus' ) => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'field_focus_border',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( $this->fields(), ':focus' ) => 'border-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'field_focus_ring',
			array(
				'label'       => __( 'Focus ring colour', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::COLOR,
				'selectors'   => array( '{{WRAPPER}} .lgae-form' => '--lgae-form-ring: {{VALUE}};' ),
				'description' => __( 'Keep a visible focus ring so keyboard users can see where they are.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_control(
			'placeholder_heading',
			array(
				'label'     => __( 'Placeholder text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'placeholder_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( 'input, textarea', '::placeholder' ) => 'color: {{VALUE}}; opacity: 1;' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'placeholder_type',
				'selector' => $this->sel( 'input, textarea', '::placeholder' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style: radio buttons and checkboxes.
	 */
	protected function style_checks() {
		$this->start_controls_section(
			'section_check_style',
			array(
				'label' => __( 'Radio buttons and checkboxes', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'check_size',
			array(
				'label'      => __( 'Size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 12,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-form' => '--lgae-check-size: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'custom_checks' => 'yes' ),
			)
		);
		$this->add_control(
			'check_border',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-form' => '--lgae-check-border: {{VALUE}};' ),
				'condition' => array( 'custom_checks' => 'yes' ),
			)
		);
		$this->add_control(
			'check_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-form' => '--lgae-check-bg: {{VALUE}};' ),
				'condition' => array( 'custom_checks' => 'yes' ),
			)
		);
		$this->add_control(
			'check_on',
			array(
				'label'     => __( 'Ticked colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-form' => '--lgae-check-on: {{VALUE}}; accent-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'check_radius',
			array(
				'label'      => __( 'Checkbox corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 20 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-form' => '--lgae-check-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'custom_checks' => 'yes' ),
			)
		);
		$this->add_control(
			'check_label_color',
			array(
				'label'     => __( 'Option text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( $this->part( 'check_label' ) ) => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'check_label_type',
				'label'    => __( 'Option text font', 'laghavi-addons-for-elementor' ),
				'selector' => $this->sel( $this->part( 'check_label' ) ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Style: submit button.
	 */
	protected function style_submit() {
		$b = $this->sel( $this->part( 'submit' ) );
		$this->start_controls_section(
			'section_button_style',
			array(
				'label' => __( 'Submit button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'button_width',
			array(
				'label'                => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::SELECT,
				'default'              => '',
				'options'              => array(
					''     => __( 'Fit the text', 'laghavi-addons-for-elementor' ),
					'full' => __( 'Full width', 'laghavi-addons-for-elementor' ),
				),
				'selectors_dictionary' => array(
					''     => 'width: auto;',
					'full' => 'width: 100%;',
				),
				'selectors'            => array( $b => '{{VALUE}}' ),
			)
		);
		$this->add_responsive_control(
			'button_align',
			array(
				'label'     => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-form' => '--lgae-form-button-align: {{VALUE}};' ),
				'condition' => array( 'button_width' => '' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_type',
				'selector' => $b,
			)
		);
		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( $b => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; height: auto;' ),
			)
		);
		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array( $b => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'button_border',
				'selector' => $b,
			)
		);
		$this->start_controls_tabs( 'button_tabs' );
		foreach ( array(
			'normal' => __( 'Normal', 'laghavi-addons-for-elementor' ),
			'hover'  => __( 'Hover', 'laghavi-addons-for-elementor' ),
		) as $state => $label ) {
			$sel = 'hover' === $state ? $this->sel( $this->part( 'submit' ), ':hover' ) . ', ' . $this->sel( $this->part( 'submit' ), ':focus-visible' ) : $b;
			$sfx = 'hover' === $state ? '_hover' : '';
			$this->start_controls_tab( 'button_tab_' . $state, array( 'label' => $label ) );
			$this->add_control(
				'button_color' . $sfx,
				array(
					'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'color: {{VALUE}};' ),
				)
			);
			$this->add_group_control(
				Group_Control_Background::get_type(),
				array(
					'name'     => 'button_bg' . $sfx,
					'types'    => array( 'classic', 'gradient' ),
					'exclude'  => array( 'image' ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Not a query argument.
					'selector' => $sel,
				)
			);
			$this->add_control(
				'button_bcolor' . $sfx,
				array(
					'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'border-color: {{VALUE}};' ),
				)
			);
			$this->add_group_control(
				Group_Control_Box_Shadow::get_type(),
				array(
					'name'     => 'button_shadow' . $sfx,
					'selector' => $sel,
				)
			);
			if ( 'hover' === $state ) {
				$this->add_control(
					'button_lift',
					array(
						'label'        => __( 'Lift a little', 'laghavi-addons-for-elementor' ),
						'type'         => Controls_Manager::SWITCHER,
						'return_value' => 'yes',
						'selectors'    => array( $sel => 'transform: translateY(-2px);' ),
					)
				);
			}
			$this->end_controls_tab();
		}
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Style: error and success messages.
	 */
	protected function style_messages() {
		$this->start_controls_section(
			'section_message_style',
			array(
				'label' => __( 'Messages', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'error_heading',
			array(
				'label' => __( 'Field errors', 'laghavi-addons-for-elementor' ),
				'type'  => Controls_Manager::HEADING,
			)
		);
		$this->add_control(
			'error_color',
			array(
				'label'     => __( 'Error text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( $this->part( 'error' ) ) => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'error_type',
				'label'    => __( 'Error text font', 'laghavi-addons-for-elementor' ),
				'selector' => $this->sel( $this->part( 'error' ) ),
			)
		);
		$this->add_control(
			'invalid_border',
			array(
				'label'     => __( 'Border of a field with an error', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( $this->sel( $this->part( 'invalid' ) ) => 'border-color: {{VALUE}};' ),
			)
		);
		foreach ( array(
			'success' => __( 'Success message', 'laghavi-addons-for-elementor' ),
			'failure' => __( 'Form error message', 'laghavi-addons-for-elementor' ),
		) as $k => $label ) {
			$sel = $this->sel( $this->part( $k ) );
			if ( '' === $sel ) {
				continue;
			}
			$this->add_control(
				$k . '_heading',
				array(
					'label'     => $label,
					'type'      => Controls_Manager::HEADING,
					'separator' => 'before',
				)
			);
			$this->add_control(
				$k . '_color',
				array(
					'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				$k . '_bg',
				array(
					'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'background-color: {{VALUE}};' ),
				)
			);
			$this->add_control(
				$k . '_border',
				array(
					'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( $sel => 'border-color: {{VALUE}};' ),
				)
			);
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array(
					'name'     => $k . '_type',
					'selector' => $sel,
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Is this the Elementor editor or its preview?
	 *
	 * @return bool
	 */
	protected static function in_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		return ( isset( $el->editor ) && $el->editor->is_edit_mode() ) || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$id    = isset( $s['form_id'] ) ? absint( $s['form_id'] ) : 0;
		$forms = $this->form_list();
		if ( ! $id || ! isset( $forms[ $id ] ) ) {
			if ( self::in_editor() ) {
				/* translators: %s: plugin name. */
				echo '<div class="lgae-form-empty">' . esc_html( sprintf( __( 'Pick a %s form in the widget settings.', 'laghavi-addons-for-elementor' ), $this->plugin_name() ) ) . '</div>';
			}
			return;
		}
		$cls = array( 'lgae-form', 'lgae-form--' . static::LGAE_KEY );
		if ( 'yes' === $s['hide_labels'] ) {
			$cls[] = 'lgae-form--no-labels';
		}
		if ( 'yes' === $s['full_width'] ) {
			$cls[] = 'lgae-form--full';
		}
		if ( 'yes' === $s['custom_checks'] ) {
			$cls[] = 'lgae-form--checks';
		}
		echo '<div class="' . esc_attr( implode( ' ', $cls ) ) . '">';
		echo $this->form_html( $id, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup printed by the form plugin itself.
		echo '</div>';
	}
}
