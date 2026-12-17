<?php
/**
 * Embed tools: the "Embed" button + modal (copy shortcode, add to a page, create a page),
 * the per-form "Embed" settings tab (shortcode, PHP, HTML code, iframe, direct link),
 * the click-to-copy shortcode chip and the "Add Form" button of the classic editor.
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Embed.
 */
class Sabdah_Embed {

	/**
	 * The embed modal must be printed in the footer.
	 *
	 * @var bool
	 */
	private static $need_modal = false;

	/**
	 * The classic editor modal must be printed in the footer.
	 *
	 * @var bool
	 */
	private static $need_classic = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_footer', array( __CLASS__, 'footer' ) );
		add_action( 'media_buttons', array( __CLASS__, 'media_button' ), 20 );
		add_action( 'wp_ajax_sabdah_embed_search', array( __CLASS__, 'ajax_search' ) );
		add_action( 'wp_ajax_sabdah_embed_insert', array( __CLASS__, 'ajax_insert' ) );
		add_action( 'wp_ajax_sabdah_embed_create', array( __CLASS__, 'ajax_create' ) );
		add_filter( 'sabdah_form_settings_tabs', array( __CLASS__, 'add_tab' ), 30, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Embed tab
	 * ------------------------------------------------------------------- */

	/**
	 * Embed tab URL.
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	public static function tab_url( $form_id ) {
		return Sabdah_Admin::url(
			array(
				'id'      => absint( $form_id ),
				'view'    => 'settings',
				'subview' => 'embed',
			)
		);
	}

	/**
	 * Is the Embed tab open.
	 *
	 * @return bool
	 */
	public static function is_tab() {
		if ( ! class_exists( 'Sabdah_Admin' ) ) {
			return false;
		}
		$c = Sabdah_Admin::current();
		return 'sabdah' === $c['page'] && $c['id'] && 'settings' === $c['view'] && 'embed' === $c['subview'];
	}

	/**
	 * Add "Embed" to the form settings nav (after Design).
	 *
	 * @param array $tabs Tabs.
	 * @param array $form Form.
	 * @return array
	 */
	public static function add_tab( $tabs, $form = null ) {
		$tabs    = is_array( $tabs ) ? $tabs : array();
		$form_id = is_array( $form ) && isset( $form['id'] ) ? (int) $form['id'] : Sabdah_Admin::current()['id'];
		$item    = array(
			'key'   => 'embed',
			'label' => __( 'Embed', 'sabdah-contact-form' ),
			'icon'  => 'dashicons-shortcode',
			'url'   => self::tab_url( $form_id ),
		);
		if ( array_keys( $tabs ) !== range( 0, count( $tabs ) - 1 ) ) {
			$tabs['embed'] = $item;
		} else {
			$tabs[] = $item;
		}
		return $tabs;
	}

	/**
	 * Click-to-copy shortcode chip.
	 *
	 * @param int    $form_id Form id.
	 * @param string $class   Extra classes.
	 * @return string
	 */
	public static function chip( $form_id, $class = '' ) {
		$code = self::shortcode( $form_id );
		return '<button type="button" class="sabdah-chip ' . esc_attr( $class ) . '" data-sabdah-copy="' . esc_attr( $code ) . '" data-sabdah-copied="' . esc_attr__( 'Copied', 'sabdah-contact-form' ) . '" title="' . esc_attr__( 'Copy shortcode', 'sabdah-contact-form' ) . '"><code class="sabdah-chip__code">' . esc_html( $code ) . '</code><span class="sabdah-chip__icon dashicons dashicons-admin-page" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Copy shortcode', 'sabdah-contact-form' ) . '</span></button>';
	}

