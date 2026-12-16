<?php
require_once __DIR__ . '/../config/config.php';
require_lessor();
$lid = (int)$_SESSION['lessor_id'];
$uid = (int)$_SESSION['user_id'];

if (is_post()) {
    verify_csrf();
    $cid = (int)($_POST['customer_id'] ?? 0);
    $body = trim($_POST['body'] ?? '');
    if ($body !== '' && $cid > 0) {
        // authorise: customer must have rented from this lessor
        $chk = db()->prepare('SELECT id FROM rentals WHERE customer_id=? AND lessor_id=? LIMIT 1');
        $chk->execute([$cid, $lid]);
        if ($chk->fetchColumn()) {
            $custUid = db()->prepare('SELECT user_id FROM customers WHERE id=?');
            $custUid->execute([$cid]);
            $custUid = (int)$custUid->fetchColumn();
            $st = db()->prepare("INSERT INTO messages (sender_role,sender_id,receiver_role,receiver_id,customer_id,lessor_id,subject,body) VALUES ('lessor',?,'customer',?,?,?,?,?)");
            $st->execute([$uid, $custUid, $cid, $lid, 'Reply from ' . lessor_shop_name($lid), $body]);
            notify($custUid, 'New Message', 'New reply from ' . lessor_shop_name($lid), 'customer/messages.php?lessor=' . $lid);
            flash_set('success', 'Message sent.');
        } else {
            flash_set('danger', 'You can only message your own customers.');
        }
    }
    redirect('lessor/messages.php');
}

$with = (int)($_GET['lessor'] ?? 0);
$cons = db()->prepare("SELECT DISTINCT c.id, c.first_name, c.last_name, c.profile_picture,
  (SELECT body FROM messages m WHERE m.customer_id=c.id AND m.lessor_id=? ORDER BY m.created_at DESC LIMIT 1) last_msg,
  (SELECT created_at FROM messages m WHERE m.customer_id=c.id AND m.lessor_id=? ORDER BY m.created_at DESC LIMIT 1) last_at
  FROM messages m JOIN customers c ON c.id=m.customer_id WHERE m.lessor_id=? ORDER BY last_at DESC");
$cons->execute([$lid, $lid, $lid]);
$cons = $cons->fetchAll();

$thread = [];
if ($with > 0) {
    // permission: thread between this customer & lessor
    $chk = db()->prepare('SELECT id FROM rentals WHERE customer_id=? AND lessor_id=? LIMIT 1');
    $chk->execute([$with, $lid]);
    $num = $chk->fetchColumn();
    if (!$num) { http_response_code(403); die('Access denied.'); }
    // Also ensure message rows exist for this pair
    $st = db()->prepare('SELECT * FROM messages WHERE customer_id=? AND lessor_id=? ORDER BY created_at ASC');
    $st->execute([$with, $lid]);
    $thread = $st->fetchAll();
    db()->prepare("UPDATE messages SET is_read=1 WHERE customer_id=? AND lessor_id=? AND receiver_role='lessor'")->execute([$with, $lid]);
} else if (!empty($cons)) {
    $with = (int)$cons[0]['id'];
    redirect('lessor/messages.php?lessor=' . $with);
}

$myCustomers = db()->prepare('SELECT DISTINCT c.id, c.first_name, c.last_name, c.profile_picture FROM rentals r JOIN customers c ON c.id=r.customer_id WHERE r.lessor_id=? ORDER BY c.last_name');
$myCustomers->execute([$lid]);
$myCustomers = $myCustomers->fetchAll();

$active = 'messages.php';
$pageTitle = 'Messages';
$breadcrumbs = [['label' => 'Messages']];
require __DIR__ . '/../includes/dash-start.php';
?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-white fw-semibold">Conversations</div>
      <div class="list-group list-group-flush">
        <?php if (!$cons): ?><div class="list-group-item text-muted small">No conversations yet.</div><?php else: foreach ($cons as $c): ?>
          <a href="<?= url('lessor/messages.php?lessor=' . $c['id']) ?>" class="list-group-item list-group-item-action <?= $with === (int)$c['id'] ? 'active' : '' ?>">
            <div class="d-flex gap-2 align-items-center">
              <img src="<?= e(image_url($c['profile_picture'], 'customers', url('assets/images/avatar.png')) ) ?>" class="rounded-circle" width="36" height="36" alt="">
              <div class="flex-fill text-truncate">
                <div class="fw-semibold small"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></div>
                <div class="small text-truncate opacity-75"><?= e($c['last_msg'] ?? '') ?></div>
              </div>
            </div>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">New Message</div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-2">
            <label class="form-label small">Customer</label>
            <select name="customer_id" class="form-select form-select-sm" required>
              <option value="">Select customer...</option>
              <?php foreach ($myCustomers as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2"><textarea name="body" class="form-control form-control-sm" rows="3" placeholder="Your message..." required></textarea></div>
          <button class="btn btn-primary btn-sm w-100">Send</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold"><?= $with ? e(customer_full_name($with)) : 'Select a conversation' ?></div>
      <div class="card-body chat-body" style="min-height:340px;max-height:520px;overflow-y:auto;background:#f8f9fa">
        <?php if ($thread): foreach ($thread as $m):
          $mine = $m['sender_role'] === 'lessor' && (int)$m['sender_id'] === $uid; ?>
          <div class="d-flex mb-2 <?= $mine ? 'justify-content-end' : 'justify-content-start' ?>">
            <div class="msg-bubble <?= $mine ? 'msg-mine' : 'msg-theirs' ?>">
              <div class="small"><?= nl2br(e($m['body'])) ?></div>
              <div class="small opacity-75 text-end mt-1"><?= e(date('M j, g:i A', strtotime($m['created_at']))) ?></div>
            </div>
          </div>
        <?php endforeach; else: ?><div class="text-center text-muted small py-5">No messages in this conversation.</div><?php endif; ?>
      </div>
      <?php if ($with): ?>
      <div class="card-footer bg-white">
        <form method="post" class="d-flex gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="customer_id" value="<?= $with ?>">
          <input name="body" class="form-control" placeholder="Type a message..." required>
          <button class="btn btn-primary"><i class="fas fa-paper-plane"></i></button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/dash-end.php'; ?>