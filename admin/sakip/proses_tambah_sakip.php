<?php
session_start();
include __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../validasi_upload.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: sakip.php");
    exit;
}

$kategoriValid = ['renstra_pk', 'lkjip', 'iku'];

$kategori   = $_POST['kategori'] ?? '';
$judul      = trim($_POST['judul'] ?? '');
$tahun      = trim($_POST['tahun'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');
$adminId    = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;

if (
    !in_array($kategori, $kategoriValid, true)
    || $judul === ''
    || !ctype_digit($tahun)
    || empty($_FILES['file']['name'])
) {
    header("Location: sakip.php?notif=gagal_kosong");
    exit;
}

// ==== Upload file PDF (wajib) ====
$folderUpload     = 'files/sakip/';
$folderUploadPath = __DIR__ . '/../' . $folderUpload;
if (!is_dir($folderUploadPath)) {
    mkdir($folderUploadPath, 0755, true);
}

$ekstensi = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

if (
    $_FILES['file']['error'] !== UPLOAD_ERR_OK
    || $ekstensi !== 'pdf'
    || $_FILES['file']['size'] > 5 * 1024 * 1024
    || !mime_upload_valid($_FILES['file']['tmp_name'], MIME_PDF_UPLOAD)
) {
    header("Location: sakip.php?notif=gagal_kosong");
    exit;
}

$namaFile = 'sakip_' . $kategori . '_' . time() . '_' . rand(100, 999) . '.pdf';
$namaSimpan = null;
if (move_uploaded_file($_FILES['file']['tmp_name'], $folderUploadPath . $namaFile)) {
    $namaSimpan = $folderUpload . $namaFile;
} else {
    header("Location: sakip.php?notif=gagal_simpan");
    exit;
}

$tahunInt = (int)$tahun;
$stmt = $koneksi->prepare(
    "INSERT INTO sakip (admin_id, kategori, judul, tahun, file, keterangan)
     VALUES (?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param('ississ', $adminId, $kategori, $judul, $tahunInt, $namaSimpan, $keterangan);

if ($stmt->execute()) {
    header("Location: sakip.php?notif=sukses_tambah");
} else {
    @unlink($folderUploadPath . $namaFile);
    header("Location: sakip.php?notif=gagal_simpan");
}
$stmt->close();
exit;
