<?php
/**
 * Search Form: an inline search box with a button, or an icon that opens a full-screen or dropdown search,
 * with optional live results from the WordPress search API.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

/**
 * Search Form widget.
 */
class LGAE_Widget_Search_Form extends LGAE_Widget {

	const LGAE_KEY = 'search-form';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-search';
	}

	/**
	 * Post types a visitor can search.
	 *
	 * @return array name => label
	 */
	private static function post_types() {
		$out = array( '' => __( 'Everything', 'laghavi-addons-for-elementor' ) );
		foreach ( get_post_types(
			array(
				'public'              => true,
				'exclude_from_search' => false,
			),
			'objects'
		) as $pt ) {
			if ( 'attachment' === $pt->name ) {
				continue;
			}
			$out[ $pt->name ] = $pt->labels->name;
		}
		return $out;
	}

	/**
	 * Icons.
	 *
	 * @param string $name search|close.
	 * @return string
	 */
	private static function svg( $name ) {
		if ( 'close' === $name ) {
			return '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
		}
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M20 20l-4-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_search', array( 'label' => __( 'Search', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'inline',
				'options' => array(
					'inline'     => __( 'Search box with button', 'laghavi-addons-for-elementor' ),
					'fullscreen' => __( 'Icon that opens a full-screen search', 'laghavi-addons-for-elementor' ),
					'dropdown'   => __( 'Icon that opens a dropdown search', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'placeholder',
			array(
				'label'   => __( 'Placeholder', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Search…', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'button',
			array(
				'label'   => __( 'Button shows', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => array(
					'icon' => __( 'Icon', 'laghavi-addons-for-elementor' ),
					'text' => __( 'Text', 'laghavi-addons-for-elementor' ),
					'both' => __( 'Icon and text', 'laghavi-addons-for-elementor' ),
					'none' => __( 'No button (press Enter)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Search', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'button' => array( 'text', 'both' ) ),
			)
		);
		$this->add_control(
			'post_type',
			array(
				'label'     => __( 'Search in', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => self::post_types(),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'live',
			array(
				'label'        => __( 'Live results while typing', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'live_count',
			array(
				'label'     => __( 'Number of live results', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 20,
				'default'   => 5,
				'condition' => array( 'live' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Icon alignment', 'laghavi-addons-for-elementor' ),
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
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => 'justify-content: {{VALUE}};' ),
				'condition' => array( 'layout!' => 'inline' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: box ---------- */
		$this->start_controls_section(
			'section_input_style',
			array(
				'label' => __( 'Search box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 160,
						'max' => 900,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'layout!' => 'fullscreen' ),
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'      => __( 'Height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 30,
						'max' => 80,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-h: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'input_type',
				'selector' => '{{WRAPPER}} .lgae-search-form__input',
			)
		);
		$this->add_control(
			'input_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'input_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'input_border',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-border: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'input_border_focus',
			array(
				'label'     => __( 'Border colour when typing', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-focus: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'border_width',
			array(
				'label'      => __( 'Border thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 6 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-bw: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgae-search-form__form',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: button ---------- */
		$this->start_controls_section(
			'section_button_style',
			array(
				'label'     => __( 'Button', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'button!' => 'none' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_type',
				'selector' => '{{WRAPPER}} .lgae-search-form__submit',
			)
		);
		$this->start_controls_tabs( 'button_tabs' );
		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-btn-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-btn-bg: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'button_color_hover',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-btn-color-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg_hover',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-btn-bg-hover: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control(
			'button_width',
			array(
				'label'      => __( 'Button width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 30,
						'max' => 200,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-btn-w: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: icon and overlay ---------- */
		$this->start_controls_section(
			'section_icon_style',
			array(
				'label'     => __( 'Search icon and panel', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout!' => 'inline' ),
			)
		);
		$this->add_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 12,
						'max' => 60,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-icon: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-icon-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_color_hover',
			array(
				'label'     => __( 'Icon colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-icon-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'overlay_bg',
			array(
				'label'     => __( 'Full-screen background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-overlay: {{VALUE}};' ),
				'condition' => array( 'layout' => 'fullscreen' ),
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Full-screen text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-overlay-color: {{VALUE}};' ),
				'condition' => array( 'layout' => 'fullscreen' ),
			)
		);
		$this->add_control(
			'panel_bg',
			array(
				'label'     => __( 'Dropdown background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-panel: {{VALUE}};' ),
				'condition' => array( 'layout' => 'dropdown' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: live results ---------- */
		$this->start_controls_section(
			'section_results_style',
			array(
				'label'     => __( 'Live results', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'live' => 'yes' ),
			)
		);
		$this->add_control(
			'results_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-results-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'results_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-results-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'results_hover',
			array(
				'label'     => __( 'Highlight colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-search-form' => '--lgae-search-results-hover: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$layout = in_array( $s['layout'], array( 'inline', 'fullscreen', 'dropdown' ), true ) ? $s['layout'] : 'inline';
		$btn    = in_array( $s['button'], array( 'icon', 'text', 'both', 'none' ), true ) ? $s['button'] : 'icon';
		$uid    = 'lgae-search-' . $this->get_id();
		$types  = self::post_types();
		$pt     = isset( $s['post_type'] ) && '' !== $s['post_type'] && isset( $types[ $s['post_type'] ] ) ? $s['post_type'] : '';
		$live   = 'yes' === $s['live'];
		$data   = array(
			'live'  => $live,
			'rest'  => esc_url_raw( rest_url( 'wp/v2/search' ) ),
			'type'  => $pt,
			'count' => max( 1, min( 20, (int) $s['live_count'] ) ),
			'none'  => __( 'Nothing found.', 'laghavi-addons-for-elementor' ),
			/* translators: %d: number of results. */
			'found' => __( '%d results found.', 'laghavi-addons-for-elementor' ),
			'all'   => __( 'See all results', 'laghavi-addons-for-elementor' ),
		);
		$value  = get_search_query();

		echo '<div class="lgae-search-form lgae-search-form--' . esc_attr( $layout ) . '" data-lgae-search="' . esc_attr( wp_json_encode( $data ) ) . '">';
		if ( 'inline' !== $layout ) {
			echo '<button type="button" class="lgae-search-form__open" aria-expanded="false" aria-controls="' . esc_attr( $uid . '-box' ) . '" aria-label="' . esc_attr__( 'Open search', 'laghavi-addons-for-elementor' ) . '">' . self::svg( 'search' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		}
		echo '<div class="lgae-search-form__box" id="' . esc_attr( $uid . '-box' ) . '"' . ( 'fullscreen' === $layout ? ' role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Search', 'laghavi-addons-for-elementor' ) . '"' : '' ) . '>';
		echo '<form class="lgae-search-form__form" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">';
		echo '<label class="lgae-sr-only" for="' . esc_attr( $uid . '-input' ) . '">' . esc_html__( 'Search for:', 'laghavi-addons-for-elementor' ) . '</label>';
		echo '<input class="lgae-search-form__input" type="search" name="s" id="' . esc_attr( $uid . '-input' ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $s['placeholder'] ) . '"' . ( $live ? ' autocomplete="off" aria-controls="' . esc_attr( $uid . '-results' ) . '"' : '' ) . ' />';
		if ( '' !== $pt ) {
			echo '<input type="hidden" name="post_type" value="' . esc_attr( $pt ) . '" />';
		}
		if ( 'none' !== $btn ) {
			echo '<button type="submit" class="lgae-search-form__submit">';
			if ( 'text' !== $btn ) {
				echo self::svg( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			}
			if ( 'icon' === $btn ) {
				echo '<span class="lgae-sr-only">' . esc_html__( 'Search', 'laghavi-addons-for-elementor' ) . '</span>';
			} else {
				echo '<span class="lgae-search-form__btn-text">' . esc_html( $s['button_text'] ) . '</span>';
			}
			echo '</button>';
		}
		echo '</form>';
		if ( $live ) {
			echo '<div class="lgae-search-form__results" id="' . esc_attr( $uid . '-results' ) . '" hidden></div>';
			echo '<p class="lgae-sr-only lgae-search-form__status" aria-live="polite"></p>';
		}
		if ( 'fullscreen' === $layout ) {
			echo '<button type="button" class="lgae-search-form__close" aria-label="' . esc_attr__( 'Close search', 'laghavi-addons-for-elementor' ) . '">' . self::svg( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		}
		echo '</div></div>';
	}
}
