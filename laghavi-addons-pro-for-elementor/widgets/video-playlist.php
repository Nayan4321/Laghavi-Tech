<?php
/**
 * Video Playlist: a player with a list of videos (YouTube, Vimeo or your own files) beside or below it,
 * with sections, thumbnails and durations. Nothing is loaded from YouTube or Vimeo until the visitor
 * presses play (YouTube's privacy-enhanced domain and Vimeo's "do not track" are used).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/creative-a-helpers.php';

use Elementor\Controls_Manager;
use Elementor\Repeater;

/**
 * Video Playlist widget.
 */
class LGAEP_Widget_Video_Playlist extends LGAE_Widget {

	use LGAEP_Creative_A;

	const LGAE_KEY = 'video-playlist';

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
		$this->start_controls_section( 'section_videos', array( 'label' => __( 'Videos', 'laghavi-addons-pro-for-elementor' ) ) );
		$r = new Repeater();
		$r->add_control(
			'section',
			array(
				'label'       => __( 'Start a new section here (heading)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'description' => __( 'Leave empty to keep the video in the section above.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$r->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'laghavi-addons-pro-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'youtube',
				'options' => array(
					'youtube' => 'YouTube',
					'vimeo'   => 'Vimeo',
					'hosted'  => __( 'Video file', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
		$r->add_control(
			'url',
			array(
				'label'       => __( 'Video link', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'placeholder' => 'https://www.youtube.com/watch?v=…',
				'condition'   => array( 'source!' => 'hosted' ),
			)
		);
		$r->add_control(
			'file',
			array(
				'label'      => __( 'Video file', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::MEDIA,
				'media_type' => 'video',
				'condition'  => array( 'source' => 'hosted' ),
			)
		);
		$r->add_control(
			'title',
			array(
				'label'       => __( 'Title', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Video title', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$r->add_control(
			'duration',
			array(
				'label'       => __( 'Length (shown as written, such as 4:20)', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
			)
		);
		$r->add_control(
			'desc',
			array(
				'label' => __( 'Short description', 'laghavi-addons-pro-for-elementor' ),
				'type'  => Controls_Manager::TEXTAREA,
				'rows'  => 2,
			)
		);
		$r->add_control(
			'thumb',
			array(
				'label'       => __( 'Thumbnail', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Shown in the list and on the player before it starts. No picture is fetched from YouTube or Vimeo.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$this->add_control(
			'videos',
			array(
				'label'       => __( 'Videos', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array(
					array(
						'section'  => __( 'Part 1: Short films', 'laghavi-addons-pro-for-elementor' ),
						'url'      => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
						'title'    => 'Big Buck Bunny',
						'duration' => '10:34',
						'desc'     => __( 'An open movie by the Blender Foundation (CC BY).', 'laghavi-addons-pro-for-elementor' ),
						'thumb'    => array( 'url' => self::lgaep_sample( 'video-1' ) ),
					),
					array(
						'url'      => 'https://www.youtube.com/watch?v=eRsGyueVLvQ',
						'title'    => 'Sintel',
						'duration' => '14:48',
						'desc'     => __( 'An open movie by the Blender Foundation (CC BY).', 'laghavi-addons-pro-for-elementor' ),
						'thumb'    => array( 'url' => self::lgaep_sample( 'video-2' ) ),
					),
					array(
						'section'  => __( 'Part 2: Science fiction', 'laghavi-addons-pro-for-elementor' ),
						'url'      => 'https://www.youtube.com/watch?v=R6MlUcmOul8',
						'title'    => 'Tears of Steel',
						'duration' => '12:14',
						'desc'     => __( 'An open movie by the Blender Foundation (CC BY).', 'laghavi-addons-pro-for-elementor' ),
						'thumb'    => array( 'url' => self::lgaep_sample( 'video-3' ) ),
					),
				),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->add_control(
			'list_title',
			array(
				'label'       => __( 'Playlist heading', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Playlist', 'laghavi-addons-pro-for-elementor' ),
				'label_block' => true,
				'separator'   => 'before',
			)
		);
		$this->lgaep_switch( 'show_count', __( 'Show the number of videos', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_switch( 'show_thumbs', __( 'Thumbnails in the list', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_switch( 'show_numbers', __( 'Numbers in the list', 'laghavi-addons-pro-for-elementor' ), '' );
		$this->lgaep_switch( 'show_info', __( 'Title and description under the player', 'laghavi-addons-pro-for-elementor' ) );
		$this->lgaep_switch( 'autonext', __( 'Play the next video when one ends (video files only)', 'laghavi-addons-pro-for-elementor' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Layout', 'laghavi-addons-pro-for-elementor' ) ) );
		$this->lgaep_select(
			'position',
			__( 'Playlist position', 'laghavi-addons-pro-for-elementor' ),
			array(
				'right'  => __( 'Right of the player', 'laghavi-addons-pro-for-elementor' ),
				'left'   => __( 'Left of the player', 'laghavi-addons-pro-for-elementor' ),
				'bottom' => __( 'Below the player', 'laghavi-addons-pro-for-elementor' ),
			),
			'right',
			array( 'description' => __( 'On phones the playlist is always below.', 'laghavi-addons-pro-for-elementor' ) )
		);
		$this->lgaep_slider( 'list_w', __( 'Playlist width', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-vp' => '--lgaep-vp-list-w: {{SIZE}}{{UNIT}};' ), 700, null, array( 'px', '%' ), array( 'condition' => array( 'position!' => 'bottom' ) ) );
		$this->lgaep_slider( 'list_h', __( 'Most playlist height when below', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-vp' => '--lgaep-vp-list-h: {{SIZE}}{{UNIT}};' ), 1000 );
		$this->lgaep_select(
			'ratio',
			__( 'Player shape', 'laghavi-addons-pro-for-elementor' ),
			array(
				'16 / 9' => '16:9',
				'4 / 3'  => '4:3',
				'21 / 9' => '21:9',
				'1 / 1'  => __( 'Square', 'laghavi-addons-pro-for-elementor' ),
				'9 / 16' => __( 'Upright 9:16', 'laghavi-addons-pro-for-elementor' ),
			),
			'16 / 9',
			array( 'selectors' => array( '{{WRAPPER}} .lgaep-vp' => '--lgaep-vp-ratio: {{VALUE}};' ) )
		);
		$this->end_controls_section();

		/* ---------- Style ---------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Player and playlist', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$sel = '{{WRAPPER}} .lgaep-vp';
		$this->lgaep_slider( 'radius', __( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-vp-r: {{SIZE}}{{UNIT}};' ), 40 );
		$this->lgaep_colour( 'play_bg', __( 'Play button colour', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-vp-play: {{VALUE}};' ) );
		$this->lgaep_colour( 'list_bg', __( 'Playlist background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-vp-bg: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_colour( 'list_text', __( 'Playlist text', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-vp-text: {{VALUE}};' ) );
		$this->lgaep_colour( 'hover_bg', __( 'Video background on hover', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-vp-hover: {{VALUE}};' ) );
		$this->lgaep_colour( 'active_bg', __( 'Current video background', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-vp-active: {{VALUE}};' ) );
		$this->lgaep_colour( 'accent', __( 'Current video marker', 'laghavi-addons-pro-for-elementor' ), array( $sel => '--lgaep-vp-accent: {{VALUE}};' ) );
		$this->lgaep_type( 'item_type', __( 'Video title font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-vp__name', array( 'separator' => 'before' ) );
		$this->lgaep_type( 'section_type', __( 'Section heading font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-vp__section' );
		$this->lgaep_colour( 'info_color', __( 'Title under the player colour', 'laghavi-addons-pro-for-elementor' ), array( '{{WRAPPER}} .lgaep-vp__info' => 'color: {{VALUE}};' ), array( 'separator' => 'before' ) );
		$this->lgaep_type( 'info_type', __( 'Title under the player font', 'laghavi-addons-pro-for-elementor' ), '{{WRAPPER}} .lgaep-vp__now' );
		$this->end_controls_section();
	}

	/**
	 * What to embed for one video.
	 *
	 * @param array $v Repeater item.
	 * @return array type (youtube|vimeo|hosted), id, hash, src. Empty type when the link is not understood.
	 */
	private static function parse( $v ) {
		$source = isset( $v['source'] ) ? $v['source'] : 'youtube';
		if ( 'hosted' === $source ) {
			$src = ! empty( $v['file']['url'] ) ? $v['file']['url'] : '';
			return array(
				'type' => $src ? 'hosted' : '',
				'src'  => $src,
			);
		}
		$url = isset( $v['url'] ) ? trim( (string) $v['url'] ) : '';
		if ( 'vimeo' === $source ) {
			if ( preg_match( '#vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d+)(?:/([0-9a-f]+))?#i', $url, $m ) ) {
				$hash = isset( $m[2] ) ? $m[2] : '';
				if ( ! $hash && preg_match( '#[?&]h=([0-9a-f]+)#i', $url, $h ) ) {
					$hash = $h[1];
				}
				return array(
					'type' => 'vimeo',
					'id'   => $m[1],
					'hash' => $hash,
				);
			}
			return array( 'type' => '' );
		}
		if ( preg_match( '#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})#', $url, $m ) || preg_match( '#^([A-Za-z0-9_-]{11})$#', $url, $m ) ) {
			return array(
				'type' => 'youtube',
				'id'   => $m[1],
			);
		}
		return array( 'type' => '' );
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s      = $this->get_settings_for_display();
		$videos = isset( $s['videos'] ) && is_array( $s['videos'] ) ? $s['videos'] : array();
		$list   = array();
		foreach ( $videos as $v ) {
			$p = self::parse( $v );
			if ( '' === $p['type'] ) {
				continue;
			}
			$list[] = array( $v, $p );
		}
		if ( ! $list ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="lgaep-vp__empty">' . esc_html__( 'Add a YouTube or Vimeo link, or a video file.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
			}
			return;
		}
		$pos   = $this->lgaep_pick( $s, 'position', array( 'right', 'left', 'bottom' ) );
		$first = $list[0][0];
		$data  = array(
			'next' => 'yes' === $s['autonext'],
			/* translators: %s: video title. */
			'play' => __( 'Play: %s', 'laghavi-addons-pro-for-elementor' ),
		);
		echo '<div class="lgaep-vp lgaep-vp--' . esc_attr( $pos ) . '" data-lgaep-vp="' . esc_attr( wp_json_encode( $data ) ) . '">';

		// Player: a poster button until the visitor presses play.
		echo '<div class="lgaep-vp__player"><div class="lgaep-vp__stage">';
		/* translators: %s: video title. */
		echo '<button type="button" class="lgaep-vp__poster" aria-label="' . esc_attr( sprintf( __( 'Play: %s', 'laghavi-addons-pro-for-elementor' ), $first['title'] ) ) . '">';
		echo $this->lgaep_img( $first['thumb'], 'large', 'lgaep-vp__poster-img', '', self::lgaep_sample( 'video-1' ), false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in lgaep_img().
		echo '<span class="lgaep-vp__play" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M8 5.5v13l11-6.5z"/></svg></span></button>';
		echo '</div>';
		if ( 'yes' === $s['show_info'] ) {
			echo '<div class="lgaep-vp__info" aria-live="polite"><p class="lgaep-vp__now">' . esc_html( $first['title'] ) . '</p>';
			echo '<p class="lgaep-vp__desc"' . ( '' === (string) $first['desc'] ? ' hidden' : '' ) . '>' . esc_html( $first['desc'] ) . '</p></div>';
		}
		echo '</div>';

		// Playlist.
		$heading = (string) $s['list_title'];
		echo '<div class="lgaep-vp__list"><div class="lgaep-vp__scroll">';
		if ( '' !== $heading || 'yes' === $s['show_count'] ) {
			echo '<div class="lgaep-vp__head">';
			if ( '' !== $heading ) {
				echo '<span class="lgaep-vp__heading">' . esc_html( $heading ) . '</span>';
			}
			if ( 'yes' === $s['show_count'] ) {
				/* translators: %s: number of videos. */
				echo '<span class="lgaep-vp__count">' . esc_html( sprintf( _n( '%s video', '%s videos', count( $list ), 'laghavi-addons-pro-for-elementor' ), number_format_i18n( count( $list ) ) ) ) . '</span>';
			}
			echo '</div>';
		}
		$open = false;
		foreach ( $list as $i => $row ) {
			list( $v, $p ) = $row;
			if ( 0 === $i || '' !== (string) $v['section'] ) {
				if ( $open ) {
					echo '</ul>';
				}
				if ( '' !== (string) $v['section'] ) {
					echo '<p class="lgaep-vp__section">' . esc_html( $v['section'] ) . '</p>';
				}
				echo '<ul class="lgaep-vp__items">';
				$open = true;
			}
			$thumb = ! empty( $v['thumb']['id'] ) ? wp_get_attachment_image_url( (int) $v['thumb']['id'], 'large' ) : ( ! empty( $v['thumb']['url'] ) ? $v['thumb']['url'] : self::lgaep_sample( 'video-' . ( ( $i % 4 ) + 1 ) ) );
			$attrs = array(
				'data-type'  => $p['type'],
				'data-id'    => isset( $p['id'] ) ? $p['id'] : '',
				'data-hash'  => isset( $p['hash'] ) ? $p['hash'] : '',
				'data-src'   => isset( $p['src'] ) ? esc_url_raw( $p['src'] ) : '',
				'data-thumb' => esc_url_raw( $thumb ? $thumb : '' ),
				'data-title' => (string) $v['title'],
				'data-desc'  => (string) $v['desc'],
			);
			$attr  = '';
			foreach ( $attrs as $k => $val ) {
				$attr .= ' ' . $k . '="' . esc_attr( $val ) . '"';
			}
			echo '<li><button type="button" class="lgaep-vp__item"' . $attr . ( 0 === $i ? ' aria-current="true"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			if ( 'yes' === $s['show_numbers'] ) {
				echo '<span class="lgaep-vp__num" aria-hidden="true">' . esc_html( number_format_i18n( $i + 1 ) ) . '</span>';
			}
			if ( 'yes' === $s['show_thumbs'] ) {
				echo '<span class="lgaep-vp__thumb" aria-hidden="true"><img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async" /></span>';
			}
			echo '<span class="lgaep-vp__text"><span class="lgaep-vp__name">' . esc_html( $v['title'] ) . '</span>';
			if ( '' !== (string) $v['duration'] ) {
				echo '<span class="lgaep-vp__time">' . esc_html( $v['duration'] ) . '</span>';
			}
			echo '</span></button></li>';
		}
		if ( $open ) {
			echo '</ul>';
		}
		echo '</div></div></div>';
	}
}
