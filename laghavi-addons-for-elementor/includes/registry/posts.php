<?php
/**
 * Posts and listings widgets: post grid, timeline, ticker, tables, code, calendar, tag cloud, login.
 *
 * @package LaghaviAddons
 */

defined( 'ABSPATH' ) || exit;

return array(
	'widgets'    => array(
		'post-grid'      => array(
			'title'    => __( 'Post Grid', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Post_Grid',
			'file'     => 'widgets/post-grid.php',
			'keywords' => array( 'post', 'blog', 'grid', 'masonry', 'list', 'news', 'articles', 'load more', 'filter' ),
		),
		'post-timeline'  => array(
			'title'    => __( 'Post Timeline', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Post_Timeline',
			'file'     => 'widgets/post-timeline.php',
			'keywords' => array( 'post', 'blog', 'timeline', 'history', 'news', 'vertical' ),
		),
		'post-ticker'    => array(
			'title'    => __( 'Post Ticker', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Post_Ticker',
			'file'     => 'widgets/post-ticker.php',
			'keywords' => array( 'ticker', 'news', 'breaking', 'marquee', 'scroll', 'headline', 'latest' ),
		),
		'data-table'     => array(
			'title'    => __( 'Data Table', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Data_Table',
			'file'     => 'widgets/data-table.php',
			'keywords' => array( 'table', 'data', 'pricing', 'comparison', 'rows', 'columns' ),
		),
		'advanced-table' => array(
			'title'    => __( 'CSV Table', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Advanced_Table',
			'file'     => 'widgets/advanced-table.php',
			'keywords' => array( 'table', 'csv', 'sort', 'search', 'pagination', 'spreadsheet', 'advanced' ),
		),
		'code-snippet'   => array(
			'title'    => __( 'Code Snippet', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Code_Snippet',
			'file'     => 'widgets/code-snippet.php',
			'keywords' => array( 'code', 'snippet', 'syntax', 'highlight', 'pre', 'copy', 'developer' ),
		),
		'event-calendar' => array(
			'title'    => __( 'Event Calendar', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Event_Calendar',
			'file'     => 'widgets/event-calendar.php',
			'keywords' => array( 'calendar', 'event', 'schedule', 'month', 'agenda', 'date' ),
		),
		'tag-cloud'      => array(
			'title'    => __( 'Tag Cloud', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Tag_Cloud',
			'file'     => 'widgets/tag-cloud.php',
			'keywords' => array( 'tag', 'cloud', 'taxonomy', 'category', 'terms', 'pills' ),
		),
		'login-register' => array(
			'title'    => __( 'Login / Register Form', 'laghavi-addons-for-elementor' ),
			'group'    => 'posts',
			'class'    => 'LGAE_Widget_Login_Register',
			'file'     => 'widgets/login-register.php',
			'keywords' => array( 'login', 'register', 'sign in', 'sign up', 'account', 'user', 'form' ),
		),
	),
	'extensions' => array(
		'posts-requests' => array(
			'title'       => __( 'Load more, filters and front-end login', 'laghavi-addons-for-elementor' ),
			'description' => __( 'Lets Post Grid and Post Timeline load more posts and filter by category without a page reload, and handles the Login / Register Form. Keep it on if you use those widgets.', 'laghavi-addons-for-elementor' ),
			'class'       => 'LGAE_Posts_Requests',
			'always'      => true,
			'file'        => 'includes/extensions/posts-requests.php',
		),
	),
);
