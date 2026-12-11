<?php
/**
 * List of form entries (WP_List_Table).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Entries table.
 */
class LGAEP_Forms_List_Table extends WP_List_Table {

	/**
	 * Current filter: status, form, search.
	 *
	 * @var array
	 */
	public $filter = array(
		'status' => '',
		'form'   => '',
		'search' => '',
	);

	/**
	 * Set up.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'lgaep_submission',
				'plural'   => 'lgaep_submissions',
				'ajax'     => false,
			)
		);
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$status       = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( $_REQUEST['status'] ) ) : '';
		$this->filter = array(
			'status' => in_array( $status, array( 'read', 'unread' ), true ) ? $status : '',
			'form'   => isset( $_REQUEST['form'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['form'] ) ) : '',
			'search' => isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '',
		);
		// phpcs:enable
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'     => '<input type="checkbox" />',
			'entry'  => __( 'Entry', 'laghavi-addons-pro-for-elementor' ),
			'form'   => __( 'Form', 'laghavi-addons-pro-for-elementor' ),
			'status' => __( 'Status', 'laghavi-addons-pro-for-elementor' ),
			'date'   => __( 'Date', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'form'   => array( 'form_name', false ),
			'status' => array( 'status', false ),
			'date'   => array( 'id', true ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'read'   => __( 'Mark as read', 'laghavi-addons-pro-for-elementor' ),
			'unread' => __( 'Mark as unread', 'laghavi-addons-pro-for-elementor' ),
			'delete' => __( 'Delete', 'laghavi-addons-pro-for-elementor' ),
		);
	}

	/**
	 * All / Unread / Read links.
	 *
	 * @return array
	 */
	protected function get_views() {
		$base  = admin_url( 'admin.php?page=' . LGAEP_Forms_Admin::PAGE );
		$views = array();
		foreach ( array(
			''       => array( __( 'All', 'laghavi-addons-pro-for-elementor' ), LGAEP_Forms_Admin::count() ),
			'unread' => array( __( 'Unread', 'laghavi-addons-pro-for-elementor' ), LGAEP_Forms_Admin::count( 'unread' ) ),
			'read'   => array( __( 'Read', 'laghavi-addons-pro-for-elementor' ), LGAEP_Forms_Admin::count( 'read' ) ),
		) as $k => $v ) {
			$url                             = '' === $k ? $base : add_query_arg( 'status', $k, $base );
			$current                         = $this->filter['status'] === $k;
			$views[ '' === $k ? 'all' : $k ] = '<a href="' . esc_url( $url ) . '"' . ( $current ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $v[0] ) . ' <span class="count">(' . esc_html( number_format_i18n( $v[1] ) ) . ')</span></a>';
		}
		return $views;
	}

	/**
	 * Form filter above the table.
	 *
	 * @param string $which top|bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$forms = LGAEP_Forms_Admin::forms();
		echo '<div class="alignleft actions">';
		echo '<label class="screen-reader-text" for="lgaep-form-filter">' . esc_html__( 'Filter by form', 'laghavi-addons-pro-for-elementor' ) . '</label>';
		echo '<select name="form" id="lgaep-form-filter"><option value="">' . esc_html__( 'All forms', 'laghavi-addons-pro-for-elementor' ) . '</option>';
		foreach ( $forms as $id => $label ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( $this->filter['form'], $id, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		submit_button( __( 'Filter', 'laghavi-addons-pro-for-elementor' ), '', 'lgaep_filter', false );
		echo '</div>';
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		$per  = 20;
		$page = $this->get_pagenum();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only sorting.
		$args = array_merge(
			$this->filter,
			array(
				'orderby' => isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'id',
				'order'   => isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'desc',
			)
		);
		// phpcs:enable
		$res                   = LGAEP_Forms_Admin::query( $args, $per, ( $page - 1 ) * $per );
		$this->items           = $res['rows'];
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'entry' );
		$this->set_pagination_args(
			array(
				'total_items' => $res['total'],
				'per_page'    => $per,
				'total_pages' => (int) ceil( $res['total'] / $per ),
			)
		);
	}

	/**
	 * Nothing found.
	 */
	public function no_items() {
		esc_html_e( 'No entries yet. Entries appear here when a Form widget with "Save the entry" is sent.', 'laghavi-addons-pro-for-elementor' );
	}

