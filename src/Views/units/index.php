<?php
/** @var array<int, App\Models\OrganizationalUnit> $units */
$title = 'واحدهای سازمانی';
$session = $this->container->get(App\Core\Session::class);
$user = $auth->user();
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 m-0">واحدهای سازمانی</h1>
  <?php if ($user && $user->role === App\Core\Roles::HR_MANAGER): ?>
      <a class="btn btn-primary btn-sm" href="<?= $baseUrl ?>/units/create">ایجاد واحد</a>
  <?php endif; ?>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-striped mb-0 align-middle">
      <thead>
        <tr>
          <th>کد</th>
          <th>نام واحد</th>
          <th>وضعیت</th>
          <?php if ($user && $user->role === App\Core\Roles::HR_MANAGER): ?><th class="text-end">عملیات</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($units as $u): ?>
          <tr>
            <td><?= htmlspecialchars($u->unit_code, ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($u->unit_name, ENT_QUOTES, 'UTF-8') ?></td>
            <td>
              <span class="badge bg-<?= $u->status === 'active' ? 'success' : 'secondary' ?>">
                <?= $u->status === 'active' ? 'فعال' : 'غیرفعال' ?>
              </span>
            </td>
            <?php if ($user && $user->role === App\Core\Roles::HR_MANAGER): ?>
              <td class="text-end">
                    <a class="btn btn-outline-secondary btn-sm" href="<?= $baseUrl ?>/units/edit?id=<?= (int)$u->id ?>">ویرایش</a>
                    <form method="post" action="<?= $baseUrl ?>/units/toggle" class="d-inline">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="id" value="<?= (int)$u->id ?>">
                  <input type="hidden" name="status" value="<?= $u->status === 'active' ? 'inactive' : 'active' ?>">
                  <button class="btn btn-outline-warning btn-sm" type="submit"><?= $u->status === 'active' ? 'غیرفعال' : 'فعال' ?></button>
                </form>
                    <form method="post" action="<?= $baseUrl ?>/units/delete" class="d-inline" onsubmit="return confirm('حذف شود؟')">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="id" value="<?= (int)$u->id ?>">
                  <button class="btn btn-outline-danger btn-sm" type="submit">حذف</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($units)): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">داده‌ای وجود ندارد.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';

