(function($) {
	'use strict';

	$(document).ready(function() {
		
		var $selector = $('#ducky-translator-selector');
		var $toggle = $('.ducky-translator-toggle');
		var $dropdown = $('.ducky-translator-dropdown');
		var $langLinks = $('.ducky-lang-link');
		
		$toggle.on('click', function(e) {
			e.preventDefault();
			e.stopPropagation();
			
			var isActive = $selector.hasClass('active');
			
			if (isActive) {
				closeDropdown();
			} else {
				openDropdown();
			}
		});
		
		$langLinks.on('click', function(e) {
			e.preventDefault();
			e.stopPropagation();
			
			var langCode = $(this).data('lang');
			
			if (langCode && langCode !== duckyTranslator.currentLanguage) {
				selectLanguage(langCode);
			}
			
			closeDropdown();
		});
		
		$(document).on('click', function(e) {
			if (!$selector.is(e.target) && $selector.has(e.target).length === 0) {
				closeDropdown();
			}
		});
		
		$(document).on('keydown', function(e) {
			if (e.key === 'Escape' || e.keyCode === 27) {
				closeDropdown();
			}
		});
		
		function openDropdown() {
			$selector.addClass('active');
			$dropdown.slideDown(200);
		}
		
		function closeDropdown() {
			$selector.removeClass('active');
			$dropdown.slideUp(200);
		}
		
		function selectLanguage(langCode) {
			var $currentItem = $('.ducky-lang-item[data-lang="' + langCode + '"]');
			var $currentLink = $currentItem.find('.ducky-lang-link');
			var langName = $currentLink.find('.ducky-lang-name').text();
			var displayMode = $selector.data('display-mode');
			
			var $toggleFlag = $toggle.find('.ducky-lang-flag');
			var $toggleName = $toggle.find('.ducky-lang-name');
			
			if (displayMode !== 'text') {
				$toggleFlag.attr('data-lang', langCode).text(langCode.toUpperCase());
			}
			
			if (displayMode !== 'flags') {
				$toggleName.text(langName);
			}
			
			$('.ducky-lang-item').removeClass('active');
			$currentItem.addClass('active');
			
			var expires = new Date();
			expires.setTime(expires.getTime() + (365 * 24 * 60 * 60 * 1000));
			document.cookie = 'ducky_translator_lang=' + langCode + ';expires=' + expires.toUTCString() + ';path=/';
			
			if (typeof duckyTranslator !== 'undefined') {
				duckyTranslator.currentLanguage = langCode;
			}
			
			$(document).trigger('ducky:languageChanged', [langCode]);
			
			var primaryLang = (typeof duckyTranslator !== 'undefined' && duckyTranslator.primaryLanguage) ? duckyTranslator.primaryLanguage : 'en';
			
			if (langCode === primaryLang) {
				restoreOriginalContent();
			} else {
				restoreOriginalContentForTranslation(function() {
					translatePageContent(langCode);
				});
			}
		}
		
		function restoreOriginalContent() {
			window.location.reload();
		}
		
		function restoreOriginalContentForTranslation(callback) {
			$('[data-ducky-translated="true"]').each(function() {
				var $el = $(this);
				var originalText = $el.attr('data-ducky-original');
				
				if (originalText) {
					var currentText = $el.text().trim();
					
					if (currentText !== originalText) {
						var textNodesReplaced = false;
						$el.contents().each(function() {
							if (this.nodeType === 3) {
								var $textNode = $(this);
								var nodeText = $textNode.text().trim();
								if (nodeText) {
									$textNode.replaceWith(originalText);
									textNodesReplaced = true;
									return false;
								}
							}
						});
						
						if (!textNodesReplaced) {
							$el.text(originalText);
						}
					}
					
					$el.removeAttr('data-ducky-translated');
					$el.removeAttr('data-ducky-original');
					$el.removeAttr('data-ducky-lang');
				}
			});
			
			$('body').removeData('ducky-current-lang');
			
			try {
				var previousLang = $('[data-ducky-lang]').first().attr('data-ducky-lang');
				if (previousLang) {
					var primaryLang = (typeof duckyTranslator !== 'undefined' && duckyTranslator.primaryLanguage) ? duckyTranslator.primaryLanguage : 'en';
					var cacheKey = 'ducky_translations_' + previousLang + '_' + primaryLang;
					localStorage.removeItem(cacheKey);
				}
			} catch(e) {
			}
			
			if (callback) {
				setTimeout(callback, 200);
			}
		}
		
		function translatePageContent(targetLang) {
			showLoadingIndicator();
			
			var textMap = {};
			var uniqueTexts = [];
			
			var excludeSelectors = 'script, style, noscript, .ducky-translator-selector, input, textarea, select, code, pre, [data-ducky-translated="true"]';
			
			function collectTextFromElement($el, isDirectText) {
				if (!$el.is(':visible') || $el.data('ducky-translated') === 'true' || $el.parents('[data-ducky-translated="true"]').length > 0) {
					return;
				}
				
				if ($el.is(excludeSelectors) || $el.parents(excludeSelectors).length > 0) {
					return;
				}
				
				var text = '';
				
				if (isDirectText) {
					$el.contents().each(function() {
						if (this.nodeType === 3) {
							var nodeText = $(this).text().trim();
							if (nodeText) {
								text += (text ? ' ' : '') + nodeText;
							}
						}
					});
				} else {
					var $clone = $el.clone();
					$clone.find(excludeSelectors).remove();
					text = $clone.text().trim();
				}
				
				if (text && text.length >= 2 && text.length <= 1000) {
					if ((/^[0-9\s\.,;:!?\-\(\)\[\]{}]+$/.test(text) && text.length < 5) || /^(https?:\/\/|www\.|mailto:|@)/.test(text)) {
						return;
					}
					
					var textKey = text.toLowerCase();
					if (!textMap[textKey]) {
						textMap[textKey] = {
							original: text,
							elements: []
						};
						uniqueTexts.push(text);
					}
					textMap[textKey].elements.push($el);
				}
			}
			
			var mainSelectors = 'article, main, .entry-content, .post-content, .content, .main-content, .site-content, .entry, .post';
			$(mainSelectors).each(function() {
				var $container = $(this);
				if ($container.length && $container.is(':visible')) {
					$container.find('*').each(function() {
						var $el = $(this);
						if ($el.is(excludeSelectors) || $el.parents(excludeSelectors).length > 0) {
							return;
						}
						var hasTextChildren = false;
						$el.children().each(function() {
							var $child = $(this);
							if (!$child.is(excludeSelectors) && $child.text().trim().length > 0) {
								hasTextChildren = true;
								return false;
							}
						});
						
						if (!hasTextChildren || $el.is('h1, h2, h3, h4, h5, h6, p, li, td, th, label, blockquote, cite, figcaption, dt, dd')) {
							collectTextFromElement($el, true);
						}
					});
				}
			});
			
			var otherSelectors = 'header, footer, nav, aside, .widget, .sidebar';
			$(otherSelectors).each(function() {
				var $container = $(this);
				if ($container.length && $container.is(':visible')) {
					$container.find('h1, h2, h3, h4, h5, h6, p, li, td, th, span, div, a, label, button, strong, em, b, i').each(function() {
						collectTextFromElement($(this), true);
					});
				}
			});
			
			$('body > h1, body > h2, body > h3, body > h4, body > h5, body > h6, body > p, body > div, body > span, body > a, body > button').each(function() {
				var $el = $(this);
				if (!$el.closest('article, main, header, footer, nav, aside').length) {
					collectTextFromElement($el, true);
				}
			});
			
			if (uniqueTexts.length === 0) {
				hideLoadingIndicator();
				return;
			}
			
			var batches = [];
			var batchSize = 100;
			for (var i = 0; i < uniqueTexts.length; i += batchSize) {
				batches.push(uniqueTexts.slice(i, i + batchSize));
			}
			
			var cacheKey = 'ducky_translations_' + targetLang + '_' + (typeof duckyTranslator.primaryLanguage !== 'undefined' ? duckyTranslator.primaryLanguage : 'en');
			var cachedTranslations = {};
			try {
				var cached = localStorage.getItem(cacheKey);
				if (cached) {
					cachedTranslations = JSON.parse(cached);
				}
			} catch(e) {
			}
			
			var textsToTranslate = [];
			var cachedResults = {};
			uniqueTexts.forEach(function(text) {
				var textKey = text.toLowerCase();
				var cacheItemKey = textKey + '_' + targetLang;
				if (cachedTranslations[cacheItemKey]) {
					cachedResults[textKey] = cachedTranslations[cacheItemKey];
				} else {
					textsToTranslate.push(text);
				}
			});
			
			if (textsToTranslate.length === 0) {
				applyTranslations(cachedResults, textMap, targetLang);
				hideLoadingIndicator();
				return;
			}
			
			var batches = [];
			var batchSize = 100;
			for (var i = 0; i < textsToTranslate.length; i += batchSize) {
				batches.push(textsToTranslate.slice(i, i + batchSize));
			}
			
			var batchIndex = 0;
			var allTranslations = Object.assign({}, cachedResults);
			var newTranslations = {};
			
			function processBatch() {
				if (batchIndex >= batches.length) {
					try {
						Object.keys(newTranslations).forEach(function(textKey) {
							var cacheItemKey = textKey + '_' + targetLang;
							cachedTranslations[cacheItemKey] = newTranslations[textKey];
						});
						localStorage.setItem(cacheKey, JSON.stringify(cachedTranslations));
					} catch(e) {
					}
					
					applyTranslations(allTranslations, textMap, targetLang);
					hideLoadingIndicator();
					return;
				}
				
				var batch = batches[batchIndex];
				
				var ajaxData = {
					action: 'ducky_translate_batch',
					nonce: duckyTranslator.nonce,
					target_lang: targetLang,
					source_lang: (typeof duckyTranslator.primaryLanguage !== 'undefined') ? duckyTranslator.primaryLanguage : 'auto'
				};
				
				batch.forEach(function(text, index) {
					ajaxData['texts[' + index + ']'] = text;
				});
				
				$.ajax({
					url: duckyTranslator.ajaxUrl,
					type: 'POST',
					data: ajaxData,
					success: function(response) {
						if (response.success && response.data.translated_texts) {
							var translatedTexts = response.data.translated_texts;
							batch.forEach(function(original, index) {
								if (translatedTexts[index]) {
									var textKey = original.toLowerCase();
									allTranslations[textKey] = translatedTexts[index];
									newTranslations[textKey] = translatedTexts[index];
								}
							});
						} else {
							if (response.data && response.data.message) {
								alert('Translation error: ' + response.data.message);
							}
						}
						batchIndex++;
						processBatch();
					},
					error: function(xhr, status, error) {
						batchIndex++;
						processBatch();
					}
				});
			}
			
			processBatch();
		}
		
		function applyTranslations(translationMap, textMap, targetLang) {
			for (var textKey in textMap) {
				if (textMap.hasOwnProperty(textKey) && translationMap[textKey]) {
					var textData = textMap[textKey];
					var translated = translationMap[textKey];
					var original = textData.original;
					
					textData.elements.forEach(function($el) {
						if ($el.data('ducky-translated') === 'true') {
							return;
						}
						
						var currentText = $el.text().trim();
						
						var replaced = false;
						$el.contents().each(function() {
							if (this.nodeType === 3) {
								var nodeText = $(this).text().trim();
								if (nodeText && nodeText.toLowerCase() === original.toLowerCase()) {
									$(this).replaceWith(translated);
									replaced = true;
								} else if (nodeText && original.toLowerCase().indexOf(nodeText.toLowerCase()) !== -1 && nodeText.length >= original.length * 0.8) {
									$(this).replaceWith(translated);
									replaced = true;
								}
							}
						});
						
						if (!replaced && currentText.toLowerCase() === original.toLowerCase()) {
							var hasTextChildren = false;
							$el.children().each(function() {
								if ($(this).text().trim().length > 0) {
									hasTextChildren = true;
									return false;
								}
							});
							
							if (!hasTextChildren) {
								$el.contents().filter(function() {
									return this.nodeType === 3;
								}).each(function() {
									$(this).replaceWith(translated);
								});
								replaced = true;
							}
						}
						
						if (replaced) {
							$el.attr('data-ducky-translated', 'true');
							$el.attr('data-ducky-original', original);
							$el.attr('data-ducky-lang', targetLang);
						}
					});
				}
			}
			
			$('body').data('ducky-current-lang', targetLang);
		}
		
		function showLoadingIndicator() {
			if ($('#ducky-translator-loading').length === 0) {
				$('body').append('<div id="ducky-translator-loading" style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(0,0,0,0.8); color: white; padding: 20px 40px; border-radius: 8px; z-index: 99999; font-size: 16px;">Translating...</div>');
			}
		}
		
		function hideLoadingIndicator() {
			$('#ducky-translator-loading').fadeOut(300, function() {
				$(this).remove();
			});
		}
		
		if (typeof duckyTranslator !== 'undefined' && duckyTranslator.currentLanguage) {
			var currentLang = duckyTranslator.currentLanguage;
			var primaryLang = (typeof duckyTranslator !== 'undefined' && duckyTranslator.primaryLanguage) ? duckyTranslator.primaryLanguage : 'en';
			var $currentItem = $('.ducky-lang-item[data-lang="' + currentLang + '"]');
			if ($currentItem.length) {
				$currentItem.addClass('active');
			}
			
			var bodyLang = $('body').data('ducky-current-lang');
			if (!bodyLang || bodyLang !== currentLang) {
				if (currentLang !== primaryLang) {
					if ($('[data-ducky-translated="true"]').length > 0) {
						restoreOriginalContentForTranslation(function() {
							translatePageContent(currentLang);
						});
					} else {
						translatePageContent(currentLang);
					}
				}
			}
		}
		
	});
	
})(jQuery);
