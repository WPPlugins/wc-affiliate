<?php
/**
 * Transaction Created Email Content Template
 *
 * Displays transaction creation notifications to administrators.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $stats Stats HTML
 * @var string $transaction_id Transaction ID
 * @var string $transaction_type Transaction type
 * @var string $amount Transaction amount
 * @var string $currency Currency symbol
 * @var string $affiliate_name Affiliate name
 * @var string $dashboard_url Dashboard URL
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<?php echo $stats; ?>

<p><?php esc_html_e( 'A new transaction has been created in the affiliate system. Please review the details and take any necessary actions.', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Transaction Overview:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><strong><?php esc_html_e( 'Transaction ID:', 'wc-affiliate' ); ?></strong> <?php echo esc_html( $transaction_id ); ?></li>
	<li><strong><?php esc_html_e( 'Type:', 'wc-affiliate' ); ?></strong> <?php echo esc_html( $transaction_type ); ?></li>
	<li><strong><?php esc_html_e( 'Amount:', 'wc-affiliate' ); ?></strong> <?php echo esc_html( $currency . number_format( $amount, 2 ) ); ?></li>
	<li><strong><?php esc_html_e( 'Affiliate:', 'wc-affiliate' ); ?></strong> <?php echo esc_html( $affiliate_name ); ?></li>
</ul>

<?php echo $button; ?>

<p><strong><?php esc_html_e( 'Recommended Actions:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><?php esc_html_e( 'Verify transaction details and amounts', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Check affiliate account status', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Monitor for any irregularities', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Process according to your payout schedule', 'wc-affiliate' ); ?></li>
</ul>

<p><?php esc_html_e( 'This transaction has been recorded in the system and will be visible in the affiliate\'s transaction history.', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
