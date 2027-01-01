/* Media Accordion: editor of a saved accordion.
   Items (with a WordPress editor for their text), the settings' menu of pages,
   and the color fields (Pickr, as in Relevant Slider). */
(function ($) {
	'use strict';

	var L = window.rmaAdmin || {};
	var $admin = $('[data-rma-admin]');
	var $rows = $admin.find('[data-rma-rows]');
	var seq = Date.now();

	/* =================================================================== Editors */

	// Asked each time: WordPress prints the editors' default settings in the footer, after this script.
	function canEdit() {
		return !!(window.wp && wp.editor && wp.editor.initialize && wp.editor.getDefaultSettings && window.tinymce);
	}
	var textColors = $.isArray(L.textColors) ? L.textColors : [];

	function editorSettings() {
		return {
			mediaButtons: false,
			quicktags: { buttons: 'strong,em,link,ul,ol,li,close' },
			tinymce: {
				toolbar1: 'formatselect,bold,italic,underline,forecolor,bullist,numlist,blockquote,link,unlink,removeformat',
				toolbar2: '',
				block_formats: 'Paragraph=p;Heading 4=h4;Heading 5=h5',
				wpautop: true,
				height: 180,
				content_style: 'body{margin:10px 12px!important;font:14px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;color:#1d2327}',
				textcolor_map: textColors,
				textcolor_cols: 8
			}
		};
	}

	function plainText(html) {
		// DOMParser, not a live element: markup in a title (an <img onerror>) never runs.
		var doc = new window.DOMParser().parseFromString(String(html || ''), 'text/html');
		return $.trim(doc.body ? doc.body.textContent : '');
	}

	function headTitle($row, html) {
		$row.find('[data-rma-toggle]').text(plainText(html) || L.newItem || 'New item');
	}

	function initEditors($row) {
		if (!canEdit()) {
			return;
		}
		$row.find('textarea[data-rma-editor]').each(function () {
			var id = this.id;
			if (!id || $row.find('#wp-' + id + '-wrap').length || (window.tinymce && tinymce.get(id))) {
				return;
			}
			wp.editor.initialize(id, editorSettings());
		});
	}

	/* Back to plain textareas (their content saved in them): before a row is dragged, copied or removed. */
	function removeEditors($row) {
		if (!canEdit()) {
			return;
		}
		$row.find('textarea[data-rma-editor]').each(function () {
			if (this.id && ($('#wp-' + this.id + '-wrap').length || (window.tinymce && tinymce.get(this.id)))) {
				wp.editor.remove(this.id);
			}
		});
	}

	$('#post').on('submit', function () {
		if (window.tinymce) {
			tinymce.triggerSave();
		}
	});

	/* =================================================================== Rows */

	function syncIconPanels($row) {
		var type = $row.find('[data-rma-icon-type] input:checked').val() || 'none';
		$row.find('[data-rma-icon-panel]').each(function () {
			this.hidden = this.getAttribute('data-rma-icon-panel') !== type;
		});
		var media = $row.find('[data-rma-media-type] input:checked').val() || 'image';
		$row.find('[data-rma-media-panel]').each(function () {
			this.hidden = this.getAttribute('data-rma-media-panel') !== media;
		});
	}

	/* The small picture in the row's head: the image chosen, or a sign for a shortcode. */
	function syncThumb($row) {
		var $thumb = $row.find('[data-rma-thumb]').empty();
		if ($row.find('[data-rma-media-type] input:checked').val() === 'shortcode') {
			$('<span class="dashicons dashicons-shortcode" aria-hidden="true"></span>').appendTo($thumb);
			return;
		}
		var src = $row.find('[data-rma-media="image"] .rma-media-preview img').attr('src');
		if (src) {
			$('<img alt="">').attr('src', src).appendTo($thumb);
		}
	}

	function setOpen($row, open) {
		$row.toggleClass('is-open', open);
		$row.find('[data-rma-toggle]').attr('aria-expanded', open ? 'true' : 'false');
		if (open) {
			initEditors($row);
		}
	}

	/* A copy gets a new array key in every name, and new ids, so it shares nothing with its source. */
	function rekey($row) {
		var key = 'n' + (seq++);
		$row.find('[name^="rma_items["]').each(function () {
			this.name = this.name.replace(/^rma_items\[[^\]]+\]/, 'rma_items[' + key + ']');
		});
		$row.find('textarea[data-rma-editor], [data-rma-title-input]').each(function () {
			var kind = this.hasAttribute('data-rma-title-input') ? 'title' : this.getAttribute('data-rma-editor');
			var oldId = this.id;
			this.id = 'rma-' + kind + '-' + key;
			$row.find('label[for="' + oldId + '"]').attr('for', this.id);
		});
	}

	function addRow() {
		var html = $('#tmpl-rma-row').html().replace(/__i__/g, 'n' + (seq++));
		var $row = $($.parseHTML($.trim(html)));
		$rows.append($row);
		syncIconPanels($row);
		setOpen($row, true);
		return $row;
	}

	$rows.find('[data-rma-row]').each(function () {
		var $row = $(this);
		syncIconPanels($row);
		// A row with no title yet (a new accordion) starts open; its editors start once the page has loaded.
		if (!plainText($row.find('[data-rma-title-input]').val())) {
			$row.addClass('is-open').find('[data-rma-toggle]').attr('aria-expanded', 'true');
		}
	});
	$(window).on('load', function () {
		$rows.children('.is-open').each(function () {
			initEditors($(this));
		});
	});

	$admin.on('click', '[data-rma-add]', function () {
		addRow();
	});

	$admin.on('click', '[data-rma-toggle]', function () {
		var $row = $(this).closest('[data-rma-row]');
		setOpen($row, !$row.hasClass('is-open'));
	});

	$admin.on('input', '[data-rma-title-input]', function () {
		headTitle($(this).closest('[data-rma-row]'), this.value);
	});

	$admin.on('change', '[data-rma-icon-type] input', function () {
		syncIconPanels($(this).closest('[data-rma-row]'));
	});

	$admin.on('change', '[data-rma-media-type] input', function () {
		var $row = $(this).closest('[data-rma-row]');
		syncIconPanels($row);
		syncThumb($row);
	});

	$admin.on('click', '[data-rma-duplicate]', function () {
		var $src = $(this).closest('[data-rma-row]');
		var wasOpen = $src.hasClass('is-open');
		removeEditors($src);
		var $copy = $src.clone();
		rekey($copy);
		$copy.insertAfter($src);
		syncIconPanels($copy);
		if (wasOpen) {
			initEditors($src);
		}
		setOpen($copy, true);
	});

	$admin.on('click', '[data-rma-remove]', function () {
		if (!window.confirm(L.confirmDel || 'Remove this item?')) {
			return;
		}
		var $row = $(this).closest('[data-rma-row]');
		removeEditors($row);
		$row.remove();
		if (!$rows.children().length) {
			addRow();
		}
	});

	// TinyMCE's frame does not survive being moved in the page: off while dragged, on again after.
	$rows.sortable({
		handle: '.rma-handle',
		axis: 'y',
		placeholder: 'rma-row-placeholder',
		tolerance: 'pointer',
		start: function (e, ui) {
			removeEditors(ui.item);
			ui.placeholder.height(Math.min(ui.item.outerHeight(), 120));
		},
		stop: function (e, ui) {
			if (ui.item.hasClass('is-open')) {
				initEditors(ui.item);
			}
		}
	});

	/* =================================================================== Media library */

	$(document).on('click', '[data-rma-media-choose]', function (e) {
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
			$field.find('[data-rma-media-id]').val(att.id).trigger('change');
			$field.find('.rma-media-preview img').remove();
			$('<img alt="">').attr('src', src.url || att.url).prependTo($field.find('.rma-media-preview'));
			$field.addClass('has-image');
			if (kind === 'image') {
				var thumb = (sizes.thumbnail || src || {}).url || att.url;
				$field.closest('[data-rma-row]').find('[data-rma-thumb]').html($('<img alt="">').attr('src', thumb));
			}
		});
		frame.open();
	});

	$(document).on('click', '[data-rma-media-remove]', function () {
		var $field = $(this).closest('[data-rma-media]');
		$field.find('[data-rma-media-id]').val('').trigger('change');
		$field.find('.rma-media-preview img').remove();
		$field.removeClass('has-image');
		if ($field.attr('data-rma-media') === 'image') {
			$field.closest('[data-rma-row]').find('[data-rma-thumb]').empty();
		}
	});

	/* =================================================================== Settings: menu of pages */

	var $settings = $('[data-rma-settings]');
	var pageKey = 'rmaSettingsPage';

	function showPage(key) {
		var $btn = $settings.find('[data-rma-page="' + key + '"]');
		if (!$btn.length) {
			return;
		}
		$settings.find('[data-rma-page]').attr('aria-current', 'false');
		$btn.attr('aria-current', 'true');
		$settings.find('[data-rma-pane]').each(function () {
			this.hidden = this.getAttribute('data-rma-pane') !== key;
		});
		closeColorPickers();
		try { window.localStorage.setItem(pageKey, key); } catch (e) {}
	}

	$settings.on('click', '[data-rma-page]', function () {
		showPage(this.getAttribute('data-rma-page'));
	});

	/* Tabs inside a page (Style: Items, Title, Text, Image, Button). */
	var tabKey = 'rmaSettingsTab';

	function showTab(key) {
		var $tab = $settings.find('[data-rma-tab="' + key + '"]');
		if (!$tab.length) {
			return false;
		}
		var $bar = $tab.closest('.rma-tabs');
		var $page = $bar.closest('.rma-page');
		$bar.find('[data-rma-tab]').attr({ 'aria-selected': 'false', tabindex: '-1' });
		$tab.attr('aria-selected', 'true').removeAttr('tabindex');
		$page.find('[data-rma-tab-panel]').each(function () {
			this.hidden = this.getAttribute('data-rma-tab-panel') !== key;
		});
		closeColorPickers();
		try { window.localStorage.setItem(tabKey, key); } catch (e) {}
		return true;
	}

	$settings.on('click', '[data-rma-tab]', function () {
		showTab(this.getAttribute('data-rma-tab'));
	});

	// Arrows, Home and End move along the tabs, as in any tab bar.
	$settings.on('keydown', '[data-rma-tab]', function (e) {
		var $tabs = $(this).closest('.rma-tabs').find('[data-rma-tab]');
		var i = $tabs.index(this);
		var next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: $tabs.length - 1 }[e.key];
		if (next === undefined) {
			return;
		}
		e.preventDefault();
		var tab = $tabs.get((next + $tabs.length) % $tabs.length);
		showTab(tab.getAttribute('data-rma-tab'));
		tab.focus();
	});

	/* A field shown only while others have some values (data-rma-show: { key: [values] }),
	   as Relevant Slider hides the shape of a Link button. */
	function settingValue(key) {
		var $f = $settings.find('[name="rma_settings[' + key + ']"]');
		if ($f.filter(':radio').length) {
			return $f.filter(':checked').val() || '';
		}
		return $f.last().val() || '';
	}
	function syncShown() {
		$settings.find('[data-rma-show]').each(function () {
			var rules = {};
			try { rules = JSON.parse(this.getAttribute('data-rma-show')) || {}; } catch (e) {}
			// A list of rules: any of them.
			var shown = (Array.isArray(rules) ? rules : [rules]).some(function (rule) {
				return Object.keys(rule).every(function (key) {
					return rule[key].indexOf(settingValue(key)) > -1;
				});
			});
			this.hidden = !shown;
		});
		// A block with no field left is not there.
		$settings.find('.rma-block').each(function () {
			var $fields = $(this).find('.rma-field');
			this.hidden = $fields.length > 0 && !$fields.filter(function () { return !this.hidden; }).length;
		});
	}
	$settings.on('change', 'input, select', syncShown);
	syncShown();

	/* =================================================================== Color fields */

	var COLOR = '[data-rma-color]';
	var pickerI18n = $.extend({}, L.colorPicker || {});
	var swatches = [];
	var swatchNames = [];
	($.isArray(L.palette) ? L.palette : []).forEach(function (entry) {
		if (entry && /^#[0-9a-f]{6}$/i.test(entry.color)) {
			swatches.push(entry.color.toLowerCase());
			swatchNames.push(String(entry.name || ''));
		}
	});

	// The eyedropper's icon, as Relevant Slider's.
	var EYEDROPPER = '<svg viewBox="314 314 380 380" aria-hidden="true" focusable="false" fill="currentColor">' +
		'<rect x="480.78" y="406.64" width="177.31" height="63.87" rx="31.93" ry="31.93" transform="translate(476.9 -274.19) rotate(45)"/>' +
		'<path fill="none" stroke="currentColor" stroke-linecap="round" stroke-miterlimit="10" stroke-width="20" d="M621.5,373.23c7.35-7.35,19.25-7.35,26.6,0"/>' +
		'<path d="M653.93,354.08c13.82,13.82,13.82,36.32,0,50.15l-194.31,194.31c-8.98,8.98-22.19,12.47-34.48,9.11l-11.21-3.06-57.7,57.7c-2.72,2.72-7.13,2.72-9.84,0-3.08-3.08-3.08-8.1,0-11.17l57.04-57.04-3.06-11.21c-3.37-12.29.13-25.5,9.11-34.48l194.31-194.31c13.82-13.82,36.32-13.82,50.15,0M668.07,339.94h0c-21.66-21.66-56.77-21.66-78.43,0l-194.31,194.31c-14.6,14.6-19.35,35.31-14.26,53.9l-48.82,48.82c-10.9,10.9-10.9,28.56,0,39.46h0c10.53,10.53,27.6,10.53,38.13,0l49.48-49.48c18.59,5.08,39.3.34,53.9-14.26l194.31-194.31c21.66-21.66,21.66-56.77,0-78.43h0Z"/>' +
		'</svg>';

	// "#rrggbb" / "#rgb" / "rgba(r,g,b,a)" as { hex, alpha 0–100 }; null for anything else.
	function parseColor(value) {
		value = String(value || '').replace(/\s+/g, '').toLowerCase();
		var m = /^rgba?\((\d{1,3}),(\d{1,3}),(\d{1,3})(?:,(\d*\.?\d+))?\)$/.exec(value);
		if (m) {
			return {
				hex: '#' + [m[1], m[2], m[3]].map(function (c) {
					return ('0' + Math.min(255, parseInt(c, 10)).toString(16)).slice(-2);
				}).join(''),
				alpha: m[4] === undefined ? 100 : Math.round(Math.min(1, parseFloat(m[4])) * 100)
			};
		}
		if (/^#[0-9a-f]{3}$/.test(value)) {
			value = '#' + value[1] + value[1] + value[2] + value[2] + value[3] + value[3];
		}
		return /^#[0-9a-f]{6}$/.test(value) ? { hex: value, alpha: 100 } : null;
	}

	function colorValue(hex, alpha) {
		if (alpha >= 100) {
			return hex;
		}
		return 'rgba(' + [1, 3, 5].map(function (i) {
			return parseInt(hex.substr(i, 2), 16);
		}).join(',') + ',' + (alpha / 100) + ')';
	}

	function nameOf(hex) {
		var i = swatches.indexOf(hex);
		return i > -1 ? swatchNames[i] : '';
	}

	function colorText(color) {
		var text = color.alpha < 100 ? color.hex.toUpperCase() + ' · ' + color.alpha + '%' : color.hex.toUpperCase();
		var name = nameOf(color.hex);
		return name ? text + ' · ' + name : text;
	}

	// 82% of the color, 18% black: the hover the front end makes (frontend.css, color-mix).
	function darker(c) {
		var hex = '#' + [1, 3, 5].map(function (i) {
			return ('0' + Math.round(parseInt(c.hex.substr(i, 2), 16) * 0.82).toString(16)).slice(-2);
		}).join('');
		return { hex: hex, alpha: c.alpha };
	}

	// The color a settings field has on the site: its own, else what the front end falls back to.
	function effective(key) {
		var $pick = $(COLOR + '[data-rma-key="' + key + '"]');
		var own = parseColor($pick.find('.rma-color-pick__value').val());
		return own || fallback(key, $pick);
	}

	function fallback(key, $pick) {
		var style = $('input[name="rma_settings[button_style]"]:checked').val() || 'flat';
		var white = { hex: '#ffffff', alpha: 100 };
		// Cover: white over the image.
		if (('title_color' === key || 'text_color' === key) && 'cover' === $('input[name="rma_settings[layout]"]:checked').val()) {
			return white;
		}
		switch (key) {
			case 'title_color_hover':
				return effective('title_color');
			case 'item_border':
				return effective('border_color');
			case 'item_bg':
				// 6% of the accent over a light grey, as frontend.css mixes it.
				var acc = effective('accent_color') || { hex: '#0ebac5', alpha: 100 };
				return { hex: '#' + [1, 3, 5].map(function (i) {
					var base = parseInt('f5f6f7'.substr(i - 1, 2), 16);
					return ('0' + Math.round(parseInt(acc.hex.substr(i, 2), 16) * 0.06 + base * 0.94).toString(16)).slice(-2);
				}).join(''), alpha: 100 };
			case 'item_bg_open':
				return white;
			case 'button_color':
				return effective('accent_color');
			case 'button_color_hover':
				return darker(effective('button_color'));
			case 'button_text_color':
				return 'link' === style ? effective('title_color') : ('bordered' === style ? effective('button_color') : white);
			case 'button_text_color_hover':
				if ('bordered' === style) {
					return white;
				}
				return 'link' === style ? effective('button_color_hover') : effective('button_text_color');
		}
		return parseColor(($pick || $()).attr('data-theme-color'));
	}

	// The swatch shows the color the site uses. Empty field: that default, marked "default";
	// with no known default, the swatch is struck through.
	function paint($pick) {
		var color = parseColor($pick.find('.rma-color-pick__value').val());
		var shown = color || fallback($pick.attr('data-rma-key') || '', $pick);
		$pick.toggleClass('is-theme', !color).toggleClass('is-unknown', !shown);
		$pick.find('.rma-color-pick__chip').css('box-shadow', shown ? 'inset 0 0 0 60px ' + colorValue(shown.hex, shown.alpha) : '');
		var text = L.themeColor || 'Theme color';
		if (shown) {
			text = color ? colorText(color) : (shown.alpha < 100 ? shown.hex.toUpperCase() + ' · ' + shown.alpha + '%' : shown.hex.toUpperCase()) + ' · ' + (L.byDefault || 'default');
		}
		$pick.find('.rma-color-pick__text').text(text);
	}

	// Defaults follow other settings (accent, button style): repaint the settings' pickers.
	function paintSettings() {
		$(COLOR + '[data-rma-key]').each(function () {
			if ($(this).attr('data-rma-key')) {
				paint($(this));
			}
		});
	}
	$(document).on('change', '.rma-color-pick__value, input[name="rma_settings[button_style]"]', paintSettings);

	function setValue($pick, value) {
		var $input = $pick.find('.rma-color-pick__value');
		if ($input.val() !== value) {
			$input.val(value).trigger('change');
		}
		paint($pick);
	}

	// What the picker shows while the field follows the theme.
	function shownColor($pick) {
		return parseColor($pick.find('.rma-color-pick__value').val()) || fallback($pick.attr('data-rma-key') || '', $pick) || { hex: '#000000', alpha: 100 };
	}

	function pickrShow($pick) {
		var pickr = $pick.data('pickr');
		if (!pickr || !$pick.data('pickrReady')) {
			return;
		}
		var c = shownColor($pick);
		var shown = pickr.getColorRepresentation() || 'HEXA';
		$pick.data('pickrSync', true);
		pickr.setColor(colorValue(c.hex, c.alpha), true);
		pickr.setColorRepresentation(shown);
		$pick.data('pickrSync', false);
	}

	function closeColorPickers() {
		$(COLOR).each(function () {
			var pickr = $(this).data('pickr');
			if (pickr) {
				pickr.hide();
			}
		});
	}

	function makePickr($pick) {
		var button = $pick.find('.rma-color-pick__swatch')[0];
		var c = shownColor($pick);
		var pickr = window.Pickr.create({
			el: button,
			useAsButton: true,
			theme: 'classic',
			appClass: 'rma-pcr',
			position: 'bottom-start',
			default: colorValue(c.hex, c.alpha),
			defaultRepresentation: 'HEXA',
			swatches: swatches,
			i18n: pickerI18n,
			components: {
				preview: false,
				opacity: true,
				hue: true,
				interaction: { hex: true, rgba: true, hsla: true, input: true, cancel: true }
			}
		});
		$pick.data('pickr', pickr);

		pickr.on('init', function (instance) {
			var $app = $(instance.getRoot().app);
			$app.find('.pcr-swatches > button').each(function (i) {
				if (swatchNames[i]) {
					this.setAttribute('title', swatchNames[i]);
					this.setAttribute('aria-label', swatchNames[i]);
				}
			});
			// "Default": back to the default color (an empty value).
			$('<input type="button" class="pcr-clear rma-pcr__default">')
				.val(pickerI18n['default'] || 'Default')
				.attr('aria-label', pickerI18n.defaultLabel || '')
				.appendTo($app.find('.pcr-interaction'))
				.on('click', function () {
					setValue($pick, '');
					pickrShow($pick);
				});
			// The eyedropper, where the browser has one (Chrome, Edge, Opera).
			if (window.EyeDropper) {
				var label = pickerI18n.eyedropper || 'Pick a color from the screen';
				var $drop = $('<button type="button" class="rma-pcr__dropper"></button>')
					.attr({ title: label, 'aria-label': label })
					.html(EYEDROPPER)
					.on('click', function () {
						new window.EyeDropper().open().then(function (picked) {
							var color = parseColor(String(picked && picked.sRGBHex || ''));
							if (color) {
								var keep = parseColor($pick.find('.rma-color-pick__value').val());
								setValue($pick, colorValue(color.hex, keep ? keep.alpha : 100));
								pickrShow($pick);
							}
						}).catch(function () {});
					});
				$app.find('.pcr-result').after($drop, '<span class="rma-pcr__break"></span>');
			}
			$pick.data('pickrReady', true);
			instance.show();
		});

		pickr.on('show', function () {
			$pick.data('opened', $pick.find('.rma-color-pick__value').val());
			pickrShow($pick);
			button.setAttribute('aria-expanded', 'true');
		});
		pickr.on('hide', function () {
			button.setAttribute('aria-expanded', 'false');
		});
		pickr.on('change', function (color) {
			if (!color || $pick.data('pickrSync')) {
				return;
			}
			var rgba = color.toRGBA();
			var hex = '#' + [0, 1, 2].map(function (i) {
				return ('0' + Math.max(0, Math.min(255, Math.round(rgba[i]))).toString(16)).slice(-2);
			}).join('');
			setValue($pick, colorValue(hex, Math.max(0, Math.min(100, Math.round(rgba[3] * 100)))));
		});
		// Cancel: the color the field had when the picker opened.
		pickr.on('cancel', function (instance) {
			setValue($pick, $pick.data('opened') || '');
			pickrShow($pick);
			instance.hide();
		});
	}

	$(COLOR).each(function () {
		paint($(this));
	});

	$(document).on('click', '.rma-color-pick__swatch', function () {
		var $pick = $(this).closest(COLOR);
		if (!$pick.data('pickr') && window.Pickr) {
			makePickr($pick);
		}
	});

	// The page that was open last time (after the color helpers exist: showPage closes pickers).
	try {
		var last = window.localStorage.getItem(pageKey);
		// Image and Button were pages before; now they are tabs of Style.
		if ('image' === last || 'button' === last) {
			window.localStorage.setItem(tabKey, last);
			last = 'style';
		}
		if (last) {
			showPage(last);
		}
		var lastTab = window.localStorage.getItem(tabKey);
		if (lastTab) {
			showTab(lastTab);
		}
	} catch (e) {}

	/* =================================================================== Shortcode box */

	$(document).on('click', '[data-rma-copy]', function () {
		var $btn = $(this);
		var input = $btn.siblings('input')[0];
		var html = $btn.html();
		var done = function () {
			$btn.text(L.copied || 'Copied');
			setTimeout(function () { $btn.html(html); }, 1400);
		};
		if (navigator.clipboard) {
			navigator.clipboard.writeText(input.value).then(done);
		} else {
			input.select();
			document.execCommand('copy');
			done();
		}
	});
	/* ---------- Layout preview: a sketch of the accordion, no real images or text ---------- */

	var $preview = $('[data-rma-preview]');
	var $canvas = $preview.find('[data-rma-preview-canvas]');
	var device = 'desktop';
	var openSet = null; // indexes of open items in the sketch; null: as the settings start it

	function setting(key) {
		var $f = $('[name="rma_settings[' + key + ']"]');
		if ($f.is(':radio')) {
			return $f.filter(':checked').val() || '';
		}
		if ($f.filter(':checkbox').length) {
			return $f.filter(':checkbox').is(':checked') ? 'yes' : '';
		}
		return $f.last().val() || '';
	}

	function css(c) {
		return c ? colorValue(c.hex, c.alpha) : '';
	}

	// What each item has: a button (a link), an icon, an image.
	function sketchItems() {
		var items = [];
		$rows.children('[data-rma-row]').each(function () {
			var $r = $(this);
			var field = function (k) {
				return $r.find('[name$="[' + k + ']"]');
			};
			var iconType = field('icon_type').filter(':checked').val() || 'none';
			items.push({
				text: $.trim((field('text').val() || '').replace(/<[^>]*>|&nbsp;/g, '')) !== '',
				button: $.trim(field('btn_url').val() || '') !== '',
				icon: 'none' !== iconType && (iconType !== 'image' || field('icon_image').val()),
				image: field('media_type').filter(':checked').val() === 'shortcode' ? ($.trim(field('shortcode').val() || '') !== '' && 'shortcode') : !!field('image').val()
			});
		});
		return items;
	}

	function len(value, fallback, scale) {
		var m = /^(-?\d*\.?\d+)(px|rem|em)?$/.exec($.trim(value || ''));
		if (!m) {
			return fallback;
		}
		var px = parseFloat(m[1]) * (m[2] === 'rem' || m[2] === 'em' ? 16 : 1);
		return Math.round(px * scale) + 'px';
	}

	function bars(n, cls) {
		var html = '';
		for (var i = 0; i < n; i++) {
			html += '<span class="rma-pv-line ' + (cls || '') + '"></span>';
		}
		return html;
	}

	function buttonSketch() {
		var style = setting('button_style') || 'flat';
		var shape = setting('button_shape') || 'rectangle';
		var size = setting('button_size') || 'default';
		var iconType = setting('button_icon_type') || 'none';
		var side = setting('button_icon_side') || 'right';
		var bg = css(effective('button_color'));
		var fg = css(effective('button_text_color'));
		var icon = 'none' === iconType ? '' : '<span class="rma-pv-btn__icon"></span>';
		var cls = 'rma-pv-btn rma-pv-btn--' + style + ' rma-pv-btn--' + size + ('link' === style ? '' : ' rma-pv-btn--' + shape);
		return '<span class="' + cls + '" style="--pv-btn:' + bg + ';--pv-btn-text:' + fg + '">'
			+ ('left' === side ? icon : '') + '<span class="rma-pv-btn__text"></span>' + ('right' === side ? icon : '') + '</span>';
	}

	function imageSketch(has, ratio, radius, height) {
		var style = 'border-radius:' + radius + ';' + (height ? 'height:' + height + ';' : 'aspect-ratio:' + ratio + ';');
		return '<div class="rma-pv-image' + (has ? '' : ' is-empty') + '" style="' + style + '">'
			+ (has ? '<svg viewBox="0 0 24 24" aria-hidden="true">' + (has === 'shortcode' ? '<path d="M8 4H4v16h4M16 4h4v16h-4M14 8l-4 8" />' : '<path d="M3 18l5-6 4 4 3-3 6 5" /><circle cx="16" cy="8" r="2" />') + '</svg>' : '') + '</div>';
	}

	function renderPreview() {
		if (!$canvas.length) {
			return;
		}
		var items = sketchItems();
		if (!items.length) {
			items = [0, 1, 2].map(function () {
				return { text: true, button: true, icon: false, image: true };
			});
		}
		if (openSet === null) {
			openSet = 'yes' === setting('open_first') ? [0] : [];
		}
		openSet = openSet.filter(function (i) {
			return i < items.length;
		});

		var phone = 'mobile' === device;
		var layout = setting('layout') || 'accordion';
		if ('accordion' !== layout) {
			// One item always shows.
			openSet = [openSet.length ? openSet[openSet.length - 1] : 0];
		}
		// A device's value, else the next larger one's.
		var own = function (key) {
			var chain = phone ? ['_mobile', '_tablet', ''] : ('tablet' === device ? ['_tablet', ''] : ['']);
			for (var c = 0; c < chain.length; c++) {
				var v = setting(key + chain[c]);
				if (v) {
					return v;
				}
			}
			return '';
		};
		var aspect = /^\s*(\d*\.?\d+)\s*(?:[\/:]\s*(\d*\.?\d+))?\s*$/.exec(own('image_aspect'));
		var ratio = aspect && parseFloat(aspect[1]) > 0 && (!aspect[2] || parseFloat(aspect[2]) > 0) ? aspect[1] + ' / ' + (aspect[2] || 1) : '4 / 3';
		var radius = len(own('image_radius'), '6px', 0.5);
		// Size "Custom": a height (half, as the sketch) instead of the ratio.
		var height = 'custom' === setting('image_frame') ? len(own('image_height'), '200px', 0.5) : '';
		var last = openSet.length ? openSet[openSet.length - 1] : -1;
		var shownImage = last > -1 ? items[last].image : false;

		var list = '';
		items.forEach(function (it, i) {
			var open = openSet.indexOf(i) > -1;
			var body = '';
			if (open) {
				if (phone && 'inside' === setting('mobile_image')) {
					body += imageSketch(it.image, ratio, radius, height);
				}
				body += bars(3, 'rma-pv-line--text') + (it.button ? buttonSketch() : '');
			} else if (it.text && 'text' === setting('closed_show')) {
				body = bars(parseInt(own('closed_lines'), 10) || 2, 'rma-pv-line--text');
			}
			list += '<div class="rma-pv-item' + (open ? ' is-open' : '') + (it.icon ? ' has-icon' : '') + '">'
				+ '<button type="button" class="rma-pv-head" data-rma-pv-item="' + i + '" aria-expanded="' + (open ? 'true' : 'false') + '">'
				+ (it.icon ? '<span class="rma-pv-icon"></span>' : '')
				+ '<span class="rma-pv-line rma-pv-line--title" style="width:' + (46 + (i * 17) % 30) + '%"></span>'
				+ ('yes' === setting('show_sign') ? '<span class="rma-pv-sign"></span>' : '') + '</button>'
				+ (body ? '<div class="rma-pv-body">' + body + '</div>' : '') + '</div>';
		});

		var tablet = 'tablet' === device;
		if ('accordion' !== layout) {
			var on = openSet[0];
			var cells = items.map(function (it, i) {
				var text = '<div class="rma-pv-body">' + (it.text ? bars(2, 'rma-pv-line--text') : '') + (it.button ? buttonSketch() : '') + '</div>';
				var half = Math.ceil(items.length / 2);
				return '<div class="rma-pv-item' + (i === on ? ' is-open' : '') + (i < half ? ' is-left' : '') + '" style="--r:' + (i % half + 1) + ';--c:' + (i < half ? 1 : 3) + '">'
					+ '<button type="button" class="rma-pv-head" data-rma-pv-item="' + i + '" aria-pressed="' + (i === on ? 'true' : 'false') + '">'
					+ (it.icon ? '<span class="rma-pv-icon"></span>' : '')
					+ '<span class="rma-pv-line rma-pv-line--title" style="width:' + (46 + (i * 17) % 30) + '%"></span></button>'
					+ ('cover' === layout ? '' : text) + '</div>' + ('cover' === layout && i === on ? '<div class="rma-pv-shown">' + text + '</div>' : '');
			}).join('');
			var own4 = aspect ? ratio : (phone ? '4 / 3' : ('split' === layout ? '5 / 6' : '21 / 9'));
			$canvas.html('<div class="rma-pv rma-pv--' + layout + (phone ? ' is-phone' : '') + (tablet ? ' is-tablet' : '') + '" style="--pv-gap:' + len((tablet && setting('gap_tablet')) || setting('gap'), 'split' === layout ? '28px' : '12px', 0.5) + ';--pv-rows:' + Math.ceil(items.length / 2)
				+ ';--pv-accent:' + css(effective('accent_color')) + ';--pv-title:' + css(effective('title_color')) + ';--pv-text:' + css(effective('text_color'))
				+ ';--pv-border:' + css(effective('border_color')) + ';--pv-shade:' + css(effective('overlay_color')) + ';--pv-radius:' + ('cover' === layout ? len(own('image_radius'), '0px', 0.5) : radius) + '">'
				+ '<div class="rma-pv-media">' + imageSketch(items[on].image, own4, radius, height) + '</div>'
				+ '<div class="rma-pv-list">' + cells + '</div></div>');
			return;
		}
		var pick = function (key) {
			return (tablet && setting(key + '_tablet')) || setting(key);
		};
		var listWidth = (parseInt(pick('list_width'), 10) || 50) + '%';
		var gap = len(pick('gap'), tablet ? '16px' : '28px', 0.5);
		var itemStyle = setting('item_style') || 'lines';
		var html = '<div class="rma-pv rma-pv--' + itemStyle + (phone ? ' is-phone' : '') + (tablet ? ' is-tablet' : '') + ('left' === pick('image_position') ? ' is-image-left' : '') + '"'
			+ ' style="--pv-list:' + listWidth + ';--pv-gap:' + gap
			+ ';--pv-accent:' + css(effective('accent_color')) + ';--pv-title:' + css(effective('title_color'))
			+ ';--pv-text:' + css(effective('text_color')) + ';--pv-border:' + css(effective('border_color'))
			+ (setting('item_border') ? ';--pv-item-border:' + setting('item_border') : '')
			+ (setting('item_bg') ? ';--pv-item-bg:' + setting('item_bg') : '')
			+ (setting('item_bg_open') ? ';--pv-item-bg-open:' + setting('item_bg_open') : '')
			+ ';--pv-item-radius:' + len(own('item_radius'), '4px', 0.5) + ';--pv-item-gap:' + len(own('item_gap'), '5px', 0.5) + '">'
			+ '<div class="rma-pv-list">' + list + '</div>'
			+ (phone ? '' : '<div class="rma-pv-media">' + imageSketch(shownImage, ratio, radius, 'list' === setting('image_frame') ? '100%' : height) + '</div>')
			+ '</div>';
		$canvas.html(html);
	}

	// Opening in the sketch follows the settings: several open items, closing the open one.
	$canvas.on('click', '[data-rma-pv-item]', function () {
		var i = parseInt($(this).attr('data-rma-pv-item'), 10);
		var at = openSet.indexOf(i);
		if (at > -1) {
			if ('yes' === setting('collapsible') || openSet.length > 1) {
				openSet.splice(at, 1);
			}
		} else {
			openSet = 'yes' === setting('multiple') ? openSet.concat(i) : [i];
		}
		renderPreview();
	});

	$preview.on('click', '[data-rma-device]', function () {
		device = $(this).attr('data-rma-device');
		$preview.find('[data-rma-device]').each(function () {
			var on = $(this).attr('data-rma-device') === device;
			$(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
		});
		renderPreview();
	});

	var previewTimer;
	function schedulePreview(e) {
		if (e && e.target && 'open_first' === (/rma_settings\[(\w+)\]/.exec(e.target.name || '') || [])[1]) {
			openSet = null;
		}
		clearTimeout(previewTimer);
		previewTimer = setTimeout(renderPreview, 60);
	}
	$admin.on('input change', schedulePreview);
	$(document).on('input change', '[data-rma-settings]', schedulePreview);
	if (window.MutationObserver && $rows.length) {
		new MutationObserver(schedulePreview).observe($rows[0], { childList: true, subtree: true, attributes: true, attributeFilter: ['value'] });
	}
	$(document).on('click', '[data-rma-settings] .rma-color-pick__swatch, .pcr-app', function () {
		setTimeout(renderPreview, 0);
	});
	renderPreview();

	/* ---------- A value per device: Desktop / Tablet / Mobile buttons, shared by every field and the preview ---------- */

	var DEVICES = ['desktop', 'tablet', 'mobile'];

	// A device's own value, as saved ('' : it takes the larger device's).
	function deviceValue($box) {
		var $radio = $box.find('input[type="radio"]');
		if ($radio.length) {
			return $radio.filter(':checked').val() || '';
		}
		var $range = $box.find('.rma-range__num');
		if ($range.length) {
			return $.trim($range.val() || '');
		}
		var $length = $box.find('[data-rma-length-value]');
		var $v = $length.length ? $length : $box.find('select, input[type="text"]').first();
		return $.trim($v.val() || '');
	}

	// Each smaller device shows what it takes while it has no value of its own, and a dot when it has.
	function syncResponsive($field) {
		var inherited = '';
		var inheritedText = '';
		DEVICES.forEach(function (device) {
			var $box = $field.find('.rma-device-value[data-device="' + device + '"]');
			if (!$box.length) {
				return;
			}
			var own = deviceValue($box);
			if ('desktop' !== device) {
				$field.find('.rma-devices__btn[data-device="' + device + '"]').toggleClass('has-value', own !== '');
				var $radio = $box.find('input[type="radio"]');
				var $length = $box.find('[data-rma-length]');
				var $range = $box.find('[data-rma-range]');
				var $select = $length.length ? $() : $box.find('select');
				if ($radio.length) {
					$box.find('.rma-segmented__btn').each(function () {
						$(this).toggleClass('is-inherited', own === '' && $(this).find('input').val() === inherited);
					});
				} else if ($range.length) {
					// The larger device's number: as the placeholder, and where the slider stands.
					$range.toggleClass('is-inherited', own === '').find('.rma-range__num').attr('placeholder', inherited);
					$range.find('.rma-range__slider').val(own || inherited);
				} else if ($select.length) {
					var $first = $select.find('option[value=""]');
					$first.text((L.inherit || 'Inherit') + (inheritedText ? ': ' + inheritedText : ''));
				} else if ($length.length) {
					var from = inherited || $length.attr('data-default') || '';
					var m = /^(\d*\.?\d+)(px|rem|em|%|vw|vh)$/.exec(from);
					$length.find('.rma-length__num').attr('placeholder', m ? m[1] : from);
					if (own === '' && m) {
						$length.find('.rma-length__unit').val(m[2]);
					}
				} else {
					var $t = $box.find('input[type="text"]');
					$t.attr('placeholder', inherited || $t.attr('data-rma-default') || '');
				}
			}
			if (own !== '') {
				inherited = own;
				var $sel = $box.find('[data-rma-length]').length ? $() : $box.find('select');
				inheritedText = $sel.length ? $sel.find('option:selected').text() : own;
			} else if ('desktop' === device) {
				var $ds = $box.find('[data-rma-length]').length ? $() : $box.find('select');
				inheritedText = $ds.length ? $ds.find('option:selected').text() : '';
			}
		});
	}

	/* What an empty Font size of the title, Aspect ratio and Gap mean in each layout (frontend.css, render.php). */
	var LAYOUT_DEFAULTS = {
		cover: { title_size: ['49', '39', '27'], image_aspect: ['', '', ''] },
		split: { title_size: ['24', '20', '20'], image_aspect: ['5/6', '5/6', '4/3'], gap: ['56px', '28px', ''] },
		tabs: { title_size: ['18', '16', '20'], image_aspect: ['21/9', '21/9', '4/3'], gap: ['24px', '24px', ''] }
	};
	function syncLayoutDefaults() {
		var set = LAYOUT_DEFAULTS[setting('layout')];
		['title_size', 'image_aspect', 'gap'].forEach(function (key) {
			DEVICES.forEach(function (device, i) {
				var $in = $('#rma-s-' + key + (i ? '_' + device : ''));
				var $holder = $in.closest('[data-rma-length]');
				var attr = $holder.length ? 'data-default' : 'data-rma-default';
				$holder = $holder.length ? $holder : $in;
				if (undefined === $holder.data('own')) {
					$holder.data('own', $holder.attr(attr) || '');
				}
				var value = set && set[key] ? set[key][i] : $holder.data('own');
				$holder.attr(attr, value);
				$in.attr('placeholder', String(value).replace('px', ''));
			});
			syncResponsive($('#rma-s-' + key).closest('[data-rma-responsive]'));
		});
	}
	$(document).on('change', 'input[name="rma_settings[layout]"]', syncLayoutDefaults);

	var layoutDevice = 'desktop';
	// Every field shows that device; one without it shows its smallest device.
	function showLayoutDevice(device) {
		layoutDevice = device;
		$('[data-rma-responsive]').each(function () {
			var $f = $(this);
			var shown = device;
			while (!$f.find('.rma-device-value[data-device="' + shown + '"]').length && DEVICES.indexOf(shown) > 0) {
				shown = DEVICES[DEVICES.indexOf(shown) - 1];
			}
			$f.find('.rma-devices__btn').each(function () {
				var on = $(this).attr('data-device') === shown;
				$(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
			});
			$f.find('.rma-device-value').each(function () {
				$(this).prop('hidden', $(this).attr('data-device') !== shown);
			});
		});
	}

	$(document).on('click', '.rma-devices__btn', function () {
		var device = $(this).attr('data-device');
		showLayoutDevice(device);
		// The preview shows that device too.
		$preview.find('[data-rma-device="' + device + '"]').trigger('click');
		$(this).closest('[data-rma-responsive]').find('.rma-device-value:not([hidden])').find('input:not([type="hidden"]), select').first().trigger('focus');
	});
	// A range: the slider sets the number, the number moves the slider (before the devices are synced below).
	$(document).on('input change', '.rma-range__slider', function () {
		$(this).closest('[data-rma-range]').find('.rma-range__num').val(this.value);
	});
	$(document).on('input change', '.rma-range__num', function (e) {
		var $range = $(this).closest('[data-rma-range]');
		// Left with a number out of the range (it would stop the form from being saved): the nearest one.
		if ('change' === e.type) {
			var n = parseFloat(this.value);
			this.value = isNaN(n) ? $range.attr('data-default') || '' : Math.min(+this.max, Math.max(+this.min, Math.round(n)));
		}
		if (this.value !== '') {
			$range.find('.rma-range__slider').val(this.value);
		}
	});
	$(document).on('input change', '[data-rma-responsive] input, [data-rma-responsive] select', function () {
		syncResponsive($(this).closest('[data-rma-responsive]'));
	});
	$('[data-rma-responsive]').each(function () {
		syncResponsive($(this));
	});
	syncLayoutDefaults();
	// The preview's device buttons move the fields to that device.
	$preview.on('click', '[data-rma-device]', function () {
		var device = $(this).attr('data-rma-device');
		if (device !== layoutDevice) {
			showLayoutDevice(device);
		}
	});

	/* ---------- A length: its number and unit into the one saved value ---------- */
	$(document).on('input change', '.rma-length__num, .rma-length__unit', function (e) {
		var $l = $(this).closest('[data-rma-length]');
		var num = $.trim($l.find('.rma-length__num').val() || '');
		var value = num !== '' && !isNaN(parseFloat(num)) ? parseFloat(num) + $l.find('.rma-length__unit').val() : '';
		var $v = $l.find('[data-rma-length-value]');
		if ($v.val() !== value) {
			$v.val(value).trigger('change');
		}
		e.stopPropagation();
	});

	/* ---------- Color: Default (empty, the theme's) or Custom (the swatch beside the list) ---------- */
	// The picker's Default empties the color: the list says Default again.
	$(document).on('change', '[data-rma-color-mode] .rma-color-pick__value', function () {
		if ('' === this.value) {
			var $mode = $(this).closest('[data-rma-color-mode]');
			$mode.find('.rma-color-mode__select').val('');
			$mode.find('.rma-color-mode__pick').prop('hidden', true);
		}
	});
	// One list for several colors (Title): Default empties them all.
	$(document).on('change', '[data-rma-colors]', function () {
		if ('' === this.value) {
			$(this).data('rma-colors').forEach(function (key) {
				setValue($(COLOR + '[data-rma-key="' + key + '"]'), '');
			});
		}
	});
	$(document).on('change', '.rma-color-mode__select', function () {
		var $mode = $(this).closest('[data-rma-color-mode]');
		var $pick = $mode.find(COLOR);
		var custom = 'custom' === this.value;
		$mode.find('.rma-color-mode__pick').prop('hidden', !custom);
		if (custom) {
			// The picker opens at once, on the color the title has now.
			$pick.find('.rma-color-pick__swatch').trigger('click');
		} else {
			setValue($pick, '');
		}
	});

})(jQuery);
