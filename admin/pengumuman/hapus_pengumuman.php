<?php
session_start();
include __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

// Sengaja hanya menerima POST -- request GET tidak boleh menghapus data,
// supaya link tidak bisa terhapus otomatis oleh browser preload/crawler.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pengumuman.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    header("Location: pengumuman.php?notif=not_found");
    exit;
}

// Hapus file gambar fisik jika ada.
// Nama file di DB disimpan polos (tanpa folder), jadi path fisiknya harus
// digabung dengan folder img/pengumuman/ relatif ke __DIR__ (bukan cwd).
$folderUpload = __DIR__ . '/../img/pengumuman/';

$stmt = $koneksi->prepare("SELECT gambar FROM pengumuman WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$q = $stmt->get_result();
if ($q && $row = $q->fetch_assoc()) {
    $stmt->close();
    if (!empty($row['gambar']) && file_exists($folderUpload . $row['gambar'])) {
        @unlink($folderUpload . $row['gambar']);
    }
} else {
    $stmt->close();
    header("Location: pengumuman.php?notif=not_found");
    exit;
}

$stmt = $koneksi->prepare("DELETE FROM pengumuman WHERE id = ?");
$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    header("Location: pengumuman.php?notif=sukses_hapus");
} else {
    header("Location: pengumuman.php?notif=gagal_hapus");
}
$stmt->close();
exit;
