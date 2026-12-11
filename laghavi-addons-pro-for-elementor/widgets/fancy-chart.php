<?php
/**
 * Chart: bar, horizontal bar, line, area, pie, doughnut and radar charts drawn as SVG by a small built-in renderer
 * (no chart library). Data comes from the panel, pasted CSV or a CSV file in the Media Library. Legend, tooltips,
 * keyboard reading, animation when scrolled into view, and a data table for screen readers and as a fallback.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Chart widget.
 */
class LGAEP_Widget_Fancy_Chart extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'fancy-chart';

	/**
	 * Default colours.
	 */
	const PALETTE = array( '#5B3DF5', '#E2156B', '#10B981', '#F59E0B', '#0EA5E9', '#1B1449', '#F97316', '#84CC16', '#A855F7', '#64748B' );

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-dashboard';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_chart', array( 'label' => __( 'Chart', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'type',
			array(
				'label'   => __( 'Chart type', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'bar',
				'options' => array(
					'bar'      => __( 'Bars', 'laghavi-addons-pro-for-elementor' ),
					'hbar'     => __( 'Horizontal bars', 'laghavi-addons-pro-for-elementor' ),
					'line'     => __( 'Line', 'laghavi-addons-pro-for-elementor' ),
					'area'     => __( 'Area', 'laghavi-addons-pro-for-elementor' ),
					'pie'      => __( 'Pie', 'laghavi-addons-pro-for-elementor' ),
					'doughnut' => __( 'Doughnut', 'laghavi-addons-pro-for-elementor' ),
					'radar'    => __( 'Radar', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Visitors and sales by month', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'description',
			array(
				'label'       => __( 'Short description', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'Shown under the title and read out by screen readers.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'source',
			array(
				'label'     => __( 'Data from', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'panel',
				'separator' => 'before',
				'options'   => array(
					'panel' => __( 'This panel', 'laghavi-addons-pro-for-elementor' ),
					'csv'   => __( 'Pasted CSV', 'laghavi-addons-pro-for-elementor' ),
					'file'  => __( 'CSV file in the Media Library', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'labels',
			array(
				'label'       => __( 'Labels (comma separated)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'default'     => 'Jan, Feb, Mar, Apr, May, Jun',
				'condition'   => array( 'source' => 'panel' ),
			)
		);
		$r = new Repeater();
		$r->add_control(
			'name',
			array(
				'label'   => __( 'Name', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Series', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'values',
			array(
				'label'       => __( 'Values (comma separated)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 2,
				'default'     => '10, 20, 30',
				'description' => __( 'One number per label. For pie and doughnut charts only the first series is used.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'color',
			array(
				'label' => __( 'Colour', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::COLOR,
			)
		);
		$this->add_control(
			'series',
			array(
				'label'       => __( 'Data series', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'name'   => __( 'Visitors', 'laghavi-addons-pro-for-elementor' ),
						'values' => '320, 410, 380, 520, 610, 700',
					),
					array(
						'name'   => __( 'Sales', 'laghavi-addons-pro-for-elementor' ),
						'values' => '120, 180, 150, 260, 300, 390',
					),
				),
				'title_field' => '{{{ name }}}',
				'condition'   => array( 'source' => 'panel' ),
			)
		);
		$this->add_control(
			'csv',
			array(
				'label'       => __( 'CSV', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 8,
				'default'     => "Month,Visitors,Sales\nJan,320,120\nFeb,410,180\nMar,380,150\nApr,520,260",
				'description' => __( 'First row: a heading, then the series names. Each next row: a label, then one number per series.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'source' => 'csv' ),
			)
		);
		$this->add_control(
			'csv_file',
			array(
				'label'       => __( 'CSV file address', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => home_url( '/wp-content/uploads/data.csv' ),
				'description' => __( 'Upload the .csv file to your Media Library and paste its address here. Only files on this site are read.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'source' => 'file' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_options', array( 'label' => __( 'Options', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_responsive_control(
			'height',
			array(
				'label'   => __( 'Height (px)', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 160,
				'max'     => 900,
				'default' => 360,
			)
		);
		$this->add_control(
			'legend',
			array(
				'label'   => __( 'Legend', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'top',
				'options' => array(
					'top'    => __( 'Above', 'laghavi-addons-pro-for-elementor' ),
					'bottom' => __( 'Below', 'laghavi-addons-pro-for-elementor' ),
					'none'   => __( 'Hide', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'stacked',
			array(
				'label'        => __( 'Stack the bars', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'type' => array( 'bar', 'hbar' ) ),
			)
		);
		$this->add_control(
			'smooth',
			array(
				'label'        => __( 'Smooth lines', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'type' => array( 'line', 'area' ) ),
			)
		);
		$this->add_control(
			'grid',
			array(
				'label'        => __( 'Grid lines', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'values_on',
			array(
				'label'        => __( 'Show values on the chart', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'prefix',
			array(
				'label' => __( 'Before each value', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'suffix',
			array(
				'label' => __( 'After each value', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'animate',
			array(
				'label'        => __( 'Animate when scrolled into view', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'table',
			array(
				'label'   => __( 'Data table', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'button',
				'options' => array(
					'button' => __( 'Button to show it', 'laghavi-addons-pro-for-elementor' ),
					'always' => __( 'Always show it', 'laghavi-addons-pro-for-elementor' ),
					'hidden' => __( 'Only for screen readers', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_colors', __( 'Colours and text', 'laghavi-addons-pro-for-elementor' ) );
		$this->add_control(
			'palette',
			array(
				'label'       => __( 'Colours (comma separated)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'default'     => implode( ', ', array_slice( self::PALETTE, 0, 6 ) ),
				'description' => __( 'Used in order for series (or pie slices) without their own colour.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->lgaep_color( 'text_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-chart', '--lgaep-ch-text' );
		$this->lgaep_color( 'grid_color', __( 'Grid colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-chart', '--lgaep-ch-grid' );
		$this->lgaep_color( 'tip_bg', __( 'Tooltip background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-chart', '--lgaep-ch-tip-bg', '#1B1449' );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-chart__title' );
		$this->lgaep_px( 'axis_size', __( 'Axis text size', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-chart', '--lgaep-ch-fs', 12, 20 );
		$this->end_controls_section();
	}

	/**
	 * Number from a text cell.
	 *
	 * @param string $v Cell.
	 * @return float|null
	 */
	private static function to_num( $v ) {
		$v = trim( (string) $v );
		$v = preg_replace( '/[^0-9.\-eE]/', '', $v );
		return ( '' === $v || ! is_numeric( $v ) ) ? null : (float) $v;
	}

	/**
	 * Rows from CSV text.
	 *
	 * @param string $text CSV.
	 * @return array labels, series.
	 */
	private static function parse_csv( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', trim( (string) $text ) );
		$rows  = array();
		foreach ( $lines as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$delim  = substr_count( $line, ';' ) > substr_count( $line, ',' ) ? ';' : ',';
			$rows[] = array_map( 'trim', str_getcsv( $line, $delim, '"', '\\' ) );
			if ( count( $rows ) > 200 ) {
				break;
			}
		}
		$out = array(
			'labels' => array(),
			'series' => array(),
			'head'   => '',
		);
		if ( count( $rows ) < 2 ) {
			return $out;
		}
		$head        = array_shift( $rows );
		$out['head'] = (string) $head[0];
		$names       = array_slice( $head, 1, 12 );
		foreach ( $names as $k => $name ) {
			$out['series'][ $k ] = array(
				'name'   => (string) $name,
				'color'  => '',
				'values' => array(),
			);
		}
		foreach ( $rows as $row ) {
			$out['labels'][] = isset( $row[0] ) ? (string) $row[0] : '';
			foreach ( $names as $k => $name ) {
				$out['series'][ $k ]['values'][] = self::to_num( isset( $row[ $k + 1 ] ) ? $row[ $k + 1 ] : '' );
			}
		}
		return $out;
	}

	/**
	 * CSV text from a Media Library file address (this site only, up to 512 KB).
	 *
	 * @param string $url File URL.
	 * @return string
	 */
	private static function read_file( $url ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( '' === $url ) {
			return '';
		}
		$id = attachment_url_to_postid( $url );
		if ( ! $id ) {
			return '';
		}
		$path = get_attached_file( $id );
		if ( ! $path || ! is_readable( $path ) || 'csv' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) || filesize( $path ) > 524288 ) {
			return '';
		}
		$text = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local Media Library file.
		return false === $text ? '' : $text;
	}

	/**
	 * Chart data from the settings.
	 *
	 * @param array $s Settings.
	 * @return array labels, series, head.
	 */
	private static function data( $s ) {
		$source = self::lgaep_pick( $s, 'source', array( 'panel', 'csv', 'file' ), 'panel' );
		if ( 'csv' === $source ) {
			$d = self::parse_csv( self::lgaep_val( $s, 'csv' ) );
		} elseif ( 'file' === $source ) {
			$d = self::parse_csv( self::read_file( self::lgaep_val( $s, 'csv_file' ) ) );
		} else {
			$d = array(
				'labels' => array_slice( array_map( 'trim', explode( ',', self::lgaep_val( $s, 'labels' ) ) ), 0, 200 ),
				'series' => array(),
				'head'   => '',
			);
			$rows = isset( $s['series'] ) && is_array( $s['series'] ) ? array_slice( $s['series'], 0, 12 ) : array();
			foreach ( $rows as $row ) {
				$vals = array();
				foreach ( explode( ',', self::lgaep_val( $row, 'values' ) ) as $v ) {
					$vals[] = self::to_num( $v );
				}
				$d['series'][] = array(
					'name'   => self::lgaep_val( $row, 'name' ),
					'color'  => self::lgaep_val( $row, 'color' ),
					'values' => array_slice( $vals, 0, count( $d['labels'] ) ),
				);
			}
		}
		// Colours: own colour, else the palette.
		$pal = array();
		foreach ( explode( ',', self::lgaep_val( $s, 'palette' ) ) as $c ) {
			$c = sanitize_hex_color( trim( $c ) );
			if ( $c ) {
				$pal[] = $c;
			}
		}
		if ( ! $pal ) {
			$pal = self::PALETTE;
		}
		$d['palette'] = $pal;
		foreach ( $d['series'] as $k => $ser ) {
			$own                       = '' !== $ser['color'] ? preg_replace( '/[^#a-zA-Z0-9(),.%\s]/', '', $ser['color'] ) : '';
			$d['series'][ $k ]['color'] = '' !== $own ? $own : $pal[ $k % count( $pal ) ];
		}
		return $d;
	}

	/**
	 * Value as text with prefix and suffix.
	 *
	 * @param float|null $v Value.
	 * @param array      $s Settings.
	 * @return string
	 */
	private static function fmt( $v, $s ) {
		if ( null === $v ) {
			return '–';
		}
		$dec = ( floor( $v ) !== $v ) ? min( 2, strlen( substr( strrchr( (string) $v, '.' ), 1 ) ) ) : 0;
		return self::lgaep_val( $s, 'prefix' ) . number_format_i18n( $v, $dec ) . self::lgaep_val( $s, 'suffix' );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$type = self::lgaep_pick( $s, 'type', array( 'bar', 'hbar', 'line', 'area', 'pie', 'doughnut', 'radar' ), 'bar' );
		$d    = self::data( $s );
		$uid  = 'lgaep-ch-' . $this->get_id();
		if ( ! $d['labels'] || ! $d['series'] ) {
			if ( $this->lgaep_is_editor() ) {
				echo '<p class="lgaep-muted">' . esc_html__( 'Add labels and at least one data series to draw the chart.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			}
			return;
		}
		$table = self::lgaep_pick( $s, 'table', array( 'button', 'always', 'hidden' ), 'button' );
		$title = self::lgaep_val( $s, 'title' );
		$desc  = self::lgaep_val( $s, 'description' );
		$h     = max( 160, min( 900, (int) self::lgaep_val( $s, 'height' ) ) );
		$h_t   = (int) self::lgaep_val( $s, 'height_tablet' );
		$h_m   = (int) self::lgaep_val( $s, 'height_mobile' );
		$opts  = array(
			'type'    => $type,
			'labels'  => array_values( $d['labels'] ),
			'series'  => array_values( $d['series'] ),
			'palette' => $d['palette'],
			'h'       => $h,
			'ht'      => $h_t > 0 ? max( 160, min( 900, $h_t ) ) : 0,
			'hm'      => $h_m > 0 ? max( 160, min( 900, $h_m ) ) : 0,
			'legend'  => self::lgaep_pick( $s, 'legend', array( 'top', 'bottom', 'none' ), 'top' ),
			'stacked' => 'yes' === self::lgaep_val( $s, 'stacked' ),
			'smooth'  => 'yes' === self::lgaep_val( $s, 'smooth' ),
			'grid'    => 'yes' === self::lgaep_val( $s, 'grid' ),
			'vals'    => 'yes' === self::lgaep_val( $s, 'values_on' ),
			'pre'     => self::lgaep_val( $s, 'prefix' ),
			'suf'     => self::lgaep_val( $s, 'suffix' ),
			'anim'    => 'yes' === self::lgaep_val( $s, 'animate' ),
			'i18n'    => array(
				'show'  => __( 'Show data table', 'laghavi-addons-pro-for-elementor' ),
				'hide'  => __( 'Hide data table', 'laghavi-addons-pro-for-elementor' ),
				'chart' => __( 'Chart', 'laghavi-addons-pro-for-elementor' ),
				'keys'  => __( 'Use the left and right arrow keys to read the values.', 'laghavi-addons-pro-for-elementor' ),
				'total' => __( 'Total', 'laghavi-addons-pro-for-elementor' ),
			),
		);
		$single = in_array( $type, array( 'pie', 'doughnut' ), true );
		$series = $single ? array_slice( $d['series'], 0, 1 ) : $d['series'];

		echo '<figure class="lgaep-chart lgaep-chart--' . esc_attr( $type ) . ' lgaep-chart--table-' . esc_attr( $table ) . '" data-lgaep="' . esc_attr( wp_json_encode( $opts ) ) . '" style="--lgaep-ch-h:' . esc_attr( (string) $h ) . 'px">';
		if ( '' !== $title || '' !== $desc ) {
			echo '<figcaption class="lgaep-chart__caption">';
			if ( '' !== $title ) {
				echo '<span class="lgaep-chart__title" id="' . esc_attr( $uid . '-t' ) . '">' . esc_html( $title ) . '</span>';
			}
			if ( '' !== $desc ) {
				echo '<span class="lgaep-chart__desc" id="' . esc_attr( $uid . '-d' ) . '">' . esc_html( $desc ) . '</span>';
			}
			echo '</figcaption>';
		}
		echo '<div class="lgaep-chart__canvas" aria-hidden="true"></div>';
		if ( 'button' === $table ) {
			echo '<button type="button" class="lgaep-chart__toggle" aria-expanded="false" aria-controls="' . esc_attr( $uid . '-table' ) . '" hidden>' . esc_html__( 'Show data table', 'laghavi-addons-pro-for-elementor' ) . '</button>';
		}
		echo '<div class="lgaep-chart__table-wrap" id="' . esc_attr( $uid . '-table' ) . '"><table class="lgaep-chart__table">';
		echo '<caption>' . esc_html( '' !== $title ? $title : __( 'Chart data', 'laghavi-addons-pro-for-elementor' ) ) . '</caption>';
		echo '<thead><tr><th scope="col">' . esc_html( '' !== $d['head'] ? $d['head'] : __( 'Label', 'laghavi-addons-pro-for-elementor' ) ) . '</th>';
		foreach ( $series as $ser ) {
			echo '<th scope="col">' . esc_html( $ser['name'] ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $d['labels'] as $i => $label ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th>';
			foreach ( $series as $ser ) {
				echo '<td>' . esc_html( self::fmt( isset( $ser['values'][ $i ] ) ? $ser['values'][ $i ] : null, $s ) ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
		echo '</figure>';
	}
}
