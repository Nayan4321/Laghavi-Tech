<?php
/**
 * Comment form: WordPress's own comment_form() (so plugins that hook into it keep working), posting to
 * wp-comments-post.php. comments.js sends it with fetch() and shows the new comment without a reload.
 *
 * @package LekhanaDiscussionPro
 *
 * @var WP_Post $post        Post.
 * @var array   $ctx         Context.
 * @var array   $lkdp_s      Discussion settings.
 * @var array   $lkdp_topics Topics.
 */

defined( 'ABSPATH' ) || exit;

if ( ! $ctx['open'] ) {
	if ( get_comments_number( $post ) ) {
		echo '<p class="lkdp-closed">' . esc_html__( 'Comments are closed.', 'lekhana-discussion-pro' ) . '</p>';
	}
	return;
}

$lkdp_extra = '';
if ( $lkdp_topics ) {
	$lkdp_extra .= '<p class="lkdp-form__topic"><label for="lkdp-topic">' . esc_html__( 'Topic', 'lekhana-discussion-pro' ) . '</label> <select id="lkdp-topic" name="lkdp_topic"><option value="">' . esc_html__( 'No topic', 'lekhana-discussion-pro' ) . '</option>';
	foreach ( $lkdp_topics as $lkdp_k => $lkdp_l ) {
		$lkdp_extra .= '<option value="' . esc_attr( $lkdp_k ) . '">' . esc_html( $lkdp_l ) . '</option>';
	}
	$lkdp_extra .= '</select></p>';
}
if ( $lkdp_s['follow'] ) {
	$lkdp_extra .= '<p class="lkdp-form__follow"><label><input type="checkbox" name="lkdp_follow" value="1" /> ' . esc_html__( 'E-mail me when someone replies', 'lekhana-discussion-pro' ) . '</label></p>';
}

$lkdp_hint = array();
if ( $lkdp_s['mentions'] ) {
	$lkdp_hint[] = __( 'Type @ to mention someone', 'lekhana-discussion-pro' );
}
if ( $lkdp_s['quotes'] ) {
	$lkdp_hint[] = __( 'select text in a comment to quote it', 'lekhana-discussion-pro' );
}

$lkdp_field = '<div class="lkdp-editor"><label for="comment" class="screen-reader-text">' . esc_html__( 'Your comment', 'lekhana-discussion-pro' ) . '</label>'
	. '<textarea id="comment" name="comment" rows="3" maxlength="65525" required placeholder="' . esc_attr__( 'Share your thoughts…', 'lekhana-discussion-pro' ) . '"' . ( $lkdp_hint ? ' aria-describedby="lkdp-editor-hint"' : '' ) . ( $lkdp_s['mentions'] ? ' aria-autocomplete="list" aria-expanded="false" aria-controls="lkdp-mention-list" role="combobox"' : '' ) . '></textarea>'
	. ( $lkdp_s['mentions'] ? '<ul id="lkdp-mention-list" class="lkdp-mentions" role="listbox" aria-label="' . esc_attr__( 'People in this discussion', 'lekhana-discussion-pro' ) . '" hidden></ul>' : '' )
	. ( $lkdp_hint ? '<p id="lkdp-editor-hint" class="lkdp-editor__hint">' . esc_html( ucfirst( implode( ' · ', $lkdp_hint ) ) ) . '</p>' : '' )
	. '</div>' . $lkdp_extra;

$lkdp_user = wp_get_current_user();
$lkdp_args = array(
	'id_form'              => 'commentform',
	'class_container'      => 'comment-respond lkdp-respond',
	'class_form'           => 'comment-form lkdp-form',
	'title_reply'          => __( 'Join the discussion', 'lekhana-discussion-pro' ),
	/* translators: %s: name of the person you reply to. */
	'title_reply_to'       => __( 'Reply to %s', 'lekhana-discussion-pro' ),
	'title_reply_before'   => '<h3 id="reply-title" class="comment-reply-title lkdp-form__title">',
	'title_reply_after'    => '</h3>',
	'cancel_reply_before'  => ' <span class="lkdp-form__cancel">',
	'cancel_reply_after'   => '</span>',
	'cancel_reply_link'    => __( 'Cancel reply', 'lekhana-discussion-pro' ),
	'label_submit'         => __( 'Post comment', 'lekhana-discussion-pro' ),
	'class_submit'         => 'submit lkdp-btn lkdp-btn--primary',
	'submit_field'         => '<p class="form-submit lkdp-form__submit">%1$s %2$s</p>',
	'comment_field'        => $lkdp_field,
	'comment_notes_before' => '<p class="comment-notes lkdp-form__notes">' . esc_html__( 'Your e-mail address will not be published.', 'lekhana-discussion-pro' ) . '</p>',
	'logged_in_as'         => $lkdp_user->exists()
		? '<p class="logged-in-as lkdp-form__me">' . get_avatar( $lkdp_user->ID, 28, '', '', array( 'class' => 'lkdp-avatar' ) ) . ' <span>' . sprintf(
			/* translators: %s: user name. */
			esc_html__( 'Commenting as %s', 'lekhana-discussion-pro' ),
			'<strong>' . esc_html( $lkdp_user->display_name ) . '</strong>'
		) . '</span> <a class="lkdp-form__logout" href="' . esc_url( wp_logout_url( get_permalink( $post ) . '#comments' ) ) . '">' . esc_html__( 'Log out', 'lekhana-discussion-pro' ) . '</a></p>'
		: '',
);

if ( ! is_user_logged_in() && $lkdp_s['social_login'] && defined( 'SARALOPA_VERSION' ) && class_exists( 'SARALOPA_Buttons' ) ) {
	$lkdp_social = SARALOPA_Buttons::render( get_permalink( $post ) . '#comments', 'comments', __( 'Log in to comment with', 'lekhana-discussion-pro' ) );
	if ( '' !== $lkdp_social ) {
		echo '<div class="lkdp-social">';
		SARALOPA_Buttons::output( $lkdp_social );
		echo '</div>';
	}
}

comment_form( $lkdp_args, $post );
