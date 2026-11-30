# Tabel status temuan arahan revisi (7 temuan)

Status per 25-11-2026. "Lulus" hanya bila bukti sudah bisa diperiksa; "Sebagian" bila ada bagian yang belum teruji.

| No | Temuan | Tindakan | Bukti | Tanggal | Status |
|---|---|---|---|---|---|
| 01 (P0) | vCPU 1 vs SKU 2 vCPU | `nproc`, `lscpu`, portal; dokumen diluruskan menjadi 2 vCPU | ev01-vps-spec.md, ev01-output.txt | 06-11-2026 | Lulus |
| 02 (P0) | Restore belum dibuktikan | Drill restore di VM sama dan dari Google Drive; skrip backup/restore dan prosedur staging | ev06-restore.md, ev05-backup.md, manifest.json | 09-11 dan 10-11-2026 | Sebagian: simulasi kehilangan data, restore ke staging, dan RTO terukur belum |
| 03 (P1) | Domain/FQDN, DNS, HTTPS | DNS name label Azure, Caddy + Let's Encrypt, redirect 308 | ev02-https.md | 06-11-2026 | Lulus |
| 04 (P1) | Kapasitas belum diukur | Skenario dan skrip uji beban disiapkan | ev08-load-test.md | - | Belum diuji |
| 05 (P1) | Kredit Azure bukan gratis permanen | TCO 12 bulan, burn-rate, budget alert 50/75/90%, keputusan stop/upgrade | ev07-tco-12bulan.md | 09-11 dan 21-11-2026 | Sebagian: tangkapan layar portal belum di repo |
| 06 (P1) | EV-01 tidak spesifik | Arsip nproc, free, lsblk, df, ss, ufw, os-release, IMDS tersanitasi | ev01-vps-spec.md, ev01-output.txt | 06-11-2026 | Lulus |
| 07 (P1) | Stok ganda, pesanan ganda, data pelanggan | Checkout atomik (BEGIN IMMEDIATE), idempotency key, token pesanan, 10 uji otomatis; uji server asli | ev09-uji-domain.md, katalog/tests/test_app.py | 21-11-2026 | Sebagian: stok dan IDOR lulus; kebijakan retensi data dan uji beban belum |

## Pengujian khusus proyek (bagian III arahan)
| Butir | Status |
|---|---|
| 1. Konsistensi spesifikasi Azure | Lulus (ev01) |
| 2. Stok tidak negatif saat checkout | Lulus (ev09: HTTP 201 dan 409, stok 0) |
| 3. Pengendalian akses dan data pelanggan | Lulus untuk akses objek dan admin (ev09); log tanpa data kontak (kode), belum diperiksa di server asli |
| 4. Biaya Azure dan bukti operasi | Sebagian (ev07; restore dan beban belum lengkap) |
