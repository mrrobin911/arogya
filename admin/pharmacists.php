<?php
/**
 * Admin: Manage Registered Pharmacists
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();
$pdo = getDB();
$errors = [];
$editPharmacist = null;

/**
 * Validate and save an uploaded pharmacist photograph.
 */
function handlePharmacistPhotoUpload(array $file, ?string $existingPath = null): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => $existingPath, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => $existingPath, 'error' => 'Failed to upload image.'];
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        return ['path' => $existingPath, 'error' => 'Photograph must be 2 MB or smaller.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['path' => $existingPath, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
    }

    $uploadDir = __DIR__ . '/../assets/uploads/pharmacists/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'pharmacist_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['path' => $existingPath, 'error' => 'Unable to save uploaded image.'];
    }

    // Remove old file if replacing
    if ($existingPath && file_exists(__DIR__ . '/../' . $existingPath)) {
        @unlink(__DIR__ . '/../' . $existingPath);
    }

    return ['path' => 'assets/uploads/pharmacists/' . $filename, 'error' => null];
}

// Handle POST actions (Add, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT photo_path FROM pharmacists WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();

            if ($row) {
                if (!empty($row['photo_path']) && file_exists(__DIR__ . '/../' . $row['photo_path'])) {
                    @unlink(__DIR__ . '/../' . $row['photo_path']);
                }
                $del = $pdo->prepare('DELETE FROM pharmacists WHERE id = :id');
                $del->execute([':id' => $id]);
                setFlash('success', 'Pharmacist record deleted.');
            }
            header('Location: pharmacists.php');
            exit;
        }

        if ($action === 'save') {
            $id         = (int)($_POST['id'] ?? 0);
            $fullName   = trim((string)($_POST['full_name'] ?? ''));
            $qual       = trim((string)($_POST['qualification'] ?? ''));
            $regNumber  = trim((string)($_POST['registration_number'] ?? ''));
            $regAuth    = trim((string)($_POST['registration_authority'] ?? ''));
            $isActive   = isset($_POST['is_active']) ? 1 : 0;

            if ($fullName === '') {
                $errors[] = 'Pharmacist Name is required.';
            }
            if ($qual === '') {
                $errors[] = 'Qualification is required.';
            }
            if ($regNumber === '') {
                $errors[] = 'Registration Number is required.';
            }

            $existingPhoto = null;
            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT photo_path FROM pharmacists WHERE id = :id');
                $stmt->execute([':id' => $id]);
                $existingPhoto = $stmt->fetchColumn() ?: null;
            }

            $photoResult = ['path' => $existingPhoto, 'error' => null];
            if (isset($_FILES['photo']) && empty($errors)) {
                $photoResult = handlePharmacistPhotoUpload($_FILES['photo'], $existingPhoto);
                if ($photoResult['error'] !== null) {
                    $errors[] = $photoResult['error'];
                }
            }

            if (empty($errors)) {
                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE pharmacists SET
                            full_name = :full_name,
                            qualification = :qualification,
                            registration_number = :registration_number,
                            registration_authority = :registration_authority,
                            photo_path = :photo_path,
                            is_active = :is_active
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':full_name'              => $fullName,
                        ':qualification'          => $qual,
                        ':registration_number'    => $regNumber,
                        ':registration_authority' => $regAuth,
                        ':photo_path'             => $photoResult['path'],
                        ':is_active'              => $isActive,
                        ':id'                     => $id,
                    ]);
                    setFlash('success', 'Pharmacist details updated.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO pharmacists (full_name, qualification, registration_number, registration_authority, photo_path, is_active)
                         VALUES (:full_name, :qualification, :registration_number, :registration_authority, :photo_path, :is_active)'
                    );
                    $stmt->execute([
                        ':full_name'              => $fullName,
                        ':qualification'          => $qual,
                        ':registration_number'    => $regNumber,
                        ':registration_authority' => $regAuth,
                        ':photo_path'             => $photoResult['path'],
                        ':is_active'              => $isActive,
                    ]);
                    setFlash('success', 'Pharmacist added successfully.');
                }
                header('Location: pharmacists.php');
                exit;
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM pharmacists WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $editId]);
    $editPharmacist = $stmt->fetch() ?: null;
}

