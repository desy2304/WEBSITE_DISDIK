<?php
session_start();
include __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: galeri_prestasi.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    header("Location: galeri_prestasi.php?notif=not_found");
    exit;
}

$stmt = $koneksi->prepare("SELECT gambar FROM galeri WHERE id = ? AND kategori = 'prestasi' LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if (!$q || $q->num_rows === 0) {
    $stmt->close();
    header("Location: galeri_prestasi.php?notif=not_found");
    exit;
}

$row = $q->fetch_assoc();
$stmt->close();
$pathGambar = __DIR__ . '/../img/galeri/' . $row['gambar'];
$stmt = $koneksi->prepare("DELETE FROM galeri WHERE id = ? AND kategori = 'prestasi'");
$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    if (is_file($pathGambar)) {
        unlink($pathGambar);
    }
    header("Location: galeri_prestasi.php?notif=sukses_hapus");
} else {
    header("Location: galeri_prestasi.php?notif=gagal_hapus");
}
$stmt->close();
exit;
