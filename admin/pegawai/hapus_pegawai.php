<?php
session_start();
include __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pegawai.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    header("Location: pegawai.php?notif=not_found");
    exit;
}

$folderUpload = __DIR__ . '/../img/pegawai/';

$stmt = $koneksi->prepare("SELECT foto FROM pegawai WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if ($q && $row = $q->fetch_assoc()) {
    $stmt->close();
    if (!empty($row['foto']) && file_exists($folderUpload . $row['foto'])) {
        @unlink($folderUpload . $row['foto']);
    }
} else {
    $stmt->close();
    header("Location: pegawai.php?notif=not_found");
    exit;
}

$stmt = $koneksi->prepare("DELETE FROM pegawai WHERE id = ?");
$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    header("Location: pegawai.php?notif=sukses_hapus");
} else {
    header("Location: pegawai.php?notif=gagal_hapus");
}
$stmt->close();
exit;
