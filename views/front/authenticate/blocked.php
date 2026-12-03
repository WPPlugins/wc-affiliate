<?php
/**
 * Blocked Account Status Template
 *
 * Displays a message for users whose affiliate account is blocked.
 *
 * @since 2.15.0
 * @package wc-affiliate
 */
?>

<div class="bg-white p-8 rounded-xl mb-6">
	<div class="text-center">
		<div class="mb-6">
			<div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-errorBG mb-4">
				<svg class="h-8 w-8 text-error" fill="none" viewBox="0 0 24 24" stroke="currentColor">
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
				</svg>
			</div>
			<h3 class="text-2xl font-inter font-semibold text-wca-title mb-2">
				<?php esc_html_e( 'Account Blocked', 'wc-affiliate' ); ?>
			</h3>
			<p class="text-base font-inter text-wca-body-desc">
				<?php esc_html_e( 'Your account is blocked.', 'wc-affiliate' ); ?>
			</p>
		</div>
	</div>
</div>
