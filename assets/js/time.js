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

	function pad2(n) {
		return n < 10 ? '0' + n : String(n);
	}

	function formatTime12(hhmm) {
		const parts = String(hhmm).split(':');
		const h = parseInt(parts[0], 10);
		const m = parseInt(parts[1] || '0', 10);
		const ampm = h >= 12 ? 'pm' : 'am';
		const h12 = h % 12 === 0 ? 12 : h % 12;
		return h12 + ':' + pad2(m) + ' ' + ampm;
	}

	function formatDateHeading(ymd) {
		const p = ymd.split('-').map(Number);
		const d = new Date(p[0], p[1] - 1, p[2]);
		return d.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric' });
	}

	function formatDateFull(ymd) {
		const p = ymd.split('-').map(Number);
		const d = new Date(p[0], p[1] - 1, p[2]);
		return d.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
	}

	function getPeriod(hhmm) {
		const h = parseInt(String(hhmm).split(':')[0], 10);
		if (h < 12) { return 'morning'; }
		if (h < 17) { return 'afternoon'; }
		return 'evening';
	}

	/**
	 * Normalize Amelia /slots responses across both classic ({ "09:00": [[providerId, locationId]] })
	 * and Amelia 9.12 structured ({ "09:00": [{ e: providerId, l: locationId }] }) formats.
	 */
	function parseSlotEntry(entry) {
		if (!entry) { return null; }
		if (Array.isArray(entry)) {
			const first = entry[0];
			if (Array.isArray(first)) {
				return { providerId: Number(first[0]), locationId: first[1] ? Number(first[1]) : null };
			}
			if (first && typeof first === 'object') {
				return {
					providerId: Number(first.e || first.providerId || first[0] || 0),
					locationId: (first.l || first.locationId) ? Number(first.l || first.locationId) : null,
				};
			}
			return { providerId: Number(entry[0]), locationId: entry[1] ? Number(entry[1]) : null };
		}
		if (typeof entry === 'object') {
			return {
				providerId: Number(entry.e || entry.providerId || 0),
				locationId: (entry.l || entry.locationId) ? Number(entry.l || entry.locationId) : null,
			};
		}
		return null;
	}

	function initTime(root) {
		const headingText = root.dataset.heading || 'Pick a time.';
		const overrideQuote = root.dataset.reviewQuote || '';
		const overrideAuthor = root.dataset.reviewAuthor || '';

		const params = new URLSearchParams(window.location.search);
		const serviceId = parseInt(params.get('awbf_service') || '0', 10);
		const packageId = parseInt(params.get('awbf_package') || '0', 10);
		const isPackage = packageId > 0;
		let replaceKey = (params.get('awbf_replace') || '').trim();

		const initialExtras = {};
		const rawExtras = params.get('awbf_extras') || '';
		if (rawExtras) {
			rawExtras.split(',').forEach(function (pair) {
				const parts = pair.split(':');
				const eid = parseInt(parts[0], 10);
				const qty = parseInt(parts[1] || '1', 10);
				if (eid > 0 && qty > 0) {
					initialExtras[eid] = qty;
				}
			});
		}

		// Persistent content wrapper + live region for focus preservation and screen-reader feedback.
		root.innerHTML = '<div data-awbf-content><div class="awbf-loading">Loading available times…</div></div>' +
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
			if (el.hasAttribute('data-cal-nav')) {
				return '[data-cal-nav="' + el.dataset.calNav + '"]';
			}
			if (el.hasAttribute('data-pick-date')) {
				return '[data-pick-date="' + el.dataset.pickDate + '"]';
			}
			if (el.hasAttribute('data-period')) {
				return '[data-period="' + el.dataset.period + '"]';
			}
			if (el.hasAttribute('data-pick-time')) {
				return '[data-pick-time="' + el.dataset.pickTime + '"]';
			}
			if (el.hasAttribute('data-remove-pack-slot')) {
				return '[data-remove-pack-slot="' + el.dataset.removePackSlot + '"]';
			}
			if (el.hasAttribute('data-pack-service-select')) {
				return '[data-pack-service-select]';
			}
			if (el.hasAttribute('data-toggle-extras-bar')) {
				return '[data-toggle-extras-bar]';
			}
			if (el.hasAttribute('data-toggle-extra')) {
				return '[data-toggle-extra="' + el.dataset.toggleExtra + '"]';
			}
			if (el.hasAttribute('data-persons-delta')) {
				return '[data-persons-delta="' + el.dataset.personsDelta + '"]';
			}
			if (el.hasAttribute('data-submit-booking')) {
				return '[data-submit-booking="' + (el.dataset.submitBooking || 'main') + '"]';
			}
			if (el.hasAttribute('data-skip-pack-schedule')) {
				return '[data-skip-pack-schedule="' + (el.dataset.skipPackSchedule || 'main') + '"]';
			}
			return '';
		}

		function restoreFocus(selector) {
			if (!selector) {
				return;
			}
			let target = contentEl.querySelector(selector);
			if (!target || target.disabled) {
				if (selector === '[data-cal-nav="-1"]') {
					target = contentEl.querySelector('[data-cal-nav="1"]');
				} else if (selector.indexOf('data-persons-delta="-1"') !== -1) {
					target = contentEl.querySelector('[data-persons-delta="1"]');
				} else if (selector.indexOf('data-persons-delta="1"') !== -1) {
					target = contentEl.querySelector('[data-persons-delta="-1"]');
				} else if (selector.indexOf('data-pick-time') !== -1) {
					target = contentEl.querySelector('[data-pick-time]:not(:disabled)') ||
						contentEl.querySelector('[data-submit-booking="main"]:not(:disabled)');
				} else if (selector.indexOf('data-remove-pack-slot') !== -1) {
					target = contentEl.querySelector('[data-remove-pack-slot]') ||
						contentEl.querySelector('[data-pick-date]:not(:disabled)') ||
						contentEl.querySelector('[data-submit-booking="main"]');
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
		let entity = null;
		let extras = initialExtras;
		let persons = Math.max(1, parseInt(params.get('awbf_persons') || '1', 10));
		let extrasExpanded = false;

		// For packages: active bookable service being scheduled & list of picked appointments
		let activePackServiceId = 0;
		let pickedSlots = []; // [{ serviceId, serviceName, date, time, providerId, locationId }]

		// Single-service picked slot
		let selectedDate = '';
		let selectedTime = '';
		let selectedPeriod = 'morning';
		let viewYear = new Date().getFullYear();
		let viewMonth = new Date().getMonth(); // 0-indexed
		let slotsByDate = {}; // { 'YYYY-MM-DD': { 'HH:MM': { providerId, locationId } } }
		let loadingSlots = false;
		let submitting = false;
		let errorMsg = '';

		function activeServiceObj() {
			if (!isPackage) {
				return entity;
			}
			return catalog && catalog.allServices ? catalog.allServices[activePackServiceId] || null : null;
		}

		function calcTotalPrice() {
			if (!entity) { return 0; }
			if (isPackage) {
				return Number(entity.price || 0);
			}
			let total = Number(entity.price || 0) * (entity.aggregatedPrice ? persons : 1);
			(entity.extras || []).forEach(function (ex) {
				const q = extras[ex.id] || 0;
				if (q > 0) {
					const agg = ex.aggregatedPrice !== null && ex.aggregatedPrice !== undefined ? ex.aggregatedPrice : entity.aggregatedPrice;
					total += Number(ex.price || 0) * q * (agg ? persons : 1);
				}
			});
			return Math.round(total * 100) / 100;
		}

		function packageServiceScheduledCount(sid) {
			return pickedSlots.filter(function (s) { return Number(s.serviceId) === Number(sid); }).length;
		}

		function canAddMorePackSlots() {
			if (!isPackage || !entity) { return false; }
			if (pickedSlots.length >= Number(entity.maximumScheduled || 0)) {
				return false;
			}
			if (!entity.sharedCapacity) {
				const b = (entity.bookable || []).find(function (x) { return Number(x.serviceId) === Number(activePackServiceId); });
				if (b && packageServiceScheduledCount(b.serviceId) >= Math.min(Number(b.maximumScheduled), Number(b.quantity))) {
					return false;
				}
			}
			return true;
		}

		function packMeetsMinimum() {
			if (!isPackage || !entity) { return false; }
			if (entity.sharedCapacity) {
				return pickedSlots.length >= Number(entity.minimumScheduled || 0);
			}
			return (entity.bookable || []).every(function (b) {
				return packageServiceScheduledCount(b.serviceId) >= Number(b.minimumScheduled || 0);
			});
		}

		function fetchMonthSlots(year, month, autoAdvanceRemaining) {
			const svc = activeServiceObj();
			if (!svc) {
				return;
			}
			const remaining = typeof autoAdvanceRemaining === 'number' ? autoAdvanceRemaining : 0;
			loadingSlots = true;
			errorMsg = '';
			render();

			const startDate = new Date(year, month, 1);
			const endDate = new Date(year, month + 1, 0);
			const today = new Date();
			const effectiveStart = (year === today.getFullYear() && month === today.getMonth()) ? today : startDate;

			const startStr = effectiveStart.getFullYear() + '-' + pad2(effectiveStart.getMonth() + 1) + '-' + pad2(effectiveStart.getDate()) + ' 00:00:00';
			const endStr = endDate.getFullYear() + '-' + pad2(endDate.getMonth() + 1) + '-' + pad2(endDate.getDate()) + ' 23:59:59';

			const qs = new URLSearchParams();
			qs.set('serviceId', String(svc.id));
			qs.set('page', 'booking');
			qs.set('persons', String(isPackage ? 1 : persons));
			qs.set('startDateTime', startStr);
			qs.set('endDateTime', endStr);
			qs.set('group', '1');
			if (catalog.timezone) {
				qs.set('timeZone', catalog.timezone);
			}

			if (!isPackage) {
				const chosenExtras = [];
				Object.keys(extras).forEach(function (eid) {
					if (extras[eid] > 0) {
						chosenExtras.push({ id: Number(eid), quantity: Number(extras[eid]) });
					}
				});
				if (chosenExtras.length) {
					qs.set('extras', JSON.stringify(chosenExtras));
				}
			}

			if (svc.providerIds && svc.providerIds.length > 0) {
				svc.providerIds.forEach(function (pid) {
					qs.append('providerIds[]', String(pid));
				});
			}

			fetch(catalog.ameliaApiUrl + '&call=/slots&' + qs.toString(), { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (json) {
					const rawSlots = (json && json.data && json.data.slots) ? json.data.slots : {};
					const normalized = {};
					Object.keys(rawSlots).forEach(function (ymd) {
						const dayMap = rawSlots[ymd] || {};
						const times = {};
						Object.keys(dayMap).forEach(function (hhmm) {
							const parsed = parseSlotEntry(dayMap[hhmm]);
							if (parsed && parsed.providerId > 0) {
								times[hhmm] = parsed;
							}
						});
						if (Object.keys(times).length > 0) {
							normalized[ymd] = times;
						}
					});
					slotsByDate = normalized;

					const availDates = Object.keys(slotsByDate).sort();
					if (availDates.length === 0 && remaining > 0) {
						const nextMonthDate = new Date(year, month + 1, 1);
						viewYear = nextMonthDate.getFullYear();
						viewMonth = nextMonthDate.getMonth();
						selectedDate = '';
						selectedTime = '';
						fetchMonthSlots(viewYear, viewMonth, remaining - 1);
						return;
					}

					loadingSlots = false;
					if (!selectedDate || !slotsByDate[selectedDate]) {
						selectedDate = availDates[0] || '';
						selectedTime = '';
					}
					if (selectedDate && slotsByDate[selectedDate]) {
						const times = Object.keys(slotsByDate[selectedDate]).sort();
						if (times.length > 0) {
							// Auto-switch period tab if current tab has no slots on selected date
							const hasInPeriod = times.some(function (t) { return getPeriod(t) === selectedPeriod; });
							if (!hasInPeriod) {
								selectedPeriod = getPeriod(times[0]);
							}
						}
					}
					render();
				})
				.catch(function () {
					loadingSlots = false;
					errorMsg = 'Could not load available times. Please try again.';
					render();
				});
		}

		function submitBooking(skipScheduling) {
			if (submitting) { return; }
			submitting = true;
			errorMsg = '';
			render();

			const fd = new FormData();
			fd.append('action', 'awbf_validate_handoff');
			if (isPackage) {
				fd.append('package_id', String(entity.id));
			} else {
				fd.append('service_id', String(entity.id));
			}
			if (replaceKey) {
				fd.append('replace_key', replaceKey);
			}

			fetch(window.awbfConfig.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
				.then(function (r) { return r.json(); })
				.then(function (val) {
					if (!val || !val.success) {
						if (val && val.data && val.data.redirect_url) {
							window.location.href = val.data.redirect_url;
							return null;
						}
						throw new Error((val && val.data && val.data.message) || 'Eligibility check failed.');
					}
					if (val.data && val.data.replaced_cart_item) {
						replaceKey = '';
					}

					let payload;
					if (isPackage) {
						const rules = (entity.bookable || []).map(function (b) {
							return { serviceId: b.serviceId, providerId: null, locationId: null };
						});
						const slotsToBook = skipScheduling ? [] : pickedSlots.map(function (s) {
							return {
								serviceId: s.serviceId,
								providerId: s.providerId,
								locationId: s.locationId,
								bookingStart: s.date + ' ' + s.time,
								notifyParticipants: 1,
								utcOffset: null,
							};
						});
						payload = {
							type: 'package',
							packageId: entity.id,
							packageRules: rules,
							package: slotsToBook,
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
					} else {
						const slotMeta = slotsByDate[selectedDate] && slotsByDate[selectedDate][selectedTime];
						if (!slotMeta) {
							throw new Error('Please choose an available time slot.');
						}
						const chosenExtras = [];
						Object.keys(extras).forEach(function (eid) {
							if (extras[eid] > 0) {
								chosenExtras.push({ extraId: Number(eid), quantity: Number(extras[eid]) });
							}
						});
						payload = {
							type: 'appointment',
							serviceId: entity.id,
							providerId: slotMeta.providerId,
							locationId: slotMeta.locationId,
							bookingStart: selectedDate + ' ' + selectedTime,
							notifyParticipants: 1,
							recurring: [],
							package: [],
							bookings: [{
								customer: val.data.customer,
								customFields: '{}',
								persons: persons,
								extras: chosenExtras,
								deposit: false,
								duration: entity.duration,
								utcOffset: null,
							}],
							payment: { gateway: 'wc', currency: catalog.currencyCode || 'USD', data: {} },
							componentProps: { appointment: { bookings: [{ customFields: {} }] } },
							returnUrl: window.location.href,
						};
					}

					return fetch(catalog.ameliaApiUrl + '&call=/payment/wc', {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify(payload),
					}).then(function (r) { return r.json(); });
				})
				.then(function (am) {
					if (!am) { return; }
					if (am.data && am.data.cartUrl) {
						window.location.href = am.data.cartUrl;
						return;
					}
					if (am.data && am.data.timeSlotUnavailable) {
						submitting = false;
						errorMsg = 'That time was just taken. We refreshed the available times below — please pick another slot.';
						selectedTime = '';
						fetchMonthSlots(viewYear, viewMonth);
						return;
					}
					if (am.message && !am.data) {
						throw new Error(am.message);
					}
					if (catalog.checkoutUrl) {
						window.location.href = catalog.checkoutUrl;
						return;
					}
					throw new Error('Could not redirect to checkout.');
				})
				.catch(function (err) {
					submitting = false;
					errorMsg = (err && err.message) || 'Could not reserve this time. Please try again.';
					render();
				});
		}

		function renderCalendar() {
			const first = new Date(viewYear, viewMonth, 1);
			const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
			const startDow = (first.getDay() + 6) % 7; // Monday = 0
			const monthLabel = first.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
			const now = new Date();
			const canPrev = (viewYear > now.getFullYear()) || (viewYear === now.getFullYear() && viewMonth > now.getMonth());

			let html = '<div class="awbf-calendar">';
			html += '<div class="awbf-calendar__head">';
			html += '<span class="awbf-calendar__month">' + esc(monthLabel) + '</span>';
			html += '<div class="awbf-calendar__nav">' +
				'<button type="button" class="awbf-calendar__nav-btn" data-cal-nav="-1" aria-label="Previous month" ' + (!canPrev ? 'disabled' : '') + '>&lsaquo;</button>' +
				'<button type="button" class="awbf-calendar__nav-btn" data-cal-nav="1" aria-label="Next month">&rsaquo;</button>' +
				'</div></div>';

			html += '<div class="awbf-calendar__weekdays">' +
				['MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN'].map(function (d) { return '<span>' + d + '</span>'; }).join('') +
				'</div>';

			html += '<div class="awbf-calendar__days">';
			for (let i = 0; i < startDow; i++) {
				html += '<span></span>';
			}
			for (let day = 1; day <= daysInMonth; day++) {
				const ymd = viewYear + '-' + pad2(viewMonth + 1) + '-' + pad2(day);
				const hasSlots = !!slotsByDate[ymd];
				const isSel = selectedDate === ymd;
				const fullDate = formatDateFull(ymd);
				html += '<button type="button" class="awbf-calendar__day' +
					(hasSlots ? ' is-available' : '') +
					(isSel ? ' is-selected' : '') + '" ' +
					'aria-label="' + esc(fullDate + (hasSlots ? '' : ', no available times')) + '" ' +
					(hasSlots ? 'aria-pressed="' + (isSel ? 'true' : 'false') + '" data-pick-date="' + ymd + '"' : 'disabled') + '>' + day + '</button>';
			}
			html += '</div></div>';
			return html;
		}

		function renderSlotsPanel() {
			if (loadingSlots) {
				return '<div class="awbf-loading">Checking live availability…</div>';
			}
			if (!selectedDate || !slotsByDate[selectedDate]) {
				return '<p class="awbf-subheading">No available times in this month. Try the next month using the arrow above.</p>';
			}

			const allTimes = Object.keys(slotsByDate[selectedDate]).sort();
			const byPeriod = { morning: [], afternoon: [], evening: [] };
			allTimes.forEach(function (t) { byPeriod[getPeriod(t)].push(t); });

			const visibleTimes = byPeriod[selectedPeriod] || [];

			let html = '<h2 class="awbf-section-title">' + esc(formatDateHeading(selectedDate)) + '</h2>';
			html += '<div class="awbf-period-tabs" role="tablist" aria-label="Time of day">';
			[
				{ key: 'morning', label: 'Morning' },
				{ key: 'afternoon', label: 'Afternoon' },
				{ key: 'evening', label: 'Evening' },
			].forEach(function (tab) {
				const active = selectedPeriod === tab.key;
				const count = byPeriod[tab.key].length;
				html += '<button type="button" role="tab" id="awbf-tab-' + tab.key + '" aria-controls="awbf-slot-panel" aria-selected="' + (active ? 'true' : 'false') + '" class="awbf-period-tab' + (active ? ' is-active' : '') + '" data-period="' + tab.key + '"' + (count === 0 ? ' disabled' : '') + '>' + tab.label + '</button>';
			});
			html += '</div>';

			html += '<div id="awbf-slot-panel" role="tabpanel" aria-labelledby="awbf-tab-' + esc(selectedPeriod) + '">';
			if (visibleTimes.length === 0) {
				html += '<p class="awbf-subheading">No times in this part of the day. Try another tab above.</p>';
			} else {
				html += '<div class="awbf-slot-grid">';
				visibleTimes.forEach(function (t) {
					const alreadyPicked = isPackage && pickedSlots.some(function (s) {
						return s.date === selectedDate && s.time === t;
					});
					const isSel = !isPackage && selectedTime === t;
					const timeText = formatTime12(t);
					html += '<button type="button" class="awbf-slot-btn' + (isSel ? ' is-selected' : '') + '" data-pick-time="' + esc(t) + '" ' +
						'aria-pressed="' + ((isSel || alreadyPicked) ? 'true' : 'false') + '" ' +
						(alreadyPicked ? 'aria-label="' + esc(timeText + ', already scheduled') + '" disabled' : '') + '>' +
						esc(timeText) + (alreadyPicked ? ' <span aria-hidden="true">✓</span>' : '') + '</button>';
				});
				html += '</div>';
			}
			html += '</div>';

			const svc = activeServiceObj();
			html += '<p class="awbf-footnote">Start times shown in ' + esc(catalog.timezoneLabel || 'local time') + '.' +
				(svc && svc.durationLabel ? ' Your session runs ' + esc(svc.durationLabel) + '.' : '') + '</p>';

			return html;
		}

		function render(opts) {
			const focusSel = (opts && opts.focusSelector) || getFocusSelector(document.activeElement);
			const sym = catalog.currencySymbol || '$';
			const quote = overrideQuote || catalog.reviewQuote || '';
			const author = overrideAuthor || catalog.reviewAuthor || '';
			const total = calcTotalPrice();

			let html = '';

			if (visitor && visitor.isStaff) {
				html += '<div class="awbf-notice awbf-notice--staff"><strong>Staff notice:</strong> You are logged in as Staff. Switch into the guest\'s account from the Start page before completing checkout.</div>';
			}

			html += '<div class="awbf-layout">';
			html += '<div class="awbf-main">';
			html += '<h1 class="awbf-heading">' + esc(headingText) + '</h1>';

			// Collapsible Add-ons / Group Count above calendar (for direct/offer links that bypassed Step 2)
			if (!isPackage && ((entity.extras && entity.extras.length > 0) || (entity.bringingAnyone && entity.maxCapacity > 1))) {
				html += '<div class="awbf-pack-service-picker">';
				html += '<button type="button" class="awbf-text-link" data-toggle-extras-bar aria-expanded="' + (extrasExpanded ? 'true' : 'false') + '">' +
					(extrasExpanded ? 'Hide add-ons & guests ▴' : 'Customize add-ons or guests ▾') + '</button>';
				if (extrasExpanded) {
					html += '<div style="margin-top:0.75rem;">';
					if (entity.bringingAnyone && entity.maxCapacity > 1) {
						html += '<div class="awbf-extra-item"><span><strong>Guests</strong> (up to ' + entity.maxCapacity + ')</span>' +
							'<div class="awbf-stepper">' +
							'<button type="button" class="awbf-stepper__btn" data-persons-delta="-1" aria-label="Decrease guests" ' + (persons <= (entity.minCapacity || 1) ? 'disabled' : '') + '>−</button>' +
							'<span aria-live="polite">' + persons + '</span>' +
							'<button type="button" class="awbf-stepper__btn" data-persons-delta="1" aria-label="Increase guests" ' + (persons >= entity.maxCapacity ? 'disabled' : '') + '>+</button>' +
							'</div></div>';
					}
					(entity.extras || []).forEach(function (ex) {
						const qty = extras[ex.id] || 0;
						const durTag = ex.durationLabel ? ' (+' + ex.durationLabel + ')' : '';
						html += '<div class="awbf-extra-item">' +
							'<label><input type="checkbox" data-toggle-extra="' + ex.id + '" ' + (qty > 0 ? 'checked' : '') + ' /> ' +
							'<span>' + esc(ex.name) + esc(durTag) + '</span></label>' +
							'<span>+' + esc(money(ex.price, sym)) + '</span></div>';
					});
					html += '</div>';
				}
				html += '</div>';
			}

			// Package multi-session banner & service selector (for shared-capacity or multi-service packs)
			if (isPackage) {
				const minS = Number(entity.minimumScheduled || 0);
				const maxS = Number(entity.maximumScheduled || 0);
				html += '<div class="awbf-pack-service-picker">';
				html += '<p style="margin:0 0 0.4rem;"><strong>' + pickedSlots.length + ' of ' + entity.totalSessions + ' sessions scheduled</strong> ' +
					'<span style="color:var(--awbf-text-muted);font-size:0.86rem;">(schedule ' +
					(minS === maxS ? String(minS) : minS + '–' + maxS) + ' now; book the rest anytime in My Appointments)</span></p>';

				if (entity.bookable && entity.bookable.length > 1) {
					html += '<div style="margin-top:0.5rem;"><label class="awbf-label" for="awbf-pack-service-select" style="margin-bottom:0.25rem;">Choose session to schedule next:</label>';
					html += '<select id="awbf-pack-service-select" class="awbf-input" data-pack-service-select>';
					entity.bookable.forEach(function (b) {
						html += '<option value="' + b.serviceId + '" ' + (Number(b.serviceId) === Number(activePackServiceId) ? 'selected' : '') + '>' + esc(b.serviceName) + '</option>';
					});
					html += '</select></div>';
				}

				if (!canAddMorePackSlots()) {
					html += '<p class="awbf-footnote" style="margin-top:0.45rem;">Maximum sessions for this purchase are scheduled. Click Continue to payment below or remove a slot in the summary panel.</p>';
				}
				html += '</div>';
			}

			if (errorMsg) {
				html += '<div class="awbf-error" role="alert">' + esc(errorMsg) + '</div>';
			}

			if (!isPackage || canAddMorePackSlots()) {
				html += renderCalendar();
				html += renderSlotsPanel();
			}

			// Primary Actions (shared state for both bottom of page and right sidebar)
			const canSubmitBooking = isPackage ? packMeetsMinimum() : (!!selectedDate && !!selectedTime);
			const canSkipPack = isPackage && Number(entity.minimumScheduled || 0) === 0 && pickedSlots.length === 0;
			const submitBtnLabel = submitting ? 'Reserving…' : 'Continue to payment &rarr;';

			html += '<div class="awbf-time-actions">';
			html += '<button type="button" class="awbf-btn awbf-btn--primary" data-submit-booking="main" ' + (!canSubmitBooking || submitting ? 'disabled' : '') + '>' +
				submitBtnLabel + '</button>';
			if (canSkipPack) {
				html += '<button type="button" class="awbf-btn awbf-btn--secondary" data-skip-pack-schedule="main" ' + (submitting ? 'disabled' : '') + '>Skip scheduling &amp; book later</button>';
			}
			if (window.awbfConfig.sessionsPageUrl) {
				html += '<a class="awbf-text-link" href="' + esc(window.awbfConfig.sessionsPageUrl) + '">Back</a>';
			}
			html += '</div>';

			html += '</div>'; // .awbf-main

			// Right-Hand "Your Session" Summary Card
			html += '<aside class="awbf-sidebar" aria-label="Selected session summary">';
			html += '<div class="awbf-summary-card">';
			if (entity.image) {
				html += '<img class="awbf-summary-card__img" src="' + esc(entity.image) + '" alt="" />';
			}
			html += '<div class="awbf-summary-card__body">';
			html += '<p class="awbf-eyebrow">YOUR SESSION</p>';
			html += '<h2 class="awbf-summary-card__title">' + esc(entity.name) + '</h2>';
			if (entity.shortDesc || entity.durationLabel) {
				html += '<p class="awbf-summary-card__desc">' + esc(entity.shortDesc || entity.durationLabel) + '</p>';
			}

			if (!isPackage && selectedDate && selectedTime) {
				html += '<p class="awbf-summary-card__desc"><strong>' + esc(formatDateHeading(selectedDate)) + ' · ' + esc(formatTime12(selectedTime)) + '</strong></p>';
			}

			if (isPackage && pickedSlots.length > 0) {
				html += '<ul class="awbf-pack-slots-list">';
				pickedSlots.forEach(function (s, idx) {
					const removeLabel = 'Remove slot #' + (idx + 1) + ': ' + formatDateHeading(s.date) + ' at ' + formatTime12(s.time);
					html += '<li class="awbf-pack-slot-item">' +
						'<span><strong>#' + (idx + 1) + ':</strong> ' + esc(formatDateHeading(s.date)) + ' · ' + esc(formatTime12(s.time)) +
						(entity.bookable && entity.bookable.length > 1 ? '<br><small>' + esc(s.serviceName) + '</small>' : '') + '</span>' +
						'<button type="button" class="awbf-text-link" data-remove-pack-slot="' + idx + '" aria-label="' + esc(removeLabel) + '">Remove</button>' +
						'</li>';
				});
				html += '</ul>';
			}

			const comparePrice = isPackage
				? (Number(entity.regularPrice) > Number(entity.price) ? entity.regularPrice : null)
				: (entity.comparePrice || null);

			html += '<div class="awbf-summary-card__price-row">';
			html += '<span class="awbf-summary-card__price-label">' + (entity.isIntro ? 'First-visit price' : (isPackage ? 'Pack total' : 'Total')) + '</span>';
			html += '<span class="awbf-summary-card__price">' +
				(comparePrice ? '<span class="awbf-price-compare">' + esc(money(comparePrice, sym)) + '</span>' : '') +
				esc(money(total, sym)) + '</span>';
			html += '</div>';

			html += '<button type="button" class="awbf-btn awbf-btn--primary awbf-btn--full" data-submit-booking="sidebar" ' + (!canSubmitBooking || submitting ? 'disabled' : '') + '>' +
				submitBtnLabel + '</button>';
			if (canSkipPack) {
				html += '<button type="button" class="awbf-btn awbf-btn--secondary awbf-btn--full" style="margin-top:0.5rem;" data-skip-pack-schedule="sidebar" ' + (submitting ? 'disabled' : '') + '>Skip scheduling &amp; book later</button>';
			}

			if (window.awbfConfig.sessionsPageUrl) {
				html += '<p style="margin:0.75rem 0 0;"><a class="awbf-text-link" href="' + esc(window.awbfConfig.sessionsPageUrl) + '">Change session</a></p>';
			}

			if (quote) {
				html += '<div class="awbf-summary-card__review">' +
					'<div class="awbf-stars" aria-label="5 out of 5 stars">★★★★★</div>' +
					'<p class="awbf-review-quote">“' + esc(quote) + '”</p>' +
					(author ? '<div class="awbf-review-author">' + esc(author) + '</div>' : '') +
					'</div>';
			}

			html += '</div></div></aside>';
			html += '</div>';

			contentEl.innerHTML = html;
			bindEvents();
			restoreFocus(focusSel);
			if (opts && opts.announce) {
				announce(opts.announce);
			}
		}

		function bindEvents() {
			contentEl.querySelectorAll('[data-cal-nav]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const delta = parseInt(btn.dataset.calNav, 10);
					const next = new Date(viewYear, viewMonth + delta, 1);
					viewYear = next.getFullYear();
					viewMonth = next.getMonth();
					selectedDate = '';
					selectedTime = '';
					const monthLabel = next.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
					announce('Loading ' + monthLabel + '.');
					fetchMonthSlots(viewYear, viewMonth, 0);
				});
			});

			contentEl.querySelectorAll('[data-pick-date]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					selectedDate = btn.dataset.pickDate;
					selectedTime = '';
					const times = Object.keys(slotsByDate[selectedDate] || {}).sort();
					if (times.length && !times.some(function (t) { return getPeriod(t) === selectedPeriod; })) {
						selectedPeriod = getPeriod(times[0]);
					}
					render({
						focusSelector: '[data-pick-date="' + selectedDate + '"]',
						announce: formatDateHeading(selectedDate) + ' selected, ' + times.length + (times.length === 1 ? ' time available.' : ' times available.'),
					});
				});
			});

			const periodTabs = Array.from(contentEl.querySelectorAll('[data-period]'));
			periodTabs.forEach(function (btn) {
				btn.addEventListener('click', function () {
					selectedPeriod = btn.dataset.period;
					const times = Object.keys(slotsByDate[selectedDate] || {}).filter(function (t) { return getPeriod(t) === selectedPeriod; });
					render({
						focusSelector: '[data-period="' + selectedPeriod + '"]',
						announce: 'Showing ' + times.length + ' ' + selectedPeriod + (times.length === 1 ? ' time.' : ' times.'),
					});
				});
				btn.addEventListener('keydown', function (e) {
					const enabledTabs = periodTabs.filter(function (t) { return !t.disabled; });
					const idx = enabledTabs.indexOf(btn);
					if (idx === -1) { return; }
					let nextIdx = -1;
					if (e.key === 'ArrowRight') {
						nextIdx = (idx + 1) % enabledTabs.length;
					} else if (e.key === 'ArrowLeft') {
						nextIdx = (idx - 1 + enabledTabs.length) % enabledTabs.length;
					} else if (e.key === 'Home') {
						nextIdx = 0;
					} else if (e.key === 'End') {
						nextIdx = enabledTabs.length - 1;
					}
					if (nextIdx !== -1 && enabledTabs[nextIdx]) {
						e.preventDefault();
						selectedPeriod = enabledTabs[nextIdx].dataset.period;
						const times = Object.keys(slotsByDate[selectedDate] || {}).filter(function (t) { return getPeriod(t) === selectedPeriod; });
						render({
							focusSelector: '[data-period="' + selectedPeriod + '"]',
							announce: 'Showing ' + times.length + ' ' + selectedPeriod + (times.length === 1 ? ' time.' : ' times.'),
						});
					}
				});
			});

			contentEl.querySelectorAll('[data-pick-time]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const t = btn.dataset.pickTime;
					const meta = slotsByDate[selectedDate] && slotsByDate[selectedDate][t];
					if (!meta) { return; }

					if (isPackage) {
						if (!canAddMorePackSlots()) { return; }
						const svc = activeServiceObj();
						pickedSlots.push({
							serviceId: svc.id,
							serviceName: svc.name,
							date: selectedDate,
							time: t,
							providerId: meta.providerId,
							locationId: meta.locationId,
						});
						const maxedOut = !canAddMorePackSlots();
						render({
							focusSelector: maxedOut ? '[data-submit-booking="main"]' : '[data-pick-time="' + t + '"]',
							announce: 'Added slot #' + pickedSlots.length + ': ' + formatDateHeading(selectedDate) + ' at ' + formatTime12(t) + '.' +
								(maxedOut ? ' Maximum sessions scheduled. Continue to payment is ready.' : ''),
						});
					} else {
						selectedTime = t;
						render({
							focusSelector: '[data-pick-time="' + t + '"]',
							announce: 'Selected ' + formatDateHeading(selectedDate) + ' at ' + formatTime12(t) + '. Continue to payment is now enabled.',
						});
					}
				});
			});

			contentEl.querySelectorAll('[data-remove-pack-slot]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const idx = parseInt(btn.dataset.removePackSlot, 10);
					const removed = pickedSlots[idx];
					pickedSlots.splice(idx, 1);
					const nextSelector = pickedSlots.length > 0
						? '[data-remove-pack-slot="' + Math.min(idx, pickedSlots.length - 1) + '"]'
						: '[data-pick-date]';
					render({
						focusSelector: nextSelector,
						announce: removed
							? ('Removed ' + formatDateHeading(removed.date) + ' at ' + formatTime12(removed.time) + '.')
							: 'Slot removed.',
					});
				});
			});

			const packSel = contentEl.querySelector('[data-pack-service-select]');
			if (packSel) {
				packSel.addEventListener('change', function () {
					activePackServiceId = parseInt(packSel.value, 10);
					fetchMonthSlots(viewYear, viewMonth, 3);
				});
			}

			const toggleExtrasBar = contentEl.querySelector('[data-toggle-extras-bar]');
			if (toggleExtrasBar) {
				toggleExtrasBar.addEventListener('click', function () {
					extrasExpanded = !extrasExpanded;
					render({
						focusSelector: '[data-toggle-extras-bar]',
						announce: extrasExpanded ? 'Add-ons and guests options expanded.' : 'Add-ons and guests options collapsed.',
					});
				});
			}

			contentEl.querySelectorAll('[data-toggle-extra]').forEach(function (chk) {
				chk.addEventListener('change', function () {
					const eid = parseInt(chk.dataset.toggleExtra, 10);
					extras[eid] = chk.checked ? 1 : 0;
					selectedTime = '';
					fetchMonthSlots(viewYear, viewMonth, 3);
				});
			});

			contentEl.querySelectorAll('[data-persons-delta]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					const delta = parseInt(btn.dataset.personsDelta, 10);
					persons = Math.max(entity.minCapacity || 1, Math.min(entity.maxCapacity || 1, persons + delta));
					selectedTime = '';
					fetchMonthSlots(viewYear, viewMonth, 3);
				});
			});

			contentEl.querySelectorAll('[data-submit-booking]').forEach(function (submitBtn) {
				submitBtn.addEventListener('click', function () { submitBooking(false); });
			});

			contentEl.querySelectorAll('[data-skip-pack-schedule]').forEach(function (skipBtn) {
				skipBtn.addEventListener('click', function () { submitBooking(true); });
			});
		}

		// No service or package in URL -> redirect back to Choose Session.
		if (serviceId <= 0 && packageId <= 0) {
			if (window.awbfConfig.sessionsPageUrl) {
				window.location.href = window.awbfConfig.sessionsPageUrl;
			} else {
				contentEl.innerHTML = '<div class="awbf-error" role="alert">No session selected. Please choose a session first.</div>';
			}
			return;
		}

		Promise.all([
			fetch(window.awbfConfig.ajaxUrl + '?action=awbf_state', { credentials: 'same-origin' }).then(function (r) { return r.json(); }),
			fetch(window.awbfConfig.ajaxUrl + '?action=awbf_catalog', { credentials: 'same-origin' }).then(function (r) { return r.json(); }),
		])
			.then(function (results) {
				visitor = results[0] && results[0].success ? results[0].data : {};
				catalog = results[1] && results[1].success ? results[1].data : null;

				// Logged-out visitor -> send to Start page preserving query param if guest booking disabled.
				if (visitor && !visitor.loggedIn && !visitor.isStaff && !visitor.allowGuestBooking && visitor.startPageUrl) {
					const startUrl = new URL(visitor.startPageUrl, window.location.origin);
					if (isPackage) {
						startUrl.searchParams.set('awbf_package', String(packageId));
					} else {
						startUrl.searchParams.set('awbf_service', String(serviceId));
					}
					window.location.href = startUrl.toString();
					return;
				}

				if (!catalog) {
					contentEl.innerHTML = '<div class="awbf-error" role="alert">Unable to load booking data.</div>';
					return;
				}

				if (isPackage) {
					entity = catalog.allPackages ? catalog.allPackages[packageId] || null : null;
					if (!entity) {
						if (window.awbfConfig.sessionsPageUrl) { window.location.href = window.awbfConfig.sessionsPageUrl; }
						return;
					}
					if (Number(entity.maximumScheduled) === 0) {
						submitBooking(true);
						return;
					}
					activePackServiceId = entity.bookable && entity.bookable[0] ? Number(entity.bookable[0].serviceId) : 0;
				} else {
					const introMatch = (catalog.introOffers || []).find(function (s) { return Number(s.id) === serviceId; });
					entity = introMatch || (catalog.allServices ? catalog.allServices[serviceId] || null : null);

					// Check if requested service is an intro offer the returning guest is not eligible for.
					if (!entity) {
						if (window.awbfConfig.sessionsPageUrl) { window.location.href = window.awbfConfig.sessionsPageUrl; }
						return;
					}

					// Validate intro eligibility server-side upfront via handoff check if needed
					const fd = new FormData();
					fd.append('action', 'awbf_validate_handoff');
					fd.append('service_id', String(serviceId));
					fetch(window.awbfConfig.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
						.then(function (r) { return r.json(); })
						.then(function (v) {
							if (v && !v.success && v.data && v.data.redirect_url) {
								window.location.href = v.data.redirect_url;
							}
						})
						.catch(function () {});

					persons = Math.max(entity.minCapacity || 1, Math.min(entity.maxCapacity || 1, persons));
				}

				fetchMonthSlots(viewYear, viewMonth, 3);
			})
			.catch(function () {
				contentEl.innerHTML = '<div class="awbf-error" role="alert">Unable to load times right now. Please refresh.</div>';
			});
	}

	function boot() {
		document.querySelectorAll('[data-awbf-time="1"]').forEach(initTime);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
