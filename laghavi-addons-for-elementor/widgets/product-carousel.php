<?php
/**
 * Product Carousel: the product cards of the Product Grid in a light slider (scroll snap, arrows, dots, autoplay, swipe).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once LGAE_DIR . 'includes/woo/class-lgae-woo-widget.php';

use Elementor\Controls_Manager;

/**
 * Product carousel widget.
 */
class LGAE_Widget_Product_Carousel extends LGAE_Woo_Products_Widget {

	const LGAE_KEY = 'product-carousel';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-slider-push';
	}

	/**
	 * Styles: own file plus the shared card and star styles.
	 *
	 * @return array
	 */
	public function get_style_depends(): array {
		$out = parent::get_style_depends();
		foreach ( array( 'lgae-product-grid', 'lgae-product-rating' ) as $h ) {
			if ( wp_style_is( $h, 'registered' ) ) {
				array_splice( $out, 1, 0, array( $h ) );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Scripts: own slider plus the shared quick view.
	 *
	 * @return array
	 */
	public function get_script_depends(): array {
		$out = parent::get_script_depends();
		if ( wp_script_is( 'lgae-product-grid', 'registered' ) ) {
			array_unshift( $out, 'lgae-product-grid' );
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$w = '{{WRAPPER}}';
		$this->query_controls( 8 );

		$this->start_controls_section( 'section_slider', array( 'label' => __( 'Carousel', 'laghavi-addons-for-elementor' ) ) );
		$this->add_responsive_control(
			'per_view',
			array(
				'label'          => __( 'Products in view', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'step'           => 0.1,
				'default'        => 4,
				'tablet_default' => 2.5,
				'mobile_default' => 1.4,
				'description'    => __( 'Use a decimal (e.g. 1.4) to show part of the next product.', 'laghavi-addons-for-elementor' ),
				'selectors'      => array( $w => '--lgae-pc-n: {{VALUE}};' ),
			)
		);
		$this->slider(
			'gap',
			__( 'Space between products', 'laghavi-addons-for-elementor' ),
			array( $w => '--lgae-pc-gap: {{SIZE}}{{UNIT}};' ),
			80,
			array(
				'default' => array(
					'size' => 24,
					'unit' => 'px',
				),
			)
		);
		$this->add_control(
			'scroll_by',
			array(
				'label'   => __( 'Arrows move by', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'one',
				'options' => array(
					'one'  => __( 'One product', 'laghavi-addons-for-elementor' ),
					'page' => __( 'All products in view', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->sw( 'arrows', __( 'Arrows', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->add_control(
			'arrows_pos',
			array(
				'label'     => __( 'Arrow position', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'sides',
				'options'   => array(
					'sides' => __( 'On the sides', 'laghavi-addons-for-elementor' ),
					'top'   => __( 'Top right', 'laghavi-addons-for-elementor' ),
					'below' => __( 'Below, with the dots', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'arrows' => 'yes' ),
			)
		);
		$this->sw( 'dots', __( 'Dots', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'loop', __( 'Go back to the start at the end', 'laghavi-addons-for-elementor' ), 'yes' );
		$this->sw( 'autoplay', __( 'Autoplay', 'laghavi-addons-for-elementor' ), '', array( 'separator' => 'before' ) );
		$this->add_control(
			'delay',
			array(
				'label'     => __( 'Time per step (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1500,
				'step'      => 500,
				'default'   => 4000,
				'condition' => array( 'autoplay' => 'yes' ),
			)
		);
		$this->sw( 'pause_hover', __( 'Pause on hover', 'laghavi-addons-for-elementor' ), 'yes', array( 'condition' => array( 'autoplay' => 'yes' ) ) );
		$this->end_controls_section();

		$this->card_controls( false );
		$this->card_style_controls();

		$this->start_controls_section(
			'section_nav_style',
			array(
				'label' => __( 'Arrows and dots', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->slider( 'arrow_size', __( 'Arrow button size', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pc-arrow-size: {{SIZE}}{{UNIT}};' ), 80 );
		$this->colour( 'arrow_bg', __( 'Arrow background', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pc-arrow-bg: {{VALUE}};' ) );
		$this->colour( 'arrow_color', __( 'Arrow colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pc-arrow: {{VALUE}};' ) );
		$this->colour( 'arrow_hover_bg', __( 'Arrow background on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pc-arrow-hover-bg: {{VALUE}};' ) );
		$this->colour( 'arrow_hover', __( 'Arrow colour on hover', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pc-arrow-hover: {{VALUE}};' ) );
		$this->colour( 'dot_color', __( 'Dot colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pc-dot: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->colour( 'dot_active', __( 'Current dot colour', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pc-dot-active: {{VALUE}};' ) );
		$this->slider( 'nav_space', __( 'Space above the dots', 'laghavi-addons-for-elementor' ), array( $w => '--lgae-pc-nav-space: {{SIZE}}{{UNIT}};' ), 80 );
		$this->end_controls_section();
	}

	/**
	 * Arrow button.
	 *
	 * @param string $dir prev|next.
	 * @return string
	 */
	private static function arrow( $dir ) {
		$label = 'prev' === $dir ? __( 'Previous products', 'laghavi-addons-for-elementor' ) : __( 'Next products', 'laghavi-addons-for-elementor' );
		$path  = 'prev' === $dir ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7';
		return '<button type="button" class="lgae-product-carousel__arrow lgae-product-carousel__arrow--' . $dir . '" aria-label="' . esc_attr( $label ) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $path . '" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		$q = $this->query( $s, 1 );
		if ( ! $q->have_posts() ) {
			self::editor_note( __( 'No products match these settings.', 'laghavi-addons-for-elementor' ) );
			return;
		}
		$pos  = in_array( $s['arrows_pos'], array( 'sides', 'top', 'below' ), true ) ? $s['arrows_pos'] : 'sides';
		$opts = array(
			'autoplay' => ! empty( $s['autoplay'] ),
			'delay'    => max( 1500, absint( $s['delay'] ) ),
			'pause'    => ! empty( $s['pause_hover'] ),
			'loop'     => ! empty( $s['loop'] ),
			'page'     => 'page' === $s['scroll_by'],
			/* translators: %d: group number. */
			'dotLabel' => __( 'Go to group %d', 'laghavi-addons-for-elementor' ),
			'pause_t'  => __( 'Pause autoplay', 'laghavi-addons-for-elementor' ),
			'play_t'   => __( 'Start autoplay', 'laghavi-addons-for-elementor' ),
		);
		$cls  = 'lgae-product-carousel lgae-product-grid lgae-product-carousel--arrows-' . $pos . ' ' . self::card_classes( $s );
		echo '<div class="' . esc_attr( $cls ) . '" role="region" aria-roledescription="' . esc_attr__( 'carousel', 'laghavi-addons-for-elementor' ) . '" aria-label="' . esc_attr__( 'Products', 'laghavi-addons-for-elementor' ) . '" data-options="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		if ( ! empty( $s['arrows'] ) && 'top' === $pos ) {
			echo '<div class="lgae-product-carousel__top">' . self::arrow( 'prev' ) . self::arrow( 'next' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in arrow().
		}
		echo '<div class="lgae-product-carousel__viewport">';
		echo '<ul class="lgae-product-carousel__track" tabindex="0" aria-label="' . esc_attr__( 'Products – scroll sideways for more', 'laghavi-addons-for-elementor' ) . '">';
		foreach ( $q->posts as $post ) {
			$p = wc_get_product( $post );
			if ( $p ) {
				echo '<li class="lgae-product-carousel__slide lgae-product-grid__item">' . self::card( $p, $s ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in card().
			}
		}
		echo '</ul>';
		if ( ! empty( $s['arrows'] ) && 'sides' === $pos ) {
			echo self::arrow( 'prev' ) . self::arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in arrow().
		}
		echo '</div>';
		$below = ! empty( $s['arrows'] ) && 'below' === $pos;
		if ( ! empty( $s['dots'] ) || $below || ! empty( $s['autoplay'] ) ) {
			echo '<div class="lgae-product-carousel__nav">';
			if ( $below ) {
				echo self::arrow( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in arrow().
			}
			if ( ! empty( $s['dots'] ) ) {
				echo '<div class="lgae-product-carousel__dots"></div>';
			}
			if ( $below ) {
				echo self::arrow( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in arrow().
			}
			if ( ! empty( $s['autoplay'] ) ) {
				echo '<button type="button" class="lgae-product-carousel__play" aria-pressed="false" hidden></button>';
			}
			echo '</div>';
		}
		echo self::quick_view_dialog( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in quick_view_dialog().
		echo '</div>';
	}
}
