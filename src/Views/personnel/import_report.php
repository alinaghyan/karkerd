<?php
/** @var array{units_created:int, personnel_created:int, personnel_updated:int, users_created:int, errors:int} $report */
$title = 'گزارش آپلود';
ob_start();
?>
<div class="card">
  <div class="card-body">
    <h1 class="h5 mb-3">گزارش نهایی</h1>
    <ul class="mb-0">
      <li>تعداد واحد ایجاد شده: <?= (int)$report['units_created'] ?></li>
      <li>تعداد کارمند ایجاد شده: <?= (int)$report['personnel_created'] ?></li>
      <li>تعداد بروزرسانی: <?= (int)$report['personnel_updated'] ?></li>
      <li>تعداد کاربر ایجاد شده: <?= (int)$report['users_created'] ?></li>
      <li>تعداد خطا: <?= (int)$report['errors'] ?></li>
    </ul>
    <div class="mt-3">
  <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/personnel">بازگشت به لیست پرسنل</a>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';

