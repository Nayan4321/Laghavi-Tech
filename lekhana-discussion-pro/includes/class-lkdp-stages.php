<?php
/**
 * Custom moderation stages ("Needs expert", "Escalated", …) on top of WordPress's own comment statuses.
 *
 * A comment keeps its normal status (pending, approved…); the stage is extra, stored in comment meta
 * "_lkdp_stage". Stages are kept in the option "lkdp_stages": key => [label, color].
 *
 * Use: LKDP_Stages::all(), LKDP_Stages::get( $key ), LKDP_Stages::set( $comment_id, $key ).
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stages.
 */
class LKDP_Stages {

	const OPTION = 'lkdp_stages';
	const META   = '_lkdp_stage';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_lkdp_stages', array( __CLASS__, 'handle_form' ) );
	}

	/**
	 * Starter stages (only used until the owner saves their own list).
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'needs_expert' => array(
				'label' => __( 'Needs expert', 'lekhana-discussion-pro' ),
				'color' => '#7c3aed',
			),
			'escalated'    => array(
				'label' => __( 'Escalated', 'lekhana-discussion-pro' ),
				'color' => '#f04438',
			),
			'follow_up'    => array(
				'label' => __( 'Follow up', 'lekhana-discussion-pro' ),
				'color' => '#f79009',
			),
		);
	}

	/**
	 * All stages: key => [label, color].
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, null );
		$list  = is_array( $saved ) ? $saved : self::defaults();
		$out   = array();
		foreach ( $list as $key => $s ) {
			if ( ! is_array( $s ) || empty( $s['label'] ) ) {
				continue;
			}
			$out[ sanitize_key( $key ) ] = array(
				'label' => (string) apply_filters( 'lekhana_string', $s['label'], 'lkdp_stage_' . $key ),
				'color' => sanitize_hex_color( isset( $s['color'] ) ? $s['color'] : '' ) ? $s['color'] : '#667085',
			);
		}
		/**
		 * Moderation stages.
		 *
		 * @param array $out key => [label, color].
		 */
		return (array) apply_filters( 'lkdp_stages', $out );
	}

	/**
	 * One stage or null.
	 *
	 * @param string $key Stage key.
	 * @return array|null
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Put a comment in a stage ('' removes it from its stage).
	 *
	 * @param int    $comment_id Comment.
	 * @param string $key        Stage key or ''.
	 * @return bool Changed.
	 */
	public static function set( $comment_id, $key ) {
		$key = sanitize_key( $key );
		$old = (string) get_comment_meta( $comment_id, self::META, true );
		if ( $old === $key || ( '' !== $key && ! self::get( $key ) ) ) {
			return false;
		}
		if ( '' === $key ) {
			delete_comment_meta( $comment_id, self::META );
		} else {
			update_comment_meta( $comment_id, self::META, $key );
		}
		if ( class_exists( 'LKDP_Comment_Log' ) ) {
			LKDP_Comment_Log::add(
				$comment_id,
				'stage',
				array(
					'from' => $old,
					'to'   => $key,
				)
			);
		}
		/**
		 * A comment moved to another moderation stage.
		 *
		 * @param int    $comment_id Comment.
		 * @param string $key        New stage ('' = none).
		 * @param string $old        Previous stage.
		 */
		do_action( 'lkdp_stage_changed', $comment_id, $key, $old );
		return true;
	}

	/**
	 * Number of comments in each stage (not counting spam and trash).
	 *
	 * @return array key => count.
	 */
	public static function counts() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live counts for the moderation tabs.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.meta_value AS stage, COUNT(*) AS n FROM {$wpdb->commentmeta} m INNER JOIN {$wpdb->comments} c ON c.comment_ID = m.comment_id WHERE m.meta_key = %s AND c.comment_approved IN ('0','1') GROUP BY m.meta_value",
				self::META
			)
		);
		$out = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r->stage ] = (int) $r->n;
		}
		return $out;
	}

	/**
	 * The stages editor (printed inside the Comments screen, "Stages" tab).
	 */
	public static function editor() {
		$stages = self::all();
		$counts = self::counts();
		?>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'Moderation stages', 'lekhana-discussion-pro' ); ?></h2>
			<p class="lekhana-help"><?php esc_html_e( 'Stages are your own labels for comments that need more than approve or spam, for example "Needs expert" or "Escalated". Each stage gets its own tab in the comments dashboard. A comment keeps its normal status too.', 'lekhana-discussion-pro' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="moderation-stages">
				<?php wp_nonce_field( 'lkdp_stages' ); ?>
				<input type="hidden" name="action" value="lkdp_stages" />
				<table class="lekhana-table">
					<thead><tr><th><?php esc_html_e( 'Name', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Color', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Comments', 'lekhana-discussion-pro' ); ?></th><th><?php esc_html_e( 'Remove', 'lekhana-discussion-pro' ); ?></th></tr></thead>
					<tbody>
					<?php
					$i = 0;
					foreach ( $stages as $key => $s ) :
						?>
						<tr>
							<td><input type="hidden" name="stages[<?php echo (int) $i; ?>][key]" value="<?php echo esc_attr( $key ); ?>" /><input type="text" class="regular-text" name="stages[<?php echo (int) $i; ?>][label]" value="<?php echo esc_attr( $s['label'] ); ?>" aria-label="<?php esc_attr_e( 'Stage name', 'lekhana-discussion-pro' ); ?>" /></td>
							<td><input type="color" name="stages[<?php echo (int) $i; ?>][color]" value="<?php echo esc_attr( $s['color'] ); ?>" aria-label="<?php esc_attr_e( 'Stage color', 'lekhana-discussion-pro' ); ?>" /></td>
							<td><?php echo esc_html( number_format_i18n( isset( $counts[ $key ] ) ? $counts[ $key ] : 0 ) ); ?></td>
							<td><label><input type="checkbox" name="stages[<?php echo (int) $i; ?>][remove]" value="1" /> <?php esc_html_e( 'Remove', 'lekhana-discussion-pro' ); ?></label></td>
						</tr>
						<?php
						++$i;
					endforeach;
					?>
						<tr class="moderation-stages__new">
							<td><input type="text" class="regular-text" name="stages[<?php echo (int) $i; ?>][label]" value="" placeholder="<?php esc_attr_e( 'New stage, for example "Waiting for author"', 'lekhana-discussion-pro' ); ?>" aria-label="<?php esc_attr_e( 'New stage name', 'lekhana-discussion-pro' ); ?>" /></td>
							<td><input type="color" name="stages[<?php echo (int) $i; ?>][color]" value="#0ba5ec" aria-label="<?php esc_attr_e( 'New stage color', 'lekhana-discussion-pro' ); ?>" /></td>
							<td colspan="2" class="lekhana-muted"><?php esc_html_e( 'Fill in to add a stage.', 'lekhana-discussion-pro' ); ?></td>
						</tr>
					</tbody>
				</table>
				<p class="lekhana-help"><?php esc_html_e( 'Removing a stage takes its comments out of the stage. The comments themselves stay.', 'lekhana-discussion-pro' ); ?></p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save stages', 'lekhana-discussion-pro' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	/**
	 * Save the stages editor.
	 */
	public static function handle_form() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ), 403 );
		}
		check_admin_referer( 'lkdp_stages' );
		$rows    = isset( $_POST['stages'] ) && is_array( $_POST['stages'] ) ? wp_unslash( $_POST['stages'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized below.
		$out     = array();
		$removed = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
			$key   = isset( $row['key'] ) ? sanitize_key( $row['key'] ) : '';
			if ( '' === $key ) {
				$key = sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
			}
			if ( ! empty( $row['remove'] ) ) {
				if ( '' !== $key ) {
					$removed[] = $key;
				}
				continue;
			}
			if ( '' === $label || '' === $key ) {
				continue;
			}
			while ( isset( $out[ $key ] ) ) {
				$key .= '_2';
			}
			$color       = isset( $row['color'] ) ? sanitize_hex_color( $row['color'] ) : '';
			$out[ $key ] = array(
				'label' => $label,
				'color' => $color ? $color : '#667085',
			);
		}
		update_option( self::OPTION, $out, false );
		foreach ( $removed as $key ) {
			if ( ! isset( $out[ $key ] ) ) {
				delete_metadata( 'comment', 0, self::META, $key, true );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=lekhana-comments&tab=stages&lekhana_msg=saved' ) );
		exit;
	}
}
