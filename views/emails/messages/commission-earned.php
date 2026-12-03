<?php
/**
 * Commission Earned Email Content Template
 *
 * Displays commission earned notification for affiliates.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $message Commission earned message
 * @var string $stats Stats HTML
 * @var string $currency Currency symbol
 * @var string $amount Commission amount
 * @var int $order_id Order ID
 * @var string $dashboard_url Dashboard URL
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<p><?php echo nl2br( esc_html( $message ) ); ?></p>

<?php echo $stats; ?>

<p><?php esc_html_e( 'This commission has been added to your account balance. You can track all your earnings and request payouts from your affiliate dashboard.', 'wc-affiliate' ); ?></p>

<?php echo $button; ?>

<p><strong><?php esc_html_e( 'Keep up the great work!', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Continue promoting our products to earn more commissions. Here are some tips to boost your earnings:', 'wc-affiliate' ); ?></p>

<ul>
	<li><?php esc_html_e( 'Share your affiliate links on social media platforms', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Create engaging content featuring our products', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Partner with complementary businesses or influencers', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Monitor your performance and optimize your strategies', 'wc-affiliate' ); ?></li>
</ul>

<p><?php esc_html_e( 'Thank you for being a valued member of our affiliate program!', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
