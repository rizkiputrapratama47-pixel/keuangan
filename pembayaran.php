
<?php
require_once __DIR__ . '/config/database.php';

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tagihanId = (int) ($_POST['tagihan_id'] ?? 0);
    $jumlah = (int) ($_POST['jumlah'] ?? 0);

    if ($tagihanId <= 0 || $jumlah <= 0) {
        $pesan = 'Data pembayaran tidak valid.';
    } else {
        $stmt = $pdo->prepare("
            SELECT
                t.id,
                v.sisa_tagihan
            FROM tagihan t
            JOIN v_status_pembayaran v
                ON v.nim = t.nim
                AND v.periode = t.periode
            WHERE t.id = ?
        ");
        $stmt->execute([$tagihanId]);
        $data = $stmt->fetch();

        if (!$data) {
            $pesan = 'Tagihan tidak ditemukan.';
        } elseif ($jumlah > (int) $data['sisa_tagihan']) {
            $pesan = 'Jumlah pembayaran melebihi sisa tagihan.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO pembayaran (tagihan_id, tanggal, jumlah)
                VALUES (?, CURDATE(), ?)
            ");
            $stmt->execute([$tagihanId, $jumlah]);

            $pesan = 'Pembayaran berhasil dicatat.';
        }
    }
}

$tagihan = $pdo->query("
    SELECT
        t.id,
        t.nim,
        t.periode,
        v.sisa_tagihan
    FROM tagihan t
    JOIN v_status_pembayaran v
        ON v.nim = t.nim
        AND v.periode = t.periode
    WHERE v.sisa_tagihan > 0
    ORDER BY t.nim ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatatan Pembayaran - SIKEU</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">
    <h1>Pencatatan Pembayaran</h1>
    <p>Sistem Informasi Keuangan (SIKEU)</p>

    <?php if ($pesan): ?>
        <p><?= htmlspecialchars($pesan) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Pilih Tagihan</label>
        <select name="tagihan_id" required>
            <option value="">Pilih tagihan mahasiswa</option>
            <?php foreach ($tagihan as $t): ?>
                <option value="<?= $t['id'] ?>">
                    <?= htmlspecialchars($t['nim']) ?>
                    - Sisa Rp <?= number_format($t['sisa_tagihan'], 0, ',', '.') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Jumlah Pembayaran (Rp)</label>
        <input type="number" name="jumlah" min="1" required>

        <button type="submit">Simpan Pembayaran</button>
    </form>
<br>
    <a href="index.php">Kembali ke Beranda</a>
</div>
</body>
</html>
