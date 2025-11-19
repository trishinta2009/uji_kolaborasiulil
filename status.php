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

// Get summary status pembayaran per nasabah
$queryStatus = "
    SELECT 
        nasabah.*,
        SUM(pembayaran.jumlah_pembayaran) AS total_bayar,
        (nasabah.nominal_hutang - COALESCE(SUM(pembayaran.jumlah_pembayaran), 0)) AS sisa_hutang_current
    FROM nasabah
    LEFT JOIN pembayaran ON nasabah.id = pembayaran.nasabah_id
    GROUP BY nasabah.id
    ORDER BY nasabah.nama ASC
";
$resultStatus = $conn->query($queryStatus);
$statusList = [];
if ($resultStatus && $resultStatus->num_rows > 0) {
    while ($row = $resultStatus->fetch_assoc()) {
        $row['sisa_hutang'] = $row['sisa_hutang_current'] ?: ($row['nominal_hutang'] - ($row['total_bayar'] ?: 0));
        $row['status_calc'] = $row['sisa_hutang'] <= 0 ? 'lunas' : 'belum';
        $statusList[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pembayaran - Manajemen Keuangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); margin-bottom: 80px; }
        .sidebar { min-height: 100vh; background: linear-gradient(135deg, #28a745, #20c997); padding-top: 20px; color: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .sidebar .nav-link { color: white; text-decoration: none; padding: 12px 16px; border-radius: 8px; display: flex; align-items: center; transition: all 0.3s ease; }
        .sidebar .nav-link i { margin-right: 8px; }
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
                    <a class="nav-link active" href="status.php"><i class="bi bi-activity"></i> Status Pembayaran</a>
                    <a class="nav-link" href="payments.php"><i class="bi bi-receipt"></i> Riwayat Pembayaran</a>
                    <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                </nav>
            </div>
            <div class="col-md-10 content">
                <h1>Status Pembayaran Nasabah</h1>
                <div class="mb-3 no-print">
                    <input type="text" id="searchInput" class="form-control" style="max-width: 300px;" placeholder="Cari berdasarkan nama nasabah...">
                </div>
                <table class="table table-striped table-bordered" id="statusTable">
                    <thead class="bg-success text-white">
                        <tr>
                            <th class="fw-bold">Nama Nasabah</th>
                            <th class="fw-bold">Total Hutang</th>
                            <th class="fw-bold">Total Bayar</th>
                            <th class="fw-bold">Sisa Hutang</th>
                            <th class="fw-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($statusList) > 0): ?>
                            <?php foreach ($statusList as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                    <td><?php echo formatUang($row['nominal_hutang']); ?></td>
                                    <td><?php echo formatUang($row['total_bayar'] ?: 0); ?></td>
                                    <td><?php echo formatUang(max($row['sisa_hutang'], 0)); ?></td>
                                    <td>
                                        <?php if ($row['status_calc'] == 'lunas'): ?>
                                            <span class="badge bg-success">Lunas</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Belum Lunas</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">Belum ada data nasabah.</td>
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
            const tableRows = document.querySelectorAll('#statusTable tbody tr');

            searchInput.addEventListener('input', function() {
                const filter = this.value.toLowerCase();

                tableRows.forEach(row => {
                    const nameCell = row.cells[0]?.textContent.toLowerCase() || '';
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
