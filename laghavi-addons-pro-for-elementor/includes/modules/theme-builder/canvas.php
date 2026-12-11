<?php
/**
 * Theme Builder page: full-width canvas, no theme header or footer.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<?php wp_head(); ?>
</head>
<body <?php body_class( 'lgaep-tb-canvas' ); ?>>
<?php wp_body_open(); ?>
<main id="lgaep-tb-main" class="lgaep-tb-main">
<?php LGAEP_Theme_Builder::print_content(); ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
