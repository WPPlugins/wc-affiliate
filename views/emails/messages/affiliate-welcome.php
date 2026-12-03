<?php
/**
 * Affiliate Welcome Email Content Template
 *
 * Displays the welcome message for newly applied affiliates.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $message Custom message
 * @var string $button Button HTML
 * @var string $dashboard_url Dashboard URL
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<p><?php echo nl2br( esc_html( $message ) ); ?></p>

<?php echo $button; ?>

<p><strong><?php esc_html_e( 'What happens next?', 'wc-affiliate' ); ?></strong></p>
<ol>
	<li><?php esc_html_e( 'Our team will review your application (usually within 24-48 hours)', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'You\'ll receive an email notification once approved', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Once approved, you can start generating affiliate links and earning commissions', 'wc-affiliate' ); ?></li>
</ol>

<p><?php esc_html_e( 'If you have any questions in the meantime, feel free to reach out to our support team.', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
