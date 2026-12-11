<?php
/**
 * Custom Fonts: upload font files (woff2, woff, ttf) for each weight and style under Laghavi Addons › Custom Fonts.
 * The plugin writes the @font-face rules and adds the fonts to Elementor's typography font list ("Custom fonts" group).
 * Browsers only download a font file when the page really uses it.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

/**
 * Custom Fonts.
 */
class LGAEP_Ext_Custom_Fonts {

	const POST_TYPE = 'lgaep_font';
	const GROUP     = 'lgaep-custom';
	const CAP       = 'manage_options';

	/**
	 * File types: extension => mime type and CSS format().
	 *
	 * @var array
	 */
	private static $types = array(
		'woff2' => array( 'font/woff2', 'woff2' ),
		'woff'  => array( 'font/woff', 'woff' ),
		'ttf'   => array( 'font/ttf', 'truetype' ),
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		self::register();
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_filter( 'upload_mimes', array( __CLASS__, 'mimes' ) );
		add_filter( 'wp_check_filetype_and_ext', array( __CLASS__, 'check_type' ), 10, 4 );
		add_filter( 'elementor/fonts/groups', array( __CLASS__, 'groups' ) );
		add_filter( 'elementor/fonts/additional_fonts', array( __CLASS__, 'fonts' ) );
		add_action( 'elementor/fonts/print_font_links/' . self::GROUP, array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 9 );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * The post type.
	 */
	public static function register() {
		$cap = self::CAP;
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Custom Fonts', 'laghavi-addons-pro-for-elementor' ),
					'singular_name' => __( 'Font', 'laghavi-addons-pro-for-elementor' ),
					'add_new'       => __( 'Add font', 'laghavi-addons-pro-for-elementor' ),
					'add_new_item'  => __( 'Add font', 'laghavi-addons-pro-for-elementor' ),
					'edit_item'     => __( 'Edit font', 'laghavi-addons-pro-for-elementor' ),
					'all_items'     => __( 'Custom Fonts', 'laghavi-addons-pro-for-elementor' ),
					'not_found'     => __( 'No fonts yet.', 'laghavi-addons-pro-for-elementor' ),
					'enter_title'   => __( 'Font family name', 'laghavi-addons-pro-for-elementor' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'lgae',
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'query_var'           => false,
				'rewrite'             => false,
				'supports'            => array( 'title' ),
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'create_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'edit_published_posts'   => $cap,
				),
			)
		);
	}

	/**
	 * Allow font uploads for administrators.
	 *
	 * @param array $mimes Allowed types.
	 * @return array
	 */
	public static function mimes( $mimes ) {
		if ( current_user_can( self::CAP ) ) {
			foreach ( self::$types as $ext => $t ) {
				$mimes[ $ext ] = $t[0];
			}
		}
		return $mimes;
	}

	/**
	 * Servers report font types in many ways: trust the extension for administrators.
	 *
	 * @param array  $data     ext, type, proper_filename.
	 * @param string $file     Temp file.
	 * @param string $filename File name.
	 * @param array  $mimes    Allowed types.
	 * @return array
	 */
	public static function check_type( $data, $file, $filename, $mimes ) {
		unset( $file, $mimes );
		$ext = strtolower( (string) pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
		if ( isset( self::$types[ $ext ] ) && current_user_can( self::CAP ) && empty( $data['type'] ) ) {
			$data['ext']  = $ext;
			$data['type'] = self::$types[ $ext ][0];
		}
		return $data;
	}

	/**
	 * Clean a family name for CSS and the font list.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function family( $name ) {
		$name = preg_replace( '/[^\p{L}\p{N} _-]+/u', '', (string) $name );
		return trim( preg_replace( '/\s+/', ' ', (string) $name ) );
	}

	/**
	 * Saved variants of one font.
	 *
	 * @param int $id Post.
	 * @return array List of weight, style, files (ext => url).
	 */
	public static function variants( $id ) {
		$raw = get_post_meta( $id, '_lgaep_font_variants', true );
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Published fonts: family => variants.
	 *
	 * @return array
	 */
	public static function all() {
		static $out = null;
		if ( null !== $out ) {
			return $out;
		}
		$out   = array();
		$posts = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		foreach ( $posts as $p ) {
			$family = self::family( $p->post_title );
			$vars   = self::variants( $p->ID );
			if ( '' !== $family && $vars ) {
				$out[ $family ] = $vars;
			}
		}
		return $out;
	}

	/**
	 * @font-face rules for every published font.
	 *
	 * @return string
	 */
	public static function css() {
		$css = '';
		foreach ( self::all() as $family => $vars ) {
			foreach ( $vars as $v ) {
				$src = array();
				foreach ( self::$types as $ext => $t ) {
					if ( ! empty( $v['files'][ $ext ] ) ) {
						$src[] = 'url("' . esc_url_raw( $v['files'][ $ext ] ) . '") format("' . $t[1] . '")';
					}
				}
				if ( ! $src ) {
					continue;
				}
				$css .= '@font-face{font-family:"' . $family . '";font-style:' . ( 'italic' === $v['style'] ? 'italic' : 'normal' ) . ';font-weight:' . absint( $v['weight'] ) . ';font-display:swap;src:' . implode( ',', $src ) . ';}' . "\n";
			}
		}
		return $css;
	}

	/**
	 * Add the @font-face rules to the page (declarations only: files load when a font is used).
	 */
	public static function enqueue() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$css = self::css();
		if ( '' === $css ) {
			return;
		}
		$done = true;
		wp_register_style( 'lgaep-custom-fonts', false, array(), LGAEP_VERSION );
		wp_enqueue_style( 'lgaep-custom-fonts' );
		wp_add_inline_style( 'lgaep-custom-fonts', $css );
	}

	/**
	 * "Custom fonts" group in Elementor's font list.
	 *
	 * @param array $groups Groups.
	 * @return array
	 */
	public static function groups( $groups ) {
		return array( self::GROUP => __( 'Custom fonts', 'laghavi-addons-pro-for-elementor' ) ) + (array) $groups;
	}

	/**
	 * Our fonts in Elementor's font list.
	 *
	 * @param array $fonts family => group.
	 * @return array
	 */
	public static function fonts( $fonts ) {
		foreach ( array_keys( self::all() ) as $family ) {
			$fonts[ $family ] = self::GROUP;
		}
		return $fonts;
	}

	/**
	 * Media picker on the edit screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function admin_assets( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'lgaep-ext-custom-fonts-admin', LGAEP_URL . 'assets/js/ext-custom-fonts-admin.js', array(), LGAEP_VERSION, true );
		wp_localize_script(
			'lgaep-ext-custom-fonts-admin',
			'LGAEP_FONTS',
			array(
				'choose' => __( 'Choose a font file', 'laghavi-addons-pro-for-elementor' ),
				'use'    => __( 'Use this file', 'laghavi-addons-pro-for-elementor' ),
			)
		);
	}

	/**
	 * Meta box.
	 */
	public static function add_box() {
		add_meta_box( 'lgaep-font-box', __( 'Font files', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * One variant row.
	 *
	 * @param int|string $i Index.
	 * @param array      $v Variant.
	 */
	private static function row( $i, $v ) {
		$weights = array( 100, 200, 300, 400, 500, 600, 700, 800, 900 );
		$name    = 'lgaep_font[' . $i . ']';
		echo '<tr class="lgaep-font-row"><td><label class="screen-reader-text" for="lgaep-fw-' . esc_attr( $i ) . '">' . esc_html__( 'Weight', 'laghavi-addons-pro-for-elementor' ) . '</label><select id="lgaep-fw-' . esc_attr( $i ) . '" name="' . esc_attr( $name . '[weight]' ) . '">';
		foreach ( $weights as $w ) {
			echo '<option value="' . esc_attr( $w ) . '" ' . selected( (int) $v['weight'], $w, false ) . '>' . esc_html( $w ) . '</option>';
		}
		echo '</select></td><td><label class="screen-reader-text" for="lgaep-fs-' . esc_attr( $i ) . '">' . esc_html__( 'Style', 'laghavi-addons-pro-for-elementor' ) . '</label><select id="lgaep-fs-' . esc_attr( $i ) . '" name="' . esc_attr( $name . '[style]' ) . '">';
		echo '<option value="normal" ' . selected( $v['style'], 'normal', false ) . '>' . esc_html__( 'Normal', 'laghavi-addons-pro-for-elementor' ) . '</option>';
		echo '<option value="italic" ' . selected( $v['style'], 'italic', false ) . '>' . esc_html__( 'Italic', 'laghavi-addons-pro-for-elementor' ) . '</option></select></td>';
		foreach ( array_keys( self::$types ) as $ext ) {
			$url = isset( $v['files'][ $ext ] ) ? $v['files'][ $ext ] : '';
			echo '<td><input type="url" class="regular-text lgaep-font-url" name="' . esc_attr( $name . '[files][' . $ext . ']' ) . '" value="' . esc_attr( $url ) . '" placeholder="' . esc_attr( '.' . $ext ) . '" aria-label="' . esc_attr( strtoupper( $ext ) ) . '" style="width:100%" /> ';
			echo '<button type="button" class="button lgaep-font-pick" data-ext="' . esc_attr( $ext ) . '">' . esc_html__( 'Upload', 'laghavi-addons-pro-for-elementor' ) . '</button></td>';
		}
		echo '<td><button type="button" class="button-link button-link-delete lgaep-font-remove">' . esc_html__( 'Remove', 'laghavi-addons-pro-for-elementor' ) . '</button></td></tr>';
	}

	/**
	 * Meta box content.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function box( $post ) {
		wp_nonce_field( 'lgaep_font_save', 'lgaep_font_nonce' );
		$vars = self::variants( $post->ID );
		if ( ! $vars ) {
			$vars = array(
				array(
					'weight' => 400,
					'style'  => 'normal',
					'files'  => array(),
				),
			);
		}
		echo '<p>' . esc_html__( 'The post title is the font family name shown in Elementor. Add one row for each weight and style. WOFF2 is enough for all current browsers; WOFF and TTF are optional fallbacks.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		echo '<table class="widefat striped lgaep-font-table"><thead><tr><th>' . esc_html__( 'Weight', 'laghavi-addons-pro-for-elementor' ) . '</th><th>' . esc_html__( 'Style', 'laghavi-addons-pro-for-elementor' ) . '</th><th>WOFF2</th><th>WOFF</th><th>TTF</th><th><span class="screen-reader-text">' . esc_html__( 'Remove', 'laghavi-addons-pro-for-elementor' ) . '</span></th></tr></thead><tbody>';
		foreach ( array_values( $vars ) as $i => $v ) {
			self::row( $i, $v );
		}
		echo '</tbody></table><template id="lgaep-font-row-template"><table><tbody>';
		self::row(
			'__i__',
			array(
				'weight' => 400,
				'style'  => 'normal',
				'files'  => array(),
			)
		);
		echo '</tbody></table></template><p><button type="button" class="button lgaep-font-add">' . esc_html__( 'Add weight or style', 'laghavi-addons-pro-for-elementor' ) . '</button></p>';
		$css = self::css();
		if ( '' !== $css ) {
			echo '<details><summary>' . esc_html__( 'Generated CSS (all fonts)', 'laghavi-addons-pro-for-elementor' ) . '</summary><pre style="white-space:pre-wrap">' . esc_html( $css ) . '</pre></details>';
		}
	}

	/**
	 * Clean posted variants.
	 *
	 * @param mixed $raw Posted rows.
	 * @return array
	 */
	public static function sanitize_variants( $raw ) {
		$out = array();
		foreach ( (array) $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$files = array();
			foreach ( array_keys( self::$types ) as $ext ) {
				$url = isset( $row['files'][ $ext ] ) ? esc_url_raw( trim( (string) $row['files'][ $ext ] ) ) : '';
				if ( $url && strtolower( (string) pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) ) === $ext ) {
					$files[ $ext ] = $url;
				}
			}
			if ( ! $files ) {
				continue;
			}
			$weight = isset( $row['weight'] ) ? absint( $row['weight'] ) : 400;
			$out[]  = array(
				'weight' => min( 900, max( 100, (int) round( $weight / 100 ) * 100 ) ),
				'style'  => isset( $row['style'] ) && 'italic' === $row['style'] ? 'italic' : 'normal',
				'files'  => $files,
			);
		}
		return $out;
	}

	/**
	 * Save.
	 *
	 * @param int $post_id Post.
	 */
	public static function save( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['lgaep_font_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lgaep_font_nonce'] ) ), 'lgaep_font_save' ) || ! current_user_can( self::CAP ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned field by field in sanitize_variants().
		$raw = isset( $_POST['lgaep_font'] ) ? wp_unslash( $_POST['lgaep_font'] ) : array();
		update_post_meta( $post_id, '_lgaep_font_variants', self::sanitize_variants( $raw ) );
	}
}
