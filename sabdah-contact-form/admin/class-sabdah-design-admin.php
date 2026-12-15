<?php
/**
 * Design screen: page=sabdah&id=N&view=settings&subview=design
 *
 * Left: presets and controls in groups. Right: live preview of the real form in an iframe.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Design admin.
 */
class Sabdah_Design_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'sabdah_form_settings_tabs', array( __CLASS__, 'add_tab' ), 20, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_save_post' ) );
		add_action( 'wp_ajax_sabdah_design_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_sabdah_design_default', array( __CLASS__, 'ajax_default' ) );
	}

	/**
	 * Is the Design screen open.
	 *
	 * @return bool
	 */
	public static function is_screen() {
		if ( ! class_exists( 'Sabdah_Admin' ) ) {
			return false;
		}
		$c = Sabdah_Admin::current();
		return 'sabdah' === $c['page'] && $c['id'] && 'settings' === $c['view'] && 'design' === $c['subview'];
	}

	/**
	 * Design screen URL.
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	public static function url( $form_id ) {
		return Sabdah_Admin::url(
			array(
				'id'      => absint( $form_id ),
				'view'    => 'settings',
				'subview' => 'design',
			)
		);
	}

	/**
	 * Add "Design" to the form settings left nav (after Notifications).
	 *
	 * @param array $tabs Nav items.
	 * @param array $form Form (optional).
	 * @return array
	 */
	public static function add_tab( $tabs, $form = null ) {
		$tabs    = is_array( $tabs ) ? $tabs : array();
		$form_id = is_array( $form ) && isset( $form['id'] ) ? (int) $form['id'] : Sabdah_Admin::current()['id'];
		foreach ( $tabs as $t ) {
			if ( is_array( $t ) && isset( $t['key'] ) && 'design' === $t['key'] ) {
				return $tabs;
			}
		}
		$item  = array(
			'key'   => 'design',
			'label' => __( 'Design', 'sabdah-contact-form' ),
			'icon'  => 'dashicons-art',
			'url'   => self::url( $form_id ),
		);
		$assoc = array_keys( $tabs ) !== range( 0, count( $tabs ) - 1 );
		$out   = array();
		$added = false;
		foreach ( $tabs as $k => $t ) {
			$out[ $assoc ? $k : count( $out ) ] = $t;
			$key = is_array( $t ) && isset( $t['key'] ) ? $t['key'] : ( is_string( $k ) ? $k : '' );
			if ( ! $added && in_array( $key, array( 'notification', 'notifications' ), true ) ) {
				if ( $assoc ) {
					$out['design'] = $item;
				} else {
					$out[] = $item;
				}
				$added = true;
			}
		}
		if ( ! $added ) {
			if ( $assoc ) {
				$out['design'] = $item;
			} else {
				$out[] = $item;
			}
		}
		return $out;
	}

	/**
	 * Body class.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		if ( self::is_screen() ) {
			$classes .= ' sabdah-screen--design';
		}
		return $classes;
	}

	/**
	 * Scripts and styles.
	 */
	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		$c    = Sabdah_Admin::current();
		$form = Sabdah_Forms::get( $c['id'] );
		if ( ! $form ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'sabdah-design', SABDAH_URL . 'assets/css/design.css', array( 'sabdah-admin', 'wp-color-picker' ), self::ver( 'assets/css/design.css' ) );
		wp_enqueue_script( 'sabdah-design', SABDAH_URL . 'assets/js/design.js', array( 'jquery', 'wp-color-picker' ), self::ver( 'assets/js/design.js' ), true );

		$design  = Sabdah_Design::sanitize( $form['design'] );
		$presets = array();
		foreach ( Sabdah_Design::presets() as $key => $p ) {
			$presets[ $key ] = Sabdah_Design::preset_vars( $key );
		}
		$schema = array();
		foreach ( Sabdah_Design::schema() as $key => $ctl ) {
			$schema[ $key ] = array(
				'type'  => $ctl['type'],
				'out'   => $ctl['out'],
				'map'   => isset( $ctl['map'] ) ? $ctl['map'] : null,
				'alpha' => ! empty( $ctl['alpha'] ),
				'group' => $ctl['group'],
			);
		}
		wp_localize_script(
			'sabdah-design',
			'sabdahDesign',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'sabdah_design' ),
				'saveNonce'  => wp_create_nonce( 'sabdah_design_save_' . $form['id'] ),
				'formId'     => (int) $form['id'],
				'origin'     => Sabdah_Preview::origin( home_url( '/' ) ),
				'previewUrl' => Sabdah_Preview::url( $form['id'], array( 'sabdah_design' => 1 ) ),
				'schema'     => $schema,
				'presets'    => $presets,
				'descs'      => wp_list_pluck( Sabdah_Design::presets(), 'description' ),
				'labels'     => wp_list_pluck( Sabdah_Design::presets(), 'label' ),
				'design'     => array(
					'preset'    => $design['preset'],
					'values'    => Sabdah_Design::resolve( $design ),
					'customCss' => $design['customCss'],
				),
				'i18n'       => array(
					'saved'        => __( 'Design saved.', 'sabdah-contact-form' ),
					'saveError'    => __( 'The design could not be saved. Please try again.', 'sabdah-contact-form' ),
					'defaultSaved' => __( 'New forms will use this design.', 'sabdah-contact-form' ),
					'presetApplied' => __( 'Preset applied.', 'sabdah-contact-form' ),
					'resetDone'    => __( 'Values reset to the preset.', 'sabdah-contact-form' ),
					'undo'         => __( 'Undo', 'sabdah-contact-form' ),
					'unsaved'      => __( 'You have changes that are not saved.', 'sabdah-contact-form' ),
					'changed'      => __( 'changed', 'sabdah-contact-form' ),
					'resetValue'   => __( 'Reset to preset value', 'sabdah-contact-form' ),
					'reset'        => __( 'Reset', 'sabdah-contact-form' ),
					'opacity'      => __( 'Opacity', 'sabdah-contact-form' ),
					'confirmDefault' => __( 'Use this design for all new forms? Forms you already have will not change.', 'sabdah-contact-form' ),
				),
			)
		);
	}

	/**
	 * Asset version with file time.
	 *
	 * @param string $rel Relative path.
	 * @return string
	 */
	private static function ver( $rel ) {
		$f = SABDAH_DIR . $rel;
		return SABDAH_VERSION . ( is_readable( $f ) ? '.' . filemtime( $f ) : '' );
	}

	/**
	 * Read a design from the request.
	 *
	 * @return array
	 */
	private static function design_from_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Callers check the nonce.
		$preset = isset( $_POST['preset'] ) ? sanitize_key( wp_unslash( $_POST['preset'] ) ) : 'default';
		$vars   = array();
		if ( isset( $_POST['vars'] ) && is_array( $_POST['vars'] ) ) {
			foreach ( wp_unslash( $_POST['vars'] ) as $k => $v ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is checked by Sabdah_Design::sanitize().
				if ( is_scalar( $v ) ) {
					$vars[ sanitize_key( $k ) ] = sanitize_text_field( (string) $v );
				}
			}
		}
		$css = isset( $_POST['customCss'] ) ? (string) wp_unslash( $_POST['customCss'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by Sabdah_Design::sanitize_css().
		// phpcs:enable
		return Sabdah_Design::compact(
			array(
				'preset'    => $preset,
				'vars'      => $vars,
				'customCss' => $css,
			)
		);
	}

	/**
	 * Save a design to a form.
	 *
	 * @param int   $form_id Form id.
	 * @param array $design  Design.
	 * @return bool
	 */
	private static function save( $form_id, $design ) {
		$form = Sabdah_Forms::get( $form_id );
		if ( ! $form ) {
			return false;
		}
		$form['design'] = $design;
		Sabdah_Forms::save( $form );
		return true;
	}

	/**
	 * Save without JavaScript (normal form POST).
	 */
	public static function maybe_save_post() {
		if ( ! isset( $_POST['sabdah_design_save'] ) || ! self::is_screen() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked below.
			return;
		}
		$c = Sabdah_Admin::current();
		check_admin_referer( 'sabdah_design_save_' . $c['id'] );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ) );
		}
		$design = self::design_from_request();
		$args   = array( 'saved' => 1 );
		if ( ! empty( $_POST['sabdah_design_default'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked above.
			Sabdah_Settings::set( 'default_design', $design );
			$args = array( 'default' => 1 );
		} else {
			self::save( $c['id'], $design );
		}
		wp_safe_redirect( add_query_arg( $args, self::url( $c['id'] ) ) );
		exit;
	}

	/**
	 * AJAX save.
	 */
	public static function ajax_save() {
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked next.
		check_ajax_referer( 'sabdah_design_save_' . $form_id, 'nonce' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'sabdah-contact-form' ) ), 403 );
		}
		$design = self::design_from_request();
		if ( ! self::save( $form_id, $design ) ) {
			wp_send_json_error( array( 'message' => __( 'This form does not exist.', 'sabdah-contact-form' ) ), 404 );
		}
		wp_send_json_success(
			array(
				'design' => array(
					'preset'    => $design['preset'],
					'values'    => Sabdah_Design::resolve( $design ),
					'customCss' => $design['customCss'],
				),
			)
		);
	}

	/**
	 * AJAX: make this design the default for new forms.
	 */
	public static function ajax_default() {
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked next.
		check_ajax_referer( 'sabdah_design_save_' . $form_id, 'nonce' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( null, 403 );
		}
		Sabdah_Settings::set( 'default_design', self::design_from_request() );
		wp_send_json_success();
	}

	/**
	 * Left nav: the form settings nav when B4's class is there, else our own copy.
	 *
	 * @param array $form Form.
	 */
	private static function nav( $form ) {
		$items = null;
		if ( class_exists( 'Sabdah_Form_Settings' ) && method_exists( 'Sabdah_Form_Settings', 'tabs' ) ) {
			$items = Sabdah_Form_Settings::tabs( $form );
			if ( is_string( $items ) ) {
				echo $items; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup from the settings module.
				return;
			}
		}
		if ( ! is_array( $items ) || ! $items ) {
			$base  = array(
				'id'   => $form['id'],
				'view' => 'settings',
			);
			$items = array(
				array(
					'key'   => 'settings',
					'label' => __( 'Form Settings', 'sabdah-contact-form' ),
					'icon'  => 'dashicons-admin-generic',
					'url'   => Sabdah_Admin::url( $base + array( 'subview' => 'settings' ) ),
				),
				array(
					'key'   => 'confirmation',
					'label' => __( 'Confirmations', 'sabdah-contact-form' ),
					'icon'  => 'dashicons-yes-alt',
					'url'   => Sabdah_Admin::url( $base + array( 'subview' => 'confirmation' ) ),
				),
				array(
					'key'   => 'notification',
					'label' => __( 'Notifications', 'sabdah-contact-form' ),
					'icon'  => 'dashicons-email-alt',
					'url'   => Sabdah_Admin::url( $base + array( 'subview' => 'notification' ) ),
				),
				array(
					'key'   => 'personal-data',
					'label' => __( 'Personal Data', 'sabdah-contact-form' ),
					'icon'  => 'dashicons-shield',
					'url'   => Sabdah_Admin::url( $base + array( 'subview' => 'personal-data' ) ),
				),
			);
			$items = apply_filters( 'sabdah_form_settings_tabs', $items, $form );
		}
		echo '<nav class="sabdah-fs__nav" aria-label="' . esc_attr__( 'Form settings menu', 'sabdah-contact-form' ) . '"><ul class="sabdah-subnav">';
		foreach ( $items as $k => $t ) {
			if ( ! is_array( $t ) ) {
				continue;
			}
			$key    = isset( $t['key'] ) ? $t['key'] : ( is_string( $k ) ? $k : '' );
			$active = 'design' === $key;
			$icon   = isset( $t['icon'] ) ? $t['icon'] : 'dashicons-admin-generic';
			$url    = isset( $t['url'] ) ? $t['url'] : '#';
			$label  = isset( $t['label'] ) ? $t['label'] : $key;
			echo '<li><a href="' . esc_url( $url ) . '" class="' . ( $active ? 'is-active' : '' ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul></nav>';
	}

	/**
	 * Mini preview card for a preset.
	 *
	 * @param string $key   Preset key.
	 * @param array  $p     Preset.
	 * @param bool   $is_on Selected.
	 */
	private static function preset_card( $key, $p, $is_on ) {
		$v      = Sabdah_Design::preset_vars( $key );
		$stacks = Sabdah_Design::fonts();
		$font   = isset( $stacks[ $v['font'] ] ) ? $stacks[ $v['font'] ][1] : 'inherit';
		$btn    = 'outline' === $v['button-style'] ? 'background:transparent;border:1.5px solid ' . $v['button-bg'] . ';' : 'background:' . $v['button-bg'] . ';';
		$canvas = 'transparent' === $v['form-bg'] || 0 === strpos( $v['form-bg'], 'rgba' ) ? '#f4f5f9' : $v['form-bg'];
		if ( 'glass' === $key ) {
			$canvas = 'linear-gradient(135deg,#8ec5fc,#b8a6ff 55%,#f9b9c9)';
		}
		$input_border = 'bottom' === $v['input-border-style'] ? 'border:0;border-bottom:' . max( 1, (int) $v['input-border-width'] ) . 'px solid ' . $v['input-border'] . ';border-radius:0;' : 'border:' . max( 1, (int) $v['input-border-width'] ) . 'px solid ' . $v['input-border'] . ';border-radius:' . min( 8, (int) $v['input-radius'] ) . 'px;';
		$card         = 'transparent' === $v['form-bg'] ? '' : 'background:' . $v['form-bg'] . ';border-radius:' . min( 10, (int) $v['form-radius'] ) . 'px;';
		if ( (float) $v['form-blur'] > 0 ) {
			$card .= 'backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.7);';
		}
		?>
		<button type="button" class="sabdah-preset<?php echo $is_on ? ' is-selected' : ''; ?>" data-preset="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo $is_on ? 'true' : 'false'; ?>">
			<span class="sabdah-preset__thumb" style="background:<?php echo esc_attr( $canvas ); ?>;font-family:<?php echo esc_attr( $font ); ?>">
				<span class="sabdah-preset__card" style="<?php echo esc_attr( $card ); ?>">
					<span class="sabdah-preset__title" style="background:<?php echo esc_attr( $v['title-color'] ); ?>"></span>
					<span class="sabdah-preset__label" style="background:<?php echo esc_attr( $v['label-color'] ); ?>"></span>
					<span class="sabdah-preset__input" style="background:<?php echo esc_attr( $v['input-bg'] ); ?>;<?php echo esc_attr( $input_border ); ?>"></span>
					<span class="sabdah-preset__label" style="background:<?php echo esc_attr( $v['label-color'] ); ?>"></span>
					<span class="sabdah-preset__input" style="background:<?php echo esc_attr( $v['input-bg'] ); ?>;<?php echo esc_attr( $input_border ); ?>"></span>
					<span class="sabdah-preset__btn" style="<?php echo esc_attr( $btn ); ?>border-radius:<?php echo esc_attr( min( 8, (int) $v['button-radius'] ) ); ?>px"></span>
				</span>
			</span>
			<span class="sabdah-preset__name"><?php echo esc_html( $p['label'] ); ?></span>
			<span class="sabdah-preset__check dashicons dashicons-yes" aria-hidden="true"></span>
		</button>
		<?php
	}

	/**
	 * One control row.
	 *
	 * @param string $key   Key.
	 * @param array  $c     Control.
	 * @param string $value Value.
	 */
	private static function control( $key, $c, $value ) {
		$id   = 'sabdah-d-' . $key;
		$name = 'vars[' . $key . ']';
		$wide = 'segment' === ( isset( $c['ui'] ) ? $c['ui'] : '' ) && count( $c['options'] ) > 3;
		echo '<div class="sabdah-ctl sabdah-ctl--' . esc_attr( $c['type'] ) . ( $wide ? ' sabdah-ctl--wide' : '' ) . '" data-key="' . esc_attr( $key ) . '">';
		echo '<div class="sabdah-ctl__head"><label class="sabdah-ctl__label" for="' . esc_attr( $id ) . '">' . esc_html( $c['label'] ) . '</label>';
		echo '<button type="button" class="sabdah-ctl__reset" data-reset="' . esc_attr( $key ) . '" title="' . esc_attr__( 'Reset to preset value', 'sabdah-contact-form' ) . '"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Reset to preset value', 'sabdah-contact-form' ) . '</span></button></div>';
		echo '<div class="sabdah-ctl__field">';
		switch ( $c['type'] ) {
			case 'color':
				echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="sabdah-color" data-alpha="' . ( empty( $c['alpha'] ) ? '0' : '1' ) . '" autocomplete="off" spellcheck="false" />';
				break;
			case 'size':
				$num   = (float) $value;
				$unit  = preg_replace( '/^[-\d.]+/', '', $value );
				$units = (array) $c['units'];
				if ( ! in_array( $unit, $units, true ) ) {
					$unit = $units[0];
				}
				$max = 'px' === $unit ? $c['max'] : ( '%' === $unit ? 100 : $c['max'] / 16 );
				$stp = 'px' === $unit || '%' === $unit ? $c['step'] : 0.05;
				echo '<div class="sabdah-size" data-min="' . esc_attr( $c['min'] ) . '" data-max="' . esc_attr( $c['max'] ) . '" data-step="' . esc_attr( $c['step'] ) . '">';
				echo '<input type="range" class="sabdah-size__range" min="' . esc_attr( 'px' === $unit ? $c['min'] : 0 ) . '" max="' . esc_attr( $max ) . '" step="' . esc_attr( $stp ) . '" value="' . esc_attr( $num ) . '" aria-hidden="true" tabindex="-1" />';
				echo '<span class="sabdah-size__box"><input type="number" id="' . esc_attr( $id ) . '" class="sabdah-size__num" min="0" max="' . esc_attr( $max ) . '" step="' . esc_attr( $stp ) . '" value="' . esc_attr( $num ) . '" />';
				if ( count( $units ) > 1 ) {
					echo '<select class="sabdah-size__unit" aria-label="' . esc_attr__( 'Unit', 'sabdah-contact-form' ) . '">';
					foreach ( $units as $u ) {
						echo '<option value="' . esc_attr( $u ) . '"' . selected( $u, $unit, false ) . '>' . esc_html( $u ) . '</option>';
					}
					echo '</select>';
				} else {
					echo '<span class="sabdah-size__unit sabdah-size__unit--fixed" data-unit="' . esc_attr( $units[0] ) . '">' . esc_html( $units[0] ) . '</span>';
				}
				echo '</span><input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="sabdah-size__value" /></div>';
				break;
			case 'select':
				if ( isset( $c['ui'] ) && 'segment' === $c['ui'] ) {
					echo '<div class="sabdah-seg" role="radiogroup" aria-labelledby="' . esc_attr( $id ) . '-l">';
					echo '<span id="' . esc_attr( $id ) . '-l" class="screen-reader-text">' . esc_html( $c['label'] ) . '</span>';
					$i = 0;
					foreach ( $c['options'] as $ov => $ol ) {
						$oid = 0 === $i ? $id : $id . '-' . $ov;
						echo '<label class="sabdah-seg__opt"><input type="radio" id="' . esc_attr( $oid ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $ov ) . '"' . checked( (string) $ov, (string) $value, false ) . ' /><span>' . esc_html( $ol ) . '</span></label>';
						++$i;
					}
					echo '</div>';
				} else {
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" class="sabdah-select">';
					foreach ( $c['options'] as $ov => $ol ) {
						$style = '';
						if ( 'font' === $key && isset( $c['map'][ $ov ] ) && 'inherit' !== $c['map'][ $ov ] ) {
							$style = ' style="font-family:' . esc_attr( $c['map'][ $ov ] ) . '"';
						}
						echo '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $ov, (string) $value, false ) . $style . '>' . esc_html( $ol ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $style is escaped above.
					}
					echo '</select>';
				}
				break;
		}
		echo '</div>';
		if ( ! empty( $c['help'] ) ) {
			echo '<p class="sabdah-ctl__help">' . esc_html( $c['help'] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Render the screen.
	 *
	 * @param array $form Form.
	 */
	public static function render( $form ) {
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			return;
		}
		$design  = Sabdah_Design::sanitize( $form['design'] );
		$values  = Sabdah_Design::resolve( $design );
		$schema  = Sabdah_Design::schema();
		$presets = Sabdah_Design::presets();
		$groups  = Sabdah_Design::groups();
		$preview = Sabdah_Preview::url( $form['id'], array( 'sabdah_design' => 1 ) );
		$open    = Sabdah_Preview::url( $form['id'] );
		$off     = class_exists( 'Sabdah_Settings' ) && Sabdah_Settings::get( 'disable_css' );

		Sabdah_Admin::header( $form, 'settings' );
		echo '<div class="sabdah-split sabdah-fs sabdah-split--design">';
		self::nav( $form );
		?>
		<form method="post" class="sabdah-design" id="sabdah-design" novalidate action="<?php echo esc_url( self::url( $form['id'] ) ); ?>" data-form-id="<?php echo esc_attr( $form['id'] ); ?>">
			<?php wp_nonce_field( 'sabdah_design_save_' . $form['id'] ); ?>
			<input type="hidden" name="sabdah_design_save" value="1" />
			<input type="hidden" name="preset" value="<?php echo esc_attr( $design['preset'] ); ?>" id="sabdah-design-preset" />
			<?php // First submit button in the form: pressing Enter in a field saves the design (not "Use for all new forms"). ?>
			<button type="submit" class="screen-reader-text" tabindex="-1" aria-hidden="true"><?php esc_html_e( 'Save design', 'sabdah-contact-form' ); ?></button>

			<div class="sabdah-design__head">
				<div class="sabdah-design__intro">
					<h1 class="sabdah-design__title"><?php esc_html_e( 'Design', 'sabdah-contact-form' ); ?></h1>
					<p class="sabdah-design__lead"><?php esc_html_e( 'Pick a style, then change colours, fonts and sizes. The preview updates as you go.', 'sabdah-contact-form' ); ?></p>
				</div>
				<div class="sabdah-design__actions">
					<span class="sabdah-design__status" id="sabdah-design-status" aria-live="polite"></span>
					<button type="submit" name="sabdah_design_default" value="1" class="sabdah-btn sabdah-btn--ghost" id="sabdah-design-default"><span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span><?php esc_html_e( 'Use for all new forms', 'sabdah-contact-form' ); ?></button>
					<button type="submit" class="sabdah-btn" id="sabdah-design-save"><span class="dashicons dashicons-saved" aria-hidden="true"></span><?php esc_html_e( 'Save design', 'sabdah-contact-form' ); ?></button>
				</div>
			</div>

			<?php
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display flags only.
			if ( isset( $_GET['saved'] ) ) {
				echo Sabdah_Admin::notice( __( 'Design saved.', 'sabdah-contact-form' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
			} elseif ( isset( $_GET['default'] ) ) {
				echo Sabdah_Admin::notice( __( 'New forms will use this design.', 'sabdah-contact-form' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
			}
			// phpcs:enable
			if ( $off ) {
				echo Sabdah_Admin::notice( __( 'Form styles are turned off in Settings (Disable CSS). The design below is not used on your site until you turn styles on again.', 'sabdah-contact-form' ), 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
			}
			?>

			<div class="sabdah-design__grid">
				<div class="sabdah-design__panel">

					<section class="sabdah-dgroup is-open" data-group="presets">
						<h2 class="sabdah-dgroup__h">
							<button type="button" class="sabdah-dgroup__toggle" aria-expanded="true" aria-controls="sabdah-dg-presets">
								<span class="dashicons dashicons-admin-appearance" aria-hidden="true"></span>
								<span class="sabdah-dgroup__name"><?php esc_html_e( 'Style presets', 'sabdah-contact-form' ); ?></span>
								<span class="sabdah-dgroup__chev dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
							</button>
						</h2>
						<div class="sabdah-dgroup__body" id="sabdah-dg-presets">
							<div class="sabdah-presets">
								<?php
								foreach ( $presets as $key => $p ) {
									self::preset_card( $key, $p, $key === $design['preset'] );
								}
								?>
							</div>
							<div class="sabdah-presets__foot">
								<p class="sabdah-presets__desc" id="sabdah-preset-desc"><?php echo esc_html( isset( $presets[ $design['preset'] ]['description'] ) ? $presets[ $design['preset'] ]['description'] : '' ); ?></p>
								<button type="button" class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" id="sabdah-design-reset"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span><?php esc_html_e( 'Reset to preset', 'sabdah-contact-form' ); ?></button>
							</div>
						</div>
					</section>

					<?php
					foreach ( $groups as $gkey => $g ) {
						?>
						<section class="sabdah-dgroup" data-group="<?php echo esc_attr( $gkey ); ?>">
							<h2 class="sabdah-dgroup__h">
								<button type="button" class="sabdah-dgroup__toggle" aria-expanded="false" aria-controls="sabdah-dg-<?php echo esc_attr( $gkey ); ?>">
									<span class="dashicons <?php echo esc_attr( $g[1] ); ?>" aria-hidden="true"></span>
									<span class="sabdah-dgroup__name"><?php echo esc_html( $g[0] ); ?></span>
									<span class="sabdah-dgroup__count" hidden></span>
									<span class="sabdah-dgroup__chev dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
								</button>
							</h2>
							<div class="sabdah-dgroup__body" id="sabdah-dg-<?php echo esc_attr( $gkey ); ?>" hidden>
								<?php
								foreach ( $schema as $key => $c ) {
									if ( $c['group'] === $gkey ) {
										self::control( $key, $c, isset( $values[ $key ] ) ? $values[ $key ] : '' );
									}
								}
								?>
							</div>
						</section>
						<?php
					}
					?>

					<section class="sabdah-dgroup" data-group="advanced">
						<h2 class="sabdah-dgroup__h">
							<button type="button" class="sabdah-dgroup__toggle" aria-expanded="false" aria-controls="sabdah-dg-advanced">
								<span class="dashicons dashicons-editor-code" aria-hidden="true"></span>
								<span class="sabdah-dgroup__name"><?php esc_html_e( 'Advanced: custom CSS', 'sabdah-contact-form' ); ?></span>
								<span class="sabdah-dgroup__chev dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
							</button>
						</h2>
						<div class="sabdah-dgroup__body" id="sabdah-dg-advanced" hidden>
							<label class="sabdah-ctl__label" for="sabdah-custom-css"><?php esc_html_e( 'Custom CSS for this form', 'sabdah-contact-form' ); ?></label>
							<textarea id="sabdah-custom-css" name="customCss" class="sabdah-code" rows="10" spellcheck="false" placeholder="<?php echo esc_attr( '.sabdah-wrap--' . (int) $form['id'] . " .sabdah-title {\n\tletter-spacing: .02em;\n}" ); ?>"><?php echo esc_textarea( $design['customCss'] ); ?></textarea>
							<p class="sabdah-ctl__help">
								<?php
								printf(
									/* translators: %s: CSS selector of this form. */
									esc_html__( 'Start each rule with %s so it only changes this form. HTML tags are removed.', 'sabdah-contact-form' ),
									'<code>.sabdah-wrap--' . (int) $form['id'] . '</code>'
								);
								?>
							</p>
						</div>
					</section>
				</div>

				<div class="sabdah-design__preview">
					<div class="sabdah-pv">
						<div class="sabdah-pv__bar">
							<div class="sabdah-pv__seg" role="group" aria-label="<?php esc_attr_e( 'Screen size', 'sabdah-contact-form' ); ?>">
								<button type="button" class="is-on" data-device="desktop" aria-pressed="true" title="<?php esc_attr_e( 'Desktop', 'sabdah-contact-form' ); ?>"><span class="dashicons dashicons-desktop" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Desktop', 'sabdah-contact-form' ); ?></span></button>
								<button type="button" data-device="tablet" aria-pressed="false" title="<?php esc_attr_e( 'Tablet', 'sabdah-contact-form' ); ?>"><span class="dashicons dashicons-tablet" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Tablet', 'sabdah-contact-form' ); ?></span></button>
								<button type="button" data-device="mobile" aria-pressed="false" title="<?php esc_attr_e( 'Mobile', 'sabdah-contact-form' ); ?>"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Mobile', 'sabdah-contact-form' ); ?></span></button>
							</div>
							<div class="sabdah-pv__seg sabdah-pv__seg--text" role="group" aria-label="<?php esc_attr_e( 'Show state', 'sabdah-contact-form' ); ?>">
								<button type="button" class="is-on" data-state="normal" aria-pressed="true"><?php esc_html_e( 'Form', 'sabdah-contact-form' ); ?></button>
								<button type="button" data-state="errors" aria-pressed="false"><?php esc_html_e( 'Errors', 'sabdah-contact-form' ); ?></button>
								<button type="button" data-state="success" aria-pressed="false"><?php esc_html_e( 'Success', 'sabdah-contact-form' ); ?></button>
							</div>
							<div class="sabdah-pv__bgs" role="group" aria-label="<?php esc_attr_e( 'Page background', 'sabdah-contact-form' ); ?>">
								<?php
								$bgs = array(
									'light'    => __( 'Light grey page', 'sabdah-contact-form' ),
									'white'    => __( 'White page', 'sabdah-contact-form' ),
									'dark'     => __( 'Dark page', 'sabdah-contact-form' ),
									'gradient' => __( 'Colour page', 'sabdah-contact-form' ),
								);
								foreach ( $bgs as $bk => $bl ) {
									echo '<button type="button" class="sabdah-pv__bg sabdah-pv__bg--' . esc_attr( $bk ) . ( 'light' === $bk ? ' is-on' : '' ) . '" data-bg="' . esc_attr( $bk ) . '" aria-pressed="' . ( 'light' === $bk ? 'true' : 'false' ) . '" title="' . esc_attr( $bl ) . '"><span class="screen-reader-text">' . esc_html( $bl ) . '</span></button>';
								}
								?>
							</div>
							<label class="sabdah-pv__sample"><input type="checkbox" id="sabdah-pv-sample" /> <?php esc_html_e( 'Sample fields', 'sabdah-contact-form' ); ?></label>
							<a class="sabdah-pv__open" href="<?php echo esc_url( $open ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Open the preview in a new tab (saved design)', 'sabdah-contact-form' ); ?>"><span class="dashicons dashicons-external" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Open preview in a new tab', 'sabdah-contact-form' ); ?></span></a>
						</div>
						<div class="sabdah-pv__stage" data-device="desktop">
							<div class="sabdah-pv__frame">
								<iframe id="sabdah-pv-iframe" title="<?php esc_attr_e( 'Form preview', 'sabdah-contact-form' ); ?>" src="<?php echo esc_url( $preview ); ?>"></iframe>
								<div class="sabdah-pv__loading" aria-hidden="true"><span class="sabdah-pv__spinner"></span></div>
							</div>
						</div>
						<p class="sabdah-pv__note"><?php esc_html_e( 'This is your real form with your theme. Changes show here at once; visitors see them after you save.', 'sabdah-contact-form' ); ?></p>
					</div>
				</div>
			</div>
		</form>
		<div class="sabdah-toast" id="sabdah-toast" role="status" aria-live="polite" hidden><span class="sabdah-toast__text"></span><button type="button" class="sabdah-toast__undo" hidden></button></div>
		<?php
		echo '</div>';
		Sabdah_Admin::footer();
	}
}
