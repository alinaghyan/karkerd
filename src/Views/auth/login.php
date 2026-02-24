<?php
/** @var ?string $error */
$title = 'ورود';
$session = $this->container->get(App\Core\Session::class);
ob_start();
?>
<style>
  :root {
    --login-bg-1: #f8fffb;
    --login-bg-2: #e6f4ef;
    --login-accent: #0b7a5a;
    --login-accent-2: #134e4a;
  }

  .login-stage {
    position: relative;
    overflow: hidden;
    border-radius: 24px;
    background: radial-gradient(circle at 10% 20%, #ffffff 0%, var(--login-bg-1) 35%, var(--login-bg-2) 100%);
    border: 1px solid #dbe9e2;
    min-height: 74vh;
    display: grid;
    place-items: center;
    padding: 2rem 1rem;
    isolation: isolate;
  }

  .login-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(1px);
    opacity: 0.55;
    z-index: -1;
    animation: floatOrb 10s ease-in-out infinite alternate;
  }

  .login-orb.a {
    width: 280px;
    height: 280px;
    background: #9be8cf;
    inset: auto auto -70px -80px;
  }

  .login-orb.b {
    width: 220px;
    height: 220px;
    background: #94d9ff;
    inset: -60px -40px auto auto;
    animation-duration: 8s;
  }

  .login-card {
    width: min(440px, 100%);
    border: 0;
    border-radius: 22px;
    box-shadow: 0 22px 50px rgba(12, 63, 46, 0.18);
    transform: translateY(14px);
    opacity: 0;
    animation: cardIn 680ms cubic-bezier(.2, .8, .2, 1) forwards;
  }

  .login-title {
    color: #113b34;
    font-weight: 700;
    letter-spacing: -0.2px;
  }

  .login-subtitle {
    color: #49645d;
    font-size: 0.93rem;
  }

  .login-input {
    border-radius: 12px;
    border: 1px solid #cfe3da;
    transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
  }

  .login-input:focus {
    border-color: #79c8b2;
    box-shadow: 0 0 0 .2rem rgba(11, 122, 90, .12);
    transform: translateY(-1px);
  }

  .login-submit {
    border: 0;
    border-radius: 12px;
    padding: 0.72rem 1rem;
    font-weight: 600;
    background: linear-gradient(120deg, var(--login-accent), var(--login-accent-2));
    box-shadow: 0 10px 24px rgba(11, 122, 90, 0.28);
    transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
  }

  .login-submit:hover {
    transform: translateY(-1px);
    filter: brightness(1.03);
    box-shadow: 0 14px 26px rgba(11, 122, 90, 0.32);
  }

  @keyframes floatOrb {
    from { transform: translateY(0px) translateX(0px) scale(1); }
    to { transform: translateY(-16px) translateX(10px) scale(1.06); }
  }

  @keyframes cardIn {
    from { transform: translateY(14px) scale(.985); opacity: 0; }
    to { transform: translateY(0) scale(1); opacity: 1; }
  }
</style>

<section class="login-stage">
  <span class="login-orb a" aria-hidden="true"></span>
  <span class="login-orb b" aria-hidden="true"></span>

  <div class="card login-card">
    <div class="card-body p-4 p-md-5">
      <h1 class="h4 login-title mb-2">سامانه کارکرد</h1>
      <p class="login-subtitle mb-4">برای ادامه وارد حساب کاربری خود شوید.</p>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <form method="post" action="<?= $baseUrl ?>/login">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf->token($session), ENT_QUOTES, 'UTF-8') ?>">
        <div class="mb-3">
          <label class="form-label">نام کاربری</label>
          <input name="username" class="form-control login-input" autocomplete="username" required>
        </div>
        <div class="mb-4">
          <label class="form-label">رمز عبور</label>
          <input name="password" type="password" class="form-control login-input" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary login-submit w-100" type="submit">ورود</button>
      </form>
    </div>
  </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layout.php';
