 <?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';

if (!isset($koneksi)) {
    die("Koneksi database gagal");
}

$error = '';

if (isset($_POST['login'])) {
    $nama = trim($_POST['nama']);
    $password = trim($_POST['password']);

    if ($nama === '' || $password === '') {
        $error = "Nama dan password wajib diisi";
    } else {
        $nama = mysqli_real_escape_string($koneksi, $nama);

        /* ==========================
           1️⃣ CEK ADMIN
        ========================== */
        $qAdmin = mysqli_query($koneksi, "SELECT * FROM admin WHERE nama='$nama' LIMIT 1");

        if (!$qAdmin) {
            die("Query Admin Error: " . mysqli_error($koneksi));
        }

        if (mysqli_num_rows($qAdmin) === 1) {
            $admin = mysqli_fetch_assoc($qAdmin);

            if (
                password_verify($password, $admin['password']) ||
                $password === $admin['password']
            ) {
                $_SESSION['user'] = [
                    'id' => $admin['id'],
                    'nama' => $admin['nama'],
                    'role' => 'admin'
                ];
                header("Location: admin/index.php");
                exit;
            }
        }

        /* ==========================
           2️⃣ CEK USER
        ========================== */
        $qUser = mysqli_query($koneksi, "SELECT * FROM users WHERE nama='$nama' LIMIT 1");

        if (!$qUser) {
            die("Query User Error: " . mysqli_error($koneksi));
        }

        if (mysqli_num_rows($qUser) === 1) {
            $user = mysqli_fetch_assoc($qUser);

            if (
                password_verify($password, $user['password']) ||
                $password === $user['password']
            ) {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'nama' => $user['nama'],
                    'email' => $user['email'] ?? '',
                    'role' => $user['role'] ?? 'user'
                ];
                header("Location: index.php");
                exit;
            }
        }

        $error = "Nama atau password salah";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | BookStore</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ========== NAVBAR ========== */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            padding: 0 8%;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: #2c3e50;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
        }

        .logo span {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .nav-links {
            display: flex;
            gap: 0.5rem;
        }

        .nav-link {
            text-decoration: none;
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
            color: #4a5568;
        }

        .nav-link:hover {
            background: #f1f5f9;
        }

        .nav-link.active {
            background: #2c3e50;
            color: white;
        }

        /* ========== LOGIN CARD ========== */
        .login-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.5rem;
        }

        .login-card {
            background: white;
            border-radius: 24px;
            padding: 2.5rem;
            max-width: 420px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
        }

        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .login-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            color: #1a252f;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: #64748b;
            font-size: 0.95rem;
        }

        /* Alert Error */
        .alert-error {
            background: #fff5f5;
            color: #e53e3e;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #fed7d7;
        }

        /* Form Controls */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.6rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
        }

        .input-group {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1rem;
            transition: color 0.3s;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2c3e50;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(44, 62, 80, 0.05);
        }

        .form-group input:focus + .input-icon {
            color: #2c3e50;
        }

        /* Password Toggle */
        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #94a3b8;
            background: none;
            border: none;
            padding: 5px;
            font-size: 1rem;
            transition: color 0.2s;
        }

        .password-toggle:hover {
            color: #2c3e50;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
        }

        .btn-login:hover {
            background: #1a252f;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .register-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #f1f5f9;
            font-size: 0.9rem;
            color: #64748b;
        }

        .register-link a {
            color: #2c3e50;
            text-decoration: none;
            font-weight: 700;
        }

        .footer {
            padding: 1.5rem;
            text-align: center;
            color: #94a3b8;
            font-size: 0.85rem;
        }

        @media (max-width: 480px) {
            .login-card { padding: 1.5rem; }
            .navbar { padding: 0 5%; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="logo">
        <div class="logo-icon"><i class="fa-solid fa-book-open"></i></div>
        <span>BookStore</span>
    </a>
    <div class="nav-links">
        <a href="login.php" class="nav-link active">Masuk</a>
        <a href="register.php" class="nav-link">Daftar</a>
    </div>
</nav>

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <h1>Welcome back</h1>
            <p>Silahkan masuk ke akun Anda</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <div class="input-group">
                    <i class="fa-regular fa-user input-icon"></i>
                    <input type="text" name="nama" placeholder="Masukkan nama Anda" required>
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-group">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                    <button type="button" class="password-toggle" id="togglePassword">
                        <i class="fa-regular fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">
                Sign in <i class="fa-solid fa-arrow-right-to-bracket" style="margin-left: 8px;"></i>
            </button>
        </form>

        <div class="register-link">
            Belum punya akun? <a href="register.php">Buat akun sekarang</a>
        </div>
    </div>
</div>

<footer class="footer">
    <p>© <?= date('Y'); ?> BookStore — Temukan buku favoritmu</p>
</footer>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function() {
        // Toggle tipe input
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        // Toggle class icon Font Awesome
        if (type === 'password') {
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        } else {
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        }
    });
</script>

</body>
</html>