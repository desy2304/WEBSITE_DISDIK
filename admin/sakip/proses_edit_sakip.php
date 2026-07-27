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

$id         = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$kategori   = $_POST['kategori'] ?? '';
$judul      = trim($_POST['judul'] ?? '');
$tahun      = trim($_POST['tahun'] ?? '');
$keterangan = trim($_POST['keterangan'] ?? '');

if ($id <= 0) {
    header("Location: sakip.php?notif=not_found");
    exit;
}

if (!in_array($kategori, $kategoriValid, true) || $judul === '' || !ctype_digit($tahun)) {
    header("Location: sakip.php?notif=gagal_kosong");
    exit;
}

// Ambil data lama
$stmt = $koneksi->prepare("SELECT file FROM sakip WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if (!$q || $q->num_rows === 0) {
    $stmt->close();
    header("Location: sakip.php?notif=not_found");
    exit;
}
$dataLama = $q->fetch_assoc();
$stmt->close();

// ==== Upload file baru (opsional, replace yang lama jika ada) ====
$namaSimpan = $dataLama['file'];
if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $folderUpload     = 'files/sakip/';
    $folderUploadPath = __DIR__ . '/../' . $folderUpload;
    if (!is_dir($folderUploadPath)) {
        mkdir($folderUploadPath, 0755, true);
    }

    $ekstensi = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

    if (
        $ekstensi === 'pdf'
        && $_FILES['file']['size'] <= 5 * 1024 * 1024
        && mime_upload_valid($_FILES['file']['tmp_name'], MIME_PDF_UPLOAD)
    ) {
        $namaFile = 'sakip_' . $kategori . '_' . time() . '_' . rand(100, 999) . '.pdf';
        if (move_uploaded_file($_FILES['file']['tmp_name'], $folderUploadPath . $namaFile)) {
            if (!empty($dataLama['file']) && file_exists(__DIR__ . '/../' . $dataLama['file'])) {
                @unlink(__DIR__ . '/../' . $dataLama['file']);
            }
            $namaSimpan = $folderUpload . $namaFile;
        }
    }
}

$tahunInt = (int)$tahun;
$stmt = $koneksi->prepare(
    "UPDATE sakip SET
        kategori = ?,
        judul = ?,
        tahun = ?,
        keterangan = ?,
        file = ?
     WHERE id = ?"
);
$stmt->bind_param('ssissi', $kategori, $judul, $tahunInt, $keterangan, $namaSimpan, $id);

if ($stmt->execute()) {
    header("Location: sakip.php?notif=sukses_edit");
} else {
    header("Location: sakip.php?notif=gagal_simpan");
}
$stmt->close();
exit;
