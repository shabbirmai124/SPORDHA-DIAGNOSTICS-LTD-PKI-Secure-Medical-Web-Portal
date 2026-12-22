<?php
// Md Shabbir Mia

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$registrationEnabled = isRegistrationEnabled();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$registrationEnabled) {
        http_response_code(403);
        $error = "Account registration is disabled in this public academic simulation.";
    } else {
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($csrf)) {
            $error = "CSRF Token Validation Failed.";
        } else {
            $name     = trim($_POST['name'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $phone    = trim($_POST['phone'] ?? '');
            $nid      = trim($_POST['nid'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm  = $_POST['confirm_password'] ?? '';
            $role     = 'patient';

            if ($name === '' || $email === '' || $password === '') {
                $error = "Name, email, and password are required fields.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid synthetic email address.";
            } elseif (strlen($password) < 10) {
                $error = "Password must be at least 10 characters long.";
            } elseif ($password !== $confirm) {
                $error = "Passwords do not match. Please re-enter.";
            } else {
                $db = getDBConnection();
                $check = $db->prepare("SELECT id FROM users WHERE email = ?");
                $check->execute([$email]);
                if ($check->fetch()) {
                    $error = "An account with this email already exists.";
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role, phone, nid, designation, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
                    $designation = 'Synthetic Patient (ID: P-' . random_int(10000, 99999) . ')';
                    if ($stmt->execute([$name, $email, $hash, $role, $phone, $nid, $designation])) {
                        $success = "Synthetic account created successfully. You can now sign in.";
                    } else {
                        $error = "Registration failed. Please try again.";
                    }
                }
            }
        }
    }
}

$pageTitle = "Registration — Academic Simulation";
require_once __DIR__ . '/includes/header.php';
?>

<div style="background-color: var(--color-gray-subtle); padding: 4rem 0; min-height: 80vh; display: flex; align-items: center;">
  <div class="container container-narrow">
    <div style="background-color: var(--color-white); border: 1px solid var(--color-gray-border); border-radius: var(--radius-xl); padding: 2.5rem; box-shadow: var(--shadow-xl); max-width: 580px; margin: 0 auto;">

      <div style="text-align: center; margin-bottom: 1.75rem;">
        <div class="brand-icon-box" style="margin: 0 auto 1rem; width: 48px; height: 48px;">S</div>
        <h2 style="font-size: 1.5rem; font-weight: 800; letter-spacing: -0.5px;">Account Registration</h2>
        <p style="font-size: 0.85rem; color: var(--color-gray-mid); margin-top: 0.25rem;">
          CSE487 Academic Simulation — Do Not Submit Real Personal Data
        </p>
      </div>

      <?php if (!$registrationEnabled): ?>
        <div style="background-color: #fffbeb; border: 1px solid #fcd34d; border-left: 4px solid #d97706; color: #78350f; padding: 1.15rem 1.25rem; font-size: 0.875rem; line-height: 1.6; border-radius: 6px; margin-bottom: 1.5rem;">
          <strong style="display:block; margin-bottom:0.35rem;">Public Registration Disabled</strong>
          Public account creation is disabled in this academic simulation to prevent collection of personal information. Set <code>SPORDHA_ENABLE_LOGIN=true</code> and <code>SPORDHA_ENABLE_REGISTRATION=true</code> in a private local environment to test registration with synthetic data only.
        </div>

        <div style="text-align: center;">
          <a href="verify.php" class="btn btn-primary btn-sm">Open Report Verification Lab</a>
          <a href="index.php" class="btn btn-secondary btn-sm" style="margin-left: 0.5rem;">Return Home</a>
        </div>
      <?php else: ?>
        <?php if ($success): ?>
          <div style="background-color: #f0fdf4; border-left: 4px solid #22c55e; color: #166534; padding: 0.85rem 1rem; font-size: 0.85rem; margin-bottom: 1.5rem; border-radius: 4px;">
            <?php echo htmlspecialchars($success); ?> <a href="login.php" style="font-weight: 700; color: #166534;">Sign In Now &rarr;</a>
          </div>
        <?php endif; ?>

        <?php if ($error): ?>
          <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; color: #991b1b; padding: 0.85rem 1rem; font-size: 0.85rem; margin-bottom: 1.5rem; border-radius: 4px;">
            <?php echo htmlspecialchars($error); ?>
          </div>
        <?php endif; ?>

        <form action="register.php" method="POST" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(getCsrfToken()); ?>">

          <div style="margin-bottom: 1.15rem;">
            <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.35rem;">Synthetic Display Name <span style="color: #b91c1c;">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Sample User A" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
          </div>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.15rem;">
            <div>
              <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.35rem;">Synthetic Email <span style="color: #b91c1c;">*</span></label>
              <input type="email" name="email" class="form-control" placeholder="demo@spordha.test" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div>
              <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.35rem;">Placeholder Phone</label>
              <input type="text" name="phone" class="form-control" placeholder="Optional synthetic value" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>
          </div>

          <div style="margin-bottom: 1.15rem;">
            <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.35rem;">Synthetic ID (Do not enter real NID)</label>
            <input type="text" name="nid" class="form-control" placeholder="e.g. SIM-00001" value="<?php echo htmlspecialchars($_POST['nid'] ?? ''); ?>">
          </div>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
            <div>
              <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.35rem;">Password <span style="color: #b91c1c;">*</span></label>
              <input type="password" name="password" class="form-control" placeholder="Min 10 characters" required autocomplete="new-password">
            </div>
            <div>
              <label style="display: block; font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.35rem;">Confirm Password <span style="color: #b91c1c;">*</span></label>
              <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter password" required autocomplete="new-password">
            </div>
          </div>

          <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.85rem; font-size: 0.95rem;">
            Create Synthetic Account
          </button>
        </form>
      <?php endif; ?>

      <div style="text-align: center; margin-top: 1.5rem; font-size: 0.85rem; color: var(--color-gray-mid);">
        <a href="login.php" style="color: #000; font-weight: 700;">Back to Sign In</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
