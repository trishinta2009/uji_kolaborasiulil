<?php
include 'config.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

$message = '';
$nama = null;

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id']);

// Get data for edit
$stmt = $conn->prepare("SELECT * FROM nasabah WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$nama = $result->fetch_assoc();
$stmt->close();

if (!$nama) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_post = $_POST['nama'];
    $tanggal_jatuh_tempo = $_POST['tanggal_jatuh_tempo'];
    $nominal_hutang = $_POST['nominal_hutang'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE nasabah SET nama=?, tanggal_jatuh_tempo=?, nominal_hutang=?, status=? WHERE id=?");
    $stmt->bind_param("ssisi", $nama_post, $tanggal_jatuh_tempo, $nominal_hutang, $status, $id);
    if ($stmt->execute()) {
        // Jika nominal hutang berubah, update sisa hutang = new nominal - existing payments
        $amount = (isset($nome['sisa_hutang']) && isset($nama['nominal_hutang'])
                   ? $nama['sisa_hutang'] + ($nominal_hutang - $nama['nominal_hutang'])
                   : $nominal_hutang);
        if ($amount != $nama['sisa_hutang']) {
            $stmt2 = $conn->prepare("UPDATE nasabah SET sisa_hutang=? WHERE id=?");
            $stmt2->bind_param("di", $amount, $id);
            $stmt2->execute();
            $stmt2->close();
        }
        $message = "Nasabah berhasil diupdate!";
        header("Location: index.php?message=" . urlencode($message));
        exit;
    } else {
        $message = "Error: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Nasabah - Manajemen Keuangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); margin-bottom: 80px; }
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #28a745, #20c997); padding-top: 20px; color: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .sidebar .nav-link { color: white; text-decoration: none; padding: 12px 16px; border-radius: 8px; display: flex; align-items: center; transition: all 0.3s ease; }
        .sidebar .nav-link i { margin-right: 10px; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.2); }
        .sidebar .nav-link.active { background: rgba(255,255,255,0.3); font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .sidebar h5 { color: white; border-bottom: 2px solid white; padding-bottom: 10px; margin-bottom: 20px; }
        .content { padding: 30px; background: #fff; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .logo { text-align: center; margin-bottom: 20px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .form-control { border-radius: 8px; border: 1px solid #ddd; padding: 10px; }
        .form-control:focus { border-color: #28a745; box-shadow: 0 0 8px rgba(40, 167, 69, 0.3); }
        .form-label { font-weight: 500; }
        .btn { border-radius: 8px; padding: 10px 20px; }
        footer { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1000; background: #28a745; color: white; text-align: center; padding: 10px 0; box-shadow: 0 -2px 10px rgba(0,0,0,0.1); }
    </style>
</head>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar">
                <div class="logo">
                    <i class="bi bi-bank" style="font-size: 48px;"></i>
                    <br><strong>BankApp</strong>
                </div>
                <nav class="nav flex-column">
                    <h5 class="text-white px-3">Menu</h5>
                    <a class="nav-link" href="index.php"><i class="bi bi-house-door-fill"></i> Beranda</a>
                    <a class="nav-link" href="add.php"><i class="bi bi-person-plus-fill"></i> Tambah Nasabah</a>
                    <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                </nav>
            </div>
            <div class="col-md-10 content">
                <h1>Edit Nasabah</h1>
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-success text-white text-center">
                                <h4><i class="bi bi-pencil-square"></i> Edit Nasabah</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST" class="p-3">
                                    <div class="mb-3">
                                        <label for="nama" class="form-label"><i class="bi bi-person"></i> Nama</label>
                                        <input type="text" class="form-control" id="nama" name="nama" value="<?php echo htmlspecialchars($nama['nama']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="tanggal_jatuh_tempo" class="form-label"><i class="bi bi-calendar-date"></i> Tanggal Jatuh Tempo</label>
                                        <input type="date" class="form-control" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" value="<?php echo htmlspecialchars($nama['tanggal_jatuh_tempo']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="nominal_hutang" class="form-label"><i class="bi bi-cash"></i> Nominal Hutang</label>
                                        <input type="number" class="form-control" id="nominal_hutang" name="nominal_hutang" value="<?php echo htmlspecialchars($nama['nominal_hutang']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="status" class="form-label"><i class="bi bi-check-circle"></i> Status</label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="belum" <?php echo ($nama['status'] == 'belum') ? 'selected' : ''; ?>>Belum Lunas</option>
                                            <option value="lunas" <?php echo ($nama['status'] == 'lunas') ? 'selected' : ''; ?>>Lunas</option>
                                        </select>
                                    </div>
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                        <button type="submit" class="btn btn-success me-md-2"><i class="bi bi-check2"></i> Update Nasabah</button>
                                        <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<footer class="bg-success text-white text-center py-3 mt-5" style="position: fixed; bottom: 0; width: 100%;">
    <div class="container">
        <p class="mb-0">&copy; BankApp | Developed by Ulil Ramadani | HP: 085649758881 | IG: <a href="https://instagram.com/lluluuw" target="_blank" class="text-white">@lluluuw</a></p>
        <i class="bi bi-bank me-2"></i> BankApp - Manajemen Keuangan Nasabah
    </div>
</footer>
