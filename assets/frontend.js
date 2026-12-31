/* Relevant Media Accordion: one delegated listener, so it also works for elements added later
   (WPBakery front-end editor, AJAX-loaded content). */
(function () {
	'use strict';

	var MOBILE = window.matchMedia ? window.matchMedia('(max-width: 768.98px)') : null;

	function ownItems(root) {
		return Array.prototype.filter.call(root.querySelectorAll('.rma-item'), function (el) {
			return el.closest('[data-rma]') === root;
		});
	}

	/* Sound does not go on from an item that closed (a video playing without it does, as a background). */
	function hush(box) {
		Array.prototype.forEach.call(box ? box.querySelectorAll('video, audio') : [], function (el) {
			if (!el.paused && !el.muted) {
				el.pause();
			}
		});
	}

	/* An item's shortcode is on the page once: beside the list, on phones inside its item.
	   Two copies of a form or a slider would share their ids. */
	function placeShortcodes(root) {
		var phone = !!(MOBILE && MOBILE.matches);
		var moved = false;
		Array.prototype.forEach.call(root.querySelectorAll('[data-rma-slot]'), function (slot) {
			var side = root.querySelector('.rma-media-item--shortcode[data-index="' + slot.getAttribute('data-rma-slot') + '"]');
			var box = slot.firstElementChild || (side && side.firstElementChild);
			var to = phone ? slot : side;
			if (box && to && box.parentNode !== to) {
				to.appendChild(box);
				moved = true;
			}
		});
		return moved;
	}

	function placeAll() {
		return Array.prototype.filter.call(document.querySelectorAll('[data-rma]'), placeShortcodes).length > 0;
	}

	function setOpen(item, open) {
		if (!open) {
			hush(item);
		}
		item.classList.toggle('is-open', open);
		var trigger = item.querySelector('.rma-trigger');
		if (trigger) {
			trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
		}
	}

	function showMedia(root, index) {
		Array.prototype.forEach.call(root.querySelectorAll('.rma-media-item'), function (fig) {
			var active = fig.getAttribute('data-index') === String(index);
			if (!active) {
				hush(fig);
			}
			fig.classList.toggle('is-active', active);
		});
	}

	/* Cover, Split, Tabs: one item always shows. */
	function activate(item) {
		var root = item.closest('[data-rma]');
		if (item.classList.contains('is-open')) {
			return;
		}
		ownItems(root).forEach(function (el) {
			var on = el === item;
			var trigger = el.querySelector('.rma-trigger');
			el.classList.toggle('is-open', on);
			trigger.setAttribute(trigger.hasAttribute('aria-expanded') ? 'aria-expanded' : 'aria-pressed', on ? 'true' : 'false');
		});
		showMedia(root, item.getAttribute('data-index'));
	}

	/* The item of such a layout an event is in; in Cover its title only. */
	function layoutItem(e) {
		var item = e.target.closest ? e.target.closest('[data-rma-layout] .rma-item') : null;
		if (item && 'cover' === item.closest('[data-rma]').getAttribute('data-rma-layout') && !e.target.closest('.rma-trigger')) {
			return null;
		}
		return item;
	}

	var CAN_HOVER = window.matchMedia && window.matchMedia('(hover: hover)').matches;
	var scrolling = null; // the row a tap is scrolling: its items do not switch on the way

	/* A tapped item of a row that scrolls comes to its start. */
	function scrollToItem(item) {
		var list = item.parentNode;
		if (list.scrollWidth <= list.clientWidth + 8) {
			return;
		}
		scrolling = list;
		setTimeout(function () { scrolling = null; }, 700);
		list.scrollBy({ left: item.getBoundingClientRect().left - list.getBoundingClientRect().left, behavior: 'smooth' });
	}

	/* On phones a long item above may close and pull the clicked title off screen: bring it back. */
	function keepInView(trigger) {
		if (!MOBILE || !MOBILE.matches) {
			return;
		}
		setTimeout(function () {
			var top = trigger.getBoundingClientRect().top;
			if (top < 0) {
				window.scrollBy({ top: top - 90, behavior: 'smooth' });
			}
		}, 480);
	}

	function toggle(trigger) {
		var item = trigger.closest('.rma-item');
		var root = trigger.closest('[data-rma]');
		if (!item || !root) {
			return;
		}
		placeShortcodes(root); // an accordion added to the page later
		var items = ownItems(root);
		var multiple = root.getAttribute('data-multiple') === '1';
		var collapsible = root.getAttribute('data-collapsible') === '1';

		if (item.classList.contains('is-open')) {
			var others = items.filter(function (el) { return el !== item && el.classList.contains('is-open'); });
			if (!collapsible && !others.length) {
				return; // one item always stays open
			}
			setOpen(item, false);
			if (others.length) {
				showMedia(root, others[others.length - 1].getAttribute('data-index'));
			}
			return;
		}

		if (!multiple) {
			items.forEach(function (el) {
				if (el !== item) {
					setOpen(el, false);
				}
			});
		}
		setOpen(item, true);
		showMedia(root, item.getAttribute('data-index'));
		keepInView(trigger);
	}

	// Now, before the scripts of what is in them (they come after this one), and once all is there.
	placeAll();
	document.addEventListener('DOMContentLoaded', placeAll);
	if (MOBILE) {
		var onChange = function () {
			if (placeAll()) {
				// Sliders and maps measure themselves again in their new place.
				requestAnimationFrame(function () {
					window.dispatchEvent(new Event('resize'));
				});
			}
		};
		if (MOBILE.addEventListener) {
			MOBILE.addEventListener('change', onChange);
		} else {
			MOBILE.addListener(onChange);
		}
	}

	/* With a mouse the item shows when the pointer rests on it, not when it only passes. */
	var hoverTimer;
	document.addEventListener('pointerover', function (e) {
		if (e.pointerType !== 'mouse') {
			return;
		}
		clearTimeout(hoverTimer);
		var item = layoutItem(e);
		if (item && 'hover' === item.closest('[data-rma]').getAttribute('data-switch')) {
			hoverTimer = setTimeout(function () { activate(item); }, 90);
		}
	});
	document.addEventListener('focusin', function (e) {
		var item = layoutItem(e);
		if (item && 'hover' === item.closest('[data-rma]').getAttribute('data-switch') && e.target.matches(':focus-visible')) {
			activate(item);
		}
	});

	/* Swiping the row of Split and Tabs: the image follows. */
	var scrollFrame = 0;
	document.addEventListener('scroll', function (e) {
		var list = e.target;
		if (CAN_HOVER || scrollFrame || list === scrolling || !list.classList || !list.classList.contains('rma-list') || !list.closest('[data-rma-layout]')) {
			return;
		}
		scrollFrame = requestAnimationFrame(function () {
			scrollFrame = 0;
			var max = list.scrollWidth - list.clientWidth;
			var items = ownItems(list.closest('[data-rma]'));
			if (max > 8) {
				activate(items[Math.min(items.length - 1, Math.max(0, Math.round(Math.abs(list.scrollLeft) / max * (items.length - 1))))]);
			}
		});
	}, { capture: true, passive: true });

	document.addEventListener('click', function (e) {
		if (e.target.closest && e.target.closest('[data-rma-layout]')) {
			var chosen = layoutItem(e);
			// Not a link or the button in its text.
			if (chosen && !e.target.closest('.rma-body a')) {
				clearTimeout(hoverTimer);
				activate(chosen);
				scrollToItem(chosen);
			}
			return;
		}
		var trigger = e.target.closest ? e.target.closest('.rma-trigger') : null;
		// The lines of text a closed item shows open it too, unless they are being selected.
		var teaser = !trigger && e.target.closest ? e.target.closest('.rma-teaser') : null;
		if (teaser && !String(window.getSelection ? window.getSelection() : '')) {
			trigger = teaser.closest('.rma-item').querySelector('.rma-trigger');
		}
		if (trigger) {
			toggle(trigger);
		}
	});

	/* Arrow keys, Home and End move between the titles of one accordion. */
	document.addEventListener('keydown', function (e) {
		var trigger = e.target.closest ? e.target.closest('.rma-trigger') : null;
		if (!trigger || ['ArrowDown', 'ArrowUp', 'ArrowRight', 'ArrowLeft', 'Home', 'End'].indexOf(e.key) === -1) {
			return;
		}
		var root = trigger.closest('[data-rma]');
		if (0 === e.key.indexOf('Arrow') && /Right|Left/.test(e.key) && !root.hasAttribute('data-rma-layout')) {
			return;
		}
		var triggers = ownItems(root).map(function (el) { return el.querySelector('.rma-trigger'); });
		var i = triggers.indexOf(trigger);
		var next = { ArrowDown: i + 1, ArrowRight: i + 1, ArrowUp: i - 1, ArrowLeft: i - 1, Home: 0, End: triggers.length - 1 }[e.key];
		next = (next + triggers.length) % triggers.length;
		e.preventDefault();
		triggers[next].focus();
	});
})();
