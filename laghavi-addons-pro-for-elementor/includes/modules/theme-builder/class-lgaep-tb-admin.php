<?php
/**
 * Theme Builder: settings box (type, layout, conditions, priority, preview), list columns and editor sync.
 *
 * @package LaghaviAddonsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin side of the theme builder.
 */
class LGAEP_TB_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		$pt = LGAEP_Theme_Builder::POST_TYPE;
		add_action( 'add_meta_boxes_' . $pt, array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_' . $pt, array( __CLASS__, 'save' ) );
		add_filter( 'manage_' . $pt . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . $pt . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'elementor/document/after_save', array( __CLASS__, 'after_editor_save' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'states' ), 10, 2 );
	}

	/**
	 * Styles and script for the settings box.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || LGAEP_Theme_Builder::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'lgaep-theme-builder-admin', LGAEP_URL . 'assets/css/theme-builder-admin.css', array(), LGAEP_VERSION );
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_script( 'lgaep-theme-builder-admin', LGAEP_URL . 'assets/js/theme-builder-admin.js', array(), LGAEP_VERSION, true );
		$tax_rest = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
			if ( ! empty( $tax->show_in_rest ) ) {
				$tax_rest[ $tax->name ] = $tax->rest_base ? $tax->rest_base : $tax->name;
			}
		}
		$pt_rest = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( ! empty( $pt->show_in_rest ) ) {
				$pt_rest[ $pt->name ] = $pt->rest_base ? $pt->rest_base : $pt->name;
			}
		}
		wp_localize_script(
			'lgaep-theme-builder-admin',
			'lgaepThemeBuilder',
			array(
				'rest'     => esc_url_raw( rest_url() ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'kinds'    => LGAEP_TB_Conditions::kinds_for_types(),
				'taxRest'  => $tax_rest,
				'typeRest' => $pt_rest,
				'i18n'     => array(
					'remove'    => __( 'Remove', 'laghavi-addons-pro-for-elementor' ),
					'noResults' => __( 'Nothing found. You can also type an ID and press Enter.', 'laghavi-addons-pro-for-elementor' ),
					'searching' => __( 'Searching…', 'laghavi-addons-pro-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Settings box.
	 */
	public static function add_box() {
		add_meta_box( 'lgaep-tb-settings', __( 'Template settings', 'laghavi-addons-pro-for-elementor' ), array( __CLASS__, 'box' ), LGAEP_Theme_Builder::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Sample content the editor can preview with, grouped, for a template type.
	 *
	 * @param string $type Template type.
	 * @return array group label => array( value => label )
	 */
	public static function preview_choices( $type ) {
		$out    = array();
		$single = in_array( $type, array( 'single', 'product' ), true );
		if ( $single ) {
			$types = 'product' === $type ? array( 'product' => __( 'Products', 'laghavi-addons-pro-for-elementor' ) ) : array();
			if ( ! $types ) {
				foreach ( LGAEP_TB_Conditions::post_types() as $name => $label ) {
					$obj            = get_post_type_object( $name );
					$types[ $name ] = $obj ? $obj->labels->name : $label;
				}
			}
			foreach ( $types as $name => $label ) {
				$posts = get_posts(
					array(
						'post_type'      => $name,
						'posts_per_page' => 'post' === $name || 'product' === $name ? 20 : 10,
						'post_status'    => 'publish',
						'no_found_rows'  => true,
					)
				);
				foreach ( $posts as $p ) {
					$out[ $label ][ 'post:' . $p->ID ] = '' !== $p->post_title ? wp_html_excerpt( $p->post_title, 60, '…' ) : '#' . $p->ID;
				}
			}
			return $out;
		}
		if ( in_array( $type, array( 'archive', 'product-archive' ), true ) ) {
			$taxes = 'product-archive' === $type ? array_intersect_key( LGAEP_TB_Conditions::taxonomies(), array_flip( array( 'product_cat', 'product_tag' ) ) ) : LGAEP_TB_Conditions::taxonomies();
			foreach ( $taxes as $tax => $label ) {
				$terms = get_terms(
					array(
						'taxonomy'   => $tax,
						'number'     => 15,
						'orderby'    => 'count',
						'order'      => 'DESC',
						'hide_empty' => true,
					)
				);
				if ( is_wp_error( $terms ) ) {
					continue;
				}
				foreach ( $terms as $t ) {
					$out[ $label ][ 'term:' . $t->term_id ] = $t->name;
				}
			}
			$other = array();
			foreach ( get_post_types(
				array(
					'public'      => true,
					'has_archive' => true,
				),
				'objects'
			) as $pt ) {
				/* translators: %s: post type name. */
				$other[ 'pt:' . $pt->name ] = sprintf( __( '%s archive', 'laghavi-addons-pro-for-elementor' ), $pt->labels->name );
			}
			if ( 'archive' === $type ) {
				$users = get_users(
					array(
						'has_published_posts' => array( 'post' ),
						'number'              => 10,
						'fields'              => array( 'ID', 'display_name' ),
					)
				);
				foreach ( $users as $u ) {
					/* translators: %s: author name. */
					$other[ 'author:' . $u->ID ] = sprintf( __( 'Author: %s', 'laghavi-addons-pro-for-elementor' ), $u->display_name );
				}
			}
			if ( $other ) {
				$out[ __( 'Other archives', 'laghavi-addons-pro-for-elementor' ) ] = $other;
			}
		}
		return $out;
	}

	/**
	 * Settings box content.
	 *
	 * @param WP_Post $post Template.
	 */
	public static function box( $post ) {
		$m     = LGAEP_TB_Conditions::meta( $post->ID );
		$types = LGAEP_TB_Conditions::types();
		$new   = 'auto-draft' === $post->post_status;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: type picked on the list screen's "Add new" links.
		$want = isset( $_GET['lgaep_type'] ) ? sanitize_key( wp_unslash( $_GET['lgaep_type'] ) ) : '';
		if ( $new && isset( $types[ $want ] ) ) {
			$m['type'] = $want;
		}
		if ( $new || ! $m['conditions'] ) {
			$m['conditions'] = $new ? LGAEP_TB_Conditions::defaults( $m['type'] ) : $m['conditions'];
		}
		wp_nonce_field( 'lgaep_tb_save', 'lgaep_tb_nonce' );
		?>
		<div class="lgaep-tb-box">
			<p class="lgaep-tb-field">
				<label for="lgaep-tb-type"><strong><?php esc_html_e( 'Template type', 'laghavi-addons-pro-for-elementor' ); ?></strong></label><br />
				<select id="lgaep-tb-type" name="lgaep_tb[type]">
					<?php foreach ( $types as $k => $label ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m['type'], $k ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<fieldset class="lgaep-tb-field">
				<legend><strong><?php esc_html_e( 'Layout', 'laghavi-addons-pro-for-elementor' ); ?></strong></legend>
				<?php
				$layouts = array(
					'theme'  => __( 'Theme header and footer, template in the content area', 'laghavi-addons-pro-for-elementor' ),
					'full'   => __( 'Theme header and footer, template full width', 'laghavi-addons-pro-for-elementor' ),
					'canvas' => __( 'Full-width canvas: no theme header or footer', 'laghavi-addons-pro-for-elementor' ),
				);
				foreach ( $layouts as $k => $label ) :
					?>
					<label class="lgaep-tb-radio"><input type="radio" name="lgaep_tb[layout]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $m['layout'], $k ); ?> /> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>

			<div class="lgaep-tb-field">
				<p><strong id="lgaep-tb-cond-label"><?php esc_html_e( 'Use this template on', 'laghavi-addons-pro-for-elementor' ); ?></strong><br />
				<span class="description"><?php esc_html_e( 'Add “Include” rules for where it shows and “Exclude” rules for where it must not. An exclude rule always wins.', 'laghavi-addons-pro-for-elementor' ); ?></span></p>
				<div class="lgaep-tb-conds" role="group" aria-labelledby="lgaep-tb-cond-label" data-next="<?php echo esc_attr( count( $m['conditions'] ) ); ?>">
					<?php
					foreach ( $m['conditions'] as $i => $c ) {
						self::condition_row( $i, $c );
					}
					?>
				</div>
				<template id="lgaep-tb-cond-template"><?php self::condition_row( '__i__', LGAEP_TB_Conditions::defaults( 'single' )[0] ); ?></template>
				<p><button type="button" class="button lgaep-tb-add"><?php esc_html_e( 'Add rule', 'laghavi-addons-pro-for-elementor' ); ?></button></p>
			</div>

			<p class="lgaep-tb-field">
				<label for="lgaep-tb-priority"><strong><?php esc_html_e( 'Priority', 'laghavi-addons-pro-for-elementor' ); ?></strong></label><br />
				<input type="number" id="lgaep-tb-priority" name="lgaep_tb[priority]" value="<?php echo esc_attr( $m['priority'] ); ?>" min="0" max="999" step="1" class="small-text" />
				<span class="description"><?php esc_html_e( 'When several templates fit a page, the higher number wins. With equal numbers, the more specific rule wins (a chosen post beats “all posts”), then the newer template.', 'laghavi-addons-pro-for-elementor' ); ?></span>
			</p>

			<p class="lgaep-tb-field">
				<label for="lgaep-tb-preview"><strong><?php esc_html_e( 'Preview with', 'laghavi-addons-pro-for-elementor' ); ?></strong></label><br />
				<select id="lgaep-tb-preview" name="lgaep_tb[preview]">
					<option value=""><?php esc_html_e( 'Newest that fits the conditions', 'laghavi-addons-pro-for-elementor' ); ?></option>
					<?php
					foreach ( self::preview_choices( $m['type'] ) as $group => $options ) {
						echo '<optgroup label="' . esc_attr( $group ) . '">';
						foreach ( $options as $v => $label ) {
							echo '<option value="' . esc_attr( $v ) . '" ' . selected( $m['preview'], $v, false ) . '>' . esc_html( $label ) . '</option>';
						}
						echo '</optgroup>';
					}
					?>
				</select>
				<span class="description"><?php esc_html_e( 'The post or archive the editor shows, so theme widgets display real content while you design. Save after changing the type to see matching choices.', 'laghavi-addons-pro-for-elementor' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * One condition row.
	 *
	 * @param int|string $i Index (or the template placeholder).
	 * @param array      $c Condition.
	 */
	private static function condition_row( $i, $c ) {
		$name = 'lgaep_tb[conditions][' . $i . ']';
		list( $object, $object_sub ) = LGAEP_TB_Conditions::id_object( $c );
		?>
		<div class="lgaep-tb-cond">
			<select name="<?php echo esc_attr( $name ); ?>[mode]" class="lgaep-tb-cond__mode" aria-label="<?php esc_attr_e( 'Include or exclude', 'laghavi-addons-pro-for-elementor' ); ?>">
				<option value="include" <?php selected( $c['mode'], 'include' ); ?>><?php esc_html_e( 'Include', 'laghavi-addons-pro-for-elementor' ); ?></option>
				<option value="exclude" <?php selected( $c['mode'], 'exclude' ); ?>><?php esc_html_e( 'Exclude', 'laghavi-addons-pro-for-elementor' ); ?></option>
			</select>
			<select name="<?php echo esc_attr( $name ); ?>[kind]" class="lgaep-tb-cond__kind" aria-label="<?php esc_attr_e( 'Where', 'laghavi-addons-pro-for-elementor' ); ?>">
				<?php foreach ( LGAEP_TB_Conditions::kinds() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['kind'], $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="<?php echo esc_attr( $name ); ?>[sub]" class="lgaep-tb-cond__sub" data-for="singular" <?php echo 'singular' === $c['kind'] ? '' : 'hidden disabled'; ?> aria-label="<?php esc_attr_e( 'Post type', 'laghavi-addons-pro-for-elementor' ); ?>">
				<option value="any" <?php selected( 'singular' === $c['kind'] ? $c['sub'] : '', 'any' ); ?>><?php esc_html_e( 'All post types', 'laghavi-addons-pro-for-elementor' ); ?></option>
				<?php foreach ( LGAEP_TB_Conditions::post_types() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'singular' === $c['kind'] ? $c['sub'] : '', $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="<?php echo esc_attr( $name ); ?>[sub]" class="lgaep-tb-cond__sub" data-for="in_term" <?php echo 'in_term' === $c['kind'] ? '' : 'hidden disabled'; ?> aria-label="<?php esc_attr_e( 'Taxonomy', 'laghavi-addons-pro-for-elementor' ); ?>">
				<?php foreach ( LGAEP_TB_Conditions::taxonomies() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'in_term' === $c['kind'] ? $c['sub'] : '', $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="<?php echo esc_attr( $name ); ?>[sub]" class="lgaep-tb-cond__sub" data-for="archive" <?php echo 'archive' === $c['kind'] ? '' : 'hidden disabled'; ?> aria-label="<?php esc_attr_e( 'Archive', 'laghavi-addons-pro-for-elementor' ); ?>">
				<?php foreach ( LGAEP_TB_Conditions::archive_subs() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'archive' === $c['kind'] ? $c['sub'] : '', $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<div class="lgaep-tb-pick" data-object="<?php echo esc_attr( $object ); ?>" data-sub="<?php echo esc_attr( $object_sub ); ?>" <?php echo '' === $object ? 'hidden' : ''; ?>>
				<ul class="lgaep-tb-pick__chips" aria-live="polite">
					<?php foreach ( $c['ids'] as $id ) : ?>
						<li class="lgaep-tb-pick__chip"><span><?php echo esc_html( LGAEP_TB_Conditions::label( $c, $id ) ); ?></span><input type="hidden" name="<?php echo esc_attr( $name ); ?>[ids][]" value="<?php echo esc_attr( $id ); ?>" /><button type="button" class="lgaep-tb-pick__x" aria-label="<?php esc_attr_e( 'Remove', 'laghavi-addons-pro-for-elementor' ); ?>">×</button></li>
					<?php endforeach; ?>
				</ul>
				<input type="search" class="lgaep-tb-pick__search" autocomplete="off" placeholder="<?php esc_attr_e( 'All – or type to pick specific ones', 'laghavi-addons-pro-for-elementor' ); ?>" aria-label="<?php esc_attr_e( 'Pick specific items (leave empty for all)', 'laghavi-addons-pro-for-elementor' ); ?>" />
				<ul class="lgaep-tb-pick__results" role="listbox" hidden></ul>
			</div>
			<button type="button" class="button-link lgaep-tb-cond__remove" aria-label="<?php esc_attr_e( 'Remove this rule', 'laghavi-addons-pro-for-elementor' ); ?>"><span aria-hidden="true">×</span></button>
		</div>
		<?php
	}

	/**
	 * Save the settings box.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['lgaep_tb_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lgaep_tb_nonce'] ) ), 'lgaep_tb_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$in = isset( $_POST['lgaep_tb'] ) && is_array( $_POST['lgaep_tb'] ) ? wp_unslash( $_POST['lgaep_tb'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitised below.
		self::store( $post_id, $in );
	}

	/**
	 * Store settings (also used by tests and imports).
	 *
	 * @param int   $post_id Template ID.
	 * @param array $in      Raw values: type, layout, priority, conditions, preview.
	 */
	public static function store( $post_id, $in ) {
		$type    = isset( $in['type'] ) ? (string) $in['type'] : 'single';
		$type    = array_key_exists( $type, LGAEP_TB_Conditions::kinds_for_types() ) ? $type : 'single';
		$layout  = isset( $in['layout'] ) && in_array( $in['layout'], array( 'theme', 'full', 'canvas' ), true ) ? $in['layout'] : 'theme';
		$prio    = isset( $in['priority'] ) ? max( 0, min( 999, (int) $in['priority'] ) ) : 10;
		$preview = isset( $in['preview'] ) ? preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( sanitize_text_field( (string) $in['preview'] ) ) ) : '';
		$conds   = isset( $in['conditions'] ) && is_array( $in['conditions'] ) ? LGAEP_TB_Conditions::clean( $in['conditions'] ) : array();
		// Keep only the rules that fit the type.
		$allowed = LGAEP_TB_Conditions::kinds_for_types();
		$conds   = array_values(
			array_filter(
				$conds,
				function ( $c ) use ( $allowed, $type ) {
					return in_array( $c['kind'], $allowed[ $type ], true );
				}
			)
		);
		update_post_meta( $post_id, '_lgaep_tb_type', $type );
		update_post_meta( $post_id, '_lgaep_tb_layout', $layout );
		update_post_meta( $post_id, '_lgaep_tb_priority', $prio );
		update_post_meta( $post_id, '_lgaep_tb_conditions', $conds );
		update_post_meta( $post_id, '_lgaep_tb_preview', $preview );
		// The editor panel has the same "Preview with" choice: keep both in step.
		$page = get_post_meta( $post_id, '_elementor_page_settings', true );
		if ( is_array( $page ) && array_key_exists( 'lgaep_preview', $page ) ) {
			$page['lgaep_preview'] = $preview;
			update_post_meta( $post_id, '_elementor_page_settings', $page );
		}
		if ( ! get_post_meta( $post_id, '_elementor_template_type', true ) ) {
			update_post_meta( $post_id, '_elementor_template_type', LGAEP_Theme_Builder::DOC_TYPE );
		}
	}

	/**
	 * After saving in the editor, copy "Preview with" from the panel to the settings box.
	 *
	 * @param \Elementor\Core\Base\Document $document Document.
	 */
	public static function after_editor_save( $document ) {
		if ( ! $document || LGAEP_Theme_Builder::POST_TYPE !== get_post_type( $document->get_main_id() ) ) {
			return;
		}
		$v = $document->get_settings( 'lgaep_preview' );
		if ( null !== $v ) {
			update_post_meta( $document->get_main_id(), '_lgaep_tb_preview', preg_replace( '/[^a-z0-9_:\-]/', '', strtolower( (string) $v ) ) );
		}
	}

	/**
	 * List columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function columns( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'title' === $k ) {
				$out['lgaep_type']     = __( 'Type', 'laghavi-addons-pro-for-elementor' );
				$out['lgaep_where']    = __( 'Used on', 'laghavi-addons-pro-for-elementor' );
				$out['lgaep_priority'] = __( 'Priority', 'laghavi-addons-pro-for-elementor' );
			}
		}
		return $out;
	}

	/**
	 * Column content.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column( $col, $post_id ) {
		$m = LGAEP_TB_Conditions::meta( $post_id );
		if ( 'lgaep_type' === $col ) {
			$types = LGAEP_TB_Conditions::types();
			echo esc_html( isset( $types[ $m['type'] ] ) ? $types[ $m['type'] ] : $m['type'] );
		} elseif ( 'lgaep_where' === $col ) {
			$parts = array();
			foreach ( $m['conditions'] as $c ) {
				$parts[] = LGAEP_TB_Conditions::describe( $c );
			}
			echo esc_html( $parts ? implode( '; ', $parts ) : __( 'Nowhere yet', 'laghavi-addons-pro-for-elementor' ) );
		} elseif ( 'lgaep_priority' === $col ) {
			echo esc_html( (string) $m['priority'] );
		}
	}

	/**
	 * "Not in use" next to drafts, so it is clear the theme's own layout shows.
	 *
	 * @param array   $states States.
	 * @param WP_Post $post   Post.
	 * @return array
	 */
	public static function states( $states, $post ) {
		if ( LGAEP_Theme_Builder::POST_TYPE === $post->post_type && 'publish' !== $post->post_status ) {
			$states['lgaep_off'] = __( 'Not in use until published', 'laghavi-addons-pro-for-elementor' );
		}
		return $states;
	}
}
