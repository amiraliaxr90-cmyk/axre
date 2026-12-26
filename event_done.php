<section class="ev-hero"><div class="ev-wrap"><div class="ev-card ev-done center">
  <div class="ev-check-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>
  <h1>ثبت‌نامت با موفقیت انجام شد!</h1>
  <p class="ev-lead">خوش اومدی به <?= e($ev['title']) ?>.</p>
  <p>از این لحظه همراه ما هستی و قراره طی چند روز آینده، جزئیات کامل رویداد و زمان برگزاری جلسه آنلاین رو دریافت کنی.</p>
  <div class="ev-code"><small>شناسه ثبت‌نام شما</small><b dir="ltr"><?= e($d['code']) ?></b></div>
  <?php if ($tg): ?>
    <h2>یک قدم مهم باقی مونده!</h2>
    <p>برای دریافت اطلاع‌رسانی‌ها، آموزش‌های رایگان و لینک ورود به جلسه آنلاین، همین حالا عضو کانال تلگرام اختصاصی <?= e($ev['title']) ?> شو.</p>
    <a class="ev-btn" href="<?= e($tg) ?>" target="_blank" rel="noopener noreferrer">ورود به کانال تلگرام</a>
    <p class="mute small">ثبت‌نام شما مستقل از عضویت در کانال معتبر است.</p>
  <?php else: ?>
    <p class="mute">لینک کانال تلگرام ایونت به‌زودی اعلام می‌شود.</p>
  <?php endif; ?>
</div></div></section>
