<?php
/**
 * Follower digest list: new comments grouped by article.
 *
 * Copy to your theme as matam-discussion/email-digest.php to change it.
 *
 * Variables: $groups (post_id => title, link, comments [author, excerpt, link, date]), $accent.
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

foreach ( $groups as $mtdp_group ) :
	$mtdp_count = count( $mtdp_group['comments'] );
	?>
	<div style="margin:22px 0 8px;">
		<a href="<?php echo esc_url( $mtdp_group['link'] ); ?>" style="font-size:16px;font-weight:700;color:#101828;text-decoration:none;"><?php echo esc_html( $mtdp_group['title'] ); ?></a>
		<div style="font-size:12px;color:#667085;">
			<?php
			/* translators: %s: number of comments. */
			echo esc_html( sprintf( _n( '%s new comment', '%s new comments', $mtdp_count, 'matam-discussion-pro' ), number_format_i18n( $mtdp_count ) ) );
			?>
		</div>
	</div>
	<?php foreach ( $mtdp_group['comments'] as $mtdp_c ) : ?>
		<div style="margin:8px 0;padding:10px 14px;border-left:3px solid <?php echo esc_attr( $accent ); ?>;background:#f8f9fc;border-radius:6px;">
			<div style="font-size:13px;color:#344054;"><strong><?php echo esc_html( $mtdp_c['author'] ); ?></strong> <span style="color:#98a2b3;">· <?php echo esc_html( $mtdp_c['date'] ); ?></span></div>
			<div style="font-size:14px;color:#101828;margin:4px 0;"><?php echo esc_html( $mtdp_c['excerpt'] ); ?></div>
			<a href="<?php echo esc_url( $mtdp_c['link'] ); ?>" style="font-size:13px;color:<?php echo esc_attr( $accent ); ?>;"><?php esc_html_e( 'Read and reply', 'matam-discussion-pro' ); ?></a>
		</div>
	<?php endforeach; ?>
	<?php
endforeach;
