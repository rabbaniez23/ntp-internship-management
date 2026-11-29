<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Policies\MeetingPolicy;
use App\Repositories\MeetingRepository;
use App\Services\MeetingService;
use App\Support\Clock;
use App\Support\Flash;
use App\Support\HttpException;
use App\Support\Request;
use App\Support\Response;
use App\Support\ValidationException;

/** Daftar & detail pertemuan untuk tiga role, serta aksi HR/peserta rapat (docs/08 §6). */
final class MeetingController extends Controller
{
    public function index(Request $r): Response
    {
        $user = $this->user();
        $upcoming = MeetingRepository::listFor($user, 'upcoming');
        $history = MeetingRepository::listFor($user, 'history', 100);
        foreach ($upcoming as &$m) {
            $m['people'] = MeetingRepository::participants((int) $m['id'], (int) $m['version']);
            $m['mine'] = null;
            foreach ($m['people'] as $p) {
                if ((int) $p['user_id'] === (int) $user['id']) {
                    $m['mine'] = $p;
                }
            }
        }
        unset($m);

        $data = ['title' => $user['role'] === 'department' ? 'Pertemuan saya' : ($user['role'] === 'hr' ? 'Pertemuan' : 'Jadwal pertemuan'), 'nav' => 'pertemuan', 'upcoming' => $upcoming, 'history' => $history];
        if ($user['role'] === 'hr') {
            $now = Clock::nowDb();
            $weekEnd = Clock::nowUtc()->modify('+7 days')->format('Y-m-d H:i:s.u');
            $monthStart = Clock::toLocal($now)->format('Y-m-01');
            $data += [
                'ready'       => MeetingRepository::readyToSchedule(),
                'thisWeek'    => count(array_filter($upcoming, static fn ($m) => $m['starts_at'] <= $weekEnd)),
                'unconfirmed' => count(array_filter($upcoming, static fn ($m) => array_filter($m['people'], static fn ($p) => $p['response'] === 'pending') !== [])),
                'resched'     => array_values(array_filter($upcoming, static fn ($m) => array_filter($m['people'], static fn ($p) => $p['response'] === 'reschedule_requested') !== [])),
                'overdue'     => array_values(array_filter($upcoming, static fn ($m) => $m['starts_at'] < $now)),
                'doneMonth'   => count(array_filter($history, static fn ($m) => $m['status'] === 'completed' && Clock::toLocal((string) $m['completed_at'])->format('Y-m-d') >= $monthStart)),
            ];
            return $this->view('meetings/hr-index', $data);
        }
        return $this->view('meetings/index', $data);
    }

    public function redirectToRole(Request $r): Response
    {
        return $this->redirect(match ($this->user()['role']) {
            'hr' => '/hr/meetings', 'department' => '/department/meetings', default => '/participant/meetings',
        });
    }

    public function show(Request $r, int $id): Response
    {
        return $this->render($id, [], [], null);
    }

    public function respond(Request $r, int $id): Response
    {
        $in = ['response' => (string) $r->input('response', ''), 'response_note' => (string) $r->input('response_note', '')];
        return $this->act($id, $in, 'respond', function (array $user) use ($id, $in, $r): string {
            MeetingService::respond($user, $id, $in['response'], $in['response_note'], $this->expectedVersion($r));
            return $in['response'] === 'confirmed' ? 'Kehadiran dikonfirmasi.' : 'Permintaan jadwal lain terkirim ke HR.';
        });
    }

    public function reschedule(Request $r, int $id): Response
    {
        $in = $this->scheduleInput($r) + ['reason' => (string) $r->input('reason', '')];
        return $this->act($id, $in, 'reschedule', static function (array $user) use ($id, $in): string {
            MeetingService::reschedule($user, $id, $in);
            return 'Jadwal diubah. Semua peserta rapat diminta konfirmasi ulang.';
        });
    }

