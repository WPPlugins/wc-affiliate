<?php

namespace WC_Affiliate\Services;

defined( 'ABSPATH' ) || exit;

use WC_Affiliate\Models\Visit;
use WC_Order;
use WP_Error;
use WP_User;

/**
 * Credits a single affiliate for a WooCommerce order.
 *
 * Holds the per-affiliate crediting logic shared by checkout and any
 * non-checkout caller (e.g. manual assignment). It never reads cookies or
 * sessions: everything it needs is passed in.
 *
 * @since 3.9.4
 */
class OrderCredit {

	/**
	 * Credit one affiliate for an order.
	 *
	 * @since 3.9.4
	 *
	 * @param WC_Order $order             Order to credit.
	 * @param int      $affiliate_user_id Affiliate user ID.
	 * @param array    $args              {
	 *     Optional arguments.
	 *
	 *     @type int $visit_id Visit ID to link to the referral. Default 0 (none).
	 * }
	 *
	 * @return array|WP_Error {
	 *     Array with 'referral_id' (int) and 'commission' (float) on success.
	 *     WP_Error with code 'zero_commission' when nothing is owed, or the
	 *     error returned while inserting the referral.
	 * }
	 */
	public static function credit_wc_order( WC_Order $order, int $affiliate_user_id, array $args = array() ) {
		$visit_id = (int) ( $args['visit_id'] ?? 0 );
		$order_id = $order->get_id();

		/**
		 * Action hook fired before processing WC credit for individual affiliate.
		 *
		 * @param int      $user_id  Affiliate user ID.
		 * @param int      $order_id Order ID.
		 * @param WC_Order $order    Order object.
		 * @param int      $visit_id Visit ID.
		 */
		do_action( 'wc_affiliate_add_wc_credit_per_affiliate_before', $affiliate_user_id, $order_id, $order, $visit_id );

		$commission_data = wca_wc_calculate_commissions( $order, $affiliate_user_id );

		/**
		 * Filter to modify WC commission data per affiliate.
		 *
		 * @param array    $commission_data Commission data array.
		 * @param int      $user_id         Affiliate user ID.
		 * @param int      $order_id        Order ID.
		 * @param WC_Order $order           Order object.
		 */
		$commission_data = apply_filters( 'wc_affiliate_wc_commission_data_per_affiliate', $commission_data, $affiliate_user_id, $order_id, $order );

		$commission = $commission_data['total_commission'] ?? 0;
		$products   = $commission_data['products'] ?? array();

		/**
		 * Filter to modify WC commission amount per affiliate.
		 *
		 * @param float    $commission Commission amount.
		 * @param int      $user_id    Affiliate user ID.
		 * @param int      $order_id   Order ID.
		 * @param WC_Order $order      Order object.
		 * @param array    $products   Order products.
		 */
		$commission = apply_filters( 'wc_affiliate_wc_commission_amount_per_affiliate', $commission, $affiliate_user_id, $order_id, $order, $products );

		if ( $commission <= 0 ) {
			/**
			 * Action hook fired when WC commission is zero or negative for affiliate.
			 *
			 * @param int      $user_id         Affiliate user ID.
			 * @param int      $order_id        Order ID.
			 * @param WC_Order $order           Order object.
			 * @param float    $commission      Commission amount.
			 * @param array    $commission_data Commission data.
			 */
			do_action( 'wc_affiliate_add_wc_credit_per_affiliate_zero_commission', $affiliate_user_id, $order_id, $order, $commission, $commission_data );

			return new WP_Error( 'zero_commission', __( 'Commission is 0 for this affiliate and order.', 'wc-affiliate' ) );
		}

		// Referral status follows the order status.
		$payment_status = wca_get_option( 'basic', "referral_status.{$order->get_status()}", 'pending' );

		/**
		 * Filter to modify WC payment status per affiliate.
		 *
		 * @param string   $payment_status Payment status.
		 * @param int      $user_id        Affiliate user ID.
		 * @param int      $order_id       Order ID.
		 * @param WC_Order $order          Order object.
		 */
		$payment_status = apply_filters( 'wc_affiliate_wc_payment_status_per_affiliate', $payment_status, $affiliate_user_id, $order_id, $order );

		$payment_status = wca_normalize_referral_status( (string) $payment_status );

		$referral_id = wca_insert_credit( $affiliate_user_id, $commission, 'sale', $visit_id, $order_id, $products, $order->get_total(), $payment_status );
		if ( is_wp_error( $referral_id ) ) {
			return $referral_id;
		}

		if ( $visit_id > 0 ) {
			( new Visit( $visit_id ) )->update( array( 'referral' => $referral_id ) );
		}

		$order->update_meta_data( '_wc_affiliate_credited', $commission );
		$order->save();

		$referral_url = add_query_arg( 'referral', $referral_id, admin_url( 'admin.php?page=wc-affiliate#/referrals' ) );
		$affiliate    = get_user_by( wca_get_token_type(), $affiliate_user_id );
		if ( ! $affiliate instanceof WP_User ) {
			$affiliate = get_userdata( $affiliate_user_id );
		}

		/**
		 * Filter to modify WC order note per affiliate.
		 *
		 * @param string  $order_note   Order note text.
		 * @param int     $user_id      Affiliate user ID.
		 * @param int     $referral_id  Referral ID.
		 * @param float   $commission   Commission amount.
		 * @param string  $referral_url Referral admin URL.
		 * @param WP_User $affiliate    Affiliate user object.
		 */
		$order_note = apply_filters(
			'wc_affiliate_wc_order_note_per_affiliate',
			sprintf( '%s affiliate commission assigned to <a href="%s">%s</a>!', wc_price( $commission, array( 'decimals' => 2 ) ), $referral_url, $affiliate->display_name ),
			$affiliate_user_id,
			$referral_id,
			$commission,
			$referral_url,
			$affiliate
		);

		$order->add_order_note( $order_note );

		/**
		 * Action hook fired after processing WC credit for individual affiliate.
		 *
		 * @param int      $user_id     Affiliate user ID.
		 * @param int      $order_id    Order ID.
		 * @param int      $referral_id Referral ID.
		 * @param float    $commission  Commission amount.
		 * @param WC_Order $order       Order object.
		 */
		do_action( 'wc_affiliate_add_wc_credit_per_affiliate_after', $affiliate_user_id, $order_id, $referral_id, $commission, $order );

		return array(
			'referral_id' => (int) $referral_id,
			'commission'  => (float) $commission,
		);
	}
}
