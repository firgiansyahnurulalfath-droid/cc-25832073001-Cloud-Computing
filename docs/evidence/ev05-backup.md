# EV-05. Backup SQLite dan penyimpanan off-site

## Metode
- Backup memakai SQLite Online Backup (`sqlite3 DB ".backup"`), bukan salinan berkas yang sedang ditulis (acuan: sqlite.org/backup.html).
- Urutan: backup konsisten, `PRAGMA integrity_check`, gzip, enkripsi GPG AES256, manifest (SHA-256, row count), unggah ke Google Drive via rclone, retensi 14 salinan.
- Skrip: `katalog/scripts/backup_katalog.sh`. Passphrase di `/srv/katalog/.backup-pass` (izin 600), tidak di Git dan tidak diunggah.

## Hasil yang sudah terbukti (data sintetis)
| Tanggal | Hasil |
|---|---|
| 09-11-2026 | Drill backup di VM: integrity_check ok, 20 produk, 30 pesanan, file terenkripsi 1.019 byte (lihat ev06-restore.md) |
| 10-11-2026 | Remote rclone `gdrive` (Google Drive, scope drive) terkonfigurasi di VM memakai token dari `rclone authorize` di laptop (VM tanpa browser) |
| 10-11-2026 | Upload ke `gdrive:backup-katalog`: drill-backup.db.gz.gpg, manifest.json, ev06-backup.txt, ev06-restore.txt, ev-ssh.txt, ev01-output.txt. `.drill-pass` dan database mentah tidak diunggah |
| 10-11-2026 23:28:52 WIB | `rclone check`: 0 differences found, 4 matching files |
| 10-11-2026 | Unduh dari Drive, dekripsi, SHA-256 database sama dengan manifest, integrity_check ok, 20 produk dan 30 pesanan |
| 21-11-2026 | Akses OAuth lama dicabut dan client secret baru dibuat karena token sempat terlihat di tangkapan layar |

## Belum
- Backup `katalog.db` (database aplikasi) belum dijadwalkan dengan cron di VM.
- Retensi 14 salinan belum terbukti berjalan di Drive.
- Sambung ulang rclone dengan client secret baru.

## Keamanan
Client secret, token OAuth, dan passphrase tidak disimpan di repo. Repo ini publik.
