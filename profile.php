<?php
require_once __DIR__ . '/../config/config.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];
$uid = (int)$_SESSION['user_id'];

$errors = [];
$ok = false;
if (is_post()) {
    verify_csrf();
    $errors = [];
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $barangay = trim($_POST['barangay'] ?? '');
    $municipality = trim($_POST['municipality'] ?? '');
    $province = trim($_POST['province'] ?? default_province());
    if ($first === '' || $last === '') $errors[] = 'First and last name are required.';

    $pic = null;
    if (!empty($_FILES['profile_picture']['name'])) {
        $pic = upload_image($_FILES['profile_picture'], 'customers');
        if ($_FILES['profile_picture']['error'] === UPLOAD_ERR_OK && !$pic) $errors[] = 'Profile picture must be JPG/PNG/WEBP, max 3MB.';
    }

    if (!$errors) {
        db()->beginTransaction();
        $oldPic = null;
        $st = db()->prepare('SELECT profile_picture FROM customers WHERE id=?');
        $st->execute([$cid]);
        $oldPic = $st->fetchColumn();
        $st = db()->prepare('UPDATE customers SET first_name=?,middle_name=?,last_name=?,phone=?,address=?,barangay=?,municipality=?,province=?' . ($pic ? ',profile_picture=?' : '') . ' WHERE id=?');
        $args = [$first, trim($_POST['middle_name'] ?? ''), $last, $phone, $address, $barangay, $municipality, $province];
        if ($pic) $args[] = $pic;
        $args[] = $cid;
        $st->execute($args);
        if ($pic && $oldPic) delete_upload('customers', $oldPic);

        if (!empty($_POST['new_password'])) {
            if (strlen($_POST['new_password']) < 6) {
                $errors[] = 'New password must be at least 6 characters.';
            } elseif (($_POST['new_password'] ?? '') !== ($_POST['new_password2'] ?? '')) {
                $errors[] = 'New passwords do not match.';
            } else {
                db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['new_password'], PASSWORD_BCRYPT), $uid]);
            }
        }
        if (!$errors) {
            db()->commit();
            log_activity('profile_update', 'Customer updated profile');
            flash_set('success', 'Profile updated successfully.');
            $ok = true;
            redirect('customer/profile.php');
        } else {
            db()->rollBack();
            if ($pic) delete_upload('customers', $pic);
        }
    }
}

$st = db()->prepare('SELECT c.*, u.email, u.username FROM customers c JOIN users u ON u.id=c.user_id WHERE c.id=?');
$st->execute([$cid]);
$me = $st->fetch();

$pageTitle = 'Profile';
$active = 'profile.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="container mt-4 mb-5">
  <div class="row g-4">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm text-center">
        <div class="card-body">
          <img src="<?= e(image_url($me['profile_picture'], 'customers', url('assets/images/avatar.png')) ) ?>" class="rounded-circle profile-avatar mb-3" alt="">
          <h5 class="fw-bold mb-0"><?= e($me['first_name'] . ' ' . $me['last_name']) ?></h5>
          <div class="text-muted small">@<?= e($me['username']) ?></div>
          <div class="text-muted small"><?= e($me['email']) ?></div>
          <a href="<?= url('customer/dashboard.php') ?>" class="btn btn-outline-primary btn-sm mt-3">Back to Dashboard</a>
        </div>
      </div>
    </div>
    <div class="col-md-8">
      <?php if ($errors): ?><div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="card border-0 shadow-sm">
        <?= csrf_field() ?>
        <div class="card-header bg-white fw-semibold">Personal Information</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4 mb-3"><label class="form-label">First Name*</label><input name="first_name" class="form-control" value="<?= e($me['first_name']) ?>" required></div>
            <div class="col-md-4 mb-3"><label class="form-label">Middle Name</label><input name="middle_name" class="form-control" value="<?= e($me['middle_name'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Last Name*</label><input name="last_name" class="form-control" value="<?= e($me['last_name']) ?>" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Email</label><input class="form-control" value="<?= e($me['email']) ?>" disabled></div>
            <div class="col-md-6 mb-3"><label class="form-label">Username</label><input class="form-control" value="<?= e($me['username']) ?>" disabled></div>
            <div class="col-md-12 mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($me['phone'] ?? '') ?>"></div>
            <div class="col-md-12 mb-3"><label class="form-label">Address</label><input name="address" class="form-control" value="<?= e($me['address'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Barangay</label><input name="barangay" class="form-control" value="<?= e($me['barangay'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Municipality</label><input name="municipality" class="form-control" value="<?= e($me['municipality'] ?? '') ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Province</label><input name="province" class="form-control" value="<?= e($me['province'] ?? default_province()) ?>"></div>
          </div>
          <hr>
          <h6 class="fw-bold text-uppercase text-warning">Change Password <span class="text-muted fw-normal text-uppercase">(optional)</span></h6>
          <div class="row g-3">
            <div class="col-md-6 mb-3"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="new_password2" class="form-control"></div>
          </div>
          <hr>
          <div class="mb-3"><label class="form-label">Profile Picture (JPG/PNG/WEBP, max 3MB)</label><input type="file" name="profile_picture" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
          <button class="btn btn-primary fw-semibold"><i class="fas fa-save me-2"></i>Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>