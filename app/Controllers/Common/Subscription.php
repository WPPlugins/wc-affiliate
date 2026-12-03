<?php

namespace WC_Affiliate\Controllers\Common;

use WC_Affiliate\Models\Commission;
use WC_Order;
use WC_Order_Item_Product;
use WC_Subscription;

defined( 'ABSPATH' ) || exit;

/**
 * Subscription Controller for WC Affiliate Plugin.
 *
 * Handles WooCommerce Subscriptions recurring commissions. Loaded as a common
 * controller (both admin and front) because renewal payments are processed in
 * front-end, cron (Action Scheduler) and gateway webhook contexts where
 * is_admin() is false.
 *
 * @since 3.8.0
 */
class Subscription {

	/**
	 * Controller constructor.
	 *
	 * Registers the subscription-related hooks.
	 */
	public function __construct() {
		$this->register_hooks();
	}

	/**
	 * Register hooks for the subscription controller.
	 *
	 * @return void
	 */
	protected function register_hooks(): void {
		if ( 'easycommerce' === wca_get_platform() ) {
			return;
		}

		add_action( 'woocommerce_subscription_renewal_payment_complete', array( $this, 'handle_subscription_renewal' ), 10, 2 );
	}

	/**
	 * Handle WooCommerce Subscriptions renewal payments.
	 *
	 * Processes recurring commissions for subscription renewals.
	 *
	 * @param WC_Subscription $subscription Subscription object.
	 * @param WC_Order        $last_order   Last renewal order.
	 *
	 * @return void
	 */
	public function handle_subscription_renewal( WC_Subscription $subscription, WC_Order $last_order ) {
		// Check if recurring commissions are enabled.
		if ( ! wca_is_recurring_order_enabled() ) {
			return;
		}

		global $wpdb;

		$order_id = $last_order->get_id();
		$order    = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// Idempotency guard: a renewal payment can fire this hook more than once
		// (gateway retries, manual + automatic paths). Credit each renewal order once.
		if ( ! empty( $order->get_meta( '_wc_affiliate_recurring_credited' ) ) ) {
			return;
		}

		// Edge case: Skip commission for failed renewal payments.
		if ( 'failed' === $order->get_status() ) {
			return;
		}

		// Edge case: Check subscription status - only process active subscriptions.
		if ( 'active' !== $subscription->get_status() ) {
			return;
		}

		$payment_status   = 'pending';
		$order_total      = $last_order->get_total();
		$items            = $order->get_items();
		$total_commission = 0;

		// Look up the affiliate from the original (parent) order referral.
		// WCS passes the subscription object directly, so get_parent_id() gives
		// us the original order without an extra DB round-trip.
		$parent_order_id = $subscription->get_parent_id();
		$affiliate_id    = 0;

		if ( $parent_order_id ) {
			$referral_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}wca_referrals WHERE order_id = %d LIMIT 1",
					$parent_order_id
				)
			);

			if ( ! empty( $referral_rows ) ) {
				$affiliate_id = $referral_rows[0]->affiliate;
			}
		}

		if ( ! $affiliate_id ) {
			return; // No affiliate found for this subscription.
		}

		// Collect products from order.
		$products = array();
		foreach ( $items as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$products[ $item->get_product_id() ] = $item->get_name();
		}

		// Edge case: Use affiliate-specific recurring commission calculation.
		$commission_model = new Commission();
		$total_commission = $commission_model->calculate_recurring_commission( $order, $affiliate_id );

		// Edge case: Skip commission for zero-amount renewals (free trials, etc.).
		if ( $total_commission <= 0 ) {
			return;
		}

		// Insert recurring commission.
		wca_insert_credit(
			$affiliate_id,
			$total_commission,
			'recurring',
			0,
			$order_id,
			$products,
			$order_total,
			$payment_status
		);

		// Mark this renewal order as credited so re-fired hooks do not double-count.
		$order->update_meta_data( '_wc_affiliate_recurring_credited', 1 );
		$order->save();

		/**
		 * Fires after a subscription renewal commission is credited to the direct affiliate.
		 *
		 * Runs once per renewal order (behind the idempotency guard above), which lets
		 * extensions price further payouts against the renewal without double-counting —
		 * notably the Pro multi-level commission, which scales the upline off the direct
		 * affiliate's recurring commission.
		 *
		 * @since 3.9.2
		 *
		 * @param int   $order_id         Renewal order ID.
		 * @param int   $affiliate_id     Direct affiliate credited for this renewal.
		 * @param float $total_commission Direct affiliate's recurring commission — the base upline levels scale from.
		 */
		do_action( 'wc_affiliate_recurring_credited', $order_id, (int) $affiliate_id, (float) $total_commission );
	}
}
