<?php
ob_start();
session_start();

$GLOBALS['__jsonSent'] = false;

function kirimJson($data)
{
    if (ob_get_length() !== false) {
        ob_end_clean();
    }
    header('Content-Type: application/json');
    echo json_encode($data);
    $GLOBALS['__jsonSent'] = true;
    exit;
}

register_shutdown_function(function () {
    if (!$GLOBALS['__jsonSent']) {
        $leftover = '';
        if (ob_get_length() !== false) {
            $leftover = ob_get_clean();
        }
        $pesan = trim(strip_tags($leftover));
        if ($pesan === '') {
            $pesan = 'Terjadi kesalahan tak terduga di server.';
        }
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode(['success' => false, 'message' => $pesan]);
    }
});

if (!isset($_SESSION['user'])) {
    kirimJson(['success' => false, 'message' => 'Sesi login berakhir, silakan login ulang lalu coba lagi.']);
}

include __DIR__ . '/../koneksi.php';

if (empty($koneksi)) {
    kirimJson(['success' => false, 'message' => 'Koneksi database gagal. Cek pengaturan di koneksi.php.']);
}

function buatSlugKategori($string)
{
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9]+/', '-', $string);
    return trim($string, '-');
}

$nama = trim($_POST['nama'] ?? '');

if ($nama === '') {
    kirimJson(['success' => false, 'message' => 'Nama kategori wajib diisi.']);
}

if (mb_strlen($nama) > 100) {
    kirimJson(['success' => false, 'message' => 'Nama kategori maksimal 100 karakter.']);
}

$stmt = $koneksi->prepare("SELECT id FROM kategori_berita WHERE LOWER(nama) = LOWER(?) LIMIT 1");
$stmt->bind_param('s', $nama);
$stmt->execute();
$cekNama = $stmt->get_result();

if ($cekNama === false) {
    $stmt->close();
    kirimJson(['success' => false, 'message' => 'Query gagal (cek nama): ' . mysqli_error($koneksi)]);
}

if ($cekNama->num_rows > 0) {
    $stmt->close();
    kirimJson(['success' => false, 'message' => 'Kategori dengan nama tersebut sudah ada.']);
}
$stmt->close();

$slugDasar = buatSlugKategori($nama);
if ($slugDasar === '') {
    $slugDasar = 'kategori';
}
$slug   = $slugDasar;
$urutan = 1;
while (true) {
    $stmt = $koneksi->prepare("SELECT id FROM kategori_berita WHERE slug = ? LIMIT 1");
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $cek = $stmt->get_result();
    if ($cek === false) {
        $stmt->close();
        kirimJson(['success' => false, 'message' => 'Query gagal (cek slug): ' . mysqli_error($koneksi)]);
    }
    if ($cek->num_rows === 0) {
        $stmt->close();
        break;
    }
    $stmt->close();
    $urutan++;
    $slug = $slugDasar . '-' . $urutan;
}

$stmt = $koneksi->prepare("INSERT INTO kategori_berita (nama, slug) VALUES (?, ?)");
$stmt->bind_param('ss', $nama, $slug);

if ($stmt->execute()) {
    kirimJson([
        'success' => true,
        'id'      => mysqli_insert_id($koneksi),
        'nama'    => $nama,
    ]);
} else {
    kirimJson(['success' => false, 'message' => 'Gagal menyimpan kategori: ' . mysqli_error($koneksi)]);
}
