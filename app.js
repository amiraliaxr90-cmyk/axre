(function () {
  'use strict';
  var d = document, de = d.documentElement, $ = function (s, r) { return (r || d).querySelector(s); };
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var store = { get: function (k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }, set: function (k) { try { sessionStorage.setItem(k, '1'); } catch (e) {} } };

  /* header */
  var hdr = $('#hdr'), burger = $('#burger'), nav = $('#nav');
  function onScroll() { if (hdr) hdr.classList.toggle('sc', window.scrollY > 8); }
  onScroll(); window.addEventListener('scroll', onScroll, { passive: true });
  if (burger && nav) {
    burger.addEventListener('click', function () { var o = nav.classList.toggle('open'); burger.setAttribute('aria-expanded', o ? 'true' : 'false'); });
    nav.addEventListener('click', function (e) { if (e.target.tagName === 'A') { nav.classList.remove('open'); burger.setAttribute('aria-expanded', 'false'); } });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { nav.classList.remove('open'); burger.setAttribute('aria-expanded', 'false'); } });
  }
  var ab = $('#adm-burger'), as = $('#adm-side');
  if (ab && as) ab.addEventListener('click', function () { as.classList.toggle('open'); });

  /* loader (logo animation) */
  var loader = $('#loader'), kind = d.body.getAttribute('data-loader') || 'axr';
  if (loader && !de.classList.contains('ld-skip') && !reduce) {
    var t0 = Date.now(), min = kind === 'green' ? 2100 : 1500, closed = false;
    var close = function () { if (closed) return; closed = true; loader.classList.add('out'); store.set('axr_ld_' + kind); };
    var go = function () { setTimeout(close, Math.max(0, min - (Date.now() - t0))); };
    if (d.readyState === 'complete') go(); else window.addEventListener('load', go);
    setTimeout(close, 4500);
  } else if (loader) { loader.classList.add('out'); }

  /* buttons: loading state on submit */
  d.addEventListener('submit', function (e) {
    var f = e.target; if (!f || f.method !== 'post') return;
    var b = f.querySelector('button.btn-primary:not([name])'); if (b && f.checkValidity()) setTimeout(function () { b.classList.add('loading'); }, 0);
  });

  /* intro (scroll-driven) */
  var intro = $('#intro');
  if (intro && !reduce && !de.classList.contains('intro-off')) {
    var et = $('#i-et'), skip = $('#i-skip'), ticking = false, dropped = false;
    var clamp = function (v) { return v < 0 ? 0 : v > 1 ? 1 : v; }, ease = function (t) { return t * t * (3 - 2 * t); };
    var upd = function () {
      ticking = false;
      var r = intro.getBoundingClientRect(), total = intro.offsetHeight - window.innerHeight;
      var p = total > 0 ? clamp(-r.top / total) : 1;
      intro.style.setProperty('--a', ease(clamp((p - .10) / .40)).toFixed(4));
      intro.style.setProperty('--m', ease(clamp((p - .16) / .38)).toFixed(4));
      intro.style.setProperty('--e', ease(clamp((p - .50) / .22)).toFixed(4));
      intro.style.setProperty('--x', ease(clamp((p - .86) / .14)).toFixed(4));
      if (p > .58 && !dropped) { dropped = true; et.classList.add('drop'); }
      if (p > .97) store.set('axr_intro');
    };
    var req = function () { if (!ticking) { ticking = true; requestAnimationFrame(upd); } };
    window.addEventListener('scroll', req, { passive: true }); window.addEventListener('resize', req); upd();
    if (skip) skip.addEventListener('click', function () {
      store.set('axr_intro');
      var main = $('#main-content'); if (main) window.scrollTo({ top: main.getBoundingClientRect().top + window.scrollY - 70, behavior: 'smooth' });
    });
  }
})();

