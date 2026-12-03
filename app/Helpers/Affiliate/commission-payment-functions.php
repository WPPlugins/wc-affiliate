<?php
/**
 * Commission & Payment Functions
 *
 * Functions for commission calculation, referral management, payment processing,
 * and credit system operations. This includes calculating commissions for orders,
 * managing referral records, handling payments, and credit-based transactions.
 *
 * @since   3.0.0
 * @package WC_Affiliate
 */

use EasyCommerce\Models\Order;
use WC_Affiliate\Models\Affiliate;
use WC_Affiliate\Models\Commission;
use WC_Affiliate\Models\Referral;
use WC_Affiliate\Models\Transaction;

/**
 * Insert credit/referral record
 *
 * @since 2.0.0
 *
 * @param int    $affiliate_id   Affiliate ID.
 * @param float  $commission     Commission amount.
 * @param string $type           Referral type (default: 'sale').
 * @param int    $visit          Visit ID (default: 0).
 * @param int    $order_id       Order ID (default: 0).
 * @param array  $products       Products data (default: '').
 * @param float  $order_total    Order total (default: 0).
 * @param string $payment_status Payment status (default: 'pending').
 *
 * @return int|WP_Error Insert ID on success, false on failure
 */
function wca_insert_credit( int $affiliate_id, float $commission, string $type = 'sale', int $visit = 0, int $order_id = 0, array $products = array(), $order_total = 0, string $payment_status = 'pending' ) {
	global $wpdb;

	// An order credits each affiliate once. Order-less referrals (order_id 0,
	// e.g. bonuses) may repeat. Callers crediting orders hold
	// wca_lock_order_credit(), so parallel requests can't both pass this check.
	if ( $order_id > 0 ) {
		$existing_id = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}wca_referrals WHERE order_id = %d AND affiliate = %d LIMIT 1",
				$order_id,
				$affiliate_id
			)
		);

		if ( $existing_id ) {
			return new WP_Error( 'duplicate_payment', __( 'Payment already processed for this order and affiliate.', 'wc-affiliate' ) );
		}
	}

	$referral_model = new Referral();

	$referral_data = array(
		'affiliate'      => $affiliate_id,
		'type'           => $type,
		'visit'          => $visit,
		'order_id'       => $order_id,
		'products'       => $products,
		'order_total'    => $order_total,
		'commission'     => $commission,
		'payment_status' => $payment_status,
		'transaction_id' => 0,
		'time'           => time(),
	);

	$referral = $referral_model->create( $referral_data );
	if ( is_wp_error( $referral ) ) {
		return $referral;
	}

	// Trigger email action.
	do_action( 'wc_affiliate_add_credit', $affiliate_id, $order_id, $referral_data );

	return $referral->get_id();
}

/**
 * Get user credits (approved unpaid referral records)
 *
 * @since 2.16.0
 *
 * @param int $user_id User ID. Defaults to current user if not provided.
 *
 * @return array Array of approved referral records for the user.
 */
function wca_get_user_credits( int $user_id = 0 ): array {
	if ( ! $user_id ) {
		$user_id = get_current_user_id();
	}

	if ( ! $user_id ) {
		return array();
	}

	$referral_model = new Referral();

	return $referral_model->get_approved_referrals_for_affiliate( $user_id );
}

/**
 * Get referrals for current user
 *
 * @since 2.16.0
 *
 * @param int $from_timestamp Optional start timestamp.
 * @param int $to_timestamp   Optional end timestamp.
 *
 * @return array Array of referral data
 */
function wca_get_referrals( int $from_timestamp = 0, int $to_timestamp = 0 ): array {
	$referral_model = new Referral();

	$args = array(
		'affiliate_id' => get_current_user_id(),
		'limit'        => -1,
	);

	if ( $from_timestamp > 0 && $to_timestamp > 0 ) {
		$args['start_date'] = wp_date( 'Y-m-d', $from_timestamp );
		$args['end_date']   = wp_date( 'Y-m-d', $to_timestamp );
	}

	return $referral_model->get_referrals( $args );
}

/**
 * Get referral statuses
 *
 * @since 2.16.0
 *
 * @return array Array of referral status options
 */
function wca_get_referral_statuses(): array {
	$referral_model = new Referral();

	return $referral_model->get_available_statuses();
}

