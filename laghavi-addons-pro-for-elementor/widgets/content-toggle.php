<?php
/**
 * Content Switch: two or more contents (text or a saved Elementor template) and a switch, buttons or tabs to change between them.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Content Switch widget.
 */
class LGAEP_Widget_Content_Toggle extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'content-toggle';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-toggle';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Contents', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Option', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'content_type',
			array(
				'label'   => __( 'Content', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'text',
				'options' => array(
					'text'     => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
					'template' => __( 'Saved template', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'content',
			array(
				'label'     => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => __( 'Write the content for this option here.', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'content_type' => 'text' ),
			)
		);
		$r->add_control(
			'template',
			array(
				'label'     => __( 'Template', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => self::lgaep_templates(),
				'default'   => '',
				'condition' => array( 'content_type' => 'template' ),
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Contents', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'label'   => __( 'For individuals', 'laghavi-addons-pro-for-elementor' ),
						'content' => '<h3>' . __( 'Everything you need to get started', 'laghavi-addons-pro-for-elementor' ) . '</h3><p>' . __( 'Build a personal site in an afternoon with ready-made sections, friendly guides and free updates.', 'laghavi-addons-pro-for-elementor' ) . '</p>',
					),
					array(
						'label'   => __( 'For teams', 'laghavi-addons-pro-for-elementor' ),
						'content' => '<h3>' . __( 'Work together without stepping on toes', 'laghavi-addons-pro-for-elementor' ) . '</h3><p>' . __( 'Shared templates, roles for every team member and a history of every change.', 'laghavi-addons-pro-for-elementor' ) . '</p>',
					),
				),
				'title_field' => '{{{ label }}}',
			)
		);
		$this->add_control(
			'style',
			array(
				'label'       => __( 'Switch style', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'switch',
				'options'     => array(
					'switch'  => __( 'Toggle switch (two contents)', 'laghavi-addons-pro-for-elementor' ),
					'buttons' => __( 'Buttons in a pill', 'laghavi-addons-pro-for-elementor' ),
					'tabs'    => __( 'Underlined tabs', 'laghavi-addons-pro-for-elementor' ),
				),
				'description' => __( 'With more than two contents the toggle switch shows as buttons.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'active',
			array(
				'label'   => __( 'Show first', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'default' => 1,
			)
		);
		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Change effect', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fade',
				'options' => array(
					'fade'  => __( 'Fade', 'laghavi-addons-pro-for-elementor' ),
					'slide' => __( 'Fade and rise', 'laghavi-addons-pro-for-elementor' ),
					'none'  => __( 'None', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'switch_align',
			array(
				'label'     => __( 'Switch position', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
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
				),
				'selectors' => array( '{{WRAPPER}} .lgaep-content-toggle__bar' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'group',
			array(
				'label'       => __( 'Link with other switches (name)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'billing',
				'description' => __( 'Content Switches on the page with the same name change together.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_switch_style', __( 'Switch', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'accent', __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-content-toggle', '--lgaep-ct-accent', '#5B3DF5' );
		$this->lgaep_color( 'track', __( 'Track / pill background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-content-toggle', '--lgaep-ct-track', '#ECEAF7' );
		$this->lgaep_color( 'label_color', __( 'Label colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-content-toggle', '--lgaep-ct-label' );
		$this->lgaep_type( 'label_type', __( 'Label font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-content-toggle__bar button:not(#lgaep), {{WRAPPER}} .lgaep-content-toggle__label' );
		$this->lgaep_px( 'bar_gap', __( 'Space below the switch', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-content-toggle', '--lgaep-ct-gap', 28, 100 );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_content_style', __( 'Content', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'content_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-content-toggle__panel', 'color' );
		$this->lgaep_type( 'content_type_font', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-content-toggle__panel' );
		$this->add_responsive_control(
			'content_align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgaep-content-toggle__panel' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		$n     = count( $items );
		if ( ! $n ) {
			return;
		}
		$style = self::lgaep_pick( $s, 'style', array( 'switch', 'buttons', 'tabs' ), 'switch' );
		if ( 'switch' === $style && 2 !== $n ) {
			$style = 'buttons';
		}
		$active = max( 0, min( $n - 1, (int) self::lgaep_val( $s, 'active' ) - 1 ) );
		$effect = self::lgaep_pick( $s, 'effect', array( 'fade', 'slide', 'none' ), 'fade' );
		$uid    = 'lgaep-ct-' . $this->get_id();
		$group  = sanitize_key( self::lgaep_val( $s, 'group' ) );

		echo '<div class="lgaep-content-toggle lgaep-content-toggle--' . esc_attr( $style ) . ' lgaep-content-toggle--fx-' . esc_attr( $effect ) . '"' . ( '' !== $group ? ' data-group="' . esc_attr( $group ) . '"' : '' ) . '>';
		if ( 'switch' === $style ) {
			echo '<div class="lgaep-content-toggle__bar">';
			echo '<span class="lgaep-content-toggle__label" data-index="0" aria-hidden="true">' . esc_html( self::lgaep_val( $items[0], 'label' ) ) . '</span>';
			echo '<button type="button" class="lgaep-content-toggle__switch" role="switch" aria-checked="' . ( 1 === $active ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $uid . '-0 ' . $uid . '-1' ) . '">';
			/* translators: 1: first option, 2: second option. */
			echo '<span class="lgae-sr-only">' . esc_html( sprintf( __( 'Show %2$s instead of %1$s', 'laghavi-addons-pro-for-elementor' ), self::lgaep_val( $items[0], 'label' ), self::lgaep_val( $items[1], 'label' ) ) ) . '</span>';
			echo '<span class="lgaep-content-toggle__knob" aria-hidden="true"></span></button>';
			echo '<span class="lgaep-content-toggle__label" data-index="1" aria-hidden="true">' . esc_html( self::lgaep_val( $items[1], 'label' ) ) . '</span>';
			echo '</div>';
		} else {
			echo '<div class="lgaep-content-toggle__bar"><div class="lgaep-content-toggle__tabs" role="tablist">';
			foreach ( $items as $i => $item ) {
				$on = $i === $active;
				echo '<button type="button" class="lgaep-content-toggle__tab" role="tab" id="' . esc_attr( $uid . '-tab-' . $i ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $uid . '-' . $i ) . '"' . ( $on ? '' : ' tabindex="-1"' ) . '>' . esc_html( self::lgaep_val( $item, 'label' ) ) . '</button>';
			}
			echo '</div></div>';
		}
		echo '<div class="lgaep-content-toggle__panels">';
		foreach ( $items as $i => $item ) {
			$attrs = 'switch' === $style ? ' aria-label="' . esc_attr( self::lgaep_val( $item, 'label' ) ) . '" role="region"' : ' role="tabpanel" tabindex="0" aria-labelledby="' . esc_attr( $uid . '-tab-' . $i ) . '"';
			echo '<div class="lgaep-content-toggle__panel elementor-repeater-item-' . esc_attr( $item['_id'] ) . '" id="' . esc_attr( $uid . '-' . $i ) . '"' . $attrs . ( $i === $active ? '' : ' hidden' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is built from escaped parts.
			echo $this->lgaep_item_content( $item, 'content_type', 'content', 'template' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitised in lgaep_item_content().
			echo '</div>';
		}
		echo '</div></div>';
	}
}
