<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

session_start();
require_once __DIR__ . '/../Includes/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'create_admin':
        createAdmin();
        break;
    case 'login_admin':
        loginAdmin();
        break;
    case 'get_admin_profile':
        getAdminProfile();
        break;
    case 'update_admin_profile':
        updateAdminProfile();
        break;
    case 'get_activity_logs':
        getActivityLogs();
        break;
    case 'log_activity':
        logActivity();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function createAdmin()
{
    global $conn;

    $fullName = trim($_POST['full_name'] ?? '');
    $badgeNumber = trim($_POST['badge_number'] ?? '');
    $rank = trim($_POST['rank'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $adminKey = $_POST['admin_key'] ?? '';

    // Validate required fields
    if (
        empty($fullName) || empty($badgeNumber) || empty($rank) || empty($department) ||
        empty($email) || empty($password) || empty($adminKey)
    ) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }

    // Validate admin key (you can change this key)
    if ($adminKey !== 'JMS_123456789') {
        echo json_encode(['success' => false, 'message' => 'Invalid admin key']);
        return;
    }

    // Validate passwords match
    if ($password !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
        return;
    }

    // Validate password strength
    if (strlen($password) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long']);
        return;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }

    try {
        // Check if email or badge number already exists
        $checkQuery = "SELECT id FROM admins WHERE LOWER(email) = ? OR badge_number = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('ss', $email, $badgeNumber);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Email or badge number already exists']);
            return;
        }

        // Handle profile photo upload
        $profilePhoto = null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/admins/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileExtension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $fileName = strtolower(str_replace(' ', '_', $fullName)) . '_' . time() . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $filePath)) {
                $profilePhoto = '/uploads/admins/' . $fileName;
            }
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert admin record
        $insertQuery = "INSERT INTO admins (full_name, badge_number, rank, department, email, password, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param('sssssss', $fullName, $badgeNumber, $rank, $department, $email, $hashedPassword, $profilePhoto);

        if ($insertStmt->execute()) {
            $adminId = $conn->insert_id;

            // Create corresponding user record for authentication compatibility
            createUserRecord($fullName, $email, $hashedPassword, $adminId);

            // Sync with Staff Management
            syncWithStaffManagement($adminId, $fullName, $badgeNumber, $rank, $department, $email, $profilePhoto);

            // Log the admin creation activity
            logActivity($adminId, $fullName, $badgeNumber, $profilePhoto, 'Admin Creation', "Created new admin account: {$fullName}", 'Admin', $adminId, $rank);

            echo json_encode(['success' => true, 'message' => 'Admin account created successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating admin account: ' . $insertStmt->error]);
        }

        $insertStmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function loginAdmin()
{
    global $conn;

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $adminKey = trim($_POST['admin_key'] ?? '');

    if (empty($email) || empty($password) || empty($adminKey)) {
        echo json_encode(['success' => false, 'message' => 'Email, password, and admin key are required']);
        return;
    }

    // Validate admin key first
    if ($adminKey !== 'JMS_123456789') {
        echo json_encode(['success' => false, 'message' => 'Invalid admin key']);
        return;
    }

    try {
        $query = "SELECT id, full_name, badge_number, rank, department, email, password, profile_photo, status FROM admins WHERE LOWER(email) = ? AND status = 'active'";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password'])) {
                // Store admin info in session
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_badge'] = $admin['badge_number'];
                $_SESSION['admin_rank'] = $admin['rank'];
                $_SESSION['admin_department'] = $admin['department'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_photo'] = $admin['profile_photo'];
                $_SESSION['admin_role'] = 'admin';
                $_SESSION['username'] = $admin['email']; // For compatibility

                // Log login activity
                logActivity($admin['id'], $admin['full_name'], $admin['badge_number'], $admin['profile_photo'], 'Login', "Logged into the system", 'Auth', 0, $admin['rank']);

                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'admin' => [
                        'id' => $admin['id'],
                        'name' => $admin['full_name'],
                        'badge' => $admin['badge_number'],
                        'rank' => $admin['rank'],
                        'department' => $admin['department'],
                        'email' => $admin['email'],
                        'photo' => $admin['profile_photo']
                    ]
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid password']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid email or account not found']);
        }

        $stmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getAdminProfile()
{
    global $conn;

    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }

    $adminId = $_SESSION['admin_id'];

    try {
        $query = "SELECT id, full_name, badge_number, rank, department, email, profile_photo, created_at FROM admins WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $adminId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            echo json_encode(['success' => true, 'data' => $admin]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Admin not found']);
        }

        $stmt->close();

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getActivityLogs()
{
    global $conn;

    // Get filter parameters
    $startDate = $_GET['start_date'] ?? '';
    $endDate = $_GET['end_date'] ?? '';
    $adminId = $_GET['admin_id'] ?? '';
    $actionType = $_GET['action_type'] ?? '';
    $search = $_GET['search'] ?? '';
    $page = (int) ($_GET['page'] ?? 1);
    $limit = (int) ($_GET['limit'] ?? 50);
    $offset = ($page - 1) * $limit;

    // Build WHERE clause
    $whereConditions = [];
    $params = [];
    $paramTypes = '';

    if (!empty($startDate)) {
        $whereConditions[] = "DATE(al.timestamp) >= ?";
        $params[] = $startDate;
        $paramTypes .= 's';
    }

    if (!empty($endDate)) {
        $whereConditions[] = "DATE(al.timestamp) <= ?";
        $params[] = $endDate;
        $paramTypes .= 's';
    }

    if (!empty($adminId)) {
        $whereConditions[] = "al.admin_id = ?";
        $params[] = (int) $adminId;
        $paramTypes .= 'i';
    }

    if (!empty($actionType)) {
        $whereConditions[] = "al.action_type = ?";
        $params[] = $actionType;
        $paramTypes .= 's';
    }

    if (!empty($search)) {
        $whereConditions[] = "(al.description LIKE ? OR al.admin_full_name LIKE ? OR al.admin_badge_number LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $paramTypes .= 'sss';
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM activity_logs al $whereClause";

    $countStmt = $conn->prepare($countQuery);
    if (!empty($params)) {
        $countStmt->bind_param($paramTypes, ...$params);
    }
    $countStmt->execute();
    $totalCount = $countStmt->get_result()->fetch_assoc()['total'];
    $countStmt->close();

    // Get activity logs
    $query = "SELECT al.id, al.admin_id, al.admin_full_name, al.admin_badge_number, al.admin_rank, al.admin_photo,
                     al.action_type, al.description, al.module, al.related_id, al.timestamp
              FROM activity_logs al 
              $whereClause
              ORDER BY al.timestamp DESC 
              LIMIT ? OFFSET ?";

    $params[] = $limit;
    $params[] = $offset;
    $paramTypes .= 'ii';

    $stmt = $conn->prepare($query);
    $stmt->bind_param($paramTypes, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = [
            'id' => $row['id'],
            'admin_id' => $row['admin_id'],
            'admin_full_name' => $row['admin_full_name'],
            'admin_badge_number' => $row['admin_badge_number'],
            'admin_rank' => $row['admin_rank'],
            'admin_photo' => $row['admin_photo'],
            'action_type' => $row['action_type'],
            'description' => $row['description'],
            'module' => $row['module'],
            'related_id' => $row['related_id'],
            'date' => date('M d, Y', strtotime($row['timestamp'])),
            'time' => date('H:i A', strtotime($row['timestamp'])),
            'timestamp' => $row['timestamp']
        ];
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => $logs,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($totalCount / $limit),
            'total_records' => $totalCount,
            'per_page' => $limit
        ]
    ]);
}

