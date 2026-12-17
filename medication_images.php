<?php
// medication_images.php
date_default_timezone_set('Asia/Tokyo');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function imageResponse(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    imageResponse(401, ['success' => false, 'message' => 'ログインしてください。']);
}

$allowedTimings = ['morning', 'noon', 'evening', 'bedtime'];
$dbHost = 'localhost';
$dbName = 'medithink_db';
$dbUser = 'medithink_admin';
$dbPass = 'MediThink123!';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $uploadDirectory = __DIR__ . '/uploads/medication_images';
    $uploadUrlDirectory = 'uploads/medication_images';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT medication_timing, image_path
             FROM medication_images
             WHERE user_id = ?'
        );
        $stmt->execute([$userId]);

        $images = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $images[$row['medication_timing']] = $row['image_path'];
        }

        imageResponse(200, ['success' => true, 'images' => $images]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        imageResponse(405, ['success' => false, 'message' => '許可されていない操作です。']);
    }

    $timing = $_POST['timing'] ?? '';
    if (!in_array($timing, $allowedTimings, true)) {
        imageResponse(400, ['success' => false, 'message' => '時間帯の指定が正しくありません。']);
    }

    $findStmt = $pdo->prepare(
        'SELECT image_path FROM medication_images
         WHERE user_id = ? AND medication_timing = ?'
    );
    $findStmt->execute([$userId, $timing]);
    $oldPath = $findStmt->fetchColumn();

    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $deleteStmt = $pdo->prepare(
            'DELETE FROM medication_images
             WHERE user_id = ? AND medication_timing = ?'
        );
        $deleteStmt->execute([$userId, $timing]);

        if ($oldPath && strpos($oldPath, $uploadUrlDirectory . '/') === 0) {
            $oldFile = __DIR__ . '/' . $oldPath;
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        imageResponse(200, ['success' => true]);
    }

    if ($action !== 'upload' || !isset($_FILES['medication_image'])) {
        imageResponse(400, ['success' => false, 'message' => '画像が選択されていません。']);
    }

    $file = $_FILES['medication_image'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        imageResponse(400, ['success' => false, 'message' => '画像のアップロードに失敗しました。']);
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        imageResponse(400, ['success' => false, 'message' => '画像は5MB以下にしてください。']);
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    $mime = $imageInfo['mime'] ?? '';
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];

    if (!isset($extensions[$mime])) {
        imageResponse(400, ['success' => false, 'message' => 'JPEG・PNG・GIF・WEBP形式の画像を選択してください。']);
    }

    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
        imageResponse(500, ['success' => false, 'message' => '画像の保存先を作成できませんでした。']);
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = $uploadDirectory . '/' . $fileName;
    $imagePath = $uploadUrlDirectory . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        imageResponse(500, ['success' => false, 'message' => '画像を保存できませんでした。']);
    }

    $saveStmt = $pdo->prepare(
        'INSERT INTO medication_images (user_id, medication_timing, image_path)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE image_path = VALUES(image_path)'
    );
    $saveStmt->execute([$userId, $timing, $imagePath]);

    if ($oldPath && strpos($oldPath, $uploadUrlDirectory . '/') === 0) {
        $oldFile = __DIR__ . '/' . $oldPath;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    imageResponse(200, ['success' => true, 'image_path' => $imagePath]);

} catch (Throwable $e) {
    error_log($e->getMessage());
    imageResponse(500, ['success' => false, 'message' => 'サーバーエラーが発生しました。']);
}
