<?php
session_start();
include __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kelola_admin.php");
    exit;
}

$nama        = trim($_POST['nama'] ?? '');
$email       = trim($_POST['email'] ?? '');
$password    = $_POST['password'] ?? '';
$konfirmasi  = $_POST['konfirmasi_password'] ?? '';

if ($nama === '' || $email === '' || $password === '') {
    header("Location: kelola_admin.php?notif=gagal_kosong");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: kelola_admin.php?notif=gagal_kosong");
    exit;
}

if (strlen($password) < 6) {
    header("Location: kelola_admin.php?notif=gagal_kosong");
    exit;
}

if ($password !== $konfirmasi) {
    header("Location: kelola_admin.php?notif=gagal_password");
    exit;
}

// Cek email sudah dipakai atau belum
$stmt = $koneksi->prepare("SELECT id FROM admin WHERE email = ? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$cek = $stmt->get_result();
if ($cek && $cek->num_rows > 0) {
    $stmt->close();
    header("Location: kelola_admin.php?notif=gagal_email");
    exit;
}
$stmt->close();

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $koneksi->prepare("INSERT INTO admin (name, email, password) VALUES (?, ?, ?)");
$stmt->bind_param('sss', $nama, $email, $passwordHash);

if ($stmt->execute()) {
    header("Location: kelola_admin.php?notif=sukses_tambah");
} else {
    header("Location: kelola_admin.php?notif=gagal_simpan");
}
$stmt->close();
exit;
