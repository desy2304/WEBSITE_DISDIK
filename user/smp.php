<?php

include __DIR__ . '/../admin/koneksi.php';

$nama_bidang = 'Bidang Pembinaan SMP';
$q_kegiatan_bidang = "SELECT k.* FROM kegiatan k
                       INNER JOIN bidang b ON k.bidang_id = b.id
                       WHERE b.nama = '$nama_bidang' AND k.status = 'terbit'
                       ORDER BY k.tanggal_mulai DESC";
$r_kegiatan_bidang = mysqli_query($koneksi, $q_kegiatan_bidang);
?>
<section class="section">
  <div class="section-inner">
    <div class="section-head">
      <div>
        <a href="?page=home" class="btn-back">&larr; Kembali ke Beranda</a>
        <div class="section-label">Bidang</div>
        <div class="section-title">SMP (Sekolah Menengah Pertama)</div>
      </div>
    </div>
    <div class="profile-summary reveal">
      <div class="profile-summary-text">
        <p>Bidang Pembinaan Sekolah Menengah Pertama bertanggung jawab atas kurikulum, kesiswaan, sarana prasarana, serta mutu pendidikan pada jenjang Sekolah Menengah Pertama (SMP) di seluruh Kabupaten Sumenep.</p>
      </div>
      <div class="profile-card-block">
        <h3>Program Utama</h3>
        <ul>
          <li>Pembinaan kurikulum dan pembelajaran SMP</li>
          <li>Pengelolaan sarana dan prasarana sekolah</li>
          <li>Pembinaan kesiswaan dan prestasi</li>
          <li>Penjaminan mutu dan akreditasi sekolah</li>
        </ul>
      </div>
    </div>

    <div class="reveal" style="margin-top:40px">
      <h3 class="kegiatan-bidang-title">Kegiatan Pada Bidang SMP</h3>
      <div class="kegiatan-bidang-table-wrap">
        <table class="kegiatan-bidang-table">
          <thead>
            <tr>
              <th>Gambar</th>
              <th>Nama Kegiatan</th>
              <th>Uraian</th>
              <th>Tgl Pelaksanaan</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($r_kegiatan_bidang && mysqli_num_rows($r_kegiatan_bidang) > 0): ?>
              <?php while ($row = mysqli_fetch_assoc($r_kegiatan_bidang)): ?>
              <?php $gambarAda = !empty($row['gambar']) && file_exists(__DIR__ . '/../admin/' . $row['gambar']); ?>
              <tr>
                 <td>
                  <?php if ($gambarAda): ?>
                    <img class="kegiatan-bidang-thumb" src="../admin/<?= htmlspecialchars($row['gambar']) ?>" alt="<?= htmlspecialchars($row['judul']) ?>">
                  <?php else: ?>
                    <div class="kegiatan-bidang-thumb kegiatan-bidang-thumb-empty"><i class="bi bi-image"></i></div>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['judul']) ?></td>
                <td><?= nl2br(htmlspecialchars($row['deskripsi'])) ?></td>
                <td>
                  <?= date('d-m-Y', strtotime($row['tanggal_mulai'])) ?>
                  <?php if (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal_mulai']): ?>
                    s/d <?= date('d-m-Y', strtotime($row['tanggal_selesai'])) ?>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="3" style="text-align:center;color:var(--muted)">Belum ada kegiatan yang dipublikasikan.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>