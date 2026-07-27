<?php
session_start();
include __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../validasi_upload.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: galeri_foto.php");
    exit;
}

$id         = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$judul      = trim($_POST['judul'] ?? '');
$tanggal    = trim($_POST['tanggal'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');

if ($id <= 0) {
    header("Location: galeri_foto.php?notif=not_found");
    exit;
}

if ($judul === '' || $tanggal === '') {
    header("Location: galeri_foto.php?notif=gagal_kosong");
    exit;
}

$stmt = $koneksi->prepare("SELECT gambar FROM galeri WHERE id = ? AND kategori = 'foto' LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if (!$q || $q->num_rows === 0) {
    $stmt->close();
    header("Location: galeri_foto.php?notif=not_found");
    exit;
}
$dataLama = $q->fetch_assoc();
$stmt->close();

$namaGambar = $dataLama['gambar'];
if (!empty($_FILES['gambar']['name']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    $folderUpload     = 'img/galeri/';
    $folderUploadPath = __DIR__ . '/../' . $folderUpload;
    if (!is_dir($folderUploadPath)) {
        mkdir($folderUploadPath, 0755, true);
    }

    $ekstensi      = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
    $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

    if (
        in_array($ekstensi, $ekstensiValid, true)
        && $_FILES['gambar']['size'] <= 2 * 1024 * 1024
        && mime_upload_valid($_FILES['gambar']['tmp_name'], MIME_GAMBAR_UPLOAD)
    ) {
        $namaFile = 'galerifoto_' . time() . '_' . rand(100, 999) . '.' . $ekstensi;
        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderUploadPath . $namaFile)) {
            if (!empty($dataLama['gambar']) && file_exists(__DIR__ . '/../img/galeri/' . $dataLama['gambar'])) {
                @unlink(__DIR__ . '/../img/galeri/' . $dataLama['gambar']);
            }
            $namaGambar = $namaFile;
        }
    }
}

$stmt = $koneksi->prepare(
    "UPDATE galeri SET
        judul = ?,
        tanggal = ?,
        keterangan = ?,
        gambar = ?
     WHERE id = ? AND kategori = 'foto'"
);
$stmt->bind_param('ssssi', $judul, $tanggal, $keterangan, $namaGambar, $id);

if ($stmt->execute()) {
    header("Location: galeri_foto.php?notif=sukses_edit");
} else {
    header("Location: galeri_foto.php?notif=gagal_simpan");
}
$stmt->close();
exit;
