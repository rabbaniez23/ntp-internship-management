# Design System — NTP Internship Management

## 1. Arah visual dan batas referensi

Karakter: profesional, rapi, terang, mudah dipindai. Mengadaptasi identitas warna dan tipografi NTP; layout aplikasi dirancang untuk kerja administratif. Pembacaan referensi menghasilkan biru `#002870`, emas `#F8B830`, abu `#E9EDF1`, font Lato, judul uppercase berjarak, tombol outline, dan pembuka dengan video. Tidak ada klaim bahwa seluruh tampilan NTP telah diperiksa melalui screenshot.

Landing page dapat memiliki hero besar. Dashboard menggunakan sidebar terlihat di desktop, kartu ringkasan, tabel, dan kalender. Jangan menempatkan video autoplay pada halaman kerja. Logo, foto, dan video publik NTP boleh dipakai (keputusan C-12); slot yang belum memiliki aset memakai placeholder bertuliskan identitas aplikasi.

## 2. Token warna

| Token | Nilai | Penggunaan |
| --- | --- | --- |
| `--color-brand` | `#002870` | Sidebar, judul, tombol utama, tautan |
| `--color-brand-hover` | `#001D52` | Hover tombol/nav utama |
| `--color-brand-soft` | `#EAF0FA` | Pilihan aktif dan panel informasi |
| `--color-accent` | `#F8B830` | Aksen, highlight kecil, CTA landing |
| `--color-accent-hover` | `#E3A11A` | Hover aksen |
| `--color-background` | `#F5F7FA` | Latar halaman kerja |
| `--color-surface` | `#FFFFFF` | Kartu, form, tabel |
| `--color-neutral-soft` | `#E9EDF1` | Area sekunder sesuai referensi |
| `--color-border` | `#D7DEE8` | Border dekoratif/table divider |
| `--color-input-border` | `#69788E` | Batas input yang harus mudah terlihat |
| `--color-text` | `#172B4D` | Teks utama |
| `--color-muted` | `#526176` | Label sekunder/metadata |
| `--color-success` | `#166534` | Teks keberhasilan |
| `--color-success-soft` | `#DCFCE7` | Badge approved |
| `--color-warning` | `#854D0E` | Teks menunggu/perlu tindakan |
| `--color-warning-soft` | `#FEF3C7` | Badge revisi/pending |
| `--color-danger` | `#B91C1C` | Penolakan/error |
| `--color-danger-soft` | `#FEE2E2` | Background error |
| `--color-info` | `#1D4ED8` | Informasi proses |
| `--color-info-soft` | `#DBEAFE` | Badge submitted |

Emas dengan teks putih tidak digunakan untuk teks kecil. Gunakan teks biru tua di atas emas; putih di atas biru tua. Target WCAG AA: teks normal 4,5:1, teks besar/nonteks penting 3:1. Ukur kontras pasangan final; keberadaan token bukan bukti kelulusan aksesibilitas.

```css
:root {
  --color-brand: #002870;
  --color-brand-hover: #001D52;
  --color-accent: #F8B830;
  --color-background: #F5F7FA;
  --color-surface: #FFFFFF;
  --color-text: #172B4D;
  --color-muted: #526176;
  --color-border: #D7DEE8;
  --color-input-border: #69788E;
  --font-body: 'Lato', Arial, sans-serif;
  --radius-sm: 4px;
  --radius-md: 8px;
  --radius-lg: 12px;
  --shadow-card: 0 2px 8px rgb(0 40 112 / 6%);
  --sidebar-width: 248px;
  --topbar-height: 72px;
}
```

Snippet adalah baseline token, bukan stylesheet lengkap. Semua komponen menggunakan token; jangan mengarang biru/emas berbeda di setiap layar.

## 3. Tipografi

Lato regular 400, bold 700, black 900; fallback Arial/sans-serif. Hosting font lokal dan sertakan lisensi distribusinya. File font belum disertakan dalam brief.

