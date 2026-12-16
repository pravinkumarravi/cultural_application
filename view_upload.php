<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$name = basename((string) ($_GET['file'] ?? ''));
$path = UPLOAD_DIR . DIRECTORY_SEPARATOR . $name;

if ($name === '' || !is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
header('Content-Type: ' . $finfo->file($path));
header('Content-Length: ' . filesize($path));
readfile($path);
