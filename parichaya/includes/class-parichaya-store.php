<?php
/**
 * Visitors and the consent log.
 *
 * @package Parichaya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Data store.
 */
class Parichaya_Store {

	const COOKIE = 'parichaya_v';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'parichaya_daily', array( __CLASS__, 'retention' ) );
	}

	/**
	 * Where a visitor's details came from.
	 *
	 * @return array key => label
	 */
	public static function sources() {
		return array(
			'account'     => __( 'Website account', 'parichaya' ),
			'woocommerce' => __( 'WooCommerce customer', 'parichaya' ),
			'comment'     => __( 'Saved comment details', 'parichaya' ),
			'email_link'  => __( 'Newsletter link', 'parichaya' ),
			'google'      => __( 'Google', 'parichaya' ),
			'microsoft'   => __( 'Microsoft', 'parichaya' ),
			'apple'       => __( 'Apple', 'parichaya' ),
			'yahoo'       => __( 'Yahoo', 'parichaya' ),
		);
	}

	/**
	 * Split a full name into first and last name.
	 *
	 * @param string $name Full name.
	 * @return array first, last.
	 */
	public static function split_name( $name ) {
		$parts = preg_split( '/\s+/u', trim( (string) $name ), 2 );
		return array(
			'' !== $parts[0] ? $parts[0] : '',
			isset( $parts[1] ) ? $parts[1] : '',
		);
	}

	/**
	 * Free email providers: their domains are not a company.
	 *
	 * @return string[]
	 */
	public static function free_mail_domains() {
		$list = array( 'gmail.com', 'googlemail.com', 'privaterelay.appleid.com', 'yahoo.com', 'yahoo.co.in', 'yahoo.co.uk', 'yahoo.fr', 'yahoo.de', 'yahoo.es', 'yahoo.it', 'yahoo.ca', 'yahoo.com.au', 'yahoo.com.br', 'ymail.com', 'rocketmail.com', 'outlook.com', 'outlook.in', 'hotmail.com', 'hotmail.co.uk', 'hotmail.fr', 'hotmail.de', 'hotmail.it', 'hotmail.es', 'live.com', 'live.in', 'live.co.uk', 'msn.com', 'passport.com', 'icloud.com', 'me.com', 'mac.com', 'aol.com', 'aim.com', 'proton.me', 'protonmail.com', 'protonmail.ch', 'pm.me', 'tutanota.com', 'tuta.io', 'zoho.com', 'zohomail.com', 'zohomail.in', 'yandex.com', 'yandex.ru', 'ya.ru', 'mail.ru', 'bk.ru', 'inbox.ru', 'list.ru', 'gmx.com', 'gmx.net', 'gmx.de', 'web.de', 't-online.de', 'mail.com', 'email.com', 'usa.com', 'rediffmail.com', 'rediff.com', 'qq.com', '163.com', '126.com', 'sina.com', 'naver.com', 'daum.net', 'hanmail.net', 'fastmail.com', 'fastmail.fm', 'hey.com', 'duck.com', 'hushmail.com', 'mailinator.com', 'orange.fr', 'free.fr', 'laposte.net', 'sfr.fr', 'libero.it', 'virgilio.it', 'btinternet.com', 'sky.com', 'comcast.net', 'verizon.net', 'att.net', 'sbcglobal.net', 'bellsouth.net', 'cox.net', 'charter.net', 'shaw.ca', 'rogers.com', 'bigpond.com', 'optusnet.com.au', 'xtra.co.nz', 'seznam.cz', 'wp.pl', 'o2.pl', 'interia.pl', 'onet.pl', 'uol.com.br', 'bol.com.br', 'terra.com.br' );
		/**
		 * Email domains that belong to free email providers, not companies.
		 *
		 * @param string[] $list Domains.
		 */
		return (array) apply_filters( 'parichaya_free_mail_domains', $list );
	}

	/**
	 * Company website from a work email (or Google's hosted domain).
	 *
	 * @param string $email Email.
	 * @param string $hd    Google Workspace domain, when Google gave one.
	 * @return string Domain, '' for free email providers.
	 */
	public static function company( $email, $hd = '' ) {
		$domain = '' !== $hd ? $hd : substr( (string) strrchr( (string) $email, '@' ), 1 );
		$domain = strtolower( trim( $domain ) );
		if ( '' === $domain || ! preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain ) || in_array( $domain, self::free_mail_domains(), true ) ) {
			return '';
		}
		return substr( $domain, 0, 191 );
	}

	/**
	 * Clean a phone number (digits, spaces, + ( ) - . only).
	 *
	 * @param string $phone Phone.
	 * @return string
	 */
	public static function phone( $phone ) {
		$phone = trim( preg_replace( '/[^0-9+()\-. ]/', '', (string) $phone ) );
		return strlen( preg_replace( '/\D/', '', $phone ) ) >= 6 ? substr( $phone, 0, 40 ) : '';
	}

	/**
	 * Save (or update) a visitor who allowed it.
	 *
	 * @param array $data email, name, first_name, last_name, phone, hd, source, verified, user_id, google_sub, page.
	 * @return int Visitor ID, 0 on failure.
	 */
	public static function save_visitor( $data ) {
		global $wpdb;
		$email = sanitize_email( isset( $data['email'] ) ? $data['email'] : '' );
		if ( ! is_email( $email ) ) {
			return 0;
		}
		$email = strtolower( $email );
		$table = Parichaya_Install::table( 'visitors' );
		$now   = current_time( 'mysql', true );
		$name  = substr( sanitize_text_field( isset( $data['name'] ) ? $data['name'] : '' ), 0, 191 );
		$first = sanitize_text_field( isset( $data['first_name'] ) ? $data['first_name'] : '' );
		$last  = sanitize_text_field( isset( $data['last_name'] ) ? $data['last_name'] : '' );
		if ( '' === $first && '' === $last && '' !== $name ) {
			list( $first, $last ) = self::split_name( $name );
		}
		if ( '' === $name ) {
			$name = substr( trim( $first . ' ' . $last ), 0, 191 );
		}
		$extra = array(
			'first_name' => mb_substr( $first, 0, 100 ),
			'last_name'  => mb_substr( $last, 0, 100 ),
			'phone'      => Parichaya_Settings::get( 'store_phone' ) ? self::phone( isset( $data['phone'] ) ? $data['phone'] : '' ) : '',
			'company'    => Parichaya_Settings::get( 'store_company' ) ? self::company( $email, isset( $data['hd'] ) ? (string) $data['hd'] : '' ) : '',
		);
		// IP address and approximate location, as the owner's settings allow.
		$geo     = array_merge(
			array(
				'ip'      => '',
				'city'    => '',
				'region'  => '',
				'country' => '',
			),
			Parichaya_Geo::visitor()
		);
		$source  = isset( $data['source'] ) && isset( self::sources()[ $data['source'] ] ) ? $data['source'] : '';
		$version = Parichaya_Settings::consent_version();
		$page    = substr( esc_url_raw( isset( $data['page'] ) ? $data['page'] : '' ), 0, 255 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", $email ) );
		if ( $row ) {
			$update = array(
				'last_seen'       => $now,
				'consent_version' => $version,
				'consent_page'    => $page,
			);
			if ( '' !== $name ) {
				$update['name'] = $name;
			}
			// Keep what we had when this source has nothing for a field.
			foreach ( $extra as $k => $v ) {
				if ( '' !== $v ) {
					$update[ $k ] = $v;
				}
			}
			// IP address and location are the latest ones.
			foreach ( $geo as $k => $v ) {
				$update[ $k ] = $v;
			}
			// A verified source replaces an unverified one.
			if ( ! empty( $data['verified'] ) || ! (int) $row->verified ) {
				$update['source']   = $source;
				$update['verified'] = empty( $data['verified'] ) ? 0 : 1;
			}
			foreach ( array( 'user_id', 'google_sub' ) as $k ) {
				if ( ! empty( $data[ $k ] ) ) {
					$update[ $k ] = $data[ $k ];
				}
			}
			$wpdb->update( $table, $update, array( 'id' => (int) $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			$id = (int) $row->id;
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
			$wpdb->insert(
				$table,
				array_merge(
					$extra,
					$geo,
					array(
						'email'           => $email,
						'name'            => $name,
						'source'          => $source,
						'verified'        => empty( $data['verified'] ) ? 0 : 1,
						'user_id'         => isset( $data['user_id'] ) ? (int) $data['user_id'] : 0,
						'google_sub'      => isset( $data['google_sub'] ) ? substr( (string) $data['google_sub'], 0, 64 ) : '',
						'consent_version' => $version,
						'consent_page'    => $page,
						'first_seen'      => $now,
						'last_seen'       => $now,
						'visits'          => 1,
					)
				)
			);
			$id = (int) $wpdb->insert_id;
		}
		if ( $id ) {
			self::log( 'allow', $source, $page, $id );
			/**
			 * A visitor allowed it and their details were saved.
			 *
			 * @param int   $id   Visitor ID.
			 * @param array $data The details.
			 */
			do_action( 'parichaya_visitor_saved', $id, $data );
		}
		return $id;
	}

	/**
	 * Record a choice. Denials hold no personal data.
	 *
	 * @param string $choice     allow|deny|withdraw|none.
	 * @param string $source     Source key.
	 * @param string $page       Page URL.
	 * @param int    $visitor_id Visitor ID.
	 */
	public static function log( $choice, $source = '', $page = '', $visitor_id = 0 ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
		$wpdb->insert(
			Parichaya_Install::table( 'consents' ),
			array(
				'visitor_id'      => (int) $visitor_id,
				'choice'          => in_array( $choice, array( 'allow', 'deny', 'withdraw', 'none' ), true ) ? $choice : 'none',
				// The IP address is kept with every answer (Deny too) as a record of who answered, when the "IP address" setting is on.
				'ip'              => Parichaya_Settings::get( 'store_ip' ) ? Parichaya_Geo::ip() : '',
				'source'          => substr( sanitize_key( $source ), 0, 20 ),
				'consent_version' => Parichaya_Settings::consent_version(),
				'page'            => substr( esc_url_raw( $page ), 0, 255 ),
				'created'         => current_time( 'mysql', true ),
			)
		);
	}

	/**
	 * Count a popup view or a close without an answer (one number per day, no visitor data).
	 *
	 * @param string $kind shown|answered|closed.
	 */
	public static function count( $kind ) {
		global $wpdb;
		if ( ! in_array( $kind, array( 'shown', 'answered', 'closed' ), true ) ) {
			return;
		}
		$t = Parichaya_Install::table( 'counts' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$t} (day, kind, n) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE n = n + 1", gmdate( 'Y-m-d' ), $kind ) );
	}

	/**
	 * One visitor.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = Parichaya_Install::table( 'visitors' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
	}

	/**
	 * Visitor by email.
	 *
	 * @param string $email Email.
	 * @return object|null
	 */
	public static function by_email( $email ) {
		global $wpdb;
		$table = Parichaya_Install::table( 'visitors' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", strtolower( (string) $email ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
	}

	/**
	 * Delete a visitor (the consent log keeps only the anonymous choice).
	 *
	 * @param int  $id       Visitor ID.
	 * @param bool $withdraw Log it as a withdrawal.
	 * @return bool
	 */
	public static function delete( $id, $withdraw = false ) {
		global $wpdb;
		$id = (int) $id;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables.
		$done = (bool) $wpdb->delete( Parichaya_Install::table( 'visitors' ), array( 'id' => $id ) );
		$wpdb->update(
			Parichaya_Install::table( 'consents' ),
			array(
				'visitor_id' => 0,
				'ip'         => '',
			),
			array( 'visitor_id' => $id )
		);
		// phpcs:enable
		if ( $done && $withdraw ) {
			self::log( 'withdraw' );
		}
		return $done;
	}

	/**
	 * List visitors.
	 *
	 * @param array $args search, source, country, verified (yes|no), company (yes|no), page_has (text in
	 *                    the last page), date_field (first|last), from, to (Y-m-d, site time), page,
	 *                    per_page, all (no paging).
	 * @return array rows, total.
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'search'     => '',
				'source'     => '',
				'country'    => '',
				'verified'   => '',
				'company'    => '',
				'page_has'   => '',
				'date_field' => 'last',
				'from'       => '',
				'to'         => '',
				'page'       => 1,
				'per_page' => 50,
				'all'      => false,
			)
		);
		$table = Parichaya_Install::table( 'visitors' );
		$where = array( 'id > %d' );
		$vals  = array( 0 );
		if ( '' !== $args['search'] ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(email LIKE %s OR name LIKE %s OR company LIKE %s OR phone LIKE %s OR city LIKE %s OR region LIKE %s OR country LIKE %s)';
			$vals    = array_merge( $vals, array_fill( 0, 7, $like ) );
		}
		if ( '' !== $args['source'] ) {
			$where[] = 'source = %s';
			$vals[]  = $args['source'];
		}
		if ( '' !== $args['country'] ) {
			$where[] = 'country = %s';
			$vals[]  = $args['country'];
		}
		if ( 'yes' === $args['verified'] || 'no' === $args['verified'] ) {
			$where[] = 'verified = %d';
			$vals[]  = 'yes' === $args['verified'] ? 1 : 0;
		}
		if ( 'yes' === $args['company'] ) {
			$where[] = "company <> ''";
		} elseif ( 'no' === $args['company'] ) {
			$where[] = "company = ''";
		}
		if ( '' !== $args['page_has'] ) {
			$like    = '%' . $wpdb->esc_like( $args['page_has'] ) . '%';
			$where[] = '(last_page LIKE %s OR last_page_title LIKE %s)';
			$vals[]  = $like;
			$vals[]  = $like;
		}
		// Dates are picked in the site's time zone; the table keeps UTC.
		$col = 'first' === $args['date_field'] ? 'first_seen' : 'last_seen';
		foreach ( array( 'from' => '>=', 'to' => '<' ) as $key => $op ) {
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $args[ $key ] ) ) {
				$day = 'to' === $key ? gmdate( 'Y-m-d', strtotime( $args[ $key ] . ' +1 day' ) ) : $args[ $key ];
				$where[] = "{$col} {$op} %s";
				$vals[]  = get_gmt_from_date( $day . ' 00:00:00' );
			}
		}
		$sql = implode( ' AND ', $where );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; WHERE parts are fixed strings with placeholders.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$sql}", $vals ) );
		if ( $args['all'] ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$sql} ORDER BY id DESC", $vals ) );
		} else {
			$per  = max( 1, min( 200, (int) $args['per_page'] ) );
			$off  = ( max( 1, (int) $args['page'] ) - 1 ) * $per;
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$sql} ORDER BY last_seen DESC LIMIT %d OFFSET %d", array_merge( $vals, array( $per, $off ) ) ) );
		}
		// phpcs:enable
		return array(
			'rows'  => (array) $rows,
			'total' => $total,
		);
	}

	/**
	 * Countries that visitors are from (for the filter).
	 *
	 * @return string[]
	 */
	public static function countries() {
		global $wpdb;
		$table = Parichaya_Install::table( 'visitors' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table, no input.
		return array_map( 'strval', (array) $wpdb->get_col( "SELECT DISTINCT country FROM {$table} WHERE country <> '' ORDER BY country" ) );
	}

	/**
	 * Numbers for the dashboard.
	 *
	 * @param int $days Period.
	 * @return array
	 */
	public static function stats( $days = 30 ) {
		global $wpdb;
		$v     = Parichaya_Install::table( 'visitors' );
		$c     = Parichaya_Install::table( 'consents' );
		$since = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own tables.
		$choices = $wpdb->get_results( $wpdb->prepare( "SELECT choice, COUNT(*) n FROM {$c} WHERE created >= %s GROUP BY choice", $since ), OBJECT_K );
		$sources = $wpdb->get_results( "SELECT source, COUNT(*) n FROM {$v} GROUP BY source", OBJECT_K );
		$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$v}" );
		$new     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$v} WHERE first_seen >= %s", $since ) );
		$daily   = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(created) d, SUM(choice='allow') a, SUM(choice='deny') n FROM {$c} WHERE created >= %s GROUP BY DATE(created) ORDER BY d", $since ) );
		$k       = Parichaya_Install::table( 'counts' );
		$views   = $wpdb->get_results( $wpdb->prepare( "SELECT kind, SUM(n) n FROM {$k} WHERE day >= %s GROUP BY kind", substr( $since, 0, 10 ) ), OBJECT_K );
		// phpcs:enable
		$allow = isset( $choices['allow'] ) ? (int) $choices['allow']->n : 0;
		$deny  = isset( $choices['deny'] ) ? (int) $choices['deny']->n : 0;
		$out   = array(
			'total'    => $total,
			'new'      => $new,
			'allow'    => $allow,
			'deny'     => $deny,
			'none'     => isset( $choices['none'] ) ? (int) $choices['none']->n : 0,
			'withdraw' => isset( $choices['withdraw'] ) ? (int) $choices['withdraw']->n : 0,
			'rate'     => $allow + $deny ? round( 100 * $allow / ( $allow + $deny ) ) : 0,
			'shown'    => isset( $views['shown'] ) ? (int) $views['shown']->n : 0,
			'answered' => isset( $views['answered'] ) ? (int) $views['answered']->n : 0,
			'closed'   => isset( $views['closed'] ) ? (int) $views['closed']->n : 0,
			'sources'  => array(),
			'daily'    => (array) $daily,
		);
		foreach ( self::sources() as $k => $label ) {
			$out['sources'][ $k ] = isset( $sources[ $k ] ) ? (int) $sources[ $k ]->n : 0;
		}
		return $out;
	}

	/**
	 * Consent log page.
	 *
	 * @param int $page     Page.
	 * @param int $per_page Rows.
	 * @return array rows, total.
	 */
	public static function log_rows( $page = 1, $per_page = 50 ) {
		global $wpdb;
		$c   = Parichaya_Install::table( 'consents' );
		$v   = Parichaya_Install::table( 'visitors' );
		$per = max( 1, min( 200, (int) $per_page ) );
		$off = ( max( 1, (int) $page ) - 1 ) * $per;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own tables.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$c}" );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT c.*, v.email, v.name FROM {$c} c LEFT JOIN {$v} v ON v.id = c.visitor_id ORDER BY c.id DESC LIMIT %d OFFSET %d", $per, $off ) );
		// phpcs:enable
		return array(
			'rows'  => (array) $rows,
			'total' => $total,
		);
	}

	/**
	 * Signed cookie value for a visitor.
	 *
	 * @param int $id Visitor ID.
	 * @return string
	 */
	public static function cookie_value( $id ) {
		return (int) $id . '.' . substr( hash_hmac( 'sha256', 'parichaya|' . (int) $id, wp_salt( 'auth' ) ), 0, 20 );
	}

	/**
	 * Visitor ID from the cookie, 0 if missing or forged.
	 *
	 * @return int
	 */
	public static function cookie_visitor() {
		$raw = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		if ( ! preg_match( '/^(\d+)\.([a-f0-9]{20})$/', $raw, $m ) ) {
			return 0;
		}
		return hash_equals( self::cookie_value( (int) $m[1] ), $raw ) ? (int) $m[1] : 0;
	}

	/**
	 * Remember this browser's visitor (first-party, HTTP-only cookie).
	 *
	 * @param int $id Visitor ID; 0 removes it.
	 */
	public static function set_cookie( $id ) {
		if ( headers_sent() ) {
			return;
		}
		$path = COOKIEPATH ? COOKIEPATH : '/';
		$args = array(
			'expires'  => $id ? time() + YEAR_IN_SECONDS : time() - YEAR_IN_SECONDS,
			'path'     => $path,
			'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		);
		setcookie( self::COOKIE, $id ? self::cookie_value( $id ) : '', $args );
	}

	/**
	 * A page viewed by a returning visitor: the last page they saw, and a new visit once per browser session.
	 *
	 * @param int    $id    Visitor ID.
	 * @param bool   $visit Whether this page starts a new visit.
	 * @param string $page  Page address ('' when unknown).
	 * @param string $title Page title.
	 */
	public static function seen( $id, $visit = true, $page = '', $title = '' ) {
		global $wpdb;
		$table = Parichaya_Install::table( 'visitors' );
		$now   = current_time( 'mysql', true );
		$add   = $visit ? 1 : 0;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		if ( '' === $page ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET visits = visits + %d, last_seen = %s WHERE id = %d", $add, $now, (int) $id ) );
		} else {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET visits = visits + %d, last_seen = %s, last_page = %s, last_page_title = %s, last_page_at = %s, pages = pages + 1 WHERE id = %d", $add, $now, substr( $page, 0, 255 ), $title, $now, (int) $id ) );
		}
		// phpcs:enable
	}

	/**
	 * Delete visitors not seen for the chosen number of days, and old log rows.
	 */
	public static function retention() {
		global $wpdb;
		$days = (int) Parichaya_Settings::get( 'retention_days' );
		if ( $days < 1 ) {
			return;
		}
		$since = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$v     = Parichaya_Install::table( 'visitors' );
		$c     = Parichaya_Install::table( 'consents' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own tables, names from $wpdb->prefix.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$v} WHERE last_seen < %s", $since ) );
		$k = Parichaya_Install::table( 'counts' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$k} WHERE day < %s", substr( $since, 0, 10 ) ) );
		$wpdb->query( $wpdb->prepare( "UPDATE {$c} c LEFT JOIN {$v} v ON v.id = c.visitor_id SET c.visitor_id = 0 WHERE c.visitor_id > 0 AND v.id IS NULL AND c.created < %s", $since ) );
		// IP addresses in the consent log are kept for the same time as visitor details.
		$wpdb->query( $wpdb->prepare( "UPDATE {$c} SET ip = '' WHERE ip <> '' AND created < %s", $since ) );
		// phpcs:enable
	}
}
