<?php
/**
 * Import/Export screen: export entries to CSV, export forms to JSON, import forms from JSON.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Import and export.
 */
class Sabdah_Import_Export {

	/**
	 * Nonce action.
	 */
	const NONCE = 'sabdah_import_export';

	/**
	 * Largest import file in bytes.
	 */
	const MAX_IMPORT = 5242880;

	/**
	 * Keys that may hold HTML in imported forms.
	 *
	 * @var array
	 */
	private static $html_keys = array( 'label', 'description', 'content', 'message', 'consentText', 'consentDescription', 'errorMessage', 'requireLoginMessage', 'scheduleMessage', 'schedulePendingMessage', 'limitEntriesMessage', 'completionText' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_sabdah_export_entries', array( __CLASS__, 'handle_export_entries' ) );
		add_action( 'admin_post_sabdah_export_forms', array( __CLASS__, 'handle_export_forms' ) );
		add_action( 'admin_post_sabdah_import_forms', array( __CLASS__, 'handle_import_forms' ) );
	}

	/**
	 * Scripts and styles.
	 */
	public static function assets() {
		$c = Sabdah_Admin::current();
		if ( 'sabdah_export' !== $c['page'] ) {
			return;
		}
		wp_enqueue_style( 'sabdah-entries', SABDAH_URL . 'assets/css/entries.css', array( 'sabdah-admin', 'dashicons' ), SABDAH_VERSION );
		wp_enqueue_script( 'sabdah-entries', SABDAH_URL . 'assets/js/entries.js', array(), SABDAH_VERSION, true );
	}

	/**
	 * Tabs: key => array( label, dashicon ).
	 *
	 * @return array
	 */
	private static function tabs() {
		return array(
			'export_entries' => array( __( 'Export Entries', 'sabdah-contact-form' ), 'dashicons-media-spreadsheet' ),
			'export_forms'   => array( __( 'Export Forms', 'sabdah-contact-form' ), 'dashicons-upload' ),
			'import_forms'   => array( __( 'Import Forms', 'sabdah-contact-form' ), 'dashicons-download' ),
		);
	}

	/**
	 * Screen.
	 */
	public static function render() {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab only.
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'export_entries';
		$tabs = self::tabs();
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'export_entries';
		Sabdah_Admin::header( null, '', __( 'Import/Export', 'sabdah-contact-form' ) );
		echo '<div class="sabdah-split sabdah-ie">';
		echo '<nav aria-label="' . esc_attr__( 'Import and export', 'sabdah-contact-form' ) . '"><ul class="sabdah-subnav">';
		foreach ( $tabs as $key => $t ) {
			$url = add_query_arg(
				array(
					'page' => 'sabdah_export',
					'tab'  => $key,
				),
				admin_url( 'admin.php' )
			);
			echo '<li><a href="' . esc_url( $url ) . '"' . ( $key === $tab ? ' class="is-active" aria-current="page"' : '' ) . '><span class="dashicons ' . esc_attr( $t[1] ) . '" aria-hidden="true"></span>' . esc_html( $t[0] ) . '</a></li>';
		}
		echo '</ul></nav><div class="sabdah-ie__content">';
		call_user_func( array( __CLASS__, 'render_' . $tab ) );
		echo '</div></div>';
		Sabdah_Admin::footer();
	}

	/**
	 * Messages after a redirect.
	 */
	private static function render_message() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		$err = isset( $_GET['sabdah_error'] ) ? sanitize_key( wp_unslash( $_GET['sabdah_error'] ) ) : '';
		// phpcs:enable
		$map = array(
			'noform'    => __( 'Please select a form.', 'sabdah-contact-form' ),
			'nofields'  => __( 'Please select at least one field.', 'sabdah-contact-form' ),
			'noforms'   => __( 'Please select at least one form.', 'sabdah-contact-form' ),
			'nofile'    => __( 'Please choose a file to import.', 'sabdah-contact-form' ),
			'toobig'    => __( 'This file is too big.', 'sabdah-contact-form' ),
			'badfile'   => __( 'This file is not a valid Sabdah forms file.', 'sabdah-contact-form' ),
			'noentries' => __( 'No entries match your choices.', 'sabdah-contact-form' ),
		);
		if ( isset( $map[ $err ] ) ) {
			echo Sabdah_Admin::notice( $map[ $err ], 'error' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
		}
	}

