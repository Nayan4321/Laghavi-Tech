<?php
/**
 * CSV export of the comments that match the dashboard's current filters, with chosen columns.
 * Streams in chunks of 500 so large sites don't run out of memory.
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Export.
 */
class MTDP_Export {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_mtdp_export', array( __CLASS__, 'download' ) );
	}

	/**
	 * Available columns: key => [label, default on].
	 *
	 * @return array
	 */
	public static function columns() {
		$cols = array(
			'id'       => array( __( 'ID', 'matam-discussion-pro' ), 1 ),
			'date'     => array( __( 'Date', 'matam-discussion-pro' ), 1 ),
			'status'   => array( __( 'Status', 'matam-discussion-pro' ), 1 ),
			'author'   => array( __( 'Name', 'matam-discussion-pro' ), 1 ),
			'email'    => array( __( 'Email', 'matam-discussion-pro' ), 1 ),
			'url'      => array( __( 'Website', 'matam-discussion-pro' ), 0 ),
			'ip'       => array( __( 'IP address', 'matam-discussion-pro' ), 0 ),
			'agent'    => array( __( 'Browser', 'matam-discussion-pro' ), 0 ),
			'content'  => array( __( 'Comment', 'matam-discussion-pro' ), 1 ),
			'post'     => array( __( 'Article', 'matam-discussion-pro' ), 1 ),
			'post_url' => array( __( 'Article address', 'matam-discussion-pro' ), 0 ),
			'link'     => array( __( 'Comment link', 'matam-discussion-pro' ), 0 ),
			'parent'   => array( __( 'Reply to (ID)', 'matam-discussion-pro' ), 0 ),
			'type'     => array( __( 'Type', 'matam-discussion-pro' ), 0 ),
			'trust'    => array( __( 'Trust score', 'matam-discussion-pro' ), 1 ),
			'spam'     => array( __( 'Spam score', 'matam-discussion-pro' ), 0 ),
			'toxicity' => array( __( 'Hurtful language %', 'matam-discussion-pro' ), 0 ),
			'flags'    => array( __( 'Protection notes', 'matam-discussion-pro' ), 0 ),
			'stage'    => array( __( 'Stage', 'matam-discussion-pro' ), 1 ),
			'assignee' => array( __( 'Assigned to', 'matam-discussion-pro' ), 0 ),
			'review'   => array( __( 'Review on', 'matam-discussion-pro' ), 0 ),
			'notes'    => array( __( 'Private notes', 'matam-discussion-pro' ), 0 ),
			'votes'    => array( __( 'Votes', 'matam-discussion-pro' ), 0 ),
			'pinned'   => array( __( 'Pinned', 'matam-discussion-pro' ), 0 ),
			'featured' => array( __( 'Featured', 'matam-discussion-pro' ), 0 ),
		);
		/**
		 * Export columns: key => [label, on by default]. Fill extra ones with the
		 * "mtdp_export_value" filter ( $value, $key, WP_Comment $c ).
		 *
		 * @param array $cols Columns.
		 */
		return (array) apply_filters( 'mtdp_export_columns', $cols );
	}

	/**
	 * The export modal on the dashboard (keeps the current filters).
	 *
	 * @param array $f Filters.
	 */
	public static function modal( $f ) {
		?>
		<div class="matam-modal" id="moderation-export">
			<form class="matam-modal__box" method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" role="dialog" aria-modal="true" aria-labelledby="moderation-export-title">
				<input type="hidden" name="action" value="mtdp_export" />
				<?php wp_nonce_field( 'mtdp_export', '_mtdpnonce', false ); ?>
				<?php
				foreach ( $f as $k => $v ) :
					if ( 'paged' === $k || 'per_page' === $k || '' === (string) $v || 0 === $v ) {
						continue;
					}
					?>
					<input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>" />
				<?php endforeach; ?>
				<div class="matam-modal__head"><h2 id="moderation-export-title"><?php esc_html_e( 'Export comments to CSV', 'matam-discussion-pro' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-discussion-pro' ); ?>">×</button></div>
				<div class="matam-modal__body">
					<p><?php esc_html_e( 'Exports every comment that matches the tab and filters you see now (all pages). Choose the columns:', 'matam-discussion-pro' ); ?></p>
					<div class="matam-checks moderation-exportcols">
						<?php foreach ( self::columns() as $k => $c ) : ?>
							<label><input type="checkbox" name="cols[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( ! empty( $c[1] ) ); ?> /> <?php echo esc_html( $c[0] ); ?></label>
						<?php endforeach; ?>
					</div>
					<p class="matam-help"><?php esc_html_e( 'The file opens in Excel, Numbers and Google Sheets. It may hold email and IP addresses: keep it private.', 'matam-discussion-pro' ); ?></p>
				</div>
				<div class="matam-modal__foot"><button type="button" class="button" data-matam-close><?php esc_html_e( 'Cancel', 'matam-discussion-pro' ); ?></button><button type="submit" class="button button-primary"><?php esc_html_e( 'Download CSV', 'matam-discussion-pro' ); ?></button></div>
			</form>
		</div>
		<?php
	}

	/**
	 * Make a cell safe for spreadsheets (no formulas).
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function cell( $v ) {
		$v = (string) $v;
		if ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! is_numeric( $v ) ) {
			$v = "'" . $v;
		}
		return $v;
	}

	/**
	 * Value of one column.
	 *
	 * @param string     $key Column.
	 * @param WP_Comment $c   Comment.
	 * @return string
	 */
	public static function value( $key, $c ) {
		$id = (int) $c->comment_ID;
		switch ( $key ) {
			case 'id':
				return (string) $id;
			case 'date':
				return $c->comment_date;
			case 'status':
				return MTDP_Comment_Log::status_label( $c->comment_approved );
			case 'author':
				return $c->comment_author;
			case 'email':
				return $c->comment_author_email;
			case 'url':
				return $c->comment_author_url;
			case 'ip':
				return $c->comment_author_IP;
			case 'agent':
				return $c->comment_agent;
			case 'content':
				return wp_strip_all_tags( $c->comment_content );
			case 'post':
				return get_the_title( $c->comment_post_ID );
			case 'post_url':
				return (string) get_permalink( $c->comment_post_ID );
			case 'link':
				return '1' === (string) $c->comment_approved ? get_comment_link( $c ) : '';
			case 'parent':
				return $c->comment_parent ? (string) $c->comment_parent : '';
			case 'type':
				return '' !== $c->comment_type ? $c->comment_type : 'comment';
			case 'trust':
				return (string) get_comment_meta( $id, '_mtdp_trust', true );
			case 'spam':
				return (string) get_comment_meta( $id, '_mtdp_spam', true );
			case 'toxicity':
				$t = get_comment_meta( $id, '_mtdp_toxicity', true );
				return '' === $t ? '' : (string) round( (float) $t * 100 );
			case 'flags':
				$f = get_comment_meta( $id, '_mtdp_flags', true );
				return is_array( $f ) ? implode( '; ', wp_list_pluck( $f, 'label' ) ) : '';
			case 'stage':
				$s = MTDP_Stages::get( (string) get_comment_meta( $id, '_mtdp_stage', true ) );
				return $s ? $s['label'] : '';
			case 'assignee':
				$u = get_userdata( (int) get_comment_meta( $id, '_mtdp_assignee', true ) );
				return $u ? $u->display_name : '';
			case 'review':
				$r = (int) get_comment_meta( $id, '_mtdp_review_at', true );
				return $r ? wp_date( 'Y-m-d H:i', $r ) : '';
			case 'notes':
				$n = get_comment_meta( $id, '_mtdp_note', true );
				return is_array( $n ) ? implode( ' | ', wp_list_pluck( $n, 'text' ) ) : '';
			case 'votes':
				return (string) get_comment_meta( $id, '_mtdp_score', true );
			case 'pinned':
				return get_comment_meta( $id, '_mtdp_pinned', true ) ? '1' : '';
			case 'featured':
				return get_comment_meta( $id, '_mtdp_featured', true ) ? '1' : '';
		}
		/**
		 * Value of a custom export column.
		 *
		 * @param string     $value Value.
		 * @param string     $key   Column.
		 * @param WP_Comment $c     Comment.
		 */
		return (string) apply_filters( 'mtdp_export_value', '', $key, $c );
	}

	/**
	 * Send the file.
	 */
	public static function download() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'matam-discussion-pro' ), 403 );
		}
		check_admin_referer( 'mtdp_export', '_mtdpnonce' );
		$all  = self::columns();
		$cols = isset( $_GET['cols'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_GET['cols'] ) ) : array();
		$cols = array_values( array_intersect( $cols, array_keys( $all ) ) );
		if ( ! $cols ) {
			$cols = array_keys(
				array_filter(
					$all,
					static function ( $c ) {
						return ! empty( $c[1] );
					}
				)
			);
		}
		$f = MTDP_Moderation::request_filters();

		$args           = MTDP_Moderation::query_args( $f, false );
		$args['fields'] = 'ids';
		$args['number'] = 100000;
		$q              = new WP_Comment_Query();
		$ids            = array_map( 'intval', (array) $q->query( $args ) );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="comments-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming the download to the browser.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 marker so Excel reads accents correctly.
		$head = array();
		foreach ( $cols as $k ) {
			$head[] = $all[ $k ][0];
		}
		fputcsv( $out, $head );
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			update_meta_cache( 'comment', $chunk );
			_prime_comment_caches( $chunk, false );
			foreach ( $chunk as $id ) {
				$c = get_comment( $id );
				if ( ! $c ) {
					continue;
				}
				$row = array();
				foreach ( $cols as $k ) {
					$row[] = self::cell( self::value( $k, $c ) );
				}
				fputcsv( $out, $row );
			}
			wp_cache_flush_runtime();
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the output stream.
		if ( class_exists( 'MTDP_Comment_Log' ) ) {
			MTDP_Comment_Log::add( 0, 'exported', array( 'count' => count( $ids ) ) );
		}
		exit;
	}
}
