<?php
/**
 * Revisions: a screen that lists a post's revisions (author, time, size change), compares any two
 * side by side (title, content, excerpt and custom fields) and restores a whole revision or only its
 * title, content or excerpt. Custom fields are kept with each revision (WordPress keeps only text).
 *
 * Revision meta: _mtbp_rev_meta (the post's fields when the revision was made).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Revisions.
 */
class MTBP_Revisions {

	const SLUG = 'matam-revisions';
	const META = '_mtbp_rev_meta';

	/**
	 * Revisions made during this request: revision ID => post ID.
	 *
	 * @var array
	 */
	private static $made = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( '_wp_put_post_revision', array( __CLASS__, 'remember' ), 10, 2 );
		add_action( 'wp_after_insert_post', array( __CLASS__, 'store_meta' ), 30 );
		add_action( 'shutdown', array( __CLASS__, 'store_all' ) );
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_post_mtbp_restore_revision', array( __CLASS__, 'handle_restore' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_filter( 'matam_messages', array( __CLASS__, 'messages' ) );
	}

	/**
	 * A revision was made.
	 *
	 * @param int $revision_id Revision.
	 * @param int $post_id     Post.
	 */
	public static function remember( $revision_id, $post_id = 0 ) {
		if ( ! $post_id ) {
			$rev     = get_post( $revision_id );
			$post_id = $rev ? (int) $rev->post_parent : 0;
		}
		if ( $post_id ) {
			self::$made[ (int) $revision_id ] = (int) $post_id;
		}
	}

	/**
	 * Fields of a post worth keeping with a revision.
	 *
	 * @param int $post_id Post.
	 * @return array
	 */
	public static function fields( $post_id ) {
		if ( class_exists( 'MTBP_Snapshots' ) ) {
			return MTBP_Snapshots::meta_for( $post_id );
		}
		$out = array();
		foreach ( (array) get_post_meta( $post_id ) as $k => $v ) {
			if ( '_' !== substr( $k, 0, 1 ) || in_array( $k, array( '_thumbnail_id', '_matam_layout' ), true ) ) {
				$out[ $k ] = maybe_unserialize( $v[0] );
			}
		}
		return $out;
	}

	/**
	 * After the post and its fields are saved: keep the fields with the new revision.
	 *
	 * @param int $post_id Post.
	 */
	public static function store_meta( $post_id ) {
		foreach ( self::$made as $rev => $pid ) {
			if ( $pid === (int) $post_id ) {
				update_metadata( 'post', $rev, self::META, wp_slash( self::fields( $pid ) ) );
				unset( self::$made[ $rev ] );
			}
		}
	}

	/**
	 * Anything left (fields saved after the post, as the block editor does).
	 */
	public static function store_all() {
		foreach ( self::$made as $rev => $pid ) {
			update_metadata( 'post', $rev, self::META, wp_slash( self::fields( $pid ) ) );
		}
		self::$made = array();
	}

	/**
	 * Fields of a revision (or of the post itself).
	 *
	 * @param WP_Post $rev Revision or post.
	 * @return array|null Null when not known.
	 */
	public static function rev_fields( $rev ) {
		if ( 'revision' !== $rev->post_type ) {
			return self::fields( $rev->ID );
		}
		$m = get_metadata( 'post', $rev->ID, self::META, true );
		return is_array( $m ) ? $m : null;
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Matam_Admin::add_page( self::SLUG, __( 'Revisions', 'matam-blogger-pro' ), __( 'Revisions', 'matam-blogger-pro' ), 'edit_posts', array( __CLASS__, 'page' ), 82 );
	}

	/**
	 * Row action.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( in_array( $post->post_type, MTBP_Statuses::post_types(), true ) && current_user_can( 'edit_post', $post->ID ) && 'trash' !== $post->post_status && wp_revisions_enabled( $post ) ) {
			$actions['mtbp_revisions'] = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&post=' . $post->ID ) ) . '">' . esc_html__( 'Compare revisions', 'matam-blogger-pro' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Messages.
	 *
	 * @param array $m Messages.
	 * @return array
	 */
	public static function messages( $m ) {
		$m['rev_restored'] = __( 'Revision restored. The previous text is kept as a revision too.', 'matam-blogger-pro' );
		return $m;
	}

	/**
	 * The screen.
	 */
	public static function page() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen.
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		echo '<div class="wrap matam-wrap mtbp-revisions-wrap">';
		if ( ! $post_id ) {
			Matam_Admin::header( __( 'Revisions', 'matam-blogger-pro' ), __( 'Compare any two saved revisions of a post side by side and restore what you need.', 'matam-blogger-pro' ) );
			self::overview( isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '' );
			echo '</div>';
			return;
		}
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Sorry, you are not allowed to see this post.', 'matam-blogger-pro' ) . '</p></div></div>';
			return;
		}
		$revs    = wp_get_post_revisions( $post_id, array( 'order' => 'DESC' ) );
		$all     = array_merge( array( $post ), array_values( $revs ) );
		$ids     = wp_list_pluck( $all, 'ID' );
		$to      = isset( $_GET['to'] ) ? absint( $_GET['to'] ) : $post_id;
		// By default compare with the newest revision that differs from the post (the newest one is
		// usually the same text as the post).
		$default = isset( $all[1] ) ? $all[1]->ID : $post_id;
		foreach ( $revs as $r ) {
			if ( $r->post_content !== $post->post_content || $r->post_title !== $post->post_title || $r->post_excerpt !== $post->post_excerpt ) {
				$default = $r->ID;
				break;
			}
		}
		$from = isset( $_GET['from'] ) ? absint( $_GET['from'] ) : $default;
		// phpcs:enable
		if ( ! in_array( $to, $ids, true ) ) {
			$to = $post_id;
		}
		if ( ! in_array( $from, $ids, true ) ) {
			$from = $default;
		}
		$actions = '<a class="button" href="' . esc_url( get_edit_post_link( $post_id ) ) . '">' . esc_html__( 'Edit post', 'matam-blogger-pro' ) . '</a>';
		if ( class_exists( 'MTBP_Snapshots' ) ) {
			$actions .= ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=matam-versions&post=' . $post_id ) ) . '">' . esc_html__( 'Versions and design', 'matam-blogger-pro' ) . '</a>';
		}
		$actions .= ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'All posts', 'matam-blogger-pro' ) . '</a>';
		/* translators: %s: post title. */
		Matam_Admin::header( sprintf( __( 'Revisions of “%s”', 'matam-blogger-pro' ), get_the_title( $post ) ), __( 'Choose an older and a newer revision, then compare.', 'matam-blogger-pro' ), $actions );
		if ( ! $revs ) {
			echo '<div class="matam-card matam-empty"><p>' . esc_html__( 'This post has no revisions yet. They are made each time it is saved with changes.', 'matam-blogger-pro' ) . '</p></div></div>';
			return;
		}
		?>
		<form method="get" class="matam-card matam-card--flush">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<input type="hidden" name="post" value="<?php echo esc_attr( $post_id ); ?>" />
			<table class="matam-table mtbp-rev-table">
				<thead><tr><th><?php esc_html_e( 'Old', 'matam-blogger-pro' ); ?></th><th><?php esc_html_e( 'New', 'matam-blogger-pro' ); ?></th><th><?php esc_html_e( 'Revision', 'matam-blogger-pro' ); ?></th><th><?php esc_html_e( 'Author', 'matam-blogger-pro' ); ?></th><th><?php esc_html_e( 'Size', 'matam-blogger-pro' ); ?></th><th><?php esc_html_e( 'Change', 'matam-blogger-pro' ); ?></th></tr></thead>
				<tbody>
				<?php
				$count = count( $all );
				foreach ( $all as $i => $r ) :
					$size  = strlen( wp_strip_all_tags( $r->post_content ) );
					$prev  = isset( $all[ $i + 1 ] ) ? strlen( wp_strip_all_tags( $all[ $i + 1 ]->post_content ) ) : null;
					$delta = null === $prev ? null : $size - $prev;
					$u     = get_userdata( (int) $r->post_author );
					$label = $r->ID === $post_id ? __( 'Current', 'matam-blogger-pro' ) : ( wp_is_post_autosave( $r ) ? __( 'Autosave', 'matam-blogger-pro' ) : __( 'Revision', 'matam-blogger-pro' ) );
					?>
					<tr>
						<td><input type="radio" name="from" value="<?php echo esc_attr( $r->ID ); ?>" <?php checked( $from, $r->ID ); ?> aria-label="<?php esc_attr_e( 'Old', 'matam-blogger-pro' ); ?>" /></td>
						<td><input type="radio" name="to" value="<?php echo esc_attr( $r->ID ); ?>" <?php checked( $to, $r->ID ); ?> aria-label="<?php esc_attr_e( 'New', 'matam-blogger-pro' ); ?>" /></td>
						<td><strong><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $r->post_modified ) ); ?></strong> <span class="matam-badge <?php echo $r->ID === $post_id ? 'matam-badge--ok' : ( wp_is_post_autosave( $r ) ? 'matam-badge--warn' : '' ); ?>"><?php echo esc_html( $label ); ?></span>
							<br /><span class="matam-muted"><?php echo esc_html( wp_html_excerpt( $r->post_title, 80, '…' ) ); ?></span></td>
						<td><?php echo get_avatar( (int) $r->post_author, 20, '', '', array( 'style' => 'border-radius:50%;vertical-align:middle' ) ); ?> <?php echo $u ? esc_html( $u->display_name ) : ''; ?></td>
						<td>
						<?php
						/* translators: %s: number of characters. */
						echo esc_html( sprintf( __( '%s characters', 'matam-blogger-pro' ), number_format_i18n( $size ) ) );
						?>
						</td>
						<td>
							<?php if ( null === $delta ) : ?>
								<span class="matam-muted">–</span>
							<?php else : ?>
								<span class="<?php echo $delta >= 0 ? 'mtbp-delta-plus' : 'mtbp-delta-minus'; ?>"><?php echo esc_html( ( $delta >= 0 ? '+' : '−' ) . number_format_i18n( abs( $delta ) ) ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p style="padding:0 16px 8px"><button type="submit" class="button button-primary"><?php esc_html_e( 'Compare', 'matam-blogger-pro' ); ?></button> <span class="matam-muted">
			<?php
			/* translators: %d: number of revisions. */
			echo esc_html( sprintf( _n( '%d revision', '%d revisions', $count - 1, 'matam-blogger-pro' ), $count - 1 ) );
			?>
			</span></p>
		</form>
		<?php
		self::compare( $post, get_post( $from ), get_post( $to ) );
		echo '</div>';
	}

	/**
	 * Recently changed posts with revisions.
	 *
	 * @param string $search Search.
	 */
	private static function overview( $search ) {
		$q = new WP_Query(
			array(
				'post_type'      => MTBP_Statuses::post_types(),
				'post_status'    => array_keys( MTBP_Statuses::stages() ),
				'posts_per_page' => 40,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				's'              => $search,
				'no_found_rows'  => true,
			)
		);
		?>
		<form method="get" class="matam-toolbar">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<label class="screen-reader-text" for="mtbp-rev-s"><?php esc_html_e( 'Search posts', 'matam-blogger-pro' ); ?></label>
			<input type="search" id="mtbp-rev-s" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search posts…', 'matam-blogger-pro' ); ?>" />
			<button class="button"><?php esc_html_e( 'Search', 'matam-blogger-pro' ); ?></button>
		</form>
		<div class="matam-card matam-card--flush">
			<table class="matam-table">
				<thead><tr><th><?php esc_html_e( 'Post', 'matam-blogger-pro' ); ?></th><th><?php esc_html_e( 'Status', 'matam-blogger-pro' ); ?></th><th><?php esc_html_e( 'Revisions', 'matam-blogger-pro' ); ?></th><th><?php esc_html_e( 'Last change', 'matam-blogger-pro' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $q->posts as $p ) : ?>
					<?php
					if ( ! current_user_can( 'edit_post', $p->ID ) ) {
						continue;
					}
					$n = count( wp_get_post_revisions( $p->ID, array( 'fields' => 'ids' ) ) );
					?>
					<tr>
						<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&post=' . $p->ID ) ); ?>"><strong><?php echo esc_html( get_the_title( $p ) ); ?></strong></a></td>
						<td><span class="matam-badge" style="background:<?php echo esc_attr( MTBP_Statuses::color( $p->post_status ) ); ?>22;color:<?php echo esc_attr( MTBP_Statuses::color( $p->post_status ) ); ?>"><?php echo esc_html( MTBP_Statuses::label( $p->post_status ) ); ?></span></td>
						<td><?php echo esc_html( number_format_i18n( $n ) ); ?></td>
						<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $p->post_modified ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $q->posts ) : ?>
					<tr><td colspan="4" class="matam-empty"><?php esc_html_e( 'No posts found.', 'matam-blogger-pro' ); ?></td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Side-by-side comparison and restore buttons.
	 *
	 * @param WP_Post $post Post.
	 * @param WP_Post $a    Older.
	 * @param WP_Post $b    Newer.
	 */
	private static function compare( $post, $a, $b ) {
		if ( ! $a || ! $b ) {
			return;
		}
		$label = static function ( $r ) use ( $post ) {
			$when = mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $r->post_modified );
			return $r->ID === $post->ID ? __( 'Current', 'matam-blogger-pro' ) . ' – ' . $when : $when;
		};
		$diff  = static function ( $l, $r ) use ( $a, $b, $label ) {
			$html = wp_text_diff(
				(string) $l,
				(string) $r,
				array(
					'title_left'      => $label( $a ),
					'title_right'     => $label( $b ),
					'show_split_view' => true,
				)
			);
			return $html ? $html : '<p class="mtbp-diff-same">' . esc_html__( 'No change.', 'matam-blogger-pro' ) . '</p>';
		};
		$fa    = self::rev_fields( $a );
		$fb    = self::rev_fields( $b );
		?>
		<div class="matam-card mtbp-diff">
			<?php if ( $a->ID === $b->ID ) : ?>
				<p class="matam-muted"><?php esc_html_e( 'You picked the same revision twice. Choose two different ones.', 'matam-blogger-pro' ); ?></p>
			<?php endif; ?>
			<h3><?php esc_html_e( 'Title', 'matam-blogger-pro' ); ?></h3>
			<?php echo $diff( $a->post_title, $b->post_title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_text_diff() escapes. ?>
			<h3><?php esc_html_e( 'Content', 'matam-blogger-pro' ); ?></h3>
			<?php echo $diff( $a->post_content, $b->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<h3><?php esc_html_e( 'Excerpt', 'matam-blogger-pro' ); ?></h3>
			<?php echo $diff( $a->post_excerpt, $b->post_excerpt ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<h3><?php esc_html_e( 'Custom fields', 'matam-blogger-pro' ); ?></h3>
			<?php
			if ( null === $fa || null === $fb ) {
				echo '<p class="matam-muted">' . esc_html__( 'Fields are kept with revisions made since Matam Blogger Pro was activated.', 'matam-blogger-pro' ) . '</p>';
			} else {
				$rows = '';
				foreach ( array_unique( array_merge( array_keys( $fa ), array_keys( $fb ) ) ) as $k ) {
					$o = isset( $fa[ $k ] ) ? ( is_scalar( $fa[ $k ] ) ? (string) $fa[ $k ] : wp_json_encode( $fa[ $k ] ) ) : '';
					$n = isset( $fb[ $k ] ) ? ( is_scalar( $fb[ $k ] ) ? (string) $fb[ $k ] : wp_json_encode( $fb[ $k ] ) ) : '';
					if ( $o !== $n ) {
						$rows .= '<tr><th>' . esc_html( $k ) . '</th><td class="is-old">' . esc_html( $o ) . '</td><td class="is-new">' . esc_html( $n ) . '</td></tr>';
					}
				}
				echo '' === $rows ? '<p class="mtbp-diff-same">' . esc_html__( 'No change.', 'matam-blogger-pro' ) . '</p>' : '<table class="mtbp-kv"><tbody>' . $rows . '</tbody></table>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
			}
			?>
		</div>
		<?php
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		$choices = array();
		foreach ( array( $a, $b ) as $r ) {
			if ( $r->ID !== $post->ID ) {
				$choices[ $r->ID ] = $label( $r );
			}
		}
		if ( ! $choices ) {
			return;
		}
		?>
		<div class="matam-card">
			<h2><?php esc_html_e( 'Restore', 'matam-blogger-pro' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="matam-row">
				<?php wp_nonce_field( 'mtbp_restore_revision_' . $post->ID ); ?>
				<input type="hidden" name="action" value="mtbp_restore_revision" />
				<input type="hidden" name="post" value="<?php echo esc_attr( $post->ID ); ?>" />
				<label class="screen-reader-text" for="mtbp-rev-pick"><?php esc_html_e( 'Revision', 'matam-blogger-pro' ); ?></label>
				<select name="revision" id="mtbp-rev-pick">
					<?php foreach ( $choices as $id => $text ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $text ); ?></option>
					<?php endforeach; ?>
				</select>
				<label class="screen-reader-text" for="mtbp-rev-what"><?php esc_html_e( 'What', 'matam-blogger-pro' ); ?></label>
				<select name="what" id="mtbp-rev-what">
					<option value="all"><?php esc_html_e( 'Everything (text and fields)', 'matam-blogger-pro' ); ?></option>
					<option value="title"><?php esc_html_e( 'Only the title', 'matam-blogger-pro' ); ?></option>
					<option value="content"><?php esc_html_e( 'Only the content', 'matam-blogger-pro' ); ?></option>
					<option value="excerpt"><?php esc_html_e( 'Only the excerpt', 'matam-blogger-pro' ); ?></option>
				</select>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Restore', 'matam-blogger-pro' ); ?></button>
			</form>
		</div>
		<?php
	}

	/**
	 * Restore a revision, or one part of it.
	 *
	 * @param int    $post_id Post.
	 * @param int    $rev_id  Revision.
	 * @param string $what    all, title, content or excerpt.
	 * @return true|WP_Error
	 */
	public static function restore( $post_id, $rev_id, $what = 'all' ) {
		$rev = wp_get_post_revision( $rev_id );
		if ( ! $rev || (int) $rev->post_parent !== (int) $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'mtbp_rev', __( 'That revision was not found.', 'matam-blogger-pro' ) );
		}
		if ( 'all' === $what ) {
			$fields = self::rev_fields( $rev );
			$res    = wp_restore_post_revision( $rev_id );
			if ( ! $res ) {
				return new WP_Error( 'mtbp_rev', __( 'The revision could not be restored.', 'matam-blogger-pro' ) );
			}
			if ( is_array( $fields ) ) {
				$now = self::fields( $post_id );
				foreach ( array_unique( array_merge( array_keys( $fields ), array_keys( $now ) ) ) as $k ) {
					if ( array_key_exists( $k, $fields ) ) {
						update_post_meta( $post_id, $k, wp_slash( $fields[ $k ] ) );
					} else {
						delete_post_meta( $post_id, $k );
					}
				}
			}
		} else {
			$map = array(
				'title'   => 'post_title',
				'content' => 'post_content',
				'excerpt' => 'post_excerpt',
			);
			if ( ! isset( $map[ $what ] ) ) {
				return new WP_Error( 'mtbp_rev', __( 'Unknown part.', 'matam-blogger-pro' ) );
			}
			$res = wp_update_post(
				wp_slash(
					array(
						'ID'          => $post_id,
						$map[ $what ] => $rev->{$map[ $what ]},
					)
				),
				true
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}
		if ( class_exists( 'Matam_Activity' ) ) {
			Matam_Activity::log(
				$post_id,
				'revision_restored',
				array(
					'revision' => $rev_id,
					'part'     => $what,
				)
			);
		}
		return true;
	}

	/**
	 * Restore form.
	 */
	public static function handle_restore() {
		$post_id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		check_admin_referer( 'mtbp_restore_revision_' . $post_id );
		$rev  = isset( $_POST['revision'] ) ? absint( $_POST['revision'] ) : 0;
		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : 'all';
		$res  = self::restore( $post_id, $rev, $what );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&post=' . $post_id . '&matam_msg=' . ( is_wp_error( $res ) ? 'error' : 'rev_restored' ) ) );
		exit;
	}
}
