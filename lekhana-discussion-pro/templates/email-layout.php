<?php
/**
 * HTML email layout used by every Discussion Pro email.
 *
 * Copy to your theme as lekhana-discussion/email-layout.php to change it.
 *
 * Variables: $subject (plain text), $content (HTML, already safe), $footer (why, unsubscribe, prefs, unsub_label),
 * $accent (hex colour), $site (name), $site_url, $logo (image URL or ''), $extra (owner's footer text).
 *
 * @package LekhanaDiscussionPro
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="color-scheme" content="light only" />
<title><?php echo esc_html( $subject ); ?></title>
</head>
<body style="margin:0;padding:0;background:#f2f4f7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#101828;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;"><?php echo esc_html( $subject ); ?></div>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f2f4f7;">
	<tr>
		<td align="center" style="padding:28px 12px;">
			<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;">
				<tr>
					<td style="padding:0 4px 16px;">
						<a href="<?php echo esc_url( $site_url ); ?>" style="text-decoration:none;color:#101828;font-weight:700;font-size:18px;">
							<?php if ( $logo ) : ?>
								<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $site ); ?>" style="max-height:48px;max-width:220px;border:0;display:block;" />
							<?php else : ?>
								<span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:<?php echo esc_attr( $accent ); ?>;margin-right:8px;"></span><?php echo esc_html( $site ); ?>
							<?php endif; ?>
						</a>
					</td>
				</tr>
				<tr>
					<td style="background:#ffffff;border-radius:14px;border:1px solid #e4e7ec;border-top:4px solid <?php echo esc_attr( $accent ); ?>;padding:28px 28px 22px;font-size:15px;line-height:1.6;color:#101828;">
						<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from wp_kses_post() text and escaped values. ?>
					</td>
				</tr>
				<tr>
					<td style="padding:16px 8px;font-size:12px;line-height:1.6;color:#667085;text-align:center;">
						<?php if ( '' !== $footer['why'] ) : ?>
							<p style="margin:0 0 6px;"><?php echo $footer['why']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the caller. ?></p>
						<?php endif; ?>
						<?php if ( '' !== $footer['unsubscribe'] || '' !== $footer['prefs'] ) : ?>
							<p style="margin:0 0 6px;">
								<?php if ( '' !== $footer['unsubscribe'] ) : ?>
									<a href="<?php echo esc_url( $footer['unsubscribe'] ); ?>" style="color:#667085;"><?php echo esc_html( $footer['unsub_label'] ); ?></a>
								<?php endif; ?>
								<?php if ( '' !== $footer['unsubscribe'] && '' !== $footer['prefs'] ) : ?>
									&nbsp;·&nbsp;
								<?php endif; ?>
								<?php if ( '' !== $footer['prefs'] ) : ?>
									<a href="<?php echo esc_url( $footer['prefs'] ); ?>" style="color:#667085;"><?php esc_html_e( 'Email settings', 'lekhana-discussion-pro' ); ?></a>
								<?php endif; ?>
							</p>
						<?php endif; ?>
						<?php if ( '' !== $extra ) : ?>
							<p style="margin:0;"><?php echo nl2br( esc_html( $extra ) ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
</body>
</html>
