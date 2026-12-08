<?php
/**
 * Empty list.
 *
 * @package LekhanaDiscussionPro
 *
 * @var bool $filtered A filter is active.
 */

defined( 'ABSPATH' ) || exit;
?>
<li class="lkdp-empty">
	<span class="lkdp-empty__art" aria-hidden="true"><?php echo LKDP_Discussion::icon( 'reply' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
	<?php if ( ! empty( $filtered ) ) : ?>
		<p><?php esc_html_e( 'No discussions here yet.', 'lekhana-discussion-pro' ); ?></p>
	<?php else : ?>
		<p><strong><?php esc_html_e( 'No comments yet.', 'lekhana-discussion-pro' ); ?></strong><br /><?php esc_html_e( 'Be the first to share what you think.', 'lekhana-discussion-pro' ); ?></p>
	<?php endif; ?>
</li>
