<?php
/**
 * The body of an article in a Matam single layout: content with its table of contents, share links,
 * author box, tags, previous/next, related articles, comments and the optional sidebar.
 * Pro single layouts can include it too: Matam_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $design ) ).
 *
 * Variables: $post (WP_Post), $design (array).
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

$matam_side  = in_array( $design['sidebar'], array( 'left', 'right' ), true ) ? $design['sidebar'] : 'none';
$matam_toc   = in_array( $design['toc'], array( 'top', 'sticky' ), true ) ? Matam_Render::part( 'toc', $post, $design ) : '';
$matam_rail  = '' !== $matam_toc && 'sticky' === $design['toc'] && 'none' === $matam_side;
$matam_share = 'none' !== $design['share_position'] ? Matam_Render::part( 'share', $post, $design ) : '';
$matam_pos   = (string) $design['share_position'];
$matam_class = 'matam-article__layout is-sidebar-' . $matam_side . ( $matam_rail ? ' has-rail' : '' );
$matam_p     = static function ( $name ) use ( $post, $design ) {
	echo Matam_Render::part( $name, $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
};
?>
<div class="<?php echo esc_attr( $matam_class ); ?>">
	<?php if ( $matam_rail ) : ?>
		<div class="matam-article__rail"><?php echo $matam_toc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
	<?php endif; ?>
	<div class="matam-article__main">
		<?php
		if ( in_array( $matam_pos, array( 'top', 'both' ), true ) ) {
			echo $matam_share; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		}
		if ( 'top' === $design['author_bio'] ) {
			$matam_p( 'author_bio' );
		}
		if ( 'top' === $design['toc'] || ( 'sticky' === $design['toc'] && ! $matam_rail && 'none' === $matam_side ) ) {
			echo $matam_toc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		} elseif ( 'sticky' === $design['toc'] && 'none' !== $matam_side ) {
			// Small screens: the sidebar drops below, so show the contents at the top too.
			echo '<div class="matam-toc-inline">' . $matam_toc . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		} elseif ( $matam_rail ) {
			echo '<div class="matam-toc-inline">' . $matam_toc . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		}
		$matam_p( 'content' );
		$matam_p( 'tags' );
		if ( in_array( $matam_pos, array( 'bottom', 'both', 'floating' ), true ) ) {
			echo '<div class="matam-share-end' . ( 'floating' === $matam_pos ? ' is-float-fallback' : '' ) . '">' . $matam_share . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		}
		if ( 'bottom' === $design['author_bio'] ) {
			$matam_p( 'author_bio' );
		}
		if ( ! empty( $design['prev_next'] ) ) {
			$matam_p( 'prev_next' );
		}
		if ( 'after_content' === $design['related_position'] || ( 'sidebar' === $design['related_position'] && 'none' === $matam_side ) ) {
			$matam_p( 'related' );
		}
		$matam_p( 'comments' );
		?>
	</div>
	<?php if ( 'none' !== $matam_side ) : ?>
		<aside class="matam-article__sidebar<?php echo ! empty( $design['sticky_sidebar'] ) ? ' is-sticky' : ''; ?>" aria-label="<?php esc_attr_e( 'Sidebar', 'matam-blog-manager' ); ?>">
			<div class="matam-article__sidebar-inner">
				<?php
				$matam_p( 'sidebar' );
				?>
			</div>
			<?php if ( 'sticky' === $design['toc'] && '' !== $matam_toc ) : ?>
				<div class="matam-toc-stick"><?php echo $matam_toc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
			<?php endif; ?>
		</aside>
	<?php endif; ?>
</div>
<?php if ( 'floating' === $matam_pos && '' !== $matam_share ) : ?>
	<div class="matam-share-float"><?php echo $matam_share; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
<?php endif; ?>
