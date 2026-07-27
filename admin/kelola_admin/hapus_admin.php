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

$id         = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$idSaya     = (int)($_SESSION['user']['id'] ?? 0);

if ($id <= 0) {
    header("Location: kelola_admin.php?notif=not_found");
    exit;
}

// Tidak boleh menghapus akun sendiri
if ($id === $idSaya) {
    header("Location: kelola_admin.php?notif=gagal_diri");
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

// Minimal harus tersisa satu akun admin
$totalAdmin = 0;
if ($r = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM admin")) {
    $totalAdmin = (int)mysqli_fetch_assoc($r)['jml'];
}
if ($totalAdmin <= 1) {
    header("Location: kelola_admin.php?notif=gagal_terakhir");
    exit;
}

$stmt = $koneksi->prepare("DELETE FROM admin WHERE id = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    header("Location: kelola_admin.php?notif=sukses_hapus");
} else {
    header("Location: kelola_admin.php?notif=gagal_hapus");
}
$stmt->close();
exit;
