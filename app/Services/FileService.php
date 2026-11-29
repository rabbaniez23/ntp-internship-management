<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\FileRepository;
use App\Support\Config;
use App\Support\ValidationException;
use finfo;

/**
 * Upload & penyimpanan file privat (docs/07 §7): PDF saja, maks 10 MiB,
 * dicek error upload PHP, ekstensi, MIME fileinfo, dan signature %PDF-.
 * Nama di disk acak (random_bytes), tidak pernah memakai nama asli sebagai path.
 */
final class FileService
{
    public static function root(): string
    {
        return rtrim((string) Config::get('paths.storage'), '/\\') . '/private';
    }

    public static function path(array $file): string
    {
        // storage_key hanya berisi [a-f0-9/]: aman dijadikan path.
        return self::root() . '/' . $file['storage_key'];
    }

    /**
     * Validasi & simpan upload PDF. Mengembalikan id baris files.
     * $field dipakai untuk pesan error per field.
     */
    public static function storeUploadedPdf(?array $upload, int $userId, string $field, int $maxBytes = 0): int
    {
        $maxBytes = $maxBytes > 0 ? $maxBytes : (int) Config::get('upload.max_bytes', 10485760);
        $fail = static fn (string $msg) => throw new ValidationException([$field => $msg], $msg);

        if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $fail('Pilih file PDF terlebih dahulu.');
        }
        $err = (int) $upload['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $fail('File terlalu besar. Maksimal ' . intdiv($maxBytes, 1048576) . ' MB.');
        }
        if ($err !== UPLOAD_ERR_OK) {
            $fail('Upload gagal. Coba lagi.');
        }
        $size = (int) $upload['size'];
        if ($size <= 0) {
            $fail('File kosong.');
        }
        if ($size > $maxBytes) {
            $fail('File terlalu besar. Maksimal ' . intdiv($maxBytes, 1048576) . ' MB.');
        }

        $name = (string) $upload['name'];
        $base = basename(str_replace('\\', '/', $name));
        if (!preg_match('/^[^\/\x00]+\.pdf$/i', $base) || preg_match('/\.(php\d?|phtml|html?|svg|js|exe)\./i', $base)) {
            $fail('Format tidak didukung. Pilih file PDF.');
        }

        $tmp = (string) $upload['tmp_name'];
        $isUploaded = is_uploaded_file($tmp) || (PHP_SAPI === 'cli' && is_file($tmp));
        if (!$isUploaded) {
            $fail('Upload gagal. Coba lagi.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        $head = (string) file_get_contents($tmp, false, null, 0, 5);
        if ($mime !== 'application/pdf' || $head !== '%PDF-') {
            $fail('Isi file bukan PDF yang valid.');
        }

        $key = gmdate('Y/m') . '/' . bin2hex(random_bytes(20)) . '.pdf';
        $dest = self::root() . '/' . $key;
        if (!is_dir(dirname($dest)) && !mkdir(dirname($dest), 0700, true) && !is_dir(dirname($dest))) {
            throw new \RuntimeException('Folder penyimpanan tidak dapat dibuat.');
        }
        $moved = PHP_SAPI === 'cli' ? copy($tmp, $dest) : move_uploaded_file($tmp, $dest);
        if (!$moved) {
            throw new \RuntimeException('File tidak dapat disimpan.');
        }
        @chmod($dest, 0600);

        return FileRepository::create([
            'storage_key'   => $key,
            'original_name' => mb_substr($base, 0, 255),
            'detected_mime' => 'application/pdf',
            'size_bytes'    => $size,
            'sha256'        => hash_file('sha256', $dest),
            'uploaded_by'   => $userId,
        ]);
    }

    /** Simpan PDF dari isi byte (dipakai seed demo). */
    public static function storeBytes(string $bytes, string $originalName, int $userId): int
    {
        $key = gmdate('Y/m') . '/' . bin2hex(random_bytes(20)) . '.pdf';
        $dest = self::root() . '/' . $key;
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0700, true);
        }
        file_put_contents($dest, $bytes);
        @chmod($dest, 0600);
        return FileRepository::create([
            'storage_key'   => $key,
            'original_name' => $originalName,
            'detected_mime' => 'application/pdf',
            'size_bytes'    => strlen($bytes),
            'sha256'        => hash('sha256', $bytes),
            'uploaded_by'   => $userId,
        ]);
    }
}
