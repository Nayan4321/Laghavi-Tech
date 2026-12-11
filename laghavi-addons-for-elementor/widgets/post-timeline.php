<?php
/**
 * Post Timeline: posts on a vertical line with date bubbles, on alternating sides, with "Load more".
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/extensions/posts-requests.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

/**
 * Post Timeline widget.
 */
class LGAE_Widget_Post_Timeline extends LGAE_Widget {

	const LGAE_KEY = 'post-timeline';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-time-line';
	}

	/**
	 * The output depends on the posts, so Elementor must not cache it.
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
		LGAE_Posts_Requests::add_query_controls( $this, 4 );

		/* ---------- Layout and parts ---------- */
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Timeline', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Posts on', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'alternate',
				'options' => array(
					'alternate' => __( 'Both sides, taking turns', 'laghavi-addons-for-elementor' ),
					'right'     => __( 'Right of the line', 'laghavi-addons-for-elementor' ),
					'left'      => __( 'Left of the line', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'date_style',
			array(
				'label'   => __( 'Date bubble', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bubble',
				'options' => array(
					'bubble' => __( 'Day and month in a circle', 'laghavi-addons-for-elementor' ),
					'dot'    => __( 'Dot, date in the card', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'show_year',
			array(
				'label'        => __( 'Show the year', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_image',
			array(
				'label'        => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Image file size', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'medium_large',
				'options'   => array(
					'thumbnail'    => __( 'Thumbnail', 'laghavi-addons-for-elementor' ),
					'medium'       => __( 'Medium', 'laghavi-addons-for-elementor' ),
					'medium_large' => __( 'Medium large', 'laghavi-addons-for-elementor' ),
					'large'        => __( 'Large', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'show_image' => 'yes' ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'div' => 'div',
				),
			)
		);
		$this->add_control(
			'excerpt_length',
			array(
				'label'       => __( 'Excerpt length (words)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 200,
				'default'     => 20,
				'description' => __( '0 hides the excerpt.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'more_text',
			array(
				'label'       => __( 'Read more text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Read more', 'laghavi-addons-for-elementor' ),
				'description' => __( 'Leave empty to hide.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'reveal',
			array(
				'label'        => __( 'Fade posts in on scroll', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'load_more',
			array(
				'label'        => __( '"Load more" button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'more_button',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load more', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'load_more' => 'yes' ),
			)
		);
		$this->add_control(
			'max_pages',
			array(
				'label'       => __( 'Most pages', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 100,
				'default'     => 0,
				'description' => __( '0 for no limit.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'load_more' => 'yes' ),
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'       => __( 'Text when nothing is found', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No posts found.', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->end_controls_section();

		/* ---------- Style: line and bubbles ---------- */
		$this->start_controls_section(
			'section_line_style',
			array(
				'label' => __( 'Line and date bubbles', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'line_color',
			array(
				'label'     => __( 'Line colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-line: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'line_width',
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
				'default'    => array(
					'size' => 3,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-line-w: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'bubble_bg',
			array(
				'label'     => __( 'Bubble colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1b1449',
				'selectors' => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-bubble-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bubble_color',
			array(
				'label'     => __( 'Bubble text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-bubble-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bubble_ring',
			array(
				'label'     => __( 'Bubble ring', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-bubble-ring: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'bubble_size',
			array(
				'label'      => __( 'Bubble size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 40,
						'max' => 120,
					),
				),
				'default'    => array(
					'size' => 68,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-bubble: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'date_style' => 'bubble' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'      => 'bubble_type',
				'label'     => __( 'Bubble font', 'laghavi-addons-for-elementor' ),
				'selector'  => '{{WRAPPER}} .lgae-post-timeline__bubble',
				'condition' => array( 'date_style' => 'bubble' ),
			)
		);
		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => __( 'Space between posts', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 120 ) ),
				'default'    => array(
					'size' => 36,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-gap: {{SIZE}}{{UNIT}};' ),
				'separator'  => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: card ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-card-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 14,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .lgae-post-timeline__card',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-timeline__title a' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-timeline__title',
			)
		);
		$this->add_control(
			'excerpt_color',
			array(
				'label'     => __( 'Excerpt colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-post-timeline__excerpt' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'excerpt_type',
				'label'    => __( 'Excerpt font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-timeline__excerpt',
			)
		);
		$this->add_control(
			'accent',
			array(
				'label'     => __( 'Link and button colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-post-timeline' => '--lgae-accent: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * One page of posts as HTML, for the REST route.
	 *
	 * @param int $page Page.
	 * @param int $term Not used (no filter here); must be 0.
	 * @param int $cur  Post being viewed.
	 * @return array|null
	 */
	public function lgae_page( $page, $term, $cur ) {
		if ( $term ) {
			return null;
		}
		$s                  = $this->get_settings_for_display();
		$s['_lgae_current'] = $cur;
		$q                  = new WP_Query( LGAE_Posts_Requests::query_args( $s, $page ) );
		$pages              = $this->page_count( $q, $s );
		return array(
			'html'  => $page <= $pages ? $this->items_html( $q, $s ) : '',
			'page'  => $page,
			'pages' => $pages,
		);
	}

	/**
	 * Pages, limited by "Most pages".
	 *
	 * @param WP_Query $q Query.
	 * @param array    $s Settings.
	 * @return int
	 */
	private function page_count( $q, $s ) {
		$pages = LGAE_Posts_Requests::max_pages( $q, $s );
		$limit = isset( $s['max_pages'] ) ? absint( $s['max_pages'] ) : 0;
		return $limit ? min( $limit, $pages ) : $pages;
	}

	/**
	 * Posts as HTML.
	 *
	 * @param WP_Query $q Query.
	 * @param array    $s Settings.
	 * @return string
	 */
	private function items_html( $q, $s ) {
		$out   = '';
		$tag   = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'div' ), true ) ? $s['title_tag'] : 'h3';
		$size  = in_array( $s['image_size'], array( 'thumbnail', 'medium', 'medium_large', 'large' ), true ) ? $s['image_size'] : 'medium_large';
		$words = isset( $s['excerpt_length'] ) ? absint( $s['excerpt_length'] ) : 20;
		$year  = 'yes' === $s['show_year'];
		while ( $q->have_posts() ) {
			$q->the_post();
			$p     = get_post();
			$url   = get_permalink( $p );
			$title = get_the_title( $p );
			$iso   = get_the_date( 'c', $p );
			$out  .= '<li class="lgae-post-timeline__item">';
			if ( 'bubble' === $s['date_style'] ) {
				$out .= '<div class="lgae-post-timeline__marker"><time class="lgae-post-timeline__bubble" datetime="' . esc_attr( $iso ) . '">';
				$out .= '<span class="lgae-post-timeline__day">' . esc_html( get_the_date( 'j', $p ) ) . '</span>';
				$out .= '<span class="lgae-post-timeline__month">' . esc_html( get_the_date( 'M', $p ) ) . '</span>';
				if ( $year ) {
					$out .= '<span class="lgae-post-timeline__year">' . esc_html( get_the_date( 'Y', $p ) ) . '</span>';
				}
				$out .= '</time></div>';
			} else {
				$out .= '<div class="lgae-post-timeline__marker"><span class="lgae-post-timeline__dot"></span></div>';
			}
			$out .= '<article class="lgae-post-timeline__card">';
			if ( 'yes' === $s['show_image'] && has_post_thumbnail( $p ) ) {
				$out .= '<a class="lgae-post-timeline__thumb" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail(
					$p,
					$size,
					array(
						'class'   => 'lgae-post-timeline__img',
						'alt'     => '',
						'loading' => 'lazy',
					)
				) . '</a>';
			}
			$out .= '<div class="lgae-post-timeline__body">';
			if ( 'bubble' !== $s['date_style'] ) {
				$out .= '<time class="lgae-post-timeline__date" datetime="' . esc_attr( $iso ) . '">' . esc_html( get_the_date( $year ? '' : 'j F', $p ) ) . '</time>';
			}
			$out .= '<' . $tag . ' class="lgae-post-timeline__title"><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></' . $tag . '>';
			if ( $words ) {
				$ex = LGAE_Posts_Requests::excerpt( $p, $words );
				if ( '' !== $ex ) {
					$out .= '<p class="lgae-post-timeline__excerpt">' . esc_html( $ex ) . '</p>';
				}
			}
			if ( '' !== (string) $s['more_text'] ) {
				$out .= '<a class="lgae-post-timeline__link" href="' . esc_url( $url ) . '">' . esc_html( $s['more_text'] ) . '<span class="lgae-sr-only">: ' . esc_html( $title ) . '</span> <span aria-hidden="true">→</span></a>';
			}
			$out .= '</div></article></li>';
		}
		wp_reset_postdata();
		return $out;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s                  = $this->get_settings_for_display();
		$id                 = $this->get_id();
		$cur                = LGAE_Posts_Requests::current_post_id();
		$s['_lgae_current'] = $cur;
		$more               = 'yes' === $s['load_more'];
		$page               = $more ? LGAE_Posts_Requests::url_page( $id ) : 1;
		$q                  = new WP_Query( LGAE_Posts_Requests::query_args( $s, $page ) );
		$pages              = $this->page_count( $q, $s );
		$layout             = in_array( $s['layout'], array( 'alternate', 'left', 'right' ), true ) ? $s['layout'] : 'alternate';
		$data               = array(
			'rest'  => esc_url_raw( rest_url( LGAE_Posts_Requests::REST_NS . '/posts' ) ),
			'doc'   => LGAE_Posts_Requests::document_id(),
			'el'    => $id,
			'cur'   => $cur,
			'page'  => $page,
			'pages' => $pages,
			'live'  => LGAE_Posts_Requests::active(),
		);
		$cls                = 'lgae-post-timeline lgae-post-timeline--' . $layout . ' lgae-post-timeline--' . ( 'bubble' === $s['date_style'] ? 'bubble' : 'dot' ) . ( 'yes' === $s['reveal'] ? ' lgae-post-timeline--reveal' : '' );
		echo '<div class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $data ) ) . '">';
		if ( ! $q->have_posts() ) {
			echo '<p class="lgae-post-timeline__empty">' . esc_html( $s['empty_text'] ) . '</p></div>';
			return;
		}
		echo '<ol class="lgae-post-timeline__list" aria-live="polite">';
		echo $this->items_html( $q, $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in items_html().
		echo '</ol>';
		if ( $more && $page < $pages ) {
			$next = add_query_arg( 'lgae-page-' . $id, $page + 1 );
			echo '<div class="lgae-post-timeline__bar"><a class="lgae-post-timeline__load" href="' . esc_url( $next ) . '" role="button">' . esc_html( $s['more_button'] ) . '</a></div>';
		}
		echo '</div>';
	}
}
