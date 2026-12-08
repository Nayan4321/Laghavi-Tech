<?php
/**
 * Discussion engine on the site: replaces the theme's comment area with Lekhana's (when enabled) while keeping
 * WordPress's own comments, wp-comments-post.php and comment APIs underneath.
 *
 * Features: nested replies, topic chips, votes and reactions (LKDP_Votes), author/team badges, pinned and featured
 * comments, @mentions with autocomplete, commenter profiles (card + page), comment permalinks, follow a
 * discussion / subscribe to an article (LKDP_Subscriptions), edit your own comment for a few minutes, quote reply,
 * report, block a person, sorting (best / newest / oldest), pagination / load more / lazy load, AJAX posting,
 * Sarala social login buttons.
 *
 * Hooks for others:
 *   do_action( 'lkdp_mention', $comment_id, $targets )            Targets: user IDs (int) and e-mail addresses.
 *   do_action( 'lkdp_comment_reported', $comment_id, $report_id, $reason, $reporter_key )
 *   do_action( 'lkdp_comment_featured', $comment_id, $on )   do_action( 'lkdp_comment_pinned', $comment_id, $on )
 *   do_action( 'lkdp_comment_edited', $comment_id, $old_content )
 *   do_action( 'lkdp_user_blocked', $blocker_key, $blocked_key, $on )
 *   apply_filters( 'lkdp_discussion_enabled', $on, $post )   apply_filters( 'lkdp_comment_badges', $badges, $comment )
 *   apply_filters( 'lkdp_template', $file, $name )   apply_filters( 'lkdp_reaction_library', $reactions )   apply_filters( 'lkdp_profile_data', $data, $key )
 *   LKDP_Discussion::settings(), ::viewer_key(), ::author_key( $comment ), ::render_section( $post ), ::profile_url( $key )
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Discussion.
 */
class LKDP_Discussion {

	const OPTION = 'lkdp_discussion';

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private static $settings = null;

	/**
	 * Render context of the current section.
	 *
	 * @var array|null
	 */
	private static $ctx = null;

