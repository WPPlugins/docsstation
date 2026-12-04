jQuery(function ($) {
			$('.ds-sortable').sortable({
				placeholder: 'ds-sortable-placeholder',
				connectWith: '.ds-sortable',
				handle: '.ds-drag-handle',
				tolerance: 'pointer',
				start: function (e, ui) {
					ui.item.css('opacity', '.75');
				},
				stop: function (e, ui) {
					ui.item.css('opacity', '1');
					// Update hidden inputs order after drag
					$('.ds-sortable').each(function () {
						$(this).find('.ds-sortable-item').each(function () {
							var id = $(this).data('id');
							$(this).find('input[type=hidden]').val(id);
						});
					});
				}
			});
		});