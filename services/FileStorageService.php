<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Auth;
use App\Core\Database;

class FileStorageService
{
    public const IMAGE_MIMES = ['image/jpeg', 'image/png'];
    public const IMAGE_EXTS = ['jpg', 'jpeg', 'png'];

    public const PDF_MIMES = ['application/pdf'];
    public const PDF_EXTS = ['pdf'];

    public const MATERI_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'image/jpeg',
        'image/png',
        'video/mp4',
        'application/zip',
    ];
    public const MATERI_EXTS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'mp4', 'zip'];

    public static function store(
        array $file,
        string $subdir,
        array $allowedMimes,
        array $allowedExts,
        int $maxMb,
        string $visibility = 'private'
    ): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(self::uploadErrorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if ($tmpPath === '' || !is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            throw new \RuntimeException('File upload tidak valid.');
        }

        $size = (int) ($file['size'] ?? filesize($tmpPath));
        $maxBytes = $maxMb * 1024 * 1024;
        if ($size <= 0 || $size > $maxBytes) {
            throw new \RuntimeException("Ukuran file harus antara 1 byte hingga {$maxMb} MB.");
        }

        $originalName = basename((string) ($file['name'] ?? 'file'));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            throw new \RuntimeException('Ekstensi file .' . $ext . ' tidak diizinkan.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath) ?: 'application/octet-stream';
        if (!in_array($mime, $allowedMimes, true)) {
            throw new \RuntimeException("Tipe MIME file ({$mime}) tidak diizinkan.");
        }

        $uuid = self::generateUuid();
        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
        $dateDir = date('Y/m');
        $cleanSubdir = preg_replace('/[^a-zA-Z0-9_-]/', '', $subdir);

        if ($visibility === 'public') {
            $baseDir = App::config('paths.uploads') . '/' . $cleanSubdir . '/' . $dateDir;
            $relPath = 'uploads/' . $cleanSubdir . '/' . $dateDir . '/' . $randomName;
        } else {
            $baseDir = App::config('paths.private_storage') . '/' . $cleanSubdir . '/' . $dateDir;
            $relPath = 'storage/private/' . $cleanSubdir . '/' . $dateDir . '/' . $randomName;
        }

        if (!is_dir($baseDir) && !mkdir($baseDir, 0755, true) && !is_dir($baseDir)) {
            throw new \RuntimeException('Gagal membuat direktori penyimpanan file.');
        }

        $destPath = $baseDir . '/' . $randomName;
        $moved = is_uploaded_file($tmpPath) ? move_uploaded_file($tmpPath, $destPath) : copy($tmpPath, $destPath);
        if (!$moved) {
            throw new \RuntimeException('Gagal menyimpan file ke penyimpanan.');
        }

        Database::execute(
            "INSERT INTO file_storage (uuid, original_name, stored_name, stored_path, mime_type, extension, size_bytes, visibility, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$uuid, $originalName, $randomName, $relPath, $mime, $ext, $size, $visibility, Auth::id()]
        );

        return [
            'id' => Database::lastInsertId(),
            'uuid' => $uuid,
            'original_name' => $originalName,
            'stored_path' => $relPath,
            'mime_type' => $mime,
            'extension' => $ext,
            'size_bytes' => $size,
        ];
    }

    public static function findByUuid(string $uuid): ?array
    {
        return Database::fetchOne("SELECT * FROM file_storage WHERE uuid = ?", [$uuid]);
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne("SELECT * FROM file_storage WHERE id = ?", [$id]);
    }

    public static function streamFile(array $record, bool $download = false): never
    {
        $absPath = App::config('paths.root') . '/' . ltrim($record['stored_path'], '/');
        if (!is_file($absPath)) {
            http_response_code(404);
            die('File tidak ditemukan di server.');
        }

        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $record['mime_type']);
        header('Content-Length: ' . filesize($absPath));
        $disp = $download ? 'attachment' : 'inline';
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $record['original_name']);
        header("Content-Disposition: {$disp}; filename=\"{$safeName}\"");
        header('Cache-Control: private, max-age=300');
        readfile($absPath);
        exit;
    }

    public static function absolutePath(array $record): string
    {
        return App::config('paths.root') . '/' . ltrim($record['stored_path'], '/');
    }

    private static function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimal server.',
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang dipilih.',
            default => 'Terjadi kesalahan saat mengunggah file (kode ' . $code . ').',
        };
    }
}
