<?php
require_once __DIR__ . '/../config/config.php';

$q = trim($_GET['q'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$lessor = (int)($_GET['lessor'] ?? 0);

$sql = "SELECT e.id, e.name, e.description, e.price, e.price_unit, e.quantity, e.main_image, e.municipality,
               l.shop_name FROM equipment e JOIN lessors l ON l.id=e.lessor_id
        WHERE e.status='active' AND (
          e.name LIKE ? OR e.description LIKE ? OR l.shop_name LIKE ? OR l.municipality LIKE ?)";
$like = '%' . $q . '%';
$params = [$like, $like, $like, $like];
if ($category > 0) { $sql .= ' AND e.category_id=?'; $params[] = $category; }
if ($lessor > 0) { $sql .= ' AND e.lessor_id=?'; $params[] = $lessor; }
$sql .= ' ORDER BY e.name LIMIT 50';

$st = db()->prepare($sql);
$st->execute($params);
$rows = [];
foreach ($st->fetchAll() as $r) {
    $rows[] = [
        'id' => (int)$r['id'],
        'name' => $r['name'],
        'description' => $r['description'],
        'price' => (float)$r['price'],
        'price_unit' => $r['price_unit'],
        'quantity' => (int)$r['quantity'],
        'image' => image_url($r['main_image'], 'products'),
        'shop' => $r['shop_name'],
        'url' => url('customer/product-details.php?id=' . $r['id']),
    ];
}
json_response(['ok' => true, 'count' => count($rows), 'results' => $rows]);