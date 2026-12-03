<?php
/**
 * Rejected Application Status Template
 *
 * Displays a message for affiliates whose applications were rejected.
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
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
				</svg>
			</div>
			<h3 class="text-2xl font-inter font-semibold text-wca-title mb-2">
				<?php esc_html_e( 'Application Rejected', 'wc-affiliate' ); ?>
			</h3>
			<p class="text-base font-inter text-wca-body-desc">
				<?php esc_html_e( 'Your application is rejected.', 'wc-affiliate' ); ?>
			</p>
		</div>
	</div>
</div>
