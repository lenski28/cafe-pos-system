<?php
require_once __DIR__ . '/../helpers.php';
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$isAdmin = ($user['role'] ?? '') === 'Admin';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-pos sticky-top no-print">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="dashboard.php">
            <img src="<?= STORE_LOGO ?>" alt="" width="30" height="30"> <?= STORE_NAME ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="pos.php"><i class="bi bi-grid-3x3-gap"></i> POS</a></li>
                <li class="nav-item"><a class="nav-link" href="cash.php"><i class="bi bi-cash-stack"></i> Cash</a></li>
                <li class="nav-item"><a class="nav-link" href="receipts.php"><i class="bi bi-receipt"></i> Receipts</a></li>
                <?php if ($isAdmin): ?>
                    <li class="nav-item"><a class="nav-link" href="categories.php"><i class="bi bi-tags"></i> Categories</a></li>
                    <li class="nav-item"><a class="nav-link" href="menu.php"><i class="bi bi-cup-hot"></i> Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                    <li class="nav-item"><a class="nav-link" href="users.php"><i class="bi bi-people"></i> Users</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-3 text-white small">
                <span><?= e($user['full_name'] ?? '') ?> (<?= e($user['role'] ?? '') ?>)</span>
                <a class="btn btn-outline-light btn-sm" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </div>
</nav>
<main class="container-fluid py-4">
