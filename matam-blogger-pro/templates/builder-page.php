<?php
/**
 * Full page around a builder template, used only while the free plugin's page renderer is missing:
 * the theme's header and footer (classic themes) or header/footer template parts (block themes).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_cb = isset( $callback ) && is_callable( $callback ) ? $callback : static function () {
	$mtbp_tid = MTBP_Builder::$fallback_id;
	if ( 'archive' === MTBP_Builder::kind( $mtbp_tid ) ) {
		echo MTBP_Builder::render_template( $mtbp_tid, array( 'query' => $GLOBALS['wp_query'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
	} else {
		while ( have_posts() ) {
			the_post();
			echo MTBP_Builder::render_template( $mtbp_tid, array( 'post' => get_post() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
		}
	}
};

if ( wp_is_block_theme() ) {
	$mtbp_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
	$mtbp_footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php echo $mtbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block markup from the theme. ?>
<main class="mtbp-main">
	<?php call_user_func( $mtbp_cb ); ?>
</main>
	<?php echo $mtbp_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block markup from the theme. ?>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
} else {
	get_header();
	echo '<main class="mtbp-main">';
	call_user_func( $mtbp_cb );
	echo '</main>';
	get_footer();
}
