<?php
/**
 * Templates library: your templates, starter templates, new/import. Filled by assets/js/builder-library.js.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_kinds   = LKBP_Builder::kinds();
$lkbp_actions = '<button type="button" class="button button-primary" data-action="new">' . esc_html__( 'New template', 'lekhana-blogger-pro' ) . '</button> <label class="button lkbb-import-btn">' . esc_html__( 'Import', 'lekhana-blogger-pro' ) . '<input type="file" accept="application/json,.json" id="lkbb-import" hidden /></label>';
?>
<div class="wrap lekhana-wrap lkbb-library">
	<?php Lekhana_Admin::header( __( 'Layout builder', 'lekhana-blogger-pro' ), __( 'Design your blog page, your articles and your post cards by dragging and dropping. No code needed.', 'lekhana-blogger-pro' ), $lkbp_actions ); ?>

	<nav class="lekhana-tabs" aria-label="<?php esc_attr_e( 'Templates', 'lekhana-blogger-pro' ); ?>">
		<a href="#mine" class="is-active" data-tab="mine"><?php esc_html_e( 'My templates', 'lekhana-blogger-pro' ); ?></a>
		<a href="#starters" data-tab="starters"><?php esc_html_e( 'Starter templates', 'lekhana-blogger-pro' ); ?></a>
	</nav>

	<div class="lkbb-lib-filter lekhana-toolbar" role="group" aria-label="<?php esc_attr_e( 'Show', 'lekhana-blogger-pro' ); ?>">
		<button type="button" class="button is-active" data-kind=""><?php esc_html_e( 'All', 'lekhana-blogger-pro' ); ?></button>
		<?php foreach ( $lkbp_kinds as $lkbp_k => $lkbp_label ) : ?>
			<button type="button" class="button" data-kind="<?php echo esc_attr( $lkbp_k ); ?>"><?php echo esc_html( $lkbp_label ); ?></button>
		<?php endforeach; ?>
	</div>

	<section class="lkbb-lib-panel" data-panel="mine">
		<div class="lkbb-lib-grid" id="lkbb-mine"></div>
		<div class="lekhana-empty lkbb-lib-empty" id="lkbb-mine-empty" hidden>
			<h2><?php esc_html_e( 'No templates yet', 'lekhana-blogger-pro' ); ?></h2>
			<p><?php esc_html_e( 'Start from a finished design and change what you like, or start with an empty page.', 'lekhana-blogger-pro' ); ?></p>
			<p><button type="button" class="button button-primary" data-action="show-starters"><?php esc_html_e( 'See starter templates', 'lekhana-blogger-pro' ); ?></button> <button type="button" class="button" data-action="new"><?php esc_html_e( 'Start from empty', 'lekhana-blogger-pro' ); ?></button></p>
		</div>
	</section>

	<section class="lkbb-lib-panel" data-panel="starters" hidden>
		<p class="lekhana-help"><?php esc_html_e( 'One click creates your own copy of the design. Nothing changes on your site until you choose to use it.', 'lekhana-blogger-pro' ); ?></p>
		<div id="lkbb-starters"></div>
	</section>

	<div class="lekhana-modal" id="lkbb-new" role="dialog" aria-modal="true" aria-labelledby="lkbb-new-title">
		<div class="lekhana-modal__box">
			<div class="lekhana-modal__head"><h2 id="lkbb-new-title"><?php esc_html_e( 'New template', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
			<div class="lekhana-modal__body">
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkbb-new-name"><?php esc_html_e( 'Name', 'lekhana-blogger-pro' ); ?></label>
					<input type="text" id="lkbb-new-name" class="regular-text" placeholder="<?php esc_attr_e( 'For example: Blog page 2025', 'lekhana-blogger-pro' ); ?>" />
				</div>
				<div class="lekhana-field">
					<span class="lekhana-label"><?php esc_html_e( 'What do you want to design?', 'lekhana-blogger-pro' ); ?></span>
					<div class="lekhana-pick lkbb-kind-pick">
						<label><input type="radio" name="lkbb-new-kind" value="archive" checked /> <span class="lekhana-pick__name"><?php echo esc_html( $lkbp_kinds['archive'] ); ?></span><small><?php esc_html_e( 'The blog page, categories, tags, authors and search results.', 'lekhana-blogger-pro' ); ?></small></label>
						<label><input type="radio" name="lkbb-new-kind" value="single" /> <span class="lekhana-pick__name"><?php echo esc_html( $lkbp_kinds['single'] ); ?></span><small><?php esc_html_e( 'How one article looks: title, image, text, author, related posts…', 'lekhana-blogger-pro' ); ?></small></label>
						<label><input type="radio" name="lkbb-new-kind" value="card" /> <span class="lekhana-pick__name"><?php echo esc_html( $lkbp_kinds['card'] ); ?></span><small><?php esc_html_e( 'One article in a list. Use it in any blog layout.', 'lekhana-blogger-pro' ); ?></small></label>
					</div>
				</div>
				<div class="lekhana-field">
					<label class="lekhana-label" for="lkbb-new-start"><?php esc_html_e( 'Start from', 'lekhana-blogger-pro' ); ?></label>
					<select id="lkbb-new-start"></select>
				</div>
			</div>
			<div class="lekhana-modal__foot"><button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blogger-pro' ); ?></button> <button type="button" class="button button-primary" data-action="create"><?php esc_html_e( 'Create and open the editor', 'lekhana-blogger-pro' ); ?></button></div>
		</div>
	</div>

	<div class="lekhana-modal" id="lkbb-assign" role="dialog" aria-modal="true" aria-labelledby="lkbb-assign-title">
		<div class="lekhana-modal__box">
			<div class="lekhana-modal__head"><h2 id="lkbb-assign-title"><?php esc_html_e( 'Use on my site', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
			<div class="lekhana-modal__body" id="lkbb-assign-body"></div>
		</div>
	</div>
</div>
