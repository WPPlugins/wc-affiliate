<?php
/**
 * Admin Affiliate Application Notification Template
 *
 * Displays notification for new affiliate applications to administrators.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $subject Email subject
 * @var string $first_name Affiliate first name
 * @var string $user_email Affiliate email
 * @var string $registered Registration date
 * @var int $user_id User ID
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

<p><?php esc_html_e( 'You can approve or reject this application from the affiliate management dashboard. Once approved, the affiliate will receive a welcome email with their unique affiliate link and dashboard
	access.', 'wc-affiliate' ); ?></p>

<p><strong><?php esc_html_e( 'Next Steps:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><?php esc_html_e( 'Review the applicant\'s information and website (if provided)', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Check for any promotional methods or experience mentioned', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Approve or reject the application with an appropriate message', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Monitor their initial performance after approval', 'wc-affiliate' ); ?></li>
</ul>

<?php echo $signature; ?>
