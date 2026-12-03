<?php

namespace WC_Affiliate\Models;

defined( 'ABSPATH' ) || exit;

use WC_Affiliate\Abstracts\Model;
use WC_Affiliate\Traits\Validation;
use WP_Error;

/**
 * Class Settings
 *
 * Handles options configuration for the application. Manages all settings
 * in a single wc_affiliate_settings option with cache, validation, and sanitization.
 * Implements deep merge functionality for hierarchical settings data.
 *
 * @since 1.0.0
 */
class Settings extends Model {

	use Validation;

	/**
	 * Main settings option key
	 */
	const SETTINGS_KEY = 'wc_affiliate_settings';

	/**
	 * SetupWizard data option key
	 */
	const WIZARD_KEY = 'wc_affiliate_wizard_data';

	/**
	 * Option cache
	 *
	 * @var array
	 */
	private static array $cache = array();

	/**
	 * Get option value
	 *
	 * Retrieves a setting value from the WC Affiliate settings structure.
	 * Supports nested access using dot notation (e.g., 'basic.general.dashboard_page').
	 *
	 * @since 1.0.0
	 *
	 * @param string $page Settings page key (e.g., 'basic', 'advanced', 'email').
	 * @param string $key Settings section/field key within the page.
	 * @param mixed  $default Default value if option not set.
	 *
	 * @return mixed
	 */
	public function get_option( string $page, string $key = '', $default = '' ) {
		$settings = $this->get_all_settings();

		// Support nested access: page.key or page.key.field.
		if ( strpos( $key, '.' ) !== false ) {
			$value = $settings[ $page ] ?? array();

			return wca_get_nested_value( $value, $key ) ?? $default;
		}

		// If key is provided, access nested: settings[page][key].
		if ( ! empty( $key ) ) {
			return $settings[ $page ][ $key ] ?? $default;
		}

		// Single level access: settings[page].
		$value = $settings[ $page ] ?? $default;

		return apply_filters( 'wc_affiliate_get_option', $value, $page, $key, $default );
	}

	/**
	 * Set option value
	 *
	 * Updates a setting value in the WC Affiliate settings structure.
	 * Supports nested access using dot notation (e.g., 'basic.general.dashboard_page').
	 *
	 * @since 1.0.0
	 *
	 * @param string $page Settings page key (e.g., 'basic', 'advanced', 'email').
	 * @param string $key Settings section/field key within the page.
	 * @param mixed  $value Value to set.
	 *
	 * @return self
	 */
	public function set_option( string $page, string $key = '', $value = '' ): self {
		// Allow filtering the value before setting.
		$value    = apply_filters( 'wc_affiliate_settings_set_option_value', $value, $page, $key );
		$settings = array();

		// Support nested access: page.key.
		if ( ! empty( $key ) && null !== $value ) {
			$settings[ $page ][ $key ] = $value;
		} elseif ( ! empty( $key ) ) {
			$settings[ $page ] = $key;
		}

		$this->update_settings( $settings );

		return $this;
	}

	/**
	 * Get all settings
	 *
	 * @since 1.0.0
	 *
	 * @return array All settings
	 */
	public function get_all_settings(): array {
		if ( ! isset( self::$cache[ self::SETTINGS_KEY ] ) ) {
			self::$cache[ self::SETTINGS_KEY ] = get_option( self::SETTINGS_KEY, array() );
		}

		return self::$cache[ self::SETTINGS_KEY ];
	}

	/**
	 * Clear the in-process settings cache so the next read hits the DB.
	 *
	 * @return void
	 */
	public static function reset_cache(): void {
		unset( self::$cache[ self::SETTINGS_KEY ] );
	}

	/**
	 * Update settings with deep merge
	 *
	 * Performs a deep merge of new settings with existing settings to preserve
	 * nested structure and prevent data loss.
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings Settings to update.
	 *
	 * @return bool True on success, False on failure
	 */
	public function update_settings( array $settings ): bool {
		// Allow filtering settings before update.
		$settings = apply_filters( 'wc_affiliate_settings_before_update', $settings );

		// Fire action before updating settings.
		do_action( 'wc_affiliate_settings_before_update_action', $settings );

		$existing_settings = $this->get_all_settings();
		$settings_data     = $this->deep_merge( $existing_settings, $settings );

		return $this->update_settings_data( $settings_data );
	}

	/**
	 * Update settings data
	 *
	 * @since 1.0.0
	 *
	 * @param array $settings_data Settings data to update.
	 *
	 * @return bool True on success, WP_Error on failure
	 */
	public function update_settings_data( array $settings_data ): bool {
		// Update cache.
		self::$cache[ self::SETTINGS_KEY ] = $settings_data;

		// Save to database.
		$result = update_option( self::SETTINGS_KEY, $settings_data, false );

		if ( $result ) {
			do_action( 'wc_affiliate_settings_updated', $settings_data );
		}

		wp_cache_delete( self::SETTINGS_KEY, 'options' );

		return $result;
	}

