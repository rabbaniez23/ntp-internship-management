<?php
declare(strict_types=1);

use App\Support\Clock;
use App\Support\Config;
use App\Support\Csp;
use App\Support\Csrf;
use App\Support\Status;

/** Escape HTML (ENT_QUOTES | ENT_SUBSTITUTE, UTF-8). Wajib untuk semua data di view. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL lokal + query string. */
function url(string $path, array $query = []): string
{
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

/** URL aset statis dengan cache-busting berdasarkan waktu ubah file. */
function asset(string $path): string
{
    $file = BASE_PATH . '/public/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return '/' . ltrim($path, '/') . $v;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Key idempotensi baru per render form (beda dari CSRF). */
function operation_field(): string
{
    return '<input type="hidden" name="operation_key" value="' . bin2hex(random_bytes(16)) . '">';
}

function nonce(): string
{
    return e(Csp::nonce());
}

function demo_mode(): bool
{
    return (bool) Config::get('app.demo_mode', false);
}

/** Ikon SVG (dihidrasi oleh app.js dari <i data-ico>). */
function icon(string $name, string $cls = ''): string
{
    return '<i data-ico="' . e($name) . '"' . ($cls !== '' ? ' data-cls="' . e($cls) . '"' : '') . '></i>';
}

function badge(string $status, string $label = ''): string
{
    return '<span class="badge badge-' . e(Status::tone($status)) . '">' . e($label !== '' ? $label : Status::label($status)) . '</span>';
}

function status_label(string $status): string
{
    return Status::label($status);
}

function initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $out .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $out !== '' ? $out : '?';
}

/** Avatar inisial dengan warna stabil per nama (sama seperti app.js). */
function avatar(string $name, string $size = ''): string
{
    $h = 0;
    for ($i = 0, $n = strlen($name); $i < $n; $i++) {
        $h = ($h * 31 + ord($name[$i])) & 0xFFFFFFFF;
    }
    $cls = 'avatar c' . (($h % 6) + 1) . ($size !== '' ? ' ' . $size : '');
    return '<span class="' . $cls . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

/** Tanggal DATE (Y-m-d) → "4 Januari 2027" atau "4 Jan 2027". */
function fmt_date(?string $date, bool $short = false): string
{
    if (!$date) {
        return '—';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
    if ($d === false) {
        return e($date);
    }
    $m = (int) $d->format('n') - 1;
    return $d->format('j') . ' ' . ($short ? BULAN_PENDEK[$m] : BULAN[$m]) . ' ' . $d->format('Y');
}

/** Timestamp UTC dari DB → waktu lokal "5 November 2026, 11.30 WIB". */
function fmt_dt(?string $utc, bool $short = false): string
{
    if (!$utc) {
        return '—';
    }
    $d = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(Clock::localZone());
    $m = (int) $d->format('n') - 1;
    return $d->format('j') . ' ' . ($short ? BULAN_PENDEK[$m] : BULAN[$m]) . ' ' . $d->format('Y') . ', ' . $d->format('H.i') . ' WIB';
}

/** "Selasa, 10 November 2026" untuk hari ini (zona operasional). */
function today_long(): string
{
    $d = new DateTimeImmutable(Clock::todayLocal());
    return HARI[(int) $d->format('w')] . ', ' . fmt_date($d->format('Y-m-d'));
}

/** Waktu relatif singkat untuk notifikasi. */
function time_ago(?string $utc): string
{
    if (!$utc) {
        return '';
    }
    $diff = Clock::nowUtc()->getTimestamp() - (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->getTimestamp();
    return match (true) {
        $diff < 60     => 'Baru saja',
        $diff < 3600   => intdiv($diff, 60) . ' menit lalu',
        $diff < 86400  => intdiv($diff, 3600) . ' jam lalu',
        $diff < 172800 => 'Kemarin',
        default        => fmt_dt($utc, true),
    };
}

function file_size(int $bytes): string
{
    return $bytes >= 1048576
        ? number_format($bytes / 1048576, 1, ',', '.') . ' MB'
        : max(1, (int) round($bytes / 1024)) . ' KB';
}

/** Ambil nilai lama form (setelah error validasi) atau nilai default. */
function old(array $old, string $key, mixed $default = ''): string
{
    return e(array_key_exists($key, $old) ? $old[$key] : $default);
}

/** Pesan error satu field. */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<div class="error-text" id="' . e($key) . '-err">' . e($errors[$key]) . '</div>' : '';
}

function invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="' . e($key) . '-err"' : '';
}

/** "S1 Teknik Informatika" — jenjang tidak diulang bila program studi sudah memuatnya. */
function study_label(?string $level, ?string $program): string
{
    $level = trim((string) $level);
    $program = trim((string) $program);
    if ($level !== '' && $program !== '' && stripos($program, $level . ' ') === 0) {
        return $program;
    }
    return trim($level . ' ' . $program);
}

/** "09.00 – 10.00 WIB" dari dua DATETIME UTC. */
function fmt_time_range(string $startUtc, string $endUtc): string
{
    return Clock::toLocal($startUtc)->format('H.i') . ' – ' . Clock::toLocal($endUtc)->format('H.i') . ' WIB';
}

/** Bagian tanggal lokal untuk date tile: ['mo' => 'Nov', 'dy' => '17', 'wk' => 'Selasa', 'date' => '2026-11-17']. */
function local_parts(string $utc): array
{
    $d = Clock::toLocal($utc);
    return ['mo' => BULAN_PENDEK[(int) $d->format('n') - 1], 'dy' => $d->format('j'), 'wk' => HARI[(int) $d->format('w')], 'date' => $d->format('Y-m-d'), 'time' => $d->format('H:i')];
}