	/**
	 * All code snippets for a form (the Embed tab script builds the same in the browser).
	 *
	 * @param array $form  Form.
	 * @param bool  $title Show title.
	 * @param bool  $desc  Show description.
	 * @param bool  $ajax  Use AJAX.
	 * @return array key => code
	 */
	public static function snippets( $form, $title = true, $desc = true, $ajax = null ) {
		$id       = (int) $form['id'];
		$def_ajax = ! empty( $form['settings']['ajax'] );
		$ajax     = null === $ajax ? $def_ajax : (bool) $ajax;
		$sc       = '[sabdah_form id="' . $id . '"' . ( $title ? '' : ' title="false"' ) . ( $desc ? '' : ' description="false"' ) . ( $ajax === $def_ajax ? '' : ' ajax="' . ( $ajax ? 'true' : 'false' ) . '"' ) . ']';
		$args     = array();
		if ( ! $title ) {
			$args[] = "'title' => false";
		}
		if ( ! $desc ) {
			$args[] = "'description' => false";
		}
		if ( $ajax !== $def_ajax ) {
			$args[] = "'ajax' => " . ( $ajax ? 'true' : 'false' );
		}
		$link   = Sabdah_Frame::url(
			$id,
			array(
				'title'       => $title,
				'description' => $desc,
			)
		);
		$name   = '' !== $form['title'] ? $form['title'] : __( 'Form', 'sabdah-contact-form' );
		$attrs  = ( $title ? '' : ' data-title="false"' ) . ( $desc ? '' : ' data-description="false"' );
		$height = self::frame_height( $form );
		return array(
			'shortcode' => $sc,
			'php'       => "<?php echo do_shortcode( '" . $sc . "' ); ?>",
			'tag'       => "<?php if ( function_exists( 'sabdah_form' ) ) { sabdah_form( " . $id . ( $args ? ', array( ' . implode( ', ', $args ) . ' )' : '' ) . ' ); } ?>',
			// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Text of a code sample the admin copies to another page; it is escaped and never printed as a script here.
			'html'      => '<div class="sabdah-embed" data-sabdah-form="' . $id . '" data-sabdah-site="' . esc_attr( home_url( '/' ) ) . '"' . $attrs . "></div>\n" . '<script src="' . esc_attr( Sabdah_Frame::loader_url() ) . '" async></script>',
			'iframe'    => '<iframe src="' . esc_attr( $link ) . '" title="' . esc_attr( $name ) . '" width="100%" height="' . $height . '" style="border:0;width:100%;max-width:100%;" loading="lazy"></iframe>',
			'link'      => $link,
		);
	}

	/**
	 * A fixed iframe height that fits most of the form (for the plain iframe code).
	 *
	 * @param array $form Form.
	 * @return int
	 */
	private static function frame_height( $form ) {
		$pages = array( 0 );
		foreach ( (array) $form['fields'] as $f ) {
			$type = isset( $f['type'] ) ? $f['type'] : '';
			if ( 'page' === $type ) {
				$pages[] = 0;
			} elseif ( ! in_array( $type, array( 'hidden', 'section' ), true ) ) {
				++$pages[ count( $pages ) - 1 ];
			}
		}
		return (int) min( 1600, max( 400, 220 + 95 * max( $pages ) ) );
	}

	/**
	 * One copy box.
	 *
	 * @param string $key   Snippet key.
	 * @param string $code  Code.
	 * @param string $label Accessible label.
	 * @param bool   $multi Code can wrap over lines.
	 */
	private static function copy_box( $key, $code, $label, $multi = false ) {
		$id = 'sabdah-code-' . $key;
		echo '<div class="sabdah-copybox' . ( $multi ? ' sabdah-copybox--multi' : '' ) . '">';
		echo '<pre class="sabdah-copybox__code" id="' . esc_attr( $id ) . '" data-sabdah-snippet="' . esc_attr( $key ) . '" tabindex="0" aria-label="' . esc_attr( $label ) . '">' . esc_html( $code ) . '</pre>';
		echo '<button type="button" class="sabdah-btn sabdah-btn--ghost sabdah-btn--small sabdah-copybox__btn" data-sabdah-copy-target="' . esc_attr( $id ) . '" data-sabdah-copied="' . esc_attr__( 'Copied', 'sabdah-contact-form' ) . '"><span class="dashicons dashicons-clipboard" aria-hidden="true"></span><span class="sabdah-copy__label">' . esc_html__( 'Copy', 'sabdah-contact-form' ) . '</span><span class="screen-reader-text"> ' . esc_html( $label ) . '</span></button>';
		echo '</div>';
	}

	/**
	 * Card with a heading, a "use this when" line and content.
	 *
	 * @param string $icon  Dashicon class.
	 * @param string $title Title.
	 * @param string $hint  Hint.
	 * @param string $id    Anchor id.
	 */
	private static function card_open( $icon, $title, $hint, $id ) {
		echo '<section class="sabdah-card sabdah-embedtab__card" id="' . esc_attr( $id ) . '"><div class="sabdah-card__head"><h2 class="sabdah-card__title"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span> ' . esc_html( $title ) . '</h2></div><div class="sabdah-card__body">';
		echo '<p class="sabdah-embedtab__hint">' . esc_html( $hint ) . '</p>';
	}

