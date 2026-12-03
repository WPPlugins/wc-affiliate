<?php
/**
 * Affiliate Application Approved Email Content Template
 *
 * Displays approval notification for affiliate applications.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $stats Stats HTML
 * @var string $message Approval message
 * @var int $user_id Affiliate ID
 * @var string $dashboard_url Dashboard URL
 * @var string $button Button HTML
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<?php echo $stats; ?>

<?php echo $button; ?>

<p><strong><?php esc_html_e( 'Your Affiliate ID:', 'wc-affiliate' ); ?></strong> <?php echo esc_html( $user_id ); ?></p>
<p><strong><?php esc_html_e( 'Support:', 'wc-affiliate' ); ?></strong> <?php esc_html_e( 'If you have any questions, don\'t hesitate to contact our support team.', 'wc-affiliate' ); ?></p>

<p><?php esc_html_e( 'Happy promoting!', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
