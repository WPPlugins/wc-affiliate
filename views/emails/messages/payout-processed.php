<?php
/**
 * Payout Processed Email Content Template
 *
 * Displays payout completion notification to affiliates.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $stats Stats HTML
 * @var string $currency Currency symbol
 * @var string $amount Payout amount
 * @var string $dashboard_url Dashboard URL
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<?php echo $stats; ?>

<p><?php esc_html_e( 'Your payout has been processed and sent to your designated payment method. The funds should arrive in your account within the standard processing time for your payment method.', 'wc-affiliate' ); ?></p>

<div class="highlight" style="background-color: #fef3c7; border-left-color: #f59e0b;">
	<h4 style="margin-top: 0; color: #92400e;">📋 <?php esc_html_e( 'What happens next?', 'wc-affiliate' ); ?></h4>
	<ul style="margin: 10px 0; color: #92400e;">
		<li><strong><?php esc_html_e( 'Payment Processing:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( '1-3 business days for most payment methods', 'wc-affiliate' ); ?></li>
		<li><strong><?php esc_html_e( 'Bank Transfers:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'May take 3-5 business days', 'wc-affiliate' ); ?></li>
		<li><strong><?php esc_html_e( 'PayPal/Crypto:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Usually instant to 24 hours', 'wc-affiliate' ); ?></li>
		<li><strong><?php esc_html_e( 'Check Payments:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Allow 7-10 days for delivery', 'wc-affiliate' ); ?></li>
	</ul>
</div>

<?php echo $button; ?>

<p><strong><?php esc_html_e( 'Transaction Records:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'You can view this payout in your transaction history from your affiliate dashboard. All payouts are recorded for your reference.', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Continue Earning:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Keep promoting our products to earn more commissions! Your next payout will be available once you reach the minimum threshold again.', 'wc-affiliate' ); ?></p>

<p><?php esc_html_e( 'If you don\'t receive your payment within the expected timeframe, please contact our support team with your payout reference number.', 'wc-affiliate' ); ?></p>

<p><?php esc_html_e( 'Thank you for being a valued member of our affiliate program!', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
