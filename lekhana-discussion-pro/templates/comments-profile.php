<?php
/**
 * Community profile page (?lkdp_profile=<key>).
 *
 * @package LekhanaDiscussionPro
 *
 * @var array $p    LKDP_Discussion::profile_data().
 * @var int   $page Page of the comment list.
 */

defined( 'ABSPATH' ) || exit;

$lkdp_attr  = LKDP_Designer::wrapper_attrs();
$lkdp_pages = (int) ceil( $p['comments'] / 20 );
$lkdp_all   = class_exists( 'LKDP_Community' ) ? LKDP_Community::badges_for( array( $p['key'] ), true ) : array();
$lkdp_all   = isset( $lkdp_all[ $p['key'] ]['badges'] ) ? $lkdp_all[ $p['key'] ]['badges'] : array();
$lkdp_next  = null;
if ( $p['level'] && class_exists( 'LKDP_Community' ) ) {
	foreach ( LKDP_Community::levels() as $lkdp_l ) {
		if ( $lkdp_l[0] > $p['points'] ) {
			$lkdp_next = $lkdp_l;
			break;
		}
	}
}
?>
<div class="<?php echo esc_attr( $lkdp_attr['class'] ); ?> lkdp-profile" style="<?php echo esc_attr( $lkdp_attr['style'] ); ?>">
	<header class="lkdp-profile__head">
		<img class="lkdp-profile__avatar" src="<?php echo esc_url( $p['avatar'] ); ?>" alt="" width="96" height="96" />
		<div class="lkdp-profile__who">
			<h1 class="lkdp-profile__name"><?php echo esc_html( $p['name'] ); ?></h1>
			<p class="lkdp-profile__meta">
				<?php if ( $p['staff'] ) : ?>
					<span class="lkdp-badge lkdp-badge--team"><?php echo LKDP_Discussion::icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php esc_html_e( 'Team', 'lekhana-discussion-pro' ); ?></span>
				<?php endif; ?>
				<?php if ( $p['level'] ) : ?>
					<span class="lkdp-lvl lkdp-lvl-<?php echo (int) $p['level']['index']; ?>"><?php echo esc_html( $p['level']['label'] ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $p['since'] ) : ?>
					<span class="lkdp-muted">
					<?php
					/* translators: %s: date. */
					echo esc_html( sprintf( __( 'Commenting since %s', 'lekhana-discussion-pro' ), $p['since'] ) );
					?>
					</span>
				<?php endif; ?>
			</p>
			<?php if ( '' !== $p['bio'] ) : ?>
				<p class="lkdp-profile__bio"><?php echo esc_html( $p['bio'] ); ?></p>
			<?php endif; ?>
			<p class="lkdp-profile__links">
				<?php if ( '' !== $p['url'] ) : ?>
					<a href="<?php echo esc_url( $p['url'] ); ?>" rel="nofollow ugc external"><?php esc_html_e( 'Website', 'lekhana-discussion-pro' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $p['posts'] ) : ?>
					<a href="<?php echo esc_url( $p['posts'] ); ?>"><?php esc_html_e( 'Articles', 'lekhana-discussion-pro' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
	</header>

	<dl class="lkdp-profile__stats">
		<div><dt><?php esc_html_e( 'Points', 'lekhana-discussion-pro' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $p['points'] ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Comments', 'lekhana-discussion-pro' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $p['comments'] ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Likes received', 'lekhana-discussion-pro' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $p['likes'] ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Featured', 'lekhana-discussion-pro' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $p['featured'] ) ); ?></dd></div>
	</dl>

	<?php if ( $lkdp_next ) : ?>
		<div class="lkdp-profile__next">
			<p>
			<?php
			/* translators: 1: points needed, 2: level name. */
			echo esc_html( sprintf( __( '%1$s more points to reach %2$s', 'lekhana-discussion-pro' ), number_format_i18n( $lkdp_next[0] - $p['points'] ), $lkdp_next[1] ) );
			?>
			</p>
			<span class="lkdp-progress" role="progressbar" aria-valuemin="0" aria-valuemax="<?php echo (int) $lkdp_next[0]; ?>" aria-valuenow="<?php echo (int) $p['points']; ?>" aria-label="<?php esc_attr_e( 'Progress to the next level', 'lekhana-discussion-pro' ); ?>"><span style="width:<?php echo esc_attr( (string) min( 100, round( $p['points'] / max( 1, $lkdp_next[0] ) * 100 ) ) ); ?>%"></span></span>
		</div>
	<?php endif; ?>

	<?php if ( $lkdp_all ) : ?>
		<section class="lkdp-profile__section">
			<h2><?php esc_html_e( 'Badges', 'lekhana-discussion-pro' ); ?></h2>
			<ul class="lkdp-badgelist">
				<?php foreach ( $lkdp_all as $lkdp_b ) : ?>
					<li><span class="lkdp-badgelist__icon" aria-hidden="true"><?php echo esc_html( $lkdp_b['icon'] ); ?></span><strong><?php echo esc_html( $lkdp_b['label'] ); ?></strong><span><?php echo esc_html( $lkdp_b['desc'] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<section class="lkdp-profile__section">
		<h2><?php esc_html_e( 'Contributions', 'lekhana-discussion-pro' ); ?></h2>
		<?php if ( ! $p['recent'] ) : ?>
			<p class="lkdp-muted"><?php esc_html_e( 'No public comments yet.', 'lekhana-discussion-pro' ); ?></p>
		<?php else : ?>
			<ol class="lkdp-history">
				<?php foreach ( $p['recent'] as $lkdp_r ) : ?>
					<li>
						<a class="lkdp-history__post" href="<?php echo esc_url( $lkdp_r['link'] ); ?>"><?php echo esc_html( $lkdp_r['post'] ); ?></a>
						<p class="lkdp-history__text"><?php echo esc_html( $lkdp_r['excerpt'] ); ?></p>
						<p class="lkdp-history__meta"><time><?php echo esc_html( $lkdp_r['date'] ); ?></time>
						<?php if ( $lkdp_r['score'] ) : ?>
							· <span>▲ <?php echo (int) $lkdp_r['score']; ?></span>
						<?php endif; ?>
						</p>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $lkdp_pages > 1 ) : ?>
				<nav class="lkdp-pages" aria-label="<?php esc_attr_e( 'Contribution pages', 'lekhana-discussion-pro' ); ?>">
					<?php for ( $lkdp_i = 1; $lkdp_i <= min( $lkdp_pages, 50 ); $lkdp_i++ ) : ?>
						<?php if ( $lkdp_i === $page ) : ?>
							<span class="lkdp-pages__cur" aria-current="page"><?php echo (int) $lkdp_i; ?></span>
						<?php else : ?>
							<a class="lkdp-pages__link" href="<?php echo esc_url( add_query_arg( 'lkdp_pp', $lkdp_i, $p['profile'] ) ); ?>"><?php echo (int) $lkdp_i; ?></a>
						<?php endif; ?>
					<?php endfor; ?>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	</section>
</div>
