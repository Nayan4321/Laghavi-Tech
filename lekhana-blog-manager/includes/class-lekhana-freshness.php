<?php
/**
 * Freshness score: 0–100 per post, from eight factors (last update, fact-check, broken links, old years in
 * the text, missing information, completeness, internal links, search engine details).
 *
 * Stored in post meta:
 *   _lekhana_fresh        int score
 *   _lekhana_fresh_data   factor => [ score, max, note ]
 *   _lekhana_fresh_time   when it was calculated (Unix time)
 *   _lekhana_fresh_issues issue key => [ l => label, s => severity (bad|warn|info) ]
 *   _lekhana_fact_checked Y-m-d of the last fact-check
 *
 * Calculated after a post is saved (at the end of that request, only a few posts per request) and again in
 * small background batches every few minutes, so each post is refreshed about once a day.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Freshness.
 */
class Lekhana_Freshness {

	const META    = '_lekhana_fresh';
	const DATA    = '_lekhana_fresh_data';
	const TIME    = '_lekhana_fresh_time';
	const ISSUES  = '_lekhana_fresh_issues';
	const CHECKED = '_lekhana_fact_checked';

	/**
	 * Posts to score at the end of this request.
	 *
	 * @var int[]
	 */
	private static $queue = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_meta' ) );
		add_action( 'save_post', array( __CLASS__, 'on_save' ), 30, 2 );
		add_action( 'shutdown', array( __CLASS__, 'run_queue' ) );
		add_action( 'lekhana_tick', array( __CLASS__, 'tick' ), 20 );
		add_action( 'lekhana_daily', array( __CLASS__, 'daily' ), 20 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'editor_assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'list_columns' ) );
	}

