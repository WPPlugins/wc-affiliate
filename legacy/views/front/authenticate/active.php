<p class="wf-notice success">
	<?php
	$dashboard = Codexpert\WC_Affiliate\Helper::get_option( 'wc_affiliate_basic', 'dashboard' );
	printf( esc_html__( 'You\'re already our Affiliate.', 'wc-affiliate' ) . esc_html__( ' Go to ', 'wc-affiliate' ) . '<a href="%s">' . esc_html__( 'Dashboard', 'wc-affiliate' ) . '</a>', esc_html( get_permalink( $dashboard ) ) ); ?>
</p>