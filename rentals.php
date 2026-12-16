<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $rid = (int)($_POST['rental_id'] ?? 0);
    assert_lessor_owns_rental($rid);
    $st = db()->prepare('SELECT * FROM rentals WHERE id=?');
    $st->execute([$rid]);
    $rental = $st->fetch();
    if (!$rental) { flash_set('danger', 'Rental not found.'); redirect('lessor/rentals.php'); }

    $cu = db()->prepare('SELECT user_id FROM customers WHERE id=?');
    $cu->execute([$rental['customer_id']]);
    $cusUid = (int)$cu->fetchColumn();

    if ($action === 'approve') {
        if ($rental['rental_status'] !== 'Pending') {
            flash_set('warning', 'Only pending rentals can be approved.');
            redirect('lessor/rentals.php?id=' . $rid);
        }
        try {
            db()->beginTransaction();
            // re-verify availability atomically
            $items = db()->prepare('SELECT * FROM rental_items WHERE rental_id=?');
            $items->execute([$rid]);
            $items = $items->fetchAll();
            foreach ($items as $ri) {
                $lock = db()->prepare("SELECT quantity FROM equipment WHERE id=? AND status='active' FOR UPDATE");
                $lock->execute([$ri['equipment_id']]);
                $row = $lock->fetch();
                if (!$row) throw new RuntimeException('Equipment no longer available.');
                $booked = booked_quantity((int)$ri['equipment_id'], $rental['rental_date'], $rental['return_date'], $rid);
                if (((int)$row['quantity'] - $booked) < (int)$ri['quantity']) {
                    throw new RuntimeException('Cannot approve: insufficient availability for "' . $ri['equipment_name'] . '" (available ' . max(0, (int)$row['quantity'] - $booked) . ').');
                }
            }
            db()->prepare("UPDATE rentals SET rental_status='Approved' WHERE id=? AND lessor_id=?")->execute([$rid, $lid]);
            db()->commit();
            notify($cusUid, 'Rental Approved', 'Your rental #' . $rid . ' has been approved.', 'customer/rentals.php?id=' . $rid);
            log_activity('rental_approve', "Lessor approved rental #$rid");
            flash_set('success', 'Rental #' . $rid . ' approved.');
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            flash_set('danger', $ex->getMessage());
        }
    } elseif ($action === 'reject') {
        db()->prepare("UPDATE rentals SET rental_status='Rejected' WHERE id=? AND lessor_id=?")->execute([$rid, $lid]);
        notify($cusUid, 'Rental Rejected', 'Your rental #' . $rid . ' was rejected. Contact the lessor.', 'customer/rentals.php?id=' . $rid);
        log_activity('rental_reject', "Lessor rejected rental #$rid");
        flash_set('info', 'Rental #' . $rid . ' rejected.');
    } elseif ($action === 'reserve') {
        db()->prepare("UPDATE rentals SET rental_status='Reserved' WHERE id=? AND lessor_id=?")->execute([$rid, $lid]);
        notify($cusUid, 'Rental Reserved', 'Your rental #' . $rid . ' is reserved.', 'customer/rentals.php?id=' . $rid);
        flash_set('success', 'Rental #' . $rid . ' reserved.');
    } elseif ($action === 'on_rental') {
        db()->prepare("UPDATE rentals SET rental_status='On Rental', delivery_date=? WHERE id=? AND lessor_id=?")->execute([$_POST['delivery_date'] ?? $rental['rental_date'], $rid, $lid]);
        notify($cusUid, 'Rental Started', 'Your rental #' . $rid . ' is now ON RENTAL.', 'customer/rentals.php?id=' . $rid);
        flash_set('success', 'Rental marked as on rental.');
    } elseif ($action === 'returned') {
        db()->prepare("UPDATE rentals SET rental_status='Returned' WHERE id=? AND lessor_id=?")->execute([$rid, $lid]);
        notify($cusUid, 'Equipment Returned', 'Equipment for rental #' . $rid . ' has been returned.', 'customer/rentals.php?id=' . $rid);
        flash_set('info', 'Rental marked as returned.');
    } elseif ($action === 'complete') {
        db()->beginTransaction();
        db()->prepare("UPDATE rentals SET rental_status='Completed' WHERE id=? AND lessor_id=?")->execute([$rid, $lid]);
        $bal = db()->prepare('SELECT balance FROM rentals WHERE id=?');
        $bal->execute([$rid]);
        $balance = (float)$bal->fetchColumn();
        if ($balance <= 0) {
            db()->prepare("UPDATE rentals SET payment_status='Fully Paid', paid_amount=total_amount WHERE id=?")->execute([$rid]);
        } elseif ($balance > 0) {
            db()->prepare("UPDATE rentals SET payment_status='Partial' WHERE id=? AND payment_status='Unpaid'")->execute([$rid]);
        }
        db()->commit();
        notify($cusUid, 'Rental Completed', 'Your rental #' . $rid . ' is completed. Please leave a review.', 'customer/rentals.php?id=' . $rid);
        log_activity('rental_complete', "Lessor completed rental #$rid");
        flash_set('success', 'Rental completed.');
    } elseif ($action === 'cancel') {
        db()->prepare("UPDATE rentals SET rental_status='Cancelled' WHERE id=? AND lessor_id=?")->execute([$rid, $lid]);
        // free up payment records? keep history
        notify($cusUid, 'Rental Cancelled', 'Your rental #' . $rid . ' was cancelled by the lessor.', 'customer/rentals.php?id=' . $rid);
        flash_set('warning', 'Rental cancelled.');
    }
    redirect('lessor/rentals.php?id=' . $rid);
}

