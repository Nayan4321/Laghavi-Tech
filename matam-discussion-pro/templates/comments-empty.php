<?php
/**
 * Empty list.
 *
 * @package MatamDiscussionPro
 *
 * @var bool $filtered A filter is active.
 */

defined( 'ABSPATH' ) || exit;
?>
<li class="mtdp-empty">
	<span class="mtdp-empty__art" aria-hidden="true"><?php echo MTDP_Discussion::icon( 'reply' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
	<?php if ( ! empty( $filtered ) ) : ?>
		<p><?php esc_html_e( 'No discussions here yet.', 'matam-discussion-pro' ); ?></p>
	<?php else : ?>
		<p><strong><?php esc_html_e( 'No comments yet.', 'matam-discussion-pro' ); ?></strong><br /><?php esc_html_e( 'Be the first to share what you think.', 'matam-discussion-pro' ); ?></p>
	<?php endif; ?>
</li>
