<?php
/**
 * The body of an article in a Lekhana single layout: content with its table of contents, share links,
 * author box, tags, previous/next, related articles, comments and the optional sidebar.
 * Pro single layouts can include it too: Lekhana_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $design ) ).
 *
 * Variables: $post (WP_Post), $design (array).
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

$lekhana_side  = in_array( $design['sidebar'], array( 'left', 'right' ), true ) ? $design['sidebar'] : 'none';
$lekhana_toc   = in_array( $design['toc'], array( 'top', 'sticky' ), true ) ? Lekhana_Render::part( 'toc', $post, $design ) : '';
$lekhana_rail  = '' !== $lekhana_toc && 'sticky' === $design['toc'] && 'none' === $lekhana_side;
$lekhana_share = 'none' !== $design['share_position'] ? Lekhana_Render::part( 'share', $post, $design ) : '';
$lekhana_pos   = (string) $design['share_position'];
$lekhana_class = 'lekhana-article__layout is-sidebar-' . $lekhana_side . ( $lekhana_rail ? ' has-rail' : '' );
$lekhana_p     = static function ( $name ) use ( $post, $design ) {
	echo Lekhana_Render::part( $name, $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
};
?>
<div class="<?php echo esc_attr( $lekhana_class ); ?>">
	<?php if ( $lekhana_rail ) : ?>
		<div class="lekhana-article__rail"><?php echo $lekhana_toc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
	<?php endif; ?>
	<div class="lekhana-article__main">
		<?php
		if ( in_array( $lekhana_pos, array( 'top', 'both' ), true ) ) {
			echo $lekhana_share; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		}
		if ( 'top' === $design['author_bio'] ) {
			$lekhana_p( 'author_bio' );
		}
		if ( 'top' === $design['toc'] || ( 'sticky' === $design['toc'] && ! $lekhana_rail && 'none' === $lekhana_side ) ) {
			echo $lekhana_toc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		} elseif ( 'sticky' === $design['toc'] && 'none' !== $lekhana_side ) {
			// Small screens: the sidebar drops below, so show the contents at the top too.
			echo '<div class="lekhana-toc-inline">' . $lekhana_toc . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		} elseif ( $lekhana_rail ) {
			echo '<div class="lekhana-toc-inline">' . $lekhana_toc . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		}
		$lekhana_p( 'content' );
		$lekhana_p( 'tags' );
		if ( in_array( $lekhana_pos, array( 'bottom', 'both', 'floating' ), true ) ) {
			echo '<div class="lekhana-share-end' . ( 'floating' === $lekhana_pos ? ' is-float-fallback' : '' ) . '">' . $lekhana_share . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		}
		if ( 'bottom' === $design['author_bio'] ) {
			$lekhana_p( 'author_bio' );
		}
		if ( ! empty( $design['prev_next'] ) ) {
			$lekhana_p( 'prev_next' );
		}
		if ( 'after_content' === $design['related_position'] || ( 'sidebar' === $design['related_position'] && 'none' === $lekhana_side ) ) {
			$lekhana_p( 'related' );
		}
		$lekhana_p( 'comments' );
		?>
	</div>
	<?php if ( 'none' !== $lekhana_side ) : ?>
		<aside class="lekhana-article__sidebar<?php echo ! empty( $design['sticky_sidebar'] ) ? ' is-sticky' : ''; ?>" aria-label="<?php esc_attr_e( 'Sidebar', 'lekhana-blog-manager' ); ?>">
			<div class="lekhana-article__sidebar-inner">
				<?php
				$lekhana_p( 'sidebar' );
				?>
			</div>
			<?php if ( 'sticky' === $design['toc'] && '' !== $lekhana_toc ) : ?>
				<div class="lekhana-toc-stick"><?php echo $lekhana_toc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
			<?php endif; ?>
		</aside>
	<?php endif; ?>
</div>
<?php if ( 'floating' === $lekhana_pos && '' !== $lekhana_share ) : ?>
	<div class="lekhana-share-float"><?php echo $lekhana_share; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
<?php endif; ?>