	/**
	 * Request-level caches.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Whether the section has been printed on this page (block + classic template both asking).
	 *
	 * @var bool
	 */
	private static $printed = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'comments_template', array( __CLASS__, 'template' ), 99 );
		add_filter( 'render_block_core/comments', array( __CLASS__, 'block' ), 10, 2 );
		add_filter( 'render_block_core/post-comments-form', array( __CLASS__, 'block_form' ), 10, 2 );
		add_filter( 'lekhana_article_parts', array( __CLASS__, 'article_parts' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'comment_post_redirect', array( __CLASS__, 'ajax_response' ), 99, 2 );
		add_action( 'init', array( __CLASS__, 'ajax_errors' ), 1 );
		add_action( 'comment_post', array( __CLASS__, 'on_comment' ), 10, 3 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_status' ), 10, 3 );
		add_filter( 'get_comment_link', array( __CLASS__, 'comment_link' ), 10, 2 );
		add_filter( 'comment_text', array( __CLASS__, 'mention_markup' ), 25, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'profile_page' ), 5 );
		add_action( 'admin_post_lkdp_discussion', array( __CLASS__, 'save' ) );
		add_action( 'lkdp_hourly', array( __CLASS__, 'backfill_keys' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer_sprite' ), 5 );
	}

	/* ---------------------------------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'      => 1,
			'post_types'   => array( 'post' ),
			'depth'        => 4,
			'per_page'     => 10,
			'sort'         => 'best',
			'vote_mode'    => 'updown',
			'guest_votes'  => 1,
			'reactions'    => array( 'like', 'love', 'insightful', 'funny' ),
			'edit_minutes' => 10,
			'mentions'     => 1,
			'quotes'       => 1,
			'reports'      => 1,
			'report_hold'  => 3,
			'blocking'     => 1,
			'follow'       => 1,
			'profiles'     => 1,
			'topics_on'    => 0,
			'topics'       => '',
			'staff_roles'  => array( 'administrator', 'editor' ),
			'social_login' => 1,
		);
	}

	/**
	 * All settings.
	 *
	 * @return array
	 */
	public static function settings() {
		if ( null === self::$settings ) {
			$saved          = get_option( self::OPTION, array() );
			self::$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$settings;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$s = self::settings();
		return isset( $s[ $key ] ) ? $s[ $key ] : null;
	}

	/**
	 * Reaction library: key => [emoji, label].
	 *
	 * @return array
	 */
	public static function reaction_library() {
		return (array) apply_filters(
			'lkdp_reaction_library',
			array(
				'like'       => array( "\u{1F44D}", __( 'Like', 'lekhana-discussion-pro' ) ),
				'love'       => array( "\u{2764}\u{FE0F}", __( 'Love', 'lekhana-discussion-pro' ) ),
				'insightful' => array( "\u{1F4A1}", __( 'Insightful', 'lekhana-discussion-pro' ) ),
				'funny'      => array( "\u{1F604}", __( 'Funny', 'lekhana-discussion-pro' ) ),
				'wow'        => array( "\u{1F62E}", __( 'Wow', 'lekhana-discussion-pro' ) ),
				'sad'        => array( "\u{1F622}", __( 'Sad', 'lekhana-discussion-pro' ) ),
				'agree'      => array( "\u{2705}", __( 'Agree', 'lekhana-discussion-pro' ) ),
				'thanks'     => array( "\u{1F64F}", __( 'Thanks', 'lekhana-discussion-pro' ) ),
				'celebrate'  => array( "\u{1F389}", __( 'Celebrate', 'lekhana-discussion-pro' ) ),
			)
		);
	}

	/**
	 * Enabled reactions: key => [emoji, label].
	 *
	 * @return array
	 */
	public static function reactions() {
		$lib = self::reaction_library();
		$out = array();
		foreach ( (array) self::get( 'reactions' ) as $k ) {
			if ( isset( $lib[ $k ] ) ) {
				$out[ $k ] = $lib[ $k ];
			}
		}
		return $out;
	}

	/**
	 * Topic labels (from the setting, one per line).
	 *
	 * @return string[] slug => label
	 */
	public static function topics() {
		if ( ! self::get( 'topics_on' ) ) {
			return array();
		}
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n|,/', (string) self::get( 'topics' ) ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$out[ sanitize_title( $line ) ] = apply_filters( 'lekhana_string', $line, 'lkdp_topic_' . sanitize_title( $line ) );
			}
		}
		return $out;
	}

	/**
	 * Is Lekhana's comment area used for this post?
	 *
	 * @param WP_Post|int|null $post Post.
	 * @return bool
	 */
	public static function enabled_for( $post = null ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return false;
		}
		$on = self::get( 'enabled' ) && in_array( $post->post_type, (array) self::get( 'post_types' ), true ) && post_type_supports( $post->post_type, 'comments' );
		if ( self::preview_key() ) {
			$on = true;
		}
		return (bool) apply_filters( 'lkdp_discussion_enabled', $on, $post );
	}

	/**
	 * Design preview key from the designer (only for users who may edit the design).
	 *
	 * @return string
	 */
	public static function preview_key() {
		if ( ! isset( $_GET['lkdp_design_preview'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview for administrators.
			return '';
		}
		return sanitize_key( wp_unslash( $_GET['lkdp_design_preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview for administrators.
	}

	/**
	 * Save the "Features" tab.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ) );
		}
		check_admin_referer( 'lkdp_discussion' );
		$in    = isset( $_POST['lkdp'] ) && is_array( $_POST['lkdp'] ) ? map_deep( wp_unslash( $_POST['lkdp'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep.
		$topics = isset( $_POST['lkdp_topics'] ) ? sanitize_textarea_field( wp_unslash( $_POST['lkdp_topics'] ) ) : '';
		update_option( self::OPTION, self::sanitize( $in, $topics ) );
		self::$settings = null;
		wp_safe_redirect( add_query_arg( array( 'page' => 'lekhana-comment-design', 'tab' => 'features', 'lekhana_msg' => 'saved' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Clean settings.
	 *
	 * @param array  $in     Text-sanitized input.
	 * @param string $topics Topics text.
	 * @return array
	 */
	public static function sanitize( $in, $topics = '' ) {
		$d     = self::defaults();
		$types = array_values( array_filter( array_map( 'sanitize_key', isset( $in['post_types'] ) ? (array) $in['post_types'] : array() ), 'post_type_exists' ) );
		$roles = array_values( array_intersect( array_map( 'sanitize_key', isset( $in['staff_roles'] ) ? (array) $in['staff_roles'] : array() ), array_keys( wp_roles()->roles ) ) );
		$reac  = array_values( array_intersect( array_map( 'sanitize_key', isset( $in['reactions'] ) ? (array) $in['reactions'] : array() ), array_keys( self::reaction_library() ) ) );
		$flags = array( 'enabled', 'guest_votes', 'mentions', 'quotes', 'reports', 'blocking', 'follow', 'profiles', 'topics_on', 'social_login' );
		$out   = array(
			'post_types'   => $types,
			'depth'        => min( 10, max( 1, absint( isset( $in['depth'] ) ? $in['depth'] : $d['depth'] ) ) ),
			'per_page'     => min( 100, max( 1, absint( isset( $in['per_page'] ) ? $in['per_page'] : $d['per_page'] ) ) ),
			'sort'         => isset( $in['sort'] ) && in_array( $in['sort'], array( 'best', 'newest', 'oldest' ), true ) ? $in['sort'] : 'best',
			'vote_mode'    => isset( $in['vote_mode'] ) && in_array( $in['vote_mode'], array( 'updown', 'up', 'none' ), true ) ? $in['vote_mode'] : 'updown',
			'reactions'    => $reac,
			'edit_minutes' => min( 1440, absint( isset( $in['edit_minutes'] ) ? $in['edit_minutes'] : 0 ) ),
			'report_hold'  => min( 100, absint( isset( $in['report_hold'] ) ? $in['report_hold'] : 0 ) ),
			'topics'       => $topics,
			'staff_roles'  => $roles,
		);
		foreach ( $flags as $f ) {
			$out[ $f ] = empty( $in[ $f ] ) ? 0 : 1;
		}
		return $out;
	}

	/**
	 * The "Features" tab (printed by the Comment design screen).
	 */
	public static function settings_form() {
		$s     = self::settings();
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'lkdp_discussion' ); ?>
			<input type="hidden" name="action" value="lkdp_discussion" />
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Where it is used', 'lekhana-discussion-pro' ); ?></h2>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Lekhana comments', 'lekhana-discussion-pro' ); ?></span>
					<div>
						<label><input type="checkbox" name="lkdp[enabled]" value="1" <?php checked( $s['enabled'] ); ?> /> <?php esc_html_e( 'Show Lekhana\'s comment area instead of the theme\'s', 'lekhana-discussion-pro' ); ?></label>
						<p class="lekhana-help"><?php esc_html_e( 'Comments stay normal WordPress comments. Turn this off and your theme shows them again, nothing is lost.', 'lekhana-discussion-pro' ); ?></p>
					</div>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'On these post types', 'lekhana-discussion-pro' ); ?></span>
					<div class="lekhana-checks">
						<?php foreach ( $types as $type ) : ?>
							<?php if ( post_type_supports( $type->name, 'comments' ) ) : ?>
								<label><input type="checkbox" name="lkdp[post_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $s['post_types'], true ) ); ?> /> <?php echo esc_html( $type->labels->name ); ?></label>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Conversation', 'lekhana-discussion-pro' ); ?></h2>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-depth"><?php esc_html_e( 'Reply levels', 'lekhana-discussion-pro' ); ?></label>
					<div><input id="lkdp-depth" type="number" min="1" max="10" name="lkdp[depth]" value="<?php echo esc_attr( $s['depth'] ); ?>" class="small-text" />
						<p class="lekhana-help"><?php esc_html_e( 'Deeper replies are shown at the last level with "replying to …".', 'lekhana-discussion-pro' ); ?></p></div>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-per"><?php esc_html_e( 'Discussions per page', 'lekhana-discussion-pro' ); ?></label>
					<div><input id="lkdp-per" type="number" min="1" max="100" name="lkdp[per_page]" value="<?php echo esc_attr( $s['per_page'] ); ?>" class="small-text" /> <span class="lekhana-muted"><?php esc_html_e( '(top-level comments; their replies come along)', 'lekhana-discussion-pro' ); ?></span></div>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-sort"><?php esc_html_e( 'Show first', 'lekhana-discussion-pro' ); ?></label>
					<div><select id="lkdp-sort" name="lkdp[sort]">
						<option value="best" <?php selected( $s['sort'], 'best' ); ?>><?php esc_html_e( 'Best (most votes)', 'lekhana-discussion-pro' ); ?></option>
						<option value="newest" <?php selected( $s['sort'], 'newest' ); ?>><?php esc_html_e( 'Newest', 'lekhana-discussion-pro' ); ?></option>
						<option value="oldest" <?php selected( $s['sort'], 'oldest' ); ?>><?php esc_html_e( 'Oldest', 'lekhana-discussion-pro' ); ?></option>
					</select> <span class="lekhana-muted"><?php esc_html_e( 'Readers can switch.', 'lekhana-discussion-pro' ); ?></span></div>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Topics', 'lekhana-discussion-pro' ); ?></span>
					<div>
						<label><input type="checkbox" name="lkdp[topics_on]" value="1" <?php checked( $s['topics_on'] ); ?> /> <?php esc_html_e( 'Let readers tag a new discussion with a topic, and filter by topic', 'lekhana-discussion-pro' ); ?></label>
						<textarea name="lkdp_topics" rows="4" class="large-text" placeholder="<?php esc_attr_e( "Question\nFeedback\nTips", 'lekhana-discussion-pro' ); ?>"><?php echo esc_textarea( $s['topics'] ); ?></textarea>
						<p class="lekhana-help"><?php esc_html_e( 'One topic per line.', 'lekhana-discussion-pro' ); ?></p>
					</div>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-edit"><?php esc_html_e( 'Readers can edit their comment for', 'lekhana-discussion-pro' ); ?></label>
					<div><input id="lkdp-edit" type="number" min="0" max="1440" name="lkdp[edit_minutes]" value="<?php echo esc_attr( $s['edit_minutes'] ); ?>" class="small-text" /> <?php esc_html_e( 'minutes (0 = no editing)', 'lekhana-discussion-pro' ); ?></div>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Tools for readers', 'lekhana-discussion-pro' ); ?></span>
					<div class="lekhana-checks" style="flex-direction:column">
						<label><input type="checkbox" name="lkdp[mentions]" value="1" <?php checked( $s['mentions'] ); ?> /> <?php esc_html_e( '@mentions with suggestions of people in the discussion', 'lekhana-discussion-pro' ); ?></label>
						<label><input type="checkbox" name="lkdp[quotes]" value="1" <?php checked( $s['quotes'] ); ?> /> <?php esc_html_e( 'Quote (select text in a comment, then "Quote")', 'lekhana-discussion-pro' ); ?></label>
						<label><input type="checkbox" name="lkdp[follow]" value="1" <?php checked( $s['follow'] ); ?> /> <?php esc_html_e( 'Follow a discussion or all comments of an article by e-mail', 'lekhana-discussion-pro' ); ?></label>
						<label><input type="checkbox" name="lkdp[profiles]" value="1" <?php checked( $s['profiles'] ); ?> /> <?php esc_html_e( 'Commenter profiles (card and profile page)', 'lekhana-discussion-pro' ); ?></label>
						<label><input type="checkbox" name="lkdp[blocking]" value="1" <?php checked( $s['blocking'] ); ?> /> <?php esc_html_e( 'Readers can hide comments from a person (only for themselves)', 'lekhana-discussion-pro' ); ?></label>
						<label><input type="checkbox" name="lkdp[reports]" value="1" <?php checked( $s['reports'] ); ?> /> <?php esc_html_e( 'Report a comment', 'lekhana-discussion-pro' ); ?></label>
						<?php if ( defined( 'SARALOPA_VERSION' ) ) : ?>
							<label><input type="checkbox" name="lkdp[social_login]" value="1" <?php checked( $s['social_login'] ); ?> /> <?php esc_html_e( 'Show the Sarala social login buttons above the comment form', 'lekhana-discussion-pro' ); ?></label>
						<?php else : ?>
							<input type="hidden" name="lkdp[social_login]" value="<?php echo esc_attr( $s['social_login'] ); ?>" />
						<?php endif; ?>
					</div>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-hold"><?php esc_html_e( 'Hide a comment for review after', 'lekhana-discussion-pro' ); ?></label>
					<div><input id="lkdp-hold" type="number" min="0" max="100" name="lkdp[report_hold]" value="<?php echo esc_attr( $s['report_hold'] ); ?>" class="small-text" /> <?php esc_html_e( 'reports from different people (0 = never)', 'lekhana-discussion-pro' ); ?></div>
				</div>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Votes and reactions', 'lekhana-discussion-pro' ); ?></h2>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkdp-vote"><?php esc_html_e( 'Votes', 'lekhana-discussion-pro' ); ?></label>
					<div><select id="lkdp-vote" name="lkdp[vote_mode]">
						<option value="updown" <?php selected( $s['vote_mode'], 'updown' ); ?>><?php esc_html_e( 'Up and down', 'lekhana-discussion-pro' ); ?></option>
						<option value="up" <?php selected( $s['vote_mode'], 'up' ); ?>><?php esc_html_e( 'Up only', 'lekhana-discussion-pro' ); ?></option>
						<option value="none" <?php selected( $s['vote_mode'], 'none' ); ?>><?php esc_html_e( 'No votes', 'lekhana-discussion-pro' ); ?></option>
					</select>
					<label style="margin-left:12px"><input type="checkbox" name="lkdp[guest_votes]" value="1" <?php checked( $s['guest_votes'] ); ?> /> <?php esc_html_e( 'Visitors who are not logged in can vote and react', 'lekhana-discussion-pro' ); ?></label></div>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Reactions', 'lekhana-discussion-pro' ); ?></span>
					<div class="lekhana-checks">
						<?php foreach ( self::reaction_library() as $k => $r ) : ?>
							<label><input type="checkbox" name="lkdp[reactions][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $s['reactions'], true ) ); ?> /> <?php echo esc_html( $r[0] . ' ' . $r[1] ); ?></label>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Badges', 'lekhana-discussion-pro' ); ?></h2>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Show a "Team" badge for', 'lekhana-discussion-pro' ); ?></span>
					<div class="lekhana-checks">
						<?php foreach ( wp_roles()->get_names() as $role => $name ) : ?>
							<label><input type="checkbox" name="lkdp[staff_roles][]" value="<?php echo esc_attr( $role ); ?>" <?php checked( in_array( $role, (array) $s['staff_roles'], true ) ); ?> /> <?php echo esc_html( translate_user_role( $name ) ); ?></label>
						<?php endforeach; ?>
					</div>
					<p class="lekhana-help" style="grid-column:2"><?php esc_html_e( 'The article\'s author (and co-authors) always get an "Author" badge.', 'lekhana-discussion-pro' ); ?></p>
				</div>
			</div>
			<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save features', 'lekhana-discussion-pro' ); ?></button></p>
		</form>
		<?php
	}

	/* ---------------------------------------------------------------------------------------------
	 * Identity
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Key of the person looking at the page: "u:<id>" when logged in, otherwise "v:<hash>" from a first-party
	 * cookie (whose value starts as a hash of IP + browser, so clearing cookies doesn't give a new identity).
	 *
	 * @param bool $set_cookie Set the cookie when missing.
	 * @return string
	 */
	public static function viewer_key( $set_cookie = false ) {
		$uid = get_current_user_id();
		if ( $uid ) {
			return 'u:' . $uid;
		}
		$cookie = isset( $_COOKIE['lkdp_vid'] ) ? preg_replace( '/[^a-f0-9]/', '', sanitize_text_field( wp_unslash( $_COOKIE['lkdp_vid'] ) ) ) : '';
		if ( 32 !== strlen( $cookie ) ) {
			$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			$ua     = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
			$cookie = substr( hash_hmac( 'sha256', $ip . '|' . $ua, wp_salt( 'nonce' ) ), 0, 32 );
			if ( $set_cookie && ! headers_sent() ) {
				setcookie( 'lkdp_vid', $cookie, time() + YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
				$_COOKIE['lkdp_vid'] = $cookie;
			}
		}
		return 'v:' . substr( hash_hmac( 'sha256', $cookie, wp_salt( 'auth' ) ), 0, 40 );
	}

	/**
	 * Key of a comment's author: "u:<id>" for users, otherwise "e:<hash of e-mail>".
	 *
	 * @param WP_Comment|int $comment Comment.
	 * @return string
	 */
	public static function author_key( $comment ) {
		$comment = get_comment( $comment );
		if ( ! $comment ) {
			return '';
		}
		if ( $comment->user_id ) {
			return 'u:' . (int) $comment->user_id;
		}
		return self::email_key( $comment->comment_author_email ? $comment->comment_author_email : $comment->comment_author );
	}

	/**
	 * Key for a visitor e-mail.
	 *
	 * @param string $email E-mail.
	 * @return string
	 */
	public static function email_key( $email ) {
		return 'e:' . substr( hash_hmac( 'sha256', strtolower( trim( (string) $email ) ), wp_salt( 'auth' ) ), 0, 32 );
	}

	/**
	 * Is the key well formed?
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function valid_key( $key ) {
		return (bool) preg_match( '/^(u:\d+|e:[a-f0-9]{32})$/', (string) $key );
	}

	/**
	 * Does the current visitor own this comment?
	 *
	 * @param WP_Comment $c Comment.
	 * @return bool
	 */
	public static function is_mine( $c ) {
		$uid = get_current_user_id();
		if ( $uid ) {
			return (int) $c->user_id === $uid;
		}
		if ( $c->user_id ) {
			return false;
		}
		$commenter = wp_get_current_commenter();
		return '' !== $commenter['comment_author_email'] && strtolower( $commenter['comment_author_email'] ) === strtolower( $c->comment_author_email );
	}

	/**
	 * Profile URL for a key.
	 *
	 * @param string $key Author key.
	 * @return string
	 */
	public static function profile_url( $key ) {
		return add_query_arg( 'lkdp_profile', rawurlencode( $key ), home_url( '/' ) );
	}

	/**
	 * Fill "_lkdp_key" on older comments, a batch at a time.
	 */
	public static function backfill_keys() {
		$ids = get_comments(
			array(
				'fields'     => 'ids',
				'number'     => 300,
				'status'     => 'approve',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Background batch.
					array(
						'key'     => '_lkdp_key',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			update_comment_meta( $id, '_lkdp_key', self::author_key( $id ) );
		}
	}

	/* ---------------------------------------------------------------------------------------------
	 * Output on the site
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Use our comments template.
	 *
	 * @param string $file Theme file.
	 * @return string
	 */
	public static function template( $file ) {
		if ( self::enabled_for() ) {
			return LKDP_DIR . 'templates/comments-main.php';
		}
		return $file;
	}

	/**
	 * Block themes: the Comments block.
	 *
	 * @param string $html  Block output.
	 * @param array  $block Block.
	 * @return string
	 */
	public static function block( $html, $block ) {
		unset( $block );
		if ( false !== strpos( $html, 'lkdp-section' ) ) {
			return $html; // Nested render: already ours.
		}
		$post = get_post();
		if ( ! $post || ! is_singular() || ! self::enabled_for( $post ) ) {
			return $html;
		}
		$out = self::render_section( $post );
		return '' === $out ? '' : '<div class="wp-block-comments lkdp-block-wrap">' . $out . '</div>';
	}

	/**
	 * Block themes: a separate "Comments form" block is not needed (our section has the form).
	 *
	 * @param string $html  Block output.
	 * @param array  $block Block.
	 * @return string
	 */
	public static function block_form( $html, $block ) {
		unset( $block );
		$post = get_post();
		if ( $post && is_singular() && self::enabled_for( $post ) && self::$printed ) {
			return '';
		}
		return $html;
	}

	/**
	 * Lekhana single layouts: the "comments" part.
	 *
	 * @param array $parts name => callback.
	 * @return array
	 */
	public static function article_parts( $parts ) {
		$prev              = isset( $parts['comments'] ) ? $parts['comments'] : null;
		$parts['comments'] = static function ( $post, $design = array() ) use ( $prev ) {
			if ( self::enabled_for( $post ) ) {
				return self::render_section( $post );
			}
			return is_callable( $prev ) ? call_user_func( $prev, $post, $design ) : '';
		};
		return $parts;
	}

	/**
	 * Front-end assets on posts that use our area.
	 */
	public static function assets() {
		if ( is_singular() && self::enabled_for( get_queried_object() ) ) {
			self::enqueue();
			wp_dequeue_script( 'comment-reply' );
		}
	}

	/**
	 * Enqueue the CSS and JS (safe to call more than once).
	 */
	public static function enqueue() {
		if ( wp_script_is( 'lkdp-comments', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_style( 'lkdp-comments', LKDP_URL . 'assets/css/comments.css', array(), lkdp_asset_version( 'assets/css/comments.css' ) );
		wp_enqueue_script( 'lkdp-comments', LKDP_URL . 'assets/js/comments.js', array(), lkdp_asset_version( 'assets/js/comments.js' ), true );
		$r = array();
		foreach ( self::reactions() as $k => $v ) {
			$r[ $k ] = array( $v[0], $v[1] );
		}
		wp_localize_script(
			'lkdp-comments',
			'lkdpData',
			array(
				'rest'      => esc_url_raw( rest_url( 'lkdp/v1/' ) ),
				'nonce'     => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'reactions' => $r,
				'lang'      => str_replace( '_', '-', get_locale() ),
				'i18n'      => array(
					'reply'       => __( 'Reply', 'lekhana-discussion-pro' ),
					'replyingTo'  => __( 'Replying to %s', 'lekhana-discussion-pro' ),
					'cancel'      => __( 'Cancel', 'lekhana-discussion-pro' ),
					'save'        => __( 'Save', 'lekhana-discussion-pro' ),
					'saving'      => __( 'Saving…', 'lekhana-discussion-pro' ),
					'posting'     => __( 'Posting…', 'lekhana-discussion-pro' ),
					'posted'      => __( 'Your comment was posted.', 'lekhana-discussion-pro' ),
					'held'        => __( 'Thanks! Your comment is waiting for approval.', 'lekhana-discussion-pro' ),
					'edited'      => __( 'Comment updated.', 'lekhana-discussion-pro' ),
					'editedTag'   => __( '(edited)', 'lekhana-discussion-pro' ),
					'editLeft'    => __( 'You can edit for %s more minutes.', 'lekhana-discussion-pro' ),
					'copied'      => __( 'Link copied.', 'lekhana-discussion-pro' ),
					'error'       => __( 'Something went wrong. Please try again.', 'lekhana-discussion-pro' ),
					'loading'     => __( 'Loading…', 'lekhana-discussion-pro' ),
					'reported'    => __( 'Thanks. A moderator will look at it.', 'lekhana-discussion-pro' ),
					'blocked'     => __( 'You won\'t see comments from %s any more.', 'lekhana-discussion-pro' ),
					'unblocked'   => __( 'Comments from %s are visible again.', 'lekhana-discussion-pro' ),
					'hiddenOne'   => __( 'Comment hidden because you blocked this person.', 'lekhana-discussion-pro' ),
					'show'        => __( 'Show', 'lekhana-discussion-pro' ),
					'unblock'     => __( 'Unblock', 'lekhana-discussion-pro' ),
					'following'   => __( 'Following', 'lekhana-discussion-pro' ),
					'follow'      => __( 'Follow', 'lekhana-discussion-pro' ),
					'followThis'  => __( 'Follow this discussion', 'lekhana-discussion-pro' ),
					'unfollow'    => __( 'Stop following', 'lekhana-discussion-pro' ),
					'emailAsk'    => __( 'Your e-mail address, to send you new replies:', 'lekhana-discussion-pro' ),
					'checkMail'   => __( 'Almost done: please confirm with the link we just e-mailed you.', 'lekhana-discussion-pro' ),
					'quote'       => __( 'Quote', 'lekhana-discussion-pro' ),
					'pin'         => __( 'Pin', 'lekhana-discussion-pro' ),
					'unpin'       => __( 'Unpin', 'lekhana-discussion-pro' ),
					'feature'     => __( 'Feature', 'lekhana-discussion-pro' ),
					'unfeature'   => __( 'Remove from featured', 'lekhana-discussion-pro' ),
					'edit'        => __( 'Edit', 'lekhana-discussion-pro' ),
					'noPeople'    => __( 'No matches', 'lekhana-discussion-pro' ),
					'suggestions' => __( 'People in this discussion', 'lekhana-discussion-pro' ),
					'more'        => __( 'Load more comments', 'lekhana-discussion-pro' ),
					'profile'     => __( 'View profile', 'lekhana-discussion-pro' ),
					'comments'    => __( 'Comments', 'lekhana-discussion-pro' ),
					'points'      => __( 'points', 'lekhana-discussion-pro' ),
					'joined'      => __( 'First comment', 'lekhana-discussion-pro' ),
					'website'     => __( 'Website', 'lekhana-discussion-pro' ),
					'close'       => __( 'Close', 'lekhana-discussion-pro' ),
					'empty'       => __( 'Please write a comment first.', 'lekhana-discussion-pro' ),
					'loginVote'   => __( 'Please log in to vote.', 'lekhana-discussion-pro' ),
					'copy'        => __( 'Copy link', 'lekhana-discussion-pro' ),
					'pinTop'      => __( 'Pin to top', 'lekhana-discussion-pro' ),
					'report'      => __( 'Report', 'lekhana-discussion-pro' ),
					'reportedOne' => __( 'Reported', 'lekhana-discussion-pro' ),
					'hideFrom'    => __( 'Hide comments from %s', 'lekhana-discussion-pro' ),
				),
			)
		);
	}

	/**
	 * Comments that the current visitor may see although not approved yet: user ID or commenter e-mail.
	 *
	 * @return array
	 */
	private static function unapproved() {
		$out = array();
		$uid = get_current_user_id();
		if ( $uid ) {
			$out[] = $uid;
		}
		$email = wp_get_unapproved_comment_author_email();
		if ( $email ) {
			$out[] = $email;
		} else {
			$c = wp_get_current_commenter();
			if ( $c['comment_author_email'] ) {
				$out[] = $c['comment_author_email'];
			}
		}
		return $out;
	}

	/**
	 * Base query args for one post's visible comments.
	 *
	 * @param int $post_id Post.
	 * @return array
	 */
	private static function base_query( $post_id ) {
		return array(
			'post_id'            => (int) $post_id,
			'status'             => 'approve',
			'include_unapproved' => self::unapproved(),
			'type'               => 'comment',
			'update_comment_meta_cache' => true,
		);
	}

	/**
	 * Top-level comments for a page of the list.
	 *
	 * @param int   $post_id Post.
	 * @param array $args    page, sort, topic, featured, exclude.
	 * @return array [comments, total roots, pages]
	 */
	public static function query_roots( $post_id, $args = array() ) {
		$a    = wp_parse_args(
			$args,
			array(
				'page'     => 1,
				'sort'     => self::get( 'sort' ),
				'topic'    => '',
				'featured' => 0,
				'exclude'  => array(),
				'per_page' => self::per_page(),
			)
		);
		$per  = max( 1, (int) $a['per_page'] );
		$q    = self::base_query( $post_id );
		$q   += array(
			'parent'          => 0,
			'number'          => $per,
			'offset'          => ( max( 1, (int) $a['page'] ) - 1 ) * $per,
			'no_found_rows'   => false,
			'comment__not_in' => array_map( 'intval', (array) $a['exclude'] ),
		);
		$meta = array();
		if ( 'best' === $a['sort'] ) {
			$meta           = array(
				'relation' => 'OR',
				'score'    => array(
					'key'  => '_lkdp_score',
					'type' => 'SIGNED',
				),
				'noscore'  => array(
					'key'     => '_lkdp_score',
					'compare' => 'NOT EXISTS',
				),
			);
			$q['orderby'] = array(
				'score'             => 'DESC',
				'comment_date_gmt' => 'DESC',
			);
		} else {
			$q['orderby'] = 'comment_date_gmt';
			$q['order']   = 'oldest' === $a['sort'] ? 'ASC' : 'DESC';
		}
		if ( '' !== $a['topic'] || $a['featured'] ) {
			$extra = array( 'relation' => 'AND' );
			if ( '' !== $a['topic'] ) {
				$extra[] = array(
					'key'   => '_lkdp_thread',
					'value' => sanitize_title( $a['topic'] ),
				);
			}
			if ( $a['featured'] ) {
				$extra[] = array(
					'key'   => '_lkdp_featured',
					'value' => '1',
				);
			}
			$meta = $meta ? array( 'relation' => 'AND', $meta, $extra ) : $extra;
		}
		if ( $meta ) {
			$q['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Sorting by votes / topic filter.
		}
		$query = new WP_Comment_Query( $q );
		$total = (int) $query->found_comments;
		return array( $query->comments, $total, (int) ceil( $total / $per ) );
	}

	/**
	 * Top-level comments per page ("Everything at once" pagination shows up to 300).
	 *
	 * @return int
	 */
	public static function per_page() {
		$d = class_exists( 'LKDP_Designer' ) ? LKDP_Designer::current() : array( 'pagination' => 'load_more' );
		return 'all' === $d['pagination'] ? 300 : max( 1, (int) self::get( 'per_page' ) );
	}

	/**
	 * Small inline SVG icons (decorative; buttons carry their own labels).
	 *
	 * @param string $name Icon.
	 * @return string
	 */
	public static function icon( $name ) {
		$p = array(
			'up'     => '<path d="M12 5l7 8h-4.5v6h-5v-6H5z"/>',
			'down'   => '<path d="M12 19l-7-8h4.5V5h5v6H19z"/>',
			'reply'  => '<path d="M10 8V4L3 11l7 7v-4.1c5 0 8.5 1.6 11 5.1-1-5-4-10-11-11z"/>',
			'quote'  => '<path d="M7 17h3l2-4V7H6v6h3zm8 0h3l2-4V7h-6v6h3z"/>',
			'more'   => '<circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/>',
			'link'   => '<path d="M10.6 13.4a1 1 0 0 1 0-1.4l3.4-3.4a1 1 0 1 1 1.4 1.4L12 13.4a1 1 0 0 1-1.4 0zM8.5 16.9a2.5 2.5 0 0 1-3.5-3.5l2.8-2.8-1.4-1.4-2.8 2.8a4.5 4.5 0 0 0 6.4 6.4l2.8-2.8-1.4-1.4zm7-12.4L12.7 7.3l1.4 1.4 2.8-2.8a2.5 2.5 0 0 1 3.5 3.5l-2.8 2.8 1.4 1.4 2.8-2.8a4.5 4.5 0 0 0-6.3-6.4z"/>',
			'bell'   => '<path d="M12 22a2.5 2.5 0 0 0 2.5-2.5h-5A2.5 2.5 0 0 0 12 22zm7-6V11a7 7 0 0 0-5.5-6.8V3.5a1.5 1.5 0 0 0-3 0v.7A7 7 0 0 0 5 11v5l-2 2v1h18v-1z"/>',
			'flag'   => '<path d="M5 21V4h9l.4 2H20v10h-7l-.4-2H7v7z"/>',
			'block'  => '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 0 1 6.3 12.9L7.1 5.7A8 8 0 0 1 12 4zM4 12c0-1.8.6-3.5 1.7-4.9l11.2 11.2A8 8 0 0 1 4 12z"/>',
			'pin'    => '<path d="M16 3l5 5-3 1-4 4 1 5-2 2-4-4-5 5-1-1 5-5-4-4 2-2 5 1 4-4z"/>',
			'star'   => '<path d="M12 3l2.8 5.8 6.2.9-4.5 4.4 1 6.3L12 17.5 6.5 20.4l1-6.3L3 9.7l6.2-.9z"/>',
			'edit'   => '<path d="M4 17.2V20h2.8L17 9.8 14.2 7zM19.7 7.1a1 1 0 0 0 0-1.4l-1.4-1.4a1 1 0 0 0-1.4 0L15.6 5.6l2.8 2.8z"/>',
			'smile'  => '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm-3.5-9A1.5 1.5 0 1 0 8.5 8a1.5 1.5 0 0 0 0 3zm7 0A1.5 1.5 0 1 0 15.5 8a1.5 1.5 0 0 0 0 3zM12 17.5c2.3 0 4.3-1.5 5-3.5H7c.7 2 2.7 3.5 5 3.5z"/>',
			'check'  => '<path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/>',
			'write'  => '<path d="M3 17.2V21h3.8l11-11-3.8-3.8zM20.7 7a1 1 0 0 0 0-1.4L18.4 3.3a1 1 0 0 0-1.4 0l-1.8 1.8L19 8.8z"/>',
		);
		if ( 'sprite' === $name ) {
			$out = '<svg xmlns="http://www.w3.org/2000/svg" class="lkdp-sprite" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden">';
			foreach ( $p as $k => $path ) {
				$out .= '<symbol id="lkdp-i-' . $k . '" viewBox="0 0 24 24">' . $path . '</symbol>';
			}
			return $out . '</svg>';
		}
		if ( ! isset( $p[ $name ] ) ) {
			return '';
		}
		self::$cache['icons'] = true;
		return '<svg class="lkdp-i" width="16" height="16" aria-hidden="true" focusable="false" fill="currentColor"><use href="#lkdp-i-' . $name . '"></use></svg>';
	}

	/**
	 * Print the icon sprite once (in the comment area, or in the footer for other places).
	 *
	 * @return string
	 */
	public static function sprite() {
		if ( ! empty( self::$cache['sprite'] ) ) {
			return '';
		}
		self::$cache['sprite'] = true;
		return self::icon( 'sprite' );
	}

	/**
	 * Footer: sprite for icons used outside a comment area (profile page, boxes).
	 */
	public static function footer_sprite() {
		if ( ! empty( self::$cache['icons'] ) ) {
			echo self::sprite(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		}
	}

	/**
	 * Pinned top-level comments.
	 *
	 * @param int $post_id Post.
	 * @return WP_Comment[]
	 */
	public static function pinned( $post_id ) {
		$q = self::base_query( $post_id ) + array(
			'parent'     => 0,
			'meta_key'   => '_lkdp_pinned', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Few rows.
			'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Few rows.
			'orderby'    => 'comment_date_gmt',
			'order'      => 'ASC',
			'number'     => 5,
		);
		return get_comments( $q );
	}

	/**
	 * All replies under the given top-level comments, grouped by parent (oldest first).
	 *
	 * @param int   $post_id Post.
	 * @param int[] $root_ids Root IDs.
	 * @return array parent_id => WP_Comment[]
	 */
	public static function replies( $post_id, $root_ids ) {
		$by     = array();
		$ids    = array_map( 'intval', $root_ids );
		$guard  = 0;
		while ( $ids && $guard < 30 ) {
			++$guard;
			$kids = get_comments(
				self::base_query( $post_id ) + array(
					'parent__in' => $ids,
					'orderby'    => 'comment_date_gmt',
					'order'      => 'ASC',
				)
			);
			$ids  = array();
			foreach ( $kids as $k ) {
				$by[ (int) $k->comment_parent ][] = $k;
				$ids[]                            = (int) $k->comment_ID;
			}
		}
		return $by;
	}

	/**
	 * Build the render context.
	 *
	 * @param WP_Post      $post     Post.
	 * @param WP_Comment[] $comments All comments that will be rendered (for badges in one query).
	 * @return array
	 */
	public static function context( $post, $comments = array() ) {
		$design  = class_exists( 'LKDP_Designer' ) ? LKDP_Designer::current() : array( 'style' => 'cards', 'date_format' => 'relative', 'date_custom' => '', 'pagination' => 'load_more', 'avatar_size' => 0, 'avatar_shape' => 'circle', 'badges' => 'on' );
		$authors = array( (int) $post->post_author );
		$co      = get_post_meta( $post->ID, '_lkbp_coauthors', true );
		if ( is_array( $co ) ) {
			$authors = array_merge( $authors, array_map( 'intval', $co ) );
		}
		$keys = array();
		foreach ( $comments as $c ) {
			$keys[ self::author_key( $c ) ] = true;
		}
		$community = array();
		if ( $keys && class_exists( 'LKDP_Community' ) && 'off' !== $design['badges'] ) {
			$community = LKDP_Community::badges_for( array_keys( $keys ) );
		}
		$avatar = (int) $design['avatar_size'];
		if ( $avatar <= 0 ) {
			$avatar = class_exists( 'LKDP_Designer' ) ? LKDP_Designer::style_avatar( $design['style'] ) : 44;
		}
		self::$ctx = array(
			'post'       => $post,
			'settings'   => self::settings(),
			'design'     => $design,
			'authors'    => array_unique( $authors ),
			'community'  => $community,
			'reactions'  => self::reactions(),
			'depth'      => (int) self::get( 'depth' ),
			'avatar'     => $avatar,
			'open'       => comments_open( $post ),
			'moderator'  => current_user_can( 'edit_post', $post->ID ),
		);
		return self::$ctx;
	}

	/**
	 * Current context.
	 *
	 * @return array
	 */
	public static function ctx() {
		return self::$ctx ? self::$ctx : self::context( get_post() );
	}

	/**
	 * The whole comment area of a post (HTML).
	 *
	 * @param WP_Post|int $post Post.
	 * @return string
	 */
	public static function render_section( $post ) {
		$post = get_post( $post );
		if ( ! $post || self::$printed ) {
			return '';
		}
		if ( post_password_required( $post ) ) {
			return '';
		}
		if ( ! comments_open( $post ) && ! get_comments_number( $post ) ) {
			return '';
		}
		self::$printed = true;
		self::enqueue();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list options.
		$sort  = isset( $_GET['lkdp_sort'] ) ? sanitize_key( wp_unslash( $_GET['lkdp_sort'] ) ) : (string) self::get( 'sort' );
		$sort  = in_array( $sort, array( 'best', 'newest', 'oldest' ), true ) ? $sort : 'best';
		$page  = isset( $_GET['lkdp_cp'] ) ? max( 1, absint( $_GET['lkdp_cp'] ) ) : 1;
		$topic = isset( $_GET['lkdp_topic'] ) ? sanitize_title( wp_unslash( $_GET['lkdp_topic'] ) ) : '';
		$feat  = ! empty( $_GET['lkdp_featured'] ) ? 1 : 0;
		$link  = isset( $_GET['lkdp_c'] ) ? absint( $_GET['lkdp_c'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Comment filters read the global post.
		setup_postdata( $post );

		$filtered = '' !== $topic || $feat;
		$pinned   = ( 1 === $page && ! $filtered ) ? self::pinned( $post->ID ) : array();
		$pin_ids  = wp_list_pluck( $pinned, 'comment_ID' );
		$all_pins = $filtered ? array() : self::pinned_ids( $post->ID );
		list( $roots, $total, $pages ) = self::query_roots(
			$post->ID,
			array(
				'page'     => $page,
				'sort'     => $sort,
				'topic'    => $topic,
				'featured' => $feat,
				'exclude'  => $all_pins,
			)
		);
		$linked = array();
		if ( $link ) {
			$root = self::root_of( $link );
			if ( $root && (int) $root->comment_post_ID === (int) $post->ID && ! in_array( (int) $root->comment_ID, array_map( 'intval', array_merge( wp_list_pluck( $roots, 'comment_ID' ), $pin_ids ) ), true ) && self::visible( $root ) ) {
				$linked = array( $root );
				$roots  = array_values(
					array_filter(
						$roots,
						static function ( $r ) use ( $root ) {
							return (int) $r->comment_ID !== (int) $root->comment_ID;
						}
					)
				);
			}
		}
		$all_roots = array_merge( $linked, $pinned, $roots );
		$replies   = self::replies( $post->ID, wp_list_pluck( $all_roots, 'comment_ID' ) );
		$flat      = $all_roots;
		foreach ( $replies as $list ) {
			$flat = array_merge( $flat, $list );
		}
		$ctx = self::context( $post, $flat );

		$vars = array(
			'post'     => $post,
			'ctx'      => $ctx,
			'sort'     => $sort,
			'page'     => $page,
			'pages'    => $pages,
			'total'    => $total,
			'topic'    => $topic,
			'featured' => $feat,
			'linked'   => $linked,
			'pinned'   => $pinned,
			'roots'    => $roots,
			'replies'  => $replies,
			'has_feat' => self::has_featured( $post->ID ),
		);
		$html = self::load( 'comments-section', $vars );
		wp_reset_postdata();
		return $html;
	}

	/**
	 * IDs of pinned top-level comments.
	 *
	 * @param int $post_id Post.
	 * @return int[]
	 */
	private static function pinned_ids( $post_id ) {
		return array_map( 'intval', wp_list_pluck( self::pinned( $post_id ), 'comment_ID' ) );
	}

	/**
	 * Any featured discussion on this post?
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	public static function has_featured( $post_id ) {
		return (bool) get_comments(
			array(
				'post_id'    => (int) $post_id,
				'status'     => 'approve',
				'parent'     => 0,
				'count'      => true,
				'meta_key'   => '_lkdp_featured', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Few rows.
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Few rows.
			)
		);
	}

	/**
	 * May the current visitor see this comment?
	 *
	 * @param WP_Comment $c Comment.
	 * @return bool
	 */
	public static function visible( $c ) {
		if ( '1' === (string) $c->comment_approved ) {
			$post = get_post( $c->comment_post_ID );
			return $post && ! post_password_required( $post ) && ( 'publish' === $post->post_status || current_user_can( 'read_post', $post->ID ) );
		}
		if ( '0' === (string) $c->comment_approved ) {
			return self::is_mine( $c ) || current_user_can( 'edit_comment', $c->comment_ID );
		}
		return false;
	}

	/**
	 * Top-level ancestor.
	 *
	 * @param int $id Comment ID.
	 * @return WP_Comment|null
	 */
	public static function root_of( $id ) {
		$c     = get_comment( $id );
		$guard = 0;
		while ( $c && $c->comment_parent && $guard < 50 ) {
			$c = get_comment( $c->comment_parent );
			++$guard;
		}
		return $c ? $c : null;
	}

	/**
	 * Depth (1 = top level).
	 *
	 * @param WP_Comment $c Comment.
	 * @return int
	 */
	public static function depth_of( $c ) {
		$d     = 1;
		$guard = 0;
		while ( $c && $c->comment_parent && $guard < 50 ) {
			$c = get_comment( $c->comment_parent );
			++$d;
			++$guard;
		}
		return $d;
	}

	/**
	 * Load a template into a string.
	 *
	 * @param string $name Template name (templates/<name>.php).
	 * @param array  $vars Variables.
	 * @return string
	 */
	public static function load( $name, $vars = array() ) {
		$file = LKDP_DIR . 'templates/' . $name . '.php';
		/**
		 * Template file used for part of the comment area (themes can override).
		 *
		 * @param string $file Path.
		 * @param string $name Template name.
		 */
		$file = (string) apply_filters( 'lkdp_template', $file, $name );
		if ( ! file_exists( $file ) ) {
			return '';
		}
		ob_start();
		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Template variables.
		include $file;
		return (string) ob_get_clean();
	}

	/**
	 * One comment with its replies.
	 *
	 * @param WP_Comment $c       Comment.
	 * @param int        $depth   Depth.
	 * @param array      $replies parent => children.
	 * @param array      $extra   Flags: pinned, linked, reply_to (name).
	 * @return string
	 */
	public static function render_thread( $c, $depth, $replies, $extra = array() ) {
		$ctx      = self::ctx();
		$max      = max( 1, (int) $ctx['depth'] );
		$id       = (int) $c->comment_ID;
		$children = isset( $replies[ $id ] ) ? $replies[ $id ] : array();
		$inner    = '';
		if ( $children ) {
			if ( $depth < $max ) {
				foreach ( $children as $k ) {
					$inner .= self::render_thread( $k, $depth + 1, $replies );
				}
			}
		}
		$html = self::render_item( $c, $depth, $extra, $inner );
		if ( $children && $depth >= $max ) {
			// Deeper replies continue at this level, oldest first, each saying whom it answers.
			$flat = self::flatten( $children, $replies );
			foreach ( $flat as $k ) {
				$html .= self::render_item( $k, $depth, array( 'reply_to' => get_comment_author( $k->comment_parent ) ), '' );
			}
		}
		return $html;
	}

	/**
	 * All descendants as one list, oldest first.
	 *
	 * @param WP_Comment[] $children Children.
	 * @param array        $replies  parent => children.
	 * @return WP_Comment[]
	 */
	private static function flatten( $children, $replies ) {
		$out = array();
		foreach ( $children as $k ) {
			$out[] = $k;
			if ( isset( $replies[ (int) $k->comment_ID ] ) ) {
				$out = array_merge( $out, self::flatten( $replies[ (int) $k->comment_ID ], $replies ) );
			}
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcmp( $a->comment_date_gmt, $b->comment_date_gmt );
			}
		);
		return $out;
	}

	/**
	 * One comment (<li>), with already-rendered child HTML.
	 *
	 * @param WP_Comment $c     Comment.
	 * @param int        $depth Depth.
	 * @param array      $extra Flags.
	 * @param string     $inner Children HTML.
	 * @return string
	 */
	public static function render_item( $c, $depth, $extra, $inner ) {
		$ctx = self::ctx();
		return self::load(
			'comments-item',
			array(
				'comment'  => $c,
				'depth'    => (int) $depth,
				'ctx'      => $ctx,
				'extra'    => $extra,
				'children' => $inner,
				'info'     => self::info( $c, $ctx ),
			)
		);
	}

	/**
	 * Everything a template needs about one comment.
	 *
	 * @param WP_Comment $c   Comment.
	 * @param array      $ctx Context.
	 * @return array
	 */
	public static function info( $c, $ctx ) {
		$key    = self::author_key( $c );
		$badges = array();
		$uid    = (int) $c->user_id;
		if ( $uid && in_array( $uid, $ctx['authors'], true ) ) {
			$badges[] = array(
				'key'   => 'author',
				'label' => __( 'Author', 'lekhana-discussion-pro' ),
				'title' => __( 'Wrote this article', 'lekhana-discussion-pro' ),
			);
		} elseif ( $uid && self::is_staff( $uid ) ) {
			$badges[] = array(
				'key'   => 'team',
				'label' => __( 'Team', 'lekhana-discussion-pro' ),
				'title' => sprintf(
					/* translators: %s: site name. */
					__( 'Works on %s', 'lekhana-discussion-pro' ),
					get_bloginfo( 'name' )
				),
			);
		}
		$community = isset( $ctx['community'][ $key ] ) ? $ctx['community'][ $key ] : array();
		if ( ! empty( $community['badges'] ) ) {
			foreach ( $community['badges'] as $b ) {
				$badges[] = array(
					'key'   => 'c-' . $b['key'],
					'label' => $b['label'],
					'title' => isset( $b['desc'] ) ? $b['desc'] : $b['label'],
					'icon'  => isset( $b['icon'] ) ? $b['icon'] : '',
				);
			}
		}
		$badges = (array) apply_filters( 'lkdp_comment_badges', $badges, $c );

		$reactions = get_comment_meta( $c->comment_ID, '_lkdp_reactions', true );
		$time      = strtotime( $c->comment_date_gmt . ' UTC' );
		$d         = $ctx['design'];
		if ( 'absolute' === $d['date_format'] ) {
			$date = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time );
		} elseif ( 'custom' === $d['date_format'] && '' !== $d['date_custom'] ) {
			$date = wp_date( $d['date_custom'], $time );
		} else {
			/* translators: %s: time like "3 hours". */
			$date = sprintf( __( '%s ago', 'lekhana-discussion-pro' ), human_time_diff( $time, time() ) );
		}
		$url = get_comment_author_url( $c );
		return array(
			'key'       => $key,
			'name'      => get_comment_author( $c ),
			'url'       => ( $url && 'http://' !== $url ) ? $url : '',
			'avatar'    => get_avatar( $c, $ctx['avatar'], '', '', array( 'class' => 'lkdp-avatar', 'loading' => 'lazy' ) ),
			'badges'    => $badges,
			'level'     => isset( $community['level'] ) ? $community['level'] : null,
			'points'    => isset( $community['points'] ) ? (int) $community['points'] : null,
			'count'     => isset( $community['comments'] ) ? (int) $community['comments'] : null,
			'score'     => (int) get_comment_meta( $c->comment_ID, '_lkdp_score', true ),
			'reactions' => is_array( $reactions ) ? array_filter( array_map( 'intval', $reactions ) ) : array(),
			'pinned'    => (bool) get_comment_meta( $c->comment_ID, '_lkdp_pinned', true ),
			'featured'  => (bool) get_comment_meta( $c->comment_ID, '_lkdp_featured', true ),
			'edited'    => (int) get_comment_meta( $c->comment_ID, '_lkdp_edited', true ),
			'topic'     => (string) get_comment_meta( $c->comment_ID, '_lkdp_thread', true ),
			'answered'  => (bool) get_comment_meta( $c->comment_ID, '_lkdp_answered', true ),
			'time'      => $time,
			'iso'       => gmdate( 'c', $time ),
			'date'      => $date,
			'full_date' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ),
			'link'      => get_comment_link( $c ),
			'pending'   => '0' === (string) $c->comment_approved,
			'text'      => apply_filters( 'comment_text', get_comment_text( $c ), $c, array() ),
		);
	}

	/**
	 * Does the user have a "Team" role?
	 *
	 * @param int $uid User.
	 * @return bool
	 */
	public static function is_staff( $uid ) {
		if ( ! isset( self::$cache['staff'][ $uid ] ) ) {
			$u                             = get_userdata( $uid );
			self::$cache['staff'][ $uid ] = $u && array_intersect( (array) $u->roles, (array) self::get( 'staff_roles' ) );
		}
		return (bool) self::$cache['staff'][ $uid ];
	}

	/**
	 * Our permalink format so a comment on any page of the list can be opened: ?lkdp_c=<id>#comment-<id>.
	 *
	 * @param string     $link    Link.
	 * @param WP_Comment $comment Comment.
	 * @return string
	 */
	public static function comment_link( $link, $comment ) {
		if ( ! $comment || ! self::enabled_for( $comment->comment_post_ID ) || self::preview_key() ) {
			return $link;
		}
		$base = get_permalink( $comment->comment_post_ID );
		if ( ! $base ) {
			return $link;
		}
		return add_query_arg( 'lkdp_c', (int) $comment->comment_ID, $base ) . '#comment-' . (int) $comment->comment_ID;
	}

	/* ---------------------------------------------------------------------------------------------
	 * Posting (wp-comments-post.php stays the endpoint)
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Is this an AJAX post from our form?
	 *
	 * @return bool
	 */
	private static function is_ajax_post() {
		return ! empty( $_POST['lkdp_ajax'] ) && isset( $_SERVER['SCRIPT_NAME'] ) && 'wp-comments-post.php' === basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- wp-comments-post.php handles the submission; this only changes the response format.
	}

	/**
	 * Errors from wp-comments-post.php as JSON for our AJAX form.
	 */
	public static function ajax_errors() {
		if ( self::is_ajax_post() ) {
			add_filter(
				'wp_die_handler',
				static function () {
					return array( __CLASS__, 'die_json' );
				}
			);
		}
	}

	/**
	 * Send a wp_die() as JSON.
	 *
	 * @param string|WP_Error $message Message.
	 * @param string          $title   Title.
	 * @param array           $args    Args.
	 */
	public static function die_json( $message, $title = '', $args = array() ) {
		unset( $title );
		if ( is_wp_error( $message ) ) {
			$message = $message->get_error_message();
		}
		$code = is_array( $args ) && isset( $args['response'] ) ? (int) $args['response'] : 400;
		if ( $code < 400 ) {
			$code = 400;
		}
		wp_send_json(
			array(
				'ok'      => false,
				'message' => trim( wp_strip_all_tags( (string) $message ) ),
			),
			$code
		);
	}

	/**
	 * After a comment is saved by wp-comments-post.php: answer our AJAX form with the rendered comment.
	 *
	 * @param string     $location Redirect.
	 * @param WP_Comment $comment  Comment.
	 * @return string
	 */
	public static function ajax_response( $location, $comment ) {
		if ( ! self::is_ajax_post() || ! $comment instanceof WP_Comment ) {
			return $location;
		}
		$post = get_post( $comment->comment_post_ID );
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Comment filters read the global post.
		setup_postdata( $post );
		$comment = get_comment( $comment->comment_ID );
		self::context( $post, array( $comment ) );
		$depth = min( self::depth_of( $comment ), max( 1, (int) self::get( 'depth' ) ) );
		$extra = array();
		if ( self::depth_of( $comment ) > (int) self::get( 'depth' ) ) {
			$extra['reply_to'] = get_comment_author( $comment->comment_parent );
		}
		$status = wp_get_comment_status( $comment );
		if ( 'spam' === $status || 'trash' === $status ) {
			wp_send_json(
				array(
					'ok'      => true,
					'status'  => $status,
					'message' => __( 'Thanks! Your comment is waiting for approval.', 'lekhana-discussion-pro' ),
				)
			);
		}
		wp_send_json(
			array(
				'ok'       => true,
				'id'       => (int) $comment->comment_ID,
				'parent'   => (int) $comment->comment_parent,
				'depth'    => $depth,
				'status'   => $status,
				'html'     => self::render_item( $comment, $depth, $extra, '' ),
				'count'    => (int) get_comments_number( $post ),
				'editable' => self::edit_info( $comment ),
			)
		);
		return $location;
	}

	/**
	 * New comment: key, topic, edit key for visitors, mentions, follow checkbox.
	 *
	 * @param int        $id       Comment ID.
	 * @param int|string $approved 1, 0, spam, trash.
	 * @param array      $data     Comment data.
	 */
	public static function on_comment( $id, $approved, $data ) {
		$c = get_comment( $id );
		if ( ! $c ) {
			return;
		}
		update_comment_meta( $id, '_lkdp_key', self::author_key( $c ) );
		if ( '' === get_comment_meta( $id, '_lkdp_score', true ) ) {
			update_comment_meta( $id, '_lkdp_score', 0 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Extra fields of the normal WordPress comment form (wp-comments-post.php accepts visitors without a nonce).
		if ( ! $c->comment_parent && isset( $_POST['lkdp_topic'] ) ) {
			$topic = sanitize_title( wp_unslash( $_POST['lkdp_topic'] ) );
			if ( '' !== $topic && isset( self::topics()[ $topic ] ) ) {
				update_comment_meta( $id, '_lkdp_thread', $topic );
			}
		}
		$follow = ! empty( $_POST['lkdp_follow'] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( ! $c->user_id && (int) self::get( 'edit_minutes' ) > 0 && ! headers_sent() ) {
			$token = wp_generate_password( 24, false );
			update_comment_meta( $id, '_lkdp_edit_key', wp_hash( $token ) );
			setcookie( 'lkdp_edit_' . $id, $token, time() + (int) self::get( 'edit_minutes' ) * MINUTE_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
			$_COOKIE[ 'lkdp_edit_' . $id ] = $token;
		}
		if ( self::get( 'mentions' ) ) {
			$found = self::find_mentions( $c );
			if ( $found ) {
				update_comment_meta( $id, '_lkdp_mentions', $found );
				if ( 1 === $approved || '1' === $approved ) {
					self::fire_mentions( $c );
				}
			}
		}
		if ( $follow && self::get( 'follow' ) && class_exists( 'LKDP_Subscriptions' ) && 'spam' !== $approved ) {
			$root = self::root_of( $id );
			LKDP_Subscriptions::add( $c->comment_author_email, (int) $c->user_id, (int) $c->comment_post_ID, $root ? (int) $root->comment_ID : 0 );
		}
		unset( $data );
	}

	/**
	 * Comment approved later: mentions go out then.
	 *
	 * @param string     $new New status.
	 * @param string     $old Old status.
	 * @param WP_Comment $c   Comment.
	 */
	public static function on_status( $new, $old, $c ) {
		if ( 'approved' === $new && 'approved' !== $old ) {
			self::fire_mentions( $c );
		}
	}

	/**
	 * People taking part in a post's discussion (+ the post's authors): key => [name, user_id, email].
	 *
	 * @param int $post_id Post.
	 * @return array
	 */
	public static function participants( $post_id ) {
		$out  = array();
		$post = get_post( $post_id );
		if ( ! $post ) {
			return $out;
		}
		$authors = array( (int) $post->post_author );
		$co      = get_post_meta( $post->ID, '_lkbp_coauthors', true );
		if ( is_array( $co ) ) {
			$authors = array_merge( $authors, array_map( 'intval', $co ) );
		}
		foreach ( array_unique( $authors ) as $uid ) {
			$u = get_userdata( $uid );
			if ( $u ) {
				$out[ 'u:' . $uid ] = array(
					'name'  => $u->display_name,
					'user'  => $uid,
					'email' => $u->user_email,
				);
			}
		}
		$comments = get_comments(
			array(
				'post_id' => $post->ID,
				'status'  => 'approve',
				'type'    => 'comment',
				'number'  => 500,
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
			)
		);
		foreach ( $comments as $c ) {
			$k = self::author_key( $c );
			if ( ! isset( $out[ $k ] ) && '' !== trim( $c->comment_author ) ) {
				$out[ $k ] = array(
					'name'  => $c->comment_author,
					'user'  => (int) $c->user_id,
					'email' => $c->comment_author_email,
				);
			}
		}
		return $out;
	}

	/**
	 * Mentions in a comment: [[key, name], ...].
	 *
	 * @param WP_Comment $c Comment.
	 * @return array
	 */
	public static function find_mentions( $c ) {
		if ( false === strpos( $c->comment_content, '@' ) ) {
			return array();
		}
		$people = self::participants( $c->comment_post_ID );
		uasort(
			$people,
			static function ( $a, $b ) {
				return strlen( $b['name'] ) - strlen( $a['name'] );
			}
		);
		$text  = $c->comment_content;
		$found = array();
		$own   = self::author_key( $c );
		foreach ( $people as $k => $p ) {
			if ( $k === $own ) {
				continue;
			}
			$pos = mb_stripos( $text, '@' . $p['name'] );
			if ( false !== $pos ) {
				$found[] = array( $k, $p['name'] );
				// Don't match a shorter name inside this one.
				$text = str_ireplace( '@' . $p['name'], ' ', $text );
			}
		}
		return array_slice( $found, 0, 20 );
	}

	/**
	 * Fire "lkdp_mention" once per comment.
	 *
	 * @param WP_Comment $c Comment.
	 */
	private static function fire_mentions( $c ) {
		$list = get_comment_meta( $c->comment_ID, '_lkdp_mentions', true );
		if ( ! is_array( $list ) || ! $list || get_comment_meta( $c->comment_ID, '_lkdp_mention_sent', true ) ) {
			return;
		}
		update_comment_meta( $c->comment_ID, '_lkdp_mention_sent', time() );
		$people  = self::participants( $c->comment_post_ID );
		$targets = array();
		foreach ( $list as $m ) {
			if ( isset( $people[ $m[0] ] ) ) {
				$targets[] = $people[ $m[0] ]['user'] ? (int) $people[ $m[0] ]['user'] : $people[ $m[0] ]['email'];
			}
		}
		if ( $targets ) {
			/**
			 * People were mentioned in an approved comment.
			 *
			 * @param int   $comment_id Comment.
			 * @param array $targets    User IDs (int) and e-mail addresses (string).
			 */
			do_action( 'lkdp_mention', (int) $c->comment_ID, array_values( array_unique( $targets ) ) );
		}
	}

	/**
	 * Highlight mentions in the comment text.
	 *
	 * @param string          $text    Text.
	 * @param WP_Comment|null $comment Comment.
	 * @return string
	 */
	public static function mention_markup( $text, $comment = null ) {
		if ( ! $comment instanceof WP_Comment || is_admin() || false === strpos( $text, '@' ) ) {
			return $text;
		}
		$list = get_comment_meta( $comment->comment_ID, '_lkdp_mentions', true );
		if ( ! is_array( $list ) || ! $list ) {
			return $text;
		}
		foreach ( $list as $m ) {
			$name = esc_html( $m[1] );
			$tag  = self::get( 'profiles' ) && self::valid_key( $m[0] ) ? '<a class="lkdp-mention" href="' . esc_url( self::profile_url( $m[0] ) ) . '" data-lkdp-profile="' . esc_attr( $m[0] ) . '">@' . $name . '</a>' : '<span class="lkdp-mention">@' . $name . '</span>';
			$text = preg_replace( '/(^|[\s>(])@' . preg_quote( $name, '/' ) . '/iu', '$1' . str_replace( '$', '\$', $tag ), $text, 1 );
		}
		return $text;
	}

	/* ---------------------------------------------------------------------------------------------
	 * REST
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Routes under lkdp/v1.
	 */
	public static function routes() {
		$public = '__return_true';
		register_rest_route(
			'lkdp/v1',
			'/thread',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_list' ),
				'permission_callback' => $public,
				'args'                => array(
					'post' => array(
						'type'     => 'integer',
						'required' => true,
					),
				),
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/state',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_state' ),
				'permission_callback' => $public,
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/participants',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_participants' ),
				'permission_callback' => $public,
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/profile',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_profile' ),
				'permission_callback' => $public,
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/edit',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_edit' ),
				'permission_callback' => array( __CLASS__, 'same_origin' ),
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/moderate',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_moderate' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/report',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_report' ),
				'permission_callback' => array( __CLASS__, 'same_origin' ),
			)
		);
		register_rest_route(
			'lkdp/v1',
			'/block',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_block' ),
				'permission_callback' => array( __CLASS__, 'same_origin' ),
			)
		);
	}

	/**
	 * Write requests from visitors must come from this site's pages.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return bool|WP_Error
	 */
	public static function same_origin( $req ) {
		$from = $req->get_header( 'origin' );
		if ( ! $from ) {
			$from = $req->get_header( 'referer' );
		}
		if ( ! $from ) {
			return true; // Non-browser client: no ambient cookies to abuse.
		}
		$host = wp_parse_url( $from, PHP_URL_HOST );
		if ( $host && strtolower( $host ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return true;
		}
		return new WP_Error( 'lkdp_origin', __( 'Please use the form on the site.', 'lekhana-discussion-pro' ), array( 'status' => 403 ) );
	}

	/**
	 * A readable post for REST calls.
	 *
	 * @param int $id Post ID.
	 * @return WP_Post|WP_Error
	 */
	private static function rest_post( $id ) {
		$post = get_post( absint( $id ) );
		if ( ! $post || ! self::enabled_for( $post ) || post_password_required( $post ) || ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post->ID ) ) ) {
			return new WP_Error( 'lkdp_post', __( 'This article is not available.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		return $post;
	}

	/**
	 * GET /comments – a page of discussions as HTML.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_list( $req ) {
		$post = self::rest_post( $req['post'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Comment filters read the global post.
		setup_postdata( $post );
		$sort   = in_array( $req['sort'], array( 'best', 'newest', 'oldest' ), true ) ? $req['sort'] : (string) self::get( 'sort' );
		$topic  = sanitize_title( (string) $req['topic'] );
		$feat   = $req['featured'] ? 1 : 0;
		$page   = max( 1, absint( $req['page'] ) );
		$pins   = ( '' === $topic && ! $feat ) ? self::pinned_ids( $post->ID ) : array();
		$skip   = array_filter( array_map( 'absint', explode( ',', (string) $req['skip'] ) ) );
		list( $roots, $total, $pages ) = self::query_roots(
			$post->ID,
			array(
				'page'     => $page,
				'sort'     => $sort,
				'topic'    => $topic,
				'featured' => $feat,
				'exclude'  => array_merge( $pins, $skip ),
			)
		);
		$pinned = ( 1 === $page && $pins ) ? self::pinned( $post->ID ) : array();
		$all    = array_merge( $pinned, $roots );
		$rep    = self::replies( $post->ID, wp_list_pluck( $all, 'comment_ID' ) );
		$flat   = $all;
		foreach ( $rep as $l ) {
			$flat = array_merge( $flat, $l );
		}
		self::context( $post, $flat );
		$html = '';
		foreach ( $pinned as $c ) {
			$html .= self::render_thread( $c, 1, $rep, array( 'pinned' => true ) );
		}
		foreach ( $roots as $c ) {
			$html .= self::render_thread( $c, 1, $rep );
		}
		if ( '' === $html ) {
			$html = self::load( 'comments-empty', array( 'filtered' => '' !== $topic || $feat ) );
		}
		wp_reset_postdata();
		return array(
			'html'  => $html,
			'page'  => $page,
			'pages' => $pages,
			'total' => $total,
			'more'  => $page < $pages,
			'nav'   => self::pagination_html( $post, $page, $pages, $sort, $topic, $feat ),
		);
	}

	/**
	 * Numbered page links.
	 *
	 * @param WP_Post $post  Post.
	 * @param int     $page  Current.
	 * @param int     $pages Total.
	 * @param string  $sort  Sort.
	 * @param string  $topic Topic.
	 * @param int     $feat  Featured filter.
	 * @return string
	 */
	public static function pagination_html( $post, $page, $pages, $sort, $topic, $feat ) {
		if ( $pages < 2 ) {
			return '';
		}
		$base  = get_permalink( $post );
		$links = '';
		for ( $i = 1; $i <= $pages; $i++ ) {
			if ( $pages > 7 && $i > 2 && $i < $pages - 1 && abs( $i - $page ) > 1 ) {
				if ( 3 === $i || $pages - 2 === $i ) {
					$links .= '<span class="lkdp-pages__gap" aria-hidden="true">…</span>';
				}
				continue;
			}
			$url    = add_query_arg(
				array_filter(
					array(
						'lkdp_cp'       => $i > 1 ? $i : null,
						'lkdp_sort'     => $sort !== self::get( 'sort' ) ? $sort : null,
						'lkdp_topic'    => '' !== $topic ? $topic : null,
						'lkdp_featured' => $feat ? 1 : null,
					)
				),
				$base
			) . '#lkdp-comments';
			$links .= $i === $page
				? '<span class="lkdp-pages__cur" aria-current="page">' . (int) $i . '</span>'
				: '<a class="lkdp-pages__link" href="' . esc_url( $url ) . '" data-page="' . (int) $i . '">' . (int) $i . '</a>';
		}
		return '<nav class="lkdp-pages" aria-label="' . esc_attr__( 'Comment pages', 'lekhana-discussion-pro' ) . '">' . $links . '</nav>';
	}

	/**
	 * Editing info for the owner: [raw, until] or null.
	 *
	 * @param WP_Comment $c Comment.
	 * @return array|null
	 */
	public static function edit_info( $c ) {
		$min = (int) self::get( 'edit_minutes' );
		if ( $min <= 0 || in_array( (string) $c->comment_approved, array( 'spam', 'trash' ), true ) ) {
			return null;
		}
		$until = strtotime( $c->comment_date_gmt . ' UTC' ) + $min * MINUTE_IN_SECONDS;
		if ( $until < time() ) {
			return null;
		}
		$ok = false;
		if ( get_current_user_id() ) {
			$ok = (int) $c->user_id === get_current_user_id();
		} else {
			$name  = 'lkdp_edit_' . (int) $c->comment_ID;
			$token = isset( $_COOKIE[ $name ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) : '';
			$hash  = (string) get_comment_meta( $c->comment_ID, '_lkdp_edit_key', true );
			$ok    = '' !== $token && '' !== $hash && hash_equals( $hash, wp_hash( $token ) );
		}
		if ( ! $ok ) {
			return null;
		}
		return array(
			'raw'   => $c->comment_content,
			'until' => $until,
		);
	}

	/**
	 * GET /state – what this visitor did (votes, blocks, follows, editable comments). Kept out of the page HTML
	 * so pages stay cacheable.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_state( $req ) {
		global $wpdb;
		$post = self::rest_post( $req['post'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$me    = self::viewer_key( true );
		$votes = array();
		if ( class_exists( 'LKDP_Votes' ) ) {
			$votes = LKDP_Votes::mine( $post->ID, $me );
		}
		$blocked = array();
		if ( self::get( 'blocking' ) ) {
			$table   = LKDP_Install::table( 'blocks' );
			$blocked = $wpdb->get_col( $wpdb->prepare( "SELECT blocked_key FROM {$table} WHERE blocker_key = %s", $me ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		}
		$follows = array(
			'article' => false,
			'roots'   => array(),
		);
		$email   = '';
		if ( get_current_user_id() ) {
			$email = wp_get_current_user()->user_email;
		} else {
			$cm    = wp_get_current_commenter();
			$email = $cm['comment_author_email'];
		}
		if ( class_exists( 'LKDP_Subscriptions' ) && ( $email || get_current_user_id() ) ) {
			$follows = LKDP_Subscriptions::following( $post->ID, $email, get_current_user_id() );
		}
		$editable = array();
		$ids      = array_filter( array_map( 'absint', explode( ',', (string) $req['ids'] ) ) );
		if ( (int) self::get( 'edit_minutes' ) > 0 ) {
			$mine_q = array(
				'post_id'            => $post->ID,
				'status'             => 'all',
				'date_query'         => array(
					array(
						'after'  => gmdate( 'Y-m-d H:i:s', time() - (int) self::get( 'edit_minutes' ) * MINUTE_IN_SECONDS ),
						'column' => 'comment_date_gmt',
					),
				),
				'number'             => 50,
			);
			if ( get_current_user_id() ) {
				$mine_q['user_id'] = get_current_user_id();
			} elseif ( $email ) {
				$mine_q['author_email'] = $email;
			} elseif ( $ids ) {
				$mine_q['comment__in'] = $ids;
			} else {
				$mine_q = null;
			}
			if ( $mine_q ) {
				foreach ( get_comments( $mine_q ) as $c ) {
					$e = self::edit_info( $c );
					if ( $e ) {
						$editable[ (int) $c->comment_ID ] = $e;
					}
				}
			}
		}
		$reported = array();
		if ( self::get( 'reports' ) ) {
			$table    = LKDP_Install::table( 'reports' );
			$reported = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT r.comment_id FROM {$table} r INNER JOIN {$wpdb->comments} c ON c.comment_ID = r.comment_id WHERE r.reporter_key = %s AND c.comment_post_ID = %d", $me, $post->ID ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		}
		$user = wp_get_current_user();
		return array(
			'me'       => array(
				'key'       => get_current_user_id() ? 'u:' . get_current_user_id() : ( $email ? self::email_key( $email ) : '' ),
				'logged_in' => is_user_logged_in(),
				'moderator' => current_user_can( 'edit_post', $post->ID ),
				'name'      => $user->exists() ? $user->display_name : '',
				'can_vote'  => is_user_logged_in() || self::get( 'guest_votes' ),
				'email'     => (bool) $email,
			),
			'votes'    => (object) $votes,
			'blocked'  => array_values( $blocked ),
			'follows'  => $follows,
			'editable' => (object) $editable,
			'reported' => $reported,
		);
	}

	/**
	 * GET /participants – names for @mention suggestions.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_participants( $req ) {
		$post = self::rest_post( $req['post'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$out = array();
		foreach ( self::participants( $post->ID ) as $k => $p ) {
			$out[] = array(
				'key'    => $k,
				'name'   => $p['name'],
				'avatar' => get_avatar_url( $p['user'] ? $p['user'] : $p['email'], array( 'size' => 48 ) ),
			);
		}
		return $out;
	}

	/**
	 * GET /profile?key= – data for the profile card.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_profile( $req ) {
		$key = (string) $req['key'];
		if ( ! self::get( 'profiles' ) || ! self::valid_key( $key ) ) {
			return new WP_Error( 'lkdp_profile', __( 'This profile is not available.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		$p = self::profile_data( $key, 5 );
		if ( ! $p ) {
			return new WP_Error( 'lkdp_profile', __( 'This profile is not available.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		return $p;
	}

	/**
	 * Public profile data for a key.
	 *
	 * @param string $key    Author key.
	 * @param int    $recent How many recent comments.
	 * @param int    $page   Page of recent comments.
	 * @return array|null
	 */
	public static function profile_data( $key, $recent = 5, $page = 1 ) {
		$args = array(
			'status' => 'approve',
			'type'   => 'comment',
		);
		$user = null;
		if ( 0 === strpos( $key, 'u:' ) ) {
			$user = get_userdata( (int) substr( $key, 2 ) );
			if ( ! $user ) {
				return null;
			}
			$args['user_id'] = $user->ID;
		} else {
			$args['meta_key']   = '_lkdp_key'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Profile lookup.
			$args['meta_value'] = $key; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Profile lookup.
		}
		$count = (int) get_comments( $args + array( 'count' => true ) );
		if ( ! $count && ! $user ) {
			return null;
		}
		$list  = get_comments(
			$args + array(
				'number'  => $recent,
				'offset'  => ( max( 1, $page ) - 1 ) * $recent,
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
			)
		);
		$first = get_comments(
			$args + array(
				'number'  => 1,
				'orderby' => 'comment_date_gmt',
				'order'   => 'ASC',
			)
		);
		$items = array();
		foreach ( $list as $c ) {
			$p = get_post( $c->comment_post_ID );
			if ( ! $p || 'publish' !== $p->post_status || post_password_required( $p ) ) {
				continue;
			}
			$items[] = array(
				'id'      => (int) $c->comment_ID,
				'post'    => get_the_title( $p ),
				'link'    => get_comment_link( $c ),
				'excerpt' => wp_html_excerpt( wp_strip_all_tags( $c->comment_content ), 140, '…' ),
				'date'    => wp_date( get_option( 'date_format' ), strtotime( $c->comment_date_gmt . ' UTC' ) ),
				'score'   => (int) get_comment_meta( $c->comment_ID, '_lkdp_score', true ),
			);
		}
		$sample = $list ? $list[0] : ( $first ? $first[0] : null );
		$name   = $user ? $user->display_name : ( $sample ? $sample->comment_author : '' );
		$url    = $user ? $user->user_url : ( $sample ? $sample->comment_author_url : '' );
		$comm   = class_exists( 'LKDP_Community' ) ? LKDP_Community::badges_for( array( $key ) ) : array();
		$comm   = isset( $comm[ $key ] ) ? $comm[ $key ] : array();
		$staff  = $user && self::is_staff( $user->ID );
		$data   = array(
			'key'      => $key,
			'name'     => $name,
			'avatar'   => get_avatar_url( $user ? $user->ID : ( $sample ? $sample : '' ), array( 'size' => 160 ) ),
			'url'      => esc_url_raw( (string) $url ),
			'bio'      => $user ? wp_strip_all_tags( get_user_meta( $user->ID, 'description', true ) ) : '',
			'staff'    => $staff,
			'comments' => $count,
			'since'    => $first ? wp_date( get_option( 'date_format' ), strtotime( $first[0]->comment_date_gmt . ' UTC' ) ) : '',
			'points'   => isset( $comm['points'] ) ? (int) $comm['points'] : 0,
			'likes'    => isset( $comm['likes'] ) ? (int) $comm['likes'] : 0,
			'featured' => isset( $comm['featured'] ) ? (int) $comm['featured'] : 0,
			'level'    => isset( $comm['level'] ) ? $comm['level'] : null,
			'badges'   => isset( $comm['badges'] ) ? array_values( $comm['badges'] ) : array(),
			'recent'   => $items,
			'profile'  => self::profile_url( $key ),
			'posts'    => ( $user && count_user_posts( $user->ID ) ) ? get_author_posts_url( $user->ID ) : '',
		);
		return (array) apply_filters( 'lkdp_profile_data', $data, $key );
	}

	/**
	 * POST /edit {id, content}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_edit( $req ) {
		$c = get_comment( absint( $req['id'] ) );
		if ( ! $c ) {
			return new WP_Error( 'lkdp_edit', __( 'Comment not found.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		$info = self::edit_info( $c );
		if ( ! $info ) {
			return new WP_Error( 'lkdp_edit', __( 'The time to edit this comment is over.', 'lekhana-discussion-pro' ), array( 'status' => 403 ) );
		}
		$content = trim( (string) $req['content'] );
		if ( '' === $content ) {
			return new WP_Error( 'lkdp_edit', __( 'Please write a comment first.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$max = wp_get_comment_fields_max_lengths();
		if ( mb_strlen( $content ) > $max['comment_content'] ) {
			return new WP_Error( 'lkdp_edit', __( 'Your comment is too long.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$old = $c->comment_content;
		$res = wp_update_comment(
			array(
				'comment_ID'      => $c->comment_ID,
				'comment_content' => $content,
			),
			true
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		update_comment_meta( $c->comment_ID, '_lkdp_edited', time() );
		$c = get_comment( $c->comment_ID );
		if ( self::get( 'mentions' ) ) {
			$found = self::find_mentions( $c );
			if ( $found ) {
				update_comment_meta( $c->comment_ID, '_lkdp_mentions', $found );
			} else {
				delete_comment_meta( $c->comment_ID, '_lkdp_mentions' );
			}
		}
		/**
		 * A reader edited their comment.
		 *
		 * @param int    $comment_id  Comment.
		 * @param string $old_content Text before.
		 */
		do_action( 'lkdp_comment_edited', (int) $c->comment_ID, $old );
		$GLOBALS['post'] = get_post( $c->comment_post_ID ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Comment filters read the global post.
		return array(
			'ok'   => true,
			'html' => apply_filters( 'comment_text', get_comment_text( $c ), $c, array() ),
			'raw'  => $c->comment_content,
		);
	}

	/**
	 * POST /moderate {id, action: pin|unpin|feature|unfeature}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_moderate( $req ) {
		$c = get_comment( absint( $req['id'] ) );
		if ( ! $c || ! current_user_can( 'edit_comment', $c->comment_ID ) ) {
			return new WP_Error( 'lkdp_forbidden', __( 'Sorry, you are not allowed to do that.', 'lekhana-discussion-pro' ), array( 'status' => 403 ) );
		}
		$action = sanitize_key( (string) $req['action'] );
		$id     = (int) $c->comment_ID;
		switch ( $action ) {
			case 'pin':
			case 'unpin':
				$root = self::root_of( $id );
				$id   = (int) $root->comment_ID;
				if ( 'pin' === $action ) {
					update_comment_meta( $id, '_lkdp_pinned', 1 );
				} else {
					delete_comment_meta( $id, '_lkdp_pinned' );
				}
				do_action( 'lkdp_comment_pinned', $id, 'pin' === $action );
				break;
			case 'feature':
			case 'unfeature':
				if ( 'feature' === $action ) {
					update_comment_meta( $id, '_lkdp_featured', 1 );
				} else {
					delete_comment_meta( $id, '_lkdp_featured' );
				}
				/**
				 * A moderator featured (or un-featured) a comment.
				 *
				 * @param int  $comment_id Comment.
				 * @param bool $on         Featured now.
				 */
				do_action( 'lkdp_comment_featured', $id, 'feature' === $action );
				break;
			default:
				return new WP_Error( 'lkdp_action', __( 'Unknown action.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $id, 'comment_' . $action, array(), 'comment' );
		}
		return array(
			'ok' => true,
			'id' => $id,
		);
	}

	/**
	 * Report reasons.
	 *
	 * @return array
	 */
	public static function report_reasons() {
		return array(
			'spam'      => __( 'Spam or advertising', 'lekhana-discussion-pro' ),
			'abuse'     => __( 'Rude, abusive or harassing', 'lekhana-discussion-pro' ),
			'off_topic' => __( 'Off topic', 'lekhana-discussion-pro' ),
			'false'     => __( 'False or misleading', 'lekhana-discussion-pro' ),
			'other'     => __( 'Something else', 'lekhana-discussion-pro' ),
		);
	}

	/**
	 * POST /report {id, reason, note}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_report( $req ) {
		global $wpdb;
		$c = get_comment( absint( $req['id'] ) );
		if ( ! self::get( 'reports' ) || ! $c || ! self::visible( $c ) ) {
			return new WP_Error( 'lkdp_report', __( 'Comment not found.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		$reason = sanitize_key( (string) $req['reason'] );
		if ( ! isset( self::report_reasons()[ $reason ] ) ) {
			$reason = 'other';
		}
		$note  = mb_substr( sanitize_textarea_field( (string) $req['note'] ), 0, 1000 );
		$me    = self::viewer_key( true );
		$table = LKDP_Install::table( 'reports' );
		if ( self::is_mine( $c ) ) {
			return new WP_Error( 'lkdp_report', __( 'You can\'t report your own comment.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$done = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE comment_id = %d AND reporter_key = %s", $c->comment_ID, $me ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		if ( $done ) {
			return array(
				'ok'   => true,
				'dupe' => true,
			);
		}
		if ( ! self::rate_ok( 'report', 10 ) ) {
			return new WP_Error( 'lkdp_slow', __( 'Please slow down a little.', 'lekhana-discussion-pro' ), array( 'status' => 429 ) );
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
			$table,
			array(
				'comment_id'   => (int) $c->comment_ID,
				'reporter_key' => $me,
				'reason'       => $reason,
				'note'         => $note,
				'status'       => 'open',
				'created'      => current_time( 'mysql', true ),
			)
		);
		$report_id = (int) $wpdb->insert_id;
		$flags     = get_comment_meta( $c->comment_ID, '_lkdp_flags', true );
		$flags     = is_array( $flags ) ? $flags : array();
		$flags[]   = 'report:' . $reason;
		update_comment_meta( $c->comment_ID, '_lkdp_flags', array_values( array_unique( $flags ) ) );
		$open = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT reporter_key) FROM {$table} WHERE comment_id = %d AND status = 'open'", $c->comment_ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$hold = (int) self::get( 'report_hold' );
		$held = false;
		if ( $hold > 0 && $open >= $hold && '1' === (string) $c->comment_approved && ! user_can( (int) $c->user_id, 'moderate_comments' ) ) {
			wp_set_comment_status( $c->comment_ID, 'hold' );
			$held = true;
		}
		/**
		 * A reader reported a comment.
		 *
		 * @param int    $comment_id   Comment.
		 * @param int    $report_id    Row in lkdp_reports.
		 * @param string $reason       Reason key.
		 * @param string $reporter_key Who reported.
		 */
		do_action( 'lkdp_comment_reported', (int) $c->comment_ID, $report_id, $reason, $me );
		return array(
			'ok'   => true,
			'held' => $held,
		);
	}

	/**
	 * Simple per-visitor rate limit.
	 *
	 * @param string $what  Action.
	 * @param int    $limit Per 10 minutes.
	 * @return bool
	 */
	public static function rate_ok( $what, $limit ) {
		$k = 'lkdp_rl_' . $what . '_' . md5( self::viewer_key() );
		$n = (int) get_transient( $k );
		if ( $n >= $limit && ! current_user_can( 'moderate_comments' ) ) {
			return false;
		}
		set_transient( $k, $n + 1, 10 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * POST /block {key, on}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_block( $req ) {
		global $wpdb;
		$key = (string) $req['key'];
		if ( ! self::get( 'blocking' ) || ! self::valid_key( $key ) ) {
			return new WP_Error( 'lkdp_block', __( 'Sorry, that did not work.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$me = self::viewer_key( true );
		if ( $me === $key ) {
			return new WP_Error( 'lkdp_block', __( 'You can\'t block yourself.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$table = LKDP_Install::table( 'blocks' );
		$on    = ! empty( $req['on'] );
		if ( $on ) {
			$wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$table,
				array(
					'blocker_key' => $me,
					'blocked_key' => $key,
					'created'     => current_time( 'mysql', true ),
				)
			);
		} else {
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$table,
				array(
					'blocker_key' => $me,
					'blocked_key' => $key,
				)
			);
		}
		/**
		 * A reader blocked or unblocked someone.
		 *
		 * @param string $blocker_key Reader.
		 * @param string $blocked_key Person.
		 * @param bool   $on          Blocked now.
		 */
		do_action( 'lkdp_user_blocked', $me, $key, $on );
		return array(
			'ok' => true,
			'on' => $on,
		);
	}

	/* ---------------------------------------------------------------------------------------------
	 * Profile page ?lkdp_profile=<key>
	 * ------------------------------------------------------------------------------------------- */

	/**
	 * Show a commenter's profile page.
	 */
	public static function profile_page() {
		if ( ! isset( $_GET['lkdp_profile'] ) || ! self::get( 'profiles' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public page.
			return;
		}
		$key  = sanitize_text_field( wp_unslash( $_GET['lkdp_profile'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public page.
		$page = isset( $_GET['lkdp_pp'] ) ? max( 1, absint( $_GET['lkdp_pp'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public page.
		$data = self::valid_key( $key ) ? self::profile_data( $key, 20, $page ) : null;
		if ( ! $data ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return; // WordPress shows the theme's 404 page.
		}
		self::enqueue();
		$html = self::load(
			'comments-profile',
			array(
				'p'    => $data,
				'page' => $page,
			)
		);
		/* translators: %s: person's name. */
		self::page( $html, sprintf( __( '%s – community profile', 'lekhana-discussion-pro' ), $data['name'] ) );
		exit;
	}

	/**
	 * Print a full page around some HTML on classic and block themes.
	 *
	 * @param string $html  Content (escaped).
	 * @param string $title Document title.
	 */
	public static function page( $html, $title ) {
		add_filter(
			'pre_get_document_title',
			static function () use ( $title ) {
				return $title;
			}
		);
		add_filter(
			'wp_robots',
			static function ( $r ) {
				$r['noindex'] = true;
				return $r;
			}
		);
		status_header( 200 );
		if ( class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'page' ) ) {
			Lekhana_Render::page(
				static function () use ( $html ) {
					echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
				}
			);
			return;
		}
		if ( wp_is_block_theme() ) {
			$markup = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /--><!-- wp:group {"tagName":"main","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"2rem","bottom":"3rem","left":"var:preset|spacing|50","right":"var:preset|spacing|50"}}}} --><main class="wp-block-group" style="padding-top:2rem;padding-bottom:3rem">%%LKDP%%</main><!-- /wp:group --><!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
			$markup = str_replace( '%%LKDP%%', $html, $markup );
			?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<?php wp_head(); ?>
</head>
<body <?php body_class( 'lkdp-profile-page' ); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks"><?php echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block output and escaped template. ?></div>
<?php wp_footer(); ?>
</body>
</html>
			<?php
			return;
		}
		get_header();
		echo '<main id="primary" class="site-main lkdp-profile-main">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
		get_footer();
	}
}
