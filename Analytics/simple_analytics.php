<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simple Analytics Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .card { border: 1px solid #ddd; padding: 20px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; border-color: #c3e6cb; }
        .error { background: #f8d7da; border-color: #f5c6cb; }
        .chart-container { width: 100%; height: 300px; border: 1px solid #ddd; margin: 10px 0; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <h1>Simple Analytics Test</h1>
    
    <?php
    try {
        // Get basic data
        $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
        $totalInmates = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM bookings");
        $totalBookings = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM medical_records");
        $totalMedical = $result->fetch_assoc()['total'];
        
        // Get gender data
        $result = $conn->query("SELECT gender, COUNT(*) as count FROM inmates WHERE status != 'Archived' GROUP BY gender");
        $genderData = [];
        while ($row = $result->fetch_assoc()) {
            $genderData[] = $row;
        }
        
        // Get crime data
        $result = $conn->query("SELECT charge as crime, COUNT(*) as count FROM bookings WHERE status != 'Archived' AND charge IS NOT NULL GROUP BY charge ORDER BY count DESC LIMIT 5");
        $crimeData = [];
        while ($row = $result->fetch_assoc()) {
            $crimeData[] = $row;
        }
        
        echo "<div class='card success'>";
        echo "<h2>Database Connection: ✅ Working</h2>";
        echo "<p>Total Inmates: $totalInmates</p>";
        echo "<p>Total Bookings: $totalBookings</p>";
        echo "<p>Total Medical Records: $totalMedical</p>";
        echo "</div>";
        
        if ($totalInmates > 0) {
            echo "<div class='card'>";
            echo "<h2>Inmate Population Analytics</h2>";
            echo "<div class='chart-container'>";
            echo "<canvas id='genderChart'></canvas>";
            echo "</div>";
            echo "</div>";
            
            echo "<div class='card'>";
            echo "<h2>Crime Analytics</h2>";
            echo "<div class='chart-container'>";
            echo "<canvas id='crimeChart'></canvas>";
            echo "</div>";
            echo "</div>";
        } else {
            echo "<div class='card error'>";
            echo "<h2>No Data Found</h2>";
            echo "<p>Add some inmate data to see analytics. Go to Inmate Management to add test data.</p>";
            echo "</div>";
        }
        
    } catch (Exception $e) {
        echo "<div class='card error'>";
        echo "<h2>Error: " . $e->getMessage() . "</h2>";
        echo "</div>";
    }
    ?>
    
    <script>
    console.log('Simple Analytics loaded');
    
    // Gender Chart
    const genderCtx = document.getElementById('genderChart');
    if (genderCtx) {
        const genderData = <?php echo json_encode($genderData); ?>;
        new Chart(genderCtx, {
            type: 'doughnut',
            data: {
                labels: genderData.map(item => item.gender),
                datasets: [{
                    data: genderData.map(item => item.count),
                    backgroundColor: ['#3498db', '#e74c3c', '#f39c12']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Inmate Gender Distribution'
                    }
                }
            }
        });
    }
    
    // Crime Chart
    const crimeCtx = document.getElementById('crimeChart');
    if (crimeCtx) {
        const crimeData = <?php echo json_encode($crimeData); ?>;
        new Chart(crimeCtx, {
            type: 'bar',
            data: {
                labels: crimeData.map(item => item.crime),
                datasets: [{
                    label: 'Count',
                    data: crimeData.map(item => item.count),
                    backgroundColor: '#e74c3c'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'Top Crimes'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
    
    console.log('Charts created successfully');
    </script>
    
    <div class='card'>
        <h2>Debug Information</h2>
        <p>If you see charts above, the analytics system is working!</p>
        <p>If not, check the browser console (F12) for errors.</p>
        <p><a href="debug_analytics.php">Run Full Debug Test</a></p>
        <p><a href="analytics_content.php">Go to Full Analytics</a></p>
    </div>
</body>
</html>
