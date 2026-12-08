<?php
/**
 * Shared Admin Layout Header, Fixed Top Navbar & Fixed Sidebar
 * Expects $pageTitle and $activePage to be set by the calling page.
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Admin Panel';
$activePage = $activePage ?? 'dashboard';
$flash = getFlash();

$navLinks = [
    ['key' => 'dashboard',     'href' => 'dashboard.php',     'icon' => 'bi-speedometer2',      'label' => 'Dashboard'],
    ['key' => 'pharmacy',      'href' => 'pharmacy.php',      'icon' => 'bi-building-check',    'label' => 'Pharmacy Details'],
    ['key' => 'pharmacists',   'href' => 'pharmacists.php',   'icon' => 'bi-person-vcard',      'label' => 'Pharmacists'],
    ['key' => 'medicines',     'href' => 'medicines.php',     'icon' => 'bi-capsule-pill',      'label' => 'Medicine Stock'],
    ['key' => 'stock_updates', 'href' => 'stock_updates.php', 'icon' => 'bi-arrow-repeat',      'label' => 'Stock Updates & CSV'],
    ['key' => 'qrcode',        'href' => 'qrcode.php',        'icon' => 'bi-qr-code-scan',      'label' => 'Website QR Code'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | Medical Store Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="admin-body">

  <!-- Fixed Top Navbar (All Screen Sizes) -->
  <nav class="navbar admin-topbar fixed-top px-3 px-lg-4 no-print">
    <div class="d-flex align-items-center gap-2">
      <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileMenu" aria-label="Toggle Menu">
        <i class="bi bi-list fs-5"></i>
      </button>
      <a href="dashboard.php" class="navbar-brand d-flex align-items-center gap-2 mb-0 text-dark fw-bold">
        <span class="brand-icon-box" style="width:38px;height:38px;font-size:1.15rem;">
          <i class="bi bi-hospital"></i>
        </span>
        <span class="d-flex flex-column lh-1">
          <span class="fs-6">Medical Store</span>
          <small class="text-muted fw-normal" style="font-size:0.7rem;">Compliance Admin</small>
        </span>
      </a>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3">
      <div class="admin-user-pill d-none d-md-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-light border">
        <i class="bi bi-person-circle text-primary"></i>
        <span class="small fw-semibold text-dark"><?= e($_SESSION['admin_name'] ?? 'Administrator') ?></span>
      </div>
      <a href="../index.php" target="_blank" class="btn btn-outline-primary btn-sm rounded-3">
        <i class="bi bi-box-arrow-up-right me-1"></i><span class="d-none d-sm-inline">Public Site</span>
      </a>
      <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-3">
        <i class="bi bi-box-arrow-right me-1"></i><span class="d-none d-sm-inline">Logout</span>
      </a>
    </div>
  </nav>

  <!-- Mobile Offcanvas Sidebar -->
  <div class="offcanvas offcanvas-start d-lg-none no-print" tabindex="-1" id="adminMobileMenu">
    <div class="offcanvas-header border-bottom">
      <h6 class="offcanvas-title fw-bold d-flex align-items-center gap-2">
        <i class="bi bi-hospital text-success"></i> Admin Navigation
      </h6>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
      <ul class="nav flex-column">
        <?php foreach ($navLinks as $item): ?>
          <li class="nav-item">
            <a class="nav-link <?= $activePage === $item['key'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
              <i class="bi <?= e($item['icon']) ?>"></i>
              <span><?= e($item['label']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
        <li class="nav-item mt-3 border-top pt-3">
          <a class="nav-link" href="../index.php" target="_blank">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>View Public Site</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger" href="logout.php">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
          </a>
        </li>
      </ul>
    </div>
  </div>

  <!-- Fixed Desktop Sidebar -->
  <aside class="d-none d-lg-flex flex-column justify-content-between admin-sidebar admin-sidebar-fixed p-3 no-print">
    <div>
      <div class="sidebar-section-label px-2 mb-2">Navigation</div>
      <ul class="nav flex-column">
        <?php foreach ($navLinks as $item): ?>
          <li class="nav-item">
            <a class="nav-link <?= $activePage === $item['key'] ? 'active' : '' ?>" href="<?= e($item['href']) ?>">
              <i class="bi <?= e($item['icon']) ?>"></i>
              <span><?= e($item['label']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>

      <hr class="my-3">
      <div class="sidebar-section-label px-2 mb-2">Shortcuts</div>
      <ul class="nav flex-column">
        <li class="nav-item">
          <a class="nav-link" href="../index.php" target="_blank">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>Public Website</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-danger" href="logout.php">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
          </a>
        </li>
      </ul>
    </div>

    <div class="sidebar-footer-card p-3 rounded-3 mt-3">
      <div class="d-flex align-items-center gap-2 mb-1">
        <i class="bi bi-shield-check text-success"></i>
        <span class="small fw-bold text-dark">Compliance Portal</span>
      </div>
      <p class="mb-0 text-muted" style="font-size:0.75rem; line-height:1.4;">
        Keep medicine stock updated weekly for public transparency.
      </p>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="admin-main-content p-3 p-md-4">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4 pb-3 border-bottom no-print">
      <div>
        <h4 class="fw-bold mb-0"><?= e($pageTitle) ?></h4>
        <small class="text-muted">Manage pharmacy compliance and verified medicine stock</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-light text-secondary border px-3 py-2 fw-normal">
          <i class="bi bi-calendar3 me-1"></i><?= date('d M Y') ?>
        </span>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show no-print" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