	/**
	 * Get default settings
	 *
	 * Extracts default values from the settings pages configuration.
	 *
	 * @since 1.0.0
	 *
	 * @return array Default settings
	 */
	public function get_defaults(): array {
		$pages    = wca_get_settings_pages();
		$defaults = array();

		foreach ( $pages as $page_key => $page_config ) {
			$defaults[ $page_key ] = $this->get_page_defaults( $page_key );
		}

		return apply_filters( 'wc_affiliate_default_settings', $defaults );
	}

	/**
	 * Get setup wizard default settings
	 *
	 * Returns default values for pages that are part of the setup wizard.
	 * Uses the setup wizard pages configuration to collect defaults.
	 *
	 * @since 1.0.0
	 *
	 * @return array Setup wizard default settings
	 */
	public function get_setup_wizard_defaults(): array {
		$wizard_pages = wca_get_setup_wizard_pages();
		$defaults     = array();

		foreach ( $wizard_pages as $page_key => $page_config ) {
			$defaults[ $page_key ] = $this->get_wizard_page_defaults( $page_key );
		}

		return apply_filters( 'wc_affiliate_setup_wizard_default_settings', $defaults );
	}

	/**
	 * Extract default values from page configuration
	 *
	 * Common method to extract default values from page/section/tab configurations.
	 *
	 * @since 1.0.0
	 *
	 * @param array $page_config page configuration array.
	 * @param bool  $include_tabs Whether to include tab configurations.
	 *
	 * @return array Extracted default values.
	 */
	protected function extract_page_defaults( array $page_config, bool $include_tabs = true ): array {
		$defaults = array();

		// Handle sections: { section_id: { field_id: default_value } }.
		if ( isset( $page_config['sections'] ) ) {
			foreach ( $page_config['sections'] as $section_id => $section ) {
				if ( isset( $section['fields'] ) ) {
					$defaults[ $section_id ] = array();
					foreach ( $section['fields'] as $field_key => $field_config ) {
						if ( isset( $field_config['default'] ) ) {
							$defaults[ $section_id ][ $field_key ] = $field_config['default'];
						}
					}
				}
			}
		}

		// Handle tabs: { tab_id: { section_id: { field_id: default_value } } }.
		if ( $include_tabs && isset( $page_config['tabs'] ) ) {
			foreach ( $page_config['tabs'] as $tab_id => $tab ) {
				$defaults[ $tab_id ] = array();

				// Handle tab sections.
				if ( isset( $tab['sections'] ) ) {
					foreach ( $tab['sections'] as $section_id => $section ) {
						if ( isset( $section['fields'] ) ) {
							$defaults[ $tab_id ][ $section_id ] = array();
							foreach ( $section['fields'] as $field_key => $field_config ) {
								if ( isset( $field_config['default'] ) ) {
									$defaults[ $tab_id ][ $section_id ][ $field_key ] = $field_config['default'];
								}
							}
						}
					}
				}

				// Handle inline fields.
				if ( isset( $tab['inline_fields'] ) ) {
					foreach ( $tab['inline_fields'] as $field_key => $field_config ) {
						if ( isset( $field_config['default'] ) ) {
							$defaults[ $tab_id ][ $field_key ] = $field_config['default'];
						}
					}
				}
			}
		}

		return $defaults;
	}

	/**
	 * Get setup wizard page default values
	 *
	 * @since 1.0.0
	 *
	 * @param string $page Wizard page.
	 *
	 * @return array
	 */
	public function get_wizard_page_defaults( string $page ): array {
		$pages       = wca_get_setup_wizard_pages();
		$page_config = $pages[ $page ] ?? array();

		return $this->extract_page_defaults( $page_config, false );
	}

	/**
	 * Get page default values
	 *
	 * @since 1.0.0
	 *
	 * @param string $page Settings page.
	 *
	 * @return array
	 */
	public function get_page_defaults( string $page ): array {
		$pages       = wca_get_settings_pages();
		$page_config = $pages[ $page ] ?? array();

		return $this->extract_page_defaults( $page_config, true );
	}

	/**
	 * Deep merge two arrays recursively
	 *
	 * Merges source array into target array, preserving nested structure.
	 * Arrays and primitive values are directly assigned.
	 * Objects (associative arrays) are recursively merged.
	 *
	 * @since 1.0.0
	 *
	 * @param array $target Target array to merge into.
	 * @param array $source Source array to merge from.
	 *
	 * @return array Merged array
	 */
	protected function deep_merge( array $target, array $source ): array {
		foreach ( $source as $key => $value ) {
			if ( is_array( $value ) && isset( $target[ $key ] ) && is_array( $target[ $key ] ) ) {
				// Check if array is associative (object-like) or indexed.
				if ( $this->is_assoc_array( $value ) && $this->is_assoc_array( $target[ $key ] ) ) {
					// Recursively merge associative arrays.
					$target[ $key ] = $this->deep_merge( $target[ $key ], $value );
				} else {
					// Replace indexed arrays completely.
					$target[ $key ] = $value;
				}
			} else {
				// Directly assign primitive values or new keys.
				$target[ $key ] = $value;
			}
		}

		return $target;
	}

