<?php
/**
 * Admin Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();
$pdo = getDB();

// Handle "Mark Weekly Stock Verified" action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_weekly') {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $totalCount = (int)$pdo->query('SELECT COUNT(*) FROM medicines')->fetchColumn();
        logStockUpdate(
            $pdo,
            (int)$_SESSION['admin_id'],
            'Weekly Verification',
            $totalCount,
            'Administrator verified current stock availability'
        );
        setFlash('success', 'Weekly stock verification recorded.');
    }
    header('Location: dashboard.php');
    exit;
}

// Summary counts
$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total_medicines,
        SUM(CASE WHEN stock_status = 'In Stock' THEN 1 ELSE 0 END) AS in_stock,
        SUM(CASE WHEN stock_status = 'Low Stock' THEN 1 ELSE 0 END) AS low_stock,
        SUM(CASE WHEN stock_status = 'Out of Stock' THEN 1 ELSE 0 END) AS out_of_stock
     FROM medicines"
)->fetch();

$lastStockUpdate = getLastStockUpdate($pdo);
$weeklyDue = isWeeklyStockUpdateDue($lastStockUpdate);

// Recent stock update history
$recentUpdates = $pdo->query(
    'SELECT suh.*, a.full_name AS admin_name
     FROM stock_update_history suh
     LEFT JOIN admins a ON a.id = suh.updated_by
     ORDER BY suh.updated_at DESC, suh.id DESC
     LIMIT 6'
)->fetchAll();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/layout_top.php';
?>

<!-- Weekly Stock Update Reminder -->
<?php if ($weeklyDue): ?>
  <div class="alert alert-warning border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div class="d-flex align-items-start gap-3">
      <i class="bi bi-exclamation-triangle-fill fs-4 text-warning"></i>
      <div>
        <h6 class="fw-bold mb-1">Weekly Stock Update Reminder</h6>
        <p class="mb-0 small">
          Medicine stock must be updated or verified at least once every 7 days.
          Last update: <strong><?= e($lastStockUpdate ? formatDisplayDate($lastStockUpdate['updated_at']) : 'Never') ?></strong>.
        </p>
      </div>
    </div>
    <div class="d-flex gap-2 flex-shrink-0">
      <a href="medicines.php" class="btn btn-warning btn-sm fw-semibold">Update Stock</a>
      <form method="post" action="dashboard.php" class="d-inline">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="verify_weekly">
        <button type="submit" class="btn btn-outline-dark btn-sm">Mark Verified Now</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="alert alert-success border d-flex justify-content-between align-items-center mb-4">
    <div class="small">
      <i class="bi bi-check-circle-fill me-2"></i>
      <strong>Weekly Stock Status:</strong> Up to date. Last updated on <?= e(formatDisplayDate($lastStockUpdate['updated_at'])) ?>.
    </div>
  </div>
<?php endif; ?>

<!-- Summary Cards (Clickable for Details) -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl">
    <div class="stat-card stat-card-interactive stat-accent-primary h-100" role="button" tabindex="0"
         data-card-type="medicines" data-card-status="" data-card-title="All Listed Medicines">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Total Medicines</div>
          <div class="fs-3 fw-bold mt-1"><?= (int)($stats['total_medicines'] ?? 0) ?></div>
        </div>
        <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-capsule"></i></span>
      </div>
      <div class="stat-card-footer mt-3 pt-2 border-top d-flex justify-content-between align-items-center small text-primary fw-medium">
        <span>View all medicines</span>
        <i class="bi bi-arrow-right"></i>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl">
    <div class="stat-card stat-card-interactive stat-accent-success h-100" role="button" tabindex="0"
         data-card-type="medicines" data-card-status="In Stock" data-card-title="In Stock Medicines">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">In Stock</div>
          <div class="fs-3 fw-bold text-success mt-1"><?= (int)($stats['in_stock'] ?? 0) ?></div>
        </div>
        <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-check-circle"></i></span>
      </div>
      <div class="stat-card-footer mt-3 pt-2 border-top d-flex justify-content-between align-items-center small text-success fw-medium">
        <span>View in-stock items</span>
        <i class="bi bi-arrow-right"></i>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl">
    <div class="stat-card stat-card-interactive stat-accent-warning h-100" role="button" tabindex="0"
         data-card-type="medicines" data-card-status="Low Stock" data-card-title="Low Stock Alert Medicines">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Low Stock</div>
          <div class="fs-3 fw-bold text-warning mt-1"><?= (int)($stats['low_stock'] ?? 0) ?></div>
        </div>
        <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-exclamation-triangle"></i></span>
      </div>
      <div class="stat-card-footer mt-3 pt-2 border-top d-flex justify-content-between align-items-center small text-warning-emphasis fw-medium">
        <span>Check low stock</span>
        <i class="bi bi-arrow-right"></i>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl">
    <div class="stat-card stat-card-interactive stat-accent-danger h-100" role="button" tabindex="0"
         data-card-type="medicines" data-card-status="Out of Stock" data-card-title="Out of Stock Medicines">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Out of Stock</div>
          <div class="fs-3 fw-bold text-danger mt-1"><?= (int)($stats['out_of_stock'] ?? 0) ?></div>
        </div>
        <span class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-x-circle"></i></span>
      </div>
      <div class="stat-card-footer mt-3 pt-2 border-top d-flex justify-content-between align-items-center small text-danger fw-medium">
        <span>View out-of-stock</span>
        <i class="bi bi-arrow-right"></i>
      </div>
    </div>
  </div>

  <div class="col-sm-12 col-xl">
    <div class="stat-card stat-card-interactive stat-accent-info h-100" role="button" tabindex="0"
         data-card-type="updates" data-card-status="" data-card-title="Recent Stock Update History">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="small text-muted fw-semibold">Last Stock Update</div>
          <div class="fw-bold mt-2 small">
            <?= e($lastStockUpdate ? formatDisplayDate($lastStockUpdate['updated_at'], 'd M Y') : 'Not yet updated') ?>
          </div>
        </div>
        <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-calendar2-check"></i></span>
      </div>
      <div class="stat-card-footer mt-3 pt-2 border-top d-flex justify-content-between align-items-center small text-info-emphasis fw-medium">
        <span>View update log</span>
        <i class="bi bi-arrow-right"></i>
      </div>
    </div>
  </div>
</div>

<!-- Quick Actions & Recent History -->
<div class="row g-4">
  <div class="col-lg-4">
    <div class="medical-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Quick Actions</h6>
        <span class="badge bg-light text-muted border">Shortcuts</span>
      </div>
      <div class="d-grid gap-2">
        <a href="medicines.php" class="admin-action-link d-flex align-items-center justify-content-between">
          <span><i class="bi bi-plus-circle text-primary me-2"></i>Manage Medicine Stock</span>
          <i class="bi bi-chevron-right small text-muted"></i>
        </a>
        <a href="pharmacy.php" class="admin-action-link d-flex align-items-center justify-content-between">
          <span><i class="bi bi-building text-success me-2"></i>Update Pharmacy Details</span>
          <i class="bi bi-chevron-right small text-muted"></i>
        </a>
        <a href="pharmacists.php" class="admin-action-link d-flex align-items-center justify-content-between">
          <span><i class="bi bi-person-badge text-info me-2"></i>Manage Pharmacists</span>
          <i class="bi bi-chevron-right small text-muted"></i>
        </a>
        <a href="stock_updates.php" class="admin-action-link d-flex align-items-center justify-content-between">
          <span><i class="bi bi-file-earmark-spreadsheet text-warning me-2"></i>CSV Import / Export</span>
          <i class="bi bi-chevron-right small text-muted"></i>
        </a>
        <a href="qrcode.php" class="admin-action-link d-flex align-items-center justify-content-between">
          <span><i class="bi bi-qr-code text-dark me-2"></i>Print Shop QR Code</span>
          <i class="bi bi-chevron-right small text-muted"></i>
        </a>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="medical-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Recent Stock Updates</h6>
        <a href="stock_updates.php" class="small text-decoration-none">View All</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
          <thead>
            <tr>
              <th>Date &amp; Time</th>
              <th>Type</th>
              <th>Items</th>
              <th>Updated By</th>
              <th>Notes</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentUpdates)): ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-3">No stock updates recorded yet.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentUpdates as $item): ?>
                <tr>
                  <td class="small"><?= e(formatDisplayDate($item['updated_at'])) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= e($item['update_type']) ?></span></td>
                  <td><?= (int)$item['items_affected'] ?></td>
                  <td class="small"><?= e($item['admin_name'] ?? 'System') ?></td>
                  <td class="small text-muted"><?= e($item['notes'] ?? '') ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Card Details Modal -->
<div class="modal fade" id="dashboardCardModal" tabindex="-1" aria-labelledby="dashboardCardModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header border-bottom bg-light-subtle">
        <div>
          <h5 class="modal-title fw-bold mb-0" id="dashboardCardModalLabel">Card Details</h5>
          <small class="text-muted" id="dashboardCardModalSubtitle">Loading records...</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <div id="modalSearchWrap" class="mb-3 d-none">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="modalSearchInput" class="form-control" placeholder="Search within these medicines...">
          </div>
        </div>
        <div id="dashboardCardModalBody">
          <div class="text-center py-5 text-muted">
            <div class="spinner-border text-primary mb-2" role="status"></div>
            <div>Loading details...</div>
          </div>
        </div>
        <nav id="dashboardCardModalPagination" class="mt-3" aria-label="Modal pagination"></nav>
      </div>
      <div class="modal-footer border-top bg-light-subtle justify-content-between">
        <span class="small text-muted" id="dashboardCardModalSummary"></span>
        <div class="d-flex gap-2">
          <a href="medicines.php" id="dashboardCardModalManageLink" class="btn btn-medical-primary btn-sm">
            <i class="bi bi-pencil-square me-1"></i>Open Full Manager
          </a>
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const modalEl = document.getElementById('dashboardCardModal');
  if (!modalEl || typeof bootstrap === 'undefined') return;

  const modal = new bootstrap.Modal(modalEl);
  const modalTitle = document.getElementById('dashboardCardModalLabel');
  const modalSubtitle = document.getElementById('dashboardCardModalSubtitle');
  const modalBody = document.getElementById('dashboardCardModalBody');
  const modalPagination = document.getElementById('dashboardCardModalPagination');
  const modalSummary = document.getElementById('dashboardCardModalSummary');
  const modalManageLink = document.getElementById('dashboardCardModalManageLink');
  const modalSearchWrap = document.getElementById('modalSearchWrap');
  const modalSearchInput = document.getElementById('modalSearchInput');

  const recentUpdatesData = <?= json_encode($recentUpdates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

  let activeStatus = '';
  let activePage = 1;
  let searchTimer = null;

  function esc(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function statusBadge(status) {
    if (status === 'In Stock') return '<span class="badge-in-stock">In Stock</span>';
    if (status === 'Low Stock') return '<span class="badge-low-stock">Low Stock</span>';
    return '<span class="badge-out-stock">Out of Stock</span>';
  }

  function renderUpdates() {
    modalSearchWrap.classList.add('d-none');
    modalPagination.innerHTML = '';
    modalManageLink.href = 'stock_updates.php';
    modalManageLink.innerHTML = '<i class="bi bi-clock-history me-1"></i>Open Stock Updates & CSV';
    modalSubtitle.textContent = 'Latest stock verification and update logs';

    if (!recentUpdatesData || recentUpdatesData.length === 0) {
      modalBody.innerHTML = '<div class="text-center py-4 text-muted">No stock update logs recorded yet.</div>';
      modalSummary.textContent = '0 logs';
      return;
    }

    const rowsHtml = recentUpdatesData.map(item => `
      <tr>
        <td class="small">${esc(item.updated_at)}</td>
        <td><span class="badge bg-light text-dark border">${esc(item.update_type)}</span></td>
        <td class="fw-semibold">${Number(item.items_affected || 0)}</td>
        <td class="small">${esc(item.admin_name || 'System')}</td>
        <td class="small text-muted">${esc(item.notes || '-')}</td>
      </tr>
    `).join('');

    modalBody.innerHTML = `
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Date &amp; Time</th>
              <th>Type</th>
              <th>Items Affected</th>
              <th>Updated By</th>
              <th>Notes</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>
      </div>`;
    modalSummary.textContent = `Showing latest ${recentUpdatesData.length} update(s)`;
  }

  async function loadMedicinesModal() {
    modalSearchWrap.classList.remove('d-none');
    modalManageLink.href = 'medicines.php';
    modalManageLink.innerHTML = '<i class="bi bi-pencil-square me-1"></i>Manage Medicine Stock';
    modalBody.innerHTML = `
      <div class="text-center py-4 text-muted">
        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
        Loading medicines...
      </div>`;

    const params = new URLSearchParams({
      search: modalSearchInput.value.trim(),
      status: activeStatus,
      page: String(activePage),
    });

    try {
      const res = await fetch('../api/medicines.php?' + params.toString());
      const data = await res.json();
      if (!data.success) throw new Error('Failed');

      const rows = data.medicines || [];
      if (rows.length === 0) {
        modalBody.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox fs-3 d-block mb-2"></i>No medicines found in this category.</div>';
        modalSummary.textContent = 'Showing 0 medicines';
        modalPagination.innerHTML = '';
        return;
      }

      const startSerial = (data.page - 1) * data.per_page;
      const rowsHtml = rows.map((m, idx) => {
        const mrp = m.mrp !== null && Number(m.mrp) > 0 ? '₹' + Number(m.mrp).toFixed(2) : '<span class="text-muted">N/A</span>';
        return `
          <tr>
            <td class="text-muted">${startSerial + idx + 1}</td>
            <td class="fw-semibold">${esc(m.medicine_name)}</td>
            <td>${esc(m.generic_name)}</td>
            <td>${m.brand_name ? esc(m.brand_name) : '<span class="text-muted">-</span>'}</td>
            <td><span class="badge bg-light text-dark border">${esc(m.category_name)}</span></td>
            <td class="fw-semibold">${Number(m.available_quantity)}</td>
            <td>${mrp}</td>
            <td>${statusBadge(m.stock_status)}</td>
            <td class="text-end">
              <a href="medicines.php?edit=${Number(m.id)}" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
            </td>
          </tr>`;
      }).join('');

      modalBody.innerHTML = `
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Medicine Name</th>
                <th>Generic Name</th>
                <th>Brand</th>
                <th>Category</th>
                <th>Qty</th>
                <th>MRP</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>${rowsHtml}</tbody>
          </table>
        </div>`;

      const from = startSerial + 1;
      const to = startSerial + rows.length;
      modalSummary.textContent = `Showing ${from} to ${to} of ${data.total} medicines`;
      modalSubtitle.textContent = activeStatus ? `Filtered by: ${activeStatus}` : 'All listed medicines in inventory';

      if (data.total_pages > 1) {
        let pHtml = '<ul class="pagination pagination-sm mb-0 justify-content-center">';
        pHtml += `<li class="page-item ${data.page <= 1 ? 'disabled' : ''}">
          <button class="page-link" type="button" data-mpage="${data.page - 1}" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
        </li>`;
        for (let i = 1; i <= data.total_pages; i++) {
          if (i === 1 || i === data.total_pages || Math.abs(i - data.page) <= 2) {
            pHtml += `<li class="page-item ${i === data.page ? 'active' : ''}">
              <button class="page-link" type="button" data-mpage="${i}">${i}</button>
            </li>`;
          } else if (Math.abs(i - data.page) === 3) {
            pHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
          }
        }
        pHtml += `<li class="page-item ${data.page >= data.total_pages ? 'disabled' : ''}">
          <button class="page-link" type="button" data-mpage="${data.page + 1}" ${data.page >= data.total_pages ? 'disabled' : ''}>Next</button>
        </li>`;
        pHtml += '</ul>';
        modalPagination.innerHTML = pHtml;
      } else {
        modalPagination.innerHTML = '';
      }
    } catch (err) {
      modalBody.innerHTML = '<div class="alert alert-danger mb-0">Unable to load details. Please try again.</div>';
    }
  }

  modalPagination.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-mpage]');
    if (!btn || btn.disabled) return;
    const target = parseInt(btn.getAttribute('data-mpage'), 10);
    if (!Number.isNaN(target) && target >= 1 && target !== activePage) {
      activePage = target;
      loadMedicinesModal();
    }
  });

  modalSearchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      activePage = 1;
      loadMedicinesModal();
    }, 250);
  });

  document.querySelectorAll('.stat-card-interactive').forEach(card => {
    const openCard = () => {
      const type = card.getAttribute('data-card-type');
      const status = card.getAttribute('data-card-status') || '';
      const title = card.getAttribute('data-card-title') || 'Details';

      modalTitle.textContent = title;
      modalSearchInput.value = '';
      activeStatus = status;
      activePage = 1;

      modal.show();
      if (type === 'updates') {
        renderUpdates();
      } else {
        loadMedicinesModal();
      }
    };

    card.addEventListener('click', openCard);
    card.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openCard();
      }
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
