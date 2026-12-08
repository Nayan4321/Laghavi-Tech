<?php
/**
 * The whole comment area.
 *
 * Themes can override any template with the "mtdp_template" filter.
 *
 * @package MatamDiscussionPro
 *
 * @var WP_Post      $post     Post.
 * @var array        $ctx      Render context.
 * @var string       $sort     best|newest|oldest.
 * @var int          $page     Current page.
 * @var int          $pages    Pages.
 * @var int          $total    Top-level comments (with filters).
 * @var string       $topic    Topic filter.
 * @var int          $featured Featured filter.
 * @var WP_Comment[] $linked   Thread of a linked comment.
 * @var WP_Comment[] $pinned   Pinned.
 * @var WP_Comment[] $roots    Top-level comments of this page.
 * @var array        $replies  parent => children.
 * @var bool         $has_feat Any featured discussion.
 */

defined( 'ABSPATH' ) || exit;

$mtdp_s      = $ctx['settings'];
$mtdp_d      = $ctx['design'];
$mtdp_attr   = MTDP_Designer::wrapper_attrs( $mtdp_d );
$mtdp_count  = (int) get_comments_number( $post );
$mtdp_topics = MTDP_Discussion::topics();
$mtdp_base   = get_permalink( $post );
$mtdp_sorts  = array(
	'best'   => __( 'Best', 'matam-discussion-pro' ),
	'newest' => __( 'Newest', 'matam-discussion-pro' ),
	'oldest' => __( 'Oldest', 'matam-discussion-pro' ),
);
$mtdp_conf   = array(
	'post'       => (int) $post->ID,
	'sort'       => $sort,
	'page'       => (int) $page,
	'pages'      => (int) $pages,
	'topic'      => $topic,
	'featured'   => (int) $featured,
	'pagination' => $mtdp_d['pagination'],
	'depth'      => (int) $ctx['depth'],
	'dateFormat' => $mtdp_d['date_format'],
	'votes'      => $mtdp_s['vote_mode'],
	'mentions'   => (int) $mtdp_s['mentions'],
	'quotes'     => (int) $mtdp_s['quotes'],
	'follow'     => (int) $mtdp_s['follow'],
	'blocking'   => (int) $mtdp_s['blocking'],
	'reports'    => (int) $mtdp_s['reports'],
	'profiles'   => (int) $mtdp_s['profiles'],
	'open'       => (int) $ctx['open'],
	'preview'    => MTDP_Discussion::preview_key() ? 1 : 0,
	'shown'      => array_map( 'intval', wp_list_pluck( array_merge( $linked, $pinned, $roots ), 'comment_ID' ) ),
);
$mtdp_q = static function ( $args ) use ( $mtdp_base, $sort, $topic, $featured ) {
	$a = array_merge(
		array(
			'mtdp_sort'     => $sort,
			'mtdp_topic'    => $topic,
			'mtdp_featured' => $featured ? 1 : null,
		),
		$args
	);
	return add_query_arg( array_filter( $a ), $mtdp_base ) . '#comments';
};
ob_start();
require MTDP_DIR . 'templates/comments-form.php';
$mtdp_form = (string) ob_get_clean();
?>
<section id="comments" class="<?php echo esc_attr( $mtdp_attr['class'] ); ?> mtdp-section default-max-width" style="<?php echo esc_attr( $mtdp_attr['style'] ); ?>" data-mtdp="<?php echo esc_attr( wp_json_encode( $mtdp_conf ) ); ?>" aria-labelledby="mtdp-title">
	<span id="mtdp-comments" class="mtdp-anchor"></span>
	<?php echo MTDP_Discussion::sprite(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
	<header class="mtdp-head">
		<h2 id="mtdp-title" class="mtdp-title<?php echo 'hidden' === $mtdp_d['heading'] ? ' screen-reader-text' : ''; ?>">
			<?php
			if ( $mtdp_count ) {
				/* translators: %s: number of comments. */
				echo esc_html( sprintf( _n( '%s comment', '%s comments', $mtdp_count, 'matam-discussion-pro' ), number_format_i18n( $mtdp_count ) ) );
			} else {
				esc_html_e( 'Comments', 'matam-discussion-pro' );
			}
			?>
		</h2>
		<div class="mtdp-head__tools">
			<?php if ( $mtdp_s['follow'] && $ctx['open'] ) : ?>
				<button type="button" class="mtdp-btn mtdp-btn--ghost mtdp-follow-article" aria-pressed="false" data-root="0">
					<?php echo MTDP_Discussion::icon( 'bell' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
					<span class="mtdp-follow-article__label"><?php esc_html_e( 'Follow', 'matam-discussion-pro' ); ?></span>
				</button>
			<?php endif; ?>
			<?php if ( $mtdp_count > 1 ) : ?>
				<div class="mtdp-sort" role="group" aria-label="<?php esc_attr_e( 'Sort comments', 'matam-discussion-pro' ); ?>">
					<?php foreach ( $mtdp_sorts as $mtdp_k => $mtdp_l ) : ?>
						<a class="mtdp-sort__opt" href="<?php echo esc_url( $mtdp_q( array( 'mtdp_sort' => $mtdp_k, 'mtdp_cp' => null ) ) ); ?>" data-sort="<?php echo esc_attr( $mtdp_k ); ?>" aria-pressed="<?php echo $mtdp_k === $sort ? 'true' : 'false'; ?>" role="button"><?php echo esc_html( $mtdp_l ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( $mtdp_topics || $has_feat ) : ?>
		<nav class="mtdp-chips" aria-label="<?php esc_attr_e( 'Filter discussions', 'matam-discussion-pro' ); ?>">
			<a class="mtdp-chip" href="<?php echo esc_url( $mtdp_q( array( 'mtdp_topic' => null, 'mtdp_featured' => null, 'mtdp_cp' => null ) ) ); ?>" data-topic="" data-featured="0" aria-current="<?php echo ( '' === $topic && ! $featured ) ? 'true' : 'false'; ?>"><?php esc_html_e( 'All', 'matam-discussion-pro' ); ?></a>
			<?php if ( $has_feat ) : ?>
				<a class="mtdp-chip mtdp-chip--feat" href="<?php echo esc_url( $mtdp_q( array( 'mtdp_topic' => null, 'mtdp_featured' => 1, 'mtdp_cp' => null ) ) ); ?>" data-topic="" data-featured="1" aria-current="<?php echo $featured ? 'true' : 'false'; ?>"><?php echo MTDP_Discussion::icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?> <?php esc_html_e( 'Featured', 'matam-discussion-pro' ); ?></a>
			<?php endif; ?>
			<?php foreach ( $mtdp_topics as $mtdp_k => $mtdp_l ) : ?>
				<a class="mtdp-chip" href="<?php echo esc_url( $mtdp_q( array( 'mtdp_topic' => $mtdp_k, 'mtdp_featured' => null, 'mtdp_cp' => null ) ) ); ?>" data-topic="<?php echo esc_attr( $mtdp_k ); ?>" data-featured="0" aria-current="<?php echo $topic === $mtdp_k ? 'true' : 'false'; ?>">#<?php echo esc_html( $mtdp_l ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php
	if ( 'top' === $mtdp_d['form_position'] ) {
		echo $mtdp_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by comment_form() and escaped template code.
	}
	?>

	<div class="mtdp-live screen-reader-text" role="status" aria-live="polite"></div>

	<ol class="mtdp-list" aria-label="<?php esc_attr_e( 'Comments', 'matam-discussion-pro' ); ?>">
		<?php
		foreach ( $linked as $mtdp_c ) {
			echo MTDP_Discussion::render_thread( $mtdp_c, 1, $replies, array( 'linked' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the item template.
		}
		foreach ( $pinned as $mtdp_c ) {
			echo MTDP_Discussion::render_thread( $mtdp_c, 1, $replies, array( 'pinned' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the item template.
		}
		foreach ( $roots as $mtdp_c ) {
			echo MTDP_Discussion::render_thread( $mtdp_c, 1, $replies ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the item template.
		}
		if ( ! $linked && ! $pinned && ! $roots ) {
			echo MTDP_Discussion::load( 'comments-empty', array( 'filtered' => '' !== $topic || $featured ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
		}
		?>
	</ol>

	<?php if ( $pages > 1 ) : ?>
		<div class="mtdp-more-wrap">
			<?php if ( 'numbers' === $mtdp_d['pagination'] ) : ?>
				<?php echo MTDP_Discussion::pagination_html( $post, $page, $pages, $sort, $topic, $featured ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?>
			<?php elseif ( $page < $pages ) : ?>
				<a class="mtdp-btn mtdp-more<?php echo 'lazy' === $mtdp_d['pagination'] ? ' mtdp-more--lazy' : ''; ?>" href="<?php echo esc_url( $mtdp_q( array( 'mtdp_cp' => $page + 1 ) ) ); ?>" data-next="<?php echo (int) ( $page + 1 ); ?>">
					<?php esc_html_e( 'Load more comments', 'matam-discussion-pro' ); ?>
					<span class="mtdp-more__n">
					<?php
					$mtdp_left = max( 0, $total - $page * MTDP_Discussion::per_page() );
					/* translators: %s: number of discussions not shown yet. */
					echo esc_html( sprintf( _n( '%s more discussion', '%s more discussions', $mtdp_left, 'matam-discussion-pro' ), number_format_i18n( $mtdp_left ) ) );
					?>
					</span>
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php
	if ( 'bottom' === $mtdp_d['form_position'] ) {
		echo $mtdp_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by comment_form() and escaped template code.
	}
	?>

	<?php if ( $mtdp_d['sticky_form'] && $ctx['open'] ) : ?>
		<div class="mtdp-stickybar" hidden>
			<button type="button" class="mtdp-stickybar__btn">
				<?php echo MTDP_Discussion::icon( 'write' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
				<?php esc_html_e( 'Write a comment', 'matam-discussion-pro' ); ?>
			</button>
		</div>
	<?php endif; ?>

	<?php if ( $mtdp_s['reports'] ) : ?>
		<dialog class="mtdp-dialog mtdp-report-dialog" aria-labelledby="mtdp-report-title">
			<form method="dialog" class="mtdp-dialog__box">
				<h3 id="mtdp-report-title" class="mtdp-dialog__title"><?php esc_html_e( 'Report this comment', 'matam-discussion-pro' ); ?></h3>
				<p class="mtdp-dialog__sub"><?php esc_html_e( 'What\'s wrong with it? Moderators will take a look.', 'matam-discussion-pro' ); ?></p>
				<fieldset class="mtdp-reasons">
					<legend class="screen-reader-text"><?php esc_html_e( 'Reason', 'matam-discussion-pro' ); ?></legend>
					<?php foreach ( MTDP_Discussion::report_reasons() as $mtdp_k => $mtdp_l ) : ?>
						<label><input type="radio" name="reason" value="<?php echo esc_attr( $mtdp_k ); ?>" <?php checked( 'spam', $mtdp_k ); ?> /> <?php echo esc_html( $mtdp_l ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<label class="mtdp-dialog__label" for="mtdp-report-note"><?php esc_html_e( 'Anything else? (optional)', 'matam-discussion-pro' ); ?></label>
				<textarea id="mtdp-report-note" name="note" rows="2" maxlength="1000"></textarea>
				<div class="mtdp-dialog__foot">
					<button type="submit" value="cancel" class="mtdp-btn mtdp-btn--ghost"><?php esc_html_e( 'Cancel', 'matam-discussion-pro' ); ?></button>
					<button type="submit" value="send" class="mtdp-btn mtdp-btn--primary"><?php esc_html_e( 'Send report', 'matam-discussion-pro' ); ?></button>
				</div>
			</form>
		</dialog>
	<?php endif; ?>
</section>
