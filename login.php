<?php
require_once "config/auth.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    requireCsrf();

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT id, full_name, password, role, must_change_password
         FROM users WHERE username = ? AND status = 'active'"
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = (int)$user["id"];
        $_SESSION["name"] = $user["full_name"];
        $_SESSION["role"] = $user["role"];
        $_SESSION["must_change_password"] = (bool)$user["must_change_password"];
        $_SESSION["show_login_popups"] = true; // announcements + missing documents, once per sign-in

        header("Location: dashboard.php");
        exit;
    }

    $error = "Invalid username or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | UAMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="portal-login-bg">

<div class="portal-login">
    <div class="portal-login-head">
        <?php if (UNI_NAME !== ""):
            // University name → first word, middle words (highlighted), last word.
            $nameParts = explode(" ", UNI_NAME);
            $nameLast = count($nameParts) > 1 ? array_pop($nameParts) : "";
            $nameFirst = array_shift($nameParts);
        ?>
            <h1><?= e($nameFirst) ?> <span><?= e(implode(" ", $nameParts)) ?></span> <?= e($nameLast) ?></h1>
        <?php endif; ?>
        <?php if (UNI_CAMPUS !== ""): ?>
            <div class="campus">• <?= e(UNI_CAMPUS) ?> •</div>
        <?php endif; ?>
        <div class="bar"></div>
        <div class="portal-label">STUDENT PORTAL</div>
    </div>

    <div class="portal-login-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="id-preview" id="idPreview"><?= e($_POST["username"] ?? "") ?></div>

        <form method="POST">
            <?= csrfField() ?>

            <label class="form-label fw-bold">Roll No / Username</label>
            <input type="text" name="username" id="username" class="form-control mb-1" value="<?= e($_POST["username"] ?? "") ?>" placeholder="e.g. 24mdbcs657" required autofocus>
            <p class="form-text mb-3">Students: your registration number. Staff: your username.</p>

            <label class="form-label fw-bold">Password</label>
            <input type="password" name="password" class="form-control mb-4" required>

            <button class="btn-signin">Sign In</button>
        </form>

        <p class="text-center text-muted mt-4 mb-0 small">Accounts are created by the university administration.</p>
    </div>
</div>

<script>
document.getElementById("username").addEventListener("input", function () {
    document.getElementById("idPreview").textContent = this.value.toUpperCase();
});
</script>

</body>
</html>
