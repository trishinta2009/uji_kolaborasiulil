<?php
include 'config.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

// Fungsi untuk format mata uang
function formatUang($nominal) {
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

// Get all pembayaran dengan nama nasabah
$query = "SELECT pembayaran.*, nasabah.nama FROM pembayaran JOIN nasabah ON pembayaran.nasabah_id = nasabah.id ORDER BY pembayaran.tanggal_pembayaran DESC, pembayaran.id DESC";
$result = $conn->query($query);
$payments = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
}

// Total semua pembayaran
$queryTotalPayment = "SELECT SUM(jumlah_pembayaran) AS total_pembayaran FROM pembayaran";
$resultTotal = $conn->query($queryTotalPayment);
$totalPayment = $resultTotal->fetch_assoc()['total_pembayaran'] ?: 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembayaran - Manajemen Keuangan</title>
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
        .table { border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .table th { background: linear-gradient(135deg, #28a745, #20c997); color: white; border: none; padding: 12px; }
        .table td { padding: 12px; border: none; }
        .table tbody tr:hover { background: rgba(40, 167, 69, 0.1); transition: 0.3s; }
        .btn-custom { background: #28a745; border-color: #28a745; color: white; border-radius: 6px; }
        .btn-custom:hover { background: #218838; transform: translateY(-1px); }
        footer { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1000; background: #28a745; color: white; text-align: center; padding: 10px 0; box-shadow: 0 -2px 10px rgba(0,0,0,0.1); }
        @media print { .no-print { display: none !important; } body { margin: 0; background: white; } .container-fluid { margin: 0; } .sidebar, .no-print { display: none; } footer { display: none; } }
    </style>
</head>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar no-print">
                <div class="logo">
                    <i class="bi bi-bank" style="font-size: 48px;"></i>
                    <br><strong>BankApp</strong>
                </div>
                <nav class="nav flex-column">
                    <h5 class="text-white px-3">Menu</h5>
                    <a class="nav-link" href="index.php"><i class="bi bi-house-door-fill"></i> Beranda</a>
                    <a class="nav-link" href="add.php"><i class="bi bi-person-plus-fill"></i> Tambah Nasabah</a>
                    <a class="nav-link active" href="payments.php"><i class="bi bi-receipt"></i> Riwayat Pembayaran</a>
                    <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                </nav>
            </div>
            <div class="col-md-10 content">
                <h1>Riwayat Pembayaran</h1>

                <!-- Summary Card -->
                <div class="row mb-3 no-print">
                    <div class="col-md-12">
                        <div class="card text-white" style="background: linear-gradient(135deg, #667eea, #764ba2); border: none;">
                            <div class="card-body text-center">
                                <i class="bi bi-receipt" style="font-size: 2rem;"></i>
                                <h5 class="card-title">Total Pembayaran Semua Nasabah</h5>
                                <h4><?php echo formatUang($totalPayment); ?></h4>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-3 no-print">
                    <input type="text" id="searchInput" class="form-control" style="max-width: 300px;" placeholder="Cari berdasarkan nama nasabah...">
                </div>
                <table class="table table-striped table-bordered" id="paymentsTable">
                    <thead class="bg-success text-white">
                        <tr>
                            <th class="fw-bold">ID Pembayaran</th>
                            <th class="fw-bold">Nama Nasabah</th>
                            <th class="fw-bold">Jumlah Pembayaran</th>
                            <th class="fw-bold">Tanggal Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($payments) > 0): ?>
                            <?php foreach ($payments as $row): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                    <td><?php echo formatUang($row['jumlah_pembayaran']); ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($row['tanggal_pembayaran'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">Belum ada riwayat pembayaran.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const tableRows = document.querySelectorAll('#paymentsTable tbody tr');

            searchInput.addEventListener('input', function() {
                const filter = this.value.toLowerCase();

                tableRows.forEach(row => {
                    const nameCell = row.cells[1]?.textContent.toLowerCase() || '';
                    if (nameCell.includes(filter)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });
    </script>
    <footer class="bg-success text-white text-center py-3" style="position: fixed; bottom: 0; width: 100%;">
        <div class="container">
            <p class="mb-0">&copy; BankApp | Developed by Ulil Ramadani | HP: 085649758881 | IG: <a href="https://instagram.com/lluluuw" target="_blank" class="text-white">@lluluuw</a></p>
            <i class="bi bi-bank me-2"></i> BankApp - Manajemen Keuangan Nasabah
        </div>
    </footer>
    <?php $conn->close(); ?>
</body>
</html>
