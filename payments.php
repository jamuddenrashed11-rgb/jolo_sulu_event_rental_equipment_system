<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];

if (is_post()) {
    verify_csrf();
    $pid = (int)($_POST['payment_id'] ?? 0);
    // ownership check via join
    $st = db()->prepare('SELECT p.*, r.customer_id, r.total_amount, r.paid_amount FROM payments p JOIN rentals r ON r.id=p.rental_id WHERE p.id=? AND p.lessor_id=?');
    $st->execute([$pid, $lid]);
    $pay = $st->fetch();
    if (!$pay) { flash_set('danger', 'Payment not found.'); redirect('lessor/payments.php'); }

    $action = $_POST['verify_action'] ?? '';
    $notes = trim($_POST['verification_notes'] ?? '');
    if ($action === 'verify') {
        db()->beginTransaction();
        db()->prepare("UPDATE payments SET verification_status='Verified', verified_by=?, verification_date=NOW(), verification_notes=? WHERE id=?")->execute([(int)$_SESSION['user_id'], $notes, $pid]);
        // add to paid_amount
        $newPaid = (float)$pay['paid_amount'] + (float)$pay['amount'];
        $newPaid = min($newPaid, (float)$pay['total_amount']);
        $newBal = (float)$pay['total_amount'] - $newPaid;
        $payStatus = $newBal <= 0 ? 'Fully Paid' : 'Partial';
        if ($payStatus === 'Fully Paid' && $pay['verification_status'] !== 'Verified') {
            // first full payment
        }
        db()->prepare("UPDATE rentals SET paid_amount=?, balance=?, payment_status=? WHERE id=?")->execute([$newPaid, $newBal, $payStatus, $pay['rental_id']]);
        $cu = db()->prepare('SELECT user_id FROM customers WHERE id=?');
        $cu->execute([$pay['customer_id']]);
        notify((int)$cu->fetchColumn(), 'Payment Verified', 'Your payment of ' . money($pay['amount']) . ' was verified.', 'customer/payments.php');
        db()->commit();
        log_activity('payment_verify', "Lessor verified payment #$pid of " . money($pay['amount']));
        flash_set('success', 'Payment verified. Rental balance updated.');
    } elseif ($action === 'reject') {
        db()->prepare("UPDATE payments SET verification_status='Rejected', verification_notes=? WHERE id=?")->execute([$notes, $pid]);
        $cu = db()->prepare('SELECT user_id FROM customers WHERE id=?');
        $cu->execute([$pay['customer_id']]);
        notify((int)$cu->fetchColumn(), 'Payment Rejected', 'Your payment was rejected. Please contact the lessor.', 'customer/payments.php');
        log_activity('payment_reject', "Lessor rejected payment #$pid");
        flash_set('warning', 'Payment rejected.');
    }
    redirect('lessor/payments.php');
}

$filter = $_GET['status'] ?? '';
$sql = "SELECT p.*, c.first_name, c.last_name, r.event_name FROM payments p JOIN customers c ON c.id=p.customer_id JOIN rentals r ON r.id=p.rental_id WHERE p.lessor_id=?";
$params = [$lid];
if ($filter !== '') { $sql .= ' AND p.verification_status=?'; $params[] = $filter; }
$sql .= ' ORDER BY p.created_at DESC';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$collected = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE lessor_id=? AND verification_status='Verified'");
$collected->execute([$lid]);
$collected = (float)$collected->fetchColumn();

$active = 'payments.php';
$pageTitle = 'Payments';
$breadcrumbs = [['label' => 'Payments']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="fas fa-money-bill-wave me-2 text-warning"></i>Payments</h4>
  <div class="btn-group btn-group-sm">
    <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Verified' => 'Verified', 'Rejected' => 'Rejected'] as $k => $lbl): ?>
      <a class="btn btn-outline-secondary <?= $filter === $k ? 'active' : '' ?>" href="<?= url('lessor/payments.php' . ($k ? '?status=' . urlencode($k) : '')) ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
    <span class="btn bg-navy text-white">Verified total: <?= money($collected) ?></span>
  </div>
</div>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>#</th><th>Customer</th><th>Rental</th><th>Method</th><th>Amount</th><th>Reference</th><th>Proof</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No payments found.</td></tr><?php else: foreach ($rows as $p): ?>
        <tr>
          <td><?= $p['id'] ?></td>
          <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
          <td><a href="<?= url('lessor/rentals.php?id=' . $p['rental_id']) ?>">#<?= $p['rental_id'] ?></a></td>
          <td><?= e($p['payment_method']) ?></td>
          <td class="fw-semibold"><?= money($p['amount']) ?></td>
          <td class="small"><?= e($p['reference_number'] ?: '-') ?></td>
          <td>
            <?php if ($p['proof_image']): ?>
              <a href="<?= e(image_url($p['proof_image'], 'payments', url('assets/images/placeholder.png'))) ?>" target="_blank"><img src="<?= e(image_url($p['proof_image'], 'payments', url('assets/images/placeholder.png'))) ?>" class="rounded proof-thumb" alt=""></a>
            <?php else: ?>-<?php endif; ?>
          </td>
          <td><?= status_badge($p['verification_status']) ?></td>
          <td>
            <?php if ($p['verification_status'] === 'Pending'): ?>
              <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#verifyModal"
                data-id="<?= $p['id'] ?>" data-amt="<?= money($p['amount']) ?>" data-method="<?= e($p['payment_method']) ?>" data-ref="<?= e($p['reference_number']) ?>">Verify</button>
              <button class="btn btn-sm btn-outline-danger reject-btn" data-id="<?= $p['id'] ?>">Reject</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="verifyModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Verify Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="payment_id" id="vPayId">
          <input type="hidden" name="verify_action" value="verify">
          <p class="small text-muted mb-3" id="vPayInfo"></p>
          <label class="form-label">Notes (optional)</label>
          <textarea name="verification_notes" class="form-control" rows="2"></textarea>
          <div class="form-text">Verifying marks this payment as received and updates the rental balance automatically.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-success">Confirm Verify</button></div>
      </form>
    </div>
  </div>
</div>

<form method="post" id="rejectForm">
  <?= csrf_field() ?>
  <input type="hidden" name="payment_id" id="rjPayId">
  <input type="hidden" name="verify_action" value="reject">
  <input type="hidden" name="verification_notes" value="Rejected by lessor">
</form>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-bs-toggle="modal"][data-id]').forEach(b => {
    b.addEventListener('click', function () {
      document.getElementById('vPayId').value = this.dataset.id;
      document.getElementById('vPayInfo').textContent = this.dataset.method + ' ' + this.dataset.amt + ' — Ref: ' + (this.dataset.ref || '-');
    });
  });
  document.querySelectorAll('.reject-btn').forEach(b => {
    b.addEventListener('click', function () {
      if (confirm('Reject this payment?')) {
        document.getElementById('rjPayId').value = this.dataset.id;
        document.getElementById('rejectForm').submit();
      }
    });
  });
});
</script>