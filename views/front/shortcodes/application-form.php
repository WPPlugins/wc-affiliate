<?php
/**
 * Affiliate Application Form Shortcode Template
 *
 * Wraps the registration form in a styled panel for shortcode display.
 *
 * @since 2.15.0
 * @package wc-affiliate
 *
 * @var array $atts Shortcode attributes
 */

$atts = $atts ?? array();
?>
	<div class="wca-application-form-panel max-w-225 m-auto bg-[#ffffff] p-10 rounded-3xl border border-[#F1E8FF] mb-12.5">
		<?php echo wca_affiliate_register_form( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
<?php
