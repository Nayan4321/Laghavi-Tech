<?php
/**
 * Discussion insights: content opportunities from reader questions, unanswered questions, discussion
 * summaries, FAQ extraction, a reply assistant, duplicate questions, sentiment trends, content feedback,
 * article suggestions for comments, automatic closing of discussions, experts and related discussions.
 *
 * Everything works without AI, with plain-text heuristics (question detection, term weighting and
 * clustering, extractive summaries, a sentiment word list). With an AI key (LKDP_AI) the owner can ask
 * for better summaries, titles, groupings, replies and sentiment: only when a button is pressed, or in a
 * small daily batch the owner switches on.
 *
 * Comment meta written here: _lkdp_question (1 question / 0 not), _lkdp_answered (1), _lkdp_sentiment
 * (-1..1), _lkdp_sentiment_ai (-1..1), _lkdp_q_manual (owner's own choice, never overwritten by a scan),
 * _lkdp_scanned (version). Post meta: _lkdp_summary, _lkdp_faq, _lkdp_locked, _lkdp_keep_open,
 * _lkdp_opportunity.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Discussion insights.
 */
class LKDP_Intelligence {

	const OPTION   = 'lkdp_insights';
	const DRAFTS   = 'lkdp_insights_drafts';
	const AI_LOG   = 'lkdp_insights_ai';
	const SCAN_VER = 1;
	const SLUG     = 'lekhana-insights-comments';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_lkdp_insights_save', array( __CLASS__, 'save' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );

		// Each new or edited comment: question, sentiment, answered.
		add_action( 'comment_post', array( __CLASS__, 'on_comment' ), 20, 2 );
		add_action( 'edit_comment', array( __CLASS__, 'scan_one' ) );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_status' ), 20, 3 );

		// Closing discussions.
		add_filter( 'comments_open', array( __CLASS__, 'comments_open' ), 20, 2 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_box' ), 10, 2 );

		// FAQ schema on articles.
		add_action( 'wp_head', array( __CLASS__, 'faq_schema' ), 30 );

		// Comments dashboard (moderation module).
		add_action( 'lkdp_quick_reply_tools', array( __CLASS__, 'quick_reply_tools' ) );
		add_action( 'lkdp_moderation_detail', array( __CLASS__, 'moderation_detail' ) );

		// Background.
		add_action( 'lkdp_daily', array( __CLASS__, 'daily' ) );
		add_action( 'save_post', array( __CLASS__, 'forget_index' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $s ) ? $s : array(),
			array(
				'close_inactive' => 0,
				'close_after'    => 0,
				'close_types'    => array( 'post' ),
				'ai_daily'       => 0,
				'ai_summaries'   => 3,
				'ai_sentiment'   => 40,
				'faq_schema'     => 1,
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * Text engine
	 * ------------------------------------------------------------------ */

	/**
	 * Words that carry no topic.
	 *
	 * @return array word => true
	 */
	public static function stopwords() {
		static $list = null;
		if ( null !== $list ) {
			return $list;
		}
		$words = 'a about above after again against all almost also although always am among an and another any anybody anyone anything anyway anywhere are aren around as ask asked asking at away back be became because become been before being below best better between both but by can cannot could couldn did didn do does doesn doing don done down during each either else enough even ever every everyone everything except few find first for found from further get gets getting give given go goes going gone got great had hadn has hasn have haven having he her here hers herself hi hello hey him himself his how however i if im in into is isn it its itself just keep kind know known last least less let like likely little lot lots made make makes making many may maybe me might mine more most much must my myself need needed needs never new next nice no nobody none nor not nothing now of off often oh ok okay on once one only or other others otherwise our ours ourselves out over own per perhaps please post posts article articles blog put quite rather re really right said same say says see seem seems seen several shall she should shouldn show since so some somebody someone something sometimes still such sure take tell than thank thanks thx that the their theirs them themselves then there these they thing things think this those though thought through thus to today together too took toward try trying two under until up upon us use used uses using very via want wanted wants was wasn way ways we well went were weren what whatever when whenever where whether which while who whole whom whose why will with within without won would wouldn yes yet you your yours yourself yourselves great good awesome question questions answer help helpful wonder wondering anyone someone also actually already etc vs via site sites website websites page pages people time times year years day days work works worked working tip tips guide info information read reading wrote write writing comment comments reply hope tried dear sir madam everyone guys folks lol btw imo yeah yep nope wow mean means sort fine bit able explain explained explanation recommend recommended recommendation small big large apply applies applied free tool tools enough worth necessary possible often usually normal idea ideas advice suggestion suggestions option options own anymore currently whole simple easy hard safe safely instead exactly basically guess else wordpress article post el la los las de del y que en un una por para con es lo como pero mas le les des et est une pour pas qui dans sur au du der die das und ist nicht ein eine zu mit den von auf für sich dem auch es o os as um uma não com para por mais';
		$list  = array_fill_keys( explode( ' ', $words ), true );
		/**
		 * Words ignored when finding topics.
		 *
		 * @param array $list word => true
		 */
		$list = (array) apply_filters( 'lkdp_insights_stopwords', $list );
		return $list;
	}

	/**
	 * Plain text of a comment.
	 *
	 * @param string $html Comment content.
	 * @return string
	 */
	public static function plain( $html ) {
		$text = wp_strip_all_tags( preg_replace( '#<(blockquote|code|pre)[^>]*>.*?</\1>#is', ' ', (string) $html ) );
		$text = preg_replace( '#\bhttps?://\S+|\bwww\.\S+#i', ' ', $text );
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) );
	}

	/**
	 * Light stemmer: backups/backup, hosting/host, updated/update share one key.
	 *
	 * @param string $w Lower-case word.
	 * @return string
	 */
	public static function stem( $w ) {
		if ( ! preg_match( '/^[a-z]+$/', $w ) || strlen( $w ) < 4 ) {
			return $w;
		}
		if ( preg_match( '/ies$/', $w ) && strlen( $w ) > 4 ) {
			$w = substr( $w, 0, -3 ) . 'y';
		} elseif ( preg_match( '/sses$/', $w ) ) {
			$w = substr( $w, 0, -2 );
		} elseif ( preg_match( '/[^su]s$/', $w ) && ! preg_match( '/(is|os|us)$/', $w ) ) {
			$w = substr( $w, 0, -1 );
		}
		if ( strlen( $w ) > 5 && preg_match( '/ing$/', $w ) ) {
			$w = substr( $w, 0, -3 );
			if ( preg_match( '/([bdgklmnprt])\1$/', $w ) ) {
				$w = substr( $w, 0, -1 );
			}
		} elseif ( strlen( $w ) > 4 && preg_match( '/[^e]ed$/', $w ) ) {
			$w = substr( $w, 0, -2 );
			if ( preg_match( '/([bdgklmnprt])\1$/', $w ) ) {
				$w = substr( $w, 0, -1 );
			}
		}
		if ( strlen( $w ) > 4 && 'e' === substr( $w, -1 ) ) {
			$w = substr( $w, 0, -1 );
		}
		return $w;
	}

	/**
	 * Topic words of a text: stem => count. Also fills $surface with stem => [word => count].
	 *
	 * @param string $text    Plain text.
	 * @param array  $surface Surface forms (by reference).
	 * @return array
	 */
	public static function terms( $text, &$surface = null ) {
		$stop  = self::stopwords();
		$low   = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		// Join common multi-word terms so "back up" and "backups", "two-factor" and "2FA" meet.
		$low   = preg_replace(
			array( '/\bback(?:ing|ed)?[\s-]+up\b/u', '/\btwo[\s-]?factor(?:\s+auth\w*)?\b|\bmfa\b/u', '/\bset(?:ting)?[\s-]+up\b/u', '/\blog(?:ging)?[\s-]+in\b/u', '/\bhack(?:ed|ing|er|ers|s)?\b/u', '/\binfect(?:ed|ion|ions|s)?\b/u' ),
			array( 'backup', '2fa', 'setup', 'login', 'hack', 'infection' ),
			$low
		);
		$words = preg_split( '/[^\p{L}\p{N}\'’-]+/u', $low, -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		foreach ( (array) $words as $w ) {
			$w = trim( str_replace( '’', "'", $w ), "'-" );
			$w = preg_replace( "/'(s|t|re|ve|ll|d|m)$/", '', $w );
			$l = function_exists( 'mb_strlen' ) ? mb_strlen( $w, 'UTF-8' ) : strlen( $w );
			if ( $l < 3 || isset( $stop[ $w ] ) || is_numeric( $w ) || false !== strpos( $w, "'" ) ) {
				continue;
			}
			$s = self::stem( $w );
			if ( isset( $stop[ $s ] ) ) {
				continue;
			}
			$out[ $s ] = isset( $out[ $s ] ) ? $out[ $s ] + 1 : 1;
			if ( is_array( $surface ) ) {
				$surface[ $s ][ $w ] = isset( $surface[ $s ][ $w ] ) ? $surface[ $s ][ $w ] + 1 : 1;
			}
		}
		return $out;
	}

	/**
	 * Split text into sentences.
	 *
	 * @param string $text Plain text.
	 * @return string[]
	 */
	public static function sentences( $text ) {
		$parts = preg_split( '/(?<=[.!?。？！])\s+|\n+/u', (string) $text, -1, PREG_SPLIT_NO_EMPTY );
		return array_values( array_filter( array_map( 'trim', (array) $parts ) ) );
	}

	/**
	 * The question sentences of a text ('' when it isn't a question).
	 *
	 * Rules: a sentence ending in a question mark (?, ？, ؟, or starting with ¿) with three words or
	 * more; or one that starts like a question ("how do I", "is there", "can someone") even without a
	 * question mark; or one with phrases such as "any tips", "I wonder", "not sure how".
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	public static function question_text( $text ) {
		$found = array();
		foreach ( self::sentences( $text ) as $s ) {
			$words = preg_split( '/\s+/u', trim( $s ) );
			$n     = count( $words );
			$low   = function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
			$low   = preg_replace( '/^(hi|hello|hey|thanks|thank you|great (post|article|guide)|nice (post|article))[,!.\s]+/u', '', $low );
			$mark  = preg_match( '/[?？؟]\s*$|^¿|\?\s*["\')]*$/u', trim( $s ) );
			if ( $mark && $n >= 3 && ! preg_match( '/^(right|really|huh|what|why not|isn\'t it|ok|okay)\?$/', trim( $low ) ) ) {
				$found[] = $s;
				continue;
			}
			if ( $n < 4 ) {
				continue;
			}
			$starts = '/^(how (do|does|did|can|could|should|would|to|much|many|long|often)|what (is|are|was|were|do|does|did|should|would|about|if|happens|kind|type)|which|why (do|does|did|is|are|would|should)|when (should|do|does|is|will)|where (do|can|should|is)|who (is|can|should)|is there|are there|is it (possible|safe|ok|okay|worth|better|necessary|normal)|can (i|you|we|someone|anyone|it)|could (i|you|someone|anyone)|should (i|we|you)|do (i|you|we) (need|have)|does (it|this|anyone)|has anyone|have you|will (it|this)|would (it|you)|cómo|qué|por qué|cuál|comment (faire|puis)|pourquoi|est-ce que|wie (kann|mache|funktioniert)|warum|was (ist|kann))\b/u';
			$phrases = '/\b(any (tips|advice|ideas?|suggestions?|recommendations?)|anyone (know|tried|have|else)|i wonder|wondering (if|whether|how|why|what)|not sure (how|if|whether|what|why)|can someone|could someone|please (explain|advise|help)|need (help|advice)|would (you|anyone) recommend|can you recommend|is it possible)\b/u';
			if ( preg_match( $starts, $low ) || preg_match( $phrases, $low ) ) {
				$found[] = $s;
			}
		}
		return implode( ' ', $found );
	}

	/**
	 * Is the text a question?
	 *
	 * @param string $text Plain text.
	 * @return bool
	 */
	public static function is_question( $text ) {
		return '' !== self::question_text( $text );
	}

	/**
	 * Sentiment word list: word => weight.
	 *
	 * @return array
	 */
	public static function lexicon() {
		static $lex = null;
		if ( null !== $lex ) {
			return $lex;
		}
		$pos = 'good great excellent awesome amazing love loved loving lovely helpful useful clear thanks thank thx appreciate appreciated perfect nice fantastic brilliant wonderful best easy easier simple solved solves works worked fixed recommend recommended informative insightful interesting glad happy pleased impressive superb outstanding valuable handy fast quick smooth reliable saved lifesaver cool enjoyed enjoy beautiful accurate thorough detailed concise bravo kudos grateful gem solid effective elegant straightforward fun inspiring agree exactly correct spot-on clearer clarified succeeded success successful better improved improvement favorite favourite welcome legit genius incredible neat respect excited exciting pleasure comprehensive practical';
		$neg = 'bad terrible awful horrible worst hate hated useless confusing confused unclear wrong error errors broken broke fail failed fails failure problem problems bug bugs crash crashed crashes slow difficult annoying annoyed frustrating frustrated frustration disappointed disappointing disappointment poor misleading outdated incorrect mistake mistakes waste wasted scam lost stuck impossible angry sad unfortunately sadly worse ugly expensive overpriced lacking missing nightmare painful ridiculous nonsense garbage rubbish sucks meh boring vague incomplete unreliable unsafe risky concerned worried worry scared complaint unhelpful irrelevant pointless shame awful hassle tedious clunky buggy spammy dangerous doubt doubtful fake rude lazy mess messy terrible broken damaged';
		$lex = array();
		foreach ( explode( ' ', $pos ) as $w ) {
			$lex[ $w ] = 1.0;
		}
		foreach ( explode( ' ', $neg ) as $w ) {
			$lex[ $w ] = -1.0;
		}
		foreach ( array( 'love', 'excellent', 'amazing', 'awesome', 'fantastic', 'brilliant', 'perfect', 'lifesaver', 'outstanding', 'superb', 'incredible' ) as $w ) {
			$lex[ $w ] = 1.6;
		}
		foreach ( array( 'hate', 'terrible', 'awful', 'horrible', 'worst', 'useless', 'scam', 'garbage', 'rubbish', 'nightmare', 'sucks' ) as $w ) {
			$lex[ $w ] = -1.6;
		}
		/**
		 * Sentiment word list (word => weight from -2 to 2).
		 *
		 * @param array $lex Words.
		 */
		$lex = (array) apply_filters( 'lkdp_sentiment_lexicon', $lex );
		return $lex;
	}

	/**
	 * Sentiment of a text from -1 (negative) to 1 (positive).
	 *
	 * Handles negation ("not helpful", "doesn't work" counts against), intensifiers ("very", "really"),
	 * "but" (what comes after weighs more) and a few emoji and emoticons.
	 *
	 * @param string $text Plain text.
	 * @return float
	 */
	public static function sentiment( $text ) {
		$lex   = self::lexicon();
		$low   = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$score = 0.0;
		foreach ( array( ':)' => 1, ':-)' => 1, ':d' => 1, '😀' => 1, '😊' => 1, '👍' => 1, '❤' => 1.2, '🙏' => 0.8, '🎉' => 1, ':(' => -1, ':-(' => -1, '😞' => -1, '😡' => -1.5, '👎' => -1.2, '😠' => -1.2 ) as $e => $v ) {
			$score += substr_count( $low, $e ) * $v;
		}
		// "doesn't work" / "not working" are complaints, not praise.
		$low      = preg_replace( "/\b(doesn'?t|does not|didn'?t|did not|don'?t|do not|isn'?t|is not|not|won'?t|can'?t|cannot|never)\s+(seem to\s+)?(work|working|works|help|helps|load|loading|fix|fixed|solve|solved)\b/", ' failnow ', str_replace( '’', "'", $low ) );
		$tokens   = preg_split( "/[^\p{L}\p{N}'-]+/u", $low, -1, PREG_SPLIT_NO_EMPTY );
		$negators = array( 'not', 'no', 'never', 'none', 'nobody', 'nothing', 'neither', 'nor', 'without', 'hardly', 'barely', "isn't", 'isnt', "wasn't", "don't", 'dont', "doesn't", 'doesnt', "didn't", 'didnt', "can't", 'cant', 'cannot', "won't", "wouldn't", "shouldn't", "aren't", "haven't", "hasn't" );
		$boost    = array(
			'very'       => 1.4,
			'really'     => 1.3,
			'so'         => 1.2,
			'extremely'  => 1.6,
			'super'      => 1.4,
			'incredibly' => 1.6,
			'totally'    => 1.3,
			'absolutely' => 1.5,
			'quite'      => 1.1,
			'truly'      => 1.3,
		);
		$neg_left = 0;
		$mult     = 1.0;
		$weight   = 1.0;
		$count    = 0;
		foreach ( (array) $tokens as $t ) {
			if ( 'failnow' === $t ) {
				$score += -1.2 * $weight;
				++$count;
				continue;
			}
			if ( 'but' === $t || 'however' === $t ) {
				$score  *= 0.6;
				$weight = 1.4;
				continue;
			}
			if ( in_array( $t, $negators, true ) ) {
				$neg_left = 3;
				continue;
			}
			if ( isset( $boost[ $t ] ) ) {
				$mult = $boost[ $t ];
				continue;
			}
			$w = isset( $lex[ $t ] ) ? $lex[ $t ] : ( isset( $lex[ self::stem( $t ) ] ) ? $lex[ self::stem( $t ) ] : 0 );
			if ( $w ) {
				if ( $neg_left > 0 ) {
					$w = -0.7 * $w;
				}
				$score += $w * $mult * $weight;
				++$count;
			}
			$mult = 1.0;
			if ( $neg_left > 0 ) {
				--$neg_left;
			}
		}
		if ( preg_match_all( '/!/', $text ) && 0.0 !== $score ) {
			$score *= 1.1;
		}
		if ( 0.0 === $score ) {
			return 0.0;
		}
		return round( max( -1, min( 1, $score / sqrt( $score * $score + 4 ) ) ), 3 );
	}

	/**
	 * Label of a sentiment value.
	 *
	 * @param float $v Value.
	 * @return string positive, negative, neutral.
	 */
	public static function mood( $v ) {
		return $v >= 0.25 ? 'positive' : ( $v <= -0.25 ? 'negative' : 'neutral' );
	}

	/**
	 * Feedback kinds and the phrases that show them.
	 *
	 * @return array key => [label, regex]
	 */
	public static function feedback_kinds() {
		return array(
			'confusing'   => array( __( 'Confusing or hard to follow', 'lekhana-discussion-pro' ), '/\b(confus\w*|hard to follow|(don\'?t|didn\'?t|do not|did not) understand|unclear|lost me|too technical|makes no sense|over my head|not clear)\b/u' ),
			'not_working' => array( __( 'Steps don\'t work', 'lekhana-discussion-pro' ), '/\b((doesn\'?t|didn\'?t|does not|did not|isn\'?t|not) (seem to )?work\w*|not working|stopped working|still (not|getting|have|has)|get(ting)? an? error|error message|broke (my|the)|crash\w*|white screen|fatal error)\b/u' ),
			'outdated'    => array( __( 'Outdated', 'lekhana-discussion-pro' ), '/\b(outdated|out of date|old version|no longer (exists?|available|works?|there)|deprecated|(has|have) changed|not there any ?more|(can\'?t|cannot|couldn\'?t) find (the|that|this) (option|setting|menu|button)|new version|interface changed)\b/u' ),
			'wrong'       => array( __( 'Mistakes or wrong information', 'lekhana-discussion-pro' ), '/\b(wrong|incorrect|mistake|typo|inaccurate|not true|misleading|factually|correction)\b/u' ),
			'more_detail' => array( __( 'Wants more detail or examples', 'lekhana-discussion-pro' ), '/\b(more (detail|details|examples?|info|depth)|(please|can you|could you) (explain|elaborate|clarify|show)|step[- ]by[- ]step|an example|(more|add|include|with|need|some) (screenshots?|images|a video|videos)|go deeper|in more depth)\b/u' ),
			'request'     => array( __( 'Asks for a new article', 'lekhana-discussion-pro' ), '/\b((could|can|would|will) you (please )?(write|cover|do|make) (a|an|about|on|something)|please (write|cover|do a post)|would love (a|an|to see|to read) (post|article|guide|tutorial|follow)|next (post|article)|follow[- ]up (post|article)|(a|an) (guide|tutorial|post|article) (on|about))\b/u' ),
		);
	}

	/**
	 * Feedback kinds found in a text.
	 *
	 * @param string $text Plain text.
	 * @return string[]
	 */
	public static function feedback( $text ) {
		$low = function_exists( 'mb_strtolower' ) ? mb_strtolower( str_replace( '’', "'", $text ), 'UTF-8' ) : strtolower( $text );
		$out = array();
		foreach ( self::feedback_kinds() as $k => $kind ) {
			if ( preg_match( $kind[1], $low ) ) {
				$out[] = $k;
			}
		}
		return $out;
	}

	/**
	 * Weighted, normalised vectors (term weighting by how rare a word is across the set).
	 *
	 * @param array $docs id => terms (stem => count).
	 * @return array vectors (id => stem => weight), idf (stem => weight), df (stem => docs).
	 */
	public static function vectors( $docs ) {
		$df = array();
		foreach ( $docs as $terms ) {
			foreach ( $terms as $t => $c ) {
				$df[ $t ] = isset( $df[ $t ] ) ? $df[ $t ] + 1 : 1;
			}
		}
		$n   = max( 1, count( $docs ) );
		$idf = array();
		foreach ( $df as $t => $d ) {
			$idf[ $t ] = log( ( $n + 1 ) / ( $d + 0.5 ) ) + 0.2;
		}
		$vec = array();
		foreach ( $docs as $id => $terms ) {
			$v   = array();
			$len = 0.0;
			foreach ( $terms as $t => $c ) {
				$v[ $t ] = ( 1 + log( $c ) ) * $idf[ $t ];
				$len    += $v[ $t ] * $v[ $t ];
			}
			$len = sqrt( $len );
			if ( $len > 0 ) {
				foreach ( $v as $t => $w ) {
					$v[ $t ] = $w / $len;
				}
			}
			$vec[ $id ] = $v;
		}
		return array(
			'vectors' => $vec,
			'idf'     => $idf,
			'df'      => $df,
		);
	}

	/**
	 * Cosine similarity of two normalised vectors.
	 *
	 * @param array $a Vector.
	 * @param array $b Vector.
	 * @return float
	 */
	public static function cosine( $a, $b ) {
		if ( count( $a ) > count( $b ) ) {
			list( $a, $b ) = array( $b, $a );
		}
		$s = 0.0;
		foreach ( $a as $t => $w ) {
			if ( isset( $b[ $t ] ) ) {
				$s += $w * $b[ $t ];
			}
		}
		return $s;
	}

	/**
	 * Most frequent surface word of a stem.
	 *
	 * @param string $stem    Stem.
	 * @param array  $surface Surface forms.
	 * @return string
	 */
	public static function word( $stem, $surface ) {
		if ( empty( $surface[ $stem ] ) ) {
			return $stem;
		}
		arsort( $surface[ $stem ] );
		return (string) key( $surface[ $stem ] );
	}

	/* ------------------------------------------------------------------ *
	 * Data
	 * ------------------------------------------------------------------ */

	/**
	 * Approved reader comments (newest first).
	 *
	 * @param array $args post_id, limit, since (UTC), questions (only comments marked as questions).
	 * @return object[] ID, post, parent, author, email, user, content, date, text.
	 */
	public static function comments( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'post_id'   => 0,
				'limit'     => 1500,
				'since'     => '',
				'questions' => false,
			)
		);
		$where = "c.comment_approved = '1' AND c.comment_type IN ('', 'comment')";
		$vals  = array();
		$join  = '';
		if ( $args['post_id'] ) {
			$where .= ' AND c.comment_post_ID = %d';
			$vals[] = (int) $args['post_id'];
		}
		if ( '' !== $args['since'] ) {
			$where .= ' AND c.comment_date_gmt >= %s';
			$vals[] = $args['since'];
		}
		if ( $args['questions'] ) {
			$join   = " INNER JOIN {$wpdb->commentmeta} q ON q.comment_id = c.comment_ID AND q.meta_key = '_lkdp_question' AND q.meta_value = '1'";
		}
		$vals[] = (int) $args['limit'];
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT c.comment_ID AS ID, c.comment_post_ID AS post, c.comment_parent AS parent, c.comment_author AS author, LOWER(c.comment_author_email) AS email, c.user_id AS user, c.comment_content AS content, c.comment_date_gmt AS date FROM {$wpdb->comments} c{$join} WHERE {$where} ORDER BY c.comment_date_gmt DESC LIMIT %d", $vals ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Built from fixed parts with placeholders.
		$ids    = array();
		foreach ( (array) $rows as $r ) {
			$r->text = self::plain( $r->content );
			$ids[]   = (int) $r->ID;
		}
		if ( $ids ) {
			update_meta_cache( 'comment', $ids );
		}
		return (array) $rows;
	}