	/**
	 * Export entries tab.
	 */
	private static function render_export_entries() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Form choice only.
		$form_id = isset( $_GET['form'] ) ? absint( $_GET['form'] ) : 0;
		$form    = $form_id ? Sabdah_Forms::get( $form_id ) : null;
		$forms   = Sabdah_Forms::all();
		echo '<section class="sabdah-card"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Export Entries', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
		self::render_message();
		echo '<p>' . esc_html__( 'Choose a form, then the fields you want. You can also pick a date range and filters. Click Download to get a CSV file you can open in Excel, Numbers or Google Sheets.', 'sabdah-contact-form' ) . '</p>';

		echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="sabdah-ie__row">';
		echo '<input type="hidden" name="page" value="sabdah_export" /><input type="hidden" name="tab" value="export_entries" />';
		echo '<label class="sabdah-ie__label" for="sabdah-export-form">' . esc_html__( 'Select a form', 'sabdah-contact-form' ) . '</label>';
		echo '<div class="sabdah-ie__control"><select id="sabdah-export-form" name="form" class="sabdah-wide" data-sabdah-autosubmit><option value="">' . esc_html__( 'Select a form', 'sabdah-contact-form' ) . '</option>';
		foreach ( $forms as $f ) {
			echo '<option value="' . esc_attr( $f['id'] ) . '"' . selected( $form_id, (int) $f['id'], false ) . '>' . esc_html( $f['title'] ) . '</option>';
		}
		echo '</select><noscript><button type="submit" class="sabdah-btn sabdah-btn--ghost">' . esc_html__( 'Choose', 'sabdah-contact-form' ) . '</button></noscript></div></form>';

		if ( $form ) {
			$options = self::export_options( $form );
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sabdah-ie__export">';
			echo '<input type="hidden" name="action" value="sabdah_export_entries" /><input type="hidden" name="form_id" value="' . esc_attr( $form['id'] ) . '" />';
			wp_nonce_field( self::NONCE );

			echo '<div class="sabdah-ie__row"><span class="sabdah-ie__label" id="sabdah-export-fields-label">' . esc_html__( 'Select fields', 'sabdah-contact-form' ) . '</span><div class="sabdah-ie__control">';
			echo '<div class="sabdah-checklist" role="group" aria-labelledby="sabdah-export-fields-label">';
			echo '<label class="sabdah-check sabdah-checklist__all"><input type="checkbox" checked data-sabdah-check-group="sabdah-export-keys" /> <strong>' . esc_html__( 'Select all', 'sabdah-contact-form' ) . '</strong></label>';
			foreach ( $options as $key => $label ) {
				echo '<label class="sabdah-check"><input type="checkbox" name="keys[]" value="' . esc_attr( $key ) . '" checked data-sabdah-group="sabdah-export-keys" /> ' . esc_html( $label ) . '</label>';
			}
			echo '</div></div></div>';

			// Filters.
			$filter_fields = array();
			foreach ( Sabdah_Entries_Admin::column_options( $form ) as $key => $label ) {
				$filter_fields[ $key ] = $label;
			}
			$ops = array(
				'is'       => __( 'is', 'sabdah-contact-form' ),
				'isnot'    => __( 'is not', 'sabdah-contact-form' ),
				'contains' => __( 'contains', 'sabdah-contact-form' ),
				'gt'       => __( 'greater than', 'sabdah-contact-form' ),
				'lt'       => __( 'less than', 'sabdah-contact-form' ),
			);
			echo '<div class="sabdah-ie__row"><span class="sabdah-ie__label" id="sabdah-export-filter-label">' . esc_html__( 'Conditional filter', 'sabdah-contact-form' ) . '</span><div class="sabdah-ie__control">';
			echo '<p class="description">' . esc_html__( 'Optional. Export only entries that match all of these rules.', 'sabdah-contact-form' ) . '</p>';
			echo '<div class="sabdah-filter-rows" data-sabdah-filter-rows role="group" aria-labelledby="sabdah-export-filter-label">';
			echo '<div class="sabdah-filter-row" data-sabdah-filter-row>';
			echo '<select name="filter_key[]" aria-label="' . esc_attr__( 'Field', 'sabdah-contact-form' ) . '"><option value="">' . esc_html__( 'Choose a field', 'sabdah-contact-form' ) . '</option>';
			foreach ( $filter_fields as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
			}
			echo '</select><select name="filter_op[]" aria-label="' . esc_attr__( 'Operator', 'sabdah-contact-form' ) . '">';
			foreach ( $ops as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
			}
			echo '</select><input type="text" name="filter_value[]" aria-label="' . esc_attr__( 'Value', 'sabdah-contact-form' ) . '" />';
			echo '<button type="button" class="sabdah-icon-btn" data-sabdah-filter-add title="' . esc_attr__( 'Add a rule', 'sabdah-contact-form' ) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Add a rule', 'sabdah-contact-form' ) . '</span></button>';
			echo '<button type="button" class="sabdah-icon-btn" data-sabdah-filter-remove title="' . esc_attr__( 'Remove this rule', 'sabdah-contact-form' ) . '"><span class="dashicons dashicons-minus" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Remove this rule', 'sabdah-contact-form' ) . '</span></button>';
			echo '</div></div></div></div>';

