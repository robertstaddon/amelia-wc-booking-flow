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
	const { ModuleContainer, StyleContainer, elementClassnames, GroupContainer, FieldContainer } = diviMod;
	const SelectField = fieldLib.SelectContainer || fieldLib.Select;
	const TextField = fieldLib.TextContainer || fieldLib.Text;
	const ToggleField = fieldLib.ToggleContainer || fieldLib.Toggle;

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
			metadata: {},
			categoriesHelp: 'Comma-separated Amelia category IDs to hide from "Or choose any session".',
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
			})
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

	function previewBox(title, subtitle) {
		return h(
			'div',
			{
				style: {
					padding: '28px 24px',
					border: '1px dashed #c9c1b4',
					borderRadius: '6px',
					background: '#faf8f5',
					textAlign: 'center',
					color: '#1f1b18',
					fontFamily: 'Lato, sans-serif',
				},
			},
			h('div', { style: { fontSize: '12px', letterSpacing: '0.08em', textTransform: 'uppercase', color: '#680c0c', fontWeight: 700, marginBottom: '6px' } }, 'AMELIA BOOKING FLOW'),
			h('div', { style: { fontSize: '20px', fontFamily: 'Unna, Georgia, serif', marginBottom: '6px' } }, title),
			h('div', { style: { fontSize: '13px', color: '#665e57' } }, subtitle)
		);
	}

	function renderEdit(props, className, title, subtitle) {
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
				previewBox(title, subtitle)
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
							h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(TextField, { name: 'heading.innerContent', placeholder: "Let's get you booked." })),
							h(FieldContainer, { attrName: 'subheading.innerContent', label: 'Subheading' }, h(TextField, { name: 'subheading.innerContent' })),
							h(FieldContainer, { attrName: 'button_text.innerContent', label: 'Button Text' }, h(TextField, { name: 'button_text.innerContent', placeholder: 'Continue or Pick my time' })),
							h(FieldContainer, { attrName: 'show_summary.innerContent', label: 'Show Offer Summary Header' }, h(ToggleField, { name: 'show_summary.innerContent' })),
							h(FieldContainer, { attrName: 'in_popup.innerContent', label: 'Inside Divi Popup' }, h(ToggleField, { name: 'in_popup.innerContent' })),
							h(FieldContainer, { attrName: 'intro_eyebrow.innerContent', label: 'Intro Card Eyebrow', defaultAttr: def.intro_eyebrow && def.intro_eyebrow.innerContent }, h(TextField, { name: 'intro_eyebrow.innerContent', placeholder: 'First Visit?' })),
							h(FieldContainer, { attrName: 'intro_heading.innerContent', label: 'Intro Card Heading', defaultAttr: def.intro_heading && def.intro_heading.innerContent }, h(TextField, { name: 'intro_heading.innerContent', placeholder: 'Your intro offers are waiting on the next step.' }))
						)
					);
				},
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
							h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(TextField, { name: 'heading.innerContent', placeholder: 'Choose your session' })),
							h(FieldContainer, { attrName: 'intro_eyebrow.innerContent', label: 'Intro Offers Eyebrow' }, h(TextField, { name: 'intro_eyebrow.innerContent' })),
							h(FieldContainer, { attrName: 'intro_heading.innerContent', label: 'Intro Offers Heading' }, h(TextField, { name: 'intro_heading.innerContent' })),
							h(FieldContainer, { attrName: 'catalog_heading.innerContent', label: 'Catalog Heading' }, h(TextField, { name: 'catalog_heading.innerContent' })),
							h(FieldContainer, { attrName: 'show_intros.innerContent', label: 'Intro Offers Row' }, h(SelectField, {
								name: 'show_intros.innerContent',
								options: {
									default: { label: 'Use Plugin Settings' },
									off: { label: 'Hide on This Page' },
								},
							})),
							h(FieldContainer, { attrName: 'exclude_categories.innerContent', label: 'Exclude Categories (IDs)', description: d.categoriesHelp }, h(TextField, { name: 'exclude_categories.innerContent', placeholder: 'e.g. 10' })),
							h(FieldContainer, { attrName: 'review_quote.innerContent', label: 'Review Quote (Right Panel)' }, h(TextField, { name: 'review_quote.innerContent' })),
							h(FieldContainer, { attrName: 'review_author.innerContent', label: 'Review Author (Right Panel)' }, h(TextField, { name: 'review_author.innerContent' }))
						)
					);
				},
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
							h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(TextField, { name: 'heading.innerContent', placeholder: 'Pick a time.' })),
							h(FieldContainer, { attrName: 'review_quote.innerContent', label: 'Review Quote (Right Panel)' }, h(TextField, { name: 'review_quote.innerContent' })),
							h(FieldContainer, { attrName: 'review_author.innerContent', label: 'Review Author (Right Panel)' }, h(TextField, { name: 'review_author.innerContent' }))
						)
					);
				},
			},
		};

		moduleLib.registerModule(startMeta, startDef);
		moduleLib.registerModule(sessionsMeta, sessionsDef);
		moduleLib.registerModule(timeMeta, timeDef);
	});
})();
