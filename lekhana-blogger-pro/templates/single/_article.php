<?php
/**
 * Shared markup of the Pro article layouts (each templates/single/<key>.php calls LKBP_Layouts::article()).
 *
 * Variables: $post (WP_Post), $design (array, with the layout's own values applied), $layout (string).
 * Honours: single_image (above, wide, full, beside, overlay, none), single_header (standard, magazine,
 * author, minimal), breadcrumbs (above_title, above_image), progress_bar, toc (top, sticky), share_position
 * (top, bottom, both, floating), author_bio (top, bottom), related_position, prev_next, sidebar (left,
 * right), sticky_sidebar, two_columns, widths, colours, fonts, heading style and breakpoints.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_img    = (string) $design['single_image'];
$lkbp_head   = (string) $design['single_header'];
$lkbp_image  = 'none' === $lkbp_img ? '' : Lekhana_Render::part( 'image', $post, $design );
$lkbp_img    = '' === $lkbp_image ? 'none' : $lkbp_img;
$lkbp_crumb  = 'none' !== $design['breadcrumbs'] ? Lekhana_Render::part( 'breadcrumbs', $post, $design ) : '';
$lkbp_side   = in_array( $design['sidebar'], array( 'left', 'right' ), true );
$lkbp_two    = 'two-column' === $layout;
$lkbp_p      = static function ( $name, $d = null ) use ( $post, $design ) {
	return Lekhana_Render::part( $name, $post, null === $d ? $design : $d );
};

// The heading block for each header style.
switch ( $lkbp_head ) {
	case 'minimal':
		$lkbp_kicker = get_the_date( '', $post );
		$lkbp_cats   = $lkbp_p( 'categories', array_merge( $design, array( 'category_style' => 'text' ) ) );
		$lkbp_header = '<div class="lkbp-kicker"><time datetime="' . esc_attr( get_the_date( DATE_W3C, $post ) ) . '">' . esc_html( $lkbp_kicker ) . '</time>' . $lkbp_cats . '</div>'
			. $lkbp_p( 'title' )
			. $lkbp_p( 'excerpt' )
			. $lkbp_p( 'byline', array_merge( $design, array( 'meta_items' => array_values( array_diff( (array) $design['meta_items'], array( 'date' ) ) ) ) ) );
		break;
	case 'magazine':
		$lkbp_header = $lkbp_p( 'categories' ) . $lkbp_p( 'title' ) . $lkbp_p( 'excerpt' )
			. '<div class="lkbp-head-row">' . $lkbp_p( 'byline' ) . ( in_array( $design['share_position'], array( 'top', 'both' ), true ) ? $lkbp_p( 'share_pro' ) : '' ) . '</div>';
		break;
	case 'author':
		$lkbp_header = $lkbp_p( 'author_header' ) . $lkbp_p( 'categories' ) . $lkbp_p( 'title' ) . $lkbp_p( 'excerpt' )
			. $lkbp_p( 'meta', array_merge( $design, array( 'meta_items' => array_values( array_diff( (array) $design['meta_items'], array( 'author', 'author_photo' ) ) ) ) ) );
		break;
	default:
		$lkbp_header = $lkbp_p( 'categories' ) . $lkbp_p( 'title' ) . $lkbp_p( 'excerpt' ) . $lkbp_p( 'byline' );
}

// In the magazine header the share buttons already sit next to the byline.
$lkbp_body_design = $design;
if ( 'magazine' === $lkbp_head && 'top' === $design['share_position'] ) {
	$lkbp_body_design['share_position'] = 'none';
} elseif ( 'magazine' === $lkbp_head && 'both' === $design['share_position'] ) {
	$lkbp_body_design['share_position'] = 'bottom';
}
if ( $lkbp_two ) {
	$lkbp_body_design['toc'] = 'none';
	if ( in_array( $design['share_position'], array( 'top', 'both' ), true ) ) {
		$lkbp_body_design['share_position'] = 'both' === $design['share_position'] ? 'bottom' : 'none';
	}
}

$lkbp_classes = 'lekhana-article lkbp-art lkbp-a-' . $layout . ' lkbp-img-' . $lkbp_img . ' lkbp-head-' . $lkbp_head
	. ( $lkbp_side && ! $lkbp_two ? ' has-sidebar' : '' )
	. ( 'column' === $layout || 'minimal' === $lkbp_head ? ' lkbp-centered' : '' )
	. ' ' . Lekhana_Design::classes( $design );
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, implode( ' ', get_post_class( $lkbp_classes, $post ) ) );

echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS, tags stripped.
?>
<article id="post-<?php echo (int) $post->ID; ?>"<?php echo $lkbp_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in LKBP_Layouts::open(). ?> style="<?php echo esc_attr( Lekhana_Design::css_vars( $design ) ); ?>">
	<?php
	if ( ! empty( $design['progress_bar'] ) ) {
		echo $lkbp_p( 'progress' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
	}
	if ( '' !== $lkbp_crumb && ( 'above_image' === $design['breadcrumbs'] || in_array( $lkbp_img, array( 'full', 'none' ), true ) && 'minimal' !== $lkbp_head ) && 'overlay' !== $lkbp_img ) {
		echo '<div class="lkbp-crumbs-top">' . $lkbp_crumb . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
		$lkbp_crumb = '';
	}

	if ( $lkbp_two ) :
		$lkbp_toc = in_array( $design['toc'], array( 'top', 'sticky' ), true ) ? $lkbp_p( 'toc', array_merge( $design, array( 'toc' => 'top' ) ) ) : '';
		?>
		<div class="lkbp-two">
			<div class="lkbp-two__aside">
				<div class="lkbp-two__sticky">
					<header class="lekhana-article__header lkbp-head">
						<?php echo $lkbp_crumb . $lkbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
					</header>
					<?php if ( '' !== $lkbp_image ) : ?>
						<div class="lekhana-article__media lkbp-two__media"><?php echo $lkbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
					<?php endif; ?>
					<?php
					if ( in_array( $design['share_position'], array( 'top', 'both' ), true ) && 'magazine' !== $lkbp_head ) {
						echo $lkbp_p( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
					}
					echo $lkbp_toc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part.
					?>
				</div>
			</div>
			<div class="lkbp-two__body">
				<?php Lekhana_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $lkbp_body_design ) ); ?>
			</div>
		</div>
		<?php
	elseif ( 'overlay' === $lkbp_img ) :
		?>
		<div class="lekhana-article__cover lkbp-cover">
			<?php echo $lkbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?>
			<header class="lekhana-article__header lkbp-head">
				<?php echo $lkbp_crumb . $lkbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
			</header>
		</div>
		<?php
		Lekhana_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $lkbp_body_design ) );
	elseif ( 'beside' === $lkbp_img ) :
		?>
		<div class="lkbp-beside">
			<header class="lekhana-article__header lkbp-head">
				<?php echo $lkbp_crumb . $lkbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
			</header>
			<div class="lekhana-article__media lkbp-beside__media"><?php echo $lkbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
		</div>
		<?php
		Lekhana_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $lkbp_body_design ) );
	else :
		if ( in_array( $lkbp_img, array( 'full', 'above' ), true ) ) :
			?>
			<div class="lekhana-article__media lkbp-media lkbp-media--<?php echo esc_attr( $lkbp_img ); ?>"><?php echo $lkbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
			<?php
		endif;
		?>
		<header class="lekhana-article__header lkbp-head">
			<?php echo $lkbp_crumb . $lkbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped parts. ?>
		</header>
		<?php if ( 'wide' === $lkbp_img ) : ?>
			<div class="lekhana-article__media lkbp-media lkbp-media--wide"><?php echo $lkbp_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped part. ?></div>
		<?php endif; ?>
		<?php
		Lekhana_Render::template_part( 'article-body', array( 'post' => $post, 'design' => $lkbp_body_design ) );
	endif;
	?>
</article>
