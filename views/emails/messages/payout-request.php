<?php
/**
 * Payout Request Email Content Template
 *
 * Displays payout request confirmation to affiliates.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $stats Stats HTML
 * @var string $message Payout request message
 * @var string $currency Currency symbol
 * @var string $amount Requested amount
 * @var string $dashboard_url Dashboard URL
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<p><?php echo nl2br( esc_html( $message ) ); ?></p>

<?php echo $stats; ?>

<p><?php esc_html_e( 'Thank you for your payout request! We\'ve received your request and our team will process it as quickly as possible. Here\'s what happens next:', 'wc-affiliate' ); ?></p>

<ol>
	<li><strong><?php esc_html_e( 'Review Process:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Our team reviews payout requests to ensure everything is in order', 'wc-affiliate' ); ?></li>
	<li><strong><?php esc_html_e( 'Processing Time:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Most payouts are processed within 3-5 business days', 'wc-affiliate' ); ?></li>
	<li><strong><?php esc_html_e( 'Payment Method:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'You\'ll receive payment via your preferred payment method', 'wc-affiliate' ); ?></li>
	<li><strong><?php esc_html_e( 'Confirmation:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'You\'ll receive another email once your payout is processed', 'wc-affiliate' ); ?></li>
</ol>

<?php echo $button; ?>

<p><?php esc_html_e( 'If you have any questions about your payout request, please don\'t hesitate to contact our support team. You can also check the status of your payout from your affiliate dashboard.', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Minimum Payout Threshold:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Remember that future payouts will only be available once you reach the minimum payout threshold set in your account settings.', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
