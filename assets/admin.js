/* iacloud GEO — admin screen */
(function ($) {
	'use strict';
	var A = window.iacaivAdmin || {};
	var T = A.i18n || {};

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function fmt(s, n) { return String(s).replace('%d', n); }
	function norm(s) {
		return String(s || '').toLowerCase()
			.replace(/[\s ​]+/g, ' ')
			.replace(/[“”"«»'’`´]/g, '')
			.trim();
	}
	function words(s) {
		var m = String(s || '').match(/[\p{L}\p{N}][\p{L}\p{N}'’\-]*/gu);
		return m ? m.length : 0;
	}
	function scoreClass(n) { return n >= 80 ? 'good' : (n >= 50 ? 'warn' : 'bad'); }

	// Circular score gauge (same markup as IACAIV_Admin::ring()).
	function ring(n) {
		n = Math.max(0, Math.min(100, parseInt(n, 10) || 0));
		return '<span class="iacaiv-ring iacaiv-ring-big iacaiv-ring-' + scoreClass(n) + '" role="img" aria-label="' + esc(T.score + ': ' + n + '/100') + '">' +
			'<svg viewBox="0 0 100 100" aria-hidden="true"><circle class="iacaiv-ring-bg" cx="50" cy="50" r="42"/>' +
			'<circle class="iacaiv-ring-fg" cx="50" cy="50" r="42" stroke-dasharray="' + (263.89 * n / 100).toFixed(2) + ' 263.89"/></svg><b>' + n + '</b></span>';
	}

	/* ---------- How AI sees you ---------- */

	// Loads the page in a hidden frame, as a person would see it, and finds the
	// text that is not in the HTML the crawler downloaded.
	function compare(url, rawText) {
		return new Promise(function (resolve) {
			var frame = document.createElement('iframe');
			var done = false;
			frame.setAttribute('aria-hidden', 'true');
			frame.tabIndex = -1;
			frame.style.cssText = 'position:absolute;left:-12000px;top:0;width:1280px;height:900px;border:0;';
			var finish = function (res) {
				if (done) { return; }
				done = true;
				setTimeout(function () { frame.remove(); }, 50);
				resolve(res);
			};
			var timer = setTimeout(function () { finish(null); }, 25000);
			frame.onload = function () {
				setTimeout(function () {
					clearTimeout(timer);
					var doc;
					try { doc = frame.contentDocument; } catch (e) { doc = null; }
					if (!doc || !doc.body) { finish(null); return; }
					try {
						var bar = doc.getElementById('wpadminbar');
						if (bar) { bar.remove(); }
						var raw = norm(rawText);
						var rawWords = {};
						raw.split(/[^\p{L}\p{N}]+/u).forEach(function (w) { if (w) { rawWords[w] = 1; } });
						var sel = 'p,li,h1,h2,h3,h4,h5,h6,td,th,dd,dt,blockquote,figcaption,summary,address';
						var hidden = [];
						var seen = {};
						doc.querySelectorAll(sel).forEach(function (el) {
							if (el.querySelector(sel) || !el.getClientRects().length) { return; }
							var text = (el.innerText || '').trim();
							if (text.length < 25) { return; }
							var n = norm(text);
							if (seen[n]) { return; }
							seen[n] = 1;
							if (raw.indexOf(n) !== -1) { return; }
							// Tolerate small differences (inline tags, spacing): most words present = seen.
							var ws = n.split(/[^\p{L}\p{N}]+/u).filter(Boolean);
							var found = ws.filter(function (w) { return rawWords[w]; }).length;
							if (ws.length && found / ws.length >= 0.8) { return; }
							hidden.push(text.replace(/\s+/g, ' ').slice(0, 220));
						});
						finish({ words: words(doc.body.innerText), hidden: hidden });
					} catch (e) {
						finish(null);
					}
				}, 2500);
			};
			frame.onerror = function () { finish(null); };
			frame.src = url;
			document.body.appendChild(frame);
		});
	}

	function renderChecks(checks) {
		var groups = { access: [], seo: [], geo: [] };
		checks.forEach(function (c) { (groups[c.group] || groups.geo).push(c); });
		var order = { bad: 0, warn: 1, good: 2 };
		var html = '<div class="iacaiv-grid iacaiv-grid-3">';
		['access', 'seo', 'geo'].forEach(function (g) {
			if (!groups[g].length) { return; }
			groups[g].sort(function (a, b) { return order[a.status] - order[b.status]; });
			html += '<div class="iacaiv-card"><h3>' + esc(T[g]) + '</h3><ul class="iacaiv-list">';
			groups[g].forEach(function (c) {
				html += '<li class="iacaiv-st-' + esc(c.status) + '"><span class="iacaiv-dot" aria-hidden="true"></span><span>' + esc(c.label) +
					(c.tip ? '<small>' + esc(c.tip) + '</small>' : '') + '</span></li>';
			});
			html += '</ul></div>';
		});
		return html + '</div>';
	}

	function score(checks) {
		if (!checks.length) { return 0; }
		var sum = 0;
		checks.forEach(function (c) { sum += c.status === 'good' ? 1 : (c.status === 'warn' ? 0.5 : 0); });
		var s = Math.round(sum * 100 / checks.length);
		if (checks.some(function (c) { return c.group === 'access' && c.status === 'bad'; })) { s = Math.min(s, 30); }
		return s;
	}

	function render(data, cmp) {
		var checks = data.checks.slice();
		var hiddenCount = 0;
		if (cmp && data.code === 200) {
			hiddenCount = cmp.hidden.length;
			checks.push(hiddenCount
				? { group: 'geo', status: hiddenCount >= 3 ? 'bad' : 'warn', label: fmt(T.hiddenBad, hiddenCount), tip: T.hiddenTip }
				: { group: 'geo', status: 'good', label: T.hiddenGood, tip: '' });
		}
		var s = score(checks);
		var p = data.page;

		var html = '<div class="iacaiv-card iacaiv-summary">' +
			ring(s) +
			'<div><strong class="iacaiv-summary-title">' + esc(p.title || data.url) + '</strong><br><a href="' + esc(data.url) + '" target="_blank" rel="noopener">' + esc(data.url) + '</a>' +
			'<br><small>' + esc(data.botName) + ' · HTTP ' + esc(data.code) + ' · ' + esc(data.time) + ' ' + esc(T.seconds) + '</small></div></div>';

		if (data.code === 200) {
			html += '<div class="iacaiv-card"><div class="iacaiv-vs">' +
				'<div><span>' + esc(T.person) + '</span><b>' + (cmp ? cmp.words : '—') + '</b> ' + esc(T.words) + '</div>' +
				'<div><span>' + esc(T.crawler) + '</span><b>' + esc(p.words) + '</b> ' + esc(T.words) + '</div></div>';
			if (!cmp) {
				html += '<p class="description">' + esc(T.noCompare) + '</p>';
			} else if (cmp.hidden.length) {
				html += '<h3>' + esc(T.hiddenList) + '</h3><ul class="iacaiv-hidden">';
				cmp.hidden.slice(0, 20).forEach(function (t) { html += '<li>' + esc(t) + '</li>'; });
				html += '</ul>';
			}
			html += '</div>';
		}

		html += renderChecks(checks);

		var rows = '';
		Object.keys(data.robots || {}).forEach(function (k) {
			var v = data.robots[k];
			rows += '<tr><td>' + esc(k) + '</td><td class="iacaiv-st-' + (v === null ? 'warn' : (v ? 'good' : 'bad')) + '"><span class="iacaiv-dot"></span> ' +
				esc(v === null ? T.unknown : (v ? T.yes : T.no)) + '</td></tr>';
		});
		html += '<div class="iacaiv-grid iacaiv-grid-2"><div class="iacaiv-card"><h3>' + esc(T.robots) + '</h3><table class="widefat striped"><tbody>' + rows + '</tbody></table>' +
			'<p class="description">' + esc(T.schema) + ': ' + esc((p.schema && p.schema.length) ? p.schema.join(', ') : T.none) + '</p></div>';

		html += '<div class="iacaiv-card"><h3>' + esc(T.headings) + '</h3><ul class="iacaiv-heads">';
		(p.heads || []).forEach(function (h) { html += '<li class="iacaiv-' + esc(h[0]) + '"><b>' + esc(h[0].toUpperCase()) + '</b> ' + esc(h[1]) + '</li>'; });
		html += '</ul></div></div>';

		if (p.text) {
			html += '<details class="iacaiv-card"><summary>' + esc(T.rawText) + '</summary><pre class="iacaiv-pre iacaiv-raw">' + esc(p.text) + '</pre></details>';
		}

		$('#iacaiv-result').html(html);

		save(data, s, checks, hiddenCount);
	}

	function issues(checks) {
		return checks.filter(function (c) { return c.status !== 'good'; })
			.sort(function (a, b) { return (a.status === 'bad' ? 0 : 1) - (b.status === 'bad' ? 0 : 1); })
			.map(function (c) { return (c.status === 'bad' ? '✖ ' : '▲ ') + c.label; });
	}

	function save(data, s, checks, hiddenCount) {
		return $.post(A.ajax, {
			action: 'iacaiv_save_score', nonce: A.nonce, url: data.url, score: s,
			bad: checks.filter(function (c) { return c.status === 'bad'; }).length,
			warn: checks.filter(function (c) { return c.status === 'warn'; }).length,
			hidden: hiddenCount, bot: data.bot, issues: issues(checks)
		});
	}

	// Runs the whole check of one URL without drawing it (used by Pro, "All pages").
	function check(url, bot) {
		return new Promise(function (resolve) {
			$.post(A.ajax, { action: 'iacaiv_inspect', nonce: A.nonce, url: url, bot: bot || 'OAI-SearchBot' })
				.done(function (res) {
					if (!res || !res.success) { resolve({ url: url, error: res && res.data ? res.data.message : T.error }); return; }
					var data = res.data;
					var finish = function (cmp) {
						var checks = data.checks.slice();
						var hiddenCount = cmp ? cmp.hidden.length : 0;
						if (cmp) {
							checks.push(hiddenCount
								? { group: 'geo', status: hiddenCount >= 3 ? 'bad' : 'warn', label: fmt(T.hiddenBad, hiddenCount), tip: '' }
								: { group: 'geo', status: 'good', label: T.hiddenGood, tip: '' });
						}
						var s = score(checks);
						save(data, s, checks, hiddenCount).always(function () {
							resolve({ url: url, score: s, issues: issues(checks), hidden: hiddenCount });
						});
					};
					if (data.code !== 200) { finish(null); return; }
					compare(data.url, data.page.text).then(finish);
				})
				.fail(function () { resolve({ url: url, error: T.error }); });
		});
	}
	window.iacaivLib = { check: check, scoreClass: scoreClass, ring: ring, esc: esc };

	function inspect(url, bot) {
		var $out = $('#iacaiv-result');
		var $btn = $('.iacaiv-inspect-form button').prop('disabled', true);
		$out.html('<div class="iacaiv-card iacaiv-loading"><span class="spinner is-active"></span> ' + esc(T.checking) + '</div>');
		$.post(A.ajax, { action: 'iacaiv_inspect', nonce: A.nonce, url: url, bot: bot })
			.done(function (res) {
				if (!res || !res.success) {
					$out.html('<div class="notice notice-error inline"><p>' + esc(res && res.data && res.data.message ? res.data.message : T.error) + '</p></div>');
					$btn.prop('disabled', false);
					return;
				}
				var data = res.data;
				if (data.code !== 200) { render(data, null); $btn.prop('disabled', false); return; }
				$out.find('.iacaiv-loading').html('<span class="spinner is-active"></span> ' + esc(T.comparing));
				compare(data.url, data.page.text).then(function (cmp) {
					render(data, cmp);
					$btn.prop('disabled', false);
				});
			})
			.fail(function () {
				$out.html('<div class="notice notice-error inline"><p>' + esc(T.error) + '</p></div>');
				$btn.prop('disabled', false);
			});
	}

	$(function () {
		var $form = $('.iacaiv-inspect-form');
		$form.on('submit', function (e) {
			e.preventDefault();
			inspect($('#iacaiv-url').val(), $('#iacaiv-bot').val());
		});
		if ($form.data('autorun') === 1 || $form.data('autorun') === '1') { $form.trigger('submit'); }

		/* ---------- Ask the AI ---------- */
		var toast = function (msg) {
			var $t = $('<div class="iacaiv-toast" role="status"></div>').text(msg).appendTo('body');
			setTimeout(function () { $t.addClass('is-on'); }, 10);
			setTimeout(function () { $t.remove(); }, 4500);
		};
		var copy = function (text) {
			if (navigator.clipboard && window.isSecureContext) { return navigator.clipboard.writeText(text).catch(function () {}); }
			var ta = $('<textarea>').val(text).css({ position: 'fixed', left: '-9999px' }).appendTo('body');
			ta[0].select();
			try { document.execCommand('copy'); } catch (e) { /* ignore */ }
			ta.remove();
			return Promise.resolve();
		};
		$('.iacaiv-questions').on('click', '.iacaiv-open', function () {
			var q = $(this).closest('.iacaiv-q').data('question');
			var key = $(this).closest('.iacaiv-engine').data('engine');
			var eng = (A.engines || {})[key];
			if (!eng) { return; }
			if (eng.url) {
				copy(q);
				window.open(eng.url.replace('%s', encodeURIComponent(q)), '_blank', 'noopener');
			} else {
				var w = window.open(eng.open, '_blank', 'noopener');
				copy(q).then(function () { toast(T.copied); });
				if (!w) { toast(T.copied); }
			}
		});
		$('.iacaiv-questions').on('click', '.iacaiv-r', function () {
			var $b = $(this);
			var $eng = $b.closest('.iacaiv-engine');
			$.post(A.ajax, {
				action: 'iacaiv_answer',
				nonce: A.nonce,
				question: $b.closest('.iacaiv-q').data('question'),
				engine: $eng.data('engine'),
				result: $b.data('result')
			}).done(function (res) {
				if (res && res.success) {
					$eng.find('.iacaiv-r').removeClass('is-on');
					$b.addClass('is-on');
					$eng.find('.iacaiv-when').text(res.data.date);
				}
			});
		});

		/* ---------- Crawler presets ---------- */
		$('.iacaiv-presets').on('click', 'button', function () {
			var preset = $(this).data('preset');
			$('.iacaiv-bots tbody tr').each(function () {
				var block = preset === 'training' && $(this).data('kind') === 'training';
				$(this).find('input[value="' + (block ? 'block' : 'allow') + '"]').prop('checked', true);
			});
		});

		/* ---------- Media picker ---------- */
		$('.iacaiv').on('click', '.iacaiv-pick', function (e) {
			e.preventDefault();
			var $box = $(this).closest('.iacaiv-media');
			var frame = wp.media({ title: T.chooseImage, button: { text: T.useImage }, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				$box.find('input').val(att.url);
				$box.find('img').attr('src', att.url).prop('hidden', false);
			});
			frame.open();
		});
		$('.iacaiv').on('input', '.iacaiv-media input', function () {
			var v = $(this).val();
			$(this).siblings('img').attr('src', v).prop('hidden', !v);
		});
	});
})(jQuery);
