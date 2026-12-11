<?php
/**
 * Dual Colour Heading: a heading in two or three parts with their own colours or gradient text,
 * an optional sub-title, a line or icon separator and large faded background text.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Text_Shadow;
use Elementor\Icons_Manager;

/**
 * Dual heading widget.
 */
class LGAE_Widget_Dual_Heading extends LGAE_Widget {

	const LGAE_KEY = 'dual-heading';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-heading';
	}

	/**
	 * Left / centre / right choices.
	 *
	 * @return array
	 */
	private static function align_options() {
		return array(
			'left'   => array(
				'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
				'icon'  => 'eicon-text-align-left',
			),
			'center' => array(
				'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
				'icon'  => 'eicon-text-align-center',
			),
			'right'  => array(
				'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
				'icon'  => 'eicon-text-align-right',
			),
		);
	}

	/**
	 * Colour or gradient controls for one heading part.
	 *
	 * @param string $p       Prefix (first|second|third).
	 * @param string $label   Section label.
	 * @param string $color   Default colour.
	 * @param string $fill    Default fill type.
	 * @param array  $cond    Section condition.
	 */
	private function part_style( $p, $label, $color, $fill, $cond = array() ) {
		$this->start_controls_section(
			'section_' . $p . '_style',
			array(
				'label'     => $label,
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => $cond,
			)
		);
		$this->add_control(
			$p . '_fill',
			array(
				'label'   => __( 'Fill', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => $fill,
				'toggle'  => false,
				'options' => array(
					'color'    => array(
						'title' => __( 'Colour', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-paint-brush',
					),
					'gradient' => array(
						'title' => __( 'Gradient', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-barcode',
					),
				),
			)
		);
		$this->add_control(
			$p . '_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => $color,
				'selectors' => array( '{{WRAPPER}} .lgae-dual-heading__' . $p => '--lgae-dh-c1: {{VALUE}};' ),
			)
		);
		$this->add_control(
			$p . '_color2',
			array(
				'label'     => __( 'Second gradient colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#5b3df5',
				'selectors' => array( '{{WRAPPER}} .lgae-dual-heading__' . $p => '--lgae-dh-c2: {{VALUE}};' ),
				'condition' => array( $p . '_fill' => 'gradient' ),
			)
		);
		$this->add_control(
			$p . '_angle',
			array(
				'label'      => __( 'Gradient angle', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'deg' ),
				'range'      => array(
					'deg' => array(
						'min' => 0,
						'max' => 360,
					),
				),
				'default'    => array(
					'size' => 90,
					'unit' => 'deg',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-heading__' . $p => '--lgae-dh-angle: {{SIZE}}deg;' ),
				'condition'  => array( $p . '_fill' => 'gradient' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $p . '_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-dual-heading__' . $p,
			)
		);
		$this->add_control(
			$p . '_bg',
			array(
				'label'     => __( 'Background behind the words', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-dual-heading__' . $p => 'background-color: {{VALUE}}; padding: 0 .2em; border-radius: 4px;' ),
				'condition' => array( $p . '_fill' => 'color' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content: heading ---------- */
		$this->start_controls_section( 'section_heading', array( 'label' => __( 'Heading', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'first',
			array(
				'label'       => __( 'First part', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Build pages', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'second',
			array(
				'label'       => __( 'Second part (highlighted)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'people remember', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'third',
			array(
				'label'       => __( 'Third part (optional)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'stacked',
			array(
				'label'        => __( 'Put each part on its own line', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1'  => 'H1',
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
					'p'   => 'p',
				),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$this->add_control(
			'subtitle',
			array(
				'label'     => __( 'Sub-title', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'rows'      => 2,
				'default'   => __( 'Clean sections, quick to edit and easy on the eye.', 'laghavi-addons-for-elementor' ),
				'dynamic'   => array( 'active' => true ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'subtitle_pos',
			array(
				'label'   => __( 'Sub-title position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'below',
				'options' => array(
					'above' => __( 'Above the heading', 'laghavi-addons-for-elementor' ),
					'below' => __( 'Below the heading', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'bg_text',
			array(
				'label'       => __( 'Background text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'Large faded text behind the heading. Leave empty for none.', 'laghavi-addons-for-elementor' ),
				'separator'   => 'before',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => self::align_options(),
				'selectors_dictionary' => array(
					'left'   => 'left; --lgae-dh-items: flex-start',
					'center' => 'center; --lgae-dh-items: center',
					'right'  => 'right; --lgae-dh-items: flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-dual-heading' => '--lgae-dh-align: {{VALUE}};' ),
				'separator'            => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Content: separator ---------- */
		$this->start_controls_section( 'section_separator', array( 'label' => __( 'Separator', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'sep',
			array(
				'label'   => __( 'Separator', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'line',
				'options' => array(
					'none' => __( 'None', 'laghavi-addons-for-elementor' ),
					'line' => __( 'Line', 'laghavi-addons-for-elementor' ),
					'icon' => __( 'Line with icon', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'sep_icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
				'condition' => array( 'sep' => 'icon' ),
			)
		);
		$this->add_control(
			'sep_pos',
			array(
				'label'     => __( 'Position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'middle',
				'options'   => array(
					'top'    => __( 'At the top', 'laghavi-addons-for-elementor' ),
					'middle' => __( 'Between heading and sub-title', 'laghavi-addons-for-elementor' ),
					'bottom' => __( 'At the bottom', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'sep!' => 'none' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->part_style( 'first', __( 'First part', 'laghavi-addons-for-elementor' ), '#1b1449', 'color' );
		$this->part_style( 'second', __( 'Second part', 'laghavi-addons-for-elementor' ), '#e2156b', 'gradient' );
		$this->part_style( 'third', __( 'Third part', 'laghavi-addons-for-elementor' ), '#1b1449', 'color', array( 'third!' => '' ) );

		$this->start_controls_section(
			'section_title_style',
			array(
				'label' => __( 'Whole heading', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-dual-heading__title',
			)
		);
		$this->add_group_control(
			Group_Control_Text_Shadow::get_type(),
			array(
				'name'     => 'title_shadow',
				'selector' => '{{WRAPPER}} .lgae-dual-heading__title',
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between items', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 14,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-heading' => '--lgae-dh-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_sub_style',
			array(
				'label'     => __( 'Sub-title', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'subtitle!' => '' ),
			)
		);
		$this->add_control(
			'sub_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-dual-heading__sub' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sub_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-dual-heading__sub',
			)
		);
		$this->add_responsive_control(
			'sub_width',
			array(
				'label'      => __( 'Maximum width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 1200,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-heading__sub' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_sep_style',
			array(
				'label'     => __( 'Separator', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'sep!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			'sep_width',
			array(
				'label'      => __( 'Line width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 400 ) ),
				'default'    => array(
					'size' => 60,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-heading' => '--lgae-dh-sep-w: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'sep_height',
			array(
				'label'      => __( 'Line thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 12,
					),
				),
				'default'    => array(
					'size' => 3,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-heading' => '--lgae-dh-sep-h: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'sep_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-dual-heading' => '--lgae-dh-sep: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'sep_icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 80,
					),
				),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-heading__sep-icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'sep' => 'icon' ),
			)
		);
		$this->add_control(
			'sep_icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-dual-heading__sep-icon' => 'color: {{VALUE}};' ),
				'condition' => array( 'sep' => 'icon' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_bg_style',
			array(
				'label'     => __( 'Background text', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'bg_text!' => '' ),
			)
		);
		$this->add_control(
			'bg_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(27,20,73,0.06)',
				'selectors' => array( '{{WRAPPER}} .lgae-dual-heading__bg' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'bg_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-dual-heading__bg',
			)
		);
		$this->add_control(
			'bg_outline',
			array(
				'label'        => __( 'Outline only', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_responsive_control(
			'bg_y',
			array(
				'label'      => __( 'Move up or down', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => -100,
						'max' => 100,
					),
				),
				'default'    => array(
					'size' => 0,
					'unit' => '%',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-dual-heading' => '--lgae-dh-bg-y: {{SIZE}}%;' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$tag   = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['tag'] : 'h2';
		$sep   = in_array( $s['sep'], array( 'none', 'line', 'icon' ), true ) ? $s['sep'] : 'line';
		$pos   = in_array( $s['sep_pos'], array( 'top', 'middle', 'bottom' ), true ) ? $s['sep_pos'] : 'middle';
		$parts = '';
		foreach ( array( 'first', 'second', 'third' ) as $p ) {
			$text = isset( $s[ $p ] ) ? trim( (string) $s[ $p ] ) : '';
			if ( '' === $text ) {
				continue;
			}
			$fill   = ( isset( $s[ $p . '_fill' ] ) && 'gradient' === $s[ $p . '_fill' ] ) ? ' lgae-dual-heading--gradient' : '';
			$parts .= '<span class="lgae-dual-heading__part lgae-dual-heading__' . $p . $fill . '">' . esc_html( $text ) . '</span> ';
		}

		$title = '';
		if ( '' !== $parts ) {
			$inner = trim( $parts );
			if ( ! empty( $s['link']['url'] ) ) {
				$this->add_link_attributes( 'link', $s['link'] );
				$inner = '<a class="lgae-dual-heading__link" ' . $this->get_render_attribute_string( 'link' ) . '>' . $inner . '</a>';
			}
			$title = '<' . esc_html( $tag ) . ' class="lgae-dual-heading__title">' . $inner . '</' . esc_html( $tag ) . '>';
		}
		$sub = '' !== trim( (string) $s['subtitle'] ) ? '<p class="lgae-dual-heading__sub">' . nl2br( esc_html( $s['subtitle'] ) ) . '</p>' : '';

		$line = '';
		if ( 'none' !== $sep ) {
			$icon = '';
			if ( 'icon' === $sep ) {
				$icon = Icons_Manager::try_get_icon_html( $s['sep_icon'], array( 'aria-hidden' => 'true' ) );
				$icon = $icon ? '<span class="lgae-dual-heading__sep-icon">' . $icon . '</span><span class="lgae-dual-heading__sep-line"></span>' : '';
			}
			$line = '<div class="lgae-dual-heading__sep lgae-dual-heading__sep--' . esc_attr( $sep ) . '" aria-hidden="true"><span class="lgae-dual-heading__sep-line"></span>' . $icon . '</div>';
		}

		$order = 'above' === $s['subtitle_pos'] ? array( $sub, $title ) : array( $title, $sub );
		if ( 'top' === $pos ) {
			array_unshift( $order, $line );
		} elseif ( 'bottom' === $pos ) {
			$order[] = $line;
		} else {
			array_splice( $order, 1, 0, array( $line ) );
		}

		$cls = 'lgae-dual-heading' . ( 'yes' === $s['stacked'] ? ' lgae-dual-heading--stacked' : '' ) . ( 'yes' === $s['bg_outline'] ? ' lgae-dual-heading--outline' : '' );
		echo '<div class="' . esc_attr( $cls ) . '">';
		if ( '' !== trim( (string) $s['bg_text'] ) ) {
			echo '<span class="lgae-dual-heading__bg" aria-hidden="true">' . esc_html( $s['bg_text'] ) . '</span>';
		}
		echo implode( '', $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped above.
		echo '</div>';
	}
}
