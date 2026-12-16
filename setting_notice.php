<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$settings_user_key = json_encode((string)$_SESSION['user_id'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediThink | 通知設定</title>
    <link rel="stylesheet" href="./css/setting.css">
</head>
<body class="home-body">
    <?php include 'header_home.php'; ?>

    <main class="main-container-section">
        <section class="notice-settings" aria-labelledby="noticeSettingsTitle">
            <h2 id="noticeSettingsTitle">通知設定</h2>
            <p class="notice-settings-description">服薬時間になったときの通知方法を選択できます。変更は自動で保存されます。</p>

            <div class="notice-setting-row">
                <label class="notice-setting-label" for="noticeSoundEnabled">通知音</label>
                <input class="notice-setting-switch" type="checkbox" id="noticeSoundEnabled" checked>
            </div>

            <div class="notice-setting-row">
                <label class="notice-setting-label" for="noticeVibrationEnabled">バイブレーション</label>
                <input class="notice-setting-switch" type="checkbox" id="noticeVibrationEnabled" checked>
            </div>

            <p class="notice-setting-status" id="noticeSettingStatus" role="status" aria-live="polite">設定を読み込んでいます。</p>
            <a href="settings.php" class="large-btn notice-back-btn">設定画面に戻る</a>
        </section>
    </main>

    <script>
    (() => {
        const storageKey = 'medi_notice_settings_' + <?= $settings_user_key ?>;
        const soundToggle = document.getElementById('noticeSoundEnabled');
        const vibrationToggle = document.getElementById('noticeVibrationEnabled');
        const statusText = document.getElementById('noticeSettingStatus');

        let settings = { sound: true, vibration: true };

        try {
            const saved = localStorage.getItem(storageKey);
            if (saved) {
                const parsed = JSON.parse(saved);
                if (typeof parsed.sound === 'boolean') settings.sound = parsed.sound;
                if (typeof parsed.vibration === 'boolean') settings.vibration = parsed.vibration;
            }
        } catch (error) {
            statusText.textContent = '設定を読み込めませんでした。ブラウザの保存設定を確認してください。';
        }

        soundToggle.checked = settings.sound;
        vibrationToggle.checked = settings.vibration;

        function saveSettings() {
            settings = {
                sound: soundToggle.checked,
                vibration: vibrationToggle.checked
            };

            try {
                localStorage.setItem(storageKey, JSON.stringify(settings));
                statusText.textContent = '設定を保存しました。';
            } catch (error) {
                statusText.textContent = '保存できませんでした。ブラウザの保存設定を確認してください。';
            }
        }

        soundToggle.addEventListener('change', saveSettings);
        vibrationToggle.addEventListener('change', saveSettings);

        if (statusText.textContent === '設定を読み込んでいます。') {
            statusText.textContent = '現在の設定を読み込みました。';
        }
    })();
    </script>
</body>
</html>
