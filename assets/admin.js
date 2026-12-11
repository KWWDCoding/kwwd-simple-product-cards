jQuery(function ($) {
	'use strict';

	// -----------------------------------------------------------------------
	// Media pickers (product image and platform logo)
	// These are initialised first and are completely independent of the
	// colour picker, so a colour-picker failure can never stop them working.
	// -----------------------------------------------------------------------
	var mediaFrames = {};

	function showMediaError($button) {
		if ($button.next('.spc-media-error').length) {
			return;
		}
		$button.after(
			$('<p class="spc-media-error"></p>')
				.css({ color: '#b32d2e', margin: '0.5em 0 0' })
				.text('The media library could not load. Please check the browser console for errors.')
		);
	}

	function initMediaPicker(buttonId, inputId, previewId, removeId, title, buttonText) {
		var $button = $(buttonId);

		if (!$button.length) {
			return;
		}

		$button.on('click', function (e) {
			e.preventDefault();

			if (typeof window.wp === 'undefined' || typeof wp.media !== 'function') {
				showMediaError($button);
				if (window.console && console.error) {
					console.error('Simple Product Cards: wp.media is not available.');
				}
				return;
			}

			if (!mediaFrames[buttonId]) {
				var frame = wp.media({
					title: title,
					button: { text: buttonText },
					multiple: false,
					library: { type: 'image' }
				});

				// wp.media() returns undefined when the media views are missing.
				if (!frame) {
					showMediaError($button);
					if (window.console && console.error) {
						console.error('Simple Product Cards: wp.media() did not return a media frame.');
					}
					return;
				}

				mediaFrames[buttonId] = frame;

				frame.on('select', function () {
					var selection = frame.state().get('selection');

					if (!selection || !selection.first()) {
						return;
					}

					var a = selection.first().toJSON();
					var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;

					$(inputId).val(a.id);
					$(previewId).empty().append(
						$('<img>').attr('src', url).css({ 'max-width': '200px', height: 'auto' })
					);
					$(removeId).show();
				});
			}

			mediaFrames[buttonId].open();
		});

		$(removeId).on('click', function (e) {
			e.preventDefault();
			$(inputId).val('');
			$(previewId).empty();
			$(this).hide();
		});
	}

	initMediaPicker('#spc-select-image', '#spc_image_id', '#spc-image-preview', '#spc-remove-image', 'Choose product image', 'Use this image');
	initMediaPicker('#spc-platform-select-logo', '#spc_platform_logo_id', '#spc-platform-logo-preview', '#spc-platform-remove-logo', 'Choose platform logo', 'Use this logo');

	// -----------------------------------------------------------------------
	// Colour pickers (settings page and card editor)
	// Guarded so an unavailable/broken colour picker does not break the page.
	// -----------------------------------------------------------------------
	var $colorFields = $('.spc-color-field');

	if ($colorFields.length && typeof $.fn.wpColorPicker === 'function') {
		try {
			$colorFields.wpColorPicker();
		} catch (err) {
			if (window.console && console.error) {
				console.error('Simple Product Cards: colour picker failed to initialise.', err);
			}
		}
	} else if ($colorFields.length && window.console && console.error) {
		console.error('Simple Product Cards: wpColorPicker is not available.');
	}

	// -----------------------------------------------------------------------
	// Disclosure override: show the text field only when "use default" is
	// unticked. Guarded because the fields only exist on the card editor.
	// -----------------------------------------------------------------------
	var $useDefault = $('#spc_disclosure_default');
	var $disclosureRow = $('.spc-disclosure-row');

	if ($useDefault.length && $disclosureRow.length) {
		var toggleDisclosure = function () {
			$disclosureRow.toggle(!$useDefault.prop('checked'));
		};

		$useDefault.on('change', toggleDisclosure);
		toggleDisclosure();
	}
});
