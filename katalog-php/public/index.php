<?php
declare(strict_types=1);

$cfg = (require (getenv('KATALOG_CONFIG') ?: '/etc/katalog-php/config.php'))
    + ['DB_DSN' => 'mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=katalog;charset=utf8mb4',
       'DB_USER' => 'www-data', 'APP_ENV' => 'production'];

const ALUR = ['baru' => ['dikonfirmasi', 'dibatalkan'], 'dikonfirmasi' => ['dikemas', 'dibatalkan'],
    'dikemas' => ['dikirim'], 'dikirim' => ['selesai'], 'selesai' => [], 'dibatalkan' => []];
const PUBLIK = 'SELECT id, nama, harga, stok, deskripsi, foto_url FROM produk WHERE aktif=1 ORDER BY nama';

class ApiError extends Exception {
    function __construct(public int $status, string $pesan, public ?string $field = null) { parent::__construct($pesan); }
}
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function db(): PDO {
    global $cfg; static $db;
    return $db ??= new PDO($cfg['DB_DSN'], $cfg['DB_USER'], '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function kirim(mixed $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function tampil(string $view, array $vars = []): void {
    global $cfg; extract($vars);
    header('Content-Type: text/html; charset=utf-8');
    require __DIR__ . "/../views/$view.php";
}
function body(): array {
    $mentah = (string)file_get_contents('php://input', false, null, 0, 32769);
    if (strlen($mentah) > 32768) throw new ApiError(413, 'Permintaan terlalu besar.');
    $o = json_decode($mentah);
    if (!is_object($o)) throw new ApiError(400, 'Isi permintaan harus berupa JSON yang valid.');
    return (array)$o;
}
function teks(array $d, string $k, int $min, int $maks, string $label): string {
    if (!is_string($d[$k] ?? null)) throw new ApiError(400, "$label wajib diisi.", $k);
    $v = trim($d[$k]);
    if (mb_strlen($v) < $min || mb_strlen($v) > $maks) throw new ApiError(400, "$label harus $min-$maks karakter.", $k);
    return $v;
}
function bulat(mixed $v, string $label, string $field, int $min, int $maks): int {
    if (!is_int($v)) throw new ApiError(400, "$label harus berupa bilangan bulat.", $field);
    if ($v < $min || $v > $maks) throw new ApiError(400, "$label harus antara $min dan $maks.", $field);
    return $v;
}
function produk_dari(array $d, bool $parsial): array {
    $ada = fn(string $k) => array_key_exists($k, $d);
    $o = [];
    if ($ada('nama') || !$parsial) $o['nama'] = teks($d, 'nama', 2, 80, 'Nama produk');
    if ($ada('harga') || !$parsial) $o['harga'] = bulat($d['harga'] ?? null, 'Harga', 'harga', 1000, 10000000);
    if ($ada('stok') || !$parsial) $o['stok'] = bulat($d['stok'] ?? null, 'Stok', 'stok', 0, 100000);
    if ($ada('deskripsi')) $o['deskripsi'] = teks($d, 'deskripsi', 0, 300, 'Deskripsi');
    if ($ada('foto_url')) {
        $f = teks($d, 'foto_url', 0, 200, 'Alamat foto');
        if ($f !== '' && !str_starts_with($f, '/static/') && !str_starts_with($f, 'https://'))
            throw new ApiError(400, 'Alamat foto harus diawali /static/ atau https://.', 'foto_url');
        $o['foto_url'] = $f;
    }
    if ($ada('aktif')) {
        if (!is_bool($d['aktif'])) throw new ApiError(400, 'Aktif harus true atau false.', 'aktif');
        $o['aktif'] = (int)$d['aktif'];
    }
    if (!$o) throw new ApiError(400, 'Tidak ada field yang diubah.');
    return $o;
}
function batasi(string $jenis, int $maks): void {
    $kunci = hash('sha256', $jenis . '|' . ($_SERVER['REMOTE_ADDR'] ?? '?'));
    q('DELETE FROM batas_laju WHERE waktu < ?', [time() - 60]);
    if (q('SELECT COUNT(*) FROM batas_laju WHERE kunci=?', [$kunci])->fetchColumn() >= $maks)
        throw new ApiError(429, 'Terlalu banyak permintaan. Coba lagi sebentar lagi.');
    q('INSERT INTO batas_laju VALUES (?,?)', [$kunci, time()]);
}
function sesi(): void {
    global $cfg;
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true,
        'cookie_secure' => $cfg['APP_ENV'] === 'production']);
}
function token(string $kode): string { global $cfg; return substr(hash_hmac('sha256', $kode, $cfg['SECRET_KEY']), 0, 32); }
// Format hash Werkzeug "pbkdf2:sha256:iterasi$salt$hex", sehingga password admin lama tetap berlaku.
function cek_sandi(string $sandi, string $hash): bool {
    $b = explode('$', $hash);
    $m = explode(':', $b[0]);
    if (count($b) !== 3 || count($m) !== 3 || $m[0] !== 'pbkdf2') return false;
    return hash_equals($b[2], hash_pbkdf2($m[1], $sandi, $b[1], (int)$m[2]));
}
function pesanan(array $r): array {
    $o = ['kode' => $r['kode'], 'status' => $r['status'], 'total' => (int)$r['total'], 'dibuat' => $r['dibuat'],
        'item' => q('SELECT nama_produk AS nama, harga, qty FROM item_pesanan WHERE pesanan_id=? ORDER BY id', [$r['id']])->fetchAll()];
    return $o + ['nama' => $r['nama'], 'kontak' => $r['kontak']];
}
function cari(string $kode, string $kunci = ''): array|false { return q("SELECT * FROM pesanan WHERE kode=? $kunci", [$kode])->fetch(); }

