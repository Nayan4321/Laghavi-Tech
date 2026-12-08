<?php
/**
 * The whole comment area.
 *
 * Themes can override any template with the "lkdp_template" filter.
 *
 * @package LekhanaDiscussionPro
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

$lkdp_s      = $ctx['settings'];
$lkdp_d      = $ctx['design'];
$lkdp_attr   = LKDP_Designer::wrapper_attrs( $lkdp_d );
$lkdp_count  = (int) get_comments_number( $post );
$lkdp_topics = LKDP_Discussion::topics();
$lkdp_base   = get_permalink( $post );
$lkdp_sorts  = array(
	'best'   => __( 'Best', 'lekhana-discussion-pro' ),
	'newest' => __( 'Newest', 'lekhana-discussion-pro' ),
	'oldest' => __( 'Oldest', 'lekhana-discussion-pro' ),
);
$lkdp_conf   = array(
	'post'       => (int) $post->ID,
	'sort'       => $sort,
	'page'       => (int) $page,
	'pages'      => (int) $pages,
	'topic'      => $topic,
	'featured'   => (int) $featured,
	'pagination' => $lkdp_d['pagination'],
	'depth'      => (int) $ctx['depth'],
	'dateFormat' => $lkdp_d['date_format'],
	'votes'      => $lkdp_s['vote_mode'],
	'mentions'   => (int) $lkdp_s['mentions'],
	'quotes'     => (int) $lkdp_s['quotes'],
	'follow'     => (int) $lkdp_s['follow'],
	'blocking'   => (int) $lkdp_s['blocking'],
	'reports'    => (int) $lkdp_s['reports'],
	'profiles'   => (int) $lkdp_s['profiles'],
	'open'       => (int) $ctx['open'],
	'preview'    => LKDP_Discussion::preview_key() ? 1 : 0,
	'shown'      => array_map( 'intval', wp_list_pluck( array_merge( $linked, $pinned, $roots ), 'comment_ID' ) ),
);
$lkdp_q = static function ( $args ) use ( $lkdp_base, $sort, $topic, $featured ) {
	$a = array_merge(
		array(
			'lkdp_sort'     => $sort,
			'lkdp_topic'    => $topic,
			'lkdp_featured' => $featured ? 1 : null,
		),
		$args
	);
	return add_query_arg( array_filter( $a ), $lkdp_base ) . '#comments';
};
ob_start();
require LKDP_DIR . 'templates/comments-form.php';
$lkdp_form = (string) ob_get_clean();
?>
<section id="comments" class="<?php echo esc_attr( $lkdp_attr['class'] ); ?> lkdp-section default-max-width" style="<?php echo esc_attr( $lkdp_attr['style'] ); ?>" data-lkdp="<?php echo esc_attr( wp_json_encode( $lkdp_conf ) ); ?>" aria-labelledby="lkdp-title">
	<span id="lkdp-comments" class="lkdp-anchor"></span>
	<?php echo LKDP_Discussion::sprite(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
	<header class="lkdp-head">
		<h2 id="lkdp-title" class="lkdp-title<?php echo 'hidden' === $lkdp_d['heading'] ? ' screen-reader-text' : ''; ?>">
			<?php
			if ( $lkdp_count ) {
				/* translators: %s: number of comments. */
				echo esc_html( sprintf( _n( '%s comment', '%s comments', $lkdp_count, 'lekhana-discussion-pro' ), number_format_i18n( $lkdp_count ) ) );
			} else {
				esc_html_e( 'Comments', 'lekhana-discussion-pro' );
			}
			?>
		</h2>
		<div class="lkdp-head__tools">
			<?php if ( $lkdp_s['follow'] && $ctx['open'] ) : ?>
				<button type="button" class="lkdp-btn lkdp-btn--ghost lkdp-follow-article" aria-pressed="false" data-root="0">
					<?php echo LKDP_Discussion::icon( 'bell' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
					<span class="lkdp-follow-article__label"><?php esc_html_e( 'Follow', 'lekhana-discussion-pro' ); ?></span>
				</button>
			<?php endif; ?>
			<?php if ( $lkdp_count > 1 ) : ?>
				<div class="lkdp-sort" role="group" aria-label="<?php esc_attr_e( 'Sort comments', 'lekhana-discussion-pro' ); ?>">
					<?php foreach ( $lkdp_sorts as $lkdp_k => $lkdp_l ) : ?>
						<a class="lkdp-sort__opt" href="<?php echo esc_url( $lkdp_q( array( 'lkdp_sort' => $lkdp_k, 'lkdp_cp' => null ) ) ); ?>" data-sort="<?php echo esc_attr( $lkdp_k ); ?>" aria-pressed="<?php echo $lkdp_k === $sort ? 'true' : 'false'; ?>" role="button"><?php echo esc_html( $lkdp_l ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( $lkdp_topics || $has_feat ) : ?>
		<nav class="lkdp-chips" aria-label="<?php esc_attr_e( 'Filter discussions', 'lekhana-discussion-pro' ); ?>">
			<a class="lkdp-chip" href="<?php echo esc_url( $lkdp_q( array( 'lkdp_topic' => null, 'lkdp_featured' => null, 'lkdp_cp' => null ) ) ); ?>" data-topic="" data-featured="0" aria-current="<?php echo ( '' === $topic && ! $featured ) ? 'true' : 'false'; ?>"><?php esc_html_e( 'All', 'lekhana-discussion-pro' ); ?></a>
			<?php if ( $has_feat ) : ?>
				<a class="lkdp-chip lkdp-chip--feat" href="<?php echo esc_url( $lkdp_q( array( 'lkdp_topic' => null, 'lkdp_featured' => 1, 'lkdp_cp' => null ) ) ); ?>" data-topic="" data-featured="1" aria-current="<?php echo $featured ? 'true' : 'false'; ?>"><?php echo LKDP_Discussion::icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?> <?php esc_html_e( 'Featured', 'lekhana-discussion-pro' ); ?></a>
			<?php endif; ?>
			<?php foreach ( $lkdp_topics as $lkdp_k => $lkdp_l ) : ?>
				<a class="lkdp-chip" href="<?php echo esc_url( $lkdp_q( array( 'lkdp_topic' => $lkdp_k, 'lkdp_featured' => null, 'lkdp_cp' => null ) ) ); ?>" data-topic="<?php echo esc_attr( $lkdp_k ); ?>" data-featured="0" aria-current="<?php echo $topic === $lkdp_k ? 'true' : 'false'; ?>">#<?php echo esc_html( $lkdp_l ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<?php
	if ( 'top' === $lkdp_d['form_position'] ) {
		echo $lkdp_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by comment_form() and escaped template code.
	}
	?>

	<div class="lkdp-live screen-reader-text" role="status" aria-live="polite"></div>

	<ol class="lkdp-list" aria-label="<?php esc_attr_e( 'Comments', 'lekhana-discussion-pro' ); ?>">
		<?php
		foreach ( $linked as $lkdp_c ) {
			echo LKDP_Discussion::render_thread( $lkdp_c, 1, $replies, array( 'linked' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the item template.
		}
		foreach ( $pinned as $lkdp_c ) {
			echo LKDP_Discussion::render_thread( $lkdp_c, 1, $replies, array( 'pinned' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the item template.
		}
		foreach ( $roots as $lkdp_c ) {
			echo LKDP_Discussion::render_thread( $lkdp_c, 1, $replies ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the item template.
		}
		if ( ! $linked && ! $pinned && ! $roots ) {
			echo LKDP_Discussion::load( 'comments-empty', array( 'filtered' => '' !== $topic || $featured ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
		}
		?>
	</ol>

	<?php if ( $pages > 1 ) : ?>
		<div class="lkdp-more-wrap">
			<?php if ( 'numbers' === $lkdp_d['pagination'] ) : ?>
				<?php echo LKDP_Discussion::pagination_html( $post, $page, $pages, $sort, $topic, $featured ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when built. ?>
			<?php elseif ( $page < $pages ) : ?>
				<a class="lkdp-btn lkdp-more<?php echo 'lazy' === $lkdp_d['pagination'] ? ' lkdp-more--lazy' : ''; ?>" href="<?php echo esc_url( $lkdp_q( array( 'lkdp_cp' => $page + 1 ) ) ); ?>" data-next="<?php echo (int) ( $page + 1 ); ?>">
					<?php esc_html_e( 'Load more comments', 'lekhana-discussion-pro' ); ?>
					<span class="lkdp-more__n">
					<?php
					$lkdp_left = max( 0, $total - $page * LKDP_Discussion::per_page() );
					/* translators: %s: number of discussions not shown yet. */
					echo esc_html( sprintf( _n( '%s more discussion', '%s more discussions', $lkdp_left, 'lekhana-discussion-pro' ), number_format_i18n( $lkdp_left ) ) );
					?>
					</span>
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php
	if ( 'bottom' === $lkdp_d['form_position'] ) {
		echo $lkdp_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built by comment_form() and escaped template code.
	}
	?>

	<?php if ( $lkdp_d['sticky_form'] && $ctx['open'] ) : ?>
		<div class="lkdp-stickybar" hidden>
			<button type="button" class="lkdp-stickybar__btn">
				<?php echo LKDP_Discussion::icon( 'write' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?>
				<?php esc_html_e( 'Write a comment', 'lekhana-discussion-pro' ); ?>
			</button>
		</div>
	<?php endif; ?>

	<?php if ( $lkdp_s['reports'] ) : ?>
		<dialog class="lkdp-dialog lkdp-report-dialog" aria-labelledby="lkdp-report-title">
			<form method="dialog" class="lkdp-dialog__box">
				<h3 id="lkdp-report-title" class="lkdp-dialog__title"><?php esc_html_e( 'Report this comment', 'lekhana-discussion-pro' ); ?></h3>
				<p class="lkdp-dialog__sub"><?php esc_html_e( 'What\'s wrong with it? Moderators will take a look.', 'lekhana-discussion-pro' ); ?></p>
				<fieldset class="lkdp-reasons">
					<legend class="screen-reader-text"><?php esc_html_e( 'Reason', 'lekhana-discussion-pro' ); ?></legend>
					<?php foreach ( LKDP_Discussion::report_reasons() as $lkdp_k => $lkdp_l ) : ?>
						<label><input type="radio" name="reason" value="<?php echo esc_attr( $lkdp_k ); ?>" <?php checked( 'spam', $lkdp_k ); ?> /> <?php echo esc_html( $lkdp_l ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<label class="lkdp-dialog__label" for="lkdp-report-note"><?php esc_html_e( 'Anything else? (optional)', 'lekhana-discussion-pro' ); ?></label>
				<textarea id="lkdp-report-note" name="note" rows="2" maxlength="1000"></textarea>
				<div class="lkdp-dialog__foot">
					<button type="submit" value="cancel" class="lkdp-btn lkdp-btn--ghost"><?php esc_html_e( 'Cancel', 'lekhana-discussion-pro' ); ?></button>
					<button type="submit" value="send" class="lkdp-btn lkdp-btn--primary"><?php esc_html_e( 'Send report', 'lekhana-discussion-pro' ); ?></button>
				</div>
			</form>
		</dialog>
	<?php endif; ?>
</section>
