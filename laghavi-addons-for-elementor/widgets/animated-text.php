<?php
/**
 * Animated Text: fixed text before and after a word that changes – typed, faded, slid, zoomed or flipped in.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

/**
 * Animated text widget.
 */
class LGAE_Widget_Animated_Text extends LGAE_Widget {

	const LGAE_KEY = 'animated-text';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-animated-headline';
	}

	/**
	 * Effects.
	 *
	 * @return array
	 */
	private static function effects() {
		return array(
			'typing'     => __( 'Typing', 'laghavi-addons-for-elementor' ),
			'fade'       => __( 'Fade', 'laghavi-addons-for-elementor' ),
			'slide-up'   => __( 'Slide up', 'laghavi-addons-for-elementor' ),
			'slide-down' => __( 'Slide down', 'laghavi-addons-for-elementor' ),
			'zoom'       => __( 'Zoom', 'laghavi-addons-for-elementor' ),
			'flip'       => __( 'Flip', 'laghavi-addons-for-elementor' ),
			'blur'       => __( 'Blur', 'laghavi-addons-for-elementor' ),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		$this->start_controls_section( 'section_text', array( 'label' => __( 'Text', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'before',
			array(
				'label'       => __( 'Text before', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'We make websites', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$r = new Repeater();
		$r->add_control(
			'word',
			array(
				'label'       => __( 'Word or phrase', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$words = array();
		foreach ( array( __( 'faster', 'laghavi-addons-for-elementor' ), __( 'smarter', 'laghavi-addons-for-elementor' ), __( 'better', 'laghavi-addons-for-elementor' ) ) as $w ) {
			$words[] = array( 'word' => $w );
		}
		$this->add_control(
			'words',
			array(
				'label'       => __( 'Changing words', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $words,
				'title_field' => '{{{ word }}}',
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
			'own_line',
			array(
				'label'        => __( 'Put changing words on their own line', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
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
				'selectors' => array( '{{WRAPPER}} .lgae-animated-text' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_anim', array( 'label' => __( 'Animation', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'effect',
			array(
				'label'   => __( 'Effect', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'typing',
				'options' => self::effects(),
			)
		);
		$this->add_control(
			'type_speed',
			array(
				'label'     => __( 'Typing speed (ms per letter)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 10,
				'max'       => 1000,
				'default'   => 80,
				'condition' => array( 'effect' => 'typing' ),
			)
		);
		$this->add_control(
			'back_speed',
			array(
				'label'     => __( 'Deleting speed (ms per letter)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 10,
				'max'       => 1000,
				'default'   => 40,
				'condition' => array( 'effect' => 'typing' ),
			)
		);
		$this->add_control(
			'anim_speed',
			array(
				'label'     => __( 'Animation length (ms)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 100,
				'max'       => 3000,
				'default'   => 500,
				'condition' => array( 'effect!' => 'typing' ),
			)
		);
		$this->add_control(
			'delay',
			array(
				'label'   => __( 'Time each word stays (ms)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 300,
				'max'     => 20000,
				'default' => 2000,
			)
		);
		$this->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'cursor',
			array(
				'label'        => __( 'Show cursor', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'effect' => 'typing' ),
			)
		);
		$this->add_control(
			'cursor_char',
			array(
				'label'     => __( 'Cursor character', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '|',
				'condition' => array(
					'effect' => 'typing',
					'cursor' => 'yes',
				),
			)
		);
		$this->add_control(
			'start_in_view',
			array(
				'label'        => __( 'Start when scrolled into view', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_fixed_style',
			array(
				'label' => __( 'Fixed text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'fixed_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-animated-text' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'fixed_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-animated-text',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_word_style',
			array(
				'label' => __( 'Changing words', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'word_color',
			array(
				'label'     => __( 'Colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-animated-text__words' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'word_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-animated-text__words' => 'background-color: {{VALUE}}; padding: 0 .25em; border-radius: 6px;' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'word_type',
				'label'    => __( 'Font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-animated-text__words',
			)
		);
		$this->add_control(
			'cursor_color',
			array(
				'label'     => __( 'Cursor colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-animated-text__cursor' => 'color: {{VALUE}};' ),
				'condition' => array(
					'effect' => 'typing',
					'cursor' => 'yes',
				),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$tag    = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ), true ) ? $s['tag'] : 'h2';
		$effect = array_key_exists( $s['effect'], self::effects() ) ? $s['effect'] : 'typing';
		$words  = array();
		foreach ( (array) $s['words'] as $w ) {
			$t = isset( $w['word'] ) ? trim( (string) $w['word'] ) : '';
			if ( '' !== $t ) {
				$words[] = $t;
			}
		}
		$before = trim( (string) $s['before'] );
		$after  = trim( (string) $s['after'] );
		if ( ! $words && '' === $before && '' === $after ) {
			return;
		}
		$opts = array(
			'effect' => $effect,
			'type'   => max( 10, (int) $s['type_speed'] ),
			'back'   => max( 10, (int) $s['back_speed'] ),
			'speed'  => max( 100, (int) $s['anim_speed'] ),
			'delay'  => max( 300, (int) $s['delay'] ),
			'loop'   => 'yes' === $s['loop'],
			'view'   => 'yes' === $s['start_in_view'],
		);
		$cls  = 'lgae-animated-text lgae-animated-text--' . $effect . ( 'yes' === $s['own_line'] ? ' lgae-animated-text--own-line' : '' );

		echo '<' . esc_html( $tag ) . ' class="' . esc_attr( $cls ) . '" data-lgae-opts="' . esc_attr( wp_json_encode( $opts ) ) . '" style="--lgae-at-speed:' . esc_attr( $opts['speed'] ) . 'ms">';
		if ( '' !== $before ) {
			echo '<span class="lgae-animated-text__fixed">' . esc_html( $before ) . '</span> ';
		}
		if ( $words ) {
			// Screen readers get every word once; the moving copy is hidden from them.
			if ( 'yes' === $s['own_line'] ) {
				echo '<br />';
			}
			echo '<span class="lgae-sr-only">' . esc_html( implode( ', ', $words ) ) . '</span>';
			echo '<span class="lgae-animated-text__words" aria-hidden="true">';
			foreach ( $words as $i => $w ) {
				echo '<span class="lgae-animated-text__word' . ( 0 === $i ? ' is-active' : '' ) . '">' . esc_html( $w ) . '</span>';
			}
			if ( 'typing' === $effect && 'yes' === $s['cursor'] ) {
				echo '<span class="lgae-animated-text__cursor">' . esc_html( '' !== (string) $s['cursor_char'] ? $s['cursor_char'] : '|' ) . '</span>';
			}
			echo '</span>';
		}
		if ( '' !== $after ) {
			echo ' <span class="lgae-animated-text__fixed">' . esc_html( $after ) . '</span>';
		}
		echo '</' . esc_html( $tag ) . '>';
	}
}
