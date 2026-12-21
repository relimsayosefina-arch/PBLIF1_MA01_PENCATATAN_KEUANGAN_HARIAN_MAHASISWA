<?php
require 'inc/fungsi.php';
wajib_login();
$idp = $_SESSION['id_pengguna'];

$pesan   = ambil_flash();
$edit_id = (int)($_GET['edit'] ?? 0);   // 0 = mode tambah, selain itu = mode ubah
$nilai   = null;                        // isi form kalau ada kesalahan input

// Semua kategori milik pengguna (untuk pilihan di form dan filter)
$stmt = $pdo->prepare('SELECT id_kategori, nama, jenis FROM kategori WHERE id_pengguna = ? ORDER BY jenis, nama');
$stmt->execute([$idp]);
$kategori_semua = $stmt->fetchAll();

// ---------- Proses form (tambah / ubah / hapus) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        $stmt = $pdo->prepare('DELETE FROM transaksi WHERE id_transaksi = ? AND id_pengguna = ?');
        $stmt->execute([$id, $idp]);
        atur_flash($stmt->rowCount() ? 'Transaksi dihapus.' : 'Transaksi tidak ditemukan.', (bool)$stmt->rowCount());
        pindah('transaksi.php');
    }

    if ($aksi === 'simpan') {
        $tanggal    = $_POST['tanggal'] ?? '';
        $id_kat     = (int)($_POST['kategori'] ?? 0);
        $nominal    = trim($_POST['nominal'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $error = '';

        if ($tanggal === '' || $id_kat === 0) {
            $error = 'Tanggal dan kategori wajib diisi.';
        } elseif (!tanggal_valid($tanggal)) {
            $error = 'Tanggal tidak valid.';
        } elseif (!ctype_digit($nominal) || strlen($nominal) > 13 || (int)$nominal <= 0) {
            $error = 'Nominal harus berupa angka bulat lebih dari 0.';
        } elseif (mb_strlen($keterangan) > 255) {
            $error = 'Keterangan maksimal 255 karakter.';
        } else {
            // Kategori harus milik pengguna ini
            $cek = $pdo->prepare('SELECT 1 FROM kategori WHERE id_kategori = ? AND id_pengguna = ?');
            $cek->execute([$id_kat, $idp]);
            if (!$cek->fetch()) { $error = 'Kategori tidak valid.'; }
        }

        if ($error === '' && $id > 0) {
            $cek = $pdo->prepare('SELECT 1 FROM transaksi WHERE id_transaksi = ? AND id_pengguna = ?');
            $cek->execute([$id, $idp]);
            if (!$cek->fetch()) { atur_flash('Transaksi tidak ditemukan.', false); pindah('transaksi.php'); }
        }

        if ($error === '') {
            if ($id === 0) {
                $pdo->prepare('INSERT INTO transaksi (id_pengguna, id_kategori, tanggal, nominal, keterangan)
                               VALUES (?, ?, ?, ?, ?)')
                    ->execute([$idp, $id_kat, $tanggal, $nominal, $keterangan]);
                atur_flash('Transaksi berhasil ditambahkan.', true);
            } else {
                $pdo->prepare('UPDATE transaksi SET id_kategori = ?, tanggal = ?, nominal = ?, keterangan = ?
                               WHERE id_transaksi = ? AND id_pengguna = ?')
                    ->execute([$id_kat, $tanggal, $nominal, $keterangan, $id, $idp]);
                atur_flash('Transaksi berhasil diubah.', true);
            }
            pindah('transaksi.php');
        }

        // Ada kesalahan: tampilkan lagi form dengan isian tadi
        $pesan   = ['teks' => $error, 'ok' => false];
        $nilai   = ['tanggal' => $tanggal, 'id_kategori' => $id_kat, 'nominal' => $nominal, 'keterangan' => $keterangan];
        $edit_id = $id;
    }
}

// ---------- Siapkan isi form ----------
$form = ['tanggal' => date('Y-m-d'), 'id_kategori' => 0, 'nominal' => '', 'keterangan' => ''];
if ($edit_id > 0) {
    $stmt = $pdo->prepare('SELECT tanggal, id_kategori, nominal, keterangan FROM transaksi
                           WHERE id_transaksi = ? AND id_pengguna = ?');
    $stmt->execute([$edit_id, $idp]);
    $baris = $stmt->fetch();
    if ($baris) {
        $baris['nominal'] = (string)(int)$baris['nominal'];
        $form = $baris;
    } else { $edit_id = 0; }
}
if ($nilai) { $form = $nilai; }

// ---------- Daftar transaksi + filter ----------
$cari     = trim($_GET['cari'] ?? '');
$f_jenis  = in_array($_GET['jenis'] ?? '', JENIS_VALID, true) ? $_GET['jenis'] : '';
$f_kat    = (int)($_GET['kategori'] ?? 0);
$f_mulai  = tanggal_valid($_GET['mulai'] ?? '') ? $_GET['mulai'] : '';
$f_selesai = tanggal_valid($_GET['selesai'] ?? '') ? $_GET['selesai'] : '';

$where = ['id_pengguna = ?'];
$par   = [$idp];
if ($cari !== '') {
    $like = '%' . addcslashes($cari, '%_\\') . '%';
    $where[] = '(keterangan LIKE ? OR kategori LIKE ?)';
    array_push($par, $like, $like);
}
if ($f_jenis !== '')   { $where[] = 'jenis = ?';       $par[] = $f_jenis; }
if ($f_kat > 0)        { $where[] = 'id_kategori = ?'; $par[] = $f_kat; }
if ($f_mulai !== '')   { $where[] = 'tanggal >= ?';    $par[] = $f_mulai; }
if ($f_selesai !== '') { $where[] = 'tanggal <= ?';    $par[] = $f_selesai; }

$stmt = $pdo->prepare('SELECT * FROM v_transaksi WHERE ' . implode(' AND ', $where) .
                      ' ORDER BY tanggal DESC, id_transaksi DESC');
$stmt->execute($par);
$daftar = $stmt->fetchAll();

mulai_halaman('Transaksi', 'transaksi');
?>
      <h1>Transaksi</h1>
      <p class="sub">Catat dan kelola transaksi pemasukan dan pengeluaran</p>

      <div class="kotak">
        <h3>Form Transaksi</h3>
        <form method="post" action="transaksi.php<?= $edit_id ? '?edit=' . $edit_id : '' ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="simpan">
          <input type="hidden" name="id" value="<?= $edit_id ?>">
          <div class="baris">
            <div class="form-group"><label>Tanggal</label>
              <input type="date" name="tanggal" value="<?= e($form['tanggal']) ?>"></div>
            <div class="form-group"><label>Kategori (jenis ikut kategori)</label>
              <select name="kategori"><?= opsi_kategori($kategori_semua, $form['id_kategori'], 'Pilih kategori') ?></select></div>
            <div class="form-group"><label>Nominal</label>
              <input type="number" name="nominal" min="1" step="1" value="<?= e($form['nominal']) ?>" placeholder="Rp 0"></div>
          </div>
          <div class="baris rapat">
            <div class="form-group" style="flex:4"><label>Keterangan</label>
              <input type="text" name="keterangan" maxlength="255" value="<?= e($form['keterangan']) ?>" placeholder="Tulis keterangan transaksi"></div>
            <button class="btn btn-utama" type="submit"><?= $edit_id ? 'Simpan Perubahan' : 'Tambah' ?></button>
            <a class="btn" href="transaksi.php">Batal</a>
          </div>
        </form>
        <?php cetak_pesan($pesan, 'kiri'); ?>
<?php if (!$kategori_semua): ?>
        <p class="catatan">Belum ada kategori. Tambahkan dulu di menu <a href="kategori.php"><b>Kategori</b></a>.</p>
<?php endif; ?>
      </div>

      <div class="kotak">
        <h3>Daftar Transaksi</h3>
        <form class="baris" method="get" action="transaksi.php">
          <div class="form-group" style="flex:2"><label>Cari</label>
            <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari keterangan atau kategori..."></div>
          <div class="form-group"><label>Jenis</label>
            <select name="jenis"><option value="">Semua Jenis</option>
<?php foreach (JENIS_VALID as $j): ?>
              <option<?= $f_jenis === $j ? ' selected' : '' ?>><?= $j ?></option>
<?php endforeach; ?>
            </select></div>
          <div class="form-group"><label>Kategori</label>
            <select name="kategori"><?= opsi_kategori($kategori_semua, $f_kat, 'Semua Kategori') ?></select></div>
          <div class="form-group"><label>Periode mulai</label>
            <input type="date" name="mulai" value="<?= e($f_mulai) ?>"></div>
          <div class="form-group"><label>Periode selesai</label>
            <input type="date" name="selesai" value="<?= e($f_selesai) ?>"></div>
          <button class="btn btn-utama" type="submit">Filter</button>
          <a class="btn" href="transaksi.php">Reset</a>
        </form>

        <table style="margin-top:15px">
          <thead><tr><th>No</th><th>Tanggal</th><th>Jenis</th><th>Kategori</th><th>Nominal</th><th>Keterangan</th><th>Aksi</th></tr></thead>
          <tbody>
<?php if (!$daftar): ?>
            <tr><td colspan="7" class="tengah">Belum ada transaksi.</td></tr>
<?php endif; ?>
<?php foreach ($daftar as $no => $t): ?>
            <tr>
              <td class="tengah"><?= $no + 1 ?></td>
              <td><?= tanggal_indo($t['tanggal']) ?></td>
              <td><?= e($t['jenis']) ?></td>
              <td><?= e($t['kategori']) ?></td>
              <td><?= rupiah($t['nominal']) ?></td>
              <td><?= e($t['keterangan']) ?></td>
              <td class="tengah">
                <a class="btn-kecil" href="transaksi.php?edit=<?= (int)$t['id_transaksi'] ?>">Edit</a>
                <form class="inline" method="post" action="transaksi.php"
                      onsubmit="return confirm('Hapus transaksi ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id" value="<?= (int)$t['id_transaksi'] ?>">
                  <button class="btn-kecil" type="submit">Hapus</button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php akhir_halaman(); ?>
