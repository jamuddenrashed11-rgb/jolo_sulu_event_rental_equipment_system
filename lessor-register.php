<?php
require_once __DIR__ . '/../config/config.php';
if (is_logged_in()) redirect($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : ($_SESSION['role'] === 'lessor' ? 'lessor/dashboard.php' : 'customer/dashboard.php'));
$errors = [];
$old = [];
if (is_post()) {
    verify_csrf();
    $old = $_POST;
    $f = fn(string $k) => trim($_POST[$k] ?? '');
    if ($f('owner_first_name') === '') $errors[] = 'Owner first name is required.';
    if ($f('owner_last_name') === '') $errors[] = 'Owner last name is required.';
    if ($f('shop_name') === '') $errors[] = 'Shop name is required.';
    if (!filter_var($f('email'), FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!preg_match('/^[a-z0-9_]{3,30}$/i', $f('username'))) $errors[] = 'Username must be 3-30 alphanumeric/underscore characters.';
    if (strlen($_POST['password'] ?? '') < 6) $errors[] = 'Password must be at least 6 characters.';
    if (($_POST['password'] ?? '') !== ($_POST['password2'] ?? '')) $errors[] = 'Passwords do not match.';
    if ($f('phone') === '') $errors[] = 'Phone number is required.';
    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $st->execute([$f('username'), $f('email')]);
        if ($st->fetch()) $errors[] = 'Username or email already taken.';
    }
    if (!$errors) {
        $logo = upload_image($_FILES['shop_logo'] ?? [], 'lessors');
        $pic  = upload_image($_FILES['profile_picture'] ?? [], 'lessors');
        try {
            db()->beginTransaction();
            $st = db()->prepare("INSERT INTO users (username,email,password,role,status) VALUES (?,?,?,'lessor','pending')");
            $st->execute([$f('username'), $f('email'), password_hash($_POST['password'], PASSWORD_BCRYPT)]);
            $uid = (int)db()->lastInsertId();
            $st = db()->prepare("INSERT INTO lessors (user_id,shop_name,owner_first_name,owner_middle_name,owner_last_name,profile_picture,shop_logo,description,phone,address,barangay,municipality,province,latitude,longitude,official_website,facebook_url,status)
                                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')");
            $st->execute([
                $uid, $f('shop_name'), $f('owner_first_name'), $f('owner_middle_name'), $f('owner_last_name'),
                $pic, $logo, $f('description'), $f('phone'), $f('address'), $f('barangay'), $f('municipality'),
                $f('province') ?: default_province(),
                is_numeric($_POST['latitude'] ?? '') ? $_POST['latitude'] : null,
                is_numeric($_POST['longitude'] ?? '') ? $_POST['longitude'] : null,
                $f('official_website') ?: null, $f('facebook_url') ?: null,
            ]);
            $lid = (int)db()->lastInsertId();
            $st = db()->prepare('INSERT INTO lessor_payment_methods (lessor_id,gcash_name,gcash_number,bank_name,bank_account_name,bank_account_number) VALUES (?,?,?,?,?,?)');
            $st->execute([$lid, $f('gcash_name'), $f('gcash_number'), $f('bank_name'), $f('bank_account_name'), $f('bank_account_number')]);
            // admin notification
            $admins = db()->query("SELECT id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $aid) notify((int)$aid, 'New Lessor Registration', $f('shop_name') . ' awaits approval.', 'admin/lessors.php');
            db()->commit();
            log_activity('register', 'Lessor registered: ' . $f('shop_name'));
            flash_set('success', 'Lessor registration submitted! Your shop will be visible after admin approval.');
            redirect('auth/login.php');
        } catch (PDOException $e) {
            db()->rollBack();
            if ($logo) delete_upload('lessors', $logo);
            if ($pic) delete_upload('lessors', $pic);
            $errors[] = 'Registration failed: ' . $e->getMessage();
        }
    }
}
$pageTitle = 'Lessor Registration';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-page py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="card auth-card shadow-lg border-0">
          <div class="card-body p-4">
            <div class="text-center mb-4">
              <div class="brand-mark mb-2"><i class="fas fa-store fa-2x"></i></div>
              <h4 class="fw-bold">Become a Lessor</h4>
              <p class="text-muted small mb-0">Register your equipment rental shop. Admin approval required.</p>
            </div>
            <?php if ($errors): ?><div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <form method="post" enctype="multipart/form-data" novalidate>
              <?= csrf_field() ?>
              <h6 class="text-uppercase text-warning border-bottom pb-2 mb-3">Owner &amp; Shop</h6>
              <div class="row">
                <div class="col-md-3 mb-3"><label class="form-label">Owner First Name*</label><input name="owner_first_name" class="form-control" value="<?= e($old['owner_first_name'] ?? '') ?>" required></div>
                <div class="col-md-3 mb-3"><label class="form-label">Middle Name</label><input name="owner_middle_name" class="form-control" value="<?= e($old['owner_middle_name'] ?? '') ?>"></div>
                <div class="col-md-3 mb-3"><label class="form-label">Owner Last Name*</label><input name="owner_last_name" class="form-control" value="<?= e($old['owner_last_name'] ?? '') ?>" required></div>
                <div class="col-md-3 mb-3"><label class="form-label">Shop Name*</label><input name="shop_name" class="form-control" value="<?= e($old['shop_name'] ?? '') ?>" required></div>
              </div>
              <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label">Username*</label><input name="username" class="form-control" value="<?= e($old['username'] ?? '') ?>" required></div>
                <div class="col-md-4 mb-3"><label class="form-label">Email*</label><input type="email" name="email" class="form-control" value="<?= e($old['email'] ?? '') ?>" required></div>
                <div class="col-md-4 mb-3"><label class="form-label">Phone*</label><input name="phone" class="form-control" value="<?= e($old['phone'] ?? '') ?>" required></div>
              </div>
              <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label">Password*</label><input type="password" name="password" class="form-control" required></div>
                <div class="col-md-4 mb-3"><label class="form-label">Confirm Password*</label><input type="password" name="password2" class="form-control" required></div>
                <div class="col-md-4 mb-3"><label class="form-label">Profile Picture</label><input type="file" name="profile_picture" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
              </div>
              <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label">Shop Logo</label><input type="file" name="shop_logo" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
                <div class="col-md-8 mb-3"><label class="form-label">Business Description</label><textarea name="description" class="form-control" rows="2"><?= e($old['description'] ?? '') ?></textarea></div>
              </div>
              <h6 class="text-uppercase text-warning border-bottom pb-2 mb-3 mt-2">Location</h6>
              <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">Address</label><input name="address" class="form-control" value="<?= e($old['address'] ?? '') ?>"></div>
                <div class="col-md-2 mb-3"><label class="form-label">Barangay</label><input name="barangay" class="form-control" value="<?= e($old['barangay'] ?? '') ?>"></div>
                <div class="col-md-2 mb-3"><label class="form-label">Municipality</label><input name="municipality" class="form-control" value="<?= e($old['municipality'] ?? '') ?>"></div>
                <div class="col-md-2 mb-3"><label class="form-label">Province</label><input name="province" class="form-control" value="<?= e($old['province'] ?? default_province()) ?>"></div>
              </div>
              <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label">Latitude</label><input name="latitude" id="regLat" class="form-control" placeholder="6.03" value="<?= e($old['latitude'] ?? '') ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Longitude</label><input name="longitude" id="regLng" class="form-control" placeholder="121.00" value="<?= e($old['longitude'] ?? '') ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Official Website</label><input name="official_website" class="form-control" placeholder="https://" value="<?= e($old['official_website'] ?? '') ?>"></div>
              </div>
              <div class="mb-3">
                <label class="form-label">Facebook URL</label>
                <input name="facebook_url" class="form-control" placeholder="https://facebook.com/..." value="<?= e($old['facebook_url'] ?? '') ?>">
                <div id="regMap" class="map-box mt-2"></div>
              </div>
              <h6 class="text-uppercase text-warning border-bottom pb-2 mb-3 mt-2">Payment Information</h6>
              <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label">GCash Name</label><input name="gcash_name" class="form-control" value="<?= e($old['gcash_name'] ?? '') ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">GCash Number</label><input name="gcash_number" class="form-control" value="<?= e($old['gcash_number'] ?? '') ?>"></div>
                <div class="col-md-4 mb-3"><label class="form-label">Bank Name</label><input name="bank_name" class="form-control" value="<?= e($old['bank_name'] ?? '') ?>"></div>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">Bank Account Name</label><input name="bank_account_name" class="form-control" value="<?= e($old['bank_account_name'] ?? '') ?>"></div>
                <div class="col-md-6 mb-3"><label class="form-label">Bank Account Number</label><input name="bank_account_number" class="form-control" value="<?= e($old['bank_account_number'] ?? '') ?>"></div>
              </div>
              <button class="btn btn-primary w-100 fw-semibold" type="submit"><i class="fas fa-paper-plane me-2"></i>Submit Lessor Application</button>
            </form>
            <hr>
            <div class="small text-center">Already have an account? <a href="<?= url('auth/login.php') ?>">Login</a> · Customer? <a href="<?= url('auth/register.php') ?>">Register</a></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (document.getElementById('regMap') && window.L) {
    const map = L.map('regMap').setView([6.03, 121.0], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
    let marker;
    map.on('click', function (e) {
      document.getElementById('regLat').value = e.latlng.lat.toFixed(7);
      document.getElementById('regLng').value = e.latlng.lng.toFixed(7);
      if (marker) marker.setLatLng(e.latlng); else marker = L.marker(e.latlng).addTo(map);
    });
  }
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
