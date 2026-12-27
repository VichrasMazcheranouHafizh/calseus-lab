# Arsitektur dan aturan bisnis

## Stack dan pola

Laravel 12 monolith dengan route web/session, Blade server-rendered, Tailwind CSS v4, Alpine.js, Vite, Lucide, MySQL/MariaDB, dan DomPDF. Controller menangani HTTP; Form Request memvalidasi input; service layer menjalankan aturan domain dalam transaksi database; Eloquent menyimpan model dan relasi.

## Domain

```text
Customer -> Order -> OrderShoe -> CarePassport
                         |              |-- Inspection
                         |              |-- PassportPhoto (before/after)
                         |              `-- QualityCheck
                         `-> OrderService -> TreatmentRecord -> SOP completions
                                                       |        `-> WorkLog
                                                       `-> MaterialUsage -> InventoryMovement
Order -> Payment (payment/refund)
Inventory -> Material, Supplier, InventoryMovement
Finance -> ExpenseCategory, Expense, Asset
Admin -> Role, User, SystemSetting, ActivityLog
Marketing -> MarketingContent
```

## Siklus pesanan

`new → inspection → waiting_approval → approved → in_progress → quality_control → ready_for_pickup → completed`

`cancelled` dapat dicapai dari status yang belum selesai dan dapat dibatalkan. Sebelum permintaan persetujuan, setiap sepatu perlu inspeksi, foto before, dan rekomendasi. Semua rekomendasi dalam batch harus diputuskan; paling sedikit satu layanan disetujui. Harga disimpan sebagai snapshot di `order_services`.

Pengerjaan memerlukan SOP wajib lengkap serta log kerja selesai. Sebelum QC, layanan harus selesai dan Care Passport untuk tiap sepatu yang dikerjakan harus memiliki foto after, hasil, instruksi aftercare, dan pemeriksa akhir. QC gagal memerlukan catatan dan alur pengerjaan ulang. Pesanan selesai hanya setelah semua QC lulus dan saldo tagihan nol. Refund dibatasi pada pembayaran bersih pesanan batal.

## Persediaan dan pelaporan

- Pembelian mengubah stok dan biaya rata-rata tertimbang: `(stok lama × biaya lama + qty masuk × harga beli) / stok baru`.
- Pemakaian mengurangi stok pada biaya rata-rata saat itu dan menghubungkan biaya ke treatment/service untuk HPP.
- Penyesuaian keluar menjadi koreksi nonkas positif; penyesuaian masuk menjadi koreksi negatif.
- Pendapatan diakui saat selesai; pemakaian bahan menjadi HPP saat pesanan selesai; material dari pesanan batal dihapuskan saat batal.
- Pembelian aset menjadi aset, kemudian disusutkan garis lurus harian proporsional per bulan.
- Labor pemilik berasal dari interval log yang dipotong ke rentang laporan agar jam lintas-periode teralokasi.
- Neraca menggabungkan saldo awal yang divalidasi, kas, persediaan, WIP bahan, piutang/titipan pelanggan, aset tetap dan surplus kumulatif. Bila awal tidak lengkap, UI menyajikan alasan dan tidak mengarang neraca.

## Upload dan ekspor

Dokumen disimpan di disk privat `local`; route melakukan autentikasi, otorisasi dan respons `no-store`. CSV memakai UTF-8 BOM; PDF dibuat dari view HTML terpisah agar tidak bergantung asset front-end.

## Waktu dan locale

Zona aplikasi `Asia/Jakarta`; UI memakai label Indonesia dan format tanggal `d/m/Y`. Timestamp database diperlakukan oleh Laravel dengan zona aplikasi.
