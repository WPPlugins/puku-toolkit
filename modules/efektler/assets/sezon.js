/*
 * Erinay sezon süsleri. Yalnızca o gün bir süs açıksa efekt.js tarafından yüklenir.
 * Süsler (bayrak, bayram, ışık, kurdele) sayfanın üstündedir ve sayfayla kayar;
 * tanecikler (kar, kalp, çiçek, yaprak) tek bir tuvalde çizilir. Hiçbiri tıklamayı engellemez.
 */
(function () {
	'use strict';
	var v = window.erinayEfekt;
	var liste = window.erinayEfektSezon || [];
	if (!v || !liste.length || document.getElementById('ef-sezon')) { return; }

	var az = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var var_ = function (ad) { return liste.indexOf(ad) !== -1; };

	var CSS = ''
		+ '#ef-sezon{position:absolute;top:var(--wp-admin--admin-bar--height,0px);left:0;width:100%;height:0;z-index:99980;pointer-events:none}'
		+ '#ef-sezon *{pointer-events:none}'
		+ '.ef-ip{position:absolute;top:0;left:0;width:100%;overflow:visible}'
		+ '.ef-ip svg.ef-tel{position:absolute;top:0;left:0;overflow:visible}'
		+ '.ef-ip path{fill:none;stroke:#3b3b3b;stroke-width:1.5}'
		/* ampuller */
		+ '.ef-amp{position:absolute;width:10px;height:14px;margin-left:-5px;border-radius:50% 50% 45% 45%/60% 60% 40% 40%;background:var(--r);box-shadow:0 0 10px 3px var(--r);animation:ef-yan 1.4s ease-in-out infinite alternate}'
		+ '.ef-amp:before{content:"";position:absolute;top:-4px;left:2px;width:6px;height:5px;border-radius:1px;background:#444}'
		+ '@keyframes ef-yan{to{opacity:.35;box-shadow:0 0 2px 0 var(--r)}}'
		/* bayraklar */
		+ '.ef-bay{position:absolute;width:36px;height:24px;margin-left:-18px;transform-origin:50% 0;animation:ef-sal 3.2s ease-in-out infinite alternate;filter:drop-shadow(0 2px 2px rgba(0,0,0,.18))}'
		+ '.ef-bay svg{display:block;width:100%;height:100%}'
		+ '@keyframes ef-sal{from{transform:rotate(-4deg)}to{transform:rotate(4deg)}}'
		/* bayram süsü */
		+ '.ef-sus{position:absolute;top:0;width:2px;margin-left:-1px;background:linear-gradient(#b8860b,#e2b33c);transform-origin:50% 0;animation:ef-sal 4s ease-in-out infinite alternate}'
		+ '.ef-sus svg{position:absolute;left:50%;bottom:-2px;transform:translate(-50%,100%);filter:drop-shadow(0 2px 3px rgba(0,0,0,.25))}'
		/* kurdele */
		+ '.ef-kurdele{position:absolute;top:10px;left:10px;width:56px;height:56px}'
		+ '@media (max-width:600px){.ef-kurdele{width:44px;height:44px}.ef-bay{width:28px;height:19px;margin-left:-14px}}'
		+ '#ef-tuval{position:fixed;inset:0;width:100%;height:100%;z-index:99985;pointer-events:none}'
		+ '@media (prefers-reduced-motion:reduce){.ef-amp,.ef-bay,.ef-sus{animation:none}}'
		+ '@media print{#ef-sezon,#ef-tuval{display:none!important}}';

	var st = document.createElement('style');
	st.id = 'ef-sezon-css';
	st.textContent = CSS;
	document.head.appendChild(st);

	var kok = document.createElement('div');
	kok.id = 'ef-sezon';
	kok.setAttribute('aria-hidden', 'true');
	document.body.insertBefore(kok, document.body.firstChild);

	var BAYRAK = '<svg viewBox="0 0 1200 800"><rect width="1200" height="800" fill="#E30A17"/><circle cx="425" cy="400" r="200" fill="#fff"/><circle cx="475" cy="400" r="160" fill="#E30A17"/><polygon fill="#fff" points="583.334,400 764.235,458.779 652.431,304.894 652.431,495.106 764.235,341.221"/></svg>';
	var ALTIN = '#d4a017';
	var YILDIZ = function (b) { return '<svg width="' + b + '" height="' + b + '" viewBox="0 0 24 24"><polygon fill="' + ALTIN + '" stroke="#a8790a" stroke-width=".6" points="12,1.5 14.9,8.3 22,8.9 16.6,13.6 18.3,21 12,17.1 5.7,21 7.4,13.6 2,8.9 9.1,8.3"/></svg>'; };
	var hilalNo = 0;
	var HILAL = function (b) {
		var id = 'ef-hm' + (hilalNo++);
		return '<svg width="' + b + '" height="' + b + '" viewBox="0 0 24 24"><defs><mask id="' + id + '"><rect width="24" height="24" fill="#fff"/><circle cx="15.5" cy="10" r="8" fill="#000"/></mask></defs>'
			+ '<circle cx="12" cy="12" r="10" fill="' + ALTIN + '" mask="url(#' + id + ')"/></svg>';
	};
	var KURDELE = '<svg viewBox="0 0 64 64" class="ef-kurdele"><path fill="#111" stroke="#fff" stroke-width="1.5" stroke-linejoin="round" d="M32 5c-7 0-12 6-12 13 0 5 3 10 6 14L12 57l8 4 12-20 12 20 8-4-14-25c3-4 6-9 6-14 0-7-5-13-12-13zm0 7c3 0 5 3 5 6s-2 7-5 10c-3-3-5-7-5-10s2-6 5-6z"/></svg>';

	/* Sarkan ip: genişliği parçalara bölüp her parçada aşağı sarkan eğri; f(x,y,i) her öğe için çağrılır. */
	function ip(yukseklik, parca, sarkma, adimlar, f) {
		var k = document.createElement('div');
		k.className = 'ef-ip';
		k.style.height = yukseklik + 'px';
		var W = document.documentElement.clientWidth;
		var n = Math.max(2, Math.round(W / parca));
		var p = W / n;
		var y0 = 4, yc = y0 + sarkma * 2;
		var d = 'M0,' + y0;
		var html = '';
		var sira = 0;
		for (var i = 0; i < n; i++) {
			var x = i * p;
			d += ' Q' + (x + p / 2).toFixed(1) + ',' + yc + ' ' + (x + p).toFixed(1) + ',' + y0;
			adimlar.forEach(function (t) {
				var y = (1 - t) * (1 - t) * y0 + 2 * t * (1 - t) * yc + t * t * y0;
				html += f(x + p * t, y, sira++);
			});
		}
		k.innerHTML = '<svg class="ef-tel" width="' + W + '" height="' + yukseklik + '"><path d="' + d + '"/></svg>' + html;
		return k;
	}

	function susler() {
		kok.innerHTML = '';
		var dar = window.innerWidth < 600;
		if (var_('isik')) {
			var renk = ['#ff4d4d', '#ffd23f', '#3ddc84', '#4da3ff', '#ff7ad9'];
			kok.appendChild(ip(40, dar ? 48 : 60, 7, [0.5], function (x, y, i) {
				return '<i class="ef-amp" style="left:' + x.toFixed(1) + 'px;top:' + (y + 2).toFixed(1) + 'px;--r:' + renk[i % renk.length] + ';animation-delay:' + ((i % 3) * 0.45).toFixed(2) + 's"></i>';
			}));
		}
		if (var_('bayrak')) {
			kok.appendChild(ip(60, dar ? 150 : 240, 12, [0.2, 0.5, 0.8], function (x, y, i) {
				return '<span class="ef-bay" style="left:' + x.toFixed(1) + 'px;top:' + y.toFixed(1) + 'px;animation-delay:-' + ((i * 0.7) % 3.2).toFixed(2) + 's">' + BAYRAK + '</span>';
			}));
		}
		if (var_('bayram')) {
			var W = document.documentElement.clientWidth;
			var yer = dar ? [0.12, 0.36, 0.64, 0.88] : [0.06, 0.16, 0.27, 0.73, 0.84, 0.94];
			var uz = dar ? [26, 54, 38, 22] : [40, 90, 60, 70, 34, 96];
			var html = '';
			yer.forEach(function (o, i) {
				var hilal = i % 2 === 0;
				var b = dar ? (hilal ? 26 : 18) : (hilal ? 34 : 24);
				html += '<span class="ef-sus" style="left:' + Math.round(W * o) + 'px;height:' + uz[i] + 'px;animation-delay:-' + (i * 0.9).toFixed(1) + 's">' + (hilal ? HILAL(b) : YILDIZ(b)) + '</span>';
			});
			var k = document.createElement('div');
			k.className = 'ef-ip';
			k.innerHTML = html;
			kok.appendChild(k);
		}
		if (var_('kurdele')) {
			var kd = document.createElement('div');
			kd.innerHTML = KURDELE;
			kok.appendChild(kd.firstChild);
		}
	}
	susler();
	var bekle;
	var sonGenislik = window.innerWidth;
	window.addEventListener('resize', function () {
		if (window.innerWidth === sonGenislik) { return; } // telefonda adres çubuğu açılıp kapanınca yeniden çizme
		sonGenislik = window.innerWidth;
		clearTimeout(bekle);
		bekle = setTimeout(susler, 200);
	});

	/* ---------- Tanecikler ---------- */
	var tur = ['kalp', 'cicek', 'kar', 'yaprak'].filter(var_)[0];
	if (!tur || az) { return; }

	var tuval = document.createElement('canvas');
	tuval.id = 'ef-tuval';
	tuval.setAttribute('aria-hidden', 'true');
	document.body.appendChild(tuval);
	var c = tuval.getContext('2d');
	if (!c) { return; }

	var W = 0, H = 0, dpr = 1;
	function boyut() {
		dpr = Math.min(2, window.devicePixelRatio || 1);
		W = window.innerWidth;
		H = window.innerHeight;
		tuval.width = Math.round(W * dpr);
		tuval.height = Math.round(H * dpr);
		c.setTransform(dpr, 0, 0, dpr, 0, 0);
	}
	boyut();
	window.addEventListener('resize', boyut);

	var yog = { az: 25, orta: 50, cok: 90 }[v.sezon.yogunluk] || 50;
	if (tur !== 'kar') { yog *= 0.6; }
	if (W < 768) { yog *= 0.5; }
	var adet = Math.max(8, Math.round(yog));

	var RENK = {
		kalp: ['#ff4d6d', '#ff8fa3', '#e5383b', '#ffb3c1', '#c9184a'],
		cicek: ['#ffc2d1', '#ffb3c6', '#ff8fab', '#fde2e4', '#f9a8d4'],
		yaprak: ['#d97706', '#b45309', '#ea580c', '#ca8a04', '#9a3412', '#a16207']
	};
	var rs = function (a, b) { return a + Math.random() * (b - a); };

	function yeni(ilk) {
		var p = {
			x: Math.random() * W,
			y: ilk ? Math.random() * H : -20,
			faz: Math.random() * Math.PI * 2,
			don: rs(0, Math.PI * 2),
			vdon: rs(-0.03, 0.03)
		};
		if (tur === 'kar') {
			p.r = rs(1.5, 4);
			p.vy = rs(0.35, 0.9) + p.r * 0.12;
			p.sal = rs(0.3, 1.1);
			p.a = rs(0.7, 1);
		} else {
			p.r = tur === 'kalp' ? rs(7, 14) : tur === 'yaprak' ? rs(8, 15) : rs(5, 10);
			p.vy = rs(0.5, 1.1);
			p.sal = rs(0.6, 1.6);
			p.a = rs(0.75, 0.95);
			p.renk = RENK[tur][Math.floor(Math.random() * RENK[tur].length)];
			if (tur !== 'kalp') { p.vdon = rs(-0.05, 0.05); }
		}
		return p;
	}
	var t = [];
	for (var i = 0; i < adet; i++) { t.push(yeni(true)); }

	function kalp(r) {
		c.beginPath();
		c.moveTo(0, r * 0.35);
		c.bezierCurveTo(-r * 1.1, -r * 0.35, -r * 0.5, -r * 1.1, 0, -r * 0.45);
		c.bezierCurveTo(r * 0.5, -r * 1.1, r * 1.1, -r * 0.35, 0, r * 0.35);
		c.fill();
	}
	function yaprak(r) {
		c.beginPath();
		c.moveTo(0, -r);
		c.quadraticCurveTo(r * 0.75, -r * 0.2, 0, r);
		c.quadraticCurveTo(-r * 0.75, -r * 0.2, 0, -r);
		c.fill();
		c.strokeStyle = 'rgba(0,0,0,.18)';
		c.lineWidth = 0.8;
		c.beginPath();
		c.moveTo(0, -r * 0.8);
		c.lineTo(0, r * 1.15);
		c.stroke();
	}

	var son = 0, rafNo = 0;
	function kare(zaman) {
		var dt = son ? Math.min(3, (zaman - son) / 16.67) : 1;
		son = zaman;
		c.clearRect(0, 0, W, H);
		for (var i = 0; i < t.length; i++) {
			var p = t[i];
			p.faz += 0.02 * dt;
			p.y += p.vy * dt;
			p.x += Math.sin(p.faz) * p.sal * 0.5 * dt;
			p.don += p.vdon * dt;
			if (p.y > H + 24 || p.x < -30 || p.x > W + 30) { t[i] = yeni(false); continue; }
			c.globalAlpha = p.a;
			if (tur === 'kar') {
				c.beginPath();
				c.arc(p.x, p.y, p.r, 0, Math.PI * 2);
				c.fillStyle = '#e3eef9'; // açık mavi-beyaz: beyaz sayfada da koyu başlıkta da görünür
				c.fill();
				c.lineWidth = 0.8;
				c.strokeStyle = 'rgba(100,135,175,.6)';
				c.stroke();
				continue;
			}
			c.save();
			c.translate(p.x, p.y);
			c.fillStyle = p.renk;
			if (tur === 'kalp') {
				c.rotate(Math.sin(p.faz) * 0.35);
				kalp(p.r);
			} else {
				c.rotate(p.don);
				c.scale(1, 0.55 + 0.45 * Math.abs(Math.sin(p.faz * 1.6))); // dönerken incelip kalınlaşır
				if (tur === 'yaprak') {
					yaprak(p.r);
				} else {
					c.beginPath();
					c.ellipse(0, 0, p.r, p.r * 0.6, 0, 0, Math.PI * 2);
					c.fill();
				}
			}
			c.restore();
		}
		c.globalAlpha = 1;
		rafNo = requestAnimationFrame(kare);
	}
	rafNo = requestAnimationFrame(kare);

	/* Sekme arka plandayken durdur: pil ve işlemci harcamasın. */
	document.addEventListener('visibilitychange', function () {
		if (document.hidden) {
			cancelAnimationFrame(rafNo);
			rafNo = 0;
		} else if (!rafNo) {
			son = 0;
			rafNo = requestAnimationFrame(kare);
		}
	});
})();
