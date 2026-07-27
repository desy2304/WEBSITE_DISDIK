<?php

include __DIR__ . '/../admin/koneksi.php';

$kategori_label = [
    'renstra_pk' => 'Renstra & Perjanjian Kinerja',
    'lkjip'      => 'LKjIP',
    'iku'        => 'IKU',
];

function url_path($path)
{
    return implode('/', array_map('rawurlencode', explode('/', str_replace('\\', '/', $path))));
}

function resolve_sakip_file($file)
{
    $file = str_replace('\\', '/', ltrim(trim((string) $file), '/'));
    while (strpos($file, '../') === 0) {
        $file = substr($file, 3);
    }

    if ($file === '') {
        return null;
    }

    $candidates = [
        [
            'path' => __DIR__ . '/../admin/' . $file,
            'url'  => '../admin/' . url_path($file),
        ],
        [
            'path' => dirname(__DIR__) . '/' . $file,
            'url'  => '../' . url_path($file),
        ],
        [
            'path' => __DIR__ . '/' . $file,
            'url'  => url_path($file),
        ],
        [
            'path' => __DIR__ . '/../admin/files/sakip/' . basename($file),
            'url'  => '../admin/files/sakip/' . rawurlencode(basename($file)),
        ],
        [
            'path' => __DIR__ . '/uploads/sakip/' . basename($file),
            'url'  => 'uploads/sakip/' . rawurlencode(basename($file)),
        ],
    ];

    foreach ($candidates as $candidate) {
        if (file_exists($candidate['path'])) {
            return $candidate['url'];
        }
    }

    return null;
}

$filter = isset($_GET['kategori']) && array_key_exists($_GET['kategori'], $kategori_label) ? $_GET['kategori'] : '';

$q = "SELECT * FROM sakip ORDER BY tahun DESC, judul ASC";
$r = mysqli_query($koneksi, $q);

$dokumen_per_kategori = [
    'renstra_pk' => [],
    'lkjip'      => [],
    'iku'        => [],
];
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $dokumen_per_kategori[$row['kategori']][] = $row;
    }
}

$kategori_tampil = $filter !== '' ? [$filter => $kategori_label[$filter]] : $kategori_label;
?>

<section class="section" style="padding-bottom:10px">
  <div class="section-inner">
    <a href="?page=home" class="btn-back">&larr; Kembali ke Beranda</a>
    <div class="section-label">Akuntabilitas Kinerja</div>
    <div class="section-title">Sakip</div>
    <p class="section-sub">Sistem Akuntabilitas Kinerja Instansi Pemerintah (SAKIP) merupakan rangkaian sistematik dari perencanaan, pengukuran, pelaporan, dan evaluasi kinerja instansi pemerintah.</p>
  </div>
</section>

<section class="section section-alt" style="padding-top:20px">
  <div class="section-inner">

    <div class="bidang-filter">
      <a href="?page=layanan_sakip" class="bidang-filter-btn <?= $filter === '' ? 'active' : '' ?>">Semua Kategori</a>
      <?php foreach ($kategori_label as $kode => $label): ?>
        <a href="?page=layanan_sakip&kategori=<?= urlencode($kode) ?>" class="bidang-filter-btn <?= $filter === $kode ? 'active' : '' ?>">
          <?= htmlspecialchars($label) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php foreach ($kategori_tampil as $kode => $label): ?>
      <div style="margin-bottom:40px">
        <div class="section-label" style="margin-bottom:16px"><?= htmlspecialchars($label) ?></div>

        <div class="dokumen-list">
          <?php if (count($dokumen_per_kategori[$kode]) > 0): ?>
            <?php foreach ($dokumen_per_kategori[$kode] as $d):
              $path = resolve_sakip_file($d['file']);
              $ada = $path !== null;
            ?>
            <div class="dokumen-item reveal">
              <div class="dokumen-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
              <div class="dokumen-info">
                <h5><?= htmlspecialchars($d['judul']) ?></h5>
                <span>
                  Tahun <?= htmlspecialchars($d['tahun']) ?>
                  <?php if (!empty($d['keterangan'])): ?> · <?= htmlspecialchars($d['keterangan']) ?><?php endif; ?>
                </span>
              </div>
              <?php if ($ada): ?>
                <div class="dokumen-actions">
                  <a href="<?= htmlspecialchars($path) ?>" target="_blank" class="dokumen-btn dokumen-btn-outline">Lihat</a>
                  <a href="<?= htmlspecialchars($path) ?>" class="dokumen-btn" download>Unduh</a>
                </div>
              <?php else: ?>
                <span class="dokumen-btn" style="background:var(--muted);cursor:not-allowed">Belum Tersedia</span>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="karyawan-empty">Belum ada dokumen pada kategori ini.</div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>

  </div>
</section>
