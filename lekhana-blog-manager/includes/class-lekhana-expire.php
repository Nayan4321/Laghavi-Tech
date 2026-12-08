<?php
/**
 * Post expiry: at a date and time, unpublish or change a post (draft, private, archive, trash,
 * delete, categories, tags, sticky, layout). Stored in post meta "_lekhana_expire" =
 * array( time (UTC timestamp), action, value ), plus "_lekhana_expire_at" (the time alone, for
 * fast lookups). Due posts are processed by the "lekhana_tick" background task.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Expire.
 */
class Lekhana_Expire {

	const META = '_lekhana_expire';
	const AT   = '_lekhana_expire_at';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_tick', array( __CLASS__, 'run' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ), 10, 2 );
		add_action( 'save_post', array( __CLASS__, 'save_box' ), 10, 2 );
	}

	/**
	 * What can happen when a post expires.
	 *
	 * @return array key => [label, value (''|category|tag|layout)]
	 */
	public static function actions() {
		/**
		 * Expiry actions. Run custom ones with the "lekhana_expire_run" filter.
		 *
		 * @param array $actions key => array( 'label' => Text, 'value' => ''|category|tag|layout ).
		 */
		return (array) apply_filters(
			'lekhana_expire_actions',
			array(
				'draft'           => array(
					'label' => __( 'Move to draft', 'lekhana-blog-manager' ),
					'value' => '',
				),
				'private'         => array(
					'label' => __( 'Make private', 'lekhana-blog-manager' ),
					'value' => '',
				),
				'archive'         => array(
					'label' => __( 'Archive', 'lekhana-blog-manager' ),
					'value' => '',
				),
				'trash'           => array(
					'label' => __( 'Move to trash', 'lekhana-blog-manager' ),
					'value' => '',
				),
				'delete'          => array(
					'label' => __( 'Delete permanently', 'lekhana-blog-manager' ),
					'value' => '',
				),
				'add_category'    => array(
					'label' => __( 'Add a category', 'lekhana-blog-manager' ),
					'value' => 'category',
				),
				'remove_category' => array(
					'label' => __( 'Remove a category', 'lekhana-blog-manager' ),
					'value' => 'category',
				),
				'set_category'    => array(
					'label' => __( 'Replace categories with', 'lekhana-blog-manager' ),
					'value' => 'category',
				),
				'add_tag'         => array(
					'label' => __( 'Add a tag', 'lekhana-blog-manager' ),
					'value' => 'tag',
				),
				'unstick'         => array(
					'label' => __( 'Remove from sticky posts', 'lekhana-blog-manager' ),
					'value' => '',
				),
				'layout'          => array(
					'label' => __( 'Change the layout to', 'lekhana-blog-manager' ),
					'value' => 'layout',
				),
			)
		);
	}

	/**
	 * Expiry of a post.
	 *
	 * @param int $post_id Post.
	 * @return array|null [time, action, value]
	 */
	public static function get( $post_id ) {
		$e = get_post_meta( $post_id, self::META, true );
		if ( ! is_array( $e ) || empty( $e['time'] ) || empty( $e['action'] ) ) {
			return null;
		}
		return array(
			'time'   => (int) $e['time'],
			'action' => (string) $e['action'],
			'value'  => isset( $e['value'] ) ? (string) $e['value'] : '',
		);
	}

	/**
	 * Set (or with time 0, clear) the expiry.
	 *
	 * @param int    $post_id Post.
	 * @param int    $time    UTC timestamp (0 = clear).
	 * @param string $action  Action key.
	 * @param string $value   Value for the action.
	 * @return bool
	 */
	public static function set( $post_id, $time, $action = 'draft', $value = '' ) {
		$time = (int) $time;
		if ( ! $time ) {
			delete_post_meta( $post_id, self::META );
			delete_post_meta( $post_id, self::AT );
			return true;
		}
		$actions = self::actions();
		if ( ! isset( $actions[ $action ] ) ) {
			return false;
		}
		$kind = $actions[ $action ]['value'];
		if ( 'category' === $kind ) {
			$value = (string) absint( $value );
		} elseif ( 'layout' === $kind ) {
			$value = Lekhana_Layouts::exists( $value, 'single' ) ? $value : '';
		} else {
			$value = sanitize_text_field( $value );
		}
		if ( '' !== $kind && '' === $value ) {
			return false;
		}
		update_post_meta(
			$post_id,
			self::META,
			array(
				'time'   => $time,
				'action' => $action,
				'value'  => $value,
			)
		);
		update_post_meta( $post_id, self::AT, $time );
		return true;
	}

	/**
	 * Clean an expiry sent by the browser (local date/time string).
	 *
	 * @param array $in [datetime 'Y-m-d\TH:i' in site time, action, value].
	 * @return array|null|false [time, action, value]; null = clear; false = invalid.
	 */
	public static function from_input( $in ) {
		$in = is_array( $in ) ? $in : array();
		$dt = isset( $in['datetime'] ) ? trim( (string) $in['datetime'] ) : '';
		if ( '' === $dt ) {
			return null;
		}
		$dt = str_replace( 'T', ' ', $dt );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $dt ) ) {
			return false;
		}
		$time = strtotime( get_gmt_from_date( strlen( $dt ) === 16 ? $dt . ':00' : $dt ) . ' UTC' );
		$act  = isset( $in['action'] ) ? sanitize_key( $in['action'] ) : 'draft';
		if ( ! $time || ! isset( self::actions()[ $act ] ) ) {
			return false;
		}
		return array(
			'time'   => $time,
			'action' => $act,
			'value'  => isset( $in['value'] ) ? sanitize_text_field( (string) $in['value'] ) : '',
		);
	}

	/**
	 * Words for an expiry, like "Move to draft" or "Add a category: News".
	 *
	 * @param array $e Expiry.
	 * @return string
	 */
	public static function label( $e ) {
		$actions = self::actions();
		if ( ! $e || ! isset( $actions[ $e['action'] ] ) ) {
			return '';
		}
		$text = $actions[ $e['action'] ]['label'];
		$kind = $actions[ $e['action'] ]['value'];
		if ( 'category' === $kind ) {
			$term  = get_term( (int) $e['value'], 'category' );
			$text .= ': ' . ( $term && ! is_wp_error( $term ) ? $term->name : '#' . $e['value'] );
		} elseif ( 'layout' === $kind ) {
			$all   = Lekhana_Layouts::single();
			$text .= ': ' . ( isset( $all[ $e['value'] ] ) ? $all[ $e['value'] ]['label'] : $e['value'] );
		} elseif ( '' !== $kind ) {
			$text .= ': ' . $e['value'];
		}
		return $text;
	}

	/**
	 * Data for the posts manager row.
	 *
	 * @param int $post_id Post.
	 * @return array|null
	 */
	public static function for_row( $post_id ) {
		$e = self::get( $post_id );
		if ( ! $e ) {
			return null;
		}
		return array(
			'time'   => $e['time'],
			'local'  => wp_date( 'Y-m-d\TH:i', $e['time'] ),
			'nice'   => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $e['time'] ),
			'action' => $e['action'],
			'value'  => $e['value'],
			'label'  => self::label( $e ),
		);
	}

	/**
	 * Process due posts (runs every five minutes).
	 *
	 * @param int $limit Most posts per run.
	 * @return int Number processed.
	 */
	public static function run( $limit = 50 ) {
		$ids = get_posts(
			array(
				'post_type'        => 'any',
				'post_status'      => array_merge( Lekhana_Statuses::listed(), array( 'trash' ) ),
				'posts_per_page'   => max( 1, (int) $limit ),
				'fields'           => 'ids',
				'orderby'          => 'meta_value_num',
				'meta_key'         => self::AT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Small indexed lookup of due posts.
				'order'            => 'ASC',
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only posts that are due.
					array(
						'key'     => self::AT,
						'value'   => time(),
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				),
				'suppress_filters' => true,
				'no_found_rows'    => true,
			)
		);
		$done = 0;
		foreach ( $ids as $id ) {
			if ( self::expire( (int) $id ) ) {
				++$done;
			}
		}
		return $done;
	}

	/**
	 * Apply one post's expiry now.
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	public static function expire( $post_id ) {
		$e    = self::get( $post_id );
		$post = get_post( $post_id );
		delete_post_meta( $post_id, self::AT );
		if ( ! $e || ! $post ) {
			delete_post_meta( $post_id, self::META );
			return false;
		}
		$prev                        = Lekhana_Activity_Tracker::$via;
		Lekhana_Activity_Tracker::$via = 'expiry';
		Lekhana_Activity_Tracker::pause();
		delete_post_meta( $post_id, self::META );
		Lekhana_Activity_Tracker::resume();
		$label = self::label( $e );
		Lekhana_Activity::log(
			$post_id,
			'expired',
			array(
				'title'  => $post->post_title,
				'action' => $e['action'],
				'value'  => $e['value'],
				'label'  => $label,
			),
			'post',
			get_current_user_id()
		);
		$ok = true;
		switch ( $e['action'] ) {
			case 'draft':
			case 'private':
			case 'archive':
				$status = 'archive' === $e['action'] ? Lekhana_Statuses::ARCHIVED : $e['action'];
				$r      = wp_update_post(
					array(
						'ID'          => $post_id,
						'post_status' => $status,
					),
					true
				);
				$ok     = ! is_wp_error( $r );
				break;
			case 'trash':
				$ok = (bool) wp_trash_post( $post_id );
				break;
			case 'delete':
				$ok = (bool) wp_delete_post( $post_id, true );
				break;
			case 'add_category':
				$ok = ! is_wp_error( wp_set_post_terms( $post_id, array( (int) $e['value'] ), 'category', true ) );
				break;
			case 'set_category':
				$ok = ! is_wp_error( wp_set_post_terms( $post_id, array( (int) $e['value'] ), 'category', false ) );
				break;
			case 'remove_category':
				$ok = ! is_wp_error( wp_remove_object_terms( $post_id, array( (int) $e['value'] ), 'category' ) );
				break;
			case 'add_tag':
				$ok = ! is_wp_error( wp_set_post_terms( $post_id, array( $e['value'] ), 'post_tag', true ) );
				break;
			case 'unstick':
				unstick_post( $post_id );
				break;
			case 'layout':
				update_post_meta( $post_id, '_lekhana_layout', $e['value'] );
				break;
			default:
				/**
				 * Run a custom expiry action. Return true when done.
				 *
				 * @param bool    $ok   Result.
				 * @param array   $e    Expiry (time, action, value).
				 * @param WP_Post $post Post.
				 */
				$ok = (bool) apply_filters( 'lekhana_expire_run', false, $e, $post );
		}
		Lekhana_Activity_Tracker::$via = $prev;
		/**
		 * A post expired.
		 *
		 * @param int   $post_id Post.
		 * @param array $e       Expiry.
		 * @param bool  $ok      Whether it worked.
		 */
		do_action( 'lekhana_post_expired', $post_id, $e, $ok );
		return $ok;
	}

	/**
	 * Expiry box in the post editor (classic and block editor).
	 *
	 * @param string  $post_type Post type.
	 * @param WP_Post $post      Post.
	 */
	public static function meta_box( $post_type, $post = null ) {
		if ( ! $post instanceof WP_Post || ! in_array( $post_type, Lekhana_Settings::post_types(), true ) ) {
			return;
		}
		add_meta_box( 'lekhana-expire', __( 'Expiry', 'lekhana-blog-manager' ), array( __CLASS__, 'render_box' ), $post_type, 'side', 'default' );
	}

	/**
	 * Print the Expiry box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_box( $post ) {
		$e       = self::get( $post->ID );
		$actions = self::actions();
		$cats    = is_object_in_taxonomy( $post->post_type, 'category' ) ? get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'number'     => 500,
			)
		) : array();
		wp_nonce_field( 'lekhana_expire_box', 'lekhana_expire_nonce' );
		$kind = $e && isset( $actions[ $e['action'] ] ) ? $actions[ $e['action'] ]['value'] : '';
		?>
		<div class="lekhana-expire-box">
			<p style="margin-top:0">
				<label for="lekhana-expire-dt"><?php esc_html_e( 'On this date and time', 'lekhana-blog-manager' ); ?></label><br />
				<input type="datetime-local" id="lekhana-expire-dt" name="lekhana_expire[datetime]" value="<?php echo esc_attr( $e ? wp_date( 'Y-m-d\TH:i', $e['time'] ) : '' ); ?>" style="width:100%" />
			</p>
			<p>
				<label for="lekhana-expire-action"><?php esc_html_e( 'Do this', 'lekhana-blog-manager' ); ?></label><br />
				<select id="lekhana-expire-action" name="lekhana_expire[action]" style="width:100%">
					<?php foreach ( $actions as $k => $a ) : ?>
						<?php
						if ( 'category' === $a['value'] && ! $cats ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( $k ); ?>" data-value="<?php echo esc_attr( $a['value'] ); ?>" <?php selected( $e ? $e['action'] : 'draft', $k ); ?>><?php echo esc_html( $a['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="lekhana-expire-value" data-kind="category" <?php echo 'category' === $kind ? '' : 'hidden'; ?>>
				<select name="lekhana_expire[value_category]" style="width:100%">
					<?php foreach ( (array) $cats as $t ) : ?>
						<option value="<?php echo esc_attr( $t->term_id ); ?>" <?php selected( $e && 'category' === $kind ? (int) $e['value'] : 0, $t->term_id ); ?>><?php echo esc_html( $t->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="lekhana-expire-value" data-kind="tag" <?php echo 'tag' === $kind ? '' : 'hidden'; ?>>
				<input type="text" name="lekhana_expire[value_tag]" value="<?php echo esc_attr( $e && 'tag' === $kind ? $e['value'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Tag name', 'lekhana-blog-manager' ); ?>" style="width:100%" />
			</p>
			<p class="lekhana-expire-value" data-kind="layout" <?php echo 'layout' === $kind ? '' : 'hidden'; ?>>
				<select name="lekhana_expire[value_layout]" style="width:100%">
					<?php foreach ( Lekhana_Layouts::single() as $k => $l ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $e && 'layout' === $kind ? $e['value'] : '', $k ); ?>><?php echo esc_html( $l['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="description" style="margin-bottom:0">
				<?php
				if ( $e ) {
					/* translators: %s: time span like "3 days". */
					echo esc_html( $e['time'] > time() ? sprintf( __( 'Expires in %s.', 'lekhana-blog-manager' ), human_time_diff( $e['time'] ) ) : __( 'Due now – it will be processed within a few minutes.', 'lekhana-blog-manager' ) );
				} else {
					esc_html_e( 'Leave the date empty to keep this post as it is.', 'lekhana-blog-manager' );
				}
				?>
			</p>
		</div>
		<?php
		wp_print_inline_script_tag( '(function(){var s=document.getElementById("lekhana-expire-action");if(!s){return;}function u(){var k=s.options[s.selectedIndex].getAttribute("data-value");document.querySelectorAll(".lekhana-expire-value").forEach(function(p){p.hidden=p.getAttribute("data-kind")!==k;});}s.addEventListener("change",u);u();})();' );
	}

	/**
	 * Save the Expiry box.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function save_box( $post_id, $post ) {
		if ( ! isset( $_POST['lekhana_expire_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lekhana_expire_nonce'] ) ), 'lekhana_expire_box' ) ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['lekhana_expire'] ) && is_array( $_POST['lekhana_expire'] ) ? map_deep( wp_unslash( $_POST['lekhana_expire'] ), 'sanitize_text_field' ) : array();
		$e  = self::from_input( $in );
		if ( null === $e ) {
			if ( self::get( $post_id ) ) {
				self::set( $post_id, 0 );
			}
			return;
		}
		if ( false === $e ) {
			return;
		}
		$actions = self::actions();
		$kind    = $actions[ $e['action'] ]['value'];
		$value   = '' !== $kind && isset( $in[ 'value_' . $kind ] ) ? $in[ 'value_' . $kind ] : '';
		$old     = self::get( $post_id );
		if ( $old && $old['time'] === $e['time'] && $old['action'] === $e['action'] && $old['value'] === (string) $value ) {
			return;
		}
		self::set( $post_id, $e['time'], $e['action'], $value );
	}
}
