<?php

namespace WC_Affiliate\API;

defined( 'ABSPATH' ) || exit;

use WC_Affiliate\Models\Settings as SettingsModel;
use WC_Affiliate\Traits\Auth;
use WC_Affiliate\Traits\Rest;
use WC_Affiliate\Traits\Validation;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class Settings
 *
 * Handles the settings management operations for the WC Affiliate plugin,
 * including retrieving settings configuration, getting/setting values,
 * and managing different settings sections with deep merge support.
 *
 * @since 1.0.0
 */
class Settings {

	use Auth;
	use Rest;
	use Validation;

	/**
	 * Cached settings pages configuration
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	protected ?array $pages_cache = null;

	/**
	 * Non-data field types that should be skipped during validation/sanitization
	 *
	 * @since 1.0.0
	 * @var array
	 */
	const NON_DATA_FIELD_TYPES = array( 'html', 'button', 'heading', 'divider' );

	/**
	 * Get settings defaults
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request REST request object.
	 *
	 * @return WP_REST_Response
	 */
	public function get_defaults( WP_REST_Request $request ): WP_REST_Response {
		$page = sanitize_text_field( $request->get_param( 'page' ) );

		$settings_model = new SettingsModel();

		if ( $page ) {
			$defaults = $settings_model->get_page_defaults( $page );
		} else {
			$defaults = $settings_model->get_defaults();
		}

		return $this->response_success( $defaults );
	}

	/**
	 * Get settings configuration
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request REST request object.
	 *
	 * @return WP_REST_Response
	 */
	public function get_config( WP_REST_Request $request ): WP_REST_Response {
		$page  = sanitize_text_field( $request->get_param( 'page' ) );
		$pages = wca_get_settings_pages();

		if ( $page && isset( $pages[ $page ] ) ) {
			return $this->response_success( $pages[ $page ] );
		}

		return $this->response_success( $pages );
	}

	/**
	 * Get settings values
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request REST request object.
	 *
	 * @return WP_REST_Response
	 */
	public function get_values( WP_REST_Request $request ): WP_REST_Response {
		$page = sanitize_text_field( $request->get_param( 'page' ) );

		if ( $page ) {
			$values = wca_get_option( $page, '', array() );
			$values = apply_filters( 'wc_affiliate_api_settings_values', $values, $page, $request );

			return $this->response_success( $values );
		}

		// Get all pages.
		$all_values = wca_get_settings_values();
		$all_values = apply_filters( 'wc_affiliate_api_settings_all_values', $all_values, $request );

		return $this->response_success( $all_values );
	}

	/**
	 * Update settings with deep merge support
	 *
	 * Handles both single page updates and bulk updates of all settings.
	 * Implements deep merge to preserve nested structure and prevent data loss.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request REST request object.
	 *
	 * @return WP_Error|WP_REST_Response
	 */
	public function update( WP_REST_Request $request ) {
		$page   = sanitize_text_field( $request->get_param( 'page' ) );
		$values = $request->get_param( 'values' );

		// Validate values parameter.
		if ( ! is_array( $values ) ) {
			return $this->response_error( __( 'Invalid data structure', 'wc-affiliate' ), 400 );
		}

		// Allow plugins to validate before save.
		$validation_result = apply_filters( 'wc_affiliate_settings_validate_before_save', true, $values, $page );
		if ( is_wp_error( $validation_result ) ) {
			return $this->response_error( $validation_result->get_error_message(), 400 );
		}

		if ( ! empty( $page ) ) {
			$pages_data[ $page ] = $values;
		} else {
			$pages_data = $values;
		}

		$sanitized_values       = array();
		$block_setting_page_ids = apply_filters( 'wc_affiliate_block_setting_page_ids', array( 'wizard' ) );
		$pages                  = wca_get_settings_pages();

		foreach ( $pages_data as $page_key => $page_values ) {
			// Skip blocked pages.
			if ( in_array( $page_key, $block_setting_page_ids, true ) ) {
				continue;
			}

			// Validate page exists.
			if ( ! isset( $pages[ $page_key ] ) ) {
				return $this->response_error(
					sprintf(
					/* translators: %s: Settings page key. */
						__( 'Invalid settings page: %s', 'wc-affiliate' ),
						$page_key
					)
				);
			}

			// Update configuration with dynamically generated fields.
			$updated_page_config = $this->update_config_with_dynamic_fields( $page_values, $pages[ $page_key ] );

			// Validate page data.
			$validation_error = $this->validate_page_data( $page_values, $updated_page_config, $page_key, $pages_data );

			if ( is_wp_error( $validation_error ) ) {
				return $this->response_error(
					$validation_error->get_error_message(),
					400,
					array(
						'field_errors' => $validation_error->get_error_data( 'field_errors' ),
					)
				);
			}

			// Sanitize and store.
			$sanitized_values[ $page_key ] = $this->sanitize_page_data( $page_values, $updated_page_config );
		}

		$option_model = new SettingsModel();

		// Update all settings with deep merge.
		$option_model->update_settings( $sanitized_values );

		return $this->response_success( wca_get_settings_values(), __( 'Settings updated successfully', 'wc-affiliate' ) );
	}