/**
 * Map a configured referral status to one the Referral model accepts.
 *
 * The default mapping for completed orders is the legacy 'unpaid', which the model rejects and
 * which balances ignore. 'approved' is its canonical equivalent: commission owed, awaiting payout.
 *
 * @since 3.9.4
 *
 * @param string $status Referral status from the settings.
 *
 * @return string
 */
function wca_normalize_referral_status( string $status ): string {
	return 'unpaid' === $status ? Referral::STATUS_APPROVED : $status;
}

/**
 * Get transaction statuses
 *
 * @since 2.16.0
 *
 * @return array Array of transaction status options
 */
function wca_get_transactions_statuses(): array {
	$transaction_model = new Transaction();

	return $transaction_model->get_available_statuses();
}

/**
 * Calculate commission for WooCommerce order
 *
 * @since 2.16.0
 *
 * @param WC_Order $order        WooCommerce order object.
 * @param int      $affiliate_id Affiliate ID.
 *
 * @return array Commission calculation results.
 */
function wca_wc_calculate_commissions( WC_Order $order, int $affiliate_id ): array {
	$commission_model = new Commission();

	return $commission_model->calculate_for_wc_order( $order, $affiliate_id );
}

/**
 * Calculate commission for EasyCommerce order
 *
 * @since 2.16.0
 *
 * @param Order $order        EasyCommerce order object.
 * @param int   $affiliate_id Affiliate ID.
 *
 * @return array Commission calculation results.
 */
function wca_ec_calculate_commissions( Order $order, int $affiliate_id ): array {
	$commission_model = new Commission();

	return $commission_model->calculate_for_ec_order( $order, $affiliate_id );
}

/**
 * Get affiliate balance
 *
 * @since 2.16.0
 *
 * @param int $affiliate_id Affiliate ID.
 *
 * @return float Affiliate balance.
 */
function wca_get_affiliate_balance( int $affiliate_id ): float {
	$affiliate = new Affiliate( $affiliate_id );

	return $affiliate->get_balance();
}

/**
 * @param int $affiliate_id
 *
 * @return float
 */
function wca_get_affiliate_earnings( int $affiliate_id ): float {
	$affiliate = new Affiliate( $affiliate_id );

	return $affiliate->get_total_earnings();
}

/**
 * Get available payment methods options for affiliate payouts.
 *
 * @since 2.16.0
 *
 * @return array An array of payment methods with their identifiers as keys and their descriptions as values.
 */
function wca_get_payment_methods_options(): array {
	$defaults = array(
		'manual' => __( 'Manual', 'wc-affiliate' ),
	);

	return apply_filters( 'wc_affiliate_payout_methods', $defaults );
}

/**
 * Get active payment methods options for affiliate payouts.
 *
 * Returns only the payment methods that are enabled in the settings.
 *
 * @since 2.16.0
 *
 * @return array Array of active payment methods with identifiers as keys and descriptions as values.
 */
function wca_get_active_payment_methods_options(): array {
	$all_payment_methods    = wca_get_payment_methods_options();
	$active_payment_methods = wca_get_option( 'payout', 'general.payout_methods', array() );

	$payment_methods = array_filter(
		$all_payment_methods,
		function ( $label, $method ) use ( $active_payment_methods ) {
			return ! empty( $label ) && in_array( $method, $active_payment_methods, true );
		},
		ARRAY_FILTER_USE_BOTH
	);

	return apply_filters( 'wc_affiliate_active_payment_methods', $payment_methods );
}

/**
 * Get unpaid amount for a user
 *
 * @since 2.15.0
 *
 * @param int $user_id User ID.
 *
 * @return float Total unpaid amount.
 */
function wca_get_user_unpaid_amount( int $user_id ): float {
	$transaction_model = new Transaction();

	return $transaction_model->get_unpaid_amount( $user_id );
}

/**
 * Get payable affiliates
 *
 * @since 2.16.0
 *
 * @param string $affiliate Optional affiliate identifier filter.
 * @param string $from      Optional start date filter (YYYY-MM-DD format).
 * @param string $to        Optional end date filter (YYYY-MM-DD format).
 *
 * @return array Array of payable affiliates with their commission data.
 */
