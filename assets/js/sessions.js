/* global awbfConfig */
(function () {
	'use strict';

	function esc(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function money(val, sym) {
		const n = Number(val || 0);
		return (sym || '$') + (Number.isInteger(n) ? String(n) : n.toFixed(2));
	}

	function initSessions(root) {
		const headingBase = root.dataset.heading || 'Choose your session';
		const introHeading = root.dataset.introHeading || 'Your intro offers';
		const introEyebrow = root.dataset.introEyebrow || 'BECAUSE IT IS YOUR FIRST VISIT';
		const catalogHeading = root.dataset.catalogHeading || 'Or choose any session';
		const showIntrosAttr = root.dataset.showIntros || 'default';
		const excludeCategories = (root.dataset.excludeCategories || '').trim();
		const overrideQuote = root.dataset.reviewQuote || '';
		const overrideAuthor = root.dataset.reviewAuthor || '';

		const urlParams = new URLSearchParams(window.location.search);
		const noticeCode = urlParams.get('awbf_notice') || '';
		const preselectId = parseInt(urlParams.get('awbf_selected') || '0', 10);

		// Persistent content wrapper + live announcer so DOM re-renders never break screen-reader announcements or lose focus.
		root.innerHTML = '<div data-awbf-content><div class="awbf-loading">Loading available sessions…</div></div>' +
			'<div class="awbf-sr-only" role="status" aria-live="polite" aria-atomic="true" data-awbf-live></div>';
		const contentEl = root.querySelector('[data-awbf-content]');
		const liveEl = root.querySelector('[data-awbf-live]');

		function announce(msg) {
			if (!liveEl || !msg) {
				return;
			}
			liveEl.textContent = '';
			window.setTimeout(function () {
				liveEl.textContent = msg;
			}, 20);
		}

		function getFocusSelector(el) {
			if (!el || !contentEl.contains(el)) {
				return '';
			}
			if (el.hasAttribute('data-toggle-cat')) {
				return '[data-toggle-cat="' + el.dataset.toggleCat + '"]';
			}
			if (el.hasAttribute('data-select-service')) {
				const cls = el.classList.contains('awbf-intro-card') ? '.awbf-intro-card' : '.awbf-service-row__btn';
				return cls + '[data-select-service="' + el.dataset.selectService + '"]';
			}
			if (el.hasAttribute('data-select-package')) {
				return '[data-select-package="' + el.dataset.selectPackage + '"]';
			}
			if (el.hasAttribute('data-toggle-packs')) {
				return '[data-toggle-packs="' + el.dataset.togglePacks + '"]';
			}
			if (el.hasAttribute('data-toggle-extra')) {
				return '[data-toggle-extra="' + el.dataset.toggleExtra + '"]';
			}
			if (el.hasAttribute('data-persons-delta')) {
				return '[data-persons-delta="' + el.dataset.personsDelta + '"]';
			}
			if (el.hasAttribute('data-awbf-continue')) {
				return '[data-awbf-continue="' + (el.dataset.awbfContinue || 'main') + '"]';
			}
			return '';
		}

		function restoreFocus(selector) {
			if (!selector) {
				return;
			}
			let target = contentEl.querySelector(selector);
			if (target && target.disabled) {
				if (selector.indexOf('data-persons-delta="-1"') !== -1) {
					target = contentEl.querySelector('[data-persons-delta="1"]');
				} else if (selector.indexOf('data-persons-delta="1"') !== -1) {
					target = contentEl.querySelector('[data-persons-delta="-1"]');
				}
			}
			if (target && !target.disabled && typeof target.focus === 'function') {
				try {
					target.focus({ preventScroll: true });
				} catch (e) {
					target.focus();
				}
			}
		}

		let catalog = null;
		let visitor = null;
		let openCatId = 0;
		let openPacksCatId = 0;

		// Current selection: { kind: 'service'|'package', id, extras: { extraId: qty }, persons: 1 }
		let selection = null;

		function getSelectedEntity() {
			if (!selection || !catalog) {
				return null;
			}
			if (selection.kind === 'package') {
				return catalog.allPackages ? catalog.allPackages[selection.id] || null : null;
			}
			if (catalog.introOffers) {
				const foundIntro = catalog.introOffers.find(function (s) { return Number(s.id) === Number(selection.id); });
				if (foundIntro) {
					return foundIntro;
				}
			}
			return catalog.allServices ? catalog.allServices[selection.id] || null : null;
		}

		function calcSelectionTotal() {
			const ent = getSelectedEntity();
			if (!ent) {
				return 0;
			}
			if (selection.kind === 'package') {
				return Number(ent.price || 0);
			}
			const persons = Math.max(1, selection.persons || 1);
			let total = Number(ent.price || 0) * (ent.aggregatedPrice ? persons : 1);
			if (ent.extras && selection.extras) {
				ent.extras.forEach(function (ex) {
					const qty = selection.extras[ex.id] || 0;
					if (qty > 0) {
						const agg = ex.aggregatedPrice !== null && ex.aggregatedPrice !== undefined ? ex.aggregatedPrice : ent.aggregatedPrice;
						total += Number(ex.price || 0) * qty * (agg ? persons : 1);
					}
				});
			}
			return Math.round(total * 100) / 100;
		}

		function buildNextStepUrl() {
			const base = window.awbfConfig.timePageUrl || '';
			if (!base || !selection) {
				return '';
			}
			const u = new URL(base, window.location.origin);
			if (selection.kind === 'package') {
				u.searchParams.set('awbf_package', String(selection.id));
			} else {
				u.searchParams.set('awbf_service', String(selection.id));
				const extrasPairs = [];
				Object.keys(selection.extras || {}).forEach(function (eid) {
					const q = selection.extras[eid];
					if (q > 0) {
						extrasPairs.push(eid + ':' + q);
					}
				});
				if (extrasPairs.length) {
					u.searchParams.set('awbf_extras', extrasPairs.join(','));
				}
				if ((selection.persons || 1) > 1) {
					u.searchParams.set('awbf_persons', String(selection.persons));
				}
			}
			return u.toString();
		}

		function handleContinue() {
			const ent = getSelectedEntity();
			if (!ent) {
				return;
			}

			// If a package does not allow scheduling any sessions at purchase (maximumScheduled === 0),
			// hand off directly to Amelia /payment/wc -> WooCommerce Checkout.
			if (selection.kind === 'package' && Number(ent.maximumScheduled) === 0) {
				directPackageCheckout(ent);
				return;
			}

			const nextUrl = buildNextStepUrl();
			if (nextUrl) {
				root.querySelectorAll('[data-awbf-continue]').forEach(function (btn) {
					btn.disabled = true;
					btn.textContent = 'Loading times…';
				});
				window.location.href = nextUrl;
			}
		}

		function directPackageCheckout(pkg) {
			const btns = root.querySelectorAll('[data-awbf-continue]');
			btns.forEach(function (btn) { btn.disabled = true; btn.textContent = 'Preparing checkout…'; });

			const fd = new FormData();
			fd.append('action', 'awbf_validate_handoff');
			fd.append('package_id', String(pkg.id));

			fetch(window.awbfConfig.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
				.then(function (r) { return r.json(); })
				.then(function (val) {
					if (!val || !val.success) {
						throw new Error((val && val.data && val.data.message) || 'Unable to proceed.');
					}
					const rules = (pkg.bookable || []).map(function (b) {
						return { serviceId: b.serviceId, providerId: null, locationId: null };
					});
					const payload = {
						type: 'package',
						packageId: pkg.id,
						packageRules: rules,
						package: [],
						bookings: [{
							customer: val.data.customer,
							customFields: '{}',
							persons: 1,
							extras: [],
							deposit: false,
							utcOffset: null,
						}],
						payment: { gateway: 'wc', currency: catalog.currencyCode || 'USD', data: {} },
						componentProps: { appointment: { bookings: [{ customFields: {} }] } },
						returnUrl: window.location.href,
					};
					return fetch(catalog.ameliaApiUrl + '&call=/payment/wc', {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify(payload),
					}).then(function (r) { return r.json(); });
				})
				.then(function (am) {
					if (am && am.data && am.data.cartUrl) {
						window.location.href = am.data.cartUrl;
					} else if (catalog.checkoutUrl) {
						window.location.href = catalog.checkoutUrl;
					} else {
						throw new Error((am && am.message) || 'Unable to start checkout.');
					}
				})
				.catch(function (err) {
					btns.forEach(function (btn) { btn.disabled = false; btn.innerHTML = 'Continue to payment <span aria-hidden="true">&rarr;</span>'; });
					alert(err.message || 'Unable to start checkout.');
				});
		}

		function render(opts) {
			const focusSel = (opts && opts.focusSelector) || getFocusSelector(document.activeElement);
			const sym = catalog.currencySymbol || '$';
			const headingText = visitor && visitor.firstName
				? headingBase + ', ' + visitor.firstName + '.'
				: headingBase + '.';

			const intros = (showIntrosAttr === 'off') ? [] : (catalog.introOffers || []);
			const quote = overrideQuote || catalog.reviewQuote || '';
			const author = overrideAuthor || catalog.reviewAuthor || '';

			let html = '';

			if (visitor && visitor.isStaff) {
				html += '<div class="awbf-notice awbf-notice--staff"><strong>Staff notice:</strong> You are logged in as Staff. Use the Start page to switch into a customer account before booking for a guest.</div>';
			}

			if (noticeCode === 'intro_ineligible') {
				html += '<div class="awbf-notice awbf-notice--info">This intro offer is for first-time visits only. We have selected the regular session for you below.</div>';
			}

			if (visitor && visitor.hasActivePacks && visitor.myAppointmentsUrl) {
				html += '<div class="awbf-notice awbf-notice--info">Have an active session pack? <a href="' + esc(visitor.myAppointmentsUrl) + '">Book using your prepaid credits in My Appointments &rarr;</a></div>';
			}

			html += '<div class="awbf-layout">';
			html += '<div class="awbf-main">';
			html += '<h1 class="awbf-heading">' + esc(headingText) + '</h1>';

			// Intro Offers Grid (1–6 responsive)
			if (intros.length > 0) {
				html += '<section class="awbf-intro-section">';
				if (introEyebrow) {
					html += '<p class="awbf-eyebrow">' + esc(introEyebrow) + '</p>';
				}
				html += '<h2 class="awbf-section-title">' + esc(introHeading) + '</h2>';
				html += '<div class="awbf-intro-grid awbf-intro-grid--count-' + Math.min(intros.length, 6) + '">';
				intros.forEach(function (svc) {
					const isSel = selection && selection.kind === 'service' && Number(selection.id) === Number(svc.id);
					html += '<button type="button" class="awbf-intro-card' + (isSel ? ' is-selected' : '') + '" data-select-service="' + svc.id + '" aria-pressed="' + (isSel ? 'true' : 'false') + '">';
					if (svc.image) {
						html += '<img class="awbf-intro-card__img" src="' + esc(svc.image) + '" alt="" />';
					}
					html += '<div class="awbf-intro-card__body">';
					html += '<div class="awbf-intro-card__head">';
					html += '<span class="awbf-intro-card__name">' + esc(svc.name) + '</span>';
					html += '<span class="awbf-intro-card__price">' +
						(svc.comparePrice ? '<span class="awbf-price-compare">' + esc(money(svc.comparePrice, sym)) + '</span>' : '') +
						esc(money(svc.price, sym)) + '</span>';
					html += '</div>';
					const desc = svc.shortDesc || svc.durationLabel || '';
					if (desc) {
						html += '<p class="awbf-intro-card__desc">' + esc(desc) + '</p>';
					}
					html += '<span class="awbf-intro-card__state">' + (isSel ? '✓ Selected' : 'Select') + '</span>';
					html += '</div></button>';
				});
				html += '</div></section>';
			}

			// Categories Accordion (only show "Or choose any session" subheading when Intro Offers appear above it)
			html += '<section class="awbf-catalog-section">';
			if (intros.length > 0 && catalogHeading) {
				html += '<h2 class="awbf-section-title">' + esc(catalogHeading) + '</h2>';
			}

			(catalog.categories || []).forEach(function (cat) {
				const isOpen = Number(openCatId) === Number(cat.id);
				const optCount = (cat.services || []).length;
				const panelId = 'awbf-cat-panel-' + cat.id;
				html += '<div class="awbf-category">';
				html += '<button type="button" class="awbf-category__trigger" aria-expanded="' + (isOpen ? 'true' : 'false') + '" aria-controls="' + panelId + '" data-toggle-cat="' + cat.id + '">';
				html += '<span>' + esc(cat.name) + '</span>';
				html += '<span class="awbf-category__meta">' + optCount + ' ' + (optCount === 1 ? 'option' : 'options') + ' <span aria-hidden="true">' + (isOpen ? '▴' : '▾') + '</span></span>';
				html += '</button>';

				if (isOpen) {
					html += '<div class="awbf-category__panel" id="' + panelId + '">';
					html += '<div class="awbf-service-list">';

					(cat.services || []).forEach(function (svc) {
						const isSel = selection && selection.kind === 'service' && Number(selection.id) === Number(svc.id);
						const subBits = [];
						if (svc.shortDesc) { subBits.push(svc.shortDesc); }
						else if (svc.durationLabel) { subBits.push(svc.durationLabel); }

						html += '<div class="awbf-service-row' + (isSel ? ' is-selected' : '') + '">';
						html += '<button type="button" class="awbf-service-row__btn" data-select-service="' + svc.id + '" aria-pressed="' + (isSel ? 'true' : 'false') + '">';
						html += '<div><div class="awbf-service-row__name">' + esc(svc.name) +
							(isSel ? '<span class="awbf-selected-badge">✓ Selected</span>' : '') + '</div>';
						if (subBits.length) {
							html += '<div class="awbf-service-row__sub">' + esc(subBits.join(' · ')) + '</div>';
						}
						html += '</div>';
						html += '<div class="awbf-service-row__price">' + esc(money(svc.price, sym)) + '</div>';
						html += '</button>';

						// Inline Add-ons & Group Guest Count when selected
						if (isSel && ((svc.extras && svc.extras.length > 0) || (svc.bringingAnyone && svc.maxCapacity > 1))) {
							html += '<div class="awbf-service-options">';
							if (svc.bringingAnyone && svc.maxCapacity > 1) {
								const curP = selection.persons || svc.minCapacity || 1;
								html += '<div class="awbf-extra-item">';
								html += '<span><strong>Guests</strong> (up to ' + svc.maxCapacity + ')</span>';
								html += '<div class="awbf-stepper">' +
									'<button type="button" class="awbf-stepper__btn" data-persons-delta="-1" aria-label="Decrease guests" ' + (curP <= (svc.minCapacity || 1) ? 'disabled' : '') + '>−</button>' +
									'<span aria-live="polite">' + curP + '</span>' +
									'<button type="button" class="awbf-stepper__btn" data-persons-delta="1" aria-label="Increase guests" ' + (curP >= svc.maxCapacity ? 'disabled' : '') + '>+</button>' +
									'</div></div>';
							}
							if (svc.extras && svc.extras.length > 0) {
								html += '<p class="awbf-options-title">Optional add-ons</p>';
								svc.extras.forEach(function (ex) {
									const qty = (selection.extras && selection.extras[ex.id]) || 0;
									const durTag = ex.durationLabel ? ' (+' + ex.durationLabel + ')' : '';
									html += '<div class="awbf-extra-item">';
									html += '<label><input type="checkbox" data-toggle-extra="' + ex.id + '" ' + (qty > 0 ? 'checked' : '') + ' /> ' +
										'<span>' + esc(ex.name) + esc(durTag) + '</span></label>';
									html += '<span>+' + esc(money(ex.price, sym)) + '</span>';
									html += '</div>';
								});
							}
							html += '</div>';
						}

						html += '</div>';
					});

					html += '</div>'; // .awbf-service-list

					// Inline Session Packs teaser & expandable drawer
					if (catalog.packsEnabled && cat.packs && cat.packs.length > 0) {
						const packsOpen = Number(openPacksCatId) === Number(cat.id);
						const teaserPacks = cat.packs.slice(0, 2).map(function (p) {
							return p.totalSessions + '-session pack (' + money(p.price, sym) + ')';
						});
						html += '<p class="awbf-packs-teaser">Coming often? Save with ' +
							(teaserPacks.length ? 'a ' + esc(teaserPacks.join(' or an ')) : 'session packs') + '. ' +
							'<button type="button" class="awbf-text-link" data-toggle-packs="' + cat.id + '" aria-expanded="' + (packsOpen ? 'true' : 'false') + '">' +
							(packsOpen ? 'Hide packs' : 'See packs') + '</button></p>';

						if (packsOpen) {
							html += renderPacksDrawer(cat, sym);
						}
					}

					html += '</div>'; // .awbf-category__panel
				}
				html += '</div>'; // .awbf-category
			});

			html += '</section>';

			// Bottom-of-page next step CTA (mirrors the right-hand sidebar CTA)
			const mainEnt = getSelectedEntity();
			const mainCtaLabel = (mainEnt && selection && selection.kind === 'package' && Number(mainEnt.maximumScheduled) === 0)
				? 'Continue to payment'
				: 'Pick a time';
			html += '<div class="awbf-time-actions">';
			html += '<button type="button" class="awbf-btn awbf-btn--primary" data-awbf-continue="main"' + (!mainEnt ? ' disabled' : '') + '>' +
				esc(mainCtaLabel) + ' <span aria-hidden="true">&rarr;</span></button>';
			html += '</div>';

			html += '</div>'; // .awbf-main

			// Sticky Right-Hand "Your Session" Sidebar
			html += '<aside class="awbf-sidebar" aria-label="Selected session summary">';
			html += renderSummaryCard(sym, quote, author);
			html += '</aside>';

			html += '</div>'; // .awbf-layout

			// Mobile Sticky Bottom Bar
			const ent = getSelectedEntity();
			if (ent) {
				const total = calcSelectionTotal();
				const ctaLabel = (selection.kind === 'package' && Number(ent.maximumScheduled) === 0)
					? 'Continue to payment'
					: 'Pick a time';
				html += '<div class="awbf-mobile-bar">';
				html += '<div><div class="awbf-service-row__name">' + esc(ent.name) + '</div>' +
					'<div class="awbf-service-row__sub">' + esc(money(total, sym)) + '</div></div>';
				html += '<button type="button" class="awbf-btn awbf-btn--primary" data-awbf-continue="mobile">' + esc(ctaLabel) + ' <span aria-hidden="true">&rarr;</span></button>';
				html += '</div>';
			}

			contentEl.innerHTML = html;
			bindEvents();
			restoreFocus(focusSel);
			if (opts && opts.announce) {
				announce(opts.announce);
			}
		}

		function renderPacksDrawer(cat, sym) {
			// Group packs by their primary service; prioritize the currently selected service first.
			const selectedSvcId = (selection && selection.kind === 'service') ? Number(selection.id) : 0;
			const groups = {};
			(cat.packs || []).forEach(function (pkg) {
				const key = (pkg.bookable && pkg.bookable[0]) ? pkg.bookable[0].serviceName : cat.name;
				const svcId = (pkg.bookable && pkg.bookable[0]) ? Number(pkg.bookable[0].serviceId) : 0;
				if (!groups[key]) {
					groups[key] = { title: key, priority: svcId === selectedSvcId ? 0 : 1, packs: [] };
				}
				groups[key].packs.push(pkg);
			});

			const ordered = Object.values(groups).sort(function (a, b) { return a.priority - b.priority; });
			let out = '<div class="awbf-packs-drawer">';
			ordered.forEach(function (g) {
				out += '<div class="awbf-packs-group">';
				out += '<p class="awbf-packs-group__title">' + esc(g.title) + '</p>';
				g.packs.forEach(function (pkg) {
					const isSel = selection && selection.kind === 'package' && Number(selection.id) === Number(pkg.id);
					const saveBadge = pkg.savingsPercent > 0
						? '<span class="awbf-pack-badge">Save ' + pkg.savingsPercent + '%</span>'
						: '';
					out += '<button type="button" class="awbf-pack-card' + (isSel ? ' is-selected' : '') + '" data-select-package="' + pkg.id + '" aria-pressed="' + (isSel ? 'true' : 'false') + '">';
					out += '<div><div class="awbf-service-row__name">' + esc(pkg.name) + saveBadge +
						(isSel ? '<span class="awbf-selected-badge">✓ Selected</span>' : '') + '</div>' +
						'<div class="awbf-service-row__sub">' + pkg.totalSessions + ' sessions · ' + esc(money(pkg.perSessionPrice, sym)) + ' each</div></div>';
					out += '<div class="awbf-service-row__price">' + esc(money(pkg.price, sym)) + '</div>';
					out += '</button>';
				});
				out += '</div>';
			});
			out += '</div>';
			return out;
		}

		function renderSummaryCard(sym, quote, author) {
			const ent = getSelectedEntity();
			if (!ent) {
				return '<div class="awbf-summary-card"><div class="awbf-summary-card__body"><p class="awbf-eyebrow">YOUR SESSION</p><p class="awbf-summary-card__desc">Select an offer, session, or pack on the left to see details and pick a time.</p></div></div>';
			}

			const total = calcSelectionTotal();
			const comparePrice = selection.kind === 'package'
				? (Number(ent.regularPrice) > Number(ent.price) ? ent.regularPrice : null)
				: (ent.comparePrice || null);
			const priceLabel = ent.isIntro ? 'First-visit price' : (selection.kind === 'package' ? 'Pack total' : 'Session price');
			const ctaLabel = (selection.kind === 'package' && Number(ent.maximumScheduled) === 0)
				? 'Continue to payment'
				: 'Pick a time';

			let html = '<div class="awbf-summary-card">';
			if (ent.image) {
				html += '<img class="awbf-summary-card__img" src="' + esc(ent.image) + '" alt="" />';
			}
			html += '<div class="awbf-summary-card__body">';
			html += '<p class="awbf-eyebrow">YOUR SESSION</p>';
			html += '<h2 class="awbf-summary-card__title">' + esc(ent.name) + '</h2>';
			if (ent.shortDesc || ent.durationLabel) {
				html += '<p class="awbf-summary-card__desc">' + esc(ent.shortDesc || ent.durationLabel) + '</p>';
			}

			// List chosen extras / guests
			if (selection.kind === 'service') {
				const chosenItems = [];
				if ((selection.persons || 1) > 1) {
					chosenItems.push(selection.persons + ' guests');
				}
				(ent.extras || []).forEach(function (ex) {
					if (selection.extras && selection.extras[ex.id] > 0) {
						chosenItems.push(ex.name + ' (+' + money(ex.price, sym) + ')');
					}
				});
				if (chosenItems.length) {
					html += '<ul class="awbf-summary-card__extras">' +
						chosenItems.map(function (t) { return '<li>' + esc(t) + '</li>'; }).join('') +
						'</ul>';
				}
			} else if (selection.kind === 'package') {
				html += '<p class="awbf-summary-card__desc">' + ent.totalSessions + ' sessions · ' + esc(money(ent.perSessionPrice, sym)) + ' each</p>';
			}

			html += '<div class="awbf-summary-card__price-row">';
			html += '<span class="awbf-summary-card__price-label">' + esc(priceLabel) + '</span>';
			html += '<span class="awbf-summary-card__price">' +
				(comparePrice ? '<span class="awbf-price-compare">' + esc(money(comparePrice, sym)) + '</span>' : '') +
				esc(money(total, sym)) + '</span>';
			html += '</div>';

			html += '<button type="button" class="awbf-btn awbf-btn--primary awbf-btn--full" data-awbf-continue="sidebar">' +
				esc(ctaLabel) + ' <span aria-hidden="true">&rarr;</span></button>';

			if (quote) {
				html += '<div class="awbf-summary-card__review">' +
					'<div class="awbf-stars" aria-label="5 out of 5 stars">★★★★★</div>' +
					'<p class="awbf-review-quote">“' + esc(quote) + '”</p>' +
					(author ? '<div class="awbf-review-author">' + esc(author) + '</div>' : '') +
					'</div>';
			}

			html += '</div></div>';
			return html;
		}

		function bindEvents() {
			const sym = (catalog && catalog.currencySymbol) || '$';

			contentEl.querySelectorAll('[data-toggle-cat]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const cid = parseInt(btn.dataset.toggleCat, 10);
					const opening = openCatId !== cid;
					openCatId = opening ? cid : 0;
					if (openCatId !== openPacksCatId) {
						openPacksCatId = 0;
					}
					const catObj = (catalog.categories || []).find(function (c) { return Number(c.id) === cid; });
					const msg = catObj
						? (opening ? ('Expanded ' + catObj.name + ', ' + (catObj.services || []).length + ' options.') : ('Collapsed ' + catObj.name + '.'))
						: '';
					render({ focusSelector: '[data-toggle-cat="' + cid + '"]', announce: msg });
				});
			});

			contentEl.querySelectorAll('[data-select-service]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const sid = parseInt(btn.dataset.selectService, 10);
					const cls = btn.classList.contains('awbf-intro-card') ? '.awbf-intro-card' : '.awbf-service-row__btn';
					const svc = (catalog.introOffers || []).find(function (s) { return Number(s.id) === sid; }) ||
						(catalog.allServices && catalog.allServices[sid]);
					if (!selection || selection.kind !== 'service' || Number(selection.id) !== sid) {
						selection = {
							kind: 'service',
							id: sid,
							extras: {},
							persons: svc ? (svc.minCapacity || 1) : 1,
						};
						const msg = svc
							? ('Selected ' + svc.name + ', ' + money(calcSelectionTotal(), sym) + '.')
							: 'Session selected.';
						render({ focusSelector: cls + '[data-select-service="' + sid + '"]', announce: msg });
					}
				});
			});

			contentEl.querySelectorAll('[data-select-package]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const pid = parseInt(btn.dataset.selectPackage, 10);
					selection = { kind: 'package', id: pid };
					const pkg = catalog.allPackages && catalog.allPackages[pid];
					const msg = pkg
						? ('Selected ' + pkg.name + ', ' + money(pkg.price, sym) + '.')
						: 'Session pack selected.';
					render({ focusSelector: '[data-select-package="' + pid + '"]', announce: msg });
				});
			});

			contentEl.querySelectorAll('[data-toggle-packs]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const cid = parseInt(btn.dataset.togglePacks, 10);
					const opening = openPacksCatId !== cid;
					openPacksCatId = opening ? cid : 0;
					render({
						focusSelector: '[data-toggle-packs="' + cid + '"]',
						announce: opening ? 'Session packs shown.' : 'Session packs hidden.',
					});
				});
			});

			contentEl.querySelectorAll('[data-toggle-extra]').forEach(function (chk) {
				chk.addEventListener('change', function () {
					const eid = parseInt(chk.dataset.toggleExtra, 10);
					if (!selection || selection.kind !== 'service') { return; }
					selection.extras = selection.extras || {};
					selection.extras[eid] = chk.checked ? 1 : 0;
					render({
						focusSelector: '[data-toggle-extra="' + eid + '"]',
						announce: 'Total updated to ' + money(calcSelectionTotal(), sym) + '.',
					});
				});
			});

			contentEl.querySelectorAll('[data-persons-delta]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const delta = parseInt(btn.dataset.personsDelta, 10);
					const ent = getSelectedEntity();
					if (!ent || !selection) { return; }
					const next = (selection.persons || 1) + delta;
					selection.persons = Math.max(ent.minCapacity || 1, Math.min(ent.maxCapacity || 1, next));
					render({
						focusSelector: '[data-persons-delta="' + delta + '"]',
						announce: selection.persons + (selection.persons === 1 ? ' guest' : ' guests') + ', total ' + money(calcSelectionTotal(), sym) + '.',
					});
				});
			});

			contentEl.querySelectorAll('[data-awbf-continue]').forEach(function (btn) {
				btn.addEventListener('click', handleContinue);
			});
		}

		// Load state + catalog in parallel
		const catalogUrl = window.awbfConfig.ajaxUrl + '?action=awbf_catalog' + (excludeCategories ? '&exclude_categories=' + encodeURIComponent(excludeCategories) : '');
		Promise.all([
			fetch(window.awbfConfig.ajaxUrl + '?action=awbf_state', { credentials: 'same-origin' }).then(function (r) { return r.json(); }),
			fetch(catalogUrl, { credentials: 'same-origin' }).then(function (r) { return r.json(); }),
		])
			.then(function (results) {
				visitor = results[0] && results[0].success ? results[0].data : {};
				catalog = results[1] && results[1].success ? results[1].data : null;

				// Redirect logged-out visitor to Start page if guest booking is disabled.
				if (visitor && !visitor.loggedIn && !visitor.isStaff && !visitor.allowGuestBooking && visitor.startPageUrl) {
					window.location.href = visitor.startPageUrl;
					return;
				}

				if (!catalog) {
					contentEl.innerHTML = '<div class="awbf-error" role="alert">Unable to load booking catalog. Please refresh the page.</div>';
					return;
				}

				// Pick sensible default selection + open category.
				if (preselectId > 0 && catalog.allServices && catalog.allServices[preselectId]) {
					const svc = catalog.allServices[preselectId];
					selection = { kind: 'service', id: preselectId, extras: {}, persons: svc.minCapacity || 1 };
					openCatId = svc.categoryId;
				} else if (showIntrosAttr !== 'off' && catalog.introOffers && catalog.introOffers.length > 0) {
					const defIntro = catalog.introOffers[Math.min(1, catalog.introOffers.length - 1)];
					selection = { kind: 'service', id: defIntro.id, extras: {}, persons: defIntro.minCapacity || 1 };
					if (catalog.categories && catalog.categories[0]) {
						openCatId = catalog.categories[0].id;
					}
				} else if (catalog.categories && catalog.categories[0]) {
					openCatId = catalog.categories[0].id;
					const firstSvc = catalog.categories[0].services && catalog.categories[0].services[0];
					if (firstSvc) {
						selection = { kind: 'service', id: firstSvc.id, extras: {}, persons: firstSvc.minCapacity || 1 };
					}
				}

				render();
			})
			.catch(function () {
				contentEl.innerHTML = '<div class="awbf-error" role="alert">Unable to load sessions right now. Please refresh and try again.</div>';
			});
	}

	function boot() {
		document.querySelectorAll('[data-awbf-sessions="1"]').forEach(initSessions);
	}

	window.addEventListener('pageshow', function (evt) {
		if (!evt.persisted) {
			return;
		}
		document.querySelectorAll('[data-awbf-sessions="1"] [data-awbf-continue]').forEach(function (btn) {
			btn.disabled = false;
			if (btn.textContent && btn.textContent.indexOf('Loading') !== -1) {
				btn.innerHTML = 'Pick a time <span aria-hidden="true">&rarr;</span>';
			}
		});
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
