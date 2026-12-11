<?php
/**
 * Popup builder: settings box on the popup screen, list columns.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin side of the popup builder.
 */
class LGAEP_Popup_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		$pt = LGAEP_Popup_Builder::POST_TYPE;
		add_action( 'add_meta_boxes_' . $pt, array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_' . $pt, array( __CLASS__, 'save' ) );
		add_filter( 'manage_' . $pt . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . $pt . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Styles for the settings box.
	 */
	public static function assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || LGAEP_Popup_Builder::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'lgaep-popup-admin', LGAEP_URL . 'assets/css/popup-builder-admin.css', array(), LGAEP_VERSION );
	}

	/**
	 * Settings box.
	 */
	public static function add_box() {
		add_meta_box( 'lgaep-popup-settings', __( 'Popup settings', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'box' ), LGAEP_Popup_Builder::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Field name.
	 *
	 * @param string $k Key.
	 * @return string
	 */
	private static function name( $k ) {
		return 'lgaep_popup[' . $k . ']';
	}

	/**
	 * A select box.
	 *
	 * @param string $k       Key.
	 * @param array  $options Options.
	 * @param string $value   Current value.
	 */
	private static function select( $k, $options, $value ) {
		echo '<select id="lgaep-pp-' . esc_attr( $k ) . '" name="' . esc_attr( self::name( $k ) ) . '">';
		foreach ( $options as $v => $label ) {
			echo '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $value, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * A number box.
	 *
	 * @param string $k     Key.
	 * @param int    $value Value.
	 * @param int    $min   Minimum.
	 * @param int    $max   Maximum.
	 * @param string $after Text after the box.
	 */
	private static function number( $k, $value, $min, $max, $after = '' ) {
		echo '<input type="number" class="small-text" id="lgaep-pp-' . esc_attr( $k ) . '" name="' . esc_attr( self::name( $k ) ) . '" value="' . esc_attr( $value ) . '" min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" /> ';
		if ( '' !== $after ) {
			echo '<span class="lgaep-pp-after">' . esc_html( $after ) . '</span>';
		}
	}

	/**
	 * A tick box.
	 *
	 * @param string $k     Key.
	 * @param string $value Current value.
	 * @param string $label Label.
	 */
	private static function tick( $k, $value, $label ) {
		echo '<label class="lgaep-pp-tick"><input type="checkbox" name="' . esc_attr( self::name( $k ) ) . '" value="yes" ' . checked( 'yes', $value, false ) . ' /> ' . esc_html( $label ) . '</label>';
	}

	/**
	 * A text box.
	 *
	 * @param string $k           Key.
	 * @param string $value       Value.
	 * @param string $placeholder Placeholder.
	 */
	private static function text( $k, $value, $placeholder = '' ) {
		echo '<input type="text" class="regular-text" id="lgaep-pp-' . esc_attr( $k ) . '" name="' . esc_attr( self::name( $k ) ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '" />';
	}

	/**
	 * A colour box.
	 *
	 * @param string $k     Key.
	 * @param string $value Value.
	 */
	private static function color( $k, $value ) {
		echo '<input type="color" id="lgaep-pp-' . esc_attr( $k ) . '" name="' . esc_attr( self::name( $k ) ) . '" value="' . esc_attr( $value ) . '" />';
	}

	/**
	 * Check boxes for a list.
	 *
	 * @param string $k        Key.
	 * @param array  $options  Options.
	 * @param array  $selected Ticked keys.
	 */
	private static function checks( $k, $options, $selected ) {
		echo '<div class="lgaep-pp-checks">';
		foreach ( $options as $v => $label ) {
			echo '<label><input type="checkbox" name="' . esc_attr( self::name( $k ) ) . '[]" value="' . esc_attr( $v ) . '" ' . checked( in_array( (string) $v, array_map( 'strval', $selected ), true ), true, false ) . ' /> ' . esc_html( $label ) . '</label>';
		}
		echo '</div>';
	}

	/**
	 * One row of the settings table.
	 *
	 * @param string   $label Label.
	 * @param callable $field Prints the field.
	 * @param string   $help  Help text.
	 */
	private static function row( $label, $field, $help = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>';
		call_user_func( $field );
		if ( '' !== $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * Settings box content.
	 *
	 * @param WP_Post $post Popup.
	 */
	public static function box( $post ) {
		$m = LGAEP_Popup_Rules::get( $post->ID );
		wp_nonce_field( 'lgaep_popup_save', 'lgaep_popup_nonce' );
		$anims = LGAEP_Popup_Rules::animations();

		echo '<div class="lgaep-pp">';
		echo '<p class="lgaep-pp-intro">' . esc_html__( 'Design the popup content with Elementor (the “Edit with Elementor” button). Here you choose how it looks, when it opens, where it shows and how often.', 'laghavi-addons-pro-for-elementor' ) . '</p>';

		/* ---------- Layout ---------- */
		echo '<h3 class="lgaep-pp-h">' . esc_html__( '1. Layout', 'laghavi-addons-pro-for-elementor' ) . '</h3><table class="form-table" role="presentation">';
		self::row(
			__( 'Type', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::select( 'layout', LGAEP_Popup_Rules::layouts(), $m['layout'] );
				echo ' ';
				self::select( 'corner', LGAEP_Popup_Rules::corners(), $m['corner'] );
			},
			__( 'The corner only applies to the slide-in.', 'laghavi-addons-pro-for-elementor' )
		);
		self::row(
			__( 'Size', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				echo '<label>' . esc_html__( 'Width', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'width', $m['width'], 0, 3000 );
				self::select(
					'width_unit',
					array(
						'px' => 'px',
						'%'  => '%',
						'vw' => 'vw',
					),
					$m['width_unit']
				);
				echo '</label> &nbsp; <label>' . esc_html__( 'Height', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'height', $m['height'], 0, 3000 );
				self::select(
					'height_unit',
					array(
						'px' => 'px',
						'vh' => 'vh',
					),
					$m['height_unit']
				);
				echo '</label>';
			},
			__( 'Height 0 = fits the content. Bars and full screen always use the full width.', 'laghavi-addons-pro-for-elementor' )
		);
		self::row(
			__( 'Box', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				echo '<label>' . esc_html__( 'Background', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::color( 'bg', $m['bg'] );
				echo '</label> &nbsp; <label>' . esc_html__( 'Corner roundness', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'radius', $m['radius'], 0, 200, 'px' );
				echo '</label> &nbsp; <label>' . esc_html__( 'Inner space', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'padding', $m['padding'], 0, 200, 'px' );
				echo '</label><br />';
				self::tick( 'shadow', $m['shadow'], __( 'Shadow', 'laghavi-addons-pro-for-elementor' ) );
			}
		);
		self::row(
			__( 'Overlay', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 'overlay', $m['overlay'], __( 'Darken the page behind', 'laghavi-addons-pro-for-elementor' ) );
				echo ' &nbsp; <label>' . esc_html__( 'Colour', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::color( 'overlay_color', $m['overlay_color'] );
				echo '</label> &nbsp; <label>' . esc_html__( 'Strength', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'overlay_alpha', $m['overlay_alpha'], 0, 100, '%' );
				echo '</label>';
			}
		);
		self::row(
			__( 'Close button', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 'close_button', $m['close_button'], __( 'Show a close button', 'laghavi-addons-pro-for-elementor' ) );
				echo ' &nbsp; ';
				self::select(
					'close_position',
					array(
						'inside'  => __( 'Inside the box', 'laghavi-addons-pro-for-elementor' ),
						'outside' => __( 'On the corner, outside', 'laghavi-addons-pro-for-elementor' ),
					),
					$m['close_position']
				);
				echo ' &nbsp; <label>' . esc_html__( 'Colour', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::color( 'close_color', $m['close_color'] );
				echo '</label><br /><label>' . esc_html__( 'Show it after', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'close_delay', $m['close_delay'], 0, 600, __( 'seconds', 'laghavi-addons-pro-for-elementor' ) );
				echo '</label>';
			}
		);
		self::row(
			__( 'Animation', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m, $anims ) {
				echo '<label>' . esc_html__( 'Opening', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::select( 'anim_in', $anims, $m['anim_in'] );
				echo '</label> &nbsp; <label>' . esc_html__( 'Closing', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::select( 'anim_out', $anims, $m['anim_out'] );
				echo '</label> &nbsp; <label>' . esc_html__( 'Speed', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'anim_speed', $m['anim_speed'], 0, 3000, 'ms' );
				echo '</label>';
			},
			__( 'Visitors who ask for less motion get no animation.', 'laghavi-addons-pro-for-elementor' )
		);
		self::row(
			__( 'Behaviour', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 'close_esc', $m['close_esc'], __( 'Close with the Esc key', 'laghavi-addons-pro-for-elementor' ) );
				echo '<br />';
				self::tick( 'close_overlay', $m['close_overlay'], __( 'Close when the overlay is clicked', 'laghavi-addons-pro-for-elementor' ) );
				echo '<br />';
				self::tick( 'lock_scroll', $m['lock_scroll'], __( 'Stop the page scrolling while open (centred box, full screen, side panel)', 'laghavi-addons-pro-for-elementor' ) );
				echo '<br /><label>' . esc_html__( 'Close by itself after', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'auto_close', $m['auto_close'], 0, 3600, __( 'seconds (0 = never)', 'laghavi-addons-pro-for-elementor' ) );
				echo '</label>';
			}
		);
		echo '</table>';

		/* ---------- Triggers ---------- */
		echo '<h3 class="lgaep-pp-h">' . esc_html__( '2. When it opens', 'laghavi-addons-pro-for-elementor' ) . '</h3>';
		echo '<p class="description">' . esc_html__( 'Tick one or more. The first one that happens opens the popup. With none ticked, the popup only opens from links (see below).', 'laghavi-addons-pro-for-elementor' ) . '</p><table class="form-table" role="presentation">';
		self::row(
			__( 'Page load', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 't_load', $m['t_load'], __( 'After the page loads, wait', 'laghavi-addons-pro-for-elementor' ) );
				echo ' ';
				self::number( 't_load_delay', $m['t_load_delay'], 0, 3600, __( 'seconds', 'laghavi-addons-pro-for-elementor' ) );
			}
		);
		self::row(
			__( 'Scrolling', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 't_scroll', $m['t_scroll'], __( 'When the visitor has scrolled', 'laghavi-addons-pro-for-elementor' ) );
				echo ' ';
				self::number( 't_scroll_pct', $m['t_scroll_pct'], 1, 100, __( '% of the page', 'laghavi-addons-pro-for-elementor' ) );
				echo '<br />';
				self::tick( 't_element', $m['t_element'], __( 'When this element scrolls into view:', 'laghavi-addons-pro-for-elementor' ) );
				echo ' ';
				self::text( 't_element_sel', $m['t_element_sel'], '#pricing' );
			}
		);
		self::row(
			__( 'Click', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 't_click', $m['t_click'], __( 'When something matching this CSS selector is clicked:', 'laghavi-addons-pro-for-elementor' ) );
				echo ' ';
				self::text( 't_click_sel', $m['t_click_sel'], '.open-offer, #menu-item-12 a' );
			}
		);
		self::row(
			__( 'Inactivity', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 't_idle', $m['t_idle'], __( 'When the visitor does nothing for', 'laghavi-addons-pro-for-elementor' ) );
				echo ' ';
				self::number( 't_idle_secs', $m['t_idle_secs'], 1, 3600, __( 'seconds', 'laghavi-addons-pro-for-elementor' ) );
			}
		);
		self::row(
			__( 'Leaving', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 't_exit', $m['t_exit'], __( 'When the mouse moves out of the top of the window (exit intent, computers only)', 'laghavi-addons-pro-for-elementor' ) );
			}
		);
		self::row(
			__( 'From a link', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $post ) {
				if ( 'auto-draft' === $post->post_status ) {
					echo '<p class="description">' . esc_html__( 'Save the popup to get its link.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
					return;
				}
				echo '<input type="text" readonly class="regular-text code" value="' . esc_attr( '#lgaep-popup-' . $post->ID ) . '" onfocus="this.select()" aria-label="' . esc_attr__( 'Popup link', 'laghavi-addons-pro-for-elementor' ) . '" />';
			},
			__( 'Use this as the link of any button, image or menu item, or choose Popup in a link’s dynamic options. The popup is added to every page with such a link. “#lgaep-popup-close” closes it.', 'laghavi-addons-pro-for-elementor' )
		);
		echo '</table>';

		/* ---------- Where ---------- */
		echo '<h3 class="lgaep-pp-h">' . esc_html__( '3. Where it shows', 'laghavi-addons-pro-for-elementor' ) . '</h3><table class="form-table" role="presentation">';
		$locations = LGAEP_Popup_Rules::locations();
		self::row(
			__( 'Show on', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m, $locations ) {
				self::checks( 'display', $locations, $m['display'] );
				echo '<p><label>' . esc_html__( 'Page or post IDs:', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::text( 'display_ids', str_replace( ',', ', ', $m['display_ids'] ), '12, 48' );
				echo '</label></p>';
			}
		);
		unset( $locations['entire'] );
		self::row(
			__( 'Do not show on', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m, $locations ) {
				self::checks( 'exclude', $locations, $m['exclude'] );
				echo '<p><label>' . esc_html__( 'Page or post IDs:', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::text( 'exclude_ids', str_replace( ',', ', ', $m['exclude_ids'] ) );
				echo '</label></p>';
			}
		);
		self::row(
			__( 'Visitors', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::select(
					'users',
					array(
						'all' => __( 'Everyone', 'laghavi-addons-pro-for-elementor' ),
						'in'  => __( 'Logged-in users only', 'laghavi-addons-pro-for-elementor' ),
						'out' => __( 'Logged-out visitors only', 'laghavi-addons-pro-for-elementor' ),
					),
					$m['users']
				);
				echo '<p>' . esc_html__( 'Only these roles (logged-in users; none ticked = any role):', 'laghavi-addons-pro-for-elementor' ) . '</p>';
				self::checks( 'roles', LGAEP_Popup_Rules::roles(), $m['roles'] );
			}
		);
		self::row(
			__( 'Devices', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::checks(
					'devices',
					array(
						'desktop' => __( 'Computers', 'laghavi-addons-pro-for-elementor' ),
						'tablet'  => __( 'Tablets', 'laghavi-addons-pro-for-elementor' ),
						'mobile'  => __( 'Phones', 'laghavi-addons-pro-for-elementor' ),
					),
					$m['devices']
				);
			}
		);
		self::row(
			__( 'Visits', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				echo '<label>' . esc_html__( 'Only after the visitor has seen', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'r_views', $m['r_views'], 0, 1000, __( 'pages', 'laghavi-addons-pro-for-elementor' ) );
				echo '</label><br /><label>' . esc_html__( 'Only from visit number', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'r_sessions', $m['r_sessions'], 0, 1000, __( '(0 = any visit)', 'laghavi-addons-pro-for-elementor' ) );
				echo '</label>';
			}
		);
		self::row(
			__( 'URL parameter', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				echo '<label>' . esc_html__( 'Name', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::text( 'r_param', $m['r_param'], 'utm_source' );
				echo '</label> <label>' . esc_html__( 'Value (optional)', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::text( 'r_param_value', $m['r_param_value'], 'newsletter' );
				echo '</label>';
			},
			__( 'Only when the page address has this parameter, e.g. ?utm_source=newsletter.', 'laghavi-addons-pro-for-elementor' )
		);
		self::row(
			__( 'Came from', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::select( 'r_ref', LGAEP_Popup_Rules::referrers(), $m['r_ref'] );
				echo ' ';
				self::text( 'r_ref_text', $m['r_ref_text'], 'facebook.com' );
			}
		);
		echo '</table>';

		/* ---------- Frequency ---------- */
		echo '<h3 class="lgaep-pp-h">' . esc_html__( '4. How often', 'laghavi-addons-pro-for-elementor' ) . '</h3><table class="form-table" role="presentation">';
		self::row(
			__( 'Show', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::select( 'freq', LGAEP_Popup_Rules::frequencies(), $m['freq'] );
				echo ' <label>' . esc_html__( 'Days between:', 'laghavi-addons-pro-for-elementor' ) . ' ';
				self::number( 'freq_days', $m['freq_days'], 1, 3650 );
				echo '</label>';
			},
			__( 'Remembered in the visitor’s browser. Links always open the popup.', 'laghavi-addons-pro-for-elementor' )
		);
		self::row(
			__( 'Stop showing', 'laghavi-addons-pro-for-elementor' ),
			function () use ( $m ) {
				self::tick( 'stop_closed', $m['stop_closed'], __( 'Once the visitor has closed it', 'laghavi-addons-pro-for-elementor' ) );
				echo '<br />';
				self::tick( 'stop_sent', $m['stop_sent'], __( 'Once the visitor has sent a form inside it', 'laghavi-addons-pro-for-elementor' ) );
			}
		);
		echo '</table></div>';
	}

	/**
	 * Save the settings box.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['lgaep_popup_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lgaep_popup_nonce'] ) ), 'lgaep_popup_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['lgaep_popup'] ) && is_array( $_POST['lgaep_popup'] ) ? wp_unslash( $_POST['lgaep_popup'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every field is cleaned in LGAEP_Popup_Rules::clean().
		update_post_meta( $post_id, LGAEP_Popup_Rules::META, LGAEP_Popup_Rules::clean( $in, false ) );
	}

	/**
	 * List columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function columns( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'title' === $k ) {
				$out['lgaep_layout']  = __( 'Type', 'laghavi-addons-pro-for-elementor' );
				$out['lgaep_shows']   = __( 'Shows on', 'laghavi-addons-pro-for-elementor' );
				$out['lgaep_trigger'] = __( 'Opens', 'laghavi-addons-pro-for-elementor' );
				$out['lgaep_link']    = __( 'Link', 'laghavi-addons-pro-for-elementor' );
			}
		}
		return $out;
	}

	/**
	 * Column content.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column( $col, $post_id ) {
		$m = LGAEP_Popup_Rules::get( $post_id );
		if ( 'lgaep_layout' === $col ) {
			$l = LGAEP_Popup_Rules::layouts();
			echo esc_html( isset( $l[ $m['layout'] ] ) ? $l[ $m['layout'] ] : $m['layout'] );
		} elseif ( 'lgaep_shows' === $col ) {
			$labels = LGAEP_Popup_Rules::locations();
			$parts  = array();
			foreach ( $m['display'] as $k ) {
				if ( isset( $labels[ $k ] ) ) {
					$parts[] = 'specific' === $k && '' !== $m['display_ids'] ? $labels[ $k ] . ' (' . $m['display_ids'] . ')' : $labels[ $k ];
				}
			}
			echo esc_html( $parts ? implode( ', ', $parts ) : '—' );
		} elseif ( 'lgaep_trigger' === $col ) {
			$names = array(
				't_load'    => __( 'page load', 'laghavi-addons-pro-for-elementor' ),
				't_scroll'  => __( 'scroll', 'laghavi-addons-pro-for-elementor' ),
				't_element' => __( 'element in view', 'laghavi-addons-pro-for-elementor' ),
				't_click'   => __( 'click', 'laghavi-addons-pro-for-elementor' ),
				't_idle'    => __( 'inactivity', 'laghavi-addons-pro-for-elementor' ),
				't_exit'    => __( 'exit intent', 'laghavi-addons-pro-for-elementor' ),
			);
			$on    = array();
			foreach ( $names as $k => $label ) {
				if ( 'yes' === $m[ $k ] ) {
					$on[] = $label;
				}
			}
			echo esc_html( $on ? implode( ', ', $on ) : __( 'links only', 'laghavi-addons-pro-for-elementor' ) );
		} elseif ( 'lgaep_link' === $col ) {
			echo '<code>' . esc_html( '#lgaep-popup-' . $post_id ) . '</code>';
		}
	}
}
