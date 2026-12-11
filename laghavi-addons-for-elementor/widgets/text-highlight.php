<?php
/**
 * Highlighted Heading: a headline with one part marked by a hand-drawn SVG shape that draws itself on scroll.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Text highlight widget.
 */
class LGAE_Widget_Text_Highlight extends LGAE_Widget {

	const LGAE_KEY = 'text-highlight';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-t-letter';
	}

	/**
	 * Shapes offered.
	 *
	 * @return array
	 */
	private static function shapes() {
		return array(
			'underline' => __( 'Underline', 'laghavi-addons-for-elementor' ),
			'double'    => __( 'Double underline', 'laghavi-addons-for-elementor' ),
			'curly'     => __( 'Curly line', 'laghavi-addons-for-elementor' ),
			'zigzag'    => __( 'Zigzag', 'laghavi-addons-for-elementor' ),
			'circle'    => __( 'Circle', 'laghavi-addons-for-elementor' ),
			'strike'    => __( 'Strike through', 'laghavi-addons-for-elementor' ),
			'diagonal'  => __( 'Diagonal line', 'laghavi-addons-for-elementor' ),
			'cross'     => __( 'Cross out', 'laghavi-addons-for-elementor' ),
			'marker'    => __( 'Marker pen', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * SVG paths for a shape, drawn in a 500 x 150 box.
	 *
	 * @param string $shape Shape key.
	 * @return array Path data.
	 */
	private static function paths( $shape ) {
		switch ( $shape ) {
			case 'double':
				return array( 'M6 122 Q180 108 494 118', 'M30 142 Q260 128 470 138' );
			case 'curly':
				$d = 'M4 132';
				for ( $x = 4; $x < 490; $x += 61 ) {
					$d .= ' q15 -18 30 0 t30 0';
				}
				return array( $d );
			case 'zigzag':
				$d = 'M4 140';
				for ( $x = 4, $n = 0; $x < 478; $x += 22, $n++ ) {
					$d .= ( $n % 2 ) ? ' l22 12' : ' l22 -12';
				}
				return array( $d );
			case 'circle':
				return array( 'M330 14 C210 -2 52 14 18 66 C-8 110 120 146 262 142 C402 138 500 108 488 62 C478 22 386 4 238 10' );
			case 'strike':
				return array( 'M4 82 Q250 70 496 78' );
			case 'diagonal':
				return array( 'M10 140 Q250 80 490 12' );
			case 'cross':
				return array( 'M12 16 L488 136', 'M12 136 L488 16' );
			case 'marker':
				return array( 'M4 104 L496 100' );
			default:
				return array( 'M6 132 Q220 112 494 126' );
		}
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$this->start_controls_section( 'section_text', array( 'label' => __( 'Heading', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'before',
			array(
				'label'       => __( 'Text before', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Make your next launch', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'highlight',
			array(
				'label'       => __( 'Highlighted text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'stand out', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'after',
			array(
				'label'       => __( 'Text after', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'tag',
			array(
				'label'   => __( 'HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1'  => 'H1',
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
					'p'   => 'p',
				),
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-text-highlight' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_shape', array( 'label' => __( 'Shape', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Shape', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'curly',
				'options' => self::shapes(),
			)
		);
		$this->add_control(
			'animate',
			array(
				'label'        => __( 'Draw when scrolled into view', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'     => __( 'Drawing time (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 100,
				'max'       => 10000,
				'default'   => 1200,
				'condition' => array( 'animate' => 'yes' ),
			)
		);
		$this->add_control(
			'delay',
			array(
				'label'     => __( 'Delay before drawing (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 10000,
				'default'   => 200,
				'condition' => array( 'animate' => 'yes' ),
			)
		);
		$this->add_control(
			'repeat',
			array(
				'label'        => __( 'Draw again and again', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'animate' => 'yes' ),
			)
		);
		$this->add_control(
			'repeat_gap',
			array(
				'label'     => __( 'Pause between drawings (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 500,
				'max'       => 20000,
				'default'   => 3000,
				'condition' => array(
					'animate' => 'yes',
					'repeat'  => 'yes',
				),
			)
		);
		$this->add_control(
			'front',
			array(
				'label'        => __( 'Draw over the text', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => __( 'Off: the shape sits behind the words.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-text-highlight' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'text_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-text-highlight',
			)
		);
		$this->add_control(
			'mark_color',
			array(
				'label'     => __( 'Highlighted text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-text-highlight__mark' => 'color: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'mark_type',
				'label'    => __( 'Highlighted text font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-text-highlight__mark',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_shape_style',
			array(
				'label' => __( 'Shape', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'shape_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-text-highlight' => '--lgae-th-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'shape_color2',
			array(
				'label'       => __( 'Second colour (gradient)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Leave empty for one colour.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'stroke',
			array(
				'label'      => __( 'Line thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 1,
						'max' => 40,
					),
				),
				'default'    => array(
					'size' => 8,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-text-highlight' => '--lgae-th-stroke: {{SIZE}};' ),
			)
		);
		$this->add_control(
			'rounded',
			array(
				'label'        => __( 'Round line ends', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'selectors'    => array( '{{WRAPPER}} .lgae-text-highlight' => '--lgae-th-cap: round;' ),
			)
		);
		$this->add_control(
			'shape_opacity',
			array(
				'label'     => __( 'Opacity', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.1,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'selectors' => array( '{{WRAPPER}} .lgae-text-highlight__svg' => 'opacity: {{SIZE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$tag   = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['tag'] : 'h2';
		$shape = array_key_exists( $s['shape'], self::shapes() ) ? $s['shape'] : 'underline';
		$mark  = trim( (string) $s['highlight'] );
		$cls   = 'lgae-text-highlight lgae-text-highlight--' . $shape . ( 'yes' === $s['front'] ? ' lgae-text-highlight--front' : '' );
		$attrs = '';
		if ( 'yes' === $s['animate'] ) {
			$cls  .= ' lgae-text-highlight--animate';
			$opts  = array(
				'delay'  => max( 0, (int) $s['delay'] ),
				'repeat' => 'yes' === $s['repeat'] ? max( 500, (int) $s['repeat_gap'] ) : 0,
				'time'   => max( 100, (int) $s['duration'] ),
			);
			$attrs = ' data-lgae-opts="' . esc_attr( wp_json_encode( $opts ) ) . '" style="--lgae-th-time:' . esc_attr( $opts['time'] ) . 'ms"';
		}

		$svg = '';
		if ( '' !== $mark ) {
			$grad   = '';
			$stroke = 'var(--lgae-th-color)';
			$c2     = sanitize_hex_color( (string) $s['shape_color2'] );
			if ( $c2 ) {
				$gid    = 'lgae-th-' . $this->get_id();
				$grad   = '<defs><linearGradient id="' . esc_attr( $gid ) . '" x1="0" x2="1" y1="0" y2="0"><stop offset="0" style="stop-color:var(--lgae-th-color)"/><stop offset="1" stop-color="' . esc_attr( $c2 ) . '"/></linearGradient></defs>';
				$stroke = 'url(#' . $gid . ')';
			}
			$svg = '<svg class="lgae-text-highlight__svg" viewBox="0 0 500 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">' . $grad;
			foreach ( self::paths( $shape ) as $i => $d ) {
				$svg .= '<path d="' . esc_attr( $d ) . '" pathLength="1" style="stroke:' . esc_attr( $stroke ) . ';--lgae-th-i:' . (int) $i . '"/>';
			}
			$svg .= '</svg>';
		}

		echo '<' . esc_html( $tag ) . ' class="' . esc_attr( $cls ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is escaped above.
		$link = ! empty( $s['link']['url'] );
		if ( $link ) {
			$this->add_link_attributes( 'link', $s['link'] );
			echo '<a class="lgae-text-highlight__link" ' . $this->get_render_attribute_string( 'link' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes the attributes.
		}
		if ( '' !== trim( (string) $s['before'] ) ) {
			echo '<span class="lgae-text-highlight__plain">' . esc_html( $s['before'] ) . '</span> ';
		}
		if ( '' !== $mark ) {
			echo '<span class="lgae-text-highlight__mark"><span class="lgae-text-highlight__words">' . esc_html( $mark ) . '</span>' . $svg . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built from escaped parts.
		}
		if ( '' !== trim( (string) $s['after'] ) ) {
			echo ' <span class="lgae-text-highlight__plain">' . esc_html( $s['after'] ) . '</span>';
		}
		if ( $link ) {
			echo '</a>';
		}
		echo '</' . esc_html( $tag ) . '>';
	}
}
