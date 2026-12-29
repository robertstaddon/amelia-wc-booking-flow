/* global vendor, divi, awbfDivi5Data */
(function () {
	'use strict';

	const React = window.vendor && window.vendor.React;
	const hooks = window.vendor && window.vendor.wp && window.vendor.wp.hooks;
	const moduleLib = window.divi && window.divi.moduleLibrary;
	const diviMod = window.divi && window.divi.module;
	const fieldLib = window.divi && window.divi.fieldLibrary;

	if (!React || !hooks || !moduleLib || !diviMod || !fieldLib) {
		return;
	}

	const h = React.createElement;
	const { ModuleContainer, ModuleGroups, StyleContainer, elementClassnames, GroupContainer, FieldContainer } = diviMod;
	const SelectField = fieldLib.SelectContainer || fieldLib.Select;
	const TextField = fieldLib.TextContainer || fieldLib.Text;
	const ToggleField = fieldLib.ToggleContainer || fieldLib.Toggle;
	const CheckboxesField = fieldLib.CheckboxesContainer || fieldLib.Checkboxes;

	function PlaceholderTextField(props) {
		const fallback = props.placeholderText || props.defaultValue || '';
		return h(
			TextField,
			Object.assign({}, props, {
				defaultValue: fallback,
				showPlaceholderOnEmpty: true,
			})
		);
	}
	PlaceholderTextField.fieldName = 'divi/text';

	function normalizeCheckboxValue(val) {
		if (Array.isArray(val)) {
			return val.map(function (v) { return String(v).trim(); }).filter(Boolean);
		}
		if (typeof val === 'string' && val.trim() !== '') {
			return val.split(',').map(function (v) { return v.trim(); }).filter(Boolean);
		}
		return [];
	}

	function CategoryCheckboxesField(props) {
		const normalized = normalizeCheckboxValue(props.value);
		const opts = Array.isArray(props.options) ? props.options : [];
		if (!opts.length) {
			return h('p', { style: { margin: '4px 0', fontSize: '12px', opacity: 0.75 } }, 'No Amelia categories found.');
		}
		if (CheckboxesField) {
			return h(
				CheckboxesField,
				Object.assign({}, props, {
					value: normalized,
					defaultValue: [],
					options: opts,
				})
			);
		}
		return h(
			'div',
			null,
			opts.map(function (opt) {
				const checked = normalized.indexOf(String(opt.value)) !== -1;
				return h(
					'label',
					{ key: opt.value, style: { display: 'flex', alignItems: 'center', gap: '6px', marginBottom: '4px' } },
					h('input', {
						type: 'checkbox',
						checked: checked,
						onChange: function (e) {
							const next = e.target.checked
								? normalized.concat([String(opt.value)])
								: normalized.filter(function (v) { return v !== String(opt.value); });
							if (typeof props.onChange === 'function') {
								props.onChange({ inputValue: next });
							}
						},
					}),
					opt.label
				);
			})
		);
	}
	CategoryCheckboxesField.fieldName = 'divi/checkboxes';

	function renderAutoGroups(props) {
		if (!ModuleGroups || !props || !props.groupConfiguration) {
			return null;
		}
		return h(ModuleGroups, { groups: props.groupConfiguration });
	}

	function getData() {
		let d = window.awbfDivi5Data;
		if (!d) {
			try {
				d = (window.parent && window.parent.awbfDivi5Data) || (window.top && window.top.awbfDivi5Data);
			} catch (e) {
				d = null;
			}
		}
		return d || {
			services: { '0': { label: 'None' } },
			packages: { '0': { label: 'None' } },
			categories: [],
			metadata: {},
			categoriesHelp: 'Check any Amelia categories to hide from "Or choose any session".',
		};
	}

	function extractDefaultAttrs(meta) {
		const out = {};
		const attrs = (meta && meta.attributes) || {};
		Object.keys(attrs).forEach(function (key) {
			if (attrs[key] && attrs[key].default !== undefined) {
				out[key] = attrs[key].default;
			}
		});
		if (!out.module) {
			out.module = { meta: { adminLabel: { desktop: { value: (meta && meta.title) || '' } } } };
		}
		return out;
	}

	function buildFallbackMeta(name, title, className) {
		return {
			name: name,
			title: title,
			titles: title,
			category: 'module',
			moduleClassName: className,
			moduleOrderClassName: className,
			attributes: {
				module: {
					type: 'object',
					selector: '{{selector}}',
					default: {
						meta: {
							adminLabel: { desktop: { value: title } },
						},
					},
				},
			},
		};
	}

	function StylesComp(props) {
		if (!props || !props.elements || typeof props.elements.style !== 'function') {
			return null;
		}
		return h(
			StyleContainer,
			{
				mode: props.mode,
				state: props.state,
				noStyleTag: props.noStyleTag,
				isInsideStickyModule: props.isInsideStickyModule,
				stickyParentOrderClass: props.stickyParentOrderClass,
			},
			props.elements.style({
				attrName: 'module',
				styleProps: {
					disabledOn: {
						disabledModuleVisibility: props.settings && props.settings.disabledModuleVisibility,
					},
				},
			}),
			props.elements.style({ attrName: 'headingStyle' }),
			props.elements.style({ attrName: 'subheadingStyle' }),
			props.elements.style({ attrName: 'eyebrowStyle' }),
			props.elements.style({ attrName: 'bodyStyle' }),
			props.elements.style({ attrName: 'buttonStyle' })
		);
	}

	function ScriptComp(props) {
		if (!props || !props.elements || typeof props.elements.scriptData !== 'function') {
			return null;
		}
		return h(React.Fragment, null, props.elements.scriptData({ attrName: 'module' }));
	}

	function classnamesFn(args) {
		if (!args || !args.classnamesInstance || typeof elementClassnames !== 'function') {
			return;
		}
		args.classnamesInstance.add(
			elementClassnames({
				attrs: (args.attrs && args.attrs.module && args.attrs.module.decoration) || {},
				breakpoint: args.breakpoint,
				state: args.state,
			})
		);
	}

	function previewBox(title, subtitle, buttonLabel) {
		return h(
			'div',
			{ className: 'awbf-app awbf-vb-preview' },
			h('style', null,
				'.awbf-vb-preview{padding:28px 24px;border:1px dashed #c9c1b4;border-radius:6px;background:#faf8f5;text-align:center;color:#1f1b18;font-family:var(--gcid-body-font,Lato,sans-serif);}' +
				'.awbf-vb-preview .awbf-eyebrow{font-size:12px;letter-spacing:0.08em;text-transform:uppercase;color:var(--gcid-primary-color,#680c0c);font-weight:700;margin:0 0 6px;}' +
				'.awbf-vb-preview .awbf-heading{font-size:26px;font-family:var(--gcid-heading-font,Unna,Georgia,serif);font-weight:400;margin:0 0 6px;color:#1f1b18;}' +
				'.awbf-vb-preview .awbf-section-title{font-size:16px;font-family:var(--gcid-heading-font,Unna,Georgia,serif);font-weight:400;margin:0 0 6px;color:#1f1b18;}' +
				'.awbf-vb-preview .awbf-subheading{font-size:14px;color:#665e57;margin:0 0 14px;}' +
				'.awbf-vb-preview .awbf-btn--primary{display:inline-block;padding:9px 18px;border-radius:6px;background:var(--gcid-primary-color,#680c0c);color:#ffffff;font-size:13px;font-weight:600;border:1px solid transparent;}'
			),
			h('p', { className: 'awbf-eyebrow' }, 'AMELIA BOOKING FLOW'),
			h('h2', { className: 'awbf-heading' }, title),
			h('p', { className: 'awbf-section-title' }, 'Sample Section / Card Title'),
			h('p', { className: 'awbf-subheading' }, subtitle),
			h('span', { className: 'awbf-btn awbf-btn--primary' }, buttonLabel || 'Continue')
		);
	}

	function renderEdit(props, className, title, subtitle, buttonLabel) {
		const styleEls = (props.elements && typeof props.elements.styleComponents === 'function')
			? props.elements.styleComponents({ attrName: 'module' })
			: null;

		return h(
			ModuleContainer,
			{
				attrs: props.attrs || {},
				defaultPrintedStyleAttrs: props.defaultPrintedStyleAttrs || {},
				elements: props.elements,
				id: props.id,
				isFirst: props.isFirst,
				isLast: props.isLast,
				moduleClassName: className,
				name: props.name,
				scriptDataComponent: ScriptComp,
				stylesComponent: StylesComp,
				classnamesFunction: classnamesFn,
			},
			h(
				React.Fragment,
				null,
				styleEls,
				previewBox(title, subtitle, buttonLabel)
			)
		);
	}

	hooks.addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'awbf.divi5.register', function () {
		const data = getData();
		const metaMap = data.metadata || {};

		// 1. Booking Flow — Start / Login
		const startMeta = metaMap.start || buildFallbackMeta('awbf/start', 'Booking Flow — Start / Login', 'awbf_divi5_start');
		const startDef = {
			metadata: startMeta,
			defaultAttrs: extractDefaultAttrs(startMeta),
			defaultPrintedStyleAttrs: {},
			renderers: {
				edit: function (props) {
					const sid = props.attrs && props.attrs.service_id && props.attrs.service_id.innerContent && props.attrs.service_id.innerContent.desktop && props.attrs.service_id.innerContent.desktop.value;
					const pid = props.attrs && props.attrs.package_id && props.attrs.package_id.innerContent && props.attrs.package_id.innerContent.desktop && props.attrs.package_id.innerContent.desktop.value;
					const sub = (sid && sid !== '0')
						? 'Pre-selected Service ID #' + sid + ' (skips Choose Session)'
						: ((pid && pid !== '0') ? 'Pre-selected Package ID #' + pid + ' (skips Choose Session)' : 'Name + Email start, 6-digit OTP login & First Visit intro preview');
					return renderEdit(props, 'awbf_divi5_start', 'Booking Flow — Start / Login', sub);
				},
				styles: StylesComp,
			},
			settings: {
				content: function (props) {
					const d = getData();
					const def = props.defaultSettingsAttrs || {};
					return h(
						React.Fragment,
						null,
						h(
							GroupContainer,
							{ id: 'mainContent', title: 'Start / Login Settings' },
							h(FieldContainer, { attrName: 'service_id.innerContent', label: 'Pre-selected Amelia Service', defaultAttr: def.service_id && def.service_id.innerContent }, h(SelectField, { name: 'service_id.innerContent', options: d.services })),
							h(FieldContainer, { attrName: 'package_id.innerContent', label: 'Pre-selected Amelia Package', defaultAttr: def.package_id && def.package_id.innerContent }, h(SelectField, { name: 'package_id.innerContent', options: d.packages })),
							h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(PlaceholderTextField, { name: 'heading.innerContent', placeholderText: "Let's get you booked." })),
							h(FieldContainer, { attrName: 'subheading.innerContent', label: 'Subheading' }, h(PlaceholderTextField, { name: 'subheading.innerContent', placeholderText: 'Start with your name and email. We use them to hold your spot and send your confirmation.' })),
							h(FieldContainer, { attrName: 'button_text.innerContent', label: 'Button Text' }, h(PlaceholderTextField, { name: 'button_text.innerContent', placeholderText: 'Continue' })),
							h(FieldContainer, { attrName: 'show_summary.innerContent', label: 'Show Offer Summary Header' }, h(ToggleField, { name: 'show_summary.innerContent' })),
							h(FieldContainer, { attrName: 'in_popup.innerContent', label: 'Inside Divi Popup' }, h(ToggleField, { name: 'in_popup.innerContent' })),
							h(FieldContainer, { attrName: 'intro_eyebrow.innerContent', label: 'Intro Card Eyebrow', defaultAttr: def.intro_eyebrow && def.intro_eyebrow.innerContent }, h(PlaceholderTextField, { name: 'intro_eyebrow.innerContent', placeholderText: 'First Visit?' })),
							h(FieldContainer, { attrName: 'intro_heading.innerContent', label: 'Intro Card Heading', defaultAttr: def.intro_heading && def.intro_heading.innerContent }, h(PlaceholderTextField, { name: 'intro_heading.innerContent', placeholderText: 'Your intro offers are waiting on the next step.' }))
						)
					);
				},
				design: renderAutoGroups,
				advanced: renderAutoGroups,
			},
		};

		// 2. Booking Flow — Choose Session
		const sessionsMeta = metaMap.sessions || buildFallbackMeta('awbf/sessions', 'Booking Flow — Choose Session', 'awbf_divi5_sessions');
		const sessionsDef = {
			metadata: sessionsMeta,
			defaultAttrs: extractDefaultAttrs(sessionsMeta),
			defaultPrintedStyleAttrs: {},
			renderers: {
				edit: function (props) {
					return renderEdit(
						props,
						'awbf_divi5_sessions',
						'Booking Flow — Choose Session',
						'Intro offers (1–6), expandable Amelia categories, add-ons, inline session packs & summary card'
					);
				},
				styles: StylesComp,
			},
			settings: {
				content: function () {
					const d = getData();
					return h(
						React.Fragment,
						null,
						h(
							GroupContainer,
							{ id: 'mainContent', title: 'Choose Session Settings' },
							h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(PlaceholderTextField, { name: 'heading.innerContent', placeholderText: 'Choose your session' })),
							h(FieldContainer, { attrName: 'intro_eyebrow.innerContent', label: 'Intro Offers Eyebrow' }, h(PlaceholderTextField, { name: 'intro_eyebrow.innerContent', placeholderText: 'BECAUSE IT IS YOUR FIRST VISIT' })),
							h(FieldContainer, { attrName: 'intro_heading.innerContent', label: 'Intro Offers Heading' }, h(PlaceholderTextField, { name: 'intro_heading.innerContent', placeholderText: 'Your intro offers' })),
							h(FieldContainer, { attrName: 'catalog_heading.innerContent', label: 'Catalog Heading' }, h(PlaceholderTextField, { name: 'catalog_heading.innerContent', placeholderText: 'Or choose any session' })),
							h(FieldContainer, { attrName: 'show_intros.innerContent', label: 'Intro Offers Row' }, h(SelectField, {
								name: 'show_intros.innerContent',
								options: {
									default: { label: 'Use Plugin Settings' },
									off: { label: 'Hide on This Page' },
								},
							})),
							h(FieldContainer, { attrName: 'exclude_categories.innerContent', label: 'Exclude Categories', description: d.categoriesHelp }, h(CategoryCheckboxesField, { name: 'exclude_categories.innerContent', options: d.categories || [] })),
							h(FieldContainer, { attrName: 'review_quote.innerContent', label: 'Review Quote (Right Panel)' }, h(PlaceholderTextField, { name: 'review_quote.innerContent', placeholderText: 'Optional customer quote shown below summary' })),
							h(FieldContainer, { attrName: 'review_author.innerContent', label: 'Review Author (Right Panel)' }, h(PlaceholderTextField, { name: 'review_author.innerContent', placeholderText: 'e.g. Kristine V. · Google review' }))
						)
					);
				},
				design: renderAutoGroups,
				advanced: renderAutoGroups,
			},
		};

		// 3. Booking Flow — Pick a Time
		const timeMeta = metaMap.time || buildFallbackMeta('awbf/time', 'Booking Flow — Pick a Time', 'awbf_divi5_time');
		const timeDef = {
			metadata: timeMeta,
			defaultAttrs: extractDefaultAttrs(timeMeta),
			defaultPrintedStyleAttrs: {},
			renderers: {
				edit: function (props) {
					return renderEdit(
						props,
						'awbf_divi5_time',
						'Booking Flow — Pick a Time',
						'Live Amelia calendar, Morning/Afternoon/Evening filters, multi-slot package scheduler & WooCommerce handoff'
					);
				},
				styles: StylesComp,
			},
			settings: {
				content: function () {
					return h(
						React.Fragment,
						null,
						h(
							GroupContainer,
							{ id: 'mainContent', title: 'Pick a Time Settings' },
							h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(PlaceholderTextField, { name: 'heading.innerContent', placeholderText: 'Pick a time.' })),
							h(FieldContainer, { attrName: 'review_quote.innerContent', label: 'Review Quote (Right Panel)' }, h(PlaceholderTextField, { name: 'review_quote.innerContent', placeholderText: 'Optional customer quote shown below summary' })),
							h(FieldContainer, { attrName: 'review_author.innerContent', label: 'Review Author (Right Panel)' }, h(PlaceholderTextField, { name: 'review_author.innerContent', placeholderText: 'e.g. Kristine V. · Google review' }))
						)
					);
				},
				design: renderAutoGroups,
				advanced: renderAutoGroups,
			},
		};

		moduleLib.registerModule(startMeta, startDef);
		moduleLib.registerModule(sessionsMeta, sessionsDef);
		moduleLib.registerModule(timeMeta, timeDef);
	});
})();