	/**
	 * Reset settings to defaults
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response
	 */
	public function reset(): WP_REST_Response {
		$option_model = new SettingsModel();
		$defaults     = $option_model->get_defaults();

		// Reset settings to defaults.
		$option_model->update_settings( $defaults );

		return $this->response_success( $defaults, __( 'Settings reset to defaults successfully', 'wc-affiliate' ) );
	}

	/**
	 * Get payment methods
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response
	 */
	public function get_payment_methods(): WP_REST_Response {
		return $this->response_success( wca_get_active_payment_methods_options() );
	}

	/**
	 * Get countries list
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response
	 */
	public function get_countries(): WP_REST_Response {
		$countries_file = WC_AFFILIATE_PLUGIN_DIR . 'sample-data/countries.php';

		if ( ! file_exists( $countries_file ) ) {
			return $this->response_success( array() );
		}

		$countries = include $countries_file;
		$countries = is_array( $countries ) ? $countries : array();
		$formatted = array();

		foreach ( $countries as $code => $name ) {
			$formatted[] = array(
				'label' => $name,
				'value' => $code,
			);
		}

		return $this->response_success( $formatted );
	}

	/**
	 * Update page configuration with dynamically generated fields
	 *
	 * @since 2.16.0
	 *
	 * @param array $page_values Current page values.
	 * @param array $page_config Page configuration.
	 *
	 * @return array Updated page configuration with dynamic fields.
	 */
	protected function update_config_with_dynamic_fields( array $page_values, array $page_config ): array {
		$updated_config = $page_config;

		// Check if any fields in the values have generates_fields configuration.
		foreach ( $page_values as $section_key => $section_values ) {
			if ( ! is_array( $section_values ) ) {
				continue;
			}

			foreach ( $section_values as $field_key => $field_value ) {
				// Find the field configuration.
				$field_config = $this->find_field_config( $page_config, $section_key, $field_key );

				if ( $field_config && isset( $field_config['generates_fields'] ) ) {
					// Update the configuration with dynamically generated fields.
					$updated_config = $this->generate_dynamic_fields_config(
						$updated_config,
						$field_config,
						$field_value,
						$section_key
					);
				}
			}
		}

		return $updated_config;
	}

