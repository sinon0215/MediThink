<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediThink | パズル</title>
    <link rel="stylesheet" href="css/pazul.css?v=18">
    <link rel="stylesheet" href="css/gure-ninaru.css">
</head>
<body class="pazul-body">
    <?php
    $header_notice = 'パズルを並べよう！';
    $puzzle_sets = [
        [
            'reference' => 'neko.webp',
            'pieces' => [
                'piece-01.png',
                'piece-02.png',
                'piece-03.png',
                'piece-04.png',
                'piece-05.png',
                'piece-06.png',
                'piece-07.png',
                'piece-08.png',
                'piece-09.png',
                'piece-10.png',
                'piece-11.png',
                'piece-12.png',
            ],
        ],
        [
            'reference' => 'Mt.huji.webp',
            'pieces' => [
                'fuji01.png',
                'fuji-02.png',
                'fuji-03.png',
                'fuji-04.png',
                'fuji-05.png',
                'fuji-06.png',
                'fuji-07.png',
                'fuji-08.png',
                'fuji-09.png',
                'fuji-10.png',
                'fuji-11.png',
                'fuji-12.png',
            ],
        ],
        [
            'reference' => 'food.jpg',
            'pieces' => [
                'food-01.png',
                'food-02.png',
                'food-03.png',
                'food-04.png',
                'food-05.png',
                'food-06.png',
                'food-07.png',
                'food-08.png',
                'food-09.png',
                'food-10.png',
                'food-11.png',
                'food-12.png',
            ],
        ],
    ];
    $selected_puzzle = $puzzle_sets[array_rand($puzzle_sets)];
    $piece_images = $selected_puzzle['pieces'];
    include 'header.php';
    ?>

    <div class="puzzle-timer" id="puzzle-timer" data-duration="180" role="timer" aria-label="残り時間と完成までのタイム" aria-live="off">
        <span id="puzzle-remaining-time">残り時間 03:00</span>
        <span class="puzzle-clear-time" id="puzzle-clear-time" hidden></span>
    </div>

    <div class="puzzle-notice-area">
        <div class="puzzle-help" aria-live="polite">ピースを選んで、盤面のマスをクリックしてください。</div>
    </div>

    <main class="pazul-main">
        <div class="puzzle-stage">
            <section class="puzzle-board" aria-label="パズル盤">
                <?php for ($row = 0; $row < 3; $row++): ?>
                    <?php for ($column = 0; $column < 4; $column++): ?>
                        <?php $cell = $row * 4 + $column; ?>
                        <button class="puzzle-cell puzzle-cell-<?= $row ?>-<?= $column ?>" type="button" aria-label="空のパズルマス" data-cell="<?= $cell ?>">
                            <span class="puzzle-tab" aria-hidden="true"></span>
                        </button>
                    <?php endfor; ?>
                <?php endfor; ?>
            </section>
            <figure class="puzzle-reference">
                <figcaption>完成イメージ</figcaption>
                <img src="image/<?= htmlspecialchars($selected_puzzle['reference'], ENT_QUOTES, 'UTF-8') ?>" alt="パズルの完成イメージ">
            </figure>
        </div>

        <div class="pazul-bottom">

            <section class="piece-tray" aria-label="パズルのピース">
                <?php
                $piece_order = range(0, count($piece_images) - 1);
                shuffle($piece_order);
                foreach ($piece_order as $piece):
                    $piece_image = $piece_images[$piece];
                ?>
                    <button class="piece" type="button" aria-label="パズルピース<?= $piece + 1 ?>" data-piece="<?= $piece ?>">
                        <img src="image/<?= htmlspecialchars($piece_image, ENT_QUOTES, 'UTF-8') ?>" alt="">
                    </button>
                <?php endforeach; ?>
            </section>

            <div class="pazul-character" aria-label="キャラクター">
                <!-- <div class="pazul-character-comment" id="puzzle-character-comment" aria-live="polite">
                    ピースを並べてね
                </div> -->
                <img src="image/zilyou_zaiko.png" alt="服薬手帳を持つキャラクター">
            </div>
        </div>
    </main>
    <div class="gray-bg" id="puzzle-instructions-bg" aria-hidden="true"></div>
    <section class="gray-box" id="puzzle-instructions" role="dialog" aria-modal="true" aria-labelledby="puzzle-instructions-title">
        <h2 id="puzzle-instructions-title">遊び方</h2>
        <p>下のピースを選び、完成イメージを見ながら、<br>正しいマスに配置してください。</p>
        <p>すべてのピースを3分以内に並べるとクリアです。<br>間違えて置いた回数も記録されます。</p>
        <button type="button" class="gray-close-btn" id="puzzle-start">ゲーム開始</button>
    </section>
    <script>
        const backButton = document.querySelector('.medithink-header .medithink-logout-btn');
        if (backButton) {
            backButton.textContent = '戻る';
            backButton.addEventListener('click', (event) => {
                event.preventDefault();
                window.history.back();
            });
        }

        function showMedicationTakenButton() {
            if (!document.body.classList.contains('puzzle-cleared')) return;
            if (document.getElementById('medication-taken-btn')) return;
            const button = document.createElement('button');
            button.type = 'button';
            button.id = 'medication-taken-btn';
            button.className = 'medium-btn';
            button.textContent = '薬を飲みました';
            button.style.cssText = 'display:block; width:min(90%,360px); height:64px; margin:24px auto; font-size:20px;';
            button.addEventListener('click', async () => {
                const timingKey = sessionStorage.getItem('medi_notice_triggered_key') || '';
                const timing = timingKey.split('_').pop();
                if (!['morning', 'noon', 'evening', 'bedtime'].includes(timing)) {
                    alert('服薬時間帯を特定できません。通知からゲームを開始してください。');
                    return;
                }
                button.disabled = true;
                button.textContent = '記録しています...';
                try {
                    const response = await fetch('mark_medication_taken.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify({ timing })
                    });
                    const result = await response.json();
                    if (!response.ok || !result.ok) throw new Error(result.error || '服薬記録に失敗しました。');
                    sessionStorage.removeItem('medi_record_mode');
                    sessionStorage.removeItem('medi_notice_return_url');
                    sessionStorage.removeItem('medi_reminder_after');
                    sessionStorage.removeItem('medi_reminder_timing');
                    window.location.href = 'home.php';
                } catch (error) {
                    alert(error.message || '服薬記録に失敗しました。');
                    button.disabled = false;
                    button.textContent = '薬を飲みました';
                }
            });
            document.querySelector('.pazul-main').appendChild(button);
        }
        const pieces = document.querySelectorAll('.piece');
        const cells = document.querySelectorAll('.puzzle-cell');
        const help = document.querySelector('.puzzle-help');
        const board = document.querySelector('.puzzle-board');
        const characterComment = document.getElementById('puzzle-character-comment');
        const timerButton = document.getElementById('puzzle-timer');
        const remainingTimeDisplay = document.getElementById('puzzle-remaining-time');
        const clearTimeDisplay = document.getElementById('puzzle-clear-time');
        const instructionsBg = document.getElementById('puzzle-instructions-bg');
        const instructions = document.getElementById('puzzle-instructions');
        const startButton = document.getElementById('puzzle-start');
        let selectedPiece = null;
        let placedCount = 0;
        let missCount = 0;
        let timerId = null;
        let startTime = null;
        let remainingSeconds = Number(timerButton?.dataset.duration || 180);
        let timerStarted = false;

        const formatTime = (seconds) => {
            const minutes = Math.floor(seconds / 60);
            const rest = seconds % 60;
            return `${String(minutes).padStart(2, '0')}:${String(rest).padStart(2, '0')}`;
        };

        const updateTimer = () => {
            if (!timerButton || !remainingTimeDisplay) {
                return;
            }

            remainingTimeDisplay.textContent = `残り時間 ${formatTime(remainingSeconds)}`;
        };

        const finishTimer = () => {
            window.clearInterval(timerId);
            timerId = null;
            document.body.classList.add('puzzle-timeout');
            selectedPiece = null;
            pieces.forEach((piece) => {
                piece.disabled = true;
                piece.classList.remove('is-selected');
            });
            cells.forEach((cell) => {
                cell.disabled = true;
            });
            if (remainingTimeDisplay) {
                remainingTimeDisplay.textContent = '時間切れ';
            }
            help.textContent = '時間切れです。ページを再読み込みしてもう一度挑戦してください。';
        };

        const startTimer = () => {
            if (timerStarted || !timerButton) {
                return;
            }

            timerStarted = true;
            startTime = performance.now();
            updateTimer();
            timerId = window.setInterval(() => {
                remainingSeconds -= 1;
                updateTimer();
                if (remainingSeconds <= 0) {
                    finishTimer();
                }
            }, 1000);
        };

        updateTimer();
        startButton.addEventListener('click', () => {
            instructions.setAttribute('aria-hidden', 'true');
            instructions.style.display = 'none';
            instructionsBg.style.display = 'none';
            startTimer();
        });

        pieces.forEach((piece) => {
            piece.addEventListener('click', () => {
                if (piece.disabled) {
                    return;
                }

                pieces.forEach((item) => item.classList.remove('is-selected'));
                selectedPiece = piece;
                piece.classList.add('is-selected');
                help.textContent = '配置する盤面のマスをクリックしてください。';
            });
        });

        cells.forEach((cell) => {
            cell.addEventListener('click', () => {
                if (!selectedPiece || cell.classList.contains('is-filled')) {
                    help.textContent = selectedPiece
                        ? 'そのマスにはすでにピースがあります。別のマスを選んでください。'
                        : '先に下のピースを選んでください。';
                    return;
                }

                if (selectedPiece.dataset.piece !== cell.dataset.cell) {
                    missCount += 1;
                    help.textContent = 'そのピースの置き場所が違います。別のマスを選んでください。';
                    cell.classList.add('is-wrong');
                    window.setTimeout(() => cell.classList.remove('is-wrong'), 350);
                    return;
                }

                const placedPiece = selectedPiece.querySelector('img').cloneNode(true);
                placedPiece.classList.add('placed-piece');
                cell.appendChild(placedPiece);
                cell.classList.add('is-filled');
                cell.setAttribute('aria-label', '配置済みのパズルマス');
                selectedPiece.disabled = true;
                selectedPiece.classList.remove('is-selected');
                selectedPiece = null;
                placedCount += 1;

                if (placedCount === cells.length) {
                    document.body.classList.add('puzzle-cleared');
                    window.clearInterval(timerId);
                    timerId = null;
                    cells.forEach((item) => {
                        item.disabled = true;
                    });
                    const clearTime = ((performance.now() - startTime) / 1000).toFixed(1);
                    if (remainingTimeDisplay) {
                        remainingTimeDisplay.hidden = true;
                    }
                    if (clearTimeDisplay) {
                        clearTimeDisplay.textContent = `タイム ${clearTime}秒`;
                        clearTimeDisplay.hidden = false;
                    }
                    if (timerButton) {
                        timerButton.setAttribute('aria-label', 'タイム');
                    }
                    help.textContent = `ゲームクリアおめでとうございます！（記録：${clearTime}秒/お手つき：${missCount}回）`;
                    showMedicationTakenButton();
                    if (characterComment) {
                        characterComment.textContent = 'クリアおめでとうございます！';
                    }
                    if (board && !board.querySelector('.puzzle-result-link-btn')) {
                        const resultButton = document.createElement('a');
                        resultButton.href = `game_result.php?time=${encodeURIComponent(clearTime)}&miss=${missCount}&game=pazul`;
                        resultButton.className = 'puzzle-result-link-btn';
                        resultButton.textContent = '結果画面に移動';
                        board.appendChild(resultButton);
                    }
                    return;
                }

                help.textContent = 'ピースを選んで、盤面のマスをクリックしてください。';
            });
        });
    </script>
</body>
</html>