<?php
/**
 * Affiliate Login Shortcode Template
 *
 * Displays a tabbed Login/Registration interface by default. When rendered with
 * $registration = false (the standalone [wc-affiliate-login registration="false"]
 * shortcode), shows only the login form — no tabs, no registration form.
 *
 * @since 2.15.0
 * @package wc-affiliate
 *
 * @var array $atts         Shortcode attributes.
 * @var bool  $registration When false, render only the login form (no tabs/registration).
 */

$atts         = $atts ?? array();
$registration = $registration ?? true;
?>

<?php if ( ! $registration ) : ?>
	<div class="wca-login-tabs wca-login-form-only">
		<div class="wca-form-title">
			<h2><?php esc_html_e( 'Affiliate Login', 'wc-affiliate' ); ?></h2>
		</div>
		<div class="wca-tab-contents">
			<div id="wca-login-form" class="wca-tab-content active">
				<?php wca_affiliate_login_form(); ?>
			</div>
		</div>
	</div>
<?php else : ?>
	<div class="wca-login-tabs">
		<div class="wca-form-title">
			<h2><?php esc_html_e( 'Become An Affiliate', 'wc-affiliate' ); ?></h2>
			<p><?php esc_html_e( 'Join our affiliate program and start earning today', 'wc-affiliate' ); ?></p>
		</div>

		<div class="wca-tab-btns">
			<button class="wca-tab-btn active" data-tab="login"><?php esc_html_e( 'Login', 'wc-affiliate' ); ?></button>
			<button class="wca-tab-btn" data-tab="register"><?php esc_html_e( 'Registration', 'wc-affiliate' ); ?></button>
		</div>
		<div class="wca-tab-contents">
			<div id="wca-login-form" class="wca-tab-content active">
				<?php wca_affiliate_login_form(); ?>
			</div>
			<div id="wca-register-form" class="wca-tab-content">
				<?php echo wca_affiliate_register_form( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</div>
	</div>
<?php endif; ?>
