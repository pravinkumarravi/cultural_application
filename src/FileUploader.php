<?php
declare(strict_types=1);

final class FileUploader
{
    private string $uploadDir;

    public function __construct(string $uploadDir = UPLOAD_DIR)
    {
        $this->uploadDir = rtrim($uploadDir, '/\\');
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }
    }

    public function uploadImage(array $file, string $prefix, int $minKb = 2, int $maxKb = 400): string
    {
        return $this->store($file, $prefix, ['image/jpeg', 'image/pjpeg'], ['jpg', 'jpeg'], $minKb * 1024, $maxKb * 1024);
    }

    public function uploadPdf(array $file, string $prefix, int $minKb = 20, int $maxKb = 4096): string
    {
        return $this->store($file, $prefix, ['application/pdf'], ['pdf'], $minKb * 1024, $maxKb * 1024);
    }

    private function store(array $file, string $prefix, array $allowedMimes, array $allowedExts, int $minBytes, int $maxBytes): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File upload failed for ' . $prefix . '.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size < $minBytes || $size > $maxBytes) {
            $minKb = (int) ($minBytes / 1024);
            $maxKb = (int) ($maxBytes / 1024);
            throw new RuntimeException("{$prefix} size must be between {$minKb} KB and {$maxKb} KB.");
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException("Invalid uploaded file for {$prefix}.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        if (!in_array($mime, $allowedMimes, true)) {
            throw new RuntimeException("{$prefix} has invalid file type ({$mime}).");
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            $ext = $allowedExts[0];
        }

        $filename = sprintf('%s_%s_%s.%s', $prefix, date('YmdHis'), bin2hex(random_bytes(5)), $ext);
        $dest = $this->uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmp, $dest)) {
            throw new RuntimeException("Could not save uploaded file for {$prefix}.");
        }

        return $filename;
    }
}
