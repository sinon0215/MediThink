(() => {
    const preview = document.getElementById("modalMedicationImagePreview");
    const status = document.getElementById("modalMedicationImageStatus");
    const input = document.getElementById("modalMedicationImageInput");
    const deleteButton = document.getElementById("modalMedicationImageDelete");

    if (!preview || !status || !input || !deleteButton) return;

    let selectedTiming = null;

    async function requestImages(options = {}) {
        const response = await fetch("medication_images.php", {
            credentials: "same-origin",
            ...options
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || "画像の処理に失敗しました。");
        }
        return result;
    }

    function showImage(path) {
        if (path) {
            preview.src = path + "?v=" + Date.now();
            preview.hidden = false;
            status.textContent = "画像を登録済みです";
            deleteButton.hidden = false;
        } else {
            preview.removeAttribute("src");
            preview.hidden = true;
            status.textContent = "画像は登録されていません";
            deleteButton.hidden = true;
        }
    }

    async function loadSelectedImage() {
        if (!selectedTiming) return;
        status.textContent = "画像を読み込み中...";
        try {
            const result = await requestImages();
            showImage(result.images[selectedTiming] || "");
        } catch (error) {
            console.error(error);
            status.textContent = "画像を読み込めませんでした";
        }
    }

    window.addEventListener("medication-timing-selected", event => {
        selectedTiming = event.detail.timing;
        input.value = "";
        loadSelectedImage();
    });

    input.addEventListener("change", async () => {
        const file = input.files && input.files[0];
        if (!file || !selectedTiming) return;

        if (!["image/jpeg", "image/png", "image/gif", "image/webp"].includes(file.type)) {
            alert("JPEG・PNG・GIF・WEBP形式の画像を選択してください。");
            input.value = "";
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            alert("画像は5MB以下にしてください。");
            input.value = "";
            return;
        }

        const formData = new FormData();
        formData.append("action", "upload");
        formData.append("timing", selectedTiming);
        formData.append("medication_image", file);

        try {
            status.textContent = "画像を登録中...";
            const result = await requestImages({ method: "POST", body: formData });
            showImage(result.image_path);
            alert("画像を登録しました！");
        } catch (error) {
            console.error(error);
            alert(error.message || "画像の登録に失敗しました。");
            loadSelectedImage();
        } finally {
            input.value = "";
        }
    });

    deleteButton.addEventListener("click", async () => {
        if (!selectedTiming || !confirm("この時間帯の薬の画像を削除しますか？")) return;

        const formData = new FormData();
        formData.append("action", "delete");
        formData.append("timing", selectedTiming);

        try {
            await requestImages({ method: "POST", body: formData });
            showImage("");
            alert("画像を削除しました。");
        } catch (error) {
            console.error(error);
            alert(error.message || "画像の削除に失敗しました。");
        }
    });
})();
