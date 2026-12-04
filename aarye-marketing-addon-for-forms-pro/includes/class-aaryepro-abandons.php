<?php
/**
 * Abandoned forms (Pro): a history of every form someone started filling in and left without sending.
 * Each one is saved with its time, page, source and campaign, the last field touched, the fields that
 * were filled in, the pages viewed before, and whether the same visitor sent the form later. What
 * was typed is kept only when that setting is switched on.
 *
 * @package AaryeMarketingAddonPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Abandoned forms.
 */
class AARYEPRO_Abandons {

	const PAGE = 'aarye-leads-abandoned';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_filter( 'aarye_setting_defaults', array( __CLASS__, 'defaults' ) );
		add_action( 'aarye_settings_rows', array( __CLASS__, 'settings_rows' ), 12 );
		add_filter( 'aarye_save_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'aarye_admin_menu', array( __CLASS__, 'menu' ), 6, 2 );
		add_action( 'aarye_entry_cards', array( __CLASS__, 'entry_card' ), 12 );
		add_action( 'admin_post_aaryepro_abandons_csv', array( __CLASS__, 'csv' ) );
		add_action( 'admin_post_aaryepro_abandon_delete', array( __CLASS__, 'delete' ) );
		add_action( 'aaryepro_daily', array( __CLASS__, 'prune' ) );
	}

	/**
	 * Setting defaults.
	 *
	 * @param array $defaults Defaults.
	 * @return array
	 */
	public static function defaults( $defaults ) {
		$defaults['pro_abandons']       = 'yes';
		$defaults['pro_abandon_values'] = 'no';
		return $defaults;
	}

