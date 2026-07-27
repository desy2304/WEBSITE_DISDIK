<?php
session_start();
include __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

// Hanya menerima POST -- mencegah penghapusan tidak sengaja lewat link GET/prefetch
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: sakip.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    header("Location: sakip.php?notif=not_found");
    exit;
}

$stmt = $koneksi->prepare("SELECT file FROM sakip WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if (!$q || $q->num_rows === 0) {
    $stmt->close();
    header("Location: sakip.php?notif=not_found");
    exit;
}
$row = $q->fetch_assoc();
$stmt->close();

if (!empty($row['file']) && file_exists(__DIR__ . '/../' . $row['file'])) {
    @unlink(__DIR__ . '/../' . $row['file']);
}

$stmt = $koneksi->prepare("DELETE FROM sakip WHERE id = ?");
$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    header("Location: sakip.php?notif=sukses_hapus");
} else {
    header("Location: sakip.php?notif=gagal_hapus");
}
$stmt->close();
exit;
