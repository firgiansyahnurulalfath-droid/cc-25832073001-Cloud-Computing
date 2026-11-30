# Arsitektur aktual (per 21-11-2026)

```
Pengguna (browser)
   |  HTTPS 443 (Let's Encrypt)
   v
Caddy  ---- oleholeh-garut.australiaeast.cloudapp.azure.com
   |  reverse_proxy 127.0.0.1:8001
   v
gunicorn (1 worker, 2 thread)  <- katalog.service (systemd, user cloudstudent)
   v
Flask: app.py (/, /api/produk, /api/pesanan, /api/admin/*, /health)
   v
SQLite: /srv/katalog/data/katalog.db (WAL)

Cadangan: scripts/backup_katalog.sh -> GPG AES256 -> Google Drive (rclone)
Rollback: Flask praktikum M03 (cc-m03.service) tetap di 127.0.0.1:8000
```

## Komponen
| Komponen | Keterangan |
|---|---|
| VM | Azure Standard_B2ats_v2 (2 vCPU, 887 MiB RAM), Ubuntu 24.04.5, Australia East |
| Jaringan | UFW dan NSG mengizinkan 22, 80, 443; SSH hanya kunci |
| Aplikasi | Flask 3.1.3, gunicorn, tanpa dependensi tambahan |
| Data | SQLite, tabel produk, pesanan, item_pesanan; stok memiliki CHECK stok >= 0 |
| Rahasia | `/srv/katalog/.env` (izin 600) dan `.backup-pass`; tidak di Git |

## Keputusan desain
- Checkout dalam satu transaksi `BEGIN IMMEDIATE`; `UPDATE produk SET stok = stok - ? WHERE stok >= ?` sehingga stok tidak bisa negatif.
- Harga selalu dari database, bukan dari klien. Idempotency key mencegah pesanan ganda.
- Pelanggan mengakses pesanan lewat kode OG-xxxxxxxx dan token HMAC (header `X-Order-Token`); selain itu hasilnya 404.
- Endpoint tulis admin butuh sesi login dan header `X-Requested-With`; batas laju pada pembuatan pesanan dan login.
- Log pesanan hanya memuat kode dan total, tanpa nama atau kontak.
