<?php
/**
 * SVG Line Drawing: draws the lines of an icon, an uploaded SVG or the built-in drawing,
 * on scroll, when it comes into view, on load or on hover (stroke-dasharray, no library).
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;

/**
 * SVG Draw widget.
 */
class LGAE_Widget_Svg_Draw extends LGAE_Widget {

	const LGAE_KEY = 'svg-draw';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-integration';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_svg', array( 'label' => __( 'Drawing', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'What to draw', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'sample',
				'options' => array(
					'sample' => __( 'Sample drawing (mountains)', 'laghavi-addons-for-elementor' ),
					'icon'   => __( 'An icon', 'laghavi-addons-for-elementor' ),
					'file'   => __( 'An SVG file', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'far fa-paper-plane',
					'library' => 'fa-regular',
				),
				'condition' => array( 'source' => 'icon' ),
			)
		);
		$this->add_control(
			'file',
			array(
				'label'       => __( 'SVG file', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'svg' ),
				'description' => __( 'Line drawings (shapes with outlines) look best.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'source' => 'file' ),
			)
		);
		$this->add_control(
			'trigger',
			array(
				'label'     => __( 'Draw', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'scroll',
				'separator' => 'before',
				'options'   => array(
					'scroll' => __( 'While scrolling the page', 'laghavi-addons-for-elementor' ),
					'view'   => __( 'When it scrolls into view', 'laghavi-addons-for-elementor' ),
					'load'   => __( 'When the page loads', 'laghavi-addons-for-elementor' ),
					'hover'  => __( 'On mouse hover', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'order',
			array(
				'label'   => __( 'Line order', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'together',
				'options' => array(
					'together' => __( 'All lines together', 'laghavi-addons-for-elementor' ),
					'sequence' => __( 'One line after another', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'     => __( 'Drawing time (seconds)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.2,
						'max'  => 15,
						'step' => 0.1,
					),
				),
				'default'   => array( 'size' => 2.5 ),
				'condition' => array( 'trigger!' => 'scroll' ),
			)
		);
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Repeat (draw and undraw)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'trigger' => array( 'view', 'load' ) ),
			)
		);
		$this->add_control(
			'scroll_start',
			array(
				'label'       => __( 'Start when the top is at (% of screen height)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'range'       => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'     => array( 'size' => 90 ),
				'description' => __( '100 = the bottom of the screen.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'trigger' => 'scroll' ),
			)
		);
		$this->add_control(
			'scroll_end',
			array(
				'label'     => __( 'Finish when the top is at (% of screen height)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'   => array( 'size' => 35 ),
				'condition' => array( 'trigger' => 'scroll' ),
			)
		);
		$this->add_control(
			'fill_after',
			array(
				'label'        => __( 'Fill in when drawn', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'label',
			array(
				'label'       => __( 'Description for screen readers', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Leave empty if it is only decoration', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Drawing', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'width',
			array(
				'label'      => __( 'Width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 20,
						'max' => 1200,
					),
				),
				'default'    => array(
					'size' => 320,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-svg-draw' => '--lgae-w: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'                => __( 'Alignment', 'laghavi-addons-for-elementor' ),
				'type'                 => Controls_Manager::CHOOSE,
				'default'              => 'center',
				'options'              => array(
					'left'   => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-center',
					),
					'right'  => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors_dictionary' => array(
					'left'   => 'margin-right: auto; margin-left: 0;',
					'center' => 'margin-left: auto; margin-right: auto;',
					'right'  => 'margin-left: auto; margin-right: 0;',
				),
				'selectors'            => array( '{{WRAPPER}} .lgae-svg-draw' => '{{VALUE}}' ),
			)
		);
		$this->add_control(
			'own_colors',
			array(
				'label'        => __( 'Keep the line colours of the SVG', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'condition'    => array( 'source' => 'file' ),
			)
		);
		$this->add_control(
			'stroke',
			array(
				'label'     => __( 'Line colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-svg-draw' => '--lgae-stroke: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'stroke_width',
			array(
				'label'      => __( 'Line thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min'  => 0.5,
						'max'  => 12,
						'step' => 0.5,
					),
				),
				'default'    => array(
					'size' => 3,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-svg-draw' => '--lgae-sw: {{SIZE}}px;' ),
			)
		);
		$this->add_control(
			'fill',
			array(
				'label'     => __( 'Fill colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#fbcfe8',
				'selectors' => array( '{{WRAPPER}} .lgae-svg-draw' => '--lgae-fill: {{VALUE}};' ),
				'condition' => array( 'fill_after' => 'yes' ),
			)
		);
		$this->add_control(
			'track',
			array(
				'label'       => __( 'Faint guide line colour', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::COLOR,
				'default'     => '',
				'description' => __( 'Optional: shows the full drawing faintly before it is drawn.', 'laghavi-addons-for-elementor' ),
				'selectors'   => array( '{{WRAPPER}} .lgae-svg-draw' => '--lgae-track: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Allowed SVG markup.
	 *
	 * @return array
	 */
	private static function allowed() {
		$common = array(
			'id'                => true,
			'class'             => true,
			'fill'              => true,
			'fill-rule'         => true,
			'clip-rule'         => true,
			'clip-path'         => true,
			'stroke'            => true,
			'stroke-width'      => true,
			'stroke-linecap'    => true,
			'stroke-linejoin'   => true,
			'stroke-miterlimit' => true,
			'opacity'           => true,
			'fill-opacity'      => true,
			'stroke-opacity'    => true,
			'transform'         => true,
		);
		$shape  = array(
			'd'      => true,
			'cx'     => true,
			'cy'     => true,
			'r'      => true,
			'rx'     => true,
			'ry'     => true,
			'x'      => true,
			'y'      => true,
			'x1'     => true,
			'y1'     => true,
			'x2'     => true,
			'y2'     => true,
			'width'  => true,
			'height' => true,
			'points' => true,
		);
		$out    = array(
			'svg'   => $common + array(
				'xmlns'               => true,
				'viewbox'             => true,
				'width'               => true,
				'height'              => true,
				'preserveaspectratio' => true,
				'aria-hidden'         => true,
				'role'                => true,
				'focusable'           => true,
				'version'             => true,
			),
			'g'     => $common,
			'title' => array(),
			'desc'  => array(),
			'defs'  => array(),
		);
		foreach ( array( 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon' ) as $tag ) {
			$out[ $tag ] = $common + $shape;
		}
		$out['clippath'] = array( 'id' => true );
		return $out;
	}

	/**
	 * The built-in line drawing.
	 *
	 * @return string
	 */
	private static function sample() {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 160" fill="none" stroke-linecap="round" stroke-linejoin="round">'
			. '<circle cx="176" cy="44" r="20"/>'
			. '<path d="M8 136 L72 52 L100 88 L128 58 L200 136"/>'
			. '<path d="M60 68 L72 52 L84 68 L78 64 L72 70 L66 64 Z"/>'
			. '<path d="M4 136 H236"/>'
			. '<path d="M36 34 q7 -7 14 0 q7 -7 14 0"/>'
			. '<path d="M92 22 q5 -5 10 0 q5 -5 10 0"/>'
			. '<path d="M24 150 H76 M120 150 H210"/>'
			. '</svg>';
	}

	/**
	 * SVG markup for the chosen source (sanitised).
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function svg( $s ) {
		$raw = '';
		if ( 'icon' === $s['source'] && ! empty( $s['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $s['icon'], array( 'aria-hidden' => 'true' ) );
			$raw = (string) ob_get_clean();
		} elseif ( 'file' === $s['source'] ) {
			$id   = isset( $s['file']['id'] ) ? (int) $s['file']['id'] : 0;
			$path = $id ? get_attached_file( $id ) : '';
			if ( $path && 'svg' === strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) && is_readable( $path ) && filesize( $path ) < 512000 ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file from the media library.
				$raw = (string) file_get_contents( $path );
			}
		} else {
			$raw = self::sample();
		}
		if ( false === stripos( $raw, '<svg' ) ) {
			return '';
		}
		$raw = preg_replace( '/<\?xml.*?\?>|<!DOCTYPE[^>]*>|<!--.*?-->/is', '', $raw );
		return wp_kses( $raw, self::allowed() );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s   = $this->get_settings_for_display();
		$svg = $this->svg( $s );
		if ( '' === $svg ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="lgae-svg-draw__empty">' . esc_html__( 'Choose an icon or an SVG file. Font icons need Elementor\'s "Inline Font Icons" setting.', 'laghavi-addons-for-elementor' ) . '</p>';
			}
			return;
		}
		$trigger = in_array( $s['trigger'], array( 'scroll', 'view', 'load', 'hover' ), true ) ? $s['trigger'] : 'scroll';
		$opts    = array(
			'trigger'  => $trigger,
			'sequence' => 'sequence' === $s['order'],
			'duration' => isset( $s['duration']['size'] ) ? max( 0.2, (float) $s['duration']['size'] ) : 2.5,
			'loop'     => 'yes' === $s['loop'],
			'start'    => isset( $s['scroll_start']['size'] ) ? (float) $s['scroll_start']['size'] : 90,
			'end'      => isset( $s['scroll_end']['size'] ) ? (float) $s['scroll_end']['size'] : 35,
			'fill'     => 'yes' === $s['fill_after'],
		);
		$cls     = 'lgae-svg-draw lgae-svg-draw--' . $trigger;
		if ( 'file' === $s['source'] && 'yes' === $s['own_colors'] ) {
			$cls .= ' lgae-svg-draw--own';
		}
		$label = trim( (string) $s['label'] );
		$a11y  = '' !== $label ? ' role="img" aria-label="' . esc_attr( $label ) . '"' : ' aria-hidden="true"';
		$tag   = 'div';
		$attr  = '';
		if ( ! empty( $s['link']['url'] ) ) {
			$this->add_link_attributes( 'link', $s['link'] );
			$tag  = 'a';
			$attr = ' ' . $this->get_render_attribute_string( 'link' );
			$a11y = '' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : '';
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attr is built by Elementor, $a11y from escaped parts.
		echo '<' . esc_html( $tag ) . ' class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '"' . $attr . $a11y . '>';
		echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitised with wp_kses() in svg().
		echo '</' . esc_html( $tag ) . '>';
	}
}
