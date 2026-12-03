<?php
/**
 * Dashboard & UI Functions
 *
 * Tabs, notices, and pro features for the dashboard
 *
 * @since   3.0.0
 * @package WC_Affiliate
 */

/**
 * Display login form based on platform
 *
 * @since 1.0
 */
function wca_affiliate_login_form() {
	wp_login_form();

	printf(
		'<p class="lost_password"><a href="%s" target="_blank">%s</a></p>',
		esc_url( wp_lostpassword_url() ),
		esc_html__( 'Lost your password?', 'wc-affiliate' )
	);
}

/**
 * Notice shown on the front end when no affiliate Dashboard page is configured.
 *
 * Used in place of redirecting to the site home page (which is confusing for
 * affiliates and hides the misconfiguration from the admin). Site admins get an
 * actionable message linking to the setting; everyone else gets a neutral one.
 *
 * @since 3.8.0
 *
 * @return string Notice HTML.
 */
function wca_dashboard_missing_notice(): string {
	if ( current_user_can( 'manage_options' ) ) {
		return sprintf(
			'<div class="wca-notice wca-notice--warning" role="alert">%s</div>',
			sprintf(
				/* translators: %s: WC Affiliate basic settings page URL. */
				wp_kses_post( __( '<strong>WC Affiliate:</strong> No affiliate Dashboard page is configured. Set one under <a href="%s">Settings &rarr; Basic</a> so affiliate login can redirect correctly. (Only site administrators can see this notice.)', 'wc-affiliate' ) ),
				esc_url( admin_url( 'admin.php?page=wc-affiliate#/settings/basic' ) )
			)
		);
	}

	return sprintf(
		'<div class="wca-notice wca-notice--info" role="alert">%s</div>',
		esc_html__( 'The affiliate dashboard is temporarily unavailable. Please contact the site administrator.', 'wc-affiliate' )
	);
}

/**
 * Generates and returns the HTML for the affiliate registration form.
 *
 * @param array $atts An array of attributes used to customize the affiliate registration form.
 *
 * @return string The generated HTML markup for the affiliate registration form, passed through the 'wca_affiliate_register_form' filter.
 */
function wca_affiliate_register_form( array $atts ) {
	$form_html = wca_get_template( 'registration-form', 'views/front/forms', array( 'atts' => $atts ) );

	return apply_filters( 'wc_affiliate_registration_form', $form_html );
}
