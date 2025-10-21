<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

// Start session and check authentication
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/../Includes/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'get_dashboard_stats':
        getDashboardStats();
        break;
    case 'get_inmate_analytics':
        getInmateAnalytics();
        break;
    case 'get_staff_analytics':
        getStaffAnalytics();
        break;
    case 'get_visitor_analytics':
        getVisitorAnalytics();
        break;
    case 'get_event_analytics':
        getEventAnalytics();
        break;
    case 'get_security_analytics':
        getSecurityAnalytics();
        break;
    case 'get_medical_analytics':
        getMedicalAnalytics();
        break;
    case 'get_occupancy_trends':
        getOccupancyTrends();
        break;
    case 'get_incident_reports':
        getIncidentReports();
        break;
    case 'get_release_forecasts':
        getReleaseForecasts();
        break;
    case 'get_staff_performance':
        getStaffPerformance();
        break;
    case 'get_kpi_summary':
        getKPISummary();
        break;
    case 'get_inmate_trends':
        getInmateTrends();
        break;
    case 'get_sentence_occupancy':
        getSentenceOccupancy();
        break;
    case 'get_crime_booking_analytics':
        getCrimeBookingAnalytics();
        break;
    case 'get_health_analytics':
        getHealthAnalytics();
        break;
    case 'get_visitor_event_insights':
        getVisitorEventInsights();
        break;
    case 'get_staff_incidents':
        getStaffIncidents();
        break;
    case 'get_advanced_analytics':
        getAdvancedAnalytics();
        break;
    case 'export_report':
        exportReport();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getDashboardStats() {
    global $conn;
    
    try {
        $stats = [];
        
        // Total counts
        $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
        $stats['total_inmates'] = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM staff WHERE status = 'Active'");
        $stats['total_staff'] = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM visitors WHERE DATE(check_in_time) = CURDATE()");
        $stats['todays_visitors'] = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM events WHERE event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
        $stats['upcoming_events'] = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM cells");
        $stats['total_cells'] = $result->fetch_assoc()['total'];
        
        $result = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE DATE(booked_at) = CURDATE()");
        $stats['todays_bookings'] = $result->fetch_assoc()['total'];
        
        // Occupancy rate
        $result = $conn->query("SELECT 
            (SELECT SUM(current_occupancy) FROM cells) as occupied,
            (SELECT SUM(capacity) FROM cells) as total_capacity");
        $occupancy = $result->fetch_assoc();
        $stats['occupancy_rate'] = $occupancy['total_capacity'] > 0 ? 
            round(($occupancy['occupied'] / $occupancy['total_capacity']) * 100, 1) : 0;
        
        // Average stay
        $result = $conn->query("SELECT AVG(DATEDIFF(CURDATE(), date_admitted)) as avg_stay FROM inmates WHERE status = 'Active'");
        $stats['average_stay'] = round($result->fetch_assoc()['avg_stay'] ?? 0);
        
        // Recent activities count
        $result = $conn->query("SELECT COUNT(*) as total FROM notifications WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $stats['recent_activities'] = $result->fetch_assoc()['total'];
        
        echo json_encode(['success' => true, 'stats' => $stats]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getInmateAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // Crime distribution
        $crimeData = [];
        $result = $conn->query("SELECT crime, COUNT(*) as count FROM inmates WHERE status != 'Archived' AND crime IS NOT NULL GROUP BY crime ORDER BY count DESC LIMIT 10");
        while ($row = $result->fetch_assoc()) {
            $crimeData[] = $row;
        }
        $analytics['crimeData'] = $crimeData;
        
        // Gender distribution
        $genderData = [];
        $result = $conn->query("SELECT gender, COUNT(*) as count FROM inmates WHERE status != 'Archived' GROUP BY gender");
        while ($row = $result->fetch_assoc()) {
            $genderData[] = $row;
        }
        $analytics['genderData'] = $genderData;
        
        // Age groups
        $ageGroups = ['<20' => 0, '20-29' => 0, '30-39' => 0, '40-49' => 0, '50+' => 0];
        $result = $conn->query("SELECT age FROM inmates WHERE status != 'Archived' AND age IS NOT NULL");
        while ($row = $result->fetch_assoc()) {
            $age = (int)$row['age'];
            if ($age < 20) $ageGroups['<20']++;
            elseif ($age < 30) $ageGroups['20-29']++;
            elseif ($age < 40) $ageGroups['30-39']++;
            elseif ($age < 50) $ageGroups['40-49']++;
            else $ageGroups['50+']++;
        }
        $analytics['ageGroups'] = $ageGroups;
        
        // Monthly trends (last 6 months)
        $monthlyTrends = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $result = $conn->query("SELECT COUNT(*) as count FROM inmates WHERE DATE_FORMAT(date_admitted, '%Y-%m') = '$month'");
            $monthlyTrends[] = [
                'month' => date('M Y', strtotime("-$i months")),
                'count' => $result->fetch_assoc()['count']
            ];
        }
        $analytics['monthlyTrends'] = $monthlyTrends;
        
        // Status distribution
        $statusData = [];
        $result = $conn->query("SELECT status, COUNT(*) as count FROM inmates GROUP BY status");
        while ($row = $result->fetch_assoc()) {
            $statusData[] = $row;
        }
        $analytics['statusData'] = $statusData;
        
        // Risk level distribution
        $riskData = [];
        $result = $conn->query("SELECT risk_level, COUNT(*) as count FROM inmates WHERE status != 'Archived' AND risk_level IS NOT NULL GROUP BY risk_level");
        while ($row = $result->fetch_assoc()) {
            $riskData[] = $row;
        }
        $analytics['riskData'] = $riskData;
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStaffAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // Department distribution
        $departmentData = [];
        $result = $conn->query("SELECT department, COUNT(*) as count FROM staff WHERE status = 'Active' AND department IS NOT NULL GROUP BY department");
        while ($row = $result->fetch_assoc()) {
            $departmentData[] = $row;
        }
        $analytics['departmentData'] = $departmentData;
        
        // Position distribution
        $positionData = [];
        $result = $conn->query("SELECT position, COUNT(*) as count FROM staff WHERE status = 'Active' AND position IS NOT NULL GROUP BY position");
        while ($row = $result->fetch_assoc()) {
            $positionData[] = $row;
        }
        $analytics['positionData'] = $positionData;
        
        // Shift distribution
        $shiftData = [];
        $result = $conn->query("SELECT shift_type, COUNT(*) as count FROM staff WHERE status = 'Active' AND shift_type IS NOT NULL GROUP BY shift_type");
        while ($row = $result->fetch_assoc()) {
            $shiftData[] = $row;
        }
        $analytics['shiftData'] = $shiftData;
        
        // Staff attendance (last 30 days)
        $attendanceData = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $result = $conn->query("SELECT COUNT(*) as count FROM staff_schedule WHERE schedule_date = '$date' AND status = 'Present'");
            $attendanceData[] = [
                'date' => date('M j', strtotime("-$i days")),
                'count' => $result->fetch_assoc()['count']
            ];
        }
        $analytics['attendanceData'] = $attendanceData;
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getVisitorAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // Daily visitor trends (last 30 days)
        $dailyTrends = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $result = $conn->query("SELECT COUNT(*) as count FROM visitors WHERE DATE(check_in_time) = '$date'");
            $dailyTrends[] = [
                'date' => date('M j', strtotime("-$i days")),
                'count' => $result->fetch_assoc()['count']
            ];
        }
        $analytics['dailyTrends'] = $dailyTrends;
        
        // Purpose distribution
        $purposeData = [];
        $result = $conn->query("SELECT purpose, COUNT(*) as count FROM visitors WHERE purpose IS NOT NULL GROUP BY purpose ORDER BY count DESC LIMIT 10");
        while ($row = $result->fetch_assoc()) {
            $purposeData[] = $row;
        }
        $analytics['purposeData'] = $purposeData;
        
        // Relationship distribution
        $relationshipData = [];
        $result = $conn->query("SELECT relationship_to_inmate, COUNT(*) as count FROM visitors WHERE relationship_to_inmate IS NOT NULL GROUP BY relationship_to_inmate ORDER BY count DESC");
        while ($row = $result->fetch_assoc()) {
            $relationshipData[] = $row;
        }
        $analytics['relationshipData'] = $relationshipData;
        
        // Age distribution
        $ageGroups = ['<18' => 0, '18-30' => 0, '31-50' => 0, '51-70' => 0, '70+' => 0];
        $result = $conn->query("SELECT age FROM visitors WHERE age IS NOT NULL");
        while ($row = $result->fetch_assoc()) {
            $age = (int)$row['age'];
            if ($age < 18) $ageGroups['<18']++;
            elseif ($age < 31) $ageGroups['18-30']++;
            elseif ($age < 51) $ageGroups['31-50']++;
            elseif ($age < 71) $ageGroups['51-70']++;
            else $ageGroups['70+']++;
        }
        $analytics['ageGroups'] = $ageGroups;
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getEventAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // Event type distribution
        $typeData = [];
        $result = $conn->query("SELECT event_type, COUNT(*) as count FROM events GROUP BY event_type");
        while ($row = $result->fetch_assoc()) {
            $typeData[] = $row;
        }
        $analytics['typeData'] = $typeData;
        
        // Monthly event trends
        $monthlyTrends = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $result = $conn->query("SELECT COUNT(*) as count FROM events WHERE DATE_FORMAT(event_date, '%Y-%m') = '$month'");
            $monthlyTrends[] = [
                'month' => date('M Y', strtotime("-$i months")),
                'count' => $result->fetch_assoc()['count']
            ];
        }
        $analytics['monthlyTrends'] = $monthlyTrends;
        
        // Status distribution
        $statusData = [];
        $result = $conn->query("SELECT status, COUNT(*) as count FROM events GROUP BY status");
        while ($row = $result->fetch_assoc()) {
            $statusData[] = $row;
        }
        $analytics['statusData'] = $statusData;
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getSecurityAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // Incident types
        $incidentTypes = [];
        $result = $conn->query("SELECT incident_type, COUNT(*) as count FROM incident_reports GROUP BY incident_type ORDER BY count DESC");
        while ($row = $result->fetch_assoc()) {
            $incidentTypes[] = $row;
        }
        $analytics['incidentTypes'] = $incidentTypes;
        
        // Monthly incident trends
        $monthlyTrends = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $result = $conn->query("SELECT COUNT(*) as count FROM incident_reports WHERE DATE_FORMAT(incident_date, '%Y-%m') = '$month'");
            $monthlyTrends[] = [
                'month' => date('M Y', strtotime("-$i months")),
                'count' => $result->fetch_assoc()['count']
            ];
        }
        $analytics['monthlyTrends'] = $monthlyTrends;
        
        // Severity distribution
        $severityData = [];
        $result = $conn->query("SELECT severity, COUNT(*) as count FROM incident_reports GROUP BY severity");
        while ($row = $result->fetch_assoc()) {
            $severityData[] = $row;
        }
        $analytics['severityData'] = $severityData;
        
        // Contraband types
        $contrabandTypes = [];
        $result = $conn->query("SELECT item_type, COUNT(*) as count FROM contraband_log GROUP BY item_type ORDER BY count DESC");
        while ($row = $result->fetch_assoc()) {
            $contrabandTypes[] = $row;
        }
        $analytics['contrabandTypes'] = $contrabandTypes;
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getMedicalAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // Medical conditions
        $conditions = [];
        $result = $conn->query("SELECT record_type, COUNT(*) as count FROM medical_records GROUP BY record_type ORDER BY count DESC");
        while ($row = $result->fetch_assoc()) {
            $conditions[] = [
                'condition' => $row['record_type'],
                'count' => $row['count']
            ];
        }
        $analytics['conditions'] = $conditions;
        
        // Monthly medical trends
        $monthlyTrends = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $result = $conn->query("SELECT COUNT(*) as count FROM medical_records WHERE DATE_FORMAT(record_date, '%Y-%m') = '$month'");
            $monthlyTrends[] = [
                'month' => date('M Y', strtotime("-$i months")),
                'count' => $result->fetch_assoc()['count']
            ];
        }
        $analytics['monthlyTrends'] = $monthlyTrends;
        
        // Follow-up requirements
        $followUpData = [];
        $result = $conn->query("SELECT 
            SUM(CASE WHEN follow_up_required = 1 THEN 1 ELSE 0 END) as required,
            SUM(CASE WHEN follow_up_required = 0 THEN 1 ELSE 0 END) as not_required
            FROM medical_records");
        $followUpData = $result->fetch_assoc();
        $analytics['followUpData'] = $followUpData;
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getOccupancyTrends() {
    global $conn;
    
    try {
        $trends = [];
        
        // Daily occupancy trends (last 30 days)
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            
            // Get total capacity
            $result = $conn->query("SELECT SUM(capacity) as total_capacity FROM cells");
            $totalCapacity = $result->fetch_assoc()['total_capacity'];
            
            // Get occupied cells (approximate based on current data)
            $result = $conn->query("SELECT COUNT(*) as occupied FROM inmates WHERE status = 'Active' AND date_admitted <= '$date'");
            $occupied = $result->fetch_assoc()['occupied'];
            
            $occupancyRate = $totalCapacity > 0 ? round(($occupied / $totalCapacity) * 100, 1) : 0;
            
            $trends[] = [
                'date' => date('M j', strtotime("-$i days")),
                'occupancy_rate' => $occupancyRate,
                'occupied' => $occupied,
                'total_capacity' => $totalCapacity
            ];
        }
        
        echo json_encode(['success' => true, 'trends' => $trends]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getIncidentReports() {
    global $conn;
    
    try {
        $incidents = [];
        
        $query = "SELECT ir.*, i.full_name as inmate_name, s.full_name as reported_by_name
                  FROM incident_reports ir
                  LEFT JOIN inmates i ON ir.involved_inmates LIKE CONCAT('%', i.inmate_id, '%')
                  LEFT JOIN staff s ON ir.reported_by = s.staff_id
                  ORDER BY ir.incident_date DESC
                  LIMIT 50";
        
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $incidents[] = $row;
        }
        
        echo json_encode(['success' => true, 'incidents' => $incidents]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getReleaseForecasts() {
    global $conn;
    
    try {
        $forecasts = [];
        
        // Get releases for next 30 days
        $query = "SELECT i.inmate_id, i.full_name, i.expected_release_date,
                         DATEDIFF(i.expected_release_date, CURDATE()) as days_until_release,
                         c.cell_number, s.sentence_length_years
                  FROM inmates i
                  LEFT JOIN cells c ON i.cell_id = c.cell_id
                  LEFT JOIN sentences s ON i.inmate_id = s.inmate_id AND s.status = 'Active'
                  WHERE i.status IN ('Active', 'Awaiting Trial', 'Sentenced')
                  AND i.expected_release_date IS NOT NULL
                  AND i.expected_release_date > CURDATE()
                  AND DATEDIFF(i.expected_release_date, CURDATE()) <= 30
                  ORDER BY i.expected_release_date ASC";
        
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $forecasts[] = $row;
        }
        
        echo json_encode(['success' => true, 'forecasts' => $forecasts]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStaffPerformance() {
    global $conn;
    
    try {
        $performance = [];
        
        // Staff attendance rates
        $query = "SELECT s.staff_id, s.full_name, s.department, s.position,
                         COUNT(ss.schedule_id) as total_scheduled,
                         SUM(CASE WHEN ss.status = 'Present' THEN 1 ELSE 0 END) as present_days,
                         ROUND((SUM(CASE WHEN ss.status = 'Present' THEN 1 ELSE 0 END) / COUNT(ss.schedule_id)) * 100, 1) as attendance_rate
                  FROM staff s
                  LEFT JOIN staff_schedule ss ON s.staff_id = ss.staff_id 
                      AND ss.schedule_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                  WHERE s.status = 'Active'
                  GROUP BY s.staff_id
                  HAVING total_scheduled > 0
                  ORDER BY attendance_rate DESC";
        
        $result = $conn->query($query);
        while ($row = $result->fetch_assoc()) {
            $performance[] = $row;
        }
        
        echo json_encode(['success' => true, 'performance' => $performance]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// ==============================================
// NEW COMPREHENSIVE ANALYTICS FUNCTIONS
// ==============================================

function getKPISummary() {
    global $conn;
    
    try {
        $kpis = [];
        
        // Total Inmate Population - FROM INMATES TABLE
        $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
        $kpis['total_inmates'] = $result->fetch_assoc()['total'];
        
        // Average Stay Duration - FROM INMATES TABLE
        $result = $conn->query("SELECT AVG(DATEDIFF(CURDATE(), date_admitted)) as avg_stay FROM inmates WHERE status = 'Active' AND date_admitted IS NOT NULL");
        $avgStay = $result->fetch_assoc()['avg_stay'] ?? 0;
        $kpis['average_stay_duration'] = round($avgStay);
        
        // Current Occupancy Rate - FROM CELLS TABLE
        $result = $conn->query("SELECT 
            (SELECT SUM(current_occupancy) FROM cells) as occupied,
            (SELECT SUM(capacity) FROM cells) as total_capacity");
        $occupancy = $result->fetch_assoc();
        $kpis['occupancy_rate'] = $occupancy['total_capacity'] > 0 ? 
            round(($occupancy['occupied'] / $occupancy['total_capacity']) * 100, 1) : 0;
        
        // Monthly Admissions - FROM INMATES TABLE
        $result = $conn->query("SELECT COUNT(*) as count FROM inmates WHERE DATE_FORMAT(date_admitted, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
        $kpis['monthly_admissions'] = $result->fetch_assoc()['count'];
        
        // Monthly Releases - FROM INMATES TABLE
        $result = $conn->query("SELECT COUNT(*) as count FROM inmates WHERE status = 'Released' AND DATE_FORMAT(updated_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
        $kpis['monthly_releases'] = $result->fetch_assoc()['count'];
        
        // Health Alerts - FROM MEDICAL_RECORDS TABLE
        $result = $conn->query("SELECT COUNT(DISTINCT inmate_id) as count FROM medical_records WHERE record_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $kpis['health_alerts'] = $result->fetch_assoc()['count'];
        
        // Today's Visitors - FROM VISITORS TABLE
        $result = $conn->query("SELECT COUNT(*) as count FROM visitors WHERE DATE(check_in_time) = CURDATE()");
        $kpis['todays_visitors'] = $result->fetch_assoc()['count'];
        
        // Today's Bookings - FROM BOOKINGS TABLE
        $result = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE DATE(booked_at) = CURDATE()");
        $kpis['todays_bookings'] = $result->fetch_assoc()['count'];
        
        // Log for debugging
        error_log('KPI Summary generated: ' . json_encode($kpis));
        
        echo json_encode(['success' => true, 'kpis' => $kpis]);
        
    } catch (Exception $e) {
        error_log('KPI Summary error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getInmateTrends() {
    global $conn;
    
    try {
        $trends = [];
        
        // Monthly Admissions vs Releases (last 12 months) - FROM INMATES TABLE
        $monthlyData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $monthName = date('M Y', strtotime("-$i months"));
            
            // Admissions from inmates table
            $result = $conn->query("SELECT COUNT(*) as admissions FROM inmates WHERE DATE_FORMAT(date_admitted, '%Y-%m') = '$month'");
            $admissions = $result->fetch_assoc()['admissions'];
            
            // Releases from inmates table
            $result = $conn->query("SELECT COUNT(*) as releases FROM inmates WHERE status = 'Released' AND DATE_FORMAT(updated_at, '%Y-%m') = '$month'");
            $releases = $result->fetch_assoc()['releases'];
            
            $monthlyData[] = [
                'month' => $monthName,
                'admissions' => $admissions,
                'releases' => $releases
            ];
        }
        $trends['monthly_admissions_releases'] = $monthlyData;
        
        // Inmate Count by Crime Type - FROM INMATES TABLE
        $crimeData = [];
        $result = $conn->query("SELECT crime, COUNT(*) as count FROM inmates WHERE status != 'Archived' AND crime IS NOT NULL AND crime != '' GROUP BY crime ORDER BY count DESC LIMIT 10");
        while ($row = $result->fetch_assoc()) {
            $crimeData[] = $row;
        }
        $trends['crime_type_distribution'] = $crimeData;
        
        // Gender Distribution - FROM INMATES TABLE
        $genderData = [];
        $result = $conn->query("SELECT gender, COUNT(*) as count FROM inmates WHERE status != 'Archived' GROUP BY gender");
        while ($row = $result->fetch_assoc()) {
            $genderData[] = $row;
        }
        $trends['gender_distribution'] = $genderData;
        
        // Age Groups - FROM INMATES TABLE
        $ageGroups = ['<20' => 0, '20-29' => 0, '30-39' => 0, '40-49' => 0, '50+' => 0];
        $result = $conn->query("SELECT age FROM inmates WHERE status != 'Archived' AND age IS NOT NULL");
        while ($row = $result->fetch_assoc()) {
            $age = (int)$row['age'];
            if ($age < 20) $ageGroups['<20']++;
            elseif ($age < 30) $ageGroups['20-29']++;
            elseif ($age < 40) $ageGroups['30-39']++;
            elseif ($age < 50) $ageGroups['40-49']++;
            else $ageGroups['50+']++;
        }
        $trends['age_groups'] = $ageGroups;
        
        // Status Distribution - FROM INMATES TABLE
        $statusData = [];
        $result = $conn->query("SELECT status, COUNT(*) as count FROM inmates GROUP BY status");
        while ($row = $result->fetch_assoc()) {
            $statusData[] = $row;
        }
        $trends['status_distribution'] = $statusData;
        
        // Total Population Count
        $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
        $trends['total_population'] = $result->fetch_assoc()['total'];
        
        echo json_encode(['success' => true, 'trends' => $trends]);
        
    } catch (Exception $e) {
        error_log('Inmate Trends error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getSentenceOccupancy() {
    global $conn;
    
    try {
        $data = [];
        
        // Sentence Duration Distribution
        $sentenceData = [];
        $result = $conn->query("SELECT 
            CASE 
                WHEN DATEDIFF(expected_release_date, date_admitted) <= 30 THEN 'Short-term (≤30 days)'
                WHEN DATEDIFF(expected_release_date, date_admitted) <= 365 THEN 'Medium-term (31-365 days)'
                ELSE 'Long-term (>365 days)'
            END as duration_category,
            COUNT(*) as count
            FROM inmates 
            WHERE status != 'Archived' AND expected_release_date IS NOT NULL AND date_admitted IS NOT NULL
            GROUP BY duration_category");
        while ($row = $result->fetch_assoc()) {
            $sentenceData[] = $row;
        }
        $data['sentence_duration'] = $sentenceData;
        
        // Cell Occupancy Rate per Block
        $occupancyData = [];
        $result = $conn->query("SELECT 
            SUBSTRING(cell_number, 1, 1) as block,
            SUM(current_occupancy) as occupied,
            SUM(capacity) as total_capacity,
            ROUND((SUM(current_occupancy) / SUM(capacity)) * 100, 1) as occupancy_rate
            FROM cells 
            GROUP BY block 
            ORDER BY block");
        while ($row = $result->fetch_assoc()) {
            $occupancyData[] = $row;
        }
        $data['cell_occupancy_by_block'] = $occupancyData;
        
        // Most Overcrowded Cell
        $result = $conn->query("SELECT cell_number, current_occupancy, capacity, 
            ROUND((current_occupancy / capacity) * 100, 1) as occupancy_rate
            FROM cells 
            WHERE capacity > 0 
            ORDER BY occupancy_rate DESC 
            LIMIT 1");
        $data['most_overcrowded_cell'] = $result->fetch_assoc();
        
        // Average Sentence Duration
        $result = $conn->query("SELECT AVG(DATEDIFF(expected_release_date, date_admitted)) as avg_duration 
            FROM inmates 
            WHERE status != 'Archived' AND expected_release_date IS NOT NULL AND date_admitted IS NOT NULL");
        $data['average_sentence_duration'] = round($result->fetch_assoc()['avg_duration'] ?? 0);
        
        // Upcoming Releases (next 30 days)
        $result = $conn->query("SELECT COUNT(*) as count FROM inmates 
            WHERE status IN ('Active', 'Awaiting Trial', 'Sentenced') 
            AND expected_release_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
        $data['upcoming_releases'] = $result->fetch_assoc()['count'];
        
        echo json_encode(['success' => true, 'data' => $data]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getCrimeBookingAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // Crime Type Distribution - FROM BOOKINGS TABLE
        $crimeData = [];
        $result = $conn->query("SELECT charge as crime, COUNT(*) as count 
            FROM bookings 
            WHERE status != 'Archived' AND charge IS NOT NULL AND charge != '' 
            GROUP BY charge 
            ORDER BY count DESC 
            LIMIT 10");
        while ($row = $result->fetch_assoc()) {
            $crimeData[] = $row;
        }
        $analytics['crime_type_distribution'] = $crimeData;
        
        // Crime Type by Gender - FROM BOOKINGS + INMATES TABLES
        $crimeByGender = [];
        $result = $conn->query("SELECT b.charge as crime, i.gender, COUNT(*) as count 
            FROM bookings b
            JOIN inmates i ON b.inmate_id = i.inmate_id
            WHERE b.status != 'Archived' AND b.charge IS NOT NULL AND i.gender IS NOT NULL 
            GROUP BY b.charge, i.gender 
            ORDER BY b.charge, count DESC");
        while ($row = $result->fetch_assoc()) {
            $crimeByGender[] = $row;
        }
        $analytics['crime_by_gender'] = $crimeByGender;
        
        // Crime Type by Age Group - FROM BOOKINGS + INMATES TABLES
        $crimeByAge = [];
        $result = $conn->query("SELECT 
            b.charge as crime,
            CASE 
                WHEN i.age < 20 THEN '<20'
                WHEN i.age < 30 THEN '20-29'
                WHEN i.age < 40 THEN '30-39'
                WHEN i.age < 50 THEN '40-49'
                ELSE '50+'
            END as age_group,
            COUNT(*) as count
            FROM bookings b
            JOIN inmates i ON b.inmate_id = i.inmate_id
            WHERE b.status != 'Archived' AND b.charge IS NOT NULL AND i.age IS NOT NULL 
            GROUP BY b.charge, age_group 
            ORDER BY b.charge, count DESC");
        while ($row = $result->fetch_assoc()) {
            $crimeByAge[] = $row;
        }
        $analytics['crime_by_age'] = $crimeByAge;
        
        // Monthly Bookings Over Time (last 12 months) - FROM BOOKINGS TABLE
        $bookingTrends = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $monthName = date('M Y', strtotime("-$i months"));
            
            $result = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE DATE_FORMAT(booked_at, '%Y-%m') = '$month'");
            $count = $result->fetch_assoc()['count'];
            
            $bookingTrends[] = [
                'month' => $monthName,
                'bookings' => $count
            ];
        }
        $analytics['monthly_bookings'] = $bookingTrends;
        
        // Booking Status Distribution - FROM BOOKINGS TABLE
        $statusData = [];
        $result = $conn->query("SELECT status, COUNT(*) as count FROM bookings GROUP BY status");
        while ($row = $result->fetch_assoc()) {
            $statusData[] = $row;
        }
        $analytics['booking_status_distribution'] = $statusData;
        
        // Most Common Crimes - FROM BOOKINGS TABLE
        $mostCommonCrimes = [];
        $result = $conn->query("SELECT charge as crime, COUNT(*) as count 
            FROM bookings 
            WHERE status != 'Archived' AND charge IS NOT NULL 
            GROUP BY charge 
            ORDER BY count DESC 
            LIMIT 5");
        while ($row = $result->fetch_assoc()) {
            $mostCommonCrimes[] = $row;
        }
        $analytics['most_common_crimes'] = $mostCommonCrimes;
        
        // Total Bookings Count
        $result = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE status != 'Archived'");
        $analytics['total_bookings'] = $result->fetch_assoc()['total'];
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        error_log('Crime Booking Analytics error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getHealthAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // Common Medical Conditions - FROM MEDICAL_RECORDS TABLE
        $conditions = [];
        $result = $conn->query("SELECT record_type as medical_condition, COUNT(*) as count 
            FROM medical_records 
            WHERE record_type IS NOT NULL AND record_type != '' 
            GROUP BY record_type 
            ORDER BY count DESC 
            LIMIT 10");
        while ($row = $result->fetch_assoc()) {
            $conditions[] = $row;
        }
        $analytics['common_conditions'] = $conditions;
        
        // Health Status Distribution - FROM MEDICAL_RECORDS TABLE
        $result = $conn->query("SELECT 
            SUM(CASE WHEN mr.record_id IS NULL THEN 1 ELSE 0 END) as healthy,
            SUM(CASE WHEN mr.record_id IS NOT NULL THEN 1 ELSE 0 END) as under_treatment
            FROM inmates i
            LEFT JOIN medical_records mr ON i.inmate_id = mr.inmate_id 
                AND mr.record_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            WHERE i.status != 'Archived'");
        $analytics['health_status'] = $result->fetch_assoc();
        
        // Medical Check-up Compliance Trend (last 6 months) - FROM MEDICAL_RECORDS TABLE
        $complianceTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $monthName = date('M Y', strtotime("-$i months"));
            
            $result = $conn->query("SELECT COUNT(*) as count FROM medical_records 
                WHERE DATE_FORMAT(record_date, '%Y-%m') = '$month'");
            $count = $result->fetch_assoc()['count'];
            
            $complianceTrend[] = [
                'month' => $monthName,
                'checkups' => $count
            ];
        }
        $analytics['compliance_trend'] = $complianceTrend;
        
        // Medical Record Types Distribution - FROM MEDICAL_RECORDS TABLE
        $recordTypes = [];
        $result = $conn->query("SELECT record_type, COUNT(*) as count 
            FROM medical_records 
            GROUP BY record_type 
            ORDER BY count DESC");
        while ($row = $result->fetch_assoc()) {
            $recordTypes[] = $row;
        }
        $analytics['record_types'] = $recordTypes;
        
        // Follow-up Requirements - FROM MEDICAL_RECORDS TABLE
        $followUpData = [];
        $result = $conn->query("SELECT 
            SUM(CASE WHEN follow_up_required = 1 THEN 1 ELSE 0 END) as required,
            SUM(CASE WHEN follow_up_required = 0 THEN 1 ELSE 0 END) as not_required
            FROM medical_records");
        $analytics['follow_up_data'] = $result->fetch_assoc();
        
        // Active Medical Cases - FROM MEDICAL_RECORDS TABLE
        $result = $conn->query("SELECT COUNT(DISTINCT inmate_id) as active_cases 
            FROM medical_records 
            WHERE record_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $analytics['active_medical_cases'] = $result->fetch_assoc()['active_cases'];
        
        // Total Medical Records
        $result = $conn->query("SELECT COUNT(*) as total FROM medical_records");
        $analytics['total_medical_records'] = $result->fetch_assoc()['total'];
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        error_log('Health Analytics error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getVisitorEventInsights() {
    global $conn;
    
    try {
        $insights = [];
        
        // Visitor Volume Over Time (last 30 days)
        $visitorTrends = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dateName = date('M j', strtotime("-$i days"));
            
            $result = $conn->query("SELECT COUNT(*) as count FROM visitors WHERE DATE(check_in_time) = '$date'");
            $count = $result->fetch_assoc()['count'];
            
            $visitorTrends[] = [
                'date' => $dateName,
                'visitors' => $count
            ];
        }
        $insights['visitor_volume'] = $visitorTrends;
        
        // Top Visitors by Frequency
        $topVisitors = [];
        $result = $conn->query("SELECT 
            CONCAT(first_name, ' ', last_name) as visitor_name,
            COUNT(*) as visit_count,
            relationship_to_inmate
            FROM visitors 
            WHERE check_in_time IS NOT NULL 
            GROUP BY first_name, last_name, relationship_to_inmate 
            ORDER BY visit_count DESC 
            LIMIT 10");
        while ($row = $result->fetch_assoc()) {
            $topVisitors[] = $row;
        }
        $insights['top_visitors'] = $topVisitors;
        
        // Event Participation Rates by Type - Check if attendance_count column exists
        $eventParticipation = [];
        $columns = $conn->query("SHOW COLUMNS FROM events LIKE 'attendance_count'");
        if ($columns->num_rows > 0) {
            $result = $conn->query("SELECT 
                event_type,
                COUNT(*) as total_events,
                AVG(attendance_count) as avg_attendance
                FROM events 
                WHERE event_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY event_type 
                ORDER BY total_events DESC");
        } else {
            // Fallback: count events by type without attendance_count
            $result = $conn->query("SELECT 
                event_type,
                COUNT(*) as total_events,
                COUNT(*) as avg_attendance
                FROM events 
                WHERE event_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY event_type 
                ORDER BY total_events DESC");
        }
        while ($row = $result->fetch_assoc()) {
            $eventParticipation[] = $row;
        }
        $insights['event_participation'] = $eventParticipation;
        
        echo json_encode(['success' => true, 'insights' => $insights]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStaffIncidents() {
    global $conn;
    
    try {
        $data = [];
        
        // Incident Reports per Month (last 12 months)
        $incidentTrends = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $monthName = date('M Y', strtotime("-$i months"));
            
            $result = $conn->query("SELECT COUNT(*) as count FROM incident_reports 
                WHERE DATE_FORMAT(incident_date, '%Y-%m') = '$month'");
            $count = $result->fetch_assoc()['count'];
            
            $incidentTrends[] = [
                'month' => $monthName,
                'incidents' => $count
            ];
        }
        $data['monthly_incidents'] = $incidentTrends;
        
        // Average Response Time (mock data - would need actual response time tracking)
        $data['average_response_time'] = '2.5 hours'; // This would be calculated from actual data
        
        // Top Performing Staff (by incident resolution)
        $topStaff = [];
        $result = $conn->query("SELECT 
            s.full_name,
            s.department,
            COUNT(ir.incident_id) as incidents_handled,
            AVG(CASE WHEN ir.status = 'Resolved' THEN 1 ELSE 0 END) * 100 as resolution_rate
            FROM staff s
            LEFT JOIN incident_reports ir ON s.staff_id = ir.reported_by
            WHERE s.status = 'Active'
            GROUP BY s.staff_id
            HAVING incidents_handled > 0
            ORDER BY resolution_rate DESC, incidents_handled DESC
            LIMIT 5");
        while ($row = $result->fetch_assoc()) {
            $topStaff[] = $row;
        }
        $data['top_performing_staff'] = $topStaff;
        
        // Total Incidents Resolved
        $result = $conn->query("SELECT COUNT(*) as count FROM incident_reports WHERE status = 'Resolved'");
        $data['total_incidents_resolved'] = $result->fetch_assoc()['count'];
        
        // Recent Incident Logs
        $recentIncidents = [];
        $result = $conn->query("SELECT 
            ir.incident_id,
            ir.incident_type,
            ir.severity,
            ir.incident_date,
            ir.status,
            s.full_name as reported_by
            FROM incident_reports ir
            LEFT JOIN staff s ON ir.reported_by = s.staff_id
            ORDER BY ir.incident_date DESC
            LIMIT 10");
        while ($row = $result->fetch_assoc()) {
            $recentIncidents[] = $row;
        }
        $data['recent_incidents'] = $recentIncidents;
        
        echo json_encode(['success' => true, 'data' => $data]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getAdvancedAnalytics() {
    global $conn;
    
    try {
        $analytics = [];
        
        // This Month vs Last Month Comparison
        $currentMonth = date('Y-m');
        $lastMonth = date('Y-m', strtotime('-1 month'));
        
        $result = $conn->query("SELECT COUNT(*) as count FROM inmates WHERE DATE_FORMAT(date_admitted, '%Y-%m') = '$currentMonth'");
        $currentAdmissions = $result->fetch_assoc()['count'];
        
        $result = $conn->query("SELECT COUNT(*) as count FROM inmates WHERE DATE_FORMAT(date_admitted, '%Y-%m') = '$lastMonth'");
        $lastAdmissions = $result->fetch_assoc()['count'];
        
        $analytics['monthly_comparison'] = [
            'current_month' => $currentAdmissions,
            'last_month' => $lastAdmissions,
            'change_percentage' => $lastAdmissions > 0 ? round((($currentAdmissions - $lastAdmissions) / $lastAdmissions) * 100, 1) : 0
        ];
        
        // Predictive Population (simple linear projection)
        $result = $conn->query("SELECT COUNT(*) as current_population FROM inmates WHERE status != 'Archived'");
        $currentPopulation = $result->fetch_assoc()['current_population'];
        
        // Get average monthly change over last 6 months
        $monthlyChanges = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $result = $conn->query("SELECT COUNT(*) as admissions FROM inmates WHERE DATE_FORMAT(date_admitted, '%Y-%m') = '$month'");
            $admissions = $result->fetch_assoc()['admissions'];
            
            $result = $conn->query("SELECT COUNT(*) as releases FROM inmates WHERE status = 'Released' AND DATE_FORMAT(updated_at, '%Y-%m') = '$month'");
            $releases = $result->fetch_assoc()['releases'];
            
            $monthlyChanges[] = $admissions - $releases;
        }
        
        $avgMonthlyChange = array_sum($monthlyChanges) / count($monthlyChanges);
        $predictedNextMonth = $currentPopulation + $avgMonthlyChange;
        
        $analytics['predictive_population'] = [
            'current' => $currentPopulation,
            'predicted_next_month' => round($predictedNextMonth),
            'change_trend' => $avgMonthlyChange > 0 ? 'increasing' : ($avgMonthlyChange < 0 ? 'decreasing' : 'stable')
        ];
        
        // Cell Overcrowding Heatmap Data
        $heatmapData = [];
        $result = $conn->query("SELECT 
            cell_number,
            current_occupancy,
            capacity,
            ROUND((current_occupancy / capacity) * 100, 1) as occupancy_rate
            FROM cells 
            WHERE capacity > 0 
            ORDER BY occupancy_rate DESC");
        while ($row = $result->fetch_assoc()) {
            $heatmapData[] = $row;
        }
        $analytics['cell_heatmap'] = $heatmapData;
        
        echo json_encode(['success' => true, 'analytics' => $analytics]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function exportReport() {
    global $conn;
    
    try {
        $format = $_GET['format'] ?? 'pdf';
        $reportType = $_GET['type'] ?? 'monthly';
        
        // This is a simplified export - in a real implementation, you'd use libraries like TCPDF for PDF
        // or PhpSpreadsheet for Excel
        
        $data = [];
        
        switch ($reportType) {
            case 'monthly':
                $data = generateMonthlyReport();
                break;
            case 'crime_trend':
                $data = generateCrimeTrendReport();
                break;
            case 'medical_summary':
                $data = generateMedicalSummaryReport();
                break;
            case 'staff_activity':
                $data = generateStaffActivityReport();
                break;
            default:
                throw new Exception('Invalid report type');
        }
        
        if ($format === 'json') {
            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            // For now, return JSON - in production, generate actual PDF/Excel files
            echo json_encode(['success' => true, 'message' => 'Export functionality would generate ' . strtoupper($format) . ' file', 'data' => $data]);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function generateMonthlyReport() {
    global $conn;
    
    $report = [];
    
    // Basic stats
    $result = $conn->query("SELECT COUNT(*) as total FROM inmates WHERE status != 'Archived'");
    $report['total_inmates'] = $result->fetch_assoc()['total'];
    
    $result = $conn->query("SELECT COUNT(*) as total FROM staff WHERE status = 'Active'");
    $report['total_staff'] = $result->fetch_assoc()['total'];
    
    // Monthly admissions
    $result = $conn->query("SELECT COUNT(*) as count FROM inmates WHERE DATE_FORMAT(date_admitted, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
    $report['monthly_admissions'] = $result->fetch_assoc()['count'];
    
    return $report;
}

function generateCrimeTrendReport() {
    global $conn;
    
    $report = [];
    
    $result = $conn->query("SELECT crime, COUNT(*) as count FROM inmates WHERE status != 'Archived' AND crime IS NOT NULL GROUP BY crime ORDER BY count DESC");
    while ($row = $result->fetch_assoc()) {
        $report['crime_distribution'][] = $row;
    }
    
    return $report;
}

function generateMedicalSummaryReport() {
    global $conn;
    
    $report = [];
    
    $result = $conn->query("SELECT medical_condition, COUNT(*) as count FROM inmate_medical WHERE medical_condition IS NOT NULL GROUP BY medical_condition ORDER BY count DESC");
    while ($row = $result->fetch_assoc()) {
        $report['medical_conditions'][] = $row;
    }
    
    return $report;
}

function generateStaffActivityReport() {
    global $conn;
    
    $report = [];
    
    $result = $conn->query("SELECT s.full_name, s.department, COUNT(ir.incident_id) as incidents_handled FROM staff s LEFT JOIN incident_reports ir ON s.staff_id = ir.reported_by WHERE s.status = 'Active' GROUP BY s.staff_id ORDER BY incidents_handled DESC");
    while ($row = $result->fetch_assoc()) {
        $report['staff_activity'][] = $row;
    }
    
    return $report;
}
?>
