<?php
session_start();
require_once __DIR__ . '/../Includes/db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../Auth/admin_login.php");
    exit();
}

$adminId = $_SESSION['admin_id'];
$successMsg = "";
$errorMsg = "";

// Get admin details from DB
$stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->bind_param("i", $adminId);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name']);
    $badgeNumber = trim($_POST['badge_number']);
    $rank = trim($_POST['rank']);
    
    // Handle profile photo upload
    $profilePhoto = $admin['profile_photo']; // Keep existing photo by default
    
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../Admin/uploads/profile_photos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileExtension = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($fileExtension, $allowedExtensions)) {
            $fileName = 'admin_' . $adminId . '_' . time() . '.' . $fileExtension;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $filePath)) {
                // Delete old photo if it exists and is not default
                if ($admin['profile_photo'] && $admin['profile_photo'] !== 'uploads/default_profile.png' && file_exists('../' . $admin['profile_photo'])) {
                    unlink('../' . $admin['profile_photo']);
                }
                $profilePhoto = 'Admin/uploads/profile_photos/' . $fileName;
            }
        }
    }
    
    // Update admin record
    $updateStmt = $conn->prepare("UPDATE admins SET full_name=?, badge_number=?, rank=?, profile_photo=? WHERE id=?");
    $updateStmt->bind_param("ssssi", $fullName, $badgeNumber, $rank, $profilePhoto, $adminId);
    
    if ($updateStmt->execute()) {
        // Update session data
        $_SESSION['admin_name'] = $fullName;
        $_SESSION['admin_badge'] = $badgeNumber;
        $_SESSION['admin_rank'] = $rank;
        $_SESSION['admin_photo'] = $profilePhoto;
        
        // Log profile update activity
        require_once __DIR__ . '/../Admin/admin_api.php';
        logActivity($adminId, $fullName, $badgeNumber, $profilePhoto, 'Profile Update', "Updated admin profile information", 'Dashboard', 0, $rank);
        
        $successMsg = "Profile updated successfully!";
        
        // Refresh admin data
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
    } else {
        $errorMsg = "Error updating profile.";
    }
    
    $updateStmt->close();
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Admin Profile Setup</title>
    <link rel="stylesheet" href="../Assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .profile-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .profile-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            width: 100%;
            max-width: 600px;
            margin-top: 20px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-header h1 {
            color: #2c3e50;
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .profile-header p {
            color: #7f8c8d;
            font-size: 16px;
            margin: 0;
        }

        .profile-photo-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .current-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #3498db;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .current-photo.default {
            background: #bdc3c7;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            margin: 0 auto 15px auto;
        }

        .photo-upload {
            position: relative;
            display: inline-block;
        }

        .photo-upload input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .upload-btn {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .upload-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-group input[readonly] {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.3);
        }

        .dashboard-btn {
            width: 100%;
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-sizing: border-box;
        }

        .dashboard-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(127, 140, 141, 0.3);
        }

        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            text-align: center;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .message {
            animation: slideInDown 0.5s ease-out;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .profile-container {
                margin: 10px;
                padding: 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="profile-page">
        <div class="profile-container">
            <div class="profile-header">
                <h1><i class="fa-solid fa-user-edit"></i> Admin Profile Setup</h1>
                <p>Update your officer information and profile photo</p>
            </div>

            <?php if ($successMsg): ?>
                <div class="message success" id="success-message">
                    <i class="fa-solid fa-check-circle"></i> <?php echo $successMsg; ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMsg): ?>
                <div class="message error" id="error-message">
                    <i class="fa-solid fa-exclamation-circle"></i> <?php echo $errorMsg; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="profile-form">
                <!-- Profile Photo Section -->
                <div class="profile-photo-section">
                    <?php if ($admin['profile_photo'] && $admin['profile_photo'] !== 'uploads/default_profile.png'): ?>
                        <img src="../<?php echo htmlspecialchars($admin['profile_photo']); ?>" 
                             alt="Profile Photo" class="current-photo" id="current-photo">
                    <?php else: ?>
                        <div class="current-photo default">
                            <i class="fa-solid fa-user"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="photo-upload">
                        <input type="file" name="profile_photo" id="profile_photo" accept="image/*">
                        <button type="button" class="upload-btn" onclick="document.getElementById('profile_photo').click()">
                            <i class="fa-solid fa-camera"></i> Change Photo
                        </button>
                    </div>
                </div>

                <!-- Form Fields -->
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="badge_number">Badge Number / Officer ID</label>
                        <input type="text" id="badge_number" name="badge_number" 
                               value="<?php echo htmlspecialchars($admin['badge_number']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="rank">Rank / Position</label>
                        <input type="text" id="rank" name="rank" 
                               value="<?php echo htmlspecialchars($admin['rank']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($admin['email']); ?>" readonly>
                </div>

                <button type="submit" class="submit-btn" id="save-btn">
                    <i class="fa-solid fa-save"></i> Save Profile Changes
                </button>
                
                <a href="dashboard.php" class="dashboard-btn">
                    <i class="fa-solid fa-home"></i> Back to Dashboard
                </a>
            </form>
        </div>
    </div>

    <script>
        // Auto-scroll to success message if present
        window.addEventListener('DOMContentLoaded', function() {
            const successMessage = document.getElementById('success-message');
            if (successMessage) {
                successMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                // Add a subtle pulse animation
                successMessage.style.animation = 'slideInDown 0.5s ease-out, pulse 2s ease-in-out';
            }
        });

        // Handle photo preview
        document.getElementById('profile_photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const currentPhoto = document.getElementById('current-photo');
                    if (currentPhoto) {
                        currentPhoto.src = e.target.result;
                    } else {
                        // Replace default icon with image
                        const defaultPhoto = document.querySelector('.current-photo.default');
                        if (defaultPhoto) {
                            defaultPhoto.innerHTML = `<img src="${e.target.result}" alt="Profile Photo" class="current-photo" id="current-photo">`;
                        }
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        // Form validation and loading state
        document.getElementById('profile-form').addEventListener('submit', function(e) {
            const fullName = document.getElementById('full_name').value.trim();
            const badgeNumber = document.getElementById('badge_number').value.trim();
            const rank = document.getElementById('rank').value.trim();

            if (!fullName || !badgeNumber || !rank) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }

            // Show loading state
            const saveBtn = document.getElementById('save-btn');
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving Changes...';
        });
    </script>
</body>
</html>
