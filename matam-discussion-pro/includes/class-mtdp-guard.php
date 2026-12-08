<?php
/**
 * Spam and abuse protection for native WordPress comments.
 *
 * Runs on every new comment from someone who is not a moderator:
 *   preprocess_comment   → analyse (spam score, words, toxicity, rules…) and mask profanity.
 *   pre_comment_approved → decide: approve, hold, spam or refuse (WP_Error, nothing is saved).
 *   comment_post         → store the reasons in comment meta "_mtdp_flags" (+ _mtdp_spam, _mtdp_toxicity, _mtdp_trust).
 * Bot checks (honeypot, fill time, JS token) only apply to the normal form (wp-comments-post.php).
 * Akismet's verdict and WordPress's own discussion settings are kept unless a rule says otherwise.
 *
 * Settings: option "mtdp_guard". Person rules: "mtdp_user_rules". Temporary restrictions: "mtdp_cooldowns".
 * Screen "Protection" (matam-protection).
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Guard.
 */
class MTDP_Guard {

	const OPTION    = 'mtdp_guard';
	const RULES     = 'mtdp_user_rules';
	const COOLDOWNS = 'mtdp_cooldowns';

	/**
	 * Analysis of the comment being submitted.
	 *
	 * @var array|null
	 */
	private static $current = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_mtdp_guard', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_mtdp_guard_rule', array( __CLASS__, 'save_rule' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );

		// The comment form.
		add_action( 'comment_form', array( __CLASS__, 'form_fields' ) );

		// Checks.
		add_filter( 'preprocess_comment', array( __CLASS__, 'preprocess' ), 20 );
		add_filter( 'pre_comment_approved', array( __CLASS__, 'decide' ), 20, 2 );
		add_action( 'comment_post', array( __CLASS__, 'after_post' ), 10, 3 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_status' ), 10, 3 );
		add_action( 'mtdp_ai_toxicity', array( __CLASS__, 'ai_check' ) );
	}

