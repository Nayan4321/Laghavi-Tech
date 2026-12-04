<?php
/**
 * Lazy loading of iframes and videos: iframes get loading="lazy" (the free plugin asks through the
 * transara_lazy_iframes filter), <video> files download only when the video comes near the screen,
 * and Vimeo players can be swapped for a light preview that loads the player on click.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lazy iframes and videos.
 */
class TRP_Lazy {

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'transara_lazy_iframes', array( __CLASS__, 'iframes' ) );
		add_filter( 'transara_buffer', array( __CLASS__, 'process' ), 35 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		// Settings read before every Pro module added its fields would miss their defaults: read them again.
		add_action( 'init', array( 'Transara_Settings', 'flush' ), 0 );
	}

	/**
	 * Remove this module's settings from Transara's settings.
	 */
	public static function uninstall() {
		$saved = get_option( 'transara_settings' );
		if ( is_array( $saved ) ) {
			unset( $saved['trp_lazy_iframes'], $saved['trp_lazy_videos'], $saved['trp_vimeo_preview'] );
			update_option( 'transara_settings', $saved );
		}
	}

	/**
	 * Settings in Transara › Speed, right after "Images and videos".
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'speed',
			array(
				'trp_lazy' => array(
					'title'       => __( 'Lazy videos and iframes (Pro)', 'transara-pro' ),
					'description' => __( 'Embedded maps, players and video files load only when a visitor scrolls near them. The "Never lazy load" list above and the no-lazy and skip-lazy classes are respected.', 'transara-pro' ),
					'fields'      => array(
						'trp_lazy_iframes'  => array(
							'type'    => 'checkbox',
							'label'   => __( 'Lazy load iframes (maps, players, forms from other sites)', 'transara-pro' ),
							'default' => 1,
						),
						'trp_lazy_videos'   => array(
							'type'        => 'checkbox',
							'label'       => __( 'Lazy load videos', 'transara-pro' ),
							'description' => __( 'Video files start downloading only near the screen. Background videos that play by themselves start playing when they come into view.', 'transara-pro' ),
							'default'     => 1,
						),
						'trp_vimeo_preview' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Show a Vimeo preview image until the visitor clicks play', 'transara-pro' ),
							'description' => __( 'The preview image comes from vumbnail.com, a free service for Vimeo thumbnails. The Vimeo player loads only when a visitor wants to watch.', 'transara-pro' ),
							'default'     => 0,
						),
					),
				),
			),
			'preload'
		);
	}

	/**
	 * Tell the free plugin whether to lazy load iframes.
	 *
	 * @param bool $on Current value.
	 * @return bool
	 */
	public static function iframes( $on ) {
		return Transara_Settings::on( 'trp_lazy_iframes' ) ? true : (bool) $on;
	}

	/**
	 * The free plugin's preview style and click script are reused for Vimeo previews.
	 */
	public static function assets() {
		if ( Transara_Settings::on( 'trp_vimeo_preview' ) && ! Transara_Settings::on( 'youtube_preview' ) ) {
			wp_enqueue_style( 'transara-youtube', TRANSARA_URL . 'assets/css/youtube.css', array(), TRANSARA_VERSION );
			wp_enqueue_script( 'transara-youtube', TRANSARA_URL . 'assets/js/youtube.js', array(), TRANSARA_VERSION, array( 'in_footer' => true ) );
		}
	}

	/**
	 * Whether a tag is excluded from lazy loading.
	 *
	 * @param string $html Tag (and its content).
	 * @return bool
	 */
	private static function excluded( $html ) {
		$open = preg_match( '#^<[^>]*>#', $html, $m ) ? $m[0] : $html;
		return Transara_Html::has( $open, 'data-no-lazy' ) || Transara_Html::matches( $html, array_merge( array( 'no-lazy', 'skip-lazy' ), Transara_Settings::lines( 'lazy_exclude' ) ) );
	}

	/**
	 * Change videos and Vimeo iframes in the page.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function process( $html ) {
		$videos = Transara_Settings::on( 'trp_lazy_videos' ) && false !== stripos( $html, '<video' );
		$vimeo  = Transara_Settings::on( 'trp_vimeo_preview' ) && false !== stripos( $html, 'player.vimeo.com' );
		if ( ! $videos && ! $vimeo ) {
			return $html;
		}
		$body = stripos( $html, '<body' );
		if ( false === $body ) {
			return $html;
		}
		$head    = substr( $html, 0, $body );
		$content = Transara_Html::protect( substr( $html, $body ) );
		$changed = 0;

		if ( $videos ) {
			$content = (string) preg_replace_callback(
				'#<video\b[^>]*>.*?</video\s*>#is',
				static function ( $m ) use ( &$changed ) {
					$out = self::video( $m[0] );
					if ( $out !== $m[0] ) {
						++$changed;
					}
					return $out;
				},
				$content
			);
		}
		if ( $vimeo ) {
			$content = (string) preg_replace_callback(
				'#<iframe\b[^>]*>\s*</iframe>#i',
				static function ( $m ) {
					$src = (string) Transara_Html::attr( $m[0], 'src' );
					if ( ! preg_match( '#player\.vimeo\.com/video/(\d+)#', $src, $v ) || self::excluded( $m[0] ) ) {
						return $m[0];
					}
					return self::vimeo( $m[0], $src, $v[1] );
				},
				$content
			);
		}
		$content = Transara_Html::restore( $content );
		if ( $changed ) {
			$script  = wp_get_inline_script_tag( self::script(), array( 'id' => 'trp-lazy-video' ) );
			$pos     = strripos( $content, '</body>' );
			$content = false === $pos ? $content . $script : substr( $content, 0, $pos ) . $script . substr( $content, $pos );
		}
		return $head . $content;
	}

	/**
	 * One <video>: its files move to data-src until the video comes near the screen.
	 *
	 * @param string $video Video element.
	 * @return string
	 */
	private static function video( $video ) {
		if ( ! preg_match( '#^<video\b[^>]*>#i', $video, $o ) || self::excluded( $video ) || false !== strpos( $video, 'data-trp-lazy' ) ) {
			return $video;
		}
		$open  = $o[0];
		$inner = substr( $video, strlen( $open ) );
		$moved = false;
		if ( '' !== (string) Transara_Html::attr( $open, 'src' ) ) {
			$open  = Transara_Html::set( Transara_Html::remove( $open, 'src' ), 'data-src', (string) Transara_Html::attr( $open, 'src' ) );
			$moved = true;
		}
		$inner = (string) preg_replace_callback(
			'#<source\b[^>]*>#i',
			static function ( $s ) use ( &$moved ) {
				$src = (string) Transara_Html::attr( $s[0], 'src' );
				if ( '' === $src ) {
					return $s[0];
				}
				$moved = true;
				return Transara_Html::set( Transara_Html::remove( $s[0], 'src' ), 'data-src', $src );
			},
			$inner
		);
		if ( ! $moved ) {
			return $video;
		}
		$auto = Transara_Html::has( $open, 'autoplay' );
		$open = Transara_Html::set( $open, 'data-trp-lazy', $auto ? 'play' : 'load' );
		if ( ! $auto ) {
			// With a poster nothing needs downloading before play; without one the first frame is shown.
			$open = Transara_Html::set( $open, 'preload', Transara_Html::has( $open, 'poster' ) ? 'none' : 'metadata' );
		}
		return $open . $inner . '<noscript>' . $video . '</noscript>';
	}

	/**
	 * A Vimeo preview that loads the player on click (the free plugin's YouTube preview script runs it).
	 *
	 * @param string $tag Iframe.
	 * @param string $src Player address.
	 * @param string $id  Video ID.
	 * @return string
	 */
	private static function vimeo( $tag, $src, $id ) {
		$title = (string) Transara_Html::attr( $tag, 'title' );
		$w     = (int) Transara_Html::attr( $tag, 'width' );
		$h     = (int) Transara_Html::attr( $tag, 'height' );
		$ratio = $w && $h ? $w . ' / ' . $h : '16 / 9';
		$play  = add_query_arg( 'autoplay', '1', html_entity_decode( $src, ENT_QUOTES ) );
		return '<div class="transara-yt trp-vimeo" data-src="' . esc_url( $play ) . '" data-title="' . esc_attr( '' !== $title ? $title : __( 'Vimeo video', 'transara-pro' ) ) . '" style="aspect-ratio:' . esc_attr( $ratio ) . ( $w ? ';max-width:' . (int) $w . 'px' : '' ) . '">'
			. '<img src="' . esc_url( 'https://vumbnail.com/' . $id . '.jpg' ) . '" alt="' . esc_attr( '' !== $title ? $title : __( 'Video', 'transara-pro' ) ) . '" loading="lazy" decoding="async" width="640" height="360" onerror="this.style.display=\'none\'" />'
			. '<button type="button" class="transara-yt__play" aria-label="' . esc_attr__( 'Play video', 'transara-pro' ) . '"></button>'
			. '<noscript>' . $tag . '</noscript></div>';
	}

	/**
	 * The loader: sets the real addresses when a video comes within 300px of the screen.
	 *
	 * @return string
	 */
	private static function script() {
		return '(function(){var v=document.querySelectorAll("video[data-trp-lazy]");function go(e){if(e.getAttribute("data-trp-done"))return;e.setAttribute("data-trp-done","1");if(e.getAttribute("data-src")){e.src=e.getAttribute("data-src");}'
			. 'var s=e.querySelectorAll("source[data-src]");for(var i=0;i<s.length;i++){s[i].src=s[i].getAttribute("data-src");}e.load();if(e.getAttribute("data-trp-lazy")==="play"){var p=e.play();if(p&&p.catch){p.catch(function(){});}}}'
			. 'if(!("IntersectionObserver" in window)){for(var j=0;j<v.length;j++){go(v[j]);}return;}'
			. 'var o=new IntersectionObserver(function(es){es.forEach(function(x){if(x.isIntersecting){o.unobserve(x.target);go(x.target);}});},{rootMargin:"300px 0px"});'
			. 'for(var k=0;k<v.length;k++){o.observe(v[k]);}})();';
	}
}