/* ===== v2: کمپین، آنالیتیکس با رضایت، بررسی سئو ===== */
(function () {
  'use strict';
  var d = document, reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* برف یلدا: سبک، فقط وقتی تم فعال است و کاربر Reduce Motion نخواسته */
  if (d.body.getAttribute('data-snow') && !reduce && !(navigator.connection && navigator.connection.saveData)) {
    var n = window.innerWidth < 700 ? 10 : 22;
    for (var i = 0; i < n; i++) {
      var f = d.createElement('span'); f.className = 'flake'; f.textContent = '❄'; f.setAttribute('aria-hidden', 'true');
      f.style.insetInlineStart = (Math.random() * 100) + 'vw'; f.style.fontSize = (10 + Math.random() * 12) + 'px';
      f.style.animationDuration = (9 + Math.random() * 10) + 's'; f.style.animationDelay = (-Math.random() * 14) + 's'; f.style.setProperty('--dx', (Math.random() * 80 - 40) + 'px');
      d.body.appendChild(f);
    }
  }
  /* Google Analytics: فقط بعد از رضایت کاربر */
  function loadGA(id) {
    if (window.__ga) return; window.__ga = 1;
    var s = d.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id); d.head.appendChild(s);
    window.dataLayer = window.dataLayer || []; window.gtag = function () { dataLayer.push(arguments); };
    gtag('js', new Date()); gtag('config', id, { anonymize_ip: true });
  }
  function getC() { var m = d.cookie.match(/(?:^|; )axr_consent=(\d)/); return m ? m[1] : null; }
  if (window.AXR_GA) {
    var box = d.getElementById('consent'), c = getC();
    if (c === '1') loadGA(window.AXR_GA); else if (c === null && box) {
      box.hidden = false;
      var set = function (v) { d.cookie = 'axr_consent=' + v + ';path=/;max-age=15552000;samesite=lax'; box.hidden = true; if (v === 1) loadGA(window.AXR_GA); };
      d.getElementById('c-yes').addEventListener('click', function () { set(1); });
      d.getElementById('c-no').addEventListener('click', function () { set(0); });
    }
    d.addEventListener('click', function (e) {
      var t = e.target.closest && e.target.closest('[data-evt]');
      if (t && window.gtag && getC() === '1') gtag('event', t.getAttribute('data-evt'), { item_id: t.getAttribute('data-item') || '' });
    });
  }
  /* بررسی کامل‌بودن سئو در ویرایشگر مقاله */
  var form = d.querySelector('form[data-seo]'), list = d.getElementById('seo-list');
  if (form && list) {
    var v = function (n) { var el = form.elements[n]; return el ? (el.value || '').trim() : ''; };
    var check = function () {
      var w = [], body = v('body'), words = body.split(/\s+/).filter(Boolean).length, kw = v('primary_keyword');
      var st = v('seo_title'), sd = v('seo_description'), cov = form.elements['cover_image'];
      if (!st) w.push('عنوان سئو وارد نشده است.'); else if (st.length > 65) w.push('عنوان سئو بلند است و ممکن است در نتایج کوتاه شود.');
      if (!sd) w.push('توضیحات متا وارد نشده است.'); else if (sd.length < 70) w.push('توضیحات متا بسیار کوتاه است.');
      if (!kw) w.push('کلمه کلیدی اصلی مشخص نشده است.');
      if (!(cov && cov.files && cov.files.length) && !d.querySelector('.thumb')) w.push('تصویر شاخص وجود ندارد.');
      else if (!v('cover_alt')) w.push('متن جایگزین تصویر ثبت نشده است.');
      if (words < 600) w.push('متن هنوز کوتاه است (' + words + ' کلمه)؛ برای انتشار دست‌کم ۶۰۰ کلمه لازم است.');
      if ((body.match(/^##\s/mg) || []).length < 2) w.push('ساختار هدینگ ناقص است (حداقل دو H2).');
      if (/^#\s/m.test(body)) w.push('در متن از H1 استفاده شده؛ عنوان مقاله خودش H1 است.');
      if (/!\[\]\(/.test(body)) w.push('تصویری بدون متن جایگزین در متن هست.');
      if (!/\]\(\//.test(body)) w.push('لینک داخلی مرتبط وجود ندارد.');
      if (kw && body && body.split(/\s+/).slice(0, 150).join(' ').indexOf(kw.split(/\s+/)[0]) < 0) w.push('کلمه کلیدی اصلی در ابتدای متن دیده نمی‌شود.');
      if (!v('author_name')) w.push('نویسنده مشخص نشده است.');
      list.innerHTML = '';
      if (!w.length) { var ok = d.createElement('li'); ok.className = 'ok'; ok.textContent = 'مورد هشداری شناسایی نشد.'; list.appendChild(ok); }
      w.forEach(function (m) { var li = d.createElement('li'); li.className = 'w'; li.textContent = m; list.appendChild(li); });
    };
    form.addEventListener('input', check); form.addEventListener('change', check); check();
  }
})();

/* نشان اینماد: اگر تصویر مستقیم از اینماد بارگذاری نشد، همان لوگوی رسمی از نسخه کش‌شده سرور (دریافت‌شده از همان آدرس رسمی) نمایش داده می‌شود؛ لینک استعلام همیشه رسمی می‌ماند */
(function () {
  var box = document.getElementById('enamad'); if (!box) return;
  var img = box.querySelector('img'); if (!img) return;
  var tried = false;
  var onFail = function () {
    if (!tried && box.getAttribute('data-fb')) { tried = true; img.src = box.getAttribute('data-fb'); return; }
    box.classList.add('img-failed');
  };
  img.addEventListener('error', onFail);
  if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) onFail();
})();

/* کپی اطلاعات پرداخت + شمارش معکوس ارسال دوباره کد */
(function () {
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-copy]'); if (!b) return;
    var v = b.getAttribute('data-copy'), old = b.textContent;
    var done = function () { b.classList.add('copied'); b.textContent = 'کپی شد ✓'; setTimeout(function () { b.classList.remove('copied'); b.textContent = old; }, 1600); };
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(v).then(done, function () {});
    else { var t = document.createElement('textarea'); t.value = v; t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (x) {} document.body.removeChild(t); }
  });
  var rs = document.getElementById('otp-resend');
  if (rs) { var w = parseInt(rs.getAttribute('data-wait'), 10) || 0, label = rs.textContent;
    if (w > 0) { rs.disabled = true; var iv = setInterval(function () { w--; if (w <= 0) { clearInterval(iv); rs.disabled = false; rs.textContent = label; } else rs.textContent = label + ' (' + w + ' ثانیه)'; }, 1000); } }
})();

document.querySelectorAll('.pfilter').forEach(function (f) {
  var g = f.nextElementSibling, all = Array.prototype.slice.call(g.children), q = f.querySelector('input'), s = f.querySelector('select');
  function run() {
    var t = q.value.trim().toLowerCase(), d = Number(s.value);
    all.slice().sort(function (a, b) { return d * (a.dataset.price - b.dataset.price); }).forEach(function (c) {
      c.hidden = c.textContent.toLowerCase().indexOf(t) < 0; c.style.display = c.hidden ? 'none' : ''; g.appendChild(c);
    });
  }
  q.addEventListener('input', run); s.addEventListener('change', run);
});
