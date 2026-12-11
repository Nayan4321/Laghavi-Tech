<?php
/**
 * Interactive Circle: items placed around a circle; clicking or hovering an item shows its content in the centre.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Interactive circle widget.
 */
class LGAE_Widget_Interactive_Circle extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'interactive-circle';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-circle-o';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Items', 'laghavi-addons-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'icon',
			array(
				'label'   => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-star',
					'library' => 'fa-solid',
				),
			)
		);
		$r->add_control(
			'label',
			array(
				'label'   => __( 'Short label (on the circle)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Item title', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'text',
			array(
				'label'   => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 4,
				'default' => __( 'A short text about this item.', 'laghavi-addons-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link_text',
			array(
				'label'   => __( 'Link text', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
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
		$def = array();
		foreach ( array(
			array( 'fas fa-lightbulb', __( 'Idea', 'laghavi-addons-for-elementor' ), __( 'Every good project starts with a clear idea of who it is for and what it should change.', 'laghavi-addons-for-elementor' ) ),
			array( 'fas fa-search', __( 'Research', 'laghavi-addons-for-elementor' ), __( 'We talk to real users and look at the numbers before we draw a single screen.', 'laghavi-addons-for-elementor' ) ),
			array( 'fas fa-pencil-ruler', __( 'Design', 'laghavi-addons-for-elementor' ), __( 'Simple layouts, readable text and colours that fit your brand.', 'laghavi-addons-for-elementor' ) ),
			array( 'fas fa-code', __( 'Build', 'laghavi-addons-for-elementor' ), __( 'Fast, accessible pages that are easy to edit later.', 'laghavi-addons-for-elementor' ) ),
			array( 'fas fa-rocket', __( 'Launch', 'laghavi-addons-for-elementor' ), __( 'We test on real devices, go live and watch closely in the first weeks.', 'laghavi-addons-for-elementor' ) ),
			array( 'fas fa-chart-line', __( 'Grow', 'laghavi-addons-for-elementor' ), __( 'Measure, learn and improve a little every month.', 'laghavi-addons-for-elementor' ) ),
		) as $it ) {
			$def[] = array(
				'icon'  => array(
					'value'   => $it[0],
					'library' => 'fa-solid',
				),
				'title' => $it[1],
				'text'  => $it[2],
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $def,
				'title_field' => '{{{ title }}}',
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Show content on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'click',
				'options' => array(
					'click' => __( 'Click', 'laghavi-addons-for-elementor' ),
					'hover' => __( 'Hover', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'autoplay',
			array(
				'label'        => __( 'Move to the next item by itself', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'interval',
			array(
				'label'     => __( 'Time per item (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1000,
				'default'   => 4000,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => self::tag_options(),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: circle ---------- */
		$this->start_controls_section(
			'section_circle_style',
			array(
				'label' => __( 'Circle', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->size_control( 'size', __( 'Circle size', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-size', 900, 520 );
		$this->size_control( 'item_size', __( 'Item size', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-item', 160, 76 );
		$this->size_control( 'icon_size', __( 'Icon size', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-icon', 80, 24 );
		$this->color_control( 'ring', __( 'Circle line colour', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-ring', '#e5e7eb' );
		$this->add_control(
			'ring_style',
			array(
				'label'     => __( 'Circle line style', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'dashed',
				'options'   => array(
					'solid'  => __( 'Solid', 'laghavi-addons-for-elementor' ),
					'dashed' => __( 'Dashed', 'laghavi-addons-for-elementor' ),
					'dotted' => __( 'Dotted', 'laghavi-addons-for-elementor' ),
					'none'   => __( 'None', 'laghavi-addons-for-elementor' ),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-interactive-circle' => '--lgae-ic-ring-style: {{VALUE}};' ),
			)
		);
		$this->start_controls_tabs( 'item_states' );
		$this->start_controls_tab( 'item_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'item_bg', __( 'Item background', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-bg', '#ffffff' );
		$this->color_control( 'item_color', __( 'Item icon colour', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-color', '#1b1449' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'item_active', array( 'label' => __( 'Active', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'item_bg_a', __( 'Item background', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-bg-a', '#e2156b' );
		$this->color_control( 'item_color_a', __( 'Item icon colour', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-color-a', '#ffffff' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();

		/* ---------- Style: centre ---------- */
		$this->start_controls_section(
			'section_centre_style',
			array(
				'label' => __( 'Centre content', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'centre_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle', '--lgae-ic-centre-bg', '#f9fafb' );
		$this->color_control( 'title_color', __( 'Title colour', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle__title', 'color' );
		$this->font_control( 'title_type', __( 'Title font', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle__title' );
		$this->color_control( 'text_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle__text', 'color' );
		$this->font_control( 'text_type', __( 'Text font', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle__text' );
		$this->color_control( 'link_color', __( 'Link colour', 'laghavi-addons-for-elementor' ), '.lgae-interactive-circle__link', 'color' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		if ( ! $items ) {
			return;
		}
		$n    = count( $items );
		$uid  = 'lgae-ic-' . $this->get_id();
		$tag  = self::safe_tag( $s['title_tag'], 'h3' );
		$opts = array(
			'trigger'  => 'hover' === $s['trigger'] ? 'hover' : 'click',
			'autoplay' => 'yes' === $s['autoplay'],
			'interval' => max( 1000, (int) $s['interval'] ),
		);
		echo '<div class="lgae-interactive-circle" style="--lgae-ic-n: ' . (int) $n . ';" data-lgae-circle="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		echo '<div class="lgae-interactive-circle__stage">';
		echo '<div class="lgae-interactive-circle__ring" aria-hidden="true"></div>';
		echo '<div class="lgae-interactive-circle__items" role="tablist" aria-orientation="horizontal">';
		foreach ( $items as $i => $it ) {
			$on    = 0 === $i;
			$label = '' !== (string) $it['label'] ? $it['label'] : '';
			echo '<button type="button" class="lgae-interactive-circle__item elementor-repeater-item-' . esc_attr( $it['_id'] ) . '" style="--lgae-ic-i: ' . (int) $i . ';" role="tab" id="' . esc_attr( $uid . '-t' . $i ) . '" aria-controls="' . esc_attr( $uid . '-p' . $i ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $on ? '0' : '-1' ) . '">';
			echo '<span class="lgae-interactive-circle__face">';
			echo self::icon_html( $it['icon'], 'lgae-interactive-circle__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
			if ( '' !== $label ) {
				echo '<span class="lgae-interactive-circle__label">' . esc_html( $label ) . '</span>';
			}
			echo '<span class="lgae-sr-only">' . esc_html( $it['title'] ) . '</span>';
			echo '</span></button>';
		}
		echo '</div>';
		echo '<div class="lgae-interactive-circle__centre">';
		foreach ( $items as $i => $it ) {
			echo '<div class="lgae-interactive-circle__panel" role="tabpanel" id="' . esc_attr( $uid . '-p' . $i ) . '" aria-labelledby="' . esc_attr( $uid . '-t' . $i ) . '"' . ( 0 === $i ? '' : ' hidden' ) . '>';
			if ( '' !== (string) $it['title'] ) {
				echo '<' . esc_html( $tag ) . ' class="lgae-interactive-circle__title">' . esc_html( $it['title'] ) . '</' . esc_html( $tag ) . '>';
			}
			if ( '' !== (string) $it['text'] ) {
				echo '<p class="lgae-interactive-circle__text">' . esc_html( $it['text'] ) . '</p>';
			}
			if ( '' !== (string) $it['link_text'] && ! empty( $it['link']['url'] ) ) {
				$k = 'link_' . $i;
				$this->add_link_attributes( $k, $it['link'] );
				$this->add_render_attribute( $k, 'class', 'lgae-interactive-circle__link' );
				echo '<a ' . $this->get_render_attribute_string( $k ) . '>' . esc_html( $it['link_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes attributes.
			}
			echo '</div>';
		}
		echo '</div></div></div>';
	}
}
