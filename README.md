# Calseus Lab Management System

Aplikasi manajemen operasional untuk usaha perawatan, restorasi, dan perbaikan sepatu Calseus Lab. Dibangun dengan Laravel 12, Blade, Tailwind CSS v4, Alpine.js, Vite, dan Lucide.

Antarmuka berbahasa Indonesia; mata uang Rupiah; tanggal `DD/MM/YYYY`; zona waktu `Asia/Jakarta`.

## Modul

- **Dasbor** — ringkasan operasional, KPI, target mingguan, dan aktivitas pesanan.
- **Pelanggan & pesanan** — pelanggan, banyak sepatu per pesanan, inspeksi, rekomendasi layanan, persetujuan harga, pembayaran, invoice, pembatalan dan refund.
- **Calseus Care Passport** — foto before/after privat, inspeksi, riwayat layanan, aftercare, quality check, halaman cetak dan PDF.
- **Pengerjaan** — board kerja, SOP snapshot per layanan, checklist, timer, log waktu manual, pemakaian bahan, dan QC.
- **Katalog layanan** — harga minimum/maksimum, riwayat perubahan harga, SOP template.
- **Persediaan** — pemasok, pembelian, metode biaya rata-rata tertimbang, mutasi, pemakaian, penyesuaian stok dan dampak HPP.
- **Keuangan** — pembayaran/refund, pengeluaran, aset, penyusutan, arus kas, laba rugi, HPP, surplus ekonomi, neraca dan ekspor CSV/PDF.
- **Pemasaran** — insight nonkeuangan, target perencanaan, kalender konten dan berkas privat.
- **Administrasi** — akun dan role, pengaturan, saldo awal, serta log audit.
- **Customer Portal** — website publik, katalog layanan dari database, registrasi/login pelanggan, pemulihan password, profil pelanggan, booking appointment dengan kapasitas, pesanan dan Care Passport milik sendiri, persetujuan rekomendasi, pusat pembayaran dan bukti transfer, ulasan termoderasi, notifikasi, serta koleksi dan riwayat per sepatu.

Tidak ada transaksi nyata yang dibuat otomatis. Seeder demo bersifat opsional dan seluruh data demonstrasi diberi label **DATA DEMO**.

## Kebutuhan

- PHP 8.2+ (pengembangan ini diuji dengan PHP 8.3)
- Composer 2
- Node.js 20+ dan npm
- MySQL 8+ atau MariaDB yang kompatibel
- Ekstensi PHP: PDO MySQL, mbstring, OpenSSL, tokenizer, XML/DOM, ctype, fileinfo, GD, dan ZIP

## Instalasi lokal

```bash
composer install
copy .env.example .env
php artisan key:generate
```

Atur koneksi database di `.env`, lalu:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Buka URL yang ditampilkan `artisan serve`. Untuk pengembangan front-end gunakan `npm run dev`.

### Data demo (opsional, hanya lokal)

1. Pastikan database yang dipakai benar-benar database demo/lokal.
2. Atur `SEED_DEMO_DATA=true` di `.env`.
3. Jalankan `php artisan migrate:fresh --seed` **hanya pada database kosong yang boleh dihapus**.
4. Login dengan salah satu akun berikut:

| Role | Email |
| --- | --- |
| Owner | `owner@calseuslab.test` |
| Operator | `operator@calseuslab.test` |
| Finance | `finance@calseuslab.test` |
| Marketing | `marketing@calseuslab.test` |

Kata sandi semua akun demo: `CalseusDemo2026!`. Jangan gunakan kredensial demo untuk produksi.

### Membuat owner produksi

Gunakan `php artisan calseus:create-owner` untuk membuat akun owner melalui prompt CLI. Jangan aktifkan demo seeder di lingkungan produksi. Pastikan `.env` tidak disimpan ke Git.

## Role dan akses

| Modul | Owner | Operator | Finance | Marketing |
| --- | :---: | :---: | :---: | :---: |
| Dasbor | ✓ | ✓ | ✓ | — |
| Pelanggan dan baca pesanan | ✓ | ✓ | ✓ | — |
| Buat/ubah pelanggan, alur pesanan dan pengerjaan | ✓ | ✓ | — | — |
| Katalog layanan (baca) | ✓ | ✓ | ✓ | ✓ |
| Ubah layanan dan SOP template | ✓ | — | — | — |
| Persediaan/pemasok | ✓ | Baca | ✓ | — |
| Pembayaran, pengeluaran, aset, laporan | ✓ | — | ✓ | — |
| Insight dan konten pemasaran | ✓ | — | — | ✓ |
| Pengguna, pengaturan, log audit | ✓ | — | — | — |

Pembatasan diberlakukan oleh middleware server, bukan hanya penyembunyian menu.

## Customer Portal

Website publik tersedia di `/`, `/services`, `/how-it-works`, dan `/about`. Pelanggan dapat mendaftar di `/register`; akun dan data pelanggan dibuat dalam database utama yang sama. Akun pelanggan dibuat langsung dengan role `customer`, dan query portal membatasi pesanan, passport, serta foto berdasarkan `customer_id` dari sesi autentikasi. Admin tetap dapat menghubungkan akun ke data pelanggan yang sudah ada dari menu pengguna.

Katalog publik membaca layanan aktif beserta harga dan estimasi dari tabel `services`; tidak ada harga publik hardcoded. Pembuatan akun mewajibkan persetujuan privasi dan mencatat waktunya pada data pelanggan. Email pemulihan password memakai broker Laravel; lingkungan yang mengirim email harus mengatur `MAIL_*` di `.env`.

