<?php
/** @var ?App\Models\Personnel $person */
/** @var array<int, App\Models\OrganizationalUnit> $units */
$title = $person ? 'ویرایش پرسنل' : 'ایجاد پرسنل';
$session = $this->container->get(App\Core\Session::class);
ob_start();
?>
<div class="row justify-content-center">
  <div class="col-12 col-md-10 col-lg-8">
    <div class="card">
      <div class="card-body">
        <h1 class="h5 mb-3"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <form method="post" action="<?= $person ? '/personnel/edit' : '/personnel/create' ?>">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
          <?php if ($person): ?><input type="hidden" name="id" value="<?= (int)$person->id ?>"><?php endif; ?>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">کد پرسنلی</label>
              <input class="form-control" name="personnel_code" value="<?= htmlspecialchars($person?->personnel_code ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">کد ملی</label>
              <input class="form-control" name="national_code" value="<?= htmlspecialchars($person?->national_code ?? '', ENT_QUOTES, 'UTF-8') ?>" required pattern="\\d{10}">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">نام</label>
              <input class="form-control" name="first_name" value="<?= htmlspecialchars($person?->first_name ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">نام خانوادگی</label>
              <input class="form-control" name="last_name" value="<?= htmlspecialchars($person?->last_name ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">واحد سازمانی</label>
              <select class="form-select" name="unit_id" required>
                <option value="">انتخاب...</option>
                <?php foreach ($units as $u): ?>
                  <option value="<?= (int)$u->id ?>" <?= ($person && $person->unit_id === $u->id) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u->unit_code . ' - ' . $u->unit_name, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">ذخیره</button>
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

