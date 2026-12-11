<?php
/**
 * Post Carousel: posts of any public type in a carousel, with the same query options as the free Post Grid
 * and three card styles.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-carousel.php';
require_once LGAE_DIR . 'includes/extensions/posts-requests.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

/**
 * Post Carousel widget.
 */
class LGAEP_Widget_Post_Carousel extends LGAE_Widget {

	use LGAEP_Creative_A;
	use LGAEP_Carousel;

	const LGAE_KEY = 'post-carousel';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-posts-carousel';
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
		LGAE_Posts_Requests::add_query_controls( $this, 6 );

		$this->start_controls_section( 'section_card', array( 'label' => __( 'Cards', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'card_style',
			__( 'Card style', 'laghavi-addons-pro-for-elementor' ),
			array(
				'card'    => __( 'Card with image on top', 'laghavi-addons-pro-for-elementor' ),
				'overlay' => __( 'Text over the image', 'laghavi-addons-pro-for-elementor' ),
				'minimal' => __( 'Minimal, no box', 'laghavi-addons-pro-for-elementor' ),
			),
			'card'
		);
		$this->lgaep_switch( 'show_image', __( 'Featured image', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_select(
			'image_size',
			__( 'Image file size', 'laghavi-addons-pro-for-elementor' ),
			array(
				'medium_large' => __( 'Medium large', 'laghavi-addons-pro-for-elementor' ),
				'medium'       => __( 'Medium', 'laghavi-addons-pro-for-elementor' ),
				'large'        => __( 'Large', 'laghavi-addons-pro-for-elementor' ),
				'full'         => __( 'Full', 'laghavi-addons-pro-for-elementor' ),
			),
			'medium_large',
			array( 'condition' => array( 'show_image' => 'yes' ) )
		);
		$this->lgaep_select(
			'ratio',
			__( 'Image shape', 'laghavi-addons-pro-for-elementor' ),
			array(
				'16 / 10' => __( 'Landscape 16:10', 'laghavi-addons-pro-for-elementor' ),
				'4 / 3'   => __( 'Landscape 4:3', 'laghavi-addons-pro-for-elementor' ),
				'1 / 1'   => __( 'Square', 'laghavi-addons-pro-for-elementor' ),
				'4 / 5'   => __( 'Portrait 4:5', 'laghavi-addons-pro-for-elementor' ),
			),
			'16 / 10',
			array( 'selectors' => array( '{{WRAPPER}} .lgaep-pc' => '--lgaep-pc-ratio: {{VALUE}};' ) )
		);
		$this->lgaep_select( 'title_tag', __( 'Title HTML tag', 'laghavi-addons-pro-for-elementor' ), self::lgaep_tags(), 'h3' );
		$this->add_control(
			'excerpt_length',
			array(
				'label'       => __( 'Excerpt length (words)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 120,
				'default'     => 16,
				'description' => __( '0 hides the excerpt.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'meta',
			array(
				'label'       => __( 'Details to show', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'date', 'category' ),
				'options'     => array(
					'date'     => __( 'Date', 'laghavi-addons-pro-for-elementor' ),
					'author'   => __( 'Author', 'laghavi-addons-pro-for-elementor' ),
					'category' => __( 'Category badge', 'laghavi-addons-pro-for-elementor' ),
					'comments' => __( 'Comments', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->lgaep_switch( 'show_more', __( 'Read more link', 'laghavi-addons-pro-for-elementor' ) );
		$this->add_control(
			'more_text',
			array(
				'label'     => __( 'Read more text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Read more', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_more' => 'yes' ),
			)
		);
		$this->lgaep_switch( 'new_tab', __( 'Open posts in a new tab', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->add_control(
			'empty_text',
			array(
				'label'       => __( 'Text when nothing is found', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No posts found.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();

		$this->lgaep_car_controls( array( 'arrow_pos' => 'outside' ) );

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-pc';
		$this->lgaep_colour( 'card_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-pc-bg: {{VALUE}};' ), array( 'condition' => array( 'card_style' => 'card' ) ) );
		$this->lgaep_colour( 'overlay_color', __( 'Shade over the image', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-pc-shade: {{VALUE}};' ), array( 'condition' => array( 'card_style' => 'overlay' ) ) );
		$this->lgaep_slider( 'card_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-pc-r: {{SIZE}}{{UNIT}};' ), 60 );
		$this->lgaep_slider( 'card_pad', __( 'Text padding', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-pc-pad: {{SIZE}}{{UNIT}};' ), 80 );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'card_shadow',
				'selector'  => '{{WRAPPER}} .lgaep-pc--card .lgaep-pc__item, {{WRAPPER}} .lgaep-pc--overlay .lgaep-pc__item',
				'condition' => array( 'card_style!' => 'minimal' ),
			)
		);
		$this->lgaep_switch( 'hover_lift', __( 'Lift and zoom on hover', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_colour( 'badge_bg', __( 'Category badge background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-pc-badge-bg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'badge_color', __( 'Category badge text', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-pc-badge: {{VALUE}};' ) );
		$this->end_controls_section();

		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->lgaep_colour( 'title_color', __( 'Title colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-pc__title a' => 'color: {{VALUE}};' ) );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pc__title' );
		$this->lgaep_colour( 'meta_color', __( 'Details colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-pc__meta' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'meta_type', __( 'Details font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pc__meta' );
		$this->lgaep_colour( 'excerpt_color', __( 'Excerpt colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-pc__excerpt' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'excerpt_type', __( 'Excerpt font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pc__excerpt' );
		$this->lgaep_colour( 'more_color', __( 'Read more colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-pc__more' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->end_controls_section();

		$this->lgaep_car_style_controls();
	}

	/**
	 * First category or term of a post.
	 *
	 * @param WP_Post $p Post.
	 * @param array   $s Settings.
	 * @return WP_Term|null
	 */
	private function first_term( $p, $s ) {
		$tax = 'post' === $p->post_type ? 'category' : ( ! empty( $s['q_taxonomy'] ) ? $s['q_taxonomy'] : '' );
		if ( ! $tax || ! is_object_in_taxonomy( $p->post_type, $tax ) ) {
			return null;
		}
		$terms = get_the_terms( $p, $tax );
		return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
	}

	/**
	 * One post card.
	 *
	 * @param WP_Post $p Post.
	 * @param array   $s Settings.
	 * @return string
	 */
	private function card( $p, $s ) {
		$url    = get_permalink( $p );
		$title  = get_the_title( $p );
		$target = 'yes' === $s['new_tab'] ? ' target="_blank" rel="noopener"' : '';
		$meta   = isset( $s['meta'] ) && is_array( $s['meta'] ) ? $s['meta'] : array();
		$tag    = $this->lgaep_pick( $s, 'title_tag', array_keys( self::lgaep_tags() ) );
		$size   = $this->lgaep_pick( $s, 'image_size', array( 'medium_large', 'medium', 'large', 'full' ) );
		$style  = $this->lgaep_pick( $s, 'card_style', array( 'card', 'overlay', 'minimal' ) );
		$thumb  = ( 'yes' === $s['show_image'] || 'overlay' === $style ) && has_post_thumbnail( $p );

		$o = '<article class="lgaep-pc__item' . ( $thumb ? '' : ' lgaep-pc__item--no-image' ) . '">';
		if ( $thumb ) {
			$o .= '<a class="lgaep-pc__thumb" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true"' . $target . '>';
			$o .= get_the_post_thumbnail(
				$p,
				$size,
				array(
					'class'   => 'lgaep-pc__img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
			$o .= '</a>';
		} elseif ( 'overlay' === $style ) {
			$o .= '<span class="lgaep-pc__thumb lgaep-pc__thumb--empty" aria-hidden="true"></span>';
		}
		$o .= '<div class="lgaep-pc__body">';
		if ( in_array( 'category', $meta, true ) ) {
			$term = $this->first_term( $p, $s );
			if ( $term ) {
				$link = get_term_link( $term );
				$o   .= '<a class="lgaep-pc__badge" href="' . esc_url( is_wp_error( $link ) ? '#' : $link ) . '">' . esc_html( $term->name ) . '</a>';
			}
		}
		$o    .= '<' . $tag . ' class="lgaep-pc__title"><a href="' . esc_url( $url ) . '"' . $target . '>' . esc_html( $title ) . '</a></' . $tag . '>';
		$parts = array();
		foreach ( $meta as $m ) {
			if ( 'date' === $m ) {
				$parts[] = '<time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time>';
			} elseif ( 'author' === $m ) {
				$parts[] = '<span>' . esc_html( get_the_author_meta( 'display_name', $p->post_author ) ) . '</span>';
			} elseif ( 'comments' === $m && post_type_supports( $p->post_type, 'comments' ) ) {
				$n = (int) get_comments_number( $p );
				/* translators: %s: number of comments. */
				$parts[] = '<span>' . esc_html( sprintf( _n( '%s comment', '%s comments', $n, 'laghavi-addons-pro-for-elementor' ), number_format_i18n( $n ) ) ) . '</span>';
			}
		}
		if ( $parts ) {
			$o .= '<div class="lgaep-pc__meta">' . implode( '<span class="lgaep-pc__dot" aria-hidden="true">·</span>', $parts ) . '</div>';
		}
		$words = isset( $s['excerpt_length'] ) ? absint( $s['excerpt_length'] ) : 16;
		if ( $words ) {
			$ex = LGAE_Posts_Requests::excerpt( $p, $words );
			if ( '' !== $ex ) {
				$o .= '<p class="lgaep-pc__excerpt">' . esc_html( $ex ) . '</p>';
			}
		}
		if ( 'yes' === $s['show_more'] && '' !== (string) $s['more_text'] ) {
			$o .= '<a class="lgaep-pc__more" href="' . esc_url( $url ) . '"' . $target . '>' . esc_html( $s['more_text'] ) . '<span class="lgae-sr-only">: ' . esc_html( $title ) . '</span><span aria-hidden="true"> →</span></a>';
		}
		$o .= '</div></article>';
		return $o;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s                  = $this->get_settings_for_display();
		$s['_lgae_current'] = LGAE_Posts_Requests::current_post_id();
		$q                  = new WP_Query( LGAE_Posts_Requests::query_args( $s, 1, 0 ) );
		$style              = $this->lgaep_pick( $s, 'card_style', array( 'card', 'overlay', 'minimal' ) );
		echo '<div class="lgaep-pc lgaep-pc--' . esc_attr( $style ) . ( 'yes' === $s['hover_lift'] ? ' lgaep-pc--lift' : '' ) . '">';
		if ( ! $q->have_posts() ) {
			echo '<p class="lgaep-pc__empty">' . esc_html( $s['empty_text'] ) . '</p></div>';
			return;
		}
		echo $this->lgaep_car_open( $s, array( 'label' => __( 'Posts', 'laghavi-addons-pro-for-elementor' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_open().
		while ( $q->have_posts() ) {
			$q->the_post();
			echo '<div class="lgaep-car__slide">' . $this->card( get_post(), $s ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in card().
		}
		wp_reset_postdata();
		echo $this->lgaep_car_close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_car_close().
		echo '</div>';
	}
}
