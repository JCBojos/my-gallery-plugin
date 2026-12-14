/*!
 * My Gallery – front end (no dependencies)
 * Gallery: category filter, grid / slider (drag, arrows, dots, autoplay)
 * Lightbox: images with zoom (buttons, wheel, pinch, double-click/tap, pan),
 *           self-hosted video and YouTube/Vimeo embeds, keyboard + swipe.
 */
(function () {
	'use strict';

	var doc = document;
	var win = window;
	var reduceMotion = win.matchMedia && win.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function qs(sel, ctx) { return (ctx || doc).querySelector(sel); }
	function qsa(sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); }
	// Some themes rewrite page markup (e.g. wrapping text in <mark>), which can leak into attributes.
	function clean(s) { return (s || '').replace(/<\/?mark\b[^>]*>/gi, ''); }
	function clamp(v, min, max) { return Math.min(max, Math.max(min, v)); }
	function el(tag, cls, html) {
		var n = doc.createElement(tag);
		if (cls) { n.className = cls; }
		if (html) { n.innerHTML = html; }
		return n;
	}

	var ICON = {
		close: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>',
		prev: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="m15 5-7 7 7 7"/></svg>',
		next: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>',
		zin: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>',
		zout: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" d="M5 12h14"/></svg>',
		reset: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>'
	};

	/* =========================================================
	 * Lightbox (one shared instance)
	 * ======================================================= */
	var Lightbox = (function () {
		var root, stage, content, counter, zoomLevel, caption, btnClose, btnPrev, btnNext, btnIn, btnOut, btnReset;
		var items = [], index = 0, cfg = {}, lastFocus = null, isOpen = false;
		var img = null; // current <img>
		var scale = 1, tx = 0, ty = 0;
		var pointers = {}, gesture = null, lastToggle = 0, lastTap = 0, lastTapX = 0, lastTapY = 0, moved = false;
		var scrollbarPad = '';

		function build() {
			if (root) { return; }
			var t = cfg.i18n || {};
			root = el('div', 'mygal-lb');
			root.setAttribute('role', 'dialog');
			root.setAttribute('aria-modal', 'true');
			root.setAttribute('aria-label', t.dialog || 'Media viewer');
			root.setAttribute('tabindex', '-1');

			var bar = el('div', 'mygal-lb__bar');
			counter = el('span', 'mygal-lb__counter');
			counter.setAttribute('aria-live', 'polite');
			btnOut = btn('mygal-lb__btn mygal-lb__zoom', ICON.zout, t.zout || 'Zoom out');
			zoomLevel = el('span', 'mygal-lb__zoomlevel mygal-lb__zoom', '100%');
			btnIn = btn('mygal-lb__btn mygal-lb__zoom', ICON.zin, t.zin || 'Zoom in');
			btnReset = btn('mygal-lb__btn mygal-lb__zoom', ICON.reset, t.zreset || 'Reset zoom');
			btnClose = btn('mygal-lb__btn', ICON.close, t.close || 'Close');
			bar.appendChild(counter);
			bar.appendChild(btnOut);
			bar.appendChild(zoomLevel);
			bar.appendChild(btnIn);
			bar.appendChild(btnReset);
			bar.appendChild(btnClose);

			stage = el('div', 'mygal-lb__stage');
			content = el('div', 'mygal-lb__content');
			stage.appendChild(content);
			btnPrev = btn('mygal-lb__btn mygal-lb__nav mygal-lb__nav--prev', ICON.prev, t.prev || 'Previous');
			btnNext = btn('mygal-lb__btn mygal-lb__nav mygal-lb__nav--next', ICON.next, t.next || 'Next');
			stage.appendChild(btnPrev);
			stage.appendChild(btnNext);

			caption = el('div', 'mygal-lb__caption');

			root.appendChild(bar);
			root.appendChild(stage);
			root.appendChild(caption);
			doc.body.appendChild(root);

			btnClose.addEventListener('click', close);
			btnPrev.addEventListener('click', function () { go(-1); });
			btnNext.addEventListener('click', function () { go(1); });
			btnIn.addEventListener('click', function () { zoomBy(cfg.zoomStep || 0.5); });
			btnOut.addEventListener('click', function () { zoomBy(-(cfg.zoomStep || 0.5)); });
			btnReset.addEventListener('click', function () { setZoom(1, 0, 0, true); });

			stage.addEventListener('pointerdown', onDown);
			stage.addEventListener('pointermove', onMove);
			stage.addEventListener('pointerup', onUp);
			stage.addEventListener('pointercancel', onUp);
			stage.addEventListener('dblclick', onDbl);
			stage.addEventListener('wheel', onWheel, { passive: false });
			root.addEventListener('keydown', onKey);
			win.addEventListener('resize', function () { if (isOpen) { applyTransform(false); } });
		}

		function btn(cls, svg, label) {
			var b = el('button', cls, svg);
			b.type = 'button';
			b.setAttribute('aria-label', label);
			b.title = label;
			return b;
		}

		/* ---------- open / close / navigation ---------- */
		function open(list, i, config, trigger) {
			items = list;
			cfg = config || {};
			build();
			root.style.setProperty('--mygal-lb-bg', cfg.lbBg || 'rgba(4,26,28,.94)');
			root.style.setProperty('--mygal-lb-accent', cfg.accent || '#0f8b8d');
			root.classList.toggle('no-zoom', !cfg.zoom);
			root.classList.toggle('is-single', items.length < 2);
			counter.style.display = cfg.counter && items.length > 1 ? '' : 'none';

			lastFocus = trigger || doc.activeElement;
			isOpen = true;

			// Lock page scroll without layout shift.
			var sw = win.innerWidth - doc.documentElement.clientWidth;
			scrollbarPad = doc.body.style.paddingRight;
			if (sw > 0) { doc.body.style.paddingRight = sw + 'px'; }
			doc.documentElement.classList.add('mygal-lb-open');

			root.classList.add('is-open');
			show(i, true);
			btnClose.focus();
			doc.dispatchEvent(new CustomEvent('mygal:open'));
		}

		function close() {
			if (!isOpen) { return; }
			isOpen = false;
			root.classList.remove('is-open');
			clearContent();
			doc.documentElement.classList.remove('mygal-lb-open');
			doc.body.style.paddingRight = scrollbarPad;
			if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) {} }
			doc.dispatchEvent(new CustomEvent('mygal:close'));
		}

		function go(step) {
			var n = items.length, next = index + step;
			if (n < 2) { return; }
			if (next < 0 || next >= n) {
				if (!cfg.lbLoop) { return; }
				next = (next + n) % n;
			}
			show(next);
		}

		function clearContent() {
			// Remove video/iframe sources so playback stops.
			qsa('video', content).forEach(function (v) { try { v.pause(); } catch (e) {} v.removeAttribute('src'); v.load(); });
			qsa('iframe', content).forEach(function (f) { f.setAttribute('src', 'about:blank'); });
			content.innerHTML = '';
			img = null;
		}

		function show(i, first) {
			index = i;
			var it = items[i];
			clearContent();
			scale = 1; tx = 0; ty = 0;
			updateZoomUI();

			var isVideo = it.type === 'video';
			root.classList.toggle('is-video', isVideo);
			counter.textContent = (i + 1) + ' / ' + items.length;
			btnPrev.disabled = !cfg.lbLoop && i === 0;
			btnNext.disabled = !cfg.lbLoop && i === items.length - 1;

			// Re-trigger entry animation.
			var fresh = el('div', 'mygal-lb__content');
			stage.replaceChild(fresh, content);
			content = fresh;

			if (!isVideo) {
				var spin = el('span', 'mygal-lb__spinner');
				content.appendChild(spin);
				img = el('img', 'mygal-lb__img');
				img.alt = it.title || '';
				img.draggable = false;
				img.style.visibility = 'hidden';
				img.onload = function () { spin.parentNode && spin.parentNode.removeChild(spin); img.style.visibility = ''; };
				img.onerror = function () {
					spin.parentNode && spin.parentNode.removeChild(spin);
					content.innerHTML = '';
					content.appendChild(el('p', 'mygal-lb__error', (cfg.i18n && cfg.i18n.error) || 'Error'));
					img = null;
				};
				img.src = it.src;
				content.appendChild(img);
			} else if (it.kind === 'embed') {
				var f = el('iframe', 'mygal-lb__frame');
				f.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture; encrypted-media');
				f.setAttribute('allowfullscreen', '');
				f.setAttribute('title', it.title || 'Video');
				f.src = it.src + (cfg.vAutoplay ? (it.src.indexOf('?') > -1 ? '&' : '?') + 'autoplay=1' : '');
				content.appendChild(f);
			} else {
				var v = el('video', 'mygal-lb__video');
				v.controls = true;
				v.setAttribute('playsinline', '');
				v.setAttribute('preload', 'metadata');
				if (it.poster) { v.poster = it.poster; }
				v.src = it.src;
				content.appendChild(v);
				if (cfg.vAutoplay && !first) { var p = v.play(); if (p && p.catch) { p.catch(function () {}); } }
				else if (cfg.vAutoplay) { var p2 = v.play(); if (p2 && p2.catch) { p2.catch(function () {}); } }
			}

			// Caption.
			caption.innerHTML = '';
			if (cfg.lbTitle && it.title) { caption.appendChild(el('span', 'mygal-lb__ctitle')).textContent = it.title; }
			if (cfg.lbDesc && it.desc) { caption.appendChild(el('span', 'mygal-lb__cdesc')).textContent = it.desc; }

			// Preload neighbours.
			[i - 1, i + 1].forEach(function (k) {
				var n = items[(k + items.length) % items.length];
				if (n && n.type === 'image' && n !== it) { var pre = new Image(); pre.src = n.src; }
			});
		}

		/* ---------- zoom ---------- */
		function bounds() {
			if (!img) { return { x: 0, y: 0 }; }
			var sw = stage.clientWidth, sh = stage.clientHeight;
			var iw = img.offsetWidth, ih = img.offsetHeight;
			return { x: Math.max(0, (iw * scale - sw) / 2), y: Math.max(0, (ih * scale - sh) / 2) };
		}

		function applyTransform(animate) {
			if (!img) { return; }
			var b = bounds();
			tx = clamp(tx, -b.x, b.x);
			ty = clamp(ty, -b.y, b.y);
			if (animate && !reduceMotion) { img.classList.add('is-animating'); } else { img.classList.remove('is-animating'); }
			img.style.transform = scale === 1 && !tx && !ty ? '' : 'translate3d(' + tx + 'px,' + ty + 'px,0) scale(' + scale + ')';
			img.classList.toggle('is-zoomed', scale > 1);
			updateZoomUI();
		}

		function updateZoomUI() {
			if (!zoomLevel) { return; }
			var max = cfg.zoomMax || 4;
			zoomLevel.textContent = Math.round(scale * 100) + '%';
			btnIn.disabled = scale >= max - 0.001;
			btnOut.disabled = scale <= 1.001;
			btnReset.disabled = scale <= 1.001;
		}

		// Set zoom keeping the stage point (cx, cy; relative to stage centre) fixed.
		function setZoom(next, cx, cy, animate) {
			if (!img || !cfg.zoom) { return; }
			next = clamp(next, 1, cfg.zoomMax || 4);
			var ratio = next / scale;
			tx = cx - (cx - tx) * ratio;
			ty = cy - (cy - ty) * ratio;
			scale = next;
			if (scale === 1) { tx = 0; ty = 0; }
			applyTransform(animate);
		}

		function zoomBy(delta) { setZoom(scale + delta, 0, 0, true); }

		function stagePoint(e) {
			var r = stage.getBoundingClientRect();
			return { x: e.clientX - r.left - r.width / 2, y: e.clientY - r.top - r.height / 2 };
		}

		function onWheel(e) {
			if (!cfg.zoom || !cfg.wheel || !img) { return; }
			e.preventDefault();
			var p = stagePoint(e);
			var factor = Math.exp(-e.deltaY * (e.deltaMode === 1 ? 0.05 : 0.0018));
			setZoom(scale * factor, p.x, p.y, false);
		}

		function overImage(e) {
			if (!img) { return false; }
			var r = img.getBoundingClientRect();
			return e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom;
		}

		function onDbl(e) {
			if (!cfg.zoom || !img || !overImage(e)) { return; }
			var now = Date.now();
			if (now - lastToggle < 400) { return; } // touch may fire both tap + dblclick
			lastToggle = now;
			var p = stagePoint(e);
			if (scale > 1.01) { setZoom(1, 0, 0, true); }
			else { setZoom(Math.min(cfg.zoomMax || 4, 2.5), p.x, p.y, true); }
		}

		/* ---------- pointer gestures ---------- */
		function count() { var n = 0, k; for (k in pointers) { if (pointers.hasOwnProperty(k)) { n++; } } return n; }

		function dist() {
			var ids = Object.keys(pointers);
			var a = pointers[ids[0]], b = pointers[ids[1]];
			return Math.sqrt(Math.pow(a.x - b.x, 2) + Math.pow(a.y - b.y, 2));
		}

		function onDown(e) {
			if (e.pointerType === 'mouse' && e.button !== 0) { return; }
			if (e.target.closest && e.target.closest('video, iframe, button')) { return; }
			pointers[e.pointerId] = { x: e.clientX, y: e.clientY };
			try { stage.setPointerCapture(e.pointerId); } catch (err) {}
			moved = false;
			if (count() === 2) {
				gesture = { type: 'pinch', d0: dist(), s0: scale };
			} else {
				gesture = { type: 'one', x0: e.clientX, y0: e.clientY, tx0: tx, ty0: ty, t0: Date.now(), target: e.target };
				if (img && scale > 1) { img.classList.add('is-panning'); }
			}
		}

		function onMove(e) {
			if (!pointers[e.pointerId]) { return; }
			pointers[e.pointerId] = { x: e.clientX, y: e.clientY };
			if (!gesture) { return; }

			if (gesture.type === 'pinch' && count() >= 2 && img && cfg.zoom) {
				moved = true;
				var ids = Object.keys(pointers);
				var a = pointers[ids[0]], b = pointers[ids[1]];
				var r = stage.getBoundingClientRect();
				var cx = (a.x + b.x) / 2 - r.left - r.width / 2, cy = (a.y + b.y) / 2 - r.top - r.height / 2;
				setZoom(gesture.s0 * (dist() / gesture.d0), cx, cy, false);
				return;
			}

			if (gesture.type === 'one') {
				var dx = e.clientX - gesture.x0, dy = e.clientY - gesture.y0;
				if (Math.abs(dx) > 4 || Math.abs(dy) > 4) { moved = true; }
				if (img && scale > 1) {
					tx = gesture.tx0 + dx;
					ty = gesture.ty0 + dy;
					applyTransform(false);
				} else if (img && moved) {
					// Slide the image with the finger while swiping to navigate.
					img.style.transform = 'translate3d(' + dx * 0.6 + 'px,0,0)';
				}
			}
		}

		function onUp(e) {
			var had = !!pointers[e.pointerId];
			var g = gesture;
			delete pointers[e.pointerId];
			try { stage.releasePointerCapture(e.pointerId); } catch (err) {}
			if (!had) { return; }

			if (g && g.type === 'pinch') {
				if (count() < 2) { gesture = null; }
				if (scale < 1.02) { setZoom(1, 0, 0, true); }
				return;
			}

			if (img) { img.classList.remove('is-panning'); }
			if (!g || g.type !== 'one') { return; }
			gesture = null;

			var dx = e.clientX - g.x0, dy = e.clientY - g.y0;

			if (img && scale <= 1.01) {
				applyTransform(true);
				if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.4) {
					go(dx < 0 ? 1 : -1);
					return;
				}
			}

			// Double-tap to zoom (touch / pen). Mouse uses dblclick.
			if (!moved && e.pointerType !== 'mouse' && img && overImage(e)) {
				var now = Date.now();
				if (now - lastTap < 320 && Math.abs(e.clientX - lastTapX) < 30 && Math.abs(e.clientY - lastTapY) < 30) {
					onDbl({ clientX: e.clientX, clientY: e.clientY });
					lastTap = 0;
					return;
				}
				lastTap = now; lastTapX = e.clientX; lastTapY = e.clientY;
			}

			// Click on empty backdrop closes.
			if (!moved && (g.target === stage || g.target === content) && !overImage(e)) { close(); }
		}

		/* ---------- keyboard + focus trap ---------- */
		function onKey(e) {
			var k = e.key;
			if (k === 'Escape' || k === 'Esc') { e.preventDefault(); close(); }
			else if (k === 'ArrowLeft') { if (scale > 1) { tx += 60; applyTransform(false); } else { go(-1); } }
			else if (k === 'ArrowRight') { if (scale > 1) { tx -= 60; applyTransform(false); } else { go(1); } }
			else if (k === 'ArrowUp' && scale > 1) { ty += 60; applyTransform(false); e.preventDefault(); }
			else if (k === 'ArrowDown' && scale > 1) { ty -= 60; applyTransform(false); e.preventDefault(); }
			else if (k === '+' || k === '=') { zoomBy(cfg.zoomStep || 0.5); }
			else if (k === '-' || k === '_') { zoomBy(-(cfg.zoomStep || 0.5)); }
			else if (k === '0') { setZoom(1, 0, 0, true); }
			else if (k === 'Tab') {
				var f = qsa('button:not([disabled]), video, iframe', root).filter(function (n) { return n.offsetParent !== null; });
				if (!f.length) { return; }
				var first = f[0], last = f[f.length - 1];
				if (e.shiftKey && (doc.activeElement === first || doc.activeElement === root)) { e.preventDefault(); last.focus(); }
				else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
			}
		}

		return { open: open, close: close };
	})();

	/* =========================================================
	 * Gallery (filter + slider + click → lightbox)
	 * ======================================================= */
	function Gallery(root) {
		var self = this;
		this.root = root;
		try { this.cfg = JSON.parse(clean(root.getAttribute('data-mygal'))) || {}; } catch (e) { this.cfg = {}; }
		this.items = qsa('.mygal__item', root);
		this.empty = qs('.mygal__none', root);
		this.slider = null;
		this.filter = '*';

		// Filters
		qsa('.mygal__filter', root).forEach(function (b) {
			b.addEventListener('click', function () { self.setFilter(b.getAttribute('data-filter'), b); });
		});

		// Lightbox
		if (this.cfg.lightbox) {
			this.onClick = function (e) {
				var a = e.target.closest ? e.target.closest('.mygal__link') : null;
				if (!a || !root.contains(a) || a.tagName !== 'A') { return; }
				if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) { return; }
				e.preventDefault();
				var vis = self.visible();
				var list = vis.map(function (li) { return self.data(li); });
				var idx = vis.indexOf(a.closest('.mygal__item'));
				Lightbox.open(list, Math.max(0, idx), self.cfg, a);
			};
			root.addEventListener('click', this.onClick);
		}

		if (this.cfg.layout === 'slider') { this.slider = new Slider(this); }
		else { this.initResponsive(); }
	}

	/* Grid that becomes a slider at the tablet / mobile breakpoints (same breakpoints as the CSS). */
	Gallery.prototype.initResponsive = function () {
		var self = this, c = this.cfg;
		this.mqOff = [];
		if (!win.matchMedia || (!c.sliderTablet && !c.sliderMobile)) { return; }
		var mqT = win.matchMedia('(max-width:' + (c.bpTablet || 1000) + 'px)');
		var mqM = win.matchMedia('(max-width:' + (c.bpMobile || 600) + 'px)');
		function check() {
			var want = mqM.matches ? !!c.sliderMobile : (mqT.matches && !!c.sliderTablet);
			self.setSliderMode(want);
		}
		[mqT, mqM].forEach(function (mq) {
			if (mq.addEventListener) { mq.addEventListener('change', check); self.mqOff.push(function () { mq.removeEventListener('change', check); }); }
			else if (mq.addListener) { mq.addListener(check); self.mqOff.push(function () { mq.removeListener(check); }); }
		});
		check();
	};

	Gallery.prototype.setSliderMode = function (on) {
		if (on === !!this.slider) { return; }
		var root = this.root, c = this.cfg, t = c.i18n || {};
		var list = qs('.mygal__grid, .mygal__track', root);
		if (!list) { return; }
		var wrap;
		if (on) {
			wrap = el('div', 'mygal__slider');
			var vp = el('div', 'mygal__viewport');
			list.parentNode.insertBefore(wrap, list);
			wrap.appendChild(vp);
			vp.appendChild(list);
			list.className = 'mygal__track';
			if (c.arrows) {
				[['prev', t.prev || 'Previous'], ['next', t.next || 'Next']].forEach(function (a) {
					var b = el('button', 'mygal__arrow mygal__arrow--' + a[0], ICON[a[0]].replace('<svg ', '<svg width="22" height="22" '));
					b.type = 'button';
					b.setAttribute('aria-label', a[1]);
					wrap.appendChild(b);
				});
			}
			if (c.dots) {
				var dots = el('div', 'mygal__dots');
				dots.setAttribute('role', 'group');
				dots.setAttribute('aria-label', t.slides || 'Slides');
				wrap.appendChild(dots);
			}
			root.classList.remove('mygal--grid');
			root.classList.add('mygal--slider');
			this.slider = new Slider(this);
		} else {
			this.slider.destroy();
			this.slider = null;
			wrap = list.closest ? list.closest('.mygal__slider') : null;
			list.className = 'mygal__grid';
			list.style.transform = '';
			list.style.transition = '';
			if (wrap && wrap.parentNode) { wrap.parentNode.insertBefore(list, wrap); wrap.parentNode.removeChild(wrap); }
			root.classList.remove('mygal--slider');
			root.classList.add('mygal--grid');
		}
	};

	Gallery.prototype.data = function (li) {
		var a = qs('.mygal__link', li);
		return {
			type: clean(a.getAttribute('data-type')) || 'image',
			kind: clean(a.getAttribute('data-kind')) || 'image',
			src: clean(a.getAttribute('href')),
			poster: clean(a.getAttribute('data-poster')),
			title: clean(a.getAttribute('data-title')),
			desc: clean(a.getAttribute('data-desc'))
		};
	};

	// True when another script re-created our inner markup (our stored nodes are no longer in the page).
	Gallery.prototype.stale = function () {
		var probe = this.items[0] || qs('.mygal__filter', this.root);
		return !!probe && !this.root.contains(probe);
	};

	Gallery.prototype.destroy = function () {
		if (this.mqOff) { this.mqOff.forEach(function (off) { off(); }); this.mqOff = []; }
		if (this.onClick) { this.root.removeEventListener('click', this.onClick); this.onClick = null; }
		if (this.slider) { this.slider.destroy(); this.slider = null; }
	};

	Gallery.prototype.visible = function () {
		return this.items.filter(function (li) { return !li.hasAttribute('hidden'); });
	};

	Gallery.prototype.setFilter = function (slug, button) {
		this.filter = slug;
		qsa('.mygal__filter', this.root).forEach(function (b) {
			var on = b === button;
			b.classList.toggle('is-active', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});

		var shown = 0;
		this.items.forEach(function (li) {
			var cats = (li.getAttribute('data-cats') || '').split(' ');
			var match = slug === '*' || cats.indexOf(slug) > -1;
			if (match) {
				shown++;
				if (li.hasAttribute('hidden')) {
					li.removeAttribute('hidden');
					li.classList.remove('is-entering');
					void li.offsetWidth; // restart animation
					if (!reduceMotion) { li.classList.add('is-entering'); }
				}
			} else {
				li.setAttribute('hidden', '');
				li.classList.remove('is-entering');
			}
		});
		if (this.empty) { if (shown) { this.empty.setAttribute('hidden', ''); } else { this.empty.removeAttribute('hidden'); } }
		if (this.slider) { this.slider.goTo(0, true); this.slider.update(); }
	};

	/* ---------- Slider ---------- */
	function Slider(g) {
		var self = this;
		this.g = g;
		this.cfg = g.cfg;
		this.root = g.root;
		this.viewport = qs('.mygal__viewport', g.root);
		this.track = qs('.mygal__track', g.root);
		this.prev = qs('.mygal__arrow--prev', g.root);
		this.next = qs('.mygal__arrow--next', g.root);
		this.dotsBox = qs('.mygal__dots', g.root);
		this.index = 0;
		this.spv = 1;
		this.timer = null;
		this.paused = false;
		this.offs = [];
		this.ro = null;

		if (this.prev) { this.prev.addEventListener('click', function () { self.step(-1); self.restart(); }); }
		if (this.next) { this.next.addEventListener('click', function () { self.step(1); self.restart(); }); }

		this.initDrag();

		var rt;
		function onResize() { clearTimeout(rt); rt = setTimeout(function () { self.update(true); }, 80); }
		this.bind(win, 'resize', onResize);
		this.bind(win, 'orientationchange', onResize);
		if (win.ResizeObserver) { this.ro = new ResizeObserver(onResize); this.ro.observe(this.viewport); }
		this.bind(win, 'load', function () { self.update(true); });

		// Keyboard arrows when focus is inside the slider.
		this.bind(this.root, 'keydown', function (e) {
			if (e.key === 'ArrowLeft') { self.step(-1); self.restart(); }
			else if (e.key === 'ArrowRight') { self.step(1); self.restart(); }
		});

		// Autoplay
		if (this.cfg.autoplay && !reduceMotion) {
			if (this.cfg.pauseHover) {
				this.bind(this.root, 'mouseenter', function () { self.paused = true; });
				this.bind(this.root, 'mouseleave', function () { self.paused = false; });
				this.bind(this.root, 'focusin', function () { self.paused = true; });
				this.bind(this.root, 'focusout', function () { self.paused = false; });
			}
			this.bind(doc, 'mygal:open', function () { self.lbOpen = true; });
			this.bind(doc, 'mygal:close', function () { self.lbOpen = false; });
			this.bind(doc, 'visibilitychange', function () { self.paused = doc.hidden; });
			this.start();
		}

		this.update(true);
	}

	// Add a window/document listener that destroy() can remove again.
	Slider.prototype.bind = function (target, type, fn) {
		target.addEventListener(type, fn);
		this.offs.push(function () { target.removeEventListener(type, fn); });
	};

	Slider.prototype.destroy = function () {
		this.stop();
		if (this.ro) { this.ro.disconnect(); this.ro = null; }
		this.offs.forEach(function (off) { off(); });
		this.offs = [];
	};

	Slider.prototype.start = function () {
		var self = this;
		this.stop();
		this.timer = setInterval(function () {
			if (self.paused || self.lbOpen || self.dragging) { return; }
			// Only advance while on screen.
			var r = self.root.getBoundingClientRect();
			if (r.bottom < 0 || r.top > (win.innerHeight || 800)) { return; }
			var max = self.maxIndex();
			if (self.index >= max) { self.goTo(0); } else { self.step(1); }
		}, Math.max(1000, this.cfg.delay || 4000));
	};

	Slider.prototype.stop = function () { if (this.timer) { clearInterval(this.timer); this.timer = null; } };
	Slider.prototype.restart = function () { if (this.cfg.autoplay && !reduceMotion) { this.start(); } };

	Slider.prototype.vis = function () { return this.g.visible(); };

	Slider.prototype.maxIndex = function () { return Math.max(0, this.vis().length - this.spv); };

	Slider.prototype.readSpv = function () {
		var v = parseInt(win.getComputedStyle(this.root).getPropertyValue('--mygal-spv'), 10);
		return v > 0 ? v : 1;
	};

	Slider.prototype.step = function (d) {
		var max = this.maxIndex(), n = this.index + d;
		if (n > max) { n = this.cfg.loop ? 0 : max; }
		if (n < 0) { n = this.cfg.loop ? max : 0; }
		this.goTo(n);
	};

	Slider.prototype.offsetFor = function (i) {
		var v = this.vis();
		if (!v.length) { return 0; }
		i = clamp(i, 0, Math.max(0, v.length - 1));
		return v[i].offsetLeft - v[0].offsetLeft;
	};

	Slider.prototype.goTo = function (i, instant) {
		var max = this.maxIndex();
		this.index = clamp(i, 0, max);
		if (instant) { this.track.style.transition = 'none'; }
		this.track.style.transform = 'translate3d(' + (-this.offsetFor(this.index)) + 'px,0,0)';
		if (instant) {
			void this.track.offsetWidth;
			this.track.style.transition = '';
		}
		this.syncUI();
	};

	Slider.prototype.update = function (instant) {
		this.spv = this.readSpv();
		this.goTo(this.index, instant !== false);
		this.buildDots();
		this.syncUI();
	};

	Slider.prototype.pages = function () { return Math.ceil(this.vis().length / this.spv); };

	Slider.prototype.buildDots = function () {
		if (!this.dotsBox) { return; }
		var self = this, pages = this.pages();
		this.dotsBox.innerHTML = '';
		this.dotsBox.style.display = pages > 1 ? '' : 'none';
		var label = (this.cfg.i18n && this.cfg.i18n.slide) || 'Go to slide';
		for (var p = 0; p < pages; p++) {
			(function (p) {
				var d = el('button', 'mygal__dot');
				d.type = 'button';
				d.setAttribute('aria-label', label + ' ' + (p + 1));
				d.addEventListener('click', function () { self.goTo(Math.min(p * self.spv, self.maxIndex())); self.restart(); });
				self.dotsBox.appendChild(d);
			})(p);
		}
	};

	Slider.prototype.syncUI = function () {
		var max = this.maxIndex();
		var noNav = this.vis().length <= this.spv;
		if (this.prev) { this.prev.disabled = !this.cfg.loop && this.index <= 0; this.prev.style.display = noNav ? 'none' : ''; }
		if (this.next) { this.next.disabled = !this.cfg.loop && this.index >= max; this.next.style.display = noNav ? 'none' : ''; }
		if (this.dotsBox) {
			var cur = this.index >= max && max > 0 ? this.pages() - 1 : Math.floor(this.index / this.spv);
			qsa('.mygal__dot', this.dotsBox).forEach(function (d, i) {
				var on = i === cur;
				d.classList.toggle('is-active', on);
				if (on) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
			});
		}
	};

	Slider.prototype.initDrag = function () {
		if (!this.cfg.drag) { return; }
		var self = this, vp = this.viewport, down = null, base = 0, blockClick = false;

		vp.addEventListener('pointerdown', function (e) {
			if (e.pointerType === 'mouse' && e.button !== 0) { return; }
			down = { x: e.clientX, y: e.clientY, t: Date.now(), pid: e.pointerId, active: false };
			base = self.offsetFor(self.index);
		});

		this.bind(doc, 'pointermove', function (e) {
			if (!down || e.pointerId !== down.pid) { return; }
			var dx = e.clientX - down.x, dy = e.clientY - down.y;
			if (!down.active) {
				if (Math.abs(dx) < 6) { return; }
				if (Math.abs(dy) > Math.abs(dx)) { down = null; return; } // vertical scroll
				down.active = true;
				self.dragging = true;
				vp.classList.add('is-dragging');
			}
			var max = self.offsetFor(self.maxIndex());
			var pos = base - dx;
			// Rubber-band at the edges.
			if (pos < 0) { pos = pos * 0.35; }
			if (pos > max) { pos = max + (pos - max) * 0.35; }
			self.track.style.transform = 'translate3d(' + (-pos) + 'px,0,0)';
		});

		function end(e) {
			if (!down || (e && e.pointerId !== down.pid)) { return; }
			var d = down; down = null;
			if (!d.active) { return; }
			vp.classList.remove('is-dragging');
			self.dragging = false;
			blockClick = true;
			setTimeout(function () { blockClick = false; }, 60);

			var dx = (e ? e.clientX : d.x) - d.x;
			var v = self.vis();
			var w = v.length > 1 ? (v[1].offsetLeft - v[0].offsetLeft) : (v[0] ? v[0].offsetWidth : 1);
			var fast = Math.abs(dx) / Math.max(1, Date.now() - d.t) > 0.45;
			var steps = Math.round(Math.abs(dx) / w);
			if (!steps && (Math.abs(dx) > w * 0.18 || fast)) { steps = 1; }
			if (steps) { self.index = clamp(self.index + (dx < 0 ? steps : -steps), 0, self.maxIndex()); }
			self.goTo(self.index);
			self.restart();
		}
		this.bind(doc, 'pointerup', end);
		this.bind(doc, 'pointercancel', end);

		// Don't open the lightbox after a drag.
		vp.addEventListener('click', function (e) {
			if (blockClick) { e.preventDefault(); e.stopPropagation(); }
		}, true);

		// Stop native image / link dragging from hijacking the gesture.
		vp.addEventListener('dragstart', function (e) { e.preventDefault(); });
	};

	/* ---------- boot ---------- */
	var instances = [];

	function init(scope) {
		// Tear down galleries whose markup was removed or re-created by another script.
		instances = instances.filter(function (g) {
			if (doc.documentElement.contains(g.root) && !g.stale()) { return true; }
			g.destroy();
			if (g.root.__mygal === g) { g.root.__mygal = null; }
			return false;
		});
		qsa('.mygal[data-mygal]', scope).forEach(function (r) {
			if (r.__mygal) { return; }
			r.__mygal = new Gallery(r);
			instances.push(r.__mygal);
		});
	}

	if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', function () { init(doc); }); }
	else { init(doc); }

	// Self-heal: if a theme/plugin script re-creates the gallery markup after we booted
	// (e.g. element.innerHTML = element.innerHTML), initialise the fresh copy.
	// Watching stops shortly after page load to keep this cheap.
	(function watch() {
		if (!win.MutationObserver) { return; }
		var queued = false;
		var mo = new MutationObserver(function () {
			if (queued) { return; }
			queued = true;
			(win.requestAnimationFrame || win.setTimeout)(function () { queued = false; init(doc); });
		});
		mo.observe(doc.documentElement, { childList: true, subtree: true });
		function stopLater() { setTimeout(function () { mo.disconnect(); }, 5000); }
		if (doc.readyState === 'complete') { stopLater(); } else { win.addEventListener('load', stopLater); }
	})();

	// For page builders / AJAX: window.mygalInit(container)
	win.mygalInit = init;
})();
