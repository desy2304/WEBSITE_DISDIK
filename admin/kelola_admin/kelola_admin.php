<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

if ($_SESSION['user']['role'] != 'superadmin') {
    header("Location: ../index.php");
    exit();
}

include __DIR__ . '/../koneksi.php';

$adminIdSaya = (int)($_SESSION['user']['id'] ?? 0);

// ==== Statistik ====
$totalAdmin = 0;
if ($r = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM admin")) {
    $totalAdmin = mysqli_fetch_assoc($r)['jml'];
}

// ==== Notifikasi ====
$notif = $_GET['notif'] ?? null;
$notifMsg = [
    'sukses_tambah' => ['type' => 'success', 'text' => 'Akun admin berhasil ditambahkan.',            'icon' => 'fa-check-circle'],
    'sukses_edit'   => ['type' => 'success', 'text' => 'Akun admin berhasil diperbarui.',              'icon' => 'fa-check-circle'],
    'sukses_hapus'  => ['type' => 'success', 'text' => 'Akun admin berhasil dihapus.',                 'icon' => 'fa-check-circle'],
    'gagal_kosong'  => ['type' => 'danger',  'text' => 'Nama, email, dan password wajib diisi.',       'icon' => 'fa-exclamation-circle'],
    'gagal_email'   => ['type' => 'danger',  'text' => 'Email sudah dipakai oleh admin lain.',          'icon' => 'fa-exclamation-circle'],
    'gagal_password'=> ['type' => 'danger',  'text' => 'Konfirmasi password tidak cocok.',               'icon' => 'fa-exclamation-circle'],
    'gagal_simpan'  => ['type' => 'danger',  'text' => 'Gagal menyimpan data admin ke database.',       'icon' => 'fa-exclamation-circle'],
    'gagal_hapus'   => ['type' => 'danger',  'text' => 'Gagal menghapus akun admin.',                  'icon' => 'fa-exclamation-circle'],
    'gagal_diri'    => ['type' => 'danger',  'text' => 'Anda tidak bisa menghapus akun Anda sendiri.',   'icon' => 'fa-exclamation-circle'],
    'gagal_terakhir'=> ['type' => 'danger',  'text' => 'Minimal harus ada satu akun admin yang tersisa.', 'icon' => 'fa-exclamation-circle'],
    'not_found'     => ['type' => 'danger',  'text' => 'Data admin tidak ditemukan.',                   'icon' => 'fa-exclamation-circle'],
];

