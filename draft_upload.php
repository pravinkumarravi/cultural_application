<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/ApplicationRepository.php';
require_once __DIR__ . '/src/FileUploader.php';

start_secure_session();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::verify(Csrf::extractFromRequest())) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Security token mismatch. Please refresh and try again.']);
    exit;
}

$window = (new ApplicationRepository(Database::getConnection()))->getApplicationWindow();
if (!$window['is_open']) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => $window['closed_message']]);
    exit;
}

$field = clean_input($_POST['field'] ?? '');
$action = clean_input($_POST['action'] ?? 'upload');

if ($action === 'clear' && $field !== '') {
    $prev = $_SESSION['draft_uploads'][$field]['stored_name'] ?? '';
    if ($prev !== '' && is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($prev))) {
        @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($prev));
    }
    unset($_SESSION['draft_uploads'][$field]);
    echo json_encode(['ok' => true, 'cleared' => $field]);
    exit;
}
$imageFields = [
    'file' => ['prefix' => 'draft_photo', 'min' => 2, 'max' => 400],
    'file1' => ['prefix' => 'draft_sign', 'min' => 2, 'max' => 400],
    'file2' => ['prefix' => 'draft_thumb', 'min' => 2, 'max' => 400],
];
$pdfFields = [
    'file13' => 'draft_cmnt',
    'file11' => 'draft_sslc',
    'file12' => 'draft_hsc',
    'file15' => 'draft_iti',
    'file14' => 'draft_deg',
    'file3' => 'draft_doc1',
    'file4' => 'draft_doc2',
    'file5' => 'draft_doc3',
    'file6' => 'draft_doc4',
    'file7' => 'draft_doc5',
    'file8' => 'draft_doc6',
    'file9' => 'draft_doc7',
    'file10' => 'draft_doc8',
];

if (!isset($imageFields[$field]) && !isset($pdfFields[$field])) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Invalid upload field.']);
    exit;
}

if (!isset($_FILES['upload']) || ($_FILES['upload']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'No valid file uploaded.']);
    exit;
}

try {
    $uploader = new FileUploader(UPLOAD_DIR);
    $file = $_FILES['upload'];

    if (isset($imageFields[$field])) {
        $cfg = $imageFields[$field];
        $storedName = $uploader->uploadImage($file, $cfg['prefix'], $cfg['min'], $cfg['max']);
    } else {
        $storedName = $uploader->uploadPdf($file, $pdfFields[$field], 20, 4096);
    }

    if (!isset($_SESSION['draft_uploads']) || !is_array($_SESSION['draft_uploads'])) {
        $_SESSION['draft_uploads'] = [];
    }

    // Remove previous draft file for this field if replaced
    $prev = $_SESSION['draft_uploads'][$field]['stored_name'] ?? '';
    if ($prev !== '' && is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($prev))) {
        @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($prev));
    }

    $sizeKb = round(((int) ($file['size'] ?? 0)) / 1024, 1);
    $label = basename((string) ($file['name'] ?? $storedName)) . " ({$sizeKb} KB)";

    $_SESSION['draft_uploads'][$field] = [
        'stored_name' => $storedName,
        'label' => $label,
        'is_image' => isset($imageFields[$field]),
    ];

    echo json_encode([
        'ok' => true,
        'field' => $field,
        'stored_name' => $storedName,
        'label' => $label,
        'preview_url' => isset($imageFields[$field]) ? ('view_upload.php?file=' . urlencode($storedName)) : '',
    ]);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}
