/**
 * APH Prism Highlighter: Quicktags ("Text" tab / plain-text editor) integration.
 * Adds an "APH Prism" button that opens the code dialog and inserts
 * <pre class="lang:xxx ...">escaped code</pre> at the cursor / over the selection.
 */
(function($) {
	$(document).ready(function(){
		var $overlay = $('#aphph-editor-overlay'),
			$wrap = $('#aphph-editor-wrap'),
			$code = $('#aphph-editor-code'),
			$otherOptions = $('#aphph-other-options'),
			$otherContainer = $('#aphph-other-options-container');

		// Dialog markup is only printed on screens that have an editor
		if (!$wrap.length || typeof QTags === 'undefined') {
			return;
		}

		if ($code.length && typeof tabOverride !== 'undefined') {
			tabOverride.set($code.get(0));
		}

		function collapseOtherOptions() {
			if (!$otherContainer.is(':hidden')) {
				$otherOptions.trigger('click');
			}
		}

		function closeDialog() {
			collapseOtherOptions();
			$overlay.hide();
			$wrap.hide();
		}

		function getDefaultLanguage() {
			try {
				var options = JSON.parse($.trim($('#aphph-json-user-options').text()));
				return options['default-lang'] || '';
			} catch (e) {
				return '';
			}
		}

		function resetDialog(selection) {
			var defaultLang = getDefaultLanguage();
			if (defaultLang) {
				$('#aphph-language').val(defaultLang);
			}
			$code.val(selection);
			$('#aphph-overr-showln').prop('checked', false);
			$('#aphph-opt-showln').val('false');
			$('#aphph-start-number').val('1');
			$('#aphph-highlight-lines').val('');
			$('#aphph-input-class-name').val('');
		}

		// Build the <pre> block from the dialog fields
		function buildBlock() {
			var classes = ['lang:' + $('#aphph-language').val()],
				highlightLines = $.trim($('#aphph-highlight-lines').val()).replace(/\s+/g, ''),
				className = $.trim($('#aphph-input-class-name').val()).replace(/\s+/g, ''),
				code = $.trim($code.val());

			if (highlightLines) {
				classes.push('mark:' + highlightLines);
			}

			if ($('#aphph-overr-showln').is(':checked')) {
				var showLineNumbers = $('#aphph-opt-showln').val() === 'true';
				classes.push('gutter:' + (showLineNumbers ? 'true' : 'false'));
				if (showLineNumbers) {
					classes.push('start:' + (parseInt($('#aphph-start-number').val(), 10) || 1));
				}
			}

			if (className) {
				classes.push('class:' + className);
			}

			// Escape &, < and > so the browser shows the code instead of parsing it
			var encoded = $('<div/>').text(code).html();

			return '<pre class="' + classes.join(' ') + '">' + encoded + '</pre>';
		}

		// Replace [start, end) of the textarea with content, keep the editor aware of the change
		function insertIntoCanvas(canvas, start, end, content) {
			canvas.focus();
			if (typeof canvas.setRangeText === 'function') {
				canvas.setRangeText(content, start, end, 'end');
			} else {
				var text = canvas.value;
				canvas.value = text.substr(0, start) + content + text.substr(end);
				canvas.selectionStart = canvas.selectionEnd = start + content.length;
			}
			// Let WordPress (autosave, word count, dirty-check) notice the change
			canvas.dispatchEvent(new Event('input', { bubbles: true }));
			canvas.dispatchEvent(new Event('change', { bubbles: true }));
		}

		$('#aphph-editor-title button, #aphph-cancel').on('click', closeDialog);

		$otherOptions.on('click', function(){
			var $icon = $(this).children('i');
			if ($icon.hasClass('aphph-icon-circle-down')) {
				$otherContainer.slideDown('fast');
				$icon.attr('class', 'aphph-icon-circle-up');
			} else {
				$otherContainer.slideUp('fast');
				$icon.attr('class', 'aphph-icon-circle-down');
			}
		});

		QTags.addButton('aphph_quicktag', 'APH Prism', function(btn, textarea, ed) {
			var canvas = ed.canvas,
				selStart = canvas.selectionStart,
				selEnd = canvas.selectionEnd,
				selection = canvas.value.substring(selStart, selEnd);

			resetDialog(selection);
			$overlay.show();
			$wrap.show();
			$code.focus();

			// The Insert button is shared with the TinyMCE integration: always replace
			// the handler (never add), so it fires exactly once and for the editor in use.
			$('#aphph-submit').off('click').on('click', function() {
				if (!$.trim($code.val())) {
					$code.focus();
					return;
				}
				insertIntoCanvas(canvas, selStart, selEnd, buildBlock());
				closeDialog();
			});
		});
	});
})(jQuery);
