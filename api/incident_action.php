<?php
// Md Shabbir Mia

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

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

if (!$data || !isset($data['threat_type'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid incident payload.']);
    exit;
}

$success = logSecurityIncident(
    substr(trim((string)$data['threat_type']), 0, 100),
    substr(trim((string)($data['sender'] ?? 'Unknown Caller / Email')), 0, 150),
    substr(trim((string)($data['recipient'] ?? 'PKI Administrator')), 0, 150),
    substr(trim((string)($data['subject'] ?? 'Urgent Certificate Operation Request')), 0, 200),
    substr(trim((string)($data['details'] ?? 'Attempted out-of-band request without dual-quorum verification.')), 0, 1000),
    substr(trim((string)($data['action_taken'] ?? 'BLOCKED: Dual approval required under SOP-SEC-04.')), 0, 200),
    substr(trim((string)($data['status'] ?? 'REJECTED_BLOCKED')), 0, 50)
);

echo json_encode([
    'success' => $success,
    'message' => 'Incident logged into the simulation audit database.'
]);
