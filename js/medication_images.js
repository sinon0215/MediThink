(() => {
    const cards = document.querySelectorAll(".medication-image-card");
    if (!cards.length) return;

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

    function updateCard(card, imagePath) {
        const preview = card.querySelector(".medication-image-preview");
        const status = card.querySelector(".medication-image-status");
        const deleteButton = card.querySelector(".medication-image-delete");

        if (imagePath) {
            preview.src = imagePath + "?v=" + Date.now();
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

    async function loadImages() {
        const result = await requestImages();
        cards.forEach(card => {
            updateCard(card, result.images[card.dataset.timing] || "");
        });
    }

    cards.forEach(card => {
        const timing = card.dataset.timing;
        const input = card.querySelector(".medication-image-input");
        const deleteButton = card.querySelector(".medication-image-delete");

        input.addEventListener("change", async () => {
            const file = input.files && input.files[0];
            if (!file) return;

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
            formData.append("timing", timing);
            formData.append("medication_image", file);

            try {
                const result = await requestImages({
                    method: "POST",
                    body: formData
                });
                updateCard(card, result.image_path);
                alert("画像を登録しました！");
            } catch (error) {
                console.error(error);
                alert(error.message || "画像の登録に失敗しました。");
            } finally {
                input.value = "";
            }
        });

        deleteButton.addEventListener("click", async () => {
            if (!confirm("この時間帯の薬の画像を削除しますか？")) return;

            const formData = new FormData();
            formData.append("action", "delete");
            formData.append("timing", timing);

            try {
                await requestImages({ method: "POST", body: formData });
                updateCard(card, "");
                alert("画像を削除しました。");
            } catch (error) {
                console.error(error);
                alert(error.message || "画像の削除に失敗しました。");
            }
        });
    });

    loadImages().catch(error => {
        console.error(error);
        alert("登録済み画像の読み込みに失敗しました。");
    });
})();
