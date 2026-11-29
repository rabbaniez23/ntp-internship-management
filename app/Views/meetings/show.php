<?php
/**
 * Detail pertemuan (semua role sesuai policy).
 * @var array $m @var array $people @var ?array $mine @var bool $isHr @var bool $started @var array $counts
 * @var array $others @var string $backUrl @var array $errors @var array $old @var ?string $openForm
 */
use App\Support\View;

$id = (int) $m['id'];
$p = local_parts($m['starts_at']);
$scheduled = $m['status'] === 'scheduled';
$roleText = static fn (array $u) => match ($u['role']) { 'hr' => 'HR', 'department' => 'Departemen', default => 'Peserta' };
$unconfirmed = $counts['pending'] + $counts['reschedule_requested'];
$open = static fn (string $f) => $openForm === $f ? ' data-open' : '';
?>
<div class="page-head">
  <div>
    <ol class="crumbs"><li><a href="<?= e($backUrl) ?>">Pertemuan</a></li><li><?= e($m['public_number']) ?></li></ol>
    <h1>Pertemuan seleksi — <?= e($m['participant_name']) ?></h1>
    <p><?= e($m['department_name']) ?> · <?= e($m['public_number']) ?> · jadwal versi <?= (int) $m['version'] ?></p>
  </div>
  <div class="actions"><?= badge($m['status']) ?><a class="btn btn-ghost" href="<?= e($backUrl) ?>"><?= icon('arrowLeft') ?>Kembali</a></div>
</div>

<?php if ($m['status'] === 'completed'): ?>
  <div class="alert alert-success"><?= icon('checkCircle') ?><p>Pertemuan selesai <?= e(fmt_dt($m['completed_at'], true)) ?>. Keputusan akhir diberikan HR dan departemen di halaman lamaran.</p></div>
<?php elseif (in_array($m['status'], ['cancelled', 'no_show'], true)): ?>
  <div class="alert alert-warning"><?= icon('info') ?><p>Pertemuan ini <?= $m['status'] === 'cancelled' ? 'dibatalkan' : 'dicatat tidak hadir' ?>. HR dapat menjadwalkan pertemuan baru.</p></div>
<?php endif ?>

