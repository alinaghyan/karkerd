<?php
$title = 'داشبورد';
$user = $auth->user();
ob_start();
?>
<div class="p-4 bg-white border rounded-3">
  <h1 class="h5 mb-2">سامانه کارکرد</h1>
  <?php if (!$user): ?>
    <div class="text-muted">برای ادامه، وارد شوید.</div>
  <?php else: ?>
    <div class="d-flex flex-wrap gap-2 mt-3">
      <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/units">واحدها</a>
      <a class="btn btn-outline-primary" href="<?= $baseUrl ?>/personnel">پرسنل</a>
    </div>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
