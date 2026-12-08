<?php
/**
 * Article performance: real numbers per article (Search Console, Analytics, page views) and lists of
 * articles that need attention, each with a plain recommendation.
 *
 * Periods: the last 28 days of available data compared with the 28 days before.
 * Sources: table mtbp_gsc (Google sync or CSV import), Laghavi Performance Insight (views, search visits,
 * time on page) when active, otherwise Blogger Pro's own view counter (table mtbp_views).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Performance.
 */
class MTBP_Performance {

	const CACHE = 'mtbp_perf_stats';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'update_option_mtbp_google', array( __CLASS__, 'flush' ) );
		add_action( 'update_option_mtbp_gsc_imports', array( __CLASS__, 'flush' ) );
		add_filter( 'matam_manager_columns', array( __CLASS__, 'manager_columns' ) );
		foreach ( array( 'post', 'page' ) as $type ) {
			add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'list_column' ) );
			add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'list_cell' ), 10, 2 );
		}
	}

	/**
	 * Forget cached numbers (after a sync or import).
	 */
	public static function flush() {
		delete_transient( self::CACHE );
	}

	/**
	 * List definitions: key => [label, description].
	 *
	 * @return array
	 */
	public static function lists() {
		return array(
			'all'        => array( __( 'All articles', 'matam-blogger-pro' ), __( 'Every published article with its numbers. Click a column to sort.', 'matam-blogger-pro' ) ),
			'losing'     => array( __( 'Losing clicks', 'matam-blogger-pro' ), __( 'Fewer clicks from Google than in the 28 days before.', 'matam-blogger-pro' ) ),
			'losing_imp' => array( __( 'Losing impressions', 'matam-blogger-pro' ), __( 'Google shows these less often in search results.', 'matam-blogger-pro' ) ),
			'low_ctr'    => array( __( 'Seen but not clicked', 'matam-blogger-pro' ), __( 'Shown often in Google, but few people click compared with their position.', 'matam-blogger-pro' ) ),
			'engagement' => array( __( 'Readers leave quickly', 'matam-blogger-pro' ), __( 'Plenty of visits, but visitors do not stay or read on.', 'matam-blogger-pro' ) ),
			'outdated'   => array( __( 'Popular but outdated', 'matam-blogger-pro' ), __( 'Bring in readers, but have not been updated for a long time.', 'matam-blogger-pro' ) ),
			'no_traffic' => array( __( 'No search traffic', 'matam-blogger-pro' ), __( 'Published for months, almost never found through search.', 'matam-blogger-pro' ) ),
			'gaining'    => array( __( 'Gaining', 'matam-blogger-pro' ), __( 'Growing: more clicks than in the 28 days before.', 'matam-blogger-pro' ) ),
		);
	}

	/**
	 * Expected click rate for a search position (typical organic CTR curve).
	 *
	 * @param float $pos Average position.
	 * @return float 0–1
	 */
	public static function expected_ctr( $pos ) {
		$curve = array( 1 => 0.28, 2 => 0.15, 3 => 0.11, 4 => 0.08, 5 => 0.065, 6 => 0.05, 7 => 0.04, 8 => 0.032, 9 => 0.027, 10 => 0.024 );
		$p     = (int) max( 1, round( $pos ) );
		return isset( $curve[ $p ] ) ? $curve[ $p ] : ( $p <= 20 ? 0.012 : 0.005 );
	}

	/**
	 * Which data sources have data.
	 *
	 * @return array gsc, ga, lgpi, views (bool), gsc_end, ga_end.
	 */
	public static function sources() {
		global $wpdb;
		$out = array(
			'gsc'     => false,
			'ga'      => false,
			'lgpi'    => false,
			'views'   => false,
			'gsc_end' => '',
			'ga_end'  => '',
		);
		if ( MTBP_Topics::table_ready( 'gsc' ) ) {
			$t              = MTBP_Topics::table( 'gsc' );
			$out['gsc_end'] = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(day) FROM %i WHERE impressions > 0 OR clicks > 0', $t ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			$out['ga_end']  = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(day) FROM %i WHERE sessions > 0', $t ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			$out['gsc']     = '' !== $out['gsc_end'];
			$out['ga']      = '' !== $out['ga_end'];
		}
		if ( defined( 'LGPI_VERSION' ) ) {
			$t           = $wpdb->prefix . 'lgpi_daily';
			$out['lgpi'] = $t === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema check.
		}
		if ( ! $out['lgpi'] && MTBP_Topics::table_ready( 'views' ) ) {
			$out['views'] = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i LIMIT 1', MTBP_Topics::table( 'views' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		}
		return $out;
	}

	/**
	 * Numbers per published article (cached for an hour).
	 *
	 * @param bool $fresh Skip the cache.
	 * @return array sources, totals, posts => id => stats
	 */
	public static function stats( $fresh = false ) {
		$cached = get_transient( self::CACHE );
		if ( ! $fresh && is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$src   = self::sources();
		$posts = array();
		$ids   = MTBP_Topics::post_ids();
		foreach ( $ids as $id ) {
			$posts[ $id ] = array(
				'clicks'      => 0,
				'clicks_prev' => 0,
				'impr'        => 0,
				'impr_prev'   => 0,
				'pos'         => 0.0,
				'ctr'         => 0.0,
				'sessions'    => 0,
				'engaged'     => 0,
				'views'       => 0,
				'views_prev'  => 0,
				'search'      => null,
				'seconds'     => null,
			);
		}
		$t = MTBP_Topics::table( 'gsc' );
		if ( $src['gsc'] ) {
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, cached in a transient.
				$wpdb->prepare(
					'SELECT post_id,
						SUM(CASE WHEN day > DATE_SUB(%s, INTERVAL 28 DAY) THEN clicks ELSE 0 END) AS c,
						SUM(CASE WHEN day <= DATE_SUB(%s, INTERVAL 28 DAY) THEN clicks ELSE 0 END) AS cp,
						SUM(CASE WHEN day > DATE_SUB(%s, INTERVAL 28 DAY) THEN impressions ELSE 0 END) AS i,
						SUM(CASE WHEN day <= DATE_SUB(%s, INTERVAL 28 DAY) THEN impressions ELSE 0 END) AS ip,
						SUM(CASE WHEN day > DATE_SUB(%s, INTERVAL 28 DAY) THEN position * impressions ELSE 0 END) AS ps
					FROM %i WHERE day > DATE_SUB(%s, INTERVAL 56 DAY) AND day <= %s GROUP BY post_id',
					$src['gsc_end'],
					$src['gsc_end'],
					$src['gsc_end'],
					$src['gsc_end'],
					$src['gsc_end'],
					$t,
					$src['gsc_end'],
					$src['gsc_end']
				)
			);
			foreach ( $rows as $r ) {
				if ( ! isset( $posts[ (int) $r->post_id ] ) ) {
					continue;
				}
				$p                = &$posts[ (int) $r->post_id ];
				$p['clicks']      = (int) $r->c;
				$p['clicks_prev'] = (int) $r->cp;
				$p['impr']        = (int) $r->i;
				$p['impr_prev']   = (int) $r->ip;
				$p['pos']         = $r->i > 0 ? round( $r->ps / $r->i, 1 ) : 0.0;
				$p['ctr']         = $r->i > 0 ? $r->c / $r->i : 0.0;
				unset( $p );
			}
		}
		if ( $src['ga'] ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, SUM(sessions) AS s, SUM(engaged) AS e FROM %i WHERE day > DATE_SUB(%s, INTERVAL 28 DAY) AND day <= %s GROUP BY post_id', $t, $src['ga_end'], $src['ga_end'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, cached in a transient.
			foreach ( $rows as $r ) {
				if ( isset( $posts[ (int) $r->post_id ] ) ) {
					$posts[ (int) $r->post_id ]['sessions'] = (int) $r->s;
					$posts[ (int) $r->post_id ]['engaged']  = (int) $r->e;
				}
			}
		}
		$today = current_time( 'Y-m-d' );
		if ( $src['lgpi'] ) {
			$types = MTBP_Topics::types();
			$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Companion plugin's table, cached in a transient.
				$wpdb->prepare(
					'SELECT obj_id, SUM(CASE WHEN day > DATE_SUB(%s, INTERVAL 28 DAY) THEN views ELSE 0 END) AS v, SUM(CASE WHEN day <= DATE_SUB(%s, INTERVAL 28 DAY) THEN views ELSE 0 END) AS vp, SUM(CASE WHEN day > DATE_SUB(%s, INTERVAL 28 DAY) THEN src_search ELSE 0 END) AS s FROM %i WHERE day > DATE_SUB(%s, INTERVAL 56 DAY) AND obj_type IN (' . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') GROUP BY obj_id', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Placeholders built for the list.
					array_merge( array( $today, $today, $today, $wpdb->prefix . 'lgpi_daily', $today ), $types )
				)
			);
			foreach ( $rows as $r ) {
				if ( isset( $posts[ (int) $r->obj_id ] ) ) {
					$posts[ (int) $r->obj_id ]['views']      = (int) $r->v;
					$posts[ (int) $r->obj_id ]['views_prev'] = (int) $r->vp;
					$posts[ (int) $r->obj_id ]['search']     = (int) $r->s;
				}
			}
			// Time on page from the companion's recent hits.
			$hits = $wpdb->prefix . 'lgpi_hits';
			if ( $hits === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $hits ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema check.
				$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT obj, AVG(dur) AS d, COUNT(*) AS n, SUM(CASE WHEN dur >= 10 THEN 1 ELSE 0 END) AS e FROM %i WHERE ts > %d AND dur > 0 GROUP BY obj', $hits, time() - 28 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Companion plugin's table, cached in a transient.
				foreach ( $rows as $r ) {
					$parts = explode( ':', (string) $r->obj );
					$id    = isset( $parts[1] ) ? (int) $parts[1] : 0;
					if ( isset( $posts[ $id ] ) && $r->n >= 5 ) {
						$posts[ $id ]['seconds'] = (int) round( $r->d );
						if ( ! $src['ga'] ) {
							$posts[ $id ]['sessions'] = (int) $r->n;
							$posts[ $id ]['engaged']  = (int) $r->e;
						}
					}
				}
			}
		} elseif ( $src['views'] ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, SUM(CASE WHEN day > DATE_SUB(%s, INTERVAL 28 DAY) THEN views ELSE 0 END) AS v, SUM(CASE WHEN day <= DATE_SUB(%s, INTERVAL 28 DAY) THEN views ELSE 0 END) AS vp FROM %i WHERE day > DATE_SUB(%s, INTERVAL 56 DAY) GROUP BY post_id', $today, $today, MTBP_Topics::table( 'views' ), $today ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, cached in a transient.
			foreach ( $rows as $r ) {
				if ( isset( $posts[ (int) $r->post_id ] ) ) {
					$posts[ (int) $r->post_id ]['views']      = (int) $r->v;
					$posts[ (int) $r->post_id ]['views_prev'] = (int) $r->vp;
				}
			}
		}
		$totals = array(
			'clicks'      => 0,
			'clicks_prev' => 0,
			'impr'        => 0,
			'impr_prev'   => 0,
			'sessions'    => 0,
			'engaged'     => 0,
			'views'       => 0,
			'views_prev'  => 0,
			'ps'          => 0.0,
		);
		foreach ( $posts as $p ) {
			foreach ( array( 'clicks', 'clicks_prev', 'impr', 'impr_prev', 'sessions', 'engaged', 'views', 'views_prev' ) as $k ) {
				$totals[ $k ] += $p[ $k ];
			}
			$totals['ps'] += $p['pos'] * $p['impr'];
		}
		$totals['pos'] = $totals['impr'] > 0 ? round( $totals['ps'] / $totals['impr'], 1 ) : 0;
		$totals['ctr'] = $totals['impr'] > 0 ? $totals['clicks'] / $totals['impr'] : 0;
		$out           = array(
			'sources' => $src,
			'totals'  => $totals,
			'posts'   => $posts,
			'daily'   => self::daily( $src ),
		);
		set_transient( self::CACHE, $out, HOUR_IN_SECONDS );
		return $out;
	}

	/**
	 * Site-wide clicks per day (last 56 days of data) for the small chart.
	 *
	 * @param array $src Sources.
	 * @return array day => clicks
	 */
	private static function daily( $src ) {
		if ( ! $src['gsc'] ) {
			return array();
		}
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT day, SUM(clicks) AS c FROM %i WHERE day > DATE_SUB(%s, INTERVAL 56 DAY) AND day <= %s GROUP BY day ORDER BY day', MTBP_Topics::table( 'gsc' ), $src['gsc_end'], $src['gsc_end'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, cached in a transient.
		$out  = array();
		foreach ( $rows as $r ) {
			$out[ $r->day ] = (int) $r->c;
		}
		return $out;
	}

	/**
	 * Traffic of a post for "popular" decisions: clicks, else sessions, else views.
	 *
	 * @param array $p Stats.
	 * @return int
	 */
	private static function traffic( $p ) {
		return max( $p['clicks'], $p['sessions'], $p['views'] );
	}

	/**
	 * Articles in a list with a recommendation each.
	 *
	 * @param string $list  List key.
	 * @param array  $stats From stats().
	 * @return array id => [why, fix, sort]
	 */
	public static function pick( $list, $stats ) {
		$src   = $stats['sources'];
		$out   = array();
		$stale = class_exists( 'Matam_Settings' ) ? (int) Matam_Settings::get( 'stale_days', 365 ) : 365;
		// Top 30% by traffic counts as popular.
		$traffic = array();
		foreach ( $stats['posts'] as $id => $p ) {
			$traffic[ $id ] = self::traffic( $p );
		}
		arsort( $traffic );
		$popular = array_slice( array_filter( $traffic ), 0, max( 3, (int) ceil( count( array_filter( $traffic ) ) * 0.3 ) ), true );
		foreach ( $stats['posts'] as $id => $p ) {
			switch ( $list ) {
				case 'losing':
					if ( $src['gsc'] && $p['clicks_prev'] >= 10 && $p['clicks'] < 0.8 * $p['clicks_prev'] ) {
						$drop       = $p['clicks_prev'] - $p['clicks'];
						$out[ $id ] = array(
							/* translators: 1: previous clicks, 2: current clicks, 3: percent drop. */
							'why'  => sprintf( __( 'Clicks fell from %1$s to %2$s (−%3$d%%).', 'matam-blogger-pro' ), number_format_i18n( $p['clicks_prev'] ), number_format_i18n( $p['clicks'] ), (int) round( 100 * $drop / $p['clicks_prev'] ) ),
							'fix'  => $p['impr'] < 0.8 * $p['impr_prev']
								? __( 'Google shows it less often too. Check whether newer articles (yours or others\') now answer the search better, then update the facts, add what is missing and refresh the date.', 'matam-blogger-pro' )
								: __( 'It is shown as often, but fewer people click. A competitor may have a better title, or your result looks older. Refresh the title, meta description and the content date.', 'matam-blogger-pro' ),
							'sort' => $drop,
						);
					}
					break;
				case 'losing_imp':
					if ( $src['gsc'] && $p['impr_prev'] >= 100 && $p['impr'] < 0.75 * $p['impr_prev'] ) {
						$drop       = $p['impr_prev'] - $p['impr'];
						$out[ $id ] = array(
							/* translators: 1: previous, 2: current, 3: percent. */
							'why'  => sprintf( __( 'Shown %1$s times before, %2$s times now (−%3$d%%).', 'matam-blogger-pro' ), number_format_i18n( $p['impr_prev'] ), number_format_i18n( $p['impr'] ), (int) round( 100 * $drop / $p['impr_prev'] ) ),
							'fix'  => __( 'It ranks for fewer searches. Update it with current information, cover the questions people ask now, and link to it from related articles. Check Overlaps: another of your articles may be taking its place.', 'matam-blogger-pro' ),
							'sort' => $drop,
						);
					}
					break;
				case 'low_ctr':
					if ( $src['gsc'] && $p['impr'] >= 200 && $p['pos'] > 0 && $p['pos'] <= 20 ) {
						$exp = self::expected_ctr( $p['pos'] );
						if ( $p['ctr'] < 0.5 * $exp ) {
							$out[ $id ] = array(
								/* translators: 1: impressions, 2: position, 3: CTR, 4: expected CTR. */
								'why'  => sprintf( __( 'Shown %1$s times at position %2$s, but only %3$s click (about %4$s is usual there).', 'matam-blogger-pro' ), number_format_i18n( $p['impr'] ), number_format_i18n( $p['pos'], 1 ), self::pct( $p['ctr'] ), self::pct( $exp ) ),
								'fix'  => __( 'Rewrite the title and meta description so they promise exactly what the searcher wants, with a clear benefit. Check the Content monitor for a missing description or featured image.', 'matam-blogger-pro' ),
								'sort' => (int) round( $p['impr'] * ( $exp - $p['ctr'] ) ),
							);
						}
					}
					break;
				case 'engagement':
					if ( $p['sessions'] >= 30 && $p['engaged'] < 0.45 * $p['sessions'] ) {
						$rate       = $p['engaged'] / $p['sessions'];
						$out[ $id ] = array(
							'why'  => $src['ga']
								/* translators: 1: sessions, 2: engagement rate. */
								? sprintf( __( '%1$s visits, but only %2$s were engaged.', 'matam-blogger-pro' ), number_format_i18n( $p['sessions'] ), self::pct( $rate ) )
								/* translators: 1: visits, 2: seconds. */
								: sprintf( __( '%1$s visits, average time on page %2$d seconds.', 'matam-blogger-pro' ), number_format_i18n( $p['sessions'] ), (int) $p['seconds'] ),
							'fix'  => __( 'Answer the main question in the first lines, break the text up with headings, lists and images, add a table of contents, and end with links to related articles so readers continue.', 'matam-blogger-pro' ),
							'sort' => (int) round( $p['sessions'] * ( 1 - $rate ) ),
						);
					}
					break;
				case 'outdated':
					if ( isset( $popular[ $id ] ) ) {
						$post  = get_post( $id );
						$fresh = get_post_meta( $id, '_matam_fresh', true );
						$days  = $post ? (int) floor( ( time() - strtotime( $post->post_modified_gmt . ' UTC' ) ) / DAY_IN_SECONDS ) : 0;
						$check = (string) get_post_meta( $id, '_matam_fact_checked', true );
						if ( $check ) {
							$days = min( $days, (int) floor( ( time() - strtotime( $check . ' UTC' ) ) / DAY_IN_SECONDS ) );
						}
						if ( $days > $stale || ( '' !== $fresh && (int) $fresh < 50 ) ) {
							$out[ $id ] = array(
								'why'  => '' !== $fresh && (int) $fresh < 50
									/* translators: 1: traffic, 2: freshness score. */
									? sprintf( __( '%1$s visits or clicks, freshness score %2$d/100.', 'matam-blogger-pro' ), number_format_i18n( $traffic[ $id ] ), (int) $fresh )
									/* translators: 1: traffic, 2: days. */
									: sprintf( __( '%1$s visits or clicks, last updated %2$d days ago.', 'matam-blogger-pro' ), number_format_i18n( $traffic[ $id ] ), $days ),
								'fix'  => __( 'This is one of your most read articles – keep it current. Check the facts, years, prices, screenshots and links, then mark it as fact-checked.', 'matam-blogger-pro' ),
								'sort' => $traffic[ $id ],
							);
						}
					}
					break;
				case 'no_traffic':
					$post = get_post( $id );
					if ( $post && strtotime( $post->post_date_gmt . ' UTC' ) < time() - 90 * DAY_IN_SECONDS ) {
						$none = false;
						if ( $src['gsc'] ) {
							$none = 0 === $p['clicks'] && $p['impr'] < 20;
						} elseif ( $src['lgpi'] ) {
							$none = 0 === (int) $p['search'];
						}
						if ( $none ) {
							$out[ $id ] = array(
								'why'  => $src['gsc']
									/* translators: %s: impressions. */
									? sprintf( __( 'No clicks and %s impressions in 28 days.', 'matam-blogger-pro' ), number_format_i18n( $p['impr'] ) )
									: __( 'No visits from search engines in 28 days.', 'matam-blogger-pro' ),
								'fix'  => __( 'Decide its future: improve it around one clear search question, merge it into a stronger related article (see Overlaps), or keep it for your readers if search was never its goal.', 'matam-blogger-pro' ),
								'sort' => (int) floor( ( time() - strtotime( $post->post_date_gmt . ' UTC' ) ) / DAY_IN_SECONDS ),
							);
						}
					}
					break;
				case 'gaining':
					if ( $src['gsc'] && $p['clicks'] >= 10 && $p['clicks'] >= 1.2 * $p['clicks_prev'] && $p['clicks'] - $p['clicks_prev'] >= 5 ) {
						$out[ $id ] = array(
							/* translators: 1: previous, 2: current. */
							'why'  => sprintf( __( 'Clicks rose from %1$s to %2$s.', 'matam-blogger-pro' ), number_format_i18n( $p['clicks_prev'] ), number_format_i18n( $p['clicks'] ) ),
							'fix'  => __( 'Build on it: link to it from related articles, make sure it has a clear next step for readers, and keep it fresh.', 'matam-blogger-pro' ),
							'sort' => $p['clicks'] - $p['clicks_prev'],
						);
					}
					break;
			}
		}
		uasort(
			$out,
			static function ( $a, $b ) {
				return $b['sort'] <=> $a['sort'];
			}
		);
		return $out;
	}

	/**
	 * Percentage text.
	 *
	 * @param float $f 0–1.
	 * @return string
	 */
	public static function pct( $f ) {
		return number_format_i18n( 100 * $f, $f < 0.1 ? 1 : 0 ) . '%';
	}

	/**
	 * Change text and class.
	 *
	 * @param int $now  Now.
	 * @param int $then Before.
	 * @return string HTML.
	 */
	private static function delta( $now, $then ) {
		if ( ! $then && ! $now ) {
			return '';
		}
		if ( ! $then ) {
			return '<span class="mtbp-delta mtbp-delta--up">' . esc_html__( 'new', 'matam-blogger-pro' ) . '</span>';
		}
		$pct = (int) round( 100 * ( $now - $then ) / $then );
		$cls = $pct > 0 ? 'up' : ( $pct < 0 ? 'down' : 'flat' );
		return '<span class="mtbp-delta mtbp-delta--' . esc_attr( $cls ) . '">' . esc_html( ( $pct > 0 ? '+' : '' ) . $pct . '%' ) . '</span>';
	}

	/* ------------------------------------------------------------------
	 * Columns in the posts manager and the WordPress posts list.
	 * ------------------------------------------------------------------ */

	/**
	 * Short performance text for one post.
	 *
	 * @param int $post_id Post.
	 * @return string HTML ('' without data).
	 */
	public static function cell( $post_id ) {
		static $stats = null;
		if ( null === $stats ) {
			$stats = self::stats();
		}
		if ( ! isset( $stats['posts'][ $post_id ] ) ) {
			return '';
		}
		$p   = $stats['posts'][ $post_id ];
		$src = $stats['sources'];
		if ( $src['gsc'] ) {
			/* translators: %s: clicks. */
			return '<span class="mtbp-perf-cell" title="' . esc_attr__( 'Google clicks in the last 28 days, compared with the 28 days before', 'matam-blogger-pro' ) . '">' . esc_html( sprintf( __( '%s clicks', 'matam-blogger-pro' ), number_format_i18n( $p['clicks'] ) ) ) . ' ' . self::delta( $p['clicks'], $p['clicks_prev'] ) . '</span>';
		}
		if ( $src['lgpi'] || $src['views'] ) {
			/* translators: %s: views. */
			return '<span class="mtbp-perf-cell" title="' . esc_attr__( 'Views in the last 28 days, compared with the 28 days before', 'matam-blogger-pro' ) . '">' . esc_html( sprintf( __( '%s views', 'matam-blogger-pro' ), number_format_i18n( $p['views'] ) ) ) . ' ' . self::delta( $p['views'], $p['views_prev'] ) . '</span>';
		}
		return '';
	}

	/**
	 * Column for the Matam posts manager.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function manager_columns( $columns ) {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}
		$columns['mtbp_performance'] = array(
			'label'   => __( 'Performance (28 days)', 'matam-blogger-pro' ),
			'sort'    => '',
			'default' => false,
			'render'  => array( __CLASS__, 'manager_value' ),
		);
		return $columns;
	}

	/**
	 * Value for the posts manager column.
	 *
	 * @param WP_Post|int $post Post.
	 * @return string HTML.
	 */
	public static function manager_value( $post ) {
		$id   = $post instanceof WP_Post ? $post->ID : (int) $post;
		$html = self::cell( $id );
		return '' !== $html ? $html : '<span class="matam-muted">—</span>';
	}

	/**
	 * Column in the WordPress posts list (only when there is data).
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function list_column( $columns ) {
		$src = self::stats()['sources'];
		if ( $src['gsc'] || $src['lgpi'] || $src['views'] ) {
			$columns['mtbp_performance'] = __( 'Performance', 'matam-blogger-pro' );
		}
		return $columns;
	}

	/**
	 * Cell in the WordPress posts list.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post.
	 */
	public static function list_cell( $column, $post_id ) {
		if ( 'mtbp_performance' === $column ) {
			echo wp_kses_post( self::manager_value( $post_id ) );
		}
	}

	/* ------------------------------------------------------------------
	 * Screen.
	 * ------------------------------------------------------------------ */

	/**
	 * Screen.
	 */
	public static function pages() {
		Matam_Admin::add_page( 'matam-performance', __( 'Article performance', 'matam-blogger-pro' ), __( 'Performance', 'matam-blogger-pro' ), '', array( __CLASS__, 'render' ), 42 );
	}

	/**
	 * Assets.
	 */
	public static function admin_assets() {
		if ( class_exists( 'Matam_Admin' ) && Matam_Admin::is_screen( array( 'matam-performance' ) ) ) {
			MTBP_Topics::enqueue();
		}
	}

	/**
	 * Small SVG line chart.
	 *
	 * @param array $daily day => value.
	 * @return string
	 */
	private static function chart( $daily ) {
		if ( count( $daily ) < 2 ) {
			return '';
		}
		$w   = 560;
		$h   = 90;
		$max = max( 1, max( $daily ) );
		$n   = count( $daily ) - 1;
		$pts = array();
		$i   = 0;
		foreach ( $daily as $v ) {
			$pts[] = round( $i * $w / $n, 1 ) . ',' . round( $h - 4 - ( $h - 8 ) * $v / $max, 1 );
			++$i;
		}
		$days = array_keys( $daily );
		return '<svg class="mtbp-chart" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" role="img" aria-label="' . esc_attr__( 'Clicks per day', 'matam-blogger-pro' ) . '"><polyline fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke" points="' . esc_attr( implode( ' ', $pts ) ) . '"/></svg><div class="mtbp-chart__axis matam-muted"><span>' . esc_html( $days[0] ) . '</span><span>' . esc_html( end( $days ) ) . '</span></div>';
	}

	/**
	 * Print the screen.
	 */
	public static function render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Filters and sorting only.
		$fresh = isset( $_GET['refresh'] );
		$list  = isset( $_GET['list'] ) ? sanitize_key( wp_unslash( $_GET['list'] ) ) : 'all';
		$sort  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
		$order = isset( $_GET['order'] ) && 'asc' === $_GET['order'] ? 'asc' : 'desc';
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$lists = self::lists();
		$list  = isset( $lists[ $list ] ) ? $list : 'all';
		$stats = self::stats( $fresh );
		$src   = $stats['sources'];
		$tot   = $stats['totals'];
		$any   = $src['gsc'] || $src['ga'] || $src['lgpi'] || $src['views'];
		$base  = admin_url( 'admin.php?page=matam-performance' );
		$counts = array();
		foreach ( array_keys( $lists ) as $k ) {
			$counts[ $k ] = 'all' === $k ? count( $stats['posts'] ) : count( self::pick( $k, $stats ) );
		}
		?>
		<div class="wrap matam-wrap mtbp-intel" data-mtbp-screen="performance">
			<?php
			Matam_Admin::header(
				__( 'Article performance', 'matam-blogger-pro' ),
				__( 'How each article really does, and which ones to work on next.', 'matam-blogger-pro' ),
				'<a class="button" href="' . esc_url( add_query_arg( 'refresh', 1, $base ) ) . '">' . esc_html__( 'Refresh numbers', 'matam-blogger-pro' ) . '</a>' . ( current_user_can( 'manage_options' ) ? ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=matam-google' ) ) . '">' . esc_html__( 'Google data', 'matam-blogger-pro' ) . '</a>' : '' )
			);
			?>
			<div class="mtbp-sources">
				<span class="matam-badge <?php echo $src['gsc'] ? 'matam-badge--ok' : ''; ?>"><?php echo esc_html( $src['gsc'] ? __( 'Search Console: on', 'matam-blogger-pro' ) : __( 'Search Console: no data', 'matam-blogger-pro' ) ); ?></span>
				<span class="matam-badge <?php echo $src['ga'] ? 'matam-badge--ok' : ''; ?>"><?php echo esc_html( $src['ga'] ? __( 'Analytics: on', 'matam-blogger-pro' ) : __( 'Analytics: no data', 'matam-blogger-pro' ) ); ?></span>
				<?php if ( $src['lgpi'] ) : ?>
					<span class="matam-badge matam-badge--ok"><?php esc_html_e( 'Views: Laghavi Performance Insight', 'matam-blogger-pro' ); ?></span>
				<?php elseif ( $src['views'] ) : ?>
					<span class="matam-badge matam-badge--ok"><?php esc_html_e( 'Views: Matam view counter', 'matam-blogger-pro' ); ?></span>
				<?php endif; ?>
				<?php if ( $src['gsc'] ) : ?>
					<span class="matam-muted">
						<?php
						/* translators: %s: date. */
						echo esc_html( sprintf( __( 'Last 28 days up to %s, compared with the 28 days before.', 'matam-blogger-pro' ), $src['gsc_end'] ) );
						?>
					</span>
				<?php endif; ?>
			</div>
			<?php if ( ! $any ) : ?>
				<div class="matam-card matam-empty">
					<span class="dashicons dashicons-chart-line"></span>
					<p><?php esc_html_e( 'No performance data yet. Connect Google Search Console and Analytics, or import a Search Console export, to see which articles do well and which need work.', 'matam-blogger-pro' ); ?></p>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=matam-google' ) ); ?>"><?php esc_html_e( 'Set up Google data', 'matam-blogger-pro' ); ?></a></p>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<div class="matam-grid matam-grid--4">
					<?php if ( $src['gsc'] ) : ?>
						<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Clicks from Google', 'matam-blogger-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $tot['clicks'] ) ); ?></div><div class="matam-stat__note"><?php echo wp_kses_post( self::delta( $tot['clicks'], $tot['clicks_prev'] ) ); ?> <?php esc_html_e( 'vs previous 28 days', 'matam-blogger-pro' ); ?></div></div>
						<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Impressions', 'matam-blogger-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $tot['impr'] ) ); ?></div><div class="matam-stat__note"><?php echo wp_kses_post( self::delta( $tot['impr'], $tot['impr_prev'] ) ); ?></div></div>
						<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Click rate · position', 'matam-blogger-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( self::pct( $tot['ctr'] ) ); ?></div><div class="matam-stat__note">
							<?php
							/* translators: %s: position. */
							echo esc_html( sprintf( __( 'average position %s', 'matam-blogger-pro' ), number_format_i18n( $tot['pos'], 1 ) ) );
							?>
						</div></div>
					<?php endif; ?>
					<?php if ( $src['ga'] ) : ?>
						<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Sessions (Analytics)', 'matam-blogger-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $tot['sessions'] ) ); ?></div><div class="matam-stat__note">
							<?php
							/* translators: %s: engagement rate. */
							echo esc_html( sprintf( __( '%s engaged', 'matam-blogger-pro' ), self::pct( $tot['sessions'] ? $tot['engaged'] / $tot['sessions'] : 0 ) ) );
							?>
						</div></div>
					<?php elseif ( $src['lgpi'] || $src['views'] ) : ?>
						<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Views', 'matam-blogger-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $tot['views'] ) ); ?></div><div class="matam-stat__note"><?php echo wp_kses_post( self::delta( $tot['views'], $tot['views_prev'] ) ); ?></div></div>
					<?php endif; ?>
				</div>
				<?php if ( $stats['daily'] ) : ?>
					<div class="matam-card mtbp-chart-card"><h2><?php esc_html_e( 'Clicks per day (all articles)', 'matam-blogger-pro' ); ?></h2><?php echo self::chart( $stats['daily'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built from numbers, attributes escaped. ?></div>
				<?php endif; ?>
				<nav class="matam-tabs mtbp-perf-tabs">
					<?php foreach ( $lists as $k => $l ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'list', $k, $base ) ); ?>" class="<?php echo $list === $k ? 'is-active' : ''; ?>"><?php echo esc_html( $l[0] ); ?> <span class="matam-badge<?php echo 'all' !== $k && $counts[ $k ] ? ( 'gaining' === $k ? ' matam-badge--ok' : ' matam-badge--warn' ) : ''; ?>"><?php echo esc_html( number_format_i18n( $counts[ $k ] ) ); ?></span></a>
					<?php endforeach; ?>
				</nav>
				<p class="matam-muted"><?php echo esc_html( $lists[ $list ][1] ); ?></p>
				<?php self::table( $list, $stats, $sort, $order, $paged ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Table of a list.
	 *
	 * @param string $list  List.
	 * @param array  $stats Stats.
	 * @param string $sort  Sort column.
	 * @param string $order asc|desc.
	 * @param int    $paged Page.
	 */
	private static function table( $list, $stats, $sort, $order, $paged ) {
		$src  = $stats['sources'];
		$rows = 'all' === $list ? array_fill_keys( array_keys( $stats['posts'] ), null ) : self::pick( $list, $stats );
		$cols = array( 'title' => __( 'Article', 'matam-blogger-pro' ) );
		if ( $src['gsc'] ) {
			$cols += array(
				'clicks' => __( 'Clicks', 'matam-blogger-pro' ),
				'change' => __( 'Change', 'matam-blogger-pro' ),
				'impr'   => __( 'Impressions', 'matam-blogger-pro' ),
				'ctr'    => __( 'CTR', 'matam-blogger-pro' ),
				'pos'    => __( 'Position', 'matam-blogger-pro' ),
			);
		}
		if ( $src['ga'] || ( $src['lgpi'] && array_filter( wp_list_pluck( $stats['posts'], 'sessions' ) ) ) ) {
			$cols += array(
				'sessions' => $src['ga'] ? __( 'Sessions', 'matam-blogger-pro' ) : __( 'Timed visits', 'matam-blogger-pro' ),
				'engaged'  => __( 'Engaged', 'matam-blogger-pro' ),
			);
		}
		if ( $src['lgpi'] || $src['views'] ) {
			$cols['views'] = __( 'Views', 'matam-blogger-pro' );
		}
		if ( 'all' === $list ) {
			if ( '' === $sort || ! isset( $cols[ $sort ] ) ) {
				$sort = $src['gsc'] ? 'clicks' : ( isset( $cols['views'] ) ? 'views' : 'title' );
			}
			$ids = array_keys( $rows );
			$val = static function ( $id ) use ( $stats, $sort ) {
				$p = $stats['posts'][ $id ];
				switch ( $sort ) {
					case 'title':
						return strtolower( get_the_title( $id ) );
					case 'change':
						return $p['clicks'] - $p['clicks_prev'];
					case 'engaged':
						return $p['sessions'] ? $p['engaged'] / $p['sessions'] : 0;
					case 'pos':
						return $p['pos'] > 0 ? $p['pos'] : 999;
					default:
						return isset( $p[ $sort ] ) ? $p[ $sort ] : 0;
				}
			};
			usort(
				$ids,
				static function ( $a, $b ) use ( $val, $order ) {
					$c = $val( $a ) <=> $val( $b );
					return 'asc' === $order ? $c : -$c;
				}
			);
			$rows = array_fill_keys( $ids, null );
		}
		$total = count( $rows );
		$per   = 50;
		$rows  = array_slice( $rows, ( $paged - 1 ) * $per, $per, true );
		if ( ! $rows ) {
			echo '<div class="matam-card matam-empty"><p>' . esc_html__( 'No articles in this list right now.', 'matam-blogger-pro' ) . '</p></div>';
			return;
		}
		$base = admin_url( 'admin.php?page=matam-performance&list=' . $list );
		?>
		<div class="matam-card matam-card--flush mtbp-table-wrap">
			<table class="matam-table mtbp-perf-table">
				<thead><tr>
					<?php foreach ( $cols as $k => $label ) : ?>
						<th>
							<?php if ( 'all' === $list ) : ?>
								<a href="<?php echo esc_url( add_query_arg( array( 'orderby' => $k, 'order' => $sort === $k && 'desc' === $order ? 'asc' : 'desc' ), $base ) ); ?>"><?php echo esc_html( $label ); ?><?php echo $sort === $k ? ( 'desc' === $order ? ' ↓' : ' ↑' ) : ''; ?></a>
							<?php else : ?>
								<?php echo esc_html( $label ); ?>
							<?php endif; ?>
						</th>
					<?php endforeach; ?>
					<?php if ( 'all' !== $list ) : ?>
						<th><?php esc_html_e( 'What we suggest', 'matam-blogger-pro' ); ?></th>
					<?php endif; ?>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $id => $rec ) : ?>
					<?php $p = $stats['posts'][ $id ]; ?>
					<tr>
						<td class="mtbp-perf-title">
							<strong><a href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></strong>
							<div class="matam-muted"><a href="<?php echo esc_url( get_permalink( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'matam-blogger-pro' ); ?></a> · <?php echo esc_html( get_the_date( '', $id ) ); ?></div>
							<?php if ( $rec ) : ?>
								<div class="mtbp-why"><?php echo esc_html( $rec['why'] ); ?></div>
							<?php endif; ?>
						</td>
						<?php if ( isset( $cols['clicks'] ) ) : ?>
							<td><?php echo esc_html( number_format_i18n( $p['clicks'] ) ); ?></td>
							<td><?php echo wp_kses_post( self::delta( $p['clicks'], $p['clicks_prev'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $p['impr'] ) ); ?> <?php echo wp_kses_post( self::delta( $p['impr'], $p['impr_prev'] ) ); ?></td>
							<td><?php echo $p['impr'] ? esc_html( self::pct( $p['ctr'] ) ) : '—'; ?></td>
							<td><?php echo $p['pos'] > 0 ? esc_html( number_format_i18n( $p['pos'], 1 ) ) : '—'; ?></td>
						<?php endif; ?>
						<?php if ( isset( $cols['sessions'] ) ) : ?>
							<td><?php echo esc_html( number_format_i18n( $p['sessions'] ) ); ?></td>
							<td><?php echo $p['sessions'] ? esc_html( self::pct( $p['engaged'] / $p['sessions'] ) ) : '—'; ?></td>
						<?php endif; ?>
						<?php if ( isset( $cols['views'] ) ) : ?>
							<td><?php echo esc_html( number_format_i18n( $p['views'] ) ); ?> <?php echo wp_kses_post( self::delta( $p['views'], $p['views_prev'] ) ); ?></td>
						<?php endif; ?>
						<?php if ( $rec ) : ?>
							<td class="mtbp-fix"><?php echo esc_html( $rec['fix'] ); ?>
								<div class="matam-row mtbp-fix__links">
									<a class="button button-small" href="<?php echo esc_url( (string) get_edit_post_link( $id ) ); ?>"><?php esc_html_e( 'Update article', 'matam-blogger-pro' ); ?></a>
									<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=matam-monitor&post=' . $id ) ); ?>"><?php esc_html_e( 'Check its issues', 'matam-blogger-pro' ); ?></a>
								</div>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			);
			echo '</div></div>';
		}
	}
}
