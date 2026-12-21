<?php
/* =========================================================
   FUNGSI.PHP - fungsi bantu yang dipakai semua halaman:
   sesi login, format tampilan, pesan, keamanan form, dan
   kerangka HTML (header + menu samping).
   ========================================================= */
session_start();
require 'koneksi.php';

const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const JENIS_VALID = ['Pemasukan', 'Pengeluaran'];

// ---------- Tampilan ----------
// Supaya teks dari pengguna tidak merusak HTML (anti XSS)
function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }

// 25000 -> "Rp 25.000"
function rupiah($angka) { return 'Rp ' . number_format((float)$angka, 0, ',', '.'); }

// "2024-06-12" -> "12/06/2024"
function tanggal_indo($t) { return date('d/m/Y', strtotime($t)); }

// "2024-06" -> "Juni 2024"
function bulan_tahun($t) {
    $p = explode('-', $t);
    return NAMA_BULAN[(int)$p[1] - 1] . ' ' . $p[0];
}

function tanggal_valid($t) {
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

// ---------- Sesi & perpindahan halaman ----------
function pindah($url) { header('Location: ' . $url); exit; }

function wajib_login() {
    if (empty($_SESSION['id_pengguna'])) { pindah('login.php'); }
}

// ---------- Pesan (merah = gagal, hijau = berhasil) ----------
function atur_flash($teks, $berhasil) { $_SESSION['flash'] = ['teks' => $teks, 'ok' => $berhasil]; }

function ambil_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function cetak_pesan($p, $tambahan = '') {
    if (!$p) { echo '<p class="pesan ' . $tambahan . '"></p>'; return; }
    echo '<p class="pesan ' . ($p['ok'] ? 'sukses' : 'gagal') . ' ' . $tambahan . '">' . e($p['teks']) . '</p>';
}

// ---------- Keamanan form (CSRF) ----------
function csrf_field() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function cek_csrf() {
    $kirim = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $kirim)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Kembali ke halaman sebelumnya lalu coba lagi.');
    }
}

// ---------- Pilihan kategori (dikelompokkan per jenis) ----------
function opsi_kategori($daftar, $terpilih, $teks_awal) {
    $html = '<option value="">' . e($teks_awal) . '</option>';
    foreach (JENIS_VALID as $jenis) {
        $isi = '';
        foreach ($daftar as $k) {
            if ($k['jenis'] !== $jenis) { continue; }
            $pilih = ((int)$terpilih === (int)$k['id_kategori']) ? ' selected' : '';
            $isi .= '<option value="' . (int)$k['id_kategori'] . '"' . $pilih . '>' . e($k['nama']) . '</option>';
        }
        if ($isi !== '') { $html .= '<optgroup label="' . $jenis . '">' . $isi . '</optgroup>'; }
    }
    return $html;
}

// ---------- Kerangka halaman ----------
function kepala_html($judul) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
       . '<title>' . e($judul) . '</title>'
       . '<link rel="icon" type="image/png" href="logo.png">'
       . '<link rel="stylesheet" href="style.css?v=4"></head>';
}

function judul_header() {
    return '<img class="logo" src="logo.png" alt="Logo aplikasi" width="52" height="52">'
         . '<div class="judul-app">Aplikasi Pencatatan Keuangan Harian<br>Mahasiswa</div>';
}

// Halaman dalam (Dashboard, Kategori, Transaksi, Laporan)
function mulai_halaman($judul, $aktif) {
    kepala_html($judul);
    echo '<body><div class="header">' . judul_header();
    echo '<form class="form-cari" method="get" action="transaksi.php">'
       . '<input class="search" type="text" name="cari" placeholder="Cari transaksi atau kategori...">'
       . '</form>';
    echo '<div class="user"><div class="avatar"></div> <span>' . e($_SESSION['nama'] ?? '') . '</span></div></div>';
    echo '<div class="layout"><div class="sidebar">';
    $menu = ['dashboard' => 'Dashboard', 'kategori' => 'Kategori', 'transaksi' => 'Transaksi', 'laporan' => 'Laporan'];
    foreach ($menu as $kunci => $nama) {
        echo '<a href="' . $kunci . '.php"' . ($kunci === $aktif ? ' class="aktif"' : '') . '>' . $nama . '</a>';
    }
    echo '<a href="logout.php">Logout</a></div><div class="konten">';
}

function akhir_halaman() { echo '</div></div></body></html>'; }

// Halaman Login & Registrasi
function mulai_auth($judul) {
    kepala_html($judul);
    echo '<body><div class="header">' . judul_header() . '</div>'
       . '<div class="halaman-auth"><div class="kotak-auth">';
}

function akhir_auth() { echo '</div></div></body></html>'; }
