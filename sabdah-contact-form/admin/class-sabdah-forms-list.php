<?php
/**
 * Forms list screen: filters, search, bulk actions, active switch, row actions and counts.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Forms list.
 */
class Sabdah_Forms_List {

	const PER_PAGE = 20;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'admin_post_sabdah_forms_action', array( __CLASS__, 'handle_action' ) );
		add_action( 'wp_ajax_sabdah_toggle_form', array( __CLASS__, 'ajax_toggle' ) );
	}

	/**
	 * Styles and script. The stylesheet also holds the Aarye box, so it loads on every Sabdah screen.
	 */
	public static function assets() {
		wp_register_style( 'sabdah-forms-list', SABDAH_URL . 'assets/css/forms-list.css', array( 'sabdah-admin' ), SABDAH_VERSION );
		if ( ! class_exists( 'Sabdah_Admin' ) || ! Sabdah_Admin::is_sabdah_screen() ) {
			return;
		}
		wp_enqueue_style( 'sabdah-forms-list' );
		$c = Sabdah_Admin::current();
		if ( 'sabdah' !== $c['page'] || $c['id'] ) {
			if ( 'sabdah_addons' === $c['page'] ) {
				add_thickbox();
			}
			return;
		}
		add_thickbox();
		wp_enqueue_script( 'sabdah-forms-list', SABDAH_URL . 'assets/js/forms-list.js', array(), SABDAH_VERSION, true );
		$data = array(
			'ajax'        => admin_url( 'admin-ajax.php' ),
			'toggleNonce' => wp_create_nonce( 'sabdah_toggle_form' ),
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only opens the window.
			'openNew'     => isset( $_GET['new'] ) ? 1 : 0,
			'i18n'        => array(
				'active'      => __( 'Active', 'sabdah-contact-form' ),
				'inactive'    => __( 'Inactive', 'sabdah-contact-form' ),
				'toggleError' => __( 'The form could not be changed. Please try again.', 'sabdah-contact-form' ),
				'noBulk'      => __( 'Please choose a bulk action.', 'sabdah-contact-form' ),
				'noForms'     => __( 'Please select at least one form.', 'sabdah-contact-form' ),
				'confirmDel'  => __( 'Delete the selected forms and all their entries for good? This cannot be undone.', 'sabdah-contact-form' ),
				'confirmEnt'  => __( 'Delete all entries of the selected forms? This cannot be undone.', 'sabdah-contact-form' ),
				'confirmView' => __( 'Reset the view count of the selected forms to zero?', 'sabdah-contact-form' ),
			),
		);
		if ( class_exists( 'Sabdah_New_Form' ) ) {
			$data['newForm'] = Sabdah_New_Form::script_data();
		}
		wp_localize_script( 'sabdah-forms-list', 'sabdahFormsList', $data );
	}

	/**
	 * Preview link for a form.
	 *
	 * @param int $id Form id.
	 * @return string
	 */
	public static function preview_url( $id ) {
		if ( class_exists( 'Sabdah_Preview' ) && method_exists( 'Sabdah_Preview', 'url' ) ) {
			return Sabdah_Preview::url( $id );
		}
		return add_query_arg( 'sabdah_preview', absint( $id ), home_url( '/' ) );
	}

	/**
	 * Entries link.
	 *
	 * @param int $id Form id.
	 * @return string
	 */
	public static function entries_url( $id ) {
		if ( class_exists( 'Sabdah_Entries_Admin' ) && method_exists( 'Sabdah_Entries_Admin', 'url' ) ) {
			return Sabdah_Entries_Admin::url( $id );
		}
		return Sabdah_Admin::url(
			array(
				'page' => 'sabdah_entries',
				'id'   => $id,
			)
		);
	}

	/**
	 * Link that runs one row action.
	 *
	 * @param string $do Action.
	 * @param int    $id Form id.
	 * @return string
	 */
	private static function action_url( $do, $id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'sabdah_forms_action',
					'do'     => $do,
					'ids'    => absint( $id ),
				),
				admin_url( 'admin-post.php' )
			),
			'sabdah_forms_action'
		);
	}

	/**
	 * Delete every entry of a form (all statuses).
	 *
	 * @param int $id Form id.
	 * @return int Number deleted.
	 */
	public static function delete_entries( $id ) {
		global $wpdb;
		$e = Sabdah_Install::table( 'entries' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$e} WHERE form_id = %d", $id ) );
		foreach ( $ids as $entry_id ) {
			Sabdah_Entries::delete( (int) $entry_id );
		}
		wp_cache_delete( 'sabdah_unread_total', 'sabdah' );
		return count( $ids );
	}

	/**
	 * Row and bulk actions (admin-post.php). Redirects back to the list with a message.
	 */
	public static function handle_action() {
		check_admin_referer( 'sabdah_forms_action' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sabdah-contact-form' ), '', array( 'response' => 403 ) );
		}
		// phpcs:disable WordPress.Security.NonceVerification -- Checked above with check_admin_referer().
		$which = isset( $_REQUEST['bulk_which'] ) ? sanitize_key( wp_unslash( $_REQUEST['bulk_which'] ) ) : '';
		$keys  = 'bottom' === $which ? array( 'do', 'bulk_action2', 'bulk_action' ) : array( 'do', 'bulk_action', 'bulk_action2' );
		$do    = '';
		foreach ( $keys as $key ) {
			$v = isset( $_REQUEST[ $key ] ) ? sanitize_key( wp_unslash( $_REQUEST[ $key ] ) ) : '';
			if ( '' !== $v && '-1' !== $v ) {
				$do = $v;
				break;
			}
		}
		$raw  = isset( $_REQUEST['ids'] ) ? wp_unslash( $_REQUEST['ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint below.
		$back = isset( $_REQUEST['_back'] ) ? esc_url_raw( wp_unslash( $_REQUEST['_back'] ) ) : '';
		// phpcs:enable
		$ids = array_filter( array_map( 'absint', is_array( $raw ) ? $raw : explode( ',', (string) $raw ) ) );
		$n   = 0;
		foreach ( $ids as $id ) {
			if ( ! Sabdah_Forms::exists( $id ) ) {
				continue;
			}
			switch ( $do ) {
				case 'activate':
					Sabdah_Forms::set_active( $id, true );
					break;
				case 'deactivate':
					Sabdah_Forms::set_active( $id, false );
					break;
				case 'reset_views':
					Sabdah_Forms::reset_views( $id );
					break;
				case 'delete_entries':
					self::delete_entries( $id );
					break;
				case 'trash':
					Sabdah_Forms::trash( $id );
					break;
				case 'restore':
					Sabdah_Forms::restore( $id );
					break;
				case 'delete':
					Sabdah_Forms::delete( $id );
					break;
				case 'duplicate':
					Sabdah_Forms::duplicate( $id );
					break;
				default:
					continue 2;
			}
			++$n;
		}
		wp_cache_delete( 'sabdah_unread_total', 'sabdah' );
		$url = $back && 0 === strpos( $back, admin_url() ) ? $back : Sabdah_Admin::url();
		$url = remove_query_arg( array( 'sabdah_msg', 'sabdah_n', 'new' ), $url );
		if ( $n ) {
			$url = add_query_arg(
				array(
					'sabdah_msg' => $do,
					'sabdah_n'   => $n,
				),
				$url
			);
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * AJAX: switch a form on or off.
	 */
	public static function ajax_toggle() {
		check_ajax_referer( 'sabdah_toggle_form' );
		if ( ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( null, 403 );
		}
		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$active = ! empty( $_POST['active'] );
		if ( ! $id || ! Sabdah_Forms::exists( $id ) ) {
			wp_send_json_error( null, 404 );
		}
		Sabdah_Forms::set_active( $id, $active );
		wp_send_json_success( array( 'active' => $active ? 1 : 0 ) );
	}

	/**
	 * Message after an action.
	 *
	 * @param string $do Action.
	 * @param int    $n  Count.
	 * @return string
	 */
	private static function message( $do, $n ) {
		$msgs = array(
			/* translators: %s: number of forms. */
			'activate'       => _n( '%s form is now active.', '%s forms are now active.', $n, 'sabdah-contact-form' ),
			/* translators: %s: number of forms. */
			'deactivate'     => _n( '%s form is now inactive.', '%s forms are now inactive.', $n, 'sabdah-contact-form' ),
			/* translators: %s: number of forms. */
			'reset_views'    => _n( 'Views were reset for %s form.', 'Views were reset for %s forms.', $n, 'sabdah-contact-form' ),
			/* translators: %s: number of forms. */
			'delete_entries' => _n( 'Entries were deleted for %s form.', 'Entries were deleted for %s forms.', $n, 'sabdah-contact-form' ),
			/* translators: %s: number of forms. */
			'trash'          => _n( '%s form moved to the trash.', '%s forms moved to the trash.', $n, 'sabdah-contact-form' ),
			/* translators: %s: number of forms. */
			'restore'        => _n( '%s form restored from the trash.', '%s forms restored from the trash.', $n, 'sabdah-contact-form' ),
			/* translators: %s: number of forms. */
			'delete'         => _n( '%s form deleted for good.', '%s forms deleted for good.', $n, 'sabdah-contact-form' ),
			/* translators: %s: number of forms. */
			'duplicate'      => _n( '%s form copied.', '%s forms copied.', $n, 'sabdah-contact-form' ),
		);
		return isset( $msgs[ $do ] ) ? sprintf( $msgs[ $do ], number_format_i18n( $n ) ) : '';
	}

	/**
	 * Bulk actions for a view.
	 *
	 * @param string $status Current filter.
	 * @return array
	 */
	private static function bulk_actions( $status ) {
		if ( 'trash' === $status ) {
			return array(
				'restore' => __( 'Restore', 'sabdah-contact-form' ),
				'delete'  => __( 'Delete permanently', 'sabdah-contact-form' ),
			);
		}
		return array(
			'activate'       => __( 'Mark as active', 'sabdah-contact-form' ),
			'deactivate'     => __( 'Mark as inactive', 'sabdah-contact-form' ),
			'reset_views'    => __( 'Reset views', 'sabdah-contact-form' ),
			'delete_entries' => __( 'Delete entries', 'sabdah-contact-form' ),
			'trash'          => __( 'Move to trash', 'sabdah-contact-form' ),
		);
	}

	/**
	 * Bulk action selector + Apply.
	 *
	 * @param string $status Current filter.
	 * @param string $which  top|bottom.
	 */
	private static function bulk_select( $status, $which ) {
		$name = 'top' === $which ? 'bulk_action' : 'bulk_action2';
		echo '<div class="sabdah-bulk">';
		echo '<label class="screen-reader-text" for="sabdah-' . esc_attr( $name ) . '">' . esc_html__( 'Choose a bulk action', 'sabdah-contact-form' ) . '</label>';
		echo '<select name="' . esc_attr( $name ) . '" id="sabdah-' . esc_attr( $name ) . '" data-sabdah-bulk="' . esc_attr( $which ) . '"><option value="-1">' . esc_html__( 'Bulk actions', 'sabdah-contact-form' ) . '</option>';
		foreach ( self::bulk_actions( $status ) as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<button type="submit" class="sabdah-btn sabdah-btn--ghost" name="bulk_which" value="' . esc_attr( $which ) . '">' . esc_html__( 'Apply', 'sabdah-contact-form' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Sortable column header.
	 *
	 * @param string $key     Column key.
	 * @param string $label   Label.
	 * @param string $orderby Current order by.
	 * @param string $order   Current order.
	 * @param array  $base    Base query args.
	 * @param string $class   Extra class.
	 */
	private static function th( $key, $label, $orderby, $order, $base, $class = '' ) {
		$is   = $key === $orderby;
		$next = $is && 'ASC' === $order ? 'desc' : 'asc';
		$url  = Sabdah_Admin::url(
			array_merge(
				$base,
				array(
					'orderby' => $key,
					'order'   => $next,
				)
			)
		);
		$sort = $is ? ( 'ASC' === $order ? 'ascending' : 'descending' ) : 'none';
		echo '<th scope="col" class="sabdah-col-' . esc_attr( $key ) . ' ' . esc_attr( $class ) . '" aria-sort="' . esc_attr( $sort ) . '"><a class="sabdah-sort' . ( $is ? ' is-sorted is-' . esc_attr( strtolower( $order ) ) : '' ) . '" href="' . esc_url( $url ) . '"><span>' . esc_html( $label ) . '</span><span class="sabdah-sort__icon" aria-hidden="true"></span></a></th>';
	}

	/**
	 * Screen.
	 */
	public static function render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$status  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		$status  = in_array( $status, array( 'all', 'active', 'inactive', 'trash' ), true ) ? $status : 'all';
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'title';
		$orderby = in_array( $orderby, array( 'status', 'title', 'id', 'entries', 'views', 'conversion' ), true ) ? $orderby : 'title';
		$order   = isset( $_GET['order'] ) && 'desc' === strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ) ? 'DESC' : 'ASC';
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$msg     = isset( $_GET['sabdah_msg'] ) ? sanitize_key( wp_unslash( $_GET['sabdah_msg'] ) ) : '';
		$msg_n   = isset( $_GET['sabdah_n'] ) ? absint( $_GET['sabdah_n'] ) : 0;
		// phpcs:enable

		$counts = Sabdah_Forms::status_counts();
		$rows   = Sabdah_Forms::all(
			array(
				'status'  => $status,
				'search'  => $search,
				'orderby' => in_array( $orderby, array( 'title', 'id', 'entries', 'views' ), true ) ? $orderby : 'title',
				'order'   => $order,
			)
		);
		if ( 'conversion' === $orderby || 'status' === $orderby ) {
			$key = 'conversion' === $orderby ? 'conversion' : 'is_active';
			usort(
				$rows,
				static function ( $a, $b ) use ( $key, $order ) {
					$cmp = $a[ $key ] <=> $b[ $key ];
					if ( 0 === $cmp ) {
						$cmp = strcasecmp( $a['title'], $b['title'] );
					}
					return 'DESC' === $order ? -$cmp : $cmp;
				}
			);
		}
		$total = count( $rows );
		$pages = max( 1, (int) ceil( $total / self::PER_PAGE ) );
		$paged = min( $paged, $pages );
		$rows  = array_slice( $rows, ( $paged - 1 ) * self::PER_PAGE, self::PER_PAGE );
		$base  = array_filter(
			array(
				'status' => 'all' !== $status ? $status : '',
				's'      => $search,
			)
		);
		$new   = Sabdah_Admin::url( array( 'new' => 1 ) );
		$fresh = 0 === $counts['all'] && 0 === $counts['trash'];

		Sabdah_Admin::header();
		echo '<div class="sabdah-forms">';
		echo '<div class="sabdah-forms__head"><h1 class="sabdah-forms__title">' . esc_html__( 'Forms', 'sabdah-contact-form' ) . '</h1>';
		echo '<a class="sabdah-btn" href="' . esc_url( $new ) . '" data-sabdah-new="1"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Add New', 'sabdah-contact-form' ) . '</a></div>';

		if ( '' !== $msg && $msg_n ) {
			$text = self::message( $msg, $msg_n );
			if ( '' !== $text ) {
				echo Sabdah_Admin::notice( $text, 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
			}
		}

		if ( $fresh ) {
			self::empty_state();
		} else {
			self::table( $rows, $counts, $status, $search, $orderby, $order, $paged, $pages, $total, $base );
		}

		if ( class_exists( 'Sabdah_Review' ) && method_exists( 'Sabdah_Review', 'card' ) ) {
			Sabdah_Review::card();
		}
		if ( class_exists( 'Sabdah_Aarye' ) ) {
			Sabdah_Aarye::box( 'forms' );
		}
		if ( class_exists( 'Sabdah_Recommend' ) ) {
			Sabdah_Recommend::box();
		}
		echo '</div>';
		if ( class_exists( 'Sabdah_New_Form' ) ) {
			Sabdah_New_Form::modal();
		}
		Sabdah_Admin::footer();
	}

	/**
	 * The filter links, search, bulk actions and table.
	 *
	 * @param array  $rows    Rows of this page.
	 * @param array  $counts  Status counts.
	 * @param string $status  Filter.
	 * @param string $search  Search.
	 * @param string $orderby Order by.
	 * @param string $order   Order.
	 * @param int    $paged   Page.
	 * @param int    $pages   Pages.
	 * @param int    $total   Total rows.
	 * @param array  $base    Base query args.
	 */
	private static function table( $rows, $counts, $status, $search, $orderby, $order, $paged, $pages, $total, $base ) {
		$filters = array(
			'all'      => __( 'All', 'sabdah-contact-form' ),
			'active'   => __( 'Active', 'sabdah-contact-form' ),
			'inactive' => __( 'Inactive', 'sabdah-contact-form' ),
			'trash'    => __( 'Trash', 'sabdah-contact-form' ),
		);
		echo '<div class="sabdah-forms__bar">';
		echo '<ul class="sabdah-filters" role="list">';
		foreach ( $filters as $key => $label ) {
			$url = Sabdah_Admin::url( 'all' === $key ? array() : array( 'status' => $key ) );
			$cur = $key === $status;
			echo '<li><a href="' . esc_url( $url ) . '" class="sabdah-filters__link' . ( $cur ? ' is-current' : '' ) . '"' . ( $cur ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="sabdah-filters__count">' . esc_html( number_format_i18n( $counts[ $key ] ) ) . '</span></a></li>';
		}
		echo '</ul>';
		echo '<form class="sabdah-search" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search">';
		echo '<input type="hidden" name="page" value="sabdah" />';
		if ( 'all' !== $status ) {
			echo '<input type="hidden" name="status" value="' . esc_attr( $status ) . '" />';
		}
		echo '<label class="screen-reader-text" for="sabdah-form-search">' . esc_html__( 'Search forms', 'sabdah-contact-form' ) . '</label>';
		echo '<span class="sabdah-search__field"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" id="sabdah-form-search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search forms', 'sabdah-contact-form' ) . '" /></span>';
		echo '<button type="submit" class="sabdah-btn sabdah-btn--ghost">' . esc_html__( 'Search', 'sabdah-contact-form' ) . '</button>';
		echo '</form></div>';

		if ( '' !== $search ) {
			/* translators: %s: search words. */
			echo '<p class="sabdah-forms__searching">' . esc_html( sprintf( __( 'Search results for "%s"', 'sabdah-contact-form' ), $search ) ) . ' <a class="sabdah-link" href="' . esc_url( Sabdah_Admin::url( 'all' === $status ? array() : array( 'status' => $status ) ) ) . '">' . esc_html__( 'Clear search', 'sabdah-contact-form' ) . '</a></p>';
		}

		$back = Sabdah_Admin::url(
			array_merge(
				$base,
				array(
					'orderby' => 'title' !== $orderby ? $orderby : '',
					'order'   => 'DESC' === $order ? 'desc' : '',
					'paged'   => $paged > 1 ? $paged : '',
				)
			)
		);
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="sabdah-forms__form" data-sabdah-bulk-form="1">';
		wp_nonce_field( 'sabdah_forms_action' );
		echo '<input type="hidden" name="action" value="sabdah_forms_action" />';
		echo '<input type="hidden" name="_back" value="' . esc_url( $back ) . '" />';

		echo '<div class="sabdah-tablenav">';
		self::bulk_select( $status, 'top' );
		self::pagination( $paged, $pages, $total, $base, $orderby, $order );
		echo '</div>';

		echo '<div class="sabdah-table-wrap"><table class="sabdah-table sabdah-forms-table">';
		echo '<thead><tr>';
		echo '<td class="sabdah-col-cb"><label class="screen-reader-text" for="sabdah-cb-all">' . esc_html__( 'Select all', 'sabdah-contact-form' ) . '</label><input type="checkbox" id="sabdah-cb-all" data-sabdah-check-all="1" /></td>';
		self::th( 'status', __( 'Status', 'sabdah-contact-form' ), $orderby, $order, $base );
		self::th( 'title', __( 'Title', 'sabdah-contact-form' ), $orderby, $order, $base, 'column-primary' );
		echo '<th scope="col" class="sabdah-col-shortcode">' . esc_html__( 'Shortcode', 'sabdah-contact-form' ) . '</th>';
		self::th( 'id', __( 'ID', 'sabdah-contact-form' ), $orderby, $order, $base, 'sabdah-col-num' );
		self::th( 'entries', __( 'Entries', 'sabdah-contact-form' ), $orderby, $order, $base, 'sabdah-col-num' );
		self::th( 'views', __( 'Views', 'sabdah-contact-form' ), $orderby, $order, $base, 'sabdah-col-num' );
		self::th( 'conversion', __( 'Conversion', 'sabdah-contact-form' ), $orderby, $order, $base, 'sabdah-col-num' );
		echo '</tr></thead><tbody>';

		if ( ! $rows ) {
			if ( 'trash' === $status ) {
				$none = __( 'The trash is empty.', 'sabdah-contact-form' );
			} elseif ( '' !== $search ) {
				$none = __( 'No forms match your search.', 'sabdah-contact-form' );
			} else {
				$none = __( 'No forms here.', 'sabdah-contact-form' );
			}
			echo '<tr class="sabdah-table__none"><td colspan="8">' . esc_html( $none ) . '</td></tr>';
		}
		foreach ( $rows as $r ) {
			self::row( $r, 'trash' === $status );
		}
		echo '</tbody></table></div>';

		echo '<div class="sabdah-tablenav sabdah-tablenav--bottom">';
		self::bulk_select( $status, 'bottom' );
		self::pagination( $paged, $pages, $total, $base, $orderby, $order );
		echo '</div>';
		echo '</form>';
	}

	/**
	 * One table row.
	 *
	 * @param array $r       Form row.
	 * @param bool  $trashed Trash view.
	 */
	private static function row( $r, $trashed ) {
		$id      = (int) $r['id'];
		$edit    = Sabdah_Admin::url( array( 'id' => $id ) );
		$entries = self::entries_url( $id );
		$title   = '' !== $r['title'] ? $r['title'] : __( '(no title)', 'sabdah-contact-form' );
		echo '<tr class="sabdah-forms-table__row' . ( $r['is_active'] ? '' : ' is-inactive' ) . '" data-id="' . esc_attr( $id ) . '">';
		echo '<th scope="row" class="sabdah-col-cb"><label class="screen-reader-text" for="sabdah-cb-' . esc_attr( $id ) . '">' . esc_html( sprintf( /* translators: %s: form title. */ __( 'Select %s', 'sabdah-contact-form' ), $title ) ) . '</label><input type="checkbox" name="ids[]" value="' . esc_attr( $id ) . '" id="sabdah-cb-' . esc_attr( $id ) . '" /></th>';

		echo '<td class="sabdah-col-status" data-label="' . esc_attr__( 'Status', 'sabdah-contact-form' ) . '">';
		if ( $trashed ) {
			echo '<span class="sabdah-status-pill' . ( $r['is_active'] ? ' is-on' : '' ) . '">' . esc_html( $r['is_active'] ? __( 'Active', 'sabdah-contact-form' ) : __( 'Inactive', 'sabdah-contact-form' ) ) . '</span>';
		} else {
			echo '<label class="sabdah-toggle sabdah-toggle--status"><input type="checkbox" data-sabdah-toggle="' . esc_attr( $id ) . '"' . checked( $r['is_active'], 1, false ) . ' /><span class="sabdah-toggle__ui"></span><span class="sabdah-toggle__text">' . esc_html( $r['is_active'] ? __( 'Active', 'sabdah-contact-form' ) : __( 'Inactive', 'sabdah-contact-form' ) ) . '</span><span class="screen-reader-text"> ' . esc_html( $title ) . '</span></label>';
		}
		echo '</td>';

		echo '<td class="sabdah-col-title column-primary" data-label="' . esc_attr__( 'Title', 'sabdah-contact-form' ) . '">';
		if ( $trashed ) {
			echo '<strong class="sabdah-forms-table__title">' . esc_html( $title ) . '</strong>';
		} else {
			echo '<strong><a class="sabdah-forms-table__title" href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a></strong>';
		}
		$actions = array();
		if ( $trashed ) {
			$actions['restore'] = '<a href="' . esc_url( self::action_url( 'restore', $id ) ) . '">' . esc_html__( 'Restore', 'sabdah-contact-form' ) . '</a>';
			$actions['delete']  = '<a class="sabdah-danger" href="' . esc_url( self::action_url( 'delete', $id ) ) . '" data-sabdah-confirm="' . esc_attr__( 'Delete this form and all its entries for good? This cannot be undone.', 'sabdah-contact-form' ) . '">' . esc_html__( 'Delete permanently', 'sabdah-contact-form' ) . '</a>';
		} else {
			$actions['edit']      = '<a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'sabdah-contact-form' ) . '</a>';
			$actions['settings']  = '<a href="' . esc_url(
				Sabdah_Admin::url(
					array(
						'id'   => $id,
						'view' => 'settings',
					)
				)
			) . '">' . esc_html__( 'Settings', 'sabdah-contact-form' ) . '</a>';
			$actions['entries']   = '<a href="' . esc_url( $entries ) . '">' . esc_html__( 'Entries', 'sabdah-contact-form' ) . '</a>';
			$actions['preview']   = '<a href="' . esc_url( self::preview_url( $id ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'sabdah-contact-form' ) . '</a>';
			if ( class_exists( 'Sabdah_Embed' ) && method_exists( 'Sabdah_Embed', 'tab_url' ) ) {
				$actions['embed'] = '<a href="' . esc_url( Sabdah_Embed::tab_url( $id ) ) . '">' . esc_html__( 'Embed', 'sabdah-contact-form' ) . '</a>';
			}
			$actions['duplicate'] = '<a href="' . esc_url( self::action_url( 'duplicate', $id ) ) . '">' . esc_html__( 'Duplicate', 'sabdah-contact-form' ) . '</a>';
			$actions['trash']     = '<a class="sabdah-danger" href="' . esc_url( self::action_url( 'trash', $id ) ) . '">' . esc_html__( 'Trash', 'sabdah-contact-form' ) . '</a>';
		}
		/**
		 * Row links under a form title on the forms list.
		 *
		 * @param array $actions Key => HTML link.
		 * @param array $r       Form row.
		 */
		$actions = apply_filters( 'sabdah_form_row_actions', $actions, $r );
		echo '<div class="sabdah-row-actions">' . implode( '<span class="sabdah-row-actions__sep" aria-hidden="true">|</span>', $actions ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Links escaped above.
		echo '</td>';

		echo '<td class="sabdah-col-shortcode" data-label="' . esc_attr__( 'Shortcode', 'sabdah-contact-form' ) . '">';
		if ( class_exists( 'Sabdah_Embed' ) && method_exists( 'Sabdah_Embed', 'chip' ) ) {
			echo Sabdah_Embed::chip( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in chip().
		}
		echo '</td>';
		echo '<td class="sabdah-col-num" data-label="' . esc_attr__( 'ID', 'sabdah-contact-form' ) . '">' . esc_html( $id ) . '</td>';
		echo '<td class="sabdah-col-num" data-label="' . esc_attr__( 'Entries', 'sabdah-contact-form' ) . '">';
		$count = number_format_i18n( $r['entries'] );
		if ( $r['unread'] ) {
			/* translators: %s: number of unread entries. */
			$title_attr = sprintf( _n( '%s unread', '%s unread', $r['unread'], 'sabdah-contact-form' ), number_format_i18n( $r['unread'] ) );
			echo '<a class="sabdah-count is-unread" href="' . esc_url( $entries ) . '" title="' . esc_attr( $title_attr ) . '">' . esc_html( $count ) . '<span class="screen-reader-text"> (' . esc_html( $title_attr ) . ')</span></a>';
		} else {
			echo '<a class="sabdah-count" href="' . esc_url( $entries ) . '">' . esc_html( $count ) . '</a>';
		}
		echo '</td>';
		echo '<td class="sabdah-col-num" data-label="' . esc_attr__( 'Views', 'sabdah-contact-form' ) . '">' . esc_html( number_format_i18n( $r['views'] ) ) . '</td>';
		$conv = (float) $r['conversion'];
		echo '<td class="sabdah-col-num" data-label="' . esc_attr__( 'Conversion', 'sabdah-contact-form' ) . '"><span class="sabdah-conv">' . esc_html( number_format_i18n( $conv, floor( $conv ) === $conv ? 0 : 1 ) ) . '%</span>';
		if ( $r['views'] ) {
			echo '<span class="sabdah-conv__bar" aria-hidden="true"><span style="width:' . esc_attr( (string) min( 100, $conv ) ) . '%"></span></span>';
		}
		echo '</td>';
		echo '</tr>';
	}

	/**
	 * Page count and links.
	 *
	 * @param int    $paged   Page.
	 * @param int    $pages   Pages.
	 * @param int    $total   Total.
	 * @param array  $base    Base args.
	 * @param string $orderby Order by.
	 * @param string $order   Order.
	 */
	private static function pagination( $paged, $pages, $total, $base, $orderby, $order ) {
		echo '<div class="sabdah-pages">';
		/* translators: %s: number of forms. */
		echo '<span class="sabdah-pages__total">' . esc_html( sprintf( _n( '%s item', '%s items', $total, 'sabdah-contact-form' ), number_format_i18n( $total ) ) ) . '</span>';
		if ( $pages > 1 ) {
			$args = array_merge(
				$base,
				array(
					'orderby' => $orderby,
					'order'   => strtolower( $order ),
				)
			);
			if ( $paged > 1 ) {
				echo '<a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" href="' . esc_url( Sabdah_Admin::url( array_merge( $args, array( 'paged' => $paged - 1 ) ) ) ) . '"><span aria-hidden="true">&lsaquo;</span><span class="screen-reader-text">' . esc_html__( 'Previous page', 'sabdah-contact-form' ) . '</span></a>';
			}
			/* translators: 1: current page, 2: number of pages. */
			echo '<span class="sabdah-pages__of">' . esc_html( sprintf( __( '%1$s of %2$s', 'sabdah-contact-form' ), number_format_i18n( $paged ), number_format_i18n( $pages ) ) ) . '</span>';
			if ( $paged < $pages ) {
				echo '<a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" href="' . esc_url( Sabdah_Admin::url( array_merge( $args, array( 'paged' => $paged + 1 ) ) ) ) . '"><span aria-hidden="true">&rsaquo;</span><span class="screen-reader-text">' . esc_html__( 'Next page', 'sabdah-contact-form' ) . '</span></a>';
			}
		}
		echo '</div>';
	}

	/**
	 * First run: no forms at all.
	 */
	private static function empty_state() {
		echo '<div class="sabdah-first">';
		echo '<div class="sabdah-first__hero">';
		echo '<div class="sabdah-first__art" aria-hidden="true"><span></span><span></span><span></span><span class="sabdah-first__btn"></span></div>';
		echo '<div class="sabdah-first__text"><h2>' . esc_html__( 'Create your first form', 'sabdah-contact-form' ) . '</h2>';
		echo '<p>' . esc_html__( 'Drag and drop fields, set up emails, and design the form to match your site. Start blank or pick a template.', 'sabdah-contact-form' ) . '</p>';
		echo '<p class="sabdah-first__actions"><a class="sabdah-btn sabdah-btn--large" href="' . esc_url( Sabdah_Admin::url( array( 'new' => 1 ) ) ) . '" data-sabdah-new="1"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Create your first form', 'sabdah-contact-form' ) . '</a></p></div>';
		echo '</div>';
		if ( ! class_exists( 'Sabdah_New_Form' ) ) {
			echo '</div>';
			return;
		}
		echo '<h3 class="sabdah-first__sub">' . esc_html__( 'Or start with a popular template', 'sabdah-contact-form' ) . '</h3>';
		echo '<div class="sabdah-first__grid">';
		foreach ( array( 'simple-contact', 'quote-request', 'event-registration', 'customer-feedback' ) as $slug ) {
			$t = Sabdah_New_Form::template( $slug );
			if ( ! $t ) {
				continue;
			}
			echo '<button type="button" class="sabdah-first__tpl" data-sabdah-template="' . esc_attr( $slug ) . '">';
			echo '<span class="sabdah-first__tpl-icon dashicons ' . esc_attr( isset( $t['icon'] ) ? $t['icon'] : 'dashicons-feedback' ) . '" aria-hidden="true"></span>';
			echo '<span class="sabdah-first__tpl-name">' . esc_html( $t['title'] ) . '</span>';
			echo '<span class="sabdah-first__tpl-desc">' . esc_html( isset( $t['summary'] ) ? $t['summary'] : '' ) . '</span>';
			echo '</button>';
		}
		echo '</div></div>';
	}
}
