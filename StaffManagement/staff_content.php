<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// Get staff data
$staff = [];
$result = $conn->query("SELECT * FROM staff ORDER BY last_name, first_name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $staff[] = $row;
    }
}
?>

<link rel="stylesheet" href="../Assets/css/StaffManagement.css">

<div class="container">
    <div class="title"><h1>STAFF MANAGEMENT</h1></div>
    
    <div class="table-container">
        <div class="table-header">
            <button id="add-staff-btn">+ Add Staff</button>
            <input type="text" id="staff-search" placeholder="Search staff...">
            <div class="filter-buttons">
                <select id="department-filter">
                    <option value="">All Departments</option>
                    <option value="Security">Security</option>
                    <option value="Medical">Medical</option>
                    <option value="Rehabilitation">Rehabilitation</option>
                    <option value="Administration">Administration</option>
                </select>
                <select id="status-filter">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Suspended">Suspended</option>
                </select>
            </div>
        </div>

        <div class="table-content">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Badge Number</th>
                        <th>Full Name</th>
                        <th>Position</th>
                        <th>Department</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Hire Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="staff-table-body">
                    <?php foreach ($staff as $index => $member): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($member['badge_number']); ?></td>
                        <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($member['position']); ?></td>
                        <td><?php echo htmlspecialchars($member['department']); ?></td>
                        <td><?php echo htmlspecialchars($member['email']); ?></td>
                        <td><?php echo htmlspecialchars($member['phone']); ?></td>
                        <td><span class="status <?php echo strtolower($member['status']); ?>"><?php echo $member['status']; ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($member['hire_date'])); ?></td>
                        <td>
                            <button class="view-staff-btn" data-id="<?php echo $member['staff_id']; ?>">View</button>
                            <button class="edit-staff-btn" data-id="<?php echo $member['staff_id']; ?>">Edit</button>
                            <button class="role-staff-btn" data-id="<?php echo $member['staff_id']; ?>">Assign Role</button>
                            <button class="schedule-staff-btn" data-id="<?php echo $member['staff_id']; ?>">Schedule</button>
                            <button class="incident-staff-btn" data-id="<?php echo $member['staff_id']; ?>">Log Incident</button>
                            <button class="message-staff-btn" data-id="<?php echo $member['staff_id']; ?>">Message</button>
                            <button class="deactivate-staff-btn" data-id="<?php echo $member['staff_id']; ?>">Deactivate</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Staff Modal -->
<div id="staff-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2 id="modal-title">Add New Staff</h2>
        <form id="staff-form">
            <input type="hidden" id="staff-id">
            
            <div class="form-row">
                <label for="first-name">First Name:</label>
                <input type="text" id="first-name" required>
                
                <label for="last-name">Last Name:</label>
                <input type="text" id="last-name" required>
            </div>
            
            <div class="form-row">
                <label for="position">Position:</label>
                <input type="text" id="position" required>
                
                <label for="department">Department:</label>
                <select id="department" required>
                    <option value="">Select Department...</option>
                    <option value="Security">Security</option>
                    <option value="Medical">Medical</option>
                    <option value="Rehabilitation">Rehabilitation</option>
                    <option value="Administration">Administration</option>
                </select>
            </div>
            
            <div class="form-row">
                <label for="badge-number">Badge Number:</label>
                <input type="text" id="badge-number" required>
                
                <label for="email">Email:</label>
                <input type="email" id="email">
            </div>
            
            <div class="form-row">
                <label for="phone">Phone:</label>
                <input type="tel" id="phone">
                
                <label for="hire-date">Hire Date:</label>
                <input type="date" id="hire-date" required>
            </div>
            
            <label for="status">Status:</label>
            <select id="status" required>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="Suspended">Suspended</option>
            </select>
            
            <button type="submit" id="save-staff-btn">Save Staff</button>
        </form>
    </div>
</div>

<script src="../Assets/js/StaffManagement.js"></script>





