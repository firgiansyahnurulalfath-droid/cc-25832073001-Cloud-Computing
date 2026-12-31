"""Salin data SQLite ke MariaDB dan buat config PHP. Jalankan dengan sudo dari folder aplikasi."""
import grp, os, sqlite3, subprocess, sys
from pathlib import Path

LAMA = Path("/srv/katalog")
BARU = Path(__file__).resolve().parent.parent

def sql(teks):
    return subprocess.run(["mariadb", "-N", "katalog"], input=teks, text=True, capture_output=True, check=True).stdout

def nilai(v):
    if v is None: return "NULL"
    if isinstance(v, int): return str(v)
    return "_utf8mb4 X'%s'" % str(v).encode().hex()

sql((BARU / "sql/schema.sql").read_text())
if int(sql("SELECT COUNT(*) FROM pesanan;")) and "--timpa" not in sys.argv:
    sys.exit("MariaDB sudah berisi pesanan. Pakai --timpa hanya jika data MariaDB boleh dihapus.")

lite = sqlite3.connect(f"file:{LAMA}/data/katalog.db?mode=ro", uri=True)
lite.row_factory = sqlite3.Row
lite.execute("BEGIN")
tabel = ["produk", "pesanan", "item_pesanan"]
isi = {t: lite.execute(f"SELECT * FROM {t}").fetchall() for t in tabel}
perintah = ["START TRANSACTION;"] + [f"DELETE FROM {t};" for t in reversed(tabel)]
for t in tabel:
    for r in isi[t]:
        perintah.append(f"INSERT INTO {t} ({','.join(r.keys())}) VALUES ({','.join(map(nilai, r))});")
sql("SET SESSION sql_mode='STRICT_ALL_TABLES';\n" + "\n".join(perintah + ["COMMIT;"]))
for t in tabel:
    print(f"{t}: SQLite={len(isi[t])} MariaDB={sql(f'SELECT COUNT(*) FROM {t};').strip()}")

env = {}
for baris in (LAMA / ".env").read_text().splitlines():
    if "=" in baris and not baris.lstrip().startswith("#"):
        k, v = baris.split("=", 1)
        env[k.strip()] = v.strip().strip("\"'")
kunci = env.get("SECRET_KEY") or (LAMA / "data/.secret_key").read_text().strip()
if not env.get("ADMIN_PASSWORD_HASH"):
    print("PERINGATAN: ADMIN_PASSWORD_HASH tidak ada di .env; login admin belum berfungsi.")

def php(s): return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"
data = {"SECRET_KEY": kunci, "ADMIN_USER": env.get("ADMIN_USER", "admin"),
        "ADMIN_PASSWORD_HASH": env.get("ADMIN_PASSWORD_HASH", ""), "APP_ENV": env.get("APP_ENV", "production")}
folder = Path("/etc/katalog-php"); folder.mkdir(exist_ok=True)
cfg = folder / "config.php"
cfg.write_text("<?php return [\n" + "".join(f"  {php(k)} => {php(v)},\n" for k, v in data.items()) + "];\n")
os.chown(cfg, 0, grp.getgrnam("www-data").gr_gid); os.chmod(cfg, 0o640); os.chmod(folder, 0o755)
print("Config ditulis:", cfg)
