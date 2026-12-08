<?php
/**
 * Move posts: export posts to a file, import that file on another site (with find & replace, author
 * mapping, duplicate handling and image download), and find & replace in existing posts.
 *
 * Everything big runs in small batches from the browser, so no request can time out.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Transfer.
 */
class Lekhana_Transfer {

	const FORMAT  = 'lekhana-transfer';
	const VERSION = 1;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'lekhana_admin_pages', array( __CLASS__, 'pages' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Screen.
	 */
	public static function pages() {
		Lekhana_Admin::add_page( 'lekhana-transfer', __( 'Move posts', 'lekhana-blog-manager' ), __( 'Move posts', 'lekhana-blog-manager' ), '', array( __CLASS__, 'page' ), 70 );
	}

	/**
	 * Post types that can be moved.
	 *
	 * @return WP_Post_Type[]
	 */
	public static function types() {
		$types = get_post_types( array( 'show_ui' => true ), 'objects' );
		foreach ( array( 'attachment', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_font_family', 'wp_font_face', 'lekhana_template' ) as $skip ) {
			unset( $types[ $skip ] );
		}
		return $types;
	}

	/**
	 * Assets.
	 */
	public static function assets() {
		if ( ! Lekhana_Admin::is_screen( array( 'lekhana-transfer' ) ) ) {
			return;
		}
		wp_enqueue_style( 'lekhana-transfer', LEKHANA_URL . 'assets/css/transfer.css', array( 'lekhana-admin' ), lekhana_asset_version( 'assets/css/transfer.css' ) );
		wp_enqueue_script( 'lekhana-transfer', LEKHANA_URL . 'assets/js/transfer.js', array( 'lekhana-admin' ), lekhana_asset_version( 'assets/js/transfer.js' ), true );
		$users = array();
		foreach ( get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'fields'     => array( 'ID', 'display_name', 'user_login' ),
				'number'     => 500,
				'orderby'    => 'display_name',
			)
		) as $u ) {
			$users[] = array(
				'id'   => (int) $u->ID,
				'name' => $u->display_name . ' (' . $u->user_login . ')',
			);
		}
		wp_localize_script(
			'lekhana-transfer',
			'lekhanaTransfer',
			array(
				'host'    => (string) wp_parse_url( home_url(), PHP_URL_HOST ) . ( wp_parse_url( home_url(), PHP_URL_PORT ) ? ':' . wp_parse_url( home_url(), PHP_URL_PORT ) : '' ),
				'home'    => home_url(),
				'site'    => sanitize_title( get_bloginfo( 'name' ) ),
				'me'      => get_current_user_id(),
				'users'   => $users,
				'format'  => self::FORMAT,
				'i18n'    => array(
					'counting'     => __( 'Counting…', 'lekhana-blog-manager' ),
					/* translators: %s: number of posts. */
					'willExport'   => __( '%s posts will be exported.', 'lekhana-blog-manager' ),
					'nothing'      => __( 'No posts match. Change the filters.', 'lekhana-blog-manager' ),
					/* translators: 1: done, 2: total. */
					'progress'     => __( '%1$s of %2$s posts', 'lekhana-blog-manager' ),
					/* translators: %s: number of posts. */
					'exported'     => __( 'Exported %s posts. Your download has started.', 'lekhana-blog-manager' ),
					'badFile'      => __( 'This is not a Lekhana export file. Please choose the .json file you downloaded from "Move posts" on the other site.', 'lekhana-blog-manager' ),
					'readError'    => __( 'The file could not be read.', 'lekhana-blog-manager' ),
					'already'      => __( 'Already here', 'lekhana-blog-manager' ),
					'new'          => __( 'New', 'lekhana-blog-manager' ),
					'matched'      => __( 'Matched', 'lekhana-blog-manager' ),
					'meUser'       => __( 'Me', 'lekhana-blog-manager' ),
					/* translators: %s: number of posts. */
					'importBtn'    => __( 'Import %s posts', 'lekhana-blog-manager' ),
					/* translators: 1: created, 2: updated, 3: skipped, 4: failed. */
					'importDone'   => __( 'Done: %1$s created, %2$s updated, %3$s skipped, %4$s failed.', 'lekhana-blog-manager' ),
					'created'      => __( 'Created', 'lekhana-blog-manager' ),
					'updated'      => __( 'Updated', 'lekhana-blog-manager' ),
					'skipped'      => __( 'Skipped', 'lekhana-blog-manager' ),
					'failed'       => __( 'Failed', 'lekhana-blog-manager' ),
					'edit'         => __( 'Edit', 'lekhana-blog-manager' ),
					'view'         => __( 'View', 'lekhana-blog-manager' ),
					/* translators: %s: number of images. */
					'images'       => __( '%s images', 'lekhana-blog-manager' ),
					'find'         => __( 'Find', 'lekhana-blog-manager' ),
					'replaceWith'  => __( 'Replace with', 'lekhana-blog-manager' ),
					'remove'       => __( 'Remove', 'lekhana-blog-manager' ),
					'needFind'     => __( 'Type the text to find.', 'lekhana-blog-manager' ),
					'searching'    => __( 'Looking through your posts…', 'lekhana-blog-manager' ),
					/* translators: 1: matches, 2: posts. */
					'found'        => __( '%1$s matches in %2$s posts.', 'lekhana-blog-manager' ),
					'noMatches'    => __( 'No matches. Nothing would change.', 'lekhana-blog-manager' ),
					/* translators: %s: number of posts. */
					'replaceBtn'   => __( 'Replace in %s posts', 'lekhana-blog-manager' ),
					/* translators: 1: text found, 2: new text, 3: number of posts. */
					'confirmRep'   => __( 'Replace "%1$s" with "%2$s" in %3$s posts? Each post keeps a revision of its text.', 'lekhana-blog-manager' ),
					/* translators: %s: number of posts. */
					'replaced'     => __( 'Done. %s posts changed.', 'lekhana-blog-manager' ),
					'error'        => __( 'Something went wrong. Please try again.', 'lekhana-blog-manager' ),
					'pickOne'      => __( 'Pick at least one post.', 'lekhana-blog-manager' ),
					'noResults'    => __( 'No posts found.', 'lekhana-blog-manager' ),
					'add'          => __( 'Add', 'lekhana-blog-manager' ),
					'title'        => __( 'Title', 'lekhana-blog-manager' ),
					'content'      => __( 'Content', 'lekhana-blog-manager' ),
					'excerpt'      => __( 'Excerpt', 'lekhana-blog-manager' ),
					'meta'         => __( 'Custom fields', 'lekhana-blog-manager' ),
					'comments'     => __( 'Comments', 'lekhana-blog-manager' ),
					'more'         => __( '…and more', 'lekhana-blog-manager' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Screen                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Move posts screen.
	 */
	public static function page() {
		$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'export'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a tab.
		$tabs  = array(
			'export'  => __( 'Export', 'lekhana-blog-manager' ),
			'import'  => __( 'Import', 'lekhana-blog-manager' ),
			'replace' => __( 'Replace in existing posts', 'lekhana-blog-manager' ),
		);
		$tab   = isset( $tabs[ $tab ] ) ? $tab : 'export';
		$types = self::types();
		?>
		<div class="wrap lekhana-wrap lekhana-transfer">
			<?php Lekhana_Admin::header( __( 'Move posts', 'lekhana-blog-manager' ), __( 'Copy posts to another website, change words and links on the way, or find and replace in your posts.', 'lekhana-blog-manager' ) ); ?>
			<nav class="lekhana-tabs">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-transfer&tab=' . $k ) ); ?>" class="<?php echo $k === $tab ? 'is-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			if ( 'export' === $tab ) {
				if ( current_user_can( 'export' ) ) {
					self::export_tab( $types );
				} else {
					self::no_access();
				}
			} elseif ( 'import' === $tab ) {
				if ( current_user_can( 'import' ) ) {
					self::import_tab();
				} else {
					self::no_access();
				}
			} else {
				self::replace_tab( $types );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Message for users who may not use a tab.
	 */
	private static function no_access() {
		echo '<div class="lekhana-card lekhana-empty"><span class="dashicons dashicons-lock" aria-hidden="true"></span><p>' . esc_html__( 'Only site administrators can do this.', 'lekhana-blog-manager' ) . '</p></div>';
	}

	/**
	 * Post type + status + category filters (shared by export and replace).
	 *
	 * @param WP_Post_Type[] $types Types.
	 * @param string         $id    Prefix for ids.
	 */
	private static function filters( $types, $id ) {
		$lekhana    = Lekhana_Settings::post_types();
		$statuses = array(
			'publish' => __( 'Published', 'lekhana-blog-manager' ),
			'draft'   => __( 'Draft', 'lekhana-blog-manager' ),
			'pending' => __( 'Pending review', 'lekhana-blog-manager' ),
			'future'  => __( 'Scheduled', 'lekhana-blog-manager' ),
			'private' => __( 'Private', 'lekhana-blog-manager' ),
		);
		?>
		<div class="lekhana-field">
			<span class="lekhana-label"><?php esc_html_e( 'Post types', 'lekhana-blog-manager' ); ?></span>
			<div class="lekhana-checks" data-f="types">
				<?php foreach ( $types as $t ) : ?>
					<label><input type="checkbox" value="<?php echo esc_attr( $t->name ); ?>" <?php checked( in_array( $t->name, $lekhana, true ) ); ?> /> <?php echo esc_html( $t->labels->name ); ?></label>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="lekhana-field">
			<span class="lekhana-label"><?php esc_html_e( 'Status', 'lekhana-blog-manager' ); ?></span>
			<div class="lekhana-checks" data-f="statuses">
				<?php foreach ( $statuses as $k => $label ) : ?>
					<label><input type="checkbox" value="<?php echo esc_attr( $k ); ?>" <?php checked( 'publish' === $k ); ?> /> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="lekhana-field">
			<label class="lekhana-label" for="<?php echo esc_attr( $id ); ?>-cat"><?php esc_html_e( 'Category', 'lekhana-blog-manager' ); ?></label>
			<div>
				<?php
				wp_dropdown_categories(
					array(
						'show_option_all' => __( 'All categories', 'lekhana-blog-manager' ),
						'id'              => $id . '-cat',
						'name'            => '',
						'class'           => 'lekhana-f-cat',
						'hide_empty'      => false,
						'hierarchical'    => true,
					)
				);
				?>
			</div>
		</div>
		<div class="lekhana-field">
			<span class="lekhana-label"><?php esc_html_e( 'Published between', 'lekhana-blog-manager' ); ?></span>
			<div class="lekhana-row">
				<input type="date" class="lekhana-f-from" aria-label="<?php esc_attr_e( 'From', 'lekhana-blog-manager' ); ?>" />
				<span><?php esc_html_e( 'and', 'lekhana-blog-manager' ); ?></span>
				<input type="date" class="lekhana-f-to" aria-label="<?php esc_attr_e( 'To', 'lekhana-blog-manager' ); ?>" />
				<span class="lekhana-help"><?php esc_html_e( 'Leave empty for any date.', 'lekhana-blog-manager' ); ?></span>
			</div>
		</div>
		<?php
	}

	/**
	 * Export tab.
	 *
	 * @param WP_Post_Type[] $types Types.
	 */
	private static function export_tab( $types ) {
		?>
		<div id="lekhana-export" class="lekhana-tpanel">
			<div class="lekhana-card">
				<h2><?php esc_html_e( '1. Which posts?', 'lekhana-blog-manager' ); ?></h2>
				<div class="lekhana-seg-pick" role="radiogroup">
					<label><input type="radio" name="lekhana-exmode" value="filter" checked /> <span><?php esc_html_e( 'Posts that match filters', 'lekhana-blog-manager' ); ?></span></label>
					<label><input type="radio" name="lekhana-exmode" value="pick" /> <span><?php esc_html_e( 'Posts I pick by hand', 'lekhana-blog-manager' ); ?></span></label>
				</div>
				<div class="lekhana-exfilters"><?php self::filters( $types, 'lekhana-ex' ); ?></div>
				<div class="lekhana-expick" hidden>
					<div class="lekhana-row">
						<input type="search" class="regular-text lekhana-pick-q" placeholder="<?php esc_attr_e( 'Search posts by title…', 'lekhana-blog-manager' ); ?>" aria-label="<?php esc_attr_e( 'Search posts', 'lekhana-blog-manager' ); ?>" />
					</div>
					<div class="lekhana-pick-cols">
						<div><h3><?php esc_html_e( 'Results', 'lekhana-blog-manager' ); ?></h3><ul class="lekhana-pick-results"></ul></div>
						<div><h3><?php esc_html_e( 'Picked', 'lekhana-blog-manager' ); ?> <span class="lekhana-pick-n">0</span></h3><ul class="lekhana-pick-chosen"></ul></div>
					</div>
				</div>
				<p class="lekhana-excount lekhana-muted" aria-live="polite"></p>
			</div>
			<div class="lekhana-card">
				<h2><?php esc_html_e( '2. What to include', 'lekhana-blog-manager' ); ?></h2>
				<div class="lekhana-checks lekhana-checks--col">
					<label><input type="checkbox" class="lekhana-ex-meta" checked /> <?php esc_html_e( 'Custom fields (SEO titles and descriptions, and fields from other plugins)', 'lekhana-blog-manager' ); ?></label>
					<label><input type="checkbox" class="lekhana-ex-layout" checked /> <?php esc_html_e( 'Lekhana layout and fact-check date of each post', 'lekhana-blog-manager' ); ?></label>
					<label><input type="checkbox" class="lekhana-ex-comments" /> <?php esc_html_e( 'Comments', 'lekhana-blog-manager' ); ?></label>
				</div>
				<p class="lekhana-help"><?php esc_html_e( 'Always included: title, text, excerpt, address (slug), dates, status, author, categories, tags and other taxonomies, the featured image and the images in the text (as addresses, so the other site can download them).', 'lekhana-blog-manager' ); ?></p>
			</div>
			<div class="lekhana-card lekhana-actions">
				<button type="button" class="button button-primary button-hero lekhana-ex-go"><span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e( 'Download export file', 'lekhana-blog-manager' ); ?></button>
				<div class="lekhana-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><span class="lekhana-muted lekhana-progress__text"></span></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Import tab.
	 */
	private static function import_tab() {
		$users = get_users(
			array(
				'capability' => array( 'edit_posts' ),
				'number'     => 500,
				'orderby'    => 'display_name',
			)
		);
		?>
		<div id="lekhana-import" class="lekhana-tpanel">
			<div class="lekhana-card lekhana-drop">
				<h2><?php esc_html_e( '1. Choose the export file', 'lekhana-blog-manager' ); ?></h2>
				<label class="lekhana-dropzone">
					<span class="dashicons dashicons-upload" aria-hidden="true"></span>
					<strong><?php esc_html_e( 'Choose a file or drop it here', 'lekhana-blog-manager' ); ?></strong>
					<span class="lekhana-muted"><?php esc_html_e( 'The .json file from "Move posts → Export" on the other site', 'lekhana-blog-manager' ); ?></span>
					<input type="file" accept=".json,application/json" class="lekhana-im-file" />
				</label>
				<p class="lekhana-im-summary" aria-live="polite"></p>
			</div>

			<div class="lekhana-im-steps" hidden>
				<div class="lekhana-card lekhana-card--flush">
					<div class="lekhana-card__head"><h2 class="lekhana-card__title"><?php esc_html_e( '2. Check the posts', 'lekhana-blog-manager' ); ?></h2><span class="lekhana-muted lekhana-im-selected"></span></div>
					<div class="lekhana-im-tablewrap">
						<table class="lekhana-table lekhana-im-table">
							<thead><tr>
								<th><input type="checkbox" class="lekhana-im-all" checked aria-label="<?php esc_attr_e( 'Select all', 'lekhana-blog-manager' ); ?>" /></th>
								<th><?php esc_html_e( 'Post', 'lekhana-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'Type', 'lekhana-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'Status', 'lekhana-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'Date', 'lekhana-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'Author', 'lekhana-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'Images', 'lekhana-blog-manager' ); ?></th>
								<th><?php esc_html_e( 'On this site', 'lekhana-blog-manager' ); ?></th>
							</tr></thead>
							<tbody></tbody>
						</table>
					</div>
				</div>

				<div class="lekhana-card">
					<h2><?php esc_html_e( '3. Change words and links', 'lekhana-blog-manager' ); ?></h2>
					<p class="lekhana-help"><?php esc_html_e( 'Each pair is replaced in titles, text, excerpts, custom fields and comments, for example the old domain with the new one, or the old company name with the new one. Saved data inside custom fields is changed safely.', 'lekhana-blog-manager' ); ?></p>
					<div class="lekhana-reps"></div>
					<div class="lekhana-row">
						<button type="button" class="button lekhana-rep-add"><?php esc_html_e( 'Add a pair', 'lekhana-blog-manager' ); ?></button>
						<label><input type="checkbox" class="lekhana-im-case" checked /> <?php esc_html_e( 'Match upper and lower case exactly', 'lekhana-blog-manager' ); ?></label>
					</div>
				</div>

				<div class="lekhana-card">
					<h2><?php esc_html_e( '4. Authors', 'lekhana-blog-manager' ); ?></h2>
					<p class="lekhana-help"><?php esc_html_e( 'Authors are matched by email address or username. Choose who gets the posts of authors who are not on this site.', 'lekhana-blog-manager' ); ?></p>
					<table class="lekhana-table lekhana-im-authors"><thead><tr><th><?php esc_html_e( 'Author on the other site', 'lekhana-blog-manager' ); ?></th><th><?php esc_html_e( 'Posts', 'lekhana-blog-manager' ); ?></th><th><?php esc_html_e( 'Author here', 'lekhana-blog-manager' ); ?></th></tr></thead><tbody></tbody></table>
					<select class="lekhana-user-tpl" hidden aria-hidden="true">
						<?php foreach ( $users as $u ) : ?>
							<option value="<?php echo esc_attr( $u->ID ); ?>"><?php echo esc_html( $u->display_name . ' (' . $u->user_login . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="lekhana-card">
					<h2><?php esc_html_e( '5. Options', 'lekhana-blog-manager' ); ?></h2>
					<div class="lekhana-field">
						<span class="lekhana-label"><?php esc_html_e( 'When a post with the same address (slug) is already here', 'lekhana-blog-manager' ); ?></span>
						<div class="lekhana-checks lekhana-checks--col">
							<label><input type="radio" name="lekhana-dup" value="skip" checked /> <?php esc_html_e( 'Skip it', 'lekhana-blog-manager' ); ?></label>
							<label><input type="radio" name="lekhana-dup" value="update" /> <?php esc_html_e( 'Update the existing post', 'lekhana-blog-manager' ); ?></label>
							<label><input type="radio" name="lekhana-dup" value="new" /> <?php esc_html_e( 'Import as a new post (gets a new address like "-2")', 'lekhana-blog-manager' ); ?></label>
						</div>
					</div>
					<div class="lekhana-field">
						<span class="lekhana-label"><?php esc_html_e( 'Images', 'lekhana-blog-manager' ); ?></span>
						<div class="lekhana-checks lekhana-checks--col">
							<label><input type="checkbox" class="lekhana-im-images" checked /> <?php esc_html_e( 'Download images into the Media Library and use their new addresses', 'lekhana-blog-manager' ); ?></label>
							<span class="lekhana-help"><?php esc_html_e( 'The other site must be online. Images already downloaded before are reused.', 'lekhana-blog-manager' ); ?></span>
						</div>
					</div>
					<div class="lekhana-field">
						<span class="lekhana-label"><?php esc_html_e( 'Dates', 'lekhana-blog-manager' ); ?></span>
						<div class="lekhana-checks lekhana-checks--col">
							<label><input type="radio" name="lekhana-dates" value="keep" checked /> <?php esc_html_e( 'Keep the original dates', 'lekhana-blog-manager' ); ?></label>
							<label><input type="radio" name="lekhana-dates" value="now" /> <?php esc_html_e( 'Use today', 'lekhana-blog-manager' ); ?></label>
						</div>
					</div>
					<div class="lekhana-field">
						<label class="lekhana-label" for="lekhana-im-status"><?php esc_html_e( 'Status', 'lekhana-blog-manager' ); ?></label>
						<div>
							<select id="lekhana-im-status" class="lekhana-im-status">
								<option value="keep"><?php esc_html_e( 'Keep the original status', 'lekhana-blog-manager' ); ?></option>
								<option value="draft"><?php esc_html_e( 'Make them all drafts', 'lekhana-blog-manager' ); ?></option>
								<option value="pending"><?php esc_html_e( 'Pending review', 'lekhana-blog-manager' ); ?></option>
								<option value="publish"><?php esc_html_e( 'Publish them all', 'lekhana-blog-manager' ); ?></option>
							</select>
						</div>
					</div>
					<div class="lekhana-field lekhana-im-commentsrow" hidden>
						<span class="lekhana-label"><?php esc_html_e( 'Comments', 'lekhana-blog-manager' ); ?></span>
						<label><input type="checkbox" class="lekhana-im-comments" checked /> <?php esc_html_e( 'Import the comments in the file', 'lekhana-blog-manager' ); ?></label>
					</div>
				</div>

				<div class="lekhana-card lekhana-actions">
					<button type="button" class="button button-primary button-hero lekhana-im-go"></button>
					<div class="lekhana-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><span class="lekhana-muted lekhana-progress__text"></span></div>
				</div>
			</div>

			<div class="lekhana-card lekhana-card--flush lekhana-im-report" hidden>
				<div class="lekhana-card__head"><h2 class="lekhana-card__title"><?php esc_html_e( 'Import report', 'lekhana-blog-manager' ); ?></h2><span class="lekhana-im-report-sum"></span></div>
				<table class="lekhana-table"><thead><tr><th><?php esc_html_e( 'Post', 'lekhana-blog-manager' ); ?></th><th><?php esc_html_e( 'Result', 'lekhana-blog-manager' ); ?></th><th><?php esc_html_e( 'Images', 'lekhana-blog-manager' ); ?></th><th><?php esc_html_e( 'Notes', 'lekhana-blog-manager' ); ?></th></tr></thead><tbody></tbody></table>
			</div>
		</div>
		<?php
	}

	/**
	 * Replace tab.
	 *
	 * @param WP_Post_Type[] $types Types.
	 */
	private static function replace_tab( $types ) {
		?>
		<div id="lekhana-replace" class="lekhana-tpanel">
			<div class="lekhana-card">
				<h2><?php esc_html_e( 'Find and replace', 'lekhana-blog-manager' ); ?></h2>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lekhana-rp-find"><?php esc_html_e( 'Find', 'lekhana-blog-manager' ); ?></label>
					<div><input type="text" id="lekhana-rp-find" class="large-text lekhana-rp-find" placeholder="<?php esc_attr_e( 'for example http://old-domain.com or Old Company Ltd', 'lekhana-blog-manager' ); ?>" /></div>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lekhana-rp-with"><?php esc_html_e( 'Replace with', 'lekhana-blog-manager' ); ?></label>
					<div><input type="text" id="lekhana-rp-with" class="large-text lekhana-rp-with" /></div>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Look in', 'lekhana-blog-manager' ); ?></span>
					<div class="lekhana-checks" data-f="fields">
						<label><input type="checkbox" value="title" checked /> <?php esc_html_e( 'Titles', 'lekhana-blog-manager' ); ?></label>
						<label><input type="checkbox" value="content" checked /> <?php esc_html_e( 'Text', 'lekhana-blog-manager' ); ?></label>
						<label><input type="checkbox" value="excerpt" checked /> <?php esc_html_e( 'Excerpts', 'lekhana-blog-manager' ); ?></label>
						<label><input type="checkbox" value="meta" /> <?php esc_html_e( 'Custom fields', 'lekhana-blog-manager' ); ?></label>
					</div>
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'Case', 'lekhana-blog-manager' ); ?></span>
					<label><input type="checkbox" class="lekhana-rp-case" checked /> <?php esc_html_e( 'Match upper and lower case exactly', 'lekhana-blog-manager' ); ?></label>
				</div>
				<?php self::filters( $types, 'lekhana-rp' ); ?>
			</div>
			<div class="lekhana-card lekhana-actions">
				<div class="lekhana-row">
					<button type="button" class="button button-hero lekhana-rp-preview"><?php esc_html_e( 'Preview (changes nothing)', 'lekhana-blog-manager' ); ?></button>
					<button type="button" class="button button-primary button-hero lekhana-rp-go" hidden></button>
				</div>
				<div class="lekhana-progress" hidden><div class="lekhana-bar"><span style="width:0"></span></div><span class="lekhana-muted lekhana-progress__text"></span></div>
			</div>
			<div class="lekhana-card lekhana-card--flush lekhana-rp-result" hidden>
				<div class="lekhana-card__head"><h2 class="lekhana-card__title"><?php esc_html_e( 'Matches', 'lekhana-blog-manager' ); ?></h2><span class="lekhana-rp-sum"></span></div>
				<table class="lekhana-table"><thead><tr><th><?php esc_html_e( 'Post', 'lekhana-blog-manager' ); ?></th><th><?php esc_html_e( 'Matches', 'lekhana-blog-manager' ); ?></th><th><?php esc_html_e( 'Where', 'lekhana-blog-manager' ); ?></th></tr></thead><tbody></tbody></table>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* REST                                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Routes under lekhana/v1/transfer.
	 */
	public static function routes() {
		$export = static function () {
			return current_user_can( 'export' );
		};
		$import = static function () {
			return current_user_can( 'import' );
		};
		$edit   = static function () {
			return current_user_can( Lekhana_Admin::cap() );
		};
		$routes = array(
			'count'   => array( 'POST', $export, 'rest_count' ),
			'search'  => array( 'GET', $export, 'rest_search' ),
			'export'  => array( 'POST', $export, 'rest_export' ),
			'check'   => array( 'POST', $import, 'rest_check' ),
			'import'  => array( 'POST', $import, 'rest_import' ),
			'replace' => array( 'POST', $edit, 'rest_replace' ),
		);
		foreach ( $routes as $path => $r ) {
			register_rest_route(
				'lekhana/v1',
				'/transfer/' . $path,
				array(
					'methods'             => $r[0],
					'permission_callback' => $r[1],
					'callback'            => array( __CLASS__, $r[2] ),
				)
			);
		}
	}

	/**
	 * Post types allowed from a request (only types the user can edit).
	 *
	 * @param mixed $in Types.
	 * @return string[]
	 */
	private static function clean_types( $in ) {
		$all = array_keys( self::types() );
		$out = array();
		foreach ( (array) $in as $t ) {
			$t   = sanitize_key( $t );
			$obj = get_post_type_object( $t );
			if ( in_array( $t, $all, true ) && $obj && current_user_can( $obj->cap->edit_posts ) ) {
				$out[] = $t;
			}
		}
		return $out;
	}

	/**
	 * Statuses allowed from a request.
	 *
	 * @param mixed $in Statuses.
	 * @return string[]
	 */
	private static function clean_statuses( $in ) {
		$ok = array_merge( array( 'publish', 'draft', 'pending', 'future', 'private' ), class_exists( 'Lekhana_Statuses' ) && method_exists( 'Lekhana_Statuses', 'all' ) ? array_keys( (array) Lekhana_Statuses::all() ) : array() );
		$s  = array_values( array_intersect( array_map( 'sanitize_key', (array) $in ), $ok ) );
		return $s ? $s : array( 'publish' );
	}

	/**
	 * WP_Query args from export filters.
	 *
	 * @param array $f Filters: mode, ids, types, statuses, cat, from, to.
	 * @return array
	 */
	private static function query_args( $f ) {
		$args = array(
			'posts_per_page'         => 20,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
			'update_post_meta_cache' => false,
		);
		if ( isset( $f['mode'] ) && 'pick' === $f['mode'] ) {
			$ids                  = array_filter( array_map( 'absint', isset( $f['ids'] ) ? (array) $f['ids'] : array() ) );
			$args['post__in']     = $ids ? $ids : array( 0 );
			$args['post_type']    = 'any';
			$args['post_status']  = 'any';
			return $args;
		}
		$types               = self::clean_types( isset( $f['types'] ) ? $f['types'] : array() );
		$args['post_type']   = $types ? $types : array( 'post' );
		$args['post_status'] = self::clean_statuses( isset( $f['statuses'] ) ? $f['statuses'] : array() );
		if ( ! empty( $f['cat'] ) ) {
			$args['cat'] = absint( $f['cat'] );
		}
		$date = array( 'inclusive' => true );
		foreach ( array( 'from' => 'after', 'to' => 'before' ) as $k => $w ) {
			if ( ! empty( $f[ $k ] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $f[ $k ] ) ) {
				$date[ $w ] = $f[ $k ];
			}
		}
		if ( count( $date ) > 1 ) {
			$args['date_query'] = array( $date );
		}
		return $args;
	}

	/**
	 * POST transfer/count {filters}.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_count( $r ) {
		$args                   = self::query_args( (array) $r->get_param( 'filters' ) );
		$args['posts_per_page'] = 1;
		$q                      = new WP_Query( $args );
		return array( 'total' => (int) $q->found_posts );
	}

	/**
	 * GET transfer/search?q=.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_search( $r ) {
		$q   = new WP_Query(
			array(
				'post_type'      => array_keys( self::types() ),
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				's'              => sanitize_text_field( (string) $r->get_param( 'q' ) ),
				'posts_per_page' => 30,
				'no_found_rows'  => true,
			)
		);
		$out = array();
		foreach ( $q->posts as $p ) {
			if ( current_user_can( 'edit_post', $p->ID ) ) {
				$out[] = array(
					'id'     => $p->ID,
					'title'  => get_the_title( $p ) ? get_the_title( $p ) : __( '(no title)', 'lekhana-blog-manager' ),
					'type'   => get_post_type_object( $p->post_type ) ? get_post_type_object( $p->post_type )->labels->singular_name : $p->post_type,
					'status' => $p->post_status,
					'date'   => get_the_date( '', $p ),
				);
			}
		}
		return array( 'posts' => $out );
	}

	/* ------------------------------------------------------------------ */
	/* Export                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Meta keys never exported.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	private static function skip_meta( $key ) {
		$skip = array( '_edit_lock', '_edit_last', '_thumbnail_id', '_wp_old_slug', '_wp_old_date', '_encloseme', '_pingme', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug', '_wp_page_template', '_lekhana_imported_from' );
		if ( in_array( $key, $skip, true ) || 0 === strpos( $key, '_lekhana_fresh' ) || 0 === strpos( $key, '_lekhana_layout_prev_' ) || 0 === strpos( $key, '_oembed_' ) ) {
			return true;
		}
		/**
		 * Skip a custom field in exports.
		 *
		 * @param bool   $skip Skip it.
		 * @param string $key  Meta key.
		 */
		return (bool) apply_filters( 'lekhana_transfer_skip_meta', false, $key );
	}

	/**
	 * Data of an image attachment.
	 *
	 * @param int $id Attachment.
	 * @return array|null
	 */
	private static function attachment( $id ) {
		$a = get_post( $id );
		if ( ! $a || 'attachment' !== $a->post_type ) {
			return null;
		}
		return array(
			'id'          => (int) $id,
			'url'         => wp_get_attachment_url( $id ),
			'alt'         => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'caption'     => $a->post_excerpt,
			'title'       => $a->post_title,
			'description' => $a->post_content,
		);
	}

	/**
	 * Images used in content.
	 *
	 * @param string $html Content.
	 * @return array[] { url, alt, caption, title, id, variants[] }
	 */
	private static function content_images( $html ) {
		$out = array();
		if ( ! preg_match_all( '/<img\b[^>]*>/i', (string) $html, $m ) ) {
			return $out;
		}
		foreach ( $m[0] as $tag ) {
			if ( ! preg_match( '/\bsrc\s*=\s*(["\'])(.*?)\1/i', $tag, $src ) ) {
				continue;
			}
			$src = html_entity_decode( $src[2], ENT_QUOTES, 'UTF-8' );
			if ( 0 === strpos( $src, 'data:' ) ) {
				continue;
			}
			if ( 0 === strpos( $src, '/' ) && 0 !== strpos( $src, '//' ) ) {
				$src = home_url( $src );
			}
			$id = 0;
			if ( preg_match( '/wp-image-(\d+)/', $tag, $c ) ) {
				$id = (int) $c[1];
			}
			if ( ! $id ) {
				$id = attachment_url_to_postid( preg_replace( '/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $src ) );
			}
			$data = $id ? self::attachment( $id ) : null;
			if ( ! $data ) {
				$alt  = preg_match( '/\balt\s*=\s*(["\'])(.*?)\1/i', $tag, $am ) ? html_entity_decode( $am[2], ENT_QUOTES, 'UTF-8' ) : '';
				$data = array(
					'id'          => 0,
					'url'         => $src,
					'alt'         => $alt,
					'caption'     => '',
					'title'       => '',
					'description' => '',
				);
			}
			$key = $data['url'];
			if ( ! isset( $out[ $key ] ) ) {
				$data['variants'] = array();
				$out[ $key ]      = $data;
			}
			if ( ! in_array( $src, $out[ $key ]['variants'], true ) ) {
				$out[ $key ]['variants'][] = $src;
			}
		}
		return array_values( $out );
	}

	/**
	 * One post as export data.
	 *
	 * @param WP_Post $p    Post.
	 * @param array   $opts meta, layout, comments.
	 * @return array
	 */
	public static function export_post( $p, $opts ) {
		global $wpdb;
		$author = get_userdata( (int) $p->post_author );
		$terms  = array();
		foreach ( get_object_taxonomies( $p->post_type ) as $tax ) {
			$list = get_the_terms( $p, $tax );
			if ( ! $list || is_wp_error( $list ) ) {
				continue;
			}
			foreach ( $list as $t ) {
				$parents = array();
				foreach ( array_reverse( get_ancestors( $t->term_id, $tax, 'taxonomy' ) ) as $pid ) {
					$pt = get_term( $pid, $tax );
					if ( $pt && ! is_wp_error( $pt ) ) {
						$parents[] = array(
							'name' => $pt->name,
							'slug' => $pt->slug,
						);
					}
				}
				$terms[ $tax ][] = array(
					'name'        => $t->name,
					'slug'        => $t->slug,
					'description' => $t->description,
					'parents'     => $parents,
				);
			}
		}
		$meta = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Raw values are needed so saved data (serialized) moves exactly.
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id", $p->ID ) ) as $row ) {
			if ( self::skip_meta( $row->meta_key ) ) {
				continue;
			}
			$is_lekhana = in_array( $row->meta_key, array( '_lekhana_layout', '_lekhana_fact_checked' ), true );
			if ( ( $is_lekhana && empty( $opts['layout'] ) ) || ( ! $is_lekhana && empty( $opts['meta'] ) ) ) {
				continue;
			}
			$meta[] = array( $row->meta_key, $row->meta_value );
		}
		$thumb = get_post_thumbnail_id( $p );
		$out   = array(
			'id'             => (int) $p->ID,
			'type'           => $p->post_type,
			'title'          => $p->post_title,
			'content'        => $p->post_content,
			'excerpt'        => $p->post_excerpt,
			'slug'           => $p->post_name,
			'status'         => $p->post_status,
			'date'           => $p->post_date,
			'date_gmt'       => $p->post_date_gmt,
			'modified_gmt'   => $p->post_modified_gmt,
			'comment_status' => $p->comment_status,
			'ping_status'    => $p->ping_status,
			'menu_order'     => (int) $p->menu_order,
			'parent'         => $p->post_parent ? (string) get_post_field( 'post_name', $p->post_parent ) : '',
			'sticky'         => is_sticky( $p->ID ),
			'link'           => get_permalink( $p ),
			'author'         => array(
				'login' => $author ? $author->user_login : '',
				'email' => $author ? $author->user_email : '',
				'name'  => $author ? $author->display_name : '',
			),
			'terms'          => $terms,
			'meta'           => $meta,
			'featured'       => $thumb ? self::attachment( $thumb ) : null,
			'images'         => self::content_images( $p->post_content ),
		);
		if ( ! empty( $opts['comments'] ) ) {
			$out['comments'] = array();
			foreach ( get_comments(
				array(
					'post_id' => $p->ID,
					'status'  => 'all',
					'orderby' => 'comment_ID',
					'order'   => 'ASC',
				)
			) as $c ) {
				$out['comments'][] = array(
					'id'       => (int) $c->comment_ID,
					'parent'   => (int) $c->comment_parent,
					'author'   => $c->comment_author,
					'email'    => $c->comment_author_email,
					'url'      => $c->comment_author_url,
					'date'     => $c->comment_date,
					'date_gmt' => $c->comment_date_gmt,
					'content'  => $c->comment_content,
					'approved' => $c->comment_approved,
					'type'     => $c->comment_type,
				);
			}
		}
		/**
		 * One post in an export file.
		 *
		 * @param array   $out  Data.
		 * @param WP_Post $p    Post.
		 * @param array   $opts Options.
		 */
		return (array) apply_filters( 'lekhana_transfer_export_post', $out, $p, $opts );
	}

	/**
	 * POST transfer/export {filters, options, offset} – one batch of 20 posts.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_export( $r ) {
		$args           = self::query_args( (array) $r->get_param( 'filters' ) );
		$args['offset'] = absint( $r->get_param( 'offset' ) );
		$opts           = (array) $r->get_param( 'options' );
		$opts           = array(
			'meta'     => ! empty( $opts['meta'] ),
			'layout'   => ! empty( $opts['layout'] ),
			'comments' => ! empty( $opts['comments'] ),
		);
		$q              = new WP_Query( $args );
		$posts          = array();
		foreach ( $q->posts as $id ) {
			$p = get_post( $id );
			if ( $p && current_user_can( 'edit_post', $p->ID ) && ! in_array( $p->post_type, array( 'attachment', 'revision' ), true ) ) {
				$posts[] = self::export_post( $p, $opts );
			}
		}
		$done = $args['offset'] + count( $q->posts );
		$out  = array(
			'posts' => $posts,
			'done'  => $done,
			'total' => (int) $q->found_posts,
			'next'  => $done < (int) $q->found_posts && $q->posts ? $done : null,
		);
		if ( 0 === $args['offset'] ) {
			$out['header'] = array(
				'format'  => self::FORMAT,
				'version' => self::VERSION,
				'created' => gmdate( 'c' ),
				'plugin'  => 'Lekhana Blog Manager ' . LEKHANA_VERSION,
				'site'    => array(
					'name'    => get_bloginfo( 'name' ),
					'url'     => home_url(),
					'uploads' => wp_get_upload_dir()['baseurl'],
					'charset' => get_bloginfo( 'charset' ),
				),
				'options' => $opts,
			);
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Import                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Find a user for an author of the other site.
	 *
	 * @param array $a login, email.
	 * @return WP_User|false
	 */
	private static function match_user( $a ) {
		$u = ! empty( $a['email'] ) ? get_user_by( 'email', sanitize_email( $a['email'] ) ) : false;
		if ( ! $u && ! empty( $a['login'] ) ) {
			$u = get_user_by( 'login', sanitize_user( $a['login'] ) );
		}
		return $u;
	}

	/**
	 * Existing post with the same slug and type (not in the trash).
	 *
	 * @param string $slug Slug.
	 * @param string $type Type.
	 * @return int
	 */
	private static function existing( $slug, $type ) {
		if ( '' === $slug ) {
			return 0;
		}
		$q = get_posts(
			array(
				'name'             => $slug,
				'post_type'        => $type,
				'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
			)
		);
		return $q ? (int) $q[0] : 0;
	}

	/**
	 * POST transfer/check {posts: [{slug,type}], authors: [{login,email}]} – duplicates and author matches.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_check( $r ) {
		$posts   = array();
		$authors = array();
		foreach ( (array) $r->get_param( 'posts' ) as $i => $p ) {
			$slug    = sanitize_title( isset( $p['slug'] ) ? $p['slug'] : '' );
			$type    = sanitize_key( isset( $p['type'] ) ? $p['type'] : 'post' );
			$id      = post_type_exists( $type ) ? self::existing( $slug, $type ) : 0;
			$posts[] = array(
				'i'           => $i,
				'exists'      => $id,
				'title'       => $id ? get_the_title( $id ) : '',
				'edit'        => $id ? get_edit_post_link( $id, 'raw' ) : '',
				'type_exists' => post_type_exists( $type ),
			);
		}
		foreach ( (array) $r->get_param( 'authors' ) as $a ) {
			$u         = self::match_user( (array) $a );
			$authors[] = array(
				'login' => isset( $a['login'] ) ? (string) $a['login'] : '',
				'user'  => $u ? (int) $u->ID : 0,
				'name'  => $u ? $u->display_name : '',
			);
		}
		return array(
			'posts'   => $posts,
			'authors' => $authors,
		);
	}

	/**
	 * Replacement pairs from a request.
	 *
	 * @param mixed $in [[from, to], …].
	 * @return array[]
	 */
	private static function clean_pairs( $in ) {
		$out = array();
		foreach ( (array) $in as $pair ) {
			$pair = array_values( (array) $pair );
			$from = isset( $pair[0] ) ? (string) $pair[0] : '';
			if ( '' === $from ) {
				continue;
			}
			$out[] = array( $from, isset( $pair[1] ) ? (string) $pair[1] : '' );
		}
		return $out;
	}

	/**
	 * Replace in a plain string (also the JSON form "http:\/\/…" of texts with slashes).
	 *
	 * @param string $s     Text.
	 * @param array  $pairs Pairs.
	 * @param bool   $case  Case-sensitive.
	 * @param int    $count Number of replacements (added to).
	 * @return string
	 */
	public static function replace_string( $s, $pairs, $case, &$count = 0 ) {
		foreach ( $pairs as $p ) {
			$n = 0;
			$s = $case ? str_replace( $p[0], $p[1], $s, $n ) : str_ireplace( $p[0], $p[1], $s, $n );
			$count += $n;
			if ( false !== strpos( $p[0], '/' ) && false !== strpos( $s, '\\/' ) ) {
				$from = str_replace( '/', '\\/', $p[0] );
				$to   = str_replace( '/', '\\/', $p[1] );
				$s    = $case ? str_replace( $from, $to, $s, $n ) : str_ireplace( $from, $to, $s, $n );
				$count += $n;
			}
		}
		return $s;
	}

	/**
	 * Replace inside any value: strings, arrays, objects and serialized strings (unserialized, changed and
	 * serialized again so string lengths stay right). Objects of unknown classes are left alone.
	 *
	 * @param mixed $v     Value.
	 * @param array $pairs Pairs.
	 * @param bool  $case  Case-sensitive.
	 * @param int   $count Number of replacements (added to).
	 * @return mixed
	 */
	public static function replace_deep( $v, $pairs, $case, &$count = 0 ) {
		if ( ! $pairs ) {
			return $v;
		}
		if ( is_string( $v ) ) {
			if ( is_serialized( $v ) ) {
				$u = @unserialize( trim( $v ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- Safe: no classes allowed; broken data falls back to plain text.
				if ( false !== $u || 'b:0;' === trim( $v ) ) {
					$before = $count;
					$u      = self::replace_deep( $u, $pairs, $case, $count );
					return $count > $before ? serialize( $u ) : $v; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Put the changed data back in the same form.
				}
			}
			return self::replace_string( $v, $pairs, $case, $count );
		}
		if ( is_array( $v ) ) {
			foreach ( $v as $k => $item ) {
				$v[ $k ] = self::replace_deep( $item, $pairs, $case, $count );
			}
			return $v;
		}
		if ( is_object( $v ) && ! ( $v instanceof __PHP_Incomplete_Class ) ) {
			foreach ( get_object_vars( $v ) as $k => $item ) {
				$v->$k = self::replace_deep( $item, $pairs, $case, $count );
			}
		}
		return $v;
	}

	/**
	 * A meta value from the file, ready for add_post_meta() (serialized data is unpacked safely).
	 *
	 * @param string $raw Raw value.
	 * @return mixed
	 */
	private static function unpack_meta( $raw ) {
		$raw = (string) $raw;
		if ( is_serialized( $raw ) ) {
			$u = @unserialize( trim( $raw ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- Safe: no classes allowed.
			if ( false !== $u || 'b:0;' === trim( $raw ) ) {
				return $u;
			}
		}
		return $raw;
	}

	/**
	 * Download an image into the Media Library (or reuse one downloaded before from the same address).
	 *
	 * @param array $img     url, alt, caption, title, description.
	 * @param int   $post_id Post it belongs to.
	 * @param array $stats   Counters (downloaded, reused, failed).
	 * @return int Attachment ID (0 on failure).
	 */
	private static function image( $img, $post_id, &$stats ) {
		$url = isset( $img['url'] ) ? esc_url_raw( (string) $img['url'] ) : '';
		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
			return 0;
		}
		$found = get_posts(
			array(
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'meta_key'         => '_lekhana_source_url', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Find an image downloaded before.
				'meta_value'       => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Find an image downloaded before.
				'suppress_filters' => true,
			)
		);
		if ( $found ) {
			++$stats['reused'];
			return (int) $found[0];
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = download_url( $url, 30 );
		if ( is_wp_error( $tmp ) ) {
			++$stats['failed'];
			$stats['notes'][] = sprintf(
				/* translators: 1: image address, 2: error. */
				__( 'Image not downloaded: %1$s (%2$s)', 'lekhana-blog-manager' ),
				$url,
				$tmp->get_error_message()
			);
			return 0;
		}
		$name = sanitize_file_name( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
		if ( ! preg_match( '/\.(jpe?g|png|gif|webp|avif|svg|bmp|ico|heic)$/i', $name ) ) {
			$type = wp_get_image_mime( $tmp );
			$ext  = $type ? array_search( $type, wp_get_mime_types(), true ) : false;
			$name = ( $name ? $name : 'image' ) . '.' . ( $ext ? strtok( $ext, '|' ) : 'jpg' );
		}
		$id = media_handle_sideload(
			array(
				'name'     => $name,
				'tmp_name' => $tmp,
			),
			$post_id,
			! empty( $img['title'] ) ? (string) $img['title'] : null,
			array(
				'post_excerpt' => isset( $img['caption'] ) ? wp_kses_post( (string) $img['caption'] ) : '',
				'post_content' => isset( $img['description'] ) ? wp_kses_post( (string) $img['description'] ) : '',
			)
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			++$stats['failed'];
			$stats['notes'][] = sprintf(
				/* translators: 1: image address, 2: error. */
				__( 'Image not saved: %1$s (%2$s)', 'lekhana-blog-manager' ),
				$url,
				$id->get_error_message()
			);
			return 0;
		}
		update_post_meta( $id, '_lekhana_source_url', $url );
		if ( ! empty( $img['alt'] ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( (string) $img['alt'] ) );
		}
		++$stats['downloaded'];
		return (int) $id;
	}

	/**
	 * New address for an old image address: the same size of the new image when it exists, else full size.
	 *
	 * @param string $old Old address (maybe a resized version like name-300x200.jpg).
	 * @param int    $id  New attachment.
	 * @return string
	 */
	private static function new_src( $old, $id ) {
		$full = (string) wp_get_attachment_url( $id );
		if ( preg_match( '/-(\d+)x(\d+)\.[a-z0-9]+$/i', (string) wp_parse_url( $old, PHP_URL_PATH ), $m ) ) {
			$meta = wp_get_attachment_metadata( $id );
			if ( ! empty( $meta['sizes'] ) ) {
				foreach ( $meta['sizes'] as $size ) {
					if ( (int) $size['width'] === (int) $m[1] && (int) $size['height'] === (int) $m[2] ) {
						return trailingslashit( dirname( $full ) ) . $size['file'];
					}
				}
			}
		}
		return $full;
	}

	/**
	 * Make sure a term exists (with its parents); returns its ID.
	 *
	 * @param array  $t   name, slug, description, parents.
	 * @param string $tax Taxonomy.
	 * @return int
	 */
	private static function term( $t, $tax ) {
		$parent = 0;
		$chain  = isset( $t['parents'] ) ? (array) $t['parents'] : array();
		$chain[] = $t;
		$id      = 0;
		foreach ( $chain as $item ) {
			$slug = sanitize_title( isset( $item['slug'] ) ? $item['slug'] : ( isset( $item['name'] ) ? $item['name'] : '' ) );
			$name = sanitize_text_field( isset( $item['name'] ) ? $item['name'] : $slug );
			if ( '' === $slug ) {
				continue;
			}
			$found = get_term_by( 'slug', $slug, $tax );
			if ( $found ) {
				$id = (int) $found->term_id;
			} else {
				$res = wp_insert_term(
					$name,
					$tax,
					array(
						'slug'        => $slug,
						'parent'      => is_taxonomy_hierarchical( $tax ) ? $parent : 0,
						'description' => isset( $item['description'] ) ? wp_kses_post( (string) $item['description'] ) : '',
					)
				);
				if ( is_wp_error( $res ) ) {
					$id = isset( $res->error_data['term_exists'] ) ? (int) $res->error_data['term_exists'] : 0;
				} else {
					$id = (int) $res['term_id'];
				}
			}
			$parent = $id;
		}
		return $id;
	}

	/**
	 * Import one post.
	 *
	 * @param array $d    Post data from the file.
	 * @param array $o    Options.
	 * @return array Result: action, id, title, images, notes.
	 */
	public static function import_post( $d, $o ) {
		$pairs  = $o['pairs'];
		$case   = $o['case'];
		$stats  = array(
			'downloaded' => 0,
			'reused'     => 0,
			'failed'     => 0,
			'notes'      => array(),
		);
		$type   = sanitize_key( isset( $d['type'] ) ? $d['type'] : 'post' );
		$title  = isset( $d['title'] ) ? (string) $d['title'] : '';
		$result = array(
			'source' => isset( $d['id'] ) ? (int) $d['id'] : 0,
			'title'  => $title,
			'action' => 'failed',
			'id'     => 0,
		);
		$pto    = get_post_type_object( $type );
		if ( ! $pto ) {
			/* translators: %s: post type. */
			$result['notes'] = array( sprintf( __( 'This site has no post type "%s".', 'lekhana-blog-manager' ), $type ) );
			return $result;
		}
		if ( ! current_user_can( $pto->cap->create_posts ) ) {
			$result['notes'] = array( __( 'You may not create posts of this type.', 'lekhana-blog-manager' ) );
			return $result;
		}
		$slug     = sanitize_title( isset( $d['slug'] ) ? $d['slug'] : '' );
		$existing = self::existing( $slug, $type );
		$target   = 0;
		if ( $existing ) {
			if ( 'skip' === $o['duplicates'] ) {
				$result['action'] = 'skipped';
				$result['id']     = $existing;
				$result['notes']  = array( __( 'A post with this address is already here.', 'lekhana-blog-manager' ) );
				return self::finish( $result, $stats );
			}
			if ( 'update' === $o['duplicates'] ) {
				if ( ! current_user_can( 'edit_post', $existing ) ) {
					$result['notes'] = array( __( 'You may not edit the existing post.', 'lekhana-blog-manager' ) );
					return $result;
				}
				$target = $existing;
			}
		}

		// Author.
		$login  = isset( $d['author']['login'] ) ? (string) $d['author']['login'] : '';
		$author = isset( $o['authors'][ $login ] ) ? (int) $o['authors'][ $login ] : 0;
		if ( ! $author ) {
			$u      = self::match_user( isset( $d['author'] ) ? (array) $d['author'] : array() );
			$author = $u ? (int) $u->ID : get_current_user_id();
		}
		if ( $author !== get_current_user_id() && ! current_user_can( $pto->cap->edit_others_posts ) ) {
			$author = get_current_user_id();
		}

		// Status and dates.
		$status = isset( $d['status'] ) ? sanitize_key( $d['status'] ) : 'draft';
		if ( 'keep' !== $o['status'] ) {
			$status = $o['status'];
		}
		if ( ! in_array( $status, array_keys( get_post_stati() ), true ) || in_array( $status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			$status = 'draft';
		}
		if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) && ! current_user_can( $pto->cap->publish_posts ) ) {
			$status = 'pending';
		}
		$data = array(
			'post_type'      => $type,
			'post_status'    => $status,
			'post_author'    => $author,
			'post_name'      => $slug,
			'comment_status' => isset( $d['comment_status'] ) && 'closed' === $d['comment_status'] ? 'closed' : 'open',
			'ping_status'    => isset( $d['ping_status'] ) && 'closed' === $d['ping_status'] ? 'closed' : 'open',
			'menu_order'     => isset( $d['menu_order'] ) ? (int) $d['menu_order'] : 0,
		);
		if ( 'keep' === $o['dates'] && ! empty( $d['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $d['date'] ) ) {
			$data['post_date'] = $d['date'];
			if ( ! empty( $d['date_gmt'] ) && '0000-00-00 00:00:00' !== $d['date_gmt'] && preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $d['date_gmt'] ) ) {
				$data['post_date_gmt'] = $d['date_gmt'];
			}
		}
		if ( 'now' === $o['dates'] ) {
			$data['post_date']     = current_time( 'mysql' );
			$data['post_date_gmt'] = current_time( 'mysql', true );
		}
		if ( 'publish' === $status && isset( $data['post_date_gmt'] ) && strtotime( $data['post_date_gmt'] . ' UTC' ) > time() ) {
			$data['post_status'] = 'future';
		}
		if ( ! empty( $d['parent'] ) && is_post_type_hierarchical( $type ) ) {
			$data['post_parent'] = self::existing( sanitize_title( $d['parent'] ), $type );
		}

		// Save first (images need a post to belong to). Text is filled in below.
		if ( $target ) {
			$data['ID'] = $target;
		} else {
			$data['post_title']   = $title;
			$data['post_content'] = isset( $d['content'] ) ? (string) $d['content'] : '';
		}
		$id = $target ? wp_update_post( wp_slash( $data ), true ) : wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) || ! $id ) {
			$result['notes'] = array( is_wp_error( $id ) ? $id->get_error_message() : __( 'The post could not be saved.', 'lekhana-blog-manager' ) );
			return $result;
		}
		$id = (int) $id;

		// Images.
		$content = isset( $d['content'] ) ? (string) $d['content'] : '';
		$thumb   = 0;
		$tokens  = array();
		if ( $o['images'] ) {
			$map = array();
			$ids = array();
			foreach ( isset( $d['images'] ) ? (array) $d['images'] : array() as $img ) {
				$img = (array) $img;
				$new = self::image( $img, $id, $stats );
				if ( ! $new ) {
					continue;
				}
				if ( ! empty( $img['id'] ) ) {
					$ids[ (int) $img['id'] ] = $new;
				}
				$variants = isset( $img['variants'] ) ? (array) $img['variants'] : array();
				$variants[] = isset( $img['url'] ) ? (string) $img['url'] : '';
				foreach ( array_unique( array_filter( $variants ) ) as $old ) {
					$map[ $old ] = self::new_src( $old, $new );
				}
			}
			if ( ! empty( $d['featured'] ) ) {
				$thumb = self::image( (array) $d['featured'], $id, $stats );
				if ( $thumb && ! empty( $d['featured']['id'] ) ) {
					$ids[ (int) $d['featured']['id'] ] = $thumb;
				}
			}
			uksort(
				$map,
				static function ( $a, $b ) {
					return strlen( $b ) - strlen( $a );
				}
			);
			// Old addresses become markers first, so the replacements below cannot change the new addresses.
			$k = 0;
			foreach ( $map as $old => $new ) {
				$token             = '{{lekhana-img-' . ( $k++ ) . '}}';
				$content           = str_replace( array( $old, esc_url( $old ) ), $token, $content );
				$tokens[ $token ] = $new;
			}
			foreach ( $ids as $old => $new ) {
				$content = preg_replace( '/\bwp-image-' . $old . '\b/', 'wp-image-' . $new, $content );
				$content = preg_replace( '/(<!-- wp:(?:image|cover|media-text)\s+\{[^}]*?"(?:id|mediaId)":)' . $old . '\b/', '${1}' . $new, $content );
			}
		}

		// Text with replacements.
		$n       = 0;
		$update  = array(
			'ID'           => $id,
			'post_title'   => self::replace_string( $title, $pairs, $case, $n ),
			'post_content' => strtr( self::replace_string( $content, $pairs, $case, $n ), $tokens ),
			'post_excerpt' => self::replace_string( isset( $d['excerpt'] ) ? (string) $d['excerpt'] : '', $pairs, $case, $n ),
		);
		$saved = wp_update_post( wp_slash( $update ), true );
		if ( is_wp_error( $saved ) ) {
			$stats['notes'][] = $saved->get_error_message();
		}

		// Terms.
		foreach ( isset( $d['terms'] ) ? (array) $d['terms'] : array() as $tax => $list ) {
			$tax = sanitize_key( $tax );
			if ( ! taxonomy_exists( $tax ) || ! is_object_in_taxonomy( $type, $tax ) ) {
				/* translators: %s: taxonomy name. */
				$stats['notes'][] = sprintf( __( 'Skipped terms of "%s" (not on this site).', 'lekhana-blog-manager' ), $tax );
				continue;
			}
			$tax_obj = get_taxonomy( $tax );
			if ( ! current_user_can( $tax_obj->cap->assign_terms ) ) {
				continue;
			}
			$term_ids = array();
			foreach ( (array) $list as $t ) {
				$tid = current_user_can( $tax_obj->cap->manage_terms ) || current_user_can( $tax_obj->cap->edit_terms ) ? self::term( (array) $t, $tax ) : 0;
				if ( ! $tid && ! empty( $t['slug'] ) ) {
					$found = get_term_by( 'slug', sanitize_title( $t['slug'] ), $tax );
					$tid   = $found ? (int) $found->term_id : 0;
				}
				if ( $tid ) {
					$term_ids[] = $tid;
				}
			}
			wp_set_object_terms( $id, $term_ids, $tax );
		}

		// Custom fields.
		$meta = isset( $d['meta'] ) ? (array) $d['meta'] : array();
		if ( $target ) {
			$keys = array();
			foreach ( $meta as $m ) {
				$keys[ (string) $m[0] ] = true;
			}
			foreach ( array_keys( $keys ) as $k ) {
				delete_post_meta( $id, $k );
			}
		}
		foreach ( $meta as $m ) {
			$m = array_values( (array) $m );
			if ( count( $m ) < 2 || '' === (string) $m[0] || self::skip_meta( (string) $m[0] ) ) {
				continue;
			}
			$key   = sanitize_text_field( (string) $m[0] );
			$value = self::replace_deep( self::unpack_meta( $m[1] ), $pairs, $case, $n );
			add_post_meta( $id, $key, wp_slash( $value ) );
		}
		if ( $thumb ) {
			set_post_thumbnail( $id, $thumb );
		} elseif ( $target && empty( $d['featured'] ) ) {
			delete_post_thumbnail( $id );
		}
		if ( ! empty( $d['sticky'] ) && 'post' === $type ) {
			stick_post( $id );
		}
		if ( ! empty( $d['link'] ) ) {
			update_post_meta( $id, '_lekhana_imported_from', esc_url_raw( (string) $d['link'] ) );
		}

		// Comments.
		if ( $o['comments'] && ! empty( $d['comments'] ) && ! $target ) {
			$cmap = array();
			$cn   = 0;
			foreach ( (array) $d['comments'] as $c ) {
				$c    = (array) $c;
				$cid  = wp_insert_comment(
					wp_slash(
						array(
							'comment_post_ID'      => $id,
							'comment_parent'       => isset( $c['parent'], $cmap[ (int) $c['parent'] ] ) ? $cmap[ (int) $c['parent'] ] : 0,
							'comment_author'       => sanitize_text_field( isset( $c['author'] ) ? $c['author'] : '' ),
							'comment_author_email' => sanitize_email( isset( $c['email'] ) ? $c['email'] : '' ),
							'comment_author_url'   => esc_url_raw( self::replace_string( isset( $c['url'] ) ? (string) $c['url'] : '', $pairs, $case ) ),
							'comment_date'         => isset( $c['date'] ) ? sanitize_text_field( $c['date'] ) : current_time( 'mysql' ),
							'comment_date_gmt'     => isset( $c['date_gmt'] ) ? sanitize_text_field( $c['date_gmt'] ) : current_time( 'mysql', true ),
							'comment_content'      => wp_kses_post( self::replace_string( isset( $c['content'] ) ? (string) $c['content'] : '', $pairs, $case, $n ) ),
							'comment_approved'     => isset( $c['approved'] ) && in_array( (string) $c['approved'], array( '0', '1', 'spam' ), true ) ? (string) $c['approved'] : '0',
							'comment_type'         => isset( $c['type'] ) ? sanitize_key( $c['type'] ) : 'comment',
						)
					)
				);
				if ( $cid ) {
					$cmap[ isset( $c['id'] ) ? (int) $c['id'] : 0 ] = (int) $cid;
					++$cn;
				}
			}
			wp_update_comment_count_now( $id );
			if ( $cn ) {
				/* translators: %d: number of comments. */
				$stats['notes'][] = sprintf( _n( '%d comment imported.', '%d comments imported.', $cn, 'lekhana-blog-manager' ), $cn );
			}
		}

		if ( $n ) {
			/* translators: %d: number of replacements. */
			$stats['notes'][] = sprintf( _n( '%d replacement made.', '%d replacements made.', $n, 'lekhana-blog-manager' ), $n );
		}
		Lekhana_Activity::log(
			$id,
			'imported',
			array(
				'from'    => isset( $d['link'] ) ? esc_url_raw( (string) $d['link'] ) : '',
				'updated' => (bool) $target,
			)
		);
		Lekhana_Links::extract( $id );
		Lekhana_Freshness::queue( $id );
		/**
		 * A post was imported.
		 *
		 * @param int   $id Post ID on this site.
		 * @param array $d  Data from the file.
		 * @param array $o  Import options.
		 */
		do_action( 'lekhana_transfer_imported', $id, $d, $o );
		$result['action'] = $target ? 'updated' : 'created';
		$result['id']     = $id;
		return self::finish( $result, $stats );
	}

	/**
	 * Add links and image counts to a result.
	 *
	 * @param array $result Result.
	 * @param array $stats  Image counters and notes.
	 * @return array
	 */
	private static function finish( $result, $stats ) {
		$result['images'] = array(
			'downloaded' => $stats['downloaded'],
			'reused'     => $stats['reused'],
			'failed'     => $stats['failed'],
		);
		$result['notes']  = array_merge( isset( $result['notes'] ) ? $result['notes'] : array(), $stats['notes'] );
		if ( $result['id'] ) {
			$result['edit']  = get_edit_post_link( $result['id'], 'raw' );
			$result['view']  = get_permalink( $result['id'] );
			$result['title'] = get_the_title( $result['id'] );
		}
		return $result;
	}

	/**
	 * POST transfer/import {posts, options} – import a small batch.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array
	 */
	public static function rest_import( $r ) {
		$in      = (array) $r->get_param( 'options' );
		$authors = array();
		foreach ( isset( $in['authors'] ) ? (array) $in['authors'] : array() as $login => $uid ) {
			$uid = absint( $uid );
			if ( $uid && get_userdata( $uid ) && user_can( $uid, 'edit_posts' ) ) {
				$authors[ (string) $login ] = $uid;
			}
		}
		$o = array(
			'pairs'      => self::clean_pairs( isset( $in['replacements'] ) ? $in['replacements'] : array() ),
			'case'       => ! isset( $in['case'] ) || ! empty( $in['case'] ),
			'authors'    => $authors,
			'duplicates' => isset( $in['duplicates'] ) && in_array( $in['duplicates'], array( 'skip', 'update', 'new' ), true ) ? $in['duplicates'] : 'skip',
			'images'     => ! empty( $in['images'] ),
			'dates'      => isset( $in['dates'] ) && 'now' === $in['dates'] ? 'now' : 'keep',
			'status'     => isset( $in['status'] ) && in_array( $in['status'], array( 'keep', 'draft', 'pending', 'publish' ), true ) ? $in['status'] : 'keep',
			'comments'   => ! empty( $in['comments'] ),
		);
		$posts = (array) $r->get_param( 'posts' );
		if ( count( $posts ) > 10 ) {
			return new WP_Error( 'lekhana_transfer', __( 'Please send at most 10 posts at a time.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
		}
		wp_defer_term_counting( true );
		$out = array();
		foreach ( $posts as $d ) {
			$out[] = self::import_post( (array) $d, $o );
		}
		wp_defer_term_counting( false );
		return array( 'results' => $out );
	}

	/* ------------------------------------------------------------------ */
	/* Replace in existing posts                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Meta keys never changed by find & replace.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	private static function protected_meta( $key ) {
		return in_array( $key, array( '_edit_lock', '_edit_last', '_thumbnail_id', '_wp_attached_file', '_wp_attachment_metadata', '_wp_old_slug' ), true ) || 0 === strpos( $key, '_lekhana_fresh' );
	}

	/**
	 * POST transfer/replace {find, replace, case, fields[], filters, dry, cursor}.
	 * Looks at 25 posts with a match per request; returns matches (dry run) or changes them.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return array|WP_Error
	 */
	public static function rest_replace( $r ) {
		global $wpdb;
		$find = (string) $r->get_param( 'find' );
		if ( '' === $find ) {
			return new WP_Error( 'lekhana_transfer', __( 'Type the text to find.', 'lekhana-blog-manager' ), array( 'status' => 400 ) );
		}
		$with   = (string) $r->get_param( 'replace' );
		$case   = (bool) $r->get_param( 'case' );
		$dry    = (bool) $r->get_param( 'dry' );
		$cursor = absint( $r->get_param( 'cursor' ) );
		$fields = array_intersect( array_map( 'sanitize_key', (array) $r->get_param( 'fields' ) ), array( 'title', 'content', 'excerpt', 'meta' ) );
		if ( ! $fields ) {
			$fields = array( 'title', 'content', 'excerpt' );
		}
		$f      = (array) $r->get_param( 'filters' );
		$types  = self::clean_types( isset( $f['types'] ) ? $f['types'] : array() );
		$types  = $types ? $types : array( 'post' );
		$stats  = self::clean_statuses( isset( $f['statuses'] ) ? $f['statuses'] : array() );
		$like   = '%' . $wpdb->esc_like( $find ) . '%';
		$or     = array();
		$vals   = array();
		$colmap = array(
			'title'   => 'p.post_title',
			'content' => 'p.post_content',
			'excerpt' => 'p.post_excerpt',
		);
		foreach ( $fields as $fl ) {
			if ( isset( $colmap[ $fl ] ) ) {
				$or[]   = $colmap[ $fl ] . ' LIKE %s';
				$vals[] = $like;
			}
		}
		if ( in_array( 'meta', $fields, true ) ) {
			$or[]   = "EXISTS ( SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_value LIKE %s )";
			$vals[] = $like;
		}
		$where = array(
			'p.ID > %d',
			'p.post_type IN (' . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ')',
			'p.post_status IN (' . implode( ',', array_fill( 0, count( $stats ), '%s' ) ) . ')',
			'( ' . implode( ' OR ', $or ) . ' )',
		);
		$args  = array_merge( array( $cursor ), $types, $stats, $vals );
		if ( ! empty( $f['cat'] ) ) {
			$term = get_term( absint( $f['cat'] ), 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				$where[] = "p.ID IN ( SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id = %d )";
				$args[]  = (int) $term->term_taxonomy_id;
			}
		}
		foreach ( array( 'from' => '>=', 'to' => '<=' ) as $k => $cmp ) {
			if ( ! empty( $f[ $k ] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $f[ $k ] ) ) {
				$where[] = "p.post_date {$cmp} %s";
				$args[]  = $f[ $k ] . ( 'from' === $k ? ' 00:00:00' : ' 23:59:59' );
			}
		}
		$args[] = 25;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- WHERE parts are fixed strings with placeholders.
		$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p WHERE " . implode( ' AND ', $where ) . ' ORDER BY p.ID ASC LIMIT %d', $args ) );
		$pairs = array( array( $find, $with ) );
		$rows  = array();
		$last  = $cursor;
		foreach ( $ids as $pid ) {
			$pid  = (int) $pid;
			$last = $pid;
			if ( ! current_user_can( 'edit_post', $pid ) ) {
				continue;
			}
			$p      = get_post( $pid );
			$counts = array();
			$update = array( 'ID' => $pid );
			foreach ( $colmap as $fl => $col ) {
				if ( ! in_array( $fl, $fields, true ) ) {
					continue;
				}
				$prop = 'post_' . $fl;
				$n    = 0;
				$new  = self::replace_string( $p->$prop, $pairs, $case, $n );
				if ( $n ) {
					$counts[ $fl ]   = $n;
					$update[ $prop ] = $new;
				}
			}
			$meta_changes = array();
			if ( in_array( 'meta', $fields, true ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Raw values with their IDs, to change each one exactly.
				foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_value LIKE %s", $pid, $like ) ) as $m ) {
					if ( self::protected_meta( $m->meta_key ) ) {
						continue;
					}
					$n   = 0;
					$new = self::replace_deep( self::unpack_meta( $m->meta_value ), $pairs, $case, $n );
					if ( $n ) {
						$counts['meta']                    = ( isset( $counts['meta'] ) ? $counts['meta'] : 0 ) + $n;
						$meta_changes[ (int) $m->meta_id ] = $new;
					}
				}
			}
			if ( ! $counts ) {
				continue;
			}
			if ( ! $dry ) {
				if ( count( $update ) > 1 ) {
					wp_update_post( wp_slash( $update ) );
				}
				foreach ( $meta_changes as $mid => $value ) {
					update_metadata_by_mid( 'post', $mid, $value );
				}
				Lekhana_Activity::log(
					$pid,
					'replaced',
					array(
						'find'    => mb_substr( $find, 0, 100 ),
						'replace' => mb_substr( $with, 0, 100 ),
						'count'   => array_sum( $counts ),
					)
				);
			}
			$rows[] = array(
				'id'     => $pid,
				'title'  => get_the_title( $pid ) ? get_the_title( $pid ) : __( '(no title)', 'lekhana-blog-manager' ),
				'edit'   => get_edit_post_link( $pid, 'raw' ),
				'counts' => $counts,
				'total'  => array_sum( $counts ),
			);
		}
		return array(
			'rows'   => $rows,
			'cursor' => $last,
			'more'   => count( $ids ) >= 25,
		);
	}
}
