<?php
/**
 * Login Message Template
 *
 * Displays a message for already logged-in users with a link to the dashboard.
 *
 * @since 2.15.0
 *
 * @package wc-affiliate
 * @var string $message The message text
 * @var string $dashboard_url URL to the affiliate dashboard
 * @var string $link_text Text for the dashboard link
 */
?>

<p><?php echo esc_html( $message ); ?> <a href="<?php echo esc_url( $dashboard_url ); ?>"><?php echo esc_html( $link_text ); ?></a></p>
