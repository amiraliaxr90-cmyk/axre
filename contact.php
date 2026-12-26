<section class="wrap sec"><h1 class="h-l">تماس با ما</h1>
<div class="grid g2">
  <div class="card"><h2>راه‌های ارتباطی</h2>
    <?php $any = false; foreach (['contact_phone' => 'تلفن', 'contact_email' => 'ایمیل', 'contact_address' => 'نشانی', 'contact_hours' => 'ساعات پاسخگویی'] as $k => $l) if (setting($k)) { $any = true; ?><p><b><?= e($l) ?>:</b> <?= e(setting($k)) ?></p><?php }
    foreach (['telegram_url' => 'تلگرام', 'instagram_url' => 'اینستاگرام', 'youtube_url' => 'یوتیوب', 'whatsapp_url' => 'واتساپ'] as $k => $l) if (setting($k)) { $any = true; ?><p><a class="link" target="_blank" rel="noopener" href="<?= e(setting($k)) ?>"><?= e($l) ?></a></p><?php }
    if (setting('support_note')) echo nl2p(setting('support_note'));
    if (!$any) echo '<p class="mute">اطلاعات تماس به‌زودی ثبت می‌شود.</p>'; ?>
    <?php if (user()): ?><p><a class="btn btn-ghost btn-sm" href="<?= e(url('/dashboard/tickets/new')) ?>">ثبت تیکت پشتیبانی</a></p><?php endif; ?>
  </div>
  <form class="card form" method="post" action="<?= e(url('/contact')) ?>"><?= csrf_field() ?>
    <h2>ارسال پیام</h2>
    <label>نام<input name="name" required maxlength="120" value="<?= e(old('name', user()['name'] ?? '')) ?>"></label>
    <label>ایمیل<input name="email" type="email" dir="ltr" maxlength="190" value="<?= e(old('email', user()['email'] ?? '')) ?>"></label>
    <label>شماره تماس<input name="phone" dir="ltr" maxlength="20" value="<?= e(old('phone')) ?>"></label>
    <label>پیام<textarea name="message" rows="5" required maxlength="3000"><?= e(old('message')) ?></textarea></label>
    <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <button class="btn btn-primary" type="submit"><?= e(t('btn.send')) ?></button>
  </form>
</div></section>
<?php clear_old(); ?>
