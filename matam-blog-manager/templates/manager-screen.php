<?php
/**
 * Posts manager screen: toolbar, filter panel, table shell and the dialogs. assets/js/manager.js
 * fills the table and runs everything.
 *
 * @package MatamBlogManager
 */

defined( 'ABSPATH' ) || exit;

$matam_c      = Matam_Manager::config();
$matam_hier   = array_values( array_filter( $matam_c['taxes'], static function ( $t ) {
	return $t['hier'];
} ) );
$matam_flat   = array_values( array_filter( $matam_c['taxes'], static function ( $t ) {
	return ! $t['hier'];
} ) );
$matam_tax_by = array();
foreach ( $matam_c['taxes'] as $matam_t ) {
	$matam_tax_by[ $matam_t['key'] ] = $matam_t;
}

/**
 * Print a term checklist (hierarchical taxonomy).
 *
 * @param array  $tax  Taxonomy data.
 * @param string $name Input name.
 */
$matam_checklist = static function ( $tax, $name ) {
	$by_parent = array();
	foreach ( $tax['terms'] as $t ) {
		$by_parent[ $t['parent'] ][] = $t;
	}
	$walk = static function ( $parent, $depth ) use ( &$walk, $by_parent, $name ) {
		if ( empty( $by_parent[ $parent ] ) ) {
			return;
		}
		foreach ( $by_parent[ $parent ] as $t ) {
			printf(
				'<label style="--d:%1$d" data-name="%2$s"><input type="checkbox" name="%3$s" value="%4$d" /> %5$s</label>',
				(int) $depth,
				esc_attr( strtolower( $t['name'] ) ),
				esc_attr( $name ),
				(int) $t['id'],
				esc_html( $t['name'] )
			);
			$walk( $t['id'], $depth + 1 );
		}
	};
	echo '<div class="matam-terms" data-terms><input type="search" class="matam-terms__search" placeholder="' . esc_attr__( 'Search…', 'matam-blog-manager' ) . '" aria-label="' . esc_attr__( 'Search terms', 'matam-blog-manager' ) . '" /><div class="matam-terms__list">';
	$walk( 0, 0 );
	echo '</div></div>';
};
?>
<div id="matam-mgr" class="matam-mgr is-loading">
	<nav class="matam-tabs matam-mgr__tabs" data-el="tabs" aria-label="<?php esc_attr_e( 'Status', 'matam-blog-manager' ); ?>"></nav>

	<div class="matam-mgr__bar">
		<div class="matam-mgr__search">
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<label class="screen-reader-text" for="matam-mgr-s"><?php esc_html_e( 'Search posts', 'matam-blog-manager' ); ?></label>
			<input type="search" id="matam-mgr-s" data-el="s" placeholder="<?php esc_attr_e( 'Search posts…', 'matam-blog-manager' ); ?>" autocomplete="off" />
			<label class="screen-reader-text" for="matam-mgr-scope"><?php esc_html_e( 'Search in', 'matam-blog-manager' ); ?></label>
			<select id="matam-mgr-scope" data-el="scope">
				<option value="title"><?php esc_html_e( 'in titles', 'matam-blog-manager' ); ?></option>
				<option value="content"><?php esc_html_e( 'in content', 'matam-blog-manager' ); ?></option>
				<option value="both"><?php esc_html_e( 'in titles and content', 'matam-blog-manager' ); ?></option>
				<option value="author"><?php esc_html_e( 'by author name', 'matam-blog-manager' ); ?></option>
				<option value="terms"><?php esc_html_e( 'by category or tag name', 'matam-blog-manager' ); ?></option>
				<option value="meta"><?php esc_html_e( 'in custom field values', 'matam-blog-manager' ); ?></option>
			</select>
		</div>
		<?php if ( count( $matam_c['types'] ) > 1 ) : ?>
			<label class="screen-reader-text" for="matam-mgr-type"><?php esc_html_e( 'Post type', 'matam-blog-manager' ); ?></label>
			<select id="matam-mgr-type" data-el="type" data-param="type">
				<option value=""><?php esc_html_e( 'All types', 'matam-blog-manager' ); ?></option>
				<?php foreach ( $matam_c['types'] as $matam_t ) : ?>
					<option value="<?php echo esc_attr( $matam_t['key'] ); ?>"><?php echo esc_html( $matam_t['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>
		<button type="button" class="button matam-mgr__btn" data-act="filters" aria-expanded="false" aria-controls="matam-mgr-filters">
			<span class="dashicons dashicons-filter" aria-hidden="true"></span> <?php esc_html_e( 'Filters', 'matam-blog-manager' ); ?> <span class="matam-mgr__num" data-el="fcount" hidden></span>
		</button>
		<span class="matam-mgr__spacer"></span>
		<div class="matam-mgr__pop-wrap">
			<button type="button" class="button matam-mgr__btn" data-act="columns" aria-expanded="false" aria-controls="matam-mgr-cols">
				<span class="dashicons dashicons-columns" aria-hidden="true"></span> <span class="matam-mgr__hide-sm"><?php esc_html_e( 'Columns', 'matam-blog-manager' ); ?></span>
			</button>
			<div class="matam-mgr__pop" id="matam-mgr-cols" data-el="colpop" hidden>
				<p class="matam-mgr__pop-title"><?php esc_html_e( 'Show columns', 'matam-blog-manager' ); ?></p>
				<?php foreach ( $matam_c['columns'] as $matam_col ) : ?>
					<?php
					if ( $matam_col['fixed'] ) {
						continue;
					}
					?>
					<label><input type="checkbox" value="<?php echo esc_attr( $matam_col['key'] ); ?>" data-col /> <?php echo esc_html( $matam_col['label'] ); ?></label>
				<?php endforeach; ?>
				<button type="button" class="button-link" data-act="cols-reset"><?php esc_html_e( 'Back to default', 'matam-blog-manager' ); ?></button>
			</div>
		</div>
	</div>

	<div class="matam-card matam-mgr__filters" id="matam-mgr-filters" data-el="filters" hidden>
		<div class="matam-mgr__fgrid">
			<label><span><?php esc_html_e( 'Author', 'matam-blog-manager' ); ?></span>
				<select data-param="author">
					<option value=""><?php esc_html_e( 'Anyone', 'matam-blog-manager' ); ?></option>
					<?php foreach ( $matam_c['authors'] as $matam_a ) : ?>
						<option value="<?php echo esc_attr( $matam_a['id'] ); ?>"><?php echo esc_html( $matam_a['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<?php if ( isset( $matam_tax_by['category'] ) ) : ?>
				<label><span><?php echo esc_html( $matam_tax_by['category']['singular'] ); ?></span>
					<select data-param="cat">
						<option value=""><?php esc_html_e( 'Any', 'matam-blog-manager' ); ?></option>
						<?php foreach ( $matam_tax_by['category']['terms'] as $matam_t ) : ?>
							<option value="<?php echo esc_attr( $matam_t['id'] ); ?>"><?php echo esc_html( $matam_t['name'] . ' (' . $matam_t['count'] . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<?php if ( isset( $matam_tax_by['post_tag'] ) ) : ?>
				<label><span><?php echo esc_html( $matam_tax_by['post_tag']['singular'] ); ?></span>
					<select data-param="tag">
						<option value=""><?php esc_html_e( 'Any', 'matam-blog-manager' ); ?></option>
						<?php foreach ( $matam_tax_by['post_tag']['terms'] as $matam_t ) : ?>
							<option value="<?php echo esc_attr( $matam_t['id'] ); ?>"><?php echo esc_html( $matam_t['name'] . ' (' . $matam_t['count'] . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<?php
			$matam_other = array_filter(
				$matam_c['taxes'],
				static function ( $t ) {
					return ! in_array( $t['key'], array( 'category', 'post_tag' ), true );
				}
			);
			?>
			<?php if ( $matam_other ) : ?>
				<label><span><?php esc_html_e( 'Other grouping', 'matam-blog-manager' ); ?></span>
					<span class="matam-row matam-mgr__pair">
						<select data-param="tax">
							<option value=""><?php esc_html_e( 'Choose…', 'matam-blog-manager' ); ?></option>
							<?php foreach ( $matam_other as $matam_t ) : ?>
								<option value="<?php echo esc_attr( $matam_t['key'] ); ?>"><?php echo esc_html( $matam_t['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<select data-param="term" aria-label="<?php esc_attr_e( 'Term', 'matam-blog-manager' ); ?>"><option value=""><?php esc_html_e( 'Any', 'matam-blog-manager' ); ?></option></select>
					</span>
				</label>
			<?php endif; ?>
			<label class="matam-mgr__fwide"><span><?php esc_html_e( 'Date', 'matam-blog-manager' ); ?></span>
				<span class="matam-row matam-mgr__pair">
					<select data-param="date_field" aria-label="<?php esc_attr_e( 'Which date', 'matam-blog-manager' ); ?>">
						<option value="date"><?php esc_html_e( 'Published', 'matam-blog-manager' ); ?></option>
						<option value="modified"><?php esc_html_e( 'Last changed', 'matam-blog-manager' ); ?></option>
					</select>
					<input type="date" data-param="date_from" aria-label="<?php esc_attr_e( 'From', 'matam-blog-manager' ); ?>" />
					<span class="matam-muted">–</span>
					<input type="date" data-param="date_to" aria-label="<?php esc_attr_e( 'To', 'matam-blog-manager' ); ?>" />
				</span>
			</label>
			<label><span><?php esc_html_e( 'Featured image', 'matam-blog-manager' ); ?></span>
				<select data-param="thumb">
					<option value=""><?php esc_html_e( 'Any', 'matam-blog-manager' ); ?></option>
					<option value="has"><?php esc_html_e( 'Has an image', 'matam-blog-manager' ); ?></option>
					<option value="none"><?php esc_html_e( 'No image', 'matam-blog-manager' ); ?></option>
				</select>
			</label>
			<label><span><?php esc_html_e( 'Freshness', 'matam-blog-manager' ); ?></span>
				<select data-param="fresh">
					<option value=""><?php esc_html_e( 'Any', 'matam-blog-manager' ); ?></option>
					<?php foreach ( $matam_c['bands'] as $matam_b ) : ?>
						<option value="<?php echo esc_attr( $matam_b['key'] ); ?>"><?php echo esc_html( $matam_b['label'] ); ?></option>
					<?php endforeach; ?>
					<option value="none"><?php esc_html_e( 'Not scored yet', 'matam-blog-manager' ); ?></option>
				</select>
			</label>
			<label><span><?php esc_html_e( 'Layout', 'matam-blog-manager' ); ?></span>
				<select data-param="layout">
					<option value=""><?php esc_html_e( 'Any', 'matam-blog-manager' ); ?></option>
					<option value="default"><?php esc_html_e( 'Default (none chosen)', 'matam-blog-manager' ); ?></option>
					<?php foreach ( $matam_c['layouts'] as $matam_l ) : ?>
						<option value="<?php echo esc_attr( $matam_l['key'] ); ?>"><?php echo esc_html( $matam_l['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><span><?php esc_html_e( 'Expiry', 'matam-blog-manager' ); ?></span>
				<select data-param="expiring">
					<option value=""><?php esc_html_e( 'Any', 'matam-blog-manager' ); ?></option>
					<option value="1"><?php esc_html_e( 'Has an expiry date', 'matam-blog-manager' ); ?></option>
				</select>
			</label>
			<label class="matam-mgr__fwide"><span><?php esc_html_e( 'Custom field', 'matam-blog-manager' ); ?></span>
				<span class="matam-row matam-mgr__pair">
					<input type="text" data-param="meta_key" placeholder="<?php esc_attr_e( 'Field name', 'matam-blog-manager' ); ?>" aria-label="<?php esc_attr_e( 'Field name', 'matam-blog-manager' ); ?>" />
					<select data-param="meta_compare" aria-label="<?php esc_attr_e( 'Compare', 'matam-blog-manager' ); ?>">
						<option value="exists"><?php esc_html_e( 'exists', 'matam-blog-manager' ); ?></option>
						<option value="not_exists"><?php esc_html_e( 'does not exist', 'matam-blog-manager' ); ?></option>
						<option value="eq"><?php esc_html_e( 'is', 'matam-blog-manager' ); ?></option>
						<option value="neq"><?php esc_html_e( 'is not', 'matam-blog-manager' ); ?></option>
						<option value="like"><?php esc_html_e( 'contains', 'matam-blog-manager' ); ?></option>
						<option value="gt"><?php esc_html_e( 'is greater than', 'matam-blog-manager' ); ?></option>
						<option value="lt"><?php esc_html_e( 'is less than', 'matam-blog-manager' ); ?></option>
					</select>
					<input type="text" data-param="meta_value" placeholder="<?php esc_attr_e( 'Value', 'matam-blog-manager' ); ?>" aria-label="<?php esc_attr_e( 'Value', 'matam-blog-manager' ); ?>" />
				</span>
			</label>
			<?php foreach ( $matam_c['filters'] as $matam_f ) : ?>
				<label><span><?php echo esc_html( $matam_f['label'] ); ?></span>
					<?php if ( 'text' === $matam_f['type'] ) : ?>
						<input type="text" data-param="x.<?php echo esc_attr( $matam_f['key'] ); ?>" />
					<?php else : ?>
						<select data-param="x.<?php echo esc_attr( $matam_f['key'] ); ?>">
							<option value=""><?php esc_html_e( 'Any', 'matam-blog-manager' ); ?></option>
							<?php foreach ( $matam_f['options'] as $matam_o ) : ?>
								<option value="<?php echo esc_attr( $matam_o['value'] ); ?>"><?php echo esc_html( $matam_o['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
				</label>
			<?php endforeach; ?>
		</div>
		<div class="matam-mgr__factions">
			<button type="button" class="button-link" data-act="clear"><?php esc_html_e( 'Clear all filters', 'matam-blog-manager' ); ?></button>
		</div>
	</div>

	<div class="matam-mgr__chips" data-el="chips"></div>
	<div class="matam-mgr__banner" data-el="banner" hidden></div>

	<div class="matam-card matam-card--flush matam-mgr__card">
		<div class="matam-mgr__loading" aria-hidden="true"></div>
		<div class="matam-mgr__scroll">
			<table class="matam-table matam-mgr__table">
				<thead data-el="thead"></thead>
				<tbody data-el="tbody"></tbody>
			</table>
		</div>
		<div class="matam-empty" data-el="empty" hidden>
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<p data-el="emptytext"></p>
			<p><button type="button" class="button" data-act="clear"><?php esc_html_e( 'Clear all filters', 'matam-blog-manager' ); ?></button></p>
		</div>
	</div>

	<div class="matam-mgr__foot">
		<span class="matam-muted" data-el="showing" aria-live="polite"></span>
		<label class="matam-mgr__per">
			<select data-el="per" aria-label="<?php esc_attr_e( 'Posts per page', 'matam-blog-manager' ); ?>">
				<option value="20">20</option><option value="50">50</option><option value="100">100</option><option value="200">200</option>
			</select>
			<span class="matam-muted"><?php esc_html_e( 'per page', 'matam-blog-manager' ); ?></span>
		</label>
		<nav class="matam-mgr__pages" data-el="pages" aria-label="<?php esc_attr_e( 'Pages', 'matam-blog-manager' ); ?>"></nav>
	</div>

	<div class="matam-mgr__bulkbar" data-el="bulkbar" hidden role="region" aria-label="<?php esc_attr_e( 'Bulk actions', 'matam-blog-manager' ); ?>">
		<strong data-el="selcount"></strong>
		<div class="matam-mgr__bulkacts" data-el="bulkacts"></div>
		<button type="button" class="button-link matam-mgr__clearsel" data-act="clear-selection"><?php esc_html_e( 'Clear', 'matam-blog-manager' ); ?></button>
	</div>
</div>

<?php /* Bulk edit. */ ?>
<div class="matam-modal" id="matam-bulk-edit" role="dialog" aria-modal="true" aria-labelledby="matam-bulk-edit-title">
	<div class="matam-modal__box matam-modal__box--wide">
		<div class="matam-modal__head"><h2 id="matam-bulk-edit-title"><?php esc_html_e( 'Edit selected posts', 'matam-blog-manager' ); ?> <span class="matam-badge matam-badge--brand" data-el="count"></span></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blog-manager' ); ?>">×</button></div>
		<div class="matam-modal__body">
			<p class="matam-help" style="margin-top:0"><?php esc_html_e( 'Only what you change here is applied. Everything else stays as it is.', 'matam-blog-manager' ); ?></p>
			<?php foreach ( $matam_c['taxes'] as $matam_t ) : ?>
				<div class="matam-be__row" data-tax="<?php echo esc_attr( $matam_t['key'] ); ?>">
					<span class="matam-label"><?php echo esc_html( $matam_t['label'] ); ?></span>
					<div>
						<select data-be="mode" aria-label="<?php echo esc_attr( $matam_t['label'] ); ?>">
							<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
							<option value="add"><?php esc_html_e( 'Add', 'matam-blog-manager' ); ?></option>
							<option value="remove"><?php esc_html_e( 'Remove', 'matam-blog-manager' ); ?></option>
							<option value="set"><?php esc_html_e( 'Replace all with', 'matam-blog-manager' ); ?></option>
						</select>
						<div class="matam-be__pick" hidden>
							<?php
							if ( $matam_t['hier'] ) {
								$matam_checklist( $matam_t, 'be_' . $matam_t['key'] );
							} else {
								echo '<input type="text" class="regular-text" data-be="names" list="matam-dl-' . esc_attr( $matam_t['key'] ) . '" placeholder="' . esc_attr__( 'Names, separated by commas', 'matam-blog-manager' ) . '" />';
							}
							?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
			<div class="matam-be__row">
				<label class="matam-label" for="matam-be-author"><?php esc_html_e( 'Author', 'matam-blog-manager' ); ?></label>
				<div><select id="matam-be-author" data-be="author">
					<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
					<?php foreach ( $matam_c['authors'] as $matam_a ) : ?>
						<option value="<?php echo esc_attr( $matam_a['id'] ); ?>"><?php echo esc_html( $matam_a['name'] ); ?></option>
					<?php endforeach; ?>
				</select></div>
			</div>
			<div class="matam-be__row">
				<label class="matam-label" for="matam-be-status"><?php esc_html_e( 'Status', 'matam-blog-manager' ); ?></label>
				<div><select id="matam-be-status" data-be="status">
					<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
					<?php foreach ( $matam_c['statuses'] as $matam_s ) : ?>
						<?php
						if ( 'future' === $matam_s['key'] ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( $matam_s['key'] ); ?>"><?php echo esc_html( $matam_s['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="matam-help"><?php esc_html_e( 'To publish on future dates, use Schedule.', 'matam-blog-manager' ); ?></p></div>
			</div>
			<div class="matam-be__row">
				<span class="matam-label"><?php esc_html_e( 'Date', 'matam-blog-manager' ); ?></span>
				<div>
					<select data-be="date_mode" aria-label="<?php esc_attr_e( 'Date', 'matam-blog-manager' ); ?>">
						<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
						<option value="set"><?php esc_html_e( 'Set to', 'matam-blog-manager' ); ?></option>
						<option value="shift"><?php esc_html_e( 'Move by a number of days', 'matam-blog-manager' ); ?></option>
					</select>
					<span data-show="date_mode=set" hidden><input type="datetime-local" data-be="date_value" aria-label="<?php esc_attr_e( 'New date', 'matam-blog-manager' ); ?>" /></span>
					<span data-show="date_mode=shift" hidden><input type="number" class="small-text" data-be="date_days" value="7" step="1" aria-label="<?php esc_attr_e( 'Days', 'matam-blog-manager' ); ?>" /> <?php esc_html_e( 'days (use a minus sign to move back, like -30)', 'matam-blog-manager' ); ?></span>
					<p class="matam-help"><?php esc_html_e( 'Published posts moved into the future become scheduled.', 'matam-blog-manager' ); ?></p>
				</div>
			</div>
			<div class="matam-be__row">
				<span class="matam-label"><?php esc_html_e( 'Featured image', 'matam-blog-manager' ); ?></span>
				<div>
					<select data-be="image_mode" aria-label="<?php esc_attr_e( 'Featured image', 'matam-blog-manager' ); ?>">
						<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
						<option value="set"><?php esc_html_e( 'Set for all', 'matam-blog-manager' ); ?></option>
						<option value="missing"><?php esc_html_e( 'Set only where missing', 'matam-blog-manager' ); ?></option>
						<option value="remove"><?php esc_html_e( 'Remove', 'matam-blog-manager' ); ?></option>
					</select>
					<span class="matam-imgpick" data-show="image_mode=set|missing" hidden>
						<img alt="" data-be="image_preview" hidden />
						<input type="hidden" data-be="image_id" value="" />
						<button type="button" class="button" data-act="pick-image"><?php esc_html_e( 'Choose image', 'matam-blog-manager' ); ?></button>
					</span>
				</div>
			</div>
			<div class="matam-be__row">
				<label class="matam-label" for="matam-be-layout"><?php esc_html_e( 'Layout', 'matam-blog-manager' ); ?></label>
				<div><select id="matam-be-layout" data-be="layout">
					<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
					<option value="default"><?php esc_html_e( 'Default (follow the site setting)', 'matam-blog-manager' ); ?></option>
					<?php foreach ( $matam_c['layouts'] as $matam_l ) : ?>
						<option value="<?php echo esc_attr( $matam_l['key'] ); ?>"><?php echo esc_html( $matam_l['label'] ); ?></option>
					<?php endforeach; ?>
				</select></div>
			</div>
			<div class="matam-be__row">
				<label class="matam-label" for="matam-be-comments"><?php esc_html_e( 'Comments', 'matam-blog-manager' ); ?></label>
				<div><select id="matam-be-comments" data-be="comments">
					<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
					<option value="open"><?php esc_html_e( 'Allow', 'matam-blog-manager' ); ?></option>
					<option value="closed"><?php esc_html_e( 'Do not allow', 'matam-blog-manager' ); ?></option>
				</select></div>
			</div>
			<div class="matam-be__row">
				<label class="matam-label" for="matam-be-format"><?php esc_html_e( 'Post format', 'matam-blog-manager' ); ?></label>
				<div><select id="matam-be-format" data-be="format">
					<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
					<?php foreach ( $matam_c['formats'] as $matam_f ) : ?>
						<option value="<?php echo esc_attr( $matam_f['key'] ); ?>"><?php echo esc_html( $matam_f['label'] ); ?></option>
					<?php endforeach; ?>
				</select></div>
			</div>
			<div class="matam-be__row">
				<label class="matam-label" for="matam-be-sticky"><?php esc_html_e( 'Sticky', 'matam-blog-manager' ); ?></label>
				<div><select id="matam-be-sticky" data-be="sticky">
					<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
					<option value="stick"><?php esc_html_e( 'Make sticky (keep at the top of the blog)', 'matam-blog-manager' ); ?></option>
					<option value="unstick"><?php esc_html_e( 'Not sticky', 'matam-blog-manager' ); ?></option>
				</select></div>
			</div>
			<div class="matam-be__row">
				<span class="matam-label"><?php esc_html_e( 'Expiry', 'matam-blog-manager' ); ?></span>
				<div>
					<select data-be="expire_mode" aria-label="<?php esc_attr_e( 'Expiry', 'matam-blog-manager' ); ?>">
						<option value=""><?php esc_html_e( '— No change —', 'matam-blog-manager' ); ?></option>
						<option value="set"><?php esc_html_e( 'Set an expiry', 'matam-blog-manager' ); ?></option>
						<option value="clear"><?php esc_html_e( 'Remove the expiry', 'matam-blog-manager' ); ?></option>
					</select>
					<div class="matam-row" data-show="expire_mode=set" hidden data-expire-fields></div>
				</div>
			</div>
		</div>
		<div class="matam-modal__foot">
			<button type="button" class="button" data-matam-close><?php esc_html_e( 'Cancel', 'matam-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="bulk-edit-apply"><?php esc_html_e( 'Apply changes', 'matam-blog-manager' ); ?></button>
		</div>
	</div>
</div>
<?php foreach ( $matam_flat as $matam_t ) : ?>
	<datalist id="matam-dl-<?php echo esc_attr( $matam_t['key'] ); ?>">
		<?php foreach ( array_slice( $matam_t['terms'], 0, 200 ) as $matam_term ) : ?>
			<option value="<?php echo esc_attr( $matam_term['name'] ); ?>"></option>
		<?php endforeach; ?>
	</datalist>
<?php endforeach; ?>

<?php /* Bulk schedule. */ ?>
<div class="matam-modal" id="matam-bulk-schedule" role="dialog" aria-modal="true" aria-labelledby="matam-bulk-schedule-title">
	<div class="matam-modal__box matam-modal__box--wide">
		<div class="matam-modal__head"><h2 id="matam-bulk-schedule-title"><?php esc_html_e( 'Schedule selected posts', 'matam-blog-manager' ); ?> <span class="matam-badge matam-badge--brand" data-el="count"></span></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blog-manager' ); ?>">×</button></div>
		<div class="matam-modal__body">
			<div class="matam-sch">
				<div class="matam-sch__form">
					<label class="matam-sch__field"><span><?php esc_html_e( 'Publish the first one on', 'matam-blog-manager' ); ?></span><input type="datetime-local" data-sch="start" /></label>
					<div class="matam-sch__field"><span><?php esc_html_e( 'Then one every', 'matam-blog-manager' ); ?></span>
						<span class="matam-row"><input type="number" min="1" value="1" class="small-text" data-sch="every" aria-label="<?php esc_attr_e( 'Interval', 'matam-blog-manager' ); ?>" />
						<select data-sch="unit" aria-label="<?php esc_attr_e( 'Unit', 'matam-blog-manager' ); ?>">
							<option value="minutes"><?php esc_html_e( 'minutes', 'matam-blog-manager' ); ?></option>
							<option value="hours"><?php esc_html_e( 'hours', 'matam-blog-manager' ); ?></option>
							<option value="days" selected><?php esc_html_e( 'days', 'matam-blog-manager' ); ?></option>
						</select></span>
					</div>
					<div class="matam-sch__field"><label><input type="checkbox" data-sch="window" /> <?php esc_html_e( 'Only between these hours', 'matam-blog-manager' ); ?></label>
						<span class="matam-row" data-sch-window hidden>
							<select data-sch="from" aria-label="<?php esc_attr_e( 'From hour', 'matam-blog-manager' ); ?>">
								<?php for ( $matam_h = 0; $matam_h < 24; $matam_h++ ) : ?>
									<option value="<?php echo esc_attr( $matam_h ); ?>" <?php selected( 9, $matam_h ); ?>><?php echo esc_html( wp_date( get_option( 'time_format' ), mktime( $matam_h, 0, 0, 1, 1, 2024 ), new DateTimeZone( 'UTC' ) ) ); ?></option>
								<?php endfor; ?>
							</select>
							<span class="matam-muted">–</span>
							<select data-sch="to" aria-label="<?php esc_attr_e( 'To hour', 'matam-blog-manager' ); ?>">
								<?php for ( $matam_h = 1; $matam_h <= 24; $matam_h++ ) : ?>
									<option value="<?php echo esc_attr( $matam_h ); ?>" <?php selected( 17, $matam_h ); ?>><?php echo esc_html( 24 === $matam_h ? __( 'midnight', 'matam-blog-manager' ) : wp_date( get_option( 'time_format' ), mktime( $matam_h, 0, 0, 1, 1, 2024 ), new DateTimeZone( 'UTC' ) ) ); ?></option>
								<?php endfor; ?>
							</select>
						</span>
					</div>
					<div class="matam-sch__field"><span><?php esc_html_e( 'On these days', 'matam-blog-manager' ); ?></span>
						<span class="matam-sch__days">
							<?php
							global $wp_locale;
							$matam_start = (int) get_option( 'start_of_week', 1 );
							for ( $matam_i = 0; $matam_i < 7; $matam_i++ ) :
								$matam_d = ( $matam_start + $matam_i ) % 7;
								?>
								<label><input type="checkbox" data-sch="day" value="<?php echo esc_attr( $matam_d ); ?>" checked /> <span><?php echo esc_html( $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $matam_d ) ) ); ?></span></label>
							<?php endfor; ?>
						</span>
					</div>
					<div class="matam-sch__field"><span><?php esc_html_e( 'Order', 'matam-blog-manager' ); ?></span>
						<select data-sch="order" aria-label="<?php esc_attr_e( 'Order', 'matam-blog-manager' ); ?>">
							<option value="current"><?php esc_html_e( 'As listed now', 'matam-blog-manager' ); ?></option>
							<option value="oldest"><?php esc_html_e( 'Oldest first', 'matam-blog-manager' ); ?></option>
							<option value="newest"><?php esc_html_e( 'Newest first', 'matam-blog-manager' ); ?></option>
							<option value="random"><?php esc_html_e( 'Random', 'matam-blog-manager' ); ?></option>
						</select>
					</div>
				</div>
				<div class="matam-sch__preview">
					<p class="matam-sch__summary" data-el="plansum"><?php esc_html_e( 'The planned dates show here.', 'matam-blog-manager' ); ?></p>
					<ol class="matam-sch__list" data-el="planlist"></ol>
				</div>
			</div>
		</div>
		<div class="matam-modal__foot">
			<button type="button" class="button" data-matam-close><?php esc_html_e( 'Cancel', 'matam-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="schedule-apply" disabled><?php esc_html_e( 'Schedule posts', 'matam-blog-manager' ); ?></button>
		</div>
	</div>
</div>

<?php /* Bulk status. */ ?>
<div class="matam-modal" id="matam-bulk-status" role="dialog" aria-modal="true" aria-labelledby="matam-bulk-status-title">
	<div class="matam-modal__box">
		<div class="matam-modal__head"><h2 id="matam-bulk-status-title"><?php esc_html_e( 'Change status', 'matam-blog-manager' ); ?> <span class="matam-badge matam-badge--brand" data-el="count"></span></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blog-manager' ); ?>">×</button></div>
		<div class="matam-modal__body">
			<div class="matam-pick matam-statuspick">
				<?php
				$matam_st_desc = array(
					'publish'               => __( 'Live on the site now.', 'matam-blog-manager' ),
					'draft'                 => __( 'Hidden, still being worked on.', 'matam-blog-manager' ),
					'pending'               => __( 'Waiting for an editor to review.', 'matam-blog-manager' ),
					'private'               => __( 'Only visible to logged-in editors.', 'matam-blog-manager' ),
					Matam_Statuses::ARCHIVED => __( 'Kept for your team, hidden from the site.', 'matam-blog-manager' ),
				);
				foreach ( $matam_c['statuses'] as $matam_s ) :
					if ( 'future' === $matam_s['key'] ) {
						continue;
					}
					?>
					<label><input type="radio" name="matam_bulk_status" value="<?php echo esc_attr( $matam_s['key'] ); ?>" /><span class="matam-dot" style="background:<?php echo esc_attr( $matam_s['color'] ); ?>"></span><span class="matam-pick__name"><?php echo esc_html( $matam_s['label'] ); ?></span><span class="matam-pick__desc"><?php echo esc_html( isset( $matam_st_desc[ $matam_s['key'] ] ) ? $matam_st_desc[ $matam_s['key'] ] : '' ); ?></span></label>
				<?php endforeach; ?>
				<label><input type="radio" name="matam_bulk_status" value="schedule" /><span class="matam-dot" style="background:#4f46e5"></span><span class="matam-pick__name"><?php esc_html_e( 'Scheduled', 'matam-blog-manager' ); ?></span><span class="matam-pick__desc"><?php esc_html_e( 'Publish later, at planned dates.', 'matam-blog-manager' ); ?></span></label>
				<label><input type="radio" name="matam_bulk_status" value="trash" /><span class="matam-dot" style="background:#f04438"></span><span class="matam-pick__name"><?php esc_html_e( 'Trash', 'matam-blog-manager' ); ?></span><span class="matam-pick__desc"><?php esc_html_e( 'Can be restored for 30 days.', 'matam-blog-manager' ); ?></span></label>
				<label><input type="radio" name="matam_bulk_status" value="restore" /><span class="matam-dot" style="background:#12b76a"></span><span class="matam-pick__name"><?php esc_html_e( 'Restore', 'matam-blog-manager' ); ?></span><span class="matam-pick__desc"><?php esc_html_e( 'Bring posts back from the trash.', 'matam-blog-manager' ); ?></span></label>
				<label class="matam-statuspick__danger"><input type="radio" name="matam_bulk_status" value="delete" /><span class="matam-dot" style="background:#b42318"></span><span class="matam-pick__name"><?php esc_html_e( 'Delete permanently', 'matam-blog-manager' ); ?></span><span class="matam-pick__desc"><?php esc_html_e( 'Gone for good. Cannot be undone.', 'matam-blog-manager' ); ?></span></label>
			</div>
			<div class="matam-confirm" data-el="delconfirm" hidden>
				<label><input type="checkbox" data-el="delcheck" /> <span data-el="deltext"></span></label>
			</div>
		</div>
		<div class="matam-modal__foot">
			<button type="button" class="button" data-matam-close><?php esc_html_e( 'Cancel', 'matam-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="status-apply" disabled><?php esc_html_e( 'Change status', 'matam-blog-manager' ); ?></button>
		</div>
	</div>
</div>

<?php /* Duplicate. */ ?>
<div class="matam-modal" id="matam-bulk-duplicate" role="dialog" aria-modal="true" aria-labelledby="matam-bulk-duplicate-title">
	<div class="matam-modal__box">
		<div class="matam-modal__head"><h2 id="matam-bulk-duplicate-title"><?php esc_html_e( 'Duplicate', 'matam-blog-manager' ); ?> <span class="matam-badge matam-badge--brand" data-el="count"></span></h2><button type="button" class="matam-close" data-matam-close aria-label="<?php esc_attr_e( 'Close', 'matam-blog-manager' ); ?>">×</button></div>
		<div class="matam-modal__body">
			<?php $matam_dd = Matam_Duplicate::defaults(); ?>
			<div class="matam-be__row">
				<span class="matam-label"><?php esc_html_e( 'Copy', 'matam-blog-manager' ); ?></span>
				<div class="matam-checks matam-checks--col">
					<label><input type="checkbox" data-dup="content" <?php checked( $matam_dd['content'] ); ?> /> <?php esc_html_e( 'Content', 'matam-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="excerpt" <?php checked( $matam_dd['excerpt'] ); ?> /> <?php esc_html_e( 'Excerpt', 'matam-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="image" <?php checked( $matam_dd['image'] ); ?> /> <?php esc_html_e( 'Featured image', 'matam-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="taxonomies" <?php checked( $matam_dd['taxonomies'] ); ?> /> <?php esc_html_e( 'Categories, tags and other groupings', 'matam-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="meta" <?php checked( $matam_dd['meta'] ); ?> /> <?php esc_html_e( 'Custom fields (SEO settings and other plugin data)', 'matam-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="layout" <?php checked( $matam_dd['layout'] ); ?> /> <?php esc_html_e( 'Matam layout', 'matam-blog-manager' ); ?></label>
				</div>
			</div>
			<div class="matam-be__row">
				<label class="matam-label" for="matam-dup-suffix"><?php esc_html_e( 'Add to the title', 'matam-blog-manager' ); ?></label>
				<div><input type="text" id="matam-dup-suffix" data-dup="suffix" value="<?php echo esc_attr( $matam_dd['suffix'] ); ?>" class="regular-text" /></div>
			</div>
			<div class="matam-be__row">
				<label class="matam-label" for="matam-dup-status"><?php esc_html_e( 'Status of the copy', 'matam-blog-manager' ); ?></label>
				<div><select id="matam-dup-status" data-dup="status">
					<?php foreach ( $matam_c['statuses'] as $matam_s ) : ?>
						<?php
						if ( 'future' === $matam_s['key'] ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( $matam_s['key'] ); ?>" <?php selected( $matam_dd['status'], $matam_s['key'] ); ?>><?php echo esc_html( $matam_s['label'] ); ?></option>
					<?php endforeach; ?>
					<option value="same"><?php esc_html_e( 'Same as the original', 'matam-blog-manager' ); ?></option>
				</select></div>
			</div>
			<div class="matam-be__row">
				<span class="matam-label"><?php esc_html_e( 'Author', 'matam-blog-manager' ); ?></span>
				<div class="matam-checks">
					<label><input type="radio" name="matam_dup_author" value="current" data-dup="author" checked /> <?php esc_html_e( 'Me', 'matam-blog-manager' ); ?></label>
					<label><input type="radio" name="matam_dup_author" value="same" data-dup="author" /> <?php esc_html_e( 'Same as the original', 'matam-blog-manager' ); ?></label>
				</div>
			</div>
			<div class="matam-be__row">
				<span class="matam-label"><?php esc_html_e( 'Date', 'matam-blog-manager' ); ?></span>
				<div class="matam-checks">
					<label><input type="radio" name="matam_dup_date" value="now" data-dup="date" checked /> <?php esc_html_e( 'Now', 'matam-blog-manager' ); ?></label>
					<label><input type="radio" name="matam_dup_date" value="same" data-dup="date" /> <?php esc_html_e( 'Same as the original', 'matam-blog-manager' ); ?></label>
				</div>
			</div>
		</div>
		<div class="matam-modal__foot">
			<button type="button" class="button" data-matam-close><?php esc_html_e( 'Cancel', 'matam-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="duplicate-apply"><?php esc_html_e( 'Make copies', 'matam-blog-manager' ); ?></button>
		</div>
	</div>
</div>

<?php /* Progress. */ ?>
<div class="matam-modal" id="matam-bulk-progress" role="dialog" aria-modal="true" aria-labelledby="matam-bulk-progress-title" data-locked>
	<div class="matam-modal__box">
		<div class="matam-modal__head"><h2 id="matam-bulk-progress-title" data-el="ptitle"></h2></div>
		<div class="matam-modal__body">
			<div class="matam-bar matam-progress"><span data-el="pbar" style="width:0"></span></div>
			<p class="matam-progress__text" data-el="ptext" aria-live="polite"></p>
			<div class="matam-progress__failed" data-el="pfailed" hidden></div>
		</div>
		<div class="matam-modal__foot">
			<button type="button" class="button" data-act="progress-stop"><?php esc_html_e( 'Stop', 'matam-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="progress-close" hidden><?php esc_html_e( 'Close', 'matam-blog-manager' ); ?></button>
		</div>
	</div>
</div>
