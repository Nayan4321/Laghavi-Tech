<?php
/**
 * Full page around a builder template. Uses the free plugin's page wrapper (Lekhana_Render::page) when it is
 * there, otherwise prints the theme's header and footer itself (classic themes) or the header/footer
 * template parts (block themes).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_cb = isset( $callback ) && is_callable( $callback ) ? $callback : static function () {
	$lkbp_tid    = LKBP_Builder::$fallback_id;
	$lkbp_design = LKBP_Builder::$fallback_design;
	if ( 'archive' === LKBP_Builder::kind( $lkbp_tid ) ) {
		echo LKBP_Builder::render_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
			$lkbp_tid,
			array(
				'query'  => $GLOBALS['wp_query'],
				'design' => $lkbp_design,
			)
		);
		return;
	}
	if ( have_posts() ) {
		while ( have_posts() ) {
			the_post();
			echo LKBP_Builder::render_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
				$lkbp_tid,
				array(
					'post'   => get_post(),
					'design' => $lkbp_design,
				)
			);
		}
	}
};

if ( ! isset( $callback ) && class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'page' ) ) {
	Lekhana_Render::page( $lkbp_cb );
	return;
}

if ( wp_is_block_theme() ) {
	$lkbp_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
	$lkbp_footer = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
	ob_start();
	call_user_func( $lkbp_cb );
	$lkbp_body = (string) ob_get_clean();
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
	<?php echo $lkbp_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block markup from the theme. ?>
<main class="lkbb-main">
	<?php echo $lkbp_body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer. ?>
</main>
	<?php echo $lkbp_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block markup from the theme. ?>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
} else {
	ob_start();
	call_user_func( $lkbp_cb );
	$lkbp_body = (string) ob_get_clean();
	get_header();
	echo '<main class="lkbb-main">' . $lkbp_body . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the renderer.
	get_footer();
}
