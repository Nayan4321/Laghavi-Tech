<?php
/**
 * Full-screen layout editor. The editor script (assets/js/builder-editor.js) fills the panels.
 *
 * @package MatamBloggerPro
 */

defined( 'ABSPATH' ) || exit;

$mtbp_tid   = MTBP_Builder_Admin::editing();
$mtbp_kind  = MTBP_Builder::kind( $mtbp_tid );
$mtbp_kinds = MTBP_Builder::kinds();
$mtbp_svg   = static function ( $paths ) {
	return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
};
$mtbp_kses  = MTBP_Builder::svg_kses();
?>
<div id="mtbp-editor" class="mtbp-editor is-loading" data-kind="<?php echo esc_attr( $mtbp_kind ); ?>">
	<header class="mtbp-top">
		<div class="mtbp-top__left">
			<a class="mtbp-iconbtn mtbp-exit" href="<?php echo esc_url( admin_url( 'admin.php?page=matam-builder' ) ); ?>" title="<?php esc_attr_e( 'Back to the templates', 'matam-blogger-pro' ); ?>">
				<?php echo wp_kses( $mtbp_svg( '<path d="M15 6l-6 6 6 6"/>' ), $mtbp_kses ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Back to the templates', 'matam-blogger-pro' ); ?></span>
			</a>
			<label class="screen-reader-text" for="mtbp-title"><?php esc_html_e( 'Template name', 'matam-blogger-pro' ); ?></label>
			<input id="mtbp-title" class="mtbp-title" type="text" value="<?php echo esc_attr( get_the_title( $mtbp_tid ) ); ?>" />
			<span class="mtbp-kind-badge"><?php echo esc_html( $mtbp_kinds[ $mtbp_kind ] ); ?></span>
		</div>
		<div class="mtbp-top__center">
			<div class="mtbp-devices" role="group" aria-label="<?php esc_attr_e( 'Screen size', 'matam-blogger-pro' ); ?>">
				<button type="button" class="mtbp-iconbtn is-active" data-device="desktop" title="<?php esc_attr_e( 'Desktop', 'matam-blogger-pro' ); ?>" aria-pressed="true"><?php echo wp_kses( $mtbp_svg( '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Desktop', 'matam-blogger-pro' ); ?></span></button>
				<button type="button" class="mtbp-iconbtn" data-device="tablet" title="<?php esc_attr_e( 'Tablet', 'matam-blogger-pro' ); ?>" aria-pressed="false"><?php echo wp_kses( $mtbp_svg( '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M11 18h2"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Tablet', 'matam-blogger-pro' ); ?></span></button>
				<button type="button" class="mtbp-iconbtn" data-device="mobile" title="<?php esc_attr_e( 'Mobile', 'matam-blogger-pro' ); ?>" aria-pressed="false"><?php echo wp_kses( $mtbp_svg( '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Mobile', 'matam-blogger-pro' ); ?></span></button>
			</div>
			<span class="mtbp-sep" aria-hidden="true"></span>
			<button type="button" class="mtbp-iconbtn" data-action="undo" title="<?php esc_attr_e( 'Undo (Ctrl+Z)', 'matam-blogger-pro' ); ?>" disabled><?php echo wp_kses( $mtbp_svg( '<path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Undo', 'matam-blogger-pro' ); ?></span></button>
			<button type="button" class="mtbp-iconbtn" data-action="redo" title="<?php esc_attr_e( 'Redo (Ctrl+Shift+Z)', 'matam-blogger-pro' ); ?>" disabled><?php echo wp_kses( $mtbp_svg( '<path d="M15 14l5-5-5-5"/><path d="M20 9H9a5 5 0 0 0 0 10h3"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Redo', 'matam-blogger-pro' ); ?></span></button>
			<span class="mtbp-sep" aria-hidden="true"></span>
			<button type="button" class="mtbp-iconbtn" data-action="navigator" title="<?php esc_attr_e( 'Navigator', 'matam-blogger-pro' ); ?>" aria-pressed="false"><?php echo wp_kses( $mtbp_svg( '<path d="M4 5h16M8 10h12M8 15h12M12 20h8"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Navigator', 'matam-blogger-pro' ); ?></span></button>
			<button type="button" class="mtbp-iconbtn" data-action="page" title="<?php esc_attr_e( 'Template settings', 'matam-blogger-pro' ); ?>"><?php echo wp_kses( $mtbp_svg( '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Template settings', 'matam-blogger-pro' ); ?></span></button>
			<button type="button" class="mtbp-iconbtn" data-action="globals" title="<?php esc_attr_e( 'Site colors and fonts', 'matam-blogger-pro' ); ?>"><?php echo wp_kses( $mtbp_svg( '<circle cx="13.5" cy="6.5" r="1.5"/><circle cx="17.5" cy="10.5" r="1.5"/><circle cx="8.5" cy="7.5" r="1.5"/><circle cx="6.5" cy="12.5" r="1.5"/><path d="M12 2a10 10 0 0 0 0 20c1 0 1.7-.8 1.7-1.7 0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.9.8-1.7 1.7-1.7H16a6 6 0 0 0 6-6C22 6 17.5 2 12 2z"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Site colors and fonts', 'matam-blogger-pro' ); ?></span></button>
			<button type="button" class="mtbp-iconbtn" data-action="starters" title="<?php esc_attr_e( 'Add from a starter', 'matam-blogger-pro' ); ?>"><?php echo wp_kses( $mtbp_svg( '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M17.5 14v7M14 17.5h7"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Add from a starter', 'matam-blogger-pro' ); ?></span></button>
		</div>
		<div class="mtbp-top__right">
			<label class="mtbp-preview-ctx">
				<span><?php esc_html_e( 'Preview with', 'matam-blogger-pro' ); ?></span>
				<select id="mtbp-context"></select>
			</label>
			<span class="mtbp-status" id="mtbp-status" role="status" aria-live="polite"></span>
			<a class="mtbp-iconbtn" id="mtbp-open-preview" href="#" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Open a preview in a new tab (saved version)', 'matam-blogger-pro' ); ?>"><?php echo wp_kses( $mtbp_svg( '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>' ), $mtbp_kses ); ?><span class="screen-reader-text"><?php esc_html_e( 'Preview', 'matam-blogger-pro' ); ?></span></a>
			<button type="button" class="button mtbp-save-draft" data-action="save-draft"><?php esc_html_e( 'Save draft', 'matam-blogger-pro' ); ?></button>
			<button type="button" class="button button-primary mtbp-publish" data-action="publish"><?php esc_html_e( 'Publish', 'matam-blogger-pro' ); ?></button>
		</div>
	</header>
	<div class="mtbp-body">
		<aside class="mtbp-panel" aria-label="<?php esc_attr_e( 'Widgets and settings', 'matam-blogger-pro' ); ?>">
			<div class="mtbp-panel__head" id="mtbp-panel-head"></div>
			<div class="mtbp-panel__body" id="mtbp-panel-body"></div>
			<div class="mtbp-panel__foot"><button type="button" class="mtbp-linkbtn" data-action="widgets"><?php esc_html_e( 'All widgets', 'matam-blogger-pro' ); ?></button><span class="mtbp-muted" id="mtbp-panel-hint"></span></div>
		</aside>
		<main class="mtbp-stage" id="mtbp-stage">
			<div class="mtbp-frame-wrap" id="mtbp-frame-wrap" data-device="desktop">
				<iframe id="mtbp-frame" title="<?php esc_attr_e( 'Preview of your template', 'matam-blogger-pro' ); ?>"></iframe>
				<div class="mtbp-frame-cover" id="mtbp-frame-cover"><span class="matam-spinner"></span> <?php esc_html_e( 'Loading the preview…', 'matam-blogger-pro' ); ?></div>
			</div>
			<div class="mtbp-shield" id="mtbp-shield" hidden></div>
		</main>
		<aside class="mtbp-navigator" id="mtbp-navigator" hidden aria-label="<?php esc_attr_e( 'Navigator', 'matam-blogger-pro' ); ?>">
			<div class="mtbp-navigator__head"><strong><?php esc_html_e( 'Navigator', 'matam-blogger-pro' ); ?></strong><button type="button" class="mtbp-iconbtn" data-action="navigator" title="<?php esc_attr_e( 'Close', 'matam-blogger-pro' ); ?>">&times;</button></div>
			<div class="mtbp-navigator__body" id="mtbp-nav-tree"></div>
		</aside>
	</div>
	<div class="mtbp-ghost" id="mtbp-ghost" hidden></div>
	<div class="mtbp-ctxmenu" id="mtbp-ctxmenu" hidden role="menu"></div>

	<div class="matam-modal" id="mtbp-modal-structure" role="dialog" aria-modal="true" aria-labelledby="mtbp-structure-title">
		<div class="matam-modal__box">
			<div class="matam-modal__head"><h2 id="mtbp-structure-title"><?php esc_html_e( 'Choose the columns of the new section', 'matam-blogger-pro' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blogger-pro' ); ?>">&times;</button></div>
			<div class="matam-modal__body"><div class="mtbp-structures" id="mtbp-structures"></div></div>
		</div>
	</div>

	<div class="matam-modal" id="mtbp-modal-globals" role="dialog" aria-modal="true" aria-labelledby="mtbp-globals-title">
		<div class="matam-modal__box">
			<div class="matam-modal__head"><h2 id="mtbp-globals-title"><?php esc_html_e( 'Site colors and fonts', 'matam-blogger-pro' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blogger-pro' ); ?>">&times;</button></div>
			<div class="matam-modal__body" id="mtbp-globals-body"></div>
			<div class="matam-modal__foot"><button type="button" class="button button-primary" data-action="save-globals"><?php esc_html_e( 'Save site colors and fonts', 'matam-blogger-pro' ); ?></button></div>
		</div>
	</div>

	<div class="matam-modal" id="mtbp-modal-starters" role="dialog" aria-modal="true" aria-labelledby="mtbp-starters-title">
		<div class="matam-modal__box mtbp-wide-modal">
			<div class="matam-modal__head"><h2 id="mtbp-starters-title"><?php esc_html_e( 'Add from a starter', 'matam-blogger-pro' ); ?></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blogger-pro' ); ?>">&times;</button></div>
			<div class="matam-modal__body" id="mtbp-starters-body"></div>
		</div>
	</div>

	<div class="mtbp-restore" id="mtbp-restore" hidden role="alertdialog" aria-labelledby="mtbp-restore-title">
		<strong id="mtbp-restore-title"></strong>
		<p id="mtbp-restore-text"></p>
		<p><button type="button" class="button button-primary" data-action="restore"></button> <button type="button" class="button" data-action="discard"></button></p>
	</div>
	<noscript><p class="mtbp-noscript"><?php esc_html_e( 'The layout builder needs JavaScript. Please turn it on in your browser.', 'matam-blogger-pro' ); ?></p></noscript>
</div>
