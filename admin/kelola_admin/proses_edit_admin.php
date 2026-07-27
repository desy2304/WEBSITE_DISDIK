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

$id          = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$nama        = trim($_POST['nama'] ?? '');
$email       = trim($_POST['email'] ?? '');
$password    = $_POST['password'] ?? '';
$konfirmasi  = $_POST['konfirmasi_password'] ?? '';

if ($id <= 0) {
    header("Location: kelola_admin.php?notif=not_found");
    exit;
}

if ($nama === '' || $email === '') {
    header("Location: kelola_admin.php?notif=gagal_kosong");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: kelola_admin.php?notif=gagal_kosong");
    exit;
}

// Pastikan data ada
$stmt = $koneksi->prepare("SELECT id FROM admin WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if (!$q || $q->num_rows === 0) {
    $stmt->close();
    header("Location: kelola_admin.php?notif=not_found");
    exit;
}
$stmt->close();

// Cek email tidak dipakai admin lain
$stmt = $koneksi->prepare("SELECT id FROM admin WHERE email = ? AND id != ? LIMIT 1");
$stmt->bind_param('si', $email, $id);
$stmt->execute();
$cek = $stmt->get_result();
if ($cek && $cek->num_rows > 0) {
    $stmt->close();
    header("Location: kelola_admin.php?notif=gagal_email");
    exit;
}
$stmt->close();

// Password bersifat opsional saat edit: hanya diganti jika diisi
if ($password !== '') {
    if (strlen($password) < 6) {
        header("Location: kelola_admin.php?notif=gagal_kosong");
        exit;
    }
    if ($password !== $konfirmasi) {
        header("Location: kelola_admin.php?notif=gagal_password");
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $koneksi->prepare("UPDATE admin SET name = ?, email = ?, password = ? WHERE id = ?");
    $stmt->bind_param('sssi', $nama, $email, $passwordHash, $id);
} else {
    $stmt = $koneksi->prepare("UPDATE admin SET name = ?, email = ? WHERE id = ?");
    $stmt->bind_param('ssi', $nama, $email, $id);
}

if ($stmt->execute()) {
    // Sinkronkan sesi jika admin sedang mengedit akunnya sendiri
    if ((int)($_SESSION['user']['id'] ?? 0) === $id) {
        $_SESSION['user']['name']  = $nama;
        $_SESSION['user']['email'] = $email;
    }
    header("Location: kelola_admin.php?notif=sukses_edit");
} else {
    header("Location: kelola_admin.php?notif=gagal_simpan");
}
$stmt->close();
exit;
