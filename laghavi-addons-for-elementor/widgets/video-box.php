<?php
/**
 * Video Box: a YouTube, Vimeo or self-hosted video behind a cover image with a play button.
 * Nothing is loaded from the video service until the visitor clicks (privacy); plays inline or in a lightbox.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Css_Filter;

/**
 * Video Box widget.
 */
class LGAE_Widget_Video_Box extends LGAE_Widget {

	const LGAE_KEY = 'video-box';

	/**
	 * Panel icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-youtube';
	}

	/**
	 * YouTube video id from a link.
	 *
	 * @param string $url Link.
	 * @return string
	 */
	public static function youtube_id( $url ) {
		if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~', (string) $url, $m ) ) {
			return $m[1];
		}
		return preg_match( '~^[A-Za-z0-9_-]{11}$~', trim( (string) $url ) ) ? trim( (string) $url ) : '';
	}

	/**
	 * Vimeo video id (and private hash) from a link.
	 *
	 * @param string $url Link.
	 * @return array id, hash.
	 */
	public static function vimeo_id( $url ) {
		if ( preg_match( '~vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d+)(?:/([a-f0-9]+))?~i', (string) $url, $m ) ) {
			return array( $m[1], isset( $m[2] ) ? $m[2] : '' );
		}
		return array( '', '' );
	}

	/**
	 * Build the player address. Returns '' when the link is not usable.
	 *
	 * @param string $type    youtube|vimeo|hosted.
	 * @param string $url     Link (or file address for hosted).
	 * @param array  $args    start (seconds), mute, loop, controls, privacy, api (bool: allow the page to listen to play/pause).
	 * @return string
	 */
	public static function embed_url( $type, $url, $args ) {
		$start = isset( $args['start'] ) ? max( 0, (int) $args['start'] ) : 0;
		if ( 'youtube' === $type ) {
			$id = self::youtube_id( $url );
			if ( '' === $id ) {
				return '';
			}
			$q = array(
				'autoplay'       => 1,
				'rel'            => 0,
				'playsinline'    => 1,
				'modestbranding' => 1,
			);
			if ( $start ) {
				$q['start'] = $start;
			}
			if ( ! empty( $args['mute'] ) ) {
				$q['mute'] = 1;
			}
			if ( ! empty( $args['loop'] ) ) {
				$q['loop']     = 1;
				$q['playlist'] = $id;
			}
			if ( isset( $args['controls'] ) && ! $args['controls'] ) {
				$q['controls'] = 0;
			}
			if ( ! empty( $args['api'] ) ) {
				$q['enablejsapi'] = 1;
			}
			$host = empty( $args['privacy'] ) ? 'https://www.youtube.com' : 'https://www.youtube-nocookie.com';
			return add_query_arg( $q, $host . '/embed/' . $id );
		}
		if ( 'vimeo' === $type ) {
			list( $id, $hash ) = self::vimeo_id( $url );
			if ( '' === $id ) {
				return '';
			}
			$q = array(
				'autoplay' => 1,
				'dnt'      => 1,
			);
			if ( '' !== $hash ) {
				$q['h'] = $hash;
			}
			if ( ! empty( $args['mute'] ) ) {
				$q['muted'] = 1;
			}
			if ( ! empty( $args['loop'] ) ) {
				$q['loop'] = 1;
			}
			if ( isset( $args['controls'] ) && ! $args['controls'] ) {
				$q['controls'] = 0;
			}
			if ( ! empty( $args['api'] ) ) {
				$q['api'] = 1;
			}
			return add_query_arg( $q, 'https://player.vimeo.com/video/' . $id ) . ( $start ? '#t=' . $start . 's' : '' );
		}
		$url = esc_url_raw( (string) $url, array( 'http', 'https' ) );
		return '' === $url ? '' : $url . ( $start ? '#t=' . $start : '' );
	}

	/**
	 * Shared video source controls (also used by the Sticky Video widget).
	 *
	 * @param \Elementor\Widget_Base $w Widget.
	 */
	public static function source_controls( $w ) {
		$w->add_control(
			'type',
			array(
				'label'   => __( 'Video from', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'youtube',
				'options' => array(
					'youtube' => 'YouTube',
					'vimeo'   => 'Vimeo',
					'hosted'  => __( 'Media library or file link', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$w->add_control(
			'youtube_url',
			array(
				'label'       => __( 'YouTube link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'input_type'  => 'url',
				'default'     => 'https://www.youtube.com/watch?v=XHOmBV4js_E',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'type' => 'youtube' ),
			)
		);
		$w->add_control(
			'vimeo_url',
			array(
				'label'       => __( 'Vimeo link', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'input_type'  => 'url',
				'default'     => 'https://vimeo.com/235215203',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
				'condition'   => array( 'type' => 'vimeo' ),
			)
		);
		$w->add_control(
			'hosted',
			array(
				'label'       => __( 'Video file', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'media_types' => array( 'video' ),
				'condition'   => array( 'type' => 'hosted' ),
			)
		);
		$w->add_control(
			'hosted_url',
			array(
				'label'       => __( 'Or a link to an MP4/WebM file', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'input_type'  => 'url',
				'label_block' => true,
				'placeholder' => 'https://example.com/video.mp4',
				'condition'   => array( 'type' => 'hosted' ),
			)
		);
		$w->add_control(
			'start',
			array(
				'label'       => __( 'Start at (seconds)', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( 'Optional.', 'laghavi-addons-for-elementor' ),
			)
		);
		$w->add_control(
			'mute',
			array(
				'label'        => __( 'Start without sound', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$w->add_control(
			'loop',
			array(
				'label'        => __( 'Loop', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
			)
		);
		$w->add_control(
			'controls',
			array(
				'label'        => __( 'Player controls', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$w->add_control(
			'privacy',
			array(
				'label'        => __( 'YouTube privacy mode (no cookies)', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
				'condition'    => array( 'type' => 'youtube' ),
			)
		);
	}

	/**
	 * The player address and link for the current settings.
	 *
	 * @param array $s   Settings.
	 * @param bool  $api Whether the page listens to play and pause.
	 * @return string
	 */
	public static function src_for( $s, $api = false ) {
		$type = in_array( $s['type'], array( 'youtube', 'vimeo', 'hosted' ), true ) ? $s['type'] : 'youtube';
		if ( 'hosted' === $type ) {
			$url = '';
			if ( ! empty( $s['hosted']['id'] ) ) {
				$url = (string) wp_get_attachment_url( (int) $s['hosted']['id'] );
			}
			if ( '' === $url && ! empty( $s['hosted']['url'] ) ) {
				$url = $s['hosted']['url'];
			}
			if ( '' === $url ) {
				$url = (string) $s['hosted_url'];
			}
		} else {
			$url = (string) $s[ $type . '_url' ];
		}
		return self::embed_url(
			$type,
			$url,
			array(
				'start'    => (int) $s['start'],
				'mute'     => 'yes' === $s['mute'],
				'loop'     => 'yes' === $s['loop'],
				'controls' => 'yes' === $s['controls'],
				'privacy'  => 'yes' === $s['privacy'],
				'api'      => $api,
			)
		);
	}

	/**
	 * Inline SVG play icon.
	 *
	 * @return string
	 */
	public static function play_svg() {
		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.6-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z" fill="currentColor"/></svg>';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {

		/* ---------- Content: video ---------- */
		$this->start_controls_section( 'section_video', array( 'label' => __( 'Video', 'laghavi-addons-for-elementor' ) ) );
		self::source_controls( $this );
		$this->add_control(
			'open',
			array(
				'label'     => __( 'Play the video', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'inline',
				'separator' => 'before',
				'options'   => array(
					'inline'   => __( 'In place of the cover', 'laghavi-addons-for-elementor' ),
					'lightbox' => __( 'In a lightbox', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'ratio',
			array(
				'label'       => __( 'Shape', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '16 / 9',
				'options'     => array(
					'16 / 9' => '16:9',
					'21 / 9' => '21:9',
					'4 / 3'  => '4:3',
					'3 / 2'  => '3:2',
					'1 / 1'  => '1:1',
					'9 / 16' => __( '9:16 (upright)', 'laghavi-addons-for-elementor' ),
				),
				'render_type' => 'template',
				'selectors'   => array( '{{WRAPPER}} .lgae-video-box' => '--lgae-ratio: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Content: cover ---------- */
		$this->start_controls_section( 'section_cover', array( 'label' => __( 'Cover', 'laghavi-addons-for-elementor' ) ) );
		$this->add_control(
			'cover',
			array(
				'label'   => __( 'Cover image', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => LGAE_URL . 'assets/img/media-cover.svg' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'yt_thumb',
			array(
				'label'        => __( 'Use the YouTube picture when there is no cover', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'return_value' => 'yes',
				'description'  => __( 'The picture is then loaded from YouTube before the visitor clicks.', 'laghavi-addons-for-elementor' ),
				'condition'    => array( 'type' => 'youtube' ),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Watch the story', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'subtitle',
			array(
				'label'       => __( 'Small text', 'laghavi-addons-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( '2 minutes', 'laghavi-addons-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'text_place',
			array(
				'label'   => __( 'Text position', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'below-icon',
				'options' => array(
					'below-icon'  => __( 'Under the play button', 'laghavi-addons-for-elementor' ),
					'bottom-left' => __( 'Bottom left', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'icon_style',
			array(
				'label'   => __( 'Play button', 'laghavi-addons-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'circle',
				'options' => array(
					'circle' => __( 'Filled circle', 'laghavi-addons-for-elementor' ),
					'ring'   => __( 'Glass circle with ring', 'laghavi-addons-for-elementor' ),
					'plain'  => __( 'Icon only', 'laghavi-addons-for-elementor' ),
				),
			)
		);
		$this->add_control(
			'pulse',
			array(
				'label'        => __( 'Pulse around the play button', 'laghavi-addons-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();

		/* ---------- Style: box ---------- */
		$this->start_controls_section(
			'section_box_style',
			array(
				'label' => __( 'Box', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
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
					'size' => 16,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-video-box' => '--lgae-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'shade',
			array(
				'label'     => __( 'Shade over the cover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17,24,39,0.35)',
				'selectors' => array( '{{WRAPPER}} .lgae-video-box' => '--lgae-shade: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'shade_hover',
			array(
				'label'     => __( 'Shade on hover', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(17,24,39,0.5)',
				'selectors' => array( '{{WRAPPER}} .lgae-video-box' => '--lgae-shade-hover: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => '{{WRAPPER}} .lgae-video-box',
			)
		);
		$this->add_group_control(
			Group_Control_Css_Filter::get_type(),
			array(
				'name'     => 'cover_filter',
				'selector' => '{{WRAPPER}} .lgae-video-box__img',
			)
		);
		$this->add_control(
			'lb_bg',
			array(
				'label'     => __( 'Lightbox background', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => 'rgba(10,12,20,0.92)',
				'selectors' => array( '{{WRAPPER}} .lgae-video-box' => '--lgae-lb-bg: {{VALUE}};' ),
				'condition' => array( 'open' => 'lightbox' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: play button ---------- */
		$this->start_controls_section(
			'section_icon_style',
			array(
				'label' => __( 'Play button', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Size', 'laghavi-addons-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 30,
						'max' => 160,
					),
				),
				'default'    => array(
					'size' => 80,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .lgae-video-box' => '--lgae-icon: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .lgae-video-box' => '--lgae-icon-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_bg',
			array(
				'label'     => __( 'Circle colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#e2156b',
				'selectors' => array( '{{WRAPPER}} .lgae-video-box' => '--lgae-icon-bg: {{VALUE}};' ),
				'condition' => array( 'icon_style!' => 'plain' ),
			)
		);
		$this->end_controls_section();

		/* ---------- Style: text ---------- */
		$this->start_controls_section(
			'section_text_style',
			array(
				'label' => __( 'Title and small text', 'laghavi-addons-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Title colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-video-box__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_type',
				'label'    => __( 'Title font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-video-box__title',
			)
		);
		$this->add_control(
			'sub_color',
			array(
				'label'     => __( 'Small text colour', 'laghavi-addons-for-elementor' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lgae-video-box__sub' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sub_type',
				'label'    => __( 'Small text font', 'laghavi-addons-for-elementor' ),
				'selector' => '{{WRAPPER}} .lgae-video-box__sub',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$src  = self::src_for( $s );
		$type = in_array( $s['type'], array( 'youtube', 'vimeo', 'hosted' ), true ) ? $s['type'] : 'youtube';
		if ( '' === $src ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="lgae-video-box__empty">' . esc_html__( 'Add a valid video link.', 'laghavi-addons-for-elementor' ) . '</p>';
			}
			return;
		}
		$title = trim( (string) $s['title'] );
		$sub   = trim( (string) $s['subtitle'] );
		$style = in_array( $s['icon_style'], array( 'circle', 'ring', 'plain' ), true ) ? $s['icon_style'] : 'circle';
		$place = 'bottom-left' === $s['text_place'] ? 'bottom-left' : 'below-icon';
		$open  = 'lightbox' === $s['open'] ? 'lightbox' : 'inline';
		$opts  = array(
			'src'   => $src,
			'type'  => $type,
			'open'  => $open,
			'ratio' => (string) $s['ratio'],
			'title' => '' !== $title ? $title : __( 'Video', 'laghavi-addons-for-elementor' ),
			'close' => __( 'Close the video', 'laghavi-addons-for-elementor' ),
		);

		$cover = '';
		$cid   = isset( $s['cover']['id'] ) ? (int) $s['cover']['id'] : 0;
		if ( $cid ) {
			$cover = (string) wp_get_attachment_image(
				$cid,
				'large',
				false,
				array(
					'class'   => 'lgae-video-box__img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
		}
		if ( '' === $cover ) {
			$url = ! empty( $s['cover']['url'] ) ? $s['cover']['url'] : '';
			if ( '' === $url && 'youtube' === $type && 'yes' === $s['yt_thumb'] ) {
				$url = 'https://i.ytimg.com/vi/' . self::youtube_id( $s['youtube_url'] ) . '/hqdefault.jpg';
			}
			if ( '' !== $url ) {
				$cover = '<img class="lgae-video-box__img" src="' . esc_url( $url ) . '" alt="" loading="lazy" />';
			}
		}

		$cls = 'lgae-video-box lgae-video-box--' . $open . ' lgae-video-box--icon-' . $style . ' lgae-video-box--text-' . $place . ( 'yes' === $s['pulse'] ? ' lgae-video-box--pulse' : '' );
		/* translators: %s: video title. */
		$label = sprintf( __( 'Play video: %s', 'laghavi-addons-for-elementor' ), $opts['title'] );
		echo '<div class="' . esc_attr( $cls ) . '" data-lgae="' . esc_attr( wp_json_encode( $opts ) ) . '">';
		echo '<button type="button" class="lgae-video-box__cover" aria-label="' . esc_attr( $label ) . '"' . ( 'lightbox' === $open ? ' aria-haspopup="dialog"' : '' ) . '>';
		echo $cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by wp_get_attachment_image() or escaped above.
		echo '<span class="lgae-video-box__inner">';
		echo '<span class="lgae-video-box__play">' . self::play_svg() . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		if ( '' !== $title || '' !== $sub ) {
			echo '<span class="lgae-video-box__text">';
			if ( '' !== $title ) {
				echo '<span class="lgae-video-box__title">' . esc_html( $title ) . '</span>';
			}
			if ( '' !== $sub ) {
				echo '<span class="lgae-video-box__sub">' . esc_html( $sub ) . '</span>';
			}
			echo '</span>';
		}
		echo '</span></button>';
		echo '</div>';
	}
}