	/**
	 * Render the Embed tab.
	 *
	 * @param array $form Form.
	 */
	public static function render_tab( $form ) {
		if ( ! current_user_can( Sabdah_Admin::CAP ) || ! class_exists( 'Sabdah_Form_Settings' ) || ! class_exists( 'Sabdah_Frame' ) ) {
			return;
		}
		$id       = (int) $form['id'];
		$def_ajax = ! empty( $form['settings']['ajax'] );
		$code     = self::snippets( $form );
		Sabdah_Form_Settings::open( $form, 'embed' );
		echo '<div class="sabdah-embedtab" id="sabdah-embedtab" data-id="' . esc_attr( $id ) . '" data-site="' . esc_url( home_url( '/' ) ) . '" data-loader="' . esc_url( Sabdah_Frame::loader_url() ) . '" data-name="' . esc_attr( '' !== $form['title'] ? $form['title'] : __( 'Form', 'sabdah-contact-form' ) ) . '" data-height="' . esc_attr( self::frame_height( $form ) ) . '" data-ajax="' . ( $def_ajax ? '1' : '0' ) . '">';

		echo '<div class="sabdah-embedtab__head"><h1 class="sabdah-embedtab__title">' . esc_html__( 'Embed', 'sabdah-contact-form' ) . '</h1>';
		echo '<p class="sabdah-embedtab__lead">' . esc_html__( 'Copy the code for the place where you want the form: a page, a widget, a theme file, a page builder or another website.', 'sabdah-contact-form' ) . '</p></div>';

		if ( empty( $form['is_active'] ) ) {
			echo Sabdah_Admin::notice( __( 'This form is not active. Visitors do not see it until you turn it on in the forms list.', 'sabdah-contact-form' ), 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in notice().
		}

		// Options for all codes.
		echo '<section class="sabdah-card sabdah-embedtab__opts"><div class="sabdah-card__body">';
		echo '<fieldset class="sabdah-embedtab__checks"><legend class="sabdah-label">' . esc_html__( 'Options for all codes below', 'sabdah-contact-form' ) . '</legend>';
		echo '<label><input type="checkbox" id="sabdah-embed-opt-title" checked /> ' . esc_html__( 'Show title', 'sabdah-contact-form' ) . '</label>';
		echo '<label><input type="checkbox" id="sabdah-embed-opt-desc" checked /> ' . esc_html__( 'Show description', 'sabdah-contact-form' ) . '</label>';
		echo '<label><input type="checkbox" id="sabdah-embed-opt-ajax"' . checked( $def_ajax, true, false ) . ' /> ' . esc_html__( 'Use AJAX (send without page reload)', 'sabdah-contact-form' ) . '</label>';
		echo '</fieldset>';
		echo '<p class="sabdah-embedtab__note">' . esc_html__( 'Add title="false" or description="false" to the shortcode to hide them. AJAX applies to the shortcode and PHP codes; the HTML code and the link always send without reload.', 'sabdah-contact-form' ) . '</p>';
		echo '</div></section>';

		echo '<div class="sabdah-embedtab__grid">';

		self::card_open( 'dashicons-shortcode', __( 'Shortcode', 'sabdah-contact-form' ), __( 'Use this in pages, posts, the classic editor, Text and Custom HTML widgets, and page builders that run shortcodes.', 'sabdah-contact-form' ), 'sabdah-embed-shortcode' );
		self::copy_box( 'shortcode', $code['shortcode'], __( 'Shortcode', 'sabdah-contact-form' ) );
		echo '</div></section>';

		self::card_open( 'dashicons-editor-code', __( 'PHP for theme templates', 'sabdah-contact-form' ), __( 'Use this in theme files (header.php, footer.php, page templates) where there is no editor.', 'sabdah-contact-form' ), 'sabdah-embed-php' );
		echo '<p class="sabdah-embedtab__sub">' . esc_html__( 'Template tag', 'sabdah-contact-form' ) . '</p>';
		self::copy_box( 'tag', $code['tag'], __( 'PHP template tag', 'sabdah-contact-form' ), true );
		echo '<p class="sabdah-embedtab__sub">' . esc_html__( 'Or with do_shortcode', 'sabdah-contact-form' ) . '</p>';
		self::copy_box( 'php', $code['php'], __( 'PHP do_shortcode code', 'sabdah-contact-form' ), true );
		echo '</div></section>';

		self::card_open( 'dashicons-html', __( 'HTML code', 'sabdah-contact-form' ), __( 'Use this anywhere HTML is allowed: page builders that do not run shortcodes, HTML blocks, other websites and static HTML pages. The form is as tall as its content.', 'sabdah-contact-form' ), 'sabdah-embed-html' );
		if ( ! Sabdah_Frame::embedding_allowed() ) {
			echo '<div class="sabdah-notice sabdah-notice--warning"><p>' . esc_html__( 'Embedding on other websites is turned off in Sabdah Settings, so this code works only on this site.', 'sabdah-contact-form' ) . ' <a class="sabdah-link" href="' . esc_url( Sabdah_Admin::url( array( 'page' => 'sabdah_settings' ) ) . '#sabdah-gs-embed' ) . '">' . esc_html__( 'Change', 'sabdah-contact-form' ) . '</a></p></div>';
		}
		self::copy_box( 'html', $code['html'], __( 'HTML embed code', 'sabdah-contact-form' ), true );
		echo '<details class="sabdah-embedtab__more"><summary>' . esc_html__( 'Plain iframe (if scripts are not allowed)', 'sabdah-contact-form' ) . '</summary>';
		echo '<p class="sabdah-embedtab__hint">' . esc_html__( 'The height is fixed. Change the height number to fit your form, or use the HTML code above for an automatic height.', 'sabdah-contact-form' ) . '</p>';
		self::copy_box( 'iframe', $code['iframe'], __( 'iframe code', 'sabdah-contact-form' ), true );
		echo '</details>';
		if ( ! empty( $form['settings']['requireLogin'] ) ) {
			echo '<p class="sabdah-embedtab__note">' . esc_html__( 'This form needs a login. On other websites browsers do not share the login, so visitors see the login message there.', 'sabdah-contact-form' ) . '</p>';
		}
		echo '</div></section>';

		self::card_open( 'dashicons-admin-links', __( 'Direct link', 'sabdah-contact-form' ), __( 'A page with only the form. Use it in emails, social posts, buttons and QR codes.', 'sabdah-contact-form' ), 'sabdah-embed-link' );
		self::copy_box( 'link', $code['link'], __( 'Direct link', 'sabdah-contact-form' ) );
		echo '<p class="sabdah-embedtab__actions"><a class="sabdah-btn sabdah-btn--ghost sabdah-btn--small" id="sabdah-embed-open" href="' . esc_url( $code['link'] ) . '" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span> ' . esc_html__( 'Open link', 'sabdah-contact-form' ) . '</a></p>';
		echo '</div></section>';

		echo '</div>';
		echo '<p class="sabdah-embedtab__foot">' . esc_html__( 'In the block editor you can also add the "Sabdah Form" block, and in Elementor the "Sabdah Form" widget.', 'sabdah-contact-form' ) . '</p>';
		echo '</div>';
		Sabdah_Form_Settings::close();
	}

	/**
	 * Post types the form can be added to.
	 *
	 * @return array name => label
	 */
	public static function post_types() {
		$out = array();
		foreach ( array( 'page', 'post' ) as $type ) {
			$obj = get_post_type_object( $type );
			if ( $obj && current_user_can( $obj->cap->edit_posts ) ) {
				$out[ $type ] = $obj->labels->singular_name;
			}
		}
		/**
		 * Filter the post types offered in the Embed modal.
		 *
		 * @param array $out name => label.
		 */
		return apply_filters( 'sabdah_embed_post_types', $out );
	}

	/**
	 * Shortcode for a form.
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	public static function shortcode( $form_id ) {
		return '[sabdah_form id="' . absint( $form_id ) . '"]';
	}

	/**
	 * The Embed button (opens the modal).
	 *
	 * @param array|int $form  Form or id.
	 * @param string    $class Extra button classes.
	 * @return string
	 */
	public static function button( $form, $class = 'sabdah-btn sabdah-btn--ghost' ) {
		$id    = is_array( $form ) ? (int) $form['id'] : absint( $form );
		$title = is_array( $form ) && isset( $form['title'] ) ? $form['title'] : '';
		if ( ! $id ) {
			return '';
		}
		self::$need_modal = true;
		self::enqueue();
		return '<button type="button" class="' . esc_attr( $class ) . ' sabdah-embed-btn" data-sabdah-embed="' . esc_attr( $id ) . '" data-sabdah-title="' . esc_attr( $title ) . '" aria-haspopup="dialog"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span> ' . esc_html__( 'Embed / Shortcode', 'sabdah-contact-form' ) . '</button>';
	}

	/**
	 * Load the script and style.
	 */
	public static function enqueue() {
		$js  = 'assets/js/embed.js';
		$css = 'assets/css/design.css';
		wp_enqueue_style( 'sabdah-design', SABDAH_URL . $css, wp_style_is( 'sabdah-admin', 'registered' ) ? array( 'sabdah-admin' ) : array(), SABDAH_VERSION . '.' . ( is_readable( SABDAH_DIR . $css ) ? filemtime( SABDAH_DIR . $css ) : '' ) );
		if ( wp_script_is( 'sabdah-embed', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_script( 'sabdah-embed', SABDAH_URL . $js, array( 'jquery' ), SABDAH_VERSION . '.' . ( is_readable( SABDAH_DIR . $js ) ? filemtime( SABDAH_DIR . $js ) : '' ), true );
		wp_localize_script(
			'sabdah-embed',
			'sabdahEmbed',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'sabdah_embed' ),
				'tabUrl'  => class_exists( 'Sabdah_Admin' ) ? self::tab_url( 999999999 ) : '',
				'i18n'    => array(
					'copied'     => __( 'Copied!', 'sabdah-contact-form' ),
					'copy'       => __( 'Copy', 'sabdah-contact-form' ),
					'nothing'    => __( 'Nothing found.', 'sabdah-contact-form' ),
					'loading'    => __( 'Loading...', 'sabdah-contact-form' ),
					'pick'       => __( 'Please choose a page first.', 'sabdah-contact-form' ),
					/* translators: %s: page title. */
					'inserted'   => __( 'The form was added to the end of "%s".', 'sabdah-contact-form' ),
					'editLink'   => __( 'Open in the editor', 'sabdah-contact-form' ),
					'viewLink'   => __( 'View', 'sabdah-contact-form' ),
					'creating'   => __( 'Creating the page...', 'sabdah-contact-form' ),
					'error'      => __( 'Something went wrong. Please try again.', 'sabdah-contact-form' ),
					'needTitle'  => __( 'Please type a title.', 'sabdah-contact-form' ),
					'draft'      => __( 'draft', 'sabdah-contact-form' ),
					'selectForm' => __( 'Please choose a form.', 'sabdah-contact-form' ),
				),
			)
		);
	}

	/**
	 * Enqueue on Sabdah form screens and on the classic post editor.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function assets( $hook ) {
		if ( class_exists( 'Sabdah_Admin' ) && Sabdah_Admin::is_sabdah_screen() ) {
			$c = Sabdah_Admin::current();
			if ( 'sabdah' === $c['page'] ) {
				self::enqueue();
				self::$need_modal = true;
			}
		}
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			self::enqueue();
		}
		if ( self::is_tab() ) {
			$js = 'assets/js/embed-tab.js';
			wp_enqueue_script( 'sabdah-embed-tab', SABDAH_URL . $js, array(), SABDAH_VERSION . '.' . ( is_readable( SABDAH_DIR . $js ) ? filemtime( SABDAH_DIR . $js ) : '' ), true );
		}
	}

	/**
	 * "Add Form" button above the classic editor.
	 *
	 * @param string $editor_id Editor id.
	 */
	public static function media_button( $editor_id = 'content' ) {
		if ( ! current_user_can( 'edit_posts' ) || ! class_exists( 'Sabdah_Forms' ) ) {
			return;
		}
		self::$need_classic = true;
		self::enqueue();
		echo '<button type="button" class="button sabdah-media-button" data-sabdah-classic="' . esc_attr( $editor_id ) . '"><img src="' . esc_url( SABDAH_URL . 'assets/images/logo.svg' ) . '" alt="" width="16" height="16" /> ' . esc_html__( 'Add Form', 'sabdah-contact-form' ) . '</button>';
	}

	/**
	 * Print the modals.
	 */
	public static function footer() {
		if ( self::$need_modal && class_exists( 'Sabdah_Admin' ) && current_user_can( Sabdah_Admin::CAP ) ) {
			self::embed_modal();
		}
		if ( self::$need_classic ) {
			self::classic_modal();
		}
	}

	/**
	 * The Embed modal.
	 */
	private static function embed_modal() {
		$types = self::post_types();
		?>
		<div class="sabdah-modal sabdah-embed" id="sabdah-embed-modal" role="dialog" aria-modal="true" aria-labelledby="sabdah-embed-title" hidden>
			<div class="sabdah-modal__box sabdah-modal__box--small">
				<div class="sabdah-modal__head">
					<h2 class="sabdah-modal__title" id="sabdah-embed-title"><?php esc_html_e( 'Embed form', 'sabdah-contact-form' ); ?> <span class="sabdah-embed__form-name"></span></h2>
					<button type="button" class="sabdah-modal__close" data-sabdah-close="1"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Close', 'sabdah-contact-form' ); ?></span></button>
				</div>
				<div class="sabdah-modal__body">
					<div class="sabdah-embed__grid">
						<?php if ( $types ) : ?>
						<section class="sabdah-embed__card" data-embed="existing">
							<h3><span class="dashicons dashicons-admin-page" aria-hidden="true"></span><?php esc_html_e( 'Add to an existing page', 'sabdah-contact-form' ); ?></h3>
							<p><?php esc_html_e( 'The form is added to the end of the page. You can move it later in the editor.', 'sabdah-contact-form' ); ?></p>
							<div class="sabdah-embed__row">
								<?php self::type_switch( 'existing', $types ); ?>
								<label class="screen-reader-text" for="sabdah-embed-search"><?php esc_html_e( 'Search', 'sabdah-contact-form' ); ?></label>
								<input type="search" id="sabdah-embed-search" class="sabdah-embed__search" placeholder="<?php esc_attr_e( 'Search by title', 'sabdah-contact-form' ); ?>" autocomplete="off" />
							</div>
							<ul class="sabdah-embed__results" role="listbox" aria-label="<?php esc_attr_e( 'Results', 'sabdah-contact-form' ); ?>"></ul>
							<div class="sabdah-embed__row" style="margin-top:12px">
								<button type="button" class="sabdah-btn" data-embed-action="insert"><?php esc_html_e( 'Insert form', 'sabdah-contact-form' ); ?></button>
							</div>
							<p class="sabdah-embed__msg" aria-live="polite"></p>
						</section>
						<section class="sabdah-embed__card" data-embed="new">
							<h3><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'Create a new page', 'sabdah-contact-form' ); ?></h3>
							<p><?php esc_html_e( 'We make a draft with the form in it and open it in the editor.', 'sabdah-contact-form' ); ?></p>
							<div class="sabdah-embed__row">
								<?php self::type_switch( 'new', $types ); ?>
								<label class="screen-reader-text" for="sabdah-embed-new-title"><?php esc_html_e( 'Title', 'sabdah-contact-form' ); ?></label>
								<input type="text" id="sabdah-embed-new-title" class="sabdah-embed__title" placeholder="<?php esc_attr_e( 'Title', 'sabdah-contact-form' ); ?>" />
								<button type="button" class="sabdah-btn" data-embed-action="create"><?php esc_html_e( 'Create', 'sabdah-contact-form' ); ?></button>
							</div>
							<p class="sabdah-embed__msg" aria-live="polite"></p>
						</section>
						<?php endif; ?>
						<section class="sabdah-embed__card" data-embed="code">
							<h3><span class="dashicons dashicons-shortcode" aria-hidden="true"></span><?php esc_html_e( 'Shortcode', 'sabdah-contact-form' ); ?></h3>
							<p><?php esc_html_e( 'Paste this into any page, post or widget. In the block editor you can also add the "Sabdah Form" block.', 'sabdah-contact-form' ); ?></p>
							<div class="sabdah-embed__row sabdah-embed__checks">
								<label><input type="checkbox" id="sabdah-embed-m-title" checked /> <?php esc_html_e( 'Show title', 'sabdah-contact-form' ); ?></label>
								<label><input type="checkbox" id="sabdah-embed-m-desc" checked /> <?php esc_html_e( 'Show description', 'sabdah-contact-form' ); ?></label>
							</div>
							<div class="sabdah-embed__row">
								<code class="sabdah-embed__code" id="sabdah-embed-code"></code>
								<button type="button" class="sabdah-btn sabdah-btn--ghost" data-embed-action="copy"><span class="dashicons dashicons-clipboard" aria-hidden="true"></span><span class="sabdah-embed__copy-text"><?php esc_html_e( 'Copy', 'sabdah-contact-form' ); ?></span></button>
							</div>
							<p class="sabdah-embed__more"><a class="sabdah-link" id="sabdah-embed-more" href="#"><?php esc_html_e( 'More ways to show it: HTML code, PHP for themes, direct link', 'sabdah-contact-form' ); ?> <span aria-hidden="true">&rarr;</span></a></p>
						</section>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Page / Post switch.
	 *
	 * @param string $name  Group name.
	 * @param array  $types Types.
	 */
	private static function type_switch( $name, $types ) {
		echo '<span class="sabdah-embed__types" role="radiogroup" aria-label="' . esc_attr__( 'Type', 'sabdah-contact-form' ) . '">';
		$first = true;
		foreach ( $types as $type => $label ) {
			echo '<label><input type="radio" name="sabdah_embed_type_' . esc_attr( $name ) . '" value="' . esc_attr( $type ) . '"' . ( $first ? ' checked' : '' ) . ' /><span>' . esc_html( $label ) . '</span></label>';
			$first = false;
		}
		echo '</span>';
	}

	/**
	 * Classic editor "Add Form" modal.
	 */
	private static function classic_modal() {
		$forms = Sabdah_Forms::all();
		?>
		<div class="sabdah-modal sabdah-screen sabdah-classic" id="sabdah-classic-modal" role="dialog" aria-modal="true" aria-labelledby="sabdah-classic-title" hidden>
			<div class="sabdah-modal__box sabdah-modal__box--small">
				<div class="sabdah-modal__head">
					<h2 class="sabdah-modal__title" id="sabdah-classic-title"><?php esc_html_e( 'Add a form', 'sabdah-contact-form' ); ?></h2>
					<button type="button" class="sabdah-modal__close" data-sabdah-close="1"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Close', 'sabdah-contact-form' ); ?></span></button>
				</div>
				<div class="sabdah-modal__body">
					<?php if ( $forms ) : ?>
						<div class="sabdah-row">
							<label class="sabdah-label" for="sabdah-classic-form"><?php esc_html_e( 'Form', 'sabdah-contact-form' ); ?></label>
							<select id="sabdah-classic-form">
								<option value=""><?php esc_html_e( 'Select a form', 'sabdah-contact-form' ); ?></option>
								<?php foreach ( $forms as $f ) : ?>
									<option value="<?php echo esc_attr( $f['id'] ); ?>"><?php echo esc_html( $f['title'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="sabdah-row sabdah-classic__checks">
							<label><input type="checkbox" id="sabdah-classic-title-on" checked /> <?php esc_html_e( 'Show form title', 'sabdah-contact-form' ); ?></label>
							<label><input type="checkbox" id="sabdah-classic-desc-on" checked /> <?php esc_html_e( 'Show form description', 'sabdah-contact-form' ); ?></label>
							<label><input type="checkbox" id="sabdah-classic-ajax-on" checked /> <?php esc_html_e( 'Send without page reload (AJAX)', 'sabdah-contact-form' ); ?></label>
						</div>
					<?php else : ?>
						<p><?php esc_html_e( 'You do not have any forms yet.', 'sabdah-contact-form' ); ?>
							<?php if ( class_exists( 'Sabdah_Admin' ) && current_user_can( Sabdah_Admin::CAP ) ) : ?>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=sabdah&new=1' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Create a form', 'sabdah-contact-form' ); ?></a>
							<?php endif; ?>
						</p>
					<?php endif; ?>
				</div>
				<?php if ( $forms ) : ?>
				<div class="sabdah-modal__foot">
					<button type="button" class="button" data-sabdah-close="1"><?php esc_html_e( 'Cancel', 'sabdah-contact-form' ); ?></button>
					<button type="button" class="button button-primary" id="sabdah-classic-insert"><?php esc_html_e( 'Insert form', 'sabdah-contact-form' ); ?></button>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Check the AJAX request.
	 */
	private static function check() {
		check_ajax_referer( 'sabdah_embed', 'nonce' );
		if ( ! class_exists( 'Sabdah_Admin' ) || ! current_user_can( Sabdah_Admin::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'sabdah-contact-form' ) ), 403 );
		}
	}

	/**
	 * Read and check the post type from the request.
	 *
	 * @return string
	 */
	private static function request_type() {
		$type = isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : 'page'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in check().
		if ( ! array_key_exists( $type, self::post_types() ) ) {
			wp_send_json_error( array( 'message' => __( 'This type is not allowed.', 'sabdah-contact-form' ) ), 400 );
		}
		return $type;
	}

	/**
	 * AJAX: find pages or posts.
	 */
	public static function ajax_search() {
		self::check();
		$type = self::request_type();
		$q    = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in check().
		$args = array(
			'post_type'              => $type,
			'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page'         => 20,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);
		if ( '' !== $q ) {
			$args['s'] = $q;
		}
		$out      = array();
		$statuses = get_post_statuses();
		foreach ( get_posts( $args ) as $p ) {
			if ( ! current_user_can( 'edit_post', $p->ID ) ) {
				continue;
			}
			$out[] = array(
				'id'     => $p->ID,
				'title'  => '' !== $p->post_title ? $p->post_title : __( '(no title)', 'sabdah-contact-form' ),
				'status' => 'publish' === $p->post_status ? '' : ( isset( $statuses[ $p->post_status ] ) ? $statuses[ $p->post_status ] : $p->post_status ),
			);
		}
		wp_send_json_success( $out );
	}

	/**
	 * Content to add for a form in a post.
	 *
	 * @param WP_Post $post    Post.
	 * @param int     $form_id Form id.
	 * @return string
	 */
	private static function embed_code( $post, $form_id ) {
		$blocks = has_blocks( $post->post_content ) || '' === trim( $post->post_content );
		if ( $blocks && function_exists( 'use_block_editor_for_post' ) ) {
			$blocks = use_block_editor_for_post( $post );
		}
		if ( $blocks ) {
			return '<!-- wp:sabdah/form {"formId":' . absint( $form_id ) . '} /-->';
		}
		return '[sabdah_form id="' . absint( $form_id ) . '"]';
	}

	/**
	 * Read the form id from the request (must exist).
	 *
	 * @return int
	 */
	private static function request_form() {
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in check().
		if ( ! $form_id || ! Sabdah_Forms::exists( $form_id ) ) {
			wp_send_json_error( array( 'message' => __( 'This form does not exist.', 'sabdah-contact-form' ) ), 404 );
		}
		return $form_id;
	}

	/**
	 * AJAX: add the form to the end of an existing page or post.
	 */
	public static function ajax_insert() {
		self::check();
		$form_id = self::request_form();
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in check().
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || ! array_key_exists( $post->post_type, self::post_types() ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot edit this page.', 'sabdah-contact-form' ) ), 403 );
		}
		$code    = self::embed_code( $post, $form_id );
		$content = rtrim( (string) $post->post_content );
		$content = ( '' === $content ? '' : $content . "\n\n" ) . $code;
		$result  = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}
		wp_send_json_success(
			array(
				'title'   => get_the_title( $post ),
				'editUrl' => get_edit_post_link( $post->ID, 'raw' ),
				'viewUrl' => get_permalink( $post ),
			)
		);
	}

	/**
	 * AJAX: create a draft page or post with the form.
	 */
	public static function ajax_create() {
		self::check();
		$form_id = self::request_form();
		$type    = self::request_type();
		$obj     = get_post_type_object( $type );
		if ( ! $obj || ! current_user_can( $obj->cap->create_posts ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot create this.', 'sabdah-contact-form' ) ), 403 );
		}
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in check().
		if ( '' === $title ) {
			wp_send_json_error( array( 'message' => __( 'Please type a title.', 'sabdah-contact-form' ) ), 400 );
		}
		$use_blocks = function_exists( 'use_block_editor_for_post_type' ) ? use_block_editor_for_post_type( $type ) : true;
		$code       = $use_blocks ? '<!-- wp:sabdah/form {"formId":' . $form_id . '} /-->' : '[sabdah_form id="' . $form_id . '"]';
		$id         = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $type,
					'post_status'  => 'draft',
					'post_title'   => $title,
					'post_content' => $code,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => $id->get_error_message() ), 500 );
		}
		wp_send_json_success(
			array(
				'id'      => $id,
				'editUrl' => get_edit_post_link( $id, 'raw' ),
			)
		);
	}
}
