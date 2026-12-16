<?php
require_once __DIR__ . '/../config/config.php';
if (is_logged_in()) {
    $r = $_SESSION['role'];
    redirect($r === 'admin' ? 'admin/dashboard.php' : ($r === 'lessor' ? 'lessor/dashboard.php' : 'customer/dashboard.php'));
}
$error = '';
$next = $_GET['next'] ?? '';
if (is_post()) {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $st->execute([$username, $username]);
        $u = $st->fetch();
        if ($u && password_verify($password, $u['password'])) {
            if ($u['status'] === 'suspended') {
                $error = 'Your account has been suspended. Contact the administrator.';
            } elseif ($u['status'] === 'inactive') {
                $error = 'Your account is inactive.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$u['id'];
                $_SESSION['username'] = $u['username'];
                $_SESSION['role'] = $u['role'];
                $_SESSION['created'] = time();
                if ($u['role'] === 'lessor') {
                    $_SESSION['lessor_id'] = get_lessor_id((int)$u['id']);
                    $lstat = db()->prepare('SELECT status FROM lessors WHERE user_id = ?');
                    $lstat->execute([$u['id']]);
                    $_SESSION['lessor_status'] = $lstat->fetchColumn();
                } elseif ($u['role'] === 'customer') {
                    $_SESSION['customer_id'] = get_customer_id((int)$u['id']);
                }
                log_activity('login', $u['role'] . ' logged in');
                notify((int)$u['id'], 'Login', 'You logged in successfully.', '');
                if ($next && str_starts_with($next, BASE_URL)) {
                    redirect(substr($next, strlen(BASE_URL) + 1));
                }
                redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : ($u['role'] === 'lessor' ? 'lessor/dashboard.php' : 'customer/dashboard.php'));
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
$pageTitle = 'Login';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-page">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-5 col-lg-4">
        <div class="card auth-card shadow-lg border-0">
          <div class="card-body p-4">
            <div class="text-center mb-4">
              <div class="brand-mark mb-2"><i class="fas fa-gears fa-2x"></i></div>
              <h4 class="fw-bold"><?= e(BRAND_NAME) ?></h4>
              <p class="text-muted small mb-0"><?= e(site_text('login_subtitle', 'Sign in to your account')) ?></p>
            </div>
            <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
            <form method="post" novalidate>
              <?= csrf_field() ?>
              <div class="mb-3">
                <label class="form-label">Username or Email</label>
                <input type="text" name="username" class="form-control" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
              </div>
              <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
              </div>
              <button class="btn btn-primary w-100 fw-semibold" type="submit"><i class="fas fa-right-to-bracket me-2"></i>Login</button>
            </form>
            <hr>
            <div class="small text-center">
              No account? <a href="<?= url('auth/register.php') ?>">Register as Customer</a><br>
              Want to rent out equipment? <a href="<?= url('auth/lessor-register.php') ?>">Register as Lessor</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
