<?php
require_once __DIR__ . '/../config/config.php';
if (is_logged_in()) redirect($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : ($_SESSION['role'] === 'lessor' ? 'lessor/dashboard.php' : 'customer/dashboard.php'));
$errors = [];
$old = [];
if (is_post()) {
    verify_csrf();
    $old = $_POST;
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    if ($first === '') $errors[] = 'First name is required.';
    if ($last === '') $errors[] = 'Last name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!preg_match('/^[a-z0-9_]{3,30}$/i', $username)) $errors[] = 'Username must be 3-30 alphanumeric/underscore characters.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $st->execute([$username, $email]);
        if ($st->fetch()) {
            $errors[] = 'Username or email already taken.';
        }
    }
    if (!$errors) {
        try {
            db()->beginTransaction();
            $st = db()->prepare("INSERT INTO users (username,email,password,role,status) VALUES (?,?,?,'customer','active')");
            $st->execute([$username, $email, password_hash($pass, PASSWORD_BCRYPT)]);
            $uid = (int)db()->lastInsertId();
            $st = db()->prepare('INSERT INTO customers (user_id,first_name,middle_name,last_name,phone,address,barangay,municipality,province) VALUES (?,?,?,?,?,?,?,?,?)');
            $st->execute([$uid, $first, trim($_POST['middle_name'] ?? ''), $last, $phone,
                trim($_POST['address'] ?? ''), trim($_POST['barangay'] ?? ''), trim($_POST['municipality'] ?? ''), trim($_POST['province'] ?? default_province())]);
            $cid = (int)db()->lastInsertId();
            db()->commit();
            log_activity('register', 'Customer registered: ' . $username);
            // auto login
            session_regenerate_id(true);
            $_SESSION['user_id'] = $uid;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'customer';
            $_SESSION['customer_id'] = $cid;
            $_SESSION['created'] = time();
            notify($uid, 'Welcome!', 'Your customer account has been created.', 'customer/dashboard.php');
            flash_set('success', 'Account created successfully. Welcome!');
            redirect('customer/dashboard.php');
        } catch (PDOException $e) {
            db()->rollBack();
            $errors[] = 'Registration failed: ' . $e->getMessage();
        }
    }
}
$pageTitle = 'Register';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-page py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-6">
        <div class="card auth-card shadow-lg border-0">
          <div class="card-body p-4">
            <div class="text-center mb-3">
              <div class="brand-mark mb-2"><i class="fas fa-gears fa-2x"></i></div>
              <h4 class="fw-bold">Create Customer Account</h4>
            </div>
            <?php if ($errors): ?><div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <form method="post" novalidate>
              <?= csrf_field() ?>
              <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label">First Name*</label><input name="first_name" class="form-control" value="<?= e($old['first_name'] ?? '') ?>" required></div>
                <div class="col-md-4 mb-3"><label class="form-label">Middle Name</label><input name="middle_name" class="form-control" value="<?= e($old['middle_name'] ?? '') ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Last Name*</label><input name="last_name" class="form-control" value="<?= e($old['last_name'] ?? '') ?>" required></div>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">Email*</label><input type="email" name="email" class="form-control" value="<?= e($old['email'] ?? '') ?>" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($old['phone'] ?? '') ?>"></div>
              </div>
              <div class="mb-3"><label class="form-label">Username*</label><input name="username" class="form-control" value="<?= e($old['username'] ?? '') ?>" required></div>
              <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">Password*</label><input type="password" name="password" class="form-control" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">Confirm Password*</label><input type="password" name="password2" class="form-control" required></div>
              </div>
              <div class="row">
                <div class="col-md-12 mb-3"><label class="form-label">Address</label><input name="address" class="form-control" value="<?= e($old['address'] ?? '') ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Barangay</label><input name="barangay" class="form-control" value="<?= e($old['barangay'] ?? '') ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Municipality</label><input name="municipality" class="form-control" value="<?= e($old['municipality'] ?? '') ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Province</label><input name="province" class="form-control" value="<?= e($old['province'] ?? default_province()) ?>"></div>
              </div>
              <button class="btn btn-primary w-100 fw-semibold" type="submit"><i class="fas fa-user-plus me-2"></i>Register</button>
            </form>
            <hr>
            <div class="small text-center">Already have an account? <a href="<?= url('auth/login.php') ?>">Login</a> · Lessor? <a href="<?= url('auth/lessor-register.php') ?>">Register as Lessor</a></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
