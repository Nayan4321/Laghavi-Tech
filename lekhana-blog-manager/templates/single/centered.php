<?php
/**
 * Single layout – Centered reading: a calm, centered reading column with the featured image on top.
 *
 * Variables: $post (WP_Post, also the global post), $design (array), $layout (string).
 * Honours: single_image (above, beside, none), breadcrumbs, progress_bar, toc, share_position,
 * author_bio, related_position, prev_next, sidebar, sticky_sidebar, two_columns, widths, colours, fonts.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

$lekhana_img   = in_array( $design['single_image'], array( 'above', 'beside', 'none' ), true ) ? $design['single_image'] : 'above';
$lekhana_image = 'none' === $lekhana_img ? '' : Lekhana_Render::part( 'image', $post, $design );
$lekhana_img   = '' === $lekhana_image ? 'none' : $lekhana_img;
$lekhana_crumb = 'none' !== $design['breadcrumbs'] ? Lekhana_Render::part( 'breadcrumbs', $post, $design ) : '';
?>
<article id="post-<?php echo (int) $post->ID; ?>" class="<?php echo esc_attr( implode( ' ', get_post_class( 'lekhana-article lekhana-a-centered lekhana-hero-' . $lekhana_img . ' ' . ( in_array( $design['sidebar'], array( 'left', 'right' ), true ) ? 'has-sidebar ' : '' ) . Lekhana_Design::classes( $design ), $post ) ) ); ?>" style="<?php echo esc_attr( Lekhana_Design::css_vars( $design ) ); ?>">
	<?php
	if ( ! empty( $design['progress_bar'] ) ) {
		echo Lekhana_Render::part( 'progress', $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
	}
	if ( 'above_image' === $design['breadcrumbs'] || 'above' !== $lekhana_img ) {
		echo $lekhana_crumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		$lekhana_crumb = '';
	}
	?>
	<div class="lekhana-article__hero">
		<?php if ( 'above' === $lekhana_img ) : ?>
			<div class="lekhana-article__media"><?php echo $lekhana_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
		<?php endif; ?>
		<header class="lekhana-article__header">
			<?php
			echo $lekhana_crumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
			echo Lekhana_Render::part( 'categories', $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
			echo Lekhana_Render::part( 'title', $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
			echo Lekhana_Render::part( 'excerpt', $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
			echo Lekhana_Render::part( 'meta', $post, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
			?>
		</header>
		<?php if ( 'beside' === $lekhana_img ) : ?>
			<div class="lekhana-article__media"><?php echo $lekhana_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
		<?php endif; ?>
	</div>
	<?php Lekhana_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $design ) ); ?>
</article>
