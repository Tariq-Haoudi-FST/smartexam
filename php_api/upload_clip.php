<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$headers = function_exists('getallheaders')
    ? getallheaders()
    : [];

$auth = $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? $headers['Authorization']
    ?? $headers['authorization']
    ?? '';

if (!hash_equals('Bearer ' . API_TOKEN, $auth)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['clip'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing clip upload']);
    exit;
}

$file = $_FILES['clip'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Upload error']);
    exit;
}
if ($file['size'] > 100 * 1024 * 1024) {
    http_response_code(413);
    echo json_encode(['success' => false, 'message' => 'Clip too large (100 MB max)']);
    exit;
}

$allowedObjects = ['phone', 'book', 'laptop'];
$objects = array_values(array_intersect(
    $allowedObjects,
    array_filter(array_map('trim', explode(',', $_POST['detected_objects'] ?? '')))
));
if (!$objects) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'No supported object label']);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
if (!in_array($mime, ['video/mp4', 'application/octet-stream'], true)) {
    http_response_code(415);
    echo json_encode(['success' => false, 'message' => 'Invalid video file']);
    exit;
}

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Cannot create upload directory']);
    exit;
}

$filename = 'alert_' . bin2hex(random_bytes(16)) . '.mp4';
$destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Cannot save clip']);
    exit;
}

try {
    $detectedAt = $_POST['detected_at'] ?? date('Y-m-d H:i:s');
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $detectedAt);
    if (!$dt) $detectedAt = date('Y-m-d H:i:s');

    $stmt = db()->prepare(
        'INSERT INTO alerts (detected_objects, detected_at, camera_name, clip_path)
         VALUES (?, ?, ?, ?)'
    );
    $relativePath = 'uploads/' . $filename;
    $stmt->execute([
        implode(',', $objects), $detectedAt,
        substr($_POST['camera_name'] ?? 'Camera 1', 0, 100),
        $relativePath
    ]);
    echo json_encode(['success' => true, 'alert_id' => db()->lastInsertId()]);
} catch (Throwable $e) {
    @unlink($destination);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
