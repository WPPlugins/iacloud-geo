/* iacloud GEO — counts visitors that arrive from an AI assistant.
   No cookies and no personal data: only "1 visit from <source> to <page>". */
(function () {
	var c = window.iacaivTrack;
	if (!c || !c.sig || !navigator.sendBeacon) { return; }
	var source = '';
	try {
		var utm = new URLSearchParams(location.search).get('utm_source') || '';
		var ref = document.referrer ? new URL(document.referrer).hostname : '';
		var check = function (host) {
			host = (host || '').toLowerCase().replace(/^www\./, '');
			for (var h in c.hosts) {
				if (host === h || host.slice(-(h.length + 1)) === '.' + h) { return c.hosts[h]; }
			}
			return '';
		};
		source = check(ref) || check(utm);
		if (!source) { return; }
		var key = 'iacaiv:' + source + ':' + c.path;
		if (sessionStorage.getItem(key)) { return; }
		sessionStorage.setItem(key, '1');
	} catch (e) {
		if (!source) { return; }
	}
	var data = new FormData();
	data.append('source', source);
	data.append('path', c.path);
	data.append('sig', c.sig);
	navigator.sendBeacon(c.url, data);
})();
