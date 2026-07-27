<?php
session_start();
include __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../validasi_upload.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pegawai.php");
    exit;
}

$nama     = trim($_POST['nama'] ?? '');
$nip      = trim($_POST['nip'] ?? '');
$jabatan  = trim($_POST['jabatan'] ?? '');
$email    = trim($_POST['email'] ?? '');
$status   = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';
$bidangId = (!empty($_POST['bidang_id']) && is_numeric($_POST['bidang_id'])) ? (int)$_POST['bidang_id'] : null;

if ($nama === '' || $jabatan === '') {
    header("Location: pegawai.php?notif=gagal_kosong");
    exit;
}

if ($nip !== '') {
    $stmt = $koneksi->prepare("SELECT id FROM pegawai WHERE nip = ? LIMIT 1");
    $stmt->bind_param('s', $nip);
    $stmt->execute();
    $cek = $stmt->get_result();
    if ($cek && $cek->num_rows > 0) {
        $stmt->close();
        header("Location: pegawai.php?notif=gagal_nip");
        exit;
    }
    $stmt->close();
}

// ==== Upload foto (opsional) ====
$namaFoto     = null;
$folderUpload = __DIR__ . '/../img/pegawai/';

if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
    if (!is_dir($folderUpload)) {
        mkdir($folderUpload, 0755, true);
    }

    $ekstensi      = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

    if (
        in_array($ekstensi, $ekstensiValid, true)
        && $_FILES['foto']['size'] <= 2 * 1024 * 1024
        && mime_upload_valid($_FILES['foto']['tmp_name'], MIME_GAMBAR_UPLOAD)
    ) {
        $namaFile = 'pegawai_' . time() . '_' . rand(100, 999) . '.' . $ekstensi;
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $folderUpload . $namaFile)) {
            $namaFoto = $namaFile;
        }
    }
}

$nipValue = $nip !== '' ? $nip : null;
$emailValue = $email !== '' ? $email : null;

$stmt = $koneksi->prepare(
    "INSERT INTO pegawai (bidang_id, nama, nip, jabatan, foto, email, status)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param('issssss', $bidangId, $nama, $nipValue, $jabatan, $namaFoto, $emailValue, $status);

if ($stmt->execute()) {
    header("Location: pegawai.php?notif=sukses_tambah");
} else {
    header("Location: pegawai.php?notif=gagal_simpan");
}
$stmt->close();
exit;
