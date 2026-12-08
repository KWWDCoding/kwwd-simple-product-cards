jQuery(function ($) {
	// Colour pickers (settings page and card editor)
	$('.spc-color-field').wpColorPicker();

	// Disclosure override: show the text field only when "use default" is unticked
	var $useDefault = $('#spc_disclosure_default');
	var $disclosureRow = $('.spc-disclosure-row');
	function toggleDisclosure() {
		$disclosureRow.toggle(!$useDefault.prop('checked'));
	}
	$useDefault.on('change', toggleDisclosure);
	toggleDisclosure();

	// Media uploader (card editor)
	var frame;

	$('#spc-select-image').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({
				title: 'Choose product image',
				button: { text: 'Use this image' },
				multiple: false,
				library: { type: 'image' }
			});
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
				$('#spc_image_id').val(a.id);
				$('#spc-image-preview').empty().append(
					$('<img>').attr('src', url).css({ 'max-width': '200px', height: 'auto' })
				);
				$('#spc-remove-image').show();
			});
		}
		frame.open();
	});

	$('#spc-remove-image').on('click', function (e) {
		e.preventDefault();
		$('#spc_image_id').val('');
		$('#spc-image-preview').empty();
		$(this).hide();
	});
});
