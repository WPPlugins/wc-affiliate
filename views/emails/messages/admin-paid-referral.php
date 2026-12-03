<?php
/**
 * Admin Paid Referral Email Content Template
 *
 * Displays paid referral notifications to administrators.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $stats Stats HTML
 * @var string $referral_id Referral ID
 * @var string $order_id Order ID
 * @var string $amount Paid amount
 * @var string $currency Currency symbol
 * @var string $affiliate_name Affiliate name
 * @var string $affiliate_email Affiliate email
 * @var string $order_date Order date
 * @var string $user_url Affiliate admin URL
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<?php echo $stats; ?>

<p><?php esc_html_e( 'A referral payment has been processed successfully. The affiliate has been notified and the commission has been credited to their account.', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Payment Summary:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><strong><?php esc_html_e( 'Referral ID:', 'wc-affiliate' ); ?></strong> #<?php echo esc_html( $referral_id ); ?></li>
	<li><strong><?php esc_html_e( 'Order ID:', 'wc-affiliate' ); ?></strong> #<?php echo esc_html( $order_id ); ?></li>
	<li><strong><?php esc_html_e( 'Commission Paid:', 'wc-affiliate' ); ?></strong> <span style="color: #059669; font-weight: bold;"><?php echo esc_html( $currency . number_format( $amount, 2 ) ); ?></span></li>
	<li><strong><?php esc_html_e( 'Affiliate:', 'wc-affiliate' ); ?></strong> <?php echo esc_html( $affiliate_name ); ?> (<?php echo esc_html( $affiliate_email ); ?>)</li>
	<li><strong><?php esc_html_e( 'Order Date:', 'wc-affiliate' ); ?></strong> <?php echo esc_html( $order_date ); ?></li>
</ul>

<?php echo $button; ?>

<p><strong><?php esc_html_e( 'Commission Tracking:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><?php esc_html_e( 'This payment has been recorded in the affiliate\'s transaction history', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'The affiliate\'s total earnings have been updated', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Future payouts will be available once they reach the minimum threshold', 'wc-affiliate' ); ?></li>
</ul>

<p><?php esc_html_e( 'Regular commission payments help maintain affiliate engagement and trust in the program.', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
