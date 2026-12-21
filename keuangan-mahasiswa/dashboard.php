<?php
require 'inc/fungsi.php';
wajib_login();
$idp = $_SESSION['id_pengguna'];

// Total pemasukan, pengeluaran, dan saldo
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(CASE WHEN jenis = 'Pemasukan'   THEN nominal END), 0) AS masuk,
            COALESCE(SUM(CASE WHEN jenis = 'Pengeluaran' THEN nominal END), 0) AS keluar
     FROM v_transaksi WHERE id_pengguna = ?");
$stmt->execute([$idp]);
$total = $stmt->fetch();
$saldo = (float)$total['masuk'] - (float)$total['keluar'];

// 5 transaksi terbaru
$stmt = $pdo->prepare('SELECT * FROM v_transaksi WHERE id_pengguna = ?
                       ORDER BY tanggal DESC, id_transaksi DESC LIMIT 5');
$stmt->execute([$idp]);
$terbaru = $stmt->fetchAll();

mulai_halaman('Dashboard', 'dashboard');
?>
      <h1>Dashboard</h1>
      <p class="sub">Ringkasan keuangan harian Anda</p>

      <div class="kartu-wrap">
        <div class="kartu">
          <div class="ikon">+</div>
          <div><small>Total Pemasukan</small><div class="angka"><?= rupiah($total['masuk']) ?></div><small>Seluruh pemasukan</small></div>
        </div>
        <div class="kartu">
          <div class="ikon">-</div>
          <div><small>Total Pengeluaran</small><div class="angka"><?= rupiah($total['keluar']) ?></div><small>Seluruh pengeluaran</small></div>
        </div>
        <div class="kartu">
          <div class="ikon">=</div>
          <div><small>Saldo</small><div class="angka"><?= rupiah($saldo) ?></div><small>Pemasukan - Pengeluaran</small></div>
        </div>
      </div>

      <div class="kotak">
        <h3>Akses Cepat</h3>
        <a class="btn btn-utama" href="transaksi.php">Tambah Transaksi</a>
        <a class="btn" href="kategori.php">Kelola Kategori</a>
        <a class="btn" href="laporan.php">Lihat Laporan</a>
      </div>

      <div class="kotak">
        <h3>Transaksi Terbaru</h3>
        <table>
          <thead><tr><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Keterangan</th><th>Nominal</th></tr></thead>
          <tbody>
<?php if (!$terbaru): ?>
            <tr><td colspan="5" class="tengah">Belum ada transaksi.</td></tr>
<?php endif; ?>
<?php foreach ($terbaru as $t): ?>
            <tr>
              <td><?= tanggal_indo($t['tanggal']) ?></td>
              <td><?= e($t['jenis']) ?></td>
              <td><?= e($t['kategori']) ?></td>
              <td><?= e($t['keterangan']) ?></td>
              <td class="kanan"><?= rupiah($t['nominal']) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php akhir_halaman(); ?>
