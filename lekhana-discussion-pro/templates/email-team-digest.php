<?php
/**
 * Team digest: numbers for the period and the busiest discussions.
 *
 * Copy to your theme as lekhana-discussion/email-team-digest.php to change it.
 *
 * Variables: $data (new, approved, spam, pending, reports, questions|null, top [title, link, count], link, insights), $accent.
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

$lkdp_cells = array(
	array( __( 'New comments', 'lekhana-discussion-pro' ), $data['new'] ),
	array( __( 'Approved', 'lekhana-discussion-pro' ), $data['approved'] ),
	array( __( 'Waiting for review', 'lekhana-discussion-pro' ), $data['pending'] ),
	array( __( 'Spam caught', 'lekhana-discussion-pro' ), $data['spam'] ),
	array( __( 'Reports', 'lekhana-discussion-pro' ), $data['reports'] ),
);
if ( null !== $data['questions'] ) {
	$lkdp_cells[] = array( __( 'Unanswered questions', 'lekhana-discussion-pro' ), $data['questions'] );
}
?>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:16px 0;border-collapse:separate;border-spacing:6px;">
	<tr>
	<?php foreach ( $lkdp_cells as $lkdp_i => $lkdp_cell ) : ?>
		<?php if ( $lkdp_i && 0 === $lkdp_i % 3 ) : ?>
			</tr><tr>
		<?php endif; ?>
		<td width="33%" style="background:#f8f9fc;border:1px solid #e4e7ec;border-radius:10px;padding:12px;text-align:center;">
			<div style="font-size:22px;font-weight:700;color:#101828;"><?php echo esc_html( number_format_i18n( (int) $lkdp_cell[1] ) ); ?></div>
			<div style="font-size:12px;color:#667085;"><?php echo esc_html( $lkdp_cell[0] ); ?></div>
		</td>
	<?php endforeach; ?>
	</tr>
</table>
<?php if ( $data['top'] ) : ?>
	<p style="font-weight:700;margin:18px 0 6px;"><?php esc_html_e( 'Busiest discussions', 'lekhana-discussion-pro' ); ?></p>
	<ol style="margin:0 0 12px;padding-left:20px;">
		<?php foreach ( $data['top'] as $lkdp_top ) : ?>
			<li style="margin:4px 0;"><a href="<?php echo esc_url( $lkdp_top['link'] ); ?>" style="color:<?php echo esc_attr( $accent ); ?>;"><?php echo esc_html( $lkdp_top['title'] ); ?></a> <span style="color:#667085;">(<?php echo esc_html( number_format_i18n( $lkdp_top['count'] ) ); ?>)</span></li>
		<?php endforeach; ?>
	</ol>
<?php endif; ?>
<?php if ( ! empty( $data['questions'] ) && '' !== $data['insights'] ) : ?>
	<p style="margin:8px 0 16px;"><a href="<?php echo esc_url( $data['insights'] ); ?>" style="color:<?php echo esc_attr( $accent ); ?>;"><?php esc_html_e( 'See the questions waiting for an answer', 'lekhana-discussion-pro' ); ?></a></p>
<?php endif; ?>
