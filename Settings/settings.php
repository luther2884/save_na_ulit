<?php
session_start();
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    http_response_code(403);
    exit('Forbidden');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings</title>
    <link rel="stylesheet" href="../Assets/css/Settings.css">
</head>
<body>
    <div class="settings-container">
        <h1>System Settings</h1>
        <form id="settings-form">
            <button type="button" class="back-btn" onclick="window.location.href='../Dashboard/dashboard.php'">← Back to Dashboard</button>
            <div class="setting-item">
                <label for="dark-mode-toggle">Dark Mode</label>
                <input type="checkbox" id="dark-mode-toggle" name="dark_mode">
            </div>
            <div class="setting-item">
                <label for="dashboard-refresh">Auto Refresh Dashboard</label>
                <input type="checkbox" id="dashboard-refresh" name="dashboard_refresh">
            </div>
            <div class="setting-item">
                <label for="records-per-page">Records Per Page</label>
                <select id="records-per-page" name="records_per_page">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
            <button type="submit" class="save-btn">Save Settings</button>
        </form>
        <div id="settings-message"></div>
    </div>
    <script src="../Assets/js/Settings.js"></script>
</body>
</html>