	/**
	 * Find field configuration in page config
	 *
	 * @since 2.16.0
	 *
	 * @param array  $page_config Page configuration.
	 * @param string $section_key Section key.
	 * @param string $field_key   Field key.
	 *
	 * @return array|null Field configuration or null if not found.
	 */
	protected function find_field_config( array $page_config, string $section_key, string $field_key ): ?array {
		if ( isset( $page_config['sections'][ $section_key ]['fields'][ $field_key ] ) ) {
			return $page_config['sections'][ $section_key ]['fields'][ $field_key ];
		}

		// Check tabs.
		if ( isset( $page_config['tabs'] ) ) {
			foreach ( $page_config['tabs'] as $tab ) {
				if ( isset( $tab['sections'][ $section_key ]['fields'][ $field_key ] ) ) {
					return $tab['sections'][ $section_key ]['fields'][ $field_key ];
				}
			}
		}

		return null;
	}

	/**
	 * Generate dynamic fields configuration
	 *
	 * @since 2.16.0
	 *
	 * @param array  $page_config  Page configuration.
	 * @param array  $field_config Field configuration with generates_fields.
	 * @param mixed  $field_value  Current field value.
	 * @param string $section_key  Section key where dynamic fields should be added.
	 *
	 * @return array Updated page configuration.
	 */
	protected function generate_dynamic_fields_config( array $page_config, array $field_config, $field_value, string $section_key ): array {
		if ( ! isset( $field_config['generates_fields'] ) ) {
			return $page_config;
		}

		$generates_config = $field_config['generates_fields'];

		// Determine the number of fields to generate.
		$count = 0;
		if ( isset( $generates_config['type'] ) && 'range' === $generates_config['type'] ) {
			if ( is_numeric( $field_value ) ) {
				$min   = $generates_config['value_range']['min'] ?? 0;
				$max   = $generates_config['value_range']['max'] ?? 10;
				$count = max( $min, min( $max, intval( $field_value ) ) );
			}
		}

		if ( $count <= 0 ) {
			return $page_config;
		}

		// Create updated config.
		$updated_config = $page_config;

		// Ensure sections exist.
		if ( ! isset( $updated_config['sections'][ $section_key ]['fields'] ) ) {
			$updated_config['sections'][ $section_key ]['fields'] = array();
		}

		$fields = &$updated_config['sections'][ $section_key ]['fields'];

		// Generate fields based on pattern and field types.
		if ( isset( $generates_config['field_pattern'] ) && isset( $generates_config['field_types'] ) ) {
			$pattern     = $generates_config['field_pattern'];
			$field_types = $generates_config['field_types'];

			for ( $i = 2; $i <= $count; $i++ ) {
				foreach ( $field_types as $type_config ) {
					$field_name = str_replace( '{level}', $i, str_replace( '{type}', $type_config['id'], $pattern ) );

					if ( ! isset( $fields[ $field_name ] ) ) {
						$fields[ $field_name ] = array_merge(
							$type_config,
							array(
								'id'           => $field_name,
								'generated_by' => $field_config['id'],
								'generated'    => true,
							)
						);
					}
				}
			}
		}

		return $updated_config;
	}

