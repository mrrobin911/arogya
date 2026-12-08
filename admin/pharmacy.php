<?php
/**
 * Admin: Manage Pharmacy Details & Compliance Settings
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();
$pdo = getDB();
$pharmacy = getPharmacyDetails($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $pharmacyName       = trim((string)($_POST['pharmacy_name'] ?? ''));
        $tagline            = trim((string)($_POST['tagline'] ?? ''));
        $shortDescription   = trim((string)($_POST['short_description'] ?? ''));
        $drugLicenceNumber  = trim((string)($_POST['drug_licence_number'] ?? ''));
        $licenceHolderName  = trim((string)($_POST['licence_holder_name'] ?? ''));
        $licenceValidity    = trim((string)($_POST['licence_validity'] ?? ''));
        $licensedAddress    = trim((string)($_POST['licensed_address'] ?? ''));
        $contactPhone       = trim((string)($_POST['contact_phone'] ?? ''));
        $contactEmail       = trim((string)($_POST['contact_email'] ?? ''));
        $openingHours       = trim((string)($_POST['opening_hours'] ?? ''));
        $googleMapsUrl      = trim((string)($_POST['google_maps_url'] ?? ''));
        $lowStockThreshold  = max(1, (int)($_POST['low_stock_threshold'] ?? 10));
        $isHospitalPharmacy = isset($_POST['is_hospital_pharmacy']) ? 1 : 0;
        $ptrPtcApplicable   = isset($_POST['ptr_ptc_applicable']) ? 1 : 0;
        $ptrPtcDetails      = trim((string)($_POST['ptr_ptc_details'] ?? ''));
        $publicWebsiteUrl   = trim((string)($_POST['public_website_url'] ?? ''));

        if ($pharmacyName === '') {
            $errors[] = 'Pharmacy Name is required.';
        }
        if ($drugLicenceNumber === '') {
            $errors[] = 'Drug Licence Number is required.';
        }
        if ($licenceHolderName === '') {
            $errors[] = 'Licence Holder Name is required.';
        }
        if ($licensedAddress === '') {
            $errors[] = 'Licensed Premises Address is required.';
        }
        if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($googleMapsUrl !== '' && !filter_var($googleMapsUrl, FILTER_VALIDATE_URL)) {
            $errors[] = 'Please enter a valid Google Maps URL (starting with http:// or https://).';
        }
        if ($publicWebsiteUrl !== '' && !filter_var($publicWebsiteUrl, FILTER_VALIDATE_URL)) {
            $errors[] = 'Please enter a valid Public Website URL (starting with http:// or https://).';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'UPDATE pharmacy_details SET
                    pharmacy_name = :pharmacy_name,
                    tagline = :tagline,
                    short_description = :short_description,
                    drug_licence_number = :drug_licence_number,
                    licence_holder_name = :licence_holder_name,
                    licence_validity = :licence_validity,
                    licensed_address = :licensed_address,
                    contact_phone = :contact_phone,
                    contact_email = :contact_email,
                    opening_hours = :opening_hours,
                    google_maps_url = :google_maps_url,
                    low_stock_threshold = :low_stock_threshold,
                    is_hospital_pharmacy = :is_hospital_pharmacy,
                    ptr_ptc_applicable = :ptr_ptc_applicable,
                    ptr_ptc_details = :ptr_ptc_details,
                    public_website_url = :public_website_url
                 WHERE id = 1'
            );

            $stmt->execute([
                ':pharmacy_name'        => $pharmacyName,
                ':tagline'              => $tagline,
                ':short_description'    => $shortDescription,
                ':drug_licence_number'  => $drugLicenceNumber,
                ':licence_holder_name'  => $licenceHolderName,
                ':licence_validity'     => $licenceValidity,
                ':licensed_address'     => $licensedAddress,
                ':contact_phone'        => $contactPhone,
                ':contact_email'        => $contactEmail,
                ':opening_hours'        => $openingHours,
                ':google_maps_url'      => $googleMapsUrl,
                ':low_stock_threshold'  => $lowStockThreshold,
                ':is_hospital_pharmacy' => $isHospitalPharmacy,
                ':ptr_ptc_applicable'   => $ptrPtcApplicable,
                ':ptr_ptc_details'      => $ptrPtcDetails,
                ':public_website_url'   => $publicWebsiteUrl,
            ]);

            // Recalculate stock_status for medicines using global threshold (where per-item limit is NULL)
            $meds = $pdo->query('SELECT id, available_quantity, low_stock_limit FROM medicines')->fetchAll();
            $updMed = $pdo->prepare('UPDATE medicines SET stock_status = :status WHERE id = :id');
            foreach ($meds as $m) {
                $limit = $m['low_stock_limit'] !== null ? (int)$m['low_stock_limit'] : $lowStockThreshold;
                $newStatus = calculateStockStatus((int)$m['available_quantity'], $limit);
                $updMed->execute([':status' => $newStatus, ':id' => $m['id']]);
            }

            setFlash('success', 'Pharmacy details updated successfully.');
            header('Location: pharmacy.php');
            exit;
        }

        // Preserve posted values on validation error
        $pharmacy = array_merge($pharmacy, $_POST);
    }
}

$pageTitle = 'Manage Pharmacy Details';
$activePage = 'pharmacy';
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

<form method="post" action="pharmacy.php" class="medical-card p-4">
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

  <h6 class="fw-bold text-primary mb-3">Basic Store &amp; Licence Information</h6>
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <label class="form-label small fw-semibold">Pharmacy / Medical Store Name *</label>
      <input type="text" name="pharmacy_name" class="form-control" value="<?= e($pharmacy['pharmacy_name'] ?? '') ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label small fw-semibold">Tagline (Optional)</label>
      <input type="text" name="tagline" class="form-control" value="<?= e($pharmacy['tagline'] ?? '') ?>" placeholder="e.g. Licensed Retail &amp; Dispensing Pharmacy">
    </div>
    <div class="col-12">
      <label class="form-label small fw-semibold">Short Description</label>
      <textarea name="short_description" class="form-control" rows="2"><?= e($pharmacy['short_description'] ?? '') ?></textarea>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Drug Licence Number *</label>
      <input type="text" name="drug_licence_number" class="form-control" value="<?= e($pharmacy['drug_licence_number'] ?? '') ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Licence Holder Name *</label>
      <input type="text" name="licence_holder_name" class="form-control" value="<?= e($pharmacy['licence_holder_name'] ?? '') ?>" required>
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Licence Validity (if applicable)</label>
      <input type="text" name="licence_validity" class="form-control" value="<?= e($pharmacy['licence_validity'] ?? '') ?>" placeholder="e.g. Valid up to 31 Dec 2029">
    </div>
    <div class="col-12">
      <label class="form-label small fw-semibold">Licensed Premises Address *</label>
      <textarea name="licensed_address" class="form-control" rows="2" required><?= e($pharmacy['licensed_address'] ?? '') ?></textarea>
    </div>
  </div>

  <h6 class="fw-bold text-primary mb-3">Contact &amp; Operating Hours</h6>
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Contact Number</label>
      <input type="text" name="contact_phone" class="form-control" value="<?= e($pharmacy['contact_phone'] ?? '') ?>" placeholder="+91 XXXXX XXXXX">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Email Address</label>
      <input type="email" name="contact_email" class="form-control" value="<?= e($pharmacy['contact_email'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label small fw-semibold">Opening &amp; Closing Hours</label>
      <input type="text" name="opening_hours" class="form-control" value="<?= e($pharmacy['opening_hours'] ?? '') ?>" placeholder="e.g. Mon - Sat: 9:00 AM - 9:00 PM">
    </div>
    <div class="col-md-6">
      <label class="form-label small fw-semibold">Google Maps Location Link</label>
      <input type="url" name="google_maps_url" class="form-control" value="<?= e($pharmacy['google_maps_url'] ?? '') ?>" placeholder="https://maps.google.com/...">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Default Low-Stock Limit</label>
      <input type="number" name="low_stock_threshold" class="form-control" min="1" value="<?= (int)($pharmacy['low_stock_threshold'] ?? 10) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Public Website URL (for QR)</label>
      <input type="url" name="public_website_url" class="form-control" value="<?= e($pharmacy['public_website_url'] ?? '') ?>" placeholder="Auto-detected if blank">
    </div>
  </div>

  <h6 class="fw-bold text-primary mb-3">Hospital Pharmacy PTR / PTC Disclosure (Optional)</h6>
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" id="is_hospital_pharmacy" name="is_hospital_pharmacy" <?= !empty($pharmacy['is_hospital_pharmacy']) ? 'checked' : '' ?>>
        <label class="form-check-label small fw-semibold" for="is_hospital_pharmacy">
          This is a Hospital / Institutional Pharmacy
        </label>
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" id="ptr_ptc_applicable" name="ptr_ptc_applicable" <?= !empty($pharmacy['ptr_ptc_applicable']) ? 'checked' : '' ?>>
        <label class="form-check-label small fw-semibold" for="ptr_ptc_applicable">
          Display PTR / PTC Disclosure Section on Public Website
        </label>
      </div>
    </div>
    <div class="col-12">
      <label class="form-label small fw-semibold">PTR / PTC Disclosure Details (shown only when enabled above)</label>
      <textarea name="ptr_ptc_details" class="form-control" rows="3" placeholder="Enter applicable hospital pharmacy PTR / PTC information..."><?= e($pharmacy['ptr_ptc_details'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="d-flex justify-content-end">
    <button type="submit" class="btn btn-medical-primary px-4">
      <i class="bi bi-save me-1"></i>Save Pharmacy Details
    </button>
  </div>
</form>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
