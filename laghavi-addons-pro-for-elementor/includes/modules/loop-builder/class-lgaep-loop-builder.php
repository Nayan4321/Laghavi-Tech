<?php
/**
 * Loop builder: "Loop items" designed with Elementor (post type lgaep_loop), repeated for every post of
 * the Loop Grid and Loop Carousel widgets, plus the REST route that returns more items (load more,
 * page numbers, taxonomy filter).
 *
 * The helpers are always available to the widgets (they require this file). The hooks are only added
 * when the extension is on (init()).
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'LGAE_Posts_Requests' ) && defined( 'LGAE_DIR' ) ) {
	require_once LGAE_DIR . 'includes/extensions/posts-requests.php';
}

use Elementor\Controls_Manager;

/**
 * Loop builder.
 */
class LGAEP_Loop_Builder {

	const POST_TYPE = 'lgaep_loop';
	const REST_NS   = 'lgaep/v1';

	/**
	 * Whether the hooks are on.
	 *
	 * @var bool
	 */
	private static $active = false;

	/**
	 * Loop templates whose CSS was printed in this request.
	 *
	 * @var array
	 */
	private static $css_done = array();

	/**
	 * Nesting depth (a loop item may hold another loop).
	 *
	 * @var int
	 */
	private static $depth = 0;

	/**
	 * Hooks.
	 */
	public static function init() {
		self::$active = true;
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'elementor_support' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'ensure_starters' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest_routes' ) );
		add_filter( 'template_include', array( __CLASS__, 'preview_template' ), 99 );
		add_action( 'wp_head', array( __CLASS__, 'preview_styles' ), 99 );
		add_action( 'elementor/documents/register_controls', array( __CLASS__, 'document_controls' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'admin_column' ), 10, 2 );
	}

	/**
	 * Whether load more / filters are available.
	 *
	 * @return bool
	 */
	public static function active() {
		return self::$active;
	}

