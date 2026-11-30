# Kebijakan retensi dan penghapusan data (30-11-2026)

Pengendali: pemilik usaha. Penanggung jawab: admin. Data pribadi: nama penerima dan nomor kontak (tabel pesanan). Tidak ada NIK, tanggal lahir, atau data pembayaran. Uji memakai data sintetis.

| Data | Lokasi | Masa simpan | Penghapusan |
|---|---|---|---|
| Pesanan (nama, kontak, item) | /srv/katalog/data/katalog.db | 12 bulan sejak dibuat | Nama dan kontak dianonimkan menjadi "(dihapus)"; item dan total tetap untuk statistik |
| Backup terenkripsi | /srv/katalog/backups dan gdrive:backup-katalog/katalog | 14 salinan harian terbaru (sekitar 14 hari) | Otomatis oleh backup_katalog.sh; data yang sudah dianonimkan hilang dari backup paling lambat 14 hari kemudian |
| Log aplikasi | journald di VM | Hanya kode pesanan dan total, tanpa nama atau kontak | Mengikuti pengaturan journald bawaan |
| Log akses Caddy | journald di VM | Berisi alamat IP dan jalur permintaan, tanpa nama atau kontak | Mengikuti pengaturan journald bawaan |

## Permintaan pelanggan
Koreksi atau penghapusan data diajukan lewat kontak admin dan dilayani maksimal 7 hari kerja.

## Prosedur anonimisasi (manual oleh admin)
Data lebih dari 12 bulan:

    sqlite3 /srv/katalog/data/katalog.db "UPDATE pesanan SET nama='(dihapus)', kontak='(dihapus)' WHERE dibuat < strftime('%Y-%m-%dT%H:%M:%S','now','-12 months') AND nama <> '(dihapus)';"

Permintaan satu pelanggan:

    sqlite3 /srv/katalog/data/katalog.db "UPDATE pesanan SET nama='(dihapus)', kontak='(dihapus)' WHERE kode='OG-XXXXXXXX';"

## Status
Penghapusan belum otomatis dan aplikasi belum punya tombol hapus data; anonimisasi dilakukan manual oleh admin. Backup berisi data sebelum anonimisasi hingga 14 hari.
