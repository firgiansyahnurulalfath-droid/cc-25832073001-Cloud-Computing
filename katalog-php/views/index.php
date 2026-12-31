<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Oleh-oleh Garut | Katalog dan Pemesanan</title>
  <link rel="stylesheet" href="/static/style.css">
</head>
<body>
<header>
  <h1>Oleh-oleh Garut</h1>
  <p>Dodol dan wajit khas Garut. Pilih produk, isi data penerima, dan dapatkan kode pesanan.</p>
</header>
<main>
  <section aria-labelledby="h-katalog">
    <h2 id="h-katalog">Katalog</h2>
    <?php if (!$produk): ?><p>Belum ada produk yang tersedia.</p><?php endif ?>
    <div class="grid" id="katalog">
      <?php foreach ($produk as $p): ?>
      <article class="kartu" data-id="<?= (int)$p['id'] ?>">
        <?php if ($p['foto_url']): ?><img src="<?= e($p['foto_url']) ?>" alt="<?= e($p['nama']) ?>" loading="lazy"><?php endif ?>
        <h3><?= e($p['nama']) ?></h3>
        <p class="harga">Rp <?= number_format($p['harga'], 0, ',', '.') ?></p>
        <p><?= e($p['deskripsi']) ?></p>
        <?php if ($p['stok'] > 0): ?>
        <label>Jumlah (stok <?= (int)$p['stok'] ?>)
          <input type="number" class="qty" min="0" max="<?= min((int)$p['stok'], 20) ?>" value="0" inputmode="numeric">
        </label>
        <?php else: ?><p class="habis">Stok habis</p><?php endif ?>
      </article>
      <?php endforeach ?>
    </div>
  </section>

  <section aria-labelledby="h-pesan">
    <h2 id="h-pesan">Kirim pesanan</h2>
    <form id="form-pesan" novalidate>
      <label>Nama penerima <input name="nama" autocomplete="name" required maxlength="60"></label>
      <label>Nomor telepon atau email <input name="kontak" autocomplete="tel" required maxlength="80"></label>
      <button type="submit">Pesan sekarang</button>
    </form>
    <p id="status-pesan" role="status"></p>
    <div id="hasil-pesan" hidden>
      <p>Pesanan diterima. <strong>Simpan kode dan token ini</strong>, token hanya ditampilkan di sini.</p>
      <p>Kode: <code id="out-kode"></code></p>
      <p>Token: <code id="out-token"></code></p>
    </div>
  </section>

  <section aria-labelledby="h-cek">
    <h2 id="h-cek">Cek pesanan</h2>
    <form id="form-cek" novalidate>
      <label>Kode pesanan <input name="kode" required maxlength="20"></label>
      <label>Token <input name="token" required maxlength="64"></label>
      <button type="submit">Lihat status</button>
    </form>
    <p id="status-cek" role="status"></p>
    <ul id="detail-cek"></ul>
  </section>
</main>
<footer><small>Lingkungan: <?= e($cfg['APP_ENV']) ?></small></footer>
<script src="/static/app.js"></script>
</body>
</html>
