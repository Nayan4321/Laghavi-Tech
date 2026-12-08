<?php
/**
 * Pro archive layout – Carousel: a row of cards that slides sideways (CSS scroll snap, arrow buttons,
 * swipe and keyboard). Cards of later pages are appended to the same row.
 *
 * Variables: $q (WP_Query), $design (array), $args (array), $layout (string).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_i = LKBP_Layouts::start( $q, $args );
list( $lkbp_attr, $lkbp_style ) = LKBP_Layouts::open( $design, 'lkbp-l lkbp-car' );
echo $lkbp_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS.
?>
<div<?php echo $lkbp_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in open(). ?> data-lkbp-carousel>
	<div class="lkbp-car__bar">
		<p class="lkbp-car__status" aria-live="polite"></p>
		<div class="lkbp-car__nav">
			<button type="button" class="lkbp-car__btn lkbp-car__btn--prev" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous articles', 'lekhana-blogger-pro' ); ?>" disabled><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 18l-6-6 6-6"/></svg></button>
			<button type="button" class="lkbp-car__btn lkbp-car__btn--next" data-dir="1" aria-label="<?php esc_attr_e( 'Next articles', 'lekhana-blogger-pro' ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 18l6-6-6-6"/></svg></button>
		</div>
	</div>
	<div class="lekhana-posts__items lkbp-car__track" data-lekhana-items role="region" aria-roledescription="<?php esc_attr_e( 'carousel', 'lekhana-blogger-pro' ); ?>" aria-label="<?php esc_attr_e( 'Articles', 'lekhana-blogger-pro' ); ?>" tabindex="0">
		<?php echo LKBP_Layouts::cards( $q, LKBP_Layouts::slot( $design, array(), array( '_heading' => 'h3' ) ), $lkbp_i ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card HTML. ?>
	</div>
</div>
