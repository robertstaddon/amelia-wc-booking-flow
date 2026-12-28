/* global awbfCheckoutBirthday */
(function () {
	'use strict';

	if (typeof window.awbfCheckoutBirthday === 'undefined' || !window.awbfCheckoutBirthday.promoText) {
		return;
	}

	function injectPromo() {
		if (document.querySelector('.awbf-checkout-birthday-promo')) {
			return true;
		}
		const monthField = document.querySelector('[id*="awbf-birthday-month"], [name*="awbf/birthday-month"]');
		if (!monthField) {
			return false;
		}
		const wrapper = monthField.closest('.wc-block-components-select-input, .wc-block-components-combobox, .form-row') || monthField.parentElement;
		if (!wrapper || !wrapper.parentElement) {
			return false;
		}
		const p = document.createElement('p');
		p.className = 'awbf-checkout-birthday-promo';
		p.textContent = window.awbfCheckoutBirthday.promoText;
		wrapper.parentElement.insertBefore(p, wrapper);
		return true;
	}

	if (!injectPromo()) {
		const observer = new MutationObserver(function () {
			if (injectPromo()) {
				observer.disconnect();
			}
		});
		observer.observe(document.body, { childList: true, subtree: true });
	}
})();
