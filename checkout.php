<?php
require_once __DIR__ . '/../config/config.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];

$lessorFilter = isset($_GET['lessor']) ? (int)$_GET['lessor'] : 0;

// Load cart items (optionally for one lessor)
$sql = "SELECT ci.*, e.name, e.price, e.price_unit, e.main_image, e.quantity total_qty, e.lessor_id, l.shop_name
  FROM cart_items ci JOIN equipment e ON e.id=ci.equipment_id JOIN lessors l ON l.id=e.lessor_id
  WHERE ci.customer_id=? AND e.status='active'";
$params = [$cid];
if ($lessorFilter > 0) { $sql .= ' AND e.lessor_id = ?'; $params[] = $lessorFilter; }
$sql .= ' ORDER BY e.lessor_id, ci.created_at';
$st = db()->prepare($sql);
$st->execute($params);
$items = $st->fetchAll();

if (!$items) {
    flash_set('warning', 'Your cart is empty.');
    redirect('customer/cart.php');
}

$lessorIds = array_unique(array_column($items, 'lessor_id'));
if (count($lessorIds) === 1 && $lessorFilter === 0) {
    $lessorFilter = (int)$lessorIds[0];
    redirect('customer/checkout.php?lessor=' . $lessorFilter);
}
if ($lessorFilter > 0 && !in_array($lessorFilter, $lessorIds, true)) {
    flash_set('warning', 'No cart items for that shop.');
    redirect('customer/checkout.php');
}
if ($lessorFilter === 0) {
    // multiple lessors: pick first group for this step, show chooser
    $lessorFilter = (int)$lessorIds[0];
}
$items = array_values(array_filter($items, fn($i) => (int)$i['lessor_id'] === $lessorFilter));

// lessor + payment info for THIS lessor only
$ls = db()->prepare("SELECT * FROM lessors WHERE id=? AND status='approved'");
$ls->execute([$lessorFilter]);
$lessor = $ls->fetch();
if (!$lessor) { flash_set('danger', 'Shop not available.'); redirect('customer/cart.php'); }

$pm = db()->prepare('SELECT * FROM lessor_payment_methods WHERE lessor_id=?');
$pm->execute([$lessorFilter]);
$pm = $pm->fetch() ?: [];

$cust = db()->prepare('SELECT * FROM customers WHERE id=?');
$cust->execute([$cid]);
$cust = $cust->fetch();

$deliveryFee = (float)get_setting('delivery_fee_default', '150');
$depositPct = (float)get_setting('deposit_percent', '20');

$subtotal = 0;
foreach ($items as $it) {
    $days = rental_days($it['rental_date'], $it['return_date']);
    $subtotal += (float)$it['price'] * (int)$it['quantity'] * $days;
}
$discount = 0;
$total = max(0, $subtotal + $deliveryFee - $discount);
$deposit = round($total * $depositPct / 100, 2);

