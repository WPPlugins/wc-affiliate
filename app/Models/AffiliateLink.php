<?php

namespace WC_Affiliate\Models;

defined( 'ABSPATH' ) || exit;

use WC_Affiliate\Abstracts\Model;

/**
 * AffiliateLink Model Class
 *
 * Stores affiliate-generated links persistently.
 *
 * @since   1.0.0
 * @package WC_Affiliate\Models
 */
class AffiliateLink extends Model {

	protected static ?string $table_name = 'wca_affiliate_links';

	public function exists(): bool {
		return ! empty( $this->data );
	}

	/**
	 * Get all links for a specific affiliate, newest first.
	 *
	 * @param int $affiliate_id Affiliate user ID.
	 * @return array
	 */
	public function get_links_for_affiliate( int $affiliate_id ): array {
		global $wpdb;
		$table = $wpdb->prefix . self::$table_name;

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE affiliate = %d ORDER BY created_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$affiliate_id
			),
			ARRAY_A
		);

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Delete a link by ID, scoped to an affiliate for ownership check.
	 *
	 * @param int $link_id      Link primary key.
	 * @param int $affiliate_id Affiliate user ID.
	 * @return bool
	 */
	public function delete_link( int $link_id, int $affiliate_id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . self::$table_name;

		$result = $wpdb->delete(
			$table,
			array(
				'id'        => $link_id,
				'affiliate' => $affiliate_id,
			),
			array( '%d', '%d' )
		);

		return is_int( $result ) && $result > 0;
	}

	/**
	 * Save a new generated link.
	 *
	 * @param int    $affiliate_id Affiliate user ID.
	 * @param string $url          Generated affiliate URL.
	 * @param string $page_url     Original page URL.
	 * @param string $campaign     Campaign name (optional).
	 * @return int|false Inserted row ID or false on failure.
	 */
	public function save_link( int $affiliate_id, string $url, string $page_url, string $campaign = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . self::$table_name;

		$result = $wpdb->insert(
			$table,
			array(
				'affiliate'  => $affiliate_id,
				'url'        => $url,
				'page_url'   => $page_url,
				'campaign'   => $campaign,
				'created_at' => time(),
			),
			array( '%d', '%s', '%s', '%s', '%d' )
		);

		return false !== $result ? $wpdb->insert_id : false;
	}
}
