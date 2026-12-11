<?php
/**
 * Tag Cloud: the terms of any taxonomy as a cloud sized by count, or as pills.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/extensions/posts-requests.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Tag Cloud widget.
 */
class LGAE_Widget_Tag_Cloud extends LGAE_Widget {

	const LGAE_KEY = 'tag-cloud';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-tags';
	}

	/**
	 * The output depends on the terms, so Elementor must not cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_terms', array( 'label' => __( 'Terms', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'taxonomy',
			array(
				'label'   => __( 'Taxonomy', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'post_tag',
				'options' => LGAE_Posts_Requests::taxonomies(),
			)
		);
		$this->add_control(
			'number',
			array(
				'label'   => __( 'Most terms', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 200,
				'default' => 30,
			)
		);
		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'name',
				'options' => array(
					'name'  => __( 'A to Z', 'laghavi-addons-for-elementor' ),
					'count' => __( 'Most used first', 'laghavi-addons-for-elementor' ),
					'rand'  => __( 'Random', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'hide_empty',
			array(
				'label'        => __( 'Hide unused terms', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'exclude',
			array(
				'label'       => __( 'Leave out term IDs', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '4, 12',
			)
		);
		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show the number of posts', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'       => __( 'Text when there are no terms', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Nothing here yet.', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_look', array( 'label' => __( 'Look', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'design',
			array(
				'label'   => __( 'Design', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'pills',
				'options' => array(
					'cloud' => __( 'Cloud (words sized by use)', 'laghavi-addons-for-elementor' ),
					'pills' => __( 'Pills', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'size_by_count',
			array(
				'label'        => __( 'Bigger when used more', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'design' => 'pills' ),
			)
		);
		$this->add_control(
			'min_size',
			array(
				'label'   => __( 'Smallest text (px)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 8,
				'max'     => 40,
				'default' => 14,
			)
		);
		$this->add_control(
			'max_size',
			array(
				'label'   => __( 'Largest text (px)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 10,
				'max'     => 80,
				'default' => 30,
			)
		);
		$this->add_control(
			'colours',
			array(
				'label'   => __( 'Colours', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'palette',
				'options' => array(
					'one'     => __( 'One colour', 'laghavi-addons-for-elementor' ),
					'palette' => __( 'Mix of colours', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'palette',
			array(
				'label'       => __( 'Colour mix', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '#e2156b, #1b1449, #0ea5e9, #10b981, #f59e0b, #6366f1',
				'label_block' => true,
				'description' => __( 'Colour codes separated by commas.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'colours' => 'palette' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'flex-start',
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
				'selectors' => array( '{{WRAPPER}} .lgae-tag-cloud' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 10,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-tag-cloud' => '--lgae-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Terms', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1b1449',
				'selectors' => array( '{{WRAPPER}} .lgae-tag-cloud' => '--lgae-c: {{VALUE}};' ),
				'condition' => array( 'colours' => 'one' ),
			)
		);
		$this->add_control(
			'hover',
			array(
				'label'     => __( 'Colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-tag-cloud' => '--lgae-hover: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'pill_fill',
			array(
				'label'     => __( 'Pill style', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'soft',
				'options'   => array(
					'soft'    => __( 'Soft colour', 'laghavi-addons-for-elementor' ),
					'solid'   => __( 'Solid colour', 'laghavi-addons-for-elementor' ),
					'outline' => __( 'Outline', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'design' => 'pills' ),
			)
		);
		$this->add_control(
			'pill_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 999,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-tag-cloud' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'design' => 'pills' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'term_type',
				'exclude'  => array( 'font_size' ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Not a query argument.
				'selector' => '{{WRAPPER}} .lgae-tag-cloud__term',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$tax  = taxonomy_exists( $s['taxonomy'] ) ? $s['taxonomy'] : 'post_tag';
		$args = array(
			'taxonomy'   => $tax,
			'hide_empty' => 'yes' === $s['hide_empty'],
			'number'     => max( 1, min( 200, absint( $s['number'] ) ) ),
			'orderby'    => 'count' === $s['orderby'] ? 'count' : 'name',
			'order'      => 'count' === $s['orderby'] ? 'DESC' : 'ASC',
		);
		$ex   = LGAE_Posts_Requests::ids( $s['exclude'] );
		if ( $ex ) {
			$args['exclude'] = $ex; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- get_terms() exclude: a short list of terms the site owner chose to hide.
		}
		if ( 'rand' === $s['orderby'] ) {
			$args['orderby'] = 'count';
			$args['order']   = 'DESC';
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || ! $terms ) {
			echo '<p class="lgae-tag-cloud__empty">' . esc_html( $s['empty_text'] ) . '</p>';
			return;
		}
		if ( 'rand' === $s['orderby'] ) {
			shuffle( $terms );
		}
		$counts  = wp_list_pluck( $terms, 'count' );
		$lo      = min( $counts );
		$hi      = max( $counts );
		$min     = max( 8, min( 40, absint( $s['min_size'] ) ) );
		$max     = max( $min, min( 80, absint( $s['max_size'] ) ) );
		$sized   = 'cloud' === $s['design'] || 'yes' === $s['size_by_count'];
		$palette = array();
		if ( 'palette' === $s['colours'] ) {
			foreach ( explode( ',', (string) $s['palette'] ) as $c ) {
				$c = sanitize_hex_color( trim( $c ) );
				if ( $c ) {
					$palette[] = $c;
				}
			}
		}
		$design = 'cloud' === $s['design'] ? 'cloud' : 'pills';
		$fill   = in_array( $s['pill_fill'], array( 'soft', 'solid', 'outline' ), true ) ? $s['pill_fill'] : 'soft';
		echo '<ul class="lgae-tag-cloud lgae-tag-cloud--' . esc_attr( $design ) . ( 'pills' === $design ? ' lgae-tag-cloud--' . esc_attr( $fill ) : '' ) . '" style="--lgae-min: ' . esc_attr( $min ) . 'px">';
		foreach ( $terms as $i => $t ) {
			$link = get_term_link( $t );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$style = '';
			if ( $sized ) {
				$ratio  = $hi > $lo ? ( $t->count - $lo ) / ( $hi - $lo ) : 0.5;
				$style .= 'font-size:' . round( $min + ( $max - $min ) * $ratio, 1 ) . 'px;';
			}
			if ( $palette ) {
				$style .= '--lgae-c:' . $palette[ $i % count( $palette ) ] . ';';
			}
			/* translators: %s: number of posts. */
			$label = sprintf( _n( '%s post', '%s posts', $t->count, 'laghavi-addons-for-elementor' ), number_format_i18n( $t->count ) );
			echo '<li><a class="lgae-tag-cloud__term" href="' . esc_url( $link ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>';
			echo '<span class="lgae-tag-cloud__name">' . esc_html( $t->name ) . '</span>';
			if ( 'yes' === $s['show_count'] ) {
				echo '<span class="lgae-tag-cloud__count"><span aria-hidden="true">' . esc_html( number_format_i18n( $t->count ) ) . '</span><span class="lgae-sr-only">' . esc_html( $label ) . '</span></span>';
			}
			echo '</a></li>';
		}
		echo '</ul>';
	}
}
