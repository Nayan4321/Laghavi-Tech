<?php
/**
 * Tabs: horizontal or vertical tabs with icons. Content is text or a saved template. Can turn into an accordion on small screens.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Tabs widget.
 */
class LGAE_Widget_Tabs extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'tabs';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-tabs';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_tabs', array( 'label' => __( 'Tabs', 'laghavi-addons-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Tab title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Tab title', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'       => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);
		self::add_content_controls( $r, __( 'Write the tab content here.', 'laghavi-addons-for-elementor' ) );

		$this->add_control(
			'tabs',
			array(
				'label'       => __( 'Tabs', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'title'   => __( 'Design', 'laghavi-addons-for-elementor' ),
						'icon'    => array(
							'value'   => 'fas fa-pencil-ruler',
							'library' => 'fa-solid',
						),
						'content' => '<p>' . __( 'We sketch, test and refine until every screen feels simple. Good design is invisible: people just get things done.', 'laghavi-addons-for-elementor' ) . '</p>',
					),
					array(
						'title'   => __( 'Build', 'laghavi-addons-for-elementor' ),
						'icon'    => array(
							'value'   => 'fas fa-code',
							'library' => 'fa-solid',
						),
						'content' => '<p>' . __( 'Clean, fast code that is easy to change later. We ship small steps often, so you can see progress every week.', 'laghavi-addons-for-elementor' ) . '</p>',
					),
					array(
						'title'   => __( 'Grow', 'laghavi-addons-for-elementor' ),
						'icon'    => array(
							'value'   => 'fas fa-chart-line',
							'library' => 'fa-solid',
						),
						'content' => '<p>' . __( 'After launch we measure what works, fix what does not and help you reach more of the right people.', 'laghavi-addons-for-elementor' ) . '</p>',
					),
				),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->add_control(
			'active',
			array(
				'label'       => __( 'Open tab when the page loads', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'default'     => 1,
				'description' => __( '1 is the first tab.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'hash',
			array(
				'label'        => __( 'Open a tab from the page address (#tab-title)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Layout ---------- */
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Direction', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal (tabs on top)', 'laghavi-addons-for-elementor' ),
					'vertical'   => __( 'Vertical (tabs on the left)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'tabs_align',
			array(
				'label'        => __( 'Tab alignment', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'start',
				'options'      => array(
					'start'   => __( 'Start', 'laghavi-addons-for-elementor' ),
					'center'  => __( 'Centre', 'laghavi-addons-for-elementor' ),
					'end'     => __( 'End', 'laghavi-addons-for-elementor' ),
					'stretch' => __( 'Full width', 'laghavi-addons-for-elementor' ),
				),
				'prefix_class' => 'lgae-tabs-align-',
				'condition'    => array( 'layout' => 'horizontal' ),
			)
		);
		$this->add_responsive_control(
			'nav_width',
			array(
				'label'      => __( 'Tab column width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 120,
						'max' => 500,
					),
					'%'  => array(
						'min' => 10,
						'max' => 60,
					),
				),
				'default'    => array(
					'size' => 240,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-tabs' => '--lgae-tabs-nav-w: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'layout' => 'vertical' ),
			)
		);
		$this->add_control(
			'icon_pos',
			array(
				'label'   => __( 'Icon position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before the title', 'laghavi-addons-for-elementor' ),
					'after'  => __( 'After the title', 'laghavi-addons-for-elementor' ),
					'above'  => __( 'Above the title', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'accordion_on',
			array(
				'label'       => __( 'Show as an accordion on', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'mobile',
				'options'     => array(
					'none'   => __( 'Never', 'laghavi-addons-for-elementor' ),
					'mobile' => __( 'Phones', 'laghavi-addons-for-elementor' ),
					'tablet' => __( 'Phones and tablets', 'laghavi-addons-for-elementor' ),
				),
				'description' => __( 'On small screens the tabs stack, with each content under its title.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: tabs ---------- */
		$this->start_controls_section(
			'section_tab_style',
			array(
				'label' => __( 'Tab titles', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->font_control( 'tab_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-tabs__tab, {{WRAPPER}} .lgae-tabs__acc' );
		$this->size_control( 'tab_gap', __( 'Space between tabs', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-gap', 40, 6 );
		$this->add_responsive_control(
			'tab_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-tabs__tab, {{WRAPPER}} .lgae-tabs__acc' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->size_control( 'tab_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-radius', 40, 8 );
		$this->size_control( 'icon_size', __( 'Icon size', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-icon', 60, 16 );

		$this->start_controls_tabs( 'tab_states' );
		$this->start_controls_tab( 'tab_normal', array( 'label' => __( 'Normal', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'tab_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-color', '#374151' );
		$this->color_control( 'tab_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-bg', '#f3f4f6' );
		$this->color_control( 'tab_icon', __( 'Icon colour', 'laghavi-addons-for-elementor' ), '.lgae-tabs__tab .lgae-icon, {{WRAPPER}} .lgae-tabs__acc .lgae-icon', 'color' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_hover', array( 'label' => __( 'Hover', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'tab_color_h', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-color-h' );
		$this->color_control( 'tab_bg_h', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-bg-h' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_active', array( 'label' => __( 'Active', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'tab_color_a', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-color-a', '#ffffff' );
		$this->color_control( 'tab_bg_a', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-bg-a', '#e2156b' );
		$this->color_control( 'tab_icon_a', __( 'Icon colour', 'laghavi-addons-for-elementor' ), '.lgae-tabs__tab[aria-selected="true"] .lgae-icon, {{WRAPPER}} .lgae-tabs__acc[aria-expanded="true"] .lgae-icon', 'color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'tab_border',
				'selector'  => '{{WRAPPER}} .lgae-tabs__tab, {{WRAPPER}} .lgae-tabs__acc',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'arrow',
			array(
				'label'        => __( 'Small arrow under the active tab', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: content ---------- */
		$this->start_controls_section(
			'section_content_style',
			array(
				'label' => __( 'Content', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'content_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-tabs__panel', 'color' );
		$this->font_control( 'content_type_font', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-tabs__panel' );
		$this->color_control( 'content_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-panel-bg', '#ffffff' );
		$this->color_control( 'content_border', __( 'Border colour', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-border', '#e5e7eb' );
		$this->add_responsive_control(
			'content_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-tabs__panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->size_control( 'content_gap', __( 'Space above the content', 'laghavi-addons-for-elementor' ), '.lgae-tabs', '--lgae-tabs-space', 60, 12 );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'content_shadow',
				'selector' => '{{WRAPPER}} .lgae-tabs__panel',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$tabs = isset( $s['tabs'] ) && is_array( $s['tabs'] ) ? array_values( $s['tabs'] ) : array();
		if ( ! $tabs ) {
			return;
		}
		$layout = 'vertical' === $s['layout'] ? 'vertical' : 'horizontal';
		$acc    = in_array( $s['accordion_on'], array( 'mobile', 'tablet' ), true ) ? $s['accordion_on'] : 'none';
		$pos    = in_array( $s['icon_pos'], array( 'before', 'after', 'above' ), true ) ? $s['icon_pos'] : 'before';
		$active = max( 1, min( count( $tabs ), (int) $s['active'] ) ) - 1;
		$uid    = 'lgae-tabs-' . $this->get_id();
		$cls    = 'lgae-tabs lgae-tabs--' . $layout . ' lgae-tabs--icon-' . $pos . ' lgae-tabs--acc-' . $acc . ( 'yes' === $s['arrow'] ? ' lgae-tabs--arrow' : '' );

		echo '<div class="' . esc_attr( $cls ) . '" data-hash="' . ( 'yes' === $s['hash'] ? '1' : '0' ) . '">';
		echo '<div class="lgae-tabs__list" role="tablist" aria-orientation="' . esc_attr( $layout ) . '">';
		foreach ( $tabs as $i => $t ) {
			$on = $i === $active;
			echo '<button type="button" class="lgae-tabs__tab elementor-repeater-item-' . esc_attr( $t['_id'] ) . '" role="tab" id="' . esc_attr( $uid . '-t' . $i ) . '" aria-controls="' . esc_attr( $uid . '-p' . $i ) . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '" tabindex="' . ( $on ? '0' : '-1' ) . '" data-slug="' . esc_attr( sanitize_title( $t['title'] ) ) . '">';
			$this->tab_label( $t );
			echo '</button>';
		}
		echo '</div><div class="lgae-tabs__panels">';
		foreach ( $tabs as $i => $t ) {
			$on = $i === $active;
			if ( 'none' !== $acc ) {
				echo '<button type="button" class="lgae-tabs__acc" aria-expanded="' . ( $on ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $uid . '-p' . $i ) . '" data-index="' . esc_attr( $i ) . '">';
				$this->tab_label( $t );
				echo '<span class="lgae-tabs__chev" aria-hidden="true"></span></button>';
			}
			echo '<div class="lgae-tabs__panel" role="tabpanel" id="' . esc_attr( $uid . '-p' . $i ) . '" aria-labelledby="' . esc_attr( $uid . '-t' . $i ) . '" tabindex="0"' . ( $on ? '' : ' hidden' ) . '>';
			echo $this->item_content( $t ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Text is run through wp_kses_post(); templates are Elementor's own output.
			echo '</div>';
		}
		echo '</div></div>';
	}

	/**
	 * Icon and title of a tab.
	 *
	 * @param array $t Tab.
	 */
	private function tab_label( $t ) {
		echo self::icon_html( isset( $t['icon'] ) ? $t['icon'] : array(), 'lgae-tabs__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
		echo '<span class="lgae-tabs__title">' . esc_html( $t['title'] ) . '</span>';
	}
}
