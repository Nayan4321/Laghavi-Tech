<?php
/**
 * Archive Posts: the posts of the current archive, blog or search, as cards, a grid or a list,
 * with page numbers from the page's own query. Outside an archive it shows the latest posts.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

/**
 * Archive Posts widget.
 */
class LGAEP_Widget_Archive_Posts extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'archive-posts';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-archive-posts';
	}

	/**
	 * Image sizes.
	 *
	 * @return array
	 */
	private static function sizes() {
		$out = array();
		foreach ( get_intermediate_image_sizes() as $size ) {
			$out[ $size ] = ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
		}
		$out['full'] = __( 'Full size', 'laghavi-addons-pro-for-elementor' );
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Shows the posts of the archive, blog or search page this template is used for. How many per page comes from Settings › Reading.', 'laghavi-addons-pro-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Design', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cards',
				'options' => array(
					'cards' => __( 'Cards', 'laghavi-addons-pro-for-elementor' ),
					'grid'  => __( 'Grid (no box)', 'laghavi-addons-pro-for-elementor' ),
					'list'  => __( 'List (image on the side)', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'           => __( 'Columns', 'laghavi-addons-pro-for-elementor' ),
				'type'            => Controls_Manager::SELECT,
				'options'         => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
				),
				'devices'         => array( 'desktop', 'tablet', 'mobile' ),
				'default'         => '3',
				'tablet_default'  => '2',
				'mobile_default'  => '1',
				'selectors'       => array( '{{WRAPPER}} .lgaep-archive-posts' => '--lgaep-ap-cols: {{VALUE}};' ),
				'condition'       => array( 'layout!' => 'list' ),
			)
		);
		$this->add_control(
			'show_image',
			array(
				'label'        => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'     => __( 'Image size', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'medium_large',
				'options'   => self::sizes(),
				'condition' => array( 'show_image' => 'yes' ),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Image shape', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '16-10',
				'options'   => array(
					'16-10' => __( 'Wide (16:10)', 'laghavi-addons-pro-for-elementor' ),
					'16-9'  => __( 'Video (16:9)', 'laghavi-addons-pro-for-elementor' ),
					'4-3'   => __( 'Classic (4:3)', 'laghavi-addons-pro-for-elementor' ),
					'1-1'   => __( 'Square (1:1)', 'laghavi-addons-pro-for-elementor' ),
					'3-4'   => __( 'Portrait (3:4)', 'laghavi-addons-pro-for-elementor' ),
				),
				'condition' => array( 'show_image' => 'yes' ),
			)
		);
		$this->add_control(
			'placeholder',
			array(
				'label'        => __( 'Soft colour block when a post has no image', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'show_image' => 'yes' ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'     => __( 'Title HTML tag', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'h2',
				'options'   => self::tags(),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'meta',
			array(
				'label'       => __( 'Details', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'default'     => array( 'category', 'date' ),
				'options'     => array(
					'category' => __( 'Category', 'laghavi-addons-pro-for-elementor' ),
					'date'     => __( 'Date', 'laghavi-addons-pro-for-elementor' ),
					'author'   => __( 'Author', 'laghavi-addons-pro-for-elementor' ),
					'comments' => __( 'Comments', 'laghavi-addons-pro-for-elementor' ),
					'type'     => __( 'Post type (useful on search results)', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'excerpt_length',
			array(
				'label'       => __( 'Excerpt length in words', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( '0 hides the excerpt.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 100,
				'default'     => 18,
			)
		);
		$this->add_control(
			'more_text',
			array(
				'label'       => __( 'Read more text', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'Leave empty for no link.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Read more', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$this->add_control(
				'woo',
				array(
					'label'        => __( 'Price and add to cart button for products', 'laghavi-addons-pro-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'default'      => 'yes',
					'return_value' => 'yes',
				)
			);
		}
		$this->end_controls_section();

		$this->start_controls_section( 'section_pages', array( 'label' => __( 'Pages and empty results', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'pagination',
			array(
				'label'   => __( 'Page links', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'numbers',
				'options' => array(
					'numbers'   => __( 'Numbers with previous and next', 'laghavi-addons-pro-for-elementor' ),
					'prev_next' => __( 'Previous and next only', 'laghavi-addons-pro-for-elementor' ),
					'none'      => __( 'None', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'prev_text',
			array(
				'label'     => __( 'Previous text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Newer', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'pagination!' => 'none' ),
			)
		);
		$this->add_control(
			'next_text',
			array(
				'label'     => __( 'Next text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Older', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'pagination!' => 'none' ),
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'     => __( 'Text when nothing is found', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'default'   => __( 'Nothing matched. Try different words, or browse the latest posts.', 'laghavi-addons-pro-for-elementor' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'empty_search',
			array(
				'label'        => __( 'Search box when nothing is found', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'outside_count',
			array(
				'label'       => __( 'Posts shown outside archives', 'laghavi-addons-pro-for-elementor' ),
				'description' => __( 'On normal pages the widget lists the latest posts.', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 24,
				'default'     => 6,
				'separator'   => 'before',
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style_items',
			array(
				'label' => __( 'Posts', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Space between posts', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 80 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-archive-posts' => '--lgaep-ap-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Card background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-posts' => '--lgaep-ap-card: {{VALUE}};' ),
				'condition' => array( 'layout!' => 'grid' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-archive-posts' => '--lgaep-ap-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'      => 'card_shadow',
				'selector'  => '{{WRAPPER}} .lgaep-archive-posts__item',
				'condition' => array( 'layout!' => 'grid' ),
			)
		);
		$this->add_control(
			'accent',
			array(
				'label'     => __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-posts' => '--lgaep-ap-accent: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style_text',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'label'    => __( 'Title typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-archive-posts__title',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-posts' => '--lgaep-ap-title: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'meta_color',
			array(
				'label'     => __( 'Details colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-posts' => '--lgaep-ap-meta: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'excerpt_typo',
				'label'    => __( 'Excerpt typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-archive-posts__excerpt',
			)
		);
		$this->add_control(
			'excerpt_color',
			array(
				'label'     => __( 'Excerpt colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-archive-posts' => '--lgaep-ap-text: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Card details line.
	 *
	 * @param WP_Post $p    Post.
	 * @param array   $meta Chosen details.
	 * @return string
	 */
	private static function details( $p, $meta ) {
		$parts = array();
		foreach ( $meta as $m ) {
			switch ( $m ) {
				case 'date':
					$parts[] = '<time datetime="' . esc_attr( get_post_time( 'c', false, $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time>';
					break;
				case 'author':
					$parts[] = '<span>' . esc_html( get_the_author_meta( 'display_name', (int) $p->post_author ) ) . '</span>';
					break;
				case 'comments':
					if ( post_type_supports( $p->post_type, 'comments' ) && ( comments_open( $p ) || get_comments_number( $p ) ) ) {
						$n = (int) get_comments_number( $p );
						/* translators: %s: number of comments. */
						$parts[] = '<span>' . esc_html( sprintf( _n( '%s comment', '%s comments', $n, 'laghavi-addons-pro-for-elementor' ), number_format_i18n( $n ) ) ) . '</span>';
					}
					break;
				case 'type':
					$obj = get_post_type_object( $p->post_type );
					if ( $obj ) {
						$parts[] = '<span>' . esc_html( $obj->labels->singular_name ) . '</span>';
					}
					break;
			}
		}
		return $parts ? '<div class="lgaep-archive-posts__meta">' . implode( '<span class="lgaep-archive-posts__dot" aria-hidden="true">·</span>', $parts ) . '</div>' : '';
	}

	/**
	 * First category (or product category) as a small label.
	 *
	 * @param WP_Post $p Post.
	 * @return string
	 */
	private static function term_label( $p ) {
		$tax = 'product' === $p->post_type ? 'product_cat' : 'category';
		if ( ! is_object_in_taxonomy( $p->post_type, $tax ) ) {
			return '';
		}
		$terms = get_the_terms( $p, $tax );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$t   = $terms[0];
		$url = get_term_link( $t );
		return '<a class="lgaep-archive-posts__term" href="' . esc_url( is_string( $url ) ? $url : '#' ) . '">' . esc_html( $t->name ) . '</a>';
	}

	/**
	 * One post.
	 *
	 * @param WP_Post $p Post.
	 * @param array   $s Settings.
	 * @return string
	 */
	private function item( $p, $s ) {
		$url   = get_permalink( $p );
		$title = get_the_title( $p );
		$meta  = isset( $s['meta'] ) && is_array( $s['meta'] ) ? $s['meta'] : array();
		$html  = '<article class="lgaep-archive-posts__item ' . esc_attr( implode( ' ', get_post_class( '', $p ) ) ) . '">';
		if ( 'yes' === $s['show_image'] ) {
			$ratio = preg_match( '/^\d+-\d+$/', (string) $s['ratio'] ) ? str_replace( '-', ' / ', (string) $s['ratio'] ) : '16 / 10';
			$size  = array_key_exists( (string) $s['image_size'], self::sizes() ) ? (string) $s['image_size'] : 'medium_large';
			$img   = has_post_thumbnail( $p ) ? get_the_post_thumbnail(
				$p,
				$size,
				array(
					'alt'     => '',
					'loading' => 'lazy',
				)
			) : '';
			if ( '' !== $img || 'yes' === $s['placeholder'] ) {
				$cls   = '' === $img ? ' lgaep-archive-posts__media--empty' : '';
				$html .= '<a class="lgaep-archive-posts__media' . $cls . '" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true" style="aspect-ratio:' . esc_attr( $ratio ) . '">' . $img . '</a>';
			}
		}
		$html .= '<div class="lgaep-archive-posts__body">';
		if ( in_array( 'category', $meta, true ) ) {
			$html .= self::term_label( $p );
		}
		$tag   = self::tag( $s['title_tag'], 'h2' );
		$html .= '<' . $tag . ' class="lgaep-archive-posts__title"><a href="' . esc_url( $url ) . '">' . esc_html( '' !== $title ? $title : __( '(no title)', 'laghavi-addons-pro-for-elementor' ) ) . '</a></' . $tag . '>';
		$html .= self::details( $p, $meta );
		$words = max( 0, (int) $s['excerpt_length'] );
		if ( $words && ! post_password_required( $p ) ) {
			$text = trim( (string) $p->post_excerpt );
			$text = '' !== $text ? $text : wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( (string) $p->post_content ) ) );
			$text = wp_trim_words( $text, $words, '…' );
			if ( '' !== $text ) {
				$html .= '<p class="lgaep-archive-posts__excerpt">' . esc_html( $text ) . '</p>';
			}
		}
		if ( 'product' === $p->post_type && 'yes' === ( isset( $s['woo'] ) ? $s['woo'] : '' ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $p );
			if ( $product ) {
				$html .= '<div class="lgaep-archive-posts__shop woocommerce"><span class="lgaep-archive-posts__price price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
				ob_start();
				woocommerce_template_loop_add_to_cart();
				$html .= ob_get_clean() . '</div>';
			}
		} elseif ( '' !== (string) $s['more_text'] ) {
			$html .= '<a class="lgaep-archive-posts__more" href="' . esc_url( $url ) . '">' . esc_html( $s['more_text'] ) . '<span class="lgae-sr-only"> ' . esc_html( $title ) . '</span><span aria-hidden="true"> →</span></a>';
		}
		$html .= '</div></article>';
		return $html;
	}

	/**
	 * Page links from the query.
	 *
	 * @param WP_Query $q Query.
	 * @param array    $s Settings.
	 * @return string
	 */
	private function pages( $q, $s ) {
		$total = (int) $q->max_num_pages;
		if ( 'none' === $s['pagination'] || $total < 2 ) {
			return '';
		}
		$current = max( 1, (int) get_query_var( 'paged' ), (int) $q->get( 'paged' ) );
		$prev    = '' !== (string) $s['prev_text'] ? (string) $s['prev_text'] : __( 'Newer', 'laghavi-addons-pro-for-elementor' );
		$next    = '' !== (string) $s['next_text'] ? (string) $s['next_text'] : __( 'Older', 'laghavi-addons-pro-for-elementor' );
		$base    = $this->designing() ? '#page-%#%' : str_replace( 999999999, '%#%', esc_url( get_pagenum_link( 999999999 ) ) );
		if ( 'prev_next' === $s['pagination'] ) {
			$links = '';
			if ( $current > 1 ) {
				$links .= '<a class="prev page-numbers" href="' . esc_url( str_replace( '%#%', (string) ( $current - 1 ), $base ) ) . '"><span aria-hidden="true">← </span>' . esc_html( $prev ) . '</a>';
			}
			if ( $current < $total ) {
				$links .= '<a class="next page-numbers" href="' . esc_url( str_replace( '%#%', (string) ( $current + 1 ), $base ) ) . '">' . esc_html( $next ) . '<span aria-hidden="true"> →</span></a>';
			}
		} else {
			$links = (string) paginate_links(
				array(
					'base'      => $base,
					'format'    => '',
					'current'   => $current,
					'total'     => $total,
					'mid_size'  => 1,
					'prev_text' => '<span aria-hidden="true">← </span>' . esc_html( $prev ),
					'next_text' => esc_html( $next ) . '<span aria-hidden="true"> →</span>',
				)
			);
		}
		if ( '' === $links ) {
			return '';
		}
		return '<nav class="lgaep-archive-posts__pages" aria-label="' . esc_attr__( 'Pages of posts', 'laghavi-addons-pro-for-elementor' ) . '">' . $links . '</nav>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		global $wp_query;
		$s      = $this->get_settings_for_display();
		$layout = in_array( $s['layout'], array( 'cards', 'grid', 'list' ), true ) ? $s['layout'] : 'cards';
		$main   = ( is_archive() || is_home() || is_search() ) && $wp_query instanceof WP_Query;
		$q      = $main ? $wp_query : new WP_Query(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => max( 1, min( 24, (int) $s['outside_count'] ) ),
				'post_status'         => 'publish',
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		$items = '';
		if ( $q->have_posts() ) {
			while ( $q->have_posts() ) {
				$q->the_post();
				$items .= $this->item( get_post(), $s );
			}
		}
		$pages = $main ? $this->pages( $q, $s ) : '';
		wp_reset_postdata();

		echo '<div class="lgaep-archive-posts lgaep-archive-posts--' . esc_attr( $layout ) . '">';
		if ( '' === $items ) {
			echo '<div class="lgaep-archive-posts__empty">';
			if ( '' !== (string) $s['empty_text'] ) {
				echo wp_kses_post( wpautop( esc_html( $s['empty_text'] ) ) );
			}
			if ( 'yes' === $s['empty_search'] ) {
				get_search_form();
			}
			echo '</div>';
		} else {
			echo '<div class="lgaep-archive-posts__grid">' . $items . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
			echo $pages; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
		echo '</div>';
	}
}