	/**
	 * People who answer for the site: users who can write or moderate.
	 *
	 * @return int[]
	 */
	public static function staff_ids() {
		static $ids = null;
		if ( null === $ids ) {
			$ids = array_map(
				'intval',
				get_users(
					array(
						'capability' => 'edit_posts',
						'fields'     => 'ID',
						'number'     => 500,
					)
				)
			);
		}
		return $ids;
	}

	/**
	 * Is a comment by the team or by the article's author/co-authors?
	 *
	 * @param object|WP_Comment $c Comment row (user, email, post) or WP_Comment.
	 * @return bool
	 */
	public static function by_staff( $c ) {
		$uid   = isset( $c->user ) ? (int) $c->user : (int) $c->user_id;
		$email = isset( $c->email ) ? $c->email : strtolower( $c->comment_author_email );
		$pid   = isset( $c->post ) ? (int) $c->post : (int) $c->comment_post_ID;
		if ( $uid && in_array( $uid, self::staff_ids(), true ) ) {
			return true;
		}
		$post = get_post( $pid );
		if ( ! $post ) {
			return false;
		}
		$authors = array( (int) $post->post_author );
		$co      = get_post_meta( $pid, '_lkbp_coauthors', true );
		foreach ( is_array( $co ) ? $co : array() as $id ) {
			$authors[] = (int) $id;
		}
		if ( $uid && in_array( $uid, $authors, true ) ) {
			return true;
		}
		foreach ( $authors as $aid ) {
			$u = get_userdata( $aid );
			if ( $u && strtolower( $u->user_email ) === $email ) {
				return true;
			}
		}
		return false;
	}

	/* ------------------------------------------------------------------ *
	 * Scanning comments (question, sentiment, answered)
	 * ------------------------------------------------------------------ */

	/**
	 * A new comment.
	 *
	 * @param int        $id       Comment.
	 * @param int|string $approved Status.
	 */
	public static function on_comment( $id, $approved ) {
		self::scan_one( $id );
		if ( 1 === (int) $approved && 'spam' !== $approved ) {
			self::mark_parent_answered( get_comment( $id ) );
		}
	}

	/**
	 * Approved later: a team reply answers its parent.
	 *
	 * @param string     $new_status New.
	 * @param string     $old_status Old.
	 * @param WP_Comment $comment    Comment.
	 */
	public static function on_status( $new_status, $old_status, $comment ) {
		if ( 'approved' === $new_status && 'approved' !== $old_status ) {
			self::mark_parent_answered( $comment );
		}
	}

	/**
	 * Mark the parent as answered when the team or the author replies to a question.
	 *
	 * @param WP_Comment|null $c Reply.
	 */
	public static function mark_parent_answered( $c ) {
		if ( ! $c || ! $c->comment_parent || ! self::by_staff( $c ) ) {
			return;
		}
		if ( '1' === (string) get_comment_meta( $c->comment_parent, '_lkdp_question', true ) ) {
			update_comment_meta( $c->comment_parent, '_lkdp_answered', 1 );
		}
	}

	/**
	 * Work out question and sentiment for one comment.
	 *
	 * @param int $id Comment.
	 */
	public static function scan_one( $id ) {
		$c = get_comment( $id );
		if ( ! $c || ! in_array( $c->comment_type, array( '', 'comment' ), true ) ) {
			return;
		}
		$text = self::plain( $c->comment_content );
		if ( ! get_comment_meta( $id, '_lkdp_q_manual', true ) ) {
			// A question from the team itself is not a reader question.
			$q = ! self::by_staff( $c ) && self::is_question( $text );
			update_comment_meta( $id, '_lkdp_question', $q ? 1 : 0 );
		}
		update_comment_meta( $id, '_lkdp_sentiment', self::sentiment( $text ) );
		update_comment_meta( $id, '_lkdp_scanned', self::SCAN_VER );
	}

	/**
	 * Scan comments that were never scanned (older comments), a batch at a time.
	 *
	 * @param int $limit Batch size.
	 * @return array done (this batch), left.
	 */
	public static function scan_batch( $limit = 300 ) {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT c.comment_ID FROM {$wpdb->comments} c LEFT JOIN {$wpdb->commentmeta} m ON m.comment_id = c.comment_ID AND m.meta_key = '_lkdp_scanned' WHERE m.meta_id IS NULL AND c.comment_approved IN ('0', '1') AND c.comment_type IN ('', 'comment') ORDER BY c.comment_ID DESC LIMIT %d", $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Finds unscanned comments.
		foreach ( (array) $ids as $id ) {
			self::scan_one( (int) $id );
		}
		// Answered: questions with a team reply.
		foreach ( (array) $ids as $id ) {
			$c = get_comment( (int) $id );
			if ( $c && '1' === (string) $c->comment_approved ) {
				self::mark_parent_answered( $c );
			}
		}
		return array(
			'done' => count( (array) $ids ),
			'left' => self::unscanned(),
		);
	}

