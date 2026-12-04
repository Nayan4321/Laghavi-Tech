<?php
/**
 * Page changes: watches the home page and up to 10 chosen pages for defacement and unexpected changes.
 * Each page is loaded from the site itself (skipping the page cache) and compared with its approved
 * version: blank or much shorter pages, very different text, new outside scripts or frames, spam words,
 * redirects to another domain and a new title send an alert. Edits made in WordPress are approved
 * automatically. No screenshots and no outside services are used.
 *
 * @package TransaraPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defacement and visual change alerts.
 */
class TRP_Deface {

	const PAGE   = 'transara-changes';
	const EVENT  = 'trp_deface_run';
	const SOON   = 'trp_deface_soon';
	const PREFIX = 'trp_deface_';
	const KEYS   = 'trp_deface_keys';
	const LOCK   = 'trp_deface_lock';
	const BUST   = 'trp_nocache';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'transara_schema', array( __CLASS__, 'schema' ) );
		add_filter( 'transara_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( self::EVENT, array( __CLASS__, 'run' ) );
		add_action( self::SOON, array( __CLASS__, 'run_flagged' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'on_post_status' ), 10, 3 );
		add_action( 'switch_theme', array( __CLASS__, 'rebase_all' ) );
		add_action( 'customize_save_after', array( __CLASS__, 'rebase_all' ) );
		add_action( 'admin_post_trp_deface_check', array( __CLASS__, 'handle_check' ) );
		add_action( 'admin_post_trp_deface_approve', array( __CLASS__, 'handle_approve' ) );
		add_action( 'transara_dashboard_cards', array( __CLASS__, 'dashboard_card' ) );
	}

	/**
	 * Settings in Transara › Monitoring.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function schema( $schema ) {
		return Transara_Settings::insert_sections(
			$schema,
			'monitoring',
			array(
				'trp_deface' => array(
					'title'       => __( 'Page changes (Pro)', 'transara-pro' ),
					'description' => __( 'Transara looks at your home page and the pages below, and tells you when one suddenly looks very different: it is empty, shows other text, loads scripts from a new website, shows spam words or sends visitors to another website. Changes you make yourself in WordPress are accepted automatically.', 'transara-pro' ),
					'fields'      => array(
						'trp_deface_on'        => array(
							'type'    => 'checkbox',
							'label'   => __( 'Watch my pages for unexpected changes', 'transara-pro' ),
							'default' => 1,
						),
						'trp_deface_urls'      => array(
							'type'        => 'lines',
							'label'       => __( 'Also watch these pages', 'transara-pro' ),
							'description' => __( 'Up to 10 addresses on this site, one per line (for example /contact/ or /shop/). The home page is always watched.', 'transara-pro' ),
							'default'     => array(),
						),
						'trp_deface_every'     => array(
							'type'    => 'select',
							'label'   => __( 'Check', 'transara-pro' ),
							'options' => array(
								'hourly'     => __( 'Every hour', 'transara-pro' ),
								'twicedaily' => __( 'Twice a day', 'transara-pro' ),
								'daily'      => __( 'Once a day', 'transara-pro' ),
							),
							'default' => 'hourly',
						),
						'trp_deface_threshold' => array(
							'type'        => 'number',
							'label'       => __( 'Alert when the text is less similar than', 'transara-pro' ),
							'unit'        => '%',
							'min'         => 10,
							'max'         => 95,
							'default'     => 60,
							'description' => __( 'Lower it if pages with changing content (news, latest products) cause alerts.', 'transara-pro' ),
						),
						'trp_deface_keywords'  => array(
							'type'        => 'lines',
							'label'       => __( 'Extra spam words', 'transara-pro' ),
							'description' => __( 'Words that should never appear on your pages, one per line. A list of common spam words (pills, casino, "hacked by"…) is always used.', 'transara-pro' ),
							'default'     => array(),
						),
					),
				),
			)
		);
	}

	/**
	 * Page in the Transara menu.
	 *
	 * @param array $pages Pages.
	 * @return array
	 */
	public static function pages( $pages ) {
		$pages[ self::PAGE ] = array( __( 'Page changes', 'transara-pro' ), array( __CLASS__, 'page' ) );
		return $pages;
	}

	/**
	 * Keep the background check scheduled at the chosen interval.
	 */
	public static function schedule() {
		if ( ! Transara_Settings::on( 'trp_deface_on' ) ) {
			if ( wp_next_scheduled( self::EVENT ) ) {
				wp_clear_scheduled_hook( self::EVENT );
			}
			return;
		}
		$every = (string) Transara_Settings::get( 'trp_deface_every' );
		$every = in_array( $every, array( 'hourly', 'twicedaily', 'daily' ), true ) ? $every : 'hourly';
		if ( wp_next_scheduled( self::EVENT ) && wp_get_schedule( self::EVENT ) !== $every ) {
			wp_clear_scheduled_hook( self::EVENT );
		}
		if ( ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, $every, self::EVENT );
		}
	}

	/**
	 * Stop the background checks.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::EVENT );
		wp_clear_scheduled_hook( self::SOON );
	}

	/**
	 * Remove everything this module stored.
	 */
	public static function uninstall() {
		self::deactivate();
		foreach ( (array) get_option( self::KEYS, array() ) as $key ) {
			delete_option( self::PREFIX . sanitize_key( $key ) );
		}
		delete_option( self::KEYS );
		delete_transient( self::LOCK );
	}

	/*
	 * Pages to watch.
	 */

	/**
	 * Watched addresses (home page first, then up to 10 more on this site).
	 *
	 * @return string[]
	 */
	public static function urls() {
		$home  = home_url( '/' );
		$host  = self::host( $home );
		$urls  = array( $home );
		$extra = 0;
		foreach ( Transara_Settings::lines( 'trp_deface_urls' ) as $line ) {
			$line = trim( $line );
			if ( 0 === strpos( $line, '/' ) && 0 !== strpos( $line, '//' ) ) {
				$line = home_url( $line );
			}
			$url = esc_url_raw( $line, array( 'http', 'https' ) );
			if ( '' === $url || self::host( $url ) !== $host ) {
				continue;
			}
			if ( ! in_array( $url, $urls, true ) ) {
				$urls[] = $url;
				if ( ++$extra >= 10 ) {
					break;
				}
			}
		}
		return $urls;
	}

	/**
	 * Host without "www.".
	 *
	 * @param string $url Address.
	 * @return string
	 */
	public static function host( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
	}

	/**
	 * Whether a host belongs to this site (the domain or one of its subdomains).
	 *
	 * @param string $host Host.
	 * @return bool
	 */
	private static function own_host( $host ) {
		$site = self::host( home_url() );
		$host = 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
		return '' === $host || $host === $site || substr( $host, -strlen( '.' . $site ) ) === '.' . $site;
	}

	/**
	 * Stored record of a page.
	 *
	 * @param string $url Address.
	 * @return array
	 */
	public static function record( $url ) {
		$rec = get_option( self::PREFIX . md5( $url ) );
		$rec = is_array( $rec ) ? $rec : array();
		return array_merge(
			array(
				'url'        => $url,
				'base'       => null,
				'last'       => null,
				'status'     => 'new',
				'issues'     => array(),
				'changes'    => array(),
				'similarity' => null,
				'rebase'     => false,
				'alerted'    => '',
				'checked'    => 0,
				'error'      => '',
			),
			$rec
		);
	}

	/**
	 * Save the record of a page.
	 *
	 * @param array $rec Record.
	 */
	private static function save( $rec ) {
		$key = md5( $rec['url'] );
		update_option( self::PREFIX . $key, $rec, false );
		$keys = (array) get_option( self::KEYS, array() );
		if ( ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
			update_option( self::KEYS, $keys, false );
		}
	}

	/**
	 * Forget pages that are no longer watched.
	 */
	private static function forget_old() {
		$keep = array_map( 'md5', self::urls() );
		$keys = (array) get_option( self::KEYS, array() );
		foreach ( array_diff( $keys, $keep ) as $key ) {
			delete_option( self::PREFIX . sanitize_key( $key ) );
		}
		update_option( self::KEYS, array_values( array_intersect( $keys, $keep ) ), false );
	}

	/*
	 * Fingerprints.
	 */

	/**
	 * Load a page as a visitor would see it, without the page cache.
	 *
	 * @param string $url Address.
	 * @return array|WP_Error Fingerprint.
	 */
	public static function fetch( $url ) {
		$res = wp_remote_get(
			add_query_arg( self::BUST, time(), $url ),
			array(
				'timeout'     => 20,
				'redirection' => 5,
				'user-agent'  => 'Mozilla/5.0 (compatible; Transara-Page-Changes; +' . home_url() . ')',
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
				/** This filter is documented in wp-includes/class-wp-http-streams.php */
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$final = $url;
		if ( isset( $res['http_response'] ) && $res['http_response'] instanceof WP_HTTP_Requests_Response ) {
			$obj = $res['http_response']->get_response_object();
			if ( ! empty( $obj->url ) ) {
				$final = remove_query_arg( self::BUST, (string) $obj->url );
			}
		}
		return self::fingerprint( (string) wp_remote_retrieve_body( $res ), (int) wp_remote_retrieve_response_code( $res ), $final );
	}

	/**
	 * Fingerprint of a page.
	 *
	 * @param string $html  Page.
	 * @param int    $code  Status code.
	 * @param string $final_url Address after redirects.
	 * @return array
	 */
	public static function fingerprint( $html, $code = 200, $final_url = '' ) {
		$title = '';
		if ( preg_match( '#<title\b[^>]*>(.*?)</title>#is', $html, $t ) ) {
			$title = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $t[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		}
		$text  = self::text( $html );
		$words = self::words( $text );
		// The main content area alone, so menus and footers don't hide a replaced page.
		$main = '';
		if ( preg_match( '#<main\b[^>]*>(.*)</main>#is', $html, $mm ) || preg_match( '#<article\b[^>]*>(.*)</article>#is', $html, $mm ) ) {
			$main = self::text( $mm[1] );
		}

		// Scripts and frames from other websites.
		$hosts = array();
		if ( preg_match_all( '#<(?:script|iframe|embed|object)\b[^>]*?\s(?:src|data)\s*=\s*["\']?([^"\'\s>]+)#i', $html, $m ) ) {
			foreach ( $m[1] as $src ) {
				$h = self::src_host( $src );
				if ( '' !== $h && ! self::own_host( $h ) ) {
					$hosts[ $h ] = true;
				}
			}
		}
		// Links and forms to other websites.
		$links = 0;
		if ( preg_match_all( '#<a\b[^>]*?\shref\s*=\s*["\']?([^"\'\s>]+)#i', $html, $m ) ) {
			foreach ( $m[1] as $href ) {
				$h = self::src_host( $href );
				if ( '' !== $h && ! self::own_host( $h ) ) {
					++$links;
				}
			}
		}
		$forms = array();
		if ( preg_match_all( '#<form\b[^>]*?\saction\s*=\s*["\']?([^"\'\s>]+)#i', $html, $m ) ) {
			foreach ( $m[1] as $action ) {
				$h = self::src_host( $action );
				if ( '' !== $h && ! self::own_host( $h ) ) {
					$forms[ $h ] = true;
				}
			}
		}
		// Layout signature: how many of each kind of block.
		$layout = array();
		foreach ( array( 'img', 'h1', 'h2', 'h3', 'section', 'form', 'iframe', 'script', 'a', 'p' ) as $tag ) {
			$layout[ $tag ] = (int) preg_match_all( '#<' . $tag . '[\s>/]#i', $html );
		}
		$hosts = array_keys( $hosts );
		$forms = array_keys( $forms );
		sort( $hosts );
		sort( $forms );
		return array(
			'time'   => time(),
			'code'   => (int) $code,
			'url'    => (string) $final_url,
			'title'  => function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 300 ) : substr( $title, 0, 300 ),
			'text'   => $text,
			'words'  => count( $words ),
			'main'   => $main,
			'mwords' => count( self::words( $main ) ),
			'size'   => strlen( $html ),
			'hosts'  => $hosts,
			'links'  => $links,
			'forms'  => $forms,
			'spam'   => self::spam( strtolower( $title ) . "\n" . $text ),
			'layout' => $layout,
		);
	}

	/**
	 * Host of an address in a page ('' for addresses on this page or relative ones).
	 *
	 * @param string $src Address.
	 * @return string
	 */
	private static function src_host( $src ) {
		$src = html_entity_decode( trim( $src ), ENT_QUOTES, 'UTF-8' );
		if ( 0 === strpos( $src, '//' ) ) {
			$src = 'https:' . $src;
		}
		if ( ! preg_match( '#^https?://#i', $src ) ) {
			return '';
		}
		return strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) );
	}

	/**
	 * Visible text, one block per line, lower case, without numbers and dates (they change on their own).
	 *
	 * @param string $html Page.
	 * @return string
	 */
	public static function text( $html ) {
		$html = preg_replace( '#<head\b.*?</head>#is', ' ', $html );
		$html = preg_replace( '#<(script|style|noscript|template|svg|iframe|object|textarea)\b[^>]*>.*?</\1>#is', ' ', (string) $html );
		$html = preg_replace( '#<!--.*?-->#s', ' ', (string) $html );
		$html = preg_replace( '#<(?:br|hr|/p|/div|/li|/h[1-6]|/tr|/td|/th|/section|/article|/header|/footer|/nav|/aside|/blockquote|/figcaption|/dt|/dd|/option|/button|/label)\b[^>]*>#i', "\n", (string) $html );
		$text = html_entity_decode( strip_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Scripts and styles are removed above; line breaks are kept on purpose.
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$text = (string) preg_replace( '/\d+(?:[.,:\/\-]\d+)*(?:st|nd|rd|th|am|pm|h|m|s|k)?\b/u', ' ', $text );
		$text = (string) preg_replace( '/\b(?:january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|jun|jul|aug|sep|sept|oct|nov|dec|monday|tuesday|wednesday|thursday|friday|saturday|sunday|ago|today|yesterday)\b/u', ' ', $text );
		$out  = array();
		foreach ( preg_split( '/\n+/', $text ) as $line ) {
			$line = trim( (string) preg_replace( '/[\s\x{00a0}]+/u', ' ', $line ) );
			if ( preg_match( '/[\p{L}]/u', $line ) ) {
				$out[] = $line;
			}
		}
		$text = implode( "\n", $out );
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 20000, 'UTF-8' ) : substr( $text, 0, 20000 );
	}

	/**
	 * Words of a text.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	private static function words( $text ) {
		return array_values( array_filter( preg_split( '/[^\p{L}\p{N}]+/u', (string) $text ), 'strlen' ) );
	}

	/**
	 * Three-word pieces of a text, as a set.
	 *
	 * @param string $text Text.
	 * @return array hash => true.
	 */
	private static function shingles( $text ) {
		$w   = self::words( $text );
		$n   = count( $w );
		$out = array();
		if ( $n < 3 ) {
			foreach ( $w as $word ) {
				$out[ crc32( $word ) ] = true;
			}
			return $out;
		}
		for ( $i = 0; $i <= $n - 3; $i++ ) {
			$out[ crc32( $w[ $i ] . ' ' . $w[ $i + 1 ] . ' ' . $w[ $i + 2 ] ) ] = true;
		}
		return $out;
	}

	/**
	 * How similar two texts are, in percent.
	 *
	 * @param string $a Text.
	 * @param string $b Text.
	 * @return float
	 */
	public static function similarity( $a, $b ) {
		$sa = self::shingles( $a );
		$sb = self::shingles( $b );
		if ( ! $sa && ! $sb ) {
			return 100.0;
		}
		$union = count( $sa + $sb );
		$both  = count( array_intersect_key( $sa, $sb ) );
		return $union ? round( 100 * $both / $union, 1 ) : 100.0;
	}

	/**
	 * Spam words found in a text.
	 *
	 * @param string $text Lower-case text.
	 * @return string[]
	 */
	public static function spam( $text ) {
		$words = array( 'hacked by', 'owned by', 'defaced by', 'pwned by', 'h4cked', 'viagra', 'cialis', 'levitra', 'kamagra', 'tadalafil', 'sildenafil', 'without prescription', 'online pharmacy', 'casino', 'slot gacor', 'slot online', 'judi online', 'situs judi', 'togel', 'poker online', 'sportsbook', 'payday loan', 'replica watches', 'free bitcoin', 'crypto giveaway', 'double your bitcoin', 'bitcoin doubler', 'crypto casino', 'porn', 'xxx', 'escort service' );
		foreach ( Transara_Settings::lines( 'trp_deface_keywords' ) as $extra ) {
			$words[] = function_exists( 'mb_strtolower' ) ? mb_strtolower( $extra, 'UTF-8' ) : strtolower( $extra );
		}
		$found = array();
		foreach ( array_unique( $words ) as $word ) {
			if ( '' !== $word && preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $word, '/' ) . '(?![\p{L}\p{N}])/u', $text ) ) {
				$found[] = $word;
			}
		}
		// Japanese keyword spam: lots of Japanese text on a site that is not in Japanese.
		if ( 0 !== strpos( (string) get_locale(), 'ja' ) && preg_match_all( '/[\p{Hiragana}\p{Katakana}]/u', $text ) >= 40 ) {
			$found[] = __( 'Japanese text', 'transara-pro' );
		}
		return $found;
	}

	/*
	 * Comparing.
	 */

	/**
	 * Compare a page with its approved version.
	 *
	 * @param array $base Approved fingerprint.
	 * @param array $now  New fingerprint.
	 * @return array issues (code => text), changes, similarity.
	 */
	public static function compare( $base, $now ) {
		$issues    = array();
		$threshold = max( 10, min( 95, (int) Transara_Settings::get( 'trp_deface_threshold' ) ) );
		// Compare the main content area when the theme has one (older baselines may not).
		$use_main = ! empty( $base['mwords'] ) && $base['mwords'] >= 20 && isset( $now['mwords'] );
		$sim      = $use_main ? self::similarity( $base['main'], $now['main'] ) : self::similarity( $base['text'], $now['text'] );
		$bw       = $use_main ? (int) $base['mwords'] : (int) $base['words'];
		$nw       = $use_main ? (int) $now['mwords'] : (int) $now['words'];

		if ( $now['code'] >= 400 && $now['code'] !== $base['code'] ) {
			/* translators: %d: HTTP status code. */
			$issues['status'] = sprintf( __( 'The page now answers with error %d.', 'transara-pro' ), $now['code'] );
		}
		$from = self::host( $base['url'] );
		$to   = self::host( $now['url'] );
		if ( '' !== $to && $to !== $from && ! self::own_host( $to ) ) {
			/* translators: %s: domain. */
			$issues['redirect'] = sprintf( __( 'The page now sends visitors to another website: %s', 'transara-pro' ), $to );
		}
		if ( ( $now['words'] < 10 && $base['words'] >= 30 ) || ( $use_main && $nw < 5 ) ) {
			$issues['blank'] = __( 'The page is empty or almost empty.', 'transara-pro' );
		} elseif ( ( $bw >= 50 && $nw < $bw * 0.5 ) || ( $base['size'] > 5000 && $now['size'] < $base['size'] * 0.4 ) ) {
			/* translators: 1: words before, 2: words now. */
			$issues['shrunk'] = sprintf( __( 'The page got much shorter (%1$d words before, %2$d now).', 'transara-pro' ), $bw, $nw );
		}
		if ( $sim < $threshold ) {
			/* translators: %s: percent. */
			$issues['text'] = sprintf( __( 'The text is only %s%% the same as before.', 'transara-pro' ), number_format_i18n( $sim, 0 ) );
		}
		$new_hosts = array_values( array_diff( $now['hosts'], $base['hosts'] ) );
		if ( $new_hosts ) {
			/* translators: %s: list of domains. */
			$issues['hosts'] = sprintf( __( 'The page now loads scripts or frames from: %s', 'transara-pro' ), implode( ', ', $new_hosts ) );
		}
		$new_forms = array_values( array_diff( $now['forms'], $base['forms'] ) );
		if ( $new_forms ) {
			/* translators: %s: list of domains. */
			$issues['forms'] = sprintf( __( 'A form now sends what visitors type to: %s', 'transara-pro' ), implode( ', ', $new_forms ) );
		}
		$new_spam = array_values( array_diff( $now['spam'], $base['spam'] ) );
		if ( $new_spam ) {
			/* translators: %s: list of words. */
			$issues['spam'] = sprintf( __( 'Spam or hacker words appeared: %s', 'transara-pro' ), implode( ', ', $new_spam ) );
		}
		if ( $now['links'] > $base['links'] + 20 && $now['links'] > 2 * $base['links'] ) {
			/* translators: 1: links before, 2: links now. */
			$issues['links'] = sprintf( __( 'Many new links to other websites (%1$d before, %2$d now).', 'transara-pro' ), $base['links'], $now['links'] );
		}
		if ( $now['title'] !== $base['title'] ) {
			/* translators: 1: old title, 2: new title. */
			$issues['title'] = sprintf( __( 'The title changed from "%1$s" to "%2$s".', 'transara-pro' ), $base['title'], $now['title'] );
		}

		// What changed, for the screen and the alert.
		$old_lines = array_flip( explode( "\n", $base['text'] ) );
		$new_lines = array_flip( explode( "\n", $now['text'] ) );
		$pick      = static function ( $lines, $other ) {
			$out = array();
			foreach ( array_keys( $lines ) as $line ) {
				$line = (string) $line;
				if ( ! isset( $other[ $line ] ) && substr_count( $line, ' ' ) >= 2 ) {
					$out[] = function_exists( 'mb_strimwidth' ) ? mb_strimwidth( $line, 0, 140, '…', 'UTF-8' ) : substr( $line, 0, 140 );
					if ( count( $out ) >= 5 ) {
						break;
					}
				}
			}
			return $out;
		};
		$layout    = array();
		foreach ( $now['layout'] as $tag => $count ) {
			$was = isset( $base['layout'][ $tag ] ) ? (int) $base['layout'][ $tag ] : 0;
			if ( abs( $count - $was ) >= 3 && abs( $count - $was ) > 0.5 * max( 1, $was ) ) {
				$layout[ $tag ] = array( $was, $count );
			}
		}
		return array(
			'issues'     => $issues,
			'similarity' => $sim,
			'changes'    => array(
				'added'   => $pick( $new_lines, $old_lines ),
				'removed' => $pick( $old_lines, $new_lines ),
				'hosts'   => $new_hosts,
				'layout'  => $layout,
			),
		);
	}

	/*
	 * Checks.
	 */

	/**
	 * Check every watched page (WP-Cron).
	 *
	 * @param bool $only_flagged Only pages waiting for a new approved version.
	 * @return int Pages checked.
	 */
	public static function run( $only_flagged = false ) {
		if ( ! Transara_Settings::on( 'trp_deface_on' ) || get_transient( self::LOCK ) ) {
			return 0;
		}
		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );
		self::forget_old();
		$start = time();
		$done  = 0;
		foreach ( self::urls() as $url ) {
			if ( time() - $start > 90 ) {
				break;
			}
			$rec = self::record( $url );
			if ( $only_flagged && empty( $rec['rebase'] ) && null !== $rec['base'] ) {
				continue;
			}
			self::check( $rec );
			++$done;
		}
		delete_transient( self::LOCK );
		return $done;
	}

	/**
	 * Check pages edited a moment ago.
	 */
	public static function run_flagged() {
		self::run( true );
	}

	/**
	 * Check one page and alert when it changed.
	 *
	 * @param array $rec Record.
	 * @return array Record.
	 */
	public static function check( $rec ) {
		$now            = self::fetch( $rec['url'] );
		$rec['checked'] = time();
		if ( is_wp_error( $now ) || $now['code'] >= 500 ) {
			$rec['error'] = is_wp_error( $now ) ? $now->get_error_message() : sprintf( /* translators: %d: HTTP status code. */ __( 'Server error %d', 'transara-pro' ), $now['code'] );
			if ( 'changed' !== $rec['status'] ) {
				$rec['status'] = 'error';
			}
			self::save( $rec );
			return $rec;
		}
		$rec['error'] = '';
		$rec['last']  = $now;
		if ( null === $rec['base'] || ! empty( $rec['rebase'] ) ) {
			return self::approve( $rec );
		}
		$diff              = self::compare( $rec['base'], $now );
		$rec['issues']     = $diff['issues'];
		$rec['changes']    = $diff['changes'];
		$rec['similarity'] = $diff['similarity'];
		$rec['status']     = $diff['issues'] ? 'changed' : 'ok';
		if ( $diff['issues'] ) {
			$hash = md5( wp_json_encode( $diff['issues'] ) );
			if ( $hash !== $rec['alerted'] ) {
				$rec['alerted'] = $hash;
				self::alert( $rec );
			}
		} else {
			$rec['alerted'] = '';
		}
		self::save( $rec );
		return $rec;
	}

	/**
	 * Accept the latest version of a page as normal.
	 *
	 * @param array $rec Record.
	 * @return array Record.
	 */
	public static function approve( $rec ) {
		if ( empty( $rec['last'] ) ) {
			return $rec;
		}
		$rec['base']       = $rec['last'];
		$rec['issues']     = array();
		$rec['changes']    = array();
		$rec['similarity'] = 100.0;
		$rec['status']     = 'ok';
		$rec['rebase']     = false;
		$rec['alerted']    = '';
		self::save( $rec );
		return $rec;
	}

	/**
	 * Send the alert for a changed page.
	 *
	 * @param array $rec Record.
	 */
	private static function alert( $rec ) {
		$lines = array(
			__( 'A page on your website changed in a way that can mean it was hacked. Please look at it.', 'transara-pro' ),
			/* translators: %s: address. */
			sprintf( __( 'Page: %s', 'transara-pro' ), $rec['url'] ),
		);
		foreach ( $rec['issues'] as $text ) {
			$lines[] = '- ' . $text;
		}
		if ( ! empty( $rec['changes']['added'] ) ) {
			$lines[] = __( 'New text on the page:', 'transara-pro' );
			foreach ( array_slice( $rec['changes']['added'], 0, 3 ) as $line ) {
				$lines[] = '  "' . $line . '"';
			}
		}
		$lines[] = __( 'If you made this change yourself, open Transara › Page changes and click "Approve as new normal".', 'transara-pro' );
		$lines[] = admin_url( 'admin.php?page=' . self::PAGE );
		Transara_Alerts::send(
			'page_changed',
			/* translators: 1: page address, 2: site name. */
			sprintf( __( 'Page changed: %1$s (%2$s)', 'transara-pro' ), wp_parse_url( $rec['url'], PHP_URL_PATH ) ? wp_parse_url( $rec['url'], PHP_URL_PATH ) : '/', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			$lines,
			array(
				'url'        => $rec['url'],
				'issues'     => array_keys( $rec['issues'] ),
				'similarity' => $rec['similarity'],
			)
		);
	}

	/*
	 * Your own edits.
	 */

	/**
	 * A post was saved, published or unpublished: its watched page gets a new approved version.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Old status.
	 * @param WP_Post $post       Post.
	 */
	public static function on_post_status( $new_status, $old_status, $post ) {
		if ( ( 'publish' !== $new_status && 'publish' !== $old_status ) || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) || ! Transara_Settings::on( 'trp_deface_on' ) ) {
			return;
		}
		$home    = home_url( '/' );
		$flagged = false;
		foreach ( self::urls() as $url ) {
			$match = $url === $home
				? ( (int) get_option( 'page_on_front' ) === (int) $post->ID && 'page' === get_option( 'show_on_front' ) ) || ( 'posts' === get_option( 'show_on_front' ) && 'post' === $post->post_type )
				: (int) url_to_postid( $url ) === (int) $post->ID;
			if ( $match ) {
				$rec = self::record( $url );
				if ( null !== $rec['base'] ) {
					$rec['rebase'] = true;
					self::save( $rec );
					$flagged = true;
				}
			}
		}
		if ( $flagged && ! wp_next_scheduled( self::SOON ) ) {
			wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, self::SOON );
		}
	}

	/**
	 * The theme or its settings changed: every page gets a new approved version.
	 */
	public static function rebase_all() {
		foreach ( self::urls() as $url ) {
			$rec = self::record( $url );
			if ( null !== $rec['base'] ) {
				$rec['rebase'] = true;
				self::save( $rec );
			}
		}
		if ( ! wp_next_scheduled( self::SOON ) ) {
			wp_schedule_single_event( time() + 2 * MINUTE_IN_SECONDS, self::SOON );
		}
	}

	/*
	 * Screen.
	 */

	/**
	 * Admin action: check now.
	 */
	public static function handle_check() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_deface_check' );
		delete_transient( self::LOCK );
		$n = self::run();
		/* translators: %d: number of pages. */
		Transara_Admin::flash( $n ? sprintf( _n( '%d page checked.', '%d pages checked.', $n, 'transara-pro' ), $n ) : __( 'Nothing was checked. Turn on "Watch my pages" in Transara › Monitoring.', 'transara-pro' ), $n ? 'success' : 'warning' );
		Transara_Admin::back( self::PAGE );
	}

	/**
	 * Admin action: approve a page as the new normal.
	 */
	public static function handle_approve() {
		if ( ! current_user_can( Transara_Admin::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'transara-pro' ), 403 );
		}
		check_admin_referer( 'trp_deface_approve' );
		$key = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
		foreach ( self::urls() as $url ) {
			if ( md5( $url ) === $key ) {
				self::approve( self::record( $url ) );
				Transara_Admin::flash( __( 'Approved. This is now the normal version of the page.', 'transara-pro' ) );
			}
		}
		Transara_Admin::back( self::PAGE );
	}

	/**
	 * Status pill.
	 *
	 * @param array $rec Record.
	 * @return string
	 */
	private static function pill( $rec ) {
		$map = array(
			'ok'      => array( 'is-ok', __( 'Normal', 'transara-pro' ) ),
			'changed' => array( 'is-bad', __( 'Changed', 'transara-pro' ) ),
			'error'   => array( 'is-warn', __( 'Could not load', 'transara-pro' ) ),
			'new'     => array( '', __( 'Waiting for first check', 'transara-pro' ) ),
		);
		$p   = isset( $map[ $rec['status'] ] ) ? $map[ $rec['status'] ] : $map['new'];
		return '<span class="transara-pill ' . esc_attr( $p[0] ) . '">' . esc_html( $p[1] ) . '</span>';
	}

	/**
	 * Dashboard card when a page changed.
	 */
	public static function dashboard_card() {
		if ( ! Transara_Settings::on( 'trp_deface_on' ) ) {
			return;
		}
		$changed = 0;
		foreach ( self::urls() as $url ) {
			$changed += 'changed' === self::record( $url )['status'] ? 1 : 0;
		}
		echo '<section class="transara-card transara-stat"><h2>' . esc_html__( 'Page changes', 'transara-pro' ) . '</h2><p class="transara-big ' . ( $changed ? 'is-bad' : 'is-ok' ) . '">' . esc_html( $changed ? number_format_i18n( $changed ) : '✓' ) . '</p><p>' . esc_html( $changed ? _n( 'page changed unexpectedly', 'pages changed unexpectedly', $changed, 'transara-pro' ) : __( 'Your pages look as expected', 'transara-pro' ) ) . '</p><p><a class="button button-secondary" href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'View', 'transara-pro' ) . '</a></p></section>';
	}

	/**
	 * The "Page changes" screen.
	 */
	public static function page() {
		Transara_Admin::header( self::PAGE );
		$on = Transara_Settings::on( 'trp_deface_on' );
		echo '<section class="transara-card"><h2>' . esc_html__( 'Page changes', 'transara-pro' ) . ' ' . Transara_Admin::action_button( 'trp_deface_check', __( 'Check now', 'transara-pro' ), 'secondary' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
		echo '<p class="transara-card__lead">' . esc_html__( 'Each page is compared with its approved version. Pages you edit in WordPress are approved automatically a few minutes later. If you changed a page in another way and it is fine, click "Approve as new normal".', 'transara-pro' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=transara-monitoring#transara-trp_deface' ) ) . '">' . esc_html__( 'Settings', 'transara-pro' ) . '</a></p>';
		if ( ! $on ) {
			echo '<p class="transara-warn">' . esc_html__( 'Watching is off. Turn it on in Transara › Monitoring › Page changes.', 'transara-pro' ) . '</p>';
		}
		echo '<table class="transara-table widefat striped"><thead><tr><th>' . esc_html__( 'Page', 'transara-pro' ) . '</th><th>' . esc_html__( 'Status', 'transara-pro' ) . '</th><th>' . esc_html__( 'Last check', 'transara-pro' ) . '</th><th>' . esc_html__( 'Same text', 'transara-pro' ) . '</th><th>' . esc_html__( 'What changed', 'transara-pro' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( self::urls() as $url ) {
			$rec = self::record( $url );
			echo '<tr><td><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a>';
			if ( ! empty( $rec['last']['title'] ) ) {
				echo '<br /><span class="description">' . esc_html( $rec['last']['title'] ) . '</span>';
			}
			echo '</td><td>' . self::pill( $rec ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
			/* translators: %s: time. */
			echo '<td>' . esc_html( $rec['checked'] ? sprintf( __( '%s ago', 'transara-pro' ), human_time_diff( $rec['checked'] ) ) : '—' ) . '</td>';
			echo '<td>' . esc_html( null === $rec['similarity'] ? '—' : number_format_i18n( (float) $rec['similarity'], 0 ) . '%' ) . '</td><td>';
			if ( '' !== $rec['error'] ) {
				echo '<p class="description">' . esc_html( $rec['error'] ) . '</p>';
			}
			if ( $rec['issues'] ) {
				echo '<ul style="margin:0">';
				foreach ( $rec['issues'] as $text ) {
					echo '<li><strong>' . esc_html( $text ) . '</strong></li>';
				}
				echo '</ul>';
			}
			$ch = (array) $rec['changes'];
			if ( ! empty( $ch['added'] ) ) {
				echo '<p class="description" style="margin-bottom:0">' . esc_html__( 'New text:', 'transara-pro' ) . '</p><ul style="margin:0;color:#15803d">';
				foreach ( $ch['added'] as $line ) {
					echo '<li>+ ' . esc_html( $line ) . '</li>';
				}
				echo '</ul>';
			}
			if ( ! empty( $ch['removed'] ) ) {
				echo '<p class="description" style="margin-bottom:0">' . esc_html__( 'Removed text:', 'transara-pro' ) . '</p><ul style="margin:0;color:#b91c1c">';
				foreach ( $ch['removed'] as $line ) {
					echo '<li>− ' . esc_html( $line ) . '</li>';
				}
				echo '</ul>';
			}
			if ( ! empty( $ch['layout'] ) ) {
				$bits = array();
				foreach ( $ch['layout'] as $tag => $pair ) {
					$bits[] = '<' . $tag . '> ' . (int) $pair[0] . ' → ' . (int) $pair[1];
				}
				echo '<p class="description">' . esc_html__( 'Layout:', 'transara-pro' ) . ' ' . esc_html( implode( ', ', $bits ) ) . '</p>';
			}
			if ( ! $rec['issues'] && empty( $ch['added'] ) && empty( $ch['removed'] ) && '' === $rec['error'] ) {
				echo '<span class="description">' . esc_html( $rec['base'] ? __( 'No changes', 'transara-pro' ) : '—' ) . '</span>';
			}
			echo '</td><td>';
			if ( ! empty( $rec['last'] ) && ( 'changed' === $rec['status'] || ! empty( $ch['added'] ) || ! empty( $ch['removed'] ) ) ) {
				echo Transara_Admin::action_button( 'trp_deface_approve', __( 'Approve as new normal', 'transara-pro' ), 'secondary', array( 'key' => md5( $url ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in action_button().
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></section>';
		Transara_Admin::footer();
	}
}