	/**
	 * Validate page data against configuration
	 *
	 * @since 1.0.0
	 *
	 * @param array  $page_data      Page data to validate.
	 * @param array  $page_config    Page configuration.
	 * @param string $page_key       Page key for building field paths.
	 * @param array  $all_pages_data All pages data.
	 *
	 * @return true|WP_Error True on success, WP_Error on failure.
	 */
	protected function validate_page_data( array $page_data, array $page_config, string $page_key, array $all_pages_data ) {
		$field_errors = array();

		// Validate sections.
		if ( isset( $page_config['sections'] ) && is_array( $page_config['sections'] ) ) {
			foreach ( $page_config['sections'] as $section_id => $section ) {
				if ( isset( $section['fields'] ) && isset( $page_data[ $section_id ] ) ) {
					$section_field_errors = $this->validate_section_fields(
						$page_data[ $section_id ],
						$section['fields'],
						"{$page_key}.{$section_id}",
						$all_pages_data
					);
					if ( ! empty( $section_field_errors ) ) {
						$field_errors = array_merge( $field_errors, $section_field_errors );
					}
				}
			}
		}

		// Validate tabs.
		if ( isset( $page_config['tabs'] ) && is_array( $page_config['tabs'] ) ) {
			foreach ( $page_config['tabs'] as $tab_id => $tab ) {
				if ( ! isset( $page_data[ $tab_id ] ) ) {
					continue;
				}

				// Validate inline fields.
				if ( isset( $tab['inline_fields'] ) && is_array( $tab['inline_fields'] ) ) {
					$inline_field_errors = $this->validate_section_fields(
						$page_data[ $tab_id ],
						$tab['inline_fields'],
						"{$page_key}.{$tab_id}",
						$all_pages_data
					);
					if ( ! empty( $inline_field_errors ) ) {
						$field_errors = array_merge( $field_errors, $inline_field_errors );
					}
				}

				// Validate tab sections.
				if ( isset( $tab['sections'] ) && is_array( $tab['sections'] ) ) {
					foreach ( $tab['sections'] as $section_id => $section ) {
						if ( isset( $section['fields'] ) && isset( $page_data[ $tab_id ][ $section_id ] ) ) {
							$section_field_errors = $this->validate_section_fields(
								$page_data[ $tab_id ][ $section_id ],
								$section['fields'],
								"{$page_key}.{$tab_id}.{$section_id}",
								$all_pages_data
							);
							if ( ! empty( $section_field_errors ) ) {
								$field_errors = array_merge( $field_errors, $section_field_errors );
							}
						}
					}
				}
			}
		}

		if ( ! empty( $field_errors ) ) {
			$error = new WP_Error( 'validation_failed', __( 'Validation failed', 'wc-affiliate' ) );
			$error->add_data( $field_errors, 'field_errors' );

			return $error;
		}

		return true;
	}

	/**
	 * Validate section fields
	 *
	 * @since 1.0.0
	 *
	 * @param array  $data       Section data to validate.
	 * @param array  $fields     Field configurations.
	 * @param string $path       Field path for error messages.
	 * @param array  $full_data  Full page data for cross-field dependencies.
	 *
	 * @return array Array of field-specific error messages keyed by field name.
	 */
	protected function validate_section_fields( array $data, array $fields, string $path = '', array $full_data = array() ): array {
		$field_errors = array();

		foreach ( $fields as $field_key => $field_config ) {
			$field_type = $field_config['type'] ?? '';

			// Skip non-data fields.
			if ( in_array( $field_type, self::NON_DATA_FIELD_TYPES, true ) ) {
				continue;
			}

			$value = $data[ $field_key ] ?? null;

			// Skip validation for dynamically generated fields that aren't in the original data.
			if ( isset( $field_config['generated'] ) && $field_config['generated'] && null === $value ) {
				continue;
			}

			// Use the comprehensive validation helper function.
			$validation_result = wca_validate_field_value( $value, $field_config, $full_data );
			if ( is_wp_error( $validation_result ) ) {
				$field_name                  = $path ? "{$path}.{$field_key}" : $field_key;
				$field_errors[ $field_name ] = $validation_result->get_error_message();
			}
		}

		return $field_errors;
	}

