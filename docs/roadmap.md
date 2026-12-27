# Modul dan roadmap

## Modul yang tersedia

| Modul | Status implementasi |
| --- | --- |
| Auth, profil, rate limiting | Implementasi; session Laravel dan status aktif |
| Dashboard | Implementasi; KPI dan grafik berbasis transaksi |
| Pelanggan/pesanan | Implementasi; multi-sepatu, rekomendasi, persetujuan, invoice, pembayaran, pembatalan |
| Care Passport | Implementasi; inspeksi, foto privat, aftercare, QC, print/PDF, histori |
| Work/SOP | Implementasi; template yang dapat disunting, snapshot, checklist, timer dan log manual |
| Inventory | Implementasi; weighted average, pembelian, mutasi, penggunaan, koreksi, pemasok |
| Finance | Implementasi; pembayaran/refund, expenses, assets, depreciation, laporan dan ekspor |
| Marketing | Implementasi; insight nonkeuangan, rencana konten, lampiran privat |
| RBAC/admin | Implementasi; empat role, pengaturan, saldo awal, audit |

## Rencana penerapan

1. **UAT operasional** — validasi alur pesanan, terminologi QC, SOP resmi, dan template invoice.
2. **Rekonsiliasi keuangan** — owner/finance memasukkan saldo awal; bandingkan kas, stok dan aset dengan pembukuan sumber.
3. **Pilot produksi** — gunakan satu lingkungan staging, uji upload, cetak/PDF, ekspor, backup dan restore.
4. **Peluncuran** — matikan demo, set secret produksi, HTTPS, debug off, backup terjadwal dan pemantauan error.
5. **Peningkatan pasca-pilot** — tambahkan hanya atas persetujuan pemilik: notifikasi/WA, integrasi payment, audit/export terjadwal, atau dashboard pemasaran lebih lanjut.

Roadmap ini tidak mengklaim integrasi eksternal, notifikasi, atau otomasi yang belum dibuat.
