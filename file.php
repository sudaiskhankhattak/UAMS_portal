<?php
// Serves stored files only to users allowed to see them.
//   file.php?type=lecture&id=N | material&id=N | submission&id=N | photo&id=USER_ID
require_once "config/auth.php";
requireLogin();

$type = $_GET["type"] ?? "";
$id = (int)($_GET["id"] ?? 0);
$role = $_SESSION["role"];
$userId = (int)$_SESSION["user_id"];

$row = null;
$allowed = false;
$inline = false;

if ($type === "lecture") {
    $stmt = $pdo->prepare("SELECT * FROM lectures WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $name = $row["title"];
        $path = $row["file_path"];
        $teacherId = teacherIdForUser($userId);
        $allowed = $role === "admin"
            || ($role === "teacher" && $teacherId === (int)$row["teacher_id"])
            || ($role === "student" && studentIsEnrolled($userId, (int)$row["course_id"]));
    }
} elseif ($type === "material") {
    $stmt = $pdo->prepare("SELECT * FROM assignments WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $name = $row["title"];
        $path = $row["file_path"];
        $teacherId = teacherIdForUser($userId);
        $allowed = $role === "admin"
            || ($role === "teacher" && $teacherId === (int)$row["teacher_id"])
            || ($role === "student" && studentIsEnrolled($userId, (int)$row["course_id"]));
    }
} elseif ($type === "submission") {
    $stmt = $pdo->prepare(
        "SELECT sub.file_path, a.title, a.teacher_id, st.user_id
         FROM submissions sub
         JOIN assignments a ON a.id = sub.assignment_id
         JOIN students st ON st.id = sub.student_id
         WHERE sub.id = ?"
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $name = $row["title"] . " submission";
        $path = $row["file_path"];
        $teacherId = teacherIdForUser($userId);
        $allowed = $role === "admin"
            || ($role === "teacher" && $teacherId === (int)$row["teacher_id"])
            || (int)$row["user_id"] === $userId;
    }
} elseif ($type === "photo") {
    $stmt = $pdo->prepare("SELECT full_name, photo_path FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $name = "photo";
        $path = $row["photo_path"];
        $inline = true;
        $allowed = $role === "admin" || $id === $userId;
    }
}

$full = (!empty($path)) ? realpath(STORAGE_DIR . "/" . $path) : false;
$storageRoot = realpath(STORAGE_DIR);

if (!$row || !$allowed || !$full || !$storageRoot || strpos($full, $storageRoot) !== 0 || !is_file($full)) {
    http_response_code(404);
    exit("File not found.");
}

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$safeName = trim(preg_replace('/[^A-Za-z0-9 _-]+/', "", $name)) ?: "file";

header("Content-Type: " . mimeFor($path));
header("Content-Length: " . filesize($full));
header("Content-Disposition: " . ($inline ? "inline" : "attachment") . '; filename="' . $safeName . "." . $ext . '"');
header("X-Content-Type-Options: nosniff");
readfile($full);
exit;

function studentIsEnrolled(int $userId, int $courseId): bool {
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT 1 FROM enrollments e JOIN students s ON s.id = e.student_id
         WHERE s.user_id = ? AND e.course_id = ? AND e.status = 'approved'"
    );
    $stmt->execute([$userId, $courseId]);
    return (bool)$stmt->fetchColumn();
}
