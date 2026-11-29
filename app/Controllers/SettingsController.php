<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DepartmentRepository;
use App\Repositories\DocumentRepository;
use App\Services\SettingsService;
use App\Support\Auth;
use App\Support\Db;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;
use App\Support\ValidationException;

/** H-11 Pengaturan (HR pengelola) + halaman publik reset password dengan tautan sekali pakai. */
final class SettingsController extends Controller
{
    private const TABS = ['accounts', 'departments', 'requirements', 'reports'];

    public function index(Request $r): Response
    {
        return $this->render((string) $r->query('tab', 'accounts'), [], [], null);
    }

    private function render(string $tab, array $errors, array $old, ?string $resetLink, int $status = 200, ?string $openForm = null): Response
    {
        $user = $this->user();
        $tab = in_array($tab, self::TABS, true) ? $tab : 'accounts';
        return $this->view('settings/index', [
            'title' => 'Pengaturan', 'nav' => 'pengaturan', 'tab' => $tab,
            'canManage' => (int) $user['can_manage_accounts'] === 1,
            'accounts' => Db::all("SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.role IN ('hr','department') ORDER BY u.role DESC, d.name, u.name"),
            'departments' => Db::all("SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.role = 'department' AND u.is_active = 1) AS staff FROM departments d ORDER BY d.name"),
            'requirements' => Db::all('SELECT * FROM document_requirements ORDER BY sort_order, id'),
            'errors' => $errors, 'old' => $old, 'resetLink' => $resetLink, 'openForm' => $openForm,
            'activeDepts' => DepartmentRepository::active(),
        ], $status);
    }

    private function act(string $tab, string $form, array $in, callable $fn, string $ok): Response
    {
        try {
            $link = $fn($this->user());
        } catch (ValidationException $e) {
            return $this->render($tab, $e->fields, $in, null, 422, $form);
        } catch (HttpException $e) {
            if ($e->status === 404) {
                throw $e;
            }
            Flash::error($e->getMessage());
            return $this->redirect("/hr/settings?tab={$tab}");
        }
        if (is_string($link)) {
            // Tautan hanya ditampilkan sekali di respons ini; tidak disimpan di flash/log.
            return $this->render($tab, [], [], $link)->withHeader('Cache-Control', 'no-store');
        }
        Flash::success($ok);
        return $this->redirect("/hr/settings?tab={$tab}");
    }

    public function saveDepartment(Request $r): Response
    {
        $in = ['id' => (string) $r->input('id', ''), 'code' => strtoupper((string) $r->input('code', '')), 'name' => (string) $r->input('name', ''), 'is_active' => (string) $r->input('is_active', '')];
        return $this->act('departments', 'dept' . $in['id'], $in, static fn (array $u) => SettingsService::saveDepartment($u, $in) && false, 'Departemen disimpan.');
    }

    public function saveRequirement(Request $r): Response
    {
        $in = [];
        foreach (['id', 'code', 'label', 'description', 'is_required', 'is_active', 'sort_order', 'max_mb'] as $k) {
            $in[$k] = (string) $r->input($k, '');
        }
        $in['code'] = strtoupper($in['code']);
        return $this->act('requirements', 'req' . $in['id'], $in, static fn (array $u) => SettingsService::saveRequirement($u, $in) && false, 'Checklist berkas disimpan. Berlaku untuk lamaran baru.');
    }

    public function createAccount(Request $r): Response
    {
        $in = [];
        foreach (['name', 'email', 'role', 'department_id', 'can_manage_accounts'] as $k) {
            $in[$k] = (string) $r->input($k, '');
        }
        return $this->act('accounts', 'account', $in, static function (array $u) use ($in): string {
            [, $token] = SettingsService::createAccount($u, $in);
            return $token;
        }, '');
    }

    public function toggleAccount(Request $r, int $id): Response
    {
        $active = $r->input('active') === '1';
        return $this->act('accounts', 'toggle', [], static fn (array $u) => SettingsService::setActive($u, $id, $active) ?? false, $active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan; sesi yang sedang berjalan diakhiri.');
    }

    public function resetLink(Request $r, int $id): Response
    {
        return $this->act('accounts', 'reset', [], static fn (array $u) => SettingsService::issueReset($u, $id), '');
    }

    // ---------- Publik: pakai tautan reset ----------

    public function showReset(Request $r): Response
    {
        $token = (string) $r->query('token', '');
        $row = SettingsService::findReset($token);
        return $this->view('auth/reset-password', ['title' => 'Buat password baru', 'eyebrow' => 'Bantuan akun', 'quote' => '<b>Tautan sekali pakai</b> dari HR. Setelah dipakai, tautan tidak berlaku lagi.', 'token' => $token, 'row' => $row, 'errors' => []], $row ? 200 : 410, 'auth');
    }

    public function doReset(Request $r): Response
    {
        $token = (string) $r->input('token', '');
        try {
            SettingsService::useReset($token, $r->raw('password'), $r->raw('password_confirmation'));
        } catch (ValidationException $e) {
            return $this->view('auth/reset-password', ['title' => 'Buat password baru', 'eyebrow' => 'Bantuan akun', 'quote' => '<b>Tautan sekali pakai</b> dari HR. Setelah dipakai, tautan tidak berlaku lagi.', 'token' => $token, 'row' => SettingsService::findReset($token), 'errors' => $e->fields], 422, 'auth');
        } catch (HttpException $e) {
            Flash::error($e->getMessage());
            return $this->redirect('/login');
        }
        if (Auth::user() !== null) {
            Auth::logout();
        }
        Flash::success('Password baru tersimpan. Silakan masuk.');
        return $this->redirect('/login');
    }
}
