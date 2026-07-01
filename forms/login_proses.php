<?php
session_start();
require_once 'config.php';

ob_start();

$username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_SPECIAL_CHARS);
$password = $_POST['password'] ?? '';

if (!$username || !$password) {
    $_SESSION['error'] = "Data login tidak lengkap";
    header("Location: login.php");
    ob_end_flush();
    exit;
}

try {
    // 1. Cek admin
    $stmt = $pdo->prepare("SELECT * FROM tb_admin WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data && password_verify($password, $data['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = $data;
        $_SESSION['level'] = 'admin';
        header("Location: index.php?page=dash_admin");
        ob_end_flush();
        exit;
    }

    // 2. Cek pembina
    $stmt = $pdo->prepare("SELECT * FROM tb_pembina WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data && password_verify($password, $data['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = $data;
        $_SESSION['level'] = 'pembina';
        header("Location: index.php?page=dash_pembina");
        ob_end_flush();
        exit;
    }

    // 3. Cek siswa – login dengan NIS sebagai username, dan password yang terenkripsi
    $stmt = $pdo->prepare("SELECT * FROM tb_siswa WHERE nis = :nis AND status = 'aktif'");
    $stmt->execute(['nis' => $username]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data && password_verify($password, $data['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = $data;
        $_SESSION['level'] = 'siswa';
        header("Location: index.php?page=dash_siswa");
        ob_end_flush();
        exit;
    }

    // Semua gagal
    $_SESSION['error'] = "Username atau password salah";
    header("Location: login.php");
    ob_end_flush();
    exit;

} catch (PDOException $e) {
    error_log("Error login: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan sistem. Silakan coba lagi.";
    header("Location: login.php");
    ob_end_flush();
    exit;
}
