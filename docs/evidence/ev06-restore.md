# EV-06. Pemulihan (restore)

Target dokumen: RPO <= 24 jam (backup harian), RTO <= 2 jam (restore dari backup dan deploy ulang). Angka ini target, bukan hasil pengukuran.

## Drill 1: restore di VM yang sama (09-11-2026, data sintetis)
| Item | Hasil |
|---|---|
| Backup | 20:03:28 WIB, integrity_check ok, 20 produk, 30 pesanan |
| SHA-256 database backup | f4498ebcdcd2ba7490367f0a40297a99e08bc7ca9d92eb555578a0dbf9d7adc5 |
| SHA-256 file terenkripsi | fbadc122618c3d028fe6ea4f5ae710a99cd90b1c5e0dd46bd904b8fdd456a3f4 (1.019 byte) |
| Restore | 20:04:17 WIB, integrity_check ok, row count cocok, SHA-256 restored.db sama dengan backup |
| Durasi restore | 0,14 detik (database kecil) |
Berkas: ev06-backup.txt, ev06-restore.txt, manifest.json.

## Drill 2: restore dari Google Drive (10-11-2026, data sintetis, VM yang sama)
Berkas terenkripsi diunduh dari Drive, `rclone check` 0 differences, didekripsi, SHA-256 database dan file terenkripsi cocok dengan manifest, integrity_check ok, 20 produk dan 30 pesanan (lihat ev05-backup.md).

## Belum dilakukan
| Butir arahan | Status |
|---|---|
| Simulasi kehilangan data pada `katalog.db` | Belum |
| Restore ke instance/staging dan verifikasi aplikasi | Belum (skrip `restore_katalog.sh --verify-app` siap) |
| RTO penuh terukur (unduh, dekripsi, verifikasi, aplikasi berjalan) | Belum |
| RPO realisasi dari jadwal backup harian | Belum (menunggu cron) |

Prosedur: `docs/runbook.md`, bagian "Restore ke staging" dan "Simulasi kehilangan data".

## Drill 3: restore ke staging dan simulasi kehilangan data (29-11-2026, data uji)
| Item | Hasil |
|---|---|
| Restore ke staging 18:00:14 WIB | lulus; checksum file terenkripsi dan database cocok; integrity_check ok; 5 produk, 1 pesanan; aplikasi staging health=200 membaca 5 produk; 12,49 detik |
| Kejadian simulasi 18:01:56 WIB | katalog.db produksi dipindahkan, layanan dihentikan, HTTP 502 |
| Restore dari Google Drive (katalog-20261129-180147.db.gz.gpg) | lulus; checksum cocok; integrity_check ok; 5 produk, 1 pesanan sama dengan sebelum kejadian |
| Pulih 18:02:09 WIB | /health ok |
| RTO terukur | 13 detik (target dokumen: 2 jam) |
| RPO simulasi | sekitar 9 detik (backup dibuat tepat sebelum kejadian); RPO operasional dibatasi jadwal harian (target 24 jam), belum terbukti sampai cron berjalan sendiri |
Belum: restore ke VM terpisah, eksekusi otomatis cron (pertama 30-11-2026 02:00), retensi 14 salinan.
