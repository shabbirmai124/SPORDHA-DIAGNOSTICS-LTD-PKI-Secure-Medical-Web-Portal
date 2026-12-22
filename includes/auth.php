<?php
// Md Shabbir Mia

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'          => $_SESSION['user_id'],
        'name'        => $_SESSION['user_name'] ?? 'User',
        'email'       => $_SESSION['user_email'] ?? '',
        'role'        => $_SESSION['user_role'] ?? 'guest',
        'branch_id'   => $_SESSION['branch_id'] ?? null,
        'designation' => $_SESSION['user_designation'] ?? '',
        'phone'       => $_SESSION['user_phone'] ?? '',
        'nid'         => $_SESSION['user_nid'] ?? ''
    ];
}

function requireRole($allowedRoles) {
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    if (!isLoggedIn()) {
        header("Location: login.php?msg=" . urlencode("Authentication required. Please sign in to proceed."));
        exit;
    }
    $currentRole = $_SESSION['user_role'] ?? '';
    if (!in_array($currentRole, $allowedRoles, true) && $currentRole !== 'pki_admin') {
        header("Location: dashboard.php?err=" . urlencode("Access Denied: Insufficient cryptographic/operational privileges for this resource."));
        exit;
    }
}

function isLoginEnabled(): bool {
    $flag = getenv('SPORDHA_ENABLE_LOGIN');
    return is_string($flag) && strtolower(trim($flag)) === 'true';
}

function isRegistrationEnabled(): bool {
    $flag = getenv('SPORDHA_ENABLE_REGISTRATION');
    return isLoginEnabled() && is_string($flag) && strtolower(trim($flag)) === 'true';
}

function authenticateUser(string $identifier, string $password): array {
    if (!isLoginEnabled()) {
        return [false, "Interactive sign-in is disabled in this public academic simulation.", null];
    }

    $db = getDBConnection();
    $identifier = trim($identifier);
    if ($identifier === '' || $password === '') {
        return [false, "Please provide both identity credential and password.", null];
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user) {
        return [false, "Account credentials not found in simulation directory.", null];
    }

    $verified = false;
    $envAdminPass = getenv('SPORDHA_ADMIN_PASSWORD');
    if (
        $user['role'] === 'pki_admin' &&
        $user['email'] === 'it-admin@spordha.test' &&
        is_string($envAdminPass) &&
        $envAdminPass !== ''
    ) {
        $verified = hash_equals($envAdminPass, $password);
    } elseif (strpos((string)$user['password_hash'], '$2') === 0 || strpos((string)$user['password_hash'], '$argon2') === 0) {
        $verified = password_verify($password, $user['password_hash']);
    }

    if (!$verified) {
        return [false, "Authentication failed. Account may be locked or credentials invalid.", null];
    }

    session_regenerate_id(true);
    $_SESSION['user_id']          = (int)$user['id'];
    $_SESSION['user_name']        = $user['name'];
    $_SESSION['user_email']       = $user['email'];
    $_SESSION['user_role']        = $user['role'];
    $_SESSION['branch_id']        = $user['branch_id'];
    $_SESSION['user_designation'] = $user['designation'];
    $_SESSION['user_phone']       = $user['phone'];
    $_SESSION['user_nid']         = $user['nid'];
    $_SESSION['login_time']       = time();

    return [true, "Authenticated successfully.", $user];
}

function logoutUser() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

function getCsrfSecretKey(): string {
    $envKey = getenv('SPORDHA_CSRF_SECRET');
    if (is_string($envKey) && strlen($envKey) >= 16) {
        return $envKey;
    }
    return hash('sha256', __FILE__ . '|' . php_uname('n') . '|csrf-sim');
}

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $nonce = bin2hex(random_bytes(16));
        $exp = (string)(time() + 7200);
        $sig = hash_hmac('sha256', $nonce . '.' . $exp, getCsrfSecretKey());
        $_SESSION['csrf_token'] = $nonce . '.' . $exp . '.' . $sig;
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    if (empty($token)) {
        return false;
    }
    if (!empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        return true;
    }
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return false;
    }
    [$nonce, $exp, $sig] = $parts;
    if (!ctype_xdigit($nonce) || !ctype_digit($exp) || (int)$exp < time()) {
        return false;
    }
    $expected = hash_hmac('sha256', $nonce . '.' . $exp, getCsrfSecretKey());
    return hash_equals($expected, $sig);
}

function verifySameOrigin(): bool {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        return false;
    }
    $originHost = parse_url($origin, PHP_URL_HOST);
    $expectedHostRaw = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? '');
    $expectedHost = trim(explode(',', $expectedHostRaw)[0]);
    $expectedHostNoPort = strtolower(preg_replace('/:\d+$/', '', $expectedHost));
    return is_string($originHost) && strtolower($originHost) === $expectedHostNoPort;
}
