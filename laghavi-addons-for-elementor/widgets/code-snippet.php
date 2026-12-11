<?php
/**
 * Code Snippet: a code block with a language label, copy button, line numbers,
 * light or dark theme and simple built-in colouring for common languages.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * Code Snippet widget.
 */
class LGAE_Widget_Code_Snippet extends LGAE_Widget {

	const LGAE_KEY = 'code-snippet';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-code';
	}

	/**
	 * Languages.
	 *
	 * @return array key => label
	 */
	private static function languages() {
		return array(
			'html'  => 'HTML',
			'css'   => 'CSS',
			'js'    => 'JavaScript',
			'php'   => 'PHP',
			'json'  => 'JSON',
			'bash'  => 'Shell',
			'plain' => __( 'Plain text', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_code', array( 'label' => __( 'Code', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'language',
			array(
				'label'   => __( 'Language', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'js',
				'options' => self::languages(),
			)
		);
		$this->add_control(
			'code',
			array(
				'label'   => __( 'Code', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::CODE,
				'rows'    => 14,
				'default' => implode(
					"\n",
					array(
						'// Say hello to every visitor',
						"const greet = ( name = 'friend' ) => {",
						"\tconst hour = new Date().getHours();",
						"\tconst part = hour < 12 ? 'morning' : 'day';",
						"\treturn `Good \${ part }, \${ name }!`;",
						'};',
						'',
						"console.log( greet( 'Sam' ) ); /* Good morning, Sam! */",
					)
				),
			)
		);
		$this->add_control(
			'file_name',
			array(
				'label'       => __( 'File name', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'greet.js',
				'description' => __( 'Shown in the top bar. Leave empty to show the language.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'show_lang',
			array(
				'label'        => __( 'Language label', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'dots',
			array(
				'label'        => __( 'Window dots', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'copy',
			array(
				'label'        => __( 'Copy button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'copy_text',
			array(
				'label'     => __( 'Copy button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Copy', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'copy' => 'yes' ),
			)
		);
		$this->add_control(
			'copied_text',
			array(
				'label'     => __( 'Text after copying', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Copied!', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'copy' => 'yes' ),
			)
		);
		$this->add_control(
			'numbers',
			array(
				'label'        => __( 'Line numbers', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'start',
			array(
				'label'     => __( 'First line number', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'default'   => 1,
				'condition' => array( 'numbers' => 'yes' ),
			)
		);
		$this->add_control(
			'mark',
			array(
				'label'       => __( 'Highlight lines', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '2, 4-5',
			)
		);
		$this->add_control(
			'colour_code',
			array(
				'label'        => __( 'Colour the code', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'wrap',
			array(
				'label'        => __( 'Wrap long lines', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_responsive_control(
			'max_height',
			array(
				'label'       => __( 'Most height', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', 'vh' ),
				'range'       => array(
					'px' => array(
						'min' => 100,
						'max' => 1200,
					),
				),
				'description' => __( 'Longer code scrolls. Empty for no limit.', 'laghavi-addons-for-elementor' ),
				'selectors'   => array( '{{WRAPPER}} .lgae-code-snippet__body' => 'max-height: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Code block', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'theme',
			array(
				'label'   => __( 'Theme', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'dark',
				'options' => array(
					'dark'  => __( 'Dark', 'laghavi-addons-for-elementor' ),
					'light' => __( 'Light', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-code-snippet' => '--lgae-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bar_bg',
			array(
				'label'     => __( 'Top bar background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-code-snippet' => '--lgae-bar: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-code-snippet' => '--lgae-fg: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'code_type',
				'label'    => __( 'Code font', 'laghavi-addons-for-elementor' ),
				'exclude'  => array( 'text_transform', 'text_decoration', 'font_style' ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Not a query argument.
				'selector' => '{{WRAPPER}} .lgae-code-snippet__code',
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 30 ) ),
				'default'    => array(
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-code-snippet' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Line numbers to highlight, from "2, 4-5".
	 *
	 * @param string $v Text.
	 * @return int[]
	 */
	private static function marked( $v ) {
		$out = array();
		foreach ( explode( ',', (string) $v ) as $part ) {
			if ( preg_match( '/^\s*(\d+)\s*(?:-\s*(\d+))?\s*$/', $part, $m ) ) {
				$a = (int) $m[1];
				$b = isset( $m[2] ) ? min( (int) $m[2], $a + 500 ) : $a;
				for ( $i = $a; $i <= $b; $i++ ) {
					$out[] = $i;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$langs = self::languages();
		$lang  = isset( $langs[ $s['language'] ] ) ? $s['language'] : 'plain';
		$code  = rtrim( str_replace( array( "\r\n", "\r" ), "\n", (string) $s['code'] ) );
		$title = '' !== trim( (string) $s['file_name'] ) ? $s['file_name'] : $langs[ $lang ];
		$data  = array(
			'lang'   => 'yes' === $s['colour_code'] ? $lang : 'plain',
			'mark'   => self::marked( $s['mark'] ),
			'start'  => isset( $s['start'] ) ? (int) $s['start'] : 1,
			'copied' => (string) $s['copied_text'],
		);
		$cls   = 'lgae-code-snippet lgae-code-snippet--' . ( 'light' === $s['theme'] ? 'light' : 'dark' );
		$cls  .= 'yes' === $s['numbers'] ? ' lgae-code-snippet--numbers' : '';
		$cls  .= 'yes' === $s['wrap'] ? ' lgae-code-snippet--wrap' : '';

		echo '<div class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $data ) ) . '">';
		echo '<div class="lgae-code-snippet__bar">';
		if ( 'yes' === $s['dots'] ) {
			echo '<span class="lgae-code-snippet__dots" aria-hidden="true"><i></i><i></i><i></i></span>';
		}
		echo '<span class="lgae-code-snippet__title">' . esc_html( $title ) . '</span>';
		if ( 'yes' === $s['show_lang'] && $title !== $langs[ $lang ] ) {
			echo '<span class="lgae-code-snippet__lang">' . esc_html( $langs[ $lang ] ) . '</span>';
		}
		if ( 'yes' === $s['copy'] ) {
			echo '<button type="button" class="lgae-code-snippet__copy"><svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16 1H6a2 2 0 0 0-2 2v12h2V3h10V1Zm3 4H10a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2Zm0 16h-9V7h9v14Z"/></svg><span class="lgae-code-snippet__copy-text">' . esc_html( $s['copy_text'] ) . '</span></button>';
			echo '<span class="lgae-sr-only" role="status" aria-live="polite"></span>';
		}
		echo '</div>';
		/* translators: %s: language name. */
		echo '<div class="lgae-code-snippet__body" tabindex="0" role="region" aria-label="' . esc_attr( sprintf( __( '%s code', 'laghavi-addons-for-elementor' ), $langs[ $lang ] ) ) . '">';
		echo '<pre class="lgae-code-snippet__pre"><code class="lgae-code-snippet__code language-' . esc_attr( $lang ) . '">' . esc_html( $code ) . '</code></pre>';
		echo '</div></div>';
	}
}