	/**
	 * Comments not scanned yet.
	 *
	 * @return int
	 */
	public static function unscanned() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} c LEFT JOIN {$wpdb->commentmeta} m ON m.comment_id = c.comment_ID AND m.meta_key = '_lkdp_scanned' WHERE m.meta_id IS NULL AND c.comment_approved IN ('0', '1') AND c.comment_type IN ('', 'comment')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Count for a progress bar.
	}

	/* ------------------------------------------------------------------ *
	 * Questions and answers
	 * ------------------------------------------------------------------ */

	/**
	 * Unanswered reader questions: no reply from the team or the author, not marked answered.
	 *
	 * @param int $post_id Only this article (0 = all).
	 * @param int $limit   Most to look at.
	 * @return object[] Comment rows with ->question (text).
	 */
	public static function unanswered( $post_id = 0, $limit = 400 ) {
		global $wpdb;
		$rows = self::comments(
			array(
				'post_id'   => $post_id,
				'limit'     => $limit,
				'questions' => true,
			)
		);
		if ( ! $rows ) {
			return array();
		}
		$ids     = wp_list_pluck( $rows, 'ID' );
		$replies = $wpdb->get_results( $wpdb->prepare( "SELECT comment_ID AS ID, comment_parent AS parent, comment_post_ID AS post, user_id AS user, LOWER(comment_author_email) AS email FROM {$wpdb->comments} WHERE comment_approved = '1' AND comment_parent IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', $ids ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders built from the count.
		$by_team = array();
		foreach ( (array) $replies as $r ) {
			if ( self::by_staff( $r ) ) {
				$by_team[ (int) $r->parent ] = true;
			}
		}
		$out = array();
		foreach ( $rows as $r ) {
			if ( isset( $by_team[ (int) $r->ID ] ) || get_comment_meta( $r->ID, '_lkdp_answered', true ) ) {
				continue;
			}
			$r->question = self::question_text( $r->text );
			$r->question = '' !== $r->question ? $r->question : $r->text;
			$out[]       = $r;
		}
		return $out;
	}

	/**
	 * Number of unanswered questions (used by the team digest).
	 *
	 * @return int
	 */
	public static function unanswered_count() {
		$n = get_transient( 'lkdp_unanswered_count' );
		if ( false === $n ) {
			$n = count( self::unanswered( 0, 1000 ) );
			set_transient( 'lkdp_unanswered_count', $n, HOUR_IN_SECONDS );
		}
		return (int) $n;
	}

	/**
	 * Group questions into topics (heuristic).
	 *
	 * A greedy cover: the topic word that the most uncovered questions share (weighted by how specific it
	 * is) becomes a topic, its questions are covered, and so on. Each question then joins the chosen
	 * topic word it leans on most. Words found in more than 45% of the questions are too general.
	 *
	 * @param object[] $rows     Question rows (ID, question/text, post).
	 * @param int      $min_size Smallest topic.
	 * @param int      $max      Most topics.
	 * @return array topics: [ key, label, words, ids, posts ] and 'other' ids.
	 */
	public static function cluster( $rows, $min_size = 2, $max = 12 ) {
		$surface = array();
		$docs    = array();
		$texts   = array();
		foreach ( $rows as $r ) {
			$q = isset( $r->question ) && '' !== $r->question ? $r->question : self::question_text( $r->text );
			$q = '' !== $q ? $q : $r->text;
			$t = self::terms( $q, $surface );
			if ( count( $t ) < 1 ) {
				$t = self::terms( $r->text, $surface );
			}
			if ( $t ) {
				$docs[ (int) $r->ID ]  = $t;
				$texts[ (int) $r->ID ] = $q;
			}
		}
		$n = count( $docs );
		if ( ! $n ) {
			return array(
				'topics' => array(),
				'other'  => array(),
			);
		}
		$v       = self::vectors( $docs );
		$limit   = max( $min_size, (int) ceil( 0.45 * $n ) );
		$covered = array();
		$seeds   = array();
		while ( count( $seeds ) < $max ) {
			$best  = '';
			$score = 0.0;
			$cnt   = array();
			foreach ( $docs as $id => $terms ) {
				if ( isset( $covered[ $id ] ) ) {
					continue;
				}
				foreach ( $terms as $t => $c ) {
					$cnt[ $t ] = isset( $cnt[ $t ] ) ? $cnt[ $t ] + 1 : 1;
				}
			}
			foreach ( $cnt as $t => $c ) {
				if ( $c < $min_size || ( $n >= 8 && $v['df'][ $t ] > $limit ) || isset( $seeds[ $t ] ) ) {
					continue;
				}
				$s = $c * sqrt( $v['idf'][ $t ] );
				if ( $s > $score || ( $s === $score && strcmp( $t, $best ) < 0 ) ) {
					$best  = $t;
					$score = $s;
				}
			}
			if ( '' === $best ) {
				break;
			}
			$seeds[ $best ] = true;
			foreach ( $docs as $id => $terms ) {
				if ( isset( $terms[ $best ] ) ) {
					$covered[ $id ] = true;
				}
			}
		}
		// Each question goes to the seed it leans on most.
		$groups = array();
		$other  = array();
		foreach ( $docs as $id => $terms ) {
			$pick = '';
			$w    = 0.0;
			foreach ( array_keys( $seeds ) as $s ) {
				if ( isset( $v['vectors'][ $id ][ $s ] ) && $v['vectors'][ $id ][ $s ] > $w ) {
					$pick = $s;
					$w    = $v['vectors'][ $id ][ $s ];
				}
			}
			if ( '' === $pick ) {
				$other[] = $id;
			} else {
				$groups[ $pick ][] = $id;
			}
		}
		$post_of = array();
		foreach ( $rows as $r ) {
			$post_of[ (int) $r->ID ] = (int) $r->post;
		}
		$topics = array();
		foreach ( $groups as $seed => $ids ) {
			if ( count( $ids ) < $min_size ) {
				$other = array_merge( $other, $ids );
				continue;
			}
			// Second word: what these questions also share most.
			$co = array();
			foreach ( $ids as $id ) {
				foreach ( $docs[ $id ] as $t => $c ) {
					if ( $t !== $seed ) {
						$co[ $t ] = ( isset( $co[ $t ] ) ? $co[ $t ] : 0 ) + $v['vectors'][ $id ][ $t ];
					}
				}
			}
			arsort( $co );
			$words = array( self::word( $seed, $surface ) );
			foreach ( array_slice( array_keys( $co ), 0, 4 ) as $t ) {
				$words[] = self::word( $t, $surface );
			}
			$posts = array();
			foreach ( $ids as $id ) {
				$posts[ $post_of[ $id ] ] = isset( $posts[ $post_of[ $id ] ] ) ? $posts[ $post_of[ $id ] ] + 1 : 1;
			}
			arsort( $posts );
			// Most central question first.
			$central = array();
			foreach ( $ids as $a ) {
				$sum = 0.0;
				foreach ( $ids as $b ) {
					if ( $a !== $b ) {
						$sum += self::cosine( $v['vectors'][ $a ], $v['vectors'][ $b ] );
					}
				}
				$central[ $a ] = $sum;
			}
			arsort( $central );
			$ids      = array_keys( $central );
			$topics[] = array(
				'key'   => substr( md5( $seed ), 0, 10 ),
				'label' => $words[0],
				'words' => $words,
				'ids'   => $ids,
				'texts' => array_intersect_key( $texts, array_flip( $ids ) ),
				'posts' => $posts,
			);
		}
		usort(
			$topics,
			static function ( $a, $b ) {
				return count( $b['ids'] ) <=> count( $a['ids'] );
			}
		);
		return array(
			'topics' => $topics,
			'other'  => $other,
		);
	}

	/**
	 * Turn a reader question into an article title ("How do I remove malware from my site?" becomes
	 * "How to Remove Malware from Your Site").
	 *
	 * @param string $q Question.
	 * @return string
	 */
	public static function question_to_title( $q ) {
		$q = trim( preg_replace( '/\s+/', ' ', (string) $q ) );
		// Use the last question sentence; drop greetings.
		$parts = preg_split( '/(?<=[.!?])\s+/', $q );
		foreach ( array_reverse( (array) $parts ) as $p ) {
			if ( false !== strpos( $p, '?' ) ) {
				$q = $p;
				break;
			}
		}
		$q   = preg_replace( '/^(hi|hello|hey|thanks|thank you|great (post|article)|also|so|and|but|ok|okay)[,!.\s]+/i', '', $q );
		$q   = rtrim( $q, " ?!.\t" );
		$low = strtolower( $q );
		$swap = static function ( $s ) {
			$map = array(
				'/\bmy\b/i'     => 'your',
				'/\bmine\b/i'   => 'yours',
				'/\bi\'m\b/i'   => 'you\'re',
				'/\bi am\b/i'   => 'you are',
				'/\b[iI]\b/'    => 'you',
				'/\bme\b/i'     => 'you',
				'/\bmyself\b/i' => 'yourself',
				'/\bwe\b/i'     => 'you',
				'/\bour\b/i'    => 'your',
				'/\bus\b/'      => 'you',
			);
			return preg_replace( array_keys( $map ), array_values( $map ), $s );
		};
		if ( preg_match( '/^how (do|can|should|would|could) (i|we|you|one) (.+)$/i', $q, $m ) ) {
			$title = 'How to ' . $swap( $m[3] );
		} elseif ( preg_match( '/^how to (.+)$/i', $q, $m ) ) {
			$title = 'How to ' . $swap( $m[1] );
		} elseif ( preg_match( '/^(what|which) (is|are) the best (.+?)( for (.+))?$/i', $q, $m ) ) {
			$title = 'The Best ' . $swap( $m[3] ) . ( ! empty( $m[5] ) ? ' for ' . $swap( $m[5] ) : '' );
		} elseif ( preg_match( '/^(should|do|can) (i|we) (.+)$/i', $q, $m ) ) {
			$title = ucfirst( strtolower( $m[1] ) ) . ' You ' . $swap( $m[3] ) . '?';
		} elseif ( preg_match( '/^(is|are|does|do|can|will|would) (.+)$/i', $q ) ) {
			$title = $swap( $q ) . '?';
		} elseif ( preg_match( '/^(what|why|when|where|who|which) .+$/i', $low ) ) {
			$title = $swap( $q ) . '?';
		} else {
			$title = $swap( $q );
		}
		$words = preg_split( '/\s+/', $title );
		if ( count( $words ) > 14 ) {
			$title = implode( ' ', array_slice( $words, 0, 14 ) ) . '…';
		}
		return self::title_case( $title );
	}

	/**
	 * Title Case for English titles (short words stay lower case).
	 *
	 * @param string $t Title.
	 * @return string
	 */
	public static function title_case( $t ) {
		$small = array( 'a', 'an', 'and', 'as', 'at', 'but', 'by', 'for', 'from', 'in', 'into', 'nor', 'of', 'on', 'or', 'over', 'the', 'to', 'vs', 'via', 'with' );
		$words = explode( ' ', $t );
		foreach ( $words as $i => $w ) {
			$lw = strtolower( $w );
			if ( $i > 0 && in_array( $lw, $small, true ) ) {
				$words[ $i ] = $lw;
			} elseif ( preg_match( '/^[a-z]/', $w ) ) {
				$words[ $i ] = ucfirst( $w );
			}
		}
		return implode( ' ', $words );
	}

	/**
	 * A topic word for display: "2fa" and "ssl" in capitals, other words with a capital first letter.
	 *
	 * @param string $label Topic word.
	 * @return string
	 */
	public static function label_text( $label ) {
		$label = (string) $label;
		return ( strlen( $label ) <= 3 || preg_match( '/\d/', $label ) ) ? strtoupper( $label ) : ucfirst( $label );
	}

	/**
	 * Suggested titles for a topic.
	 *
	 * @param array $topic Topic.
	 * @return string[]
	 */
	public static function titles( $topic ) {
		$label  = $topic['label'];
		$n      = count( $topic['ids'] );
		$shown  = self::label_text( $label );
		$titles = array();
		$need   = self::stem( strtolower( (string) $label ) );
		foreach ( array_slice( $topic['ids'], 0, 8 ) as $id ) {
			$t = self::question_to_title( $topic['texts'][ $id ] );
			// A title must name the topic and must not end on a vague word ("...do this?").
			if ( '' === $t || preg_match( '/\b(this|that|it|these|those|them|one)\??$/i', $t ) ) {
				continue;
			}
			$surface = array();
			if ( ! in_array( $need, self::terms( $t, $surface ), true ) && false === stripos( $t, (string) $label ) ) {
				continue;
			}
			if ( ! in_array( $t, $titles, true ) ) {
				$titles[] = $t;
			}
			if ( count( $titles ) >= 2 ) {
				break;
			}
		}
		/* translators: 1: topic word, 2: number of questions. */
		$titles[] = self::title_case( sprintf( __( '%1$s: Answers to Your %2$d Most Asked Questions', 'lekhana-discussion-pro' ), $shown, $n ) );
		if ( isset( $topic['words'][1] ) ) {
			/* translators: 1: topic word, 2: related word. */
			$titles[] = self::title_case( sprintf( __( 'A Complete Guide to %1$s and %2$s', 'lekhana-discussion-pro' ), $shown, $topic['words'][1] ) );
		}
		return array_values( array_unique( $titles ) );
	}

	/**
	 * Content opportunities (cached for an hour).
	 *
	 * @param int  $post_id Only this article (0 = whole site).
	 * @param bool $fresh   Rebuild.
	 * @return array generated, count (questions), topics, other.
	 */
	public static function opportunities( $post_id = 0, $fresh = false ) {
		$key  = 'lkdp_opps_' . (int) $post_id;
		$data = $fresh ? false : get_transient( $key );
		if ( is_array( $data ) ) {
			return $data;
		}
		$rows = self::comments(
			array(
				'post_id'   => $post_id,
				'limit'     => 1500,
				'questions' => true,
			)
		);
		$res  = self::cluster( $rows, 2, 12 );
		foreach ( $res['topics'] as $i => $t ) {
			$res['topics'][ $i ]['titles'] = self::titles( $t );
			$res['topics'][ $i ]['source'] = 'auto';
		}
		$data = array(
			'generated' => time(),
			'count'     => count( $rows ),
			'topics'    => $res['topics'],
			'other'     => $res['other'],
			'post_id'   => (int) $post_id,
		);
		set_transient( $key, $data, HOUR_IN_SECONDS );
		return $data;
	}

	/**
	 * Similar questions asked across articles, with the earlier one's answer.
	 *
	 * @param float $min   Similarity needed.
	 * @param int   $limit Questions compared (newest).
	 * @return array pairs: newer, older, score, answer (comment ID or 0).
	 */
	public static function duplicates( $min = 0.42, $limit = 600 ) {
		$rows = self::comments(
			array(
				'limit'     => $limit,
				'questions' => true,
			)
		);
		$docs = array();
		$by   = array();
		foreach ( $rows as $r ) {
			$q = self::question_text( $r->text );
			$t = self::terms( '' !== $q ? $q : $r->text );
			if ( count( $t ) >= 2 ) {
				$docs[ (int) $r->ID ] = $t;
				$by[ (int) $r->ID ]   = $r;
			}
		}
		$v = self::vectors( $docs );
		// Only compare questions that share a word.
		$index = array();
		foreach ( $docs as $id => $terms ) {
			foreach ( $terms as $t => $c ) {
				$index[ $t ][] = $id;
			}
		}
		$pairs = array();
		$seen  = array();
		foreach ( $docs as $a => $terms ) {
			$cands = array();
			foreach ( $terms as $t => $c ) {
				if ( count( $index[ $t ] ) > 200 ) {
					continue;
				}
				foreach ( $index[ $t ] as $b ) {
					if ( $b !== $a ) {
						$cands[ $b ] = true;
					}
				}
			}
			foreach ( array_keys( $cands ) as $b ) {
				$k = min( $a, $b ) . '-' . max( $a, $b );
				if ( isset( $seen[ $k ] ) ) {
					continue;
				}
				$seen[ $k ] = true;
				$s          = self::cosine( $v['vectors'][ $a ], $v['vectors'][ $b ] );
				if ( $s >= $min ) {
					$new     = strcmp( $by[ $a ]->date, $by[ $b ]->date ) >= 0 ? $by[ $a ] : $by[ $b ];
					$old     = $new === $by[ $a ] ? $by[ $b ] : $by[ $a ];
					$pairs[] = array(
						'newer'  => $new,
						'older'  => $old,
						'score'  => round( $s, 2 ),
						'answer' => self::best_answer( (int) $old->ID ),
					);
				}
			}
		}
		usort(
			$pairs,
			static function ( $x, $y ) {
				return ( (int) (bool) $y['answer'] <=> (int) (bool) $x['answer'] ) ?: ( $y['score'] <=> $x['score'] );
			}
		);
		return array_slice( $pairs, 0, 60 );
	}

	/**
	 * Best reply to a comment: from the team or author first, then featured, then most liked, then longest.
	 *
	 * @param int $id Comment.
	 * @return int Reply ID or 0.
	 */
	public static function best_answer( $id ) {
		$replies = get_comments(
			array(
				'parent' => $id,
				'status' => 'approve',
				'type'   => 'comment',
				'number' => 30,
			)
		);
		$best    = 0;
		$score   = -1.0;
		foreach ( $replies as $r ) {
			$s = 0.0;
			if ( self::by_staff( $r ) ) {
				$s += 5;
			}
			if ( get_comment_meta( $r->comment_ID, '_lkdp_featured', true ) ) {
				$s += 4;
			}
			$s += max( -2, min( 6, (float) get_comment_meta( $r->comment_ID, '_lkdp_score', true ) ) );
			$s += min( 2, str_word_count( wp_strip_all_tags( $r->comment_content ) ) / 40 );
			if ( self::is_question( self::plain( $r->comment_content ) ) && ! self::by_staff( $r ) ) {
				$s -= 2; // A follow-up question is not an answer.
			}
			if ( $s > $score ) {
				$score = $s;
				$best  = (int) $r->comment_ID;
			}
		}
		return $score > 0 ? $best : 0;
	}

	/* ------------------------------------------------------------------ *
	 * Summaries
	 * ------------------------------------------------------------------ */

	/**
	 * Extractive summary of an article's discussion.
	 *
	 * Sentences are scored by how many of the discussion's characteristic words they hold (weighted by
	 * how specific each word is to this discussion), boosted by likes and featured comments; similar
	 * sentences and more than two sentences per person are skipped.
	 *
	 * @param int $post_id Article.
	 * @param int $count   Sentences.
	 * @return array points, themes, questions, mood (counts), comments, people.
	 */
	public static function extractive_summary( $post_id, $count = 5 ) {
		$rows = self::comments(
			array(
				'post_id' => $post_id,
				'limit'   => 600,
			)
		);
		$out  = array(
			'points'    => array(),
			'themes'    => array(),
			'questions' => array(),
			'mood'      => array(
				'positive' => 0,
				'neutral'  => 0,
				'negative' => 0,
			),
			'comments'  => count( $rows ),
			'people'    => count( array_unique( wp_list_pluck( $rows, 'email' ) ) ),
		);
		if ( ! $rows ) {
			return $out;
		}
		$surface = array();
		$docs    = array();
		$sents   = array();
		foreach ( $rows as $r ) {
			$docs[ (int) $r->ID ] = self::terms( $r->text, $surface );
			$s                    = get_comment_meta( $r->ID, '_lkdp_sentiment_ai', true );
			$s                    = '' !== $s ? (float) $s : self::sentiment( $r->text );
			++$out['mood'][ self::mood( $s ) ];
			$boost = 1 + 0.15 * max( 0, min( 10, (float) get_comment_meta( $r->ID, '_lkdp_score', true ) ) ) + ( get_comment_meta( $r->ID, '_lkdp_featured', true ) ? 0.6 : 0 ) + ( self::by_staff( $r ) ? 0.3 : 0 );
			foreach ( self::sentences( $r->text ) as $i => $sentence ) {
				$wc = str_word_count( $sentence );
				if ( $wc < 6 || $wc > 45 || preg_match( '/^(thanks|thank you|great|awesome|nice)\b[^.]{0,30}[.!]?$/i', $sentence ) ) {
					continue;
				}
				$sents[] = array(
					'id'     => (int) $r->ID,
					'author' => $r->author,
					'email'  => $r->email,
					'text'   => $sentence,
					'terms'  => self::terms( $sentence ),
					'boost'  => $boost * ( 0 === $i ? 1.1 : 1 ),
					'date'   => $r->date,
				);
			}
		}
		$v = self::vectors( $docs );
		// Discussion themes: words used by many people, weighted by specificity.
		$theme = array();
		foreach ( $v['df'] as $t => $df ) {
			if ( $df >= 2 ) {
				$theme[ $t ] = $df * $v['idf'][ $t ];
			}
		}
		arsort( $theme );
		foreach ( array_slice( array_keys( $theme ), 0, 6 ) as $t ) {
			$out['themes'][] = self::word( $t, $surface );
		}
		// Score sentences.
		foreach ( $sents as $i => $s ) {
			$sum = 0.0;
			foreach ( $s['terms'] as $t => $c ) {
				$sum += isset( $theme[ $t ] ) ? $theme[ $t ] : 0;
			}
			$sents[ $i ]['score'] = $sum / sqrt( max( 4, count( $s['terms'] ) ) ) * $s['boost'];
			$sents[ $i ]['vec']   = self::vectors( array( 0 => $s['terms'] ) )['vectors'][0];
		}
		usort(
			$sents,
			static function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);
		$picked = array();
		$per    = array();
		foreach ( $sents as $s ) {
			if ( count( $picked ) >= $count ) {
				break;
			}
			if ( isset( $per[ $s['email'] ] ) && $per[ $s['email'] ] >= 2 ) {
				continue;
			}
			$dup = false;
			foreach ( $picked as $p ) {
				if ( self::cosine( $p['vec'], $s['vec'] ) > 0.5 ) {
					$dup = true;
					break;
				}
			}
			if ( $dup ) {
				continue;
			}
			$per[ $s['email'] ] = isset( $per[ $s['email'] ] ) ? $per[ $s['email'] ] + 1 : 1;
			$picked[]           = $s;
		}
		usort(
			$picked,
			static function ( $a, $b ) {
				return strcmp( $a['date'], $b['date'] );
			}
		);
		foreach ( $picked as $p ) {
			$out['points'][] = array(
				'text'   => $p['text'],
				'author' => $p['author'],
				'id'     => $p['id'],
			);
		}
		foreach ( self::unanswered( $post_id, 200 ) as $q ) {
			$out['questions'][] = array(
				'text' => wp_trim_words( $q->question, 30, '…' ),
				'id'   => (int) $q->ID,
			);
			if ( count( $out['questions'] ) >= 5 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Build and store a summary.
	 *
	 * @param int  $post_id Article.
	 * @param bool $ai      Use AI.
	 * @return array|WP_Error Stored summary.
	 */
	public static function summarize( $post_id, $ai = false ) {
		$auto = self::extractive_summary( $post_id );
		$data = array(
			'source'   => 'auto',
			'time'     => time(),
			'count'    => $auto['comments'],
			'auto'     => $auto,
			'summary'  => '',
			'points'   => array(),
			'open'     => array(),
			'mood'     => '',
		);
		if ( $ai ) {
			$res = self::ai_summary( $post_id );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			$data = array_merge( $data, $res, array( 'source' => 'ai' ) );
		}
		update_post_meta( $post_id, '_lkdp_summary', $data );
		return $data;
	}

	/**
	 * Comments as compact text for the AI (newest 150, each shortened).
	 *
	 * @param int $post_id Article.
	 * @param int $max     Characters.
	 * @return string
	 */
	public static function transcript( $post_id, $max = 30000 ) {
		$rows = array_reverse(
			self::comments(
				array(
					'post_id' => $post_id,
					'limit'   => 150,
				)
			)
		);
		$out  = '';
		foreach ( $rows as $r ) {
			$line = '[#' . $r->ID . ( $r->parent ? ' reply to #' . $r->parent : '' ) . '] ' . $r->author . ( self::by_staff( $r ) ? ' (site team)' : '' ) . ': ' . wp_html_excerpt( $r->text, 600, '…' ) . "\n";
			if ( strlen( $out ) + strlen( $line ) > $max ) {
				break;
			}
			$out .= $line;
		}
		return $out;
	}

	/**
	 * AI summary of a discussion.
	 *
	 * @param int $post_id Article.
	 * @return array|WP_Error summary, points, open, mood.
	 */
	public static function ai_summary( $post_id ) {
		if ( ! class_exists( 'LKDP_AI' ) || ! LKDP_AI::ready() ) {
			return new WP_Error( 'lkdp_ai', __( 'Add an AI key in Lekhana Blog › Settings to use this.', 'lekhana-discussion-pro' ) );
		}
		$post = get_post( $post_id );
		$text = self::transcript( $post_id );
		if ( ! $post || '' === $text ) {
			return new WP_Error( 'lkdp_empty', __( 'This article has no approved comments yet.', 'lekhana-discussion-pro' ) );
		}
		$schema = array(
			'type'                 => 'object',
			'properties'           => array(
				'summary' => array( 'type' => 'string' ),
				'points'  => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'open'    => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'mood'    => array( 'type' => 'string' ),
			),
			'required'             => array( 'summary', 'points', 'open', 'mood' ),
			'additionalProperties' => false,
		);
		$system = 'You summarise the reader discussion under a blog article for the site owner. Write in the language most comments use. "summary": 2-3 plain sentences on what readers talked about. "points": up to 5 short key points (agreements, disagreements, tips readers shared). "open": up to 5 questions readers asked that the site team has not answered yet. "mood": one short phrase on the overall tone. Only use what is in the comments; do not invent facts.';
		$user   = 'Article: ' . get_the_title( $post ) . "\n\nComments (oldest first):\n" . $text;
		$res    = self::ai_json( $system, $user, $schema, 1500 );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array(
			'summary' => sanitize_textarea_field( (string) $res['summary'] ),
			'points'  => array_slice( array_map( 'sanitize_text_field', (array) $res['points'] ), 0, 5 ),
			'open'    => array_slice( array_map( 'sanitize_text_field', (array) $res['open'] ), 0, 5 ),
			'mood'    => sanitize_text_field( (string) $res['mood'] ),
		);
	}

	/**
	 * Call LKDP_AI::json and count the call.
	 *
	 * @param string $system System.
	 * @param string $user   User.
	 * @param array  $schema Schema.
	 * @param int    $tokens Max tokens.
	 * @return array|WP_Error
	 */
	public static function ai_json( $system, $user, $schema, $tokens = 2000 ) {
		if ( ! class_exists( 'LKDP_AI' ) || ! LKDP_AI::ready() ) {
			return new WP_Error( 'lkdp_ai', __( 'Add an AI key in Lekhana Blog › Settings to use this.', 'lekhana-discussion-pro' ) );
		}
		self::count_ai();
		$res = LKDP_AI::json( $system, $user, $schema, $tokens );
		if ( ! is_wp_error( $res ) ) {
			foreach ( $schema['required'] as $k ) {
				if ( ! array_key_exists( $k, $res ) ) {
					return new WP_Error( 'lkdp_ai_shape', __( 'The AI service sent an answer that could not be used. Please try again.', 'lekhana-discussion-pro' ) );
				}
			}
		}
		return $res;
	}

	/**
	 * Count AI calls per day (shown on the screen).
	 */
	private static function count_ai() {
		$log = get_option( self::AI_LOG, array() );
		$log = is_array( $log ) ? $log : array();
		$day = wp_date( 'Y-m-d' );
		$log[ $day ] = isset( $log[ $day ] ) ? $log[ $day ] + 1 : 1;
		update_option( self::AI_LOG, array_slice( $log, -30, null, true ), false );
	}

	/* ------------------------------------------------------------------ *
	 * Article suggestions and replies
	 * ------------------------------------------------------------------ */

	/**
	 * Word vectors of published articles (cached for a day, rebuilt when an article is saved).
	 *
	 * @return array post_id => vector, plus '_idf'.
	 */
	public static function article_index() {
		$idx = get_transient( 'lkdp_article_index' );
		if ( is_array( $idx ) ) {
			return $idx;
		}
		$types = class_exists( 'Lekhana_Settings' ) ? Lekhana_Settings::post_types() : array( 'post' );
		$posts = get_posts(
			array(
				'post_type'        => $types,
				'post_status'      => 'publish',
				'numberposts'      => 1500,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => false,
			)
		);
		$docs  = array();
		foreach ( $posts as $p ) {
			$title = get_the_title( $p );
			preg_match_all( '#<h[2-3][^>]*>(.*?)</h[2-3]>#is', $p->post_content, $hm );
			$tags  = wp_get_post_terms( $p->ID, array( 'post_tag', 'category' ), array( 'fields' => 'names' ) );
			$text  = str_repeat( $title . ' ', 3 ) . ' ' . implode( ' ', is_wp_error( $tags ) ? array() : $tags ) . ' ' . wp_strip_all_tags( implode( ' ', $hm[1] ) ) . ' ' . $p->post_excerpt . ' ' . wp_trim_words( wp_strip_all_tags( strip_shortcodes( $p->post_content ) ), 250, '' );
			$terms = self::terms( $text );
			if ( $terms ) {
				$docs[ $p->ID ] = $terms;
			}
		}
		$v           = self::vectors( $docs );
		$idx         = $v['vectors'];
		$idx['_idf'] = $v['idf'];
		set_transient( 'lkdp_article_index', $idx, DAY_IN_SECONDS );
		return $idx;
	}

	/**
	 * Forget the article index when an article changes.
	 *
	 * @param int $post_id Post.
	 */
	public static function forget_index( $post_id ) {
		if ( ! wp_is_post_revision( $post_id ) && ! wp_is_post_autosave( $post_id ) ) {
			delete_transient( 'lkdp_article_index' );
		}
	}

	/**
	 * Existing articles that answer a comment.
	 *
	 * @param WP_Comment $c     Comment.
	 * @param int        $limit Results.
	 * @return array [id, title, url, score]
	 */
	public static function suggest_articles( $c, $limit = 3 ) {
		$idx = self::article_index();
		$idf = isset( $idx['_idf'] ) ? $idx['_idf'] : array();
		unset( $idx['_idf'] );
		$text  = self::plain( $c->comment_content );
		$q     = self::question_text( $text );
		$terms = self::terms( '' !== $q ? $q . ' ' . $q . ' ' . $text : $text );
		$vec   = array();
		$len   = 0.0;
		foreach ( $terms as $t => $n ) {
			if ( isset( $idf[ $t ] ) ) {
				$vec[ $t ] = ( 1 + log( $n ) ) * $idf[ $t ];
				$len      += $vec[ $t ] * $vec[ $t ];
			}
		}
		if ( $len <= 0 ) {
			return array();
		}
		$len = sqrt( $len );
		foreach ( $vec as $t => $w ) {
			$vec[ $t ] = $w / $len;
		}
		$scores = array();
		foreach ( $idx as $pid => $pv ) {
			if ( (int) $pid === (int) $c->comment_post_ID ) {
				continue;
			}
			$s = self::cosine( $vec, $pv );
			if ( $s >= 0.1 ) {
				$scores[ $pid ] = $s;
			}
		}
		arsort( $scores );
		$out = array();
		foreach ( array_slice( $scores, 0, $limit, true ) as $pid => $s ) {
			$out[] = array(
				'id'    => (int) $pid,
				'title' => html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' ),
				'url'   => get_permalink( $pid ),
				'score' => round( $s, 2 ),
			);
		}
		return $out;
	}

	/**
	 * Suggested reply for a comment: AI when ready, otherwise a short reply pointing to an article.
	 *
	 * @param WP_Comment $c  Comment.
	 * @param bool       $ai Use AI.
	 * @return array|WP_Error reply, source, articles.
	 */
	public static function suggest_reply( $c, $ai = true ) {
		$articles = self::suggest_articles( $c );
		$name     = trim( strtok( (string) $c->comment_author, ' ' ) );
		if ( $ai && class_exists( 'LKDP_AI' ) && LKDP_AI::ready() ) {
			$post    = get_post( $c->comment_post_ID );
			$parent  = $c->comment_parent ? get_comment( $c->comment_parent ) : null;
			$related = '';
			foreach ( $articles as $a ) {
				$related .= '- ' . $a['title'] . ' — ' . $a['url'] . "\n";
			}
			$schema = array(
				'type'                 => 'object',
				'properties'           => array(
					'reply' => array( 'type' => 'string' ),
				),
				'required'             => array( 'reply' ),
				'additionalProperties' => false,
			);
			$system = 'You help a blog author reply to a reader comment. Write a friendly, helpful reply in the same language as the comment, at most 120 words, plain text with no markdown. Address the reader by first name. If one of the related articles answers the question, mention it with its full URL. If you are not sure of a fact, say the team will check rather than guessing. Do not sign the reply.';
			$user   = 'Article: ' . ( $post ? get_the_title( $post ) : '' ) . "\nArticle text (start): " . ( $post ? wp_html_excerpt( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 2500, '…' ) : '' ) . "\n\n" . ( $parent ? 'Earlier comment by ' . $parent->comment_author . ': ' . wp_html_excerpt( self::plain( $parent->comment_content ), 600, '…' ) . "\n\n" : '' ) . 'Reader ' . $c->comment_author . ' wrote: ' . wp_html_excerpt( self::plain( $c->comment_content ), 1500, '…' ) . "\n\nRelated articles on the site:\n" . ( '' !== $related ? $related : "(none)\n" );
			$res    = self::ai_json( $system, $user, $schema, 600 );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			return array(
				'reply'    => sanitize_textarea_field( (string) $res['reply'] ),
				'source'   => 'ai',
				'articles' => $articles,
			);
		}
		if ( $articles ) {
			/* translators: 1: first name, 2: article title, 3: article address. */
			$reply = sprintf( __( 'Thanks for your question, %1$s! We cover this in "%2$s": %3$s', 'lekhana-discussion-pro' ), '' !== $name ? $name : __( 'and welcome', 'lekhana-discussion-pro' ), $articles[0]['title'], $articles[0]['url'] );
		} else {
			/* translators: %s: first name. */
			$reply = sprintf( __( 'Thanks for your question, %s! ', 'lekhana-discussion-pro' ), '' !== $name ? $name : __( 'and welcome', 'lekhana-discussion-pro' ) );
		}
		return array(
			'reply'    => $reply,
			'source'   => 'auto',
			'articles' => $articles,
		);
	}

	/**
	 * Reply to a comment as the current user (approves the parent, marks it answered).
	 *
	 * @param WP_Comment $parent  Comment.
	 * @param string     $content Reply text.
	 * @return int|WP_Error New comment ID.
	 */
	public static function post_reply( $parent, $content ) {
		$user = wp_get_current_user();
		if ( '0' === (string) $parent->comment_approved ) {
			wp_set_comment_status( $parent->comment_ID, 'approve' );
		}
		$id = wp_new_comment(
			wp_slash(
				array(
					'comment_post_ID'      => (int) $parent->comment_post_ID,
					'comment_parent'       => (int) $parent->comment_ID,
					'comment_content'      => wp_kses_post( $content ),
					'user_id'              => $user->ID,
					'comment_author'       => $user->display_name,
					'comment_author_email' => $user->user_email,
					'comment_author_url'   => $user->user_url,
					'comment_type'         => 'comment',
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( '1' !== (string) get_comment( $id )->comment_approved ) {
			wp_set_comment_status( $id, 'approve' );
		}
		update_comment_meta( $parent->comment_ID, '_lkdp_answered', 1 );
		delete_transient( 'lkdp_unanswered_count' );
		return (int) $id;
	}

	/* ------------------------------------------------------------------ *
	 * FAQ
	 * ------------------------------------------------------------------ */

	/**
	 * Frequent questions of an article (or the site) with their best answers.
	 *
	 * @param int $post_id Article (0 = site).
	 * @param int $limit   Items.
	 * @return array [question, answer, answer_id, question_id, asked (times), ids]
	 */
	public static function faq( $post_id, $limit = 8 ) {
		$rows = self::comments(
			array(
				'post_id'   => $post_id,
				'limit'     => 600,
				'questions' => true,
			)
		);
		if ( ! $rows ) {
			return array();
		}
		$docs = array();
		$by   = array();
		foreach ( $rows as $r ) {
			$q = self::question_text( $r->text );
			$t = self::terms( '' !== $q ? $q : $r->text );
			if ( $t ) {
				$docs[ (int) $r->ID ] = $t;
				$r->question          = '' !== $q ? $q : $r->text;
				$by[ (int) $r->ID ]   = $r;
			}
		}
		$v = self::vectors( $docs );
		// Group near-identical questions (single link, similarity 0.35).
		$group = array();
		$ids   = array_keys( $docs );
		foreach ( $ids as $a ) {
			$group[ $a ] = $a;
		}
		$find = static function ( $x ) use ( &$group ) {
			while ( $group[ $x ] !== $x ) {
				$group[ $x ] = $group[ $group[ $x ] ];
				$x           = $group[ $x ];
			}
			return $x;
		};
		$count = count( $ids );
		for ( $i = 0; $i < $count; $i++ ) {
			for ( $j = $i + 1; $j < $count; $j++ ) {
				if ( self::cosine( $v['vectors'][ $ids[ $i ] ], $v['vectors'][ $ids[ $j ] ] ) >= 0.35 ) {
					$group[ $find( $ids[ $i ] ) ] = $find( $ids[ $j ] );
				}
			}
		}
		$sets = array();
		foreach ( $ids as $id ) {
			$sets[ $find( $id ) ][] = $id;
		}
		$items = array();
		foreach ( $sets as $members ) {
			$answer = 0;
			$qid    = $members[0];
			foreach ( $members as $m ) {
				$a = self::best_answer( $m );
				if ( $a ) {
					$answer = $a;
					$qid    = $m;
					break;
				}
			}
			$votes = 0;
			foreach ( $members as $m ) {
				$votes += max( 0, (int) get_comment_meta( $m, '_lkdp_score', true ) );
			}
			$items[] = array(
				'question'    => self::faq_question( $by[ $qid ]->question ),
				'answer'      => $answer ? self::plain( get_comment( $answer )->comment_content ) : '',
				'answer_id'   => $answer,
				'question_id' => $qid,
				'asked'       => count( $members ),
				'rank'        => count( $members ) * 3 + $votes + ( $answer ? 2 : 0 ),
				'ids'         => $members,
			);
		}
		usort(
			$items,
			static function ( $a, $b ) {
				return $b['rank'] <=> $a['rank'];
			}
		);
		return array_slice( $items, 0, $limit );
	}

	/**
	 * Tidy a reader question for an FAQ (only the question sentence, capital letter, question mark).
	 *
	 * @param string $q Question text.
	 * @return string
	 */
	public static function faq_question( $q ) {
		$parts = self::sentences( $q );
		foreach ( $parts as $p ) {
			if ( preg_match( '/[?？]$/u', $p ) ) {
				$q = $p;
				break;
			}
		}
		$q = preg_replace( '/^(hi|hello|hey|thanks|thank you|great (post|article)|also|so|and|but|ok|okay)[,!.\s]+/i', '', trim( $q ) );
		$q = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $q, 0, 1 ) ) . mb_substr( $q, 1 ) : ucfirst( $q );
		return preg_match( '/[?？]$/u', $q ) ? $q : rtrim( $q, '.!' ) . '?';
	}

	/**
	 * FAQ as block markup (core Details blocks) ready to paste in the editor.
	 *
	 * @param array $items [q, a].
	 * @return string
	 */
	public static function faq_blocks( $items ) {
		$out = '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">' . esc_html__( 'Frequently asked questions', 'lekhana-discussion-pro' ) . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n";
		foreach ( $items as $it ) {
			$out .= '<!-- wp:details -->' . "\n" . '<details class="wp-block-details"><summary>' . esc_html( $it['q'] ) . '</summary><!-- wp:paragraph {"placeholder":""} -->' . "\n" . '<p>' . esc_html( $it['a'] ) . '</p>' . "\n" . '<!-- /wp:paragraph --></details>' . "\n" . '<!-- /wp:details -->' . "\n\n";
		}
		return trim( $out );
	}

	/**
	 * FAQPage schema.
	 *
	 * @param array $items [q, a].
	 * @return array
	 */
	public static function faq_schema_data( $items ) {
		$main = array();
		foreach ( $items as $it ) {
			$main[] = array(
				'@type'          => 'Question',
				'name'           => $it['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $it['a'],
				),
			);
		}
		return array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $main,
		);
	}

	/**
	 * Clean submitted FAQ items.
	 *
	 * @param mixed $items Raw.
	 * @return array
	 */
	public static function clean_faq( $items ) {
		$out = array();
		foreach ( (array) $items as $it ) {
			if ( ! is_array( $it ) ) {
				continue;
			}
			$q = sanitize_text_field( isset( $it['q'] ) ? $it['q'] : '' );
			$a = sanitize_textarea_field( isset( $it['a'] ) ? $it['a'] : '' );
			if ( '' !== $q && '' !== $a ) {
				$out[] = array(
					'q' => $q,
					'a' => $a,
				);
			}
		}
		return array_slice( $out, 0, 30 );
	}

	/**
	 * Print FAQ schema on articles where the owner switched it on.
	 */
	public static function faq_schema() {
		if ( ! is_singular() || ! self::settings()['faq_schema'] ) {
			return;
		}
		$faq = get_post_meta( get_queried_object_id(), '_lkdp_faq', true );
		if ( ! is_array( $faq ) || empty( $faq['schema'] ) || empty( $faq['items'] ) ) {
			return;
		}
		echo '<script type="application/ld+json">' . wp_json_encode( self::faq_schema_data( $faq['items'] ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
	}

	/* ------------------------------------------------------------------ *
	 * Sentiment, feedback, experts, related discussions
	 * ------------------------------------------------------------------ */

	/**
	 * Sentiment of a comment row (AI value first, then the stored scan, then on the fly).
	 *
	 * @param object $r Row.
	 * @return float
	 */
	public static function row_sentiment( $r ) {
		$ai = get_comment_meta( $r->ID, '_lkdp_sentiment_ai', true );
		if ( '' !== $ai ) {
			return (float) $ai;
		}
		$s = get_comment_meta( $r->ID, '_lkdp_sentiment', true );
		return '' !== $s ? (float) $s : self::sentiment( $r->text );
	}

	/**
	 * Sentiment trends: per month overall, per category per month, and per topic.
	 *
	 * @param int $months Months back.
	 * @return array months, overall, categories, topics.
	 */
	public static function sentiment_trends( $months = 6 ) {
		$tz    = wp_timezone();
		$first = ( new DateTimeImmutable( 'first day of this month', $tz ) )->setTime( 0, 0 )->modify( '-' . ( $months - 1 ) . ' months' );
		$rows  = self::comments(
			array(
				'since' => $first->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
				'limit' => 3000,
			)
		);
		$keys  = array();
		for ( $i = 0; $i < $months; $i++ ) {
			$m          = $first->modify( '+' . $i . ' months' );
			$keys[ $m->format( 'Y-m' ) ] = wp_date( 'M Y', $m->getTimestamp() );
		}
		$blank   = array(
			'sum' => 0.0,
			'n'   => 0,
			'pos' => 0,
			'neg' => 0,
		);
		$overall = array_fill_keys( array_keys( $keys ), $blank );
		$cats    = array();
		$catname = array();
		$scores  = array();
		foreach ( $rows as $r ) {
			$m = wp_date( 'Y-m', strtotime( $r->date . ' UTC' ) );
			if ( ! isset( $overall[ $m ] ) ) {
				continue;
			}
			$s               = self::row_sentiment( $r );
			$scores[ $r->ID ] = $s;
			$mood            = self::mood( $s );
			$overall[ $m ]['sum'] += $s;
			++$overall[ $m ]['n'];
			$overall[ $m ]['pos'] += 'positive' === $mood ? 1 : 0;
			$overall[ $m ]['neg'] += 'negative' === $mood ? 1 : 0;
			$terms = get_the_terms( (int) $r->post, 'category' );
			foreach ( is_array( $terms ) ? $terms : array() as $t ) {
				$catname[ $t->term_id ] = $t->name;
				if ( ! isset( $cats[ $t->term_id ] ) ) {
					$cats[ $t->term_id ] = array_fill_keys( array_keys( $keys ), $blank );
				}
				$cats[ $t->term_id ][ $m ]['sum'] += $s;
				++$cats[ $t->term_id ][ $m ]['n'];
			}
		}
		// Busiest categories first.
		uasort(
			$cats,
			static function ( $a, $b ) {
				return array_sum( wp_list_pluck( $b, 'n' ) ) <=> array_sum( wp_list_pluck( $a, 'n' ) );
			}
		);
		$cats = array_slice( $cats, 0, 10, true );
		// Topics: the clustering used for questions, on all comments.
		$topics = array();
		$res    = self::cluster( array_slice( $rows, 0, 1500 ), 3, 10 );
		foreach ( $res['topics'] as $t ) {
			$sum = 0.0;
			$neg = 0;
			foreach ( $t['ids'] as $id ) {
				$sum += isset( $scores[ $id ] ) ? $scores[ $id ] : 0;
				$neg += ( isset( $scores[ $id ] ) && $scores[ $id ] <= -0.25 ) ? 1 : 0;
			}
			$topics[] = array(
				'label' => $t['label'],
				'words' => $t['words'],
				'n'     => count( $t['ids'] ),
				'avg'   => count( $t['ids'] ) ? $sum / count( $t['ids'] ) : 0,
				'neg'   => $neg,
			);
		}
		return array(
			'months'   => $keys,
			'overall'  => $overall,
			'cats'     => $cats,
			'catnames' => $catname,
			'topics'   => $topics,
			'total'    => count( $rows ),
		);
	}

	/**
	 * Content feedback per article.
	 *
	 * @param int $limit Comments looked at.
	 * @return array totals (kind => n), posts (post => [kinds => [n, examples]]).
	 */
	public static function feedback_report( $limit = 3000 ) {
		$rows   = self::comments( array( 'limit' => $limit ) );
		$totals = array_fill_keys( array_keys( self::feedback_kinds() ), 0 );
		$posts  = array();
		foreach ( $rows as $r ) {
			if ( self::by_staff( $r ) ) {
				continue;
			}
			foreach ( self::feedback( $r->text ) as $k ) {
				++$totals[ $k ];
				$pid = (int) $r->post;
				if ( ! isset( $posts[ $pid ] ) ) {
					$posts[ $pid ] = array(
						'n'     => 0,
						'kinds' => array(),
					);
				}
				++$posts[ $pid ]['n'];
				if ( ! isset( $posts[ $pid ]['kinds'][ $k ] ) ) {
					$posts[ $pid ]['kinds'][ $k ] = array(
						'n'        => 0,
						'examples' => array(),
					);
				}
				++$posts[ $pid ]['kinds'][ $k ]['n'];
				if ( count( $posts[ $pid ]['kinds'][ $k ]['examples'] ) < 2 ) {
					$posts[ $pid ]['kinds'][ $k ]['examples'][] = array(
						'id'     => (int) $r->ID,
						'author' => $r->author,
						'text'   => wp_trim_words( $r->text, 28, '…' ),
					);
				}
			}
		}
		uasort(
			$posts,
			static function ( $a, $b ) {
				return $b['n'] <=> $a['n'];
			}
		);
		return array(
			'totals' => $totals,
			'posts'  => array_slice( $posts, 0, 25, true ),
			'looked' => count( $rows ),
		);
	}

	/**
	 * Expert contributors.
	 *
	 * @param bool $team Include the team.
	 * @return array
	 */
	public static function experts( $team = false ) {
		$rows    = self::comments( array( 'limit' => 4000 ) );
		$people  = array();
		$byid    = array();
		$surface = array();
		$docs    = array();
		foreach ( $rows as $r ) {
			$byid[ (int) $r->ID ] = $r;
		}
		foreach ( $rows as $r ) {
			if ( '' === $r->email || ( ! $team && self::by_staff( $r ) ) ) {
				continue;
			}
			$e = $r->email;
			if ( ! isset( $people[ $e ] ) ) {
				$people[ $e ] = array(
					'name'     => $r->author,
					'email'    => $e,
					'user'     => (int) $r->user,
					'comments' => 0,
					'featured' => 0,
					'likes'    => 0,
					'answers'  => 0,
					'trust'    => array(),
					'posts'    => array(),
				);
			}
			$p = &$people[ $e ];
			++$p['comments'];
			$p['featured'] += get_comment_meta( $r->ID, '_lkdp_featured', true ) ? 1 : 0;
			$p['likes']    += max( 0, (int) get_comment_meta( $r->ID, '_lkdp_score', true ) );
			$reactions      = get_comment_meta( $r->ID, '_lkdp_reactions', true );
			if ( is_array( $reactions ) ) {
				$p['likes'] += array_sum( array_map( 'intval', $reactions ) );
			}
			$trust = get_comment_meta( $r->ID, '_lkdp_trust', true );
			if ( '' !== $trust ) {
				$p['trust'][] = (int) $trust;
			}
			$p['posts'][ (int) $r->post ] = true;
			// An accepted answer: their reply to a question that is answered and where they gave the best reply.
			if ( $r->parent && isset( $byid[ (int) $r->parent ] ) && '1' === (string) get_comment_meta( $r->parent, '_lkdp_question', true ) && ! self::is_question( $r->text ) ) {
				if ( get_comment_meta( $r->parent, '_lkdp_answered', true ) || self::best_answer( (int) $r->parent ) === (int) $r->ID ) {
					++$p['answers'];
				}
			}
			unset( $p );
			$docs[ $e ] = isset( $docs[ $e ] ) ? self::merge_terms( $docs[ $e ], self::terms( $r->text, $surface ) ) : self::terms( $r->text, $surface );
		}
		$v = self::vectors( $docs );
		foreach ( $people as $e => &$p ) {
			$p['score']  = round( $p['featured'] * 5 + $p['answers'] * 3 + $p['likes'] + $p['comments'] * 0.2, 1 );
			$p['trust']  = $p['trust'] ? (int) round( array_sum( $p['trust'] ) / count( $p['trust'] ) ) : null;
			$p['posts']  = count( $p['posts'] );
			$vec         = isset( $v['vectors'][ $e ] ) ? $v['vectors'][ $e ] : array();
			$weighted    = array();
			foreach ( $vec as $t => $w ) {
				$weighted[ $t ] = $w * ( isset( $docs[ $e ][ $t ] ) ? log( 1 + $docs[ $e ][ $t ] ) : 0 );
			}
			arsort( $weighted );
			$p['topics'] = array();
			foreach ( array_slice( array_keys( $weighted ), 0, 4 ) as $t ) {
				$p['topics'][] = self::word( $t, $surface );
			}
		}
		unset( $p );
		$people = array_filter(
			$people,
			static function ( $p ) {
				return $p['score'] >= 2 && ( $p['featured'] || $p['answers'] || $p['likes'] >= 3 );
			}
		);
		uasort(
			$people,
			static function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);
		return array_slice( array_values( $people ), 0, 20 );
	}

	/**
	 * Add term counts.
	 *
	 * @param array $a Terms.
	 * @param array $b Terms.
	 * @return array
	 */
	private static function merge_terms( $a, $b ) {
		foreach ( $b as $t => $c ) {
			$a[ $t ] = isset( $a[ $t ] ) ? $a[ $t ] + $c : $c;
		}
		return $a;
	}

	/**
	 * Similar discussions on different articles.
	 *
	 * @param float $min Similarity needed.
	 * @return array [a, b, score, shared words]
	 */
	public static function related_discussions( $min = 0.25 ) {
		$rows    = self::comments( array( 'limit' => 5000 ) );
		$docs    = array();
		$count   = array();
		$surface = array();
		foreach ( $rows as $r ) {
			$pid           = (int) $r->post;
			$docs[ $pid ]  = isset( $docs[ $pid ] ) ? self::merge_terms( $docs[ $pid ], self::terms( $r->text, $surface ) ) : self::terms( $r->text, $surface );
			$count[ $pid ] = isset( $count[ $pid ] ) ? $count[ $pid ] + 1 : 1;
		}
		$docs = array_filter(
			$docs,
			static function ( $pid ) use ( $count ) {
				return $count[ $pid ] >= 3;
			},
			ARRAY_FILTER_USE_KEY
		);
		$docs = array_slice( $docs, 0, 300, true );
		$v    = self::vectors( $docs );
		$ids  = array_keys( $docs );
		$out  = array();
		$n    = count( $ids );
		for ( $i = 0; $i < $n; $i++ ) {
			for ( $j = $i + 1; $j < $n; $j++ ) {
				$a = $v['vectors'][ $ids[ $i ] ];
				$b = $v['vectors'][ $ids[ $j ] ];
				$s = self::cosine( $a, $b );
				if ( $s < $min ) {
					continue;
				}
				$shared = array();
				foreach ( $a as $t => $w ) {
					if ( isset( $b[ $t ] ) ) {
						$shared[ $t ] = $w * $b[ $t ];
					}
				}
				arsort( $shared );
				$words = array();
				foreach ( array_slice( array_keys( $shared ), 0, 5 ) as $t ) {
					$words[] = self::word( $t, $surface );
				}
				$out[] = array(
					'a'      => $ids[ $i ],
					'b'      => $ids[ $j ],
					'score'  => round( $s, 2 ),
					'words'  => $words,
					'a_n'    => $count[ $ids[ $i ] ],
					'b_n'    => $count[ $ids[ $j ] ],
					'linked' => self::links_to( $ids[ $i ], $ids[ $j ] ) || self::links_to( $ids[ $j ], $ids[ $i ] ),
				);
			}
		}
		usort(
			$out,
			static function ( $x, $y ) {
				return $y['score'] <=> $x['score'];
			}
		);
		return array_slice( $out, 0, 30 );
	}

	/**
	 * Does an article link to another one?
	 *
	 * @param int $from Post.
	 * @param int $to   Post.
	 * @return bool
	 */
	private static function links_to( $from, $to ) {
		$p = get_post( $from );
		if ( ! $p ) {
			return false;
		}
		$url = get_permalink( $to );
		return ( $url && false !== strpos( $p->post_content, untrailingslashit( $url ) ) ) || false !== strpos( $p->post_content, '?p=' . $to );
	}

	/* ------------------------------------------------------------------ *
	 * Closing discussions
	 * ------------------------------------------------------------------ */

	/**
	 * Why comments on a post are closed by our rules ('' when not).
	 *
	 * @param int $post_id Post.
	 * @return string locked, age, inactive or ''.
	 */
	public static function closed_reason( $post_id ) {
		if ( get_post_meta( $post_id, '_lkdp_locked', true ) ) {
			return 'locked';
		}
		$s    = self::settings();
		$post = get_post( $post_id );
		if ( ! $post || get_post_meta( $post_id, '_lkdp_keep_open', true ) || ! in_array( $post->post_type, (array) $s['close_types'], true ) || 'publish' !== $post->post_status ) {
			return '';
		}
		$now = time();
		if ( (int) $s['close_after'] > 0 && strtotime( $post->post_date_gmt . ' UTC' ) < $now - (int) $s['close_after'] * DAY_IN_SECONDS ) {
			return 'age';
		}
		if ( (int) $s['close_inactive'] > 0 ) {
			$last = self::last_activity( $post );
			if ( $last < $now - (int) $s['close_inactive'] * DAY_IN_SECONDS ) {
				return 'inactive';
			}
		}
		return '';
	}

	/**
	 * Time of the last approved comment, or publish time without comments.
	 *
	 * @param WP_Post $post Post.
	 * @return int
	 */
	public static function last_activity( $post ) {
		$key  = 'lkdp_last_' . $post->ID;
		$last = wp_cache_get( $key, 'lkdp' );
		if ( false === $last ) {
			global $wpdb;
			$gmt  = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(comment_date_gmt) FROM {$wpdb->comments} WHERE comment_post_ID = %d AND comment_approved = '1'", $post->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Cached in the object cache below.
			$last = $gmt ? strtotime( $gmt . ' UTC' ) : strtotime( $post->post_date_gmt . ' UTC' );
			wp_cache_set( $key, $last, 'lkdp', 300 );
		}
		return (int) $last;
	}

	/**
	 * Close comments by our rules.
	 *
	 * @param bool $open    Core decision.
	 * @param int  $post_id Post.
	 * @return bool
	 */
	public static function comments_open( $open, $post_id ) {
		if ( ! $open || ! $post_id ) {
			return $open;
		}
		return '' === self::closed_reason( (int) $post_id );
	}

	/**
	 * "Discussion" box in the editor (lock / keep open).
	 */
	public static function meta_box() {
		foreach ( get_post_types( array( 'show_ui' => true ) ) as $type ) {
			if ( post_type_supports( $type, 'comments' ) ) {
				add_meta_box( 'lkdp-discussion-lock', __( 'Discussion rules', 'lekhana-discussion-pro' ), array( __CLASS__, 'meta_box_html' ), $type, 'side', 'low' );
			}
		}
	}

	/**
	 * Box content.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function meta_box_html( $post ) {
		wp_nonce_field( 'lkdp_lock_' . $post->ID, '_lkdp_lock_nonce' );
		$reason = self::closed_reason( $post->ID );
		?>
		<p><label><input type="checkbox" name="lkdp_locked" value="1" <?php checked( (bool) get_post_meta( $post->ID, '_lkdp_locked', true ) ); ?> /> <?php esc_html_e( 'Lock the discussion (no new comments)', 'lekhana-discussion-pro' ); ?></label></p>
		<p><label><input type="checkbox" name="lkdp_keep_open" value="1" <?php checked( (bool) get_post_meta( $post->ID, '_lkdp_keep_open', true ) ); ?> /> <?php esc_html_e( 'Keep open: ignore the automatic closing rules', 'lekhana-discussion-pro' ); ?></label></p>
		<?php if ( 'age' === $reason || 'inactive' === $reason ) : ?>
			<p class="description"><?php echo 'age' === $reason ? esc_html__( 'Comments are closed now because the article is older than your closing rule.', 'lekhana-discussion-pro' ) : esc_html__( 'Comments are closed now because nobody commented for a while.', 'lekhana-discussion-pro' ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Save the box.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function save_meta_box( $post_id, $post ) {
		if ( ! isset( $_POST['_lkdp_lock_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_lkdp_lock_nonce'] ) ), 'lkdp_lock_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		self::set_lock( $post_id, ! empty( $_POST['lkdp_locked'] ) );
		if ( empty( $_POST['lkdp_keep_open'] ) ) {
			delete_post_meta( $post_id, '_lkdp_keep_open' );
		} else {
			update_post_meta( $post_id, '_lkdp_keep_open', 1 );
		}
		unset( $post );
	}

	/**
	 * Lock or unlock a discussion (logged).
	 *
	 * @param int  $post_id Post.
	 * @param bool $lock    Lock.
	 */
	public static function set_lock( $post_id, $lock ) {
		$was = (bool) get_post_meta( $post_id, '_lkdp_locked', true );
		if ( $lock === $was ) {
			return;
		}
		if ( $lock ) {
			update_post_meta( $post_id, '_lkdp_locked', 1 );
		} else {
			delete_post_meta( $post_id, '_lkdp_locked' );
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $post_id, $lock ? 'discussion_locked' : 'discussion_unlocked' );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Daily work
	 * ------------------------------------------------------------------ */

	/**
	 * Daily: scan older comments a little, refresh caches, and the capped AI batch if switched on.
	 */
	public static function daily() {
		self::scan_batch( 500 );
		delete_transient( 'lkdp_opps_0' );
		delete_transient( 'lkdp_unanswered_count' );
		$s = self::settings();
		if ( empty( $s['ai_daily'] ) || ! class_exists( 'LKDP_AI' ) || ! LKDP_AI::ready() ) {
			return;
		}
		// Summaries of the busiest discussions that changed since their last summary.
		$done = 0;
		foreach ( self::summary_candidates( 20 ) as $row ) {
			if ( $done >= (int) $s['ai_summaries'] ) {
				break;
			}
			if ( $row['stale'] ) {
				$res = self::summarize( $row['id'], true );
				++$done;
				if ( is_wp_error( $res ) ) {
					break;
				}
			}
		}
		self::ai_sentiment_batch( (int) $s['ai_sentiment'] );
	}

	/**
	 * Articles worth a summary: most comments, with their stored summary status.
	 *
	 * @param int $limit Rows.
	 * @return array [id, comments, summary, stale]
	 */
	public static function summary_candidates( $limit = 30 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT comment_post_ID AS id, COUNT(*) AS n, MAX(comment_date_gmt) AS last FROM {$wpdb->comments} WHERE comment_approved = '1' AND comment_type IN ('', 'comment') GROUP BY comment_post_ID HAVING n >= 3 ORDER BY last DESC LIMIT %d", $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- List for a screen.
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$sum   = get_post_meta( (int) $r->id, '_lkdp_summary', true );
			$out[] = array(
				'id'       => (int) $r->id,
				'comments' => (int) $r->n,
				'last'     => $r->last,
				'summary'  => is_array( $sum ) ? $sum : null,
				'stale'    => ! is_array( $sum ) || (int) $sum['count'] !== (int) $r->n,
			);
		}
		return $out;
	}

	/**
	 * AI sentiment for comments that don't have it yet (one request).
	 *
	 * @param int $max Comments.
	 * @return int|WP_Error Updated.
	 */
	public static function ai_sentiment_batch( $max = 40 ) {
		global $wpdb;
		$max = max( 1, min( 80, $max ) );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT c.comment_ID FROM {$wpdb->comments} c LEFT JOIN {$wpdb->commentmeta} m ON m.comment_id = c.comment_ID AND m.meta_key = '_lkdp_sentiment_ai' WHERE m.meta_id IS NULL AND c.comment_approved = '1' AND c.comment_type IN ('', 'comment') ORDER BY c.comment_date_gmt DESC LIMIT %d", $max ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Picks the batch.
		if ( ! $ids ) {
			return 0;
		}
		$lines = '';
		foreach ( $ids as $id ) {
			$c      = get_comment( (int) $id );
			$lines .= '[' . (int) $id . '] ' . wp_html_excerpt( self::plain( $c->comment_content ), 400, '…' ) . "\n";
		}
		$schema = array(
			'type'                 => 'object',
			'properties'           => array(
				'items' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'properties'           => array(
							'id'        => array( 'type' => 'integer' ),
							'sentiment' => array( 'type' => 'number' ),
						),
						'required'             => array( 'id', 'sentiment' ),
						'additionalProperties' => false,
					),
				),
			),
			'required'             => array( 'items' ),
			'additionalProperties' => false,
		);
		$res    = self::ai_json( 'Rate the sentiment of each blog comment toward the article or site, from -1 (very negative) to 1 (very positive), 0 neutral. A polite question is neutral. Answer for every [id].', $lines, $schema, 2500 );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$valid = array_flip( array_map( 'intval', $ids ) );
		$n     = 0;
		foreach ( (array) $res['items'] as $it ) {
			$id = isset( $it['id'] ) ? (int) $it['id'] : 0;
			if ( isset( $valid[ $id ] ) && isset( $it['sentiment'] ) && is_numeric( $it['sentiment'] ) ) {
				update_comment_meta( $id, '_lkdp_sentiment_ai', round( max( -1, min( 1, (float) $it['sentiment'] ) ), 3 ) );
				unset( $valid[ $id ] ); // Each comment once; a repeated id is ignored.
				++$n;
			}
		}
		return $n;
	}

	/**
	 * AI grouping of questions into topics with titles (on demand, at most 150 questions).
	 *
	 * @param int $post_id Article (0 = site).
	 * @return array|WP_Error Opportunities data with AI topics.
	 */
	public static function ai_opportunities( $post_id = 0 ) {
		$rows = self::comments(
			array(
				'post_id'   => $post_id,
				'limit'     => 150,
				'questions' => true,
			)
		);
		if ( ! $rows ) {
			return new WP_Error( 'lkdp_empty', __( 'No reader questions found yet.', 'lekhana-discussion-pro' ) );
		}
		$lines = '';
		$texts = array();
		$posts = array();
		foreach ( $rows as $r ) {
			$q                     = self::question_text( $r->text );
			$q                     = '' !== $q ? $q : $r->text;
			$texts[ (int) $r->ID ] = $q;
			$posts[ (int) $r->ID ] = (int) $r->post;
			$lines                .= '[' . (int) $r->ID . '] ' . wp_html_excerpt( $q, 300, '…' ) . "\n";
		}
		$schema = array(
			'type'                 => 'object',
			'properties'           => array(
				'topics' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'properties'           => array(
							'label'  => array( 'type' => 'string' ),
							'ids'    => array(
								'type'  => 'array',
								'items' => array( 'type' => 'integer' ),
							),
							'titles' => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
						),
						'required'             => array( 'label', 'ids', 'titles' ),
						'additionalProperties' => false,
					),
				),
			),
			'required'             => array( 'topics' ),
			'additionalProperties' => false,
		);
		$system = 'Group these reader questions from blog comments into at most 10 topics a new article could answer. "label": 1-3 words. "ids": the [id] numbers of the questions in that topic (each id in one topic at most; skip questions that fit nowhere). "titles": 3 clear, specific article titles in the questions\' language. Only use ids from the list.';
		$res    = self::ai_json( $system, $lines, $schema, 3000 );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$topics = array();
		$used   = array();
		foreach ( (array) $res['topics'] as $t ) {
			$ids = array();
			foreach ( (array) $t['ids'] as $id ) {
				$id = (int) $id;
				if ( isset( $texts[ $id ] ) && ! isset( $used[ $id ] ) ) {
					$ids[]       = $id;
					$used[ $id ] = true;
				}
			}
			if ( ! $ids ) {
				continue;
			}
			$tp = array();
			foreach ( $ids as $id ) {
				$tp[ $posts[ $id ] ] = isset( $tp[ $posts[ $id ] ] ) ? $tp[ $posts[ $id ] ] + 1 : 1;
			}
			arsort( $tp );
			$label    = sanitize_text_field( (string) $t['label'] );
			$topics[] = array(
				'key'    => substr( md5( 'ai|' . $label ), 0, 10 ),
				'label'  => $label,
				'words'  => array( $label ),
				'ids'    => $ids,
				'texts'  => array_intersect_key( $texts, array_flip( $ids ) ),
				'posts'  => $tp,
				'titles' => array_slice( array_map( 'sanitize_text_field', (array) $t['titles'] ), 0, 4 ),
				'source' => 'ai',
			);
		}
		usort(
			$topics,
			static function ( $a, $b ) {
				return count( $b['ids'] ) <=> count( $a['ids'] );
			}
		);
		$data = array(
			'generated' => time(),
			'count'     => count( $rows ),
			'topics'    => $topics,
			'other'     => array_values( array_diff( array_keys( $texts ), array_keys( $used ) ) ),
			'post_id'   => (int) $post_id,
			'ai'        => true,
		);
		set_transient( 'lkdp_opps_' . (int) $post_id, $data, DAY_IN_SECONDS );
		return $data;
	}

	/**
	 * Create a draft article from an opportunity.
	 *
	 * @param array  $topic Topic.
	 * @param string $title Chosen title.
	 * @return int|WP_Error Post ID.
	 */
	public static function create_draft( $topic, $title ) {
		$blocks = '<!-- wp:paragraph -->' . "\n" . '<p>' . esc_html(
			sprintf(
				/* translators: %d: number of questions. */
				_n( 'Outline from %d reader question in the comments. Answer each one below, then delete this note.', 'Outline from %d reader questions in the comments. Answer each one below, then delete this note.', count( $topic['ids'] ), 'lekhana-discussion-pro' ),
				count( $topic['ids'] )
			)
		) . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n";
		$seen   = array();
		foreach ( array_slice( $topic['ids'], 0, 12 ) as $id ) {
			$q   = self::faq_question( isset( $topic['texts'][ $id ] ) ? $topic['texts'][ $id ] : '' );
			$key = strtolower( $q );
			if ( '' === $q || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$c            = get_comment( $id );
			$blocks      .= '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">' . esc_html( $q ) . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n";
			if ( $c ) {
				/* translators: 1: commenter, 2: article title. */
				$blocks .= '<!-- wp:quote -->' . "\n" . '<blockquote class="wp-block-quote"><!-- wp:paragraph -->' . "\n" . '<p>' . esc_html( wp_trim_words( self::plain( $c->comment_content ), 60, '…' ) ) . '</p>' . "\n" . '<!-- /wp:paragraph --><cite>' . esc_html( sprintf( __( '%1$s, in the comments of "%2$s"', 'lekhana-discussion-pro' ), $c->comment_author, get_the_title( $c->comment_post_ID ) ) ) . '</cite></blockquote>' . "\n" . '<!-- /wp:quote -->' . "\n\n";
			}
		}
		$blocks .= '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">' . esc_html__( 'Related articles', 'lekhana-discussion-pro' ) . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n" . '<!-- wp:list -->' . "\n" . '<ul class="wp-block-list">';
		foreach ( array_slice( array_keys( $topic['posts'] ), 0, 5 ) as $pid ) {
			$blocks .= '<!-- wp:list-item -->' . "\n" . '<li><a href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( get_the_title( $pid ) ) . '</a></li>' . "\n" . '<!-- /wp:list-item -->';
		}
		$blocks .= '</ul>' . "\n" . '<!-- /wp:list -->';
		$main    = (int) key( $topic['posts'] );
		$cats    = $main ? wp_get_post_categories( $main ) : array();
		$type    = $main ? get_post_type( $main ) : 'post';
		$id      = wp_insert_post(
			array(
				'post_title'    => sanitize_text_field( $title ),
				'post_content'  => $blocks,
				'post_status'   => 'draft',
				'post_type'     => post_type_exists( (string) $type ) ? $type : 'post',
				'post_author'   => get_current_user_id(),
				'post_category' => $cats,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_lkdp_opportunity', array(
			'label' => $topic['label'],
			'ids'   => array_map( 'intval', $topic['ids'] ),
		) );
		$drafts                  = get_option( self::DRAFTS, array() );
		$drafts                  = is_array( $drafts ) ? $drafts : array();
		$drafts[ $topic['key'] ] = (int) $id;
		update_option( self::DRAFTS, $drafts, false );
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $id, 'draft_from_comments', array( 'topic' => $topic['label'] ) );
		}
		return (int) $id;
	}

	/* ------------------------------------------------------------------ *
	 * Comments dashboard integration
	 * ------------------------------------------------------------------ */

	/**
	 * Buttons in the quick reply box of the Comments dashboard.
	 */
	public static function quick_reply_tools() {
		$ai = class_exists( 'LKDP_AI' ) && LKDP_AI::ready();
		echo '<span class="lkdp-qr-tools">';
		if ( $ai ) {
			echo '<button type="button" class="button button-small" data-lkdp-qr="ai">' . esc_html__( 'Suggest a reply (AI)', 'lekhana-discussion-pro' ) . '</button> ';
		}
		echo '<button type="button" class="button button-small" data-lkdp-qr="articles">' . esc_html__( 'Suggest an article', 'lekhana-discussion-pro' ) . '</button>';
		echo '<span class="lkdp-qr-out" aria-live="polite"></span></span>';
	}

	/**
	 * Insights section in the comment detail panel.
	 *
	 * @param WP_Comment $c Comment.
	 */
	public static function moderation_detail( $c ) {
		if ( ! $c instanceof WP_Comment ) {
			return;
		}
		$q = '1' === (string) get_comment_meta( $c->comment_ID, '_lkdp_question', true );
		$s = get_comment_meta( $c->comment_ID, '_lkdp_sentiment_ai', true );
		$s = '' !== $s ? (float) $s : (float) self::sentiment( self::plain( $c->comment_content ) );
		$f = self::feedback( self::plain( $c->comment_content ) );
		$k = self::feedback_kinds();
		echo '<div class="lkdp-insight-detail"><h3>' . esc_html__( 'Insights', 'lekhana-discussion-pro' ) . '</h3><p>';
		if ( $q ) {
			echo '<span class="lekhana-badge lekhana-badge--brand">' . esc_html__( 'Question', 'lekhana-discussion-pro' ) . '</span> ';
			echo get_comment_meta( $c->comment_ID, '_lkdp_answered', true ) ? '<span class="lekhana-badge lekhana-badge--ok">' . esc_html__( 'Answered', 'lekhana-discussion-pro' ) . '</span> ' : '<span class="lekhana-badge lekhana-badge--warn">' . esc_html__( 'Not answered yet', 'lekhana-discussion-pro' ) . '</span> ';
		}
		echo self::mood_badge( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in mood_badge().
		foreach ( $f as $kind ) {
			echo ' <span class="lekhana-badge">' . esc_html( $k[ $kind ][0] ) . '</span>';
		}
		echo '</p>';
		$arts = self::suggest_articles( $c, 3 );
		if ( $arts ) {
			echo '<p class="lekhana-help">' . esc_html__( 'Articles that may answer it:', 'lekhana-discussion-pro' ) . '</p><ul>';
			foreach ( $arts as $a ) {
				echo '<li><a href="' . esc_url( $a['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $a['title'] ) . '</a></li>';
			}
			echo '</ul>';
		}
		echo '</div>';
	}

	/**
	 * Mood badge.
	 *
	 * @param float $s Sentiment.
	 * @return string HTML.
	 */
	public static function mood_badge( $s ) {
		$m      = self::mood( $s );
		$labels = array(
			'positive' => __( 'Positive', 'lekhana-discussion-pro' ),
			'neutral'  => __( 'Neutral', 'lekhana-discussion-pro' ),
			'negative' => __( 'Negative', 'lekhana-discussion-pro' ),
		);
		$class  = 'positive' === $m ? 'lekhana-badge--ok' : ( 'negative' === $m ? 'lekhana-badge--bad' : '' );
		return '<span class="lekhana-badge ' . esc_attr( $class ) . '" title="' . esc_attr( number_format_i18n( $s, 2 ) ) . '">' . esc_html( $labels[ $m ] ) . '</span>';
	}

	/* ------------------------------------------------------------------ *
	 * Admin screen
	 * ------------------------------------------------------------------ */

	/**
	 * Register the screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Discussion insights', 'lekhana-discussion-pro' ), __( 'Discussion insights', 'lekhana-discussion-pro' ), 'moderate_comments', array( __CLASS__, 'page' ), 53 );
	}

	/**
	 * Assets (this screen and the Comments dashboard's quick reply tools).
	 */
	public static function assets() {
		$here = Lekhana_Admin::is_screen( array( self::SLUG ) );
		$mod  = Lekhana_Admin::is_screen( array( 'lekhana-comments' ) );
		if ( ! $here && ! $mod ) {
			return;
		}
		if ( $here ) {
			// Charts share the analytics styles and tooltip script.
			wp_enqueue_style( 'lkdp-analytics', LKDP_URL . 'assets/css/analytics-admin.css', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/css/analytics-admin.css' ) );
			wp_enqueue_script( 'lkdp-analytics', LKDP_URL . 'assets/js/analytics-admin.js', array(), lkdp_asset_version( 'assets/js/analytics-admin.js' ), true );
		}
		wp_enqueue_style( 'lkdp-insights', LKDP_URL . 'assets/css/insights-admin.css', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/css/insights-admin.css' ) );
		wp_enqueue_script( 'lkdp-insights', LKDP_URL . 'assets/js/insights-admin.js', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/js/insights-admin.js' ), true );
		wp_localize_script(
			'lkdp-insights',
			'lkdpInsights',
			array(
				'rest' => esc_url_raw( rest_url( 'lkdp/v1/insights/' ) ),
				'ai'   => class_exists( 'LKDP_AI' ) && LKDP_AI::ready(),
				'i18n' => array(
					'working'  => __( 'Working…', 'lekhana-discussion-pro' ),
					'sent'     => __( 'Reply posted.', 'lekhana-discussion-pro' ),
					'saved'    => __( 'Saved.', 'lekhana-discussion-pro' ),
					'copied'   => __( 'Copied.', 'lekhana-discussion-pro' ),
					'empty'    => __( 'Write a reply first.', 'lekhana-discussion-pro' ),
					'none'     => __( 'No matching article found.', 'lekhana-discussion-pro' ),
					'insert'   => __( 'Insert link', 'lekhana-discussion-pro' ),
					'scanned'  => __( 'All comments are checked.', 'lekhana-discussion-pro' ),
					'confirm'  => __( 'Add these questions and answers to the end of the article?', 'lekhana-discussion-pro' ),
					'draft'    => __( 'Draft created. Opening it…', 'lekhana-discussion-pro' ),
					'moreinfo' => __( 'You might find this article helpful:', 'lekhana-discussion-pro' ),
				),
			)
		);
	}

	/**
	 * Tabs.
	 *
	 * @return array
	 */
	private static function tabs() {
		return array(
			'opportunities' => __( 'Content ideas', 'lekhana-discussion-pro' ),
			'questions'     => __( 'Unanswered', 'lekhana-discussion-pro' ),
			'summaries'     => __( 'Summaries', 'lekhana-discussion-pro' ),
			'faq'           => __( 'FAQ', 'lekhana-discussion-pro' ),
			'duplicates'    => __( 'Asked before', 'lekhana-discussion-pro' ),
			'feedback'      => __( 'Feedback', 'lekhana-discussion-pro' ),
			'sentiment'     => __( 'Sentiment', 'lekhana-discussion-pro' ),
			'experts'       => __( 'Experts', 'lekhana-discussion-pro' ),
			'related'       => __( 'Related discussions', 'lekhana-discussion-pro' ),
			'closing'       => __( 'Closing & AI', 'lekhana-discussion-pro' ),
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			return;
		}
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'opportunities'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the tab.
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'opportunities';
		$left = self::unscanned();
		?>
		<div class="wrap lekhana-wrap lkdp-in">
			<?php Lekhana_Admin::header( __( 'Discussion insights', 'lekhana-discussion-pro' ), __( 'What your readers ask, like and miss – turned into replies, FAQs and new articles.', 'lekhana-discussion-pro' ) ); ?>
			<?php if ( $left ) : ?>
				<div class="lekhana-card lkdp-in__scan" data-lkdp-scan data-left="<?php echo esc_attr( $left ); ?>">
					<p>
						<?php
						/* translators: %s: number of comments. */
						echo esc_html( sprintf( _n( '%s older comment has not been checked for questions and mood yet.', '%s older comments have not been checked for questions and mood yet.', $left, 'lekhana-discussion-pro' ), number_format_i18n( $left ) ) );
						?>
					</p>
					<div class="lekhana-row"><button type="button" class="button button-primary" data-lkdp-scan-start><?php esc_html_e( 'Check them now', 'lekhana-discussion-pro' ); ?></button><div class="lekhana-bar lkdp-in__progress" hidden><span style="width:0"></span></div></div>
				</div>
			<?php endif; ?>
			<nav class="lekhana-tabs" aria-label="<?php esc_attr_e( 'Insight sections', 'lekhana-discussion-pro' ); ?>">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'tab', $k, admin_url( 'admin.php?page=' . self::SLUG ) ) ); ?>" class="<?php echo $k === $tab ? 'is-active' : ''; ?>" <?php echo $k === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php call_user_func( array( __CLASS__, 'tab_' . $tab ) ); ?>
		</div>
		<?php
	}

	/**
	 * Article picker (articles with comments).
	 *
	 * @param string $tab     Tab.
	 * @param int    $current Selected.
	 * @param bool   $site    Offer "whole site".
	 */
	private static function post_picker( $tab, $current, $site = true ) {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT comment_post_ID AS id, COUNT(*) AS n FROM {$wpdb->comments} WHERE comment_approved = '1' AND comment_type IN ('', 'comment') GROUP BY comment_post_ID ORDER BY n DESC LIMIT 200" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Picker for a screen.
		?>
		<form method="get" class="lekhana-toolbar">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>" />
			<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>" />
			<label for="lkdp-in-post" class="screen-reader-text"><?php esc_html_e( 'Article', 'lekhana-discussion-pro' ); ?></label>
			<select id="lkdp-in-post" name="post_id">
				<?php if ( $site ) : ?>
					<option value="0"><?php esc_html_e( 'Whole site', 'lekhana-discussion-pro' ); ?></option>
				<?php endif; ?>
				<?php foreach ( (array) $rows as $r ) : ?>
					<option value="<?php echo esc_attr( $r->id ); ?>" <?php selected( $current, (int) $r->id ); ?>>
						<?php
						/* translators: 1: article title, 2: number of comments. */
						echo esc_html( sprintf( __( '%1$s (%2$s comments)', 'lekhana-discussion-pro' ), wp_html_excerpt( get_the_title( (int) $r->id ), 70, '…' ), number_format_i18n( $r->n ) ) );
						?>
					</option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Show', 'lekhana-discussion-pro' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Selected article from the query.
	 *
	 * @return int
	 */
	private static function current_post() {
		$id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		return ( $id && current_user_can( 'edit_post', $id ) ) || ( $id && current_user_can( 'moderate_comments' ) ) ? $id : 0;
	}

	/**
	 * Link to a comment in the Comments dashboard (or WordPress's editor).
	 *
	 * @param int $id Comment.
	 * @return string
	 */
	private static function comment_admin_url( $id ) {
		return class_exists( 'LKDP_Moderation' ) ? admin_url( 'admin.php?page=lekhana-comments&comment=' . (int) $id ) : admin_url( 'comment.php?action=editcomment&c=' . (int) $id );
	}

	/**
	 * Content ideas tab.
	 */
	public static function tab_opportunities() {
		$post_id = self::current_post();
		$fresh   = isset( $_GET['refresh'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'lkdp_refresh' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce checked here.
		$data    = self::opportunities( $post_id, $fresh );
		$drafts  = get_option( self::DRAFTS, array() );
		$refresh = wp_nonce_url( add_query_arg( array( 'tab' => 'opportunities', 'post_id' => $post_id, 'refresh' => 1 ), admin_url( 'admin.php?page=' . self::SLUG ) ), 'lkdp_refresh' );
		?>
		<div class="lkdp-in__bar">
			<?php self::post_picker( 'opportunities', $post_id ); ?>
			<div class="lekhana-row">
				<a class="button" href="<?php echo esc_url( $refresh ); ?>"><?php esc_html_e( 'Look again', 'lekhana-discussion-pro' ); ?></a>
				<?php if ( class_exists( 'LKDP_AI' ) && LKDP_AI::ready() ) : ?>
					<button type="button" class="button" data-lkdp-ai-group="<?php echo esc_attr( $post_id ); ?>"><?php esc_html_e( 'Group with AI', 'lekhana-discussion-pro' ); ?></button>
				<?php endif; ?>
			</div>
		</div>
		<div class="lekhana-card lkdp-in__intro">
			<h2><?php esc_html_e( 'Content opportunity report', 'lekhana-discussion-pro' ); ?></h2>
			<?php if ( ! $data['topics'] ) : ?>
				<p class="lekhana-muted"><?php esc_html_e( 'No groups of reader questions yet. When readers ask similar questions in the comments, they show up here as ideas for new articles.', 'lekhana-discussion-pro' ); ?></p>
			<?php else : ?>
				<p class="lkdp-in__lead">
					<?php
					$parts = array();
					foreach ( array_slice( $data['topics'], 0, 4 ) as $t ) {
						/* translators: 1: number, 2: topic. */
						$parts[] = sprintf( _n( '%1$d question about %2$s', '%1$d questions about %2$s', count( $t['ids'] ), 'lekhana-discussion-pro' ), count( $t['ids'] ), $t['label'] );
					}
					echo esc_html( implode( ', ', $parts ) . '.' );
					?>
				</p>
				<p class="lekhana-help">
					<?php
					/* translators: 1: questions, 2: time. */
					echo esc_html( sprintf( __( 'From %1$s reader questions. Updated %2$s ago.', 'lekhana-discussion-pro' ), number_format_i18n( $data['count'] ), human_time_diff( $data['generated'] ) ) );
					echo ! empty( $data['ai'] ) ? ' ' . esc_html__( 'Grouped by AI.', 'lekhana-discussion-pro' ) : '';
					?>
				</p>
			<?php endif; ?>
		</div>
		<div class="lkdp-in__topics">
		<?php foreach ( $data['topics'] as $t ) : ?>
			<?php $draft = isset( $drafts[ $t['key'] ] ) ? get_post( (int) $drafts[ $t['key'] ] ) : null; ?>
			<section class="lekhana-card lkdp-in__topic" data-topic="<?php echo esc_attr( $t['key'] ); ?>" data-post="<?php echo esc_attr( $data['post_id'] ); ?>">
				<header class="lkdp-in__topichead">
					<h3><?php echo esc_html( self::label_text( $t['label'] ) ); ?> <span class="lekhana-badge lekhana-badge--brand">
						<?php
						/* translators: %d: number of questions. */
						echo esc_html( sprintf( _n( '%d question', '%d questions', count( $t['ids'] ), 'lekhana-discussion-pro' ), count( $t['ids'] ) ) );
						?>
					</span></h3>
					<?php if ( count( $t['words'] ) > 1 ) : ?>
						<p class="lekhana-help"><?php echo esc_html( implode( ' · ', array_slice( $t['words'], 1 ) ) ); ?></p>
					<?php endif; ?>
				</header>
				<details>
					<summary><?php esc_html_e( 'The questions', 'lekhana-discussion-pro' ); ?></summary>
					<ul class="lkdp-in__qs">
						<?php foreach ( array_slice( $t['ids'], 0, 15 ) as $id ) : ?>
							<li><a href="<?php echo esc_url( get_comment_link( $id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_trim_words( $t['texts'][ $id ], 30, '…' ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</details>
				<fieldset class="lkdp-in__titles">
					<legend><?php esc_html_e( 'Suggested titles', 'lekhana-discussion-pro' ); ?></legend>
					<?php foreach ( $t['titles'] as $i => $title ) : ?>
						<label><input type="radio" name="lkdp-title-<?php echo esc_attr( $t['key'] ); ?>" value="<?php echo esc_attr( $title ); ?>" <?php checked( 0, $i ); ?> /> <?php echo esc_html( $title ); ?></label>
					<?php endforeach; ?>
					<label class="lkdp-in__own"><input type="radio" name="lkdp-title-<?php echo esc_attr( $t['key'] ); ?>" value="" /> <input type="text" class="regular-text" placeholder="<?php esc_attr_e( 'Your own title', 'lekhana-discussion-pro' ); ?>" aria-label="<?php esc_attr_e( 'Your own title', 'lekhana-discussion-pro' ); ?>" /></label>
				</fieldset>
				<div class="lekhana-row">
					<?php if ( $draft && 'trash' !== $draft->post_status ) : ?>
						<a class="button" href="<?php echo esc_url( get_edit_post_link( $draft->ID ) ); ?>"><?php esc_html_e( 'Open the draft', 'lekhana-discussion-pro' ); ?></a>
					<?php endif; ?>
					<button type="button" class="button button-primary" data-lkdp-draft><?php esc_html_e( 'Create a draft', 'lekhana-discussion-pro' ); ?></button>
					<?php if ( class_exists( 'LKDP_AI' ) && LKDP_AI::ready() && 'ai' !== $t['source'] ) : ?>
						<button type="button" class="button" data-lkdp-ai-titles><?php esc_html_e( 'Better titles with AI', 'lekhana-discussion-pro' ); ?></button>
					<?php endif; ?>
				</div>
			</section>
		<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Unanswered questions tab.
	 */
	public static function tab_questions() {
		$post_id = self::current_post();
		$rows    = self::unanswered( $post_id );
		$page    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pagination.
		$order   = isset( $_GET['order'] ) && 'new' === $_GET['order'] ? 'new' : 'old'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Sorting.
		if ( 'old' === $order ) {
			$rows = array_reverse( $rows );
		}
		$total = count( $rows );
		$rows  = array_slice( $rows, ( $page - 1 ) * 20, 20 );
		$ai    = class_exists( 'LKDP_AI' ) && LKDP_AI::ready();
		?>
		<div class="lkdp-in__bar">
			<?php self::post_picker( 'questions', $post_id ); ?>
			<div class="lekhana-row">
				<a class="button <?php echo 'old' === $order ? 'button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'order' => 'old', 'paged' => 1 ) ) ); ?>"><?php esc_html_e( 'Waiting longest', 'lekhana-discussion-pro' ); ?></a>
				<a class="button <?php echo 'new' === $order ? 'button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'order' => 'new', 'paged' => 1 ) ) ); ?>"><?php esc_html_e( 'Newest', 'lekhana-discussion-pro' ); ?></a>
			</div>
		</div>
		<p class="lekhana-muted">
			<?php
			/* translators: %s: number. */
			echo esc_html( sprintf( _n( '%s reader question has no reply from you or your team yet.', '%s reader questions have no reply from you or your team yet.', $total, 'lekhana-discussion-pro' ), number_format_i18n( $total ) ) );
			?>
		</p>
		<?php if ( ! $rows ) : ?>
			<div class="lekhana-card lekhana-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><p><?php esc_html_e( 'Every question has an answer. Nice work!', 'lekhana-discussion-pro' ); ?></p></div>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : ?>
			<?php
			$c    = get_comment( $r->ID );
			$arts = self::suggest_articles( $c, 2 );
			?>
			<article class="lekhana-card lkdp-in__q" data-comment="<?php echo esc_attr( $r->ID ); ?>">
				<header class="lkdp-in__qhead">
					<?php echo get_avatar( $r->email, 36, '', '' ); ?>
					<div>
						<strong><?php echo esc_html( $r->author ); ?></strong>
						<span class="lekhana-muted">
							<?php
							/* translators: 1: time ago, 2: article title. */
							echo esc_html( sprintf( __( '%1$s ago on "%2$s"', 'lekhana-discussion-pro' ), human_time_diff( strtotime( $r->date . ' UTC' ) ), get_the_title( (int) $r->post ) ) );
							?>
						</span>
					</div>
					<a class="lkdp-in__open" href="<?php echo esc_url( get_comment_link( $c ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'lekhana-discussion-pro' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'lekhana-discussion-pro' ); ?></span></a>
				</header>
				<p class="lkdp-in__qtext"><?php echo esc_html( wp_trim_words( $r->text, 80, '…' ) ); ?></p>
				<?php if ( $arts ) : ?>
					<p class="lkdp-in__arts"><span class="lekhana-muted"><?php esc_html_e( 'Existing articles that may answer it:', 'lekhana-discussion-pro' ); ?></span>
						<?php foreach ( $arts as $a ) : ?>
							<button type="button" class="button-link" data-lkdp-link="<?php echo esc_attr( $a['url'] ); ?>" data-title="<?php echo esc_attr( $a['title'] ); ?>"><?php echo esc_html( $a['title'] ); ?></button>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
				<label class="screen-reader-text" for="lkdp-reply-<?php echo esc_attr( $r->ID ); ?>"><?php esc_html_e( 'Your reply', 'lekhana-discussion-pro' ); ?></label>
				<textarea id="lkdp-reply-<?php echo esc_attr( $r->ID ); ?>" class="widefat lkdp-in__reply" rows="3" placeholder="<?php esc_attr_e( 'Write a reply…', 'lekhana-discussion-pro' ); ?>"></textarea>
				<div class="lekhana-row">
					<button type="button" class="button button-primary" data-lkdp-reply><?php esc_html_e( 'Reply', 'lekhana-discussion-pro' ); ?></button>
					<button type="button" class="button" data-lkdp-suggest="<?php echo $ai ? 'ai' : 'auto'; ?>"><?php echo $ai ? esc_html__( 'Suggest a reply (AI)', 'lekhana-discussion-pro' ) : esc_html__( 'Suggest a reply', 'lekhana-discussion-pro' ); ?></button>
					<button type="button" class="button-link" data-lkdp-mark="answered"><?php esc_html_e( 'Mark as answered', 'lekhana-discussion-pro' ); ?></button>
					<button type="button" class="button-link" data-lkdp-mark="not_question"><?php esc_html_e( 'Not a question', 'lekhana-discussion-pro' ); ?></button>
				</div>
			</article>
		<?php endforeach; ?>
		<?php
		$pages = (int) ceil( $total / 20 );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $page,
						'total'   => $pages,
					)
				)
			) . '</div></div>';
		}
	}

	/**
	 * Summaries tab.
	 */
	public static function tab_summaries() {
		$rows = self::summary_candidates( 30 );
		$ai   = class_exists( 'LKDP_AI' ) && LKDP_AI::ready();
		?>
		<p class="lekhana-muted"><?php esc_html_e( 'A short summary of each busy discussion: the points readers made, what they asked and the mood. The automatic summary picks the most representative sentences; the AI summary writes one in plain words.', 'lekhana-discussion-pro' ); ?></p>
		<?php if ( ! $rows ) : ?>
			<div class="lekhana-card lekhana-empty"><p><?php esc_html_e( 'Discussions with three or more comments show up here.', 'lekhana-discussion-pro' ); ?></p></div>
		<?php endif; ?>
		<?php foreach ( $rows as $row ) : ?>
			<section class="lekhana-card lkdp-in__sum" data-post="<?php echo esc_attr( $row['id'] ); ?>">
				<header class="lkdp-in__topichead">
					<h3><a href="<?php echo esc_url( get_permalink( $row['id'] ) ); ?>"><?php echo esc_html( get_the_title( $row['id'] ) ); ?></a></h3>
					<span class="lekhana-badge">
						<?php
						/* translators: %s: number of comments. */
						echo esc_html( sprintf( _n( '%s comment', '%s comments', $row['comments'], 'lekhana-discussion-pro' ), number_format_i18n( $row['comments'] ) ) );
						?>
					</span>
					<?php if ( $row['summary'] && $row['stale'] ) : ?>
						<span class="lekhana-badge lekhana-badge--warn"><?php esc_html_e( 'New comments since the summary', 'lekhana-discussion-pro' ); ?></span>
					<?php endif; ?>
				</header>
				<div class="lkdp-in__sumbody"><?php echo $row['summary'] ? self::summary_html( $row['summary'] ) : '<p class="lekhana-muted">' . esc_html__( 'No summary yet.', 'lekhana-discussion-pro' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in summary_html(). ?></div>
				<div class="lekhana-row">
					<button type="button" class="button" data-lkdp-summary="auto"><?php esc_html_e( 'Summarize', 'lekhana-discussion-pro' ); ?></button>
					<?php if ( $ai ) : ?>
						<button type="button" class="button" data-lkdp-summary="ai"><?php esc_html_e( 'Summarize with AI', 'lekhana-discussion-pro' ); ?></button>
					<?php endif; ?>
				</div>
			</section>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Summary as HTML.
	 *
	 * @param array $s Stored summary.
	 * @return string
	 */
	public static function summary_html( $s ) {
		$html = '';
		$auto = isset( $s['auto'] ) ? $s['auto'] : array();
		if ( 'ai' === $s['source'] && '' !== $s['summary'] ) {
			$html .= '<p>' . esc_html( $s['summary'] ) . '</p>';
			if ( $s['points'] ) {
				$html .= '<ul class="lkdp-in__points">';
				foreach ( $s['points'] as $p ) {
					$html .= '<li>' . esc_html( $p ) . '</li>';
				}
				$html .= '</ul>';
			}
			if ( $s['open'] ) {
				$html .= '<p class="lkdp-in__label">' . esc_html__( 'Open questions', 'lekhana-discussion-pro' ) . '</p><ul>';
				foreach ( $s['open'] as $p ) {
					$html .= '<li>' . esc_html( $p ) . '</li>';
				}
				$html .= '</ul>';
			}
			if ( '' !== $s['mood'] ) {
				$html .= '<p class="lekhana-help">' . esc_html__( 'Mood:', 'lekhana-discussion-pro' ) . ' ' . esc_html( $s['mood'] ) . '</p>';
			}
		} elseif ( $auto ) {
			if ( $auto['themes'] ) {
				$html .= '<p><span class="lkdp-in__label">' . esc_html__( 'Main themes:', 'lekhana-discussion-pro' ) . '</span> ' . esc_html( implode( ', ', $auto['themes'] ) ) . '</p>';
			}
			if ( $auto['points'] ) {
				$html .= '<ul class="lkdp-in__points">';
				foreach ( $auto['points'] as $p ) {
					$html .= '<li>“' . esc_html( $p['text'] ) . '” <span class="lekhana-muted">– ' . esc_html( $p['author'] ) . '</span></li>';
				}
				$html .= '</ul>';
			}
			if ( $auto['questions'] ) {
				$html .= '<p class="lkdp-in__label">' . esc_html__( 'Open questions', 'lekhana-discussion-pro' ) . '</p><ul>';
				foreach ( $auto['questions'] as $q ) {
					$html .= '<li>' . esc_html( $q['text'] ) . '</li>';
				}
				$html .= '</ul>';
			}
			$m     = $auto['mood'];
			$html .= '<p class="lekhana-help">' . esc_html(
				sprintf(
					/* translators: 1: positive, 2: neutral, 3: negative, 4: people. */
					__( 'Mood: %1$s positive, %2$s neutral, %3$s negative · %4$s people took part', 'lekhana-discussion-pro' ),
					number_format_i18n( $m['positive'] ),
					number_format_i18n( $m['neutral'] ),
					number_format_i18n( $m['negative'] ),
					number_format_i18n( $auto['people'] )
				)
			) . '</p>';
		}
		$html .= '<p class="lekhana-help">' . esc_html(
			sprintf(
				/* translators: 1: kind, 2: time ago. */
				__( '%1$s summary, %2$s ago', 'lekhana-discussion-pro' ),
				'ai' === $s['source'] ? __( 'AI', 'lekhana-discussion-pro' ) : __( 'Automatic', 'lekhana-discussion-pro' ),
				human_time_diff( (int) $s['time'] )
			)
		) . '</p>';
		return $html;
	}

	/**
	 * FAQ tab.
	 */
	public static function tab_faq() {
		$post_id = self::current_post();
		$items   = self::faq( $post_id );
		$saved   = $post_id ? get_post_meta( $post_id, '_lkdp_faq', true ) : array();
		$saved   = is_array( $saved ) ? $saved : array();
		$can     = $post_id && current_user_can( 'edit_post', $post_id );
		?>
		<?php self::post_picker( 'faq', $post_id ); ?>
		<p class="lekhana-muted"><?php esc_html_e( 'The questions readers ask most, with the best answer from the replies. Edit the words, then copy the FAQ block into an article, add it to the article, or publish it as FAQ data for search engines.', 'lekhana-discussion-pro' ); ?></p>
		<?php if ( ! $items ) : ?>
			<div class="lekhana-card lekhana-empty"><p><?php esc_html_e( 'No reader questions found for this choice yet.', 'lekhana-discussion-pro' ); ?></p></div>
			<?php
			return;
		endif;
		?>
		<form class="lkdp-in__faq" data-post="<?php echo esc_attr( $post_id ); ?>">
			<?php foreach ( $items as $i => $it ) : ?>
				<div class="lekhana-card lkdp-in__faqitem">
					<label class="lkdp-in__use"><input type="checkbox" class="lkdp-faq-use" <?php checked( '' !== $it['answer'] ); ?> /> <?php esc_html_e( 'Use', 'lekhana-discussion-pro' ); ?></label>
					<label class="lkdp-in__label" for="lkdp-faq-q-<?php echo esc_attr( $i ); ?>">
						<?php
						/* translators: %d: times asked. */
						echo esc_html( sprintf( _n( 'Question (asked %d time)', 'Question (asked %d times)', $it['asked'], 'lekhana-discussion-pro' ), $it['asked'] ) );
						?>
					</label>
					<input id="lkdp-faq-q-<?php echo esc_attr( $i ); ?>" type="text" class="large-text lkdp-faq-q" value="<?php echo esc_attr( $it['question'] ); ?>" />
					<label class="lkdp-in__label" for="lkdp-faq-a-<?php echo esc_attr( $i ); ?>"><?php esc_html_e( 'Answer', 'lekhana-discussion-pro' ); ?> <?php echo $it['answer_id'] ? '<a href="' . esc_url( get_comment_link( $it['answer_id'] ) ) . '" target="_blank" rel="noopener" class="lekhana-help">' . esc_html__( '(from this reply)', 'lekhana-discussion-pro' ) . '</a>' : '<span class="lekhana-badge lekhana-badge--warn">' . esc_html__( 'No answer yet – write one', 'lekhana-discussion-pro' ) . '</span>'; ?></label>
					<textarea id="lkdp-faq-a-<?php echo esc_attr( $i ); ?>" class="large-text lkdp-faq-a" rows="3"><?php echo esc_textarea( $it['answer'] ); ?></textarea>
				</div>
			<?php endforeach; ?>
			<div class="lekhana-card">
				<div class="lekhana-row">
					<button type="button" class="button button-primary" data-lkdp-faq="blocks"><?php esc_html_e( 'Copy FAQ block', 'lekhana-discussion-pro' ); ?></button>
					<button type="button" class="button" data-lkdp-faq="schema"><?php esc_html_e( 'Copy FAQ schema', 'lekhana-discussion-pro' ); ?></button>
					<?php if ( $can ) : ?>
						<button type="button" class="button" data-lkdp-faq="insert"><?php esc_html_e( 'Add to the end of the article', 'lekhana-discussion-pro' ); ?></button>
						<label><input type="checkbox" data-lkdp-faq-schema <?php checked( ! empty( $saved['schema'] ) ); ?> /> <?php esc_html_e( 'Publish as FAQ data on this article', 'lekhana-discussion-pro' ); ?></label>
					<?php endif; ?>
				</div>
				<p class="lekhana-help"><?php esc_html_e( 'Only add FAQ data if the questions and answers are also visible on the page, and turn it off if your SEO plugin already adds FAQ data.', 'lekhana-discussion-pro' ); ?></p>
				<label class="screen-reader-text" for="lkdp-faq-out"><?php esc_html_e( 'Output', 'lekhana-discussion-pro' ); ?></label>
				<textarea id="lkdp-faq-out" class="large-text code lkdp-in__out" rows="8" readonly hidden></textarea>
			</div>
		</form>
		<?php
	}

	/**
	 * Duplicate questions tab.
	 */
	public static function tab_duplicates() {
		$pairs = self::duplicates();
		?>
		<p class="lekhana-muted"><?php esc_html_e( 'Readers asking what was already asked (and often answered) somewhere else. Point them to the earlier answer with one click.', 'lekhana-discussion-pro' ); ?></p>
		<?php if ( ! $pairs ) : ?>
			<div class="lekhana-card lekhana-empty"><p><?php esc_html_e( 'No repeated questions found.', 'lekhana-discussion-pro' ); ?></p></div>
		<?php endif; ?>
		<?php foreach ( $pairs as $p ) : ?>
			<?php
			$new      = $p['newer'];
			$old      = $p['older'];
			$answered = get_comment_meta( $new->ID, '_lkdp_answered', true );
			?>
			<article class="lekhana-card lkdp-in__dup" data-comment="<?php echo esc_attr( $new->ID ); ?>">
				<div class="lkdp-in__dupgrid">
					<div>
						<p class="lkdp-in__label"><?php esc_html_e( 'Asked', 'lekhana-discussion-pro' ); ?> · <?php echo esc_html( $new->author ); ?> · <a href="<?php echo esc_url( get_comment_link( (int) $new->ID ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( (int) $new->post ) ); ?></a></p>
						<p><?php echo esc_html( wp_trim_words( $new->text, 40, '…' ) ); ?></p>
					</div>
					<div>
						<p class="lkdp-in__label"><?php esc_html_e( 'Asked before', 'lekhana-discussion-pro' ); ?> · <?php echo esc_html( $old->author ); ?> · <a href="<?php echo esc_url( get_comment_link( (int) $old->ID ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( (int) $old->post ) ); ?></a></p>
						<p><?php echo esc_html( wp_trim_words( $old->text, 40, '…' ) ); ?></p>
						<?php if ( $p['answer'] ) : ?>
							<?php $a = get_comment( $p['answer'] ); ?>
							<p class="lkdp-in__answer"><strong><?php esc_html_e( 'Answer:', 'lekhana-discussion-pro' ); ?></strong> <?php echo esc_html( wp_trim_words( self::plain( $a->comment_content ), 40, '…' ) ); ?> <span class="lekhana-muted">– <?php echo esc_html( $a->comment_author ); ?></span></p>
						<?php endif; ?>
					</div>
				</div>
				<div class="lekhana-row">
					<span class="lekhana-badge">
						<?php
						/* translators: %s: percent. */
						echo esc_html( sprintf( __( '%s%% similar', 'lekhana-discussion-pro' ), number_format_i18n( $p['score'] * 100 ) ) );
						?>
					</span>
					<?php if ( $answered ) : ?>
						<span class="lekhana-badge lekhana-badge--ok"><?php esc_html_e( 'Already answered', 'lekhana-discussion-pro' ); ?></span>
					<?php elseif ( $p['answer'] ) : ?>
						<button type="button" class="button button-primary" data-lkdp-point="<?php echo esc_attr( get_comment_link( $p['answer'] ) ); ?>"><?php esc_html_e( 'Reply with a link to that answer', 'lekhana-discussion-pro' ); ?></button>
					<?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Feedback tab.
	 */
	public static function tab_feedback() {
		$r     = self::feedback_report();
		$kinds = self::feedback_kinds();
		$max   = max( 1, max( $r['totals'] ) );
		?>
		<p class="lekhana-muted">
			<?php
			/* translators: %s: number of comments. */
			echo esc_html( sprintf( __( 'What readers find confusing, broken or missing, from the last %s comments. Use it to decide which articles to update.', 'lekhana-discussion-pro' ), number_format_i18n( $r['looked'] ) ) );
			?>
		</p>
		<div class="lekhana-grid lekhana-grid--2">
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Across the site', 'lekhana-discussion-pro' ); ?></h2>
				<ol class="lkdp-in__bars">
				<?php foreach ( $r['totals'] as $k => $n ) : ?>
					<li><div class="lkdp-in__barhead"><span><?php echo esc_html( $kinds[ $k ][0] ); ?></span><strong><?php echo esc_html( number_format_i18n( $n ) ); ?></strong></div><div class="lekhana-bar" aria-hidden="true"><span style="width:<?php echo esc_attr( round( 100 * $n / $max ) ); ?>%"></span></div></li>
				<?php endforeach; ?>
				</ol>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Articles to look at first', 'lekhana-discussion-pro' ); ?></h2>
				<?php if ( ! $r['posts'] ) : ?>
					<p class="lekhana-muted"><?php esc_html_e( 'No complaints or requests found. Readers seem happy.', 'lekhana-discussion-pro' ); ?></p>
				<?php else : ?>
					<ol class="lkdp-in__plain">
						<?php foreach ( array_slice( $r['posts'], 0, 8, true ) as $pid => $p ) : ?>
							<li><a href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>"><?php echo esc_html( get_the_title( $pid ) ); ?></a> <span class="lekhana-badge lekhana-badge--warn"><?php echo esc_html( number_format_i18n( $p['n'] ) ); ?></span></li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
			</div>
		</div>
		<?php foreach ( $r['posts'] as $pid => $p ) : ?>
			<section class="lekhana-card">
				<h3><a href="<?php echo esc_url( get_permalink( $pid ) ); ?>"><?php echo esc_html( get_the_title( $pid ) ); ?></a> <a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>"><?php esc_html_e( 'Edit article', 'lekhana-discussion-pro' ); ?></a></h3>
				<?php foreach ( $p['kinds'] as $k => $info ) : ?>
					<p class="lkdp-in__label"><?php echo esc_html( $kinds[ $k ][0] ); ?> <span class="lekhana-badge"><?php echo esc_html( number_format_i18n( $info['n'] ) ); ?></span></p>
					<ul class="lkdp-in__quotes">
						<?php foreach ( $info['examples'] as $ex ) : ?>
							<li><a href="<?php echo esc_url( get_comment_link( $ex['id'] ) ); ?>" target="_blank" rel="noopener">“<?php echo esc_html( $ex['text'] ); ?>”</a> <span class="lekhana-muted">– <?php echo esc_html( $ex['author'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Colour of a sentiment value (diverging: red – grey – green), with readable text.
	 *
	 * @param float $v Value -1..1.
	 * @return string Inline style.
	 */
	private static function heat( $v ) {
		$v   = max( -1, min( 1, $v * 2 ) );
		$mid = array( 242, 244, 247 );
		$end = $v >= 0 ? array( 18, 183, 106 ) : array( 240, 68, 56 );
		$a   = abs( $v );
		$rgb = array();
		foreach ( array( 0, 1, 2 ) as $i ) {
			$rgb[] = (int) round( $mid[ $i ] + ( $end[ $i ] - $mid[ $i ] ) * $a );
		}
		$ink = $a > 0.6 ? '#ffffff' : '#101828';
		return sprintf( 'background:rgb(%d,%d,%d);color:%s', $rgb[0], $rgb[1], $rgb[2], $ink );
	}

	/**
	 * Sentiment tab.
	 */
	public static function tab_sentiment() {
		$t  = self::sentiment_trends( 6 );
		$ai = class_exists( 'LKDP_AI' ) && LKDP_AI::ready();
		?>
		<div class="lkdp-in__bar">
			<p class="lekhana-muted"><?php esc_html_e( 'The mood of approved comments, from -1 (unhappy) to +1 (happy). Measured with a word list; with an AI key you can check comments more precisely.', 'lekhana-discussion-pro' ); ?></p>
			<?php if ( $ai ) : ?>
				<button type="button" class="button" data-lkdp-sentiment-ai><?php esc_html_e( 'Check the newest 40 comments with AI', 'lekhana-discussion-pro' ); ?></button>
			<?php endif; ?>
		</div>
		<div class="lekhana-card">
			<h2 id="lkdp-in-mood"><?php esc_html_e( 'Mood by month', 'lekhana-discussion-pro' ); ?></h2>
			<?php self::mood_chart( $t ); ?>
		</div>
		<div class="lekhana-card lekhana-card--flush">
			<h2 class="lkdp-in__h"><?php esc_html_e( 'By category', 'lekhana-discussion-pro' ); ?></h2>
			<?php if ( ! $t['cats'] ) : ?>
				<p class="lekhana-empty"><?php esc_html_e( 'No comments in this period.', 'lekhana-discussion-pro' ); ?></p>
			<?php else : ?>
				<div class="lkdp-in__scroll">
				<table class="lekhana-table lkdp-in__heat">
					<caption class="screen-reader-text"><?php esc_html_e( 'Average mood per category and month. Each cell shows the average and the number of comments.', 'lekhana-discussion-pro' ); ?></caption>
					<thead><tr><th scope="col"><?php esc_html_e( 'Category', 'lekhana-discussion-pro' ); ?></th>
						<?php foreach ( $t['months'] as $label ) : ?>
							<th scope="col"><?php echo esc_html( $label ); ?></th>
						<?php endforeach; ?>
					</tr></thead>
					<tbody>
					<?php foreach ( $t['cats'] as $cid => $months ) : ?>
						<tr><th scope="row"><?php echo esc_html( $t['catnames'][ $cid ] ); ?></th>
						<?php foreach ( $months as $cell ) : ?>
							<?php if ( $cell['n'] ) : ?>
								<?php $avg = $cell['sum'] / $cell['n']; ?>
								<td style="<?php echo esc_attr( self::heat( $avg ) ); ?>"><strong><?php echo esc_html( ( $avg > 0 ? '+' : '' ) . number_format_i18n( $avg, 2 ) ); ?></strong> <small>(<?php echo esc_html( number_format_i18n( $cell['n'] ) ); ?>)</small></td>
							<?php else : ?>
								<td class="lekhana-muted">–</td>
							<?php endif; ?>
						<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			<?php endif; ?>
		</div>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'By topic', 'lekhana-discussion-pro' ); ?></h2>
			<?php if ( ! $t['topics'] ) : ?>
				<p class="lekhana-muted"><?php esc_html_e( 'Not enough comments to find topics yet.', 'lekhana-discussion-pro' ); ?></p>
			<?php else : ?>
				<ol class="lkdp-in__bars lkdp-in__diverge">
					<?php foreach ( $t['topics'] as $tp ) : ?>
						<li>
							<div class="lkdp-in__barhead"><span><strong><?php echo esc_html( ucfirst( $tp['label'] ) ); ?></strong> <span class="lekhana-muted"><?php echo esc_html( implode( ', ', array_slice( $tp['words'], 1, 3 ) ) ); ?></span></span><span><?php echo self::mood_badge( $tp['avg'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in mood_badge(). ?> <strong><?php echo esc_html( ( $tp['avg'] > 0 ? '+' : '' ) . number_format_i18n( $tp['avg'], 2 ) ); ?></strong></span></div>
							<div class="lkdp-in__dbar" aria-hidden="true"><span class="<?php echo $tp['avg'] >= 0 ? 'is-pos' : 'is-neg'; ?>" style="width:<?php echo esc_attr( min( 50, round( abs( $tp['avg'] ) * 100 ) ) ); ?>%"></span></div>
							<div class="lekhana-help">
								<?php
								/* translators: 1: comments, 2: negative comments. */
								echo esc_html( sprintf( __( '%1$s comments, %2$s of them unhappy', 'lekhana-discussion-pro' ), number_format_i18n( $tp['n'] ), number_format_i18n( $tp['neg'] ) ) );
								?>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Monthly mood: diverging bars of the average, with positive/negative shares in a table.
	 *
	 * @param array $t Trends.
	 */
	private static function mood_chart( $t ) {
		$w      = 900;
		$h      = 200;
		$left   = 44;
		$plot_w = $w - $left - 10;
		$mid    = 90;
		$amp    = 70;
		$n      = count( $t['months'] );
		$slot   = $plot_w / max( 1, $n );
		$bar_w  = min( 48, $slot * 0.55 );
		$i      = 0;
		$any    = array_sum( wp_list_pluck( $t['overall'], 'n' ) );
		if ( ! $any ) {
			echo '<p class="lekhana-muted">' . esc_html__( 'No comments in the last six months.', 'lekhana-discussion-pro' ) . '</p>';
			return;
		}
		?>
		<div class="lkdp-an__chart" data-lkdp-chart>
		<svg viewBox="0 0 <?php echo esc_attr( $w ); ?> <?php echo esc_attr( $h ); ?>" role="img" aria-labelledby="lkdp-in-mood lkdp-in-mood-desc" class="lkdp-in__svg" preserveAspectRatio="none">
			<desc id="lkdp-in-mood-desc"><?php esc_html_e( 'Average mood of comments per month. Bars above the middle line are positive, below are negative. The table below has the numbers.', 'lekhana-discussion-pro' ); ?></desc>
			<?php foreach ( array( 1, 0.5, 0, -0.5, -1 ) as $g ) : ?>
				<?php $y = $mid - $g * $amp; ?>
				<line class="<?php echo 0 === $g ? 'lkdp-an__axis' : 'lkdp-an__grid'; ?>" x1="<?php echo esc_attr( $left ); ?>" x2="<?php echo esc_attr( $w - 10 ); ?>" y1="<?php echo esc_attr( $y ); ?>" y2="<?php echo esc_attr( $y ); ?>" />
				<text class="lkdp-an__tick" x="<?php echo esc_attr( $left - 6 ); ?>" y="<?php echo esc_attr( $y + 4 ); ?>" text-anchor="end"><?php echo esc_html( ( $g > 0 ? '+' : '' ) . number_format_i18n( $g, 1 ) ); ?></text>
			<?php endforeach; ?>
			<?php foreach ( $t['months'] as $key => $label ) : ?>
				<?php
				$cell = $t['overall'][ $key ];
				$avg  = $cell['n'] ? $cell['sum'] / $cell['n'] : 0;
				$bh   = abs( $avg ) * $amp;
				$x    = $left + $slot * $i + ( $slot - $bar_w ) / 2;
				$y    = $avg >= 0 ? $mid - $bh : $mid;
				/* translators: 1: month, 2: average, 3: comments, 4: positive, 5: negative. */
				$tip = sprintf( __( '%1$s: average %2$s from %3$s comments (%4$s positive, %5$s negative)', 'lekhana-discussion-pro' ), $label, number_format_i18n( $avg, 2 ), number_format_i18n( $cell['n'] ), number_format_i18n( $cell['pos'] ), number_format_i18n( $cell['neg'] ) );
				?>
				<g class="lkdp-an__col" tabindex="0" data-tip="<?php echo esc_attr( $tip ); ?>"><title><?php echo esc_html( $tip ); ?></title>
					<rect class="lkdp-an__hit" x="<?php echo esc_attr( round( $left + $slot * $i, 1 ) ); ?>" y="10" width="<?php echo esc_attr( round( $slot, 1 ) ); ?>" height="<?php echo esc_attr( 2 * $amp + 10 ); ?>" />
					<?php if ( $bh >= 0.5 ) : ?>
						<rect class="<?php echo $avg >= 0 ? 'lkdp-in__pos' : 'lkdp-in__neg'; ?>" x="<?php echo esc_attr( round( $x, 1 ) ); ?>" y="<?php echo esc_attr( round( $y, 1 ) ); ?>" width="<?php echo esc_attr( round( $bar_w, 1 ) ); ?>" height="<?php echo esc_attr( round( $bh, 1 ) ); ?>" rx="3" />
					<?php endif; ?>
				</g>
				<text class="lkdp-an__tick" x="<?php echo esc_attr( round( $left + $slot * $i + $slot / 2, 1 ) ); ?>" y="<?php echo esc_attr( $h - 6 ); ?>" text-anchor="middle"><?php echo esc_html( $label ); ?></text>
				<?php ++$i; ?>
			<?php endforeach; ?>
		</svg>
		<div class="lkdp-an__tip" role="status" aria-live="polite" hidden></div>
		</div>
		<details class="lkdp-an__table">
			<summary><?php esc_html_e( 'Show as a table', 'lekhana-discussion-pro' ); ?></summary>
			<table class="lekhana-table">
				<thead><tr><th scope="col"><?php esc_html_e( 'Month', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Average', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Comments', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Positive', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Negative', 'lekhana-discussion-pro' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $t['months'] as $key => $label ) : ?>
					<?php $cell = $t['overall'][ $key ]; ?>
					<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( $cell['n'] ? number_format_i18n( $cell['sum'] / $cell['n'], 2 ) : '–' ); ?></td><td><?php echo esc_html( number_format_i18n( $cell['n'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $cell['pos'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $cell['neg'] ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</details>
		<?php
	}

	/**
	 * Experts tab.
	 */
	public static function tab_experts() {
		$team = isset( $_GET['team'] ) && '1' === $_GET['team']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter.
		$rows = self::experts( $team );
		?>
		<div class="lkdp-in__bar">
			<p class="lekhana-muted"><?php esc_html_e( 'Readers whose comments get featured, liked, and who answer other readers\' questions. Good people to thank, invite as guest authors or make moderators.', 'lekhana-discussion-pro' ); ?></p>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'team', $team ? '0' : '1' ) ); ?>"><?php echo $team ? esc_html__( 'Hide my team', 'lekhana-discussion-pro' ) : esc_html__( 'Include my team', 'lekhana-discussion-pro' ); ?></a>
		</div>
		<div class="lekhana-card lekhana-card--flush">
		<?php if ( ! $rows ) : ?>
			<p class="lekhana-empty"><?php esc_html_e( 'No standout contributors yet. They appear once readers get likes, featured comments or give answers.', 'lekhana-discussion-pro' ); ?></p>
		<?php else : ?>
			<div class="lkdp-in__scroll">
			<table class="lekhana-table">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Person', 'lekhana-discussion-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Knows about', 'lekhana-discussion-pro' ); ?></th>
					<th scope="col" class="num"><?php esc_html_e( 'Answers', 'lekhana-discussion-pro' ); ?></th>
					<th scope="col" class="num"><?php esc_html_e( 'Featured', 'lekhana-discussion-pro' ); ?></th>
					<th scope="col" class="num"><?php esc_html_e( 'Likes', 'lekhana-discussion-pro' ); ?></th>
					<th scope="col" class="num"><?php esc_html_e( 'Comments', 'lekhana-discussion-pro' ); ?></th>
					<th scope="col" class="num"><?php esc_html_e( 'Trust', 'lekhana-discussion-pro' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $p ) : ?>
					<tr>
						<td><span class="lkdp-in__person"><?php echo get_avatar( $p['email'], 28, '', '' ); ?><span><strong><?php echo esc_html( $p['name'] ); ?></strong><span class="lekhana-help"><?php echo esc_html( $p['email'] ); ?></span></span></span></td>
						<td><?php foreach ( $p['topics'] as $tp ) : ?><span class="lekhana-badge"><?php echo esc_html( $tp ); ?></span> <?php endforeach; ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $p['answers'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $p['featured'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $p['likes'] ) ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $p['comments'] ) ); ?></td>
						<td class="num"><?php echo null === $p['trust'] ? '–' : esc_html( number_format_i18n( $p['trust'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Related discussions tab.
	 */
	public static function tab_related() {
		$pairs = self::related_discussions();
		?>
		<p class="lekhana-muted"><?php esc_html_e( 'Articles whose readers talk about the same things. Link these articles to each other so readers find the whole conversation.', 'lekhana-discussion-pro' ); ?></p>
		<?php if ( ! $pairs ) : ?>
			<div class="lekhana-card lekhana-empty"><p><?php esc_html_e( 'No similar discussions found yet (articles need three or more comments).', 'lekhana-discussion-pro' ); ?></p></div>
		<?php endif; ?>
		<?php foreach ( $pairs as $p ) : ?>
			<div class="lekhana-card lkdp-in__pair">
				<div class="lkdp-in__dupgrid">
					<?php foreach ( array( 'a', 'b' ) as $side ) : ?>
						<div>
							<a href="<?php echo esc_url( get_permalink( $p[ $side ] ) ); ?>"><strong><?php echo esc_html( get_the_title( $p[ $side ] ) ); ?></strong></a>
							<span class="lekhana-muted">
								<?php
								/* translators: %s: comments. */
								echo esc_html( sprintf( _n( '%s comment', '%s comments', $p[ $side . '_n' ], 'lekhana-discussion-pro' ), number_format_i18n( $p[ $side . '_n' ] ) ) );
								?>
							</span>
							<a class="button-link" href="<?php echo esc_url( get_edit_post_link( $p[ $side ] ) ); ?>"><?php esc_html_e( 'Edit', 'lekhana-discussion-pro' ); ?></a>
						</div>
					<?php endforeach; ?>
				</div>
				<p>
					<span class="lkdp-in__label"><?php esc_html_e( 'Both talk about:', 'lekhana-discussion-pro' ); ?></span> <?php echo esc_html( implode( ', ', $p['words'] ) ); ?>
					<span class="lekhana-badge">
						<?php
						/* translators: %s: percent. */
						echo esc_html( sprintf( __( '%s%% similar', 'lekhana-discussion-pro' ), number_format_i18n( $p['score'] * 100 ) ) );
						?>
					</span>
					<?php echo $p['linked'] ? '<span class="lekhana-badge lekhana-badge--ok">' . esc_html__( 'Already linked', 'lekhana-discussion-pro' ) . '</span>' : '<span class="lekhana-badge lekhana-badge--warn">' . esc_html__( 'Not linked yet', 'lekhana-discussion-pro' ) . '</span>'; ?>
				</p>
			</div>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Closing rules and AI settings tab.
	 */
	public static function tab_closing() {
		global $wpdb;
		$s      = self::settings();
		$types  = get_post_types(
			array(
				'public' => true,
			),
			'objects'
		);
		$locked = get_posts(
			array(
				'post_type'   => 'any',
				'meta_key'    => '_lkdp_locked', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Small list for a settings screen.
				'numberposts' => 50,
			)
		);
		$ai_log = get_option( self::AI_LOG, array() );
		$today  = is_array( $ai_log ) && isset( $ai_log[ wp_date( 'Y-m-d' ) ] ) ? (int) $ai_log[ wp_date( 'Y-m-d' ) ] : 0;
		// Discussions that close within a week under the current rules.
		$soon = array();
		if ( (int) $s['close_inactive'] > 0 || (int) $s['close_after'] > 0 ) {
			$posts = get_posts(
				array(
					'post_type'      => (array) $s['close_types'],
					'post_status'    => 'publish',
					'numberposts'    => 300,
					'comment_status' => 'open',
				)
			);
			foreach ( $posts as $p ) {
				if ( '' !== self::closed_reason( $p->ID ) || get_post_meta( $p->ID, '_lkdp_keep_open', true ) ) {
					continue;
				}
				$ends = array();
				if ( (int) $s['close_after'] > 0 ) {
					$ends[] = strtotime( $p->post_date_gmt . ' UTC' ) + (int) $s['close_after'] * DAY_IN_SECONDS;
				}
				if ( (int) $s['close_inactive'] > 0 ) {
					$ends[] = self::last_activity( $p ) + (int) $s['close_inactive'] * DAY_IN_SECONDS;
				}
				$end = min( $ends );
				if ( $end < time() + WEEK_IN_SECONDS ) {
					$soon[] = array( $p, $end );
				}
			}
		}
		unset( $wpdb );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lkdp_insights_save' ); ?>
			<input type="hidden" name="action" value="lkdp_insights_save" />
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Close discussions automatically', 'lekhana-discussion-pro' ); ?></h2>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-close-inactive"><?php esc_html_e( 'Close when nobody commented for', 'lekhana-discussion-pro' ); ?></label>
					<div><input id="lkdp-close-inactive" type="number" min="0" class="small-text" name="lkdp_in[close_inactive]" value="<?php echo esc_attr( (int) $s['close_inactive'] ); ?>" /> <?php esc_html_e( 'days (0 = never)', 'lekhana-discussion-pro' ); ?></div>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-close-after"><?php esc_html_e( 'Close when the article is older than', 'lekhana-discussion-pro' ); ?></label>
					<div><input id="lkdp-close-after" type="number" min="0" class="small-text" name="lkdp_in[close_after]" value="<?php echo esc_attr( (int) $s['close_after'] ); ?>" /> <?php esc_html_e( 'days (0 = never)', 'lekhana-discussion-pro' ); ?></div>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'For these content types', 'lekhana-discussion-pro' ); ?></span>
					<div class="lekhana-checks">
						<?php foreach ( $types as $type ) : ?>
							<?php
							if ( ! post_type_supports( $type->name, 'comments' ) ) {
								continue;
							}
							?>
							<label><input type="checkbox" name="lkdp_in[close_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $s['close_types'], true ) ); ?> /> <?php echo esc_html( $type->labels->name ); ?></label>
						<?php endforeach; ?>
					</div>
				</div>
				<p class="lekhana-help"><?php esc_html_e( 'Closed discussions stay visible; only new comments stop. Lock a single discussion, or keep one open whatever the rules, in the "Discussion rules" box when you edit an article.', 'lekhana-discussion-pro' ); ?></p>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'AI help', 'lekhana-discussion-pro' ); ?></h2>
				<?php if ( ! class_exists( 'LKDP_AI' ) || ! LKDP_AI::ready() ) : ?>
					<p class="lekhana-help">
						<?php esc_html_e( 'Everything on this screen works without AI. To get AI summaries, titles, groupings, reply suggestions and sentiment, add your own key in', 'lekhana-discussion-pro' ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-settings' ) ); ?>"><?php esc_html_e( 'Lekhana Blog › Settings', 'lekhana-discussion-pro' ); ?></a>.
					</p>
				<?php else : ?>
					<p class="lekhana-help">
						<?php
						/* translators: %s: number of AI requests. */
						echo esc_html( sprintf( __( 'AI runs only when you press an AI button, or in the small daily batch below. AI requests today: %s.', 'lekhana-discussion-pro' ), number_format_i18n( $today ) ) );
						?>
					</p>
				<?php endif; ?>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Daily batch', 'lekhana-discussion-pro' ); ?></span>
					<label><input type="checkbox" name="lkdp_in[ai_daily]" value="1" <?php checked( ! empty( $s['ai_daily'] ) ); ?> /> <?php esc_html_e( 'Once a day, summarize busy discussions and check the mood of new comments with AI', 'lekhana-discussion-pro' ); ?></label>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-ai-sum"><?php esc_html_e( 'At most', 'lekhana-discussion-pro' ); ?></label>
					<div><input id="lkdp-ai-sum" type="number" min="0" max="20" class="small-text" name="lkdp_in[ai_summaries]" value="<?php echo esc_attr( (int) $s['ai_summaries'] ); ?>" /> <?php esc_html_e( 'summaries a day', 'lekhana-discussion-pro' ); ?></div>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-ai-sent"><?php esc_html_e( 'At most', 'lekhana-discussion-pro' ); ?></label>
					<div><input id="lkdp-ai-sent" type="number" min="0" max="80" class="small-text" name="lkdp_in[ai_sentiment]" value="<?php echo esc_attr( (int) $s['ai_sentiment'] ); ?>" /> <?php esc_html_e( 'comments checked for mood a day (in one request)', 'lekhana-discussion-pro' ); ?></div>
				</div>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'FAQ data', 'lekhana-discussion-pro' ); ?></h2>
				<label><input type="checkbox" name="lkdp_in[faq_schema]" value="1" <?php checked( ! empty( $s['faq_schema'] ) ); ?> /> <?php esc_html_e( 'Allow FAQ data on articles where you switched it on in the FAQ tab', 'lekhana-discussion-pro' ); ?></label>
			</div>
			<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save changes', 'lekhana-discussion-pro' ); ?></button></p>
		</form>
		<div class="lekhana-grid lekhana-grid--2">
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Locked discussions', 'lekhana-discussion-pro' ); ?></h2>
				<?php if ( ! $locked ) : ?>
					<p class="lekhana-muted"><?php esc_html_e( 'None.', 'lekhana-discussion-pro' ); ?></p>
				<?php else : ?>
					<ul class="lkdp-in__plain">
						<?php foreach ( $locked as $p ) : ?>
							<li data-post="<?php echo esc_attr( $p->ID ); ?>"><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a> <button type="button" class="button button-small" data-lkdp-unlock><?php esc_html_e( 'Unlock', 'lekhana-discussion-pro' ); ?></button></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Closing in the next 7 days', 'lekhana-discussion-pro' ); ?></h2>
				<?php if ( ! $soon ) : ?>
					<p class="lekhana-muted"><?php esc_html_e( 'None.', 'lekhana-discussion-pro' ); ?></p>
				<?php else : ?>
					<ul class="lkdp-in__plain">
						<?php foreach ( array_slice( $soon, 0, 30 ) as $row ) : ?>
							<li><a href="<?php echo esc_url( get_edit_post_link( $row[0]->ID ) ); ?>"><?php echo esc_html( get_the_title( $row[0] ) ); ?></a> <span class="lekhana-muted"><?php echo esc_html( wp_date( get_option( 'date_format' ), $row[1] ) ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Save the settings.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		check_admin_referer( 'lkdp_insights_save' );
		$in = isset( $_POST['lkdp_in'] ) && is_array( $_POST['lkdp_in'] ) ? map_deep( wp_unslash( $_POST['lkdp_in'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep.
		$s  = array(
			'close_inactive' => absint( isset( $in['close_inactive'] ) ? $in['close_inactive'] : 0 ),
			'close_after'    => absint( isset( $in['close_after'] ) ? $in['close_after'] : 0 ),
			'close_types'    => array_values( array_filter( array_map( 'sanitize_key', isset( $in['close_types'] ) ? (array) $in['close_types'] : array() ), 'post_type_exists' ) ),
			'ai_daily'       => empty( $in['ai_daily'] ) ? 0 : 1,
			'ai_summaries'   => min( 20, absint( isset( $in['ai_summaries'] ) ? $in['ai_summaries'] : 3 ) ),
			'ai_sentiment'   => min( 80, absint( isset( $in['ai_sentiment'] ) ? $in['ai_sentiment'] : 40 ) ),
			'faq_schema'     => empty( $in['faq_schema'] ) ? 0 : 1,
		);
		update_option( self::OPTION, $s, false );
		wp_safe_redirect( add_query_arg( 'lekhana_msg', 'saved', admin_url( 'admin.php?page=' . self::SLUG . '&tab=closing' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ *
	 * REST
	 * ------------------------------------------------------------------ */

	/**
	 * Routes under lkdp/v1/insights/.
	 */
	public static function rest() {
		$mod    = static function () {
			return current_user_can( 'moderate_comments' );
		};
		$routes = array(
			'scan'         => array( 'rest_scan', $mod ),
			'reply'        => array( 'rest_reply', $mod ),
			'mark'         => array( 'rest_mark', $mod ),
			'suggest'      => array( 'rest_suggest', $mod ),
			'summary'      => array( 'rest_summary', $mod ),
			'draft'        => array(
				'rest_draft',
				static function () {
					return current_user_can( 'edit_posts' ) && current_user_can( 'moderate_comments' );
				},
			),
			'titles'       => array( 'rest_titles', $mod ),
			'group'        => array( 'rest_group', $mod ),
			'faq'          => array( 'rest_faq', $mod ),
			'lock'         => array( 'rest_lock', $mod ),
			'sentiment-ai' => array( 'rest_sentiment_ai', $mod ),
		);
		foreach ( $routes as $path => $r ) {
			register_rest_route(
				'lkdp/v1',
				'/insights/' . $path,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, $r[0] ),
					'permission_callback' => $r[1],
				)
			);
		}
	}

	/**
	 * A comment the current user may moderate.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_Comment|WP_Error
	 */
	private static function req_comment( $req ) {
		$c = get_comment( absint( $req['comment_id'] ) );
		if ( ! $c || ! current_user_can( 'edit_comment', $c->comment_ID ) ) {
			return new WP_Error( 'lkdp_comment', __( 'Comment not found.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		return $c;
	}

	/**
	 * Scan a batch of older comments.
	 *
	 * @return WP_REST_Response
	 */
	public static function rest_scan() {
		return rest_ensure_response( self::scan_batch( 300 ) );
	}

	/**
	 * Post a reply.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_reply( $req ) {
		$c = self::req_comment( $req );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		$text = trim( (string) $req['content'] );
		if ( '' === $text ) {
			return new WP_Error( 'lkdp_empty', __( 'Write a reply first.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$id = self::post_reply( $c, $text );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return rest_ensure_response(
			array(
				'id'   => $id,
				'link' => get_comment_link( $id ),
			)
		);
	}

	/**
	 * Mark a comment: answered, unanswered, not_question, question.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_mark( $req ) {
		$c = self::req_comment( $req );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		$what = sanitize_key( (string) $req['what'] );
		switch ( $what ) {
			case 'answered':
				update_comment_meta( $c->comment_ID, '_lkdp_answered', 1 );
				break;
			case 'unanswered':
				delete_comment_meta( $c->comment_ID, '_lkdp_answered' );
				break;
			case 'not_question':
				update_comment_meta( $c->comment_ID, '_lkdp_question', 0 );
				update_comment_meta( $c->comment_ID, '_lkdp_q_manual', 1 );
				break;
			case 'question':
				update_comment_meta( $c->comment_ID, '_lkdp_question', 1 );
				update_comment_meta( $c->comment_ID, '_lkdp_q_manual', 1 );
				break;
			default:
				return new WP_Error( 'lkdp_what', __( 'Unknown action.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		delete_transient( 'lkdp_unanswered_count' );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * Suggested reply and articles.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_suggest( $req ) {
		$c = self::req_comment( $req );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		if ( 'articles' === $req['mode'] ) {
			return rest_ensure_response( array( 'articles' => self::suggest_articles( $c, 3 ) ) );
		}
		$res = self::suggest_reply( $c, 'ai' === $req['mode'] );
		return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
	}

	/**
	 * Summarize a discussion.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_summary( $req ) {
		$post_id = absint( $req['post_id'] );
		if ( ! get_post( $post_id ) ) {
			return new WP_Error( 'lkdp_post', __( 'Article not found.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		$res = self::summarize( $post_id, 'ai' === $req['mode'] );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( array( 'html' => self::summary_html( $res ) ) );
	}

	/**
	 * Find a cached opportunity topic.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	private static function req_topic( $req ) {
		$data = self::opportunities( absint( $req['post_id'] ) );
		$key  = sanitize_key( (string) $req['key'] );
		foreach ( $data['topics'] as $t ) {
			if ( $t['key'] === $key ) {
				return $t;
			}
		}
		return new WP_Error( 'lkdp_topic', __( 'This idea changed meanwhile. Please reload the page.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
	}

	/**
	 * Create a draft from an opportunity.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_draft( $req ) {
		$t = self::req_topic( $req );
		if ( is_wp_error( $t ) ) {
			return $t;
		}
		$title = sanitize_text_field( (string) $req['title'] );
		$id    = self::create_draft( $t, '' !== $title ? $title : $t['titles'][0] );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return rest_ensure_response(
			array(
				'id'   => $id,
				'edit' => get_edit_post_link( $id, 'raw' ),
			)
		);
	}

	/**
	 * Better titles with AI for one topic.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_titles( $req ) {
		$t = self::req_topic( $req );
		if ( is_wp_error( $t ) ) {
			return $t;
		}
		$schema = array(
			'type'                 => 'object',
			'properties'           => array(
				'titles' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			'required'             => array( 'titles' ),
			'additionalProperties' => false,
		);
		$list   = '';
		foreach ( array_slice( $t['ids'], 0, 25 ) as $id ) {
			$list .= '- ' . wp_html_excerpt( $t['texts'][ $id ], 300, '…' ) . "\n";
		}
		$res = self::ai_json( 'Suggest 4 clear, specific blog article titles (max 12 words each) that would answer all these reader questions. Same language as the questions. No clickbait.', "Topic: {$t['label']}\nReader questions:\n" . $list, $schema, 500 );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$titles = array_values( array_filter( array_slice( array_map( 'sanitize_text_field', (array) $res['titles'] ), 0, 4 ) ) );
		// Keep them with the cached topic so "Create a draft" can use them.
		$key  = 'lkdp_opps_' . absint( $req['post_id'] );
		$data = get_transient( $key );
		if ( is_array( $data ) ) {
			foreach ( $data['topics'] as $i => $tp ) {
				if ( $tp['key'] === $t['key'] ) {
					$data['topics'][ $i ]['titles'] = array_values( array_unique( array_merge( $titles, $tp['titles'] ) ) );
				}
			}
			set_transient( $key, $data, HOUR_IN_SECONDS );
		}
		return rest_ensure_response( array( 'titles' => $titles ) );
	}

	/**
	 * Group questions with AI.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_group( $req ) {
		$res = self::ai_opportunities( absint( $req['post_id'] ) );
		return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'topics' => count( $res['topics'] ) ) );
	}

	/**
	 * FAQ: blocks, schema, insert into the article, publish schema.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_faq( $req ) {
		$items = self::clean_faq( $req['items'] );
		$do    = sanitize_key( (string) $req['do'] );
		$pid   = absint( $req['post_id'] );
		if ( ! $items && 'schema_off' !== $do ) {
			return new WP_Error( 'lkdp_faq', __( 'Choose at least one question with an answer.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		if ( 'blocks' === $do ) {
			return rest_ensure_response( array( 'text' => self::faq_blocks( $items ) ) );
		}
		if ( 'schema' === $do ) {
			return rest_ensure_response( array( 'text' => '<script type="application/ld+json">' . wp_json_encode( self::faq_schema_data( $items ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' ) );
		}
		if ( ! $pid || ! current_user_can( 'edit_post', $pid ) ) {
			return new WP_Error( 'lkdp_forbidden', __( 'Sorry, you can\'t edit this article.', 'lekhana-discussion-pro' ), array( 'status' => 403 ) );
		}
		if ( 'insert' === $do ) {
			$post = get_post( $pid );
			$res  = wp_update_post(
				array(
					'ID'           => $pid,
					'post_content' => $post->post_content . "\n\n" . self::faq_blocks( $items ),
				),
				true
			);
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			return rest_ensure_response( array( 'edit' => get_edit_post_link( $pid, 'raw' ) ) );
		}
		if ( 'schema_on' === $do || 'schema_off' === $do ) {
			$saved = array(
				'items'  => $items,
				'schema' => 'schema_on' === $do ? 1 : 0,
				'time'   => time(),
			);
			if ( 'schema_off' === $do ) {
				$old            = get_post_meta( $pid, '_lkdp_faq', true );
				$saved['items'] = is_array( $old ) && ! empty( $old['items'] ) ? $old['items'] : $items;
			}
			update_post_meta( $pid, '_lkdp_faq', $saved );
			return rest_ensure_response( array( 'ok' => true ) );
		}
		return new WP_Error( 'lkdp_what', __( 'Unknown action.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
	}

	/**
	 * Lock or unlock a discussion.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_lock( $req ) {
		$pid = absint( $req['post_id'] );
		if ( ! $pid || ! current_user_can( 'edit_post', $pid ) ) {
			return new WP_Error( 'lkdp_forbidden', __( 'Sorry, you can\'t edit this article.', 'lekhana-discussion-pro' ), array( 'status' => 403 ) );
		}
		self::set_lock( $pid, (bool) $req['locked'] );
		return rest_ensure_response( array( 'locked' => (bool) $req['locked'] ) );
	}

	/**
	 * AI sentiment for the newest comments.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_sentiment_ai() {
		$n = self::ai_sentiment_batch( 40 );
		return is_wp_error( $n ) ? $n : rest_ensure_response( array( 'updated' => $n ) );
	}
}
