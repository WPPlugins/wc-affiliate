<?php

namespace WC_Affiliate\API;

defined( 'ABSPATH' ) || exit;

use WC_Affiliate\Traits\Auth;
use WC_Affiliate\Traits\Rest;
use WC_Affiliate\Traits\Validation;
use WP_REST_Response;

/**
 * REST API Controller for the promotional banner.
 *
 * @since 3.9.5
 */
class Promo {

	use Auth;

	use Rest;
	use Validation;

	/**
	 * Dismiss the promo banner on the Upgrade page.
	 *
	 * The server stamps the time itself, so the browser cannot store anything
	 * else; the banner stays hidden for 7 days (see wca_is_promo_banner_hidden()).
	 *
	 * @since 3.9.5
	 *
	 * @return WP_REST_Response The response with the dismissal result.
	 */
	public function dismiss_banner() {
		update_option( 'wc_affiliate_promo_banner_dismissed_at', time(), false );

		return $this->response_success(
			array(
				'message' => __( 'Banner dismissed.', 'wc-affiliate' ),
			)
		);
	}
}
