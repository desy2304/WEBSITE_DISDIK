<?php
session_start();
include __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../validasi_upload.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

function buatSlug($string)
{
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9]+/', '-', $string);
    return trim($string, '-');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: berita.php");
    exit;
}

$judul      = trim($_POST['judul'] ?? '');
$isi        = trim($_POST['isi'] ?? '');
$kategoriId = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : null;
$status     = ($_POST['status'] ?? 'draf') === 'terbit' ? 'terbit' : 'draf';
$adminId    = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;

$tanggalInput = trim($_POST['tanggal_publish'] ?? '');
$tanggalValid = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalInput);

if ($judul === '' || $isi === '') {
    header("Location: berita.php?notif=gagal_kosong");
    exit;
}

$slugDasar = buatSlug($judul);
if ($slugDasar === '') {
    $slugDasar = 'berita';
}
$slug   = $slugDasar;
$urutan = 1;
while (true) {
    $stmt = $koneksi->prepare("SELECT id FROM berita WHERE slug = ? LIMIT 1");
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $cek = $stmt->get_result();
    if ($cek && $cek->num_rows === 0) {
        $stmt->close();
        break;
    }
    $stmt->close();
    $urutan++;
    $slug = $slugDasar . '-' . $urutan;
}

$namaGambar = null;
if (!empty($_FILES['gambar']['name']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    $folderUpload = 'img/berita/';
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
        $namaFile = 'berita_' . time() . '_' . rand(100, 999) . '.' . $ekstensi;
        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderUploadPath . $namaFile)) {
            $namaGambar = $namaFile;
        }
    }
}

if ($tanggalValid) {
    $tanggalPublish = $tanggalInput;
} elseif ($status === 'terbit') {
    $tanggalPublish = date('Y-m-d');
} else {
    $tanggalPublish = null;
}

$stmt = $koneksi->prepare(
    "INSERT INTO berita (admin_id, kategori_id, judul, slug, isi, gambar, status, tanggal_publish)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param('iissssss', $adminId, $kategoriId, $judul, $slug, $isi, $namaGambar, $status, $tanggalPublish);

if ($stmt->execute()) {
    header("Location: berita.php?notif=sukses_tambah");
} else {
    header("Location: berita.php?notif=gagal_simpan");
}
$stmt->close();
exit;
