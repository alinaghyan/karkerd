<?php
/** @var ?App\Models\OrganizationalUnit $unit */
$title = $unit ? 'ویرایش واحد' : 'ایجاد واحد';
$session = $this->container->get(App\Core\Session::class);
ob_start();
?>
<div class="row justify-content-center">
  <div class="col-12 col-md-8 col-lg-6">
    <div class="card">
      <div class="card-body">
        <h1 class="h5 mb-3"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <form method="post" action="<?= $unit ? '/units/edit' : '/units/create' ?>">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
          <?php if ($unit): ?><input type="hidden" name="id" value="<?= (int)$unit->id ?>"><?php endif; ?>
          <div class="mb-3">
            <label class="form-label">نام واحد</label>
            <input class="form-control" name="unit_name" value="<?= htmlspecialchars($unit?->unit_name ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">کد واحد (۲ رقمی)</label>
            <input class="form-control" name="unit_code" value="<?= htmlspecialchars($unit?->unit_code ?? '', ENT_QUOTES, 'UTF-8') ?>" required pattern="\\d{2}">
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">ذخیره</button>
      <a class="btn btn-outline-secondary" href="<?= $baseUrl ?>/units">بازگشت</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';

