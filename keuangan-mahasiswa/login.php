<?php
require 'inc/fungsi.php';

if (!empty($_SESSION['id_pengguna'])) { pindah('dashboard.php'); }

$pesan = ambil_flash();
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id_pengguna, nama_lengkap, password_hash FROM pengguna WHERE username = ?');
    $stmt->execute([$username]);
    $akun = $stmt->fetch();

    if ($akun && password_verify($password, $akun['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['id_pengguna'] = (int)$akun['id_pengguna'];
        $_SESSION['nama']        = $akun['nama_lengkap'];
        pindah('dashboard.php');
    }
    $pesan = ['teks' => 'Username atau password salah.', 'ok' => false];
}

mulai_auth('Login');
?>
      <h1>Login</h1>
      <p class="sub">Masuk untuk mengelola keuangan harianmu</p>

      <form method="post" action="login.php">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" value="<?= e($username) ?>" placeholder="Masukkan username">
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="Masukkan password">
        </div>
        <?php cetak_pesan($pesan); ?>
        <button class="btn btn-utama btn-penuh" type="submit">Masuk</button>
      </form>

      <p class="link-bawah">Belum punya akun? <a href="registrasi.php">Registrasi</a></p>
<?php akhir_auth(); ?>
