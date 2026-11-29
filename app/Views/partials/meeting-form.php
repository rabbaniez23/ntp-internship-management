<?php
/**
 * Isian jadwal pertemuan (buat / ubah). Dipakai di detail lamaran (HR) dan detail pertemuan.
 * @var array $old @var array $errors @var ?array $meeting (null saat membuat)
 * @var array $hrUsers @var array $deptUsers (hanya saat membuat) @var int $currentHrId
 */
$meeting ??= null;
$hrUsers ??= [];
$deptUsers ??= [];
$val = static function (string $k, string $default = '') use ($old): string {
    return e(isset($old[$k]) && is_string($old[$k]) ? $old[$k] : $default);
};
$p = $meeting ? local_parts($meeting['starts_at']) : null;
$endT = $meeting ? local_parts($meeting['ends_at'])['time'] : '';
$mode = $old['mode'] ?? ($meeting['mode'] ?? 'online');
$selHr = array_map('intval', (array) ($old['hr_user_ids'] ?? [$currentHrId ?? 0]));
$selDept = array_map('intval', (array) ($old['department_user_ids'] ?? (count($deptUsers) === 1 ? [(int) $deptUsers[0]['id']] : [])));
?>
<div class="form-grid">
  <div class="field"><label for="mDate">Tanggal <span class="req">*</span></label><input class="input" type="date" id="mDate" name="date" value="<?= $val('date', $p['date'] ?? '') ?>" min="<?= e(\App\Support\Clock::todayLocal()) ?>"<?= invalid($errors, 'date') ?>><?= field_error($errors, 'date') ?></div>
  <div class="field"><label for="mMode">Cara pertemuan <span class="req">*</span></label>
    <select class="input" id="mMode" name="mode"<?= invalid($errors, 'mode') ?>>
      <option value="online"<?= $mode === 'online' ? ' selected' : '' ?>>Daring (online)</option>
      <option value="onsite"<?= $mode === 'onsite' ? ' selected' : '' ?>>Luring (tatap muka)</option>
    </select><?= field_error($errors, 'mode') ?></div>
  <div class="field"><label for="mStart">Jam mulai (WIB) <span class="req">*</span></label><input class="input" type="time" id="mStart" name="start_time" value="<?= $val('start_time', $p['time'] ?? '09:00') ?>"<?= invalid($errors, 'start_time') ?>><?= field_error($errors, 'start_time') ?></div>
  <div class="field"><label for="mEnd">Jam selesai (WIB) <span class="req">*</span></label><input class="input" type="time" id="mEnd" name="end_time" value="<?= $val('end_time', $endT ?: '10:00') ?>"<?= invalid($errors, 'end_time') ?>><?= field_error($errors, 'end_time') ?></div>
</div>
<div class="field" data-mode="online"<?= $mode === 'online' ? '' : ' hidden' ?>><label for="mUrl">Tautan rapat <span class="req">*</span></label><input class="input" id="mUrl" name="meeting_url" placeholder="https://meet.google.com/…" value="<?= $val('meeting_url', (string) ($meeting['meeting_url'] ?? '')) ?>"<?= invalid($errors, 'meeting_url') ?>><?= field_error($errors, 'meeting_url') ?></div>
<div class="field" data-mode="onsite"<?= $mode === 'onsite' ? '' : ' hidden' ?>><label for="mLoc">Lokasi <span class="req">*</span></label><input class="input" id="mLoc" name="location" placeholder="Contoh: Ruang Rapat 2, Gedung Utama" value="<?= $val('location', (string) ($meeting['location'] ?? '')) ?>"<?= invalid($errors, 'location') ?>><?= field_error($errors, 'location') ?></div>
<?php if (!$meeting): ?>
  <div class="form-grid">
    <fieldset class="field"><legend class="strong small">HR yang hadir</legend>
      <?php foreach ($hrUsers as $u): ?>
        <label class="check small mt-8"><input type="checkbox" name="hr_user_ids[]" value="<?= (int) $u['id'] ?>"<?= in_array((int) $u['id'], $selHr, true) ? ' checked' : '' ?>><?= e($u['name']) ?></label>
      <?php endforeach ?>
      <?= field_error($errors, 'hr_user_ids') ?>
    </fieldset>
    <fieldset class="field"><legend class="strong small">Perwakilan departemen <span class="req">*</span></legend>
      <?php foreach ($deptUsers as $u): ?>
        <label class="check small mt-8"><input type="checkbox" name="department_user_ids[]" value="<?= (int) $u['id'] ?>"<?= in_array((int) $u['id'], $selDept, true) ? ' checked' : '' ?>><?= e($u['name']) ?></label>
      <?php endforeach ?>
      <?php if (!$deptUsers): ?><p class="small muted">Belum ada akun aktif di departemen ini.</p><?php endif ?>
      <?= field_error($errors, 'department_user_ids') ?>
    </fieldset>
  </div>
<?php endif ?>
<div class="field"><label for="mNote">Catatan untuk peserta <span class="muted small">(opsional)</span></label><textarea class="input" id="mNote" name="public_note" maxlength="2000" style="min-height:70px" placeholder="Contoh: siapkan portofolio, kamera aktif."<?= invalid($errors, 'public_note') ?>><?= $val('public_note', (string) ($meeting['public_note'] ?? '')) ?></textarea><?= field_error($errors, 'public_note') ?></div>
