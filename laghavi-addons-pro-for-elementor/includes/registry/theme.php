<?php
/**
 * Theme builder: the module and the widgets used in theme templates.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets'    => array(
		'post-title'          => array(
			'title'    => __( 'Post Title', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Post_Title',
			'file'     => 'widgets/post-title.php',
			'keywords' => array( 'title', 'post title', 'heading', 'single', 'theme' ),
		),
		'post-content'        => array(
			'title'    => __( 'Post Content', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Post_Content',
			'file'     => 'widgets/post-content.php',
			'keywords' => array( 'content', 'post content', 'body', 'article', 'single', 'theme' ),
		),
		'post-excerpt'        => array(
			'title'    => __( 'Post Excerpt', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Post_Excerpt',
			'file'     => 'widgets/post-excerpt.php',
			'keywords' => array( 'excerpt', 'summary', 'intro', 'single', 'theme' ),
		),
		'featured-image'      => array(
			'title'    => __( 'Featured Image', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Featured_Image',
			'file'     => 'widgets/featured-image.php',
			'keywords' => array( 'featured image', 'thumbnail', 'image', 'single', 'theme' ),
		),
		'author-box'          => array(
			'title'    => __( 'Author Box', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Author_Box',
			'file'     => 'widgets/author-box.php',
			'keywords' => array( 'author', 'bio', 'avatar', 'writer', 'single', 'theme' ),
		),
		'post-navigation'     => array(
			'title'    => __( 'Post Navigation', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Post_Navigation',
			'file'     => 'widgets/post-navigation.php',
			'keywords' => array( 'navigation', 'previous', 'next', 'prev', 'pagination', 'single', 'theme' ),
		),
		'post-comments'       => array(
			'title'    => __( 'Post Comments', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Post_Comments',
			'file'     => 'widgets/post-comments.php',
			'keywords' => array( 'comments', 'discussion', 'reply', 'form', 'single', 'theme' ),
		),
		'archive-title'       => array(
			'title'    => __( 'Archive Title', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Archive_Title',
			'file'     => 'widgets/archive-title.php',
			'keywords' => array( 'archive', 'title', 'category', 'tag', 'author', 'search', 'theme' ),
		),
		'archive-description' => array(
			'title'    => __( 'Archive Description', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Archive_Description',
			'file'     => 'widgets/archive-description.php',
			'keywords' => array( 'archive', 'description', 'category', 'term', 'author bio', 'theme' ),
		),
		'archive-posts'       => array(
			'title'    => __( 'Archive Posts', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Archive_Posts',
			'file'     => 'widgets/archive-posts.php',
			'keywords' => array( 'archive', 'posts', 'loop', 'blog', 'grid', 'list', 'pagination', 'search results', 'theme' ),
		),
		'sitemap'             => array(
			'title'    => __( 'Sitemap', 'laghavi-addons-pro-for-elementor' ),
			'group'    => 'theme',
			'class'    => 'LGAEP_Widget_Sitemap',
			'file'     => 'widgets/sitemap.php',
			'keywords' => array( 'sitemap', 'site map', 'pages', 'posts', 'categories', 'links', 'theme' ),
		),
	),
	'extensions' => array(
		'theme-builder' => array(
			'title'       => __( 'Theme Builder', 'laghavi-addons-pro-for-elementor' ),
			'description' => __( 'Design single post, page, archive, search, 404 and WooCommerce product templates with Elementor and choose where each one is used.', 'laghavi-addons-pro-for-elementor' ),
			'class'       => 'LGAEP_Theme_Builder',
			'file'        => 'includes/modules/theme-builder.php',
		),
	),
);
