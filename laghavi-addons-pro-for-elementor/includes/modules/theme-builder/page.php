<?php
/**
 * Theme Builder page: the theme's header, the template in the content area, the theme's footer.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

if ( LGAEP_Theme_Builder::block_theme() ) :
	// Block themes have no header.php or footer.php: use their header and footer template parts.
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
	<?php block_template_part( 'header' ); ?>
<main id="lgaep-tb-main" class="lgaep-tb-main">
	<?php LGAEP_Theme_Builder::print_content(); ?>
</main>
	<?php block_template_part( 'footer' ); ?>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
endif;

get_header();
LGAEP_Theme_Builder::print_content();
get_footer();
