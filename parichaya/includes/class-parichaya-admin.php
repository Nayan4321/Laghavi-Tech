<?php
/**
 * Admin screens: Visitors, Consent log, Settings and the Google setup guide.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class Parichaya_Admin {

	/**
	 * How a Google OAuth client ID ends (shown as help text only; nothing is loaded from it).
	 */
	const GOOGLE_ID_END = '.apps.' . 'googleusercontent' . '.com';

	const SLUG = 'parichaya';
	const CAP  = 'manage_options';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_parichaya_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_parichaya_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_parichaya_delete', array( __CLASS__, 'delete' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PARICHAYA_FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_menu_page( __( 'Parichaya', 'parichaya' ), __( 'Parichaya', 'parichaya' ), self::CAP, self::SLUG, array( __CLASS__, 'visitors_page' ), 'dashicons-id', 71 );
		add_submenu_page( self::SLUG, __( 'Visitors', 'parichaya' ), __( 'Visitors', 'parichaya' ), self::CAP, self::SLUG, array( __CLASS__, 'visitors_page' ) );
		add_submenu_page( self::SLUG, __( 'Consent log', 'parichaya' ), __( 'Consent log', 'parichaya' ), self::CAP, 'parichaya-log', array( __CLASS__, 'log_page' ) );
		add_submenu_page( self::SLUG, __( 'Settings', 'parichaya' ), __( 'Settings', 'parichaya' ), self::CAP, 'parichaya-settings', array( __CLASS__, 'settings_page' ) );
		add_submenu_page( self::SLUG, __( 'Google setup', 'parichaya' ), __( 'Google setup', 'parichaya' ), self::CAP, 'parichaya-google', array( __CLASS__, 'google_page' ) );
		add_submenu_page( self::SLUG, __( 'Microsoft, Apple, Yahoo', 'parichaya' ), __( 'Microsoft, Apple, Yahoo', 'parichaya' ), self::CAP, 'parichaya-accounts', array( __CLASS__, 'accounts_page' ) );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=parichaya-settings' ) ) . '">' . esc_html__( 'Settings', 'parichaya' ) . '</a>' );
		return $links;
	}

	/**
	 * Is this one of our screens?
	 *
	 * @return bool
	 */
	private static function ours() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen detection only.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return in_array( $page, array( self::SLUG, 'parichaya-log', 'parichaya-settings', 'parichaya-google' ), true );
	}

	/**
	 * Admin assets.
	 */
	public static function assets() {
		if ( ! self::ours() ) {
			return;
		}
		wp_enqueue_style( 'parichaya-admin', PARICHAYA_URL . 'assets/css/admin.css', array(), parichaya_asset_version( 'assets/css/admin.css' ) );
		wp_enqueue_style( 'parichaya', PARICHAYA_URL . 'assets/css/parichaya.css', array(), parichaya_asset_version( 'assets/css/parichaya.css' ) );
		wp_enqueue_script( 'parichaya-admin', PARICHAYA_URL . 'assets/js/admin.js', array(), parichaya_asset_version( 'assets/js/admin.js' ), true );
		wp_add_inline_script( 'parichaya-admin', 'window.parichayaAdmin = ' . wp_json_encode( array( 'defaults' => Parichaya_Settings::default_texts() ) ) . ';', 'before' );
	}

	/**
	 * Page header with tabs.
	 *
	 * @param string $current Current page slug.
	 * @param string $title   Heading.
	 */
	private static function header( $current, $title ) {
		$tabs = array(
			self::SLUG           => __( 'Visitors', 'parichaya' ),
			'parichaya-log'      => __( 'Consent log', 'parichaya' ),
			'parichaya-settings' => __( 'Settings', 'parichaya' ),
			'parichaya-google'   => __( 'Google setup', 'parichaya' ),
			'parichaya-accounts' => __( 'Microsoft, Apple, Yahoo', 'parichaya' ),
		);
		echo '<div class="wrap parichaya-admin"><h1>' . esc_html( $title ) . '</h1>';
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $slug => $label ) {
			printf( '<a class="nav-tab%s" href="%s">%s</a>', $slug === $current ? ' nav-tab-active' : '', esc_url( admin_url( 'admin.php?page=' . $slug ) ), esc_html( $label ) );
		}
		echo '</nav>';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display of a message after redirect.
		$msg = isset( $_GET['parichaya_msg'] ) ? sanitize_key( wp_unslash( $_GET['parichaya_msg'] ) ) : '';
		// phpcs:enable
		$msgs = array(
			'saved'   => __( 'Settings saved.', 'parichaya' ),
			'deleted' => __( 'Visitor deleted.', 'parichaya' ),
		);
		$geo = isset( $_GET['parichaya_geo'] ) ? sanitize_key( wp_unslash( $_GET['parichaya_geo'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display of a message after redirect.
		if ( 'ok' === $geo ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'The location database was downloaded.', 'parichaya' ) . '</p></div>';
		} elseif ( 'fail' === $geo ) {
			$st = Parichaya_Geo::status();
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( '' !== $st['error'] ? $st['error'] : __( 'The download failed.', 'parichaya' ) ) . '</p></div>';
		}
		if ( isset( $msgs[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msgs[ $msg ] ) . '</p></div>';
		}
		if ( Parichaya_Settings::get( 'src_google' ) && '' === Parichaya_Settings::get( 'google_client' ) && 'parichaya-google' !== $current ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'Google is switched on but has no Client ID yet, so only visitors your site already knows can be saved.', 'parichaya' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=parichaya-google' ) ) . '">' . esc_html__( 'Set up Google (5 minutes)', 'parichaya' ) . '</a></p></div>';
		}
	}

	/**
	 * Date in site time.
	 *
	 * @param string $gmt GMT datetime.
	 * @return string
	 */
	private static function date( $gmt ) {
		if ( ! $gmt || '0000-00-00 00:00:00' === $gmt ) {
			return '—';
		}
		return mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), get_date_from_gmt( $gmt ) );
	}

	/**
	 * The visitor list filters from the address (used by the list and by the CSV download).
	 *
	 * @return array
	 */
	private static function filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters; the download checks its own nonce.
		$get = static function ( $key ) {
			return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		};
		$f   = array(
			'search'     => $get( 's' ),
			'source'     => sanitize_key( $get( 'source' ) ),
			'country'    => $get( 'country' ),
			'verified'   => $get( 'verified' ),
			'company'    => $get( 'company' ),
			'page_has'   => $get( 'page_has' ),
			'date_field' => 'first' === $get( 'date_field' ) ? 'first' : 'last',
			'from'       => $get( 'from' ),
			'to'         => $get( 'to' ),
		);
		// phpcs:enable
		if ( ! isset( Parichaya_Store::sources()[ $f['source'] ] ) ) {
			$f['source'] = '';
		}
		foreach ( array( 'verified', 'company' ) as $k ) {
			if ( ! in_array( $f[ $k ], array( 'yes', 'no' ), true ) ) {
				$f[ $k ] = '';
			}
		}
		foreach ( array( 'from', 'to' ) as $k ) {
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f[ $k ] ) ) {
				$f[ $k ] = '';
			}
		}
		return $f;
	}

	/**
	 * Visitors screen.
	 */
	public static function visitors_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only paging.
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$f       = self::filters();
		$search  = $f['search'];
		$source  = $f['source'];
		$sources = Parichaya_Store::sources();
		$stats   = Parichaya_Store::stats( 30 );
		$list    = Parichaya_Store::query( array_merge( $f, array( 'page' => $paged ) ) );
		$active  = (bool) array_filter( array_diff_key( $f, array( 'date_field' => 1 ) ) );
		$args    = array_filter( array_merge( $f, array( 's' => $f['search'] ) ) );
		unset( $args['search'] );
		self::header( self::SLUG, __( 'Parichaya visitors', 'parichaya' ) );
		?>
		<div class="parichaya-cards">
			<div class="parichaya-card"><span class="parichaya-card__n"><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></span><span><?php esc_html_e( 'Visitors who shared their details', 'parichaya' ); ?></span></div>
			<div class="parichaya-card"><span class="parichaya-card__n"><?php echo esc_html( number_format_i18n( $stats['new'] ) ); ?></span><span><?php esc_html_e( 'New in the last 30 days', 'parichaya' ); ?></span></div>
			<div class="parichaya-card"><span class="parichaya-card__n"><?php echo esc_html( $stats['rate'] ); ?>%</span><span>
				<?php
				/* translators: 1: number allowed, 2: number denied. */
				echo esc_html( sprintf( __( 'Said Allow (30 days): %1$s allowed, %2$s denied', 'parichaya' ), number_format_i18n( $stats['allow'] ), number_format_i18n( $stats['deny'] ) ) );
				?>
			</span></div>
			<div class="parichaya-card"><span class="parichaya-card__n"><?php echo esc_html( number_format_i18n( $stats['shown'] ) ); ?></span><span>
				<?php
				$parichaya_answered = $stats['answered'];
				/* translators: 1: answered, 2: left without answering. */
				echo esc_html( sprintf( __( 'Popup shown (30 days): %1$s answered, %2$s left without answering', 'parichaya' ), number_format_i18n( $parichaya_answered ), number_format_i18n( max( 0, $stats['shown'] - $parichaya_answered ) ) ) );
				?>
			</span></div>
			<div class="parichaya-card"><span class="parichaya-card__n"><?php echo esc_html( number_format_i18n( $stats['none'] ) ); ?></span><span><?php esc_html_e( 'Allowed but shared nothing (30 days). Parichaya tries again quietly on their next visits.', 'parichaya' ); ?></span></div>
			<div class="parichaya-card parichaya-card--sources">
				<?php foreach ( $sources as $k => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::SLUG, 'source' => $k ), admin_url( 'admin.php' ) ) ); ?>"><?php echo esc_html( $label ); ?> <strong><?php echo esc_html( number_format_i18n( $stats['sources'][ $k ] ) ); ?></strong></a>
				<?php endforeach; ?>
			</div>
		</div>

		<form method="get" class="parichaya-filters">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<label class="screen-reader-text" for="parichaya-s"><?php esc_html_e( 'Search visitors', 'parichaya' ); ?></label>
			<input type="search" id="parichaya-s" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, email, company, phone or place', 'parichaya' ); ?>" />
			<label class="screen-reader-text" for="parichaya-source"><?php esc_html_e( 'Where it came from', 'parichaya' ); ?></label>
			<select id="parichaya-source" name="source">
				<option value=""><?php esc_html_e( 'All sources', 'parichaya' ); ?></option>
				<?php foreach ( $sources as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $source, $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="parichaya-country"><?php esc_html_e( 'Country', 'parichaya' ); ?></label>
			<select id="parichaya-country" name="country">
				<option value=""><?php esc_html_e( 'All countries', 'parichaya' ); ?></option>
				<?php foreach ( Parichaya_Store::countries() as $parichaya_c ) : ?>
					<option value="<?php echo esc_attr( $parichaya_c ); ?>" <?php selected( $f['country'], $parichaya_c ); ?>><?php echo esc_html( $parichaya_c ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="parichaya-verified"><?php esc_html_e( 'Confirmed', 'parichaya' ); ?></label>
			<select id="parichaya-verified" name="verified">
				<option value=""><?php esc_html_e( 'Confirmed or not', 'parichaya' ); ?></option>
				<option value="yes" <?php selected( $f['verified'], 'yes' ); ?>><?php esc_html_e( 'Confirmed only', 'parichaya' ); ?></option>
				<option value="no" <?php selected( $f['verified'], 'no' ); ?>><?php esc_html_e( 'Not confirmed only', 'parichaya' ); ?></option>
			</select>
			<label class="screen-reader-text" for="parichaya-company"><?php esc_html_e( 'Company', 'parichaya' ); ?></label>
			<select id="parichaya-company" name="company">
				<option value=""><?php esc_html_e( 'With or without company', 'parichaya' ); ?></option>
				<option value="yes" <?php selected( $f['company'], 'yes' ); ?>><?php esc_html_e( 'With a company', 'parichaya' ); ?></option>
				<option value="no" <?php selected( $f['company'], 'no' ); ?>><?php esc_html_e( 'Without a company', 'parichaya' ); ?></option>
			</select>
			<label class="screen-reader-text" for="parichaya-page-has"><?php esc_html_e( 'Last page contains', 'parichaya' ); ?></label>
			<input type="search" id="parichaya-page-has" name="page_has" value="<?php echo esc_attr( $f['page_has'] ); ?>" placeholder="<?php esc_attr_e( 'Last page contains…', 'parichaya' ); ?>" />
			<span class="parichaya-dates">
				<label class="screen-reader-text" for="parichaya-date-field"><?php esc_html_e( 'Date of', 'parichaya' ); ?></label>
				<select id="parichaya-date-field" name="date_field">
					<option value="last" <?php selected( $f['date_field'], 'last' ); ?>><?php esc_html_e( 'Last visit', 'parichaya' ); ?></option>
					<option value="first" <?php selected( $f['date_field'], 'first' ); ?>><?php esc_html_e( 'Allowed on', 'parichaya' ); ?></option>
				</select>
				<label for="parichaya-from"><?php esc_html_e( 'from', 'parichaya' ); ?></label>
				<input type="date" id="parichaya-from" name="from" value="<?php echo esc_attr( $f['from'] ); ?>" />
				<label for="parichaya-to"><?php esc_html_e( 'to', 'parichaya' ); ?></label>
				<input type="date" id="parichaya-to" name="to" value="<?php echo esc_attr( $f['to'] ); ?>" />
			</span>
			<button class="button"><?php esc_html_e( 'Filter', 'parichaya' ); ?></button>
			<?php if ( $active ) : ?>
				<a class="button-link" href="<?php echo esc_url( add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Clear filters', 'parichaya' ); ?></a>
			<?php endif; ?>
			<a class="button button-primary parichaya-export" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'parichaya_export' ), $args ), admin_url( 'admin-post.php' ) ), 'parichaya_export' ) ); ?>">
				<?php
				echo esc_html(
					$active
						/* translators: %s: number of visitors. */
						? sprintf( _n( 'Download CSV (%s filtered visitor)', 'Download CSV (%s filtered visitors)', $list['total'], 'parichaya' ), number_format_i18n( $list['total'] ) )
						/* translators: %s: number of visitors. */
						: sprintf( _n( 'Download CSV (all %s visitor)', 'Download CSV (all %s visitors)', $list['total'], 'parichaya' ), number_format_i18n( $list['total'] ) )
				);
				?>
			</a>
		</form>

		<table class="widefat striped parichaya-table">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Name', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Email and phone', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Company', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Location and IP', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Shared from', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Allowed on', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Last visit', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Last page seen', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Visits', 'parichaya' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'parichaya' ); ?></span></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $list['rows'] ) : ?>
				<tr><td colspan="10"><?php echo $active ? esc_html__( 'No visitors match.', 'parichaya' ) : esc_html__( 'No visitors yet. When visitors click Allow in the popup, they appear here.', 'parichaya' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $list['rows'] as $row ) : ?>
				<tr>
					<td data-label="<?php esc_attr_e( 'Name', 'parichaya' ); ?>"><?php echo esc_html( '' !== $row->name ? $row->name : '—' ); ?>
						<?php if ( '' !== $row->first_name || '' !== $row->last_name ) : ?>
							<span class="parichaya-sub">
							<?php
							/* translators: 1: first name, 2: last name. */
							echo esc_html( sprintf( __( 'First: %1$s · Last: %2$s', 'parichaya' ), '' !== $row->first_name ? $row->first_name : '—', '' !== $row->last_name ? $row->last_name : '—' ) );
							?>
							</span>
						<?php endif; ?>
						<?php if ( (int) $row->user_id && get_userdata( (int) $row->user_id ) ) : ?>
							<a class="parichaya-user" href="<?php echo esc_url( get_edit_user_link( (int) $row->user_id ) ); ?>"><?php esc_html_e( 'account', 'parichaya' ); ?></a>
						<?php endif; ?>
					</td>
					<td data-label="<?php esc_attr_e( 'Email and phone', 'parichaya' ); ?>"><a href="mailto:<?php echo esc_attr( $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a>
						<?php if ( '' !== $row->phone ) : ?>
							<span class="parichaya-sub"><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $row->phone ) ); ?>"><?php echo esc_html( $row->phone ); ?></a></span>
						<?php endif; ?>
					</td>
					<td data-label="<?php esc_attr_e( 'Company', 'parichaya' ); ?>"><?php echo '' !== $row->company ? '<a href="' . esc_url( 'https://' . $row->company ) . '" rel="noopener noreferrer" target="_blank">' . esc_html( $row->company ) . '</a>' : '—'; ?></td>
					<td data-label="<?php esc_attr_e( 'Location and IP', 'parichaya' ); ?>"><?php echo esc_html( Parichaya_Geo::label( $row ) ? Parichaya_Geo::label( $row ) : '—' ); ?>
						<?php if ( '' !== $row->ip ) : ?>
							<span class="parichaya-sub"><code><?php echo esc_html( $row->ip ); ?></code></span>
						<?php endif; ?>
					</td>
					<td data-label="<?php esc_attr_e( 'Shared from', 'parichaya' ); ?>">
						<?php echo esc_html( isset( $sources[ $row->source ] ) ? $sources[ $row->source ] : $row->source ); ?>
						<?php if ( (int) $row->verified ) : ?>
							<span class="parichaya-badge parichaya-badge--ok" title="<?php esc_attr_e( 'Confirmed by Google or by the visitor\'s login', 'parichaya' ); ?>"><?php esc_html_e( 'confirmed', 'parichaya' ); ?></span>
						<?php else : ?>
							<span class="parichaya-badge" title="<?php esc_attr_e( 'Taken from a cookie or link; the address was not confirmed', 'parichaya' ); ?>"><?php esc_html_e( 'not confirmed', 'parichaya' ); ?></span>
						<?php endif; ?>
					</td>
					<td data-label="<?php esc_attr_e( 'Allowed on', 'parichaya' ); ?>"><?php echo esc_html( self::date( $row->first_seen ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Last visit', 'parichaya' ); ?>"><?php echo esc_html( self::date( $row->last_seen ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Last page seen', 'parichaya' ); ?>">
						<?php
						$parichaya_lp = self::last_page( $row );
						if ( '' === $parichaya_lp['url'] ) :
							echo '—';
						else :
							?>
							<a href="<?php echo esc_url( $parichaya_lp['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $parichaya_lp['label'] ); ?></a>
							<span class="parichaya-sub">
							<?php
							echo esc_html( $parichaya_lp['time'] );
							if ( (int) $row->pages ) {
								/* translators: %s: number of pages. */
								echo ' · ' . esc_html( sprintf( _n( '%s page viewed', '%s pages viewed', (int) $row->pages, 'parichaya' ), number_format_i18n( (int) $row->pages ) ) );
							}
							?>
							</span>
						<?php endif; ?>
					</td>
					<td data-label="<?php esc_attr_e( 'Visits', 'parichaya' ); ?>"><?php echo esc_html( number_format_i18n( (int) $row->visits ) ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="parichaya-delete">
							<?php wp_nonce_field( 'parichaya_delete' ); ?>
							<input type="hidden" name="action" value="parichaya_delete" />
							<input type="hidden" name="id" value="<?php echo esc_attr( (int) $row->id ); ?>" />
							<button class="button-link button-link-delete" data-confirm="<?php esc_attr_e( 'Delete this visitor\'s details?', 'parichaya' ); ?>"><?php esc_html_e( 'Delete', 'parichaya' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::pagination( $list['total'], $paged, 50 );
		echo '</div>';
	}

	/**
	 * The last page a visitor saw (the page where they allowed, until they view another).
	 *
	 * @param object $row Visitor row.
	 * @return array url, label, time.
	 */
	private static function last_page( $row ) {
		$url  = isset( $row->last_page ) ? (string) $row->last_page : '';
		$time = isset( $row->last_page_at ) ? (string) $row->last_page_at : '';
		$name = isset( $row->last_page_title ) ? (string) $row->last_page_title : '';
		if ( '' === $url ) {
			$url  = (string) $row->consent_page;
			$time = (string) $row->first_seen;
			$name = '';
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$q    = (string) wp_parse_url( $url, PHP_URL_QUERY );
		return array(
			'url'   => $url,
			'label' => '' !== $name ? $name : ( '' !== $path ? $path : '/' ) . ( '' !== $q ? '?' . $q : '' ),
			'path'  => ( '' !== $path ? $path : '/' ) . ( '' !== $q ? '?' . $q : '' ),
			'time'  => '' !== $url ? self::date( $time ) : '',
			'raw'   => $time,
		);
	}

	/**
	 * Page links.
	 *
	 * @param int $total Rows.
	 * @param int $paged Current page.
	 * @param int $per   Per page.
	 */
	private static function pagination( $total, $paged, $per ) {
		$pages = (int) ceil( $total / $per );
		if ( $pages < 2 ) {
			return;
		}
		$links = paginate_links(
			array(
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => $paged,
				'total'   => $pages,
			)
		);
		echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
	}

	/**
	 * Consent log screen.
	 */
	public static function log_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Paging.
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$log     = Parichaya_Store::log_rows( $paged, 50 );
		$sources = Parichaya_Store::sources();
		$choices = array(
			'allow'    => __( 'Allowed', 'parichaya' ),
			'deny'     => __( 'Denied', 'parichaya' ),
			'withdraw' => __( 'Withdrew', 'parichaya' ),
			'none'     => __( 'Allowed, nothing to share', 'parichaya' ),
		);
		self::header( 'parichaya-log', __( 'Consent log', 'parichaya' ) );
		echo '<p class="description">' . esc_html__( 'Every answer to the popup (Allow and Deny), with the IP address it came from and the version of the wording the visitor saw. Denials hold no name or email.', 'parichaya' ) . ' ' . esc_html(
			/* translators: %s: version code. */
			sprintf( __( 'Current wording version: %s', 'parichaya' ), Parichaya_Settings::consent_version() )
		) . '</p>';
		?>
		<table class="widefat striped parichaya-table">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'When', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Answer', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Visitor', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'IP address', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Shared from', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Wording version', 'parichaya' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Page', 'parichaya' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( ! $log['rows'] ) : ?>
				<tr><td colspan="7"><?php esc_html_e( 'No answers yet.', 'parichaya' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $log['rows'] as $row ) : ?>
				<tr>
					<td data-label="<?php esc_attr_e( 'When', 'parichaya' ); ?>"><?php echo esc_html( self::date( $row->created ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Answer', 'parichaya' ); ?>"><span class="parichaya-choice parichaya-choice--<?php echo esc_attr( $row->choice ); ?>"><?php echo esc_html( isset( $choices[ $row->choice ] ) ? $choices[ $row->choice ] : $row->choice ); ?></span></td>
					<td data-label="<?php esc_attr_e( 'Visitor', 'parichaya' ); ?>"><?php echo esc_html( $row->email ? $row->email : '—' ); ?></td>
					<td data-label="<?php esc_attr_e( 'IP address', 'parichaya' ); ?>"><?php echo '' !== (string) $row->ip ? '<code>' . esc_html( $row->ip ) . '</code>' : '—'; ?></td>
					<td data-label="<?php esc_attr_e( 'Shared from', 'parichaya' ); ?>"><?php echo esc_html( isset( $sources[ $row->source ] ) ? $sources[ $row->source ] : '—' ); ?></td>
					<td data-label="<?php esc_attr_e( 'Wording version', 'parichaya' ); ?>"><code><?php echo esc_html( $row->consent_version ); ?></code></td>
					<td data-label="<?php esc_attr_e( 'Page', 'parichaya' ); ?>"><?php echo $row->page ? '<a href="' . esc_url( $row->page ) . '">' . esc_html( wp_parse_url( $row->page, PHP_URL_PATH ) ? wp_parse_url( $row->page, PHP_URL_PATH ) : '/' ) . '</a>' : '—'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		self::pagination( $log['total'], $paged, 50 );
		echo '</div>';
	}

	/**
	 * A checkbox row.
	 *
	 * @param string $key   Setting.
	 * @param string $label Label.
	 * @param string $help  Help.
	 */
	private static function check( $key, $label, $help = '' ) {
		printf(
			'<label class="parichaya-check"><input type="checkbox" name="parichaya[%1$s]" value="1" %2$s /> %3$s</label>%4$s',
			esc_attr( $key ),
			checked( (int) Parichaya_Settings::get( $key ), 1, false ),
			esc_html( $label ),
			$help ? '<span class="description parichaya-help">' . esc_html( $help ) . '</span>' : ''
		);
	}

	/**
	 * Settings screen.
	 */
	public static function settings_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$s = Parichaya_Settings::all();
		$d = Parichaya_Settings::default_texts();
		self::header( 'parichaya-settings', __( 'Parichaya settings', 'parichaya' ) );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="parichaya-settings">
			<?php wp_nonce_field( 'parichaya_save' ); ?>
			<input type="hidden" name="action" value="parichaya_save" />
			<?php
			// Settings that live on the other screens.
			foreach ( array( 'google_client', 'src_microsoft', 'src_apple', 'src_yahoo', 'ms_client', 'apple_client', 'apple_team', 'apple_key_id', 'yahoo_client' ) as $parichaya_k ) {
				printf( '<input type="hidden" name="parichaya[%s]" value="%s" />', esc_attr( $parichaya_k ), esc_attr( (string) $s[ $parichaya_k ] ) );
			}
			?>
			<div class="parichaya-cols">
				<div class="parichaya-col">
					<h2><?php esc_html_e( 'Popup', 'parichaya' ); ?></h2>
					<?php self::check( 'enabled', __( 'Show the popup to visitors', 'parichaya' ) ); ?>
					<p><label for="parichaya-title"><?php esc_html_e( 'Title', 'parichaya' ); ?></label>
					<input type="text" class="large-text" id="parichaya-title" name="parichaya[title]" value="<?php echo esc_attr( $s['title'] ); ?>" placeholder="<?php echo esc_attr( $d['title'] ); ?>" data-preview="title" /></p>
					<p><label for="parichaya-message"><?php esc_html_e( 'Message', 'parichaya' ); ?></label>
					<textarea class="large-text" rows="5" id="parichaya-message" name="parichaya[message]" placeholder="<?php echo esc_attr( $d['message'] ); ?>" data-preview="message"><?php echo esc_textarea( $s['message'] ); ?></textarea>
					<span class="description parichaya-help"><?php esc_html_e( 'Say plainly what you save (name, email, company, phone, IP address, location), where it comes from, and that no account is created. Clear wording is what makes the consent valid.', 'parichaya' ); ?></span></p>
					<div class="parichaya-row">
						<p><label for="parichaya-allow"><?php esc_html_e( 'Allow button', 'parichaya' ); ?></label>
						<input type="text" id="parichaya-allow" name="parichaya[allow_label]" value="<?php echo esc_attr( $s['allow_label'] ); ?>" placeholder="<?php echo esc_attr( $d['allow_label'] ); ?>" data-preview="allow" /></p>
						<p><label for="parichaya-deny"><?php esc_html_e( 'Deny button', 'parichaya' ); ?></label>
						<input type="text" id="parichaya-deny" name="parichaya[deny_label]" value="<?php echo esc_attr( $s['deny_label'] ); ?>" placeholder="<?php echo esc_attr( $d['deny_label'] ); ?>" data-preview="deny" /></p>
					</div>
					<p><label for="parichaya-thanks"><?php /* translators: %s stays as it is: it stands for the visitor's first name. */ esc_html_e( 'Thank-you line (%s is the first name)', 'parichaya' ); ?></label>
					<input type="text" class="large-text" id="parichaya-thanks" name="parichaya[thanks]" value="<?php echo esc_attr( $s['thanks'] ); ?>" placeholder="<?php echo esc_attr( $d['thanks'] ); ?>" /></p>

					<h2><?php esc_html_e( 'Design', 'parichaya' ); ?></h2>
					<p><label for="parichaya-position"><?php esc_html_e( 'Position', 'parichaya' ); ?></label>
					<select id="parichaya-position" name="parichaya[position]" data-preview="position">
						<?php
						foreach ( array(
							'bottom-left'  => __( 'Bottom left card', 'parichaya' ),
							'bottom-right' => __( 'Bottom right card', 'parichaya' ),
							'center'       => __( 'Centre of the screen', 'parichaya' ),
							'bottom-bar'   => __( 'Bar along the bottom', 'parichaya' ),
						) as $k => $label ) {
							printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $s['position'], $k, false ), esc_html( $label ) );
						}
						?>
					</select></p>
					<div class="parichaya-row">
						<p><label for="parichaya-accent"><?php esc_html_e( 'Button colour', 'parichaya' ); ?></label><input type="color" id="parichaya-accent" name="parichaya[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>" data-preview="accent" /></p>
						<p><label for="parichaya-bg"><?php esc_html_e( 'Background', 'parichaya' ); ?></label><input type="color" id="parichaya-bg" name="parichaya[background]" value="<?php echo esc_attr( $s['background'] ); ?>" data-preview="bg" /></p>
						<p><label for="parichaya-text"><?php esc_html_e( 'Text', 'parichaya' ); ?></label><input type="color" id="parichaya-text" name="parichaya[text_color]" value="<?php echo esc_attr( $s['text_color'] ); ?>" data-preview="text" /></p>
						<p><label for="parichaya-radius"><?php esc_html_e( 'Corners (px)', 'parichaya' ); ?></label><input type="number" min="0" max="32" id="parichaya-radius" name="parichaya[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>" data-preview="radius" class="small-text" /></p>
					</div>
					<div class="parichaya-row">
						<p><label for="parichaya-delay"><?php esc_html_e( 'Show after (seconds)', 'parichaya' ); ?></label><input type="number" min="0" max="120" id="parichaya-delay" name="parichaya[delay]" value="<?php echo esc_attr( $s['delay'] ); ?>" class="small-text" /></p>
						<p><label for="parichaya-reask"><?php esc_html_e( 'Ask again after Deny (days)', 'parichaya' ); ?></label><input type="number" min="1" max="365" id="parichaya-reask" name="parichaya[reask_days]" value="<?php echo esc_attr( $s['reask_days'] ); ?>" class="small-text" /></p>
					</div>
					<p><label for="parichaya-exclude"><?php esc_html_e( 'Do not show on these pages (IDs, comma separated)', 'parichaya' ); ?></label>
					<input type="text" id="parichaya-exclude" name="parichaya[exclude]" value="<?php echo esc_attr( $s['exclude'] ); ?>" class="regular-text" /></p>
					<?php self::check( 'privacy_link', __( 'Link to your privacy policy page in the popup', 'parichaya' ) ); ?>
				</div>

				<div class="parichaya-col parichaya-col--preview">
					<h2><?php esc_html_e( 'Preview', 'parichaya' ); ?></h2>
					<div class="parichaya-stage" id="parichaya-stage">
						<div class="parichaya is-in parichaya--preview" id="parichaya-preview" style="--parichaya-accent:<?php echo esc_attr( $s['accent'] ); ?>;--parichaya-bg:<?php echo esc_attr( $s['background'] ); ?>;--parichaya-text:<?php echo esc_attr( $s['text_color'] ); ?>;--parichaya-radius:<?php echo esc_attr( $s['radius'] ); ?>px">
							<div class="parichaya__body">
								<p class="parichaya__title" data-show="title"><?php echo esc_html( Parichaya_Settings::text( 'title' ) ); ?></p>
								<p class="parichaya__message" data-show="message"><?php echo esc_html( Parichaya_Settings::text( 'message' ) ); ?></p>
							</div>
							<div class="parichaya__actions">
								<button type="button" class="parichaya__btn parichaya__btn--allow" tabindex="-1" data-show="allow"><?php echo esc_html( Parichaya_Settings::text( 'allow_label' ) ); ?></button>
								<button type="button" class="parichaya__btn parichaya__btn--deny" tabindex="-1" data-show="deny"><?php echo esc_html( Parichaya_Settings::text( 'deny_label' ) ); ?></button>
							</div>
						</div>
					</div>
					<p class="description"><?php esc_html_e( 'Allow and Deny are the same size on purpose: refusing must be as easy as agreeing. The popup has no close button: it stays until the visitor clicks Allow or Deny.', 'parichaya' ); ?></p>
				</div>
			</div>

			<h2><?php esc_html_e( 'Where names and emails come from (after Allow)', 'parichaya' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Parichaya tries these in order and stops at the first one that has the visitor\'s details. Nothing is read or sent before the visitor clicks Allow.', 'parichaya' ); ?></p>
			<div class="parichaya-sources">
				<?php
				self::check( 'src_account', __( 'Their account on this website (logged-in visitors)', 'parichaya' ) );
				self::check( 'src_woocommerce', __( 'WooCommerce: the billing details a guest already entered in this browser', 'parichaya' ) );
				self::check( 'src_comment', __( 'Saved comment details (WordPress\'s "Save my name and email" cookie)', 'parichaya' ) );
				self::check( 'src_email_link', __( 'Newsletter links that carry the reader\'s email', 'parichaya' ) );
				?>
				<p class="parichaya-indent">
					<label for="parichaya-email-param"><?php esc_html_e( 'Link parameter for email', 'parichaya' ); ?></label> <input type="text" id="parichaya-email-param" name="parichaya[email_param]" value="<?php echo esc_attr( $s['email_param'] ); ?>" class="parichaya-param" />
					<label for="parichaya-name-param"><?php esc_html_e( 'for name', 'parichaya' ); ?></label> <input type="text" id="parichaya-name-param" name="parichaya[name_param]" value="<?php echo esc_attr( $s['name_param'] ); ?>" class="parichaya-param" />
					<label for="parichaya-first-param"><?php esc_html_e( 'first name', 'parichaya' ); ?></label> <input type="text" id="parichaya-first-param" name="parichaya[first_param]" value="<?php echo esc_attr( $s['first_param'] ); ?>" class="parichaya-param" />
					<label for="parichaya-last-param"><?php esc_html_e( 'last name', 'parichaya' ); ?></label> <input type="text" id="parichaya-last-param" name="parichaya[last_param]" value="<?php echo esc_attr( $s['last_param'] ); ?>" class="parichaya-param" />
					<label for="parichaya-phone-param"><?php esc_html_e( 'phone', 'parichaya' ); ?></label> <input type="text" id="parichaya-phone-param" name="parichaya[phone_param]" value="<?php echo esc_attr( $s['phone_param'] ); ?>" class="parichaya-param" />
					<span class="description parichaya-help">
						<?php
						/* translators: %s: example link. */
						echo esc_html( sprintf( __( 'Example for Mailchimp: %s. The address is taken out of the address bar straight away and is only used if the reader clicks Allow. Anyone can type such a link, so these addresses are marked "not confirmed".', 'parichaya' ), home_url( '/?' . $s['email_param'] . '=*|EMAIL|*&' . $s['first_param'] . '=*|FNAME|*&' . $s['last_param'] . '=*|LNAME|*&' . $s['phone_param'] . '=*|PHONE|*' ) ) );
						?>
					</span>
				</p>
				<?php self::check( 'src_google', __( 'Google: ask Google to share the visitor\'s name and email (needs the Google setup)', 'parichaya' ), __( 'Google shows its own small window, "Use this site with Google", where the visitor picks their account. Google confirms the email address.', 'parichaya' ) ); ?>
			</div>

			<h2><?php esc_html_e( 'What is saved with the name and email', 'parichaya' ); ?></h2>
			<p class="description"><?php esc_html_e( 'First and last name are always saved separately. Passwords and card details are never read or saved. If you change these, make sure the popup message still says what you save.', 'parichaya' ); ?></p>
			<div class="parichaya-sources">
				<?php
				self::check( 'store_phone', __( 'Phone number, when the visitor already gave it to this website (account, WooCommerce billing) or it is in the newsletter link', 'parichaya' ) );
				self::check( 'store_company', __( 'Company website, taken from a work email address (for example name@acme.com gives acme.com; Gmail, Yahoo, Outlook and similar are skipped)', 'parichaya' ) );
				self::check( 'store_ip', __( 'IP address', 'parichaya' ), __( 'Saved with visitor details, and with every answer in the Consent log, Deny included.', 'parichaya' ) );
				self::check( 'store_location', __( 'Approximate location: city, region, country (worked out from the IP address on your own server)', 'parichaya' ) );
				?>
			</div>

			<h2 id="parichaya-location"><?php esc_html_e( 'Location and IP address', 'parichaya' ); ?></h2>
			<?php $geo = Parichaya_Geo::status(); ?>
			<p class="description"><?php esc_html_e( 'The location is looked up on your own server; visitors\' IP addresses are not sent to any outside service. Parichaya uses, in this order: Cloudflare\'s visitor location headers (when your site is behind Cloudflare), a free MaxMind GeoLite2 City database, and WooCommerce\'s geolocation (country only, unless you set it up with city data).', 'parichaya' ); ?></p>
			<p><label for="parichaya-ip-header"><?php esc_html_e( 'Your site is behind', 'parichaya' ); ?></label>
			<select id="parichaya-ip-header" name="parichaya[ip_header]">
				<option value="" <?php selected( $s['ip_header'], '' ); ?>><?php esc_html_e( 'Nothing, or Cloudflare (found automatically)', 'parichaya' ); ?></option>
				<option value="x-forwarded-for" <?php selected( $s['ip_header'], 'x-forwarded-for' ); ?>><?php esc_html_e( 'Another proxy or CDN that sends X-Forwarded-For', 'parichaya' ); ?></option>
				<option value="x-real-ip" <?php selected( $s['ip_header'], 'x-real-ip' ); ?>><?php esc_html_e( 'A proxy that sends X-Real-IP', 'parichaya' ); ?></option>
			</select>
			<span class="description parichaya-help"><?php esc_html_e( 'Only choose a proxy if your site really is behind one: otherwise visitors could fake their address. Cloudflare is recognised from its own addresses, so it needs no setting.', 'parichaya' ); ?></span></p>
			<?php if ( Parichaya_Geo::via_cloudflare() ) : ?>
				<p class="parichaya-ok">&#10003; <?php esc_html_e( 'This page came through Cloudflare. For city and region, switch on Rules › Managed Transforms › "Add visitor location headers" in Cloudflare.', 'parichaya' ); ?></p>
			<?php endif; ?>
			<p><strong><?php esc_html_e( 'MaxMind GeoLite2 City (free)', 'parichaya' ); ?></strong><br />
			<span class="description"><?php echo wp_kses_post( __( 'Sign up for a free account at <a href="https://www.maxmind.com/en/geolite2/signup" target="_blank" rel="noopener">maxmind.com</a>, then under <strong>Manage License Keys</strong> create a key. Paste your account ID and the key here. Parichaya downloads the database (about 60 MB) to your uploads folder and refreshes it every week.', 'parichaya' ) ); ?></span></p>
			<div class="parichaya-row">
				<p><label for="parichaya-mm-account"><?php esc_html_e( 'Account ID', 'parichaya' ); ?></label>
				<input type="text" id="parichaya-mm-account" name="parichaya[maxmind_account]" value="<?php echo esc_attr( $s['maxmind_account'] ); ?>" class="regular-text" autocomplete="off" /></p>
				<p><label for="parichaya-mm-key"><?php esc_html_e( 'Licence key', 'parichaya' ); ?></label>
				<input type="password" id="parichaya-mm-key" name="parichaya[maxmind_key]" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo '' !== $s['maxmind_key'] ? esc_attr__( 'Saved. Leave empty to keep it.', 'parichaya' ) : ''; ?>" /></p>
			</div>
			<?php if ( '' !== $s['maxmind_key'] ) : ?>
				<?php self::check( 'maxmind_forget', __( 'Remove the saved licence key', 'parichaya' ) ); ?>
			<?php endif; ?>
			<p>
				<?php
				if ( $geo['exists'] ) {
					echo '<span class="parichaya-ok">&#10003; ' . esc_html(
						sprintf(
							/* translators: 1: database date, 2: file size. */
							__( 'Location database ready (data from %1$s, %2$s).', 'parichaya' ),
							$geo['built'] ? wp_date( get_option( 'date_format' ), $geo['built'] ) : '?',
							size_format( $geo['size'] )
						)
					) . '</span>';
				} else {
					esc_html_e( 'No location database yet.', 'parichaya' );
				}
				if ( '' !== $geo['error'] ) {
					echo ' <span class="parichaya-error">' . esc_html( $geo['error'] ) . '</span>';
				}
				?>
			</p>
			<p class="description"><?php esc_html_e( 'This product includes GeoLite2 data created by MaxMind, available from https://www.maxmind.com.', 'parichaya' ); ?></p>

			<h2><?php esc_html_e( 'Accounts', 'parichaya' ); ?></h2>
			<?php self::check( 'create_accounts', __( 'Create a website account for visitors who share through Google, and log them in', 'parichaya' ), __( 'Off by default: Parichaya only saves name and email. When on, new visitors get a Subscriber (or WooCommerce Customer) account with no password to remember. Existing accounts that can edit content are never logged in this way.', 'parichaya' ) ); ?>

			<h2><?php esc_html_e( 'Privacy', 'parichaya' ); ?></h2>
			<?php self::check( 'sync_return', __( 'Visitors who clicked Allow but had no account to share from: try again quietly on later visits (details your site has learned since, then Google)', 'parichaya' ) ); ?>
			<?php self::check( 'respect_gpc', __( 'Do not ask visitors whose browser sends "Global Privacy Control" (they already said no to data sharing)', 'parichaya' ) ); ?>
			<p><label for="parichaya-retention"><?php esc_html_e( 'Delete visitors not seen for (days, 0 = keep)', 'parichaya' ); ?></label>
			<input type="number" min="0" max="3650" id="parichaya-retention" name="parichaya[retention_days]" value="<?php echo esc_attr( $s['retention_days'] ); ?>" class="small-text" /></p>
			<?php self::check( 'delete_data', __( 'Delete all Parichaya data when the plugin is deleted', 'parichaya' ) ); ?>
			<p class="description parichaya-help">
				<?php
				/* translators: %s: shortcode. */
				echo esc_html( sprintf( __( 'Add %s to your privacy policy page: it shows visitors what you hold about them, with "Remove my details" and "Ask me again" buttons. Visitors can also ask you through WordPress\'s Tools › Export/Erase Personal Data, which include Parichaya.', 'parichaya' ), '[parichaya_privacy]' ) );
				?>
			</p>
			<?php submit_button(); ?>
		</form>
		<?php if ( '' !== $s['maxmind_key'] ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="parichaya-geo-form">
				<?php wp_nonce_field( 'parichaya_geo_update' ); ?>
				<input type="hidden" name="action" value="parichaya_geo_update" />
				<?php submit_button( $geo['exists'] ? __( 'Update the location database now', 'parichaya' ) : __( 'Download the location database now', 'parichaya' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save settings.
	 */
	public static function save() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'parichaya' ) );
		}
		check_admin_referer( 'parichaya_save' );
		$in = isset( $_POST['parichaya'] ) && is_array( $_POST['parichaya'] ) ? wp_unslash( $_POST['parichaya'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in Parichaya_Settings::sanitize().
		// The Google Client ID lives on the Google setup screen; keep it.
		if ( ! isset( $in['google_client'] ) ) {
			$in['google_client'] = Parichaya_Settings::get( 'google_client' );
		}
		// Secrets are never printed back into the page: empty means keep them.
		foreach ( Parichaya_Settings::secret_keys() as $k ) {
			$forget = 'maxmind_key' === $k ? 'maxmind_forget' : $k . '_forget';
			if ( ! empty( $in[ $forget ] ) ) {
				$in[ $k ] = '';
			} elseif ( ! isset( $in[ $k ] ) || '' === trim( (string) $in[ $k ] ) ) {
				$in[ $k ] = Parichaya_Settings::get( $k );
			}
		}
		$had_key = '' !== Parichaya_Settings::get( 'maxmind_key' );
		Parichaya_Settings::save( $in );
		// First key saved: fetch the database straight away (in the background).
		if ( ! $had_key && '' !== Parichaya_Settings::get( 'maxmind_key' ) && ! Parichaya_Geo::status()['exists'] ) {
			wp_schedule_single_event( time(), Parichaya_Geo::CRON );
		}
		$back = isset( $_POST['parichaya_back'] ) ? sanitize_key( wp_unslash( $_POST['parichaya_back'] ) ) : 'parichaya-settings';
		$back = in_array( $back, array( 'parichaya-google', 'parichaya-accounts' ), true ) ? $back : 'parichaya-settings';
		wp_safe_redirect( admin_url( 'admin.php?page=' . $back . '&parichaya_msg=saved' ) );
		exit;
	}

	/**
	 * Keep every other setting as it is when a page saves only some of them (secrets are left
	 * out: the save keeps them).
	 *
	 * @param string[] $except Settings this page has its own fields for.
	 */
	private static function hidden_settings( $except ) {
		$skip = array_merge( $except, Parichaya_Settings::secret_keys() );
		foreach ( Parichaya_Settings::all() as $k => $v ) {
			if ( ! in_array( $k, $skip, true ) ) {
				printf( '<input type="hidden" name="parichaya[%s]" value="%s" />', esc_attr( $k ), esc_attr( (string) $v ) );
			}
		}
	}

	/**
	 * A text or secret field.
	 *
	 * @param string $key    Setting.
	 * @param string $label  Label.
	 * @param bool   $secret Never print the value.
	 * @param bool   $area   Textarea.
	 */
	private static function field( $key, $label, $secret = false, $area = false ) {
		$v  = (string) Parichaya_Settings::get( $key );
		$id = 'parichaya-' . str_replace( '_', '-', $key );
		echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><br />';
		$ph = $secret && '' !== $v ? __( 'Saved. Leave empty to keep it.', 'parichaya' ) : '';
		if ( $area ) {
			echo '<textarea class="large-text code" rows="5" id="' . esc_attr( $id ) . '" name="parichaya[' . esc_attr( $key ) . ']" placeholder="' . esc_attr( $ph ) . '" autocomplete="off"></textarea>';
		} else {
			printf(
				'<input type="%1$s" class="regular-text code" id="%2$s" name="parichaya[%3$s]" value="%4$s" placeholder="%5$s" autocomplete="%6$s" />',
				$secret ? 'password' : 'text',
				esc_attr( $id ),
				esc_attr( $key ),
				esc_attr( $secret ? '' : $v ),
				esc_attr( $ph ),
				$secret ? 'new-password' : 'off'
			);
		}
		echo '</p>';
		if ( $secret && '' !== $v ) {
			self::check( $key . '_forget', __( 'Remove the saved secret', 'parichaya' ) );
		}
	}

	/**
	 * Microsoft, Apple and Yahoo setup.
	 */
	public static function accounts_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		self::header( 'parichaya-accounts', __( 'Microsoft, Apple and Yahoo', 'parichaya' ) );
		$pretty = '' !== (string) get_option( 'permalink_structure' );
		$ok     = '<span class="parichaya-ok">&#10003; ' . esc_html__( 'Ready', 'parichaya' ) . '</span>';
		$no     = '<span class="description">' . esc_html__( 'Not set up', 'parichaya' ) . '</span>';
		?>
		<div class="parichaya-guide">
			<p><?php esc_html_e( 'After a visitor clicks Allow, Parichaya first uses details your site already has, then Google. If Google finds no account, the popup offers these accounts in this order: Microsoft, Apple, Yahoo, with a Skip button. Each one opens its own small window where the visitor chooses to share. If the visitor does nothing, the popup closes by itself and their consent is saved; on later visits Parichaya quietly tries again.', 'parichaya' ); ?></p>
			<p class="description"><?php esc_html_e( 'These companies only let a website get a visitor\'s details after the visitor clicks and agrees in their window. They also ask websites to label the button "Continue with …".', 'parichaya' ); ?></p>
			<?php if ( ! $pretty ) : ?>
				<div class="notice notice-warning inline"><p><?php echo wp_kses_post( __( 'Microsoft and Apple need return addresses without "?" in them. Choose any option except "Plain" under <a href="options-permalink.php">Settings › Permalinks</a> first.', 'parichaya' ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! is_ssl() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Your site is not using HTTPS. Microsoft, Apple and Yahoo only send visitors back to HTTPS addresses.', 'parichaya' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'parichaya_save' ); ?>
				<input type="hidden" name="action" value="parichaya_save" />
				<input type="hidden" name="parichaya_back" value="parichaya-accounts" />
				<?php self::hidden_settings( array( 'src_microsoft', 'src_apple', 'src_yahoo', 'ms_client', 'apple_client', 'apple_team', 'apple_key_id', 'yahoo_client' ) ); ?>

				<h2><?php esc_html_e( 'Microsoft (Outlook, Hotmail, Office 365)', 'parichaya' ); ?> <?php echo Parichaya_Oauth::ready( 'microsoft' ) ? wp_kses_post( $ok ) : wp_kses_post( $no ); ?></h2>
				<p class="description"><?php esc_html_e( 'Free. About 10 minutes. Work accounts also give you the company domain.', 'parichaya' ); ?></p>
				<ol>
					<li><?php echo wp_kses_post( __( 'Open <a href="https://entra.microsoft.com/#view/Microsoft_AAD_RegisteredApps/ApplicationsListBlade" target="_blank" rel="noopener">Microsoft Entra › App registrations</a> (sign in with any Microsoft account) and press <strong>New registration</strong>.', 'parichaya' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Name: your site name. Supported account types: <strong>Accounts in any organizational directory and personal Microsoft accounts</strong>.', 'parichaya' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Redirect URI: choose <strong>Web</strong> and paste:', 'parichaya' ) ); ?> <code class="parichaya-copy"><?php echo esc_html( Parichaya_Oauth::redirect_uri( 'microsoft' ) ); ?></code></li>
					<li><?php echo wp_kses_post( __( 'Press <strong>Register</strong> and copy the <strong>Application (client) ID</strong> below.', 'parichaya' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Go to <strong>Certificates &amp; secrets › New client secret</strong>, choose 24 months, and copy the <strong>Value</strong> (not the Secret ID) below. Put a reminder in your calendar: the secret stops working when it expires.', 'parichaya' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Optional: under <strong>Branding &amp; properties</strong> add your logo and privacy policy link, so visitors see your name instead of "unverified".', 'parichaya' ) ); ?></li>
				</ol>
				<?php
				self::check( 'src_microsoft', __( 'Offer Microsoft', 'parichaya' ) );
				self::field( 'ms_client', __( 'Application (client) ID', 'parichaya' ) );
				self::field( 'ms_secret', __( 'Client secret value', 'parichaya' ), true );
				?>

				<h2><?php esc_html_e( 'Apple', 'parichaya' ); ?> <?php echo Parichaya_Oauth::ready( 'apple' ) ? wp_kses_post( $ok ) : wp_kses_post( $no ); ?></h2>
				<p class="description"><?php esc_html_e( 'Needs an Apple Developer Program membership (99 USD a year). Visitors may choose "Hide my email": you then get a private address @privaterelay.appleid.com that forwards to them, and to email them you must register your sending domain with Apple.', 'parichaya' ); ?></p>
				<ol>
					<li><?php echo wp_kses_post( __( 'In <a href="https://developer.apple.com/account/resources/identifiers/list" target="_blank" rel="noopener">Certificates, Identifiers &amp; Profiles</a>, create an <strong>App ID</strong> with <strong>Sign in with Apple</strong> ticked.', 'parichaya' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Create a <strong>Services ID</strong> (for example com.yoursite.web). This is your client ID. Tick <strong>Sign in with Apple</strong>, press <strong>Configure</strong>, pick the App ID, add your domain and this return URL:', 'parichaya' ) ); ?> <code class="parichaya-copy"><?php echo esc_html( Parichaya_Oauth::redirect_uri( 'apple' ) ); ?></code></li>
					<li><?php echo wp_kses_post( __( 'Under <strong>Keys</strong>, create a key with <strong>Sign in with Apple</strong>, download the .p8 file (only possible once) and note the <strong>Key ID</strong>. Your <strong>Team ID</strong> is at the top right of the developer page.', 'parichaya' ) ); ?></li>
					<li><?php esc_html_e( 'Open the .p8 file in a text editor and paste all of it, including the BEGIN and END lines, below.', 'parichaya' ); ?></li>
				</ol>
				<?php
				self::check( 'src_apple', __( 'Offer Apple', 'parichaya' ) );
				self::field( 'apple_client', __( 'Services ID', 'parichaya' ) );
				self::field( 'apple_team', __( 'Team ID', 'parichaya' ) );
				self::field( 'apple_key_id', __( 'Key ID', 'parichaya' ) );
				self::field( 'apple_p8', __( 'Private key (.p8 file contents)', 'parichaya' ), true, true );
				?>

				<h2><?php esc_html_e( 'Yahoo (also AOL accounts)', 'parichaya' ); ?> <?php echo Parichaya_Oauth::ready( 'yahoo' ) ? wp_kses_post( $ok ) : wp_kses_post( $no ); ?></h2>
				<p class="description"><?php esc_html_e( 'Free. About 5 minutes.', 'parichaya' ); ?></p>
				<ol>
					<li><?php echo wp_kses_post( __( 'Open <a href="https://developer.yahoo.com/apps/create/" target="_blank" rel="noopener">Yahoo Developer › Create an App</a>.', 'parichaya' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Application type: <strong>Web Application</strong>. Redirect URI:', 'parichaya' ) ); ?> <code class="parichaya-copy"><?php echo esc_html( Parichaya_Oauth::redirect_uri( 'yahoo' ) ); ?></code></li>
					<li><?php echo wp_kses_post( __( 'Under <strong>OpenID Connect Permissions</strong> tick <strong>Email</strong> and <strong>Profile</strong>, create the app, and copy the <strong>Client ID</strong> and <strong>Client Secret</strong> below.', 'parichaya' ) ); ?></li>
				</ol>
				<?php
				self::check( 'src_yahoo', __( 'Offer Yahoo', 'parichaya' ) );
				self::field( 'yahoo_client', __( 'Client ID', 'parichaya' ) );
				self::field( 'yahoo_secret', __( 'Client secret', 'parichaya' ), true );
				submit_button();
				?>
			</form>
			<h2><?php esc_html_e( 'What these companies share', 'parichaya' ); ?></h2>
			<p><?php esc_html_e( 'Name and email address only. They never share passwords, payment details or phone numbers this way, and no account is created on your website.', 'parichaya' ); ?></p>
		</div>
		</div>
		<?php
	}

	/**
	 * Google setup guide.
	 */
	public static function google_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$s      = Parichaya_Settings::all();
		$origin = untrailingslashit( home_url() );
		$parts  = wp_parse_url( $origin );
		$origin = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
		self::header( 'parichaya-google', __( 'Google setup', 'parichaya' ) );
		?>
		<div class="parichaya-guide">
			<p><?php esc_html_e( 'Google needs to know your website before it will share a visitor\'s name and email with it. This is free and takes about 5 minutes. You only do it once.', 'parichaya' ); ?></p>
			<ol>
				<li><?php echo wp_kses_post( __( 'Open the <a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener">Google Cloud console</a> and create a project (any name, for example your site name).', 'parichaya' ) ); ?></li>
				<li><?php echo wp_kses_post( __( 'Go to <a href="https://console.cloud.google.com/auth/branding" target="_blank" rel="noopener">Google Auth Platform › Branding</a>. Enter your site name, support email and logo, and add your privacy policy link. Under <strong>Audience</strong> choose <strong>External</strong> and press <strong>Publish app</strong>. Name, email and profile need no Google review.', 'parichaya' ) ); ?></li>
				<li><?php echo wp_kses_post( __( 'Go to <a href="https://console.cloud.google.com/auth/clients" target="_blank" rel="noopener">Clients</a> › <strong>Create client</strong>, and choose <strong>Web application</strong>.', 'parichaya' ) ); ?></li>
				<li>
					<?php echo wp_kses_post( __( 'Under <strong>Authorized JavaScript origins</strong> add this address exactly:', 'parichaya' ) ); ?>
					<code class="parichaya-copy"><?php echo esc_html( $origin ); ?></code>
					<?php esc_html_e( 'If your site also opens without "www" (or with it), add that address too. No redirect address is needed.', 'parichaya' ); ?>
				</li>
				<li>
				<?php
				/* translators: %s: how a Google client ID ends. */
				echo wp_kses_post( sprintf( __( 'Press <strong>Create</strong>, copy the <strong>Client ID</strong> (it ends in <code>%s</code>) and paste it below. You do not need the client secret.', 'parichaya' ), esc_html( self::GOOGLE_ID_END ) ) );
				?>
				</li>
			</ol>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'parichaya_save' ); ?>
				<input type="hidden" name="action" value="parichaya_save" />
				<input type="hidden" name="parichaya_back" value="parichaya-google" />
				<?php
				self::hidden_settings( array( 'google_client' ) );
				?>
				<p><label for="parichaya-client"><strong><?php esc_html_e( 'Google Client ID', 'parichaya' ); ?></strong></label><br />
				<input type="text" class="large-text code" id="parichaya-client" name="parichaya[google_client]" value="<?php echo esc_attr( $s['google_client'] ); ?>" placeholder="<?php echo esc_attr( '1234567890-abc123' . self::GOOGLE_ID_END ); ?>" /></p>
				<?php if ( '' !== $s['google_client'] ) : ?>
					<p class="parichaya-ok">&#10003; <?php esc_html_e( 'Google is set up. Visitors who click Allow and are signed in to Google in their browser will see Google\'s small "Use this site with Google" window.', 'parichaya' ); ?></p>
				<?php endif; ?>
				<?php if ( ! function_exists( 'openssl_verify' ) ) : ?>
					<p class="notice notice-error inline"><?php esc_html_e( 'Your server\'s PHP has no OpenSSL extension, so Google answers cannot be checked. Ask your host to enable it.', 'parichaya' ); ?></p>
				<?php endif; ?>
				<?php submit_button( __( 'Save Client ID', 'parichaya' ) ); ?>
			</form>
			<h2><?php esc_html_e( 'What visitors see', 'parichaya' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Your Parichaya popup with Allow and Deny.', 'parichaya' ); ?></li>
				<li><?php esc_html_e( 'After Allow, if your site does not know them yet: Google\'s own small window, "Use [your site] with Google", with their account. One tap shares name and email.', 'parichaya' ); ?></li>
				<li><?php esc_html_e( 'A short thank-you line. No account is created unless you switched that on.', 'parichaya' ); ?></li>
			</ol>
			<p class="description"><?php esc_html_e( 'Google\'s window only appears for visitors signed in to Google in that browser. Others see a short "nothing was shared" note, and you can ask them again later.', 'parichaya' ); ?></p>
		</div>
		</div>
		<?php
	}

	/**
	 * CSV download.
	 */
	public static function export() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'parichaya' ) );
		}
		check_admin_referer( 'parichaya_export' );
		$sources = Parichaya_Store::sources();
		$list    = Parichaya_Store::query( array_merge( self::filters(), array( 'all' => true ) ) );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=parichaya-visitors-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming the download.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 mark for Excel.
		fputcsv( $out, array( 'Name', 'First name', 'Last name', 'Email', 'Phone', 'Company domain', 'City', 'Region', 'Country', 'Location', 'IP address', 'Source', 'Confirmed', 'Allowed on (UTC)', 'Last visit (UTC)', 'Visits', 'Last page seen', 'Last page title', 'Last page seen at (UTC)', 'Pages viewed', 'Wording version', 'Consent page' ) );
		foreach ( $list['rows'] as $r ) {
			$lp = self::last_page( $r );
			fputcsv(
				$out,
				array_map(
					array( __CLASS__, 'cell' ),
					array( $r->name, $r->first_name, $r->last_name, $r->email, $r->phone, $r->company, $r->city, $r->region, $r->country, Parichaya_Geo::label( $r ), $r->ip, isset( $sources[ $r->source ] ) ? $sources[ $r->source ] : $r->source, (int) $r->verified ? 'yes' : 'no', $r->first_seen, $r->last_seen, (int) $r->visits, $lp['url'], (string) $r->last_page_title, '' !== $lp['url'] ? $lp['raw'] : '', (int) $r->pages, $r->consent_version, $r->consent_page )
				)
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming the download.
		exit;
	}

	/**
	 * Stop spreadsheet formulas in exported cells.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function cell( $v ) {
		$v = (string) $v;
		return '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ? "'" . $v : $v;
	}

	/**
	 * Delete one visitor.
	 */
	public static function delete() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'parichaya' ) );
		}
		check_admin_referer( 'parichaya_delete' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( $id ) {
			Parichaya_Store::delete( $id );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&parichaya_msg=deleted' ) );
		exit;
	}
}
