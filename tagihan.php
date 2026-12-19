
<?php
require_once __DIR__ . '/config/database.php';

$stmt = $pdo->query("
    SELECT
        nim,
        periode,
        total_tagihan,
        total_pembayaran,
        sisa_tagihan,
        status_pembayaran
    FROM v_status_pembayaran
    ORDER BY nim ASC
");

$tagihan = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Tagihan - SIKEU</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">
    <h1>Data Tagihan Mahasiswa</h1>
    <p>Sistem Informasi Keuangan (SIKEU)</p>

    <table>
        <tr>
            <th>NIM</th>
            <th>Periode</th>
            <th>Total Tagihan</th>
            <th>Total Pembayaran</th>
            <th>Sisa Tagihan</th>
            <th>Status</th>
        </tr>

        <?php foreach ($tagihan as $t): ?>
        <tr>
            <td><?= htmlspecialchars($t['nim']) ?></td>
            <td><?= htmlspecialchars($t['periode']) ?></td>
            <td>Rp <?= number_format($t['total_tagihan'], 0, ',', '.') ?></td>
            <td>Rp <?= number_format($t['total_pembayaran'], 0, ',', '.') ?></td>
            <td>Rp <?= number_format($t['sisa_tagihan'], 0, ',', '.') ?></td>
            <td><?= htmlspecialchars($t['status_pembayaran']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <a href="index.php">Kembali ke Beranda</a>
</div>
</body>
</html>
