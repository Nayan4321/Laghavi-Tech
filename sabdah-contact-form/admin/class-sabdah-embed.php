<?php
/**
 * Embed tools: the "Embed" button + modal (copy shortcode, add to a page, create a page)
 * and the "Add Form" button of the classic editor.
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
		return '<button type="button" class="' . esc_attr( $class ) . ' sabdah-embed-btn" data-sabdah-embed="' . esc_attr( $id ) . '" data-sabdah-title="' . esc_attr( $title ) . '" aria-haspopup="dialog"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span> ' . esc_html__( 'Embed', 'sabdah-contact-form' ) . '</button>';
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
							<div class="sabdah-embed__row">
								<code class="sabdah-embed__code" id="sabdah-embed-code"></code>
								<button type="button" class="sabdah-btn sabdah-btn--ghost" data-embed-action="copy"><span class="dashicons dashicons-clipboard" aria-hidden="true"></span><span class="sabdah-embed__copy-text"><?php esc_html_e( 'Copy', 'sabdah-contact-form' ); ?></span></button>
							</div>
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