	/**
	 * Row class: unread rows stand out.
	 *
	 * @param array $item Row.
	 */
	public function single_row( $item ) {
		echo '<tr class="' . esc_attr( 'unread' === $item['status'] ? 'lgaep-unread' : '' ) . '">';
		$this->single_row_columns( $item );
		echo '</tr>';
	}

	/**
	 * Tick box.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return '<label class="screen-reader-text" for="lgaep-cb-' . (int) $item['id'] . '">' . esc_html__( 'Select entry', 'laghavi-addons-pro-for-elementor' ) . '</label><input type="checkbox" id="lgaep-cb-' . (int) $item['id'] . '" name="entries[]" value="' . (int) $item['id'] . '" />';
	}

	/**
	 * Summary: first few values, with row actions.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_entry( $item ) {
		$fields = json_decode( $item['fields'], true );
		$parts  = array();
		foreach ( is_array( $fields ) ? $fields : array() as $f ) {
			if ( isset( $f['value'], $f['type'] ) && '' !== (string) $f['value'] && ! in_array( $f['type'], array( 'password', 'hidden', 'acceptance' ), true ) ) {
				$parts[] = wp_html_excerpt( (string) $f['value'], 60, '…' );
			}
			if ( count( $parts ) >= 3 ) {
				break;
			}
		}
		$view  = add_query_arg(
			array(
				'page' => LGAEP_Forms_Admin::PAGE,
				'view' => (int) $item['id'],
			),
			admin_url( 'admin.php' )
		);
		$nonce = wp_create_nonce( 'lgaep_entry_' . (int) $item['id'] );
		$act   = static function ( $do ) use ( $item, $nonce ) {
			return add_query_arg(
				array(
					'page'     => LGAEP_Forms_Admin::PAGE,
					'entry'    => (int) $item['id'],
					'lgaep_do' => $do,
					'_wpnonce' => $nonce,
				),
				admin_url( 'admin.php' )
			);
		};
		$rows  = array(
			'view' => '<a href="' . esc_url( $view ) . '">' . esc_html__( 'View', 'laghavi-addons-pro-for-elementor' ) . '</a>',
		);
		if ( 'unread' === $item['status'] ) {
			$rows['read'] = '<a href="' . esc_url( $act( 'read' ) ) . '">' . esc_html__( 'Mark as read', 'laghavi-addons-pro-for-elementor' ) . '</a>';
		} else {
			$rows['unread'] = '<a href="' . esc_url( $act( 'unread' ) ) . '">' . esc_html__( 'Mark as unread', 'laghavi-addons-pro-for-elementor' ) . '</a>';
		}
		$rows['delete'] = '<a class="submitdelete" href="' . esc_url( $act( 'delete' ) ) . '" onclick="return confirm(this.getAttribute(\'data-confirm\'));" data-confirm="' . esc_attr__( 'Delete this entry and its files?', 'laghavi-addons-pro-for-elementor' ) . '">' . esc_html__( 'Delete', 'laghavi-addons-pro-for-elementor' ) . '</a>';
		$title          = $parts ? implode( ' · ', $parts ) : sprintf(
			/* translators: %d: entry number. */
			__( 'Entry #%d', 'laghavi-addons-pro-for-elementor' ),
			(int) $item['id']
		);
		return '<strong><a class="row-title" href="' . esc_url( $view ) . '">' . esc_html( $title ) . '</a></strong>' . $this->row_actions( $rows );
	}

	/**
	 * Form name and page.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_form( $item ) {
		$out   = esc_html( $item['form_name'] );
		$title = get_the_title( (int) $item['post_id'] );
		if ( '' !== $title ) {
			$out .= '<br /><span class="description">' . esc_html( $title ) . '</span>';
		}
		return $out;
	}

	/**
	 * Read or unread.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_status( $item ) {
		return 'unread' === $item['status']
			? '<span class="lgaep-badge lgaep-badge--unread">' . esc_html__( 'Unread', 'laghavi-addons-pro-for-elementor' ) . '</span>'
			: '<span class="lgaep-badge">' . esc_html__( 'Read', 'laghavi-addons-pro-for-elementor' ) . '</span>';
	}

	/**
	 * Date.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_date( $item ) {
		return esc_html( get_date_from_gmt( $item['created_at'], get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) );
	}
}
