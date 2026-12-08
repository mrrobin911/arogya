<?php
/**
 * Admin: Website QR Code Generator (Download & Print for Shop Counter)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();
$pdo = getDB();
$pharmacy = getPharmacyDetails($pdo);
$defaultUrl = getPublicWebsiteUrl($pharmacy);
$storeName = !empty($pharmacy['pharmacy_name']) ? $pharmacy['pharmacy_name'] : 'Medical Store Information Portal';

$pageTitle = 'Website QR Code';
$activePage = 'qrcode';
require_once __DIR__ . '/includes/layout_top.php';
?>

<div class="row g-4">
  <div class="col-lg-5 no-print">
    <div class="medical-card p-4">
      <h6 class="fw-bold mb-2">QR Code Settings</h6>
      <p class="small text-muted mb-3">
        Generate a QR code for your public medical store website. Print and display it at your shop counter so customers can scan and view your licence details and available medicine stock.
      </p>

      <div class="mb-3">
        <label for="qrUrlInput" class="form-label small fw-semibold">Public Website URL</label>
        <input type="url" id="qrUrlInput" class="form-control" value="<?= e($defaultUrl) ?>">
        <div class="form-text">You can also save a permanent URL in Pharmacy Details.</div>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <button type="button" id="generateQrBtn" class="btn btn-medical-primary">
          <i class="bi bi-qr-code me-1"></i>Generate QR Code
        </button>
        <button type="button" id="downloadQrBtn" class="btn btn-medical-blue">
          <i class="bi bi-download me-1"></i>Download PNG
        </button>
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
          <i class="bi bi-printer me-1"></i>Print Counter Poster
        </button>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="medical-card p-4 p-md-5 text-center print-only-card">
      <div class="mb-3">
        <span class="brand-icon-box mb-2"><i class="bi bi-hospital"></i></span>
        <h4 class="fw-bold mb-1"><?= e($storeName) ?></h4>
        <?php if (!empty($pharmacy['drug_licence_number'])): ?>
          <div class="small text-muted">Drug Licence No.: <?= e($pharmacy['drug_licence_number']) ?></div>
        <?php endif; ?>
      </div>

      <p class="text-secondary small mb-4">
        Scan this QR code with your phone camera to view our Pharmacy Information, Registered Pharmacist Details, and Available Medicine Stock.
      </p>

      <div id="qrCodeContainer" class="d-inline-block p-3 bg-white border rounded-3 mb-3"></div>

      <div id="qrUrlDisplay" class="small text-muted text-break"></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const urlInput = document.getElementById('qrUrlInput');
  const qrContainer = document.getElementById('qrCodeContainer');
  const urlDisplay = document.getElementById('qrUrlDisplay');
  const generateBtn = document.getElementById('generateQrBtn');
  const downloadBtn = document.getElementById('downloadQrBtn');

  function renderQr() {
    const url = urlInput.value.trim();
    if (!url) {
      return;
    }
    qrContainer.innerHTML = '';
    new QRCode(qrContainer, {
      text: url,
      width: 220,
      height: 220,
      colorDark: '#0f172a',
      colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.H
    });
    urlDisplay.textContent = url;
  }

  generateBtn.addEventListener('click', renderQr);

  downloadBtn.addEventListener('click', () => {
    const canvas = qrContainer.querySelector('canvas');
    const img = qrContainer.querySelector('img');
    let dataUrl = '';

    if (canvas) {
      dataUrl = canvas.toDataURL('image/png');
    } else if (img && img.src) {
      dataUrl = img.src;
    }

    if (!dataUrl) {
      alert('Please generate the QR code first.');
      return;
    }

    const link = document.createElement('a');
    link.href = dataUrl;
    link.download = 'medical-store-qr.png';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  });

  renderQr();
});
</script>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