| Peran | Desktop | Mobile | Weight/line height |
| --- | --- | --- | --- |
| Hero landing | 48 px | 32 px | 900 / 1,15 |
| H1 halaman | 28 px | 24 px | 700 / 1,3 |
| H2 section | 22 px | 20 px | 700 / 1,35 |
| H3 kartu | 18 px | 18 px | 700 / 1,4 |
| Angka statistik | 32 px | 28 px | 900 / 1,2 |
| Body/form input | 16 px | 16 px | 400 / 1,5 |
| Label/button | 14–16 px | 14–16 px | 700 / 1,4 |
| Metadata | 13–14 px | 13–14 px | 400 / 1,5 |

Uppercase berjarak hanya untuk eyebrow/label section atau hero terpilih. Jangan membuat tabel, paragraf, atau seluruh navigasi uppercase; jangan menggunakan jarak huruf hero untuk input/form.

Pengecualian halaman publik (C-13): beranda dan halaman auth mengikuti gaya tipografi ntp.id — judul campuran Lato 300 (`.light`) dan 900, hero/menu/tombol kapital dengan letter-spacing 0,1–0,2rem, angka statistik Lato 300. Dashboard, tabel, dan form tetap memakai aturan di atas.

## 4. Spacing, bentuk, dan grid

Skala spacing: 4, 8, 12, 16, 20, 24, 32, 40, 48, 64 px. Jarak antar section 24–32 px; padding kartu 24 px desktop/16 px mobile. Radius 8 px input/button, 12 px kartu, pill hanya badge. Bayangan tipis; hindari glassmorphism, gradien berlebihan, dan chart dekoratif.

Container dashboard maksimum 1440 px, lebar fluida; form utama maksimum 760 px. Sidebar 248 px; konten desktop padding 32 px. Layar detail boleh menggunakan kolom utama 2/3 + ringkasan 1/3 pada lebar ≥1200 px.

| Breakpoint | Layout |
| --- | --- |
| <768 px | Sidebar drawer; konten satu kolom; padding 16 px |
| 768–1199 px | Navigasi ringkas/drawer; statistik dua kolom; padding 24 px |
| ≥1200 px | Sidebar tetap; statistik empat kolom; padding 32 px |

Grid kalender: 4 kolom desktop, 3 tablet lebar, 2 tablet kecil, 1 mobile sempit. Sertakan alternatif daftar bulan; jangan memaksa 12 kolom.

## 5. Komponen wajib

### App shell dan navigasi

Logo/nama aplikasi, sidebar sesuai role, penanda halaman aktif (latar lebih terang + indikator emas), judul/breadcrumb, notifikasi, menu akun/logout. Sidebar mobile memakai tombol dengan aria-expanded, focus trap saat terbuka, Escape menutup, fokus kembali ke pemicu. Logout form POST.

### Button

- Primary: biru/teks putih; satu tindakan utama pada satu area.
- Secondary: putih/outline biru; contoh “Simpan draf”.
- Accent: emas/teks biru; utamanya CTA landing, bukan semua tombol dashboard.
- Danger: merah; dipakai hanya penolakan, pembatalan, terminasi; dialog alasan wajib.
- Link button: untuk tindakan ringan tanpa border.
- Tinggi minimum 44 px, padding 12×16 px; state default/hover/focus/disabled/loading. Loading tetap menampilkan label tindakan; menonaktifkan double click tidak menggantikan idempotensi backend.

### Field dan form

Label selalu terlihat, tanda wajib dijelaskan, helper text sebelum error, error inline dihubungkan aria-describedby. Saat submit gagal, tampilkan ringkasan error di atas form dan pertahankan input non-file. File perlu dipilih ulang bila browser mengharuskannya; jelaskan, jangan berpura-pura tersimpan. Input tanggal mempunyai label tanggal mulai dan tanggal selesai, bukan placeholder saja.

### File upload

Area klik/tap plus input file native; drag-and-drop opsional. Tampilkan format PDF, maksimum 10 MiB/default konfigurasi, nama/ukuran file terpilih, progres/status pengiriman, dan opsi ganti sebelum submit. Error spesifik: terlalu besar, format tidak didukung, upload gagal. Jika memakai form biasa tanpa progres byte, tampilkan indikator proses yang jujur.

### Card statistik

Judul, angka, konteks/filter, link detail opsional. HR: “Kuota tahun 2027”, “Penerimaan terhitung”, “Sisa kuota”, “Aktif hari ini”. Jangan menjumlahkan angka aktif dengan penerimaan sebagai total baru. Card kuota wajib menyebut tahun.

