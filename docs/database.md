# Skema database

Skema dibuat melalui migration bertanggal di `database/migrations`. Relasi utama:

| Tabel | Fungsi dan relasi |
| --- | --- |
| `roles`, `users` | Role aplikasi, akun staf, status aktif, login terakhir |
| `customers` | Identitas dan kategori pelanggan; satu-ke-banyak orders |
| `services`, `service_price_histories` | Katalog layanan dan perubahan harga |
| `orders`, `order_shoes`, `order_services` | Pesanan, sepatu, dan snapshot layanan/harga per batch approval |
| `care_passports`, `inspections`, `passport_photos`, `quality_checks` | Kondisi awal, dokumentasi foto, aftercare dan QC |
| `sop_templates`, `sop_steps`, `treatment_records`, `sop_completions`, `work_logs` | Template SOP, snapshot perawatan dan waktu kerja |
| `suppliers`, `materials`, `inventory_movements`, `material_usages` | Stok, rata-rata biaya, mutasi dan konsumsi bahan |
| `assets`, `expense_categories`, `expenses`, `payments` | Aset, transaksi biaya, pembayaran dan refund |
| `system_settings`, `activity_logs`, `marketing_contents` | Pengaturan, audit dan perencanaan pemasaran |

## Catatan integritas

- Foreign key dipakai untuk relasi operasional; penghapusan penting dibatasi atau di-cascade sesuai kepemilikan data.
- Kode dokumen unik: `CUS-*`, `MAT-*`, `CL-*`, `CP-*`, `PAY-*`, `EXP-*`.
- Uang memakai `DECIMAL`; stok memakai presisi tiga desimal.
- `order_services` menyimpan kode, nama, kategori, harga dan batch sebagai snapshot agar perubahan katalog tidak mengubah riwayat pesanan.
- Tabel log aktivitas sengaja tidak menyediakan UI edit/hapus.
- Soft delete digunakan pada data pelanggan, katalog, pemasok, bahan, aset, pengeluaran dan konten yang perlu jejak historis.

## Seeder

`DatabaseSeeder` selalu memasang role, pengaturan awal, kategori biaya, katalog layanan dan SOP. `DemoSeeder` hanya berjalan jika `SEED_DEMO_DATA=true`, menolak environment production, menghindari duplikasi order, dan menandai sistem sebagai DEMO.

## Tes

`phpunit.xml` mengarahkan tes ke SQLite `:memory:` dan menetapkan `SEED_DEMO_DATA=false`. Migrasi serta master seeder dijalankan ulang melalui `RefreshDatabase`.
