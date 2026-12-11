<?php
/**
 * Header template used in place of the theme's header.php when a Laghavi header is chosen.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="profile" href="https://gmpg.org/xfn/11" />
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php LGAE_Header_Footer::print_header(); ?>
<div id="page" class="site lgae-hf-page">
<?php
