<?php
/**
 * Styled List: a list with icon, image, number or text bullets, dividers, badges and an optional link per item.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;
use Elementor\Repeater;

/**
 * Styled list widget.
 */
class LGAE_Widget_Icon_List extends LGAE_Widget {

	const LGAE_KEY = 'icon-list';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-bullet-list';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$this->start_controls_section( 'section_items', array( 'label' => __( 'List', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'bullet',
			array(
				'label'   => __( 'Bullets', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => array(
					'icon'   => __( 'Icons', 'laghavi-addons-for-elementor' ),
					'number' => __( 'Numbers', 'laghavi-addons-for-elementor' ),
					'image'  => __( 'Images', 'laghavi-addons-for-elementor' ),
					'text'   => __( 'Short text', 'laghavi-addons-for-elementor' ),
					'none'   => __( 'None', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'default_icon',
			array(
				'label'       => __( 'Default icon', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'default'     => array(
					'value'   => 'fas fa-check',
					'library' => 'fa-solid',
				),
				'description' => __( 'Used for items that do not pick their own icon.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'bullet' => 'icon' ),
			)
		);
		$this->add_control(
			'start',
			array(
				'label'     => __( 'Start at', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1,
				'condition' => array( 'bullet' => 'number' ),
			)
		);
		$this->add_control(
			'number_format',
			array(
				'label'     => __( 'Number format', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'plain',
				'options'   => array(
					'plain' => '1, 2, 3',
					'zero'  => '01, 02, 03',
					'dot'   => '1. 2. 3.',
				),
				'condition' => array( 'bullet' => 'number' ),
			)
		);

		$r = new Repeater();
		$r->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'List item', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'       => __( 'Own icon', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'description' => __( 'For icon bullets. Leave empty to use the default icon.', 'laghavi-addons-for-elementor' ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'       => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'For image bullets.', 'laghavi-addons-for-elementor' ),
			)
		);
		$r->add_control(
			'bullet_text',
			array(
				'label'       => __( 'Bullet text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'For short text bullets, e.g. A, B, Q.', 'laghavi-addons-for-elementor' ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$r->add_control(
			'badge',
			array(
				'label'     => __( 'Badge', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'separator' => 'before',
			)
		);
		$r->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Badge colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lgae-icon-list__badge' => 'background-color: {{VALUE}};' ),
			)
		);
		$r->add_control(
			'item_icon_color',
			array(
				'label'     => __( 'Bullet colour for this item', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--lgae-il-icon-c: {{VALUE}};' ),
			)
		);

		$items = array();
		foreach ( array(
			array( __( 'Unlimited pages and sections', 'laghavi-addons-for-elementor' ), '' ),
			array( __( 'Works with any theme', 'laghavi-addons-for-elementor' ), __( 'New', 'laghavi-addons-for-elementor' ) ),
			array( __( 'Friendly help when you need it', 'laghavi-addons-for-elementor' ), '' ),
			array( __( 'Regular updates', 'laghavi-addons-for-elementor' ), '' ),
		) as $it ) {
			$items[] = array(
				'text'  => $it[0],
				'badge' => $it[1],
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $items,
				'title_field' => '{{{ text }}}',
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_responsive_control(
			'layout',
			array(
				'label'        => __( 'Direction', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::CHOOSE,
				'default'      => 'vertical',
				'toggle'       => false,
				'options'      => array(
					'vertical'   => array(
						'title' => __( 'Under each other', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-editor-list-ul',
					),
					'horizontal' => array(
						'title' => __( 'Side by side', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-ellipsis-h',
					),
				),
				'prefix_class' => 'lgae-il%s-',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-for-elementor' ),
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
					'left'   => 'flex-start',
					'center' => 'center',
					'right'  => 'flex-end',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-justify: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'divider',
			array(
				'label'        => __( 'Divider between items', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'divider_style',
			array(
				'label'     => __( 'Divider style', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'solid',
				'options'   => array(
					'solid'  => __( 'Solid', 'laghavi-addons-for-elementor' ),
					'dashed' => __( 'Dashed', 'laghavi-addons-for-elementor' ),
					'dotted' => __( 'Dotted', 'laghavi-addons-for-elementor' ),
					'double' => __( 'Double', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-div-style: {{VALUE}};' ),
				'condition' => array( 'divider' => 'yes' ),
			)
		);
		$this->add_control(
			'divider_w',
			array(
				'label'      => __( 'Divider thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 10,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-div-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'divider' => 'yes' ),
			)
		);
		$this->add_control(
			'divider_color',
			array(
				'label'     => __( 'Divider colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-div: {{VALUE}};' ),
				'condition' => array( 'divider' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_list_style',
			array(
				'label' => __( 'Items', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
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
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'text_color_h',
			array(
				'label'     => __( 'Text colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-text-h: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-icon-list__text',
			)
		);
		$this->add_responsive_control(
			'item_padding',
			array(
				'label'      => __( 'Item padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list__row' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'item_bg',
			array(
				'label'     => __( 'Item background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list__row' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'item_radius',
			array(
				'label'      => __( 'Item corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list__row' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_bullet_style',
			array(
				'label'     => __( 'Bullets', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'bullet!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 6,
						'max' => 80,
					),
				),
				'default'    => array(
					'size' => 14,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-icon: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'circle',
			array(
				'label'        => __( 'Shape behind the bullet', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'icon_box',
			array(
				'label'      => __( 'Shape size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 100,
					),
				),
				'default'    => array(
					'size' => 26,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-box: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'circle' => 'yes' ),
			)
		);
		$this->add_control(
			'icon_radius',
			array(
				'label'      => __( 'Shape roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list__bullet' => 'border-radius: {{SIZE}}%;' ),
				'condition'  => array( 'circle' => 'yes' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-icon-c: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Shape colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-icon-bg: {{VALUE}};' ),
				'condition' => array( 'circle' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Space to the text', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-icon-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_valign',
			array(
				'label'     => __( 'Line up with', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'center',
				'options'   => array(
					'flex-start' => __( 'First line', 'laghavi-addons-for-elementor' ),
					'center'     => __( 'Middle', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list__row' => 'align-items: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_badge_style',
			array(
				'label' => __( 'Badges', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list__badge' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'badge_bg_all',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-icon-list' => '--lgae-il-badge-bg: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'badge_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-icon-list__badge',
			)
		);
		$this->add_control(
			'badge_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-icon-list__badge' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Bullet markup for one item.
	 *
	 * @param array  $s    Settings.
	 * @param array  $it   Item.
	 * @param int    $n    Number.
	 * @param string $type Bullet type.
	 * @return string
	 */
	private function bullet( $s, $it, $n, $type ) {
		$inner = '';
		switch ( $type ) {
			case 'icon':
				$icon  = ! empty( $it['icon']['value'] ) ? $it['icon'] : $s['default_icon'];
				$inner = is_array( $icon ) ? Icons_Manager::try_get_icon_html( $icon, array( 'aria-hidden' => 'true' ) ) : '';
				break;
			case 'number':
				if ( 'zero' === $s['number_format'] ) {
					$inner = sprintf( '%02d', $n );
				} else {
					$inner = (string) $n . ( 'dot' === $s['number_format'] ? '.' : '' );
				}
				$inner = esc_html( $inner );
				break;
			case 'image':
				if ( ! empty( $it['image']['url'] ) ) {
					$id    = isset( $it['image']['id'] ) ? (int) $it['image']['id'] : 0;
					$inner = $id ? wp_get_attachment_image( $id, 'thumbnail', false, array( 'loading' => 'lazy' ) ) : '';
					$inner = $inner ? $inner : '<img src="' . esc_url( $it['image']['url'] ) . '" alt="" loading="lazy" />';
				}
				break;
			case 'text':
				$inner = esc_html( (string) $it['bullet_text'] );
				break;
		}
		if ( '' === $inner ) {
			return '';
		}
		return '<span class="lgae-icon-list__bullet lgae-icon-list__bullet--' . esc_attr( $type ) . '" aria-hidden="true">' . $inner . '</span>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return;
		}
		$type  = in_array( $s['bullet'], array( 'icon', 'number', 'image', 'text', 'none' ), true ) ? $s['bullet'] : 'icon';
		$start = 'number' === $type ? (int) $s['start'] : 1;
		$tag   = 'number' === $type ? 'ol' : 'ul';
		$cls   = 'lgae-icon-list' . ( 'yes' === $s['divider'] ? ' lgae-icon-list--divider' : '' ) . ( 'yes' === $s['circle'] ? '' : ' lgae-icon-list--plain' );

		echo '<' . esc_html( $tag ) . ' class="' . esc_attr( $cls ) . '"' . ( 'ol' === $tag && 1 !== $start ? ' start="' . esc_attr( $start ) . '"' : '' ) . '>';
		foreach ( array_values( $items ) as $i => $it ) {
			$bullet = 'none' === $type ? '' : $this->bullet( $s, $it, $start + $i, $type );
			$badge  = '' !== trim( (string) $it['badge'] ) ? '<span class="lgae-icon-list__badge">' . esc_html( $it['badge'] ) . '</span>' : '';
			$body   = $bullet . '<span class="lgae-icon-list__text">' . esc_html( $it['text'] ) . '</span>' . $badge;
			echo '<li class="lgae-icon-list__item elementor-repeater-item-' . esc_attr( $it['_id'] ) . '">';
			if ( ! empty( $it['link']['url'] ) ) {
				$key = 'il_link_' . $i;
				$this->add_link_attributes( $key, $it['link'] );
				$this->add_render_attribute( $key, 'class', 'lgae-icon-list__row lgae-icon-list__row--link' );
				echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . $body . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts; Elementor escapes the attributes.
			} else {
				echo '<span class="lgae-icon-list__row">' . $body . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts.
			}
			echo '</li>';
		}
		echo '</' . esc_html( $tag ) . '>';
	}
}
