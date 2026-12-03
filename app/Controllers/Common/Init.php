<?php

namespace WC_Affiliate\Controllers\Common;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Common Init Controller for WC Affiliate Plugin.
 *
 * Handles common initialization tasks including email verification
 * and modal display functionality for both admin and frontend.
 *
 * @since 1.0.0
 */
class Init {

	/**
	 * Post meta keys of the per-product commission settings.
	 */
	private const PRODUCT_COMMISSION_FIELDS = array( 'affiliate_commission', 'commission_type', 'commission_amount' );

	/**
	 * Controller constructor
	 *
	 * Initializes the common controller and registers necessary hooks
	 */
	public function __construct() {
		$this->register_hooks();
	}

	/**
	 * Register hooks for common controller
	 *
	 * Registers all necessary hooks for setup wizard and pay-with-credits functionality
	 *
	 * @return void
	 */
	protected function register_hooks(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'track_settings_reloaded' ) );
		add_action( 'init', array( $this, 'hide_admin_bar_for_affiliates' ) );
		add_action( 'after_setup_theme', array( $this, 'hide_admin_bar_for_affiliates' ) );
		add_action( 'admin_init', array( $this, 'restrict_admin_access_by_affiliates' ) );

		add_filter( 'wc_affiliate_legacy_option_value', array( $this, 'modify_legacy_option_value' ), 10, 2 );
		add_filter( 'wc_affiliate_setup_wizard_updated_values', array( $this, 'setup_wizard_updated_values' ), 10, 4 );
		add_action( 'wc_affiliate_complete_wizard', array( $this, 'complete_wizard' ) );

		// Pay with credits functionality.
		if ( wca_can_pay_with_credit() ) {
			if ( 'easycommerce' === wca_get_platform() ) {
				add_action( 'easycommerce-before_cart_payment_methods', array( $this, 'ec_pay_with_credits_field' ) );
				add_filter( 'easycommerce_cart_amounts', array( $this, 'ec_apply_credit_discount' ), 10, 2 );
				add_action( 'easycommerce/views/templates/checkout/summary/totals', array( $this, 'ec_credit_summary_row' ) );
				add_action( 'easycommerce_after_order', array( $this, 'ec_deduct_credits_on_order' ), 10, 3 );
			} else {
				add_action( 'woocommerce_review_order_before_payment', array( $this, 'pay_with_credits_field' ) );
				add_filter( 'woocommerce_update_order_review_fragments', array( $this, 'pay_with_credits_fragment' ) );
				add_action( 'woocommerce_cart_calculate_fees', array( $this, 'apply_credit_discount' ) );
				add_action( 'woocommerce_checkout_update_order_review', array( $this, 'update_credit_session_from_review' ) );
				add_action( 'woocommerce_checkout_process', array( $this, 'process_credit_payment' ) );
				add_action( 'woocommerce_checkout_order_created', array( $this, 'deduct_credits_on_order' ) );
			}
		}

		add_action( 'wc_affiliate_payout_paid', array( $this, 'update_payout_data' ), 10, 2 );
		add_action( 'wc_affiliate_notice_dismissed', array( $this, 'save_notice_dismissed_data' ) );

		// Order status sync. Registered here (always loaded) rather than in the
		// admin-only controller, because order status changes are processed in
		// front-end, cron (Action Scheduler) and gateway webhook contexts where
		// is_admin() is false. Subscription renewals live in Common\Subscription.
		if ( 'easycommerce' === wca_get_platform() ) {
			// Payments, partial refunds and the AI agent change EasyCommerce orders through
			// Order::set_status(). The admin screens and the full-refund route use other hooks.
			add_action( 'easycommerce-set_order_status', array( $this, 'ec_order_status_set' ), 10, 2 );
			add_action( 'easycommerce_order_status_updated', array( $this, 'ec_order_status_updated' ), 10, 2 );
			add_action( 'easycommerce_after_refund_order', array( $this, 'ec_order_refunded' ) );
			add_action( 'easycommerce_after_delete_order', array( $this, 'ec_order_deleted' ) );
			add_action( 'easycommerce_after_bulk_delete_order', array( $this, 'ec_orders_deleted' ) );

			// Per-product commission fields in the EasyCommerce editor.
			add_filter( 'easycommerce_get_product_data', array( $this, 'ec_add_product_commission_fields' ), 10, 2 );
			add_action( 'easycommerce_after_create_product', array( $this, 'ec_save_product_commission_fields' ), 10, 2 );
			add_action( 'easycommerce_after_update_product', array( $this, 'ec_save_product_commission_fields' ), 10, 2 );
		} else {
			add_action( 'woocommerce_order_status_changed', array( $this, 'update_referral_status' ), 10, 4 );
		}
	}

	/**
	 * Load the plugin's translations.
	 *
	 * Registered from this always-loaded common controller on `init` so the
	 * textdomain is available on the front-end, in emails and in cron/webhook
	 * contexts — not just wp-admin. The previous loader lived in the admin-only
	 * Admin\Init controller on `admin_init`, so plugin-bundled catalogs never
	 * loaded for affiliate dashboards or emails. See issue #513.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'wc-affiliate',
			false,
			dirname( plugin_basename( WC_AFFILIATE_FILE ) ) . '/languages'
		);
	}

	public function track_settings_reloaded(): void {
		$is_wizard_completed = get_option( 'wc_affiliate_wizard_completed', false );
		$dashboard_page_id   = wca_get_dashboard_page_id();

		if ( (bool) $is_wizard_completed && 0 === $dashboard_page_id ) {
			add_option( 'wc_affiliate_settings_page_reloaded', true, '', false );
		} else {
			delete_option( 'wc_affiliate_settings_page_reloaded' );
		}
	}

	/**
	 * Modify legacy option values for backward compatibility.
	 *
	 * Transforms outdated option values to their current equivalents. Currently handles
	 * the conversion of 'payable_amount' to 'order_total' for the commission_base setting.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed  $value      The option value to be modified.
	 * @param string $legacy_key The legacy option key being checked.
	 *
	 * @return mixed The modified option value, or original value if no modification is needed.
	 */
	public function modify_legacy_option_value( $value, string $legacy_key ) {
		if ( 'commission_base' === $legacy_key && 'payable_amount' === $value ) {
			$value = 'order_total';
		}

		return $value;
	}

	/**
	 * Restrict admin access for affiliate users based on settings.
	 */
	public function restrict_admin_access_by_affiliates() {
		/**
		 * Action hook fired before admin access restriction check.
		 */
		do_action( 'wc_affiliate_restrict_admin_access_before' );

		if ( wca_should_restrict_admin_access() && is_admin() && ! wp_doing_ajax() && wca_is_affiliate() ) {
			$dashboard_url = wca_get_dashboard();

			// No Dashboard page configured: don't redirect. An empty target would
			// validate to wp-admin and loop the affiliate between wp-admin and the
			// redirect. Leaving them in place is safer than a redirect loop.
			if ( empty( $dashboard_url ) ) {
				return;
			}

			/**
			 * Action hook fired before admin access redirect.
			 */
			do_action( 'wc_affiliate_admin_access_redirect_before' );

			wp_safe_redirect( $dashboard_url );
			exit;
		}

		/**
		 * Action hook fired after admin access restriction check.
		 */
		do_action( 'wc_affiliate_restrict_admin_access_after' );
	}

	/**
	 * Hide admin bar for affiliate users.
	 */
	public function hide_admin_bar_for_affiliates() {
		if ( ! is_admin() && wca_is_affiliate() ) {
			show_admin_bar( false );
		}
	}

	/**
	 * Handle setup wizard updates.
	 *
	 * Processes setup wizard completion and creates dashboard page if needed
	 *
	 * @param array  $page_data     Form values.
	 * @param string $page          Current wizard page.
	 * @param array  $pages         Wizard pages configuration.
	 * @param array  $field_mapping Field mapping configuration.
	 *
	 * @return array
	 */
	public function setup_wizard_updated_values( array $page_data, string $page, array $pages, array $field_mapping ): array {
		if ( 'pages' !== $page ) {
			return $page_data;
		}

		$page_option_type = $page_data['pages']['dashboard_page']['page_option'] ?? 'create';
		$page_title       = $page_data['pages']['dashboard_page']['new_page_title'] ?? __( 'Affiliate Dashboard', 'wc-affiliate' );

		if ( 'create' === $page_option_type && ! empty( $page_title ) ) {
			$post_id = wp_insert_post(
				array(
					'post_title'     => $page_title,
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_content'   => '<!-- wp:shortcode -->[wc-affiliate-dashboard]<!-- /wp:shortcode -->',
					'post_excerpt'   => 'This page serves as the affiliate dashboard where affiliates can manage their account, view referrals, track commissions, and access their affiliate tools and resources.',
					'comment_status' => 'closed',
				)
			);

			if ( is_wp_error( $post_id ) ) {
				return $page_data;
			}

			// Update the existing page ID in setup wizard options.
			$page_data['pages']['dashboard_page']['page_option']   = 'existing';
			$page_data['pages']['dashboard_page']['existing_page'] = (string) $post_id;

			wca_update_setup_wizard_options( '', $page_data, $pages, $field_mapping );
			wca_update_settings( 'basic', 'general', array( 'dashboard_page' => (string) $post_id ) );

			do_action( 'wc_affiliate_setup_wizard_dashboard_page_created', $page_data );
		}

		return $page_data;
	}

	/**
	 * Complete the setup wizard and send user data to external service.
	 *
	 * Processes setup wizard completion by extracting user information from
	 * the form data and sending it to the Pluggable.io CRM service for contact
	 * creation or update.
	 *
	 * @since 3.0.6
	 *
	 * @param array $form_data The setup wizard form data containing user information.
	 *                         Expected to contain 'crm' key with 'crm_email', 'crm_first_name',
	 *                         and 'crm_last_name' fields.
	 *
	 * @return void
	 */
	public function complete_wizard( array $form_data ): void {
		$user_email      = $form_data['crm']['crm_email'] ?? get_bloginfo( 'admin_email' );
		$user_first_name = $form_data['crm']['crm_first_name'] ?? '';
		$user_last_name  = $form_data['crm']['crm_last_name'] ?? '';

		$user_full_name = $user_first_name . ' ' . $user_last_name;
		$user_country   = substr( get_option( 'woocommerce_default_country', '' ), 0, 2 );
		$user_site_url  = get_bloginfo( 'url' );

		$request_url = 'https://my.pluggable.io/?fluentcrm=1&route=contact&hash=5ae65e96-4523-4c70-9781-67fc7de918ba';

		wp_remote_post(
			$request_url,
			array(
				'body' => array(
					'email'      => $user_email,
					'first_name' => $user_first_name,
					'last_name'  => $user_last_name,
					'full_name'  => $user_full_name,
					'country'    => $user_country,
					'site_url'   => $user_site_url,
				),
			)
		);
	}

	/**
	 * Add pay with credits field to EasyCommerce checkout
	 *
	 * Displays the affiliate credits payment option during EasyCommerce checkout.
	 *
	 * @return void
	 */
	public function ec_pay_with_credits_field(): void {
		if ( ! wca_affiliate_can_pay_with_credit() ) {
			return;
		}

		if ( ! class_exists( '\EasyCommerce\Models\Cart' ) ) {
			return;
		}

		$user_id = get_current_user_id();
		$cart    = new \EasyCommerce\Models\Cart();
		$amounts = $cart->get_amounts();

		// The saved total already has any credit taken off; the offer is on the full amount.
		$cart_total  = (float) ( $amounts['total'] ?? 0 ) + (float) ( $amounts['_wc_affiliate_credit_used'] ?? 0 );
		$credit_info = $this->get_eligible_credit_info( $user_id, $cart_total );

		if ( ! $credit_info['can_use'] ) {
			return;
		}

		echo wca_get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'pay-with-credits',
			'views/front',
			array(
				'checked'         => ! empty( $cart->cart['data']['wca_pay_with_credits'] ) ? 'checked' : '',
				'currency_symbol' => wca_get_currency_symbol(),
				'credit_info'     => $credit_info,
			),
			true
		);
	}

	/**
	 * Add a product's commission settings to the EasyCommerce editor data.
	 *
	 * @param array $product_data Product data.
	 * @param mixed $product_id   Product ID.
	 *
	 * @return array Product data with the saved fields under addon_fields.
	 */
	public function ec_add_product_commission_fields( array $product_data, $product_id ): array {
		foreach ( self::PRODUCT_COMMISSION_FIELDS as $field ) {
			$value = (string) get_post_meta( (int) $product_id, $field, true );

			if ( '' !== $value ) {
				$product_data['addon_fields'][ $field ] = $value;
			}
		}

		return $product_data;
	}

	/**
	 * Save the commission fields from the EasyCommerce product editor.
	 *
	 * EasyCommerce products are posts, so these use the same post meta as WooCommerce products.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $args       Product arguments.
	 *
	 * @return void
	 */
	public function ec_save_product_commission_fields( int $product_id, array $args ): void {
		$fields = (array) ( $args['addon_fields'] ?? array() );

		foreach ( self::PRODUCT_COMMISSION_FIELDS as $field ) {
			if ( isset( $fields[ $field ] ) ) {
				update_post_meta( $product_id, $field, sanitize_text_field( (string) $fields[ $field ] ) );
			}
		}
	}

	/**
	 * Take the affiliate's credits off the EasyCommerce cart amounts.
	 *
	 * Every total EasyCommerce shows, locks and saves comes from these amounts. Runs
	 * after tax, because credits pay for the order rather than discount it.
	 *
	 * @param array $amounts Cart amounts.
	 * @param array $cart    Cart session data.
	 *
	 * @return array Adjusted cart amounts.
	 */
	public function ec_apply_credit_discount( array $amounts, array $cart ): array {
		if ( empty( $cart['data']['wca_pay_with_credits'] ) || ! wca_affiliate_can_pay_with_credit() ) {
			return $amounts;
		}

		$discount = (float) ( $amounts['discount_amount'] ?? 0 );
		$total    = (float) ( $amounts['subtotal'] ?? 0 ) + (float) ( $amounts['shipping_fee'] ?? 0 ) + (float) ( $amounts['tax'] ?? 0 )
			+ (float) ( $amounts['shipping_tax'] ?? 0 ) + (float) ( $amounts['fees'] ?? 0 ) - $discount;

		$credit_info = $this->get_eligible_credit_info( get_current_user_id(), max( 0.0, round( $total, 2 ) ) );

		if ( ! $credit_info['can_use'] ) {
			return $amounts;
		}

		$credit                               = round( $credit_info['eligible_amount'], 2 );
		$amounts['discount_amount']           = $discount + $credit;
		$amounts['_wc_affiliate_credit_used'] = $credit;

		return $amounts;
	}

	/**
	 * Show the credits being used in the EasyCommerce order summary.
	 *
	 * @param array $cart Formatted cart.
	 *
	 * @return void
	 */
	public function ec_credit_summary_row( array $cart ): void {
		$credit = (float) ( $cart['amounts']['_wc_affiliate_credit_used'] ?? 0 );

		if ( $credit <= 0 ) {
			return;
		}

		printf(
			'<div class="flex items-center justify-between p-4 border-b border-dotted border-ec-border"><label class="text-ec-placeholder font-inter font-normal text-base leading-[26px]">%1$s</label><span class="mb-0 text-ec-body font-inter font-medium text-base leading-[26px]">-%2$s</span></div>',
			esc_html__( 'Affiliate credits', 'wc-affiliate' ),
			esc_html( easycommerce_price( $credit ) )
		);
	}

	/**
	 * Deduct affiliate credits after EasyCommerce order creation
	 *
	 * Marks used referral records as paid and records a credit transaction
	 * when an EasyCommerce order is placed with credit payment. Runs after the
	 * payment step, because gateways recalculate the cart and save its amounts
	 * to the order, and that needs the credits to still be available.
	 *
	 * @param int    $order_id Newly created order ID.
	 * @param array  $params   Merged request + POST + GET params.
	 * @param string $status   New order status.
	 *
	 * @return void
	 */
	public function ec_deduct_credits_on_order( int $order_id, array $params, $status ): void {
		// A failed payment keeps the credits, so the customer can retry the order.
		if ( 'failed' === $status ) {
			return;
		}

		$order       = new \EasyCommerce\Models\Order( $order_id );
		$credit      = (float) $order->get_meta( '_wc_affiliate_credit_used' );
		$customer_id = (int) $order->get_customer_id();

		if ( ! $customer_id || $credit <= 0 || ! empty( $order->get_meta( '_wc_affiliate_credit_deducted' ) ) ) {
			return;
		}

		$usage = $this->mark_credits_as_used( $customer_id, $credit, $order_id );

		global $wpdb;

		$wpdb->insert(
			$wpdb->prefix . 'wca_transactions',
			array(
				'affiliate'       => $customer_id,
				'amount'          => -$credit,
				'payment_method'  => 'credit_payment',
				'payment_details' => wp_json_encode( $usage ),
				'txn_id'          => 'ORDER-' . $order_id,
				'status'          => 'completed',
				'request_at'      => time(),
				'process_at'      => time(),
			),
			array( '%d', '%f', '%s', '%s', '%s', '%s', '%d', '%d' )
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$order->update_meta( '_wc_affiliate_credit_deducted', 1 );

		// Order notes are EasyCommerce log entries.
		do_action(
			'easycommerce_log', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			array(
				'object'    => 'order',
				'action'    => 'note',
				'object_id' => $order_id,
				'note'      => sprintf(
					/* translators: %s: amount paid with affiliate credits. */
					__( 'Paid %s with affiliate credits.', 'wc-affiliate' ),
					easycommerce_price( $credit )
				),
			)
		);
	}

	/**
	 * Get the pre-fee cart total for credit eligibility calculation.
	 *
	 * WC()->cart->get_total('edit') returns 0 inside woocommerce_cart_calculate_fees
	 * because the grand total is reset at the start of calculate_totals(). Sum the
	 * stable pre-fee components directly to avoid this.
	 *
	 * @return float
	 */
	private function get_cart_pre_fee_total(): float {
		return wca_get_cart_pre_fee_total();
	}

	/**
	 * Get user eligible credit amount for payment
	 *
	 * Only approved referral commissions count toward the available credit balance.
	 * Calculates how much affiliate credit a user can use for checkout.
	 *
	 * @param int   $user_id    User ID.
	 * @param float $cart_total Cart total amount.
	 *
	 * @return array {
	 *     Credit information array.
	 *
	 * @type float  $total_credits   Total available approved credits.
	 * @type float  $eligible_amount Amount that can be used for this cart.
	 * @type bool   $can_use         Whether credits can be used.
	 *                               }
	 */
	protected function get_eligible_credit_info( int $user_id, float $cart_total ): array {
		return wca_get_eligible_credit_info( $user_id, $cart_total );
	}

	/**
	 * Add pay with credits field to checkout
	 *
	 * Displays the affiliate credits payment option during WooCommerce checkout
	 *
	 * @return void
	 */
	public function pay_with_credits_field(): void {
		if ( ! wca_affiliate_can_pay_with_credit() || ! WC()->cart ) {
			echo '<div id="wca-pay-with-credits-wrapper" class="wca-pay-with-credits"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		$user_id     = get_current_user_id();
		$credit_info = $this->get_eligible_credit_info( $user_id, $this->get_cart_pre_fee_total() );

		if ( ! $credit_info['can_use'] ) {
			echo '<div id="wca-pay-with-credits-wrapper" class="wca-pay-with-credits"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		$currency_symbol = wca_get_currency_symbol();
		$checked         = WC()->session->get( 'wca_pay_with_credits' ) ? 'checked' : '';

		echo wca_get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'pay-with-credits',
			'views/front',
			array(
				'checked'         => $checked,
				'currency_symbol' => $currency_symbol,
				'credit_info'     => $credit_info,
			),
			true
		);
	}

	/**
	 * Inject pay-with-credits widget as a WooCommerce checkout fragment.
	 *
	 * woocommerce/templates/checkout/payment.php guards woocommerce_review_order_before_payment
	 * with `! wp_doing_ajax()`, so the checkbox is never re-rendered during order-review AJAX.
	 * This filter pushes a fresh fragment so the checkbox state stays in sync.
	 *
	 * @param array $fragments Key → HTML map of page fragments to replace.
	 *
	 * @return array
	 */
	public function pay_with_credits_fragment( array $fragments ): array {
		if ( ! wca_affiliate_can_pay_with_credit() || ! WC()->cart ) {
			$fragments['#wca-pay-with-credits-wrapper'] = '<div id="wca-pay-with-credits-wrapper" class="wca-pay-with-credits"></div>';
			return $fragments;
		}

		$user_id     = get_current_user_id();
		$credit_info = $this->get_eligible_credit_info( $user_id, $this->get_cart_pre_fee_total() );

		if ( ! $credit_info['can_use'] ) {
			$fragments['#wca-pay-with-credits-wrapper'] = '<div id="wca-pay-with-credits-wrapper" class="wca-pay-with-credits"></div>';
			return $fragments;
		}

		$checked         = WC()->session->get( 'wca_pay_with_credits' ) ? 'checked' : '';
		$currency_symbol = wca_get_currency_symbol();

		$fragments['#wca-pay-with-credits-wrapper'] = wca_get_template(
			'pay-with-credits',
			'views/front',
			array(
				'checked'         => $checked,
				'currency_symbol' => $currency_symbol,
				'credit_info'     => $credit_info,
			),
			true
		);

		return $fragments;
	}

	/**
	 * Sync pay-with-credits checkbox state to session during order review AJAX.
	 *
	 * Fires on woocommerce_checkout_update_order_review so the session is up-to-date
	 * before woocommerce_cart_calculate_fees recalculates cart totals.
	 *
	 * @param string $post_data URL-encoded POST data string from the checkout form.
	 *
	 * @return void
	 */
	public function update_credit_session_from_review( string $post_data ): void {
		parse_str( $post_data, $fields );
		$checked = ! empty( $fields['wca_pay_with_credits'] ) && '1' === (string) $fields['wca_pay_with_credits'];
		WC()->session->set( 'wca_pay_with_credits', $checked );

		if ( $checked ) {
			$user_id     = get_current_user_id();
			$credit_info = $this->get_eligible_credit_info( $user_id, $this->get_cart_pre_fee_total() );
			WC()->session->set( 'wca_credit_amount', $credit_info['eligible_amount'] );
		} else {
			WC()->session->set( 'wca_credit_amount', false );
		}
	}

	/**
	 * Apply credit discount to cart
	 *
	 * Applies affiliate credit discount to WooCommerce cart when pay-with-credits is enabled
	 *
	 * @return void
	 */
	public function apply_credit_discount(): void {
		if ( ! wca_affiliate_can_pay_with_credit() ) {
			return;
		}

		// Also check post_data from update_order_review AJAX for live total updates.
		$via_post = false;
		if ( ! empty( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			parse_str( wp_unslash( $_POST['post_data'] ), $posted_fields ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$via_post = ! empty( $posted_fields['wca_pay_with_credits'] ) && '1' === (string) $posted_fields['wca_pay_with_credits'];
		}

		if ( ! $via_post && ! WC()->session->get( 'wca_pay_with_credits' ) ) {
			return;
		}

		$user_id     = get_current_user_id();
		$credit_info = $this->get_eligible_credit_info( $user_id, $this->get_cart_pre_fee_total() );

		if ( $credit_info['eligible_amount'] > 0 ) {
			WC()->cart->add_fee(
				__( 'Affiliate Credit Applied', 'wc-affiliate' ),
				-$credit_info['eligible_amount'],
				false,
				'affiliate_credit'
			);
		}
	}

	/**
	 * Process credit payment on checkout
	 *
	 * Validates and processes affiliate credit payments during WooCommerce checkout
	 *
	 * @return void
	 */
	public function process_credit_payment(): void {
		if ( ! isset( $_POST['wca_pay_with_credits'] ) || '1' !== $_POST['wca_pay_with_credits'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			WC()->session->set( 'wca_pay_with_credits', false );

			return;
		}

		// If the affiliate is no longer eligible (e.g. status changed between AJAX
		// and order submit), silently clear credits and let Stripe charge the full amount.
		if ( ! wca_affiliate_can_pay_with_credit() ) {
			WC()->session->set( 'wca_pay_with_credits', false );

			return;
		}

		$user_id     = get_current_user_id();
		$credit_info = $this->get_eligible_credit_info( $user_id, $this->get_cart_pre_fee_total() );

		// If no credits are available (drained between AJAX and submit), silently
		// clear the session so Stripe charges the full order amount instead.
		if ( ! $credit_info['can_use'] ) {
			WC()->session->set( 'wca_pay_with_credits', false );

			return;
		}

		WC()->session->set( 'wca_pay_with_credits', true );
		WC()->session->set( 'wca_credit_amount', $credit_info['eligible_amount'] );
	}

	/**
	 * Deduct credits when order is created
	 *
	 * @param WC_Order $order Order object.
	 */
	public function deduct_credits_on_order( WC_Order $order ) {
		/**
		 * Action hook fired before credit deduction on order.
		 *
		 * @param WC_Order $order Order object.
		 */
		do_action( 'wc_affiliate_deduct_credits_before', $order );

		if ( ! WC()->session->get( 'wca_pay_with_credits' ) ) {
			return;
		}

		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return;
		}

		// Read the actual credit amount from the fee already transferred from cart to order.
		// The cart fee added by apply_credit_discount() is automatically transferred to the
		// order by WooCommerce, so we must not add a second fee here.
		$credit_amount = 0.0;
		foreach ( $order->get_fees() as $fee_item ) {
			if ( __( 'Affiliate Credit Applied', 'wc-affiliate' ) === $fee_item->get_name() ) {
				$credit_amount = abs( (float) $fee_item->get_total() );
				break;
			}
		}

		if ( ! $credit_amount ) {
			return;
		}

		// Create a transaction record for credit usage.
		global $wpdb;

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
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

		// Mark approved referrals as paid for the consumed credit amount.
		$this->mark_credits_as_used( $user_id, $credit_amount, $order->get_id() );

		// Clear session.
		WC()->session->set( 'wca_pay_with_credits', false );
		WC()->session->set( 'wca_credit_amount', false );

		// Add order note.
		$order->add_order_note(
			sprintf(
			/* translators: %s: credit amount */
				__( 'Affiliate credits applied: %s', 'wc-affiliate' ),
				wc_price( $credit_amount )
			)
		);

		/**
		 * Action hook fired after credit deduction on order.
		 *
		 * @param WC_Order $order         Order object.
		 * @param int      $user_id       User ID.
		 * @param float    $credit_amount Credit amount deducted.
		 */
		do_action( 'wc_affiliate_deduct_credits_after', $order, $user_id, $credit_amount );
	}

	/**
	 * Mark credits as used by updating referral payment status
	 *
	 * @param int   $user_id  User ID.
	 * @param float $amount   Amount to deduct.
	 * @param int   $order_id Order ID.
	 *
	 * @return array[] What was consumed.
	 */
	protected function mark_credits_as_used( $user_id, $amount, $order_id ) {
		return wca_mark_credits_as_used( (int) $user_id, (float) $amount, (int) $order_id );
	}

	/**
	 * Updates payout data for an affiliate after a payout has been processed.
	 *
	 * Cleans up payout-related user meta data by removing the applied payout meta key
	 * for the specified affiliate.
	 *
	 * @since 3.0.0
	 *
	 * @param int   $affiliate_id The ID of the affiliate user.
	 * @param float $amount       The payout amount.
	 *
	 * @return void
	 */
	public function update_payout_data( int $affiliate_id, float $amount ): void {
		delete_user_meta( $affiliate_id, '_wc-affiliate-applied_payout' );
	}

	/**
	 * Saves notice dismissal data
	 *
	 * @since 3.0.0
	 *
	 * @param string $notice_type The name of the notice.
	 *
	 * @return void
	 */
	public function save_notice_dismissed_data( string $notice_type ) {
		update_option( $notice_type . '_notice_dismissed', true, false );
	}

	/**
	 * Update referral status when WooCommerce order status changes.
	 *
	 * @param int      $order_id    Order ID.
	 * @param string   $status_from Previous order status.
	 * @param string   $status_to   New order status.
	 * @param WC_Order $order       Order object.
	 */
	public function update_referral_status( int $order_id, string $status_from, string $status_to, WC_Order $order ) {
		/**
		 * Action hook fired before updating referral status.
		 *
		 * @param int      $order_id    Order ID.
		 * @param string   $status_from Previous order status.
		 * @param string   $status_to   New order status.
		 * @param WC_Order $order       Order object.
		 */
		do_action( 'wc_affiliate_update_referral_status_before', $order_id, $status_from, $status_to, $order );

		global $wpdb;
		$referral_status = wca_normalize_referral_status( (string) wca_get_option( 'basic', "referral_status.{$status_to}", 'pending' ) );

		$wpdb->update(
			$wpdb->prefix . 'wca_referrals',
			array( 'payment_status' => $referral_status ),
			array(
				'order_id'       => $order_id,
				'transaction_id' => 0,
			)
		);

		/**
		 * Action hook fired after updating referral status.
		 *
		 * @param int      $order_id        Order ID.
		 * @param string   $status_from     Previous order status.
		 * @param string   $status_to       New order status.
		 * @param WC_Order $order           Order object.
		 * @param string   $referral_status Updated referral status.
		 */
		do_action( 'wc_affiliate_update_referral_status_after', $order_id, $status_from, $status_to, $order, $referral_status );
	}

	/**
	 * Sync referrals when EasyCommerce's Order::set_status() changes an order.
	 *
	 * @param string                     $status New order status.
	 * @param \EasyCommerce\Models\Order $order  Order object.
	 *
	 * @return void
	 */
	public function ec_order_status_set( string $status, $order ): void {
		$this->update_ec_referral_status( (int) $order->get_id(), $status );
	}

	/**
	 * Sync referrals when an EasyCommerce order status is changed from the admin screens.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $status   New order status.
	 *
	 * @return void
	 */
	public function ec_order_status_updated( int $order_id, string $status ): void {
		$this->update_ec_referral_status( $order_id, $status );
	}

	/**
	 * Sync referrals when an EasyCommerce order is fully refunded.
	 *
	 * @param \EasyCommerce\Models\Order $order Order object.
	 *
	 * @return void
	 */
	public function ec_order_refunded( $order ): void {
		$this->update_ec_referral_status( (int) $order->get_id(), 'refunded' );
	}

	/**
	 * Cancel unpaid referrals when an EasyCommerce order is deleted.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	public function ec_order_deleted( int $order_id ): void {
		$this->update_ec_referral_status( $order_id, 'cancelled' );
	}

	/**
	 * Cancel unpaid referrals when EasyCommerce orders are deleted in bulk.
	 *
	 * @param array $order_ids Order IDs.
	 *
	 * @return void
	 */
	public function ec_orders_deleted( array $order_ids ): void {
		foreach ( $order_ids as $order_id ) {
			$this->update_ec_referral_status( (int) $order_id, 'cancelled' );
		}
	}

	/**
	 * Return the credits spent on an EasyCommerce order and note it on the order.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	protected function ec_return_order_credits( int $order_id ): void {
		$returned = wca_return_order_credits( $order_id );

		if ( $returned <= 0 ) {
			return;
		}

		do_action(
			'easycommerce_log', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			array(
				'object'    => 'order',
				'action'    => 'note',
				'object_id' => $order_id,
				'note'      => sprintf(
					/* translators: %s: amount returned to the affiliate's credits. */
					__( 'Returned %s to affiliate credits.', 'wc-affiliate' ),
					easycommerce_price( $returned )
				),
			)
		);
	}

	/**
	 * Apply an EasyCommerce order status to the order's unpaid referrals.
	 *
	 * A status with no mapping in the settings, such as partially_refunded, leaves
	 * the referrals as they are.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $status   EasyCommerce order status.
	 *
	 * @return void
	 */
	protected function update_ec_referral_status( int $order_id, string $status ): void {
		if ( in_array( $status, array( 'cancelled', 'refunded', 'failed' ), true ) ) {
			$this->ec_return_order_credits( $order_id );
		}

		$referral_status = (string) wca_get_option( 'basic', "referral_status.{$status}", '' );

		if ( '' === $referral_status ) {
			return;
		}

		global $wpdb;

		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'wca_referrals',
			array( 'payment_status' => wca_normalize_referral_status( $referral_status ) ),
			array(
				'order_id'       => $order_id,
				'transaction_id' => 0,
			)
		);
	}
}
