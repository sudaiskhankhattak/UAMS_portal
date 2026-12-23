<?php
require_once "config/auth.php";
requireLogin();

$role = $_SESSION["role"];

$dashboards = [
    "admin" => "admin/dashboard.php",
    "student" => "student/dashboard.php",
    "teacher" => "teacher/dashboard.php",
    "advisor" => "advisor/dashboard.php",
    "coordinator" => "coordinator/dashboard.php",
    "registrar" => "registrar/dashboard.php"
];

if (!isset($dashboards[$role])) {
    http_response_code(403);
    exit("Invalid user role.");
}

if (is_file(__DIR__ . "/" . $dashboards[$role])) {
    header("Location: " . $dashboards[$role]);
    exit;
}

// The registrar area is not part of this release.
http_response_code(501);
$pageTitle = "Dashboard unavailable";
require_once "includes/header.php";
require_once "includes/sidebar.php";
?>

<div class="col-md-10 dashboard-content">
    <h2 class="page-title">Dashboard not available</h2>
    <p>The <?= e(ucfirst($role)) ?> dashboard is not part of this release.</p>
</div>

<?php require_once "includes/footer.php"; ?>
