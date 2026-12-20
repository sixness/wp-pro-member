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
		try { if (window.google && google.accounts && google.accounts.id) google.accounts.id.disableAutoSelect(); } catch (e) {}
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
		handleResult($w, d);
		try { e.target.reset(); } catch (err) {}
	});

	/** Same result for the form and for Sign in with Google. */
	function handleResult($w, d) {
		if (d.hasCode && d.token) {
			store.set(d.token, d.mode, d.hours);
			panelCache = d.panel;
			ss('set', DATA_KEY, JSON.stringify(d.panel));
			setButtons(true, d.panel.memberButton);
			applyMember(d.panel);
		}
		showPanel($w, d.panel);
	}

	/* ---------- Sign in with Google (Google Identity Services) ---------- */

	var G = C.google || null;
	var GIS_SRC = 'https://accounts.google.com/gsi/client';
	var gis = { loading: null, nonce: null, nonceAt: 0, ready: null, active: null, busy: false };

	function googleWidgets() {
		return $('[data-wppm][data-wppm-google]');
	}

	/** Load the GIS script once, only on pages that have a WP Pro Member form with the Google button. */
	function loadGis() {
		if (window.google && google.accounts && google.accounts.id) return $.Deferred().resolve().promise();
		if (gis.loading) return gis.loading;
		var d = $.Deferred();
		var s = document.querySelector('script[src^="' + GIS_SRC + '"]');
		if (!s) {
			s = document.createElement('script');
			s.src = GIS_SRC + (C.lang ? '?hl=' + encodeURIComponent(C.lang) : '');
			s.async = true;
			s.defer = true;
			document.head.appendChild(s);
		}
		s.addEventListener('load', function () { d.resolve(); });
		s.addEventListener('error', function () { gis.loading = null; d.reject(); });
		if (window.google && google.accounts && google.accounts.id) d.resolve();
		gis.loading = d.promise();
		return gis.loading;
	}

	/** One-time nonce from WordPress, then (re)initialize GIS with it. */
	function prepareGis(force) {
		var fresh = gis.nonce && Date.now() - gis.nonceAt < 2 * 3600 * 1000;
		if (!force && fresh && gis.ready) return gis.ready;
		gis.ready = $.when(loadGis(), $.ajax({ url: G.nonceUrl, method: 'POST', dataType: 'json' })).then(function (a, r) {
			var res = r && r[0];
			if (!res || !res.nonce) return $.Deferred().reject().promise();
			gis.nonce = res.nonce;
			gis.nonceAt = Date.now();
			google.accounts.id.initialize({
				client_id: G.clientId,
				callback: onCredential,
				nonce: gis.nonce,
				context: 'signup',
				ux_mode: 'popup',
				auto_select: false,
				cancel_on_tap_outside: true,
				itp_support: true
			});
			// Buttons drawn with an old nonce must be drawn again.
			$('.wppm-google__btn').removeAttr('data-nonce');
		});
		gis.ready.fail(function () { gis.ready = null; });
		return gis.ready;
	}

	function googleBox($w) {
		var $form = $w.find('form').first();
		if (!$form.length) return $();
		var $box = $form.children('.wppm-google');
		if ($box.length) return $box;
		var pos = $w.attr('data-wppm-google') === 'bottom' ? 'bottom' : 'top';
		$box = $(el('div', 'wppm-google wppm-google--' + pos));
		var $btn = $(el('div', 'wppm-google__btn'));
		// A plain div, not a <button>: site-wide button styles (Elementor Kit, theme) must not paint over Google's button.
		var $lock = $(el('div', 'wppm-google__lock'));
		$lock.attr('aria-hidden', 'true');
		var $wrap = $(el('div', 'wppm-google__btnwrap')).append($btn, $lock);
		var $err = $(el('div', 'wppm-google__error'));
		$err.attr('role', 'alert').hide();
		var $consent = G.consent ? $(el('div', 'wppm-google__consent')).html(G.consent) : $(); // sanitized server-side (wp_kses_post)
		var $div = G.divider ? $(el('div', 'wppm-google__divider')).append(el('span', '', G.divider)) : $();
		if (pos === 'top') $box.append($wrap, $err, $consent, $div); else $box.append($div, $wrap, $err, $consent);
		if (pos === 'top') $form.prepend($box); else $form.append($box);

		syncLock($box);
		return $box;
	}

	/* A required acceptance checkbox (privacy policy…) must be ticked before Google can be used.
	   Read live from the form each time: Elementor may rebuild popup content, so no listener is bound to the checkbox itself. */
	var ACC = '.elementor-field-type-acceptance input[type="checkbox"][required]';
	function unticked($box) {
		return $box.closest('form').find(ACC).filter(':not(:checked)');
	}
	function syncLock($box) {
		$box.toggleClass('wppm-google--locked', unticked($box).length > 0);
	}
	$(document).on('change click', '[data-wppm] ' + ACC + ', [data-wppm] .elementor-field-type-acceptance label', function () {
		var $box = $(this).closest('form').children('.wppm-google');
		setTimeout(function () { syncLock($box); }, 0);
	});
	$(document).on('click', '.wppm-google__lock', function () {
		var $box = $(this).closest('.wppm-google');
		var first = unticked($box).get(0);
		if (!first) { syncLock($box); return; }
		if (first.reportValidity) first.reportValidity(); else first.focus();
	});

	function renderGoogle($w) {
		if (!G || $w.hasClass('wppm-done') || $w.hasClass('wppm-loading')) return;
		var $box = googleBox($w);
		if (!$box.length) return;
		syncLock($box);
		var btn = $box.find('.wppm-google__btn').get(0);
		var width = Math.round($box.width() || $w.width() || 0);
		if (!width) return; // hidden (closed popup): drawn when the popup opens.
		prepareGis(false).then(function () {
			if (btn.getAttribute('data-nonce') === gis.nonce && btn.childNodes.length) return;
			btn.innerHTML = '';
			google.accounts.id.renderButton(btn, {
				type: 'standard',
				theme: G.theme || 'outline',
				size: 'large',
				shape: G.shape || 'pill',
				text: G.text || 'signup_with',
				logo_alignment: 'center',
				width: Math.max(200, Math.min(400, width)),
				locale: C.lang || '',
				click_listener: function () { gis.active = $w; }
			});
			btn.setAttribute('data-nonce', gis.nonce);
		});
	}

	function renderAllGoogle() {
		if (!G || C.editMode) return;
		googleWidgets().each(function () { renderGoogle($(this)); });
	}

	function googleError($w) {
		$w.removeClass('wppm-loading');
		var $err = $w.find('.wppm-google__error');
		$err.text(G.error || 'Error').show();
		prepareGis(true).then(function () { renderGoogle($w); });
	}

	function onCredential(resp) {
		var $w = gis.active && gis.active.length ? gis.active : googleWidgets().filter(':visible').first();
		if (!$w.length || gis.busy || !resp || !resp.credential) return;
		gis.busy = true;
		$w.find('.wppm-google__error').hide();
		$w.addClass('wppm-loading');
		$.ajax({
			url: G.rest,
			method: 'POST',
			dataType: 'json',
			contentType: 'application/json',
			data: JSON.stringify({
				credential: resp.credential,
				lang: C.lang,
				form: $w.attr('data-wppm-form') || '',
				source: location.href
			})
		}).then(function (r) {
			var d = r && r.wppm;
			if (!d || !d.panel) { googleError($w); return; }
			$w.removeClass('wppm-loading');
			handleResult($w, d);
			// The nonce is used up: get a new one for any other form on the page.
			gis.nonce = null;
			gis.ready = null;
		}, function () {
			googleError($w);
		}).always(function () { gis.busy = false; });
	}

	/** Elementor editor: static look-alike so the divider and consent text can be styled. */
	function googlePlaceholder($scope) {
		if (!G) return;
		$scope.find('form .wppm-google').remove();
		if (!$scope.hasClass('wppm-google-yes')) return;
		$scope.attr('data-wppm-google', $scope.hasClass('wppm-gpos-bottom') ? 'bottom' : 'top');
		var $box = googleBox($scope);
		var label = { signup_with: 'Sign up with Google', continue_with: 'Continue with Google', signin_with: 'Sign in with Google' }[G.text] || 'Sign up with Google';
		$box.find('.wppm-google__btn').addClass('wppm-google__btn--preview wppm-google__btn--' + (G.theme || 'outline') + ' wppm-google__btn--' + (G.shape || 'pill')).text(label);
	}

	$(document).on('elementor/popup/show', function (event, id) {
		addLangInputs();
		if (panelCache && store.get()) applyMember(panelCache);
		var $w = $('[data-elementor-id="' + id + '"] [data-wppm]');
		if (!$w.length) return;
		var token = store.get();
		if (!token) {
			$w.each(function () { resetWidget($(this)); });
			// Wait for the popup's open animation so the button gets the real width.
			setTimeout(function () { $w.each(function () { renderGoogle($(this)); }); }, 60);
			return;
		}
		$w.addClass('wppm-loading');
		fetchPanel(token).then(function (panel) {
			$w.each(function () { showPanel($(this), panel); });
		}, function (err) {
			if (err === 'invalid') endMembership();
			$w.removeClass('wppm-loading');
			$w.each(function () { renderGoogle($(this)); });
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
		if (!token) { renderAllGoogle(); return; }
		if (!C.hasOffer) { endMembership(); renderAllGoogle(); return; }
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
		googlePlaceholder($scope);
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
