<?php
/**
 * Data Table: a table built in the editor – header cells and body cells with colspan/rowspan,
 * icons, images and links – that scrolls or turns into stacked cards on phones.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;
use Elementor\Repeater;

/**
 * Data Table widget.
 */
class LGAE_Widget_Data_Table extends LGAE_Widget {

	const LGAE_KEY = 'data-table';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Shared cell fields for the header and body repeaters.
	 *
	 * @param Repeater $r      Repeater.
	 * @param bool     $header Header repeater.
	 */
	private function cell_fields( $r, $header ) {
		$r->add_control(
			'text',
			array(
				'label'       => __( 'Text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'dynamic'     => array( 'active' => true ),
				'description' => $header ? '' : __( 'Simple HTML like <strong> and <br> is allowed.', 'laghavi-addons-for-elementor' ),
				'condition'   => $header ? array() : array( 'type' => 'cell' ),
			)
		);
		$r->add_control(
			'media',
			array(
				'label'     => __( 'Icon or image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'none',
				'toggle'    => false,
				'options'   => array(
					'none'  => array(
						'title' => __( 'None', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-ban',
					),
					'icon'  => array(
						'title' => __( 'Icon', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-star',
					),
					'image' => array(
						'title' => __( 'Image', 'laghavi-addons-for-elementor' ),
						'icon'  => 'eicon-image',
					),
				),
				'condition' => $header ? array() : array( 'type' => 'cell' ),
			)
		);
		$r->add_control(
			'icon',
			array(
				'label'     => __( 'Icon', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::ICONS,
				'default'   => array(
					'value'   => 'fas fa-check',
					'library' => 'fa-solid',
				),
				'condition' => $header ? array( 'media' => 'icon' ) : array(
					'type'  => 'cell',
					'media' => 'icon',
				),
			)
		);
		$r->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .lgae-data-table__icon' => 'color: {{VALUE}};' ),
				'condition' => $header ? array( 'media' => 'icon' ) : array(
					'type'  => 'cell',
					'media' => 'icon',
				),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'     => __( 'Image', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::MEDIA,
				'dynamic'   => array( 'active' => true ),
				'condition' => $header ? array( 'media' => 'image' ) : array(
					'type'  => 'cell',
					'media' => 'image',
				),
			)
		);
		$r->add_control(
			'image_width',
			array(
				'label'     => __( 'Image width (px)', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 10,
				'max'       => 600,
				'default'   => 40,
				'condition' => $header ? array( 'media' => 'image' ) : array(
					'type'  => 'cell',
					'media' => 'image',
				),
			)
		);
		$r->add_control(
			'colspan',
			array(
				'label'     => __( 'Spans columns', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 20,
				'default'   => 1,
				'condition' => $header ? array() : array( 'type' => 'cell' ),
			)
		);
		if ( ! $header ) {
			$r->add_control(
				'rowspan',
				array(
					'label'     => __( 'Spans rows', 'laghavi-addons-for-elementor' ),
					'type'      => Controls_Manager::NUMBER,
					'min'       => 1,
					'max'       => 50,
					'default'   => 1,
					'condition' => array( 'type' => 'cell' ),
				)
			);
			$r->add_control(
				'is_head',
				array(
					'label'        => __( 'Row heading cell (bold)', 'laghavi-addons-for-elementor' ),
					'type'         => Controls_Manager::SWITCHER,
					'return_value' => 'yes',
					'condition'    => array( 'type' => 'cell' ),
				)
			);
			$r->add_control(
				'link',
				array(
					'label'       => __( 'Link', 'laghavi-addons-for-elementor' ),
					'type'        => Controls_Manager::URL,
					'placeholder' => 'https://',
					'dynamic'     => array( 'active' => true ),
					'condition'   => array( 'type' => 'cell' ),
				)
			);
		}
		$r->add_control(
			'cell_bg',
			array(
				'label'     => __( 'Cell background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-data-table__table {{CURRENT_ITEM}}' => 'background-color: {{VALUE}};' ),
				'condition' => $header ? array() : array( 'type' => 'cell' ),
			)
		);
		$r->add_control(
			'cell_color',
			array(
				'label'     => __( 'Cell text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-data-table__table {{CURRENT_ITEM}}' => 'color: {{VALUE}};' ),
				'condition' => $header ? array() : array( 'type' => 'cell' ),
			)
		);
	}

	/**
	 * Sample body: a small plan comparison.
	 *
	 * @return array
	 */
	private static function sample_rows() {
		$yes  = array(
			'value'   => 'fas fa-check',
			'library' => 'fa-solid',
		);
		$no   = array(
			'value'   => 'fas fa-times',
			'library' => 'fa-solid',
		);
		$rows = array(
			array( __( 'Websites', 'laghavi-addons-for-elementor' ), '1', '5', __( 'Unlimited', 'laghavi-addons-for-elementor' ) ),
			array( __( 'Storage', 'laghavi-addons-for-elementor' ), '10 GB', '50 GB', '200 GB' ),
			array( __( 'Free domain', 'laghavi-addons-for-elementor' ), $no, $yes, $yes ),
			array( __( 'Priority support', 'laghavi-addons-for-elementor' ), $no, $no, $yes ),
		);
		$out  = array();
		foreach ( $rows as $row ) {
			$out[] = array( 'type' => 'row' );
			foreach ( $row as $i => $c ) {
				$cell = array(
					'type'    => 'cell',
					'is_head' => 0 === $i ? 'yes' : '',
				);
				if ( is_array( $c ) ) {
					$cell['text']  = '';
					$cell['media'] = 'icon';
					$cell['icon']  = $c;
				} else {
					$cell['text'] = $c;
				}
				$out[] = $cell;
			}
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		/* ---------- Header ---------- */
		$this->start_controls_section( 'section_head', array( 'label' => __( 'Header', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'show_head',
			array(
				'label'        => __( 'Show header row', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$h = new Repeater();
		$this->cell_fields( $h, true );
		$head = array();
		foreach ( array( __( 'Feature', 'laghavi-addons-for-elementor' ), __( 'Starter', 'laghavi-addons-for-elementor' ), __( 'Pro', 'laghavi-addons-for-elementor' ), __( 'Business', 'laghavi-addons-for-elementor' ) ) as $t ) {
			$head[] = array( 'text' => $t );
		}
		$this->add_control(
			'head',
			array(
				'label'       => __( 'Header cells', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $h->get_controls(),
				'default'     => $head,
				'title_field' => '{{{ text }}}',
				'condition'   => array( 'show_head' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Body ---------- */
		$this->start_controls_section( 'section_body', array( 'label' => __( 'Rows', 'laghavi-addons-for-elementor' ) ) );
		$b = new Repeater();
		$b->add_control(
			'type',
			array(
				'label'   => __( 'This item is', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cell',
				'options' => array(
					'row'  => __( 'Start of a new row', 'laghavi-addons-for-elementor' ),
					'cell' => __( 'A cell', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->cell_fields( $b, false );
		$this->add_control(
			'body_help',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Add a "Start of a new row" item, then the cells of that row.', 'laghavi-addons-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->add_control(
			'rows',
			array(
				'label'       => __( 'Rows and cells', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $b->get_controls(),
				'default'     => self::sample_rows(),
				'title_field' => '<# if ( "row" === type ) { #>── ' . esc_html__( 'New row', 'laghavi-addons-for-elementor' ) . ' ──<# } else { #>{{{ text || ( media === "icon" ? "★" : "" ) }}}<# } #>',
			)
		);
		$this->end_controls_section();

		/* ---------- Table ---------- */
		$this->start_controls_section( 'section_table', array( 'label' => __( 'Table', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Caption (for screen readers)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Plan comparison', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'show_caption',
			array(
				'label'        => __( 'Show the caption above the table', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'mobile',
			array(
				'label'   => __( 'On phones', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'stack',
				'options' => array(
					'scroll' => __( 'Scroll sideways', 'laghavi-addons-for-elementor' ),
					'stack'  => __( 'Stack rows as cards', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'striped',
			array(
				'label'        => __( 'Striped rows', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'hover',
			array(
				'label'        => __( 'Highlight row on hover', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_responsive_control(
			'align',
			array(
				'label'     => __( 'Text alignment', 'laghavi-addons-for-elementor' ),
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
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-align: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'first_left',
			array(
				'label'        => __( 'First column on the left', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_head_style',
			array(
				'label' => __( 'Header', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'head_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#1b1449',
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-head-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'head_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-head-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'head_type',
				'selector' => '{{WRAPPER}} .lgae-data-table__table thead th',
			)
		);
		$this->add_responsive_control(
			'head_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-data-table__table thead th' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_body_style',
			array(
				'label' => __( 'Rows', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'row_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-row-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'row_alt',
			array(
				'label'     => __( 'Stripe background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#f6f7fb',
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-row-alt: {{VALUE}};' ),
				'condition' => array( 'striped' => 'yes' ),
			)
		);
		$this->add_control(
			'row_hover',
			array(
				'label'     => __( 'Hover background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#fdeef4',
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-row-hover: {{VALUE}};' ),
				'condition' => array( 'hover' => 'yes' ),
			)
		);
		$this->add_control(
			'row_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#374151',
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-row-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'link_color',
			array(
				'label'     => __( 'Link and icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-accent: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'row_type',
				'selector' => '{{WRAPPER}} .lgae-data-table__table tbody td, {{WRAPPER}} .lgae-data-table__table tbody th',
			)
		);
		$this->add_responsive_control(
			'row_pad',
			array(
				'label'      => __( 'Padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-data-table__table tbody td, {{WRAPPER}} .lgae-data-table__table tbody th' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 60,
					),
				),
				'default'    => array(
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-icon: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'border_color',
			array(
				'label'     => __( 'Border colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e5e7eb',
				'selectors' => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-border: {{VALUE}};' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'border_width',
			array(
				'label'      => __( 'Border thickness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 6 ) ),
				'default'    => array(
					'size' => 1,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-border-w: {{SIZE}}{{UNIT}};' ),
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
				'selectors'  => array( '{{WRAPPER}} .lgae-data-table' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'table_shadow',
				'selector' => '{{WRAPPER}} .lgae-data-table__scroll',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Inner HTML of a cell: icon/image, then text.
	 *
	 * @param array $c Cell.
	 * @return string
	 */
	private function cell_inner( $c ) {
		$out   = '';
		$media = isset( $c['media'] ) ? $c['media'] : 'none';
		if ( 'icon' === $media && ! empty( $c['icon']['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $c['icon'], array( 'aria-hidden' => 'true' ) );
			$out .= '<span class="lgae-data-table__icon">' . ob_get_clean() . '</span>';
		} elseif ( 'image' === $media && ! empty( $c['image']['url'] ) ) {
			$w    = isset( $c['image_width'] ) ? max( 10, min( 600, absint( $c['image_width'] ) ) ) : 40;
			$alt  = ! empty( $c['image']['id'] ) ? get_post_meta( (int) $c['image']['id'], '_wp_attachment_image_alt', true ) : '';
			$out .= '<img class="lgae-data-table__img" src="' . esc_url( $c['image']['url'] ) . '" alt="' . esc_attr( $alt ) . '" width="' . esc_attr( $w ) . '" loading="lazy" />';
		}
		$text = isset( $c['text'] ) ? trim( (string) $c['text'] ) : '';
		if ( '' !== $text ) {
			$out .= '<span class="lgae-data-table__text">' . wp_kses_post( $text ) . '</span>';
		}
		return $out;
	}

	/**
	 * Group the body items into rows.
	 *
	 * @param array $items Repeater items.
	 * @return array rows of cells.
	 */
	private static function to_rows( $items ) {
		$rows = array();
		$cur  = null;
		foreach ( (array) $items as $it ) {
			if ( isset( $it['type'] ) && 'row' === $it['type'] ) {
				if ( null !== $cur ) {
					$rows[] = $cur;
				}
				$cur = array();
				continue;
			}
			if ( null === $cur ) {
				$cur = array();
			}
			$cur[] = $it;
		}
		if ( $cur ) {
			$rows[] = $cur;
		}
		return $rows;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$head = 'yes' === $s['show_head'] && ! empty( $s['head'] ) ? $s['head'] : array();
		$rows = self::to_rows( isset( $s['rows'] ) ? $s['rows'] : array() );
		if ( ! $head && ! $rows ) {
			return;
		}

		// Column labels (for stacked cards), one per column, taking colspan into account.
		$labels = array();
		foreach ( $head as $hc ) {
			$span = max( 1, min( 20, absint( $hc['colspan'] ) ) );
			for ( $k = 0; $k < $span; $k++ ) {
				$labels[] = wp_strip_all_tags( (string) $hc['text'] );
			}
		}

		$cls  = 'lgae-data-table lgae-data-table--' . ( 'scroll' === $s['mobile'] ? 'scroll' : 'stack' );
		$cls .= 'yes' === $s['striped'] ? ' lgae-data-table--striped' : '';
		$cls .= 'yes' === $s['hover'] ? ' lgae-data-table--hover' : '';
		$cls .= 'yes' === $s['first_left'] ? ' lgae-data-table--first-left' : '';
		echo '<div class="' . esc_attr( $cls ) . '">';
		echo '<div class="lgae-data-table__scroll" tabindex="0" role="region" aria-label="' . esc_attr( '' !== (string) $s['caption'] ? $s['caption'] : __( 'Table', 'laghavi-addons-for-elementor' ) ) . '">';
		echo '<table class="lgae-data-table__table">';
		if ( '' !== (string) $s['caption'] ) {
			echo '<caption class="' . ( 'yes' === $s['show_caption'] ? 'lgae-data-table__caption' : 'lgae-sr-only' ) . '">' . esc_html( $s['caption'] ) . '</caption>';
		}
		if ( $head ) {
			echo '<thead><tr>';
			foreach ( $head as $hc ) {
				$span = max( 1, min( 20, absint( $hc['colspan'] ) ) );
				echo '<th scope="col" class="elementor-repeater-item-' . esc_attr( $hc['_id'] ) . '"' . ( $span > 1 ? ' colspan="' . esc_attr( $span ) . '"' : '' ) . '>' . $this->cell_inner( $hc ) . '</th>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cell_inner().
			}
			echo '</tr></thead>';
		}
		echo '<tbody>';
		$taken = array(); // Columns still covered by a rowspan from a row above: col => rows left.
		foreach ( $rows as $ri => $row ) {
			echo '<tr>';
			$col = 0;
			foreach ( $row as $ci => $c ) {
				while ( ! empty( $taken[ $col ] ) ) {
					--$taken[ $col ];
					++$col;
				}
				$cs    = max( 1, min( 20, absint( $c['colspan'] ) ) );
				$rs    = max( 1, min( 50, absint( $c['rowspan'] ) ) );
				$tag   = 'yes' === $c['is_head'] ? 'th' : 'td';
				$attr  = ' class="elementor-repeater-item-' . esc_attr( $c['_id'] ) . '"';
				$attr .= $cs > 1 ? ' colspan="' . esc_attr( $cs ) . '"' : '';
				$attr .= $rs > 1 ? ' rowspan="' . esc_attr( $rs ) . '"' : '';
				$attr .= 'th' === $tag ? ' scope="row"' : '';
				if ( isset( $labels[ $col ] ) && '' !== $labels[ $col ] ) {
					$attr .= ' data-label="' . esc_attr( $labels[ $col ] ) . '"';
				}
				if ( $rs > 1 ) {
					for ( $k = 0; $k < $cs; $k++ ) {
						$taken[ $col + $k ] = $rs - 1;
					}
				}
				$col  += $cs;
				$inner = $this->cell_inner( $c );
				if ( ! empty( $c['link']['url'] ) && '' !== $inner ) {
					$key = 'link_' . $ri . '_' . $ci;
					$this->add_link_attributes( $key, $c['link'] );
					$inner = '<a ' . $this->get_render_attribute_string( $key ) . '>' . $inner . '</a>';
				}
				echo '<' . $tag . $attr . '>' . $inner . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag is fixed, attributes and content escaped above.
			}
			// Any rowspan columns at the end of this row are used up too.
			foreach ( $taken as $k => $left ) {
				if ( $k >= $col && $left > 0 ) {
					--$taken[ $k ];
				}
			}
			echo '</tr>';
		}
		echo '</tbody></table></div></div>';
	}
}
