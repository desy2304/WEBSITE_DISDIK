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
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$pengumuman = null;
if ($id > 0) {
    $stmt = $koneksi->prepare("SELECT * FROM pengumuman WHERE id = ? AND status = 'terbit' LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $r = $stmt->get_result();
    $pengumuman = $r ? $r->fetch_assoc() : null;
    $stmt->close();
}
?>

<section class="section" style="padding-bottom:10px">
  <div class="section-inner" style="max-width:820px">
    <a href="?page=berita" class="btn-back">&larr; Kembali ke Berita &amp; Pengumuman</a>

    <?php if (!$pengumuman): ?>
      <div class="section-label">Pengumuman</div>
      <div class="section-title">Pengumuman Tidak Ditemukan</div>
      <p class="section-sub">Pengumuman yang kamu cari tidak tersedia atau belum dipublikasikan.</p>
    <?php else: ?>
      <div class="section-label">Pengumuman · <?= date('d F Y', strtotime($pengumuman['tanggal'])) ?></div>
      <div class="section-title" style="font-size:32px"><?= htmlspecialchars($pengumuman['judul']) ?></div>
    <?php endif; ?>
  </div>
</section>

<?php if ($pengumuman): ?>
<section class="section section-alt" style="padding-top:20px">
  <div class="section-inner" style="max-width:820px">

    <?php
      $resolved = resolve_image_file($pengumuman['gambar'], 'pengumuman');
      $ada = !empty($resolved) && file_exists(__DIR__ . '/../admin/img/pengumuman/' . $resolved);
    ?>
    <?php if ($ada): ?>
      <div class="reveal" style="border-radius:18px;overflow:hidden;margin-bottom:32px;box-shadow:0 10px 30px rgba(11,31,58,.08)">
        <img src="../admin/img/pengumuman/<?= htmlspecialchars($resolved) ?>" alt="<?= htmlspecialchars($pengumuman['judul']) ?>" style="width:100%;height:auto;display:block">
      </div>
    <?php endif; ?>

    <div class="tiket-card reveal article-body">
      <?= $pengumuman['isi'] ?>
    </div>

  </div>
</section>
<?php endif; ?>
