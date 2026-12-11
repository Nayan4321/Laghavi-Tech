<?php
/**
 * Pricing Comparison Table: several plans side by side with feature rows (tick, cross or text), a monthly / yearly switch,
 * a header that stays in view while scrolling, and a one-plan-at-a-time view on small screens.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Pricing Comparison Table widget.
 */
class LGAEP_Widget_Multicolumn_Pricing extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'multicolumn-pricing';

	/**
	 * Most plans (columns).
	 */
	const MAX_PLANS = 6;

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Sample plans.
	 *
	 * @return array
	 */
	private static function sample_plans() {
		return array(
			array(
				'name'    => 'Basic',
				'desc'    => __( 'For personal sites', 'laghavi-addons-pro-for-elementor' ),
				'monthly' => '9',
				'yearly'  => '7',
			),
			array(
				'name'     => 'Pro',
				'desc'     => __( 'For growing teams', 'laghavi-addons-pro-for-elementor' ),
				'monthly'  => '29',
				'yearly'   => '23',
				'featured' => 'yes',
				'badge'    => __( 'Most popular', 'laghavi-addons-pro-for-elementor' ),
			),
			array(
				'name'    => 'Agency',
				'desc'    => __( 'For client work', 'laghavi-addons-pro-for-elementor' ),
				'monthly' => '79',
				'yearly'  => '63',
			),
		);
	}

	/**
	 * Sample feature rows.
	 *
	 * @return array
	 */
	private static function sample_rows() {
		$rows = array(
			array( 'heading', __( 'Basics', 'laghavi-addons-pro-for-elementor' ), '', '' ),
			array( 'row', __( 'Websites', 'laghavi-addons-pro-for-elementor' ), '', '1 | 5 | Unlimited' ),
			array( 'row', __( 'Storage', 'laghavi-addons-pro-for-elementor' ), '', '10 GB | 50 GB | 200 GB' ),
			array( 'row', __( 'Free SSL certificate', 'laghavi-addons-pro-for-elementor' ), '', 'yes | yes | yes' ),
			array( 'heading', __( 'Growth', 'laghavi-addons-pro-for-elementor' ), '', '' ),
			array( 'row', __( 'Daily backups', 'laghavi-addons-pro-for-elementor' ), __( 'Kept for 30 days', 'laghavi-addons-pro-for-elementor' ), 'no | yes | yes' ),
			array( 'row', __( 'Staging site', 'laghavi-addons-pro-for-elementor' ), '', 'no | yes | yes' ),
			array( 'row', __( 'Team members', 'laghavi-addons-pro-for-elementor' ), '', '1 | 5 | 25' ),
			array( 'row', __( 'White label', 'laghavi-addons-pro-for-elementor' ), '', 'no | no | yes' ),
			array( 'row', __( 'Support', 'laghavi-addons-pro-for-elementor' ), '', 'Email | Chat | Phone' ),
		);
		$out  = array();
		foreach ( $rows as $r ) {
			$out[] = array(
				'kind'   => $r[0],
				'label'  => $r[1],
				'hint'   => $r[2],
				'values' => $r[3],
			);
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_plans', array( 'label' => __( 'Plans (columns)', 'laghavi-addons-pro-for-elementor' ) ) );
		$p = new Repeater();
		$p->add_control(
			'name',
			array(
				'label'   => __( 'Plan name', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Plan', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$p->add_control(
			'desc',
			array(
				'label' => __( 'Short description', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$p->add_control(
			'monthly',
			array(
				'label'   => __( 'Price, paid monthly', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '19',
			)
		);
		$p->add_control(
			'yearly',
			array(
				'label'   => __( 'Price per month, paid yearly', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '15',
			)
		);
		$p->add_control(
			'button_text',
			array(
				'label'   => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Choose plan', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$p->add_control(
			'link',
			array(
				'label'   => __( 'Button link', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '#' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$p->add_control(
			'featured',
			array(
				'label'        => __( 'Highlight this plan', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$p->add_control(
			'badge',
			array(
				'label' => __( 'Badge', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'plans',
			array(
				'label'       => __( 'Plans', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $p->get_controls(),
				'default'     => self::sample_plans(),
				'title_field' => '{{{ name }}}',
				'description' => __( 'Up to six plans.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'currency',
			array(
				'label'   => __( 'Currency symbol', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => '$',
			)
		);
		$this->add_control(
			'period',
			array(
				'label'   => __( 'Period text', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( '/month', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_rows', array( 'label' => __( 'Feature rows', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'kind',
			array(
				'label'   => __( 'Row type', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'row',
				'options' => array(
					'row'     => __( 'Feature', 'laghavi-addons-pro-for-elementor' ),
					'heading' => __( 'Group heading', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'label',
			array(
				'label'       => __( 'Text', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Feature', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$r->add_control(
			'hint',
			array(
				'label'       => __( 'Small note', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'condition'   => array( 'kind' => 'row' ),
			)
		);
		$r->add_control(
			'values',
			array(
				'label'       => __( 'Values, one per plan', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'yes | yes | yes',
				'label_block' => true,
				'description' => __( 'Separate with |. Write yes for a tick, no for a cross, or any text.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'kind' => 'row' ),
			)
		);
		$this->add_control(
			'rows',
			array(
				'label'       => __( 'Rows', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => self::sample_rows(),
				'title_field' => '{{{ label }}}',
			)
		);
		$this->add_control(
			'corner',
			array(
				'label'   => __( 'Text above the feature names', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Compare plans', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'yes_text',
			array(
				'label'   => __( 'Screen reader text for a tick', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Included', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'no_text',
			array(
				'label'   => __( 'Screen reader text for a cross', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Not included', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_behaviour', array( 'label' => __( 'Switch, sticky header and phones', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'billing',
			array(
				'label'        => __( 'Monthly / yearly switch', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'monthly_label',
			array(
				'label'     => __( 'Monthly text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Monthly', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'billing' => 'yes' ),
			)
		);
		$this->add_control(
			'yearly_label',
			array(
				'label'     => __( 'Yearly text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Yearly (save 20%)', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'billing' => 'yes' ),
			)
		);
		$this->add_control(
			'sticky',
			array(
				'label'        => __( 'Keep plan names in view while scrolling', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);
		$this->add_control(
			'sticky_offset',
			array(
				'label'       => __( 'Space above the sticky header (px)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 300,
				'default'     => 0,
				'description' => __( 'Use the height of a fixed site header.', 'laghavi-addons-pro-for-elementor' ),
				'condition'   => array( 'sticky' => 'yes' ),
			)
		);
		$this->add_control(
			'mobile',
			array(
				'label'     => __( 'On small screens', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'pick',
				'separator' => 'before',
				'options'   => array(
					'pick'   => __( 'Show one plan, with plan buttons', 'laghavi-addons-pro-for-elementor' ),
					'scroll' => __( 'Scroll the table sideways', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'breakpoint',
			array(
				'label'       => __( 'Small screen below this width (px)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 300,
				'max'         => 1400,
				'default'     => 700,
				'description' => __( 'The width of the widget, not the window.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* Style */
		$this->lgaep_style_section( 'section_table_style', __( 'Table', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'accent', __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp', '--lgaep-mcp-accent', '#5B3DF5' );
		$this->lgaep_color( 'head_bg', __( 'Header background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp', '--lgaep-mcp-head-bg', '#FFFFFF' );
		$this->lgaep_color( 'featured_bg', __( 'Highlighted plan background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp', '--lgaep-mcp-featured', '#F4F1FF' );
		$this->lgaep_color( 'group_bg', __( 'Group heading background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp', '--lgaep-mcp-group', '#F6F7FB' );
		$this->lgaep_color( 'line_color', __( 'Line colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp', '--lgaep-mcp-line', '#E5E7EB' );
		$this->lgaep_color( 'yes_color', __( 'Tick colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp', '--lgaep-mcp-yes', '#10B981' );
		$this->lgaep_color( 'no_color', __( 'Cross colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp', '--lgaep-mcp-no', '#9CA3AF' );
		$this->lgaep_px( 'cell_pad', __( 'Cell space', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp', '--lgaep-mcp-pad', 16, 40 );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_text_style', __( 'Text', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_type( 'name_type', __( 'Plan name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp__name' );
		$this->lgaep_type( 'price_type', __( 'Price font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp__amount' );
		$this->lgaep_type( 'label_type', __( 'Feature name font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp__label' );
		$this->lgaep_type( 'value_type', __( 'Value font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-mcp__table td' );
		$this->end_controls_section();
	}

	/**
	 * Tick or cross SVG.
	 *
	 * @param bool $yes Tick.
	 * @return string
	 */
	private static function mark( $yes ) {
		$d = $yes ? 'M5 12.5l4.5 4.5L19 7.5' : 'M7 7l10 10M17 7L7 17';
		return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	/**
	 * Cell content for one value.
	 *
	 * @param string $v Raw value.
	 * @param array  $s Settings.
	 * @return string
	 */
	private static function cell( $v, $s ) {
		$l = strtolower( trim( $v ) );
		if ( in_array( $l, array( 'yes', 'y', 'true', '✓', '✔', 'tick' ), true ) ) {
			return '<span class="lgaep-mcp__yes">' . self::mark( true ) . '<span class="lgae-sr-only">' . esc_html( self::lgaep_val( $s, 'yes_text' ) ) . '</span></span>';
		}
		if ( in_array( $l, array( 'no', 'n', 'false', '-', '–', 'x', '✗', '' ), true ) ) {
			return '<span class="lgaep-mcp__no">' . self::mark( false ) . '<span class="lgae-sr-only">' . esc_html( self::lgaep_val( $s, 'no_text' ) ) . '</span></span>';
		}
		return '<span class="lgaep-mcp__text">' . esc_html( trim( $v ) ) . '</span>';
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$plans = isset( $s['plans'] ) && is_array( $s['plans'] ) ? array_slice( array_values( $s['plans'] ), 0, self::MAX_PLANS ) : array();
		$rows  = isset( $s['rows'] ) && is_array( $s['rows'] ) ? $s['rows'] : array();
		$n     = count( $plans );
		if ( ! $n ) {
			return;
		}
		$billing = 'yes' === self::lgaep_val( $s, 'billing' );
		$mobile  = self::lgaep_pick( $s, 'mobile', array( 'pick', 'scroll' ), 'pick' );
		$sticky  = 'yes' === self::lgaep_val( $s, 'sticky' );
		$data    = array(
			'bp'     => max( 300, min( 1400, (int) self::lgaep_val( $s, 'breakpoint' ) ) ),
			'mobile' => $mobile,
			'sticky' => $sticky,
			'offset' => max( 0, (int) self::lgaep_val( $s, 'sticky_offset' ) ),
		);
		$active  = 0;
		foreach ( $plans as $i => $p ) {
			if ( 'yes' === self::lgaep_val( $p, 'featured' ) ) {
				$active = $i;
				break;
			}
		}
		$uid = 'lgaep-mcp-' . $this->get_id();
		$cls = 'lgaep-mcp lgaep-mcp--' . $mobile . ( $sticky ? ' lgaep-mcp--sticky' : '' );
		echo '<div class="' . esc_attr( $cls ) . '" data-lgaep="' . esc_attr( wp_json_encode( $data ) ) . '" data-active="' . esc_attr( (string) $active ) . '" style="--lgaep-mcp-cols:' . esc_attr( (string) $n ) . ';--lgaep-mcp-top:' . esc_attr( (string) $data['offset'] ) . 'px">';

		if ( $billing ) {
			echo '<div class="lgaep-mcp__billing" role="group" aria-label="' . esc_attr__( 'Billing period', 'laghavi-addons-pro-for-elementor' ) . '">';
			echo '<button type="button" class="lgaep-mcp__bill" aria-pressed="true" data-bill="m">' . esc_html( self::lgaep_val( $s, 'monthly_label' ) ) . '</button>';
			echo '<button type="button" class="lgaep-mcp__bill" aria-pressed="false" data-bill="y">' . esc_html( self::lgaep_val( $s, 'yearly_label' ) ) . '</button>';
			echo '</div>';
		}
		if ( 'pick' === $mobile ) {
			echo '<div class="lgaep-mcp__picker" role="group" aria-label="' . esc_attr__( 'Choose a plan to see', 'laghavi-addons-pro-for-elementor' ) . '">';
			foreach ( $plans as $i => $p ) {
				echo '<button type="button" class="lgaep-mcp__pick" data-col="' . esc_attr( (string) $i ) . '" aria-pressed="' . ( $i === $active ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $uid ) . '">' . esc_html( self::lgaep_val( $p, 'name' ) ) . '</button>';
			}
			echo '</div>';
		}

		echo '<div class="lgaep-mcp__wrap"><table class="lgaep-mcp__table" id="' . esc_attr( $uid ) . '">';
		echo '<caption class="lgae-sr-only">' . esc_html( '' !== self::lgaep_val( $s, 'corner' ) ? self::lgaep_val( $s, 'corner' ) : __( 'Compare plans', 'laghavi-addons-pro-for-elementor' ) ) . '</caption>';
		echo '<thead><tr><td class="lgaep-mcp__corner">' . esc_html( self::lgaep_val( $s, 'corner' ) ) . '</td>';
		foreach ( $plans as $i => $p ) {
			$feat = 'yes' === self::lgaep_val( $p, 'featured' );
			echo '<th scope="col" class="lgaep-mcp__plan' . ( $feat ? ' is-featured' : '' ) . '" data-col="' . esc_attr( (string) $i ) . '">';
			if ( '' !== self::lgaep_val( $p, 'badge' ) ) {
				echo '<span class="lgaep-mcp__badge">' . esc_html( self::lgaep_val( $p, 'badge' ) ) . '</span>';
			}
			echo '<span class="lgaep-mcp__name">' . esc_html( self::lgaep_val( $p, 'name' ) ) . '</span>';
			if ( '' !== self::lgaep_val( $p, 'desc' ) ) {
				echo '<span class="lgaep-mcp__desc">' . esc_html( self::lgaep_val( $p, 'desc' ) ) . '</span>';
			}
			$m = self::lgaep_val( $p, 'monthly' );
			$y = '' !== self::lgaep_val( $p, 'yearly' ) ? self::lgaep_val( $p, 'yearly' ) : $m;
			if ( '' !== $m ) {
				$is_num = is_numeric( str_replace( array( ',', '.' ), '', $m ) );
				echo '<span class="lgaep-mcp__price">';
				echo '<span class="lgaep-mcp__amount">' . ( $is_num ? '<span class="lgaep-mcp__cur">' . esc_html( self::lgaep_val( $s, 'currency' ) ) . '</span>' : '' );
				echo '<span class="lgaep-mcp__num" data-m="' . esc_attr( $m ) . '" data-y="' . esc_attr( $y ) . '">' . esc_html( $m ) . '</span></span>';
				if ( $is_num && '' !== self::lgaep_val( $s, 'period' ) ) {
					echo '<span class="lgaep-mcp__period">' . esc_html( self::lgaep_val( $s, 'period' ) ) . '</span>';
				}
				echo '</span>';
			}
			if ( '' !== self::lgaep_val( $p, 'button_text' ) ) {
				$lk = 'plan_link_' . $i;
				if ( ! empty( $p['link']['url'] ) ) {
					$this->add_link_attributes( $lk, $p['link'] );
				} else {
					$this->add_render_attribute( $lk, 'href', '#' );
				}
				$this->add_render_attribute( $lk, 'class', 'lgaep-mcp__btn' );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor builds and escapes the attributes.
				echo '<a ' . $this->get_render_attribute_string( $lk ) . '>' . esc_html( self::lgaep_val( $p, 'button_text' ) ) . '<span class="lgae-sr-only"> – ' . esc_html( self::lgaep_val( $p, 'name' ) ) . '</span></a>';
			}
			echo '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			if ( 'heading' === self::lgaep_val( $row, 'kind' ) ) {
				echo '<tr class="lgaep-mcp__group"><th scope="colgroup" colspan="' . esc_attr( (string) ( $n + 1 ) ) . '">' . esc_html( self::lgaep_val( $row, 'label' ) ) . '</th></tr>';
				continue;
			}
			$vals = array_map( 'trim', explode( '|', self::lgaep_val( $row, 'values' ) ) );
			echo '<tr><th scope="row" class="lgaep-mcp__label">' . esc_html( self::lgaep_val( $row, 'label' ) );
			if ( '' !== self::lgaep_val( $row, 'hint' ) ) {
				echo '<span class="lgaep-mcp__hint">' . esc_html( self::lgaep_val( $row, 'hint' ) ) . '</span>';
			}
			echo '</th>';
			foreach ( $plans as $i => $p ) {
				$v = isset( $vals[ $i ] ) ? $vals[ $i ] : '';
				echo '<td data-col="' . esc_attr( (string) $i ) . '"' . ( 'yes' === self::lgaep_val( $p, 'featured' ) ? ' class="is-featured"' : '' ) . '>' . self::cell( $v, $s ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cell().
			}
			echo '</tr>';
		}
		echo '</tbody></table></div></div>';
	}
}
