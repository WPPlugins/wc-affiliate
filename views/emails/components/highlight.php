<?php
/**
 * Email Highlight Template
 *
 * Displays important content in a highlighted box within emails.
 *
 * @since 2.15.0
 * @package wc-affiliate
 * @var string $content HTML content to highlight
 */

/**
 * Filter the highlight wrapper HTML
 *
 * @param string $wrapper_html The wrapper HTML
 * @param string $content The content being highlighted
 */
$wrapper_html = apply_filters( 'wc_affiliate_email_highlight_wrapper', '<div class="highlight">%s</div>', $content );
printf( $wrapper_html, $content );
