<?php
/**
 * Admin: Stock Update History, CSV Export & CSV Bulk Import
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();
$pdo = getDB();
$pharmacy = getPharmacyDetails($pdo);
$globalThreshold = max(1, (int)($pharmacy['low_stock_threshold'] ?? 10));
$errors = [];

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rows = $pdo->query(
        'SELECT m.medicine_name, m.generic_name, m.brand_name, c.category_name,
                m.available_quantity, m.low_stock_limit, m.mrp, m.stock_status
         FROM medicines m
         INNER JOIN medicine_categories c ON c.id = m.category_id
         ORDER BY m.medicine_name ASC'
    )->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="medicine_stock_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['medicine_name', 'generic_name', 'brand_name', 'category_name', 'available_quantity', 'low_stock_limit', 'mrp', 'stock_status']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['medicine_name'],
            $r['generic_name'],
            $r['brand_name'],
            $r['category_name'],
            $r['available_quantity'],
            $r['low_stock_limit'] ?? '',
            $r['mrp'] ?? '',
            $r['stock_status'],
        ]);
    }
    fclose($out);
    exit;
}

// Handle Sample CSV Template Download
if (isset($_GET['export']) && $_GET['export'] === 'template') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="medicine_import_template.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['medicine_name', 'generic_name', 'brand_name', 'category_name', 'available_quantity', 'low_stock_limit', 'mrp']);
    fclose($out);
    exit;
}

// Handle CSV Bulk Import
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_csv') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please select a valid CSV file to upload.';
    } else {
        $ext = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            $errors[] = 'Only .csv files are allowed.';
        } else {
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            if ($handle === false) {
                $errors[] = 'Unable to read the uploaded CSV file.';
            } else {
                $header = fgetcsv($handle);
                if (!$header) {
                    $errors[] = 'The CSV file is empty.';
                } else {
                    // Normalize header names
                    $headerMap = [];
                    foreach ($header as $idx => $col) {
                        $clean = strtolower(trim((string)preg_replace('/^\xEF\xBB\xBF/', '', $col)));
                        $headerMap[$clean] = $idx;
                    }

                    if (!isset($headerMap['medicine_name'], $headerMap['generic_name'], $headerMap['available_quantity'])) {
                        $errors[] = 'CSV must contain at least: medicine_name, generic_name, available_quantity.';
                    } else {
                        // Load existing categories
                        $catStmt = $pdo->query('SELECT id, LOWER(category_name) AS lname FROM medicine_categories');
                        $categoriesMap = [];
                        foreach ($catStmt->fetchAll() as $c) {
                            $categoriesMap[$c['lname']] = (int)$c['id'];
                        }

                        $insertCat = $pdo->prepare('INSERT INTO medicine_categories (category_name) VALUES (:name)');
                        $findMed = $pdo->prepare('SELECT id FROM medicines WHERE LOWER(medicine_name) = LOWER(:name) AND LOWER(generic_name) = LOWER(:gen) LIMIT 1');
                        $updateMed = $pdo->prepare(
                            'UPDATE medicines SET
                                brand_name = :brand_name,
                                category_id = :category_id,
                                available_quantity = :available_quantity,
                                low_stock_limit = :low_stock_limit,
                                mrp = :mrp,
                                stock_status = :stock_status
                             WHERE id = :id'
                        );
                        $insertMed = $pdo->prepare(
                            'INSERT INTO medicines
                                (medicine_name, generic_name, brand_name, category_id, available_quantity, low_stock_limit, mrp, stock_status)
                             VALUES
                                (:medicine_name, :generic_name, :brand_name, :category_id, :available_quantity, :low_stock_limit, :mrp, :stock_status)'
                        );

                        $affected = 0;
                        $pdo->beginTransaction();
                        try {
                            while (($row = fgetcsv($handle)) !== false) {
                                $medName = trim((string)($row[$headerMap['medicine_name']] ?? ''));
                                $genName = trim((string)($row[$headerMap['generic_name']] ?? ''));
                                if ($medName === '' || $genName === '') {
                                    continue;
                                }

                                $brandName = isset($headerMap['brand_name']) ? trim((string)($row[$headerMap['brand_name']] ?? '')) : '';
                                $catName   = isset($headerMap['category_name']) ? trim((string)($row[$headerMap['category_name']] ?? '')) : 'Other';
                                if ($catName === '') {
                                    $catName = 'Other';
                                }

                                $catKey = strtolower($catName);
                                if (!isset($categoriesMap[$catKey])) {
                                    $insertCat->execute([':name' => $catName]);
                                    $categoriesMap[$catKey] = (int)$pdo->lastInsertId();
                                }
                                $catId = $categoriesMap[$catKey];

                                $qty = max(0, (int)($row[$headerMap['available_quantity']] ?? 0));
                                $limitRaw = isset($headerMap['low_stock_limit']) ? trim((string)($row[$headerMap['low_stock_limit']] ?? '')) : '';
                                $lowLimit = $limitRaw !== '' ? max(1, (int)$limitRaw) : null;
                                $mrpRaw = isset($headerMap['mrp']) ? trim((string)($row[$headerMap['mrp']] ?? '')) : '';
                                $mrp = ($mrpRaw !== '' && is_numeric($mrpRaw)) ? round((float)$mrpRaw, 2) : null;

                                $status = calculateStockStatus($qty, $lowLimit ?? $globalThreshold);

                                $findMed->execute([':name' => $medName, ':gen' => $genName]);
                                $existingId = $findMed->fetchColumn();

                                if ($existingId) {
                                    $updateMed->execute([
                                        ':brand_name'         => $brandName,
                                        ':category_id'        => $catId,
                                        ':available_quantity' => $qty,
                                        ':low_stock_limit'    => $lowLimit,
                                        ':mrp'                => $mrp,
                                        ':stock_status'       => $status,
                                        ':id'                 => (int)$existingId,
                                    ]);
                                } else {
                                    $insertMed->execute([
                                        ':medicine_name'      => $medName,
                                        ':generic_name'       => $genName,
                                        ':brand_name'         => $brandName,
                                        ':category_id'        => $catId,
                                        ':available_quantity' => $qty,
                                        ':low_stock_limit'    => $lowLimit,
                                        ':mrp'                => $mrp,
                                        ':stock_status'       => $status,
                                    ]);
                                }
                                $affected++;
                            }

                            logStockUpdate($pdo, (int)$_SESSION['admin_id'], 'CSV Import', $affected, 'Bulk CSV import/update');
                            $pdo->commit();
                            fclose($handle);
                            setFlash('success', "CSV import completed: {$affected} medicine record(s) processed.");
                            header('Location: stock_updates.php');
                            exit;
                        } catch (Throwable $e) {
                            $pdo->rollBack();
                            fclose($handle);
                            $errors[] = 'Error processing CSV file: ' . $e->getMessage();
                        }
                    }
                }
            }
        }
    }
}

$history = $pdo->query(
    'SELECT suh.*, a.full_name AS admin_name
     FROM stock_update_history suh
     LEFT JOIN admins a ON a.id = suh.updated_by
     ORDER BY suh.updated_at DESC, suh.id DESC
     LIMIT 50'
)->fetchAll();

$pageTitle = 'Stock Updates & CSV Management';
$activePage = 'stock_updates';
require_once __DIR__ . '/includes/layout_top.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul class="mb-0 small">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="row g-4 mb-4">
  <!-- Export CSV -->
  <div class="col-md-6">
    <div class="medical-card p-4 h-100">
      <h6 class="fw-bold mb-2"><i class="bi bi-download me-2 text-primary"></i>Export Medicine Stock (CSV)</h6>
      <p class="small text-muted mb-3">
        Download the complete medicine inventory as a CSV spreadsheet for backup, inspection, or bulk editing.
      </p>
      <div class="d-flex flex-wrap gap-2">
        <a href="stock_updates.php?export=csv" class="btn btn-medical-primary btn-sm">
          <i class="bi bi-file-earmark-arrow-down me-1"></i>Export Current Stock CSV
        </a>
        <a href="stock_updates.php?export=template" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-file-earmark-text me-1"></i>Download Blank CSV Template
        </a>
      </div>
    </div>
  </div>

  <!-- Import CSV -->
  <div class="col-md-6">
    <div class="medical-card p-4 h-100">
      <h6 class="fw-bold mb-2"><i class="bi bi-upload me-2 text-success"></i>Bulk Import / Update Stock (CSV)</h6>
      <p class="small text-muted mb-3">
        Upload a CSV with columns: <code>medicine_name, generic_name, brand_name, category_name, available_quantity, low_stock_limit, mrp</code>.
      </p>
      <form method="post" action="stock_updates.php" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row gap-2">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="import_csv">
        <input type="file" name="csv_file" class="form-control form-control-sm" accept=".csv" required>
        <button type="submit" class="btn btn-medical-blue btn-sm text-nowrap">
          <i class="bi bi-cloud-upload me-1"></i>Import CSV
        </button>
      </form>
    </div>
  </div>
</div>

<!-- Stock Update History -->
<div class="medical-card p-4">
  <h6 class="fw-bold mb-3">Stock Update History (Last 50 Entries)</h6>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Date &amp; Time</th>
          <th>Update Type</th>
          <th>Items Affected</th>
          <th>Updated By</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($history)): ?>
          <tr>
            <td colspan="5" class="text-center text-muted py-4">No stock updates recorded yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($history as $h): ?>
            <tr>
              <td class="small"><?= e(formatDisplayDate($h['updated_at'])) ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($h['update_type']) ?></span></td>
              <td class="fw-semibold"><?= (int)$h['items_affected'] ?></td>
              <td class="small"><?= e($h['admin_name'] ?? 'System') ?></td>
              <td class="small text-muted"><?= e($h['notes'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
