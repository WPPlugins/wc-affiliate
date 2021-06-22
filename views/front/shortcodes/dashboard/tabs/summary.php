<?php
use Codexpert\WC_Affiliate\Helper;

$from	= isset( $_GET['from'] ) && $_GET['from'] != '' ? sanitize_text_field( $_GET['from'] ) : date( 'F d, Y', current_time( 'timestamp' ) - Helper::date_range_diff() );
$to		= isset( $_GET['to'] ) && $_GET['to'] != '' ? sanitize_text_field( $_GET['to'] ) : date( 'F d, Y', current_time( 'timestamp' ) );

$permalink = get_permalink();
?>
<div class="wf-dashboard-panel-head">
	<div class="cx-row">
		<div class="cx-col-sm-4">
			<div class="wf-dashboard-panel-head-left">
				<h3><?php _e( 'Summary', 'wc-affiliate' ) ?></h3>
			</div>
		</div>
		<div class="cx-col-sm-8">
			<div class="wf-dashboard-panel-head-right">
				<form class="" method="GET">
					<input class="datepicker" type="text" name="from" value="<?php echo esc_attr( $from ) ?>">
					<input class="datepicker" type="text" name="to" value="<?php echo esc_attr( $to ) ?>">
					<input type="submit" value="<?php _e( 'Filter', 'wc-affiliate' ); ?>" class="button button-submit wf-button" >
				</form>
			</div>
		</div>
	</div>
</div>

<div class="wf-dashboards">
	<div class="cx-row">
		<div class="cx-col-sm-6 cx-col-md-4">
			<div class="wf-dashboard-content bg-purple">
				<div class="cx-row">
					<div class="cx-col-sm-12">
						<div class="wf-dashboard-content-col">
							<div class="wf-info"><?php _e( 'Visits', 'wc-affiliate' ); ?></div>
							<div class="wf-value" id="wf-visits-count"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="cx-col-sm-6 cx-col-md-4">
			<div class="wf-dashboard-content bg-yellow">
				<div class="cx-row">
					<div class="cx-col-sm-12">
						<div class="wf-dashboard-content-col">
							<div class="wf-info"><?php _e( 'Referrals', 'wc-affiliate' ); ?></div>
							<div class="wf-value" id="wf-referrals-count"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="cx-col-sm-6 cx-col-md-4">
			<div class="wf-dashboard-content bg-blue">
				<div class="cx-row">
					<div class="cx-col-sm-12">
						<div class="wf-dashboard-content-col">
							<div class="wf-info"><?php _e( 'Earnings', 'wc-affiliate' ); ?></div>
							<div class="wf-value" id="wf-earnings-count"></div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	
</div>

<div class="wf-dashboard-charts">
	<div class="cx-row">
		
		<div class="cx-col-sm-12">
			<div class="wf-dashboard-chart-content">
				<h4><?php _e( 'Visits', 'wc-affiliate' ); ?></h4>
				<div id="wf-visits"></div>
			</div>
		</div>
		<div class="cx-col-sm-12">
			<div class="wf-dashboard-chart-content">
				<h4><?php _e( 'Referrals', 'wc-affiliate' ); ?></h4>
				<div id="wf-referrals"></div>
			</div>
		</div>
		<div class="cx-col-sm-12">
			<div class="wf-dashboard-chart-content">
				<h4><?php _e( 'Earnings', 'wc-affiliate' ); ?></h4>
				<div id="wf-earnings"></div>
			</div>
		</div>
		<div class="cx-col-sm-12">
			<div class="wf-dashboard-chart-content">
				<h4><?php _e( 'Visits vs. Referrals vs. Earnings', 'wc-affiliate' ); ?></h4>
				<div id="wf-visits-referrals-earnings"></div>
			</div>
		</div>
		<div class="cx-col-sm-12">
			<div class="wf-dashboard-chart-content">
				<h4><?php _e( 'Conversions', 'wc-affiliate' ); ?></h4>
				<div id="wf-conversions"></div>
			</div>
		</div>
		<div class="cx-col-sm-12">
			<div class="wf-dashboard-chart-content">
				<h4><?php _e( 'Top Landing Pages', 'wc-affiliate' ); ?></h4>
				<div id="wf-landingpages"></div>
			</div>
		</div>
		<div class="cx-col-sm-12">
			<div class="wf-dashboard-chart-content">
				<h4><?php _e( 'Top Referrer URLs', 'wc-affiliate' ); ?></h4>
				<div id="wf-referralurls"></div>
			</div>
		</div>
	</div>
</div>