<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ApplicationRepository;
use App\Repositories\ProfileRepository;
use App\Repositories\UserRepository;
use App\Services\ApplicationService;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Support\Auth;
use App\Support\Db;
use App\Support\Flash;
use App\Support\Request;
use App\Support\Response;
use App\Support\Validator;
use App\Support\ValidationException;

/** P-11 Profil & ganti password (semua role); field profil peserta hanya untuk peserta. */
final class ProfileController extends Controller
{
    public function show(Request $r): Response
    {
        return $this->render([], [], [], 200);
    }

    public function update(Request $r): Response
    {
        $user = $this->user();
        $input = [];
        foreach (['name', 'phone', 'institution', 'study_program', 'education_level'] as $k) {
            $input[$k] = (string) $r->input($k, '');
        }
        $v = new Validator($input);
        $v->required('name', 'Nama wajib diisi.')->length('name', 2, 150, 'Nama 2–150 karakter.');
        if ($user['role'] === 'participant') {
            $v->regex('phone', '/^[0-9+\-\s().]{8,30}$/', 'No. HP tidak valid.')
              ->length('institution', 2, 180, 'Nama kampus terlalu panjang.')
              ->length('study_program', 2, 150, 'Program studi terlalu panjang.');
            if ($input['education_level'] !== '') {
                $v->in('education_level', ApplicationService::EDUCATION_LEVELS, 'Pilih jenjang pendidikan.');
            }
        }
        try {
            $v->validate();
        } catch (ValidationException $e) {
            return $this->render($e->fields, $input, [], 422);
        }
        Db::transaction(static function () use ($user, $input): void {
            UserRepository::updateName((int) $user['id'], $input['name']);
            if ($user['role'] === 'participant') {
                ProfileRepository::upsert((int) $user['id'], $input);
            }
            AuditService::record((int) $user['id'], 'user.profile_updated', 'user', (int) $user['id']);
        });
        Flash::success('Profil tersimpan. Perubahan tidak mengubah data lamaran yang sudah dikirim.');
        return $this->redirect('/profile');
    }

    public function password(Request $r): Response
    {
        $user = $this->user();
        try {
            AuthService::changePassword($user, [
                'current_password'          => $r->raw('current_password'),
                'new_password'              => $r->raw('new_password'),
                'new_password_confirmation' => $r->raw('new_password_confirmation'),
            ]);
        } catch (ValidationException $e) {
            return $this->render([], [], $e->fields, 422);
        }
        // auth_version naik: session lain menjadi tidak berlaku; login ulang session ini.
        Auth::login(UserRepository::find((int) $user['id']));
        Flash::success('Password berhasil diperbarui.');
        return $this->redirect('/profile');
    }

    private function render(array $errors, array $old, array $pwErrors, int $status): Response
    {
        $user = $this->user();
        return $this->view('profile/show', [
            'title'    => 'Profil',
            'nav'      => 'profil',
            'user'     => $user,
            'profile'  => $user['role'] === 'participant' ? ProfileRepository::find((int) $user['id']) : null,
            'app'      => $user['role'] === 'participant' ? ApplicationRepository::latestForParticipant((int) $user['id']) : null,
            'levels'   => ApplicationService::EDUCATION_LEVELS,
            'errors'   => $errors,
            'old'      => $old,
            'pwErrors' => $pwErrors,
        ], $status);
    }
}
