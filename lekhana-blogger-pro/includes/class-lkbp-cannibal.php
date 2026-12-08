<?php
/**
 * Duplicate and cannibalization detector: pairs of articles that may compete for the same readers and searches.
 *
 * It compares titles, focus keywords (Yoast, Rank Math, SEOPress), section headings, the wording itself
 * (word sequences and topic similarity) and, when Search Console is connected, the searches both articles appear for.
 * The result is a recommendation with reasons – the owner decides: keep both, merge, redirect one,
 * change the angle of one, or link them together.
 *
 * Data: table lkbp_cannibal (post_a < post_b, score 0–100, reasons JSON, status open|keep|merged|redirected|angle|linked),
 * option lkbp_redirects (path => [to, post, from_post, code, created, hits]), post meta _lkbp_merge on merged drafts.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cannibalization.
 */
class LKBP_Cannibal {

	const JOB       = 'lkbp_cannibal_job';
	const REDIRECTS = 'lkbp_redirects';
	const MIN_SCORE = 35;

	/**
	 * Prevents loops while publishing a merged draft.
	 *
	 * @var bool
	 */
	private static $merging = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect' ), 1 );
		add_action( 'transition_post_status', array( __CLASS__, 'on_publish' ), 20, 3 );
		add_action( 'lkbp_topics_done', array( __CLASS__, 'after_topics' ) );
		add_action( 'lkbp_daily', array( __CLASS__, 'cron' ), 40 );
		add_action( 'admin_notices', array( __CLASS__, 'merge_notice' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_notice' ) );
		add_action( 'deleted_post', array( __CLASS__, 'forget_post' ) );
	}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'open'       => __( 'To review', 'lekhana-blogger-pro' ),
			'keep'       => __( 'Kept both', 'lekhana-blogger-pro' ),
			'merged'     => __( 'Merged', 'lekhana-blogger-pro' ),
			'redirected' => __( 'Redirected', 'lekhana-blogger-pro' ),
			'angle'      => __( 'New angle', 'lekhana-blogger-pro' ),
			'linked'     => __( 'Linked together', 'lekhana-blogger-pro' ),
		);
	}

	/* ------------------------------------------------------------------
	 * Signals.
	 * ------------------------------------------------------------------ */

	/**
	 * Focus keyword of a post from the SEO plugin.
	 *
	 * @param int $post_id Post.
	 * @return string Lower-case keyword or ''.
	 */
	public static function focus_keyword( $post_id ) {
		foreach ( array( '_yoast_wpseo_focuskw', 'rank_math_focus_keyword', '_seopress_analysis_target_kw' ) as $key ) {
			$v = trim( (string) get_post_meta( $post_id, $key, true ) );
			if ( '' !== $v ) {
				$v = trim( (string) strtok( $v, ',' ) );
				return function_exists( 'mb_strtolower' ) ? mb_strtolower( $v, 'UTF-8' ) : strtolower( $v );
			}
		}
		return '';
	}

	/**
	 * Hashed 5-word sequences of a text (for "same wording" detection).
	 *
	 * @param string $text Plain text.
	 * @return array hash => true
	 */
	public static function shingles( $text ) {
		$text  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$words = preg_split( '/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		for ( $i = 0, $n = count( $words ) - 4; $i < $n; $i++ ) {
			$out[ crc32( implode( ' ', array_slice( $words, $i, 5 ) ) ) ] = true;
		}
		return $out;
	}

	/**
	 * Overlap of two hash sets.
	 *
	 * @param array $a Set.
	 * @param array $b Set.
	 * @return float 0–1 (share of the smaller text found in the other).
	 */
	public static function overlap( $a, $b ) {
		if ( ! $a || ! $b ) {
			return 0.0;
		}
		$inter = count( array_intersect_key( $a, $b ) );
		return $inter / min( count( $a ), count( $b ) );
	}

	/**
	 * Score a pair of posts.
	 *
	 * @param int   $a   Post A.
	 * @param int   $b   Post B.
	 * @param float $cos Topic similarity (0–1) if known, else -1.
	 * @return array score (0–100), reasons (list of [key, text, value]), kind (duplicate|intent|related).
	 */
	public static function score_pair( $a, $b, $cos = -1.0 ) {
		$pa = get_post( $a );
		$pb = get_post( $b );
		if ( ! $pa || ! $pb ) {
			return array(
				'score'   => 0,
				'reasons' => array(),
				'kind'    => 'related',
			);
		}
		$ia = LKBP_Topics::index_of( $a );
		$ib = LKBP_Topics::index_of( $b );
		if ( $cos < 0 ) {
			$data = LKBP_Topics::vectors( array( $a, $b ) );
			$cos  = isset( $data['vecs'][ $a ], $data['vecs'][ $b ] ) ? LKBP_Topics::cosine( $data['vecs'][ $a ], $data['vecs'][ $b ] ) : 0.0;
		}
		$signals = array();
		$reasons = array();

		// Titles.
		$ta    = array_unique( (array) $ia['t'] );
		$tb    = array_unique( (array) $ib['t'] );
		$title = LKBP_Topics::jaccard( $ta, $tb );
		$same  = array_intersect( $ta, $tb );
		$equal = strtolower( trim( $pa->post_title ) ) === strtolower( trim( $pb->post_title ) );
		if ( $equal ) {
			$title = 1.0;
		}
		$signals['title'] = array( 0.25, $title );
		if ( $title >= 0.3 ) {
			$words = array();
			foreach ( array_slice( $same, 0, 5 ) as $w ) {
				$words[] = '“' . ( isset( $ia['disp'][ $w ] ) ? $ia['disp'][ $w ] : $w ) . '”';
			}
			$reasons[] = array(
				'title',
				$equal
					? __( 'The titles are the same.', 'lekhana-blogger-pro' )
					/* translators: 1: list of shared words, 2: number of shared words, 3: words in the shorter title. */
					: sprintf( __( 'The titles share the key words %1$s (%2$d of %3$d).', 'lekhana-blogger-pro' ), implode( ', ', $words ), count( $same ), min( count( $ta ), count( $tb ) ) ),
				round( $title, 2 ),
			);
		}

		// Focus keywords.
		$ka = self::focus_keyword( $a );
		$kb = self::focus_keyword( $b );
		if ( '' !== $ka && '' !== $kb ) {
			$kw = $ka === $kb ? 1.0 : ( ( false !== strpos( $ka, $kb ) || false !== strpos( $kb, $ka ) ) ? 0.8 : LKBP_Topics::jaccard( LKBP_Topics::tokens( $ka ), LKBP_Topics::tokens( $kb ) ) );
			$signals['keyword'] = array( 0.2, $kw );
			if ( $kw >= 0.5 ) {
				$reasons[] = array(
					'keyword',
					$ka === $kb
						/* translators: %s: focus keyword. */
						? sprintf( __( 'Both use the focus keyword “%s”.', 'lekhana-blogger-pro' ), $ka )
						/* translators: 1: keyword A, 2: keyword B. */
						: sprintf( __( 'Their focus keywords are very close: “%1$s” and “%2$s”.', 'lekhana-blogger-pro' ), $ka, $kb ),
					round( $kw, 2 ),
				);
			}
		}

		// Headings.
		$ha = array_values( array_filter( array_map( array( 'LKBP_Topics', 'tokens' ), (array) $ia['h'] ) ) );
		$hb = array_values( array_filter( array_map( array( 'LKBP_Topics', 'tokens' ), (array) $ib['h'] ) ) );
		if ( count( $ha ) >= 2 && count( $hb ) >= 2 ) {
			$match = 0;
			$shown = array();
			foreach ( $ha as $k => $h ) {
				foreach ( $hb as $h2 ) {
					if ( LKBP_Topics::jaccard( $h, $h2 ) >= 0.6 ) {
						++$match;
						if ( count( $shown ) < 3 ) {
							$shown[] = '“' . $ia['h'][ $k ] . '”';
						}
						break;
					}
				}
			}
			$head               = $match / min( count( $ha ), count( $hb ) );
			$signals['heading'] = array( 0.15, $head );
			if ( $match >= 2 || $head >= 0.4 ) {
				$reasons[] = array(
					'heading',
					/* translators: 1: number of headings, 2: examples. */
					sprintf( _n( '%1$d section heading is nearly the same (%2$s).', '%1$d section headings are nearly the same (%2$s).', $match, 'lekhana-blogger-pro' ), $match, implode( ', ', $shown ) ),
					round( $head, 2 ),
				);
			}
		}

		// Wording.
		$sa      = self::shingles( LKBP_Topics::plain( $pa->post_content ) );
		$sb      = self::shingles( LKBP_Topics::plain( $pb->post_content ) );
		$copy    = self::overlap( $sa, $sb );
		$content = min( 1.0, 0.75 * $cos + 0.5 * $copy );
		$signals['content'] = array( 0.3, $content );
		if ( $cos >= 0.3 ) {
			$reasons[] = array(
				'topic',
				/* translators: %d: percentage. */
				sprintf( __( 'They cover the same subject: %d%% topic similarity.', 'lekhana-blogger-pro' ), (int) round( $cos * 100 ) ),
				round( $cos, 2 ),
			);
		}
		if ( $copy >= 0.15 ) {
			$reasons[] = array(
				'wording',
				/* translators: %d: percentage. */
				sprintf( __( '%d%% of the shorter article\'s wording also appears in the other one.', 'lekhana-blogger-pro' ), (int) round( $copy * 100 ) ),
				round( $copy, 2 ),
			);
		}

		// Search Console: same searches.
		$qa = get_post_meta( $a, '_lkbp_gsc_queries', true );
		$qb = get_post_meta( $b, '_lkbp_gsc_queries', true );
		if ( is_array( $qa ) && is_array( $qb ) && $qa && $qb ) {
			$shared = array_intersect_key( $qa, $qb );
			$gsc    = count( $shared ) / max( 1, min( count( $qa ), count( $qb ) ) );
			$signals['gsc'] = array( 0.1, $gsc );
			if ( $shared ) {
				uksort(
					$shared,
					static function ( $x, $y ) use ( $qa, $qb ) {
						return ( $qb[ $y ]['impressions'] + $qa[ $y ]['impressions'] ) <=> ( $qb[ $x ]['impressions'] + $qa[ $x ]['impressions'] );
					}
				);
				$examples  = array_map(
					static function ( $q ) {
						return '“' . $q . '”';
					},
					array_slice( array_keys( $shared ), 0, 3 )
				);
				$reasons[] = array(
					'gsc',
					/* translators: 1: number of searches, 2: examples. */
					sprintf( _n( 'Google shows both for %1$d of the same searches, for example %2$s.', 'Google shows both for %1$d of the same searches, for example %2$s.', count( $shared ), 'lekhana-blogger-pro' ), count( $shared ), implode( ', ', $examples ) ),
					round( $gsc, 2 ),
				);
			}
		}

		$sum  = 0.0;
		$wsum = 0.0;
		foreach ( $signals as $s ) {
			$sum  += $s[0] * $s[1];
			$wsum += $s[0];
		}
		$score = $wsum > 0 ? (int) round( 100 * $sum / $wsum ) : 0;
		// A near copy is a strong signal on its own.
		if ( $copy >= 0.5 ) {
			$score = max( $score, (int) round( 60 + 40 * $copy ) );
		}
		$kind = 'related';
		if ( $copy >= 0.4 || ( $title >= 0.6 && $cos >= 0.5 ) ) {
			$kind = 'duplicate';
		} elseif ( $title >= 0.4 || ( isset( $signals['keyword'] ) && $signals['keyword'][1] >= 0.8 ) || ( isset( $signals['gsc'] ) && $signals['gsc'][1] >= 0.3 ) ) {
			$kind = 'intent';
		}
		return array(
			'score'   => min( 100, $score ),
			'reasons' => $reasons,
			'kind'    => $kind,
		);
	}

	/* ------------------------------------------------------------------
	 * Scan (batched).
	 * ------------------------------------------------------------------ */

	/**
	 * One step of the scan.
	 *
	 * @param bool $restart Start over.
	 * @return array done, percent, message.
	 */
	public static function step( $restart = false ) {
		if ( ! LKBP_Topics::table_ready( 'cannibal' ) ) {
			return new WP_Error( 'lkbp_tables', __( 'Blogger Pro is still setting up its database tables. Try again in a moment.', 'lekhana-blogger-pro' ) );
		}
		$job = get_option( self::JOB );
		if ( $restart || ! is_array( $job ) || empty( $job['phase'] ) ) {
			$ids = LKBP_Topics::post_ids();
			$job = array(
				'phase' => 'index',
				'ids'   => $ids,
				'pos'   => 0,
				'pairs' => array(),
				'found' => array(),
			);
		}
		if ( 'index' === $job['phase'] ) {
			$slice = array_slice( $job['ids'], $job['pos'], 40 );
			if ( $slice ) {
				_prime_post_caches( $slice, true, true );
			}
			foreach ( $slice as $id ) {
				LKBP_Topics::index_of( $id );
			}
			$job['pos'] += count( $slice );
			if ( $job['pos'] >= count( $job['ids'] ) ) {
				$job['phase'] = 'candidates';
			}
			update_option( self::JOB, $job, false );
			return array(
				'done'    => false,
				'percent' => (int) floor( 30 * $job['pos'] / max( 1, count( $job['ids'] ) ) ),
				'message' => __( 'Reading articles…', 'lekhana-blogger-pro' ),
			);
		}
		if ( 'candidates' === $job['phase'] ) {
			$job['pairs'] = self::candidates( $job['ids'] );
			$job['phase'] = 'score';
			$job['pos']   = 0;
			update_option( self::JOB, $job, false );
			return array(
				'done'    => false,
				'percent' => 35,
				/* translators: %d: number of pairs. */
				'message' => sprintf( _n( 'Comparing %d pair of similar articles…', 'Comparing %d pairs of similar articles…', count( $job['pairs'] ), 'lekhana-blogger-pro' ), count( $job['pairs'] ) ),
			);
		}
		// Score.
		$slice = array_slice( $job['pairs'], $job['pos'], 30 );
		foreach ( $slice as $pair ) {
			list( $a, $b, $cos ) = $pair;
			$res = self::score_pair( $a, $b, $cos );
			if ( self::worth_review( $res ) ) {
				self::save_pair( $a, $b, $res );
				$job['found'][] = $a . '-' . $b;
			}
		}
		$job['pos'] += count( $slice );
		$total       = count( $job['pairs'] );
		if ( $job['pos'] >= $total ) {
			self::prune( $job['found'] );
			delete_option( self::JOB );
			update_option( 'lkbp_cannibal_last', time(), false );
			$open = self::count_open();
			return array(
				'done'    => true,
				'percent' => 100,
				/* translators: %d: number of pairs. */
				'message' => sprintf( _n( '%d pair to review.', '%d pairs to review.', $open, 'lekhana-blogger-pro' ), $open ),
			);
		}
		update_option( self::JOB, $job, false );
		return array(
			'done'    => false,
			'percent' => 35 + (int) floor( 65 * $job['pos'] / max( 1, $total ) ),
			/* translators: 1: pairs compared, 2: all pairs. */
			'message' => sprintf( __( 'Comparing pairs: %1$d of %2$d', 'lekhana-blogger-pro' ), $job['pos'], $total ),
		);
	}

	/**
	 * Pairs worth a closer look: similar topic, similar title or the same focus keyword.
	 *
	 * @param int[] $ids Posts.
	 * @return array List of [a, b, cosine] with a < b.
	 */
	public static function candidates( $ids ) {
		$data  = LKBP_Topics::vectors( $ids );
		$sims  = LKBP_Topics::pair_similarities( $data['vecs'], count( $data['vecs'] ) );
		$pairs = array();
		foreach ( $sims as $a => $others ) {
			foreach ( $others as $b => $s ) {
				if ( $a < $b && $s >= 0.25 ) {
					$pairs[ $a . '-' . $b ] = array( $a, $b, $s );
				}
			}
		}
		// Similar titles.
		$titles = array();
		foreach ( $data['index'] as $id => $idx ) {
			$titles[ $id ] = array_unique( (array) $idx['t'] );
		}
		$post_by_word = array();
		foreach ( $titles as $id => $words ) {
			foreach ( $words as $w ) {
				$post_by_word[ $w ][] = $id;
			}
		}
		$limit = max( 30, (int) ( count( $titles ) * 0.3 ) );
		foreach ( $post_by_word as $list ) {
			if ( count( $list ) < 2 || count( $list ) > $limit ) {
				continue;
			}
			foreach ( $list as $a ) {
				foreach ( $list as $b ) {
					if ( $a < $b && ! isset( $pairs[ $a . '-' . $b ] ) && LKBP_Topics::jaccard( $titles[ $a ], $titles[ $b ] ) >= 0.5 ) {
						$s                      = isset( $sims[ $a ][ $b ] ) ? $sims[ $a ][ $b ] : 0.0;
						$pairs[ $a . '-' . $b ] = array( $a, $b, $s );
					}
				}
			}
		}
		// Same focus keyword.
		$by_kw = array();
		foreach ( $ids as $id ) {
			$kw = self::focus_keyword( $id );
			if ( '' !== $kw ) {
				$by_kw[ $kw ][] = $id;
			}
		}
		foreach ( $by_kw as $list ) {
			sort( $list );
			$n = count( $list );
			for ( $i = 0; $i < $n; $i++ ) {
				for ( $j = $i + 1; $j < $n; $j++ ) {
					$a = $list[ $i ];
					$b = $list[ $j ];
					if ( ! isset( $pairs[ $a . '-' . $b ] ) ) {
						$pairs[ $a . '-' . $b ] = array( $a, $b, isset( $sims[ $a ][ $b ] ) ? $sims[ $a ][ $b ] : 0.0 );
					}
				}
			}
		}
		/**
		 * Most pairs compared in one scan.
		 *
		 * @param int $max Pairs.
		 */
		$max = (int) apply_filters( 'lkbp_cannibal_max_pairs', 2000 );
		uasort(
			$pairs,
			static function ( $x, $y ) {
				return $y[2] <=> $x[2];
			}
		);
		return array_values( array_slice( $pairs, 0, $max ) );
	}

	/**
	 * Is a scored pair worth the owner's time? Articles that merely share a subject are normal;
	 * only real duplicates, same-search competitors and strong overlaps are listed.
	 *
	 * @param array $res From score_pair().
	 * @return bool
	 */
	public static function worth_review( $res ) {
		$min = (int) apply_filters( 'lkbp_cannibal_min_score', self::MIN_SCORE );
		if ( 'related' === $res['kind'] ) {
			return $res['score'] >= $min + 20;
		}
		return $res['score'] >= $min + 10;
	}

	/**
	 * Insert or update a pair (keeps the owner's decision and notes).
	 *
	 * @param int   $a   Post A (smaller ID).
	 * @param int   $b   Post B.
	 * @param array $res From score_pair().
	 */
	public static function save_pair( $a, $b, $res ) {
		global $wpdb;
		$table = LKBP_Topics::table( 'cannibal' );
		$row   = $wpdb->get_row( $wpdb->prepare( 'SELECT id, reasons FROM %i WHERE post_a = %d AND post_b = %d', $table, $a, $b ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$old   = $row ? json_decode( (string) $row->reasons, true ) : array();
		$data  = array(
			'items' => $res['reasons'],
			'kind'  => $res['kind'],
			'note'  => is_array( $old ) && isset( $old['note'] ) ? $old['note'] : '',
		);
		if ( $row ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
				$table,
				array(
					'score'   => $res['score'],
					'reasons' => wp_json_encode( $data ),
					'updated' => current_time( 'mysql', true ),
				),
				array( 'id' => $row->id )
			);
		} else {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$table,
				array(
					'post_a'  => $a,
					'post_b'  => $b,
					'score'   => $res['score'],
					'reasons' => wp_json_encode( $data ),
					'status'  => 'open',
					'updated' => current_time( 'mysql', true ),
				)
			);
		}
	}

	/**
	 * Remove open pairs that were not found again.
	 *
	 * @param string[] $found "a-b" keys.
	 */
	private static function prune( $found ) {
		global $wpdb;
		$table = LKBP_Topics::table( 'cannibal' );
		$found = array_flip( $found );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT id, post_a, post_b FROM %i WHERE status = %s', $table, 'open' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		foreach ( $rows as $r ) {
			if ( ! isset( $found[ $r->post_a . '-' . $r->post_b ] ) ) {
				$wpdb->delete( $table, array( 'id' => $r->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			}
		}
	}

	/**
	 * Open pairs.
	 *
	 * @return int
	 */
	public static function count_open() {
		if ( ! LKBP_Topics::table_ready( 'cannibal' ) ) {
			return 0;
		}
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', LKBP_Topics::table( 'cannibal' ), 'open' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
	}

	/**
	 * After topics were refreshed in the background, rescan pairs too (time-boxed).
	 */
	public static function after_topics() {
		if ( wp_doing_cron() ) {
			self::cron();
		}
	}

	/**
	 * Daily scan in the background.
	 */
	public static function cron() {
		static $ran = false;
		if ( $ran || ! LKBP_Topics::table_ready( 'cannibal' ) ) {
			return;
		}
		$ran   = true;
		$until = time() + 20;
		$r     = self::step( false );
		while ( is_array( $r ) && ! $r['done'] && time() < $until ) {
			$r = self::step( false );
		}
	}

	/**
	 * A post was deleted.
	 *
	 * @param int $post_id Post.
	 */
	public static function forget_post( $post_id ) {
		if ( LKBP_Topics::table_ready( 'cannibal' ) ) {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE post_a = %d OR post_b = %d', LKBP_Topics::table( 'cannibal' ), $post_id, $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		}
	}

	/* ------------------------------------------------------------------
	 * Reading pairs.
	 * ------------------------------------------------------------------ */

	/**
	 * One pair row.
	 *
	 * @param int $id Pair ID.
	 * @return object|null
	 */
	public static function pair( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', LKBP_Topics::table( 'cannibal' ), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
	}

	/**
	 * Clicks of a post in the last 28 days of data (from Search Console sync or import).
	 *
	 * @param int $post_id Post.
	 * @return int|null Null when no data at all.
	 */
	public static function clicks( $post_id ) {
		if ( ! LKBP_Topics::table_ready( 'gsc' ) ) {
			return null;
		}
		global $wpdb;
		$table = LKBP_Topics::table( 'gsc' );
		$last  = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(day) FROM %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		if ( ! $last ) {
			return null;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(clicks) FROM %i WHERE post_id = %d AND day > DATE_SUB(%s, INTERVAL 28 DAY)', $table, $post_id, $last ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
	}

	/**
	 * Facts about one article of a pair.
	 *
	 * @param int $id Post.
	 * @return array
	 */
	private static function side( $id ) {
		$p = get_post( $id );
		return array(
			'id'       => $id,
			'title'    => $p ? get_the_title( $p ) : __( '(deleted)', 'lekhana-blogger-pro' ),
			'status'   => $p ? $p->post_status : '',
			'date'     => $p ? get_the_date( '', $p ) : '',
			'words'    => $p ? LKBP_Monitor::words( $p ) : 0,
			'clicks'   => self::clicks( $id ),
			'url'      => $p ? get_permalink( $p ) : '',
			'edit'     => $p ? get_edit_post_link( $id, 'raw' ) : '',
			'keyword'  => self::focus_keyword( $id ),
			'fresh'    => $p ? (int) get_post_meta( $id, '_lekhana_fresh', true ) : 0,
			'modified' => $p ? get_the_modified_date( '', $p ) : '',
		);
	}

	/**
	 * Which article to keep as the main one, and why.
	 *
	 * @param array $a Side A.
	 * @param array $b Side B.
	 * @return array main (id), why.
	 */
	public static function suggest_main( $a, $b ) {
		if ( null !== $a['clicks'] && null !== $b['clicks'] && $a['clicks'] !== $b['clicks'] && max( $a['clicks'], $b['clicks'] ) >= 5 ) {
			$main = $a['clicks'] > $b['clicks'] ? $a : $b;
			return array(
				'main' => $main['id'],
				/* translators: %d: clicks. */
				'why'  => sprintf( __( 'it gets more clicks from Google (%d in the last 28 days)', 'lekhana-blogger-pro' ), $main['clicks'] ),
			);
		}
		if ( abs( $a['words'] - $b['words'] ) > 0.2 * max( $a['words'], $b['words'] ) ) {
			$main = $a['words'] > $b['words'] ? $a : $b;
			return array(
				'main' => $main['id'],
				/* translators: %d: words. */
				'why'  => sprintf( __( 'it is the more complete article (%d words)', 'lekhana-blogger-pro' ), $main['words'] ),
			);
		}
		$pa   = get_post( $a['id'] );
		$pb   = get_post( $b['id'] );
		$main = $pa && $pb && strtotime( $pa->post_date_gmt ) <= strtotime( $pb->post_date_gmt ) ? $a : $b;
		return array(
			'main' => $main['id'],
			'why'  => __( 'it was published first, so it has had more time to collect links', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Recommendation wording.
	 *
	 * @param string $kind  duplicate, intent or related.
	 * @param int    $score Score.
	 * @return array level, text.
	 */
	public static function advice( $kind, $score ) {
		$level = $score >= 70 ? __( 'Strong overlap', 'lekhana-blogger-pro' ) : ( $score >= 50 ? __( 'Likely overlap', 'lekhana-blogger-pro' ) : __( 'Some overlap', 'lekhana-blogger-pro' ) );
		if ( 'duplicate' === $kind ) {
			$text = __( 'These two look like versions of the same article. Search engines usually show only one of them, so they may take turns ranking and both do worse. Consider merging them into one stronger article, or redirecting the weaker one to the main one.', 'lekhana-blogger-pro' );
		} elseif ( 'intent' === $kind ) {
			$text = __( 'Both seem to answer the same search. If they really serve the same reader, consider merging them. If they serve different readers (for example beginners and experts), give one a clearly different angle and title, and link them to each other.', 'lekhana-blogger-pro' );
		} else {
			$text = __( 'They cover related ground but are not copies. Usually both can stay: link them to each other so readers and search engines see which article covers what.', 'lekhana-blogger-pro' );
		}
		return array(
			'level' => $level,
			'text'  => $text,
		);
	}

	/**
	 * Pair as shown on the screen.
	 *
	 * @param object $row Row.
	 * @return array
	 */
	public static function view( $row ) {
		$data = json_decode( (string) $row->reasons, true );
		$data = is_array( $data ) ? $data : array();
		$a    = self::side( (int) $row->post_a );
		$b    = self::side( (int) $row->post_b );
		$kind = isset( $data['kind'] ) ? $data['kind'] : 'related';
		return array(
			'id'      => (int) $row->id,
			'score'   => (int) round( $row->score ),
			'status'  => $row->status,
			'label'   => isset( self::statuses()[ $row->status ] ) ? self::statuses()[ $row->status ] : $row->status,
			'a'       => $a,
			'b'       => $b,
			'reasons' => isset( $data['items'] ) ? array_map(
				static function ( $r ) {
					return $r[1];
				},
				(array) $data['items']
			) : array(),
			'kind'    => $kind,
			'advice'  => self::advice( $kind, (int) $row->score ),
			'main'    => self::suggest_main( $a, $b ),
			'note'    => isset( $data['note'] ) ? $data['note'] : '',
			'updated' => $row->updated,
		);
	}

	/* ------------------------------------------------------------------
	 * Actions.
	 * ------------------------------------------------------------------ */

	/**
	 * Set a pair's status (and optionally a note).
	 *
	 * @param int    $id     Pair.
	 * @param string $status Status.
	 * @param string $note   Note (null = keep).
	 */
	public static function set_status( $id, $status, $note = null ) {
		global $wpdb;
		$row  = self::pair( $id );
		$data = $row ? json_decode( (string) $row->reasons, true ) : array();
		$data = is_array( $data ) ? $data : array();
		if ( null !== $note ) {
			$data['note'] = $note;
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			LKBP_Topics::table( 'cannibal' ),
			array(
				'status'  => $status,
				'reasons' => wp_json_encode( $data ),
				'updated' => current_time( 'mysql', true ),
			),
			array( 'id' => $id )
		);
	}

	/**
	 * Path of a URL relative to the site root (lower case, no trailing slash).
	 *
	 * @param string $url URL or path.
	 * @return string
	 */
	public static function path_key( $url ) {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$path = '/' . ltrim( rawurldecode( $path ), '/' );
		$path = untrailingslashit( function_exists( 'mb_strtolower' ) ? mb_strtolower( $path, 'UTF-8' ) : strtolower( $path ) );
		return '' === $path ? '/' : $path;
	}

	/**
	 * Saved redirects.
	 *
	 * @return array path => [to, post, from_post, code, created, hits]
	 */
	public static function redirects() {
		$r = get_option( self::REDIRECTS, array() );
		return is_array( $r ) ? $r : array();
	}

	/**
	 * Add a 301 redirect from one article's address to another article.
	 *
	 * @param int $from Post whose address redirects.
	 * @param int $to   Target post.
	 * @return array|WP_Error where (redirection|lekhana), path.
	 */
	public static function add_redirect( $from, $to ) {
		$from_url = get_permalink( $from );
		if ( ! $from_url || ! get_permalink( $to ) ) {
			return new WP_Error( 'lkbp_redirect', __( 'Both articles must exist.', 'lekhana-blogger-pro' ) );
		}
		// Use the address the article has when published, even if it is a draft now.
		$p = get_post( $from );
		if ( $p && 'publish' !== $p->post_status && $p->post_name ) {
			$clone              = clone $p;
			$clone->post_status = 'publish';
			$from_url           = get_permalink( $clone );
		}
		$path = self::path_key( $from_url );
		if ( self::path_key( get_permalink( $to ) ) === $path ) {
			return new WP_Error( 'lkbp_redirect', __( 'Both addresses are the same.', 'lekhana-blogger-pro' ) );
		}
		if ( class_exists( 'Red_Item' ) && method_exists( 'Red_Item', 'create' ) ) {
			try {
				$item = Red_Item::create(
					array(
						'url'         => wp_parse_url( $from_url, PHP_URL_PATH ),
						'action_data' => array( 'url' => get_permalink( $to ) ),
						'action_type' => 'url',
						'action_code' => 301,
						'match_type'  => 'url',
						'group_id'    => (int) apply_filters( 'lkbp_redirection_group', 1 ),
					)
				);
				if ( ! is_wp_error( $item ) ) {
					return array(
						'where' => 'redirection',
						'path'  => $path,
					);
				}
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Falls back to Lekhana's own redirects below.
			}
		}
		$all          = self::redirects();
		$all[ $path ] = array(
			'to'        => get_permalink( $to ),
			'post'      => (int) $to,
			'from_post' => (int) $from,
			'code'      => 301,
			'created'   => time(),
			'hits'      => 0,
		);
		update_option( self::REDIRECTS, $all, true );
		return array(
			'where' => 'lekhana',
			'path'  => $path,
		);
	}

	/**
	 * Serve saved redirects.
	 */
	public static function redirect() {
		$all = self::redirects();
		if ( ! $all || is_admin() || ! isset( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$uri  = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = self::path_key( $uri );
		$base = self::path_key( $home );
		if ( '/' !== $base && 0 !== strpos( $path, $base ) ) {
			return;
		}
		if ( ! isset( $all[ $path ] ) ) {
			return;
		}
		$r  = $all[ $path ];
		$to = ! empty( $r['post'] ) && 'publish' === get_post_status( $r['post'] ) ? get_permalink( $r['post'] ) : $r['to'];
		if ( ! $to || self::path_key( $to ) === $path ) {
			return;
		}
		$all[ $path ]['hits'] = (int) $r['hits'] + 1;
		update_option( self::REDIRECTS, $all, true );
		wp_safe_redirect( $to, 301, 'Lekhana Blogger Pro' );
		exit;
	}

	/**
	 * Create a merged draft of two articles.
	 *
	 * @param object $row  Pair.
	 * @param int    $main Article to keep as the base.
	 * @return int|WP_Error Draft ID.
	 */
	public static function merge( $row, $main ) {
		$other = (int) $row->post_a === $main ? (int) $row->post_b : (int) $row->post_a;
		$pm    = get_post( $main );
		$po    = get_post( $other );
		if ( ! $pm || ! $po ) {
			return new WP_Error( 'lkbp_merge', __( 'Both articles must exist.', 'lekhana-blogger-pro' ) );
		}
		$have = array();
		foreach ( LKBP_Topics::headings( $pm->post_content ) as $h ) {
			$have[] = LKBP_Topics::tokens( $h );
		}
		// Sections of the other article whose heading is not in the main one.
		$split = has_blocks( $po->post_content ) ? '/(?=<!-- wp:heading(?:(?!-->).)*-->\s*<h2)/s' : '/(?=<h2[\s>])/i';
		$parts = preg_split( $split, (string) $po->post_content );
		$add   = '';
		$taken = array();
		foreach ( $parts as $i => $part ) {
			if ( 0 === $i || ! preg_match( '/<h2[^>]*>(.*?)<\/h2>/is', $part, $m ) ) {
				continue;
			}
			$tokens = LKBP_Topics::tokens( wp_strip_all_tags( $m[1] ) );
			$dupe   = false;
			foreach ( $have as $h ) {
				if ( LKBP_Topics::jaccard( $h, $tokens ) >= 0.6 ) {
					$dupe = true;
					break;
				}
			}
			if ( ! $dupe ) {
				$add    .= "\n\n" . trim( $part );
				$taken[] = wp_strip_all_tags( $m[1] );
			}
		}
		$draft = wp_insert_post(
			array(
				'post_type'     => $pm->post_type,
				'post_status'   => 'draft',
				'post_title'    => $pm->post_title,
				'post_content'  => wp_slash( rtrim( (string) $pm->post_content ) . $add ),
				'post_excerpt'  => wp_slash( $pm->post_excerpt ),
				'post_author'   => $pm->post_author,
				'post_category' => array_unique( array_merge( wp_get_post_categories( $main ), wp_get_post_categories( $other ) ) ),
				'tags_input'    => array_unique( array_merge( wp_get_post_tags( $main, array( 'fields' => 'names' ) ), wp_get_post_tags( $other, array( 'fields' => 'names' ) ) ) ),
			),
			true
		);
		if ( is_wp_error( $draft ) ) {
			return $draft;
		}
		$thumb = get_post_thumbnail_id( $main ) ? get_post_thumbnail_id( $main ) : get_post_thumbnail_id( $other );
		if ( $thumb ) {
			set_post_thumbnail( $draft, $thumb );
		}
		foreach ( array( '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw', '_yoast_wpseo_title', 'rank_math_description', 'rank_math_focus_keyword', 'rank_math_title', '_seopress_titles_desc', '_lkbp_metadesc', '_lekhana_layout' ) as $key ) {
			$v = get_post_meta( $main, $key, true );
			if ( '' !== $v && false !== $v ) {
				update_post_meta( $draft, $key, $v );
			}
		}
		update_post_meta(
			$draft,
			'_lkbp_merge',
			array(
				'main'     => $main,
				'other'    => $other,
				'pair'     => (int) $row->id,
				'sections' => $taken,
				'user'     => get_current_user_id(),
			)
		);
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $draft, 'merge_draft', array( 'main' => $main, 'other' => $other ) );
		}
		return $draft;
	}

	/**
	 * When a merged draft is published: it takes over the main article's address, both old articles move to
	 * drafts and the other article's address redirects to it.
	 *
	 * @param string  $new  New status.
	 * @param string  $old  Old status.
	 * @param WP_Post $post Post.
	 */
	public static function on_publish( $new, $old, $post ) {
		if ( self::$merging || 'publish' !== $new || 'publish' === $old ) {
			return;
		}
		$merge = get_post_meta( $post->ID, '_lkbp_merge', true );
		if ( ! is_array( $merge ) || empty( $merge['main'] ) || ! empty( $merge['done'] ) ) {
			return;
		}
		self::$merging = true;
		$main          = get_post( (int) $merge['main'] );
		$other         = get_post( (int) $merge['other'] );
		if ( $main && 'publish' === $main->post_status ) {
			$slug = $main->post_name;
			wp_update_post(
				array(
					'ID'          => $main->ID,
					'post_status' => 'draft',
					'post_name'   => $slug . '-before-merge',
				)
			);
			wp_update_post(
				array(
					'ID'        => $post->ID,
					'post_name' => $slug,
				)
			);
		}
		// Redirect after the slug swap, so the stored address is the final one.
		if ( $other ) {
			self::add_redirect( $other->ID, $post->ID );
			if ( 'publish' === $other->post_status ) {
				wp_update_post(
					array(
						'ID'          => $other->ID,
						'post_status' => 'draft',
					)
				);
			}
		}
		$merge['done'] = time();
		update_post_meta( $post->ID, '_lkbp_merge', $merge );
		if ( ! empty( $merge['pair'] ) && LKBP_Topics::table_ready( 'cannibal' ) ) {
			self::set_status( (int) $merge['pair'], 'merged' );
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $post->ID, 'merge_published', array( 'main' => $merge['main'], 'other' => $merge['other'] ) );
		}
		self::$merging = false;
	}

	/**
	 * Explain what publishing a merged draft does.
	 *
	 * @param int $post_id Draft.
	 * @return string
	 */
	private static function merge_text( $post_id ) {
		$m = get_post_meta( $post_id, '_lkbp_merge', true );
		if ( ! is_array( $m ) || ! empty( $m['done'] ) ) {
			return '';
		}
		return sprintf(
			/* translators: 1: main article title, 2: other article title. */
			__( 'Merged draft. When you publish it, it takes over the address of “%1$s”, “%2$s” redirects here (301), and both old articles move to drafts. Check the added sections before publishing.', 'lekhana-blogger-pro' ),
			get_the_title( (int) $m['main'] ),
			get_the_title( (int) $m['other'] )
		);
	}

	/**
	 * Notice in the classic editor.
	 */
	public static function merge_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base || $screen->is_block_editor() ) {
			return;
		}
		$text = self::merge_text( get_the_ID() );
		if ( '' !== $text ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $text ) . '</p></div>';
		}
	}

	/**
	 * Notice in the block editor.
	 */
	public static function editor_notice() {
		$post = get_post();
		if ( ! $post ) {
			return;
		}
		$text = self::merge_text( $post->ID );
		if ( '' === $text ) {
			return;
		}
		wp_register_script( 'lkbp-intel-merge', false, array( 'wp-data', 'wp-notices', 'wp-dom-ready' ), LKBP_VERSION, true );
		wp_enqueue_script( 'lkbp-intel-merge' );
		wp_add_inline_script( 'lkbp-intel-merge', 'wp.domReady(function(){wp.data.dispatch("core/notices").createNotice("warning",' . wp_json_encode( $text ) . ',{isDismissible:true});});' );
	}

	/**
	 * Ideas for a different angle (AI when ready, otherwise general ideas).
	 *
	 * @param object $row  Pair.
	 * @param int    $post Article to change.
	 * @return array List of [title, angle].
	 */
	public static function angles( $row, $post ) {
		$other = (int) $row->post_a === $post ? (int) $row->post_b : (int) $row->post_a;
		if ( class_exists( 'LKBP_AI' ) && LKBP_AI::ready() ) {
			$material = 'Article to change: ' . get_the_title( $post ) . "\n" . wp_trim_words( LKBP_Topics::plain( get_post_field( 'post_content', $post ) ), 250 ) . "\n\nCompeting article (stays as it is): " . get_the_title( $other ) . "\n" . wp_trim_words( LKBP_Topics::plain( get_post_field( 'post_content', $other ) ), 150 );
			$ai       = LKBP_AI::json(
				'Two blog articles on the same site compete for the same searches. Suggest 3 different angles for the FIRST article so it serves a different reader or search intent than the second one (for example a different audience, level, format or use case). Write in the same language as the articles. For each, give a new title and one sentence describing the angle.',
				$material,
				array(
					'type'                 => 'object',
					'properties'           => array(
						'angles' => array(
							'type'  => 'array',
							'items' => array(
								'type'                 => 'object',
								'properties'           => array(
									'title' => array( 'type' => 'string' ),
									'angle' => array( 'type' => 'string' ),
								),
								'required'             => array( 'title', 'angle' ),
								'additionalProperties' => false,
							),
						),
					),
					'required'             => array( 'angles' ),
					'additionalProperties' => false,
				)
			);
			if ( ! is_wp_error( $ai ) ) {
				return array_map(
					static function ( $a ) {
						return array(
							'title' => sanitize_text_field( $a['title'] ),
							'angle' => sanitize_text_field( $a['angle'] ),
						);
					},
					(array) $ai['angles']
				);
			}
		}
		$t = get_the_title( $post );
		return array(
			array(
				/* translators: %s: title. */
				'title' => sprintf( __( '%s – for beginners', 'lekhana-blogger-pro' ), $t ),
				'angle' => __( 'Make one article the simple starting point and the other the detailed reference.', 'lekhana-blogger-pro' ),
			),
			array(
				/* translators: %s: title. */
				'title' => sprintf( __( '%s: common mistakes and how to fix them', 'lekhana-blogger-pro' ), $t ),
				'angle' => __( 'Turn one into a troubleshooting article that answers "why doesn\'t it work?".', 'lekhana-blogger-pro' ),
			),
			array(
				/* translators: %s: title. */
				'title' => sprintf( __( '%s: a real example, step by step', 'lekhana-blogger-pro' ), $t ),
				'angle' => __( 'Make one a hands-on case study or checklist instead of a general guide.', 'lekhana-blogger-pro' ),
			),
		);
	}

	/* ------------------------------------------------------------------
	 * Admin.
	 * ------------------------------------------------------------------ */

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-overlaps', __( 'Overlapping articles', 'lekhana-blogger-pro' ), __( 'Overlaps', 'lekhana-blogger-pro' ), '', array( __CLASS__, 'render' ), 44 );
	}

	/**
	 * Assets.
	 */
	public static function admin_assets() {
		if ( class_exists( 'Lekhana_Admin' ) && Lekhana_Admin::is_screen( array( 'lekhana-overlaps' ) ) ) {
			LKBP_Topics::enqueue( array( 'statuses' => self::statuses() ) );
		}
	}

	/**
	 * Print the screen.
	 */
	public static function render() {
		$ready  = LKBP_Topics::table_ready( 'cannibal' );
		$last   = (int) get_option( 'lkbp_cannibal_last' );
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'open'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Filter only.
		$counts = array();
		if ( $ready ) {
			global $wpdb;
			foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS n FROM %i GROUP BY status', LKBP_Topics::table( 'cannibal' ) ) ) as $r ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
				$counts[ $r->status ] = (int) $r->n;
			}
		}
		$tabs = array(
			'open'      => __( 'To review', 'lekhana-blogger-pro' ),
			'decided'   => __( 'Decided', 'lekhana-blogger-pro' ),
			'redirects' => __( 'Redirects', 'lekhana-blogger-pro' ),
		);
		?>
		<div class="wrap lekhana-wrap lkbp-intel" data-lkbp-screen="overlaps" data-status="<?php echo esc_attr( $status ); ?>">
			<?php
			Lekhana_Admin::header(
				__( 'Overlapping articles', 'lekhana-blogger-pro' ),
				__( 'Articles that may compete with each other for the same readers and searches. These are suggestions – you know your readers best.', 'lekhana-blogger-pro' ),
				'<button type="button" class="button button-primary" data-lkbp-run="cannibal/step">' . esc_html__( 'Look for overlaps now', 'lekhana-blogger-pro' ) . '</button>'
			);
			?>
			<?php if ( ! $ready ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Blogger Pro is still setting up its database tables. Reload this screen in a moment.', 'lekhana-blogger-pro' ); ?></p></div>
			<?php endif; ?>
			<div class="lkbp-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><p class="lkbp-progress__text lekhana-muted"></p></div>
			<div class="lekhana-card lkbp-explain">
				<p><?php esc_html_e( 'We compare titles, focus keywords, section headings, the wording itself and – when Search Console is connected – the searches each article appears for. A high score means "worth a look", not "something is wrong": two articles on one subject are fine when they serve different readers.', 'lekhana-blogger-pro' ); ?></p>
				<p class="lekhana-muted">
					<?php
					echo $last
						/* translators: %s: time ago. */
						? esc_html( sprintf( __( 'Last checked %s ago. Checked again every day.', 'lekhana-blogger-pro' ), human_time_diff( $last ) ) )
						: esc_html__( 'Not checked yet. Click "Look for overlaps now".', 'lekhana-blogger-pro' );
					?>
				</p>
			</div>
			<nav class="lekhana-tabs">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<?php
					$n = 'open' === $k ? ( isset( $counts['open'] ) ? $counts['open'] : 0 ) : ( 'decided' === $k ? array_sum( $counts ) - ( isset( $counts['open'] ) ? $counts['open'] : 0 ) : count( self::redirects() ) );
					?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-overlaps&status=' . $k ) ); ?>" class="<?php echo $status === $k ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?> <span class="lekhana-badge"><?php echo esc_html( number_format_i18n( $n ) ); ?></span></a>
				<?php endforeach; ?>
			</nav>
			<?php if ( 'redirects' === $status ) : ?>
				<?php self::render_redirects(); ?>
			<?php else : ?>
				<div id="lkbp-pairs"><p class="lekhana-empty"><span class="lekhana-spinner"></span></p></div>
			<?php endif; ?>
			<?php LKBP_Topics::modal(); ?>
		</div>
		<?php
	}

	/**
	 * Redirect list.
	 */
	private static function render_redirects() {
		$all = self::redirects();
		?>
		<div class="lekhana-card lekhana-card--flush">
			<?php if ( class_exists( 'Red_Item' ) ) : ?>
				<p class="lekhana-help" style="padding:12px 16px 0"><?php esc_html_e( 'The Redirection plugin is active: new redirects are added there. Older ones made by Lekhana are listed here.', 'lekhana-blogger-pro' ); ?></p>
			<?php endif; ?>
			<?php if ( ! $all ) : ?>
				<p class="lekhana-empty"><?php esc_html_e( 'No redirects yet. Redirects you create when merging or redirecting articles appear here.', 'lekhana-blogger-pro' ); ?></p>
			<?php else : ?>
				<table class="lekhana-table">
					<thead><tr><th><?php esc_html_e( 'Old address', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Goes to', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Visits redirected', 'lekhana-blogger-pro' ); ?></th><th><?php esc_html_e( 'Created', 'lekhana-blogger-pro' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $all as $path => $r ) : ?>
						<tr>
							<td><code><?php echo esc_html( $path ); ?></code></td>
							<td><a href="<?php echo esc_url( ! empty( $r['post'] ) && get_permalink( $r['post'] ) ? get_permalink( $r['post'] ) : $r['to'] ); ?>"><?php echo esc_html( ! empty( $r['post'] ) ? get_the_title( $r['post'] ) : $r['to'] ); ?></a></td>
							<td><?php echo esc_html( number_format_i18n( (int) $r['hits'] ) ); ?></td>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $r['created'] ) ); ?></td>
							<td><button type="button" class="button-link-delete" data-lkbp-del-redirect="<?php echo esc_attr( $path ); ?>"><?php esc_html_e( 'Remove', 'lekhana-blogger-pro' ); ?></button></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		$ns  = 'lkbp/v1';
		$can = array( 'LKBP_Topics', 'can' );
		register_rest_route(
			$ns,
			'/cannibal/step',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => static function ( WP_REST_Request $r ) {
					return self::step( (bool) $r->get_param( 'restart' ) );
				},
			)
		);
		register_rest_route(
			$ns,
			'/cannibal/list',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => static function ( WP_REST_Request $r ) {
					if ( ! LKBP_Topics::table_ready( 'cannibal' ) ) {
						return array( 'rows' => array() );
					}
					global $wpdb;
					$table = LKBP_Topics::table( 'cannibal' );
					$rows  = 'decided' === $r->get_param( 'status' )
						? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE status <> %s ORDER BY updated DESC LIMIT 200', $table, 'open' ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
						: $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE status = %s ORDER BY score DESC LIMIT 200', $table, 'open' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
					return array( 'rows' => array_map( array( __CLASS__, 'view' ), $rows ) );
				},
			)
		);
		register_rest_route(
			$ns,
			'/cannibal/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => array( __CLASS__, 'rest_action' ),
			)
		);
		register_rest_route(
			$ns,
			'/cannibal/redirect',
			array(
				'methods'             => 'DELETE',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' ) || current_user_can( LKBP_Topics::cap() );
				},
				'callback'            => static function ( WP_REST_Request $r ) {
					$all  = self::redirects();
					$path = (string) $r->get_param( 'path' );
					unset( $all[ $path ] );
					update_option( self::REDIRECTS, $all, true );
					return array( 'ok' => true );
				},
			)
		);
	}

	/**
	 * Actions on a pair.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_action( WP_REST_Request $r ) {
		$row = self::pair( (int) $r['id'] );
		if ( ! $row ) {
			return new WP_Error( 'lkbp_pair', __( 'This pair no longer exists. Reload the screen.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		$a = (int) $row->post_a;
		$b = (int) $row->post_b;
		if ( ! current_user_can( 'edit_post', $a ) || ! current_user_can( 'edit_post', $b ) ) {
			return new WP_Error( 'lkbp_forbidden', __( 'You cannot edit these articles.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
		}
		$action = sanitize_key( (string) $r->get_param( 'do' ) );
		$main   = absint( $r->get_param( 'main' ) );
		$main   = in_array( $main, array( $a, $b ), true ) ? $main : $a;
		$other  = $main === $a ? $b : $a;
		switch ( $action ) {
			case 'keep':
				self::set_status( $row->id, 'keep', sanitize_textarea_field( (string) $r->get_param( 'note' ) ) );
				break;
			case 'reopen':
				self::set_status( $row->id, 'open' );
				break;
			case 'link':
				foreach ( array( array( $a, $b ), array( $b, $a ) ) as $pair ) {
					$from = get_post( $pair[0] );
					if ( $from && ! LKBP_Topics::links_to( $from, $pair[1] ) ) {
						$new = LKBP_Monitor::insert_link( (string) $from->post_content, $pair[1], $from->ID );
						wp_update_post(
							array(
								'ID'           => $from->ID,
								'post_content' => wp_slash( $new['content'] ),
							)
						);
					}
				}
				self::set_status( $row->id, 'linked' );
				if ( class_exists( 'Lekhana_Activity' ) ) {
					Lekhana_Activity::log( $a, 'overlap_linked', array( 'other' => $b ) );
				}
				break;
			case 'redirect':
				$res = self::add_redirect( $other, $main );
				if ( is_wp_error( $res ) ) {
					return $res;
				}
				if ( $r->get_param( 'draft' ) && 'publish' === get_post_status( $other ) ) {
					wp_update_post(
						array(
							'ID'          => $other,
							'post_status' => 'draft',
						)
					);
				}
				self::set_status( $row->id, 'redirected' );
				if ( class_exists( 'Lekhana_Activity' ) ) {
					Lekhana_Activity::log( $other, 'redirected', array( 'to' => $main ) );
				}
				return array(
					'ok'    => true,
					'where' => $res['where'],
				);
			case 'merge':
				$draft = self::merge( $row, $main );
				if ( is_wp_error( $draft ) ) {
					return $draft;
				}
				return array(
					'ok'   => true,
					'id'   => $draft,
					'edit' => get_edit_post_link( $draft, 'raw' ),
				);
			case 'angles':
				return array( 'angles' => self::angles( $row, $main ) );
			case 'angle':
				$note = sanitize_textarea_field( (string) $r->get_param( 'note' ) );
				self::set_status( $row->id, 'angle', $note );
				if ( '' !== $note ) {
					update_post_meta( $main, '_lkbp_angle_note', $note );
				}
				break;
			default:
				return new WP_Error( 'lkbp_action', __( 'Unknown action.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		return array( 'ok' => true );
	}
}
