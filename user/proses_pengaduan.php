<?php
include __DIR__ . '/../admin/koneksi.php';
require_once __DIR__ . '/../admin/validasi_upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?page=home');
    exit;
}

$nama     = trim($_POST['nama'] ?? '');
$email    = trim($_POST['email'] ?? '');
$telepon  = trim($_POST['telepon'] ?? '');
$kategori = trim($_POST['kategori'] ?? '');
$judul    = trim($_POST['judul'] ?? '');
$isi      = trim($_POST['isi'] ?? '');

$kategori_valid = ['sarana_prasarana', 'kepegawaian', 'pelayanan', 'lainnya'];

if ($nama === '' || $judul === '' || $isi === '' || !in_array($kategori, $kategori_valid, true)) {
    header('Location: index.php?page=home&pengaduan_error=1#pengaduan');
    exit;
}

$lampiran_files = [];
if (!empty($_FILES['lampiran']['name'])) {
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
    $target_dir = 'uploads/pengaduan/';

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $names = is_array($_FILES['lampiran']['name']) ? $_FILES['lampiran']['name'] : [$_FILES['lampiran']['name']];
    $tmp_names = is_array($_FILES['lampiran']['tmp_name']) ? $_FILES['lampiran']['tmp_name'] : [$_FILES['lampiran']['tmp_name']];
    $errors = is_array($_FILES['lampiran']['error']) ? $_FILES['lampiran']['error'] : [$_FILES['lampiran']['error']];
    $sizes = is_array($_FILES['lampiran']['size']) ? $_FILES['lampiran']['size'] : [$_FILES['lampiran']['size']];

    foreach ($names as $index => $name) {
        if (count($lampiran_files) >= 5 || $name === '' || ($errors[$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (
            !in_array($ext, $allowed_ext, true)
            || ($sizes[$index] ?? 0) > 2 * 1024 * 1024
            || !mime_upload_valid($tmp_names[$index] ?? '', MIME_LAMPIRAN_PENGADUAN_UPLOAD)
        ) {
            continue;
        }

        $lampiran_name = 'lampiran_' . time() . '_' . mt_rand(1000, 9999) . '_' . ($index + 1) . '.' . $ext;
        if (move_uploaded_file($tmp_names[$index], $target_dir . $lampiran_name)) {
            $lampiran_files[] = $lampiran_name;
        }
    }
}

$lampiran = empty($lampiran_files) ? null : json_encode($lampiran_files);

function generate_no_tiket(mysqli $conn) {
    $stmt = $conn->prepare("SELECT id FROM pengaduan WHERE no_tiket = ? LIMIT 1");

    for ($i = 0; $i < 20; $i++) {
        $no_tiket = 'TK-' . random_int(100000, 999999);
        $stmt->bind_param('s', $no_tiket);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $stmt->close();
            return $no_tiket;
        }
    }

    $stmt->close();

    return 'TK-' . time();
}

$no_tiket = generate_no_tiket($koneksi);

$stmt = $koneksi->prepare(
    "INSERT INTO pengaduan (nama, email, telepon, no_tiket, kategori, judul, isi, lampiran, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'diajukan')"
);
$stmt->bind_param('ssssssss', $nama, $email, $telepon, $no_tiket, $kategori, $judul, $isi, $lampiran);
$stmt->execute();
$stmt->close();

header('Location: index.php?page=pengaduan&no_tiket=' . urlencode($no_tiket) . '&new=1');
exit;
