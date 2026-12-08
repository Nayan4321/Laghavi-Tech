<?php
/**
 * Visual layout builder: data model, widget registry, renderer, CSS generator, template post type,
 * layout registration and the REST endpoints the editor uses.
 *
 * A template is a post of the private type "lekhana_template" with:
 *   _lkbp_kind  archive | single | card
 *   _lkbp_tree  JSON: { "settings": {…template settings…}, "content": [ section, … ] }
 *   _lkbp_draft JSON of unsaved work (autosave), newer than _lkbp_tree
 *   _lkbp_css   generated CSS (also written to uploads/lekhana/builder-<id>.css)
 *
 * Nodes:
 *   section { id, type: "section", settings: {}, children: [ column, … ] }   (inner sections live in columns)
 *   column  { id, type: "column",  settings: {}, children: [ widget | section, … ] }
 *   widget  { id, type: "widget",  widget: "heading", settings: {} }
 *
 * Responsive values use the suffixes _tablet and _mobile on the setting key ("padding_tablet").
 *
 * Other modules add widgets with the "lkbp_builder_widgets" filter:
 *   $widgets['my_widget'] = array(
 *     'label'    => 'My widget',
 *     'icon'     => 'star',                       // Key of LKBP_Builder::icons() or an inline SVG.
 *     'cat'      => 'basic',                      // layout, basic, archive, article, card or your own.
 *     'kinds'    => array( 'archive', 'single' ), // Template kinds that offer it.
 *     'controls' => array( 'content' => array( array( 'label' => 'Section', 'fields' => array( key => field ) ) ), 'style' => … ),
 *     'render'   => callable( array $settings, array $node, array $ctx ): string,
 *   );
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layout builder.
 */
class LKBP_Builder {

	const CPT          = 'lekhana_template';
	const META_KIND    = '_lkbp_kind';
	const META_TREE    = '_lkbp_tree';
	const META_DRAFT   = '_lkbp_draft';
	const META_DRAFT_T = '_lkbp_draft_time';
	const META_CSS     = '_lkbp_css';
	const META_CSS_VER = '_lkbp_css_ver';
	const META_PREVIEW = '_lkbp_preview';
	const META_STARTER = '_lkbp_starter';
	const GLOBALS      = 'lkbp_builder_globals';
	const NS           = 'lkbp/v1';

	/**
	 * Cached widget registry.
	 *
	 * @var array|null
	 */
	private static $widgets = null;

	/**
	 * Published templates: id => array( title, kind ).
	 *
	 * @var array|null
	 */
	private static $published = null;

	/**
	 * CSS already printed or enqueued in this request: template id => true.
	 *
	 * @var array
	 */
	private static $css_done = array();

	/**
	 * When not null, template CSS is collected here instead of printed (preview requests).
	 *
	 * @var string|null
	 */
	private static $css_collect = null;

	/**
	 * Templates being rendered (stops a template from including itself).
	 *
	 * @var array
	 */
	private static $stack = array();

