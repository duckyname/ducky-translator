(function($) {
	'use strict';

	$(document).ready(function() {
		
		$('.nav-tab').on('click', function(e) {
			e.preventDefault();
			
			var tabId = $(this).data('tab');
			
			$('.nav-tab').removeClass('nav-tab-active');
			$('.tab-content').removeClass('active');
			
			$(this).addClass('nav-tab-active');
			
			$('#tab-' + tabId).addClass('active');
			
			if (history.pushState) {
				history.pushState(null, null, '#tab-' + tabId);
			}
		});
		
		if (window.location.hash) {
			var hash = window.location.hash.replace('#tab-', '');
			var tab = $('.nav-tab[data-tab="' + hash + '"]');
			if (tab.length) {
				tab.trigger('click');
			}
		}
		
		$('.language-checkbox input[type="checkbox"][data-primary="true"]').on('change', function(e) {
			if (!$(this).prop('checked')) {
				$(this).prop('checked', true);
			}
		});
		
		$('.language-checkbox').on('click', function(e) {
			if ($(e.target).is('input[type="checkbox"]')) {
				return;
			}
			
			var checkbox = $(this).find('input[type="checkbox"]');
			if (checkbox.data('primary') === 'true') {
				return;
			}
			checkbox.prop('checked', !checkbox.prop('checked'));
		});
		
		$('#primary_language').on('change', function() {
			var newPrimary = $(this).val();
			
			$('.language-checkbox input[data-primary="true"]').each(function() {
				$(this).prop('checked', false);
				$(this).prop('disabled', false);
				$(this).data('primary', 'false');
				$(this).closest('.language-checkbox').removeClass('language-primary');
				$(this).closest('.language-checkbox').find('.primary-badge').remove();
			});
			
			$('.language-checkbox input[value="' + newPrimary + '"]').each(function() {
				$(this).prop('checked', true);
				$(this).prop('disabled', true);
				$(this).data('primary', 'true');
				$(this).closest('.language-checkbox').addClass('language-primary');
				
				if ($(this).closest('.language-checkbox').find('.primary-badge').length === 0) {
					$(this).closest('.language-checkbox').find('.language-name').append(
						'<span class="primary-badge">(Primary)</span>'
					);
				}
			});
		});
		
		$('.radio-option').on('click', function(e) {
			if ($(e.target).is('input[type="radio"]')) {
				return;
			}
			
			var radio = $(this).find('input[type="radio"]');
			radio.prop('checked', true);
		});
		
		$('#ducky-translator-form').on('submit', function(e) {
		});
		
	});

})(jQuery);
