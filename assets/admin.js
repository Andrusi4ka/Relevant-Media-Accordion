/* Media Accordion: editor of a saved accordion. */
(function ($) {
	'use strict';

	var L = window.rmaAdmin || {};
	var $admin = $('[data-rma-admin]');
	var $rows = $admin.find('[data-rma-rows]');
	var seq = Date.now();

	/* ---------- Rows ---------- */

	function syncIconPanels($row) {
		var type = $row.find('[data-rma-icon-type]').val();
		$row.find('[data-rma-icon-panel]').each(function () {
			this.hidden = this.getAttribute('data-rma-icon-panel') !== type;
		});
	}

	function setOpen($row, open) {
		$row.toggleClass('is-open', open);
		$row.find('[data-rma-toggle]').attr('aria-expanded', open ? 'true' : 'false');
	}

	/* Give every field of a row a new array key, so a copy does not share names (and radio groups) with its source. */
	function rekey($row) {
		var key = 'n' + (seq++);
		$row.find('[name^="rma_items["]').each(function () {
			this.name = this.name.replace(/^rma_items\[[^\]]+\]/, 'rma_items[' + key + ']');
		});
	}

	function addRow(afterRow) {
		var html = $('#tmpl-rma-row').html().replace(/__i__/g, 'n' + (seq++));
		var $row = $($.parseHTML($.trim(html)));
		if (afterRow) {
			$row.insertAfter(afterRow);
		} else {
			$rows.append($row);
		}
		syncIconPanels($row);
		setOpen($row, true);
		$row.find('[data-rma-title-input]').trigger('focus');
		return $row;
	}

	$rows.find('[data-rma-row]').each(function () {
		var $row = $(this);
		syncIconPanels($row);
		// A row with no title yet (a new accordion) starts open.
		if (!$.trim($row.find('[data-rma-title-input]').val())) {
			setOpen($row, true);
		}
	});

	$admin.on('click', '[data-rma-add]', function () {
		addRow();
	});

	$admin.on('click', '[data-rma-toggle]', function () {
		var $row = $(this).closest('[data-rma-row]');
		setOpen($row, !$row.hasClass('is-open'));
	});

	$admin.on('input', '[data-rma-title-input]', function () {
		var value = $.trim(this.value);
		$(this).closest('[data-rma-row]').find('[data-rma-toggle]').text(value || L.newItem || 'New item');
	});

	$admin.on('change', '[data-rma-icon-type]', function () {
		syncIconPanels($(this).closest('[data-rma-row]'));
	});

	$admin.on('click', '[data-rma-duplicate]', function () {
		var $src = $(this).closest('[data-rma-row]');
		var $copy = $src.clone();
		// cloneNode does not keep the chosen option of a <select>.
		$copy.find('select').each(function (i) {
			this.value = $src.find('select').eq(i).val();
		});
		rekey($copy);
		$copy.insertAfter($src);
		setOpen($copy, true);
		syncIconPanels($copy);
	});

	$admin.on('click', '[data-rma-remove]', function () {
		if (!window.confirm(L.confirmDel || 'Remove this item?')) {
			return;
		}
		$(this).closest('[data-rma-row]').remove();
		if (!$rows.children().length) {
			addRow();
		}
	});

	$rows.sortable({
		handle: '.rma-handle',
		axis: 'y',
		placeholder: 'rma-row-placeholder',
		forcePlaceholderSize: true,
		tolerance: 'pointer'
	});

	/* ---------- Media library ---------- */

	$admin.on('click', '[data-rma-media-choose]', function (e) {
		e.preventDefault();
		var $field = $(this).closest('[data-rma-media]');
		var kind = $field.attr('data-rma-media');
		var frame = wp.media({
			title: L.chooseImage || 'Choose image',
			button: { text: L.useImage || 'Use this image' },
			library: { type: 'image' },
			multiple: false
		});
		frame.on('open', function () {
			var id = $field.find('[data-rma-media-id]').val();
			if (id) {
				var att = wp.media.attachment(id);
				att.fetch();
				frame.state().get('selection').add(att);
			}
		});
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			var sizes = att.sizes || {};
			var src = (kind === 'image' ? (sizes.medium_large || sizes.large || sizes.full) : (sizes.thumbnail || sizes.full)) || {};
			$field.find('[data-rma-media-id]').val(att.id);
			$field.find('.rma-media-preview img').remove();
			$('<img alt="">').attr('src', src.url || att.url).prependTo($field.find('.rma-media-preview'));
			$field.addClass('has-image');
		});
		frame.open();
	});

	$admin.on('click', '[data-rma-media-remove]', function () {
		var $field = $(this).closest('[data-rma-media]');
		$field.find('[data-rma-media-id]').val('');
		$field.find('.rma-media-preview img').remove();
		$field.removeClass('has-image');
	});

	/* ---------- Settings and embed ---------- */

	$('.rma-color').wpColorPicker();

	$(document).on('click', '[data-rma-copy]', function () {
		var $btn = $(this);
		var input = $btn.siblings('input')[0];
		var done = function () {
			var label = $btn.text();
			$btn.text(L.copied || 'Copied');
			setTimeout(function () { $btn.text(label); }, 1400);
		};
		if (navigator.clipboard) {
			navigator.clipboard.writeText(input.value).then(done);
		} else {
			input.select();
			document.execCommand('copy');
			done();
		}
	});
})(jQuery);
