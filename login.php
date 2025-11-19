<?php
include 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            $_SESSION['loggedin'] = true;
            $_SESSION['username'] = $username;
            header("Location: index.php");
            exit;
        } else {
            $message = "Password salah!";
        }
    } else {
        $message = "Username tidak ditemukan!";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Manajemen Keuangan Nasabah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); font-family: 'Roboto', sans-serif; }
        .card { width: 400px; box-shadow: 0 8px 32px rgba(0,0,0,0.3); border: none; background: linear-gradient(135deg, #28a745, #20c997); color: white; border-radius: 15px; overflow: hidden; transform: perspective(1000px); transition: transform 0.3s ease; }
        .card:hover { transform: perspective(1000px) rotateY(5deg) scale(1.05); }
        .card-body { padding: 40px; }
        .logo { text-align: center; margin-bottom: 20px; }
        .logo i { font-size: 48px; }
        .btn-login { background: #28a745; border: none; border-radius: 8px; padding: 10px; transition: 0.3s; }
        .btn-login:hover { background: #218838; transform: translateY(-2px); }
        .form-label { color: white; font-weight: 500; }
        .form-control { border-radius: 8px; border: none; padding: 10px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1); }
        h2 { font-weight: 700; }
        .text-muted { color: rgba(255,255,255,0.8) !important; }
        footer { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1000; background: #28a745; color: white; text-align: center; padding: 10px 0; box-shadow: 0 -2px 10px rgba(0,0,0,0.1); }
    </style>
</head>
</head>
<body>
    <div class="card">
        <div class="card-body">
            <div class="logo">
                <i class="bi bi-bank"></i>
                <h4>BankApp</h4>
                <p>Manajemen Keuangan Nasabah</p>
            </div>
            <h2 class="card-title text-center">Login</h2>
            <?php if ($message): ?>
                <div class="alert alert-danger"><?php echo $message; ?></div>
            <?php endif; ?>
            <form method="POST" id="loginForm">
                <div class="mb-3">
                    <label for="username" class="form-label"><i class="bi bi-person"></i> Username</label>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Username" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label"><i class="bi bi-lock"></i> Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" class="btn btn-login btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> Login</button>
            </form>

            <script>
                const loginForm = document.getElementById('loginForm');
                const inputs = loginForm.querySelectorAll('input');

                inputs.forEach(input => {
                    input.addEventListener('keypress', function(event) {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            loginForm.dispatchEvent(new Event('submit'));
                        }
                    });
                });
            </script>
            <p class="text-center mt-3 text-muted">Default: admin / admin</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
<footer class="bg-success text-white text-center py-3" style="position: fixed; bottom: 0; width: 100%;">
    <div class="container">
        <p class="mb-0">&copy; BankApp | Developed by Ulil Ramadani | HP: 085649758881 | IG: <a href="https://instagram.com/lluluuw" target="_blank" class="text-white">@lluluuw</a></p>
        <i class="bi bi-bank me-2"></i> BankApp - Manajemen Keuangan Nasabah
    </div>
</footer>
