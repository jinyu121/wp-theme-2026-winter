/**
 * 二〇二六 · 冬日雪境 — Interactive Winter Atmosphere & System Light/Dark Sync
 */
(function () {
	'use strict';

	var root = document.documentElement;
	var darkQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
	var reducedMotionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

	/* =========================================================================
	 * 1. System-first Light / Dark Theme Switcher (auto -> light -> dark -> auto)
	 * ========================================================================= */
	var THEME_ORDER = ['auto', 'light', 'dark'];
	var THEME_LABELS = { auto: '系统', light: '晴雪', dark: '雪夜' };

	function resolveTheme(pref) {
		if (pref === 'dark' || pref === 'light') {
			return pref;
		}
		return (darkQuery && darkQuery.matches) ? 'dark' : 'light';
	}

	function applyTheme(pref, persist) {
		var resolved = resolveTheme(pref);
		root.dataset.themePref = pref;
		root.dataset.theme = resolved;
		if (persist) {
			try {
				localStorage.setItem('hw-theme-pref', pref);
			} catch (e) {}
		}
		var labelEl = document.getElementById('hw-theme-label');
		if (labelEl) {
			labelEl.textContent = THEME_LABELS[pref] || '系统';
		}
		var btn = document.getElementById('hw-theme-toggle');
		if (btn) {
			btn.setAttribute('aria-label', '当前主题：' + (THEME_LABELS[pref] || '系统') + '，点击切换');
		}
	}

	function initThemeToggle() {
		var saved = 'auto';
		try {
			saved = localStorage.getItem('hw-theme-pref') || 'auto';
		} catch (e) {}
		applyTheme(saved, false);

		var btn = document.getElementById('hw-theme-toggle');
		if (btn) {
			btn.addEventListener('click', function () {
				var cur = root.dataset.themePref || 'auto';
				var next = THEME_ORDER[(THEME_ORDER.indexOf(cur) + 1) % THEME_ORDER.length];
				applyTheme(next, true);
			});
		}

		if (darkQuery) {
			var onSystemChange = function () {
				if ((root.dataset.themePref || 'auto') === 'auto') {
					applyTheme('auto', false);
				}
			};
			if (darkQuery.addEventListener) {
				darkQuery.addEventListener('change', onSystemChange);
			} else if (darkQuery.addListener) {
				darkQuery.addListener(onSystemChange);
			}
		}
	}

	/* =========================================================================
	 * 2. Gentle 3-Layer Bokeh Snowfall Canvas (Light/Dark Adaptive)
	 * ========================================================================= */
	var snowActive = true;
	var snowRaf = null;
	var mouseWind = 0;
	var targetWind = 0;

	function initSnowfall() {
		var canvas = document.getElementById('hw-snow-canvas');
		var toggleBtn = document.getElementById('hw-snow-toggle');
		if (!canvas || !canvas.getContext) return;

		var ctx = canvas.getContext('2d');
		var width = 0;
		var height = 0;
		var dpr = Math.min(window.devicePixelRatio || 1, 2);
		var flakes = [];

		var savedSnow = 'on';
		try {
			savedSnow = localStorage.getItem('hw-snow') || 'on';
		} catch (e) {}
		if (reducedMotionQuery && reducedMotionQuery.matches) {
			savedSnow = 'off';
		}
		snowActive = savedSnow !== 'off';
		root.dataset.snow = snowActive ? 'on' : 'off';

		function updateToggleUI() {
			if (!toggleBtn) return;
			toggleBtn.setAttribute('aria-pressed', snowActive ? 'true' : 'false');
			toggleBtn.classList.toggle('is-active', snowActive);
		}
		updateToggleUI();

		function resize() {
			width = window.innerWidth;
			height = window.innerHeight;
			canvas.width = Math.floor(width * dpr);
			canvas.height = Math.floor(height * dpr);
			canvas.style.width = width + 'px';
			canvas.style.height = height + 'px';
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

			var desired = Math.min(82, Math.max(32, Math.floor((width * height) / 21000)));
			while (flakes.length < desired) {
				flakes.push(makeFlake(true));
			}
			if (flakes.length > desired) {
				flakes.length = desired;
			}
		}

		function makeFlake(randomY) {
			var layer = Math.random(); // 0 = far, 1 = near
			var r = 1.1 + layer * 2.9;
			return {
				x: Math.random() * (width || 1200),
				y: randomY ? Math.random() * (height || 800) : -12 - Math.random() * 40,
				r: r,
				speedY: 0.35 + layer * 0.95,
				driftAmp: 0.25 + Math.random() * 0.55,
				driftFreq: 0.004 + Math.random() * 0.008,
				phase: Math.random() * Math.PI * 2,
				alpha: 0.28 + layer * 0.52,
				sparkle: Math.random() > 0.78
			};
		}

		var tick = 0;
		function frame() {
			if (!snowActive || document.hidden) {
				snowRaf = null;
				return;
			}
			tick++;
			mouseWind += (targetWind - mouseWind) * 0.03;
			ctx.clearRect(0, 0, width, height);

			var isDark = root.dataset.theme === 'dark';

			for (var i = 0; i < flakes.length; i++) {
				var f = flakes[i];
				f.y += f.speedY;
				f.x += Math.sin(tick * f.driftFreq + f.phase) * f.driftAmp + mouseWind * (0.4 + f.r * 0.18);

				if (f.y > height + 16) {
					flakes[i] = makeFlake(false);
					continue;
				}
				if (f.x > width + 20) f.x = -16;
				if (f.x < -20) f.x = width + 16;

				var a = f.alpha;
				if (f.sparkle) {
					a *= 0.72 + 0.28 * Math.sin(tick * 0.05 + f.phase);
				}

				ctx.beginPath();
				ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
				if (isDark) {
					ctx.fillStyle = 'rgba(226, 240, 255, ' + (a * 0.85).toFixed(3) + ')';
				} else {
					// Subtle cool glacier-crystal tint so snow is delicately visible on bright snowlight canvas
					ctx.fillStyle = 'rgba(96, 165, 250, ' + (a * 0.34).toFixed(3) + ')';
				}
				ctx.fill();

				if (f.r > 2.4) {
					ctx.beginPath();
					ctx.arc(f.x, f.y, f.r * 0.45, 0, Math.PI * 2);
					ctx.fillStyle = isDark
						? 'rgba(255, 255, 255, ' + (a * 0.95).toFixed(3) + ')'
						: 'rgba(255, 255, 255, ' + (a * 0.82).toFixed(3) + ')';
					ctx.fill();
				}
			}

			snowRaf = window.requestAnimationFrame(frame);
		}

		function startSnow() {
			if (!snowRaf && snowActive && !document.hidden) {
				snowRaf = window.requestAnimationFrame(frame);
			}
		}

		function stopSnow() {
			if (snowRaf) {
				window.cancelAnimationFrame(snowRaf);
				snowRaf = null;
			}
			ctx.clearRect(0, 0, width, height);
		}

		resize();
		window.addEventListener('resize', resize, { passive: true });
		window.addEventListener('mousemove', function (e) {
			if (!width) return;
			targetWind = ((e.clientX / width) - 0.5) * 1.1;
		}, { passive: true });

		document.addEventListener('visibilitychange', function () {
			if (document.hidden) {
				if (snowRaf) {
					window.cancelAnimationFrame(snowRaf);
					snowRaf = null;
				}
			} else if (snowActive) {
				startSnow();
			}
		});

		if (toggleBtn) {
			toggleBtn.addEventListener('click', function () {
				snowActive = !snowActive;
				root.dataset.snow = snowActive ? 'on' : 'off';
				try {
					localStorage.setItem('hw-snow', snowActive ? 'on' : 'off');
				} catch (e) {}
				updateToggleUI();
				if (snowActive) {
					startSnow();
				} else {
					stopSnow();
				}
			});
		}

		if (snowActive) {
			startSnow();
		}
	}

	/* =========================================================================
	 * 3. Frost-Glint Card Spotlight Hover
	 * ========================================================================= */
	function initCardSpotlight() {
		var cards = document.querySelectorAll('.hw-post-card, .hw-hero, .is-style-frost-card');
		cards.forEach(function (card) {
			card.addEventListener('mousemove', function (e) {
				var rect = card.getBoundingClientRect();
				card.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
				card.style.setProperty('--my', (e.clientY - rect.top) + 'px');
			}, { passive: true });
		});
	}

	/* =========================================================================
	 * 4. Reading Progress Bar & Back-to-Top Frost Button
	 * ========================================================================= */
	function initScrollUX() {
		var progressBar = document.querySelector('.hw-read-progress-bar');
		var topBtn = document.getElementById('hw-back-to-top');

		function onScroll() {
			var scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
			var docHeight = Math.max(
				document.documentElement.scrollHeight - window.innerHeight,
				1
			);

			if (progressBar) {
				var pct = Math.min(100, Math.max(0, (scrollTop / docHeight) * 100));
				progressBar.style.width = pct.toFixed(2) + '%';
			}

			if (topBtn) {
				topBtn.classList.toggle('is-visible', scrollTop > 380);
			}
		}

		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();

		if (topBtn) {
			topBtn.addEventListener('click', function () {
				window.scrollTo({ top: 0, behavior: 'smooth' });
			});
		}
	}

	/* =========================================================================
	 * 5. Compact Header Search Toggle on Narrow / Mobile Screens
	 * ========================================================================= */
	function initHeaderSearch() {
		var headerBar = document.querySelector('.hw-header-bar');
		var searchForm = document.querySelector('.hw-header-search');
		if (!headerBar || !searchForm) return;

		var input = searchForm.querySelector('.wp-block-search__input');
		var submitBtn = searchForm.querySelector('.wp-block-search__button');
		var mq = window.matchMedia ? window.matchMedia('(max-width: 980px)') : null;

		function isCompact() {
			return mq ? mq.matches : window.innerWidth <= 980;
		}

		function openSearch() {
			headerBar.classList.add('is-search-open');
			if (input) {
				setTimeout(function () { input.focus(); }, 30);
			}
		}

		function closeSearch() {
			headerBar.classList.remove('is-search-open');
		}

		if (submitBtn) {
			submitBtn.addEventListener('click', function (e) {
				if (isCompact() && !headerBar.classList.contains('is-search-open')) {
					e.preventDefault();
					openSearch();
				}
			});
		}

		searchForm.addEventListener('click', function (e) {
			if (isCompact() && !headerBar.classList.contains('is-search-open')) {
				e.preventDefault();
				openSearch();
			}
		});

		document.addEventListener('click', function (e) {
			if (headerBar.classList.contains('is-search-open') && !searchForm.contains(e.target)) {
				closeSearch();
			}
		});

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && headerBar.classList.contains('is-search-open')) {
				closeSearch();
			}
		});
	}

	/* =========================================================================
	 * 6. Procedural Random Snowdrifts per Card (Runs Once, < 1ms)
	 * ========================================================================= */
	function buildSnowPath(points) {
		var d = 'M0,0 L900,0 L900,' + points[points.length - 1].y.toFixed(1);
		for (var i = points.length - 1; i > 0; i--) {
			var p1 = points[i];
			var p0 = points[i - 1];
			var midX = ((p1.x + p0.x) / 2).toFixed(1);
			d += ' C' + midX + ',' + p1.y.toFixed(1) + ' ' + midX + ',' + p0.y.toFixed(1) + ' ' + p0.x.toFixed(1) + ',' + p0.y.toFixed(1);
		}
		return d + ' Z';
	}

	function generateSnowcapSvg() {
		var segs = 5 + Math.floor(Math.random() * 4); // 5..8 smooth waves
		var topPts = [];
		var backPts = [];
		var bias = (Math.random() - 0.5) * 3.5; // slight wind-blown lean left or right

		for (var i = 0; i <= segs; i++) {
			var t = i / segs;
			var x = (i === 0 || i === segs)
				? t * 900
				: (t + (Math.random() - 0.5) * (0.36 / segs)) * 900;
			// Taper gently near rounded corners, puffier organic mounds inside
			var edgeFade = (i === 0 || i === segs) ? 0.38 : 1;
			var lean = bias * (t - 0.5);
			var yTop = Math.max(3.2, Math.min(18.5, (5.5 + Math.random() * 11.5 + lean) * edgeFade));
			var yBack = Math.min(23.5, yTop + 2.2 + Math.random() * 2.4);
			topPts.push({ x: x, y: yTop });
			backPts.push({ x: x, y: yBack });
		}

		var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 24" preserveAspectRatio="none">'
			+ '<path d="' + buildSnowPath(backPts) + '" fill="#dbeafe" fill-opacity="0.52"/>'
			+ '<path d="' + buildSnowPath(topPts) + '" fill="#ffffff" fill-opacity="0.96"/>'
			+ '</svg>';

		return 'url("data:image/svg+xml,' + encodeURIComponent(svg) + '")';
	}

	function initRandomSnowcaps() {
		var cards = document.querySelectorAll(
			'.hw-post-card, .hw-article-header, .hw-article-sheet, .hw-archive-header, .hw-comments-wrap, .hw-footer-card, .hw-404-card, .is-style-frost-card'
		);
		cards.forEach(function (card) {
			card.style.setProperty('--hw-snowcap-img', generateSnowcapSvg());
			card.style.setProperty('--hw-snowcap-h', (14 + Math.floor(Math.random() * 6)) + 'px');
		});
	}

	function boot() {
		initThemeToggle();
		initSnowfall();
		initCardSpotlight();
		initScrollUX();
		initHeaderSearch();
		initRandomSnowcaps();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
