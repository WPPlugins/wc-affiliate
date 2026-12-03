<?php
/**
 * Pay with Credits Template
 *
 * Displays the checkbox and information for using affiliate credits at checkout.
 *
 * @since 2.15.0
 *
 * @package wc-affiliate
 * @var string $checked Whether the checkbox should be checked
 * @var string $currency_symbol The currency symbol
 * @var array $credit_info Array containing total_credits and eligible_amount
 */
?>

<div id="wca-pay-with-credits-wrapper" class="wca-pay-with-credits">
	<h3><?php esc_html_e( 'Pay with Affiliate Credits', 'wc-affiliate' ); ?></h3>
	<p>
		<label>
			<input type="checkbox" name="wca_pay_with_credits" id="wca_pay_with_credits"
					value="1" <?php echo esc_attr( $checked ); ?> />
			<?php
			echo wp_kses_post(
				sprintf(
					/* translators: 1: currency symbol, 2: total credits, 3: currency symbol, 4: eligible amount */
					__( 'You have %1$s%2$s in credits. Pay %3$s%4$s with credits.', 'wc-affiliate' ),
					$currency_symbol,
					number_format( $credit_info['total_credits'], 2 ),
					$currency_symbol,
					number_format( $credit_info['eligible_amount'], 2 )
				)
			);
			?>
		</label>
	</p>
</div>
<?php if ( 'easycommerce' === wca_get_platform() ) : ?>
<script>
( function ( $ ) {
	$( document ).off( 'change.wca_credits' ).on( 'change.wca_credits', '#wca_pay_with_credits', function () {
		var $box = $( this );

		$box.prop( 'disabled', true );

		$.ajax( {
			url: <?php echo wp_json_encode( esc_url_raw( rest_url( 'wc-affiliate/v1/affiliates/me/pay-with-credits' ) ) ); ?>,
			type: 'POST',
			dataType: 'json',
			data: { enabled: $box.is( ':checked' ) ? 1 : 0 },
			beforeSend: function ( xhr ) {
				xhr.setRequestHeader( 'X-WP-Nonce', EASYCOMMERCE.nonce );
			},
			success: function ( response ) {
				var cart = response.cart;

				// EasyCommerce's own cart responses update the checkout the same way.
				$( '.easycommerce-cart-wrapper' ).html( cart.fragments.items );
				$( '.easycommerce-summary-wrapper' ).html( cart.fragments.summary );

				if ( cart.payment_update_required ) {
					$( '.easycommerce-payment-methods' ).html( cart.fragments.payment_methods );
					document.dispatchEvent( new Event( 'easycommerceRenderPaymentForm' ) );
				}

				document.dispatchEvent( new Event( 'easycommerceFragmentUpdated' ) );
				$( document ).trigger( 'easycommerce_cart_updated' );
			},
			error: function () {
				$box.prop( 'checked', ! $box.is( ':checked' ) );
			},
			complete: function () {
				$box.prop( 'disabled', false );
			},
		} );
	} );
} )( jQuery );
</script>
<?php else : ?>
<script>
( function ( $ ) {
	// Delegated on document.body so the handler survives WC fragment replacements.
	// Namespace (.wca_credits) prevents duplicates when the fragment re-executes this script.
	$( document.body ).off( 'change.wca_credits' ).on( 'change.wca_credits', '#wca_pay_with_credits', function () {
		$( document.body ).trigger( 'update_checkout' );
	} );
} )( jQuery );
</script>
<?php endif; ?>
