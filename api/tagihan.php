<?php
require_once __DIR__ . '/../config/database.php';

function kirimJSON($kode, $data) {
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimJSON(405, ['error' => 'Metode tidak diizinkan.']);
}

$input = json_decode(file_get_contents('php://input'), true);

$nim = trim($input['nim'] ?? '');
$periode = trim($input['periode'] ?? '');
$totalTagihan = (int) ($input['total_tagihan'] ?? 0);

if ($nim === '' || $periode === '' || $totalTagihan <= 0) {
    kirimJSON(400, ['error' => 'NIM, periode, dan total tagihan wajib diisi dengan benar.']);
}

// Validasi mahasiswa melalui API SIAKAD
require_once __DIR__ . '/../config/partner.php';

$url = SIAKAD_API_URL . '/mahasiswa.php?nim=' . urlencode($nim);

$curl = curl_init($url);
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 5
]);

$respons = curl_exec($curl);
$error = curl_error($curl);
$kodeHTTP = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($respons === false) {
    kirimJSON(503, ['error' => 'Layanan SIAKAD tidak dapat dihubungi.']);
}

$mahasiswa = json_decode($respons, true);

if ($kodeHTTP !== 200 || !is_array($mahasiswa) || empty($mahasiswa['nim'])) {
    if ($kodeHTTP === 404) {
        kirimJSON(404, ['error' => 'Mahasiswa tidak ditemukan di SIAKAD.']);
    }

    kirimJSON(503, ['error' => 'Respons SIAKAD tidak valid atau layanan bermasalah.']);
}

try {
    // Cek tagihan duplikat
    $stmt = $pdo->prepare("
        SELECT id FROM tagihan
        WHERE nim = ? AND periode = ?
    ");
    $stmt->execute([$nim, $periode]);

    if ($stmt->fetch()) {
        kirimJSON(409, ['error' => 'Tagihan untuk mahasiswa dan periode tersebut sudah ada.']);
    }

    // Simpan tagihan
    $stmt = $pdo->prepare("
        INSERT INTO tagihan (nim, periode, total_tagihan)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$nim, $periode, $totalTagihan]);

    kirimJSON(201, [
        'nim' => $nim,
        'periode' => $periode,
        'total_tagihan' => $totalTagihan,
        'total_pembayaran' => 0,
        'sisa_tagihan' => $totalTagihan,
        'status_pembayaran' => 'Belum Lunas'
    ]);

} catch (PDOException $e) {
    kirimJSON(500, ['error' => 'Gagal menyimpan tagihan.']);
}
