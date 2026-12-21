<?php
require 'inc/fungsi.php';

if (!empty($_SESSION['id_pengguna'])) { pindah('dashboard.php'); }

$pesan = null;
$nama = '';
$username = '';

// Kategori awal untuk akun baru (supaya form transaksi langsung bisa dipakai)
$kategori_awal = [
    ['Uang Saku', 'Pemasukan'], ['Freelance', 'Pemasukan'], ['Beasiswa', 'Pemasukan'],
    ['Makan & Minum', 'Pengeluaran'], ['Transportasi', 'Pengeluaran'], ['Hiburan', 'Pengeluaran'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama       = trim($_POST['namaLengkap'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    $error = '';

    if ($nama === '' || $username === '' || $password === '' || $konfirmasi === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (mb_strlen($nama) > 100 || mb_strlen($username) > 50) {
        $error = 'Nama maksimal 100 karakter dan username maksimal 50 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $stmt = $pdo->prepare('SELECT 1 FROM pengguna WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) { $error = 'Username sudah dipakai, coba yang lain.'; }
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO pengguna (nama_lengkap, username, password_hash) VALUES (?, ?, ?)')
                ->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT)]);
            $id = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO kategori (id_pengguna, nama, jenis) VALUES (?, ?, ?)');
            foreach ($kategori_awal as $k) { $ins->execute([$id, $k[0], $k[1]]); }
            $pdo->commit();
            atur_flash('Registrasi berhasil! Silakan login.', true);
            pindah('login.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            // 1062 = username kembar (misal dua orang mendaftar bersamaan)
            $error = ($ex->errorInfo[1] ?? 0) == 1062 ? 'Username sudah dipakai, coba yang lain.'
                                                     : 'Registrasi gagal, coba lagi.';
        }
    }
    $pesan = ['teks' => $error, 'ok' => false];
}

mulai_auth('Registrasi');
?>
      <h1>Registrasi</h1>
      <p class="sub">Buat akun untuk mulai mencatat keuangan harian</p>

      <form method="post" action="registrasi.php">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="namaLengkap" value="<?= e($nama) ?>" placeholder="Masukkan nama lengkap">
        </div>
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" value="<?= e($username) ?>" placeholder="Masukkan username">
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Masukkan password">
        </div>
        <div class="form-group">
          <label>Konfirmasi Password</label>
          <input type="password" name="konfirmasi" placeholder="Ulangi password">
        </div>
        <?php cetak_pesan($pesan); ?>
        <button class="btn btn-utama btn-penuh" type="submit">Daftar</button>
      </form>

      <p class="link-bawah">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
<?php akhir_auth(); ?>