<div class="grid grid-main">
  <div class="stack">
    <div class="card">
      <div class="meeting">
        <div class="date-tile"><div class="mo"><?= e($p['mo']) ?></div><div class="dy"><?= e($p['dy']) ?></div><div class="wk"><?= e($p['wk']) ?></div></div>
        <div class="m-body">
          <h3 class="mb-0"><?= e(fmt_date($p['date'])) ?></h3>
          <div class="m-meta">
            <span><?= icon('clock', 'ico-sm') ?><?= e(fmt_time_range($m['starts_at'], $m['ends_at'])) ?></span>
            <span><?= icon($m['mode'] === 'online' ? 'video' : 'pin', 'ico-sm') ?><?= $m['mode'] === 'online' ? 'Daring' : 'Luring' ?></span>
          </div>
          <?php if ($scheduled && $mine && $mine['response'] === 'pending'): ?>
            <div class="alert alert-warning mb-0" style="margin-top:4px"><?= icon('info') ?><p>Kamu belum mengonfirmasi kehadiran untuk jadwal ini.</p></div>
          <?php endif ?>
        </div>
      </div>
      <hr>
      <h3>Tautan &amp; catatan</h3>
      <?php if ($m['mode'] === 'online'): ?>
        <div class="kv"><span>Tautan rapat</span><span><a href="<?= e((string) $m['meeting_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $m['meeting_url']) ?></a></span></div>
      <?php else: ?>
        <div class="kv"><span>Lokasi</span><span><?= e((string) $m['location']) ?></span></div>
      <?php endif ?>
      <div class="kv"><span>Catatan</span><span><?= $m['public_note'] ? e($m['public_note']) : '—' ?></span></div>

      <hr>
      <h3>Peserta rapat <span class="muted small">(versi <?= (int) $m['version'] ?>)</span></h3>
      <ul class="list">
        <?php foreach ($people as $u): ?>
          <li><span class="person"><?= avatar($u['name'], 'sm') ?><span><span class="name"><?= e($u['name']) ?><?= $mine && (int) $u['user_id'] === (int) $mine['user_id'] ? ' (kamu)' : '' ?></span><span class="sub"><?= e($roleText($u)) ?><?= $u['response_note'] ? ' · “' . e($u['response_note']) . '”' : '' ?></span></span></span><?= badge($u['response']) ?></li>
        <?php endforeach ?>
      </ul>

      <?php if ($scheduled && $mine): ?>
        <div class="btn-row mt-24">
          <?php if ($mine['response'] !== 'confirmed'): ?>
            <form method="post" action="/meetings/<?= $id ?>/response" data-once>
              <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $m['version'] ?>"><input type="hidden" name="response" value="confirmed">
              <button class="btn btn-primary" type="submit"><?= icon('check') ?>Konfirmasi hadir</button>
            </form>
          <?php endif ?>
          <button class="btn btn-ghost" type="button" data-modal="reschedDlg"><?= icon('refresh') ?>Minta jadwal lain</button>
        </div>
      <?php endif ?>
    </div>

    <?php if ($isHr && $m['internal_outcome']): ?>
      <div class="card">
        <h3><?= icon('lock', 'ico-sm') ?> Catatan hasil (internal)</h3>
        <p class="muted mb-0"><?= nl2br(e($m['internal_outcome'])) ?></p>
      </div>
    <?php endif ?>
  </div>

  <aside class="stack">
    <?php if ($isHr && $scheduled): ?>
      <div class="card">
        <h3>Tindakan HR</h3>
        <p class="small muted"><?= $unconfirmed > 0 ? "{$unconfirmed} peserta rapat belum mengonfirmasi." : 'Semua peserta rapat sudah konfirmasi.' ?></p>
        <div class="stack" style="gap:8px">
          <?php if ($started): ?>
            <button class="btn btn-primary btn-block" type="button" data-modal="doneDlg"><?= icon('checkCircle') ?>Tandai selesai</button>
            <button class="btn btn-ghost btn-block" type="button" data-modal="noshowDlg"><?= icon('xCircle') ?>Catat tidak hadir</button>
          <?php else: ?>
            <p class="xs subtle mb-0">Tandai selesai tersedia setelah <?= e(fmt_dt($m['starts_at'], true)) ?>.</p>
          <?php endif ?>
          <button class="btn btn-secondary btn-block" type="button" data-modal="editDlg" id="ubah"><?= icon('refresh') ?>Ubah jadwal</button>
          <button class="btn btn-danger-ghost btn-block" type="button" data-modal="cancelDlg">Batalkan pertemuan</button>
        </div>
      </div>
    <?php endif ?>
    <div class="card">
      <h3>Lamaran</h3>
      <div class="kv"><span>Nomor</span><span><?= e($m['public_number']) ?></span></div>
      <div class="kv"><span>Status</span><span><?= badge($m['application_status']) ?></span></div>
      <?php if ($isHr || \App\Support\Auth::user()['role'] === 'department'): ?>
        <a class="btn btn-ghost btn-block mt-16" href="/applications/<?= (int) $m['application_id'] ?>">Buka detail lamaran</a>
      <?php else: ?>
        <a class="btn btn-ghost btn-block mt-16" href="/participant/applications/<?= (int) $m['application_id'] ?>">Buka detail lamaran</a>
      <?php endif ?>
    </div>
    <?php if ($others): ?>
      <div class="card">
        <h3>Pertemuan lain lamaran ini</h3>
        <ul class="list">
          <?php foreach ($others as $o): ?>
            <li><a href="/meetings/<?= (int) $o['id'] ?>"><?= e(fmt_dt($o['starts_at'], true)) ?></a><?= badge($o['status']) ?></li>
          <?php endforeach ?>
        </ul>
      </div>
    <?php endif ?>
  </aside>
</div>

<?php if ($scheduled && $mine): ?>
<dialog class="modal" id="reschedDlg" aria-labelledby="rsT"<?= $open('respond') ?>>
  <form method="post" action="/meetings/<?= $id ?>/response" data-once>
    <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $m['version'] ?>"><input type="hidden" name="response" value="reschedule_requested">
    <div class="modal-head"><span class="m-ico"><?= icon('refresh') ?></span><div><h2 id="rsT">Minta jadwal lain</h2><p>HR akan meninjau permintaanmu dan mengirim jadwal baru. Jadwal saat ini belum berubah.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="field mb-0"><label for="rsNote">Alasan &amp; usulan waktu <span class="req">*</span></label><textarea class="input" id="rsNote" name="response_note" maxlength="1000" placeholder="Contoh: bentrok dengan ujian. Bisa Kamis 19 Nov pukul 13.00?"<?= invalid($errors, 'response_note') ?>><?= e((string) ($old['response_note'] ?? '')) ?></textarea><?= field_error($errors, 'response_note') ?></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Kirim permintaan</button></div>
  </form>
</dialog>
<?php endif ?>

<?php if ($isHr && $scheduled): ?>
<dialog class="modal" id="editDlg" aria-labelledby="edT"<?= $open('reschedule') ?>>
  <form method="post" action="/hr/meetings/<?= $id ?>/reschedule" data-once>
    <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $m['version'] ?>">
    <div class="modal-head"><span class="m-ico"><?= icon('refresh') ?></span><div><h2 id="edT">Ubah jadwal</h2><p>Versi jadwal naik dan semua peserta rapat diminta konfirmasi ulang.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <?= View::partial('partials/meeting-form', ['old' => $openForm === 'reschedule' ? $old : [], 'errors' => $openForm === 'reschedule' ? $errors : [], 'meeting' => $m]) ?>
      <div class="field mb-0"><label for="edReason">Alasan perubahan <span class="req">*</span></label><input class="input" id="edReason" name="reason" maxlength="2000" value="<?= e((string) ($old['reason'] ?? '')) ?>"<?= invalid($errors, 'reason') ?>><?= field_error($errors, 'reason') ?></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Simpan jadwal baru</button></div>
  </form>
