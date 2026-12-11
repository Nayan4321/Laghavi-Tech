<?php
/**
 * Sticky Video: a YouTube, Vimeo or self-hosted video that floats in a corner of the screen
 * when the visitor scrolls past it while it plays. Has a close button; loads the player only after a click.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/video-box.php';

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;

/**
 * Sticky Video widget.
 */
class LGAE_Widget_Sticky_Video extends LGAE_Widget {

	const LGAE_KEY = 'sticky-video';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-video-playlist';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content: video ---------- */
		$this->start_controls_section( 'section_video', array( 'label' => __( 'Video', 'laghavi-addons-for-elementor' ) ) );
		LGAE_Widget_Video_Box::source_controls( $this );
		$this->add_control(
			'ratio',
			array(
				'label'     => __( 'Shape', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '16 / 9',
				'separator' => 'before',
				'options'   => array(
					'16 / 9' => '16:9',
					'21 / 9' => '21:9',
					'4 / 3'  => '4:3',
					'1 / 1'  => '1:1',
				),
				'selectors' => array( '{{WRAPPER}} .lgae-sticky-video' => '--lgae-ratio: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cover',
			array(
				'label'       => __( 'Cover image', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'default'     => array( 'url' => LGAE_URL . 'assets/img/media-cover.svg' ),
				'dynamic'     => array( 'active' => true ),
				'description' => __( 'Shown until the visitor clicks play. Nothing is loaded from the video service before that.', 'laghavi-addons-for-elementor' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: sticky ---------- */
		$this->start_controls_section( 'section_sticky', array( 'label' => __( 'Floating player', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'sticky',
			array(
				'label'        => __( 'Float when scrolled past while playing', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'corner',
			array(
				'label'     => __( 'Corner', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'bottom-right',
				'options'   => array(
					'bottom-right' => __( 'Bottom right', 'laghavi-addons-for-elementor' ),
					'bottom-left'  => __( 'Bottom left', 'laghavi-addons-for-elementor' ),
					'top-right'    => __( 'Top right', 'laghavi-addons-for-elementor' ),
					'top-left'     => __( 'Top left', 'laghavi-addons-for-elementor' ),
				),
				'condition' => array( 'sticky' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'float_width',
			array(
				'label'          => __( 'Floating width', 'laghavi-addons-for-elementor' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', 'vw' ),
				'range'          => array(
					'px' => array(
						'min' => 160,
						'max' => 800,
					),
				),
				'default'        => array(
					'size' => 360,
					'unit' => 'px',
				),
				'mobile_default' => array(
					'size' => 240,
					'unit' => 'px',
				),
				'selectors'      => array( '{{WRAPPER}} .lgae-sticky-video' => '--lgae-float-w: {{SIZE}}{{UNIT}};' ),
				'condition'      => array( 'sticky' => 'yes' ),
			)
		);
		$this->add_responsive_control(
			'float_offset',
			array(
				'label'      => __( 'Distance from the edge', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 120 ) ),
				'default'    => array(
					'size' => 20,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-sticky-video' => '--lgae-float-gap: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'sticky' => 'yes' ),
			)
		);
		$this->add_control(
			'mobile',
			array(
				'label'        => __( 'Float on phones too', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'sticky' => 'yes' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Player', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'radius',
			array(
				'label'      => __( 'Corner roundness', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'max' => 40 ) ),
				'default'    => array(
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-sticky-video' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'float_shadow',
				'label'    => __( 'Shadow while floating', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-sticky-video.is-stuck .lgae-sticky-video__frame',
			)
		);
		$this->add_control(
			'icon_size',
			array(
				'label'      => __( 'Play button size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 30,
						'max' => 140,
					),
				),
				'default'    => array(
					'size' => 72,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-sticky-video' => '--lgae-icon: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Play icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-sticky-video' => '--lgae-icon-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Play button colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-sticky-video' => '--lgae-icon-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'close_bg',
			array(
				'label'     => __( 'Close button colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#111827',
				'selectors' => array( '{{WRAPPER}} .lgae-sticky-video' => '--lgae-close-bg: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$src  = LGAE_Widget_Video_Box::src_for( $s, true );
		$type = in_array( $s['type'], array( 'youtube', 'vimeo', 'hosted' ), true ) ? $s['type'] : 'youtube';
		if ( '' === $src ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="lgae-sticky-video__empty">' . esc_html__( 'Add a valid video link.', 'laghavi-addons-for-elementor' ) . '</p>';
			}
			return;
		}
		$corner = in_array( $s['corner'], array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' ), true ) ? $s['corner'] : 'bottom-right';
		$opts   = array(
			'src'    => $src,
			'type'   => $type,
			'sticky' => 'yes' === $s['sticky'],
			'mobile' => 'yes' === $s['mobile'],
			'title'  => __( 'Video', 'laghavi-addons-for-elementor' ),
		);
		$cover  = '';
		$cid    = isset( $s['cover']['id'] ) ? (int) $s['cover']['id'] : 0;
		if ( $cid ) {
			$cover = (string) wp_get_attachment_image(
				$cid,
				'large',
				false,
				array(
					'class'   => 'lgae-sticky-video__img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
		}
		if ( '' === $cover && ! empty( $s['cover']['url'] ) ) {
			$cover = '<img class="lgae-sticky-video__img" src="' . esc_url( $s['cover']['url'] ) . '" alt="" loading="lazy" />';
		}
		echo '<div class="lgae-sticky-video lgae-sticky-video--' . esc_attr( $corner ) . '" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		echo '<div class="lgae-sticky-video__frame">';
		echo '<button type="button" class="lgae-sticky-video__cover" aria-label="' . esc_attr__( 'Play the video', 'laghavi-addons-for-elementor' ) . '">';
		echo $cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wp_get_attachment_image() or escaped above.
		echo '<span class="lgae-sticky-video__play">' . LGAE_Widget_Video_Box::play_svg() . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		echo '</button>';
		echo '<button type="button" class="lgae-sticky-video__close" aria-label="' . esc_attr__( 'Close the floating video', 'laghavi-addons-for-elementor' ) . '" hidden><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg></button>';
		echo '</div></div>';
	}
}
