<?php
/**
 * Post Ticker: latest posts or your own lines in a bar with a label, scrolling, fading or sliding.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/extensions/posts-requests.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

/**
 * Post Ticker widget.
 */
class LGAE_Widget_Post_Ticker extends LGAE_Widget {

	const LGAE_KEY = 'post-ticker';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-posts-ticker';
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
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Items', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Show', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'posts',
				'options' => array(
					'posts'  => __( 'Latest posts', 'laghavi-addons-for-elementor' ),
					'custom' => __( 'My own lines', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'post_type',
			array(
				'label'     => __( 'Post type', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'post',
				'options'   => LGAE_Posts_Requests::post_types(),
				'condition' => array( 'source' => 'posts' ),
			)
		);
		$this->add_control(
			'q_categories',
			array(
				'label'       => __( 'Categories', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => LGAE_Posts_Requests::term_options( 'category' ),
				'condition'   => array(
					'source'    => 'posts',
					'post_type' => 'post',
				),
			)
		);
		$this->add_control(
			'per_page',
			array(
				'label'     => __( 'Number of posts', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 30,
				'default'   => 6,
				'condition' => array( 'source' => 'posts' ),
			)
		);
		$this->add_control(
			'q_orderby',
			array(
				'label'     => __( 'Order by', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'date',
				'options'   => array(
					'date'          => __( 'Newest first', 'laghavi-addons-for-elementor' ),
					'modified'      => __( 'Last updated', 'laghavi-addons-for-elementor' ),
					'comment_count' => __( 'Most comments', 'laghavi-addons-for-elementor' ),
					'rand'          => __( 'Random', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'source' => 'posts' ),
			)
		);
		$this->add_control(
			'show_date',
			array(
				'label'        => __( 'Show the date', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'source' => 'posts' ),
			)
		);

		$r = new Repeater();
		$r->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Your news line', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Lines', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array( 'text' => __( 'Free delivery on all orders this week', 'laghavi-addons-for-elementor' ) ),
					array( 'text' => __( 'Our new studio is now open', 'laghavi-addons-for-elementor' ) ),
					array( 'text' => __( 'Join our free workshop on Friday', 'laghavi-addons-for-elementor' ) ),
				),
				'title_field' => '{{{ text }}}',
				'condition'   => array( 'source' => 'custom' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_ticker', array( 'label' => __( 'Ticker', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'label',
			array(
				'label'   => __( 'Label', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Breaking', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'label_dot',
			array(
				'label'        => __( 'Blinking dot in the label', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Movement', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'scroll',
				'options' => array(
					'scroll' => __( 'Scroll sideways', 'laghavi-addons-for-elementor' ),
					'slide'  => __( 'Slide up, one at a time', 'laghavi-addons-for-elementor' ),
					'fade'   => __( 'Fade, one at a time', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'speed',
			array(
				'label'      => __( 'Scroll speed (pixels per second)', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 10,
						'max' => 300,
					),
				),
				'default'    => array(
					'size' => 60,
					'unit' => 'px',
				),
				'condition'  => array( 'effect' => 'scroll' ),
			)
		);
		$this->add_control(
			'interval',
			array(
				'label'     => __( 'Time per line (seconds)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 30,
				'step'      => 0.5,
				'default'   => 4,
				'condition' => array( 'effect!' => 'scroll' ),
			)
		);
		$this->add_control(
			'pause_hover',
			array(
				'label'        => __( 'Pause on hover', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'arrows',
			array(
				'label'        => __( 'Arrows and pause button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'new_tab',
			array(
				'label'        => __( 'Open links in a new tab', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'source' => 'posts' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_bar_style',
			array(
				'label' => __( 'Bar', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'bar_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-bar-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bar_border',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-bar-border: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'bar_height',
			array(
				'label'      => __( 'Height', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 32,
						'max' => 90,
					),
				),
				'default'    => array(
					'size' => 50,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-h: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'bar_radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 8,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-text: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'hover_color',
			array(
				'label'     => __( 'Text colour on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-hover: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_type',
				'label'    => __( 'Text font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-ticker__item',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_label_style',
			array(
				'label' => __( 'Label and arrows', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'label_bg',
			array(
				'label'     => __( 'Label background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-label-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Label text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-label-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'label_arrow',
			array(
				'label'        => __( 'Pointed label', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_type',
				'label'    => __( 'Label font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-post-ticker__label',
			)
		);
		$this->add_control(
			'nav_color',
			array(
				'label'     => __( 'Arrow colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#6b7280',
				'selectors' => array( '{{WRAPPER}} .lgae-post-ticker' => '--lgae-nav: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Lines to show.
	 *
	 * @param array $s Settings.
	 * @return array of [ text, url, date, iso, attrs ].
	 */
	private function lines( $s ) {
		$out = array();
		if ( 'custom' === $s['source'] ) {
			foreach ( (array) $s['items'] as $i => $it ) {
				if ( '' === trim( (string) $it['text'] ) ) {
					continue;
				}
				$key = '';
				if ( ! empty( $it['link']['url'] ) ) {
					$key = 'line_' . $i;
					$this->add_link_attributes( $key, $it['link'] );
				}
				$out[] = array( $it['text'], $key, '', '' );
			}
			return $out;
		}
		$args                  = LGAE_Posts_Requests::query_args(
			array(
				'post_type'    => $s['post_type'],
				'q_categories' => $s['q_categories'],
				'per_page'     => min( 30, max( 1, absint( $s['per_page'] ) ) ),
				'q_orderby'    => $s['q_orderby'],
			)
		);
		$args['no_found_rows'] = true;
		$q                     = new WP_Query( $args );
		foreach ( $q->posts as $p ) {
			$out[] = array( get_the_title( $p ), get_permalink( $p ), 'yes' === $s['show_date'] ? get_the_date( '', $p ) : '', get_the_date( 'c', $p ) );
		}
		return $out;
	}

	/**
	 * Small arrow icons.
	 *
	 * @param string $name prev|next|pause|play.
	 * @return string
	 */
	private static function icon( $name ) {
		$p = array(
			'prev'  => 'M15.4 6.6 14 5.2 7.2 12l6.8 6.8 1.4-1.4L10 12z',
			'next'  => 'M8.6 17.4 10 18.8l6.8-6.8L10 5.2 8.6 6.6 14 12z',
			'pause' => 'M7 5h4v14H7zm6 0h4v14h-4z',
			'play'  => 'M8 5v14l11-7z',
		);
		return '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . esc_attr( $p[ $name ] ) . '"/></svg>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$lines  = $this->lines( $s );
		$effect = in_array( $s['effect'], array( 'scroll', 'slide', 'fade' ), true ) ? $s['effect'] : 'scroll';
		if ( ! $lines ) {
			return;
		}
		$data   = array(
			'effect'   => $effect,
			'speed'    => isset( $s['speed']['size'] ) ? max( 10, (int) $s['speed']['size'] ) : 60,
			'interval' => max( 1000, (int) ( (float) $s['interval'] * 1000 ) ),
			'hover'    => 'yes' === $s['pause_hover'],
		);
		$target = 'posts' === $s['source'] && 'yes' === $s['new_tab'] ? ' target="_blank" rel="noopener"' : '';
		$cls    = 'lgae-post-ticker lgae-post-ticker--' . $effect . ( 'yes' === $s['label_arrow'] ? ' lgae-post-ticker--pointed' : '' );
		$label  = (string) $s['label'];

		echo '<div class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $data ) ) . '" role="region" aria-label="' . esc_attr( '' !== $label ? $label : __( 'News ticker', 'laghavi-addons-for-elementor' ) ) . '">';
		if ( '' !== $label ) {
			echo '<div class="lgae-post-ticker__label">';
			if ( 'yes' === $s['label_dot'] ) {
				echo '<span class="lgae-post-ticker__dot" aria-hidden="true"></span>';
			}
			echo esc_html( $label ) . '</div>';
		}
		echo '<div class="lgae-post-ticker__window"><ul class="lgae-post-ticker__track">';
		foreach ( $lines as $i => $l ) {
			echo '<li class="lgae-post-ticker__item' . ( 0 === $i ? ' is-active' : '' ) . '">';
			if ( 'custom' === $s['source'] ) {
				if ( $l[1] ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
					echo '<a ' . $this->get_render_attribute_string( $l[1] ) . '>' . esc_html( $l[0] ) . '</a>';
				} else {
					echo '<span>' . esc_html( $l[0] ) . '</span>';
				}
			} else {
				echo '<a href="' . esc_url( $l[1] ) . '"' . $target . '>' . esc_html( $l[0] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $target is a fixed string.
				if ( '' !== $l[2] ) {
					echo ' <time class="lgae-post-ticker__date" datetime="' . esc_attr( $l[3] ) . '">' . esc_html( $l[2] ) . '</time>';
				}
			}
			echo '</li>';
		}
		echo '</ul></div>';
		if ( 'yes' === $s['arrows'] ) {
			echo '<div class="lgae-post-ticker__nav">';
			echo '<button type="button" class="lgae-post-ticker__btn" data-go="prev" aria-label="' . esc_attr__( 'Previous', 'laghavi-addons-for-elementor' ) . '">' . self::icon( 'prev' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '<button type="button" class="lgae-post-ticker__btn" data-go="pause" aria-pressed="false" aria-label="' . esc_attr__( 'Pause', 'laghavi-addons-for-elementor' ) . '">' . self::icon( 'pause' ) . self::icon( 'play' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '<button type="button" class="lgae-post-ticker__btn" data-go="next" aria-label="' . esc_attr__( 'Next', 'laghavi-addons-for-elementor' ) . '">' . self::icon( 'next' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
			echo '</div>';
		}
		echo '</div>';
	}
}
