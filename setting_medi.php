<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediThink | 時間編集</title>
    <link rel="stylesheet" href="./css/setting_medi.css">
</head>
<body class="">
     <?php include 'header.php'; ?>
    <div class="container">
       

            <!-- カレンダー -->
            <main class="main-container-section">
                 <div class="calendar-area">
                    <table class="calendar">

                        <thead>
                            <tr>
                                <th></th>
                                <th>月</th>
                                <th>火</th>
                                <th>水</th>
                                <th>木</th>
                                <th>金</th>
                                <th>土</th>
                                <th>日</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <th>朝</th>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>

                            <tr>
                                <th>昼</th>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td ></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>

                            <tr>
                                <th>夜</th>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td ></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>

                            <tr>
                                <th>寝る前</th>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td ></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tbody>

                    </table>
                    <!-- 下部ボタン -->
                    <footer class="footer">

                        <button id="settingBtn" class="setting-btn" type="button">
                            保存する
                        </button>
                        <button id="resetMedicationBtn" class="setting-btn" type="button" style="background-color: #d9534f; margin-left: 12px;">
                            服薬判定リセット
                        </button>

                    </footer>
                </div>

                <!-- 右側の説明エリア -->
                <div class="calendar-guide">

                    <!-- 吹き出し -->
                    <div class="guide-bubble">
                        カレンダーのマスをクリックして、
                        お薬を飲む時間を設定してね！
                    </div>

                    <!-- キャラクター -->
                    <div class="character">
                        <img src="./image/zilyou_zaiko.png">
                    </div>
                    
                </div>
            </main>

            <section class="medication-image-settings">
                <h2>お薬の画像設定</h2>
                <p class="medication-image-description">時間帯ごとに、飲むお薬の画像を登録できます。通知後に「薬を飲む」を押すと、該当する画像が表示されます。</p>
                <div class="medication-image-grid">
                    <div class="medication-image-card" data-timing="morning">
                        <h3>朝のお薬</h3>
                        <img class="medication-image-preview" alt="朝のお薬の画像" hidden>
                        <p class="medication-image-status">画像は登録されていません</p>
                        <label class="medication-image-upload">画像を選択
                            <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="medication-image-input">
                        </label>
                        <button type="button" class="medication-image-delete" hidden>画像を削除</button>
                    </div>
                    <div class="medication-image-card" data-timing="noon">
                        <h3>昼のお薬</h3>
                        <img class="medication-image-preview" alt="昼のお薬の画像" hidden>
                        <p class="medication-image-status">画像は登録されていません</p>
                        <label class="medication-image-upload">画像を選択
                            <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="medication-image-input">
                        </label>
                        <button type="button" class="medication-image-delete" hidden>画像を削除</button>
                    </div>
                    <div class="medication-image-card" data-timing="evening">
                        <h3>夜のお薬</h3>
                        <img class="medication-image-preview" alt="夜のお薬の画像" hidden>
                        <p class="medication-image-status">画像は登録されていません</p>
                        <label class="medication-image-upload">画像を選択
                            <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="medication-image-input">
                        </label>
                        <button type="button" class="medication-image-delete" hidden>画像を削除</button>
                    </div>
                    <div class="medication-image-card" data-timing="bedtime">
                        <h3>寝る前のお薬</h3>
                        <img class="medication-image-preview" alt="寝る前のお薬の画像" hidden>
                        <p class="medication-image-status">画像は登録されていません</p>
                        <label class="medication-image-upload">画像を選択
                            <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="medication-image-input">
                        </label>
                        <button type="button" class="medication-image-delete" hidden>画像を削除</button>
                    </div>
                </div>
            </section>
    </div>

    
    <!-- 時刻設定ポップアップ -->
<div id="timeModal" class="modal">
    <div class="modal-content">
        <h3 id="modalTitle">時刻設定</h3>

        <p>服薬する時刻を選択してください。</p>

        <div class="time-select">

            <div class="time-wheel" id="hourWheel">
                <div class="wheel-list" id="hourList"></div>
            </div>

            <span class="time-colon">：</span>

            <div class="time-wheel" id="minuteWheel">
                <div class="wheel-list" id="minuteList"></div>
            </div>

        </div>

        <div class="modal-buttons">
            <button type="button" id="deleteBtn">削除</button>
            <button type="button" id="cancelBtn">キャンセル</button>
            <button type="button" id="saveBtn">決定</button>
        </div>
    </div>
</div>


<!-- 設定完了ポップアップ -->
<div id="completeModal" class="modal">
    <div class="modal-content">
        <h3>設定しました！</h3>
        <p>服薬時間の設定を保存しました。</p>

        <div class="modal-buttons">
            <button type="button" id="closeCompleteBtn">閉じる</button>
            <button type="button" id="homeCompleteBtn">ホーム画面へ</button>
        </div>
    </div>
</div>

    <script src="js/setting_medi.js"></script>
    <script src="js/medication_images.js"></script>
    <script>
    (() => {
        const resetBtn = document.getElementById('resetMedicationBtn');
        if (!resetBtn) return;

        resetBtn.addEventListener('click', async () => {
            try {
                const res = await fetch('reset_medication_logs.php', {
                    method: 'POST',
                    credentials: 'same-origin'
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    alert('リセットに失敗しました。');
                    return;
                }
                sessionStorage.removeItem('medi_notice_triggered_key');
                sessionStorage.removeItem('medi_record_mode');
                alert('今日の服薬・通知判定をリセットしました！');
            } catch (err) {
                console.error(err);
                alert('通信エラーが発生しました。');
            }
        });
    })();
    </script>
</body>
</html>