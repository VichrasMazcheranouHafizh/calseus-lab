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

## Deploy ke Vercel

Repository ini menyediakan `vercel.json` dan entry point `api/index.php` untuk Laravel pada runtime `vercel-php`. Build frontend `public/build` ikut disimpan di Git agar route static Vercel dapat menyajikan asset Vite.

1. Hubungkan repository ke project Vercel `calseus-lab` dan pilih region `sin1`.
2. Siapkan PostgreSQL eksternal (Neon didukung) dan Vercel Blob **private** store. Atur `APP_KEY`, `APP_URL`, `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`, `BLOB_READ_WRITE_TOKEN`, dan `PRIVATE_STORAGE_DRIVER=vercel-blob` sebagai environment variables Production di Vercel. Jangan mengandalkan `DB_URL` dari integrasi marketplace. Tandai password database, APP_KEY, dan token Blob sebagai secret. Untuk Neon, connector PostgreSQL aplikasi otomatis menambahkan `options=endpoint=<endpoint-id>` ke DSN karena libpq pada runtime Vercel belum mengirim SNI, serta menonaktifkan prepared statement sisi server agar transaksi kompatibel dengan pooler Neon.
3. Runtime hanya boleh menulis ke `/tmp`; konfigurasi cache/view dan Dompdf pada `vercel.json` menunjuk ke sana. Session dan cache memakai database.
4. Dari lingkungan terkontrol dengan ekstensi `pdo_pgsql`, jalankan `php artisan migrate --force` dan `php artisan db:seed --force`. Jangan jalankan demo seeder di produksi. Buat akun pertama dengan `php artisan calseus:create-owner`.
5. Deploy dan cek `/`, `/services`, `/login`, `/up`, serta file di `/build/assets` dan `/images`. Jangan unggah `.env`, file database lokal, log, atau upload pelanggan.

Vercel membatasi body request function sekitar 4.5 MB; batas upload pada runtime dikonfigurasi 4 MB. Untuk file yang lebih besar, gunakan direct upload ke Blob dengan desain otorisasi yang sesuai, bukan menaikkan batas PHP saja.

## Secret dan file

Jangan commit `.env`, kredensial, database lokal, log, file upload, atau backup. Rotasi kredensial yang pernah terekspos. Gunakan antivirus/validasi MIME pada gateway upload dan batasi ukuran request di reverse proxy.
