<?php
/**
 * Community profile page (?mtdp_profile=<key>).
 *
 * @package MatamDiscussionPro
 *
 * @var array $p    MTDP_Discussion::profile_data().
 * @var int   $page Page of the comment list.
 */

defined( 'ABSPATH' ) || exit;

$mtdp_attr  = MTDP_Designer::wrapper_attrs();
$mtdp_pages = (int) ceil( $p['comments'] / 20 );
$mtdp_all   = class_exists( 'MTDP_Community' ) ? MTDP_Community::badges_for( array( $p['key'] ), true ) : array();
$mtdp_all   = isset( $mtdp_all[ $p['key'] ]['badges'] ) ? $mtdp_all[ $p['key'] ]['badges'] : array();
$mtdp_next  = null;
if ( $p['level'] && class_exists( 'MTDP_Community' ) ) {
	foreach ( MTDP_Community::levels() as $mtdp_l ) {
		if ( $mtdp_l[0] > $p['points'] ) {
			$mtdp_next = $mtdp_l;
			break;
		}
	}
}
?>
<div class="<?php echo esc_attr( $mtdp_attr['class'] ); ?> mtdp-profile" style="<?php echo esc_attr( $mtdp_attr['style'] ); ?>">
	<header class="mtdp-profile__head">
		<img class="mtdp-profile__avatar" src="<?php echo esc_url( $p['avatar'] ); ?>" alt="" width="96" height="96" />
		<div class="mtdp-profile__who">
			<h1 class="mtdp-profile__name"><?php echo esc_html( $p['name'] ); ?></h1>
			<p class="mtdp-profile__meta">
				<?php if ( $p['staff'] ) : ?>
					<span class="mtdp-badge mtdp-badge--team"><?php echo MTDP_Discussion::icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?><?php esc_html_e( 'Team', 'matam-discussion-pro' ); ?></span>
				<?php endif; ?>
				<?php if ( $p['level'] ) : ?>
					<span class="mtdp-lvl mtdp-lvl-<?php echo (int) $p['level']['index']; ?>"><?php echo esc_html( $p['level']['label'] ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $p['since'] ) : ?>
					<span class="mtdp-muted">
					<?php
					/* translators: %s: date. */
					echo esc_html( sprintf( __( 'Commenting since %s', 'matam-discussion-pro' ), $p['since'] ) );
					?>
					</span>
				<?php endif; ?>
			</p>
			<?php if ( '' !== $p['bio'] ) : ?>
				<p class="mtdp-profile__bio"><?php echo esc_html( $p['bio'] ); ?></p>
			<?php endif; ?>
			<p class="mtdp-profile__links">
				<?php if ( '' !== $p['url'] ) : ?>
					<a href="<?php echo esc_url( $p['url'] ); ?>" rel="nofollow ugc external"><?php esc_html_e( 'Website', 'matam-discussion-pro' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $p['posts'] ) : ?>
					<a href="<?php echo esc_url( $p['posts'] ); ?>"><?php esc_html_e( 'Articles', 'matam-discussion-pro' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
	</header>

	<dl class="mtdp-profile__stats">
		<div><dt><?php esc_html_e( 'Points', 'matam-discussion-pro' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $p['points'] ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Comments', 'matam-discussion-pro' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $p['comments'] ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Likes received', 'matam-discussion-pro' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $p['likes'] ) ); ?></dd></div>
		<div><dt><?php esc_html_e( 'Featured', 'matam-discussion-pro' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $p['featured'] ) ); ?></dd></div>
	</dl>

	<?php if ( $mtdp_next ) : ?>
		<div class="mtdp-profile__next">
			<p>
			<?php
			/* translators: 1: points needed, 2: level name. */
			echo esc_html( sprintf( __( '%1$s more points to reach %2$s', 'matam-discussion-pro' ), number_format_i18n( $mtdp_next[0] - $p['points'] ), $mtdp_next[1] ) );
			?>
			</p>
			<span class="mtdp-progress" role="progressbar" aria-valuemin="0" aria-valuemax="<?php echo (int) $mtdp_next[0]; ?>" aria-valuenow="<?php echo (int) $p['points']; ?>" aria-label="<?php esc_attr_e( 'Progress to the next level', 'matam-discussion-pro' ); ?>"><span style="width:<?php echo esc_attr( (string) min( 100, round( $p['points'] / max( 1, $mtdp_next[0] ) * 100 ) ) ); ?>%"></span></span>
		</div>
	<?php endif; ?>

	<?php if ( $mtdp_all ) : ?>
		<section class="mtdp-profile__section">
			<h2><?php esc_html_e( 'Badges', 'matam-discussion-pro' ); ?></h2>
			<ul class="mtdp-badgelist">
				<?php foreach ( $mtdp_all as $mtdp_b ) : ?>
					<li><span class="mtdp-badgelist__icon" aria-hidden="true"><?php echo esc_html( $mtdp_b['icon'] ); ?></span><strong><?php echo esc_html( $mtdp_b['label'] ); ?></strong><span><?php echo esc_html( $mtdp_b['desc'] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<section class="mtdp-profile__section">
		<h2><?php esc_html_e( 'Contributions', 'matam-discussion-pro' ); ?></h2>
		<?php if ( ! $p['recent'] ) : ?>
			<p class="mtdp-muted"><?php esc_html_e( 'No public comments yet.', 'matam-discussion-pro' ); ?></p>
		<?php else : ?>
			<ol class="mtdp-history">
				<?php foreach ( $p['recent'] as $mtdp_r ) : ?>
					<li>
						<a class="mtdp-history__post" href="<?php echo esc_url( $mtdp_r['link'] ); ?>"><?php echo esc_html( $mtdp_r['post'] ); ?></a>
						<p class="mtdp-history__text"><?php echo esc_html( $mtdp_r['excerpt'] ); ?></p>
						<p class="mtdp-history__meta"><time><?php echo esc_html( $mtdp_r['date'] ); ?></time>
						<?php if ( $mtdp_r['score'] ) : ?>
							· <span>▲ <?php echo (int) $mtdp_r['score']; ?></span>
						<?php endif; ?>
						</p>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $mtdp_pages > 1 ) : ?>
				<nav class="mtdp-pages" aria-label="<?php esc_attr_e( 'Contribution pages', 'matam-discussion-pro' ); ?>">
					<?php for ( $mtdp_i = 1; $mtdp_i <= min( $mtdp_pages, 50 ); $mtdp_i++ ) : ?>
						<?php if ( $mtdp_i === $page ) : ?>
							<span class="mtdp-pages__cur" aria-current="page"><?php echo (int) $mtdp_i; ?></span>
						<?php else : ?>
							<a class="mtdp-pages__link" href="<?php echo esc_url( add_query_arg( 'mtdp_pp', $mtdp_i, $p['profile'] ) ); ?>"><?php echo (int) $mtdp_i; ?></a>
						<?php endif; ?>
					<?php endfor; ?>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	</section>
</div>
