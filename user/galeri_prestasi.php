<?php

include __DIR__ . '/../admin/koneksi.php';

function resolve_image_file($filename, $category) {
  if (empty($filename)) return null;
  $dir = __DIR__ . '/../admin/img/' . $category . '/';
  if (file_exists($dir . $filename)) return $filename;
  if (!is_dir($dir)) return null;
  $entries = scandir($dir);
  foreach ($entries as $entry) {
    if ($entry !== '.' && $entry !== '..' && strtolower($entry) === strtolower($filename)) {
      return $entry;
    }
  }
  return null;
}

$per_page = 8;
$halaman = isset($_GET['p']) ? max(1, (int) $_GET['p']) : 1;
$offset  = ($halaman - 1) * $per_page;

$total       = mysqli_num_rows(mysqli_query($koneksi, "SELECT id FROM galeri WHERE kategori = 'prestasi'"));
$total_pages = max(1, (int) ceil($total / $per_page));

$q = "SELECT * FROM galeri WHERE kategori = 'prestasi' ORDER BY tanggal DESC LIMIT $per_page OFFSET $offset";
$r = mysqli_query($koneksi, $q);
?>

<section class="section" style="padding-bottom:10px">
  <div class="section-inner">
    <a href="?page=home" class="btn-back">&larr; Kembali ke Beranda</a>
    <div class="section-label">Dokumentasi</div>
    <div class="section-title">Galeri Prestasi</div>
    <p class="section-sub">Dokumentasi prestasi yang diraih peserta didik dan satuan pendidikan di Kabupaten Sumenep.</p>
  </div>
</section>

<section class="section section-alt" style="padding-top:20px">
  <div class="section-inner">
    <div class="galeri-full-grid">
      <?php if ($r && mysqli_num_rows($r) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($r)):
          $resolved_gambar = resolve_image_file($row['gambar'], 'galeri');
          $gambar_url = $resolved_gambar ? '../admin/img/galeri/' . $resolved_gambar : null;
          $gambar_path = $resolved_gambar ? __DIR__ . '/../admin/img/galeri/' . $resolved_gambar : null;
          $ada = !empty($resolved_gambar) && !empty($gambar_path) && file_exists($gambar_path);
        ?>
        <div class="galeri-full-item reveal" <?php if ($ada): ?>onclick="openLightbox('<?= htmlspecialchars($gambar_url) ?>')"<?php endif; ?>>
          <div class="galeri-full-thumb">
            <?php if ($ada): ?>
              <img src="<?= htmlspecialchars($gambar_url) ?>" alt="<?= htmlspecialchars($row['judul']) ?>">
            <?php else: ?>
              <div class="galeri-full-fallback"><i class="bi bi-image"></i></div>
            <?php endif; ?>
          </div>
          <div class="galeri-full-body">
            <div class="galeri-full-date"><i class="bi bi-calendar3"></i> <?= date('d F Y', strtotime($row['tanggal'])) ?></div>
            <h5><?= htmlspecialchars($row['judul']) ?></h5>
          </div>
        </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="karyawan-empty" style="grid-column:1/-1">Belum ada dokumentasi prestasi pada galeri ini.</div>
      <?php endif; ?>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
      <a class="page-btn <?= $halaman <= 1 ? 'disabled' : '' ?>" href="?page=galeri_prestasi&p=<?= $halaman - 1 ?>">‹ Prev</a>
      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a class="page-btn <?= $i == $halaman ? 'active' : '' ?>" href="?page=galeri_prestasi&p=<?= $i ?>"><?= $i ?></a>
      <?php endfor; ?>
      <a class="page-btn <?= $halaman >= $total_pages ? 'disabled' : '' ?>" href="?page=galeri_prestasi&p=<?= $halaman + 1 ?>">Next ›</a>
    </div>
    <?php endif; ?>
  </div>
</section>