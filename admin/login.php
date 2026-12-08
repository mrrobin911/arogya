<?php
/**
 * Admin Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';


startSecureSession();

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $csrf = (string)($_POST['csrf_token'] ?? '');

    if (!verifyCsrfToken($csrf)) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = :username LIMIT 1');
            $stmt->execute([':username' => $username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                loginAdmin($admin);

                $updateStmt = $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
                $updateStmt->execute([':id' => $admin['id']]);

                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (Throwable $e) {
            $error = 'Unable to connect to the database. Please check your configuration.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login | Medical Store Portal</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="admin-login-bg d-flex align-items-center min-vh-100 py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-10 col-lg-8 col-xl-7">
        <div class="medical-card overflow-hidden border-0 shadow-lg">
          <div class="row g-0">
            <div class="col-md-5 admin-login-aside d-none d-md-flex flex-column justify-content-between p-4 text-white">
              <div>
                <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white bg-opacity-25 mb-3" style="width:46px;height:46px;">
                  <i class="bi bi-hospital fs-4"></i>
                </div>
                <h5 class="fw-bold mb-2">Pharmacy Compliance Portal</h5>
                <p class="small text-white-50 mb-0">
                  Secure administrator console to manage drug licence disclosures, registered pharmacists, and live medicine stock.
                </p>
              </div>
              <div class="small text-white-50 pt-4 border-top border-white border-opacity-25">
                <i class="bi bi-shield-check me-1"></i>Authorised Access Only
              </div>
            </div>
            <div class="col-md-7 p-4 p-lg-5 bg-white">
              <div class="text-center text-md-start mb-4">
                <span class="brand-icon-box d-md-none mb-2">
                  <i class="bi bi-shield-lock"></i>
                </span>
                <h4 class="fw-bold mb-1">Admin Sign In</h4>
                <p class="small text-muted mb-0">Enter your credentials to access the dashboard</p>
              </div>

              <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2 small d-flex align-items-center gap-2" role="alert">
                  <i class="bi bi-exclamation-circle flex-shrink-0"></i>
                  <span><?= e($error) ?></span>
                </div>
              <?php endif; ?>

              <form method="post" action="login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <div class="mb-3">
                  <label for="username" class="form-label small fw-semibold">Username</label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person text-muted"></i></span>
                    <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" placeholder="Enter username" required autofocus>
                  </div>
                </div>

                <div class="mb-4">
                  <label for="password" class="form-label small fw-semibold">Password</label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-key text-muted"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                    <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn" aria-label="Show or hide password">
                      <i class="bi bi-eye"></i>
                    </button>
                  </div>
                </div>

                <div class="d-grid mb-3">
                  <button type="submit" class="btn btn-medical-primary py-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Sign In to Dashboard
                  </button>
                </div>
              </form>

              <div class="text-center text-md-start border-top pt-3">
                <a href="../index.php" class="small text-decoration-none text-secondary">
                  <i class="bi bi-arrow-left me-1"></i>Back to Public Website
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const pwdInput = document.getElementById('password');
    if (toggleBtn && pwdInput) {
      toggleBtn.addEventListener('click', () => {
        const isPwd = pwdInput.type === 'password';
        pwdInput.type = isPwd ? 'text' : 'password';
        toggleBtn.innerHTML = isPwd ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
      });
    }
  </script>
</body>
</html>
