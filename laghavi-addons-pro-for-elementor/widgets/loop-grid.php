<?php
/**
 * Loop Grid: posts of any type, each one drawn with a loop item designed in Elementor, as a grid or
 * masonry, with page numbers, a "Load more" button or loading while scrolling.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/loop-builder/class-lgaep-loop-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Loop Grid widget.
 */
class LGAEP_Widget_Loop_Grid extends LGAEP_Loop_Widget {

	const LGAE_KEY = 'loop-grid';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-loop-builder';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->template_controls();
		$this->loop_query_controls( 6 );

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'laghavi-addons-pro-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}}' => '--lgaep-cols: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap_x',
			array(
				'label'      => __( 'Space between columns', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 24,
				),
				'selectors'  => array( '{{WRAPPER}}' => '--lgaep-gap-x: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'gap_y',
			array(
				'label'      => __( 'Space between rows', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 80,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 28,
				),
				'selectors'  => array( '{{WRAPPER}}' => '--lgaep-gap-y: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'masonry',
			array(
				'label'        => __( 'Masonry (items keep their own height)', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'equal',
			array(
				'label'        => __( 'Same height for items in a row', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'masonry' => '' ),
			)
		);
		$this->add_control(
			'pagination',
			array(
				'label'     => __( 'More posts', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'separator' => 'before',
				'options'   => array(
					'none'     => __( 'None', 'laghavi-addons-pro-for-elementor' ),
					'numbers'  => __( 'Page numbers', 'laghavi-addons-pro-for-elementor' ),
					'more'     => __( '"Load more" button', 'laghavi-addons-pro-for-elementor' ),
					'infinite' => __( 'Load more while scrolling', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'more_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load more', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'pagination' => array( 'more', 'infinite' ) ),
			)
		);
		$this->add_control(
			'max_pages',
			array(
				'label'       => __( 'Most pages', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'description' => __( '0 = all posts.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'pagination!' => 'none' ),
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'     => __( 'Text when nothing is found', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Nothing found.', 'laghavi-addons-pro-for-elementor' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'filter_name',
			array(
				'label'       => __( 'Name for filters', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'blog',
				'description' => __( 'Type the same name in a Taxonomy Filter widget to connect it to this grid. Without a name the filter uses the first grid on the page.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->card_style_controls();

		$this->start_controls_section(
			'section_paging_style',
			array(
				'label' => __( 'Page numbers, button and empty text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->colour_var( 'paging_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-paging-bg' );
		$this->colour_var( 'paging_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-paging' );
		$this->colour_var( 'paging_active_bg', __( 'Current page / button background', 'laghavi-addons-pro-for-elementor' ), '--lgaep-paging-active-bg' );
		$this->colour_var( 'paging_active', __( 'Current page / button text colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-paging-active' );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'paging_type',
				'label'    => __( 'Font', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-loop-grid__pages a, {{WRAPPER}} .lgaep-loop-grid__pages span, {{WRAPPER}} .lgaep-loop-grid button.lgaep-loop-grid__more:not(#lgaep)',
			)
		);
		$this->colour_var( 'empty_color', __( 'Empty text colour', 'laghavi-addons-pro-for-elementor' ), '--lgaep-empty' );
		$this->end_controls_section();
	}

	/**
	 * Pages, limited by "Most pages".
	 *
	 * @param WP_Query $q Query.
	 * @param array    $s Settings.
	 * @return int
	 */
	private function page_count( $q, $s ) {
		if ( isset( $s['q_source'] ) && 'current' === $s['q_source'] ) {
			$pages = (int) $q->max_num_pages;
		} else {
			$pages = LGAE_Posts_Requests::max_pages( $q, $s );
		}
		$limit = isset( $s['max_pages'] ) ? absint( $s['max_pages'] ) : 0;
		return $limit ? min( $limit, $pages ) : $pages;
	}

	/**
	 * One page of items as HTML, for the REST route.
	 *
	 * @param int   $page Page.
	 * @param array $f    Filter: tax, term.
	 * @param int   $cur  Post being viewed.
	 * @param array $ctx  Current query context.
	 * @return array html, page, pages
	 */
	public function lgaep_page( $page, $f, $cur, $ctx ) {
		$s     = $this->query_settings( $cur );
		$q     = new WP_Query( LGAEP_Loop_Builder::query_args( $s, $page, $f, $ctx ) );
		$pages = $this->page_count( $q, $s );
		$tpl   = LGAEP_Loop_Builder::resolve_template( $s['template'] );
		$html  = $page <= $pages ? LGAEP_Loop_Builder::render_items( $q, $tpl, $s ) : '';
		return array(
			'html'  => $html,
			'page'  => $page,
			'pages' => $pages,
			'found' => (int) $q->found_posts,
		);
	}

	/**
	 * Link to a page (no-script fallback, and the address the script keeps in step).
	 *
	 * @param int   $n Page.
	 * @param array $f Filter.
	 * @return string
	 */
	private function page_url( $n, $f ) {
		$id = $this->get_id();
		return add_query_arg(
			array(
				'lgaep-page-' . $id => $n > 1 ? $n : false,
				'lgaep-tax-' . $id  => ! empty( $f['term'] ) ? $f['tax'] : false,
				'lgaep-term-' . $id => ! empty( $f['term'] ) ? $f['term'] : false,
			)
		);
	}

	/**
	 * Page number links.
	 *
	 * @param int   $page  Current page.
	 * @param int   $pages Pages.
	 * @param array $f     Filter.
	 * @return string
	 */
	private function numbers_html( $page, $pages, $f ) {
		$o = '<nav class="lgaep-loop-grid__pages" aria-label="' . esc_attr__( 'Pages', 'laghavi-addons-pro-for-elementor' ) . '"' . ( $pages < 2 ? ' hidden' : '' ) . '>';
		if ( $pages < 2 ) {
			return $o . '</nav>';
		}
		if ( $page > 1 ) {
			$o .= '<a href="' . esc_url( $this->page_url( $page - 1, $f ) ) . '" data-page="' . esc_attr( (string) ( $page - 1 ) ) . '" aria-label="' . esc_attr__( 'Previous page', 'laghavi-addons-pro-for-elementor' ) . '">‹</a>';
		}
		for ( $n = 1; $n <= $pages; $n++ ) {
			if ( $pages > 7 && $n > 1 && $n < $pages && abs( $n - $page ) > 1 ) {
				if ( 2 === $n || $pages - 1 === $n ) {
					$o .= '<span class="lgaep-loop-grid__gap" aria-hidden="true">…</span>';
				}
				continue;
			}
			if ( $n === $page ) {
				$o .= '<span aria-current="page">' . esc_html( number_format_i18n( $n ) ) . '</span>';
			} else {
				$o .= '<a href="' . esc_url( $this->page_url( $n, $f ) ) . '" data-page="' . esc_attr( (string) $n ) . '">' . esc_html( number_format_i18n( $n ) ) . '</a>';
			}
		}
		if ( $page < $pages ) {
			$o .= '<a href="' . esc_url( $this->page_url( $page + 1, $f ) ) . '" data-page="' . esc_attr( (string) ( $page + 1 ) ) . '" aria-label="' . esc_attr__( 'Next page', 'laghavi-addons-pro-for-elementor' ) . '">›</a>';
		}
		return $o . '</nav>';
	}

	/**
	 * Filter and page asked for in the address (no-script fallback).
	 *
	 * @return array page, filter
	 */
	private function from_url() {
		$id = $this->get_id();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public, read-only paging and filter values.
		$page = isset( $_GET[ 'lgaep-page-' . $id ] ) ? max( 1, min( 1000, absint( wp_unslash( $_GET[ 'lgaep-page-' . $id ] ) ) ) ) : 1;
		$tax  = isset( $_GET[ 'lgaep-tax-' . $id ] ) ? sanitize_key( wp_unslash( $_GET[ 'lgaep-tax-' . $id ] ) ) : '';
		$term = isset( $_GET[ 'lgaep-term-' . $id ] ) ? absint( wp_unslash( $_GET[ 'lgaep-term-' . $id ] ) ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( $term && ! LGAEP_Loop_Builder::valid_filter( $tax, $term ) ) {
			$tax  = '';
			$term = 0;
		}
		return array(
			$page,
			array(
				'tax'  => $tax,
				'term' => $term,
			),
		);
	}

	/**
	 * Output.
	 */
	protected function render() {
		$cur    = LGAE_Posts_Requests::current_post_id();
		$s      = $this->query_settings( $cur );
		$paging = in_array( $s['pagination'], array( 'numbers', 'more', 'infinite' ), true ) ? $s['pagination'] : 'none';
		list( $page, $f ) = $this->from_url();
		if ( 'none' === $paging ) {
			$page = 1;
		}
		$current = isset( $s['q_source'] ) && 'current' === $s['q_source'];
		$ctx     = $current ? LGAEP_Loop_Builder::current_context() : array();
		$q       = new WP_Query( LGAEP_Loop_Builder::query_args( $s, $page, $f, $ctx ) );
		$pages   = $this->page_count( $q, $s );
		$tpl     = LGAEP_Loop_Builder::resolve_template( $s['template'] );
		$signed  = LGAEP_Loop_Builder::sign_context( $ctx );
		$data    = array(
			'rest'  => esc_url_raw( rest_url( LGAEP_Loop_Builder::REST_NS . '/loop' ) ),
			'doc'   => LGAE_Posts_Requests::document_id(),
			'el'    => $this->get_id(),
			'cur'   => $cur,
			'page'  => $page,
			'pages' => $pages,
			'mode'  => $paging,
			'tax'   => $f['tax'],
			'term'  => $f['term'],
			'ctx'   => $current ? $signed['ctx'] : '',
			'sig'   => $current ? $signed['sig'] : '',
			'live'  => LGAEP_Loop_Builder::active(),
			'prev'  => __( 'Previous page', 'laghavi-addons-pro-for-elementor' ),
			'next'  => __( 'Next page', 'laghavi-addons-pro-for-elementor' ),
			/* translators: %d: number of posts. */
			'found' => __( '%d results', 'laghavi-addons-pro-for-elementor' ),
		);
		$cls     = 'lgaep-loop-grid' . ( 'yes' === $s['masonry'] ? ' lgaep-loop-grid--masonry' : '' ) . ( 'yes' === $s['equal'] && 'yes' !== $s['masonry'] ? ' lgaep-loop-grid--equal' : '' ) . ( $tpl ? ' lgaep-loop-grid--template' : ' lgaep-loop-grid--card' );
		$name    = isset( $s['filter_name'] ) ? sanitize_title( (string) $s['filter_name'] ) : '';

		echo '<div class="' . esc_attr( $cls ) . '" data-lgaep="' . esc_attr( (string) wp_json_encode( $data ) ) . '"' . ( '' !== $name ? ' data-lgaep-name="' . esc_attr( $name ) . '"' : '' ) . '>';
		echo '<div class="lgaep-loop-grid__items" aria-live="polite" aria-busy="false">';
		if ( $q->have_posts() ) {
			echo LGAEP_Loop_Builder::render_items( $q, $tpl, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor output and escaped card markup.
		}
		echo '</div>';
		echo '<p class="lgaep-loop-grid__empty"' . ( $q->post_count ? ' hidden' : '' ) . '>' . esc_html( (string) $s['empty_text'] ) . '</p>';
		echo '<p class="lgae-sr-only lgaep-loop-grid__status" role="status"></p>';

		if ( 'numbers' === $paging ) {
			echo $this->numbers_html( $page, $pages, $f ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in numbers_html().
		} elseif ( 'none' !== $paging ) {
			$text = '' !== (string) $s['more_text'] ? $s['more_text'] : __( 'Load more', 'laghavi-addons-pro-for-elementor' );
			echo '<div class="lgaep-loop-grid__bar"' . ( $page >= $pages ? ' hidden' : '' ) . '>';
			echo '<a class="lgaep-loop-grid__fallback" href="' . esc_url( $this->page_url( $page + 1, $f ) ) . '">' . esc_html( $text ) . '</a>';
			echo '<button type="button" class="lgaep-loop-grid__more" hidden>' . esc_html( $text ) . '</button>';
			echo '</div>';
		}
		echo '</div>';
	}
}
