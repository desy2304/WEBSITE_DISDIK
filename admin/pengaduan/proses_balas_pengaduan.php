<?php
session_start();
include __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pengaduan.php");
    exit;
}

$statusValid = ['diajukan', 'diproses', 'ditanggapi', 'ditutup'];

$id      = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$isi     = trim($_POST['isi_tanggapan'] ?? '');
$status  = $_POST['status'] ?? '';
$adminId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;

if ($id <= 0) {
    header("Location: pengaduan.php?notif=not_found");
    exit;
}

if (!in_array($status, $statusValid, true)) {
    $status = 'diproses';
}

$stmt = $koneksi->prepare("SELECT id FROM pengaduan WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$cek = $stmt->get_result();
if (!$cek || $cek->num_rows === 0) {
    $stmt->close();
    header("Location: pengaduan.php?notif=not_found");
    exit;
}
$stmt->close();

if ($isi !== '') {
    $stmt = $koneksi->prepare(
        "INSERT INTO tanggapan_pengaduan (pengaduan_id, admin_id, isi)
         VALUES (?, ?, ?)"
    );
    $stmt->bind_param('iis', $id, $adminId, $isi);

    if (!$stmt->execute()) {
        $stmt->close();
        header("Location: pengaduan.php?notif=gagal_simpan");
        exit;
    }
    $stmt->close();
}

$stmt = $koneksi->prepare("UPDATE pengaduan SET status = ? WHERE id = ?");
$stmt->bind_param('si', $status, $id);
$stmt->execute();
$stmt->close();

header("Location: pengaduan.php?notif=sukses_balas");
exit;
