/* Block "Media Accordion": choose a saved accordion; the preview is rendered by the server. */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var data = window.rmaBlock || { accordions: [] };
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	// The plugin's icon (assets/element-icon.svg), in the inserter and the placeholder.
	var blockIcon = data.icon ? el('img', { src: data.icon, alt: '', width: 24, height: 24, style: { borderRadius: '5px' } }) : 'list-view';

	var options = [{ value: 0, label: __('Choose an accordion…', 'relevant-media-accordion') }].concat(data.accordions);

	function picker(props) {
		return el(c.SelectControl, {
			label: __('Accordion', 'relevant-media-accordion'),
			value: props.attributes.id,
			options: options,
			onChange: function (v) { props.setAttributes({ id: parseInt(v, 10) || 0 }); },
			__nextHasNoMarginBottom: true
		});
	}

	wp.blocks.registerBlockType('relevant/media-accordion', {
		icon: blockIcon,
		edit: function (props) {
			var id = props.attributes.id;
			var blockProps = be.useBlockProps();
			var links = el('p', { style: { marginTop: '12px' } },
				id ? el(c.ExternalLink, { href: data.editUrl + id }, __('Edit this accordion', 'relevant-media-accordion')) : null,
				id ? ' · ' : null,
				el(c.ExternalLink, { href: data.newUrl }, __('New accordion', 'relevant-media-accordion'))
			);

			return el('div', blockProps,
				el(be.InspectorControls, null,
					el(c.PanelBody, { title: __('Accordion', 'relevant-media-accordion') }, picker(props), links)
				),
				id
					? el(ServerSideRender, { block: 'relevant/media-accordion', attributes: props.attributes })
					: el(c.Placeholder, {
						icon: blockIcon,
						label: __('Media Accordion', 'relevant-media-accordion'),
						instructions: data.accordions.length
							? __('Choose which accordion to show. Edit its items under Media Accordion in the admin menu.', 'relevant-media-accordion')
							: __('There is no accordion yet. Create one under Media Accordion in the admin menu.', 'relevant-media-accordion')
					}, data.accordions.length ? picker(props) : links)
			);
		},
		save: function () { return null; }
	});
})(window.wp);
