/* global awbfConfig */
(function () {
	'use strict';

	if (typeof window.awbfConfig === 'undefined') {
		return;
	}

	let cachedStatePromise = null;

	function getState() {
		if (!cachedStatePromise) {
			cachedStatePromise = fetch(
				window.awbfConfig.ajaxUrl + '?action=awbf_state',
				{ credentials: 'same-origin' }
			)
				.then(function (res) { return res.json(); })
				.then(function (json) { return json && json.success ? json.data : null; })
				.catch(function () { return null; });
		}
		return cachedStatePromise;
	}

	function formatPrice(val) {
		const num = Number(val);
		if (Number.isNaN(num)) {
			return '';
		}
		const sym = window.awbfConfig.currencySymbol || '$';
		return sym + (Number.isInteger(num) ? String(num) : num.toFixed(2));
	}

	function renderSummaryHtml(data) {
		const img = data.image
			? '<img class="awbf-start__summary-img" src="' + escapeAttr(data.image) + '" alt="" />'
			: '';
		const compare = data.comparePrice
			? '<span class="awbf-price-compare">' + escapeHtml(formatPrice(data.comparePrice)) + '</span>'
			: '';
		return (
			img +
			'<div class="awbf-start__summary-meta">' +
				'<div class="awbf-start__summary-name">' + escapeHtml(data.name || '') + '</div>' +
				(data.subtitle ? '<div class="awbf-start__summary-sub">' + escapeHtml(data.subtitle) + '</div>' : '') +
			'</div>' +
			'<div class="awbf-start__summary-price">' + compare + escapeHtml(formatPrice(data.price)) + '</div>'
		);
	}

	function fetchSummary(type, id) {
		const param = type === 'package' ? 'package_id=' + encodeURIComponent(id) : 'service_id=' + encodeURIComponent(id);
		return fetch(
			window.awbfConfig.ajaxUrl + '?action=awbf_offer_summary&' + param,
			{ credentials: 'same-origin' }
		)
			.then(function (res) { return res.json(); })
			.then(function (json) { return json && json.success ? json.data : null; })
			.catch(function () { return null; });
	}

	function hydrateStandaloneSummaries() {
		document.querySelectorAll('.awbf-standalone-summary[data-awbf-offer-summary]').forEach(function (el) {
			const sid = parseInt(el.dataset.serviceId || '0', 10);
			const pid = parseInt(el.dataset.packageId || '0', 10);
			if (sid > 0) {
				fetchSummary('service', sid).then(function (data) {
					if (data) {
						el.innerHTML = renderSummaryHtml(data);
						el.hidden = false;
					}
				});
			} else if (pid > 0) {
				fetchSummary('package', pid).then(function (data) {
					if (data) {
						el.innerHTML = renderSummaryHtml(data);
						el.hidden = false;
					}
				});
			}
		});
	}

	function extractTarget(el) {
		if (!el) {
			return null;
		}
		const ds = el.getAttribute('data-awbf-service');
		if (ds && parseInt(ds, 10) > 0) {
			return { type: 'service', id: parseInt(ds, 10) };
		}
		const dp = el.getAttribute('data-awbf-package');
		if (dp && parseInt(dp, 10) > 0) {
			return { type: 'package', id: parseInt(dp, 10) };
		}
		const href = el.getAttribute('href') || '';
		const offerMatch = href.match(/#awbf-offer-(\d+)/);
		if (offerMatch) {
			return { type: 'service', id: parseInt(offerMatch[1], 10) };
		}
		const packMatch = href.match(/#awbf-package-(\d+)/);
		if (packMatch) {
			return { type: 'package', id: parseInt(packMatch[1], 10) };
		}
		return null;
	}

	function buildTimeUrl(target) {
		const base = window.awbfConfig.timePageUrl || '';
		if (!base) {
			return '';
		}
		const url = new URL(base, window.location.origin);
		if (target.type === 'package') {
			url.searchParams.set('awbf_package', String(target.id));
		} else {
			url.searchParams.set('awbf_service', String(target.id));
		}
		return url.toString();
	}

	function escapeHtml(str) {
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function escapeAttr(str) {
		return escapeHtml(str);
	}

	// Expose shared helpers for start.js
	window.awbfHelpers = {
		getState: getState,
		fetchSummary: fetchSummary,
		renderSummaryHtml: renderSummaryHtml,
		formatPrice: formatPrice,
		escapeHtml: escapeHtml,
	};

	// Pre-fetch visitor state quietly so click bypass is instant on logged-in customers.
	let latestState = null;
	getState().then(function (st) {
		latestState = st;
	});

	document.addEventListener('click', function (evt) {
		const trigger = evt.target.closest('[data-awbf-service], [data-awbf-package], a[href*="#awbf-offer-"], a[href*="#awbf-package-"]');
		if (!trigger) {
			return;
		}
		const target = extractTarget(trigger);
		if (!target) {
			return;
		}

		// Already logged-in customer: bypass any Divi 5 login popup and go straight to Pick a Time!
		if (latestState && latestState.loggedIn && !latestState.isStaff) {
			const dest = buildTimeUrl(target);
			if (dest) {
				evt.preventDefault();
				evt.stopImmediatePropagation();
				window.location.href = dest;
				return;
			}
		}

		// Logged out (or Staff): notify any shared Divi 5 popup Start module on the page to hydrate this target.
		document.dispatchEvent(new CustomEvent('awbf:select-offer', { detail: target }));

		// If the link is purely a hash trigger (and no Divi Interaction overrides it), prevent jumping to top.
		const href = trigger.getAttribute('href') || '';
		if (href.indexOf('#awbf-offer-') === 0 || href.indexOf('#awbf-package-') === 0) {
			evt.preventDefault();
		}
	}, true);

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', hydrateStandaloneSummaries);
	} else {
		hydrateStandaloneSummaries();
	}
})();
