<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditService;
use App\Services\AuthService;
use App\Support\Auth;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\ValidationException;

final class AuthController extends Controller
{
    private const LOGIN_SIDE = [
        'title'   => 'Masuk',
        'eyebrow' => 'Selamat datang kembali',
        'quote'   => 'Pantau lamaran, jadwal pertemuan, dan laporan magangmu <b>dalam satu tempat.</b>',
        'points'  => ['Status lamaran dan keputusan terbaru', 'Konfirmasi pertemuan dengan satu klik', 'Unggah laporan mingguan langsung dari HP'],
    ];
    private const REGISTER_SIDE = [
        'title'   => 'Daftar',
        'eyebrow' => 'Buat akun peserta',
        'quote'   => '<b>Satu akun</b> untuk seluruh proses — seleksi, pertemuan, hingga laporan akhir.',
        'points'  => ['Simpan draf lamaran kapan saja', 'Berkas tersimpan privat dan aman', 'Notifikasi setiap ada keputusan'],
    ];

    public function showLogin(Request $r): Response
    {
        return $this->view('auth/login', self::LOGIN_SIDE + ['errors' => [], 'old' => [], 'message' => ''], 200, 'auth');
    }

    public function login(Request $r): Response
    {
        try {
            $user = AuthService::attempt((string) $r->input('email', ''), $r->raw('password'), $r->ip());
        } catch (ValidationException | HttpException $e) {
            return $this->view('auth/login', self::LOGIN_SIDE + [
                'errors'  => $e->fields,
                'old'     => ['email' => (string) $r->input('email', '')],
                'message' => $e->getMessage(),
            ], $e->status, 'auth');
        }
        Auth::login($user);
        AuditService::record((int) $user['id'], 'user.login', 'user', (int) $user['id']);
        $intended = Session::pull('intended');
        return $this->redirect($this->safeLocal($intended, Auth::homeUrl($user)));
    }

    public function demoLogin(Request $r): Response
    {
        $user = AuthService::demoLogin((string) $r->input('email', ''));
        Auth::login($user);
        return $this->redirect(Auth::homeUrl($user));
    }

    public function showRegister(Request $r): Response
    {
        return $this->view('auth/register', self::REGISTER_SIDE + ['errors' => [], 'old' => []], 200, 'auth');
    }

    public function register(Request $r): Response
    {
        $input = [
            'name'                  => (string) $r->input('name', ''),
            'email'                 => (string) $r->input('email', ''),
            'password'              => $r->raw('password'),
            'password_confirmation' => $r->raw('password_confirmation'),
            'agree'                 => (string) $r->input('agree', ''),
        ];
        try {
            $user = AuthService::register($input);
        } catch (ValidationException $e) {
            unset($input['password'], $input['password_confirmation']); // password tidak dirender ulang
            return $this->view('auth/register', self::REGISTER_SIDE + ['errors' => $e->fields, 'old' => $input], 422, 'auth');
        }
        Auth::login($user);
        Flash::success('Akun berhasil dibuat. Selamat datang, ' . explode(' ', $user['name'])[0] . '!');
        return $this->redirect('/participant/dashboard');
    }

    public function logout(Request $r): Response
    {
        $id = Auth::id();
        Auth::logout();
        if ($id) {
            AuditService::record($id, 'user.logout', 'user', $id);
        }
        Flash::success('Kamu sudah keluar.');
        return $this->redirect('/login');
    }
}
