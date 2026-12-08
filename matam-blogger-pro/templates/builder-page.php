<?php
/**
 * Full page around a builder template. Uses the free plugin's page wrapper (Matam_Render::page) when it is
 * there, otherwise prints the theme's header and footer itself (classic themes) or the header/footer
 * template parts (block themes).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_cb = isset( $callback ) && is_callable( $callback ) ? $callback : static function () {
	$mtbp_tid    = MTBP_Builder::$fallback_id;
	$mtbp_design = MTBP_Builder::$fallback_design;
	if ( 'archive' === MTBP_Builder::kind( $mtbp_tid ) ) {
		echo MTBP_Builder::render_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
			$mtbp_tid,
			array(
				'query'  => $GLOBALS['wp_query'],
				'design' => $mtbp_design,
			)
		);
		return;
	}
	if ( have_posts() ) {
		while ( have_posts() ) {
			the_post();
			echo MTBP_Builder::render_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
				$mtbp_tid,
				array(
					'post'   => get_post(),
					'design' => $mtbp_design,
				)
			);
		}
	}
};

if ( ! isset( $callback ) && class_exists( 'Matam_Render' ) && method_exists( 'Matam_Render', 'page' ) ) {
	Matam_Render::page( $mtbp_cb );
	return;
}

if ( wp_is_block_theme() ) {
	$mtbp_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
	$mtbp_footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
	ob_start();
	call_user_func( $mtbp_cb );
	$mtbp_body = (string) ob_get_clean();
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
	<?php echo $mtbp_body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer. ?>
</main>
	<?php echo $mtbp_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block markup from the theme. ?>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
} else {
	ob_start();
	call_user_func( $mtbp_cb );
	$mtbp_body = (string) ob_get_clean();
	get_header();
	echo '<main class="mtbp-main">' . $mtbp_body . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
	get_footer();
}
