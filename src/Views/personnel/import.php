<?php
$title = 'آپلود اکسل پرسنل';
$session = $this->container->get(App\Core\Session::class);
ob_start();
?>
<div class="row justify-content-center">
  <div class="col-12 col-md-8 col-lg-6">
    <div class="card">
      <div class="card-body">
        <h1 class="h5 mb-3">آپلود اکسل پرسنل</h1>
        <div class="text-muted small mb-3">
          ستون‌ها: کد پرسنلی، نام، نام خانوادگی، کد ملی، واحد سازمانی
        </div>
    <form method="post" action="<?= $baseUrl ?>/personnel/import" enctype="multipart/form-data">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
          <div class="mb-3">
            <label class="form-label">فایل اکسل</label>
            <input type="file" name="file" class="form-control" accept=".xlsx,.xls" required>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">شروع واردسازی</button>
      <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/personnel">بازگشت</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';

