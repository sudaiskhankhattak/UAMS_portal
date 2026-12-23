<?php
// Creates the first administrator. Command line only.
//
//   php setup_admin.php <username> <email> <password (at least 8 characters)>

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Forbidden. Run this script from the command line.");
}

require_once __DIR__ . "/config/database.php";

$username = trim($argv[1] ?? "");
$email = trim($argv[2] ?? "");
$password = (string)($argv[3] ?? "");

if ($username === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    fwrite(STDERR, "Usage: php setup_admin.php <username> <email> <password (at least 8 characters)>\n");
    exit(1);
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
$stmt->execute([$username, $email]);

if ($stmt->fetch()) {
    fwrite(STDERR, "An account with that username or email already exists.\n");
    exit(1);
}

$pdo->prepare(
    "INSERT INTO users (full_name, email, username, password, role)
     VALUES ('System Administrator', ?, ?, ?, 'admin')"
)->execute([$email, $username, password_hash($password, PASSWORD_DEFAULT)]);

echo "Admin account created. Username: $username\n";
