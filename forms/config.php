<?php
$host = 'localhost'; // Ganti dengan host database Anda
$dbname = 'presensi_ekstra';   // Nama database sudah diganti ke 'kasir'
$username = 'root';  // Username database Anda
$password = '';      // Password database Anda jika ada

try {
    // Membuat koneksi dengan PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);

    // Set mode error PDO ke exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    echo "Koneksi gagal: " . $e->getMessage();
}
?>