Pelanggan dapat meminta appointment dengan beberapa pasang sepatu, layanan minat, dan foto kondisi awal privat. Slot mengikuti hari, jam, dan kapasitas admin; reservation memakai transaksi dan row lock agar kapasitas tidak terlampaui. Booking menunggu konfirmasi manual. Owner/operator dapat mengonfirmasi, menolak, atau menjadwalkan ulang dari menu Appointment. Booking terkonfirmasi dapat diproses menjadi Order dengan record pelanggan utama yang sama, Care Passport dari workflow existing, dan salinan foto awal sebagai dokumentasi before.

Pelanggan dapat meninjau rekomendasi layanan per ronde persetujuan, menyetujui/menolak tiap layanan, atau mengirim pertanyaan klarifikasi. Keputusan dicatat pada pesanan dan riwayat audit yang sama dengan alur admin. Pelanggan juga menerima notifikasi dalam portal untuk pembaruan booking, persetujuan, pembayaran, dan status pesanan.

Pusat pembayaran menampilkan tagihan dan instruksi pembayaran dari pengaturan admin. Pelanggan dapat mengunggah bukti transfer privat; pengajuan berstatus menunggu dan belum mengubah ledger. Hanya finance/owner yang dapat memverifikasi atau menolak bukti di menu Payment Submissions; verifikasi membuat record `payments` resmi. Setelah pesanan selesai, pelanggan dapat menulis satu ulasan per pesanan. Ulasan disembunyikan sampai dimoderasi marketing/owner dan hanya tampil di situs publik bila `is_visible` diaktifkan.

Menu **Koleksi Sepatu** menampilkan setiap sepatu milik pelanggan beserta status Care Passport, layanan yang disetujui, pemeriksaan awal, riwayat pengerjaan, dokumentasi foto, dan tautan unduhan laporan. Semua halaman dan berkas portal dibatasi berdasarkan `customer_id` pengguna yang login.

Untuk mengaktifkan perubahan skema terbaru di database lokal, jalankan `php artisan migrate` setelah MySQL aktif. Jangan gunakan `migrate:fresh` pada database berisi data. Pengaturan `payment_instructions` ditambahkan secara idempotent oleh migrasi pelanggan.

## Kebijakan pelaporan

- Pendapatan diakui saat pesanan selesai berdasarkan harga yang disetujui.
- HPP memakai pemakaian bahan aktual yang dibebankan dengan rata-rata biaya persediaan tertimbang.
- Arus kas memakai pembayaran/refund dan pengeluaran kas aktual; pengeluaran nonkas tidak mengurangi kas.
- Pembelian persediaan dan aset bukan beban operasional biasa; penyusutan aset garis lurus dihitung terpisah.
- Nilai waktu pemilik dihitung dari log kerja × tarif per jam. Ini biaya ekonomi nonkas, bukan pengeluaran kas.
- Pesanan batal dengan pemakaian bahan menimbulkan penghapusan sesuai waktu pembatalan.
- Neraca tidak tersedia sebelum saldo awal divalidasi dan seimbang. Cek tanggal awal serta kelengkapan transaksi.
- Angka proposal 17 pasang/Rp515.000 dan target 20 pasang/Rp606.000 adalah acuan perencanaan saja, bukan transaksi aktual.

## Pengujian dan build

```bash
php artisan test
npm run build
```

Suite feature memakai SQLite `:memory:` dan menonaktifkan demo seeder. Uji mencakup role, pembatasan percobaan login, alur persetujuan pesanan, harga layanan, rata-rata tertimbang, koreksi stok, saldo awal/neraca, penyusutan, privasi berkas, validasi dasar, invoice, ekspor, serta isolasi data pelanggan untuk booking, foto, persetujuan per ronde, bukti pembayaran, ulasan, notifikasi, Care Passport, dan koleksi sepatu.

## Penyimpanan & keamanan

- Foto passport, bukti pembayaran, kuitansi, dan dokumen marketing berada di disk `local` privat; akses file melalui route terautentikasi dan dibatasi role.
- Gunakan HTTPS, `APP_DEBUG=false`, password database yang kuat, backup terenkripsi, serta izin filesystem minimum di produksi.
- Atur `SESSION_SECURE_COOKIE=true` di HTTPS. Jangan sajikan `storage/app/private` sebagai direktori publik.
- File `.env`, database lokal, log, cache, vendor, node_modules, dan build lokal tidak untuk di-commit.

## Struktur proyek

```text
app/Http/Controllers, Requests, Middleware  # HTTP, validasi, RBAC
app/Models                                  # Model dan relasi
app/Services                                # Workflow dan aturan bisnis
app/Support                                 # Period dan helper tampilan
database/migrations, seeders                # Skema dan master/demo data
resources/views                             # Blade UI, print, PDF
resources/css, js                           # Tailwind dan Alpine
routes/web.php                              # Route dan middleware role
tests/Feature                               # Uji integrasi SQLite
docs/                                       # Arsitektur, skema, keamanan, deploy
```

## Dokumen

- [Arsitektur dan aturan bisnis](docs/architecture.md)
- [Skema database dan relasi](docs/database.md)
- [Matriks modul dan roadmap](docs/roadmap.md)
- [Keamanan dan deployment](docs/security-deployment.md)

## Status

Fondasi aplikasi, modul operasional, keuangan, pemasaran, administrasi, dan enam tahap Customer Portal telah diimplementasikan. Tetap lakukan UAT dengan pemilik/operator, verifikasi kebijakan akuntansi terhadap pembukuan usaha, tinjau konfigurasi server, dan jalankan migrasi pada database lokal setelah MySQL aktif sebelum menerima transaksi produksi.
