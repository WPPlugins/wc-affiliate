<?php
/**
 * Admin Commission Notification Email Content Template
 *
 * Displays commission payment notifications to administrators.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $first_name Affiliate first name
 * @var string $user_email Affiliate email
 * @var string $currency Currency symbol
 * @var string $amount Commission amount
 * @var int $order_id Order ID
 * @var string $user_url Affiliate admin URL
 * @var string $highlight Highlight HTML
 * @var string $stats Stats HTML
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<p><?php esc_html_e( 'Hello Admin,', 'wc-affiliate' ); ?></p>

<?php echo $highlight; ?>

<?php echo $stats; ?>

<?php echo $button; ?>

<p><?php esc_html_e( 'This commission has been automatically credited to the affiliate\'s account balance. The affiliate has been notified via email about this commission payment.', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Commission Tracking:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><?php esc_html_e( 'Monitor the affiliate\'s overall performance', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Track conversion rates and earnings trends', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Ensure timely commission payments to maintain good relationships', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Review payout requests and processing times', 'wc-affiliate' ); ?></li>
</ul>

<p><?php esc_html_e( 'Keep up the great work with your affiliate program!', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
