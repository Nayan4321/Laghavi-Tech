<?php
/**
 * Layout builder screens: the templates library (Matam Blog › Layout builder) and the full-screen editor
 * (same screen with &edit=<template id>).
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layout builder admin.
 */
class MTBP_Builder_Admin {

	const SLUG = 'matam-builder';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_head', array( __CLASS__, 'quiet_notices' ), 1 );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Matam_Admin::add_page( self::SLUG, __( 'Layout builder', 'matam-blogger-pro' ), __( 'Layout builder', 'matam-blogger-pro' ), MTBP_Builder::cap(), array( __CLASS__, 'screen' ), 32 );
	}

	/**
	 * Template ID being edited (0 = library).
	 *
	 * @return int
	 */
	public static function editing() {
		if ( ! Matam_Admin::is_screen( array( self::SLUG ) ) ) {
			return 0;
		}
		$id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the template to open; access is checked below.
		if ( ! $id || MTBP_Builder::CPT !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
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
			$classes .= ' mtbp-fullscreen';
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
	 * Show "Matam layout: <template>" next to posts that use a builder template, in the posts list.
	 *
	 * @param array   $states States.
	 * @param WP_Post $post   Post.
	 * @return array
	 */
	public static function post_states( $states, $post ) {
		$key = (string) get_post_meta( $post->ID, Matam_Layouts::META, true );
		$id  = MTBP_Builder::id_from_key( $key );
		if ( $id && isset( MTBP_Builder::published()[ $id ] ) ) {
			/* translators: %s: template name */
			$states['mtbp_template'] = sprintf( __( 'Layout: %s', 'matam-blogger-pro' ), MTBP_Builder::published()[ $id ]['title'] );
		}
		return $states;
	}

	/**
	 * Scripts and styles.
	 */
	public static function assets() {
		if ( ! Matam_Admin::is_screen( array( self::SLUG ) ) || ! current_user_can( MTBP_Builder::cap() ) ) {
			return;
		}
		$id = self::editing();
		if ( $id ) {
			wp_enqueue_media();
			wp_enqueue_style( 'mtbp-builder-editor', MTBP_URL . 'assets/css/builder-editor.css', array( 'matam-admin' ), mtbp_asset_version( 'assets/css/builder-editor.css' ) );
			wp_enqueue_script( 'mtbp-builder-css', MTBP_URL . 'assets/js/builder-css.js', array(), mtbp_asset_version( 'assets/js/builder-css.js' ), true );
			wp_enqueue_script( 'mtbp-builder-controls', MTBP_URL . 'assets/js/builder-controls.js', array( 'matam-admin' ), mtbp_asset_version( 'assets/js/builder-controls.js' ), true );
			wp_enqueue_script( 'mtbp-builder-editor', MTBP_URL . 'assets/js/builder-editor.js', array( 'matam-admin', 'mtbp-builder-css', 'mtbp-builder-controls' ), mtbp_asset_version( 'assets/js/builder-editor.js' ), true );
			wp_localize_script( 'mtbp-builder-editor', 'mtbpBuilder', self::editor_config( $id ) );
			return;
		}
		wp_enqueue_style( 'mtbp-builder-library', MTBP_URL . 'assets/css/builder-library.css', array( 'matam-admin' ), mtbp_asset_version( 'assets/css/builder-library.css' ) );
		wp_enqueue_script( 'mtbp-builder-library', MTBP_URL . 'assets/js/builder-library.js', array( 'matam-admin' ), mtbp_asset_version( 'assets/js/builder-library.js' ), true );
		wp_localize_script( 'mtbp-builder-library', 'mtbpLibrary', self::library_config() );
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
		$kind    = MTBP_Builder::kind( $id );
		$widgets = array();
		foreach ( MTBP_Builder::widgets() as $key => $w ) {
			$widgets[ $key ] = array(
				'label'    => $w['label'],
				'icon'     => isset( MTBP_Builder::icon_paths()[ $w['icon'] ] ) ? MTBP_Builder::icon( $w['icon'], 22 ) : MTBP_Builder::icon( 'circle', 22 ),
				'cat'      => $w['cat'],
				'kinds'    => array_values( (array) $w['kinds'] ),
				'tabs'     => self::js_tabs( $w['controls'] ),
				'defaults' => isset( $w['defaults'] ) ? (array) $w['defaults'] : new stdClass(),
				'inline'   => isset( $w['inline'] ) ? $w['inline'] : '',
			);
		}
		$preview = get_post_meta( $id, MTBP_Builder::META_PREVIEW, true );
		$preview = is_array( $preview ) ? $preview : array();
		$type    = isset( $preview['type'] ) ? $preview['type'] : ( 'archive' === $kind ? 'home' : 'single' );
		$pid     = isset( $preview['id'] ) ? absint( $preview['id'] ) : 0;

		$contexts = array();
		if ( 'archive' === $kind ) {
			$contexts[] = array( 'home', 0, __( 'Blog page', 'matam-blogger-pro' ) );
			foreach ( get_categories( array( 'number' => 40, 'orderby' => 'count', 'order' => 'DESC' ) ) as $c ) {
				/* translators: %s: category name */
				$contexts[] = array( 'category', (int) $c->term_id, sprintf( __( 'Category: %s', 'matam-blogger-pro' ), $c->name ) );
			}
			$tags = get_tags( array( 'number' => 20, 'orderby' => 'count', 'order' => 'DESC' ) );
			foreach ( is_wp_error( $tags ) ? array() : $tags as $t ) {
				/* translators: %s: tag name */
				$contexts[] = array( 'tag', (int) $t->term_id, sprintf( __( 'Tag: %s', 'matam-blogger-pro' ), $t->name ) );
			}
			foreach ( get_users( array( 'has_published_posts' => Matam_Settings::post_types(), 'number' => 20, 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
				/* translators: %s: author name */
				$contexts[] = array( 'author', (int) $u->ID, sprintf( __( 'Author: %s', 'matam-blogger-pro' ), $u->display_name ) );
			}
			$contexts[] = array( 'search', 0, __( 'Search results', 'matam-blogger-pro' ) );
		} else {
			$posts = get_posts(
				array(
					'post_type'      => Matam_Settings::post_types(),
					'posts_per_page' => 25,
					'post_status'    => 'publish',
				)
			);
			foreach ( $posts as $p ) {
				$contexts[] = array( 'single', (int) $p->ID, '' !== $p->post_title ? $p->post_title : __( '(no title)', 'matam-blogger-pro' ) );
			}
			if ( ! $pid && $posts ) {
				$pid = (int) $posts[0]->ID;
			}
		}

		$starters = array();
		foreach ( MTBP_Builder::starters() as $s ) {
			$starters[] = array(
				'key'   => $s['key'],
				'title' => $s['title'],
				'kind'  => $s['kind'],
				'desc'  => $s['desc'],
				'tree'  => $s['tree'],
			);
		}

		$template          = MTBP_Builder::summary( get_post( $id ) );
		$template['live']  = MTBP_Builder::tree( $id );
		$template['saved'] = (int) get_post_meta( $id, MTBP_Builder::META_DRAFT_T, true );

		$preview_url = '';
		if ( 'archive' === $kind ) {
			$preview_url = get_option( 'page_for_posts' ) && 'page' === get_option( 'show_on_front' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
		} elseif ( 'single' === $kind && $pid ) {
			$preview_url = get_permalink( $pid );
		}

		return array(
			'rest'        => esc_url_raw( rest_url( MTBP_Builder::NS . '/builder/' ) ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'template'    => $template,
			'kind'        => $kind,
			'kinds'       => MTBP_Builder::kinds(),
			'widgets'     => $widgets,
			'categories'  => MTBP_Builder::categories(),
			'section'     => self::js_tabs( array_merge( MTBP_Builder::section_controls(), array( 'advanced' => MTBP_Builder::advanced_controls( 'section' ) ) ) ),
			'column'      => self::js_tabs( array_merge( MTBP_Builder::column_controls(), array( 'advanced' => MTBP_Builder::advanced_controls( 'column' ) ) ) ),
			'page'        => self::js_tabs( MTBP_Builder::page_controls( $kind ) ),
			'advWidget'   => self::js_tabs( array( 'advanced' => MTBP_Builder::advanced_controls( 'widget' ) ) ),
			'globals'     => MTBP_Builder::globals(),
			'fonts'       => MTBP_Builder::fonts(),
			'icons'       => MTBP_Builder::icon_paths(),
			'breakpoints' => MTBP_Builder::breakpoints( $kind ),
			'contexts'    => $contexts,
			'context'     => array(
				'type' => $type,
				'id'   => $pid,
			),
			'frameUrl'    => MTBP_Builder::frame_url( $id, $type, $pid ),
			'previewUrl'  => $preview_url ? add_query_arg(
				array(
					'matam_preview_layout' => 'tpl-' . $id,
					'_wpnonce'             => wp_create_nonce( 'matam_preview' ),
				),
				$preview_url
			) : '',
			'exitUrl'     => admin_url( 'admin.php?page=' . self::SLUG ),
			'starters'    => $starters,
			'canHtml'     => current_user_can( 'unfiltered_html' ),
			'bgPositions' => MTBP_Builder::bg_positions(),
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
			'content'      => __( 'Content', 'matam-blogger-pro' ),
			'style'        => __( 'Style', 'matam-blogger-pro' ),
			'advanced'     => __( 'Advanced', 'matam-blogger-pro' ),
			'widgets'      => __( 'Widgets', 'matam-blogger-pro' ),
			'search'       => __( 'Search widgets…', 'matam-blogger-pro' ),
			'noWidgets'    => __( 'No widget matches your search.', 'matam-blogger-pro' ),
			'section'      => __( 'Section', 'matam-blogger-pro' ),
			'innerSection' => __( 'Inner section', 'matam-blogger-pro' ),
			'column'       => __( 'Column', 'matam-blogger-pro' ),
			'template'     => __( 'Template settings', 'matam-blogger-pro' ),
			'saved'        => __( 'All changes saved', 'matam-blogger-pro' ),
			'unsaved'      => __( 'Unsaved changes', 'matam-blogger-pro' ),
			'saving'       => __( 'Saving…', 'matam-blogger-pro' ),
			'autosaved'    => __( 'Draft saved automatically', 'matam-blogger-pro' ),
			'published'    => __( 'Published. Your site uses the new design now.', 'matam-blogger-pro' ),
			'draftSaved'   => __( 'Draft saved. The site keeps the published version until you publish.', 'matam-blogger-pro' ),
			'error'        => __( 'Could not save. Your work is kept in this browser; please try again.', 'matam-blogger-pro' ),
			'previewError' => __( 'The preview could not be updated. Your changes are kept.', 'matam-blogger-pro' ),
			'leave'        => __( 'You have unsaved changes. Leave anyway?', 'matam-blogger-pro' ),
			'restoreTitle' => __( 'Unsaved work found', 'matam-blogger-pro' ),
			/* translators: %s: date and time of the unsaved changes. */
			'restoreText'  => __( 'This browser kept changes from %s that were not saved. Do you want them back?', 'matam-blogger-pro' ),
			'restore'      => __( 'Restore my changes', 'matam-blogger-pro' ),
			'discard'      => __( 'Discard', 'matam-blogger-pro' ),
			'deleted'      => __( 'Deleted. Press Ctrl+Z to undo.', 'matam-blogger-pro' ),
			'copied'       => __( 'Copied', 'matam-blogger-pro' ),
			'styleCopied'  => __( 'Style copied', 'matam-blogger-pro' ),
			'pasted'       => __( 'Pasted', 'matam-blogger-pro' ),
			'nothingPaste' => __( 'Copy an element or a style first.', 'matam-blogger-pro' ),
			'edit'         => __( 'Edit', 'matam-blogger-pro' ),
			'duplicate'    => __( 'Duplicate', 'matam-blogger-pro' ),
			'copy'         => __( 'Copy', 'matam-blogger-pro' ),
			'paste'        => __( 'Paste after', 'matam-blogger-pro' ),
			'copyStyle'    => __( 'Copy style', 'matam-blogger-pro' ),
			'pasteStyle'   => __( 'Paste style', 'matam-blogger-pro' ),
			'resetStyle'   => __( 'Reset style', 'matam-blogger-pro' ),
			'remove'       => __( 'Delete', 'matam-blogger-pro' ),
			'navigator'    => __( 'Navigator', 'matam-blogger-pro' ),
			'addColumn'    => __( 'Add column', 'matam-blogger-pro' ),
			'maxColumns'   => __( 'A section can have up to 6 columns.', 'matam-blogger-pro' ),
			'chooseLayout' => __( 'Choose the columns of the new section', 'matam-blogger-pro' ),
			'default'      => __( 'Default', 'matam-blogger-pro' ),
			'inherited'    => __( 'Uses the larger screen value', 'matam-blogger-pro' ),
			'desktop'      => __( 'Desktop', 'matam-blogger-pro' ),
			'tablet'       => __( 'Tablet', 'matam-blogger-pro' ),
			'mobile'       => __( 'Mobile', 'matam-blogger-pro' ),
			'linked'       => __( 'Same value on all sides', 'matam-blogger-pro' ),
			'top'          => __( 'Top', 'matam-blogger-pro' ),
			'right'        => __( 'Right', 'matam-blogger-pro' ),
			'bottom'       => __( 'Bottom', 'matam-blogger-pro' ),
			'left'         => __( 'Left', 'matam-blogger-pro' ),
			'clear'        => __( 'Clear', 'matam-blogger-pro' ),
			'choose'       => __( 'Choose', 'matam-blogger-pro' ),
			'chooseImage'  => __( 'Choose image', 'matam-blogger-pro' ),
			'replace'      => __( 'Replace', 'matam-blogger-pro' ),
			'remove2'      => __( 'Remove', 'matam-blogger-pro' ),
			'add'          => __( 'Add', 'matam-blogger-pro' ),
			'addItem'      => __( 'Add item', 'matam-blogger-pro' ),
			'item'         => __( 'Item', 'matam-blogger-pro' ),
			'family'       => __( 'Font', 'matam-blogger-pro' ),
			'size'         => __( 'Size', 'matam-blogger-pro' ),
			'weight'       => __( 'Weight', 'matam-blogger-pro' ),
			'lineHeight'   => __( 'Line height', 'matam-blogger-pro' ),
			'letter'       => __( 'Letter spacing', 'matam-blogger-pro' ),
			'transform'    => __( 'Letters', 'matam-blogger-pro' ),
			'fontStyle'    => __( 'Style', 'matam-blogger-pro' ),
			'decoration'   => __( 'Decoration', 'matam-blogger-pro' ),
			'type'         => __( 'Type', 'matam-blogger-pro' ),
			'classic'      => __( 'Color / image', 'matam-blogger-pro' ),
			'gradient'     => __( 'Gradient', 'matam-blogger-pro' ),
			'color'        => __( 'Color', 'matam-blogger-pro' ),
			'color2'       => __( 'Second color', 'matam-blogger-pro' ),
			'angle'        => __( 'Angle', 'matam-blogger-pro' ),
			'radial'       => __( 'Round', 'matam-blogger-pro' ),
			'linear'       => __( 'Straight', 'matam-blogger-pro' ),
			'position'     => __( 'Position', 'matam-blogger-pro' ),
			'bgSize'       => __( 'Size', 'matam-blogger-pro' ),
			'repeat'       => __( 'Repeat', 'matam-blogger-pro' ),
			'fixed'        => __( 'Fixed while scrolling', 'matam-blogger-pro' ),
			'image'        => __( 'Image', 'matam-blogger-pro' ),
			'borderStyle'  => __( 'Border', 'matam-blogger-pro' ),
			'width'        => __( 'Width', 'matam-blogger-pro' ),
			'none'         => __( 'None', 'matam-blogger-pro' ),
			'shadowOn'     => __( 'Add a shadow', 'matam-blogger-pro' ),
			'blur'         => __( 'Blur', 'matam-blogger-pro' ),
			'spread'       => __( 'Spread', 'matam-blogger-pro' ),
			'inset'        => __( 'Inside', 'matam-blogger-pro' ),
			'openNewTab'   => __( 'Open in a new tab', 'matam-blogger-pro' ),
			'nofollow'     => __( 'Add nofollow', 'matam-blogger-pro' ),
			'linkTo'       => __( 'Link to', 'matam-blogger-pro' ),
			'customUrl'    => __( 'A web address', 'matam-blogger-pro' ),
			'searchHere'   => __( 'Type to search…', 'matam-blogger-pro' ),
			'noIcon'       => __( 'No icon', 'matam-blogger-pro' ),
			'globalColors' => __( 'Site colors', 'matam-blogger-pro' ),
			'globalFonts'  => __( 'Site fonts', 'matam-blogger-pro' ),
			'globalsHelp'  => __( 'Colors and fonts you set here are available in every template. Change one and every place that uses it changes too.', 'matam-blogger-pro' ),
			'addColor'     => __( 'Add color', 'matam-blogger-pro' ),
			'saveGlobals'  => __( 'Save site colors and fonts', 'matam-blogger-pro' ),
			'globalsSaved' => __( 'Site colors and fonts saved.', 'matam-blogger-pro' ),
			'newColor'     => __( 'New color', 'matam-blogger-pro' ),
			'starters'     => __( 'Add from a starter', 'matam-blogger-pro' ),
			'startersHelp' => __( 'Adds the sections of a ready-made design at the end of your template.', 'matam-blogger-pro' ),
			'insert'       => __( 'Insert', 'matam-blogger-pro' ),
			'emptyNav'     => __( 'Nothing here yet.', 'matam-blogger-pro' ),
			'undo'         => __( 'Undo', 'matam-blogger-pro' ),
			'redo'         => __( 'Redo', 'matam-blogger-pro' ),
			'nothingUndo'  => __( 'Nothing to undo.', 'matam-blogger-pro' ),
			'emptyColumn'  => __( 'Empty column', 'matam-blogger-pro' ),
			'widgetHelp'   => __( 'Drag a widget into the page, or click it to add it after the selected element.', 'matam-blogger-pro' ),
			'shortcuts'    => __( 'Keyboard: Ctrl+Z undo, Ctrl+Shift+Z redo, Ctrl+S save, Ctrl+D duplicate, Delete removes, Ctrl+C / Ctrl+V copy and paste.', 'matam-blogger-pro' ),
			'cssUnit'      => __( 'Unit', 'matam-blogger-pro' ),
			'useDefault'   => __( 'Back to default', 'matam-blogger-pro' ),
			'loadingFrame' => __( 'Loading the preview…', 'matam-blogger-pro' ),
			'publish'      => __( 'Publish', 'matam-blogger-pro' ),
			'update'       => __( 'Update', 'matam-blogger-pro' ),
			'move'         => __( 'Drag to move', 'matam-blogger-pro' ),
		);
	}

	/**
	 * Library config.
	 *
	 * @return array
	 */
	private static function library_config() {
		$starters = array();
		foreach ( MTBP_Builder::starters() as $s ) {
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
		foreach ( MTBP_Builder::widgets() as $key => $w ) {
			$icons[ $key ] = $w['label'];
		}
		return array(
			'rest'     => esc_url_raw( rest_url( MTBP_Builder::NS . '/builder/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'starters' => $starters,
			'items'    => MTBP_Builder::rest_list(),
			'kinds'    => MTBP_Builder::kinds(),
			'cats'     => $cats,
			'widgets'  => $icons,
			'editUrl'  => admin_url( 'admin.php?page=' . self::SLUG . '&edit=' ),
			'i18n'     => array(
				'published'   => __( 'Published', 'matam-blogger-pro' ),
				'draft'       => __( 'Draft', 'matam-blogger-pro' ),
				'edit'        => __( 'Edit', 'matam-blogger-pro' ),
				'use'         => __( 'Use on my site', 'matam-blogger-pro' ),
				'duplicate'   => __( 'Duplicate', 'matam-blogger-pro' ),
				'export'      => __( 'Export', 'matam-blogger-pro' ),
				'delete'      => __( 'Delete', 'matam-blogger-pro' ),
				'confirmDel'  => __( 'Move this template to the trash? Pages that use it go back to the default layout.', 'matam-blogger-pro' ),
				'usedFor'     => __( 'Used for:', 'matam-blogger-pro' ),
				/* translators: %d: number of posts */
				'postsUsing'  => __( '%d articles chose it', 'matam-blogger-pro' ),
				'notUsed'     => __( 'Not used on the site yet', 'matam-blogger-pro' ),
				'useThis'     => __( 'Use this design', 'matam-blogger-pro' ),
				'creating'    => __( 'Creating…', 'matam-blogger-pro' ),
				'done'        => __( 'Done.', 'matam-blogger-pro' ),
				'unsavedDraft' => __( 'Has unsaved draft changes', 'matam-blogger-pro' ),
				'imported'    => __( 'Template imported.', 'matam-blogger-pro' ),
				'badFile'     => __( 'This file could not be read.', 'matam-blogger-pro' ),
				'pickPosts'   => __( 'Pick at least one article.', 'matam-blogger-pro' ),
				'pickCat'     => __( 'Pick a category.', 'matam-blogger-pro' ),
				'emptySection' => __( 'Empty', 'matam-blogger-pro' ),
				'modified'    => __( 'Changed', 'matam-blogger-pro' ),
				'asBlog'      => __( 'Blog page and all archives', 'matam-blogger-pro' ),
				'asBlogHelp'  => __( 'The blog page, categories, tags, authors, dates and search results use this design.', 'matam-blogger-pro' ),
				'asCategory'  => __( 'Only one category', 'matam-blogger-pro' ),
				'asSingle'    => __( 'All articles', 'matam-blogger-pro' ),
				'asSingleHelp' => __( 'Every article uses this design, except articles that chose their own layout.', 'matam-blogger-pro' ),
				'asPosts'     => __( 'Only chosen articles', 'matam-blogger-pro' ),
				'searchPosts' => __( 'Search articles…', 'matam-blogger-pro' ),
				'asCard'      => __( 'Cards in blog lists', 'matam-blogger-pro' ),
				'asCardHelp'  => __( 'Blog lists show each article with this card. You can still pick another card per layout in Design.', 'matam-blogger-pro' ),
			),
		);
	}

	/**
	 * The screen: editor when &edit= is set, otherwise the library.
	 */
	public static function screen() {
		if ( ! current_user_can( MTBP_Builder::cap() ) ) {
			return;
		}
		$id = self::editing();
		if ( $id ) {
			include MTBP_DIR . 'templates/builder-editor.php';
			return;
		}
		include MTBP_DIR . 'templates/builder-library.php';
	}
}
