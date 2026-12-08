<?php
/**
 * Single layout – Wide image: a wide (or full-width) featured image, then the title and the article.
 *
 * Variables: $post (WP_Post, also the global post), $design (array), $layout (string).
 * Honours: single_image (wide, full, overlay = title over the image, none), breadcrumbs, progress_bar,
 * toc, share_position, author_bio, related_position, prev_next, sidebar, sticky_sidebar, two_columns,
 * widths, colours, fonts.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

$matam_img   = in_array( $design['single_image'], array( 'full', 'overlay', 'none' ), true ) ? $design['single_image'] : 'wide';
$matam_image = 'none' === $matam_img ? '' : Matam_Render::part( 'image', $post, $design );
$matam_img   = '' === $matam_image ? 'none' : $matam_img;
$matam_crumb = 'none' !== $design['breadcrumbs'] ? Matam_Render::part( 'breadcrumbs', $post, $design ) : '';
$matam_head  = Matam_Render::part( 'categories', $post, $design )
	. Matam_Render::part( 'title', $post, $design )
	. Matam_Render::part( 'excerpt', $post, $design )
	. Matam_Render::part( 'meta', $post, $design );
?>
<article id="post-<?php echo (int) $post->ID; ?>" class="<?php echo esc_attr( implode( ' ', get_post_class( 'matam-article matam-a-wide matam-hero-' . $matam_img . ' ' . ( in_array( $design['sidebar'], array( 'left', 'right' ), true ) ? 'has-sidebar ' : '' ) . Matam_Design::classes( $design ), $post ) ) ); ?>" style="<?php echo esc_attr( Matam_Design::css_vars( $design ) ); ?>">
	<?php
	if ( ! empty( $design['progress_bar'] ) ) {
		echo Matam_Render::part( 'progress', $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
	}
	if ( 'above_image' === $design['breadcrumbs'] || 'none' === $matam_img ) {
		echo $matam_crumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		$matam_crumb = '';
	}
	?>
	<?php if ( 'overlay' === $matam_img ) : ?>
		<div class="matam-article__cover">
			<?php echo $matam_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?>
			<header class="matam-article__header">
				<?php echo $matam_crumb . $matam_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
			</header>
		</div>
	<?php else : ?>
		<?php if ( 'none' !== $matam_img ) : ?>
			<div class="matam-article__media is-<?php echo esc_attr( $matam_img ); ?>"><?php echo $matam_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
		<?php endif; ?>
		<header class="matam-article__header">
			<?php echo $matam_crumb . $matam_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
		</header>
	<?php endif; ?>
	<?php Matam_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $design ) ); ?>
</article>
