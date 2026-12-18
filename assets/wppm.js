/* WP Pro Member – front end */
(function ($) {
	'use strict';

	var C = window.WPMB || {};
	var KEY = C.key || 'wppm_member';
	var VERIFY_KEY = KEY + '_checked';
	var DATA_KEY = KEY + '_data';
	var panelCache = null;

	/* ---------- Storage (cookie or this tab only) ---------- */

	function readCookie(name) {
		var m = document.cookie.match('(?:^|; )' + name.replace(/[.$?*|{}()[\]\\/+^]/g, '\\$&') + '=([^;]*)');
		return m ? decodeURIComponent(m[1]) : null;
	}
	function writeCookie(name, value, maxAge) {
		var c = name + '=' + encodeURIComponent(value) + '; path=' + (C.cookiePath || '/') + '; SameSite=Lax';
		if (location.protocol === 'https:') c += '; Secure';
		if (maxAge !== null) c += '; max-age=' + maxAge;
		document.cookie = c;
	}
	function ss(action, k, v) {
		try {
			if (action === 'get') return window.sessionStorage.getItem(k);
			if (action === 'set') return window.sessionStorage.setItem(k, v);
			return window.sessionStorage.removeItem(k);
		} catch (e) { return null; }
	}

	var store = {
		get: function () {
			return readCookie(KEY) || ss('get', KEY);
		},
		set: function (token, mode, hours) {
			mode = mode || C.mode;
			store.clear();
			if (mode === 'tab') {
				ss('set', KEY, token);
			} else if (mode === 'session') {
				writeCookie(KEY, token, null);
			} else {
				writeCookie(KEY, token, Math.max(1, Math.min(168, parseInt(hours || C.hours, 10) || 168)) * 3600);
			}
			ss('set', VERIFY_KEY, String(Date.now()));
		},
		clear: function () {
			writeCookie(KEY, '', 0);
			ss('remove', KEY);
			ss('remove', VERIFY_KEY);
			ss('remove', DATA_KEY);
			panelCache = null;
		}
	};

	/* ---------- Helpers ---------- */

	function el(tag, cls, text) {
		var n = document.createElement(tag);
		if (cls) n.className = cls;
		if (text !== undefined && text !== null) n.textContent = text;
		return n;
	}

	function popupIdOf($node) {
		var $p = $node.closest('[data-elementor-type="popup"]');
		return $p.length ? String($p.attr('data-elementor-id')) : null;
	}

	/** Popup IDs that contain a WP Pro Member form. */
	function memberPopupIds() {
		var ids = [];
		$('[data-wppm]').each(function () {
			var id = popupIdOf($(this));
			if (id && ids.indexOf(id) < 0) ids.push(id);
		});
		return ids;
	}

	/** Popup ID opened by an Elementor action link, or null. */
	function linkPopupId(href) {
		if (!href || href.indexOf('elementor-action') < 0) return null;
		try {
			var s = decodeURIComponent(href.split('#').pop());
			if (s.indexOf('popup:open') < 0) return null;
			var m = s.match(/settings=([^&]+)/);
			if (!m) return null;
			var json = JSON.parse(atob(decodeURIComponent(m[1])));
			return json && json.id ? String(json.id) : null;
		} catch (e) { return null; }
	}

	/** Buttons that open the subscribe popup, plus anything with class .wppm-trigger. */
	function triggerButtons() {
		var ids = memberPopupIds();
		var $out = $('.wppm-trigger');
		if (ids.length) {
			$('a[href*="elementor-action"]').each(function () {
				var id = linkPopupId(this.getAttribute('href'));
				if (id && ids.indexOf(id) > -1 && !$(this).closest('[data-elementor-type="popup"]').length && !$(this).is('.wppm-welcome')) {
					$out = $out.add(this);
				}
			});
		}
		return $out;
	}

	function setButtons(isMember, label) {
		triggerButtons().each(function () {
			var $b = $(this);
			var $t = $b.find('.elementor-button-text');
			if (!$t.length) $t = $b.is('a,button') ? $b : $b.find('a,button').first();
			if (!$t.length) return;
			if ($t.attr('data-wppm-original') === undefined) $t.attr('data-wppm-original', $t.text());
			$t.text(isMember ? (label || C.memberButton) : $t.attr('data-wppm-original'));
			$b.toggleClass('wppm-is-member', !!isMember);
		});
	}

	/* ---------- Panel ---------- */

	var CHECK_SVG = '<svg viewBox="0 0 64 64" aria-hidden="true" focusable="false"><circle cx="32" cy="32" r="29" fill="none" stroke="currentColor" stroke-width="4"/><path d="M19 33.5l9 9 18-19" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	function buildPanel(p) {
		var panel = el('div', 'wppm-panel' + (p.hasCode ? ' wppm-panel--code' : ' wppm-panel--thanks'));
		panel.setAttribute('role', 'status');
		panel.setAttribute('aria-live', 'polite');

		if (!p.hasCode) {
			var icon = el('div', 'wppm-panel__icon');
			icon.innerHTML = CHECK_SVG;
			panel.appendChild(icon);
		}
		if (p.heading) panel.appendChild(el('div', 'wppm-panel__heading', p.heading));
		if (p.message) {
			var msg = el('div', 'wppm-panel__message');
			msg.innerHTML = p.message; // sanitized server-side (wp_kses_post)
			panel.appendChild(msg);
		}
		if (p.hasCode) {
			if (p.codeLabel) panel.appendChild(el('div', 'wppm-panel__code-label', p.codeLabel));
			var code = el('button', 'wppm-panel__code', p.code);
			code.type = 'button';
			code.setAttribute('title', p.copied ? 'Copy' : '');
			code.addEventListener('click', function () { copy(p.code, code, p.copied); });
			panel.appendChild(code);

			var a = el('a', 'wppm-panel__book');
			a.href = p.bookUrl;
			if (p.bookTarget === '_blank') { a.target = '_blank'; a.rel = 'noopener'; }
			a.appendChild(el('span', 'wppm-panel__book-text', p.bookText));
			if (p.bookSubtext) a.appendChild(el('span', 'wppm-panel__book-sub', p.bookSubtext));
			panel.appendChild(a);
			if (p.codeNote) {
				var note = el('div', 'wppm-panel__note');
				note.innerHTML = p.codeNote; // sanitized server-side (wp_kses_post)
				panel.appendChild(note);
			}
		}
		return panel;
	}

	function copy(text, node, msg) {
		var done = function () {
			if (!msg) return;
			node.setAttribute('data-copied', msg);
			node.classList.add('is-copied');
			setTimeout(function () { node.classList.remove('is-copied'); }, 1600);
		};
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(done, function () {});
		} else {
			var t = document.createElement('textarea');
			t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
			document.body.appendChild(t); t.select();
			try { document.execCommand('copy'); done(); } catch (e) {}
			document.body.removeChild(t);
		}
	}

	function scopeOf($w) {
		var $s = $w.closest('[data-elementor-type="popup"]');
		return $s.length ? $s : $w.parent();
	}

	function showPanel($w, p) {
		resetWidget($w, true);
		var sel = $w.attr('data-wppm-hide');
		if (sel) {
			try { scopeOf($w).find(sel).not($w).not($w.find('*')).addClass('wppm-hidden'); } catch (e) {}
		}
		var $target = $w.children('.elementor-widget-container');
		if (!$target.length) $target = $w;
		$target.append(buildPanel(p));
		$w.removeClass('wppm-loading').addClass('wppm-done');
	}

	function resetWidget($w, keepState) {
		$w.find('.wppm-panel').remove();
		if (!keepState) {
			$w.removeClass('wppm-done wppm-loading');
			scopeOf($w).find('.wppm-hidden').removeClass('wppm-hidden');
		}
	}

	/* ---------- Server check ---------- */

	var pending = null;
	function fetchPanel(token) {
		if (panelCache) return $.Deferred().resolve(panelCache).promise();
		if (pending) return pending;
		pending = $.ajax({
			url: C.rest,
			method: 'POST',
			dataType: 'json',
			contentType: 'application/json',
			data: JSON.stringify({ token: token, lang: C.lang })
		}).then(function (r) {
			if (r && r.valid && r.panel) {
				panelCache = r.panel;
				ss('set', VERIFY_KEY, String(Date.now()));
				ss('set', DATA_KEY, JSON.stringify(r.panel));
				return r.panel;
			}
			return $.Deferred().reject('invalid').promise();
		});
		pending.always(function () { pending = null; });
		return pending;
	}

	function endMembership() {
		store.clear();
		setButtons(false);
		hideWelcome();
		$('[data-wppm]').each(function () { resetWidget($(this)); });
	}

	/* ---------- Events ---------- */

	function addLangInputs() {
		$('[data-wppm] form').each(function () {
			if (!$(this).find('input[name="wppm_lang"]').length) {
				$('<input type="hidden" name="wppm_lang">').val(C.lang || '').appendTo(this);
			}
		});
	}

	$(document).on('submit_success', function (e, resp) {
		var $w = $(e.target).closest('[data-wppm]');
		if (!$w.length) return;
		var d = resp && ((resp.data && resp.data.wppm) || resp.wppm);
		if (!d || !d.panel) return;

		if (d.hasCode && d.token) {
			store.set(d.token, d.mode, d.hours);
			panelCache = d.panel;
			ss('set', DATA_KEY, JSON.stringify(d.panel));
			setButtons(true, d.panel.memberButton);
			applyMember(d.panel);
		}
		showPanel($w, d.panel);
		try { e.target.reset(); } catch (err) {}
	});

	$(document).on('elementor/popup/show', function (event, id) {
		addLangInputs();
		if (panelCache && store.get()) applyMember(panelCache);
		var $w = $('[data-elementor-id="' + id + '"] [data-wppm]');
		if (!$w.length) return;
		var token = store.get();
		if (!token) { $w.each(function () { resetWidget($(this)); }); return; }
		$w.addClass('wppm-loading');
		fetchPanel(token).then(function (panel) {
			$w.each(function () { showPanel($(this), panel); });
		}, function (err) {
			if (err === 'invalid') endMembership();
			$w.removeClass('wppm-loading');
		});
	});

	$(document).on('elementor/popup/hide', function (event, id) {
		// Without a member session the form comes back next time the popup opens.
		if (store.get()) return;
		$('[data-elementor-id="' + id + '"] [data-wppm]').each(function () { resetWidget($(this)); });
	});

	function boot() {
		addLangInputs();
		var token = store.get();
		if (!token) return;
		if (!C.hasOffer) { endMembership(); return; }
		setButtons(true);
		if (!panelCache) {
			try { panelCache = JSON.parse(ss('get', DATA_KEY) || 'null'); } catch (e) { panelCache = null; }
		}
		// Re-check with the server at most every 15 minutes (code changed or removed / sessions reset).
		var last = parseInt(ss('get', VERIFY_KEY) || '0', 10);
		if (!panelCache || Date.now() - last > 15 * 60 * 1000) {
			panelCache = null;
			fetchPanel(token).then(applyMember, function (err) { if (err === 'invalid') endMembership(); });
		} else {
			applyMember(panelCache);
		}
	}

	/* ---------- Member extras: promo code autofill + welcome text ---------- */

	function addParam(href, param, code) {
		try {
			var u = new URL(href, location.href);
			if (!/^https?:$/.test(u.protocol)) return href;
			u.searchParams.set(param, code);
			return u.toString();
		} catch (e) { return href; }
	}

	function fillPromo(code) {
		if (!code) return;
		var param = C.promoParam || 'accesscode';
		var sel = [C.promoSelector, '.wp-pro-member'].filter(Boolean).join(',');
		var $targets;
		try { $targets = $(sel); } catch (e) { $targets = $('.wp-pro-member'); }
		$targets.each(function () {
			var $t = $(this);
			// Form fields (Travelanium "Promo Code", or any input with class wp-pro-member).
			var $inputs = $t.is('input,textarea') ? $t : $t.find('input[name="' + param + '"]');
			$inputs.each(function () {
				if (this.type === 'hidden' || this.value) return; // never overwrite what the guest typed
				this.value = code;
				this.dispatchEvent(new Event('input', { bubbles: true }));
				this.dispatchEvent(new Event('change', { bubbles: true }));
			});
			// Book Now links with class wp-pro-member (on the link or on its Elementor widget).
			if ($t.is('.wp-pro-member')) {
				var $links = $t.is('a') ? $t : $t.find('a[href]');
				$links.each(function () {
					var h = this.getAttribute('href');
					if (h && h.charAt(0) !== '#') this.setAttribute('href', addParam(h, param, code));
				});
			}
		});
	}

	function showWelcome(name) {
		$('.wppm-welcome').each(function () {
			var $w = $(this);
			var who = name || $w.attr('data-fallback') || C.welcomeFallback || '';
			var text = ($w.attr('data-text') || '{guest_name}').replace(/\{guest_name\}|\{name\}/g, who);
			$w.find('.wppm-welcome__text').text(text);
			$w.addClass('is-visible');
		});
	}

	function hideWelcome() {
		if (window.elementorFrontend && elementorFrontend.isEditMode && elementorFrontend.isEditMode()) return;
		$('.wppm-welcome').removeClass('is-visible');
	}

	function applyMember(panel) {
		if (!panel || !panel.hasCode) return;
		fillPromo(panel.code);
		showWelcome(panel.guestName);
		$(document).trigger('wppm:member', [panel]);
	}

	/* ---------- Elementor editor: "Preview in editor" control ---------- */

	function editorPreview($scope) {
		if (!C.preview || !window.elementorFrontend || !elementorFrontend.isEditMode()) return;
		var mode = $scope.hasClass('wppm-preview-code') ? 'code' : ($scope.hasClass('wppm-preview-thanks') ? 'thanks' : '');
		$scope.attr('data-wppm', '1');
		if (!$scope.attr('data-wppm-hide')) $scope.attr('data-wppm-hide', C.hideDefault || '');
		resetWidget($scope);
		if (!mode) return;
		var p = $.extend({}, C.preview);
		if (mode === 'thanks') p.hasCode = false;
		showPanel($scope, p);
		$scope.find('.wppm-panel a').on('click', function (e) { e.preventDefault(); });
	}

	var hooked = false;
	function hookEditor() {
		if (hooked || !C.preview || !window.elementorFrontend || !elementorFrontend.hooks) return;
		hooked = true;
		elementorFrontend.hooks.addAction('frontend/element_ready/form.default', editorPreview);
		// Widgets already on the page when the hook was added.
		$('.elementor-widget-form[class*="wppm-preview-"]').each(function () { editorPreview($(this)); });
	}
	hookEditor();
	$(window).on('elementor/frontend/init', hookEditor);

	$(boot);
	// Elementor may render widgets/popups after DOM ready.
	$(window).on('elementor/frontend/init load', function () { setTimeout(boot, 50); });
})(jQuery);
