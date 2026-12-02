/*
 * Erinay kutlama: konfeti ve havai fişek. Yalnızca bir kutlama tetiklenince efekt.js tarafından yüklenir.
 * erinayKutla(tur, x, y): x/y verilirse o noktadan, verilmezse ekranın altından patlar.
 * Tuval işi bitince kaldırılır; sayfa tıklanabilir kalır.
 */
(function () {
	'use strict';
	var v = window.erinayEfekt || {};
	var RENK = ['#ff4d6d', '#ffd23f', '#3ddc84', '#4da3ff', '#b388ff', '#ff9f1c'];
	if (v.renk) { RENK.push(v.renk); }
	var rs = function (a, b) { return a + Math.random() * (b - a); };
	var sec = function (l) { return l[Math.floor(Math.random() * l.length)]; };

	var tuval = null, c = null, W = 0, H = 0, raf = 0, son = 0;
	var parca = [], roket = [];

	function hazirla() {
		if (tuval) { return; }
		tuval = document.createElement('canvas');
		tuval.setAttribute('aria-hidden', 'true');
		tuval.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;z-index:2147483000;pointer-events:none';
		document.body.appendChild(tuval);
		c = tuval.getContext('2d');
		boyut();
		window.addEventListener('resize', boyut);
	}
	function boyut() {
		if (!tuval) { return; }
		var d = Math.min(2, window.devicePixelRatio || 1);
		W = window.innerWidth; H = window.innerHeight;
		tuval.width = Math.round(W * d); tuval.height = Math.round(H * d);
		c.setTransform(d, 0, 0, d, 0, 0);
	}
	function kaldir() {
		window.removeEventListener('resize', boyut);
		if (tuval && tuval.parentNode) { tuval.parentNode.removeChild(tuval); }
		tuval = null; c = null;
	}
	var az = function () { return W < 768 ? 0.6 : 1; };

	/* ---------- Konfeti ---------- */
	function konfetiPatlat(x, y, adet, aci, yayilma, hiz) {
		for (var i = 0; i < adet; i++) {
			var a = aci + rs(-yayilma, yayilma);
			var s = rs(hiz * 0.45, hiz);
			parca.push({
				tur: 'k', x: x, y: y, vx: Math.cos(a) * s, vy: Math.sin(a) * s,
				w: rs(6, 11), h: rs(3, 6), don: rs(0, 6.28), vdon: rs(-0.25, 0.25), faz: rs(0, 6.28),
				renk: sec(RENK), daire: Math.random() < 0.25, omur: rs(180, 260), yas: 0
			});
		}
	}
	function konfeti(x, y) {
		if (x === undefined) {
			var n = Math.round(110 * az());
			konfetiPatlat(0, H, n, -Math.PI / 3, 0.45, 22);
			konfetiPatlat(W, H, n, -Math.PI * 2 / 3, 0.45, 22);
		} else {
			konfetiPatlat(x, y, Math.round(150 * az()), -Math.PI / 2, 1.2, 14);
		}
	}

	/* ---------- Havai fişek ---------- */
	function patla(x, y, renk) {
		var n = Math.round(80 * az());
		var ikinci = sec(RENK);
		for (var i = 0; i < n; i++) {
			var a = (i / n) * Math.PI * 2 + rs(-0.05, 0.05);
			var s = rs(1.5, 6);
			parca.push({ tur: 'f', x: x, y: y, vx: Math.cos(a) * s, vy: Math.sin(a) * s, renk: Math.random() < 0.8 ? renk : ikinci, omur: rs(60, 100), yas: 0, r: rs(1.6, 2.6) });
		}
	}
	function firlat(x, hedefY, gecikme) {
		setTimeout(function () {
			hazirla();
			var vy = -Math.sqrt(2 * 0.12 * (H - hedefY)); // tepe noktası hedefe denk gelsin
			roket.push({ x: x, y: H, vx: rs(-0.6, 0.6), vy: vy, renk: sec(RENK), iz: [] });
			calis();
		}, gecikme);
	}
	function fisek(x, y) {
		if (x !== undefined) {
			patla(x, y, sec(RENK));
			firlat(x + rs(-200, -80), H * rs(0.2, 0.35), 350);
			firlat(x + rs(80, 200), H * rs(0.2, 0.35), 700);
		} else {
			for (var i = 0; i < 6; i++) {
				firlat(W * rs(0.15, 0.85), H * rs(0.15, 0.4), i * 380);
			}
		}
	}

	/* ---------- Çizim ---------- */
	function kare(t) {
		raf = 0;
		var dt = son ? Math.min(3, (t - son) / 16.67) : 1;
		son = t;
		if (!c) { return; }
		c.clearRect(0, 0, W, H);

		roket = roket.filter(function (r) {
			r.iz.push([r.x, r.y]);
			if (r.iz.length > 8) { r.iz.shift(); }
			r.x += r.vx * dt; r.y += r.vy * dt; r.vy += 0.12 * dt;
			c.strokeStyle = r.renk;
			c.lineWidth = 2;
			c.beginPath();
			c.moveTo(r.iz[0][0], r.iz[0][1]);
			c.lineTo(r.x, r.y);
			c.stroke();
			if (r.vy >= 0) { patla(r.x, r.y, r.renk); return false; }
			return true;
		});

		parca = parca.filter(function (p) {
			p.yas += dt;
			if (p.yas > p.omur) { return false; }
			var kalan = p.omur - p.yas;
			c.globalAlpha = kalan < 40 ? kalan / 40 : 1;
			if (p.tur === 'k') {
				p.vx *= Math.pow(0.985, dt); p.vy = p.vy * Math.pow(0.985, dt) + 0.28 * dt;
				p.x += p.vx * dt; p.y += p.vy * dt;
				p.don += p.vdon * dt; p.faz += 0.12 * dt;
				if (p.y > H + 20) { return false; }
				c.save();
				c.translate(p.x, p.y);
				c.rotate(p.don);
				c.scale(1, Math.cos(p.faz)); // dönen kâğıt gibi incelip genişler
				c.fillStyle = p.renk;
				if (p.daire) {
					c.beginPath(); c.arc(0, 0, p.h * 0.7, 0, Math.PI * 2); c.fill();
				} else {
					c.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
				}
				c.restore();
			} else {
				p.vx *= Math.pow(0.97, dt); p.vy = p.vy * Math.pow(0.97, dt) + 0.05 * dt;
				p.x += p.vx * dt; p.y += p.vy * dt;
				c.fillStyle = p.renk;
				c.beginPath(); c.arc(p.x, p.y, p.r, 0, Math.PI * 2); c.fill();
			}
			return true;
		});
		c.globalAlpha = 1;

		if (parca.length || roket.length) {
			raf = requestAnimationFrame(kare);
		} else {
			son = 0;
			kaldir();
		}
	}
	function calis() { if (!raf) { raf = requestAnimationFrame(kare); } }

	window.erinayKutla = function (tur, x, y) {
		hazirla();
		if (tur === 'fisek') { fisek(x, y); } else { konfeti(x, y); }
		calis();
	};
})();
