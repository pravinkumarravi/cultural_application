<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/OtpService.php';

start_secure_session();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::verify(Csrf::extractFromRequest())) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Security token mismatch. Please refresh and try again.']);
    exit;
}

$mobile = clean_input($_POST['mobile_no'] ?? '');
if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid 10-digit Indian mobile number.']);
    exit;
}

try {
    $pdo = Database::getConnection();
    $otp = OtpService::generate($pdo, $mobile);
    echo json_encode([
        'ok' => true,
        'message' => 'OTP sent to ' . $mobile,
        'dev_otp' => $otp,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Unable to send OTP right now.']);
}
