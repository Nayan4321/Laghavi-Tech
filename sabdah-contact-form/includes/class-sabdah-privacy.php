<?php
/**
 * Personal data: WordPress exporter and eraser, entry retention and privacy policy text.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Privacy.
 */
class Sabdah_Privacy {

	/**
	 * Entries per exporter / eraser page.
	 */
	const PER_PAGE = 50;

	/**
	 * Most entries handled per form in one retention run.
	 */
	const RETENTION_BATCH = 500;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy_content' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'sabdah_retention', array( __CLASS__, 'run_retention' ) );
	}

	/**
	 * Forms that take part in personal data export / erase.
	 *
	 * @return array Forms.
	 */
	public static function forms() {
		$out = array();
		foreach ( Sabdah_Forms::all( array( 'status' => 'all' ) ) as $row ) {
			$form = Sabdah_Forms::get( $row['id'] );
			if ( $form && ! empty( $form['settings']['exportPersonalData'] ) && '' !== (string) $form['settings']['identificationField'] ) {
				$out[] = $form;
			}
		}
		return $out;
	}

	/**
	 * Add the exporter when at least one form uses it.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		if ( self::forms() ) {
			$exporters['sabdah-contact-form'] = array(
				'exporter_friendly_name' => __( 'Sabdah Contact Form', 'sabdah-contact-form' ),
				'callback'               => array( __CLASS__, 'export' ),
			);
		}
		return $exporters;
	}

	/**
	 * Add the eraser when at least one form uses it.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		if ( self::forms() ) {
			$erasers['sabdah-contact-form'] = array(
				'eraser_friendly_name' => __( 'Sabdah Contact Form', 'sabdah-contact-form' ),
				'callback'             => array( __CLASS__, 'erase' ),
			);
		}
		return $erasers;
	}

	/**
	 * All entries (any status) whose identification field equals the email, as form_id => entry ids.
	 *
	 * @param string $email Email.
	 * @return array list of array( form, entry_id )
	 */
	private static function matches( $email ) {
		$email = strtolower( trim( (string) $email ) );
		$out   = array();
		if ( '' === $email ) {
			return $out;
		}
		$user = get_user_by( 'email', $email );
		foreach ( self::forms() as $form ) {
			$key   = (string) $form['settings']['identificationField'];
			$value = $email;
			if ( 'created_by' === $key ) {
				if ( ! $user ) {
					continue;
				}
				$value = (string) $user->ID;
			}
			for ( $page = 1; $page <= 100; $page++ ) {
				$r = Sabdah_Entries::query(
					$form['id'],
					array(
						'status'        => 'any',
						'field_filters' => array(
							array(
								'key'      => $key,
								'operator' => 'is',
								'value'    => $value,
							),
						),
						'per_page'      => 200,
						'page'          => $page,
						'orderby'       => 'id',
						'order'         => 'ASC',
					)
				);
				foreach ( $r['entries'] as $e ) {
					$out[] = array( $form, (int) $e['id'] );
				}
				if ( count( $r['entries'] ) < 200 ) {
					break;
				}
			}
		}
		return $out;
	}

	/**
	 * Keys to export or erase for a form: field ids, sub input ids or entry info keys.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	private static function keys( $form ) {
		$keys = array();
		foreach ( (array) $form['settings']['exportFields'] as $k => $v ) {
			// Accept a list of keys, or a map key => on.
			if ( is_string( $k ) && ! is_numeric( $k ) ) {
				if ( $v ) {
					$keys[] = $k;
				}
			} elseif ( is_scalar( $v ) && '' !== (string) $v ) {
				$keys[] = (string) $v;
			}
		}
		if ( ! $keys ) {
			foreach ( (array) $form['fields'] as $field ) {
				if ( isset( $field['id'] ) && Sabdah_Entries_Admin::has_value( $field ) ) {
					$keys[] = (string) $field['id'];
				}
			}
			$keys[] = 'ip';
			$keys[] = 'user_agent';
		}
		return array_values( array_unique( $keys ) );
	}

	/**
	 * Entry info labels.
	 *
	 * @return array
	 */
	private static function meta_labels() {
		return array(
			'id'           => __( 'Entry ID', 'sabdah-contact-form' ),
			'date_created' => __( 'Entry Date', 'sabdah-contact-form' ),
			'ip'           => __( 'User IP', 'sabdah-contact-form' ),
			'source_url'   => __( 'Source URL', 'sabdah-contact-form' ),
			'user_agent'   => __( 'User Agent', 'sabdah-contact-form' ),
			'created_by'   => __( 'User', 'sabdah-contact-form' ),
		);
	}

	/**
	 * WordPress exporter callback.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page (1-based).
	 * @return array
	 */
	public static function export( $email, $page = 1 ) {
		$all   = self::matches( $email );
		$page  = max( 1, (int) $page );
		$slice = array_slice( $all, ( $page - 1 ) * self::PER_PAGE, self::PER_PAGE );
		$items = array();
		$meta  = self::meta_labels();
		foreach ( $slice as $m ) {
			list( $form, $id ) = $m;
			$entry             = Sabdah_Entries::get( $id );
			if ( ! $entry ) {
				continue;
			}
			$data = array(
				array(
					'name'  => __( 'Form', 'sabdah-contact-form' ),
					'value' => $form['title'],
				),
				array(
					'name'  => __( 'Submitted on', 'sabdah-contact-form' ),
					'value' => Sabdah_Admin::date( $entry['date_created'] ),
				),
			);
			foreach ( self::keys( $form ) as $key ) {
				if ( isset( $meta[ $key ] ) ) {
					$value = 'date_created' === $key ? Sabdah_Admin::date( $entry['date_created'] ) : (string) $entry[ $key ];
					if ( 'created_by' === $key ) {
						$u     = $entry['created_by'] ? get_userdata( $entry['created_by'] ) : null;
						$value = $u ? $u->user_login : '';
					}
					$label = $meta[ $key ];
				} else {
					$field = Sabdah_Forms::field( $form, $key );
					if ( ! $field ) {
						continue;
					}
					$label = Sabdah_Entries_Admin::label( $field );
					if ( (string) $field['id'] === $key ) {
						$value = Sabdah_Entries_Admin::export_value( $field, $entry, $key );
					} else {
						$value = isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
						foreach ( Sabdah_Entries_Admin::sub_inputs( $field ) as $in ) {
							if ( $in['id'] === $key ) {
								$label .= ' (' . $in['label'] . ')';
							}
						}
					}
				}
				if ( '' === (string) $value ) {
					continue;
				}
				$data[] = array(
					'name'  => $label,
					'value' => $value,
				);
			}
			$items[] = array(
				'group_id'          => 'sabdah-entries',
				'group_label'       => __( 'Form Entries', 'sabdah-contact-form' ),
				'group_description' => __( 'Entries you sent with forms on this site.', 'sabdah-contact-form' ),
				'item_id'           => 'sabdah-entry-' . $id,
				'data'              => $data,
			);
		}
		return array(
			'data' => $items,
			'done' => $page * self::PER_PAGE >= count( $all ),
		);
	}

	/**
	 * Anonymous value for a field type.
	 *
	 * @param array  $field Field.
	 * @param string $value Old value.
	 * @return string
	 */
	private static function anonymous( $field, $value ) {
		$type = isset( $field['type'] ) ? $field['type'] : 'text';
		if ( 'email' === $type ) {
			return wp_privacy_anonymize_data( 'email', $value );
		}
		if ( 'website' === $type ) {
			return wp_privacy_anonymize_data( 'url', $value );
		}
		if ( 'textarea' === $type ) {
			return wp_privacy_anonymize_data( 'longtext', $value );
		}
		if ( 'date' === $type ) {
			return wp_privacy_anonymize_data( 'date', $value );
		}
		return wp_privacy_anonymize_data( 'text', $value );
	}

	/**
	 * Erase personal data of one entry.
	 *
	 * @param array $form  Form.
	 * @param array $entry Entry.
	 * @return bool Something changed.
	 */
	public static function erase_entry( $form, $entry ) {
		$id      = (int) $entry['id'];
		$changed = false;
		$keys    = self::keys( $form );
		$ident   = (string) $form['settings']['identificationField'];
		if ( ! in_array( $ident, $keys, true ) ) {
			$keys[] = $ident;
		}
		foreach ( $keys as $key ) {
			if ( 'ip' === $key ) {
				if ( '' !== (string) $entry['ip'] ) {
					Sabdah_Entries::update(
						array(
							'id' => $id,
							'ip' => wp_privacy_anonymize_ip( $entry['ip'] ),
						)
					);
					$changed = true;
				}
				continue;
			}
			if ( 'created_by' === $key ) {
				if ( $entry['created_by'] ) {
					Sabdah_Entries::update(
						array(
							'id'         => $id,
							'created_by' => 0,
						)
					);
					$changed = true;
				}
				continue;
			}
			if ( 'user_agent' === $key || 'source_url' === $key ) {
				if ( '' !== (string) $entry[ $key ] ) {
					Sabdah_Entries::update(
						array(
							'id' => $id,
							$key => '',
						)
					);
					$changed = true;
				}
				continue;
			}
			$field = Sabdah_Entries::is_value_key( $key ) ? Sabdah_Forms::field( $form, $key ) : null;
			if ( ! $field ) {
				continue;
			}
			$targets = array();
			if ( (string) $field['id'] === $key ) {
				$targets[] = $key;
				foreach ( $entry as $k => $v ) {
					if ( 0 === strpos( (string) $k, $key . '.' ) ) {
						$targets[] = (string) $k;
					}
				}
			} else {
				$targets[] = $key;
			}
			foreach ( $targets as $k ) {
				if ( ! isset( $entry[ $k ] ) || '' === (string) $entry[ $k ] ) {
					continue;
				}
				if ( isset( $field['type'] ) && 'fileupload' === $field['type'] ) {
					Sabdah_Entries::delete_files( array( $k => $entry[ $k ] ) );
					Sabdah_Entries::update_value( $id, $k, '' );
				} elseif ( isset( $field['type'] ) && in_array( $field['type'], array( 'list', 'checkbox', 'multiselect', 'consent', 'image_choice' ), true ) ) {
					Sabdah_Entries::update_value( $id, $k, '' );
				} else {
					Sabdah_Entries::update_value( $id, $k, self::anonymous( $field, (string) $entry[ $k ] ) );
				}
				$changed = true;
			}
		}
		if ( $changed ) {
			Sabdah_Entries::add_note( $id, __( 'Personal data was erased by a privacy request.', 'sabdah-contact-form' ), 'system', 0 );
		}
		return $changed;
	}

	/**
	 * WordPress eraser callback.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page (1-based). Erased entries no longer match, so always take the first page.
	 * @return array
	 */
	public static function erase( $email, $page = 1 ) {
		$all     = self::matches( $email );
		$slice   = array_slice( $all, 0, self::PER_PAGE );
		$removed = false;
		foreach ( $slice as $m ) {
			list( $form, $id ) = $m;
			$entry             = Sabdah_Entries::get( $id );
			if ( $entry && self::erase_entry( $form, $entry ) ) {
				$removed = true;
			}
		}
		$messages = array();
		if ( $removed ) {
			/* translators: %d: number of entries. */
			$messages[] = sprintf( _n( 'Personal data was erased from %d form entry.', 'Personal data was erased from %d form entries.', count( $slice ), 'sabdah-contact-form' ), count( $slice ) );
		}
		unset( $page );
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => $messages,
			'done'           => count( $all ) <= self::PER_PAGE,
		);
	}

	/**
	 * Schedule the daily retention job.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'sabdah_retention' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'sabdah_retention' );
		}
	}

	/**
	 * Daily retention: trash or delete old entries per form.
	 *
	 * @return array form_id => number of entries changed.
	 */
	public static function run_retention() {
		$done = array();
		foreach ( Sabdah_Forms::all( array( 'status' => 'all' ) ) as $row ) {
			$form = Sabdah_Forms::get( $row['id'] );
			if ( ! $form ) {
				continue;
			}
			$policy = isset( $form['settings']['retentionPolicy'] ) ? $form['settings']['retentionPolicy'] : 'retain';
			$days   = isset( $form['settings']['retentionDays'] ) ? absint( $form['settings']['retentionDays'] ) : 0;
			if ( ! in_array( $policy, array( 'trash', 'delete' ), true ) || $days < 1 ) {
				continue;
			}
			$n      = 0;
			$cutoff = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
			$n     += self::retention_batch( $form['id'], 'active', $cutoff, $policy );
			if ( 'delete' === $policy ) {
				$n += self::retention_batch( $form['id'], 'trash', gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ), 'delete' );
			}
			if ( $n ) {
				$done[ $form['id'] ] = $n;
				if ( class_exists( 'Sabdah_Logger' ) && method_exists( 'Sabdah_Logger', 'log' ) ) {
					/* translators: 1: number, 2: form id. */
					Sabdah_Logger::log( sprintf( 'Retention: %1$d entries handled in form %2$d.', $n, $form['id'] ), 'debug' );
				}
			}
		}
		if ( $done ) {
			wp_cache_delete( 'sabdah_unread_total', 'sabdah' );
		}
		return $done;
	}

	/**
	 * Trash or delete entries of one status created before a UTC date.
	 *
	 * @param int    $form_id Form id.
	 * @param string $status  active|trash.
	 * @param string $cutoff  UTC 'Y-m-d H:i:s'.
	 * @param string $policy  trash|delete.
	 * @return int
	 */
	private static function retention_batch( $form_id, $status, $cutoff, $policy ) {
		$r = Sabdah_Entries::query(
			$form_id,
			array(
				'status'        => $status,
				'field_filters' => array(
					array(
						'key'      => 'date_created',
						'operator' => '<',
						'value'    => $cutoff,
					),
				),
				'per_page'      => self::RETENTION_BATCH,
				'orderby'       => 'id',
				'order'         => 'ASC',
			)
		);
		$n = 0;
		foreach ( $r['entries'] as $e ) {
			if ( 'delete' === $policy ) {
				Sabdah_Entries::delete( $e['id'] );
			} else {
				Sabdah_Entries::set( $e['id'], 'status', 'trash' );
			}
			++$n;
		}
		return $n;
	}

	/**
	 * Suggested text for the site's privacy policy.
	 */
	public static function policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Sabdah Contact Form saves what visitors send with your forms. Change this text to match the forms you use.', 'sabdah-contact-form' ) . '</p>';
		$text .= '<h2>' . esc_html__( 'Contact forms', 'sabdah-contact-form' ) . '</h2>';
		$text .= '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'sabdah-contact-form' ) . ' </strong>' . esc_html__( 'When you send a form on this site, we save the information you enter. We also save your IP address, your browser user agent, the page you were on and the date and time. We use this to answer you and to stop spam.', 'sabdah-contact-form' ) . '</p>';
		$text .= '<p>' . esc_html__( 'Files you upload with a form are saved on this site. The site owner may get an email with your answers.', 'sabdah-contact-form' ) . '</p>';
		$text .= '<p>' . esc_html__( 'We keep form entries for as long as we need them, or for the time set for each form. You can ask us for a copy of your data, or ask us to erase it.', 'sabdah-contact-form' ) . '</p>';
		wp_add_privacy_policy_content( __( 'Sabdah Contact Form', 'sabdah-contact-form' ), wp_kses_post( $text ) );
	}
}
