const modal = document.getElementById("timeModal");
const hourWheel = document.getElementById("hourWheel");
const minuteWheel = document.getElementById("minuteWheel");
const hourList = document.getElementById("hourList");
const minuteList = document.getElementById("minuteList");
const modalTitle = document.getElementById("modalTitle");

const cells = document.querySelectorAll(".calendar tbody td");
const settingBtn = document.getElementById("settingBtn");

// 時刻選択の数字を作成
function createWheel(list, max) {
    for (let i = 0; i <= max; i++) {
        const item = document.createElement("div");

        item.className = "wheel-item";
        item.textContent = String(i).padStart(2, "0");

        list.appendChild(item);
    }
}

// 時と分の数字を作成
createWheel(hourList, 23);
createWheel(minuteList, 59);

// 選択中の時刻を取得
function getWheelValue(wheel) {
    const itemHeight = 44;
    const index = Math.round(wheel.scrollTop / itemHeight);

    return String(index).padStart(2, "0");
}

// 時刻が前後の設定と矛盾していないか確認
function checkTimeOrder(cell, selectedTime) {
    const row = Math.floor(Array.from(cells).indexOf(cell) / 7);
    const column = Array.from(cells).indexOf(cell) % 7;


    const currentTime = selectedTime.split(":").map(Number);
    const currentMinutes = currentTime[0] * 60 + currentTime[1];

    // 同じ曜日の時刻を確認
    for (let i = 0; i < timings.length; i++) {
        if (i === row) continue;

        const targetCell = document.querySelector(
            `.calendar td[data-day="${colToDayOfWeek[column]}"][data-timing="${timings[i]}"]`
        );

        if (!targetCell || !targetCell.dataset.time) continue;

        const [hour, minute] = targetCell.dataset.time.split(":").map(Number);
        const targetMinutes = hour * 60 + minute;

        if (i < row && currentMinutes <= targetMinutes) {
            return false;
        }

        if (i > row && currentMinutes >= targetMinutes) {
            return false;
        }
    }

    return true;
}

// 指定した時刻までスクロール
function setWheelValue(wheel, value) {
    const itemHeight = 44;

    wheel.scrollTop = Number(value) * itemHeight;
}

// スクロール位置に合わせて選択中の数字を変更
function updateWheelSelection(wheel) {
    const itemHeight = 44;
    const index = Math.round(wheel.scrollTop / itemHeight);

    const items = wheel.querySelectorAll(".wheel-item");

    items.forEach((item, i) => {
        item.classList.toggle("selected", i === index);
    });
}

// スクロールしたときに選択状態を更新
hourWheel.addEventListener("scroll", function() {
    updateWheelSelection(hourWheel);
});

minuteWheel.addEventListener("scroll", function() {
    updateWheelSelection(minuteWheel);
});

// カレンダーの列順（0:月 〜 6:日）
const days = ["月曜日", "火曜日", "水曜日", "木曜日",
              "金曜日", "土曜日", "日曜日"];
const timingLabels = ["朝", "昼", "夜", "寝る前"];
const timings = ["morning", "noon", "evening", "bedtime"];

// 列インデックス（0:月〜6:日） → save_schedule.php の day_of_week（0:日〜6:土）
const colToDayOfWeek = [1, 2, 3, 4, 5, 6, 0];
// DBの day_of_week（0:日〜6:土） → カレンダーの列インデックス（0:月〜6:日）
const dayOfWeekToCol = { 1: 0, 2: 1, 3: 2, 4: 3, 5: 4, 6: 5, 0: 6 };

// カレンダーのマスに時刻と食事区分を表示
function renderScheduleCell(cell) {
    const relationLabels = { before: "食前", after: "食後", between: "食間" };
    cell.replaceChildren();
    const timeText = document.createElement("span");
    timeText.textContent = cell.dataset.time || "";
    cell.appendChild(timeText);
    const relation = relationLabels[cell.dataset.mealRelation] || "";
    if (relation && cell.dataset.timing !== "bedtime") {
        const relationText = document.createElement("small");
        relationText.className = "meal-relation-label";
        relationText.textContent = relation;
        cell.appendChild(relationText);
    }
}

let selectedCell = null;
let hasUnsavedChanges = false;


// 各マスをクリックしたとき
cells.forEach((cell, index) => {
    const row = Math.floor(index / 7);
    const column = index % 7;

    cell.dataset.day = colToDayOfWeek[column];
    cell.dataset.timing = timings[row];

    cell.addEventListener("click", function() {
        selectedCell = this;

        modalTitle.textContent =
            days[column] + "・" + timingLabels[row] + "の時刻設定";

        const time = this.dataset.time || "08:00";

        // 朝・昼・夜のみ食事との関係を選択できる
        const mealRelationArea = document.getElementById("mealRelationArea");
        const mealRelationSelect = document.getElementById("mealRelationSelect");
        const isBedtime = this.dataset.timing === "bedtime";
        mealRelationArea.hidden = isBedtime;
        mealRelationSelect.value = this.dataset.mealRelation || "";
        updateMealRelationButtons();
        const [hour, minute] = time.split(":");

        setWheelValue(hourWheel, hour);
        setWheelValue(minuteWheel, minute);
        updateWheelSelection(hourWheel);
        updateWheelSelection(minuteWheel);

        modal.style.display = "flex";
    });
});

