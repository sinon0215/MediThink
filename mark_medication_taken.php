<?php
date_default_timezone_set('Asia/Tokyo');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    respond(401, ['ok' => false, 'error' => 'ログインしてください。']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'error' => '不正なアクセスです。']);
}

$data = json_decode(file_get_contents('php://input'), true);
$timing = is_array($data) ? ($data['timing'] ?? '') : '';

$allowedTimings = ['morning', 'noon', 'evening', 'bedtime'];
if (!is_string($timing) || !in_array($timing, $allowedTimings, true)) {
    respond(400, ['ok' => false, 'error' => '服薬時間帯を特定できません。']);
}

$db_host = 'localhost';
$db_name = 'medithink_db';
$db_user = 'medithink_admin';
$db_pass = 'MediThink123!';

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $userId = (int)$_SESSION['user_id'];
    $today = date('Y-m-d');
    $dayOfWeek = (int)date('w');

    // 今日の本人の服薬予定に含まれる時間帯か確認
    $check = $pdo->prepare(
        "SELECT 1
         FROM medication_schedules
         WHERE user_id = ?
           AND day_of_week = ?
           AND medication_timing = ?
         LIMIT 1"
    );
    $check->execute([$userId, $dayOfWeek, $timing]);

    if (!$check->fetchColumn()) {
        respond(400, ['ok' => false, 'error' => '今日の服薬予定が見つかりません。']);
    }

    // 同じ日の同じ時間帯が既に記録されていても成功として扱う
    $insert = $pdo->prepare(
        "INSERT IGNORE INTO medication_logs (user_id, taken_date, medication_timing)
         VALUES (?, ?, ?)"
    );
    $insert->execute([$userId, $today, $timing]);

    unset($_SESSION['target_medication_timing']);

    respond(200, [
        'ok' => true,
        'taken_date' => $today,
        'medication_timing' => $timing
    ]);
} catch (PDOException $e) {
    error_log('mark_medication_taken error: ' . $e->getMessage());
    respond(500, ['ok' => false, 'error' => '服薬記録の保存に失敗しました。']);
}
