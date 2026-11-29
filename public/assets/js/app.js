/* =====================================================================
   NTP Internship Management — frontend (JavaScript murni)
   - Ikon SVG inline (sprite), app shell per role, komponen UI.
   - Data contoh; pada backend PHP, shell & data dirender server.
   ===================================================================== */
(function () {
  'use strict';

  /* ---------- Ikon (24×24, stroke) ---------- */
  var ICONS = {
    home: '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
    file: '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="M8 13h8M8 17h5"/>',
    calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    briefcase: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
    clipboard: '<rect x="5" y="4" width="14" height="17" rx="2"/><rect x="9" y="2" width="6" height="4" rx="1"/><path d="M9 11h6M9 15h4"/>',
    checkCircle: '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
    bell: '<path d="M6 16v-5a6 6 0 1 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
    grid: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    pie: '<path d="M12 3a9 9 0 1 0 9 9h-9z"/><path d="M15 3.5A9 9 0 0 1 20.5 9H15z"/>',
    chart: '<path d="M3 21h18"/><path d="M6 17v-5M11 17V7M16 17v-8M21 17v-3"/>',
    download: '<path d="M12 4v11m0 0-4-4m4 4 4-4M4 19h16"/>',
    upload: '<path d="M12 16V5m0 0-4 4m4-4 4 4M4 19h16"/>',
    sliders: '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
    x: '<path d="M6 6l12 12M18 6 6 18"/>',
    logout: '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
    chevronRight: '<path d="m9 6 6 6-6 6"/>',
    chevronLeft: '<path d="m15 6-6 6 6 6"/>',
    chevronDown: '<path d="m6 9 6 6 6-6"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    pin: '<path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
    video: '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
    alert: '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17v.5"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    eyeOff: '<path d="M3 3l18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.8 8.3 2 12 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
    edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
    filter: '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
    arrowRight: '<path d="M5 12h14m-6-6 6 6-6 6"/>',
    arrowLeft: '<path d="M19 12H5m6-6-6 6 6 6"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    phone: '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
    building: '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1M10 21v-3h4v3"/>',
    cap: '<path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5M22 9v6"/>',
    award: '<circle cx="12" cy="9" r="6"/><path d="m8.5 14-1.5 7 5-3 5 3-1.5-7"/>',
    trend: '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
    message: '<path d="M4 4h16v12H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',
    more: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
    check: '<path d="m5 12 5 5 9-10"/>',
    xCircle: '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
    refresh: '<path d="M20 11a8 8 0 0 0-14.5-4.5L4 8M4 4v4h4M4 13a8 8 0 0 0 14.5 4.5L20 16M20 20v-4h-4"/>',
    lock: '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    shield: '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    sparkle: '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 3v4M17 5h4"/>',
    send: '<path d="M21 3 3 10l7 3 3 7z"/><path d="m10 13 4-4"/>',
    star: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
    image: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
    target: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
    layers: '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
    flag: '<path d="M5 21V4h11l-1.5 4L16 12H5"/>',
    code: '<path d="m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>',
    coins: '<ellipse cx="9" cy="7" rx="6" ry="3"/><path d="M3 7v5c0 1.7 2.7 3 6 3s6-1.3 6-3V7"/><path d="M15 11.5c3 .3 6 1.4 6 3.5 0 1.7-2.7 3-6 3-1.2 0-2.3-.2-3.2-.5"/>',
    megaphone: '<path d="M3 10v4a1 1 0 0 0 1 1h3l8 5V4L7 9H4a1 1 0 0 0-1 1z"/><path d="M19 9a4 4 0 0 1 0 6"/>',
    heart: '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
    history: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
    hourglass: '<path d="M6 3h12M6 21h12M7 3c0 5 10 5 10 9s-10 4-10 9M17 3c0 5-10 5-10 9s10 4 10 9"/>',
    pause: '<path d="M8 5v14M16 5v14"/>',
    play: '<path d="M7 4.5v15l12.5-7.5z"/>',
    paperclip:'<path d="M20 11.5 12 19.5a5 5 0 0 1-7-7l8.5-8.5a3.5 3.5 0 0 1 5 5L10 17.5a2 2 0 0 1-3-3l7.5-7.5"/>'
  };
  function icon(name, cls) {
    return '<svg class="ico' + (cls ? ' ' + cls : '') + '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + (ICONS[name] || '') + '</svg>';
  }
  /* <i data-ico="name" data-cls="ico-lg"></i> → SVG */
  function hydrateIcons(root) {
    (root || document).querySelectorAll('i[data-ico]').forEach(function (el) {
      el.outerHTML = icon(el.dataset.ico, el.dataset.cls);
    });
  }

  /* ---------- Util ---------- */
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function initials(name) {
    return String(name).replace(/\b(Demo)\b/g, '').trim().split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0); }).join('').toUpperCase() || '?';
  }
  function avatar(name, size) {
    var h = 0; for (var i = 0; i < name.length; i++) h = (h * 31 + name.charCodeAt(i)) >>> 0;
    return '<span class="avatar c' + (h % 6 + 1) + (size ? ' ' + size : '') + '" aria-hidden="true">' + esc(initials(name)) + '</span>';
  }

  /* ---------- Status (machine-readable → label Indonesia) — docs/02_BUSINESS_RULES.md ---------- */
  var STATUS = {
    draft: ['Draf', 'draft'],
    submitted: ['Dikirim', 'info'],
    under_review: ['Sedang ditinjau', 'info'],
    revision_requested: ['Perlu revisi', 'warning'],
    document_approved: ['Berkas disetujui', 'success'],
    meeting_scheduled: ['Pertemuan dijadwalkan', 'info'],
    awaiting_final_decision: ['Menunggu keputusan', 'info'],
    final_approved: ['Lolos seleksi · menunggu penempatan', 'warning'],
    accepted: ['Diterima', 'success'],
    rejected: ['Ditolak', 'danger'],
    withdrawn: ['Dibatalkan', 'danger'],
    pending: ['Menunggu', 'warning'],
    approved: ['Disetujui', 'success'],
    confirmed: ['Dikonfirmasi', 'success'],
    reschedule_requested: ['Minta jadwal lain', 'warning'],
    scheduled: ['Terjadwal', 'info'],
    completed: ['Selesai', 'success'],
    cancelled: ['Dibatalkan', 'danger'],
    no_show: ['Tidak hadir', 'danger'],
    pending_confirmation: ['Menunggu konfirmasi', 'warning'],
    active: ['Aktif', 'success'],
    pending_completion: ['Menunggu penyelesaian', 'info'],
    terminated: ['Dihentikan', 'danger'],
    not_due: ['Belum dibuka', 'draft'],
    late: ['Terlambat', 'danger']
  };
  function badge(status) {
    var s = STATUS[status] || [status, 'draft'];
    return '<span class="badge badge-' + s[1] + '">' + esc(s[0]) + '</span>';
  }

  /* ---------- Menu per role (docs/05_SCREEN_SPECIFICATIONS.md §1) ---------- */
  var MENUS = {
    peserta: [
      ['Utama', [['dashboard', 'Dashboard', 'home']]],
      ['Seleksi', [['lamaran', 'Lamaran saya', 'file'], ['pertemuan', 'Jadwal pertemuan', 'calendar']]],
      ['Magang', [['magang', 'Magang saya', 'briefcase'], ['laporan', 'Laporan mingguan', 'clipboard', 1], ['laporan-akhir', 'Laporan akhir', 'award']]],
      ['Akun', [['notifikasi', 'Notifikasi', 'bell', 3], ['profil', 'Profil', 'user']]]
    ],
    hr: [
      ['Utama', [['dashboard', 'Dashboard', 'home']]],
      ['Seleksi', [['lamaran', 'Lamaran', 'file', 12], ['pertemuan', 'Pertemuan', 'calendar']]],
      ['Penempatan', [['penempatan', 'Penempatan', 'briefcase', 2], ['kalender', 'Kalender', 'grid'], ['kuota', 'Kuota tahunan', 'pie']]],
      ['Laporan', [['monitoring', 'Monitoring laporan', 'chart'], ['ekspor', 'Ekspor CSV', 'download']]],
      ['Sistem', [['pengaturan', 'Pengaturan', 'sliders'], ['notifikasi', 'Notifikasi', 'bell', 5]]]
    ],
    departemen: [
      ['Utama', [['dashboard', 'Dashboard', 'home']]],
      ['Seleksi', [['kandidat', 'Kandidat', 'users', 2], ['pertemuan', 'Pertemuan saya', 'calendar']]],
      ['Bimbingan', [['peserta', 'Peserta departemen', 'briefcase'], ['kalender', 'Kalender departemen', 'grid'], ['laporan', 'Laporan bimbingan', 'clipboard', 3]]],
      ['Akun', [['notifikasi', 'Notifikasi', 'bell', 2]]]
    ]
  };
  var USERS = {
    peserta: { name: 'Rina Maharani', role: 'Peserta', email: 'peserta@demo.test' },
    hr: { name: 'Admin HR', role: 'HR Pengelola', email: 'hr@demo.test' },
    departemen: { name: 'Bayu Pratama', role: 'Pembimbing · Dept. IT', email: 'dept@demo.test' }
  };
  var NOTIFS = {
    peserta: [
      ['calendar', 'gold', 'Pertemuan dijadwalkan 17 November 2026, 09.00 WIB. Mohon konfirmasi kehadiran.', '2 jam lalu', true, 'pertemuan.html'],
      ['checkCircle', 'green', 'Departemen IT menyetujui berkasmu (versi 2).', 'Kemarin, 15.20 WIB', true, 'lamaran.html'],
      ['checkCircle', 'green', 'HR menyetujui berkasmu (versi 2).', '5 November 2026', true, 'lamaran.html'],
      ['alert', 'gold', 'Berkas perlu revisi: surat pengantar belum ditandatangani.', '29 Oktober 2026', false, 'lamaran.html'],
      ['send', '', 'Lamaran MAG-2026-0042 berhasil dikirim.', '27 Oktober 2026', false, 'lamaran.html']
    ],
    hr: [
      ['file', '', '3 lamaran baru menunggu pemeriksaan berkas HR.', '30 menit lalu', true, 'lamaran.html'],
      ['briefcase', 'gold', 'Dewi Lestari lolos seleksi dan siap disahkan penempatannya.', '1 jam lalu', true, 'penempatan.html'],
      ['calendar', '', 'Rina Maharani belum mengonfirmasi pertemuan 17 Nov.', '3 jam lalu', true, 'pertemuan.html'],
      ['alert', 'red', 'Laporan Minggu ke-8 Hadi Saputra terlambat 2 hari.', 'Kemarin', true, 'monitoring.html'],
      ['pie', 'gold', 'Kuota Departemen IT 2027 tersisa 2 penerimaan.', 'Kemarin', true, 'kuota.html'],
      ['checkCircle', 'green', 'Penempatan Eko Wijaya dikonfirmasi peserta.', '6 November 2026', false, 'penempatan.html']
    ],
    departemen: [
      ['users', 'gold', 'Sari Anggraini mengirim berkas versi 2 — menunggu review Departemen.', '1 jam lalu', true, 'kandidat-detail.html'],
      ['clipboard', '', 'Hadi Saputra mengirim Laporan Minggu ke-7.', '3 jam lalu', true, 'laporan-review.html'],
      ['calendar', '', 'Pertemuan dengan Rina Maharani: 17 November 2026, 09.00 WIB.', 'Kemarin', false, 'pertemuan.html'],
      ['checkCircle', 'green', 'HR mengesahkan penempatan Eko Wijaya di Departemen IT.', '6 November 2026', false, 'peserta.html']
    ]
  };

  /* ---------- App shell ---------- */
  function buildShell() {
    var body = document.body, role = body.dataset.role;
    if (!role || !MENUS[role]) return;
    var nav = body.dataset.nav || body.dataset.page, title = body.dataset.title || '';
    var user = USERS[role], content = document.getElementById('page');
    var unread = NOTIFS[role].filter(function (n) { return n[4]; }).length;

    var navHtml = MENUS[role].map(function (g) {
      return '<li class="nav-label" aria-hidden="true">' + g[0] + '</li>' + g[1].map(function (m) {
        var cur = m[0] === nav ? ' aria-current="page"' : '';
        var count = m[3] ? '<span class="nav-count" aria-label="' + m[3] + ' perlu tindakan">' + m[3] + '</span>' : '';
        return '<li><a href="' + m[0] + '.html"' + cur + '>' + icon(m[2]) + '<span>' + esc(m[1]) + '</span>' + count + '</a></li>';
      }).join('');
    }).join('');

    var notifHtml = NOTIFS[role].slice(0, 4).map(notifItem).join('');

    var shell = document.createElement('div');
    shell.className = 'shell';
    shell.innerHTML =
      '<a class="skip-link" href="#main">Lewati ke konten</a>' +
      '<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">' +
        '<div style="display:flex;align-items:center;padding-right:14px"><a class="brand brand-stack" href="dashboard.html"><span class="logo-chip"><img src="../assets/img/logo-ntp.webp" alt="PT Nusantara Turbin dan Propulsi" width="230" height="34"></span><small>Internship Management</small></a>' +
        '<button class="icon-btn sidebar-close" id="sbClose" aria-label="Tutup menu">' + icon('x') + '</button></div>' +
        '<nav><ul class="nav">' + navHtml + '</ul></nav>' +
        
        '<div class="sidebar-user">' + avatar(user.name) + '<div class="who">' + esc(user.name) + '<span>' + esc(user.role) + '</span></div></div>' +
      '</aside>' +
      '<div class="backdrop" id="backdrop"></div>' +
      '<div class="main">' +
        
        '<header class="topbar">' +
          '<button class="icon-btn menu-toggle" id="menuBtn" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu">' + icon('menu') + '</button>' +
          '<form class="search" role="search" onsubmit="return false"><label class="sr-only" for="gsearch">Cari</label><div class="input-icon">' + icon('search') + '<input class="input" id="gsearch" type="search" placeholder="' + (role === 'peserta' ? 'Cari laporan, jadwal…' : 'Cari nama, email, atau nomor lamaran…') + '"></div></form>' +
          '<div class="spacer"></div>' +
          '<div class="pop-wrap"><button class="icon-btn" data-pop="notifPop" aria-expanded="false" aria-controls="notifPop" aria-label="Notifikasi, ' + unread + ' belum dibaca">' + icon('bell') + (unread ? '<span class="dot"></span>' : '') + '</button>' +
            '<div class="popover" id="notifPop" role="dialog" aria-label="Notifikasi"><div class="popover-head"><strong>Notifikasi</strong><span class="badge badge-brand no-dot">' + unread + ' baru</span></div>' + notifHtml +
            '<div class="popover-foot"><a href="notifikasi.html">Lihat semua notifikasi</a></div></div></div>' +
          '<div class="pop-wrap"><button class="user-btn" data-pop="userPop" aria-expanded="false" aria-controls="userPop">' + avatar(user.name, 'sm') + '<span class="u-text">' + esc(user.name.split(' ')[0]) + '<span class="role">' + esc(user.role) + '</span></span>' + icon('chevronDown', 'ico-sm') + '</button>' +
            '<div class="popover narrow" id="userPop"><div class="popover-head"><div><strong>' + esc(user.name) + '</strong><div class="xs muted">' + esc(user.email) + '</div></div></div>' +
            '<ul class="menu-list">' + (role === 'peserta' ? '<li><a href="profil.html">' + icon('user') + 'Profil saya</a></li>' : '') +
            '<li><a href="notifikasi.html">' + icon('bell') + 'Notifikasi</a></li>' +
            '<li><form action="../masuk.html" method="get"><button class="danger" type="submit">' + icon('logout') + 'Keluar</button></form></li></ul></div></div>' +
        '</header>' +
        '<main class="content" id="main" tabindex="-1"></main>' +
        '<footer class="app-footer"><span>© 2026 PT Nusantara Turbin dan Propulsi · Internship Management</span><span>Waktu ditampilkan dalam WIB</span></footer>' +
      '</div>' +
      '<div class="toasts" id="toasts" aria-live="polite"></div>';
    body.insertBefore(shell, body.firstChild);
    document.getElementById('main').appendChild(content);
    content.hidden = false;

  }

  /* ---------- Drawer sidebar (shell dari server maupun buildShell) ---------- */
  function initDrawer() {
    // Drawer: aria-expanded, Escape menutup, fokus kembali ke pemicu.
    var btn = document.getElementById('menuBtn'), sb = document.getElementById('sidebar'), bd = document.getElementById('backdrop');
    if (!btn || !sb || !bd) return;
    function setOpen(open) {
      sb.classList.toggle('open', open); bd.classList.toggle('open', open);
      btn.setAttribute('aria-expanded', String(open));
      if (open) sb.querySelector('.nav a').focus(); else btn.focus();
    }
    btn.addEventListener('click', function () { setOpen(!sb.classList.contains('open')); });
    var sbc = document.getElementById('sbClose'); if (sbc) sbc.addEventListener('click', function () { setOpen(false); });
    bd.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && sb.classList.contains('open')) setOpen(false); });
    // Focus trap sederhana untuk drawer
    sb.addEventListener('keydown', function (e) {
      if (e.key !== 'Tab' || !sb.classList.contains('open')) return;
      var f = sb.querySelectorAll('a, button'), first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });
  }
  function notifItem(n) {
    return '<a class="notif' + (n[4] ? ' unread' : '') + '" href="' + n[5] + '"><span class="n-ico ' + n[1] + '">' + icon(n[0]) + '</span><span><span class="n-title">' + esc(n[2]) + '</span><span class="n-time" style="display:block">' + esc(n[3]) + '</span></span></a>';
  }

  /* ---------- Popover ---------- */
  function initPopovers() {
    document.addEventListener('click', function (e) {
      var trg = e.target.closest('[data-pop]');
      document.querySelectorAll('.popover.open').forEach(function (p) {
        if (!trg || p.id !== trg.dataset.pop) { if (!p.contains(e.target)) close(p); }
      });
      if (trg) {
        var p = document.getElementById(trg.dataset.pop), open = !p.classList.contains('open');
        p.classList.toggle('open', open); trg.setAttribute('aria-expanded', String(open));
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      document.querySelectorAll('.popover.open').forEach(function (p) { close(p); var t = document.querySelector('[data-pop="' + p.id + '"]'); if (t) t.focus(); });
    });
    function close(p) { p.classList.remove('open'); var t = document.querySelector('[data-pop="' + p.id + '"]'); if (t) t.setAttribute('aria-expanded', 'false'); }
  }

  /* ---------- Toast ---------- */
  function toast(msg, type) {
    var box = document.getElementById('toasts');
    if (!box) { box = document.createElement('div'); box.className = 'toasts'; box.id = 'toasts'; box.setAttribute('aria-live', 'polite'); document.body.appendChild(box); }
    var t = document.createElement('div');
    t.className = 'toast' + (type === 'error' ? ' err' : '');
    t.setAttribute('role', type === 'error' ? 'alert' : 'status');
    t.innerHTML = icon(type === 'error' ? 'alert' : 'checkCircle') + '<span>' + esc(msg) + '</span>';
    box.appendChild(t);
    if (type !== 'error') setTimeout(function () { t.remove(); }, 4200); // error tidak hilang otomatis
    else t.addEventListener('click', function () { t.remove(); });
  }

  /* ---------- Modal (native <dialog>) ---------- */
  function initModals() {
    document.addEventListener('click', function (e) {
      var o = e.target.closest('[data-modal]');
      if (o) { var d = document.getElementById(o.dataset.modal); if (d) { d._trigger = o; d.showModal(); } }
      var c = e.target.closest('[data-close]');
      if (c) { var dlg = c.closest('dialog'); if (dlg) dlg.close(); }
    });
    document.querySelectorAll('dialog.modal').forEach(function (d) {
      d.addEventListener('close', function () { if (d._trigger) d._trigger.focus(); });
      d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
      var form = d.querySelector('form[data-confirm]');
      if (form) form.addEventListener('submit', function (e) {
        e.preventDefault();
        var req = form.querySelector('[data-required]');
        if (req && !req.value.trim()) {
          req.setAttribute('aria-invalid', 'true');
          var er = form.querySelector('.error-text'); if (er) er.textContent = 'Alasan wajib diisi.';
          req.focus(); return;
        }
        if (req) req.removeAttribute('aria-invalid');
        d.close(); toast(form.dataset.confirm);
      });
    });
  }

  /* ---------- Tabs (WAI-ARIA, panah kiri/kanan) ---------- */
  function initTabs() {
    document.querySelectorAll('[role=tablist]').forEach(function (list) {
      var tabs = Array.prototype.slice.call(list.querySelectorAll('[role=tab]'));
      function select(t) {
        tabs.forEach(function (x) {
          var on = x === t; x.setAttribute('aria-selected', String(on)); x.tabIndex = on ? 0 : -1;
          var p = document.getElementById(x.getAttribute('aria-controls')); if (p) p.hidden = !on;
        });
      }
      tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { select(t); });
        t.addEventListener('keydown', function (e) {
          var j = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : null;
          if (j === null) return; e.preventDefault();
          var n = tabs[(j + tabs.length) % tabs.length]; select(n); n.focus();
        });
      });
      select(tabs.filter(function (t) { return t.getAttribute('aria-selected') === 'true'; })[0] || tabs[0]);
    });
  }

  /* ---------- Dropzone file (PDF, maks. 10 MiB) ---------- */
  function initDropzones() {
    document.querySelectorAll('.dropzone').forEach(function (dz) {
      var input = dz.querySelector('input[type=file]'), meta = dz.querySelector('.dz-meta'), orig = meta ? meta.textContent : '';
      var max = (parseFloat(dz.dataset.maxMb) || 10) * 1048576;
      ['dragenter', 'dragover'].forEach(function (ev) { dz.addEventListener(ev, function () { dz.classList.add('drag'); }); });
      ['dragleave', 'drop'].forEach(function (ev) { dz.addEventListener(ev, function () { dz.classList.remove('drag'); }); });
      input.addEventListener('change', function () {
        var f = input.files[0]; dz.classList.remove('has-file', 'has-error');
        if (!f) { meta.textContent = orig; return; }
        if (f.type !== 'application/pdf' && !/\.pdf$/i.test(f.name)) { fail('Format tidak didukung — pilih file PDF.'); return; }
        if (f.size > max) { fail('File terlalu besar (' + (f.size / 1048576).toFixed(1) + ' MB). Maksimal ' + (max / 1048576) + ' MB.'); return; }
        dz.classList.add('has-file');
        meta.textContent = '✓ ' + f.name + ' · ' + (f.size / 1048576).toFixed(2) + ' MB — siap dikirim';
        var ic = dz.querySelector('.dz-ico'); if (ic) ic.innerHTML = icon('checkCircle', 'ico-lg');
      });
      function fail(msg) { input.value = ''; dz.classList.add('has-error'); meta.textContent = msg; }
    });
  }

  /* ---------- Misc ---------- */
  function initMisc() {
    // Toggle password
    document.querySelectorAll('.toggle-pw').forEach(function (b) {
      b.addEventListener('click', function () {
        var i = document.getElementById(b.getAttribute('aria-controls')), show = i.type === 'password';
        i.type = show ? 'text' : 'password';
        b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        b.innerHTML = icon(show ? 'eyeOff' : 'eye');
      });
    });
    // Tombol/form dengan notifikasi
    document.addEventListener('click', function (e) {
      var t = e.target.closest('[data-toast]');
      if (t && !t.closest('form[data-demo]')) { e.preventDefault(); toast(t.dataset.toast); }
    });
    document.querySelectorAll('form[data-demo]').forEach(function (f) {
      f.addEventListener('submit', function (e) { e.preventDefault(); toast(f.dataset.demo); });
    });
    // Segmented single-select
    document.querySelectorAll('.segmented[data-toggle]').forEach(function (s) {
      s.addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b) return;
        s.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
        s.dispatchEvent(new CustomEvent('change', { detail: b.dataset.value }));
      });
    });
    // Gambar opsional: bila file belum ada, tampilkan placeholder.
    document.querySelectorAll('.photo img').forEach(function (img) {
      function gone() { img.remove(); }
      if (img.complete && !img.naturalWidth) gone(); else img.addEventListener('error', gone);
    });
    // Reveal on scroll
    var els = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (en) { en.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('in'); io.unobserve(x.target); } }); }, { threshold: .12 });
      els.forEach(function (el) { io.observe(el); });
    } else els.forEach(function (el) { el.classList.add('in'); });
    // Header publik
    var ph = document.querySelector('.pub-header');
    if (ph) {
      var onScroll = function () { ph.classList.toggle('scrolled', window.scrollY > 24 || ph.dataset.solid === '1'); };
      window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
      var mt = ph.querySelector('.mobile-toggle'), mm = document.getElementById('mobileMenu');
      if (mt && mm) mt.addEventListener('click', function () {
        var o = !mm.classList.contains('open'); mm.classList.toggle('open', o); mt.setAttribute('aria-expanded', String(o));
        if (o) ph.classList.add('scrolled'); else onScroll();
      });
    }
  }

  /* ---------- Renderer bersama ---------- */
  // Kalender tahunan (docs/04 §Kalender): kartu bulan + alternatif daftar.
  function renderCalendar(el, confirmed, planned, opts) {
    opts = opts || {};
    var months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var max = Math.max.apply(null, confirmed.concat([1]));
    el.innerHTML = months.map(function (m, i) {
      var n = confirmed[i], r = n / max, lvl = n === 0 ? 0 : r <= .34 ? 1 : r <= .67 ? 2 : 3;
      return '<a class="month' + (opts.current === i ? ' current' : '') + '" href="#bulan-' + (i + 1) + '" data-lvl="' + lvl + '" aria-label="' + m + ': ' + n + ' peserta terkonfirmasi' + (planned[i] ? ', ' + planned[i] + ' rencana belum dikonfirmasi' : '') + '">' +
        '<span class="m">' + m + (opts.current === i ? '<span class="badge badge-brand no-dot">Bulan ini</span>' : '') + '</span>' +
        '<span class="n">' + n + '</span><span class="lbl">peserta terkonfirmasi</span>' +
        '<span class="foot">' + (planned[i] ? '<span class="badge badge-warning">' + planned[i] + ' rencana</span>' : '<span class="xs subtle">Tidak ada rencana tertunda</span>') + '</span></a>';
    }).join('');
  }
  function renderNotifPage(el) {
    var role = document.body.dataset.role;
    el.innerHTML = NOTIFS[role].map(notifItem).join('');
  }

  window.NTP = { esc: esc, badge: badge, icon: icon, avatar: avatar, toast: toast, STATUS: STATUS, renderCalendar: renderCalendar, renderNotifPage: renderNotifPage, hydrateIcons: hydrateIcons };

  document.addEventListener('DOMContentLoaded', function () {
    buildShell();
    document.querySelectorAll('[data-status]').forEach(function (el) { el.outerHTML = badge(el.dataset.status); });
    document.querySelectorAll('[data-avatar]').forEach(function (el) { el.outerHTML = avatar(el.dataset.avatar, el.dataset.size); });
    hydrateIcons();
    initDrawer(); initPopovers(); initModals(); initTabs(); initDropzones(); initMisc();
    document.querySelectorAll('form[data-noop]').forEach(function (f) { f.addEventListener('submit', function (e) { e.preventDefault(); }); });
    document.querySelectorAll('template[data-flash]').forEach(function (t) { toast(t.content.textContent.trim(), t.dataset.flash === 'error' ? 'error' : ''); });
    document.querySelectorAll('[data-confirm-submit]').forEach(function (b) { b.addEventListener('click', function (e) { var d = document.getElementById(b.dataset.confirmSubmit); if (d && d.showModal) { e.preventDefault(); d._trigger = b; d.showModal(); } }); });
    document.querySelectorAll('select[name=mode]').forEach(function (sel) { var f = sel.form; if (!f) return; var sync = function () { f.querySelectorAll('[data-mode]').forEach(function (el) { el.hidden = el.dataset.mode !== sel.value; }); }; sel.addEventListener('change', sync); });
    document.querySelectorAll('select[data-nav]').forEach(function (sel) { sel.addEventListener('change', function () { location.href = sel.dataset.nav + encodeURIComponent(sel.value); }); });
    document.querySelectorAll('form[data-autosubmit] select').forEach(function (sel) { sel.addEventListener('change', function () { sel.form.submit(); }); });
    document.querySelectorAll('dialog[data-open]').forEach(function (d) { if (d.showModal) d.showModal(); });
    document.querySelectorAll('form[data-once]').forEach(function (f) { f.addEventListener('submit', function () { var b = f.querySelector('[type=submit]'); if (b) setTimeout(function () { b.disabled = true; }, 0); }); });
    document.dispatchEvent(new CustomEvent('ntp:ready'));
  });
})();
