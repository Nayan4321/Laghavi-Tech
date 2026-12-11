<?php
/**
 * Header & Footer builder: settings box on the layout screen, list columns and menu order.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin side of the builder.
 */
class LGAE_HF_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . LGAE_Header_Footer::POST_TYPE, array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_' . LGAE_Header_Footer::POST_TYPE, array( __CLASS__, 'save' ) );
		add_filter( 'manage_' . LGAE_Header_Footer::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . LGAE_Header_Footer::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menu_order' ), 999 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Keep "Widgets" as the first item of the Laghavi Addons menu (WordPress adds post type items before it).
	 */
	public static function menu_order() {
		global $submenu;
		if ( empty( $submenu[ LGAE_Admin::SLUG ] ) || ! is_array( $submenu[ LGAE_Admin::SLUG ] ) ) {
			return;
		}
		$first = array();
		$rest  = array();
		foreach ( $submenu[ LGAE_Admin::SLUG ] as $item ) {
			if ( isset( $item[2] ) && LGAE_Admin::SLUG === $item[2] ) {
				$first[] = $item;
			} else {
				$rest[] = $item;
			}
		}
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Only reorders our own submenu.
		$submenu[ LGAE_Admin::SLUG ] = array_merge( $first, $rest );
	}

	/**
	 * Styles for the settings box.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || LGAE_Header_Footer::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'lgae-header-footer-admin', LGAE_URL . 'assets/css/header-footer-admin.css', array(), LGAE_VERSION );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".lgae-hf-color").wpColorPicker();});' );
		}
	}

	/**
	 * Settings box.
	 */
	public static function add_box() {
		add_meta_box( 'lgae-hf-settings', __( 'Layout settings', 'laghavi-addons-for-elementor' ), array( __CLASS__, 'box' ), LGAE_Header_Footer::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Location checkboxes.
	 *
	 * @param string $name     Field name.
	 * @param array  $selected Ticked keys.
	 */
	private static function checks( $name, $selected ) {
		echo '<div class="lgae-hf-checks">';
		foreach ( LGAE_HF_Rules::locations() as $k => $label ) {
			if ( 'exclude' === $name && 'entire' === $k ) {
				continue;
			}
			echo '<label><input type="checkbox" name="lgae_hf[' . esc_attr( $name ) . '][]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $selected, true ), true, false ) . ' /> ' . esc_html( $label ) . '</label>';
		}
		echo '</div>';
	}

	/**
	 * Settings box content.
	 *
	 * @param WP_Post $post Layout.
	 */
	public static function box( $post ) {
		$m = LGAE_HF_Rules::meta( $post->ID );
		if ( 'auto-draft' === $post->post_status ) {
			$m['display'] = array( 'entire' );
		}
		wp_nonce_field( 'lgae_hf_save', 'lgae_hf_nonce' );
		?>
		<table class="form-table lgae-hf-table" role="presentation">
			<tr>
				<th scope="row"><label for="lgae-hf-type"><?php esc_html_e( 'Type', 'laghavi-addons-for-elementor' ); ?></label></th>
				<td>
					<select id="lgae-hf-type" name="lgae_hf[type]">
						<?php foreach ( LGAE_HF_Rules::types() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m['type'], $k ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Show on', 'laghavi-addons-for-elementor' ); ?></th>
				<td>
					<?php self::checks( 'display', $m['display'] ); ?>
					<p><label for="lgae-hf-display-ids"><?php esc_html_e( 'Page or post IDs (for “Specific pages or posts”), separated by commas:', 'laghavi-addons-for-elementor' ); ?></label><br />
					<input type="text" class="regular-text" id="lgae-hf-display-ids" name="lgae_hf[display_ids]" value="<?php echo esc_attr( implode( ', ', $m['display_ids'] ) ); ?>" placeholder="12, 48" /></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Do not show on', 'laghavi-addons-for-elementor' ); ?></th>
				<td>
					<?php self::checks( 'exclude', $m['exclude'] ); ?>
					<p><label for="lgae-hf-exclude-ids"><?php esc_html_e( 'Page or post IDs to leave out, separated by commas:', 'laghavi-addons-for-elementor' ); ?></label><br />
					<input type="text" class="regular-text" id="lgae-hf-exclude-ids" name="lgae_hf[exclude_ids]" value="<?php echo esc_attr( implode( ', ', $m['exclude_ids'] ) ); ?>" /></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="lgae-hf-users"><?php esc_html_e( 'Visitors', 'laghavi-addons-for-elementor' ); ?></label></th>
				<td>
					<select id="lgae-hf-users" name="lgae_hf[users]">
						<option value="all" <?php selected( $m['users'], 'all' ); ?>><?php esc_html_e( 'Everyone', 'laghavi-addons-for-elementor' ); ?></option>
						<option value="in" <?php selected( $m['users'], 'in' ); ?>><?php esc_html_e( 'Logged-in users only', 'laghavi-addons-for-elementor' ); ?></option>
						<option value="out" <?php selected( $m['users'], 'out' ); ?>><?php esc_html_e( 'Logged-out visitors only', 'laghavi-addons-for-elementor' ); ?></option>
					</select>
				</td>
			</tr>
			<tr class="lgae-hf-header-only">
				<th scope="row"><?php esc_html_e( 'Header options', 'laghavi-addons-for-elementor' ); ?></th>
				<td>
					<p><label><input type="checkbox" name="lgae_hf[sticky]" value="yes" <?php checked( $m['sticky'] ); ?> /> <?php esc_html_e( 'Sticky: stays at the top while scrolling', 'laghavi-addons-for-elementor' ); ?></label></p>
					<p><label><input type="checkbox" name="lgae_hf[transparent]" value="yes" <?php checked( $m['transparent'] ); ?> /> <?php esc_html_e( 'Transparent: sits on top of the page content', 'laghavi-addons-for-elementor' ); ?></label></p>
					<p><label for="lgae-hf-sticky-bg"><?php esc_html_e( 'Background after scrolling down (optional):', 'laghavi-addons-for-elementor' ); ?></label><br />
					<input type="text" class="lgae-hf-color" id="lgae-hf-sticky-bg" name="lgae_hf[sticky_bg]" value="<?php echo esc_attr( $m['sticky_bg'] ); ?>" /></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Shortcode', 'laghavi-addons-for-elementor' ); ?></th>
				<td>
					<?php if ( 'auto-draft' === $post->post_status ) : ?>
						<p class="description"><?php esc_html_e( 'Save the layout to get its shortcode.', 'laghavi-addons-for-elementor' ); ?></p>
					<?php else : ?>
						<input type="text" readonly class="regular-text code" value="<?php echo esc_attr( '[lgae_layout id="' . $post->ID . '"]' ); ?>" onfocus="this.select()" aria-label="<?php esc_attr_e( 'Shortcode', 'laghavi-addons-for-elementor' ); ?>" />
						<p class="description"><?php esc_html_e( 'Put this layout anywhere: in a page, a widget area or another template.', 'laghavi-addons-for-elementor' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the settings box.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['lgae_hf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lgae_hf_nonce'] ) ), 'lgae_hf_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in  = isset( $_POST['lgae_hf'] ) && is_array( $_POST['lgae_hf'] ) ? wp_unslash( $_POST['lgae_hf'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised below.
		$loc = array_keys( LGAE_HF_Rules::locations() );

		$type = isset( $in['type'] ) ? sanitize_key( $in['type'] ) : 'header';
		$type = array_key_exists( $type, LGAE_HF_Rules::types() ) ? $type : 'header';

		$display = isset( $in['display'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $in['display'] ), $loc ) ) : array();
		$exclude = isset( $in['exclude'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $in['exclude'] ), $loc ) ) : array();
		$users   = isset( $in['users'] ) && in_array( $in['users'], array( 'all', 'in', 'out' ), true ) ? $in['users'] : 'all';
		$bg      = isset( $in['sticky_bg'] ) ? sanitize_hex_color( $in['sticky_bg'] ) : '';

		update_post_meta( $post_id, '_lgae_hf_type', $type );
		update_post_meta( $post_id, '_lgae_hf_display', $display );
		update_post_meta( $post_id, '_lgae_hf_display_ids', implode( ',', LGAE_HF_Rules::ids( isset( $in['display_ids'] ) ? sanitize_text_field( $in['display_ids'] ) : '' ) ) );
		update_post_meta( $post_id, '_lgae_hf_exclude', $exclude );
		update_post_meta( $post_id, '_lgae_hf_exclude_ids', implode( ',', LGAE_HF_Rules::ids( isset( $in['exclude_ids'] ) ? sanitize_text_field( $in['exclude_ids'] ) : '' ) ) );
		update_post_meta( $post_id, '_lgae_hf_users', $users );
		update_post_meta( $post_id, '_lgae_hf_sticky', empty( $in['sticky'] ) ? '' : 'yes' );
		update_post_meta( $post_id, '_lgae_hf_transparent', empty( $in['transparent'] ) ? '' : 'yes' );
		update_post_meta( $post_id, '_lgae_hf_sticky_bg', $bg ? $bg : '' );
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
				$out['lgae_type']      = __( 'Type', 'laghavi-addons-for-elementor' );
				$out['lgae_display']   = __( 'Shows on', 'laghavi-addons-for-elementor' );
				$out['lgae_shortcode'] = __( 'Shortcode', 'laghavi-addons-for-elementor' );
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
		$m = LGAE_HF_Rules::meta( $post_id );
		if ( 'lgae_type' === $col ) {
			$types = LGAE_HF_Rules::types();
			echo esc_html( isset( $types[ $m['type'] ] ) ? $types[ $m['type'] ] : $m['type'] );
		} elseif ( 'lgae_display' === $col ) {
			$labels = LGAE_HF_Rules::locations();
			$parts  = array();
			foreach ( $m['display'] as $k ) {
				if ( isset( $labels[ $k ] ) ) {
					$parts[] = 'specific' === $k && $m['display_ids'] ? $labels[ $k ] . ' (' . implode( ', ', $m['display_ids'] ) . ')' : $labels[ $k ];
				}
			}
			echo esc_html( $parts ? implode( ', ', $parts ) : '—' );
		} elseif ( 'lgae_shortcode' === $col ) {
			echo '<code>' . esc_html( '[lgae_layout id="' . $post_id . '"]' ) . '</code>';
		}
	}
}
