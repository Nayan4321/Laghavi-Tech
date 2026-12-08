<?php
/**
 * Templates library: your templates, starter templates, new/import. Filled by assets/js/builder-library.js.
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_kinds   = MTBP_Builder::kinds();
$mtbp_actions = '<button type="button" class="button button-primary" data-action="new">' . esc_html__( 'New template', 'matam-blogger-pro' ) . '</button> <label class="button mtbb-import-btn">' . esc_html__( 'Import', 'matam-blogger-pro' ) . '<input type="file" accept="application/json,.json" id="mtbb-import" hidden /></label>';
?>
<div class="wrap matam-wrap mtbb-library">
	<?php Matam_Admin::header( __( 'Layout builder', 'matam-blogger-pro' ), __( 'Design your blog page, your articles and your post cards by dragging and dropping. No code needed.', 'matam-blogger-pro' ), $mtbp_actions ); ?>

	<nav class="matam-tabs" aria-label="<?php esc_attr_e( 'Templates', 'matam-blogger-pro' ); ?>">
		<a href="#mine" class="is-active" data-tab="mine"><?php esc_html_e( 'My templates', 'matam-blogger-pro' ); ?></a>
		<a href="#starters" data-tab="starters"><?php esc_html_e( 'Starter templates', 'matam-blogger-pro' ); ?></a>
	</nav>

	<div class="mtbb-lib-filter matam-toolbar" role="group" aria-label="<?php esc_attr_e( 'Show', 'matam-blogger-pro' ); ?>">
		<button type="button" class="button is-active" data-kind=""><?php esc_html_e( 'All', 'matam-blogger-pro' ); ?></button>
		<?php foreach ( $mtbp_kinds as $mtbp_k => $mtbp_label ) : ?>
			<button type="button" class="button" data-kind="<?php echo esc_attr( $mtbp_k ); ?>"><?php echo esc_html( $mtbp_label ); ?></button>
		<?php endforeach; ?>
	</div>

	<section class="mtbb-lib-panel" data-panel="mine">
		<div class="mtbb-lib-grid" id="mtbb-mine"></div>
		<div class="matam-empty mtbb-lib-empty" id="mtbb-mine-empty" hidden>
			<h2><?php esc_html_e( 'No templates yet', 'matam-blogger-pro' ); ?></h2>
			<p><?php esc_html_e( 'Start from a finished design and change what you like, or start with an empty page.', 'matam-blogger-pro' ); ?></p>
			<p><button type="button" class="button button-primary" data-action="show-starters"><?php esc_html_e( 'See starter templates', 'matam-blogger-pro' ); ?></button> <button type="button" class="button" data-action="new"><?php esc_html_e( 'Start from empty', 'matam-blogger-pro' ); ?></button></p>
		</div>
	</section>

	<section class="mtbb-lib-panel" data-panel="starters" hidden>
		<p class="matam-help"><?php esc_html_e( 'One click creates your own copy of the design. Nothing changes on your site until you choose to use it.', 'matam-blogger-pro' ); ?></p>
		<div id="mtbb-starters"></div>
	</section>

	<div class="matam-modal" id="mtbb-new" role="dialog" aria-modal="true" aria-labelledby="mtbb-new-title">
		<div class="matam-modal__box">
			<div class="matam-modal__head"><h2 id="mtbb-new-title"><?php esc_html_e( 'New template', 'matam-blogger-pro' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blogger-pro' ); ?>">&times;</button></div>
			<div class="matam-modal__body">
				<div class="matam-field">
					<label class="matam-label" for="mtbb-new-name"><?php esc_html_e( 'Name', 'matam-blogger-pro' ); ?></label>
					<input type="text" id="mtbb-new-name" class="regular-text" placeholder="<?php esc_attr_e( 'For example: Blog page 2025', 'matam-blogger-pro' ); ?>" />
				</div>
				<div class="matam-field">
					<span class="matam-label"><?php esc_html_e( 'What do you want to design?', 'matam-blogger-pro' ); ?></span>
					<div class="matam-pick mtbb-kind-pick">
						<label><input type="radio" name="mtbb-new-kind" value="archive" checked /> <span class="matam-pick__name"><?php echo esc_html( $mtbp_kinds['archive'] ); ?></span><small><?php esc_html_e( 'The blog page, categories, tags, authors and search results.', 'matam-blogger-pro' ); ?></small></label>
						<label><input type="radio" name="mtbb-new-kind" value="single" /> <span class="matam-pick__name"><?php echo esc_html( $mtbp_kinds['single'] ); ?></span><small><?php esc_html_e( 'How one article looks: title, image, text, author, related posts…', 'matam-blogger-pro' ); ?></small></label>
						<label><input type="radio" name="mtbb-new-kind" value="card" /> <span class="matam-pick__name"><?php echo esc_html( $mtbp_kinds['card'] ); ?></span><small><?php esc_html_e( 'One article in a list. Use it in any blog layout.', 'matam-blogger-pro' ); ?></small></label>
					</div>
				</div>
				<div class="matam-field">
					<label class="matam-label" for="mtbb-new-start"><?php esc_html_e( 'Start from', 'matam-blogger-pro' ); ?></label>
					<select id="mtbb-new-start"></select>
				</div>
			</div>
			<div class="matam-modal__foot"><button type="button" class="button" data-matam-close><?php esc_html_e( 'Cancel', 'matam-blogger-pro' ); ?></button> <button type="button" class="button button-primary" data-action="create"><?php esc_html_e( 'Create and open the editor', 'matam-blogger-pro' ); ?></button></div>
		</div>
	</div>

	<div class="matam-modal" id="mtbb-assign" role="dialog" aria-modal="true" aria-labelledby="mtbb-assign-title">
		<div class="matam-modal__box">
			<div class="matam-modal__head"><h2 id="mtbb-assign-title"><?php esc_html_e( 'Use on my site', 'matam-blogger-pro' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blogger-pro' ); ?>">&times;</button></div>
			<div class="matam-modal__body" id="mtbb-assign-body"></div>
		</div>
	</div>
</div>
