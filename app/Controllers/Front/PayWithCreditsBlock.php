<?php

namespace WC_Affiliate\Controllers\Front;

defined( 'ABSPATH' ) || exit;

use WC_Order;

/**
 * Pay with Credits — WooCommerce Blocks Integration.
 *
 * Registers a Store API extension so the affiliate credits checkbox appears
 * in the WooCommerce Blocks checkout, matching the classic shortcode UX.
 * Classic checkout hooks in Common\Init are untouched — this is additive.
 *
 * @since   1.0.0
 * @package WC_Affiliate\Controllers\Front
 */
class PayWithCreditsBlock {

	/**
	 * Constructor — register Store API and checkout hooks.
	 */
	public function __construct() {
		if ( 'easycommerce' === wca_get_platform() ) {
			return;
		}

		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_extension' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'deduct_credits_on_order' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_block_assets' ) );
	}

	/**
	 * Register Store API update callback and cart endpoint data.
	 *
	 * - Update callback: called when JS posts to /wc/store/v1/cart/extensions.
	 * - Endpoint data: included in every cart response under extensions['wc-affiliate'].
	 */
	public function register_extension(): void {
		if ( ! function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			return;
		}

		woocommerce_store_api_register_update_callback(
			array(
				'namespace' => 'wc-affiliate',
				'callback'  => array( $this, 'update_credit_session' ),
			)
		);

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => 'wc-affiliate',
				'data_callback'   => array( $this, 'get_credit_data' ),
				'schema_callback' => array( $this, 'get_credit_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Store API update callback — syncs checkbox state to WC session.
	 *
	 * After this runs, woocommerce_cart_calculate_fees fires automatically,
	 * which triggers the existing apply_credit_discount() in Common\Init
	 * to add or remove the negative fee.
	 *
	 * @param array $data Extension data from the JS request body.
	 */
	public function update_credit_session( array $data ): void {
		$checked = ! empty( $data['wca_pay_with_credits'] );

		WC()->session->set( 'wca_pay_with_credits', $checked );

		if ( $checked ) {
			$credit_info = wca_get_eligible_credit_info( get_current_user_id(), wca_get_cart_pre_fee_total() );
			WC()->session->set( 'wca_credit_amount', $credit_info['eligible_amount'] );
		} else {
			WC()->session->set( 'wca_credit_amount', false );
		}
	}

	/**
	 * Returns credit data included in every cart endpoint response.
	 *
	 * Accessed by JS as cartData.extensions['wc-affiliate'].
	 *
	 * @return array
	 */
	public function get_credit_data(): array {
		if ( ! wca_affiliate_can_pay_with_credit() || ! WC()->cart ) {
			return array(
				'can_use'         => false,
				'total_credits'   => 0,
				'eligible_amount' => 0,
				'is_checked'      => false,
			);
		}

		$credit_info = wca_get_eligible_credit_info( get_current_user_id(), wca_get_cart_pre_fee_total() );

		return array(
			'can_use'         => $credit_info['can_use'],
			'total_credits'   => $credit_info['total_credits'],
			'eligible_amount' => $credit_info['eligible_amount'],
			'is_checked'      => (bool) WC()->session->get( 'wca_pay_with_credits' ),
		);
	}

	/**
	 * Returns Store API JSON schema for the wc-affiliate cart extension data.
	 *
	 * @return array
	 */
	public function get_credit_schema(): array {
		return array(
			'can_use'         => array(
				'description' => __( 'Whether affiliate credits can be applied to this cart.', 'wc-affiliate' ),
				'type'        => 'boolean',
				'readonly'    => true,
			),
			'total_credits'   => array(
				'description' => __( 'Total approved credit balance for the affiliate.', 'wc-affiliate' ),
				'type'        => 'number',
				'readonly'    => true,
			),
			'eligible_amount' => array(
				'description' => __( 'Credit amount applicable to the current cart total.', 'wc-affiliate' ),
				'type'        => 'number',
				'readonly'    => true,
			),
			'is_checked'      => array(
				'description' => __( 'Whether credits are currently applied in this session.', 'wc-affiliate' ),
				'type'        => 'boolean',
				'readonly'    => true,
			),
		);
	}

	/**
	 * Deduct affiliate credits after a Blocks checkout order is placed.
	 *
	 * Blocks path mirror of Common\Init::deduct_credits_on_order().
	 * Fires on woocommerce_store_api_checkout_order_processed (Blocks only).
	 * The classic woocommerce_checkout_order_created hook is distinct — no overlap.
	 *
	 * @param WC_Order $order The placed order.
	 */
	public function deduct_credits_on_order( WC_Order $order ): void {
		if ( ! WC()->session->get( 'wca_pay_with_credits' ) ) {
			return;
		}

		$user_id       = get_current_user_id();
		$credit_amount = 0.0;

		foreach ( $order->get_fees() as $fee_item ) {
			if ( __( 'Affiliate Credit Applied', 'wc-affiliate' ) === $fee_item->get_name() ) {
				$credit_amount = abs( (float) $fee_item->get_total() );
				break;
			}
		}

		if ( ! $credit_amount || ! $user_id ) {
			return;
		}

		global $wpdb;

		do_action( 'wc_affiliate_deduct_credits_before', $order );

		$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'wca_transactions',
			array(
				'affiliate'      => $user_id,
				'amount'         => -$credit_amount,
				'payment_method' => 'credit_payment',
				'txn_id'         => 'ORDER-' . $order->get_id(),
				'status'         => 'completed',
				'request_at'     => time(),
				'process_at'     => time(),
			),
			array( '%d', '%f', '%s', '%s', '%s', '%d', '%d' )
		);

		if ( false === $inserted ) {
			return;
		}

		wca_mark_credits_as_used( $user_id, $credit_amount, $order->get_id() );

		WC()->session->set( 'wca_pay_with_credits', false );
		WC()->session->set( 'wca_credit_amount', false );

		$order->add_order_note(
			sprintf(
				/* translators: %s: formatted credit amount */
				__( 'Affiliate credits applied: %s', 'wc-affiliate' ),
				wc_price( $credit_amount )
			)
		);

		do_action( 'wc_affiliate_deduct_credits_after', $order, $user_id, $credit_amount );
	}

	/**
	 * Enqueue the Blocks checkout JS on checkout pages only.
	 */
	public function enqueue_block_assets(): void {
		if ( ! is_checkout() ) {
			return;
		}

		wp_enqueue_script(
			'wca-pay-with-credits-block',
			WC_AFFILIATE_PLUGIN_URL . 'build/pay-with-credits-block.js',
			array( 'wp-element', 'wp-i18n', 'wp-plugins' ),
			WC_AFFILIATE_VERSION,
			true
		);
	}
}
