#!/usr/bin/env python3
"""Uji beban baca-saja untuk katalog (hanya stdlib). Skenario: GET / (50%), GET /api/produk (40%), GET /health (10%).
Tidak membuat pesanan, sehingga stok dan data tidak berubah.

Contoh:  python3 loadtest.py --url https://oleholeh-garut.australiaeast.cloudapp.azure.com --users 10 --duration 60
"""
import argparse, json, random, statistics, threading, time, urllib.request, urllib.error

ALUR = [("/", 50), ("/api/produk", 40), ("/health", 10)]


def pilih():
    r, total = random.uniform(0, 100), 0
    for path, bobot in ALUR:
        total += bobot
        if r <= total:
            return path
    return ALUR[0][0]


def pekerja(base, selesai, jeda, hasil, kunci):
    while time.monotonic() < selesai:
        path, t0, status = pilih(), time.monotonic(), 0
        try:
            with urllib.request.urlopen(urllib.request.Request(base + path, headers={"User-Agent": "loadtest-katalog"}), timeout=15) as r:
                r.read()
                status = r.status
        except urllib.error.HTTPError as e:
            status = e.code
        except Exception:
            status = 0
        dt = time.monotonic() - t0
        with kunci:
            hasil.append((path, status, dt))
        time.sleep(jeda)


def persentil(data, p):
    if not data:
        return 0.0
    data = sorted(data)
    return data[min(len(data) - 1, int(round(p / 100 * (len(data) - 1))))]


def jalankan(base, users, durasi, jeda):
    hasil, kunci = [], threading.Lock()
    selesai = time.monotonic() + durasi
    t0 = time.monotonic()
    ts = [threading.Thread(target=pekerja, args=(base, selesai, jeda, hasil, kunci)) for _ in range(users)]
    [t.start() for t in ts]; [t.join() for t in ts]
    lama = time.monotonic() - t0
    lat = [d for _, _, d in hasil]
    gagal = sum(1 for _, s, _ in hasil if not (200 <= s < 400))
    return {
        "pengguna_bersamaan": users, "durasi_detik": round(lama, 1), "jeda_antar_request_detik": jeda,
        "total_request": len(hasil), "request_per_detik": round(len(hasil) / lama, 2),
        "gagal": gagal, "failure_rate_persen": round(100 * gagal / max(1, len(hasil)), 2),
        "p50_detik": round(persentil(lat, 50), 3), "p95_detik": round(persentil(lat, 95), 3),
        "p99_detik": round(persentil(lat, 99), 3), "maks_detik": round(max(lat) if lat else 0, 3),
        "rata2_detik": round(statistics.mean(lat), 3) if lat else 0,
    }


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--url", required=True)
    ap.add_argument("--users", type=int, nargs="+", default=[1, 5, 10], help="tahap beban (jumlah pengguna bersamaan)")
    ap.add_argument("--duration", type=int, default=60, help="detik per tahap")
    ap.add_argument("--think", type=float, default=0.5, help="jeda antar request per pengguna (detik)")
    ap.add_argument("--out", default="hasil-loadtest.json")
    a = ap.parse_args()
    base = a.url.rstrip("/")
    tahap = []
    for u in a.users:
        print(f"Tahap {u} pengguna, {a.duration} detik ...", flush=True)
        r = jalankan(base, u, a.duration, a.think)
        tahap.append(r)
        print(json.dumps(r, ensure_ascii=False), flush=True)
        time.sleep(5)
    json.dump({"waktu": time.strftime("%Y-%m-%d %H:%M:%S"), "url": base, "tahap": tahap}, open(a.out, "w"), indent=2, ensure_ascii=False)
    print("\n| Pengguna | Request | Req/dtk | p50 (s) | p95 (s) | p99 (s) | Gagal | Failure % |\n|---|---|---|---|---|---|---|---|")
    for r in tahap:
        print(f"| {r['pengguna_bersamaan']} | {r['total_request']} | {r['request_per_detik']} | {r['p50_detik']} | {r['p95_detik']} | {r['p99_detik']} | {r['gagal']} | {r['failure_rate_persen']} |")
    print(f"\nTarget dokumen: p95 <= 1,5 detik dan failure rate < 1% pada 10 pengguna bersamaan.\nHasil disimpan di {a.out}")


if __name__ == "__main__":
    main()
