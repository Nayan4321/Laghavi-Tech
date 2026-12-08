<?php
/**
 * Comment form: WordPress's own comment_form() (so plugins that hook into it keep working), posting to
 * wp-comments-post.php. comments.js sends it with fetch() and shows the new comment without a reload.
 *
 * @package MatamDiscussionPro
 *
 * @var WP_Post $post        Post.
 * @var array   $ctx         Context.
 * @var array   $mtdp_s      Discussion settings.
 * @var array   $mtdp_topics Topics.
 */

defined( 'ABSPATH' ) || exit;

if ( ! $ctx['open'] ) {
	if ( get_comments_number( $post ) ) {
		echo '<p class="mtdp-closed">' . esc_html__( 'Comments are closed.', 'matam-discussion-pro' ) . '</p>';
	}
	return;
}

$mtdp_extra = '';
if ( $mtdp_topics ) {
	$mtdp_extra .= '<p class="mtdp-form__topic"><label for="mtdp-topic">' . esc_html__( 'Topic', 'matam-discussion-pro' ) . '</label> <select id="mtdp-topic" name="mtdp_topic"><option value="">' . esc_html__( 'No topic', 'matam-discussion-pro' ) . '</option>';
	foreach ( $mtdp_topics as $mtdp_k => $mtdp_l ) {
		$mtdp_extra .= '<option value="' . esc_attr( $mtdp_k ) . '">' . esc_html( $mtdp_l ) . '</option>';
	}
	$mtdp_extra .= '</select></p>';
}
if ( $mtdp_s['follow'] ) {
	$mtdp_extra .= '<p class="mtdp-form__follow"><label><input type="checkbox" name="mtdp_follow" value="1" /> ' . esc_html__( 'E-mail me when someone replies', 'matam-discussion-pro' ) . '</label></p>';
}

$mtdp_hint = array();
if ( $mtdp_s['mentions'] ) {
	$mtdp_hint[] = __( 'Type @ to mention someone', 'matam-discussion-pro' );
}
if ( $mtdp_s['quotes'] ) {
	$mtdp_hint[] = __( 'select text in a comment to quote it', 'matam-discussion-pro' );
}

$mtdp_field = '<div class="mtdp-editor"><label for="comment" class="screen-reader-text">' . esc_html__( 'Your comment', 'matam-discussion-pro' ) . '</label>'
	. '<textarea id="comment" name="comment" rows="3" maxlength="65525" required placeholder="' . esc_attr__( 'Share your thoughts…', 'matam-discussion-pro' ) . '"' . ( $mtdp_hint ? ' aria-describedby="mtdp-editor-hint"' : '' ) . ( $mtdp_s['mentions'] ? ' aria-autocomplete="list" aria-expanded="false" aria-controls="mtdp-mention-list" role="combobox"' : '' ) . '></textarea>'
	. ( $mtdp_s['mentions'] ? '<ul id="mtdp-mention-list" class="mtdp-mentions" role="listbox" aria-label="' . esc_attr__( 'People in this discussion', 'matam-discussion-pro' ) . '" hidden></ul>' : '' )
	. ( $mtdp_hint ? '<p id="mtdp-editor-hint" class="mtdp-editor__hint">' . esc_html( ucfirst( implode( ' · ', $mtdp_hint ) ) ) . '</p>' : '' )
	. '</div>' . $mtdp_extra;

$mtdp_user = wp_get_current_user();
$mtdp_args = array(
	'id_form'              => 'commentform',
	'class_container'      => 'comment-respond mtdp-respond',
	'class_form'           => 'comment-form mtdp-form',
	'title_reply'          => __( 'Join the discussion', 'matam-discussion-pro' ),
	/* translators: %s: name of the person you reply to. */
	'title_reply_to'       => __( 'Reply to %s', 'matam-discussion-pro' ),
	'title_reply_before'   => '<h3 id="reply-title" class="comment-reply-title mtdp-form__title">',
	'title_reply_after'    => '</h3>',
	'cancel_reply_before'  => ' <span class="mtdp-form__cancel">',
	'cancel_reply_after'   => '</span>',
	'cancel_reply_link'    => __( 'Cancel reply', 'matam-discussion-pro' ),
	'label_submit'         => __( 'Post comment', 'matam-discussion-pro' ),
	'class_submit'         => 'submit mtdp-btn mtdp-btn--primary',
	'submit_field'         => '<p class="form-submit mtdp-form__submit">%1$s %2$s</p>',
	'comment_field'        => $mtdp_field,
	'comment_notes_before' => '<p class="comment-notes mtdp-form__notes">' . esc_html__( 'Your e-mail address will not be published.', 'matam-discussion-pro' ) . '</p>',
	'logged_in_as'         => $mtdp_user->exists()
		? '<p class="logged-in-as mtdp-form__me">' . get_avatar( $mtdp_user->ID, 28, '', '', array( 'class' => 'mtdp-avatar' ) ) . ' <span>' . sprintf(
			/* translators: %s: user name. */
			esc_html__( 'Commenting as %s', 'matam-discussion-pro' ),
			'<strong>' . esc_html( $mtdp_user->display_name ) . '</strong>'
		) . '</span> <a class="mtdp-form__logout" href="' . esc_url( wp_logout_url( get_permalink( $post ) . '#comments' ) ) . '">' . esc_html__( 'Log out', 'matam-discussion-pro' ) . '</a></p>'
		: '',
);

if ( ! is_user_logged_in() && $mtdp_s['social_login'] && defined( 'SARALOPA_VERSION' ) && class_exists( 'SARALOPA_Buttons' ) ) {
	$mtdp_social = SARALOPA_Buttons::render( get_permalink( $post ) . '#comments', 'comments', __( 'Log in to comment with', 'matam-discussion-pro' ) );
	if ( '' !== $mtdp_social ) {
		echo '<div class="mtdp-social">';
		SARALOPA_Buttons::output( $mtdp_social );
		echo '</div>';
	}
}

comment_form( $mtdp_args, $post );
