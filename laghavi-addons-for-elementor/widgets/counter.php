<?php
/**
 * Counter: a number that counts up when it scrolls into view, with prefix, suffix, icon and title.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

/**
 * Counter widget.
 */
class LGAE_Widget_Counter extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'counter';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-counter';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_counter', array( 'label' => __( 'Counter', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'start',
			array(
				'label'   => __( 'Start number', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 0,
			)
		);
		$this->add_control(
			'end',
			array(
				'label'   => __( 'End number', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 1250,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'decimals',
			array(
				'label'   => __( 'Decimal places', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 4,
				'default' => 0,
			)
		);
		$this->add_control(
			'prefix',
			array(
				'label'   => __( 'Before the number', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label'   => __( 'After the number', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '+',
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'thousands',
			array(
				'label'   => __( 'Thousands separator', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => ',',
				'options' => array(
					''  => __( 'None', 'laghavi-addons-for-elementor' ),
					',' => __( 'Comma (1,000)', 'laghavi-addons-for-elementor' ),
					'.' => __( 'Dot (1.000)', 'laghavi-addons-for-elementor' ),
					' ' => __( 'Space (1 000)', 'laghavi-addons-for-elementor' ),
					"'" => __( 'Apostrophe (1\'000)', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'duration',
			array(
				'label'   => __( 'Counting time (ms)', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 20000,
				'step'    => 100,
				'default' => 2000,
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Happy customers', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'p',
				'options' => self::tag_options(),
			)
		);
		$this->add_control(
			'media',
			array(
				'label'     => __( 'Icon or image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'icon',
				'separator' => 'before',
				'options'   => array(
					'none'  => __( 'None', 'laghavi-addons-for-elementor' ),
					'icon'  => __( 'Icon', 'laghavi-addons-for-elementor' ),
					'image' => __( 'Image', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-smile',
					'library' => 'fa-solid',
				),
				'condition' => array( 'media' => 'icon' ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => array( 'media' => 'image' ),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'  => __( 'Icon above', 'laghavi-addons-for-elementor' ),
					'left' => __( 'Icon on the left', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'title_first',
			array(
				'label'        => __( 'Title above the number', 'laghavi-addons-for-elementor' ),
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
				'options'   => self::align_options(),
				'selectors' => array( '{{WRAPPER}} .lgae-counter' => '--lgae-counter-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: box ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'box_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-counter', 'background-color' );
		$this->add_responsive_control(
			'box_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-counter' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->size_control( 'box_radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-counter', 'border-radius', 60 );
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .lgae-counter',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgae-counter',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: icon ---------- */
		$this->start_controls_section(
			'section_icon_style',
			array(
				'label'     => __( 'Icon or image', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'media!' => 'none' ),
			)
		);
		$this->size_control( 'icon_size', __( 'Size', 'laghavi-addons-for-elementor' ), '.lgae-counter', '--lgae-counter-icon', 200, 40 );
		$this->color_control( 'icon_color', __( 'Icon colour', 'laghavi-addons-for-elementor' ), '.lgae-counter', '--lgae-counter-icon-c', '#e2156b', array( 'condition' => array( 'media' => 'icon' ) ) );
		$this->color_control( 'icon_bg', __( 'Icon background', 'laghavi-addons-for-elementor' ), '.lgae-counter', '--lgae-counter-icon-bg', '', array( 'condition' => array( 'media' => 'icon' ) ) );
		$this->size_control( 'icon_space', __( 'Space to the number', 'laghavi-addons-for-elementor' ), '.lgae-counter', '--lgae-counter-icon-gap', 80, 14 );
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Number and title', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'num_color', __( 'Number colour', 'laghavi-addons-for-elementor' ), '.lgae-counter__number', 'color' );
		$this->font_control( 'num_type', __( 'Number font', 'laghavi-addons-for-elementor' ), '.lgae-counter__number' );
		$this->color_control( 'affix_color', __( 'Prefix and suffix colour', 'laghavi-addons-for-elementor' ), '.lgae-counter__affix', 'color' );
		$this->add_control(
			'affix_raise',
			array(
				'label'        => __( 'Small, raised text after the number', 'laghavi-addons-for-elementor' ),
				'description'  => __( 'Shows the text after the number small and raised, like 20⁺.', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'selectors'    => array( '{{WRAPPER}} .lgae-counter__affix--after' => 'font-size: .42em; vertical-align: top; position: relative; top: .2em; margin-inline-start: .08em; line-height: 1;' ),
			)
		);
		$this->color_control( 'title_color', __( 'Title colour', 'laghavi-addons-for-elementor' ), '.lgae-counter__title', 'color', '', array( 'separator' => 'before' ) );
		$this->font_control( 'title_type', __( 'Title font', 'laghavi-addons-for-elementor' ), '.lgae-counter__title' );
		$this->end_controls_section();
	}

	/**
	 * Number with separators.
	 *
	 * @param float  $n        Number.
	 * @param int    $decimals Decimal places.
	 * @param string $sep      Thousands separator.
	 * @return string
	 */
	private static function format( $n, $decimals, $sep ) {
		$point = '.' === $sep ? ',' : '.';
		return number_format( (float) $n, $decimals, $point, $sep );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s        = $this->get_settings_for_display();
		$decimals = max( 0, min( 4, (int) $s['decimals'] ) );
		$sep      = in_array( $s['thousands'], array( '', ',', '.', ' ', "'" ), true ) ? $s['thousands'] : ',';
		$end      = is_numeric( $s['end'] ) ? (float) $s['end'] : 0;
		$start    = is_numeric( $s['start'] ) ? (float) $s['start'] : 0;
		$tag      = self::safe_tag( $s['title_tag'], 'p' );
		$layout   = 'left' === $s['layout'] ? 'left' : 'top';
		$data     = array(
			'start'    => $start,
			'end'      => $end,
			'decimals' => $decimals,
			'sep'      => $sep,
			'duration' => max( 0, (int) $s['duration'] ),
		);

		$media = '';
		if ( 'icon' === $s['media'] ) {
			$media = self::icon_html( $s['icon'], 'lgae-counter__icon' );
		} elseif ( 'image' === $s['media'] && ! empty( $s['image']['url'] ) ) {
			$img   = ! empty( $s['image']['id'] ) ? wp_get_attachment_image( (int) $s['image']['id'], 'thumbnail', false, array( 'class' => 'lgae-counter__img' ) ) : '';
			$media = $img ? $img : '<img class="lgae-counter__img" src="' . esc_url( $s['image']['url'] ) . '" alt="" loading="lazy" />';
		}
		$final = self::format( $end, $decimals, $sep );

		echo '<div class="lgae-counter lgae-counter--' . esc_attr( $layout ) . ( 'yes' === $s['title_first'] ? ' lgae-counter--title-first' : '' ) . '">';
		if ( '' !== $media ) {
			echo '<div class="lgae-counter__media">' . $media . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built.
		}
		echo '<div class="lgae-counter__body">';
		echo '<div class="lgae-counter__number"><span class="lgae-sr-only">' . esc_html( $s['prefix'] . $final . $s['suffix'] ) . '</span><span class="lgae-counter__shown" aria-hidden="true">';
		if ( '' !== (string) $s['prefix'] ) {
			echo '<span class="lgae-counter__affix">' . esc_html( $s['prefix'] ) . '</span>';
		}
		echo '<span class="lgae-counter__value" data-lgae-counter="' . esc_attr( wp_json_encode( $data ) ) . '">' . esc_html( $final ) . '</span>';
		if ( '' !== (string) $s['suffix'] ) {
			echo '<span class="lgae-counter__affix lgae-counter__affix--after">' . esc_html( $s['suffix'] ) . '</span>';
		}
		echo '</span></div>';
		if ( '' !== (string) $s['title'] ) {
			echo '<' . esc_html( $tag ) . ' class="lgae-counter__title">' . esc_html( $s['title'] ) . '</' . esc_html( $tag ) . '>';
		}
		echo '</div></div>';
	}
}
