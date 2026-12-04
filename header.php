<link rel="stylesheet" href="./css/header.css">

<header class="medithink-header">
    <div class="medithink-logo-area">
        <div class="medithink-logo">
            <img src="image/small_logo.png"  alt="ロゴ">
        </div>
        <a class="medithink-logout-btn" href="logout.php">戻る</a>

        <a class="back-icon" id="header-button" href="javascript:history.back()">
            <img src="./image/svg/arrow_back.svg">
        </a>
    </div>
</header>
<?php include_once __DIR__ . '/medication_header_notice.php'; ?>
<script>

    const Path = location.pathname;
    const getPath = Path.split('/MediThink/').slice(1).join('/');

    const headerButton = document.getElementById('header-button');

    console.log('現在のURL:', Path);
    console.log('取得したパス:', getPath);
    console.log('ボタン要素:', headerButton);

    const headerButton = document.getElementById('header-button');
    if (headerButton) {
        headerButton.href = 'javascript:history.back()';
    }

</script>