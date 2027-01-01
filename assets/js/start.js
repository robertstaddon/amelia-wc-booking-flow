/* global awbfConfig, awbfHelpers */
(function () {
	'use strict';

	function postAjax(action, fields) {
		const fd = new FormData();
		fd.append('action', action);
		Object.keys(fields).forEach(function (k) {
			if (fields[k] !== undefined && fields[k] !== null) {
				fd.append(k, String(fields[k]));
			}
		});
		return fetch(window.awbfConfig.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: fd,
		}).then(function (res) { return res.json(); });
	}

	function initStartInstance(root) {
		const inPopup = root.dataset.inPopup === '1';
		const showSummary = root.dataset.showSummary === '1';

		let state = {
			serviceId: parseInt(root.dataset.serviceId || '0', 10),
			packageId: parseInt(root.dataset.packageId || '0', 10),
			firstName: '',
			email: '',
			hasPassword: true,
			lostPasswordUrl: '',
			cooldownTimer: null,
		};

		const summaryEl = root.querySelector('[data-awbf-offer-summary]');
		const staffBanner = root.querySelector('[data-awbf-staff-banner]');
		const headingEl = root.querySelector('[data-awbf-start-heading]');
		const subheadingEl = root.querySelector('[data-awbf-start-subheading]');
		const submitLabelEl = root.querySelector('[data-awbf-submit-label]');

		const screens = {
			identify: root.querySelector('[data-awbf-screen="identify"]'),
			otp: root.querySelector('[data-awbf-screen="otp"]'),
			password: root.querySelector('[data-awbf-screen="password"]'),
			staffSwitch: root.querySelector('[data-awbf-screen="staff-switch"]'),
		};

		const identifyForm = root.querySelector('[data-awbf-identify-form]');
		const identifyErr = root.querySelector('[data-awbf-error]');
		const identifyBtn = root.querySelector('[data-awbf-submit-btn]');

		const otpForm = root.querySelector('[data-awbf-otp-form]');
		const otpSubtitle = root.querySelector('[data-awbf-otp-subtitle]');
		const otpErr = root.querySelector('[data-awbf-otp-error]');
		const otpSubmitBtn = root.querySelector('[data-awbf-otp-submit]');
		const otpBoxes = Array.from(root.querySelectorAll('[data-awbf-otp-digit]'));
		const resendBtn = root.querySelector('[data-awbf-resend-btn]');
		const pwdToggleWrap = root.querySelector('[data-awbf-password-toggle-wrap]');
		const showPwdBtn = root.querySelector('[data-awbf-show-password]');

		const pwdForm = root.querySelector('[data-awbf-password-form]');
		const pwdSubtitle = root.querySelector('[data-awbf-pwd-subtitle]');
		const pwdErr = root.querySelector('[data-awbf-pwd-error]');
		const pwdSubmitBtn = root.querySelector('[data-awbf-pwd-submit]');
		const forgotLink = root.querySelector('[data-awbf-forgot-link]');
		const backToOtpBtn = root.querySelector('[data-awbf-back-to-otp]');

		const staffSwitchMsg = root.querySelector('[data-awbf-staff-switch-msg]');
		const staffSwitchBtn = root.querySelector('[data-awbf-staff-switch-btn]');
		const staffSwitchLabel = root.querySelector('[data-awbf-staff-switch-label]');
		const startIntrosEl = root.querySelector('[data-awbf-start-intros]');

		function showScreen(name) {
			Object.keys(screens).forEach(function (k) {
				if (screens[k]) {
					screens[k].hidden = k !== name;
				}
			});
			if (startIntrosEl && startIntrosEl.dataset.hideOnReturning === '1') {
				startIntrosEl.hidden = (name === 'otp' || name === 'password');
			}
			clearErrors();
		}

		function clearErrors() {
			[identifyErr, otpErr, pwdErr].forEach(function (el) {
				if (el) {
					el.hidden = true;
					el.textContent = '';
				}
			});
		}

		function showError(el, msg) {
			if (!el) {
				return;
			}
			el.textContent = msg || 'Something went wrong. Please try again.';
			el.hidden = false;
		}

		function loadSummary(type, id) {
			if (!showSummary || !summaryEl || !id || !window.awbfHelpers) {
				return;
			}
			window.awbfHelpers.fetchSummary(type, id).then(function (data) {
				if (data) {
					summaryEl.innerHTML = window.awbfHelpers.renderSummaryHtml(data);
					summaryEl.hidden = false;
				}
			});
		}

		function startCooldown(seconds) {
			if (!resendBtn) {
				return;
			}
			if (state.cooldownTimer) {
				clearInterval(state.cooldownTimer);
			}
			let remaining = parseInt(seconds || 60, 10);
			resendBtn.disabled = true;
			resendBtn.textContent = 'Resend code in ' + remaining + 's';
			state.cooldownTimer = setInterval(function () {
				remaining -= 1;
				if (remaining <= 0) {
					clearInterval(state.cooldownTimer);
					state.cooldownTimer = null;
					resendBtn.disabled = false;
					resendBtn.textContent = 'Resend code';
				} else {
					resendBtn.textContent = 'Resend code in ' + remaining + 's';
				}
			}, 1000);
		}

		function getOtpCode() {
			return otpBoxes.map(function (b) { return (b.value || '').trim(); }).join('');
		}

		function resetOtpBoxes() {
			otpBoxes.forEach(function (b) { b.value = ''; });
		}

		// Initial summary load if service/package pre-selected on shortcode/module.
		if (state.serviceId > 0) {
			loadSummary('service', state.serviceId);
		} else if (state.packageId > 0) {
			loadSummary('package', state.packageId);
		}

		// Listen for shared Divi 5 popup triggers (`#awbf-offer-12` / `data-awbf-service="12"`).
		document.addEventListener('awbf:select-offer', function (evt) {
			if (!evt.detail || !inPopup) {
				return;
			}
			const t = evt.detail;
			if (t.type === 'package') {
				state.packageId = t.id;
				state.serviceId = 0;
			} else {
				state.serviceId = t.id;
				state.packageId = 0;
			}
			if (headingEl) {
				headingEl.textContent = "Let's save your spot.";
			}
			if (subheadingEl) {
				subheadingEl.textContent = 'Tell us who you are and we will take you straight to the calendar.';
			}
			if (submitLabelEl) {
				submitLabelEl.textContent = 'Pick my time';
			}
			loadSummary(t.type, t.id);
			showScreen('identify');
			window.setTimeout(function () {
				const fn = identifyForm ? identifyForm.querySelector('input[name="first_name"]') : null;
				if (fn && fn.offsetParent !== null) {
					fn.focus();
				}
			}, 120);
		});

		// Fetch uncached live session state (handles logged-in customer redirect & Staff banner).
		if (window.awbfHelpers) {
			window.awbfHelpers.getState().then(function (st) {
				if (!st) {
					return;
				}
				if (st.isStaff && staffBanner) {
					staffBanner.innerHTML =
						'<strong>Booking as Staff (' + window.awbfHelpers.escapeHtml(st.staffName || 'Staff') + '):</strong> ' +
						'Enter the guest\'s first name and email below to find or create their account and switch into it for booking.';
					staffBanner.hidden = false;
					return;
				}
				// On standalone Start page, already logged-in customers jump straight ahead.
				if (st.loggedIn && !inPopup) {
					let dest = '';
					if (state.serviceId > 0 && st.timePageUrl) {
						const u = new URL(st.timePageUrl, window.location.origin);
						u.searchParams.set('awbf_service', String(state.serviceId));
						dest = u.toString();
					} else if (state.packageId > 0 && st.timePageUrl) {
						const u = new URL(st.timePageUrl, window.location.origin);
						u.searchParams.set('awbf_package', String(state.packageId));
						dest = u.toString();
					} else if (st.sessionsPageUrl) {
						dest = st.sessionsPageUrl;
					}
					if (dest && dest !== window.location.href) {
						window.location.href = dest;
					}
				}
			});
		}

		// Step 1a: Name + Email submit
		identifyForm.addEventListener('submit', function (evt) {
			evt.preventDefault();
			clearErrors();

			const fnInput = identifyForm.querySelector('input[name="first_name"]');
			const emInput = identifyForm.querySelector('input[name="email"]');
			state.firstName = (fnInput.value || '').trim();
			state.email = (emInput.value || '').trim();

			if (!state.firstName) {
				showError(identifyErr, 'Please enter your first name.');
				fnInput.focus();
				return;
			}
			if (!state.email || state.email.indexOf('@') < 1) {
				showError(identifyErr, 'Please enter a valid email address.');
				emInput.focus();
				return;
			}

			identifyBtn.disabled = true;
			postAjax('awbf_start_identify', {
				first_name: state.firstName,
				email: state.email,
				service_id: state.serviceId,
				package_id: state.packageId,
			})
				.then(function (res) {
					identifyBtn.disabled = false;
					if (!res || !res.success) {
						const data = res && res.data ? res.data : {};
						if (data.status === 'otp_send_failed' && data.has_password) {
							state.hasPassword = true;
							state.lostPasswordUrl = data.lost_password_url || '';
							if (forgotLink && state.lostPasswordUrl) {
								forgotLink.href = state.lostPasswordUrl;
							}
							if (pwdSubtitle) {
								pwdSubtitle.textContent = data.message || ('Sign in with your password for ' + state.email);
							}
							if (backToOtpBtn) {
								backToOtpBtn.hidden = true;
							}
							showScreen('password');
							return;
						}
						showError(identifyErr, data.message || 'Unable to continue. Please try again.');
						return;
					}

					const d = res.data;
					if (d.status === 'logged_in' && d.redirect_url) {
						window.location.href = d.redirect_url;
						return;
					}

					if (d.status === 'staff_switch' && d.switch_url) {
						if (staffSwitchMsg) {
							staffSwitchMsg.textContent = d.message || '';
						}
						if (staffSwitchBtn) {
							staffSwitchBtn.href = d.switch_url;
						}
						if (staffSwitchLabel) {
							staffSwitchLabel.textContent = 'Switch to ' + (d.guest_name || 'guest') + ' & continue';
						}
						showScreen('staffSwitch');
						if (staffSwitchBtn) { staffSwitchBtn.focus(); }
						return;
					}

					if (d.status === 'staff_no_switch') {
						showError(identifyErr, d.message || '');
						return;
					}

					if (d.status === 'password_only') {
						state.hasPassword = true;
						state.lostPasswordUrl = d.lost_password_url || '';
						if (forgotLink && state.lostPasswordUrl) {
							forgotLink.href = state.lostPasswordUrl;
						}
						if (pwdSubtitle) {
							pwdSubtitle.textContent = d.message || ('Enter your password for ' + state.email);
						}
						if (backToOtpBtn) {
							backToOtpBtn.hidden = true;
						}
						showScreen('password');
						const pi = pwdForm.querySelector('input[name="password"]');
						if (pi) { pi.focus(); }
						return;
					}

					if (d.status === 'otp_sent') {
						state.hasPassword = !!d.has_password;
						state.lostPasswordUrl = d.lost_password_url || '';
						if (forgotLink && state.lostPasswordUrl) {
							forgotLink.href = state.lostPasswordUrl;
						}
						if (otpSubtitle) {
							otpSubtitle.textContent = 'We sent a 6-digit code to ' + d.email + '. Enter it below to pick up where you left off.';
						}
						if (pwdToggleWrap) {
							pwdToggleWrap.hidden = !state.hasPassword;
						}
						resetOtpBoxes();
						showScreen('otp');
						startCooldown(d.cooldown || 60);
						if (otpBoxes[0]) { otpBoxes[0].focus(); }
					}
				})
				.catch(function () {
					identifyBtn.disabled = false;
					showError(identifyErr, 'Network error. Please try again.');
				});
		});

		// 6-box OTP keyboard + paste UX
		otpBoxes.forEach(function (box, idx) {
			box.addEventListener('input', function () {
				const clean = (box.value || '').replace(/\D+/g, '');
				if (clean.length > 1) {
					// Pasted or autofilled multiple digits
					clean.slice(0, 6).split('').forEach(function (ch, j) {
						if (otpBoxes[j]) { otpBoxes[j].value = ch; }
					});
					const nextIdx = Math.min(clean.length, 5);
					otpBoxes[nextIdx].focus();
					return;
				}
				box.value = clean;
				if (clean && idx < otpBoxes.length - 1) {
					otpBoxes[idx + 1].focus();
				}
			});

			box.addEventListener('keydown', function (e) {
				if (e.key === 'Backspace' && !box.value && idx > 0) {
					otpBoxes[idx - 1].focus();
				} else if (e.key === 'ArrowLeft' && idx > 0) {
					e.preventDefault();
					otpBoxes[idx - 1].focus();
				} else if (e.key === 'ArrowRight' && idx < otpBoxes.length - 1) {
					e.preventDefault();
					otpBoxes[idx + 1].focus();
				} else if (e.key === 'Home') {
					e.preventDefault();
					otpBoxes[0].focus();
				} else if (e.key === 'End') {
					e.preventDefault();
					otpBoxes[otpBoxes.length - 1].focus();
				}
			});

			box.addEventListener('paste', function (e) {
				const text = (e.clipboardData || window.clipboardData).getData('text') || '';
				const digits = text.replace(/\D+/g, '').slice(0, 6);
				if (digits.length > 1) {
					e.preventDefault();
					digits.split('').forEach(function (ch, j) {
						if (otpBoxes[j]) { otpBoxes[j].value = ch; }
					});
					otpBoxes[Math.min(digits.length - 1, 5)].focus();
				}
			});
		});

		// Step 1b: OTP submit
		otpForm.addEventListener('submit', function (evt) {
			evt.preventDefault();
			clearErrors();
			const code = getOtpCode();
			if (code.length !== 6) {
				showError(otpErr, 'Please enter all 6 digits from your email.');
				const firstEmpty = otpBoxes.find(function (b) { return !(b.value || '').trim(); }) || otpBoxes[0];
				if (firstEmpty) { firstEmpty.focus(); }
				return;
			}
			otpSubmitBtn.disabled = true;
			postAjax('awbf_start_verify_otp', {
				email: state.email,
				first_name: state.firstName,
				code: code,
				service_id: state.serviceId,
				package_id: state.packageId,
			})
				.then(function (res) {
					otpSubmitBtn.disabled = false;
					if (res && res.success && res.data && res.data.redirect_url) {
						window.location.href = res.data.redirect_url;
						return;
					}
					showError(otpErr, res && res.data && res.data.message ? res.data.message : 'Invalid code.');
				})
				.catch(function () {
					otpSubmitBtn.disabled = false;
					showError(otpErr, 'Network error. Please try again.');
				});
		});

		// Resend OTP
		if (resendBtn) {
			resendBtn.addEventListener('click', function () {
				clearErrors();
				resendBtn.disabled = true;
				postAjax('awbf_start_resend_otp', {
					email: state.email,
					first_name: state.firstName,
				})
					.then(function (res) {
						if (res && res.success) {
							resetOtpBoxes();
							startCooldown((res.data && res.data.cooldown) || 60);
							if (otpBoxes[0]) { otpBoxes[0].focus(); }
						} else {
							resendBtn.disabled = false;
							showError(otpErr, res && res.data && res.data.message ? res.data.message : 'Unable to resend code.');
						}
					})
					.catch(function () {
						resendBtn.disabled = false;
						showError(otpErr, 'Network error. Please try again.');
					});
			});
		}

		// Switch between OTP and Password
		if (showPwdBtn) {
			showPwdBtn.addEventListener('click', function () {
				if (pwdSubtitle) {
					pwdSubtitle.textContent = 'Enter your password for ' + state.email + '.';
				}
				if (backToOtpBtn) {
					backToOtpBtn.hidden = false;
				}
				showScreen('password');
				const pi = pwdForm.querySelector('input[name="password"]');
				if (pi) { pi.focus(); }
			});
		}

		if (backToOtpBtn) {
			backToOtpBtn.addEventListener('click', function () {
				showScreen('otp');
				if (otpBoxes[0]) { otpBoxes[0].focus(); }
			});
		}

		// Password login submit
		pwdForm.addEventListener('submit', function (evt) {
			evt.preventDefault();
			clearErrors();
			const pi = pwdForm.querySelector('input[name="password"]');
			const pwd = pi ? pi.value : '';
			if (!pwd) {
				showError(pwdErr, 'Please enter your password.');
				if (pi) { pi.focus(); }
				return;
			}
			pwdSubmitBtn.disabled = true;
			postAjax('awbf_start_password_login', {
				email: state.email,
				password: pwd,
				service_id: state.serviceId,
				package_id: state.packageId,
			})
				.then(function (res) {
					pwdSubmitBtn.disabled = false;
					if (res && res.success && res.data && res.data.redirect_url) {
						window.location.href = res.data.redirect_url;
						return;
					}
					showError(pwdErr, res && res.data && res.data.message ? res.data.message : 'Incorrect email or password.');
				})
				.catch(function () {
					pwdSubmitBtn.disabled = false;
					showError(pwdErr, 'Network error. Please try again.');
				});
		});

		// Change email links
		root.querySelectorAll('[data-awbf-change-email]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				showScreen('identify');
				const emInput = identifyForm.querySelector('input[name="email"]');
				if (emInput) { emInput.focus(); }
			});
		});
	}

	function boot() {
		document.querySelectorAll('[data-awbf-start="1"]').forEach(initStartInstance);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
