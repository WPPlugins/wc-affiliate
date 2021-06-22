<?php 
use Codexpert\WC_Affiliate\Helper;
$has_pro = Helper::has_pro();
?>
<div class="wf-dashboard-panel-head">
	<div class="cx-row">
		<div class="cx-col-sm-4">
			<div class="wf-dashboard-panel-head-left">
				<h3><?php _e( 'URL Generator', 'wc-affiliate' ) ?></h3>
			</div>
		</div>
	</div>
</div>

<form id="wf-url-generator" class="wf-form" method="post">
	<?php wp_nonce_field( 'wc-affiliate', '_wpnonce' ); ?>
	<input type="hidden" name="action" value="wf-url-generator">
	<div class="cx-row">
		<div class="cx-col-sm-12">
			<p class="wf-generator-url-panel-content">
				<label for="wf-url" class="wf-label"><?php _e( 'URL', 'wc-affiliate' ) ?><span>*</span></label>
 				<input id="wf-url" class="wf-input" type="url" name="url" value="" required="required">
 			</p>
		</div>
		<div class="cx-col-sm-12">
			<p class="wf-generator-url-panel-content">
				<label for="wf-campaign" class="wf-label"><?php _e( 'Campaign', 'wc-affiliate' ) ?></label>
 				<input id="wf-campaign" class="wf-input" type="text" name="campaign" value="" >
 			</p>
		</div>

		<?php 
		if ( current_user_can('manage_options') && !$has_pro ) {		
			echo Helper::get_template( 'shortlink-generator', 'views/placeholders' );
		}

		do_action( 'wc-affiliate-after_url_generator_form_inputs' );
		?>

		<div class="cx-col-sm-12">
			<p class="wf-generator-url-panel-button">
				<input class="button wf-button wf-generator-button" type="submit" value="<?php _e( 'Generate', 'wc-affiliate' ) ?>">
			</p>
		</div>
	</div>
</form>
<div class="cx-row">	
	<div class="cx-col-sm-12">
		<div class="wf-long-affiliate-url wf-urls" style="display: none;">
			<label><?php _e( 'Affiliate Link: ', 'wc-affiliate' ) ?></label>
			<input type="text" id="wf_long_url" name="wf_long_url" readonly>
			<button id="wf-copy-long-url" class="wf-url-copy button"><i class="far fa-copy"></i></button>
		</div>
	</div>
</div>
<?php 
if ( current_user_can('manage_options') && !$has_pro ) {
	echo Helper::get_template( 'shortlink-list', 'views/placeholders' );
}
do_action( 'wc-affiliate-after_url_generator_section' ) ?>


