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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <title><?= htmlspecialchars($title ?? 'سامانه کارکرد', ENT_QUOTES, 'UTF-8') ?></title>
    <style>body{font-family:Vazirmatn,system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif}</style>
  </head>
  <body class="bg-light">
    <nav class="navbar navbar-expand-lg bg-white border-bottom">
      <div class="container">
        <a class="navbar-brand" href="/">کارکرد</a>
        <div class="ms-auto d-flex gap-2 align-items-center">
          <?php if ($user): ?>
            <span class="text-muted small"><?= htmlspecialchars($user->username, ENT_QUOTES, 'UTF-8') ?></span>
            <form method="post" action="/logout" class="m-0">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
              <button class="btn btn-outline-secondary btn-sm" type="submit">خروج</button>
            </form>
          <?php else: ?>
            <a class="btn btn-primary btn-sm" href="/login">ورود</a>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