	/* ---------------------------------------------------------------------
	 * Settings.
	 * ------------------------------------------------------------------ */

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// Bots.
			'honeypot'        => 1,
			'min_time'        => 3,
			'js_check'        => 1,
			'bot_action'      => 'reject',
			'nojs_action'     => 'hold',
			// Speed.
			'rate_minute'     => 3,
			'rate_hour'       => 20,
			'burst_count'     => 5,
			'burst_minutes'   => 10,
			'ip_emails'       => 3,
			// Spam score.
			'scoring'         => 1,
			'hold_score'      => 40,
			'spam_score'      => 70,
			'max_links'       => 2,
			'bad_tlds'        => "xyz\ntop\nclick\nloan\nwork\ngq\ntk\nml\ncf\nga\nbid\nwin\nstream\ndate\nracing\ncam\nrest\nicu\nbuzz\nmonster",
			'shorteners'      => "bit.ly\ntinyurl.com\ngoo.gl\nt.co\now.ly\nis.gd\nbuff.ly\ncutt.ly\nrebrand.ly\nshorturl.at\nrb.gy\ntiny.cc\nv.gd\ns.id\nt.ly",
			'spam_phrases'    => "buy now\ncheap\ncasino\nviagra\ncialis\npayday loan\nforex\ncrypto investment\nbinary options\nwork from home\nearn money\nmake money online\nseo services\nbacklinks\nguest post\nclick here\nlimited offer\nreplica\nweight loss\nadult dating\nonline pharmacy\nbet now\nfree followers",
			'charset_check'   => 0,
			'scripts'         => array( 'latin' ),
			'duplicates'      => 1,
			// Words.
			'profanity'       => 'mask',
			'profanity_words' => "fuck\nfucking\nfucker\nmotherfucker\nshit\nbullshit\nbitch\nasshole\nbastard\ndickhead\ncunt\nwanker\ntwat\nprick\nslut\nwhore\npiss off",
			'hold_words'      => '',
			'spam_words'      => '',
			'reject_words'    => '',
			// People.
			'first_time'      => 0,
			'trust_approve'   => 0,
			'trust_hold'      => 15,
			'cooldown_flags'  => 3,
			'cooldown_hours'  => 24,
			'cooldown_action' => 'reject',
			// Toxicity.
			'toxicity'        => 1,
			'tox_threshold'   => 60,
			'ai_toxicity'     => 0,
			'ai_daily_cap'    => 200,
		);
	}

	/**
	 * Saved settings.
	 *
	 * @param string|null $key One key.
	 * @return mixed
	 */
	public static function settings( $key = null ) {
		$saved = get_option( self::OPTION, array() );
		$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		return null === $key ? $s : ( isset( $s[ $key ] ) ? $s[ $key ] : null );
	}

	/**
	 * Lines of a list setting, lowercase, empty lines dropped.
	 *
	 * @param string $key Setting.
	 * @return string[]
	 */
	public static function lines( $key ) {
		$text = (string) self::settings( $key );
		$out  = array();
		foreach ( preg_split( '/[\r\n,]+/', $text ) as $line ) {
			$line = trim( function_exists( 'mb_strtolower' ) ? mb_strtolower( $line ) : strtolower( $line ) );
			if ( '' !== $line ) {
				$out[] = $line;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Alphabets for the "unexpected alphabet" check: key => [label, regex class].
	 *
	 * @return array
	 */
	public static function scripts() {
		return array(
			'latin'      => array( __( 'Latin (English, Spanish, German…)', 'matam-discussion-pro' ), '\p{Latin}' ),
			'cyrillic'   => array( __( 'Cyrillic', 'matam-discussion-pro' ), '\p{Cyrillic}' ),
			'greek'      => array( __( 'Greek', 'matam-discussion-pro' ), '\p{Greek}' ),
			'arabic'     => array( __( 'Arabic', 'matam-discussion-pro' ), '\p{Arabic}' ),
			'hebrew'     => array( __( 'Hebrew', 'matam-discussion-pro' ), '\p{Hebrew}' ),
			'devanagari' => array( __( 'Devanagari (Hindi, Marathi…)', 'matam-discussion-pro' ), '\p{Devanagari}' ),
			'bengali'    => array( __( 'Bengali', 'matam-discussion-pro' ), '\p{Bengali}' ),
			'tamil'      => array( __( 'Tamil', 'matam-discussion-pro' ), '\p{Tamil}' ),
			'telugu'     => array( __( 'Telugu', 'matam-discussion-pro' ), '\p{Telugu}' ),
			'kannada'    => array( __( 'Kannada', 'matam-discussion-pro' ), '\p{Kannada}' ),
			'malayalam'  => array( __( 'Malayalam', 'matam-discussion-pro' ), '\p{Malayalam}' ),
			'thai'       => array( __( 'Thai', 'matam-discussion-pro' ), '\p{Thai}' ),
			'cjk'        => array( __( 'Chinese / Japanese kanji', 'matam-discussion-pro' ), '\p{Han}' ),
			'kana'       => array( __( 'Japanese kana', 'matam-discussion-pro' ), '\p{Hiragana}\p{Katakana}' ),
			'hangul'     => array( __( 'Korean', 'matam-discussion-pro' ), '\p{Hangul}' ),
		);
	}

	/**
	 * Action names.
	 *
	 * @return array
	 */
	public static function action_labels() {
		return array(
			'none'    => __( 'Do nothing', 'matam-discussion-pro' ),
			'note'    => __( 'Only note it', 'matam-discussion-pro' ),
			'approve' => __( 'Approve', 'matam-discussion-pro' ),
			'hold'    => __( 'Hold for moderation', 'matam-discussion-pro' ),
			'spam'    => __( 'Send to spam', 'matam-discussion-pro' ),
			'reject'  => __( 'Refuse (not saved)', 'matam-discussion-pro' ),
			'mask'    => __( 'Hide the word with ***', 'matam-discussion-pro' ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Comment form: honeypot, time stamp and JS token.
	 * ------------------------------------------------------------------ */

	/**
	 * Signature.
	 *
	 * @param string $data Data.
	 * @return string
	 */
	private static function sign( $data ) {
		return substr( hash_hmac( 'sha256', $data, wp_salt( 'nonce' ) ), 0, 20 );
	}

	/**
	 * Hidden fields inside the comment form.
	 *
	 * @param int $post_id Post.
	 */
	public static function form_fields( $post_id = 0 ) {
		$s       = self::settings();
		$post_id = (int) ( $post_id ? $post_id : get_the_ID() );
		if ( ! empty( $s['honeypot'] ) ) {
			echo '<p class="mtdp-hp" aria-hidden="true" style="position:absolute!important;left:-9999px!important;width:1px;height:1px;overflow:hidden"><label>' . esc_html__( 'Leave this field empty', 'matam-discussion-pro' ) . ' <input type="text" name="mtdp_website" value="" tabindex="-1" autocomplete="off" /></label></p>';
		}
		$ts = time();
		echo '<input type="hidden" name="mtdp_t" value="' . esc_attr( $ts . '.' . self::sign( 't|' . $ts . '|' . $post_id ) ) . '" />';
		if ( ! empty( $s['js_check'] ) ) {
			echo '<input type="hidden" name="mtdp_js" value="" data-mtdp="' . esc_attr( strrev( self::sign( 'js|' . $post_id ) ) ) . '" />';
			wp_enqueue_script( 'mtdp-protection', MTDP_URL . 'assets/js/protection-front.js', array(), mtdp_asset_version( 'assets/js/protection-front.js' ), true );
		}
	}

	/* ---------------------------------------------------------------------
	 * Checks.
	 * ------------------------------------------------------------------ */

	/**
	 * Should this submission be checked?
	 *
	 * @param array $c Comment data.
	 * @return bool
	 */
	private static function applies( $c ) {
		if ( ! empty( $c['user_id'] ) && user_can( (int) $c['user_id'], 'moderate_comments' ) ) {
			return false;
		}
		if ( current_user_can( 'moderate_comments' ) && ! did_action( 'pre_comment_on_post' ) ) {
			return false;
		}
		// Pingbacks between your own articles.
		if ( isset( $c['comment_type'] ) && in_array( $c['comment_type'], array( 'pingback', 'trackback' ), true ) && ! empty( $c['comment_author_url'] ) && self::host( $c['comment_author_url'] ) === self::host( home_url() ) ) {
			return false;
		}
		/**
		 * Skip protection for a comment.
		 *
		 * @param bool  $check Check it.
		 * @param array $c     Comment data.
		 */
		return (bool) apply_filters( 'mtdp_guard_applies', true, $c );
	}

	/**
	 * Analyse and mask profanity before WordPress checks the comment.
	 *
	 * @param array $c Comment data.
	 * @return array
	 */
	public static function preprocess( $c ) {
		self::$current = null;
		if ( ! is_array( $c ) || ! self::applies( $c ) ) {
			return $c;
		}
		$res = self::analyse( $c, true );
		if ( null !== $res['masked'] ) {
			$c['comment_content'] = $res['masked'];
		}
		self::$current = $res;
		return $c;
	}

	/**
	 * Final decision.
	 *
	 * @param int|string|WP_Error $approved Status from WordPress (and Akismet).
	 * @param array               $c        Comment data.
	 * @return int|string|WP_Error
	 */
	public static function decide( $approved, $c ) {
		if ( is_wp_error( $approved ) || null === self::$current ) {
			return $approved;
		}
		$res = self::$current;
		if ( 'spam' === $approved && 'approve' !== $res['decision'] ) {
			$who = class_exists( 'Akismet' ) ? __( 'Akismet marked it as spam', 'matam-discussion-pro' ) : __( 'WordPress marked it as spam', 'matam-discussion-pro' );
			self::$current['reasons'][] = self::reason( 'akismet', $who, 'spam', 0 );
		}
		if ( 'trash' === $approved && 'approve' !== $res['decision'] ) {
			self::$current['reasons'][] = self::reason( 'disallowed', __( 'Matches WordPress\'s disallowed comment keys', 'matam-discussion-pro' ), 'note', 0 );
		}
		switch ( $res['decision'] ) {
			case 'reject':
				self::record_refusal( $c, $res );
				self::$current = null;
				return new WP_Error( 'mtdp_refused', $res['message'], 403 );
			case 'approve':
				self::$current['status'] = 1;
				return 1;
			case 'spam':
				self::$current['status'] = 'spam';
				return 'spam';
			case 'hold':
				if ( 'spam' === $approved || 'trash' === $approved ) {
					return $approved;
				}
				self::$current['status'] = 0;
				return 0;
			case 'trusted':
				if ( 'spam' === $approved || 'trash' === $approved ) {
					return $approved;
				}
				self::$current['status'] = 1;
				return 1;
		}
		return $approved;
	}

	/**
	 * Store the reasons on the new comment.
	 *
	 * @param int        $comment_id Comment.
	 * @param int|string $approved   Status.
	 * @param array      $c          Data.
	 */
	public static function after_post( $comment_id, $approved, $c = array() ) {
		$res = self::$current;
		self::$current = null;
		if ( null === $res ) {
			return;
		}
		if ( $res['reasons'] ) {
			update_comment_meta( $comment_id, '_mtdp_flags', $res['reasons'] );
		}
		update_comment_meta( $comment_id, '_mtdp_spam', (int) $res['spam'] );
		update_comment_meta( $comment_id, '_mtdp_toxicity', round( (float) $res['toxicity'], 2 ) );
		update_comment_meta( $comment_id, '_mtdp_trust', (int) $res['trust'] );
		if ( 'spam' === $approved ) {
			self::maybe_cooldown( get_comment( $comment_id ) );
		}
		$s = self::settings();
		if ( 'spam' !== $approved && ! empty( $s['ai_toxicity'] ) && class_exists( 'MTDP_AI' ) && MTDP_AI::ready() ) {
			wp_schedule_single_event( time(), 'mtdp_ai_toxicity', array( (int) $comment_id ) );
		}
	}

	/**
	 * Build a reason.
	 *
	 * @param string $code   Code.
	 * @param string $label  Plain text.
	 * @param string $action note, hold, spam, reject, approve.
	 * @param int    $points Spam points.
	 * @return array
	 */
	private static function reason( $code, $label, $action = 'note', $points = 0 ) {
		return array(
			'code'   => $code,
			'label'  => $label,
			'action' => $action,
			'points' => (int) $points,
		);
	}

	/**
	 * Lowercase.
	 *
	 * @param string $s Text.
	 * @return string
	 */
	private static function lower( $s ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $s ) : strtolower( (string) $s );
	}

	/**
	 * Regex matching any of the words/phrases as whole words.
	 *
	 * @param string[] $words Words.
	 * @return string|null
	 */
	private static function word_regex( $words ) {
		$parts = array();
		foreach ( $words as $w ) {
			$w = trim( $w );
			if ( '' !== $w ) {
				$parts[] = str_replace( '\\*', '[\p{L}\p{N}]*', preg_quote( $w, '/' ) );
			}
		}
		if ( ! $parts ) {
			return null;
		}
		return '/(?<![\p{L}\p{N}])(' . implode( '|', $parts ) . ')(?![\p{L}\p{N}])/iu';
	}

	/**
	 * Words from a list found in the text.
	 *
	 * @param string   $text  Text.
	 * @param string[] $words Words.
	 * @return string[]
	 */
	public static function find_words( $text, $words ) {
		$re = self::word_regex( $words );
		if ( ! $re || ! preg_match_all( $re, (string) $text, $m ) ) {
			return array();
		}
		return array_values( array_unique( array_map( array( __CLASS__, 'lower' ), $m[1] ) ) );
	}

	/**
	 * Links in a text.
	 *
	 * @param string $text Text.
	 * @return string[] URLs.
	 */
	public static function links( $text ) {
		preg_match_all( '#(?:https?://|www\.)[^\s"\'<>\]\[)]+#i', (string) $text, $m );
		$urls = $m[0];
		preg_match_all( '#\[url=([^\]]+)\]#i', (string) $text, $m2 );
		return array_values( array_unique( array_merge( $urls, $m2[1] ) ) );
	}

	/**
	 * Host of a URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function host( $url ) {
		if ( 0 === stripos( $url, 'www.' ) ) {
			$url = 'http://' . $url;
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		return $host ? strtolower( $host ) : '';
	}

	/**
	 * Analyse a comment.
	 *
	 * @param array $c    Comment data (comment_content, comment_author, comment_author_email, comment_author_url,
	 *                    comment_author_IP, comment_post_ID, user_id).
	 * @param bool  $live True for a real submission (bot checks, speed limits); false for the test tool.
	 * @return array decision (approve|hold|spam|reject|trusted|keep), reasons, spam, toxicity, trust, masked, message.
	 */
	public static function analyse( $c, $live = true ) {
		$s       = self::settings();
		$content = isset( $c['comment_content'] ) ? (string) $c['comment_content'] : '';
		$author  = isset( $c['comment_author'] ) ? (string) $c['comment_author'] : '';
		$email   = isset( $c['comment_author_email'] ) ? strtolower( trim( (string) $c['comment_author_email'] ) ) : '';
		$url     = isset( $c['comment_author_url'] ) ? (string) $c['comment_author_url'] : '';
		$ip      = isset( $c['comment_author_IP'] ) ? (string) $c['comment_author_IP'] : '';
		$post_id = isset( $c['comment_post_ID'] ) ? (int) $c['comment_post_ID'] : 0;
		$user_id = isset( $c['user_id'] ) ? (int) $c['user_id'] : 0;
		$type    = isset( $c['comment_type'] ) ? (string) $c['comment_type'] : 'comment';
		$reasons = array();
		$points  = 0;
		$masked  = null;
		$message = __( 'Sorry, your comment could not be posted.', 'matam-discussion-pro' );

		// 1. Rules for a person (user, email, IP, domain).
		$rule = self::match_rule( $user_id, $email, $ip, $url );
		if ( $rule ) {
			$label = sprintf(
				/* translators: 1: rule type such as Email, 2: value. */
				__( 'Rule for %1$s %2$s', 'matam-discussion-pro' ),
				self::rule_types()[ $rule['type'] ],
				$rule['value']
			);
			if ( 'approve' === $rule['action'] ) {
				return self::result( 'approve', array( self::reason( 'rule', $label . ' · ' . __( 'always approve', 'matam-discussion-pro' ), 'approve' ) ), 0, 0, $email, $user_id, null, $message );
			}
			if ( 'block' === $rule['action'] ) {
				return self::result( 'reject', array( self::reason( 'rule', $label . ' · ' . __( 'blocked', 'matam-discussion-pro' ), 'reject' ) ), 0, 0, $email, $user_id, null, __( 'Sorry, you can\'t comment on this site.', 'matam-discussion-pro' ) );
			}
			$reasons[] = self::reason( 'rule', $label . ' · ' . __( 'always hold', 'matam-discussion-pro' ), 'hold' );
		}

		// 2. Temporary restriction after repeated spam.
		$cool = self::cooldown_for( $email, $ip );
		if ( $cool ) {
			$act       = in_array( $s['cooldown_action'], array( 'hold', 'spam', 'reject' ), true ) ? $s['cooldown_action'] : 'reject';
			$reasons[] = self::reason(
				'cooldown',
				sprintf(
					/* translators: %s: date and time. */
					__( 'Temporarily restricted until %s after repeated spam', 'matam-discussion-pro' ),
					wp_date( get_option( 'time_format' ) . ', ' . get_option( 'date_format' ), (int) $cool['until'] )
				),
				$act
			);
			$message = __( 'You can\'t comment right now because recent comments from you were marked as spam. Please try again later.', 'matam-discussion-pro' );
		}

		$is_form = $live && did_action( 'pre_comment_on_post' );

		// 3. Bots (only the normal comment form).
		if ( $is_form && ! in_array( $type, array( 'pingback', 'trackback' ), true ) ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Public comment form; WordPress itself uses no nonce here. These are our own spam-trap fields.
			$bot_action = in_array( $s['bot_action'], array( 'hold', 'spam', 'reject' ), true ) ? $s['bot_action'] : 'reject';
			if ( ! empty( $s['honeypot'] ) && ! empty( $_POST['mtdp_website'] ) ) {
				$reasons[] = self::reason( 'honeypot', __( 'Filled in the hidden trap field (a bot)', 'matam-discussion-pro' ), $bot_action );
			}
			$t = isset( $_POST['mtdp_t'] ) ? sanitize_text_field( wp_unslash( $_POST['mtdp_t'] ) ) : '';
			$parts = explode( '.', $t );
			if ( 2 !== count( $parts ) || ! hash_equals( self::sign( 't|' . (int) $parts[0] . '|' . $post_id ), $parts[1] ) ) {
				$reasons[] = self::reason( 'no_form', __( 'Sent without loading the comment form', 'matam-discussion-pro' ), $bot_action );
			} elseif ( (int) $s['min_time'] > 0 && time() - (int) $parts[0] < (int) $s['min_time'] ) {
				$reasons[] = self::reason(
					'too_fast',
					sprintf(
						/* translators: %d: seconds. */
						__( 'Form filled in under %d seconds', 'matam-discussion-pro' ),
						(int) $s['min_time']
					),
					$bot_action
				);
			}
			if ( ! empty( $s['js_check'] ) ) {
				$js = isset( $_POST['mtdp_js'] ) ? sanitize_text_field( wp_unslash( $_POST['mtdp_js'] ) ) : '';
				if ( ! hash_equals( self::sign( 'js|' . $post_id ), $js ) ) {
					$na        = in_array( $s['nojs_action'], array( 'note', 'hold', 'spam', 'reject' ), true ) ? $s['nojs_action'] : 'hold';
					$reasons[] = self::reason( 'no_js', __( 'Browser check missing (JavaScript off or a bot)', 'matam-discussion-pro' ), $na );
				}
			}
			// phpcs:enable
		}

		// 4. Speed limits and suspicious IP activity.
		$ip_ok   = self::ip_checks( $ip );
		$is_ping = in_array( $type, array( 'pingback', 'trackback' ), true );
		$key     = $user_id ? 'u' . $user_id : ( $ip_ok ? 'ip' . $ip : ( '' !== $email ? 'e' . $email : '' ) );
		if ( $live && ! $is_ping && '' !== $key ) {
			$times = self::bump_rate( $key );
			$now   = time();
			$min   = count(
				array_filter(
					$times,
					static function ( $t ) use ( $now ) {
						return $t > $now - MINUTE_IN_SECONDS;
					}
				)
			);
			if ( (int) $s['rate_minute'] > 0 && $min > (int) $s['rate_minute'] ) {
				$reasons[] = self::reason( 'rate', __( 'Too many comments in one minute', 'matam-discussion-pro' ), 'reject' );
				$message   = __( 'You are commenting too fast. Please wait a minute and try again.', 'matam-discussion-pro' );
			} elseif ( (int) $s['rate_hour'] > 0 && count( $times ) > (int) $s['rate_hour'] ) {
				$reasons[] = self::reason( 'rate', __( 'Too many comments in one hour', 'matam-discussion-pro' ), 'reject' );
				$message   = __( 'You have sent a lot of comments in the last hour. Please try again later.', 'matam-discussion-pro' );
			}
		}
		if ( $live && $ip_ok ) {
			$act = self::ip_activity( $ip, (int) $s['burst_minutes'] );
			if ( (int) $s['burst_count'] > 0 && $act['recent'] >= (int) $s['burst_count'] ) {
				$reasons[] = self::reason(
					'burst',
					sprintf(
						/* translators: 1: number of comments, 2: minutes. */
						__( '%1$d comments from this IP address in %2$d minutes', 'matam-discussion-pro' ),
						$act['recent'],
						(int) $s['burst_minutes']
					),
					'hold'
				);
			}
			$emails = $act['emails'];
			if ( '' !== $email && ! in_array( $email, $emails, true ) ) {
				$emails[] = $email;
			}
			if ( (int) $s['ip_emails'] > 0 && count( $emails ) >= (int) $s['ip_emails'] ) {
				$reasons[] = self::reason(
					'ip_emails',
					sprintf(
						/* translators: %d: number of email addresses. */
						__( '%d different email addresses from one IP address today', 'matam-discussion-pro' ),
						count( $emails )
					),
					'hold'
				);
			}
		}

		// 5. Spam score.
		$text  = $content . ' ' . $author;
		$home  = self::host( home_url() );
		$links = array_values(
			array_filter(
				self::links( $content ),
				static function ( $u ) use ( $home ) {
					return self::host( $u ) !== $home;
				}
			)
		);
		if ( ! empty( $s['scoring'] ) ) {
			$n = max( count( $links ), substr_count( strtolower( $content ), '<a ' ) - substr_count( strtolower( $content ), '<a href="' . strtolower( home_url() ) ) );
			if ( $n > 0 ) {
				$p       = min( 30, 10 * $n );
				$points += $p;
				$reasons[] = self::reason(
					'links',
					/* translators: %d: number of links. */
					sprintf( _n( '%d link', '%d links', $n, 'matam-discussion-pro' ), $n ),
					'note',
					$p
				);
			}
			if ( (int) $s['max_links'] >= 0 && $n > (int) $s['max_links'] ) {
				$points   += 25;
				$reasons[] = self::reason(
					'excessive_links',
					sprintf(
						/* translators: %d: allowed number of links. */
						__( 'More links than allowed (%d)', 'matam-discussion-pro' ),
						(int) $s['max_links']
					),
					'note',
					25
				);
			}
			$all_urls = $links;
			if ( '' !== $url ) {
				$all_urls[] = $url;
			}
			$tlds  = self::lines( 'bad_tlds' );
			$short = self::lines( 'shorteners' );
			$sus   = array();
			$bad   = array();
			$shr   = array();
			foreach ( $all_urls as $u ) {
				$host = self::host( $u );
				if ( '' === $host ) {
					continue;
				}
				$tld = substr( strrchr( '.' . $host, '.' ), 1 );
				if ( in_array( ltrim( $tld, '.' ), $tlds, true ) ) {
					$bad[] = $host;
				}
				foreach ( $short as $sh ) {
					if ( $host === $sh || substr( $host, -strlen( '.' . $sh ) ) === '.' . $sh ) {
						$shr[] = $host;
					}
				}
				if ( preg_match( '/^\d{1,3}(\.\d{1,3}){3}$/', $host ) || false !== strpos( $host, 'xn--' ) || substr_count( $host, '-' ) >= 3 || substr_count( $host, '.' ) >= 4 || preg_match( '#\.(exe|scr|apk|zip|rar|msi|bat)(\?|$)#i', $u ) || preg_match( '#[?&](url|redirect|goto|out)=https?#i', $u ) || preg_match( '#https?://[^/]*@#', $u ) ) {
					$sus[] = $host;
				}
			}
			if ( $bad ) {
				$points   += 20;
				$reasons[] = self::reason( 'bad_tld', __( 'Link to a domain ending often used for spam', 'matam-discussion-pro' ) . ' (' . implode( ', ', array_unique( $bad ) ) . ')', 'note', 20 );
			}
			if ( $shr ) {
				$points   += 25;
				$reasons[] = self::reason( 'shortener', __( 'Hidden link (URL shortener)', 'matam-discussion-pro' ) . ' (' . implode( ', ', array_unique( $shr ) ) . ')', 'note', 25 );
			}
			if ( $sus ) {
				$points   += 25;
				$reasons[] = self::reason( 'suspicious_url', __( 'Suspicious link', 'matam-discussion-pro' ) . ' (' . implode( ', ', array_unique( $sus ) ) . ')', 'note', 25 );
			}
			if ( preg_match( '#https?://|www\.|\.(com|net|org|xyz|top|ru|info|biz)\b#i', $author ) ) {
				$points   += 30;
				$reasons[] = self::reason( 'url_in_name', __( 'Web address in the name', 'matam-discussion-pro' ), 'note', 30 );
			}
			$letters = preg_replace( '/[^\p{L}]/u', '', $content );
			$len     = function_exists( 'mb_strlen' ) ? mb_strlen( $letters ) : strlen( $letters );
			if ( $len >= 20 ) {
				$upper = preg_match_all( '/\p{Lu}/u', $letters );
				if ( $upper / $len > 0.7 ) {
					$points   += 15;
					$reasons[] = self::reason( 'caps', __( 'Written in capital letters', 'matam-discussion-pro' ), 'note', 15 );
				}
			}
			if ( preg_match( '/(.)\1{5,}/u', $content ) || preg_match( '/([!?$€])\1{3,}/u', $content ) ) {
				$points   += 10;
				$reasons[] = self::reason( 'repeated_chars', __( 'Repeated characters', 'matam-discussion-pro' ), 'note', 10 );
			}
			$phrases = self::find_words( $text, self::lines( 'spam_phrases' ) );
			if ( $phrases ) {
				$p         = min( 45, 15 * count( $phrases ) );
				$points   += $p;
				$reasons[] = self::reason( 'spam_phrases', __( 'Known spam phrases', 'matam-discussion-pro' ) . ': ' . implode( ', ', $phrases ), 'note', $p );
			}
			if ( preg_match( '#\[url=|\[link=#i', $content ) ) {
				$points   += 25;
				$reasons[] = self::reason( 'bbcode', __( 'Forum-style link code', 'matam-discussion-pro' ), 'note', 25 );
			}
			$plain = trim( wp_strip_all_tags( $content ) );
			if ( '' !== $url && strlen( $plain ) < 60 && preg_match( '/^(nice|great|good|awesome|thanks?|thank you|cool|wow|interesting|very (nice|good|informative))\b/i', $plain ) ) {
				$points   += 20;
				$reasons[] = self::reason( 'generic', __( 'Short generic praise with a website', 'matam-discussion-pro' ), 'note', 20 );
			}
			if ( '' !== $plain && strlen( $plain ) < 25 && $links ) {
				$points   += 15;
				$reasons[] = self::reason( 'link_only', __( 'Almost only a link', 'matam-discussion-pro' ), 'note', 15 );
			}
			if ( ! empty( $s['charset_check'] ) && '' !== $letters ) {
				$allowed = (array) $s['scripts'];
				$known   = 0;
				foreach ( self::scripts() as $k => $sc ) {
					if ( in_array( $k, $allowed, true ) ) {
						$known += preg_match_all( '/[' . $sc[1] . ']/u', $letters );
					}
				}
				if ( $len >= 10 && $known / max( 1, $len ) < 0.5 ) {
					$points   += 40;
					$reasons[] = self::reason( 'charset', __( 'Written in an alphabet your site does not use', 'matam-discussion-pro' ), 'note', 40 );
				}
			}
			if ( ! empty( $s['duplicates'] ) ) {
				$dup = self::duplicates( $content, $email, $ip );
				if ( $dup['same_person'] ) {
					$points   += 50;
					$reasons[] = self::reason(
						'repeated',
						sprintf(
							/* translators: %d: number of comments. */
							_n( 'Same comment already sent by this person (%d time)', 'Same comment already sent by this person (%d times)', $dup['same_person'], 'matam-discussion-pro' ),
							$dup['same_person']
						),
						'note',
						50
					);
				} elseif ( $dup['others'] ) {
					$points   += 40;
					$reasons[] = self::reason(
						'duplicate',
						sprintf(
							/* translators: %d: number of posts. */
							_n( 'Same text already posted on %d article', 'Same text already posted on %d articles', $dup['posts'], 'matam-discussion-pro' ),
							max( 1, $dup['posts'] )
						),
						'note',
						40
					);
				}
			}
			$points = min( 100, $points );
			if ( $points >= (int) $s['spam_score'] ) {
				$reasons[] = self::reason(
					'spam_score',
					/* translators: %d: spam score. */
					sprintf( __( 'Spam score %d/100', 'matam-discussion-pro' ), $points ),
					'spam'
				);
			} elseif ( $points >= (int) $s['hold_score'] ) {
				$reasons[] = self::reason(
					'spam_score',
					/* translators: %d: spam score. */
					sprintf( __( 'Spam score %d/100', 'matam-discussion-pro' ), $points ),
					'hold'
				);
			}
		}

		// 6. Word lists.
		foreach ( array(
			'reject_words' => 'reject',
			'spam_words'   => 'spam',
			'hold_words'   => 'hold',
		) as $list => $act ) {
			$found = self::find_words( $text . ' ' . $email . ' ' . $url, self::lines( $list ) );
			if ( $found ) {
				$reasons[] = self::reason( 'keyword', __( 'Blocked words', 'matam-discussion-pro' ) . ': ' . implode( ', ', $found ), $act );
				if ( 'reject' === $act ) {
					$message = __( 'Sorry, your comment contains words that are not allowed here.', 'matam-discussion-pro' );
				}
			}
		}

		// 7. Profanity.
		$prof_list = self::lines( 'profanity_words' );
		$prof      = self::find_words( $content, $prof_list );
		if ( $prof && 'off' !== $s['profanity'] ) {
			if ( 'mask' === $s['profanity'] ) {
				$masked    = self::mask( $content, $prof_list );
				$reasons[] = self::reason( 'profanity', __( 'Bad language hidden', 'matam-discussion-pro' ) . ': ' . implode( ', ', $prof ), 'note' );
			} else {
				$reasons[] = self::reason( 'profanity', __( 'Bad language', 'matam-discussion-pro' ) . ': ' . implode( ', ', $prof ), 'hold' === $s['profanity'] ? 'hold' : ( 'spam' === $s['profanity'] ? 'spam' : 'note' ) );
			}
		}

		// 8. Toxicity (word heuristic; AI runs later in the background when switched on).
		$tox = self::toxicity( $content );
		if ( ! empty( $s['toxicity'] ) && $tox['score'] >= (int) $s['tox_threshold'] / 100 ) {
			$reasons[] = self::reason(
				'toxicity',
				sprintf(
					/* translators: 1: percentage, 2: words found. */
					__( 'Possibly hurtful or harassing (%1$d%%): %2$s', 'matam-discussion-pro' ),
					round( $tox['score'] * 100 ),
					implode( ', ', $tox['words'] )
				),
				'hold'
			);
		}

		// 9. People: first comment and trust.
		$trust = class_exists( 'MTDP_Trust' ) ? MTDP_Trust::explain( '' !== $email ? $email : ( $user_id ? get_userdata( $user_id ) : '' ) ) : array( 'score' => 50 );
		$score = (int) $trust['score'];
		if ( ! empty( $s['first_time'] ) && ! self::has_approved( $email, $user_id ) ) {
			$reasons[] = self::reason( 'first_time', __( 'First comment from this person', 'matam-discussion-pro' ), 'hold' );
		}
		if ( (int) $s['trust_hold'] > 0 && $score < (int) $s['trust_hold'] && ( '' !== $email || $user_id ) ) {
			$reasons[] = self::reason(
				'low_trust',
				/* translators: %d: trust score. */
				sprintf( __( 'Low trust score (%d)', 'matam-discussion-pro' ), $score ),
				'hold'
			);
		}

		// Decide.
		$order    = array(
			'reject' => 4,
			'spam'   => 3,
			'hold'   => 2,
		);
		$decision = 'keep';
		$rank     = 0;
		foreach ( $reasons as $r ) {
			if ( isset( $order[ $r['action'] ] ) && $order[ $r['action'] ] > $rank ) {
				$rank     = $order[ $r['action'] ];
				$decision = $r['action'];
			}
		}
		if ( 'keep' === $decision && (int) $s['trust_approve'] > 0 && $score >= (int) $s['trust_approve'] ) {
			$decision  = 'trusted';
			$reasons[] = self::reason(
				'trusted',
				/* translators: %d: trust score. */
				sprintf( __( 'Trusted commenter (%d), approved automatically', 'matam-discussion-pro' ), $score ),
				'approve'
			);
		}
		return self::result( $decision, $reasons, $points, $tox['score'], $email, $user_id, $masked, $message, $score );
	}

	/**
	 * Result array.
	 *
	 * @param string      $decision Decision.
	 * @param array       $reasons  Reasons.
	 * @param int         $points   Spam score.
	 * @param float       $tox      Toxicity 0–1.
	 * @param string      $email    Email.
	 * @param int         $user_id  User.
	 * @param string|null $masked   Masked content.
	 * @param string      $message  Message when refused.
	 * @param int|null    $trust    Trust score.
	 * @return array
	 */
	private static function result( $decision, $reasons, $points, $tox, $email, $user_id, $masked, $message, $trust = null ) {
		if ( null === $trust ) {
			$trust = class_exists( 'MTDP_Trust' ) && ( '' !== $email || $user_id ) ? MTDP_Trust::score( '' !== $email ? $email : get_userdata( $user_id ) ) : 50;
		}
		return array(
			'decision' => $decision,
			'reasons'  => $reasons,
			'spam'     => (int) $points,
			'toxicity' => (float) $tox,
			'trust'    => (int) $trust,
			'masked'   => $masked,
			'message'  => $message,
		);
	}

	/**
	 * Hide listed words: "f***".
	 *
	 * @param string   $text  Text.
	 * @param string[] $words Words.
	 * @return string
	 */
	public static function mask( $text, $words ) {
		$re = self::word_regex( $words );
		if ( ! $re ) {
			return $text;
		}
		return (string) preg_replace_callback(
			$re,
			static function ( $m ) {
				$w   = $m[1];
				$len = function_exists( 'mb_strlen' ) ? mb_strlen( $w ) : strlen( $w );
				$f   = function_exists( 'mb_substr' ) ? mb_substr( $w, 0, 1 ) : substr( $w, 0, 1 );
				return $f . str_repeat( '*', max( 1, $len - 1 ) );
			},
			$text
		);
	}

	/**
	 * Word-based toxicity estimate.
	 *
	 * @param string $text Text.
	 * @return array score 0–1, words.
	 */
	public static function toxicity( $text ) {
		$insults = array( 'idiot', 'idiots', 'stupid', 'moron', 'morons', 'dumb', 'loser', 'losers', 'pathetic', 'worthless', 'clown', 'imbecile', 'ignorant', 'scum', 'trash', 'garbage', 'disgusting', 'ugly', 'fool', 'brainless', 'clueless', 'incompetent', 'liar', 'hate you', 'you suck', 'shut up', 'nobody cares', 'get lost', 'go to hell' );
		$threats = array( 'kill yourself', 'kys', 'hope you die', 'i will find you', 'i know where you live', 'you deserve to die', 'watch your back', 'beat you up' );
		/**
		 * Words used by the toxicity estimate.
		 *
		 * @param array $lists insults, threats.
		 */
		$lists   = (array) apply_filters(
			'mtdp_toxicity_words',
			array(
				'insults' => $insults,
				'threats' => $threats,
			)
		);
		$found_i = self::find_words( $text, (array) $lists['insults'] );
		$found_t = self::find_words( $text, (array) $lists['threats'] );
		$found_p = self::find_words( $text, self::lines( 'profanity_words' ) );
		$score   = 0.3 * count( $found_i ) + 0.7 * count( $found_t ) + 0.15 * count( $found_p );
		if ( $found_i && preg_match( '/\b(you|you\'re|youre|ur|u r|your)\b/i', $text ) ) {
			$score += 0.25;
		}
		$letters = preg_replace( '/[^\p{L}]/u', '', $text );
		if ( strlen( $letters ) >= 12 && preg_match_all( '/\p{Lu}/u', $letters ) / max( 1, strlen( $letters ) ) > 0.7 ) {
			$score += 0.1;
		}
		if ( $found_i && preg_match( '/!{2,}/', $text ) ) {
			$score += 0.05;
		}
		return array(
			'score' => min( 1, round( $score, 2 ) ),
			'words' => array_merge( $found_t, $found_i, $found_p ),
		);
	}

	/**
	 * Has this person an approved comment?
	 *
	 * @param string $email   Email.
	 * @param int    $user_id User.
	 * @return bool
	 */
	private static function has_approved( $email, $user_id ) {
		global $wpdb;
		if ( '' === $email && ! $user_id ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One indexed lookup per submission.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT comment_ID FROM {$wpdb->comments} WHERE ( comment_author_email = %s OR ( user_id > 0 AND user_id = %d ) ) AND comment_approved = '1' LIMIT 1", $email, $user_id ) );
	}

	/**
	 * Same text already on the site?
	 *
	 * @param string $content Content.
	 * @param string $email   Email.
	 * @param string $ip      IP.
	 * @return array same_person, others, posts.
	 */
	private static function duplicates( $content, $email, $ip ) {
		global $wpdb;
		$out  = array(
			'same_person' => 0,
			'others'      => 0,
			'posts'       => 0,
		);
		$text = trim( $content );
		if ( strlen( $text ) < 15 ) {
			return $out;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Exact-text lookup in recent comments.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT comment_post_ID, comment_author_email, comment_author_IP FROM {$wpdb->comments} WHERE comment_content = %s AND comment_date_gmt > %s LIMIT 50", $text, gmdate( 'Y-m-d H:i:s', time() - 60 * DAY_IN_SECONDS ) ) );
		$posts = array();
		foreach ( (array) $rows as $r ) {
			$posts[ $r->comment_post_ID ] = 1;
			if ( ( '' !== $email && strtolower( $r->comment_author_email ) === $email ) || ( '' !== $ip && $r->comment_author_IP === $ip ) ) {
				++$out['same_person'];
			} else {
				++$out['others'];
			}
		}
		$out['posts'] = count( $posts );
		return $out;
	}

	/**
	 * Comments from an IP: in the last N minutes, and emails used today.
	 *
	 * @param string $ip      IP.
	 * @param int    $minutes Window.
	 * @return array recent, emails.
	 */
	private static function ip_activity( $ip, $minutes ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Recent comments from one IP.
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT comment_author_email, comment_date_gmt FROM {$wpdb->comments} WHERE comment_author_IP = %s AND comment_date_gmt > %s LIMIT 500", $ip, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
		$recent = 0;
		$emails = array();
		$since  = time() - max( 1, $minutes ) * MINUTE_IN_SECONDS;
		foreach ( (array) $rows as $r ) {
			if ( strtotime( $r->comment_date_gmt . ' UTC' ) > $since ) {
				++$recent;
			}
			if ( '' !== $r->comment_author_email ) {
				$emails[ strtolower( $r->comment_author_email ) ] = 1;
			}
		}
		return array(
			'recent' => $recent,
			'emails' => array_keys( $emails ),
		);
	}

	/**
	 * Can checks rely on this IP address? Private and local addresses (your own server, a proxy or a
	 * load balancer) are shared by many visitors, so speed limits use the email there instead.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public static function ip_checks( $ip ) {
		$ok = '' !== $ip && false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		/**
		 * Use IP-based checks (speed limits, bursts, many emails, restrictions) for this address.
		 *
		 * @param bool   $ok Use them.
		 * @param string $ip IP address.
		 */
		return (bool) apply_filters( 'mtdp_guard_ip_checks', $ok, $ip );
	}

	/**
	 * Count an attempt and return the attempt times of the last hour.
	 *
	 * @param string $key IP or user key.
	 * @return int[]
	 */
	private static function bump_rate( $key ) {
		$name  = 'mtdp_rate_' . md5( $key );
		$times = get_transient( $name );
		$times = is_array( $times ) ? $times : array();
		$now   = time();
		$times = array_values(
			array_filter(
				$times,
				static function ( $t ) use ( $now ) {
					return $t > $now - HOUR_IN_SECONDS;
				}
			)
		);
		$times[] = $now;
		$times   = array_slice( $times, -200 );
		set_transient( $name, $times, HOUR_IN_SECONDS );
		return $times;
	}

	/**
	 * Remember a refused attempt (no comment was saved).
	 *
	 * @param array $c   Comment data.
	 * @param array $res Analysis.
	 */
	private static function record_refusal( $c, $res ) {
		if ( ! class_exists( 'MTDP_Comment_Log' ) ) {
			return;
		}
		$labels = array();
		foreach ( $res['reasons'] as $r ) {
			if ( in_array( $r['action'], array( 'reject', 'spam', 'hold' ), true ) ) {
				$labels[] = $r['label'];
			}
		}
		MTDP_Comment_Log::add(
			0,
			'rejected',
			array(
				'reasons' => $labels,
				'codes'   => array_values( array_unique( wp_list_pluck( $res['reasons'], 'code' ) ) ),
				'author'  => isset( $c['comment_author'] ) ? wp_html_excerpt( $c['comment_author'], 60 ) : '',
				'email'   => isset( $c['comment_author_email'] ) ? $c['comment_author_email'] : '',
				'ip'      => isset( $c['comment_author_IP'] ) ? $c['comment_author_IP'] : '',
				'post'    => isset( $c['comment_post_ID'] ) ? (int) $c['comment_post_ID'] : 0,
				'excerpt' => isset( $c['comment_content'] ) ? wp_html_excerpt( $c['comment_content'], 140, '…' ) : '',
			),
			0
		);
	}

	/* ---------------------------------------------------------------------
	 * Rules for people and temporary restrictions.
	 * ------------------------------------------------------------------ */

	/**
	 * Rule types.
	 *
	 * @return array
	 */
	public static function rule_types() {
		return array(
			'user'   => __( 'User', 'matam-discussion-pro' ),
			'email'  => __( 'Email', 'matam-discussion-pro' ),
			'ip'     => __( 'IP address', 'matam-discussion-pro' ),
			'domain' => __( 'Domain', 'matam-discussion-pro' ),
		);
	}

	/**
	 * Saved rules.
	 *
	 * @return array List of [id, type, value, action, note, created].
	 */
	public static function rules() {
		$r = get_option( self::RULES, array() );
		return is_array( $r ) ? $r : array();
	}

	/**
	 * Add a rule.
	 *
	 * @param string $type   user, email, ip, domain.
	 * @param string $value  Value.
	 * @param string $action approve, hold, block.
	 * @param string $note   Note.
	 * @return bool
	 */
	public static function add_rule( $type, $value, $action, $note = '' ) {
		$value = trim( strtolower( (string) $value ) );
		if ( ! isset( self::rule_types()[ $type ] ) || ! in_array( $action, array( 'approve', 'hold', 'block' ), true ) || '' === $value ) {
			return false;
		}
		$rules = self::rules();
		foreach ( $rules as $i => $r ) {
			if ( $r['type'] === $type && $r['value'] === $value ) {
				unset( $rules[ $i ] );
			}
		}
		$rules[] = array(
			'id'      => substr( md5( $type . $value . microtime() ), 0, 10 ),
			'type'    => $type,
			'value'   => $value,
			'action'  => $action,
			'note'    => sanitize_text_field( $note ),
			'created' => time(),
			'by'      => get_current_user_id(),
		);
		update_option( self::RULES, array_values( $rules ), false );
		return true;
	}

	/**
	 * Find the rule that applies.
	 *
	 * @param int    $user_id User.
	 * @param string $email   Email.
	 * @param string $ip      IP.
	 * @param string $url     Website.
	 * @return array|null
	 */
	public static function match_rule( $user_id, $email, $ip, $url ) {
		$email  = strtolower( (string) $email );
		$domain = false !== strpos( $email, '@' ) ? substr( $email, strpos( $email, '@' ) + 1 ) : '';
		$host   = '' !== $url ? self::host( $url ) : '';
		$login  = '';
		if ( $user_id ) {
			$u     = get_userdata( $user_id );
			$login = $u ? strtolower( $u->user_login ) : '';
		}
		// Order: block, hold, approve (the strictest rule wins).
		$found = array();
		foreach ( self::rules() as $r ) {
			$v   = $r['value'];
			$hit = false;
			switch ( $r['type'] ) {
				case 'user':
					$hit = $user_id && ( (string) $user_id === $v || $login === $v );
					break;
				case 'email':
					$hit = '' !== $email && $email === $v;
					break;
				case 'ip':
					$hit = '' !== $ip && self::ip_matches( $ip, $v );
					break;
				case 'domain':
					$v   = ltrim( preg_replace( '#^https?://#', '', $v ), '@.' );
					$hit = ( '' !== $domain && ( $domain === $v || substr( $domain, -strlen( '.' . $v ) ) === '.' . $v ) ) || ( '' !== $host && ( $host === $v || substr( $host, -strlen( '.' . $v ) ) === '.' . $v ) );
					break;
			}
			if ( $hit ) {
				$found[ $r['action'] ] = $r;
			}
		}
		foreach ( array( 'block', 'hold', 'approve' ) as $a ) {
			if ( isset( $found[ $a ] ) ) {
				return $found[ $a ];
			}
		}
		return null;
	}

	/**
	 * Does an IP match "1.2.3.4", "1.2.3.*" or "1.2.3.0/24"?
	 *
	 * @param string $ip      IP.
	 * @param string $pattern Pattern.
	 * @return bool
	 */
	public static function ip_matches( $ip, $pattern ) {
		if ( $ip === $pattern ) {
			return true;
		}
		if ( false !== strpos( $pattern, '*' ) ) {
			$re = '/^' . str_replace( '\\*', '[0-9a-f:.]*', preg_quote( $pattern, '/' ) ) . '$/i';
			return (bool) preg_match( $re, $ip );
		}
		if ( false !== strpos( $pattern, '/' ) ) {
			list( $net, $bits ) = explode( '/', $pattern, 2 );
			$ipn                = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid addresses simply do not match.
			$netn               = @inet_pton( $net ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Invalid addresses simply do not match.
			if ( false === $ipn || false === $netn || strlen( $ipn ) !== strlen( $netn ) ) {
				return false;
			}
			$bits = (int) $bits;
			$len  = strlen( $ipn );
			for ( $i = 0; $i < $len && $bits > 0; $i++, $bits -= 8 ) {
				$mask = $bits >= 8 ? 0xff : ( 0xff << ( 8 - $bits ) ) & 0xff;
				if ( ( ord( $ipn[ $i ] ) & $mask ) !== ( ord( $netn[ $i ] ) & $mask ) ) {
					return false;
				}
			}
			return true;
		}
		return false;
	}

	/**
	 * Active temporary restrictions.
	 *
	 * @return array key => [type, value, until, reason].
	 */
	public static function cooldowns() {
		$list    = get_option( self::COOLDOWNS, array() );
		$list    = is_array( $list ) ? $list : array();
		$now     = time();
		$changed = false;
		foreach ( $list as $k => $c ) {
			if ( (int) $c['until'] <= $now ) {
				unset( $list[ $k ] );
				$changed = true;
			}
		}
		if ( $changed ) {
			update_option( self::COOLDOWNS, $list, false );
		}
		return $list;
	}

	/**
	 * Restriction for an email or IP, if any.
	 *
	 * @param string $email Email.
	 * @param string $ip    IP.
	 * @return array|null
	 */
	public static function cooldown_for( $email, $ip ) {
		$list = self::cooldowns();
		foreach ( array( 'email:' . strtolower( $email ), 'ip:' . $ip ) as $k ) {
			if ( isset( $list[ md5( $k ) ] ) && strlen( $k ) > 6 && ( 0 !== strpos( $k, 'ip:' ) || self::ip_checks( $ip ) ) ) {
				return $list[ md5( $k ) ];
			}
		}
		return null;
	}

	/**
	 * A comment went to spam: restrict the person for a while after N spam comments in a week.
	 *
	 * @param WP_Comment|null $comment Comment.
	 */
	public static function maybe_cooldown( $comment ) {
		global $wpdb;
		$s = self::settings();
		if ( ! $comment || (int) $s['cooldown_flags'] < 1 || (int) $s['cooldown_hours'] < 1 ) {
			return;
		}
		if ( $comment->user_id && user_can( (int) $comment->user_id, 'moderate_comments' ) ) {
			return;
		}
		$since = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );
		$list  = self::cooldowns();
		foreach ( array(
			'email' => strtolower( $comment->comment_author_email ),
			'ip'    => $comment->comment_author_IP,
		) as $type => $value ) {
			if ( '' === $value || ( 'ip' === $type && ! self::ip_checks( $value ) ) ) {
				continue;
			}
			$col = 'email' === $type ? 'comment_author_email' : 'comment_author_IP';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Column name is one of two fixed names.
			$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE {$col} = %s AND comment_approved = 'spam' AND comment_date_gmt > %s", $value, $since ) );
			if ( $n >= (int) $s['cooldown_flags'] ) {
				$list[ md5( $type . ':' . $value ) ] = array(
					'type'   => $type,
					'value'  => $value,
					'until'  => time() + (int) $s['cooldown_hours'] * HOUR_IN_SECONDS,
					/* translators: %d: number of spam comments. */
					'reason' => sprintf( __( '%d spam comments this week', 'matam-discussion-pro' ), $n ),
					'since'  => time(),
				);
			}
		}
		update_option( self::COOLDOWNS, $list, false );
	}

	/**
	 * Status changes made by moderators.
	 *
	 * @param string     $new     New.
	 * @param string     $old     Old.
	 * @param WP_Comment $comment Comment.
	 */
	public static function on_status( $new, $old, $comment ) {
		if ( 'spam' === $new && 'spam' !== $old ) {
			self::maybe_cooldown( $comment );
		}
	}

	/* ---------------------------------------------------------------------
	 * AI toxicity (background, capped per day).
	 * ------------------------------------------------------------------ */

	/**
	 * Check one comment with AI.
	 *
	 * @param int  $comment_id Comment.
	 * @param bool $manual     Started by a moderator (no daily cap, no automatic hold).
	 * @return array|WP_Error toxicity, harassment, reason.
	 */
	public static function ai_check( $comment_id, $manual = false ) {
		$c = get_comment( $comment_id );
		if ( ! $c || ! class_exists( 'MTDP_AI' ) || ! MTDP_AI::ready() ) {
			return new WP_Error( 'mtdp_ai', __( 'AI is not set up. Add a key in Matam Blog → Settings.', 'matam-discussion-pro' ) );
		}
		$s = self::settings();
		if ( ! $manual ) {
			$day   = gmdate( 'Y-m-d' );
			$count = get_option( 'mtdp_ai_tox_count', array() );
			$used  = is_array( $count ) && isset( $count['day'] ) && $count['day'] === $day ? (int) $count['n'] : 0;
			if ( $used >= (int) $s['ai_daily_cap'] ) {
				return new WP_Error( 'mtdp_ai_cap', __( 'Daily AI limit reached.', 'matam-discussion-pro' ) );
			}
			update_option(
				'mtdp_ai_tox_count',
				array(
					'day' => $day,
					'n'   => $used + 1,
				),
				false
			);
		}
		$res = MTDP_AI::json(
			'You review blog comments for a moderator. Rate how toxic, insulting, harassing, hateful or threatening the comment is, from 0 (friendly or neutral, including polite disagreement and criticism of ideas) to 1 (clearly abusive). Answer in the language of the reason field: English, one short sentence.',
			"Comment:\n" . wp_strip_all_tags( $c->comment_content ),
			array(
				'type'                 => 'object',
				'properties'           => array(
					'toxicity'   => array( 'type' => 'number' ),
					'harassment' => array( 'type' => 'boolean' ),
					'reason'     => array( 'type' => 'string' ),
				),
				'required'             => array( 'toxicity', 'harassment', 'reason' ),
				'additionalProperties' => false,
			),
			400
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$tox = max( 0, min( 1, (float) $res['toxicity'] ) );
		update_comment_meta( $comment_id, '_mtdp_toxicity', round( $tox, 2 ) );
		update_comment_meta( $comment_id, '_mtdp_ai_toxicity', array( round( $tox, 2 ), ! empty( $res['harassment'] ), sanitize_text_field( $res['reason'] ), time() ) );
		if ( $tox >= (int) $s['tox_threshold'] / 100 ) {
			$flags   = get_comment_meta( $comment_id, '_mtdp_flags', true );
			$flags   = is_array( $flags ) ? $flags : array();
			$flags[] = self::reason(
				'ai_toxicity',
				sprintf(
					/* translators: 1: percentage, 2: the AI's reason. */
					__( 'AI: possibly hurtful (%1$d%%) – %2$s', 'matam-discussion-pro' ),
					round( $tox * 100 ),
					sanitize_text_field( $res['reason'] )
				),
				'hold'
			);
			update_comment_meta( $comment_id, '_mtdp_flags', $flags );
			if ( ! $manual && '1' === (string) $c->comment_approved ) {
				MTDP_Comment_Log::$system_reason = __( 'AI toxicity check', 'matam-discussion-pro' );
				wp_set_comment_status( $comment_id, 'hold' );
				MTDP_Comment_Log::$system_reason = '';
			}
		}
		return array(
			'toxicity'   => $tox,
			'harassment' => ! empty( $res['harassment'] ),
			'reason'     => sanitize_text_field( $res['reason'] ),
		);
	}

	/* ---------------------------------------------------------------------
	 * REST: test tool, AI check, rules.
	 * ------------------------------------------------------------------ */

	/**
	 * Routes.
	 */
	public static function routes() {
		$perm = static function () {
			return current_user_can( 'moderate_comments' );
		};
		register_rest_route(
			'mtdp/v1',
			'/guard/test',
			array(
				'methods'             => 'POST',
				'permission_callback' => $perm,
				'callback'            => array( __CLASS__, 'rest_test' ),
			)
		);
		register_rest_route(
			'mtdp/v1',
			'/guard/ai/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function ( $r ) {
					return current_user_can( 'edit_comment', (int) $r['id'] );
				},
				'callback'            => array( __CLASS__, 'rest_ai' ),
			)
		);
		register_rest_route(
			'mtdp/v1',
			'/guard/rule',
			array(
				'methods'             => 'POST',
				'permission_callback' => $perm,
				'callback'            => array( __CLASS__, 'rest_rule' ),
			)
		);
	}

	/**
	 * Try a comment without posting it.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_test( $r ) {
		$c   = array(
			'comment_content'      => wp_kses_post( (string) $r['content'] ),
			'comment_author'       => sanitize_text_field( (string) $r['author'] ),
			'comment_author_email' => sanitize_email( (string) $r['email'] ),
			'comment_author_url'   => esc_url_raw( (string) $r['url'] ),
			'comment_author_IP'    => sanitize_text_field( (string) $r['ip'] ),
			'comment_post_ID'      => 0,
			'user_id'              => 0,
		);
		$res = self::analyse( $c, false );
		$map = array(
			'keep'    => __( 'WordPress decides as usual (no problems found)', 'matam-discussion-pro' ),
			'trusted' => __( 'Approved: trusted commenter', 'matam-discussion-pro' ),
			'approve' => __( 'Approved by a rule', 'matam-discussion-pro' ),
			'hold'    => __( 'Held for moderation', 'matam-discussion-pro' ),
			'spam'    => __( 'Sent to spam', 'matam-discussion-pro' ),
			'reject'  => __( 'Refused (not saved)', 'matam-discussion-pro' ),
		);
		return array(
			'decision' => $res['decision'],
			'label'    => isset( $map[ $res['decision'] ] ) ? $map[ $res['decision'] ] : $res['decision'],
			'spam'     => $res['spam'],
			'toxicity' => round( $res['toxicity'] * 100 ),
			'trust'    => $res['trust'],
			'reasons'  => $res['reasons'],
			'masked'   => $res['masked'],
		);
	}

	/**
	 * AI check from the dashboard.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_ai( $r ) {
		return self::ai_check( (int) $r['id'], true );
	}

	/**
	 * Add a rule from the dashboard ("Always approve this person", "Block this IP"…).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_rule( $r ) {
		$ok = self::add_rule( sanitize_key( (string) $r['type'] ), sanitize_text_field( (string) $r['value'] ), sanitize_key( (string) $r['rule_action'] ), sanitize_text_field( (string) $r['note'] ) );
		if ( ! $ok ) {
			return new WP_Error( 'mtdp_rule', __( 'That rule could not be saved.', 'matam-discussion-pro' ), array( 'status' => 400 ) );
		}
		return array( 'ok' => true );
	}

	/* ---------------------------------------------------------------------
	 * Admin screen.
	 * ------------------------------------------------------------------ */

	/**
	 * Screen.
	 */
	public static function pages() {
		Matam_Admin::add_page( 'matam-protection', __( 'Comment protection', 'matam-discussion-pro' ), __( 'Protection', 'matam-discussion-pro' ), 'moderate_comments', array( __CLASS__, 'screen' ), 52 );
	}

	/**
	 * Scripts.
	 */
	public static function assets() {
		if ( ! Matam_Admin::is_screen( array( 'matam-protection' ) ) ) {
			return;
		}
		wp_enqueue_style( 'mtdp-moderation', MTDP_URL . 'assets/css/moderation.css', array( 'matam-admin' ), mtdp_asset_version( 'assets/css/moderation.css' ) );
		wp_enqueue_script( 'mtdp-protection-admin', MTDP_URL . 'assets/js/protection.js', array( 'matam-admin' ), mtdp_asset_version( 'assets/js/protection.js' ), true );
		wp_localize_script(
			'mtdp-protection-admin',
			'mtdpGuard',
			array(
				'rest' => esc_url_raw( rest_url( 'mtdp/v1/' ) ),
				'i18n' => array(
					'error'    => __( 'Something went wrong. Please try again.', 'matam-discussion-pro' ),
					'spam'     => __( 'Spam score', 'matam-discussion-pro' ),
					'toxicity' => __( 'Hurtful language', 'matam-discussion-pro' ),
					'trust'    => __( 'Trust', 'matam-discussion-pro' ),
					'none'     => __( 'No warning signs found.', 'matam-discussion-pro' ),
					'masked'   => __( 'Shown on the site as:', 'matam-discussion-pro' ),
					'actions'  => self::action_labels(),
				),
			)
		);
	}

	/**
	 * Save settings.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'matam-discussion-pro' ), 403 );
		}
		check_admin_referer( 'mtdp_guard' );
		$in  = isset( $_POST['mtdp_guard'] ) && is_array( $_POST['mtdp_guard'] ) ? wp_unslash( $_POST['mtdp_guard'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each key is sanitized below.
		$d   = self::defaults();
		$out = array();
		foreach ( array( 'honeypot', 'js_check', 'scoring', 'charset_check', 'duplicates', 'first_time', 'toxicity', 'ai_toxicity' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$ints = array(
			'min_time'       => array( 0, 120 ),
			'rate_minute'    => array( 0, 100 ),
			'rate_hour'      => array( 0, 1000 ),
			'burst_count'    => array( 0, 100 ),
			'burst_minutes'  => array( 1, 1440 ),
			'ip_emails'      => array( 0, 100 ),
			'hold_score'     => array( 1, 100 ),
			'spam_score'     => array( 1, 101 ),
			'max_links'      => array( 0, 50 ),
			'trust_approve'  => array( 0, 100 ),
			'trust_hold'     => array( 0, 100 ),
			'cooldown_flags' => array( 0, 100 ),
			'cooldown_hours' => array( 0, 720 ),
			'tox_threshold'  => array( 1, 100 ),
			'ai_daily_cap'   => array( 0, 10000 ),
		);
		foreach ( $ints as $k => $range ) {
			$v         = isset( $in[ $k ] ) && '' !== $in[ $k ] ? (int) $in[ $k ] : $d[ $k ];
			$out[ $k ] = max( $range[0], min( $range[1], $v ) );
		}
		$choices = array(
			'bot_action'      => array( 'hold', 'spam', 'reject' ),
			'nojs_action'     => array( 'note', 'hold', 'spam', 'reject' ),
			'profanity'       => array( 'off', 'mask', 'hold', 'spam' ),
			'cooldown_action' => array( 'hold', 'spam', 'reject' ),
		);
		foreach ( $choices as $k => $allowed ) {
			$v         = isset( $in[ $k ] ) ? sanitize_key( $in[ $k ] ) : '';
			$out[ $k ] = in_array( $v, $allowed, true ) ? $v : $d[ $k ];
		}
		foreach ( array( 'bad_tlds', 'shorteners', 'spam_phrases', 'profanity_words', 'hold_words', 'spam_words', 'reject_words' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : '';
		}
		$scripts        = isset( $in['scripts'] ) ? array_map( 'sanitize_key', (array) $in['scripts'] ) : array();
		$out['scripts'] = array_values( array_intersect( $scripts, array_keys( self::scripts() ) ) );
		update_option( self::OPTION, $out, false );
		wp_safe_redirect( admin_url( 'admin.php?page=matam-protection&matam_msg=saved' ) );
		exit;
	}

	/**
	 * Add or remove rules and lift restrictions.
	 */
	public static function save_rule() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'matam-discussion-pro' ), 403 );
		}
		check_admin_referer( 'mtdp_guard_rule' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		if ( 'add' === $do ) {
			$ok = self::add_rule(
				isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '',
				isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '',
				isset( $_POST['rule_action'] ) ? sanitize_key( wp_unslash( $_POST['rule_action'] ) ) : '',
				isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : ''
			);
			$msg = $ok ? 'saved' : 'error';
		} elseif ( 'remove' === $do ) {
			$id    = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
			$rules = array_values(
				array_filter(
					self::rules(),
					static function ( $r ) use ( $id ) {
						return $r['id'] !== $id;
					}
				)
			);
			update_option( self::RULES, $rules, false );
			$msg = 'deleted';
		} elseif ( 'lift' === $do ) {
			$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
			$list = self::cooldowns();
			unset( $list[ $key ] );
			update_option( self::COOLDOWNS, $list, false );
			$msg = 'done';
		} else {
			$msg = 'error';
		}
		wp_safe_redirect( admin_url( 'admin.php?page=matam-protection&tab=rules&matam_msg=' . $msg ) );
		exit;
	}

	/**
	 * The Protection screen.
	 */
	public static function screen() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			return;
		}
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab choice.
		$tabs = array(
			'settings' => __( 'Settings', 'matam-discussion-pro' ),
			'rules'    => __( 'People rules', 'matam-discussion-pro' ),
			'activity' => __( 'Suspicious activity', 'matam-discussion-pro' ),
			'test'     => __( 'Test a comment', 'matam-discussion-pro' ),
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'settings';
		}
		$stats = self::stats();
		?>
		<div class="wrap matam-wrap moderation-wrap">
			<?php Matam_Admin::header( __( 'Comment protection', 'matam-discussion-pro' ), __( 'Stop spam, bots and abuse before they reach your articles. Every decision is explained on the comment.', 'matam-discussion-pro' ), '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=matam-comments' ) ) . '">' . esc_html__( 'Comments dashboard', 'matam-discussion-pro' ) . '</a>' ); ?>
			<div class="matam-grid matam-grid--4 protection-stats">
				<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Refused (7 days)', 'matam-discussion-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $stats['refused'] ) ); ?></div><div class="matam-stat__note"><?php esc_html_e( 'Bots and blocked senders, never saved', 'matam-discussion-pro' ); ?></div></div>
				<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Spam caught (7 days)', 'matam-discussion-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $stats['spam'] ) ); ?></div></div>
				<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Held for review (7 days)', 'matam-discussion-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( number_format_i18n( $stats['held'] ) ); ?></div></div>
				<div class="matam-stat"><div class="matam-stat__label"><?php esc_html_e( 'Restricted now', 'matam-discussion-pro' ); ?></div><div class="matam-stat__value"><?php echo esc_html( number_format_i18n( count( self::cooldowns() ) ) ); ?></div><div class="matam-stat__note"><?php echo esc_html( sprintf( /* translators: %d: number of rules. */ _n( '%d people rule', '%d people rules', count( self::rules() ), 'matam-discussion-pro' ), count( self::rules() ) ) ); ?></div></div>
			</div>
			<nav class="matam-tabs">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=matam-protection&tab=' . $k ) ); ?>" class="<?php echo $k === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			switch ( $tab ) {
				case 'rules':
					self::screen_rules();
					break;
				case 'activity':
					self::screen_activity();
					break;
				case 'test':
					self::screen_test();
					break;
				default:
					self::screen_settings();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Counts for the top of the screen.
	 *
	 * @return array refused, spam, held.
	 */
	private static function stats() {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );
		$log   = MTDP_Install::table( 'log' );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Counts for the screen; log is our own table.
		$refused = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$log} WHERE action = 'rejected' AND created > %s", $since ) );
		$spam    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam' AND comment_date_gmt > %s", $since ) );
		$held    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$log} WHERE action = 'submitted' AND created > %s AND details LIKE %s", $since, '%"status":"0"%' ) );
		// phpcs:enable
		return compact( 'refused', 'spam', 'held' );
	}

	/**
	 * Select of actions.
	 *
	 * @param string   $name    Field name.
	 * @param string   $value   Current.
	 * @param string[] $allowed Keys.
	 * @param string   $label   Accessible label.
	 */
	private static function action_select( $name, $value, $allowed, $label ) {
		$labels = self::action_labels();
		$labels['off'] = __( 'Allow', 'matam-discussion-pro' );
		echo '<select name="mtdp_guard[' . esc_attr( $name ) . ']" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $allowed as $a ) {
			echo '<option value="' . esc_attr( $a ) . '"' . selected( $value, $a, false ) . '>' . esc_html( $labels[ $a ] ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Settings tab.
	 */
	private static function screen_settings() {
		$s        = self::settings();
		$can_save = current_user_can( 'manage_options' );
		$ai_ready = class_exists( 'MTDP_AI' ) && MTDP_AI::ready();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="protection-form">
			<?php wp_nonce_field( 'mtdp_guard' ); ?>
			<input type="hidden" name="action" value="mtdp_guard" />
			<div class="matam-card">
				<h2><?php esc_html_e( 'Bots', 'matam-discussion-pro' ); ?></h2>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Hidden trap field', 'matam-discussion-pro' ); ?></span>
					<div><label><input type="checkbox" name="mtdp_guard[honeypot]" value="1" <?php checked( $s['honeypot'] ); ?> /> <?php esc_html_e( 'Add a field people can\'t see. Bots fill it in.', 'matam-discussion-pro' ); ?></label></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="mtdp-min-time"><?php esc_html_e( 'Minimum time to write', 'matam-discussion-pro' ); ?></label>
					<div><input id="mtdp-min-time" type="number" min="0" max="120" class="small-text" name="mtdp_guard[min_time]" value="<?php echo esc_attr( $s['min_time'] ); ?>" /> <?php esc_html_e( 'seconds between opening the page and sending (0 = off)', 'matam-discussion-pro' ); ?></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'If it looks like a bot', 'matam-discussion-pro' ); ?></span>
					<div><?php self::action_select( 'bot_action', $s['bot_action'], array( 'reject', 'spam', 'hold' ), __( 'If it looks like a bot', 'matam-discussion-pro' ) ); ?><p class="matam-help"><?php esc_html_e( 'Applies to the trap field, the time check and comments sent without loading your comment form.', 'matam-discussion-pro' ); ?></p></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Browser check', 'matam-discussion-pro' ); ?></span>
					<div><label><input type="checkbox" name="mtdp_guard[js_check]" value="1" <?php checked( $s['js_check'] ); ?> /> <?php esc_html_e( 'A tiny script confirms a real browser sent the comment', 'matam-discussion-pro' ); ?></label>
					<p><?php esc_html_e( 'When the check is missing:', 'matam-discussion-pro' ); ?> <?php self::action_select( 'nojs_action', $s['nojs_action'], array( 'note', 'hold', 'spam', 'reject' ), __( 'When the browser check is missing', 'matam-discussion-pro' ) ); ?></p>
					<p class="matam-help"><?php esc_html_e( 'A few real people turn JavaScript off, so "Hold for moderation" is the safe choice.', 'matam-discussion-pro' ); ?></p></div>
				</div>
			</div>

			<div class="matam-card">
				<h2><?php esc_html_e( 'Speed limits and suspicious activity', 'matam-discussion-pro' ); ?></h2>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Most comments per person', 'matam-discussion-pro' ); ?></span>
					<div><input type="number" min="0" class="small-text" name="mtdp_guard[rate_minute]" value="<?php echo esc_attr( $s['rate_minute'] ); ?>" aria-label="<?php esc_attr_e( 'Per minute', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'per minute', 'matam-discussion-pro' ); ?> &nbsp; <input type="number" min="0" class="small-text" name="mtdp_guard[rate_hour]" value="<?php echo esc_attr( $s['rate_hour'] ); ?>" aria-label="<?php esc_attr_e( 'Per hour', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'per hour', 'matam-discussion-pro' ); ?>
					<p class="matam-help"><?php esc_html_e( 'Counted per logged-in user, or per IP address for visitors. Extra comments are refused with a friendly "please wait" message. 0 = no limit.', 'matam-discussion-pro' ); ?></p></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Bursts from one IP address', 'matam-discussion-pro' ); ?></span>
					<div><?php esc_html_e( 'Hold when there are', 'matam-discussion-pro' ); ?> <input type="number" min="0" class="small-text" name="mtdp_guard[burst_count]" value="<?php echo esc_attr( $s['burst_count'] ); ?>" aria-label="<?php esc_attr_e( 'Comments', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'comments within', 'matam-discussion-pro' ); ?> <input type="number" min="1" class="small-text" name="mtdp_guard[burst_minutes]" value="<?php echo esc_attr( $s['burst_minutes'] ); ?>" aria-label="<?php esc_attr_e( 'Minutes', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'minutes', 'matam-discussion-pro' ); ?></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Many emails, one IP address', 'matam-discussion-pro' ); ?></span>
					<div><?php esc_html_e( 'Hold when one IP address used', 'matam-discussion-pro' ); ?> <input type="number" min="0" class="small-text" name="mtdp_guard[ip_emails]" value="<?php echo esc_attr( $s['ip_emails'] ); ?>" aria-label="<?php esc_attr_e( 'Email addresses', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'or more email addresses today (0 = off)', 'matam-discussion-pro' ); ?></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Temporary restriction', 'matam-discussion-pro' ); ?></span>
					<div><?php esc_html_e( 'After', 'matam-discussion-pro' ); ?> <input type="number" min="0" class="small-text" name="mtdp_guard[cooldown_flags]" value="<?php echo esc_attr( $s['cooldown_flags'] ); ?>" aria-label="<?php esc_attr_e( 'Spam comments', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'spam comments in a week, restrict the email and IP address for', 'matam-discussion-pro' ); ?> <input type="number" min="0" class="small-text" name="mtdp_guard[cooldown_hours]" value="<?php echo esc_attr( $s['cooldown_hours'] ); ?>" aria-label="<?php esc_attr_e( 'Hours', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'hours:', 'matam-discussion-pro' ); ?> <?php self::action_select( 'cooldown_action', $s['cooldown_action'], array( 'reject', 'spam', 'hold' ), __( 'During the restriction', 'matam-discussion-pro' ) ); ?></div>
				</div>
			</div>

			<div class="matam-card">
				<h2><?php esc_html_e( 'Spam score', 'matam-discussion-pro' ); ?></h2>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Score each comment', 'matam-discussion-pro' ); ?></span>
					<div><label><input type="checkbox" name="mtdp_guard[scoring]" value="1" <?php checked( $s['scoring'] ); ?> /> <?php esc_html_e( 'Add up warning signs: links, suspicious and hidden links, a web address in the name, capital letters, repeated characters, known spam phrases, copied text', 'matam-discussion-pro' ); ?></label></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'What to do', 'matam-discussion-pro' ); ?></span>
					<div><?php esc_html_e( 'Hold from', 'matam-discussion-pro' ); ?> <input type="number" min="1" max="100" class="small-text" name="mtdp_guard[hold_score]" value="<?php echo esc_attr( $s['hold_score'] ); ?>" aria-label="<?php esc_attr_e( 'Hold from score', 'matam-discussion-pro' ); ?>" /> &nbsp; <?php esc_html_e( 'spam from', 'matam-discussion-pro' ); ?> <input type="number" min="1" max="101" class="small-text" name="mtdp_guard[spam_score]" value="<?php echo esc_attr( $s['spam_score'] ); ?>" aria-label="<?php esc_attr_e( 'Spam from score', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'points out of 100', 'matam-discussion-pro' ); ?></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="mtdp-links"><?php esc_html_e( 'Links allowed in a comment', 'matam-discussion-pro' ); ?></label>
					<div><input id="mtdp-links" type="number" min="0" class="small-text" name="mtdp_guard[max_links]" value="<?php echo esc_attr( $s['max_links'] ); ?>" /> <span class="matam-help"><?php esc_html_e( 'More than this adds 25 points.', 'matam-discussion-pro' ); ?></span></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Copied comments', 'matam-discussion-pro' ); ?></span>
					<div><label><input type="checkbox" name="mtdp_guard[duplicates]" value="1" <?php checked( $s['duplicates'] ); ?> /> <?php esc_html_e( 'Look for the same text already posted on any article in the last 60 days', 'matam-discussion-pro' ); ?></label></div>
				</div>
				<div class="matam-grid matam-grid--2">
					<div class="matam-field matam-field--stack"><label class="matam-label" for="mtdp-tlds"><?php esc_html_e( 'Suspicious domain endings', 'matam-discussion-pro' ); ?></label><textarea id="mtdp-tlds" rows="5" name="mtdp_guard[bad_tlds]"><?php echo esc_textarea( $s['bad_tlds'] ); ?></textarea><p class="matam-help"><?php esc_html_e( 'One per line, without the dot.', 'matam-discussion-pro' ); ?></p></div>
					<div class="matam-field matam-field--stack"><label class="matam-label" for="mtdp-short"><?php esc_html_e( 'Link shorteners', 'matam-discussion-pro' ); ?></label><textarea id="mtdp-short" rows="5" name="mtdp_guard[shorteners]"><?php echo esc_textarea( $s['shorteners'] ); ?></textarea></div>
				</div>
				<div class="matam-field matam-field--stack"><label class="matam-label" for="mtdp-phrases"><?php esc_html_e( 'Known spam phrases', 'matam-discussion-pro' ); ?></label><textarea id="mtdp-phrases" rows="5" name="mtdp_guard[spam_phrases]"><?php echo esc_textarea( $s['spam_phrases'] ); ?></textarea><p class="matam-help"><?php esc_html_e( 'One per line. Each phrase found adds 15 points.', 'matam-discussion-pro' ); ?></p></div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Unexpected alphabet', 'matam-discussion-pro' ); ?></span>
					<div><label><input type="checkbox" name="mtdp_guard[charset_check]" value="1" <?php checked( $s['charset_check'] ); ?> /> <?php esc_html_e( 'Add 40 points when most of a comment is written in an alphabet your readers don\'t use', 'matam-discussion-pro' ); ?></label>
						<div class="matam-checks protection-scripts">
							<?php foreach ( self::scripts() as $k => $sc ) : ?>
								<label><input type="checkbox" name="mtdp_guard[scripts][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $s['scripts'], true ) ); ?> /> <?php echo esc_html( $sc[0] ); ?></label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
				<p class="matam-help"><?php echo class_exists( 'Akismet' ) ? esc_html__( 'Akismet is active: when it says a comment is spam, it stays spam.', 'matam-discussion-pro' ) : esc_html__( 'Tip: if you use Akismet, its verdict is respected too.', 'matam-discussion-pro' ); ?></p>
			</div>

			<div class="matam-card">
				<h2><?php esc_html_e( 'Words', 'matam-discussion-pro' ); ?></h2>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Bad language', 'matam-discussion-pro' ); ?></span>
					<div><?php self::action_select( 'profanity', $s['profanity'], array( 'mask', 'hold', 'spam', 'off' ), __( 'Bad language', 'matam-discussion-pro' ) ); ?></div>
				</div>
				<div class="matam-field matam-field--stack"><label class="matam-label" for="mtdp-prof"><?php esc_html_e( 'Bad language list', 'matam-discussion-pro' ); ?></label><textarea id="mtdp-prof" rows="5" name="mtdp_guard[profanity_words]"><?php echo esc_textarea( $s['profanity_words'] ); ?></textarea><p class="matam-help"><?php esc_html_e( 'One word or phrase per line. Whole words only; add * for endings (for example "scam*").', 'matam-discussion-pro' ); ?></p></div>
				<div class="matam-grid">
					<div class="matam-field matam-field--stack"><label class="matam-label" for="mtdp-hold"><?php esc_html_e( 'Hold comments with', 'matam-discussion-pro' ); ?></label><textarea id="mtdp-hold" rows="5" name="mtdp_guard[hold_words]"><?php echo esc_textarea( $s['hold_words'] ); ?></textarea></div>
					<div class="matam-field matam-field--stack"><label class="matam-label" for="mtdp-spamw"><?php esc_html_e( 'Send to spam with', 'matam-discussion-pro' ); ?></label><textarea id="mtdp-spamw" rows="5" name="mtdp_guard[spam_words]"><?php echo esc_textarea( $s['spam_words'] ); ?></textarea></div>
					<div class="matam-field matam-field--stack"><label class="matam-label" for="mtdp-rej"><?php esc_html_e( 'Refuse comments with', 'matam-discussion-pro' ); ?></label><textarea id="mtdp-rej" rows="5" name="mtdp_guard[reject_words]"><?php echo esc_textarea( $s['reject_words'] ); ?></textarea></div>
				</div>
				<p class="matam-help"><?php esc_html_e( 'These lists check the comment, the name, the email and the website.', 'matam-discussion-pro' ); ?></p>
			</div>

			<div class="matam-card">
				<h2><?php esc_html_e( 'Hurtful comments', 'matam-discussion-pro' ); ?></h2>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'Word check', 'matam-discussion-pro' ); ?></span>
					<div><label><input type="checkbox" name="mtdp_guard[toxicity]" value="1" <?php checked( $s['toxicity'] ); ?> /> <?php esc_html_e( 'Hold comments with insults, threats or harassment', 'matam-discussion-pro' ); ?></label></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="mtdp-tox"><?php esc_html_e( 'Hold from', 'matam-discussion-pro' ); ?></label>
					<div><input id="mtdp-tox" type="number" min="1" max="100" class="small-text" name="mtdp_guard[tox_threshold]" value="<?php echo esc_attr( $s['tox_threshold'] ); ?>" /> % <span class="matam-help"><?php esc_html_e( 'Lower = stricter.', 'matam-discussion-pro' ); ?></span></div>
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'AI check', 'matam-discussion-pro' ); ?></span>
					<div><label><input type="checkbox" name="mtdp_guard[ai_toxicity]" value="1" <?php checked( $s['ai_toxicity'] ); ?> <?php disabled( ! $ai_ready && ! $s['ai_toxicity'] ); ?> /> <?php esc_html_e( 'Also ask AI about each new comment, a few seconds after it arrives. Hurtful comments that were approved go back to pending.', 'matam-discussion-pro' ); ?></label>
					<p><?php esc_html_e( 'At most', 'matam-discussion-pro' ); ?> <input type="number" min="0" class="small-text" name="mtdp_guard[ai_daily_cap]" value="<?php echo esc_attr( $s['ai_daily_cap'] ); ?>" aria-label="<?php esc_attr_e( 'AI checks per day', 'matam-discussion-pro' ); ?>" /> <?php esc_html_e( 'AI checks a day.', 'matam-discussion-pro' ); ?></p>
					<?php if ( ! $ai_ready ) : ?>
						<p class="matam-help"><?php esc_html_e( 'To use AI, add your own AI key in Matam Blog → Settings. Without it, the word check is used.', 'matam-discussion-pro' ); ?></p>
					<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="matam-card">
				<h2><?php esc_html_e( 'New and trusted commenters', 'matam-discussion-pro' ); ?></h2>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'First comment', 'matam-discussion-pro' ); ?></span>
					<div><label><input type="checkbox" name="mtdp_guard[first_time]" value="1" <?php checked( $s['first_time'] ); ?> /> <?php esc_html_e( 'Hold the first comment of every new person until you approve it', 'matam-discussion-pro' ); ?></label></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="mtdp-ta"><?php esc_html_e( 'Approve automatically from trust', 'matam-discussion-pro' ); ?></label>
					<div><input id="mtdp-ta" type="number" min="0" max="100" class="small-text" name="mtdp_guard[trust_approve]" value="<?php echo esc_attr( $s['trust_approve'] ); ?>" /> <span class="matam-help"><?php esc_html_e( '0 = off. Approves comments with no warning signs from people at or above this trust score, even when WordPress would hold them.', 'matam-discussion-pro' ); ?></span></div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="mtdp-th"><?php esc_html_e( 'Hold below trust', 'matam-discussion-pro' ); ?></label>
					<div><input id="mtdp-th" type="number" min="0" max="100" class="small-text" name="mtdp_guard[trust_hold]" value="<?php echo esc_attr( $s['trust_hold'] ); ?>" /> <span class="matam-help"><?php esc_html_e( 'New people start around 30; spam history lowers it.', 'matam-discussion-pro' ); ?></span></div>
				</div>
			</div>
			<?php if ( $can_save ) : ?>
				<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save protection settings', 'matam-discussion-pro' ); ?></button></p>
			<?php else : ?>
				<p class="matam-help"><?php esc_html_e( 'Only administrators can change these settings.', 'matam-discussion-pro' ); ?></p>
			<?php endif; ?>
		</form>
		<?php
	}

	/**
	 * Rules tab.
	 */
	private static function screen_rules() {
		$rules  = self::rules();
		$cools  = self::cooldowns();
		$types  = self::rule_types();
		$labels = array(
			'approve' => __( 'Always approve', 'matam-discussion-pro' ),
			'hold'    => __( 'Always hold', 'matam-discussion-pro' ),
			'block'   => __( 'Block', 'matam-discussion-pro' ),
		);
		?>
		<div class="matam-card">
			<h2><?php esc_html_e( 'Add a rule for a person', 'matam-discussion-pro' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="matam-row protection-ruleform">
				<?php wp_nonce_field( 'mtdp_guard_rule' ); ?>
				<input type="hidden" name="action" value="mtdp_guard_rule" />
				<input type="hidden" name="do" value="add" />
				<select name="rule_action" aria-label="<?php esc_attr_e( 'Action', 'matam-discussion-pro' ); ?>">
					<?php foreach ( $labels as $k => $l ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="type" aria-label="<?php esc_attr_e( 'Type', 'matam-discussion-pro' ); ?>">
					<?php foreach ( $types as $k => $l ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" name="value" required placeholder="<?php esc_attr_e( 'name@example.com, 203.0.113.* or example.com', 'matam-discussion-pro' ); ?>" class="regular-text" aria-label="<?php esc_attr_e( 'Value', 'matam-discussion-pro' ); ?>" />
				<input type="text" name="note" placeholder="<?php esc_attr_e( 'Note (optional)', 'matam-discussion-pro' ); ?>" aria-label="<?php esc_attr_e( 'Note', 'matam-discussion-pro' ); ?>" />
				<button class="button button-primary"><?php esc_html_e( 'Add rule', 'matam-discussion-pro' ); ?></button>
			</form>
			<p class="matam-help"><?php esc_html_e( 'User: a username or user ID. IP address: exact, with * (203.0.113.*) or a range (203.0.113.0/24). Domain: the end of an email address or website (example.com). When rules clash, Block wins, then Always hold.', 'matam-discussion-pro' ); ?></p>
		</div>
		<div class="matam-card matam-card--flush">
			<?php if ( ! $rules ) : ?>
				<p class="matam-empty"><?php esc_html_e( 'No rules yet. You can also add them from a comment in the dashboard.', 'matam-discussion-pro' ); ?></p>
			<?php else : ?>
				<table class="matam-table">
					<thead><tr><th><?php esc_html_e( 'Rule', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Who', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Note', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Added', 'matam-discussion-pro' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( array_reverse( $rules ) as $r ) : ?>
						<tr>
							<td data-label="<?php esc_attr_e( 'Rule', 'matam-discussion-pro' ); ?>"><span class="matam-badge <?php echo 'block' === $r['action'] ? 'matam-badge--bad' : ( 'approve' === $r['action'] ? 'matam-badge--ok' : 'matam-badge--warn' ); ?>"><?php echo esc_html( $labels[ $r['action'] ] ); ?></span></td>
							<td data-label="<?php esc_attr_e( 'Who', 'matam-discussion-pro' ); ?>"><span class="matam-muted"><?php echo esc_html( $types[ $r['type'] ] ); ?></span> <code><?php echo esc_html( $r['value'] ); ?></code></td>
							<td data-label="<?php esc_attr_e( 'Note', 'matam-discussion-pro' ); ?>"><?php echo esc_html( $r['note'] ); ?></td>
							<td data-label="<?php esc_attr_e( 'Added', 'matam-discussion-pro' ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $r['created'] ) ); ?></td>
							<td><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'mtdp_guard_rule' ); ?><input type="hidden" name="action" value="mtdp_guard_rule" /><input type="hidden" name="do" value="remove" /><input type="hidden" name="id" value="<?php echo esc_attr( $r['id'] ); ?>" /><button class="button-link button-link-delete"><?php esc_html_e( 'Remove', 'matam-discussion-pro' ); ?></button></form></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<div class="matam-card">
			<h2><?php esc_html_e( 'Temporary restrictions', 'matam-discussion-pro' ); ?></h2>
			<?php if ( ! $cools ) : ?>
				<p class="matam-muted"><?php esc_html_e( 'Nobody is restricted right now. People are restricted automatically after repeated spam (see Settings).', 'matam-discussion-pro' ); ?></p>
			<?php else : ?>
				<table class="matam-table">
					<thead><tr><th><?php esc_html_e( 'Who', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Why', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Until', 'matam-discussion-pro' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $cools as $k => $c ) : ?>
						<tr>
							<td><span class="matam-muted"><?php echo esc_html( 'ip' === $c['type'] ? $types['ip'] : $types['email'] ); ?></span> <code><?php echo esc_html( $c['value'] ); ?></code></td>
							<td><?php echo esc_html( $c['reason'] ); ?></td>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $c['until'] ) ); ?></td>
							<td><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'mtdp_guard_rule' ); ?><input type="hidden" name="action" value="mtdp_guard_rule" /><input type="hidden" name="do" value="lift" /><input type="hidden" name="key" value="<?php echo esc_attr( $k ); ?>" /><button class="button"><?php esc_html_e( 'Lift now', 'matam-discussion-pro' ); ?></button></form></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Suspicious activity tab: IP addresses of the last 24 hours and refused attempts.
	 */
	private static function screen_activity() {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live monitoring.
		$ips = $wpdb->get_results( $wpdb->prepare( "SELECT comment_author_IP AS ip, COUNT(*) AS n, COUNT(DISTINCT comment_author_email) AS emails, SUM(comment_approved = 'spam') AS spam, SUM(comment_approved = '0') AS pending, MAX(comment_date_gmt) AS last FROM {$wpdb->comments} WHERE comment_date_gmt > %s AND comment_author_IP <> '' AND user_id = 0 GROUP BY comment_author_IP HAVING n >= 2 OR spam > 0 ORDER BY n DESC LIMIT 50", $since ) );
		$ref = MTDP_Comment_Log::query(
			array(
				'action'   => 'rejected',
				'per_page' => 200,
			)
		);
		$by_ip = array();
		foreach ( $ref['rows'] as $r ) {
			$ip = isset( $r->details['ip'] ) ? $r->details['ip'] : '';
			if ( '' === $ip || strtotime( $r->created . ' UTC' ) < time() - DAY_IN_SECONDS ) {
				continue;
			}
			$by_ip[ $ip ] = isset( $by_ip[ $ip ] ) ? $by_ip[ $ip ] + 1 : 1;
		}
		$rows = array();
		foreach ( (array) $ips as $r ) {
			$rows[ $r->ip ] = array(
				'n'       => (int) $r->n,
				'emails'  => (int) $r->emails,
				'spam'    => (int) $r->spam,
				'pending' => (int) $r->pending,
				'refused' => isset( $by_ip[ $r->ip ] ) ? $by_ip[ $r->ip ] : 0,
			);
		}
		foreach ( $by_ip as $ip => $n ) {
			if ( ! isset( $rows[ $ip ] ) ) {
				$rows[ $ip ] = array(
					'n'       => 0,
					'emails'  => 0,
					'spam'    => 0,
					'pending' => 0,
					'refused' => $n,
				);
			}
		}
		uasort(
			$rows,
			static function ( $a, $b ) {
				return ( $b['spam'] + $b['refused'] + $b['emails'] ) <=> ( $a['spam'] + $a['refused'] + $a['emails'] );
			}
		);
		$s = self::settings();
		?>
		<div class="matam-card matam-card--flush">
			<h2 class="protection-cardtitle"><?php esc_html_e( 'IP addresses in the last 24 hours', 'matam-discussion-pro' ); ?></h2>
			<?php if ( ! $rows ) : ?>
				<p class="matam-empty"><?php esc_html_e( 'Nothing unusual in the last 24 hours.', 'matam-discussion-pro' ); ?></p>
			<?php else : ?>
				<table class="matam-table protection-ips">
					<thead><tr><th><?php esc_html_e( 'IP address', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Comments', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Emails used', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Spam', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Pending', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Refused', 'matam-discussion-pro' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php
					foreach ( $rows as $ip => $r ) :
						$warn = $r['spam'] || $r['refused'] || ( (int) $s['ip_emails'] > 0 && $r['emails'] >= (int) $s['ip_emails'] );
						$rule = self::match_rule( 0, '', $ip, '' );
						?>
						<tr class="<?php echo $warn ? 'is-warn' : ''; ?>">
							<td data-label="<?php esc_attr_e( 'IP address', 'matam-discussion-pro' ); ?>"><code><?php echo esc_html( $ip ); ?></code> <?php echo $rule ? '<span class="matam-badge matam-badge--bad">' . esc_html( $rule['action'] ) . '</span>' : ''; ?></td>
							<td data-label="<?php esc_attr_e( 'Comments', 'matam-discussion-pro' ); ?>"><a href="<?php echo esc_url( admin_url( 'admin.php?page=matam-comments&view=all&s=' . rawurlencode( $ip ) ) ); ?>"><?php echo (int) $r['n']; ?></a></td>
							<td data-label="<?php esc_attr_e( 'Emails used', 'matam-discussion-pro' ); ?>"><?php echo (int) $r['emails']; ?></td>
							<td data-label="<?php esc_attr_e( 'Spam', 'matam-discussion-pro' ); ?>"><?php echo (int) $r['spam']; ?></td>
							<td data-label="<?php esc_attr_e( 'Pending', 'matam-discussion-pro' ); ?>"><?php echo (int) $r['pending']; ?></td>
							<td data-label="<?php esc_attr_e( 'Refused', 'matam-discussion-pro' ); ?>"><?php echo (int) $r['refused']; ?></td>
							<td>
								<?php if ( ! self::ip_checks( $ip ) ) : ?>
									<span class="matam-badge" title="<?php esc_attr_e( 'A private or local address (your server or a proxy). Many visitors may share it, so it is not limited or blocked by IP.', 'matam-discussion-pro' ); ?>"><?php esc_html_e( 'Local / shared', 'matam-discussion-pro' ); ?></span>
								<?php elseif ( ! $rule ) : ?>
									<button type="button" class="button button-small" data-protection-block="<?php echo esc_attr( $ip ); ?>"><?php esc_html_e( 'Block IP', 'matam-discussion-pro' ); ?></button>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<div class="matam-card matam-card--flush">
			<h2 class="protection-cardtitle"><?php esc_html_e( 'Recently refused', 'matam-discussion-pro' ); ?></h2>
			<?php if ( ! $ref['rows'] ) : ?>
				<p class="matam-empty"><?php esc_html_e( 'Nothing refused yet.', 'matam-discussion-pro' ); ?></p>
			<?php else : ?>
				<table class="matam-table">
					<thead><tr><th><?php esc_html_e( 'When', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'From', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Article', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Why', 'matam-discussion-pro' ); ?></th><th><?php esc_html_e( 'Text', 'matam-discussion-pro' ); ?></th></tr></thead>
					<tbody>
					<?php
					foreach ( array_slice( $ref['rows'], 0, 50 ) as $r ) :
						$d = $r->details;
						?>
						<tr>
							<td data-label="<?php esc_attr_e( 'When', 'matam-discussion-pro' ); ?>"><?php echo esc_html( MTDP_Comment_Log::when( $r->created ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'From', 'matam-discussion-pro' ); ?>"><?php echo esc_html( isset( $d['author'] ) ? $d['author'] : '' ); ?><br /><span class="matam-muted"><?php echo esc_html( ( isset( $d['email'] ) ? $d['email'] : '' ) . ' · ' . ( isset( $d['ip'] ) ? $d['ip'] : '' ) ); ?></span></td>
							<td data-label="<?php esc_attr_e( 'Article', 'matam-discussion-pro' ); ?>"><?php echo ! empty( $d['post'] ) ? esc_html( get_the_title( (int) $d['post'] ) ) : ''; ?></td>
							<td data-label="<?php esc_attr_e( 'Why', 'matam-discussion-pro' ); ?>"><?php echo esc_html( isset( $d['reasons'] ) ? implode( ', ', (array) $d['reasons'] ) : '' ); ?></td>
							<td data-label="<?php esc_attr_e( 'Text', 'matam-discussion-pro' ); ?>" class="matam-muted"><?php echo esc_html( isset( $d['excerpt'] ) ? $d['excerpt'] : '' ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Test tab.
	 */
	private static function screen_test() {
		?>
		<div class="matam-card">
			<h2><?php esc_html_e( 'Test a comment', 'matam-discussion-pro' ); ?></h2>
			<p class="matam-help"><?php esc_html_e( 'See what protection would do with a comment, without posting it. Bot checks and speed limits are skipped here.', 'matam-discussion-pro' ); ?></p>
			<form id="protection-test" class="protection-test">
				<div class="matam-grid">
					<label><?php esc_html_e( 'Name', 'matam-discussion-pro' ); ?><input type="text" name="author" class="widefat" /></label>
					<label><?php esc_html_e( 'Email', 'matam-discussion-pro' ); ?><input type="email" name="email" class="widefat" /></label>
					<label><?php esc_html_e( 'Website', 'matam-discussion-pro' ); ?><input type="text" name="url" class="widefat" /></label>
				</div>
				<label><?php esc_html_e( 'Comment', 'matam-discussion-pro' ); ?><textarea name="content" rows="5" class="widefat" required></textarea></label>
				<label><?php esc_html_e( 'IP address (optional)', 'matam-discussion-pro' ); ?> <input type="text" name="ip" /></label>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Check', 'matam-discussion-pro' ); ?></button></p>
			</form>
			<div id="protection-test-result" class="protection-result" aria-live="polite"></div>
		</div>
		<?php
	}
}
