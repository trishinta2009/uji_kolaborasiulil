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

// Get all nasabah
$namaQueries = $conn->query("SELECT * FROM nasabah ORDER BY id ASC");
$namaRows = [];
if ($namaQueries->num_rows > 0) {
    while ($row = $namaQueries->fetch_assoc()) {
        $namaRows[] = $row;
    }
}
$message = isset($_GET['message']) ? $_GET['message'] : '';

// Hitung total saldo/dashboard
$queryTotal = "
    SELECT 
        SUM(nominal_hutang) AS total_hutang, 
        SUM(IF(sisa_hutang IS NULL, nominal_hutang, sisa_hutang)) AS total_sisa, 
        COUNT(CASE WHEN status = 'lunas' THEN 1 END) AS total_lunas, 
        COUNT(CASE WHEN status = 'belum' THEN 1 END) AS total_belum 
    FROM nasabah
";
$totalResult = $conn->query($queryTotal);
$totals = $totalResult->fetch_assoc();

// Notifikasi pengingat jatuh tempo (7 hari mendekati)
$reminderQuery = $conn->query("
    SELECT id, nama, tanggal_jatuh_tempo, nominal_hutang, sisa_hutang 
    FROM nasabah 
    WHERE status = 'belum' 
    AND tanggal_jatuh_tempo >= CURDATE() 
    AND tanggal_jatuh_tempo <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY tanggal_jatuh_tempo ASC
");
$reminders = [];
if ($reminderQuery && $reminderQuery->num_rows > 0) {
    while ($row = $reminderQuery->fetch_assoc()) {
        $reminders[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Keuangan Nasabah</title>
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
        .logo img { max-height: 60px; }
        .btn-custom { background: #28a745; border-color: #28a745; color: white; border-radius: 6px; }
        .btn-custom:hover { background: #218838; transform: translateY(-1px); }
        .table { border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .table th { background: linear-gradient(135deg, #28a745, #20c997); color: white; border: none; padding: 12px; }
        .table td { padding: 12px; border: none; }
        .table tbody tr:hover { background: rgba(40, 167, 69, 0.1); transition: 0.3s; }
        .card { border: none; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: 0.3s; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
        footer { position: fixed; bottom: 0; left: 0; right: 0; z-index: 1000; background: #28a745; color: white; text-align: center; padding: 10px 0; box-shadow: 0 -2px 10px rgba(0,0,0,0.1); }
        .badge { font-size: 0.9em; padding: 5px 10px; border-radius: 20px; }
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
                    <a class="nav-link active" href="index.php"><i class="bi bi-file-earmark-text"></i> Daftar Pinjaman</a>
                    <a class="nav-link" href="add.php"><i class="bi bi-person-plus-fill"></i> Tambah Pinjaman</a>
                    <a class="nav-link" href="status.php"><i class="bi bi-activity"></i> Status Pembayaran</a>
                    <a class="nav-link" href="payments.php"><i class="bi bi-receipt"></i> Riwayat Pembayaran</a>
                    <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
                </nav>
            </div>
            <div class="col-md-10 content">
                <h1>Manajemen Keuangan Nasabah</h1>
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>

                <!-- Dashboard Cards/Saldo Auto-Update -->
                <div class="row mb-3 no-print">
                    <div class="col-md-3">
                        <div class="card text-white" style="background: linear-gradient(135deg, #435f7a, #667eea); border: none;">
                            <div class="card-body text-center">
                                <i class="bi bi-cash-coin" style="font-size: 2rem;"></i>
                                <h5 class="card-title">Total Hutang</h5>
                                <h4><?php echo formatUang($totals['total_hutang'] ?: 0); ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white" style="background: linear-gradient(135deg, #f093fb, #f5576c); border: none;">
                            <div class="card-body text-center">
                                <i class="bi bi-cash" style="font-size: 2rem;"></i>
                                <h5 class="card-title">Sisa Hutang</h5>
                                <h4><?php echo formatUang($totals['total_sisa'] ?: 0); ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white" style="background: linear-gradient(135deg, #4facfe, #00f2fe); border: none;">
                            <div class="card-body text-center">
                                <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                                <h5 class="card-title">Nasabah Lunas</h5>
                                <h4><?php echo $totals['total_lunas'] ?: 0; ?> Orang</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white" style="background: linear-gradient(135deg, #43e97b, #38f9d7); border: none;">
                            <div class="card-body text-center">
                                <i class="bi bi-clock" style="font-size: 2rem;"></i>
                                <h5 class="card-title">Nasabah Belum</h5>
                                <h4><?php echo $totals['total_belum'] ?: 0; ?> Orang</h4>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifikasi Pengingat Jatuh Tempo -->
                <?php if (!empty($reminders)): ?>
                    <div class="alert alert-warning alert-dismissible fade show mb-3 no-print" role="alert">
                        <strong><i class="bi bi-exclamation-triangle-fill"></i> Pengingat Jatuh Tempo:</strong> Berikut nasabah yang mendekati deadline pembayaran (7 hari ke depan).
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($reminders as $reminder): ?>
                                <li><?php echo htmlspecialchars($reminder['nama']); ?> - Deadline: <?php echo date('d-m-Y', strtotime($reminder['tanggal_jatuh_tempo'])); ?> - Sisa Hutang: <?php echo formatUang(isset($reminder['sisa_hutang']) ? $reminder['sisa_hutang'] : $reminder['nominal_hutang']); ?> (<a href="bayar.php?id=<?php echo $reminder['id']; ?>" class="alert-link">Bayar Sekarang</a>)</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="mb-3 no-print d-flex justify-content-between">
                    <input type="text" id="searchInput" class="form-control" style="max-width: 300px;" placeholder="Cari berdasarkan nama nasabah...">
                    <button class="btn btn-warning" onclick="window.print()">Cetak Laporan</button>
                </div>

                <table class="table table-striped table-bordered" id="nasabahTable">
                    <thead class="bg-success text-white">
                        <tr>
                            <th class="fw-bold">ID</th>
                            <th class="fw-bold">Nama</th>
                            <th class="fw-bold">Tanggal Jatuh Tempo</th>
                            <th class="fw-bold">Nominal Hutang</th>
                            <th class="fw-bold">Sisa Hutang</th>
                            <th class="fw-bold">Status</th>
                            <th class="no-print fw-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($namaRows) > 0): ?>
                            <?php foreach ($namaRows as $row): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo $row['nama']; ?></td>
                                    <td><?php echo date('d-m-Y', strtotime($row['tanggal_jatuh_tempo'])); ?></td>
                                    <td><?php echo formatUang($row['nominal_hutang']); ?></td>
                                    <td><?php echo formatUang(isset($row['sisa_hutang']) ? $row['sisa_hutang'] : $row['nominal_hutang']); ?></td>
                                    <td>
                                        <?php if ($row['status'] == 'lunas'): ?>
                                            <span class="badge bg-success">Lunas</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Belum Lunas</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="no-print">
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square"></i> Edit</a>
                                        <a href="bayar.php?id=<?php echo $row['id']; ?>" class="btn btn-success btn-sm"><i class="bi bi-cash"></i> Bayar</a>
                                        <a href="hapus.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus?')"><i class="bi bi-trash"></i> Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">Tidak ada data nasabah.</td>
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
            const tableRows = document.querySelectorAll('#nasabahTable tbody tr');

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
    <footer class="bg-success text-white text-center py-3 mt-5" style="position: fixed; bottom: 0; width: 100%;">
        <div class="container">
            <p class="mb-0">&copy; BankApp | Developed by Ulil Ramadani | HP: 085649758881 | IG: <a href="https://instagram.com/lluluuw" target="_blank" class="text-white">@lluluuw</a></p>
            <i class="bi bi-bank me-2"></i> BankApp - Manajemen Keuangan Nasabah
        </div>
    </footer>
    <?php $conn->close(); ?>
</body>
</html>
