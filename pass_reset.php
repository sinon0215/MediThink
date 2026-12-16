<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$error = '';
$step = 1; // 1: メールアドレス, 2: 秘密の質問, 3: 新しいパスワード
$email = '';
$secret_question = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $host = 'localhost';
    $dbname = 'medithink_db';
    $username = 'medithink_admin';
    $db_password = 'MediThink123!';

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $db_password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // ステップ1：メールアドレスの確認
        if ($action === 'check_email') {
            // 前回の途中経過を消す（別のアカウントに認証済みが引き継がれないように）
            unset($_SESSION['reset_user_id'], $_SESSION['reset_question'], $_SESSION['reset_verified']);

            $email = trim($_POST['email'] ?? '');

            if ($email === '') {
                $error = 'メールアドレスを入力してください。';
            } else {
                $stmt = $pdo->prepare("SELECT id, secret_question FROM users WHERE email = :email");
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    $error = '入力されたメールアドレスは登録されていません。';
                } elseif (empty($user['secret_question'])) {
                    $error = 'このアカウントには秘密の質問が設定されていません。管理者にお問い合わせください。';
                } else {
                    $_SESSION['reset_user_id'] = $user['id'];
                    $_SESSION['reset_question'] = $user['secret_question'];
                    $secret_question = $user['secret_question'];
                    $step = 2;
                }
            }
        }
        // ステップ2：秘密の質問の答え合わせ
        elseif ($action === 'check_answer' && isset($_SESSION['reset_user_id'])) {
            $secret_answer = trim($_POST['secret_answer'] ?? '');

            $stmt = $pdo->prepare("SELECT secret_answer FROM users WHERE id = :id");
            $stmt->execute([':id' => $_SESSION['reset_user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && $secret_answer !== '' && $secret_answer === $user['secret_answer']) {
                $_SESSION['reset_verified'] = true;
                $step = 3;
            } else {
                $error = '秘密の質問の答えが間違っています。';
                $secret_question = $_SESSION['reset_question'] ?? '';
                $step = 2;
            }
        }
        // ステップ3：新しいパスワードの保存（ステップ2を通過した場合のみ）
        elseif ($action === 'reset_password'
            && isset($_SESSION['reset_user_id'])
            && !empty($_SESSION['reset_verified'])) {

            $new_password = $_POST['password'] ?? '';
            $confirm_password = $_POST['password_confirm'] ?? '';
            $step = 3;

            if ($new_password === '' || $confirm_password === '') {
                $error = '新しいパスワードを2回入力してください。';
            } elseif (strlen($new_password) < 6) {
                $error = 'パスワードは6文字以上で入力してください。';
            } elseif ($new_password !== $confirm_password) {
                $error = 'パスワードが一致しません。';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
                $stmt->execute([
                    ':password' => password_hash($new_password, PASSWORD_DEFAULT),
                    ':id' => $_SESSION['reset_user_id']
                ]);

                unset($_SESSION['reset_user_id'], $_SESSION['reset_question'], $_SESSION['reset_verified']);
                $_SESSION['flash_message'] = 'パスワードを再設定しました。新しいパスワードでログインしてください。';
                header('Location: login.php');
                exit;
            }
        } else {
            $error = 'もう一度最初からやり直してください。';
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'データベースエラーが発生しました。';
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediThink | パスワード再設定</title>
    <link rel="stylesheet" href="./common/common/css/style.css">
</head>
<body class="login-body">
    <main class="login-page">
        <section class="info flex-fill" aria-label="MediThink パスワード再設定画面">
            <div class="logo" aria-label="MediThink">
                <img src="./image/logo.png" height="350px">
            </div>
            <h1 class="title-label">パスワード再設定画面</h1>
        </section>

        <section class="container flex-fill">
            <form class="login-form" action="pass_reset.php" method="post">

                <?php if ($step === 1): ?>
                    <input type="hidden" name="action" value="check_email">
                    <div class="form-group">
                        <label class="form-input-label" for="email">登録メールアドレス</label>
                        <input class="form-input" type="email" id="email" name="email"
                            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                            autocomplete="email" required>
                    </div>
                    <button class="primary-btn" type="submit">次へ</button>

                <?php elseif ($step === 2): ?>
                    <input type="hidden" name="action" value="check_answer">
                    <div class="form-group">
                        <label class="form-input-label" for="secret_answer">
                            秘密の質問：<?= htmlspecialchars($secret_question, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <input class="form-input" type="text" id="secret_answer" name="secret_answer"
                            placeholder="例: 19950401" maxlength="8" inputmode="numeric" required>
                    </div>
                    <button class="primary-btn" type="submit">次へ</button>

                <?php else: ?>
                    <input type="hidden" name="action" value="reset_password">
                    <div class="form-group">
                        <label class="form-input-label" for="password">新しいパスワード（6文字以上）</label>
                        <input class="form-input" type="password" id="password" name="password"
                            autocomplete="new-password" minlength="6" required>
                    </div>
                    <label class="checkbox-row">
                        <input class="checkbox-input show-password" type="checkbox" data-target="password">
                        <span class="checkbox-label">パスワードを表示する</span>
                    </label>
                    <div class="form-group">
                        <label class="form-input-label" for="password_confirm">確認用パスワード</label>
                        <input class="form-input" type="password" id="password_confirm" name="password_confirm"
                            autocomplete="new-password" minlength="6" required>
                    </div>
                    <label class="checkbox-row">
                        <input class="checkbox-input show-password" type="checkbox" data-target="password_confirm">
                        <span class="checkbox-label">パスワードを表示する</span>
                    </label>
                    <button class="primary-btn" type="submit"
                        style="background-color: #8ebde8; color: #ffffff;">パスワードを再設定</button>
                    <a class="primary-btn" href="pass_reset.php"
                        style="display: flex; align-items: center; justify-content: center; text-decoration: none;">戻る</a>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <p class="error-message" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

                <?php if ($step !== 3): ?>
                <nav class="login-links" aria-label="ログイン関連リンク">
                    <a class="link" href="login.php">ログインはこちら</a>
                </nav>
                <nav class="signup-links" aria-label="新規登録リンク">
                    <a class="link" href="signup.php">新規登録はこちら</a>
                </nav>
                <?php endif; ?>
            </form>
        </section>
    </main>

    <script>
        // チェックした欄だけ表示を切り替える
        document.querySelectorAll('.show-password').forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                document.getElementById(checkbox.dataset.target).type =
                    checkbox.checked ? 'text' : 'password';
            });
        });
    </script>
</body>
</html>