	/**
	 * Settings rows.
	 *
	 * @param array $s Settings.
	 */
	public static function settings_rows( $s ) {
		?>
		<tr>
			<th><?php esc_html_e( 'Abandoned forms (Pro)', 'aarye-marketing-addon-for-forms-pro' ); ?></th>
			<td>
				<label><input type="checkbox" name="pro_abandons" value="yes" <?php checked( isset( $s['pro_abandons'] ) ? $s['pro_abandons'] : 'yes', 'yes' ); ?> /> <?php esc_html_e( 'Keep a history of forms started and left without sending (time, page, source, fields filled in, last field)', 'aarye-marketing-addon-for-forms-pro' ); ?></label><br />
				<label><input type="checkbox" name="pro_abandon_values" value="yes" <?php checked( isset( $s['pro_abandon_values'] ) ? $s['pro_abandon_values'] : 'no', 'yes' ); ?> /> <?php esc_html_e( 'Also keep what was typed, so you can follow up (passwords, card numbers and files are never kept)', 'aarye-marketing-addon-for-forms-pro' ); ?></label>
				<p class="description"><?php esc_html_e( 'People who leave a form have not sent it to you: keep what they typed only if your privacy policy says so (for example "we may contact you about a form you started"). The history is kept as long as page views.', 'aarye-marketing-addon-for-forms-pro' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the rows.
	 *
	 * @param array $values Values.
	 * @return array
	 */
	public static function save_settings( $values ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked by the free plugin before this filter runs.
		$values['pro_abandons']       = isset( $_POST['pro_abandons'] ) ? 'yes' : 'no';
		$values['pro_abandon_values'] = isset( $_POST['pro_abandon_values'] ) ? 'yes' : 'no';
		// phpcs:enable
		return $values;
	}

	/**
	 * Save one abandoned form.
	 *
	 * @param array      $ev      Event from the browser: p, f, fld (last field), fl (fields filled in), v (values), u (page), s (seconds).
	 * @param string     $visitor Visitor ID.
	 * @param string     $ip      IP address.
	 * @param array|null $touch   Visit source.
	 */
	public static function record( $ev, $visitor, $ip, $touch ) {
		global $wpdb;
		if ( ! AARYE_Settings::on( 'pro_abandons' ) ) {
			return;
		}
		$filled = array();
		foreach ( isset( $ev['fl'] ) && is_array( $ev['fl'] ) ? array_slice( $ev['fl'], 0, 30 ) : array() as $label ) {
			if ( is_scalar( $label ) && '' !== trim( (string) $label ) ) {
				$filled[] = mb_substr( sanitize_text_field( (string) $label ), 0, 100 );
			}
		}
		$values = array();
		if ( AARYE_Settings::on( 'pro_abandon_values' ) && isset( $ev['v'] ) && is_array( $ev['v'] ) ) {
			foreach ( array_slice( $ev['v'], 0, 30 ) as $pair ) {
				if ( ! is_array( $pair ) || ! isset( $pair[0], $pair[1] ) || ! is_scalar( $pair[1] ) ) {
					continue;
				}
				$label = mb_substr( sanitize_text_field( (string) $pair[0] ), 0, 100 );
				$value = mb_substr( sanitize_textarea_field( (string) $pair[1] ), 0, 500 );
				// Never card numbers, even if a field was not named as one.
				if ( '' === $value || preg_match( '/\b(?:\d[ -]?){13,19}\b/', $value ) || preg_match( '/pass|card|cvv|cvc|iban/i', $label ) ) {
					continue;
				}
				$values[] = array( $label, $value );
			}
		}
		$page   = isset( $ev['u'] ) ? esc_url_raw( (string) $ev['u'] ) : '';
		$parts  = AARYE_Sources::is_own( $page ) ? wp_parse_url( $page ) : null;
		$path   = $parts ? ( isset( $parts['path'] ) ? $parts['path'] : '/' ) . ( ! empty( $parts['query'] ) ? '?' . $parts['query'] : '' ) : '';
		$source = AARYE_Sources::classify( $touch ? $touch : array() );
		$ua     = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			AARYEPRO_DB::table( 'abandons' ),
			array(
				'left_at'      => current_time( 'mysql', true ),
				'form_plugin'  => sanitize_key( (string) $ev['p'] ),
				'form_id'      => mb_substr( sanitize_text_field( (string) $ev['f'] ), 0, 64 ),
				'visitor_id'   => substr( preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $visitor ) ), 0, 32 ),
				'page'         => mb_substr( $path, 0, 500 ),
				'last_field'   => isset( $ev['fld'] ) ? mb_substr( sanitize_text_field( (string) $ev['fld'] ), 0, 100 ) : '',
				'filled'       => wp_json_encode( $filled ),
				'typed'        => $values ? wp_json_encode( $values ) : '',
				'seconds'      => isset( $ev['s'] ) ? min( 86400, absint( $ev['s'] ) ) : 0,
				'ip'           => AARYE_Settings::on( 'store_ip' ) ? $ip : '',
				'device'       => AARYE_Tracker::device( $ua ),
				'channel'      => mb_substr( (string) $source['channel'], 0, 30 ),
				'source_label' => mb_substr( (string) $source['label'], 0, 150 ),
				'campaign'     => mb_substr( (string) $source['campaign'], 0, 255 ),
				'ad'           => mb_substr( (string) $source['ad'], 0, 255 ),
			)
		);
	}

	/**
	 * The entry the same visitor sent from this form afterwards (up to 30 days later), if any.
	 *
	 * @param object $a Abandoned form.
	 * @return object|null
	 */
	public static function sent_later( $a ) {
		global $wpdb;
		$t     = AARYE_Entries::table();
		$until = gmdate( 'Y-m-d H:i:s', strtotime( $a->left_at . ' UTC' ) + 30 * DAY_IN_SECONDS );
		if ( '' !== (string) $a->visitor_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $wpdb->get_row( $wpdb->prepare( "SELECT id, created_at, name FROM %i WHERE visitor_id = %s AND form_plugin = %s AND form_id = %s AND status <> 'spam' AND created_at BETWEEN %s AND %s ORDER BY id ASC LIMIT 1", $t, $a->visitor_id, $a->form_plugin, $a->form_id, gmdate( 'Y-m-d H:i:s', strtotime( $a->left_at . ' UTC' ) - 120 ), $until ) );
		}
		if ( '' !== (string) $a->ip ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $wpdb->get_row( $wpdb->prepare( "SELECT id, created_at, name FROM %i WHERE ip = %s AND form_plugin = %s AND form_id = %s AND status <> 'spam' AND created_at BETWEEN %s AND %s ORDER BY id ASC LIMIT 1", $t, $a->ip, $a->form_plugin, $a->form_id, gmdate( 'Y-m-d H:i:s', strtotime( $a->left_at . ' UTC' ) - 120 ), gmdate( 'Y-m-d H:i:s', strtotime( $a->left_at . ' UTC' ) + DAY_IN_SECONDS ) ) );
		}
		return null;
	}

	/**
	 * Name of a form.
	 *
	 * @param string $plugin Plugin.
	 * @param string $id     Form ID.
	 * @return string
	 */
	private static function form_name( $plugin, $id ) {
		static $names = null;
		if ( null === $names ) {
			$names = array();
			foreach ( AARYE_Integrations::all_forms() as $form ) {
				$names[ $form['plugin'] . ':' . $form['id'] ] = $form['title'];
			}
		}
		return isset( $names[ $plugin . ':' . $id ] ) ? $names[ $plugin . ':' . $id ] : $plugin . ' #' . $id;
	}

	/**
	 * Filters from the request.
	 *
	 * @return array days, form, sent.
	 */
	private static function filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$days = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 30;
		$form = isset( $_GET['form'] ) ? sanitize_text_field( wp_unslash( $_GET['form'] ) ) : '';
		$sent = isset( $_GET['sent'] ) ? sanitize_key( wp_unslash( $_GET['sent'] ) ) : '';
		// phpcs:enable
		return array(
			'days' => in_array( $days, array( 1, 7, 30, 90, 365 ), true ) ? $days : 30,
			'form' => preg_match( '/^[a-z0-9_-]+:[A-Za-z0-9_-]+$/', $form ) ? $form : '',
			'sent' => in_array( $sent, array( 'yes', 'no' ), true ) ? $sent : '',
		);
	}

	/**
	 * Abandoned forms for the filters, each with the entry sent later.
	 *
	 * @param array $f     Filters.
	 * @param int   $limit Rows.
	 * @return object[]
	 */
	public static function query( $f, $limit = 500 ) {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - $f['days'] * DAY_IN_SECONDS );
		if ( '' !== $f['form'] ) {
			list( $plugin, $id ) = explode( ':', $f['form'], 2 );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE left_at >= %s AND form_plugin = %s AND form_id = %s ORDER BY id DESC LIMIT %d', AARYEPRO_DB::table( 'abandons' ), $since, $plugin, $id, $limit ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE left_at >= %s ORDER BY id DESC LIMIT %d', AARYEPRO_DB::table( 'abandons' ), $since, $limit ) );
		}
		$out = array();
		foreach ( (array) $rows as $row ) {
			$row->entry = self::sent_later( $row );
			if ( ( 'yes' === $f['sent'] && ! $row->entry ) || ( 'no' === $f['sent'] && $row->entry ) ) {
				continue;
			}
			$out[] = $row;
		}
		return $out;
	}

	/**
	 * Menu item.
	 *
	 * @param string $parent_slug Parent.
	 * @param string $cap         Capability.
	 */
	public static function menu( $parent_slug, $cap ) {
		add_submenu_page( $parent_slug, __( 'Abandoned forms', 'aarye-marketing-addon-for-forms-pro' ), __( 'Abandoned forms', 'aarye-marketing-addon-for-forms-pro' ), $cap, self::PAGE, array( __CLASS__, 'page' ) );
	}

	/**
	 * Date and time in the site's time zone.
	 *
	 * @param string $gmt MySQL date (UTC).
	 * @return string
	 */
	private static function when( $gmt ) {
		return get_date_from_gmt( $gmt, get_option( 'date_format' ) . ' H:i' );
	}

	/**
	 * Short duration.
	 *
	 * @param int $s Seconds.
	 * @return string
	 */
	private static function duration( $s ) {
		$s = (int) $s;
		/* translators: 1: minutes, 2: seconds. */
		return $s >= 60 ? sprintf( __( '%1$d min %2$d s', 'aarye-marketing-addon-for-forms-pro' ), floor( $s / 60 ), $s % 60 ) : sprintf( /* translators: %d: seconds. */ __( '%d s', 'aarye-marketing-addon-for-forms-pro' ), $s );
	}

	/**
	 * Fields filled in, with what was typed when it was kept.
	 *
	 * @param object $r Row.
	 * @return array[] label, value.
	 */
	private static function fields( $r ) {
		$typed = json_decode( (string) $r->typed, true );
		if ( is_array( $typed ) && $typed ) {
			return $typed;
		}
		$filled = json_decode( (string) $r->filled, true );
		return array_map(
			static function ( $label ) {
				return array( $label, '' );
			},
			is_array( $filled ) ? $filled : array()
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		$f     = self::filters();
		$rows  = self::query( $f );
		$later = 0;
		foreach ( $rows as $r ) {
			$later += $r->entry ? 1 : 0;
		}
		$forms = AARYE_Integrations::all_forms();
		?>
		<div class="wrap aarye aaryepro-abandons">
			<h1><?php esc_html_e( 'Abandoned forms', 'aarye-marketing-addon-for-forms-pro' ); ?>
				<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'aaryepro_abandons_csv' ), $f ), admin_url( 'admin-post.php' ) ), 'aaryepro_abandons_csv' ) ); ?>"><?php esc_html_e( 'Export CSV', 'aarye-marketing-addon-for-forms-pro' ); ?></a>
			</h1>
			<?php AARYE_Admin::show_flash(); ?>
			<p class="aarye-lead"><?php esc_html_e( 'Everyone who started filling in a form and left without sending it: when, on which page, where they came from, how far they got and the pages they viewed first. "Sent later" shows the visitors who came back and sent it.', 'aarye-marketing-addon-for-forms-pro' ); ?></p>
			<?php if ( ! AARYE_Settings::on( 'pro_abandons' ) ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'The abandoned forms history is switched off in Aarye Leads > Settings.', 'aarye-marketing-addon-for-forms-pro' ); ?></p></div>
			<?php endif; ?>
			<form method="get" class="aarye-filters">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>" />
				<select name="days">
					<?php
					foreach ( array(
						1   => __( 'Today', 'aarye-marketing-addon-for-forms-pro' ),
						7   => __( 'Last 7 days', 'aarye-marketing-addon-for-forms-pro' ),
						30  => __( 'Last 30 days', 'aarye-marketing-addon-for-forms-pro' ),
						90  => __( 'Last 90 days', 'aarye-marketing-addon-for-forms-pro' ),
						365 => __( 'Last 12 months', 'aarye-marketing-addon-for-forms-pro' ),
					) as $d => $label ) :
						?>
						<option value="<?php echo esc_attr( (string) $d ); ?>" <?php selected( $f['days'], $d ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="form">
					<option value=""><?php esc_html_e( 'All forms', 'aarye-marketing-addon-for-forms-pro' ); ?></option>
					<?php foreach ( $forms as $form ) : ?>
						<?php $key = $form['plugin'] . ':' . $form['id']; ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $f['form'], $key ); ?>><?php echo esc_html( $form['title'] . ' · ' . $form['plugin_name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="sent">
					<option value=""><?php esc_html_e( 'Sent later or not', 'aarye-marketing-addon-for-forms-pro' ); ?></option>
					<option value="no" <?php selected( $f['sent'], 'no' ); ?>><?php esc_html_e( 'Never sent', 'aarye-marketing-addon-for-forms-pro' ); ?></option>
					<option value="yes" <?php selected( $f['sent'], 'yes' ); ?>><?php esc_html_e( 'Sent later', 'aarye-marketing-addon-for-forms-pro' ); ?></option>
				</select>
				<button class="button"><?php esc_html_e( 'Filter', 'aarye-marketing-addon-for-forms-pro' ); ?></button>
			</form>

			<div class="aarye-kpis">
				<div class="aarye-kpi"><b><?php echo esc_html( number_format_i18n( count( $rows ) ) ); ?></b><span><?php esc_html_e( 'Forms left unsent', 'aarye-marketing-addon-for-forms-pro' ); ?></span></div>
				<div class="aarye-kpi"><b><?php echo esc_html( number_format_i18n( count( $rows ) - $later ) ); ?></b><span><?php esc_html_e( 'Never sent', 'aarye-marketing-addon-for-forms-pro' ); ?></span></div>
				<div class="aarye-kpi aarye-kpi--paid"><b><?php echo esc_html( number_format_i18n( $later ) ); ?></b><span><?php esc_html_e( 'Came back and sent it', 'aarye-marketing-addon-for-forms-pro' ); ?></span></div>
			</div>

			<table class="widefat striped aaryepro-abandons__table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Left at', 'aarye-marketing-addon-for-forms-pro' ); ?></th>
						<th><?php esc_html_e( 'Form and page', 'aarye-marketing-addon-for-forms-pro' ); ?></th>
						<th><?php esc_html_e( 'Came from', 'aarye-marketing-addon-for-forms-pro' ); ?></th>
						<th><?php esc_html_e( 'How far they got', 'aarye-marketing-addon-for-forms-pro' ); ?></th>
						<th><?php esc_html_e( 'Visitor', 'aarye-marketing-addon-for-forms-pro' ); ?></th>
						<th><?php esc_html_e( 'Pages viewed before', 'aarye-marketing-addon-for-forms-pro' ); ?></th>
						<th><?php esc_html_e( 'Sent later', 'aarye-marketing-addon-for-forms-pro' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="7"><?php esc_html_e( 'No abandoned forms in this period.', 'aarye-marketing-addon-for-forms-pro' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $rows as $r ) : ?>
						<?php
						$fields = self::fields( $r );
						$pages  = AARYEPRO_Journey::pages( (string) $r->visitor_id, $r->left_at, 30 );
						?>
						<tr>
							<td><?php echo esc_html( self::when( $r->left_at ) ); ?></td>
							<td>
								<strong><?php echo esc_html( self::form_name( $r->form_plugin, $r->form_id ) ); ?></strong>
								<?php if ( '' !== $r->page ) : ?>
									<br /><a href="<?php echo esc_url( home_url( $r->page ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( mb_strimwidth( $r->page, 0, 60, '…' ) ); ?></a>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $r->source_label ); ?><?php if ( '' !== $r->campaign || '' !== $r->ad ) : ?><br /><span class="aarye-muted"><?php echo esc_html( implode( ' · ', array_filter( array( $r->campaign, $r->ad ) ) ) ); ?></span><?php endif; ?></td>
							<td>
								<?php if ( '' !== $r->last_field ) : ?>
									<?php echo esc_html( sprintf( /* translators: %s: field name. */ __( 'Stopped at: %s', 'aarye-marketing-addon-for-forms-pro' ), $r->last_field ) ); ?><br />
								<?php endif; ?>
								<?php if ( $fields ) : ?>
									<details><summary><?php echo esc_html( sprintf( /* translators: %d: number of fields. */ _n( '%d field filled in', '%d fields filled in', count( $fields ), 'aarye-marketing-addon-for-forms-pro' ), count( $fields ) ) ); ?></summary>
										<ul class="aaryepro-typed">
											<?php foreach ( $fields as $pair ) : ?>
												<li><b><?php echo esc_html( $pair[0] ); ?></b><?php echo '' !== (string) $pair[1] ? ': ' . esc_html( $pair[1] ) : ''; ?></li>
											<?php endforeach; ?>
										</ul>
									</details>
								<?php endif; ?>
								<?php if ( (int) $r->seconds > 0 ) : ?>
									<span class="aarye-muted"><?php echo esc_html( sprintf( /* translators: %s: duration. */ __( '%s spent filling it in', 'aarye-marketing-addon-for-forms-pro' ), self::duration( $r->seconds ) ) ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( ucfirst( (string) $r->device ) ); ?><?php echo '' !== $r->ip ? '<br /><code>' . esc_html( $r->ip ) . '</code>' : ''; ?></td>
							<td>
								<?php if ( $pages ) : ?>
									<details><summary><?php echo esc_html( sprintf( /* translators: %d: pages. */ _n( '%d page', '%d pages', count( $pages ), 'aarye-marketing-addon-for-forms-pro' ), count( $pages ) ) ); ?></summary>
										<ol class="aaryepro-pages">
											<?php foreach ( $pages as $pv ) : ?>
												<li><span class="aarye-muted"><?php echo esc_html( get_date_from_gmt( $pv->viewed_at, 'H:i' ) ); ?></span> <a href="<?php echo esc_url( home_url( $pv->url ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( '' !== $pv->title ? $pv->title : $pv->url ); ?></a></li>
											<?php endforeach; ?>
										</ol>
									</details>
								<?php else : ?>
									<span class="aarye-muted">—</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $r->entry ) : ?>
									<a class="aaryepro-yes" href="<?php echo esc_url( AARYE_Admin::url( 'entries', array( 'entry' => (int) $r->entry->id ) ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: name or entry number. */ __( 'Yes · %s', 'aarye-marketing-addon-for-forms-pro' ), '' !== (string) $r->entry->name ? $r->entry->name : '#' . (int) $r->entry->id ) ); ?></a>
								<?php else : ?>
									<span class="aarye-muted"><?php esc_html_e( 'Not sent', 'aarye-marketing-addon-for-forms-pro' ); ?></span>
								<?php endif; ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aaryepro-abandons__del">
									<input type="hidden" name="action" value="aaryepro_abandon_delete" />
									<input type="hidden" name="id" value="<?php echo esc_attr( (string) (int) $r->id ); ?>" />
									<?php wp_nonce_field( 'aaryepro_abandon_delete' ); ?>
									<button class="button-link aarye-danger"><?php esc_html_e( 'Delete', 'aarye-marketing-addon-for-forms-pro' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'A form counts as abandoned when someone typed in it and then left the page or closed the tab without sending it. "Sent later" means the same visitor (or, without cookies, the same IP address that day) sent that form within 30 days.', 'aarye-marketing-addon-for-forms-pro' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Forms this visitor left before sending the lead.
	 *
	 * @param object $e Entry.
	 */
	public static function entry_card( $e ) {
		global $wpdb;
		if ( '' === (string) $e->visitor_id ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE visitor_id = %s AND left_at <= %s ORDER BY id ASC LIMIT 20', AARYEPRO_DB::table( 'abandons' ), $e->visitor_id, $e->created_at ) );
		if ( ! $rows ) {
			return;
		}
		?>
		<div class="aarye-card">
			<h2><?php esc_html_e( 'Forms started and left before', 'aarye-marketing-addon-for-forms-pro' ); ?></h2>
			<ul>
				<?php foreach ( $rows as $r ) : ?>
					<li><span class="aarye-muted"><?php echo esc_html( self::when( $r->left_at ) ); ?></span> · <?php echo esc_html( self::form_name( $r->form_plugin, $r->form_id ) ); ?><?php echo '' !== $r->last_field ? ' · ' . esc_html( sprintf( /* translators: %s: field name. */ __( 'stopped at %s', 'aarye-marketing-addon-for-forms-pro' ), $r->last_field ) ) : ''; ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * Delete one row.
	 */
	public static function delete() {
		global $wpdb;
		if ( ! current_user_can( apply_filters( 'aarye_capability', 'manage_options' ) ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The free plugin's filter.
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'aarye-marketing-addon-for-forms-pro' ) );
		}
		check_admin_referer( 'aaryepro_abandon_delete' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( $id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->delete( AARYEPRO_DB::table( 'abandons' ), array( 'id' => $id ) );
			AARYE_Admin::flash( __( 'Deleted.', 'aarye-marketing-addon-for-forms-pro' ) );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * CSV export.
	 */
	public static function csv() {
		if ( ! current_user_can( apply_filters( 'aarye_capability', 'manage_options' ) ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- The free plugin's filter.
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'aarye-marketing-addon-for-forms-pro' ) );
		}
		check_admin_referer( 'aaryepro_abandons_csv' );
		$rows = self::query( self::filters(), 10000 );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=abandoned-forms-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming the download.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Excel needs the UTF-8 mark.
		fputcsv( $out, array( 'Left at', 'Form', 'Page', 'Source', 'Campaign', 'Ad', 'Stopped at', 'Fields filled in', 'Seconds on page', 'Device', 'IP address', 'Pages viewed before', 'Sent later' ) );
		foreach ( $rows as $r ) {
			$pages  = AARYEPRO_Journey::pages( (string) $r->visitor_id, $r->left_at, 30 );
			$fields = array();
			foreach ( self::fields( $r ) as $pair ) {
				$fields[] = $pair[0] . ( '' !== (string) $pair[1] ? ': ' . $pair[1] : '' );
			}
			fputcsv( $out, array( self::when( $r->left_at ), self::form_name( $r->form_plugin, $r->form_id ), $r->page, $r->source_label, $r->campaign, $r->ad, $r->last_field, implode( ' | ', $fields ), (int) $r->seconds, $r->device, $r->ip, implode( ' > ', wp_list_pluck( $pages, 'url' ) ), $r->entry ? 'Yes (lead #' . $r->entry->id . ')' : 'No' ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming the download.
		exit;
	}

	/**
	 * Remove old rows (kept as long as page views).
	 */
	public static function prune() {
		global $wpdb;
		$days = max( 1, (int) AARYE_Settings::get( 'pro_journey_days' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE left_at < %s', AARYEPRO_DB::table( 'abandons' ), gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
	}
}