    public function complete(Request $r, int $id): Response
    {
        $in = ['internal_outcome' => (string) $r->input('internal_outcome', ''), 'override_reason' => (string) $r->input('override_reason', ''),
               'expected_version' => (string) $r->input('expected_version', ''), 'operation_key' => (string) $r->input('operation_key', '')];
        return $this->act($id, $in, 'complete', static function (array $user) use ($id, $in): string {
            MeetingService::complete($user, $id, $in);
            return 'Pertemuan selesai. HR dan departemen kini dapat memberikan keputusan akhir.';
        });
    }

    public function cancel(Request $r, int $id): Response
    {
        $in = ['reason' => (string) $r->input('reason', ''), 'expected_version' => (string) $r->input('expected_version', '')];
        return $this->act($id, $in, 'cancel', static function (array $user) use ($id, $in): string {
            MeetingService::cancel($user, $id, $in);
            return 'Pertemuan dibatalkan. Lamaran kembali ke tahap siap dijadwalkan.';
        });
    }

    public function noShow(Request $r, int $id): Response
    {
        $in = ['reason' => (string) $r->input('reason', ''), 'expected_version' => (string) $r->input('expected_version', ''),
               'absent_user_ids' => (array) $r->input('absent_user_ids', [])];
        return $this->act($id, $in, 'noshow', static function (array $user) use ($id, $in): string {
            MeetingService::noShow($user, $id, $in);
            return 'Ketidakhadiran dicatat. Lamaran dapat dijadwalkan ulang.';
        });
    }

    /** Input jadwal yang sama dipakai form buat & ubah jadwal. */
    public static function scheduleInput(Request $r): array
    {
        return [
            'date'                => (string) $r->input('date', ''),
            'start_time'          => (string) $r->input('start_time', ''),
            'end_time'            => (string) $r->input('end_time', ''),
            'mode'                => (string) $r->input('mode', ''),
            'location'            => (string) $r->input('location', ''),
            'meeting_url'         => (string) $r->input('meeting_url', ''),
            'public_note'         => (string) $r->input('public_note', ''),
            'hr_user_ids'         => (array) $r->input('hr_user_ids', []),
            'department_user_ids' => (array) $r->input('department_user_ids', []),
            'expected_version'    => (string) $r->input('expected_version', ''),
        ];
    }

    private function act(int $id, array $in, string $form, callable $fn): Response
    {
        $user = $this->user();
        $m = MeetingRepository::find($id);
        if ($m === null || !MeetingPolicy::canView($user, $m)) {
            throw HttpException::notFound('Pertemuan tidak ditemukan.');
        }
        try {
            Flash::success($fn($user));
        } catch (ValidationException $e) {
            return $this->render($id, $e->fields, $in, $form, 422);
        } catch (HttpException $e) {
            if (in_array($e->status, [403, 404], true)) {
                throw $e;
            }
            Flash::error($e->getMessage());
        }
        return $this->redirect("/meetings/{$id}");
    }

    private function render(int $id, array $errors, array $old, ?string $openForm, int $status = 200): Response
    {
        $user = $this->user();
        $m = MeetingRepository::find($id);
        if ($m === null || !MeetingPolicy::canView($user, $m)) {
            throw HttpException::notFound('Pertemuan tidak ditemukan.');
        }
        $people = MeetingRepository::participants($id, (int) $m['version']);
        $mine = null;
        foreach ($people as $p) {
            if ((int) $p['user_id'] === (int) $user['id']) {
                $mine = $p;
            }
        }
        return $this->view('meetings/show', [
            'title'    => 'Detail pertemuan',
            'nav'      => 'pertemuan',
            'm'        => $m,
            'people'   => $people,
            'mine'     => $mine,
            'isHr'     => $user['role'] === 'hr',
            'started'  => $m['starts_at'] <= Clock::nowDb(),
            'counts'   => MeetingRepository::responseCounts($id, (int) $m['version']),
            'others'   => array_values(array_filter(MeetingRepository::forApplication((int) $m['application_id']), static fn ($x) => (int) $x['id'] !== $id)),
            'backUrl'  => match ($user['role']) { 'hr' => '/hr/meetings', 'department' => '/department/meetings', default => '/participant/meetings' },
            'errors'   => $errors,
            'old'      => $old,
            'openForm' => $openForm,
        ], $status);
    }
}