	/**
	 * Front-end features used on this page (animations, filters…), for the small front script.
	 *
	 * @var bool
	 */
	private static $front_used = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'lekhana_archive_layouts', array( __CLASS__, 'archive_layouts' ) );
		add_filter( 'lekhana_single_layouts', array( __CLASS__, 'single_layouts' ) );
		add_filter( 'lekhana_design_schema', array( __CLASS__, 'design_schema' ) );
		add_filter( 'lekhana_design', array( __CLASS__, 'design_for_template' ), 50, 3 );
		add_filter( 'lekhana_card_html', array( __CLASS__, 'card_html' ), 20, 4 );
		add_action( 'lekhana_layout_controls', array( __CLASS__, 'layout_controls' ), 20, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'template_redirect', array( __CLASS__, 'frame_request' ), 1 );
		add_filter( 'template_include', array( __CLASS__, 'template_fallback' ), 98 );
		add_filter( 'lekhana_page_template', array( __CLASS__, 'page_template' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_assets' ), 20 );
		add_action( 'pre_get_posts', array( __CLASS__, 'pre_get_posts' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 5 );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'flush_cache' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flush_cache' ) );
		add_action( 'trashed_post', array( __CLASS__, 'flush_cache' ) );
	}

	/* ---------------------------------------------------------------------
	 * Post type, capability, storage.
	 * ------------------------------------------------------------------- */

	/**
	 * Register the template post type.
	 */
	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Layout templates', 'lekhana-blogger-pro' ),
					'singular_name' => __( 'Layout template', 'lekhana-blogger-pro' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title', 'author' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'can_export'      => true,
			)
		);
	}

	/**
	 * Who may build templates.
	 *
	 * @return string
	 */
	public static function cap() {
		return (string) apply_filters( 'lkbp_builder_cap', 'edit_theme_options' );
	}

	/**
	 * Template kinds.
	 *
	 * @return array
	 */
	public static function kinds() {
		return array(
			'archive' => __( 'Blog and archive pages', 'lekhana-blogger-pro' ),
			'single'  => __( 'Single article', 'lekhana-blogger-pro' ),
			'card'    => __( 'Post card', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Kind of a template.
	 *
	 * @param int $id Template ID.
	 * @return string
	 */
	public static function kind( $id ) {
		$k = (string) get_post_meta( (int) $id, self::META_KIND, true );
		return isset( self::kinds()[ $k ] ) ? $k : 'archive';
	}

	/**
	 * Stored tree of a template.
	 *
	 * @param int  $id    Template ID.
	 * @param bool $draft Prefer the unsaved draft when it is newer.
	 * @return array
	 */
	public static function tree( $id, $draft = false ) {
		$raw = '';
		if ( $draft ) {
			$raw = (string) get_post_meta( (int) $id, self::META_DRAFT, true );
		}
		if ( '' === $raw ) {
			$raw = (string) get_post_meta( (int) $id, self::META_TREE, true );
		}
		$tree = json_decode( $raw, true );
		return self::normalize_tree( is_array( $tree ) ? $tree : array() );
	}

	/**
	 * Make sure a tree has the expected top-level shape.
	 *
	 * @param array $tree Tree.
	 * @return array
	 */
	public static function normalize_tree( $tree ) {
		return array(
			'version'  => 1,
			'settings' => isset( $tree['settings'] ) && is_array( $tree['settings'] ) ? $tree['settings'] : array(),
			'content'  => isset( $tree['content'] ) && is_array( $tree['content'] ) ? array_values( $tree['content'] ) : array(),
		);
	}

	/**
	 * Store a tree (sanitized here) and regenerate its CSS when it goes live.
	 *
	 * @param int    $id   Template ID.
	 * @param array  $tree Tree from the editor.
	 * @param string $mode live (publish/update) or draft.
	 * @return array Clean tree.
	 */
	public static function store( $id, $tree, $mode = 'live' ) {
		$clean = self::sanitize_tree( $tree, self::kind( $id ) );
		$json  = wp_json_encode( $clean );
		if ( 'live' === $mode ) {
			update_post_meta( $id, self::META_TREE, wp_slash( $json ) );
			delete_post_meta( $id, self::META_DRAFT );
			delete_post_meta( $id, self::META_DRAFT_T );
			self::build_css( $id, $clean );
		} else {
			update_post_meta( $id, self::META_DRAFT, wp_slash( $json ) );
			update_post_meta( $id, self::META_DRAFT_T, time() );
			if ( 'publish' !== get_post_status( $id ) ) {
				// A template that was never published keeps its work in the main tree too.
				update_post_meta( $id, self::META_TREE, wp_slash( $json ) );
				self::build_css( $id, $clean );
			}
		}
		self::flush_cache();
		return $clean;
	}

	/**
	 * Create a template.
	 *
	 * @param string $title Title.
	 * @param string $kind  Kind.
	 * @param array  $tree  Tree.
	 * @param string $status draft or publish.
	 * @return int|WP_Error
	 */
	public static function create( $title, $kind, $tree = array(), $status = 'draft' ) {
		$kind = isset( self::kinds()[ $kind ] ) ? $kind : 'archive';
		$id   = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_title'  => '' !== trim( $title ) ? $title : __( 'Untitled template', 'lekhana-blogger-pro' ),
				'post_status' => 'publish' === $status ? 'publish' : 'draft',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, self::META_KIND, $kind );
		$clean = self::sanitize_tree( $tree, $kind );
		update_post_meta( $id, self::META_TREE, wp_slash( wp_json_encode( $clean ) ) );
		self::build_css( $id, $clean );
		self::flush_cache();
		return $id;
	}

	/**
	 * Forget cached template lists.
	 */
	public static function flush_cache() {
		self::$published = null;
		wp_cache_delete( 'published', 'lkbp_builder' );
	}

	/**
	 * Published templates.
	 *
	 * @param string $kind Only this kind ('' = all).
	 * @return array id => array( 'title' => string, 'kind' => string )
	 */
	public static function published( $kind = '' ) {
		if ( null === self::$published ) {
			$cached = wp_cache_get( 'published', 'lkbp_builder' );
			if ( is_array( $cached ) ) {
				self::$published = $cached;
			} else {
				self::$published = array();
				if ( post_type_exists( self::CPT ) ) {
					$ids = get_posts(
						array(
							'post_type'      => self::CPT,
							'post_status'    => 'publish',
							'posts_per_page' => 300,
							'orderby'        => 'title',
							'order'          => 'ASC',
							'fields'         => 'ids',
						)
					);
					foreach ( $ids as $tid ) {
						self::$published[ (int) $tid ] = array(
							'title' => get_the_title( $tid ),
							'kind'  => self::kind( $tid ),
						);
					}
					wp_cache_set( 'published', self::$published, 'lkbp_builder', HOUR_IN_SECONDS );
				}
			}
		}
		if ( '' === $kind ) {
			return self::$published;
		}
		return array_filter(
			self::$published,
			static function ( $t ) use ( $kind ) {
				return $t['kind'] === $kind;
			}
		);
	}

	/**
	 * Template ID from a layout key ("tpl-12" => 12).
	 *
	 * @param string $key Layout key.
	 * @return int 0 when the key is not a builder template.
	 */
	public static function id_from_key( $key ) {
		$key = (string) $key;
		if ( 0 !== strpos( $key, 'tpl-' ) ) {
			return 0;
		}
		return absint( substr( $key, 4 ) );
	}

	/* ---------------------------------------------------------------------
	 * Layout registration.
	 * ------------------------------------------------------------------- */

	/**
	 * Published archive templates become archive layouts.
	 *
	 * @param array $layouts Layouts.
	 * @return array
	 */
	public static function archive_layouts( $layouts ) {
		foreach ( self::published( 'archive' ) as $id => $t ) {
			$layouts[ 'tpl-' . $id ] = array(
				'label' => $t['title'],
				'desc'  => __( 'Made with the layout builder.', 'lekhana-blogger-pro' ),
				'file'  => LKBP_DIR . 'templates/builder-archive.php',
				'icon'  => self::icon( 'layout' ),
				'group' => 'builder',
			);
		}
		return $layouts;
	}

	/**
	 * Published single templates become article layouts.
	 *
	 * @param array $layouts Layouts.
	 * @return array
	 */
	public static function single_layouts( $layouts ) {
		foreach ( self::published( 'single' ) as $id => $t ) {
			$layouts[ 'tpl-' . $id ] = array(
				'label' => $t['title'],
				'desc'  => __( 'Made with the layout builder.', 'lekhana-blogger-pro' ),
				'file'  => LKBP_DIR . 'templates/builder-single.php',
				'icon'  => self::icon( 'article' ),
				'group' => 'builder',
			);
		}
		return $layouts;
	}

	/**
	 * Add the "card_template" design key so any archive layout can use a card template.
	 *
	 * @param array $schema Schema.
	 * @return array
	 */
	public static function design_schema( $schema ) {
		$schema['card_template'] = array( '', 'text' );
		return $schema;
	}

	/**
	 * Builder templates print their own pagination and article parts: switch the automatic ones off.
	 *
	 * @param array  $design Design.
	 * @param string $scope  archive or single.
	 * @param string $layout Layout key.
	 * @return array
	 */
	public static function design_for_template( $design, $scope, $layout ) {
		if ( ! self::id_from_key( $layout ) ) {
			return $design;
		}
		if ( 'archive' === $scope ) {
			$design['pagination'] = 'none';
		} else {
			$off = array(
				'progress_bar'     => false,
				'share_position'   => 'none',
				'toc'              => 'none',
				'related_position' => 'none',
				'prev_next'        => false,
				'author_bio'       => 'none',
				'breadcrumbs'      => 'none',
				'sidebar'          => 'none',
				'two_columns'      => false,
			);
			$design = array_merge( (array) $design, $off );
		}
		return $design;
	}

	/**
	 * Use a card template for the cards of any archive layout.
	 *
	 * @param string  $html   Card HTML.
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @param int     $index  Position.
	 * @return string
	 */
	public static function card_html( $html, $post, $design, $index = 0 ) {
		$id = isset( $design['card_template'] ) ? self::id_from_key( $design['card_template'] ) : 0;
		if ( ! $id && isset( $design['card_template'] ) && is_numeric( $design['card_template'] ) ) {
			$id = absint( $design['card_template'] );
		}
		if ( ! $id || ! isset( self::published( 'card' )[ $id ] ) || in_array( $id, self::$stack, true ) ) {
			return $html;
		}
		return self::render_template(
			$id,
			array(
				'post'   => $post,
				'design' => $design,
				'index'  => (int) $index,
			)
		);
	}

	/**
	 * "Card template" select on the Layouts screen.
	 *
	 * @param array  $design Current design.
	 * @param string $scope  archive or single.
	 */
	public static function layout_controls( $design = array(), $scope = 'archive' ) {
		if ( 'single' === $scope ) {
			return;
		}
		$cards   = self::published( 'card' );
		$current = is_array( $design ) && isset( $design['card_template'] ) ? (string) $design['card_template'] : '';
		?>
		<div class="lekhana-field lkbb-card-template-field">
			<label class="lekhana-label" for="lkbb-card-template"><?php esc_html_e( 'Card template', 'lekhana-blogger-pro' ); ?></label>
			<select id="lkbb-card-template" name="design[card_template]" data-key="card_template">
				<option value=""><?php esc_html_e( 'Built-in card (use the settings here)', 'lekhana-blogger-pro' ); ?></option>
				<?php foreach ( $cards as $cid => $t ) : ?>
					<option value="<?php echo esc_attr( 'tpl-' . $cid ); ?>" <?php selected( $current, 'tpl-' . $cid ); ?>><?php echo esc_html( $t['title'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="lekhana-help">
				<?php
				if ( $cards ) {
					esc_html_e( 'Cards you designed in the layout builder replace the built-in card in every list.', 'lekhana-blogger-pro' );
				} else {
					printf(
						/* translators: %s: link to the layout builder */
						esc_html__( 'Design your own card in the %s, then pick it here.', 'lekhana-blogger-pro' ),
						'<a href="' . esc_url( admin_url( 'admin.php?page=lekhana-builder' ) ) . '">' . esc_html__( 'layout builder', 'lekhana-blogger-pro' ) . '</a>'
					);
				}
				?>
			</p>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Global colors and fonts.
	 * ------------------------------------------------------------------- */

	/**
	 * Site colors and fonts used by the color and typography controls.
	 *
	 * @return array { colors: [ {id,name,value} ], fonts: [ {id,name,family} ] }
	 */
	public static function globals() {
		$saved = get_option( self::GLOBALS, array() );
		$def   = array(
			'colors' => array(
				array(
					'id'    => 'primary',
					'name'  => __( 'Primary', 'lekhana-blogger-pro' ),
					'value' => '#4f46e5',
				),
				array(
					'id'    => 'secondary',
					'name'  => __( 'Secondary', 'lekhana-blogger-pro' ),
					'value' => '#0ea5e9',
				),
				array(
					'id'    => 'text',
					'name'  => __( 'Text', 'lekhana-blogger-pro' ),
					'value' => '#374151',
				),
				array(
					'id'    => 'heading',
					'name'  => __( 'Headings', 'lekhana-blogger-pro' ),
					'value' => '#111827',
				),
				array(
					'id'    => 'light',
					'name'  => __( 'Light background', 'lekhana-blogger-pro' ),
					'value' => '#f5f6fa',
				),
			),
			'fonts'  => array(
				array(
					'id'     => 'primary',
					'name'   => __( 'Headings font', 'lekhana-blogger-pro' ),
					'family' => 'inherit',
				),
				array(
					'id'     => 'secondary',
					'name'   => __( 'Text font', 'lekhana-blogger-pro' ),
					'family' => 'inherit',
				),
			),
		);
		if ( ! is_array( $saved ) ) {
			return $def;
		}
		return array(
			'colors' => isset( $saved['colors'] ) && is_array( $saved['colors'] ) ? $saved['colors'] : $def['colors'],
			'fonts'  => isset( $saved['fonts'] ) && is_array( $saved['fonts'] ) ? $saved['fonts'] : $def['fonts'],
		);
	}

	/**
	 * Clean and save the global colors and fonts.
	 *
	 * @param array $in Values.
	 * @return array
	 */
	public static function save_globals( $in ) {
		$out = array(
			'colors' => array(),
			'fonts'  => array(),
		);
		foreach ( array_slice( isset( $in['colors'] ) ? (array) $in['colors'] : array(), 0, 40 ) as $c ) {
			$id    = isset( $c['id'] ) ? sanitize_key( $c['id'] ) : '';
			$value = isset( $c['value'] ) ? self::clean_color( $c['value'] ) : '';
			if ( '' === $id || '' === $value || 0 === strpos( $value, 'var(' ) ) {
				continue;
			}
			$out['colors'][] = array(
				'id'    => $id,
				'name'  => isset( $c['name'] ) ? sanitize_text_field( $c['name'] ) : $id,
				'value' => $value,
			);
		}
		foreach ( array_slice( isset( $in['fonts'] ) ? (array) $in['fonts'] : array(), 0, 20 ) as $f ) {
			$id = isset( $f['id'] ) ? sanitize_key( $f['id'] ) : '';
			if ( '' === $id ) {
				continue;
			}
			$out['fonts'][] = array(
				'id'     => $id,
				'name'   => isset( $f['name'] ) ? sanitize_text_field( $f['name'] ) : $id,
				'family' => isset( $f['family'] ) ? self::clean_font( $f['family'] ) : 'inherit',
			);
		}
		update_option( self::GLOBALS, $out );
		return $out;
	}

	/**
	 * CSS custom properties of the global colors and fonts.
	 *
	 * @return string
	 */
	public static function globals_css() {
		$g    = self::globals();
		$vars = '';
		foreach ( $g['colors'] as $c ) {
			$vars .= '--lkbb-c-' . sanitize_key( $c['id'] ) . ':' . self::clean_color( $c['value'] ) . ';';
		}
		foreach ( $g['fonts'] as $f ) {
			$vars .= '--lkbb-f-' . sanitize_key( $f['id'] ) . ':' . self::clean_font( $f['family'] ) . ';';
		}
		return ':root{' . $vars . '}';
	}

	/**
	 * Font choices: system stacks plus fonts the theme registers (theme.json). Nothing is loaded from outside.
	 *
	 * @return array family => label
	 */
	public static function fonts() {
		$list = array(
			'inherit'                                                                 => __( 'Theme font', 'lekhana-blogger-pro' ),
			'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif' => __( 'System sans-serif', 'lekhana-blogger-pro' ),
			'"Helvetica Neue", Helvetica, Arial, sans-serif'                          => 'Helvetica / Arial',
			'Verdana, Geneva, Tahoma, sans-serif'                                     => 'Verdana',
			'"Trebuchet MS", "Lucida Grande", sans-serif'                             => 'Trebuchet',
			'Georgia, "Times New Roman", serif'                                       => 'Georgia',
			'"Iowan Old Style", "Palatino Linotype", Palatino, "Book Antiqua", serif' => 'Palatino',
			'"Times New Roman", Times, serif'                                         => 'Times',
			'Charter, "Bitstream Charter", "Sitka Text", Cambria, serif'              => 'Charter',
			'ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace' => __( 'Monospace', 'lekhana-blogger-pro' ),
		);
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$theme = wp_get_global_settings( array( 'typography', 'fontFamilies' ) );
			foreach ( array( 'theme', 'custom', 'default' ) as $origin ) {
				if ( empty( $theme[ $origin ] ) || ! is_array( $theme[ $origin ] ) ) {
					continue;
				}
				foreach ( $theme[ $origin ] as $font ) {
					if ( ! empty( $font['fontFamily'] ) ) {
						$family = self::clean_font( $font['fontFamily'] );
						/* translators: %s: font name */
						$list[ $family ] = sprintf( __( '%s (theme)', 'lekhana-blogger-pro' ), isset( $font['name'] ) ? $font['name'] : $family );
					}
				}
			}
		}
		foreach ( self::globals()['fonts'] as $f ) {
			/* translators: %s: name of a global font */
			$list[ 'global:' . $f['id'] ] = sprintf( __( 'Global: %s', 'lekhana-blogger-pro' ), $f['name'] );
		}
		return (array) apply_filters( 'lkbp_builder_fonts', $list );
	}

	/* ---------------------------------------------------------------------
	 * Icons (small inline SVG, stroke style, made for this plugin).
	 * ------------------------------------------------------------------- */

	/**
	 * Icon paths: key => SVG inner markup on a 24x24 grid.
	 *
	 * @return array
	 */
	public static function icon_paths() {
		return array(
			'heading'     => '<path d="M6 4v16M18 4v16M6 12h12"/>',
			'text'        => '<path d="M4 6h16M4 10h16M4 14h16M4 18h10"/>',
			'image'       => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 17l-5-5-9 8"/>',
			'button'      => '<rect x="3" y="7" width="18" height="10" rx="5"/><path d="M9 12h6"/>',
			'spacer'      => '<path d="M12 4v16M8 8l4-4 4 4M8 16l4 4 4-4"/>',
			'divider'     => '<path d="M3 12h18"/><path d="M7 7h10M7 17h10" opacity=".4"/>',
			'list'        => '<path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
			'code'        => '<path d="M8 7l-5 5 5 5M16 7l5 5-5 5"/>',
			'search'      => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5"/>',
			'title'       => '<path d="M4 6h16M12 6v13"/>',
			'description' => '<path d="M4 5h16M4 10h16M4 15h12M4 20h8"/>',
			'cover'       => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 14h12M6 10h7"/>',
			'posts'       => '<rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="8" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/><rect x="13" y="13" width="8" height="8" rx="1"/>',
			'star'        => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
			'filter'      => '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
			'pagination'  => '<rect x="2" y="8" width="5" height="8" rx="1"/><rect x="9.5" y="8" width="5" height="8" rx="1"/><rect x="17" y="8" width="5" height="8" rx="1"/>',
			'article'     => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
			'content'     => '<path d="M4 4h16M4 8h16M4 12h16M4 16h16M4 20h10"/>',
			'excerpt'     => '<path d="M4 8h16M4 12h16M4 16h9"/><path d="M4 4h4" opacity=".4"/>',
			'meta'        => '<circle cx="6" cy="12" r="2"/><path d="M11 12h10"/><path d="M11 8h6" opacity=".5"/>',
			'tag'         => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
			'user'        => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
			'breadcrumbs' => '<path d="M3 12h4M10 12h4M17 12h4"/><path d="M7 9l3 3-3 3M14 9l3 3-3 3"/>',
			'toc'         => '<path d="M4 6h2M9 6h11M6 12h2M11 12h9M6 18h2M11 18h9"/>',
			'progress'    => '<rect x="3" y="10" width="18" height="4" rx="2"/><path d="M3 12h11" stroke-width="4"/>',
			'share'       => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/>',
			'related'     => '<rect x="3" y="4" width="7" height="7" rx="1"/><rect x="14" y="4" width="7" height="7" rx="1"/><path d="M3 15h7M3 19h5M14 15h7M14 19h5"/>',
			'arrows'      => '<path d="M9 6l-6 6 6 6M15 6l6 6-6 6"/>',
			'comment'     => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
			'series'      => '<rect x="3" y="4" width="5" height="16" rx="1"/><rect x="10" y="4" width="5" height="16" rx="1"/><rect x="17" y="4" width="4" height="16" rx="1"/>',
			'sidebar'     => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M15 3v18"/>',
			'card'        => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M5 10h14M8 14h8M8 17h5"/>',
			'layout'      => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 9v12"/>',
			'section'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 9h20" opacity=".4"/>',
			'columns'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 4v16"/>',
			'check'       => '<path d="M4 12l5 5L20 6"/>',
			'arrow-right' => '<path d="M4 12h16M14 6l6 6-6 6"/>',
			'chevron'     => '<path d="M9 6l6 6-6 6"/>',
			'heart'       => '<path d="M12 20s-7-4.4-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.6-9 9-9 9z"/>',
			'circle'      => '<circle cx="12" cy="12" r="5"/>',
			'mail'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'phone'       => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
			'link'        => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
			'calendar'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'folder'      => '<path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
			'eye'         => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'home'        => '<path d="M3 11l9-8 9 8M5 9v11h14V9"/>',
			'bookmark'    => '<path d="M6 3h12v18l-6-4-6 4z"/>',
			'info'        => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
			'plus'        => '<path d="M12 5v14M5 12h14"/>',
			'quote'       => '<path d="M7 17c-2 0-3-1.5-3-4 0-3 2-6 5-7M17 17c-2 0-3-1.5-3-4 0-3 2-6 5-7"/>',
			'globe'       => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
			'number'      => '<path d="M9 4L7 20M17 4l-2 16M4 9h16M3 15h16"/>',
		);
	}

	/**
	 * One icon as inline SVG.
	 *
	 * @param string $key   Icon key.
	 * @param int    $size  Pixel size.
	 * @return string
	 */
	public static function icon( $key, $size = 20 ) {
		$paths = self::icon_paths();
		if ( ! isset( $paths[ $key ] ) ) {
			$key = 'circle';
		}
		return '<svg class="lkbb-icon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $key ] . '</svg>';
	}

	/**
	 * Allowed tags for SVG icons (wp_kses).
	 *
	 * @return array
	 */
	public static function svg_kses() {
		$common = array(
			'd'               => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'opacity'         => true,
			'x'               => true,
			'y'               => true,
			'cx'              => true,
			'cy'              => true,
			'r'               => true,
			'rx'              => true,
			'width'           => true,
			'height'          => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		);
		return array(
			'svg'    => array_merge(
				$common,
				array(
					'class'       => true,
					'viewbox'     => true,
					'aria-hidden' => true,
					'focusable'   => true,
				)
			),
			'path'   => $common,
			'rect'   => $common,
			'circle' => $common,
		);
	}

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------- */

	/**
	 * A control definition.
	 *
	 * Types: text, textarea, wysiwyg, code, number, slider, select, choose, color, switch, dims, typography,
	 * background, border, shadow, text_shadow, image, url, repeater, sortable, checklist, query, icon, note.
	 * Common keys: label, default, responsive, css (selector => declaration with {v}; group types use selector => ''),
	 * choices, units, min, max, step, placeholder, help, condition (key => value|array).
	 *
	 * @param string $type  Type.
	 * @param string $label Label.
	 * @param array  $args  More keys.
	 * @return array
	 */
	public static function f( $type, $label, $args = array() ) {
		return array_merge(
			array(
				'type'  => $type,
				'label' => $label,
			),
			$args
		);
	}

	/**
	 * Text alignment control.
	 *
	 * @param string $selector Selector ({w} = the element).
	 * @param bool   $justify  Offer "justify".
	 * @return array
	 */
	private static function align_field( $selector = '{w}', $justify = false ) {
		$choices = array(
			'left'   => __( 'Left', 'lekhana-blogger-pro' ),
			'center' => __( 'Center', 'lekhana-blogger-pro' ),
			'right'  => __( 'Right', 'lekhana-blogger-pro' ),
		);
		if ( $justify ) {
			$choices['justify'] = __( 'Justify', 'lekhana-blogger-pro' );
		}
		return self::f(
			'choose',
			__( 'Alignment', 'lekhana-blogger-pro' ),
			array(
				'choices'    => $choices,
				'responsive' => true,
				'css'        => array( $selector => 'text-align:{v}' ),
			)
		);
	}

	/**
	 * A slider with units.
	 *
	 * @param string $label    Label.
	 * @param array  $css      CSS map.
	 * @param array  $args     More keys.
	 * @return array
	 */
	private static function size_field( $label, $css, $args = array() ) {
		return self::f(
			'slider',
			$label,
			array_merge(
				array(
					'units'      => array( 'px', 'em', 'rem', '%', 'vw', 'vh' ),
					'min'        => 0,
					'max'        => 200,
					'responsive' => true,
					'css'        => $css,
				),
				$args
			)
		);
	}

	/**
	 * Standard "text style" section: color + typography (+ alignment).
	 *
	 * @param string $label    Section label.
	 * @param string $selector Selector of the text.
	 * @param string $prefix   Setting key prefix.
	 * @param bool   $align    Add alignment.
	 * @return array
	 */
	private static function text_style( $label, $selector, $prefix = '', $align = true ) {
		$fields = array();
		if ( $align ) {
			$fields[ $prefix . 'align' ] = self::align_field( '{w}' );
		}
		$fields[ $prefix . 'color' ] = self::f( 'color', __( 'Color', 'lekhana-blogger-pro' ), array( 'css' => array( $selector => 'color:{v}' ) ) );
		$fields[ $prefix . 'typo' ]  = self::f(
			'typography',
			__( 'Typography', 'lekhana-blogger-pro' ),
			array(
				'responsive' => true,
				'css'        => array( $selector => '' ),
			)
		);
		return array(
			'label'  => $label,
			'fields' => $fields,
		);
	}

	/**
	 * Controls shared by every element (the Advanced tab).
	 *
	 * @param string $type section, column or widget.
	 * @return array Sections.
	 */
	public static function advanced_controls( $type = 'widget' ) {
		$box = 'column' === $type ? '{w} > .lkbb-col-inner' : '{w}';
		$out = array(
			array(
				'label'  => __( 'Spacing', 'lekhana-blogger-pro' ),
				'fields' => array(
					'_margin'  => self::f(
						'dims',
						__( 'Margin', 'lekhana-blogger-pro' ),
						array(
							'responsive' => true,
							'units'      => array( 'px', 'em', '%', 'vh' ),
							'allow_neg'  => true,
							'css'        => array( '{w}' => 'margin' ),
						)
					),
					'_padding' => self::f(
						'dims',
						__( 'Padding', 'lekhana-blogger-pro' ),
						array(
							'responsive' => true,
							'units'      => array( 'px', 'em', '%', 'vh' ),
							'css'        => array( $box => 'padding' ),
						)
					),
					'_z'       => self::f(
						'number',
						__( 'Z-index (stacking order)', 'lekhana-blogger-pro' ),
						array(
							'css' => array( '{w}' => 'z-index:{v};position:relative' ),
						)
					),
				),
			),
		);
		if ( 'widget' === $type ) {
			$out[] = array(
				'label'  => __( 'Background and border', 'lekhana-blogger-pro' ),
				'fields' => array(
					'_bg'     => self::f( 'background', __( 'Background', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
					'_border' => self::f( 'border', __( 'Border', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
					'_radius' => self::f(
						'dims',
						__( 'Corner radius', 'lekhana-blogger-pro' ),
						array(
							'units' => array( 'px', '%' ),
							'css'   => array( '{w}' => 'border-radius' ),
						)
					),
					'_shadow' => self::f( 'shadow', __( 'Shadow', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
				),
			);
		}
		$out[] = array(
			'label'  => __( 'Motion', 'lekhana-blogger-pro' ),
			'fields' => array(
				'_anim'       => self::f(
					'select',
					__( 'Entrance animation', 'lekhana-blogger-pro' ),
					array(
						'choices' => array(
							''           => __( 'None', 'lekhana-blogger-pro' ),
							'fade'       => __( 'Fade in', 'lekhana-blogger-pro' ),
							'fade-up'    => __( 'Fade in up', 'lekhana-blogger-pro' ),
							'fade-down'  => __( 'Fade in down', 'lekhana-blogger-pro' ),
							'fade-left'  => __( 'Fade in from left', 'lekhana-blogger-pro' ),
							'fade-right' => __( 'Fade in from right', 'lekhana-blogger-pro' ),
							'zoom'       => __( 'Zoom in', 'lekhana-blogger-pro' ),
							'slide-up'   => __( 'Slide up', 'lekhana-blogger-pro' ),
						),
					)
				),
				'_anim_speed' => self::f(
					'select',
					__( 'Speed', 'lekhana-blogger-pro' ),
					array(
						'choices'   => array(
							'normal' => __( 'Normal', 'lekhana-blogger-pro' ),
							'slow'   => __( 'Slow', 'lekhana-blogger-pro' ),
							'fast'   => __( 'Fast', 'lekhana-blogger-pro' ),
						),
						'default'   => 'normal',
						'condition' => array( '_anim!' => '' ),
					)
				),
				'_anim_delay' => self::f(
					'number',
					__( 'Delay (ms)', 'lekhana-blogger-pro' ),
					array(
						'min'       => 0,
						'max'       => 5000,
						'step'      => 100,
						'condition' => array( '_anim!' => '' ),
					)
				),
			),
		);
		$out[] = array(
			'label'  => __( 'Show on devices', 'lekhana-blogger-pro' ),
			'fields' => array(
				'_hide_desktop' => self::f( 'switch', __( 'Hide on desktop', 'lekhana-blogger-pro' ) ),
				'_hide_tablet'  => self::f( 'switch', __( 'Hide on tablet', 'lekhana-blogger-pro' ) ),
				'_hide_mobile'  => self::f( 'switch', __( 'Hide on mobile', 'lekhana-blogger-pro' ) ),
				'_hide_note'    => self::f( 'note', '', array( 'help' => __( 'Hidden parts show faded in the editor so you can still select them.', 'lekhana-blogger-pro' ) ) ),
			),
		);
		$out[] = array(
			'label'  => __( 'Attributes and custom CSS', 'lekhana-blogger-pro' ),
			'fields' => array(
				'_title'   => self::f( 'text', __( 'Name in the navigator', 'lekhana-blogger-pro' ) ),
				'_css_id'  => self::f( 'text', __( 'CSS ID', 'lekhana-blogger-pro' ), array( 'placeholder' => 'my-id' ) ),
				'_classes' => self::f( 'text', __( 'CSS classes', 'lekhana-blogger-pro' ), array( 'placeholder' => 'class-one class-two' ) ),
				'_css'     => self::f(
					'code',
					__( 'Custom CSS', 'lekhana-blogger-pro' ),
					array(
						'lang' => 'css',
						'help' => __( 'Use "selector" for this element, for example: selector a { color: red; }', 'lekhana-blogger-pro' ),
					)
				),
			),
		);
		return $out;
	}

	/**
	 * Section controls.
	 *
	 * @return array Tabs.
	 */
	public static function section_controls() {
		return array(
			'content' => array(
				array(
					'label'  => __( 'Layout', 'lekhana-blogger-pro' ),
					'fields' => array(
						'layout'        => self::f(
							'choose',
							__( 'Width', 'lekhana-blogger-pro' ),
							array(
								'choices' => array(
									'boxed' => __( 'Boxed', 'lekhana-blogger-pro' ),
									'full'  => __( 'Full width', 'lekhana-blogger-pro' ),
								),
								'default' => 'boxed',
							)
						),
						'content_width' => self::size_field(
							__( 'Content width', 'lekhana-blogger-pro' ),
							array( '{w} > .lkbb-container' => 'max-width:{v}' ),
							array(
								'units' => array( 'px', '%', 'vw' ),
								'max'   => 1920,
								'help'  => __( 'Empty = the template width.', 'lekhana-blogger-pro' ),
							)
						),
						'full_content'  => self::f(
							'switch',
							__( 'Stretch the columns too', 'lekhana-blogger-pro' ),
							array(
								'condition' => array( 'layout' => 'full' ),
								'help'      => __( 'Off: the background is full width and the content stays boxed.', 'lekhana-blogger-pro' ),
							)
						),
						'gap'           => self::size_field(
							__( 'Space between columns', 'lekhana-blogger-pro' ),
							array( '{w}' => '--lkbb-gap:{v}' ),
							array(
								'units' => array( 'px', 'em' ),
								'max'   => 120,
							)
						),
						'min_height'    => self::size_field(
							__( 'Minimum height', 'lekhana-blogger-pro' ),
							array( '{w} > .lkbb-container > .lkbb-row' => 'min-height:{v}' ),
							array(
								'units' => array( 'px', 'vh', 'em' ),
								'max'   => 1200,
							)
						),
						'valign'        => self::f(
							'choose',
							__( 'Vertical alignment', 'lekhana-blogger-pro' ),
							array(
								'choices'    => array(
									'stretch'    => __( 'Stretch', 'lekhana-blogger-pro' ),
									'flex-start' => __( 'Top', 'lekhana-blogger-pro' ),
									'center'     => __( 'Middle', 'lekhana-blogger-pro' ),
									'flex-end'   => __( 'Bottom', 'lekhana-blogger-pro' ),
								),
								'responsive' => true,
								'css'        => array( '{w} > .lkbb-container > .lkbb-row' => 'align-items:{v}' ),
							)
						),
						'stack'         => self::f(
							'select',
							__( 'Columns on small screens', 'lekhana-blogger-pro' ),
							array(
								'choices' => array(
									'mobile'  => __( 'Stack on mobile', 'lekhana-blogger-pro' ),
									'tablet'  => __( 'Stack on tablet and mobile', 'lekhana-blogger-pro' ),
									'never'   => __( 'Never stack', 'lekhana-blogger-pro' ),
								),
								'default' => 'mobile',
							)
						),
						'reverse'       => self::f( 'switch', __( 'Reverse the column order when stacked', 'lekhana-blogger-pro' ) ),
						'tag'           => self::f(
							'select',
							__( 'HTML tag', 'lekhana-blogger-pro' ),
							array(
								'choices' => array(
									'section' => 'section',
									'div'     => 'div',
									'header'  => 'header',
									'footer'  => 'footer',
									'aside'   => 'aside',
									'article' => 'article',
									'nav'     => 'nav',
								),
								'default' => 'section',
							)
						),
					),
				),
			),
			'style'   => array(
				array(
					'label'  => __( 'Background', 'lekhana-blogger-pro' ),
					'fields' => array(
						'bg' => self::f( 'background', __( 'Background', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
					),
				),
				array(
					'label'  => __( 'Background overlay', 'lekhana-blogger-pro' ),
					'fields' => array(
						'overlay'         => self::f( 'background', __( 'Overlay', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} > .lkbb-overlay' => '' ) ) ),
						'overlay_opacity' => self::f(
							'slider',
							__( 'Overlay opacity', 'lekhana-blogger-pro' ),
							array(
								'units' => array( '' ),
								'min'   => 0,
								'max'   => 1,
								'step'  => 0.05,
								'css'   => array( '{w} > .lkbb-overlay' => 'opacity:{v}' ),
							)
						),
					),
				),
				array(
					'label'  => __( 'Border and shadow', 'lekhana-blogger-pro' ),
					'fields' => array(
						'border' => self::f( 'border', __( 'Border', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
						'radius' => self::f(
							'dims',
							__( 'Corner radius', 'lekhana-blogger-pro' ),
							array(
								'units' => array( 'px', '%' ),
								'css'   => array( '{w}, {w} > .lkbb-overlay' => 'border-radius' ),
							)
						),
						'shadow' => self::f( 'shadow', __( 'Shadow', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
					),
				),
				array(
					'label'  => __( 'Text', 'lekhana-blogger-pro' ),
					'fields' => array(
						'text_color'    => self::f( 'color', __( 'Text color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => 'color:{v}' ) ) ),
						'heading_color' => self::f( 'color', __( 'Heading color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} :is(h1,h2,h3,h4,h5,h6)' => 'color:{v}' ) ) ),
						'link_color'    => self::f( 'color', __( 'Link color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} a:not(.lkbb-button)' => 'color:{v}' ) ) ),
					),
				),
			),
		);
	}

	/**
	 * Column controls.
	 *
	 * @return array Tabs.
	 */
	public static function column_controls() {
		return array(
			'content' => array(
				array(
					'label'  => __( 'Layout', 'lekhana-blogger-pro' ),
					'fields' => array(
						'width'      => self::f(
							'slider',
							__( 'Column width', 'lekhana-blogger-pro' ),
							array(
								'units'      => array( '%' ),
								'min'        => 5,
								'max'        => 100,
								'responsive' => true,
								'css'        => array( '{w}' => 'width:{v}' ),
								'help'       => __( 'Tip: drag the edge of a column in the preview.', 'lekhana-blogger-pro' ),
							)
						),
						'valign'     => self::f(
							'choose',
							__( 'Vertical alignment', 'lekhana-blogger-pro' ),
							array(
								'choices'    => array(
									'flex-start'    => __( 'Top', 'lekhana-blogger-pro' ),
									'center'        => __( 'Middle', 'lekhana-blogger-pro' ),
									'flex-end'      => __( 'Bottom', 'lekhana-blogger-pro' ),
									'space-between' => __( 'Spread', 'lekhana-blogger-pro' ),
								),
								'responsive' => true,
								'css'        => array( '{w} > .lkbb-col-inner' => 'justify-content:{v}' ),
							)
						),
						'halign'     => self::f(
							'choose',
							__( 'Text alignment', 'lekhana-blogger-pro' ),
							array(
								'choices'    => array(
									'left'   => __( 'Left', 'lekhana-blogger-pro' ),
									'center' => __( 'Center', 'lekhana-blogger-pro' ),
									'right'  => __( 'Right', 'lekhana-blogger-pro' ),
								),
								'responsive' => true,
								'css'        => array( '{w} > .lkbb-col-inner' => 'text-align:{v}' ),
							)
						),
						'widget_gap' => self::size_field(
							__( 'Space between widgets', 'lekhana-blogger-pro' ),
							array( '{w} > .lkbb-col-inner' => 'gap:{v}' ),
							array(
								'units' => array( 'px', 'em' ),
								'max'   => 120,
							)
						),
						'order'      => self::f(
							'number',
							__( 'Order when stacked', 'lekhana-blogger-pro' ),
							array(
								'responsive' => true,
								'min'        => -10,
								'max'        => 10,
								'css'        => array( '{w}' => 'order:{v}' ),
							)
						),
						'sticky'     => self::f( 'switch', __( 'Sticky while scrolling (sidebars)', 'lekhana-blogger-pro' ) ),
					),
				),
			),
			'style'   => array(
				array(
					'label'  => __( 'Background', 'lekhana-blogger-pro' ),
					'fields' => array(
						'bg' => self::f( 'background', __( 'Background', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} > .lkbb-col-inner' => '' ) ) ),
					),
				),
				array(
					'label'  => __( 'Border and shadow', 'lekhana-blogger-pro' ),
					'fields' => array(
						'border' => self::f( 'border', __( 'Border', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} > .lkbb-col-inner' => '' ) ) ),
						'radius' => self::f(
							'dims',
							__( 'Corner radius', 'lekhana-blogger-pro' ),
							array(
								'units' => array( 'px', '%' ),
								'css'   => array( '{w} > .lkbb-col-inner' => 'border-radius' ),
							)
						),
						'shadow' => self::f( 'shadow', __( 'Shadow', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} > .lkbb-col-inner' => '' ) ) ),
					),
				),
				array(
					'label'  => __( 'Text', 'lekhana-blogger-pro' ),
					'fields' => array(
						'text_color' => self::f( 'color', __( 'Text color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => 'color:{v}' ) ) ),
						'link_color' => self::f( 'color', __( 'Link color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} a:not(.lkbb-button)' => 'color:{v}' ) ) ),
					),
				),
			),
		);
	}

	/**
	 * Template settings (the whole page or card).
	 *
	 * @param string $kind Template kind.
	 * @return array Tabs.
	 */
	public static function page_controls( $kind = 'archive' ) {
		$layout = array(
			'width'   => self::size_field(
				__( 'Content width', 'lekhana-blogger-pro' ),
				array( '{w}' => '--lkbb-boxed:{v}' ),
				array(
					'units'   => array( 'px', '%', 'vw' ),
					'max'     => 1920,
					'help'    => __( 'Width of boxed sections.', 'lekhana-blogger-pro' ),
					'default' => 'card' === $kind ? '' : '1200px',
				)
			),
			'padding' => self::f(
				'dims',
				__( 'Padding', 'lekhana-blogger-pro' ),
				array(
					'responsive' => true,
					'units'      => array( 'px', 'em', '%' ),
					'css'        => array( '{w}' => 'padding' ),
				)
			),
			'gap'     => self::size_field(
				__( 'Default space between columns', 'lekhana-blogger-pro' ),
				array( '{w}' => '--lkbb-gap:{v}' ),
				array(
					'units' => array( 'px', 'em' ),
					'max'   => 120,
				)
			),
		);
		if ( 'card' === $kind ) {
			$layout['link_card'] = self::f( 'switch', __( 'Make the whole card a link to the post', 'lekhana-blogger-pro' ), array( 'default' => true ) );
			$layout['hover']     = self::f(
				'select',
				__( 'Hover effect', 'lekhana-blogger-pro' ),
				array(
					'choices' => array(
						''       => __( 'None', 'lekhana-blogger-pro' ),
						'lift'   => __( 'Lift', 'lekhana-blogger-pro' ),
						'zoom'   => __( 'Zoom the image', 'lekhana-blogger-pro' ),
						'shadow' => __( 'Deeper shadow', 'lekhana-blogger-pro' ),
					),
					'default' => 'lift',
				)
			);
		}
		$content = array(
			array(
				'label'  => __( 'Layout', 'lekhana-blogger-pro' ),
				'fields' => $layout,
			),
		);
		if ( 'card' === $kind ) {
			// Options of the card parts (meta items, excerpt length, read more…); empty = the list's design.
			$content = array_merge( $content, self::design_sections( 'content' ) );
		}
		return array(
			'content' => $content,
			'style'   => array(
				array(
					'label'  => __( 'Background and border', 'lekhana-blogger-pro' ),
					'fields' => array(
						'bg'     => self::f( 'background', __( 'Background', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
						'border' => self::f( 'border', __( 'Border', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
						'radius' => self::f(
							'dims',
							__( 'Corner radius', 'lekhana-blogger-pro' ),
							array(
								'units' => array( 'px', '%' ),
								'css'   => array( '{w}' => 'border-radius' ),
							)
						),
						'shadow' => self::f( 'shadow', __( 'Shadow', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => '' ) ) ),
					),
				),
				array(
					'label'  => __( 'Text', 'lekhana-blogger-pro' ),
					'fields' => array(
						'typo'          => self::f(
							'typography',
							__( 'Body text', 'lekhana-blogger-pro' ),
							array(
								'responsive' => true,
								'css'        => array( '{w}' => '' ),
							)
						),
						'text_color'    => self::f( 'color', __( 'Text color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w}' => 'color:{v}' ) ) ),
						'heading_typo'  => self::f( 'typography', __( 'Headings', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} :is(h1,h2,h3,h4,h5,h6)' => '' ) ) ),
						'heading_color' => self::f( 'color', __( 'Heading color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} :is(h1,h2,h3,h4,h5,h6)' => 'color:{v}' ) ) ),
						'link_color'    => self::f( 'color', __( 'Link color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} a:not(.lkbb-button)' => 'color:{v}' ) ) ),
						'link_hover'    => self::f( 'color', __( 'Link hover color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} a:not(.lkbb-button):hover' => 'color:{v}' ) ) ),
					),
				),
				array(
					'label'  => __( 'Custom CSS', 'lekhana-blogger-pro' ),
					'fields' => array(
						'_css' => self::f(
							'code',
							__( 'Custom CSS', 'lekhana-blogger-pro' ),
							array(
								'lang' => 'css',
								'help' => __( 'Use "selector" for the whole template.', 'lekhana-blogger-pro' ),
							)
						),
					),
				),
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * Widget registry.
	 * ------------------------------------------------------------------- */

	/**
	 * Widget categories.
	 *
	 * @return array key => label
	 */
	public static function categories() {
		return (array) apply_filters(
			'lkbp_builder_categories',
			array(
				'layout'  => __( 'Layout', 'lekhana-blogger-pro' ),
				'basic'   => __( 'Basic', 'lekhana-blogger-pro' ),
				'archive' => __( 'Blog and archive', 'lekhana-blogger-pro' ),
				'article' => __( 'Article', 'lekhana-blogger-pro' ),
				'card'    => __( 'Card parts', 'lekhana-blogger-pro' ),
				'more'    => __( 'More', 'lekhana-blogger-pro' ),
			)
		);
	}

	/**
	 * All widgets (filter "lkbp_builder_widgets").
	 *
	 * @return array
	 */
	public static function widgets() {
		if ( null !== self::$widgets ) {
			return self::$widgets;
		}
		$all  = array( 'archive', 'single', 'card' );
		$page = array( 'archive', 'single' );
		$hd   = array(
			'h1'  => 'H1',
			'h2'  => 'H2',
			'h3'  => 'H3',
			'h4'  => 'H4',
			'h5'  => 'H5',
			'h6'  => 'H6',
			'p'   => 'p',
			'div' => 'div',
		);
		$w    = array();

		$w['heading'] = array(
			'label'    => __( 'Heading', 'lekhana-blogger-pro' ),
			'icon'     => 'heading',
			'cat'      => 'basic',
			'kinds'    => $all,
			'inline'   => 'text',
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Heading', 'lekhana-blogger-pro' ),
						'fields' => array(
							'text' => self::f( 'textarea', __( 'Text', 'lekhana-blogger-pro' ), array( 'default' => __( 'Add your heading here', 'lekhana-blogger-pro' ) ) ),
							'link' => self::f( 'url', __( 'Link', 'lekhana-blogger-pro' ) ),
							'tag'  => self::f(
								'select',
								__( 'HTML tag', 'lekhana-blogger-pro' ),
								array(
									'choices' => $hd,
									'default' => 'h2',
								)
							),
						),
					),
				),
				'style'   => array(
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-heading' ),
					array(
						'label'  => __( 'Effects', 'lekhana-blogger-pro' ),
						'fields' => array(
							'shadow' => self::f( 'text_shadow', __( 'Text shadow', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-heading' => '' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_heading' ),
		);

		$w['text'] = array(
			'label'    => __( 'Text editor', 'lekhana-blogger-pro' ),
			'icon'     => 'text',
			'cat'      => 'basic',
			'kinds'    => $all,
			'inline'   => 'html',
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Text', 'lekhana-blogger-pro' ),
						'fields' => array(
							'html' => self::f( 'wysiwyg', __( 'Text', 'lekhana-blogger-pro' ), array( 'default' => '<p>' . __( 'Click here to write. You can make words bold or italic, add links and lists.', 'lekhana-blogger-pro' ) . '</p>' ) ),
						),
					),
				),
				'style'   => array(
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-text' ),
					array(
						'label'  => __( 'Columns', 'lekhana-blogger-pro' ),
						'fields' => array(
							'columns'    => self::f(
								'number',
								__( 'Text columns', 'lekhana-blogger-pro' ),
								array(
									'min'        => 1,
									'max'        => 4,
									'responsive' => true,
									'css'        => array( '{w} .lkbb-text' => 'columns:{v}' ),
								)
							),
							'link_color' => self::f( 'color', __( 'Link color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-text a' => 'color:{v}' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_text' ),
		);

		$w['image'] = array(
			'label'    => __( 'Image', 'lekhana-blogger-pro' ),
			'icon'     => 'image',
			'cat'      => 'basic',
			'kinds'    => $all,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Image', 'lekhana-blogger-pro' ),
						'fields' => array(
							'image'   => self::f( 'image', __( 'Choose image', 'lekhana-blogger-pro' ) ),
							'size'    => self::f(
								'select',
								__( 'Image size', 'lekhana-blogger-pro' ),
								array(
									'choices' => self::image_sizes(),
									'default' => 'large',
								)
							),
							'alt'     => self::f( 'text', __( 'Alternative text', 'lekhana-blogger-pro' ), array( 'help' => __( 'Empty = the text saved with the image.', 'lekhana-blogger-pro' ) ) ),
							'caption' => self::f( 'text', __( 'Caption', 'lekhana-blogger-pro' ) ),
							'link'    => self::f( 'url', __( 'Link', 'lekhana-blogger-pro' ) ),
							'align'   => self::f(
								'choose',
								__( 'Alignment', 'lekhana-blogger-pro' ),
								array(
									'choices'    => array(
										'left'   => __( 'Left', 'lekhana-blogger-pro' ),
										'center' => __( 'Center', 'lekhana-blogger-pro' ),
										'right'  => __( 'Right', 'lekhana-blogger-pro' ),
									),
									'responsive' => true,
									'css'        => array( '{w}' => 'text-align:{v}' ),
								)
							),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Image', 'lekhana-blogger-pro' ),
						'fields' => array(
							'width'      => self::size_field( __( 'Width', 'lekhana-blogger-pro' ), array( '{w} img' => 'width:{v}' ), array( 'max' => 1200 ) ),
							'max_width'  => self::size_field( __( 'Maximum width', 'lekhana-blogger-pro' ), array( '{w} img' => 'max-width:{v}' ), array( 'max' => 1200 ) ),
							'height'     => self::size_field( __( 'Height', 'lekhana-blogger-pro' ), array( '{w} img' => 'height:{v}' ), array( 'units' => array( 'px', 'vh', 'em' ), 'max' => 1000 ) ),
							'fit'        => self::f(
								'select',
								__( 'Fit', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										''        => __( 'Default', 'lekhana-blogger-pro' ),
										'cover'   => __( 'Fill (crop)', 'lekhana-blogger-pro' ),
										'contain' => __( 'Fit inside', 'lekhana-blogger-pro' ),
									),
									'css'     => array( '{w} img' => 'object-fit:{v}' ),
								)
							),
							'img_radius' => self::f(
								'dims',
								__( 'Corner radius', 'lekhana-blogger-pro' ),
								array(
									'units' => array( 'px', '%' ),
									'css'   => array( '{w} img' => 'border-radius' ),
								)
							),
							'img_border' => self::f( 'border', __( 'Border', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} img' => '' ) ) ),
							'img_shadow' => self::f( 'shadow', __( 'Shadow', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} img' => '' ) ) ),
							'opacity'    => self::f(
								'slider',
								__( 'Opacity', 'lekhana-blogger-pro' ),
								array(
									'units' => array( '' ),
									'min'   => 0,
									'max'   => 1,
									'step'  => 0.05,
									'css'   => array( '{w} img' => 'opacity:{v}' ),
								)
							),
							'hover_zoom' => self::f( 'switch', __( 'Zoom a little on hover', 'lekhana-blogger-pro' ) ),
						),
					),
					self::text_style( __( 'Caption', 'lekhana-blogger-pro' ), '{w} figcaption', 'cap_', false ),
				),
			),
			'render'   => array( __CLASS__, 'w_image' ),
		);

		$w['button'] = array(
			'label'    => __( 'Button', 'lekhana-blogger-pro' ),
			'icon'     => 'button',
			'cat'      => 'basic',
			'kinds'    => $all,
			'inline'   => 'text',
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Button', 'lekhana-blogger-pro' ),
						'fields' => array(
							'text'     => self::f( 'text', __( 'Text', 'lekhana-blogger-pro' ), array( 'default' => __( 'Click here', 'lekhana-blogger-pro' ) ) ),
							'link'     => self::f(
								'url',
								__( 'Link', 'lekhana-blogger-pro' ),
								array(
									'dynamic' => array(
										'post'    => __( 'The post (cards and articles)', 'lekhana-blogger-pro' ),
										'archive' => __( 'This archive', 'lekhana-blogger-pro' ),
										'home'    => __( 'Blog page', 'lekhana-blogger-pro' ),
									),
								)
							),
							'icon'     => self::f( 'icon', __( 'Icon', 'lekhana-blogger-pro' ) ),
							'icon_pos' => self::f(
								'choose',
								__( 'Icon position', 'lekhana-blogger-pro' ),
								array(
									'choices'   => array(
										'after'  => __( 'After', 'lekhana-blogger-pro' ),
										'before' => __( 'Before', 'lekhana-blogger-pro' ),
									),
									'default'   => 'after',
									'condition' => array( 'icon!' => '' ),
								)
							),
							'size'     => self::f(
								'select',
								__( 'Size', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'sm' => __( 'Small', 'lekhana-blogger-pro' ),
										'md' => __( 'Medium', 'lekhana-blogger-pro' ),
										'lg' => __( 'Large', 'lekhana-blogger-pro' ),
									),
									'default' => 'md',
								)
							),
							'align'    => self::f(
								'choose',
								__( 'Alignment', 'lekhana-blogger-pro' ),
								array(
									'choices'    => array(
										'left'    => __( 'Left', 'lekhana-blogger-pro' ),
										'center'  => __( 'Center', 'lekhana-blogger-pro' ),
										'right'   => __( 'Right', 'lekhana-blogger-pro' ),
										'justify' => __( 'Full width', 'lekhana-blogger-pro' ),
									),
									'responsive' => true,
								)
							),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Button', 'lekhana-blogger-pro' ),
						'fields' => array(
							'typo'        => self::f(
								'typography',
								__( 'Typography', 'lekhana-blogger-pro' ),
								array(
									'responsive' => true,
									'css'        => array( '{w} .lkbb-button' => '' ),
								)
							),
							'color'       => self::f( 'color', __( 'Text color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-button' => 'color:{v}' ) ) ),
							'bg_color'    => self::f( 'color', __( 'Background color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-button' => 'background-color:{v}' ) ) ),
							'hover_color' => self::f( 'color', __( 'Text color on hover', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-button:hover' => 'color:{v}' ) ) ),
							'hover_bg'    => self::f( 'color', __( 'Background on hover', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-button:hover' => 'background-color:{v}' ) ) ),
							'btn_border'  => self::f( 'border', __( 'Border', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-button' => '' ) ) ),
							'btn_radius'  => self::f(
								'dims',
								__( 'Corner radius', 'lekhana-blogger-pro' ),
								array(
									'units' => array( 'px', '%', 'em' ),
									'css'   => array( '{w} .lkbb-button' => 'border-radius' ),
								)
							),
							'btn_padding' => self::f(
								'dims',
								__( 'Padding', 'lekhana-blogger-pro' ),
								array(
									'responsive' => true,
									'units'      => array( 'px', 'em' ),
									'css'        => array( '{w} .lkbb-button' => 'padding' ),
								)
							),
							'btn_shadow'  => self::f( 'shadow', __( 'Shadow', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-button' => '' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_button' ),
		);

		$w['spacer'] = array(
			'label'    => __( 'Spacer', 'lekhana-blogger-pro' ),
			'icon'     => 'spacer',
			'cat'      => 'basic',
			'kinds'    => $all,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Space', 'lekhana-blogger-pro' ),
						'fields' => array(
							'height' => self::size_field(
								__( 'Height', 'lekhana-blogger-pro' ),
								array( '{w} .lkbb-spacer' => 'height:{v}' ),
								array(
									'units'   => array( 'px', 'em', 'vh' ),
									'max'     => 400,
									'default' => '40px',
								)
							),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_spacer' ),
		);

		$w['divider'] = array(
			'label'    => __( 'Divider', 'lekhana-blogger-pro' ),
			'icon'     => 'divider',
			'cat'      => 'basic',
			'kinds'    => $all,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Divider', 'lekhana-blogger-pro' ),
						'fields' => array(
							'style' => self::f(
								'select',
								__( 'Style', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'solid'  => __( 'Solid', 'lekhana-blogger-pro' ),
										'dashed' => __( 'Dashed', 'lekhana-blogger-pro' ),
										'dotted' => __( 'Dotted', 'lekhana-blogger-pro' ),
										'double' => __( 'Double', 'lekhana-blogger-pro' ),
									),
									'default' => 'solid',
									'css'     => array( '{w} .lkbb-divider__line' => 'border-top-style:{v}' ),
								)
							),
							'text'  => self::f( 'text', __( 'Text in the middle (optional)', 'lekhana-blogger-pro' ) ),
							'width' => self::size_field( __( 'Width', 'lekhana-blogger-pro' ), array( '{w} .lkbb-divider' => 'width:{v}' ), array( 'units' => array( '%', 'px' ), 'max' => 100 ) ),
							'align' => self::f(
								'choose',
								__( 'Alignment', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'left'   => __( 'Left', 'lekhana-blogger-pro' ),
										'center' => __( 'Center', 'lekhana-blogger-pro' ),
										'right'  => __( 'Right', 'lekhana-blogger-pro' ),
									),
									'default' => 'center',
								)
							),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Line', 'lekhana-blogger-pro' ),
						'fields' => array(
							'color'  => self::f(
								'color',
								__( 'Color', 'lekhana-blogger-pro' ),
								array(
									'default' => '#d9dce3',
									'css'     => array( '{w} .lkbb-divider__line' => 'border-top-color:{v}' ),
								)
							),
							'weight' => self::f(
								'slider',
								__( 'Thickness', 'lekhana-blogger-pro' ),
								array(
									'units'   => array( 'px' ),
									'min'     => 1,
									'max'     => 20,
									'default' => '1px',
									'css'     => array( '{w} .lkbb-divider__line' => 'border-top-width:{v}' ),
								)
							),
							'gap'    => self::size_field( __( 'Space above and below', 'lekhana-blogger-pro' ), array( '{w} .lkbb-divider' => 'padding-block:{v}' ), array( 'units' => array( 'px', 'em' ), 'max' => 100, 'default' => '12px' ) ),
						),
					),
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-divider__text', 'text_', false ),
				),
			),
			'render'   => array( __CLASS__, 'w_divider' ),
		);

		$w['icon_list'] = array(
			'label'    => __( 'Icon list', 'lekhana-blogger-pro' ),
			'icon'     => 'list',
			'cat'      => 'basic',
			'kinds'    => $all,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Items', 'lekhana-blogger-pro' ),
						'fields' => array(
							'items'  => self::f(
								'repeater',
								__( 'Items', 'lekhana-blogger-pro' ),
								array(
									'title_field' => 'text',
									'fields'      => array(
										'text' => self::f( 'text', __( 'Text', 'lekhana-blogger-pro' ) ),
										'icon' => self::f( 'icon', __( 'Icon', 'lekhana-blogger-pro' ), array( 'default' => 'check' ) ),
										'link' => self::f( 'url', __( 'Link', 'lekhana-blogger-pro' ) ),
									),
									'default'     => array(
										array(
											'text' => __( 'First item', 'lekhana-blogger-pro' ),
											'icon' => 'check',
										),
										array(
											'text' => __( 'Second item', 'lekhana-blogger-pro' ),
											'icon' => 'check',
										),
										array(
											'text' => __( 'Third item', 'lekhana-blogger-pro' ),
											'icon' => 'check',
										),
									),
								)
							),
							'layout' => self::f(
								'choose',
								__( 'Layout', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'block'  => __( 'Below each other', 'lekhana-blogger-pro' ),
										'inline' => __( 'In a row', 'lekhana-blogger-pro' ),
									),
									'default' => 'block',
								)
							),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'List', 'lekhana-blogger-pro' ),
						'fields' => array(
							'gap'        => self::size_field( __( 'Space between items', 'lekhana-blogger-pro' ), array( '{w} .lkbb-icon-list' => 'gap:{v}' ), array( 'units' => array( 'px', 'em' ), 'max' => 60 ) ),
							'icon_color' => self::f(
								'color',
								__( 'Icon color', 'lekhana-blogger-pro' ),
								array(
									'default' => 'global:primary',
									'css'     => array( '{w} .lkbb-icon-list .lkbb-icon' => 'color:{v}' ),
								)
							),
							'icon_size'  => self::f(
								'slider',
								__( 'Icon size', 'lekhana-blogger-pro' ),
								array(
									'units' => array( 'px' ),
									'min'   => 8,
									'max'   => 64,
									'css'   => array( '{w} .lkbb-icon-list .lkbb-icon' => 'width:{v};height:{v}' ),
								)
							),
							'divider'    => self::f( 'switch', __( 'Line between items', 'lekhana-blogger-pro' ) ),
						),
					),
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-icon-list__text', 'text_' ),
				),
			),
			'render'   => array( __CLASS__, 'w_icon_list' ),
		);

		$w['html'] = array(
			'label'    => __( 'HTML or shortcode', 'lekhana-blogger-pro' ),
			'icon'     => 'code',
			'cat'      => 'basic',
			'kinds'    => $all,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Code', 'lekhana-blogger-pro' ),
						'fields' => array(
							'code' => self::f(
								'code',
								__( 'HTML or shortcode', 'lekhana-blogger-pro' ),
								array(
									'lang' => 'html',
									'help' => __( 'Shortcodes like [gallery] work here. Scripts are only kept for administrators.', 'lekhana-blogger-pro' ),
								)
							),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_html' ),
		);

		$w['search_form'] = array(
			'label'    => __( 'Search box', 'lekhana-blogger-pro' ),
			'icon'     => 'search',
			'cat'      => 'basic',
			'kinds'    => $page,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Search', 'lekhana-blogger-pro' ),
						'fields' => array(
							'placeholder' => self::f( 'text', __( 'Placeholder', 'lekhana-blogger-pro' ), array( 'default' => __( 'Search articles…', 'lekhana-blogger-pro' ) ) ),
							'button'      => self::f( 'text', __( 'Button text', 'lekhana-blogger-pro' ), array( 'default' => __( 'Search', 'lekhana-blogger-pro' ) ) ),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Box', 'lekhana-blogger-pro' ),
						'fields' => array(
							'radius'   => self::f( 'slider', __( 'Corner radius', 'lekhana-blogger-pro' ), array( 'units' => array( 'px' ), 'max' => 40, 'css' => array( '{w} .lkbb-search' => '--lkbb-r:{v}' ) ) ),
							'btn_bg'   => self::f( 'color', __( 'Button color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-search button' => 'background-color:{v}' ) ) ),
							'btn_text' => self::f( 'color', __( 'Button text color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-search button' => 'color:{v}' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_search_form' ),
		);

		// Archive widgets.
		$w['archive_title'] = array(
			'label'    => __( 'Archive title', 'lekhana-blogger-pro' ),
			'icon'     => 'title',
			'cat'      => 'archive',
			'kinds'    => array( 'archive' ),
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Title', 'lekhana-blogger-pro' ),
						'fields' => array(
							'prefix'    => self::f( 'switch', __( 'Show the "Category:" prefix', 'lekhana-blogger-pro' ) ),
							'blog_text' => self::f( 'text', __( 'Title on the blog page', 'lekhana-blogger-pro' ), array( 'placeholder' => __( 'Blog', 'lekhana-blogger-pro' ) ) ),
							'tag'       => self::f(
								'select',
								__( 'HTML tag', 'lekhana-blogger-pro' ),
								array(
									'choices' => $hd,
									'default' => 'h1',
								)
							),
						),
					),
				),
				'style'   => array( self::text_style( __( 'Title', 'lekhana-blogger-pro' ), '{w} .lkbb-archive-title' ) ),
			),
			'render'   => array( __CLASS__, 'w_archive_title' ),
		);

		$w['archive_description'] = array(
			'label'    => __( 'Archive description', 'lekhana-blogger-pro' ),
			'icon'     => 'description',
			'cat'      => 'archive',
			'kinds'    => array( 'archive' ),
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Description', 'lekhana-blogger-pro' ),
						'fields' => array(
							'fallback' => self::f( 'textarea', __( 'Text when there is no description', 'lekhana-blogger-pro' ) ),
						),
					),
				),
				'style'   => array( self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-archive-desc' ) ),
			),
			'render'   => array( __CLASS__, 'w_archive_description' ),
		);

		$w['archive_header'] = array(
			'label'    => __( 'Category cover', 'lekhana-blogger-pro' ),
			'icon'     => 'cover',
			'cat'      => 'archive',
			'kinds'    => array( 'archive' ),
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Cover', 'lekhana-blogger-pro' ),
						'fields' => array(
							'image'      => self::f( 'image', __( 'Fallback image', 'lekhana-blogger-pro' ), array( 'help' => __( 'Used when the category has no cover image of its own.', 'lekhana-blogger-pro' ) ) ),
							'show_desc'  => self::f( 'switch', __( 'Show the description', 'lekhana-blogger-pro' ), array( 'default' => true ) ),
							'show_count' => self::f( 'switch', __( 'Show the number of articles', 'lekhana-blogger-pro' ), array( 'default' => true ) ),
							'use_color'  => self::f( 'switch', __( 'Use the category color as background', 'lekhana-blogger-pro' ), array( 'default' => true ) ),
							'align'      => self::align_field( '{w} .lkbb-cover' ),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Cover', 'lekhana-blogger-pro' ),
						'fields' => array(
							'height'  => self::size_field( __( 'Minimum height', 'lekhana-blogger-pro' ), array( '{w} .lkbb-cover' => 'min-height:{v}' ), array( 'units' => array( 'px', 'vh' ), 'max' => 900, 'default' => '280px' ) ),
							'overlay' => self::f(
								'color',
								__( 'Overlay color', 'lekhana-blogger-pro' ),
								array(
									'default' => 'rgba(17,24,39,0.55)',
									'css'     => array( '{w} .lkbb-cover::before' => 'background:{v}' ),
								)
							),
							'radius'  => self::f( 'slider', __( 'Corner radius', 'lekhana-blogger-pro' ), array( 'units' => array( 'px' ), 'max' => 60, 'css' => array( '{w} .lkbb-cover' => 'border-radius:{v}' ) ) ),
							'padding' => self::f( 'dims', __( 'Padding', 'lekhana-blogger-pro' ), array( 'responsive' => true, 'units' => array( 'px', 'em' ), 'css' => array( '{w} .lkbb-cover' => 'padding' ) ) ),
						),
					),
					self::text_style( __( 'Title', 'lekhana-blogger-pro' ), '{w} .lkbb-cover__title', 'title_', false ),
					self::text_style( __( 'Description', 'lekhana-blogger-pro' ), '{w} .lkbb-cover__desc', 'desc_', false ),
				),
			),
			'render'   => array( __CLASS__, 'w_archive_header' ),
		);

		$w['posts'] = array(
			'label'    => __( 'Posts', 'lekhana-blogger-pro' ),
			'icon'     => 'posts',
			'cat'      => 'archive',
			'kinds'    => $page,
			'controls' => array(
				'content' => array_merge(
					array(
						self::posts_layout_section( 'current' ),
						self::query_section( 'current' ),
					),
					self::design_sections( 'content' )
				),
				'style'   => self::design_sections( 'style' ),
			),
			'render'   => array( __CLASS__, 'w_posts' ),
		);

		$w['featured_posts'] = array(
			'label'    => __( 'Featured posts', 'lekhana-blogger-pro' ),
			'icon'     => 'star',
			'cat'      => 'archive',
			'kinds'    => $page,
			'controls' => array(
				'content' => array_merge(
					array(
						self::posts_layout_section( 'sticky' ),
						self::query_section( 'sticky' ),
					),
					self::design_sections( 'content' )
				),
				'style'   => self::design_sections( 'style' ),
			),
			'render'   => array( __CLASS__, 'w_posts' ),
		);

		$w['filter_bar'] = array(
			'label'    => __( 'Filter bar', 'lekhana-blogger-pro' ),
			'icon'     => 'filter',
			'cat'      => 'archive',
			'kinds'    => $page,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Filters', 'lekhana-blogger-pro' ),
						'fields' => array(
							'filters' => self::f(
								'sortable',
								__( 'Filters to show (drag to order)', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'search'   => __( 'Search words', 'lekhana-blogger-pro' ),
										'category' => __( 'Category', 'lekhana-blogger-pro' ),
										'tag'      => __( 'Tag', 'lekhana-blogger-pro' ),
										'author'   => __( 'Author', 'lekhana-blogger-pro' ),
										'date'     => __( 'Month', 'lekhana-blogger-pro' ),
									),
									'default' => array( 'search', 'category', 'tag', 'author', 'date' ),
								)
							),
							'style'   => self::f(
								'choose',
								__( 'Categories as', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'select' => __( 'Drop-down', 'lekhana-blogger-pro' ),
										'chips'  => __( 'Buttons', 'lekhana-blogger-pro' ),
									),
									'default' => 'select',
								)
							),
							'submit'  => self::f( 'text', __( 'Button text', 'lekhana-blogger-pro' ), array( 'default' => __( 'Filter', 'lekhana-blogger-pro' ) ) ),
							'live'    => self::f( 'switch', __( 'Update the posts without reloading the page', 'lekhana-blogger-pro' ), array( 'default' => true ) ),
							'note'    => self::f( 'note', '', array( 'help' => __( 'The filters change the first Posts widget on the page.', 'lekhana-blogger-pro' ) ) ),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Bar', 'lekhana-blogger-pro' ),
						'fields' => array(
							'bar_bg'    => self::f( 'color', __( 'Background', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-filters' => 'background-color:{v}' ) ) ),
							'accent'    => self::f( 'color', __( 'Accent color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-filters' => '--lkbb-accent:{v}' ) ) ),
							'radius'    => self::f( 'slider', __( 'Corner radius', 'lekhana-blogger-pro' ), array( 'units' => array( 'px' ), 'max' => 40, 'css' => array( '{w} .lkbb-filters' => '--lkbb-r:{v}' ) ) ),
							'bar_pad'   => self::f( 'dims', __( 'Padding', 'lekhana-blogger-pro' ), array( 'units' => array( 'px', 'em' ), 'css' => array( '{w} .lkbb-filters' => 'padding' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_filter_bar' ),
		);

		$w['pagination'] = array(
			'label'    => __( 'Pagination', 'lekhana-blogger-pro' ),
			'icon'     => 'pagination',
			'cat'      => 'archive',
			'kinds'    => array( 'archive' ),
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Pagination', 'lekhana-blogger-pro' ),
						'fields' => array(
							'type'  => self::f(
								'select',
								__( 'Type', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'numbers'   => __( 'Page numbers', 'lekhana-blogger-pro' ),
										'prev_next' => __( 'Previous and next', 'lekhana-blogger-pro' ),
									),
									'default' => 'numbers',
								)
							),
							'prev'  => self::f( 'text', __( 'Previous text', 'lekhana-blogger-pro' ), array( 'default' => __( '« Newer', 'lekhana-blogger-pro' ) ) ),
							'next'  => self::f( 'text', __( 'Next text', 'lekhana-blogger-pro' ), array( 'default' => __( 'Older »', 'lekhana-blogger-pro' ) ) ),
							'align' => self::f(
								'choose',
								__( 'Alignment', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'flex-start' => __( 'Left', 'lekhana-blogger-pro' ),
										'center'     => __( 'Center', 'lekhana-blogger-pro' ),
										'flex-end'   => __( 'Right', 'lekhana-blogger-pro' ),
									),
									'default' => 'center',
									'css'     => array( '{w} .lkbb-pagination' => 'justify-content:{v}' ),
								)
							),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Links', 'lekhana-blogger-pro' ),
						'fields' => array(
							'color'     => self::f( 'color', __( 'Color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-pagination .page-numbers' => 'color:{v}' ) ) ),
							'active_bg' => self::f( 'color', __( 'Current page background', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-pagination .page-numbers.current' => 'background-color:{v};border-color:{v}' ) ) ),
							'radius'    => self::f( 'slider', __( 'Corner radius', 'lekhana-blogger-pro' ), array( 'units' => array( 'px' ), 'max' => 40, 'css' => array( '{w} .lkbb-pagination .page-numbers' => 'border-radius:{v}' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_pagination' ),
		);

		$w = array_merge( $w, self::article_widgets() );
		$w = array_merge( $w, self::card_widgets() );

		/**
		 * Builder widgets. See the file header of class-lkbp-builder.php for the format.
		 *
		 * @param array $w Widgets.
		 */
		$w = (array) apply_filters( 'lkbp_builder_widgets', $w );
		foreach ( $w as $key => $def ) {
			if ( ! is_array( $def ) || empty( $def['render'] ) ) {
				unset( $w[ $key ] );
				continue;
			}
			$w[ $key ] = wp_parse_args(
				$def,
				array(
					'label'    => $key,
					'icon'     => 'circle',
					'cat'      => 'more',
					'kinds'    => $all,
					'controls' => array(),
				)
			);
		}
		if ( did_action( 'init' ) ) {
			self::$widgets = $w;
		}
		return $w;
	}

	/**
	 * Image sizes for selects.
	 *
	 * @return array
	 */
	private static function image_sizes() {
		$out = array();
		foreach ( get_intermediate_image_sizes() as $size ) {
			$out[ $size ] = ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
		}
		$out['full'] = __( 'Full size', 'lekhana-blogger-pro' );
		return $out;
	}

	/**
	 * Archive layouts the Posts widget may use (never builder templates: no template inside a template).
	 *
	 * @return array key => label
	 */
	public static function list_layouts() {
		$out = array();
		foreach ( Lekhana_Layouts::archive() as $key => $l ) {
			if ( 'theme' === $key || self::id_from_key( $key ) ) {
				continue;
			}
			$out[ $key ] = isset( $l['label'] ) ? $l['label'] : $key;
		}
		return $out;
	}

	/**
	 * Card templates for selects.
	 *
	 * @return array
	 */
	private static function card_choices() {
		$out = array( '' => __( 'Built-in card', 'lekhana-blogger-pro' ) );
		foreach ( self::published( 'card' ) as $id => $t ) {
			$out[ 'tpl-' . $id ] = $t['title'];
		}
		return $out;
	}

	/**
	 * "Layout" section of the posts widgets.
	 *
	 * @param string $source Default source.
	 * @return array
	 */
	private static function posts_layout_section( $source ) {
		$fields = array(
			'layout'        => self::f(
				'select',
				__( 'Layout', 'lekhana-blogger-pro' ),
				array(
					'choices' => self::list_layouts(),
					'default' => 'sticky' === $source ? 'grid' : 'grid',
				)
			),
			'card_template' => self::f(
				'select',
				__( 'Card', 'lekhana-blogger-pro' ),
				array(
					'choices'  => self::card_choices(),
					'source'   => 'card_templates',
					'help'     => __( 'Design a card with the builder (kind "Post card") and pick it here.', 'lekhana-blogger-pro' ),
				)
			),
			'heading'       => self::f( 'text', __( 'Heading above the posts (optional)', 'lekhana-blogger-pro' ) ),
			'empty'         => self::f( 'text', __( 'Text when nothing is found', 'lekhana-blogger-pro' ), array( 'default' => __( 'No articles found.', 'lekhana-blogger-pro' ) ) ),
		);
		return array(
			'label'  => __( 'Layout', 'lekhana-blogger-pro' ),
			'fields' => $fields,
		);
	}

	/**
	 * "Query" section of the posts widgets.
	 *
	 * @param string $source Default source.
	 * @return array
	 */
	private static function query_section( $source ) {
		$custom = array( 'source' => array( 'custom', 'sticky', 'related' ) );
		$types  = array();
		foreach ( Lekhana_Settings::post_types() as $pt ) {
			$obj           = get_post_type_object( $pt );
			$types[ $pt ] = $obj ? $obj->labels->name : $pt;
		}
		return array(
			'label'  => __( 'Which posts', 'lekhana-blogger-pro' ),
			'fields' => array(
				'source'     => self::f(
					'select',
					__( 'Show', 'lekhana-blogger-pro' ),
					array(
						'choices' => array(
							'current' => __( 'The posts of the page being viewed (blog, category, tag, author, search)', 'lekhana-blogger-pro' ),
							'custom'  => __( 'Posts I choose below', 'lekhana-blogger-pro' ),
							'sticky'  => __( 'Sticky (featured) posts', 'lekhana-blogger-pro' ),
							'related' => __( 'Posts related to the article being viewed', 'lekhana-blogger-pro' ),
						),
						'default' => $source,
					)
				),
				'post_types' => self::f(
					'checklist',
					__( 'Post types', 'lekhana-blogger-pro' ),
					array(
						'choices'   => $types,
						'default'   => array( 'post' ),
						'condition' => $custom,
					)
				),
				'categories' => self::f(
					'query',
					__( 'Categories', 'lekhana-blogger-pro' ),
					array(
						'source'    => 'category',
						'condition' => $custom,
					)
				),
				'tags'       => self::f(
					'query',
					__( 'Tags', 'lekhana-blogger-pro' ),
					array(
						'source'    => 'post_tag',
						'condition' => $custom,
					)
				),
				'authors'    => self::f(
					'query',
					__( 'Authors', 'lekhana-blogger-pro' ),
					array(
						'source'    => 'author',
						'condition' => $custom,
					)
				),
				'include'    => self::f(
					'query',
					__( 'Only these posts', 'lekhana-blogger-pro' ),
					array(
						'source'    => 'post',
						'condition' => $custom,
					)
				),
				'exclude'    => self::f(
					'query',
					__( 'Leave out these posts', 'lekhana-blogger-pro' ),
					array(
						'source' => 'post',
					)
				),
				'related_by' => self::f(
					'select',
					__( 'Related by', 'lekhana-blogger-pro' ),
					array(
						'choices'   => array(
							'category' => __( 'Same category', 'lekhana-blogger-pro' ),
							'tag'      => __( 'Same tags', 'lekhana-blogger-pro' ),
							'topic'    => __( 'Same topic (content intelligence)', 'lekhana-blogger-pro' ),
						),
						'default'   => 'category',
						'condition' => array( 'source' => 'related' ),
					)
				),
				'skip_current' => self::f( 'switch', __( 'Leave out the article being viewed', 'lekhana-blogger-pro' ), array( 'default' => true ) ),
				'orderby'    => self::f(
					'select',
					__( 'Order by', 'lekhana-blogger-pro' ),
					array(
						'choices'   => array(
							'date'          => __( 'Publish date', 'lekhana-blogger-pro' ),
							'modified'      => __( 'Last updated', 'lekhana-blogger-pro' ),
							'title'         => __( 'Title', 'lekhana-blogger-pro' ),
							'comment_count' => __( 'Most comments', 'lekhana-blogger-pro' ),
							'views'         => __( 'Most viewed', 'lekhana-blogger-pro' ),
							'menu_order'    => __( 'Menu order', 'lekhana-blogger-pro' ),
							'rand'          => __( 'Random', 'lekhana-blogger-pro' ),
						),
						'default'   => 'date',
						'condition' => $custom,
					)
				),
				'order'      => self::f(
					'choose',
					__( 'Direction', 'lekhana-blogger-pro' ),
					array(
						'choices'   => array(
							'DESC' => __( 'Newest / Z first', 'lekhana-blogger-pro' ),
							'ASC'  => __( 'Oldest / A first', 'lekhana-blogger-pro' ),
						),
						'default'   => 'DESC',
						'condition' => $custom,
					)
				),
				'count'      => self::f(
					'number',
					__( 'Number of posts', 'lekhana-blogger-pro' ),
					array(
						'min'     => 1,
						'max'     => 60,
						'default' => 'current' === $source ? 9 : ( 'sticky' === $source ? 3 : 6 ),
					)
				),
				'offset'     => self::f(
					'number',
					__( 'Skip the first', 'lekhana-blogger-pro' ),
					array(
						'min'       => 0,
						'max'       => 50,
						'condition' => $custom,
					)
				),
				'pagination' => self::f(
					'select',
					__( 'Pagination', 'lekhana-blogger-pro' ),
					array(
						'choices' => array(
							'none'      => __( 'None', 'lekhana-blogger-pro' ),
							'numbers'   => __( 'Page numbers', 'lekhana-blogger-pro' ),
							'prev_next' => __( 'Previous and next', 'lekhana-blogger-pro' ),
							'load_more' => __( 'Load more button', 'lekhana-blogger-pro' ),
							'infinite'  => __( 'Infinite scroll', 'lekhana-blogger-pro' ),
						),
						'default' => 'current' === $source ? 'numbers' : 'none',
					)
				),
			),
		);
	}

	/**
	 * Lekhana design keys the posts widgets offer, grouped. Every key of Lekhana_Design::schema() that applies to lists
	 * is offered (keys added by other modules land in "More").
	 *
	 * @param string $tab content or style.
	 * @return array Sections.
	 */
	private static function design_sections( $tab ) {
		$labels = self::design_labels();
		$groups = array(
			'content' => array(
				__( 'Card parts', 'lekhana-blogger-pro' ) => array( 'elements', 'meta_items', 'date_type', 'category_style', 'excerpt_length', 'read_more_text', 'button_style', 'custom_fields', 'share_networks' ),
			),
			'style'   => array(
				__( 'Grid', 'lekhana-blogger-pro' )         => array( 'columns', 'gap', 'container_width', 'section_margin', 'page_bg' ),
				__( 'Cards', 'lekhana-blogger-pro' )        => array( 'card_bg', 'card_padding', 'card_shadow', 'border_width', 'border_color', 'radius', 'hover' ),
				__( 'Images', 'lekhana-blogger-pro' )       => array( 'image_ratio', 'image_position', 'image_radius', 'image_size' ),
				__( 'Text and colors', 'lekhana-blogger-pro' ) => array( 'font_family', 'heading_font', 'title_size', 'title_weight', 'title_align', 'text_size', 'meta_size', 'title_color', 'text_color', 'meta_color', 'accent_color', 'heading_style' ),
			),
		);
		$skip   = array( 'columns_tablet', 'columns_mobile', 'per_page', 'pagination', 'content_width', 'sidebar_width', 'breakpoint_tablet', 'breakpoint_mobile', 'card_template', 'single_image', 'single_header', 'sidebar', 'sticky_sidebar', 'toc', 'progress_bar', 'breadcrumbs', 'share_position', 'related_position', 'prev_next', 'author_bio', 'two_columns' );
		$schema = Lekhana_Design::schema();
		$used   = $skip;
		foreach ( $groups as $g ) {
			foreach ( $g as $keys ) {
				$used = array_merge( $used, $keys );
			}
		}
		if ( 'style' === $tab ) {
			$more = array_diff( array_keys( $schema ), $used );
			if ( $more ) {
				$groups['style'][ __( 'More design settings', 'lekhana-blogger-pro' ) ] = array_values( $more );
			}
		}
		$out = array();
		foreach ( $groups[ $tab ] as $label => $keys ) {
			$fields = array();
			foreach ( $keys as $key ) {
				if ( ! isset( $schema[ $key ] ) ) {
					continue;
				}
				$fields[ 'd_' . $key ] = self::design_field( $key, $schema[ $key ], isset( $labels[ $key ] ) ? $labels[ $key ] : ucfirst( str_replace( '_', ' ', $key ) ) );
			}
			if ( $fields ) {
				$out[] = array(
					'label'  => $label,
					'fields' => $fields,
				);
			}
		}
		if ( 'content' === $tab && $out ) {
			$out[0]['fields'] = array_merge(
				array(
					'd_note' => self::f( 'note', '', array( 'help' => __( 'Empty settings follow the list design on the Layouts screen.', 'lekhana-blogger-pro' ) ) ),
				),
				$out[0]['fields']
			);
		}
		return $out;
	}

	/**
	 * One control for a design key.
	 *
	 * @param string $key   Design key.
	 * @param array  $def   Schema entry.
	 * @param string $label Label.
	 * @return array
	 */
	private static function design_field( $key, $def, $label ) {
		$default_note = array( 'design' => $key );
		switch ( $def[1] ) {
			case 'int':
				$args = array(
					'placeholder' => (string) $def[0],
					'min'         => 0,
				);
				if ( 'columns' === $key ) {
					$args['responsive'] = true;
					$args['max']        = 6;
				}
				return self::f( 'number', $label, array_merge( $args, $default_note ) );
			case 'color':
				return self::f( 'color', $label, array_merge( array( 'plain' => true ), $default_note ) );
			case 'bool':
				return self::f(
					'select',
					$label,
					array_merge(
						array(
							'choices' => array(
								''  => __( 'Default', 'lekhana-blogger-pro' ),
								'1' => __( 'Yes', 'lekhana-blogger-pro' ),
								'0' => __( 'No', 'lekhana-blogger-pro' ),
							),
						),
						$default_note
					)
				);
			case 'choice':
				$choices = array( '' => __( 'Default', 'lekhana-blogger-pro' ) );
				foreach ( (array) $def[2] as $c ) {
					$choices[ $c ] = self::choice_label( $c );
				}
				return self::f( 'select', $label, array_merge( array( 'choices' => $choices ), $default_note ) );
			case 'list':
				if ( 'elements' === $key ) {
					$choices = array();
					foreach ( Lekhana_Cards::elements() as $ek => $e ) {
						$choices[ $ek ] = is_array( $e ) && isset( $e[0] ) ? $e[0] : $ek;
					}
					return self::f( 'sortable', $label, array_merge( array( 'choices' => $choices, 'inherit' => true ), $default_note ) );
				}
				if ( 'meta_items' === $key ) {
					$choices = array();
					foreach ( Lekhana_Cards::meta_items() as $mk => $m ) {
						$choices[ $mk ] = is_array( $m ) && isset( $m[0] ) ? $m[0] : $mk;
					}
					return self::f( 'sortable', $label, array_merge( array( 'choices' => $choices, 'inherit' => true ), $default_note ) );
				}
				if ( 'share_networks' === $key ) {
					return self::f( 'sortable', $label, array_merge( array( 'choices' => self::share_networks(), 'inherit' => true ), $default_note ) );
				}
				return self::f( 'text', $label, array_merge( array( 'list' => true, 'help' => __( 'Separate with commas.', 'lekhana-blogger-pro' ) ), $default_note ) );
			default:
				return self::f( 'text', $label, array_merge( array( 'placeholder' => (string) $def[0] ), $default_note ) );
		}
	}

	/**
	 * Share networks.
	 *
	 * @return array
	 */
	public static function share_networks() {
		return (array) apply_filters(
			'lkbp_builder_share_networks',
			array(
				'facebook' => 'Facebook',
				'x'        => 'X',
				'linkedin' => 'LinkedIn',
				'whatsapp' => 'WhatsApp',
				'telegram' => 'Telegram',
				'reddit'   => 'Reddit',
				'pinterest' => 'Pinterest',
				'email'    => __( 'Email', 'lekhana-blogger-pro' ),
				'copy'     => __( 'Copy link', 'lekhana-blogger-pro' ),
			)
		);
	}

	/**
	 * Friendly label of a design choice value.
	 *
	 * @param string $c Value.
	 * @return string
	 */
	private static function choice_label( $c ) {
		$map = array(
			'none'          => __( 'None', 'lekhana-blogger-pro' ),
			'numbers'       => __( 'Page numbers', 'lekhana-blogger-pro' ),
			'prev_next'     => __( 'Previous and next', 'lekhana-blogger-pro' ),
			'load_more'     => __( 'Load more button', 'lekhana-blogger-pro' ),
			'infinite'      => __( 'Infinite scroll', 'lekhana-blogger-pro' ),
			'soft'          => __( 'Soft', 'lekhana-blogger-pro' ),
			'medium'        => __( 'Medium', 'lekhana-blogger-pro' ),
			'strong'        => __( 'Strong', 'lekhana-blogger-pro' ),
			'lift'          => __( 'Lift', 'lekhana-blogger-pro' ),
			'zoom'          => __( 'Zoom image', 'lekhana-blogger-pro' ),
			'shadow'        => __( 'Shadow', 'lekhana-blogger-pro' ),
			'tint'          => __( 'Tint', 'lekhana-blogger-pro' ),
			'top'           => __( 'Top', 'lekhana-blogger-pro' ),
			'left'          => __( 'Left', 'lekhana-blogger-pro' ),
			'right'         => __( 'Right', 'lekhana-blogger-pro' ),
			'center'        => __( 'Center', 'lekhana-blogger-pro' ),
			'background'    => __( 'Behind the text', 'lekhana-blogger-pro' ),
			'auto'          => __( 'Original', 'lekhana-blogger-pro' ),
			'plain'         => __( 'Plain', 'lekhana-blogger-pro' ),
			'underline'     => __( 'Underline', 'lekhana-blogger-pro' ),
			'bar'           => __( 'Bar', 'lekhana-blogger-pro' ),
			'uppercase'     => __( 'Uppercase', 'lekhana-blogger-pro' ),
			'published'     => __( 'Published', 'lekhana-blogger-pro' ),
			'modified'      => __( 'Last updated', 'lekhana-blogger-pro' ),
			'text'          => __( 'Text', 'lekhana-blogger-pro' ),
			'badge'         => __( 'Badge', 'lekhana-blogger-pro' ),
			'colored'       => __( 'Colored labels', 'lekhana-blogger-pro' ),
			'link'          => __( 'Link', 'lekhana-blogger-pro' ),
			'solid'         => __( 'Solid button', 'lekhana-blogger-pro' ),
			'outline'       => __( 'Outline button', 'lekhana-blogger-pro' ),
			'pill'          => __( 'Pill button', 'lekhana-blogger-pro' ),
		);
		return isset( $map[ $c ] ) ? $map[ $c ] : ucfirst( str_replace( array( '_', '-' ), ' ', $c ) );
	}

	/**
	 * Labels of design keys.
	 *
	 * @return array
	 */
	private static function design_labels() {
		return array(
			'columns'         => __( 'Columns', 'lekhana-blogger-pro' ),
			'gap'             => __( 'Space between cards (px)', 'lekhana-blogger-pro' ),
			'container_width' => __( 'Maximum width (px)', 'lekhana-blogger-pro' ),
			'section_margin'  => __( 'Space around the list (px)', 'lekhana-blogger-pro' ),
			'page_bg'         => __( 'List background', 'lekhana-blogger-pro' ),
			'card_bg'         => __( 'Card background', 'lekhana-blogger-pro' ),
			'card_padding'    => __( 'Card padding (px)', 'lekhana-blogger-pro' ),
			'card_shadow'     => __( 'Card shadow', 'lekhana-blogger-pro' ),
			'border_width'    => __( 'Border width (px)', 'lekhana-blogger-pro' ),
			'border_color'    => __( 'Border color', 'lekhana-blogger-pro' ),
			'radius'          => __( 'Corner radius (px)', 'lekhana-blogger-pro' ),
			'hover'           => __( 'Hover effect', 'lekhana-blogger-pro' ),
			'image_ratio'     => __( 'Image shape', 'lekhana-blogger-pro' ),
			'image_position'  => __( 'Image position', 'lekhana-blogger-pro' ),
			'image_radius'    => __( 'Image corner radius (px)', 'lekhana-blogger-pro' ),
			'image_size'      => __( 'Image file size', 'lekhana-blogger-pro' ),
			'font_family'     => __( 'Text font', 'lekhana-blogger-pro' ),
			'heading_font'    => __( 'Title font', 'lekhana-blogger-pro' ),
			'title_size'      => __( 'Title size (px)', 'lekhana-blogger-pro' ),
			'title_weight'    => __( 'Title weight', 'lekhana-blogger-pro' ),
			'title_align'     => __( 'Text alignment', 'lekhana-blogger-pro' ),
			'text_size'       => __( 'Text size (px)', 'lekhana-blogger-pro' ),
			'meta_size'       => __( 'Meta size (px)', 'lekhana-blogger-pro' ),
			'title_color'     => __( 'Title color', 'lekhana-blogger-pro' ),
			'text_color'      => __( 'Text color', 'lekhana-blogger-pro' ),
			'meta_color'      => __( 'Meta color', 'lekhana-blogger-pro' ),
			'accent_color'    => __( 'Accent color', 'lekhana-blogger-pro' ),
			'heading_style'   => __( 'Title style', 'lekhana-blogger-pro' ),
			'elements'        => __( 'Parts of each card (drag to order)', 'lekhana-blogger-pro' ),
			'meta_items'      => __( 'Meta items', 'lekhana-blogger-pro' ),
			'date_type'       => __( 'Date shown', 'lekhana-blogger-pro' ),
			'category_style'  => __( 'Category style', 'lekhana-blogger-pro' ),
			'excerpt_length'  => __( 'Excerpt length (words)', 'lekhana-blogger-pro' ),
			'read_more_text'  => __( 'Read more text', 'lekhana-blogger-pro' ),
			'button_style'    => __( 'Read more style', 'lekhana-blogger-pro' ),
			'custom_fields'   => __( 'Custom fields to show', 'lekhana-blogger-pro' ),
			'share_networks'  => __( 'Share buttons', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Article widgets.
	 *
	 * @return array
	 */
	private static function article_widgets() {
		$both   = array( 'single', 'card' );
		$single = array( 'single' );
		$w      = array();
		$hd     = array(
			'h1'  => 'H1',
			'h2'  => 'H2',
			'h3'  => 'H3',
			'h4'  => 'H4',
			'p'   => 'p',
			'div' => 'div',
		);
		$ratios = array(
			''     => __( 'Original', 'lekhana-blogger-pro' ),
			'16/9' => '16:9',
			'3/2'  => '3:2',
			'4/3'  => '4:3',
			'1/1'  => __( 'Square', 'lekhana-blogger-pro' ),
			'4/5'  => '4:5',
			'21/9' => '21:9',
		);
		$box    = static function ( $sel ) {
			return array(
				'label'  => __( 'Box', 'lekhana-blogger-pro' ),
				'fields' => array(
					'box_bg'      => self::f( 'color', __( 'Background', 'lekhana-blogger-pro' ), array( 'css' => array( $sel => 'background-color:{v}' ) ) ),
					'box_padding' => self::f( 'dims', __( 'Padding', 'lekhana-blogger-pro' ), array( 'units' => array( 'px', 'em' ), 'responsive' => true, 'css' => array( $sel => 'padding' ) ) ),
					'box_radius'  => self::f( 'slider', __( 'Corner radius', 'lekhana-blogger-pro' ), array( 'units' => array( 'px' ), 'max' => 40, 'css' => array( $sel => 'border-radius:{v}' ) ) ),
					'box_border'  => self::f( 'border', __( 'Border', 'lekhana-blogger-pro' ), array( 'css' => array( $sel => '' ) ) ),
				),
			);
		};

		$w['post_title'] = array(
			'label'    => __( 'Post title', 'lekhana-blogger-pro' ),
			'icon'     => 'title',
			'cat'      => 'article',
			'kinds'    => $both,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Title', 'lekhana-blogger-pro' ),
						'fields' => array(
							'tag'  => self::f(
								'select',
								__( 'HTML tag', 'lekhana-blogger-pro' ),
								array(
									'choices' => $hd,
									'default' => 'h1',
								)
							),
							'link' => self::f( 'switch', __( 'Link to the post', 'lekhana-blogger-pro' ) ),
						),
					),
				),
				'style'   => array(
					self::text_style( __( 'Title', 'lekhana-blogger-pro' ), '{w} .lkbb-post-title' ),
					array(
						'label'  => __( 'Hover', 'lekhana-blogger-pro' ),
						'fields' => array(
							'hover_color' => self::f( 'color', __( 'Color on hover (links)', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-post-title a:hover' => 'color:{v}' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_post_title' ),
		);

		$w['featured_image'] = array(
			'label'    => __( 'Featured image', 'lekhana-blogger-pro' ),
			'icon'     => 'image',
			'cat'      => 'article',
			'kinds'    => $both,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Image', 'lekhana-blogger-pro' ),
						'fields' => array(
							'size'     => self::f(
								'select',
								__( 'Image size', 'lekhana-blogger-pro' ),
								array(
									'choices' => self::image_sizes(),
									'default' => 'large',
								)
							),
							'ratio'    => self::f(
								'select',
								__( 'Shape', 'lekhana-blogger-pro' ),
								array(
									'choices'    => $ratios,
									'responsive' => true,
									'css'        => array( '{w} img' => 'aspect-ratio:{v};object-fit:cover' ),
								)
							),
							'link'     => self::f( 'switch', __( 'Link to the post', 'lekhana-blogger-pro' ) ),
							'caption'  => self::f( 'switch', __( 'Show the caption', 'lekhana-blogger-pro' ) ),
							'fallback' => self::f( 'image', __( 'Image when the post has none', 'lekhana-blogger-pro' ) ),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Image', 'lekhana-blogger-pro' ),
						'fields' => array(
							'height'     => self::size_field( __( 'Height', 'lekhana-blogger-pro' ), array( '{w} img' => 'height:{v};object-fit:cover' ), array( 'units' => array( 'px', 'vh' ), 'max' => 900 ) ),
							'img_radius' => self::f( 'dims', __( 'Corner radius', 'lekhana-blogger-pro' ), array( 'units' => array( 'px', '%' ), 'css' => array( '{w} img' => 'border-radius' ) ) ),
							'img_shadow' => self::f( 'shadow', __( 'Shadow', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} img' => '' ) ) ),
							'hover_zoom' => self::f( 'switch', __( 'Zoom a little on hover', 'lekhana-blogger-pro' ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_featured_image' ),
		);

		$w['post_content'] = array(
			'label'    => __( 'Post content', 'lekhana-blogger-pro' ),
			'icon'     => 'content',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Content', 'lekhana-blogger-pro' ),
						'fields' => array(
							'drop_cap' => self::f( 'switch', __( 'Large first letter', 'lekhana-blogger-pro' ) ),
							'note'     => self::f( 'note', '', array( 'help' => __( 'Shows the full text of the article.', 'lekhana-blogger-pro' ) ) ),
						),
					),
				),
				'style'   => array(
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-post-content' ),
					array(
						'label'  => __( 'Headings and links', 'lekhana-blogger-pro' ),
						'fields' => array(
							'h_color'    => self::f( 'color', __( 'Heading color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-post-content :is(h2,h3,h4,h5,h6)' => 'color:{v}' ) ) ),
							'h_typo'     => self::f( 'typography', __( 'Heading typography', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-post-content :is(h2,h3,h4)' => '' ) ) ),
							'link_color' => self::f( 'color', __( 'Link color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-post-content a' => 'color:{v}' ) ) ),
							'max_width'  => self::size_field( __( 'Maximum text width', 'lekhana-blogger-pro' ), array( '{w} .lkbb-post-content' => 'max-width:{v};margin-inline:auto' ), array( 'units' => array( 'px', 'ch', '%' ), 'max' => 1400 ) ),
							'p_space'    => self::size_field( __( 'Space between paragraphs', 'lekhana-blogger-pro' ), array( '{w} .lkbb-post-content p' => 'margin-block:0 {v}' ), array( 'units' => array( 'em', 'px' ), 'max' => 4 ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_post_content' ),
		);

		$w['post_excerpt'] = array(
			'label'    => __( 'Post excerpt', 'lekhana-blogger-pro' ),
			'icon'     => 'excerpt',
			'cat'      => 'article',
			'kinds'    => $both,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Excerpt', 'lekhana-blogger-pro' ),
						'fields' => array(
							'words' => self::f(
								'number',
								__( 'Length (words)', 'lekhana-blogger-pro' ),
								array(
									'min'     => 5,
									'max'     => 200,
									'default' => 30,
								)
							),
						),
					),
				),
				'style'   => array( self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-excerpt' ) ),
			),
			'render'   => array( __CLASS__, 'w_post_excerpt' ),
		);

		$meta_choices = array();
		foreach ( Lekhana_Cards::meta_items() as $mk => $m ) {
			$meta_choices[ $mk ] = is_array( $m ) && isset( $m[0] ) ? $m[0] : $mk;
		}
		$w['post_meta'] = array(
			'label'    => __( 'Post meta', 'lekhana-blogger-pro' ),
			'icon'     => 'meta',
			'cat'      => 'article',
			'kinds'    => $both,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Items', 'lekhana-blogger-pro' ),
						'fields' => array(
							'items'     => self::f(
								'sortable',
								__( 'Show (drag to order)', 'lekhana-blogger-pro' ),
								array(
									'choices' => $meta_choices,
									'default' => array( 'author', 'date', 'reading_time' ),
								)
							),
							'date_type' => self::f(
								'select',
								__( 'Date', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'published' => __( 'Published', 'lekhana-blogger-pro' ),
										'modified'  => __( 'Last updated', 'lekhana-blogger-pro' ),
									),
									'default' => 'published',
								)
							),
						),
					),
				),
				'style'   => array(
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-meta' ),
					array(
						'label'  => __( 'Links', 'lekhana-blogger-pro' ),
						'fields' => array(
							'link_color' => self::f( 'color', __( 'Link color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-meta a' => 'color:{v}' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_post_meta' ),
		);

		$w['post_terms'] = array(
			'label'    => __( 'Categories and tags', 'lekhana-blogger-pro' ),
			'icon'     => 'tag',
			'cat'      => 'article',
			'kinds'    => $both,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Terms', 'lekhana-blogger-pro' ),
						'fields' => array(
							'taxonomy' => self::f(
								'select',
								__( 'Show', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'categories' => __( 'Categories', 'lekhana-blogger-pro' ),
										'tags'       => __( 'Tags', 'lekhana-blogger-pro' ),
									),
									'default' => 'categories',
								)
							),
							'style'    => self::f(
								'select',
								__( 'Style', 'lekhana-blogger-pro' ),
								array(
									'choices' => array(
										'text'    => __( 'Text', 'lekhana-blogger-pro' ),
										'badge'   => __( 'Badge', 'lekhana-blogger-pro' ),
										'colored' => __( 'Colored labels', 'lekhana-blogger-pro' ),
									),
									'default' => 'badge',
								)
							),
						),
					),
				),
				'style'   => array(
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-terms a' ),
					array(
						'label'  => __( 'Badges', 'lekhana-blogger-pro' ),
						'fields' => array(
							'badge_bg' => self::f( 'color', __( 'Badge background', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-terms a' => 'background-color:{v}' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_post_terms' ),
		);

		$w['author_box'] = array(
			'label'    => __( 'Author box', 'lekhana-blogger-pro' ),
			'icon'     => 'user',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Author', 'lekhana-blogger-pro' ),
						'fields' => array(
							'note' => self::f( 'note', '', array( 'help' => __( 'Shows the author photo, name, bio and links (co-authors too when set).', 'lekhana-blogger-pro' ) ) ),
						),
					),
				),
				'style'   => array(
					$box( '{w} .lkbb-part' ),
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-part', 'text_' ),
				),
			),
			'render'   => array( __CLASS__, 'w_part' ),
			'part'     => 'author_bio',
		);

		$w['breadcrumbs'] = array(
			'label'    => __( 'Breadcrumbs', 'lekhana-blogger-pro' ),
			'icon'     => 'breadcrumbs',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'style' => array(
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-part' ),
					array(
						'label'  => __( 'Links', 'lekhana-blogger-pro' ),
						'fields' => array(
							'link_color' => self::f( 'color', __( 'Link color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-part a' => 'color:{v}' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_part' ),
			'part'     => 'breadcrumbs',
		);

		$w['toc'] = array(
			'label'    => __( 'Table of contents', 'lekhana-blogger-pro' ),
			'icon'     => 'toc',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Contents', 'lekhana-blogger-pro' ),
						'fields' => array(
							'sticky' => self::f( 'switch', __( 'Stay visible while scrolling (sticky)', 'lekhana-blogger-pro' ) ),
							'offset' => self::f(
								'slider',
								__( 'Distance from the top when sticky', 'lekhana-blogger-pro' ),
								array(
									'units'     => array( 'px' ),
									'max'       => 200,
									'default'   => '24px',
									'condition' => array( 'sticky' => true ),
									'css'       => array( '{w}.lkbb-sticky' => 'top:{v}' ),
								)
							),
						),
					),
				),
				'style'   => array(
					$box( '{w} .lkbb-part' ),
					self::text_style( __( 'Links', 'lekhana-blogger-pro' ), '{w} .lkbb-part a', 'link_', false ),
				),
			),
			'render'   => array( __CLASS__, 'w_part' ),
			'part'     => 'toc',
		);

		$w['progress'] = array(
			'label'    => __( 'Reading progress bar', 'lekhana-blogger-pro' ),
			'icon'     => 'progress',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Bar', 'lekhana-blogger-pro' ),
						'fields' => array(
							'color'  => self::f( 'color', __( 'Color', 'lekhana-blogger-pro' ), array( 'default' => 'global:primary', 'css' => array( '{w}' => '--lekhana-accent:{v};--lkbb-progress:{v}' ) ) ),
							'height' => self::f( 'slider', __( 'Height', 'lekhana-blogger-pro' ), array( 'units' => array( 'px' ), 'min' => 1, 'max' => 12, 'default' => '4px', 'css' => array( '{w}' => '--lkbb-progress-h:{v}' ) ) ),
							'note'   => self::f( 'note', '', array( 'help' => __( 'The bar sits at the top of the screen and fills as the reader scrolls.', 'lekhana-blogger-pro' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_part' ),
			'part'     => 'progress',
		);

		$w['share'] = array(
			'label'    => __( 'Share buttons', 'lekhana-blogger-pro' ),
			'icon'     => 'share',
			'cat'      => 'article',
			'kinds'    => $both,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Networks', 'lekhana-blogger-pro' ),
						'fields' => array(
							'networks' => self::f(
								'sortable',
								__( 'Networks (drag to order)', 'lekhana-blogger-pro' ),
								array(
									'choices' => self::share_networks(),
									'default' => array( 'facebook', 'x', 'linkedin', 'whatsapp', 'copy' ),
								)
							),
							'align'    => self::f(
								'choose',
								__( 'Alignment', 'lekhana-blogger-pro' ),
								array(
									'choices'    => array(
										'flex-start' => __( 'Left', 'lekhana-blogger-pro' ),
										'center'     => __( 'Center', 'lekhana-blogger-pro' ),
										'flex-end'   => __( 'Right', 'lekhana-blogger-pro' ),
									),
									'responsive' => true,
									'css'        => array( '{w} .lkbb-part, {w} .lkbb-part > *' => 'justify-content:{v}' ),
								)
							),
						),
					),
				),
				'style'   => array(
					array(
						'label'  => __( 'Buttons', 'lekhana-blogger-pro' ),
						'fields' => array(
							'color'  => self::f( 'color', __( 'Text color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-part a, {w} .lkbb-part button' => 'color:{v}' ) ) ),
							'bg'     => self::f( 'color', __( 'Background', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} .lkbb-part a, {w} .lkbb-part button' => 'background-color:{v}' ) ) ),
							'radius' => self::f( 'slider', __( 'Corner radius', 'lekhana-blogger-pro' ), array( 'units' => array( 'px' ), 'max' => 40, 'css' => array( '{w} .lkbb-part a, {w} .lkbb-part button' => 'border-radius:{v}' ) ) ),
						),
					),
				),
			),
			'render'   => array( __CLASS__, 'w_part' ),
			'part'     => 'share',
		);

		$w['related'] = array(
			'label'    => __( 'Related posts', 'lekhana-blogger-pro' ),
			'icon'     => 'related',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'content' => array_merge(
					array(
						self::posts_layout_section( 'related' ),
						self::query_section( 'related' ),
					),
					self::design_sections( 'content' )
				),
				'style'   => self::design_sections( 'style' ),
			),
			'defaults' => array(
				'heading' => __( 'Related articles', 'lekhana-blogger-pro' ),
				'count'   => 3,
			),
			'render'   => array( __CLASS__, 'w_posts' ),
		);

		$w['prev_next'] = array(
			'label'    => __( 'Previous / next', 'lekhana-blogger-pro' ),
			'icon'     => 'arrows',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'style' => array(
					$box( '{w} .lkbb-part a' ),
					self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-part', 'text_', false ),
				),
			),
			'render'   => array( __CLASS__, 'w_part' ),
			'part'     => 'prev_next',
		);

		$w['comments'] = array(
			'label'    => __( 'Comments', 'lekhana-blogger-pro' ),
			'icon'     => 'comment',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Comments', 'lekhana-blogger-pro' ),
						'fields' => array(
							'note' => self::f(
								'note',
								'',
								array(
									'help' => defined( 'LKDP_VERSION' )
										? __( 'Uses the design from Comment design (Discussion Pro).', 'lekhana-blogger-pro' )
										: __( 'Shows the comments and the comment form of the article.', 'lekhana-blogger-pro' ),
								)
							),
						),
					),
				),
				'style'   => array( self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-part', 'text_', false ) ),
			),
			'render'   => array( __CLASS__, 'w_part' ),
			'part'     => 'comments',
		);

		$w['series'] = array(
			'label'    => __( 'Series navigation', 'lekhana-blogger-pro' ),
			'icon'     => 'series',
			'cat'      => 'article',
			'kinds'    => $single,
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Series', 'lekhana-blogger-pro' ),
						'fields' => array(
							'note' => self::f( 'note', '', array( 'help' => __( 'Shows "Part 2 of 5" and links to the other parts when the article belongs to a series.', 'lekhana-blogger-pro' ) ) ),
						),
					),
				),
				'style'   => array( $box( '{w} .lkbb-part' ) ),
			),
			'render'   => array( __CLASS__, 'w_part' ),
			'part'     => 'series',
		);

		$sidebars = array( '' => __( 'Lekhana article sidebar', 'lekhana-blogger-pro' ) );
		foreach ( (array) $GLOBALS['wp_registered_sidebars'] as $sid => $sb ) {
			$sidebars[ $sid ] = isset( $sb['name'] ) ? $sb['name'] : $sid;
		}
		$w['sidebar'] = array(
			'label'    => __( 'Sidebar', 'lekhana-blogger-pro' ),
			'icon'     => 'sidebar',
			'cat'      => 'article',
			'kinds'    => array( 'single', 'archive' ),
			'controls' => array(
				'content' => array(
					array(
						'label'  => __( 'Widget area', 'lekhana-blogger-pro' ),
						'fields' => array(
							'sidebar' => self::f(
								'select',
								__( 'Widget area', 'lekhana-blogger-pro' ),
								array(
									'choices' => $sidebars,
									'help'    => __( 'Manage the widgets under Appearance › Widgets.', 'lekhana-blogger-pro' ),
								)
							),
						),
					),
				),
				'style'   => array( self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w} .lkbb-sidebar', 'text_', false ) ),
			),
			'render'   => array( __CLASS__, 'w_sidebar' ),
		);

		return $w;
	}

	/**
	 * Card widgets: one per Lekhana card element.
	 *
	 * @return array
	 */
	private static function card_widgets() {
		$w     = array();
		$icons = array(
			'image'        => 'image',
			'categories'   => 'folder',
			'title'        => 'title',
			'meta'         => 'meta',
			'excerpt'      => 'excerpt',
			'read_more'    => 'arrow-right',
			'tags'         => 'tag',
			'comments'     => 'comment',
			'views'        => 'eye',
			'share'        => 'share',
			'number'       => 'number',
			'custom_fields' => 'list',
			'author'       => 'user',
			'reading_time' => 'clock',
			'date'         => 'calendar',
		);
		foreach ( Lekhana_Cards::elements() as $key => $el ) {
			$label                = is_array( $el ) && isset( $el[0] ) ? $el[0] : $key;
			$w[ 'card_' . $key ] = array(
				/* translators: %s: card element name */
				'label'    => $label,
				'icon'     => isset( $icons[ $key ] ) ? $icons[ $key ] : 'card',
				'cat'      => 'card',
				'kinds'    => array( 'card' ),
				'element'  => $key,
				'controls' => array(
					'content' => array(
						array(
							'label'  => __( 'Card part', 'lekhana-blogger-pro' ),
							'fields' => array(
								'note' => self::f( 'note', '', array( 'help' => __( 'The same part the built-in cards use. Its options (meta items, excerpt length, read more text…) follow the list design, and you can change them in Template settings.', 'lekhana-blogger-pro' ) ) ),
							),
						),
					),
					'style'   => array(
						self::text_style( __( 'Text', 'lekhana-blogger-pro' ), '{w}', '' ),
						array(
							'label'  => __( 'Links', 'lekhana-blogger-pro' ),
							'fields' => array(
								'link_color'  => self::f( 'color', __( 'Link color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} a' => 'color:{v}' ) ) ),
								'link_hover'  => self::f( 'color', __( 'Link hover color', 'lekhana-blogger-pro' ), array( 'css' => array( '{w} a:hover' => 'color:{v}' ) ) ),
								'img_radius'  => self::f( 'slider', __( 'Image corner radius', 'lekhana-blogger-pro' ), array( 'units' => array( 'px' ), 'max' => 60, 'css' => array( '{w} img' => 'border-radius:{v}' ) ) ),
							),
						),
					),
				),
				'render'   => array( __CLASS__, 'w_card_element' ),
			);
		}
		return $w;
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------- */

	/**
	 * Controls of a node, flattened: key => field (Content, Style and Advanced tabs).
	 *
	 * @param array  $node Node.
	 * @param string $kind Template kind (for the page settings).
	 * @return array
	 */
	public static function node_fields( $node, $kind = 'archive' ) {
		$type = isset( $node['type'] ) ? $node['type'] : 'widget';
		if ( 'page' === $type ) {
			$tabs = self::page_controls( $kind );
		} elseif ( 'section' === $type ) {
			$tabs             = self::section_controls();
			$tabs['advanced'] = self::advanced_controls( 'section' );
		} elseif ( 'column' === $type ) {
			$tabs             = self::column_controls();
			$tabs['advanced'] = self::advanced_controls( 'column' );
		} else {
			$all  = self::widgets();
			$key  = isset( $node['widget'] ) ? $node['widget'] : '';
			$tabs = isset( $all[ $key ] ) ? (array) $all[ $key ]['controls'] : array();
			$tabs['advanced'] = self::advanced_controls( 'widget' );
		}
		$out = array();
		foreach ( $tabs as $sections ) {
			foreach ( (array) $sections as $section ) {
				foreach ( isset( $section['fields'] ) ? (array) $section['fields'] : array() as $key => $field ) {
					$out[ $key ] = $field;
				}
			}
		}
		return $out;
	}

	/**
	 * Settings of a node with defaults filled in (desktop values).
	 *
	 * @param array  $node Node.
	 * @param string $kind Template kind.
	 * @return array
	 */
	public static function settings_of( $node, $kind = 'archive' ) {
		$s      = isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array();
		$extra  = array();
		$all    = self::widgets();
		if ( isset( $node['widget'], $all[ $node['widget'] ]['defaults'] ) ) {
			$extra = (array) $all[ $node['widget'] ]['defaults'];
		}
		foreach ( self::node_fields( $node, $kind ) as $key => $field ) {
			if ( ! array_key_exists( $key, $s ) ) {
				if ( array_key_exists( $key, $extra ) ) {
					$s[ $key ] = $extra[ $key ];
				} elseif ( array_key_exists( 'default', $field ) ) {
					$s[ $key ] = $field['default'];
				}
			}
		}
		return $s;
	}

	/**
	 * Render a stored template.
	 *
	 * @param int   $id  Template ID.
	 * @param array $ctx Context: post, query, design, index, tree (override), editing.
	 * @return string
	 */
	public static function render_template( $id, $ctx = array() ) {
		$id = (int) $id;
		if ( ! $id || in_array( $id, self::$stack, true ) || count( self::$stack ) > 4 ) {
			return '';
		}
		$tree = isset( $ctx['tree'] ) ? self::normalize_tree( $ctx['tree'] ) : self::tree( $id );
		$kind = isset( $ctx['kind'] ) ? $ctx['kind'] : self::kind( $id );
		if ( empty( $ctx['editing'] ) ) {
			self::ensure_css( $id );
		}
		self::$stack[] = $id;
		$html          = self::render_tree( $tree, $id, $kind, $ctx );
		array_pop( self::$stack );
		return $html;
	}

	/**
	 * Render a tree.
	 *
	 * @param array  $tree Tree.
	 * @param int    $tid  Template ID (used in class names).
	 * @param string $kind Kind.
	 * @param array  $ctx  Context.
	 * @return string
	 */
	public static function render_tree( $tree, $tid, $kind, $ctx = array() ) {
		$ctx  = self::context_defaults( $ctx, $tid, $kind, $tree );
		$body = '';
		foreach ( $tree['content'] as $node ) {
			$body .= self::render_node( $node, $ctx );
		}
		self::$front_used = true;
		$page    = self::settings_of(
			array(
				'type'     => 'page',
				'settings' => $tree['settings'],
			),
			$kind
		);
		$classes = array( 'lkbb-template', 'lkbb-tpl-' . (int) $tid, 'lkbb-kind-' . $kind );
		if ( ! empty( $ctx['editing'] ) ) {
			$classes[] = 'lkbb-editing';
		}
		if ( 'card' === $kind ) {
			$post      = $ctx['post'];
			$classes[] = 'lekhana-card-item';
			$classes[] = 'lkbb-card';
			if ( ! empty( $page['hover'] ) ) {
				$classes[] = 'lkbb-card--' . sanitize_html_class( $page['hover'] );
			}
			$link = '';
			if ( ! empty( $page['link_card'] ) && $post ) {
				$classes[] = 'lkbb-card--linked';
				$link      = '<a class="lkbb-card__link" href="' . esc_url( get_permalink( $post ) ) . '" aria-label="' . esc_attr( wp_strip_all_tags( get_the_title( $post ) ) ) . '" tabindex="-1"></a>';
			}
			return '<article class="' . esc_attr( implode( ' ', $classes ) ) . '"' . ( $post ? ' data-id="' . (int) $post->ID . '"' : '' ) . '>' . $link . $body . '</article>';
		}
		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">' . $body . '</div>';
	}

	/**
	 * Fill in the render context.
	 *
	 * @param array  $ctx  Context.
	 * @param int    $tid  Template ID.
	 * @param string $kind Kind.
	 * @param array  $tree Tree.
	 * @return array
	 */
	private static function context_defaults( $ctx, $tid, $kind, $tree ) {
		$ctx = wp_parse_args(
			(array) $ctx,
			array(
				'post'    => null,
				'query'   => null,
				'design'  => null,
				'index'   => 0,
				'editing' => false,
			)
		);
		$ctx['tid']  = (int) $tid;
		$ctx['kind'] = $kind;
		if ( ! $ctx['post'] && in_array( $kind, array( 'single', 'card' ), true ) ) {
			$ctx['post'] = get_post();
		}
		if ( ! $ctx['query'] instanceof WP_Query && isset( $GLOBALS['wp_query'] ) && $GLOBALS['wp_query'] instanceof WP_Query ) {
			$ctx['query'] = $GLOBALS['wp_query'];
		}
		if ( ! is_array( $ctx['design'] ) ) {
			if ( 'single' === $kind ) {
				$ctx['design'] = Lekhana_Design::resolve( 'single', 'tpl-' . $tid, array( 'post' => $ctx['post'] ) );
			} else {
				$ctx['design'] = Lekhana_Design::resolve( 'archive', 'tpl-' . $tid, Lekhana_Layouts::context() );
			}
		}
		$ctx['design'] = wp_parse_args( $ctx['design'], Lekhana_Design::defaults() );
		if ( 'card' === $kind ) {
			// Template settings may change the card options (meta items, excerpt length…).
			$ctx['design'] = self::apply_design_overrides( $ctx['design'], isset( $tree['settings'] ) ? $tree['settings'] : array() );
		}
		return $ctx;
	}

	/**
	 * Wrapper classes and attributes from the Advanced tab.
	 *
	 * @param array  $s       Settings.
	 * @param array  $classes Base classes.
	 * @param string $id      Node ID.
	 * @param array  $ctx     Context.
	 * @return string Attributes (escaped).
	 */
	private static function wrapper_attrs( $s, $classes, $id, $ctx ) {
		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $d ) {
			if ( ! empty( $s[ '_hide_' . $d ] ) ) {
				$classes[] = 'lkbb-hide-' . $d;
			}
		}
		if ( ! empty( $s['_classes'] ) ) {
			foreach ( preg_split( '/\s+/', (string) $s['_classes'] ) as $c ) {
				$classes[] = sanitize_html_class( $c );
			}
		}
		$attrs = '';
		if ( ! empty( $s['_anim'] ) ) {
			$classes[] = 'lkbb-anim';
			$classes[] = 'lkbb-anim--' . sanitize_html_class( $s['_anim'] );
			if ( ! empty( $s['_anim_speed'] ) && 'normal' !== $s['_anim_speed'] ) {
				$classes[] = 'lkbb-anim--' . sanitize_html_class( $s['_anim_speed'] );
			}
			if ( ! empty( $s['_anim_delay'] ) ) {
				$attrs .= ' style="animation-delay:' . absint( $s['_anim_delay'] ) . 'ms"';
			}
		}
		if ( ! empty( $s['_css_id'] ) ) {
			$attrs .= ' id="' . esc_attr( sanitize_html_class( $s['_css_id'] ) ) . '"';
		}
		$attrs .= ' data-lkbb-id="' . esc_attr( $id ) . '"';
		return ' class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '"' . $attrs;
	}

	/**
	 * Render one node.
	 *
	 * @param array $node Node.
	 * @param array $ctx  Context.
	 * @return string
	 */
	public static function render_node( $node, $ctx ) {
		if ( ! is_array( $node ) || empty( $node['id'] ) ) {
			return '';
		}
		$type = isset( $node['type'] ) ? $node['type'] : '';
		$id   = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $node['id'] ) );
		$s    = self::settings_of( $node, $ctx['kind'] );
		if ( 'section' === $type ) {
			$tag     = in_array( isset( $s['tag'] ) ? $s['tag'] : '', array( 'section', 'div', 'header', 'footer', 'aside', 'article', 'nav' ), true ) ? $s['tag'] : 'section';
			$classes = array( 'lkbb-el', 'lkbb-section', 'lkbb-el-' . $id, 'full' === ( isset( $s['layout'] ) ? $s['layout'] : '' ) ? 'lkbb-section--full' : 'lkbb-section--boxed' );
			if ( ! empty( $s['full_content'] ) && 'full' === $s['layout'] ) {
				$classes[] = 'lkbb-section--stretch';
			}
			$stack     = isset( $s['stack'] ) ? $s['stack'] : 'mobile';
			$classes[] = 'lkbb-stack-' . sanitize_html_class( $stack );
			if ( ! empty( $s['reverse'] ) ) {
				$classes[] = 'lkbb-reverse';
			}
			if ( ! empty( $node['inner'] ) ) {
				$classes[] = 'lkbb-section--inner';
			}
			$overlay = '';
			if ( ! empty( $s['overlay'] ) && is_array( $s['overlay'] ) && ( ! empty( $s['overlay']['color'] ) || ! empty( $s['overlay']['image']['url'] ) || ( isset( $s['overlay']['type'] ) && 'gradient' === $s['overlay']['type'] ) ) ) {
				$overlay = '<div class="lkbb-overlay" aria-hidden="true"></div>';
			}
			$inner = '';
			foreach ( isset( $node['children'] ) ? (array) $node['children'] : array() as $col ) {
				$inner .= self::render_node( $col, $ctx );
			}
			return '<' . $tag . self::wrapper_attrs( $s, $classes, $id, $ctx ) . ' data-lkbb-type="section">' . $overlay . '<div class="lkbb-container"><div class="lkbb-row">' . $inner . '</div></div></' . $tag . '>';
		}
		if ( 'column' === $type ) {
			$classes = array( 'lkbb-el', 'lkbb-col', 'lkbb-el-' . $id );
			if ( ! empty( $s['sticky'] ) ) {
				$classes[] = 'lkbb-col--sticky';
			}
			$inner = '';
			foreach ( isset( $node['children'] ) ? (array) $node['children'] : array() as $child ) {
				$inner .= self::render_node( $child, $ctx );
			}
			return '<div' . self::wrapper_attrs( $s, $classes, $id, $ctx ) . ' data-lkbb-type="column"><div class="lkbb-col-inner">' . $inner . '</div></div>';
		}
		$all = self::widgets();
		$key = isset( $node['widget'] ) ? (string) $node['widget'] : '';
		if ( ! isset( $all[ $key ] ) ) {
			if ( $ctx['editing'] ) {
				return '<div class="lkbb-el lkbb-widget lkbb-el-' . esc_attr( $id ) . '" data-lkbb-id="' . esc_attr( $id ) . '" data-lkbb-type="widget"><div class="lkbb-placeholder">' . esc_html__( 'This widget is not available any more (its plugin may be off).', 'lekhana-blogger-pro' ) . '</div></div>';
			}
			return '';
		}
		$def = $all[ $key ];
		$out = '';
		try {
			$out = call_user_func( $def['render'], $s, array_merge( $node, array( 'def' => $def ) ), $ctx );
		} catch ( Throwable $e ) {
			$out = $ctx['editing'] ? '<div class="lkbb-placeholder">' . esc_html( $e->getMessage() ) . '</div>' : '';
		}
		$extra = array();
		if ( is_array( $out ) ) {
			$extra = isset( $out['class'] ) ? (array) $out['class'] : array();
			$out   = isset( $out['html'] ) ? (string) $out['html'] : '';
		}
		$out = (string) $out;
		if ( '' === trim( $out ) ) {
			if ( ! $ctx['editing'] ) {
				return '';
			}
			$out = '<div class="lkbb-placeholder">' . self::icon( $def['icon'], 18 ) . '<span>' . sprintf(
				/* translators: %s: widget name */
				esc_html__( '%s: nothing to show for this preview. It appears on pages where it applies.', 'lekhana-blogger-pro' ),
				esc_html( $def['label'] )
			) . '</span></div>';
		}
		$classes = array_merge( array( 'lkbb-el', 'lkbb-widget', 'lkbb-w-' . sanitize_html_class( str_replace( '_', '-', $key ) ), 'lkbb-el-' . $id ), $extra );
		return '<div' . self::wrapper_attrs( $s, $classes, $id, $ctx ) . ' data-lkbb-type="widget" data-lkbb-widget="' . esc_attr( $key ) . '">' . $out . '</div>';
	}

	/**
	 * Render one node by ID from a tree (live preview of a single change).
	 *
	 * @param array  $tree Tree.
	 * @param string $id   Node ID.
	 * @param int    $tid  Template ID.
	 * @param string $kind Kind.
	 * @param array  $ctx  Context.
	 * @return string|null Null when the node is not found.
	 */
	public static function render_one( $tree, $id, $tid, $kind, $ctx ) {
		$node = self::find_node( $tree['content'], $id );
		if ( ! $node ) {
			return null;
		}
		$ctx = self::context_defaults( $ctx, $tid, $kind, $tree );
		return self::render_node( $node, $ctx );
	}

	/**
	 * Find a node by ID.
	 *
	 * @param array  $nodes Nodes.
	 * @param string $id    ID.
	 * @return array|null
	 */
	public static function find_node( $nodes, $id ) {
		foreach ( (array) $nodes as $n ) {
			if ( isset( $n['id'] ) && (string) $n['id'] === (string) $id ) {
				return $n;
			}
			if ( ! empty( $n['children'] ) ) {
				$found = self::find_node( $n['children'], $id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * Find nodes of one widget type.
	 *
	 * @param array  $nodes  Nodes.
	 * @param string $widget Widget key(s).
	 * @return array
	 */
	public static function find_widgets( $nodes, $widget ) {
		$out = array();
		foreach ( (array) $nodes as $n ) {
			if ( isset( $n['widget'] ) && in_array( $n['widget'], (array) $widget, true ) ) {
				$out[] = $n;
			}
			if ( ! empty( $n['children'] ) ) {
				$out = array_merge( $out, self::find_widgets( $n['children'], $widget ) );
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Widget output.
	 * ------------------------------------------------------------------- */

	/**
	 * Link attributes from a url control.
	 *
	 * @param mixed $link Value.
	 * @param array $ctx  Context.
	 * @return string Escaped attributes, '' when no link.
	 */
	private static function link_attrs( $link, $ctx = array() ) {
		$url = '';
		if ( is_array( $link ) ) {
			$dyn = isset( $link['dynamic'] ) ? (string) $link['dynamic'] : '';
			if ( 'post' === $dyn && ! empty( $ctx['post'] ) ) {
				$url = get_permalink( $ctx['post'] );
			} elseif ( 'home' === $dyn ) {
				$url = get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
			} elseif ( 'archive' === $dyn ) {
				$obj = get_queried_object();
				$url = $obj instanceof WP_Term ? get_term_link( $obj ) : home_url( '/' );
				$url = is_wp_error( $url ) ? home_url( '/' ) : $url;
			} else {
				$url = isset( $link['url'] ) ? (string) $link['url'] : '';
			}
		} else {
			$url = (string) $link;
		}
		if ( '' === $url ) {
			return '';
		}
		$attrs = ' href="' . esc_url( $url ) . '"';
		$rel   = array();
		if ( is_array( $link ) && ! empty( $link['blank'] ) ) {
			$attrs .= ' target="_blank"';
			$rel[]  = 'noopener';
		}
		if ( is_array( $link ) && ! empty( $link['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}
		if ( $rel ) {
			$attrs .= ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"';
		}
		return $attrs;
	}

	/**
	 * Allowed HTML tag from a list.
	 *
	 * @param string $tag     Tag.
	 * @param string $default Fallback.
	 * @return string
	 */
	private static function tag( $tag, $default = 'div' ) {
		return in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ? $tag : $default;
	}

	/**
	 * Heading.
	 *
	 * @param array $s    Settings.
	 * @param array $node Node.
	 * @param array $ctx  Context.
	 * @return string
	 */
	public static function w_heading( $s, $node, $ctx ) {
		$tag  = self::tag( isset( $s['tag'] ) ? $s['tag'] : 'h2', 'h2' );
		$text = nl2br( esc_html( apply_filters( 'lekhana_string', (string) $s['text'], 'builder_heading' ) ) );
		$edit = $ctx['editing'] ? ' data-lkbb-inline="text"' : '';
		$link = self::link_attrs( isset( $s['link'] ) ? $s['link'] : '', $ctx );
		if ( '' !== $link && ! $ctx['editing'] ) {
			$text = '<a' . $link . '>' . $text . '</a>';
		}
		return '<' . $tag . ' class="lkbb-heading"' . $edit . '>' . $text . '</' . $tag . '>';
	}

	/**
	 * Text editor.
	 *
	 * @param array $s    Settings.
	 * @param array $node Node.
	 * @param array $ctx  Context.
	 * @return string
	 */
	public static function w_text( $s, $node, $ctx ) {
		$html = wp_kses_post( (string) apply_filters( 'lekhana_string', (string) $s['html'], 'builder_text' ) );
		return '<div class="lkbb-text"' . ( $ctx['editing'] ? ' data-lkbb-inline="html"' : '' ) . '>' . ( $ctx['editing'] ? $html : do_shortcode( $html ) ) . '</div>';
	}

	/**
	 * Image.
	 *
	 * @param array $s    Settings.
	 * @param array $node Node.
	 * @param array $ctx  Context.
	 * @return string
	 */
	public static function w_image( $s, $node, $ctx ) {
		$img = isset( $s['image'] ) && is_array( $s['image'] ) ? $s['image'] : array();
		$alt = isset( $s['alt'] ) ? (string) $s['alt'] : '';
		$tag = '';
		if ( ! empty( $img['id'] ) && wp_attachment_is_image( (int) $img['id'] ) ) {
			$attr = array( 'class' => 'lkbb-img' );
			if ( '' !== $alt ) {
				$attr['alt'] = $alt;
			}
			$tag = wp_get_attachment_image( (int) $img['id'], isset( $s['size'] ) ? $s['size'] : 'large', false, $attr );
		} elseif ( ! empty( $img['url'] ) ) {
			$tag = '<img class="lkbb-img" src="' . esc_url( $img['url'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
		} elseif ( $ctx['editing'] ) {
			$tag = '<div class="lkbb-img-placeholder">' . self::icon( 'image', 40 ) . '<span>' . esc_html__( 'Choose an image in the panel', 'lekhana-blogger-pro' ) . '</span></div>';
		}
		if ( '' === $tag ) {
			return '';
		}
		$link = self::link_attrs( isset( $s['link'] ) ? $s['link'] : '', $ctx );
		if ( '' !== $link ) {
			$tag = '<a' . $link . '>' . $tag . '</a>';
		}
		$cap = '' !== (string) ( isset( $s['caption'] ) ? $s['caption'] : '' ) ? '<figcaption>' . esc_html( $s['caption'] ) . '</figcaption>' : '';
		return '<figure class="lkbb-figure' . ( ! empty( $s['hover_zoom'] ) ? ' lkbb-zoom' : '' ) . '">' . $tag . $cap . '</figure>';
	}

	/**
	 * Button.
	 *
	 * @param array $s    Settings.
	 * @param array $node Node.
	 * @param array $ctx  Context.
	 * @return string
	 */
	public static function w_button( $s, $node, $ctx ) {
		$link = self::link_attrs( isset( $s['link'] ) ? $s['link'] : '', $ctx );
		$text = '<span class="lkbb-button__text"' . ( $ctx['editing'] ? ' data-lkbb-inline="text"' : '' ) . '>' . esc_html( apply_filters( 'lekhana_string', (string) $s['text'], 'builder_button' ) ) . '</span>';
		$icon = ! empty( $s['icon'] ) ? self::icon( (string) $s['icon'], 18 ) : '';
		$in   = 'before' === ( isset( $s['icon_pos'] ) ? $s['icon_pos'] : 'after' ) ? $icon . $text : $text . $icon;
		$size = in_array( isset( $s['size'] ) ? $s['size'] : 'md', array( 'sm', 'md', 'lg' ), true ) ? $s['size'] : 'md';
		$el   = '' !== $link && ! $ctx['editing'] ? '<a class="lkbb-button lkbb-button--' . $size . '"' . $link . '>' . $in . '</a>' : '<span class="lkbb-button lkbb-button--' . $size . '" role="presentation">' . $in . '</span>';
		$cls  = array();
		foreach ( array( '' => '', '_tablet' => '-t', '_mobile' => '-m' ) as $suffix => $short ) {
			if ( ! empty( $s[ 'align' . $suffix ] ) ) {
				$cls[] = 'lkbb-align' . $short . '-' . sanitize_html_class( $s[ 'align' . $suffix ] );
			}
		}
		return '<div class="lkbb-button-wrap ' . esc_attr( implode( ' ', $cls ) ) . '">' . $el . '</div>';
	}

	/**
	 * Spacer.
	 *
	 * @return string
	 */
	public static function w_spacer() {
		return '<div class="lkbb-spacer"></div>';
	}

	/**
	 * Divider.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public static function w_divider( $s ) {
		$align = in_array( isset( $s['align'] ) ? $s['align'] : 'center', array( 'left', 'center', 'right' ), true ) ? $s['align'] : 'center';
		$text  = isset( $s['text'] ) ? trim( (string) $s['text'] ) : '';
		$inner = '<span class="lkbb-divider__line"></span>';
		if ( '' !== $text ) {
			$inner .= '<span class="lkbb-divider__text">' . esc_html( $text ) . '</span><span class="lkbb-divider__line"></span>';
		}
		return '<div class="lkbb-divider lkbb-divider--' . $align . '" role="separator">' . $inner . '</div>';
	}

	/**
	 * Icon list.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_icon_list( $s, $node, $ctx ) {
		$items = isset( $s['items'] ) && is_array( $s['items'] ) ? $s['items'] : array();
		if ( ! $items ) {
			return '';
		}
		$cls = 'lkbb-icon-list lkbb-icon-list--' . ( 'inline' === ( isset( $s['layout'] ) ? $s['layout'] : '' ) ? 'inline' : 'block' ) . ( ! empty( $s['divider'] ) ? ' lkbb-icon-list--divided' : '' );
		$out = '<ul class="' . esc_attr( $cls ) . '">';
		foreach ( $items as $item ) {
			$icon = ! empty( $item['icon'] ) ? self::icon( (string) $item['icon'], 18 ) : '';
			$text = '<span class="lkbb-icon-list__text">' . esc_html( isset( $item['text'] ) ? (string) $item['text'] : '' ) . '</span>';
			$link = self::link_attrs( isset( $item['link'] ) ? $item['link'] : '', $ctx );
			$row  = $icon . $text;
			if ( '' !== $link && ! $ctx['editing'] ) {
				$row = '<a' . $link . '>' . $row . '</a>';
			}
			$out .= '<li>' . $row . '</li>';
		}
		return $out . '</ul>';
	}

	/**
	 * HTML or shortcode (cleaned when saved).
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_html( $s, $node, $ctx ) {
		$code = isset( $s['code'] ) ? (string) $s['code'] : '';
		if ( '' === trim( $code ) ) {
			return $ctx['editing'] ? '<div class="lkbb-placeholder">' . self::icon( 'code', 18 ) . '<span>' . esc_html__( 'Add HTML or a shortcode in the panel.', 'lekhana-blogger-pro' ) . '</span></div>' : '';
		}
		return '<div class="lkbb-html">' . do_shortcode( $code ) . '</div>';
	}

	/**
	 * Search box.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public static function w_search_form( $s ) {
		$uid = 'lkbb-s-' . wp_unique_id();
		return '<form class="lkbb-search" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '"><label class="screen-reader-text" for="' . esc_attr( $uid ) . '">' . esc_html__( 'Search', 'lekhana-blogger-pro' ) . '</label><input type="search" id="' . esc_attr( $uid ) . '" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr( (string) $s['placeholder'] ) . '" /><button type="submit">' . esc_html( (string) $s['button'] ) . '</button></form>';
	}

	/**
	 * Title of the archive being shown.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private static function archive_title_text( $s ) {
		if ( is_home() || is_front_page() ) {
			if ( ! empty( $s['blog_text'] ) ) {
				return (string) $s['blog_text'];
			}
			$page = (int) get_option( 'page_for_posts' );
			return $page ? get_the_title( $page ) : __( 'Blog', 'lekhana-blogger-pro' );
		}
		if ( is_search() ) {
			/* translators: %s: search words */
			return sprintf( __( 'Search results for "%s"', 'lekhana-blogger-pro' ), get_search_query() );
		}
		$no_prefix = static function () {
			return '';
		};
		if ( empty( $s['prefix'] ) ) {
			add_filter( 'get_the_archive_title_prefix', $no_prefix, 99 );
		}
		$title = wp_strip_all_tags( get_the_archive_title() );
		remove_filter( 'get_the_archive_title_prefix', $no_prefix, 99 );
		return $title;
	}

	/**
	 * Archive title.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public static function w_archive_title( $s ) {
		$tag = self::tag( isset( $s['tag'] ) ? $s['tag'] : 'h1', 'h1' );
		return '<' . $tag . ' class="lkbb-archive-title">' . esc_html( self::archive_title_text( $s ) ) . '</' . $tag . '>';
	}

	/**
	 * Archive description.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public static function w_archive_description( $s ) {
		$desc = get_the_archive_description();
		if ( '' === trim( wp_strip_all_tags( (string) $desc ) ) ) {
			$desc = isset( $s['fallback'] ) ? wpautop( esc_html( $s['fallback'] ) ) : '';
		}
		return '' === trim( (string) $desc ) ? '' : '<div class="lkbb-archive-desc">' . wp_kses_post( $desc ) . '</div>';
	}

	/**
	 * Cover image of a term (Blogger Pro archives or the filter "lkbp_term_cover").
	 *
	 * @param WP_Term $term Term.
	 * @return string URL.
	 */
	public static function term_cover( $term ) {
		$url = '';
		foreach ( array( '_lkbp_cover', '_lkbp_cover_id', '_lkbp_image' ) as $key ) {
			$v = get_term_meta( $term->term_id, $key, true );
			if ( is_numeric( $v ) && (int) $v > 0 ) {
				$url = (string) wp_get_attachment_image_url( (int) $v, 'full' );
			} elseif ( is_string( $v ) && '' !== $v ) {
				$url = $v;
			}
			if ( '' !== $url ) {
				break;
			}
		}
		return (string) apply_filters( 'lkbp_term_cover', $url, $term );
	}

	/**
	 * Category cover header.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_archive_header( $s, $node, $ctx ) {
		$obj   = get_queried_object();
		$title = self::archive_title_text( array() );
		$desc  = '';
		$count = 0;
		$img   = '';
		$color = '';
		if ( $obj instanceof WP_Term ) {
			$desc  = term_description( $obj );
			$count = (int) $obj->count;
			$img   = self::term_cover( $obj );
			$color = (string) get_term_meta( $obj->term_id, '_lkbp_color', true );
			if ( '' === $color && method_exists( 'Lekhana_Cards', 'term_color' ) ) {
				$color = (string) Lekhana_Cards::term_color( $obj );
			}
		} elseif ( $obj instanceof WP_User ) {
			$desc  = get_the_author_meta( 'description', $obj->ID );
			$count = (int) count_user_posts( $obj->ID, Lekhana_Settings::post_types(), true );
			$img   = '';
		} elseif ( isset( $ctx['query'] ) && $ctx['query'] instanceof WP_Query ) {
			$count = (int) $ctx['query']->found_posts;
		}
		if ( '' === $img && ! empty( $s['image']['url'] ) ) {
			$img = (string) $s['image']['url'];
		}
		$style = '';
		if ( '' !== $img ) {
			$style .= 'background-image:url(' . esc_url( $img ) . ');';
		}
		$color = sanitize_hex_color( $color );
		if ( ! empty( $s['use_color'] ) && $color ) {
			$style .= 'background-color:' . $color . ';';
		}
		$out = '<div class="lkbb-cover' . ( '' !== $img ? ' has-image' : '' ) . '" style="' . esc_attr( $style ) . '"><div class="lkbb-cover__inner">';
		$out .= '<h1 class="lkbb-cover__title">' . esc_html( $title ) . '</h1>';
		if ( ! empty( $s['show_desc'] ) && '' !== trim( wp_strip_all_tags( (string) $desc ) ) ) {
			$out .= '<div class="lkbb-cover__desc">' . wp_kses_post( wpautop( $desc ) ) . '</div>';
		}
		if ( ! empty( $s['show_count'] ) && $count ) {
			/* translators: %s: number of articles */
			$out .= '<p class="lkbb-cover__count">' . esc_html( sprintf( _n( '%s article', '%s articles', $count, 'lekhana-blogger-pro' ), number_format_i18n( $count ) ) ) . '</p>';
		}
		return $out . '</div></div>';
	}

	/**
	 * Apply d_* overrides from widget settings onto a design.
	 *
	 * @param array $design Base design.
	 * @param array $s      Settings.
	 * @return array
	 */
	public static function apply_design_overrides( $design, $s ) {
		$schema = Lekhana_Design::schema();
		foreach ( $schema as $key => $def ) {
			if ( ! array_key_exists( 'd_' . $key, $s ) ) {
				continue;
			}
			$v = $s[ 'd_' . $key ];
			if ( null === $v || '' === $v || ( is_array( $v ) && ! $v && 'list' !== $def[1] ) ) {
				continue;
			}
			if ( 'list' === $def[1] && ! is_array( $v ) ) {
				$v = array_filter( array_map( 'trim', explode( ',', (string) $v ) ), 'strlen' );
			}
			if ( 'list' === $def[1] && ! $v ) {
				continue;
			}
			$design[ $key ] = $v;
		}
		return Lekhana_Design::sanitize( $design );
	}

	/**
	 * Number of posts widgets that already took the filter bar's filters on this page.
	 *
	 * @var bool
	 */
	private static $filters_taken = false;

	/**
	 * Filter values from the request (the filter bar).
	 *
	 * @return array
	 */
	public static function request_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public read-only filters of a list.
		$f = array(
			's'      => isset( $_GET['mf_s'] ) ? sanitize_text_field( wp_unslash( $_GET['mf_s'] ) ) : '',
			'cat'    => isset( $_GET['mf_cat'] ) ? sanitize_title( wp_unslash( $_GET['mf_cat'] ) ) : '',
			'tag'    => isset( $_GET['mf_tag'] ) ? sanitize_title( wp_unslash( $_GET['mf_tag'] ) ) : '',
			'author' => isset( $_GET['mf_author'] ) ? absint( $_GET['mf_author'] ) : 0,
			'm'      => isset( $_GET['mf_m'] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_GET['mf_m'] ) ) ) : '',
		);
		// phpcs:enable
		$f['m'] = 6 === strlen( $f['m'] ) ? $f['m'] : '';
		return $f;
	}

	/**
	 * Add filter values to query args.
	 *
	 * @param array $args Args (or a WP_Query to change).
	 * @param array $f    Filters.
	 * @return array
	 */
	private static function apply_filters_to_args( $args, $f ) {
		if ( '' !== $f['s'] ) {
			$args['s'] = $f['s'];
		}
		$tax = isset( $args['tax_query'] ) ? (array) $args['tax_query'] : array();
		if ( '' !== $f['cat'] ) {
			$tax[] = array(
				'taxonomy' => 'category',
				'field'    => 'slug',
				'terms'    => array( $f['cat'] ),
			);
		}
		if ( '' !== $f['tag'] ) {
			$tax[] = array(
				'taxonomy' => 'post_tag',
				'field'    => 'slug',
				'terms'    => array( $f['tag'] ),
			);
		}
		if ( $tax ) {
			$tax['relation']   = 'AND';
			$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Visitor filters.
		}
		if ( $f['author'] ) {
			$args['author'] = $f['author'];
		}
		if ( '' !== $f['m'] ) {
			$args['m'] = $f['m'];
		}
		return $args;
	}

	/**
	 * Query args of a posts widget.
	 *
	 * @param array $s   Settings.
	 * @param array $ctx Context.
	 * @return array|null Null = use the page's own query.
	 */
	public static function posts_query_args( $s, $ctx ) {
		$source = isset( $s['source'] ) ? $s['source'] : 'current';
		$count  = max( 1, min( 60, absint( isset( $s['count'] ) ? $s['count'] : 6 ) ) );
		$post   = isset( $ctx['post'] ) && $ctx['post'] instanceof WP_Post ? $ctx['post'] : null;
		if ( 'current' === $source && isset( $ctx['query'] ) && $ctx['query'] instanceof WP_Query && ! $ctx['query']->is_singular() && 'single' !== $ctx['kind'] ) {
			return null;
		}
		$types = isset( $s['post_types'] ) && is_array( $s['post_types'] ) && $s['post_types'] ? array_values( array_intersect( $s['post_types'], Lekhana_Settings::post_types() ) ) : array( 'post' );
		$args  = array(
			'post_type'           => $types ? $types : array( 'post' ),
			'post_status'         => 'publish',
			'posts_per_page'      => $count,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => in_array( isset( $s['pagination'] ) ? $s['pagination'] : 'none', array( 'none' ), true ),
		);
		$orderby = isset( $s['orderby'] ) ? $s['orderby'] : 'date';
		if ( 'views' === $orderby ) {
			$args['orderby'] = 'date';
			$args['lkbp_orderby_views'] = true;
		} else {
			$args['orderby'] = in_array( $orderby, array( 'date', 'modified', 'title', 'comment_count', 'menu_order', 'rand' ), true ) ? $orderby : 'date';
		}
		$args['order'] = 'ASC' === ( isset( $s['order'] ) ? $s['order'] : 'DESC' ) ? 'ASC' : 'DESC';
		$exclude       = isset( $s['exclude'] ) ? array_map( 'absint', (array) $s['exclude'] ) : array();
		if ( ! empty( $s['skip_current'] ) && $post && 'card' !== $ctx['kind'] ) {
			$exclude[] = (int) $post->ID;
		}
		if ( 'sticky' === $source ) {
			$sticky = array_map( 'absint', (array) get_option( 'sticky_posts', array() ) );
			$sticky = array_diff( $sticky, $exclude );
			if ( ! $sticky ) {
				// No sticky posts: show the most commented recent ones so the area is never empty.
				$args['orderby'] = 'comment_count';
			} else {
				$args['post__in'] = array_values( $sticky );
				$args['orderby']  = 'post__in';
			}
		} elseif ( 'related' === $source ) {
			$by = isset( $s['related_by'] ) ? $s['related_by'] : 'category';
			if ( $post ) {
				$exclude[] = (int) $post->ID;
				if ( 'topic' === $by ) {
					$ids = self::topic_related( $post->ID, $count + 5 );
					if ( $ids ) {
						$args['post__in'] = $ids;
						$args['orderby']  = 'post__in';
					} else {
						$by = 'category';
					}
				}
				if ( 'tag' === $by ) {
					$tags = wp_get_post_terms( $post->ID, 'post_tag', array( 'fields' => 'ids' ) );
					$args['tag__in'] = is_wp_error( $tags ) || ! $tags ? array( 0 ) : $tags;
				} elseif ( 'category' === $by ) {
					$cats = wp_get_post_terms( $post->ID, 'category', array( 'fields' => 'ids' ) );
					if ( ! is_wp_error( $cats ) && $cats ) {
						$args['category__in'] = $cats;
					}
				}
				$args['post_type'] = $post->post_type;
			}
		} elseif ( 'custom' === $source || 'current' === $source ) {
			if ( ! empty( $s['categories'] ) ) {
				$args['category__in'] = array_map( 'absint', (array) $s['categories'] );
			}
			if ( ! empty( $s['tags'] ) ) {
				$args['tag__in'] = array_map( 'absint', (array) $s['tags'] );
			}
			if ( ! empty( $s['authors'] ) ) {
				$args['author__in'] = array_map( 'absint', (array) $s['authors'] );
			}
			if ( ! empty( $s['include'] ) ) {
				$args['post__in'] = array_map( 'absint', (array) $s['include'] );
				if ( 'date' === $args['orderby'] && empty( $s['orderby'] ) ) {
					$args['orderby'] = 'post__in';
				}
			}
			if ( ! empty( $s['offset'] ) ) {
				$args['offset'] = absint( $s['offset'] );
			}
			if ( 'none' !== ( isset( $s['pagination'] ) ? $s['pagination'] : 'none' ) ) {
				$paged         = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
				$args['paged'] = $paged;
				if ( ! empty( $args['offset'] ) ) {
					$args['offset'] = absint( $s['offset'] ) + ( $paged - 1 ) * $count;
				}
			}
			if ( ! self::$filters_taken ) {
				self::$filters_taken = true;
				$args                = self::apply_filters_to_args( $args, self::request_filters() );
			}
		}
		if ( $exclude ) {
			if ( isset( $args['post__in'] ) ) {
				$args['post__in'] = array_values( array_diff( $args['post__in'], $exclude ) );
				if ( ! $args['post__in'] ) {
					$args['post__in'] = array( 0 );
				}
			} else {
				$args['post__not_in'] = array_values( array_unique( $exclude ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Short list chosen by the owner.
			}
		}
		/**
		 * Query args of a builder Posts widget.
		 *
		 * @param array $args Args.
		 * @param array $s    Widget settings.
		 * @param array $ctx  Render context.
		 */
		return (array) apply_filters( 'lkbp_builder_posts_query', $args, $s, $ctx );
	}

	/**
	 * Posts related by topic (content intelligence table, when present).
	 *
	 * @param int $post_id Post.
	 * @param int $limit   How many.
	 * @return int[]
	 */
	private static function topic_related( $post_id, $limit ) {
		global $wpdb;
		$table = $wpdb->prefix . 'lkbp_topics';
		$found = wp_cache_get( 'topic_rel_' . $post_id, 'lkbp_builder' );
		if ( false !== $found ) {
			return $found;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table, cached below.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			wp_cache_set( 'topic_rel_' . $post_id, array(), 'lkbp_builder', HOUR_IN_SECONDS );
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table name, values prepared.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT b.post_id FROM {$table} a JOIN {$table} b ON a.topic_id = b.topic_id AND b.post_id <> a.post_id WHERE a.post_id = %d GROUP BY b.post_id ORDER BY MAX(b.score) DESC LIMIT %d", $post_id, $limit ) );
		$ids = array_map( 'absint', (array) $ids );
		wp_cache_set( 'topic_rel_' . $post_id, $ids, 'lkbp_builder', HOUR_IN_SECONDS );
		return $ids;
	}

	/**
	 * Posts, Featured posts and Related posts widgets.
	 *
	 * @param array $s    Settings.
	 * @param array $node Node.
	 * @param array $ctx  Context.
	 * @return string
	 */
	public static function w_posts( $s, $node, $ctx ) {
		$base = 'archive' === $ctx['kind'] ? $ctx['design'] : Lekhana_Design::resolve( 'archive', isset( $s['layout'] ) ? $s['layout'] : 'grid', Lekhana_Layouts::context() );
		if ( 'single' === $ctx['kind'] ) {
			// Keep the article's colors and fonts so related posts match the article.
			foreach ( array( 'accent_color', 'font_family', 'heading_font' ) as $k ) {
				$base[ $k ] = $ctx['design'][ $k ];
			}
		}
		$design               = self::apply_design_overrides( $base, $s );
		$design['pagination'] = isset( $s['pagination'] ) ? $s['pagination'] : 'none';
		$design['card_template'] = isset( $s['card_template'] ) ? (string) $s['card_template'] : '';
		$design['per_page']   = absint( isset( $s['count'] ) ? $s['count'] : 0 );
		$layouts              = self::list_layouts();
		$layout               = isset( $s['layout'], $layouts[ $s['layout'] ] ) ? $s['layout'] : ( isset( $layouts['grid'] ) ? 'grid' : (string) key( $layouts ) );
		$args                 = self::posts_query_args( $s, $ctx );
		if ( null === $args ) {
			$q = $ctx['query'];
		} else {
			$q = new WP_Query( $args );
		}
		$head = '' !== trim( (string) ( isset( $s['heading'] ) ? $s['heading'] : '' ) ) ? '<h2 class="lkbb-posts__heading">' . esc_html( apply_filters( 'lekhana_string', (string) $s['heading'], 'builder_posts_heading' ) ) . '</h2>' : '';
		if ( ! $q->have_posts() ) {
			$empty = isset( $s['empty'] ) ? (string) $s['empty'] : '';
			if ( null !== $args ) {
				wp_reset_postdata();
			}
			if ( '' === $empty && ! $ctx['editing'] ) {
				return '';
			}
			return $head . '<p class="lkbb-posts__empty">' . esc_html( '' !== $empty ? $empty : __( 'No articles found.', 'lekhana-blogger-pro' ) ) . '</p>';
		}
		$html = '';
		if ( class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'posts' ) ) {
			$html = (string) Lekhana_Render::posts(
				$q,
				$layout,
				$design,
				array(
					'main'     => null === $args && ! $ctx['editing'],
					'query'    => null === $args ? null : $args,
					'context'  => Lekhana_Layouts::context(),
					'heading'  => isset( $s['card_heading'] ) && in_array( $s['card_heading'], array( 'h2', 'h3', 'h4' ), true ) ? $s['card_heading'] : ( 'single' === $ctx['kind'] ? 'h3' : 'h2' ),
					'empty'    => isset( $s['empty'] ) ? (string) $s['empty'] : '',
					'source'   => 'builder',
					'template' => (int) $ctx['tid'],
					'widget'   => isset( $node['id'] ) ? $node['id'] : '',
				)
			);
		} else {
			$html = self::fallback_posts( $q, $layout, $design );
		}
		if ( null !== $args ) {
			wp_reset_postdata();
		}
		return '<div class="lkbb-posts" data-lkbb-posts="1">' . $head . $html . '</div>';
	}

	/**
	 * Simple list when the free plugin's renderer is not available.
	 *
	 * @param WP_Query $q      Query.
	 * @param string   $layout Layout.
	 * @param array    $design Design.
	 * @return string
	 */
	private static function fallback_posts( $q, $layout, $design ) {
		$out = '<div class="lekhana-posts lekhana-l-' . esc_attr( $layout ) . ' ' . esc_attr( Lekhana_Design::classes( $design ) ) . '" style="' . esc_attr( Lekhana_Design::css_vars( $design ) ) . '"><div class="lkbb-fallback-grid">';
		$i   = 0;
		foreach ( $q->posts as $p ) {
			$out .= method_exists( 'Lekhana_Cards', 'card' ) ? Lekhana_Cards::card( $p, $design, $i ) : '<article><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></article>';
			++$i;
		}
		$out .= '</div>';
		if ( in_array( $design['pagination'], array( 'numbers', 'prev_next', 'load_more', 'infinite' ), true ) && $q->max_num_pages > 1 ) {
			$out .= '<nav class="lkbb-pagination">' . paginate_links(
				array(
					'total'   => (int) $q->max_num_pages,
					'current' => max( 1, (int) get_query_var( 'paged' ) ),
				)
			) . '</nav>';
		}
		return $out . '</div>';
	}

	/**
	 * Filter bar.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_filter_bar( $s, $node, $ctx ) {
		$f       = self::request_filters();
		$filters = isset( $s['filters'] ) && is_array( $s['filters'] ) ? $s['filters'] : array();
		if ( ! $filters ) {
			return '';
		}
		$obj    = get_queried_object();
		$action = '';
		if ( $obj instanceof WP_Term ) {
			$action = get_term_link( $obj );
		} elseif ( $obj instanceof WP_User ) {
			$action = get_author_posts_url( $obj->ID );
		} elseif ( $obj instanceof WP_Post ) {
			$action = get_permalink( $obj );
		}
		if ( ! $action || is_wp_error( $action ) ) {
			$action = get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
		}
		$out = '<form class="lkbb-filters" method="get" action="' . esc_url( $action ) . '" data-live="' . ( ! empty( $s['live'] ) ? '1' : '0' ) . '">';
		foreach ( $filters as $key ) {
			switch ( $key ) {
				case 'search':
					$out .= '<label class="lkbb-filters__field lkbb-filters__field--search"><span class="screen-reader-text">' . esc_html__( 'Search words', 'lekhana-blogger-pro' ) . '</span><input type="search" name="mf_s" value="' . esc_attr( $f['s'] ) . '" placeholder="' . esc_attr__( 'Search…', 'lekhana-blogger-pro' ) . '" /></label>';
					break;
				case 'category':
					$cats = get_categories(
						array(
							'hide_empty' => true,
							'number'     => 60,
						)
					);
					if ( 'chips' === ( isset( $s['style'] ) ? $s['style'] : '' ) ) {
						$out .= '<div class="lkbb-filters__chips" role="group" aria-label="' . esc_attr__( 'Category', 'lekhana-blogger-pro' ) . '">';
						$out .= '<label class="lkbb-chip"><input type="radio" name="mf_cat" value="" ' . checked( $f['cat'], '', false ) . ' /><span>' . esc_html__( 'All', 'lekhana-blogger-pro' ) . '</span></label>';
						foreach ( $cats as $c ) {
							$out .= '<label class="lkbb-chip"><input type="radio" name="mf_cat" value="' . esc_attr( $c->slug ) . '" ' . checked( $f['cat'], $c->slug, false ) . ' /><span>' . esc_html( $c->name ) . '</span></label>';
						}
						$out .= '</div>';
					} else {
						$out .= '<label class="lkbb-filters__field"><span class="screen-reader-text">' . esc_html__( 'Category', 'lekhana-blogger-pro' ) . '</span><select name="mf_cat"><option value="">' . esc_html__( 'All categories', 'lekhana-blogger-pro' ) . '</option>';
						foreach ( $cats as $c ) {
							$out .= '<option value="' . esc_attr( $c->slug ) . '" ' . selected( $f['cat'], $c->slug, false ) . '>' . esc_html( $c->name ) . '</option>';
						}
						$out .= '</select></label>';
					}
					break;
				case 'tag':
					$tags = get_tags(
						array(
							'hide_empty' => true,
							'number'     => 80,
							'orderby'    => 'count',
							'order'      => 'DESC',
						)
					);
					if ( $tags && ! is_wp_error( $tags ) ) {
						$out .= '<label class="lkbb-filters__field"><span class="screen-reader-text">' . esc_html__( 'Tag', 'lekhana-blogger-pro' ) . '</span><select name="mf_tag"><option value="">' . esc_html__( 'All tags', 'lekhana-blogger-pro' ) . '</option>';
						foreach ( $tags as $t ) {
							$out .= '<option value="' . esc_attr( $t->slug ) . '" ' . selected( $f['tag'], $t->slug, false ) . '>' . esc_html( $t->name ) . '</option>';
						}
						$out .= '</select></label>';
					}
					break;
				case 'author':
					$authors = get_users(
						array(
							'has_published_posts' => Lekhana_Settings::post_types(),
							'fields'              => array( 'ID', 'display_name' ),
							'number'              => 60,
						)
					);
					$out    .= '<label class="lkbb-filters__field"><span class="screen-reader-text">' . esc_html__( 'Author', 'lekhana-blogger-pro' ) . '</span><select name="mf_author"><option value="">' . esc_html__( 'All authors', 'lekhana-blogger-pro' ) . '</option>';
					foreach ( $authors as $a ) {
						$out .= '<option value="' . (int) $a->ID . '" ' . selected( $f['author'], (int) $a->ID, false ) . '>' . esc_html( $a->display_name ) . '</option>';
					}
					$out .= '</select></label>';
					break;
				case 'date':
					$months = self::months();
					$out   .= '<label class="lkbb-filters__field"><span class="screen-reader-text">' . esc_html__( 'Month', 'lekhana-blogger-pro' ) . '</span><select name="mf_m"><option value="">' . esc_html__( 'Any time', 'lekhana-blogger-pro' ) . '</option>';
					foreach ( $months as $ym => $label ) {
						$out .= '<option value="' . esc_attr( $ym ) . '" ' . selected( $f['m'], (string) $ym, false ) . '>' . esc_html( $label ) . '</option>';
					}
					$out .= '</select></label>';
					break;
			}
		}
		$active = array_filter( $f );
		$out   .= '<button type="submit" class="lkbb-filters__submit">' . esc_html( (string) $s['submit'] ) . '</button>';
		if ( $active ) {
			$out .= '<a class="lkbb-filters__reset" href="' . esc_url( $action ) . '">' . esc_html__( 'Clear', 'lekhana-blogger-pro' ) . '</a>';
		}
		return $out . '</form>';
	}

	/**
	 * Months that have posts: YYYYMM => label.
	 *
	 * @return array
	 */
	private static function months() {
		$cached = wp_cache_get( 'months', 'lkbp_builder' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		$types = Lekhana_Settings::post_types();
		$in    = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholders built above; cached.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT YEAR(post_date) AS y, MONTH(post_date) AS m FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) ORDER BY post_date DESC LIMIT 36", $types ) );
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ sprintf( '%04d%02d', $r->y, $r->m ) ] = date_i18n( 'F Y', mktime( 0, 0, 0, (int) $r->m, 1, (int) $r->y ) );
		}
		wp_cache_set( 'months', $out, 'lkbp_builder', HOUR_IN_SECONDS );
		return $out;
	}

	/**
	 * Pagination of the page's own posts.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_pagination( $s, $node, $ctx ) {
		$q = isset( $ctx['query'] ) && $ctx['query'] instanceof WP_Query ? $ctx['query'] : null;
		if ( ! $q ) {
			return '';
		}
		$total   = (int) $q->max_num_pages;
		$current = max( 1, (int) $q->get( 'paged' ) );
		if ( $total < 2 ) {
			if ( $ctx['editing'] ) {
				return '<nav class="lkbb-pagination"><span class="page-numbers current">1</span><span class="page-numbers">2</span><span class="page-numbers">3</span></nav>';
			}
			return '';
		}
		if ( 'prev_next' === ( isset( $s['type'] ) ? $s['type'] : '' ) ) {
			$out = '<nav class="lkbb-pagination lkbb-pagination--pn">';
			if ( $current > 1 ) {
				$out .= '<a class="page-numbers prev" href="' . esc_url( get_pagenum_link( $current - 1 ) ) . '">' . esc_html( (string) $s['prev'] ) . '</a>';
			}
			if ( $current < $total ) {
				$out .= '<a class="page-numbers next" href="' . esc_url( get_pagenum_link( $current + 1 ) ) . '">' . esc_html( (string) $s['next'] ) . '</a>';
			}
			return $out . '</nav>';
		}
		return '<nav class="lkbb-pagination" aria-label="' . esc_attr__( 'Pages', 'lekhana-blogger-pro' ) . '">' . paginate_links(
			array(
				'total'     => $total,
				'current'   => $current,
				'prev_text' => esc_html( (string) $s['prev'] ),
				'next_text' => esc_html( (string) $s['next'] ),
			)
		) . '</nav>';
	}

	/**
	 * Post of the context (or a recent one while editing).
	 *
	 * @param array $ctx Context.
	 * @return WP_Post|null
	 */
	private static function ctx_post( $ctx ) {
		if ( isset( $ctx['post'] ) && $ctx['post'] instanceof WP_Post ) {
			return $ctx['post'];
		}
		return null;
	}

	/**
	 * Post title.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_post_title( $s, $node, $ctx ) {
		$post = self::ctx_post( $ctx );
		if ( ! $post ) {
			return '';
		}
		$tag   = self::tag( isset( $s['tag'] ) ? $s['tag'] : 'h1', 'h1' );
		$title = esc_html( wp_strip_all_tags( get_the_title( $post ) ) );
		if ( ! empty( $s['link'] ) ) {
			$title = '<a href="' . esc_url( get_permalink( $post ) ) . '">' . $title . '</a>';
		}
		return '<' . $tag . ' class="lkbb-post-title">' . $title . '</' . $tag . '>';
	}

	/**
	 * Featured image.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_featured_image( $s, $node, $ctx ) {
		$post = self::ctx_post( $ctx );
		if ( ! $post ) {
			return '';
		}
		$size = isset( $s['size'] ) ? $s['size'] : 'large';
		$img  = get_the_post_thumbnail( $post, $size, array( 'class' => 'lkbb-featured' ) );
		if ( '' === $img && ! empty( $s['fallback']['id'] ) ) {
			$img = wp_get_attachment_image( (int) $s['fallback']['id'], $size, false, array( 'class' => 'lkbb-featured' ) );
		} elseif ( '' === $img && ! empty( $s['fallback']['url'] ) ) {
			$img = '<img class="lkbb-featured" src="' . esc_url( $s['fallback']['url'] ) . '" alt="" />';
		}
		if ( '' === $img ) {
			return '';
		}
		if ( ! empty( $s['link'] ) ) {
			$img = '<a href="' . esc_url( get_permalink( $post ) ) . '" tabindex="-1">' . $img . '</a>';
		}
		$cap = '';
		if ( ! empty( $s['caption'] ) ) {
			$c   = wp_get_attachment_caption( (int) get_post_thumbnail_id( $post ) );
			$cap = $c ? '<figcaption>' . esc_html( $c ) . '</figcaption>' : '';
		}
		return '<figure class="lkbb-figure' . ( ! empty( $s['hover_zoom'] ) ? ' lkbb-zoom' : '' ) . '">' . $img . $cap . '</figure>';
	}

	/**
	 * One article part from the free renderer (or a simple fallback).
	 *
	 * @param string  $name   Part.
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	public static function part( $name, $post, $design ) {
		if ( class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'part' ) ) {
			return (string) Lekhana_Render::part( $name, $post, $design );
		}
		return self::fallback_part( $name, $post, $design );
	}

	/**
	 * Post content.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_post_content( $s, $node, $ctx ) {
		$post = self::ctx_post( $ctx );
		if ( ! $post ) {
			return '';
		}
		$html = self::part( 'content', $post, $ctx['design'] );
		return '<div class="lkbb-post-content' . ( ! empty( $s['drop_cap'] ) ? ' lkbb-dropcap' : '' ) . '">' . $html . '</div>';
	}

	/**
	 * Excerpt.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_post_excerpt( $s, $node, $ctx ) {
		$post = self::ctx_post( $ctx );
		if ( ! $post ) {
			return '';
		}
		$words = max( 5, absint( isset( $s['words'] ) ? $s['words'] : 30 ) );
		$text  = method_exists( 'Lekhana_Cards', 'excerpt' ) ? Lekhana_Cards::excerpt( $post, $words ) : wp_trim_words( has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), $words );
		return '' === trim( (string) $text ) ? '' : '<p class="lkbb-excerpt">' . esc_html( wp_strip_all_tags( $text ) ) . '</p>';
	}

	/**
	 * Post meta.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_post_meta( $s, $node, $ctx ) {
		$post = self::ctx_post( $ctx );
		if ( ! $post ) {
			return '';
		}
		$design               = $ctx['design'];
		$design['meta_items'] = isset( $s['items'] ) && is_array( $s['items'] ) ? array_values( $s['items'] ) : array();
		$design['date_type']  = isset( $s['date_type'] ) && 'modified' === $s['date_type'] ? 'modified' : 'published';
		if ( ! $design['meta_items'] ) {
			return '';
		}
		$html = method_exists( 'Lekhana_Cards', 'meta_html' ) ? Lekhana_Cards::meta_html( $post, $design ) : self::part( 'meta', $post, $design );
		return '' === trim( wp_strip_all_tags( (string) $html, true ) ) && false === strpos( (string) $html, '<img' ) ? '' : '<div class="lkbb-meta">' . $html . '</div>';
	}

	/**
	 * Categories or tags.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_post_terms( $s, $node, $ctx ) {
		$post = self::ctx_post( $ctx );
		if ( ! $post ) {
			return '';
		}
		$design                   = $ctx['design'];
		$design['category_style'] = in_array( isset( $s['style'] ) ? $s['style'] : '', array( 'text', 'badge', 'colored' ), true ) ? $s['style'] : 'badge';
		$part                     = 'tags' === ( isset( $s['taxonomy'] ) ? $s['taxonomy'] : '' ) ? 'tags' : 'categories';
		if ( method_exists( 'Lekhana_Cards', 'element' ) ) {
			$html = Lekhana_Cards::element( $part, $post, $design );
		} else {
			$html = self::part( $part, $post, $design );
		}
		return '' === trim( (string) $html ) ? '' : '<div class="lkbb-terms lekhana-cat-' . esc_attr( $design['category_style'] ) . '">' . $html . '</div>';
	}

	/**
	 * Generic article part widget (author box, breadcrumbs, TOC, progress, share, prev/next, comments, series).
	 *
	 * @param array $s    Settings.
	 * @param array $node Node.
	 * @param array $ctx  Context.
	 * @return string|array
	 */
	public static function w_part( $s, $node, $ctx ) {
		$post = self::ctx_post( $ctx );
		$name = isset( $node['def']['part'] ) ? (string) $node['def']['part'] : '';
		if ( ! $post || '' === $name ) {
			return '';
		}
		$design = $ctx['design'];
		$force  = array(
			'toc'        => array( 'toc' => ! empty( $s['sticky'] ) ? 'sticky' : 'top' ),
			'progress'   => array( 'progress_bar' => true ),
			'share'      => array( 'share_position' => 'top' ),
			'prev_next'  => array( 'prev_next' => true ),
			'author_bio' => array( 'author_bio' => 'bottom' ),
			'breadcrumbs' => array( 'breadcrumbs' => 'above_title' ),
		);
		if ( isset( $force[ $name ] ) ) {
			$design = array_merge( $design, $force[ $name ] );
		}
		if ( 'share' === $name && ! empty( $s['networks'] ) ) {
			$design['share_networks'] = array_values( (array) $s['networks'] );
		}
		if ( 'comments' === $name && $ctx['editing'] && ! comments_open( $post ) && ! get_comments_number( $post ) ) {
			return '<div class="lkbb-placeholder">' . self::icon( 'comment', 18 ) . '<span>' . esc_html__( 'Comments are closed for this preview article. The comments area shows on articles that allow comments.', 'lekhana-blogger-pro' ) . '</span></div>';
		}
		$html = self::part( $name, $post, $design );
		if ( '' === trim( (string) $html ) ) {
			return '';
		}
		$out = array(
			'html'  => '<div class="lkbb-part lkbb-part--' . esc_attr( str_replace( '_', '-', $name ) ) . '">' . $html . '</div>',
			'class' => array(),
		);
		if ( 'toc' === $name && ! empty( $s['sticky'] ) ) {
			$out['class'][] = 'lkbb-sticky';
		}
		return $out;
	}

	/**
	 * Sidebar.
	 *
	 * @param array $s   Settings.
	 * @param array $node Node.
	 * @param array $ctx Context.
	 * @return string
	 */
	public static function w_sidebar( $s, $node, $ctx ) {
		$id = isset( $s['sidebar'] ) ? (string) $s['sidebar'] : '';
		if ( '' === $id ) {
			$post = self::ctx_post( $ctx );
			$html = $post ? self::part( 'sidebar', $post, array_merge( $ctx['design'], array( 'sidebar' => 'right' ) ) ) : '';
		} else {
			if ( ! is_active_sidebar( $id ) ) {
				return '';
			}
			ob_start();
			dynamic_sidebar( $id );
			$html = (string) ob_get_clean();
		}
		return '' === trim( $html ) ? '' : '<aside class="lkbb-sidebar">' . $html . '</aside>';
	}

	/**
	 * Card element.
	 *
	 * @param array $s    Settings.
	 * @param array $node Node.
	 * @param array $ctx  Context.
	 * @return string
	 */
	public static function w_card_element( $s, $node, $ctx ) {
		$post = self::ctx_post( $ctx );
		$key  = isset( $node['def']['element'] ) ? (string) $node['def']['element'] : '';
		if ( ! $post || '' === $key || ! method_exists( 'Lekhana_Cards', 'element' ) ) {
			return '';
		}
		return Lekhana_Cards::element( $key, $post, $ctx['design'], (int) $ctx['index'] );
	}

	/**
	 * Simple article parts, used only when the free plugin's renderer is missing.
	 *
	 * @param string  $name   Part.
	 * @param WP_Post $post   Post.
	 * @param array   $design Design.
	 * @return string
	 */
	private static function fallback_part( $name, $post, $design ) {
		switch ( $name ) {
			case 'title':
				return '<h1>' . esc_html( get_the_title( $post ) ) . '</h1>';
			case 'image':
				return get_the_post_thumbnail( $post, 'large' );
			case 'meta':
				return method_exists( 'Lekhana_Cards', 'meta_html' ) ? Lekhana_Cards::meta_html( $post, $design ) : esc_html( get_the_date( '', $post ) );
			case 'categories':
			case 'tags':
				$list = get_the_term_list( $post->ID, 'tags' === $name ? 'post_tag' : 'category', '', ' ' );
				return is_string( $list ) ? $list : '';
			case 'content':
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
				return (string) apply_filters( 'the_content', $post->post_content );
			case 'excerpt':
				return '<p>' . esc_html( wp_trim_words( has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( $post->post_content ), 30 ) ) . '</p>';
			case 'progress':
				return '<div class="lkbb-progress" aria-hidden="true"><span></span></div>';
			case 'share':
				$url   = rawurlencode( get_permalink( $post ) );
				$title = rawurlencode( wp_strip_all_tags( get_the_title( $post ) ) );
				$nets  = array(
					'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
					'x'        => 'https://x.com/intent/post?url=' . $url . '&text=' . $title,
					'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
					'whatsapp' => 'https://wa.me/?text=' . $title . '%20' . $url,
					'telegram' => 'https://t.me/share/url?url=' . $url . '&text=' . $title,
					'reddit'   => 'https://www.reddit.com/submit?url=' . $url . '&title=' . $title,
					'email'    => 'mailto:?subject=' . $title . '&body=' . $url,
				);
				$out   = '<div class="lkbb-share">';
				foreach ( (array) $design['share_networks'] as $n ) {
					if ( isset( $nets[ $n ] ) ) {
						$out .= '<a href="' . esc_url( $nets[ $n ] ) . '" target="_blank" rel="noopener nofollow">' . esc_html( isset( self::share_networks()[ $n ] ) ? self::share_networks()[ $n ] : $n ) . '</a>';
					}
				}
				return $out . '</div>';
			case 'author_bio':
				$uid = (int) $post->post_author;
				return '<div class="lkbb-author">' . get_avatar( $uid, 72 ) . '<div><strong>' . esc_html( get_the_author_meta( 'display_name', $uid ) ) . '</strong><p>' . esc_html( get_the_author_meta( 'description', $uid ) ) . '</p></div></div>';
			case 'breadcrumbs':
				$cats = get_the_category( $post->ID );
				$out  = '<nav class="lkbb-crumbs"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'lekhana-blogger-pro' ) . '</a> › ';
				if ( $cats ) {
					$out .= '<a href="' . esc_url( get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a> › ';
				}
				return $out . '<span>' . esc_html( get_the_title( $post ) ) . '</span></nav>';
			case 'prev_next':
				$prev = get_previous_post();
				$next = get_next_post();
				$out  = '<nav class="lkbb-prevnext">';
				if ( $prev ) {
					$out .= '<a href="' . esc_url( get_permalink( $prev ) ) . '">← ' . esc_html( get_the_title( $prev ) ) . '</a>';
				}
				if ( $next ) {
					$out .= '<a href="' . esc_url( get_permalink( $next ) ) . '">' . esc_html( get_the_title( $next ) ) . ' →</a>';
				}
				return $out . '</nav>';
			case 'comments':
				if ( ! comments_open( $post ) && ! get_comments_number( $post ) ) {
					return '';
				}
				ob_start();
				comments_template();
				return (string) ob_get_clean();
			case 'toc':
				if ( ! preg_match_all( '/<h([23])[^>]*>(.*?)<\/h\1>/is', $post->post_content, $m ) ) {
					return '';
				}
				$out = '<nav class="lkbb-toc"><strong>' . esc_html__( 'Contents', 'lekhana-blogger-pro' ) . '</strong><ol>';
				foreach ( $m[2] as $h ) {
					$out .= '<li><a href="#' . esc_attr( sanitize_title( wp_strip_all_tags( $h ) ) ) . '">' . esc_html( wp_strip_all_tags( $h ) ) . '</a></li>';
				}
				return $out . '</ol></nav>';
			case 'sidebar':
				global $wp_registered_sidebars;
				$first = is_array( $wp_registered_sidebars ) ? array_key_first( $wp_registered_sidebars ) : null;
				if ( ! $first || ! is_active_sidebar( $first ) ) {
					return '';
				}
				ob_start();
				dynamic_sidebar( $first );
				return (string) ob_get_clean();
		}
		return '';
	}

	/* ---------------------------------------------------------------------
	 * CSS.
	 * ------------------------------------------------------------------- */

	/**
	 * Breakpoints from the free design (design keys breakpoint_tablet / breakpoint_mobile).
	 *
	 * @param string $kind Template kind.
	 * @return array array( tablet, mobile )
	 */
	public static function breakpoints( $kind = 'archive' ) {
		$d = Lekhana_Design::saved( 'single' === $kind ? 'single' : 'archive' );
		$t = max( 600, min( 1600, (int) $d['breakpoint_tablet'] ) );
		$m = max( 320, min( $t - 1, (int) $d['breakpoint_mobile'] ) );
		return array( $t, $m );
	}

	/**
	 * Clean a CSS color (hex, rgb[a], hsl[a], transparent, currentColor, global:<id>, var(--…)).
	 *
	 * @param mixed $v Value.
	 * @return string '' when invalid.
	 */
	public static function clean_color( $v ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $v ) ) {
			return strtolower( $v );
		}
		if ( preg_match( '/^(rgba?|hsla?)\(\s*[0-9.,%\s\/deg]+\)$/i', $v ) ) {
			return strtolower( preg_replace( '/\s+/', '', $v ) );
		}
		if ( in_array( strtolower( $v ), array( 'transparent', 'currentcolor', 'inherit' ), true ) ) {
			return strtolower( $v );
		}
		if ( preg_match( '/^global:[a-z0-9_\-]+$/', $v ) ) {
			return $v;
		}
		if ( preg_match( '/^var\(--[a-z0-9_\-]+\)$/i', $v ) ) {
			return $v;
		}
		return '';
	}

	/**
	 * Clean a font family list.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function clean_font( $v ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^global:[a-z0-9_\-]+$/', $v ) ) {
			return $v;
		}
		if ( preg_match( '/^var\(--[a-z0-9_\-|]+\)$/i', $v ) ) {
			return $v;
		}
		$v = trim( preg_replace( '/[^a-zA-Z0-9 ,\'"\-_]/', '', $v ) );
		return '' === $v ? 'inherit' : $v;
	}

	/**
	 * Clean a size ("24px", "1.5em", "50%", "2").
	 *
	 * @param mixed $v Value.
	 * @return string '' when invalid.
	 */
	public static function clean_size( $v ) {
		$v = strtolower( trim( (string) $v ) );
		return preg_match( '/^-?(\d+\.?\d*|\.\d+)(px|em|rem|%|vw|vh|ch)?$/', $v ) ? $v : '';
	}

	/**
	 * Color for CSS output (globals become custom properties).
	 *
	 * @param string $v Clean color.
	 * @return string
	 */
	private static function css_color( $v ) {
		$v = self::clean_color( $v );
		if ( 0 === strpos( $v, 'global:' ) ) {
			return 'var(--lkbb-c-' . substr( $v, 7 ) . ')';
		}
		return $v;
	}

	/**
	 * Font for CSS output.
	 *
	 * @param string $v Font.
	 * @return string
	 */
	private static function css_font( $v ) {
		$v = self::clean_font( $v );
		if ( 0 === strpos( $v, 'global:' ) ) {
			return 'var(--lkbb-f-' . substr( $v, 7 ) . ')';
		}
		return $v;
	}

	/**
	 * Normalised value for condition checks.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	private static function cond_norm( $v ) {
		if ( is_bool( $v ) ) {
			return $v ? '1' : '';
		}
		if ( is_array( $v ) ) {
			return wp_json_encode( $v );
		}
		return null === $v ? '' : (string) $v;
	}

	/**
	 * Does a field's condition hold?
	 *
	 * @param array $field Field.
	 * @param array $s     Settings with defaults.
	 * @return bool
	 */
	public static function condition_ok( $field, $s ) {
		if ( empty( $field['condition'] ) ) {
			return true;
		}
		foreach ( (array) $field['condition'] as $key => $want ) {
			$neg = '!' === substr( $key, -1 );
			$key = rtrim( $key, '!' );
			$val = self::cond_norm( isset( $s[ $key ] ) ? $s[ $key ] : '' );
			$ok  = false;
			foreach ( (array) $want as $w ) {
				if ( self::cond_norm( $w ) === $val ) {
					$ok = true;
				}
			}
			if ( $neg ? $ok : ! $ok ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Is a stored value empty (nothing to output)?
	 *
	 * @param mixed $v Value.
	 * @return bool
	 */
	private static function is_empty( $v ) {
		if ( null === $v || '' === $v || false === $v ) {
			return true;
		}
		return is_array( $v ) && ! $v;
	}

	/**
	 * Number to CSS ("0", "12.5").
	 *
	 * @param mixed $n Number.
	 * @return string
	 */
	private static function num( $n ) {
		$n = (float) $n;
		$s = rtrim( rtrim( number_format( $n, 4, '.', '' ), '0' ), '.' );
		return '-0' === $s ? '0' : $s;
	}

	/**
	 * Per-side declarations of a dims value.
	 *
	 * @param string $prop margin, padding, border-radius or border-width.
	 * @param array  $v    Value { t, r, b, l, u }.
	 * @return string
	 */
	private static function dims_css( $prop, $v ) {
		if ( ! is_array( $v ) ) {
			return '';
		}
		$unit  = isset( $v['u'] ) && in_array( $v['u'], array( 'px', 'em', 'rem', '%', 'vh', 'vw' ), true ) ? $v['u'] : 'px';
		$sides = array(
			't' => 'top',
			'r' => 'right',
			'b' => 'bottom',
			'l' => 'left',
		);
		$radii = array(
			't' => 'top-left',
			'r' => 'top-right',
			'b' => 'bottom-right',
			'l' => 'bottom-left',
		);
		$out   = '';
		foreach ( $sides as $k => $side ) {
			if ( ! isset( $v[ $k ] ) || '' === $v[ $k ] || ! is_numeric( $v[ $k ] ) ) {
				continue;
			}
			$val = self::num( $v[ $k ] ) . $unit;
			if ( 'border-radius' === $prop ) {
				$out .= 'border-' . $radii[ $k ] . '-radius:' . $val . ';';
			} elseif ( 'border-width' === $prop ) {
				$out .= 'border-' . $side . '-width:' . $val . ';';
			} else {
				$out .= $prop . '-' . $side . ':' . $val . ';';
			}
		}
		return $out;
	}

	/**
	 * Declarations for one value of one field.
	 *
	 * @param array  $field Field.
	 * @param string $tpl   Declaration template ({v}) or property for dims.
	 * @param mixed  $v     Value.
	 * @return string
	 */
	public static function field_css( $field, $tpl, $v ) {
		$type = $field['type'];
		switch ( $type ) {
			case 'dims':
				return self::dims_css( $tpl, $v );
			case 'typography':
				if ( ! is_array( $v ) ) {
					return '';
				}
				$out = '';
				if ( ! empty( $v['family'] ) && 'inherit' !== $v['family'] ) {
					$out .= 'font-family:' . self::css_font( $v['family'] ) . ';';
				}
				if ( ! empty( $v['size'] ) && '' !== self::clean_size( $v['size'] ) ) {
					$out .= 'font-size:' . self::clean_size( $v['size'] ) . ';';
				}
				if ( ! empty( $v['weight'] ) && preg_match( '/^([1-9]00|normal|bold)$/', (string) $v['weight'] ) ) {
					$out .= 'font-weight:' . $v['weight'] . ';';
				}
				if ( ! empty( $v['lh'] ) && '' !== self::clean_size( $v['lh'] ) ) {
					$out .= 'line-height:' . self::clean_size( $v['lh'] ) . ';';
				}
				if ( isset( $v['ls'] ) && '' !== (string) $v['ls'] && '' !== self::clean_size( $v['ls'] ) ) {
					$out .= 'letter-spacing:' . self::clean_size( $v['ls'] ) . ';';
				}
				if ( ! empty( $v['transform'] ) && in_array( $v['transform'], array( 'none', 'uppercase', 'lowercase', 'capitalize' ), true ) ) {
					$out .= 'text-transform:' . $v['transform'] . ';';
				}
				if ( ! empty( $v['style'] ) && in_array( $v['style'], array( 'normal', 'italic' ), true ) ) {
					$out .= 'font-style:' . $v['style'] . ';';
				}
				if ( ! empty( $v['decoration'] ) && in_array( $v['decoration'], array( 'none', 'underline', 'line-through' ), true ) ) {
					$out .= 'text-decoration:' . $v['decoration'] . ';';
				}
				return $out;
			case 'background':
				if ( ! is_array( $v ) ) {
					return '';
				}
				$out = '';
				if ( isset( $v['type'] ) && 'gradient' === $v['type'] ) {
					$c1 = self::css_color( isset( $v['color'] ) ? $v['color'] : '' );
					$c2 = self::css_color( isset( $v['color2'] ) ? $v['color2'] : '' );
					if ( '' === $c1 || '' === $c2 ) {
						return '';
					}
					$s1 = isset( $v['stop1'] ) && is_numeric( $v['stop1'] ) ? (int) $v['stop1'] : 0;
					$s2 = isset( $v['stop2'] ) && is_numeric( $v['stop2'] ) ? (int) $v['stop2'] : 100;
					if ( isset( $v['gtype'] ) && 'radial' === $v['gtype'] ) {
						$out .= 'background-image:radial-gradient(circle at center,' . $c1 . ' ' . $s1 . '%,' . $c2 . ' ' . $s2 . '%);';
					} else {
						$angle = isset( $v['angle'] ) && is_numeric( $v['angle'] ) ? (int) $v['angle'] : 180;
						$out  .= 'background-image:linear-gradient(' . $angle . 'deg,' . $c1 . ' ' . $s1 . '%,' . $c2 . ' ' . $s2 . '%);';
					}
					return $out;
				}
				$c = self::css_color( isset( $v['color'] ) ? $v['color'] : '' );
				if ( '' !== $c ) {
					$out .= 'background-color:' . $c . ';';
				}
				$url = isset( $v['image']['url'] ) ? esc_url_raw( $v['image']['url'] ) : '';
				if ( '' !== $url ) {
					$url  = str_replace( array( '"', '(', ')', ' ' ), array( '%22', '%28', '%29', '%20' ), $url );
					$out .= 'background-image:url("' . $url . '");';
					$pos  = isset( $v['position'] ) && in_array( $v['position'], self::bg_positions(), true ) ? $v['position'] : 'center center';
					$size = isset( $v['size'] ) && in_array( $v['size'], array( 'cover', 'contain', 'auto' ), true ) ? $v['size'] : 'cover';
					$rep  = isset( $v['repeat'] ) && in_array( $v['repeat'], array( 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ), true ) ? $v['repeat'] : 'no-repeat';
					$out .= 'background-position:' . $pos . ';background-size:' . $size . ';background-repeat:' . $rep . ';';
					if ( ! empty( $v['attachment'] ) && 'fixed' === $v['attachment'] ) {
						$out .= 'background-attachment:fixed;';
					}
				}
				return $out;
			case 'border':
				if ( ! is_array( $v ) || empty( $v['style'] ) ) {
					return '';
				}
				if ( 'none' === $v['style'] ) {
					return 'border-style:none;';
				}
				$style = in_array( $v['style'], array( 'solid', 'dashed', 'dotted', 'double' ), true ) ? $v['style'] : 'solid';
				$out   = 'border-style:' . $style . ';';
				$w     = isset( $v['width'] ) && is_array( $v['width'] ) ? $v['width'] : array();
				$dims  = self::dims_css( 'border-width', $w );
				$out  .= '' !== $dims ? $dims : 'border-width:1px;';
				$c     = self::css_color( isset( $v['color'] ) ? $v['color'] : '' );
				if ( '' !== $c ) {
					$out .= 'border-color:' . $c . ';';
				}
				return $out;
			case 'shadow':
			case 'text_shadow':
				if ( ! is_array( $v ) || empty( $v['on'] ) ) {
					return '';
				}
				$c     = self::css_color( isset( $v['color'] ) ? $v['color'] : '' );
				$c     = '' === $c ? 'rgba(0,0,0,0.15)' : $c;
				$parts = array();
				$keys  = 'shadow' === $type ? array( 'x', 'y', 'blur', 'spread' ) : array( 'x', 'y', 'blur' );
				foreach ( $keys as $k ) {
					$parts[] = self::num( isset( $v[ $k ] ) && is_numeric( $v[ $k ] ) ? $v[ $k ] : 0 ) . 'px';
				}
				$val = ( 'shadow' === $type && ! empty( $v['inset'] ) ? 'inset ' : '' ) . implode( ' ', $parts ) . ' ' . $c;
				return ( 'shadow' === $type ? 'box-shadow:' : 'text-shadow:' ) . $val . ';';
			case 'color':
				$c = self::css_color( $v );
				return '' === $c ? '' : self::fill( $tpl, $c );
			case 'slider':
				if ( is_numeric( $v ) ) {
					$v = self::num( $v );
				}
				$c = self::clean_size( $v );
				return '' === $c ? '' : self::fill( $tpl, $c );
			case 'number':
				return is_numeric( $v ) ? self::fill( $tpl, self::num( $v ) ) : '';
			case 'switch':
				return empty( $v ) ? '' : self::fill( $tpl, '1' );
			default:
				if ( is_array( $v ) ) {
					return '';
				}
				$c = preg_replace( '/[;{}<>"\\\\]/', '', (string) $v );
				return '' === trim( $c ) ? '' : self::fill( $tpl, $c );
		}
	}

	/**
	 * Background positions.
	 *
	 * @return array
	 */
	public static function bg_positions() {
		return array( 'center center', 'top center', 'bottom center', 'center left', 'center right', 'top left', 'top right', 'bottom left', 'bottom right' );
	}

	/**
	 * Fill {v} in a declaration template.
	 *
	 * @param string $tpl Template.
	 * @param string $v   Value.
	 * @return string
	 */
	private static function fill( $tpl, $v ) {
		$out = str_replace( '{v}', $v, (string) $tpl );
		return ';' === substr( $out, -1 ) ? $out : $out . ';';
	}

	/**
	 * CSS rules of one node.
	 *
	 * @param array  $node  Node (type page, section, column or widget).
	 * @param string $sel   Wrapper selector.
	 * @param string $kind  Template kind.
	 * @param array  $rules Rules by device (by reference).
	 * @param array  $custom Custom CSS (by reference).
	 */
	private static function node_css( $node, $sel, $kind, &$rules, &$custom ) {
		$fields = self::node_fields( $node, $kind );
		$s      = self::settings_of( $node, $kind );
		$raw    = isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array();
		foreach ( $fields as $key => $field ) {
			if ( empty( $field['css'] ) || ! is_array( $field['css'] ) || ! self::condition_ok( $field, $s ) ) {
				continue;
			}
			$devices = array( 'd' => $key );
			if ( ! empty( $field['responsive'] ) ) {
				$devices['t'] = $key . '_tablet';
				$devices['m'] = $key . '_mobile';
			}
			foreach ( $devices as $dev => $skey ) {
				$v = 'd' === $dev ? ( isset( $s[ $skey ] ) ? $s[ $skey ] : null ) : ( isset( $raw[ $skey ] ) ? $raw[ $skey ] : null );
				if ( self::is_empty( $v ) ) {
					continue;
				}
				foreach ( $field['css'] as $sel_tpl => $decl_tpl ) {
					$decl = self::field_css( $field, (string) $decl_tpl, $v );
					if ( '' !== $decl ) {
						$rules[ $dev ][] = str_replace( '{w}', $sel, (string) $sel_tpl ) . '{' . $decl . '}';
					}
				}
			}
		}
		if ( ! empty( $raw['_css'] ) && is_string( $raw['_css'] ) ) {
			$custom[] = str_replace( 'selector', $sel, str_replace( '<', '', wp_strip_all_tags( $raw['_css'] ) ) );
		}
	}

	/**
	 * Walk nodes for CSS.
	 *
	 * @param array  $nodes  Nodes.
	 * @param string $root   Template selector.
	 * @param string $kind   Kind.
	 * @param array  $rules  Rules (by reference).
	 * @param array  $custom Custom CSS (by reference).
	 */
	private static function walk_css( $nodes, $root, $kind, &$rules, &$custom ) {
		foreach ( (array) $nodes as $node ) {
			if ( ! is_array( $node ) || empty( $node['id'] ) ) {
				continue;
			}
			$sel = $root . ' .lkbb-el-' . preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $node['id'] ) );
			if ( isset( $node['type'] ) && 'section' === $node['type'] ) {
				self::node_css( $node, $sel, $kind, $rules, $custom );
				$cols = isset( $node['children'] ) ? (array) $node['children'] : array();
				$n    = max( 1, count( $cols ) );
				foreach ( $cols as $col ) {
					if ( ! is_array( $col ) || empty( $col['id'] ) ) {
						continue;
					}
					$csel = $root . ' .lkbb-el-' . preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $col['id'] ) );
					$w    = isset( $col['settings']['width'] ) ? $col['settings']['width'] : '';
					if ( self::is_empty( $w ) ) {
						$rules['d'][] = $csel . '{width:' . self::num( 100 / $n ) . '%;}';
					}
					self::node_css( $col, $csel, $kind, $rules, $custom );
					self::walk_css( isset( $col['children'] ) ? $col['children'] : array(), $root, $kind, $rules, $custom );
				}
			} else {
				self::node_css( $node, $sel, $kind, $rules, $custom );
			}
		}
	}

	/**
	 * The CSS of a template. Mirrors the editor's live CSS (assets/js/builder-css.js) exactly.
	 *
	 * @param array  $tree Tree.
	 * @param int    $tid  Template ID.
	 * @param string $kind Kind.
	 * @return string
	 */
	public static function css( $tree, $tid, $kind ) {
		$tree   = self::normalize_tree( $tree );
		$root   = '.lkbb-tpl-' . (int) $tid;
		$bp     = self::breakpoints( $kind );
		$rules  = array(
			'd' => array(),
			't' => array( $root . ' :where(.lkbb-stack-tablet > .lkbb-container > .lkbb-row) > .lkbb-col{width:100%;}', $root . ' :where(.lkbb-stack-tablet.lkbb-reverse > .lkbb-container) > .lkbb-row{flex-direction:column-reverse;}' ),
			'm' => array( $root . ' :where(.lkbb-stack-mobile > .lkbb-container > .lkbb-row, .lkbb-stack-tablet > .lkbb-container > .lkbb-row) > .lkbb-col{width:100%;}', $root . ' :where(.lkbb-stack-mobile.lkbb-reverse > .lkbb-container) > .lkbb-row{flex-direction:column-reverse;}' ),
		);
		$custom = array();
		self::node_css(
			array(
				'type'     => 'page',
				'id'       => 'page',
				'settings' => $tree['settings'],
			),
			$root,
			$kind,
			$rules,
			$custom
		);
		self::walk_css( $tree['content'], $root, $kind, $rules, $custom );
		$out = implode( "\n", $rules['d'] );
		$out .= "\n@media (max-width:" . $bp[0] . "px){\n" . implode( "\n", $rules['t'] ) . "\n}";
		$out .= "\n@media (max-width:" . $bp[1] . "px){\n" . implode( "\n", $rules['m'] ) . "\n}";
		$hide = array(
			'desktop' => '(min-width:' . ( $bp[0] + 1 ) . 'px)',
			'tablet'  => '(min-width:' . ( $bp[1] + 1 ) . 'px) and (max-width:' . $bp[0] . 'px)',
			'mobile'  => '(max-width:' . $bp[1] . 'px)',
		);
		foreach ( $hide as $dev => $mq ) {
			$out .= "\n@media " . $mq . '{' . $root . ':not(.lkbb-editing) .lkbb-hide-' . $dev . '{display:none !important;}' . $root . '.lkbb-editing .lkbb-hide-' . $dev . '{opacity:.35;}}';
		}
		if ( $custom ) {
			$out .= "\n" . implode( "\n", $custom );
		}
		return ltrim( $out, "\n" );
	}

	/**
	 * Generate, cache and write the CSS of a template.
	 *
	 * @param int        $id   Template ID.
	 * @param array|null $tree Tree (null = stored).
	 * @return string
	 */
	public static function build_css( $id, $tree = null ) {
		$tree = null === $tree ? self::tree( $id ) : $tree;
		$css  = self::css( $tree, $id, self::kind( $id ) );
		update_post_meta( $id, self::META_CSS, wp_slash( $css ) );
		$ver = substr( md5( $css ), 0, 10 );
		update_post_meta( $id, self::META_CSS_VER, $ver );
		$file = self::css_file( $id );
		if ( $file ) {
			if ( ! self::write_file( $file['path'], "/* Lekhana Blogger Pro – layout template {$id} */\n" . $css ) ) {
				update_post_meta( $id, self::META_CSS_VER, 'inline' );
			}
		}
		return $css;
	}

	/**
	 * Path and URL of a template's CSS file.
	 *
	 * @param int $id Template ID.
	 * @return array|null
	 */
	public static function css_file( $id ) {
		$up = wp_upload_dir( null, false );
		if ( ! empty( $up['error'] ) ) {
			return null;
		}
		return array(
			'path' => trailingslashit( $up['basedir'] ) . 'lekhana/builder-' . (int) $id . '.css',
			'url'  => set_url_scheme( trailingslashit( $up['baseurl'] ) . 'lekhana/builder-' . (int) $id . '.css' ),
		);
	}

	/**
	 * Write a file with the WordPress filesystem API (direct method only; otherwise the CSS is printed inline).
	 *
	 * @param string $path Path.
	 * @param string $data Contents.
	 * @return bool
	 */
	private static function write_file( $path, $data ) {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( 'direct' !== get_filesystem_method( array(), dirname( $path ) ) && ! is_dir( dirname( $path ) ) && 'direct' !== get_filesystem_method() ) {
			return false;
		}
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return false;
		}
		if ( ! wp_mkdir_p( dirname( $path ) ) ) {
			return false;
		}
		return (bool) $wp_filesystem->put_contents( $path, $data, FS_CHMOD_FILE );
	}

	/**
	 * Make sure a template's CSS is on the page: enqueued before wp_head, printed inline after it.
	 *
	 * @param int $id Template ID.
	 */
	public static function ensure_css( $id ) {
		$id = (int) $id;
		if ( isset( self::$css_done[ $id ] ) ) {
			return;
		}
		self::$css_done[ $id ] = true;
		$css = (string) get_post_meta( $id, self::META_CSS, true );
		if ( '' === $css && '' !== (string) get_post_meta( $id, self::META_TREE, true ) ) {
			$css = self::build_css( $id );
		}
		if ( null !== self::$css_collect ) {
			self::$css_collect .= "\n" . $css;
			return;
		}
		self::front_base();
		$ver  = (string) get_post_meta( $id, self::META_CSS_VER, true );
		$file = 'inline' === $ver ? null : self::css_file( $id );
		if ( $file && ! file_exists( $file['path'] ) ) {
			self::build_css( $id );
			$ver  = (string) get_post_meta( $id, self::META_CSS_VER, true );
			$file = 'inline' === $ver || ! file_exists( $file['path'] ) ? null : $file;
		}
		if ( ! did_action( 'wp_head' ) ) {
			if ( $file ) {
				wp_enqueue_style( 'lkbb-tpl-' . $id, $file['url'], array( 'lkbb-builder-front' ), $ver );
			} else {
				wp_register_style( 'lkbb-tpl-' . $id, false, array( 'lkbb-builder-front' ), LKBP_VERSION );
				wp_enqueue_style( 'lkbb-tpl-' . $id );
				wp_add_inline_style( 'lkbb-tpl-' . $id, $css );
			}
			return;
		}
		// Late (inside the page): print it right here.
		if ( ! wp_style_is( 'lkbb-builder-front', 'done' ) ) {
			wp_print_styles( 'lkbb-builder-front' );
		}
		if ( $file ) {
			printf( '<link rel="stylesheet" id="lkbb-tpl-%1$d-css" href="%2$s" media="all" />', (int) $id, esc_url( add_query_arg( 'ver', $ver, $file['url'] ) ) ); // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- The page head is already printed; this template appeared inside the content.
		} else {
			echo '<style id="lkbb-tpl-' . (int) $id . '-css">' . wp_strip_all_tags( $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated CSS from cleaned values.
		}
	}

	/**
	 * Register and enqueue the shared front-end styles and script.
	 */
	public static function front_base() {
		if ( ! wp_style_is( 'lkbb-builder-front', 'registered' ) ) {
			wp_register_style( 'lkbb-builder-front', LKBP_URL . 'assets/css/builder-front.css', array(), lkbp_asset_version( 'assets/css/builder-front.css' ) );
			wp_add_inline_style( 'lkbb-builder-front', self::globals_css() );
			wp_register_script(
				'lkbb-builder-front',
				LKBP_URL . 'assets/js/builder-front.js',
				array(),
				lkbp_asset_version( 'assets/js/builder-front.js' ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		wp_enqueue_style( 'lkbb-builder-front' );
		wp_enqueue_script( 'lkbb-builder-front' );
		if ( class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'enqueue' ) ) {
			Lekhana_Render::enqueue();
		}
	}

	/* ---------------------------------------------------------------------
	 * Sanitizing.
	 * ------------------------------------------------------------------- */

	/**
	 * Clean a tree from the editor.
	 *
	 * @param array  $tree Tree.
	 * @param string $kind Kind.
	 * @return array
	 */
	public static function sanitize_tree( $tree, $kind ) {
		$tree  = self::normalize_tree( is_array( $tree ) ? $tree : array() );
		$seen  = array();
		$count = 0;
		$out   = array(
			'version'  => 1,
			'settings' => self::sanitize_settings(
				array(
					'type'     => 'page',
					'settings' => $tree['settings'],
				),
				$kind
			),
			'content'  => array(),
		);
		foreach ( $tree['content'] as $node ) {
			$clean = self::sanitize_node( $node, 'root', $kind, $seen, $count );
			if ( $clean ) {
				$out['content'][] = $clean;
			}
		}
		return $out;
	}

	/**
	 * Clean one node.
	 *
	 * @param mixed  $node  Node.
	 * @param string $where root, section, column or inner (column of an inner section).
	 * @param string $kind  Kind.
	 * @param array  $seen  IDs used (by reference).
	 * @param int    $count Nodes so far (by reference).
	 * @return array|null
	 */
	private static function sanitize_node( $node, $where, $kind, &$seen, &$count ) {
		if ( ! is_array( $node ) || ++$count > 3000 ) {
			return null;
		}
		$type = isset( $node['type'] ) ? (string) $node['type'] : '';
		$id   = isset( $node['id'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $node['id'] ) ) : '';
		$id   = substr( $id, 0, 12 );
		if ( '' === $id || isset( $seen[ $id ] ) ) {
			$id = strtolower( wp_generate_password( 7, false, false ) );
		}
		$seen[ $id ] = true;
		if ( 'root' === $where || ( 'column' === $where && 'section' === $type ) ) {
			if ( 'section' !== $type ) {
				return null;
			}
			$out = array(
				'id'       => $id,
				'type'     => 'section',
				'settings' => self::sanitize_settings( $node, $kind ),
				'children' => array(),
			);
			if ( 'column' === $where ) {
				$out['inner'] = true;
			}
			foreach ( array_slice( isset( $node['children'] ) ? (array) $node['children'] : array(), 0, 6 ) as $col ) {
				$c = self::sanitize_node( $col, 'column' === $where ? 'innersection' : 'section', $kind, $seen, $count );
				if ( $c ) {
					$out['children'][] = $c;
				}
			}
			return $out;
		}
		if ( 'section' === $where || 'innersection' === $where ) {
			if ( 'column' !== $type ) {
				return null;
			}
			$out = array(
				'id'       => $id,
				'type'     => 'column',
				'settings' => self::sanitize_settings( $node, $kind ),
				'children' => array(),
			);
			foreach ( isset( $node['children'] ) ? (array) $node['children'] : array() as $child ) {
				$c = self::sanitize_node( $child, 'innersection' === $where ? 'innercolumn' : 'column', $kind, $seen, $count );
				if ( $c ) {
					$out['children'][] = $c;
				}
			}
			return $out;
		}
		if ( 'widget' !== $type ) {
			return null;
		}
		$key = isset( $node['widget'] ) ? sanitize_key( $node['widget'] ) : '';
		if ( '' === $key ) {
			return null;
		}
		if ( ! isset( self::widgets()[ $key ] ) ) {
			// Keep widgets of a module that is switched off, so nothing is lost.
			return array(
				'id'       => $id,
				'type'     => 'widget',
				'widget'   => $key,
				'settings' => isset( $node['settings'] ) && is_array( $node['settings'] ) ? map_deep( $node['settings'], 'sanitize_text_field' ) : array(),
			);
		}
		return array(
			'id'       => $id,
			'type'     => 'widget',
			'widget'   => $key,
			'settings' => self::sanitize_settings( array_merge( $node, array( 'widget' => $key ) ), $kind ),
		);
	}

	/**
	 * Clean the settings of a node against its controls.
	 *
	 * @param array  $node Node.
	 * @param string $kind Kind.
	 * @return array|object
	 */
	public static function sanitize_settings( $node, $kind ) {
		$in     = isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array();
		$fields = self::node_fields( $node, $kind );
		$out    = array();
		foreach ( $in as $key => $value ) {
			$key  = (string) $key;
			$base = preg_replace( '/_(tablet|mobile)$/', '', $key );
			if ( isset( $fields[ $key ] ) ) {
				$field = $fields[ $key ];
			} elseif ( $base !== $key && isset( $fields[ $base ] ) && ! empty( $fields[ $base ]['responsive'] ) ) {
				$field = $fields[ $base ];
			} else {
				continue;
			}
			if ( 'note' === $field['type'] ) {
				continue;
			}
			$clean = self::sanitize_value( $field, $value );
			if ( null !== $clean ) {
				$out[ $key ] = $clean;
			}
		}
		return $out;
	}

	/**
	 * Clean one value.
	 *
	 * @param array $field Field.
	 * @param mixed $v     Value.
	 * @return mixed Null to drop.
	 */
	public static function sanitize_value( $field, $v ) {
		$num = static function ( $x ) {
			return is_numeric( $x ) ? (string) ( 0 + $x ) : '';
		};
		$dims = static function ( $x, $units ) use ( $num ) {
			$x = is_array( $x ) ? $x : array();
			$o = array();
			foreach ( array( 't', 'r', 'b', 'l' ) as $k ) {
				$o[ $k ] = isset( $x[ $k ] ) ? $num( $x[ $k ] ) : '';
			}
			$o['u']      = isset( $x['u'] ) && in_array( $x['u'], $units, true ) ? $x['u'] : ( $units ? $units[0] : 'px' );
			$o['linked'] = ! empty( $x['linked'] );
			return $o;
		};
		switch ( $field['type'] ) {
			case 'text':
				if ( is_array( $v ) ) {
					return null;
				}
				return sanitize_text_field( (string) $v );
			case 'textarea':
				return is_array( $v ) ? null : sanitize_textarea_field( (string) $v );
			case 'wysiwyg':
				return is_array( $v ) ? null : wp_kses_post( (string) $v );
			case 'code':
				if ( is_array( $v ) ) {
					return null;
				}
				if ( isset( $field['lang'] ) && 'css' === $field['lang'] ) {
					return str_replace( '<', '', wp_strip_all_tags( (string) $v ) );
				}
				return current_user_can( 'unfiltered_html' ) ? (string) $v : wp_kses_post( (string) $v );
			case 'number':
				return $num( $v );
			case 'slider':
				if ( is_numeric( $v ) ) {
					$v = (string) ( 0 + $v );
				}
				return self::clean_size( $v );
			case 'select':
			case 'choose':
				$v = is_scalar( $v ) ? (string) $v : '';
				if ( '' === $v ) {
					return '';
				}
				if ( isset( $field['source'] ) && 'card_templates' === $field['source'] ) {
					return preg_match( '/^tpl-\d+$/', $v ) ? $v : '';
				}
				return isset( $field['choices'] ) && array_key_exists( $v, (array) $field['choices'] ) ? $v : null;
			case 'color':
				return self::clean_color( $v );
			case 'switch':
				return ! empty( $v ) && 'false' !== $v && '0' !== $v;
			case 'dims':
				return $dims( $v, isset( $field['units'] ) ? (array) $field['units'] : array( 'px' ) );
			case 'typography':
				$v   = is_array( $v ) ? $v : array();
				$out = array();
				if ( isset( $v['family'] ) && '' !== $v['family'] ) {
					$out['family'] = self::clean_font( $v['family'] );
				}
				foreach ( array( 'size', 'lh', 'ls' ) as $k ) {
					if ( isset( $v[ $k ] ) && '' !== self::clean_size( $v[ $k ] ) ) {
						$out[ $k ] = self::clean_size( $v[ $k ] );
					}
				}
				if ( isset( $v['weight'] ) && preg_match( '/^([1-9]00|normal|bold)$/', (string) $v['weight'] ) ) {
					$out['weight'] = (string) $v['weight'];
				}
				foreach ( array(
					'transform'  => array( 'none', 'uppercase', 'lowercase', 'capitalize' ),
					'style'      => array( 'normal', 'italic' ),
					'decoration' => array( 'none', 'underline', 'line-through' ),
				) as $k => $ok ) {
					if ( isset( $v[ $k ] ) && in_array( $v[ $k ], $ok, true ) ) {
						$out[ $k ] = $v[ $k ];
					}
				}
				return $out;
			case 'background':
				$v   = is_array( $v ) ? $v : array();
				$out = array(
					'type' => isset( $v['type'] ) && 'gradient' === $v['type'] ? 'gradient' : 'classic',
				);
				foreach ( array( 'color', 'color2' ) as $k ) {
					if ( isset( $v[ $k ] ) && '' !== self::clean_color( $v[ $k ] ) ) {
						$out[ $k ] = self::clean_color( $v[ $k ] );
					}
				}
				if ( ! empty( $v['image']['url'] ) ) {
					$out['image'] = array(
						'id'  => isset( $v['image']['id'] ) ? absint( $v['image']['id'] ) : 0,
						'url' => esc_url_raw( $v['image']['url'] ),
					);
				}
				if ( isset( $v['position'] ) && in_array( $v['position'], self::bg_positions(), true ) ) {
					$out['position'] = $v['position'];
				}
				if ( isset( $v['size'] ) && in_array( $v['size'], array( 'cover', 'contain', 'auto' ), true ) ) {
					$out['size'] = $v['size'];
				}
				if ( isset( $v['repeat'] ) && in_array( $v['repeat'], array( 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ), true ) ) {
					$out['repeat'] = $v['repeat'];
				}
				if ( isset( $v['attachment'] ) && 'fixed' === $v['attachment'] ) {
					$out['attachment'] = 'fixed';
				}
				if ( isset( $v['gtype'] ) && 'radial' === $v['gtype'] ) {
					$out['gtype'] = 'radial';
				}
				foreach ( array( 'angle', 'stop1', 'stop2' ) as $k ) {
					if ( isset( $v[ $k ] ) && is_numeric( $v[ $k ] ) ) {
						$out[ $k ] = (int) $v[ $k ];
					}
				}
				return $out;
			case 'border':
				$v = is_array( $v ) ? $v : array();
				return array(
					'style' => isset( $v['style'] ) && in_array( $v['style'], array( '', 'none', 'solid', 'dashed', 'dotted', 'double' ), true ) ? $v['style'] : '',
					'width' => $dims( isset( $v['width'] ) ? $v['width'] : array(), array( 'px' ) ),
					'color' => isset( $v['color'] ) ? self::clean_color( $v['color'] ) : '',
				);
			case 'shadow':
			case 'text_shadow':
				$v   = is_array( $v ) ? $v : array();
				$out = array(
					'on'    => ! empty( $v['on'] ),
					'color' => isset( $v['color'] ) ? self::clean_color( $v['color'] ) : '',
				);
				foreach ( array( 'x', 'y', 'blur', 'spread' ) as $k ) {
					$out[ $k ] = isset( $v[ $k ] ) ? $num( $v[ $k ] ) : '';
				}
				$out['inset'] = ! empty( $v['inset'] );
				return $out;
			case 'image':
				$v = is_array( $v ) ? $v : array();
				if ( empty( $v['url'] ) && empty( $v['id'] ) ) {
					return array();
				}
				return array(
					'id'  => isset( $v['id'] ) ? absint( $v['id'] ) : 0,
					'url' => isset( $v['url'] ) ? esc_url_raw( $v['url'] ) : '',
				);
			case 'url':
				$v   = is_array( $v ) ? $v : array( 'url' => is_scalar( $v ) ? (string) $v : '' );
				$dyn = isset( $v['dynamic'] ) ? (string) $v['dynamic'] : '';
				return array(
					'url'      => isset( $v['url'] ) ? esc_url_raw( $v['url'] ) : '',
					'blank'    => ! empty( $v['blank'] ),
					'nofollow' => ! empty( $v['nofollow'] ),
					'dynamic'  => isset( $field['dynamic'] ) && array_key_exists( $dyn, (array) $field['dynamic'] ) ? $dyn : '',
				);
			case 'repeater':
				$rows = array();
				foreach ( array_slice( is_array( $v ) ? $v : array(), 0, 100 ) as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$clean = array();
					foreach ( (array) $field['fields'] as $k => $sub ) {
						if ( isset( $row[ $k ] ) ) {
							$c = self::sanitize_value( $sub, $row[ $k ] );
							if ( null !== $c ) {
								$clean[ $k ] = $c;
							}
						}
					}
					$rows[] = $clean;
				}
				return $rows;
			case 'sortable':
			case 'checklist':
				$ok  = isset( $field['choices'] ) ? array_map( 'strval', array_keys( (array) $field['choices'] ) ) : array();
				$out = array();
				foreach ( is_array( $v ) ? $v : array() as $item ) {
					$item = (string) $item;
					if ( in_array( $item, $ok, true ) && ! in_array( $item, $out, true ) ) {
						$out[] = $item;
					}
				}
				return $out;
			case 'query':
				return array_values( array_unique( array_filter( array_map( 'absint', array_slice( is_array( $v ) ? $v : array(), 0, 300 ) ) ) ) );
			case 'icon':
				$v = is_scalar( $v ) ? (string) $v : '';
				return '' === $v || isset( self::icon_paths()[ $v ] ) ? $v : '';
		}
		return null;
	}

	/* ---------------------------------------------------------------------
	 * Front end.
	 * ------------------------------------------------------------------- */

	/**
	 * Builder template ID this request shows (archive or single), 0 = none.
	 *
	 * @return int
	 */
	public static function current_template() {
		static $cache = null;
		if ( null !== $cache && did_action( 'wp' ) ) {
			return $cache;
		}
		$id = 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview key, checked by the free plugin.
		$preview = isset( $_GET['lekhana_preview_layout'] ) ? sanitize_key( wp_unslash( $_GET['lekhana_preview_layout'] ) ) : '';
		if ( is_singular( Lekhana_Settings::post_types() ) ) {
			$key = '' !== $preview && current_user_can( 'edit_posts' ) ? $preview : Lekhana_Layouts::for_post( get_queried_object() );
			$id  = self::id_from_key( $key );
		} elseif ( is_home() || is_archive() || is_search() ) {
			$key = '' !== $preview && current_user_can( 'edit_posts' ) ? $preview : Lekhana_Layouts::for_archive();
			$id  = self::id_from_key( $key );
		}
		if ( $id && ! isset( self::published()[ $id ] ) && ! ( '' !== $preview && current_user_can( 'edit_post', $id ) ) ) {
			$id = 0;
		}
		if ( did_action( 'wp' ) ) {
			$cache = $id;
		}
		return $id;
	}

	/**
	 * Load the CSS of the template (and card templates) used on this page in the head.
	 */
	public static function front_assets() {
		if ( is_admin() ) {
			return;
		}
		$id = self::current_template();
		if ( $id ) {
			self::ensure_css( $id );
		}
		// Card template chosen for archive cards on the Layouts screen.
		if ( is_home() || is_archive() || is_search() ) {
			$design = Lekhana_Design::resolve( 'archive', Lekhana_Layouts::for_archive(), Lekhana_Layouts::context() );
			$card   = isset( $design['card_template'] ) ? self::id_from_key( $design['card_template'] ) : 0;
			if ( $card && isset( self::published( 'card' )[ $card ] ) ) {
				self::ensure_css( $card );
			}
		}
		if ( $id ) {
			// Card templates chosen inside this template's posts widgets.
			foreach ( self::find_widgets( self::tree( $id )['content'], array( 'posts', 'featured_posts', 'related' ) ) as $w ) {
				$card = isset( $w['settings']['card_template'] ) ? self::id_from_key( $w['settings']['card_template'] ) : 0;
				if ( $card && isset( self::published( 'card' )[ $card ] ) ) {
					self::ensure_css( $card );
				}
			}
		}
	}

	/**
	 * Body classes: full-width sections need the page to hide sideways overflow.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		$id = self::current_template();
		if ( $id ) {
			$classes[] = 'lkbb-builder-page';
			$classes[] = 'lkbb-builder-tpl-' . $id;
		}
		return $classes;
	}

	/**
	 * Use the posts count of the template's first Posts widget for the page's own query,
	 * and apply the filter bar to it.
	 *
	 * @param WP_Query $q Query.
	 */
	public static function pre_get_posts( $q ) {
		if ( is_admin() || ! $q->is_main_query() || $q->is_singular() || ! ( $q->is_home() || $q->is_archive() || $q->is_search() ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview key.
		$preview = isset( $_GET['lekhana_preview_layout'] ) ? sanitize_key( wp_unslash( $_GET['lekhana_preview_layout'] ) ) : '';
		$key     = '' !== $preview ? $preview : Lekhana_Layouts::for_archive();
		$id      = self::id_from_key( $key );
		if ( ! $id ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Editor canvas, checked in frame_request().
			$id = isset( $_GET['lkbp_frame'] ) ? absint( $_GET['lkbp_frame'] ) : 0;
			if ( ! $id || 'archive' !== self::kind( $id ) ) {
				return;
			}
		}
		$tree = self::tree( $id );
		foreach ( self::find_widgets( $tree['content'], 'posts' ) as $w ) {
			$s = self::settings_of( $w, 'archive' );
			if ( 'current' === $s['source'] ) {
				$q->set( 'posts_per_page', max( 1, min( 60, absint( $s['count'] ) ) ) );
				break;
			}
		}
		if ( self::find_widgets( $tree['content'], 'filter_bar' ) ) {
			$f = self::request_filters();
			if ( array_filter( $f ) ) {
				self::$filters_taken = true;
				$args                = self::apply_filters_to_args( array( 'tax_query' => $q->get( 'tax_query' ) ? $q->get( 'tax_query' ) : array() ), $f );
				foreach ( $args as $k => $v ) {
					$q->set( $k, $v );
				}
			}
		}
	}

	/**
	 * Small things in the footer.
	 */
	public static function footer() {
		if ( self::$front_used && ! wp_script_is( 'lkbb-builder-front', 'enqueued' ) && ! wp_script_is( 'lkbb-builder-front', 'done' ) ) {
			self::front_base();
		}
	}

	/**
	 * Print a full page around the callback's output (the free renderer, or a simple wrapper).
	 *
	 * @param callable $callback Prints the content.
	 */
	public static function page( $callback ) {
		if ( class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'page' ) ) {
			Lekhana_Render::page( $callback );
			return;
		}
		include LKBP_DIR . 'templates/builder-page.php';
	}

	/**
	 * If the free plugin's renderer is not there yet, show builder layouts ourselves.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function template_fallback( $template ) {
		if ( class_exists( 'Lekhana_Render' ) && method_exists( 'Lekhana_Render', 'page' ) ) {
			return $template;
		}
		$id = self::current_template();
		if ( ! $id ) {
			return $template;
		}
		self::$fallback_id = $id;
		return LKBP_DIR . 'templates/builder-page.php';
	}

	/**
	 * Pages in a builder layout: print the template as the whole page body (no list wrapper or
	 * archive header from the free plugin, the template has its own).
	 *
	 * @param string $file  Page template file.
	 * @param array  $state kind, layout, design.
	 * @return string
	 */
	public static function page_template( $file, $state ) {
		$id = is_array( $state ) && isset( $state['layout'] ) ? self::id_from_key( (string) $state['layout'] ) : 0;
		if ( ! $id || self::kind( $id ) !== $state['kind'] ) {
			return $file;
		}
		self::$fallback_id     = $id;
		self::$fallback_design = isset( $state['design'] ) && is_array( $state['design'] ) ? $state['design'] : null;
		return LKBP_DIR . 'templates/builder-page.php';
	}

	/**
	 * Design of the page shown by builder-page.php.
	 *
	 * @var array|null
	 */
	public static $fallback_design = null;

	/**
	 * Template shown by the fallback page.
	 *
	 * @var int
	 */
	public static $fallback_id = 0;

	/* ---------------------------------------------------------------------
	 * Editor canvas (the real page in an iframe).
	 * ------------------------------------------------------------------- */

	/**
	 * Is this request the editor's canvas?
	 *
	 * @return int Template ID or 0.
	 */
	public static function frame_id() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked right here.
		if ( empty( $_GET['lkbp_frame'] ) || empty( $_GET['lkbp_nonce'] ) ) {
			return 0;
		}
		$id = absint( $_GET['lkbp_frame'] );
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['lkbp_nonce'] ) ), 'lkbp_frame_' . $id ) ) {
			return 0;
		}
		// phpcs:enable
		return current_user_can( self::cap() ) && current_user_can( 'edit_post', $id ) ? $id : 0;
	}

	/**
	 * Prepare the canvas request.
	 */
	public static function frame_request() {
		$id = self::frame_id();
		if ( ! $id ) {
			return;
		}
		show_admin_bar( false );
		add_filter( 'template_include', array( __CLASS__, 'frame_template' ), 9999 );
		add_action(
			'wp_enqueue_scripts',
			static function () use ( $id ) {
				self::front_base();
				wp_enqueue_style( 'lkbb-builder-frame', LKBP_URL . 'assets/css/builder-frame.css', array( 'lkbb-builder-front' ), lkbp_asset_version( 'assets/css/builder-frame.css' ) );
				wp_enqueue_script( 'lkbb-builder-frame', LKBP_URL . 'assets/js/builder-frame.js', array(), lkbp_asset_version( 'assets/js/builder-frame.js' ), true );
				wp_localize_script(
					'lkbb-builder-frame',
					'lkbpFrame',
					array(
						'id'   => $id,
						'kind' => self::kind( $id ),
						'i18n' => array(
							'drop'      => __( 'Drop a widget here', 'lekhana-blogger-pro' ),
							'empty'     => __( 'Your template is empty', 'lekhana-blogger-pro' ),
							'emptyHelp' => __( 'Drag a widget from the left, or add a section and choose its columns.', 'lekhana-blogger-pro' ),
							'add'       => __( 'Add section', 'lekhana-blogger-pro' ),
							'edit'      => __( 'Edit', 'lekhana-blogger-pro' ),
							'move'      => __( 'Drag to move', 'lekhana-blogger-pro' ),
							'duplicate' => __( 'Duplicate', 'lekhana-blogger-pro' ),
							'remove'    => __( 'Delete', 'lekhana-blogger-pro' ),
							'section'   => __( 'Section', 'lekhana-blogger-pro' ),
							'column'    => __( 'Column', 'lekhana-blogger-pro' ),
							'addCol'    => __( 'Add column', 'lekhana-blogger-pro' ),
							'loading'   => __( 'Loading the preview…', 'lekhana-blogger-pro' ),
						),
					)
				);
			},
			30
		);
	}

	/**
	 * Canvas template.
	 *
	 * @return string
	 */
	public static function frame_template() {
		return LKBP_DIR . 'templates/builder-frame.php';
	}

	/* ---------------------------------------------------------------------
	 * REST.
	 * ------------------------------------------------------------------- */

	/**
	 * Routes (namespace lkbp/v1).
	 */
	public static function routes() {
		$can      = static function () {
			return current_user_can( self::cap() );
		};
		$can_edit = static function ( WP_REST_Request $r ) {
			$id = (int) $r['id'];
			return current_user_can( self::cap() ) && self::CPT === get_post_type( $id ) && current_user_can( 'edit_post', $id );
		};
		register_rest_route(
			self::NS,
			'/builder/templates',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_list' ),
					'permission_callback' => $can,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_create' ),
					'permission_callback' => $can,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/builder/templates/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'rest_get' ),
					'permission_callback' => $can_edit,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_save' ),
					'permission_callback' => $can_edit,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_delete' ),
					'permission_callback' => $can_edit,
				),
			)
		);
		foreach ( array( 'autosave', 'duplicate', 'assign', 'export' ) as $action ) {
			register_rest_route(
				self::NS,
				'/builder/templates/(?P<id>\d+)/' . $action,
				array(
					'methods'             => 'export' === $action ? 'GET' : 'POST',
					'callback'            => array( __CLASS__, 'rest_' . $action ),
					'permission_callback' => $can_edit,
				)
			);
		}
		register_rest_route(
			self::NS,
			'/builder/preview',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_preview' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			self::NS,
			'/builder/frame-url',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_frame_url' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			self::NS,
			'/builder/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_search' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			self::NS,
			'/builder/globals',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_globals' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			self::NS,
			'/builder/starters',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_starters' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			self::NS,
			'/builder/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_import' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * Summary of a template for lists.
	 *
	 * @param WP_Post $p Template post.
	 * @return array
	 */
	public static function summary( $p ) {
		$kind  = self::kind( $p->ID );
		$key   = 'tpl-' . $p->ID;
		$used  = array();
		if ( 'archive' === $kind && Lekhana_Settings::get( 'archive_layout' ) === $key ) {
			$used[] = __( 'Blog and archive pages', 'lekhana-blogger-pro' );
		}
		if ( 'single' === $kind && Lekhana_Settings::get( 'single_layout' ) === $key ) {
			$used[] = __( 'All articles (default)', 'lekhana-blogger-pro' );
		}
		$draft = (int) get_post_meta( $p->ID, self::META_DRAFT_T, true );
		return array(
			'id'        => (int) $p->ID,
			'title'     => get_the_title( $p ),
			'kind'      => $kind,
			'status'    => $p->post_status,
			'modified'  => mysql2date( 'U', $p->post_modified_gmt ),
			'draft'     => $draft,
			'used'      => $used,
			'posts'     => 'single' === $kind ? self::posts_using( $key ) : 0,
			'edit'      => admin_url( 'admin.php?page=lekhana-builder&edit=' . $p->ID ),
			'tree'      => self::tree( $p->ID, true ),
		);
	}

	/**
	 * Number of posts that use a layout of their own.
	 *
	 * @param string $key Layout key.
	 * @return int
	 */
	public static function posts_using( $key ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Small count for the templates screen.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", Lekhana_Layouts::META, $key ) );
	}

	/**
	 * GET /builder/templates.
	 *
	 * @return array
	 */
	public static function rest_list() {
		$posts = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 300,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);
		return array_map( array( __CLASS__, 'summary' ), $posts );
	}

	/**
	 * POST /builder/templates: title, kind, starter (file key) or tree.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_create( WP_REST_Request $r ) {
		$kind = sanitize_key( (string) $r['kind'] );
		$tree = array();
		$title = sanitize_text_field( (string) $r['title'] );
		if ( ! empty( $r['starter'] ) ) {
			$starter = self::starter( sanitize_key( (string) $r['starter'] ) );
			if ( ! $starter ) {
				return new WP_Error( 'lkbp_starter', __( 'That starter template was not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
			}
			$kind  = $starter['kind'];
			$tree  = self::fresh_ids( $starter['tree'] );
			$title = '' !== $title ? $title : $starter['title'];
		}
		$id = self::create( $title, $kind, $tree, 'publish' === $r['status'] ? 'publish' : 'draft' );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( ! empty( $r['starter'] ) ) {
			update_post_meta( $id, self::META_STARTER, sanitize_key( (string) $r['starter'] ) );
		}
		return self::summary( get_post( $id ) );
	}

	/**
	 * GET /builder/templates/<id>.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_get( WP_REST_Request $r ) {
		$id  = (int) $r['id'];
		$out = self::summary( get_post( $id ) );
		$out['live']  = self::tree( $id );
		$out['tree']  = self::tree( $id, true );
		$out['saved'] = (int) get_post_meta( $id, self::META_DRAFT_T, true );
		return $out;
	}

	/**
	 * POST /builder/templates/<id>: tree, title, status (publish|draft).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_save( WP_REST_Request $r ) {
		$id     = (int) $r['id'];
		$status = (string) $r['status'];
		$title  = isset( $r['title'] ) ? sanitize_text_field( (string) $r['title'] ) : '';
		$update = array( 'ID' => $id );
		if ( '' !== $title ) {
			$update['post_title'] = $title;
		}
		if ( 'publish' === $status ) {
			$update['post_status'] = 'publish';
		} elseif ( 'unpublish' === $status ) {
			$update['post_status'] = 'draft';
		}
		wp_update_post( $update );
		if ( is_array( $r['tree'] ) ) {
			$live = 'publish' === $status || ( 'publish' === get_post_status( $id ) && 'draft' !== $status );
			self::store( $id, $r['tree'], $live ? 'live' : 'draft' );
		}
		if ( isset( $r['preview'] ) && is_array( $r['preview'] ) ) {
			update_post_meta( $id, self::META_PREVIEW, array_map( 'sanitize_text_field', array_map( 'strval', array_slice( $r['preview'], 0, 4 ) ) ) );
		}
		self::flush_cache();
		if ( class_exists( 'Lekhana_Activity' ) ) {
			Lekhana_Activity::log( $id, 'publish' === $status ? 'template_published' : 'template_saved', array( 'title' => get_the_title( $id ) ), 'template' );
		}
		return self::rest_get( $r );
	}

	/**
	 * POST /builder/templates/<id>/autosave: tree.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_autosave( WP_REST_Request $r ) {
		$id = (int) $r['id'];
		if ( ! is_array( $r['tree'] ) ) {
			return array( 'saved' => 0 );
		}
		$clean = self::sanitize_tree( $r['tree'], self::kind( $id ) );
		update_post_meta( $id, self::META_DRAFT, wp_slash( wp_json_encode( $clean ) ) );
		update_post_meta( $id, self::META_DRAFT_T, time() );
		return array( 'saved' => time() );
	}

	/**
	 * DELETE /builder/templates/<id> (moves it to the trash; layouts using it fall back to the default).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_delete( WP_REST_Request $r ) {
		$id  = (int) $r['id'];
		$key = 'tpl-' . $id;
		$fix = array();
		if ( Lekhana_Settings::get( 'archive_layout' ) === $key ) {
			$fix['archive_layout'] = 'theme';
		}
		if ( Lekhana_Settings::get( 'single_layout' ) === $key ) {
			$fix['single_layout'] = 'theme';
		}
		if ( $fix ) {
			Lekhana_Settings::update( $fix );
		}
		wp_trash_post( $id );
		self::flush_cache();
		return array( 'deleted' => $id );
	}

	/**
	 * POST /builder/templates/<id>/duplicate.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_duplicate( WP_REST_Request $r ) {
		$id  = (int) $r['id'];
		/* translators: %s: template name */
		$new = self::create( sprintf( __( '%s (copy)', 'lekhana-blogger-pro' ), get_the_title( $id ) ), self::kind( $id ), self::fresh_ids( self::tree( $id, true ) ) );
		return is_wp_error( $new ) ? $new : self::summary( get_post( $new ) );
	}

	/**
	 * POST /builder/templates/<id>/assign: as = blog | single_default | posts (ids) | category (term_id) | card_default | none.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_assign( WP_REST_Request $r ) {
		$id   = (int) $r['id'];
		$kind = self::kind( $id );
		$key  = 'tpl-' . $id;
		$as   = sanitize_key( (string) $r['as'] );
		if ( 'publish' !== get_post_status( $id ) ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'publish',
				)
			);
			self::flush_cache();
		}
		$done = 0;
		if ( 'blog' === $as && 'archive' === $kind ) {
			Lekhana_Settings::update( array( 'archive_layout' => $key ) );
			$done = 1;
		} elseif ( 'single_default' === $as && 'single' === $kind ) {
			Lekhana_Settings::update( array( 'single_layout' => $key ) );
			$done = 1;
		} elseif ( 'posts' === $as && 'single' === $kind ) {
			foreach ( array_slice( array_map( 'absint', (array) $r['ids'] ), 0, 500 ) as $pid ) {
				if ( $pid && current_user_can( 'edit_post', $pid ) ) {
					$old = (string) get_post_meta( $pid, Lekhana_Layouts::META, true );
					update_post_meta( $pid, Lekhana_Layouts::META, $key );
					if ( class_exists( 'Lekhana_Activity' ) && $old !== $key ) {
						Lekhana_Activity::log(
							$pid,
							'layout_changed',
							array(
								'from' => $old,
								'to'   => $key,
							)
						);
					}
					++$done;
				}
			}
		} elseif ( 'category' === $as && 'archive' === $kind ) {
			$term = get_term( absint( $r['term_id'] ) );
			if ( $term && ! is_wp_error( $term ) && current_user_can( 'edit_term', $term->term_id ) ) {
				update_term_meta( $term->term_id, Lekhana_Layouts::TERM_META, $key );
				$done = 1;
			}
		} elseif ( 'card_default' === $as && 'card' === $kind ) {
			$design                  = Lekhana_Design::saved( 'archive' );
			$design['card_template'] = $key;
			Lekhana_Design::save( 'archive', $design );
			$done = 1;
		}
		if ( ! $done ) {
			return new WP_Error( 'lkbp_assign', __( 'Nothing was changed.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		return array(
			'done'     => $done,
			'template' => self::summary( get_post( $id ) ),
		);
	}

	/**
	 * GET /builder/templates/<id>/export.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_export( WP_REST_Request $r ) {
		$id = (int) $r['id'];
		return array(
			'format'  => 'lekhana-template',
			'version' => 1,
			'title'   => get_the_title( $id ),
			'kind'    => self::kind( $id ),
			'tree'    => self::tree( $id, true ),
		);
	}

	/**
	 * POST /builder/import: a file made by "Export".
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_import( WP_REST_Request $r ) {
		$data = $r->get_json_params();
		if ( ! is_array( $data ) || ! isset( $data['format'] ) || 'lekhana-template' !== $data['format'] || ! isset( $data['tree'] ) ) {
			return new WP_Error( 'lkbp_import', __( 'This file is not a Lekhana layout template.', 'lekhana-blogger-pro' ), array( 'status' => 400 ) );
		}
		$id = self::create( isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '', isset( $data['kind'] ) ? sanitize_key( $data['kind'] ) : 'archive', self::fresh_ids( (array) $data['tree'] ) );
		return is_wp_error( $id ) ? $id : self::summary( get_post( $id ) );
	}

	/**
	 * Give every node a new ID (starters and copies).
	 *
	 * @param array $tree Tree.
	 * @return array
	 */
	public static function fresh_ids( $tree ) {
		$tree = self::normalize_tree( $tree );
		$walk = static function ( $nodes ) use ( &$walk ) {
			$out = array();
			foreach ( (array) $nodes as $n ) {
				if ( ! is_array( $n ) ) {
					continue;
				}
				$n['id'] = strtolower( wp_generate_password( 7, false, false ) );
				if ( ! empty( $n['children'] ) ) {
					$n['children'] = $walk( $n['children'] );
				}
				$out[] = $n;
			}
			return $out;
		};
		$tree['content'] = $walk( $tree['content'] );
		return $tree;
	}

	/**
	 * Set up WordPress globals for a preview context and return the render context.
	 *
	 * @param string $kind Kind.
	 * @param array  $c    Context: type (single|home|category|tag|author|search), id, s.
	 * @return array
	 */
	public static function setup_context( $kind, $c ) {
		$type = isset( $c['type'] ) ? sanitize_key( $c['type'] ) : '';
		$id   = isset( $c['id'] ) ? absint( $c['id'] ) : 0;
		if ( 'archive' !== $kind ) {
			$post = $id ? get_post( $id ) : null;
			if ( ! $post || ! current_user_can( 'read_post', $post->ID ) ) {
				$recent = get_posts(
					array(
						'post_type'      => Lekhana_Settings::post_types(),
						'posts_per_page' => 1,
						'post_status'    => 'publish',
					)
				);
				$post   = $recent ? $recent[0] : null;
			}
			if ( $post ) {
				$q                       = new WP_Query(
					array(
						'p'         => $post->ID,
						'post_type' => $post->post_type,
					)
				);
				$GLOBALS['wp_query']     = $q; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Preview renders as if this post's page was open.
				$GLOBALS['wp_the_query'] = $q; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Same.
				$GLOBALS['post']         = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Same.
				setup_postdata( $post );
				if ( $q->have_posts() ) {
					$q->the_post();
				}
			}
			return array(
				'post'  => $post,
				'query' => $GLOBALS['wp_query'],
			);
		}
		$args = array(
			'post_type'   => 'post',
			'post_status' => 'publish',
		);
		if ( 'category' === $type && $id ) {
			$args = array( 'cat' => $id );
		} elseif ( 'tag' === $type && $id ) {
			$args = array( 'tag_id' => $id );
		} elseif ( 'author' === $type && $id ) {
			$args = array( 'author' => $id );
		} elseif ( 'search' === $type ) {
			$args = array( 's' => isset( $c['s'] ) && '' !== $c['s'] ? sanitize_text_field( $c['s'] ) : 'a' );
		}
		$args['paged'] = 1;
		$tid           = isset( $c['tid'] ) ? absint( $c['tid'] ) : 0;
		if ( $tid ) {
			foreach ( self::find_widgets( isset( $c['tree']['content'] ) ? $c['tree']['content'] : array(), 'posts' ) as $w ) {
				$s = self::settings_of( $w, 'archive' );
				if ( 'current' === $s['source'] ) {
					$args['posts_per_page'] = max( 1, min( 60, absint( $s['count'] ) ) );
					break;
				}
			}
		}
		$q                       = new WP_Query( $args );
		$GLOBALS['wp_query']     = $q; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Preview renders as if this archive was open.
		$GLOBALS['wp_the_query'] = $q; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Same.
		return array(
			'post'  => null,
			'query' => $q,
		);
	}

	/**
	 * POST /builder/preview: template_id, tree, context, element (optional) → html (+ css of card templates used).
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_preview( WP_REST_Request $r ) {
		$tid = absint( $r['template_id'] );
		if ( ! $tid || self::CPT !== get_post_type( $tid ) || ! current_user_can( 'edit_post', $tid ) ) {
			return new WP_Error( 'lkbp_preview', __( 'Template not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		$kind    = self::kind( $tid );
		$tree    = self::sanitize_tree( is_array( $r['tree'] ) ? $r['tree'] : array(), $kind );
		$c       = is_array( $r['context'] ) ? $r['context'] : array();
		$c['tid']  = $tid;
		$c['tree'] = $tree;
		$ctx            = self::setup_context( $kind, $c );
		$ctx['editing'] = true;
		$ctx['tree']    = $tree;
		$ctx['kind']    = $kind;
		self::$css_collect = '';
		self::$stack[]     = $tid;
		$element           = isset( $r['element'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $r['element'] ) ) : '';
		if ( '' !== $element ) {
			$html = self::render_one( $tree, $element, $tid, $kind, $ctx );
		} else {
			$html = self::render_tree( $tree, $tid, $kind, $ctx );
		}
		array_pop( self::$stack );
		$css               = self::$css_collect;
		self::$css_collect = null;
		wp_reset_postdata();
		return array(
			'html'      => null === $html ? '' : $html,
			'found'     => null !== $html,
			'extra_css' => $css,
			'tree'      => $tree,
		);
	}

	/**
	 * GET /builder/frame-url: template_id, type, id → URL of the canvas page.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_frame_url( WP_REST_Request $r ) {
		$tid = absint( $r['template_id'] );
		if ( ! $tid || ! current_user_can( 'edit_post', $tid ) ) {
			return new WP_Error( 'lkbp_frame', __( 'Template not found.', 'lekhana-blogger-pro' ), array( 'status' => 404 ) );
		}
		return array( 'url' => self::frame_url( $tid, sanitize_key( (string) $r['type'] ), absint( $r['id'] ), sanitize_text_field( (string) $r['s'] ) ) );
	}

	/**
	 * URL of the canvas page for a context.
	 *
	 * @param int    $tid  Template ID.
	 * @param string $type Context type.
	 * @param int    $id   Object ID.
	 * @param string $s    Search words.
	 * @return string
	 */
	public static function frame_url( $tid, $type = '', $id = 0, $s = '' ) {
		$kind = self::kind( $tid );
		$url  = '';
		if ( 'archive' !== $kind ) {
			$post = $id ? get_post( $id ) : null;
			if ( ! $post ) {
				$recent = get_posts(
					array(
						'post_type'      => Lekhana_Settings::post_types(),
						'posts_per_page' => 1,
						'post_status'    => 'publish',
					)
				);
				$post   = $recent ? $recent[0] : null;
			}
			$url = $post ? get_permalink( $post ) : home_url( '/' );
		} elseif ( 'category' === $type || 'tag' === $type ) {
			$link = get_term_link( (int) $id );
			$url  = is_wp_error( $link ) ? '' : $link;
		} elseif ( 'author' === $type && $id ) {
			$url = get_author_posts_url( $id );
		} elseif ( 'search' === $type ) {
			$url = add_query_arg( 's', '' !== $s ? $s : 'a', home_url( '/' ) );
		}
		if ( '' === $url ) {
			$url = get_option( 'page_for_posts' ) && 'page' === get_option( 'show_on_front' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
		}
		return add_query_arg(
			array(
				'lkbp_frame' => $tid,
				'lkbp_nonce' => wp_create_nonce( 'lkbp_frame_' . $tid ),
			),
			$url
		);
	}

	/**
	 * GET /builder/search: what (post|category|post_tag|author), q, ids.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_search( WP_REST_Request $r ) {
		$what = sanitize_key( (string) $r['what'] );
		$q    = sanitize_text_field( (string) $r['q'] );
		$ids  = array_filter( array_map( 'absint', explode( ',', (string) $r['ids'] ) ) );
		$out  = array();
		if ( 'post' === $what ) {
			$args = array(
				'post_type'      => Lekhana_Settings::post_types(),
				'post_status'    => array( 'publish', 'future', 'draft', 'private' ),
				'posts_per_page' => 20,
			);
			if ( $ids ) {
				$args['post__in']       = $ids;
				$args['posts_per_page'] = count( $ids );
			} elseif ( '' !== $q ) {
				$args['s'] = $q;
			}
			foreach ( get_posts( $args ) as $p ) {
				$out[] = array(
					'id'    => $p->ID,
					'label' => '' !== $p->post_title ? $p->post_title : __( '(no title)', 'lekhana-blogger-pro' ),
					'note'  => get_the_date( '', $p ),
				);
			}
		} elseif ( 'author' === $what ) {
			$args = array(
				'number'              => 20,
				'has_published_posts' => Lekhana_Settings::post_types(),
				'fields'              => array( 'ID', 'display_name' ),
			);
			if ( $ids ) {
				$args['include'] = $ids;
				unset( $args['has_published_posts'] );
			} elseif ( '' !== $q ) {
				$args['search'] = '*' . $q . '*';
			}
			foreach ( get_users( $args ) as $u ) {
				$out[] = array(
					'id'    => (int) $u->ID,
					'label' => $u->display_name,
				);
			}
		} elseif ( in_array( $what, array( 'category', 'post_tag' ), true ) ) {
			$args = array(
				'taxonomy'   => $what,
				'hide_empty' => false,
				'number'     => 30,
			);
			if ( $ids ) {
				$args['include'] = $ids;
			} elseif ( '' !== $q ) {
				$args['search'] = $q;
			}
			$terms = get_terms( $args );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
				$out[] = array(
					'id'    => (int) $t->term_id,
					'label' => $t->name,
					'note'  => (string) $t->count,
				);
			}
		}
		return $out;
	}

	/**
	 * POST /builder/globals.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_globals( WP_REST_Request $r ) {
		return array(
			'globals' => self::save_globals( (array) $r->get_json_params() ),
			'fonts'   => self::fonts(),
		);
	}

	/* ---------------------------------------------------------------------
	 * Starter templates (templates/builder-starters/*.json).
	 * ------------------------------------------------------------------- */

	/**
	 * Starter templates.
	 *
	 * @return array key => array( title, kind, desc, layout, tree )
	 */
	public static function starters() {
		static $list = null;
		if ( null !== $list ) {
			return $list;
		}
		$list  = array();
		$files = glob( LKBP_DIR . 'templates/builder-starters/*.json' );
		foreach ( (array) $files as $file ) {
			$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file shipped with the plugin.
			if ( ! is_array( $data ) || empty( $data['tree'] ) ) {
				continue;
			}
			$key          = sanitize_key( basename( $file, '.json' ) );
			$list[ $key ] = array(
				'key'    => $key,
				'title'  => isset( $data['title'] ) ? (string) $data['title'] : $key,
				'kind'   => isset( $data['kind'] ) ? (string) $data['kind'] : 'archive',
				'desc'   => isset( $data['desc'] ) ? (string) $data['desc'] : '',
				'layout' => isset( $data['layout'] ) ? (string) $data['layout'] : '',
				'order'  => isset( $data['order'] ) ? (int) $data['order'] : 50,
				'tree'   => $data['tree'],
			);
		}
		uasort(
			$list,
			static function ( $a, $b ) {
				return array( $a['kind'], $a['order'] ) <=> array( $b['kind'], $b['order'] );
			}
		);
		return $list;
	}

	/**
	 * One starter.
	 *
	 * @param string $key Key.
	 * @return array|null
	 */
	public static function starter( $key ) {
		$all = self::starters();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * GET /builder/starters.
	 *
	 * @return array
	 */
	public static function rest_starters() {
		return array_values( self::starters() );
	}
}
