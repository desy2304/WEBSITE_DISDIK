<?php
session_start();
include __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../validasi_upload.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: berita.php");
    exit;
}

$id         = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$judul      = trim($_POST['judul'] ?? '');
$isi        = trim($_POST['isi'] ?? '');
$kategoriId = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : null;
$status     = ($_POST['status'] ?? 'draf') === 'terbit' ? 'terbit' : 'draf';

$tanggalInput = trim($_POST['tanggal_publish'] ?? '');
$tanggalValid = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalInput);

if ($id <= 0) {
    header("Location: berita.php?notif=not_found");
    exit;
}

if ($judul === '' || $isi === '') {
    header("Location: berita.php?notif=gagal_kosong");
    exit;
}

$stmt = $koneksi->prepare("SELECT gambar, tanggal_publish, status AS status_lama FROM berita WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if (!$q || $q->num_rows === 0) {
    $stmt->close();
    header("Location: berita.php?notif=not_found");
    exit;
}
$dataLama = $q->fetch_assoc();
$stmt->close();

$namaGambar = $dataLama['gambar'];
if (!empty($_FILES['gambar']['name']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    $folderUpload = 'img/berita/';
    $folderUploadPath = __DIR__ . '/../' . $folderUpload;
    if (!is_dir($folderUploadPath)) {
        mkdir($folderUploadPath, 0755, true);
    }
    $ekstensi = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
    $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];
    if (
        in_array($ekstensi, $ekstensiValid, true)
        && $_FILES['gambar']['size'] <= 2 * 1024 * 1024
        && mime_upload_valid($_FILES['gambar']['tmp_name'], MIME_GAMBAR_UPLOAD)
    ) {
        $namaFile = 'berita_' . time() . '_' . rand(100,999) . '.' . $ekstensi;
        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderUploadPath . $namaFile)) {
            if (!empty($dataLama['gambar'])) {
                $gambarLama = __DIR__ . '/../img/berita/' . $dataLama['gambar'];
                if (file_exists($gambarLama)) {
                    unlink($gambarLama);
                }
            }
            $namaGambar = $namaFile;
        }
    }
}

if ($tanggalValid) {
    $tanggalPublish = $tanggalInput;
} else {
    $tanggalPublish = $dataLama['tanggal_publish'];
    if ($status === 'terbit' && empty($tanggalPublish)) {
        $tanggalPublish = date('Y-m-d');
    }
}

$stmt = $koneksi->prepare(
    "UPDATE berita SET
        judul = ?,
        isi = ?,
        kategori_id = ?,
        status = ?,
        gambar = ?,
        tanggal_publish = ?
     WHERE id = ?"
);
$stmt->bind_param('ssisssi', $judul, $isi, $kategoriId, $status, $namaGambar, $tanggalPublish, $id);

if ($stmt->execute()) {
    header("Location: berita.php?notif=sukses_edit");
} else {
    header("Location: berita.php?notif=gagal_simpan");
}
$stmt->close();
exit;
