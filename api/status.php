<?php
require_once __DIR__ . '/../config/database.php';

function kirimJSON($kode, $data) {
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    kirimJSON(405, ['error' => 'Metode tidak diizinkan.']);
}

$nim = $_GET['nim'] ?? '';
$periode = $_GET['periode'] ?? '';
$format = $_GET['format'] ?? 'json';

if ($nim === '' || $periode === '') {
    kirimJSON(400, ['error' => 'NIM dan periode wajib diisi.']);
}

if (!in_array($format, ['json', 'xml'], true)) {
    kirimJSON(400, ['error' => 'Format tidak didukung.']);
}

try {
    $stmt = $pdo->prepare("
        SELECT
            nim,
            periode,
            total_tagihan,
            total_pembayaran,
            sisa_tagihan,
            status_pembayaran
        FROM v_status_pembayaran
        WHERE nim = ? AND periode = ?
    ");

    $stmt->execute([$nim, $periode]);
    $data = $stmt->fetch();

    if (!$data) {
        kirimJSON(404, ['error' => 'Tagihan tidak ditemukan.']);
    }

    if ($format === 'xml') {
        header('Content-Type: application/xml; charset=utf-8');

        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<status_pembayaran>';

        foreach ($data as $key => $value) {
            echo '<' . $key . '>';
            echo htmlspecialchars((string) $value, ENT_XML1, 'UTF-8');
            echo '</' . $key . '>';
        }

        echo '</status_pembayaran>';
        exit;
    }

    kirimJSON(200, $data);

} catch (PDOException $e) {
    kirimJSON(500, ['error' => 'Terjadi kesalahan database.']);
}
