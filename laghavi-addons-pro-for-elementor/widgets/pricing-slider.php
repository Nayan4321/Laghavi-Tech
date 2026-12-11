<?php
/**
 * Pricing Slider: a price card where a range slider picks the amount (users, credits…) and a switch picks monthly or yearly billing.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/parts/creative-b-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

/**
 * Pricing Slider widget.
 */
class LGAEP_Widget_Pricing_Slider extends LGAE_Widget {

	use LGAEP_Creative_B_Helpers;

	const LGAE_KEY = 'pricing-slider';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-slider-push';
	}

	/**
	 * Sample steps.
	 *
	 * @return array
	 */
	private static function sample() {
		$f1 = "Unlimited projects\nEmail support\n5 GB storage";
		$f2 = "Unlimited projects\nPriority support\n50 GB storage\nTeam roles";
		$f3 = "Everything in Growth\nPhone support\n1 TB storage\nSingle sign-on";
		return array(
			array(
				'label'    => '5',
				'plan'     => 'Starter',
				'monthly'  => '19',
				'yearly'   => '15',
				'features' => $f1,
			),
			array(
				'label'    => '10',
				'plan'     => 'Starter',
				'monthly'  => '29',
				'yearly'   => '23',
				'features' => $f1,
			),
			array(
				'label'    => '25',
				'plan'     => 'Growth',
				'monthly'  => '59',
				'yearly'   => '47',
				'features' => $f2,
			),
			array(
				'label'    => '50',
				'plan'     => 'Growth',
				'monthly'  => '99',
				'yearly'   => '79',
				'features' => $f2,
			),
			array(
				'label'    => '100',
				'plan'     => 'Business',
				'monthly'  => '179',
				'yearly'   => '143',
				'features' => $f3,
			),
			array(
				'label'      => '100+',
				'plan'       => 'Enterprise',
				'price_text' => 'Let\'s talk',
				'features'   => $f3,
			),
		);
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_steps', array( 'label' => __( 'Slider steps and prices', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'label',
			array(
				'label'       => __( 'Amount shown on the slider', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '10',
				'description' => __( 'For example 10, 1,000 or 100+.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'plan',
			array(
				'label'   => __( 'Plan name', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Plan', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'monthly',
			array(
				'label'   => __( 'Price, paid monthly', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'step'    => 0.01,
				'default' => 10,
			)
		);
		$r->add_control(
			'yearly',
			array(
				'label'   => __( 'Price per month, paid yearly', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'step'    => 0.01,
				'default' => 8,
			)
		);
		$r->add_control(
			'price_text',
			array(
				'label'       => __( 'Text instead of a price', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Let\'s talk', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'features',
			array(
				'label'       => __( 'Features (one per line)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 4,
			)
		);
		$r->add_control(
			'step_link',
			array(
				'label'       => __( 'Button link for this step', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::URL,
				'description' => __( 'Leave empty to use the main button link.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'steps',
			array(
				'label'       => __( 'Steps', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => self::sample(),
				'title_field' => '{{{ label }}} – {{{ plan }}}',
			)
		);
		$this->add_control(
			'start',
			array(
				'label'   => __( 'Start at step', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'default' => 3,
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_text', array( 'label' => __( 'Texts', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Simple pricing that grows with you', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'slider_label',
			array(
				'label'       => __( 'Slider question', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'How many people are in your team?', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->add_control(
			'unit',
			array(
				'label'   => __( 'Unit after the amount', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'users', 'laghavi-addons-pro-for-elementor' ),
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
			'currency_pos',
			array(
				'label'   => __( 'Currency position', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'before',
				'options' => array(
					'before' => __( 'Before the price', 'laghavi-addons-pro-for-elementor' ),
					'after'  => __( 'After the price', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'decimals',
			array(
				'label'   => __( 'Decimals', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 2,
				'default' => 0,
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
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Start free trial', 'laghavi-addons-pro-for-elementor' ),
				'separator' => 'before',
			)
		);
		$this->add_control(
			'link',
			array(
				'label'   => __( 'Button link', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::URL,
				'default' => array( 'url' => '#' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'footnote',
			array(
				'label'       => __( 'Small print', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No card needed. Cancel any time.', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'section_billing', array( 'label' => __( 'Monthly / yearly switch', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->add_control(
			'billing',
			array(
				'label'        => __( 'Show the switch', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'start_yearly',
			array(
				'label'        => __( 'Start with yearly', 'laghavi-addons-pro-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => array( 'billing' => 'yes' ),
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
				'default'   => __( 'Yearly', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'billing' => 'yes' ),
			)
		);
		$this->add_control(
			'save_text',
			array(
				'label'     => __( 'Saving badge', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Save 20%', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'billing' => 'yes' ),
			)
		);
		$this->add_control(
			'yearly_note',
			array(
				'label'     => __( 'Note under a yearly price', 'laghavi-addons-pro-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'billed yearly', 'laghavi-addons-pro-for-elementor' ),
				'condition' => array( 'billing' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* Style */
		$this->lgaep_style_section( 'section_box_style', __( 'Card', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'accent', __( 'Accent colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider', '--lgaep-ps-accent', '#5B3DF5' );
		$this->lgaep_color( 'box_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider', '--lgaep-ps-bg', '#FFFFFF' );
		$this->lgaep_color( 'text_color', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider', 'color' );
		$this->lgaep_px( 'box_pad', __( 'Inner space', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider', '--lgaep-ps-pad', 40, 100, true );
		$this->lgaep_px( 'box_radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider', '--lgaep-ps-radius', 24, 60 );
		$this->lgaep_px( 'box_width', __( 'Largest width', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider', 'max-width', 560, 1200, true );
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .lgaep-pricing-slider',
			)
		);
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_text_style', __( 'Title and price', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_type( 'title_type', __( 'Title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider__title' );
		$this->lgaep_color( 'price_color', __( 'Price colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider__amount', 'color' );
		$this->lgaep_type( 'price_type', __( 'Price font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider__amount' );
		$this->lgaep_type( 'feature_type', __( 'Features font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider__features' );
		$this->end_controls_section();

		$this->lgaep_style_section( 'section_button_style', __( 'Button', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_color( 'btn_bg', __( 'Background', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider', '--lgaep-ps-btn-bg' );
		$this->lgaep_color( 'btn_fg', __( 'Text colour', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider', '--lgaep-ps-btn-fg', '#FFFFFF' );
		$this->lgaep_type( 'btn_type', __( 'Font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-pricing-slider a.lgaep-pricing-slider__btn' );
		$this->end_controls_section();
	}

	/**
	 * Price as text.
	 *
	 * @param float $n   Number.
	 * @param int   $dec Decimals.
	 * @return string
	 */
	private static function num( $n, $dec ) {
		return number_format_i18n( (float) $n, $dec );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s     = $this->get_settings_for_display();
		$rows  = isset( $s['steps'] ) && is_array( $s['steps'] ) ? array_values( $s['steps'] ) : array();
		$count = count( $rows );
		if ( ! $count ) {
			return;
		}
		$dec     = max( 0, min( 2, (int) self::lgaep_val( $s, 'decimals' ) ) );
		$billing = 'yes' === self::lgaep_val( $s, 'billing' );
		$yearly  = $billing && 'yes' === self::lgaep_val( $s, 'start_yearly' );
		$cur     = max( 0, min( $count - 1, (int) self::lgaep_val( $s, 'start' ) - 1 ) );
		$unit    = self::lgaep_val( $s, 'unit' );
		$main    = isset( $s['link'] ) && is_array( $s['link'] ) ? $s['link'] : array();
		$steps   = array();
		foreach ( $rows as $r ) {
			$link     = ! empty( $r['step_link']['url'] ) ? $r['step_link'] : $main;
			$feat     = array_values( array_filter( array_map( 'trim', explode( "\n", self::lgaep_val( $r, 'features' ) ) ), 'strlen' ) );
			$steps[] = array(
				'label' => self::lgaep_val( $r, 'label' ),
				'plan'  => self::lgaep_val( $r, 'plan' ),
				'm'     => self::num( self::lgaep_val( $r, 'monthly' ), $dec ),
				'y'     => self::num( '' !== self::lgaep_val( $r, 'yearly' ) ? self::lgaep_val( $r, 'yearly' ) : self::lgaep_val( $r, 'monthly' ), $dec ),
				'text'  => self::lgaep_val( $r, 'price_text' ),
				'f'     => $feat,
				'url'   => ! empty( $link['url'] ) ? esc_url( $link['url'] ) : '',
				'ext'   => ! empty( $link['is_external'] ),
			);
		}
		$step  = $steps[ $cur ];
		$value = trim( $step['label'] . ' ' . $unit );
		$uid   = 'lgaep-ps-' . $this->get_id();
		$data  = array(
			'steps' => $steps,
			'unit'  => $unit,
		);
		$c_before = 'after' !== self::lgaep_val( $s, 'currency_pos' );
		$pct      = $count > 1 ? round( $cur / ( $count - 1 ) * 100, 2 ) : 100;

		echo '<div class="lgaep-pricing-slider' . ( $yearly ? ' is-yearly' : '' ) . ( '' !== $step['text'] ? ' is-text' : '' ) . '" data-lgaep="' . esc_attr( wp_json_encode( $data ) ) . '" style="--lgaep-ps-pct:' . esc_attr( (string) $pct ) . '%">';
		if ( '' !== self::lgaep_val( $s, 'title' ) ) {
			echo '<h3 class="lgaep-pricing-slider__title">' . esc_html( self::lgaep_val( $s, 'title' ) ) . '</h3>';
		}
		if ( $billing ) {
			echo '<div class="lgaep-pricing-slider__billing">';
			echo '<span class="lgaep-pricing-slider__bill-label" id="' . esc_attr( $uid . '-m' ) . '" aria-hidden="true">' . esc_html( self::lgaep_val( $s, 'monthly_label' ) ) . '</span>';
			echo '<button type="button" class="lgaep-pricing-slider__switch" role="switch" aria-checked="' . ( $yearly ? 'true' : 'false' ) . '" aria-label="' . esc_attr( self::lgaep_val( $s, 'yearly_label' ) ) . '"><span class="lgaep-pricing-slider__knob"></span></button>';
			echo '<span class="lgaep-pricing-slider__bill-label" id="' . esc_attr( $uid . '-y' ) . '" aria-hidden="true">' . esc_html( self::lgaep_val( $s, 'yearly_label' ) ) . '</span>';
			if ( '' !== self::lgaep_val( $s, 'save_text' ) ) {
				echo '<span class="lgaep-pricing-slider__save">' . esc_html( self::lgaep_val( $s, 'save_text' ) ) . '</span>';
			}
			echo '</div>';
		}
		echo '<div class="lgaep-pricing-slider__range-wrap">';
		echo '<label class="lgaep-pricing-slider__question" for="' . esc_attr( $uid . '-range' ) . '">' . esc_html( self::lgaep_val( $s, 'slider_label' ) ) . '</label>';
		echo '<output class="lgaep-pricing-slider__value" for="' . esc_attr( $uid . '-range' ) . '">' . esc_html( $value ) . '</output>';
		echo '<input class="lgaep-pricing-slider__range" type="range" id="' . esc_attr( $uid . '-range' ) . '" min="0" max="' . esc_attr( (string) ( $count - 1 ) ) . '" step="1" value="' . esc_attr( (string) $cur ) . '" aria-valuetext="' . esc_attr( $value ) . '" />';
		echo '<div class="lgaep-pricing-slider__ticks" aria-hidden="true"><span>' . esc_html( $steps[0]['label'] ) . '</span><span>' . esc_html( $steps[ $count - 1 ]['label'] ) . '</span></div>';
		echo '</div>';

		echo '<div class="lgaep-pricing-slider__result" aria-live="polite">';
		echo '<p class="lgaep-pricing-slider__plan">' . esc_html( $step['plan'] ) . '</p>';
		echo '<p class="lgaep-pricing-slider__price">';
		echo '<span class="lgaep-pricing-slider__amount">';
		$cur_html = '<span class="lgaep-pricing-slider__cur">' . esc_html( self::lgaep_val( $s, 'currency' ) ) . '</span>';
		if ( $c_before ) {
			echo $cur_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		echo '<span class="lgaep-pricing-slider__num">' . esc_html( $yearly ? $step['y'] : $step['m'] ) . '</span>';
		if ( ! $c_before ) {
			echo $cur_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
		echo '</span>';
		echo '<span class="lgaep-pricing-slider__text">' . esc_html( $step['text'] ) . '</span>';
		echo ' <span class="lgaep-pricing-slider__period">' . esc_html( self::lgaep_val( $s, 'period' ) ) . '</span>';
		echo '</p>';
		if ( $billing && '' !== self::lgaep_val( $s, 'yearly_note' ) ) {
			echo '<p class="lgaep-pricing-slider__note">' . esc_html( self::lgaep_val( $s, 'yearly_note' ) ) . '</p>';
		}
		echo '</div>';

		echo '<ul class="lgaep-pricing-slider__features">';
		foreach ( $step['f'] as $f ) {
			echo '<li>' . esc_html( $f ) . '</li>';
		}
		echo '</ul>';
		if ( '' !== self::lgaep_val( $s, 'button_text' ) ) {
			$href = '' !== $step['url'] ? $step['url'] : '#';
			echo '<a class="lgaep-pricing-slider__btn" href="' . esc_url( $href ) . '"' . ( $step['ext'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( self::lgaep_val( $s, 'button_text' ) ) . '</a>';
		}
		if ( '' !== self::lgaep_val( $s, 'footnote' ) ) {
			echo '<p class="lgaep-pricing-slider__foot">' . esc_html( self::lgaep_val( $s, 'footnote' ) ) . '</p>';
		}
		echo '</div>';
	}
}
