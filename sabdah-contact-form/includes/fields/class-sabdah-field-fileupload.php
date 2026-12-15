<?php
/**
 * File Upload field.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * File Upload. One file (<input type="file">) or several (multiple, with a max count).
 *
 * Flow for the submit handler:
 *   $files = $type->get_value_submission( $field, $form );   // list of $_FILES items
 *   $error = $type->validate( $field, $files, $form );
 *   $urls  = Sabdah_Field_Fileupload::save_files( $field, $form, $files );
 *   $value = $type->sanitize( $field, $urls );                // URL string, or JSON array when multiple
 */
class Sabdah_Field_Fileupload extends Sabdah_Field {

	/**
	 * Type info.
	 */
	protected function setup() {
		$this->type        = 'fileupload';
		$this->group       = 'advanced';
		$this->title       = __( 'File Upload', 'sabdah-contact-form' );
		$this->icon        = 'dashicons-upload';
		$this->description = __( 'Let visitors send you one or more files.', 'sabdah-contact-form' );
	}

	/**
	 * Editor settings.
	 *
	 * @return array
	 */
	public function settings() {
		return array( 'label', 'description', 'file_extensions', 'file_size', 'multiple_files', 'required', 'error_message', 'css_class', 'label_placement', 'description_placement', 'admin_label', 'visibility', 'conditional_logic', 'column_span' );
	}

	/**
	 * Extra defaults.
	 *
	 * @return array
	 */
	protected function type_defaults() {
		return array(
			'allowedExtensions' => '',
			'maxFileSize'       => '',
			'multipleFiles'     => 0,
			'maxFiles'          => '',
		);
	}

	/**
	 * Extensions that are never accepted, whatever the field allows.
	 *
	 * @return array
	 */
	public static function denied_extensions() {
		$list = array( 'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phps', 'pht', 'phtml', 'phar', 'inc', 'exe', 'com', 'bat', 'cmd', 'msi', 'dll', 'scr', 'vb', 'vbs', 'vbe', 'ws', 'wsf', 'wsh', 'ps1', 'ps2', 'psm1', 'sh', 'bash', 'zsh', 'csh', 'ksh', 'js', 'mjs', 'cjs', 'jsp', 'jspx', 'asp', 'aspx', 'asa', 'cer', 'cgi', 'pl', 'py', 'pyc', 'rb', 'jar', 'hta', 'lnk', 'svg', 'svgz', 'html', 'htm', 'shtml', 'xhtml', 'xht', 'xml', 'htaccess', 'htpasswd', 'ini', 'swf', 'tmp', 'reg', 'app', 'apk', 'bin', 'run', 'elf', 'so', 'cpl', 'gadget', 'msp', 'mst', 'sct', 'xsl', 'xslt' );
		/**
		 * Filter the extensions that are always refused. Do not make this list shorter unless you know why.
		 *
		 * @param array $list Extensions.
		 */
		return array_map( 'strtolower', (array) apply_filters( 'sabdah_denied_file_extensions', $list ) );
	}

