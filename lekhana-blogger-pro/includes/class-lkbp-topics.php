<?php
/**
 * Content relationship discovery: finds which articles talk about the same topic.
 *
 * How it works, in plain words:
 * 1. Each article is turned into a list of its important words (title words count most, then headings,
 *    then the text), with common words ("the", "and", "der", "les"…) left out.
 * 2. Words used in almost every article are worth little; words shared by only a few articles are worth a lot
 *    (TF-IDF). Two articles are similar when they share many valuable words (cosine similarity).
 * 3. Similar articles are grouped into topics. Each topic gets a name from its strongest words.
 *
 * Data: post meta _lkbp_index (words of one article), _lkbp_related (most similar articles: id => score),
 * tables lkbp_topic_names (id, label, keywords, pillar_id) and lkbp_topics (id, post_id, topic_id, score).
 *
 * Other modules use: LKBP_Topics::related( $post_id ), ::topic_of( $post_id ), ::tokens( $text ),
 * ::index_of( $post_id ), ::table( $name ), ::enqueue().
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Topics.
 */
class LKBP_Topics {

	const INDEX_VERSION = 4;
	const JOB           = 'lkbp_topics_job';
	const LAST          = 'lkbp_topics_last';
	const BOXES         = 'lkbp_topic_boxes';
	const MAX_POSTS     = 3000;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'lkbp_daily', array( __CLASS__, 'cron' ), 20 );
		add_filter( 'the_content', array( __CLASS__, 'content_box' ), 30 );
		add_filter( 'lekhana_article_parts', array( __CLASS__, 'article_parts' ) );
		add_action( 'init', array( __CLASS__, 'shortcode' ) );
		add_action( 'deleted_post', array( __CLASS__, 'forget_post' ) );
	}

	/* ------------------------------------------------------------------
	 * Shared helpers (used by every Intelligence module).
	 * ------------------------------------------------------------------ */

	/**
	 * Full table name of a Blogger Pro table.
	 *
	 * @param string $name topics, topic_names, gsc, cannibal, views, snapshots.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		if ( class_exists( 'LKBP_Install' ) && method_exists( 'LKBP_Install', 'table' ) ) {
			return LKBP_Install::table( $name );
		}
		return $wpdb->prefix . 'lkbp_' . $name;
	}

	/**
	 * Does a Blogger Pro table exist yet? (The install module creates them.)
	 *
	 * @param string $name Short name.
	 * @return bool
	 */
	public static function table_ready( $name ) {
		static $cache = array();
		if ( ! isset( $cache[ $name ] ) ) {
			global $wpdb;
			$table          = self::table( $name );
			$cache[ $name ] = $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema check.
		}
		return $cache[ $name ];
	}

	/**
	 * Post types Lekhana covers.
	 *
	 * @return string[]
	 */
	public static function types() {
		return class_exists( 'Lekhana_Settings' ) ? Lekhana_Settings::post_types() : array( 'post' );
	}

	/**
	 * Capability for the Intelligence screens.
	 *
	 * @return string
	 */
	public static function cap() {
		return class_exists( 'Lekhana_Admin' ) ? Lekhana_Admin::cap() : 'edit_others_posts';
	}

	/**
	 * Load the shared Intelligence assets (intel.css / intel.js).
	 *
	 * @param array $data Extra data for the script (merged into window.lkbpIntel).
	 */
	public static function enqueue( $data = array() ) {
		wp_enqueue_style( 'lkbp-intel', LKBP_URL . 'assets/css/intel.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/intel.css' ) );
		wp_enqueue_script( 'lkbp-intel', LKBP_URL . 'assets/js/intel.js', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/js/intel.js' ), true );
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		wp_localize_script(
			'lkbp-intel',
			'lkbpIntel',
			array_merge(
				array(
					'rest'  => esc_url_raw( rest_url( 'lkbp/v1/' ) ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
					'ai'    => class_exists( 'LKBP_AI' ) && LKBP_AI::ready(),
					'L'     => self::js_strings(),
					'i18n'  => array(
						'working'  => __( 'Working…', 'lekhana-blogger-pro' ),
						'done'     => __( 'Done.', 'lekhana-blogger-pro' ),
						'saved'    => __( 'Saved.', 'lekhana-blogger-pro' ),
						'failed'   => __( 'That did not work:', 'lekhana-blogger-pro' ),
						'confirm'  => __( 'Are you sure?', 'lekhana-blogger-pro' ),
						'nothing'  => __( 'Nothing to show here.', 'lekhana-blogger-pro' ),
						'close'    => __( 'Close', 'lekhana-blogger-pro' ),
						'loading'  => __( 'Loading…', 'lekhana-blogger-pro' ),
						'editPost' => __( 'Edit post', 'lekhana-blogger-pro' ),
						'view'     => __( 'View', 'lekhana-blogger-pro' ),
					),
				),
				$data
			)
		);
	}

	/**
	 * Texts used by intel.js (translatable).
	 *
	 * @return array
	 */
	public static function js_strings() {
		return array(
			'allGood' => __( 'No issues found. Click "Check all posts now" if you have not run a full check yet.', 'lekhana-blogger-pro' ),
			'post' => __( 'Post', 'lekhana-blogger-pro' ),
			'issues' => __( 'Issues', 'lekhana-blogger-pro' ),
			'review' => __( 'Review & fix', 'lekhana-blogger-pro' ),
			'fromContent' => __( 'Images used in this article:', 'lekhana-blogger-pro' ),
			'noImages' => __( 'The article has no images of its own. Pick one from the media library.', 'lekhana-blogger-pro' ),
			'library' => __( 'Choose from media library…', 'lekhana-blogger-pro' ),
			'setImage' => __( 'Set as featured image', 'lekhana-blogger-pro' ),
			'savedIn' => __( 'Saved in:', 'lekhana-blogger-pro' ),
			'draft' => __( 'Draft from the first sentences', 'lekhana-blogger-pro' ),
			'draftAi' => __( 'Draft with AI', 'lekhana-blogger-pro' ),
			'save' => __( 'Save', 'lekhana-blogger-pro' ),
			'words' => __( 'Words:', 'lekhana-blogger-pro' ),
			'goal' => __( 'complete articles have', 'lekhana-blogger-pro' ),
			'lastTouched' => __( 'Days since last update or fact-check:', 'lekhana-blogger-pro' ),
			'oldYear' => __( 'old year in the title:', 'lekhana-blogger-pro' ),
			'factcheck' => __( 'I reviewed it: mark as fact-checked today', 'lekhana-blogger-pro' ),
			'noConnect' => __( 'no connection', 'lekhana-blogger-pro' ),
			'probably' => __( 'Probably meant:', 'lekhana-blogger-pro' ),
			'useThis' => __( 'Link here instead', 'lekhana-blogger-pro' ),
			'findPost' => __( 'Search for the right article…', 'lekhana-blogger-pro' ),
			'replace' => __( 'Replace address', 'lekhana-blogger-pro' ),
			'unlink' => __( 'Remove the link, keep the text', 'lekhana-blogger-pro' ),
			'h1count' => __( 'H1 headings inside the text:', 'lekhana-blogger-pro' ),
			'toH2' => __( 'Change them to H2', 'lekhana-blogger-pro' ),
			'noTitle' => __( 'The article has no title.', 'lekhana-blogger-pro' ),
			'featured' => __( 'Featured image', 'lekhana-blogger-pro' ),
			'describe' => __( 'Describe the image…', 'lekhana-blogger-pro' ),
			'mediaToo' => __( 'Also save as the image\'s alt text in the media library (when it has none)', 'lekhana-blogger-pro' ),
			'saveAlt' => __( 'Save alt texts', 'lekhana-blogger-pro' ),
			'wouldLink' => __( 'We would link the words', 'lekhana-blogger-pro' ),
			'inText' => __( 'in:', 'lekhana-blogger-pro' ),
			'appendLine' => __( 'No matching words in the text: we would add a "Read also" line at the end.', 'lekhana-blogger-pro' ),
			'similar' => __( 'similar', 'lekhana-blogger-pro' ),
			'insertLink' => __( 'Insert link', 'lekhana-blogger-pro' ),
			'noRelated' => __( 'No related articles found yet. Run "Find topics now" on the Topics screen first.', 'lekhana-blogger-pro' ),
			'other' => __( 'Another category…', 'lekhana-blogger-pro' ),
			'assign' => __( 'Assign', 'lekhana-blogger-pro' ),
			'overlaps' => __( 'See overlapping articles', 'lekhana-blogger-pro' ),
			'editProfile' => __( 'Edit the author profile', 'lekhana-blogger-pro' ),
			'schemaOn' => __( 'Turn on Article schema', 'lekhana-blogger-pro' ),
			'ignored' => __( 'Ignored', 'lekhana-blogger-pro' ),
			'chooseImage' => __( 'Choose an image', 'lekhana-blogger-pro' ),
			'problem' => __( 'Problem', 'lekhana-blogger-pro' ),
			'impact' => __( 'Why it matters', 'lekhana-blogger-pro' ),
			'fix' => __( 'Suggested fix', 'lekhana-blogger-pro' ),
			'unignore' => __( 'Show this issue again', 'lekhana-blogger-pro' ),
			'ignore' => __( 'Ignore for this post', 'lekhana-blogger-pro' ),
			'wordsShort' => __( 'words', 'lekhana-blogger-pro' ),
			'noIssues' => __( 'No issues left in this post.', 'lekhana-blogger-pro' ),
			'chars' => __( 'characters', 'lekhana-blogger-pro' ),
			'tooLong' => __( 'Google usually cuts after about 155.', 'lekhana-blogger-pro' ),
			'pickImage' => __( 'Pick an image first.', 'lekhana-blogger-pro' ),
			'typeAlt' => __( 'Type at least one description.', 'lekhana-blogger-pro' ),
			'fit' => __( 'How well it fits the topic', 'lekhana-blogger-pro' ),
			'linksIn' => __( 'links to the topic', 'lekhana-blogger-pro' ),
			'noLinksIn' => __( 'no links to the topic', 'lekhana-blogger-pro' ),
			'addRelated' => __( 'Add "Related reading"', 'lekhana-blogger-pro' ),
			'rename' => __( 'Rename', 'lekhana-blogger-pro' ),
			'articles' => __( 'articles', 'lekhana-blogger-pro' ),
			'suggestions' => __( 'Suggestions', 'lekhana-blogger-pro' ),
			'linkThem' => __( 'Link related articles', 'lekhana-blogger-pro' ),
			'unlinkedText' => __( 'of these articles do not link to any other article of the topic. A "Related reading" list at the end of each helps readers and search engines.', 'lekhana-blogger-pro' ),
			'linkAll' => __( 'Add to all articles of the topic', 'lekhana-blogger-pro' ),
			'pillar' => __( 'Pillar article', 'lekhana-blogger-pro' ),
			'createPillar' => __( 'Create a pillar article', 'lekhana-blogger-pro' ),
			'pillarText' => __( 'One overview article that introduces the topic and links to every article in it. We create a draft outline for you to write.', 'lekhana-blogger-pro' ),
			'createDraft' => __( 'Create draft', 'lekhana-blogger-pro' ),
			'createDraftAi' => __( 'Create draft with AI outline', 'lekhana-blogger-pro' ),
			'collection' => __( 'Create a topic collection', 'lekhana-blogger-pro' ),
			'collectionText' => __( 'Group these articles so readers can browse them together.', 'lekhana-blogger-pro' ),
			'createCollection' => __( 'Create collection', 'lekhana-blogger-pro' ),
			'missing' => __( 'Missing supporting topics', 'lekhana-blogger-pro' ),
			'missingText' => __( 'Subjects your articles mention but never cover in their own article.', 'lekhana-blogger-pro' ),
			'findMissing' => __( 'Find them', 'lekhana-blogger-pro' ),
			'findMissingAi' => __( 'Ask AI', 'lekhana-blogger-pro' ),
			'boxLabel' => __( 'Add a related content section', 'lekhana-blogger-pro' ),
			'boxText' => __( 'Show a "More on this topic" box under each of these articles.', 'lekhana-blogger-pro' ),
			'newName' => __( 'New name for this topic:', 'lekhana-blogger-pro' ),
			'confirmLinks' => __( 'Add or refresh a "Related reading" list at the end of every article in this topic?', 'lekhana-blogger-pro' ),
			'pillarReady' => __( 'Pillar draft created', 'lekhana-blogger-pro' ),
			'pillarReadyText' => __( 'A draft with an outline and links to every article of the topic is ready. Nothing is published.', 'lekhana-blogger-pro' ),
			'openDraft' => __( 'Open the draft', 'lekhana-blogger-pro' ),
			'collectionDone' => __( 'Collection created.', 'lekhana-blogger-pro' ),
			'groupMade' => __( 'The articles were added to a new collection.', 'lekhana-blogger-pro' ),
			'tagMade' => __( 'The articles got a new tag with the topic name.', 'lekhana-blogger-pro' ),
			'open' => __( 'Open', 'lekhana-blogger-pro' ),
			'draftIt' => __( 'Create draft', 'lekhana-blogger-pro' ),
			'noMissing' => __( 'Nothing missing found: the subjects mentioned in these articles already have their own articles.', 'lekhana-blogger-pro' ),
			'updated' => __( 'articles updated.', 'lekhana-blogger-pro' ),
			'clicks' => __( 'clicks (28 days)', 'lekhana-blogger-pro' ),
			'keyword' => __( 'focus keyword', 'lekhana-blogger-pro' ),
			'suggestedMain' => __( 'Suggested main article', 'lekhana-blogger-pro' ),
			'noPairs' => __( 'No overlapping articles to review. Good!', 'lekhana-blogger-pro' ),
			'actLink' => __( 'Link them together', 'lekhana-blogger-pro' ),
			'actMerge' => __( 'Merge…', 'lekhana-blogger-pro' ),
			'actRedirect' => __( 'Redirect one…', 'lekhana-blogger-pro' ),
			'actAngle' => __( 'Change the angle…', 'lekhana-blogger-pro' ),
			'actKeep' => __( 'Keep both as they are', 'lekhana-blogger-pro' ),
			'reopen' => __( 'Review again', 'lekhana-blogger-pro' ),
			'whyFlagged' => __( 'Why we flagged them', 'lekhana-blogger-pro' ),
			'mainWhy' => __( 'If you merge or redirect, we suggest keeping the highlighted article because', 'lekhana-blogger-pro' ),
			'confirmLink' => __( 'Add a link from each article to the other? We link matching words in the text, or add a "Read also" line at the end.', 'lekhana-blogger-pro' ),
			'keepNote' => __( 'Optional: why do both stay? (for example "different readers")', 'lekhana-blogger-pro' ),
			'mergeTitle' => __( 'Merge into one article', 'lekhana-blogger-pro' ),
			'mergeText' => __( 'We create a new DRAFT: the main article plus the sections of the other one that it does not have yet. Nothing changes on your site until you publish that draft. When you publish it, it takes over the main article\'s address, the other article\'s address redirects to it (301), and both old articles move to drafts.', 'lekhana-blogger-pro' ),
			'whichMain' => __( 'Main article (its title and address are kept):', 'lekhana-blogger-pro' ),
			'createMerged' => __( 'Create merged draft', 'lekhana-blogger-pro' ),
			'redirectTitle' => __( 'Redirect one article to the other', 'lekhana-blogger-pro' ),
			'redirectText' => __( 'Visitors and search engines that open the redirected article are sent to the one you keep (301 redirect).', 'lekhana-blogger-pro' ),
			'whichKeep' => __( 'Article to keep:', 'lekhana-blogger-pro' ),
			'toDraft' => __( 'Also move the redirected article to drafts', 'lekhana-blogger-pro' ),
			'createRedirect' => __( 'Redirect', 'lekhana-blogger-pro' ),
			'angleTitle' => __( 'Give one article a different angle', 'lekhana-blogger-pro' ),
			'angleText' => __( 'Make the two articles serve different readers or questions, so they stop competing.', 'lekhana-blogger-pro' ),
			'whichChange' => __( 'Article to change:', 'lekhana-blogger-pro' ),
			'anglesAi' => __( 'Suggest angles with AI', 'lekhana-blogger-pro' ),
			'angles' => __( 'Show ideas', 'lekhana-blogger-pro' ),
			'yourPlan' => __( 'Your plan (saved as a note on the article):', 'lekhana-blogger-pro' ),
			'saveAngle' => __( 'Save plan', 'lekhana-blogger-pro' ),
			'mergedReady' => __( 'Merged draft created', 'lekhana-blogger-pro' ),
			'mergedReadyText' => __( 'Review the draft, remove repeated parts, then publish it when you are happy.', 'lekhana-blogger-pro' ),
			'redirDoneRed' => __( 'Redirect added in the Redirection plugin.', 'lekhana-blogger-pro' ),
			'redirDone' => __( 'Redirect added.', 'lekhana-blogger-pro' ),
			'useAngle' => __( 'Use this', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Permission callback for the Intelligence REST routes.
	 *
	 * @return bool
	 */
	public static function can() {
		return current_user_can( self::cap() );
	}

	/**
	 * Plain text of a post (no tags, no shortcodes, entities decoded).
	 *
	 * @param string $html Content.
	 * @return string
	 */
	public static function plain( $html ) {
		$html = preg_replace( '/<!--.*?-->/s', ' ', (string) $html );
		$html = preg_replace( '/<(br|\/p|\/h[1-6]|\/li|\/div|\/td)[^>]*>/i', "$0\n", $html );
		$text = wp_strip_all_tags( strip_shortcodes( $html ) );
		return trim( preg_replace( '/[ \t]+/', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) );
	}

	/**
	 * Headings (h2–h4) of a post's content.
	 *
	 * @param string $html Content.
	 * @return string[]
	 */
	public static function headings( $html ) {
		preg_match_all( '/<h([1-4])[^>]*>(.*?)<\/h\1>/is', (string) $html, $m );
		$out = array();
		foreach ( $m[2] as $h ) {
			$t = trim( html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $t ) {
				$out[] = $t;
			}
		}
		return $out;
	}

	/**
	 * Words to leave out: English plus the most common words of the site's language (Spanish, French,
	 * German, Portuguese, Italian or Dutch); add more with the lkbp_stop_words filter.
	 *
	 * @return array word => true
	 */
	public static function stop_words() {
		static $words = null;
		if ( null !== $words ) {
			return $words;
		}
		$en = 'a about above after again against all almost also although always am among an and another any anyone anything are around as at away back be because been before being below best better between both but by can cannot could did do does doing done down during each either else enough even ever every few find first for from further get gets getting give given go goes going good got great had has have having he her here hers herself him himself his how however i if in into is it its itself just keep know last least less let lets like likely little look lot lots made make makes making many may maybe me might more most much must my myself need needs never new next no nor not nothing now of off often old on once one only or other others our ours ourselves out over own part per perhaps put quite rather really right said same say see seem seems several shall she should show since so some something sometimes still such sure take than that the their theirs them themselves then there these they thing things think this those though through thus to today together too took toward under until up upon us use used uses using usually very via want was way ways we well went were what whatever when where whether which while who whole whom whose why will with within without would yes yet you your yours yourself yourselves able across already ask asked based came come comes cases case even etc example far feel full gave goes guide help how-to include includes including instead kind known large later long main mean means mostly near nearly next note number numbers often per possible pretty probably read real reason simple simply small start step steps tell tells tip tips top try type types usual work works year years day days time times week weeks month months people person post posts article articles blog read reading ultimate complete easy quick learn';
		$es = 'el la los las un una unos unas de del al y o u en con por para como que se su sus es son fue ser era muy mas más pero sin sobre este esta estos estas ese esa eso lo le les ya no si sí también hay entre cuando donde todo todos toda todas otro otra otros nos mi mis tu tus porque desde hasta';
		$fr = 'le la les un une des de du et ou en dans avec pour par sur au aux ce cet cette ces qui que quoi ne pas plus est sont été être avoir a ont il elle ils elles nous vous je tu son sa ses leur leurs mais comme aussi tout tous toute toutes très bien sans entre';
		$de = 'der die das den dem des ein eine einer einem einen eines und oder in im mit für von zu zum zur auf an am aus bei ist sind war waren wird werden sein hat haben nicht auch als wie wenn dass sich es er sie wir ihr ich du sehr noch nur über unter nach vor durch man kann';
		$pt = 'o a os as um uma uns umas de do da dos das e ou em no na nos nas com por para que se seu sua seus suas é são foi ser mais mas não também como muito entre quando onde todo toda todos todas';
		$it = 'il lo la i gli le un uno una di del della dei delle e o in nel nella con per su che non è sono era essere più ma anche come molto tra quando dove tutto tutti';
		$nl = 'de het een en of in op met voor van te aan bij is zijn was waren wordt worden niet ook als dat die dit er zij wij ik je maar nog naar door over';
		// English always (technical words are often English), plus the site's own language.
		$other = array(
			'es' => $es,
			'fr' => $fr,
			'de' => $de,
			'pt' => $pt,
			'it' => $it,
			'nl' => $nl,
		);
		$lang  = substr( get_locale(), 0, 2 );
		$all   = $en . ( isset( $other[ $lang ] ) ? ' ' . $other[ $lang ] : '' );
		$words = array_fill_keys( preg_split( '/\s+/', $all ), true );
		/**
		 * Words left out of topic discovery and duplicate detection.
		 *
		 * @param array $words word => true.
		 */
		$words = (array) apply_filters( 'lkbp_stop_words', $words );
		return $words;
	}

	/**
	 * Is the site in English (light word-ending rules only make sense there)?
	 *
	 * @return bool
	 */
	private static function english() {
		static $en = null;
		if ( null === $en ) {
			$en = 0 === strpos( get_locale(), 'en' );
		}
		return $en;
	}

	/**
	 * Reduce an English word to a simple base form (brewing → brew, plugins → plugin).
	 *
	 * @param string $w Lower-case word.
	 * @return string
	 */
	public static function stem( $w ) {
		if ( ! self::english() ) {
			return $w;
		}
		$len = strlen( $w );
		if ( $len > 4 && 'ies' === substr( $w, -3 ) ) {
			return substr( $w, 0, -3 ) . 'y';
		}
		if ( $len > 5 && 'ing' === substr( $w, -3 ) && strlen( substr( $w, 0, -3 ) ) >= 4 ) {
			$base = substr( $w, 0, -3 );
			// Doubled last letter: "setting" → "set".
			if ( strlen( $base ) > 3 && $base[ strlen( $base ) - 1 ] === $base[ strlen( $base ) - 2 ] && ! in_array( substr( $base, -1 ), array( 'l', 's', 'z' ), true ) ) {
				$base = substr( $base, 0, -1 );
			}
			return $base;
		}
		if ( $len > 3 && 's' === substr( $w, -1 ) && ! in_array( substr( $w, -2 ), array( 'ss', 'us', 'is' ), true ) ) {
			return substr( $w, 0, -1 );
		}
		return $w;
	}

	/**
	 * Split text into words that carry meaning.
	 *
	 * @param string $text   Plain text.
	 * @param array  $disp   Filled with stem => word as written (for labels).
	 * @return string[] Stems in order (stop words removed).
	 */
	public static function tokens( $text, &$disp = null ) {
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $text, 'UTF-8' ) : strtolower( (string) $text );
		$text = str_replace( array( '’', '‘' ), "'", $text );
		preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}\'\-]*/u', $text, $m );
		$stop = self::stop_words();
		$out  = array();
		foreach ( $m[0] as $w ) {
			$w = trim( preg_replace( "/'s$/", '', $w ), "-'" );
			if ( '' === $w || is_numeric( $w ) ) {
				continue;
			}
			// Languages written without spaces: use pairs of characters.
			if ( preg_match( '/[\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}]/u', $w ) ) {
				$chars = preg_split( '//u', $w, -1, PREG_SPLIT_NO_EMPTY );
				for ( $i = 0, $n = count( $chars ) - 1; $i < $n; $i++ ) {
					$out[] = $chars[ $i ] . $chars[ $i + 1 ];
				}
				continue;
			}
			$length = function_exists( 'mb_strlen' ) ? mb_strlen( $w, 'UTF-8' ) : strlen( $w );
			if ( $length < 3 || isset( $stop[ $w ] ) ) {
				continue;
			}
			$s = self::stem( $w );
			if ( isset( $stop[ $s ] ) ) {
				continue;
			}
			// Show the shortest spelling found (run, not running).
			if ( is_array( $disp ) && ( ! isset( $disp[ $s ] ) || strlen( $w ) < strlen( $disp[ $s ] ) ) ) {
				$disp[ $s ] = $w;
			}
			$out[] = $s;
		}
		return $out;
	}

	/**
	 * Pairs of neighbouring words ("wordpress security"), used for short texts (titles, headings).
	 *
	 * @param string[] $tokens Stems.
	 * @return string[]
	 */
	public static function bigrams( $tokens ) {
		$out = array();
		for ( $i = 0, $n = count( $tokens ) - 1; $i < $n; $i++ ) {
			$out[] = $tokens[ $i ] . ' ' . $tokens[ $i + 1 ];
		}
		return $out;
	}

	/**
	 * Build the word index of one post.
	 *
	 * @param WP_Post $post Post.
	 * @return array tf (feature => weight), disp, h (headings), w (words), m (modified), v.
	 */
	public static function build_index( $post ) {
		$disp     = array();
		$title    = self::tokens( $post->post_title, $disp );
		$headings = self::headings( $post->post_content );
		$plain    = self::plain( $post->post_content );
		$body     = self::tokens( $plain, $disp );
		$counts   = array();
		$add      = static function ( $list, $weight ) use ( &$counts ) {
			foreach ( $list as $t ) {
				$counts[ $t ] = ( isset( $counts[ $t ] ) ? $counts[ $t ] : 0 ) + $weight;
			}
		};
		$add( $title, 4 );
		$add( self::bigrams( $title ), 4 );
		foreach ( $headings as $h ) {
			$ht = self::tokens( $h, $disp );
			$add( $ht, 2 );
			$add( self::bigrams( $ht ), 2 );
		}
		$add( $body, 1 );
		$add( self::bigrams( $body ), 0.5 );
		// Categories and tags say what a post is about too.
		foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
			if ( in_array( $tax, array( 'post_format', 'lekhana_group' ), true ) ) {
				continue;
			}
			$terms = get_the_terms( $post, $tax );
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					if ( 'uncategorized' === $term->slug ) {
						continue;
					}
					$tt = self::tokens( $term->name, $disp );
					$add( $tt, 2 );
				}
			}
		}
		$tf = array();
		foreach ( $counts as $t => $c ) {
			$tf[ $t ] = round( 1 + log( $c ), 3 );
		}
		arsort( $tf );
		$tf    = array_slice( $tf, 0, 120, true );
		$keep  = array();
		foreach ( $tf as $t => $unused ) {
			foreach ( explode( ' ', $t ) as $part ) {
				if ( isset( $disp[ $part ] ) ) {
					$keep[ $part ] = $disp[ $part ];
				}
			}
		}
		return array(
			'v'    => self::INDEX_VERSION,
			'tf'   => $tf,
			'disp' => $keep,
			'h'    => array_slice( $headings, 0, 40 ),
			't'    => $title,
			'w'    => count( preg_split( '/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY ) ),
			'm'    => $post->post_modified_gmt,
		);
	}

	/**
	 * Saved index of a post (built now when missing or outdated).
	 *
	 * @param int  $post_id Post.
	 * @param bool $build   Build when missing.
	 * @return array|null
	 */
	public static function index_of( $post_id, $build = true ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}
		$idx = get_post_meta( $post->ID, '_lkbp_index', true );
		if ( is_array( $idx ) && isset( $idx['v'], $idx['m'] ) && self::INDEX_VERSION === (int) $idx['v'] && $idx['m'] === $post->post_modified_gmt ) {
			return $idx;
		}
		if ( ! $build ) {
			return is_array( $idx ) ? $idx : null;
		}
		$idx = self::build_index( $post );
		update_post_meta( $post->ID, '_lkbp_index', $idx );
		return $idx;
	}

	/**
	 * Most similar articles (from the last analysis).
	 *
	 * @param int $post_id Post.
	 * @param int $count   How many.
	 * @return array post_id => similarity (0–1), published posts only.
	 */
	public static function related( $post_id, $count = 5 ) {
		$rel = get_post_meta( $post_id, '_lkbp_related', true );
		$out = array();
		foreach ( is_array( $rel ) ? $rel : array() as $id => $score ) {
			if ( 'publish' === get_post_status( $id ) ) {
				$out[ (int) $id ] = (float) $score;
			}
			if ( count( $out ) >= $count ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Topic of a post.
	 *
	 * @param int $post_id Post.
	 * @return object|null id, label, keywords, pillar_id, score.
	 */
	public static function topic_of( $post_id ) {
		if ( ! self::table_ready( 'topics' ) || ! self::table_ready( 'topic_names' ) ) {
			return null;
		}
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT n.id, n.label, n.keywords, n.pillar_id, t.score FROM %i t JOIN %i n ON n.id = t.topic_id WHERE t.post_id = %d ORDER BY t.score DESC LIMIT 1', self::table( 'topics' ), self::table( 'topic_names' ), $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
	}

	/**
	 * All topics with their posts.
	 *
	 * @return array id => [id, label, keywords[], pillar_id, posts => [post_id => score]]
	 */
	public static function all_topics() {
		if ( ! self::table_ready( 'topics' ) || ! self::table_ready( 'topic_names' ) ) {
			return array();
		}
		global $wpdb;
		$names = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id', self::table( 'topic_names' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, topic_id, score FROM %i ORDER BY score DESC', self::table( 'topics' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		$out   = array();
		foreach ( $names as $n ) {
			$out[ (int) $n->id ] = array(
				'id'        => (int) $n->id,
				'label'     => $n->label,
				'keywords'  => array_filter( array_map( 'trim', explode( ',', (string) $n->keywords ) ) ),
				'pillar_id' => (int) $n->pillar_id,
				'posts'     => array(),
			);
		}
		foreach ( $rows as $r ) {
			if ( isset( $out[ (int) $r->topic_id ] ) ) {
				$out[ (int) $r->topic_id ]['posts'][ (int) $r->post_id ] = (float) $r->score;
			}
		}
		uasort(
			$out,
			static function ( $a, $b ) {
				return count( $b['posts'] ) <=> count( $a['posts'] );
			}
		);
		return $out;
	}

	/* ------------------------------------------------------------------
	 * Analysis job (batched).
	 * ------------------------------------------------------------------ */

	/**
	 * IDs of the posts to analyse (published, newest first, capped).
	 *
	 * @return int[]
	 */
	public static function post_ids() {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'              => self::types(),
					'post_status'            => 'publish',
					'posts_per_page'         => (int) apply_filters( 'lkbp_topics_max_posts', self::MAX_POSTS ),
					'orderby'                => 'date',
					'order'                  => 'DESC',
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
				)
			)
		);
	}

	/**
	 * Start a new analysis.
	 *
	 * @return array Job state.
	 */
	public static function start_job() {
		$ids = self::post_ids();
		$job = array(
			'phase'   => 'index',
			'ids'     => $ids,
			'pos'     => 0,
			'total'   => count( $ids ),
			'started' => time(),
		);
		update_option( self::JOB, $job, false );
		return $job;
	}

	/**
	 * Run one step of the analysis.
	 *
	 * @return array phase, done (bool), percent, message.
	 */
	public static function step() {
		$job = get_option( self::JOB );
		if ( ! is_array( $job ) || empty( $job['phase'] ) || 'done' === $job['phase'] ) {
			$job = self::start_job();
		}
		if ( 'index' === $job['phase'] ) {
			$slice = array_slice( $job['ids'], $job['pos'], 40 );
			if ( $slice ) {
				_prime_post_caches( $slice, true, true );
			}
			foreach ( $slice as $id ) {
				self::index_of( $id );
			}
			$job['pos'] += count( $slice );
			if ( $job['pos'] >= $job['total'] ) {
				$job['phase'] = 'cluster';
				$job['pos']   = 0;
			}
			update_option( self::JOB, $job, false );
			return array(
				'done'    => false,
				'percent' => $job['total'] ? (int) floor( 70 * $job['pos'] / $job['total'] ) : 70,
				/* translators: 1: posts read so far, 2: all posts. */
				'message' => sprintf( __( 'Reading articles: %1$d of %2$d', 'lekhana-blogger-pro' ), $job['pos'], $job['total'] ),
			);
		}
		if ( 'cluster' === $job['phase'] ) {
			$result = self::cluster( $job['ids'] );
			set_transient( 'lkbp_topics_related', $result['related'], DAY_IN_SECONDS );
			self::save_topics( $result['clusters'] );
			$job['phase'] = 'save';
			$job['pos']   = 0;
			update_option( self::JOB, $job, false );
			return array(
				'done'    => false,
				'percent' => 85,
				/* translators: %d: number of topics. */
				'message' => sprintf( _n( 'Found %d topic. Saving related articles…', 'Found %d topics. Saving related articles…', count( $result['clusters'] ), 'lekhana-blogger-pro' ), count( $result['clusters'] ) ),
			);
		}
		if ( 'save' === $job['phase'] ) {
			$related = get_transient( 'lkbp_topics_related' );
			$related = is_array( $related ) ? $related : array();
			$slice   = array_slice( $job['ids'], $job['pos'], 300 );
			foreach ( $slice as $id ) {
				$new = isset( $related[ $id ] ) ? $related[ $id ] : array();
				$old = get_post_meta( $id, '_lkbp_related', true );
				if ( $old !== $new ) {
					if ( $new ) {
						update_post_meta( $id, '_lkbp_related', $new );
					} else {
						delete_post_meta( $id, '_lkbp_related' );
					}
				}
			}
			$job['pos'] += count( $slice );
			if ( $job['pos'] >= $job['total'] ) {
				$job['phase'] = 'done';
				delete_transient( 'lkbp_topics_related' );
				update_option( self::LAST, time(), false );
				update_option( self::JOB, array( 'phase' => 'done' ), false );
				/**
				 * Topic analysis finished.
				 */
				do_action( 'lkbp_topics_done' );
				return array(
					'done'    => true,
					'percent' => 100,
					'message' => __( 'Topics are up to date.', 'lekhana-blogger-pro' ),
				);
			}
			update_option( self::JOB, $job, false );
			return array(
				'done'    => false,
				'percent' => 85 + (int) floor( 15 * $job['pos'] / max( 1, $job['total'] ) ),
				'message' => __( 'Saving related articles…', 'lekhana-blogger-pro' ),
			);
		}
		update_option( self::JOB, array( 'phase' => 'done' ), false );
		return array(
			'done'    => true,
			'percent' => 100,
			'message' => __( 'Topics are up to date.', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Daily: refresh the analysis in the background (time-boxed; continues the next day if needed).
	 */
	public static function cron() {
		$job = get_option( self::JOB );
		if ( ! is_array( $job ) || empty( $job['phase'] ) || 'done' === $job['phase'] ) {
			self::start_job();
		}
		$until = time() + 20;
		do {
			$r = self::step();
		} while ( ! $r['done'] && time() < $until );
	}

	/**
	 * Weighted vectors (TF-IDF, length 1) of the given posts.
	 *
	 * @param int[] $ids Posts.
	 * @return array [vecs => id => [feature => weight], idf => feature => idf, disp, index]
	 */
	public static function vectors( $ids ) {
		global $wpdb;
		$index = array();
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, meta_value FROM %i WHERE meta_key = %s AND post_id IN (' . implode( ',', array_fill( 0, count( $chunk ), '%d' ) ) . ')', array_merge( array( $wpdb->postmeta, '_lkbp_index' ), $chunk ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Placeholders are built for the list; reading many post meta values at once.
			foreach ( $rows as $r ) {
				$v = maybe_unserialize( $r->meta_value );
				if ( is_array( $v ) && ! empty( $v['tf'] ) ) {
					$index[ (int) $r->post_id ] = $v;
				}
			}
		}
		$n  = max( 1, count( $index ) );
		$df = array();
		foreach ( $index as $v ) {
			foreach ( $v['tf'] as $t => $unused ) {
				$df[ $t ] = ( isset( $df[ $t ] ) ? $df[ $t ] : 0 ) + 1;
			}
		}
		$idf = array();
		foreach ( $df as $t => $d ) {
			// Words in almost every article are worth nothing; rare shared words are worth most.
			$idf[ $t ] = log( ( $n + 1 ) / ( $d + 0.5 ) );
		}
		$vecs = array();
		$disp = array();
		foreach ( $index as $id => $v ) {
			$vec = array();
			foreach ( $v['tf'] as $t => $tf ) {
				$w = $tf * max( 0, $idf[ $t ] );
				// Phrases are a little stronger evidence than single words.
				if ( false !== strpos( $t, ' ' ) ) {
					$w *= 1.2;
				}
				if ( $w > 0 ) {
					$vec[ $t ] = $w;
				}
			}
			arsort( $vec );
			$vec  = array_slice( $vec, 0, 60, true );
			$norm = sqrt( array_sum( array_map( static function ( $x ) {
				return $x * $x;
			}, $vec ) ) );
			if ( $norm > 0 ) {
				foreach ( $vec as $t => $w ) {
					$vec[ $t ] = $w / $norm;
				}
				$vecs[ $id ] = $vec;
			}
			$disp += isset( $v['disp'] ) ? (array) $v['disp'] : array();
		}
		return array(
			'vecs'  => $vecs,
			'idf'   => $idf,
			'df'    => $df,
			'disp'  => $disp,
			'index' => $index,
		);
	}

	/**
	 * Cosine similarity of two unit vectors.
	 *
	 * @param array $a Vector.
	 * @param array $b Vector.
	 * @return float
	 */
	public static function cosine( $a, $b ) {
		if ( count( $a ) > count( $b ) ) {
			list( $a, $b ) = array( $b, $a );
		}
		$dot = 0.0;
		foreach ( $a as $t => $w ) {
			if ( isset( $b[ $t ] ) ) {
				$dot += $w * $b[ $t ];
			}
		}
		return $dot;
	}

	/**
	 * Similarity of every pair that shares words (inverted index, so it stays fast).
	 *
	 * @param array $vecs id => vector.
	 * @param int   $n    Number of posts.
	 * @return array id => [other id => similarity]
	 */
	public static function pair_similarities( $vecs, $n ) {
		$posting = array();
		foreach ( $vecs as $id => $vec ) {
			foreach ( $vec as $t => $w ) {
				$posting[ $t ][ $id ] = $w;
			}
		}
		$limit = max( 50, (int) ( $n * 0.5 ) );
		$sims  = array();
		foreach ( $posting as $list ) {
			if ( count( $list ) < 2 || count( $list ) > $limit ) {
				continue;
			}
			$ids = array_keys( $list );
			$c   = count( $ids );
			for ( $i = 0; $i < $c; $i++ ) {
				for ( $j = $i + 1; $j < $c; $j++ ) {
					$a = $ids[ $i ];
					$b = $ids[ $j ];
					$p = $list[ $a ] * $list[ $b ];
					$sims[ $a ][ $b ] = ( isset( $sims[ $a ][ $b ] ) ? $sims[ $a ][ $b ] : 0 ) + $p;
					$sims[ $b ][ $a ] = ( isset( $sims[ $b ][ $a ] ) ? $sims[ $b ][ $a ] : 0 ) + $p;
				}
			}
		}
		return $sims;
	}

	/**
	 * Group posts into topics.
	 *
	 * @param int[] $ids Posts.
	 * @return array clusters (list of [label, keywords, posts => id => score]), related (id => [id => score]).
	 */
	public static function cluster( $ids ) {
		$data = self::vectors( $ids );
		$vecs = $data['vecs'];
		$n    = count( $vecs );
		$sims = self::pair_similarities( $vecs, $n );

		// Related articles: the most similar posts of each post.
		$related = array();
		foreach ( $sims as $id => $others ) {
			arsort( $others );
			$top = array();
			foreach ( $others as $o => $s ) {
				if ( $s < 0.08 || count( $top ) >= 10 ) {
					break;
				}
				$top[ $o ] = round( $s, 3 );
			}
			if ( $top ) {
				$related[ $id ] = $top;
			}
		}

		/**
		 * How similar articles must be to share a topic (0–1). Higher = smaller, tighter topics.
		 *
		 * @param float $threshold Threshold.
		 */
		$threshold = (float) apply_filters( 'lkbp_topic_threshold', 0.2 );

		// Seeds: posts with the most close neighbours start topics first.
		$density = array();
		foreach ( $vecs as $id => $unused ) {
			$d = 0;
			foreach ( isset( $sims[ $id ] ) ? $sims[ $id ] : array() as $s ) {
				if ( $s >= $threshold ) {
					$d += $s;
				}
			}
			$density[ $id ] = $d;
		}
		arsort( $density );

		$clusters = array(); // Each: sum => vector sum, members => ids.
		$assign   = array();
		for ( $pass = 0; $pass < 3; $pass++ ) {
			$centroids = array();
			foreach ( $clusters as $k => $c ) {
				$centroids[ $k ] = self::unit( $c['sum'] );
			}
			$new = 0 === $pass ? array() : array_map(
				static function () {
					return array(
						'sum'     => array(),
						'members' => array(),
					);
				},
				$clusters
			);
			foreach ( array_keys( $density ) as $id ) {
				$best  = -1;
				$bests = 0;
				$pool  = 0 === $pass ? $new : $centroids;
				foreach ( $pool as $k => $c ) {
					$cent = 0 === $pass ? self::unit( $c['sum'] ) : $c;
					$s    = self::cosine( $vecs[ $id ], $cent );
					if ( $s > $bests ) {
						$bests = $s;
						$best  = $k;
					}
				}
				if ( $best < 0 || $bests < $threshold ) {
					if ( 0 !== $pass ) {
						// In later passes a post that fits nowhere stays alone.
						$assign[ $id ] = -1;
						continue;
					}
					$new[] = array(
						'sum'     => $vecs[ $id ],
						'members' => array( $id ),
					);
					$assign[ $id ] = count( $new ) - 1;
					continue;
				}
				$assign[ $id ]           = $best;
				$new[ $best ]['members'][] = $id;
				foreach ( $vecs[ $id ] as $t => $w ) {
					$new[ $best ]['sum'][ $t ] = ( isset( $new[ $best ]['sum'][ $t ] ) ? $new[ $best ]['sum'][ $t ] : 0 ) + $w;
				}
			}
			$clusters = array_values(
				array_filter(
					$new,
					static function ( $c ) {
						return count( $c['members'] ) > 0;
					}
				)
			);
		}

		$out = array();
		foreach ( $clusters as $c ) {
			if ( count( $c['members'] ) < 2 ) {
				continue;
			}
			$cent  = self::unit( $c['sum'] );
			$posts = array();
			foreach ( $c['members'] as $id ) {
				$posts[ $id ] = round( self::cosine( $vecs[ $id ], $cent ), 3 );
			}
			arsort( $posts );
			list( $label, $keywords ) = self::label( $cent, $c['members'], $data );
			$out[] = array(
				'label'    => $label,
				'keywords' => $keywords,
				'posts'    => $posts,
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return count( $b['posts'] ) <=> count( $a['posts'] );
			}
		);
		return array(
			'clusters' => $out,
			'related'  => $related,
		);
	}

	/**
	 * Unit-length copy of a vector.
	 *
	 * @param array $v Vector.
	 * @return array
	 */
	private static function unit( $v ) {
		$norm = 0.0;
		foreach ( $v as $w ) {
			$norm += $w * $w;
		}
		$norm = sqrt( $norm );
		if ( $norm <= 0 ) {
			return $v;
		}
		foreach ( $v as $t => $w ) {
			$v[ $t ] = $w / $norm;
		}
		return $v;
	}

	/**
	 * Name a topic from its strongest words.
	 *
	 * @param array $cent    Centroid.
	 * @param int[] $members Posts.
	 * @param array $data    From vectors().
	 * @return array [label, keywords[]]
	 */
	private static function label( $cent, $members, $data ) {
		// Words shared by the titles of the topic's articles make the most natural name.
		$m       = count( $members );
		$count   = array();
		$forms   = array();
		$adj     = array();
		$weights = array();
		$titles  = array();
		foreach ( $members as $id ) {
			$title = strtolower( trim( get_the_title( $id ) ) );
			if ( isset( $titles[ $title ] ) ) {
				continue;
			}
			$titles[ $title ] = true;
			$disp   = array();
			$tokens = self::tokens( get_the_title( $id ), $disp );
			$seen   = array();
			foreach ( $tokens as $i => $tk ) {
				// Group close forms (secure / security) by their first five letters.
				$key = function_exists( 'mb_substr' ) ? mb_substr( $tk, 0, 5, 'UTF-8' ) : substr( $tk, 0, 5 );
				if ( ! isset( $seen[ $key ] ) ) {
					$seen[ $key ]  = true;
					$count[ $key ] = ( isset( $count[ $key ] ) ? $count[ $key ] : 0 ) + 1;
				}
				$w                    = isset( $disp[ $tk ] ) ? $disp[ $tk ] : $tk;
				$forms[ $key ][ $w ]  = ( isset( $forms[ $key ][ $w ] ) ? $forms[ $key ][ $w ] : 0 ) + 1;
				$weights[ $key ]      = max( isset( $weights[ $key ] ) ? $weights[ $key ] : 0, isset( $cent[ $tk ] ) ? $cent[ $tk ] : 0 );
				if ( isset( $tokens[ $i + 1 ] ) ) {
					$next                 = function_exists( 'mb_substr' ) ? mb_substr( $tokens[ $i + 1 ], 0, 5, 'UTF-8' ) : substr( $tokens[ $i + 1 ], 0, 5 );
					$adj[ $key . '|' . $next ] = true;
				}
			}
		}
		uksort(
			$count,
			static function ( $a, $b ) use ( $count, $weights ) {
				return $count[ $b ] <=> $count[ $a ] ?: $weights[ $b ] <=> $weights[ $a ];
			}
		);
		$show = static function ( $key ) use ( $forms ) {
			arsort( $forms[ $key ] );
			return (string) key( $forms[ $key ] );
		};
		$keys  = array_keys( $count );
		$label = '';
		if ( $keys && $count[ $keys[0] ] >= 2 ) {
			$first = $keys[0];
			$label = $show( $first );
			$min   = max( 2, (int) ceil( 0.5 * count( $titles ) ) );
			if ( isset( $keys[1] ) && $count[ $keys[1] ] >= $min ) {
				$second = $keys[1];
				if ( isset( $adj[ $first . '|' . $second ] ) ) {
					$label = $show( $first ) . ' ' . $show( $second );
				} elseif ( isset( $adj[ $second . '|' . $first ] ) ) {
					$label = $show( $second ) . ' ' . $show( $first );
				} else {
					$label = $show( $first ) . ' & ' . $show( $second );
				}
			}
		}
		// Keywords: the strongest words of the topic, as written.
		arsort( $cent );
		$keywords = array();
		foreach ( array_slice( array_keys( $cent ), 0, 14 ) as $t ) {
			$parts = array();
			foreach ( explode( ' ', $t ) as $p ) {
				$parts[] = isset( $data['disp'][ $p ] ) ? $data['disp'][ $p ] : $p;
			}
			$keywords[] = implode( ' ', $parts );
		}
		if ( '' === $label ) {
			$label = isset( $keywords[0] ) ? $keywords[0] : __( 'Topic', 'lekhana-blogger-pro' );
		}
		// Keep brand-like capitals (WordPress) when the title writes them that way.
		$label = self::title_case( $label, $members );
		return array( $label, array_slice( array_unique( $keywords ), 0, 10 ) );
	}

	/**
	 * Capitalise a label, using the spelling found in the titles when there is one (WordPress, iPhone).
	 *
	 * @param string $label   Lower-case label.
	 * @param int[]  $members Posts.
	 * @return string
	 */
	private static function title_case( $label, $members ) {
		$out = array();
		foreach ( explode( ' ', $label ) as $word ) {
			$found = '';
			foreach ( $members as $id ) {
				if ( preg_match( '/(?<![\p{L}\p{N}])(' . preg_quote( $word, '/' ) . ')(?![\p{L}\p{N}])/iu', get_the_title( $id ), $mm ) ) {
					$found = $mm[1];
					break;
				}
			}
			if ( '' !== $found && $found !== strtolower( $found ) ) {
				$out[] = $found;
			} else {
				$out[] = function_exists( 'mb_convert_case' ) ? mb_convert_case( $word, MB_CASE_TITLE, 'UTF-8' ) : ucfirst( $word );
			}
		}
		return implode( ' ', $out );
	}

	/**
	 * Save topics, keeping the ID, name and pillar of a topic that is still mostly the same.
	 *
	 * @param array $clusters From cluster().
	 */
	public static function save_topics( $clusters ) {
		if ( ! self::table_ready( 'topics' ) || ! self::table_ready( 'topic_names' ) ) {
			return;
		}
		global $wpdb;
		$old     = self::all_topics();
		$names   = self::table( 'topic_names' );
		$members = self::table( 'topics' );
		$used    = array();
		$renamed = (array) get_option( 'lkbp_topic_labels', array() );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $members ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table, rebuilt.
		foreach ( $clusters as $c ) {
			$ids     = array_keys( $c['posts'] );
			$best    = 0;
			$best_j  = 0.0;
			foreach ( $old as $tid => $o ) {
				if ( isset( $used[ $tid ] ) ) {
					continue;
				}
				$prev  = array_keys( $o['posts'] );
				$inter = count( array_intersect( $ids, $prev ) );
				$j     = $inter / max( 1, count( array_unique( array_merge( $ids, $prev ) ) ) );
				if ( $j > $best_j ) {
					$best_j = $j;
					$best   = $tid;
				}
			}
			$keywords = implode( ', ', $c['keywords'] );
			if ( $best && $best_j >= 0.4 ) {
				$used[ $best ] = true;
				$label         = isset( $renamed[ $best ] ) ? $renamed[ $best ] : $c['label'];
				$wpdb->update( $names, array( 'label' => $label, 'keywords' => $keywords ), array( 'id' => $best ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
				$tid = $best;
			} else {
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
					$names,
					array(
						'label'     => $c['label'],
						'keywords'  => $keywords,
						'pillar_id' => 0,
					)
				);
				$tid = (int) $wpdb->insert_id;
			}
			foreach ( $c['posts'] as $pid => $score ) {
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
					$members,
					array(
						'post_id'  => $pid,
						'topic_id' => $tid,
						'score'    => $score,
					),
					array( '%d', '%d', '%f' )
				);
			}
		}
		// Topics that no longer exist (unless they have a pillar article: keep its name for later).
		foreach ( $old as $tid => $o ) {
			if ( ! isset( $used[ $tid ] ) && ! $o['pillar_id'] ) {
				$wpdb->delete( $names, array( 'id' => $tid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
			}
		}
	}

	/**
	 * A post was deleted: drop it from topics.
	 *
	 * @param int $post_id Post.
	 */
	public static function forget_post( $post_id ) {
		if ( self::table_ready( 'topics' ) ) {
			global $wpdb;
			$wpdb->delete( self::table( 'topics' ), array( 'post_id' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		}
	}

	/* ------------------------------------------------------------------
	 * Suggestions.
	 * ------------------------------------------------------------------ */

	/**
	 * Is there a link from one post to another?
	 *
	 * @param WP_Post $from Post with the content.
	 * @param int     $to   Target post.
	 * @return bool
	 */
	public static function links_to( $from, $to ) {
		$content = (string) $from->post_content;
		$url     = get_permalink( $to );
		if ( ! $url ) {
			return false;
		}
		$path = wp_parse_url( $url, PHP_URL_PATH );
		$path = $path ? untrailingslashit( $path ) : '';
		if ( preg_match_all( '/<a\s[^>]*href=("|\')([^"\']+)\1/i', $content, $m ) ) {
			foreach ( $m[2] as $href ) {
				$href = html_entity_decode( $href );
				if ( preg_match( '/[?&]p=' . (int) $to . '\b/', $href ) ) {
					return true;
				}
				$hp = wp_parse_url( $href, PHP_URL_PATH );
				if ( '' !== $path && $hp && untrailingslashit( $hp ) === $path ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Topics that are mentioned in a topic's articles but have no article of their own.
	 *
	 * @param array $topic From all_topics().
	 * @return array List of [title, why, count].
	 */
	public static function missing_topics( $topic ) {
		$ids     = array_keys( $topic['posts'] );
		$counts  = array();
		$sources = array();
		foreach ( $ids as $id ) {
			$idx = self::index_of( $id, false );
			if ( ! $idx ) {
				continue;
			}
			$seen = array();
			foreach ( (array) $idx['h'] as $h ) {
				$tokens = self::tokens( $h );
				if ( count( $tokens ) < 1 || count( $tokens ) > 8 ) {
					continue;
				}
				$key   = implode( ' ', $tokens );
				$found = null;
				foreach ( $counts as $k => $unused ) {
					if ( self::jaccard( explode( ' ', $k ), $tokens ) >= 0.6 ) {
						$found = $k;
						break;
					}
				}
				$found = null === $found ? $key : $found;
				if ( isset( $seen[ $found ] ) ) {
					continue;
				}
				$seen[ $found ] = true;
				if ( ! isset( $counts[ $found ] ) ) {
					$counts[ $found ]  = 0;
					$sources[ $found ] = array(
						'text'  => $h,
						'posts' => array(),
					);
				}
				++$counts[ $found ];
				$sources[ $found ]['posts'][] = $id;
			}
		}
		arsort( $counts );
		// Titles of every article, to see what already has its own article.
		$titles = array();
		foreach ( self::post_ids() as $pid ) {
			$titles[ $pid ] = self::tokens( get_the_title( $pid ) );
		}
		$out = array();
		foreach ( $counts as $key => $c ) {
			$tokens = explode( ' ', $key );
			if ( $c < 2 || count( $out ) >= 8 ) {
				continue;
			}
			$covered = false;
			foreach ( $titles as $tt ) {
				if ( $tt && ( self::jaccard( $tt, $tokens ) >= 0.5 || ! array_diff( $tokens, $tt ) ) ) {
					$covered = true;
					break;
				}
			}
			if ( $covered ) {
				continue;
			}
			$names = array();
			foreach ( array_slice( $sources[ $key ]['posts'], 0, 3 ) as $pid ) {
				$names[] = '“' . get_the_title( $pid ) . '”';
			}
			$out[] = array(
				'title' => $sources[ $key ]['text'],
				/* translators: 1: number of articles, 2: article titles. */
				'why'   => sprintf( _n( 'A section in %1$d article (%2$s), but no article of its own.', 'A section in %1$d articles (%2$s), but no article of its own.', $c, 'lekhana-blogger-pro' ), $c, implode( ', ', $names ) ),
				'count' => $c,
			);
		}
		return $out;
	}

	/**
	 * Jaccard overlap of two word lists.
	 *
	 * @param array $a Words.
	 * @param array $b Words.
	 * @return float
	 */
	public static function jaccard( $a, $b ) {
		$a = array_unique( $a );
		$b = array_unique( $b );
		$u = count( array_unique( array_merge( $a, $b ) ) );
		return $u ? count( array_intersect( $a, $b ) ) / $u : 0.0;
	}

	/**
	 * Append (or refresh) a "Related reading" block at the end of a post.
	 *
	 * @param int   $post_id Post.
	 * @param int[] $targets Posts to link to.
	 * @return true|WP_Error
	 */
	public static function add_related_block( $post_id, $targets ) {
		$post = get_post( $post_id );
		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'lkbp_forbidden', __( 'You cannot edit this post.', 'lekhana-blogger-pro' ) );
		}
		$targets = array_values( array_filter( array_map( 'absint', $targets ), static function ( $id ) use ( $post_id ) {
			return $id && $id !== (int) $post_id && 'publish' === get_post_status( $id );
		} ) );
		if ( ! $targets ) {
			return new WP_Error( 'lkbp_none', __( 'There are no related articles to link to.', 'lekhana-blogger-pro' ) );
		}
		$heading = (string) apply_filters( 'lekhana_string', __( 'Related reading', 'lekhana-blogger-pro' ), 'lkbp_related_heading' );
		$blocks  = has_blocks( $post->post_content );
		$items   = '';
		foreach ( $targets as $id ) {
			$link   = '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>';
			$items .= $blocks ? '<!-- wp:list-item --><li>' . $link . '</li><!-- /wp:list-item -->' : '<li>' . $link . '</li>';
		}
		if ( $blocks ) {
			$html = '<!-- wp:group {"className":"lkbp-related-links","layout":{"type":"constrained"}} -->' . "\n" . '<div class="wp-block-group lkbp-related-links"><!-- wp:heading {"level":3} -->' . "\n" . '<h3 class="wp-block-heading">' . esc_html( $heading ) . '</h3>' . "\n" . '<!-- /wp:heading -->' . "\n\n" . '<!-- wp:list -->' . "\n" . '<ul class="wp-block-list">' . $items . '</ul>' . "\n" . '<!-- /wp:list --></div>' . "\n" . '<!-- /wp:group -->';
		} else {
			$html = '<div class="lkbp-related-links"><h3>' . esc_html( $heading ) . '</h3><ul>' . $items . '</ul></div>';
		}
		$content = (string) $post->post_content;
		$pattern = $blocks ? '/<!-- wp:group \{"className":"lkbp-related-links"[^>]*-->.*?<!-- \/wp:group -->/s' : '/<div class="lkbp-related-links">.*?<\/ul><\/div>/s';
		if ( preg_match( $pattern, $content ) ) {
			$content = preg_replace_callback(
				$pattern,
				static function () use ( $html ) {
					return $html;
				},
				$content,
				1
			);
		} else {
			$content = rtrim( $content ) . "\n\n" . $html;
		}
		$r = wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => $content,
			),
			true
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $post_id, 'related_links', array( 'targets' => $targets ) );
		}
		return true;
	}

	/**
	 * Create a draft pillar article for a topic.
	 *
	 * @param array $topic From all_topics().
	 * @param bool  $use_ai Ask AI for the outline.
	 * @return int|WP_Error Draft ID.
	 */
	public static function create_pillar( $topic, $use_ai ) {
		$ids     = array_slice( array_keys( $topic['posts'] ), 0, 15 );
		$title   = sprintf(
			/* translators: %s: topic name. */
			__( '%s: the complete guide', 'lekhana-blogger-pro' ),
			$topic['label']
		);
		$intro    = sprintf(
			/* translators: %s: topic name. */
			__( 'Everything we have written about %s, in one place. Start here, then follow the links to the full articles.', 'lekhana-blogger-pro' ),
			$topic['label']
		);
		$sections = array();
		foreach ( $ids as $id ) {
			$sections[] = array(
				'heading' => get_the_title( $id ),
				'summary' => class_exists( 'Lekhana_Cards' ) ? Lekhana_Cards::excerpt( get_post( $id ), 35 ) : wp_trim_words( self::plain( get_post_field( 'post_content', $id ) ), 35 ),
				'post_id' => $id,
			);
		}
		if ( $use_ai && class_exists( 'LKBP_AI' ) && LKBP_AI::ready() ) {
			$material = 'Topic: ' . $topic['label'] . "\nKeywords: " . implode( ', ', $topic['keywords'] ) . "\nArticles:\n";
			foreach ( $ids as $id ) {
				$material .= '- [' . $id . '] ' . get_the_title( $id ) . ': ' . wp_trim_words( self::plain( get_post_field( 'post_content', $id ) ), 60 ) . "\n";
			}
			$ai = LKBP_AI::json(
				'You plan pillar articles for a blog. Write in the same language as the articles. Make an outline for one overview article that introduces the topic and links to every listed article. Each section heading must be useful to readers (not just the article title). Use the given article IDs for post_id; use 0 for a section that needs new writing.',
				$material,
				array(
					'type'                 => 'object',
					'properties'           => array(
						'title'    => array( 'type' => 'string' ),
						'intro'    => array( 'type' => 'string' ),
						'sections' => array(
							'type'  => 'array',
							'items' => array(
								'type'                 => 'object',
								'properties'           => array(
									'heading' => array( 'type' => 'string' ),
									'summary' => array( 'type' => 'string' ),
									'post_id' => array( 'type' => 'integer' ),
								),
								'required'             => array( 'heading', 'summary', 'post_id' ),
								'additionalProperties' => false,
							),
						),
					),
					'required'             => array( 'title', 'intro', 'sections' ),
					'additionalProperties' => false,
				)
			);
			if ( is_wp_error( $ai ) ) {
				return $ai;
			}
			$title    = sanitize_text_field( $ai['title'] );
			$intro    = sanitize_textarea_field( $ai['intro'] );
			$sections = array();
			foreach ( (array) $ai['sections'] as $s ) {
				$sections[] = array(
					'heading' => sanitize_text_field( $s['heading'] ),
					'summary' => sanitize_textarea_field( $s['summary'] ),
					'post_id' => in_array( (int) $s['post_id'], $ids, true ) ? (int) $s['post_id'] : 0,
				);
			}
		}
		$read    = (string) apply_filters( 'lekhana_string', __( 'Read the full article', 'lekhana-blogger-pro' ), 'lkbp_pillar_read' );
		$content = '<!-- wp:paragraph -->' . "\n" . '<p>' . esc_html( $intro ) . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n";
		foreach ( $sections as $s ) {
			$content .= '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">' . esc_html( $s['heading'] ) . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n";
			$p        = esc_html( $s['summary'] );
			if ( $s['post_id'] ) {
				$p .= ' <a href="' . esc_url( get_permalink( $s['post_id'] ) ) . '">' . esc_html( $read ) . ' →</a>';
			}
			$content .= '<!-- wp:paragraph -->' . "\n" . '<p>' . $p . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n";
		}
		$types = self::types();
		$draft = wp_insert_post(
			array(
				'post_type'    => in_array( 'post', $types, true ) ? 'post' : $types[0],
				'post_status'  => 'draft',
				'post_title'   => $title,
				'post_content' => $content,
			),
			true
		);
		if ( is_wp_error( $draft ) ) {
			return $draft;
		}
		update_post_meta( $draft, '_lkbp_pillar_topic', $topic['id'] );
		global $wpdb;
		$wpdb->update( self::table( 'topic_names' ), array( 'pillar_id' => $draft ), array( 'id' => $topic['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $draft, 'pillar_created', array( 'topic' => $topic['label'] ) );
		}
		return $draft;
	}

	/**
	 * Group a topic's posts into a collection (Blogger Pro groups) or, without groups, a tag.
	 *
	 * @param array $topic From all_topics().
	 * @return array|WP_Error [taxonomy, term_id, link]
	 */
	public static function create_collection( $topic ) {
		$tax = taxonomy_exists( 'lekhana_group' ) ? 'lekhana_group' : 'post_tag';
		$ids = array_keys( $topic['posts'] );
		$t   = term_exists( $topic['label'], $tax );
		if ( ! $t ) {
			$t = wp_insert_term( $topic['label'], $tax );
		}
		if ( is_wp_error( $t ) ) {
			return $t;
		}
		$term_id = (int) $t['term_id'];
		if ( 'lekhana_group' === $tax ) {
			/**
			 * Term meta key that holds the group type (series, campaign, collection).
			 *
			 * @param string $key Meta key.
			 */
			$key = (string) apply_filters( 'lkbp_group_type_meta_key', class_exists( 'LKBP_Groups' ) && defined( 'LKBP_Groups::TYPE_META' ) ? constant( 'LKBP_Groups::TYPE_META' ) : '_lkbp_type' );
			update_term_meta( $term_id, $key, 'collection' );
		}
		foreach ( $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) && is_object_in_taxonomy( get_post_type( $id ), $tax ) ) {
				wp_set_object_terms( $id, $term_id, $tax, true );
			}
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $term_id, 'topic_collection', array( 'posts' => $ids, 'taxonomy' => $tax ), 'term' );
		}
		return array(
			'taxonomy' => $tax,
			'term_id'  => $term_id,
			'link'     => get_edit_term_link( $term_id, $tax ),
		);
	}

	/**
	 * Ideas for supporting articles from AI.
	 *
	 * @param array $topic Topic.
	 * @return array|WP_Error List of [title, why].
	 */
	public static function ai_missing( $topic ) {
		$material = 'Topic: ' . $topic['label'] . "\nExisting articles:\n";
		foreach ( array_slice( array_keys( $topic['posts'] ), 0, 25 ) as $id ) {
			$idx       = self::index_of( $id, false );
			$material .= '- ' . get_the_title( $id ) . ( $idx && $idx['h'] ? ' (sections: ' . implode( '; ', array_slice( $idx['h'], 0, 8 ) ) . ')' : '' ) . "\n";
		}
		$ai = LKBP_AI::json(
			'You help a blog owner plan content. Given the articles they already have on one topic, suggest up to 6 supporting articles that readers of this topic would need and that are NOT already covered. Write the titles in the same language as the existing articles. For each give one short sentence saying why it helps.',
			$material,
			array(
				'type'                 => 'object',
				'properties'           => array(
					'ideas' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'properties'           => array(
								'title' => array( 'type' => 'string' ),
								'why'   => array( 'type' => 'string' ),
							),
							'required'             => array( 'title', 'why' ),
							'additionalProperties' => false,
						),
					),
				),
				'required'             => array( 'ideas' ),
				'additionalProperties' => false,
			)
		);
		if ( is_wp_error( $ai ) ) {
			return $ai;
		}
		$out = array();
		foreach ( (array) $ai['ideas'] as $i ) {
			$out[] = array(
				'title' => sanitize_text_field( $i['title'] ),
				'why'   => sanitize_text_field( $i['why'] ),
			);
		}
		return $out;
	}

	/* ------------------------------------------------------------------
	 * Front end: "More on this topic".
	 * ------------------------------------------------------------------ */

	/**
	 * Topics whose articles show a "More on this topic" box.
	 *
	 * @return array topic_id => 1 ('all' => 1 for every topic).
	 */
	public static function boxes() {
		$b = get_option( self::BOXES, array() );
		return is_array( $b ) ? $b : array();
	}

	/**
	 * HTML of the "More on this topic" box for a post ('' when there is nothing to show).
	 *
	 * @param int $post_id Post.
	 * @param int $count   Number of links.
	 * @return string
	 */
	public static function box_html( $post_id, $count = 4 ) {
		$related = self::related( $post_id, $count );
		if ( ! $related ) {
			return '';
		}
		$heading = (string) apply_filters( 'lekhana_string', __( 'More on this topic', 'lekhana-blogger-pro' ), 'lkbp_topic_box_heading' );
		$html    = '<aside class="lkbp-topic-box" style="margin:2em 0;padding:1.1em 1.3em;border:1px solid rgba(127,127,127,.25);border-radius:10px"><h2 class="lkbp-topic-box__title" style="font-size:1.1em;margin:0 0 .6em">' . esc_html( $heading ) . '</h2><ul class="lkbp-topic-box__list" style="margin:0;padding-left:1.2em">';
		foreach ( array_keys( $related ) as $id ) {
			$html .= '<li><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></li>';
		}
		return $html . '</ul></aside>';
	}

	/**
	 * Append the box after the article when it is switched on for the post's topic.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function content_box( $content ) {
		if ( is_admin() || ! is_singular( self::types() ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$boxes = self::boxes();
		if ( ! $boxes ) {
			return $content;
		}
		$post_id = get_the_ID();
		if ( empty( $boxes['all'] ) ) {
			$topic = self::topic_of( $post_id );
			if ( ! $topic || empty( $boxes[ (int) $topic->id ] ) ) {
				return $content;
			}
		}
		return $content . self::box_html( $post_id );
	}

	/**
	 * Article part for Lekhana layouts and the builder.
	 *
	 * @param array $parts name => callback.
	 * @return array
	 */
	public static function article_parts( $parts ) {
		$parts['topic_related'] = static function ( $post ) {
			return self::box_html( $post instanceof WP_Post ? $post->ID : (int) $post );
		};
		return $parts;
	}

	/**
	 * [lkbp_related count="4"] shortcode.
	 */
	public static function shortcode() {
		add_shortcode(
			'lkbp_related',
			static function ( $atts ) {
				$atts = shortcode_atts( array( 'count' => 4 ), $atts, 'lkbp_related' );
				$id   = get_the_ID();
				return $id ? self::box_html( $id, max( 1, min( 12, (int) $atts['count'] ) ) ) : '';
			}
		);
	}

	/* ------------------------------------------------------------------
	 * Admin screen and REST.
	 * ------------------------------------------------------------------ */

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-topics', __( 'Topics', 'lekhana-blogger-pro' ), __( 'Topics', 'lekhana-blogger-pro' ), '', array( __CLASS__, 'render' ), 43 );
	}

	/**
	 * Assets.
	 */
	public static function admin_assets() {
		if ( class_exists( 'Lekhana_Admin' ) && Lekhana_Admin::is_screen( array( 'lekhana-topics' ) ) ) {
			self::enqueue();
		}
	}

	/**
	 * Topic data for the screen.
	 *
	 * @param array $t Topic.
	 * @return array
	 */
	private static function topic_view( $t ) {
		$posts   = array();
		$objects = array();
		foreach ( $t['posts'] as $id => $score ) {
			$p = get_post( $id );
			if ( $p ) {
				$objects[ $id ] = $p;
			}
		}
		$missing_links = 0;
		foreach ( $objects as $id => $p ) {
			$out_links = 0;
			foreach ( $objects as $other => $unused ) {
				if ( $other !== $id && self::links_to( $p, $other ) ) {
					++$out_links;
				}
			}
			if ( 0 === $out_links ) {
				++$missing_links;
			}
			$posts[] = array(
				'id'    => $id,
				'title' => get_the_title( $p ),
				'edit'  => get_edit_post_link( $id, 'raw' ),
				'url'   => get_permalink( $id ),
				'score' => (int) round( $t['posts'][ $id ] * 100 ),
				'links' => $out_links,
				'date'  => get_the_date( '', $p ),
			);
		}
		$boxes = self::boxes();
		return array(
			'id'           => $t['id'],
			'label'        => $t['label'],
			'keywords'     => $t['keywords'],
			'posts'        => $posts,
			'unlinked'     => $missing_links,
			'pillar'       => $t['pillar_id'] && get_post( $t['pillar_id'] ) ? array(
				'id'     => $t['pillar_id'],
				'title'  => get_the_title( $t['pillar_id'] ),
				'status' => get_post_status( $t['pillar_id'] ),
				'edit'   => get_edit_post_link( $t['pillar_id'], 'raw' ),
			) : null,
			'box'          => ! empty( $boxes['all'] ) || ! empty( $boxes[ $t['id'] ] ),
		);
	}

	/**
	 * Print the Topics screen.
	 */
	public static function render() {
		$ready  = self::table_ready( 'topics' ) && self::table_ready( 'topic_names' );
		$last   = (int) get_option( self::LAST );
		$topics = $ready ? self::all_topics() : array();
		$view   = array();
		foreach ( $topics as $t ) {
			$view[] = self::topic_view( $t );
		}
		$in_topics = 0;
		foreach ( $topics as $t ) {
			$in_topics += count( $t['posts'] );
		}
		$total = count( self::post_ids() );
		$boxes = self::boxes();
		?>
		<div class="wrap lekhana-wrap lkbp-intel" data-lkbp-screen="topics">
			<?php
			Lekhana_Admin::header(
				__( 'Topics', 'lekhana-blogger-pro' ),
				__( 'Which of your articles belong together, and what to do about it.', 'lekhana-blogger-pro' ),
				'<button type="button" class="button button-primary" data-lkbp-run="topics/step">' . esc_html__( 'Find topics now', 'lekhana-blogger-pro' ) . '</button>'
			);
			?>
			<?php if ( ! $ready ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Blogger Pro is still setting up its database tables. Reload this screen in a moment.', 'lekhana-blogger-pro' ); ?></p></div>
			<?php endif; ?>
			<div class="lkbp-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><p class="lkbp-progress__text lekhana-muted"></p></div>
			<div class="lekhana-grid lekhana-grid--4">
				<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Topics', 'lekhana-blogger-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( count( $topics ) ) ); ?></div><div class="lekhana-stat__note"><?php esc_html_e( 'groups of related articles', 'lekhana-blogger-pro' ); ?></div></div>
				<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Articles in a topic', 'lekhana-blogger-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( $in_topics ) ); ?></div><div class="lekhana-stat__note">
					<?php
					/* translators: %s: number of published articles. */
					echo esc_html( sprintf( __( 'of %s published', 'lekhana-blogger-pro' ), number_format_i18n( $total ) ) );
					?>
				</div></div>
				<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Pillar articles', 'lekhana-blogger-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( count( array_filter( wp_list_pluck( $view, 'pillar' ) ) ) ) ); ?></div><div class="lekhana-stat__note"><?php esc_html_e( 'overview articles that link a topic together', 'lekhana-blogger-pro' ); ?></div></div>
				<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Last checked', 'lekhana-blogger-pro' ); ?></div><div class="lekhana-stat__value" style="font-size:18px"><?php echo $last ? esc_html( human_time_diff( $last ) ) : '—'; ?></div><div class="lekhana-stat__note"><?php echo $last ? esc_html__( 'ago · refreshed daily', 'lekhana-blogger-pro' ) : esc_html__( 'Click "Find topics now".', 'lekhana-blogger-pro' ); ?></div></div>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( '"More on this topic" box', 'lekhana-blogger-pro' ); ?></h2>
				<p class="lekhana-help"><?php esc_html_e( 'Shows links to the most similar articles under each article. Switch it on for every topic here, or for single topics below. It is also available as the [lkbp_related] shortcode and the "Related by topic" part in layouts.', 'lekhana-blogger-pro' ); ?></p>
				<label><input type="checkbox" data-lkbp-box="all" <?php checked( ! empty( $boxes['all'] ) ); ?> /> <?php esc_html_e( 'Show it under articles of every topic', 'lekhana-blogger-pro' ); ?></label>
			</div>
			<?php if ( ! $topics ) : ?>
				<div class="lekhana-card lekhana-empty"><span class="dashicons dashicons-networking"></span><p><?php echo $last ? esc_html__( 'No topics yet: your articles are all quite different from each other. Topics appear once two or more articles cover the same subject.', 'lekhana-blogger-pro' ) : esc_html__( 'Click "Find topics now" to read your articles and group them by subject. It takes a few seconds for every hundred articles.', 'lekhana-blogger-pro' ); ?></p></div>
			<?php else : ?>
				<div class="lkbp-topics" id="lkbp-topics"></div>
				<script type="application/json" id="lkbp-topics-data"><?php echo wp_json_encode( $view, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
			<?php endif; ?>
			<?php self::modal(); ?>
		</div>
		<?php
	}

	/**
	 * Shared modal used by the Intelligence screens.
	 */
	public static function modal() {
		?>
		<div class="lekhana-modal" id="lkbp-modal" role="dialog" aria-modal="true" aria-labelledby="lkbp-modal-title">
			<div class="lekhana-modal__box">
				<div class="lekhana-modal__head"><h2 id="lkbp-modal-title"></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">×</button></div>
				<div class="lekhana-modal__body" id="lkbp-modal-body"></div>
				<div class="lekhana-modal__foot" id="lkbp-modal-foot"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		$ns = 'lkbp/v1';
		register_rest_route(
			$ns,
			'/topics/step',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'can' ),
				'callback'            => static function ( WP_REST_Request $r ) {
					if ( $r->get_param( 'restart' ) ) {
						self::start_job();
					}
					return self::step();
				},
			)
		);
		register_rest_route(
			$ns,
			'/topics/(?P<id>\d+)/(?P<action>[a-z_]+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'can' ),
				'callback'            => array( __CLASS__, 'rest_action' ),
			)
		);
		register_rest_route(
			$ns,
			'/topics/box',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'can' ),
				'callback'            => static function ( WP_REST_Request $r ) {
					$boxes = self::boxes();
					$key   = 'all' === $r->get_param( 'topic' ) ? 'all' : absint( $r->get_param( 'topic' ) );
					if ( $r->get_param( 'on' ) ) {
						$boxes[ $key ] = 1;
					} else {
						unset( $boxes[ $key ] );
					}
					update_option( self::BOXES, $boxes, false );
					return array( 'ok' => true );
				},
			)
		);
		register_rest_route(
			$ns,
			'/related/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => static function ( WP_REST_Request $r ) {
					return current_user_can( 'edit_post', (int) $r['id'] );
				},
				'callback'            => static function ( WP_REST_Request $r ) {
					$out = array();
					foreach ( self::related( (int) $r['id'], 8 ) as $id => $score ) {
						$out[] = array(
							'id'    => $id,
							'title' => get_the_title( $id ),
							'url'   => get_permalink( $id ),
							'score' => (int) round( $score * 100 ),
						);
					}
					return $out;
				},
			)
		);
	}

	/**
	 * Actions on one topic.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_action( WP_REST_Request $r ) {
		$topics = self::all_topics();
		$id     = (int) $r['id'];
		if ( ! isset( $topics[ $id ] ) ) {
			return new WP_Error( 'lkbp_topic', __( 'This topic no longer exists. Reload the screen.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		$topic = $topics[ $id ];
		switch ( $r['action'] ) {
			case 'collection':
				return self::create_collection( $topic );
			case 'pillar':
				if ( ! current_user_can( 'edit_posts' ) ) {
					return new WP_Error( 'lkbp_forbidden', __( 'You cannot create posts.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
				}
				$draft = self::create_pillar( $topic, (bool) $r->get_param( 'ai' ) );
				return is_wp_error( $draft ) ? $draft : array(
					'id'   => $draft,
					'edit' => get_edit_post_link( $draft, 'raw' ),
				);
			case 'missing':
				if ( $r->get_param( 'ai' ) && class_exists( 'LKBP_AI' ) && LKBP_AI::ready() ) {
					$ideas = self::ai_missing( $topic );
					return is_wp_error( $ideas ) ? $ideas : array(
						'ideas' => $ideas,
						'ai'    => true,
					);
				}
				return array(
					'ideas' => self::missing_topics( $topic ),
					'ai'    => false,
				);
			case 'draft':
				if ( ! current_user_can( 'edit_posts' ) ) {
					return new WP_Error( 'lkbp_forbidden', __( 'You cannot create posts.', 'lekhana-blogger-pro' ), array( 'status' => 403 ) );
				}
				$title = sanitize_text_field( (string) $r->get_param( 'title' ) );
				if ( '' === $title ) {
					return new WP_Error( 'lkbp_title', __( 'Enter a title.', 'lekhana-blogger-pro' ) );
				}
				$types = self::types();
				$draft = wp_insert_post(
					array(
						'post_type'   => in_array( 'post', $types, true ) ? 'post' : $types[0],
						'post_status' => 'draft',
						'post_title'  => $title,
					),
					true
				);
				return is_wp_error( $draft ) ? $draft : array(
					'id'   => $draft,
					'edit' => get_edit_post_link( $draft, 'raw' ),
				);
			case 'links':
				// One post (post_id) or every post of the topic gets a "Related reading" block.
				$only    = absint( $r->get_param( 'post_id' ) );
				$ids     = array_keys( $topic['posts'] );
				$targets = $only ? array( $only ) : $ids;
				$done    = 0;
				$errors  = array();
				foreach ( $targets as $pid ) {
					if ( ! in_array( $pid, $ids, true ) ) {
						continue;
					}
					// Most similar articles of the same topic first, then the rest of the topic.
					$others = array_values( array_intersect( array_keys( self::related( $pid, 10 ) ), $ids ) );
					$others = array_values( array_unique( array_merge( $others, array_diff( $ids, array( $pid ) ) ) ) );
					$res    = self::add_related_block( $pid, array_slice( $others, 0, 5 ) );
					if ( is_wp_error( $res ) ) {
						$errors[] = get_the_title( $pid ) . ': ' . $res->get_error_message();
					} else {
						++$done;
					}
				}
				return array(
					'done'   => $done,
					'errors' => $errors,
				);
			case 'rename':
				$label = sanitize_text_field( (string) $r->get_param( 'label' ) );
				if ( '' === $label ) {
					return new WP_Error( 'lkbp_title', __( 'Enter a name.', 'lekhana-blogger-pro' ) );
				}
				global $wpdb;
				$wpdb->update( self::table( 'topic_names' ), array( 'label' => $label ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own table.
				$renamed        = (array) get_option( 'lkbp_topic_labels', array() );
				$renamed[ $id ] = $label;
				update_option( 'lkbp_topic_labels', $renamed, false );
				return array( 'label' => $label );
		}
		return new WP_Error( 'lkbp_action', __( 'Unknown action.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
	}
}
