<?php
include __DIR__ . '/../admin/koneksi.php';
require __DIR__ . '/../admin/vendor_fpdf/fpdf.php';

$no_tiket = isset($_GET['no_tiket']) ? trim($_GET['no_tiket']) : '';

if ($no_tiket === '') {
    http_response_code(400);
    die('Nomor tiket wajib diisi.');
}

$stmt = $koneksi->prepare(
    "SELECT no_tiket, nama, email, telepon, kategori, judul, isi, lampiran, status, created_at
     FROM pengaduan
     WHERE no_tiket = ?
     LIMIT 1"
);
$stmt->bind_param('s', $no_tiket);
$stmt->execute();
$tiket = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tiket) {
    http_response_code(404);
    die('Tiket tidak ditemukan.');
}

$kategori_label = [
    'sarana_prasarana' => 'Sarana & Prasarana',
    'kepegawaian'      => 'Kepegawaian',
    'pelayanan'        => 'Pelayanan',
    'lainnya'          => 'Lainnya',
];

$status_label = [
    'diajukan'   => 'Diajukan',
    'diproses'   => 'Diproses',
    'ditanggapi' => 'Ditanggapi',
    'ditutup'    => 'Selesai',
];

function pdf_text($text)
{
    $text = (string) $text;
    $converted = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $text);

    return $converted !== false ? $converted : $text;
}

function lampiran_list($nilai)
{
    $nilai = trim((string) $nilai);
    if ($nilai === '') {
        return [];
    }

    $decoded = json_decode($nilai, true);
    $items = is_array($decoded) ? $decoded : [$nilai];
    $files = [];

    foreach ($items as $item) {
        $item = str_replace('\\', '/', ltrim((string) $item, '/'));
        $file = basename($item);
        if ($file !== '' && $file !== '.' && $file !== '..') {
            $files[] = $file;
        }
    }

    return $files;
}

class BuktiTiketPDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 13);
        $this->Cell(0, 6, pdf_text('DINAS PENDIDIKAN KABUPATEN SUMENEP'), 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, pdf_text('Bukti Pengaduan Masyarakat'), 0, 1, 'C');
        $this->Ln(2);
        $this->SetDrawColor(22, 47, 85);
        $this->SetLineWidth(0.6);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(6);
    }

    function Footer()
    {
        $this->SetY(-16);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 10, pdf_text('Simpan bukti ini untuk mengecek status pengaduan. Dicetak pada ' . date('d-m-Y H:i') . ' WIB'), 0, 0, 'C');
    }

    function row($label, $value)
    {
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(38, 7, pdf_text($label), 0, 0);
        $this->Cell(4, 7, ':', 0, 0);
        $this->SetFont('Arial', '', 10);
        $this->MultiCell(0, 7, pdf_text($value));
    }

    function sectionTitle($text)
    {
        $this->Ln(3);
        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(240, 244, 250);
        $this->Cell(0, 8, '  ' . pdf_text($text), 0, 1, 'L', true);
        $this->Ln(1);
    }
}

$pdf = new BuktiTiketPDF();
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 18);
$pdf->SetTextColor(22, 47, 85);
$pdf->Cell(0, 10, pdf_text($tiket['no_tiket']), 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(0, 6, pdf_text('Gunakan nomor tiket ini untuk mengecek status pengaduan.'), 0, 1, 'C');
$pdf->Ln(6);
$pdf->SetTextColor(0, 0, 0);

$pdf->sectionTitle('Data Tiket');
$pdf->row('No. Tiket', $tiket['no_tiket']);
$pdf->row('Nama', $tiket['nama']);
$pdf->row('Email', $tiket['email'] ?: '-');
$pdf->row('Telepon', $tiket['telepon'] ?: '-');
$pdf->row('Kategori', $kategori_label[$tiket['kategori']] ?? $tiket['kategori']);
$pdf->row('Status', $status_label[$tiket['status']] ?? $tiket['status']);
$pdf->row('Tanggal', date('d-m-Y H:i', strtotime($tiket['created_at'])) . ' WIB');

$pdf->sectionTitle('Isi Pengaduan');
$pdf->SetFont('Arial', 'B', 10);
$pdf->MultiCell(0, 7, pdf_text($tiket['judul']));
$pdf->SetFont('Arial', '', 10);
$pdf->MultiCell(0, 6, pdf_text($tiket['isi']));

$lampiran_files = lampiran_list($tiket['lampiran'] ?? '');
if (!empty($lampiran_files)) {
    $pdf->sectionTitle('Lampiran');
    $pdf->SetFont('Arial', '', 10);
    foreach ($lampiran_files as $index => $lampiran_file) {
        $pdf->Cell(0, 6, pdf_text(($index + 1) . '. ' . $lampiran_file), 0, 1);
    }
}

$pdf->Ln(5);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(80, 80, 80);
$pdf->MultiCell(0, 5.5, pdf_text('Bukti ini dibuat otomatis oleh sistem. Untuk melihat perkembangan terbaru, buka halaman Pengaduan lalu masukkan nomor tiket di atas.'));

$nama_file = 'bukti_tiket_' . preg_replace('/[^A-Za-z0-9_-]/', '', $tiket['no_tiket']) . '.pdf';
$pdf->Output('D', $nama_file);
exit;