	/**
	 * In the Elementor editor or its preview?
	 *
	 * @return bool
	 */
	public static function editing() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		return ( isset( $el->editor ) && $el->editor->is_edit_mode() ) || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
	}

	/* ---------- Post type ---------- */

	/**
	 * The post type that holds the loop items.
	 */
	public static function register() {
		$labels = array(
			'name'               => __( 'Loop Items', 'laghavi-addons-pro-for-elementor' ),
			'singular_name'      => __( 'Loop Item', 'laghavi-addons-pro-for-elementor' ),
			'menu_name'          => __( 'Loop Items', 'laghavi-addons-pro-for-elementor' ),
			'all_items'          => __( 'Loop Items', 'laghavi-addons-pro-for-elementor' ),
			'add_new'            => __( 'Add new', 'laghavi-addons-pro-for-elementor' ),
			'add_new_item'       => __( 'Add new loop item', 'laghavi-addons-pro-for-elementor' ),
			'edit_item'          => __( 'Edit loop item', 'laghavi-addons-pro-for-elementor' ),
			'new_item'           => __( 'New loop item', 'laghavi-addons-pro-for-elementor' ),
			'view_item'          => __( 'View loop item', 'laghavi-addons-pro-for-elementor' ),
			'search_items'       => __( 'Search loop items', 'laghavi-addons-pro-for-elementor' ),
			'not_found'          => __( 'No loop items yet. Add one and design it with Elementor.', 'laghavi-addons-pro-for-elementor' ),
			'not_found_in_trash' => __( 'No loop items in the bin.', 'laghavi-addons-pro-for-elementor' ),
		);
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'description'         => __( 'One card of a Loop Grid or Loop Carousel, designed with Elementor and dynamic tags.', 'laghavi-addons-pro-for-elementor' ),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => class_exists( 'LGAE_Admin' ) ? LGAE_Admin::SLUG : true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'exclude_from_search' => true,
				// Elementor previews the item on the front end, so it must be viewable (for editors only, see preview_template()).
				'publicly_queryable'  => true,
				'query_var'           => true,
				'rewrite'             => false,
				'has_archive'         => false,
				'hierarchical'        => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'elementor', 'revisions' ),
			)
		);
		add_post_type_support( self::POST_TYPE, 'elementor' );
	}

	/**
	 * Make sure Elementor lists our post type in its "Post types" setting (only writes when it is missing).
	 */
	public static function elementor_support() {
		$types = get_option( 'elementor_cpt_support', array( 'post', 'page' ) );
		$types = is_array( $types ) ? $types : array( 'post', 'page' );
		if ( ! in_array( self::POST_TYPE, $types, true ) ) {
			$types[] = self::POST_TYPE;
			update_option( 'elementor_cpt_support', $types );
		}
	}

	/**
	 * Admin list: show which posts each item previews with.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function admin_columns( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'title' === $k ) {
				$out['lgaep_preview'] = __( 'Designed for', 'laghavi-addons-pro-for-elementor' );
			}
		}
		return $out;
	}

	/**
	 * Admin list cell.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post ID.
	 */
	public static function admin_column( $col, $post_id ) {
		if ( 'lgaep_preview' !== $col ) {
			return;
		}
		$s    = self::doc_settings( $post_id );
		$type = get_post_type_object( $s['type'] );
		echo esc_html( $type ? $type->labels->name : $s['type'] );
	}

	/* ---------- Editing a loop item ---------- */

	/**
	 * Preview settings of a loop item.
	 *
	 * @param int $tpl Loop item ID.
	 * @return array type, id, width
	 */
	public static function doc_settings( $tpl ) {
		$s = get_post_meta( $tpl, '_elementor_page_settings', true );
		$s = is_array( $s ) ? $s : array();
		$w = isset( $s['lgaep_preview_width']['size'] ) ? absint( $s['lgaep_preview_width']['size'] ) : 0;
		return array(
			'type'  => ! empty( $s['lgaep_preview_type'] ) && post_type_exists( $s['lgaep_preview_type'] ) ? $s['lgaep_preview_type'] : ( get_post_meta( $tpl, '_lgaep_starter_type', true ) ? get_post_meta( $tpl, '_lgaep_starter_type', true ) : 'post' ),
			'id'    => ! empty( $s['lgaep_preview_id'] ) ? absint( $s['lgaep_preview_id'] ) : 0,
			'width' => $w ? max( 200, min( 1200, $w ) ) : 380,
		);
	}

	/**
	 * The real post shown while a loop item (or a library template) is edited.
	 *
	 * @param int $tpl Loop item ID.
	 * @return int
	 */
	public static function preview_post_id( $tpl ) {
		$s = self::doc_settings( $tpl );
		if ( $s['id'] && 'publish' === get_post_status( $s['id'] ) ) {
			return $s['id'];
		}
		static $latest = array();
		if ( ! isset( $latest[ $s['type'] ] ) ) {
			$ids                   = get_posts(
				array(
					'post_type'        => $s['type'],
					'post_status'      => 'publish',
					'numberposts'      => 1,
					'fields'           => 'ids',
					'has_password'     => false,
					'suppress_filters' => false,
				)
			);
			$latest[ $s['type'] ] = $ids ? (int) $ids[0] : 0;
		}
		return $latest[ $s['type'] ];
	}

	/**
	 * "Preview with" settings in the loop item's Elementor settings panel.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function document_controls( $document ) {
		$post = method_exists( $document, 'get_main_post' ) ? $document->get_main_post() : null;
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return;
		}
		$document->start_controls_section(
			'lgaep_loop_preview',
			array(
				'label' => __( 'Loop item preview', 'laghavi-addons-pro-for-elementor' ),
				'tab'   => Controls_Manager::TAB_SETTINGS,
			)
		);
		$document->add_control(
			'lgaep_preview_type',
			array(
				'label'       => __( 'Designed for', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'post',
				'options'     => LGAE_Posts_Requests::post_types(),
				'description' => __( 'Dynamic tags show the newest item of this type while you edit. Save and reload to see a change.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$document->add_control(
			'lgaep_preview_id',
			array(
				'label'       => __( 'Preview with this post ID', 'laghavi-addons-pro-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'description' => __( 'Optional. Leave empty for the newest one.', 'laghavi-addons-pro-for-elementor' ),
			)
		);
		$document->add_control(
			'lgaep_preview_width',
			array(
				'label'      => __( 'Preview width', 'laghavi-addons-pro-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 200,
						'max' => 1200,
					),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 380,
				),
			)
		);
		$document->end_controls_section();
	}

	/**
	 * Single loop items open on Elementor's blank canvas (for the editor preview); visitors get a 404.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function preview_template( $template ) {
		if ( ! is_singular( self::POST_TYPE ) ) {
			return $template;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			$t = get_404_template();
			return $t ? $t : $template;
		}
		if ( defined( 'ELEMENTOR_PATH' ) && is_readable( ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php' ) ) {
			return ELEMENTOR_PATH . 'modules/page-templates/templates/canvas.php';
		}
		return $template;
	}

	/**
	 * The loop item is shown as one card on a grey page, at the chosen width.
	 */
	public static function preview_styles() {
		if ( ! is_singular( self::POST_TYPE ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$id = (int) get_queried_object_id();
		$s  = self::doc_settings( $id );
		$w  = (int) $s['width'];
		echo '<style id="lgaep-loop-preview">body.single-' . esc_attr( self::POST_TYPE ) . '{background:#eef0f4}body.single-' . esc_attr( self::POST_TYPE ) . ' .elementor-' . esc_attr( (string) $id ) . '{max-width:' . esc_attr( (string) $w ) . 'px;margin:48px auto}</style>' . "\n";
	}

	/* ---------- Templates list ---------- */

	/**
	 * Loop items for a select box: '' => built-in card, then starters, then the rest.
	 *
	 * @return array
	 */
	public static function template_options() {
		$out = array( '' => __( 'Built-in card (no loop item)', 'laghavi-addons-pro-for-elementor' ) );
		$ids = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'numberposts'      => 200,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'fields'           => 'ids',
				'suppress_filters' => false,
			)
		);
		foreach ( $ids as $id ) {
			$starter = (string) get_post_meta( $id, '_lgaep_starter', true );
			$key     = '' !== $starter ? 'starter:' . $starter : (string) $id;
			$title   = get_the_title( $id );
			$out[ $key ] = ( '' !== $title ? $title : __( '(no title)', 'laghavi-addons-pro-for-elementor' ) ) . ' (#' . $id . ')';
		}
		return $out;
	}

	/**
	 * Loop item ID from a widget setting ("123" or "starter:blog-card").
	 *
	 * @param string $v Setting.
	 * @return int 0 for the built-in card.
	 */
	public static function resolve_template( $v ) {
		$v = (string) $v;
		if ( 0 === strpos( $v, 'starter:' ) ) {
			$ids = get_posts(
				array(
					'post_type'        => self::POST_TYPE,
					'post_status'      => 'publish',
					'numberposts'      => 1,
					'fields'           => 'ids',
					'meta_key'         => '_lgaep_starter', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One lookup of a starter item.
					'meta_value'       => sanitize_key( substr( $v, 8 ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- One lookup of a starter item.
					'suppress_filters' => false,
				)
			);
			return $ids ? (int) $ids[0] : 0;
		}
		$id = absint( $v );
		return $id && self::POST_TYPE === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/* ---------- Starter loop items ---------- */

	/**
	 * Element helper.
	 *
	 * @param string $type     Widget type or 'container'.
	 * @param array  $settings Settings.
	 * @param array  $children Children.
	 * @return array
	 */
	private static function el( $type, $settings, $children = array() ) {
		$el = array(
			'id'       => substr( md5( wp_generate_password( 12, false ) ), 0, 7 ),
			'elType'   => 'container' === $type ? 'container' : 'widget',
			'settings' => $settings,
			'elements' => $children,
		);
		if ( 'container' === $type ) {
			$el['isInner'] = false;
		} else {
			$el['widgetType'] = $type;
		}
		return $el;
	}

	/**
	 * Dynamic tag text for Elementor data.
	 *
	 * @param string $name     Tag name.
	 * @param array  $settings Tag settings.
	 * @return string
	 */
	private static function tag( $name, $settings = array() ) {
		return '[elementor-tag id="' . substr( md5( $name . wp_generate_password( 8, false ) ), 0, 7 ) . '" name="' . esc_attr( $name ) . '" settings="' . rawurlencode( (string) wp_json_encode( (object) $settings ) ) . '"]';
	}

	/**
	 * Size value.
	 *
	 * @param int    $n    Size.
	 * @param string $unit Unit.
	 * @return array
	 */
	private static function px( $n, $unit = 'px' ) {
		return array(
			'unit'  => $unit,
			'size'  => $n,
			'sizes' => array(),
		);
	}

	/**
	 * Box value (padding, radius).
	 *
	 * @param int $t Top.
	 * @param int $r Right.
	 * @param int $b Bottom.
	 * @param int $l Left.
	 * @return array
	 */
	private static function box( $t, $r, $b, $l ) {
		return array(
			'unit'     => 'px',
			'top'      => (string) $t,
			'right'    => (string) $r,
			'bottom'   => (string) $b,
			'left'     => (string) $l,
			'isLinked' => false,
		);
	}

	/**
	 * The starter designs.
	 *
	 * @return array key => title, type, elements
	 */
	public static function starter_designs() {
		$card = array(
			'flex_direction'              => 'column',
			'content_width'               => 'full',
			'flex_gap'                    => array(
				'unit'   => 'px',
				'size'   => 0,
				'column' => '0',
				'row'    => '0',
			),
			'padding'                     => self::box( 0, 0, 0, 0 ),
			'background_background'       => 'classic',
			'background_color'            => '#FFFFFF',
			'border_radius'               => array(
				'unit'     => 'px',
				'top'      => '16',
				'right'    => '16',
				'bottom'   => '16',
				'left'     => '16',
				'isLinked' => true,
			),
			'box_shadow_box_shadow_type'  => 'yes',
			'box_shadow_box_shadow'       => array(
				'horizontal' => 0,
				'vertical'   => 10,
				'blur'       => 30,
				'spread'     => -12,
				'color'      => 'rgba(17,24,39,0.22)',
			),
			'overflow'                    => 'hidden',
			'min_height'                  => self::px( 100, '%' ),
		);
		$body = array(
			'flex_direction' => 'column',
			'content_width'  => 'full',
			'flex_gap'       => array(
				'unit'   => 'px',
				'size'   => 8,
				'column' => '8',
				'row'    => '8',
			),
			'padding'        => self::box( 20, 22, 24, 22 ),
			'flex_grow'      => 1,
		);
		$image = self::el(
			'image',
			array(
				'image_size'      => 'medium_large',
				'link_to'         => 'custom',
				'width'           => self::px( 100, '%' ),
				'height'          => self::px( 210 ),
				'object-fit'      => 'cover',
				'_margin'         => self::box( 0, 0, 0, 0 ),
				'__dynamic__'     => array(
					'image' => self::tag( 'lgaep-featured-image' ),
					'link'  => self::tag( 'lgaep-post-url' ),
				),
			)
		);
		$blog  = array(
			self::el(
				'container',
				$card,
				array(
					$image,
					self::el(
						'container',
						$body,
						array(
							self::el(
								'heading',
								array(
									'title'                  => 'Category',
									'header_size'            => 'div',
									'title_color'            => '#E2156B',
									'typography_typography'  => 'custom',
									'typography_font_size'   => self::px( 12 ),
									'typography_font_weight' => '700',
									'typography_text_transform' => 'uppercase',
									'typography_letter_spacing' => self::px( 1 ),
									'__dynamic__'            => array( 'title' => self::tag( 'lgaep-post-terms', array( 'taxonomy' => 'category', 'separator' => ', ', 'max' => 2, 'link' => '' ) ) ),
								)
							),
							self::el(
								'heading',
								array(
									'title'                  => 'Post title',
									'header_size'            => 'h3',
									'title_color'            => '#111827',
									'typography_typography'  => 'custom',
									'typography_font_size'   => self::px( 20 ),
									'typography_font_weight' => '700',
									'typography_line_height' => array(
										'unit' => 'em',
										'size' => 1.3,
									),
									'__dynamic__'            => array(
										'title' => self::tag( 'lgaep-post-title' ),
										'link'  => self::tag( 'lgaep-post-url' ),
									),
								)
							),
							self::el(
								'heading',
								array(
									'title'                 => 'Date',
									'header_size'           => 'div',
									'title_color'           => '#6B7280',
									'typography_typography' => 'custom',
									'typography_font_size'  => self::px( 13 ),
									'__dynamic__'           => array( 'title' => self::tag( 'lgaep-post-date', array( 'which' => 'published', 'format' => 'default' ) ) ),
								)
							),
							self::el(
								'text-editor',
								array(
									'editor'                => 'Excerpt',
									'text_color'            => '#4B5563',
									'typography_typography' => 'custom',
									'typography_font_size'  => self::px( 15 ),
									'__dynamic__'           => array( 'editor' => self::tag( 'lgaep-post-excerpt', array( 'words' => 18 ) ) ),
								)
							),
							self::el(
								'button',
								array(
									'text'                  => __( 'Read more', 'laghavi-addons-pro-for-elementor' ),
									'size'                  => 'sm',
									'background_color'      => '#1B1449',
									'button_text_color'     => '#FFFFFF',
									'border_radius'         => array(
										'unit'     => 'px',
										'top'      => '999',
										'right'    => '999',
										'bottom'   => '999',
										'left'     => '999',
										'isLinked' => true,
									),
									'__dynamic__'           => array( 'link' => self::tag( 'lgaep-post-url' ) ),
								)
							),
						)
					),
				)
			),
		);
		$out = array(
			'blog-card' => array(
				'title'    => __( 'Blog card (starter)', 'laghavi-addons-pro-for-elementor' ),
				'type'     => 'post',
				'elements' => $blog,
			),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$out['product-card'] = array(
				'title'    => __( 'Product card (starter)', 'laghavi-addons-pro-for-elementor' ),
				'type'     => 'product',
				'elements' => array(
					self::el(
						'container',
						$card,
						array(
							$image,
							self::el(
								'container',
								$body,
								array(
									self::el(
										'heading',
										array(
											'title'       => 'Product',
											'header_size' => 'h3',
											'title_color' => '#111827',
											'typography_typography'  => 'custom',
											'typography_font_size'   => self::px( 18 ),
											'typography_font_weight' => '700',
											'__dynamic__' => array(
												'title' => self::tag( 'lgaep-post-title' ),
												'link'  => self::tag( 'lgaep-post-url' ),
											),
										)
									),
									self::el(
										'heading',
										array(
											'title'       => 'Price',
											'header_size' => 'div',
											'title_color' => '#E2156B',
											'typography_typography'  => 'custom',
											'typography_font_size'   => self::px( 17 ),
											'typography_font_weight' => '700',
											'__dynamic__' => array( 'title' => self::tag( 'lgaep-product-price' ) ),
										)
									),
									self::el(
										'button',
										array(
											'text'              => __( 'Add to cart', 'laghavi-addons-pro-for-elementor' ),
											'size'              => 'sm',
											'background_color'  => '#1B1449',
											'button_text_color' => '#FFFFFF',
											'__dynamic__'       => array( 'link' => self::tag( 'lgaep-product-cart-url' ) ),
										)
									),
								)
							),
						)
					),
				),
			);
		}
		return $out;
	}

	/**
	 * Create the starter loop items once (admins only), so the Loop Grid works out of the box.
	 */
	public static function ensure_starters() {
		if ( ! current_user_can( 'edit_pages' ) || (int) get_option( 'lgaep_loop_starters', 0 ) >= ( class_exists( 'WooCommerce' ) ? 2 : 1 ) || ! did_action( 'elementor/loaded' ) ) {
			return;
		}
		self::create_starters();
	}

	/**
	 * Create any starter loop item that is missing.
	 *
	 * @return array key => post ID
	 */
	public static function create_starters() {
		$out     = array();
		$designs = self::starter_designs();
		foreach ( $designs as $key => $d ) {
			$found = self::resolve_template( 'starter:' . $key );
			if ( $found ) {
				$out[ $key ] = $found;
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => $d['title'],
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', 'wp-post' );
			update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '' );
			update_post_meta( $id, '_elementor_data', wp_slash( (string) wp_json_encode( $d['elements'] ) ) );
			update_post_meta(
				$id,
				'_elementor_page_settings',
				array(
					'lgaep_preview_type'  => $d['type'],
					'lgaep_preview_width' => array(
						'unit' => 'px',
						'size' => 380,
					),
				)
			);
			update_post_meta( $id, '_lgaep_starter', $key );
			update_post_meta( $id, '_lgaep_starter_type', $d['type'] );
			$out[ $key ] = (int) $id;
		}
		// WooCommerce adds a second starter: only count as done when every starter could be made.
		update_option( 'lgaep_loop_starters', count( $designs ), false );
		return $out;
	}

	/* ---------- Queries ---------- */

	/**
	 * Context of the page's own query ("current query" option), so "load more" can rebuild it.
	 *
	 * @return array
	 */
	public static function current_context() {
		$ctx = array();
		if ( is_search() ) {
			$ctx['s'] = get_search_query( false );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$t = get_queried_object();
			if ( $t instanceof WP_Term ) {
				$ctx['tax']  = $t->taxonomy;
				$ctx['term'] = (int) $t->term_id;
			}
		} elseif ( is_author() ) {
			$ctx['author'] = (int) get_queried_object_id();
		} elseif ( is_post_type_archive() ) {
			$pt          = get_query_var( 'post_type' );
			$ctx['type'] = is_array( $pt ) ? (string) reset( $pt ) : (string) $pt;
		} elseif ( is_date() ) {
			$ctx['year']  = (int) get_query_var( 'year' );
			$ctx['month'] = (int) get_query_var( 'monthnum' );
			$ctx['day']   = (int) get_query_var( 'day' );
		}
		return $ctx;
	}

	/**
	 * Signed context string for the REST request.
	 *
	 * @param array $ctx Context.
	 * @return array ctx, sig
	 */
	public static function sign_context( $ctx ) {
		$raw = base64_encode( (string) wp_json_encode( $ctx ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Plain transport encoding of a public, signed value.
		return array(
			'ctx' => $raw,
			'sig' => substr( wp_hash( 'lgaep_loop|' . $raw, 'nonce' ), 0, 20 ),
		);
	}

	/**
	 * Read a signed context string.
	 *
	 * @param string $raw Context.
	 * @param string $sig Signature.
	 * @return array|null
	 */
	public static function read_context( $raw, $sig ) {
		if ( '' === $raw ) {
			return array();
		}
		if ( ! hash_equals( substr( wp_hash( 'lgaep_loop|' . $raw, 'nonce' ), 0, 20 ), (string) $sig ) ) {
			return null;
		}
		$ctx = json_decode( (string) base64_decode( $raw, true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Reads the value made by sign_context().
		return is_array( $ctx ) ? $ctx : null;
	}

	/**
	 * WP_Query arguments for the "current query" option.
	 *
	 * @param array $ctx  Context.
	 * @param array $s    Widget settings.
	 * @param int   $page Page.
	 * @return array
	 */
	private static function context_args( $ctx, $s, $page ) {
		$per  = isset( $s['per_page'] ) ? max( 1, min( 100, absint( $s['per_page'] ) ) ) : (int) get_option( 'posts_per_page', 10 );
		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $per,
			'paged'               => max( 1, (int) $page ),
			'ignore_sticky_posts' => true,
			'has_password'        => false,
			'no_found_rows'       => false,
		);
		if ( ! empty( $ctx['type'] ) && post_type_exists( $ctx['type'] ) && is_post_type_viewable( $ctx['type'] ) ) {
			$args['post_type'] = $ctx['type'];
		}
		if ( ! empty( $ctx['tax'] ) && ! empty( $ctx['term'] ) && taxonomy_exists( $ctx['tax'] ) ) {
			$tax                = get_taxonomy( $ctx['tax'] );
			$types              = array_values( array_filter( (array) $tax->object_type, 'is_post_type_viewable' ) );
			$args['post_type']  = $types ? $types : 'any';
			$args['tax_query']  = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- The archive being viewed.
				array(
					'taxonomy'         => $ctx['tax'],
					'field'            => 'term_id',
					'terms'            => array( (int) $ctx['term'] ),
					'include_children' => true,
				),
			);
		}
		if ( ! empty( $ctx['author'] ) ) {
			$args['author'] = (int) $ctx['author'];
		}
		if ( isset( $ctx['s'] ) && '' !== (string) $ctx['s'] ) {
			$args['s']         = sanitize_text_field( (string) $ctx['s'] );
			$args['post_type'] = 'any';
		}
		foreach ( array( 'year', 'month', 'day' ) as $k ) {
			if ( ! empty( $ctx[ $k ] ) ) {
				$args['date_query'][0][ $k ] = (int) $ctx[ $k ];
			}
		}
		if ( isset( $s['q_orderby'] ) && in_array( $s['q_orderby'], array( 'date', 'modified', 'title', 'comment_count', 'menu_order', 'rand' ), true ) ) {
			$args['orderby'] = $s['q_orderby'];
			$args['order']   = isset( $s['q_order'] ) && 'ASC' === $s['q_order'] ? 'ASC' : 'DESC';
		}
		return $args;
	}

	/**
	 * Is a taxonomy filter allowed for these query arguments?
	 *
	 * @param string $tax  Taxonomy.
	 * @param int    $term Term ID.
	 * @return bool
	 */
	public static function valid_filter( $tax, $term ) {
		if ( '' === $tax || ! taxonomy_exists( $tax ) ) {
			return false;
		}
		$t = get_taxonomy( $tax );
		if ( ! $t || ! $t->public ) {
			return false;
		}
		if ( ! $term ) {
			return true;
		}
		$obj = get_term( $term, $tax );
		return $obj instanceof WP_Term;
	}

	/**
	 * WP_Query arguments from the widget settings.
	 *
	 * @param array $s    Settings (with _lgae_current set).
	 * @param int   $page Page.
	 * @param array $f    Filter: tax, term.
	 * @param array $ctx  Current query context (when the widget follows the page's query).
	 * @return array
	 */
	public static function query_args( $s, $page = 1, $f = array(), $ctx = array() ) {
		if ( isset( $s['q_source'] ) && 'current' === $s['q_source'] ) {
			$args = self::context_args( $ctx, $s, $page );
		} else {
			$args = LGAE_Posts_Requests::query_args( $s, $page, 0 );
		}
		if ( ! empty( $f['tax'] ) && ! empty( $f['term'] ) && self::valid_filter( $f['tax'], (int) $f['term'] ) ) {
			$args['tax_query']   = isset( $args['tax_query'] ) ? $args['tax_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Filter chosen by the visitor.
			$args['tax_query'][] = array(
				'taxonomy' => $f['tax'],
				'field'    => 'term_id',
				'terms'    => array( (int) $f['term'] ),
			);
			if ( count( $args['tax_query'] ) > 1 ) {
				$args['tax_query']['relation'] = 'AND';
			}
		}
		/**
		 * Filters the query of a Laghavi Loop Grid / Loop Carousel.
		 *
		 * @param array $args WP_Query args.
		 * @param array $s    Widget settings.
		 */
		return apply_filters( 'lgaep_loop_query_args', $args, $s );
	}

	/* ---------- Rendering ---------- */

	/**
	 * Turn off Elementor's element cache while one loop item is rendered for many posts.
	 *
	 * @return string
	 */
	public static function no_element_cache() {
		return 'disable';
	}

	/**
	 * Render all posts of a query with a loop item (or the built-in card).
	 *
	 * @param WP_Query $q    Query.
	 * @param int      $tpl  Loop item ID (0 = built-in card).
	 * @param array    $s    Widget settings (for the built-in card).
	 * @param string   $tag  Wrapper tag of each item.
	 * @param string   $cls  Extra item class.
	 * @return string
	 */
	public static function render_items( $q, $tpl, $s, $tag = 'div', $cls = '' ) {
		$out = '';
		if ( self::$depth > 1 ) {
			return '';
		}
		++self::$depth;
		$tag = in_array( $tag, array( 'div', 'li', 'article' ), true ) ? $tag : 'div';
		while ( $q->have_posts() ) {
			$q->the_post();
			$p     = get_post();
			$inner = $tpl ? self::template_html( $tpl, $p ) : self::card_html( $p, $s );
			$out  .= '<' . $tag . ' class="' . esc_attr( trim( 'lgaep-loop__item lgaep-li-' . $p->ID . ' ' . $cls . ' ' . implode( ' ', get_post_class( '', $p ) ) ) ) . '">' . $inner . '</' . $tag . '>';
		}
		wp_reset_postdata();
		--self::$depth;
		return $out;
	}

	/**
	 * One post rendered with the loop item. The global post is already set (inside the loop).
	 *
	 * @param int     $tpl Loop item ID.
	 * @param WP_Post $p   Post.
	 * @return string
	 */
	public static function template_html( $tpl, $p ) {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}
		$first = ! isset( self::$css_done[ $tpl ] ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
		add_filter( 'pre_option_elementor_element_cache_ttl', array( __CLASS__, 'no_element_cache' ) );
		$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $tpl, $first );
		remove_filter( 'pre_option_elementor_element_cache_ttl', array( __CLASS__, 'no_element_cache' ) );
		self::$css_done[ $tpl ] = true;
		return self::dynamic_css( $tpl, $p ) . $html;
	}

	/**
	 * Styles that come from dynamic tags (a colour from a custom field…), scoped to one item.
	 *
	 * @param int     $tpl Loop item ID.
	 * @param WP_Post $p   Post.
	 * @return string
	 */
	private static function dynamic_css( $tpl, $p ) {
		if ( ! class_exists( '\Elementor\Core\DynamicTags\Dynamic_CSS' ) || ! class_exists( '\Elementor\Core\Files\CSS\Post' ) ) {
			return '';
		}
		$post_css = \Elementor\Core\Files\CSS\Post::create( $tpl );
		if ( ! $post_css->get_meta( 'dynamic_elements_ids' ) ) {
			return '';
		}
		$dyn = new \Elementor\Core\DynamicTags\Dynamic_CSS( $tpl, $post_css );
		$css = (string) $dyn->get_content();
		if ( '' === trim( $css ) ) {
			return '';
		}
		$css = str_replace( '.elementor-' . $tpl . ' ', '.lgaep-li-' . $p->ID . ' .elementor-' . $tpl . ' ', $css );
		return '<style>' . wp_strip_all_tags( $css ) . '</style>';
	}

	/**
	 * The built-in card (used when no loop item is chosen).
	 *
	 * @param WP_Post $p Post.
	 * @param array   $s Settings.
	 * @return string
	 */
	public static function card_html( $p, $s ) {
		$url   = get_permalink( $p );
		$title = get_the_title( $p );
		$show  = isset( $s['card_parts'] ) && is_array( $s['card_parts'] ) ? $s['card_parts'] : array( 'image', 'terms', 'title', 'date', 'excerpt', 'more' );
		$tag   = isset( $s['card_title_tag'] ) && in_array( $s['card_title_tag'], array( 'h2', 'h3', 'h4', 'h5', 'h6', 'div' ), true ) ? $s['card_title_tag'] : 'h3';
		$o     = '<article class="lgaep-loop-card">';
		if ( in_array( 'image', $show, true ) ) {
			$o .= '<a class="lgaep-loop-card__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">';
			if ( has_post_thumbnail( $p ) ) {
				$o .= get_the_post_thumbnail(
					$p,
					'medium_large',
					array(
						'class'   => 'lgaep-loop-card__img',
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
			} else {
				$o .= '<span class="lgaep-loop-card__ph"></span>';
			}
			$o .= '</a>';
		}
		$o .= '<div class="lgaep-loop-card__body">';
		if ( in_array( 'terms', $show, true ) ) {
			$taxes = get_object_taxonomies( $p->post_type, 'objects' );
			foreach ( $taxes as $tx ) {
				if ( ! $tx->public || ! $tx->hierarchical ) {
					continue;
				}
				$terms = get_the_terms( $p, $tx->name );
				if ( is_array( $terms ) && $terms ) {
					$o .= '<span class="lgaep-loop-card__term">' . esc_html( $terms[0]->name ) . '</span>';
				}
				break;
			}
		}
		if ( in_array( 'title', $show, true ) ) {
			$o .= '<' . $tag . ' class="lgaep-loop-card__title"><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></' . $tag . '>';
		}
		if ( in_array( 'date', $show, true ) ) {
			$o .= '<time class="lgaep-loop-card__date" datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time>';
		}
		if ( in_array( 'excerpt', $show, true ) ) {
			$words = isset( $s['card_words'] ) ? absint( $s['card_words'] ) : 18;
			$ex    = LGAE_Posts_Requests::excerpt( $p, $words ? $words : 18 );
			if ( '' !== $ex ) {
				$o .= '<p class="lgaep-loop-card__excerpt">' . esc_html( $ex ) . '</p>';
			}
		}
		if ( in_array( 'more', $show, true ) ) {
			$more = isset( $s['card_more'] ) && '' !== (string) $s['card_more'] ? $s['card_more'] : __( 'Read more', 'laghavi-addons-pro-for-elementor' );
			$o   .= '<a class="lgaep-loop-card__more" href="' . esc_url( $url ) . '">' . esc_html( $more ) . '<span class="lgae-sr-only">: ' . esc_html( $title ) . '</span><span aria-hidden="true"> →</span></a>';
		}
		return $o . '</div></article>';
	}

	/* ---------- REST: another page ---------- */

	/**
	 * Routes.
	 */
	public static function rest_routes() {
		register_rest_route(
			self::REST_NS,
			'/loop',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_loop' ),
				// Public and read-only: it only returns published posts the saved widget already shows.
				'permission_callback' => '__return_true',
				'args'                => array(
					'doc'  => array(
						'type'              => 'integer',
						'required'          => true,
						'minimum'           => 1,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'absint',
					),
					'el'   => array(
						'type'              => 'string',
						'required'          => true,
						'pattern'           => '^[a-z0-9]{1,16}$',
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'sanitize_key',
					),
					'page' => array(
						'type'              => 'integer',
						'default'           => 1,
						'minimum'           => 1,
						'maximum'           => 1000,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'absint',
					),
					'tax'  => array(
						'type'              => 'string',
						'default'           => '',
						'pattern'           => '^[a-z0-9_-]{0,32}$',
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'sanitize_key',
					),
					'term' => array(
						'type'              => 'integer',
						'default'           => 0,
						'minimum'           => 0,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'absint',
					),
					'cur'  => array(
						'type'              => 'integer',
						'default'           => 0,
						'minimum'           => 0,
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'absint',
					),
					'ctx'  => array(
						'type'              => 'string',
						'default'           => '',
						'pattern'           => '^[A-Za-z0-9+/=]{0,600}$',
						'validate_callback' => 'rest_validate_request_arg',
					),
					'sig'  => array(
						'type'              => 'string',
						'default'           => '',
						'pattern'           => '^[a-f0-9]{0,20}$',
						'validate_callback' => 'rest_validate_request_arg',
					),
				),
			)
		);
	}

	/**
	 * Return one page of items as HTML.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_loop( $req ) {
		$widget = LGAE_Posts_Requests::load_widget( (int) $req['doc'], (string) $req['el'], array( 'lgae-loop-grid' ) );
		if ( ! $widget || ! method_exists( $widget, 'lgaep_page' ) ) {
			return new WP_Error( 'lgaep_not_found', __( 'Not found.', 'laghavi-addons-pro-for-elementor' ), array( 'status' => 404 ) );
		}
		$ctx = self::read_context( (string) $req['ctx'], (string) $req['sig'] );
		if ( null === $ctx ) {
			return new WP_Error( 'lgaep_bad_context', __( 'Not found.', 'laghavi-addons-pro-for-elementor' ), array( 'status' => 400 ) );
		}
		$tax  = (string) $req['tax'];
		$term = (int) $req['term'];
		if ( $term && ! self::valid_filter( $tax, $term ) ) {
			return new WP_Error( 'lgaep_bad_term', __( 'Not found.', 'laghavi-addons-pro-for-elementor' ), array( 'status' => 404 ) );
		}
		$out = $widget->lgaep_page(
			(int) $req['page'],
			array(
				'tax'  => $tax,
				'term' => $term,
			),
			(int) $req['cur'],
			$ctx
		);
		$res = new WP_REST_Response( $out );
		$res->header( 'Cache-Control', 'public, max-age=300' );
		return $res;
	}
}
