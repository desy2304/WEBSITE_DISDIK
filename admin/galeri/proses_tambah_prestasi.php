<?php
session_start();
include __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../validasi_upload.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: galeri_prestasi.php");
    exit;
}

$judul      = trim($_POST['judul'] ?? '');
$tanggal    = trim($_POST['tanggal'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');
$adminId    = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;

$kategori = 'prestasi';

if ($judul === '' || $tanggal === '' || empty($_FILES['gambar']['name'])) {
    header("Location: galeri_prestasi.php?notif=gagal_kosong");
    exit;
}

$folderUpload     = 'img/galeri/';
$folderUploadPath = __DIR__ . '/../' . $folderUpload;
if (!is_dir($folderUploadPath)) {
    mkdir($folderUploadPath, 0755, true);
}

$ekstensi      = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
$ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

if (
    $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
    || !in_array($ekstensi, $ekstensiValid, true)
    || $_FILES['gambar']['size'] > 2 * 1024 * 1024
    || !mime_upload_valid($_FILES['gambar']['tmp_name'], MIME_GAMBAR_UPLOAD)
) {
    header("Location: galeri_prestasi.php?notif=gagal_kosong");
    exit;
}

$namaFile = 'prestasifoto_' . time() . '_' . rand(100, 999) . '.' . $ekstensi;

if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderUploadPath . $namaFile)) {
    $namaGambar = $namaFile; 
} else {
    header("Location: galeri_prestasi.php?notif=gagal_simpan");
    exit;
}

$stmt = $koneksi->prepare(
    "INSERT INTO galeri (admin_id, judul, kategori, gambar, keterangan, tanggal)
     VALUES (?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param('isssss', $adminId, $judul, $kategori, $namaGambar, $keterangan, $tanggal);

if ($stmt->execute()) {
    header("Location: galeri_prestasi.php?notif=sukses_tambah");
} else {
    @unlink($folderUploadPath . $namaFile);
    header("Location: galeri_prestasi.php?notif=gagal_simpan");
}
$stmt->close();
exit;
