<?php
/**
 * Layouts screen (Matam Blog › Layouts): the archive layout and where it is used, the default
 * single layout, and the free design controls with a live preview of the real site.
 * Also the per-post "Layout" choice (classic meta box and block editor panel) and the per-category /
 * per-tag layout field.
 *
 * Add-ons add controls with the "matam_layout_controls" action: ( $scope, $design, $free_keys ).
 * Name fields design[<schema key>]; anything in the design schema is saved.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layout admin.
 */
class Matam_Layout_Admin {

	const SLUG = 'matam-layouts';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'matam_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_matam_layouts', array( __CLASS__, 'save' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_post' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'term_hooks' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'hide_bar_in_frame' ) );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Matam_Admin::add_page( self::SLUG, __( 'Layouts', 'matam-blog-manager' ), __( 'Layouts', 'matam-blog-manager' ), 'edit_theme_options', array( __CLASS__, 'page' ), 30 );
	}

	/**
	 * Hide the admin bar inside the live preview frame.
	 *
	 * @param bool $show Show.
	 * @return bool
	 */
	public static function hide_bar_in_frame( $show ) {
		return isset( $_GET['matam_frame'] ) && '' !== Matam_Render::preview_key() ? false : $show; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The preview key checks the nonce.
	}

	/**
	 * Design keys the free screen shows for a scope.
	 *
	 * @param string $scope archive or single.
	 * @return string[]
	 */
	public static function free_keys( $scope ) {
		if ( 'single' === $scope ) {
			return array( 'single_image', 'content_width', 'image_ratio', 'image_radius', 'breadcrumbs', 'toc', 'progress_bar', 'share_position', 'share_networks', 'author_bio', 'related_position', 'prev_next', 'sidebar', 'sticky_sidebar', 'two_columns', 'meta_items', 'date_type', 'category_style', 'title_size', 'text_size', 'title_color', 'text_color', 'meta_color', 'accent_color', 'heading_style' );
		}
		return array( 'columns', 'columns_tablet', 'columns_mobile', 'gap', 'per_page', 'image_ratio', 'image_position', 'image_radius', 'card_shadow', 'border_width', 'border_color', 'radius', 'card_padding', 'card_bg', 'title_color', 'text_color', 'meta_color', 'accent_color', 'title_size', 'title_align', 'excerpt_length', 'elements', 'meta_items', 'date_type', 'category_style', 'read_more_text', 'button_style', 'hover', 'pagination' );
	}

	/**
	 * Keys whose change only needs new CSS custom properties or wrapper classes (no reload of the preview).
	 *
	 * @return string[]
	 */
	public static function css_keys() {
		return array( 'container_width', 'content_width', 'sidebar_width', 'section_margin', 'columns', 'columns_tablet', 'columns_mobile', 'gap', 'card_bg', 'card_padding', 'card_shadow', 'border_width', 'border_color', 'radius', 'image_radius', 'image_ratio', 'font_family', 'heading_font', 'title_size', 'title_weight', 'title_align', 'text_size', 'meta_size', 'title_color', 'text_color', 'meta_color', 'accent_color', 'hover', 'button_style', 'heading_style' );
	}

