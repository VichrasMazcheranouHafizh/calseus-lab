# Keamanan dan deployment

## Kontrol aplikasi

- Login memakai session Laravel, regenerasi session, logout invalidation, password hash, rate limit lima percobaan per email/IP, dan penolakan akun nonaktif.
- Route menggunakan middleware `auth`, `active`, dan `role`; Form Request memvalidasi input; Blade melakukan escaping default.
- CSRF aktif untuk form web.
- File finance, passport dan marketing disimpan di disk privat dan disalurkan melalui controller berotorisasi. Jangan buat symlink publik ke `storage/app/private`.
- Aktivitas penting dicatat dengan user, aksi, subject, deskripsi, properti dan IP bila tersedia.
- Demo seeder menolak production dan hanya berjalan jika opt-in eksplisit.

## Checklist sebelum produksi

1. Buat `.env` dari `.env.example`; isi `APP_KEY`, secret, database dan URL produksi.
2. `APP_ENV=production`, `APP_DEBUG=false`, `SEED_DEMO_DATA=false`, HTTPS, `SESSION_SECURE_COOKIE=true`.
3. Buat database dan user khusus dengan hak minimum; jangan gunakan root.
4. Jalankan dependency install/build terkontrol, `php artisan migrate --force`, lalu buat owner via CLI.
5. Pastikan `storage` dan `bootstrap/cache` writable oleh user aplikasi saja. Nonaktifkan directory listing.
6. Atur backup terenkripsi untuk database **dan** storage privat; uji restore berkala.
7. Jalankan `php artisan test`, `npm run build`, dan smoke test login serta seluruh role di staging.
8. Isi saldo awal dari sumber pembukuan yang sudah direkonsiliasi; jangan gunakan target proposal sebagai transaksi.

## Secret dan file

Jangan commit `.env`, kredensial, database lokal, log, file upload, atau backup. Rotasi kredensial yang pernah terekspos. Gunakan antivirus/validasi MIME pada gateway upload dan batasi ukuran request di reverse proxy.