function wca_get_payable_affiliates( string $affiliate = '', string $from = '', string $to = '' ): array {
	$payout_amount = 0; // wc_affiliate_get_option( 'wc_affiliate_basic', 'payout_amount' );

	$referral_model = new Referral();

	return $referral_model->get_payable_affiliates_grouped( $affiliate, $from, $to, $payout_amount );
}

/**
 * Check if user can pay with credits
 *
 * @since 2.16.0
 *
 * @param int|string $user_id User ID or empty for current user.
 *
 * @return bool True if user is an active affiliate and can pay with credits.
 */
function wca_affiliate_can_pay_with_credit( $user_id = '' ): bool {
	return 'active' === wca_get_affiliate_status( $user_id );
}

/**
 * Get affiliate from WooCommerce order for credit
 *
 * @since 2.0.2
 *
 * @param WC_Order $order object.
 *
 * @return WP_User[]
 */
function wca_get_affiliate_for_credit_from_wc_order( WC_Order $order ): array {
	$users = apply_filters( 'wc_affiliates_wc_coupon_affiliates', array(), $order );
	if ( count( $users ) > 0 ) {
		return $users;
	}

	// Without a cookie the filter still runs, so Pro can credit the customer's saved referrer.
	$user = wca_get_user_by_referral_token();
	if ( $user instanceof WP_User && $user->exists() ) {
		$users[] = $user;
	}

	return apply_filters( 'wc_affiliates_user_affiliates_from_wc_order', $users, $order );
}

/**
 * Check whether an affiliate may be credited for an order.
 *
 * Blocks self-referral (the order's customer is the affiliate) unless the
 * self-referral setting is on.
 *
 * @since 3.9.4
 *
 * @param object $order   Order object exposing get_customer_id().
 * @param int    $user_id Affiliate user ID.
 *
 * @return bool
 */
