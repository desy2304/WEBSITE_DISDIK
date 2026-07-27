<?php
session_start();
include __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../validasi_upload.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

function buatSlugPengumuman($string)
{
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9]+/', '-', $string);
    return trim($string, '-');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pengumuman.php");
    exit;
}

$judul   = trim($_POST['judul'] ?? '');
$isi     = trim($_POST['isi'] ?? '');
$tanggal = trim($_POST['tanggal'] ?? '');
$status = ($_POST['status'] ?? 'draf') === 'terbit' ? 'terbit' : 'draf';
$adminId = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;

if ($judul === '' || $isi === '' || $tanggal === '') {
    header("Location: pengumuman.php?notif=gagal_kosong");
    exit;
}

// ==== Generate slug unik ====
$slugDasar = buatSlugPengumuman($judul);
if ($slugDasar === '') {
    $slugDasar = 'pengumuman';
}
$slug   = $slugDasar;
$urutan = 1;
while (true) {
    $stmt = $koneksi->prepare("SELECT id FROM pengumuman WHERE slug = ? LIMIT 1");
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

// ==== Upload gambar (opsional) ====
// Folder fisik: <project_root>/img/pengumuman/  (script ini ada di subfolder /pengumuman/,
// jadi path fisik harus relatif ke __DIR__, bukan ke direktori kerja saat request)
$namaGambar   = null; // yang disimpan ke DB HANYA nama file polos, tanpa folder (samakan dengan cara pengumuman.php menampilkannya)
$folderUpload = __DIR__ . '/../img/pengumuman/';

if (!empty($_FILES['gambar']['name']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    if (!is_dir($folderUpload)) {
        mkdir($folderUpload, 0755, true);
    }

    $ekstensi      = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
    $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

    if (
        in_array($ekstensi, $ekstensiValid, true)
        && $_FILES['gambar']['size'] <= 2 * 1024 * 1024
        && mime_upload_valid($_FILES['gambar']['tmp_name'], MIME_GAMBAR_UPLOAD)
    ) {
        $namaFile = 'pengumuman_' . time() . '_' . rand(100, 999) . '.' . $ekstensi;
        if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderUpload . $namaFile)) {
            $namaGambar = $namaFile;
        }
    }
}

$stmt = $koneksi->prepare(
    "INSERT INTO pengumuman (admin_id, judul, slug, isi, gambar, tanggal, status)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param('issssss', $adminId, $judul, $slug, $isi, $namaGambar, $tanggal, $status);

if ($stmt->execute()) {
    header("Location: pengumuman.php?notif=sukses_tambah");
} else {
    header("Location: pengumuman.php?notif=gagal_simpan");
}
$stmt->close();
exit;
