<?php
/**
 * Single layout – Wide image: a wide (or full-width) featured image, then the title and the article.
 *
 * Variables: $post (WP_Post, also the global post), $design (array), $layout (string).
 * Honours: single_image (wide, full, overlay = title over the image, none), breadcrumbs, progress_bar,
 * toc, share_position, author_bio, related_position, prev_next, sidebar, sticky_sidebar, two_columns,
 * widths, colours, fonts.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

$lekhana_img   = in_array( $design['single_image'], array( 'full', 'overlay', 'none' ), true ) ? $design['single_image'] : 'wide';
$lekhana_image = 'none' === $lekhana_img ? '' : Lekhana_Render::part( 'image', $post, $design );
$lekhana_img   = '' === $lekhana_image ? 'none' : $lekhana_img;
$lekhana_crumb = 'none' !== $design['breadcrumbs'] ? Lekhana_Render::part( 'breadcrumbs', $post, $design ) : '';
$lekhana_head  = Lekhana_Render::part( 'categories', $post, $design )
	. Lekhana_Render::part( 'title', $post, $design )
	. Lekhana_Render::part( 'excerpt', $post, $design )
	. Lekhana_Render::part( 'meta', $post, $design );
?>
<article id="post-<?php echo (int) $post->ID; ?>" class="<?php echo esc_attr( implode( ' ', get_post_class( 'lekhana-article lekhana-a-wide lekhana-hero-' . $lekhana_img . ' ' . ( in_array( $design['sidebar'], array( 'left', 'right' ), true ) ? 'has-sidebar ' : '' ) . Lekhana_Design::classes( $design ), $post ) ) ); ?>" style="<?php echo esc_attr( Lekhana_Design::css_vars( $design ) ); ?>">
	<?php
	if ( ! empty( $design['progress_bar'] ) ) {
		echo Lekhana_Render::part( 'progress', $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
	}
	if ( 'above_image' === $design['breadcrumbs'] || 'none' === $lekhana_img ) {
		echo $lekhana_crumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		$lekhana_crumb = '';
	}
	?>
	<?php if ( 'overlay' === $lekhana_img ) : ?>
		<div class="lekhana-article__cover">
			<?php echo $lekhana_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?>
			<header class="lekhana-article__header">
				<?php echo $lekhana_crumb . $lekhana_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
			</header>
		</div>
	<?php else : ?>
		<?php if ( 'none' !== $lekhana_img ) : ?>
			<div class="lekhana-article__media is-<?php echo esc_attr( $lekhana_img ); ?>"><?php echo $lekhana_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
		<?php endif; ?>
		<header class="lekhana-article__header">
			<?php echo $lekhana_crumb . $lekhana_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
		</header>
	<?php endif; ?>
	<?php Lekhana_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $design ) ); ?>
</article>