$sel = (int)($_GET['id'] ?? 0);
$detail = null;
if ($sel) {
    assert_lessor_owns_rental($sel);
    $st = db()->prepare('SELECT r.*, c.first_name, c.middle_name, c.last_name, c.phone, c.profile_picture FROM rentals r JOIN customers c ON c.id=r.customer_id WHERE r.id=?');
    $st->execute([$sel]);
    $detail = $st->fetch();
}

$filter = $_GET['status'] ?? '';
$sql = 'SELECT r.*, c.first_name, c.last_name FROM rentals r JOIN customers c ON c.id=r.customer_id WHERE r.lessor_id=?';
$params = [$lid];
if ($filter !== '') { $sql .= ' AND r.rental_status=?'; $params[] = $filter; }
$sql .= ' ORDER BY r.created_at DESC';
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$active = 'rentals.php';
$pageTitle = 'Rentals';
$breadcrumbs = [['label' => 'Rentals']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h4 class="fw-bold mb-0"><i class="fas fa-receipt me-2 text-warning"></i>Rentals</h4>
  <div class="btn-group btn-group-sm">
    <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Approved' => 'Approved', 'On Rental' => 'On Rental', 'Completed' => 'Completed', 'Cancelled' => 'Cancelled'] as $k => $lbl): ?>
      <a class="btn btn-outline-secondary <?= $filter === $k ? 'active' : '' ?>" href="<?= url('lessor/rentals.php' . ($k ? '?status=' . urlencode($k) : '')) ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
  </div>
</div>

<?php if ($detail): ?>
<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span class="fw-bold">Rental #<?= $detail['id'] ?> — <?= e($detail['event_name'] ?: '-') ?></span>
    <span><?= status_badge($detail['rental_status']) ?> <?= status_badge($detail['payment_status']) ?></span>
  </div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-5">
        <table class="table table-sm">
          <tr><th style="width:150px">Customer</th><td>
            <img src="<?= e(image_url($detail['profile_picture'], 'customers', url('assets/images/avatar.png')) ) ?>" class="rounded-circle me-1" width="26" height="26" alt="">
            <?= e($detail['first_name'] . ' ' . $detail['last_name']) ?>
          </td></tr>
          <tr><th>Contact</th><td><?= e($detail['contact_person']) ?> · <?= e($detail['contact_number']) ?></td></tr>
          <tr><th>Event type</th><td><?= e($detail['event_type']) ?></td></tr>
          <tr><th>Rental period</th><td><?= e(date('M j, Y', strtotime($detail['rental_date']))) ?> → <?= e(date('M j, Y', strtotime($detail['return_date']))) ?></td></tr>
          <tr><th>Delivery</th><td><?= e($detail['delivery_address']) ?></td></tr>
          <?php if ($detail['special_instructions']): ?><tr><th>Instructions</th><td><?= e($detail['special_instructions']) ?></td></tr><?php endif; ?>
        </table>
      </div>
      <div class="col-md-4">
        <table class="table table-sm">
          <tr><th>Subtotal</th><td class="text-end"><?= money($detail['subtotal']) ?></td></tr>
          <tr><th>Delivery</th><td class="text-end"><?= money($detail['delivery_fee']) ?></td></tr>
          <tr><th>Deposit</th><td class="text-end"><?= money($detail['deposit']) ?></td></tr>
          <tr class="table-light fw-bold"><th>Total</th><td class="text-end"><?= money($detail['total_amount']) ?></td></tr>
          <tr><th>Paid</th><td class="text-end"><?= money($detail['paid_amount']) ?></td></tr>
          <tr><th>Balance</th><td class="text-end text-danger"><?= money($detail['balance']) ?></td></tr>
        </table>
      </div>
      <div class="col-md-3 d-flex flex-column gap-2">
        <?php if (in_array($detail['rental_status'], ['Pending'], true)): ?>
          <form method="post" onsubmit="return confirm('Approve this rental? Availability will be re-checked.')"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="rental_id" value="<?= $sel ?>"><button class="btn btn-success w-100">Approve</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="rental_id" value="<?= $sel ?>"><button class="btn btn-outline-danger w-100">Reject</button></form>
        <?php elseif ($detail['rental_status'] === 'Approved'): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reserve"><input type="hidden" name="rental_id" value="<?= $sel ?>"><button class="btn btn-outline-primary w-100">Mark Reserved</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="on_rental"><input type="hidden" name="rental_id" value="<?= $sel ?>"><input type="hidden" name="delivery_date" value="<?= e($detail['delivery_date'] ?? $detail['rental_date']) ?>"><button class="btn btn-primary w-100">Start Rental</button></form>
        <?php elseif ($detail['rental_status'] === 'On Rental'): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="returned"><input type="hidden" name="rental_id" value="<?= $sel ?>"><button class="btn btn-warning w-100">Mark Returned</button></form>
        <?php elseif ($detail['rental_status'] === 'Returned'): ?>
          <form method="post" onsubmit="return confirm('Complete this rental? Customer can then review.')"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="rental_id" value="<?= $sel ?>"><button class="btn btn-success w-100">Complete</button></form>
        <?php endif; ?>
        <?php if (in_array($detail['rental_status'], ['Pending', 'Approved', 'Reserved'], true)): ?>
          <form method="post" onsubmit="return confirm('Cancel this rental?')"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="rental_id" value="<?= $sel ?>"><button class="btn btn-outline-danger w-100 btn-sm">Cancel Rental</button></form>
        <?php endif; ?>
        <?php if ($detail['latitude'] && $detail['longitude']): ?><div id="rentalMap" class="map-box" data-lat="<?= e($detail['latitude']) ?>" data-lng="<?= e($detail['longitude']) ?>" data-label="Delivery"></div><?php endif; ?>
      </div>
    </div>
    <h6 class="fw-bold text-uppercase text-warning mt-3">Items</h6>
    <div class="table-responsive">
      <table class="table table-sm">
        <thead class="table-light"><tr><th>Item</th><th>Qty</th><th>Price</th><th>Days</th><th class="text-end">Subtotal</th></tr></thead>
        <tbody>
        <?php $st = db()->prepare('SELECT * FROM rental_items WHERE rental_id=?'); $st->execute([$sel]); foreach ($st->fetchAll() as $ri): ?>
          <tr><td><?= e($ri['equipment_name']) ?></td><td><?= (int)$ri['quantity'] ?></td><td><?= money($ri['price']) ?></td><td><?= (int)$ri['days'] ?></td><td class="text-end"><?= money($ri['subtotal']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <a href="<?= url('lessor/rentals.php') ?>" class="small">&larr; Back</a>
  </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>#</th><th>Customer</th><th>Event</th><th>Dates</th><th>Total</th><th>Paid</th><th>Rental</th><th>Payment</th><th></th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No rentals found.</td></tr><?php else: foreach ($rows as $r): ?>
        <tr>
          <td>#<?= $r['id'] ?></td>
          <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
          <td><?= e($r['event_name'] ?: '-') ?></td>
          <td class="small"><?= e(date('M j', strtotime($r['rental_date']))) ?> → <?= e(date('M j Y', strtotime($r['return_date']))) ?></td>
          <td class="fw-semibold"><?= money($r['total_amount']) ?></td>
          <td><?= money($r['paid_amount']) ?></td>
          <td><?= status_badge($r['rental_status']) ?></td>
          <td><?= status_badge($r['payment_status']) ?></td>
          <td><a href="<?= url('lessor/rentals.php?id=' . $r['id']) ?>" class="btn btn-sm btn-outline-primary">Manage</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>