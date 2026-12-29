(function (wp) {
	'use strict';
	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) {
		return;
	}
	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ServerSideRender = wp.serverSideRender || null;

	registerBlockType('eosite-shelfdeck/product-showcase', {
		edit: function (props) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps({
				style: {
					padding: '16px',
					border: '1px dashed #6366f1',
					borderRadius: '10px',
					background: '#f8fafc'
				}
			});

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: 'ShelfDeck Showcase Settings', initialOpen: true },
					el(SelectControl, {
						label: 'Layout Mode',
						value: attrs.layout || 'box',
						options: [
							{ label: 'Single Product Card (Box)', value: 'box' },
							{ label: 'Quick-Picks Grid (Comma-separated IDs)', value: 'picks' },
							{ label: 'Comparison Table (Comma-separated IDs)', value: 'compare' },
							{ label: 'Pros & Cons Buyer Verdict', value: 'verdict' }
						],
						onChange: function (v) { set({ layout: v }); }
					}),
					el(TextControl, {
						label: 'Product Slug(s) or ASIN(s)',
						help: 'Enter one slug for Box/Verdict, or comma-separated slugs for Picks/Compare.',
						value: attrs.ids || '',
						onChange: function (v) { set({ ids: v }); }
					}),
					el(TextControl, {
						label: 'Highlighted Row Slug (Compare Only)',
						value: attrs.highlight || '',
						onChange: function (v) { set({ highlight: v }); }
					}),
					el(TextControl, {
						label: 'Section Heading (Picks Only)',
						value: attrs.title || '',
						onChange: function (v) { set({ title: v }); }
					}),
					el(SelectControl, {
						label: 'Storefront Region Override',
						value: attrs.store || '',
						options: [
							{ label: 'Auto Geo / Site Default', value: '' },
							{ label: 'United States (us)', value: 'us' },
							{ label: 'United Kingdom (uk)', value: 'uk' },
							{ label: 'Canada (ca)', value: 'ca' },
							{ label: 'Germany (de)', value: 'de' },
							{ label: 'Australia (au)', value: 'au' }
						],
						onChange: function (v) { set({ store: v }); }
					})
				)
			);

			var preview;
			if (!attrs.ids) {
				preview = el(
					'div',
					{ style: { textAlign: 'center', color: '#475569', fontSize: '13px' } },
					el('strong', { style: { display: 'block', color: '#0f172a', marginBottom: '4px' } }, 'EOSITE ShelfDeck Product Showcase'),
					'Enter one or more product slugs or ASINs in the block inspector sidebar.'
				);
			} else if (ServerSideRender) {
				preview = el(ServerSideRender, {
					block: 'eosite-shelfdeck/product-showcase',
					attributes: attrs
				});
			} else {
				preview = el('div', null, 'ShelfDeck (' + attrs.layout + '): ' + attrs.ids);
			}

			return el('div', blockProps, inspector, preview);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
