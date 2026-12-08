<?php
/**
 * Follower digest list: new comments grouped by article.
 *
 * Copy to your theme as lekhana-discussion/email-digest.php to change it.
 *
 * Variables: $groups (post_id => title, link, comments [author, excerpt, link, date]), $accent.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

foreach ( $groups as $lkdp_group ) :
	$lkdp_count = count( $lkdp_group['comments'] );
	?>
	<div style="margin:22px 0 8px;">
		<a href="<?php echo esc_url( $lkdp_group['link'] ); ?>" style="font-size:16px;font-weight:700;color:#101828;text-decoration:none;"><?php echo esc_html( $lkdp_group['title'] ); ?></a>
		<div style="font-size:12px;color:#667085;">
			<?php
			/* translators: %s: number of comments. */
			echo esc_html( sprintf( _n( '%s new comment', '%s new comments', $lkdp_count, 'lekhana-discussion-pro' ), number_format_i18n( $lkdp_count ) ) );
			?>
		</div>
	</div>
	<?php foreach ( $lkdp_group['comments'] as $lkdp_c ) : ?>
		<div style="margin:8px 0;padding:10px 14px;border-left:3px solid <?php echo esc_attr( $accent ); ?>;background:#f8f9fc;border-radius:6px;">
			<div style="font-size:13px;color:#344054;"><strong><?php echo esc_html( $lkdp_c['author'] ); ?></strong> <span style="color:#98a2b3;">· <?php echo esc_html( $lkdp_c['date'] ); ?></span></div>
			<div style="font-size:14px;color:#101828;margin:4px 0;"><?php echo esc_html( $lkdp_c['excerpt'] ); ?></div>
			<a href="<?php echo esc_url( $lkdp_c['link'] ); ?>" style="font-size:13px;color:<?php echo esc_attr( $accent ); ?>;"><?php esc_html_e( 'Read and reply', 'lekhana-discussion-pro' ); ?></a>
		</div>
	<?php endforeach; ?>
	<?php
endforeach;
