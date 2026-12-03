<?php
/**
 * Affiliate Application Rejected Email Content Template
 *
 * Displays rejection notification for affiliate applications.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $greeting Greeting HTML
 * @var string $highlight Highlight HTML
 * @var string $message Rejection message
 * @var string $signature Signature HTML
 */

?>

<?php echo $greeting; ?>

<?php echo $highlight; ?>

<p><?php esc_html_e( 'Unfortunately, we are unable to approve your application at this time.', 'wc-affiliate' ); ?></p>

<p><?php echo nl2br( esc_html( $message ) ); ?></p>

<p><strong><?php esc_html_e( 'What you can do:', 'wc-affiliate' ); ?></strong></p>
<ul>
	<li><?php esc_html_e( 'Review our affiliate program requirements', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Reapply in the future if circumstances change', 'wc-affiliate' ); ?></li>
	<li><?php esc_html_e( 'Contact us if you have questions about the decision', 'wc-affiliate' ); ?></li>
</ul>

<p><?php esc_html_e( 'We appreciate your interest in our affiliate program and encourage you to consider other partnership opportunities.', 'wc-affiliate' ); ?></p>

<?php echo $signature; ?>
