# Gambar kartu layanan

Setiap layanan memiliki file gambar sendiri di folder ini. Nama file mengikuti **slug layanan**:

| Layanan | Slug | File |
| --- | --- | --- |
| Fast Clean | `fast-clean` | `fast-clean.jpg` |
| Deep Clean | `deep-clean` | `deep-clean.jpg` |
| Unyellowing (Midsole) | `unyellowing-midsole` | `unyellowing-midsole.jpg` |
| Recolour (Midsole/Upper) | `recolour-midsoleupper` | `recolour-midsoleupper.jpg` |
| ReGlue | `reglue` | `reglue.jpg` |
| Sewing | `sewing` | `sewing.jpg` |

## Cara mengganti gambar satu layanan

1. Timpa file dengan nama yang sama, misalnya ganti `recolour-midsoleupper.jpg` untuk mengubah kartu Recolour saja. Kartu ReGlue dan layanan lain tidak ikut berubah.
2. Format yang didukung: `jpg`, `jpeg`, `png`, `webp`, `svg`.
3. Jika ada lebih dari satu format untuk slug yang sama (misalnya `.jpg` dan `.png`), sistem memakai file dengan waktu modifikasi terbaru.
4. Tidak perlu mengubah kode atau menjalankan ulang build.
5. Rasio yang disarankan: landscape `3:2` atau `16:10`, resolusi minimal `1200 × 800`. Website memakai `object-cover`, jadi bagian tengah gambar yang paling terlihat.

Jika file untuk suatu slug dihapus, sistem otomatis memakai gambar kategori bawaan di `public/images/` (`service-cleaning.jpg`, `service-restoration.jpg`, `service-repair.jpg`).