$daftarAdmin = [];
$sqlAdmin = "SELECT id, name, email, created_at FROM admin ORDER BY name ASC";
if ($r = mysqli_query($koneksi, $sqlAdmin)) {
    while ($row = mysqli_fetch_assoc($r)) {
        $daftarAdmin[] = $row;
    }
} else {
    // Fallback jika kolom created_at belum ada di tabel admin
    $daftarAdmin = [];
    if ($r = mysqli_query($koneksi, "SELECT id, name, email FROM admin ORDER BY name ASC")) {
        while ($row = mysqli_fetch_assoc($r)) {
            $row['created_at'] = null;
            $daftarAdmin[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>SB Admin 2 - Kelola Admin</title>

    <!-- Custom fonts for this template-->
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="../css/sb-admin-2.min.css" rel="stylesheet">
    <link href="../vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">

    <style>
        :root{
            --navy: #0B1F3A;
            --navy-mid: #162F55;
            --navy-light: #1E3F70;
            --gold: #C89B3C;
            --gold-light: #E8BF6A;
            --cream: #F7F4EE;
            --white: #FFFFFF;
            --text: #1A1A2E;
            --muted: #6B7280;
            --line: #E5E1D8;
            --reveal-easing:cubic-bezier(.2,.9,.2,1);
        }

        a:not(.page-link):not(.read-more-link):not(.dataTables_wrapper .dataTables_paginate a),
        .text-primary {
            color: inherit !important;
        }

        .sidebar .nav-link,
        .sidebar .collapse-item,
        .sidebar .sidebar-brand,
        .sidebar .sidebar-heading,
        .sidebar .nav-link span {
            color: white !important;
        }

        .bg-gradient-primary,
        .btn-primary,
        .sidebar .nav-item.active .nav-link,
        .page-item.active .page-link,
        .progress-bar.bg-info {
            background-color: #162F55 !important;
            border-color: #162F55 !important;
            background-image: none !important;
        }

        .admin-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #eee0e3;
            background: #162F55;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        .admin-nama {
            font-weight: 700;
            color: #4d1e2a;
            margin-bottom: 0;
        }
        .admin-email {
            font-size: 0.8rem;
            color: #9a8a8e;
        }

        #adminModal .modal-header {
            background-color: #162F55;
            color: #fff;
            border-bottom: none;
        }
        #adminModal .modal-header .close {
            color: #fff;
            opacity: 0.85;
            text-shadow: none;
        }

        .sidebar.toggled .sidebar-brand-text {
            display: none !important;
        }
    </style>
</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

            <!-- Sidebar - Brand -->
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="../index.php">
                <div class="sidebar-brand-icon">
                    <i><img src="../img/Logo1.png" alt="" style="width: 60px; height: 60px; object-fit: contain;"></i>
                </div>
                <div class=" sidebar-brand-text d-flex flex-column" style="color: #fff !important;">
                    <div style="font-size: 0.7rem;">Dinas Pendidikan</div>
                    <div style="font-size: 0.5rem;"><i>Kabupaten Sumenep</i></div>
                </div>
            </a>

            <!-- Divider -->
            <hr class="sidebar-divider my-0">

            <!-- Nav Item - Dashboard -->
            <li class="nav-item">
                <a class="nav-link" href="../index.php">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Dashboard</span></a>
            </li>

            <!-- Nav Item - Berita -->
            <li class="nav-item">
                <a class="nav-link" href="../berita/berita.php">
                    <i class="fas fa-fw fa-newspaper"></i>
                    <span>Berita</span></a>
            </li>

            <!-- Nav Item - Pengumuman -->
            <li class="nav-item">
                <a class="nav-link" href="../pengumuman/pengumuman.php">
                    <i class="fas fa-fw fa-bullhorn"></i>
                    <span>Pengumuman</span></a>
            </li>

            <!-- Nav Item - Galeri -->
            <li class="nav-item">
                <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapseTwo"
                    aria-expanded="true" aria-controls="collapseTwo">
                    <i class="fas fa-fw fa-images"></i>
                    <span>Galeri</span>
                </a>
                <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">
                        <a class="collapse-item" href="../galeri/galeri_foto.php">Foto</a>
                        <a class="collapse-item" href="../galeri/galeri_prestasi.php">Prestasi</a>
                    </div>
                </div>
            </li>

            <!-- Nav Item - Pengaduan -->
            <li class="nav-item">
                <a class="nav-link" href="../pengaduan/pengaduan.php">
                    <i class="fas fa-fw fa-exclamation-triangle"></i>
                    <span>Pengaduan</span></a>
            </li>

            <!-- Divider -->
            <hr class="sidebar-divider">

            <!-- Heading -->
            <div class="sidebar-heading">
                Instansi
            </div>

            <!-- Nav Item - Profil -->
            <li class="nav-item">
                <a class="nav-link" href="../profil/profil.php">
                    <i class="fas fa-fw fa-user"></i>
                    <span>Profil</span></a>
            </li>

            <!-- Nav Item - Pegawai -->
            <li class="nav-item">
                <a class="nav-link" href="../pegawai/pegawai.php">
                    <i class="fas fa-fw fa-user-friends"></i>
                    <span>Pegawai</span></a>
            </li>

            <!-- Nav Item - Bidang -->
            <li class="nav-item">
                <a class="nav-link" href="../bidang/bidang.php">
                    <i class="fas fa-fw fa-building"></i>
                    <span>Bidang</span></a>
            </li>

            <!-- Nav Item - Kegiatan -->
            <li class="nav-item">
                <a class="nav-link" href="../kegiatan/kegiatan.php">
                    <i class="fas fa-fw fa-calendar-check"></i>
                    <span>Kegiatan</span></a>
            </li>

            <!-- Nav Item - Sakip -->
            <li class="nav-item">
                <a class="nav-link" href="../sakip/sakip.php">
                    <i class="fas fa-fw fa-file-contract"></i>
                    <span>SAKIP</span></a>
            </li>

            <!-- Nav Item - Kelola Admin -->
            <li class="nav-item active">
                <a class="nav-link" href="../kelola_admin/kelola_admin.php">
                    <i class="fas fa-fw fa-user-shield"></i>
                    <span>Kelola Admin</span></a>
            </li>

            <hr class="sidebar-divider d-none d-md-block">
            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>
        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                    <!-- Sidebar Toggle (Topbar) -->
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>

                    <!-- Topbar Navbar -->
                    <ul class="navbar-nav ml-auto">

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= htmlspecialchars($_SESSION['user']['name'] ?? $_SESSION['user']['nama'] ?? 'Admin') ?></span>
                                <img class="img-profile rounded-circle"
                                    src="../img/profile.webp">
                            </a>
                            <!-- Dropdown - User Information -->
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Logout
                                </a>
                            </div>
                        </li>

                    </ul>

                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <!-- Page Heading -->
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <div>
                            <h1 class="h3 mb-0 text-gray-800">Kelola Admin</h1>
                            <div class="text-muted small">Kelola akun pengguna yang dapat masuk ke panel admin ini.</div>
                        </div>
                        <a href="#" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm text-white"
                            style="color: #fff !important;" data-toggle="modal" data-target="#adminModal"
                            onclick="openAdminModal('tambah')">
                            <i class="fas fa-plus fa-sm text-white"></i>&nbsp; Tambah Admin
                        </a>
                    </div>

                    <?php if ($notif && isset($notifMsg[$notif])) : ?>
                        <div id="notifAlert" class="alert alert-<?= $notifMsg[$notif]['type'] ?> alert-dismissible fade show shadow-sm" role="alert">
                            <i class="fas <?= $notifMsg[$notif]['icon'] ?> mr-2"></i><?= htmlspecialchars($notifMsg[$notif]['text']) ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <!-- Content Row -->
                    <div class="row">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-dark text-uppercase mb-1">
                                                Total Akun Admin</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalAdmin ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-user-shield fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Table Admin -->
                    <div>
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-dark">Daftar Akun Admin</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0"
                                        data-search-label="Cari admin:"
                                        data-length-label="Tampilkan _MENU_ data"
                                        data-info-label="Menampilkan _START_ sampai _END_ dari _TOTAL_ data"
                                        data-prev-label="Previous"
                                        data-next-label="Next">
                                        <thead>
                                            <tr>
                                                <th style="width:60px"></th>
                                                <th>Nama</th>
                                                <th>Email</th>
                                                <th>Dibuat</th>
                                                <th style="width:110px">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tfoot>
                                            <tr>
                                                <th></th>
                                                <th>Nama</th>
                                                <th>Email</th>
                                                <th>Dibuat</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </tfoot>
                                        <tbody>
                                            <?php if (empty($daftarAdmin)) : ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-4">
                                                        Belum ada data admin. Klik "Tambah Admin" untuk menambahkan.
                                                    </td>
                                                </tr>
                                            <?php else : ?>
                                                <?php foreach ($daftarAdmin as $a) :
                                                    $inisial = strtoupper(substr(trim($a['name']), 0, 1) ?: '?');
                                                ?>
                                                    <tr>
                                                        <td><div class="admin-avatar"><?= htmlspecialchars($inisial) ?></div></td>
                                                        <td>
                                                            <p class="admin-nama">
                                                                <?= htmlspecialchars($a['name']) ?>
                                                                <?php if ((int)$a['id'] === $adminIdSaya) : ?>
                                                                    <span class="badge badge-info">Anda</span>
                                                                <?php endif; ?>
                                                            </p>
                                                        </td>
                                                        <td><div class="admin-email"><?= htmlspecialchars($a['email']) ?></div></td>
                                                        <td><?= !empty($a['created_at']) ? htmlspecialchars(date('d M Y', strtotime($a['created_at']))) : '-' ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-primary" title="Edit"
                                                                onclick="openAdminModal('edit', this)"
                                                                data-id="<?= (int)$a['id'] ?>"
                                                                data-nama="<?= htmlspecialchars($a['name'], ENT_QUOTES) ?>"
                                                                data-email="<?= htmlspecialchars($a['email'], ENT_QUOTES) ?>">
                                                                <i class="fas fa-pen"></i>
                                                            </button>
                                                            <?php if ((int)$a['id'] !== $adminIdSaya) : ?>
                                                                <button type="button"
                                                                    class="btn btn-sm btn-danger btn-hapus"
                                                                    data-id="<?= (int)$a['id'] ?>"
                                                                    data-judul="<?= htmlspecialchars($a['name'], ENT_QUOTES) ?>">
                                                                    Hapus
                                                                </button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Copyright &copy; Your Website 2020</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Modal Tambah/Edit Admin -->
    <div class="modal fade" id="adminModal" tabindex="-1" role="dialog" aria-labelledby="adminModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="adminModalLabel">Tambah Admin</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formAdmin" method="POST" action="proses_tambah_admin.php">
                    <input type="hidden" name="id" id="ad-id">
                    <div class="modal-body">

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold small">Nama Lengkap</label>
                                <input type="text" class="form-control" name="nama" id="ad-nama"
                                    placeholder="Contoh: Ahmad Fauzi" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold small">Email</label>
                                <input type="email" class="form-control" name="email" id="ad-email"
                                    placeholder="admin@disdik.sumenepkab.go.id" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold small">Password</label>
                                <input type="password" class="form-control" name="password" id="ad-password"
                                    placeholder="Minimal 6 karakter" autocomplete="new-password">
                                <small class="text-muted" id="ad-password-help">Kosongkan jika tidak ingin mengubah password.</small>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold small">Konfirmasi Password</label>
                                <input type="password" class="form-control" name="konfirmasi_password" id="ad-konfirmasi"
                                    placeholder="Ulangi password" autocomplete="new-password">
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit" id="ad-submit">Simpan Akun Admin</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Hapus Admin -->
    <div class="modal fade" id="modalHapus" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background:#e74a3b;">
                    <h5 class="modal-title text-white"><i class="fas fa-trash mr-2"></i>Hapus Admin</h5>
                    <button class="close text-white" type="button" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body text-center">
                    <i class="fas fa-exclamation-triangle fa-3x text-danger mb-3"></i>
                    <p>Yakin ingin menghapus akun:</p>
                    <p class="font-weight-bold" id="hapusJudul"></p>
                    <p class="text-muted small">Tindakan ini tidak bisa dibatalkan.</p>
                </div>
                <div class="modal-footer">
                    <form action="hapus_admin.php" method="POST">
                        <input type="hidden" name="id" id="hapusId">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash mr-1"></i>Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Konfirmasi Logout</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">Apakah Anda yakin ingin keluar dari sistem?</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
                    <a class="btn btn-primary" style="color: white;" href="../login/logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap core JavaScript-->
    <script src="../vendor/jquery/jquery.min.js"></script>
    <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- Custom scripts for all pages-->
    <script src="../js/sb-admin-2.min.js"></script>

    <!-- Page level plugins -->
    <script src="../vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="../vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script src="../js/demo/datatables-demo.js"></script>

    <!-- Script Tambah/Edit Admin -->
    <script>
        function openAdminModal(mode, btn) {
            var title = document.getElementById('adminModalLabel');
            var submitBtn = document.getElementById('ad-submit');
            var form = document.getElementById('formAdmin');
            var passwordHelp = document.getElementById('ad-password-help');
            var passwordInput = document.getElementById('ad-password');
            var konfirmasiInput = document.getElementById('ad-konfirmasi');

            if (mode === 'tambah') {
                title.textContent = 'Tambah Admin';
                submitBtn.textContent = 'Simpan Akun Admin';
                form.action = 'proses_tambah_admin.php';
                form.reset();
                document.getElementById('ad-id').value = '';
                passwordHelp.style.display = 'none';
                passwordInput.required = true;
                konfirmasiInput.required = true;
            } else if (mode === 'edit' && btn) {
                var d = btn.dataset;
                title.textContent = 'Edit Akun Admin';
                submitBtn.textContent = 'Perbarui Akun Admin';
                form.action = 'proses_edit_admin.php';

                document.getElementById('ad-id').value = d.id || '';
                document.getElementById('ad-nama').value = d.nama || '';
                document.getElementById('ad-email').value = d.email || '';
                passwordInput.value = '';
                konfirmasiInput.value = '';
                passwordHelp.style.display = 'block';
                passwordInput.required = false;
                konfirmasiInput.required = false;

                $('#adminModal').modal('show');
            }
        }

        (function () {
            var alertBox = document.getElementById('notifAlert');
            if (alertBox) {
                setTimeout(function () {
                    $(alertBox).alert('close');
                }, 4000);
            }
            if (window.history.replaceState && window.location.search.indexOf('notif=') !== -1) {
                var cleanUrl = window.location.pathname;
                window.history.replaceState(null, '', cleanUrl);
            }
        })();

        $(document).ready(function () {
            $('#dataTable').DataTable();
        });

        document.querySelectorAll('.btn-hapus').forEach(function(btn){
            btn.addEventListener('click', function(){
                document.getElementById('hapusId').value = this.dataset.id;
                document.getElementById('hapusJudul').textContent = this.dataset.judul;
                $('#modalHapus').modal('show');
            });
        });
    </script>
</body>

</html>
