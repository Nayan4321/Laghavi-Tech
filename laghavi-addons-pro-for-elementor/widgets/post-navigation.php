<?php
/**
 * Post Navigation: links to the previous and next post, with labels, titles, arrows and thumbnails.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once LGAEP_DIR . 'includes/modules/theme-builder/class-lgaep-theme-widget.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;

/**
 * Post Navigation widget.
 */
class LGAEP_Widget_Post_Navigation extends LGAEP_Theme_Widget {

	const LGAE_KEY = 'post-navigation';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-post-navigation';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_nav', array( 'label' => __( 'Navigation', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'design',
			array(
				'label'   => __( 'Design', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cards',
				'options' => array(
					'cards' => __( 'Cards with thumbnails', 'laghavi-addons-pro-for-elementor' ),
					'plain' => __( 'Plain links with a divider', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'show_thumb',
			array(
				'label'        => __( 'Thumbnails', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_label',
			array(
				'label'        => __( 'Labels', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'prev_label',
			array(
				'label'     => __( 'Previous label', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Previous', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_label' => 'yes' ),
			)
		);
		$this->add_control(
			'next_label',
			array(
				'label'     => __( 'Next label', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Next', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'show_label' => 'yes' ),
			)
		);
		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Post titles', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'show_arrow',
			array(
				'label'        => __( 'Arrows', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'same_term',
			array(
				'label'        => __( 'Stay in the same category', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'taxonomy',
			array(
				'label'     => __( 'Taxonomy', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'category',
				'options'   => class_exists( 'LGAEP_TB_Conditions' ) ? LGAEP_TB_Conditions::taxonomies() : array( 'category' => __( 'Category', 'laghavi-addons-pro-for-elementor' ) ),
				'condition' => array( 'same_term' => 'yes' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Navigation', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Card background', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-nav' => '--lgaep-pn-bg: {{VALUE}};' ),
				'condition' => array( 'design' => 'cards' ),
			)
		);
		$this->add_control(
			'bg_hover',
			array(
				'label'     => __( 'Card background on hover', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-nav' => '--lgaep-pn-bg-hover: {{VALUE}};' ),
				'condition' => array( 'design' => 'cards' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'card_border',
				'selector'  => '{{WRAPPER}} .lgaep-post-nav__link',
				'condition' => array( 'design' => 'cards' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner radius', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .lgaep-post-nav' => '--lgaep-pn-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'thumb_size',
			array(
				'label'      => __( 'Thumbnail size', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 32,
						'max' => 160,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgaep-post-nav' => '--lgaep-pn-thumb: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'show_thumb' => 'yes' ),
			)
		);
		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Label colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-nav' => '--lgaep-pn-label: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typo',
				'label'    => __( 'Label typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-post-nav__label',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-nav' => '--lgaep-pn-title: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'label'    => __( 'Title typography', 'laghavi-addons-pro-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgaep-post-nav__title',
			)
		);
		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Arrow colour', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgaep-post-nav' => '--lgaep-pn-arrow: {{VALUE}};' ),
				'condition' => array( 'show_arrow' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Arrow icon.
	 *
	 * @param string $dir prev|next.
	 * @return string
	 */
	private static function arrow( $dir ) {
		$d = 'prev' === $dir ? 'M15 18l-6-6 6-6' : 'M9 6l6 6-6 6';
		return '<span class="lgaep-post-nav__arrow" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="' . $d . '"/></svg></span>';
	}

	/**
	 * One side of the navigation.
	 *
	 * @param WP_Post|null $p   Adjacent post.
	 * @param string       $dir prev|next.
	 * @param array        $s   Settings.
	 * @return string
	 */
	private function side( $p, $dir, $s ) {
		if ( ! $p ) {
			return '<div class="lgaep-post-nav__side lgaep-post-nav__side--' . $dir . ' lgaep-post-nav__side--empty"></div>';
		}
		$label = 'yes' === $s['show_label'] ? (string) ( 'prev' === $dir ? $s['prev_label'] : $s['next_label'] ) : '';
		$thumb = '';
		if ( 'yes' === $s['show_thumb'] && 'cards' === $s['design'] && has_post_thumbnail( $p ) ) {
			$thumb = '<span class="lgaep-post-nav__thumb">' . get_the_post_thumbnail(
				$p,
				'thumbnail',
				array(
					'alt'     => '',
					'loading' => 'lazy',
				)
			) . '</span>';
		}
		$text = '<span class="lgaep-post-nav__text">';
		if ( '' !== $label ) {
			$text .= '<span class="lgaep-post-nav__label">' . esc_html( $label ) . '</span>';
		}
		if ( 'yes' === $s['show_title'] ) {
			$text .= '<span class="lgaep-post-nav__title">' . esc_html( get_the_title( $p ) ) . '</span>';
		}
		$text .= '</span>';
		$arrow = 'yes' === $s['show_arrow'] ? self::arrow( $dir ) : '';
		$inner = 'prev' === $dir ? $arrow . $thumb . $text : $text . $thumb . $arrow;
		$aria  = 'yes' === $s['show_title'] ? '' : ' aria-label="' . esc_attr( ( '' !== $label ? $label . ': ' : '' ) . get_the_title( $p ) ) . '"';
		return '<div class="lgaep-post-nav__side lgaep-post-nav__side--' . $dir . '"><a class="lgaep-post-nav__link" href="' . esc_url( get_permalink( $p ) ) . '" rel="' . ( 'prev' === $dir ? 'prev' : 'next' ) . '"' . $aria . '>' . $inner . '</a></div>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$post = $this->post();
		if ( ! $post ) {
			return;
		}
		$tax  = 'yes' === $s['same_term'] && taxonomy_exists( (string) $s['taxonomy'] ) ? (string) $s['taxonomy'] : 'category';
		$same = 'yes' === $s['same_term'];
		$adj  = $this->with_post(
			$post,
			function () use ( $same, $tax ) {
				return array(
					get_adjacent_post( $same, '', true, $tax ),
					get_adjacent_post( $same, '', false, $tax ),
				);
			}
		);
		$prev = $adj[0] instanceof WP_Post ? $adj[0] : null;
		$next = $adj[1] instanceof WP_Post ? $adj[1] : null;
		if ( ! $prev && ! $next ) {
			if ( $this->designing() ) {
				echo '<p class="lgaep-post-nav__none">' . esc_html__( 'Links to the previous and next posts show here (this post has no neighbours yet).', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			}
			return;
		}
		$design = 'plain' === $s['design'] ? 'plain' : 'cards';
		echo '<nav class="lgaep-post-nav lgaep-post-nav--' . esc_attr( $design ) . '" aria-label="' . esc_attr__( 'More posts', 'laghavi-addons-pro-for-elementor' ) . '">';
		echo $this->side( $prev, 'prev', $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		echo $this->side( $next, 'next', $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		echo '</nav>';
	}
}
