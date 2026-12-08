<?php
/**
 * One comment. Same markup for all six designs; comments.css arranges it per style.
 *
 * @package LekhanaDiscussionPro
 *
 * @var WP_Comment $comment  Comment.
 * @var int        $depth    Depth (1 = top level).
 * @var array      $ctx      Context.
 * @var array      $extra    pinned, linked, reply_to.
 * @var string     $children Rendered replies.
 * @var array      $info     LKDP_Discussion::info().
 */

defined( 'ABSPATH' ) || exit;

$lkdp_id    = (int) $comment->comment_ID;
$lkdp_s     = $ctx['settings'];
$lkdp_root  = 0 === (int) $comment->comment_parent;
$lkdp_max   = $depth >= (int) $ctx['depth'];
$lkdp_cls   = array( 'lkdp-c', 'depth-' . $depth );
$lkdp_cls[] = $lkdp_root ? 'is-root' : 'is-reply';
if ( $info['pinned'] && ! empty( $extra['pinned'] ) ) {
	$lkdp_cls[] = 'is-pinned';
}
if ( $info['featured'] ) {
	$lkdp_cls[] = 'is-featured';
}
if ( ! empty( $extra['linked'] ) ) {
	$lkdp_cls[] = 'is-linked';
}
if ( $info['pending'] ) {
	$lkdp_cls[] = 'is-pending';
}
foreach ( $info['badges'] as $lkdp_b ) {
	if ( in_array( $lkdp_b['key'], array( 'author', 'team' ), true ) ) {
		$lkdp_cls[] = 'is-' . $lkdp_b['key'];
	}
}
if ( '' !== $children ) {
	$lkdp_cls[] = 'has-replies';
}
$lkdp_name_id = 'lkdp-n-' . $lkdp_id;
$lkdp_topics  = LKDP_Discussion::topics();
$lkdp_profile = $lkdp_s['profiles'] && LKDP_Discussion::valid_key( $info['key'] );
/* translators: %s: commenter name. */
$lkdp_of = sprintf( __( 'comment by %s', 'lekhana-discussion-pro' ), $info['name'] );
?>
<li id="comment-<?php echo (int) $lkdp_id; ?>" class="<?php echo esc_attr( implode( ' ', $lkdp_cls ) ); ?>" data-id="<?php echo (int) $lkdp_id; ?>" data-parent="<?php echo (int) $comment->comment_parent; ?>" data-key="<?php echo esc_attr( $info['key'] ); ?>" data-name="<?php echo esc_attr( $info['name'] ); ?>" data-depth="<?php echo (int) $depth; ?>"<?php echo $info['pinned'] ? ' data-pinned="1"' : ''; ?> data-topic="<?php echo esc_attr( $info['topic'] ); ?>">
	<article class="lkdp-c__body" aria-labelledby="<?php echo esc_attr( $lkdp_name_id ); ?>">
		<div class="lkdp-c__side">
			<?php if ( $lkdp_profile ) : ?>
				<a class="lkdp-c__avatar" href="<?php echo esc_url( LKDP_Discussion::profile_url( $info['key'] ) ); ?>" data-lkdp-profile="<?php echo esc_attr( $info['key'] ); ?>" tabindex="-1" aria-hidden="true"><?php echo $info['avatar']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() output. ?></a>
			<?php else : ?>
				<span class="lkdp-c__avatar" aria-hidden="true"><?php echo $info['avatar']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() output. ?></span>
			<?php endif; ?>
			<?php if ( null !== $info['level'] || null !== $info['points'] ) : ?>
				<span class="lkdp-c__stats">
					<?php if ( $info['level'] ) : ?>
						<span class="lkdp-c__lvl lkdp-lvl-<?php echo (int) $info['level']['index']; ?>"><?php echo esc_html( $info['level']['label'] ); ?></span>
					<?php endif; ?>
					<?php if ( null !== $info['points'] ) : ?>
						<span class="lkdp-c__pts">
							<?php
							/* translators: %s: points. */
							echo esc_html( sprintf( _n( '%s point', '%s points', $info['points'], 'lekhana-discussion-pro' ), number_format_i18n( $info['points'] ) ) );
							?>
						</span>
					<?php endif; ?>
					<?php if ( null !== $info['count'] ) : ?>
						<span class="lkdp-c__cnt">
							<?php
							/* translators: %s: comments. */
							echo esc_html( sprintf( _n( '%s comment', '%s comments', $info['count'], 'lekhana-discussion-pro' ), number_format_i18n( $info['count'] ) ) );
							?>
						</span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</div>
		<div class="lkdp-c__main">
			<div class="lkdp-c__bubble">
			<header class="lkdp-c__head">
				<span class="lkdp-c__who">
					<?php if ( $lkdp_profile ) : ?>
						<a id="<?php echo esc_attr( $lkdp_name_id ); ?>" class="lkdp-c__name" href="<?php echo esc_url( LKDP_Discussion::profile_url( $info['key'] ) ); ?>" data-lkdp-profile="<?php echo esc_attr( $info['key'] ); ?>"><?php echo esc_html( $info['name'] ); ?></a>
					<?php elseif ( '' !== $info['url'] ) : ?>
						<a id="<?php echo esc_attr( $lkdp_name_id ); ?>" class="lkdp-c__name" href="<?php echo esc_url( $info['url'] ); ?>" rel="external nofollow ugc"><?php echo esc_html( $info['name'] ); ?></a>
					<?php else : ?>
						<span id="<?php echo esc_attr( $lkdp_name_id ); ?>" class="lkdp-c__name"><?php echo esc_html( $info['name'] ); ?></span>
					<?php endif; ?>
					<?php foreach ( $info['badges'] as $lkdp_b ) : ?>
						<span class="lkdp-badge lkdp-badge--<?php echo esc_attr( $lkdp_b['key'] ); ?>" title="<?php echo esc_attr( $lkdp_b['title'] ); ?>">
							<?php if ( ! empty( $lkdp_b['icon'] ) ) : ?>
								<span class="lkdp-badge__icon" aria-hidden="true"><?php echo esc_html( $lkdp_b['icon'] ); ?></span><span class="lkdp-badge__text"><?php echo esc_html( $lkdp_b['label'] ); ?></span>
							<?php else : ?>
								<?php echo LKDP_Discussion::icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php echo esc_html( $lkdp_b['label'] ); ?>
							<?php endif; ?>
						</span>
					<?php endforeach; ?>
					<?php if ( $info['level'] ) : ?>
						<span class="lkdp-lvl lkdp-lvl-<?php echo (int) $info['level']['index']; ?>"><?php echo esc_html( $info['level']['label'] ); ?></span>
					<?php endif; ?>
				</span>
				<?php if ( ! empty( $extra['reply_to'] ) ) : ?>
					<span class="lkdp-c__to">
						<?php echo LKDP_Discussion::icon( 'reply' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
						<?php
						/* translators: %s: name. */
						echo esc_html( sprintf( __( 'to %s', 'lekhana-discussion-pro' ), $extra['reply_to'] ) );
						?>
					</span>
				<?php endif; ?>
				<a class="lkdp-c__time" href="<?php echo esc_url( $info['link'] ); ?>"><time datetime="<?php echo esc_attr( $info['iso'] ); ?>" title="<?php echo esc_attr( $info['full_date'] ); ?>"><?php echo esc_html( $info['date'] ); ?></time></a>
				<?php if ( $info['edited'] ) : ?>
					<span class="lkdp-c__edited" title="<?php echo esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $info['edited'] ) ); ?>"><?php esc_html_e( '(edited)', 'lekhana-discussion-pro' ); ?></span>
				<?php endif; ?>
				<?php if ( ( $info['pinned'] && ! empty( $extra['pinned'] ) ) || $info['featured'] || '' !== $info['topic'] || ! empty( $extra['linked'] ) ) : ?>
					<span class="lkdp-c__flags">
						<?php if ( ! empty( $extra['linked'] ) ) : ?>
							<span class="lkdp-flag lkdp-flag--linked"><?php esc_html_e( 'Linked comment', 'lekhana-discussion-pro' ); ?></span>
						<?php endif; ?>
						<?php if ( $info['pinned'] && ! empty( $extra['pinned'] ) ) : ?>
							<span class="lkdp-flag lkdp-flag--pinned"><?php echo LKDP_Discussion::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php esc_html_e( 'Pinned', 'lekhana-discussion-pro' ); ?></span>
						<?php endif; ?>
						<?php if ( $info['featured'] ) : ?>
							<span class="lkdp-flag lkdp-flag--featured"><?php echo LKDP_Discussion::icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php esc_html_e( 'Featured', 'lekhana-discussion-pro' ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $info['topic'] && isset( $lkdp_topics[ $info['topic'] ] ) ) : ?>
							<span class="lkdp-flag lkdp-flag--topic">#<?php echo esc_html( $lkdp_topics[ $info['topic'] ] ); ?></span>
						<?php endif; ?>
					</span>
				<?php endif; ?>
			</header>

			<div class="lkdp-c__text">
				<?php echo $info['text']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered by comment_text (kses on save). ?>
			</div>
			<?php if ( $info['pending'] ) : ?>
				<p class="lkdp-c__pending"><?php esc_html_e( 'Your comment is waiting for approval. Only you can see it.', 'lekhana-discussion-pro' ); ?></p>
			<?php endif; ?>
			</div>

			<footer class="lkdp-c__actions">
				<?php if ( 'none' !== $lkdp_s['vote_mode'] && ! $info['pending'] ) : ?>
					<span class="lkdp-vote" role="group" aria-label="<?php esc_attr_e( 'Votes', 'lekhana-discussion-pro' ); ?>">
						<button type="button" class="lkdp-act lkdp-vote__up" data-vote="1" aria-pressed="false" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'Up-vote %s', 'lekhana-discussion-pro' ), $lkdp_of ) ); ?>"><?php echo LKDP_Discussion::icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></button>
						<span class="lkdp-vote__score" aria-live="polite"><span class="screen-reader-text"><?php esc_html_e( 'Score:', 'lekhana-discussion-pro' ); ?> </span><span class="lkdp-vote__n"><?php echo esc_html( number_format_i18n( $info['score'] ) ); ?></span></span>
						<?php if ( 'updown' === $lkdp_s['vote_mode'] ) : ?>
							<button type="button" class="lkdp-act lkdp-vote__down" data-vote="-1" aria-pressed="false" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'Down-vote %s', 'lekhana-discussion-pro' ), $lkdp_of ) ); ?>"><?php echo LKDP_Discussion::icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></button>
						<?php endif; ?>
					</span>
				<?php endif; ?>

				<?php if ( $ctx['reactions'] && ! $info['pending'] ) : ?>
					<span class="lkdp-reacts">
						<?php foreach ( $ctx['reactions'] as $lkdp_k => $lkdp_r ) : ?>
							<?php
							$lkdp_n = isset( $info['reactions'][ $lkdp_k ] ) ? (int) $info['reactions'][ $lkdp_k ] : 0;
							if ( ! $lkdp_n ) {
								continue;
							}
							?>
							<button type="button" class="lkdp-react" data-reaction="<?php echo esc_attr( $lkdp_k ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( $lkdp_r[1] . ', ' . $lkdp_n ); ?>" title="<?php echo esc_attr( $lkdp_r[1] ); ?>"><span class="lkdp-react__e" aria-hidden="true"><?php echo esc_html( $lkdp_r[0] ); ?></span><span class="lkdp-react__n" aria-hidden="true"><?php echo esc_html( number_format_i18n( $lkdp_n ) ); ?></span></button>
						<?php endforeach; ?>
						<span class="lkdp-picker">
							<button type="button" class="lkdp-act lkdp-picker__btn" aria-haspopup="true" aria-expanded="false" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'React to %s', 'lekhana-discussion-pro' ), $lkdp_of ) ); ?>"><?php echo LKDP_Discussion::icon( 'smile' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span class="lkdp-plus" aria-hidden="true">+</span></button>
						</span>
					</span>
				<?php endif; ?>

				<?php if ( $ctx['open'] && ! $info['pending'] ) : ?>
					<a class="lkdp-act lkdp-reply" rel="nofollow" href="<?php echo esc_url( add_query_arg( 'replytocom', $lkdp_id, get_permalink( $comment->comment_post_ID ) ) . '#respond' ); ?>" data-reply="<?php echo (int) ( $lkdp_max ? $comment->comment_parent : $lkdp_id ); ?>" data-mention="<?php echo $lkdp_max && ! $lkdp_root ? '1' : '0'; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'Reply to %s', 'lekhana-discussion-pro' ), $lkdp_of ) ); ?>"><?php echo LKDP_Discussion::icon( 'reply' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span class="lkdp-act__t"><?php esc_html_e( 'Reply', 'lekhana-discussion-pro' ); ?></span></a>
					<?php if ( $lkdp_s['quotes'] ) : ?>
						<button type="button" class="lkdp-act lkdp-quote" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'Quote %s', 'lekhana-discussion-pro' ), $lkdp_of ) ); ?>"><?php echo LKDP_Discussion::icon( 'quote' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span class="lkdp-act__t"><?php esc_html_e( 'Quote', 'lekhana-discussion-pro' ); ?></span></button>
					<?php endif; ?>
				<?php endif; ?>

				<span class="lkdp-menu"><button type="button" class="lkdp-act lkdp-menu__btn" aria-haspopup="menu" aria-expanded="false" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'More actions for %s', 'lekhana-discussion-pro' ), $lkdp_of ) ); ?>"><?php echo LKDP_Discussion::icon( 'more' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></button></span>
			</footer>
		</div>
	</article>
	<?php if ( '' !== $children || ! $lkdp_max ) : ?>
		<ol class="lkdp-children" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: name. */ __( 'Replies to %s', 'lekhana-discussion-pro' ), $info['name'] ) ); ?>"><?php echo $children; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered items. ?></ol>
	<?php endif; ?>
</li>
