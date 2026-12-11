<?php
/**
 * Weather: current weather (and a short forecast) for a city, from the free Open-Meteo service.
 * The visitor's browser asks Open-Meteo directly (no key, nothing sent from the website's server) and keeps
 * the answer for 30 minutes in localStorage.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;

/**
 * Weather widget.
 */
class LGAE_Widget_Weather extends LGAE_Widget {

	const LGAE_KEY = 'weather';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-cloud-check';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_place', array( 'label' => __( 'Place', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'find',
			array(
				'label'   => __( 'Find the place by', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'city',
				'options' => array(
					'city'   => __( 'City name', 'laghavi-addons-for-elementor' ),
					'coords' => __( 'Latitude and longitude', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'city',
			array(
				'label'       => __( 'City', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'London',
				'label_block' => true,
				'description' => __( 'Add the country if the name is common, for example "Perth, Australia".', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'find' => 'city' ),
			)
		);
		$this->add_control(
			'lat',
			array(
				'label'     => __( 'Latitude', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => -90,
				'max'       => 90,
				'step'      => 0.0001,
				'default'   => 51.5072,
				'condition' => array( 'find' => 'coords' ),
			)
		);
		$this->add_control(
			'lon',
			array(
				'label'     => __( 'Longitude', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => -180,
				'max'       => 180,
				'step'      => 0.0001,
				'default'   => -0.1276,
				'condition' => array( 'find' => 'coords' ),
			)
		);
		$this->add_control(
			'name',
			array(
				'label'       => __( 'Name to show', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => __( 'Leave empty to use the city name', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'units',
			array(
				'label'     => __( 'Units', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'metric',
				'separator' => 'before',
				'options'   => array(
					'metric'   => __( 'Celsius, km/h', 'laghavi-addons-for-elementor' ),
					'imperial' => __( 'Fahrenheit, mph', 'laghavi-addons-for-elementor' ),
					'mixed'    => __( 'Celsius, mph', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'details',
			array(
				'label'       => __( 'Details', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'default'     => array( 'feels', 'humidity', 'wind', 'highlow' ),
				'options'     => array(
					'feels'    => __( 'Feels like', 'laghavi-addons-for-elementor' ),
					'humidity' => __( 'Humidity', 'laghavi-addons-for-elementor' ),
					'wind'     => __( 'Wind', 'laghavi-addons-for-elementor' ),
					'highlow'  => __( 'Today\'s high and low', 'laghavi-addons-for-elementor' ),
				),
				'label_block' => true,
			)
		);
		$this->add_control(
			'days',
			array(
				'label'   => __( 'Forecast days', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '5',
				'options' => array(
					'0' => __( 'None', 'laghavi-addons-for-elementor' ),
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
					'7' => '7',
				),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'card',
				'options' => array(
					'card'    => __( 'Card', 'laghavi-addons-for-elementor' ),
					'compact' => __( 'Compact line', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'auto_bg',
			array(
				'label'        => __( 'Colour changes with day and night', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'layout' => 'card' ),
			)
		);
		$this->add_control(
			'credit',
			array(
				'label'        => __( 'Show "Weather data by Open-Meteo.com"', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Open-Meteo is free to use when you credit it. The visitor\'s browser loads the weather from open-meteo.com.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Card', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'        => 'bg',
				'types'       => array( 'classic', 'gradient' ),
				'selector'    => '{{WRAPPER}} .lgae-weather',
				'description' => __( 'Turn off "Colour changes with day and night" to use your own background.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-weather' => '--lgae-text: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon accent colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-weather' => '--lgae-accent: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'pad',
			array(
				'label'      => __( 'Inner space', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lgae-weather' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 50 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-weather' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'max_width',
			array(
				'label'      => __( 'Largest width', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array(
						'min' => 200,
						'max' => 1200,
					),
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-weather' => 'max-width: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-weather',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'temp_type',
				'label'    => __( 'Temperature font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-weather__temp',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'place_type',
				'label'    => __( 'Place font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-weather__place',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$coords = 'coords' === $s['find'];
		$city   = trim( (string) $s['city'] );
		if ( ! $coords && '' === $city ) {
			return;
		}
		$name   = trim( (string) $s['name'] );
		$layout = 'compact' === $s['layout'] ? 'compact' : 'card';
		$opts   = array(
			'city'    => $coords ? '' : $city,
			'lat'     => $coords ? max( -90, min( 90, (float) $s['lat'] ) ) : null,
			'lon'     => $coords ? max( -180, min( 180, (float) $s['lon'] ) ) : null,
			'name'    => $name,
			'units'   => in_array( $s['units'], array( 'metric', 'imperial', 'mixed' ), true ) ? $s['units'] : 'metric',
			'details' => array_values( array_intersect( (array) $s['details'], array( 'feels', 'humidity', 'wind', 'highlow' ) ) ),
			'days'    => 'compact' === $layout ? 0 : max( 0, min( 7, (int) $s['days'] ) ),
			'lang'    => substr( get_locale(), 0, 2 ),
			'i18n'    => array(
				'feels'    => __( 'Feels like', 'laghavi-addons-for-elementor' ),
				'humidity' => __( 'Humidity', 'laghavi-addons-for-elementor' ),
				'wind'     => __( 'Wind', 'laghavi-addons-for-elementor' ),
				'high'     => __( 'High', 'laghavi-addons-for-elementor' ),
				'low'      => __( 'Low', 'laghavi-addons-for-elementor' ),
				'error'    => __( 'The weather could not be loaded right now.', 'laghavi-addons-for-elementor' ),
				'notfound' => __( 'This place was not found.', 'laghavi-addons-for-elementor' ),
				'codes'    => array(
					'clear'   => __( 'Clear sky', 'laghavi-addons-for-elementor' ),
					'mostly'  => __( 'Mostly clear', 'laghavi-addons-for-elementor' ),
					'partly'  => __( 'Partly cloudy', 'laghavi-addons-for-elementor' ),
					'cloudy'  => __( 'Cloudy', 'laghavi-addons-for-elementor' ),
					'fog'     => __( 'Fog', 'laghavi-addons-for-elementor' ),
					'drizzle' => __( 'Drizzle', 'laghavi-addons-for-elementor' ),
					'rain'    => __( 'Rain', 'laghavi-addons-for-elementor' ),
					'freeze'  => __( 'Freezing rain', 'laghavi-addons-for-elementor' ),
					'snow'    => __( 'Snow', 'laghavi-addons-for-elementor' ),
					'showers' => __( 'Rain showers', 'laghavi-addons-for-elementor' ),
					'snowsh'  => __( 'Snow showers', 'laghavi-addons-for-elementor' ),
					'storm'   => __( 'Thunderstorm', 'laghavi-addons-for-elementor' ),
				),
			),
		);
		$cls    = 'lgae-weather lgae-weather--' . $layout . ( 'card' === $layout && 'yes' === $s['auto_bg'] ? ' lgae-weather--auto' : '' );
		$show   = '' !== $name ? $name : ( $coords ? '' : $city );

		echo '<div class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		echo '<div class="lgae-weather__now" aria-live="polite" aria-busy="true">';
		echo '<span class="lgae-weather__icon" aria-hidden="true"></span>';
		echo '<div class="lgae-weather__main">';
		echo '<p class="lgae-weather__place">' . esc_html( $show ) . '</p>';
		echo '<p class="lgae-weather__temp"><span class="lgae-weather__skeleton"></span></p>';
		echo '<p class="lgae-weather__desc">' . esc_html__( 'Loading the weather…', 'laghavi-addons-for-elementor' ) . '</p>';
		echo '</div>';
		echo '<ul class="lgae-weather__details"></ul>';
		echo '</div>';
		if ( $opts['days'] ) {
			echo '<ul class="lgae-weather__days" aria-label="' . esc_attr__( 'Forecast', 'laghavi-addons-for-elementor' ) . '"></ul>';
		}
		if ( 'yes' === $s['credit'] ) {
			echo '<p class="lgae-weather__credit"><a href="https://open-meteo.com/" target="_blank" rel="noopener nofollow">' . esc_html__( 'Weather data by Open-Meteo.com', 'laghavi-addons-for-elementor' ) . '</a></p>';
		}
		echo '</div>';
	}
}
