# EV-08. Uji beban (29-11-2026, data sintetis)

Skenario baca-saja: GET / (50%), GET /api/produk (40%), GET /health (10%); 1, 5, dan 10 pengguna bersamaan, 60 detik per tahap, jeda 0,5 detik; alat katalog/scripts/loadtest.py. Target: p95 <= 1,5 detik dan failure rate < 1% pada 10 pengguna.

## Dari laptop di Indonesia (hasil-laptop.json)
| Pengguna | Request | Req/dtk | p50 (s) | p95 (s) | p99 (s) | Gagal | Failure % |
|---|---|---|---|---|---|---|---|
| 1 | 49 | 0,81 | 0,562 | 1,687 | 2,687 | 0 | 0,0 |
| 5 | 275 | 4,51 | 0,5 | 1,109 | 1,625 | 0 | 0,0 |
| 10 | 536 | 8,75 | 0,562 | 1,156 | 1,735 | 0 | 0,0 |

## Dari VM (hasil-vm.json, monitor-vm.txt)
| Pengguna | Request | Req/dtk | p50 (s) | p95 (s) | p99 (s) | Gagal | Failure % |
|---|---|---|---|---|---|---|---|
| 1 | 117 | 1,95 | 0,013 | 0,018 | 0,023 | 0 | 0,0 |
| 5 | 585 | 9,68 | 0,015 | 0,022 | 0,031 | 0 | 0,0 |
| 10 | 1163 | 19,25 | 0,016 | 0,027 | 0,055 | 0 | 0,0 |

Kondisi server (39 sampel selama uji dari VM): CPU idle terendah 88%, RAM terpakai maksimum 508 MiB dari 887 MiB, load1 maksimum 0,36. /health tetap ok setelah uji.

## Hasil
Target terpenuhi pada 10 pengguna (p95 1,156 detik dari laptop; failure 0%). Tahap 1 pengguna dari laptop p95 1,687 detik karena sampel kecil dan latensi jaringan; target berlaku pada 10 pengguna. Latensi laptop didominasi jarak jaringan dan koneksi HTTPS baru tiap request.

## Batasan
Satu kali pengukuran; situs sempat dibuka sekali di browser saat uji dari VM; skenario tanpa pembuatan pesanan; belum di atas 10 pengguna; CPU credits belum diperiksa.
