<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];
$uid = (int)$_SESSION['user_id'];

$errors = [];
if (is_post()) {
    verify_csrf();
    $shopName = trim($_POST['shop_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $barangay = trim($_POST['barangay'] ?? '');
    $municipality = trim($_POST['municipality'] ?? '');
    $province = trim($_POST['province'] ?? default_province());
    $website = trim($_POST['official_website'] ?? '');
    $facebook = trim($_POST['facebook_url'] ?? '');
    if ($shopName === '') $errors[] = 'Shop name is required.';
    if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) $errors[] = 'Invalid website URL.';
    if ($facebook !== '' && !filter_var($facebook, FILTER_VALIDATE_URL)) $errors[] = 'Invalid Facebook URL.';

    $logo = null; $pic = null;
    if (!empty($_FILES['shop_logo']['name'])) {
        $logo = upload_image($_FILES['shop_logo'], 'lessors');
        if ($_FILES['shop_logo']['error'] === UPLOAD_ERR_OK && !$logo) $errors[] = 'Shop logo must be JPG/PNG/WEBP, max 3MB.';
    }
    if (!empty($_FILES['profile_picture']['name'])) {
        $pic = upload_image($_FILES['profile_picture'], 'lessors');
        if ($_FILES['profile_picture']['error'] === UPLOAD_ERR_OK && !$pic) $errors[] = 'Profile picture must be JPG/PNG/WEBP, max 3MB.';
    }

    $lat = is_numeric($_POST['latitude'] ?? '') ? $_POST['latitude'] : null;
    $lng = is_numeric($_POST['longitude'] ?? '') ? $_POST['longitude'] : null;

    if (!$errors) {
        db()->beginTransaction();
        $oldLogo = null; $oldPic = null;
        $st = db()->prepare('SELECT shop_logo, profile_picture FROM lessors WHERE id=?');
        $st->execute([$lid]);
        $o = $st->fetch();
        $oldLogo = $o['shop_logo']; $oldPic = $o['profile_picture'];
        $sql = 'UPDATE lessors SET shop_name=?,description=?,phone=?,address=?,barangay=?,municipality=?,province=?,latitude=?,longitude=?,official_website=?,facebook_url=?';
        $args = [$shopName, $desc, $phone, $address, $barangay, $municipality, $province, $lat, $lng, $website ?: null, $facebook ?: null];
        if ($logo) { $sql .= ',shop_logo=?'; $args[] = $logo; }
        if ($pic) { $sql .= ',profile_picture=?'; $args[] = $pic; }
        $sql .= ' WHERE id=?';
        $args[] = $lid;
        db()->prepare($sql)->execute($args);
        if ($logo && $oldLogo) delete_upload('lessors', $oldLogo);
        if ($pic && $oldPic) delete_upload('lessors', $oldPic);

        if (!empty($_POST['new_password'])) {
            if (strlen($_POST['new_password']) < 6) $errors[] = 'New password must be at least 6 characters.';
            elseif (($_POST['new_password'] ?? '') !== ($_POST['new_password2'] ?? '')) $errors[] = 'Passwords do not match.';
            else db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($_POST['new_password'], PASSWORD_BCRYPT), $uid]);
        }
        if (!$errors) {
            db()->commit();
            log_activity('profile_update', 'Lessor updated shop profile');
            flash_set('success', 'Shop profile updated.');
            redirect('lessor/settings.php');
        } else {
            db()->rollBack();
            if ($logo) delete_upload('lessors', $logo);
            if ($pic) delete_upload('lessors', $pic);
        }
    }
    if ($logo) delete_upload('lessors', $logo);
    if ($pic) delete_upload('lessors', $pic);
}

$st = db()->prepare('SELECT l.*, u.email, u.username FROM lessors l JOIN users u ON u.id=l.user_id WHERE l.id=?');
$st->execute([$lid]);
$me = $st->fetch();

