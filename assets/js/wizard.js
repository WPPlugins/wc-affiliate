jQuery(function($) {
    
    let items = [
        '.affiliate_applied_admin_enable',
        '.request_payout_admin_enable',
        '.add_credit_admin_enable',
        '.affiliate_applied_enable',
        '.affiliate_approved_enable',
        '.account_reject_enable',
        '.request_payout_enable',
        '.add_credit_enable',
        '.payout_process_enable',
    ];

    $.each(items, function(index, value) {
        $('span'+value).hide();
        $(value).on('click', function() {
            let spanItems = items.map(selector => 'span' + selector);
            $(spanItems.join(',')).hide();
            $('span'+value).toggle();
        });
    });
  
});