	/**
	 * Check if array is associative
	 *
	 * Determines whether an array is associative (has string keys) or indexed.
	 *
	 * @since 1.0.0
	 *
	 * @param array $array_data Array to check.
	 *
	 * @return bool True if associative, false if indexed
	 */
	protected function is_assoc_array( array $array_data ): bool {
		if ( empty( $array_data ) ) {
			return false;
		}

		return array_keys( $array_data ) !== range( 0, count( $array_data ) - 1 );
	}

	/**
	 * Get all wizard data
	 *
	 * Retrieves the complete setup wizard data structure.
	 *
	 * @since 1.0.0
	 *
	 * @return array All wizard data
	 */
	public function get_all_wizard_data(): array {
		if ( ! isset( self::$cache[ self::WIZARD_KEY ] ) ) {
			self::$cache[ self::WIZARD_KEY ] = get_option( self::WIZARD_KEY, array() );
		}

		return self::$cache[ self::WIZARD_KEY ];
	}

	/**
	 * Get wizard data value
	 *
	 * Retrieves a wizard data value from the setup wizard data structure.
	 *
	 * @since 1.0.0
	 *
	 * @param string $page Wizard data page key.
	 * @param string $key Wizard data section/field key within the page.
	 * @param mixed  $default Default value if not set.
	 *
	 * @return mixed
	 */
	public function get_wizard_data( string $page, string $key = '', $default = '' ) {
		$wizard_data = $this->get_all_wizard_data();

		// Support nested access: page.key.
		if ( ! empty( $key ) ) {
			return $wizard_data[ $page ][ $key ] ?? $default;
		}

		// Single level access: wizard_data[page].
		$value = $wizard_data[ $page ] ?? $default;

		return apply_filters( 'wc_affiliate_get_wizard_data', $value, $page, $key, $default );
	}

	/**
	 * Set wizard data value
	 *
	 * Updates a wizard data value in the setup wizard data structure.
	 *
	 * @since 1.0.0
	 *
	 * @param string $page Wizard data page key.
	 * @param string $key Wizard data section/field key within the page.
	 * @param mixed  $value Value to set.
	 *
	 * @return self
	 */
	public function set_wizard_data( string $page, string $key = '', $value = '' ): self {
		$wizard_data = $this->get_all_wizard_data();

		// Support nested access: page.key.
		if ( ! empty( $key ) && null !== $value ) {
			if ( ! isset( $wizard_data[ $page ] ) ) {
				$wizard_data[ $page ] = array();
			}
			$wizard_data[ $page ][ $key ] = $value;
		} elseif ( ! empty( $key ) ) {
			// Single level access: set_wizard_data(page, value).
			$wizard_data[ $page ] = array( $key );
		} else {
			// Single level access.
			$wizard_data[ $page ] = $value;
		}

		$this->update_wizard_data( $wizard_data );

		return $this;
	}

	/**
	 * Update wizard data
	 *
	 * @since 1.0.0
	 *
	 * @param array $wizard_data Wizard data to update.
	 *
	 * @return bool True on success, WP_Error on failure
	 */
	public function update_wizard_data( array $wizard_data ): bool {
		// Update cache.
		self::$cache[ self::WIZARD_KEY ] = $wizard_data;

		// Save to database.
		$result = update_option( self::WIZARD_KEY, $wizard_data, false );

		if ( $result ) {
			do_action( 'wc_affiliate_wizard_data_updated', $wizard_data );
		}

		wp_cache_delete( self::WIZARD_KEY, 'options' );

		return $result;
	}

	/**
	 * Clear cache
	 *
	 * @since 1.0.0
	 */
	public function clear_cache(): void {
		self::$cache = array();
	}

	/**
	 * Export settings
	 *
	 * @since 1.0.0
	 *
	 * @return array Exported settings with metadata
	 */
	public function export_settings(): array {
		$settings = $this->get_all_settings();

		$data = array(
			'data'        => $settings,
			'export_info' => array(
				'version'   => WC_AFFILIATE_VERSION,
				'timestamp' => time(),
				'site_url'  => home_url(),
			),
		);

		return apply_filters( 'wc_affiliate_settings_export', $data );
	}

	/**
	 * Import settings
	 *
	 * @since 1.0.0
	 *
	 * @param array $import_data Import data.
	 *
	 * @return bool|WP_Error True on success, WP_Error on failure
	 */
	public function import_settings( array $import_data ) {
		if ( ! isset( $import_data['data'] ) || ! is_array( $import_data['data'] ) ) {
			return new WP_Error( 'invalid_import_data', __( 'Invalid import data format', 'wc-affiliate' ) );
		}

		$settings = $import_data['data'];

		$settings = apply_filters( 'wc_affiliate_import_settings', $settings, $import_data );

		return $this->update_settings( $settings );
	}
}