// 決定ボタン（画面だけ変更）
document.getElementById("saveBtn").addEventListener("click", function() {

    if (selectedCell) {
        const hour = getWheelValue(hourWheel);
        const minute = getWheelValue(minuteWheel);

        const selectedTime = hour + ":" + minute;
        // 00:00は設定できない
        if (selectedTime === "00:00") {
            alert("00:00は設定できません。00:01以降を選択してください。");
            return;
        }


        // 時刻の順番をチェック
        if (!checkTimeOrder(selectedCell, selectedTime)) {
            alert("前の時間より遅く、次の時間より早い時刻を設定してください。");
            return;
        }

        selectedCell.dataset.time = selectedTime;
        const mealRelationSelect = document.getElementById("mealRelationSelect");
        if (selectedCell.dataset.timing !== "bedtime" && mealRelationSelect.value) {
            selectedCell.dataset.mealRelation = mealRelationSelect.value;
        } else {
            delete selectedCell.dataset.mealRelation;
        }
        renderScheduleCell(selectedCell);

        hasUnsavedChanges = true;
    }

    modal.style.display = "none";
});

// 削除ボタン（画面だけ変更）
document.getElementById("deleteBtn").addEventListener("click", function() {
    if (selectedCell) {
        selectedCell.textContent = "";
        delete selectedCell.dataset.time;
        delete selectedCell.dataset.mealRelation;

        hasUnsavedChanges = true;
    }

    modal.style.display = "none";
});

// キャンセルボタン
document.getElementById("cancelBtn").addEventListener("click", function() {
    modal.style.display = "none";
});

// モーダル外をクリックしたとき
modal.addEventListener("click", function(event) {
    if (event.target === modal) {
        modal.style.display = "none";
    }
});

// 「設定する」ボタン（そのまま save_schedule.php に保存）
// 「設定する」ボタン（そのまま save_schedule.php に保存）
settingBtn.addEventListener("click", async function() {

    const schedules = [];

    cells.forEach(cell => {
        if (cell.dataset.time) {
            schedules.push({
                day_of_week: Number(cell.dataset.day),
                medication_timing: cell.dataset.timing,
                scheduled_time: cell.dataset.time,
                meal_relation: cell.dataset.timing === "bedtime"
                    ? null
                    : (cell.dataset.mealRelation || null)
            });
        }
    });

    // 0件なら保存しない
    if (schedules.length === 0) {
        alert("お薬の時間を設定してね！");
        return;
    }

    // 設定内容の確認
    if (!confirm("この内容で設定しますか？")) {
        return;
    }

    settingBtn.disabled = true;

    try {
        const response = await fetch("save_schedule.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                schedules: schedules
            })
        });

        const result = await response.json();
        console.log("保存結果:", result);

        if (response.ok && result.success) {
            hasUnsavedChanges = false;

            // 設定完了ポップアップを表示
            document.getElementById("completeModal").style.display = "flex";

        } else {
            alert(result.message || "保存に失敗しました。");
        }
    } catch (error) {
        console.error(error);
        alert("通信エラーが発生しました。");
    } finally {
        settingBtn.disabled = false;
    }
});

// ページを開いたときDBから読み込む
async function loadSchedules() {
    try {
        const response = await fetch("get_schedule.php");
        const result = await response.json();

        if (response.ok && result.success && Array.isArray(result.schedules)) {
            result.schedules.forEach(schedule => {
                const day = Number(schedule.day_of_week);
                const timing = schedule.medication_timing;

                const timingIndex = timings.indexOf(timing);
                const column = dayOfWeekToCol[day];

                if (timingIndex === -1 || column === undefined) {
                    return;
                }

                const index = timingIndex * 7 + column;
                const cell = cells[index];

                if (cell && schedule.scheduled_time) {
                    cell.dataset.time = String(schedule.scheduled_time).substring(0, 5);
                    if (schedule.meal_relation) {
                        cell.dataset.mealRelation = schedule.meal_relation;
                    } else {
                        delete cell.dataset.mealRelation;
                    }
                    renderScheduleCell(cell);
                }
            });
        }
    } catch (error) {
        console.error(error);
        alert("設定の読み込みに失敗しました。");
    }
}

loadSchedules();

// ホームに戻るときの未保存確認
const logoutBtn = document.querySelector(".medithink-logout-btn");
if (logoutBtn) {
    logoutBtn.addEventListener("click", function(event) {
        if (hasUnsavedChanges) {
            const answer = confirm(
                "変更した内容が保存されていません。\nホームに戻ってもよろしいですか？"
            );

            if (!answer) {
                event.preventDefault();
            }
        }
    });
}

// 設定完了ポップアップの「閉じる」
document.getElementById("closeCompleteBtn").addEventListener("click", function() {
    document.getElementById("completeModal").style.display = "none";
});

// 設定完了ポップアップの「ホーム画面へ」
document.getElementById("homeCompleteBtn").addEventListener("click", function() {
    window.location.href = "home.php";
});

// 食前・食後・食間の選択ボタンを同期
const mealRelationSelectElement = document.getElementById("mealRelationSelect");
const mealRelationOptionButtons = document.querySelectorAll(".meal-relation-option");

function updateMealRelationButtons() {
    mealRelationOptionButtons.forEach(button => {
        const isSelected = button.dataset.mealValue === mealRelationSelectElement.value;
        button.setAttribute("aria-pressed", String(isSelected));
    });
}

mealRelationOptionButtons.forEach(button => {
    button.addEventListener("click", function() {
        mealRelationSelectElement.value = this.dataset.mealValue;
        updateMealRelationButtons();
    });
});
