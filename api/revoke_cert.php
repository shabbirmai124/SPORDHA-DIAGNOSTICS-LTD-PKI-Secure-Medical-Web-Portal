<?php
// Md Shabbir Mia

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

if (($_SESSION['user_role'] ?? '') !== 'pki_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden: PKI Administrator role required.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
if (!verifyCsrfToken($csrfHeader) && !verifySameOrigin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token or origin.']);
    exit;
}

if (!$data || !isset($data['cert_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid parameters. cert_id required.']);
    exit;
}

$certId = (int)$data['cert_id'];
$action = $data['action'] ?? 'revoke';
$db = getDBConnection();

$stmt = $db->prepare("SELECT * FROM certificates WHERE id = ?");
$stmt->execute([$certId]);
$cert = $stmt->fetch();

if (!$cert) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Certificate not found in CA registry.']);
    exit;
}

if ($cert['cert_type'] === 'root_ca') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Root CA certificate cannot be revoked via API. Requires offline multi-party ceremony.']);
    exit;
}

if ($action === 'revoke') {
    $reason = substr(trim((string)($data['reason'] ?? 'Immediate revocation requested by Security Administrator')), 0, 255);
    $up = $db->prepare("UPDATE certificates SET status = 'REVOKED', revocation_date = CURRENT_TIMESTAMP, revocation_reason = ? WHERE id = ?");
    $up->execute([$reason, $certId]);

    echo json_encode([
        'success' => true,
        'message' => "Certificate [{$cert['common_name']}] has been revoked in the simulation CRL registry."
    ]);
} else {
    $up = $db->prepare("UPDATE certificates SET status = 'VALID', revocation_date = NULL, revocation_reason = NULL WHERE id = ?");
    $up->execute([$certId]);

    echo json_encode([
        'success' => true,
        'message' => "Certificate [{$cert['common_name']}] status reinstated to VALID in the simulation registry."
    ]);
}
