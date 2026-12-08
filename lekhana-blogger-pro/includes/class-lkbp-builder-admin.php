<?php
/**
 * Layout builder screens: the templates library (Lekhana Blog › Layout builder) and the full-screen editor
 * (same screen with &edit=<template id>).
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layout builder admin.
 */
class LKBP_Builder_Admin {

	const SLUG = 'lekhana-builder';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_head', array( __CLASS__, 'quiet_notices' ), 1 );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( self::SLUG, __( 'Layout builder', 'lekhana-blogger-pro' ), __( 'Layout builder', 'lekhana-blogger-pro' ), LKBP_Builder::cap(), array( __CLASS__, 'screen' ), 32 );
	}

	/**
	 * Template ID being edited (0 = library).
	 *
	 * @return int
	 */
	public static function editing() {
		if ( ! Lekhana_Admin::is_screen( array( self::SLUG ) ) ) {
			return 0;
		}
		$id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the template to open; access is checked below.
		if ( ! $id || LKBP_Builder::CPT !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return 0;
		}
		return $id;
	}

	/**
	 * Full-screen editor: hide the admin menu and bar.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		if ( self::editing() ) {
			$classes .= ' lkbb-fullscreen';
		}
		return $classes;
	}

	/**
	 * No admin notices over the editor.
	 */
	public static function quiet_notices() {
		if ( self::editing() ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	}

	/**
	 * Show "Lekhana layout: <template>" next to posts that use a builder template, in the posts list.
	 *
	 * @param array   $states States.
	 * @param WP_Post $post   Post.
	 * @return array
	 */
	public static function post_states( $states, $post ) {
		$key = (string) get_post_meta( $post->ID, Lekhana_Layouts::META, true );
		$id  = LKBP_Builder::id_from_key( $key );
		if ( $id && isset( LKBP_Builder::published()[ $id ] ) ) {
			/* translators: %s: template name */
			$states['lkbp_template'] = sprintf( __( 'Layout: %s', 'lekhana-blogger-pro' ), LKBP_Builder::published()[ $id ]['title'] );
		}
		return $states;
	}

	/**
	 * Scripts and styles.
	 */
	public static function assets() {
		if ( ! Lekhana_Admin::is_screen( array( self::SLUG ) ) || ! current_user_can( LKBP_Builder::cap() ) ) {
			return;
		}
		$id = self::editing();
		if ( $id ) {
			wp_enqueue_media();
			wp_enqueue_style( 'lkbb-builder-editor', LKBP_URL . 'assets/css/builder-editor.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/builder-editor.css' ) );
			wp_enqueue_script( 'lkbb-builder-css', LKBP_URL . 'assets/js/builder-css.js', array(), lkbp_asset_version( 'assets/js/builder-css.js' ), true );
			wp_enqueue_script( 'lkbb-builder-controls', LKBP_URL . 'assets/js/builder-controls.js', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/js/builder-controls.js' ), true );
			wp_enqueue_script( 'lkbb-builder-editor', LKBP_URL . 'assets/js/builder-editor.js', array( 'lekhana-admin', 'lkbb-builder-css', 'lkbb-builder-controls' ), lkbp_asset_version( 'assets/js/builder-editor.js' ), true );
			wp_localize_script( 'lkbb-builder-editor', 'lkbpBuilder', self::editor_config( $id ) );
			return;
		}
		wp_enqueue_style( 'lkbb-builder-library', LKBP_URL . 'assets/css/builder-library.css', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/css/builder-library.css' ) );
		wp_enqueue_script( 'lkbb-builder-library', LKBP_URL . 'assets/js/builder-library.js', array( 'lekhana-admin' ), lkbp_asset_version( 'assets/js/builder-library.js' ), true );
		wp_localize_script( 'lkbb-builder-library', 'lkbpLibrary', self::library_config() );
	}

	/**
	 * Controls in a JS-friendly shape: choices become [value, label] pairs so their order survives.
	 *
	 * @param array $tabs Tabs => sections.
	 * @return array
	 */
	public static function js_tabs( $tabs ) {
		$out = array();
		foreach ( (array) $tabs as $tab => $sections ) {
			$list = array();
			foreach ( (array) $sections as $section ) {
				$fields = array();
				foreach ( isset( $section['fields'] ) ? (array) $section['fields'] : array() as $key => $field ) {
					$fields[] = self::js_field( $key, $field );
				}
				$list[] = array(
					'label'  => isset( $section['label'] ) ? $section['label'] : '',
					'fields' => $fields,
				);
			}
			$out[] = array(
				'tab'      => $tab,
				'sections' => $list,
			);
		}
		return $out;
	}

	/**
	 * One field for JS.
	 *
	 * @param string $key   Key.
	 * @param array  $field Field.
	 * @return array
	 */
	private static function js_field( $key, $field ) {
		$field['key'] = (string) $key;
		foreach ( array( 'choices', 'dynamic' ) as $c ) {
			if ( isset( $field[ $c ] ) && is_array( $field[ $c ] ) ) {
				$pairs = array();
				foreach ( $field[ $c ] as $v => $label ) {
					$pairs[] = array( (string) $v, (string) $label );
				}
				$field[ $c ] = $pairs;
			}
		}
		if ( isset( $field['css'] ) && is_array( $field['css'] ) ) {
			$pairs = array();
			foreach ( $field['css'] as $sel => $decl ) {
				$pairs[] = array( (string) $sel, (string) $decl );
			}
			$field['css'] = $pairs;
		}
		if ( isset( $field['condition'] ) && is_array( $field['condition'] ) ) {
			$cond = array();
			foreach ( $field['condition'] as $k => $v ) {
				$cond[] = array( (string) $k, array_map( array( __CLASS__, 'cond_value' ), (array) $v ) );
			}
			$field['condition'] = $cond;
		}
		if ( isset( $field['fields'] ) && is_array( $field['fields'] ) ) {
			$subs = array();
			foreach ( $field['fields'] as $k => $sub ) {
				$subs[] = self::js_field( $k, $sub );
			}
			$field['fields'] = $subs;
		}
		return $field;
	}

	/**
	 * Condition value for JS (booleans as '1' / '').
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function cond_value( $v ) {
		if ( is_bool( $v ) ) {
			return $v ? '1' : '';
		}
		return (string) $v;
	}

	/**
	 * Everything the editor needs.
	 *
	 * @param int $id Template ID.
	 * @return array
	 */
	public static function editor_config( $id ) {
		$kind    = LKBP_Builder::kind( $id );
		$widgets = array();
		foreach ( LKBP_Builder::widgets() as $key => $w ) {
			$widgets[ $key ] = array(
				'label'    => $w['label'],
				'icon'     => isset( LKBP_Builder::icon_paths()[ $w['icon'] ] ) ? LKBP_Builder::icon( $w['icon'], 22 ) : LKBP_Builder::icon( 'circle', 22 ),
				'cat'      => $w['cat'],
				'kinds'    => array_values( (array) $w['kinds'] ),
				'tabs'     => self::js_tabs( $w['controls'] ),
				'defaults' => isset( $w['defaults'] ) ? (array) $w['defaults'] : new stdClass(),
				'inline'   => isset( $w['inline'] ) ? $w['inline'] : '',
			);
		}
		$preview = get_post_meta( $id, LKBP_Builder::META_PREVIEW, true );
		$preview = is_array( $preview ) ? $preview : array();
		$type    = isset( $preview['type'] ) ? $preview['type'] : ( 'archive' === $kind ? 'home' : 'single' );
		$pid     = isset( $preview['id'] ) ? absint( $preview['id'] ) : 0;

		$contexts = array();
		if ( 'archive' === $kind ) {
			$contexts[] = array( 'home', 0, __( 'Blog page', 'lekhana-blogger-pro' ) );
			foreach ( get_categories( array( 'number' => 40, 'orderby' => 'count', 'order' => 'DESC' ) ) as $c ) {
				/* translators: %s: category name */
				$contexts[] = array( 'category', (int) $c->term_id, sprintf( __( 'Category: %s', 'lekhana-blogger-pro' ), $c->name ) );
			}
			$tags = get_tags( array( 'number' => 20, 'orderby' => 'count', 'order' => 'DESC' ) );
			foreach ( is_wp_error( $tags ) ? array() : $tags as $t ) {
				/* translators: %s: tag name */
				$contexts[] = array( 'tag', (int) $t->term_id, sprintf( __( 'Tag: %s', 'lekhana-blogger-pro' ), $t->name ) );
			}
			foreach ( get_users( array( 'has_published_posts' => Lekhana_Settings::post_types(), 'number' => 20, 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
				/* translators: %s: author name */
				$contexts[] = array( 'author', (int) $u->ID, sprintf( __( 'Author: %s', 'lekhana-blogger-pro' ), $u->display_name ) );
			}
			$contexts[] = array( 'search', 0, __( 'Search results', 'lekhana-blogger-pro' ) );
		} else {
			$posts = get_posts(
				array(
					'post_type'      => Lekhana_Settings::post_types(),
					'posts_per_page' => 25,
					'post_status'    => 'publish',
				)
			);
			foreach ( $posts as $p ) {
				$contexts[] = array( 'single', (int) $p->ID, '' !== $p->post_title ? $p->post_title : __( '(no title)', 'lekhana-blogger-pro' ) );
			}
			if ( ! $pid && $posts ) {
				$pid = (int) $posts[0]->ID;
			}
		}

		$starters = array();
		foreach ( LKBP_Builder::starters() as $s ) {
			$starters[] = array(
				'key'   => $s['key'],
				'title' => $s['title'],
				'kind'  => $s['kind'],
				'desc'  => $s['desc'],
				'tree'  => $s['tree'],
			);
		}

		$template          = LKBP_Builder::summary( get_post( $id ) );
		$template['live']  = LKBP_Builder::tree( $id );
		$template['saved'] = (int) get_post_meta( $id, LKBP_Builder::META_DRAFT_T, true );

		$preview_url = '';
		if ( 'archive' === $kind ) {
			$preview_url = get_option( 'page_for_posts' ) && 'page' === get_option( 'show_on_front' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
		} elseif ( 'single' === $kind && $pid ) {
			$preview_url = get_permalink( $pid );
		}

		return array(
			'rest'        => esc_url_raw( rest_url( LKBP_Builder::NS . '/builder/' ) ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'template'    => $template,
			'kind'        => $kind,
			'kinds'       => LKBP_Builder::kinds(),
			'widgets'     => $widgets,
			'categories'  => LKBP_Builder::categories(),
			'section'     => self::js_tabs( array_merge( LKBP_Builder::section_controls(), array( 'advanced' => LKBP_Builder::advanced_controls( 'section' ) ) ) ),
			'column'      => self::js_tabs( array_merge( LKBP_Builder::column_controls(), array( 'advanced' => LKBP_Builder::advanced_controls( 'column' ) ) ) ),
			'page'        => self::js_tabs( LKBP_Builder::page_controls( $kind ) ),
			'advWidget'   => self::js_tabs( array( 'advanced' => LKBP_Builder::advanced_controls( 'widget' ) ) ),
			'globals'     => LKBP_Builder::globals(),
			'fonts'       => LKBP_Builder::fonts(),
			'icons'       => LKBP_Builder::icon_paths(),
			'breakpoints' => LKBP_Builder::breakpoints( $kind ),
			'contexts'    => $contexts,
			'context'     => array(
				'type' => $type,
				'id'   => $pid,
			),
			'frameUrl'    => LKBP_Builder::frame_url( $id, $type, $pid ),
			'previewUrl'  => $preview_url ? add_query_arg(
				array(
					'lekhana_preview_layout' => 'tpl-' . $id,
					'_wpnonce'             => wp_create_nonce( 'lekhana_preview' ),
				),
				$preview_url
			) : '',
			'exitUrl'     => admin_url( 'admin.php?page=' . self::SLUG ),
			'starters'    => $starters,
			'canHtml'     => current_user_can( 'unfiltered_html' ),
			'bgPositions' => LKBP_Builder::bg_positions(),
			'i18n'        => self::editor_strings(),
		);
	}

	/**
	 * Editor texts.
	 *
	 * @return array
	 */
	private static function editor_strings() {
		return array(
			'content'      => __( 'Content', 'lekhana-blogger-pro' ),
			'style'        => __( 'Style', 'lekhana-blogger-pro' ),
			'advanced'     => __( 'Advanced', 'lekhana-blogger-pro' ),
			'widgets'      => __( 'Widgets', 'lekhana-blogger-pro' ),
			'search'       => __( 'Search widgets…', 'lekhana-blogger-pro' ),
			'noWidgets'    => __( 'No widget matches your search.', 'lekhana-blogger-pro' ),
			'section'      => __( 'Section', 'lekhana-blogger-pro' ),
			'innerSection' => __( 'Inner section', 'lekhana-blogger-pro' ),
			'column'       => __( 'Column', 'lekhana-blogger-pro' ),
			'template'     => __( 'Template settings', 'lekhana-blogger-pro' ),
			'saved'        => __( 'All changes saved', 'lekhana-blogger-pro' ),
			'unsaved'      => __( 'Unsaved changes', 'lekhana-blogger-pro' ),
			'saving'       => __( 'Saving…', 'lekhana-blogger-pro' ),
			'autosaved'    => __( 'Draft saved automatically', 'lekhana-blogger-pro' ),
			'published'    => __( 'Published. Your site uses the new design now.', 'lekhana-blogger-pro' ),
			'draftSaved'   => __( 'Draft saved. The site keeps the published version until you publish.', 'lekhana-blogger-pro' ),
			'error'        => __( 'Could not save. Your work is kept in this browser; please try again.', 'lekhana-blogger-pro' ),
			'previewError' => __( 'The preview could not be updated. Your changes are kept.', 'lekhana-blogger-pro' ),
			'leave'        => __( 'You have unsaved changes. Leave anyway?', 'lekhana-blogger-pro' ),
			'restoreTitle' => __( 'Unsaved work found', 'lekhana-blogger-pro' ),
			/* translators: %s: date and time of the unsaved changes. */
			'restoreText'  => __( 'This browser kept changes from %s that were not saved. Do you want them back?', 'lekhana-blogger-pro' ),
			'restore'      => __( 'Restore my changes', 'lekhana-blogger-pro' ),
			'discard'      => __( 'Discard', 'lekhana-blogger-pro' ),
			'deleted'      => __( 'Deleted. Press Ctrl+Z to undo.', 'lekhana-blogger-pro' ),
			'copied'       => __( 'Copied', 'lekhana-blogger-pro' ),
			'styleCopied'  => __( 'Style copied', 'lekhana-blogger-pro' ),
			'pasted'       => __( 'Pasted', 'lekhana-blogger-pro' ),
			'nothingPaste' => __( 'Copy an element or a style first.', 'lekhana-blogger-pro' ),
			'edit'         => __( 'Edit', 'lekhana-blogger-pro' ),
			'duplicate'    => __( 'Duplicate', 'lekhana-blogger-pro' ),
			'copy'         => __( 'Copy', 'lekhana-blogger-pro' ),
			'paste'        => __( 'Paste after', 'lekhana-blogger-pro' ),
			'copyStyle'    => __( 'Copy style', 'lekhana-blogger-pro' ),
			'pasteStyle'   => __( 'Paste style', 'lekhana-blogger-pro' ),
			'resetStyle'   => __( 'Reset style', 'lekhana-blogger-pro' ),
			'remove'       => __( 'Delete', 'lekhana-blogger-pro' ),
			'navigator'    => __( 'Navigator', 'lekhana-blogger-pro' ),
			'addColumn'    => __( 'Add column', 'lekhana-blogger-pro' ),
			'maxColumns'   => __( 'A section can have up to 6 columns.', 'lekhana-blogger-pro' ),
			'chooseLayout' => __( 'Choose the columns of the new section', 'lekhana-blogger-pro' ),
			'default'      => __( 'Default', 'lekhana-blogger-pro' ),
			'inherited'    => __( 'Uses the larger screen value', 'lekhana-blogger-pro' ),
			'desktop'      => __( 'Desktop', 'lekhana-blogger-pro' ),
			'tablet'       => __( 'Tablet', 'lekhana-blogger-pro' ),
			'mobile'       => __( 'Mobile', 'lekhana-blogger-pro' ),
			'linked'       => __( 'Same value on all sides', 'lekhana-blogger-pro' ),
			'top'          => __( 'Top', 'lekhana-blogger-pro' ),
			'right'        => __( 'Right', 'lekhana-blogger-pro' ),
			'bottom'       => __( 'Bottom', 'lekhana-blogger-pro' ),
			'left'         => __( 'Left', 'lekhana-blogger-pro' ),
			'clear'        => __( 'Clear', 'lekhana-blogger-pro' ),
			'choose'       => __( 'Choose', 'lekhana-blogger-pro' ),
			'chooseImage'  => __( 'Choose image', 'lekhana-blogger-pro' ),
			'replace'      => __( 'Replace', 'lekhana-blogger-pro' ),
			'remove2'      => __( 'Remove', 'lekhana-blogger-pro' ),
			'add'          => __( 'Add', 'lekhana-blogger-pro' ),
			'addItem'      => __( 'Add item', 'lekhana-blogger-pro' ),
			'item'         => __( 'Item', 'lekhana-blogger-pro' ),
			'family'       => __( 'Font', 'lekhana-blogger-pro' ),
			'size'         => __( 'Size', 'lekhana-blogger-pro' ),
			'weight'       => __( 'Weight', 'lekhana-blogger-pro' ),
			'lineHeight'   => __( 'Line height', 'lekhana-blogger-pro' ),
			'letter'       => __( 'Letter spacing', 'lekhana-blogger-pro' ),
			'transform'    => __( 'Letters', 'lekhana-blogger-pro' ),
			'fontStyle'    => __( 'Style', 'lekhana-blogger-pro' ),
			'decoration'   => __( 'Decoration', 'lekhana-blogger-pro' ),
			'type'         => __( 'Type', 'lekhana-blogger-pro' ),
			'classic'      => __( 'Color / image', 'lekhana-blogger-pro' ),
			'gradient'     => __( 'Gradient', 'lekhana-blogger-pro' ),
			'color'        => __( 'Color', 'lekhana-blogger-pro' ),
			'color2'       => __( 'Second color', 'lekhana-blogger-pro' ),
			'angle'        => __( 'Angle', 'lekhana-blogger-pro' ),
			'radial'       => __( 'Round', 'lekhana-blogger-pro' ),
			'linear'       => __( 'Straight', 'lekhana-blogger-pro' ),
			'position'     => __( 'Position', 'lekhana-blogger-pro' ),
			'bgSize'       => __( 'Size', 'lekhana-blogger-pro' ),
			'repeat'       => __( 'Repeat', 'lekhana-blogger-pro' ),
			'fixed'        => __( 'Fixed while scrolling', 'lekhana-blogger-pro' ),
			'image'        => __( 'Image', 'lekhana-blogger-pro' ),
			'borderStyle'  => __( 'Border', 'lekhana-blogger-pro' ),
			'width'        => __( 'Width', 'lekhana-blogger-pro' ),
			'none'         => __( 'None', 'lekhana-blogger-pro' ),
			'shadowOn'     => __( 'Add a shadow', 'lekhana-blogger-pro' ),
			'blur'         => __( 'Blur', 'lekhana-blogger-pro' ),
			'spread'       => __( 'Spread', 'lekhana-blogger-pro' ),
			'inset'        => __( 'Inside', 'lekhana-blogger-pro' ),
			'openNewTab'   => __( 'Open in a new tab', 'lekhana-blogger-pro' ),
			'nofollow'     => __( 'Add nofollow', 'lekhana-blogger-pro' ),
			'linkTo'       => __( 'Link to', 'lekhana-blogger-pro' ),
			'customUrl'    => __( 'A web address', 'lekhana-blogger-pro' ),
			'searchHere'   => __( 'Type to search…', 'lekhana-blogger-pro' ),
			'noIcon'       => __( 'No icon', 'lekhana-blogger-pro' ),
			'globalColors' => __( 'Site colors', 'lekhana-blogger-pro' ),
			'globalFonts'  => __( 'Site fonts', 'lekhana-blogger-pro' ),
			'globalsHelp'  => __( 'Colors and fonts you set here are available in every template. Change one and every place that uses it changes too.', 'lekhana-blogger-pro' ),
			'addColor'     => __( 'Add color', 'lekhana-blogger-pro' ),
			'saveGlobals'  => __( 'Save site colors and fonts', 'lekhana-blogger-pro' ),
			'globalsSaved' => __( 'Site colors and fonts saved.', 'lekhana-blogger-pro' ),
			'newColor'     => __( 'New color', 'lekhana-blogger-pro' ),
			'starters'     => __( 'Add from a starter', 'lekhana-blogger-pro' ),
			'startersHelp' => __( 'Adds the sections of a ready-made design at the end of your template.', 'lekhana-blogger-pro' ),
			'insert'       => __( 'Insert', 'lekhana-blogger-pro' ),
			'emptyNav'     => __( 'Nothing here yet.', 'lekhana-blogger-pro' ),
			'undo'         => __( 'Undo', 'lekhana-blogger-pro' ),
			'redo'         => __( 'Redo', 'lekhana-blogger-pro' ),
			'nothingUndo'  => __( 'Nothing to undo.', 'lekhana-blogger-pro' ),
			'emptyColumn'  => __( 'Empty column', 'lekhana-blogger-pro' ),
			'widgetHelp'   => __( 'Drag a widget into the page, or click it to add it after the selected element.', 'lekhana-blogger-pro' ),
			'shortcuts'    => __( 'Keyboard: Ctrl+Z undo, Ctrl+Shift+Z redo, Ctrl+S save, Ctrl+D duplicate, Delete removes, Ctrl+C / Ctrl+V copy and paste.', 'lekhana-blogger-pro' ),
			'cssUnit'      => __( 'Unit', 'lekhana-blogger-pro' ),
			'useDefault'   => __( 'Back to default', 'lekhana-blogger-pro' ),
			'loadingFrame' => __( 'Loading the preview…', 'lekhana-blogger-pro' ),
			'publish'      => __( 'Publish', 'lekhana-blogger-pro' ),
			'update'       => __( 'Update', 'lekhana-blogger-pro' ),
			'move'         => __( 'Drag to move', 'lekhana-blogger-pro' ),
		);
	}

	/**
	 * Library config.
	 *
	 * @return array
	 */
	private static function library_config() {
		$starters = array();
		foreach ( LKBP_Builder::starters() as $s ) {
			$starters[] = array(
				'key'    => $s['key'],
				'title'  => $s['title'],
				'kind'   => $s['kind'],
				'desc'   => $s['desc'],
				'layout' => $s['layout'],
				'tree'   => $s['tree'],
			);
		}
		$cats = array();
		foreach ( get_categories( array( 'hide_empty' => false, 'number' => 200 ) ) as $c ) {
			$cats[] = array( (int) $c->term_id, $c->name );
		}
		$icons = array();
		foreach ( LKBP_Builder::widgets() as $key => $w ) {
			$icons[ $key ] = $w['label'];
		}
		return array(
			'rest'     => esc_url_raw( rest_url( LKBP_Builder::NS . '/builder/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'starters' => $starters,
			'items'    => LKBP_Builder::rest_list(),
			'kinds'    => LKBP_Builder::kinds(),
			'cats'     => $cats,
			'widgets'  => $icons,
			'editUrl'  => admin_url( 'admin.php?page=' . self::SLUG . '&edit=' ),
			'i18n'     => array(
				'published'   => __( 'Published', 'lekhana-blogger-pro' ),
				'draft'       => __( 'Draft', 'lekhana-blogger-pro' ),
				'edit'        => __( 'Edit', 'lekhana-blogger-pro' ),
				'use'         => __( 'Use on my site', 'lekhana-blogger-pro' ),
				'duplicate'   => __( 'Duplicate', 'lekhana-blogger-pro' ),
				'export'      => __( 'Export', 'lekhana-blogger-pro' ),
				'delete'      => __( 'Delete', 'lekhana-blogger-pro' ),
				'confirmDel'  => __( 'Move this template to the trash? Pages that use it go back to the default layout.', 'lekhana-blogger-pro' ),
				'usedFor'     => __( 'Used for:', 'lekhana-blogger-pro' ),
				/* translators: %d: number of posts */
				'postsUsing'  => __( '%d articles chose it', 'lekhana-blogger-pro' ),
				'notUsed'     => __( 'Not used on the site yet', 'lekhana-blogger-pro' ),
				'useThis'     => __( 'Use this design', 'lekhana-blogger-pro' ),
				'creating'    => __( 'Creating…', 'lekhana-blogger-pro' ),
				'done'        => __( 'Done.', 'lekhana-blogger-pro' ),
				'unsavedDraft' => __( 'Has unsaved draft changes', 'lekhana-blogger-pro' ),
				'imported'    => __( 'Template imported.', 'lekhana-blogger-pro' ),
				'badFile'     => __( 'This file could not be read.', 'lekhana-blogger-pro' ),
				'pickPosts'   => __( 'Pick at least one article.', 'lekhana-blogger-pro' ),
				'pickCat'     => __( 'Pick a category.', 'lekhana-blogger-pro' ),
				'emptySection' => __( 'Empty', 'lekhana-blogger-pro' ),
				'modified'    => __( 'Changed', 'lekhana-blogger-pro' ),
				'asBlog'      => __( 'Blog page and all archives', 'lekhana-blogger-pro' ),
				'asBlogHelp'  => __( 'The blog page, categories, tags, authors, dates and search results use this design.', 'lekhana-blogger-pro' ),
				'asCategory'  => __( 'Only one category', 'lekhana-blogger-pro' ),
				'asSingle'    => __( 'All articles', 'lekhana-blogger-pro' ),
				'asSingleHelp' => __( 'Every article uses this design, except articles that chose their own layout.', 'lekhana-blogger-pro' ),
				'asPosts'     => __( 'Only chosen articles', 'lekhana-blogger-pro' ),
				'searchPosts' => __( 'Search articles…', 'lekhana-blogger-pro' ),
				'asCard'      => __( 'Cards in blog lists', 'lekhana-blogger-pro' ),
				'asCardHelp'  => __( 'Blog lists show each article with this card. You can still pick another card per layout in Design.', 'lekhana-blogger-pro' ),
			),
		);
	}

	/**
	 * The screen: editor when &edit= is set, otherwise the library.
	 */
	public static function screen() {
		if ( ! current_user_can( LKBP_Builder::cap() ) ) {
			return;
		}
		$id = self::editing();
		if ( $id ) {
			include LKBP_DIR . 'templates/builder-editor.php';
			return;
		}
		include LKBP_DIR . 'templates/builder-library.php';
	}
}
