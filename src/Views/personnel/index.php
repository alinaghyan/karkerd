<?php
/** @var array<int, App\Models\Personnel> $items */
/** @var ?int $unitId */
$title = 'پرسنل';
$session = $this->container->get(App\Core\Session::class);
$user = $auth->user();
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h5 m-0">پرسنل</h1>
  <?php if ($user && $user->role === App\Core\Roles::HR_MANAGER): ?>
      <a class="btn btn-primary btn-sm" href="<?= $baseUrl ?>/personnel/create">ایجاد پرسنل</a>
  <?php endif; ?>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-striped mb-0 align-middle">
      <thead>
        <tr>
          <th>کد پرسنلی</th>
          <th>نام</th>
          <th>نام خانوادگی</th>
          <th>کد ملی</th>
          <th>واحد</th>
          <th>وضعیت</th>
          <?php if ($user && $user->role === App\Core\Roles::HR_MANAGER): ?><th class="text-end">عملیات</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p->personnel_code, ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($p->first_name, ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($p->last_name, ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($p->national_code, ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int)$p->unit_id ?></td>
            <td>
              <span class="badge bg-<?= $p->status === 'active' ? 'success' : 'secondary' ?>">
                <?= $p->status === 'active' ? 'فعال' : 'غیرفعال' ?>
              </span>
            </td>
            <?php if ($user && $user->role === App\Core\Roles::HR_MANAGER): ?>
              <td class="text-end">
                    <a class="btn btn-outline-secondary btn-sm" href="<?= $baseUrl ?>/personnel/edit?id=<?= (int)$p->id ?>">ویرایش</a>
                    <form method="post" action="<?= $baseUrl ?>/personnel/toggle" class="d-inline">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="id" value="<?= (int)$p->id ?>">
                  <input type="hidden" name="status" value="<?= $p->status === 'active' ? 'inactive' : 'active' ?>">
                  <button class="btn btn-outline-warning btn-sm" type="submit"><?= $p->status === 'active' ? 'غیرفعال' : 'فعال' ?></button>
                </form>
                    <form method="post" action="<?= $baseUrl ?>/personnel/delete" class="d-inline" onsubmit="return confirm('حذف شود؟')">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="id" value="<?= (int)$p->id ?>">
                  <button class="btn btn-outline-danger btn-sm" type="submit">حذف</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($items)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">داده‌ای وجود ندارد.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';

