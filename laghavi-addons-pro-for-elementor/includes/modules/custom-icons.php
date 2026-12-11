<?php
/**
 * Custom Icons: upload a zip of SVG icons under Laghavi Addons › Custom Icons and pick them in every Elementor icon
 * control, in their own tab of the icon library. Every SVG is cleaned (only drawing elements and attributes are kept).
 * On the page the icons print as inline SVG; the editor uses a small generated stylesheet.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ext-pro-helpers.php';

/**
 * Custom Icons.
 */
class LGAEP_Ext_Custom_Icons {

	const POST_TYPE = 'lgaep_icon_set';
	const CAP       = 'manage_options';
	const MAX_ICONS = 600;
	const MAX_BYTES = 200000;

	/**
	 * Allowed SVG elements (lower case).
	 *
	 * @var string[]
	 */
	private static $elements = array( 'svg', 'g', 'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'rect', 'defs', 'title', 'desc', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'use', 'symbol' );

	/**
	 * Allowed SVG attributes (lower case).
	 *
	 * @var string[]
	 */
	private static $attributes = array( 'viewbox', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'fx', 'fy', 'width', 'height', 'points', 'fill', 'fill-rule', 'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'opacity', 'fill-opacity', 'stroke-opacity', 'transform', 'id', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'clip-path', 'mask', 'href', 'xlink:href', 'preserveaspectratio', 'version', 'xmlns', 'xmlns:xlink', 'maskunits', 'clippathunits', 'vector-effect', 'pathlength', 'spreadmethod' );

	/**
	 * Hooks.
	 */
	public static function init() {
		self::register();
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_box' ) );
		add_action( 'post_edit_form_tag', array( __CLASS__, 'form_tag' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'delete' ) );
		add_filter( 'elementor/icons_manager/additional_tabs', array( __CLASS__, 'tabs' ) );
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
					'name'          => __( 'Custom Icons', 'laghavi-addons-pro-for-elementor' ),
					'singular_name' => __( 'Icon set', 'laghavi-addons-pro-for-elementor' ),
					'add_new'       => __( 'Add icon set', 'laghavi-addons-pro-for-elementor' ),
					'add_new_item'  => __( 'Add icon set', 'laghavi-addons-pro-for-elementor' ),
					'edit_item'     => __( 'Edit icon set', 'laghavi-addons-pro-for-elementor' ),
					'all_items'     => __( 'Custom Icons', 'laghavi-addons-pro-for-elementor' ),
					'not_found'     => __( 'No icon sets yet.', 'laghavi-addons-pro-for-elementor' ),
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
	 * Clean one SVG: keep only drawing elements and attributes, no scripts, no events, no outside links.
	 *
	 * @param string $svg Raw SVG.
	 * @return string Clean SVG markup, or '' when it cannot be used.
	 */
	public static function sanitize_svg( $svg ) {
		$svg = (string) $svg;
		if ( '' === trim( $svg ) || strlen( $svg ) > self::MAX_BYTES || preg_match( '/<!(DOCTYPE|ENTITY)/i', $svg ) || ! class_exists( 'DOMDocument' ) ) {
			return '';
		}
		$dom      = new DOMDocument();
		$internal = libxml_use_internal_errors( true );
		$ok       = $dom->loadXML( $svg, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $internal );
		if ( ! $ok || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->localName ) ) {
			return '';
		}
		self::clean_node( $dom->documentElement );
		$root = $dom->documentElement;
		if ( ! $root->hasAttribute( 'viewBox' ) ) {
			$w = (float) $root->getAttribute( 'width' );
			$h = (float) $root->getAttribute( 'height' );
			$root->setAttribute( 'viewBox', '0 0 ' . ( $w > 0 ? $w : 24 ) . ' ' . ( $h > 0 ? $h : 24 ) );
		}
		$root->removeAttribute( 'width' );
		$root->removeAttribute( 'height' );
		$root->setAttribute( 'xmlns', 'http://www.w3.org/2000/svg' );
		$out = $dom->saveXML( $root );
		return is_string( $out ) ? $out : '';
	}

	/**
	 * Clean a node and its children.
	 *
	 * @param DOMElement $node Node.
	 */
	private static function clean_node( $node ) {
		$remove = array();
		foreach ( iterator_to_array( $node->attributes ) as $attr ) {
			$name  = strtolower( $attr->nodeName ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			$value = trim( (string) $attr->value );
			$bad   = ! in_array( $name, self::$attributes, true );
			if ( ! $bad && in_array( $name, array( 'href', 'xlink:href' ), true ) ) {
				$bad = 0 !== strpos( $value, '#' );
			}
			if ( ! $bad && false !== stripos( $value, 'url(' ) ) {
				$bad = ! preg_match( '/^url\(\s*[\'"]?#[\w-]+[\'"]?\s*\)$/i', $value );
			}
			if ( ! $bad && preg_match( '/(javascript|vbscript|data)\s*:|expression\s*\(/i', $value ) ) {
				$bad = true;
			}
			if ( $bad ) {
				$remove[] = $attr->nodeName; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			}
		}
		foreach ( $remove as $name ) {
			$node->removeAttribute( $name );
		}
		$children = array();
		foreach ( $node->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			$children[] = $child;
		}
		foreach ( $children as $child ) {
			if ( XML_ELEMENT_NODE === $child->nodeType ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				if ( in_array( strtolower( $child->localName ), self::$elements, true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
					self::clean_node( $child );
				} else {
					$node->removeChild( $child );
				}
			} elseif ( XML_TEXT_NODE !== $child->nodeType || ! in_array( strtolower( $node->localName ), array( 'title', 'desc' ), true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				if ( XML_TEXT_NODE !== $child->nodeType || '' !== trim( (string) $child->textContent ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
					$node->removeChild( $child );
				}
			}
		}
	}

	/**
	 * Read SVGs from a zip file.
	 *
	 * @param string $path Zip file.
	 * @return array|WP_Error name => clean SVG.
	 */
	public static function read_zip( $path ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'lgaep_no_zip', __( 'This server cannot open zip files (the PHP zip extension is missing).', 'laghavi-addons-pro-for-elementor' ) );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			return new WP_Error( 'lgaep_bad_zip', __( 'The zip file could not be opened.', 'laghavi-addons-pro-for-elementor' ) );
		}
		$icons = array();
		for ( $i = 0; $i < $zip->numFiles && count( $icons ) < self::MAX_ICONS; $i++ ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive API.
			$stat = $zip->statIndex( $i );
			if ( ! $stat || false !== strpos( $stat['name'], '__MACOSX' ) || '.svg' !== strtolower( substr( $stat['name'], -4 ) ) || $stat['size'] > self::MAX_BYTES ) {
				continue;
			}
			$name = sanitize_title( basename( $stat['name'], '.svg' ) );
			$svg  = self::sanitize_svg( (string) $zip->getFromIndex( $i ) );
			if ( '' !== $name && '' !== $svg && ! isset( $icons[ $name ] ) ) {
				$icons[ $name ] = $svg;
			}
		}
		$zip->close();
		if ( ! $icons ) {
			return new WP_Error( 'lgaep_no_icons', __( 'No usable SVG icons were found in the zip file.', 'laghavi-addons-pro-for-elementor' ) );
		}
		ksort( $icons );
		return $icons;
	}

	/**
	 * Stylesheet for the editor: each icon as a CSS mask in the current text colour.
	 *
	 * @param int   $id    Set ID.
	 * @param array $icons name => svg.
	 * @return string
	 */
	public static function stylesheet( $id, $icons ) {
		$css = '.lgaep-ic{display:inline-block;width:1em;height:1em;background-color:currentColor;-webkit-mask:var(--lgaep-ic) center/contain no-repeat;mask:var(--lgaep-ic) center/contain no-repeat}' . "\n";
		foreach ( $icons as $name => $svg ) {
			$css .= '.lgaep-ic-' . absint( $id ) . '-' . sanitize_html_class( $name ) . '{--lgaep-ic:url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}' . "\n";
		}
		return $css;
	}

	/**
	 * Store a set: icons in post meta, editor stylesheet in the uploads folder.
	 *
	 * @param int   $id    Set ID.
	 * @param array $icons name => svg.
	 * @return true|WP_Error
	 */
	public static function store( $id, $icons ) {
		$file = wp_upload_bits( 'lgaep-icons-' . absint( $id ) . '.css', null, self::stylesheet( $id, $icons ) );
		if ( ! empty( $file['error'] ) ) {
			return new WP_Error( 'lgaep_icons_write', (string) $file['error'] );
		}
		self::delete_file( $id );
		update_post_meta( $id, '_lgaep_icons', wp_slash( $icons ) );
		update_post_meta( $id, '_lgaep_icons_css', esc_url_raw( $file['url'] ) );
		update_post_meta( $id, '_lgaep_icons_file', $file['file'] );
		update_post_meta( $id, '_lgaep_icons_ver', substr( md5( implode( '', array_keys( $icons ) ) . time() ), 0, 8 ) );
		return true;
	}

	/**
	 * Remove a set's old stylesheet.
	 *
	 * @param int $id Set ID.
	 */
	private static function delete_file( $id ) {
		$old    = (string) get_post_meta( $id, '_lgaep_icons_file', true );
		$upload = wp_upload_dir();
		if ( $old && 0 === strpos( wp_normalize_path( $old ), wp_normalize_path( $upload['basedir'] ) ) && file_exists( $old ) ) {
			wp_delete_file( $old );
		}
	}

	/**
	 * Clean up when a set is deleted.
	 *
	 * @param int $post_id Post.
	 */
	public static function delete( $post_id ) {
		if ( self::POST_TYPE === get_post_type( $post_id ) ) {
			self::delete_file( $post_id );
		}
	}

	/**
	 * Icons of one set.
	 *
	 * @param int $id Set ID.
	 * @return array
	 */
	public static function icons( $id ) {
		$icons = get_post_meta( $id, '_lgaep_icons', true );
		return is_array( $icons ) ? $icons : array();
	}

	/**
	 * Our sets as tabs in Elementor's icon library.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tabs( $tabs ) {
		$sets = get_posts(
			array(
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 50,
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		foreach ( $sets as $set ) {
			$icons = self::icons( $set->ID );
			$url   = (string) get_post_meta( $set->ID, '_lgaep_icons_css', true );
			if ( ! $icons || ! $url ) {
				continue;
			}
			$tabs[ 'lgaep-icons-' . $set->ID ] = array(
				'name'            => 'lgaep-icons-' . $set->ID,
				'label'           => get_the_title( $set ),
				'url'             => $url,
				'enqueue'         => array(),
				'prefix'          => 'lgaep-ic-' . $set->ID . '-',
				'displayPrefix'   => 'lgaep-ic',
				'labelIcon'       => 'eicon-favorite',
				'ver'             => (string) get_post_meta( $set->ID, '_lgaep_icons_ver', true ),
				'icons'           => array_map( 'strval', array_keys( $icons ) ),
				'native'          => false,
				'render_callback' => array( __CLASS__, 'render' ),
			);
		}
		return $tabs;
	}

	/**
	 * Print an icon as inline SVG on the page.
	 *
	 * @param array  $icon       value, library.
	 * @param array  $attributes Attributes from the widget.
	 * @param string $tag        Tag (unused: SVG is printed).
	 * @return string
	 */
	public static function render( $icon, $attributes = array(), $tag = 'i' ) {
		unset( $tag );
		$id = (int) str_replace( 'lgaep-icons-', '', isset( $icon['library'] ) ? (string) $icon['library'] : '' );
		if ( ! preg_match( '/lgaep-ic-' . $id . '-([a-z0-9_-]+)/', isset( $icon['value'] ) ? (string) $icon['value'] : '', $m ) ) {
			return '';
		}
		$icons = self::icons( $id );
		if ( empty( $icons[ $m[1] ] ) ) {
			return '';
		}
		$class = array( 'e-font-icon-svg', 'lgaep-ic-svg' );
		if ( ! empty( $attributes['class'] ) ) {
			$class = array_merge( $class, (array) $attributes['class'] );
		}
		$svg  = (string) $icons[ $m[1] ];
		$open = strstr( $svg, '>', true );
		$attr = ' class="' . esc_attr( implode( ' ', array_map( 'strval', $class ) ) ) . '" width="1em" height="1em" aria-hidden="true" focusable="false"';
		if ( false === $open || ! preg_match( '/\sfill=/', $open ) ) {
			$attr .= ' fill="currentColor"';
		}
		// Stored SVG was cleaned by sanitize_svg() when it was uploaded.
		return (string) preg_replace( '/^<svg\b/', '<svg' . $attr, $svg, 1 );
	}

	/**
	 * Allow file uploads on the edit form.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function form_tag( $post ) {
		if ( $post && self::POST_TYPE === $post->post_type ) {
			echo ' enctype="multipart/form-data"';
		}
	}

	/**
	 * Meta box.
	 */
	public static function add_box() {
		add_meta_box( 'lgaep-icons-box', __( 'Icons', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Meta box content.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function box( $post ) {
		wp_nonce_field( 'lgaep_icons_save', 'lgaep_icons_nonce' );
		$error = get_transient( 'lgaep_icons_error_' . get_current_user_id() );
		if ( $error ) {
			delete_transient( 'lgaep_icons_error_' . get_current_user_id() );
			echo '<div class="notice notice-error inline"><p>' . esc_html( $error ) . '</p></div>';
		}
		echo '<p><label for="lgaep-icons-zip"><strong>' . esc_html__( 'Zip file of SVG icons', 'laghavi-addons-pro-for-elementor' ) . '</strong></label><br />';
		echo '<input type="file" id="lgaep-icons-zip" name="lgaep_icons_zip" accept=".zip,application/zip" /></p>';
		echo '<p class="description">' . esc_html__( 'One SVG file per icon; the file name becomes the icon name. Uploading a new zip replaces the icons of this set. Scripts, links and styles inside the files are removed. Icons take the text colour.', 'laghavi-addons-pro-for-elementor' ) . '</p>';
		$icons = self::icons( $post->ID );
		if ( $icons ) {
			/* translators: %d: number of icons. */
			echo '<p><strong>' . esc_html( sprintf( _n( '%d icon in this set', '%d icons in this set', count( $icons ), 'laghavi-addons-pro-for-elementor' ), count( $icons ) ) ) . '</strong></p><ul style="display:flex;flex-wrap:wrap;gap:10px;list-style:none;margin:0;padding:0">';
			foreach ( array_slice( $icons, 0, 120, true ) as $name => $svg ) {
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the helper / clean SVG.
				echo '<li style="width:72px;text-align:center;font-size:11px;word-break:break-all"><span style="display:block;font-size:28px;line-height:1;color:#1d2327">' . self::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Clean SVG from sanitize_svg().
					array(
						'value'   => 'lgaep-ic lgaep-ic-' . $post->ID . '-' . $name,
						'library' => 'lgaep-icons-' . $post->ID,
					)
				) . '</span>' . esc_html( $name ) . '</li>';
				unset( $svg );
				// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</ul>';
		}
	}

	/**
	 * Save: read the uploaded zip.
	 *
	 * @param int $post_id Post.
	 */
	public static function save( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['lgaep_icons_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lgaep_icons_nonce'] ) ), 'lgaep_icons_save' ) || ! current_user_can( self::CAP ) ) {
			return;
		}
		if ( empty( $_FILES['lgaep_icons_zip']['tmp_name'] ) || ! empty( $_FILES['lgaep_icons_zip']['error'] ) ) {
			return;
		}
		$tmp  = sanitize_text_field( (string) $_FILES['lgaep_icons_zip']['tmp_name'] );
		$name = isset( $_FILES['lgaep_icons_zip']['name'] ) ? sanitize_file_name( (string) $_FILES['lgaep_icons_zip']['name'] ) : '';
		if ( ! is_uploaded_file( $tmp ) || '.zip' !== strtolower( substr( $name, -4 ) ) || filesize( $tmp ) > 20 * MB_IN_BYTES ) {
			set_transient( 'lgaep_icons_error_' . get_current_user_id(), __( 'Please upload a .zip file (up to 20 MB).', 'laghavi-addons-pro-for-elementor' ), 300 );
			return;
		}
		$icons = self::read_zip( $tmp );
		if ( ! is_wp_error( $icons ) ) {
			$icons = self::store( $post_id, $icons );
		}
		if ( is_wp_error( $icons ) ) {
			set_transient( 'lgaep_icons_error_' . get_current_user_id(), $icons->get_error_message(), 300 );
		}
	}
}
