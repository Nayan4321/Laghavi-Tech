<?php
/**
 * Shared markup of the Pro article layouts (each templates/single/<key>.php calls MTBP_Layouts::article()).
 *
 * Variables: $post (WP_Post), $design (array, with the layout's own values applied), $layout (string).
 * Honours: single_image (above, wide, full, beside, overlay, none), single_header (standard, magazine,
 * author, minimal), breadcrumbs (above_title, above_image), progress_bar, toc (top, sticky), share_position
 * (top, bottom, both, floating), author_bio (top, bottom), related_position, prev_next, sidebar (left,
 * right), sticky_sidebar, two_columns, widths, colours, fonts, heading style and breakpoints.
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_img    = (string) $design['single_image'];
$mtbp_head   = (string) $design['single_header'];
$mtbp_image  = 'none' === $mtbp_img ? '' : Matam_Render::part( 'image', $post, $design );
$mtbp_img    = '' === $mtbp_image ? 'none' : $mtbp_img;
$mtbp_crumb  = 'none' !== $design['breadcrumbs'] ? Matam_Render::part( 'breadcrumbs', $post, $design ) : '';
$mtbp_side   = in_array( $design['sidebar'], array( 'left', 'right' ), true );
$mtbp_two    = 'two-column' === $layout;
$mtbp_p      = static function ( $name, $d = null ) use ( $post, $design ) {
	return Matam_Render::part( $name, $post, null === $d ? $design : $d );
};

// The heading block for each header style.
switch ( $mtbp_head ) {
	case 'minimal':
		$mtbp_kicker = get_the_date( '', $post );
		$mtbp_cats   = $mtbp_p( 'categories', array_merge( $design, array( 'category_style' => 'text' ) ) );
		$mtbp_header = '<div class="mtbp-kicker"><time datetime="' . esc_attr( get_the_date( DATE_W3C, $post ) ) . '">' . esc_html( $mtbp_kicker ) . '</time>' . $mtbp_cats . '</div>'
			. $mtbp_p( 'title' )
			. $mtbp_p( 'excerpt' )
			. $mtbp_p( 'byline', array_merge( $design, array( 'meta_items' => array_values( array_diff( (array) $design['meta_items'], array( 'date' ) ) ) ) ) );
		break;
	case 'magazine':
		$mtbp_header = $mtbp_p( 'categories' ) . $mtbp_p( 'title' ) . $mtbp_p( 'excerpt' )
			. '<div class="mtbp-head-row">' . $mtbp_p( 'byline' ) . ( in_array( $design['share_position'], array( 'top', 'both' ), true ) ? $mtbp_p( 'share_pro' ) : '' ) . '</div>';
		break;
	case 'author':
		$mtbp_header = $mtbp_p( 'author_header' ) . $mtbp_p( 'categories' ) . $mtbp_p( 'title' ) . $mtbp_p( 'excerpt' )
			. $mtbp_p( 'meta', array_merge( $design, array( 'meta_items' => array_values( array_diff( (array) $design['meta_items'], array( 'author', 'author_photo' ) ) ) ) ) );
		break;
	default:
		$mtbp_header = $mtbp_p( 'categories' ) . $mtbp_p( 'title' ) . $mtbp_p( 'excerpt' ) . $mtbp_p( 'byline' );
}

// In the magazine header the share buttons already sit next to the byline.
$mtbp_body_design = $design;
if ( 'magazine' === $mtbp_head && 'top' === $design['share_position'] ) {
	$mtbp_body_design['share_position'] = 'none';
} elseif ( 'magazine' === $mtbp_head && 'both' === $design['share_position'] ) {
	$mtbp_body_design['share_position'] = 'bottom';
}
if ( $mtbp_two ) {
	$mtbp_body_design['toc'] = 'none';
	if ( in_array( $design['share_position'], array( 'top', 'both' ), true ) ) {
		$mtbp_body_design['share_position'] = 'both' === $design['share_position'] ? 'bottom' : 'none';
	}
}

$mtbp_classes = 'matam-article mtbp-art mtbp-a-' . $layout . ' mtbp-img-' . $mtbp_img . ' mtbp-head-' . $mtbp_head
	. ( $mtbp_side && ! $mtbp_two ? ' has-sidebar' : '' )
	. ( 'column' === $layout || 'minimal' === $mtbp_head ? ' mtbp-centered' : '' )
	. ' ' . Matam_Design::classes( $design );
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, implode( ' ', get_post_class( $mtbp_classes, $post ) ) );

echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS, tags stripped.
?>
<article id="post-<?php echo (int) $post->ID; ?>"<?php echo $mtbp_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in MTBP_Layouts::open(). ?> style="<?php echo esc_attr( Matam_Design::css_vars( $design ) ); ?>">
	<?php
	if ( ! empty( $design['progress_bar'] ) ) {
		echo $mtbp_p( 'progress' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
	}
	if ( '' !== $mtbp_crumb && ( 'above_image' === $design['breadcrumbs'] || in_array( $mtbp_img, array( 'full', 'none' ), true ) && 'minimal' !== $mtbp_head ) && 'overlay' !== $mtbp_img ) {
		echo '<div class="mtbp-crumbs-top">' . $mtbp_crumb . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		$mtbp_crumb = '';
	}

	if ( $mtbp_two ) :
		$mtbp_toc = in_array( $design['toc'], array( 'top', 'sticky' ), true ) ? $mtbp_p( 'toc', array_merge( $design, array( 'toc' => 'top' ) ) ) : '';
		?>
		<div class="mtbp-two">
			<div class="mtbp-two__aside">
				<div class="mtbp-two__sticky">
					<header class="matam-article__header mtbp-head">
						<?php echo $mtbp_crumb . $mtbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
					</header>
					<?php if ( '' !== $mtbp_image ) : ?>
						<div class="matam-article__media mtbp-two__media"><?php echo $mtbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
					<?php endif; ?>
					<?php
					if ( in_array( $design['share_position'], array( 'top', 'both' ), true ) && 'magazine' !== $mtbp_head ) {
						echo $mtbp_p( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
					}
					echo $mtbp_toc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
					?>
				</div>
			</div>
			<div class="mtbp-two__body">
				<?php Matam_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $mtbp_body_design ) ); ?>
			</div>
		</div>
		<?php
	elseif ( 'overlay' === $mtbp_img ) :
		?>
		<div class="matam-article__cover mtbp-cover">
			<?php echo $mtbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?>
			<header class="matam-article__header mtbp-head">
				<?php echo $mtbp_crumb . $mtbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
			</header>
		</div>
		<?php
		Matam_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $mtbp_body_design ) );
	elseif ( 'beside' === $mtbp_img ) :
		?>
		<div class="mtbp-beside">
			<header class="matam-article__header mtbp-head">
				<?php echo $mtbp_crumb . $mtbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
			</header>
			<div class="matam-article__media mtbp-beside__media"><?php echo $mtbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
		</div>
		<?php
		Matam_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $mtbp_body_design ) );
	else :
		if ( in_array( $mtbp_img, array( 'full', 'above' ), true ) ) :
			?>
			<div class="matam-article__media mtbp-media mtbp-media--<?php echo esc_attr( $mtbp_img ); ?>"><?php echo $mtbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
			<?php
		endif;
		?>
		<header class="matam-article__header mtbp-head">
			<?php echo $mtbp_crumb . $mtbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
		</header>
		<?php if ( 'wide' === $mtbp_img ) : ?>
			<div class="matam-article__media mtbp-media mtbp-media--wide"><?php echo $mtbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
		<?php endif; ?>
		<?php
		Matam_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $mtbp_body_design ) );
	endif;
	?>
</article>