$active = 'settings.php';
$pageTitle = 'Profile Settings';
$breadcrumbs = [['label' => 'Profile Settings']];
require __DIR__ . '/../includes/dash-start.php';
?>
<h4 class="fw-bold mb-3"><i class="fas fa-user-gear me-2 text-warning"></i>Shop Profile Settings</h4>
<?php if ($errors): ?><div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card border-0 shadow-sm">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-8 mb-3"><label class="form-label">Shop Name*</label><input name="shop_name" class="form-control" value="<?= e($me['shop_name']) ?>" required></div>
      <div class="col-md-4 mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($me['phone'] ?? '') ?>"></div>
      <div class="col-12 mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= e($me['description'] ?? '') ?></textarea></div>
      <div class="col-md-6 mb-3"><label class="form-label">Address</label><input name="address" class="form-control" value="<?= e($me['address'] ?? '') ?>"></div>
      <div class="col-md-2 mb-3"><label class="form-label">Barangay</label><input name="barangay" class="form-control" value="<?= e($me['barangay'] ?? '') ?>"></div>
      <div class="col-md-2 mb-3"><label class="form-label">Municipality</label><input name="municipality" class="form-control" value="<?= e($me['municipality'] ?? '') ?>"></div>
      <div class="col-md-2 mb-3"><label class="form-label">Province</label><input name="province" class="form-control" value="<?= e($me['province'] ?? default_province()) ?>"></div>
      <div class="col-md-4 mb-3"><label class="form-label">Latitude</label><input name="latitude" id="stLat" class="form-control" value="<?= e($me['latitude'] ?? '') ?>"></div>
      <div class="col-md-4 mb-3"><label class="form-label">Longitude</label><input name="longitude" id="stLng" class="form-control" value="<?= e($me['longitude'] ?? '') ?>"></div>
      <div class="col-md-4 mb-3"><label class="form-label">Official Website</label><input name="official_website" class="form-control" placeholder="https://" value="<?= e($me['official_website'] ?? '') ?>"></div>
      <div class="col-md-6 mb-3"><label class="form-label">Facebook URL</label><input name="facebook_url" class="form-control" placeholder="https://facebook.com/..." value="<?= e($me['facebook_url'] ?? '') ?>"></div>
      <div class="col-12 mb-3"><div id="stMap" class="map-box"></div></div>
      <div class="col-md-4 mb-3">
        <label class="form-label">Shop Logo</label>
        <input type="file" name="shop_logo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        <?php if ($me['shop_logo']): ?><img src="<?= e(image_url($me['shop_logo'], 'lessors')) ?>" class="profile-avatar mt-2" alt=""><br><small class="text-muted">Current logo</small><?php endif; ?>
      </div>
      <div class="col-md-4 mb-3">
        <label class="form-label">Owner Profile Picture</label>
        <input type="file" name="profile_picture" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        <?php if ($me['profile_picture']): ?><img src="<?= e(image_url($me['profile_picture'], 'lessors')) ?>" class="profile-avatar mt-2" alt=""><br><small class="text-muted">Current picture</small><?php endif; ?>
      </div>
      <div class="col-md-4 mb-3">
        <label class="form-label">Email</label>
        <input class="form-control" value="<?= e($me['email']) ?>" disabled>
      </div>
    </div>
    <hr>
    <h6 class="fw-bold text-uppercase text-warning">Change Password <span class="text-muted text-uppercase fw-normal">(optional)</span></h6>
    <div class="row g-3">
      <div class="col-md-6 mb-3"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control"></div>
      <div class="col-md-6 mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="new_password2" class="form-control"></div>
    </div>
    <button class="btn btn-primary fw-semibold"><i class="fas fa-save me-2"></i>Save Changes</button>
  </div>
</form>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (document.getElementById('stMap') && window.L) {
    const lat = parseFloat(document.getElementById('stLat').value) || 6.03;
    const lng = parseFloat(document.getElementById('stLng').value) || 121.0;
    const map = L.map('stMap').setView([lat, lng], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
    let mk;
    if (document.getElementById('stLat').value) mk = L.marker([lat, lng]).addTo(map);
    map.on('click', function (e) {
      document.getElementById('stLat').value = e.latlng.lat.toFixed(7);
      document.getElementById('stLng').value = e.latlng.lng.toFixed(7);
      if (mk) mk.setLatLng(e.latlng); else mk = L.marker(e.latlng).addTo(map);
    });
  }
});
</script>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>