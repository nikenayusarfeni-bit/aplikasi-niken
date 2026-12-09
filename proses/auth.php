<?php
/**
 * Authentication Processing Handler
 * Niken Store
 */

require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth_check.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

$db = getDB();

// -----------------------------------------------------------------------------
// 1. PROSES LOGIN
// -----------------------------------------------------------------------------
if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('login.php');
    }

    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Validasi keamanan CSRF token gagal. Silakan coba lagi.');
        redirect('login.php');
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $redirect_to = $_POST['redirect'] ?? '';

    if (empty($email) || empty($password)) {
        set_flash('danger', 'Email dan kata sandi wajib diisi.');
        redirect('login.php');
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Regenerate session ID untuk keamanan
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['user_nama'] = $user['nama_lengkap'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_telepon'] = $user['telepon'];
        $_SESSION['user_alamat'] = $user['alamat'];

        set_flash('success', 'Selamat datang kembali, ' . e($user['nama_lengkap']) . '!');

        if ($user['role'] === 'admin') {
            redirect('admin/index.php');
        }

        if (!empty($redirect_to) && strpos($redirect_to, 'http') === false) {
            redirect($redirect_to);
        }

        redirect('index.php');
    } else {
        set_flash('danger', 'Email atau kata sandi yang Anda masukkan salah.');
        redirect('login.php');
    }
}

// -----------------------------------------------------------------------------
// 2. PROSES REGISTER
// -----------------------------------------------------------------------------
if ($action === 'register') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('register.php');
    }

    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Validasi keamanan CSRF token gagal. Silakan coba lagi.');
        redirect('register.php');
    }

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    // Validasi form
    if (empty($nama) || empty($email) || empty($password)) {
        set_flash('danger', 'Nama lengkap, email, dan kata sandi wajib diisi.');
        redirect('register.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Format alamat email tidak valid.');
        redirect('register.php');
    }

    if (strlen($password) < 6) {
        set_flash('danger', 'Kata sandi minimal harus terdiri dari 6 karakter.');
        redirect('register.php');
    }

    if ($password !== $konfirmasi_password) {
        set_flash('danger', 'Konfirmasi kata sandi tidak cocok.');
        redirect('register.php');
    }

    // Cek apakah email sudah terdaftar
    $stmt = $db->prepare("SELECT id_user FROM users WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        set_flash('danger', 'Email sudah terdaftar. Silakan gunakan email lain atau login.');
        redirect('register.php');
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $insert = $db->prepare("
        INSERT INTO users (nama_lengkap, email, password, telepon, alamat, role, created_at)
        VALUES (:nama, :email, :pass, :telp, :alamat, 'pelanggan', NOW())
    ");
    $insert->execute([
        ':nama'   => $nama,
        ':email'  => $email,
        ':pass'   => $hashedPassword,
        ':telp'   => $telepon,
        ':alamat' => $alamat
    ]);

    $newUserId = $db->lastInsertId();

    // Otomatis login
    session_regenerate_id(true);
    $_SESSION['user_id'] = $newUserId;
    $_SESSION['user_nama'] = $nama;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_role'] = 'pelanggan';
    $_SESSION['user_telepon'] = $telepon;
    $_SESSION['user_alamat'] = $alamat;

    set_flash('success', 'Akun berhasil dibuat! Selamat berbelanja di Niken Store.');
    redirect('index.php');
}

// -----------------------------------------------------------------------------
// 3. PROSES UPDATE PROFIL
// -----------------------------------------------------------------------------
if ($action === 'update_profile') {
    require_login();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('user/profil.php');
    }

    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        set_flash('danger', 'Validasi keamanan gagal. Silakan coba lagi.');
        redirect('user/profil.php');
    }

    $user_id = $_SESSION['user_id'];
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $pass_lama = $_POST['password_lama'] ?? '';
    $pass_baru = $_POST['password_baru'] ?? '';

    if (empty($nama)) {
        set_flash('danger', 'Nama lengkap tidak boleh kosong.');
        redirect('user/profil.php');
    }

    // Update info dasar
    $update = $db->prepare("
        UPDATE users 
        SET nama_lengkap = :nama, telepon = :telp, alamat = :alamat 
        WHERE id_user = :id
    ");
    $update->execute([
        ':nama'   => $nama,
        ':telp'   => $telepon,
        ':alamat' => $alamat,
        ':id'     => $user_id
    ]);

    $_SESSION['user_nama'] = $nama;
    $_SESSION['user_telepon'] = $telepon;
    $_SESSION['user_alamat'] = $alamat;

    // Jika ingin ubah password
    if (!empty($pass_lama) && !empty($pass_baru)) {
        $stmt = $db->prepare("SELECT password FROM users WHERE id_user = :id");
        $stmt->execute([':id' => $user_id]);
        $currentPassHash = $stmt->fetchColumn();

        if (password_verify($pass_lama, $currentPassHash)) {
            if (strlen($pass_baru) >= 6) {
                $newHash = password_hash($pass_baru, PASSWORD_BCRYPT);
                $upPass = $db->prepare("UPDATE users SET password = :p WHERE id_user = :id");
                $upPass->execute([':p' => $newHash, ':id' => $user_id]);
                set_flash('success', 'Profil dan kata sandi berhasil diperbarui.');
            } else {
                set_flash('warning', 'Profil diperbarui, tetapi kata sandi baru harus minimal 6 karakter.');
            }
        } else {
            set_flash('danger', 'Profil diperbarui, tetapi kata sandi lama yang Anda masukkan salah.');
        }
    } else {
        set_flash('success', 'Informasi profil Anda berhasil diperbarui.');
    }

    redirect('user/profil.php');
}

redirect('index.php');
