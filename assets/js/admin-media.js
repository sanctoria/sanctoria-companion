/**
 * Media library picker for admin screens (child theme screenshot, white label).
 */
(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var clear = event.target.closest('[data-sanctoria-media-clear]');
		if (clear) {
			event.preventDefault();
			var clearId = clear.getAttribute('data-sanctoria-media-clear');
			var clearPreview = document.getElementById(clear.getAttribute('data-sanctoria-preview'));
			var clearInput = document.getElementById(clearId);
			if (clearInput) {
				clearInput.value = '';
			}
			if (clearPreview) {
				clearPreview.removeAttribute('src');
				clearPreview.hidden = true;
			}
			return;
		}

		var button = event.target.closest('[data-sanctoria-media]');
		if (!button || !window.wp || !wp.media) {
			return;
		}
		event.preventDefault();

		var input = document.getElementById(button.getAttribute('data-sanctoria-media'));
		var preview = document.getElementById(button.getAttribute('data-sanctoria-preview'));
		var frame = wp.media({
			title: button.getAttribute('data-title') || '',
			multiple: false,
			library: { type: 'image' }
		});
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			if (input) {
				input.value = att.id;
			}
			if (preview) {
				preview.src = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
				preview.hidden = false;
			}
		});
		frame.open();
	});
})();