	/**
	 * Does a file name use a refused extension (any part after a dot, so "a.php.jpg" is refused too).
	 *
	 * @param string $name File name.
	 * @return bool
	 */
	public static function has_denied_extension( $name ) {
		$parts = explode( '.', strtolower( (string) $name ) );
		array_shift( $parts );
		$deny = self::denied_extensions();
		foreach ( $parts as $p ) {
			if ( in_array( trim( $p ), $deny, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Allowed extensions of the field (lowercase, no dots). Empty = WordPress allowed types.
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public static function allowed_extensions( $field ) {
		$raw  = isset( $field['allowedExtensions'] ) ? (string) $field['allowedExtensions'] : '';
		$list = array();
		foreach ( preg_split( '/[\s,;|]+/', strtolower( $raw ) ) as $e ) {
			$e = trim( $e, ". \t" );
			if ( '' !== $e && preg_match( '/^[a-z0-9]+$/', $e ) && ! in_array( $e, self::denied_extensions(), true ) ) {
				$list[] = $e;
			}
		}
		return array_values( array_unique( $list ) );
	}

	/**
	 * Max file size in bytes (field setting in MB, never above the server limit).
	 *
	 * @param array $field Field.
	 * @return int
	 */
	public static function max_bytes( $field ) {
		$server = (int) wp_max_upload_size();
		$mb     = isset( $field['maxFileSize'] ) ? (float) $field['maxFileSize'] : 0;
		$bytes  = $mb > 0 ? (int) round( $mb * 1048576 ) : $server;
		return $server > 0 ? min( $bytes, $server ) : $bytes;
	}

	/**
	 * Several files allowed.
	 *
	 * @param array $field Field.
	 * @return bool
	 */
	public static function is_multiple( $field ) {
		return ! empty( $field['multipleFiles'] );
	}

	/**
	 * Max number of files (0 = no limit) when multiple.
	 *
	 * @param array $field Field.
	 * @return int
	 */
	public static function max_files( $field ) {
		return self::is_multiple( $field ) ? max( 0, (int) ( isset( $field['maxFiles'] ) ? $field['maxFiles'] : 0 ) ) : 1;
	}

	/**
	 * Input plus the rules line.
	 *
	 * @param array  $field   Field.
	 * @param mixed  $value   Value (stored URLs when editing an entry).
	 * @param array  $form    Form.
	 * @param string $context Context.
	 * @return string
	 */
	protected function render_input( $field, $value, $form, $context ) {
		$exts     = self::allowed_extensions( $field );
		$multi    = self::is_multiple( $field );
		$max      = self::max_files( $field );
		$bytes    = self::max_bytes( $field );
		$rules_id = $this->dom_id( $field, 'rules' );
		$by       = trim( ( isset( $this->state['describedby'] ) ? $this->state['describedby'] : '' ) . ' ' . $rules_id );
		$a        = $this->control_attrs(
			$field,
			'',
			array(
				'type'                   => 'file',
				'class'                  => 'sabdah-input sabdah-file ' . $this->size_class( $field ),
				'multiple'               => $multi,
				'accept'                 => $exts ? '.' . implode( ',.', $exts ) : null,
				'data-sabdah-max-size'   => $bytes,
				'data-sabdah-max-files'  => $multi && $max ? $max : null,
				'data-sabdah-extensions' => $exts ? implode( ',', $exts ) : null,
				'aria-describedby'       => $by,
			)
		);
		if ( $multi && isset( $a['name'] ) ) {
			$a['name'] .= '[]';
		}
		$rules = array();
		if ( $exts ) {
			/* translators: %s: list of file extensions. */
			$rules[] = sprintf( __( 'Accepted file types: %s.', 'sabdah-contact-form' ), implode( ', ', $exts ) );
		}
		/* translators: %s: size like 2 MB. */
		$rules[] = sprintf( __( 'Max. file size: %s.', 'sabdah-contact-form' ), size_format( $bytes ) );
		if ( $multi && $max ) {
			/* translators: %d: number of files. */
			$rules[] = sprintf( __( 'Max. files: %d.', 'sabdah-contact-form' ), $max );
		}
		$html = '<input' . $this->attrs( $a ) . ' /><div class="sabdah-file-rules" id="' . esc_attr( $rules_id ) . '">' . esc_html( implode( ' ', $rules ) ) . '</div>';
		$urls = $this->urls( $value );
		if ( $urls ) {
			$html .= '<ul class="sabdah-file-list">';
			foreach ( $urls as $u ) {
				$html .= '<li><a href="' . esc_url( $u ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( self::file_name( $u ) ) . '</a></li>';
			}
			$html .= '</ul>';
		}
		return $html;
	}

	/**
	 * Stored URLs from a value (URL string or JSON array).
	 *
	 * @param mixed $value Value.
	 * @return array
	 */
	protected function urls( $value ) {
		if ( is_array( $value ) ) {
			$list = $value;
		} else {
			$value = trim( (string) $value );
			if ( '' === $value ) {
				return array();
			}
			$d    = '[' === substr( $value, 0, 1 ) ? json_decode( $value, true ) : null;
			$list = is_array( $d ) ? $d : array( $value );
		}
		$out = array();
		foreach ( $list as $u ) {
			if ( is_string( $u ) && preg_match( '#^https?://#i', $u ) ) {
				$out[] = $u;
			}
		}
		return $out;
	}

	/**
	 * File name from a URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function file_name( $url ) {
		$path = wp_parse_url( (string) $url, PHP_URL_PATH );
		return rawurldecode( wp_basename( is_string( $path ) ? $path : (string) $url ) );
	}

	/**
	 * Submitted files as a list of array( name, type, tmp_name, error, size ). Empty slots removed.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @return array
	 */
	public function get_value_submission( $field, $form ) {
		$key = $this->input_name( $field );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Front form, checked by the submit handler.
		if ( empty( $_FILES[ $key ] ) || ! is_array( $_FILES[ $key ] ) ) {
			return array();
		}
		$f   = $_FILES[ $key ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File data is checked in validate() and save_files().
		$out = array();
		if ( is_array( $f['name'] ) ) {
			foreach ( array_keys( $f['name'] ) as $i ) {
				$item = array(
					'name'     => isset( $f['name'][ $i ] ) ? (string) $f['name'][ $i ] : '',
					'type'     => isset( $f['type'][ $i ] ) ? (string) $f['type'][ $i ] : '',
					'tmp_name' => isset( $f['tmp_name'][ $i ] ) ? (string) $f['tmp_name'][ $i ] : '',
					'error'    => isset( $f['error'][ $i ] ) ? (int) $f['error'][ $i ] : UPLOAD_ERR_NO_FILE,
					'size'     => isset( $f['size'][ $i ] ) ? (int) $f['size'][ $i ] : 0,
				);
				if ( UPLOAD_ERR_NO_FILE !== $item['error'] && '' !== $item['name'] ) {
					$out[] = $item;
				}
			}
		} else {
			$item = array(
				'name'     => (string) $f['name'],
				'type'     => isset( $f['type'] ) ? (string) $f['type'] : '',
				'tmp_name' => isset( $f['tmp_name'] ) ? (string) $f['tmp_name'] : '',
				'error'    => isset( $f['error'] ) ? (int) $f['error'] : UPLOAD_ERR_NO_FILE,
				'size'     => isset( $f['size'] ) ? (int) $f['size'] : 0,
			);
			if ( UPLOAD_ERR_NO_FILE !== $item['error'] && '' !== $item['name'] ) {
				$out[] = $item;
			}
		}
		return $out;
	}

	/**
	 * Empty: no file items and no stored URL.
	 *
	 * @param array $field Field.
	 * @param mixed $value Value.
	 * @return bool
	 */
	public function is_value_empty( $field, $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $v ) {
				if ( ( is_array( $v ) && ! empty( $v['name'] ) ) || ( is_string( $v ) && '' !== trim( $v ) ) ) {
					return false;
				}
			}
			return true;
		}
		return ! $this->urls( $value );
	}

	/**
	 * Check count, upload errors, size, extension and real file type.
	 *
	 * @param array $field Field.
	 * @param mixed $value File list (or stored URLs when editing).
	 * @param array $form  Form.
	 * @return string
	 */
	protected function validate_value( $field, $value, $form ) {
		if ( ! is_array( $value ) ) {
			return '';
		}
		$files = array();
		foreach ( $value as $v ) {
			if ( is_array( $v ) && isset( $v['name'] ) ) {
				$files[] = $v;
			}
		}
		if ( ! $files ) {
			return '';
		}
		$max = self::max_files( $field );
		if ( ( ! self::is_multiple( $field ) && count( $files ) > 1 ) || ( $max && count( $files ) > $max ) ) {
			/* translators: %d: number of files. */
			return sprintf( _n( 'You can send at most %d file.', 'You can send at most %d files.', max( 1, $max ), 'sabdah-contact-form' ), max( 1, $max ) );
		}
		foreach ( $files as $f ) {
			$msg = self::check_file( $field, $f );
			if ( '' !== $msg ) {
				return $msg;
			}
		}
		return '';
	}

	/**
	 * Check one file. '' when fine.
	 *
	 * @param array $field Field.
	 * @param array $f     File item.
	 * @return string
	 */
	public static function check_file( $field, $f ) {
		$name = isset( $f['name'] ) ? (string) $f['name'] : '';
		$err  = isset( $f['error'] ) ? (int) $f['error'] : UPLOAD_ERR_OK;
		if ( UPLOAD_ERR_INI_SIZE === $err || UPLOAD_ERR_FORM_SIZE === $err ) {
			/* translators: %s: file name. */
			return sprintf( __( 'The file %s is too big.', 'sabdah-contact-form' ), $name );
		}
		if ( UPLOAD_ERR_OK !== $err ) {
			/* translators: %s: file name. */
			return sprintf( __( 'The file %s could not be uploaded. Please try again.', 'sabdah-contact-form' ), $name );
		}
		$bytes = self::max_bytes( $field );
		if ( isset( $f['size'] ) && (int) $f['size'] > $bytes ) {
			/* translators: 1: file name, 2: size like 2 MB. */
			return sprintf( __( 'The file %1$s is too big. The biggest size is %2$s.', 'sabdah-contact-form' ), $name, size_format( $bytes ) );
		}
		$ext     = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$allowed = self::allowed_extensions( $field );
		if ( '' === $ext || self::has_denied_extension( $name ) || ( $allowed && ! in_array( $ext, $allowed, true ) ) ) {
			/* translators: %s: file name. */
			return sprintf( __( 'The file type of %s is not allowed.', 'sabdah-contact-form' ), $name );
		}
		$tmp = isset( $f['tmp_name'] ) ? (string) $f['tmp_name'] : '';
		if ( '' !== $tmp && is_file( $tmp ) ) {
			$check = wp_check_filetype_and_ext( $tmp, $name );
			if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
				/* translators: %s: file name. */
				return sprintf( __( 'The file type of %s is not allowed.', 'sabdah-contact-form' ), $name );
			}
			if ( strtolower( $check['ext'] ) !== $ext && ( $allowed && ! in_array( strtolower( $check['ext'] ), $allowed, true ) ) ) {
				/* translators: %s: file name. */
				return sprintf( __( 'The file %s does not match its type.', 'sabdah-contact-form' ), $name );
			}
		}
		return '';
	}

	/**
	 * Move uploaded files into the form's upload folder. Files that fail the checks are skipped.
	 *
	 * @param array $field Field.
	 * @param array $form  Form.
	 * @param array $files File list from get_value_submission().
	 * @return array URLs of the saved files.
	 */
	public static function save_files( $field, $form, $files ) {
		if ( ! class_exists( 'Sabdah_Entries' ) || ! is_array( $files ) ) {
			return array();
		}
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$dir     = Sabdah_Entries::upload_dir( isset( $form['id'] ) ? (int) $form['id'] : 0 );
		$set_dir = static function ( $up ) use ( $dir ) {
			$up['path']    = untrailingslashit( $dir['path'] );
			$up['url']     = untrailingslashit( $dir['url'] );
			$up['subdir']  = '';
			$up['basedir'] = untrailingslashit( $dir['path'] );
			$up['baseurl'] = untrailingslashit( $dir['url'] );
			$up['error']   = false;
			return $up;
		};
		$urls  = array();
		$max   = self::max_files( $field );
		$count = 0;
		add_filter( 'upload_dir', $set_dir, 999 );
		foreach ( $files as $f ) {
			if ( ! is_array( $f ) || empty( $f['name'] ) || '' !== self::check_file( $field, $f ) ) {
				continue;
			}
			if ( $max && $count >= $max ) {
				break;
			}
			$ext       = strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) );
			$overrides = array(
				'test_form'                => false,
				'unique_filename_callback' => static function ( $folder, $name, $ext_with_dot ) use ( $ext ) {
					do {
						$new = strtolower( wp_generate_password( 20, false, false ) ) . '.' . $ext;
					} while ( file_exists( trailingslashit( $folder ) . $new ) );
					return $new;
				},
			);
			$allowed = self::allowed_extensions( $field );
			if ( $allowed ) {
				$mimes = array();
				foreach ( get_allowed_mime_types() as $exts => $mime ) {
					foreach ( explode( '|', $exts ) as $e ) {
						if ( in_array( $e, $allowed, true ) ) {
							$mimes[ $exts ] = $mime;
						}
					}
				}
				$overrides['mimes'] = $mimes;
			}
			/**
			 * Filter the overrides given to wp_handle_upload() for Sabdah uploads.
			 *
			 * @param array $overrides Overrides.
			 * @param array $field     Field.
			 * @param array $form      Form.
			 */
			$overrides = apply_filters( 'sabdah_upload_overrides', $overrides, $field, $form );
			/**
			 * Upload handler: 'wp_handle_upload' (default, real browser uploads) or 'wp_handle_sideload'
			 * (files already on the server, for imports and tests).
			 *
			 * @param string $handler Function name.
			 */
			$handler = 'wp_handle_sideload' === apply_filters( 'sabdah_upload_handler', 'wp_handle_upload', $field, $form ) ? 'wp_handle_sideload' : 'wp_handle_upload';
			$result  = 'wp_handle_sideload' === $handler ? wp_handle_sideload( $f, $overrides ) : wp_handle_upload( $f, $overrides );
			if ( is_array( $result ) && ! empty( $result['url'] ) && empty( $result['error'] ) ) {
				$urls[] = $result['url'];
				++$count;
				/**
				 * A file was saved for a form.
				 *
				 * @param array $result wp_handle_upload() result (file, url, type).
				 * @param array $field  Field.
				 * @param array $form   Form.
				 */
				do_action( 'sabdah_file_saved', $result, $field, $form );
			}
		}
		remove_filter( 'upload_dir', $set_dir, 999 );
		return $urls;
	}

	/**
	 * Value to store: URL string, or JSON array of URLs when multiple.
	 *
	 * @param array $field Field.
	 * @param mixed $value URLs (array) or stored value.
	 * @return string
	 */
	public function sanitize( $field, $value ) {
		$urls = array();
		foreach ( $this->urls( $value ) as $u ) {
			$u = esc_url_raw( $u, array( 'http', 'https' ) );
			if ( '' !== $u ) {
				$urls[] = $u;
			}
		}
		if ( ! $urls ) {
			return '';
		}
		return self::is_multiple( $field ) ? (string) wp_json_encode( array_values( $urls ) ) : $urls[0];
	}

	/**
	 * Logic value: list of file names.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public function entry_values( $field, $entry ) {
		$names = array();
		foreach ( $this->urls( $this->entry_value( $field, $entry ) ) as $u ) {
			$names[] = self::file_name( $u );
		}
		return array( (string) (int) $field['id'] => self::is_multiple( $field ) ? $names : ( $names ? $names[0] : '' ) );
	}

	/**
	 * Display: links with the file names (text: URLs, one per line).
	 *
	 * @param array  $field  Field.
	 * @param array  $entry  Entry.
	 * @param string $format html|text.
	 * @return string
	 */
	public function display( $field, $entry, $format = 'html' ) {
		$urls = $this->urls( $this->entry_value( $field, $entry ) );
		if ( ! $urls ) {
			return '';
		}
		if ( 'html' !== $format ) {
			return implode( "\n", $urls );
		}
		$items = array();
		foreach ( $urls as $u ) {
			$items[] = '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( self::file_name( $u ) ) . '</a>';
		}
		return count( $items ) > 1 ? '<ul class="sabdah-value-list"><li>' . implode( '</li><li>', $items ) . '</li></ul>' : $items[0];
	}

	/**
	 * CSV: URLs separated by " , ".
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return string
	 */
	public function export( $field, $entry ) {
		return implode( ' , ', $this->urls( $this->entry_value( $field, $entry ) ) );
	}

	/**
	 * Stored URLs.
	 *
	 * @param array $field Field.
	 * @param array $entry Entry.
	 * @return array
	 */
	public function file_urls( $field, $entry ) {
		return $this->urls( $this->entry_value( $field, $entry ) );
	}

	/**
	 * Files are never prepopulated or defaulted.
	 *
	 * @param array $field  Field.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return string
	 */
	public function initial_value( $field, $form, $values = array() ) {
		return '';
	}
}
