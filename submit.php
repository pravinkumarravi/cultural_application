<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/FileUploader.php';
require_once __DIR__ . '/src/Validator.php';
require_once __DIR__ . '/src/OtpService.php';
require_once __DIR__ . '/src/DisciplineRepository.php';
require_once __DIR__ . '/src/ApplicationRepository.php';

start_secure_session();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::verify(Csrf::extractFromRequest())) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Security token mismatch. Please refresh and try again.']);
    exit;
}

$draftUploads = is_array($_SESSION['draft_uploads'] ?? null) ? $_SESSION['draft_uploads'] : [];
$postData = $_POST;

$fieldMap = [
    'file' => 'photo_file',
    'file1' => 'sign_file',
    'file2' => 'fp_file',
    'file13' => 'cmnt_file',
    'file11' => 'sslc_file',
    'file12' => 'hsc_file',
    'file15' => 'iti_file',
    'file14' => 'deg_file',
    'file3' => 'doc_file1',
    'file4' => 'doc_file2',
    'file5' => 'doc_file3',
    'file6' => 'doc_file4',
    'file7' => 'doc_file5',
    'file8' => 'doc_file6',
    'file9' => 'doc_file7',
    'file10' => 'doc_file8',
];

// Hydrate existing draft filenames into $postData so Validator sees already-uploaded files
foreach ($fieldMap as $input => $col) {
    $hasDirectUpload = isset($_FILES[$input]) && ($_FILES[$input]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
    if (!$hasDirectUpload && !empty($draftUploads[$input]['stored_name'])) {
        $draftName = basename((string) $draftUploads[$input]['stored_name']);
        if (is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . $draftName)) {
            $postData[$col] = $draftName;
        }
    }
}

try {
    $pdo = Database::getConnection();
    $repo = new ApplicationRepository($pdo);
    $window = $repo->getApplicationWindow();
    if (!$window['is_open']) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => $window['closed_message']]);
        exit;
    }

    $discRepo = new DisciplineRepository($pdo);
    $discipline = $discRepo->findActiveByCode(clean_input($postData['post_applied_for'] ?? ''));

    if ($discipline && in_array($discipline['gender_constraint'], ['M', 'F'], true)) {
        $postData['gender'] = $discipline['gender_constraint'];
    }

    $errors = Validator::validateApplication($postData, $_FILES, $discipline);
    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => implode(' ', $errors), 'errors' => $errors]);
        exit;
    }

    $mobile = clean_input($postData['mobile_no'] ?? '');
    $otpInput = clean_input($postData['otp'] ?? '');

    if (!OtpService::verify($pdo, $mobile, $otpInput)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Invalid or expired OTP. Please request a new OTP.']);
        exit;
    }

    $uploader = new FileUploader(UPLOAD_DIR);
    $data = $postData;

    $imageFields = [
        'file' => ['col' => 'photo_file', 'prefix' => 'photo'],
        'file1' => ['col' => 'sign_file', 'prefix' => 'sign'],
        'file2' => ['col' => 'fp_file', 'prefix' => 'thumb'],
    ];
    foreach ($imageFields as $input => $cfg) {
        if (isset($_FILES[$input]) && ($_FILES[$input]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $data[$cfg['col']] = $uploader->uploadImage($_FILES[$input], $cfg['prefix'], 2, 400);
        }
    }

    $pdfFields = [
        'file11' => 'sslc_file',
        'file13' => 'cmnt_file',
        'file12' => 'hsc_file',
        'file15' => 'iti_file',
        'file14' => 'deg_file',
        'file3' => 'doc_file1',
        'file4' => 'doc_file2',
        'file5' => 'doc_file3',
        'file6' => 'doc_file4',
        'file7' => 'doc_file5',
        'file8' => 'doc_file6',
        'file9' => 'doc_file7',
        'file10' => 'doc_file8',
    ];
    foreach ($pdfFields as $input => $col) {
        if (isset($_FILES[$input]) && ($_FILES[$input]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $data[$col] = $uploader->uploadPdf($_FILES[$input], $col, 20, 4096);
        }
    }

    $repo = new ApplicationRepository($pdo);
    $cultrno = $repo->create($data);

    unset($_SESSION['draft_uploads']);
    $_SESSION['last_application_no'] = $cultrno;
    echo json_encode([
        'ok' => true,
        'cultrno' => $cultrno,
        'redirect' => 'success.php',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}