	/**
	 * Admin assets.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( ! Matam_Admin::is_screen( array( self::SLUG, 'matam-change-layouts' ) ) ) {
			return;
		}
		wp_enqueue_style( 'matam-layouts', MATAM_URL . 'assets/css/layouts.css', array( 'matam-admin' ), matam_asset_version( 'assets/css/layouts.css' ) );
		wp_enqueue_script( 'matam-layouts', MATAM_URL . 'assets/js/layouts.js', array( 'matam-admin' ), matam_asset_version( 'assets/js/layouts.js' ), true );
		wp_localize_script(
			'matam-layouts',
			'matamLayouts',
			array(
				'previewNonce' => wp_create_nonce( 'matam_preview' ),
				'singleLayout' => (string) Matam_Settings::get( 'single_layout', 'theme' ),
				'cssKeys'      => self::css_keys(),
				'i18n'         => array(
					'saved'     => __( 'Saved.', 'matam-blog-manager' ),
					'error'     => __( 'Something went wrong. Please try again.', 'matam-blog-manager' ),
					'loading'   => __( 'Loading preview…', 'matam-blog-manager' ),
					/* translators: %s: number of posts */
					'willChange' => __( '%s posts will change.', 'matam-blog-manager' ),
					'none'      => __( 'No posts match.', 'matam-blog-manager' ),
					'pick'      => __( 'Choose at least one post.', 'matam-blog-manager' ),
					'pickCat'   => __( 'Choose a category.', 'matam-blog-manager' ),
					'pickTo'    => __( 'Choose the new layout.', 'matam-blog-manager' ),
					/* translators: 1: done, 2: total */
					'progress'  => __( '%1$s of %2$s posts', 'matam-blog-manager' ),
					'applied'   => __( 'Done. The new layout is live.', 'matam-blog-manager' ),
					'rolled'    => __( 'Rolled back. Every post has its previous layout again.', 'matam-blog-manager' ),
					'scheduled' => __( 'Scheduled. It will run at the chosen time.', 'matam-blog-manager' ),
					'confirmRb' => __( 'Put every post of this change back to the layout it had before?', 'matam-blog-manager' ),
					'confirmDel' => __( 'Cancel this planned change?', 'matam-blog-manager' ),
					'when'      => __( 'Choose a date and time in the future.', 'matam-blog-manager' ),
					'noResults' => __( 'Nothing found.', 'matam-blog-manager' ),
					'remove'    => __( 'Remove', 'matam-blog-manager' ),
					'runNow'    => __( 'Run now', 'matam-blog-manager' ),
					'rollback'  => __( 'Roll back', 'matam-blog-manager' ),
					'cancel'    => __( 'Cancel', 'matam-blog-manager' ),
					'empty'     => __( 'No layout changes yet.', 'matam-blog-manager' ),
					'view'      => __( 'View', 'matam-blog-manager' ),
					/* translators: 1: changed posts, 2: rolled back posts */
					'counts'    => __( '%1$s changed, %2$s rolled back', 'matam-blog-manager' ),
				),
				'statuses'     => class_exists( 'Matam_Migrate_Layouts' ) ? Matam_Migrate_Layouts::status_labels() : array(),
			)
		);
	}

	/**
	 * Small SVG pictures of the free layouts (add-ons pass their own "icon").
	 *
	 * @param string $key   Layout key.
	 * @param array  $def   Layout definition.
	 * @return string
	 */
	public static function icon( $key, $def = array() ) {
		if ( ! empty( $def['icon'] ) ) {
			return (string) $def['icon'];
		}
		$c = 'fill="#c7d2fe"';
		$d = 'fill="#e0e7ff"';
		$l = 'fill="#a5b4fc"';
		switch ( $key ) {
			case 'grid':
				$s = '';
				for ( $i = 0; $i < 3; $i++ ) {
					$x  = 6 + $i * 38;
					$s .= '<rect x="' . $x . '" y="8" width="32" height="20" rx="3" ' . $c . '/><rect x="' . $x . '" y="32" width="26" height="4" rx="2" ' . $l . '/><rect x="' . $x . '" y="40" width="20" height="3" rx="1.5" ' . $d . '/>';
					$s .= '<rect x="' . $x . '" y="50" width="32" height="10" rx="3" ' . $c . '/>';
				}
				break;
			case 'list':
				$s = '';
				for ( $i = 0; $i < 3; $i++ ) {
					$y  = 6 + $i * 20;
					$s .= '<rect x="8" y="' . $y . '" width="30" height="15" rx="3" ' . $c . '/><rect x="44" y="' . ( $y + 2 ) . '" width="60" height="4" rx="2" ' . $l . '/><rect x="44" y="' . ( $y + 9 ) . '" width="74" height="3" rx="1.5" ' . $d . '/>';
				}
				break;
			case 'masonry':
				$s = '<rect x="6" y="6" width="34" height="30" rx="3" ' . $c . '/><rect x="6" y="40" width="34" height="20" rx="3" ' . $d . '/><rect x="44" y="6" width="34" height="18" rx="3" ' . $d . '/><rect x="44" y="28" width="34" height="32" rx="3" ' . $c . '/><rect x="82" y="6" width="34" height="38" rx="3" ' . $c . '/><rect x="82" y="48" width="34" height="12" rx="3" ' . $d . '/>';
				break;
			case 'centered':
				$s = '<rect x="30" y="6" width="62" height="22" rx="3" ' . $c . '/><rect x="40" y="33" width="42" height="4" rx="2" ' . $l . '/><rect x="36" y="42" width="50" height="3" rx="1.5" ' . $d . '/><rect x="36" y="49" width="50" height="3" rx="1.5" ' . $d . '/><rect x="36" y="56" width="40" height="3" rx="1.5" ' . $d . '/>';
				break;
			case 'wide-image':
				$s = '<rect x="2" y="4" width="118" height="28" rx="3" ' . $c . '/><rect x="24" y="37" width="58" height="4" rx="2" ' . $l . '/><rect x="24" y="46" width="74" height="3" rx="1.5" ' . $d . '/><rect x="24" y="53" width="74" height="3" rx="1.5" ' . $d . '/>';
				break;
			case 'theme':
				$s = '<rect x="6" y="6" width="110" height="10" rx="3" fill="#e4e7ec"/><rect x="6" y="22" width="70" height="38" rx="3" fill="#eef0f4"/><rect x="82" y="22" width="34" height="38" rx="3" fill="#eef0f4"/><text x="41" y="46" font-size="10" text-anchor="middle" fill="#98a2b3" font-family="sans-serif">Theme</text>';
				break;
			default:
				$s = '<rect x="6" y="6" width="110" height="54" rx="4" ' . $d . '/><rect x="16" y="16" width="50" height="6" rx="3" ' . $l . '/><rect x="16" y="28" width="90" height="4" rx="2" ' . $c . '/>';
		}
		return '<svg viewBox="0 0 122 66" width="122" height="66" aria-hidden="true" focusable="false">' . $s . '</svg>';
	}

	/**
	 * Labels of the archive contexts.
	 *
	 * @return array
	 */
	public static function contexts() {
		return array(
			'home'      => __( 'Blog page', 'matam-blog-manager' ),
			'category'  => __( 'Categories', 'matam-blog-manager' ),
			'tag'       => __( 'Tags', 'matam-blog-manager' ),
			'author'    => __( 'Author pages', 'matam-blog-manager' ),
			'date'      => __( 'Date archives', 'matam-blog-manager' ),
			'search'    => __( 'Search results', 'matam-blog-manager' ),
			'post_type' => __( 'Post type archives', 'matam-blog-manager' ),
		);
	}

	/**
	 * Pages the preview can show.
	 *
	 * @param string $scope archive or single.
	 * @return array url => label
	 */
	private static function preview_pages( $scope ) {
		$out = array();
		if ( 'single' === $scope ) {
			$posts = get_posts(
				array(
					'post_type'      => Matam_Settings::post_types(),
					'posts_per_page' => 30,
					'post_status'    => 'publish',
				)
			);
			foreach ( $posts as $p ) {
				$out[ get_permalink( $p ) ] = wp_strip_all_tags( get_the_title( $p ) );
			}
			return $out;
		}
		$blog = (int) get_option( 'page_for_posts' );
		if ( 'page' !== get_option( 'show_on_front' ) ) {
			$out[ home_url( '/' ) ] = __( 'Blog page', 'matam-blog-manager' );
		} elseif ( $blog ) {
			$out[ (string) get_permalink( $blog ) ] = __( 'Blog page', 'matam-blog-manager' );
		}
		foreach ( get_categories(
			array(
				'orderby' => 'count',
				'order'   => 'DESC',
				'number'  => 25,
			)
		) as $c ) {
			/* translators: %s: category name */
			$out[ get_category_link( $c ) ] = sprintf( __( 'Category: %s', 'matam-blog-manager' ), $c->name );
		}
		$out[ add_query_arg( 's', 'a', home_url( '/' ) ) ] = __( 'Search results', 'matam-blog-manager' );
		return $out;
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$scope   = isset( $_GET['tab'] ) && 'single' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ? 'single' : 'archive'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab choice.
		$design  = Matam_Design::saved( $scope );
		$layouts = 'single' === $scope ? Matam_Layouts::single() : Matam_Layouts::archive();
		$current = (string) Matam_Settings::get( 'single' === $scope ? 'single_layout' : 'archive_layout', 'theme' );
		$current = isset( $layouts[ $current ] ) ? $current : 'theme';
		$base    = admin_url( 'admin.php?page=' . self::SLUG );
		$pages   = self::preview_pages( $scope );
		$change  = '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=matam-change-layouts' ) ) . '">' . esc_html__( 'Change layouts of many posts', 'matam-blog-manager' ) . '</a>';
		?>
		<div class="wrap matam-wrap matam-lay-wrap">
			<?php Matam_Admin::header( __( 'Layouts', 'matam-blog-manager' ), __( 'Choose how your lists of articles and your articles look. The preview shows your real site; nothing changes until you save.', 'matam-blog-manager' ), $change ); ?>
			<nav class="matam-tabs" aria-label="<?php esc_attr_e( 'Layout type', 'matam-blog-manager' ); ?>">
				<a href="<?php echo esc_url( $base ); ?>" class="<?php echo 'archive' === $scope ? 'is-active' : ''; ?>"><?php esc_html_e( 'Article lists', 'matam-blog-manager' ); ?></a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'single', $base ) ); ?>" class="<?php echo 'single' === $scope ? 'is-active' : ''; ?>"><?php esc_html_e( 'Single articles', 'matam-blog-manager' ); ?></a>
			</nav>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="matam-lay-form" class="matam-lay" data-scope="<?php echo esc_attr( $scope ); ?>">
				<?php wp_nonce_field( 'matam_layouts' ); ?>
				<input type="hidden" name="action" value="matam_layouts" />
				<input type="hidden" name="scope" value="<?php echo esc_attr( $scope ); ?>" />
				<div class="matam-lay__controls">
					<div class="matam-card">
						<h2><?php echo 'single' === $scope ? esc_html__( 'Default layout of articles', 'matam-blog-manager' ) : esc_html__( 'Layout of article lists', 'matam-blog-manager' ); ?></h2>
						<div class="matam-pick matam-lay__pick">
							<?php foreach ( $layouts as $key => $def ) : ?>
								<label>
									<input type="radio" name="layout" value="<?php echo esc_attr( $key ); ?>" <?php checked( $current, $key ); ?> />
									<span class="matam-lay__icon"><?php echo self::icon( $key, $def ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG or an add-on's icon. ?></span>
									<span class="matam-pick__name"><?php echo esc_html( $def['label'] ); ?>
										<?php if ( isset( $def['group'] ) && 'free' !== $def['group'] ) : ?>
											<span class="matam-badge matam-badge--pro"><?php echo esc_html( 'Pro' ); ?></span>
										<?php endif; ?>
									</span>
									<span class="matam-pick__desc"><?php echo esc_html( isset( $def['desc'] ) ? $def['desc'] : '' ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<?php if ( 'single' === $scope ) : ?>
							<p class="matam-help"><?php esc_html_e( 'Each post can use its own layout too: see "Layout" in the post editor, or change many posts at once.', 'matam-blog-manager' ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( 'archive' === $scope ) : ?>
						<div class="matam-card">
							<h2><?php esc_html_e( 'Use it on', 'matam-blog-manager' ); ?></h2>
							<div class="matam-checks">
								<?php foreach ( self::contexts() as $ctx => $label ) : ?>
									<label><input type="checkbox" name="contexts[]" value="<?php echo esc_attr( $ctx ); ?>" <?php checked( in_array( $ctx, (array) Matam_Settings::get( 'archive_contexts' ), true ) ); ?> /> <?php echo esc_html( $label ); ?></label>
								<?php endforeach; ?>
							</div>
							<p class="matam-help"><?php esc_html_e( 'Other pages keep your theme\'s look. A category or tag can have its own layout: edit it under Posts › Categories.', 'matam-blog-manager' ); ?></p>
						</div>
						<?php self::archive_controls( $design ); ?>
					<?php else : ?>
						<?php self::single_controls( $design ); ?>
					<?php endif; ?>
					<?php
					/**
					 * More layout controls (Matam Blogger Pro). Name fields design[<key>].
					 *
					 * @param string $scope     archive or single.
					 * @param array  $design    Saved design.
					 * @param array  $free_keys Keys the free screen already shows.
					 */
					do_action( 'matam_layout_controls', $scope, $design, self::free_keys( $scope ) );
					?>
					<div class="matam-lay__save">
						<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save layout', 'matam-blog-manager' ); ?></button>
						<button type="button" class="button button-link" data-matam-reset><?php esc_html_e( 'Reset design to defaults', 'matam-blog-manager' ); ?></button>
					</div>
				</div>
				<div class="matam-lay__preview">
					<div class="matam-lay__bar">
						<label class="matam-sr" for="matam-lay-page"><?php esc_html_e( 'Page to preview', 'matam-blog-manager' ); ?></label>
						<select id="matam-lay-page">
							<?php foreach ( $pages as $url => $label ) : ?>
								<option value="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<div class="matam-lay__devices" role="group" aria-label="<?php esc_attr_e( 'Screen size', 'matam-blog-manager' ); ?>">
							<button type="button" class="is-active" data-device="1280" title="<?php esc_attr_e( 'Desktop', 'matam-blog-manager' ); ?>"><span class="dashicons dashicons-desktop"></span><span class="matam-sr"><?php esc_html_e( 'Desktop', 'matam-blog-manager' ); ?></span></button>
							<button type="button" data-device="820" title="<?php esc_attr_e( 'Tablet', 'matam-blog-manager' ); ?>"><span class="dashicons dashicons-tablet"></span><span class="matam-sr"><?php esc_html_e( 'Tablet', 'matam-blog-manager' ); ?></span></button>
							<button type="button" data-device="390" title="<?php esc_attr_e( 'Mobile', 'matam-blog-manager' ); ?>"><span class="dashicons dashicons-smartphone"></span><span class="matam-sr"><?php esc_html_e( 'Mobile', 'matam-blog-manager' ); ?></span></button>
						</div>
						<a class="button" id="matam-lay-open" href="#" target="_blank" rel="noopener"><?php esc_html_e( 'Open in new tab', 'matam-blog-manager' ); ?></a>
					</div>
					<div class="matam-lay__stage">
						<div class="matam-lay__frame"><iframe id="matam-lay-frame" title="<?php esc_attr_e( 'Live preview', 'matam-blog-manager' ); ?>" src="about:blank"></iframe></div>
						<div class="matam-lay__loading"><span class="matam-spinner"></span> <?php esc_html_e( 'Loading preview…', 'matam-blog-manager' ); ?></div>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Controls.
	 * ------------------------------------------------------------------- */

	/**
	 * A group of controls.
	 *
	 * @param string $title Title.
	 * @param bool   $open  Open at start.
	 */
	private static function group_start( $title, $open = false ) {
		echo '<details class="matam-card matam-lay__group"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html( $title ) . '</summary><div class="matam-lay__fields">';
	}

	/**
	 * End of a group.
	 */
	private static function group_end() {
		echo '</div></details>';
	}

	/**
	 * Number field (range + number).
	 *
	 * @param array  $d     Design.
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param int    $min   Min.
	 * @param int    $max   Max.
	 * @param string $unit  Unit text.
	 */
	public static function number( $d, $key, $label, $min, $max, $unit = 'px' ) {
		$id = 'matam-d-' . $key;
		printf(
			'<div class="matam-lay__f"><label for="%1$s">%2$s</label><div class="matam-lay__range"><input type="range" min="%3$d" max="%4$d" value="%5$d" data-for="%1$s" aria-hidden="true" tabindex="-1" /><input type="number" id="%1$s" name="design[%6$s]" min="%3$d" max="%4$d" value="%5$d" /><span class="matam-lay__unit">%7$s</span></div></div>',
			esc_attr( $id ),
			esc_html( $label ),
			(int) $min,
			(int) $max,
			(int) $d[ $key ],
			esc_attr( $key ),
			esc_html( $unit )
		);
	}

	/**
	 * Select field.
	 *
	 * @param array  $d       Design.
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param array  $choices value => label.
	 */
	public static function select( $d, $key, $label, $choices ) {
		$id = 'matam-d-' . $key;
		echo '<div class="matam-lay__f"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="design[' . esc_attr( $key ) . ']">';
		foreach ( $choices as $v => $l ) {
			echo '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $d[ $key ], (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></div>';
	}

	/**
	 * Colour field.
	 *
	 * @param array  $d     Design.
	 * @param string $key   Key.
	 * @param string $label Label.
	 */
	public static function color( $d, $key, $label ) {
		$id  = 'matam-d-' . $key;
		$val = (string) $d[ $key ];
		printf(
			'<div class="matam-lay__f matam-lay__color"><label for="%1$s">%2$s</label><span><input type="color" value="%3$s" data-for="%1$s" aria-hidden="true" tabindex="-1" /><input type="text" id="%1$s" name="design[%4$s]" value="%5$s" pattern="#?[0-9a-fA-F]{3,6}" placeholder="%6$s" class="code" size="8" /></span></div>',
			esc_attr( $id ),
			esc_html( $label ),
			esc_attr( '' !== $val ? $val : '#ffffff' ),
			esc_attr( $key ),
			esc_attr( $val ),
			esc_attr__( 'none', 'matam-blog-manager' )
		);
	}

	/**
	 * On/off field.
	 *
	 * @param array  $d     Design.
	 * @param string $key   Key.
	 * @param string $label Label.
	 */
	public static function toggle( $d, $key, $label ) {
		printf(
			'<div class="matam-lay__f matam-lay__toggle"><input type="hidden" name="design[%1$s]" value="0" /><label><input type="checkbox" name="design[%1$s]" value="1" %2$s /> %3$s</label></div>',
			esc_attr( $key ),
			checked( ! empty( $d[ $key ] ), true, false ),
			esc_html( $label )
		);
	}

	/**
	 * Sortable checklist for a list key.
	 *
	 * @param array  $d       Design.
	 * @param string $key     Key (elements, meta_items, share_networks).
	 * @param string $label   Label.
	 * @param array  $choices value => label.
	 * @param bool   $sort    Can be reordered.
	 */
	public static function checklist( $d, $key, $label, $choices, $sort = true ) {
		$on    = array_values( array_intersect( (array) $d[ $key ], array_keys( $choices ) ) );
		$order = array_merge( $on, array_diff( array_keys( $choices ), $on ) );
		echo '<div class="matam-lay__f matam-lay__f--list"><span class="matam-lay__label">' . esc_html( $label ) . '</span>';
		echo '<input type="hidden" name="design[' . esc_attr( $key ) . '][]" value="" />';
		echo '<ul class="matam-lay__list' . ( $sort ? ' is-sortable' : '' ) . '" data-key="' . esc_attr( $key ) . '">';
		foreach ( $order as $v ) {
			echo '<li' . ( $sort ? ' draggable="true"' : '' ) . '>';
			if ( $sort ) {
				echo '<span class="matam-lay__grip dashicons dashicons-menu" aria-hidden="true"></span>';
			}
			echo '<label><input type="checkbox" name="design[' . esc_attr( $key ) . '][]" value="' . esc_attr( $v ) . '" ' . checked( in_array( $v, $on, true ), true, false ) . ' /> ' . esc_html( $choices[ $v ] ) . '</label>';
			if ( $sort ) {
				/* translators: %s: item name */
				echo '<span class="matam-lay__move"><button type="button" class="button-link" data-move="-1" aria-label="' . esc_attr( sprintf( __( 'Move %s up', 'matam-blog-manager' ), $choices[ $v ] ) ) . '">&uarr;</button><button type="button" class="button-link" data-move="1" aria-label="' . esc_attr( sprintf( __( 'Move %s down', 'matam-blog-manager' ), $choices[ $v ] ) ) . '">&darr;</button></span>'; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- Comment above applies.
			}
			echo '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Labels of the meta items.
	 *
	 * @return array
	 */
	private static function meta_choices() {
		$out = array();
		foreach ( Matam_Cards::meta_items() as $k => $item ) {
			$out[ $k ] = $item[0];
		}
		return $out;
	}

	/**
	 * Free controls for lists.
	 *
	 * @param array $d Design.
	 */
	private static function archive_controls( $d ) {
		$ratios = array(
			'16/9' => __( 'Wide (16:9)', 'matam-blog-manager' ),
			'3/2'  => __( 'Photo (3:2)', 'matam-blog-manager' ),
			'4/3'  => __( 'Classic (4:3)', 'matam-blog-manager' ),
			'1/1'  => __( 'Square (1:1)', 'matam-blog-manager' ),
			'4/5'  => __( 'Portrait (4:5)', 'matam-blog-manager' ),
			'21/9' => __( 'Cinema (21:9)', 'matam-blog-manager' ),
			'auto' => __( 'Natural (keep each image\'s shape)', 'matam-blog-manager' ),
		);
		self::group_start( __( 'Columns and spacing', 'matam-blog-manager' ), true );
		self::number( $d, 'columns', __( 'Columns on computers', 'matam-blog-manager' ), 1, 6, '' );
		self::number( $d, 'columns_tablet', __( 'Columns on tablets', 'matam-blog-manager' ), 1, 4, '' );
		self::number( $d, 'columns_mobile', __( 'Columns on phones', 'matam-blog-manager' ), 1, 2, '' );
		self::number( $d, 'gap', __( 'Space between cards', 'matam-blog-manager' ), 0, 80 );
		self::number( $d, 'per_page', __( 'Articles per page (0 = as in Settings › Reading)', 'matam-blog-manager' ), 0, 60, '' );
		self::select(
			$d,
			'pagination',
			__( 'More articles', 'matam-blog-manager' ),
			array(
				'numbers'   => __( 'Page numbers', 'matam-blog-manager' ),
				'prev_next' => __( 'Newer / older links', 'matam-blog-manager' ),
				'load_more' => __( '"Load more" button', 'matam-blog-manager' ),
				'infinite'  => __( 'Infinite scroll', 'matam-blog-manager' ),
				'none'      => __( 'None', 'matam-blog-manager' ),
			)
		);
		self::group_end();

		self::group_start( __( 'Image', 'matam-blog-manager' ) );
		self::select( $d, 'image_ratio', __( 'Shape', 'matam-blog-manager' ), $ratios );
		self::select(
			$d,
			'image_position',
			__( 'Position', 'matam-blog-manager' ),
			array(
				'top'        => __( 'Above the text', 'matam-blog-manager' ),
				'left'       => __( 'Left of the text', 'matam-blog-manager' ),
				'right'      => __( 'Right of the text', 'matam-blog-manager' ),
				'background' => __( 'Behind the text', 'matam-blog-manager' ),
				'none'       => __( 'No image', 'matam-blog-manager' ),
			)
		);
		self::number( $d, 'image_radius', __( 'Image corners', 'matam-blog-manager' ), 0, 40 );
		self::group_end();

		self::group_start( __( 'Card style', 'matam-blog-manager' ) );
		self::select(
			$d,
			'card_shadow',
			__( 'Shadow', 'matam-blog-manager' ),
			array(
				'none'   => __( 'None', 'matam-blog-manager' ),
				'soft'   => __( 'Soft', 'matam-blog-manager' ),
				'medium' => __( 'Medium', 'matam-blog-manager' ),
				'strong' => __( 'Strong', 'matam-blog-manager' ),
			)
		);
		self::number( $d, 'border_width', __( 'Border', 'matam-blog-manager' ), 0, 6 );
		self::color( $d, 'border_color', __( 'Border colour', 'matam-blog-manager' ) );
		self::number( $d, 'radius', __( 'Corners', 'matam-blog-manager' ), 0, 40 );
		self::number( $d, 'card_padding', __( 'Inner space', 'matam-blog-manager' ), 0, 60 );
		self::select(
			$d,
			'hover',
			__( 'When the mouse is over a card', 'matam-blog-manager' ),
			array(
				'none'   => __( 'Nothing', 'matam-blog-manager' ),
				'lift'   => __( 'Lift', 'matam-blog-manager' ),
				'zoom'   => __( 'Zoom the image', 'matam-blog-manager' ),
				'shadow' => __( 'Deeper shadow', 'matam-blog-manager' ),
				'tint'   => __( 'Tint the image', 'matam-blog-manager' ),
			)
		);
		self::group_end();

		self::group_start( __( 'Colours', 'matam-blog-manager' ) );
		self::color( $d, 'card_bg', __( 'Card background', 'matam-blog-manager' ) );
		self::color( $d, 'title_color', __( 'Titles', 'matam-blog-manager' ) );
		self::color( $d, 'text_color', __( 'Text', 'matam-blog-manager' ) );
		self::color( $d, 'meta_color', __( 'Author, date and more', 'matam-blog-manager' ) );
		self::color( $d, 'accent_color', __( 'Accent (links, buttons, labels)', 'matam-blog-manager' ) );
		self::group_end();

		self::group_start( __( 'Text', 'matam-blog-manager' ) );
		self::number( $d, 'title_size', __( 'Title size', 'matam-blog-manager' ), 12, 48 );
		self::select(
			$d,
			'title_align',
			__( 'Alignment', 'matam-blog-manager' ),
			array(
				'left'   => __( 'Left', 'matam-blog-manager' ),
				'center' => __( 'Center', 'matam-blog-manager' ),
				'right'  => __( 'Right', 'matam-blog-manager' ),
			)
		);
		self::number( $d, 'excerpt_length', __( 'Excerpt length (0 hides it)', 'matam-blog-manager' ), 0, 80, __( 'words', 'matam-blog-manager' ) );
		self::group_end();

		$elements = array();
		foreach ( Matam_Cards::elements() as $k => $el ) {
			$elements[ $k ] = $el[0];
		}
		self::group_start( __( 'What a card shows', 'matam-blog-manager' ) );
		self::checklist( $d, 'elements', __( 'Parts, in this order (drag or use the arrows)', 'matam-blog-manager' ), $elements );
		self::checklist( $d, 'meta_items', __( 'Author, date and more', 'matam-blog-manager' ), self::meta_choices() );
		self::select(
			$d,
			'date_type',
			__( 'Date shown', 'matam-blog-manager' ),
			array(
				'published' => __( 'Published', 'matam-blog-manager' ),
				'modified'  => __( 'Last updated', 'matam-blog-manager' ),
			)
		);
		self::select(
			$d,
			'category_style',
			__( 'Categories look', 'matam-blog-manager' ),
			array(
				'text'    => __( 'Small text', 'matam-blog-manager' ),
				'badge'   => __( 'Soft badge', 'matam-blog-manager' ),
				'colored' => __( 'Coloured label (one colour per category)', 'matam-blog-manager' ),
			)
		);
		echo '<div class="matam-lay__f"><label for="matam-d-read_more_text">' . esc_html__( 'Read more text', 'matam-blog-manager' ) . '</label><input type="text" id="matam-d-read_more_text" name="design[read_more_text]" value="' . esc_attr( $d['read_more_text'] ) . '" placeholder="' . esc_attr__( 'Read more', 'matam-blog-manager' ) . '" /></div>';
		self::select(
			$d,
			'button_style',
			__( 'Read more style', 'matam-blog-manager' ),
			array(
				'link'    => __( 'Link with arrow', 'matam-blog-manager' ),
				'solid'   => __( 'Button', 'matam-blog-manager' ),
				'outline' => __( 'Outlined button', 'matam-blog-manager' ),
				'pill'    => __( 'Rounded button', 'matam-blog-manager' ),
			)
		);
		self::group_end();
	}

	/**
	 * Free controls for articles.
	 *
	 * @param array $d Design.
	 */
	private static function single_controls( $d ) {
		self::group_start( __( 'Featured image and width', 'matam-blog-manager' ), true );
		self::select(
			$d,
			'single_image',
			__( 'Featured image', 'matam-blog-manager' ),
			array(
				'above'   => __( 'Above the title (Centered reading)', 'matam-blog-manager' ),
				'beside'  => __( 'Beside the title (Centered reading)', 'matam-blog-manager' ),
				'wide'    => __( 'Wide (Wide image)', 'matam-blog-manager' ),
				'full'    => __( 'Full screen width (Wide image)', 'matam-blog-manager' ),
				'overlay' => __( 'Title over the image (Wide image)', 'matam-blog-manager' ),
				'none'    => __( 'Hidden', 'matam-blog-manager' ),
			)
		);
		self::select(
			$d,
			'image_ratio',
			__( 'Image shape', 'matam-blog-manager' ),
			array(
				'16/9' => '16:9',
				'3/2'  => '3:2',
				'4/3'  => '4:3',
				'1/1'  => '1:1',
				'21/9' => '21:9',
				'auto' => __( 'Natural', 'matam-blog-manager' ),
			)
		);
		self::number( $d, 'image_radius', __( 'Image corners', 'matam-blog-manager' ), 0, 40 );
		self::number( $d, 'content_width', __( 'Reading column width', 'matam-blog-manager' ), 520, 1100 );
		self::toggle( $d, 'two_columns', __( 'Split long text into two columns on wide screens', 'matam-blog-manager' ) );
		self::group_end();

		self::group_start( __( 'Reading helpers', 'matam-blog-manager' ) );
		self::select(
			$d,
			'breadcrumbs',
			__( 'Breadcrumbs', 'matam-blog-manager' ),
			array(
				'none'        => __( 'Hidden', 'matam-blog-manager' ),
				'above_title' => __( 'Above the title', 'matam-blog-manager' ),
				'above_image' => __( 'Above the image', 'matam-blog-manager' ),
			)
		);
		self::select(
			$d,
			'toc',
			__( 'Table of contents', 'matam-blog-manager' ),
			array(
				'none'   => __( 'Hidden', 'matam-blog-manager' ),
				'top'    => __( 'At the start of the article', 'matam-blog-manager' ),
				'sticky' => __( 'Beside the article, follows while reading', 'matam-blog-manager' ),
			)
		);
		self::toggle( $d, 'progress_bar', __( 'Reading progress bar at the top', 'matam-blog-manager' ) );
		self::group_end();

		self::group_start( __( 'Around the article', 'matam-blog-manager' ) );
		self::select(
			$d,
			'share_position',
			__( 'Share buttons', 'matam-blog-manager' ),
			array(
				'none'     => __( 'Hidden', 'matam-blog-manager' ),
				'top'      => __( 'Before the article', 'matam-blog-manager' ),
				'bottom'   => __( 'After the article', 'matam-blog-manager' ),
				'both'     => __( 'Before and after', 'matam-blog-manager' ),
				'floating' => __( 'Floating at the side', 'matam-blog-manager' ),
			)
		);
		self::checklist(
			$d,
			'share_networks',
			__( 'Share on', 'matam-blog-manager' ),
			array(
				'facebook'  => 'Facebook',
				'x'         => 'X',
				'linkedin'  => 'LinkedIn',
				'whatsapp'  => 'WhatsApp',
				'pinterest' => 'Pinterest',
				'reddit'    => 'Reddit',
				'telegram'  => 'Telegram',
				'email'     => __( 'Email', 'matam-blog-manager' ),
				'copy'      => __( 'Copy link', 'matam-blog-manager' ),
			)
		);
		self::select(
			$d,
			'author_bio',
			__( 'About the author', 'matam-blog-manager' ),
			array(
				'none'   => __( 'Hidden', 'matam-blog-manager' ),
				'top'    => __( 'Before the article', 'matam-blog-manager' ),
				'bottom' => __( 'After the article', 'matam-blog-manager' ),
			)
		);
		self::select(
			$d,
			'related_position',
			__( 'Related articles', 'matam-blog-manager' ),
			array(
				'none'          => __( 'Hidden', 'matam-blog-manager' ),
				'after_content' => __( 'After the article', 'matam-blog-manager' ),
				'sidebar'       => __( 'In the sidebar', 'matam-blog-manager' ),
			)
		);
		self::toggle( $d, 'prev_next', __( 'Links to the previous and next article', 'matam-blog-manager' ) );
		self::select(
			$d,
			'sidebar',
			__( 'Sidebar', 'matam-blog-manager' ),
			array(
				'none'  => __( 'None', 'matam-blog-manager' ),
				'right' => __( 'Right', 'matam-blog-manager' ),
				'left'  => __( 'Left', 'matam-blog-manager' ),
			)
		);
		self::toggle( $d, 'sticky_sidebar', __( 'Sidebar stays in view while scrolling', 'matam-blog-manager' ) );
		self::group_end();

		self::group_start( __( 'Text and colours', 'matam-blog-manager' ) );
		self::checklist( $d, 'meta_items', __( 'Under the title', 'matam-blog-manager' ), self::meta_choices() );
		self::select(
			$d,
			'date_type',
			__( 'Date shown', 'matam-blog-manager' ),
			array(
				'published' => __( 'Published', 'matam-blog-manager' ),
				'modified'  => __( 'Last updated', 'matam-blog-manager' ),
			)
		);
		self::select(
			$d,
			'category_style',
			__( 'Categories look', 'matam-blog-manager' ),
			array(
				'text'    => __( 'Small text', 'matam-blog-manager' ),
				'badge'   => __( 'Soft badge', 'matam-blog-manager' ),
				'colored' => __( 'Coloured label', 'matam-blog-manager' ),
			)
		);
		self::select(
			$d,
			'heading_style',
			__( 'Headings in the article', 'matam-blog-manager' ),
			array(
				'plain'     => __( 'Plain', 'matam-blog-manager' ),
				'underline' => __( 'Underlined', 'matam-blog-manager' ),
				'bar'       => __( 'Bar on the left', 'matam-blog-manager' ),
				'uppercase' => __( 'Capitals', 'matam-blog-manager' ),
			)
		);
		self::number( $d, 'title_size', __( 'Title size (the article title is about twice this)', 'matam-blog-manager' ), 14, 40 );
		self::number( $d, 'text_size', __( 'Text size', 'matam-blog-manager' ), 13, 24 );
		self::color( $d, 'title_color', __( 'Titles', 'matam-blog-manager' ) );
		self::color( $d, 'text_color', __( 'Text', 'matam-blog-manager' ) );
		self::color( $d, 'meta_color', __( 'Author, date and more', 'matam-blog-manager' ) );
		self::color( $d, 'accent_color', __( 'Accent (links, buttons, labels)', 'matam-blog-manager' ) );
		self::group_end();
	}

	/* ---------------------------------------------------------------------
	 * Saving and preview.
	 * ------------------------------------------------------------------- */

	/**
	 * Merge a submitted design into the saved one.
	 *
	 * @param string $scope archive or single.
	 * @param mixed  $in    Submitted design.
	 * @return array
	 */
	private static function merge( $scope, $in ) {
		$in    = is_array( $in ) ? $in : array();
		$saved = Matam_Design::saved( $scope );
		foreach ( Matam_Design::schema() as $key => $def ) {
			if ( ! array_key_exists( $key, $in ) ) {
				continue;
			}
			$v = $in[ $key ];
			if ( 'list' === $def[1] ) {
				$v = array_values( array_map( 'sanitize_text_field', (array) $v ) );
			} elseif ( is_array( $v ) ) {
				$v = end( $v );
			}
			$saved[ $key ] = $v;
		}
		return Matam_Design::sanitize( $saved );
	}

	/**
	 * Save the screen.
	 */
	public static function save() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'matam-blog-manager' ) );
		}
		check_admin_referer( 'matam_layouts' );
		$scope   = isset( $_POST['scope'] ) && 'single' === sanitize_key( wp_unslash( $_POST['scope'] ) ) ? 'single' : 'archive';
		$layout  = isset( $_POST['layout'] ) ? sanitize_key( wp_unslash( $_POST['layout'] ) ) : 'theme';
		$layout  = Matam_Layouts::exists( $layout, $scope ) ? $layout : 'theme';
		$in      = isset( $_POST['design'] ) && is_array( $_POST['design'] ) ? map_deep( wp_unslash( $_POST['design'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep and Matam_Design::sanitize().
		$design  = empty( $_POST['reset'] ) ? self::merge( $scope, $in ) : Matam_Design::defaults();
		$values  = array( 'single' === $scope ? 'single_layout' : 'archive_layout' => $layout );
		if ( 'archive' === $scope ) {
			$ctx                        = isset( $_POST['contexts'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['contexts'] ) ) : array();
			$values['archive_contexts'] = array_values( array_intersect( $ctx, array_keys( self::contexts() ) ) );
		}
		$before = Matam_Settings::get( 'single' === $scope ? 'single_layout' : 'archive_layout' );
		Matam_Settings::update( $values );
		Matam_Design::save( $scope, $design );
		Matam_Activity::log(
			0,
			'layout_settings',
			array(
				'scope' => $scope,
				'from'  => $before,
				'to'    => $layout,
			),
			'layout'
		);
		/**
		 * The Layouts screen was saved.
		 *
		 * @param string $scope  archive or single.
		 * @param string $layout Layout.
		 * @param array  $design Design.
		 */
		do_action( 'matam_layouts_saved', $scope, $layout, $design );
		wp_safe_redirect( add_query_arg( array( 'matam_msg' => 'saved' ), admin_url( 'admin.php?page=' . self::SLUG . ( 'single' === $scope ? '&tab=single' : '' ) ) ) );
		exit;
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		register_rest_route(
			'matam/v1',
			'/layout-preview',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_preview' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Store a design for the preview; returns its key plus the CSS of it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function rest_preview( $request ) {
		$scope  = 'single' === $request['scope'] ? 'single' : 'archive';
		$in     = $request['design'];
		$in     = is_array( $in ) ? map_deep( $in, 'sanitize_text_field' ) : array();
		$design = self::merge( $scope, $in );
		$key    = Matam_Render::store_preview_design( $scope, $design );
		return rest_ensure_response(
			array(
				'key'     => $key,
				'vars'    => Matam_Design::css_vars( $design ),
				'classes' => Matam_Design::classes( $design ),
				'nonce'   => wp_create_nonce( 'matam_preview' ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Per post.
	 * ------------------------------------------------------------------- */

	/**
	 * Classic editor meta box (hidden in the block editor, which has its own panel).
	 */
	public static function meta_box() {
		add_meta_box(
			'matam-layout',
			__( 'Layout', 'matam-blog-manager' ),
			array( __CLASS__, 'meta_box_html' ),
			Matam_Settings::post_types(),
			'side',
			'default',
			array( '__back_compat_meta_box' => true )
		);
	}

	/**
	 * Meta box HTML.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function meta_box_html( $post ) {
		$own = (string) get_post_meta( $post->ID, Matam_Layouts::META, true );
		wp_nonce_field( 'matam_post_layout', 'matam_layout_nonce' );
		echo '<label class="screen-reader-text" for="matam-post-layout">' . esc_html__( 'Layout of this post', 'matam-blog-manager' ) . '</label>';
		echo '<select id="matam-post-layout" name="matam_layout" style="width:100%">';
		echo '<option value="">' . esc_html( self::default_label() ) . '</option>';
		foreach ( Matam_Layouts::single() as $key => $def ) {
			echo '<option value="' . esc_attr( $key ) . '" ' . selected( $own, $key, false ) . '>' . esc_html( $def['label'] ) . '</option>';
		}
		echo '</select>';
		if ( 'publish' === $post->post_status ) {
			echo '<p><a href="#" id="matam-post-layout-preview" target="_blank" rel="noopener" data-url="' . esc_url( get_permalink( $post ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'matam_preview' ) ) . '">' . esc_html__( 'Preview this layout', 'matam-blog-manager' ) . '</a></p>';
			wp_print_inline_script_tag( 'document.getElementById("matam-post-layout-preview").addEventListener("click",function(){var s=document.getElementById("matam-post-layout"),u=new URL(this.dataset.url);u.searchParams.set("matam_preview_layout",s.value||' . wp_json_encode( (string) Matam_Settings::get( 'single_layout', 'theme' ) ) . ');u.searchParams.set("_wpnonce",this.dataset.nonce);this.href=u.toString();});' );
		}
	}

	/**
	 * "Site default (…)" label.
	 *
	 * @return string
	 */
	public static function default_label() {
		$all = Matam_Layouts::single();
		$def = (string) Matam_Settings::get( 'single_layout', 'theme' );
		/* translators: %s: layout name */
		return sprintf( __( 'Site default (%s)', 'matam-blog-manager' ), isset( $all[ $def ] ) ? $all[ $def ]['label'] : $def );
	}

	/**
	 * Save the meta box.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function save_post( $post_id, $post ) {
		if ( ! isset( $_POST['matam_layout_nonce'], $_POST['matam_layout'] ) || wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['matam_layout_nonce'] ) ), 'matam_post_layout' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$key = sanitize_key( wp_unslash( $_POST['matam_layout'] ) );
		if ( '' === $key || ! Matam_Layouts::exists( $key, 'single' ) ) {
			delete_post_meta( $post_id, Matam_Layouts::META );
		} else {
			update_post_meta( $post_id, Matam_Layouts::META, $key );
		}
	}

	/**
	 * Block editor panel.
	 */
	public static function editor_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->post_type, Matam_Settings::post_types(), true ) ) {
			return;
		}
		$deps = array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n', 'wp-editor' );
		if ( wp_script_is( 'wp-edit-post', 'registered' ) ) {
			$deps[] = 'wp-edit-post';
		}
		wp_enqueue_script( 'matam-layouts-editor', MATAM_URL . 'assets/js/layouts-editor.js', $deps, matam_asset_version( 'assets/js/layouts-editor.js' ), true );
		$opts = array(
			array(
				'value' => '',
				'label' => self::default_label(),
			),
		);
		foreach ( Matam_Layouts::single() as $key => $def ) {
			$opts[] = array(
				'value' => $key,
				'label' => $def['label'],
			);
		}
		wp_localize_script(
			'matam-layouts-editor',
			'matamLayoutEditor',
			array(
				'options'  => $opts,
				'default'  => (string) Matam_Settings::get( 'single_layout', 'theme' ),
				'nonce'    => wp_create_nonce( 'matam_preview' ),
				'title'    => __( 'Layout', 'matam-blog-manager' ),
				'label'    => __( 'Layout of this post', 'matam-blog-manager' ),
				'help'     => __( 'Only the look of this post changes, never its content.', 'matam-blog-manager' ),
				'preview'  => __( 'Preview this layout', 'matam-blog-manager' ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Per category / tag.
	 * ------------------------------------------------------------------- */

	/**
	 * Term screen hooks for the taxonomies of Matam post types.
	 */
	public static function term_hooks() {
		/**
		 * Whether to show the free "Layout" field on term edit screens. An add-on that shows its own
		 * archive settings (which save the same term layout) turns it off; Matam Blogger Pro does by default.
		 *
		 * @param bool $show Show.
		 */
		if ( ! apply_filters( 'matam_term_layout_field', ! class_exists( 'MTBP_Archives' ) ) ) {
			return;
		}
		$taxes = array();
		foreach ( Matam_Settings::post_types() as $type ) {
			foreach ( get_object_taxonomies( $type, 'objects' ) as $tax ) {
				if ( $tax->public && $tax->show_ui ) {
					$taxes[ $tax->name ] = true;
				}
			}
		}
		foreach ( array_keys( $taxes ) as $tax ) {
			add_action( $tax . '_edit_form_fields', array( __CLASS__, 'term_field' ), 20 );
			add_action( 'edited_' . $tax, array( __CLASS__, 'term_save' ) );
		}
	}

	/**
	 * Field on the "Edit category" screen.
	 *
	 * @param WP_Term $term Term.
	 */
	public static function term_field( $term ) {
		$own     = (string) get_term_meta( $term->term_id, Matam_Layouts::TERM_META, true );
		$all     = Matam_Layouts::archive();
		$default = (string) Matam_Settings::get( 'archive_layout', 'theme' );
		wp_nonce_field( 'matam_term_layout', 'matam_term_layout_nonce' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="matam-term-layout"><?php esc_html_e( 'Layout', 'matam-blog-manager' ); ?></label></th>
			<td>
				<select id="matam-term-layout" name="matam_term_layout">
					<?php /* translators: %s: layout name */ ?>
					<option value=""><?php echo esc_html( sprintf( __( 'Site default (%s)', 'matam-blog-manager' ), isset( $all[ $default ] ) ? $all[ $default ]['label'] : $default ) ); ?></option>
					<?php foreach ( $all as $key => $def ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $own, $key ); ?>><?php echo esc_html( $def['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'How the list of articles on this page looks (Matam Blog › Layouts sets the design).', 'matam-blog-manager' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the term field.
	 *
	 * @param int $term_id Term.
	 */
	public static function term_save( $term_id ) {
		if ( ! isset( $_POST['matam_term_layout_nonce'], $_POST['matam_term_layout'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['matam_term_layout_nonce'] ) ), 'matam_term_layout' ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$key = sanitize_key( wp_unslash( $_POST['matam_term_layout'] ) );
		if ( '' === $key || ! Matam_Layouts::exists( $key, 'archive' ) ) {
			delete_term_meta( $term_id, Matam_Layouts::TERM_META );
		} else {
			update_term_meta( $term_id, Matam_Layouts::TERM_META, $key );
		}
	}
}
