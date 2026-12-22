<?php
// Md Shabbir Mia

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$loginEnabled = isLoginEnabled();
$registrationEnabled = isRegistrationEnabled();
$error = '';
$notice = $_GET['msg'] ?? '';

if (isset($_GET['quick_role'])) {
    http_response_code(403);
    $error = "One-click demo role login has been disabled for security.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$loginEnabled) {
        http_response_code(403);
        $error = "Interactive sign-in is disabled in this public academic simulation.";
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password   = $_POST['password'] ?? '';
        $csrf       = $_POST['csrf_token'] ?? '';

        if (!verifyCsrfToken($csrf)) {
            $error = "CSRF Token Validation Failed: Potential cross-site request forgery intercepted.";
        } elseif ($identifier === '' || $password === '') {
            $error = "Please enter both identity credential and password.";
        } else {
            [$success, $msg, $u] = authenticateUser($identifier, $password);
            if ($success) {
                header("Location: dashboard.php");
                exit;
            } else {
                $error = $msg;
            }
        }
    }
}

$pageTitle = "Sign In — Academic Simulation";
require_once __DIR__ . '/includes/header.php';
?>

<div style="background-color: var(--color-gray-subtle); padding: 4rem 0; min-height: 80vh; display: flex; align-items: center;">
  <div class="container container-narrow">
    
    <div style="background-color: var(--color-white); border: 1px solid var(--color-gray-border); border-radius: var(--radius-xl); padding: 2.5rem; box-shadow: var(--shadow-xl); max-width: 540px; margin: 0 auto;">
      
      <div style="text-align: center; margin-bottom: 1.75rem;">
        <div class="brand-icon-box" style="margin: 0 auto 1rem; width: 48px; height: 48px;">S</div>
        <h2 style="font-size: 1.55rem; font-weight: 800; letter-spacing: -0.5px;">Simulation Sign In</h2>
        <p style="font-size: 0.85rem; color: var(--color-gray-mid); margin-top: 0.25rem;">
          CSE487 Academic PKI Simulation — Fictional Laboratory Only
        </p>
      </div>

      <?php if (!empty($notice)): ?>
        <div style="background-color: var(--color-gray-bg); border-left: 4px solid var(--color-black); padding: 0.85rem 1rem; font-size: 0.85rem; margin-bottom: 1.25rem; border-radius: 4px;">
          <?php echo htmlspecialchars($notice); ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
        <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; color: #991b1b; padding: 0.85rem 1rem; font-size: 0.85rem; margin-bottom: 1.25rem; border-radius: 4px;">
          <strong>Authentication Notice:</strong> <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <?php if (!$loginEnabled): ?>
        <div style="background-color: #fffbeb; border: 1px solid #fcd34d; border-left: 4px solid #d97706; color: #78350f; padding: 1.15rem 1.25rem; font-size: 0.875rem; line-height: 1.6; border-radius: 6px; margin-bottom: 1.5rem;">
          <strong style="display:block; margin-bottom:0.35rem;">Public Demo Login Disabled</strong>
          To prevent unauthorized access and remove hardcoded credentials from this public repository, 1-click role switching and password sign-in are disabled by default. All seeded records are synthetic academic examples with locked accounts.
        </div>

        <p style="font-size: 0.85rem; color: var(--color-gray-dark); line-height: 1.6; margin-bottom: 1.25rem;">
          You can still explore the public read-only simulation modules without signing in:
        </p>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem;">
          <a href="verify.php" class="btn btn-primary btn-sm">Verify Report Lab</a>
          <a href="pki_soc.php" class="btn btn-secondary btn-sm">PKI &amp; SOC (Read-Only)</a>
          <a href="documentation.php" class="btn btn-secondary btn-sm">Academic Report</a>
          <a href="evidence_gallery.php" class="btn btn-secondary btn-sm">Evidence Gallery</a>
        </div>

        <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--color-gray-border); font-size: 0.78rem; color: var(--color-gray-mid); line-height: 1.55;">
          <strong>Local Instructor/Developer Setup:</strong> Set <code>SPORDHA_ENABLE_LOGIN=true</code> and <code>SPORDHA_ADMIN_PASSWORD</code> in your local server environment (see <code>.env.example</code>) to test authenticated workflows privately.
        </div>
      <?php else: ?>
        <form action="login.php" method="POST" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(getCsrfToken()); ?>">

          <div style="margin-bottom: 1.25rem;">
            <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.4rem;">
              Email or Phone:
            </label>
            <input type="text" name="identifier" class="form-control" placeholder="user@spordha.test" required value="<?php echo htmlspecialchars($_POST['identifier'] ?? ''); ?>">
          </div>

          <div style="margin-bottom: 1.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
              <label style="font-size: 0.8125rem; font-weight: 600;">Account Password:</label>
              <span style="font-size: 0.75rem; color: var(--color-gray-mid);">Server-verified hash</span>
            </div>
            <input type="password" name="password" class="form-control" placeholder="Enter password" required autocomplete="current-password">
          </div>

          <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.85rem; font-size: 0.95rem;">
            Sign In
          </button>

          <?php if ($registrationEnabled): ?>
            <div style="text-align: center; margin-top: 1rem; font-size: 0.85rem; color: var(--color-gray-mid);">
              New synthetic test account? <a href="register.php" style="color: #000; font-weight: 700;">Register locally</a>
            </div>
          <?php endif; ?>
        </form>
      <?php endif; ?>

      <div style="margin-top: 1.5rem; font-size: 0.75rem; color: var(--color-gray-mid); text-align: center; line-height: 1.5;">
        Academic simulation only — do not enter real personal or medical credentials.
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