	/**
	 * Fact-check date as plain meta (readable in the block editor and copyable by translation plugins).
	 */
	public static function register_meta() {
		foreach ( Lekhana_Settings::post_types() as $type ) {
			register_post_meta(
				$type,
				self::CHECKED,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => array( __CLASS__, 'sanitize_date' ),
					'auth_callback'     => static function ( $allowed, $key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}

	/**
	 * A Y-m-d date or ''.
	 *
	 * @param string $v Value.
	 * @return string
	 */
	public static function sanitize_date( $v ) {
		$v = substr( sanitize_text_field( (string) $v ), 0, 10 );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	}

	/* ------------------------------------------------------------------ */
	/* Bands, issues                                                        */
	/* ------------------------------------------------------------------ */

	/**
	 * Score bands: key => [ label, min, max, color ].
	 *
	 * @return array
	 */
	public static function bands() {
		return array(
			'good' => array( __( 'Fresh', 'lekhana-blog-manager' ), 80, 100, '#12b76a' ),
			'fair' => array( __( 'Needs a look', 'lekhana-blog-manager' ), 50, 79, '#f79009' ),
			'poor' => array( __( 'Needs work', 'lekhana-blog-manager' ), 0, 49, '#f04438' ),
		);
	}

	/**
	 * Band of a score.
	 *
	 * @param int|string|null $score Score ('' or null = not scored).
	 * @return string good|fair|poor|none
	 */
	public static function band( $score ) {
		if ( '' === $score || null === $score || false === $score ) {
			return 'none';
		}
		$score = (int) $score;
		return $score >= 80 ? 'good' : ( $score >= 50 ? 'fair' : 'poor' );
	}

	/**
	 * Color of a score.
	 *
	 * @param int $score Score.
	 * @return string
	 */
	public static function color( $score ) {
		$bands = self::bands();
		$band  = self::band( $score );
		return isset( $bands[ $band ] ) ? $bands[ $band ][3] : '#98a2b3';
	}

	/**
	 * Known issues: key => [ label, severity, how to fix ]. Add-ons add theirs with the
	 * "lekhana_health_issue_types" filter (and report them with "lekhana_health_checks").
	 *
	 * @return array
	 */
	public static function issue_types() {
		return (array) apply_filters(
			'lekhana_health_issue_types',
			array(
				'stale'             => array( __( 'Not updated for a long time', 'lekhana-blog-manager' ), 'warn', __( 'Read it again, update what changed and save.', 'lekhana-blog-manager' ) ),
				'never_checked'     => array( __( 'Never fact-checked', 'lekhana-blog-manager' ), 'info', __( 'Check the facts, then click "Mark as fact-checked".', 'lekhana-blog-manager' ) ),
				'check_due'         => array( __( 'Fact-check is due', 'lekhana-blog-manager' ), 'warn', __( 'Check the facts again, then click "Mark as fact-checked".', 'lekhana-blog-manager' ) ),
				'broken_links'      => array( __( 'Broken links', 'lekhana-blog-manager' ), 'bad', __( 'Fix or remove them on the Health screen, Broken links tab.', 'lekhana-blog-manager' ) ),
				'outdated_years'    => array( __( 'Mentions old years', 'lekhana-blog-manager' ), 'warn', __( 'Update phrases like "best tools in 2021".', 'lekhana-blog-manager' ) ),
				'no_excerpt'        => array( __( 'No excerpt', 'lekhana-blog-manager' ), 'info', __( 'Write a one or two sentence summary in the Excerpt box.', 'lekhana-blog-manager' ) ),
				'no_image'          => array( __( 'No featured image', 'lekhana-blog-manager' ), 'warn', __( 'Set a featured image so the post looks good in lists and when shared.', 'lekhana-blog-manager' ) ),
				'no_category'       => array( __( 'No category', 'lekhana-blog-manager' ), 'warn', __( 'Put the post in a real category (not "Uncategorized").', 'lekhana-blog-manager' ) ),
				'no_tags'           => array( __( 'No tags', 'lekhana-blog-manager' ), 'info', __( 'Add a few tags to connect it with related posts.', 'lekhana-blog-manager' ) ),
				'missing_alt'       => array( __( 'Images without alt text', 'lekhana-blog-manager' ), 'warn', __( 'Describe each image in its "Alternative text" field.', 'lekhana-blog-manager' ) ),
				'thin'              => array( __( 'Short article', 'lekhana-blog-manager' ), 'warn', __( 'Add more useful detail, examples or steps.', 'lekhana-blog-manager' ) ),
				'no_headings'       => array( __( 'No headings', 'lekhana-blog-manager' ), 'info', __( 'Split long text with headings so it is easy to scan.', 'lekhana-blog-manager' ) ),
				'no_internal_links' => array( __( 'No links to your other posts', 'lekhana-blog-manager' ), 'info', __( 'Link to two or three related articles on your site.', 'lekhana-blog-manager' ) ),
				'broken_internal'   => array( __( 'Broken links to your own site', 'lekhana-blog-manager' ), 'bad', __( 'Point them at the right post or remove them.', 'lekhana-blog-manager' ) ),
				'no_meta_desc'      => array( __( 'No meta description', 'lekhana-blog-manager' ), 'warn', __( 'Write a search description in your SEO plugin (or an excerpt).', 'lekhana-blog-manager' ) ),
				'seo_title'         => array( __( 'Title length for search', 'lekhana-blog-manager' ), 'info', __( 'Keep the search title between about 20 and 65 characters.', 'lekhana-blog-manager' ) ),
			)
		);
	}

	/**
	 * Factor labels.
	 *
	 * @return array
	 */
	public static function factor_labels() {
		return (array) apply_filters(
			'lekhana_freshness_factor_labels',
			array(
				'modified'     => __( 'Last updated', 'lekhana-blog-manager' ),
				'fact_check'   => __( 'Fact-check', 'lekhana-blog-manager' ),
				'links'        => __( 'Broken links', 'lekhana-blog-manager' ),
				'outdated'     => __( 'Old years in the text', 'lekhana-blog-manager' ),
				'missing'      => __( 'Missing information', 'lekhana-blog-manager' ),
				'completeness' => __( 'Completeness', 'lekhana-blog-manager' ),
				'internal'     => __( 'Links to your posts', 'lekhana-blog-manager' ),
				'seo'          => __( 'Search engine details', 'lekhana-blog-manager' ),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Calculation                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Word count of HTML.
	 *
	 * @param string $html HTML.
	 * @return int
	 */
	public static function word_count( $html ) {
		$text = trim( wp_strip_all_tags( strip_shortcodes( (string) $html ) ) );
		if ( '' === $text ) {
			return 0;
		}
		return count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
	}

	/**
	 * Search engine title and description from the SEO plugin in use (Yoast, Rank Math, SEOPress, AIOSEO).
	 *
	 * @param WP_Post $post Post.
	 * @return array { title, description, source }
	 */
	public static function seo_meta( $post ) {
		$pairs = array(
			'Yoast SEO' => array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc' ),
			'Rank Math' => array( 'rank_math_title', 'rank_math_description' ),
			'SEOPress'  => array( '_seopress_titles_title', '_seopress_titles_desc' ),
			'AIOSEO'    => array( '_aioseo_title', '_aioseo_description' ),
		);
		$out = array(
			'title'       => '',
			'description' => '',
			'source'      => '',
		);
		foreach ( $pairs as $name => $keys ) {
			$t = (string) get_post_meta( $post->ID, $keys[0], true );
			$d = (string) get_post_meta( $post->ID, $keys[1], true );
			if ( '' !== $t || '' !== $d ) {
				$out = array(
					'title'       => $t,
					'description' => $d,
					'source'      => $name,
				);
				break;
			}
		}
		if ( '' === $out['source'] && defined( 'AIOSEO_VERSION' ) ) {
			global $wpdb;
			$table = $wpdb->prefix . 'aioseo_posts';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- AIOSEO's own table; read only when AIOSEO is active.
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT title, description FROM {$table} WHERE post_id = %d", $post->ID ) );
			if ( $row && ( $row->title || $row->description ) ) {
				$out = array(
					'title'       => (string) $row->title,
					'description' => (string) $row->description,
					'source'      => 'AIOSEO',
				);
			}
		}
		return (array) apply_filters( 'lekhana_seo_meta', $out, $post );
	}

	/**
	 * Old years used as "current" in the text, e.g. "best tools in 2021", "(2020)", "updated 2019".
	 * A year next to words that claim it is current (best, top, latest, updated, as of…) or in the title
	 * always counts; any other mention counts only when the year was current when the post was written
	 * (so "founded in 2010" in a 2024 post is fine).
	 *
	 * @param WP_Post $post Post.
	 * @return int[] Old years found.
	 */
	public static function outdated_years( $post ) {
		$now   = (int) gmdate( 'Y' );
		$limit = $now - max( 1, (int) Lekhana_Settings::get( 'outdated_years', 2 ) );
		$pub   = (int) get_post_time( 'Y', true, $post );
		$text  = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		$found = array();
		$check = array(
			array( $post->post_title, true ),
			array( $text, false ),
		);
		$strong = '(best|top|latest|newest|updated?|as of|current(ly)?|this year|trends?|predictions?|statistics|stats|prices?|edition|guide|review|ranking|list|deals?|coupons?|in review)';
		foreach ( $check as $c ) {
			if ( ! preg_match_all( '/\b(19[89]\d|20\d\d)\b/u', $c[0], $m, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $m[1] as $hit ) {
				$year = (int) $hit[0];
				if ( $year > $limit || $year < 1980 ) {
					continue;
				}
				if ( $c[1] ) {
					$found[ $year ] = true;
					continue;
				}
				$start  = max( 0, $hit[1] - 40 );
				$around = strtolower( substr( $c[0], $start, ( $hit[1] - $start ) + 4 + 25 ) );
				if ( preg_match( '/' . $strong . '\b[^.!?]{0,30}' . $year . '|' . $year . '[^.!?]{0,12}\b' . $strong . '/u', $around ) ) {
					$found[ $year ] = true;
				} elseif ( $year >= $pub - 1 && preg_match( '/(\bin|\bfor|\bby|\bduring|\(\s*)\s*' . $year . '/u', $around ) ) {
					$found[ $year ] = true;
				}
			}
		}
		$years = array_keys( $found );
		sort( $years );
		return $years;
	}

	/**
	 * When a post was last changed (Unix time). Falls back to the local time when the GMT field is empty,
	 * as it is for some drafts.
	 *
	 * @param WP_Post $post Post.
	 * @return int
	 */
	public static function modified_time( $post ) {
		if ( $post->post_modified_gmt && '0000-00-00 00:00:00' !== $post->post_modified_gmt ) {
			return (int) strtotime( $post->post_modified_gmt . ' UTC' );
		}
		$t = get_post_modified_time( 'U', false, $post );
		return $t ? (int) $t - (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) : time();
	}

	/**
	 * Calculate the score of a post (does not save it).
	 *
	 * @param WP_Post|int $post Post.
	 * @return array { score, factors, issues, words }
	 */
	public static function compute( $post ) {
		$post    = get_post( $post );
		$now     = time();
		$stale   = max( 30, (int) Lekhana_Settings::get( 'stale_days', 365 ) );
		$min     = max( 50, (int) Lekhana_Settings::get( 'min_words', 600 ) );
		$issues  = array();
		$factors = array();
		$content = (string) $post->post_content;
		$types   = self::issue_types();
		$add     = static function ( $key ) use ( &$issues, $types ) {
			if ( isset( $types[ $key ] ) ) {
				$issues[ $key ] = array(
					'l' => $types[ $key ][0],
					's' => $types[ $key ][1],
				);
			}
		};

		// 1. Last updated (20).
		$checked  = (string) get_post_meta( $post->ID, self::CHECKED, true );
		$modified = self::modified_time( $post );
		$check_ts = $checked ? strtotime( $checked . ' 12:00:00 UTC' ) : 0;
		$fresh_ts = max( (int) $modified, (int) $check_ts );
		$age      = in_array( $post->post_status, array( 'publish', 'private' ), true ) ? max( 0, (int) floor( ( $now - $fresh_ts ) / DAY_IN_SECONDS ) ) : 0;
		if ( $age <= $stale / 2 ) {
			$s = 20;
		} elseif ( $age <= $stale ) {
			$s = 14;
		} else {
			$s = (int) max( 0, round( 14 * ( 1 - ( $age - $stale ) / $stale ) ) );
			$add( 'stale' );
		}
		$factors['modified'] = array(
			$s,
			20,
			/* translators: %s: time, like "3 months". */
			sprintf( __( 'Updated %s ago', 'lekhana-blog-manager' ), human_time_diff( $fresh_ts, $now ) ),
		);

		// 2. Fact-check (10).
		$pub_age = max( 0, (int) floor( ( $now - (int) ( get_post_time( 'U', true, $post ) ? get_post_time( 'U', true, $post ) : $now ) ) / DAY_IN_SECONDS ) );
		if ( ! $checked ) {
			$s    = $pub_age < 90 ? 6 : 0;
			$note = __( 'Never fact-checked', 'lekhana-blog-manager' );
			if ( $pub_age >= 90 ) {
				$add( 'never_checked' );
			}
		} else {
			$days = max( 0, (int) floor( ( $now - $check_ts ) / DAY_IN_SECONDS ) );
			$s    = $days <= $stale ? 10 : 4;
			/* translators: %s: date. */
			$note = sprintf( __( 'Fact-checked on %s', 'lekhana-blog-manager' ), date_i18n( get_option( 'date_format' ), $check_ts ) );
			if ( $days > $stale ) {
				$add( 'check_due' );
			}
		}
		$factors['fact_check'] = array( $s, 10, $note );

		// 3. Broken links (15).
		$lc = Lekhana_Links::post_counts( $post->ID );
		$s  = max( 0, 15 - 5 * $lc['broken_external'] - 5 * $lc['broken_internal'] );
		if ( $lc['broken'] ) {
			/* translators: %d: number of links. */
			$note = sprintf( _n( '%d broken link', '%d broken links', $lc['broken'], 'lekhana-blog-manager' ), $lc['broken'] );
			if ( $lc['broken_external'] ) {
				$add( 'broken_links' );
			}
		} elseif ( $lc['waiting'] ) {
			/* translators: %d: number of links. */
			$note = sprintf( _n( '%d link waiting to be checked', '%d links waiting to be checked', $lc['waiting'], 'lekhana-blog-manager' ), $lc['waiting'] );
		} elseif ( $lc['total'] ) {
			/* translators: %d: number of links. */
			$note = sprintf( _n( '%d link, all working', '%d links, all working', $lc['total'], 'lekhana-blog-manager' ), $lc['total'] );
		} else {
			$note = __( 'No links', 'lekhana-blog-manager' );
		}
		$factors['links'] = array( $s, 15, $note );

		// 4. Old years (10).
		$years = self::outdated_years( $post );
		$s     = max( 0, 10 - 4 * count( $years ) );
		if ( $years ) {
			$add( 'outdated_years' );
			/* translators: %s: list of years. */
			$note = sprintf( __( 'Mentions %s as if current', 'lekhana-blog-manager' ), implode( ', ', $years ) );
		} else {
			$note = __( 'No old years found', 'lekhana-blog-manager' );
		}
		$factors['outdated'] = array( $s, 10, $note );

		// 5. Missing information (15).
		$s       = 0;
		$missing = array();
		if ( ! post_type_supports( $post->post_type, 'excerpt' ) || '' !== trim( $post->post_excerpt ) ) {
			$s += 3;
		} else {
			$add( 'no_excerpt' );
			$missing[] = __( 'excerpt', 'lekhana-blog-manager' );
		}
		if ( ! post_type_supports( $post->post_type, 'thumbnail' ) || has_post_thumbnail( $post ) ) {
			$s += 4;
		} else {
			$add( 'no_image' );
			$missing[] = __( 'featured image', 'lekhana-blog-manager' );
		}
		if ( is_object_in_taxonomy( $post->post_type, 'category' ) ) {
			$cats = wp_get_post_categories( $post->ID );
			$cats = array_diff( $cats, array( (int) get_option( 'default_category' ) ) );
			if ( $cats ) {
				$s += 3;
			} else {
				$add( 'no_category' );
				$missing[] = __( 'category', 'lekhana-blog-manager' );
			}
		} else {
			$s += 3;
		}
		if ( ! is_object_in_taxonomy( $post->post_type, 'post_tag' ) || has_tag( '', $post ) ) {
			$s += 2;
		} else {
			$add( 'no_tags' );
			$missing[] = __( 'tags', 'lekhana-blog-manager' );
		}
		$no_alt = 0;
		if ( preg_match_all( '/<img\b[^>]*>/i', $content, $imgs ) ) {
			foreach ( $imgs[0] as $img ) {
				if ( ! preg_match( '/\balt\s*=\s*(["\'])\s*\S.*?\1/i', $img ) ) {
					++$no_alt;
				}
			}
		}
		$thumb = get_post_thumbnail_id( $post );
		if ( $thumb && '' === trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ) ) {
			++$no_alt;
		}
		if ( $no_alt ) {
			$add( 'missing_alt' );
			/* translators: %d: number of images. */
			$missing[] = sprintf( _n( 'alt text on %d image', 'alt text on %d images', $no_alt, 'lekhana-blog-manager' ), $no_alt );
		} else {
			$s += 3;
		}
		$factors['missing'] = array(
			$s,
			15,
			/* translators: %s: list of missing things. */
			$missing ? sprintf( __( 'Missing: %s', 'lekhana-blog-manager' ), implode( ', ', $missing ) ) : __( 'Nothing missing', 'lekhana-blog-manager' ),
		);

		// 6. Completeness (15).
		$words    = self::word_count( $content );
		$s        = (int) round( 11 * min( 1, $words / $min ) );
		$headings = preg_match_all( '/<h[2-4]\b/i', $content );
		if ( $words < $min ) {
			$add( 'thin' );
		}
		if ( $words < 300 || $headings ) {
			$s += 4;
		} else {
			$add( 'no_headings' );
		}
		$factors['completeness'] = array(
			$s,
			15,
			/* translators: 1: words in the post, 2: words wanted, 3: number of headings. */
			sprintf( __( '%1$s of %2$s words, %3$s headings', 'lekhana-blog-manager' ), number_format_i18n( $words ), number_format_i18n( $min ), number_format_i18n( $headings ) ),
		);

		// 7. Internal links (8).
		$s = $lc['internal'] >= 2 ? 6 : ( 1 === $lc['internal'] ? 3 : 0 );
		if ( ! $lc['internal'] ) {
			$add( 'no_internal_links' );
		}
		if ( $lc['broken_internal'] ) {
			$s = max( 0, $s - 3 );
			$add( 'broken_internal' );
		} else {
			$s += 2;
		}
		$factors['internal'] = array(
			$s,
			8,
			$lc['broken_internal']
				/* translators: 1: links to own posts, 2: broken ones. */
				? sprintf( __( '%1$d links to your site, %2$d broken', 'lekhana-blog-manager' ), $lc['internal'], $lc['broken_internal'] )
				/* translators: %d: links to own posts. */
				: sprintf( _n( '%d link to your site', '%d links to your site', $lc['internal'], 'lekhana-blog-manager' ), $lc['internal'] ),
		);

		// 8. Search engine details (7).
		$seo   = self::seo_meta( $post );
		$desc  = '' !== trim( $seo['description'] ) ? $seo['description'] : $post->post_excerpt;
		$title = '' !== trim( $seo['title'] ) ? $seo['title'] : $post->post_title;
		$s     = 0;
		if ( '' !== trim( $desc ) ) {
			$s += '' !== trim( $seo['description'] ) ? 4 : 3;
		} else {
			$add( 'no_meta_desc' );
		}
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( wp_strip_all_tags( $title ) ) : strlen( wp_strip_all_tags( $title ) );
		if ( ( $len >= 20 && $len <= 70 ) || false !== strpos( $title, '%%' ) ) {
			$s += 3;
		} else {
			$add( 'seo_title' );
			$s += $len ? 1 : 0;
		}
		$factors['seo'] = array(
			$s,
			7,
			'' !== $seo['source']
				/* translators: %s: SEO plugin name. */
				? sprintf( __( 'From %s', 'lekhana-blog-manager' ), $seo['source'] )
				: ( '' !== trim( $post->post_excerpt ) ? __( 'No SEO plugin data; the excerpt is used as description', 'lekhana-blog-manager' ) : __( 'No description', 'lekhana-blog-manager' ) ),
		);

		$ctx = array(
			'words'  => $words,
			'links'  => $lc,
			'years'  => $years,
			'seo'    => $seo,
			'checked' => $checked,
		);
		/**
		 * Freshness factors of a post: key => [ score, max, note ]. Add, remove or change factors; the final
		 * score is the sum of scores divided by the sum of maximums.
		 *
		 * @param array   $factors Factors.
		 * @param WP_Post $post    Post.
		 * @param array   $ctx     Words, link counts, old years, SEO data.
		 */
		$factors = (array) apply_filters( 'lekhana_freshness_factors', $factors, $post, $ctx );
		/**
		 * Health issues of a post: key => [ l => label, s => bad|warn|info ]. Blogger Pro adds its checks here.
		 *
		 * @param array   $issues  Issues.
		 * @param WP_Post $post    Post.
		 * @param array   $factors Factors.
		 */
		$issues = (array) apply_filters( 'lekhana_health_checks', $issues, $post, $factors );

		$got = 0;
		$max = 0;
		foreach ( $factors as $f ) {
			$got += isset( $f[0] ) ? (float) $f[0] : 0;
			$max += isset( $f[1] ) ? (float) $f[1] : 0;
		}
		return array(
			'score'   => $max > 0 ? (int) round( 100 * $got / $max ) : 0,
			'factors' => $factors,
			'issues'  => $issues,
			'words'   => $words,
		);
	}

	/**
	 * Calculate and save the score of a post.
	 *
	 * @param WP_Post|int $post Post.
	 * @return array|null Result of compute().
	 */
	public static function calculate( $post ) {
		$post = get_post( $post );
		if ( ! $post || ! in_array( $post->post_type, Lekhana_Settings::post_types(), true ) || in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return null;
		}
		$r = self::compute( $post );
		update_post_meta( $post->ID, self::META, $r['score'] );
		update_post_meta( $post->ID, self::DATA, $r['factors'] );
		update_post_meta( $post->ID, self::ISSUES, $r['issues'] );
		update_post_meta( $post->ID, self::TIME, time() );
		/**
		 * A freshness score was saved.
		 *
		 * @param int   $post_id Post.
		 * @param array $result  score, factors, issues, words.
		 */
		do_action( 'lekhana_freshness_updated', $post->ID, $r );
		return $r;
	}

	/**
	 * Saved issues of a post with current labels: key => [ label, severity, fix ].
	 *
	 * @param int $post_id Post.
	 * @return array
	 */
	public static function issues( $post_id ) {
		$saved = get_post_meta( $post_id, self::ISSUES, true );
		$types = self::issue_types();
		$out   = array();
		foreach ( is_array( $saved ) ? $saved : array() as $key => $i ) {
			$out[ $key ] = array(
				isset( $types[ $key ] ) ? $types[ $key ][0] : ( isset( $i['l'] ) ? $i['l'] : $key ),
				isset( $i['s'] ) ? $i['s'] : ( isset( $types[ $key ] ) ? $types[ $key ][1] : 'info' ),
				isset( $types[ $key ][2] ) ? $types[ $key ][2] : ( isset( $i['fix'] ) ? $i['fix'] : '' ),
			);
		}
		$rank = array(
			'bad'  => 0,
			'warn' => 1,
			'info' => 2,
		);
		uasort(
			$out,
			static function ( $a, $b ) use ( $rank ) {
				return ( isset( $rank[ $a[1] ] ) ? $rank[ $a[1] ] : 3 ) <=> ( isset( $rank[ $b[1] ] ) ? $rank[ $b[1] ] : 3 );
			}
		);
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* When to calculate                                                    */
	/* ------------------------------------------------------------------ */

	/**
	 * Score a post at the end of this request.
	 *
	 * @param int $post_id Post.
	 */
	public static function queue( $post_id ) {
		self::$queue[ (int) $post_id ] = true;
	}

	/**
	 * A post was saved.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! in_array( $post->post_type, Lekhana_Settings::post_types(), true ) ) {
			return;
		}
		self::queue( $post_id );
	}

	/**
	 * End of the request: score up to 15 queued posts; the rest are marked so the background batch takes them.
	 */
	public static function run_queue() {
		if ( ! self::$queue ) {
			return;
		}
		$ids         = array_keys( self::$queue );
		self::$queue = array();
		foreach ( $ids as $i => $id ) {
			if ( $i < 15 ) {
				self::calculate( $id );
			} else {
				delete_post_meta( $id, self::TIME );
			}
		}
	}

	/**
	 * Posts whose score is missing or older than a day.
	 *
	 * @param int $limit How many.
	 * @return int[]
	 */
	public static function due( $limit ) {
		global $wpdb;
		$types = Lekhana_Settings::post_types();
		$old   = time() - DAY_IN_SECONDS;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders built from the list; result changes every run.
		return array_map(
			'intval',
			(array) $wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
					WHERE p.post_type IN (" . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ") AND p.post_status IN ('publish','future','draft','pending','private')
					AND ( m.meta_value IS NULL OR CAST( m.meta_value AS UNSIGNED ) < %d ) ORDER BY m.meta_value IS NULL DESC, p.ID ASC LIMIT %d",
					array_merge( array( self::TIME ), $types, array( $old, (int) $limit ) )
				)
			)
		);
		// phpcs:enable
	}

	/**
	 * Every five minutes: refresh a batch of scores.
	 */
	public static function tick() {
		foreach ( self::due( (int) apply_filters( 'lekhana_freshness_per_run', 30 ) ) as $id ) {
			self::calculate( $id );
		}
	}

	/**
	 * Once a day: a bigger batch.
	 */
	public static function daily() {
		foreach ( self::due( 150 ) as $id ) {
			self::calculate( $id );
		}
	}

	/**
	 * Mark a post as fact-checked (today, or a given date). '' removes the mark.
	 *
	 * @param int    $post_id Post.
	 * @param string $date    Y-m-d, 'today' or ''.
	 * @return array|null New score.
	 */
	public static function fact_check( $post_id, $date = 'today' ) {
		if ( 'today' === $date ) {
			$date = current_time( 'Y-m-d' );
		}
		$date = self::sanitize_date( $date );
		if ( '' === $date ) {
			delete_post_meta( $post_id, self::CHECKED );
		} else {
			update_post_meta( $post_id, self::CHECKED, $date );
		}
		Lekhana_Activity::log( $post_id, '' === $date ? 'fact_check_removed' : 'fact_checked', '' === $date ? array() : array( 'date' => $date ) );
		return self::calculate( $post_id );
	}

	/* ------------------------------------------------------------------ */
	/* REST                                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Routes under lekhana/v1/health.
	 */
	public static function routes() {
		register_rest_route(
			'lekhana/v1',
			'/health/fact-check',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => array( __CLASS__, 'rest_fact_check' ),
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/health/post/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => static function ( $r ) {
					return current_user_can( 'edit_post', (int) $r['id'] );
				},
				'callback'            => array( __CLASS__, 'rest_post' ),
			)
		);
		register_rest_route(
			'lekhana/v1',
			'/health/recalc',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( Lekhana_Admin::cap() );
				},
				'callback'            => array( __CLASS__, 'rest_recalc' ),
			)
		);
	}

	/**
	 * Data about one post for the screens.
	 *
	 * @param int $post_id Post.
	 * @return array
	 */
	public static function post_payload( $post_id ) {
		$score = get_post_meta( $post_id, self::META, true );
		return array(
			'id'      => (int) $post_id,
			'score'   => '' === $score ? null : (int) $score,
			'band'    => self::band( $score ),
			'color'   => self::color( $score ),
			'checked' => (string) get_post_meta( $post_id, self::CHECKED, true ),
			'html'    => self::box_html( get_post( $post_id ) ),
			'ring'    => self::ring( '' === $score ? null : (int) $score, 'md' ),
			'badges'  => class_exists( 'Lekhana_Health' ) ? Lekhana_Health::badges( $post_id, 3 ) : '',
		);
	}

	/**
	 * POST health/fact-check {ids[] or id, undo}.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_fact_check( $r ) {
		$ids = array_map( 'absint', (array) ( $r->get_param( 'ids' ) ? $r->get_param( 'ids' ) : array( $r->get_param( 'id' ) ) ) );
		$out = array();
		foreach ( array_filter( $ids ) as $id ) {
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			self::fact_check( $id, $r->get_param( 'undo' ) ? '' : 'today' );
			$p             = self::post_payload( $id );
			$p['date']     = $p['checked'] ? date_i18n( get_option( 'date_format' ), strtotime( $p['checked'] ) ) : '';
			$out[]         = $p;
		}
		return array( 'posts' => $out );
	}

	/**
	 * GET health/post/{id}: recalculate and return the box.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_post( $r ) {
		$id = (int) $r['id'];
		if ( $r->get_param( 'fresh' ) ) {
			self::calculate( $id );
		}
		return self::post_payload( $id );
	}

	/**
	 * POST health/recalc {offset} – recalculate all scores in batches of 25.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_recalc( $r ) {
		$offset = absint( $r->get_param( 'offset' ) );
		$q      = new WP_Query(
			array(
				'post_type'              => Lekhana_Settings::post_types(),
				'post_status'            => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page'         => 25,
				'offset'                 => $offset,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'update_post_term_cache' => false,
			)
		);
		if ( 0 === $offset ) {
			// Read links of all posts again first, so link factors are current.
			update_option( Lekhana_Links::CURSOR, 0, false );
		}
		foreach ( $q->posts as $id ) {
			Lekhana_Links::extract( $id );
			self::calculate( $id );
		}
		$done = $offset + count( $q->posts );
		return array(
			'done'  => $done,
			'total' => (int) $q->found_posts,
			'next'  => $done < (int) $q->found_posts ? $done : null,
		);
	}

	/* ------------------------------------------------------------------ */
	/* Editor box                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * "Article health" box in the editor sidebar (classic and block editor).
	 *
	 * @param string $post_type Post type.
	 */
	public static function meta_box( $post_type ) {
		if ( ! in_array( $post_type, Lekhana_Settings::post_types(), true ) ) {
			return;
		}
		add_meta_box( 'lekhana-health', __( 'Article health', 'lekhana-blog-manager' ), array( __CLASS__, 'print_box' ), $post_type, 'side', 'default' );
	}

	/**
	 * Print the box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function print_box( $post ) {
		echo '<div class="lekhana-hbox-wrap" data-lekhana-hbox="' . esc_attr( $post->ID ) . '">' . self::box_html( $post ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in box_html().
	}

	/**
	 * Score ring HTML.
	 *
	 * @param int|null $score Score.
	 * @param string   $size  sm|md|lg.
	 * @return string
	 */
	public static function ring( $score, $size = 'md' ) {
		if ( null === $score || '' === $score ) {
			return '<span class="lekhana-ring lekhana-ring--' . esc_attr( $size ) . ' lekhana-ring--none" title="' . esc_attr__( 'Not scored yet', 'lekhana-blog-manager' ) . '"><span>–</span></span>';
		}
		$score = (int) $score;
		return '<span class="lekhana-ring lekhana-ring--' . esc_attr( $size ) . '" style="--v:' . esc_attr( $score ) . ';--c:' . esc_attr( self::color( $score ) ) . '" role="img" aria-label="' . esc_attr(
			/* translators: %d: score out of 100. */
			sprintf( __( 'Health score %d out of 100', 'lekhana-blog-manager' ), $score )
		) . '"><span>' . esc_html( $score ) . '</span></span>';
	}

	/**
	 * Box contents.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function box_html( $post ) {
		if ( ! $post ) {
			return '';
		}
		$score   = get_post_meta( $post->ID, self::META, true );
		$data    = get_post_meta( $post->ID, self::DATA, true );
		$checked = (string) get_post_meta( $post->ID, self::CHECKED, true );
		$bands   = self::bands();
		$band    = self::band( $score );
		$labels  = self::factor_labels();
		ob_start();
		?>
		<div class="lekhana-hbox">
			<div class="lekhana-hbox__top">
				<?php echo self::ring( '' === $score ? null : (int) $score, 'lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in ring(). ?>
				<div>
					<strong class="lekhana-hbox__band"><?php echo esc_html( isset( $bands[ $band ] ) ? $bands[ $band ][0] : __( 'Not scored yet', 'lekhana-blog-manager' ) ); ?></strong>
					<div class="lekhana-hbox__checked">
						<?php
						if ( $checked ) {
							/* translators: %s: date. */
							echo esc_html( sprintf( __( 'Fact-checked %s', 'lekhana-blog-manager' ), date_i18n( get_option( 'date_format' ), strtotime( $checked ) ) ) );
						} else {
							esc_html_e( 'Not fact-checked yet', 'lekhana-blog-manager' );
						}
						?>
					</div>
				</div>
			</div>
			<?php if ( is_array( $data ) && $data ) : ?>
				<ul class="lekhana-hbox__factors">
					<?php
					foreach ( $data as $key => $f ) :
						$pct = ! empty( $f[1] ) ? (int) round( 100 * $f[0] / $f[1] ) : 0;
						?>
						<li>
							<div class="lekhana-hbox__row"><span><?php echo esc_html( isset( $labels[ $key ] ) ? $labels[ $key ] : $key ); ?></span><span class="lekhana-hbox__pts"><?php echo esc_html( round( (float) $f[0] ) . '/' . (int) $f[1] ); ?></span></div>
							<div class="lekhana-hbar"><span style="width:<?php echo esc_attr( $pct ); ?>%;background:<?php echo esc_attr( self::color( $pct ) ); ?>"></span></div>
							<?php if ( ! empty( $f[2] ) ) : ?>
								<div class="lekhana-hbox__note"><?php echo esc_html( $f[2] ); ?></div>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="lekhana-hbox__note"><?php esc_html_e( 'The score appears after the post is saved.', 'lekhana-blog-manager' ); ?></p>
			<?php endif; ?>
			<div class="lekhana-hbox__actions">
				<button type="button" class="button" data-lekhana-factcheck="<?php echo esc_attr( $post->ID ); ?>"><?php esc_html_e( 'Mark as fact-checked', 'lekhana-blog-manager' ); ?></button>
				<?php if ( $checked ) : ?>
					<button type="button" class="button-link" data-lekhana-factcheck="<?php echo esc_attr( $post->ID ); ?>" data-undo="1"><?php esc_html_e( 'Remove mark', 'lekhana-blog-manager' ); ?></button>
				<?php endif; ?>
				<button type="button" class="button-link" data-lekhana-hrefresh="<?php echo esc_attr( $post->ID ); ?>"><?php esc_html_e( 'Refresh', 'lekhana-blog-manager' ); ?></button>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Styles and script for the editor box and the Health column.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function editor_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) || ! in_array( $screen->post_type, Lekhana_Settings::post_types(), true ) ) {
			return;
		}
		self::enqueue();
	}

	/**
	 * Enqueue health.css + health.js with their settings.
	 */
	public static function enqueue() {
		wp_enqueue_style( 'lekhana-health', LEKHANA_URL . 'assets/css/health.css', array(), lekhana_asset_version( 'assets/css/health.css' ) );
		wp_enqueue_script( 'lekhana-health', LEKHANA_URL . 'assets/js/health.js', array(), lekhana_asset_version( 'assets/js/health.js' ), true );
		wp_localize_script(
			'lekhana-health',
			'lekhanaHealth',
			array(
				'rest'  => esc_url_raw( rest_url( 'lekhana/v1/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array(
					'checked'   => __( 'Marked as fact-checked.', 'lekhana-blog-manager' ),
					'unchecked' => __( 'Fact-check mark removed.', 'lekhana-blog-manager' ),
					'error'     => __( 'Something went wrong. Please try again.', 'lekhana-blog-manager' ),
					'recalc'    => __( 'Calculating scores…', 'lekhana-blog-manager' ),
					/* translators: 1: posts done, 2: all posts. */
					'progress'  => __( '%1$s of %2$s posts', 'lekhana-blog-manager' ),
					'recalcd'   => __( 'All scores are up to date.', 'lekhana-blog-manager' ),
					'checking'  => __( 'Checking links…', 'lekhana-blog-manager' ),
					/* translators: %d: number of links checked. */
					'checkedN'  => __( 'Checked %d links.', 'lekhana-blog-manager' ),
					'noneDue'   => __( 'No links are due for a check right now.', 'lekhana-blog-manager' ),
					'confirmUn' => __( 'Remove this link from the post? The link text stays.', 'lekhana-blog-manager' ),
					'confirmAll'=> __( 'Remove this link from every post that uses it? The link text stays.', 'lekhana-blog-manager' ),
					'newUrl'    => __( 'Please enter the new address.', 'lekhana-blog-manager' ),
					'pickPosts' => __( 'Select some posts first.', 'lekhana-blog-manager' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* "Health" column on the normal posts list                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Add the column to every Lekhana post type list.
	 */
	public static function list_columns() {
		foreach ( Lekhana_Settings::post_types() as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'add_column' ) );
			add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'print_column' ), 10, 2 );
			add_filter( "manage_edit-{$type}_sortable_columns", array( __CLASS__, 'sortable' ) );
		}
		add_action( 'pre_get_posts', array( __CLASS__, 'sort_by_score' ) );
	}

	/**
	 * Column header.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function add_column( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			if ( 'date' === $k ) {
				$out['lekhana_health'] = __( 'Health', 'lekhana-blog-manager' );
			}
			$out[ $k ] = $v;
		}
		if ( ! isset( $out['lekhana_health'] ) ) {
			$out['lekhana_health'] = __( 'Health', 'lekhana-blog-manager' );
		}
		return $out;
	}

	/**
	 * Column cell.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post.
	 */
	public static function print_column( $col, $post_id ) {
		if ( 'lekhana_health' !== $col ) {
			return;
		}
		$score = get_post_meta( $post_id, self::META, true );
		$url   = admin_url( 'admin.php?page=lekhana-health&s=' . rawurlencode( get_the_title( $post_id ) ) );
		echo '<a href="' . esc_url( $url ) . '" class="lekhana-hcol">' . self::ring( '' === $score ? null : (int) $score, 'sm' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in ring().
	}

	/**
	 * Sortable column.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function sortable( $cols ) {
		$cols['lekhana_health'] = 'lekhana_health';
		return $cols;
	}

	/**
	 * Sort the list by score.
	 *
	 * @param WP_Query $q Query.
	 */
	public static function sort_by_score( $q ) {
		if ( is_admin() && $q->is_main_query() && 'lekhana_health' === $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', self::META );
			$q->set( 'orderby', 'meta_value_num' );
		}
	}
}
