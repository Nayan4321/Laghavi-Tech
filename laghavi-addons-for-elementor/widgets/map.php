<?php
/**
 * Map: a Google Maps embed by address, no API key. Can wait for a click before anything is loaded
 * from Google (privacy), with height, zoom, map type and a greyscale look.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;

/**
 * Map widget.
 */
class LGAE_Widget_Map extends LGAE_Widget {

	const LGAE_KEY = 'map';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-google-maps';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content ---------- */
		$this->start_controls_section( 'section_map', array( 'label' => __( 'Map', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'address',
			array(
				'label'       => __( 'Address or place', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => 'London Eye, London',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'A street address, a place name or coordinates such as 51.5033,-0.1196.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'zoom',
			array(
				'label'   => __( 'Zoom', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SLIDER,
				'range'   => array(
					'px' => array(
						'min' => 1,
						'max' => 20,
					),
				),
				'default' => array( 'size' => 14 ),
			)
		);
		$this->add_control(
			'maptype',
			array(
				'label'   => __( 'Map type', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'm',
				'options' => array(
					'm' => __( 'Road map', 'laghavi-addons-for-elementor' ),
					'k' => __( 'Satellite', 'laghavi-addons-for-elementor' ),
					'h' => __( 'Satellite with labels', 'laghavi-addons-for-elementor' ),
					'p' => __( 'Terrain', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_responsive_control(
			'height',
			array(
				'label'          => __( 'Height', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', 'vh' ),
				'range'          => array(
					'px' => array(
						'min' => 120,
						'max' => 1000,
					),
				),
				'default'        => array(
					'size' => 420,
					'unit' => 'px',
				),
				'mobile_default' => array(
					'size' => 320,
					'unit' => 'px',
				),
				'selectors'      => array( '{{WRAPPER}} .lgae-map' => '--lgae-h: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'directions',
			array(
				'label'        => __( 'Show an "Open in Google Maps" link', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'directions_text',
			array(
				'label'     => __( 'Link text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Get directions', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'directions' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: privacy ---------- */
		$this->start_controls_section( 'section_privacy', array( 'label' => __( 'Privacy', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'click_load',
			array(
				'label'        => __( 'Load the map only after a click', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'description'  => __( 'Nothing is sent to Google until the visitor agrees by clicking.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->add_control(
			'notice',
			array(
				'label'     => __( 'Notice', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXTAREA,
				'rows'      => 2,
				'default'   => __( 'The map is provided by Google. Loading it sends data, such as your IP address, to Google.', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'click_load' => 'yes' ),
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Button text', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load the map', 'laghavi-addons-for-elementor' ),
				'condition' => array( 'click_load' => 'yes' ),
			)
		);
		$this->add_control(
			'placeholder',
			array(
				'label'       => __( 'Background picture', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Optional, for example a screenshot of the map.', 'laghavi-addons-for-elementor' ),
				'condition'   => array( 'click_load' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Map', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'grey',
			array(
				'label'      => __( 'Greyscale', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array(
					'%' => array(
						'min' => 0,
						'max' => 100,
					),
				),
				'default'    => array(
					'size' => 0,
					'unit' => '%',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-map' => '--lgae-grey: {{SIZE}}%;' ),
			)
		);
		$this->add_control(
			'grey_hover',
			array(
				'label'        => __( 'Full colour on hover', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'prefix_class' => 'lgae-map-colour-hover-',
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'filter',
				'label'    => __( 'More filters', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-map__frame iframe',
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 60 ) ),
				'default'    => array(
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-map' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-map__frame',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'section_consent_style',
			array(
				'label'     => __( 'Click-to-load box', 'laghavi-addons-for-elementor' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'click_load' => 'yes' ),
			)
		);
		$this->add_control(
			'consent_bg',
			array(
				'label'     => __( 'Background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e8edf3',
				'selectors' => array( '{{WRAPPER}} .lgae-map' => '--lgae-consent-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'consent_color',
			array(
				'label'     => __( 'Text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#374151',
				'selectors' => array( '{{WRAPPER}} .lgae-map' => '--lgae-consent-color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'consent_type',
				'selector' => '{{WRAPPER}} .lgae-map__notice',
			)
		);
		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Button text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-map' => '--lgae-btn-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Button colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-map' => '--lgae-btn-bg: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s       = $this->get_settings_for_display();
		$address = trim( (string) $s['address'] );
		if ( '' === $address ) {
			return;
		}
		$zoom = isset( $s['zoom']['size'] ) ? max( 1, min( 20, (int) $s['zoom']['size'] ) ) : 14;
		$type = in_array( $s['maptype'], array( 'm', 'k', 'h', 'p' ), true ) ? $s['maptype'] : 'm';
		$src  = add_query_arg(
			array(
				'q'      => rawurlencode( $address ),
				't'      => $type,
				'z'      => $zoom,
				'output' => 'embed',
				'iwloc'  => 'near',
			),
			'https://maps.google.com/maps'
		);
		/* translators: %s: address. */
		$title = sprintf( __( 'Map of %s', 'laghavi-addons-for-elementor' ), $address );
		$lazy  = 'yes' === $s['click_load'];

		echo '<div class="lgae-map">';
		echo '<div class="lgae-map__frame" data-src="' . esc_url( $src ) . '" data-title="' . esc_attr( $title ) . '">';
		if ( $lazy ) {
			$bg = '';
			if ( ! empty( $s['placeholder']['id'] ) ) {
				$bg = (string) wp_get_attachment_image_url( (int) $s['placeholder']['id'], 'large' );
			} elseif ( ! empty( $s['placeholder']['url'] ) ) {
				$bg = $s['placeholder']['url'];
			}
			echo '<div class="lgae-map__consent' . ( '' !== $bg ? ' has-image' : '' ) . '">';
			if ( '' !== $bg ) {
				echo '<img class="lgae-map__bg" src="' . esc_url( $bg ) . '" alt="" loading="lazy" />';
			}
			echo '<div class="lgae-map__consent-inner">';
			echo '<svg class="lgae-map__pin" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z" fill="currentColor"/></svg>';
			echo '<p class="lgae-map__address">' . esc_html( $address ) . '</p>';
			if ( '' !== trim( (string) $s['notice'] ) ) {
				echo '<p class="lgae-map__notice">' . esc_html( $s['notice'] ) . '</p>';
			}
			$btn = '' !== trim( (string) $s['button_text'] ) ? $s['button_text'] : __( 'Load the map', 'laghavi-addons-for-elementor' );
			echo '<button type="button" class="lgae-map__load">' . esc_html( $btn ) . '</button>';
			echo '</div></div>';
		} else {
			echo '<iframe src="' . esc_url( $src ) . '" title="' . esc_attr( $title ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>';
		}
		echo '</div>';
		if ( 'yes' === $s['directions'] ) {
			$link = add_query_arg(
				array(
					'api'         => 1,
					'destination' => rawurlencode( $address ),
				),
				'https://www.google.com/maps/dir/'
			);
			$text = '' !== trim( (string) $s['directions_text'] ) ? $s['directions_text'] : __( 'Get directions', 'laghavi-addons-for-elementor' );
			echo '<p class="lgae-map__dir"><a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a></p>';
		}
		echo '</div>';
	}
}
