<?php
/**
 * Live Search: a search box that shows results while typing (titles, images, short text, prices), with keyboard
 * navigation, a choice of what to search in, and a list of popular searches.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

/**
 * Live Search widget.
 */
class LGAEP_Widget_Advanced_Search extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'advanced-search';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-search';
	}

	/**
	 * Searchable post types.
	 *
	 * @return array name => label
	 */
	private static function types() {
		if ( ! class_exists( 'LGAEP_Live_Search_API' ) ) {
			require_once LGAEP_DIR . 'includes/modules/live-search-api.php';
		}
		return LGAEP_Live_Search_API::types();
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_search', array( 'label' => __( 'Search', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'types',
			array(
				'label'       => __( 'Search in', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => self::types(),
				'label_block' => true,
				'description' => __( 'Leave empty to search everything visitors can see.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'type_filter',
			array(
				'label'        => __( 'Let visitors choose where to search', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'placeholder',
			array(
				'label'       => __( 'Placeholder', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Search articles, pages and products…', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'   => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Search', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'count',
			array(
				'label'     => __( 'Results to show', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 20,
				'default'   => 6,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'min_chars',
			array(
				'label'   => __( 'Start after this many letters', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 5,
				'default' => 2,
			)
		);
		$this->add_control(
			'thumb',
			array(
				'label'        => __( 'Show images', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'excerpt',
			array(
				'label'        => __( 'Show short text', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'type_label',
			array(
				'label'        => __( 'Show content type (Post, Page…)', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'all_text',
			array(
				'label'   => __( '"All results" link text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'See all results', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'none_text',
			array(
				'label'   => __( 'Nothing found text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Nothing found. Try another word.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_popular', array( 'label' => __( 'Popular searches', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'popular',
			array(
				'label'       => __( 'Searches (one per line)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
				'default'     => "Pricing\nGetting started\nTemplates\nSupport",
			)
		);
		$this->add_control(
			'popular_label',
			array(
				'label'   => __( 'Heading', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Popular:', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'popular_where',
			array(
				'label'   => __( 'Show them', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'both',
				'options' => array(
					'both'  => __( 'Below the box and when the box is empty', 'laghavi-addons-pro-for-elementor' ),
					'below' => __( 'Below the box', 'laghavi-addons-pro-for-elementor' ),
					'focus' => __( 'Only when the empty box is clicked', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_box_style', __( 'Search box', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'accent', __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch', '--lgaep-as-accent', '#5B3DF5' );
		$this->lgaep_color( 'field_bg', __( 'Box background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch', '--lgaep-as-bg', '#FFFFFF' );
		$this->lgaep_color( 'field_border', __( 'Box border colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch', '--lgaep-as-border', '#E5E7EB' );
		$this->lgaep_color( 'field_text', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch', '--lgaep-as-text', '#1B1449' );
		$this->lgaep_px( 'field_h', __( 'Box height', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch', '--lgaep-as-h', 56, 100 );
		$this->lgaep_px( 'field_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch', '--lgaep-as-radius', 14, 60 );
		$this->lgaep_type( 'field_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch input.lgaep-asearch__input:not(#lgaep)' );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_results_style', __( 'Results', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'res_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch', '--lgaep-as-res-bg', '#FFFFFF' );
		$this->lgaep_color( 'res_active', __( 'Highlighted result background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch', '--lgaep-as-res-active', '#F4F1FF' );
		$this->lgaep_type( 'res_title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-asearch__r-title' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'res_shadow',
				'selector' => '{{WRAPPER}} .lgaep-asearch__drop',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$all     = self::types();
		$types   = array_values( array_intersect( isset( $s['types'] ) ? (array) $s['types'] : array(), array_keys( $all ) ) );
		$uid     = 'lgaep-as-' . $this->get_id();
		$popular = array_slice( array_values( array_filter( array_map( 'trim', explode( "\n", self::lgaep_val( $s, 'popular' ) ) ), 'strlen' ) ), 0, 12 );
		$where   = self::lgaep_pick( $s, 'popular_where', array( 'both', 'below', 'focus' ), 'both' );
		$data    = array(
			'rest'    => esc_url_raw( rest_url( 'lgaep/v1/search' ) ),
			'types'   => implode( ',', $types ),
			'n'       => max( 1, min( 20, (int) self::lgaep_val( $s, 'count' ) ) ),
			'min'     => max( 1, min( 5, (int) self::lgaep_val( $s, 'min_chars' ) ) ),
			'thumb'   => 'yes' === self::lgaep_val( $s, 'thumb' ),
			'excerpt' => 'yes' === self::lgaep_val( $s, 'excerpt' ),
			'label'   => 'yes' === self::lgaep_val( $s, 'type_label' ),
			'pop'     => 'below' !== $where && $popular ? $popular : array(),
			'i18n'    => array(
				'none'    => self::lgaep_val( $s, 'none_text' ),
				'all'     => self::lgaep_val( $s, 'all_text' ),
				/* translators: %d: number of results. */
				'found'   => __( '%d results found. Use the up and down arrows to move through them.', 'laghavi-addons-pro-for-elementor' ),
				'loading' => __( 'Searching…', 'laghavi-addons-pro-for-elementor' ),
				'error'   => __( 'Search is not available right now.', 'laghavi-addons-pro-for-elementor' ),
				'popular' => self::lgaep_val( $s, 'popular_label' ),
			),
		);
		$filter  = 'yes' === self::lgaep_val( $s, 'type_filter' ) && count( '' === $data['types'] ? $all : $types ) > 1;

		echo '<div class="lgaep-asearch" data-lgaep="' . esc_attr( wp_json_encode( $data ) ) . '">';
		echo '<form class="lgaep-asearch__form" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">';
		echo '<label class="lgae-sr-only" for="' . esc_attr( $uid . '-q' ) . '">' . esc_html__( 'Search for', 'laghavi-addons-pro-for-elementor' ) . '</label>';
		if ( $filter ) {
			echo '<label class="lgae-sr-only" for="' . esc_attr( $uid . '-type' ) . '">' . esc_html__( 'Search in', 'laghavi-addons-pro-for-elementor' ) . '</label>';
			echo '<select class="lgaep-asearch__type" id="' . esc_attr( $uid . '-type' ) . '" name="post_type">';
			echo '<option value="">' . esc_html__( 'Everything', 'laghavi-addons-pro-for-elementor' ) . '</option>';
			foreach ( ( $types ? $types : array_keys( $all ) ) as $t ) {
				echo '<option value="' . esc_attr( $t ) . '">' . esc_html( $all[ $t ] ) . '</option>';
			}
			echo '</select>';
		} elseif ( 1 === count( $types ) ) {
			echo '<input type="hidden" name="post_type" value="' . esc_attr( $types[0] ) . '" />';
		}
		echo '<div class="lgaep-asearch__field">';
		echo '<svg class="lgaep-asearch__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
		echo '<input class="lgaep-asearch__input" type="search" name="s" id="' . esc_attr( $uid . '-q' ) . '" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr( self::lgaep_val( $s, 'placeholder' ) ) . '" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="' . esc_attr( $uid . '-list' ) . '" />';
		echo '<span class="lgaep-asearch__spinner" aria-hidden="true"></span>';
		echo '</div>';
		if ( '' !== self::lgaep_val( $s, 'button_text' ) ) {
			echo '<button type="submit" class="lgaep-asearch__submit">' . esc_html( self::lgaep_val( $s, 'button_text' ) ) . '</button>';
		}
		echo '</form>';
		echo '<div class="lgaep-asearch__drop" hidden>';
		echo '<ul class="lgaep-asearch__list" id="' . esc_attr( $uid . '-list' ) . '" role="listbox" aria-label="' . esc_attr__( 'Search results', 'laghavi-addons-pro-for-elementor' ) . '"></ul>';
		echo '<p class="lgaep-asearch__msg" hidden></p>';
		echo '<a class="lgaep-asearch__all" href="#" hidden></a>';
		echo '</div>';
		echo '<p class="lgae-sr-only lgaep-asearch__status" aria-live="polite"></p>';
		if ( $popular && 'focus' !== $where ) {
			echo '<div class="lgaep-asearch__popular">';
			if ( '' !== self::lgaep_val( $s, 'popular_label' ) ) {
				echo '<span class="lgaep-asearch__pop-label">' . esc_html( self::lgaep_val( $s, 'popular_label' ) ) . '</span>';
			}
			foreach ( $popular as $p ) {
				echo '<button type="button" class="lgaep-asearch__chip" data-q="' . esc_attr( $p ) . '">' . esc_html( $p ) . '</button>';
			}
			echo '</div>';
		}
		echo '</div>';
	}
}