function buat_pesanan(): never {
    batasi('pesanan', 10);
    $d = body();
    $nama = teks($d, 'nama', 2, 60, 'Nama penerima');
    $kontak = teks($d, 'kontak', 8, 80, 'Kontak');
    if (!preg_match('/^([0-9+\-\s()]{8,20}|[^@\s]{1,60}@[^@\s]{1,60}\.[^@\s]{2,20})$/Du', $kontak))
        throw new ApiError(400, 'Kontak harus berupa nomor telepon atau email yang valid.', 'kontak');
    $idem = $d['idempotency_key'] ?? null;
    if ($idem !== null && (!is_string($idem) || !preg_match('/^[A-Za-z0-9_-]{8,64}$/D', $idem)))
        throw new ApiError(400, 'Kunci idempotensi tidak valid (8-64 huruf, angka, - atau _).', 'idempotency_key');
    $mentah = $d['item'] ?? null;
    if (!is_array($mentah) || count($mentah) < 1 || count($mentah) > 10)
        throw new ApiError(400, 'Pilih 1 sampai 10 produk untuk dipesan.', 'item');
    $item = [];
    foreach ($mentah as $it) {
        if (!is_object($it)) throw new ApiError(400, 'Format item pesanan tidak valid.', 'item');
        $pid = bulat($it->produk_id ?? null, 'ID produk', 'produk_id', 1, 1000000000);
        $item[$pid] = ($item[$pid] ?? 0) + bulat($it->qty ?? null, 'Jumlah', 'qty', 1, 20);
        if ($item[$pid] > 20) throw new ApiError(400, 'Jumlah per produk maksimal 20.', 'qty');
    }
    ksort($item); // urutan kunci baris yang tetap mengurangi deadlock
    $lama = fn() => $idem === null ? false : q('SELECT * FROM pesanan WHERE idem_key=?', [$idem])->fetch();
    for ($coba = 1; ; $coba++) {
        if ($r = $lama()) kirim(pesanan($r) + ['token' => token($r['kode'])]);
        db()->beginTransaction();
        try {
            $baris = []; $total = 0;
            foreach ($item as $pid => $qty) {
                $p = q('SELECT id, nama, harga FROM produk WHERE id=? AND aktif=1 FOR UPDATE', [$pid])->fetch();
                if (!$p) throw new ApiError(400, "Produk dengan ID $pid tidak tersedia.", 'item');
                if (q('UPDATE produk SET stok = stok - ? WHERE id=? AND stok >= ?', [$qty, $pid, $qty])->rowCount() === 0)
                    throw new ApiError(409, "Stok {$p['nama']} tidak mencukupi.", 'item');
                $baris[] = [$p['id'], $p['nama'], $p['harga'], $qty]; // harga dari server
                $total += $p['harga'] * $qty;
            }
            $huruf = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
            $kode = 'OG-';
            for ($i = 0; $i < 8; $i++) $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
            q("INSERT INTO pesanan (kode, idem_key, nama, kontak, status, total, dibuat) VALUES (?,?,?,?,'baru',?,?)",
                [$kode, $idem, $nama, $kontak, $total, gmdate('Y-m-d\TH:i:s+00:00')]);
            $id = (int)db()->lastInsertId();
            foreach ($baris as $b) q('INSERT INTO item_pesanan (pesanan_id, produk_id, nama_produk, harga, qty) VALUES (?,?,?,?,?)', [$id, ...$b]);
            db()->commit();
            break;
        } catch (Throwable $ex) {
            db()->rollBack();
            // 23000 = kunci ganda, 40001 = deadlock: ulangi
            if ($coba < 3 && $ex instanceof PDOException && in_array($ex->getCode(), ['23000', '40001'], true)) continue;
            throw $ex;
        }
    }
    error_log("pesanan dibuat kode=$kode total=$total"); // tanpa data kontak
    kirim(pesanan(cari($kode)) + ['token' => token($kode)], 201);
}