	/**
	 * Sanitize page data
	 *
	 * @since 1.0.0
	 *
	 * @param array $data        page data to sanitize.
	 * @param array $page_config page configuration.
	 *
	 * @return array Sanitized data.
	 */
	protected function sanitize_page_data( array $data, array $page_config ): array {
		$sanitized = array();

		// Sanitize sections.
		if ( isset( $page_config['sections'] ) && is_array( $page_config['sections'] ) ) {
			foreach ( $page_config['sections'] as $section_id => $section ) {
				if ( isset( $section['fields'] ) && isset( $data[ $section_id ] ) ) {
					$sanitized[ $section_id ] = $this->sanitize_section_fields( $data[ $section_id ], $section['fields'] );
				}
			}
		}

		// Sanitize tabs.
		if ( isset( $page_config['tabs'] ) && is_array( $page_config['tabs'] ) ) {
			foreach ( $page_config['tabs'] as $tab_id => $tab ) {
				if ( ! isset( $data[ $tab_id ] ) ) {
					continue;
				}

				$sanitized[ $tab_id ] = array();

				// Sanitize inline fields.
				if ( isset( $tab['inline_fields'] ) && is_array( $tab['inline_fields'] ) ) {
					$inline_sanitized     = $this->sanitize_section_fields( $data[ $tab_id ], $tab['inline_fields'] );
					$sanitized[ $tab_id ] = array_merge( $sanitized[ $tab_id ], $inline_sanitized );
				}

				// Sanitize tab sections.
				if ( isset( $tab['sections'] ) && is_array( $tab['sections'] ) ) {
					foreach ( $tab['sections'] as $section_id => $section ) {
						if ( isset( $section['fields'] ) && isset( $data[ $tab_id ][ $section_id ] ) ) {
							$sanitized[ $tab_id ][ $section_id ] = $this->sanitize_section_fields(
								$data[ $tab_id ][ $section_id ],
								$section['fields']
							);
						}
					}
				}
			}
		}

		return $sanitized;
	}

	/**
	 * Sanitize section fields
	 *
	 * @since 1.0.0
	 *
	 * @param array $data   Section data to sanitize.
	 * @param array $fields Field configurations.
	 *
	 * @return array Sanitized data.
	 */
	protected function sanitize_section_fields( array $data, array $fields ): array {
		$sanitized = array();

		foreach ( $fields as $field_key => $field_config ) {
			$field_type = $field_config['type'] ?? '';

			// Skip non-data fields.
			if ( in_array( $field_type, self::NON_DATA_FIELD_TYPES, true ) ) {
				continue;
			}

			if ( ! isset( $data[ $field_key ] ) ) {
				// For dynamically generated fields, use default value if available.
				if ( isset( $field_config['generated'] ) && $field_config['generated'] ) {
					$value = $field_config['default'] ?? '';
				} else {
					continue;
				}
			} else {
				$value = $data[ $field_key ];
			}

			if ( isset( $field_config['format'] ) && 'email_list' === $field_config['format'] ) {
				$parts = array_filter(
					array_map(
						static fn( $part ) => sanitize_email( trim( $part ) ),
						explode( ',', (string) $value )
					)
				);

				$sanitized[ $field_key ] = implode( ', ', array_unique( $parts ) );
				continue; // Next field in the outer foreach.
			}

			// Type-specific sanitization.
			switch ( $field_type ) {
				case 'number':
					$sanitized[ $field_key ] = is_numeric( $value ) ? floatval( $value ) : 0;
					break;

				case 'email':
					$sanitized[ $field_key ] = sanitize_email( $value );
					break;

				case 'url':
					$sanitized[ $field_key ] = esc_url_raw( $value );
					break;

				case 'textarea':
				case 'editor':
					$sanitized[ $field_key ] = wp_kses_post( $value );
					break;

				case 'checkbox':
				case 'toggle':
					if ( isset( $field_config['multiple'] ) && $field_config['multiple'] ) {
						$sanitized[ $field_key ] = is_array( $value ) ? array_map( 'sanitize_text_field', $value ) : array();
					} else {
						$sanitized[ $field_key ] = in_array( $value, array( 'on', 'off' ), true ) ? $value : 'off';
					}
					break;

				case 'repeater':
					$sanitized[ $field_key ] = is_array( $value ) ? array_map(
						function ( $item ) {
							return is_array( $item ) ? array_map( 'sanitize_text_field', $item ) : sanitize_text_field( $item );
						},
						$value
					) : array();
					break;

				default:
					$sanitized[ $field_key ] = sanitize_text_field( $value );
					break;
			}
		}

		return $sanitized;
	}
}
