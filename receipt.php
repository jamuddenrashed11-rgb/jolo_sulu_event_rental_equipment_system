<?php
require_once __DIR__ . '/../config/config.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];
$rid = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT r.*, l.shop_name, l.shop_logo, l.address, l.barangay, l.municipality, l.province, l.phone AS shop_phone, c.first_name, c.middle_name, c.last_name, c.profile_picture, c.phone, c.address AS cust_address FROM rentals r JOIN lessors l ON l.id=r.lessor_id JOIN customers c ON c.id=r.customer_id WHERE r.id=? AND r.customer_id=?');
$st->execute([$rid, $cid]);
$r = $st->fetch();
if (!$r) { http_response_code(404); die('Rental not found.'); }
$st = db()->prepare('SELECT * FROM rental_items WHERE rental_id=?');
$st->execute([$rid]);
$items = $st->fetchAll();
$st = db()->prepare('SELECT * FROM payments WHERE rental_id=?');
$st->execute([$rid]);
$pays = $st->fetchAll();
$pageTitle = 'Receipt #' . $rid;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt #<?= (int)$rid ?> | <?= e(BRAND_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<style>
body { font-family: 'Segoe UI', Arial, sans-serif; background:#fff; color:#000; }
.receipt { max-width: 820px; margin: 20px auto; padding: 30px 40px; border: 1px solid #ccc; }
.rc-head { border-bottom: 3px double #1a2a6c; padding-bottom: 12px; }
.totals td { padding: 2px 8px; }
.dashed { border-top: 1px dashed #999; }
@media print { .no-print { display: none !important; } body { margin: 0; } .receipt { border: 0; } }
</style>
</head>
<body>
<div class="no-print text-center mt-3">
  <button class="btn btn-primary" onclick="window.print()"><i class="fas fa-print me-1"></i>Print Receipt</button>
  <a href="rentals.php?id=<?= (int)$rid ?>" class="btn btn-outline-secondary">Back</a>
</div>
<div class="receipt">
  <div class="rc-head d-flex justify-content-between align-items-center">
    <div>
      <h3 class="mb-0"><?= e(BRAND_NAME) ?></h3>
      <div class="small"><?= e(get_setting('system_name')) ?></div>
      <div class="small"><?= e(get_setting('system_address')) ?> · <?= e(get_setting('system_phone')) ?></div>
    </div>
    <div class="text-end">
      <img src="<?= e(image_url($r['shop_logo'], 'lessors', url('assets/images/shop.png')) ) ?>" style="max-height:64px" alt="">
      <div class="fw-bold"><?= e($r['shop_name']) ?></div>
      <div class="small"><?= e(trim(($r['address'] ?? '') . ' ' . ($r['barangay'] ?? '') . ', ' . ($r['municipality'] ?? '') . ', ' . ($r['province'] ?? ''), ' ,')) ?></div>
      <div class="small"><?= e($r['shop_phone'] ?? '') ?></div>
    </div>
  </div>

  <div class="mt-3 mb-1 text-center"><h5 class="d-inline-block border border-dark px-4 py-1 mb-0">RENTAL RECEIPT</h5></div>
  <div class="row mt-2">
    <div class="col-6">
      <table class="table table-sm small mb-0">
        <tr><td class="fw-bold pe-2">Rental ID:</td><td>#<?= (int)$rid ?></td></tr>
        <tr><td class="fw-bold">Date:</td><td><?= e(date('F j, Y g:i A', strtotime($r['created_at']))) ?></td></tr>
        <tr><td class="fw-bold">Event:</td><td><?= e($r['event_name']) ?></td></tr>
        <tr><td class="fw-bold">Type:</td><td><?= e($r['event_type']) ?></td></tr>
        <tr><td class="fw-bold">Rental dates:</td><td><?= e(date('M j, Y', strtotime($r['rental_date']))) ?> → <?= e(date('M j, Y', strtotime($r['return_date']))) ?></td></tr>
      </table>
    </div>
    <div class="col-6">
      <table class="table table-sm small mb-0">
        <tr><td class="fw-bold pe-2">Customer:</td><td><?= e(trim($r['first_name'] . ' ' . ($r['middle_name'] ?? '') . ' ' . $r['last_name'])) ?></td></tr>
        <tr><td class="fw-bold">Phone:</td><td><?= e($r['phone'] ?? '-') ?></td></tr>
        <tr><td class="fw-bold">Delivery:</td><td><?= e($r['delivery_address']) ?></td></tr>
        <tr><td class="fw-bold">Contact:</td><td><?= e($r['contact_person']) ?> <?= e($r['contact_number']) ?></td></tr>
      </table>
    </div>
  </div>

  <table class="table table-sm table-bordered mt-3 align-middle">
    <thead class="table-light"><tr><th>Equipment</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-center">Days</th><th class="text-end">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($items as $ri): ?>
      <tr><td><?= e($ri['equipment_name']) ?></td><td class="text-center"><?= (int)$ri['quantity'] ?></td><td class="text-end"><?= money($ri['price']) ?> / <?= e($ri['price_unit']) ?></td><td class="text-center"><?= (int)$ri['days'] ?></td><td class="text-end"><?= money($ri['subtotal']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="row justify-content-end">
    <div class="col-5">
      <table class="table table-sm small mb-0 totals">
        <tr><td>Subtotal</td><td class="text-end"><?= money($r['subtotal']) ?></td></tr>
        <tr><td>Delivery Fee</td><td class="text-end"><?= money($r['delivery_fee']) ?></td></tr>
        <tr><td>Discount</td><td class="text-end"><?= money($r['discount']) ?></td></tr>
        <tr><td>Deposit</td><td class="text-end"><?= money($r['deposit']) ?></td></tr>
        <tr class="fw-bold"><td>Total Amount</td><td class="text-end"><?= money($r['total_amount']) ?></td></tr>
        <tr><td>Paid Amount</td><td class="text-end"><?= money($r['paid_amount']) ?></td></tr>
        <tr class="fw-bold text-danger"><td>Balance</td><td class="text-end"><?= money($r['balance']) ?></td></tr>
      </table>
    </div>
  </div>

  <table class="table table-sm mt-2">
    <tr><td class="fw-bold" style="width:150px">Rental Status</td><td><?= e($r['rental_status']) ?></td><td class="fw-bold" style="width:150px">Payment Status</td><td><?= e($r['payment_status']) ?></td></tr>
  </table>

  <div class="text-center mt-4 pt-3 dashed">
    <em>"Thank you for choosing <?= e(BRAND_NAME) ?>."</em>
  </div>
</div>
<script>window.onload = function(){ setTimeout(function(){ window.print(); }, 400); };</script>
</body>
</html>