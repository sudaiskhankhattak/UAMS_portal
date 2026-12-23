<?php
require_once "config/auth.php";
requireLogin();

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    requireCsrf();

    $current = $_POST["current_password"] ?? "";
    $new = $_POST["new_password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$_SESSION["user_id"]]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        $errors[] = "Your current password is not correct.";
    } elseif (strlen($new) < 8) {
        $errors[] = "The new password must be at least 8 characters.";
    } elseif ($new !== $confirm) {
        $errors[] = "The new passwords do not match.";
    } elseif ($new === $current) {
        $errors[] = "Choose a password that is different from the current one.";
    }

    if (!$errors) {
        $pdo->prepare("UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?")
            ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION["user_id"]]);
        $_SESSION["must_change_password"] = false;
        flash("success", "Your password has been updated.");
        redirect("/dashboard.php");
    }
}

$pageTitle = "Change password";
require_once "includes/header.php";
require_once "includes/sidebar.php";
?>

<div class="col-md-10 dashboard-content">

    <h2 class="page-title">Change password</h2>

    <?php if (!empty($_SESSION["must_change_password"])): ?>
        <div class="alert alert-warning">You must choose a new password before you continue.</div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="POST" class="stat-card" style="max-width: 520px;">
        <?= csrfField() ?>

        <label class="form-label">Current password</label>
        <input type="password" name="current_password" class="form-control mb-3" required>

        <label class="form-label">New password (at least 8 characters)</label>
        <input type="password" name="new_password" class="form-control mb-3" minlength="8" required>

        <label class="form-label">Confirm new password</label>
        <input type="password" name="confirm_password" class="form-control mb-3" minlength="8" required>

        <button class="btn btn-primary">Update password</button>
    </form>

</div>

<?php require_once "includes/footer.php"; ?>
