(function ($) {
	'use strict';

	function escapeHtml(text) {
		var div = document.createElement('div');
		div.appendChild(document.createTextNode(String(text)));
		return div.innerHTML;
	}

	function summaryHtml(attachment) {
		if (!attachment || !attachment.url) {
			return escapeHtml('No file selected.');
		}
		var label =
			attachment.filename ||
			attachment.title ||
			attachment.url.split('/').pop();
		return (
			'<a href="' +
			escapeHtml(attachment.url) +
			'" target="_blank" rel="noopener noreferrer">' +
			escapeHtml(label) +
			'</a>'
		);
	}

	$(function () {
		var $input = $('#wpsmart_document_attachment_id');
		var $sum = $('#wpsmart_document_file_summary');
		if (!$input.length) {
			return;
		}

		$('#wpsmart_document_pick_file').on('click', function (e) {
			e.preventDefault();
			var frame = wp.media({
				title: 'Choose document file',
				button: { text: 'Use this file' },
				multiple: false,
			});

			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				$input.val(att.id ? String(att.id) : '0');
				$sum.html(summaryHtml(att));
			});

			frame.open();
		});

		$('#wpsmart_document_clear_file').on('click', function (e) {
			e.preventDefault();
			$input.val('0');
			$sum.text('No file selected.');
		});
	});
})(jQuery);
