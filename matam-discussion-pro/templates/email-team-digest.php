<?php
/**
 * Team digest: numbers for the period and the busiest discussions.
 *
 * Copy to your theme as matam-discussion/email-team-digest.php to change it.
 *
 * Variables: $data (new, approved, spam, pending, reports, questions|null, top [title, link, count], link, insights), $accent.
 *
 * @package MatamDiscussionPro
 */

defined( 'ABSPATH' ) || exit;

$mtdp_cells = array(
	array( __( 'New comments', 'matam-discussion-pro' ), $data['new'] ),
	array( __( 'Approved', 'matam-discussion-pro' ), $data['approved'] ),
	array( __( 'Waiting for review', 'matam-discussion-pro' ), $data['pending'] ),
	array( __( 'Spam caught', 'matam-discussion-pro' ), $data['spam'] ),
	array( __( 'Reports', 'matam-discussion-pro' ), $data['reports'] ),
);
if ( null !== $data['questions'] ) {
	$mtdp_cells[] = array( __( 'Unanswered questions', 'matam-discussion-pro' ), $data['questions'] );
}
?>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:16px 0;border-collapse:separate;border-spacing:6px;">
	<tr>
	<?php foreach ( $mtdp_cells as $mtdp_i => $mtdp_cell ) : ?>
		<?php if ( $mtdp_i && 0 === $mtdp_i % 3 ) : ?>
			</tr><tr>
		<?php endif; ?>
		<td width="33%" style="background:#f8f9fc;border:1px solid #e4e7ec;border-radius:10px;padding:12px;text-align:center;">
			<div style="font-size:22px;font-weight:700;color:#101828;"><?php echo esc_html( number_format_i18n( (int) $mtdp_cell[1] ) ); ?></div>
			<div style="font-size:12px;color:#667085;"><?php echo esc_html( $mtdp_cell[0] ); ?></div>
		</td>
	<?php endforeach; ?>
	</tr>
</table>
<?php if ( $data['top'] ) : ?>
	<p style="font-weight:700;margin:18px 0 6px;"><?php esc_html_e( 'Busiest discussions', 'matam-discussion-pro' ); ?></p>
	<ol style="margin:0 0 12px;padding-left:20px;">
		<?php foreach ( $data['top'] as $mtdp_top ) : ?>
			<li style="margin:4px 0;"><a href="<?php echo esc_url( $mtdp_top['link'] ); ?>" style="color:<?php echo esc_attr( $accent ); ?>;"><?php echo esc_html( $mtdp_top['title'] ); ?></a> <span style="color:#667085;">(<?php echo esc_html( number_format_i18n( $mtdp_top['count'] ) ); ?>)</span></li>
		<?php endforeach; ?>
	</ol>
<?php endif; ?>
<?php if ( ! empty( $data['questions'] ) && '' !== $data['insights'] ) : ?>
	<p style="margin:8px 0 16px;"><a href="<?php echo esc_url( $data['insights'] ); ?>" style="color:<?php echo esc_attr( $accent ); ?>;"><?php esc_html_e( 'See the questions waiting for an answer', 'matam-discussion-pro' ); ?></a></p>
<?php endif; ?>