function rute(string $m, string $path): void {
    global $cfg;
    if (str_starts_with($path, '/api/admin/') && $m !== 'GET' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'katalog')
        throw new ApiError(403, 'Permintaan tidak valid.');
    if ($m === 'GET' && $path === '/') { tampil('index', ['produk' => q(PUBLIK)->fetchAll()]); return; }
    if ($m === 'GET' && $path === '/admin') { tampil('admin'); return; }
    if ($m === 'GET' && $path === '/health') {
        try { q('SELECT 1'); } catch (PDOException) { kirim(['status' => 'error'], 503); }
        kirim(['status' => 'ok', 'environment' => $cfg['APP_ENV'], 'timestamp' => gmdate('Y-m-d\TH:i:s+00:00')]);
    }
    if ($m === 'GET' && $path === '/api/produk') kirim(['produk' => q(PUBLIK)->fetchAll()]);
    if ($m === 'POST' && $path === '/api/pesanan') buat_pesanan();
    if ($m === 'GET' && preg_match('#^/api/pesanan/([^/]+)$#D', $path, $x)) {
        sesi();
        $r = cari($x[1]);
        if (!$r || !(!empty($_SESSION['admin']) || hash_equals(token($x[1]), $_SERVER['HTTP_X_ORDER_TOKEN'] ?? '')))
            throw new ApiError(404, 'Pesanan tidak ditemukan. Periksa kode dan token.');
        kirim(pesanan($r));
    }
    if ($m === 'POST' && $path === '/api/admin/login') {
        batasi('login', 5);
        $d = body();
        $u = $d['username'] ?? null; $s = $d['password'] ?? null;
        if (!is_string($u) || !is_string($s)) throw new ApiError(400, 'Username dan password wajib diisi.');
        $okUser = hash_equals($cfg['ADMIN_USER'], $u);
        $okSandi = cek_sandi($s, $cfg['ADMIN_PASSWORD_HASH']);
        if (!($okUser && $okSandi)) throw new ApiError(401, 'Username atau password salah.');
        sesi(); session_regenerate_id(true); $_SESSION = ['admin' => true];
        kirim(['ok' => true]);
    }
    if ($m === 'POST' && $path === '/api/admin/logout') { sesi(); $_SESSION = []; session_destroy(); kirim(['ok' => true]); }

    if (!str_starts_with($path, '/api/admin/')) throw new ApiError(404, 'Halaman tidak ditemukan.');
    sesi();
    if (empty($_SESSION['admin'])) throw new ApiError(401, 'Silakan login sebagai admin.');
    if ($path === '/api/admin/produk' && $m === 'GET') kirim(['produk' => q('SELECT * FROM produk ORDER BY id')->fetchAll()]);
    if ($path === '/api/admin/produk' && $m === 'POST') {
        $v = produk_dari(body(), false) + ['deskripsi' => '', 'foto_url' => '', 'aktif' => 1];
        q('INSERT INTO produk (nama,harga,stok,deskripsi,foto_url,aktif) VALUES (:nama,:harga,:stok,:deskripsi,:foto_url,:aktif)', $v);
        kirim(q('SELECT * FROM produk WHERE id=?', [db()->lastInsertId()])->fetch(), 201);
    }
    if (preg_match('#^/api/admin/produk/(\d{1,9})$#D', $path, $x) && in_array($m, ['PUT', 'DELETE'], true)) {
        $id = (int)$x[1];
        $v = $m === 'PUT' ? produk_dari(body(), true) : [];
        if (!q('SELECT 1 FROM produk WHERE id=?', [$id])->fetch()) throw new ApiError(404, 'Produk tidak ditemukan.');
        if ($m === 'PUT') {
            $set = implode(', ', array_map(fn($k) => "$k=?", array_keys($v))); // nama kolom dari whitelist
            q("UPDATE produk SET $set WHERE id=?", [...array_values($v), $id]);
            kirim(q('SELECT * FROM produk WHERE id=?', [$id])->fetch());
        }
        if (q('SELECT 1 FROM item_pesanan WHERE produk_id=? LIMIT 1', [$id])->fetch()) {
            q('UPDATE produk SET aktif=0 WHERE id=?', [$id]);
            kirim(['hasil' => 'dinonaktifkan', 'alasan' => 'Produk sudah ada di riwayat pesanan.']);
        }
        q('DELETE FROM produk WHERE id=?', [$id]);
        kirim(['hasil' => 'dihapus']);
    }
    if ($path === '/api/admin/pesanan' && $m === 'GET')
        kirim(['pesanan' => array_map('pesanan', q('SELECT * FROM pesanan ORDER BY id DESC LIMIT 200')->fetchAll())]);
    if ($m === 'POST' && preg_match('#^/api/admin/pesanan/([^/]+)/status$#D', $path, $x)) {
        $baru = body()['status'] ?? null;
        if (!is_string($baru) || !isset(ALUR[$baru])) throw new ApiError(400, 'Status tidak dikenal.', 'status');
        db()->beginTransaction();
        try {
            $r = cari($x[1], 'FOR UPDATE');
            if (!$r) throw new ApiError(404, 'Pesanan tidak ditemukan.');
            if (!in_array($baru, ALUR[$r['status']], true))
                throw new ApiError(409, "Status tidak boleh berubah dari {$r['status']} ke $baru.", 'status');
            if ($baru === 'dibatalkan')
                foreach (q('SELECT produk_id, qty FROM item_pesanan WHERE pesanan_id=? ORDER BY produk_id', [$r['id']])->fetchAll() as $it)
                    q('UPDATE produk SET stok = stok + ? WHERE id=?', [$it['qty'], $it['produk_id']]);
            q('UPDATE pesanan SET status=? WHERE id=?', [$baru, $r['id']]);
            db()->commit();
        } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
        kirim(pesanan(cari($x[1])));
    }
    throw new ApiError(404, 'Halaman tidak ditemukan.');
}

ini_set('display_errors', '0');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server' && str_starts_with($path, '/static/')) return false;
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; frame-ancestors 'none'");
if (str_starts_with($path, '/api/')) header('Cache-Control: no-store');
try {
    rute($_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'], rawurldecode($path));
} catch (Throwable $ex) {
    $status = 500; $pesan = 'Terjadi kesalahan di server. Coba lagi nanti.'; $field = null;
    if ($ex instanceof ApiError) { $status = $ex->status; $pesan = $ex->getMessage(); $field = $ex->field; }
    else error_log((string)$ex); // detail hanya di log server
    if (str_starts_with($path, '/api/')) kirim(['error' => $pesan] + ($field ? ['field' => $field] : []), $status);
    http_response_code($status);
    tampil('error', ['status' => $status, 'pesan' => $pesan]);
}
