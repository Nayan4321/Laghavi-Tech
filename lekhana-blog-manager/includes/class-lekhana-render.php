<?php
/**
 * Front-end rendering: lists of posts in a layout, single articles in a layout, article parts,
 * a full page around them that works on classic and block themes, the [lekhana_posts] shortcode,
 * the "Lekhana posts" block, "load more" / infinite scroll and layout previews.
 *
 * Public API (used by Lekhana Blogger Pro): Lekhana_Render::posts(), ::article(), ::part(), ::parts(),
 * ::page(), ::enqueue(), ::current().
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render.
 */
class Lekhana_Render {

	/**
	 * What this request prints: array( kind => archive|single, layout, design ) or null.
	 *
	 * @var array|null
	 */
	private static $state = null;

	/**
	 * Callback printed inside the page by Lekhana_Render::page().
	 *
	 * @var callable|null
	 */
	private static $main = null;

	/**
	 * Lists printed so far (for unique ids).
	 *
	 * @var int
	 */
	private static $instance = 0;

	/**
	 * Processed article content per post: array( html, headings ).
	 *
	 * @var array
	 */
	private static $content = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'widgets_init', array( __CLASS__, 'sidebar' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'per_page' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 98 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'early_assets' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'lekhana_single_layout', array( __CLASS__, 'preview_single' ), 999, 2 );
		add_filter( 'lekhana_archive_layout', array( __CLASS__, 'preview_archive' ), 999 );
		add_filter( 'lekhana_design', array( __CLASS__, 'preview_design' ), 999, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Registration.
	 * ------------------------------------------------------------------- */

	/**
	 * Assets, shortcode and blocks.
	 */
	public static function register() {
		wp_register_style( 'lekhana', LEKHANA_URL . 'assets/css/lekhana.css', array(), lekhana_asset_version( 'assets/css/lekhana.css' ) );
		wp_register_script(
			'lekhana',
			LEKHANA_URL . 'assets/js/lekhana.js',
			array(),
			lekhana_asset_version( 'assets/js/lekhana.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'lekhana',
			'lekhanaFront',
			array(
				'rest' => esc_url_raw( rest_url( 'lekhana/v1/posts' ) ),
				'i18n' => array(
					'loading' => __( 'Loading…', 'lekhana-blog-manager' ),
					/* translators: %d: number of articles */
					'loaded'  => __( '%d more articles loaded.', 'lekhana-blog-manager' ),
					'error'   => __( 'Could not load more articles. Please try again.', 'lekhana-blog-manager' ),
					'copied'  => __( 'Link copied', 'lekhana-blog-manager' ),
					'end'     => __( 'You have reached the end.', 'lekhana-blog-manager' ),
				),
			)
		);

		add_shortcode( 'lekhana_posts', array( __CLASS__, 'shortcode' ) );

		// The page body on block themes (internal, not in the inserter).
		register_block_type(
			'lekhana/page-main',
			array(
				'render_callback' => array( __CLASS__, 'render_main_block' ),
				'supports'        => array(
					'inserter' => false,
					'html'     => false,
				),
			)
		);

		// "Lekhana posts" block.
		wp_register_script(
			'lekhana-layouts-block',
			LEKHANA_URL . 'assets/js/layouts-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			lekhana_asset_version( 'assets/js/layouts-block.js' ),
			true
		);
		register_block_type(
			'lekhana/posts',
			array(
				'api_version'     => 3,
				'title'           => __( 'Lekhana posts', 'lekhana-blog-manager' ),
				'description'     => __( 'Show articles in a grid, list or masonry layout.', 'lekhana-blog-manager' ),
				'category'        => 'widgets',
				'icon'            => 'grid-view',
				'keywords'        => array( 'posts', 'blog', 'grid', 'list', 'masonry' ),
				'editor_script'   => 'lekhana-layouts-block',
				'editor_style'    => 'lekhana',
				'render_callback' => array( __CLASS__, 'render_posts_block' ),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
				'attributes'      => array(
					'layout'     => array(
						'type'    => 'string',
						'default' => 'grid',
					),
					'count'      => array(
						'type'    => 'number',
						'default' => 6,
					),
					'postType'   => array(
						'type'    => 'string',
						'default' => 'post',
					),
					'category'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'tag'        => array(
						'type'    => 'string',
						'default' => '',
					),
					'orderBy'    => array(
						'type'    => 'string',
						'default' => 'date',
					),
					'columns'    => array(
						'type'    => 'number',
						'default' => 0,
					),
					'pagination' => array(
						'type'    => 'string',
						'default' => 'none',
					),
					'excerpt'    => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'align'      => array(
						'type' => 'string',
					),
				),
			)
		);
		if ( is_admin() ) {
			$layouts = array();
			foreach ( Lekhana_Layouts::archive() as $key => $l ) {
				if ( '' !== $l['file'] ) {
					$layouts[] = array(
						'value' => $key,
						'label' => $l['label'],
					);
				}
			}
			$cats = array(
				array(
					'value' => '',
					'label' => __( 'All categories', 'lekhana-blog-manager' ),
				),
			);
			foreach ( get_categories(
				array(
					'hide_empty' => false,
					'number'     => 200,
				)
			) as $c ) {
				$cats[] = array(
					'value' => $c->slug,
					'label' => $c->name,
				);
			}
			$types = array();
			foreach ( Lekhana_Settings::post_types() as $t ) {
				$obj     = get_post_type_object( $t );
				$types[] = array(
					'value' => $t,
					'label' => $obj ? $obj->labels->name : $t,
				);
			}
			wp_localize_script(
				'lekhana-layouts-block',
				'lekhanaBlock',
				array(
					'layouts' => $layouts,
					'cats'    => $cats,
					'types'   => $types,
				)
			);
		}
	}

	/**
	 * Widget area beside articles that use a sidebar.
	 */
	public static function sidebar() {
		register_sidebar(
			array(
				'id'            => 'lekhana-sidebar',
				'name'          => __( 'Lekhana article sidebar', 'lekhana-blog-manager' ),
				'description'   => __( 'Shown beside articles when their layout has a sidebar. When empty, recent articles and categories show instead.', 'lekhana-blog-manager' ),
				'before_widget' => '<section id="%1$s" class="lekhana-widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="lekhana-widget__title">',
				'after_title'   => '</h2>',
			)
		);
	}

	/**
	 * Front styles and script, queued for this page. Add-ons with their own layout styles hook
	 * "lekhana_enqueue".
	 *
	 * @param string $layout Layout key.
	 * @param array  $design Design.
	 */
	public static function enqueue( $layout = '', $design = array() ) {
		if ( ! wp_style_is( 'lekhana', 'registered' ) ) {
			self::register();
		}
		wp_enqueue_style( 'lekhana' );
		$design = wp_parse_args( (array) $design, Lekhana_Design::defaults() );
		$js     = 'masonry' === $layout || in_array( $design['pagination'], array( 'load_more', 'infinite' ), true ) || ( null !== self::$state && 'single' === self::$state['kind'] );
		/**
		 * Whether the small front script is needed for this layout and design.
		 *
		 * @param bool   $js     Needed.
		 * @param string $layout Layout.
		 * @param array  $design Design.
		 */
		if ( apply_filters( 'lekhana_needs_js', $js, $layout, $design ) ) {
			wp_enqueue_script( 'lekhana' );
		}
		/**
		 * A Lekhana layout is on this page: add-ons queue their assets here.
		 *
		 * @param string $layout Layout key.
		 * @param array  $design Design.
		 */
		do_action( 'lekhana_enqueue', $layout, $design );
	}

	/**
	 * Queue assets early when the page's content holds the shortcode or block (so classic themes
	 * print the styles in the head).
	 */
	public static function early_assets() {
		if ( null !== self::$state ) {
			self::enqueue( self::$state['layout'], self::$state['design'] );
			if ( '' !== (string) self::$state['design']['page_bg'] ) {
				wp_add_inline_style( 'lekhana', 'body.lekhana-layout{background:' . self::$state['design']['page_bg'] . '}' );
			}
			return;
		}
		global $wp_query;
		if ( ! $wp_query || empty( $wp_query->posts ) ) {
			return;
		}
		foreach ( array_slice( (array) $wp_query->posts, 0, 20 ) as $p ) {
			if ( $p instanceof WP_Post && ( has_shortcode( $p->post_content, 'lekhana_posts' ) || has_block( 'lekhana/posts', $p ) ) ) {
				self::enqueue( 'grid', Lekhana_Design::saved( 'archive' ) );
				return;
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Which layout this request uses.
	 * ------------------------------------------------------------------- */

	/**
	 * What this request prints with Lekhana (null when the theme prints it).
	 *
	 * @return array|null kind, layout, design.
	 */
	public static function current() {
		return self::$state;
	}

	/**
	 * Is this a list page Lekhana can style?
	 *
	 * @return bool
	 */
	private static function is_list_page() {
		if ( is_feed() || is_embed() || is_404() || is_admin() ) {
			return false;
		}
		if ( ! ( is_home() || is_archive() || is_search() ) ) {
			return false;
		}
		$ctx = Lekhana_Layouts::context();
		if ( '' === $ctx['type'] ) {
			return false;
		}
		if ( 'taxonomy' === $ctx['type'] && $ctx['object'] instanceof WP_Term ) {
			$tax = get_taxonomy( $ctx['object']->taxonomy );
			return $tax && array_intersect( (array) $tax->object_type, Lekhana_Settings::post_types() );
		}
		return true;
	}

	/**
	 * Posts per page from the archive design.
	 *
	 * @param WP_Query $q Query.
	 */
	public static function per_page( $q ) {
		if ( is_admin() || ! $q->is_main_query() || $q->is_feed() || ! ( $q->is_home() || $q->is_archive() || $q->is_search() ) ) {
			return;
		}
		if ( ! self::is_list_page() ) {
			return;
		}
		$layout = Lekhana_Layouts::for_archive();
		if ( 'theme' === $layout ) {
			return;
		}
		$design = Lekhana_Design::resolve( 'archive', $layout, Lekhana_Layouts::context() );
		if ( (int) $design['per_page'] > 0 ) {
			$q->set( 'posts_per_page', min( 100, (int) $design['per_page'] ) );
		}
	}

	/**
	 * Use Lekhana's page for archives and articles with a Lekhana layout.
	 *
	 * @param string $template Theme template.
	 * @return string
	 */
	public static function template( $template ) {
		if ( is_feed() || is_embed() || is_admin() ) {
			return $template;
		}
		if ( is_singular( Lekhana_Settings::post_types() ) ) {
			$post   = get_queried_object();
			$layout = $post instanceof WP_Post ? Lekhana_Layouts::for_post( $post ) : 'theme';
			if ( 'theme' === $layout ) {
				return $template;
			}
			self::$state = array(
				'kind'   => 'single',
				'layout' => $layout,
				'design' => Lekhana_Design::resolve( 'single', $layout, array( 'post' => $post ) ),
			);
		} elseif ( self::is_list_page() ) {
			$layout = Lekhana_Layouts::for_archive();
			if ( 'theme' === $layout ) {
				return $template;
			}
			self::$state = array(
				'kind'   => 'archive',
				'layout' => $layout,
				'design' => Lekhana_Design::resolve( 'archive', $layout, Lekhana_Layouts::context() ),
			);
		} else {
			return $template;
		}
		/**
		 * Template file that prints a Lekhana page (it calls Lekhana_Render::page()).
		 *
		 * @param string $file  File.
		 * @param array  $state kind, layout, design.
		 */
		return (string) apply_filters( 'lekhana_page_template', LEKHANA_DIR . 'templates/parts/page.php', self::$state );
	}

	/**
	 * Body classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( null !== self::$state ) {
			$classes[] = 'lekhana-layout';
			$classes[] = sanitize_html_class( 'lekhana-layout-' . self::$state['kind'] . '-' . self::$state['layout'] );
		}
		return $classes;
	}

	/**
	 * Prints this request's content (archive list or article). Used by templates/parts/page.php.
	 */
	public static function main() {
		if ( null === self::$state ) {
			return;
		}
		$layout = self::$state['layout'];
		$design = self::$state['design'];
		if ( 'single' === self::$state['kind'] ) {
			if ( have_posts() ) {
				while ( have_posts() ) {
					the_post();
					echo self::article( get_post(), $layout, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
				}
			} else {
				echo self::article( get_queried_object(), $layout, $design ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
			}
			return;
		}
		global $wp_query;
		$ctx = Lekhana_Layouts::context();
		echo '<div class="lekhana-archive ' . esc_attr( Lekhana_Design::classes( $design ) ) . '" style="' . esc_attr( Lekhana_Design::css_vars( $design ) ) . '">';
		self::template_part( 'archive-header', array( 'ctx' => $ctx, 'design' => $design, 'query' => $wp_query ) );
		echo self::posts( $wp_query, $layout, $design, array( 'main' => true, 'context' => $ctx ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		echo '</div>';
	}

	/**
	 * Include templates/parts/<name>.php with variables in scope.
	 *
	 * @param string $name Part file name.
	 * @param array  $vars Variables.
	 */
	public static function template_part( $name, $vars = array() ) {
		$file = LEKHANA_DIR . 'templates/parts/' . sanitize_file_name( $name ) . '.php';
		/**
		 * File of a Lekhana template part (let a theme override one).
		 *
		 * @param string $file File.
		 * @param string $name Part name.
		 */
		$file = (string) apply_filters( 'lekhana_template_part', $file, $name );
		if ( is_readable( $file ) ) {
			extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Template variables.
			include $file;
		}
	}

	/* ---------------------------------------------------------------------
	 * Full page (classic and block themes).
	 * ------------------------------------------------------------------- */

	/**
	 * Print a full page around a callback's output: the theme's header and footer on classic
	 * themes, and the theme's header and footer template parts on block themes.
	 *
	 * @param callable $callback Prints (or returns) the page body.
	 */
	public static function page( $callback ) {
		self::$main = $callback;
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			global $_wp_current_template_content, $_wp_current_template_id;
			$parts                         = self::theme_parts();
			$_wp_current_template_id       = 'lekhana//page';
			$_wp_current_template_content  = $parts['header'];
			$_wp_current_template_content .= '<!-- wp:group {"tagName":"main","className":"lekhana-main","layout":{"type":"default"}} --><main class="wp-block-group lekhana-main"><!-- wp:lekhana/page-main /--></main><!-- /wp:group -->';
			$_wp_current_template_content .= $parts['footer'];
			include ABSPATH . WPINC . '/template-canvas.php';
			return;
		}
		// Classic theme: build the body first so its styles are queued for the head.
		$html = self::capture( $callback );
		get_header();
		echo '<div class="lekhana-main">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		get_footer();
	}

	/**
	 * Render callback of the internal "lekhana/page-main" block.
	 *
	 * @return string
	 */
	public static function render_main_block() {
		return null === self::$main ? '' : self::capture( self::$main );
	}

	/**
	 * Output of a callback that prints and/or returns HTML.
	 *
	 * @param callable $callback Callback.
	 * @return string
	 */
	private static function capture( $callback ) {
		ob_start();
		$ret = is_callable( $callback ) ? call_user_func( $callback ) : '';
		$out = (string) ob_get_clean();
		return is_string( $ret ) ? $out . $ret : $out;
	}

	/**
	 * The block theme's header and footer template parts (as block markup), taken from its own templates.
	 *
	 * @return array header, footer.
	 */
	private static function theme_parts() {
		$out   = array(
			'header' => '',
			'footer' => '',
		);
		$slugs = is_singular() ? array( 'single', 'singular', 'index' ) : array( 'archive', 'home', 'index' );
		foreach ( $slugs as $slug ) {
			$tpl = function_exists( 'get_block_template' ) ? get_block_template( get_stylesheet() . '//' . $slug ) : null;
			if ( ! $tpl || empty( $tpl->content ) ) {
				continue;
			}
			foreach ( parse_blocks( $tpl->content ) as $block ) {
				if ( 'core/template-part' !== $block['blockName'] ) {
					continue;
				}
				$area = isset( $block['attrs']['area'] ) ? (string) $block['attrs']['area'] : '';
				$name = isset( $block['attrs']['slug'] ) ? (string) $block['attrs']['slug'] : '';
				if ( '' === $out['header'] && ( 'header' === $area || false !== strpos( $name, 'header' ) ) ) {
					$out['header'] = serialize_block( $block );
				} elseif ( 'footer' === $area || false !== strpos( $name, 'footer' ) ) {
					$out['footer'] = serialize_block( $block );
				}
			}
			if ( '' !== $out['header'] || '' !== $out['footer'] ) {
				break;
			}
		}
		if ( '' === $out['header'] ) {
			$out['header'] = '<!-- wp:template-part {"slug":"header","area":"header","tagName":"header"} /-->';
		}
		if ( '' === $out['footer'] ) {
			$out['footer'] = '<!-- wp:template-part {"slug":"footer","area":"footer","tagName":"footer"} /-->';
		}
		/**
		 * Header and footer block markup around Lekhana pages on block themes.
		 *
		 * @param array $out header, footer.
		 */
		return (array) apply_filters( 'lekhana_block_theme_parts', $out );
	}

	/* ---------------------------------------------------------------------
	 * Lists of posts.
	 * ------------------------------------------------------------------- */

	/**
	 * A list of posts in a layout, with pagination.
	 *
	 * @param WP_Query $q      Query.
	 * @param string   $layout Archive layout key.
	 * @param array    $design Design.
	 * @param array    $args   main (bool, the page's main query), heading (h2|h3|h4), page_var (query
	 *                         arg for custom queries), query (WP_Query args to repeat for "load more"),
	 *                         context, class, empty (text when nothing is found).
	 * @return string
	 */
	public static function posts( $q, $layout, $design, $args = array() ) {
		if ( ! $q instanceof WP_Query ) {
			return '';
		}
		$layouts = Lekhana_Layouts::archive();
		if ( ! isset( $layouts[ $layout ] ) || '' === (string) $layouts[ $layout ]['file'] ) {
			$layout = 'grid';
		}
		$design = wp_parse_args( (array) $design, Lekhana_Design::defaults() );
		$args   = wp_parse_args(
			$args,
			array(
				'main'     => false,
				'heading'  => 'h2',
				'page_var' => '',
				'query'    => null,
				'context'  => array(),
				'class'    => '',
				'empty'    => __( 'No articles found.', 'lekhana-blog-manager' ),
				'offset'   => 0,
			)
		);
		self::enqueue( $layout, $design );
		++self::$instance;
		$id                = 'lekhana-p-' . self::$instance;
		$design['_heading'] = in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h2';

		$classes = 'lekhana-posts lekhana-l-' . sanitize_html_class( $layout ) . ' ' . Lekhana_Design::classes( $design );
		if ( '' !== $args['class'] ) {
			$classes .= ' ' . implode( ' ', array_map( 'sanitize_html_class', explode( ' ', (string) $args['class'] ) ) );
		}
		$out = '<div id="' . esc_attr( $id ) . '" class="' . esc_attr( $classes ) . '" style="' . esc_attr( Lekhana_Design::css_vars( $design ) ) . '" data-lekhana-layout="' . esc_attr( $layout ) . '">';
		$out .= self::breakpoints_css( $id, $design );
		if ( ! $q->have_posts() ) {
			$out .= '<p class="lekhana-empty-list">' . esc_html( $args['empty'] ) . '</p></div>';
			return $out;
		}
		$args['id'] = $id;
		$out       .= self::items( $q, $layout, $design, $args );
		$out       .= self::pagination( $q, $layout, $design, $args );
		$out .= '</div>';
		return $out;
	}

	/**
	 * The items of a list (the layout template's output).
	 *
	 * @param WP_Query $q      Query.
	 * @param string   $layout Layout.
	 * @param array    $design Design.
	 * @param array    $args   Arguments.
	 * @return string
	 */
	public static function items( $q, $layout, $design, $args = array() ) {
		$layouts = Lekhana_Layouts::archive();
		$file    = isset( $layouts[ $layout ]['file'] ) ? (string) $layouts[ $layout ]['file'] : '';
		if ( '' === $file || ! is_readable( $file ) ) {
			$file = LEKHANA_DIR . 'templates/archive/grid.php';
		}
		$q->rewind_posts();
		ob_start();
		include $file;
		$html = (string) ob_get_clean();
		wp_reset_postdata();
		return $html;
	}

	/**
	 * Column rules for breakpoints that differ from the defaults (1024 / 767).
	 *
	 * @param string $id     Wrapper id.
	 * @param array  $design Design.
	 * @return string
	 */
	private static function breakpoints_css( $id, $design ) {
		$t = (int) $design['breakpoint_tablet'];
		$m = (int) $design['breakpoint_mobile'];
		if ( ( 1024 === $t && 767 === $m ) || $t < 320 || $m < 240 ) {
			return '';
		}
		$sel = '#' . $id;
		$css = '@media (max-width:1024px){' . $sel . '{--lekhana-c:var(--lekhana-cols)}}'
			. '@media (max-width:767px){' . $sel . '{--lekhana-c:var(--lekhana-cols)}' . $sel . ' .lekhana-card-item{--lekhana-stack:0}}'
			. '@media (max-width:' . $t . 'px){' . $sel . '{--lekhana-c:var(--lekhana-cols-t)}}'
			. '@media (max-width:' . $m . 'px){' . $sel . '{--lekhana-c:var(--lekhana-cols-m)}' . $sel . ' .lekhana-card-item{--lekhana-stack:1}}';
		return '<style>' . $css . '</style>';
	}

	/**
	 * Pagination of a list.
	 *
	 * @param WP_Query $q      Query.
	 * @param string   $layout Layout.
	 * @param array    $design Design.
	 * @param array    $args   Arguments.
	 * @return string
	 */
	private static function pagination( $q, $layout, $design, $args ) {
		$type  = (string) $design['pagination'];
		$max   = (int) $q->max_num_pages;
		$main  = ! empty( $args['main'] );
		$var   = (string) $args['page_var'];
		$paged = $main ? max( 1, (int) get_query_var( 'paged' ) ) : max( 1, (int) $q->get( 'paged' ) );
		if ( 'none' === $type || $max < 2 || ( ! $main && '' === $var && in_array( $type, array( 'numbers', 'prev_next' ), true ) ) ) {
			return '';
		}
		$link = static function ( $n ) use ( $main, $var ) {
			return $main ? get_pagenum_link( $n ) : add_query_arg( $var, $n );
		};
		$label = esc_attr__( 'More articles', 'lekhana-blog-manager' );
		if ( 'numbers' === $type ) {
			$pl = array(
				'current'   => $paged,
				'total'     => $max,
				'mid_size'  => 1,
				'prev_text' => '<span aria-hidden="true">&larr;</span><span class="lekhana-sr">' . esc_html__( 'Previous page', 'lekhana-blog-manager' ) . '</span>',
				'next_text' => '<span class="lekhana-sr">' . esc_html__( 'Next page', 'lekhana-blog-manager' ) . '</span><span aria-hidden="true">&rarr;</span>',
				'type'      => 'plain',
			);
			if ( ! $main ) {
				$pl['base']   = add_query_arg( $var, '%#%' );
				$pl['format'] = '';
			}
			$links = paginate_links( $pl );
			return $links ? '<nav class="lekhana-pages" aria-label="' . $label . '">' . $links . '</nav>' : '';
		}
		if ( 'prev_next' === $type ) {
			$out = '<nav class="lekhana-pages lekhana-pages--pn" aria-label="' . $label . '">';
			$out .= $paged > 1 ? '<a class="lekhana-pn lekhana-pn--prev" href="' . esc_url( $link( $paged - 1 ) ) . '"><span aria-hidden="true">&larr;</span> ' . esc_html__( 'Newer articles', 'lekhana-blog-manager' ) . '</a>' : '<span></span>';
			$out .= $paged < $max ? '<a class="lekhana-pn lekhana-pn--next" href="' . esc_url( $link( $paged + 1 ) ) . '">' . esc_html__( 'Older articles', 'lekhana-blog-manager' ) . ' <span aria-hidden="true">&rarr;</span></a>' : '';
			return $out . '</nav>';
		}
		// Load more / infinite scroll. The button is also a plain link to the next page without JavaScript.
		if ( $paged >= $max ) {
			return '';
		}
		$state = self::state( $q, $layout, $design, $args );
		$href  = $main ? get_pagenum_link( $paged + 1 ) : ( '' !== $var ? add_query_arg( $var, $paged + 1 ) : '#' );
		return sprintf(
			'<div class="lekhana-more-wrap" data-lekhana-more="%1$s" data-sig="%2$s" data-page="%3$d" data-max="%4$d" data-mode="%5$s"><a class="lekhana-load" href="%6$s">%7$s</a><span class="lekhana-sr" role="status" aria-live="polite"></span></div>',
			esc_attr( $state ),
			esc_attr( wp_hash( $state, 'nonce' ) ),
			(int) $paged,
			(int) $max,
			esc_attr( $type ),
			esc_url( $href ),
			esc_html__( 'Load more articles', 'lekhana-blog-manager' )
		);
	}

	/**
	 * Everything needed to print the next pages of a list, as a signed string.
	 *
	 * @param WP_Query $q      Query.
	 * @param string   $layout Layout.
	 * @param array    $design Design.
	 * @param array    $args   Arguments.
	 * @return string
	 */
	private static function state( $q, $layout, $design, $args ) {
		$query = is_array( $args['query'] ) ? $args['query'] : (array) $q->query;
		/**
		 * Query args saved for "load more" / infinite scroll.
		 *
		 * @param array    $query Query args.
		 * @param WP_Query $q     Source query.
		 */
		$query = (array) apply_filters( 'lekhana_state_query', $query, $q );
		unset( $query['paged'], $query['page'] );
		if ( ! isset( $query['posts_per_page'] ) ) {
			$query['posts_per_page'] = (int) $q->get( 'posts_per_page' );
		}
		if ( ! isset( $query['post_type'] ) && $q->get( 'post_type' ) ) {
			$query['post_type'] = $q->get( 'post_type' );
		}
		// Only what differs from the defaults travels.
		$diff = array();
		foreach ( Lekhana_Design::defaults() as $k => $v ) {
			if ( array_key_exists( $k, $design ) && $design[ $k ] !== $v ) {
				$diff[ $k ] = $design[ $k ];
			}
		}
		$data = array(
			'q' => $query,
			'l' => $layout,
			'd' => $diff,
			'h' => $design['_heading'],
		);
		return base64_encode( (string) wp_json_encode( $data ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Transport encoding for a signed state, not obfuscation.
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		register_rest_route(
			'lekhana/v1',
			'/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_posts' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'state' => array(
						'type'     => 'string',
						'required' => true,
					),
					'sig'   => array(
						'type'     => 'string',
						'required' => true,
					),
					'page'  => array(
						'type'    => 'integer',
						'default' => 2,
						'minimum' => 1,
					),
				),
			)
		);
	}

	/**
	 * More cards for "load more" and infinite scroll (public, read-only).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_posts( $request ) {
		$state = (string) $request['state'];
		if ( ! hash_equals( wp_hash( $state, 'nonce' ), (string) $request['sig'] ) ) {
			return new WP_Error( 'lekhana_bad_state', __( 'This list has changed. Please reload the page.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
		}
		$data = json_decode( (string) base64_decode( $state ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Signed state made by state().
		if ( ! is_array( $data ) || ! isset( $data['q'], $data['l'] ) ) {
			return new WP_Error( 'lekhana_bad_state', __( 'This list has changed. Please reload the page.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
		}
		$page                     = max( 1, (int) $request['page'] );
		$query                    = (array) $data['q'];
		$per                      = max( 1, min( 100, isset( $query['posts_per_page'] ) ? (int) $query['posts_per_page'] : (int) get_option( 'posts_per_page' ) ) );
		$query['posts_per_page']  = $per;
		$query['post_status']     = 'publish';
		$query['paged']           = $page;
		$query['ignore_sticky_posts'] = true;
		$offset                   = isset( $query['offset'] ) ? max( 0, (int) $query['offset'] ) : 0;
		if ( $offset ) {
			$query['offset'] = $offset + ( $page - 1 ) * $per;
		}
		$q      = new WP_Query( $query );
		$design = Lekhana_Design::sanitize( wp_parse_args( (array) $data['d'], Lekhana_Design::defaults() ) );
		$design['_heading'] = isset( $data['h'] ) && in_array( $data['h'], array( 'h2', 'h3', 'h4' ), true ) ? $data['h'] : 'h2';
		$max    = $offset ? (int) ceil( max( 0, $q->found_posts - $offset ) / $per ) : (int) $q->max_num_pages;
		$layout = Lekhana_Layouts::exists( (string) $data['l'], 'archive' ) ? (string) $data['l'] : 'grid';
		$html   = $q->have_posts() ? self::items( $q, $layout, $design, array( 'offset' => ( $page - 1 ) * $per ) ) : '';
		return rest_ensure_response(
			array(
				'html'  => $html,
				'page'  => $page,
				'max'   => $max,
				'more'  => $page < $max,
				'count' => (int) $q->post_count,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Shortcode and block.
	 * ------------------------------------------------------------------- */

	/**
	 * [lekhana_posts layout="grid" count="6" category="news" tag="" post_type="post" author="" ids="" exclude=""
	 * orderby="date" order="DESC" offset="0" pagination="none" heading="h3"] – plus any design setting as an
	 * attribute (for example columns="2" image_ratio="4/3" elements="image,title,meta").
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts     = is_array( $atts ) ? $atts : array();
		$defaults = array(
			'layout'     => 'grid',
			'count'      => 6,
			'category'   => '',
			'tag'        => '',
			'post_type'  => 'post',
			'author'     => '',
			'ids'        => '',
			'exclude'    => '',
			'orderby'    => 'date',
			'order'      => 'DESC',
			'offset'     => 0,
			'pagination' => 'none',
			'heading'    => 'h3',
		);
		$a        = wp_parse_args( $atts, $defaults );
		$layout   = Lekhana_Layouts::exists( (string) $a['layout'], 'archive' ) && 'theme' !== $a['layout'] ? (string) $a['layout'] : 'grid';

		// Design: the site's list design plus attributes named like design settings.
		$design = Lekhana_Design::resolve( 'archive', $layout, array( 'type' => 'shortcode', 'object' => null ) );
		$schema = Lekhana_Design::schema();
		foreach ( $atts as $key => $value ) {
			if ( isset( $schema[ $key ] ) && 'pagination' !== $key ) {
				$design[ $key ] = 'list' === $schema[ $key ][1] ? array_map( 'trim', explode( ',', (string) $value ) ) : $value;
			}
		}
		$design['pagination'] = (string) $a['pagination'];
		$design               = Lekhana_Design::sanitize( $design );

		self::$instance_var = isset( self::$instance_var ) ? self::$instance_var + 1 : 1;
		$var                = 1 === self::$instance_var ? 'mpg' : 'mpg' . self::$instance_var;
		$query              = self::shortcode_query( $a );
		$paged              = isset( $_GET[ $var ] ) ? max( 1, absint( $_GET[ $var ] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public page number.
		$run                = $query;
		$run['paged']       = $paged;
		if ( ! empty( $run['offset'] ) ) {
			$run['offset'] = (int) $run['offset'] + ( $paged - 1 ) * (int) $run['posts_per_page'];
		}
		$q = new WP_Query( $run );
		return self::posts(
			$q,
			$layout,
			$design,
			array(
				'heading'  => (string) $a['heading'],
				'page_var' => $var,
				'query'    => $query,
				'class'    => 'lekhana-posts--embed',
			)
		);
	}

	/**
	 * Counter for page query args of shortcodes on one page.
	 *
	 * @var int
	 */
	private static $instance_var = 0;

	/**
	 * WP_Query arguments of a shortcode/block.
	 *
	 * @param array $a Attributes.
	 * @return array
	 */
	private static function shortcode_query( $a ) {
		$types = array_filter( array_map( 'sanitize_key', explode( ',', (string) $a['post_type'] ) ), 'post_type_exists' );
		$types = array_values(
			array_filter(
				$types,
				static function ( $t ) {
					$o = get_post_type_object( $t );
					return $o && $o->public;
				}
			)
		);
		$order_by = in_array( $a['orderby'], array( 'date', 'modified', 'title', 'comment_count', 'rand', 'menu_order' ), true ) ? $a['orderby'] : 'date';
		$q        = array(
			'post_type'           => $types ? $types : array( 'post' ),
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 50, (int) $a['count'] ) ),
			'orderby'             => $order_by,
			'order'               => 'ASC' === strtoupper( (string) $a['order'] ) ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
		);
		if ( '' !== (string) $a['category'] ) {
			$q['category_name'] = implode( ',', array_map( 'sanitize_title', explode( ',', (string) $a['category'] ) ) );
		}
		if ( '' !== (string) $a['tag'] ) {
			$q['tag'] = implode( ',', array_map( 'sanitize_title', explode( ',', (string) $a['tag'] ) ) );
		}
		if ( '' !== (string) $a['author'] ) {
			if ( is_numeric( $a['author'] ) ) {
				$q['author'] = (int) $a['author'];
			} else {
				$q['author_name'] = sanitize_user( (string) $a['author'] );
			}
		}
		if ( '' !== (string) $a['ids'] ) {
			$q['post__in'] = array_map( 'absint', explode( ',', (string) $a['ids'] ) );
			$q['orderby']  = 'post__in';
		}
		$exclude = '' !== (string) $a['exclude'] ? array_map( 'absint', explode( ',', (string) $a['exclude'] ) ) : array();
		if ( is_singular() ) {
			$exclude[] = (int) get_queried_object_id();
		}
		if ( $exclude ) {
			$q['post__not_in'] = array_values( array_filter( $exclude ) );
		}
		if ( (int) $a['offset'] > 0 ) {
			$q['offset'] = (int) $a['offset'];
		}
		return $q;
	}

	/**
	 * "Lekhana posts" block.
	 *
	 * @param array $attr Attributes.
	 * @return string
	 */
	public static function render_posts_block( $attr ) {
		$attr = wp_parse_args(
			(array) $attr,
			array(
				'layout'     => 'grid',
				'count'      => 6,
				'postType'   => 'post',
				'category'   => '',
				'tag'        => '',
				'orderBy'    => 'date',
				'columns'    => 0,
				'pagination' => 'none',
				'excerpt'    => true,
				'align'      => '',
			)
		);
		$atts = array(
			'layout'     => (string) $attr['layout'],
			'count'      => (int) $attr['count'],
			'post_type'  => (string) $attr['postType'],
			'category'   => (string) $attr['category'],
			'tag'        => (string) $attr['tag'],
			'orderby'    => (string) $attr['orderBy'],
			'pagination' => in_array( $attr['pagination'], array( 'none', 'numbers', 'prev_next', 'load_more', 'infinite' ), true ) ? $attr['pagination'] : 'none',
		);
		if ( (int) $attr['columns'] > 0 ) {
			$atts['columns'] = (int) $attr['columns'];
		}
		if ( empty( $attr['excerpt'] ) ) {
			$atts['excerpt_length'] = 0;
		}
		$html  = self::shortcode( $atts );
		$class = 'wp-block-lekhana-posts' . ( '' !== (string) $attr['align'] ? ' align' . sanitize_html_class( $attr['align'] ) : '' );
		return '<div class="' . esc_attr( $class ) . '">' . $html . '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Single articles.
	 * ------------------------------------------------------------------- */

	/**
	 * The article area of one post in a single layout.
	 *
	 * @param int|WP_Post $post   Post.
	 * @param string      $layout Single layout key.
	 * @param array       $design Design.
	 * @return string
	 */
	public static function article( $post, $layout, $design ) {
		$post = get_post( $post );
		if ( ! $post ) {
			return '';
		}
		$layouts = Lekhana_Layouts::single();
		if ( ! isset( $layouts[ $layout ] ) || '' === (string) $layouts[ $layout ]['file'] || ! is_readable( $layouts[ $layout ]['file'] ) ) {
			$layout = 'centered';
		}
		$design = wp_parse_args( (array) $design, Lekhana_Design::defaults() );
		self::enqueue( $layout, $design );
		Lekhana_Design::current( $design );

		$previous        = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Template tags need the article as the current post; restored below.
		setup_postdata( $post );
		ob_start();
		include $layouts[ $layout ]['file'];
		$html = (string) ob_get_clean();
		$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring.
		if ( $previous instanceof WP_Post ) {
			setup_postdata( $previous );
		}
		return $html;
	}

	/**
	 * Article parts: name => callback( $post, $design ): string. Add-ons add more with "lekhana_article_parts".
	 *
	 * @return array
	 */
	public static function parts() {
		$parts = array(
			'breadcrumbs' => array( __CLASS__, 'part_breadcrumbs' ),
			'title'       => array( __CLASS__, 'part_title' ),
			'image'       => array( __CLASS__, 'part_image' ),
			'meta'        => array( __CLASS__, 'part_meta' ),
			'categories'  => array( __CLASS__, 'part_categories' ),
			'tags'        => array( __CLASS__, 'part_tags' ),
			'content'     => array( __CLASS__, 'part_content' ),
			'excerpt'     => array( __CLASS__, 'part_excerpt' ),
			'toc'         => array( __CLASS__, 'part_toc' ),
			'progress'    => array( __CLASS__, 'part_progress' ),
			'share'       => array( __CLASS__, 'part_share' ),
			'author_bio'  => array( __CLASS__, 'part_author_bio' ),
			'related'     => array( __CLASS__, 'part_related' ),
			'prev_next'   => array( __CLASS__, 'part_prev_next' ),
			'comments'    => array( __CLASS__, 'part_comments' ),
			'sidebar'     => array( __CLASS__, 'part_sidebar' ),
		);
		/**
		 * Article parts. Add or replace: name => callback( WP_Post $post, array $design ): string.
		 *
		 * @param array $parts Parts.
		 */
		return (array) apply_filters( 'lekhana_article_parts', $parts );
	}

	/**
	 * HTML of one article part.
	 *
	 * @param string      $name   Part name.
	 * @param int|WP_Post $post   Post.
	 * @param array       $design Design.
	 * @return string
	 */
	public static function part( $name, $post, $design ) {
		$post  = get_post( $post );
		$parts = self::parts();
		if ( ! $post || ! isset( $parts[ $name ] ) || ! is_callable( $parts[ $name ] ) ) {
			return '';
		}
		$design = wp_parse_args( (array) $design, Lekhana_Design::defaults() );
		$html   = (string) call_user_func( $parts[ $name ], $post, $design );
		/**
		 * HTML of an article part.
		 *
		 * @param string  $html   HTML.
		 * @param string  $name   Part name.
		 * @param WP_Post $post   Post.
		 * @param array   $design Design.
		 */
		return (string) apply_filters( 'lekhana_part_html', $html, $name, $post, $design );
	}

	/**
	 * Breadcrumbs: Home › (post type archive) › category path › title.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function part_breadcrumbs( $post ) {
		$items   = array();
		$items[] = array( __( 'Home', 'lekhana-blog-manager' ), home_url( '/' ) );
		$type    = get_post_type_object( $post->post_type );
		if ( 'post' === $post->post_type ) {
			$blog = (int) get_option( 'page_for_posts' );
			if ( $blog && 'page' === get_option( 'show_on_front' ) ) {
				$items[] = array( get_the_title( $blog ), get_permalink( $blog ) );
			}
		} elseif ( $type && $type->has_archive ) {
			$items[] = array( $type->labels->name, get_post_type_archive_link( $post->post_type ) );
		}
		$tax = Lekhana_Cards::category_taxonomy( $post );
		if ( '' !== $tax ) {
			$terms = get_the_terms( $post, $tax );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$term  = $terms[0];
				$chain = array_reverse( get_ancestors( $term->term_id, $tax, 'taxonomy' ) );
				foreach ( $chain as $tid ) {
					$t = get_term( $tid, $tax );
					if ( $t && ! is_wp_error( $t ) ) {
						$items[] = array( $t->name, get_term_link( $t ) );
					}
				}
				$items[] = array( $term->name, get_term_link( $term ) );
			}
		}
		$out = '<nav class="lekhana-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'lekhana-blog-manager' ) . '"><ol>';
		foreach ( $items as $item ) {
			if ( is_wp_error( $item[1] ) ) {
				continue;
			}
			$out .= '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
		}
		$out .= '<li><span aria-current="page">' . esc_html( wp_strip_all_tags( get_the_title( $post ) ) ) . '</span></li></ol></nav>';
		return $out;
	}

	/**
	 * Title.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function part_title( $post ) {
		return '<h1 class="lekhana-article__title">' . wp_kses_post( get_the_title( $post ) ) . '</h1>';
	}

	/**
	 * Featured image with its caption.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function part_image( $post ) {
		if ( ! has_post_thumbnail( $post ) || post_password_required( $post ) ) {
			return '';
		}
		$id      = (int) get_post_thumbnail_id( $post );
		$img     = wp_get_attachment_image(
			$id,
			'full',
			false,
			array(
				'class'         => 'lekhana-article__img',
				'loading'       => 'eager',
				'fetchpriority' => 'high',
				'decoding'      => 'async',
				'sizes'         => '(max-width: 1400px) 100vw, 1400px',
			)
		);
		$caption = wp_get_attachment_caption( $id );
		return '<figure class="lekhana-article__figure">' . $img . ( $caption ? '<figcaption>' . wp_kses_post( $caption ) . '</figcaption>' : '' ) . '</figure>';
	}

	/**
	 * Byline: author photo, name and the design's meta items.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_meta( $post, $design ) {
		$items  = (array) $design['meta_items'];
		$avatar = in_array( 'author', $items, true ) ? get_avatar( $post->post_author, 44, '', '', array( 'class' => 'lekhana-byline__avatar' ) ) : '';
		$meta   = Lekhana_Cards::meta_html( $post, $design );
		if ( '' === $meta && '' === $avatar ) {
			return '';
		}
		return '<div class="lekhana-byline">' . $avatar . '<div class="lekhana-byline__meta">' . $meta . '</div></div>';
	}

	/**
	 * Category labels.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_categories( $post, $design ) {
		$html = Lekhana_Cards::el_categories( $post, $design );
		return '' === $html ? '' : str_replace( 'lekhana-card-item__cats', 'lekhana-article__cats', $html );
	}

	/**
	 * Tags.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function part_tags( $post ) {
		if ( ! is_object_in_taxonomy( $post->post_type, 'post_tag' ) ) {
			return '';
		}
		$terms = get_the_terms( $post, 'post_tag' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		$out = '<div class="lekhana-article__tags"><span class="lekhana-sr">' . esc_html__( 'Tags:', 'lekhana-blog-manager' ) . '</span>';
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			$out .= '<a class="lekhana-tag" href="' . esc_url( is_wp_error( $link ) ? '' : $link ) . '">#' . esc_html( $term->name ) . '</a>';
		}
		return $out . '</div>';
	}

	/**
	 * Processed content (heading ids added) and its h2/h3 headings.
	 *
	 * @param WP_Post $post Post.
	 * @return array html, headings (level, id, text).
	 */
	public static function content_data( $post ) {
		if ( isset( self::$content[ $post->ID ] ) ) {
			return self::$content[ $post->ID ];
		}
		$content  = apply_filters( 'the_content', get_the_content( null, false, $post ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
		$content  = str_replace( ']]>', ']]&gt;', (string) $content );
		$headings = array();
		$used     = array();
		if ( ! post_password_required( $post ) ) {
			$content = (string) preg_replace_callback(
				'#<h([23])(\s[^>]*)?>(.*?)</h\1>#is',
				static function ( $m ) use ( &$headings, &$used ) {
					$attrs = isset( $m[2] ) ? (string) $m[2] : '';
					$text  = trim( wp_strip_all_tags( $m[3] ) );
					if ( '' === $text ) {
						return $m[0];
					}
					if ( preg_match( '/\sid=(["\'])(.*?)\1/i', $attrs, $idm ) ) {
						$id = $idm[2];
					} else {
						$base = sanitize_title( $text );
						$base = '' === $base ? 'section' : $base;
						$id   = $base;
						$n    = 2;
						while ( isset( $used[ $id ] ) ) {
							$id = $base . '-' . $n++;
						}
						$attrs .= ' id="' . esc_attr( $id ) . '"';
					}
					$used[ $id ] = true;
					$headings[]  = array(
						'level' => (int) $m[1],
						'id'    => $id,
						'text'  => $text,
					);
					return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
				},
				$content
			);
		}
		self::$content[ $post->ID ] = array(
			'html'     => $content,
			'headings' => $headings,
		);
		return self::$content[ $post->ID ];
	}

	/**
	 * Article content.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_content( $post, $design ) {
		$data  = self::content_data( $post );
		$class = 'lekhana-article__content entry-content' . ( ! empty( $design['two_columns'] ) ? ' is-two-columns' : '' );
		$pages = wp_link_pages(
			array(
				'before' => '<nav class="lekhana-pages lekhana-pages--article" aria-label="' . esc_attr__( 'Article pages', 'lekhana-blog-manager' ) . '">',
				'after'  => '</nav>',
				'echo'   => 0,
			)
		);
		return '<div class="' . esc_attr( $class ) . '">' . $data['html'] . '</div>' . $pages;
	}

	/**
	 * Lead paragraph from the post's own excerpt.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function part_excerpt( $post ) {
		if ( '' === trim( $post->post_excerpt ) || post_password_required( $post ) ) {
			return '';
		}
		return '<p class="lekhana-article__lead">' . esc_html( wp_strip_all_tags( $post->post_excerpt ) ) . '</p>';
	}

	/**
	 * Table of contents from the h2/h3 headings (needs at least two).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_toc( $post, $design ) {
		$data = self::content_data( $post );
		if ( count( $data['headings'] ) < 2 ) {
			return '';
		}
		$out  = '<nav class="lekhana-toc' . ( 'sticky' === $design['toc'] ? ' is-sticky' : '' ) . '" aria-label="' . esc_attr__( 'Table of contents', 'lekhana-blog-manager' ) . '"><details open><summary class="lekhana-toc__title">' . esc_html__( 'In this article', 'lekhana-blog-manager' ) . '</summary><ol>';
		$open = false;
		foreach ( $data['headings'] as $i => $h ) {
			$link = '<a href="#' . esc_attr( $h['id'] ) . '">' . esc_html( $h['text'] ) . '</a>';
			if ( 3 === $h['level'] && $i > 0 ) {
				$out .= $open ? '<li>' . $link . '</li>' : '<ol><li>' . $link . '</li>';
				$open = true;
				continue;
			}
			if ( $open ) {
				$out .= '</ol></li>';
				$open = false;
			} elseif ( $i > 0 ) {
				$out .= '</li>';
			}
			$out .= '<li>' . $link;
		}
		$out .= $open ? '</ol></li>' : '</li>';
		return $out . '</ol></details></nav>';
	}

	/**
	 * Reading progress bar.
	 *
	 * @return string
	 */
	public static function part_progress() {
		return '<div class="lekhana-progress" aria-hidden="true"><span></span></div>';
	}

	/**
	 * Share links (no outside scripts; "copy" uses the clipboard).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_share( $post, $design ) {
		$url      = get_permalink( $post );
		$title    = wp_strip_all_tags( get_the_title( $post ) );
		$img      = (string) get_the_post_thumbnail_url( $post, 'large' );
		$networks = array(
			'facebook'  => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ) ),
			'x'         => array( 'X', 'https://twitter.com/intent/tweet?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( $title ) ),
			'linkedin'  => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $url ) ),
			'whatsapp'  => array( 'WhatsApp', 'https://api.whatsapp.com/send?text=' . rawurlencode( $title . ' ' . $url ) ),
			'pinterest' => array( 'Pinterest', 'https://pinterest.com/pin/create/button/?url=' . rawurlencode( $url ) . '&media=' . rawurlencode( $img ) . '&description=' . rawurlencode( $title ) ),
			'reddit'    => array( 'Reddit', 'https://www.reddit.com/submit?url=' . rawurlencode( $url ) . '&title=' . rawurlencode( $title ) ),
			'telegram'  => array( 'Telegram', 'https://t.me/share/url?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( $title ) ),
			'email'     => array( __( 'Email', 'lekhana-blog-manager' ), 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $url ) ),
		);
		/**
		 * Share networks: key => array( label, share URL ).
		 *
		 * @param array   $networks Networks.
		 * @param WP_Post $post     Post.
		 */
		$networks = (array) apply_filters( 'lekhana_share_networks', $networks, $post );
		$out      = '';
		foreach ( (array) $design['share_networks'] as $key ) {
			if ( 'copy' === $key ) {
				$out .= '<button type="button" class="lekhana-share__btn lekhana-share--copy" data-lekhana-copy="' . esc_url( $url ) . '">' . self::share_icon( 'copy' ) . '<span class="lekhana-sr">' . esc_html__( 'Copy link', 'lekhana-blog-manager' ) . '</span></button>';
				continue;
			}
			if ( ! isset( $networks[ $key ] ) ) {
				continue;
			}
			$out .= sprintf(
				'<a class="lekhana-share__btn lekhana-share--%1$s" href="%2$s" target="_blank" rel="noopener noreferrer nofollow">%3$s<span class="lekhana-sr">%4$s</span></a>',
				esc_attr( sanitize_html_class( $key ) ),
				esc_url( $networks[ $key ][1], array( 'http', 'https', 'mailto' ) ),
				self::share_icon( $key ),
				/* translators: %s: network name */
				esc_html( sprintf( __( 'Share on %s', 'lekhana-blog-manager' ), $networks[ $key ][0] ) )
			);
		}
		if ( '' === $out ) {
			return '';
		}
		return '<div class="lekhana-share" role="group" aria-label="' . esc_attr__( 'Share this article', 'lekhana-blog-manager' ) . '"><span class="lekhana-share__label">' . esc_html__( 'Share', 'lekhana-blog-manager' ) . '</span>' . $out . '</div>';
	}

	/**
	 * Icon of a share network.
	 *
	 * @param string $key Network.
	 * @return string
	 */
	private static function share_icon( $key ) {
		$fill   = array(
			'facebook'  => 'M14 8h3V4h-3a5 5 0 0 0-5 5v2H7v4h2v8h4v-8h3l1-4h-4V9a1 1 0 0 1 1-1z',
			'x'         => 'M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.6z',
			'linkedin'  => 'M5 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 10h4v11H3zm6.5 0h3.8v1.6c.6-1 1.9-2 3.9-2 4 0 4.8 2.6 4.8 6V21h-4v-4.9c0-1.2 0-2.8-1.7-2.8s-2 1.3-2 2.7V21h-4z',
			'pinterest' => 'M12 2a10 10 0 0 0-3.6 19.3c-.1-.8-.2-2 0-2.9l1.3-5.4s-.3-.7-.3-1.6c0-1.5.9-2.7 2-2.7.9 0 1.4.7 1.4 1.5 0 .9-.6 2.3-.9 3.6-.3 1.1.5 2 1.6 2 1.9 0 3.4-2 3.4-5 0-2.6-1.9-4.4-4.5-4.4-3.1 0-4.9 2.3-4.9 4.7 0 .9.4 1.9.8 2.5l.1.4-.3 1.2c0 .2-.2.3-.4.2-1.4-.7-2.2-2.7-2.2-4.3 0-3.5 2.5-6.7 7.3-6.7 3.8 0 6.8 2.7 6.8 6.4 0 3.8-2.4 6.9-5.8 6.9-1.1 0-2.2-.6-2.6-1.3l-.7 2.7c-.3 1-1 2.2-1.4 3A10 10 0 1 0 12 2z',
			'reddit'    => 'M22 12.2a2.2 2.2 0 0 0-3.7-1.6 10.8 10.8 0 0 0-5.6-1.8l1-4.5 3.1.7a1.6 1.6 0 1 0 .2-1l-3.6-.8a.5.5 0 0 0-.6.4l-1.1 5.2a10.8 10.8 0 0 0-5.7 1.8A2.2 2.2 0 1 0 3.6 14a4.3 4.3 0 0 0 0 .7c0 3.4 3.8 6.2 8.4 6.2s8.4-2.8 8.4-6.2a4.3 4.3 0 0 0 0-.7 2.2 2.2 0 0 0 1.6-1.8zM7.5 13.7a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0zm8.4 4c-1 .9-2.5 1.3-3.9 1.3s-2.9-.4-3.9-1.3a.4.4 0 0 1 .6-.6c.7.7 2 1 3.3 1s2.6-.3 3.3-1a.4.4 0 0 1 .6.6zm-.4-2.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z',
			'telegram'  => 'M21.9 4.3l-3.1 14.8c-.2 1-.9 1.3-1.7.8l-4.7-3.5-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.8 8.8-7.9c.4-.3-.1-.5-.6-.2L6.7 13l-4.6-1.5c-1-.3-1-1 .2-1.5L20.5 3c.9-.3 1.6.2 1.4 1.3z',
		);
		$stroke = array(
			'whatsapp' => '<path d="M3.5 20.5l1.3-4.2A8.6 8.6 0 1 1 8 19.5z"/><path d="M9.2 8.4c0 3.3 3 6.4 6.4 6.4l1-1.6-2-1-1 .9c-1-.4-2.3-1.7-2.8-2.8l.9-1-1-2z"/>',
			'email'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'copy'     => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		);
		if ( isset( $fill[ $key ] ) ) {
			return '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . esc_attr( $fill[ $key ] ) . '"/></svg>';
		}
		if ( isset( $stroke[ $key ] ) ) {
			return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $stroke[ $key ] . '</svg>';
		}
		return '<span aria-hidden="true">' . esc_html( strtoupper( substr( $key, 0, 1 ) ) ) . '</span>';
	}

	/**
	 * About the author.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function part_author_bio( $post ) {
		$uid  = (int) $post->post_author;
		$name = get_the_author_meta( 'display_name', $uid );
		if ( '' === (string) $name ) {
			return '';
		}
		$bio  = get_the_author_meta( 'description', $uid );
		$url  = get_author_posts_url( $uid );
		$out  = '<aside class="lekhana-author" aria-label="' . esc_attr__( 'About the author', 'lekhana-blog-manager' ) . '">';
		$out .= get_avatar( $uid, 80, '', '', array( 'class' => 'lekhana-author__avatar' ) );
		$out .= '<div class="lekhana-author__text"><p class="lekhana-author__label">' . esc_html__( 'Written by', 'lekhana-blog-manager' ) . '</p>';
		$out .= '<p class="lekhana-author__name"><a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a></p>';
		if ( '' !== (string) $bio ) {
			$out .= '<p class="lekhana-author__bio">' . wp_kses_post( $bio ) . '</p>';
		}
		/**
		 * Extra HTML in the author box (social links, job title…).
		 *
		 * @param string  $html Extra HTML.
		 * @param int     $uid  Author.
		 * @param WP_Post $post Post.
		 */
		$out .= (string) apply_filters( 'lekhana_author_bio_extra', '', $uid, $post );
		/* translators: %s: author name */
		$out .= '<a class="lekhana-author__more" href="' . esc_url( $url ) . '">' . esc_html( sprintf( __( 'More from %s', 'lekhana-blog-manager' ), $name ) ) . ' <span aria-hidden="true">&rarr;</span></a>';
		return $out . '</div></aside>';
	}

	/**
	 * Related articles: same category first, then the newest.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_related( $post, $design ) {
		$count = (int) apply_filters( 'lekhana_related_count', 3, $post );
		$tax   = Lekhana_Cards::category_taxonomy( $post );
		$ids   = array();
		if ( '' !== $tax ) {
			$terms = wp_get_post_terms( $post->ID, $tax, array( 'fields' => 'ids' ) );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$ids = get_posts(
					array(
						'post_type'      => $post->post_type,
						'posts_per_page' => $count,
						'post__not_in'   => array( $post->ID ),
						'fields'         => 'ids',
						'no_found_rows'  => true,
						'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Small, limited query.
							array(
								'taxonomy' => $tax,
								'terms'    => $terms,
							),
						),
					)
				);
			}
		}
		if ( count( $ids ) < $count ) {
			$ids = array_merge(
				$ids,
				get_posts(
					array(
						'post_type'      => $post->post_type,
						'posts_per_page' => $count - count( $ids ),
						'post__not_in'   => array_merge( array( $post->ID ), $ids ),
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				)
			);
		}
		/**
		 * Related post ids.
		 *
		 * @param int[]   $ids  Post ids.
		 * @param WP_Post $post Post.
		 */
		$ids = array_values( array_filter( array_map( 'absint', (array) apply_filters( 'lekhana_related_ids', $ids, $post ) ) ) );
		if ( ! $ids ) {
			return '';
		}
		$q    = new WP_Query(
			array(
				'post_type'           => 'any',
				'post__in'            => $ids,
				'orderby'             => 'post__in',
				'posts_per_page'      => count( $ids ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		$side = 'sidebar' === $design['related_position'] && in_array( $design['sidebar'], array( 'left', 'right' ), true );
		$card = Lekhana_Design::resolve( 'archive', 'grid', array( 'type' => 'related', 'object' => $post ) );
		$card = array_merge(
			$card,
			array(
				'columns'        => $side ? 1 : 3,
				'columns_tablet' => $side ? 1 : 3,
				'columns_mobile' => 1,
				'elements'       => $side ? array( 'image', 'title', 'meta' ) : array( 'image', 'categories', 'title', 'meta' ),
				'meta_items'     => array( 'date', 'reading_time' ),
				'pagination'     => 'none',
				'title_size'     => $side ? 16 : min( 19, (int) $card['title_size'] ),
				'gap'            => $side ? 16 : min( 24, (int) $card['gap'] ),
				'image_position' => $side ? 'left' : 'top',
				'card_padding'   => $side ? 12 : min( 18, (int) $card['card_padding'] ),
			)
		);
		$html = self::posts( $q, 'grid', $card, array( 'heading' => 'h3' ) );
		return '<section class="lekhana-related' . ( $side ? ' is-side' : '' ) . '"><h2 class="lekhana-related__title">' . esc_html__( 'Keep reading', 'lekhana-blog-manager' ) . '</h2>' . $html . '</section>';
	}

	/**
	 * Previous and next articles.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function part_prev_next( $post ) {
		$previous        = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- get_adjacent_post() reads the global post; restored below.
		$prev            = get_adjacent_post( false, '', true );
		$next            = get_adjacent_post( false, '', false );
		$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring.
		if ( ! $prev && ! $next ) {
			return '';
		}
		$one = static function ( $p, $label, $class ) {
			if ( ! $p ) {
				return '<span></span>';
			}
			$thumb = has_post_thumbnail( $p ) ? get_the_post_thumbnail(
				$p,
				'thumbnail',
				array(
					'class'   => 'lekhana-pn-card__img',
					'alt'     => '',
					'loading' => 'lazy',
				)
			) : '';
			return '<a class="lekhana-pn-card ' . esc_attr( $class ) . '" href="' . esc_url( get_permalink( $p ) ) . '">' . $thumb . '<span class="lekhana-pn-card__text"><span class="lekhana-pn-card__label">' . esc_html( $label ) . '</span><span class="lekhana-pn-card__title">' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</span></span></a>';
		};
		return '<nav class="lekhana-prevnext" aria-label="' . esc_attr__( 'More articles', 'lekhana-blog-manager' ) . '">' . $one( $prev, __( 'Previous article', 'lekhana-blog-manager' ), 'is-prev' ) . $one( $next, __( 'Next article', 'lekhana-blog-manager' ), 'is-next' ) . '</nav>';
	}

	/**
	 * Comments: the theme's comments template on classic themes, the core comment blocks on block themes.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function part_comments( $post ) {
		if ( ! post_type_supports( $post->post_type, 'comments' ) || ( ! comments_open( $post ) && ! get_comments_number( $post ) ) || post_password_required( $post ) ) {
			return '';
		}
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			$markup = '<!-- wp:comments --><div class="wp-block-comments"><!-- wp:comments-title {"level":2} /--><!-- wp:comment-template --><!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} --><div class="wp-block-group"><!-- wp:avatar {"size":40} /--><!-- wp:group {"layout":{"type":"default"}} --><div class="wp-block-group"><!-- wp:comment-author-name /--><!-- wp:group {"layout":{"type":"flex"}} --><div class="wp-block-group"><!-- wp:comment-date /--><!-- wp:comment-edit-link /--></div><!-- /wp:group --><!-- wp:comment-content /--><!-- wp:comment-reply-link /--></div><!-- /wp:group --></div><!-- /wp:group --><!-- /wp:comment-template --><!-- wp:comments-pagination --><!-- wp:comments-pagination-previous /--><!-- wp:comments-pagination-numbers /--><!-- wp:comments-pagination-next /--><!-- /wp:comments-pagination --><!-- wp:post-comments-form /--></div><!-- /wp:comments -->';
			$blocks = parse_blocks( $markup );
			$block  = new WP_Block(
				$blocks[0],
				array(
					'postId'   => $post->ID,
					'postType' => $post->post_type,
				)
			);
			return '<section class="lekhana-comments" id="comments-area">' . $block->render() . '</section>';
		}
		ob_start();
		comments_template();
		return '<section class="lekhana-comments" id="comments-area">' . ob_get_clean() . '</section>';
	}

	/**
	 * Sidebar: the "Lekhana article sidebar" widget area, the theme's main sidebar, or recent articles and categories.
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part_sidebar( $post, $design ) {
		ob_start();
		$area = (string) apply_filters( 'lekhana_sidebar_id', is_active_sidebar( 'lekhana-sidebar' ) ? 'lekhana-sidebar' : ( is_active_sidebar( 'sidebar-1' ) ? 'sidebar-1' : '' ), $post );
		if ( '' !== $area ) {
			dynamic_sidebar( $area );
		} else {
			$recent = get_posts(
				array(
					'post_type'      => $post->post_type,
					'posts_per_page' => 5,
					'post__not_in'   => array( $post->ID ),
					'no_found_rows'  => true,
				)
			);
			if ( $recent ) {
				echo '<section class="lekhana-widget"><h2 class="lekhana-widget__title">' . esc_html__( 'Latest articles', 'lekhana-blog-manager' ) . '</h2><ul class="lekhana-widget__list">';
				foreach ( $recent as $r ) {
					echo '<li><a href="' . esc_url( get_permalink( $r ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $r ) ) ) . '</a><span class="lekhana-widget__date">' . esc_html( get_the_date( '', $r ) ) . '</span></li>';
				}
				echo '</ul></section>';
			}
			$tax = Lekhana_Cards::category_taxonomy( $post );
			if ( '' !== $tax ) {
				$cats = get_terms(
					array(
						'taxonomy' => $tax,
						'orderby'  => 'count',
						'order'    => 'DESC',
						'number'   => 8,
					)
				);
				if ( $cats && ! is_wp_error( $cats ) ) {
					echo '<section class="lekhana-widget"><h2 class="lekhana-widget__title">' . esc_html__( 'Topics', 'lekhana-blog-manager' ) . '</h2><div class="lekhana-widget__chips">';
					foreach ( $cats as $c ) {
						echo '<a class="lekhana-tag" href="' . esc_url( (string) get_term_link( $c ) ) . '">' . esc_html( $c->name ) . '</a>';
					}
					echo '</div></section>';
				}
			}
		}
		$html = (string) ob_get_clean();
		if ( 'sidebar' === $design['related_position'] ) {
			$html = self::part( 'related', $post, $design ) . $html;
		}
		return $html;
	}

	/* ---------------------------------------------------------------------
	 * Previews (?lekhana_preview_layout=<key>&_wpnonce=…&lekhana_design=<key>).
	 * ------------------------------------------------------------------- */

	/**
	 * Layout asked for by a valid preview link.
	 *
	 * @return string '' when this is no preview.
	 */
	public static function preview_key() {
		static $key = null;
		if ( null !== $key ) {
			return $key;
		}
		$key = '';
		if ( ! isset( $_GET['lekhana_preview_layout'], $_GET['_wpnonce'] ) || ! is_user_logged_in() ) {
			return $key;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'lekhana_preview' ) || ! current_user_can( 'edit_posts' ) ) {
			return $key;
		}
		$key = sanitize_key( wp_unslash( $_GET['lekhana_preview_layout'] ) );
		return $key;
	}

	/**
	 * Preview link for a URL.
	 *
	 * @param string $url    Page URL (post or archive).
	 * @param string $layout Layout key.
	 * @param string $design Design key from Lekhana_Render::store_preview_design() (optional).
	 * @return string
	 */
	public static function preview_url( $url, $layout, $design = '' ) {
		$args = array(
			'lekhana_preview_layout' => $layout,
			'_wpnonce'             => wp_create_nonce( 'lekhana_preview' ),
		);
		if ( '' !== $design ) {
			$args['lekhana_design'] = $design;
		}
		return add_query_arg( $args, $url );
	}

	/**
	 * Keep a design for previews (one hour, for the current user).
	 *
	 * @param string $scope  archive or single.
	 * @param array  $design Design.
	 * @return string Key.
	 */
	public static function store_preview_design( $scope, $design ) {
		$key = strtolower( wp_generate_password( 12, false ) );
		set_transient(
			'lekhana_pd_' . $key,
			array(
				'user'   => get_current_user_id(),
				'scope'  => 'single' === $scope ? 'single' : 'archive',
				'design' => Lekhana_Design::sanitize( $design ),
			),
			HOUR_IN_SECONDS
		);
		return $key;
	}

	/**
	 * Single layout preview.
	 *
	 * @param string  $key  Layout.
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function preview_single( $key, $post ) {
		$preview = self::preview_key();
		if ( '' === $preview || ! $post instanceof WP_Post || (int) $post->ID !== (int) get_queried_object_id() || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $key;
		}
		return Lekhana_Layouts::exists( $preview, 'single' ) ? $preview : $key;
	}

	/**
	 * Archive layout preview.
	 *
	 * @param string $key Layout.
	 * @return string
	 */
	public static function preview_archive( $key ) {
		$preview = self::preview_key();
		return '' !== $preview && Lekhana_Layouts::exists( $preview, 'archive' ) ? $preview : $key;
	}

	/**
	 * Design preview.
	 *
	 * @param array  $design Design.
	 * @param string $scope  archive or single.
	 * @return array
	 */
	public static function preview_design( $design, $scope ) {
		if ( '' === self::preview_key() || empty( $_GET['lekhana_design'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked in preview_key().
			return $design;
		}
		$key  = sanitize_key( wp_unslash( $_GET['lekhana_design'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked in preview_key().
		$data = get_transient( 'lekhana_pd_' . $key );
		if ( ! is_array( $data ) || (int) $data['user'] !== get_current_user_id() || $data['scope'] !== $scope ) {
			return $design;
		}
		return $data['design'];
	}
}
