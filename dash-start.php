<?php
/**
 * Standard dashboard shell: sidebar + top bar + content.
 * Set $active, $pageTitle, and $dashContent (or include body after).
 */
$pageTitle = $pageTitle ?? 'Dashboard';
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/navbar.php';
?>
<div class="dash-wrap container-fluid">
  <div class="row">
    <div class="col-lg-2 col-md-3 p-0">
      <?php require __DIR__ . '/sidebar.php'; ?>
    </div>
    <div class="col-lg-10 col-md-9 dash-main">
      <div class="p-3 p-lg-4">
        <?php if (!empty($breadcrumbs)): ?>
        <nav aria-label="breadcrumb" class="mb-3">
          <ol class="breadcrumb small mb-0">
            <?php foreach ($breadcrumbs as $i => $b): ?>
              <?php if (!empty($b['url'])): ?>
                <li class="breadcrumb-item"><a href="<?= e($b['url']) ?>"><?= e($b['label']) ?></a></li>
              <?php else: ?>
                <li class="breadcrumb-item active"><?= e($b['label']) ?></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ol>
        </nav>
        <?php endif; ?>
