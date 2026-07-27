<?php

include __DIR__ . '/../admin/koneksi.php';

function resolve_image_file($filename, $category)
{
    if (empty($filename)) return null;

    $dir = __DIR__ . '/../admin/img/' . $category . '/';

    if (file_exists($dir . $filename)) {
        return $filename;
    }

    if (!is_dir($dir)) {
        return null;
    }

    foreach (scandir($dir) as $entry) {
        if ($entry !== '.' && $entry !== '..' && strtolower($entry) === strtolower($filename)) {
            return $entry;
        }
    }

    return null;
}

// Ambil slug dari URL
$slug = $_GET['slug'] ?? '';

$berita = null;

if (!empty($slug)) {

    $stmt = $koneksi->prepare("
        SELECT *
        FROM berita
        WHERE slug = ?
        AND status = 'terbit'
        LIMIT 1
    ");

    $stmt->bind_param("s", $slug);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $berita = $result->fetch_assoc();
    }

    $stmt->close();
}

?>

<section class="section" style="padding-bottom:10px">
    <div class="section-inner" style="max-width:820px">

        <a href="?page=berita" class="btn-back">
            &larr; Kembali ke Berita
        </a>

        <?php if (!$berita): ?>

            <div class="section-label">
                Berita
            </div>

            <div class="section-title">
                Berita Tidak Ditemukan
            </div>

            <p class="section-sub">
                Berita yang kamu cari tidak tersedia atau belum dipublikasikan.
            </p>

        <?php else: ?>

            <div class="section-label">
                Berita · <?= date('d F Y', strtotime($berita['tanggal_publish'])) ?>
            </div>

            <div class="section-title" style="font-size:32px">
                <?= htmlspecialchars($berita['judul']) ?>
            </div>

        <?php endif; ?>

    </div>
</section>

<?php if ($berita): ?>

<section class="section section-alt" style="padding-top:20px">

    <div class="section-inner" style="max-width:820px">

        <?php
        $resolved = resolve_image_file($berita['gambar'], 'berita');
        $ada = !empty($resolved) && file_exists(__DIR__ . '/../admin/img/berita/' . $resolved);
        ?>

        <?php if ($ada): ?>

            <div class="reveal" style="border-radius:18px;overflow:hidden;margin-bottom:32px;box-shadow:0 10px 30px rgba(11,31,58,.08)">
                <img
                    src="../admin/img/berita/<?= htmlspecialchars($resolved) ?>"
                    alt="<?= htmlspecialchars($berita['judul']) ?>"
                    style="width:100%;height:auto;display:block">
            </div>

        <?php endif; ?>

        <div class="tiket-card reveal article-body">
            <?= $berita['isi'] ?>
        </div>

    </div>

</section>

<?php endif; ?>