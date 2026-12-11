<?php
/**
 * CSV Table: a table from pasted CSV text or a CSV file in the media library, with search,
 * sortable columns, pages and a phone-friendly layout.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

/**
 * CSV Table widget.
 */
class LGAE_Widget_Advanced_Table extends LGAE_Widget {

	const LGAE_KEY = 'advanced-table';

	/**
	 * Most rows read, and the largest file read (bytes).
	 */
	const MAX_ROWS  = 5000;
	const MAX_BYTES = 2097152;

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Sample data.
	 *
	 * @return string
	 */
	private static function sample() {
		return "Product,Category,Price,Rating,In stock\n" .
			"Linen shirt,Clothing,49.00,4.6,Yes\n" .
			"Canvas tote,Bags,24.50,4.8,Yes\n" .
			"Leather wallet,Accessories,39.00,4.3,No\n" .
			"Wool scarf,Accessories,29.90,4.7,Yes\n" .
			"Denim jacket,Clothing,89.00,4.5,Yes\n" .
			"Travel backpack,Bags,74.00,4.9,Yes\n" .
			"Cotton cap,Accessories,18.00,4.1,No\n" .
			"Rain coat,Clothing,120.00,4.4,Yes\n" .
			"Weekend bag,Bags,95.00,4.6,No\n" .
			"Silk tie,Accessories,35.00,4.2,Yes\n" .
			"Chino trousers,Clothing,59.00,4.5,Yes\n" .
			'"Belt, brown",Accessories,27.00,4.0,Yes';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_data', array( 'label' => __( 'Data', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'source',
			array(
				'label'   => __( 'Data from', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'paste',
				'options' => array(
					'paste' => __( 'Pasted CSV text', 'laghavi-addons-for-elementor' ),
					'file'  => __( 'CSV file in the media library', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'csv',
			array(
				'label'       => __( 'CSV text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 10,
				'default'     => self::sample(),
				'description' => __( 'One row per line. Put text with commas in "double quotes".', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'source' => 'paste' ),
			)
		);
		$this->add_control(
			'file',
			array(
				'label'       => __( 'CSV file', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'text/csv', 'text/plain' ),
				'description' => __( 'Upload a .csv file to the media library and choose it here. Files from other websites are not loaded.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'source' => 'file' ),
			)
		);
		$this->add_control(
			'delimiter',
			array(
				'label'   => __( 'Values separated by', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto' => __( 'Find out automatically', 'laghavi-addons-for-elementor' ),
					','    => __( 'Comma', 'laghavi-addons-for-elementor' ),
					';'    => __( 'Semicolon', 'laghavi-addons-for-elementor' ),
					'tab'  => __( 'Tab', 'laghavi-addons-for-elementor' ),
					'|'    => __( 'Vertical bar', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'has_head',
			array(
				'label'        => __( 'First row is the header', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'allow_html',
			array(
				'label'        => __( 'Allow simple HTML in cells (links, bold)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'caption',
			array(
				'label'       => __( 'Caption (for screen readers)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Product list', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_features', array( 'label' => __( 'Search, sorting and pages', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'search',
			array(
				'label'        => __( 'Search box', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'search_text',
			array(
				'label'     => __( 'Search placeholder', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Search…', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'search' => 'yes' ),
			)
		);
		$this->add_control(
			'sort',
			array(
				'label'        => __( 'Sort by clicking a column title', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'has_head' => 'yes' ),
			)
		);
		$this->add_control(
			'per_page',
			array(
				'label'       => __( 'Rows per page', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 500,
				'default'     => 8,
				'description' => __( '0 shows all rows.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'show_info',
			array(
				'label'        => __( 'Show "1–8 of 12"', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'empty_text',
			array(
				'label'       => __( 'Text when nothing matches', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No matching rows.', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'mobile',
			array(
				'label'     => __( 'On phones', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'stack',
				'options'   => array(
					'scroll' => __( 'Scroll sideways', 'laghavi-addons-for-elementor' ),
					'stack'  => __( 'Stack rows as cards', 'laghavi-addons-for-elementor' ),
				),
				'separator' => 'before',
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
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_table_style',
			array(
				'label' => __( 'Table', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$colours = array(
			'head_bg'      => array( __( 'Header background', 'laghavi-addons-for-elementor' ), '#f3f4f6', '--lgae-head-bg' ),
			'head_color'   => array( __( 'Header text', 'laghavi-addons-for-elementor' ), '#111827', '--lgae-head-color' ),
			'row_bg'       => array( __( 'Row background', 'laghavi-addons-for-elementor' ), '#ffffff', '--lgae-row-bg' ),
			'row_alt'      => array( __( 'Stripe background', 'laghavi-addons-for-elementor' ), '#fafafa', '--lgae-row-alt' ),
			'row_hover'    => array( __( 'Hover background', 'laghavi-addons-for-elementor' ), '#f0f9ff', '--lgae-row-hover' ),
			'row_color'    => array( __( 'Row text', 'laghavi-addons-for-elementor' ), '#374151', '--lgae-row-color' ),
			'border_color' => array( __( 'Borders', 'laghavi-addons-for-elementor' ), '#e5e7eb', '--lgae-border' ),
			'accent'       => array( __( 'Buttons and links', 'laghavi-addons-for-elementor' ), '#1b1449', '--lgae-accent' ),
		);
		foreach ( $colours as $k => $c ) {
			$this->add_control(
				$k,
				array(
					'label'     => $c[0],
					'type'      => Controls_Manager::COLOR,
					'default'   => $c[1],
					'selectors' => array( '{{WRAPPER}} .lgae-advanced-table' => $c[2] . ': {{VALUE}};' ),
				)
			);
		}
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'head_type',
				'label'    => __( 'Header font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-advanced-table__table thead th',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'row_type',
				'label'    => __( 'Row font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-advanced-table__table tbody td',
			)
		);
		$this->add_responsive_control(
			'cell_pad',
			array(
				'label'      => __( 'Cell padding', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-advanced-table__table th, {{WRAPPER}} .lgae-advanced-table__table td' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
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
					'size' => 10,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-advanced-table' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Read the CSV text from the chosen source. Only local media library files are read.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function csv_text( $s ) {
		if ( 'file' !== $s['source'] ) {
			return (string) $s['csv'];
		}
		$id = ! empty( $s['file']['id'] ) ? absint( $s['file']['id'] ) : 0;
		if ( ! $id && ! empty( $s['file']['url'] ) ) {
			$id = attachment_url_to_postid( esc_url_raw( $s['file']['url'] ) );
		}
		if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
			return '';
		}
		$type = get_post_mime_type( $id );
		$path = get_attached_file( $id );
		if ( ! in_array( $type, array( 'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel' ), true ) || ! $path || ! is_readable( $path ) ) {
			return '';
		}
		if ( ! preg_match( '/\.(csv|txt)$/i', $path ) || filesize( $path ) > self::MAX_BYTES ) {
			return '';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file from the media library.
		$text = file_get_contents( $path );
		return is_string( $text ) ? $text : '';
	}

	/**
	 * Parse CSV text (quoted values may hold the separator, quotes and new lines).
	 *
	 * @param string $text Text.
	 * @param string $sep  Separator or 'auto'.
	 * @return array rows.
	 */
	public static function parse( $text, $sep = 'auto' ) {
		$text = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $text ); // UTF-8 byte order mark.
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		if ( 'tab' === $sep ) {
			$sep = "\t";
		}
		if ( ! in_array( $sep, array( ',', ';', "\t", '|' ), true ) ) {
			$first = strtok( $text, "\n" );
			$best  = ',';
			$most  = -1;
			foreach ( array( ',', ';', "\t", '|' ) as $c ) {
				$n = substr_count( (string) $first, $c );
				if ( $n > $most ) {
					$most = $n;
					$best = $c;
				}
			}
			$sep = $best;
		}
		$rows  = array();
		$row   = array();
		$cell  = '';
		$quote = false;
		$len   = strlen( $text );
		for ( $i = 0; $i < $len; $i++ ) {
			$ch = $text[ $i ];
			if ( $quote ) {
				if ( '"' === $ch ) {
					if ( $i + 1 < $len && '"' === $text[ $i + 1 ] ) {
						$cell .= '"';
						++$i;
					} else {
						$quote = false;
					}
				} else {
					$cell .= $ch;
				}
				continue;
			}
			if ( '"' === $ch && '' === trim( $cell ) ) {
				$quote = true;
				$cell  = '';
			} elseif ( $ch === $sep ) {
				$row[] = trim( $cell );
				$cell  = '';
			} elseif ( "\n" === $ch ) {
				$row[] = trim( $cell );
				$cell  = '';
				if ( array( '' ) !== $row ) {
					$rows[] = $row;
				}
				$row = array();
				if ( count( $rows ) >= self::MAX_ROWS ) {
					return $rows;
				}
			} else {
				$cell .= $ch;
			}
		}
		$row[] = trim( $cell );
		if ( array( '' ) !== $row ) {
			$rows[] = $row;
		}
		return $rows;
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$rows = self::parse( $this->csv_text( $s ), $s['delimiter'] );
		if ( ! $rows ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="lgae-advanced-table__empty">' . esc_html__( 'No CSV data found. Paste CSV text or choose a CSV file from the media library.', 'laghavi-addons-for-elementor' ) . '</p>';
			}
			return;
		}
		$head = 'yes' === $s['has_head'] ? array_shift( $rows ) : array();
		$cols = max( count( $head ), max( array_map( 'count', $rows ? $rows : array( array() ) ) ) );
		$html = 'yes' === $s['allow_html'];
		$sort = $head && 'yes' === $s['sort'];
		$data = array(
			'perPage' => max( 0, min( 500, absint( $s['per_page'] ) ) ),
			'info'    => 'yes' === $s['show_info'],
			/* translators: 1: first row shown, 2: last row shown, 3: number of rows. */
			'of'      => __( '%1$s–%2$s of %3$s', 'laghavi-addons-for-elementor' ),
			'prev'    => __( 'Previous page', 'laghavi-addons-for-elementor' ),
			'next'    => __( 'Next page', 'laghavi-addons-for-elementor' ),
			/* translators: %s: page number. */
			'page'    => __( 'Page %s', 'laghavi-addons-for-elementor' ),
		);
		$cls  = 'lgae-advanced-table lgae-advanced-table--' . ( 'scroll' === $s['mobile'] ? 'scroll' : 'stack' );
		$cls .= 'yes' === $s['striped'] ? ' lgae-advanced-table--striped' : '';
		$cls .= 'yes' === $s['hover'] ? ' lgae-advanced-table--hover' : '';
		$uid  = 'lgae-at-' . $this->get_id();

		echo '<div class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $data ) ) . '">';
		if ( 'yes' === $s['search'] ) {
			echo '<div class="lgae-advanced-table__tools"><label class="lgae-sr-only" for="' . esc_attr( $uid ) . '-q">' . esc_html__( 'Search the table', 'laghavi-addons-for-elementor' ) . '</label>';
			echo '<input class="lgae-advanced-table__search" id="' . esc_attr( $uid ) . '-q" type="search" placeholder="' . esc_attr( $s['search_text'] ) . '" autocomplete="off" aria-controls="' . esc_attr( $uid ) . '" /></div>';
		}
		echo '<div class="lgae-advanced-table__scroll" tabindex="0" role="region" aria-label="' . esc_attr( '' !== (string) $s['caption'] ? $s['caption'] : __( 'Table', 'laghavi-addons-for-elementor' ) ) . '">';
		echo '<table class="lgae-advanced-table__table" id="' . esc_attr( $uid ) . '">';
		if ( '' !== (string) $s['caption'] ) {
			echo '<caption class="lgae-sr-only">' . esc_html( $s['caption'] ) . '</caption>';
		}
		if ( $head ) {
			echo '<thead><tr>';
			for ( $c = 0; $c < $cols; $c++ ) {
				$t = isset( $head[ $c ] ) ? $head[ $c ] : '';
				echo '<th scope="col"' . ( $sort ? ' aria-sort="none"' : '' ) . '>';
				if ( $sort ) {
					echo '<button type="button" class="lgae-advanced-table__sort" data-col="' . esc_attr( $c ) . '">' . esc_html( $t ) . '<span class="lgae-advanced-table__arrow" aria-hidden="true"></span></button>';
				} else {
					echo esc_html( $t );
				}
				echo '</th>';
			}
			echo '</tr></thead>';
		}
		echo '<tbody>';
		foreach ( $rows as $r ) {
			echo '<tr>';
			for ( $c = 0; $c < $cols; $c++ ) {
				$v     = isset( $r[ $c ] ) ? $r[ $c ] : '';
				$label = isset( $head[ $c ] ) && '' !== $head[ $c ] ? ' data-label="' . esc_attr( $head[ $c ] ) . '"' : '';
				echo '<td' . $label . '>' . ( $html ? wp_kses_post( $v ) : esc_html( $v ) ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $label is escaped above.
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
		echo '<p class="lgae-advanced-table__none" hidden>' . esc_html( $s['empty_text'] ) . '</p>';
		echo '<div class="lgae-advanced-table__foot"><p class="lgae-advanced-table__info" aria-live="polite"></p><nav class="lgae-advanced-table__pages" aria-label="' . esc_attr__( 'Table pages', 'laghavi-addons-for-elementor' ) . '"></nav></div>';
		echo '</div>';
	}
}
