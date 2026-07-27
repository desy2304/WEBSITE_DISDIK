<?php
session_start();
include_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../login/login.php");
    exit();
}

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah') {
    $nama  = trim($_POST['nama']  ?? '');
    $tugas = trim($_POST['tugas'] ?? '');
    $fungsi = trim($_POST['fungsi'] ?? '');

    if ($nama === '') {
        header("Location: bidang.php?notif=gagal_kosong");
        exit;
    }

    $stmt = $koneksi->prepare(
        "INSERT INTO bidang (nama, tugas, fungsi, created_at, updated_at)
         VALUES (?, ?, ?, NOW(), NOW())"
    );
    $stmt->bind_param('sss', $nama, $tugas, $fungsi);

    if ($stmt->execute()) {
        header("Location: bidang.php?notif=sukses_tambah");
    } else {
        header("Location: bidang.php?notif=gagal_simpan");
    }
    $stmt->close();
    exit;
}

if ($aksi === 'edit') {
    $id    = (int)($_POST['id'] ?? 0);
    $nama  = trim($_POST['nama']  ?? '');
    $tugas = trim($_POST['tugas'] ?? '');
    $fungsi = trim($_POST['fungsi'] ?? '');

    if ($id === 0 || $nama === '') {
        header("Location: bidang.php?notif=gagal_kosong");
        exit;
    }

    $stmt = $koneksi->prepare("UPDATE bidang SET nama = ?, tugas = ?, fungsi = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param('sssi', $nama, $tugas, $fungsi, $id);

    if ($stmt->execute()) {
        header("Location: bidang.php?notif=sukses_edit");
    } else {
        header("Location: bidang.php?notif=gagal_simpan");
    }
    $stmt->close();
    exit;
}

if ($aksi === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id === 0) {
        header("Location: bidang.php?notif=gagal_hapus");
        exit;
    }

    $stmt = $koneksi->prepare("SELECT COUNT(*) AS jml FROM pegawai WHERE bidang_id = ? AND status = 'aktif'");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $cek = $stmt->get_result();
    $jumlah = $cek ? ($cek->fetch_assoc()['jml'] ?? 0) : 0;
    $stmt->close();

    if ($jumlah > 0) {
        header("Location: bidang.php?notif=gagal_pegawai");
        exit;
    }

    $stmt = $koneksi->prepare("DELETE FROM bidang WHERE id = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        header("Location: bidang.php?notif=sukses_hapus");
    } else {
        header("Location: bidang.php?notif=gagal_hapus");
    }
    $stmt->close();
    exit;
}

header("Location: bidang.php");
exit;
