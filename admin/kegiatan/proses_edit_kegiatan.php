<?php
session_start();
include __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../validasi_upload.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kegiatan.php");
    exit;
}

$id             = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$bidangId       = !empty($_POST['bidang_id']) ? (int)$_POST['bidang_id'] : 0;
$judul          = trim($_POST['judul'] ?? '');
$deskripsi      = trim($_POST['deskripsi'] ?? '');
$tanggalMulai   = trim($_POST['tanggal_mulai'] ?? '');
$tanggalSelesai = trim($_POST['tanggal_selesai'] ?? '');
$status         = ($_POST['status'] ?? 'draf') === 'terbit' ? 'terbit' : 'draf';

if ($id <= 0) {
    header("Location: kegiatan.php?notif=not_found");
    exit;
}

if ($bidangId <= 0 || $judul === '' || $tanggalMulai === '' || $tanggalSelesai === '') {
    header("Location: kegiatan.php?notif=gagal_kosong");
    exit;
}

if (strtotime($tanggalSelesai) < strtotime($tanggalMulai)) {
    header("Location: kegiatan.php?notif=gagal_tanggal");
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
$dataLama = $q->fetch_assoc();
$stmt->close();

$namaGambar = $dataLama['gambar'];
if (!empty($_FILES['gambar']['name']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    $folderUpload     = 'img/kegiatan/';
    $folderUploadPath = __DIR__ . '/../' . $folderUpload;
    if (!is_dir($folderUploadPath)) mkdir($folderUploadPath, 0755, true);

    $ekstensi      = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
    $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

    if (
        in_array($ekstensi, $ekstensiValid, true)
        && $_FILES['gambar']['size'] <= 2 * 1024 * 1024
        && mime_upload_valid($_FILES['gambar']['tmp_name'], MIME_GAMBAR_UPLOAD)
    ) {
        $namaFile = 'kegiatan_' . time() . '_' . rand(100, 999) . '.' . $ekstensi;
        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderUploadPath . $namaFile)) {
            if (!empty($dataLama['gambar']) && file_exists(__DIR__ . '/../' . $dataLama['gambar'])) {
                @unlink(__DIR__ . '/../' . $dataLama['gambar']);
            }
            $namaGambar = $folderUpload . $namaFile;
        }
    }
}

$stmt = $koneksi->prepare(
    "UPDATE kegiatan SET
        bidang_id = ?,
        judul = ?,
        deskripsi = ?,
        tanggal_mulai = ?,
        tanggal_selesai = ?,
        status = ?,
        gambar = ?
     WHERE id = ?"
);
$stmt->bind_param('issssssi', $bidangId, $judul, $deskripsi, $tanggalMulai, $tanggalSelesai, $status, $namaGambar, $id);

if ($stmt->execute()) {
    header("Location: kegiatan.php?notif=sukses_edit");
} else {
    header("Location: kegiatan.php?notif=gagal_simpan");
}
$stmt->close();
exit;
