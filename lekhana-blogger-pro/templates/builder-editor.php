<?php
/**
 * Full-screen layout editor. The editor script (assets/js/builder-editor.js) fills the panels.
 *
 * @package LekhanaBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$lkbp_tid   = LKBP_Builder_Admin::editing();
$lkbp_kind  = LKBP_Builder::kind( $lkbp_tid );
$lkbp_kinds = LKBP_Builder::kinds();
$lkbp_svg   = static function ( $paths ) {
	return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
};
$lkbp_kses  = LKBP_Builder::svg_kses();
?>
<div id="lkbb-editor" class="lkbb-editor is-loading" data-kind="<?php echo esc_attr( $lkbp_kind ); ?>">
	<header class="lkbb-top">
		<div class="lkbb-top__left">
			<a class="lkbb-iconbtn lkbb-exit" href="<?php echo esc_url( admin_url( 'admin.php?page=lekhana-builder' ) ); ?>" title="<?php esc_attr_e( 'Back to the templates', 'lekhana-blogger-pro' ); ?>">
				<?php echo wp_kses( $lkbp_svg( '<path d="M15 6l-6 6 6 6"/>' ), $lkbp_kses ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Back to the templates', 'lekhana-blogger-pro' ); ?></span>
			</a>
			<label class="screen-reader-text" for="lkbb-title"><?php esc_html_e( 'Template name', 'lekhana-blogger-pro' ); ?></label>
			<input id="lkbb-title" class="lkbb-title" type="text" value="<?php echo esc_attr( get_the_title( $lkbp_tid ) ); ?>" />
			<span class="lkbb-kind-badge"><?php echo esc_html( $lkbp_kinds[ $lkbp_kind ] ); ?></span>
		</div>
		<div class="lkbb-top__center">
			<div class="lkbb-devices" role="group" aria-label="<?php esc_attr_e( 'Screen size', 'lekhana-blogger-pro' ); ?>">
				<button type="button" class="lkbb-iconbtn is-active" data-device="desktop" title="<?php esc_attr_e( 'Desktop', 'lekhana-blogger-pro' ); ?>" aria-pressed="true"><?php echo wp_kses( $lkbp_svg( '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Desktop', 'lekhana-blogger-pro' ); ?></span></button>
				<button type="button" class="lkbb-iconbtn" data-device="tablet" title="<?php esc_attr_e( 'Tablet', 'lekhana-blogger-pro' ); ?>" aria-pressed="false"><?php echo wp_kses( $lkbp_svg( '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M11 18h2"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Tablet', 'lekhana-blogger-pro' ); ?></span></button>
				<button type="button" class="lkbb-iconbtn" data-device="mobile" title="<?php esc_attr_e( 'Mobile', 'lekhana-blogger-pro' ); ?>" aria-pressed="false"><?php echo wp_kses( $lkbp_svg( '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Mobile', 'lekhana-blogger-pro' ); ?></span></button>
			</div>
			<span class="lkbb-sep" aria-hidden="true"></span>
			<button type="button" class="lkbb-iconbtn" data-action="undo" title="<?php esc_attr_e( 'Undo (Ctrl+Z)', 'lekhana-blogger-pro' ); ?>" disabled><?php echo wp_kses( $lkbp_svg( '<path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Undo', 'lekhana-blogger-pro' ); ?></span></button>
			<button type="button" class="lkbb-iconbtn" data-action="redo" title="<?php esc_attr_e( 'Redo (Ctrl+Shift+Z)', 'lekhana-blogger-pro' ); ?>" disabled><?php echo wp_kses( $lkbp_svg( '<path d="M15 14l5-5-5-5"/><path d="M20 9H9a5 5 0 0 0 0 10h3"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Redo', 'lekhana-blogger-pro' ); ?></span></button>
			<span class="lkbb-sep" aria-hidden="true"></span>
			<button type="button" class="lkbb-iconbtn" data-action="navigator" title="<?php esc_attr_e( 'Navigator', 'lekhana-blogger-pro' ); ?>" aria-pressed="false"><?php echo wp_kses( $lkbp_svg( '<path d="M4 5h16M8 10h12M8 15h12M12 20h8"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Navigator', 'lekhana-blogger-pro' ); ?></span></button>
			<button type="button" class="lkbb-iconbtn" data-action="page" title="<?php esc_attr_e( 'Template settings', 'lekhana-blogger-pro' ); ?>"><?php echo wp_kses( $lkbp_svg( '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Template settings', 'lekhana-blogger-pro' ); ?></span></button>
			<button type="button" class="lkbb-iconbtn" data-action="globals" title="<?php esc_attr_e( 'Site colors and fonts', 'lekhana-blogger-pro' ); ?>"><?php echo wp_kses( $lkbp_svg( '<circle cx="13.5" cy="6.5" r="1.5"/><circle cx="17.5" cy="10.5" r="1.5"/><circle cx="8.5" cy="7.5" r="1.5"/><circle cx="6.5" cy="12.5" r="1.5"/><path d="M12 2a10 10 0 0 0 0 20c1 0 1.7-.8 1.7-1.7 0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.9.8-1.7 1.7-1.7H16a6 6 0 0 0 6-6C22 6 17.5 2 12 2z"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Site colors and fonts', 'lekhana-blogger-pro' ); ?></span></button>
			<button type="button" class="lkbb-iconbtn" data-action="starters" title="<?php esc_attr_e( 'Add from a starter', 'lekhana-blogger-pro' ); ?>"><?php echo wp_kses( $lkbp_svg( '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M17.5 14v7M14 17.5h7"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Add from a starter', 'lekhana-blogger-pro' ); ?></span></button>
		</div>
		<div class="lkbb-top__right">
			<label class="lkbb-preview-ctx">
				<span><?php esc_html_e( 'Preview with', 'lekhana-blogger-pro' ); ?></span>
				<select id="lkbb-context"></select>
			</label>
			<span class="lkbb-status" id="lkbb-status" role="status" aria-live="polite"></span>
			<a class="lkbb-iconbtn" id="lkbb-open-preview" href="#" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Open a preview in a new tab (saved version)', 'lekhana-blogger-pro' ); ?>"><?php echo wp_kses( $lkbp_svg( '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>' ), $lkbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Preview', 'lekhana-blogger-pro' ); ?></span></a>
			<button type="button" class="button lkbb-save-draft" data-action="save-draft"><?php esc_html_e( 'Save draft', 'lekhana-blogger-pro' ); ?></button>
			<button type="button" class="button button-primary lkbb-publish" data-action="publish"><?php esc_html_e( 'Publish', 'lekhana-blogger-pro' ); ?></button>
		</div>
	</header>
	<div class="lkbb-body">
		<aside class="lkbb-panel" aria-label="<?php esc_attr_e( 'Widgets and settings', 'lekhana-blogger-pro' ); ?>">
			<div class="lkbb-panel__head" id="lkbb-panel-head"></div>
			<div class="lkbb-panel__body" id="lkbb-panel-body"></div>
			<div class="lkbb-panel__foot"><button type="button" class="lkbb-linkbtn" data-action="widgets"><?php esc_html_e( 'All widgets', 'lekhana-blogger-pro' ); ?></button><span class="lkbb-muted" id="lkbb-panel-hint"></span></div>
		</aside>
		<main class="lkbb-stage" id="lkbb-stage">
			<div class="lkbb-frame-wrap" id="lkbb-frame-wrap" data-device="desktop">
				<iframe id="lkbb-frame" title="<?php esc_attr_e( 'Preview of your template', 'lekhana-blogger-pro' ); ?>"></iframe>
				<div class="lkbb-frame-cover" id="lkbb-frame-cover"><span class="lekhana-spinner"></span> <?php esc_html_e( 'Loading the preview…', 'lekhana-blogger-pro' ); ?></div>
			</div>
			<div class="lkbb-shield" id="lkbb-shield" hidden></div>
		</main>
		<aside class="lkbb-navigator" id="lkbb-navigator" hidden aria-label="<?php esc_attr_e( 'Navigator', 'lekhana-blogger-pro' ); ?>">
			<div class="lkbb-navigator__head"><strong><?php esc_html_e( 'Navigator', 'lekhana-blogger-pro' ); ?></strong><button type="button" class="lkbb-iconbtn" data-action="navigator" title="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
			<div class="lkbb-navigator__body" id="lkbb-nav-tree"></div>
		</aside>
	</div>
	<div class="lkbb-ghost" id="lkbb-ghost" hidden></div>
	<div class="lkbb-ctxmenu" id="lkbb-ctxmenu" hidden role="menu"></div>

	<div class="lekhana-modal" id="lkbb-modal-structure" role="dialog" aria-modal="true" aria-labelledby="lkbb-structure-title">
		<div class="lekhana-modal__box">
			<div class="lekhana-modal__head"><h2 id="lkbb-structure-title"><?php esc_html_e( 'Choose the columns of the new section', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
			<div class="lekhana-modal__body"><div class="lkbb-structures" id="lkbb-structures"></div></div>
		</div>
	</div>

	<div class="lekhana-modal" id="lkbb-modal-globals" role="dialog" aria-modal="true" aria-labelledby="lkbb-globals-title">
		<div class="lekhana-modal__box">
			<div class="lekhana-modal__head"><h2 id="lkbb-globals-title"><?php esc_html_e( 'Site colors and fonts', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
			<div class="lekhana-modal__body" id="lkbb-globals-body"></div>
			<div class="lekhana-modal__foot"><button type="button" class="button button-primary" data-action="save-globals"><?php esc_html_e( 'Save site colors and fonts', 'lekhana-blogger-pro' ); ?></button></div>
		</div>
	</div>

	<div class="lekhana-modal" id="lkbb-modal-starters" role="dialog" aria-modal="true" aria-labelledby="lkbb-starters-title">
		<div class="lekhana-modal__box lkbb-wide-modal">
			<div class="lekhana-modal__head"><h2 id="lkbb-starters-title"><?php esc_html_e( 'Add from a starter', 'lekhana-blogger-pro' ); ?></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blogger-pro' ); ?>">&times;</button></div>
			<div class="lekhana-modal__body" id="lkbb-starters-body"></div>
		</div>
	</div>

	<div class="lkbb-restore" id="lkbb-restore" hidden role="alertdialog" aria-labelledby="lkbb-restore-title">
		<strong id="lkbb-restore-title"></strong>
		<p id="lkbb-restore-text"></p>
		<p><button type="button" class="button button-primary" data-action="restore"></button> <button type="button" class="button" data-action="discard"></button></p>
	</div>
	<noscript><p class="lkbb-noscript"><?php esc_html_e( 'The layout builder needs JavaScript. Please turn it on in your browser.', 'lekhana-blogger-pro' ); ?></p></noscript>
</div>
