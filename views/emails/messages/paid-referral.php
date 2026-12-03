<?php
/**
 * Paid Referral Email Content Template
 *
 * Displays paid referral confirmation to affiliates.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $stats Stats HTML
 * @var string $message Paid referral message
 * @var string $referral_id Referral ID
 * @var string $order_id Order ID
 * @var string $amount Paid amount
 * @var string $currency Currency symbol
 * @var string $order_date Order date
 * @var string $dashboard_url Dashboard URL
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<p><?php echo nl2br( esc_html( $message ) ); ?></p>

<?php echo $stats; ?>

<p><?php esc_html_e( 'Great news! One of your referrals has been successfully paid out. The commission has been credited to your account balance.', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Referral Payment Details:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><strong><?php esc_html_e( 'Referral ID:', 'wc-affiliate' ); ?></strong> #<?php echo esc_html( $referral_id ); ?></li>
	<li><strong><?php esc_html_e( 'Order ID:', 'wc-affiliate' ); ?></strong> #<?php echo esc_html( $order_id ); ?></li>
	<li><strong><?php esc_html_e( 'Commission Earned:', 'wc-affiliate' ); ?></strong> <span style="color: #059669; font-weight: bold;"><?php echo esc_html( $currency . number_format( $amount, 2 ) ); ?></span></li>
	<li><strong><?php esc_html_e( 'Order Date:', 'wc-affiliate' ); ?></strong> <?php echo esc_html( $order_date ); ?></li>
</ul>

<p><?php esc_html_e( 'This commission has been added to your available balance and can be requested for payout at any time. Keep up the excellent work promoting our products!', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Next Steps:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><?php esc_html_e( 'Continue sharing your affiliate links', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Monitor your performance in the dashboard', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Request a payout when ready (minimum threshold applies)', 'wc-affiliate' ); ?></li>
</ul>

<?php echo $button; ?>

<p><?php esc_html_e( 'Thank you for being a valued member of our affiliate program. Your efforts are making a real difference!', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
