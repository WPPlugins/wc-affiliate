<?php
use Codexpert\WC_Affiliate\Helper;
// authenticate
$_status = Helper::get_affiliate_status(); 
$status  = $_status != '' ? $_status : 'apply';

if( !is_user_logged_in() ) {
	$template = 'login';
}
elseif( $status == 'active' ){
	$template = 'panel';
}
else {
	$template = $status;
}

do_action( 'wc-affiliate-dashboard', $template );