function logActivity($adminId, $adminFullName, $adminBadgeNumber, $adminPhoto, $actionType, $description, $module = '', $relatedId = 0, $adminRank = '')
{
    global $conn;

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    $query = "INSERT INTO activity_logs (admin_id, admin_full_name, admin_badge_number, admin_rank, admin_photo, action_type, description, module, related_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('isssssssiss', $adminId, $adminFullName, $adminBadgeNumber, $adminRank, $adminPhoto, $actionType, $description, $module, $relatedId, $ipAddress, $userAgent);
    $stmt->execute();
    $stmt->close();
}

function createUserRecord($fullName, $email, $hashedPassword, $adminId)
{
    global $conn;

    try {
        // Check if user already exists
        $checkQuery = "SELECT user_id FROM users WHERE LOWER(email) = ? OR LOWER(username) = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $username = explode('@', $email)[0]; // Use email prefix as username
        $checkStmt->bind_param('ss', $email, $username);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows === 0) {
            // Create user record for authentication compatibility
            $insertQuery = "INSERT INTO users (fullname, username, email, password, role, is_active) VALUES (?, ?, ?, ?, 'admin', 1)";
            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->bind_param('ssss', $fullName, $username, $email, $hashedPassword);
            $insertStmt->execute();
            $insertStmt->close();
        }

        $checkStmt->close();

    } catch (Exception $e) {
        // Log error but don't fail the admin creation
        error_log("Error creating user record: " . $e->getMessage());
    }
}

function syncWithStaffManagement($adminId, $fullName, $badgeNumber, $rank, $department, $email, $profilePhoto)
{
    global $conn;

    try {
        // Check if staff already exists
        // normalize email for comparison
        $normEmail = strtolower(trim($email));
        $checkQuery = "SELECT staff_id FROM staff WHERE badge_number = ? OR LOWER(email) = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param('ss', $badgeNumber, $normEmail);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows === 0) {
            // Create staff record
            $nameParts = explode(' ', $fullName, 2);
            $firstName = $nameParts[0];
            $lastName = isset($nameParts[1]) ? $nameParts[1] : '';

            $insertQuery = "INSERT INTO staff (first_name, last_name, badge_number, rank, department, email, status, profile_photo) VALUES (?, ?, ?, ?, ?, ?, 'Active', ?)";
            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->bind_param('sssssss', $firstName, $lastName, $badgeNumber, $rank, $department, $normEmail, $profilePhoto);
            $insertStmt->execute();
            $insertStmt->close();
        }

        $checkStmt->close();

    } catch (Exception $e) {
        // Log error but don't fail the admin creation
        error_log("Error syncing admin with staff management: " . $e->getMessage());
    }
}

// Helper function to log activity from other modules
function logActivityFromModule($adminId, $actionType, $description, $module = '', $relatedId = 0)
{
    global $conn;

    if (!isset($_SESSION['admin_id'])) {
        return; // No admin logged in
    }

    $adminFullName = $_SESSION['admin_name'] ?? 'Unknown Admin';
    $adminBadgeNumber = $_SESSION['admin_badge'] ?? 'Unknown';
    $adminPhoto = $_SESSION['admin_photo'] ?? null;

    logActivity($adminId, $adminFullName, $adminBadgeNumber, $adminPhoto, $actionType, $description, $module, $relatedId);
}
?>