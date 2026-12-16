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
            <p class="notice-settings-description">服薬時間になったときの通知方法を選択できます。チェックを変更したあと、「設定」ボタンを押してください。</p>

            <div class="notice-setting-row">
                <label class="notice-setting-label" for="noticeSoundEnabled">通知音</label>
                <input class="notice-setting-switch" type="checkbox" id="noticeSoundEnabled" checked>
            </div>

            <div class="notice-setting-row">
                <label class="notice-setting-label" for="noticeVibrationEnabled">バイブレーション</label>
                <input class="notice-setting-switch" type="checkbox" id="noticeVibrationEnabled" checked>
            </div>

            <p class="notice-setting-status" id="noticeSettingStatus" role="status" aria-live="polite"></p>
            <button type="button" class="large-btn notice-save-btn" id="saveNoticeSettings">設定</button>
            <a href="settings.php" class="large-btn notice-back-btn">設定画面に戻る</a>
        </section>
    </main>

    <script>
    (() => {
        const storageKey = 'medi_notice_settings_' + <?= $settings_user_key ?>;
        const soundToggle = document.getElementById('noticeSoundEnabled');
        const vibrationToggle = document.getElementById('noticeVibrationEnabled');
        const statusText = document.getElementById('noticeSettingStatus');
        const savedMessageKey = 'medi_notice_settings_saved';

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

        // 保存後に同じ画面を再読み込みし、時間設定画面と同じ形式で完了を表示
        if (sessionStorage.getItem(savedMessageKey) === '1') {
            statusText.textContent = '通知設定を更新しました！';
            statusText.classList.add('notice-setting-success');
            sessionStorage.removeItem(savedMessageKey);
        }

        // 「設定」ボタンのクリック操作中に音声コンテキストを有効化する
        // Chromeの自動再生制限に対して、ユーザー操作を音声再生の許可につなげる
        function unlockNoticeAudio() {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) return;

            try {
                const audioContext = new AudioContextClass();
                const unlock = () => {
                    if (audioContext.state === 'suspended') {
                        audioContext.resume().catch((error) => {
                            console.warn('音声を有効化できませんでした。', error);
                        });
                    }

                    // 無音の短い音声を再生して、クリック操作中に音声出力を初期化する
                    const buffer = audioContext.createBuffer(1, 1, audioContext.sampleRate);
                    const source = audioContext.createBufferSource();
                    source.buffer = buffer;
                    source.connect(audioContext.destination);
                    source.start();
                };

                if (audioContext.state === 'suspended') {
                    audioContext.resume().then(unlock).catch((error) => {
                        console.warn('音声を有効化できませんでした。', error);
                    });
                } else {
                    unlock();
                }
            } catch (error) {
                console.warn('音声を初期化できませんでした。', error);
            }
        }

        function saveSettings() {
            // 保存ボタンを押したユーザー操作を音声の有効化に利用する
            unlockNoticeAudio();

            settings = {
                sound: soundToggle.checked,
                vibration: vibrationToggle.checked
            };

            try {
                localStorage.setItem(storageKey, JSON.stringify(settings));
                sessionStorage.setItem(savedMessageKey, '1');
                window.location.reload();
            } catch (error) {
                statusText.textContent = '保存できませんでした。ブラウザの保存設定を確認してください。';
            }
        }

        document.getElementById('saveNoticeSettings').addEventListener('click', saveSettings);
    })();
    </script>
</body>
</html>
