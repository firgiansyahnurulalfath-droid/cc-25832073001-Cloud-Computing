# EV-02. DNS, TLS, dan pengalihan HTTP ke HTTPS

FQDN: oleholeh-garut.australiaeast.cloudapp.azure.com (DNS name label Azure, tanpa biaya)

## Hasil
| Pemeriksaan | Hasil | Tanggal |
|---|---|---|
| `nslookup` FQDN | 20.92.76.50 (sama dengan IPv4 publik VM) | 06-11-2026 |
| Sertifikat TLS | Let's Encrypt via Caddy; berlaku 06-11-2026 sampai 04-02-2027 | 06-11-2026 |
| HTTP ke HTTPS | Pengalihan HTTP 308; HTTPS menjawab HTTP 200 | 06-11-2026 |
| `/health` lewat HTTPS setelah aplikasi katalog dipasang | `{"status":"ok","environment":"production",...}` | 21-11-2026 |
| `/api/produk` lewat HTTPS | 4 produk contoh terbaca | 21-11-2026 |

## Konfigurasi Caddy (tanpa rahasia)
```
oleholeh-garut.australiaeast.cloudapp.azure.com {
    encode zstd gzip
    reverse_proxy 127.0.0.1:8001
}
```
Perubahan 21-11-2026: upstream dipindah dari 127.0.0.1:8000 (Flask M03) ke 127.0.0.1:8001 (katalog). `caddy validate` menghasilkan "Valid configuration", lalu `systemctl reload caddy`. Cadangan konfigurasi lama: `/etc/caddy/Caddyfile.bak-m03` (rollback).

## Perintah untuk mengulang pemeriksaan
```
dig +short oleholeh-garut.australiaeast.cloudapp.azure.com
curl -Iv https://oleholeh-garut.australiaeast.cloudapp.azure.com 2>&1 | grep -Ei 'subject|issuer|expire|HTTP/'
curl -I http://oleholeh-garut.australiaeast.cloudapp.azure.com
```

## Belum ada di repo
Tangkapan layar sertifikat browser.