$pharmacists = $pdo->query('SELECT * FROM pharmacists ORDER BY id DESC')->fetchAll();

$pageTitle = 'Manage Registered Pharmacists';
$activePage = 'pharmacists';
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
  <!-- Add / Edit Form -->
  <div class="col-lg-5">
    <div class="medical-card p-4">
      <h6 class="fw-bold mb-3">
        <?= $editPharmacist ? 'Edit Pharmacist' : 'Add Registered Pharmacist' ?>
      </h6>
      <form method="post" action="pharmacists.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editPharmacist['id'] ?? 0) ?>">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Pharmacist Name *</label>
          <input type="text" name="full_name" class="form-control" value="<?= e($editPharmacist['full_name'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Qualification *</label>
          <input type="text" name="qualification" class="form-control" value="<?= e($editPharmacist['qualification'] ?? '') ?>" placeholder="e.g. D.Pharm / B.Pharm" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Registration Number *</label>
          <input type="text" name="registration_number" class="form-control" value="<?= e($editPharmacist['registration_number'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Registration Authority (if applicable)</label>
          <input type="text" name="registration_authority" class="form-control" value="<?= e($editPharmacist['registration_authority'] ?? '') ?>" placeholder="e.g. Uttar Pradesh Pharmacy Council">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Pharmacist Photograph (JPG/PNG/WEBP, max 2MB)</label>
          <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($editPharmacist['photo_path'])): ?>
            <div class="mt-2">
              <img src="../<?= e($editPharmacist['photo_path']) ?>" alt="Current photo" style="width:64px;height:64px;object-fit:cover;border-radius:8px;">
            </div>
          <?php endif; ?>
        </div>

        <div class="form-check mb-4">
          <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= !isset($editPharmacist) || !empty($editPharmacist['is_active']) ? 'checked' : '' ?>>
          <label class="form-check-label small fw-semibold" for="is_active">
            Display on Public Website
          </label>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-medical-primary">
            <i class="bi bi-save me-1"></i><?= $editPharmacist ? 'Update Pharmacist' : 'Add Pharmacist' ?>
          </button>
          <?php if ($editPharmacist): ?>
            <a href="pharmacists.php" class="btn btn-outline-secondary">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- List of Pharmacists -->
  <div class="col-lg-7">
    <div class="medical-card p-4">
      <h6 class="fw-bold mb-3">Registered Pharmacists List</h6>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th>Photo</th>
              <th>Name &amp; Qualification</th>
              <th>Registration</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pharmacists)): ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-4">No pharmacists added yet.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($pharmacists as $ph): ?>
                <tr>
                  <td>
                    <?php if (!empty($ph['photo_path']) && file_exists(__DIR__ . '/../' . $ph['photo_path'])): ?>
                      <img src="../<?= e($ph['photo_path']) ?>" alt="<?= e($ph['full_name']) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:8px;">
                    <?php else: ?>
                      <div class="bg-light border rounded d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                        <i class="bi bi-person text-muted"></i>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="fw-semibold"><?= e($ph['full_name']) ?></div>
                    <div class="small text-muted"><?= e($ph['qualification']) ?></div>
                  </td>
                  <td>
                    <div class="small fw-semibold"><?= e($ph['registration_number']) ?></div>
                    <div class="small text-muted"><?= e($ph['registration_authority']) ?></div>
                  </td>
                  <td>
                    <?= $ph['is_active'] ? '<span class="badge bg-success-subtle text-success">Visible</span>' : '<span class="badge bg-secondary-subtle text-secondary">Hidden</span>' ?>
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="pharmacists.php?edit=<?= (int)$ph['id'] ?>" class="btn btn-sm btn-outline-primary">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <form method="post" action="pharmacists.php" class="d-inline" onsubmit="return confirm('Delete this pharmacist record?');">
                      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$ph['id'] ?>">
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
