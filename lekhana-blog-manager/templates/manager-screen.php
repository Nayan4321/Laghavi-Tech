<?php
/**
 * Posts manager screen: toolbar, filter panel, table shell and the dialogs. assets/js/manager.js
 * fills the table and runs everything.
 *
 * @package LekhanaBlogManager
 */

defined( 'ABSPATH' ) || exit;

$lekhana_c      = Lekhana_Manager::config();
$lekhana_hier   = array_values( array_filter( $lekhana_c['taxes'], static function ( $t ) {
	return $t['hier'];
} ) );
$lekhana_flat   = array_values( array_filter( $lekhana_c['taxes'], static function ( $t ) {
	return ! $t['hier'];
} ) );
$lekhana_tax_by = array();
foreach ( $lekhana_c['taxes'] as $lekhana_t ) {
	$lekhana_tax_by[ $lekhana_t['key'] ] = $lekhana_t;
}

/**
 * Print a term checklist (hierarchical taxonomy).
 *
 * @param array  $tax  Taxonomy data.
 * @param string $name Input name.
 */
$lekhana_checklist = static function ( $tax, $name ) {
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
	echo '<div class="lekhana-terms" data-terms><input type="search" class="lekhana-terms__search" placeholder="' . esc_attr__( 'Search…', 'lekhana-blog-manager' ) . '" aria-label="' . esc_attr__( 'Search terms', 'lekhana-blog-manager' ) . '" /><div class="lekhana-terms__list">';
	$walk( 0, 0 );
	echo '</div></div>';
};
?>
<div id="lekhana-mgr" class="lekhana-mgr is-loading">
	<nav class="lekhana-tabs lekhana-mgr__tabs" data-el="tabs" aria-label="<?php esc_attr_e( 'Status', 'lekhana-blog-manager' ); ?>"></nav>

	<div class="lekhana-mgr__bar">
		<div class="lekhana-mgr__search">
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<label class="screen-reader-text" for="lekhana-mgr-s"><?php esc_html_e( 'Search posts', 'lekhana-blog-manager' ); ?></label>
			<input type="search" id="lekhana-mgr-s" data-el="s" placeholder="<?php esc_attr_e( 'Search posts…', 'lekhana-blog-manager' ); ?>" autocomplete="off" />
			<label class="screen-reader-text" for="lekhana-mgr-scope"><?php esc_html_e( 'Search in', 'lekhana-blog-manager' ); ?></label>
			<select id="lekhana-mgr-scope" data-el="scope">
				<option value="title"><?php esc_html_e( 'in titles', 'lekhana-blog-manager' ); ?></option>
				<option value="content"><?php esc_html_e( 'in content', 'lekhana-blog-manager' ); ?></option>
				<option value="both"><?php esc_html_e( 'in titles and content', 'lekhana-blog-manager' ); ?></option>
				<option value="author"><?php esc_html_e( 'by author name', 'lekhana-blog-manager' ); ?></option>
				<option value="terms"><?php esc_html_e( 'by category or tag name', 'lekhana-blog-manager' ); ?></option>
				<option value="meta"><?php esc_html_e( 'in custom field values', 'lekhana-blog-manager' ); ?></option>
			</select>
		</div>
		<?php if ( count( $lekhana_c['types'] ) > 1 ) : ?>
			<label class="screen-reader-text" for="lekhana-mgr-type"><?php esc_html_e( 'Post type', 'lekhana-blog-manager' ); ?></label>
			<select id="lekhana-mgr-type" data-el="type" data-param="type">
				<option value=""><?php esc_html_e( 'All types', 'lekhana-blog-manager' ); ?></option>
				<?php foreach ( $lekhana_c['types'] as $lekhana_t ) : ?>
					<option value="<?php echo esc_attr( $lekhana_t['key'] ); ?>"><?php echo esc_html( $lekhana_t['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php endif; ?>
		<button type="button" class="button lekhana-mgr__btn" data-act="filters" aria-expanded="false" aria-controls="lekhana-mgr-filters">
			<span class="dashicons dashicons-filter" aria-hidden="true"></span> <?php esc_html_e( 'Filters', 'lekhana-blog-manager' ); ?> <span class="lekhana-mgr__num" data-el="fcount" hidden></span>
		</button>
		<span class="lekhana-mgr__spacer"></span>
		<div class="lekhana-mgr__pop-wrap">
			<button type="button" class="button lekhana-mgr__btn" data-act="columns" aria-expanded="false" aria-controls="lekhana-mgr-cols">
				<span class="dashicons dashicons-columns" aria-hidden="true"></span> <span class="lekhana-mgr__hide-sm"><?php esc_html_e( 'Columns', 'lekhana-blog-manager' ); ?></span>
			</button>
			<div class="lekhana-mgr__pop" id="lekhana-mgr-cols" data-el="colpop" hidden>
				<p class="lekhana-mgr__pop-title"><?php esc_html_e( 'Show columns', 'lekhana-blog-manager' ); ?></p>
				<?php foreach ( $lekhana_c['columns'] as $lekhana_col ) : ?>
					<?php
					if ( $lekhana_col['fixed'] ) {
						continue;
					}
					?>
					<label><input type="checkbox" value="<?php echo esc_attr( $lekhana_col['key'] ); ?>" data-col /> <?php echo esc_html( $lekhana_col['label'] ); ?></label>
				<?php endforeach; ?>
				<button type="button" class="button-link" data-act="cols-reset"><?php esc_html_e( 'Back to default', 'lekhana-blog-manager' ); ?></button>
			</div>
		</div>
	</div>

	<div class="lekhana-card lekhana-mgr__filters" id="lekhana-mgr-filters" data-el="filters" hidden>
		<div class="lekhana-mgr__fgrid">
			<label><span><?php esc_html_e( 'Author', 'lekhana-blog-manager' ); ?></span>
				<select data-param="author">
					<option value=""><?php esc_html_e( 'Anyone', 'lekhana-blog-manager' ); ?></option>
					<?php foreach ( $lekhana_c['authors'] as $lekhana_a ) : ?>
						<option value="<?php echo esc_attr( $lekhana_a['id'] ); ?>"><?php echo esc_html( $lekhana_a['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<?php if ( isset( $lekhana_tax_by['category'] ) ) : ?>
				<label><span><?php echo esc_html( $lekhana_tax_by['category']['singular'] ); ?></span>
					<select data-param="cat">
						<option value=""><?php esc_html_e( 'Any', 'lekhana-blog-manager' ); ?></option>
						<?php foreach ( $lekhana_tax_by['category']['terms'] as $lekhana_t ) : ?>
							<option value="<?php echo esc_attr( $lekhana_t['id'] ); ?>"><?php echo esc_html( $lekhana_t['name'] . ' (' . $lekhana_t['count'] . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<?php if ( isset( $lekhana_tax_by['post_tag'] ) ) : ?>
				<label><span><?php echo esc_html( $lekhana_tax_by['post_tag']['singular'] ); ?></span>
					<select data-param="tag">
						<option value=""><?php esc_html_e( 'Any', 'lekhana-blog-manager' ); ?></option>
						<?php foreach ( $lekhana_tax_by['post_tag']['terms'] as $lekhana_t ) : ?>
							<option value="<?php echo esc_attr( $lekhana_t['id'] ); ?>"><?php echo esc_html( $lekhana_t['name'] . ' (' . $lekhana_t['count'] . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<?php
			$lekhana_other = array_filter(
				$lekhana_c['taxes'],
				static function ( $t ) {
					return ! in_array( $t['key'], array( 'category', 'post_tag' ), true );
				}
			);
			?>
			<?php if ( $lekhana_other ) : ?>
				<label><span><?php esc_html_e( 'Other grouping', 'lekhana-blog-manager' ); ?></span>
					<span class="lekhana-row lekhana-mgr__pair">
						<select data-param="tax">
							<option value=""><?php esc_html_e( 'Choose…', 'lekhana-blog-manager' ); ?></option>
							<?php foreach ( $lekhana_other as $lekhana_t ) : ?>
								<option value="<?php echo esc_attr( $lekhana_t['key'] ); ?>"><?php echo esc_html( $lekhana_t['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<select data-param="term" aria-label="<?php esc_attr_e( 'Term', 'lekhana-blog-manager' ); ?>"><option value=""><?php esc_html_e( 'Any', 'lekhana-blog-manager' ); ?></option></select>
					</span>
				</label>
			<?php endif; ?>
			<label class="lekhana-mgr__fwide"><span><?php esc_html_e( 'Date', 'lekhana-blog-manager' ); ?></span>
				<span class="lekhana-row lekhana-mgr__pair">
					<select data-param="date_field" aria-label="<?php esc_attr_e( 'Which date', 'lekhana-blog-manager' ); ?>">
						<option value="date"><?php esc_html_e( 'Published', 'lekhana-blog-manager' ); ?></option>
						<option value="modified"><?php esc_html_e( 'Last changed', 'lekhana-blog-manager' ); ?></option>
					</select>
					<input type="date" data-param="date_from" aria-label="<?php esc_attr_e( 'From', 'lekhana-blog-manager' ); ?>" />
					<span class="lekhana-muted">–</span>
					<input type="date" data-param="date_to" aria-label="<?php esc_attr_e( 'To', 'lekhana-blog-manager' ); ?>" />
				</span>
			</label>
			<label><span><?php esc_html_e( 'Featured image', 'lekhana-blog-manager' ); ?></span>
				<select data-param="thumb">
					<option value=""><?php esc_html_e( 'Any', 'lekhana-blog-manager' ); ?></option>
					<option value="has"><?php esc_html_e( 'Has an image', 'lekhana-blog-manager' ); ?></option>
					<option value="none"><?php esc_html_e( 'No image', 'lekhana-blog-manager' ); ?></option>
				</select>
			</label>
			<label><span><?php esc_html_e( 'Freshness', 'lekhana-blog-manager' ); ?></span>
				<select data-param="fresh">
					<option value=""><?php esc_html_e( 'Any', 'lekhana-blog-manager' ); ?></option>
					<?php foreach ( $lekhana_c['bands'] as $lekhana_b ) : ?>
						<option value="<?php echo esc_attr( $lekhana_b['key'] ); ?>"><?php echo esc_html( $lekhana_b['label'] ); ?></option>
					<?php endforeach; ?>
					<option value="none"><?php esc_html_e( 'Not scored yet', 'lekhana-blog-manager' ); ?></option>
				</select>
			</label>
			<label><span><?php esc_html_e( 'Layout', 'lekhana-blog-manager' ); ?></span>
				<select data-param="layout">
					<option value=""><?php esc_html_e( 'Any', 'lekhana-blog-manager' ); ?></option>
					<option value="default"><?php esc_html_e( 'Default (none chosen)', 'lekhana-blog-manager' ); ?></option>
					<?php foreach ( $lekhana_c['layouts'] as $lekhana_l ) : ?>
						<option value="<?php echo esc_attr( $lekhana_l['key'] ); ?>"><?php echo esc_html( $lekhana_l['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><span><?php esc_html_e( 'Expiry', 'lekhana-blog-manager' ); ?></span>
				<select data-param="expiring">
					<option value=""><?php esc_html_e( 'Any', 'lekhana-blog-manager' ); ?></option>
					<option value="1"><?php esc_html_e( 'Has an expiry date', 'lekhana-blog-manager' ); ?></option>
				</select>
			</label>
			<label class="lekhana-mgr__fwide"><span><?php esc_html_e( 'Custom field', 'lekhana-blog-manager' ); ?></span>
				<span class="lekhana-row lekhana-mgr__pair">
					<input type="text" data-param="meta_key" placeholder="<?php esc_attr_e( 'Field name', 'lekhana-blog-manager' ); ?>" aria-label="<?php esc_attr_e( 'Field name', 'lekhana-blog-manager' ); ?>" />
					<select data-param="meta_compare" aria-label="<?php esc_attr_e( 'Compare', 'lekhana-blog-manager' ); ?>">
						<option value="exists"><?php esc_html_e( 'exists', 'lekhana-blog-manager' ); ?></option>
						<option value="not_exists"><?php esc_html_e( 'does not exist', 'lekhana-blog-manager' ); ?></option>
						<option value="eq"><?php esc_html_e( 'is', 'lekhana-blog-manager' ); ?></option>
						<option value="neq"><?php esc_html_e( 'is not', 'lekhana-blog-manager' ); ?></option>
						<option value="like"><?php esc_html_e( 'contains', 'lekhana-blog-manager' ); ?></option>
						<option value="gt"><?php esc_html_e( 'is greater than', 'lekhana-blog-manager' ); ?></option>
						<option value="lt"><?php esc_html_e( 'is less than', 'lekhana-blog-manager' ); ?></option>
					</select>
					<input type="text" data-param="meta_value" placeholder="<?php esc_attr_e( 'Value', 'lekhana-blog-manager' ); ?>" aria-label="<?php esc_attr_e( 'Value', 'lekhana-blog-manager' ); ?>" />
				</span>
			</label>
			<?php foreach ( $lekhana_c['filters'] as $lekhana_f ) : ?>
				<label><span><?php echo esc_html( $lekhana_f['label'] ); ?></span>
					<?php if ( 'text' === $lekhana_f['type'] ) : ?>
						<input type="text" data-param="x.<?php echo esc_attr( $lekhana_f['key'] ); ?>" />
					<?php else : ?>
						<select data-param="x.<?php echo esc_attr( $lekhana_f['key'] ); ?>">
							<option value=""><?php esc_html_e( 'Any', 'lekhana-blog-manager' ); ?></option>
							<?php foreach ( $lekhana_f['options'] as $lekhana_o ) : ?>
								<option value="<?php echo esc_attr( $lekhana_o['value'] ); ?>"><?php echo esc_html( $lekhana_o['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
				</label>
			<?php endforeach; ?>
		</div>
		<div class="lekhana-mgr__factions">
			<button type="button" class="button-link" data-act="clear"><?php esc_html_e( 'Clear all filters', 'lekhana-blog-manager' ); ?></button>
		</div>
	</div>

	<div class="lekhana-mgr__chips" data-el="chips"></div>
	<div class="lekhana-mgr__banner" data-el="banner" hidden></div>

	<div class="lekhana-card lekhana-card--flush lekhana-mgr__card">
		<div class="lekhana-mgr__loading" aria-hidden="true"></div>
		<div class="lekhana-mgr__scroll">
			<table class="lekhana-table lekhana-mgr__table">
				<thead data-el="thead"></thead>
				<tbody data-el="tbody"></tbody>
			</table>
		</div>
		<div class="lekhana-empty" data-el="empty" hidden>
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<p data-el="emptytext"></p>
			<p><button type="button" class="button" data-act="clear"><?php esc_html_e( 'Clear all filters', 'lekhana-blog-manager' ); ?></button></p>
		</div>
	</div>

	<div class="lekhana-mgr__foot">
		<span class="lekhana-muted" data-el="showing" aria-live="polite"></span>
		<label class="lekhana-mgr__per">
			<select data-el="per" aria-label="<?php esc_attr_e( 'Posts per page', 'lekhana-blog-manager' ); ?>">
				<option value="20">20</option><option value="50">50</option><option value="100">100</option><option value="200">200</option>
			</select>
			<span class="lekhana-muted"><?php esc_html_e( 'per page', 'lekhana-blog-manager' ); ?></span>
		</label>
		<nav class="lekhana-mgr__pages" data-el="pages" aria-label="<?php esc_attr_e( 'Pages', 'lekhana-blog-manager' ); ?>"></nav>
	</div>

	<div class="lekhana-mgr__bulkbar" data-el="bulkbar" hidden role="region" aria-label="<?php esc_attr_e( 'Bulk actions', 'lekhana-blog-manager' ); ?>">
		<strong data-el="selcount"></strong>
		<div class="lekhana-mgr__bulkacts" data-el="bulkacts"></div>
		<button type="button" class="button-link lekhana-mgr__clearsel" data-act="clear-selection"><?php esc_html_e( 'Clear', 'lekhana-blog-manager' ); ?></button>
	</div>
</div>

<?php /* Bulk edit. */ ?>
<div class="lekhana-modal" id="lekhana-bulk-edit" role="dialog" aria-modal="true" aria-labelledby="lekhana-bulk-edit-title">
	<div class="lekhana-modal__box lekhana-modal__box--wide">
		<div class="lekhana-modal__head"><h2 id="lekhana-bulk-edit-title"><?php esc_html_e( 'Edit selected posts', 'lekhana-blog-manager' ); ?> <span class="lekhana-badge lekhana-badge--brand" data-el="count"></span></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blog-manager' ); ?>">×</button></div>
		<div class="lekhana-modal__body">
			<p class="lekhana-help" style="margin-top:0"><?php esc_html_e( 'Only what you change here is applied. Everything else stays as it is.', 'lekhana-blog-manager' ); ?></p>
			<?php foreach ( $lekhana_c['taxes'] as $lekhana_t ) : ?>
				<div class="lekhana-be__row" data-tax="<?php echo esc_attr( $lekhana_t['key'] ); ?>">
					<span class="lekhana-label"><?php echo esc_html( $lekhana_t['label'] ); ?></span>
					<div>
						<select data-be="mode" aria-label="<?php echo esc_attr( $lekhana_t['label'] ); ?>">
							<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
							<option value="add"><?php esc_html_e( 'Add', 'lekhana-blog-manager' ); ?></option>
							<option value="remove"><?php esc_html_e( 'Remove', 'lekhana-blog-manager' ); ?></option>
							<option value="set"><?php esc_html_e( 'Replace all with', 'lekhana-blog-manager' ); ?></option>
						</select>
						<div class="lekhana-be__pick" hidden>
							<?php
							if ( $lekhana_t['hier'] ) {
								$lekhana_checklist( $lekhana_t, 'be_' . $lekhana_t['key'] );
							} else {
								echo '<input type="text" class="regular-text" data-be="names" list="lekhana-dl-' . esc_attr( $lekhana_t['key'] ) . '" placeholder="' . esc_attr__( 'Names, separated by commas', 'lekhana-blog-manager' ) . '" />';
							}
							?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
			<div class="lekhana-be__row">
				<label class="lekhana-label" for="lekhana-be-author"><?php esc_html_e( 'Author', 'lekhana-blog-manager' ); ?></label>
				<div><select id="lekhana-be-author" data-be="author">
					<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
					<?php foreach ( $lekhana_c['authors'] as $lekhana_a ) : ?>
						<option value="<?php echo esc_attr( $lekhana_a['id'] ); ?>"><?php echo esc_html( $lekhana_a['name'] ); ?></option>
					<?php endforeach; ?>
				</select></div>
			</div>
			<div class="lekhana-be__row">
				<label class="lekhana-label" for="lekhana-be-status"><?php esc_html_e( 'Status', 'lekhana-blog-manager' ); ?></label>
				<div><select id="lekhana-be-status" data-be="status">
					<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
					<?php foreach ( $lekhana_c['statuses'] as $lekhana_s ) : ?>
						<?php
						if ( 'future' === $lekhana_s['key'] ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( $lekhana_s['key'] ); ?>"><?php echo esc_html( $lekhana_s['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="lekhana-help"><?php esc_html_e( 'To publish on future dates, use Schedule.', 'lekhana-blog-manager' ); ?></p></div>
			</div>
			<div class="lekhana-be__row">
				<span class="lekhana-label"><?php esc_html_e( 'Date', 'lekhana-blog-manager' ); ?></span>
				<div>
					<select data-be="date_mode" aria-label="<?php esc_attr_e( 'Date', 'lekhana-blog-manager' ); ?>">
						<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
						<option value="set"><?php esc_html_e( 'Set to', 'lekhana-blog-manager' ); ?></option>
						<option value="shift"><?php esc_html_e( 'Move by a number of days', 'lekhana-blog-manager' ); ?></option>
					</select>
					<span data-show="date_mode=set" hidden><input type="datetime-local" data-be="date_value" aria-label="<?php esc_attr_e( 'New date', 'lekhana-blog-manager' ); ?>" /></span>
					<span data-show="date_mode=shift" hidden><input type="number" class="small-text" data-be="date_days" value="7" step="1" aria-label="<?php esc_attr_e( 'Days', 'lekhana-blog-manager' ); ?>" /> <?php esc_html_e( 'days (use a minus sign to move back, like -30)', 'lekhana-blog-manager' ); ?></span>
					<p class="lekhana-help"><?php esc_html_e( 'Published posts moved into the future become scheduled.', 'lekhana-blog-manager' ); ?></p>
				</div>
			</div>
			<div class="lekhana-be__row">
				<span class="lekhana-label"><?php esc_html_e( 'Featured image', 'lekhana-blog-manager' ); ?></span>
				<div>
					<select data-be="image_mode" aria-label="<?php esc_attr_e( 'Featured image', 'lekhana-blog-manager' ); ?>">
						<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
						<option value="set"><?php esc_html_e( 'Set for all', 'lekhana-blog-manager' ); ?></option>
						<option value="missing"><?php esc_html_e( 'Set only where missing', 'lekhana-blog-manager' ); ?></option>
						<option value="remove"><?php esc_html_e( 'Remove', 'lekhana-blog-manager' ); ?></option>
					</select>
					<span class="lekhana-imgpick" data-show="image_mode=set|missing" hidden>
						<img alt="" data-be="image_preview" hidden />
						<input type="hidden" data-be="image_id" value="" />
						<button type="button" class="button" data-act="pick-image"><?php esc_html_e( 'Choose image', 'lekhana-blog-manager' ); ?></button>
					</span>
				</div>
			</div>
			<div class="lekhana-be__row">
				<label class="lekhana-label" for="lekhana-be-layout"><?php esc_html_e( 'Layout', 'lekhana-blog-manager' ); ?></label>
				<div><select id="lekhana-be-layout" data-be="layout">
					<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
					<option value="default"><?php esc_html_e( 'Default (follow the site setting)', 'lekhana-blog-manager' ); ?></option>
					<?php foreach ( $lekhana_c['layouts'] as $lekhana_l ) : ?>
						<option value="<?php echo esc_attr( $lekhana_l['key'] ); ?>"><?php echo esc_html( $lekhana_l['label'] ); ?></option>
					<?php endforeach; ?>
				</select></div>
			</div>
			<div class="lekhana-be__row">
				<label class="lekhana-label" for="lekhana-be-comments"><?php esc_html_e( 'Comments', 'lekhana-blog-manager' ); ?></label>
				<div><select id="lekhana-be-comments" data-be="comments">
					<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
					<option value="open"><?php esc_html_e( 'Allow', 'lekhana-blog-manager' ); ?></option>
					<option value="closed"><?php esc_html_e( 'Do not allow', 'lekhana-blog-manager' ); ?></option>
				</select></div>
			</div>
			<div class="lekhana-be__row">
				<label class="lekhana-label" for="lekhana-be-format"><?php esc_html_e( 'Post format', 'lekhana-blog-manager' ); ?></label>
				<div><select id="lekhana-be-format" data-be="format">
					<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
					<?php foreach ( $lekhana_c['formats'] as $lekhana_f ) : ?>
						<option value="<?php echo esc_attr( $lekhana_f['key'] ); ?>"><?php echo esc_html( $lekhana_f['label'] ); ?></option>
					<?php endforeach; ?>
				</select></div>
			</div>
			<div class="lekhana-be__row">
				<label class="lekhana-label" for="lekhana-be-sticky"><?php esc_html_e( 'Sticky', 'lekhana-blog-manager' ); ?></label>
				<div><select id="lekhana-be-sticky" data-be="sticky">
					<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
					<option value="stick"><?php esc_html_e( 'Make sticky (keep at the top of the blog)', 'lekhana-blog-manager' ); ?></option>
					<option value="unstick"><?php esc_html_e( 'Not sticky', 'lekhana-blog-manager' ); ?></option>
				</select></div>
			</div>
			<div class="lekhana-be__row">
				<span class="lekhana-label"><?php esc_html_e( 'Expiry', 'lekhana-blog-manager' ); ?></span>
				<div>
					<select data-be="expire_mode" aria-label="<?php esc_attr_e( 'Expiry', 'lekhana-blog-manager' ); ?>">
						<option value=""><?php esc_html_e( '— No change —', 'lekhana-blog-manager' ); ?></option>
						<option value="set"><?php esc_html_e( 'Set an expiry', 'lekhana-blog-manager' ); ?></option>
						<option value="clear"><?php esc_html_e( 'Remove the expiry', 'lekhana-blog-manager' ); ?></option>
					</select>
					<div class="lekhana-row" data-show="expire_mode=set" hidden data-expire-fields></div>
				</div>
			</div>
		</div>
		<div class="lekhana-modal__foot">
			<button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="bulk-edit-apply"><?php esc_html_e( 'Apply changes', 'lekhana-blog-manager' ); ?></button>
		</div>
	</div>
</div>
<?php foreach ( $lekhana_flat as $lekhana_t ) : ?>
	<datalist id="lekhana-dl-<?php echo esc_attr( $lekhana_t['key'] ); ?>">
		<?php foreach ( array_slice( $lekhana_t['terms'], 0, 200 ) as $lekhana_term ) : ?>
			<option value="<?php echo esc_attr( $lekhana_term['name'] ); ?>"></option>
		<?php endforeach; ?>
	</datalist>
<?php endforeach; ?>

<?php /* Bulk schedule. */ ?>
<div class="lekhana-modal" id="lekhana-bulk-schedule" role="dialog" aria-modal="true" aria-labelledby="lekhana-bulk-schedule-title">
	<div class="lekhana-modal__box lekhana-modal__box--wide">
		<div class="lekhana-modal__head"><h2 id="lekhana-bulk-schedule-title"><?php esc_html_e( 'Schedule selected posts', 'lekhana-blog-manager' ); ?> <span class="lekhana-badge lekhana-badge--brand" data-el="count"></span></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blog-manager' ); ?>">×</button></div>
		<div class="lekhana-modal__body">
			<div class="lekhana-sch">
				<div class="lekhana-sch__form">
					<label class="lekhana-sch__field"><span><?php esc_html_e( 'Publish the first one on', 'lekhana-blog-manager' ); ?></span><input type="datetime-local" data-sch="start" /></label>
					<div class="lekhana-sch__field"><span><?php esc_html_e( 'Then one every', 'lekhana-blog-manager' ); ?></span>
						<span class="lekhana-row"><input type="number" min="1" value="1" class="small-text" data-sch="every" aria-label="<?php esc_attr_e( 'Interval', 'lekhana-blog-manager' ); ?>" />
						<select data-sch="unit" aria-label="<?php esc_attr_e( 'Unit', 'lekhana-blog-manager' ); ?>">
							<option value="minutes"><?php esc_html_e( 'minutes', 'lekhana-blog-manager' ); ?></option>
							<option value="hours"><?php esc_html_e( 'hours', 'lekhana-blog-manager' ); ?></option>
							<option value="days" selected><?php esc_html_e( 'days', 'lekhana-blog-manager' ); ?></option>
						</select></span>
					</div>
					<div class="lekhana-sch__field"><label><input type="checkbox" data-sch="window" /> <?php esc_html_e( 'Only between these hours', 'lekhana-blog-manager' ); ?></label>
						<span class="lekhana-row" data-sch-window hidden>
							<select data-sch="from" aria-label="<?php esc_attr_e( 'From hour', 'lekhana-blog-manager' ); ?>">
								<?php for ( $lekhana_h = 0; $lekhana_h < 24; $lekhana_h++ ) : ?>
									<option value="<?php echo esc_attr( $lekhana_h ); ?>" <?php selected( 9, $lekhana_h ); ?>><?php echo esc_html( wp_date( get_option( 'time_format' ), mktime( $lekhana_h, 0, 0, 1, 1, 2024 ), new DateTimeZone( 'UTC' ) ) ); ?></option>
								<?php endfor; ?>
							</select>
							<span class="lekhana-muted">–</span>
							<select data-sch="to" aria-label="<?php esc_attr_e( 'To hour', 'lekhana-blog-manager' ); ?>">
								<?php for ( $lekhana_h = 1; $lekhana_h <= 24; $lekhana_h++ ) : ?>
									<option value="<?php echo esc_attr( $lekhana_h ); ?>" <?php selected( 17, $lekhana_h ); ?>><?php echo esc_html( 24 === $lekhana_h ? __( 'midnight', 'lekhana-blog-manager' ) : wp_date( get_option( 'time_format' ), mktime( $lekhana_h, 0, 0, 1, 1, 2024 ), new DateTimeZone( 'UTC' ) ) ); ?></option>
								<?php endfor; ?>
							</select>
						</span>
					</div>
					<div class="lekhana-sch__field"><span><?php esc_html_e( 'On these days', 'lekhana-blog-manager' ); ?></span>
						<span class="lekhana-sch__days">
							<?php
							global $wp_locale;
							$lekhana_start = (int) get_option( 'start_of_week', 1 );
							for ( $lekhana_i = 0; $lekhana_i < 7; $lekhana_i++ ) :
								$lekhana_d = ( $lekhana_start + $lekhana_i ) % 7;
								?>
								<label><input type="checkbox" data-sch="day" value="<?php echo esc_attr( $lekhana_d ); ?>" checked /> <span><?php echo esc_html( $wp_locale->get_weekday_abbrev( $wp_locale->get_weekday( $lekhana_d ) ) ); ?></span></label>
							<?php endfor; ?>
						</span>
					</div>
					<div class="lekhana-sch__field"><span><?php esc_html_e( 'Order', 'lekhana-blog-manager' ); ?></span>
						<select data-sch="order" aria-label="<?php esc_attr_e( 'Order', 'lekhana-blog-manager' ); ?>">
							<option value="current"><?php esc_html_e( 'As listed now', 'lekhana-blog-manager' ); ?></option>
							<option value="oldest"><?php esc_html_e( 'Oldest first', 'lekhana-blog-manager' ); ?></option>
							<option value="newest"><?php esc_html_e( 'Newest first', 'lekhana-blog-manager' ); ?></option>
							<option value="random"><?php esc_html_e( 'Random', 'lekhana-blog-manager' ); ?></option>
						</select>
					</div>
				</div>
				<div class="lekhana-sch__preview">
					<p class="lekhana-sch__summary" data-el="plansum"><?php esc_html_e( 'The planned dates show here.', 'lekhana-blog-manager' ); ?></p>
					<ol class="lekhana-sch__list" data-el="planlist"></ol>
				</div>
			</div>
		</div>
		<div class="lekhana-modal__foot">
			<button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="schedule-apply" disabled><?php esc_html_e( 'Schedule posts', 'lekhana-blog-manager' ); ?></button>
		</div>
	</div>
</div>

<?php /* Bulk status. */ ?>
<div class="lekhana-modal" id="lekhana-bulk-status" role="dialog" aria-modal="true" aria-labelledby="lekhana-bulk-status-title">
	<div class="lekhana-modal__box">
		<div class="lekhana-modal__head"><h2 id="lekhana-bulk-status-title"><?php esc_html_e( 'Change status', 'lekhana-blog-manager' ); ?> <span class="lekhana-badge lekhana-badge--brand" data-el="count"></span></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blog-manager' ); ?>">×</button></div>
		<div class="lekhana-modal__body">
			<div class="lekhana-pick lekhana-statuspick">
				<?php
				$lekhana_st_desc = array(
					'publish'               => __( 'Live on the site now.', 'lekhana-blog-manager' ),
					'draft'                 => __( 'Hidden, still being worked on.', 'lekhana-blog-manager' ),
					'pending'               => __( 'Waiting for an editor to review.', 'lekhana-blog-manager' ),
					'private'               => __( 'Only visible to logged-in editors.', 'lekhana-blog-manager' ),
					Lekhana_Statuses::ARCHIVED => __( 'Kept for your team, hidden from the site.', 'lekhana-blog-manager' ),
				);
				foreach ( $lekhana_c['statuses'] as $lekhana_s ) :
					if ( 'future' === $lekhana_s['key'] ) {
						continue;
					}
					?>
					<label><input type="radio" name="lekhana_bulk_status" value="<?php echo esc_attr( $lekhana_s['key'] ); ?>" /><span class="lekhana-dot" style="background:<?php echo esc_attr( $lekhana_s['color'] ); ?>"></span><span class="lekhana-pick__name"><?php echo esc_html( $lekhana_s['label'] ); ?></span><span class="lekhana-pick__desc"><?php echo esc_html( isset( $lekhana_st_desc[ $lekhana_s['key'] ] ) ? $lekhana_st_desc[ $lekhana_s['key'] ] : '' ); ?></span></label>
				<?php endforeach; ?>
				<label><input type="radio" name="lekhana_bulk_status" value="schedule" /><span class="lekhana-dot" style="background:#4f46e5"></span><span class="lekhana-pick__name"><?php esc_html_e( 'Scheduled', 'lekhana-blog-manager' ); ?></span><span class="lekhana-pick__desc"><?php esc_html_e( 'Publish later, at planned dates.', 'lekhana-blog-manager' ); ?></span></label>
				<label><input type="radio" name="lekhana_bulk_status" value="trash" /><span class="lekhana-dot" style="background:#f04438"></span><span class="lekhana-pick__name"><?php esc_html_e( 'Trash', 'lekhana-blog-manager' ); ?></span><span class="lekhana-pick__desc"><?php esc_html_e( 'Can be restored for 30 days.', 'lekhana-blog-manager' ); ?></span></label>
				<label><input type="radio" name="lekhana_bulk_status" value="restore" /><span class="lekhana-dot" style="background:#12b76a"></span><span class="lekhana-pick__name"><?php esc_html_e( 'Restore', 'lekhana-blog-manager' ); ?></span><span class="lekhana-pick__desc"><?php esc_html_e( 'Bring posts back from the trash.', 'lekhana-blog-manager' ); ?></span></label>
				<label class="lekhana-statuspick__danger"><input type="radio" name="lekhana_bulk_status" value="delete" /><span class="lekhana-dot" style="background:#b42318"></span><span class="lekhana-pick__name"><?php esc_html_e( 'Delete permanently', 'lekhana-blog-manager' ); ?></span><span class="lekhana-pick__desc"><?php esc_html_e( 'Gone for good. Cannot be undone.', 'lekhana-blog-manager' ); ?></span></label>
			</div>
			<div class="lekhana-confirm" data-el="delconfirm" hidden>
				<label><input type="checkbox" data-el="delcheck" /> <span data-el="deltext"></span></label>
			</div>
		</div>
		<div class="lekhana-modal__foot">
			<button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="status-apply" disabled><?php esc_html_e( 'Change status', 'lekhana-blog-manager' ); ?></button>
		</div>
	</div>
</div>

<?php /* Duplicate. */ ?>
<div class="lekhana-modal" id="lekhana-bulk-duplicate" role="dialog" aria-modal="true" aria-labelledby="lekhana-bulk-duplicate-title">
	<div class="lekhana-modal__box">
		<div class="lekhana-modal__head"><h2 id="lekhana-bulk-duplicate-title"><?php esc_html_e( 'Duplicate', 'lekhana-blog-manager' ); ?> <span class="lekhana-badge lekhana-badge--brand" data-el="count"></span></h2><button type="button" class="lekhana-close" data-lekhana-close aria-label="<?php esc_attr_e( 'Close', 'lekhana-blog-manager' ); ?>">×</button></div>
		<div class="lekhana-modal__body">
			<?php $lekhana_dd = Lekhana_Duplicate::defaults(); ?>
			<div class="lekhana-be__row">
				<span class="lekhana-label"><?php esc_html_e( 'Copy', 'lekhana-blog-manager' ); ?></span>
				<div class="lekhana-checks lekhana-checks--col">
					<label><input type="checkbox" data-dup="content" <?php checked( $lekhana_dd['content'] ); ?> /> <?php esc_html_e( 'Content', 'lekhana-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="excerpt" <?php checked( $lekhana_dd['excerpt'] ); ?> /> <?php esc_html_e( 'Excerpt', 'lekhana-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="image" <?php checked( $lekhana_dd['image'] ); ?> /> <?php esc_html_e( 'Featured image', 'lekhana-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="taxonomies" <?php checked( $lekhana_dd['taxonomies'] ); ?> /> <?php esc_html_e( 'Categories, tags and other groupings', 'lekhana-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="meta" <?php checked( $lekhana_dd['meta'] ); ?> /> <?php esc_html_e( 'Custom fields (SEO settings and other plugin data)', 'lekhana-blog-manager' ); ?></label>
					<label><input type="checkbox" data-dup="layout" <?php checked( $lekhana_dd['layout'] ); ?> /> <?php esc_html_e( 'Lekhana layout', 'lekhana-blog-manager' ); ?></label>
				</div>
			</div>
			<div class="lekhana-be__row">
				<label class="lekhana-label" for="lekhana-dup-suffix"><?php esc_html_e( 'Add to the title', 'lekhana-blog-manager' ); ?></label>
				<div><input type="text" id="lekhana-dup-suffix" data-dup="suffix" value="<?php echo esc_attr( $lekhana_dd['suffix'] ); ?>" class="regular-text" /></div>
			</div>
			<div class="lekhana-be__row">
				<label class="lekhana-label" for="lekhana-dup-status"><?php esc_html_e( 'Status of the copy', 'lekhana-blog-manager' ); ?></label>
				<div><select id="lekhana-dup-status" data-dup="status">
					<?php foreach ( $lekhana_c['statuses'] as $lekhana_s ) : ?>
						<?php
						if ( 'future' === $lekhana_s['key'] ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( $lekhana_s['key'] ); ?>" <?php selected( $lekhana_dd['status'], $lekhana_s['key'] ); ?>><?php echo esc_html( $lekhana_s['label'] ); ?></option>
					<?php endforeach; ?>
					<option value="same"><?php esc_html_e( 'Same as the original', 'lekhana-blog-manager' ); ?></option>
				</select></div>
			</div>
			<div class="lekhana-be__row">
				<span class="lekhana-label"><?php esc_html_e( 'Author', 'lekhana-blog-manager' ); ?></span>
				<div class="lekhana-checks">
					<label><input type="radio" name="lekhana_dup_author" value="current" data-dup="author" checked /> <?php esc_html_e( 'Me', 'lekhana-blog-manager' ); ?></label>
					<label><input type="radio" name="lekhana_dup_author" value="same" data-dup="author" /> <?php esc_html_e( 'Same as the original', 'lekhana-blog-manager' ); ?></label>
				</div>
			</div>
			<div class="lekhana-be__row">
				<span class="lekhana-label"><?php esc_html_e( 'Date', 'lekhana-blog-manager' ); ?></span>
				<div class="lekhana-checks">
					<label><input type="radio" name="lekhana_dup_date" value="now" data-dup="date" checked /> <?php esc_html_e( 'Now', 'lekhana-blog-manager' ); ?></label>
					<label><input type="radio" name="lekhana_dup_date" value="same" data-dup="date" /> <?php esc_html_e( 'Same as the original', 'lekhana-blog-manager' ); ?></label>
				</div>
			</div>
		</div>
		<div class="lekhana-modal__foot">
			<button type="button" class="button" data-lekhana-close><?php esc_html_e( 'Cancel', 'lekhana-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="duplicate-apply"><?php esc_html_e( 'Make copies', 'lekhana-blog-manager' ); ?></button>
		</div>
	</div>
</div>

<?php /* Progress. */ ?>
<div class="lekhana-modal" id="lekhana-bulk-progress" role="dialog" aria-modal="true" aria-labelledby="lekhana-bulk-progress-title" data-locked>
	<div class="lekhana-modal__box">
		<div class="lekhana-modal__head"><h2 id="lekhana-bulk-progress-title" data-el="ptitle"></h2></div>
		<div class="lekhana-modal__body">
			<div class="lekhana-bar lekhana-progress"><span data-el="pbar" style="width:0"></span></div>
			<p class="lekhana-progress__text" data-el="ptext" aria-live="polite"></p>
			<div class="lekhana-progress__failed" data-el="pfailed" hidden></div>
		</div>
		<div class="lekhana-modal__foot">
			<button type="button" class="button" data-act="progress-stop"><?php esc_html_e( 'Stop', 'lekhana-blog-manager' ); ?></button>
			<button type="button" class="button button-primary" data-act="progress-close" hidden><?php esc_html_e( 'Close', 'lekhana-blog-manager' ); ?></button>
		</div>
	</div>
</div>