### Badge dan status

| Kelompok | Tampilan | Contoh label |
| --- | --- | --- |
| Draft | Abu | Draf |
| Proses | Biru muda | Sedang ditinjau, Menunggu keputusan |
| Perlu tindakan | Kuning muda | Perlu revisi, Menunggu konfirmasi |
| Berhasil | Hijau muda | Berkas disetujui, Diterima, Laporan disetujui |
| Gagal/berhenti | Merah muda | Ditolak, Dibatalkan |

Gunakan teks/ikon selain warna. “Lolos seleksi · menunggu kuota” harus berbeda dari “Diterima”. Laporan yang late tetap menampilkan status review dan label keterlambatan terpisah.

### Tabel dan filter

Header semantik, caption/label, pagination default 20 baris, pilihan 20/50/100, pencarian nama/email/nomor lamaran. Filter di URL dan bertahan saat membuka detail/kembali. Sort hanya kolom allowlist. Pada HP, ringkasan kartu atau scroll horizontal dalam container berlabel; halaman keseluruhan tidak melebar. Checkbox bulk approval tidak dibuat pada MVP.

### Approval panel

Dua baris/kartu: HR dan Departemen; masing-masing status, aktor, waktu, versi, alasan publik. Tombol keputusan hanya pada pihak dan fase yang berhak. Decision lama diberi label “Versi sebelumnya”; tidak ditampilkan seolah berlaku. Catatan internal dipisahkan secara jelas dan tidak dikirim ke peserta.

### Timeline

Urutan: berkas dikirim, pemeriksaan, revisi bila ada, pertemuan, keputusan akhir, penempatan, konfirmasi, mulai, selesai. Tampilkan waktu dan langkah berikutnya. Tidak mengandalkan animasi.

### Kalender tahunan

Setiap kartu bulan: nama bulan, jumlah peserta unik pada bulan itu, jumlah rencana belum dikonfirmasi, dan link detail periode. Warna menunjukkan intensitas aktivitas, bukan sisa kuota penerimaan. Ringkasan kuota tahun dipasang terpisah di atas kalender. Detail bulan memakai daftar peserta/timeline horizontal yang dapat diakses dan filter departemen. Ketersediaan calon peserta hanya agregat tanpa nama peserta lain.

### Dialog dan pemberitahuan

Dialog fokus untuk tindakan berisiko: jelaskan objek, konsekuensi, alasan, tombol batal/lanjut. Kesuksesan nonkritis boleh toast dengan aria-live; hasil penting tetap terlihat di halaman. Error tidak menghilang otomatis. Empty state memberi tindakan yang relevan; loading skeleton tidak menampilkan angka palsu.

## 6. Pola konten

Bahasa Indonesia, istilah konsisten: “peserta”, “departemen”, “berkas”, “laporan mingguan”, “laporan akhir”, “kuota tahunan”. Tanggal tampilan “3 November 2026”, jam “09.00 WIB”; nilai form/API tetap ISO.

Contoh: “HR sudah menyetujui berkasmu. Menunggu keputusan Departemen IT.”; “Kuota Departemen IT tahun 2027 habis. HR dapat menyesuaikan alokasi atau mengusulkan periode lain.”; “Laporan Minggu ke-3 perlu revisi. Buka catatan pembimbing.” Hindari pesan mentah database, stack trace, dan istilah transaksi/ledger dalam alur pengguna.

## 7. Accessibility dan verifikasi UI

- Semua tindakan dapat dioperasikan keyboard; fokus terlihat dengan outline biru dan offset, kontras memenuhi target.
- Target sentuh minimal 44×44 px; font input 16 px pada HP.
- Tidak ada status hanya warna; ikon dekoratif aria-hidden.
- Respect prefers-reduced-motion; transisi 120–180 ms tanpa gerakan besar.
- Uji 360 px, 768 px, 1280 px, zoom 200%, dan navigasi keyboard.
- HTML semantik dan label field; kalender memiliki alternatif daftar.
- PDF diunduh melalui kontrol akses; viewer eksternal publik tidak digunakan untuk file privat.
