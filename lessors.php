<?php
require_once __DIR__ . '/../config/config.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $lid = (int)($_POST['lessor_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $st = db()->prepare('SELECT l.*, u.id uid FROM lessors l JOIN users u ON u.id=l.user_id WHERE l.id=?');
    $st->execute([$lid]);
    $lessor = $st->fetch();
    if (!$lessor) { flash_set('danger', 'Lessor not found.'); redirect('admin/lessors.php'); }

    if ($action === 'approve') {
        db()->prepare("UPDATE lessors SET status='approved', rejection_reason=NULL WHERE id=?")->execute([$lid]);
        db()->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$lessor['uid']]);
        notify((int)$lessor['uid'], 'Shop Approved', 'Congratulations! Your shop is now live.', 'lessor/dashboard.php');
        log_activity('lessor_approve', "Admin approved lessor {$lessor['shop_name']}");
        flash_set('success', "Lessor '{$lessor['shop_name']}' approved!");
    } elseif ($action === 'reject') {
        $reason = trim($_POST['rejection_reason'] ?? 'Application rejected.');
        db()->prepare("UPDATE lessors SET status='rejected', rejection_reason=? WHERE id=?")->execute([$reason, $lid]);
        db()->prepare("UPDATE users SET status='inactive' WHERE id=?")->execute([$lessor['uid']]);
        notify((int)$lessor['uid'], 'Shop Application Rejected', $reason, '');
        log_activity('lessor_reject', "Admin rejected lessor {$lessor['shop_name']}");
        flash_set('info', "Lessor '{$lessor['shop_name']}' rejected.");
    } elseif ($action === 'suspend') {
        db()->prepare("UPDATE lessors SET status='suspended' WHERE id=?")->execute([$lid]);
        db()->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$lessor['uid']]);
        notify((int)$lessor['uid'], 'Shop Suspended', 'Your shop has been suspended by the administrator.', '');
        log_activity('lessor_suspend', "Admin suspended lessor {$lessor['shop_name']}");
        flash_set('warning', "Lessor '{$lessor['shop_name']}' suspended.");
    } elseif ($action === 'activate') {
        db()->prepare("UPDATE lessors SET status='approved' WHERE id=?")->execute([$lid]);
        db()->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$lessor['uid']]);
        notify((int)$lessor['uid'], 'Shop Activated', 'Your shop has been reactivated.', 'lessor/dashboard.php');
        log_activity('lessor_activate', "Admin activated lessor {$lessor['shop_name']}");
        flash_set('success', "Lessor '{$lessor['shop_name']}' activated.");
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM lessors WHERE id=?')->execute([$lid]);
        log_activity('lessor_delete', "Admin deleted lessor #$lid");
        flash_set('info', 'Lessor deleted.');
    }
    redirect('admin/lessors.php');
}

$filter = $_GET['status'] ?? '';
$sql = 'SELECT l.*, u.username, u.email, u.status user_status FROM lessors l JOIN users u ON u.id=l.user_id';
$params = [];
if ($filter !== '') { $sql .= ' WHERE l.status=?'; $params[] = $filter; }
$sql .= ' ORDER BY l.created_at DESC';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$active = 'lessors.php';
$pageTitle = 'Manage Lessors';
$breadcrumbs = [['label' => 'Manage Lessors']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="fas fa-store me-2 text-warning"></i>Lessors</h4>
  <div class="btn-group btn-group-sm">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'suspended' => 'Suspended', 'rejected' => 'Rejected'] as $k => $lbl): ?>
      <a class="btn btn-outline-secondary <?= $filter === $k ? 'active' : '' ?>" href="<?= url('admin/lessors.php' . ($k ? '?status=' . $k : '')) ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
  </div>
