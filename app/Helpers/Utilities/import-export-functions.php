<?php
/**
 * Import/Export Functions
 *
 * Data type configurations for import/export operations
 *
 * @package WC_Affiliate
 * @since 3.0.0
 */

/**
 * Get available affiliate data types for export/import operations.
 *
 * @return array Array of data type configurations.
 */
function wca_get_affiliate_data_types(): array {
	return apply_filters(
		'wc_affiliate_data_types',
		array(
			'affiliates'   => array(
				'name'        => __( 'Affiliates', 'wc-affiliate' ),
				'description' => __( 'Affiliate user data and settings', 'wc-affiliate' ),
				'model'       => 'Affiliate',
			),
			'visits'       => array(
				'name'        => __( 'Visits', 'wc-affiliate' ),
				'description' => __( 'Affiliate visit tracking data', 'wc-affiliate' ),
				'model'       => 'Visit',
			),
			'referrals'    => array(
				'name'        => __( 'Referrals', 'wc-affiliate' ),
				'description' => __( 'Referral and commission data', 'wc-affiliate' ),
				'model'       => 'Referral',
			),
			'payables'     => array(
				'name'        => __( 'Payables', 'wc-affiliate' ),
				'description' => __( 'Approved and paid referral data', 'wc-affiliate' ),
				'model'       => 'Referral',
			),
			'transactions' => array(
				'name'        => __( 'Transactions', 'wc-affiliate' ),
				'description' => __( 'Payout transaction data', 'wc-affiliate' ),
				'model'       => 'Transaction',
			),
			'settings'     => array(
				'name'        => __( 'Settings', 'wc-affiliate' ),
				'description' => __( 'Plugin configuration and settings', 'wc-affiliate' ),
				'model'       => 'Settings',
			),
			'complete'     => array(
				'name'        => __( 'Complete Data', 'wc-affiliate' ),
				'description' => __( 'All affiliate program data', 'wc-affiliate' ),
				'model'       => 'All',
			),
		)
	);
}

/**
 * Get available export types for affiliate data.
 *
 * @return array Array of export type configurations.
 */
function wca_get_export_types(): array {
	return wca_get_affiliate_data_types();
}

/**
 * Get available import types for affiliate data.
 *
 * @return array Array of import type configurations with validation fields.
 */
function wca_get_import_types(): array {
	$base_types = wca_get_affiliate_data_types();

	// Add import-specific fields.
	$import_types = array();

	foreach ( $base_types as $key => $type ) {
		$import_types[ $key ] = $type;

		// Add required and optional fields based on type.
		switch ( $key ) {
			case 'affiliates':
				$import_types[ $key ]['required_fields'] = array( 'user_email', 'status' );
				$import_types[ $key ]['optional_fields'] = array(
					'user_login',
					'display_name',
					'commission_type',
					'commission_amount',
					'payment_method',
				);
				break;

			case 'visits':
				$import_types[ $key ]['required_fields'] = array( 'affiliate_id', 'page_url', 'visited_at' );
				$import_types[ $key ]['optional_fields'] = array( 'referrer_url', 'campaign', 'ip_address' );
				break;

			case 'referrals':
				$import_types[ $key ]['required_fields'] = array(
					'affiliate_id',
					'order_id',
					'commission',
					'order_total',
				);
				$import_types[ $key ]['optional_fields'] = array(
					'type',
					'visit_id',
					'products',
					'payment_status',
					'transaction_id',
				);
				break;

			case 'payables':
				$import_types[ $key ]['required_fields'] = array(
					'affiliate_id',
					'order_id',
					'commission',
					'order_total',
				);
				$import_types[ $key ]['optional_fields'] = array( 'type', 'visit_id', 'products', 'transaction_id' );
				break;

			case 'transactions':
				$import_types[ $key ]['required_fields'] = array( 'affiliate_id', 'amount', 'payment_method' );
				$import_types[ $key ]['optional_fields'] = array( 'txn_id', 'status', 'requested_at', 'processed_at' );
				break;

			case 'settings':
				$import_types[ $key ]['required_fields'] = array();
				$import_types[ $key ]['optional_fields'] = array( 'basic', 'advanced', 'email', 'payout', 'messages' );
				break;

			case 'complete':
				// Complete import doesn't have specific field requirements.
				$import_types[ $key ]['required_fields'] = array();
				$import_types[ $key ]['optional_fields'] = array();
				break;
		}
	}

	return apply_filters( 'wc_affiliate_import_types', $import_types );
}

/**
 * Absolute path to the directory that stores generated export files.
 *
 * Centralised so the exporter and the installer agree on one location.
 *
 * @since 3.9.1
 *
 * @return string Export directory path (no trailing slash).
 */
function wca_get_export_dir(): string {
	$upload_dir = wp_upload_dir();

	return untrailingslashit( $upload_dir['basedir'] ) . '/wc-affiliate-exports';
}

/**
 * Harden a directory against direct public web access (defense in depth).
 *
 * Writes the standard protection files — an Apache `.htaccess` deny rule, an IIS
 * `web.config` deny rule, and empty `index.php` / `index.html` guards — so files placed
 * in the directory (e.g. generated data exports containing affiliate, transaction and
 * referral data) can be neither listed nor downloaded directly over HTTP. Each file is
 * written only when missing, so this is cheap and safe to call on every export and on
 * activation (it retroactively protects directories created before this guard existed).
 *
 * Legitimate downloads are streamed server-side through an authenticated, nonce-checked
 * handler that reads from disk directly, so they are unaffected by these deny rules.
 *
 * @since 3.9.1
 *
 * @param string $dir Absolute path to the directory to protect.
 *
 * @return bool True when the directory exists (or was created) and the guards are present.
 */
function wca_protect_directory( string $dir ): bool {
	if ( '' === $dir ) {
		return false;
	}

	if ( ! file_exists( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return false;
	}

	$files = array(
		'.htaccess'  => "# WC Affiliate — deny direct web access to generated files.\n"
			. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
			. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n",
		'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
			. "<configuration>\n\t<system.webServer>\n\t\t<authorization>\n"
			. "\t\t\t<deny users=\"*\" />\n\t\t</authorization>\n\t</system.webServer>\n</configuration>\n",
		'index.php'  => "<?php\n// Silence is golden.\n",
		'index.html' => '',
	);

	foreach ( $files as $name => $contents ) {
		$path = untrailingslashit( $dir ) . '/' . $name;
		if ( ! file_exists( $path ) ) {
			file_put_contents( $path, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}

	return true;
}
