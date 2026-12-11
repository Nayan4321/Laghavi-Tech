<?php
/**
 * Taxonomy Filter: buttons or a drop-down of terms that filter a Loop Grid on the same page without a reload.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/loop-builder/class-lgaep-loop-builder.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;

/**
 * Taxonomy Filter widget.
 */
class LGAEP_Widget_Taxonomy_Filter extends LGAE_Widget {

	const LGAE_KEY = 'taxonomy-filter';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-taxonomy-filter';
	}

	/**
	 * Help link in the panel.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return 'https://laghavi.site/laghavi-addons-pro-for-elementor/';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_filter', array( 'label' => __( 'Filter', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'target',
			array(
				'label'       => __( 'Loop Grid to filter', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'blog',
				'description' => __( 'The "Name for filters" of the Loop Grid (or its element ID or CSS ID). Leave empty for the first Loop Grid on the page.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'taxonomy',
			array(
				'label'   => __( 'Taxonomy', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'category',
				'options' => LGAE_Posts_Requests::taxonomies(),
			)
		);
		$this->add_control(
			'display',
			array(
				'label'   => __( 'Show as', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'buttons',
				'options' => array(
					'buttons'  => __( 'Buttons', 'laghavi-addons-pro-for-elementor' ),
					'dropdown' => __( 'Drop-down list', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'show_all',
			array(
				'label'        => __( '"All" option', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'all_text',
			array(
				'label'     => __( '"All" text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'All', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_all' => 'yes' ),
			)
		);
		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Number of posts', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'hide_empty',
			array(
				'label'        => __( 'Hide terms without posts', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'top_only',
			array(
				'label'        => __( 'Top-level terms only', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'name',
				'options' => array(
					'name'       => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
					'count'      => __( 'Most posts first', 'laghavi-addons-pro-for-elementor' ),
					'term_order' => __( 'Term order', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'max',
			array(
				'label'   => __( 'Most terms', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 50,
				'default' => 10,
			)
		);
		$this->add_control(
			'exclude',
			array(
				'label'       => __( 'Leave out these term IDs', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '1, 12',
				'label_block' => true,
			)
		);
		$this->add_control(
			'label',
			array(
				'label'   => __( 'Label for screen readers', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Filter posts', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Buttons', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'center',
				'selectors' => array( '{{WRAPPER}}' => '--lgaep-tf-align: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 40,
					),
				),
				'selectors'  => array( '{{WRAPPER}}' => '--lgaep-tf-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'type',
				'selector' => '{{WRAPPER}} .lgaep-taxonomy-filter button.lgaep-taxonomy-filter__btn:not(#lgaep), {{WRAPPER}} .lgaep-taxonomy-filter__select',
			)
		);
		$this->add_responsive_control(
			'pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-taxonomy-filter button.lgaep-taxonomy-filter__btn:not(#lgaep)' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
				'condition'  => array( 'display' => 'buttons' ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'selectors'  => array( '{{WRAPPER}}' => '--lgaep-tf-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'btn_border',
				'selector' => '{{WRAPPER}} .lgaep-taxonomy-filter button.lgaep-taxonomy-filter__btn:not(#lgaep), {{WRAPPER}} .lgaep-taxonomy-filter__select',
			)
		);
		$this->start_controls_tabs( 'tabs_state' );
		$this->start_controls_tab( 'tab_normal', array( 'label' => __( 'Normal', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}}' => '--lgaep-tf-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}}' => '--lgaep-tf-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'tab_active', array( 'label' => __( 'Chosen', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'active_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}}' => '--lgaep-tf-active-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'active_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}}' => '--lgaep-tf-active: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->end_controls_section();
	}

	/**
	 * Terms to offer.
	 *
	 * @param array $s Settings.
	 * @return WP_Term[]
	 */
	private function terms( $s ) {
		$tax = isset( $s['taxonomy'] ) && taxonomy_exists( $s['taxonomy'] ) ? $s['taxonomy'] : 'category';
		$by  = in_array( $s['orderby'], array( 'name', 'count', 'term_order' ), true ) ? $s['orderby'] : 'name';
		$arg = array(
			'taxonomy'   => $tax,
			'hide_empty' => 'yes' === $s['hide_empty'],
			'number'     => max( 1, min( 50, absint( $s['max'] ) ) ),
			'orderby'    => $by,
			'order'      => 'count' === $by ? 'DESC' : 'ASC',
			'exclude'    => LGAE_Posts_Requests::ids( $s['exclude'] ),
		);
		if ( 'yes' === $s['top_only'] ) {
			$arg['parent'] = 0;
		}
		$terms = get_terms( $arg );
		return is_array( $terms ) ? $terms : array();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$terms = $this->terms( $s );
		$tax   = isset( $s['taxonomy'] ) && taxonomy_exists( $s['taxonomy'] ) ? $s['taxonomy'] : 'category';
		$label = '' !== (string) $s['label'] ? $s['label'] : __( 'Filter posts', 'laghavi-addons-pro-for-elementor' );
		$all   = '' !== (string) $s['all_text'] ? $s['all_text'] : __( 'All', 'laghavi-addons-pro-for-elementor' );
		$count = 'yes' === $s['show_count'];
		$uid   = 'lgaep-tf-' . $this->get_id();

		if ( ! $terms ) {
			if ( LGAEP_Loop_Builder::editing() ) {
				echo '<p class="lgaep-taxonomy-filter__note">' . esc_html__( 'This taxonomy has no terms with posts yet.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			}
			return;
		}
		echo '<div class="lgaep-taxonomy-filter lgaep-taxonomy-filter--' . esc_attr( 'dropdown' === $s['display'] ? 'dropdown' : 'buttons' ) . '" data-target="' . esc_attr( sanitize_text_field( (string) $s['target'] ) ) . '" data-tax="' . esc_attr( $tax ) . '">';
		if ( 'dropdown' === $s['display'] ) {
			echo '<label class="lgae-sr-only" for="' . esc_attr( $uid ) . '">' . esc_html( $label ) . '</label>';
			echo '<select class="lgaep-taxonomy-filter__select" id="' . esc_attr( $uid ) . '">';
			if ( 'yes' === $s['show_all'] ) {
				echo '<option value="0">' . esc_html( $all ) . '</option>';
			}
			foreach ( $terms as $t ) {
				echo '<option value="' . esc_attr( (string) $t->term_id ) . '">' . esc_html( $t->name . ( $count ? ' (' . number_format_i18n( $t->count ) . ')' : '' ) ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<div class="lgaep-taxonomy-filter__list" role="group" aria-label="' . esc_attr( $label ) . '">';
			if ( 'yes' === $s['show_all'] ) {
				echo '<button type="button" class="lgaep-taxonomy-filter__btn" data-term="0" aria-pressed="true">' . esc_html( $all ) . '</button>';
			}
			$first = 'yes' !== $s['show_all'];
			foreach ( $terms as $t ) {
				echo '<button type="button" class="lgaep-taxonomy-filter__btn" data-term="' . esc_attr( (string) $t->term_id ) . '" aria-pressed="' . ( $first ? 'true' : 'false' ) . '">' . esc_html( $t->name );
				if ( $count ) {
					echo ' <span class="lgaep-taxonomy-filter__count">' . esc_html( number_format_i18n( $t->count ) ) . '</span>';
				}
				echo '</button>';
				$first = false;
			}
			echo '</div>';
		}
		echo '</div>';
	}
}

