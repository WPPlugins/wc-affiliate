<?php
use Codexpert\WC_Affiliate\Helper;
echo wp_kses_post( "<div class='wf-generate-shortlink-demo'>" );
echo wp_kses_post( Helper::pro_notice() ); ?>
<div class="wf-generate-shortlink">
	<label for="wf-enable-shortlink" class=""><?php esc_html_e( 'Create Shortlink: ', 'wc-affiliate' ); ?></label>
	<input id="wf-enable-shortlink" type="checkbox" name="create_shortlink"> 
	<div class="wf-shortlink-inputs" > 					
		<div id="wf-shorten-fixed">
			<?php echo esc_url( home_url( wc_affiliate_redirection_base() ) ); ?>
			<?php echo wp_kses_post( "<span class='wf-shorten-part'>kihjhh</span>" ); ?>
		</div>
		<span id="wf-shortlink-error"></span>
	</div>
</div>
</div>