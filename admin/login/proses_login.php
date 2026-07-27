<?php
include_once '../koneksi.php';

function checkLogin($data, &$errors)
{
    global $koneksi;

    $email    = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = "Email dan password wajib diisi.";
        return;
    }

    $stmt = $koneksi->prepare("SELECT * FROM admin WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result) {
        $errors[] = "Terjadi kesalahan pada server. Coba lagi nanti.";
        $stmt->close();
        return;
    }

    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        $errors[] = "Email tidak ditemukan.";
        return;
    }

    if (!password_verify($password, $user['password'])) {
        $errors[] = "Password salah.";
        return;
    }

    $_SESSION['user'] = $user;
    header("Location: ../index.php");
    exit;
}
?>
