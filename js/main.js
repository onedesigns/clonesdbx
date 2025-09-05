jQuery(document).ready(function($) {
	"use strict";
	
	$(document).ajaxStart(function() {
		$('.load-spinner').addClass('show');
		
		$('.create-sandbox').attr('disabled', 'disabled');
		
		$('.create-sandbox').html('Creating Sandbox &#8230;');
		$('.create-sandbox').html('Please wait &#8230;');
	});
	
	$('.create-sandbox').click(function(event) {
		event.preventDefault();
		
		$.post( clonesdbx.ajaxurl, {
			action : 'clonesdbx_create_sandbox',
		}, function(data) {
			window.location = data;
			
			$('.load-spinner .fa').removeClass('fa-pulse');
			
			$('.create-sandbox').html('Redirecting &#8230;');
			
			console.log(data);
		} );
	});
});