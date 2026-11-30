# Runbook operasi katalog

Semua perintah dijalankan di VM sebagai `cloudstudent`, kecuali disebut lain.

## 1. Deploy atau perbarui kode
```
cd /srv/cc-m03 && git pull
rsync -a --exclude='.venv' --exclude='data' --exclude='.env' katalog/ /srv/katalog/
cd /srv/katalog && .venv/bin/pip install -r requirements.txt && .venv/bin/python -m pytest -q
sudo systemctl restart katalog.service && curl -s http://127.0.0.1:8001/health
```

## 2. Pembaruan OS dan reboot
```
sudo apt update && sudo apt upgrade -y
sudo reboot
# setelah 1-2 menit, sambung ulang SSH, lalu:
systemctl is-active katalog.service caddy
curl -s https://oleholeh-garut.australiaeast.cloudapp.azure.com/health
sqlite3 /srv/katalog/data/katalog.db "SELECT COUNT(*) FROM produk; SELECT COUNT(*) FROM pesanan;"
```
Data harus tetap ada setelah reboot.

## 3. Menyiapkan backup terjadwal
```
cd /srv/katalog && mkdir -p scripts backups
# passphrase backup (jangan masuk Git; simpan salinannya di tempat aman)
python3 -c "import secrets;print(secrets.token_urlsafe(32))" > .backup-pass && chmod 600 .backup-pass
scripts/backup_katalog.sh            # uji manual
rclone ls gdrive:backup-katalog/katalog
echo '0 2 * * * cloudstudent /srv/katalog/scripts/backup_katalog.sh >> /srv/katalog/backups/cron.log 2>&1' | sudo tee /etc/cron.d/katalog-backup
```
Jika rclone gagal masuk (token dicabut), jalankan `rclone config reconnect gdrive:` dan masukkan client secret baru.

## 4. Restore ke staging (tidak menyentuh produksi)
```
cd /srv/katalog
time scripts/restore_katalog.sh --target /srv/katalog-staging/data --verify-app
```
Hasil yang diharapkan: `lulus=true`, `cocok_sha_enc=true`, `cocok_sha_db=true`, `integrity_check=ok`, jumlah produk dan pesanan sama dengan manifest, dan `app=[health=200 ...]`. Satu baris hasil ditambahkan ke `restore.log`.

## 5. Simulasi kehilangan data (data uji saja)
```
cd /srv/katalog
scripts/backup_katalog.sh                                  # pastikan ada backup terbaru
sqlite3 data/katalog.db "SELECT COUNT(*) FROM produk; SELECT COUNT(*) FROM pesanan;"   # catat
T0=$(date +%s); date                                       # waktu kejadian
sudo systemctl stop katalog.service
mv data/katalog.db data/katalog.db.hilang; rm -f data/katalog.db-wal data/katalog.db-shm
scripts/restore_katalog.sh --target /tmp/pulih
cp /tmp/pulih/katalog.db data/katalog.db && chmod 600 data/katalog.db
sudo systemctl start katalog.service
curl -s http://127.0.0.1:8001/health
sqlite3 data/katalog.db "SELECT COUNT(*) FROM produk; SELECT COUNT(*) FROM pesanan;"   # harus sama
echo "RTO terukur: $(( $(date +%s) - T0 )) detik"
rm -rf /tmp/pulih data/katalog.db.hilang
```
Catat tanggal, berkas yang dipulihkan, checksum, row count, durasi, dan hasil di `docs/evidence/ev06-restore.md`. RPO realisasi adalah selisih antara waktu backup terakhir dan waktu kejadian.

## 6. Rollback ke aplikasi lama
```
sudo cp /etc/caddy/Caddyfile.bak-m03 /etc/caddy/Caddyfile && sudo systemctl reload caddy
```

## 7. Uji beban
```
# VM:     scripts/monitor.sh monitor-vm.txt          (hentikan dengan Ctrl+C setelah selesai)
# Laptop: python loadtest.py --url https://oleholeh-garut.australiaeast.cloudapp.azure.com --users 1 5 10 --duration 60 --out hasil-laptop.json
```
Hasil dicatat di `docs/evidence/ev08-load-test.md`. Pantau CPU credits di portal Azure selama uji.
