<?php
/**
 * Pro archive layout – Carousel: a row of cards that slides sideways (CSS scroll snap, arrow buttons,
 * swipe and keyboard). Cards of later pages are appended to the same row.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_i = MTBP_Layouts::start( $q, $args );
list( $mtbp_attr, $mtbp_style ) = MTBP_Layouts::open( $design, 'mtbp-l mtbp-car' );
echo $mtbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
?>
<div<?php echo $mtbp_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open(). ?> data-mtbp-carousel>
	<div class="mtbp-car__bar">
		<p class="mtbp-car__status" aria-live="polite"></p>
		<div class="mtbp-car__nav">
			<button type="button" class="mtbp-car__btn mtbp-car__btn--prev" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous articles', 'matam-blogger-pro' ); ?>" disabled><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 18l-6-6 6-6"/></svg></button>
			<button type="button" class="mtbp-car__btn mtbp-car__btn--next" data-dir="1" aria-label="<?php esc_attr_e( 'Next articles', 'matam-blogger-pro' ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 18l6-6-6-6"/></svg></button>
		</div>
	</div>
	<div class="matam-posts__items mtbp-car__track" data-matam-items role="region" aria-roledescription="<?php esc_attr_e( 'carousel', 'matam-blogger-pro' ); ?>" aria-label="<?php esc_attr_e( 'Articles', 'matam-blogger-pro' ); ?>" tabindex="0">
		<?php echo MTBP_Layouts::cards( $q, MTBP_Layouts::slot( $design, array(), array( '_heading' => 'h3' ) ), $mtbp_i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML. ?>
	</div>
</div>
