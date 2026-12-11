<?php
/**
 * Interactive Card: an image card with a short summary that opens to show more content –
 * below the image, over the image, or beside it.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

/**
 * Interactive Card widget.
 */
class LGAEP_Widget_Interactive_Card extends LGAE_Widget {

	use LGAEP_Creative_A;

	const LGAE_KEY = 'interactive-card';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-info-box';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_card', array( 'label' => __( 'Card', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'image',
			array(
				'label'   => __( 'Image', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => self::lgaep_sample( 'photo-6' ) ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'alt',
			array(
				'label'       => __( 'Image description (alt text)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$this->add_control(
			'kicker',
			array(
				'label'       => __( 'Small text above the title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Guided trip', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Three days in the mountains', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'summary',
			array(
				'label'   => __( 'Summary', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => __( 'Clear air, quiet trails and views that stay with you.', 'laghavi-addons-pro-for-elementor' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'more',
			array(
				'label'     => __( 'More content (shown when opened)', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::WYSIWYG,
				'default'   => '<p>' . __( 'Small groups of up to eight people, a local guide and comfortable mountain huts. Meals and transfers are included.', 'laghavi-addons-pro-for-elementor' ) . '</p><ul><li>' . __( 'Easy to moderate walks', 'laghavi-addons-pro-for-elementor' ) . '</li><li>' . __( 'Every Friday, May to October', 'laghavi-addons-pro-for-elementor' ) . '</li><li>' . __( 'From £390 per person', 'laghavi-addons-pro-for-elementor' ) . '</li></ul>',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'btn_text',
			array(
				'label'   => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Book a place', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'btn_link',
			array(
				'label'       => __( 'Button link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'dynamic'     => array( 'active' => true ),
				'placeholder' => 'https://',
				'default'     => array( 'url' => '#' ),
			)
		);
		$this->add_control(
			'open_text',
			array(
				'label'     => __( 'Open button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Read more', 'laghavi-addons-pro-for-elementor' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'close_text',
			array(
				'label'   => __( 'Close button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Close', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->lgaep_select( 'title_tag', __( 'Title HTML tag', 'laghavi-addons-pro-for-elementor' ), self::lgaep_tags(), 'h3' );
		$this->end_controls_section();

		$this->start_controls_section( 'section_reveal', array( 'label' => __( 'Opening', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'reveal',
			__( 'More content appears', 'laghavi-addons-pro-for-elementor' ),
			array(
				'expand'  => __( 'Below, the card grows', 'laghavi-addons-pro-for-elementor' ),
				'overlay' => __( 'Over the image, sliding up', 'laghavi-addons-pro-for-elementor' ),
				'side'    => __( 'Beside the card (wide screens)', 'laghavi-addons-pro-for-elementor' ),
			),
			'overlay'
		);
		$this->lgaep_switch( 'hover_open', __( 'Also open when the mouse is over it', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->lgaep_switch( 'start_open', __( 'Start opened', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-ic';
		$this->lgaep_slider( 'img_h', __( 'Image height', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ic-img-h: {{SIZE}}{{UNIT}};' ), 800, null, array( 'px', 'vh' ) );
		$this->lgaep_slider( 'max_w', __( 'Card width', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ic-w: {{SIZE}}{{UNIT}};' ), 1400, null, array( 'px', '%' ) );
		$this->lgaep_colour( 'bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ic-bg: {{VALUE}};' ) );
		$this->lgaep_colour( 'panel_bg', __( 'Opened panel background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ic-panel: {{VALUE}};' ) );
		$this->lgaep_colour( 'panel_fg', __( 'Opened panel text', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ic-panel-fg: {{VALUE}};' ) );
		$this->lgaep_slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ic-r: {{SIZE}}{{UNIT}};' ), 60 );
		$this->lgaep_slider( 'pad', __( 'Padding', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ic-pad: {{SIZE}}{{UNIT}};' ), 80 );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgaep-ic',
			)
		);
		$this->lgaep_colour( 'accent', __( 'Button colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-ic-accent: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'title_color', __( 'Title colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-ic__title' => 'color: {{VALUE}};' ) );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ic__title' );
		$this->lgaep_colour( 'text_color', __( 'Summary colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-ic__summary-text' => 'color: {{VALUE}};' ) );
		$this->lgaep_type( 'text_type', __( 'Summary font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-ic__summary-text' );
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$reveal = $this->lgaep_pick( $s, 'reveal', array( 'overlay', 'expand', 'side' ) );
		$tag    = $this->lgaep_pick( $s, 'title_tag', array_keys( self::lgaep_tags() ) );
		$id     = 'lgaep-ic-' . $this->get_id();
		$open   = 'yes' === $s['start_open'];
		$cls    = 'lgaep-ic lgaep-ic--' . $reveal . ( 'yes' === $s['hover_open'] ? ' lgaep-ic--hover' : '' ) . ( $open ? ' is-open' : '' );
		$alt    = '' !== (string) $s['alt'] ? $s['alt'] : '';
		$arrow  = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>';

		echo '<div class="' . esc_attr( $cls ) . '">';
		echo '<div class="lgaep-ic__media">' . $this->lgaep_img( $s['image'], 'large', 'lgaep-ic__img', $alt, self::lgaep_sample( 'photo-6' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
		echo '<div class="lgaep-ic__summary">';
		if ( '' !== (string) $s['kicker'] ) {
			echo '<p class="lgaep-ic__kicker">' . esc_html( $s['kicker'] ) . '</p>';
		}
		if ( '' !== (string) $s['title'] ) {
			echo '<' . esc_html( $tag ) . ' class="lgaep-ic__title" id="' . esc_attr( $id ) . '-t">' . esc_html( $s['title'] ) . '</' . esc_html( $tag ) . '>';
		}
		if ( '' !== (string) $s['summary'] ) {
			echo '<p class="lgaep-ic__summary-text">' . esc_html( $s['summary'] ) . '</p>';
		}
		echo '<button type="button" class="lgaep-ic__toggle" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $id ) . '"><span>' . esc_html( $s['open_text'] ) . '</span>' . $arrow . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
		echo '</div>';

		echo '<div class="lgaep-ic__more" id="' . esc_attr( $id ) . '" role="region"' . ( '' !== (string) $s['title'] ? ' aria-labelledby="' . esc_attr( $id ) . '-t"' : '' ) . '><div class="lgaep-ic__more-inner"><div class="lgaep-ic__more-body">';
		if ( 'side' !== $reveal && 'expand' !== $reveal && '' !== (string) $s['title'] ) {
			echo '<p class="lgaep-ic__more-title">' . esc_html( $s['title'] ) . '</p>';
		}
		echo '<div class="lgaep-ic__content">' . wp_kses_post( $s['more'] ) . '</div>';
		echo '<div class="lgaep-ic__actions">';
		if ( '' !== (string) $s['btn_text'] && ! empty( $s['btn_link']['url'] ) ) {
			$this->add_link_attributes( 'btn', $s['btn_link'] );
			$this->add_render_attribute( 'btn', 'class', 'lgaep-ic__btn' );
			echo '<a ' . $this->get_render_attribute_string( 'btn' ) . '>' . esc_html( $s['btn_text'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
		}
		echo '<button type="button" class="lgaep-ic__close">' . esc_html( $s['close_text'] ) . '</button>';
		echo '</div></div></div></div></div>';
	}
}
