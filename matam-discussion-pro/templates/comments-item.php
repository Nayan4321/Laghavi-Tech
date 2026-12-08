<?php
/**
 * One comment. Same markup for all six designs; comments.css arranges it per style.
 *
 * @package MatamDiscussionPro
 *
 * @var WP_Comment $comment  Comment.
 * @var int        $depth    Depth (1 = top level).
 * @var array      $ctx      Context.
 * @var array      $extra    pinned, linked, reply_to.
 * @var string     $children Rendered replies.
 * @var array      $info     MTDP_Discussion::info().
 */

defined( 'ABSPATH' ) || exit;

$mtdp_id    = (int) $comment->comment_ID;
$mtdp_s     = $ctx['settings'];
$mtdp_root  = 0 === (int) $comment->comment_parent;
$mtdp_max   = $depth >= (int) $ctx['depth'];
$mtdp_cls   = array( 'mtdp-c', 'depth-' . $depth );
$mtdp_cls[] = $mtdp_root ? 'is-root' : 'is-reply';
if ( $info['pinned'] && ! empty( $extra['pinned'] ) ) {
	$mtdp_cls[] = 'is-pinned';
}
if ( $info['featured'] ) {
	$mtdp_cls[] = 'is-featured';
}
if ( ! empty( $extra['linked'] ) ) {
	$mtdp_cls[] = 'is-linked';
}
if ( $info['pending'] ) {
	$mtdp_cls[] = 'is-pending';
}
foreach ( $info['badges'] as $mtdp_b ) {
	if ( in_array( $mtdp_b['key'], array( 'author', 'team' ), true ) ) {
		$mtdp_cls[] = 'is-' . $mtdp_b['key'];
	}
}
if ( '' !== $children ) {
	$mtdp_cls[] = 'has-replies';
}
$mtdp_name_id = 'mtdp-n-' . $mtdp_id;
$mtdp_topics  = MTDP_Discussion::topics();
$mtdp_profile = $mtdp_s['profiles'] && MTDP_Discussion::valid_key( $info['key'] );
/* translators: %s: commenter name. */
$mtdp_of = sprintf( __( 'comment by %s', 'matam-discussion-pro' ), $info['name'] );
?>
<li id="comment-<?php echo (int) $mtdp_id; ?>" class="<?php echo esc_attr( implode( ' ', $mtdp_cls ) ); ?>" data-id="<?php echo (int) $mtdp_id; ?>" data-parent="<?php echo (int) $comment->comment_parent; ?>" data-key="<?php echo esc_attr( $info['key'] ); ?>" data-name="<?php echo esc_attr( $info['name'] ); ?>" data-depth="<?php echo (int) $depth; ?>" data-topic="<?php echo esc_attr( $info['topic'] ); ?>">
	<article class="mtdp-c__body" aria-labelledby="<?php echo esc_attr( $mtdp_name_id ); ?>">
		<div class="mtdp-c__side">
			<?php if ( $mtdp_profile ) : ?>
				<a class="mtdp-c__avatar" href="<?php echo esc_url( MTDP_Discussion::profile_url( $info['key'] ) ); ?>" data-mtdp-profile="<?php echo esc_attr( $info['key'] ); ?>" tabindex="-1" aria-hidden="true"><?php echo $info['avatar']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() output. ?></a>
			<?php else : ?>
				<span class="mtdp-c__avatar" aria-hidden="true"><?php echo $info['avatar']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_avatar() output. ?></span>
			<?php endif; ?>
			<?php if ( null !== $info['level'] || null !== $info['points'] ) : ?>
				<span class="mtdp-c__stats">
					<?php if ( $info['level'] ) : ?>
						<span class="mtdp-c__lvl mtdp-lvl-<?php echo (int) $info['level']['index']; ?>"><?php echo esc_html( $info['level']['label'] ); ?></span>
					<?php endif; ?>
					<?php if ( null !== $info['points'] ) : ?>
						<span class="mtdp-c__pts">
							<?php
							/* translators: %s: points. */
							echo esc_html( sprintf( _n( '%s point', '%s points', $info['points'], 'matam-discussion-pro' ), number_format_i18n( $info['points'] ) ) );
							?>
						</span>
					<?php endif; ?>
					<?php if ( null !== $info['count'] ) : ?>
						<span class="mtdp-c__cnt">
							<?php
							/* translators: %s: comments. */
							echo esc_html( sprintf( _n( '%s comment', '%s comments', $info['count'], 'matam-discussion-pro' ), number_format_i18n( $info['count'] ) ) );
							?>
						</span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</div>
		<div class="mtdp-c__main">
			<div class="mtdp-c__bubble">
			<header class="mtdp-c__head">
				<span class="mtdp-c__who">
					<?php if ( $mtdp_profile ) : ?>
						<a id="<?php echo esc_attr( $mtdp_name_id ); ?>" class="mtdp-c__name" href="<?php echo esc_url( MTDP_Discussion::profile_url( $info['key'] ) ); ?>" data-mtdp-profile="<?php echo esc_attr( $info['key'] ); ?>"><?php echo esc_html( $info['name'] ); ?></a>
					<?php elseif ( '' !== $info['url'] ) : ?>
						<a id="<?php echo esc_attr( $mtdp_name_id ); ?>" class="mtdp-c__name" href="<?php echo esc_url( $info['url'] ); ?>" rel="external nofollow ugc"><?php echo esc_html( $info['name'] ); ?></a>
					<?php else : ?>
						<span id="<?php echo esc_attr( $mtdp_name_id ); ?>" class="mtdp-c__name"><?php echo esc_html( $info['name'] ); ?></span>
					<?php endif; ?>
					<?php foreach ( $info['badges'] as $mtdp_b ) : ?>
						<span class="mtdp-badge mtdp-badge--<?php echo esc_attr( $mtdp_b['key'] ); ?>" title="<?php echo esc_attr( $mtdp_b['title'] ); ?>">
							<?php if ( ! empty( $mtdp_b['icon'] ) ) : ?>
								<span class="mtdp-badge__icon" aria-hidden="true"><?php echo esc_html( $mtdp_b['icon'] ); ?></span><span class="mtdp-badge__text"><?php echo esc_html( $mtdp_b['label'] ); ?></span>
							<?php else : ?>
								<?php echo MTDP_Discussion::icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php echo esc_html( $mtdp_b['label'] ); ?>
							<?php endif; ?>
						</span>
					<?php endforeach; ?>
					<?php if ( $info['level'] ) : ?>
						<span class="mtdp-lvl mtdp-lvl-<?php echo (int) $info['level']['index']; ?>"><?php echo esc_html( $info['level']['label'] ); ?></span>
					<?php endif; ?>
				</span>
				<?php if ( ! empty( $extra['reply_to'] ) ) : ?>
					<span class="mtdp-c__to">
						<?php echo MTDP_Discussion::icon( 'reply' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
						<?php
						/* translators: %s: name. */
						echo esc_html( sprintf( __( 'to %s', 'matam-discussion-pro' ), $extra['reply_to'] ) );
						?>
					</span>
				<?php endif; ?>
				<a class="mtdp-c__time" href="<?php echo esc_url( $info['link'] ); ?>"><time datetime="<?php echo esc_attr( $info['iso'] ); ?>" title="<?php echo esc_attr( $info['full_date'] ); ?>"><?php echo esc_html( $info['date'] ); ?></time></a>
				<?php if ( $info['edited'] ) : ?>
					<span class="mtdp-c__edited" title="<?php echo esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $info['edited'] ) ); ?>"><?php esc_html_e( '(edited)', 'matam-discussion-pro' ); ?></span>
				<?php endif; ?>
				<?php if ( ( $info['pinned'] && ! empty( $extra['pinned'] ) ) || $info['featured'] || '' !== $info['topic'] || ! empty( $extra['linked'] ) ) : ?>
					<span class="mtdp-c__flags">
						<?php if ( ! empty( $extra['linked'] ) ) : ?>
							<span class="mtdp-flag mtdp-flag--linked"><?php esc_html_e( 'Linked comment', 'matam-discussion-pro' ); ?></span>
						<?php endif; ?>
						<?php if ( $info['pinned'] && ! empty( $extra['pinned'] ) ) : ?>
							<span class="mtdp-flag mtdp-flag--pinned"><?php echo MTDP_Discussion::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php esc_html_e( 'Pinned', 'matam-discussion-pro' ); ?></span>
						<?php endif; ?>
						<?php if ( $info['featured'] ) : ?>
							<span class="mtdp-flag mtdp-flag--featured"><?php echo MTDP_Discussion::icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php esc_html_e( 'Featured', 'matam-discussion-pro' ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $info['topic'] && isset( $mtdp_topics[ $info['topic'] ] ) ) : ?>
							<span class="mtdp-flag mtdp-flag--topic">#<?php echo esc_html( $mtdp_topics[ $info['topic'] ] ); ?></span>
						<?php endif; ?>
					</span>
				<?php endif; ?>
			</header>

			<div class="mtdp-c__text">
				<?php echo $info['text']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered by comment_text (kses on save). ?>
			</div>
			<?php if ( $info['pending'] ) : ?>
				<p class="mtdp-c__pending"><?php esc_html_e( 'Your comment is waiting for approval. Only you can see it.', 'matam-discussion-pro' ); ?></p>
			<?php endif; ?>
			</div>

			<footer class="mtdp-c__actions">
				<?php if ( 'none' !== $mtdp_s['vote_mode'] && ! $info['pending'] ) : ?>
					<span class="mtdp-vote" role="group" aria-label="<?php esc_attr_e( 'Votes', 'matam-discussion-pro' ); ?>">
						<button type="button" class="mtdp-act mtdp-vote__up" data-vote="1" aria-pressed="false" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'Up-vote %s', 'matam-discussion-pro' ), $mtdp_of ) ); ?>"><?php echo MTDP_Discussion::icon( 'up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></button>
						<span class="mtdp-vote__score" aria-live="polite"><span class="screen-reader-text"><?php esc_html_e( 'Score:', 'matam-discussion-pro' ); ?> </span><span class="mtdp-vote__n"><?php echo esc_html( number_format_i18n( $info['score'] ) ); ?></span></span>
						<?php if ( 'updown' === $mtdp_s['vote_mode'] ) : ?>
							<button type="button" class="mtdp-act mtdp-vote__down" data-vote="-1" aria-pressed="false" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'Down-vote %s', 'matam-discussion-pro' ), $mtdp_of ) ); ?>"><?php echo MTDP_Discussion::icon( 'down' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></button>
						<?php endif; ?>
					</span>
				<?php endif; ?>

				<?php if ( $ctx['reactions'] && ! $info['pending'] ) : ?>
					<span class="mtdp-reacts">
						<?php foreach ( $ctx['reactions'] as $mtdp_k => $mtdp_r ) : ?>
							<?php $mtdp_n = isset( $info['reactions'][ $mtdp_k ] ) ? (int) $info['reactions'][ $mtdp_k ] : 0; ?>
							<button type="button" class="mtdp-react<?php echo $mtdp_n ? '' : ' is-zero'; ?>" data-reaction="<?php echo esc_attr( $mtdp_k ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( $mtdp_r[1] . ', ' . $mtdp_n ); ?>" title="<?php echo esc_attr( $mtdp_r[1] ); ?>"><span class="mtdp-react__e" aria-hidden="true"><?php echo esc_html( $mtdp_r[0] ); ?></span><span class="mtdp-react__n" aria-hidden="true"><?php echo $mtdp_n ? esc_html( number_format_i18n( $mtdp_n ) ) : ''; ?></span></button>
						<?php endforeach; ?>
						<span class="mtdp-picker">
							<button type="button" class="mtdp-act mtdp-picker__btn" aria-haspopup="true" aria-expanded="false" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'React to %s', 'matam-discussion-pro' ), $mtdp_of ) ); ?>"><?php echo MTDP_Discussion::icon( 'smile' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span class="mtdp-plus" aria-hidden="true">+</span></button>
						</span>
					</span>
				<?php endif; ?>

				<?php if ( $ctx['open'] && ! $info['pending'] ) : ?>
					<a class="mtdp-act mtdp-reply" rel="nofollow" href="<?php echo esc_url( add_query_arg( 'replytocom', $mtdp_id, get_permalink( $comment->comment_post_ID ) ) . '#respond' ); ?>" data-reply="<?php echo (int) ( $mtdp_max ? $comment->comment_parent : $mtdp_id ); ?>" data-mention="<?php echo $mtdp_max && ! $mtdp_root ? '1' : '0'; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'Reply to %s', 'matam-discussion-pro' ), $mtdp_of ) ); ?>"><?php echo MTDP_Discussion::icon( 'reply' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span class="mtdp-act__t"><?php esc_html_e( 'Reply', 'matam-discussion-pro' ); ?></span></a>
					<?php if ( $mtdp_s['quotes'] ) : ?>
						<button type="button" class="mtdp-act mtdp-quote" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'Quote %s', 'matam-discussion-pro' ), $mtdp_of ) ); ?>"><?php echo MTDP_Discussion::icon( 'quote' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span class="mtdp-act__t"><?php esc_html_e( 'Quote', 'matam-discussion-pro' ); ?></span></button>
					<?php endif; ?>
				<?php endif; ?>

				<span class="mtdp-menu">
					<button type="button" class="mtdp-act mtdp-menu__btn" aria-haspopup="true" aria-expanded="false" aria-controls="mtdp-m-<?php echo (int) $mtdp_id; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: comment by …. */ __( 'More actions for %s', 'matam-discussion-pro' ), $mtdp_of ) ); ?>"><?php echo MTDP_Discussion::icon( 'more' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></button>
					<span class="mtdp-menu__list" id="mtdp-m-<?php echo (int) $mtdp_id; ?>" role="menu" hidden>
						<button type="button" role="menuitem" data-do="copy"><?php echo MTDP_Discussion::icon( 'link' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php esc_html_e( 'Copy link', 'matam-discussion-pro' ); ?></button>
						<button type="button" role="menuitem" data-do="edit" hidden><?php echo MTDP_Discussion::icon( 'edit' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php esc_html_e( 'Edit', 'matam-discussion-pro' ); ?></button>
						<?php if ( $mtdp_s['follow'] && $ctx['open'] ) : ?>
							<button type="button" role="menuitem" data-do="follow"><?php echo MTDP_Discussion::icon( 'bell' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span><?php esc_html_e( 'Follow this discussion', 'matam-discussion-pro' ); ?></span></button>
						<?php endif; ?>
						<button type="button" role="menuitem" data-do="pin" class="mtdp-mod" hidden><?php echo MTDP_Discussion::icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span><?php echo $info['pinned'] ? esc_html__( 'Unpin', 'matam-discussion-pro' ) : esc_html__( 'Pin to top', 'matam-discussion-pro' ); ?></span></button>
						<button type="button" role="menuitem" data-do="feature" class="mtdp-mod" hidden><?php echo MTDP_Discussion::icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span><?php echo $info['featured'] ? esc_html__( 'Remove from featured', 'matam-discussion-pro' ) : esc_html__( 'Feature', 'matam-discussion-pro' ); ?></span></button>
						<?php if ( $mtdp_s['reports'] ) : ?>
							<button type="button" role="menuitem" data-do="report" class="mtdp-not-mine"><?php echo MTDP_Discussion::icon( 'flag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span><?php esc_html_e( 'Report', 'matam-discussion-pro' ); ?></span></button>
						<?php endif; ?>
						<?php if ( $mtdp_s['blocking'] && MTDP_Discussion::valid_key( $info['key'] ) ) : ?>
							<button type="button" role="menuitem" data-do="block" class="mtdp-not-mine"><?php echo MTDP_Discussion::icon( 'block' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><span>
							<?php
							/* translators: %s: name. */
							echo esc_html( sprintf( __( 'Hide comments from %s', 'matam-discussion-pro' ), $info['name'] ) );
							?>
							</span></button>
						<?php endif; ?>
					</span>
				</span>
			</footer>
		</div>
	</article>
	<?php if ( '' !== $children || ! $mtdp_max ) : ?>
		<ol class="mtdp-children" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: name. */ __( 'Replies to %s', 'matam-discussion-pro' ), $info['name'] ) ); ?>"><?php echo $children; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered items. ?></ol>
	<?php endif; ?>
</li>
