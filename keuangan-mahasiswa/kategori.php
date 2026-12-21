<?php
require 'inc/fungsi.php';
wajib_login();
$idp = $_SESSION['id_pengguna'];

$pesan   = ambil_flash();
$edit_id = (int)($_GET['edit'] ?? 0);   // 0 = mode tambah, selain itu = mode ubah
$nilai   = null;                        // isi form kalau ada kesalahan input

// ---------- Proses form (tambah / ubah / hapus) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        try {
            $stmt = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ? AND id_pengguna = ?');
            $stmt->execute([$id, $idp]);
            atur_flash($stmt->rowCount() ? 'Kategori dihapus.' : 'Kategori tidak ditemukan.', (bool)$stmt->rowCount());
        } catch (PDOException $ex) {
            // 1451 = masih dipakai transaksi (foreign key RESTRICT)
            if (($ex->errorInfo[1] ?? 0) == 1451) {
                atur_flash('Kategori masih dipakai transaksi, tidak bisa dihapus.', false);
            } else { throw $ex; }
        }
        pindah('kategori.php');
    }

    if ($aksi === 'simpan') {
        $nama  = trim($_POST['nama'] ?? '');
        $jenis = $_POST['jenis'] ?? '';
        $error = '';

        if ($id > 0) {   // mode ubah: jenis tidak boleh diubah, ambil dari database
            $stmt = $pdo->prepare('SELECT jenis FROM kategori WHERE id_kategori = ? AND id_pengguna = ?');
            $stmt->execute([$id, $idp]);
            $lama = $stmt->fetch();
            if (!$lama) { atur_flash('Kategori tidak ditemukan.', false); pindah('kategori.php'); }
            $jenis = $lama['jenis'];
        }

        if (!in_array($jenis, JENIS_VALID, true) || $nama === '') {
            $error = 'Jenis dan nama kategori wajib diisi.';
        } elseif (mb_strlen($nama) > 100) {
            $error = 'Nama kategori maksimal 100 karakter.';
        } else {
            try {
                if ($id === 0) {
                    $pdo->prepare('INSERT INTO kategori (id_pengguna, nama, jenis) VALUES (?, ?, ?)')
                        ->execute([$idp, $nama, $jenis]);
                    atur_flash('Kategori berhasil ditambahkan.', true);
                } else {
                    $pdo->prepare('UPDATE kategori SET nama = ? WHERE id_kategori = ? AND id_pengguna = ?')
                        ->execute([$nama, $id, $idp]);
                    atur_flash('Kategori berhasil diubah.', true);
                }
                pindah('kategori.php');
            } catch (PDOException $ex) {
                // 1062 = nama kategori kembar untuk jenis yang sama
                if (($ex->errorInfo[1] ?? 0) == 1062) { $error = 'Kategori itu sudah ada.'; }
                else { throw $ex; }
            }
        }
        // Ada kesalahan: tampilkan lagi form dengan isian tadi
        $pesan   = ['teks' => $error, 'ok' => false];
        $nilai   = ['jenis' => $jenis, 'nama' => $nama];
        $edit_id = $id;
    }
}

// ---------- Siapkan isi form ----------
$form = ['jenis' => '', 'nama' => ''];
if ($edit_id > 0) {
    $stmt = $pdo->prepare('SELECT jenis, nama FROM kategori WHERE id_kategori = ? AND id_pengguna = ?');
    $stmt->execute([$edit_id, $idp]);
    $form = $stmt->fetch();
    if (!$form) { $edit_id = 0; $form = ['jenis' => '', 'nama' => '']; }
}
if ($nilai) { $form = $nilai; }

// ---------- Daftar kategori (dengan filter jenis) ----------
$filter = $_GET['jenis'] ?? '';
if (!in_array($filter, JENIS_VALID, true)) { $filter = ''; }

$sql = 'SELECT id_kategori, nama, jenis FROM kategori WHERE id_pengguna = ?';
$par = [$idp];
if ($filter !== '') { $sql .= ' AND jenis = ?'; $par[] = $filter; }
$stmt = $pdo->prepare($sql . ' ORDER BY id_kategori');
$stmt->execute($par);
$daftar = $stmt->fetchAll();

mulai_halaman('Kategori', 'kategori');
?>
      <h1>Kategori</h1>
      <p class="sub">Kelola kategori pemasukan dan pengeluaran</p>

      <div class="kotak">
        <h3>Form Kategori</h3>
        <form class="baris" method="post" action="kategori.php<?= $edit_id ? '?edit=' . $edit_id : '' ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="simpan">
          <input type="hidden" name="id" value="<?= $edit_id ?>">
          <div class="form-group">
            <label>Jenis Kategori</label>
            <select name="jenis" <?= $edit_id ? 'disabled' : '' ?>>
              <option value="">Pilih jenis kategori</option>
<?php foreach (JENIS_VALID as $j): ?>
              <option<?= $form['jenis'] === $j ? ' selected' : '' ?>><?= $j ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="flex:2">
            <label>Nama Kategori</label>
            <input type="text" name="nama" maxlength="100" value="<?= e($form['nama']) ?>" placeholder="Contoh: Makan &amp; Minum">
          </div>
          <button class="btn btn-utama" type="submit"><?= $edit_id ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
          <a class="btn" href="kategori.php">Batal</a>
        </form>
        <?php cetak_pesan($pesan, 'kiri'); ?>
      </div>

      <div class="kotak">
        <form class="baris" method="get" action="kategori.php" style="justify-content:space-between; align-items:center;">
          <h3>Daftar Kategori</h3>
          <select name="jenis" style="width:170px" onchange="this.form.submit()">
            <option value="">Semua Jenis</option>
<?php foreach (JENIS_VALID as $j): ?>
            <option<?= $filter === $j ? ' selected' : '' ?>><?= $j ?></option>
<?php endforeach; ?>
          </select>
          <noscript><button class="btn" type="submit">Filter</button></noscript>
        </form>
        <table style="margin-top:12px">
          <thead><tr><th>No</th><th>Nama Kategori</th><th>Jenis</th><th>Aksi</th></tr></thead>
          <tbody>
<?php if (!$daftar): ?>
            <tr><td colspan="4" class="tengah">Belum ada kategori.</td></tr>
<?php endif; ?>
<?php foreach ($daftar as $no => $k): ?>
            <tr>
              <td class="tengah"><?= $no + 1 ?></td>
              <td><?= e($k['nama']) ?></td>
              <td><?= e($k['jenis']) ?></td>
              <td class="tengah">
                <a class="btn-kecil" href="kategori.php?edit=<?= (int)$k['id_kategori'] ?>">Edit</a>
                <form class="inline" method="post" action="kategori.php"
                      onsubmit="return confirm('Hapus kategori ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id" value="<?= (int)$k['id_kategori'] ?>">
                  <button class="btn-kecil" type="submit">Hapus</button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php akhir_halaman(); ?>