function wca_is_affiliate_allowed_for_order( object $order, int $user_id ): bool {
	if ( wca_allow_self_referral() ) {
		return true;
	}

	$customer_id = (int) $order->get_customer_id();
	if ( $customer_id === $user_id ) {
		return false;
	}

	// A guest order (customer ID 0) placed by the affiliate is still a self-referral.
	if ( 0 === $customer_id && method_exists( $order, 'get_billing_email' ) ) {
		$billing_email = (string) $order->get_billing_email();
		$affiliate     = get_userdata( $user_id );

		if ( '' !== $billing_email && $affiliate instanceof WP_User && 0 === strcasecmp( trim( $billing_email ), (string) $affiliate->user_email ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Take the per-order credit lock.
 *
 * Parallel loads of the order-received page each run the credit handler. The
 * lock makes them run one after another, so the second sees the referral the
 * first inserted. MySQL releases it when the connection closes.
 *
 * @since 3.9.8
 *
 * @param int $order_id Order ID.
 *
 * @return bool True when the lock was taken.
 */
function wca_lock_order_credit( int $order_id ): bool {
	global $wpdb;

	$locked = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', wca_get_order_credit_lock_name( $order_id ), 10 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	return '1' === (string) $locked;
}

/**
 * Release the per-order credit lock.
 *
 * @since 3.9.8
 *
 * @param int $order_id Order ID.
 *
 * @return void
 */
function wca_unlock_order_credit( int $order_id ): void {
	global $wpdb;

	$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', wca_get_order_credit_lock_name( $order_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Take the per-affiliate payout lock (MySQL GET_LOCK, released with the connection).
 *
 * Shared with WC Affiliate Pro's auto-payout (same lock name), so admin payouts and
 * affiliate payout requests for one affiliate never run at the same time.
 *
 * @since 3.9.8
 *
 * @param int $affiliate_id Affiliate ID.
 *
 * @return bool True when the lock was taken.
 */
function wca_lock_affiliate_payout( int $affiliate_id ): bool {
	global $wpdb;

	return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 0 )', wca_get_affiliate_payout_lock_name( $affiliate_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Release the per-affiliate payout lock.
 *
 * @since 3.9.8
 *
 * @param int $affiliate_id Affiliate ID.
 *
 * @return void
 */
function wca_unlock_affiliate_payout( int $affiliate_id ): void {
	global $wpdb;

	$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', wca_get_affiliate_payout_lock_name( $affiliate_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Name of the per-affiliate payout lock (unique per site, under MySQL's 64-character limit).
 *
 * @since 3.9.8
 *
 * @param int $affiliate_id Affiliate ID.
 *
 * @return string
 */
function wca_get_affiliate_payout_lock_name( int $affiliate_id ): string {
	global $wpdb;

	return 'wca_payout_' . md5( $wpdb->dbname . '|' . $wpdb->prefix ) . '_' . $affiliate_id;
}

/**
 * Name of the per-order credit lock (unique per site, under MySQL's 64-character limit).
 *
 * @since 3.9.8
 *
 * @param int $order_id Order ID.
 *
 * @return string
 */
function wca_get_order_credit_lock_name( int $order_id ): string {
	global $wpdb;

	return 'wca_credit_' . md5( $wpdb->dbname . '|' . $wpdb->prefix ) . '_' . $order_id;
}

/**
 * Check whether an order already has a sale referral.
 *
 * @since 3.9.4
 *
 * @param int $order_id Order ID.
 *
 * @return bool
 */
function wca_order_has_referral( int $order_id ): bool {
	return ( new Referral() )->order_has_referral( $order_id );
}

/**
 * Get affiliate from EasyCommerce order for credit
 *
 * @since 2.0.2
 *
 * @param Order $order object.
 *
 * @return WP_User[]
 */
function wca_get_affiliate_for_credit_from_ec_order( Order $order ): array {
	$users = apply_filters( 'wc_affiliates_ec_coupon_affiliates', array(), $order );
	if ( count( $users ) > 0 ) {
		return $users;
	}

	$user = wca_get_user_by_referral_token();
	if ( $user instanceof WP_User && $user->exists() ) {
		$users[] = $user;
	}

	return apply_filters( 'wc_affiliate_user_affiliates_from_ec_order', $users, $order );
}

/**
 * Get the pre-fee cart total for credit eligibility calculation.
 *
 * WC()->cart->get_total( 'edit' ) returns 0 inside woocommerce_cart_calculate_fees
 * because the grand total resets at the start of calculate_totals(). Sum stable
 * pre-fee components directly.
 *
 * @since 1.0.0
 * @return float
 */
function wca_get_cart_pre_fee_total(): float {
	if ( ! WC()->cart ) {
		return 0.0;
	}

	return max(
		0.0,
		WC()->cart->get_subtotal()
			+ WC()->cart->get_shipping_total()
			+ WC()->cart->get_taxes_total()
			- WC()->cart->get_discount_total()
	);
}

/**
 * Get the affiliate's eligible credit amount for the given cart total.
 *
 * Only approved referral commissions count. Eligible amount cannot exceed
 * the cart total or the approved balance.
 *
 * @since 1.0.0
 *
 * @param int   $user_id    Affiliate user ID.
 * @param float $cart_total Pre-fee cart total.
 * @return array{total_credits: float, eligible_amount: float, can_use: bool}
 */
function wca_get_eligible_credit_info( int $user_id, float $cart_total ): array {
	global $wpdb;

	// Only approved referrals not yet tied to a payout transaction are spendable.
	// This mirrors Affiliate::get_balance() (transaction_id = 0) so eligibility can
	// never exceed the affiliate's real available balance (issue #491).
	$approved_amount = (float) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT SUM(commission) FROM {$wpdb->prefix}wca_referrals WHERE affiliate = %d AND payment_status = 'approved' AND transaction_id = 0", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$user_id
		)
	);

	$eligible_amount = min( $cart_total, $approved_amount );

	return array(
		'total_credits'   => $approved_amount,
		'eligible_amount' => $eligible_amount,
		'can_use'         => $eligible_amount > 0,
	);
}

/**
 * Mark approved referrals as paid, consuming the given amount oldest-first.
 *
 * Referrals consumed in full get payment_status = 'paid'. Partially consumed
 * referrals have their commission reduced by the amount used.
 *
 * @since 1.0.0
 *
 * @param int   $user_id  Affiliate user ID.
 * @param float $amount   Credit amount consumed.
 * @param int   $order_id Order ID used as transaction_id reference.
 * @return array[] What was consumed, as a list of referral id, amount and full flag.
 */
function wca_mark_credits_as_used( int $user_id, float $amount, int $order_id ): array {
	global $wpdb;

	$referrals = $wpdb->get_results(
		$wpdb->prepare(
			// Consume only available approved referrals (transaction_id = 0); referrals
			// already tied to a payout must not be reduced, or the credit spend would be
			// invisible to Affiliate::get_balance() (issue #491).
			"SELECT id, commission FROM {$wpdb->prefix}wca_referrals WHERE affiliate = %d AND payment_status = 'approved' AND transaction_id = 0 ORDER BY time", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$user_id
		)
	);

	$remaining = $amount;
	$usage     = array();

	foreach ( $referrals as $referral ) {
		if ( $remaining <= 0 ) {
			break;
		}

		$commission = (float) $referral->commission;
		$usage[]    = array(
			'id'     => (int) $referral->id,
			'amount' => round( min( $commission, $remaining ), 2 ),
			'full'   => $commission <= $remaining,
		);

		if ( $commission <= $remaining ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prefix . 'wca_referrals',
				array(
					'payment_status' => 'paid',
					'transaction_id' => $order_id,
				),
				array( 'id' => $referral->id ),
				array( '%s', '%d' ),
				array( '%d' )
			);
			$remaining -= $commission;
		} else {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prefix . 'wca_referrals',
				array( 'commission' => $commission - $remaining ),
				array( 'id' => $referral->id ),
				array( '%f' ),
				array( '%d' )
			);
			$remaining = 0;
		}
	}

	return $usage;
}

/**
 * Give an affiliate back the credits spent on an EasyCommerce order.
 *
 * The record of what was spent lives on the credit transaction, so it survives the
 * order being deleted. Marking that transaction cancelled means credits return only once.
 *
 * @param int $order_id EasyCommerce order ID.
 * @return float Amount returned.
 */
function wca_return_order_credits( int $order_id ): float {
	global $wpdb;

	$transactions = $wpdb->prefix . 'wca_transactions';
	$referrals    = $wpdb->prefix . 'wca_referrals';
	$transaction  = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT id, affiliate, payment_details FROM {$transactions} WHERE txn_id = %s AND payment_method = 'credit_payment' AND status = 'completed'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'ORDER-' . $order_id
		)
	);
	$usage        = $transaction ? json_decode( (string) $transaction->payment_details, true ) : array();

	if ( empty( $usage ) ) {
		return 0.0;
	}

	$returned = 0.0;

	foreach ( $usage as $used ) {
		if ( ! empty( $used['full'] ) ) {
			$updated = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$referrals,
				array(
					'payment_status' => 'approved',
					'transaction_id' => 0,
				),
				array(
					'id'             => $used['id'],
					'transaction_id' => $order_id,
				),
				array( '%s', '%d' ),
				array( '%d', '%d' )
			);
		} else {
			$updated = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"UPDATE {$referrals} SET commission = commission + %f WHERE id = %d AND payment_status = 'approved' AND transaction_id = 0", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$used['amount'],
					$used['id']
				)
			);

			// The rest of that referral may have been spent or paid out since, so the
			// amount goes to another available referral, or a new one if there is none.
			if ( ! $updated ) {
				$updated = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->prepare(
						"UPDATE {$referrals} SET commission = commission + %f WHERE affiliate = %d AND payment_status = 'approved' AND transaction_id = 0 ORDER BY time LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$used['amount'],
						$transaction->affiliate
					)
				);
			}

			if ( ! $updated ) {
				$updated = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$referrals,
					array(
						'affiliate'      => (int) $transaction->affiliate,
						'visit'          => 0,
						'order_id'       => 0,
						'products'       => '',
						'order_total'    => 0,
						'commission'     => $used['amount'],
						'type'           => 'sale',
						'payment_status' => 'approved',
						'transaction_id' => 0,
						'time'           => time(),
					),
					array( '%d', '%d', '%d', '%s', '%f', '%f', '%s', '%s', '%d', '%d' )
				);
			}
		}

		if ( $updated ) {
			$returned += (float) $used['amount'];
		}
	}

	$wpdb->update( $transactions, array( 'status' => 'cancelled' ), array( 'id' => $transaction->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	return $returned;
}
