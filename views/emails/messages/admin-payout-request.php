<?php
/**
 * Admin Payout Request Email Content Template
 *
 * Displays payout request notifications to administrators.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $first_name Affiliate first name
 * @var string $user_email Affiliate email
 * @var string $currency Currency symbol
 * @var string $amount Requested amount
 * @var int $user_id Affiliate ID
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

<p><?php esc_html_e( 'This payout request is ready for processing. Please review the affiliate\'s account balance and payment preferences before proceeding.', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Payout Processing Steps:', 'wc-affiliate' ); ?></strong></p>
<ol>
	<li><strong><?php esc_html_e( 'Verify Balance:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Confirm the affiliate has sufficient balance for this payout', 'wc-affiliate' ); ?></li>
	<li><strong><?php esc_html_e( 'Check Payment Method:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Review the affiliate\'s preferred payment method', 'wc-affiliate' ); ?></li>
	<li><strong><?php esc_html_e( 'Process Payment:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Execute the payout through the chosen payment gateway', 'wc-affiliate' ); ?></li>
	<li><strong><?php esc_html_e( 'Update Records:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Mark the payout as completed and notify the affiliate', 'wc-affiliate' ); ?></li>
	<li><strong><?php esc_html_e( 'Record Transaction:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Log the payout in the affiliate\'s transaction history', 'wc-affiliate' ); ?></li>
</ol>

<p><strong><?php esc_html_e( 'Payment Methods:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'Ensure you have the affiliate\'s payment details (PayPal email, bank details, etc.) before processing.', 'wc-affiliate' ); ?></p>

<p><?php esc_html_e( 'Regular payout processing helps maintain trust and encourages continued affiliate participation.', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
