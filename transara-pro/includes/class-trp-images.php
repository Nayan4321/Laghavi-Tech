<?php
/**
 * Images: AVIF copies and compression.
 *
 * AVIF: like WebP, an .avif copy is made next to each JPEG and PNG upload and each of its sizes (when the
 * server can write AVIF and the copy is smaller), and pages offer it first in the same <picture> as WebP.
 * Making AVIF is slow, so new uploads are converted in the background.
 *
 * Compression: new (and, on request, existing) JPEG and PNG images are made smaller, and very large
 * uploads are scaled down. Each file is copied to uploads/transara-originals/ before it is changed, so
 * "Restore originals" can put everything back.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Images.
 */
class TRP_Images {

	const QUEUE   = 'trp_images_queue';
	const STATS   = 'trp_images_stats';
	const PENDING = 'trp_images_pending';
	const META    = '_trp_compressed';
	const FOLDER  = 'transara-originals';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'trp_image_formats', array( __CLASS__, 'formats' ) );
		add_filter( 'big_image_size_threshold', array( __CLASS__, 'threshold' ), 20 );
		add_filter( 'wp_editor_set_quality', array( __CLASS__, 'quality' ), 20, 2 );
		add_filter( 'wp_generate_attachment_metadata', array( __CLASS__, 'on_upload' ), 10, 2 );
		add_filter( 'wp_generate_attachment_metadata', array( __CLASS__, 'queue_new' ), 30, 2 );
		add_action( 'delete_attachment', array( __CLASS__, 'on_delete' ) );
		add_action( 'trp_images_batch', array( __CLASS__, 'batch' ) );
		add_action( 'trp_images_new', array( __CLASS__, 'convert_new' ) );
		add_action( 'transara_tools_cards', array( __CLASS__, 'card' ) );
		add_action( 'admin_post_trp_images_start', array( __CLASS__, 'handle_start' ) );
	}

	/**
	 * Clear scheduled tasks.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'trp_images_batch' );
		wp_clear_scheduled_hook( 'trp_images_new' );
	}

	/**
	 * Remove options and markers. Image files (AVIF copies and saved originals) are kept.
	 */
	public static function uninstall() {
		self::deactivate();
		foreach ( array( self::QUEUE, self::STATS, self::PENDING ) as $option ) {
			delete_option( $option );
		}
		delete_transient( 'trp_images_lock' );
		delete_transient( 'trp_images_new_lock' );
		delete_post_meta_by_key( self::META );
		$settings = get_option( 'transara_settings' );
		if ( is_array( $settings ) ) {
			foreach ( array( 'trp_avif_make', 'trp_avif_serve', 'trp_avif_quality', 'trp_img_compress', 'trp_img_quality', 'trp_img_max' ) as $key ) {
				unset( $settings[ $key ] );
			}
			update_option( 'transara_settings', $settings );
		}
	}

	/**
	 * Whether this server can write AVIF (GD with imageavif, or Imagick with AVIF).
	 *
	 * @return bool
	 */
	public static function supported() {
		return wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) );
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
				'trp_images' => array(
					'title'       => __( 'AVIF and image compression (Pro)', 'transara-pro' ),
					'description' => __( 'AVIF images are often 20–50% smaller than WebP. Compression makes the JPEG and PNG files themselves smaller. Before a file is changed, a copy is kept in uploads/transara-originals, and Transara › Tools can put the originals back.', 'transara-pro' ),
					'fields'      => array(
						'trp_avif_make'    => array(
							'type'        => 'checkbox',
							'label'       => __( 'Make an AVIF copy of new uploads', 'transara-pro' ),
							'description' => __( 'Making AVIF takes a lot of server time, so it happens in the background shortly after the upload. Needs GD or Imagick with AVIF support.', 'transara-pro' ),
							'default'     => 0,
						),
						'trp_avif_serve'   => array(
							'type'        => 'checkbox',
							'label'       => __( 'Show AVIF to browsers that support it', 'transara-pro' ),
							'description' => __( 'AVIF is offered before WebP in the same <picture>; other browsers get WebP or the original.', 'transara-pro' ),
							'default'     => 1,
						),
						'trp_avif_quality' => array(
							'type'    => 'number',
							'label'   => __( 'AVIF quality', 'transara-pro' ),
							'unit'    => '(30–100)',
							'min'     => 30,
							'max'     => 100,
							'default' => 60,
						),
						'trp_img_compress' => array(
							'type'        => 'checkbox',
							'label'       => __( 'Compress new JPEG and PNG uploads', 'transara-pro' ),
							'description' => __( 'JPEG photos are saved again at the quality below; PNG files are packed more tightly without losing anything. A file is only replaced when the result is smaller.', 'transara-pro' ),
							'default'     => 0,
						),
						'trp_img_quality'  => array(
							'type'    => 'number',
							'label'   => __( 'JPEG quality', 'transara-pro' ),
							'unit'    => __( '(50–100; 82 looks the same as the original for most photos)', 'transara-pro' ),
							'min'     => 50,
							'max'     => 100,
							'default' => 82,
						),
						'trp_img_max'      => array(
							'type'        => 'number',
							'label'       => __( 'Largest image size', 'transara-pro' ),
							'unit'        => __( 'pixels on the longest side (0 = WordPress default of 2560)', 'transara-pro' ),
							'description' => __( 'Bigger uploads are scaled down to this size. Smaller images are never made bigger.', 'transara-pro' ),
							'min'         => 0,
							'max'         => 10000,
							'default'     => 2560,
						),
					),
				),
			)
		);
	}

	/**
	 * Offer AVIF before WebP in <picture>.
	 *
	 * @param array $formats extension => MIME type.
	 * @return array
	 */
	public static function formats( $formats ) {
		if ( Transara_Settings::on( 'trp_avif_serve' ) ) {
			$formats = array_merge( array( 'avif' => 'image/avif' ), (array) $formats );
		}
		return $formats;
	}

	/**
	 * Largest size of new uploads (WordPress scales bigger ones down and never scales up).
	 *
	 * @param int|false $threshold WordPress value.
	 * @return int|false
	 */
	public static function threshold( $threshold ) {
		$max = (int) Transara_Settings::get( 'trp_img_max' );
		return $max >= 320 ? $max : $threshold;
	}

	/**
	 * JPEG quality WordPress uses for the sizes it makes, when compression is on.
	 *
	 * @param int    $quality Quality.
	 * @param string $mime    MIME type.
	 * @return int
	 */
	public static function quality( $quality, $mime = '' ) {
		if ( 'image/jpeg' === $mime && Transara_Settings::on( 'trp_img_compress' ) ) {
			return self::jpeg_quality();
		}
		return $quality;
	}

	/**
	 * JPEG quality setting.
	 *
	 * @return int
	 */
	private static function jpeg_quality() {
		return max( 50, min( 100, (int) Transara_Settings::get( 'trp_img_quality' ) ) );
	}

	/*
	 * AVIF.
	 */

	/**
	 * Make the AVIF copy of one file (file.jpg → file.jpg.avif). Kept only when it is smaller than the
	 * original and than the WebP copy.
	 *
	 * @param string $file File.
	 * @return bool Whether a current AVIF copy exists.
	 */
	public static function convert( $file ) {
		$dest = $file . '.avif';
		if ( ! is_file( $file ) || ( is_file( $dest ) && filemtime( $dest ) >= filemtime( $file ) ) ) {
			return is_file( $dest );
		}
		if ( TRP_Webp::is_animated( $file ) ) {
			return false;
		}
		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return false;
		}
		$editor->set_quality( max( 30, min( 100, (int) Transara_Settings::get( 'trp_avif_quality' ) ) ) );
		$saved = $editor->save( $dest, 'image/avif' );
		if ( is_wp_error( $saved ) || ! is_file( $dest ) ) {
			return false;
		}
		clearstatcache();
		$limit = filesize( $file );
		if ( is_file( $file . '.webp' ) ) {
			$limit = min( $limit, filesize( $file . '.webp' ) );
		}
		if ( filesize( $dest ) >= $limit ) {
			wp_delete_file( $dest );
			return false;
		}
		return true;
	}

	/**
	 * New upload: AVIF copies are made in the background (they are slow to make).
	 *
	 * @param array $meta Metadata.
	 * @param int   $id   Attachment.
	 * @return array
	 */
	public static function queue_new( $meta, $id ) {
		if ( Transara_Settings::on( 'trp_avif_make' ) && self::supported() && TRP_Webp::files( $id, $meta ) ) {
			$pending   = get_option( self::PENDING, array() );
			$pending   = is_array( $pending ) ? $pending : array();
			$pending[] = (int) $id;
			update_option( self::PENDING, array_values( array_unique( array_slice( $pending, -500 ) ) ), false );
			if ( ! wp_next_scheduled( 'trp_images_new' ) ) {
				wp_schedule_single_event( time() + 30, 'trp_images_new' );
			}
		}
		return $meta;
	}

	/**
	 * Make AVIF copies of new uploads.
	 */
	public static function convert_new() {
		$pending = get_option( self::PENDING, array() );
		if ( ! is_array( $pending ) || ! $pending || ! self::supported() ) {
			delete_option( self::PENDING );
			return;
		}
		if ( get_transient( 'trp_images_new_lock' ) ) {
			return;
		}
		set_transient( 'trp_images_new_lock', 1, 5 * MINUTE_IN_SECONDS );
		$start = microtime( true );
		self::time_limit();
		while ( $pending && microtime( true ) - $start < self::budget() ) {
			$id = (int) array_shift( $pending );
			update_option( self::PENDING, $pending, false );
			foreach ( TRP_Webp::files( $id ) as $file ) {
				self::convert( $file );
			}
		}
		delete_transient( 'trp_images_new_lock' );
		if ( $pending ) {
			wp_schedule_single_event( time() + 5, 'trp_images_new' );
		} else {
			delete_option( self::PENDING );
		}
	}

	/*
	 * Compression.
	 */

	/**
	 * New upload: compress it (before WebP and AVIF copies are made from it).
	 *
	 * @param array $meta Metadata.
	 * @param int   $id   Attachment.
	 * @return array
	 */
	public static function on_upload( $meta, $id ) {
		if ( Transara_Settings::on( 'trp_img_compress' ) && is_array( $meta ) ) {
			$meta = self::compress_attachment( (int) $id, $meta, false );
		}
		return $meta;
	}

	/**
	 * Where the saved original of an uploads file goes.
	 *
	 * @param string $file File in uploads.
	 * @return string '' when the file is not in uploads.
	 */
	public static function backup_path( $file ) {
		$up   = wp_get_upload_dir();
		$base = trailingslashit( wp_normalize_path( $up['basedir'] ) );
		$file = wp_normalize_path( $file );
		if ( 0 !== strpos( $file, $base ) ) {
			return '';
		}
		return $base . self::FOLDER . '/' . substr( $file, strlen( $base ) );
	}

	/**
	 * Keep a copy of a file before it is changed (the first copy is never replaced).
	 *
	 * @param string $file File.
	 * @return bool
	 */
	private static function backup( $file ) {
		$dest = self::backup_path( $file );
		if ( '' === $dest ) {
			return false;
		}
		if ( is_file( $dest ) ) {
			return true;
		}
		if ( ! wp_mkdir_p( dirname( $dest ) ) ) {
			return false;
		}
		$root = dirname( self::backup_path( trailingslashit( wp_get_upload_dir()['basedir'] ) . 'x' ) );
		if ( ! is_file( $root . '/index.php' ) ) {
			file_put_contents( $root . '/index.php', "<?php // Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Stops folder listings.
		}
		return copy( $file, $dest ) && filesize( $dest ) === filesize( $file );
	}

	/**
	 * Compress one file in place (the original is copied away first). Returns bytes saved.
	 *
	 * @param string $file   File.
	 * @param int    $resize Longest side to scale down to (0 = keep the size).
	 * @return int
	 */
	public static function compress_file( $file, $resize = 0 ) {
		if ( ! is_file( $file ) || ! is_writable( $file ) || TRP_Webp::is_animated( $file ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Plain check before writing next to the file.
			return 0;
		}
		$before = (int) filesize( $file );
		$is_png = (bool) preg_match( '/\.png$/i', $file );
		$tmp    = $file . '.trp-tmp.' . ( $is_png ? 'png' : 'jpg' );
		wp_raise_memory_limit( 'image' );
		if ( $is_png && ! $resize ) {
			$ok = self::optimise_png( $file, $tmp );
		} else {
			$editor = wp_get_image_editor( $file );
			if ( is_wp_error( $editor ) ) {
				return 0;
			}
			if ( $resize ) {
				$size = $editor->get_size();
				if ( max( $size['width'], $size['height'] ) <= $resize ) {
					$resize = 0;
				} elseif ( is_wp_error( $editor->resize( $resize, $resize, false ) ) ) {
					return 0;
				}
			}
			if ( ! $is_png ) {
				$editor->set_quality( self::jpeg_quality() );
			}
			$saved = $editor->save( $tmp, $is_png ? 'image/png' : 'image/jpeg' );
			$ok    = ! is_wp_error( $saved ) && is_file( $tmp );
		}
		if ( ! $ok ) {
			if ( is_file( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			return 0;
		}
		clearstatcache();
		$after = (int) filesize( $tmp );
		// Keep it only when it saves something worth having (2%), or when the image was scaled down.
		if ( $after <= 0 || ( ! $resize && $after > $before * 0.98 ) || ! self::backup( $file ) ) {
			wp_delete_file( $tmp );
			return 0;
		}
		if ( ! rename( $tmp, $file ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Swaps the smaller file in.
			wp_delete_file( $tmp );
			return 0;
		}
		// WebP / AVIF copies made from the old file are now out of date.
		foreach ( array( 'webp', 'avif' ) as $ext ) {
			if ( is_file( $file . '.' . $ext ) && $resize ) {
				wp_delete_file( $file . '.' . $ext );
			}
		}
		return max( 0, $before - $after );
	}

	/**
	 * Pack a PNG more tightly, losing nothing (Imagick, or GD at the highest compression level).
	 *
	 * @param string $file File.
	 * @param string $tmp  Output.
	 * @return bool
	 */
	private static function optimise_png( $file, $tmp ) {
		if ( class_exists( 'Imagick' ) ) {
			try {
				$im = new Imagick( $file );
				$im->stripImage();
				$im->setOption( 'png:compression-level', '9' );
				$im->setOption( 'png:compression-strategy', '1' );
				$im->setImageCompressionQuality( 95 );
				$ok = $im->writeImage( 'png:' . $tmp );
				$im->clear();
				return (bool) $ok;
			} catch ( Exception $e ) {
				return false;
			}
		}
		if ( ! function_exists( 'imagecreatefrompng' ) ) {
			return false;
		}
		$im = @imagecreatefrompng( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Broken files return false.
		if ( ! $im ) {
			return false;
		}
		imagealphablending( $im, false );
		imagesavealpha( $im, true );
		$ok = imagepng( $im, $tmp, 9, PNG_ALL_FILTERS );
		imagedestroy( $im );
		return (bool) $ok;
	}

	/**
	 * Compress an attachment's files (the main image and its sizes; WordPress's untouched original of
	 * scaled images stays as it is). Returns the updated metadata.
	 *
	 * @param int   $id       Attachment.
	 * @param array $meta     Metadata.
	 * @param bool  $existing Whether this is an image already in the library (big ones are scaled down).
	 * @return array
	 */
	public static function compress_attachment( $id, $meta, $existing = true ) {
		if ( '' !== (string) get_post_meta( $id, self::META, true ) ) {
			return $meta;
		}
		$main = get_attached_file( $id );
		if ( ! $main || ! preg_match( '/\.(jpe?g|png)$/i', $main ) || TRP_Webp::is_animated( $main ) ) {
			return $meta;
		}
		$dir   = trailingslashit( dirname( $main ) );
		$saved = 0;
		$max   = (int) Transara_Settings::get( 'trp_img_max' );
		// Images uploaded before the size limit was set: scale the main file down (never up).
		$resize = $existing && $max >= 320 && empty( $meta['original_image'] ) && ! empty( $meta['width'] ) && max( (int) $meta['width'], (int) $meta['height'] ) > $max ? $max : 0;
		// New uploads: the JPEG files WordPress just made (sizes, scaled copy) already use the quality setting.
		$fresh = static function ( $file ) use ( $existing ) {
			return ! $existing && preg_match( '/\.jpe?g$/i', $file );
		};
		if ( ! ( $fresh( $main ) && ! empty( $meta['original_image'] ) ) ) {
			$saved += self::compress_file( $main, $resize );
		}
		if ( $resize && is_file( $main ) ) {
			$dims = wp_getimagesize( $main );
			if ( $dims ) {
				$meta['width']  = (int) $dims[0];
				$meta['height'] = (int) $dims[1];
			}
		}
		if ( is_file( $main ) ) {
			clearstatcache();
			$meta['filesize'] = (int) filesize( $main );
		}
		foreach ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array() as $name => $size ) {
			if ( empty( $size['file'] ) || ! preg_match( '/\.(jpe?g|png)$/i', $size['file'] ) || $fresh( $size['file'] ) ) {
				continue;
			}
			$saved += self::compress_file( $dir . $size['file'] );
			if ( is_file( $dir . $size['file'] ) ) {
				$meta['sizes'][ $name ]['filesize'] = (int) filesize( $dir . $size['file'] );
			}
		}
		update_post_meta( $id, self::META, (int) $saved );
		if ( $saved ) {
			$stats          = self::stats();
			$stats['saved'] += $saved;
			++$stats['images'];
			update_option( self::STATS, $stats, false );
		}
		return $meta;
	}

	/**
	 * Saved bytes and compressed images.
	 *
	 * @return array
	 */
	public static function stats() {
		$s = get_option( self::STATS );
		return array_merge(
			array(
				'saved'  => 0,
				'images' => 0,
			),
			is_array( $s ) ? $s : array()
		);
	}

	/**
	 * Put an attachment's original files back.
	 *
	 * @param int $id Attachment.
	 * @return int Files restored.
	 */
	public static function restore_attachment( $id ) {
		$meta  = wp_get_attachment_metadata( $id );
		$meta  = is_array( $meta ) ? $meta : array();
		$main  = get_attached_file( $id );
		$count = 0;
		foreach ( TRP_Webp::files( $id, $meta ) as $file ) {
			$copy = self::backup_path( $file );
			if ( '' === $copy || ! is_file( $copy ) ) {
				continue;
			}
			if ( ! rename( $copy, $file ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Moves the saved original back.
				continue;
			}
			touch( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch -- Marks the original as newer than old copies.
			++$count;
			// Copies made from the compressed file are replaced by copies of the original.
			foreach ( array( 'webp', 'avif' ) as $ext ) {
				if ( is_file( $file . '.' . $ext ) ) {
					wp_delete_file( $file . '.' . $ext );
				}
			}
			if ( Transara_Settings::on( 'trp_webp_make' ) && TRP_Webp::supported() ) {
				TRP_Webp::convert( $file );
			}
			if ( Transara_Settings::on( 'trp_avif_make' ) && self::supported() ) {
				self::convert( $file );
			}
			clearstatcache();
			if ( $file === $main ) {
				$dims = wp_getimagesize( $file );
				if ( $dims ) {
					$meta['width']  = (int) $dims[0];
					$meta['height'] = (int) $dims[1];
				}
				$meta['filesize'] = (int) filesize( $file );
			} else {
				foreach ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array() as $name => $size ) {
					if ( ! empty( $size['file'] ) && dirname( $main ) . '/' . $size['file'] === $file ) {
						$meta['sizes'][ $name ]['filesize'] = (int) filesize( $file );
					}
				}
			}
		}
		if ( $count && $meta ) {
			wp_update_attachment_metadata( $id, $meta );
		}
		$saved = (int) get_post_meta( $id, self::META, true );
		delete_post_meta( $id, self::META );
		if ( $saved ) {
			$stats           = self::stats();
			$stats['saved']  = max( 0, $stats['saved'] - $saved );
			$stats['images'] = max( 0, $stats['images'] - 1 );
			update_option( self::STATS, $stats, false );
		}
		return $count;
	}

	/**
	 * Attachment deleted: remove its AVIF copies and saved originals.
	 *
	 * @param int $id Attachment.
	 */
	public static function on_delete( $id ) {
		foreach ( TRP_Webp::files( $id ) as $file ) {
			foreach ( array( $file . '.avif', self::backup_path( $file ) ) as $extra ) {
				if ( '' !== $extra && is_file( $extra ) ) {
					wp_delete_file( $extra );
				}
			}
		}
	}

	/*
	 * Existing images.
	 */

	/**
	 * Tasks the Tools card can start.
	 *
	 * @return array
	 */
	private static function tasks() {
		return array(
			'compress' => __( 'Compressing images', 'transara-pro' ),
			'avif'     => __( 'Making AVIF copies', 'transara-pro' ),
			'restore'  => __( 'Restoring originals', 'transara-pro' ),
		);
	}

	/**
	 * Start a background task over the media library.
	 */
	public static function handle_start() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_images_start' );
		$task = isset( $_GET['task'] ) ? sanitize_key( wp_unslash( $_GET['task'] ) ) : '';
		if ( 'stop' === $task ) {
			delete_option( self::QUEUE );
			wp_clear_scheduled_hook( 'trp_images_batch' );
			Transara_Admin::flash( __( 'Stopped.', 'transara-pro' ) );
			Transara_Admin::back( 'transara-tools' );
		}
		if ( ! isset( self::tasks()[ $task ] ) ) {
			Transara_Admin::back( 'transara-tools' );
		}
		if ( 'avif' === $task && ! self::supported() ) {
			Transara_Admin::flash( __( 'This server cannot make AVIF images (GD or Imagick with AVIF support is needed). Ask your host to enable it.', 'transara-pro' ), 'error' );
			Transara_Admin::back( 'transara-tools' );
		}
		self::start( $task );
		Transara_Admin::flash( __( 'Working on your images in the background. You can leave this page.', 'transara-pro' ) );
		Transara_Admin::back( 'transara-tools' );
	}

	/**
	 * Start a task.
	 *
	 * @param string $task compress, avif or restore.
	 */
	public static function start( $task ) {
		update_option(
			self::QUEUE,
			array(
				'task'  => $task,
				'last'  => 0,
				'done'  => 0,
				'made'  => 0,
				'saved' => 0,
				'total' => self::count( $task ),
			),
			false
		);
		wp_clear_scheduled_hook( 'trp_images_batch' );
		wp_schedule_single_event( time(), 'trp_images_batch' );
	}

	/**
	 * Images a task goes through.
	 *
	 * @param string $task Task.
	 * @return int
	 */
	private static function count( $task ) {
		global $wpdb;
		if ( 'restore' === $task ) {
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s", self::META ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One count when the task starts.
		}
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN (%s, %s)", 'image/jpeg', 'image/png' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One count when the task starts.
	}

	/**
	 * Seconds one batch may work.
	 *
	 * @return float
	 */
	private static function budget() {
		$max = (int) ini_get( 'max_execution_time' );
		return (float) ( $max > 0 ? max( 5, min( 20, $max / 2 ) ) : 20 );
	}

	/**
	 * Ask for more time for a batch (some hosts don't allow it).
	 */
	private static function time_limit() {
		if ( function_exists( 'set_time_limit' ) && false === strpos( (string) ini_get( 'disable_functions' ), 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- Background batch; ignored where not allowed.
		}
	}

	/**
	 * Work through the next images until the time is up.
	 */
	public static function batch() {
		$q = get_option( self::QUEUE );
		if ( ! is_array( $q ) || ! empty( $q['finished'] ) || ! isset( self::tasks()[ $q['task'] ] ) ) {
			return;
		}
		if ( 'avif' === $q['task'] && ! self::supported() ) {
			$q['finished'] = time();
			update_option( self::QUEUE, $q, false );
			return;
		}
		// One batch at a time (wp-cron can start the same event twice on busy sites).
		if ( get_transient( 'trp_images_lock' ) ) {
			return;
		}
		set_transient( 'trp_images_lock', 1, 5 * MINUTE_IN_SECONDS );
		global $wpdb;
		$start = microtime( true );
		self::time_limit();
		while ( microtime( true ) - $start < self::budget() ) {
			if ( 'restore' === $q['task'] ) {
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id > %d ORDER BY post_id LIMIT 5", self::META, (int) $q['last'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Batches of compressed images.
			} else {
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN (%s, %s) AND ID > %d ORDER BY ID LIMIT 5", 'image/jpeg', 'image/png', (int) $q['last'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Batches of the media library.
			}
			if ( ! $ids ) {
				$q['finished'] = time();
				break;
			}
			foreach ( $ids as $id ) {
				$id = (int) $id;
				if ( 'restore' === $q['task'] ) {
					$q['made'] += self::restore_attachment( $id );
				} elseif ( 'avif' === $q['task'] ) {
					foreach ( TRP_Webp::files( $id ) as $file ) {
						$q['made'] += self::convert( $file ) ? 1 : 0;
					}
				} else {
					$meta = wp_get_attachment_metadata( $id );
					if ( is_array( $meta ) && '' === (string) get_post_meta( $id, self::META, true ) ) {
						$new = self::compress_attachment( $id, $meta, true );
						wp_update_attachment_metadata( $id, $new );
						$saved       = (int) get_post_meta( $id, self::META, true );
						$q['saved'] += $saved;
						$q['made']  += $saved ? 1 : 0;
						// Refresh WebP / AVIF copies of the smaller files.
						if ( $saved ) {
							foreach ( TRP_Webp::files( $id, $new ) as $file ) {
								if ( is_file( $file . '.webp' ) || ( Transara_Settings::on( 'trp_webp_make' ) && TRP_Webp::supported() ) ) {
									TRP_Webp::convert( $file );
								}
								if ( is_file( $file . '.avif' ) ) {
									self::convert( $file );
								}
							}
						}
					}
				}
				$q['last'] = $id;
				++$q['done'];
				if ( microtime( true ) - $start >= self::budget() ) {
					break 2;
				}
			}
		}
		delete_transient( 'trp_images_lock' );
		// The task may have been stopped while this batch ran.
		if ( ! is_array( get_option( self::QUEUE ) ) ) {
			return;
		}
		update_option( self::QUEUE, $q, false );
		if ( empty( $q['finished'] ) ) {
			wp_schedule_single_event( time() + 5, 'trp_images_batch' );
		}
	}

	/**
	 * Card in Transara › Tools.
	 */
	public static function card() {
		$q     = get_option( self::QUEUE );
		$stats = self::stats();
		$tasks = self::tasks();
		echo '<section class="transara-card"><h2>' . esc_html__( 'AVIF and image compression', 'transara-pro' ) . '</h2>';
		if ( $stats['saved'] > 0 ) {
			/* translators: 1: size saved, 2: number of images. */
			echo '<p class="transara-big">' . esc_html( size_format( $stats['saved'], 1 ) ) . '</p><p>' . esc_html( sprintf( _n( 'saved by compressing %2$s image.', 'saved by compressing %2$s images.', $stats['images'], 'transara-pro' ), size_format( $stats['saved'], 1 ), number_format_i18n( $stats['images'] ) ) ) . '</p>';
		}
		if ( is_array( $q ) && isset( $tasks[ $q['task'] ] ) ) {
			$line = sprintf(
				/* translators: 1: task name, 2: images done, 3: total. */
				__( '%1$s: %2$s of %3$s images done', 'transara-pro' ),
				$tasks[ $q['task'] ],
				number_format_i18n( (int) $q['done'] ),
				number_format_i18n( (int) $q['total'] )
			);
			if ( 'compress' === $q['task'] ) {
				/* translators: %s: size saved. */
				$line .= ', ' . sprintf( __( '%s saved', 'transara-pro' ), size_format( (int) $q['saved'], 1 ) );
			} elseif ( 'avif' === $q['task'] ) {
				/* translators: %s: number of files. */
				$line .= ', ' . sprintf( __( '%s AVIF files made', 'transara-pro' ), number_format_i18n( (int) $q['made'] ) );
			} else {
				/* translators: %s: number of files. */
				$line .= ', ' . sprintf( __( '%s files put back', 'transara-pro' ), number_format_i18n( (int) $q['made'] ) );
			}
			echo '<p>' . esc_html( $line . '.' ) . ( empty( $q['finished'] ) ? ' ' . esc_html__( 'Still working…', 'transara-pro' ) . ' ' . Transara_Admin::action_button( 'trp_images_start', __( 'Stop', 'transara-pro' ), 'secondary', array( 'task' => 'stop' ) ) : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		}
		if ( ! self::supported() ) {
			echo '<p class="transara-warn">' . esc_html__( 'This server cannot make AVIF images. Ask your host to enable AVIF in GD (PHP 8.1 or newer) or Imagick. Compression still works.', 'transara-pro' ) . '</p>';
		}
		echo '<p>' . esc_html__( 'Compress the JPEG and PNG images already in your media library (and scale down very large ones), or make AVIF copies of them. Originals are copied to uploads/transara-originals first.', 'transara-pro' ) . '</p><p>';
		echo Transara_Admin::action_button( 'trp_images_start', __( 'Compress existing images', 'transara-pro' ), 'secondary', array( 'task' => 'compress' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		if ( self::supported() ) {
			echo Transara_Admin::action_button( 'trp_images_start', __( 'Make AVIF copies', 'transara-pro' ), 'secondary', array( 'task' => 'avif' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		}
		if ( $stats['images'] > 0 || self::count( 'restore' ) > 0 ) {
			echo Transara_Admin::action_button( 'trp_images_start', __( 'Restore originals', 'transara-pro' ), 'secondary', array( 'task' => 'restore' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		}
		echo '</p><p class="description">' . esc_html__( 'If you delete Transara Pro, your settings are removed but the image files stay: AVIF and WebP copies next to your images, and the saved originals in uploads/transara-originals (delete that folder yourself if you no longer need it).', 'transara-pro' ) . '</p></section>';
	}
}
