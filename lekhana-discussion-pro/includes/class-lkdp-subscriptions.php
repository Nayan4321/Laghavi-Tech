<?php
/**
 * Follow a discussion (one top-level comment and its replies) or subscribe to all comments of an article.
 * Double opt-in by e-mail for visitors; logged-in users are confirmed at once. Every e-mail has an unsubscribe link.
 *
 * API:
 *   LKDP_Subscriptions::add( $email, $user_id, $post_id, $root_id = 0 )  -> array{id, confirmed, sent}|WP_Error
 *   LKDP_Subscriptions::remove( $post_id, $root_id, $email, $user_id )
 *   LKDP_Subscriptions::subscribers( $post_id, $root_id = 0 )             -> rows (confirmed) for the article and that thread
 *   LKDP_Subscriptions::following( $post_id, $email, $user_id )           -> {article: bool, roots: int[], pending: bool}
 *   LKDP_Subscriptions::manage_url( $token, $action )                    -> confirm / unsubscribe link
 * Filter 'lkdp_subscriptions_send_instant' (bool, $comment): return false if another module sends follow e-mails.
 * Action 'lkdp_subscription_confirmed' ($row).
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Subscriptions.
 */
class LKDP_Subscriptions {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'template_redirect', array( __CLASS__, 'manage' ), 4 );
		add_action( 'comment_post', array( __CLASS__, 'on_comment' ), 20, 2 );
		add_action( 'transition_comment_status', array( __CLASS__, 'on_status' ), 10, 3 );
		add_action( 'lkdp_subs_send', array( __CLASS__, 'send' ) );
		add_action( 'deleted_post', array( __CLASS__, 'forget_post' ) );
	}

	/**
	 * Table.
	 *
	 * @return string
	 */
	private static function table() {
		return LKDP_Install::table( 'subs' );
	}

	/**
	 * Add a subscription.
	 *
	 * @param string $email   E-mail.
	 * @param int    $user_id User (0 for visitors).
	 * @param int    $post_id Post.
	 * @param int    $root_id Top-level comment (0 = all comments of the article).
	 * @return array|WP_Error
	 */
	public static function add( $email, $user_id, $post_id, $root_id = 0 ) {
		global $wpdb;
		$user_id = (int) $user_id;
		if ( $user_id && '' === (string) $email ) {
			$u     = get_userdata( $user_id );
			$email = $u ? $u->user_email : '';
		}
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) || ! get_post( $post_id ) ) {
			return new WP_Error( 'lkdp_sub', __( 'Please enter a valid e-mail address.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s AND post_id = %d AND root_id = %d", $email, $post_id, $root_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		// A logged-in user subscribing with their own account address needs no confirmation.
		$trusted = $user_id && get_current_user_id() === $user_id && strtolower( wp_get_current_user()->user_email ) === strtolower( $email );
		if ( $row ) {
			if ( ! $row->confirmed && $trusted ) {
				$wpdb->update( $table, array( 'confirmed' => 1 ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$row->confirmed = 1;
			} elseif ( ! $row->confirmed ) {
				self::send_confirm( $row );
			}
			return array(
				'id'        => (int) $row->id,
				'confirmed' => (bool) $row->confirmed,
			);
		}
		$data = array(
			'email'     => $email,
			'user_id'   => $trusted ? $user_id : 0,
			'post_id'   => (int) $post_id,
			'root_id'   => (int) $root_id,
			'token'     => md5( wp_generate_password( 32, true, true ) ),
			'confirmed' => $trusted ? 1 : 0,
			'created'   => current_time( 'mysql', true ),
		);
		$wpdb->insert( $table, $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
		$data['id'] = (int) $wpdb->insert_id;
		if ( ! $trusted ) {
			self::send_confirm( (object) $data );
		}
		return array(
			'id'        => $data['id'],
			'confirmed' => (bool) $data['confirmed'],
		);
	}

	/**
	 * Remove a subscription.
	 *
	 * @param int    $post_id Post.
	 * @param int    $root_id Thread (0 = article).
	 * @param string $email   E-mail.
	 * @param int    $user_id User.
	 */
	public static function remove( $post_id, $root_id, $email, $user_id = 0 ) {
		global $wpdb;
		$table = self::table();
		if ( $user_id ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE post_id = %d AND root_id = %d AND ( user_id = %d OR email = %s )", $post_id, $root_id, $user_id, (string) $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		} else {
			$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$table,
				array(
					'post_id' => (int) $post_id,
					'root_id' => (int) $root_id,
					'email'   => (string) $email,
				)
			);
		}
	}

	/**
	 * Confirmed subscribers for a new comment in a thread: article subscribers + that thread's followers.
	 *
	 * @param int $post_id Post.
	 * @param int $root_id Thread (0 = only article subscribers).
	 * @return array rows (one per e-mail).
	 */
	public static function subscribers( $post_id, $root_id = 0 ) {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id = %d AND confirmed = 1 AND root_id IN ( 0, %d ) ORDER BY root_id DESC", $post_id, $root_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$out   = array();
		foreach ( $rows as $r ) {
			$k = strtolower( $r->email );
			if ( ! isset( $out[ $k ] ) ) {
				$out[ $k ] = $r;
			}
		}
		return array_values( $out );
	}

	/**
	 * What a person follows on a post.
	 *
	 * @param int    $post_id Post.
	 * @param string $email   E-mail.
	 * @param int    $user_id User.
	 * @return array
	 */
	public static function following( $post_id, $email, $user_id = 0 ) {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT root_id, confirmed FROM {$table} WHERE post_id = %d AND ( email = %s OR ( user_id > 0 AND user_id = %d ) )", $post_id, (string) $email, (int) $user_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$out   = array(
			'article' => false,
			'roots'   => array(),
			'pending' => array(),
		);
		foreach ( $rows as $r ) {
			if ( ! $r->confirmed ) {
				$out['pending'][] = (int) $r->root_id;
				continue;
			}
			if ( 0 === (int) $r->root_id ) {
				$out['article'] = true;
			} else {
				$out['roots'][] = (int) $r->root_id;
			}
		}
		return $out;
	}

	/**
	 * Link to confirm or unsubscribe.
	 *
	 * @param string $token  Token.
	 * @param string $action confirm or stop.
	 * @return string
	 */
	public static function manage_url( $token, $action = 'stop' ) {
		return add_query_arg(
			array(
				'lkdp_sub' => $action,
				't'        => $token,
			),
			home_url( '/' )
		);
	}

	/**
	 * Send the confirmation e-mail (at most once per 10 minutes per subscription).
	 *
	 * @param object $row Row.
	 */
	private static function send_confirm( $row ) {
		$k = 'lkdp_subc_' . md5( $row->token );
		if ( get_transient( $k ) ) {
			return;
		}
		set_transient( $k, 1, 10 * MINUTE_IN_SECONDS );
		$post  = get_post( $row->post_id );
		$what  = $row->root_id
			/* translators: %s: article title. */
			? sprintf( __( 'replies to a discussion on "%s"', 'lekhana-discussion-pro' ), get_the_title( $post ) )
			/* translators: %s: article title. */
			: sprintf( __( 'new comments on "%s"', 'lekhana-discussion-pro' ), get_the_title( $post ) );
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name. */
		$subject = sprintf( __( '[%s] Please confirm your subscription', 'lekhana-discussion-pro' ), $site );
		$body    = self::mail_html(
			/* translators: %s: what they subscribe to. */
			sprintf( __( 'Someone (hopefully you) asked to get e-mails about %s.', 'lekhana-discussion-pro' ), $what ),
			__( 'Yes, send me updates', 'lekhana-discussion-pro' ),
			self::manage_url( $row->token, 'confirm' ),
			__( 'If this wasn\'t you, just ignore this e-mail. Nothing will be sent.', 'lekhana-discussion-pro' ),
			''
		);
		wp_mail( $row->email, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/**
	 * Simple HTML e-mail.
	 *
	 * @param string $intro  First paragraph.
	 * @param string $button Button text.
	 * @param string $url    Button link.
	 * @param string $after  Paragraph after.
	 * @param string $quote  Quoted comment (plain text).
	 * @return string
	 */
	private static function mail_html( $intro, $button, $url, $after, $quote ) {
		$html  = '<div style="font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.55;color:#1f2937;max-width:560px;margin:0 auto;padding:24px">';
		$html .= '<p>' . esc_html( $intro ) . '</p>';
		if ( '' !== $quote ) {
			$html .= '<blockquote style="margin:16px 0;padding:12px 16px;border-left:3px solid #4f46e5;background:#f5f5ff;border-radius:6px">' . nl2br( esc_html( $quote ) ) . '</blockquote>';
		}
		$html .= '<p style="margin:24px 0"><a href="' . esc_url( $url ) . '" style="background:#4f46e5;color:#fff;padding:11px 18px;border-radius:8px;text-decoration:none;font-weight:600">' . esc_html( $button ) . '</a></p>';
		$html .= '<p style="color:#6b7280;font-size:13px">' . wp_kses( $after, array( 'a' => array( 'href' => true ) ) ) . '</p></div>';
		return $html;
	}

	/**
	 * REST route.
	 */
	public static function routes() {
		register_rest_route(
			'lkdp/v1',
			'/follow',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_follow' ),
				'permission_callback' => array( 'LKDP_Discussion', 'same_origin' ),
			)
		);
	}

	/**
	 * POST /follow {post, root, on, email}.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return array|WP_Error
	 */
	public static function rest_follow( $req ) {
		if ( ! LKDP_Discussion::get( 'follow' ) ) {
			return new WP_Error( 'lkdp_sub', __( 'Following is turned off.', 'lekhana-discussion-pro' ), array( 'status' => 400 ) );
		}
		$post = get_post( absint( $req['post'] ) );
		if ( ! $post || ! LKDP_Discussion::enabled_for( $post ) || 'publish' !== $post->post_status ) {
			return new WP_Error( 'lkdp_sub', __( 'This article is not available.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
		}
		$root = absint( $req['root'] );
		if ( $root ) {
			$c = get_comment( $root );
			if ( ! $c || (int) $c->comment_post_ID !== (int) $post->ID ) {
				return new WP_Error( 'lkdp_sub', __( 'Comment not found.', 'lekhana-discussion-pro' ), array( 'status' => 404 ) );
			}
			$r    = LKDP_Discussion::root_of( $root );
			$root = (int) $r->comment_ID;
		}
		$uid   = get_current_user_id();
		$email = $uid ? wp_get_current_user()->user_email : sanitize_email( (string) $req['email'] );
		if ( ! $uid && '' === $email ) {
			$cm    = wp_get_current_commenter();
			$email = $cm['comment_author_email'];
		}
		if ( empty( $req['on'] ) ) {
			self::remove( $post->ID, $root, $email, $uid );
			return array(
				'ok' => true,
				'on' => false,
			);
		}
		if ( ! LKDP_Discussion::rate_ok( 'follow', 10 ) ) {
			return new WP_Error( 'lkdp_slow', __( 'Please slow down a little.', 'lekhana-discussion-pro' ), array( 'status' => 429 ) );
		}
		$res = self::add( $email, $uid, $post->ID, $root );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array(
			'ok'        => true,
			'on'        => true,
			'confirmed' => $res['confirmed'],
		);
	}

	/**
	 * Confirm / unsubscribe links: ?lkdp_sub=confirm|stop&t=<token>.
	 */
	public static function manage() {
		// phpcs:disable WordPress.Security.NonceVerification -- The secret token in the e-mail link is the check.
		if ( ! isset( $_GET['lkdp_sub'], $_GET['t'] ) ) {
			return;
		}
		global $wpdb;
		$action = sanitize_key( wp_unslash( $_GET['lkdp_sub'] ) );
		$token  = preg_replace( '/[^a-f0-9]/', '', sanitize_text_field( wp_unslash( $_GET['t'] ) ) );
		$table  = self::table();
		$row    = 32 === strlen( $token ) ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token = %s", $token ) ) : null; // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table.
		$post   = $row ? get_post( $row->post_id ) : null;
		$title  = $post ? get_the_title( $post ) : '';
		$back   = $post ? get_permalink( $post ) : home_url( '/' );
		$msg    = '';
		$head   = '';
		$form   = '';
		if ( ! $row ) {
			$head = __( 'Nothing to do', 'lekhana-discussion-pro' );
			$msg  = __( 'This link is no longer active. You are not subscribed with it.', 'lekhana-discussion-pro' );
		} elseif ( 'confirm' === $action ) {
			if ( ! $row->confirmed ) {
				$wpdb->update( $table, array( 'confirmed' => 1 ), array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				$row->confirmed = 1;
				do_action( 'lkdp_subscription_confirmed', $row );
			}
			$head = __( 'You\'re subscribed', 'lekhana-discussion-pro' );
			$msg  = $row->root_id
				/* translators: %s: article title. */
				? sprintf( __( 'We\'ll e-mail you when someone replies in this discussion on "%s".', 'lekhana-discussion-pro' ), $title )
				/* translators: %s: article title. */
				: sprintf( __( 'We\'ll e-mail you about new comments on "%s".', 'lekhana-discussion-pro' ), $title );
		} elseif ( 'stop' === $action ) {
			if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
				$all = ! empty( $_POST['all'] );
				if ( $all ) {
					$wpdb->delete( $table, array( 'email' => $row->email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				} else {
					$wpdb->delete( $table, array( 'id' => $row->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
				}
				$head = __( 'Unsubscribed', 'lekhana-discussion-pro' );
				$msg  = $all ? __( 'You won\'t get any more e-mails about comments from us.', 'lekhana-discussion-pro' ) : __( 'You won\'t get e-mails about this discussion any more.', 'lekhana-discussion-pro' );
			} else {
				// Ask first: mail scanners open links, a button press is a real person.
				$head = __( 'Stop these e-mails?', 'lekhana-discussion-pro' );
				/* translators: %s: article title. */
				$msg  = sprintf( __( 'You get e-mails about comments on "%s".', 'lekhana-discussion-pro' ), $title );
				$form = '<form method="post" class="lkdp-sub-form"><button type="submit" class="lkdp-btn lkdp-btn--primary">' . esc_html__( 'Unsubscribe', 'lekhana-discussion-pro' ) . '</button> <button type="submit" name="all" value="1" class="lkdp-btn">' . esc_html__( 'Unsubscribe from everything', 'lekhana-discussion-pro' ) . '</button></form>';
			}
		} else {
			return;
		}
		// phpcs:enable WordPress.Security.NonceVerification
		LKDP_Discussion::enqueue();
		$html = '<div class="lkdp lkdp-notice-page"><div class="lkdp-notice-card"><h1>' . esc_html( $head ) . '</h1><p>' . esc_html( $msg ) . '</p>' . $form . '<p><a class="lkdp-link" href="' . esc_url( $back ) . '">' . esc_html__( 'Back to the article', 'lekhana-discussion-pro' ) . '</a></p></div></div>';
		LKDP_Discussion::page( $html, $head );
		exit;
	}

	/**
	 * New approved comment: schedule follow e-mails.
	 *
	 * @param int        $id       Comment.
	 * @param int|string $approved Status.
	 */
	public static function on_comment( $id, $approved ) {
		if ( 1 === $approved || '1' === $approved ) {
			self::schedule( $id );
		}
	}

	/**
	 * Approved later.
	 *
	 * @param string     $new New.
	 * @param string     $old Old.
	 * @param WP_Comment $c   Comment.
	 */
	public static function on_status( $new, $old, $c ) {
		if ( 'approved' === $new && 'approved' !== $old ) {
			self::schedule( (int) $c->comment_ID );
		}
	}

	/**
	 * Send in the background (not during the reader's request).
	 *
	 * @param int $id Comment.
	 */
	private static function schedule( $id ) {
		if ( get_comment_meta( $id, '_lkdp_subs_sent', true ) ) {
			return;
		}
		wp_schedule_single_event( time() + 30, 'lkdp_subs_send', array( (int) $id ) );
	}

	/**
	 * E-mail followers about a comment.
	 *
	 * @param int $id Comment.
	 */
	public static function send( $id ) {
		$c = get_comment( $id );
		if ( ! $c || '1' !== (string) $c->comment_approved || get_comment_meta( $id, '_lkdp_subs_sent', true ) ) {
			return;
		}
		update_comment_meta( $id, '_lkdp_subs_sent', time() );
		/**
		 * Send follow e-mails from here (true) or let another module do it (false).
		 *
		 * @param bool       $send    Send.
		 * @param WP_Comment $comment Comment.
		 */
		if ( ! apply_filters( 'lkdp_subscriptions_send_instant', true, $c ) ) {
			return;
		}
		$post = get_post( $c->comment_post_ID );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}
		$root  = LKDP_Discussion::root_of( $id );
		$root  = ( $root && (int) $root->comment_ID !== (int) $c->comment_ID ) ? (int) $root->comment_ID : 0;
		$own   = strtolower( $c->comment_author_email );
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$count = 0;
		foreach ( self::subscribers( $post->ID, $root ) as $row ) {
			if ( strtolower( $row->email ) === $own || ( $row->user_id && (int) $row->user_id === (int) $c->user_id ) ) {
				continue;
			}
			$subject = $row->root_id
				/* translators: 1: site, 2: article. */
				? sprintf( __( '[%1$s] New reply in a discussion you follow: %2$s', 'lekhana-discussion-pro' ), $site, wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES ) )
				/* translators: 1: site, 2: article. */
				: sprintf( __( '[%1$s] New comment on %2$s', 'lekhana-discussion-pro' ), $site, wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES ) );
			$stop    = self::manage_url( $row->token, 'stop' );
			$body    = self::mail_html(
				/* translators: %s: commenter name. */
				sprintf( __( '%s wrote:', 'lekhana-discussion-pro' ), $c->comment_author ),
				__( 'Read and reply', 'lekhana-discussion-pro' ),
				get_comment_link( $c ),
				sprintf(
					/* translators: %s: unsubscribe link. */
					__( 'Don\'t want these e-mails? %s', 'lekhana-discussion-pro' ),
					'<a href="' . esc_url( $stop ) . '">' . esc_html__( 'Unsubscribe', 'lekhana-discussion-pro' ) . '</a>'
				),
				wp_html_excerpt( wp_strip_all_tags( $c->comment_content ), 600, '…' )
			);
			wp_mail(
				$row->email,
				$subject,
				$body,
				array(
					'Content-Type: text/html; charset=UTF-8',
					'List-Unsubscribe: <' . esc_url_raw( $stop ) . '>',
				)
			);
			if ( ++$count >= 500 ) {
				break;
			}
		}
	}

	/**
	 * Remove subscriptions of a deleted post.
	 *
	 * @param int $post_id Post.
	 */
	public static function forget_post( $post_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'post_id' => (int) $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
	}
}
