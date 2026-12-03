<?php
/**
 * Affiliate Verification Email Content Template
 *
 * Displays the email verification message for new affiliates.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $verify_url Verification URL
 * @var string $dashboard_url Dashboard URL
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<p><?php esc_html_e( 'Welcome to our affiliate program! We\'re excited to have you join our community of successful affiliates.', 'wc-affiliate' ); ?></p>

<?php echo $highlight; ?>

<?php echo $button; ?>

<p><?php esc_html_e( 'If the button doesn\'t work, you can also verify your email by clicking this link:', 'wc-affiliate' ); ?></p>
<p style="word-break: break-word; background-color: #f3f4f6; padding: 10px; border-radius: 4px; font-family: monospace;"><a href="<?php echo esc_url( $verify_url ); ?>"><?php echo esc_url( $verify_url ); ?></a></p>

<p><?php esc_html_e( 'Once verified, you\'ll have access to your affiliate dashboard where you can:', 'wc-affiliate' ); ?></p>
<ul>
	<li><?php esc_html_e( 'Generate your unique affiliate links', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Track your referrals and earnings', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Access marketing materials', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Request payouts', 'wc-affiliate' ); ?></li>
</ul>

<?php echo $signature; ?>
