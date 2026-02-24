<?php
/** @var ?string $error */
$title = 'ورود';
$session = $this->container->get(App\Core\Session::class);
ob_start();
?>
<div class="row justify-content-center">
  <div class="col-12 col-md-6 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <h1 class="h5 mb-3">ورود</h1>
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger py-2"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" action="/login">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
          <div class="mb-3">
            <label class="form-label">نام کاربری</label>
            <input name="username" class="form-control" autocomplete="username" required>
          </div>
          <div class="mb-3">
            <label class="form-label">رمز عبور</label>
            <input name="password" type="password" class="form-control" autocomplete="current-password" required>
          </div>
          <button class="btn btn-primary w-100" type="submit">ورود</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';