</div>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>Shop</th><th>Owner</th><th>Contact</th><th>Location</th><th>Products</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No lessors found.</td></tr><?php else: foreach ($rows as $l): ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <img src="<?= e(image_url($l['shop_logo'], 'lessors', url('assets/images/shop.png')) ) ?>" class="rounded-circle" width="42" height="42" alt="">
              <div>
                <div class="fw-semibold"><?= e($l['shop_name']) ?></div>
                <div class="small text-muted">@<?= e($l['username']) ?></div>
              </div>
            </div>
          </td>
          <td><?= e($l['owner_first_name'] . ' ' . $l['owner_last_name']) ?></td>
          <td class="small"><?= e($l['email']) ?><div class="text-muted"><?= e($l['phone'] ?? '') ?></div></td>
          <td class="small"><?= e(trim(($l['barangay'] ?? '') . ', ' . ($l['municipality'] ?? '') . ', ' . ($l['province'] ?? ''), ' ,')) ?> </td>
          <td>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#lessorModal"
              data-shop="<?= e($l['shop_name']) ?>" data-owner="<?= e($l['owner_first_name'] . ' ' . $l['owner_last_name']) ?>"
              data-desc="<?= e($l['description'] ?? '') ?>" data-phone="<?= e($l['phone'] ?? '') ?>"
              data-addr="<?= e(trim(($l['address'] ?? '') . ' ' . ($l['barangay'] ?? '') . ', ' . ($l['municipality'] ?? '') . ', ' . ($l['province'] ?? ''), ' ,')) ?>"
              data-website="<?= e($l['official_website'] ?? '') ?>" data-status="<?= e($l['status']) ?>"
              data-id="<?= $l['id'] ?>">Review</button>
          </td>
          <td><span class="badge bg-<?= $l['status'] === 'approved' ? 'success' : ($l['status'] === 'pending' ? 'warning' : ($l['status'] === 'suspended' ? 'danger' : 'secondary')) ?>"><?= e($l['status']) ?></span></td>
          <td class="text-end d-flex gap-1 flex-wrap justify-content-end">
            <?php if ($l['status'] === 'pending'): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="lessor_id" value="<?= $l['id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-success" onclick="return confirm('Approve this lessor?')">Approve</button></form>
              <button class="btn btn-sm btn-outline-danger reject-l" data-id="<?= $l['id'] ?>">Reject</button>
            <?php elseif ($l['status'] === 'approved'): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="lessor_id" value="<?= $l['id'] ?>"><input type="hidden" name="action" value="suspend"><button class="btn btn-sm btn-warning" onclick="return confirm('Suspend this shop?')">Suspend</button></form>
            <?php elseif ($l['status'] === 'suspended'): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="lessor_id" value="<?= $l['id'] ?>"><input type="hidden" name="action" value="activate"><button class="btn btn-sm btn-success">Activate</button></form>
            <?php elseif ($l['status'] === 'rejected'): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="lessor_id" value="<?= $l['id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn btn-sm btn-success">Approve</button></form>
            <?php endif; ?>
            <form method="post" onsubmit="return confirm('Delete lessor permanently?')"><?= csrf_field() ?><input type="hidden" name="lessor_id" value="<?= $l['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="lessorModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Lessor Review</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body" id="lessorModalBody"></div>
    <div class="modal-footer">
      <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      <form method="post" id="approveForm"><?= csrf_field() ?><input type="hidden" name="lessor_id" id="appLid"><input type="hidden" name="action" value="approve"><button class="btn btn-success">Approve</button></form>
    </div>
  </div></div>
</div>

<form method="post" id="rejectForm"><?= csrf_field() ?><input type="hidden" name="lessor_id" id="rejLid"><input type="hidden" name="action" value="reject"><input type="text" name="rejection_reason" id="rejReason" placeholder="Reason"></form>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-bs-toggle="modal"][data-shop]').forEach(b => {
    b.addEventListener('click', function () {
      document.getElementById('appLid').value = this.dataset.id;
      document.getElementById('lessorModalBody').innerHTML =
        '<h6>' + this.dataset.shop + '</h6>' +
        '<p class="small">Owner: <strong>' + this.dataset.owner + '</strong> · Phone: ' + this.dataset.phone + '</p>' +
        '<p class="small">Address: ' + this.dataset.addr + '</p>' +
        '<p class="small">Website: ' + (this.dataset.website || '-') + '</p>' +
        '<p class="small">Status: <strong>' + this.dataset.status + '</strong></p>' +
        '<hr><p class="small">' + this.dataset.desc + '</p>';
    });
  });
  document.querySelectorAll('.reject-l').forEach(b => {
    b.addEventListener('click', function () {
      const reason = prompt('Rejection reason:', 'Application does not meet requirements.');
      if (reason !== null) {
        document.getElementById('rejLid').value = this.dataset.id;
        document.getElementById('rejReason').value = reason;
        document.getElementById('rejectForm').submit();
      }
    });
  });
});
</script>