$errors = [];
if (is_post()) {
    verify_csrf();
    $eventName = trim($_POST['event_name'] ?? '');
    $eventType = $_POST['event_type'] ?? 'Other';
    $rentalDate = $_POST['rental_date'] ?? '';
    $returnDate = $_POST['return_date'] ?? '';
    $deliveryAddr = trim($_POST['delivery_address'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $contactNumber = trim($_POST['contact_number'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'GCash';
    $refNo = trim($_POST['reference_number'] ?? '');
    $lat = is_numeric($_POST['latitude'] ?? '') ? $_POST['latitude'] : null;
    $lng = is_numeric($_POST['longitude'] ?? '') ? $_POST['longitude'] : null;

    if ($eventName === '') $errors[] = 'Event name is required.';
    if (!$rentalDate || !$returnDate || $returnDate < $rentalDate) $errors[] = 'Invalid rental dates.';
    if ($deliveryAddr === '') $errors[] = 'Delivery address is required.';
    if ($contactPerson === '' || $contactNumber === '') $errors[] = 'Contact person and number are required.';
    if (!in_array($paymentMethod, ['Cash', 'GCash', 'Bank Transfer'], true)) $errors[] = 'Invalid payment method.';
    if (($paymentMethod === 'GCash' || $paymentMethod === 'Bank Transfer') && $refNo === '') $errors[] = 'Reference number is required for online payments.';

    // recalc totals server-side
    $subtotal = 0;
    foreach ($items as $it) {
        if ($rentalDate && $returnDate && $returnDate >= $rentalDate) {
            $days = rental_days($rentalDate, $returnDate);
            $subtotal += (float)$it['price'] * (int)$it['quantity'] * $days;
        }
    }
    $total = max(0, $subtotal + $deliveryFee);
    $deposit = round($total * $depositPct / 100, 2);

    $proofName = null;
    if (!empty($_FILES['payment_proof']['name'])) {
        $proofName = upload_image($_FILES['payment_proof'], 'payments');
        if ($_FILES['payment_proof']['error'] === UPLOAD_ERR_OK && !$proofName) {
            $errors[] = 'Payment proof must be JPG/PNG/WEBP and max 3MB.';
        }
    }
    if ($paymentMethod !== 'Cash' && !$proofName) $errors[] = 'Upload payment proof screenshot.';

    if (!$errors) {
        try {
            db()->beginTransaction();
            // Lock equipment rows and verify availability inside transaction
            foreach ($items as $it) {
                $eqId = (int)$it['equipment_id'];
                $qty = (int)$it['quantity'];
                $lock = db()->prepare('SELECT quantity FROM equipment WHERE id=? AND status=\'active\' FOR UPDATE');
                $lock->execute([$eqId]);
                $row = $lock->fetch();
                if (!$row) throw new RuntimeException('Equipment unavailable: ' . $it['name']);
                $booked = booked_quantity($eqId, $rentalDate, $returnDate);
                if (((int)$row['quantity'] - $booked) < $qty) {
                    throw new RuntimeException('Insufficient availability for "' . $it['name'] . '" on selected dates. Available: ' . max(0, (int)$row['quantity'] - $booked));
                }
            }

            $stR = db()->prepare("INSERT INTO rentals (customer_id,lessor_id,event_name,event_type,rental_date,return_date,delivery_date,event_location,delivery_address,latitude,longitude,contact_person,contact_number,special_instructions,subtotal,delivery_fee,discount,deposit,total_amount,paid_amount,balance,rental_status,payment_status)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,?,'Pending','Pending')");
            $stR->execute([
                $cid, $lessorFilter, $eventName, $eventType, $rentalDate, $returnDate, $rentalDate,
                trim($_POST['event_location'] ?? ''), $deliveryAddr, $lat, $lng, $contactPerson, $contactNumber,
                trim($_POST['special_instructions'] ?? ''),
                $subtotal, $deliveryFee, 0, $deposit, $total, $total,
            ]);
            $rentalId = (int)db()->lastInsertId();

            $stRI = db()->prepare('INSERT INTO rental_items (rental_id,equipment_id,equipment_name,quantity,price,price_unit,days,subtotal) VALUES (?,?,?,?,?,?,?,?)');
            foreach ($items as $it) {
                $days = rental_days($rentalDate, $returnDate);
                $line = (float)$it['price'] * (int)$it['quantity'] * $days;
                $stRI->execute([$rentalId, $it['equipment_id'], $it['name'], $it['quantity'], $it['price'], $it['price_unit'], $days, $line]);
            }

            $paid = $paymentMethod === 'Cash' ? 0 : min($total, max($deposit, 0));
            if ($paymentMethod === 'Cash') { $paid = 0; }
            $stP = db()->prepare("INSERT INTO payments (rental_id,customer_id,lessor_id,amount,payment_method,reference_number,proof_image,verification_status)
                VALUES (?,?,?,?,?,?,?,'Pending')");
            $stP->execute([$rentalId, $cid, $lessorFilter, $paymentMethod === 'Cash' ? 0 : $total, $paymentMethod, $refNo, $proofName]);
            $paymentId = (int)db()->lastInsertId();
            if ($proofName) {
                db()->prepare('INSERT INTO payment_proofs (payment_id,file) VALUES (?,?)')->execute([$paymentId, $proofName]);
            }
            if ($paymentMethod === 'Cash') {
                db()->prepare("UPDATE rentals SET payment_status='Unpaid' WHERE id=?")->execute([$rentalId]);
            }

            // notify lessor user
            $luid = db()->prepare('SELECT user_id FROM lessors WHERE id=?');
            $luid->execute([$lessorFilter]);
            $luid = (int)$luid->fetchColumn();
            notify($luid, 'New Rental Request', 'Rental #' . $rentalId . ' from ' . customer_full_name($cid), 'lessor/rentals.php?id=' . $rentalId);
            // customer confirmation
            notify((int)$_SESSION['user_id'], 'Rental Submitted', 'Your rental #' . $rentalId . ' was submitted for approval.', 'customer/rentals.php?id=' . $rentalId);
            // admins
            foreach (db()->query("SELECT id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN) as $aid) {
                notify((int)$aid, 'New Rental', 'Rental #' . $rentalId . ' submitted (awaiting lessor approval).', 'admin/rentals.php');
            }

            // remove checked-out items from cart
            foreach ($items as $it) {
                db()->prepare('DELETE FROM cart_items WHERE id=? AND customer_id=?')->execute([$it['id'], $cid]);
            }

            log_activity('rental_create', 'Rental #' . $rentalId . ' created by customer #' . $cid);
            db()->commit();
            flash_set('success', 'Rental request submitted successfully! Awaiting lessor approval.');
            redirect('customer/rentals.php?id=' . $rentalId);
        } catch (Throwable $ex) {
            db()->rollBack();
            $errors[] = $ex->getMessage();
        }
    }
}

$remainingGroups = [];
foreach ($lessorIds as $lid) {
    if ($lid !== $lessorFilter) $remainingGroups[] = $lid;
}

$pageTitle = 'Checkout';
$active = 'cart.php';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/navbar.php';
?>
<div class="container mt-4 mb-5">
  <h4 class="fw-bold mb-1"><i class="fas fa-credit-card me-2 text-warning"></i>Checkout — <?= e($lessor['shop_name']) ?></h4>
  <p class="small text-muted">Each lessor is checked out separately so payment details always belong to the correct shop.</p>

  <?php if ($remainingGroups): ?>
    <div class="alert alert-info small py-2">
      <i class="fas fa-circle-info me-1"></i>
      Other shops in your cart: <?php foreach ($remainingGroups as $rg): ?>
        <a href="<?= url('customer/checkout.php?lessor=' . $rg) ?>" class="badge bg-primary text-decoration-none"><?= e(lessor_shop_name($rg)) ?></a>
      <?php endforeach; ?>
      — submit one checkout per shop.
    </div>
  <?php endif; ?>

  <?php if ($errors): ?><div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <form method="post" enctype="multipart/form-data" id="checkoutForm" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="latitude" id="ckLat" value="<?= e($cust['latitude'] ?? '') ?>">
    <input type="hidden" name="longitude" id="ckLng" value="">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white fw-semibold">1. Equipment (<?= count($items) ?>)</div>
          <div class="card-body p-0">
            <table class="table mb-0 align-middle">
              <thead class="table-light"><tr><th>Item</th><th>Dates</th><th>Qty</th><th class="text-end">Subtotal</th></tr></thead>
              <tbody>
              <?php foreach ($items as $it):
                $days = rental_days($_POST['rental_date'] ?? $it['rental_date'], $_POST['return_date'] ?? $it['return_date']);
                $line = (float)$it['price'] * (int)$it['quantity'] * $days; ?>
                <tr>
                  <td><div class="d-flex gap-2 align-items-center"><img src="<?= e(image_url($it['main_image'], 'products')) ?>" class="rounded cart-thumb" alt=""><?= e($it['name']) ?></div></td>
                  <td class="small"><?= e($it['rental_date']) ?> → <?= e($it['return_date']) ?></td>
                  <td><?= (int)$it['quantity'] ?></td>
                  <td class="text-end fw-semibold"><?= money($line) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white fw-semibold">2. Event Information</div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label">Event Name*</label><input name="event_name" class="form-control" value="<?= e($_POST['event_name'] ?? '') ?>" required></div>
              <div class="col-md-6">
                <label class="form-label">Event Type*</label>
                <select name="event_type" class="form-select" required>
                  <?php foreach (['Wedding','Birthday','Graduation','Seminar','Conference','Barangay Event','School Event','Corporate Event','Religious Event','Other'] as $et): ?>
                    <option <?= ($_POST['event_type'] ?? '') === $et ? 'selected' : '' ?>><?= e($et) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6"><label class="form-label">Rental Date*</label><input type="date" name="rental_date" id="ckRentalDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['rental_date'] ?? $items[0]['rental_date']) ?>" required></div>
              <div class="col-md-6"><label class="form-label">Return Date*</label><input type="date" name="return_date" id="ckReturnDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['return_date'] ?? $items[0]['return_date']) ?>" required></div>
              <div class="col-md-6"><label class="form-label">Contact Person*</label><input name="contact_person" class="form-control" value="<?= e($_POST['contact_person'] ?? trim($cust['first_name'] . ' ' . $cust['last_name'])) ?>" required></div>
              <div class="col-md-6"><label class="form-label">Contact Number*</label><input name="contact_number" class="form-control" value="<?= e($_POST['contact_number'] ?? ($cust['phone'] ?? '')) ?>" required></div>
              <div class="col-12"><label class="form-label">Special Instructions</label><textarea name="special_instructions" class="form-control" rows="2"><?= e($_POST['special_instructions'] ?? '') ?></textarea></div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white fw-semibold">3. Delivery Information</div>
          <div class="card-body">
            <div class="mb-3"><label class="form-label">Delivery Address*</label><input name="delivery_address" id="ckAddr" class="form-control" value="<?= e($_POST['delivery_address'] ?? trim(($cust['address'] ?? '') . ' ' . ($cust['barangay'] ?? '') . ', ' . ($cust['municipality'] ?? ''))) ?>" required></div>
            <div class="row g-2 mb-2">
              <div class="col-md-4"><label class="form-label small">Barangay</label><input name="event_location" class="form-control" value="<?= e($_POST['event_location'] ?? ($cust['barangay'] ?? '')) ?>"></div>
            </div>
            <label class="form-label small fw-semibold">Select delivery location on map (click to drop pin)</label>
            <div id="checkoutMap" class="map-box"></div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white fw-semibold">4. Payment Method</div>
          <div class="card-body">
            <div class="d-flex gap-2 flex-wrap mb-3">
              <?php foreach (['GCash', 'Bank Transfer', 'Cash'] as $m): ?>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="payment_method" value="<?= e($m) ?>" id="pm_<?= md5($m) ?>" <?= ($_POST['payment_method'] ?? 'GCash') === $m ? 'checked' : '' ?>>
                  <label class="form-check-label" for="pm_<?= md5($m) ?>"><?= e($m) ?></label>
                </div>
              <?php endforeach; ?>
            </div>

            <div id="gcashBox" class="pay-box">
              <div class="small fw-semibold mb-1"><i class="fas fa-mobile-screen me-1"></i>GCash — <?= e($lessor['shop_name']) ?></div>
              <div class="small">Name: <strong><?= e($pm['gcash_name'] ?? 'N/A') ?></strong></div>
              <div class="small">Number: <strong><?= e($pm['gcash_number'] ?? 'N/A') ?></strong></div>
              <?php if (!empty($pm['gcash_qr'])): ?>
                <img src="<?= e(image_url($pm['gcash_qr'], 'gcash')) ?>" class="qr-img mt-2" alt="GCash QR">
              <?php else: ?>
                <div class="text-muted small mt-1">(No QR uploaded — send to number above)</div>
              <?php endif; ?>
            </div>
            <div id="bankBox" class="pay-box d-none">
              <div class="small fw-semibold mb-1"><i class="fas fa-building-columns me-1"></i>Bank Transfer — <?= e($lessor['shop_name']) ?></div>
              <div class="small">Bank: <strong><?= e($pm['bank_name'] ?? 'N/A') ?></strong></div>
              <div class="small">Account Name: <strong><?= e($pm['bank_account_name'] ?? 'N/A') ?></strong></div>
              <div class="small">Account Number: <strong><?= e($pm['bank_account_number'] ?? 'N/A') ?></strong></div>
              <?php if (!empty($pm['bank_qr'])): ?>
                <img src="<?= e(image_url($pm['bank_qr'], 'qr')) ?>" class="qr-img mt-2" alt="Bank QR">
              <?php endif; ?>
            </div>
            <div id="cashBox" class="pay-box d-none small">Pay in cash upon delivery/pickup. Balance collected by the lessor.</div>

            <hr>
            <div class="mb-3"><label class="form-label">Reference Number</label><input name="reference_number" class="form-control" value="<?= e($_POST['reference_number'] ?? '') ?>" placeholder="e.g. GC123456789"></div>
            <div class="mb-3">
              <label class="form-label">Payment Proof (JPG/PNG/WEBP, max 3MB)</label>
              <input type="file" name="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">Order Summary</div>
          <div class="card-body">
            <div class="d-flex justify-content-between small mb-1"><span>Subtotal</span><span id="sumSub"><?= money($subtotal) ?></span></div>
            <div class="d-flex justify-content-between small mb-1"><span>Delivery fee</span><span><?= money($deliveryFee) ?></span></div>
            <div class="d-flex justify-content-between small mb-1"><span>Discount</span><span><?= money($discount) ?></span></div>
            <div class="d-flex justify-content-between small mb-1"><span>Deposit (<?= (int)$depositPct ?>%)</span><span><?= money($deposit) ?></span></div>
            <hr class="my-2">
            <div class="d-flex justify-content-between fw-bold fs-5 text-navy"><span>Total</span><span id="sumTotal"><?= money($total) ?></span></div>
            <button type="submit" class="btn btn-gold w-100 fw-semibold mt-3" id="submitBtn"><i class="fas fa-paper-plane me-2"></i>Submit Rental Request</button>
            <div class="text-center mt-2"><a href="<?= url('customer/cart.php') ?>" class="small">Back to cart</a></div>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  function syncPay() {
    const m = (document.querySelector('input[name=payment_method]:checked') || {}).value || 'GCash';
    document.getElementById('gcashBox').classList.toggle('d-none', m !== 'GCash');
    document.getElementById('bankBox').classList.toggle('d-none', m !== 'Bank Transfer');
    document.getElementById('cashBox').classList.toggle('d-none', m !== 'Cash');
  }
  document.querySelectorAll('input[name=payment_method]').forEach(r => r.addEventListener('change', syncPay));
  syncPay();

  if (document.getElementById('checkoutMap') && window.L) {
    const map = L.map('checkoutMap').setView([6.03, 121.0], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);
    let mk;
    map.on('click', function (e) {
      document.getElementById('ckLat').value = e.latlng.lat.toFixed(7);
      document.getElementById('ckLng').value = e.latlng.lng.toFixed(7);
      if (mk) mk.setLatLng(e.latlng); else mk = L.marker(e.latlng).addTo(map);
    });
  }
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
