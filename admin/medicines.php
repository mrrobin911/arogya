<?php
/**
 * Admin: Manage Medicine Stock & Categories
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
$editMedicine = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';

        // Add new category
        if ($action === 'add_category') {
            $catName = trim((string)($_POST['category_name'] ?? ''));
            if ($catName === '') {
                $errors[] = 'Category name cannot be empty.';
            } else {
                try {
                    $stmt = $pdo->prepare('INSERT INTO medicine_categories (category_name) VALUES (:name)');
                    $stmt->execute([':name' => $catName]);
                    setFlash('success', 'Category "' . $catName . '" added.');
                    header('Location: medicines.php');
                    exit;
                } catch (PDOException $e) {
                    $errors[] = 'Category already exists or could not be added.';
                }
            }
        }

        // Delete medicine
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT medicine_name FROM medicines WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $medName = $stmt->fetchColumn();

            if ($medName !== false) {
                $del = $pdo->prepare('DELETE FROM medicines WHERE id = :id');
                $del->execute([':id' => $id]);
                logStockUpdate($pdo, (int)$_SESSION['admin_id'], 'Manual Delete', 1, 'Deleted medicine: ' . $medName);
                setFlash('success', 'Medicine deleted.');
            }
            header('Location: medicines.php');
            exit;
        }

        // Save (Add or Edit) medicine
        if ($action === 'save') {
            $id            = (int)($_POST['id'] ?? 0);
            $medicineName  = trim((string)($_POST['medicine_name'] ?? ''));
            $genericName   = trim((string)($_POST['generic_name'] ?? ''));
            $brandName     = trim((string)($_POST['brand_name'] ?? ''));
            $categoryId    = (int)($_POST['category_id'] ?? 0);
            $quantity      = max(0, (int)($_POST['available_quantity'] ?? 0));
            $lowLimitRaw   = trim((string)($_POST['low_stock_limit'] ?? ''));
            $lowLimit      = $lowLimitRaw !== '' ? max(1, (int)$lowLimitRaw) : null;
            $mrpRaw        = trim((string)($_POST['mrp'] ?? ''));
            $mrp           = $mrpRaw !== '' ? round((float)$mrpRaw, 2) : null;

            if ($medicineName === '') {
                $errors[] = 'Medicine Name is required.';
            }
            if ($genericName === '') {
                $errors[] = 'Generic Name is required.';
            }
            if ($categoryId <= 0) {
                $errors[] = 'Please select a Medicine Category.';
            }
            if ($mrp !== null && $mrp < 0) {
                $errors[] = 'MRP cannot be negative.';
            }

            if (empty($errors)) {
                $effectiveLimit = $lowLimit ?? $globalThreshold;
                $stockStatus = calculateStockStatus($quantity, $effectiveLimit);

                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE medicines SET
                            medicine_name = :medicine_name,
                            generic_name = :generic_name,
                            brand_name = :brand_name,
                            category_id = :category_id,
                            available_quantity = :available_quantity,
                            low_stock_limit = :low_stock_limit,
                            mrp = :mrp,
                            stock_status = :stock_status
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':medicine_name'      => $medicineName,
                        ':generic_name'       => $genericName,
                        ':brand_name'         => $brandName,
                        ':category_id'        => $categoryId,
                        ':available_quantity' => $quantity,
                        ':low_stock_limit'    => $lowLimit,
                        ':mrp'                => $mrp,
                        ':stock_status'       => $stockStatus,
                        ':id'                 => $id,
                    ]);
                    logStockUpdate($pdo, (int)$_SESSION['admin_id'], 'Manual Edit', 1, 'Updated: ' . $medicineName);
                    setFlash('success', 'Medicine updated. Stock status automatically set to "' . $stockStatus . '".');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO medicines
                            (medicine_name, generic_name, brand_name, category_id, available_quantity, low_stock_limit, mrp, stock_status)
                         VALUES
                            (:medicine_name, :generic_name, :brand_name, :category_id, :available_quantity, :low_stock_limit, :mrp, :stock_status)'
                    );
                    $stmt->execute([
                        ':medicine_name'      => $medicineName,
                        ':generic_name'       => $genericName,
                        ':brand_name'         => $brandName,
                        ':category_id'        => $categoryId,
                        ':available_quantity' => $quantity,
                        ':low_stock_limit'    => $lowLimit,
                        ':mrp'                => $mrp,
                        ':stock_status'       => $stockStatus,
                    ]);
                    logStockUpdate($pdo, (int)$_SESSION['admin_id'], 'Manual Add', 1, 'Added: ' . $medicineName);
                    setFlash('success', 'Medicine added. Stock status automatically set to "' . $stockStatus . '".');
                }
                header('Location: medicines.php');
                exit;
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM medicines WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int)$_GET['edit']]);
    $editMedicine = $stmt->fetch() ?: null;
}

$categories = $pdo->query('SELECT * FROM medicine_categories ORDER BY category_name ASC')->fetchAll();

// Filter medicines in admin table
$search = trim((string)($_GET['search'] ?? ''));
$filterCat = (int)($_GET['category'] ?? 0);
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(m.medicine_name LIKE :s1 OR m.generic_name LIKE :s2 OR m.brand_name LIKE :s3)';
    $like = '%' . $search . '%';
    $params[':s1'] = $like;
    $params[':s2'] = $like;
    $params[':s3'] = $like;
}
if ($filterCat > 0) {
    $where[] = 'm.category_id = :cat';
    $params[':cat'] = $filterCat;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$stmtList = $pdo->prepare(
    "SELECT m.*, c.category_name
     FROM medicines m
     INNER JOIN medicine_categories c ON c.id = m.category_id
     $whereSql
     ORDER BY m.updated_at DESC, m.medicine_name ASC"
);
$stmtList->execute($params);
$medicines = $stmtList->fetchAll();

$pageTitle = 'Manage Medicine Stock';
$activePage = 'medicines';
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

<div class="row g-4">
  <!-- Add / Edit Medicine Form -->
  <div class="col-lg-4">
    <div class="medical-card p-4 mb-4">
      <h6 class="fw-bold mb-3"><?= $editMedicine ? 'Edit Medicine' : 'Add New Medicine' ?></h6>
      <form method="post" action="medicines.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editMedicine['id'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Medicine Name *</label>
          <input type="text" name="medicine_name" class="form-control" value="<?= e($editMedicine['medicine_name'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Generic Name *</label>
          <input type="text" name="generic_name" class="form-control" value="<?= e($editMedicine['generic_name'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Brand Name</label>
          <input type="text" name="brand_name" class="form-control" value="<?= e($editMedicine['brand_name'] ?? '') ?>">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Medicine Category *</label>
          <select name="category_id" class="form-select" required>
            <option value="">Select Category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= ((int)($editMedicine['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                <?= e($cat['category_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold">Available Qty *</label>
            <input type="number" name="available_quantity" class="form-control" min="0" value="<?= (int)($editMedicine['available_quantity'] ?? 0) ?>" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">MRP (₹)</label>
            <input type="number" step="0.01" min="0" name="mrp" class="form-control" value="<?= isset($editMedicine['mrp']) ? e((string)$editMedicine['mrp']) : '' ?>" placeholder="Optional">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Custom Low-Stock Limit (Optional)</label>
          <input type="number" min="1" name="low_stock_limit" class="form-control" value="<?= isset($editMedicine['low_stock_limit']) ? e((string)$editMedicine['low_stock_limit']) : '' ?>" placeholder="Default: <?= $globalThreshold ?>">
          <div class="form-text">Stock status (In Stock / Low Stock / Out of Stock) is calculated automatically.</div>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-medical-primary">
            <i class="bi bi-save me-1"></i><?= $editMedicine ? 'Update Medicine' : 'Add Medicine' ?>
          </button>
          <?php if ($editMedicine): ?>
            <a href="medicines.php" class="btn btn-outline-secondary">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- Quick Add Category -->
    <div class="medical-card p-4">
      <h6 class="fw-bold mb-2">Add Medicine Category</h6>
      <form method="post" action="medicines.php" class="d-flex gap-2">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add_category">
        <input type="text" name="category_name" class="form-control form-control-sm" placeholder="New category name" required>
        <button type="submit" class="btn btn-outline-primary btn-sm text-nowrap">Add</button>
      </form>
    </div>
  </div>

  <!-- Medicine Stock Table -->
  <div class="col-lg-8">
    <div class="medical-card p-4">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <h6 class="fw-bold mb-0">Medicine Inventory (<?= count($medicines) ?>)</h6>
        <form method="get" action="medicines.php" class="d-flex gap-2">
          <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="<?= e($search) ?>">
          <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= $filterCat === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['category_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>Medicine</th>
              <th>Category</th>
              <th>Qty</th>
              <th>MRP</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($medicines)): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-4">No medicines found.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($medicines as $med): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= e($med['medicine_name']) ?></div>
                    <div class="small text-muted">
                      <?= e($med['generic_name']) ?>
                      <?= !empty($med['brand_name']) ? ' &bull; ' . e($med['brand_name']) : '' ?>
                    </div>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= e($med['category_name']) ?></span></td>
                  <td class="fw-semibold"><?= (int)$med['available_quantity'] ?></td>
                  <td><?= ($med['mrp'] !== null && (float)$med['mrp'] > 0) ? '₹' . number_format((float)$med['mrp'], 2) : '-' ?></td>
                  <td>
                    <span class="<?= e(stockStatusBadgeClass($med['stock_status'])) ?>">
                      <?= e($med['stock_status']) ?>
                    </span>
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="medicines.php?edit=<?= (int)$med['id'] ?>" class="btn btn-sm btn-outline-primary">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <form method="post" action="medicines.php" class="d-inline" onsubmit="return confirm('Delete this medicine?');">
                      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$med['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
