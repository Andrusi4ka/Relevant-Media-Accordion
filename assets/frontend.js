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

	document.addEventListener('click', function (e) {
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
		if (!trigger || ['ArrowDown', 'ArrowUp', 'Home', 'End'].indexOf(e.key) === -1) {
			return;
		}
		var root = trigger.closest('[data-rma]');
		var triggers = ownItems(root).map(function (el) { return el.querySelector('.rma-trigger'); });
		var i = triggers.indexOf(trigger);
		var next = { ArrowDown: i + 1, ArrowUp: i - 1, Home: 0, End: triggers.length - 1 }[e.key];
		next = (next + triggers.length) % triggers.length;
		e.preventDefault();
		triggers[next].focus();
	});
})();
