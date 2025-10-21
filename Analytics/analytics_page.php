<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: ../Auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Analytics | Jail Management System</title>
    <link rel="stylesheet" href="../Assets/css/dashboard.css" />
    <link rel="stylesheet" href="../Assets/css/EnhancedSidebar.css" />
    <link rel="stylesheet" href="../Assets/css/Analytics.css" />
    <script src="https://kit.fontawesome.com/aa6d55bc68.js" crossorigin="anonymous"></script>
</head>
<body>
    <?php include __DIR__ . '/../Includes/sidebar.php'; ?>

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <header class="header-container">
        <div class="sidebar-toggle-btn" id="sidebarToggle">
            <img src="../Assets/images/hamburger.png" height="20" width="20" alt="Toggle Sidebar">
        </div>
        <div class="head-logo">
            <img src="../Assets/images/pnp-main-logo.png" alt="logo" />
            <span class="logo-text">Caloocan Police Jail Management System</span>
        </div>
    </header>

    <section id="main-content" class="main-content-container">
        <?php include __DIR__ . '/analytics_fragment.php'; ?>
    </section>

    <script src="../Assets/js/EnhancedSidebar.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    <script src="../Assets/js/ComprehensiveAnalytics.js"></script>
</body>
</html>


