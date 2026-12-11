<?php
/**
 * Accordion and FAQ: one or many items open, open/closed icons, text or saved template content, optional FAQ schema.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/interactive.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Accordion widget.
 */
class LGAE_Widget_Accordion extends LGAE_Widget {

	use LGAE_Interactive_Helpers;

	const LGAE_KEY = 'accordion';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-accordion';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_items', array( 'label' => __( 'Items', 'laghavi-addons-for-elementor' ) ) );

		$r = new Repeater();
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title (question)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Accordion title', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		self::add_content_controls( $r, __( 'Write the answer here.', 'laghavi-addons-for-elementor' ) );
		$r->add_control(
			'open',
			array(
				'label'        => __( 'Open when the page loads', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$items = array();
		$faq   = array(
			array( __( 'How long does a project take?', 'laghavi-addons-for-elementor' ), __( 'Most websites are ready in four to six weeks. Smaller updates often take only a few days.', 'laghavi-addons-for-elementor' ) ),
			array( __( 'Can I change the content myself later?', 'laghavi-addons-for-elementor' ), __( 'Yes. Every page is built with Elementor, so you can edit text, images and sections without code.', 'laghavi-addons-for-elementor' ) ),
			array( __( 'Do you offer support after launch?', 'laghavi-addons-for-elementor' ), __( 'We do. Pick a monthly plan for updates, backups and small changes, or ask for help when you need it.', 'laghavi-addons-for-elementor' ) ),
		);
		foreach ( $faq as $q ) {
			$items[] = array(
				'title'   => $q[0],
				'content' => '<p>' . $q[1] . '</p>',
			);
		}
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Items', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => $items,
				'title_field' => '{{{ title }}}',
			)
		);
		$this->add_control(
			'mode',
			array(
				'label'   => __( 'Behaviour', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'one',
				'options' => array(
					'one'  => __( 'Accordion – one item open at a time', 'laghavi-addons-for-elementor' ),
					'many' => __( 'Toggle – many items can be open', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'open_first',
			array(
				'label'        => __( 'Open the first item', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => __( 'Title HTML tag', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h3',
				'options' => self::tag_options(),
			)
		);
		$this->add_control(
			'icon_closed',
			array(
				'label'     => __( 'Icon when closed', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-plus',
					'library' => 'fa-solid',
				),
				'skin'      => 'inline',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'icon_open',
			array(
				'label'   => __( 'Icon when open', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-minus',
					'library' => 'fa-solid',
				),
				'skin'    => 'inline',
			)
		);
		$this->add_control(
			'icon_side',
			array(
				'label'   => __( 'Icon side', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'right',
				'options' => array(
					'left'  => array(
						'title' => __( 'Left', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
			)
		);
		$this->add_control(
			'faq_schema',
			array(
				'label'        => __( 'Add FAQ schema for search engines', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'separator'    => 'before',
				'description'  => __( 'Adds FAQPage structured data (JSON-LD) from the titles and text answers. Use it once per page, only for real questions and answers.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: items ---------- */
		$this->start_controls_section(
			'section_item_style',
			array(
				'label' => __( 'Items', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->size_control( 'gap', __( 'Space between items', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-gap', 60, 12 );
		$this->size_control( 'radius', __( 'Corner roundness', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-radius', 40, 10 );
		$this->color_control( 'item_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-bg', '#ffffff' );
		$this->color_control( 'item_border', __( 'Border colour', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-border', '#e5e7eb' );
		$this->color_control( 'item_border_open', __( 'Border colour when open', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-border-open', '#e2156b' );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'item_shadow',
				'selector' => '{{WRAPPER}} .lgae-accordion__item',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: titles ---------- */
		$this->start_controls_section(
			'section_title_style',
			array(
				'label' => __( 'Titles', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->font_control( 'title_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-accordion__btn' );
		$this->add_responsive_control(
			'title_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-accordion__btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->start_controls_tabs( 'title_states' );
		$this->start_controls_tab( 'title_normal', array( 'label' => __( 'Closed', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'title_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-title', '#111827' );
		$this->color_control( 'title_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-title-bg' );
		$this->end_controls_tab();
		$this->start_controls_tab( 'title_open', array( 'label' => __( 'Open', 'laghavi-addons-for-elementor' ) ) );
		$this->color_control( 'title_color_open', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-title-open', '#e2156b' );
		$this->color_control( 'title_bg_open', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-title-bg-open' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control(
			'icon_heading',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->size_control( 'icon_size', __( 'Icon size', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-icon', 48, 14 );
		$this->color_control( 'icon_color', __( 'Icon colour', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-icon-color' );
		$this->color_control( 'icon_color_open', __( 'Icon colour when open', 'laghavi-addons-for-elementor' ), '.lgae-accordion', '--lgae-acc-icon-open' );
		$this->end_controls_section();

		/* ---------- Style: content ---------- */
		$this->start_controls_section(
			'section_body_style',
			array(
				'label' => __( 'Content', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->color_control( 'body_color', __( 'Text colour', 'laghavi-addons-for-elementor' ), '.lgae-accordion__body', 'color', '#4b5563' );
		$this->color_control( 'body_bg', __( 'Background', 'laghavi-addons-for-elementor' ), '.lgae-accordion__body', 'background-color' );
		$this->font_control( 'body_type', __( 'Font', 'laghavi-addons-for-elementor' ), '.lgae-accordion__body' );
		$this->add_responsive_control(
			'body_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-accordion__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		if ( ! $items ) {
			return;
		}
		$many   = 'many' === $s['mode'];
		$tag    = self::safe_tag( $s['title_tag'], 'h3' );
		$side   = 'left' === $s['icon_side'] ? 'left' : 'right';
		$uid    = 'lgae-acc-' . $this->get_id();
		$ic     = self::icon_html( $s['icon_closed'], 'lgae-accordion__icon-closed' );
		$io     = self::icon_html( $s['icon_open'], 'lgae-accordion__icon-open' );
		$icons  = ( '' !== $ic || '' !== $io ) ? '<span class="lgae-accordion__icon" aria-hidden="true">' . $ic . ( '' !== $io ? $io : $ic ) . '</span>' : '';
		$any    = false;
		$schema = array();

		echo '<div class="lgae-accordion lgae-accordion--icon-' . esc_attr( $side ) . '" data-multi="' . ( $many ? '1' : '0' ) . '">';
		foreach ( $items as $i => $it ) {
			$open = ( 'yes' === $it['open'] ) || ( 0 === $i && 'yes' === $s['open_first'] );
			if ( $open && ! $many && $any ) {
				$open = false;
			}
			$any     = $any || $open;
			$content = $this->item_content( $it );
			echo '<div class="lgae-accordion__item elementor-repeater-item-' . esc_attr( $it['_id'] ) . ( $open ? ' is-open' : '' ) . '">';
			echo '<' . esc_html( $tag ) . ' class="lgae-accordion__heading">';
			echo '<button type="button" class="lgae-accordion__btn" id="' . esc_attr( $uid . '-b' . $i ) . '" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $uid . '-p' . $i ) . '">';
			echo '<span class="lgae-accordion__title">' . esc_html( $it['title'] ) . '</span>';
			echo $icons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor icon markup.
			echo '</button></' . esc_html( $tag ) . '>';
			echo '<div class="lgae-accordion__panel" id="' . esc_attr( $uid . '-p' . $i ) . '" role="region" aria-labelledby="' . esc_attr( $uid . '-b' . $i ) . '"><div class="lgae-accordion__inner"><div class="lgae-accordion__body">';
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Text is run through wp_kses_post(); templates are Elementor's own output.
			echo '</div></div></div></div>';

			if ( 'yes' === $s['faq_schema'] && 'template' !== $it['content_type'] ) {
				$answer = trim( wp_strip_all_tags( (string) $it['content'] ) );
				if ( '' !== $answer && '' !== trim( (string) $it['title'] ) ) {
					$schema[] = array(
						'@type'          => 'Question',
						'name'           => wp_strip_all_tags( $it['title'] ),
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $answer,
						),
					);
				}
			}
		}
		echo '</div>';

		if ( $schema ) {
			$data = array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'mainEntity' => $schema,
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with </ escaped by JSON_HEX_TAG.
		}
	}
}
