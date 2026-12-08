<?php
/**
 * Notifications: emails about replies, mentions, new comments, moderation and reports, plus daily and
 * weekly digests, with editable templates, per-person preferences and one-click unsubscribe.
 *
 * Emails for single events go through the {prefix}lkdp_queue table (kind "email") and are sent a moment
 * later by WP-Cron in small batches, so posting a comment never waits for mail. Digest items are queued
 * as "digest_daily" / "digest_weekly" and sent at the hour the owner picks.
 *
 * Other modules can send an email in the same design with LKDP_Notify::mail( $to, $subject, $html ).
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Notifications.
 */
class LKDP_Notify {

	const OPTION     = 'lkdp_notify';
	const PREFS      = 'lkdp_notify_prefs';
	const USER_META  = '_lkdp_notify';
	const LOG        = 'lkdp_notify_log';
	const STATE      = 'lkdp_notify_state';
	const QUEUE_HOOK = 'lkdp_notify_queue';
	const QUERY_VAR  = 'lkdp_notify';

	/**
	 * Plain-text version of the email being sent (for multipart mail).
	 *
	 * @var string
	 */
	private static $alt_body = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_lkdp_notify_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_lkdp_notify_queue_now', array( __CLASS__, 'queue_now' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );

		// Events.
		add_action( 'comment_post', array( __CLASS__, 'on_comment_post' ), 30, 3 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_transition' ), 30, 3 );
		add_action( 'lkdp_mention', array( __CLASS__, 'on_mention' ), 10, 2 );
		add_action( 'lkdp_comment_reported', array( __CLASS__, 'check_reports' ) );
		add_action( 'lkdp_reported', array( __CLASS__, 'check_reports' ) );

		// Sending.
		add_action( self::QUEUE_HOOK, array( __CLASS__, 'process_queue' ) );
		add_action( 'lekhana_tick', array( __CLASS__, 'process_queue' ) );
		add_action( 'lkdp_hourly', array( __CLASS__, 'hourly' ) );
		add_action( 'lkdp_daily', array( __CLASS__, 'cleanup' ) );
		add_action( 'phpmailer_init', array( __CLASS__, 'phpmailer' ) );
		// Follow emails: sent from here (instant or in digests, per reader's choice) instead of the subscriptions module.
		add_filter( 'lkdp_subscriptions_send_instant', '__return_false' );

		// WordPress's own comment emails are replaced by ours when ours are on.
		add_filter( 'notify_post_author', array( __CLASS__, 'core_post_author' ), 20, 2 );
		add_filter( 'notify_moderator', array( __CLASS__, 'core_moderator' ), 20, 2 );

		// Preferences and unsubscribe pages, profile screen, comment form link.
		add_action( 'template_redirect', array( __CLASS__, 'front' ), 1 );
		add_action( 'show_user_profile', array( __CLASS__, 'profile' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'profile' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'profile_save' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'profile_save' ) );
		add_action( 'comment_form_after', array( __CLASS__, 'comment_form_link' ) );
		add_shortcode( 'lkdp_notification_settings', array( __CLASS__, 'shortcode' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Settings, types and templates
	 * ------------------------------------------------------------------ */

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'from_name'       => '',
			'from_email'      => '',
			'accent'          => '#4f46e5',
			'footer'          => '',
			'logo'            => 0,
			'moderator_roles' => array( 'administrator', 'editor' ),
			'moderator_mails' => '',
			'digest_hour'     => 8,
			'digest_day'      => 1,
			'sub_default'     => 'instant',
			'team_default'    => 'weekly',
			'form_link'       => 1,
			'mod_cap'         => 10,
			'types'           => array(),
		);
	}

	/**
	 * Saved settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		$s = wp_parse_args( is_array( $s ) ? $s : array(), self::defaults() );
		foreach ( array_keys( self::types() ) as $type ) {
			$t                   = isset( $s['types'][ $type ] ) && is_array( $s['types'][ $type ] ) ? $s['types'][ $type ] : array();
			$s['types'][ $type ] = wp_parse_args(
				$t,
				array(
					'on'      => 1,
					'subject' => '',
					'body'    => '',
				)
			);
		}
		return $s;
	}

	/**
	 * Notification types: key => label, description, audience, default subject and body.
	 *
	 * @return array
	 */
	public static function types() {
		$open  = '<p>' . __( 'Hi {recipient_name},', 'lekhana-discussion-pro' ) . '</p>';
		$quote = '<blockquote>{comment_excerpt}</blockquote>';
		return array(
			'reply'             => array(
				'label'    => __( 'Reply to your comment', 'lekhana-discussion-pro' ),
				'desc'     => __( 'Sent to a commenter when someone replies to their comment.', 'lekhana-discussion-pro' ),
				'audience' => 'reader',
				'subject'  => __( '{comment_author} replied to your comment on "{post_title}"', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( '{comment_author} replied to your comment on <a href="{post_link}">{post_title}</a>.', 'lekhana-discussion-pro' ) . '</p><p class="lkdp-muted">' . __( 'You wrote:', 'lekhana-discussion-pro' ) . ' {parent_excerpt}</p>' . $quote . '<p><a class="lkdp-button" href="{reply_link}">' . __( 'Read and reply', 'lekhana-discussion-pro' ) . '</a></p>',
			),
			'mention'           => array(
				'label'    => __( 'You were mentioned', 'lekhana-discussion-pro' ),
				'desc'     => __( 'Sent when someone @mentions a person in a comment.', 'lekhana-discussion-pro' ),
				'audience' => 'reader',
				'subject'  => __( '{comment_author} mentioned you on "{post_title}"', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( '{comment_author} mentioned you in a comment on <a href="{post_link}">{post_title}</a>.', 'lekhana-discussion-pro' ) . '</p>' . $quote . '<p><a class="lkdp-button" href="{comment_link}">' . __( 'See the comment', 'lekhana-discussion-pro' ) . '</a></p>',
			),
			'subscriber'        => array(
				'label'    => __( 'New comment in a discussion you follow', 'lekhana-discussion-pro' ),
				'desc'     => __( 'Sent right away to people who follow an article or a thread and chose instant emails.', 'lekhana-discussion-pro' ),
				'audience' => 'reader',
				'subject'  => __( 'New comment on "{post_title}"', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( '{comment_author} wrote a new comment on <a href="{post_link}">{post_title}</a>.', 'lekhana-discussion-pro' ) . '</p>' . $quote . '<p><a class="lkdp-button" href="{comment_link}">' . __( 'Join the discussion', 'lekhana-discussion-pro' ) . '</a></p>',
			),
			'approved'          => array(
				'label'    => __( 'Your comment is approved', 'lekhana-discussion-pro' ),
				'desc'     => __( 'Sent to a commenter when a moderator approves their comment.', 'lekhana-discussion-pro' ),
				'audience' => 'reader',
				'subject'  => __( 'Your comment on "{post_title}" is now live', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( 'Good news: your comment on <a href="{post_link}">{post_title}</a> is approved and visible to everyone.', 'lekhana-discussion-pro' ) . '</p>' . $quote . '<p><a class="lkdp-button" href="{comment_link}">' . __( 'See your comment', 'lekhana-discussion-pro' ) . '</a></p>',
			),
			'post_author'       => array(
				'label'    => __( 'New comment on your article', 'lekhana-discussion-pro' ),
				'desc'     => __( 'Sent to the article\'s author and co-authors when a comment is published.', 'lekhana-discussion-pro' ),
				'audience' => 'team',
				'subject'  => __( 'New comment on your article "{post_title}"', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( '{comment_author} commented on your article <a href="{post_link}">{post_title}</a>.', 'lekhana-discussion-pro' ) . '</p>' . $quote . '<p><a class="lkdp-button" href="{reply_link}">' . __( 'Reply', 'lekhana-discussion-pro' ) . '</a> &nbsp; <a href="{moderation_link}">' . __( 'Open in the dashboard', 'lekhana-discussion-pro' ) . '</a></p>',
			),
			'moderation'        => array(
				'label'    => __( 'Comment waiting for moderation', 'lekhana-discussion-pro' ),
				'desc'     => __( 'Sent to moderators when a comment is held for review or flagged.', 'lekhana-discussion-pro' ),
				'audience' => 'team',
				'subject'  => __( 'Please review a comment on "{post_title}"', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( 'A comment by {comment_author} ({comment_author_email}) on <a href="{post_link}">{post_title}</a> needs your review.', 'lekhana-discussion-pro' ) . '</p>' . $quote . '<p class="lkdp-muted">{flags}</p><p><a class="lkdp-button" href="{moderation_link}">' . __( 'Review it', 'lekhana-discussion-pro' ) . '</a></p><p class="lkdp-muted">' . __( 'Waiting for review right now: {pending_count}', 'lekhana-discussion-pro' ) . '</p>',
			),
			'report'            => array(
				'label'    => __( 'Comment reported', 'lekhana-discussion-pro' ),
				'desc'     => __( 'Sent to moderators when a reader reports a comment.', 'lekhana-discussion-pro' ),
				'audience' => 'team',
				'subject'  => __( 'A comment on "{post_title}" was reported', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( 'A reader reported a comment by {comment_author} on <a href="{post_link}">{post_title}</a>.', 'lekhana-discussion-pro' ) . '</p><p><strong>' . __( 'Reason:', 'lekhana-discussion-pro' ) . '</strong> {report_reason}</p>' . $quote . '<p><a class="lkdp-button" href="{moderation_link}">' . __( 'Review it', 'lekhana-discussion-pro' ) . '</a></p>',
			),
			'digest_subscriber' => array(
				'label'    => __( 'Digest for followers', 'lekhana-discussion-pro' ),
				'desc'     => __( 'One email a day or a week with the new comments in the discussions someone follows.', 'lekhana-discussion-pro' ),
				'audience' => 'reader',
				'subject'  => __( '{count} new comments in discussions you follow', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( 'Here is what people said in the discussions you follow on {site} ({period}).', 'lekhana-discussion-pro' ) . '</p>{digest}',
			),
			'digest_team'       => array(
				'label'    => __( 'Team digest', 'lekhana-discussion-pro' ),
				'desc'     => __( 'A daily or weekly summary for your team: new comments, reviews waiting, reports and open questions.', 'lekhana-discussion-pro' ),
				'audience' => 'team',
				'subject'  => __( 'Comments on {site}: the summary for {period}', 'lekhana-discussion-pro' ),
				'body'     => $open . '<p>' . __( 'Here is how the discussions on {site} went ({period}).', 'lekhana-discussion-pro' ) . '</p>{digest}<p><a class="lkdp-button" href="{moderation_link}">' . __( 'Open the comments dashboard', 'lekhana-discussion-pro' ) . '</a></p>',
			),
		);
	}

	/**
	 * Placeholders and what they mean.
	 *
	 * @return array
	 */
	public static function placeholders() {
		return array(
			'{site}'                 => __( 'Your site name', 'lekhana-discussion-pro' ),
			'{site_url}'             => __( 'Your site address', 'lekhana-discussion-pro' ),
			'{recipient_name}'       => __( 'Name of the person getting the email', 'lekhana-discussion-pro' ),
			'{post_title}'           => __( 'Article title', 'lekhana-discussion-pro' ),
			'{post_link}'            => __( 'Article address', 'lekhana-discussion-pro' ),
			'{comment_author}'       => __( 'Name of the commenter', 'lekhana-discussion-pro' ),
			'{comment_author_email}' => __( 'Email of the commenter (team emails only)', 'lekhana-discussion-pro' ),
			'{comment_excerpt}'      => __( 'Start of the comment', 'lekhana-discussion-pro' ),
			'{comment_text}'         => __( 'The whole comment', 'lekhana-discussion-pro' ),
			'{comment_link}'         => __( 'Address of the comment', 'lekhana-discussion-pro' ),
			'{comment_date}'         => __( 'When the comment was written', 'lekhana-discussion-pro' ),
			'{reply_link}'           => __( 'Link that opens the reply form', 'lekhana-discussion-pro' ),
			'{parent_author}'        => __( 'Author of the comment that was replied to', 'lekhana-discussion-pro' ),
			'{parent_excerpt}'       => __( 'Start of the comment that was replied to', 'lekhana-discussion-pro' ),
			'{moderation_link}'      => __( 'Link to the comments dashboard', 'lekhana-discussion-pro' ),
			'{pending_count}'        => __( 'Comments waiting for review', 'lekhana-discussion-pro' ),
			'{flags}'                => __( 'Why the comment was held', 'lekhana-discussion-pro' ),
			'{report_reason}'        => __( 'Reason given in a report', 'lekhana-discussion-pro' ),
			'{count}'                => __( 'Number of comments in a digest', 'lekhana-discussion-pro' ),
			'{period}'               => __( 'Digest period ("today" or "this week")', 'lekhana-discussion-pro' ),
			'{digest}'               => __( 'The digest list (digests only)', 'lekhana-discussion-pro' ),
			'{unsubscribe_link}'     => __( 'One-click unsubscribe address', 'lekhana-discussion-pro' ),
			'{preferences_link}'     => __( 'Address of the email preferences page', 'lekhana-discussion-pro' ),
		);
	}

	/**
	 * Subject and body for a type (saved text or the default).
	 *
	 * @param string $type Type.
	 * @return array subject, body, on.
	 */
	public static function template( $type ) {
		$types = self::types();
		$s     = self::settings();
		$t     = isset( $s['types'][ $type ] ) ? $s['types'][ $type ] : array();
		$def   = isset( $types[ $type ] ) ? $types[ $type ] : array(
			'subject' => '',
			'body'    => '',
		);
		return array(
			'on'      => ! empty( $t['on'] ),
			'subject' => '' !== trim( (string) ( isset( $t['subject'] ) ? $t['subject'] : '' ) ) ? (string) apply_filters( 'lekhana_string', $t['subject'], 'lkdp_notify_' . $type . '_subject' ) : $def['subject'],
			'body'    => '' !== trim( (string) ( isset( $t['body'] ) ? $t['body'] : '' ) ) ? (string) apply_filters( 'lekhana_string', $t['body'], 'lkdp_notify_' . $type . '_body' ) : $def['body'],
		);
	}

	/**
	 * Is a type switched on?
	 *
	 * @param string $type Type.
	 * @return bool
	 */
	public static function enabled( $type ) {
		$s = self::settings();
		return ! empty( $s['types'][ $type ]['on'] );
	}

	/* ------------------------------------------------------------------ *
	 * Preferences
	 * ------------------------------------------------------------------ */

	/**
	 * Default preferences.
	 *
	 * @return array
	 */
	public static function default_prefs() {
		$s = self::settings();
		return array(
			'off'         => 0,
			'reply'       => 1,
			'mention'     => 1,
			'approved'    => 1,
			'subscriber'  => in_array( $s['sub_default'], array( 'instant', 'daily', 'weekly', 'off' ), true ) ? $s['sub_default'] : 'instant',
			'post_author' => 1,
			'moderation'  => 1,
			'report'      => 1,
			'team_digest' => in_array( $s['team_default'], array( 'daily', 'weekly', 'off' ), true ) ? $s['team_default'] : 'weekly',
		);
	}

	/**
	 * Preferences of an email address (a user's own, or a visitor's).
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function prefs( $email ) {
		$email = strtolower( trim( (string) $email ) );
		$saved = array();
		$user  = '' !== $email ? get_user_by( 'email', $email ) : false;
		if ( $user ) {
			$saved = get_user_meta( $user->ID, self::USER_META, true );
		} elseif ( '' !== $email ) {
			$all   = get_option( self::PREFS, array() );
			$key   = md5( $email );
			$saved = is_array( $all ) && isset( $all[ $key ]['prefs'] ) ? $all[ $key ]['prefs'] : array();
		}
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::default_prefs() );
	}

	/**
	 * Clean submitted preferences.
	 *
	 * @param array $in Submitted.
	 * @return array
	 */
	public static function clean_prefs( $in ) {
		$out = self::default_prefs();
		foreach ( array( 'off', 'reply', 'mention', 'approved', 'post_author', 'moderation', 'report' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$out['subscriber']  = isset( $in['subscriber'] ) && in_array( $in['subscriber'], array( 'instant', 'daily', 'weekly', 'off' ), true ) ? $in['subscriber'] : 'instant';
		$out['team_digest'] = isset( $in['team_digest'] ) && in_array( $in['team_digest'], array( 'daily', 'weekly', 'off' ), true ) ? $in['team_digest'] : 'off';
		return $out;
	}

	/**
	 * Save preferences for an email address.
	 *
	 * @param string $email Email.
	 * @param array  $prefs Clean preferences.
	 */
	public static function save_prefs( $email, $prefs ) {
		$email = strtolower( trim( (string) $email ) );
		if ( ! is_email( $email ) ) {
			return;
		}
		$prefs = wp_parse_args( (array) $prefs, self::default_prefs() );
		$user  = get_user_by( 'email', $email );
		if ( $user ) {
			update_user_meta( $user->ID, self::USER_META, $prefs );
			return;
		}
		$all = get_option( self::PREFS, array() );
		$all = is_array( $all ) ? $all : array();
		$all[ md5( $email ) ] = array(
			'email' => $email,
			'prefs' => $prefs,
			'time'  => time(),
		);
		update_option( self::PREFS, $all, false );
	}

	/**
	 * May this address get this kind of email?
	 *
	 * @param string $email Email.
	 * @param string $type  Type.
	 * @return bool
	 */
	public static function allowed( $email, $type ) {
		if ( ! is_email( $email ) || ! self::enabled( $type ) ) {
			return false;
		}
		$p = self::prefs( $email );
		if ( ! empty( $p['off'] ) ) {
			return false;
		}
		if ( 'subscriber' === $type || 'digest_subscriber' === $type ) {
			return 'off' !== $p['subscriber'];
		}
		if ( 'digest_team' === $type ) {
			return 'off' !== $p['team_digest'];
		}
		return ! isset( $p[ $type ] ) || ! empty( $p[ $type ] );
	}

	/**
	 * Signed token for an email address and purpose.
	 *
	 * @param string $email   Email.
	 * @param string $purpose What the link does.
	 * @return string
	 */
	public static function token( $email, $purpose ) {
		return substr( hash_hmac( 'sha256', strtolower( trim( $email ) ) . '|' . $purpose, wp_salt( 'auth' ) . 'lkdp-notify' ), 0, 32 );
	}

	/**
	 * URL-safe encoding of an email.
	 *
	 * @param string $email Email.
	 * @return string
	 */
	private static function enc( $email ) {
		return rtrim( strtr( base64_encode( strtolower( trim( $email ) ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Puts the address into a link.
	}

	/**
	 * Decode an email from a link.
	 *
	 * @param string $value Encoded.
	 * @return string
	 */
	private static function dec( $value ) {
		$raw = base64_decode( strtr( (string) $value, '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Reads the address from a link.
		return ( false !== $raw && is_email( $raw ) ) ? strtolower( $raw ) : '';
	}

	/**
	 * Address of the preferences page for an email (or the logged-in user when empty).
	 *
	 * @param string $email Email.
	 * @return string
	 */
	public static function prefs_url( $email = '' ) {
		$args = array( self::QUERY_VAR => 'prefs' );
		if ( '' !== $email ) {
			$args['e'] = self::enc( $email );
			$args['t'] = self::token( $email, 'prefs' );
		}
		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * One-click unsubscribe address.
	 *
	 * @param string $email Email.
	 * @param string $what  Type key, or "sub:<id>" for one followed discussion, or "all".
	 * @return string
	 */
	public static function unsubscribe_url( $email, $what ) {
		return add_query_arg(
			array(
				self::QUERY_VAR => 'unsub',
				'e'             => self::enc( $email ),
				'k'             => $what,
				't'             => self::token( $email, 'unsub|' . $what ),
			),
			home_url( '/' )
		);
	}

	/* ------------------------------------------------------------------ *
	 * Tables
	 * ------------------------------------------------------------------ */

	/**
	 * Our table name.
	 *
	 * @param string $name queue, subs, reports, log.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'lkdp_' . $name;
	}

	/**
	 * Does a table exist yet?
	 *
	 * @param string $name Short name.
	 * @return bool
	 */
	public static function has_table( $name ) {
		static $known = array();
		if ( ! isset( $known[ $name ] ) ) {
			global $wpdb;
			$table          = self::table( $name );
			$known[ $name ] = $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks our own table once per request.
		}
		return $known[ $name ];
	}

	/**
	 * Add a row to the queue.
	 *
	 * @param string $kind    email, digest_daily or digest_weekly.
	 * @param array  $payload Data.
	 * @param int    $when    Unix time to send after.
	 * @return bool
	 */
	public static function enqueue( $kind, $payload, $when = 0 ) {
		global $wpdb;
		if ( ! self::has_table( 'queue' ) ) {
			return false;
		}
		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Our own queue table.
			self::table( 'queue' ),
			array(
				'kind'       => $kind,
				'payload'    => wp_json_encode( $payload ),
				'send_after' => gmdate( 'Y-m-d H:i:s', $when ? $when : time() ),
				'sent'       => 0,
			),
			array( '%s', '%s', '%s', '%d' )
		);
		if ( $ok && 'email' === $kind && ! wp_next_scheduled( self::QUEUE_HOOK ) ) {
			wp_schedule_single_event( time() + 5, self::QUEUE_HOOK );
		}
		return (bool) $ok;
	}

	/* ------------------------------------------------------------------ *
	 * Events
	 * ------------------------------------------------------------------ */

	/**
	 * A new comment was saved.
	 *
	 * @param int        $comment_id Comment.
	 * @param int|string $approved   1, 0 or "spam".
	 */
	public static function on_comment_post( $comment_id, $approved ) {
		$comment = get_comment( $comment_id );
		if ( ! $comment || ! in_array( $comment->comment_type, array( '', 'comment' ), true ) ) {
			return;
		}
		if ( 1 === (int) $approved && 'spam' !== $approved ) {
			self::on_approved( $comment, false );
		}
		$flags = get_comment_meta( $comment->comment_ID, '_lkdp_flags', true );
		if ( ( 0 === (int) $approved && 'spam' !== $approved && 'trash' !== $approved ) || ( 1 === (int) $approved && ! empty( $flags ) ) ) {
			// Checked again when sent: skipped if a moderator handled it meanwhile.
			self::queue_moderation( $comment );
		}
	}

	/**
	 * Status changed.
	 *
	 * @param string     $new_status New.
	 * @param string     $old_status Old.
	 * @param WP_Comment $comment    Comment.
	 */
	public static function on_transition( $new_status, $old_status, $comment ) {
		if ( 'approved' !== $new_status || 'approved' === $old_status || ! in_array( $comment->comment_type, array( '', 'comment' ), true ) ) {
			return;
		}
		self::on_approved( $comment, true );
	}

	/**
	 * Someone was @mentioned (fired by the discussion module).
	 *
	 * @param int   $comment_id Comment.
	 * @param array $targets    User IDs or email addresses.
	 */
	public static function on_mention( $comment_id, $targets ) {
		$emails = array();
		foreach ( (array) $targets as $t ) {
			if ( is_numeric( $t ) ) {
				$u = get_userdata( (int) $t );
				if ( $u ) {
					$emails[] = strtolower( $u->user_email );
				}
			} elseif ( is_email( $t ) ) {
				$emails[] = strtolower( $t );
			}
		}
		$emails = array_values( array_unique( $emails ) );
		if ( ! $emails ) {
			return;
		}
		update_comment_meta( $comment_id, '_lkdp_mention_to', $emails );
		$comment = get_comment( $comment_id );
		if ( $comment && '1' === (string) $comment->comment_approved ) {
			self::send_mentions( $comment );
		}
	}

	/**
	 * Queue mention emails of an approved comment.
	 *
	 * @param WP_Comment $comment Comment.
	 */
	private static function send_mentions( $comment ) {
		$to = get_comment_meta( $comment->comment_ID, '_lkdp_mention_to', true );
		foreach ( is_array( $to ) ? $to : array() as $email ) {
			self::queue_once( $comment, $email, 'mention' );
		}
	}

	/**
	 * Queue an email once per comment and address (the first, most specific reason wins).
	 *
	 * @param WP_Comment $comment Comment.
	 * @param string     $email   Address.
	 * @param string     $type    Type.
	 * @param array      $extra   Extra payload.
	 * @return bool Queued.
	 */
	private static function queue_once( $comment, $email, $type, $extra = array() ) {
		$email = strtolower( trim( (string) $email ) );
		if ( ! is_email( $email ) || strtolower( $comment->comment_author_email ) === $email ) {
			return false;
		}
		$done = get_comment_meta( $comment->comment_ID, '_lkdp_notified', true );
		$done = is_array( $done ) ? $done : array();
		$key  = md5( $email );
		if ( in_array( $key, $done, true ) ) {
			return false;
		}
		if ( ! self::allowed( $email, 'subscriber' === $type && isset( $extra['digest'] ) ? 'digest_subscriber' : $type ) ) {
			return false;
		}
		$done[] = $key;
		update_comment_meta( $comment->comment_ID, '_lkdp_notified', $done );
		$payload = array_merge(
			array(
				'type'       => $type,
				'to'         => $email,
				'comment_id' => (int) $comment->comment_ID,
				'post_id'    => (int) $comment->comment_post_ID,
			),
			$extra
		);
		if ( isset( $extra['digest'] ) ) {
			return self::enqueue( 'daily' === $extra['digest'] ? 'digest_daily' : 'digest_weekly', $payload );
		}
		return self::enqueue( 'email', $payload );
	}

	/**
	 * A comment became visible: reply, mention, post author, followers and (when moderated) the commenter.
	 *
	 * @param WP_Comment $comment   Comment.
	 * @param bool       $moderated Approved by a moderator (not at posting time).
	 */
	public static function on_approved( $comment, $moderated ) {
		$post = get_post( $comment->comment_post_ID );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}
		// 1. The person whose comment got a reply.
		if ( $comment->comment_parent ) {
			$parent = get_comment( $comment->comment_parent );
			if ( $parent && '1' === (string) $parent->comment_approved ) {
				self::queue_once( $comment, $parent->comment_author_email, 'reply' );
			}
		}
		// 2. Mentions.
		self::send_mentions( $comment );
		// 3. Article authors.
		foreach ( self::post_authors( $post ) as $uid ) {
			$u = get_userdata( $uid );
			if ( $u && (int) $comment->user_id !== (int) $uid ) {
				self::queue_once( $comment, $u->user_email, 'post_author' );
			}
		}
		// 4. Followers of the article or of this thread.
		foreach ( self::subscribers( $comment ) as $sub ) {
			$p     = self::prefs( $sub->email );
			$freq  = $p['subscriber'];
			$extra = array( 'sub_id' => (int) $sub->id );
			if ( 'daily' === $freq || 'weekly' === $freq ) {
				$extra['digest'] = $freq;
			}
			self::queue_once( $comment, $sub->email, 'subscriber', $extra );
		}
		// 5. The commenter, when a moderator approved it later.
		if ( $moderated && get_current_user_id() !== (int) $comment->user_id && self::allowed( $comment->comment_author_email, 'approved' ) && ! get_comment_meta( $comment->comment_ID, '_lkdp_approved_sent', true ) ) {
			update_comment_meta( $comment->comment_ID, '_lkdp_approved_sent', time() );
			self::enqueue(
				'email',
				array(
					'type'       => 'approved',
					'to'         => strtolower( $comment->comment_author_email ),
					'comment_id' => (int) $comment->comment_ID,
					'post_id'    => (int) $comment->comment_post_ID,
				)
			);
		}
	}

	/**
	 * Author and co-authors (Blogger Pro) of a post.
	 *
	 * @param WP_Post $post Post.
	 * @return int[]
	 */
	public static function post_authors( $post ) {
		$ids = array( (int) $post->post_author );
		$co  = get_post_meta( $post->ID, '_lkbp_coauthors', true );
		foreach ( is_array( $co ) ? $co : array() as $id ) {
			$ids[] = (int) $id;
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Top-level comment of a thread.
	 *
	 * @param WP_Comment $comment Comment.
	 * @return int
	 */
	public static function root_id( $comment ) {
		$id    = (int) $comment->comment_ID;
		$guard = 0;
		$c     = $comment;
		while ( $c && $c->comment_parent && $guard < 50 ) {
			$id = (int) $c->comment_parent;
			$c  = get_comment( $id );
			++$guard;
		}
		return $id;
	}

	/**
	 * Confirmed followers of the article and of the comment's thread.
	 *
	 * @param WP_Comment $comment Comment.
	 * @return object[] id, email.
	 */
	public static function subscribers( $comment ) {
		global $wpdb;
		if ( ! self::has_table( 'subs' ) ) {
			return array();
		}
		$root = self::root_id( $comment );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, email FROM %i WHERE post_id = %d AND root_id IN (0, %d) AND confirmed = 1 ORDER BY root_id DESC, id ASC', self::table( 'subs' ), $comment->comment_post_ID, $root ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table, changes often.
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$e = strtolower( $r->email );
			if ( ! isset( $out[ $e ] ) && (int) $r->id !== (int) $comment->comment_ID ) {
				$out[ $e ] = $r;
			}
		}
		return array_values( $out );
	}

	/**
	 * Queue a moderation check for a new comment.
	 *
	 * @param WP_Comment $comment Comment.
	 */
	private static function queue_moderation( $comment ) {
		if ( ! self::enabled( 'moderation' ) ) {
			return;
		}
		foreach ( self::moderators() as $email ) {
			if ( strtolower( $comment->comment_author_email ) === $email || ! self::allowed( $email, 'moderation' ) ) {
				continue;
			}
			self::enqueue(
				'email',
				array(
					'type'       => 'moderation',
					'to'         => $email,
					'comment_id' => (int) $comment->comment_ID,
					'post_id'    => (int) $comment->comment_post_ID,
				)
			);
		}
	}

	/**
	 * Team members who get moderation emails and reports.
	 *
	 * @return string[] Emails.
	 */
	public static function moderators() {
		$s      = self::settings();
		$emails = array();
		$roles  = array_filter( array_map( 'sanitize_key', (array) $s['moderator_roles'] ) );
		if ( $roles ) {
			$users = get_users(
				array(
					'role__in' => $roles,
					'fields'   => array( 'user_email' ),
					'number'   => 50,
				)
			);
			foreach ( $users as $u ) {
				$emails[] = strtolower( $u->user_email );
			}
		}
		foreach ( preg_split( '/[\s,;]+/', (string) $s['moderator_mails'] ) as $e ) {
			if ( is_email( $e ) ) {
				$emails[] = strtolower( $e );
			}
		}
		return array_values( array_unique( (array) apply_filters( 'lkdp_notify_moderators', $emails ) ) );
	}

	/**
	 * Look for new reports and tell the moderators.
	 */
	public static function check_reports() {
		global $wpdb;
		if ( ! self::has_table( 'reports' ) || ! self::enabled( 'report' ) ) {
			return;
		}
		$state = get_option( self::STATE, array() );
		$state = is_array( $state ) ? $state : array();
		$last  = isset( $state['report_id'] ) ? (int) $state['report_id'] : -1;
		if ( $last < 0 ) {
			// First run: skip reports older than an hour so we don't email the whole history.
			$last               = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM %i WHERE created < %s', self::table( 'reports' ), gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
			$state['report_id'] = $last;
			update_option( self::STATE, $state, false );
		}
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, comment_id, reason, note FROM %i WHERE id > %d ORDER BY id ASC LIMIT 50', self::table( 'reports' ), $last ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
		if ( ! $rows ) {
			return;
		}
		$seen = array();
		foreach ( $rows as $r ) {
			$state['report_id'] = max( (int) $state['report_id'], (int) $r->id );
			if ( isset( $seen[ $r->comment_id ] ) ) {
				continue; // One email per comment per run.
			}
			$seen[ $r->comment_id ] = 1;
			$comment                = get_comment( $r->comment_id );
			if ( ! $comment ) {
				continue;
			}
			foreach ( self::moderators() as $email ) {
				if ( self::allowed( $email, 'report' ) ) {
					self::enqueue(
						'email',
						array(
							'type'       => 'report',
							'to'         => $email,
							'comment_id' => (int) $r->comment_id,
							'post_id'    => (int) $comment->comment_post_ID,
							'reason'     => trim( $r->reason . ( '' !== (string) $r->note ? ' – ' . $r->note : '' ) ),
						)
					);
				}
			}
		}
		update_option( self::STATE, $state, false );
	}

	/* ------------------------------------------------------------------ *
	 * Sending
	 * ------------------------------------------------------------------ */

	/**
	 * Cron: hourly and daily schedules.
	 */
	public static function schedule() {
		if ( ! class_exists( 'LKDP_Install' ) && ! wp_next_scheduled( 'lkdp_hourly' ) ) {
			wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'hourly', 'lkdp_hourly' );
		}
	}

	/**
	 * Hourly: reports, the queue and digests when it's time.
	 */
	public static function hourly() {
		self::check_reports();
		self::process_queue();
		self::maybe_digests();
	}

	/**
	 * Send queued single emails (a few at a time).
	 *
	 * @param int $limit Most emails in this run.
	 * @return int Sent.
	 */
	public static function process_queue( $limit = 40 ) {
		global $wpdb;
		if ( ! self::has_table( 'queue' ) ) {
			return 0;
		}
		$limit = max( 1, (int) $limit );
		$table = self::table( 'queue' );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT id, payload FROM %i WHERE kind = %s AND sent = 0 AND send_after <= %s ORDER BY id ASC LIMIT %d', $table, 'email', gmdate( 'Y-m-d H:i:s' ), $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own queue.
		$sent  = 0;
		foreach ( (array) $rows as $row ) {
			// Claim the row first so two runs never send the same email.
			$claimed = $wpdb->update( $table, array( 'sent' => 1 ), array( 'id' => $row->id, 'sent' => 0 ), array( '%d' ), array( '%d', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own queue.
			if ( ! $claimed ) {
				continue;
			}
			$p = json_decode( (string) $row->payload, true );
			if ( is_array( $p ) && self::send_event( $p ) ) {
				++$sent;
			}
		}
		if ( count( (array) $rows ) >= $limit ) {
			wp_schedule_single_event( time() + 30, self::QUEUE_HOOK );
		}
		return $sent;
	}

	/**
	 * Send one queued event email.
	 *
	 * @param array $p Payload: type, to, comment_id, post_id, sub_id, reason.
	 * @return bool
	 */
	public static function send_event( $p ) {
		$type    = isset( $p['type'] ) ? (string) $p['type'] : '';
		$to      = isset( $p['to'] ) ? (string) $p['to'] : '';
		$comment = isset( $p['comment_id'] ) ? get_comment( (int) $p['comment_id'] ) : null;
		if ( ! $comment || ! self::allowed( $to, $type ) ) {
			return false;
		}
		$approved = '1' === (string) $comment->comment_approved;
		if ( 'moderation' === $type ) {
			$flags = get_comment_meta( $comment->comment_ID, '_lkdp_flags', true );
			$held  = '0' === (string) $comment->comment_approved;
			if ( ! $held && ! ( $approved && ! empty( $flags ) ) ) {
				return false; // Already handled, or nothing to review.
			}
			// Don't flood a moderator: a few emails an hour, the rest waits in the dashboard and the digest.
			$cap   = max( 1, (int) self::settings()['mod_cap'] );
			$key   = 'lkdp_modcap_' . md5( $to );
			$count = (int) get_transient( $key );
			if ( $count >= $cap ) {
				return false;
			}
			set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		} elseif ( 'report' !== $type && ! $approved ) {
			return false;
		}
		if ( 'subscriber' === $type && ! empty( $p['sub_id'] ) && ! self::subscription_exists( (int) $p['sub_id'] ) ) {
			return false;
		}
		$vars = self::comment_vars( $comment, $to, $type );
		if ( 'report' === $type ) {
			$vars['{report_reason}'] = esc_html( isset( $p['reason'] ) && '' !== $p['reason'] ? $p['reason'] : __( 'No reason given', 'lekhana-discussion-pro' ) );
		}
		$unsub = ( 'subscriber' === $type && ! empty( $p['sub_id'] ) ) ? 'sub:' . (int) $p['sub_id'] : $type;
		return self::send_type( $type, $to, $vars, $unsub );
	}

	/**
	 * Does a follow still exist?
	 *
	 * @param int $id Subscription.
	 * @return bool
	 */
	private static function subscription_exists( $id ) {
		global $wpdb;
		if ( ! self::has_table( 'subs' ) ) {
			return false;
		}
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE id = %d AND confirmed = 1', self::table( 'subs' ), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
	}

	/**
	 * Placeholder values for a comment.
	 *
	 * @param WP_Comment $comment Comment.
	 * @param string     $to      Recipient.
	 * @param string     $type    Type.
	 * @return array placeholder => escaped HTML.
	 */
	public static function comment_vars( $comment, $to, $type ) {
		$post   = get_post( $comment->comment_post_ID );
		$parent = $comment->comment_parent ? get_comment( $comment->comment_parent ) : null;
		$team   = in_array( $type, array( 'moderation', 'report', 'post_author' ), true );
		$flags  = get_comment_meta( $comment->comment_ID, '_lkdp_flags', true );
		$flag_t = '';
		if ( is_array( $flags ) && $flags ) {
			$parts = array();
			foreach ( $flags as $k => $f ) {
				$parts[] = is_array( $f ) ? ( isset( $f['label'] ) ? $f['label'] : ( isset( $f['reason'] ) ? $f['reason'] : (string) $k ) ) : ( is_string( $k ) && ! is_numeric( $k ) ? $k . ( is_scalar( $f ) && '' !== (string) $f && '1' !== (string) $f ? ': ' . $f : '' ) : (string) $f );
			}
			/* translators: %s: list of reasons. */
			$flag_t = sprintf( __( 'Flagged because: %s', 'lekhana-discussion-pro' ), implode( ', ', array_map( 'strval', $parts ) ) );
		}
		$text = wp_strip_all_tags( (string) $comment->comment_content );
		$vars = self::base_vars( $to );
		return array_merge(
			$vars,
			array(
				'{post_title}'           => esc_html( $post ? get_the_title( $post ) : '' ),
				'{post_link}'            => esc_url( $post ? get_permalink( $post ) : home_url( '/' ) ),
				'{comment_author}'       => esc_html( '' !== $comment->comment_author ? $comment->comment_author : __( 'Someone', 'lekhana-discussion-pro' ) ),
				'{comment_author_email}' => $team ? esc_html( $comment->comment_author_email ) : '',
				'{comment_excerpt}'      => esc_html( wp_trim_words( $text, 45, '…' ) ),
				'{comment_text}'         => wpautop( esc_html( $text ) ),
				'{comment_link}'         => esc_url( get_comment_link( $comment ) ),
				'{comment_date}'         => esc_html( get_comment_date( '', $comment ) . ' ' . get_comment_time( '', false, true, $comment ) ),
				'{reply_link}'           => esc_url( $post ? add_query_arg( 'replytocom', $comment->comment_ID, get_permalink( $post ) ) . '#respond' : home_url( '/' ) ),
				'{parent_author}'        => esc_html( $parent ? $parent->comment_author : '' ),
				'{parent_excerpt}'       => esc_html( $parent ? wp_trim_words( wp_strip_all_tags( $parent->comment_content ), 20, '…' ) : '' ),
				'{moderation_link}'      => esc_url( self::moderation_url( $comment ) ),
				'{pending_count}'        => esc_html( number_format_i18n( (int) wp_count_comments()->moderated ) ),
				'{flags}'                => esc_html( $flag_t ),
			)
		);
	}

	/**
	 * Values every email has.
	 *
	 * @param string $to Recipient.
	 * @return array
	 */
	public static function base_vars( $to ) {
		return array(
			'{site}'             => esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			'{site_url}'         => esc_url( home_url( '/' ) ),
			'{recipient_name}'   => esc_html( self::name_of( $to ) ),
			'{preferences_link}' => esc_url( self::prefs_url( $to ) ),
			'{moderation_link}'  => esc_url( self::moderation_url() ),
			'{report_reason}'    => '',
			'{count}'            => '',
			'{period}'           => '',
			'{digest}'           => '',
			'{flags}'            => '',
		);
	}

	/**
	 * Name to greet.
	 *
	 * @param string $email Email.
	 * @return string
	 */
	public static function name_of( $email ) {
		$u = get_user_by( 'email', $email );
		if ( $u ) {
			return $u->display_name;
		}
		$c = get_comments(
			array(
				'author_email' => $email,
				'number'       => 1,
				'status'       => 'all',
			)
		);
		if ( $c && '' !== $c[0]->comment_author ) {
			return $c[0]->comment_author;
		}
		return __( 'there', 'lekhana-discussion-pro' );
	}

	/**
	 * Comments dashboard address (Discussion Pro's own screen when present).
	 *
	 * @param WP_Comment|null $comment Comment.
	 * @return string
	 */
	public static function moderation_url( $comment = null ) {
		if ( class_exists( 'LKDP_Moderation' ) ) {
			$args = array( 'page' => 'lekhana-comments' );
			if ( $comment ) {
				$args['comment'] = (int) $comment->comment_ID;
				$args['s']       = '';
			}
			return add_query_arg( $args, admin_url( 'admin.php' ) );
		}
		return $comment ? admin_url( 'comment.php?action=editcomment&c=' . (int) $comment->comment_ID ) : admin_url( 'edit-comments.php?comment_status=moderated' );
	}

	/**
	 * Fill a template and send it.
	 *
	 * @param string $type  Type.
	 * @param string $to    Recipient.
	 * @param array  $vars  Placeholder values (escaped).
	 * @param string $unsub What the unsubscribe link stops.
	 * @return bool
	 */
	public static function send_type( $type, $to, $vars, $unsub ) {
		$mail = self::render( $type, $to, $vars, $unsub );
		$ok   = self::deliver( $to, $mail['subject'], $mail['html'], $mail['text'], $mail['unsubscribe'] );
		self::log( $type, $to, $mail['subject'], $ok );
		return $ok;
	}

	/**
	 * Build subject, HTML and text of a typed email.
	 *
	 * @param string $type  Type.
	 * @param string $to    Recipient.
	 * @param array  $vars  Placeholder values (escaped).
	 * @param string $unsub What the unsubscribe link stops.
	 * @param array  $over  Optional subject/body to use instead of the saved template (preview).
	 * @return array subject, html, text, unsubscribe.
	 */
	public static function render( $type, $to, $vars, $unsub, $over = array() ) {
		$tpl  = self::template( $type );
		$subj = isset( $over['subject'] ) ? (string) $over['subject'] : $tpl['subject'];
		$body = isset( $over['body'] ) ? (string) $over['body'] : $tpl['body'];

		$unsub_url                = self::unsubscribe_url( $to, $unsub );
		$vars['{unsubscribe_link}'] = esc_url( $unsub_url );
		$vars                     = (array) apply_filters( 'lkdp_notify_vars', $vars, $type, $to );

		$subject = wp_strip_all_tags( html_entity_decode( strtr( $subj, $vars ), ENT_QUOTES, 'UTF-8' ) );
		$content = strtr( wp_kses_post( $body ), $vars );
		$content = self::inline_styles( $content );

		$types = self::types();
		$why   = isset( $types[ $type ] ) && 'team' === $types[ $type ]['audience']
			? __( 'You get this email because you are part of the team at {site}.', 'lekhana-discussion-pro' )
			: __( 'You get this email because you joined a discussion on {site}.', 'lekhana-discussion-pro' );
		$html  = self::wrap(
			$subject,
			$content,
			array(
				'why'         => strtr( esc_html( $why ), $vars ),
				'unsubscribe' => $unsub_url,
				'prefs'       => self::prefs_url( $to ),
				'unsub_label' => 0 === strpos( $unsub, 'sub:' ) ? __( 'Stop following this discussion', 'lekhana-discussion-pro' ) : __( 'Unsubscribe from these emails', 'lekhana-discussion-pro' ),
			)
		);
		return array(
			'subject'     => $subject,
			'html'        => $html,
			'text'        => self::to_text( $content ) . "\n\n--\n" . __( 'Unsubscribe:', 'lekhana-discussion-pro' ) . ' ' . $unsub_url . "\n" . __( 'Email preferences:', 'lekhana-discussion-pro' ) . ' ' . self::prefs_url( $to ),
			'unsubscribe' => $unsub_url,
		);
	}

	/**
	 * Inline styles for the few classes templates use (email clients ignore <style> often).
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function inline_styles( $html ) {
		$accent = sanitize_hex_color( self::settings()['accent'] );
		$accent = $accent ? $accent : '#4f46e5';
		$map    = array(
			'<blockquote>'           => '<blockquote style="margin:16px 0;padding:12px 16px;background:#f6f7fb;border-left:4px solid ' . $accent . ';border-radius:6px;color:#344054;">',
			'class="lkdp-button"'    => 'class="lkdp-button" style="display:inline-block;background:' . $accent . ';color:#ffffff;text-decoration:none;padding:11px 20px;border-radius:8px;font-weight:600;"',
			'class="lkdp-muted"'     => 'class="lkdp-muted" style="color:#667085;font-size:13px;"',
		);
		return strtr( $html, $map );
	}

	/**
	 * Plain text version.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function to_text( $html ) {
		$html = preg_replace( '#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 ($1)', $html );
		$html = preg_replace( '#</(p|div|h[1-6]|li|blockquote|tr)>|<br\s*/?>#i', "\n", (string) $html );
		$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( "/\n{3,}/", "\n\n", preg_replace( '/[ \t]+/', ' ', $text ) ) );
	}

	/**
	 * Put content into the HTML email layout (templates/email-layout.php, overridable in a theme as
	 * lekhana-discussion/email-layout.php).
	 *
	 * @param string $subject Subject.
	 * @param string $content Body HTML.
	 * @param array  $footer  why, unsubscribe, prefs, unsub_label.
	 * @return string
	 */
	public static function wrap( $subject, $content, $footer = array() ) {
		$s        = self::settings();
		$accent   = sanitize_hex_color( $s['accent'] );
		$accent   = $accent ? $accent : '#4f46e5';
		$site     = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$site_url = home_url( '/' );
		$logo     = $s['logo'] ? wp_get_attachment_image_url( (int) $s['logo'], 'medium' ) : '';
		$extra    = '' !== trim( (string) $s['footer'] ) ? (string) apply_filters( 'lekhana_string', $s['footer'], 'lkdp_notify_footer' ) : '';
		$footer   = wp_parse_args(
			$footer,
			array(
				'why'         => '',
				'unsubscribe' => '',
				'prefs'       => '',
				'unsub_label' => __( 'Unsubscribe', 'lekhana-discussion-pro' ),
			)
		);
		$file     = locate_template( 'lekhana-discussion/email-layout.php' );
		$file     = $file ? $file : LKDP_DIR . 'templates/email-layout.php';
		ob_start();
		include $file;
		return (string) ob_get_clean();
	}

	/**
	 * Send an email in the Discussion Pro design. Other modules can use this.
	 *
	 * @param string $to      Recipient.
	 * @param string $subject Subject (plain text).
	 * @param string $html    Body HTML (inside the layout).
	 * @param array  $args    unsubscribe (URL), why (text), type (for the log).
	 * @return bool
	 */
	public static function mail( $to, $subject, $html, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'unsubscribe' => '',
				'why'         => '',
				'type'        => 'custom',
			)
		);
		$content = self::inline_styles( wp_kses_post( $html ) );
		$full    = self::wrap(
			$subject,
			$content,
			array(
				'why'         => esc_html( $args['why'] ),
				'unsubscribe' => $args['unsubscribe'],
				'prefs'       => is_email( $to ) ? self::prefs_url( $to ) : '',
			)
		);
		$ok      = self::deliver( $to, $subject, $full, self::to_text( $content ), $args['unsubscribe'] );
		self::log( $args['type'], $to, $subject, $ok );
		return $ok;
	}

	/**
	 * wp_mail with HTML, a text part, From and List-Unsubscribe headers.
	 *
	 * @param string $to          Recipient.
	 * @param string $subject     Subject.
	 * @param string $html        Full HTML.
	 * @param string $text        Text part.
	 * @param string $unsubscribe Unsubscribe URL.
	 * @return bool
	 */
	public static function deliver( $to, $subject, $html, $text, $unsubscribe = '' ) {
		$s       = self::settings();
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$from    = sanitize_email( $s['from_email'] );
		if ( '' !== $from ) {
			$name      = '' !== trim( $s['from_name'] ) ? $s['from_name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
			$headers[] = 'From: ' . str_replace( array( "\r", "\n", '"' ), '', $name ) . ' <' . $from . '>';
		} elseif ( '' !== trim( $s['from_name'] ) ) {
			$name      = str_replace( array( "\r", "\n", '"' ), '', $s['from_name'] );
			$headers[] = 'From: ' . $name . ' <' . self::default_from() . '>';
		}
		if ( '' !== $unsubscribe ) {
			$headers[] = 'List-Unsubscribe: <' . esc_url_raw( add_query_arg( 'one_click', 1, $unsubscribe ) ) . '>';
			$headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
		}
		self::$alt_body = $text;
		$ok             = wp_mail( $to, $subject, $html, $headers );
		self::$alt_body = '';
		return (bool) $ok;
	}

	/**
	 * WordPress's default sender address.
	 *
	 * @return string
	 */
	private static function default_from() {
		$host = wp_parse_url( network_home_url(), PHP_URL_HOST );
		$host = is_string( $host ) ? preg_replace( '/^www\./', '', $host ) : 'localhost';
		return (string) apply_filters( 'wp_mail_from', 'wordpress@' . $host ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
	}

	/**
	 * Add the text part to our emails.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $mailer Mailer.
	 */
	public static function phpmailer( $mailer ) {
		if ( '' !== self::$alt_body ) {
			$mailer->AltBody = self::$alt_body; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer property.
		}
	}

	/**
	 * Remember the last emails for the Log tab.
	 *
	 * @param string $type    Type.
	 * @param string $to      Recipient.
	 * @param string $subject Subject.
	 * @param bool   $ok      Sent.
	 */
	public static function log( $type, $to, $subject, $ok ) {
		$log = get_option( self::LOG, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'type'    => $type,
				'to'      => $to,
				'subject' => $subject,
				'ok'      => $ok ? 1 : 0,
			)
		);
		update_option( self::LOG, array_slice( $log, 0, 200 ), false );
	}

	/**
	 * Daily: remove sent queue rows older than 30 days.
	 */
	public static function cleanup() {
		global $wpdb;
		if ( self::has_table( 'queue' ) ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE sent = 1 AND send_after < %s', self::table( 'queue' ), gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own queue.
		}
	}

	/**
	 * Turn off WordPress's own "new comment" email to the post author while ours is on.
	 *
	 * @param bool $maybe_notify Core decision.
	 * @return bool
	 */
	public static function core_post_author( $maybe_notify ) {
		return self::enabled( 'post_author' ) ? false : $maybe_notify;
	}

	/**
	 * Turn off WordPress's own moderation email while ours is on.
	 *
	 * @param bool $maybe_notify Core decision.
	 * @return bool
	 */
	public static function core_moderator( $maybe_notify ) {
		return self::enabled( 'moderation' ) ? false : $maybe_notify;
	}

	/* ------------------------------------------------------------------ *
	 * Digests
	 * ------------------------------------------------------------------ */

	/**
	 * Send digests when their time has come (called hourly).
	 *
	 * @param bool $force Send now whatever the time (for "Send now").
	 * @return array daily, weekly, team counts.
	 */
	public static function maybe_digests( $force = false ) {
		$s     = self::settings();
		$now   = current_datetime();
		$today = $now->format( 'Y-m-d' );
		$state = get_option( self::STATE, array() );
		$state = is_array( $state ) ? $state : array();
		$out   = array(
			'daily'  => 0,
			'weekly' => 0,
			'team'   => 0,
		);
		$due   = $force || (int) $now->format( 'G' ) >= (int) $s['digest_hour'];
		if ( $due && ( $force || ( isset( $state['daily'] ) ? $state['daily'] : '' ) !== $today ) ) {
			$state['daily'] = $today;
			update_option( self::STATE, $state, false );
			$out['daily'] = self::send_subscriber_digests( 'daily' );
			$out['team'] += self::send_team_digests( 'daily' );
		}
		$weekday = (int) $now->format( 'w' );
		if ( $due && ( $force || ( $weekday === (int) $s['digest_day'] && ( isset( $state['weekly'] ) ? $state['weekly'] : '' ) !== $today ) ) ) {
			$state['weekly'] = $today;
			update_option( self::STATE, $state, false );
			$out['weekly'] = self::send_subscriber_digests( 'weekly' );
			$out['team']  += self::send_team_digests( 'weekly' );
		}
		return $out;
	}

	/**
	 * Period wording.
	 *
	 * @param string $freq daily or weekly.
	 * @return string
	 */
	private static function period_label( $freq ) {
		return 'weekly' === $freq ? __( 'this week', 'lekhana-discussion-pro' ) : __( 'today', 'lekhana-discussion-pro' );
	}

	/**
	 * Send queued follower digests.
	 *
	 * @param string $freq daily or weekly.
	 * @param int    $max  Most recipients in one run (the rest go next hour).
	 * @return int Emails sent.
	 */
	public static function send_subscriber_digests( $freq, $max = 100 ) {
		global $wpdb;
		if ( ! self::has_table( 'queue' ) ) {
			return 0;
		}
		$kind  = 'weekly' === $freq ? 'digest_weekly' : 'digest_daily';
		$table = self::table( 'queue' );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT id, payload FROM %i WHERE kind = %s AND sent = 0 AND send_after <= %s ORDER BY id ASC LIMIT 5000', $table, $kind, gmdate( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own queue.
		$by    = array();
		foreach ( (array) $rows as $r ) {
			$p = json_decode( (string) $r->payload, true );
			if ( ! is_array( $p ) || empty( $p['to'] ) ) {
				continue;
			}
			$by[ strtolower( $p['to'] ) ][] = array(
				'id' => (int) $r->id,
				'p'  => $p,
			);
		}
		$sent = 0;
		$done = 0;
		foreach ( $by as $email => $items ) {
			if ( $done >= $max ) {
				// Some left: they go out on the next run.
				wp_schedule_single_event( time() + 60, 'lkdp_hourly' );
				break;
			}
			++$done;
			$ids = wp_list_pluck( $items, 'id' );
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET sent = 1 WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $table ), $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Our own queue; placeholders built from the count.
			if ( ! self::allowed( $email, 'digest_subscriber' ) ) {
				continue;
			}
			$comments = array();
			foreach ( $items as $it ) {
				$c = get_comment( (int) $it['p']['comment_id'] );
				if ( $c && '1' === (string) $c->comment_approved && ( empty( $it['p']['sub_id'] ) || self::subscription_exists( (int) $it['p']['sub_id'] ) ) ) {
					$comments[ $c->comment_ID ] = $c;
				}
			}
			if ( ! $comments ) {
				continue;
			}
			if ( self::send_digest( $email, $freq, array_values( $comments ) ) ) {
				++$sent;
			}
		}
		return $sent;
	}

	/**
	 * Build and send one follower digest.
	 *
	 * @param string       $email    Recipient.
	 * @param string       $freq     daily or weekly.
	 * @param WP_Comment[] $comments Comments.
	 * @return bool
	 */
	public static function send_digest( $email, $freq, $comments ) {
		$groups = array();
		foreach ( $comments as $c ) {
			$pid = (int) $c->comment_post_ID;
			if ( ! isset( $groups[ $pid ] ) ) {
				$groups[ $pid ] = array(
					'title'    => get_the_title( $pid ),
					'link'     => get_permalink( $pid ),
					'comments' => array(),
				);
			}
			$groups[ $pid ]['comments'][] = array(
				'author'  => $c->comment_author,
				'excerpt' => wp_trim_words( wp_strip_all_tags( $c->comment_content ), 35, '…' ),
				'link'    => get_comment_link( $c ),
				'date'    => get_comment_date( '', $c ),
			);
		}
		$vars               = self::base_vars( $email );
		$vars['{count}']    = esc_html( number_format_i18n( count( $comments ) ) );
		$vars['{period}']   = esc_html( self::period_label( $freq ) );
		$vars['{digest}']   = self::partial( 'email-digest.php', array( 'groups' => $groups ) );
		return self::send_type( 'digest_subscriber', $email, $vars, 'digest_subscriber' );
	}

	/**
	 * Render a template part into a string.
	 *
	 * @param string $file Template file in templates/.
	 * @param array  $vars Variables.
	 * @return string
	 */
	public static function partial( $file, $vars ) {
		$s      = self::settings();
		$accent = sanitize_hex_color( $s['accent'] );
		$accent = $accent ? $accent : '#4f46e5';
		$path   = locate_template( 'lekhana-discussion/' . $file );
		$path   = $path ? $path : LKDP_DIR . 'templates/' . $file;
		if ( ! file_exists( $path ) ) {
			return '';
		}
		unset( $s, $file );
		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Template variables.
		ob_start();
		include $path;
		return (string) ob_get_clean();
	}

	/**
	 * Team members and how often they want the team digest.
	 *
	 * @return array email => daily|weekly|off
	 */
	public static function team() {
		$out   = array();
		$users = get_users(
			array(
				'capability' => 'moderate_comments',
				'fields'     => array( 'user_email' ),
				'number'     => 100,
			)
		);
		foreach ( $users as $u ) {
			$e         = strtolower( $u->user_email );
			$p         = self::prefs( $e );
			$out[ $e ] = ! empty( $p['off'] ) ? 'off' : $p['team_digest'];
		}
		foreach ( self::moderators() as $e ) {
			if ( ! isset( $out[ $e ] ) ) {
				$p         = self::prefs( $e );
				$out[ $e ] = ! empty( $p['off'] ) ? 'off' : $p['team_digest'];
			}
		}
		return $out;
	}

	/**
	 * Send team digests.
	 *
	 * @param string      $freq daily or weekly.
	 * @param string|null $only Only to this address (tests).
	 * @return int Sent.
	 */
	public static function send_team_digests( $freq, $only = null ) {
		if ( ! self::enabled( 'digest_team' ) ) {
			return 0;
		}
		$recipients = array();
		foreach ( self::team() as $email => $want ) {
			if ( null !== $only ? $email === $only : $want === $freq ) {
				$recipients[] = $email;
			}
		}
		if ( ! $recipients ) {
			return 0;
		}
		$data = self::team_data( 'weekly' === $freq ? 7 : 1 );
		$sent = 0;
		foreach ( $recipients as $email ) {
			$vars             = self::base_vars( $email );
			$vars['{count}']  = esc_html( number_format_i18n( $data['new'] ) );
			$vars['{period}'] = esc_html( self::period_label( $freq ) );
			$vars['{digest}'] = self::partial( 'email-team-digest.php', array( 'data' => $data ) );
			if ( self::send_type( 'digest_team', $email, $vars, 'digest_team' ) ) {
				++$sent;
			}
		}
		return $sent;
	}

	/**
	 * Numbers for the team digest.
	 *
	 * @param int $days Period.
	 * @return array
	 */
	public static function team_data( $days ) {
		global $wpdb;
		$since = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT comment_approved AS s, COUNT(*) AS n FROM {$wpdb->comments} WHERE comment_date_gmt >= %s AND comment_type IN ('', 'comment') GROUP BY comment_approved", $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Counts for a digest.
		$by    = array();
		foreach ( (array) $rows as $r ) {
			$by[ $r->s ] = (int) $r->n;
		}
		$top     = $wpdb->get_results( $wpdb->prepare( "SELECT comment_post_ID AS id, COUNT(*) AS n FROM {$wpdb->comments} WHERE comment_date_gmt >= %s AND comment_approved = '1' AND comment_type IN ('', 'comment') GROUP BY comment_post_ID ORDER BY n DESC LIMIT 5", $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Counts for a digest.
		$reports = 0;
		if ( self::has_table( 'reports' ) ) {
			$reports = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE created >= %s', self::table( 'reports' ), $since ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
		}
		$questions = ( class_exists( 'LKDP_Intelligence' ) && method_exists( 'LKDP_Intelligence', 'unanswered_count' ) ) ? (int) LKDP_Intelligence::unanswered_count() : null;
		$counts    = wp_count_comments();
		$top_posts = array();
		foreach ( (array) $top as $t ) {
			$top_posts[] = array(
				'title' => get_the_title( (int) $t->id ),
				'link'  => get_permalink( (int) $t->id ),
				'count' => (int) $t->n,
			);
		}
		return array(
			'new'       => array_sum( $by ),
			'approved'  => isset( $by['1'] ) ? $by['1'] : 0,
			'spam'      => isset( $by['spam'] ) ? $by['spam'] : 0,
			'pending'   => (int) $counts->moderated,
			'reports'   => $reports,
			'questions' => $questions,
			'top'       => $top_posts,
			'link'      => self::moderation_url(),
			'insights'  => class_exists( 'LKDP_Intelligence' ) ? admin_url( 'admin.php?page=lekhana-insights-comments&tab=questions' ) : '',
		);
	}

	/* ------------------------------------------------------------------ *
	 * Front end: preferences and unsubscribe pages
	 * ------------------------------------------------------------------ */

	/**
	 * Handle ?lkdp_notify=prefs|unsub.
	 */
	public static function front() {
		if ( ! isset( $_GET[ self::QUERY_VAR ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed links are checked below.
			return;
		}
		$action = sanitize_key( wp_unslash( $_GET[ self::QUERY_VAR ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed links are checked below.
		$e      = isset( $_GET['e'] ) ? self::dec( sanitize_text_field( wp_unslash( $_GET['e'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed links are checked below.
		$t      = isset( $_GET['t'] ) ? sanitize_key( wp_unslash( $_GET['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed links are checked below.
		$k      = isset( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed links are checked below.
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		nocache_headers();

		$state = array(
			'action'  => $action,
			'email'   => '',
			'message' => '',
			'error'   => '',
			'what'    => $k,
		);
		$user  = wp_get_current_user();
		if ( '' !== $e && '' !== $t ) {
			$purpose = 'unsub' === $action ? 'unsub|' . $k : 'prefs';
			if ( hash_equals( self::token( $e, $purpose ), $t ) ) {
				$state['email'] = $e;
			} else {
				$state['error'] = __( 'This link is not valid any more. Ask for a new one below.', 'lekhana-discussion-pro' );
				$state['action'] = 'prefs';
			}
		} elseif ( $user->exists() ) {
			$state['email'] = strtolower( $user->user_email );
		}

		$is_post = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
		if ( $is_post ) {
			$one_click = isset( $_POST['List-Unsubscribe'] ) && 'One-Click' === sanitize_text_field( wp_unslash( $_POST['List-Unsubscribe'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- RFC 8058 one-click unsubscribe; the signed link is the proof.
			if ( 'unsub' === $state['action'] && '' !== $state['email'] && ( $one_click || self::verify_form() ) ) {
				$state['message'] = self::unsubscribe( $state['email'], $k );
				if ( $one_click ) {
					status_header( 200 );
					echo esc_html( $state['message'] );
					exit;
				}
				$state['action'] = 'unsub_done';
			} elseif ( 'prefs' === $state['action'] && '' !== $state['email'] && self::verify_form() ) {
				$in = isset( $_POST['lkdp_prefs'] ) && is_array( $_POST['lkdp_prefs'] ) ? map_deep( wp_unslash( $_POST['lkdp_prefs'] ), 'sanitize_key' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in verify_form(); sanitized by map_deep.
				$p  = self::clean_prefs( $in );
				if ( ! self::is_team( $state['email'] ) ) {
					$old = self::prefs( $state['email'] );
					foreach ( array( 'post_author', 'moderation', 'report', 'team_digest' ) as $team_key ) {
						$p[ $team_key ] = $old[ $team_key ];
					}
				}
				self::save_prefs( $state['email'], $p );
				$state['message'] = __( 'Saved. Your email choices are updated.', 'lekhana-discussion-pro' );
				if ( isset( $_POST['lkdp_unfollow'] ) && is_array( $_POST['lkdp_unfollow'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in verify_form().
					foreach ( array_map( 'absint', wp_unslash( $_POST['lkdp_unfollow'] ) ) as $sid ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in verify_form().
						self::remove_subscription( $state['email'], $sid );
					}
				}
			} elseif ( 'link' === ( isset( $_POST['lkdp_do'] ) ? sanitize_key( wp_unslash( $_POST['lkdp_do'] ) ) : '' ) && self::verify_form() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in verify_form().
				$ask = isset( $_POST['lkdp_email'] ) ? sanitize_email( wp_unslash( $_POST['lkdp_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in verify_form().
				self::send_link( $ask );
				$state['message'] = __( 'If this address is known here, a link to your email settings is on its way. Check your inbox.', 'lekhana-discussion-pro' );
				$state['error']   = '';
			}
		}

		wp_enqueue_style( 'lkdp-notify-front', LKDP_URL . 'assets/css/notify-front.css', array(), lkdp_asset_version( 'assets/css/notify-front.css' ) );
		$render = static function () use ( $state ) {
			return self::page_html( $state );
		};
		if ( class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'page' ) ) {
			Lekhana_Render::page( $render );
		} else {
			self::fallback_page( $render );
		}
		exit;
	}

	/**
	 * Check the form nonce.
	 *
	 * @return bool
	 */
	private static function verify_form() {
		return isset( $_POST['_lkdp_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_lkdp_nonce'] ) ), 'lkdp_notify_front' );
	}

	/**
	 * Is this address someone on the team?
	 *
	 * @param string $email Email.
	 * @return bool
	 */
	public static function is_team( $email ) {
		$u = get_user_by( 'email', $email );
		return ( $u && ( user_can( $u, 'moderate_comments' ) || user_can( $u, 'edit_posts' ) ) ) || in_array( strtolower( $email ), self::moderators(), true );
	}

	/**
	 * Email a signed settings link to an address that commented here (rate limited).
	 *
	 * @param string $email Email.
	 */
	private static function send_link( $email ) {
		if ( ! is_email( $email ) ) {
			return;
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'lkdp_link_' . md5( strtolower( $email ) . '|' . $ip );
		if ( get_transient( $key ) ) {
			return;
		}
		set_transient( $key, 1, 10 * MINUTE_IN_SECONDS );
		$known = get_user_by( 'email', $email ) || get_comments(
			array(
				'author_email' => $email,
				'number'       => 1,
				'count'        => true,
				'status'       => 'all',
			)
		);
		if ( ! $known ) {
			return;
		}
		$url = self::prefs_url( $email );
		/* translators: %s: site name. */
		$subject = sprintf( __( 'Your email settings for %s', 'lekhana-discussion-pro' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$body    = '<p>' . esc_html__( 'Someone (hopefully you) asked for a link to change which emails you get about comments.', 'lekhana-discussion-pro' ) . '</p><p><a class="lkdp-button" href="' . esc_url( $url ) . '">' . esc_html__( 'Open my email settings', 'lekhana-discussion-pro' ) . '</a></p><p class="lkdp-muted">' . esc_html__( 'If you did not ask for this, you can ignore this email.', 'lekhana-discussion-pro' ) . '</p>';
		self::mail( $email, $subject, $body, array( 'type' => 'settings_link' ) );
	}

	/**
	 * Unsubscribe.
	 *
	 * @param string $email Email.
	 * @param string $what  Type, "sub:<id>" or "all".
	 * @return string Message.
	 */
	public static function unsubscribe( $email, $what ) {
		$p = self::prefs( $email );
		if ( 0 === strpos( $what, 'sub:' ) ) {
			$title = self::remove_subscription( $email, (int) substr( $what, 4 ) );
			/* translators: %s: article title. */
			return '' !== $title ? sprintf( __( 'Done. You no longer follow the discussion on "%s".', 'lekhana-discussion-pro' ), $title ) : __( 'Done. You no longer follow this discussion.', 'lekhana-discussion-pro' );
		}
		if ( 'all' === $what ) {
			$p['off'] = 1;
		} elseif ( 'digest_subscriber' === $what ) {
			$p['subscriber'] = 'off';
		} elseif ( 'digest_team' === $what ) {
			$p['team_digest'] = 'off';
		} elseif ( isset( $p[ $what ] ) ) {
			$p[ $what ] = 0;
		}
		self::save_prefs( $email, $p );
		$types = self::types();
		/* translators: %s: kind of email. */
		return isset( $types[ $what ] ) ? sprintf( __( 'Done. You will not get "%s" emails any more.', 'lekhana-discussion-pro' ), $types[ $what ]['label'] ) : __( 'Done. You will not get any more emails about comments from us.', 'lekhana-discussion-pro' );
	}

	/**
	 * Remove one follow of this address.
	 *
	 * @param string $email Email.
	 * @param int    $id    Subscription.
	 * @return string Article title ('' when not found).
	 */
	public static function remove_subscription( $email, $id ) {
		global $wpdb;
		if ( ! self::has_table( 'subs' ) || ! $id ) {
			return '';
		}
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT id, email, post_id, root_id FROM %i WHERE id = %d', self::table( 'subs' ), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
		if ( ! $row || strtolower( $row->email ) !== strtolower( $email ) ) {
			return '';
		}
		if ( class_exists( 'LKDP_Subscriptions' ) && method_exists( 'LKDP_Subscriptions', 'remove' ) ) {
			LKDP_Subscriptions::remove( (int) $row->post_id, (int) $row->root_id, $row->email );
		}
		$wpdb->delete( self::table( 'subs' ), array( 'id' => (int) $row->id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
		return get_the_title( (int) $row->post_id );
	}

	/**
	 * Follows of an address.
	 *
	 * @param string $email Email.
	 * @return object[]
	 */
	public static function follows( $email ) {
		global $wpdb;
		if ( ! self::has_table( 'subs' ) ) {
			return array();
		}
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, post_id, root_id FROM %i WHERE email = %s AND confirmed = 1 ORDER BY id DESC LIMIT 100', self::table( 'subs' ), $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own table.
	}

	/**
	 * Page body for preferences / unsubscribe.
	 *
	 * @param array $state action, email, message, error, what.
	 * @return string
	 */
	public static function page_html( $state ) {
		wp_enqueue_style( 'lkdp-notify-front', LKDP_URL . 'assets/css/notify-front.css', array(), lkdp_asset_version( 'assets/css/notify-front.css' ) );
		$self = remove_query_arg( 'one_click' );
		ob_start();
		echo '<div class="lkdp-np">';
		echo '<h1 class="lkdp-np__title">' . esc_html__( 'Email settings', 'lekhana-discussion-pro' ) . '</h1>';
		if ( '' !== $state['error'] ) {
			echo '<p class="lkdp-np__msg lkdp-np__msg--bad" role="alert">' . esc_html( $state['error'] ) . '</p>';
		}
		if ( '' !== $state['message'] ) {
			echo '<p class="lkdp-np__msg" role="status">' . esc_html( $state['message'] ) . '</p>';
		}
		if ( '' === $state['email'] ) {
			?>
			<p><?php esc_html_e( 'Enter the email address you use for comments. We will send you a link to choose which emails you get.', 'lekhana-discussion-pro' ); ?></p>
			<form method="post" action="<?php echo esc_url( add_query_arg( self::QUERY_VAR, 'prefs', home_url( '/' ) ) ); ?>" class="lkdp-np__form">
				<?php wp_nonce_field( 'lkdp_notify_front', '_lkdp_nonce' ); ?>
				<input type="hidden" name="lkdp_do" value="link" />
				<label for="lkdp-np-email"><?php esc_html_e( 'Email address', 'lekhana-discussion-pro' ); ?></label>
				<input id="lkdp-np-email" type="email" name="lkdp_email" required autocomplete="email" />
				<button type="submit"><?php esc_html_e( 'Send me the link', 'lekhana-discussion-pro' ); ?></button>
			</form>
			<?php
		} elseif ( 'unsub' === $state['action'] ) {
			$types = self::types();
			$what  = $state['what'];
			if ( 0 === strpos( $what, 'sub:' ) ) {
				$label = __( 'Stop following this discussion?', 'lekhana-discussion-pro' );
			} elseif ( 'all' === $what ) {
				$label = __( 'Stop all emails about comments?', 'lekhana-discussion-pro' );
			} else {
				/* translators: %s: kind of email. */
				$label = sprintf( __( 'Stop "%s" emails?', 'lekhana-discussion-pro' ), isset( $types[ $what ] ) ? $types[ $what ]['label'] : $what );
			}
			?>
			<p><strong><?php echo esc_html( $label ); ?></strong></p>
			<p class="lkdp-np__muted"><?php echo esc_html( self::mask( $state['email'] ) ); ?></p>
			<form method="post" action="<?php echo esc_url( $self ); ?>" class="lkdp-np__form">
				<?php wp_nonce_field( 'lkdp_notify_front', '_lkdp_nonce' ); ?>
				<button type="submit"><?php esc_html_e( 'Yes, unsubscribe', 'lekhana-discussion-pro' ); ?></button>
			</form>
			<p><a href="<?php echo esc_url( self::prefs_url( $state['email'] ) ); ?>"><?php esc_html_e( 'Or choose exactly which emails you get', 'lekhana-discussion-pro' ); ?></a></p>
			<?php
		} elseif ( 'unsub_done' === $state['action'] ) {
			?>
			<p><a href="<?php echo esc_url( self::prefs_url( $state['email'] ) ); ?>"><?php esc_html_e( 'Change your other email settings', 'lekhana-discussion-pro' ); ?></a></p>
			<?php
		} else {
			self::prefs_form( $state['email'], self::prefs_url( $state['email'] ) );
		}
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Mask an email for display.
	 *
	 * @param string $email Email.
	 * @return string
	 */
	private static function mask( $email ) {
		$parts = explode( '@', $email );
		if ( 2 !== count( $parts ) ) {
			return $email;
		}
		return substr( $parts[0], 0, 2 ) . str_repeat( '•', max( 1, strlen( $parts[0] ) - 2 ) ) . '@' . $parts[1];
	}

	/**
	 * The preferences form (front end).
	 *
	 * @param string $email  Email.
	 * @param string $action Form address.
	 */
	private static function prefs_form( $email, $action ) {
		$p       = self::prefs( $email );
		$team    = self::is_team( $email );
		$follows = self::follows( $email );
		?>
		<p class="lkdp-np__muted">
			<?php
			/* translators: %s: masked email address. */
			echo esc_html( sprintf( __( 'Settings for %s', 'lekhana-discussion-pro' ), self::mask( $email ) ) );
			?>
		</p>
		<form method="post" action="<?php echo esc_url( $action ); ?>" class="lkdp-np__form">
			<?php wp_nonce_field( 'lkdp_notify_front', '_lkdp_nonce' ); ?>
			<?php self::prefs_fields( $p, $team, 'lkdp_prefs' ); ?>
			<?php if ( $follows ) : ?>
				<fieldset>
					<legend><?php esc_html_e( 'Discussions you follow', 'lekhana-discussion-pro' ); ?></legend>
					<?php foreach ( $follows as $f ) : ?>
						<label class="lkdp-np__check">
							<input type="checkbox" name="lkdp_unfollow[]" value="<?php echo esc_attr( $f->id ); ?>" />
							<?php
							/* translators: %s: article title. */
							echo esc_html( sprintf( $f->root_id ? __( 'Stop following a thread on "%s"', 'lekhana-discussion-pro' ) : __( 'Stop following "%s"', 'lekhana-discussion-pro' ), get_the_title( (int) $f->post_id ) ) );
							?>
						</label>
					<?php endforeach; ?>
				</fieldset>
			<?php endif; ?>
			<button type="submit"><?php esc_html_e( 'Save my choices', 'lekhana-discussion-pro' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Preference fields (shared by the front-end page and the profile screen).
	 *
	 * @param array  $p    Preferences.
	 * @param bool   $team Show team emails.
	 * @param string $name Field name prefix.
	 */
	public static function prefs_fields( $p, $team, $name ) {
		$types = self::types();
		$freqs = array(
			'instant' => __( 'Right away, one email per comment', 'lekhana-discussion-pro' ),
			'daily'   => __( 'One email a day', 'lekhana-discussion-pro' ),
			'weekly'  => __( 'One email a week', 'lekhana-discussion-pro' ),
			'off'     => __( 'Never', 'lekhana-discussion-pro' ),
		);
		?>
		<fieldset>
			<legend><?php esc_html_e( 'Email me when', 'lekhana-discussion-pro' ); ?></legend>
			<?php foreach ( array( 'reply', 'mention', 'approved' ) as $k ) : ?>
				<label class="lkdp-np__check"><input type="checkbox" name="<?php echo esc_attr( $name . '[' . $k . ']' ); ?>" value="1" <?php checked( ! empty( $p[ $k ] ) ); ?> /> <?php echo esc_html( $types[ $k ]['label'] ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<fieldset>
			<legend><?php esc_html_e( 'New comments in discussions I follow', 'lekhana-discussion-pro' ); ?></legend>
			<?php foreach ( $freqs as $k => $label ) : ?>
				<label class="lkdp-np__check"><input type="radio" name="<?php echo esc_attr( $name . '[subscriber]' ); ?>" value="<?php echo esc_attr( $k ); ?>" <?php checked( $p['subscriber'], $k ); ?> /> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<?php if ( $team ) : ?>
			<fieldset>
				<legend><?php esc_html_e( 'Team emails', 'lekhana-discussion-pro' ); ?></legend>
				<?php foreach ( array( 'post_author', 'moderation', 'report' ) as $k ) : ?>
					<label class="lkdp-np__check"><input type="checkbox" name="<?php echo esc_attr( $name . '[' . $k . ']' ); ?>" value="1" <?php checked( ! empty( $p[ $k ] ) ); ?> /> <?php echo esc_html( $types[ $k ]['label'] ); ?></label>
				<?php endforeach; ?>
				<p class="lkdp-np__label"><?php esc_html_e( 'Team digest', 'lekhana-discussion-pro' ); ?></p>
				<?php foreach ( array( 'daily', 'weekly', 'off' ) as $k ) : ?>
					<label class="lkdp-np__check"><input type="radio" name="<?php echo esc_attr( $name . '[team_digest]' ); ?>" value="<?php echo esc_attr( $k ); ?>" <?php checked( $p['team_digest'], $k ); ?> /> <?php echo esc_html( $freqs[ $k ] ); ?></label>
				<?php endforeach; ?>
			</fieldset>
		<?php endif; ?>
		<fieldset>
			<legend><?php esc_html_e( 'Everything', 'lekhana-discussion-pro' ); ?></legend>
			<label class="lkdp-np__check"><input type="checkbox" name="<?php echo esc_attr( $name . '[off]' ); ?>" value="1" <?php checked( ! empty( $p['off'] ) ); ?> /> <?php esc_html_e( 'Stop all emails about comments', 'lekhana-discussion-pro' ); ?></label>
		</fieldset>
		<?php
	}

	/**
	 * Minimal page when the free plugin's page renderer is missing.
	 *
	 * @param callable $render Returns the body HTML.
	 */
	private static function fallback_page( $render ) {
		$html = call_user_func( $render );
		if ( wp_is_block_theme() ) {
			$header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
			$footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
			?>
			<!DOCTYPE html>
			<html <?php language_attributes(); ?>>
			<head><meta charset="<?php bloginfo( 'charset' ); ?>" /><meta name="viewport" content="width=device-width, initial-scale=1" /><?php wp_head(); ?></head>
			<body <?php body_class(); ?>><?php wp_body_open(); ?>
			<div class="wp-site-blocks">
			<?php
			echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme template part.
			echo '<main class="wp-block-group">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
			echo $footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme template part.
			?>
			</div><?php wp_footer(); ?></body></html>
			<?php
			return;
		}
		get_header();
		echo '<main id="primary" class="site-main">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while built.
		get_footer();
	}

	/**
	 * Link under the comment form.
	 */
	public static function comment_form_link() {
		$s = self::settings();
		if ( empty( $s['form_link'] ) ) {
			return;
		}
		$user = wp_get_current_user();
		$url  = $user->exists() ? self::prefs_url( $user->user_email ) : self::prefs_url();
		echo '<p class="lkdp-notify-link" style="font-size:.85em;opacity:.8;"><a href="' . esc_url( $url ) . '" rel="nofollow">' . esc_html__( 'Email notification settings', 'lekhana-discussion-pro' ) . '</a></p>';
	}

	/**
	 * [lkdp_notification_settings] – the settings form for logged-in users, a link form for others.
	 *
	 * @return string
	 */
	public static function shortcode() {
		$user = wp_get_current_user();
		$url  = $user->exists() ? self::prefs_url( $user->user_email ) : self::prefs_url();
		return '<a class="lkdp-notify-link" href="' . esc_url( $url ) . '" rel="nofollow">' . esc_html__( 'Email notification settings', 'lekhana-discussion-pro' ) . '</a>';
	}

	/* ------------------------------------------------------------------ *
	 * Profile screen
	 * ------------------------------------------------------------------ */

	/**
	 * Section on the profile screen.
	 *
	 * @param WP_User $user User.
	 */
	public static function profile( $user ) {
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}
		$p    = self::prefs( $user->user_email );
		$team = user_can( $user, 'moderate_comments' ) || user_can( $user, 'edit_posts' );
		?>
		<h2 id="lkdp-notify"><?php esc_html_e( 'Comment emails', 'lekhana-discussion-pro' ); ?></h2>
		<table class="form-table" role="presentation"><tr><th scope="row"><?php esc_html_e( 'Which emails to get', 'lekhana-discussion-pro' ); ?></th><td class="lkdp-profile-prefs">
			<?php self::prefs_fields( $p, $team, 'lkdp_prefs' ); ?>
		</td></tr></table>
		<style>.lkdp-profile-prefs fieldset{margin:0 0 12px}.lkdp-profile-prefs legend{font-weight:600;margin-bottom:4px}.lkdp-np__check{display:block;margin:3px 0}.lkdp-np__label{margin:8px 0 2px;font-weight:600}</style>
		<?php
	}

	/**
	 * Save the profile section (core has checked its nonce already).
	 *
	 * @param int $user_id User.
	 */
	public static function profile_save( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['lkdp_prefs'] ) || ! is_array( $_POST['lkdp_prefs'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core verified the profile nonce.
			return;
		}
		check_admin_referer( 'update-user_' . $user_id );
		$in = map_deep( wp_unslash( $_POST['lkdp_prefs'] ), 'sanitize_key' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep.
		update_user_meta( $user_id, self::USER_META, self::clean_prefs( $in ) );
	}

	/* ------------------------------------------------------------------ *
	 * Admin screen
	 * ------------------------------------------------------------------ */

	/**
	 * Register the screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-notifications', __( 'Notifications', 'lekhana-discussion-pro' ), __( 'Notifications', 'lekhana-discussion-pro' ), 'manage_options', array( __CLASS__, 'page' ), 58 );
	}

	/**
	 * Scripts and styles of the screen.
	 */
	public static function assets() {
		if ( ! Lekhana_Admin::is_screen( array( 'lekhana-notifications' ) ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'lkdp-notify-admin', LKDP_URL . 'assets/css/notify-admin.css', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/css/notify-admin.css' ) );
		wp_enqueue_script( 'lkdp-notify-admin', LKDP_URL . 'assets/js/notify-admin.js', array( 'lekhana-admin' ), lkdp_asset_version( 'assets/js/notify-admin.js' ), true );
		wp_localize_script(
			'lkdp-notify-admin',
			'lkdpNotify',
			array(
				'rest' => esc_url_raw( rest_url( 'lkdp/v1/notify/' ) ),
				'i18n' => array(
					'sent'    => __( 'Test email sent to your address.', 'lekhana-discussion-pro' ),
					'failed'  => __( 'The email could not be sent. Check your site\'s email setup.', 'lekhana-discussion-pro' ),
					'reset'   => __( 'Put back the default text for this email?', 'lekhana-discussion-pro' ),
					'choose'  => __( 'Choose a logo', 'lekhana-discussion-pro' ),
					'digests' => __( 'Digests sent:', 'lekhana-discussion-pro' ),
				),
			)
		);
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'emails'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the tab.
		$tabs = array(
			'emails'  => __( 'Emails', 'lekhana-discussion-pro' ),
			'digests' => __( 'Digests', 'lekhana-discussion-pro' ),
			'setup'   => __( 'Sender and team', 'lekhana-discussion-pro' ),
			'log'     => __( 'Sent emails', 'lekhana-discussion-pro' ),
		);
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'emails';
		$s    = self::settings();
		?>
		<div class="wrap lekhana-wrap lkdp-notify">
			<?php Lekhana_Admin::header( __( 'Notifications', 'lekhana-discussion-pro' ), __( 'Choose which emails go out about comments, and how they read.', 'lekhana-discussion-pro' ) ); ?>
			<?php if ( ! self::has_table( 'queue' ) ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'The Discussion Pro tables are not ready yet. Deactivate and activate Discussion Pro once to create them.', 'lekhana-discussion-pro' ); ?></p></div>
			<?php endif; ?>
			<nav class="lekhana-tabs" aria-label="<?php esc_attr_e( 'Notification sections', 'lekhana-discussion-pro' ); ?>">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'tab', $k, admin_url( 'admin.php?page=lekhana-notifications' ) ) ); ?>" class="<?php echo $k === $tab ? 'is-active' : ''; ?>" <?php echo $k === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			if ( 'log' === $tab ) {
				self::tab_log();
			} else {
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'lkdp_notify_save' ); ?>
					<input type="hidden" name="action" value="lkdp_notify_save" />
					<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>" />
					<?php
					if ( 'digests' === $tab ) {
						self::tab_digests( $s );
					} elseif ( 'setup' === $tab ) {
						self::tab_setup( $s );
					} else {
						self::tab_emails( $s );
					}
					?>
					<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save changes', 'lekhana-discussion-pro' ); ?></button></p>
				</form>
				<?php
			}
			?>
			<div class="lekhana-modal" id="lkdp-notify-preview" aria-hidden="true">
				<div class="lekhana-modal__box" role="dialog" aria-modal="true" aria-labelledby="lkdp-notify-preview-title">
					<div class="lekhana-modal__head"><h2 id="lkdp-notify-preview-title"><?php esc_html_e( 'Preview', 'lekhana-discussion-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-discussion-pro' ); ?>">&times;</button></div>
					<div class="lekhana-modal__body">
						<p class="lkdp-notify__subject"><strong><?php esc_html_e( 'Subject:', 'lekhana-discussion-pro' ); ?></strong> <span></span></p>
						<iframe title="<?php esc_attr_e( 'Email preview', 'lekhana-discussion-pro' ); ?>" class="lkdp-notify__frame" sandbox=""></iframe>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Emails tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_emails( $s ) {
		$types = self::types();
		?>
		<p class="lekhana-help"><?php esc_html_e( 'Switch each email on or off, and change its words if you like. Click a placeholder to add it where your cursor is. Readers can always unsubscribe with one click.', 'lekhana-discussion-pro' ); ?></p>
		<?php foreach ( $types as $key => $t ) : ?>
			<?php
			$saved = $s['types'][ $key ];
			$tpl   = self::template( $key );
			?>
			<details class="lekhana-card lkdp-notify__type" data-type="<?php echo esc_attr( $key ); ?>">
				<summary>
					<span class="lkdp-notify__name"><?php echo esc_html( $t['label'] ); ?></span>
					<span class="lekhana-badge <?php echo 'team' === $t['audience'] ? 'lekhana-badge--brand' : ''; ?>"><?php echo 'team' === $t['audience'] ? esc_html__( 'Team', 'lekhana-discussion-pro' ) : esc_html__( 'Readers', 'lekhana-discussion-pro' ); ?></span>
					<span class="lekhana-badge <?php echo $tpl['on'] ? 'lekhana-badge--ok' : ''; ?>"><?php echo $tpl['on'] ? esc_html__( 'On', 'lekhana-discussion-pro' ) : esc_html__( 'Off', 'lekhana-discussion-pro' ); ?></span>
					<span class="lkdp-notify__desc"><?php echo esc_html( $t['desc'] ); ?></span>
				</summary>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Send this email', 'lekhana-discussion-pro' ); ?></span>
					<label><input type="checkbox" name="lkdp_notify[types][<?php echo esc_attr( $key ); ?>][on]" value="1" <?php checked( ! empty( $saved['on'] ) ); ?> /> <?php esc_html_e( 'Yes', 'lekhana-discussion-pro' ); ?></label>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-subj-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Subject', 'lekhana-discussion-pro' ); ?></label>
					<input id="lkdp-subj-<?php echo esc_attr( $key ); ?>" type="text" class="large-text lkdp-notify__subj" name="lkdp_notify[types][<?php echo esc_attr( $key ); ?>][subject]" value="<?php echo esc_attr( $tpl['subject'] ); ?>" data-default="<?php echo esc_attr( $t['subject'] ); ?>" />
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-body-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Message', 'lekhana-discussion-pro' ); ?></label>
					<div>
						<textarea id="lkdp-body-<?php echo esc_attr( $key ); ?>" rows="8" class="large-text code lkdp-notify__body" name="lkdp_notify[types][<?php echo esc_attr( $key ); ?>][body]" data-default="<?php echo esc_attr( $t['body'] ); ?>"><?php echo esc_textarea( $tpl['body'] ); ?></textarea>
						<p class="lekhana-help"><?php esc_html_e( 'Simple HTML is fine: paragraphs, links, bold. A link with class="lkdp-button" shows as a button.', 'lekhana-discussion-pro' ); ?></p>
						<div class="lkdp-notify__chips" aria-label="<?php esc_attr_e( 'Placeholders', 'lekhana-discussion-pro' ); ?>">
							<?php foreach ( self::placeholders() as $ph => $what ) : ?>
								<button type="button" class="lkdp-chip" data-insert="<?php echo esc_attr( $ph ); ?>" title="<?php echo esc_attr( $what ); ?>"><?php echo esc_html( $ph ); ?></button>
							<?php endforeach; ?>
						</div>
						<div class="lekhana-row lkdp-notify__actions">
							<button type="button" class="button" data-lkdp-preview><?php esc_html_e( 'Preview', 'lekhana-discussion-pro' ); ?></button>
							<button type="button" class="button" data-lkdp-test><?php esc_html_e( 'Send me a test', 'lekhana-discussion-pro' ); ?></button>
							<button type="button" class="button-link" data-lkdp-reset><?php esc_html_e( 'Use the default text', 'lekhana-discussion-pro' ); ?></button>
						</div>
					</div>
				</div>
			</details>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Digests tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_digests( $s ) {
		global $wpdb;
		$counts = array(
			'email'         => 0,
			'digest_daily'  => 0,
			'digest_weekly' => 0,
		);
		if ( self::has_table( 'queue' ) ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT kind, COUNT(*) AS n FROM %i WHERE sent = 0 GROUP BY kind', self::table( 'queue' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Our own queue.
			foreach ( (array) $rows as $r ) {
				$counts[ $r->kind ] = (int) $r->n;
			}
		}
		$state = get_option( self::STATE, array() );
		$days  = array(
			0 => __( 'Sunday', 'lekhana-discussion-pro' ),
			1 => __( 'Monday', 'lekhana-discussion-pro' ),
			2 => __( 'Tuesday', 'lekhana-discussion-pro' ),
			3 => __( 'Wednesday', 'lekhana-discussion-pro' ),
			4 => __( 'Thursday', 'lekhana-discussion-pro' ),
			5 => __( 'Friday', 'lekhana-discussion-pro' ),
			6 => __( 'Saturday', 'lekhana-discussion-pro' ),
		);
		?>
		<div class="lekhana-grid lekhana-grid--4 lkdp-notify__stats">
			<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Emails waiting', 'lekhana-discussion-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( $counts['email'] ) ); ?></div><div class="lekhana-stat__note"><?php esc_html_e( 'Sent within a few minutes', 'lekhana-discussion-pro' ); ?></div></div>
			<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'For the daily digest', 'lekhana-discussion-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( $counts['digest_daily'] ) ); ?></div><div class="lekhana-stat__note"><?php echo esc_html( ! empty( $state['daily'] ) ? sprintf( /* translators: %s: date. */ __( 'Last sent %s', 'lekhana-discussion-pro' ), $state['daily'] ) : __( 'Not sent yet', 'lekhana-discussion-pro' ) ); ?></div></div>
			<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'For the weekly digest', 'lekhana-discussion-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( $counts['digest_weekly'] ) ); ?></div><div class="lekhana-stat__note"><?php echo esc_html( ! empty( $state['weekly'] ) ? sprintf( /* translators: %s: date. */ __( 'Last sent %s', 'lekhana-discussion-pro' ), $state['weekly'] ) : __( 'Not sent yet', 'lekhana-discussion-pro' ) ); ?></div></div>
			<div class="lekhana-stat"><div class="lekhana-stat__label"><?php esc_html_e( 'Team members', 'lekhana-discussion-pro' ); ?></div><div class="lekhana-stat__value"><?php echo esc_html( number_format_i18n( count( array_filter( self::team(), static function ( $v ) { return 'off' !== $v; } ) ) ) ); ?></div><div class="lekhana-stat__note"><?php esc_html_e( 'Getting a team digest', 'lekhana-discussion-pro' ); ?></div></div>
		</div>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'When digests go out', 'lekhana-discussion-pro' ); ?></h2>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-digest-hour"><?php esc_html_e( 'Time of day', 'lekhana-discussion-pro' ); ?></label>
				<div>
					<select id="lkdp-digest-hour" name="lkdp_notify[digest_hour]">
						<?php for ( $h = 0; $h < 24; $h++ ) : ?>
							<option value="<?php echo esc_attr( $h ); ?>" <?php selected( (int) $s['digest_hour'], $h ); ?>><?php echo esc_html( sprintf( '%02d:00', $h ) ); ?></option>
						<?php endfor; ?>
					</select>
					<p class="lekhana-help"><?php esc_html_e( 'In your site\'s time zone (Settings › General). Sent within the hour after this time.', 'lekhana-discussion-pro' ); ?></p>
				</div>
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-digest-day"><?php esc_html_e( 'Weekly digests go out on', 'lekhana-discussion-pro' ); ?></label>
				<select id="lkdp-digest-day" name="lkdp_notify[digest_day]">
					<?php foreach ( $days as $d => $label ) : ?>
						<option value="<?php echo esc_attr( $d ); ?>" <?php selected( (int) $s['digest_day'], $d ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-sub-default"><?php esc_html_e( 'Followers get new comments', 'lekhana-discussion-pro' ); ?></label>
				<div>
					<select id="lkdp-sub-default" name="lkdp_notify[sub_default]">
						<option value="instant" <?php selected( $s['sub_default'], 'instant' ); ?>><?php esc_html_e( 'Right away', 'lekhana-discussion-pro' ); ?></option>
						<option value="daily" <?php selected( $s['sub_default'], 'daily' ); ?>><?php esc_html_e( 'In a daily digest', 'lekhana-discussion-pro' ); ?></option>
						<option value="weekly" <?php selected( $s['sub_default'], 'weekly' ); ?>><?php esc_html_e( 'In a weekly digest', 'lekhana-discussion-pro' ); ?></option>
					</select>
					<p class="lekhana-help"><?php esc_html_e( 'The starting choice. Each reader can change it in their email settings.', 'lekhana-discussion-pro' ); ?></p>
				</div>
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-team-default"><?php esc_html_e( 'Team digest by default', 'lekhana-discussion-pro' ); ?></label>
				<select id="lkdp-team-default" name="lkdp_notify[team_default]">
					<option value="daily" <?php selected( $s['team_default'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'lekhana-discussion-pro' ); ?></option>
					<option value="weekly" <?php selected( $s['team_default'], 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'lekhana-discussion-pro' ); ?></option>
					<option value="off" <?php selected( $s['team_default'], 'off' ); ?>><?php esc_html_e( 'Off', 'lekhana-discussion-pro' ); ?></option>
				</select>
			</div>
		</div>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'Try it', 'lekhana-discussion-pro' ); ?></h2>
			<p class="lekhana-help"><?php esc_html_e( 'See the team digest in your inbox now, or send everything that is waiting without waiting for the scheduled time.', 'lekhana-discussion-pro' ); ?></p>
			<div class="lekhana-row">
				<button type="button" class="button" data-lkdp-team-test="daily"><?php esc_html_e( 'Send me today\'s team digest', 'lekhana-discussion-pro' ); ?></button>
				<button type="button" class="button" data-lkdp-team-test="weekly"><?php esc_html_e( 'Send me this week\'s team digest', 'lekhana-discussion-pro' ); ?></button>
				<button type="button" class="button" data-lkdp-run-digests><?php esc_html_e( 'Send all waiting digests now', 'lekhana-discussion-pro' ); ?></button>
			</div>
		</div>
		<?php
	}

	/**
	 * Sender and team tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_setup( $s ) {
		$roles = wp_roles()->get_names();
		$logo  = $s['logo'] ? wp_get_attachment_image_url( (int) $s['logo'], 'medium' ) : '';
		?>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'Sender', 'lekhana-discussion-pro' ); ?></h2>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-from-name"><?php esc_html_e( 'From name', 'lekhana-discussion-pro' ); ?></label>
				<input id="lkdp-from-name" type="text" class="regular-text" name="lkdp_notify[from_name]" value="<?php echo esc_attr( $s['from_name'] ); ?>" placeholder="<?php echo esc_attr( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); ?>" />
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-from-email"><?php esc_html_e( 'From email', 'lekhana-discussion-pro' ); ?></label>
				<div>
					<input id="lkdp-from-email" type="email" class="regular-text" name="lkdp_notify[from_email]" value="<?php echo esc_attr( $s['from_email'] ); ?>" />
					<p class="lekhana-help"><?php esc_html_e( 'Use an address at your own domain so emails don\'t land in spam. Leave empty to use WordPress\'s address (or your email plugin\'s).', 'lekhana-discussion-pro' ); ?></p>
				</div>
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-accent"><?php esc_html_e( 'Button and accent colour', 'lekhana-discussion-pro' ); ?></label>
				<input id="lkdp-accent" type="color" name="lkdp_notify[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>" />
			</div>
			<div class="lekhana-field">
				<span class="lekhana-label"><?php esc_html_e( 'Logo', 'lekhana-discussion-pro' ); ?></span>
				<div class="lkdp-notify__logo">
					<input type="hidden" name="lkdp_notify[logo]" value="<?php echo esc_attr( (int) $s['logo'] ); ?>" />
					<img src="<?php echo esc_url( $logo ? $logo : '' ); ?>" alt="" <?php echo $logo ? '' : 'hidden'; ?> />
					<button type="button" class="button" data-lkdp-logo><?php esc_html_e( 'Choose logo', 'lekhana-discussion-pro' ); ?></button>
					<button type="button" class="button-link" data-lkdp-logo-remove><?php esc_html_e( 'Remove', 'lekhana-discussion-pro' ); ?></button>
					<p class="lekhana-help"><?php esc_html_e( 'Shown at the top of every email. Without a logo, your site name is shown.', 'lekhana-discussion-pro' ); ?></p>
				</div>
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-footer"><?php esc_html_e( 'Footer text', 'lekhana-discussion-pro' ); ?></label>
				<div>
					<textarea id="lkdp-footer" name="lkdp_notify[footer]" rows="2" class="large-text"><?php echo esc_textarea( $s['footer'] ); ?></textarea>
					<p class="lekhana-help"><?php esc_html_e( 'For example your postal address. The unsubscribe and settings links are always added.', 'lekhana-discussion-pro' ); ?></p>
				</div>
			</div>
		</div>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'Moderators', 'lekhana-discussion-pro' ); ?></h2>
			<div class="lekhana-field">
				<span class="lekhana-label"><?php esc_html_e( 'Roles that get moderation and report emails', 'lekhana-discussion-pro' ); ?></span>
				<div class="lekhana-checks">
					<?php foreach ( $roles as $role => $name ) : ?>
						<label><input type="checkbox" name="lkdp_notify[moderator_roles][]" value="<?php echo esc_attr( $role ); ?>" <?php checked( in_array( $role, (array) $s['moderator_roles'], true ) ); ?> /> <?php echo esc_html( translate_user_role( $name ) ); ?></label>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-mod-mails"><?php esc_html_e( 'Also send them to', 'lekhana-discussion-pro' ); ?></label>
				<div>
					<textarea id="lkdp-mod-mails" name="lkdp_notify[moderator_mails]" rows="2" class="large-text" placeholder="moderator@example.com"><?php echo esc_textarea( $s['moderator_mails'] ); ?></textarea>
					<p class="lekhana-help"><?php esc_html_e( 'Email addresses, one per line or separated by commas.', 'lekhana-discussion-pro' ); ?></p>
				</div>
			</div>
			<div class="lekhana-field">
				<label class="lekhana-label" for="lkdp-mod-cap"><?php esc_html_e( 'At most', 'lekhana-discussion-pro' ); ?></label>
				<div><input id="lkdp-mod-cap" type="number" min="1" max="200" class="small-text" name="lkdp_notify[mod_cap]" value="<?php echo esc_attr( (int) $s['mod_cap'] ); ?>" /> <?php esc_html_e( 'moderation emails per person per hour (the rest wait in the dashboard)', 'lekhana-discussion-pro' ); ?></div>
			</div>
		</div>
		<div class="lekhana-card">
			<h2><?php esc_html_e( 'On your site', 'lekhana-discussion-pro' ); ?></h2>
			<div class="lekhana-field">
				<span class="lekhana-label"><?php esc_html_e( 'Settings link', 'lekhana-discussion-pro' ); ?></span>
				<div>
					<label><input type="checkbox" name="lkdp_notify[form_link]" value="1" <?php checked( ! empty( $s['form_link'] ) ); ?> /> <?php esc_html_e( 'Show an "Email notification settings" link under the comment form', 'lekhana-discussion-pro' ); ?></label>
					<p class="lekhana-help">
						<?php
						/* translators: %s: shortcode. */
						echo esc_html( sprintf( __( 'You can also place the link anywhere with the shortcode %s. Logged-in people find the same choices on their profile screen.', 'lekhana-discussion-pro' ), '[lkdp_notification_settings]' ) );
						?>
					</p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Log tab.
	 */
	private static function tab_log() {
		$log   = get_option( self::LOG, array() );
		$types = self::types();
		?>
		<div class="lekhana-card lekhana-card--flush">
			<?php if ( ! $log ) : ?>
				<div class="lekhana-empty"><span class="dashicons dashicons-email" aria-hidden="true"></span><p><?php esc_html_e( 'No emails sent yet.', 'lekhana-discussion-pro' ); ?></p></div>
			<?php else : ?>
				<div class="lkdp-notify__scroll">
				<table class="lekhana-table">
					<thead><tr><th scope="col"><?php esc_html_e( 'When', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Email', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'To', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Subject', 'lekhana-discussion-pro' ); ?></th><th scope="col"><?php esc_html_e( 'Result', 'lekhana-discussion-pro' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( (array) $log as $row ) : ?>
						<tr>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row['time'] ) ); ?></td>
							<td><?php echo esc_html( isset( $types[ $row['type'] ] ) ? $types[ $row['type'] ]['label'] : $row['type'] ); ?></td>
							<td><?php echo esc_html( $row['to'] ); ?></td>
							<td><?php echo esc_html( $row['subject'] ); ?></td>
							<td><?php echo $row['ok'] ? '<span class="lekhana-badge lekhana-badge--ok">' . esc_html__( 'Sent', 'lekhana-discussion-pro' ) . '</span>' : '<span class="lekhana-badge lekhana-badge--bad">' . esc_html__( 'Failed', 'lekhana-discussion-pro' ) . '</span>'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			<?php endif; ?>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lkdp_notify_queue_now' ); ?>
			<input type="hidden" name="action" value="lkdp_notify_queue_now" />
			<button type="submit" class="button"><?php esc_html_e( 'Send waiting emails now', 'lekhana-discussion-pro' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Save the screen.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		check_admin_referer( 'lkdp_notify_save' );
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'emails';
		$in  = isset( $_POST['lkdp_notify'] ) && is_array( $_POST['lkdp_notify'] ) ? wp_unslash( $_POST['lkdp_notify'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized below.
		$s   = get_option( self::OPTION, array() );
		$s   = is_array( $s ) ? $s : array();
		if ( 'emails' === $tab ) {
			$types = self::types();
			foreach ( $types as $key => $t ) {
				$row     = isset( $in['types'][ $key ] ) && is_array( $in['types'][ $key ] ) ? $in['types'][ $key ] : array();
				$subject = sanitize_text_field( isset( $row['subject'] ) ? $row['subject'] : '' );
				$body    = wp_kses_post( isset( $row['body'] ) ? $row['body'] : '' );
				// Store only real changes, so the default text keeps following translations.
				$s['types'][ $key ] = array(
					'on'      => empty( $row['on'] ) ? 0 : 1,
					'subject' => trim( $subject ) === trim( $t['subject'] ) ? '' : $subject,
					'body'    => self::same_html( $body, $t['body'] ) ? '' : $body,
				);
			}
		} elseif ( 'digests' === $tab ) {
			$s['digest_hour']  = min( 23, absint( isset( $in['digest_hour'] ) ? $in['digest_hour'] : 8 ) );
			$s['digest_day']   = min( 6, absint( isset( $in['digest_day'] ) ? $in['digest_day'] : 1 ) );
			$s['sub_default']  = isset( $in['sub_default'] ) && in_array( $in['sub_default'], array( 'instant', 'daily', 'weekly' ), true ) ? $in['sub_default'] : 'instant';
			$s['team_default'] = isset( $in['team_default'] ) && in_array( $in['team_default'], array( 'daily', 'weekly', 'off' ), true ) ? $in['team_default'] : 'weekly';
		} elseif ( 'setup' === $tab ) {
			$roles                = array_keys( wp_roles()->get_names() );
			$s['from_name']       = sanitize_text_field( isset( $in['from_name'] ) ? $in['from_name'] : '' );
			$s['from_email']      = sanitize_email( isset( $in['from_email'] ) ? $in['from_email'] : '' );
			$accent               = sanitize_hex_color( isset( $in['accent'] ) ? $in['accent'] : '' );
			$s['accent']          = $accent ? $accent : '#4f46e5';
			$s['logo']            = absint( isset( $in['logo'] ) ? $in['logo'] : 0 );
			$s['footer']          = sanitize_textarea_field( isset( $in['footer'] ) ? $in['footer'] : '' );
			$s['moderator_roles'] = array_values( array_intersect( array_map( 'sanitize_key', isset( $in['moderator_roles'] ) ? (array) $in['moderator_roles'] : array() ), $roles ) );
			$s['moderator_mails'] = implode( "\n", array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', isset( $in['moderator_mails'] ) ? (string) $in['moderator_mails'] : '' ) ), 'is_email' ) );
			$s['mod_cap']         = max( 1, min( 200, absint( isset( $in['mod_cap'] ) ? $in['mod_cap'] : 10 ) ) );
			$s['form_link']       = empty( $in['form_link'] ) ? 0 : 1;
		}
		update_option( self::OPTION, $s, false );
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( 0, 'notify_settings', array( 'tab' => $tab ), 'setting' );
		}
		wp_safe_redirect( add_query_arg( array( 'lekhana_msg' => 'saved' ), admin_url( 'admin.php?page=lekhana-notifications&tab=' . $tab ) ) );
		exit;
	}

	/**
	 * Same HTML apart from white space?
	 *
	 * @param string $a One.
	 * @param string $b Two.
	 * @return bool
	 */
	private static function same_html( $a, $b ) {
		$norm = static function ( $x ) {
			return preg_replace( '/\s+/', ' ', trim( str_replace( '&nbsp;', ' ', wp_kses_post( $x ) ) ) );
		};
		return $norm( $a ) === $norm( $b );
	}

	/**
	 * "Send waiting emails now" button.
	 */
	public static function queue_now() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		check_admin_referer( 'lkdp_notify_queue_now' );
		self::check_reports();
		self::process_queue( 100 );
		wp_safe_redirect( add_query_arg( array( 'lekhana_msg' => 'done' ), admin_url( 'admin.php?page=lekhana-notifications&tab=log' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ *
	 * REST: preview, test, digests
	 * ------------------------------------------------------------------ */

	/**
	 * Routes.
	 */
	public static function rest() {
		$perm = static function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route(
			'lkdp/v1',
			'/notify/preview',
			array(
				'methods'             => 'POST',
				'permission_callback' => $perm,
				'callback'            => array( __CLASS__, 'rest_preview' ),
				'args'                => array(
					'type'    => array(
						'type'     => 'string',
						'required' => true,
					),
					'subject' => array( 'type' => 'string' ),
					'body'    => array( 'type' => 'string' ),
					'send'    => array( 'type' => 'boolean' ),
				),
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/notify/digests',
			array(
				'methods'             => 'POST',
				'permission_callback' => $perm,
				'callback'            => array( __CLASS__, 'rest_digests' ),
				'args'                => array(
					'team' => array( 'type' => 'string' ),
				),
			)
		);
	}

	/**
	 * Sample values for previews: the newest real comment, or a made-up one.
	 *
	 * @param string $type Type.
	 * @param string $to   Recipient.
	 * @return array
	 */
	public static function sample_vars( $type, $to ) {
		$comments = get_comments(
			array(
				'number' => 1,
				'status' => 'approve',
				'type'   => 'comment',
				'parent__not_in' => array( 0 ),
			)
		);
		if ( ! $comments ) {
			$comments = get_comments(
				array(
					'number' => 1,
					'status' => 'approve',
					'type'   => 'comment',
				)
			);
		}
		if ( $comments ) {
			$vars = self::comment_vars( $comments[0], $to, $type );
		} else {
			$vars = array_merge(
				self::base_vars( $to ),
				array(
					'{post_title}'           => esc_html__( 'How to keep your site safe', 'lekhana-discussion-pro' ),
					'{post_link}'            => esc_url( home_url( '/' ) ),
					'{comment_author}'       => 'Alex',
					'{comment_author_email}' => 'alex@example.com',
					'{comment_excerpt}'      => esc_html__( 'Thanks for this guide! Do you also recommend daily backups for small sites?', 'lekhana-discussion-pro' ),
					'{comment_text}'         => '<p>' . esc_html__( 'Thanks for this guide! Do you also recommend daily backups for small sites?', 'lekhana-discussion-pro' ) . '</p>',
					'{comment_link}'         => esc_url( home_url( '/' ) ),
					'{comment_date}'         => esc_html( wp_date( get_option( 'date_format' ) ) ),
					'{reply_link}'           => esc_url( home_url( '/' ) ),
					'{parent_author}'        => 'Sam',
					'{parent_excerpt}'       => esc_html__( 'Great article.', 'lekhana-discussion-pro' ),
					'{pending_count}'        => '3',
				)
			);
		}
		$vars['{report_reason}'] = esc_html__( 'Spam or advertising', 'lekhana-discussion-pro' );
		if ( '' === $vars['{flags}'] && 'moderation' === $type ) {
			/* translators: %s: list of reasons. */
			$vars['{flags}'] = esc_html( sprintf( __( 'Flagged because: %s', 'lekhana-discussion-pro' ), __( 'first comment from this person', 'lekhana-discussion-pro' ) ) );
		}
		if ( 'digest_subscriber' === $type ) {
			$recent = get_comments(
				array(
					'number' => 4,
					'status' => 'approve',
					'type'   => 'comment',
				)
			);
			$groups = array();
			foreach ( $recent as $c ) {
				$pid = (int) $c->comment_post_ID;
				if ( ! isset( $groups[ $pid ] ) ) {
					$groups[ $pid ] = array(
						'title'    => get_the_title( $pid ),
						'link'     => get_permalink( $pid ),
						'comments' => array(),
					);
				}
				$groups[ $pid ]['comments'][] = array(
					'author'  => $c->comment_author,
					'excerpt' => wp_trim_words( wp_strip_all_tags( $c->comment_content ), 35, '…' ),
					'link'    => get_comment_link( $c ),
					'date'    => get_comment_date( '', $c ),
				);
			}
			$vars['{count}']  = esc_html( number_format_i18n( count( $recent ) ) );
			$vars['{period}'] = esc_html( self::period_label( 'daily' ) );
			$vars['{digest}'] = self::partial( 'email-digest.php', array( 'groups' => $groups ) );
		} elseif ( 'digest_team' === $type ) {
			$data             = self::team_data( 7 );
			$vars['{count}']  = esc_html( number_format_i18n( $data['new'] ) );
			$vars['{period}'] = esc_html( self::period_label( 'weekly' ) );
			$vars['{digest}'] = self::partial( 'email-team-digest.php', array( 'data' => $data ) );
		}
		return $vars;
	}

	/**
	 * Preview or test-send a template.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_preview( $req ) {
		$type  = sanitize_key( $req['type'] );
		$types = self::types();
		if ( ! isset( $types[ $type ] ) ) {
			return new WP_Error( 'lkdp_type', __( 'Unknown email.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$user = wp_get_current_user();
		$to   = strtolower( $user->user_email );
		$over = array();
		if ( null !== $req['subject'] ) {
			$over['subject'] = sanitize_text_field( $req['subject'] );
		}
		if ( null !== $req['body'] ) {
			$over['body'] = wp_kses_post( $req['body'] );
		}
		$mail = self::render( $type, $to, self::sample_vars( $type, $to ), $type, $over );
		if ( $req['send'] ) {
			/* translators: %s: subject. */
			$subject = sprintf( __( '[Test] %s', 'lekhana-discussion-pro' ), $mail['subject'] );
			$ok      = self::deliver( $to, $subject, $mail['html'], $mail['text'], $mail['unsubscribe'] );
			self::log( $type, $to, $subject, $ok );
			return rest_ensure_response(
				array(
					'sent' => $ok,
					'to'   => $to,
				)
			);
		}
		return rest_ensure_response(
			array(
				'subject' => $mail['subject'],
				'html'    => $mail['html'],
			)
		);
	}

	/**
	 * Send digests now (all waiting) or a team digest to me.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function rest_digests( $req ) {
		$team = sanitize_key( (string) $req['team'] );
		if ( in_array( $team, array( 'daily', 'weekly' ), true ) ) {
			$me = strtolower( wp_get_current_user()->user_email );
			return rest_ensure_response( array( 'team' => self::send_team_digests( $team, $me ) ) );
		}
		return rest_ensure_response(
			array(
				'daily'  => self::send_subscriber_digests( 'daily' ),
				'weekly' => self::send_subscriber_digests( 'weekly' ),
			)
		);
	}
}
