#!/usr/bin/env bash
# Restore backup terenkripsi dari penyimpanan off-site ke direktori TARGET (default: staging, BUKAN produksi).
# Memverifikasi checksum file terenkripsi, checksum DB, integrity_check, dan row count terhadap manifest.
# Opsi: --target DIR | --file katalog-YYYYMMDD-HHMMSS.db.gz.gpg | --verify-app (jalankan app sementara di 127.0.0.1:8002)
set -euo pipefail

APP_DIR="${APP_DIR:-/srv/katalog}"
PASSFILE="${PASSFILE:-$APP_DIR/.backup-pass}"
REMOTE="${REMOTE:-gdrive:backup-katalog/katalog}"
TARGET="/srv/katalog-staging/data"
FILE=""; VERIFY_APP=0
while [ $# -gt 0 ]; do
    case "$1" in
        --target) TARGET="$2"; shift 2;;
        --file) FILE="$2"; shift 2;;
        --verify-app) VERIFY_APP=1; shift;;
        *) echo "Opsi tidak dikenal: $1" >&2; exit 2;;
    esac
done
case "$TARGET" in
    "$APP_DIR/data"|"$APP_DIR/data/") echo "Menolak menimpa data produksi ($TARGET). Lakukan manual sesuai runbook." >&2; exit 3;;
esac

mulai=$(date +%s.%N)
work=$(mktemp -d); trap 'rm -rf "$work"' EXIT
mkdir -p "$TARGET"

pull() { case "$REMOTE" in /*) cp "$REMOTE/$1" "$work/";; *) rclone copy "$REMOTE/$1" "$work";; esac; }
if [ -z "$FILE" ]; then
    case "$REMOTE" in
        /*) FILE=$(ls -1 "$REMOTE"/katalog-*.db.gz.gpg | xargs -n1 basename | sort | tail -n1);;
        *)  FILE=$(rclone lsf "$REMOTE" --include 'katalog-*.db.gz.gpg' | sort | tail -n1);;
    esac
fi
[ -n "$FILE" ] || { echo "Tidak ada backup di $REMOTE" >&2; exit 1; }
base="${FILE%.db.gz.gpg}"
pull "$FILE"; pull "$base.manifest.json"

jget() { python3 -c "import json,sys;d=json.load(open('$work/$base.manifest.json'));print(eval(sys.argv[1]))" "$1"; }
exp_enc=$(jget "d['sha256_enc']"); exp_db=$(jget "d['sha256_db']")
exp_produk=$(jget "d['row_count']['produk']"); exp_pesanan=$(jget "d['row_count']['pesanan']")

act_enc=$(sha256sum "$work/$FILE" | cut -d' ' -f1)
dekripsi=true
gpg --batch --yes --pinentry-mode loopback --passphrase-file "$PASSFILE" -o "$work/katalog.db.gz" -d "$work/$FILE" 2>/dev/null || dekripsi=false
if [ "$dekripsi" != true ]; then
    cocok=false; [ "$act_enc" = "$exp_enc" ] && cocok=true
    echo "$(date '+%F %T') restore berkas=$FILE lulus=false alasan=dekripsi_gagal(passphrase salah atau berkas rusak) cocok_sha_enc=$cocok" | tee -a "${RESTORE_LOG:-$TARGET/restore.log}"
    exit 1
fi
gunzip -c "$work/katalog.db.gz" > "$work/katalog.db"
act_db=$(sha256sum "$work/katalog.db" | cut -d' ' -f1)
integ=$(sqlite3 "$work/katalog.db" "PRAGMA integrity_check;")
n_produk=$(sqlite3 "$work/katalog.db" "SELECT COUNT(*) FROM produk;")
n_pesanan=$(sqlite3 "$work/katalog.db" "SELECT COUNT(*) FROM pesanan;")

ok_enc=false; [ "$act_enc" = "$exp_enc" ] && ok_enc=true
ok_db=false; [ "$act_db" = "$exp_db" ] && ok_db=true
ok_rows=false; [ "$n_produk" = "$exp_produk" ] && [ "$n_pesanan" = "$exp_pesanan" ] && ok_rows=true
ok_int=false; [ "$integ" = "ok" ] && ok_int=true

lulus=false
if $ok_enc && $ok_db && $ok_rows && $ok_int; then
    cp "$work/katalog.db" "$TARGET/katalog.db"; chmod 600 "$TARGET/katalog.db"; lulus=true
fi

app_status="tidak diuji"
if [ "$VERIFY_APP" = 1 ] && $lulus; then
    ( cd "$APP_DIR" && DB_PATH="$TARGET/katalog.db" SECRET_KEY=staging-sementara APP_ENV=staging \
        "$APP_DIR/.venv/bin/gunicorn" --bind 127.0.0.1:8002 --workers 1 --threads 2 app:app >"$work/gunicorn.log" 2>&1 ) &
    gpid=$!
    sleep 3
    h=$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8002/health || true)
    jumlah=$(curl -s http://127.0.0.1:8002/api/produk | python3 -c "import sys,json;print(len(json.load(sys.stdin)['produk']))" 2>/dev/null || echo "?")
    kill "$gpid" 2>/dev/null || true; wait "$gpid" 2>/dev/null || true
    app_status="health=$h produk_aktif_terbaca=$jumlah"
fi

durasi=$(python3 -c "import time;print(round(time.time()-$mulai,2))")
ringkas="$(date '+%F %T') restore berkas=$FILE target=$TARGET lulus=$lulus cocok_sha_enc=$ok_enc cocok_sha_db=$ok_db integrity_check=$integ produk=$n_produk(harap $exp_produk) pesanan=$n_pesanan(harap $exp_pesanan) app=[$app_status] durasi_detik=$durasi"
echo "$ringkas" | tee -a "${RESTORE_LOG:-$TARGET/restore.log}"
$lulus
