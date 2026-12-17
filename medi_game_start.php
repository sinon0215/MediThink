<?php
// medi_game_start.php
// タイムゾーンを日本時間に明示的に設定
date_default_timezone_set('Asia/Tokyo');

// $save_path = __DIR__ . '/sessions';
// if (is_dir($save_path)) {
//     session_save_path($save_path);
// }
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db_host = 'localhost';
$db_name = 'medithink_db';
$db_user = 'medithink_admin';
$db_pass = 'MediThink123!';

$next_time = "未設定";

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT morning_time, lunch_time, evening_time, bedtime_time FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $morning = $user['morning_time'] ?? null;
        $lunch   = $user['lunch_time'] ?? null;
        $evening = $user['evening_time'] ?? null;
        $bedtime = $user['bedtime_time'] ?? null;

        // 日本時間の現在時刻
        $now = date('H:i:s');

        $slots = [$morning, $lunch, $evening, $bedtime];
        $next_time_raw = null;

        // 現在時刻より後の時間を探す
        foreach ($slots as $slot) {
            if (!empty($slot) && $now <= $slot) {
                $next_time_raw = $slot;
                break;
            }
        }

        // 今日もう残りの時間がない場合は最初の時間（翌朝など）
        if (!$next_time_raw) {
            foreach ($slots as $slot) {
                if (!empty($slot)) {
                    $next_time_raw = $slot;
                    break;
                }
            }
        }

        if ($next_time_raw) {
            $next_time = date('H:i', strtotime($next_time_raw));
        } else {
            $next_time = "未設定";
        }
    }
} catch (PDOException $e) {
    $next_time = "DBエラー";
}

$games = ['game_suuzisagashi.php', 'pazul.php'];
$random_game = $games[random_int(0, count($games) - 1)];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediThink | ゲームスタート</title>
    <link rel="stylesheet" href="./css/style.css">
    <link rel="stylesheet" href="./css/game_start.css">
</head>
<body class="home-body">

    <?php include 'header_nobutton.php'; ?>

    <!-- メインコンテンツ (.main-container) -->
    <main class="main-container">
        <div class="game-start-buttons">
            <section id="medication-preparation" hidden style="width:100%; max-width:520px; text-align:center; padding:24px 18px; background:rgba(255,255,255,.92); border-radius:16px; box-shadow:0 3px 12px rgba(0,0,0,.12);">
                <h2 style="font-size:26px; margin-bottom:18px; color:#2e75b6;">この薬を準備しましょう</h2>
                <img id="preparation-medication-image" src="" alt="登録した薬の画像" style="display:block; max-width:100%; max-height:280px; width:auto; height:auto; object-fit:contain; margin:0 auto;">
            </section>

            <a href="<?= htmlspecialchars($random_game, ENT_QUOTES, 'UTF-8') ?>" class="medium-btn start-button">
                薬を飲む
            </a>

            <button type="button" id="not-taken-btn" class="medium-btn not-taken-button">
                後で飲む
            </button>
        </div>
    </main>

    <script>
    // 通知対象の時間帯に登録された薬の画像があれば、ゲーム開始前に表示する
    (async function showMedicationPreparation() {
        const triggeredKey = sessionStorage.getItem('medi_notice_triggered_key') || '';
        const timing = triggeredKey.split('_').pop();
        if (!['morning', 'noon', 'evening', 'bedtime'].includes(timing)) return;

        try {
            const response = await fetch('medication_images.php', {
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.success) return;

            const imagePath = result.images && result.images[timing];
            if (!imagePath) return;

            const section = document.getElementById('medication-preparation');
            const image = document.getElementById('preparation-medication-image');
            image.src = imagePath + '?v=' + Date.now();
            section.hidden = false;
        } catch (error) {
            console.error('薬の画像を読み込めませんでした。', error);
        }
    })();

    document.getElementById('not-taken-btn').addEventListener('click', function () {
        if (!confirm('30分後にもう一度お知らせします。ホーム画面に戻りますか？')) {
            return;
        }

        sessionStorage.removeItem('medi_record_mode');
        sessionStorage.removeItem('medi_notice_return_url');

        sessionStorage.setItem('medi_reminder_after', String(Date.now() + 30 * 60 * 1000));
        sessionStorage.setItem(
            'medi_reminder_timing',
            (sessionStorage.getItem('medi_notice_triggered_key') || '').split('_').pop()
        );

        window.location.href = 'home.php';
    });
    </script>

</body>
</html>