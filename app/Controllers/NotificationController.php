<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\NotificationRepository;
use App\Services\NotificationService;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;

final class NotificationController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $r): Response
    {
        $user = $this->user();
        $page = max(1, (int) $r->query('page', 1));
        $total = NotificationRepository::countAll((int) $user['id']);
        return $this->view('notifications/index', [
            'title' => 'Notifikasi',
            'nav'   => 'notifikasi',
            'items' => NotificationRepository::latest((int) $user['id'], self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page'  => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'unread'=> NotificationRepository::unreadCount((int) $user['id']),
        ]);
    }

    /** Tandai dibaca lalu buka target (izin tetap dicek di halaman tujuan). */
    public function open(Request $r, int $id): Response
    {
        $user = $this->user();
        $n = NotificationRepository::findForUser($id, (int) $user['id']);
        if ($n === null) {
            throw HttpException::notFound('Notifikasi tidak ditemukan.');
        }
        NotificationRepository::markRead($id, (int) $user['id']);
        return $this->redirect(NotificationService::targetUrl($n, $user['role']));
    }

    public function readAll(Request $r): Response
    {
        NotificationRepository::markAllRead((int) $this->user()['id']);
        Flash::success('Semua notifikasi ditandai sudah dibaca.');
        return $this->redirect('/notifications');
    }
}
