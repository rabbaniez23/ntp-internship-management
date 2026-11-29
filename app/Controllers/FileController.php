<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Policies\ApplicationPolicy;
use App\Repositories\ApplicationRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\FileRepository;
use App\Services\AuditService;
use App\Services\FileService;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;

/**
 * GET /files/{id}/download — satu-satunya jalan membuka berkas privat (docs/07 §7).
 * Izin diturunkan dari lamaran pemilik file; di luar scope dijawab 404.
 */
final class FileController extends Controller
{
    public function download(Request $r, int $id): Response
    {
        $user = $this->user();
        $file = FileRepository::find($id);
        if ($file === null || $file['quarantined_at'] !== null) {
            throw HttpException::notFound('Berkas tidak ditemukan.');
        }

        $allowed = false;
        foreach (DocumentRepository::versionsForFile($id) as $use) {
            $app = ApplicationRepository::find((int) $use['application_id']);
            if ($app === null || !ApplicationPolicy::canView($user, $app)) {
                continue;
            }
            // HR/departemen hanya melihat berkas yang sudah dikirim (bukan draf peserta).
            if ($user['role'] !== 'participant' && (int) $use['submission_version'] > (int) $app['current_submission_version']) {
                continue;
            }
            $allowed = true;
            break;
        }
        if (!$allowed) {
            throw HttpException::notFound('Berkas tidak ditemukan.');
        }

        $path = FileService::path($file);
        if (!is_file($path)) {
            throw HttpException::notFound('Berkas tidak tersedia di penyimpanan.');
        }
        if ($user['role'] !== 'participant') {
            AuditService::record((int) $user['id'], 'file.downloaded', 'file', $id);
        }
        return Response::download($path, $file['original_name'], 'application/pdf');
    }
}
