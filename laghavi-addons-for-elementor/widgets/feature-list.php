<?php
/**
 * Feature List: features with an icon in a circle, square or rhombus, joined by a connector line, each with a title and text.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Icons_Manager;

/**
 * Feature list widget.
 */
class LGAE_Widget_Feature_List extends LGAE_Widget {

	const LGAE_KEY = 'feature-list';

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

		$this->start_controls_section( 'section_items', array( 'label' => __( 'Features', 'laghavi-addons-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'media',
			array(
				'label'   => __( 'Show', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'icon',
				'options' => array(
					'icon'   => __( 'Icon', 'laghavi-addons-for-elementor' ),
					'image'  => __( 'Image', 'laghavi-addons-for-elementor' ),
					'number' => __( 'Step number', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-check',
					'library' => 'fa-solid',
				),
				'condition' => array( 'media' => 'icon' ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'media' => 'image' ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Feature title', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'dynamic' => array( 'active' => true ),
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
			'item_color',
			array(
				'label'     => __( 'Icon colour for this item', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--lgae-fl-icon-c: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$r->add_control(
			'item_bg',
			array(
				'label'     => __( 'Shape colour for this item', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--lgae-fl-icon-bg: {{VALUE}}; --lgae-fl-icon-bd: {{VALUE}};' ),
			)
		);

		$defaults = array(
			array( 'fas fa-bolt', __( 'Fast to set up', 'laghavi-addons-for-elementor' ), __( 'Drop the widget in, pick a style and you are done in a minute.', 'laghavi-addons-for-elementor' ) ),
			array( 'fas fa-mobile-alt', __( 'Looks good on phones', 'laghavi-addons-for-elementor' ), __( 'Every part adapts to small screens without extra work.', 'laghavi-addons-for-elementor' ) ),
			array( 'fas fa-universal-access', __( 'Easy for everyone', 'laghavi-addons-for-elementor' ), __( 'Readable contrast, real links and keyboard friendly.', 'laghavi-addons-for-elementor' ) ),
		);
		$items    = array();
		foreach ( $defaults as $d ) {
			$items[] = array(
				'icon'  => array(
					'value'   => $d[0],
					'library' => 'fa-solid',
				),
				'title' => $d[1],
				'text'  => $d[2],
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Features', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $items,
				'title_field' => '{{{ title }}}',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Icon shape', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'circle',
				'options' => array(
					'circle'  => __( 'Circle', 'laghavi-addons-for-elementor' ),
					'square'  => __( 'Square', 'laghavi-addons-for-elementor' ),
					'rounded' => __( 'Rounded square', 'laghavi-addons-for-elementor' ),
					'rhombus' => __( 'Rhombus', 'laghavi-addons-for-elementor' ),
					'none'    => __( 'No shape', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'shape_view',
			array(
				'label'     => __( 'Shape look', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'filled',
				'options'   => array(
					'filled' => __( 'Filled', 'laghavi-addons-for-elementor' ),
					'framed' => __( 'Outline', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'shape!' => 'none' ),
			)
		);
		$this->add_responsive_control(
			'position',
			array(
				'label'        => __( 'Icon position', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::CHOOSE,
				'default'      => 'left',
				'toggle'       => false,
				'options'      => array(
					'left'  => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'top'   => array(
						'title' => __( 'Top', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-v-align-top',
					),
					'right' => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'prefix_class' => 'lgae-fl%s-pos-',
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 1,
				'tablet_default' => 1,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-cols: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'connector',
			array(
				'label'        => __( 'Connector line', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Shown when the features are in one column with the icon on the side.', 'laghavi-addons-for-elementor' ),
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'connector_style',
			array(
				'label'     => __( 'Line style', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'dashed',
				'options'   => array(
					'solid'  => __( 'Solid', 'laghavi-addons-for-elementor' ),
					'dashed' => __( 'Dashed', 'laghavi-addons-for-elementor' ),
					'dotted' => __( 'Dotted', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-line-style: {{VALUE}};' ),
				'condition' => array( 'connector' => 'yes' ),
			)
		);
		$this->add_control(
			'connector_color',
			array(
				'label'     => __( 'Line colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-line: {{VALUE}};' ),
				'condition' => array( 'connector' => 'yes' ),
			)
		);
		$this->add_control(
			'connector_width',
			array(
				'label'      => __( 'Line thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 10,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-line-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'connector' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_list_style',
			array(
				'label' => __( 'List', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => __( 'Space between features', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 120 ) ),
				'default'    => array(
					'size' => 28,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Space between icon and text', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-icon-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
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
				),
				'selectors' => array( '{{WRAPPER}} .lgae-feature-list__item' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_icon_style',
			array(
				'label' => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 100,
					),
				),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-icon: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'box_size',
			array(
				'label'      => __( 'Shape size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 200,
					),
				),
				'default'    => array(
					'size' => 56,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-box: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-icon-c: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Shape colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-icon-bg: {{VALUE}};' ),
				'condition' => array( 'shape!' => 'none' ),
			)
		);
		$this->add_control(
			'icon_bd',
			array(
				'label'     => __( 'Shape border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-icon-bd: {{VALUE}};' ),
				'condition' => array( 'shape!' => 'none' ),
			)
		);
		$this->add_control(
			'icon_bw',
			array(
				'label'      => __( 'Shape border width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 10 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-feature-list' => '--lgae-fl-icon-bw: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'shape!' => 'none' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Title and text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-feature-list__title, {{WRAPPER}} .lgae-feature-list__title a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-feature-list__title',
			)
		);
		$this->add_responsive_control(
			'title_gap',
			array(
				'label'      => __( 'Space below the title', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgae-feature-list__title' => 'margin-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-feature-list__text' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_type',
				'label'    => __( 'Text font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-feature-list__text',
			)
		);
		$this->end_controls_section();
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
		$tag   = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span' ), true ) ? $s['title_tag'] : 'h3';
		$shape = in_array( $s['shape'], array( 'circle', 'square', 'rounded', 'rhombus', 'none' ), true ) ? $s['shape'] : 'circle';
		$view  = 'framed' === $s['shape_view'] ? 'framed' : 'filled';
		$cls   = 'lgae-feature-list lgae-feature-list--' . $shape . ' lgae-feature-list--' . $view . ( 'yes' === $s['connector'] ? ' lgae-feature-list--line' : '' );

		echo '<ul class="' . esc_attr( $cls ) . '">';
		foreach ( $items as $i => $it ) {
			$media = '';
			$type  = isset( $it['media'] ) ? $it['media'] : 'icon';
			if ( 'image' === $type && ! empty( $it['image']['url'] ) ) {
				$id    = isset( $it['image']['id'] ) ? (int) $it['image']['id'] : 0;
				$media = $id ? wp_get_attachment_image( $id, 'thumbnail', false, array( 'loading' => 'lazy' ) ) : '';
				$media = $media ? $media : '<img src="' . esc_url( $it['image']['url'] ) . '" alt="" loading="lazy" />';
			} elseif ( 'number' === $type ) {
				$media = '<span class="lgae-feature-list__num">' . esc_html( (string) ( $i + 1 ) ) . '</span>';
			} else {
				$media = isset( $it['icon'] ) ? Icons_Manager::try_get_icon_html( $it['icon'], array( 'aria-hidden' => 'true' ) ) : '';
			}
			$has_link = ! empty( $it['link']['url'] );
			$lk       = 'fl_link_' . $i;
			if ( $has_link ) {
				$this->add_link_attributes( $lk, $it['link'] );
			}
			echo '<li class="lgae-feature-list__item elementor-repeater-item-' . esc_attr( $it['_id'] ) . '">';
			echo '<div class="lgae-feature-list__icon-col"><span class="lgae-feature-list__icon"><span class="lgae-feature-list__icon-inner">' . $media . '</span></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above / Elementor icon markup.
			echo '<div class="lgae-feature-list__body">';
			if ( '' !== trim( (string) $it['title'] ) ) {
				echo '<' . esc_html( $tag ) . ' class="lgae-feature-list__title">';
				if ( $has_link ) {
					echo '<a ' . $this->get_render_attribute_string( $lk ) . '>' . esc_html( $it['title'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attributes.
				} else {
					echo esc_html( $it['title'] );
				}
				echo '</' . esc_html( $tag ) . '>';
			}
			if ( '' !== trim( (string) $it['text'] ) ) {
				echo '<p class="lgae-feature-list__text">' . esc_html( $it['text'] ) . '</p>';
			}
			echo '</div></li>';
		}
		echo '</ul>';
	}
}
