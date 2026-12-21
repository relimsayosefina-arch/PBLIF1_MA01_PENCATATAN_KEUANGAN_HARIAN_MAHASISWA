<?php
// Koneksi ke database MySQL (Laragon: user "root", password kosong).
// Kalau password MySQL Anda berbeda, ubah di sini.
$DB_HOST = 'localhost';
$DB_NAMA = 'keuangan_harian';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAMA;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Tidak bisa terhubung ke database. Pastikan MySQL di Laragon sudah menyala '
       . 'dan file keuangan_harian.sql sudah diimpor.');
}
