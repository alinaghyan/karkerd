<?php
/** @var App\Core\Csrf $csrf */
/** @var App\Core\Auth $auth */
/** @var string $title */
/** @var string $content */
$session = $this->container->get(App\Core\Session::class);
$flash = $this->container->get(App\Core\Flash::class)->pull();
$user = $auth->user();
?>
<!doctype html>
<html lang="fa" dir="rtl">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="<?= $baseUrl ?>/assets/app.css" rel="stylesheet">
    <title><?= htmlspecialchars($title ?? 'سامانه کارکرد', ENT_QUOTES, 'UTF-8') ?></title>
  </head>
  <body class="bg-light">
    <nav class="navbar navbar-expand-lg bg-white border-bottom">
      <div class="container">
        <a class="navbar-brand" href="<?= $user ? ($baseUrl . '/dashboard') : ($baseUrl . '/') ?>">کارکرد</a>
        <div class="ms-auto d-flex gap-2 align-items-center">
          <?php if ($user): ?>
            <span class="text-muted small"><?= htmlspecialchars($user->username, ENT_QUOTES, 'UTF-8') ?></span>
            <form method="post" action="<?= $baseUrl ?>/logout" class="m-0">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
              <button class="btn btn-outline-secondary btn-sm" type="submit">خروج</button>
            </form>
          <?php else: ?>
            <a class="btn btn-primary btn-sm" href="<?= $baseUrl ?>/">ورود</a>
          <?php endif; ?>
        </div>
      </div>
    </nav>
    <main class="container py-4">
      <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>
      <?= $content ?>
    </main>
    <script src="<?= $baseUrl ?>/assets/app.js"></script>
  </body>
</html>
