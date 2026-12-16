<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];

$st = db()->prepare('SELECT * FROM lessor_payment_methods WHERE lessor_id=?');
$st->execute([$lid]);
$pm = $st->fetch() ?: [];

$errors = [];
if (is_post()) {
    verify_csrf();
    $gcashName = trim($_POST['gcash_name'] ?? '');
    $gcashNum = trim($_POST['gcash_number'] ?? '');
    $bankName = trim($_POST['bank_name'] ?? '');
    $bankAccName = trim($_POST['bank_account_name'] ?? '');
    $bankAccNum = trim($_POST['bank_account_number'] ?? '');
    if ($gcashNum === '' && $bankAccNum === '') $errors[] = 'Provide at least one payment method (GCash or Bank).';

    $gcashQr = null; $bankQr = null;
    if (!empty($_FILES['gcash_qr']['name'])) {
        $gcashQr = upload_image($_FILES['gcash_qr'], 'gcash');
        if ($_FILES['gcash_qr']['error'] === UPLOAD_ERR_OK && !$gcashQr) $errors[] = 'GCash QR must be JPG/PNG/WEBP, max 3MB.';
    }
    if (!empty($_FILES['bank_qr']['name'])) {
        $bankQr = upload_image($_FILES['bank_qr'], 'qr');
        if ($_FILES['bank_qr']['error'] === UPLOAD_ERR_OK && !$bankQr) $errors[] = 'Bank QR must be JPG/PNG/WEBP, max 3MB.';
    }

    if (!$errors) {
        db()->beginTransaction();
        if ($pm) {
            $sql = 'UPDATE lessor_payment_methods SET gcash_name=?,gcash_number=?,bank_name=?,bank_account_name=?,bank_account_number=?';
            $args = [$gcashName, $gcashNum, $bankName, $bankAccName, $bankAccNum];
            if ($gcashQr) { $sql .= ',gcash_qr=?'; $args[] = $gcashQr; }
            if ($bankQr) { $sql .= ',bank_qr=?'; $args[] = $bankQr; }
            $sql .= ' WHERE lessor_id=?';
            $args[] = $lid;
        } else {
            $cols = 'lessor_id,gcash_name,gcash_number,bank_name,bank_account_name,bank_account_number';
            $ph = '?,?,?,?,?,?';
            $args = [$lid, $gcashName, $gcashNum, $bankName, $bankAccName, $bankAccNum];
            if ($gcashQr) { $cols .= ',gcash_qr'; $ph .= ',?'; $args[] = $gcashQr; }
            if ($bankQr) { $cols .= ',bank_qr'; $ph .= ',?'; $args[] = $bankQr; }
            $sql = "INSERT INTO lessor_payment_methods ($cols) VALUES ($ph)";
        }
        db()->prepare($sql)->execute($args);
        db()->commit();
        log_activity('payment_settings', 'Lessor updated payment settings');
        flash_set('success', 'Payment settings saved.');
        redirect('lessor/payment-settings.php');
    }
    if ($gcashQr) delete_upload('gcash', $gcashQr);
    if ($bankQr) delete_upload('qr', $bankQr);
}

$active = 'payment-settings.php';
$pageTitle = 'Payment Settings';
$breadcrumbs = [['label' => 'Payment Settings']];
require __DIR__ . '/../includes/dash-start.php';
?>
<h4 class="fw-bold mb-3"><i class="fas fa-wallet me-2 text-warning"></i>Payment Settings</h4>
<?php if ($errors): ?><div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="alert alert-info small"><i class="fas fa-circle-info me-1"></i>This information is shown ONLY to customers renting from your shop.</div>

<form method="post" enctype="multipart/form-data" class="card border-0 shadow-sm">
  <?= csrf_field() ?>
  <div class="card-header bg-white fw-semibold"><i class="fas fa-mobile-screen me-2 text-primary"></i>GCash</div>
  <div class="card-body border-bottom">
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">GCash Name</label><input name="gcash_name" class="form-control" value="<?= e($pm['gcash_name'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">GCash Number</label><input name="gcash_number" class="form-control" value="<?= e($pm['gcash_number'] ?? '') ?>"></div>
      <div class="col-md-4">
        <label class="form-label">GCash QR (JPG/PNG/WEBP)</label>
        <input type="file" name="gcash_qr" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($pm['gcash_qr'])): ?><img src="<?= e(image_url($pm['gcash_qr'], 'gcash')) ?>" class="qr-img mt-2" alt=""><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="card-header bg-white fw-semibold"><i class="fas fa-building-columns me-2 text-success"></i>Bank Transfer</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">Bank Name</label><input name="bank_name" class="form-control" value="<?= e($pm['bank_name'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Account Name</label><input name="bank_account_name" class="form-control" value="<?= e($pm['bank_account_name'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Account Number</label><input name="bank_account_number" class="form-control" value="<?= e($pm['bank_account_number'] ?? '') ?>"></div>
      <div class="col-md-4">
        <label class="form-label">Bank QR (JPG/PNG/WEBP)</label>
        <input type="file" name="bank_qr" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($pm['bank_qr'])): ?><img src="<?= e(image_url($pm['bank_qr'], 'qr')) ?>" class="qr-img mt-2" alt=""><?php endif; ?>
      </div>
    </div>
    <div class="d-grid mt-3 gap-2">
      <button class="btn btn-primary fw-semibold"><i class="fas fa-save me-2"></i>Save Payment Settings</button>
    </div>
  </div>
</form>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>