</dialog>

<dialog class="modal" id="cancelDlg" aria-labelledby="cnT"<?= $open('cancel') ?>>
  <form method="post" action="/hr/meetings/<?= $id ?>/cancel" data-once>
    <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $m['version'] ?>">
    <div class="modal-head"><span class="m-ico red"><?= icon('alert') ?></span><div><h2 id="cnT">Batalkan pertemuan?</h2><p>Lamaran kembali ke tahap “Berkas disetujui” dan dapat dijadwalkan ulang. Lamaran tidak otomatis ditolak.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body"><div class="field mb-0"><label for="cnReason">Alasan <span class="req">*</span></label><textarea class="input" id="cnReason" name="reason" maxlength="2000"<?= invalid($errors, 'reason') ?>><?= e($openForm === 'cancel' ? (string) ($old['reason'] ?? '') : '') ?></textarea><?= field_error($openForm === 'cancel' ? $errors : [], 'reason') ?></div></div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Kembali</button><button type="submit" class="btn btn-danger">Batalkan pertemuan</button></div>
  </form>
</dialog>

<?php if ($started): ?>
<dialog class="modal" id="doneDlg" aria-labelledby="dnT"<?= $open('complete') ?>>
  <form method="post" action="/hr/meetings/<?= $id ?>/complete" data-once>
    <?= csrf_field() ?><?= operation_field() ?><input type="hidden" name="expected_version" value="<?= (int) $m['version'] ?>">
    <div class="modal-head"><span class="m-ico"><?= icon('checkCircle') ?></span><div><h2 id="dnT">Tandai pertemuan selesai</h2><p>Setelah ini HR dan departemen dapat memberikan keputusan akhir.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="field"><label for="dnOut">Catatan hasil pertemuan <span class="req">*</span> <span class="muted small">(internal, tidak terlihat peserta)</span></label><textarea class="input" id="dnOut" name="internal_outcome" maxlength="4000"<?= invalid($errors, 'internal_outcome') ?>><?= e((string) ($old['internal_outcome'] ?? '')) ?></textarea><?= field_error($errors, 'internal_outcome') ?></div>
      <?php if ($unconfirmed > 0): ?>
        <div class="field mb-0"><label for="dnOv">Alasan pengecualian konfirmasi <span class="req">*</span></label><input class="input" id="dnOv" name="override_reason" maxlength="1000" placeholder="Contoh: semua hadir walau belum menekan konfirmasi." value="<?= e((string) ($old['override_reason'] ?? '')) ?>"<?= invalid($errors, 'override_reason') ?>><div class="help"><?= $unconfirmed ?> peserta rapat belum konfirmasi.</div><?= field_error($errors, 'override_reason') ?></div>
      <?php endif ?>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-primary">Tandai selesai</button></div>
  </form>
</dialog>

<dialog class="modal" id="noshowDlg" aria-labelledby="nsT"<?= $open('noshow') ?>>
  <form method="post" action="/hr/meetings/<?= $id ?>/no-show" data-once>
    <?= csrf_field() ?><input type="hidden" name="expected_version" value="<?= (int) $m['version'] ?>">
    <div class="modal-head"><span class="m-ico red"><?= icon('xCircle') ?></span><div><h2 id="nsT">Catat tidak hadir</h2><p>Lamaran kembali ke tahap “Berkas disetujui” dan dapat dijadwalkan ulang.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup"><?= icon('x') ?></button></div>
    <div class="modal-body">
      <fieldset class="field"><legend class="strong small">Siapa yang tidak hadir? <span class="req">*</span></legend>
        <?php foreach ($people as $u): ?><label class="check small mt-8"><input type="checkbox" name="absent_user_ids[]" value="<?= (int) $u['user_id'] ?>"<?= $u['role'] === 'participant' ? ' checked' : '' ?>><?= e($u['name']) ?> · <?= e($roleText($u)) ?></label><?php endforeach ?>
        <?= field_error($errors, 'absent_user_ids') ?>
      </fieldset>
      <div class="field mb-0"><label for="nsReason">Keterangan <span class="req">*</span></label><textarea class="input" id="nsReason" name="reason" maxlength="2000"><?= e($openForm === 'noshow' ? (string) ($old['reason'] ?? '') : '') ?></textarea><?= field_error($openForm === 'noshow' ? $errors : [], 'reason') ?></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button type="submit" class="btn btn-danger">Simpan</button></div>
  </form>
</dialog>
<?php endif ?>
<?php endif ?>
