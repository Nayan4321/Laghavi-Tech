<?php
/**
 * Content monitor: finds problems in articles and helps fix them, one click at a time.
 *
 * Every issue says what the problem is, why it matters and what to do. Nothing changes on its own:
 * each fix is a button the owner presses after seeing what will happen.
 *
 * Data: post meta _lkbp_issues (",key,key,"), _lkbp_issues_n (count), _lkbp_issues_t (checked, timestamp),
 * _lkbp_ignored (issue keys the owner dismissed for this post), _lkbp_metadesc (own meta description when no
 * SEO plugin is active). Options: lkbp_monitor (schema output on/off), transient lkbp_schema_probe.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content monitor.
 */
class LKBP_Monitor {

	const OPTION = 'lkbp_monitor';
	const JOB    = 'lkbp_monitor_job';

	/**
	 * Posts to recheck at the end of this request.
	 *
	 * @var int[]
	 */
	private static $queue = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'save_post', array( __CLASS__, 'queue' ), 99, 2 );
		add_action( 'shutdown', array( __CLASS__, 'run_queue' ) );
		add_action( 'lkbp_daily', array( __CLASS__, 'cron' ), 30 );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		add_filter( 'lekhana_health_checks', array( __CLASS__, 'health_checks' ), 10, 2 );
		add_filter( 'lekhana_health_issue_types', array( __CLASS__, 'health_types' ) );
	}

	/* ------------------------------------------------------------------
	 * Settings and detection.
	 * ------------------------------------------------------------------ */

	/**
	 * Saved settings.
	 *
	 * @return array schema (bool).
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $s ) ? $s : array(), array( 'schema' => 0 ) );
	}

	/**
	 * Active SEO plugin.
	 *
	 * @return string yoast, rankmath, seopress, aioseo, tsf or ''.
	 */
	public static function seo_plugin() {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'yoast';
		}
		if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) {
			return 'rankmath';
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return 'seopress';
		}
		if ( defined( 'AIOSEO_VERSION' ) ) {
			return 'aioseo';
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return 'tsf';
		}
		return '';
	}

	/**
	 * Name of an SEO plugin.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function seo_name( $key ) {
		$names = array(
			'yoast'    => 'Yoast SEO',
			'rankmath' => 'Rank Math',
			'seopress' => 'SEOPress',
			'aioseo'   => 'All in One SEO',
			'tsf'      => 'The SEO Framework',
		);
		return isset( $names[ $key ] ) ? $names[ $key ] : __( 'Lekhana Blogger Pro', 'lekhana-blogger-pro' );
	}

	/**
	 * Post meta key for the meta description of the active SEO plugin (or our own).
	 *
	 * @return string
	 */
	public static function metadesc_key() {
		$keys = array(
			'yoast'    => '_yoast_wpseo_metadesc',
			'rankmath' => 'rank_math_description',
			'seopress' => '_seopress_titles_desc',
			'tsf'      => '_genesis_description',
		);
		$plugin = self::seo_plugin();
		return isset( $keys[ $plugin ] ) ? $keys[ $plugin ] : '_lkbp_metadesc';
	}

	/**
	 * The meta description of a post.
	 *
	 * @param int $post_id Post.
	 * @return string
	 */
	public static function metadesc( $post_id ) {
		if ( 'aioseo' === self::seo_plugin() ) {
			global $wpdb;
			$table = $wpdb->prefix . 'aioseo_posts';
			$desc  = $wpdb->get_var( $wpdb->prepare( 'SELECT description FROM %i WHERE post_id = %d', $table, $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- All in One SEO keeps descriptions in its own table.
			return trim( (string) $desc );
		}
		return trim( (string) get_post_meta( $post_id, self::metadesc_key(), true ) );
	}

	/**
	 * Does an SEO plugin print Article schema (JSON-LD)?
	 *
	 * @return bool
	 */
	public static function seo_schema() {
		$plugin = self::seo_plugin();
		return in_array( $plugin, array( 'yoast', 'rankmath', 'aioseo' ), true ) || ( 'seopress' === $plugin && defined( 'SEOPRESS_PRO_VERSION' ) ) || defined( 'WPSCHEMA_VERSION' ) || class_exists( 'BSF_AIOSRS_Pro' );
	}

	/**
	 * Where structured data comes from.
	 *
	 * @return array source (plugin|lekhana|theme|none|unknown), label.
	 */
	public static function schema_source() {
		if ( self::seo_schema() ) {
			return array(
				'source' => 'plugin',
				/* translators: %s: plugin name. */
				'label'  => sprintf( __( 'added by %s', 'lekhana-blogger-pro' ), self::seo_name( self::seo_plugin() ) ),
			);
		}
		if ( self::settings()['schema'] ) {
			return array(
				'source' => 'lekhana',
				'label'  => __( 'added by Lekhana Blogger Pro', 'lekhana-blogger-pro' ),
			);
		}
		$probe = get_transient( 'lkbp_schema_probe' );
		if ( 'found' === $probe ) {
			return array(
				'source' => 'theme',
				'label'  => __( 'found on your articles (theme or another plugin)', 'lekhana-blogger-pro' ),
			);
		}
		if ( 'none' === $probe ) {
			return array(
				'source' => 'none',
				'label'  => __( 'not found', 'lekhana-blogger-pro' ),
			);
		}
		return array(
			'source' => 'unknown',
			'label'  => __( 'not checked yet', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Open one published article and look for Article structured data in its HTML.
	 *
	 * @return string found, none or error.
	 */
	public static function probe_schema() {
		$ids = get_posts(
			array(
				'post_type'      => LKBP_Topics::types(),
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( ! $ids ) {
			return 'error';
		}
		$res = wp_remote_get(
			get_permalink( $ids[0] ),
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'sslverify'   => false, // Loopback to this same site; local certificates are often self-signed.
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return 'error';
		}
		$html  = (string) wp_remote_retrieve_body( $res );
		$found = self::html_has_article_schema( $html ) ? 'found' : 'none';
		set_transient( 'lkbp_schema_probe', $found, WEEK_IN_SECONDS );
		return $found;
	}

	/**
	 * Does this HTML contain Article-type structured data (JSON-LD or microdata)?
	 *
	 * @param string $html Page HTML.
	 * @return bool
	 */
	public static function html_has_article_schema( $html ) {
		$types = '(Article|BlogPosting|NewsArticle|TechArticle|Report|ScholarlyArticle)';
		if ( preg_match_all( '/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $m ) ) {
			foreach ( $m[1] as $json ) {
				if ( preg_match( '/"@type"\s*:\s*(\[[^\]]*)?"' . $types . '"/', $json ) ) {
					return true;
				}
			}
		}
		return (bool) preg_match( '/itemtype=["\']https?:\/\/schema\.org\/' . $types . '["\']/i', $html );
	}

	/* ------------------------------------------------------------------
	 * The checks.
	 * ------------------------------------------------------------------ */

	/**
	 * Issue types: key => [label, severity, problem, impact, fix].
	 *
	 * @return array
	 */
	public static function types() {
		$types = array(
			'no_image'          => array( __( 'No featured image', 'lekhana-blogger-pro' ), 'warn', __( 'This article has no featured image.', 'lekhana-blogger-pro' ), __( 'Archive pages, social shares and search results show a blank or random picture, so fewer people click.', 'lekhana-blogger-pro' ), __( 'Pick an image from the article or the media library and set it as the featured image.', 'lekhana-blogger-pro' ) ),
			'no_excerpt'        => array( __( 'No excerpt', 'lekhana-blogger-pro' ), 'info', __( 'This article has no excerpt (short summary).', 'lekhana-blogger-pro' ), __( 'Blog pages cut the first lines of the text instead, which often reads badly.', 'lekhana-blogger-pro' ), __( 'Write a one- or two-sentence summary. We can draft one for you to edit.', 'lekhana-blogger-pro' ) ),
			'no_metadesc'       => array( __( 'No meta description', 'lekhana-blogger-pro' ), 'warn', __( 'There is no meta description for search engines.', 'lekhana-blogger-pro' ), __( 'Google picks a random piece of the text for the search result, which can lower clicks.', 'lekhana-blogger-pro' ), __( 'Write a description of up to 155 characters that says what the reader gets. We can draft one and save it in your SEO plugin\'s field.', 'lekhana-blogger-pro' ) ),
			'thin'              => array( __( 'Thin content', 'lekhana-blogger-pro' ), 'warn', __( 'This article is very short.', 'lekhana-blogger-pro' ), __( 'Short articles rarely answer a question fully, so they rank lower and readers leave sooner.', 'lekhana-blogger-pro' ), __( 'Add the details readers need, merge it into a related article, or keep it if it is meant to be short (a news note, for example) and ignore this.', 'lekhana-blogger-pro' ) ),
			'outdated'          => array( __( 'Outdated', 'lekhana-blogger-pro' ), 'warn', __( 'This article has not been updated or fact-checked for a long time.', 'lekhana-blogger-pro' ), __( 'Old facts, prices and years in titles make readers and search engines trust the page less.', 'lekhana-blogger-pro' ), __( 'Read it again, update what changed, then mark it as fact-checked.', 'lekhana-blogger-pro' ) ),
			'broken_internal'   => array( __( 'Broken internal link', 'lekhana-blogger-pro' ), 'bad', __( 'A link to another page of your site does not work.', 'lekhana-blogger-pro' ), __( 'Readers hit an error page and search engines waste time on it.', 'lekhana-blogger-pro' ), __( 'Point the link to the right article. We suggest likely matches.', 'lekhana-blogger-pro' ) ),
			'broken_external'   => array( __( 'Broken external link', 'lekhana-blogger-pro' ), 'warn', __( 'A link to another website does not work.', 'lekhana-blogger-pro' ), __( 'Dead links make the article look neglected.', 'lekhana-blogger-pro' ), __( 'Replace it with a working address or remove the link and keep the text.', 'lekhana-blogger-pro' ) ),
			'heading'           => array( __( 'Heading issue', 'lekhana-blogger-pro' ), 'warn', __( 'The article\'s main heading (H1) is missing or used more than once.', 'lekhana-blogger-pro' ), __( 'Your theme already prints the title as the main heading. More H1 headings in the text confuse screen readers and search engines about what the page is about.', 'lekhana-blogger-pro' ), __( 'Turn the extra H1 headings in the text into H2 headings.', 'lekhana-blogger-pro' ) ),
			'alt'               => array( __( 'Missing alt text', 'lekhana-blogger-pro' ), 'warn', __( 'Some images have no alternative text.', 'lekhana-blogger-pro' ), __( 'People using screen readers miss what the image shows, and image search cannot understand it.', 'lekhana-blogger-pro' ), __( 'Describe each image in a few words. For purely decorative images, an empty alt text is fine.', 'lekhana-blogger-pro' ) ),
			'no_internal_links' => array( __( 'No internal links', 'lekhana-blogger-pro' ), 'warn', __( 'This article does not link to any of your other articles.', 'lekhana-blogger-pro' ), __( 'Readers have nowhere to go next, and search engines see it as isolated.', 'lekhana-blogger-pro' ), __( 'Link to two or three related articles. We find them and suggest where the link fits.', 'lekhana-blogger-pro' ) ),
			'no_category'       => array( __( 'No category', 'lekhana-blogger-pro' ), 'info', __( 'This article is only in the default category.', 'lekhana-blogger-pro' ), __( 'Readers browsing by category will not find it.', 'lekhana-blogger-pro' ), __( 'Choose a category. We recommend the one used by the most similar articles.', 'lekhana-blogger-pro' ) ),
			'duplicate_title'   => array( __( 'Duplicate title', 'lekhana-blogger-pro' ), 'bad', __( 'Another article has the same title.', 'lekhana-blogger-pro' ), __( 'Search engines and readers cannot tell the two apart, and they may compete with each other.', 'lekhana-blogger-pro' ), __( 'Give each article a distinct title, or merge them (see Overlaps).', 'lekhana-blogger-pro' ) ),
			'no_author_info'    => array( __( 'No author information', 'lekhana-blogger-pro' ), 'info', __( 'The author has no biography.', 'lekhana-blogger-pro' ), __( 'Readers and search engines trust articles more when they know who wrote them.', 'lekhana-blogger-pro' ), __( 'Add a short biography (and a photo) to the author\'s profile.', 'lekhana-blogger-pro' ) ),
			'no_schema'         => array( __( 'Missing schema', 'lekhana-blogger-pro' ), 'info', __( 'The article has no structured data (Article schema).', 'lekhana-blogger-pro' ), __( 'Search engines understand less about the article: author, dates and image may not show in results.', 'lekhana-blogger-pro' ), __( 'Turn on Lekhana\'s Article schema, or use an SEO plugin that adds it.', 'lekhana-blogger-pro' ) ),
		);
		/**
		 * Content monitor issue types. key => [label, severity (bad|warn|info), problem, impact, fix].
		 *
		 * @param array $types Types.
		 */
		return (array) apply_filters( 'lkbp_monitor_types', $types );
	}

	/**
	 * Internal links in HTML (absolute to this site or relative).
	 *
	 * @param string $html Content.
	 * @return string[] URLs.
	 */
	public static function internal_links( $html ) {
		$home  = wp_parse_url( home_url(), PHP_URL_HOST );
		$links = array();
		if ( preg_match_all( '/<a\s[^>]*href=("|\')([^"\']*)\1/i', (string) $html, $m ) ) {
			foreach ( $m[2] as $href ) {
				$href = html_entity_decode( trim( $href ) );
				if ( '' === $href || '#' === $href[0] || preg_match( '/^(mailto|tel|javascript):/i', $href ) ) {
					continue;
				}
				$host = wp_parse_url( $href, PHP_URL_HOST );
				if ( ! $host || strtolower( $host ) === strtolower( (string) $home ) ) {
					$links[] = $href;
				}
			}
		}
		return $links;
	}

	/**
	 * Images in content: list of [index, src, alt (null = no attribute), id].
	 *
	 * @param string $html Content.
	 * @return array
	 */
	public static function images( $html ) {
		$out = array();
		$p   = new WP_HTML_Tag_Processor( (string) $html );
		$i   = 0;
		while ( $p->next_tag( 'img' ) ) {
			$class = (string) $p->get_attribute( 'class' );
			$id    = preg_match( '/wp-image-(\d+)/', $class, $m ) ? (int) $m[1] : 0;
			$alt   = $p->get_attribute( 'alt' );
			$out[] = array(
				'index' => $i,
				'src'   => (string) $p->get_attribute( 'src' ),
				'alt'   => null === $alt || true === $alt ? null : (string) $alt,
				'id'    => $id,
			);
			++$i;
		}
		return $out;
	}

	/**
	 * Number of H1 headings inside the content.
	 *
	 * @param string $html Content.
	 * @return int
	 */
	public static function h1_count( $html ) {
		return (int) preg_match_all( '/<h1[\s>]/i', (string) $html );
	}

	/**
	 * Broken links of a post from the free plugin's link checker.
	 *
	 * @param int $post_id Post.
	 * @return array rows (url, internal, status).
	 */
	public static function broken_links( $post_id ) {
		if ( ! class_exists( 'Lekhana_Install' ) ) {
			return array();
		}
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT url, internal, status FROM %i WHERE post_id = %d AND ( status >= 400 OR status = -1 )', Lekhana_Install::table( 'links' ), $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Free plugin's link table.
	}

	/**
	 * Other posts with the same title.
	 *
	 * @param WP_Post $post Post.
	 * @return int[]
	 */
	public static function same_title( $post ) {
		if ( '' === trim( $post->post_title ) ) {
			return array();
		}
		global $wpdb;
		$types = LKBP_Topics::types();
		$ids   = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_title = %s AND ID <> %d AND post_status IN (\'publish\',\'future\',\'draft\',\'pending\',\'private\') AND post_type IN (' . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ') LIMIT 10', array_merge( array( $wpdb->posts, $post->post_title, $post->ID ), $types ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders built for the type list.
		return array_map( 'intval', $ids );
	}

	/**
	 * Word count of a post.
	 *
	 * @param WP_Post $post Post.
	 * @return int
	 */
	public static function words( $post ) {
		return count( preg_split( '/\s+/u', LKBP_Topics::plain( $post->post_content ), -1, PREG_SPLIT_NO_EMPTY ) );
	}

	/**
	 * Check one post.
	 *
	 * @param WP_Post|int $post    Post.
	 * @param bool        $details Include data needed to fix (slower).
	 * @return array key => [details…]
	 */
	public static function check( $post, $details = false ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return array();
		}
		$issues  = array();
		$content = (string) $post->post_content;
		$is_pub  = 'publish' === $post->post_status;

		// Featured image.
		if ( post_type_supports( $post->post_type, 'thumbnail' ) && ! has_post_thumbnail( $post ) ) {
			$issues['no_image'] = array();
		}
		// Excerpt.
		if ( post_type_supports( $post->post_type, 'excerpt' ) && '' === trim( $post->post_excerpt ) ) {
			$issues['no_excerpt'] = array();
		}
		// Meta description.
		if ( '' === self::metadesc( $post->ID ) ) {
			$issues['no_metadesc'] = array( 'plugin' => self::seo_plugin() );
		}
		// Thin content.
		$words = self::words( $post );
		$min   = class_exists( 'Lekhana_Settings' ) ? (int) Lekhana_Settings::get( 'min_words', 600 ) : 600;
		$thin  = (int) apply_filters( 'lkbp_thin_words', max( 100, (int) round( $min / 2 ) ) );
		if ( $words < $thin ) {
			$issues['thin'] = array(
				'words' => $words,
				'min'   => $min,
			);
		}
		// Outdated.
		if ( $is_pub ) {
			$stale   = class_exists( 'Lekhana_Settings' ) ? (int) Lekhana_Settings::get( 'stale_days', 365 ) : 365;
			$checked = (string) get_post_meta( $post->ID, '_lekhana_fact_checked', true );
			$last    = max( strtotime( $post->post_modified_gmt . ' UTC' ), $checked ? (int) strtotime( $checked . ' 00:00:00 UTC' ) : 0 );
			$age     = (int) floor( ( time() - $last ) / DAY_IN_SECONDS );
			$years   = class_exists( 'Lekhana_Settings' ) ? (int) Lekhana_Settings::get( 'outdated_years', 2 ) : 2;
			$old_y   = 0;
			if ( preg_match_all( '/\b(19[89]\d|20\d\d)\b/', $post->post_title, $ym ) ) {
				foreach ( $ym[1] as $y ) {
					if ( (int) $y <= (int) gmdate( 'Y' ) - $years ) {
						$old_y = max( $old_y, (int) $y );
					}
				}
			}
			if ( $age > $stale || $old_y ) {
				$issues['outdated'] = array(
					'days'    => $age,
					'year'    => $old_y,
					'checked' => $checked,
				);
			}
		}
		// Broken links.
		foreach ( self::broken_links( $post->ID ) as $row ) {
			$key                       = $row->internal ? 'broken_internal' : 'broken_external';
			$issues[ $key ]['links'][] = array(
				'url'    => $row->url,
				'status' => (int) $row->status,
			);
		}
		// Headings.
		$h1 = self::h1_count( $content );
		if ( $h1 > 0 || '' === trim( $post->post_title ) ) {
			$issues['heading'] = array(
				'h1'    => $h1,
				'title' => '' !== trim( $post->post_title ),
			);
		}
		// Alt text.
		$missing = array();
		foreach ( self::images( $content ) as $img ) {
			if ( null === $img['alt'] || '' === trim( $img['alt'] ) ) {
				$missing[] = $img;
			}
		}
		$thumb = (int) get_post_thumbnail_id( $post );
		if ( $thumb && '' === trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ) ) {
			$missing[] = array(
				'index' => -1,
				'src'   => (string) wp_get_attachment_image_url( $thumb, 'medium' ),
				'alt'   => '',
				'id'    => $thumb,
			);
		}
		if ( $missing ) {
			$issues['alt'] = array( 'images' => $missing );
		}
		// Internal links.
		if ( $is_pub && ! self::internal_links( $content ) ) {
			$issues['no_internal_links'] = array();
		}
		// Category.
		if ( is_object_in_taxonomy( $post->post_type, 'category' ) ) {
			$cats    = wp_get_post_categories( $post->ID );
			$default = (int) get_option( 'default_category' );
			if ( ! $cats || ( 1 === count( $cats ) && (int) $cats[0] === $default ) ) {
				$issues['no_category'] = array();
			}
		}
		// Duplicate title.
		$same = self::same_title( $post );
		if ( $same ) {
			$issues['duplicate_title'] = array( 'posts' => $same );
		}
		// Author information.
		if ( post_type_supports( $post->post_type, 'author' ) && $post->post_author ) {
			$bio = trim( (string) get_the_author_meta( 'description', $post->post_author ) );
			if ( '' === $bio ) {
				$issues['no_author_info'] = array( 'user' => (int) $post->post_author );
			}
		}
		// Schema.
		$schema = self::schema_source();
		if ( $is_pub && 'none' === $schema['source'] ) {
			$issues['no_schema'] = array();
		}

		/**
		 * Content monitor issues for a post (add your own keys registered with lkbp_monitor_types).
		 *
		 * @param array   $issues  key => details.
		 * @param WP_Post $post    Post.
		 * @param bool    $details Full details requested.
		 */
		$issues = (array) apply_filters( 'lkbp_monitor_issues', $issues, $post, $details );

		if ( $details ) {
			$issues = self::add_details( $post, $issues );
		}
		return $issues;
	}

	/**
	 * Data the fix forms need (suggestions).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $issues Issues.
	 * @return array
	 */
	private static function add_details( $post, $issues ) {
		if ( isset( $issues['no_image'] ) ) {
			$cands = array();
			foreach ( self::images( $post->post_content ) as $img ) {
				$id = $img['id'] ? $img['id'] : attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.[a-z]+$)/i', '', $img['src'] ) );
				if ( $id && wp_attachment_is_image( $id ) ) {
					$cands[ $id ] = array(
						'id'    => $id,
						'thumb' => wp_get_attachment_image_url( $id, 'thumbnail' ),
						'title' => get_the_title( $id ),
					);
				}
			}
			$issues['no_image']['candidates'] = array_values( $cands );
		}
		if ( isset( $issues['no_metadesc'] ) ) {
			$issues['no_metadesc']['plugin_name'] = self::seo_name( self::seo_plugin() );
			$issues['no_metadesc']['writable']    = 'aioseo' !== self::seo_plugin();
		}
		if ( isset( $issues['broken_internal'] ) ) {
			foreach ( $issues['broken_internal']['links'] as $k => $link ) {
				$issues['broken_internal']['links'][ $k ]['suggest'] = self::suggest_for_url( $link['url'], $post->ID );
			}
		}
		if ( isset( $issues['no_internal_links'] ) ) {
			$sugs = array();
			foreach ( LKBP_Topics::related( $post->ID, 5 ) as $id => $score ) {
				$anchor = self::find_anchor( $post->post_content, $id, $post->ID );
				$sugs[] = array(
					'id'      => $id,
					'title'   => get_the_title( $id ),
					'url'     => get_permalink( $id ),
					'score'   => (int) round( $score * 100 ),
					'anchor'  => $anchor ? $anchor['phrase'] : '',
					'context' => $anchor ? $anchor['context'] : '',
				);
			}
			$issues['no_internal_links']['suggestions'] = $sugs;
		}
		if ( isset( $issues['no_category'] ) ) {
			$issues['no_category']['suggestions'] = self::suggest_categories( $post->ID );
			$issues['no_category']['all']         = array_map(
				static function ( $t ) {
					return array(
						'id'   => $t->term_id,
						'name' => $t->name,
					);
				},
				get_terms(
					array(
						'taxonomy'   => 'category',
						'hide_empty' => false,
						'exclude'    => array( (int) get_option( 'default_category' ) ),
					)
				)
			);
		}
		if ( isset( $issues['duplicate_title'] ) ) {
			$list = array();
			foreach ( $issues['duplicate_title']['posts'] as $id ) {
				$list[] = array(
					'id'     => $id,
					'title'  => get_the_title( $id ),
					'status' => get_post_status( $id ),
					'date'   => get_the_date( '', $id ),
					'edit'   => get_edit_post_link( $id, 'raw' ),
				);
			}
			$issues['duplicate_title']['posts'] = $list;
		}
		if ( isset( $issues['no_author_info'] ) ) {
			$user                                   = get_userdata( $issues['no_author_info']['user'] );
			$issues['no_author_info']['name']       = $user ? $user->display_name : '';
			$issues['no_author_info']['edit']       = get_edit_user_link( $issues['no_author_info']['user'] );
			$issues['no_author_info']['can_edit']   = current_user_can( 'edit_user', $issues['no_author_info']['user'] );
		}
		if ( isset( $issues['no_schema'] ) ) {
			$issues['no_schema']['can'] = current_user_can( 'manage_options' );
		}
		return $issues;
	}

	/**
	 * Articles that a broken internal URL probably meant.
	 *
	 * @param string $url     Broken URL.
	 * @param int    $exclude Post to leave out.
	 * @return array List of [id, title, url].
	 */
	public static function suggest_for_url( $url, $exclude ) {
		$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
		$slug  = basename( untrailingslashit( $path ) );
		$words = LKBP_Topics::tokens( str_replace( array( '-', '_' ), ' ', $slug ) );
		$out   = array();
		if ( ! $words ) {
			return $out;
		}
		$q = get_posts(
			array(
				'post_type'      => LKBP_Topics::types(),
				'post_status'    => 'publish',
				's'              => implode( ' ', array_slice( $words, 0, 3 ) ),
				'posts_per_page' => 20,
				'exclude'        => array( $exclude ),
			)
		);
		if ( count( $q ) < 3 ) {
			$q = array_merge(
				$q,
				get_posts(
					array(
						'post_type'      => LKBP_Topics::types(),
						'post_status'    => 'publish',
						's'              => $words[0],
						'posts_per_page' => 20,
						'exclude'        => array( $exclude ),
					)
				)
			);
		}
		$scored = array();
		foreach ( $q as $p ) {
			$score           = LKBP_Topics::jaccard( $words, LKBP_Topics::tokens( $p->post_title . ' ' . str_replace( '-', ' ', $p->post_name ) ) );
			$scored[ $p->ID ] = $score;
		}
		arsort( $scored );
		foreach ( array_slice( $scored, 0, 5, true ) as $id => $score ) {
			$out[] = array(
				'id'    => $id,
				'title' => get_the_title( $id ),
				'url'   => get_permalink( $id ),
				'match' => (int) round( $score * 100 ),
			);
		}
		return $out;
	}

	/**
	 * Categories the most similar articles use.
	 *
	 * @param int $post_id Post.
	 * @return array List of [id, name, why].
	 */
	public static function suggest_categories( $post_id ) {
		$default = (int) get_option( 'default_category' );
		$votes   = array();
		$from    = array();
		foreach ( LKBP_Topics::related( $post_id, 8 ) as $id => $score ) {
			foreach ( wp_get_post_categories( $id ) as $cat ) {
				if ( (int) $cat === $default ) {
					continue;
				}
				$votes[ $cat ]  = ( isset( $votes[ $cat ] ) ? $votes[ $cat ] : 0 ) + $score;
				$from[ $cat ][] = $id;
			}
		}
		arsort( $votes );
		$out = array();
		foreach ( array_slice( $votes, 0, 3, true ) as $cat => $v ) {
			$term = get_term( $cat, 'category' );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			$out[] = array(
				'id'   => (int) $cat,
				'name' => $term->name,
				/* translators: %d: number of similar articles. */
				'why'  => sprintf( _n( 'Used by %d similar article', 'Used by %d similar articles', count( $from[ $cat ] ), 'lekhana-blogger-pro' ), count( $from[ $cat ] ) ),
			);
		}
		return $out;
	}

	/**
	 * Find words in an article that would make a natural link to another article.
	 *
	 * @param string $content Article HTML.
	 * @param int    $target  Article to link to.
	 * @return array|null phrase, context (sentence with the phrase), segment index, offset.
	 */
	public static function find_anchor( $content, $target, $source = 0 ) {
		$title  = preg_replace( '/^\[[^\]]*\]\s*/', '', get_the_title( $target ) );
		$title  = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
		$words  = preg_split( '/[^\p{L}\p{N}\'\-]+/u', $title, -1, PREG_SPLIT_NO_EMPTY );
		$stop   = LKBP_Topics::stop_words();
		// A single word that is also in this article's own title ("WordPress" in a WordPress post) says
		// nothing about where the link goes, so only longer phrases may use it.
		$own     = array();
		foreach ( $source ? preg_split( '/[^\p{L}\p{N}\'\-]+/u', html_entity_decode( get_the_title( $source ), ENT_QUOTES, 'UTF-8' ), -1, PREG_SPLIT_NO_EMPTY ) : array() as $w ) {
			$own[ strtolower( $w ) ] = true;
		}
		$phrases = array();
		$focus  = trim( (string) get_post_meta( $target, '_yoast_wpseo_focuskw', true ) . ' ' );
		$rank   = (string) get_post_meta( $target, 'rank_math_focus_keyword', true );
		foreach ( array( trim( $focus ), trim( (string) strtok( $rank, ',' ) ) ) as $kw ) {
			if ( '' !== $kw ) {
				$phrases[] = $kw;
			}
		}
		$n = count( $words );
		for ( $len = min( 5, $n ); $len >= 1; $len-- ) {
			for ( $i = 0; $i + $len <= $n; $i++ ) {
				$part  = array_slice( $words, $i, $len );
				$first = strtolower( $part[0] );
				$last  = strtolower( $part[ $len - 1 ] );
				if ( isset( $stop[ $first ] ) || isset( $stop[ $last ] ) ) {
					continue;
				}
				if ( 1 === $len && ( strlen( $first ) < 6 || isset( $own[ $first ] ) ) ) {
					continue;
				}
				$phrases[] = implode( ' ', $part );
			}
		}
		$phrases = array_values( array_unique( $phrases ) );
		$parts   = preg_split( '/(<[^>]+>)/', (string) $content, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $phrases as $phrase ) {
			$re    = '/(?<![\p{L}\p{N}])' . preg_quote( $phrase, '/' ) . '(?![\p{L}\p{N}])/iu';
			$skip  = 0;
			foreach ( $parts as $k => $part ) {
				if ( '' === $part ) {
					continue;
				}
				if ( '<' === $part[0] ) {
					if ( preg_match( '/^<(a|h[1-6]|figcaption|code|pre|button|script|style)[\s>]/i', $part ) ) {
						++$skip;
					} elseif ( preg_match( '/^<\/(a|h[1-6]|figcaption|code|pre|button|script|style)>/i', $part ) ) {
						$skip = max( 0, $skip - 1 );
					}
					continue;
				}
				if ( $skip > 0 ) {
					continue;
				}
				if ( preg_match( $re, $part, $m, PREG_OFFSET_CAPTURE ) ) {
					$start = max( 0, $m[0][1] - 80 );
					$ctx   = ( $start > 0 ? '…' : '' ) . substr( $part, $start, 80 + strlen( $m[0][0] ) + 80 ) . '…';
					return array(
						'phrase'  => $m[0][0],
						'context' => html_entity_decode( wp_strip_all_tags( $ctx ), ENT_QUOTES, 'UTF-8' ),
						'segment' => $k,
						'offset'  => $m[0][1],
					);
				}
			}
		}
		return null;
	}

	/* ------------------------------------------------------------------
	 * Saving results.
	 * ------------------------------------------------------------------ */

	/**
	 * Check a post and remember which issues it has.
	 *
	 * @param int $post_id Post.
	 * @return array Issue keys (ignored ones left out).
	 */
	public static function refresh( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, LKBP_Topics::types(), true ) || in_array( $post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return array();
		}
		$ignored = (array) get_post_meta( $post_id, '_lkbp_ignored', true );
		$keys    = array_values( array_diff( array_keys( self::check( $post ) ), $ignored ) );
		update_post_meta( $post_id, '_lkbp_issues', $keys ? ',' . implode( ',', $keys ) . ',' : '' );
		update_post_meta( $post_id, '_lkbp_issues_n', count( $keys ) );
		update_post_meta( $post_id, '_lkbp_issues_t', time() );
		return $keys;
	}

	/**
	 * Recheck a saved post at the end of the request (once, cheap).
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function queue( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! in_array( $post->post_type, LKBP_Topics::types(), true ) ) {
			return;
		}
		self::$queue[ $post_id ] = $post_id;
	}

	/**
	 * Run queued rechecks.
	 */
	public static function run_queue() {
		foreach ( self::$queue as $id ) {
			self::refresh( $id );
		}
		self::$queue = array();
	}

	/**
	 * Daily: probe for schema, then recheck the posts checked longest ago (time-boxed).
	 */
	public static function cron() {
		if ( false === get_transient( 'lkbp_schema_probe' ) && ! self::seo_schema() ) {
			self::probe_schema();
		}
		$until = time() + 15;
		$ids   = self::stale_ids( 300 );
		foreach ( $ids as $id ) {
			self::refresh( $id );
			if ( time() > $until ) {
				break;
			}
		}
	}

	/**
	 * Posts not checked in the last day (never-checked first).
	 *
	 * @param int $limit Max.
	 * @return int[]
	 */
	public static function stale_ids( $limit ) {
		$never = get_posts(
			array(
				'post_type'      => LKBP_Topics::types(),
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => $limit,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Background batch.
					array(
						'key'     => '_lkbp_issues_t',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		if ( count( $never ) >= $limit ) {
			return $never;
		}
		$old = get_posts(
			array(
				'post_type'      => LKBP_Topics::types(),
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => $limit - count( $never ),
				'fields'         => 'ids',
				'meta_key'       => '_lkbp_issues_t', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Background batch.
				'orderby'        => 'meta_value_num',
				'order'          => 'ASC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Background batch.
					array(
						'key'     => '_lkbp_issues_t',
						'value'   => time() - DAY_IN_SECONDS,
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		return array_merge( $never, $old );
	}

	/**
	 * One step of a full scan (all posts, 25 at a time).
	 *
	 * @param bool $restart Start over.
	 * @return array done, percent, message.
	 */
	public static function scan_step( $restart = false ) {
		$job = get_option( self::JOB );
		if ( $restart || ! is_array( $job ) || empty( $job['ids'] ) ) {
			if ( ! self::seo_schema() ) {
				self::probe_schema();
			}
			$ids = get_posts(
				array(
					'post_type'      => LKBP_Topics::types(),
					'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			);
			$job = array(
				'ids' => $ids,
				'pos' => 0,
			);
		}
		$slice = array_slice( $job['ids'], $job['pos'], 25 );
		if ( $slice ) {
			_prime_post_caches( $slice, true, true );
		}
		foreach ( $slice as $id ) {
			self::refresh( $id );
		}
		$job['pos'] += count( $slice );
		$total       = count( $job['ids'] );
		if ( $job['pos'] >= $total ) {
			delete_option( self::JOB );
			update_option( 'lkbp_monitor_last', time(), false );
			return array(
				'done'    => true,
				'percent' => 100,
				/* translators: %d: number of posts. */
				'message' => sprintf( _n( 'Checked %d post.', 'Checked %d posts.', $total, 'lekhana-blogger-pro' ), $total ),
			);
		}
		update_option( self::JOB, $job, false );
		return array(
			'done'    => false,
			'percent' => (int) floor( 100 * $job['pos'] / max( 1, $total ) ),
			/* translators: 1: checked so far, 2: total. */
			'message' => sprintf( __( 'Checking posts: %1$d of %2$d', 'lekhana-blogger-pro' ), $job['pos'], $total ),
		);
	}

	/**
	 * Count of posts per issue.
	 *
	 * @return array key => count.
	 */
	public static function counts() {
		global $wpdb;
		$rows   = $wpdb->get_col( $wpdb->prepare( 'SELECT m.meta_value FROM %i m JOIN %i p ON p.ID = m.post_id WHERE m.meta_key = %s AND m.meta_value <> \'\' AND p.post_status NOT IN (\'trash\',\'auto-draft\',\'inherit\')', $wpdb->postmeta, $wpdb->posts, '_lkbp_issues' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Summary of saved results.
		$counts = array_fill_keys( array_keys( self::types() ), 0 );
		foreach ( $rows as $v ) {
			foreach ( array_filter( explode( ',', $v ) ) as $k ) {
				if ( isset( $counts[ $k ] ) ) {
					++$counts[ $k ];
				}
			}
		}
		return $counts;
	}

	/* ------------------------------------------------------------------
	 * Fixes (each one only when the owner asks).
	 * ------------------------------------------------------------------ */

	/**
	 * Sentences from the start of the article, up to about $words words.
	 *
	 * @param WP_Post $post  Post.
	 * @param int     $words Words.
	 * @param int     $chars Max characters (0 = no limit).
	 * @return string
	 */
	public static function first_sentences( $post, $words = 35, $chars = 0 ) {
		$text  = preg_replace( '/\s+/u', ' ', LKBP_Topics::plain( preg_replace( '/<h[1-6][^>]*>.*?<\/h[1-6]>/is', ' ', (string) $post->post_content ) ) );
		$sents = preg_split( '/(?<=[.!?。！？])\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
		$out   = '';
		foreach ( $sents as $s ) {
			$next = trim( $out . ' ' . $s );
			if ( '' !== $out && ( count( explode( ' ', $next ) ) > $words || ( $chars && mb_strlen( $next ) > $chars ) ) ) {
				break;
			}
			$out = $next;
		}
		if ( $chars && mb_strlen( $out ) > $chars ) {
			$out = rtrim( mb_substr( $out, 0, $chars - 1 ), " ,.;:" ) . '…';
		}
		return $out;
	}

	/**
	 * Draft an excerpt or meta description.
	 *
	 * @param WP_Post $post Post.
	 * @param string  $what excerpt or metadesc.
	 * @param bool    $ai   Use AI when available.
	 * @return array|WP_Error text, ai (bool).
	 */
	public static function generate( $post, $what, $ai ) {
		$metadesc = 'metadesc' === $what;
		if ( $ai && class_exists( 'LKBP_AI' ) && LKBP_AI::ready() ) {
			$system = $metadesc
				? 'Write a meta description for this blog article for search results: one or two sentences, at most 155 characters, in the same language as the article, plain text, no quotes, no hashtags. Say what the reader gets.'
				: 'Write a short excerpt (summary) for this blog article: one or two sentences, at most 40 words, in the same language as the article, plain text, no quotes. Make people want to read it without clickbait.';
			$text   = LKBP_AI::text( $system, 'Title: ' . $post->post_title . "\n\n" . wp_trim_words( LKBP_Topics::plain( $post->post_content ), 900 ), 300 );
			if ( is_wp_error( $text ) ) {
				return $text;
			}
			$text = trim( wp_strip_all_tags( (string) $text ), " \t\n\r\"'" );
			if ( $metadesc && mb_strlen( $text ) > 160 ) {
				$text = rtrim( mb_substr( $text, 0, 154 ), ' ,.;:' ) . '…';
			}
			return array(
				'text' => $text,
				'ai'   => true,
			);
		}
		return array(
			'text' => $metadesc ? self::first_sentences( $post, 40, 155 ) : self::first_sentences( $post, 35 ),
			'ai'   => false,
		);
	}

	/**
	 * Apply a fix that the owner chose.
	 *
	 * @param int   $post_id Post.
	 * @param string $fix    Fix key.
	 * @param array $p       Parameters.
	 * @return array|WP_Error
	 */
	public static function apply_fix( $post_id, $fix, $p ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'lkbp_forbidden', __( 'You cannot edit this post.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
		}
		$content = (string) $post->post_content;
		$log     = array( 'fix' => $fix );
		switch ( $fix ) {
			case 'image':
				$img = absint( isset( $p['image_id'] ) ? $p['image_id'] : 0 );
				if ( ! $img || ! wp_attachment_is_image( $img ) ) {
					return new WP_Error( 'lkbp_image', __( 'Choose an image.', 'lekhana-blogger-pro' ) );
				}
				set_post_thumbnail( $post_id, $img );
				$log['image'] = $img;
				break;

			case 'excerpt':
				$text = sanitize_textarea_field( isset( $p['text'] ) ? (string) $p['text'] : '' );
				if ( '' === $text ) {
					return new WP_Error( 'lkbp_text', __( 'The excerpt is empty.', 'lekhana-blogger-pro' ) );
				}
				$r = wp_update_post(
					array(
						'ID'           => $post_id,
						'post_excerpt' => $text,
					),
					true
				);
				if ( is_wp_error( $r ) ) {
					return $r;
				}
				break;

			case 'metadesc':
				$text = sanitize_textarea_field( isset( $p['text'] ) ? (string) $p['text'] : '' );
				if ( '' === $text ) {
					return new WP_Error( 'lkbp_text', __( 'The description is empty.', 'lekhana-blogger-pro' ) );
				}
				if ( 'aioseo' === self::seo_plugin() ) {
					return new WP_Error( 'lkbp_aioseo', __( 'All in One SEO keeps descriptions in its own storage. Paste the text into its box in the post editor.', 'lekhana-blogger-pro' ) );
				}
				update_post_meta( $post_id, self::metadesc_key(), $text );
				$log['field'] = self::metadesc_key();
				break;

			case 'factcheck':
				update_post_meta( $post_id, '_lekhana_fact_checked', current_time( 'Y-m-d' ) );
				break;

			case 'heading':
				$new = (string) preg_replace_callback(
					'/<!-- wp:heading (\{.*?\}) -->/s',
					static function ( $m ) {
						$attrs = json_decode( $m[1], true );
						if ( ! is_array( $attrs ) || ! isset( $attrs['level'] ) || 1 !== (int) $attrs['level'] ) {
							return $m[0];
						}
						unset( $attrs['level'] );
						return $attrs ? '<!-- wp:heading ' . serialize_block_attributes( $attrs ) . ' -->' : '<!-- wp:heading -->';
					},
					$content
				);
				$new = preg_replace( '/<h1(\s[^>]*)?>(.*?)<\/h1>/is', '<h2$1>$2</h2>', $new );
				$r   = self::save_content( $post_id, $new );
				if ( is_wp_error( $r ) ) {
					return $r;
				}
				break;

			case 'alt':
				$alts   = isset( $p['alts'] ) && is_array( $p['alts'] ) ? $p['alts'] : array();
				$media  = ! empty( $p['media'] );
				$proc   = new WP_HTML_Tag_Processor( $content );
				$i      = 0;
				$change = false;
				while ( $proc->next_tag( 'img' ) ) {
					if ( isset( $alts[ $i ] ) ) {
						$alt = sanitize_text_field( (string) $alts[ $i ] );
						$proc->set_attribute( 'alt', $alt );
						$change = true;
						if ( $media && '' !== $alt && preg_match( '/wp-image-(\d+)/', (string) $proc->get_attribute( 'class' ), $m ) && current_user_can( 'edit_post', (int) $m[1] ) && '' === (string) get_post_meta( (int) $m[1], '_wp_attachment_image_alt', true ) ) {
							update_post_meta( (int) $m[1], '_wp_attachment_image_alt', $alt );
						}
					}
					++$i;
				}
				if ( isset( $alts['-1'] ) || isset( $alts[-1] ) ) {
					$thumb = (int) get_post_thumbnail_id( $post_id );
					if ( $thumb && current_user_can( 'edit_post', $thumb ) ) {
						update_post_meta( $thumb, '_wp_attachment_image_alt', sanitize_text_field( (string) ( isset( $alts[-1] ) ? $alts[-1] : $alts['-1'] ) ) );
					}
				}
				if ( $change ) {
					$r = self::save_content( $post_id, $proc->get_updated_html() );
					if ( is_wp_error( $r ) ) {
						return $r;
					}
				}
				break;

			case 'link':
				$target = absint( isset( $p['target'] ) ? $p['target'] : 0 );
				if ( ! $target || 'publish' !== get_post_status( $target ) ) {
					return new WP_Error( 'lkbp_target', __( 'Choose a published article to link to.', 'lekhana-blogger-pro' ) );
				}
				$new = self::insert_link( $content, $target, $post_id );
				$r   = self::save_content( $post_id, $new['content'] );
				if ( is_wp_error( $r ) ) {
					return $r;
				}
				$log['target'] = $target;
				$log['how']    = $new['how'];
				break;

			case 'replace_link':
			case 'unlink':
				$old = isset( $p['url'] ) ? (string) $p['url'] : '';
				if ( '' === $old ) {
					return new WP_Error( 'lkbp_url', __( 'Which link?', 'lekhana-blogger-pro' ) );
				}
				if ( 'unlink' === $fix ) {
					$new = self::unlink( $content, $old );
				} else {
					$to = ! empty( $p['target'] ) ? get_permalink( absint( $p['target'] ) ) : esc_url_raw( isset( $p['new_url'] ) ? (string) $p['new_url'] : '' );
					if ( ! $to ) {
						return new WP_Error( 'lkbp_url', __( 'Enter the new address or choose an article.', 'lekhana-blogger-pro' ) );
					}
					$new = self::replace_href( $content, $old, $to );
				}
				if ( $new === $content ) {
					return new WP_Error( 'lkbp_url', __( 'That link was not found in the text any more.', 'lekhana-blogger-pro' ) );
				}
				$r = self::save_content( $post_id, $new );
				if ( is_wp_error( $r ) ) {
					return $r;
				}
				if ( class_exists( 'Lekhana_Install' ) ) {
					global $wpdb;
					$wpdb->delete( Lekhana_Install::table( 'links' ), array( 'post_id' => $post_id, 'url_hash' => md5( $old ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The link is gone; the link checker re-adds the new one when the post is saved.
				}
				$log['url'] = $old;
				break;

			case 'category':
				$cat = absint( isset( $p['category'] ) ? $p['category'] : 0 );
				if ( ! $cat || ! term_exists( $cat, 'category' ) ) {
					return new WP_Error( 'lkbp_cat', __( 'Choose a category.', 'lekhana-blogger-pro' ) );
				}
				$cats = array_diff( wp_get_post_categories( $post_id ), array( (int) get_option( 'default_category' ) ) );
				wp_set_post_categories( $post_id, array_merge( $cats, array( $cat ) ) );
				$log['category'] = $cat;
				break;

			case 'ignore':
			case 'unignore':
				$key     = sanitize_key( isset( $p['issue'] ) ? (string) $p['issue'] : '' );
				$ignored = (array) get_post_meta( $post_id, '_lkbp_ignored', true );
				$ignored = 'ignore' === $fix ? array_values( array_unique( array_merge( $ignored, array( $key ) ) ) ) : array_values( array_diff( $ignored, array( $key ) ) );
				update_post_meta( $post_id, '_lkbp_ignored', array_filter( $ignored ) );
				break;

			default:
				return new WP_Error( 'lkbp_fix', __( 'Unknown fix.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $fix, array( 'ignore', 'unignore' ), true ) && class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $post_id, 'monitor_fix', $log );
		}
		clean_post_cache( $post_id );
		return array(
			'issues' => self::refresh( $post_id ),
		);
	}

	/**
	 * Save new content.
	 *
	 * @param int    $post_id Post.
	 * @param string $content Content.
	 * @return int|WP_Error
	 */
	private static function save_content( $post_id, $content ) {
		return wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => wp_slash( $content ),
			),
			true
		);
	}

	/**
	 * Link words in the text to another article (or add a "Read also" line at the end).
	 *
	 * @param string $content Content.
	 * @param int    $target  Target post.
	 * @param int    $source  The post being edited (for better link words).
	 * @return array content, how (anchor|appended), phrase.
	 */
	public static function insert_link( $content, $target, $source = 0 ) {
		$url    = get_permalink( $target );
		$anchor = self::find_anchor( $content, $target, $source );
		if ( $anchor ) {
			$parts = preg_split( '/(<[^>]+>)/', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
			$seg   = $parts[ $anchor['segment'] ];
			$len   = strlen( $anchor['phrase'] );
			$parts[ $anchor['segment'] ] = substr( $seg, 0, $anchor['offset'] ) . '<a href="' . esc_url( $url ) . '">' . $anchor['phrase'] . '</a>' . substr( $seg, $anchor['offset'] + $len );
			return array(
				'content' => implode( '', $parts ),
				'how'     => 'anchor',
				'phrase'  => $anchor['phrase'],
			);
		}
		$label = (string) apply_filters( 'lekhana_string', __( 'Read also:', 'lekhana-blogger-pro' ), 'lkbp_read_also' );
		$p     = '<p>' . esc_html( $label ) . ' <a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $target ) ) . '</a></p>';
		$html  = has_blocks( $content ) ? "\n\n<!-- wp:paragraph -->\n" . $p . "\n<!-- /wp:paragraph -->" : "\n\n" . $p;
		return array(
			'content' => rtrim( $content ) . $html,
			'how'     => 'appended',
			'phrase'  => '',
		);
	}

	/**
	 * Change a link's address everywhere in the content.
	 *
	 * @param string $content Content.
	 * @param string $old     Old URL.
	 * @param string $new     New URL.
	 * @return string
	 */
	public static function replace_href( $content, $old, $new ) {
		$proc = new WP_HTML_Tag_Processor( $content );
		$hit  = false;
		while ( $proc->next_tag( 'a' ) ) {
			$href = (string) $proc->get_attribute( 'href' );
			if ( html_entity_decode( $href ) === $old || $href === $old ) {
				$proc->set_attribute( 'href', $new );
				$hit = true;
			}
		}
		return $hit ? $proc->get_updated_html() : $content;
	}

	/**
	 * Remove links to a URL but keep their text.
	 *
	 * @param string $content Content.
	 * @param string $url     URL.
	 * @return string
	 */
	public static function unlink( $content, $url ) {
		return (string) preg_replace_callback(
			'/<a\s[^>]*href=("|\')([^"\']*)\1[^>]*>(.*?)<\/a>/is',
			static function ( $m ) use ( $url ) {
				return html_entity_decode( $m[2] ) === $url || $m[2] === $url ? $m[3] : $m[0];
			},
			$content
		);
	}

	/* ------------------------------------------------------------------
	 * Front end: own meta description and Article schema (only without an SEO plugin).
	 * ------------------------------------------------------------------ */

	/**
	 * Print the meta description and Article schema when no SEO plugin does it.
	 */
	public static function head() {
		if ( ! is_singular( LKBP_Topics::types() ) ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		if ( '' === self::seo_plugin() ) {
			$desc = trim( (string) get_post_meta( $post->ID, '_lkbp_metadesc', true ) );
			if ( '' !== $desc ) {
				echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
			}
		}
		if ( self::settings()['schema'] && ! self::seo_schema() ) {
			echo '<script type="application/ld+json" class="lkbp-schema">' . wp_json_encode( self::article_schema( $post ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
		}
	}

	/**
	 * Article schema of a post.
	 *
	 * @param WP_Post $post Post.
	 * @return array
	 */
	public static function article_schema( $post ) {
		$author = get_userdata( $post->post_author );
		$data   = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'BlogPosting',
			'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => get_permalink( $post ),
			),
			'datePublished'    => get_post_time( 'c', true, $post ),
			'dateModified'     => get_post_modified_time( 'c', true, $post ),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			),
		);
		$desc = self::metadesc( $post->ID );
		if ( '' === $desc ) {
			$desc = '' !== $post->post_excerpt ? $post->post_excerpt : self::first_sentences( $post, 35, 200 );
		}
		if ( '' !== $desc ) {
			$data['description'] = wp_strip_all_tags( $desc );
		}
		if ( $author ) {
			$data['author'] = array(
				'@type' => 'Person',
				'name'  => $author->display_name,
				'url'   => get_author_posts_url( $author->ID ),
			);
		}
		$logo = get_theme_mod( 'custom_logo' );
		if ( $logo ) {
			$data['publisher']['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => wp_get_attachment_image_url( $logo, 'full' ),
			);
		}
		if ( has_post_thumbnail( $post ) ) {
			$data['image'] = wp_get_attachment_image_url( get_post_thumbnail_id( $post ), 'full' );
		}
		$data['wordCount'] = self::words( $post );
		/**
		 * Article schema printed by Lekhana Blogger Pro.
		 *
		 * @param array   $data Schema.
		 * @param WP_Post $post Post.
		 */
		return (array) apply_filters( 'lkbp_article_schema', $data, $post );
	}

	/* ------------------------------------------------------------------
	 * Free plugin's health checks.
	 * ------------------------------------------------------------------ */

	/**
	 * Pro checks that the free Health module does not make itself (its own keys cover images,
	 * excerpts, descriptions, alt text, length, links, categories and age).
	 *
	 * @return array
	 */
	public static function health_keys() {
		return array( 'heading', 'duplicate_title', 'no_author_info' );
	}

	/**
	 * Register the Pro checks as Health issue types: key => [label, severity, how to fix].
	 *
	 * @param array $types Types.
	 * @return array
	 */
	public static function health_types( $types ) {
		if ( ! is_array( $types ) ) {
			return $types;
		}
		$mine = self::types();
		foreach ( self::health_keys() as $k ) {
			if ( isset( $mine[ $k ] ) && ! isset( $types[ 'lkbp_' . $k ] ) ) {
				$types[ 'lkbp_' . $k ] = array( $mine[ $k ][0], $mine[ $k ][1], $mine[ $k ][4] );
			}
		}
		return $types;
	}

	/**
	 * Report the Pro checks of a post to the free Health module ("lekhana_health_checks").
	 *
	 * @param array   $issues  Issues: key => [l => label, s => severity].
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function health_checks( $issues, $post = null ) {
		if ( ! is_array( $issues ) || ! $post instanceof WP_Post ) {
			return $issues;
		}
		$types   = self::types();
		$ignored = (array) get_post_meta( $post->ID, '_lkbp_ignored', true );
		$found   = self::check( $post );
		foreach ( self::health_keys() as $k ) {
			if ( isset( $found[ $k ], $types[ $k ] ) && ! in_array( $k, $ignored, true ) ) {
				$issues[ 'lkbp_' . $k ] = array(
					'l' => $types[ $k ][0],
					's' => $types[ $k ][1],
				);
			}
		}
		return $issues;
	}

	/* ------------------------------------------------------------------
	 * Admin.
	 * ------------------------------------------------------------------ */

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-monitor', __( 'Content monitor', 'lekhana-blogger-pro' ), __( 'Content monitor', 'lekhana-blogger-pro' ), '', array( __CLASS__, 'render' ), 41 );
	}

	/**
	 * Assets.
	 */
	public static function admin_assets() {
		if ( class_exists( 'Lekhana_Admin' ) && Lekhana_Admin::is_screen( array( 'lekhana-monitor' ) ) ) {
			wp_enqueue_media();
			$types = array();
			foreach ( self::types() as $k => $t ) {
				$types[ $k ] = array(
					'label'    => $t[0],
					'severity' => $t[1],
					'problem'  => $t[2],
					'impact'   => $t[3],
					'fix'      => $t[4],
				);
			}
			LKBP_Topics::enqueue( array( 'issueTypes' => $types ) );
		}
	}

	/**
	 * Print the Content monitor screen.
	 */
	public static function render() {
		$counts = self::counts();
		$types  = self::types();
		$last   = (int) get_option( 'lkbp_monitor_last' );
		$schema = self::schema_source();
		$issue  = isset( $_GET['issue'] ) ? sanitize_key( wp_unslash( $_GET['issue'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Filter only.
		$open   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Opens one post's details.
		$seo    = self::seo_plugin();
		?>
		<div class="wrap lekhana-wrap lkbp-intel" data-lkbp-screen="monitor" data-issue="<?php echo esc_attr( $issue ); ?>" data-open-post="<?php echo esc_attr( (string) $open ); ?>">
			<?php
			Lekhana_Admin::header(
				__( 'Content monitor', 'lekhana-blogger-pro' ),
				__( 'Problems in your articles, why they matter, and how to fix them. Nothing changes until you click a fix.', 'lekhana-blogger-pro' ),
				'<button type="button" class="button button-primary" data-lkbp-run="monitor/scan">' . esc_html__( 'Check all posts now', 'lekhana-blogger-pro' ) . '</button>'
			);
			?>
			<div class="lkbp-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><p class="lkbp-progress__text lekhana-muted"></p></div>
			<div class="lkbp-issue-grid">
				<button type="button" class="lkbp-issue-tile<?php echo '' === $issue ? ' is-active' : ''; ?>" data-issue="">
					<span class="lkbp-issue-tile__n"><?php echo esc_html( number_format_i18n( array_sum( $counts ) ) ); ?></span>
					<span class="lkbp-issue-tile__label"><?php esc_html_e( 'All issues', 'lekhana-blogger-pro' ); ?></span>
				</button>
				<?php foreach ( $types as $k => $t ) : ?>
					<button type="button" class="lkbp-issue-tile lkbp-sev-<?php echo esc_attr( $t[1] ); ?><?php echo $issue === $k ? ' is-active' : ''; ?><?php echo empty( $counts[ $k ] ) ? ' is-zero' : ''; ?>" data-issue="<?php echo esc_attr( $k ); ?>">
						<span class="lkbp-issue-tile__n"><?php echo esc_html( number_format_i18n( isset( $counts[ $k ] ) ? $counts[ $k ] : 0 ) ); ?></span>
						<span class="lkbp-issue-tile__label"><?php echo esc_html( $t[0] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="lekhana-card lekhana-card--flush">
				<div class="lekhana-toolbar lkbp-toolbar">
					<input type="search" id="lkbp-monitor-search" placeholder="<?php esc_attr_e( 'Search titles…', 'lekhana-blogger-pro' ); ?>" />
					<select id="lkbp-monitor-status">
						<option value=""><?php esc_html_e( 'Published and drafts', 'lekhana-blogger-pro' ); ?></option>
						<option value="publish"><?php esc_html_e( 'Published only', 'lekhana-blogger-pro' ); ?></option>
						<option value="draft"><?php esc_html_e( 'Drafts only', 'lekhana-blogger-pro' ); ?></option>
					</select>
					<span class="lekhana-muted lkbp-last">
						<?php
						echo $last
							/* translators: %s: time ago. */
							? esc_html( sprintf( __( 'Last full check %s ago. Posts are rechecked when saved and every day.', 'lekhana-blogger-pro' ), human_time_diff( $last ) ) )
							: esc_html__( 'Posts are checked when saved and every day. Click "Check all posts now" for a full check.', 'lekhana-blogger-pro' );
						?>
					</span>
				</div>
				<div id="lkbp-monitor-list"><p class="lekhana-empty"><span class="lekhana-spinner"></span></p></div>
			</div>
			<div class="lekhana-grid lekhana-grid--2">
				<div class="lekhana-card">
					<h2><?php esc_html_e( 'Structured data (schema)', 'lekhana-blogger-pro' ); ?></h2>
					<p>
						<?php
						/* translators: %s: where structured data comes from. */
						echo esc_html( sprintf( __( 'Article schema: %s.', 'lekhana-blogger-pro' ), $schema['label'] ) );
						?>
					</p>
					<?php if ( 'plugin' !== $schema['source'] && current_user_can( 'manage_options' ) ) : ?>
						<label><input type="checkbox" id="lkbp-schema-toggle" <?php checked( 'lekhana' === $schema['source'] ); ?> /> <?php esc_html_e( 'Add Article schema to my articles (title, author, dates, image, description)', 'lekhana-blogger-pro' ); ?></label>
						<p class="lekhana-help"><?php esc_html_e( 'Only turn this on if no other plugin or your theme already adds it – two copies can confuse search engines.', 'lekhana-blogger-pro' ); ?> <button type="button" class="button-link" id="lkbp-schema-probe"><?php esc_html_e( 'Check an article now', 'lekhana-blogger-pro' ); ?></button></p>
					<?php endif; ?>
				</div>
				<div class="lekhana-card">
					<h2><?php esc_html_e( 'Meta descriptions', 'lekhana-blogger-pro' ); ?></h2>
					<p>
						<?php
						if ( $seo ) {
							/* translators: %s: SEO plugin name. */
							echo esc_html( sprintf( __( 'Descriptions are read from and saved to %s.', 'lekhana-blogger-pro' ), self::seo_name( $seo ) ) );
						} else {
							esc_html_e( 'No SEO plugin is active, so descriptions you save here are printed by Lekhana Blogger Pro in the page head.', 'lekhana-blogger-pro' );
						}
						?>
					</p>
					<p class="lekhana-help"><?php echo class_exists( 'LKBP_AI' ) && LKBP_AI::ready() ? esc_html__( 'AI is set up: drafts for excerpts and descriptions are written by your AI service. You always see and edit the text before it is saved.', 'lekhana-blogger-pro' ) : esc_html__( 'Drafts for excerpts and descriptions use the first sentences of the article. Add an AI key in Settings for better drafts.', 'lekhana-blogger-pro' ); ?></p>
				</div>
			</div>
			<?php LKBP_Topics::modal(); ?>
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
			'/monitor/list',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => array( __CLASS__, 'rest_list' ),
			)
		);
		register_rest_route(
			$ns,
			'/monitor/scan',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => static function ( WP_REST_Request $r ) {
					return self::scan_step( (bool) $r->get_param( 'restart' ) );
				},
			)
		);
		$post_can = static function ( WP_REST_Request $r ) {
			return current_user_can( 'edit_post', (int) $r['id'] );
		};
		register_rest_route(
			$ns,
			'/monitor/post/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $post_can,
					'callback'            => array( __CLASS__, 'rest_post' ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $post_can,
					'callback'            => static function ( WP_REST_Request $r ) {
						$res = self::apply_fix( (int) $r['id'], sanitize_key( (string) $r->get_param( 'fix' ) ), (array) $r->get_json_params() );
						if ( is_wp_error( $res ) ) {
							return $res;
						}
						return self::rest_post( $r );
					},
				),
			)
		);
		register_rest_route(
			$ns,
			'/monitor/post/(?P<id>\d+)/generate',
			array(
				'methods'             => 'POST',
				'permission_callback' => $post_can,
				'callback'            => static function ( WP_REST_Request $r ) {
					$what = 'metadesc' === $r->get_param( 'what' ) ? 'metadesc' : 'excerpt';
					return self::generate( get_post( (int) $r['id'] ), $what, (bool) $r->get_param( 'ai' ) );
				},
			)
		);
		register_rest_route(
			$ns,
			'/monitor/media',
			array(
				'methods'             => 'GET',
				'permission_callback' => static function () {
					return current_user_can( 'upload_files' );
				},
				'callback'            => static function ( WP_REST_Request $r ) {
					$q   = get_posts(
						array(
							'post_type'      => 'attachment',
							'post_mime_type' => 'image',
							'post_status'    => 'inherit',
							's'              => sanitize_text_field( (string) $r->get_param( 'search' ) ),
							'posts_per_page' => 24,
						)
					);
					$out = array();
					foreach ( $q as $a ) {
						$out[] = array(
							'id'    => $a->ID,
							'thumb' => wp_get_attachment_image_url( $a->ID, 'thumbnail' ),
							'title' => $a->post_title,
						);
					}
					return $out;
				},
			)
		);
		register_rest_route(
			$ns,
			'/monitor/find',
			array(
				'methods'             => 'GET',
				'permission_callback' => $can,
				'callback'            => static function ( WP_REST_Request $r ) {
					$q   = get_posts(
						array(
							'post_type'      => LKBP_Topics::types(),
							'post_status'    => 'publish',
							's'              => sanitize_text_field( (string) $r->get_param( 'search' ) ),
							'posts_per_page' => 10,
						)
					);
					$out = array();
					foreach ( $q as $p ) {
						$out[] = array(
							'id'    => $p->ID,
							'title' => get_the_title( $p ),
							'url'   => get_permalink( $p ),
						);
					}
					return $out;
				},
			)
		);
		register_rest_route(
			$ns,
			'/monitor/schema',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => static function ( WP_REST_Request $r ) {
					if ( $r->get_param( 'probe' ) ) {
						$res = self::probe_schema();
						return array(
							'probe'  => $res,
							'source' => self::schema_source(),
						);
					}
					$s           = self::settings();
					$s['schema'] = $r->get_param( 'on' ) ? 1 : 0;
					update_option( self::OPTION, $s, false );
					return array( 'source' => self::schema_source() );
				},
			)
		);
	}

	/**
	 * List of posts with issues.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_list( WP_REST_Request $r ) {
		$issue  = sanitize_key( (string) $r->get_param( 'issue' ) );
		$page   = max( 1, absint( $r->get_param( 'page' ) ) );
		$status = sanitize_key( (string) $r->get_param( 'status' ) );
		$args   = array(
			'post_type'      => LKBP_Topics::types(),
			'post_status'    => in_array( $status, array( 'publish', 'draft' ), true ) ? $status : array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => 20,
			'paged'          => $page,
			's'              => sanitize_text_field( (string) $r->get_param( 'search' ) ),
			'meta_key'       => '_lkbp_issues_n', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin list sorted by number of issues.
			'orderby'        => array(
				'meta_value_num' => 'DESC',
				'date'           => 'DESC',
			),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin list filtered by issue.
				array(
					'key'     => '_lkbp_issues',
					'value'   => '' === $issue ? ',' : ',' . $issue . ',',
					'compare' => 'LIKE',
				),
			),
		);
		if ( '' === $args['s'] ) {
			unset( $args['s'] );
		}
		$q     = new WP_Query( $args );
		$types = self::types();
		$rows  = array();
		foreach ( $q->posts as $p ) {
			$keys   = array_values( array_filter( explode( ',', (string) get_post_meta( $p->ID, '_lkbp_issues', true ) ) ) );
			$rows[] = array(
				'id'     => $p->ID,
				'title'  => '' !== $p->post_title ? $p->post_title : __( '(no title)', 'lekhana-blogger-pro' ),
				'status' => get_post_status_object( $p->post_status ) ? get_post_status_object( $p->post_status )->label : $p->post_status,
				'date'   => get_the_date( '', $p ),
				'edit'   => get_edit_post_link( $p->ID, 'raw' ),
				'url'    => get_permalink( $p ),
				'issues' => array_values(
					array_filter(
						array_map(
							static function ( $k ) use ( $types ) {
								return isset( $types[ $k ] ) ? array(
									'key'      => $k,
									'label'    => $types[ $k ][0],
									'severity' => $types[ $k ][1],
								) : null;
							},
							$keys
						)
					)
				),
			);
		}
		return array(
			'rows'  => $rows,
			'total' => (int) $q->found_posts,
			'pages' => (int) $q->max_num_pages,
			'page'  => $page,
		);
	}

	/**
	 * One post with full issue details.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_post( WP_REST_Request $r ) {
		$post = get_post( (int) $r['id'] );
		if ( ! $post ) {
			return new WP_Error( 'lkbp_post', __( 'Post not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		$ignored = array_values( array_filter( (array) get_post_meta( $post->ID, '_lkbp_ignored', true ) ) );
		$issues  = self::check( $post, true );
		self::refresh( $post->ID );
		$out = array();
		foreach ( $issues as $k => $d ) {
			$out[] = array(
				'key'     => $k,
				'ignored' => in_array( $k, $ignored, true ),
				'data'    => $d,
			);
		}
		return array(
			'id'       => $post->ID,
			'title'    => get_the_title( $post ),
			'edit'     => get_edit_post_link( $post->ID, 'raw' ),
			'url'      => get_permalink( $post ),
			'words'    => self::words( $post ),
			'excerpt'  => $post->post_excerpt,
			'metadesc' => self::metadesc( $post->ID ),
			'issues'   => $out,
		);
	}
}