			echo '<div class="sabdah-ie__row"><span class="sabdah-ie__label">' . esc_html__( 'Date range', 'sabdah-contact-form' ) . '</span><div class="sabdah-ie__control sabdah-ie__dates">';
			echo '<label for="sabdah-export-start">' . esc_html__( 'Start', 'sabdah-contact-form' ) . '</label><input type="date" id="sabdah-export-start" name="start" />';
			echo '<label for="sabdah-export-end">' . esc_html__( 'End', 'sabdah-contact-form' ) . '</label><input type="date" id="sabdah-export-end" name="end" />';
			echo '<p class="description">' . esc_html__( 'Leave empty to export all dates.', 'sabdah-contact-form' ) . '</p></div></div>';

			echo '<div class="sabdah-ie__row"><label class="sabdah-ie__label" for="sabdah-export-status">' . esc_html__( 'Entries', 'sabdah-contact-form' ) . '</label><div class="sabdah-ie__control"><select id="sabdah-export-status" name="status">';
			foreach ( array(
				'active' => __( 'Active entries', 'sabdah-contact-form' ),
				'star'   => __( 'Starred entries', 'sabdah-contact-form' ),
				'unread' => __( 'Unread entries', 'sabdah-contact-form' ),
				'spam'   => __( 'Spam', 'sabdah-contact-form' ),
				'trash'  => __( 'Trash', 'sabdah-contact-form' ),
			) as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
			}
			echo '</select></div></div>';

