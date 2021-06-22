<div class="wf-tab">
	<div class="wf-tab-btns">
	  <button class="wf-tab-btn active" data-tab="login"><?php _e( 'Login', 'wc-affiliate' ) ?></button>
	  <button class="wf-tab-btn" data-tab="register"><?php _e( 'Registration', 'wc-affiliate' ) ?></button>
	</div>
	<div id="login" class="wf-tab-content">
	  <div class="wf-login-form">
	  	<div class="cx-row">
	  		<div class="cx-col-sm-offset-3 cx-col-sm-6">
	  			<?php woocommerce_login_form(); ?>
	  		</div>
	  	</div>
	  </div>
	</div>

	<div id="register" class="wf-tab-content">
	  <?php echo do_shortcode( "[wc-affiliate-application-form]" ); ?>
	</div>
</div>

