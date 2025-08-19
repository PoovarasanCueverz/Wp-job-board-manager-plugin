jQuery(document).ready(function(){
    jQuery('body').on('click','.send_mail', function() {
		jQuery.ajax({
			type: 'POST',
			url: jobboard_ajax_url.ajaxurl, // Replace with your AJAX handler URL
			data:{
				'action'  : 'send_job_remainder_mail',
			},
			success: function(response) {
				console.log(response);
			},
			error: function(xhr, textStatus, errorThrown) {
				console.log(errorThrown);
			}
		});
	});
	
	jQuery('body').on('click','.send_mail_tosubcriber', function() {
		
		alert('as');
		
		jQuery.ajax({
			type: 'POST',
			url: jobboard_ajax_url.ajaxurl, // Replace with your AJAX handler URL
			data:{
				'action'  : 'send_subscriber_email_notification',
			},
			success: function(response) {
				console.log(response);
			},
			error: function(xhr, textStatus, errorThrown) {
				console.log(errorThrown);
			}
		});
	});
	
});