			echo '<div class="sabdah-ie__row"><span class="sabdah-ie__label"></span><div class="sabdah-ie__control"><button type="submit" class="sabdah-btn"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__( 'Download CSV', 'sabdah-contact-form' ) . '</button></div></div>';
			echo '</form>';
		}
		echo '</div></section>';
		echo '<p class="sabdah-aarye-line"><span class="dashicons dashicons-randomize" aria-hidden="true"></span>' . esc_html__( 'Send entries to Google Sheets, CRMs, Airtable, Notion or a webhook with Aarye Marketing Addon Pro.', 'sabdah-contact-form' ) . ' <a class="sabdah-link" href="https://laghavi.site/aarye-marketing-addon/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Learn more', 'sabdah-contact-form' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'sabdah-contact-form' ) . '</span></a></p>';
	}

	/**
	 * Export forms tab.
	 */
	private static function render_export_forms() {
		$forms = Sabdah_Forms::all();
		echo '<section class="sabdah-card"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Export Forms', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
		self::render_message();
		echo '<p>' . esc_html__( 'Choose the forms to export. You get a JSON file with the fields, settings, confirmations, notifications and design of each form. Import it on another site with Import Forms.', 'sabdah-contact-form' ) . '</p>';
		if ( ! $forms ) {
			echo '<p class="sabdah-muted">' . esc_html__( 'You have no forms yet.', 'sabdah-contact-form' ) . '</p></div></section>';
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="sabdah_export_forms" />';
		wp_nonce_field( self::NONCE );
		echo '<div class="sabdah-ie__row"><span class="sabdah-ie__label" id="sabdah-export-forms-label">' . esc_html__( 'Select forms', 'sabdah-contact-form' ) . '</span><div class="sabdah-ie__control"><div class="sabdah-checklist" role="group" aria-labelledby="sabdah-export-forms-label">';
		echo '<label class="sabdah-check sabdah-checklist__all"><input type="checkbox" data-sabdah-check-group="sabdah-export-forms" /> <strong>' . esc_html__( 'Select all', 'sabdah-contact-form' ) . '</strong></label>';
		foreach ( $forms as $f ) {
			echo '<label class="sabdah-check"><input type="checkbox" name="forms[]" value="' . esc_attr( $f['id'] ) . '" data-sabdah-group="sabdah-export-forms" /> ' . esc_html( $f['title'] ) . ' <span class="sabdah-muted">#' . esc_html( $f['id'] ) . '</span></label>';
		}
		echo '</div></div></div>';
		echo '<div class="sabdah-ie__row"><span class="sabdah-ie__label"></span><div class="sabdah-ie__control"><button type="submit" class="sabdah-btn"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__( 'Download export file', 'sabdah-contact-form' ) . '</button></div></div>';
		echo '</form></div></section>';
	}

	/**
	 * Import forms tab.
	 */
	private static function render_import_forms() {
		echo '<section class="sabdah-card"><div class="sabdah-card__head"><h2 class="sabdah-card__title">' . esc_html__( 'Import Forms', 'sabdah-contact-form' ) . '</h2></div><div class="sabdah-card__body">';
		self::render_message();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( ! empty( $_GET['imported'] ) ) {
			$key    = 'sabdah_import_' . get_current_user_id();
			$result = get_transient( $key );
			delete_transient( $key );
			if ( is_array( $result ) && $result ) {
				/* translators: %d: number of forms. */
				echo Sabdah_Admin::notice( sprintf( _n( '%d form imported.', '%d forms imported.', count( $result ), 'sabdah-contact-form' ), count( $result ) ), 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
				echo '<ul class="sabdah-import-result">';
				foreach ( $result as $row ) {
					echo '<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><strong>' . esc_html( $row['title'] ) . '</strong> <span class="sabdah-muted">#' . esc_html( $row['id'] ) . '</span> ';
					echo '<a class="sabdah-link" href="' . esc_url( Sabdah_Admin::url( array( 'id' => $row['id'] ) ) ) . '">' . esc_html__( 'Edit', 'sabdah-contact-form' ) . '</a> · ';
					echo '<a class="sabdah-link" href="' . esc_url( Sabdah_Admin::url( array( 'id' => $row['id'], 'view' => 'settings' ) ) ) . '">' . esc_html__( 'Settings', 'sabdah-contact-form' ) . '</a></li>';
				}
				echo '</ul>';
			}
		}
		echo '<p>' . esc_html__( 'Choose a Sabdah forms file (.json) made with Export Forms. Each form is added as a new form. Your current forms do not change.', 'sabdah-contact-form' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data">';
		echo '<input type="hidden" name="action" value="sabdah_import_forms" />';
		wp_nonce_field( self::NONCE );
		echo '<div class="sabdah-ie__row"><label class="sabdah-ie__label" for="sabdah-import-file">' . esc_html__( 'Select file', 'sabdah-contact-form' ) . '</label><div class="sabdah-ie__control"><input type="file" id="sabdah-import-file" name="sabdah_import" accept=".json,application/json" required />';
		/* translators: %s: file size like 5 MB. */
		echo '<p class="description">' . esc_html( sprintf( __( 'Largest file: %s.', 'sabdah-contact-form' ), size_format( self::MAX_IMPORT ) ) ) . '</p></div></div>';
		echo '<div class="sabdah-ie__row"><span class="sabdah-ie__label"></span><div class="sabdah-ie__control"><button type="submit" class="sabdah-btn"><span class="dashicons dashicons-upload" aria-hidden="true"></span>' . esc_html__( 'Import', 'sabdah-contact-form' ) . '</button></div></div>';
		echo '</form></div></section>';
	}

	/*
	 * ---------------------------------------------------------------------
	 * Entries CSV
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Entry property columns for export: key => label.
	 *
	 * @return array
	 */
	public static function meta_options() {
		return array(
			'id'           => __( 'Entry ID', 'sabdah-contact-form' ),
			'date_created' => __( 'Entry Date', 'sabdah-contact-form' ),
			'date_updated' => __( 'Date Updated', 'sabdah-contact-form' ),
			'ip'           => __( 'User IP', 'sabdah-contact-form' ),
			'source_url'   => __( 'Source URL', 'sabdah-contact-form' ),
			'user_agent'   => __( 'User Agent', 'sabdah-contact-form' ),
			'created_by'   => __( 'User', 'sabdah-contact-form' ),
			'is_starred'   => __( 'Starred', 'sabdah-contact-form' ),
			'is_read'      => __( 'Read', 'sabdah-contact-form' ),
			'status'       => __( 'Status', 'sabdah-contact-form' ),
		);
	}

	/**
	 * All export columns of a form: key => label (fields first, then entry info).
	 *
	 * @param array $form Form.
	 * @return array
	 */
	public static function export_options( $form ) {
		$out = array();
		foreach ( (array) $form['fields'] as $field ) {
			if ( ! isset( $field['id'] ) || ! Sabdah_Entries_Admin::has_value( $field ) ) {
				continue;
			}
			foreach ( Sabdah_Entries_Admin::export_columns( $field ) as $key => $label ) {
				$out[ (string) $key ] = (string) $label;
			}
		}
		foreach ( self::meta_options() as $key => $label ) {
			if ( ! isset( $out[ $key ] ) ) {
				$out[ $key ] = $label;
			}
		}
		return $out;
	}

	/**
	 * Default export keys (every column).
	 *
	 * @param array $form Form.
	 * @return array
	 */
	public static function default_keys( $form ) {
		return array_map( 'strval', array_keys( self::export_options( $form ) ) );
	}

	/**
	 * Make a CSV value safe for spreadsheet apps (no formulas).
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function csv_safe( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * One CSV value.
	 *
	 * @param array  $form  Form.
	 * @param array  $entry Entry.
	 * @param string $key   Key.
	 * @return string
	 */
	private static function value( $form, $entry, $key ) {
		switch ( $key ) {
			case 'date_created':
			case 'date_updated':
				if ( empty( $entry[ $key ] ) ) {
					return '';
				}
				return wp_date( 'Y-m-d H:i:s', strtotime( $entry[ $key ] . ' UTC' ) );
			case 'created_by':
				$u = $entry['created_by'] ? get_userdata( $entry['created_by'] ) : null;
				return $u ? $u->user_login : '';
			case 'is_starred':
			case 'is_read':
				return $entry[ $key ] ? '1' : '0';
			case 'id':
			case 'ip':
			case 'source_url':
			case 'user_agent':
			case 'status':
				return isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
		}
		$field = Sabdah_Entries::is_value_key( $key ) ? Sabdah_Forms::field( $form, $key ) : null;
		if ( ! $field ) {
			return isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
		}
		return Sabdah_Entries_Admin::export_value( $field, $entry, $key );
	}

	/**
	 * Send a CSV file of entries to the browser and stop.
	 *
	 * @param array $form Form.
	 * @param array $keys Column keys.
	 * @param array $args ids (array) or query args for Sabdah_Entries::query().
	 */
	public static function stream_entries_csv( $form, $keys, $args = array() ) {
		$options = self::export_options( $form );
		$keys    = array_values(
			array_filter(
				array_map( 'strval', (array) $keys ),
				static function ( $k ) use ( $options ) {
					return isset( $options[ $k ] );
				}
			)
		);
		$name = sanitize_file_name( sanitize_title( $form['title'] ) . '-entries-' . wp_date( 'Y-m-d' ) . '.csv' );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming the download.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM for Excel.
		$head = array();
		foreach ( $keys as $k ) {
			$head[] = self::csv_safe( $options[ $k ] );
		}
		fputcsv( $out, $head );

		$write = static function ( $entry ) use ( $out, $form, $keys ) {
			$row = array();
			foreach ( $keys as $k ) {
				$row[] = self::csv_safe( self::value( $form, $entry, $k ) );
			}
			fputcsv( $out, $row );
		};

		if ( isset( $args['ids'] ) ) {
			$ids = array_map( 'absint', (array) $args['ids'] );
			rsort( $ids );
			foreach ( $ids as $id ) {
				$entry = Sabdah_Entries::get( $id );
				if ( $entry && (int) $entry['form_id'] === (int) $form['id'] ) {
					$write( $entry );
				}
			}
		} else {
			$args['per_page'] = 200;
			for ( $page = 1; $page < 10000; $page++ ) {
				$args['page'] = $page;
				$r            = Sabdah_Entries::query( $form['id'], $args );
				foreach ( $r['entries'] as $entry ) {
					$write( $entry );
				}
				if ( count( $r['entries'] ) < 200 ) {
					break;
				}
			}
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the stream.
		exit;
	}

	/**
	 * Check the request (capability + nonce).
	 */
	private static function check() {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Back to a tab with an error.
	 *
	 * @param string $tab   Tab.
	 * @param string $error Error code.
	 * @param array  $extra Extra args.
	 */
	private static function fail( $tab, $error, $extra = array() ) {
		wp_safe_redirect(
			add_query_arg(
				array_merge(
					array(
						'page'         => 'sabdah_export',
						'tab'          => $tab,
						'sabdah_error' => $error,
					),
					$extra
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Download entries CSV.
	 */
	public static function handle_export_entries() {
		self::check();
		check_admin_referer( self::NONCE );
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0;
		$form    = Sabdah_Forms::get( $form_id );
		if ( ! $form ) {
			self::fail( 'export_entries', 'noform' );
		}
		$keys = isset( $_POST['keys'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['keys'] ) ) : array();
		if ( ! $keys ) {
			self::fail( 'export_entries', 'nofields', array( 'form' => $form_id ) );
		}
		$args   = array( 'status' => 'active' );
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'active';
		if ( in_array( $status, array( 'spam', 'trash' ), true ) ) {
			$args['status'] = $status;
		} elseif ( 'star' === $status ) {
			$args['is_starred'] = 1;
		} elseif ( 'unread' === $status ) {
			$args['is_read'] = 0;
		}
		foreach ( array(
			'start' => 'start_date',
			'end'   => 'end_date',
		) as $in => $arg ) {
			$d = isset( $_POST[ $in ] ) ? sanitize_text_field( wp_unslash( $_POST[ $in ] ) ) : '';
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) {
				$args[ $arg ] = $d;
			}
		}
		$fk      = isset( $_POST['filter_key'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['filter_key'] ) ) : array();
		$fo      = isset( $_POST['filter_op'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['filter_op'] ) ) : array();
		$fv      = isset( $_POST['filter_value'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['filter_value'] ) ) : array();
		$options = Sabdah_Entries_Admin::column_options( $form );
		$opmap   = array(
			'is'       => 'is',
			'isnot'    => 'isnot',
			'contains' => 'contains',
			'gt'       => '>',
			'lt'       => '<',
		);
		$filters = array();
		foreach ( $fk as $i => $key ) {
			if ( '' === $key || ! isset( $options[ $key ] ) ) {
				continue;
			}
			$op    = isset( $fo[ $i ], $opmap[ $fo[ $i ] ] ) ? $opmap[ $fo[ $i ] ] : 'is';
			$value = isset( $fv[ $i ] ) ? $fv[ $i ] : '';
			if ( 'date_created' === $key ) {
				if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
					if ( '>' === $op ) {
						$args['start_date'] = $value;
					} elseif ( '<' === $op ) {
						$args['end_date'] = $value;
					} else {
						$args['start_date'] = $value;
						$args['end_date']   = $value;
					}
				}
				continue;
			}
			$filters[] = array(
				'key'      => $key,
				'operator' => $op,
				'value'    => $value,
			);
		}
		if ( $filters ) {
			$args['field_filters'] = $filters;
		}
		self::stream_entries_csv( $form, $keys, $args );
	}

	/*
	 * ---------------------------------------------------------------------
	 * Forms JSON
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Export data for forms.
	 *
	 * @param array $ids Form ids.
	 * @return array
	 */
	public static function export_forms_data( $ids ) {
		$forms = array();
		foreach ( array_map( 'absint', (array) $ids ) as $id ) {
			$form = Sabdah_Forms::get( $id );
			if ( ! $form ) {
				continue;
			}
			unset( $form['date_created'], $form['date_updated'], $form['is_trash'] );
			$forms[] = $form;
		}
		return array(
			'plugin'   => 'sabdah-contact-form',
			'version'  => defined( 'SABDAH_VERSION' ) ? SABDAH_VERSION : '1.0.0',
			'exported' => gmdate( 'c' ),
			'forms'    => $forms,
		);
	}

	/**
	 * Download forms JSON.
	 */
	public static function handle_export_forms() {
		self::check();
		check_admin_referer( self::NONCE );
		$ids = isset( $_POST['forms'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['forms'] ) ) ) : array();
		if ( ! $ids ) {
			self::fail( 'export_forms', 'noforms' );
		}
		$data = self::export_forms_data( $ids );
		$name = 'sabdah-forms-' . wp_date( 'Y-m-d' ) . '.json';
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download.
		exit;
	}

	/**
	 * Clean imported data recursively.
	 *
	 * @param mixed  $value Value.
	 * @param string $key   Key of the value.
	 * @param int    $depth Depth guard.
	 * @return mixed
	 */
	public static function clean( $value, $key = '', $depth = 0 ) {
		if ( $depth > 12 ) {
			return null;
		}
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				$k = is_int( $k ) ? $k : preg_replace( '/[^A-Za-z0-9_.\-]/', '', (string) $k );
				if ( '' === $k ) {
					continue;
				}
				$out[ $k ] = self::clean( $v, is_int( $k ) ? $key : $k, $depth + 1 );
			}
			return $out;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) {
			return $value;
		}
		if ( ! is_string( $value ) ) {
			return '';
		}
		if ( in_array( $key, self::$html_keys, true ) ) {
			return wp_kses_post( $value );
		}
		if ( 'customCss' === $key ) {
			return wp_strip_all_tags( $value );
		}
		if ( in_array( $key, array( 'imageUrl', 'url' ), true ) ) {
			return esc_url_raw( $value );
		}
		return sanitize_textarea_field( $value );
	}

	/**
	 * Find form arrays in decoded import data.
	 *
	 * @param mixed $data Decoded JSON.
	 * @return array
	 */
	private static function find_forms( $data ) {
		if ( ! is_array( $data ) ) {
			return array();
		}
		if ( isset( $data['forms'] ) && is_array( $data['forms'] ) ) {
			return array_values( $data['forms'] );
		}
		if ( isset( $data['title'], $data['fields'] ) ) {
			return array( $data );
		}
		if ( array_values( $data ) === $data ) {
			return $data;
		}
		return array();
	}

	/**
	 * Import forms from decoded data.
	 *
	 * @param mixed $data Decoded JSON.
	 * @return array|false List of array( id, title ) or false when the data is not valid.
	 */
	public static function import_forms( $data ) {
		$list = self::find_forms( $data );
		$out  = array();
		foreach ( $list as $raw ) {
			if ( ! is_array( $raw ) || ! isset( $raw['title'] ) || ! isset( $raw['fields'] ) || ! is_array( $raw['fields'] ) ) {
				continue;
			}
			$form   = self::clean( $raw );
			$fields = array();
			$seen   = array();
			foreach ( (array) $form['fields'] as $field ) {
				if ( ! is_array( $field ) || empty( $field['type'] ) || ! isset( $field['id'] ) ) {
					continue;
				}
				$field['id']   = absint( $field['id'] );
				$field['type'] = sanitize_key( $field['type'] );
				if ( ! $field['id'] || isset( $seen[ $field['id'] ] ) ) {
					continue;
				}
				$seen[ $field['id'] ] = true;
				$fields[]             = $field;
			}
			$new = array(
				'title'         => sanitize_text_field( (string) $form['title'] ),
				'description'   => isset( $form['description'] ) && is_string( $form['description'] ) ? $form['description'] : '',
				'is_active'     => isset( $form['is_active'] ) ? (int) (bool) $form['is_active'] : 1,
				'fields'        => $fields,
				'settings'      => isset( $form['settings'] ) && is_array( $form['settings'] ) ? $form['settings'] : array(),
				'design'        => isset( $form['design'] ) && is_array( $form['design'] ) ? $form['design'] : array(),
				'confirmations' => array(),
				'notifications' => array(),
			);
			foreach ( array( 'confirmations', 'notifications' ) as $group ) {
				if ( empty( $form[ $group ] ) || ! is_array( $form[ $group ] ) ) {
					continue;
				}
				foreach ( $form[ $group ] as $item ) {
					if ( ! is_array( $item ) ) {
						continue;
					}
					$item['id']                     = ! empty( $item['id'] ) ? (string) $item['id'] : Sabdah_Forms::uid();
					$new[ $group ][ $item['id'] ] = $item;
				}
			}
			if ( ! $new['confirmations'] ) {
				$c                                 = Sabdah_Forms::default_confirmation();
				$new['confirmations'][ $c['id'] ] = $c;
			}
			$id = Sabdah_Forms::save( $new );
			if ( $id ) {
				$out[] = array(
					'id'    => $id,
					'title' => $new['title'],
				);
				/**
				 * A form was imported.
				 *
				 * @param int   $id   New form id.
				 * @param array $form Imported data.
				 */
				do_action( 'sabdah_form_imported', $id, $new );
			}
		}
		return $out ? $out : false;
	}

	/**
	 * Upload handler for Import Forms.
	 */
	public static function handle_import_forms() {
		self::check();
		check_admin_referer( self::NONCE );
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- The upload array is checked below; only tmp_name and size are used.
		$file = isset( $_FILES['sabdah_import'] ) && is_array( $_FILES['sabdah_import'] ) ? $_FILES['sabdah_import'] : null;
		// phpcs:enable
		if ( ! $file || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::fail( 'import_forms', 'nofile' );
		}
		if ( (int) $file['size'] > self::MAX_IMPORT ) {
			self::fail( 'import_forms', 'toobig' );
		}
		$json = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the uploaded temp file.
		if ( is_string( $json ) && 0 === strpos( $json, "\xEF\xBB\xBF" ) ) {
			$json = substr( $json, 3 );
		}
		$data   = is_string( $json ) ? json_decode( $json, true ) : null;
		$result = self::import_forms( $data );
		if ( ! $result ) {
			self::fail( 'import_forms', 'badfile' );
		}
		set_transient( 'sabdah_import_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => 'sabdah_export',
					'tab'      => 'import_forms',
					'imported' => 1,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
