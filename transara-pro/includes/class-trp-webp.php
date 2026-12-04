<?php
/**
 * WebP images: a WebP copy is made next to every JPEG and PNG upload (and each of its sizes), and pages
 * offer it to browsers that support it with <picture>, so cached pages work for every browser.
 * Existing images are converted in the background. Originals are never changed.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * WebP.
 */
class TRP_Webp {

	const QUEUE = 'trp_webp_queue';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'wp_generate_attachment_metadata', array( __CLASS__, 'on_upload' ), 20, 2 );
		add_action( 'delete_attachment', array( __CLASS__, 'on_delete' ) );
		add_filter( 'transara_buffer', array( __CLASS__, 'rewrite' ), 40 );
		add_action( 'trp_webp_batch', array( __CLASS__, 'batch' ) );
		add_action( 'transara_tools_cards', array( __CLASS__, 'card' ) );
		add_action( 'admin_post_trp_webp_all', array( __CLASS__, 'handle_all' ) );
	}

	/**
	 * Whether this server can write WebP.
	 *
	 * @return bool
	 */
	public static function supported() {
		return wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	}

	/**
	 * Settings in Transara › Speed.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'speed',
			array(
				'trp_webp' => array(
					'title'       => __( 'WebP images (Pro)', 'transara-pro' ),
					'description' => __( 'WebP images are usually 25–35% smaller than JPEG and PNG. Originals stay as they are, so turning this off changes nothing.', 'transara-pro' ),
					'fields'      => array(
						'trp_webp_make'    => array(
							'type'    => 'checkbox',
							'label'   => __( 'Make a WebP copy of new uploads', 'transara-pro' ),
							'default' => 1,
						),
						'trp_webp_serve'   => array(
							'type'        => 'checkbox',
							'label'       => __( 'Show WebP to browsers that support it', 'transara-pro' ),
							'description' => __( 'Images are wrapped in <picture>, so older browsers still get the original.', 'transara-pro' ),
							'default'     => 1,
						),
						'trp_webp_quality' => array(
							'type'    => 'number',
							'label'   => __( 'Quality', 'transara-pro' ),
							'unit'    => '(50–100)',
							'min'     => 50,
							'max'     => 100,
							'default' => 80,
						),
					),
				),
			)
		);
	}

	/**
	 * Files of an attachment (original and sizes).
	 *
	 * @param int        $id   Attachment.
	 * @param array|null $meta Metadata.
	 * @return string[]
	 */
	public static function files( $id, $meta = null ) {
		$file = get_attached_file( $id );
		if ( ! $file || ! preg_match( '/\.(jpe?g|png)$/i', $file ) ) {
			return array();
		}
		$meta  = is_array( $meta ) ? $meta : wp_get_attachment_metadata( $id );
		$dir   = trailingslashit( dirname( $file ) );
		$files = array( $file );
		if ( ! empty( $meta['original_image'] ) ) {
			$files[] = $dir . $meta['original_image'];
		}
		foreach ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array() as $size ) {
			if ( ! empty( $size['file'] ) ) {
				$files[] = $dir . $size['file'];
			}
		}
		return array_values( array_unique( $files ) );
	}

	/**
	 * Make the WebP copy of one file (file.jpg → file.jpg.webp).
	 *
	 * @param string $file File.
	 * @return bool
	 */
	public static function convert( $file ) {
		$dest = $file . '.webp';
		if ( ! is_file( $file ) || ( is_file( $dest ) && filemtime( $dest ) >= filemtime( $file ) ) ) {
			return is_file( $dest );
		}
		if ( self::is_animated( $file ) ) {
			return false;
		}
		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return false;
		}
		$editor->set_quality( max( 50, min( 100, (int) Transara_Settings::get( 'trp_webp_quality' ) ) ) );
		$saved = $editor->save( $dest, 'image/webp' );
		if ( is_wp_error( $saved ) || ! is_file( $dest ) ) {
			return false;
		}
		// Keep the WebP only when it is smaller.
		if ( filesize( $dest ) >= filesize( $file ) ) {
			wp_delete_file( $dest );
			return false;
		}
		return true;
	}

	/**
	 * Whether a PNG is animated (APNG): converting it would keep only the first frame.
	 *
	 * @param string $file File.
	 * @return bool
	 */
	public static function is_animated( $file ) {
		if ( ! preg_match( '/\.png$/i', $file ) ) {
			return false;
		}
		$fh = @fopen( $file, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Reads the chunk headers only; unreadable files return false.
		if ( ! $fh ) {
			return false;
		}
		$found = false;
		if ( "\x89PNG\r\n\x1a\n" === fread( $fh, 8 ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Chunk headers.
			// The animation chunk (acTL) comes before the first image data chunk (IDAT).
			for ( $i = 0; $i < 64; $i++ ) {
				$head = fread( $fh, 8 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Chunk headers.
				if ( 8 !== strlen( (string) $head ) ) {
					break;
				}
				$len  = unpack( 'N', substr( $head, 0, 4 ) );
				$type = substr( $head, 4, 4 );
				if ( 'acTL' === $type ) {
					$found = true;
					break;
				}
				if ( 'IDAT' === $type || 'IEND' === $type || fseek( $fh, $len[1] + 4, SEEK_CUR ) < 0 ) {
					break;
				}
			}
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Pairs with fopen above.
		return $found;
	}

	/**
	 * New upload.
	 *
	 * @param array $meta Metadata.
	 * @param int   $id   Attachment.
	 * @return array
	 */
	public static function on_upload( $meta, $id ) {
		if ( Transara_Settings::on( 'trp_webp_make' ) && self::supported() ) {
			foreach ( self::files( $id, $meta ) as $file ) {
				self::convert( $file );
			}
		}
		return $meta;
	}

	/**
	 * Attachment deleted: remove its WebP copies.
	 *
	 * @param int $id Attachment.
	 */
	public static function on_delete( $id ) {
		foreach ( self::files( $id ) as $file ) {
			if ( is_file( $file . '.webp' ) ) {
				wp_delete_file( $file . '.webp' );
			}
		}
	}

	/*
	 * Existing images.
	 */

	/**
	 * Start converting every existing image.
	 */
	public static function handle_all() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_webp_all' );
		if ( ! self::supported() ) {
			Transara_Admin::flash( __( 'This server cannot make WebP images (GD or Imagick with WebP support is needed). Ask your host to enable it.', 'transara-pro' ), 'error' );
			Transara_Admin::back( 'transara-tools' );
		}
		update_option(
			self::QUEUE,
			array(
				'last'  => 0,
				'done'  => 0,
				'made'  => 0,
				'total' => self::count(),
			),
			false
		);
		wp_schedule_single_event( time(), 'trp_webp_batch' );
		Transara_Admin::flash( __( 'Converting your images in the background. You can leave this page.', 'transara-pro' ) );
		Transara_Admin::back( 'transara-tools' );
	}

	/**
	 * JPEG and PNG images in the media library.
	 *
	 * @return int
	 */
	private static function count() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN (%s, %s)", 'image/jpeg', 'image/png' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One count when the bulk conversion starts.
	}

	/**
	 * Convert the next 15 images.
	 */
	public static function batch() {
		$q = get_option( self::QUEUE );
		if ( ! is_array( $q ) || ! self::supported() ) {
			return;
		}
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN (%s, %s) AND ID > %d ORDER BY ID LIMIT 15", 'image/jpeg', 'image/png', (int) $q['last'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Batches of the media library.
		if ( ! $ids ) {
			$q['finished'] = time();
			update_option( self::QUEUE, $q, false );
			return;
		}
		foreach ( $ids as $id ) {
			foreach ( self::files( (int) $id ) as $file ) {
				$q['made'] += self::convert( $file ) ? 1 : 0;
			}
			$q['last'] = (int) $id;
			++$q['done'];
		}
		update_option( self::QUEUE, $q, false );
		wp_schedule_single_event( time() + 5, 'trp_webp_batch' );
	}

	/**
	 * Card in Transara › Tools.
	 */
	public static function card() {
		$q = get_option( self::QUEUE );
		echo '<section class="transara-card"><h2>' . esc_html__( 'WebP images', 'transara-pro' ) . '</h2>';
		if ( ! self::supported() ) {
			echo '<p class="transara-warn">' . esc_html__( 'This server cannot make WebP images. Ask your host to enable WebP in GD or Imagick.', 'transara-pro' ) . '</p></section>';
			return;
		}
		if ( is_array( $q ) ) {
			/* translators: 1: images done, 2: total, 3: WebP files made. */
			echo '<p>' . esc_html( sprintf( __( '%1$d of %2$d images checked, %3$d WebP files made.', 'transara-pro' ), (int) $q['done'], (int) $q['total'], (int) $q['made'] ) ) . ( empty( $q['finished'] ) ? ' ' . esc_html__( 'Still working…', 'transara-pro' ) : '' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'New uploads get a WebP copy automatically. Convert the images already in your media library once.', 'transara-pro' ) . '</p>';
		}
		echo '<p>' . Transara_Admin::action_button( 'trp_webp_all', __( 'Convert existing images', 'transara-pro' ), 'secondary' ) . '</p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
	}

	/*
	 * Pages.
	 */

	/**
	 * Formats offered in <picture>, best first: extension => MIME type. Transara Pro's AVIF module adds
	 * AVIF in front of WebP through the trp_image_formats filter, so one <picture> carries both.
	 *
	 * @return array
	 */
	public static function formats() {
		$formats = Transara_Settings::on( 'trp_webp_serve' ) ? array( 'webp' => 'image/webp' ) : array();
		/**
		 * Image formats offered in <picture>, best first.
		 *
		 * @param array $formats extension => MIME type.
		 */
		$formats = (array) apply_filters( 'trp_image_formats', $formats );
		return array_filter(
			$formats,
			static function ( $mime, $ext ) {
				return is_string( $mime ) && preg_match( '/^[a-z0-9]+$/', (string) $ext );
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * Address of the copy of an uploads image in another format (file.jpg.webp), when the copy exists.
	 *
	 * @param string $url Image address.
	 * @param string $ext Extension of the copy (webp, avif).
	 * @return string
	 */
	public static function alt_url( $url, $ext = 'webp' ) {
		static $base = null;
		if ( null === $base ) {
			$up   = wp_get_upload_dir();
			$base = array( set_url_scheme( $up['baseurl'], 'https' ), set_url_scheme( $up['baseurl'], 'http' ), $up['basedir'] );
		}
		$clean = strtok( html_entity_decode( $url ), '?' );
		if ( ! preg_match( '/\.(jpe?g|png)$/i', (string) $clean ) ) {
			return '';
		}
		foreach ( array( $base[0], $base[1] ) as $prefix ) {
			if ( 0 === strpos( $clean, $prefix ) ) {
				$file = $base[2] . substr( $clean, strlen( $prefix ) );
				return is_file( $file . '.' . $ext ) ? $clean . '.' . $ext : '';
			}
		}
		return '';
	}

	/**
	 * The srcset of one format for an image: every candidate in that format, or just the main image
	 * when some sizes have no copy.
	 *
	 * @param string $src    Image address.
	 * @param string $srcset The image's srcset ('' when none).
	 * @param string $ext    Extension of the copies.
	 * @return array|null [ srcset, whether it is the full responsive set ], or null when there is no copy.
	 */
	private static function source_set( $src, $srcset, $ext ) {
		$main = self::alt_url( $src, $ext );
		if ( '' === $main ) {
			return null;
		}
		if ( '' === $srcset ) {
			return array( $main, false );
		}
		$items = array();
		foreach ( explode( ',', $srcset ) as $item ) {
			$bits = preg_split( '/\s+/', trim( $item ), 2 );
			$alt  = self::alt_url( $bits[0], $ext );
			if ( '' === $alt ) {
				return array( $main, false );
			}
			$items[] = $alt . ( isset( $bits[1] ) ? ' ' . $bits[1] : '' );
		}
		return array( implode( ', ', $items ), true );
	}

	/**
	 * Wrap images that have WebP (or AVIF) copies in one <picture>, best format first.
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function rewrite( $html ) {
		$formats = self::formats();
		if ( ! $formats || false === stripos( $html, '<img' ) ) {
			return $html;
		}
		// Leave images already inside <picture> alone.
		$parts = preg_split( '#(<picture\b.*?</picture>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $parts as $i => $part ) {
			if ( 0 === stripos( $part, '<picture' ) ) {
				continue;
			}
			$parts[ $i ] = preg_replace_callback(
				'#<img\b[^>]*>#i',
				static function ( $m ) use ( $formats ) {
					$tag = $m[0];
					if ( ! preg_match( '#\ssrc=(["\'])([^"\']+)\1#i', $tag, $src ) ) {
						return $tag;
					}
					$srcset  = preg_match( '#\ssrcset=(["\'])([^"\']+)\1#i', $tag, $set ) ? $set[2] : '';
					$sizes   = preg_match( '#\ssizes=(["\'])([^"\']+)\1#i', $tag, $sz ) ? ' sizes="' . esc_attr( $sz[2] ) . '"' : '';
					$sources = '';
					foreach ( $formats as $ext => $mime ) {
						$one = self::source_set( $src[2], $srcset, $ext );
						if ( null !== $one ) {
							$sources .= '<source type="' . esc_attr( $mime ) . '" srcset="' . esc_attr( $one[0] ) . '"' . ( $one[1] ? $sizes : '' ) . '>';
						}
					}
					return '' === $sources ? $tag : '<picture>' . $sources . $tag . '</picture>';
				},
				$part
			);
		}
		$html = implode( '', $parts );
		// The main image's preload (Transara › Speed) asks for the same file the <picture> picks in browsers
		// that support the best format, so it is not downloaded twice. Other browsers skip a preload whose
		// type they don't support and load their own format as usual.
		return (string) preg_replace_callback(
			'#<link\b[^>]*\brel=(["\'])preload\1[^>]*\bas=(["\'])image\2[^>]*>#i',
			static function ( $m ) use ( $formats ) {
				$tag = $m[0];
				if ( false !== stripos( $tag, 'type=' ) || ! preg_match( '#\shref=(["\'])([^"\']+)\1#i', $tag, $href ) ) {
					return $tag;
				}
				$set = preg_match( '#\simagesrcset=(["\'])([^"\']+)\1#i', $tag, $s ) ? $s : null;
				foreach ( $formats as $ext => $mime ) {
					$one = self::source_set( html_entity_decode( $href[2] ), $set ? html_entity_decode( $set[2] ) : '', $ext );
					if ( null === $one ) {
						continue;
					}
					if ( $set ) {
						// Without the full set the <picture> offers one file for every width: preload just that one.
						$tag = $one[1] ? str_replace( $set[0], ' imagesrcset="' . esc_attr( $one[0] ) . '"', $tag ) : (string) preg_replace( '#\s(imagesrcset|imagesizes)=(["\'])[^"\']*\2#i', '', $tag );
					}
					$main = self::alt_url( html_entity_decode( $href[2] ), $ext );
					return str_replace( $href[0], ' href="' . esc_url( $main ) . '" type="' . esc_attr( $mime ) . '"', $tag );
				}
				return $tag;
			},
			$html
		);
	}
}
