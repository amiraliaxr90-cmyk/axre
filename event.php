<?php $o = $opts; $ro = fn($f) => old($f); $paras = preg_split('/\R{2,}/u', trim((string)$ev['description'])); ?>
<section class="ev-hero"><div class="ev-wrap">
  <?php if ($preview): ?><div class="flash f-warn">پیش‌نمایش: این ایونت هنوز منتشر نشده و فقط برای مدیران قابل مشاهده است.</div><?php endif; ?>
  <div class="ev-card ev-head">
    <span class="ev-badge <?= $st['open'] ? 'on' : 'off' ?>"><?= e($st['label']) ?></span>
    <h1><?= e($ev['title']) ?></h1>
    <?php if ($ev['subtitle']): ?><p class="ev-sub"><?= e($ev['subtitle']) ?></p><?php endif; ?>
    <?php if ($ev['banner']): ?><img class="ev-banner" src="<?= e(upload_url($ev['banner'])) ?>" alt="<?= e($ev['title']) ?>" width="1200" height="630" fetchpriority="high"><?php endif; ?>
    <?php foreach ($paras as $p): if (trim($p) === '') continue; ?><p class="ev-desc"><?= nl2br(e(trim($p))) ?></p><?php endforeach; ?>
    <div class="ev-meta">
      <?php if ($ev['starts_at']): ?><div><small>زمان برگزاری</small><b><?= e(jdate((string)$ev['starts_at'], true)) ?></b></div><?php else: ?><div><small>زمان برگزاری</small><b>پس از ثبت‌نام اعلام می‌شود</b></div><?php endif; ?>
      <div><small>هزینه</small><b>رایگان</b></div>
      <?php if ((int)$ev['show_count'] === 1 && $st['count'] > 0): ?><div><small>ثبت‌نام‌شده‌ها</small><b><?= e(fa_num((string)$st['count'])) ?> نفر</b></div><?php endif; ?>
    </div>
    <?php if ($st['open']): ?><a class="ev-btn" href="#register">ثبت‌نام رایگان</a><?php endif; ?>
  </div>
</div></section>

<section class="ev-form-sec" id="register"><div class="ev-wrap">
<?php if (!$st['open']): ?>
  <div class="ev-card center"><h2><?= e($st['label']) ?></h2><p class="mute">ثبت‌نام این ایونت در حال حاضر امکان‌پذیر نیست. برای اطلاع از ایونت‌های بعدی، وب‌سایت AXR MONEY را دنبال کنید.</p></div>
<?php else: ?>
  <form class="ev-card ev-form" method="post" action="<?= e(url('/event/' . $ev['slug'] . '/register')) ?>" id="evform" novalidate><?= csrf_field() ?>
    <input type="hidden" name="ft" value="<?= e($ft) ?>">
    <div class="ev-hp" aria-hidden="true"><label>وب‌سایت<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <h2>ثبت‌نام در <?= e($ev['title']) ?></h2>
    <p class="mute small">فقط چند ثانیه وقت می‌گیرد. موارد دارای ستاره الزامی‌اند.</p>
    <div class="ev-row">
      <label class="ev-f">نام <b>*</b><input name="first_name" required maxlength="60" autocomplete="given-name" value="<?= e($pre['first_name']) ?>"></label>
      <label class="ev-f">نام خانوادگی <b>*</b><input name="last_name" required maxlength="60" autocomplete="family-name" value="<?= e($pre['last_name']) ?>"></label>
    </div>
    <label class="ev-f">شماره موبایل <b>*</b><input name="phone" required dir="ltr" inputmode="tel" autocomplete="tel" placeholder="09123456789" maxlength="16" value="<?= e($pre['phone']) ?>"></label>
    <?php
    $q = [['age_range', 'بازه سنی شما؟'], ['has_traded', 'آیا تا به حال معامله کرده‌اید؟'], ['level', 'میزان آشنایی شما با معامله‌گری؟'], ['market', 'به کدام بازار بیشتر علاقه دارید؟'], ['reason', 'مهم‌ترین دلیل شرکت شما در این ایونت؟'], ['heard_from', 'از کجا با این ایونت آشنا شدید؟']];
    foreach ($q as [$f, $label]): ?>
    <fieldset class="ev-q"><legend><?= e($label) ?> <small>(اختیاری)</small></legend><div class="ev-chips">
      <?php foreach ($o[$f] as $k => $l): ?><label class="chip"><input type="radio" name="<?= e($f) ?>" value="<?= e($k) ?>" <?= $ro($f) === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
    </div></fieldset>
    <?php endforeach; ?>
    <div class="ev-privacy"><b>حریم خصوصی:</b> اطلاعات شما فقط برای ثبت‌نام در این ایونت، ارسال اطلاعیه‌های مربوط به آن و پشتیبانی استفاده می‌شود و در اختیار دیگران قرار نمی‌گیرد. شما به‌صورت خودکار عضو هیچ کمپین تبلیغاتی نامرتبط نمی‌شوید.</div>
    <label class="ev-check"><input type="checkbox" name="consent" value="1" required> <span>اطلاعیه حریم خصوصی را خوانده‌ام و با دریافت اطلاعیه‌های همین ایونت موافقم. <b>*</b></span></label>
    <div class="ev-err" id="ev-err" role="alert" hidden></div>
    <button class="ev-btn ev-submit" type="submit" id="ev-submit"><span class="t">ثبت‌نام رایگان</span><span class="sp" aria-hidden="true"></span></button>
  </form>
<?php endif; ?>
</div></section>
<?php clear_old(); ?>
<script>
(function(){var f=document.getElementById('evform');if(!f)return;var b=document.getElementById('ev-submit'),er=document.getElementById('ev-err');
var d=function(s){return s.replace(/[۰-۹]/g,function(c){return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c)}).replace(/[٠-٩]/g,function(c){return '٠١٢٣٤٥٦٧٨٩'.indexOf(c)})};
f.addEventListener('submit',function(e){var m=[],g=function(n){return (f.elements[n].value||'').trim()};
if(g('first_name').length<2)m.push('نام را وارد کنید.');if(g('last_name').length<2)m.push('نام خانوادگی را وارد کنید.');
var p=d(g('phone')).replace(/[\s\-()]/g,'');if(!/^(?:\+98|0098|98|0)?9\d{9}$/.test(p))m.push('شماره موبایل معتبر نیست (مثل 09123456789).');
if(!f.elements.consent.checked)m.push('برای ثبت‌نام باید اطلاعیه حریم خصوصی را بپذیرید.');
if(m.length){e.preventDefault();er.hidden=false;er.textContent=m.join(' ');er.scrollIntoView({block:'center',behavior:'smooth'});return}
er.hidden=true;b.disabled=true;b.classList.add('loading');b.querySelector('.t').textContent='در حال ثبت‌نام…'});})();
</script>
