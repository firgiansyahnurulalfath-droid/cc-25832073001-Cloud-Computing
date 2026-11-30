#!/usr/bin/env bash
# Backup katalog.db: SQLite Online Backup (.backup) -> integrity_check -> gzip -> GPG AES256 -> manifest -> off-site (rclone) -> retensi.
# Jalankan sebagai user cloudstudent. Passphrase di berkas terpisah (izin 600), TIDAK di Git dan TIDAK diunggah.
set -euo pipefail

APP_DIR="${APP_DIR:-/srv/katalog}"
DB="${DB_PATH:-$APP_DIR/data/katalog.db}"
BACKUP_DIR="${BACKUP_DIR:-$APP_DIR/backups}"
PASSFILE="${PASSFILE:-$APP_DIR/.backup-pass}"
REMOTE="${REMOTE:-gdrive:backup-katalog/katalog}"   # path lokal (diawali /) dipakai untuk uji tanpa rclone
KEEP="${KEEP:-14}"

mulai=$(date +%s)
stamp=$(date +%Y%m%d-%H%M%S)
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
[ -f "$DB" ] || { echo "DB tidak ditemukan: $DB" >&2; exit 1; }
[ -f "$PASSFILE" ] || { echo "Berkas passphrase tidak ada: $PASSFILE" >&2; exit 1; }
work=$(mktemp -d); trap 'rm -rf "$work"' EXIT

sqlite3 "$DB" ".backup '$work/katalog.db'"
integ=$(sqlite3 "$work/katalog.db" "PRAGMA integrity_check;")
[ "$integ" = "ok" ] || { echo "integrity_check gagal: $integ" >&2; exit 1; }
n_produk=$(sqlite3 "$work/katalog.db" "SELECT COUNT(*) FROM produk;")
n_pesanan=$(sqlite3 "$work/katalog.db" "SELECT COUNT(*) FROM pesanan;")
sha_db=$(sha256sum "$work/katalog.db" | cut -d' ' -f1)

gzip -c "$work/katalog.db" > "$work/katalog.db.gz"
enc="$BACKUP_DIR/katalog-$stamp.db.gz.gpg"
gpg --batch --yes --pinentry-mode loopback --passphrase-file "$PASSFILE" \
    --symmetric --cipher-algo AES256 -o "$enc" "$work/katalog.db.gz"
sha_enc=$(sha256sum "$enc" | cut -d' ' -f1)
ukuran=$(stat -c %s "$enc")
durasi=$(( $(date +%s) - mulai ))

man="$BACKUP_DIR/katalog-$stamp.manifest.json"
cat > "$man" <<JSON
{
  "waktu": "$(date '+%Y-%m-%d %H:%M:%S %z')",
  "integrity_check": "$integ",
  "row_count": {"produk": $n_produk, "pesanan": $n_pesanan},
  "sha256_db": "$sha_db",
  "sha256_enc": "$sha_enc",
  "ukuran_enc_bytes": $ukuran,
  "durasi_detik_sebelum_upload": $durasi,
  "berkas": "katalog-$stamp.db.gz.gpg"
}
JSON

push() { case "$REMOTE" in /*) mkdir -p "$REMOTE"; cp "$1" "$REMOTE/";; *) rclone copy "$1" "$REMOTE";; esac; }
push "$enc"; push "$man"

# Retensi: simpan KEEP salinan terbaru (lokal dan off-site)
hapus_lama() {  # $1 = daftar nama berkas .gpg dari yang terlama
    for f in $1; do
        base="${f%.db.gz.gpg}"
        case "$REMOTE" in
            /*) rm -f "$REMOTE/$base.db.gz.gpg" "$REMOTE/$base.manifest.json";;
            *)  rclone deletefile "$REMOTE/$base.db.gz.gpg" || true; rclone deletefile "$REMOTE/$base.manifest.json" || true;;
        esac
    done
}
lokal_lama=$(ls -1 "$BACKUP_DIR"/katalog-*.db.gz.gpg 2>/dev/null | xargs -n1 basename 2>/dev/null | sort | head -n -"$KEEP" || true)
for f in $lokal_lama; do rm -f "$BACKUP_DIR/$f" "$BACKUP_DIR/${f%.db.gz.gpg}.manifest.json"; done
case "$REMOTE" in
    /*) jauh=$(ls -1 "$REMOTE"/katalog-*.db.gz.gpg 2>/dev/null | xargs -n1 basename 2>/dev/null | sort || true);;
    *)  jauh=$(rclone lsf "$REMOTE" --include 'katalog-*.db.gz.gpg' 2>/dev/null | sort || true);;
esac
hapus_lama "$(echo "$jauh" | head -n -"$KEEP")"

total=$(( $(date +%s) - mulai ))
echo "$(date '+%F %T') OK berkas=katalog-$stamp.db.gz.gpg produk=$n_produk pesanan=$n_pesanan sha_enc=$sha_enc durasi_total=${total}s" | tee -a "$BACKUP_DIR/backup.log"
