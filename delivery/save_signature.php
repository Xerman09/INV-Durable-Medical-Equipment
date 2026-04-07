<?php
// save_signature.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

try {
    $raw = file_get_contents('php://input') ?: '';
    $json = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    $dataUrl = (string)($json['image_data_url'] ?? '');

    // Only accept PNG data URLs
    if (!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=\r\n ]+)$#', $dataUrl, $m)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Invalid or non-PNG image data URL']);
        exit;
    }

    $b64 = str_replace(' ', '+', $m[1]);
    $bin = base64_decode($b64, true);
    if ($bin === false) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Base64 decode failed']);
        exit;
    }

    // Size guard (optional)
    if (strlen($bin) > 1_500_000) { // ~1.5MB
        http_response_code(413);
        echo json_encode(['success' => false, 'message' => 'Image too large']);
        exit;
    }

    // Build path like uploads/signatures/YYYY/MM/DD/sig_xxx.png
    $relDir  = 'uploads/signatures/' . date('Y/m/d');
    $baseDir = __DIR__ . '/' . $relDir;
    if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
        exit;
    }

    $filename = 'sig_' . bin2hex(random_bytes(8)) . '.png';
    $relPath  = $relDir . '/' . $filename;
    $fullPath = $baseDir . '/' . $filename;

    if (file_put_contents($fullPath, $bin) === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to write file']);
        exit;
    }

    echo json_encode(['success' => true, 'file_path' => $relPath]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
