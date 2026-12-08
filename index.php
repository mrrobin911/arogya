<?php
/**
 * Public Medical Store Information & Compliance Website
 *
 * Displays pharmacy licence details, registered pharmacist details,
 * and administrator-verified medicine stock availability.
 * Note: Information & transparency portal only (no online ordering/e-commerce).
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$dbError = null;
$pharmacy = [];
$pharmacists = [];
$categories = [];
$medicines = [];
$totalMedicines = 0;
$inStockCount = 0;
$lowStockCount = 0;
$outOfStockCount = 0;
$totalPages = 1;
$perPage = 10;
$lastStockUpdate = null;

try {
    $pdo = getDB();
    $pharmacy = getPharmacyDetails($pdo);
    $lastStockUpdate = getLastStockUpdate($pdo);

    // Fetch active registered pharmacists
    $stmtPharm = $pdo->query(
        'SELECT * FROM pharmacists WHERE is_active = 1 ORDER BY id ASC'
    );
    $pharmacists = $stmtPharm->fetchAll();

    // Fetch medicine categories
    $stmtCat = $pdo->query('SELECT * FROM medicine_categories ORDER BY category_name ASC');
    $categories = $stmtCat->fetchAll();

    // Initial page of medicines (first 10) & live stock breakdown
    $stockCounts = $pdo->query(
        "SELECT
            COUNT(*) AS total_medicines,
            SUM(CASE WHEN stock_status = 'In Stock' THEN 1 ELSE 0 END) AS in_stock,
            SUM(CASE WHEN stock_status = 'Low Stock' THEN 1 ELSE 0 END) AS low_stock,
            SUM(CASE WHEN stock_status = 'Out of Stock' THEN 1 ELSE 0 END) AS out_of_stock
         FROM medicines"
    )->fetch();
    $totalMedicines = (int)($stockCounts['total_medicines'] ?? 0);
    $inStockCount = (int)($stockCounts['in_stock'] ?? 0);
    $lowStockCount = (int)($stockCounts['low_stock'] ?? 0);
    $outOfStockCount = (int)($stockCounts['out_of_stock'] ?? 0);
    $totalPages = max(1, (int)ceil($totalMedicines / $perPage));

    $stmtMed = $pdo->prepare(
        'SELECT m.*, c.category_name
         FROM medicines m
         INNER JOIN medicine_categories c ON c.id = m.category_id
         ORDER BY m.medicine_name ASC
         LIMIT :limit OFFSET 0'
    );
    $stmtMed->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmtMed->execute();
    $medicines = $stmtMed->fetchAll();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$storeName = !empty($pharmacy['pharmacy_name']) ? $pharmacy['pharmacy_name'] : 'Medical Store Information Portal';
$storeTagline = !empty($pharmacy['tagline']) ? $pharmacy['tagline'] : 'Public Pharmacy Disclosure & Medicine Stock Availability';
$storeDescription = !empty($pharmacy['short_description'])
    ? $pharmacy['short_description']
    : 'Welcome to our public information portal. View our pharmacy licence details, registered pharmacist information, and current medicine stock availability.';
$lastUpdatedText = $lastStockUpdate ? formatDisplayDate($lastStockUpdate['updated_at']) : 'Not yet updated';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($storeName) ?> | Pharmacy Information &amp; Medicine Stock</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

  <!-- Top Utility Bar -->
  <div class="top-utility-bar d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-3">
        <span><i class="bi bi-patch-check-fill me-1"></i>Licensed Public Pharmacy Portal</span>
        <?php if (!empty($pharmacy['opening_hours'])): ?>
          <span class="opacity-75">|</span>
          <span><i class="bi bi-clock me-1"></i><?= e($pharmacy['opening_hours']) ?></span>
        <?php endif; ?>
      </div>
      <div class="d-flex align-items-center gap-3">
        <?php if (!empty($pharmacy['contact_phone'])): ?>
          <a href="tel:<?= e(preg_replace('/\s+/', '', $pharmacy['contact_phone'])) ?>" class="text-white text-decoration-none">
            <i class="bi bi-telephone me-1"></i><?= e($pharmacy['contact_phone']) ?>
          </a>
        <?php endif; ?>
        <span><i class="bi bi-arrow-repeat me-1"></i>Updated: <?= e($lastUpdatedText) ?></span>
      </div>
    </div>
  </div>

  <!-- A. Header / Navbar -->
  <nav class="navbar navbar-expand-lg navbar-medical sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="#home">
        <span class="brand-icon-box">
          <i class="bi bi-hospital"></i>
        </span>
        <span class="d-flex flex-column lh-sm">
          <span><?= e($storeName) ?></span>
          <small class="text-muted fw-normal" style="font-size: 0.72rem;">Pharmacy &amp; Stock Disclosure</small>
        </span>
      </a>
      <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNavbar">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 mt-3 mt-lg-0">
          <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="#about">Licence Info</a></li>
          <li class="nav-item"><a class="nav-link" href="#pharmacist">Pharmacists</a></li>
          <li class="nav-item"><a class="nav-link" href="#medicine-stock">Medicine Stock</a></li>
          <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
          <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
            <a class="btn btn-medical-primary btn-sm px-3" href="#medicine-stock">
              <i class="bi bi-search me-1"></i>Check Stock
            </a>
          </li>
          <li class="nav-item ms-lg-1 mt-2 mt-lg-0">
            <a class="btn btn-outline-secondary btn-sm px-3" href="admin/login.php">
              <i class="bi bi-shield-lock me-1"></i>Admin
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <?php if ($dbError): ?>
    <div class="container my-4">
      <div class="alert alert-warning border d-flex align-items-start gap-3" role="alert">
        <i class="bi bi-database-exclamation fs-4"></i>
        <div>
          <h5 class="alert-heading mb-1">Database Setup Required</h5>
          <p class="mb-1"><?= e($dbError) ?></p>
          <small class="text-muted">Import <code>database.sql</code> into MySQL and verify credentials in <code>config/db.php</code>.</small>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- B. Hero Section with Interactive Slider -->
  <section id="home" class="hero-section">
    <div class="container">
      <div class="row align-items-center g-4 g-lg-5">
        <div class="col-lg-6">
          <span class="hero-badge mb-3">
            <i class="bi bi-shield-check"></i>
            Public Pharmacy Transparency Portal
          </span>
          <h1 class="hero-title fw-bold text-dark mb-3">
            Trusted Healthcare &amp; <span class="text-medical-gradient">Verified Stock</span> at <?= e($storeName) ?>
          </h1>
          <p class="lead text-secondary mb-4">
            <?= e($storeDescription) ?>
          </p>

          <!-- Hero Quick Medicine Search -->
          <form id="heroQuickSearchForm" class="hero-search-box mb-4" role="search">
            <div class="input-group input-group-lg">
              <span class="input-group-text bg-transparent border-0 ps-3">
                <i class="bi bi-search text-primary"></i>
              </span>
              <input type="text" id="heroQuickSearchInput" class="form-control border-0 shadow-none bg-transparent" placeholder="Quick search medicine or generic name..." aria-label="Quick search medicine">
              <button type="submit" class="btn btn-medical-primary px-4 m-1 rounded-3">
                Search
              </button>
            </div>
          </form>

          <div class="d-flex flex-wrap gap-2 mb-4 mb-lg-0">
            <a href="#medicine-stock" class="btn btn-medical-primary px-4 py-2">
              <i class="bi bi-capsule me-2"></i>Browse Full Stock
            </a>
            <a href="#about" class="btn btn-outline-secondary px-4 py-2">
              <i class="bi bi-file-earmark-text me-2"></i>Licence Details
            </a>
          </div>
        </div>

        <div class="col-lg-6">
          <!-- Hero Image Carousel / Slider -->
          <div id="heroCarousel" class="carousel slide carousel-fade hero-carousel shadow-lg" data-bs-ride="carousel" data-bs-interval="4500">
            <div class="carousel-indicators">
              <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
              <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
              <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
            </div>
            <div class="carousel-inner rounded-4">
              <div class="carousel-item active">
                <img src="assets/images/hero-slide-1.jpg" class="d-block w-100 hero-slide-img" alt="Licensed Pharmacy Storefront and Medicine Shelves">
                <div class="hero-slide-caption">
                  <span class="badge bg-white text-dark mb-1"><i class="bi bi-building-check text-success me-1"></i>Licensed Premises</span>
                  <h6 class="text-white fw-bold mb-0">Statutory Drug Licence &amp; Transparency</h6>
                  <small class="text-white-50">Verified premises details maintained by authorised administrator</small>
                </div>
              </div>
              <div class="carousel-item">
                <img src="assets/images/hero-slide-2.jpg" class="d-block w-100 hero-slide-img" alt="Qualified Registered Pharmacist">
                <div class="hero-slide-caption">
                  <span class="badge bg-white text-dark mb-1"><i class="bi bi-person-vcard text-primary me-1"></i>Qualified Staff</span>
                  <h6 class="text-white fw-bold mb-0">Registered Pharmacist Supervision</h6>
                  <small class="text-white-50">Safe dispensing under state pharmacy council registration</small>
                </div>
              </div>
              <div class="carousel-item">
                <img src="assets/images/hero-slide-3.jpg" class="d-block w-100 hero-slide-img" alt="Verified Medicine Stock and Blister Packs">
                <div class="hero-slide-caption">
                  <span class="badge bg-white text-dark mb-1"><i class="bi bi-capsule text-success me-1"></i>Live Stock</span>
                  <h6 class="text-white fw-bold mb-0">Instant Medicine Availability Check</h6>
                  <small class="text-white-50">Search <?= (int)$totalMedicines ?>+ listed medicines before visiting the store</small>
                </div>
              </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" aria-label="Previous slide">
              <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" aria-label="Next slide">
              <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>
          </div>
        </div>
      </div>

      <!-- Quick Info & Highlights Strip (Dynamic Interactive Cards) -->
      <div class="row g-3 mt-4 pt-2">
        <div class="col-sm-6 col-lg-3">
          <div class="hero-info-card hero-info-card-interactive d-flex flex-column justify-content-between" role="button" tabindex="0" data-home-card="address">
            <div class="d-flex align-items-start gap-3">
              <span class="hero-info-icon"><i class="bi bi-geo-alt"></i></span>
              <div class="min-w-0">
                <div class="info-label">Shop Address</div>
                <div class="info-value small text-truncate-2">
                  <?= !empty($pharmacy['licensed_address']) ? e($pharmacy['licensed_address']) : '<span class="text-muted">To be updated</span>' ?>
                </div>
              </div>
            </div>
            <div class="hero-card-action mt-2 pt-2 border-top d-flex justify-content-between align-items-center small text-primary fw-medium">
              <span>View location &amp; map</span>
              <i class="bi bi-arrow-right"></i>
            </div>
          </div>
        </div>

        <div class="col-sm-6 col-lg-3">
          <div class="hero-info-card hero-info-card-interactive d-flex flex-column justify-content-between" role="button" tabindex="0" data-home-card="contact">
            <div class="d-flex align-items-start gap-3">
              <span class="hero-info-icon"><i class="bi bi-telephone"></i></span>
              <div class="min-w-0">
                <div class="info-label">Contact Number</div>
                <div class="info-value text-truncate">
                  <?= !empty($pharmacy['contact_phone']) ? e($pharmacy['contact_phone']) : '<span class="text-muted">Not set</span>' ?>
                </div>
              </div>
            </div>
            <div class="hero-card-action mt-2 pt-2 border-top d-flex justify-content-between align-items-center small text-primary fw-medium">
              <span>Call, email &amp; details</span>
              <i class="bi bi-arrow-right"></i>
            </div>
          </div>
        </div>

        <div class="col-sm-6 col-lg-3">
          <div class="hero-info-card hero-info-card-interactive d-flex flex-column justify-content-between" role="button" tabindex="0" data-home-card="hours">
            <div class="d-flex align-items-start gap-3">
              <span class="hero-info-icon"><i class="bi bi-clock"></i></span>
              <div class="min-w-0">
                <div class="info-label">Opening Hours</div>
                <div class="info-value small text-truncate-2">
                  <?= !empty($pharmacy['opening_hours']) ? e($pharmacy['opening_hours']) : '<span class="text-muted">Not set</span>' ?>
                </div>
              </div>
            </div>
            <div class="hero-card-action mt-2 pt-2 border-top d-flex justify-content-between align-items-center small text-primary fw-medium">
              <span>Store timings &amp; licence</span>
              <i class="bi bi-arrow-right"></i>
            </div>
          </div>
        </div>

        <div class="col-sm-6 col-lg-3">
          <div class="hero-info-card hero-info-card-interactive d-flex flex-column justify-content-between" role="button" tabindex="0" data-home-card="stock">
            <div class="d-flex align-items-start gap-3">
              <span class="hero-info-icon hero-info-icon-blue"><i class="bi bi-capsule-pill"></i></span>
              <div>
                <div class="info-label">Available Stock</div>
                <div class="info-value">
                  <span class="text-success fw-bold"><?= (int)$inStockCount ?></span>
                  <span class="text-muted small">/ <?= (int)$totalMedicines ?> In Stock</span>
                </div>
              </div>
            </div>
            <div class="hero-card-action mt-2 pt-2 border-top d-flex justify-content-between align-items-center small text-primary fw-medium">
              <span>Live stock breakdown</span>
              <i class="bi bi-arrow-right"></i>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- C. Pharmacy Information -->
  <section id="about" class="section-padding">
    <div class="container">
      <div class="row mb-4">
        <div class="col-lg-8">
          <span class="section-eyebrow"><i class="bi bi-building-check me-1"></i>Licensed Pharmacy</span>
          <h2 class="section-title">Pharmacy Information &amp; Drug Licence Details</h2>
          <p class="section-subtitle mb-0">
            Public disclosure of licensed premises and statutory pharmacy details entered by the store administrator.
          </p>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-8">
          <div class="medical-card p-4 h-100">
            <div class="info-row row">
              <div class="col-sm-4 info-label">Pharmacy Name</div>
              <div class="col-sm-8 info-value">
                <?= !empty($pharmacy['pharmacy_name']) ? e($pharmacy['pharmacy_name']) : '<span class="text-muted">To be updated by administrator</span>' ?>
              </div>
            </div>
            <div class="info-row row">
              <div class="col-sm-4 info-label">Drug Licence Number</div>
              <div class="col-sm-8 info-value d-flex align-items-center flex-wrap gap-2">
                <?php if (!empty($pharmacy['drug_licence_number'])): ?>
                  <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-2 py-1 fs-6 fw-semibold" id="licenceNumberText">
                    <?= e($pharmacy['drug_licence_number']) ?>
                  </span>
                  <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 copy-btn" data-copy-target="#licenceNumberText" title="Copy Licence Number">
                    <i class="bi bi-clipboard me-1"></i><span>Copy</span>
                  </button>
                <?php else: ?>
                  <span class="text-muted">To be updated by administrator</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="info-row row">
              <div class="col-sm-4 info-label">Licence Holder Name</div>
              <div class="col-sm-8 info-value">
                <?= !empty($pharmacy['licence_holder_name']) ? e($pharmacy['licence_holder_name']) : '<span class="text-muted">To be updated by administrator</span>' ?>
              </div>
            </div>
            <div class="info-row row">
              <div class="col-sm-4 info-label">Licensed Premises Address</div>
              <div class="col-sm-8 info-value">
                <?= !empty($pharmacy['licensed_address']) ? nl2br(e($pharmacy['licensed_address'])) : '<span class="text-muted">To be updated by administrator</span>' ?>
              </div>
            </div>
            <?php if (!empty($pharmacy['licence_validity'])): ?>
              <div class="info-row row">
                <div class="col-sm-4 info-label">Licence Validity</div>
                <div class="col-sm-8 info-value"><?= e($pharmacy['licence_validity']) ?></div>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="medical-card p-4 h-100 bg-light-subtle">
            <div class="d-flex align-items-center gap-2 mb-3 text-dark fw-semibold">
              <i class="bi bi-info-circle text-primary fs-5"></i>
              <span>Information Notice</span>
            </div>
            <p class="small text-secondary mb-3">
              This website provides public access to pharmacy licence details, registered pharmacist credentials, and medicine stock availability for customer convenience and inspection.
            </p>
            <ul class="small text-secondary ps-3 mb-0">
              <li class="mb-2">All details are maintained by the authorised pharmacy administrator.</li>
              <li class="mb-2">No online medicine sales, orders, or payments are conducted on this site.</li>
              <li>Customers are advised to bring a valid prescription for prescription medicines.</li>
            </ul>
          </div>
        </div>
      </div>

      <?php if (!empty($pharmacy['ptr_ptc_applicable']) && (int)$pharmacy['ptr_ptc_applicable'] === 1): ?>
        <!-- Configurable Hospital Pharmacy PTR/PTC Disclosure Section -->
        <div class="medical-card p-4 mt-4 border-primary-subtle">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-hospital-fill text-primary fs-5"></i>
            <h5 class="mb-0 fw-bold">Hospital Pharmacy PTR / PTC Disclosure</h5>
          </div>
          <p class="text-secondary mb-0">
            <?= !empty($pharmacy['ptr_ptc_details']) ? nl2br(e($pharmacy['ptr_ptc_details'])) : 'Applicable hospital pharmacy PTR/PTC details are maintained by the administrator.' ?>
          </p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- D. Registered Pharmacist Details -->
  <section id="pharmacist" class="section-padding section-surface">
    <div class="container">
      <span class="section-eyebrow"><i class="bi bi-person-badge me-1"></i>Qualified Staff</span>
      <h2 class="section-title">Registered Pharmacist Details</h2>
      <p class="section-subtitle">
        Qualified and registered pharmacist(s) overseeing dispensing and pharmacy compliance.
      </p>

      <?php if (empty($pharmacists)): ?>
        <div class="medical-card p-4 text-center text-muted">
          <i class="bi bi-person-badge fs-2 d-block mb-2"></i>
          Registered pharmacist details have not been added yet. Please check back later or contact the pharmacy.
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($pharmacists as $ph): ?>
            <div class="col-md-6">
              <div class="medical-card p-4 h-100">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-4">
                  <?php if (!empty($ph['photo_path']) && file_exists(__DIR__ . '/' . $ph['photo_path'])): ?>
                    <img src="<?= e($ph['photo_path']) ?>" alt="Pharmacist <?= e($ph['full_name']) ?>" class="pharmacist-photo">
                  <?php else: ?>
                    <div class="pharmacist-placeholder">
                      <i class="bi bi-person-vcard"></i>
                    </div>
                  <?php endif; ?>
                  <div class="flex-grow-1">
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                      <h5 class="fw-bold mb-0"><?= e($ph['full_name']) ?></h5>
                      <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                        <i class="bi bi-patch-check-fill me-1"></i>Verified
                      </span>
                    </div>
                    <div class="text-muted small mb-2">Registered Pharmacist</div>
                    <div class="small mb-1">
                      <span class="fw-semibold text-secondary">Qualification:</span>
                      <?= e($ph['qualification']) ?>
                    </div>
                    <div class="small mb-1">
                      <span class="fw-semibold text-secondary">Registration No.:</span>
                      <?= e($ph['registration_number']) ?>
                    </div>
                    <?php if (!empty($ph['registration_authority'])): ?>
                      <div class="small">
                        <span class="fw-semibold text-secondary">Registration Authority:</span>
                        <?= e($ph['registration_authority']) ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- E. Medicine Stock Section -->
  <section id="medicine-stock" class="section-padding">
    <div class="container">
      <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
        <div>
          <span class="section-eyebrow"><i class="bi bi-capsule me-1"></i>Live Inventory</span>
          <h2 class="section-title">Available Medicine Stock</h2>
          <p class="section-subtitle mb-0">
            Search and filter medicines verified and updated by the pharmacy administrator.
          </p>
        </div>
        <div class="last-updated-banner d-flex align-items-center gap-2">
          <i class="bi bi-calendar2-check fs-5"></i>
          <div>
            <div class="small fw-semibold">Last Stock Updated</div>
            <div class="fw-bold"><?= e($lastUpdatedText) ?></div>
          </div>
        </div>
      </div>

      <div class="alert alert-light border d-flex align-items-center gap-2 small text-secondary mb-4">
        <i class="bi bi-shield-check text-success fs-5"></i>
        <span>
          Stock records are updated at least weekly and reflect information verified by the pharmacy administrator. This portal is for viewing stock availability only.
        </span>
      </div>

      <!-- Search & Filter Bar -->
      <div class="medical-card p-3 p-md-4 mb-4">
        <div class="row g-3 align-items-center">
          <div class="col-md-6">
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
              <input type="text" id="stockSearchInput" class="form-control" placeholder="Search by medicine name, generic name, or brand...">
            </div>
          </div>
          <div class="col-md-4">
            <select id="stockCategorySelect" class="form-select" aria-label="Filter by Medicine Category">
              <option value="0">All Categories</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>"><?= e($cat['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2 d-grid">
            <button type="button" id="stockResetBtn" class="btn btn-outline-secondary">
              <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
            </button>
          </div>
        </div>

        <!-- Quick Status Filter Pills -->
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
          <span class="small text-muted fw-semibold me-1">Quick Filter:</span>
          <button type="button" class="btn btn-sm status-pill active" data-status="">All</button>
          <button type="button" class="btn btn-sm status-pill" data-status="In Stock">
            <i class="bi bi-check-circle text-success me-1"></i>In Stock
          </button>
          <button type="button" class="btn btn-sm status-pill" data-status="Low Stock">
            <i class="bi bi-exclamation-triangle text-warning me-1"></i>Low Stock
          </button>
          <button type="button" class="btn btn-sm status-pill" data-status="Out of Stock">
            <i class="bi bi-x-circle text-danger me-1"></i>Out of Stock
          </button>
        </div>
      </div>

      <!-- Medicine Stock Table -->
      <div class="medical-card overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover table-medical mb-0">
            <thead>
              <tr>
                <th>S.No.</th>
                <th>Medicine Name</th>
                <th>Generic Name</th>
                <th>Brand Name</th>
                <th>Medicine Category</th>
                <th>Available Quantity</th>
                <th>MRP</th>
                <th>Stock Status</th>
              </tr>
            </thead>
            <tbody id="stockTableBody">
              <?php if (empty($medicines)): ?>
                <tr>
                  <td colspan="8" class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-4 d-block mb-2"></i>
                    No medicine stock records have been added yet.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($medicines as $index => $med): ?>
                  <tr>
                    <td class="text-muted"><?= $index + 1 ?></td>
                    <td class="fw-semibold"><?= e($med['medicine_name']) ?></td>
                    <td><?= e($med['generic_name']) ?></td>
                    <td><?= !empty($med['brand_name']) ? e($med['brand_name']) : '<span class="text-muted">-</span>' ?></td>
                    <td><span class="badge bg-light text-dark border"><?= e($med['category_name']) ?></span></td>
                    <td class="fw-semibold"><?= (int)$med['available_quantity'] ?></td>
                    <td>
                      <?= ($med['mrp'] !== null && (float)$med['mrp'] > 0) ? '₹' . number_format((float)$med['mrp'], 2) : '<span class="text-muted">N/A</span>' ?>
                    </td>
                    <td>
                      <span class="<?= e(stockStatusBadgeClass($med['stock_status'])) ?>">
                        <?= e($med['stock_status']) ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 p-3 border-top bg-light-subtle">
          <div id="stockResultsSummary" class="small text-muted">
            <?php if ($totalMedicines > 0): ?>
              Showing 1 to <?= min($perPage, $totalMedicines) ?> of <?= $totalMedicines ?> medicines
            <?php else: ?>
              Showing 0 medicines
            <?php endif; ?>
          </div>
          <nav id="stockPagination" aria-label="Medicine stock pagination">
            <?php if ($totalPages > 1): ?>
              <ul class="pagination pagination-sm mb-0 justify-content-center">
                <li class="page-item disabled"><button class="page-link" type="button">Previous</button></li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                  <li class="page-item <?= $i === 1 ? 'active' : '' ?>">
                    <button class="page-link" data-page="<?= $i ?>" type="button"><?= $i ?></button>
                  </li>
                <?php endfor; ?>
                <li class="page-item <?= $totalPages <= 1 ? 'disabled' : '' ?>">
                  <button class="page-link" data-page="2" type="button">Next</button>
                </li>
              </ul>
            <?php endif; ?>
          </nav>
        </div>
      </div>
    </div>
  </section>

  <!-- F. Contact Section -->
  <section id="contact" class="section-padding section-surface">
    <div class="container">
      <span class="section-eyebrow"><i class="bi bi-telephone me-1"></i>Reach Us</span>
      <h2 class="section-title">Contact Medical Store</h2>
      <p class="section-subtitle">Reach out to confirm medicine availability or visit our licensed premises.</p>

      <div class="row g-4">
        <div class="col-md-6 col-lg-3">
          <div class="medical-card p-4 h-100">
            <div class="hero-info-icon mb-3"><i class="bi bi-geo-alt"></i></div>
            <h6 class="fw-bold">Store Address</h6>
            <p class="small text-secondary mb-0">
              <?= !empty($pharmacy['licensed_address']) ? nl2br(e($pharmacy['licensed_address'])) : 'Address not configured yet.' ?>
            </p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="medical-card p-4 h-100">
            <div class="hero-info-icon mb-3"><i class="bi bi-telephone"></i></div>
            <h6 class="fw-bold">Contact Number</h6>
            <p class="small text-secondary mb-3">
              <?= !empty($pharmacy['contact_phone']) ? e($pharmacy['contact_phone']) : 'Phone not configured yet.' ?>
            </p>
            <?php if (!empty($pharmacy['contact_phone'])): ?>
              <a href="tel:<?= e(preg_replace('/\s+/', '', $pharmacy['contact_phone'])) ?>" class="btn btn-medical-primary btn-sm">
                <i class="bi bi-telephone-outbound me-1"></i>Call Now
              </a>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="medical-card p-4 h-100">
            <div class="hero-info-icon mb-3"><i class="bi bi-envelope"></i></div>
            <h6 class="fw-bold">Email Address</h6>
            <p class="small text-secondary mb-0">
              <?php if (!empty($pharmacy['contact_email'])): ?>
                <a href="mailto:<?= e($pharmacy['contact_email']) ?>" class="text-decoration-none">
                  <?= e($pharmacy['contact_email']) ?>
                </a>
              <?php else: ?>
                Email not configured yet.
              <?php endif; ?>
            </p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="medical-card p-4 h-100">
            <div class="hero-info-icon mb-3"><i class="bi bi-clock"></i></div>
            <h6 class="fw-bold">Opening &amp; Closing Hours</h6>
            <p class="small text-secondary mb-3">
              <?= !empty($pharmacy['opening_hours']) ? e($pharmacy['opening_hours']) : 'Hours not configured yet.' ?>
            </p>
            <?php if (!empty($pharmacy['google_maps_url'])): ?>
              <a href="<?= e($pharmacy['google_maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-medical-blue btn-sm">
                <i class="bi bi-map me-1"></i>Google Maps
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- G. Footer -->
  <footer class="footer-medical">
    <div class="container">
      <div class="row g-4 mb-4">
        <div class="col-lg-4">
          <h5 class="text-white fw-bold mb-2"><?= e($storeName) ?></h5>
          <p class="small mb-2">
            <?= !empty($pharmacy['licensed_address']) ? nl2br(e($pharmacy['licensed_address'])) : 'Licensed Medical Store, Uttar Pradesh, India' ?>
          </p>
          <?php if (!empty($pharmacy['drug_licence_number'])): ?>
            <p class="small mb-1">
              <strong class="text-white">Drug Licence No.:</strong> <?= e($pharmacy['drug_licence_number']) ?>
            </p>
          <?php endif; ?>
        </div>
        <div class="col-sm-6 col-lg-4">
          <h6 class="text-white fw-semibold mb-2">Contact Details</h6>
          <ul class="list-unstyled small mb-0">
            <li class="mb-1"><i class="bi bi-telephone me-2"></i><?= !empty($pharmacy['contact_phone']) ? e($pharmacy['contact_phone']) : 'Not set' ?></li>
            <li class="mb-1"><i class="bi bi-envelope me-2"></i><?= !empty($pharmacy['contact_email']) ? e($pharmacy['contact_email']) : 'Not set' ?></li>
            <li><i class="bi bi-clock me-2"></i><?= !empty($pharmacy['opening_hours']) ? e($pharmacy['opening_hours']) : 'Not set' ?></li>
          </ul>
        </div>
        <div class="col-sm-6 col-lg-4">
          <h6 class="text-white fw-semibold mb-2">Quick Links</h6>
          <ul class="list-unstyled small mb-0">
            <li class="mb-1"><a href="#home">Home</a></li>
            <li class="mb-1"><a href="#about">Pharmacy Information</a></li>
            <li class="mb-1"><a href="#pharmacist">Registered Pharmacist</a></li>
            <li class="mb-1"><a href="#medicine-stock">Medicine Stock</a></li>
            <li><a href="admin/login.php">Admin Login</a></li>
          </ul>
        </div>
      </div>

      <div class="disclaimer-box mb-3">
        <strong>Disclaimer:</strong> Medicine availability shown on this website is for public information only and may change during business hours. Customers are requested to confirm availability directly with the pharmacy before visiting. This website is an independent pharmacy information portal and is not an official government website.
      </div>

      <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-secondary pt-2 border-top border-secondary-subtle">
        <span>&copy; <?= date('Y') ?> <?= e($storeName) ?>. All rights reserved.</span>
        <span>Public Pharmacy Information &amp; Stock Disclosure Portal</span>
      </div>
    </div>
  </footer>

  <!-- Home Card Details Modal -->
  <div class="modal fade" id="homeInfoModal" tabindex="-1" aria-labelledby="homeInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-4">
        <div class="modal-header border-bottom bg-light-subtle">
          <div class="d-flex align-items-center gap-2">
            <span class="hero-info-icon" id="homeInfoModalIcon" style="width:36px;height:36px;font-size:1rem;">
              <i class="bi bi-info-circle"></i>
            </span>
            <div>
              <h5 class="modal-title fw-bold mb-0" id="homeInfoModalLabel">Store Details</h5>
              <small class="text-muted" id="homeInfoModalSub"><?= e($storeName) ?></small>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4" id="homeInfoModalBody"></div>
        <div class="modal-footer border-top bg-light-subtle" id="homeInfoModalFooter">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Back to Top Button -->
  <button type="button" id="backToTopBtn" class="btn btn-medical-primary back-to-top-btn shadow" aria-label="Back to top" title="Back to top">
    <i class="bi bi-arrow-up"></i>
  </button>

  <script>
    window.PHARMACY_CARD_DATA = <?= json_encode([
        'storeName'      => $storeName,
        'address'        => $pharmacy['licensed_address'] ?? '',
        'phone'          => $pharmacy['contact_phone'] ?? '',
        'email'          => $pharmacy['contact_email'] ?? '',
        'hours'          => $pharmacy['opening_hours'] ?? '',
        'mapsUrl'        => $pharmacy['google_maps_url'] ?? '',
        'licenceNo'      => $pharmacy['drug_licence_number'] ?? '',
        'licenceHolder'  => $pharmacy['licence_holder_name'] ?? '',
        'lastUpdated'    => $lastUpdatedText,
        'totalMedicines' => $totalMedicines,
        'inStock'        => $inStockCount,
        'lowStock'       => $lowStockCount,
        'outOfStock'     => $outOfStockCount,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/main.js"></script>
</body>
</html>
