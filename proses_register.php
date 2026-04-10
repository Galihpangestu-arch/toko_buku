<?php
include 'config/koneksi.php';

if (isset($_POST['register'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = $_POST['password'];

    // 1. Cek apakah username sudah ada
    $cek_user = mysqli_query($conn, "SELECT username FROM users WHERE username = '$user'");
    if (mysqli_num_rows($cek_user) > 0) {
        echo "<script>alert('Username sudah digunakan, cari yang lain!'); window.history.back();</script>";
        exit;
    }

    // 2. Hash password agar aman
    $password_hashed = password_hash($pass, PASSWORD_DEFAULT);

    // 3. Masukkan ke database (Default role sebagai 'user')
    $query = "INSERT INTO users (nama_lengkap, username, email, password, role) 
              VALUES ('$nama', '$user', '$email', '$password_hashed', 'user')";

    if (mysqli_query($conn, $query)) {
        // Tampilkan pesan sukses lalu lempar ke login.php
        echo "<script>
                alert('Pendaftaran Berhasil! Silahkan login dengan akun baru Anda.');
                window.location.href = 'login.php';
              </script>";
    } else {
        // Jika gagal karena sistem
        echo "<script>
                alert('Terjadi kesalahan sistem, coba lagi nanti.');
                window.history.back();
              </script>";
    }
} else {
    // Jika akses file ini tanpa lewat tombol register
    header("Location: register.php");
    exit;
}
?>