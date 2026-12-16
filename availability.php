<?php
require_once __DIR__ . '/../config/config.php';

$eid = (int)($_GET['equipment_id'] ?? 0);
$rDate = trim($_GET['rental_date'] ?? '');
$tDate = trim($_GET['return_date'] ?? '');
$qty = max(1, (int)($_GET['quantity'] ?? 1));

if ($eid <= 0 || strtotime($rDate) === false || strtotime($tDate) === false) {
    json_response(['ok' => false, 'error' => 'Invalid parameters.'], 400);
}
if (strtotime($tDate) < strtotime($rDate)) {
    json_response(['ok' => false, 'error' => 'Return date cannot be before rental date.'], 400);
}

$st = db()->prepare("SELECT id, name, price, quantity, status, lessor_id FROM equipment WHERE id=? ");
$st->execute([$eid]);
$eq = $st->fetch();
if (!$eq) {
    json_response(['ok' => false, 'error' => 'Equipment not found.'], 404);
}

$total = (int)$eq['quantity'];
$booked = booked_quantity($eid, $rDate, $tDate);
$max = max(0, $total - $booked);

json_response([
    'ok' => true,
    'equipment_id' => $eid,
    'total' => $total,
    'booked' => $booked,
    'max' => $max,
    'available' => $max >= $qty,
    'quantity' => $qty,
]);