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
	const { Select, TextContainer, Toggle } = fieldLib;

	function makeStylesComp() {
		return function StylesComp(props) {
			return h(
				StyleContainer,
				{ mode: props.mode, state: props.state, noStyleTag: props.noStyleTag },
				props.elements.style({
					attrName: 'module',
					styleProps: {
						disabledOn: {
							disabledModuleVisibility: props.settings && props.settings.disabledModuleVisibility,
						},
					},
				})
			);
		};
	}

	function makeScriptComp() {
		return function ScriptComp(props) {
			return h(React.Fragment, null, props.elements.scriptData({ attrName: 'module' }));
		};
	}

	function classnamesFn(args) {
		args.classnamesInstance.add(
			elementClassnames({ attrs: (args.attrs && args.attrs.module && args.attrs.module.decoration) || {} })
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

	function getData() {
		return window.awbfDivi5Data || {
			services: [{ value: '0', label: 'None' }],
			packages: [{ value: '0', label: 'None' }],
			categoriesHelp: 'Comma-separated Amelia category IDs to hide from "Or choose any session".',
		};
	}

	// 1. Booking Flow — Start / Login
	const startMeta = {
		name: 'awbf/start',
		title: 'Booking Flow — Start / Login',
		titles: 'Booking Flow — Start / Login',
		category: 'module',
		moduleClassName: 'awbf_divi5_start',
		moduleOrderClassName: 'awbf_divi5_start',
	};

	const startDef = {
		metadata: startMeta,
		renderers: {
			edit: function (props) {
				const sid = props.attrs && props.attrs.service_id && props.attrs.service_id.innerContent && props.attrs.service_id.innerContent.desktop && props.attrs.service_id.innerContent.desktop.value;
				const pid = props.attrs && props.attrs.package_id && props.attrs.package_id.innerContent && props.attrs.package_id.innerContent.desktop && props.attrs.package_id.innerContent.desktop.value;
				const sub = (sid && sid !== '0')
					? 'Pre-selected Service ID #' + sid + ' (skips Choose Session)'
					: ((pid && pid !== '0') ? 'Pre-selected Package ID #' + pid + ' (skips Choose Session)' : 'Name + Email start & 6-digit OTP login ([awbf_start])');
				return h(
					ModuleContainer,
					{
						attrs: props.attrs,
						elements: props.elements,
						id: props.id,
						moduleClassName: 'awbf_divi5_start',
						name: props.name,
						scriptDataComponent: makeScriptComp(),
						stylesComponent: makeStylesComp(),
						classnamesFunction: classnamesFn,
					},
					props.elements.styleComponents({ attrName: 'module' }),
					previewBox('Booking Flow — Start / Login', sub)
				);
			},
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
						h(FieldContainer, { attrName: 'service_id.innerContent', label: 'Pre-selected Amelia Service', defaultAttr: def.service_id && def.service_id.innerContent }, h(Select, { name: 'service_id.innerContent', options: d.services })),
						h(FieldContainer, { attrName: 'package_id.innerContent', label: 'Pre-selected Amelia Package', defaultAttr: def.package_id && def.package_id.innerContent }, h(Select, { name: 'package_id.innerContent', options: d.packages })),
						h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(TextContainer, { name: 'heading.innerContent', placeholder: "Let's get you booked." })),
						h(FieldContainer, { attrName: 'subheading.innerContent', label: 'Subheading' }, h(TextContainer, { name: 'subheading.innerContent' })),
						h(FieldContainer, { attrName: 'button_text.innerContent', label: 'Button Text' }, h(TextContainer, { name: 'button_text.innerContent', placeholder: 'Continue or Pick my time' })),
						h(FieldContainer, { attrName: 'show_summary.innerContent', label: 'Show Offer Summary Header' }, h(Toggle, { name: 'show_summary.innerContent' })),
						h(FieldContainer, { attrName: 'in_popup.innerContent', label: 'Inside Divi Popup' }, h(Toggle, { name: 'in_popup.innerContent' })),
						h(FieldContainer, { attrName: 'intro_eyebrow.innerContent', label: 'Intro Card Eyebrow', defaultAttr: def.intro_eyebrow && def.intro_eyebrow.innerContent }, h(TextContainer, { name: 'intro_eyebrow.innerContent', placeholder: 'First Visit?' })),
						h(FieldContainer, { attrName: 'intro_heading.innerContent', label: 'Intro Card Heading', defaultAttr: def.intro_heading && def.intro_heading.innerContent }, h(TextContainer, { name: 'intro_heading.innerContent', placeholder: 'Your intro offers are waiting on the next step.' }))
					)
				);
			},
		},
	};

	// 2. Booking Flow — Choose Session
	const sessionsMeta = {
		name: 'awbf/sessions',
		title: 'Booking Flow — Choose Session',
		titles: 'Booking Flow — Choose Session',
		category: 'module',
		moduleClassName: 'awbf_divi5_sessions',
		moduleOrderClassName: 'awbf_divi5_sessions',
	};

	const sessionsDef = {
		metadata: sessionsMeta,
		renderers: {
			edit: function (props) {
				return h(
					ModuleContainer,
					{
						attrs: props.attrs,
						elements: props.elements,
						id: props.id,
						moduleClassName: 'awbf_divi5_sessions',
						name: props.name,
						scriptDataComponent: makeScriptComp(),
						stylesComponent: makeStylesComp(),
						classnamesFunction: classnamesFn,
					},
					props.elements.styleComponents({ attrName: 'module' }),
					previewBox('Booking Flow — Choose Session', 'Intro offers (1–6), expandable Amelia categories, add-ons, inline session packs & summary card ([awbf_sessions])')
				);
			},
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
						h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(TextContainer, { name: 'heading.innerContent', placeholder: 'Choose your session' })),
						h(FieldContainer, { attrName: 'intro_eyebrow.innerContent', label: 'Intro Offers Eyebrow' }, h(TextContainer, { name: 'intro_eyebrow.innerContent' })),
						h(FieldContainer, { attrName: 'intro_heading.innerContent', label: 'Intro Offers Heading' }, h(TextContainer, { name: 'intro_heading.innerContent' })),
						h(FieldContainer, { attrName: 'catalog_heading.innerContent', label: 'Catalog Heading' }, h(TextContainer, { name: 'catalog_heading.innerContent' })),
						h(FieldContainer, { attrName: 'show_intros.innerContent', label: 'Intro Offers Row' }, h(Select, {
							name: 'show_intros.innerContent',
							options: [
								{ value: 'default', label: 'Use Plugin Settings' },
								{ value: 'off', label: 'Hide on This Page' },
							],
						})),
						h(FieldContainer, { attrName: 'exclude_categories.innerContent', label: 'Exclude Categories (IDs)', description: d.categoriesHelp }, h(TextContainer, { name: 'exclude_categories.innerContent', placeholder: 'e.g. 10' })),
						h(FieldContainer, { attrName: 'review_quote.innerContent', label: 'Review Quote (Right Panel)' }, h(TextContainer, { name: 'review_quote.innerContent' })),
						h(FieldContainer, { attrName: 'review_author.innerContent', label: 'Review Author (Right Panel)' }, h(TextContainer, { name: 'review_author.innerContent' }))
					)
				);
			},
		},
	};

	// 3. Booking Flow — Pick a Time
	const timeMeta = {
		name: 'awbf/time',
		title: 'Booking Flow — Pick a Time',
		titles: 'Booking Flow — Pick a Time',
		category: 'module',
		moduleClassName: 'awbf_divi5_time',
		moduleOrderClassName: 'awbf_divi5_time',
	};

	const timeDef = {
		metadata: timeMeta,
		renderers: {
			edit: function (props) {
				return h(
					ModuleContainer,
					{
						attrs: props.attrs,
						elements: props.elements,
						id: props.id,
						moduleClassName: 'awbf_divi5_time',
						name: props.name,
						scriptDataComponent: makeScriptComp(),
						stylesComponent: makeStylesComp(),
						classnamesFunction: classnamesFn,
					},
					props.elements.styleComponents({ attrName: 'module' }),
					previewBox('Booking Flow — Pick a Time', 'Live Amelia calendar, Morning/Afternoon/Evening filters, multi-slot package scheduler & WooCommerce handoff ([awbf_time])')
				);
			},
		},
		settings: {
			content: function () {
				return h(
					React.Fragment,
					null,
					h(
						GroupContainer,
						{ id: 'mainContent', title: 'Pick a Time Settings' },
						h(FieldContainer, { attrName: 'heading.innerContent', label: 'Heading' }, h(TextContainer, { name: 'heading.innerContent', placeholder: 'Pick a time.' })),
						h(FieldContainer, { attrName: 'review_quote.innerContent', label: 'Review Quote (Right Panel)' }, h(TextContainer, { name: 'review_quote.innerContent' })),
						h(FieldContainer, { attrName: 'review_author.innerContent', label: 'Review Author (Right Panel)' }, h(TextContainer, { name: 'review_author.innerContent' }))
					)
				);
			},
		},
	};

	hooks.addAction('divi.moduleLibrary.registerModuleLibraryStore.after', 'awbf.divi5.register', function () {
		moduleLib.registerModule(startMeta, startDef);
		moduleLib.registerModule(sessionsMeta, sessionsDef);
		moduleLib.registerModule(timeMeta, timeDef);
	});
})();
