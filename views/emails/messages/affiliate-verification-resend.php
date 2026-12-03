<?php
/**
 * Email Verification Content Template
 *
 * Displays the email verification message with instructions and link.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $first_name User's first name
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $verify_url Verification URL
 * @var string $site_name Site name
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<p><?php esc_html_e( 'We noticed you requested to resend your email verification. No worries - we\'re here to help you get started with your affiliate account!', 'wc-affiliate' ); ?></p>

<?php echo $highlight; ?>

<?php echo $button; ?>

<p><?php esc_html_e( 'If the button above doesn\'t work, you can copy and paste this verification link into your browser:', 'wc-affiliate' ); ?></p>
<p style="word-break: break-word; background-color: #f3f4f6; padding: 10px; border-radius: 4px; font-family: monospace;"><?php echo esc_url( $verify_url ); ?></p>

<p><strong><?php esc_html_e( 'What happens after verification?', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li>✅ <?php esc_html_e( 'Your affiliate account will be fully activated', 'wc-affiliate' ); ?></li>
	<li>🔗 <?php esc_html_e( 'You\'ll receive your unique affiliate links', 'wc-affiliate' ); ?></li>
	<li>📊 <?php esc_html_e( 'Access to your personal dashboard and analytics', 'wc-affiliate' ); ?></li>
	<li>💰 <?php esc_html_e( 'Ability to start earning commissions immediately', 'wc-affiliate' ); ?></li>
	<li>📧 <?php esc_html_e( 'Welcome email with getting started guide', 'wc-affiliate' ); ?></li>
</ul>

<p><?php esc_html_e( 'This verification link will expire in 24 hours for security reasons. If you need a new link after that, you can request another one from your account settings.', 'wc-affiliate' ); ?></p>

<p><?php esc_html_e( 'If you didn\'t request this verification email, please ignore this message. Your email address will not be verified and no changes will be made to your account.', 'wc-affiliate' ); ?></p>

<p><?php esc_html_e( 'Welcome aboard! We\'re excited to have you as part of our affiliate community.', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
