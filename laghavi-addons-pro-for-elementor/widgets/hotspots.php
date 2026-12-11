<?php
/**
 * Image Hotspots: points on an image (icon, number or dot, with an optional pulse) that open a tooltip or a small card
 * on hover or click. Every point is a real button, so it works with the keyboard; Escape closes.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Image Hotspots widget.
 */
class LGAEP_Widget_Hotspots extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'hotspots';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image-hotspot';
	}

	/**
	 * Sample points.
	 *
	 * @return array
	 */
	private static function sample() {
		$rows = array(
			array( 47, 44, __( 'Soft cushions', 'laghavi-addons-pro-for-elementor' ), __( 'Removable covers in washable cotton.', 'laghavi-addons-pro-for-elementor' ), '$39' ),
			array( 50, 66, __( 'Deep seat', 'laghavi-addons-pro-for-elementor' ), __( 'High-density foam that keeps its shape for years.', 'laghavi-addons-pro-for-elementor' ), '$899' ),
			array( 74, 32, __( 'Floor lamp', 'laghavi-addons-pro-for-elementor' ), __( 'Warm light with a dimmer switch.', 'laghavi-addons-pro-for-elementor' ), '$129' ),
			array( 84, 76, __( 'Plant pot', 'laghavi-addons-pro-for-elementor' ), __( 'Hand-glazed ceramic pot.', 'laghavi-addons-pro-for-elementor' ), '$24' ),
		);
		$out  = array();
		foreach ( $rows as $r ) {
			$out[] = array(
				'x'     => array(
					'unit' => '%',
					'size' => $r[0],
				),
				'y'     => array(
					'unit' => '%',
					'size' => $r[1],
				),
				'title' => $r[2],
				'text'  => $r[3],
				'price' => $r[4],
			);
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_image', array( 'label' => __( 'Image', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => LGAEP_URL . 'assets/img/creative-b-product.svg' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'alt',
			array(
				'label'       => __( 'Image description (alt text)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'A purple armchair with cushions next to a lamp and a plant', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Image file size', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'large',
				'options' => array(
					'medium_large' => __( 'Medium large', 'laghavi-addons-pro-for-elementor' ),
					'large'        => __( 'Large', 'laghavi-addons-pro-for-elementor' ),
					'full'         => __( 'Full', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_points', array( 'label' => __( 'Points', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Point', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$r->add_control(
			'text',
			array(
				'label' => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXTAREA,
				'rows'  => 3,
			)
		);
		$r->add_control(
			'price',
			array(
				'label' => __( 'Price or small label', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$r->add_control(
			'card_image',
			array(
				'label'       => __( 'Image in the card', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Shown when the popup design is "Card".', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label' => __( 'Link', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::URL,
			)
		);
		$r->add_control(
			'link_text',
			array(
				'label'   => __( 'Link text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'View details', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'x',
			array(
				'label'      => __( 'Across (from left)', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 0.5,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 50,
				),
			)
		);
		$r->add_control(
			'y',
			array(
				'label'      => __( 'Down (from top)', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 0.5,
					),
				),
				'default'    => array(
					'unit' => '%',
					'size' => 50,
				),
			)
		);
		$r->add_control(
			'position',
			array(
				'label'   => __( 'Popup side', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'   => __( 'Best fit', 'laghavi-addons-pro-for-elementor' ),
					'top'    => __( 'Above', 'laghavi-addons-pro-for-elementor' ),
					'bottom' => __( 'Below', 'laghavi-addons-pro-for-elementor' ),
					'left'   => __( 'Left', 'laghavi-addons-pro-for-elementor' ),
					'right'  => __( 'Right', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'       => __( 'Own icon', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Used when the marker is "Icon".', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'points',
			array(
				'label'       => __( 'Points', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => self::sample(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_behaviour', array( 'label' => __( 'Markers and popups', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'marker',
			array(
				'label'   => __( 'Marker', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'plus',
				'options' => array(
					'plus'   => __( 'Plus sign', 'laghavi-addons-pro-for-elementor' ),
					'number' => __( 'Number', 'laghavi-addons-pro-for-elementor' ),
					'dot'    => __( 'Dot', 'laghavi-addons-pro-for-elementor' ),
					'icon'   => __( 'Icon', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'pulse',
			array(
				'label'        => __( 'Pulse', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'   => __( 'Open on', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'hover',
				'options' => array(
					'hover' => __( 'Hover (and click on touch screens)', 'laghavi-addons-pro-for-elementor' ),
					'click' => __( 'Click', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'popup',
			array(
				'label'   => __( 'Popup design', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'card',
				'options' => array(
					'tooltip' => __( 'Small tooltip', 'laghavi-addons-pro-for-elementor' ),
					'card'    => __( 'Card', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'open_first',
			array(
				'label'        => __( 'Open the first point on load', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'list',
			array(
				'label'        => __( 'Also list the points below the image', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'mobile',
				'options'      => array(
					'none'   => __( 'No', 'laghavi-addons-pro-for-elementor' ),
					'mobile' => __( 'On phones only', 'laghavi-addons-pro-for-elementor' ),
					'always' => __( 'Always', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		/* Style */
		$this->lgaep_style_section( 'section_marker_style', __( 'Markers', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_px( 'marker_size', __( 'Size', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots', '--lgaep-hs-size', 34, 80, true );
		$this->lgaep_color( 'marker_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots', '--lgaep-hs-bg', '#FFFFFF' );
		$this->lgaep_color( 'marker_fg', __( 'Icon / number colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots', '--lgaep-hs-fg', '#E2156B' );
		$this->lgaep_color( 'marker_active', __( 'Open marker background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots', '--lgaep-hs-active', '#E2156B' );
		$this->lgaep_color( 'pulse_color', __( 'Pulse colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots', '--lgaep-hs-pulse', 'rgba(255,255,255,0.8)', array( 'condition' => array( 'pulse' => 'yes' ) ) );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_popup_style', __( 'Popup', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_px( 'popup_width', __( 'Width', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots', '--lgaep-hs-pop-w', 260, 480 );
		$this->lgaep_color( 'popup_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots', '--lgaep-hs-pop-bg', '#FFFFFF' );
		$this->lgaep_color( 'popup_fg', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots', '--lgaep-hs-pop-fg', '#1B1449' );
		$this->lgaep_type( 'popup_title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots__pop-title' );
		$this->lgaep_type( 'popup_text_type', __( 'Text font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-hotspots__pop-text' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'popup_shadow',
				'selector' => '{{WRAPPER}} .lgaep-hotspots__pop',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Marker inner markup.
	 *
	 * @param string $type Marker type.
	 * @param int    $n    Number (1-based).
	 * @param array  $p    Point.
	 * @return string
	 */
	private static function marker_html( $type, $n, $p ) {
		if ( 'number' === $type ) {
			return '<span class="lgaep-hotspots__num" aria-hidden="true">' . (int) $n . '</span>';
		}
		if ( 'icon' === $type ) {
			$icon = self::lgaep_icon( isset( $p['icon'] ) ? $p['icon'] : array(), 'lgaep-hotspots__icon' );
			if ( '' !== $icon ) {
				return $icon;
			}
		}
		if ( 'dot' === $type ) {
			return '<span class="lgaep-hotspots__dot" aria-hidden="true"></span>';
		}
		return '<svg class="lgaep-hotspots__plus" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" fill="none"/></svg>';
	}

	/**
	 * Popup body.
	 *
	 * @param array $p    Point.
	 * @param bool  $card Card design.
	 * @param int   $i    Index.
	 * @return string
	 */
	private function pop_body( $p, $card, $i ) {
		$html = '';
		if ( $card && ! empty( $p['card_image']['url'] ) ) {
			$id  = isset( $p['card_image']['id'] ) ? (int) $p['card_image']['id'] : 0;
			$img = $id ? wp_get_attachment_image(
				$id,
				'medium',
				false,
				array(
					'class'   => 'lgaep-hotspots__pop-img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			) : '';
			$html .= $img ? $img : '<img class="lgaep-hotspots__pop-img" src="' . esc_url( $p['card_image']['url'] ) . '" alt="" loading="lazy" />';
		}
		$html .= '<span class="lgaep-hotspots__pop-head"><span class="lgaep-hotspots__pop-title">' . esc_html( self::lgaep_val( $p, 'title' ) ) . '</span>';
		if ( '' !== self::lgaep_val( $p, 'price' ) ) {
			$html .= '<span class="lgaep-hotspots__pop-price">' . esc_html( self::lgaep_val( $p, 'price' ) ) . '</span>';
		}
		$html .= '</span>';
		if ( '' !== self::lgaep_val( $p, 'text' ) ) {
			$html .= '<span class="lgaep-hotspots__pop-text">' . esc_html( self::lgaep_val( $p, 'text' ) ) . '</span>';
		}
		if ( ! empty( $p['link']['url'] ) && '' !== self::lgaep_val( $p, 'link_text' ) ) {
			$lk = 'hs_link_' . $i;
			$this->add_link_attributes( $lk, $p['link'] );
			$this->add_render_attribute( $lk, 'class', 'lgaep-hotspots__pop-link' );
			$html .= '<a ' . $this->get_render_attribute_string( $lk ) . '>' . esc_html( self::lgaep_val( $p, 'link_text' ) ) . '</a>';
		}
		return $html;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$points = isset( $s['points'] ) && is_array( $s['points'] ) ? $s['points'] : array();
		$marker = self::lgaep_pick( $s, 'marker', array( 'plus', 'number', 'dot', 'icon' ), 'plus' );
		$popup  = self::lgaep_pick( $s, 'popup', array( 'tooltip', 'card' ), 'card' );
		$trig   = self::lgaep_pick( $s, 'trigger', array( 'hover', 'click' ), 'hover' );
		$list   = self::lgaep_pick( $s, 'list', array( 'none', 'mobile', 'always' ), 'mobile' );
		$size   = self::lgaep_pick( $s, 'image_size', array( 'medium_large', 'large', 'full' ), 'large' );
		$uid    = 'lgaep-hs-' . $this->get_id();
		$alt    = self::lgaep_val( $s, 'alt' );

		$id  = isset( $s['image']['id'] ) ? (int) $s['image']['id'] : 0;
		$img = $id ? wp_get_attachment_image(
			$id,
			$size,
			false,
			array(
				'class' => 'lgaep-hotspots__img',
				'alt'   => $alt,
			)
		) : '';
		if ( ! $img ) {
			$url = ! empty( $s['image']['url'] ) ? $s['image']['url'] : LGAEP_URL . 'assets/img/creative-b-product.svg';
			$img = '<img class="lgaep-hotspots__img" src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" />';
		}
		$cls  = 'lgaep-hotspots lgaep-hotspots--' . $marker . ' lgaep-hotspots--' . $popup . ' lgaep-hotspots--' . $trig . ' lgaep-hotspots--list-' . $list . ( 'yes' === self::lgaep_val( $s, 'pulse' ) ? ' lgaep-hotspots--pulse' : '' );
		$data = array(
			'trigger' => $trig,
			'first'   => 'yes' === self::lgaep_val( $s, 'open_first' ),
		);
		echo '<div class="' . esc_attr( $cls ) . '" data-lgaep="' . esc_attr( wp_json_encode( $data ) ) . '">';
		echo '<div class="lgaep-hotspots__stage">';
		echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts / core function.
		foreach ( $points as $i => $p ) {
			$pos   = self::lgaep_pick( $p, 'position', array( 'auto', 'top', 'bottom', 'left', 'right' ), 'auto' );
			$pid   = $uid . '-' . $i;
			$title = self::lgaep_val( $p, 'title' );
			$x     = isset( $p['x']['size'] ) && '' !== $p['x']['size'] ? (float) $p['x']['size'] : 50;
			$y     = isset( $p['y']['size'] ) && '' !== $p['y']['size'] ? (float) $p['y']['size'] : 50;
			echo '<div class="lgaep-hotspots__point elementor-repeater-item-' . esc_attr( $p['_id'] ) . '" data-pos="' . esc_attr( $pos ) . '" data-x="' . esc_attr( (string) $x ) . '" data-y="' . esc_attr( (string) $y ) . '" style="left:' . esc_attr( (string) $x ) . '%;top:' . esc_attr( (string) $y ) . '%">';
			/* translators: %s: point title. */
			$label = '' !== $title ? $title : sprintf( __( 'Point %d', 'laghavi-addons-pro-for-elementor' ), $i + 1 );
			echo '<button type="button" class="lgaep-hotspots__marker" aria-expanded="false" aria-controls="' . esc_attr( $pid ) . '"><span class="lgae-sr-only">' . esc_html( $label ) . '</span>' . self::marker_html( $marker, $i + 1, $p ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in marker_html().
			echo '<div class="lgaep-hotspots__pop" id="' . esc_attr( $pid ) . '" role="region" aria-label="' . esc_attr( $label ) . '" hidden>';
			echo $this->pop_body( $p, 'card' === $popup, $i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pop_body().
			echo '</div></div>';
		}
		echo '</div>';
		if ( 'none' !== $list && $points ) {
			echo '<ol class="lgaep-hotspots__list">';
			foreach ( $points as $i => $p ) {
				echo '<li><span class="lgaep-hotspots__list-num" aria-hidden="true">' . (int) ( $i + 1 ) . '</span><span><strong>' . esc_html( self::lgaep_val( $p, 'title' ) ) . '</strong>';
				if ( '' !== self::lgaep_val( $p, 'price' ) ) {
					echo ' <span class="lgaep-hotspots__list-price">' . esc_html( self::lgaep_val( $p, 'price' ) ) . '</span>';
				}
				if ( '' !== self::lgaep_val( $p, 'text' ) ) {
					echo '<br />' . esc_html( self::lgaep_val( $p, 'text' ) );
				}
				echo '</span></li>';
			}
			echo '</ol>';
		}
		echo '</div>';
	}
}
