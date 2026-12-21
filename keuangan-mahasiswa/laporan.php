<?php
require 'inc/fungsi.php';
wajib_login();
$idp = $_SESSION['id_pengguna'];

// Kategori untuk pilihan filter
$stmt = $pdo->prepare('SELECT id_kategori, nama, jenis FROM kategori WHERE id_pengguna = ? ORDER BY jenis, nama');
$stmt->execute([$idp]);
$kategori_semua = $stmt->fetchAll();

// Filter dari form (GET)
$f_mulai   = tanggal_valid($_GET['mulai'] ?? '') ? $_GET['mulai'] : '';
$f_selesai = tanggal_valid($_GET['selesai'] ?? '') ? $_GET['selesai'] : '';
$f_kat     = (int)($_GET['kategori'] ?? 0);
$f_jenis   = in_array($_GET['jenis'] ?? '', JENIS_VALID, true) ? $_GET['jenis'] : '';

$where = ['id_pengguna = ?'];
$par   = [$idp];
if ($f_mulai !== '')   { $where[] = 'tanggal >= ?';    $par[] = $f_mulai; }
if ($f_selesai !== '') { $where[] = 'tanggal <= ?';    $par[] = $f_selesai; }
if ($f_kat > 0)        { $where[] = 'id_kategori = ?'; $par[] = $f_kat; }
if ($f_jenis !== '')   { $where[] = 'jenis = ?';       $par[] = $f_jenis; }

// Rekap per bulan + kategori: jumlah transaksi dan total nominal
$stmt = $pdo->prepare(
    "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan, kategori, jenis,
            COUNT(*) AS jumlah, SUM(nominal) AS total
     FROM v_transaksi
     WHERE " . implode(' AND ', $where) . "
     GROUP BY DATE_FORMAT(tanggal, '%Y-%m'), kategori, jenis
     ORDER BY bulan DESC, total DESC");
$stmt->execute($par);

// Pisahkan menjadi rekap pemasukan dan pengeluaran, sambil menghitung totalnya
$rekap = [
    'Pemasukan'   => ['baris' => [], 'jumlah' => 0, 'nominal' => 0.0],
    'Pengeluaran' => ['baris' => [], 'jumlah' => 0, 'nominal' => 0.0],
];
foreach ($stmt->fetchAll() as $g) {
    $rekap[$g['jenis']]['baris'][]   = $g;
    $rekap[$g['jenis']]['jumlah']   += (int)$g['jumlah'];
    $rekap[$g['jenis']]['nominal']  += (float)$g['total'];
}
$saldo = $rekap['Pemasukan']['nominal'] - $rekap['Pengeluaran']['nominal'];

mulai_halaman('Laporan', 'laporan');
?>
      <h1>Laporan</h1>
      <p class="sub">Rekapitulasi keuangan berdasarkan periode dan kategori</p>

      <div class="kotak">
        <h3>Filter Laporan</h3>
        <form class="baris" method="get" action="laporan.php">
          <div class="form-group"><label>Periode Mulai</label><input type="date" name="mulai" value="<?= e($f_mulai) ?>"></div>
          <div class="form-group"><label>Periode Selesai</label><input type="date" name="selesai" value="<?= e($f_selesai) ?>"></div>
          <div class="form-group"><label>Kategori</label>
            <select name="kategori"><?= opsi_kategori($kategori_semua, $f_kat, 'Semua Kategori') ?></select></div>
          <div class="form-group"><label>Jenis Transaksi</label>
            <select name="jenis"><option value="">Semua Jenis</option>
<?php foreach (JENIS_VALID as $j): ?>
              <option<?= $f_jenis === $j ? ' selected' : '' ?>><?= $j ?></option>
<?php endforeach; ?>
            </select></div>
          <button class="btn btn-utama" type="submit">Tampilkan</button>
          <a class="btn" href="laporan.php">Reset</a>
        </form>
      </div>

      <div class="kartu-wrap">
        <div class="kartu"><div class="ikon">+</div><div><small>Total Pemasukan</small><div class="angka"><?= rupiah($rekap['Pemasukan']['nominal']) ?></div><small>Seluruh pemasukan periode ini</small></div></div>
        <div class="kartu"><div class="ikon">-</div><div><small>Total Pengeluaran</small><div class="angka"><?= rupiah($rekap['Pengeluaran']['nominal']) ?></div><small>Seluruh pengeluaran periode ini</small></div></div>
        <div class="kartu"><div class="ikon">=</div><div><small>Saldo</small><div class="angka"><?= rupiah($saldo) ?></div><small>Pemasukan - Pengeluaran</small></div></div>
      </div>

      <div class="dua-kolom">
<?php foreach (['Pemasukan', 'Pengeluaran'] as $jenis): $r = $rekap[$jenis]; ?>
        <div class="kotak">
          <h3>Rekap <?= $jenis ?></h3>
          <table>
            <thead><tr><th>Periode</th><th>Kategori</th><th>Jumlah Transaksi</th><th>Total Nominal</th></tr></thead>
            <tbody>
<?php if (!$r['baris']): ?>
              <tr><td colspan="4" class="tengah">Belum ada data.</td></tr>
<?php endif; ?>
<?php foreach ($r['baris'] as $g): ?>
              <tr>
                <td><?= bulan_tahun($g['bulan']) ?></td>
                <td><?= e($g['kategori']) ?></td>
                <td class="tengah"><?= (int)$g['jumlah'] ?></td>
                <td class="kanan"><?= rupiah($g['total']) ?></td>
              </tr>
<?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="2">Total</td><td class="tengah"><?= $r['jumlah'] ?></td><td class="kanan"><?= rupiah($r['nominal']) ?></td></tr></tfoot>
          </table>
        </div>
<?php endforeach; ?>
      </div>
<?php akhir_halaman(); ?>
