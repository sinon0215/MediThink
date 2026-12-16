<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ログインチェック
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
    <title>MediThink | 設定</title>
    <link rel="stylesheet" href="./css/setting.css">
    <style>
        .notice-settings {
            width: min(90%, 680px);
            margin: 28px auto;
            padding: 22px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }
        .notice-settings h2 {
            margin: 0 0 8px;
            font-size: 1.2rem;
        }
        .notice-settings-description {
            margin: 0 0 18px;
            color: #666;
            font-size: .9rem;
        }
        .notice-setting-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 0;
            border-top: 1px solid #eee;
        }
        .notice-setting-label {
            font-weight: 600;
        }
        .notice-setting-switch {
            width: 48px;
            height: 26px;
            flex: 0 0 auto;
            accent-color: #35a99a;
            cursor: pointer;
        }
        .notice-setting-status {
            min-height: 1.4em;
            margin: 12px 0 0;
            color: #38856f;
            font-size: .85rem;
        }
        @media (max-width: 600px) {
            .notice-settings { padding: 18px; }
        }
    </style>
</head>
<body class="home-body">
    <?php include 'header_home.php'; ?>

    <main class="main-container-section">
        <section class="notice-settings" aria-labelledby="noticeSettingsTitle">
            <h2 id="noticeSettingsTitle">服薬通知の設定</h2>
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
        </section>

        <div class="setting-btn">
            <a href="setting_pass.php" class="large-btn password-btn">パスワード変更</a>
            <div class="setting-btns">
                <a href="setting_medi.php" class="large-btn">薬服用時間</a>
            </div>
        </div>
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