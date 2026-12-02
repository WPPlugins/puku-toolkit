/*
 * Erinay efektleri: kaydırınca belirme, sayaç, paralaks, yukarı çık, okuma çubuğu, sekme başlığı.
 * Sezon süsleri (kar, bayrak...) tarih tarayıcıda hesaplanır (önbellekli sayfada da doğru gün)
 * ve gerekirse sezon.js ayrıca yüklenir.
 */
(function () {
	'use strict';
	var v = window.erinayEfekt;
	if (!v) { return; }

	var mm = function (q) { return window.matchMedia ? window.matchMedia(q).matches : false; };
	var az = mm('(prefers-reduced-motion: reduce)');
	var dokunmatik = mm('(hover: none)');
	var forEach = function (l, f) { Array.prototype.forEach.call(l, f); };
	var iki = function (n) { return (n < 10 ? '0' : '') + n; };

	/* ---------- Bugünün tarihi (sitenin saat dilimi) ---------- */
	var simdi = new Date(Date.now() + v.ofset * 1000);
	var T = { y: simdi.getUTCFullYear(), m: simdi.getUTCMonth() + 1, g: simdi.getUTCDate(), hg: simdi.getUTCDay() };
	var AG = iki(T.m) + iki(T.g);
	var YMD = T.y + '-' + AG.slice(0, 2) + '-' + AG.slice(2);
	var saygiGunu = !v.zorla && v.sezon.saygi && AG === '1110';
	var eglence = !saygiGunu; // 10 Kasım'da imleç, parçacık ve kutlama kapalı
	var fare = mm('(hover: hover) and (pointer: fine)');
	var rs = function (a, b) { return a + Math.random() * (b - a); };
	var DISARIDA = '#wpadminbar, #erinay-iletisim, .ef-yukari';

	/* ---------- Kaydırınca belirme ---------- */
	function belirme() {
		var b = v.belirme;
		if (!b || az || !('IntersectionObserver' in window)) { return; }
		var sec = b.yer === 'sinif' ? '.erinay-belir'
			: '.erinay-belir, .elementor-widget, .entry-content > *, .wp-block-post-content > *, .woocommerce ul.products > li, article.post, article.type-post';
		var dis = 'header, footer, nav, #wpadminbar, #erinay-iletisim, [data-elementor-type="header"], [data-elementor-type="footer"], '
			+ '.elementor-location-header, .elementor-location-footer, .swiper, .swiper-slide, .slick-slider, .owl-carousel, [role="tabpanel"], .ef-b';
		var H = window.innerHeight;
		var adet = 0;
		var liste = [];
		forEach(document.querySelectorAll(sec), function (el) {
			if (adet >= 250 || el.closest(dis)) { return; }
			if (!el.classList.contains('erinay-belir')) {
				if (el.classList.contains('elementor') || el.querySelector('.elementor-widget, .elementor-section, .e-con')) { return; }
				if (el.closest('.elementor-invisible') || /_animation/.test(el.getAttribute('data-settings') || '')) { return; }
				if (/^(SCRIPT|STYLE|LINK|BR|HR)$/.test(el.tagName)) { return; }
			}
			var r = el.getBoundingClientRect();
			if (!r.height || (r.top < H && r.bottom > 0) || r.height > H * 2) { return; } // ilk ekrandakiler ve çok uzunlar olduğu gibi kalır
			var p = getComputedStyle(el).position;
			if (p === 'fixed' || p === 'sticky') { return; }
			el.classList.add('ef-b', 'ef-b-' + b.tur);
			liste.push(el);
			adet++;
		});
		if (!liste.length) { return; }
		var io = new IntersectionObserver(function (girdiler) {
			var sira = 0;
			girdiler.forEach(function (g) {
				if (!g.isIntersecting) { return; }
				var el = g.target;
				io.unobserve(el);
				var gecikme = Math.min(sira++ * 80, 320);
				el.style.transitionDelay = gecikme + 'ms';
				el.classList.add('ef-b-gor');
				// Bitince sınıfları kaldır: temanın kendi geçişleri (üstüne gelince vb.) bozulmasın.
				setTimeout(function () {
					el.classList.remove('ef-b', 'ef-b-gor', 'ef-b-' + b.tur);
					el.style.transitionDelay = '';
				}, 900 + gecikme);
			});
		}, { rootMargin: '0px 0px -8% 0px' });
		liste.forEach(function (el) { io.observe(el); });
	}

	/* ---------- Sayaç ---------- */
	function sayac() {
		if (!v.sayac) { return; }
		var els = document.querySelectorAll('.erinay-sayac');
		if (!els.length) { return; }
		forEach(els, function (el) {
			var w = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
			var dugum, m;
			while ((dugum = w.nextNode())) {
				m = dugum.nodeValue.match(/\d[\d.,]*\d|\d/);
				if (m) { break; }
			}
			if (!m) { return; }
			var s = m[0];
			var ondalik = '', basamak = 0;
			var son = s.match(/([.,])(\d+)$/);
			if (son && son[2].length !== 3) { ondalik = son[1]; basamak = son[2].length; }
			var binlik = ondalik ? (ondalik === '.' ? ',' : '.') : ((s.match(/[.,]/) || [''])[0]);
			var temiz = s;
			if (binlik) { temiz = temiz.split(binlik).join(''); }
			if (ondalik) { temiz = temiz.replace(ondalik, '.'); }
			var hedef = parseFloat(temiz);
			if (!isFinite(hedef)) { return; }
			var once = dugum.nodeValue.slice(0, m.index);
			var sonra = dugum.nodeValue.slice(m.index + s.length);
			var yaz = function (n) {
				var p = n.toFixed(basamak).split('.');
				if (binlik) { p[0] = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, binlik); }
				dugum.nodeValue = once + p[0] + (p[1] ? ondalik + p[1] : '') + sonra;
			};
			if (az || !('IntersectionObserver' in window)) { return; }
			yaz(0);
			var io = new IntersectionObserver(function (g) {
				if (!g[0].isIntersecting) { return; }
				io.disconnect();
				var bas = null, sure = 1600;
				var adim = function (t) {
					if (bas === null) { bas = t; }
					var k = Math.min(1, (t - bas) / sure);
					yaz(hedef * (1 - Math.pow(1 - k, 3)));
					if (k < 1) { requestAnimationFrame(adim); } else { yaz(hedef); }
				};
				requestAnimationFrame(adim);
			}, { threshold: 0.4 });
			io.observe(el);
		});
	}

	/* ---------- Paralaks (yalnızca fareli geniş ekranda) ---------- */
	function paralaks() {
		if (!v.paralaks || az || dokunmatik || window.innerWidth < 768) { return; }
		var els = [];
		forEach(document.querySelectorAll('.erinay-paralaks'), function (el) {
			var cs = getComputedStyle(el);
			if (!cs.backgroundImage || cs.backgroundImage === 'none' || cs.backgroundImage.indexOf('url(') === -1) { return; }
			var k = document.createElement('div');
			k.className = 'ef-p-katman';
			k.setAttribute('aria-hidden', 'true');
			k.style.backgroundImage = cs.backgroundImage;
			k.style.backgroundPosition = cs.backgroundPosition;
			if (cs.position === 'static') { el.style.position = 'relative'; }
			el.style.backgroundImage = 'none';
			el.classList.add('ef-p');
			el.insertBefore(k, el.firstChild);
			els.push([el, k]);
		});
		if (!els.length) { return; }
		var bekliyor = false;
		var ciz = function () {
			bekliyor = false;
			var H = window.innerHeight;
			els.forEach(function (c) {
				var r = c[0].getBoundingClientRect();
				if (r.bottom < 0 || r.top > H) { return; }
				var p = (r.top + r.height / 2 - H / 2) / (H / 2 + r.height / 2);
				c[1].style.transform = 'translate3d(0,' + (p * r.height * 0.13).toFixed(1) + 'px,0)';
			});
		};
		window.addEventListener('scroll', function () { if (!bekliyor) { bekliyor = true; requestAnimationFrame(ciz); } }, { passive: true });
		window.addEventListener('resize', ciz);
		ciz();
	}

	/* ---------- Yukarı çık ve okuma çubuğu ---------- */
	function gezinme() {
		var kok = document.documentElement;
		kok.style.setProperty('--ef-renk', v.renk);
		kok.style.setProperty('--ef-renk-yazi', v.renkYazi);
		var dugme = null, halka = null, cubuk = null;

		if (v.yukari) {
			dugme = document.createElement('button');
			dugme.type = 'button';
			dugme.className = 'ef-yukari ef-' + v.yukari;
			dugme.setAttribute('aria-label', v.yukariYazi || 'Back to top');
			dugme.innerHTML = '<svg class="ef-y-halka" viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22" class="ef-y-iz"/><circle cx="24" cy="24" r="22" pathLength="100" class="ef-y-dolu"/></svg>'
				+ '<svg class="ef-y-ok" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/></svg>';
			document.body.appendChild(dugme);
			halka = dugme.querySelector('.ef-y-dolu');
			dugme.addEventListener('click', function () {
				window.scrollTo({ top: 0, behavior: az ? 'auto' : 'smooth' });
			});
		}
		if (v.okuma) {
			cubuk = document.createElement('div');
			cubuk.className = 'ef-okuma';
			cubuk.setAttribute('aria-hidden', 'true');
			cubuk.innerHTML = '<i></i>';
			document.body.appendChild(cubuk);
			cubuk = cubuk.firstChild;
		}
		if (!dugme && !cubuk) { return; }

		/* WhatsApp düğmesi aynı köşedeyse onun üstüne çık. */
		var yerlestir = function () {
			if (!dugme) { return; }
			var alt = 20;
			var w = document.getElementById('erinay-iletisim');
			if (w) {
				var W = window.innerWidth, H = window.innerHeight;
				forEach(w.querySelectorAll('.eri-dugmeler, .eri-cubuk'), function (p) {
					var r = p.getBoundingClientRect();
					if (!r.width || !r.height || r.top > H || r.bottom < H - 240) { return; }
					var ust = v.yukari === 'sag' ? r.right > W - 90 : r.left < 90;
					if (ust) { alt = Math.max(alt, Math.round(H - r.top + 12)); }
				});
			}
			dugme.style.bottom = alt + 'px';
		};

		var bekliyor = false;
		var guncelle = function () {
			bekliyor = false;
			var y = window.scrollY || kok.scrollTop;
			var max = Math.max(1, kok.scrollHeight - window.innerHeight);
			var oran = Math.min(1, Math.max(0, y / max));
			if (cubuk) { cubuk.style.transform = 'scaleX(' + oran.toFixed(4) + ')'; }
			if (dugme) {
				var gor = y > Math.min(400, window.innerHeight * 0.6);
				if (gor) { yerlestir(); } // çerez bandı kapanınca WhatsApp düğmesi iner; biz de inelim
				if (gor !== dugme.classList.contains('ef-gor')) {
					dugme.classList.toggle('ef-gor', gor);
					dugme.tabIndex = gor ? 0 : -1;
				}
				halka.style.strokeDashoffset = (100 - oran * 100).toFixed(1);
			}
		};
		window.addEventListener('scroll', function () { if (!bekliyor) { bekliyor = true; requestAnimationFrame(guncelle); } }, { passive: true });
		window.addEventListener('resize', function () { yerlestir(); guncelle(); });
		if (dugme) { dugme.tabIndex = -1; }
		guncelle();
		setTimeout(yerlestir, 1500);
	}

	/* ---------- "Sizi özledik" sekme başlığı ---------- */
	function sekme() {
		if (!v.sekme || v.onizleme) { return; }
		var eski = '';
		document.addEventListener('visibilitychange', function () {
			if (document.hidden) {
				eski = document.title;
				document.title = v.sekme;
			} else if (eski) {
				document.title = eski;
				eski = '';
			}
		});
	}

	/* ---------- İmleç: takip eden halka, iz bırakan parıltı, tıklayınca dalga ---------- */
	function imlec() {
		var im = v.imlec;
		if (!im || az || !eglence || (!fare && !v.onizleme)) { return; }
		var halka = null, tuval = null, c = null, kiv = [], raf = 0;
		var mx = -100, my = -100, hx = -100, hy = -100, gorunur = false;
		var RENK = ['#f59e0b', '#fbbf24', '#f472b6', '#60a5fa', v.renk];
		if (im.halka) {
			halka = document.createElement('div');
			halka.className = 'ef-halka';
			halka.setAttribute('aria-hidden', 'true');
			halka.innerHTML = '<i></i>';
			document.body.appendChild(halka);
		}
		if (im.iz) {
			tuval = document.createElement('canvas');
			tuval.className = 'ef-iz';
			tuval.setAttribute('aria-hidden', 'true');
			document.body.appendChild(tuval);
			c = tuval.getContext('2d');
			var boyut = function () {
				var d = Math.min(2, window.devicePixelRatio || 1);
				tuval.width = Math.round(window.innerWidth * d);
				tuval.height = Math.round(window.innerHeight * d);
				c.setTransform(d, 0, 0, d, 0, 0);
			};
			boyut();
			window.addEventListener('resize', boyut);
		}
		var kare = function () {
			raf = 0;
			var devam = false;
			if (halka && gorunur) {
				hx += (mx - hx) * 0.2;
				hy += (my - hy) * 0.2;
				halka.style.transform = 'translate3d(' + hx.toFixed(1) + 'px,' + hy.toFixed(1) + 'px,0)';
				if (Math.abs(mx - hx) > 0.3 || Math.abs(my - hy) > 0.3) { devam = true; }
			}
			if (c) {
				c.clearRect(0, 0, window.innerWidth, window.innerHeight);
				kiv = kiv.filter(function (k) { return k.o > 0; });
				kiv.forEach(function (k) {
					k.x += k.vx; k.y += k.vy; k.vy += 0.03; k.o -= 0.028;
					c.globalAlpha = Math.max(0, k.o);
					c.fillStyle = k.renk;
					c.beginPath();
					c.arc(k.x, k.y, k.r * (0.4 + k.o * 0.6), 0, Math.PI * 2);
					c.fill();
				});
				c.globalAlpha = 1;
				if (kiv.length) { devam = true; }
			}
			if (devam) { raf = requestAnimationFrame(kare); }
		};
		var calis = function () { if (!raf) { raf = requestAnimationFrame(kare); } };
		var hareket = function (x, y, hedef) {
			mx = x; my = y;
			if (halka) {
				if (!gorunur) { gorunur = true; hx = x; hy = y; halka.classList.add('ef-gor'); }
				halka.classList.toggle('ef-buyuk', !!(hedef && hedef.closest && hedef.closest('a, button, input, select, textarea, label, summary, [role="button"]')));
			}
			if (c && kiv.length < 140) {
				for (var i = 0; i < 2; i++) {
					kiv.push({ x: x + rs(-3, 3), y: y + rs(-3, 3), vx: rs(-0.6, 0.6), vy: rs(-0.6, 0.4), r: rs(1.5, 3.4), o: 1, renk: RENK[Math.floor(Math.random() * RENK.length)] });
				}
			}
			calis();
		};
		var tik = function (x, y) {
			if (!im.dalga) { return; }
			var d = document.createElement('span');
			d.className = 'ef-dalga';
			d.setAttribute('aria-hidden', 'true');
			d.style.left = x + 'px';
			d.style.top = y + 'px';
			document.body.appendChild(d);
			setTimeout(function () { d.parentNode && d.parentNode.removeChild(d); }, 700);
		};
		document.addEventListener('mousemove', function (e) { hareket(e.clientX, e.clientY, e.target); }, { passive: true });
		document.addEventListener('mousedown', function (e) { tik(e.clientX, e.clientY); });
		document.documentElement.addEventListener('mouseleave', function () {
			if (halka) { gorunur = false; halka.classList.remove('ef-gor'); }
		});

		/* Önizlemede (çerçeve tıklanamaz) sahte imleç sekiz çizerek dolaşır. */
		if (v.onizleme) {
			var t0 = null, son = 0;
			var sahte = function (t) {
				if (t0 === null) { t0 = t; }
				var a = (t - t0) / 1400;
				var W = window.innerWidth, H = window.innerHeight;
				hareket(W / 2 + W * 0.3 * Math.sin(a), H / 2 + H * 0.22 * Math.sin(2 * a), null);
				if (t - son > 1800) { son = t; tik(mx, my); }
				requestAnimationFrame(sahte);
			};
			requestAnimationFrame(sahte);
		}
	}

	/* ---------- Mıknatıs düğmeler ---------- */
	var DUGMELER = '.elementor-button, .wp-element-button, .wp-block-button__link, .woocommerce a.button, .woocommerce button.button, button[type="submit"], input[type="submit"]';
	function miknatis() {
		if (!v.miknatis || az || !fare || !eglence) { return; }
		forEach(document.querySelectorAll('.erinay-miknatis, ' + DUGMELER), function (el) {
			if (el.closest(DISARIDA)) { return; }
			el.addEventListener('mousemove', function (e) {
				var r = el.getBoundingClientRect();
				var dx = Math.max(-8, Math.min(8, (e.clientX - r.left - r.width / 2) * 0.25));
				var dy = Math.max(-6, Math.min(6, (e.clientY - r.top - r.height / 2) * 0.35));
				el.classList.add('ef-mk');
				el.style.transform = 'translate(' + dx.toFixed(1) + 'px,' + dy.toFixed(1) + 'px)';
			});
			el.addEventListener('mouseleave', function () {
				el.style.transform = '';
				setTimeout(function () { el.classList.remove('ef-mk'); }, 300);
			});
		});
	}

	/* ---------- Düğme parıltısı ---------- */
	function parilti() {
		if (!v.parilti || az) { return; }
		forEach(document.querySelectorAll('.erinay-parilti, ' + DUGMELER), function (el) {
			if (el.tagName === 'INPUT' || el.closest(DISARIDA) || el.querySelector('.ef-pa-isik')) { return; }
			var cs = getComputedStyle(el);
			if (cs.position === 'static') { el.style.position = 'relative'; }
			el.classList.add('ef-pa');
			var s = document.createElement('span');
			s.className = 'ef-pa-isik';
			s.setAttribute('aria-hidden', 'true');
			el.appendChild(s);
		});
	}

	/* ---------- Görsel büyütme (görsel çerçevesinin içinde) ---------- */
	function gorsel() {
		if (!v.gorsel || az || !fare) { return; }
		var sec = '.entry-content img, .wp-block-post-content img, .elementor-widget-image img, .wp-block-post-featured-image img, .post-thumbnail img, .woocommerce ul.products li.product img, .erinay-buyut img';
		forEach(document.querySelectorAll(sec), function (img) {
			if (img.closest('header, footer, nav, ' + DISARIDA) || img.clientWidth < 120) { return; }
			var cocuk = img.parentElement.tagName === 'PICTURE' ? img.parentElement : img;
			var p = cocuk.parentElement;
			if (!p || p.children.length !== 1 || p.classList.contains('ef-gz')) { return; } // yalnızca görselin tek başına durduğu çerçeve
			var cs = getComputedStyle(p);
			if (cs.display === 'inline') { p.style.display = 'inline-block'; p.style.maxWidth = '100%'; }
			var ir = getComputedStyle(img).borderRadius;
			if (ir && ir !== '0px') { p.style.borderRadius = ir; }
			p.classList.add('ef-gz');
		});
	}

	/* ---------- 3B kart eğilmesi ---------- */
	function egilme() {
		if (!v.egilme || az || !fare) { return; }
		var sec = '.erinay-egil' + (v.egilme.woo ? ', .woocommerce ul.products li.product' : '');
		forEach(document.querySelectorAll(sec), function (el) {
			el.classList.add('ef-egil');
			el.addEventListener('mousemove', function (e) {
				var r = el.getBoundingClientRect();
				var px = (e.clientX - r.left) / r.width - 0.5;
				var py = (e.clientY - r.top) / r.height - 0.5;
				el.classList.add('ef-egil-aktif');
				el.style.transform = 'perspective(900px) rotateX(' + (-py * 8).toFixed(2) + 'deg) rotateY(' + (px * 10).toFixed(2) + 'deg) scale(1.02)';
			});
			el.addEventListener('mouseleave', function () {
				el.classList.remove('ef-egil-aktif');
				el.style.transform = '';
			});
		});
	}

	/* ---------- Hareketli parçacıklar (sınıf verilen bölümde) ---------- */
	function parcacik() {
		if (!v.parcacik || !eglence) { return; }
		var els = document.querySelectorAll('.erinay-parcacik');
		if (!els.length) { return; }
		var rgb = v.parcacik === 'koyu' ? '30,30,35' : '255,255,255';
		if (v.parcacik === 'vurgu') {
			var h = v.renk.replace('#', '');
			if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
			rgb = parseInt(h.slice(0, 2), 16) + ',' + parseInt(h.slice(2, 4), 16) + ',' + parseInt(h.slice(4, 6), 16);
		}
		forEach(els, function (el) {
			var cs = getComputedStyle(el);
			if (cs.position === 'static') { el.style.position = 'relative'; }
			el.classList.add('ef-pc-kok');
			var tv = document.createElement('canvas');
			tv.className = 'ef-pc';
			tv.setAttribute('aria-hidden', 'true');
			el.insertBefore(tv, el.firstChild);
			var c = tv.getContext('2d');
			if (!c) { return; }
			var W = 0, H = 0, n = [], fx = -1e4, fy = -1e4, raf = 0, gorunur = false;
			var kur = function () {
				var d = Math.min(2, window.devicePixelRatio || 1);
				W = el.clientWidth; H = el.clientHeight;
				tv.width = Math.round(W * d); tv.height = Math.round(H * d);
				c.setTransform(d, 0, 0, d, 0, 0);
				var adet = Math.min(window.innerWidth < 768 ? 40 : 80, Math.round(W * H / 9000));
				n = [];
				for (var i = 0; i < adet; i++) {
					n.push({ x: Math.random() * W, y: Math.random() * H, vx: rs(-0.3, 0.3), vy: rs(-0.3, 0.3) });
				}
			};
			var ciz = function () {
				c.clearRect(0, 0, W, H);
				var i, j, a, b, dx, dy, d;
				for (i = 0; i < n.length; i++) {
					a = n[i];
					if (!az) {
						a.x += a.vx; a.y += a.vy;
						if (a.x < 0 || a.x > W) { a.vx *= -1; }
						if (a.y < 0 || a.y > H) { a.vy *= -1; }
					}
					c.fillStyle = 'rgba(' + rgb + ',.75)';
					c.beginPath();
					c.arc(a.x, a.y, 1.8, 0, Math.PI * 2);
					c.fill();
					for (j = i + 1; j < n.length; j++) {
						b = n[j]; dx = a.x - b.x; dy = a.y - b.y; d = dx * dx + dy * dy;
						if (d < 14400) {
							c.strokeStyle = 'rgba(' + rgb + ',' + ((1 - Math.sqrt(d) / 120) * 0.35).toFixed(3) + ')';
							c.lineWidth = 1;
							c.beginPath(); c.moveTo(a.x, a.y); c.lineTo(b.x, b.y); c.stroke();
						}
					}
					dx = a.x - fx; dy = a.y - fy; d = dx * dx + dy * dy;
					if (d < 25600) {
						c.strokeStyle = 'rgba(' + rgb + ',' + ((1 - Math.sqrt(d) / 160) * 0.5).toFixed(3) + ')';
						c.beginPath(); c.moveTo(a.x, a.y); c.lineTo(fx, fy); c.stroke();
					}
				}
			};
			var dongu = function () { ciz(); raf = gorunur && !az ? requestAnimationFrame(dongu) : 0; };
			kur();
			ciz();
			el.addEventListener('mousemove', function (e) { var r = el.getBoundingClientRect(); fx = e.clientX - r.left; fy = e.clientY - r.top; });
			el.addEventListener('mouseleave', function () { fx = fy = -1e4; });
			if ('IntersectionObserver' in window) {
				new IntersectionObserver(function (g) {
					gorunur = g[0].isIntersecting;
					if (gorunur && !raf && !az) { raf = requestAnimationFrame(dongu); }
				}).observe(el);
			}
			var bekle;
			window.addEventListener('resize', function () { clearTimeout(bekle); bekle = setTimeout(function () { kur(); ciz(); }, 200); });
		});
	}

	/* ---------- Daktilo yazısı ---------- */
	function daktilo() {
		if (!v.daktilo) { return; }
		forEach(document.querySelectorAll('.erinay-daktilo'), function (el) {
			var h = el.querySelector('.elementor-heading-title') || el;
			while (h.children.length === 1 && h.textContent.trim() === h.children[0].textContent.trim()) { h = h.children[0]; }
			var ifade = h.textContent.split('|').map(function (s) { return s.trim(); }).filter(Boolean);
			if (!ifade.length) { return; }
			h.setAttribute('aria-label', ifade.join(', '));
			if (az || !('IntersectionObserver' in window)) { h.textContent = ifade.join(', '); return; }
			h.style.minHeight = h.getBoundingClientRect().height + 'px';
			h.innerHTML = '<span class="ef-dk" aria-hidden="true"></span><span class="ef-dk-imlec" aria-hidden="true"></span>';
			var yazi = h.firstChild, imlecEl = h.lastChild;
			var io = new IntersectionObserver(function (g) {
				if (!g[0].isIntersecting) { return; }
				io.disconnect();
				var sira = 0, harf = 0, siliyor = false;
				var adim = function () {
					var s = ifade[sira];
					if (!siliyor) {
						harf++;
						yazi.textContent = s.slice(0, harf);
						if (harf < s.length) { return setTimeout(adim, rs(45, 95)); }
						if (ifade.length === 1) {
							setTimeout(function () { imlecEl.parentNode && imlecEl.parentNode.removeChild(imlecEl); }, 2500);
							return;
						}
						siliyor = true;
						return setTimeout(adim, 1800);
					}
					harf--;
					yazi.textContent = s.slice(0, harf);
					if (harf > 0) { return setTimeout(adim, 30); }
					siliyor = false;
					sira = (sira + 1) % ifade.length;
					setTimeout(adim, 350);
				};
				setTimeout(adim, 300);
			}, { threshold: 0.6 });
			io.observe(h);
		});
	}

	/* ---------- Kutlama: konfeti ve havai fişek (kutlama.js gerekince yüklenir) ---------- */
	var kuyruk = null;
	function kutla(tur, x, y) {
		if (az || !eglence) { return; }
		if (window.erinayKutla) { window.erinayKutla(tur, x, y); return; }
		if (!kuyruk) {
			kuyruk = [];
			var sc = document.createElement('script');
			sc.src = v.kutlamaJs;
			sc.async = true;
			sc.onload = function () { kuyruk.forEach(function (k) { window.erinayKutla(k[0], k[1], k[2]); }); kuyruk = []; };
			document.body.appendChild(sc);
		}
		kuyruk.push([tur, x, y]);
	}
	function kutlamalar() {
		var k = v.kutlama;
		if (k.siparis) {
			var anahtar = 'ef-kutlama-' + location.pathname + location.search;
			var yapildi = false;
			try { yapildi = !!sessionStorage.getItem(anahtar); sessionStorage.setItem(anahtar, '1'); } catch (e) { /* gizli pencere */ }
			if (!yapildi) { setTimeout(function () { kutla(k.tur); }, 700); }
		}
		if (k.form) {
			var formdan = function (e) {
				var t = e && e.target && e.target.getBoundingClientRect ? e.target.getBoundingClientRect() : null;
				if (t && t.bottom > 0 && t.top < window.innerHeight) {
					kutla(k.tur, t.left + t.width / 2, Math.max(60, Math.min(t.top + t.height / 2, window.innerHeight - 60)));
				} else {
					kutla(k.tur);
				}
			};
			document.addEventListener('wpcf7mailsent', formdan);
			document.addEventListener('erinay:form-gonderildi', formdan);
			var jq = function () {
				if (!window.jQuery) { return false; }
				window.jQuery(document).on('submit_success wpformsAjaxSubmitSuccess fluentform_submission_success', formdan);
				window.jQuery(document).on('gform_confirmation_loaded', function () { kutla(k.tur); });
				return true;
			};
			if (!jq()) { window.addEventListener('load', jq); }
		}
		if (k.sinif) {
			document.addEventListener('click', function (e) {
				var el = e.target.closest && e.target.closest('.erinay-konfeti, .erinay-havai-fisek');
				if (!el) { return; }
				var x = e.clientX, y = e.clientY;
				if (!e.detail) { var r = el.getBoundingClientRect(); x = r.left + r.width / 2; y = r.top + r.height / 2; } // klavyeyle basıldı
				kutla(el.classList.contains('erinay-havai-fisek') ? 'fisek' : 'konfeti', x, y);
			});
		}
		if (v.zorla === 'konfeti' || v.zorla === 'fisek') {
			var tekrar = function () { kutla(v.zorla); setTimeout(tekrar, 4500); };
			setTimeout(tekrar, 600);
		}
	}

	/* ---------- Sezon süsleri: bugün hangileri? ---------- */
	function aralikta(aralik) {
		var p = aralik.split('-');
		return p[0] <= p[1] ? (AG >= p[0] && AG <= p[1]) : (AG >= p[0] || AG <= p[1]);
	}
	function bugunkuSezon() {
		var s = v.sezon;
		if (v.zorla) { return v.sezon.hasOwnProperty(v.zorla) || v.zorla === 'bayram' ? [v.zorla] : []; }
		if (saygiGunu) { return s.kurdele ? ['kurdele'] : []; }
		var l = [];
		if (s.bayrak && ['0423', '0519', '0830', '1029'].indexOf(AG) !== -1) { l.push('bayrak'); }
		if (s.bayram) {
			s.bayramlar.forEach(function (b) {
				var p = b[0].split('-');
				var bit = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2] + b[1] - 1));
				var bitS = bit.getUTCFullYear() + '-' + iki(bit.getUTCMonth() + 1) + '-' + iki(bit.getUTCDate());
				if (YMD >= b[0] && YMD <= bitS) { l.push('bayram'); }
			});
		}
		if (s.kalp && AG === '0214') { l.push('kalp'); }
		if (s.cicek && T.m === 5 && T.hg === 0 && T.g >= 8 && T.g <= 14) { l.push('cicek'); }
		if (aralikta(s.yilbasi)) {
			if (s.kar) { l.push('kar'); }
			if (s.isik) { l.push('isik'); }
		}
		if (s.yaprak && aralikta(s.sonbahar)) { l.push('yaprak'); }
		return l;
	}
	function sezon() {
		var l = bugunkuSezon();
		if (!l.length) { return; }
		window.erinayEfektSezon = l;
		var sc = document.createElement('script');
		sc.src = v.sezonJs;
		sc.async = true;
		document.body.appendChild(sc);
	}

	/* ---------- Ayar sayfasındaki önizleme: sayfayı kendiliğinden kaydır ---------- */
	function onizlemeKaydir() {
		if (!v.onizleme || az) { return; }
		if (['bayrak', 'bayram', 'isik', 'kurdele'].indexOf(v.zorla) !== -1) { return; } // süsler üstte, kaydırma onları gizler
		var git = function (hedef, sure, sonra) {
			var bas = null, ilk = window.scrollY;
			var adim = function (t) {
				if (bas === null) { bas = t; }
				var k = Math.min(1, (t - bas) / sure);
				var e = k < 0.5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2;
				window.scrollTo(0, ilk + (hedef - ilk) * e);
				if (k < 1) { requestAnimationFrame(adim); } else if (sonra) { sonra(); }
			};
			requestAnimationFrame(adim);
		};
		var dongu = function () {
			var max = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
			var hedef = Math.min(max, 1800);
			if (hedef < 50) { return; }
			git(hedef, 4500, function () {
				setTimeout(function () { git(0, 2500, function () { setTimeout(dongu, 2500); }); }, 1500);
			});
		};
		setTimeout(dongu, 1500);
	}

	function basla() {
		belirme();
		sayac();
		paralaks();
		gezinme();
		sekme();
		imlec();
		miknatis();
		parilti();
		gorsel();
		egilme();
		parcacik();
		daktilo();
		kutlamalar();
		sezon();
		onizlemeKaydir();
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', basla);
	} else {
		basla();
	}
})();
