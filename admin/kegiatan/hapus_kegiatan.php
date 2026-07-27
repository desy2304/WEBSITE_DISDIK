<?php
session_start();
include __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kegiatan.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    header("Location: kegiatan.php?notif=not_found");
    exit;
}

$stmt = $koneksi->prepare("SELECT gambar FROM kegiatan WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if (!$q || $q->num_rows === 0) {
    $stmt->close();
    header("Location: kegiatan.php?notif=not_found");
    exit;
}
$row = $q->fetch_assoc();
$stmt->close();

if (!empty($row['gambar']) && file_exists(__DIR__ . '/../' . $row['gambar'])) {
    @unlink(__DIR__ . '/../' . $row['gambar']);
}

$stmt = $koneksi->prepare("DELETE FROM kegiatan WHERE id = ?");
$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    header("Location: kegiatan.php?notif=sukses_hapus");
} else {
    header("Location: kegiatan.php?notif=gagal_hapus");
}
$stmt->close();
exit;
