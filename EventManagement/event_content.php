<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';

// Get events data
$events = [];
$result = $conn->query("SELECT * FROM events ORDER BY event_id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}
?>

<link rel="stylesheet" href="../Assets/css/EventManagement.css">

<div class="container">
    <div class="title"><h1>EVENT MANAGEMENT</h1></div>
    
    <div class="table-container">
        <div class="table-header">
            <button id="add-event-btn">+ Add Event</button>
            <input type="text" id="event-search" placeholder="Search events...">
            <div class="filter-buttons">
                <select id="event-status-filter">
                    <option value="">All Status</option>
                    <option value="Scheduled">Scheduled</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                    <option value="Postponed">Postponed</option>
                </select>
                <select id="event-type-filter">
                    <option value="">All Types</option>
                    <option value="Court Hearing">Court Hearing</option>
                    <option value="Medical Checkup">Medical Checkup</option>
                    <option value="Program">Program</option>
                    <option value="Meeting">Meeting</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </div>

        <div class="table-content">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Event Title</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Participants</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="events-list">
                    <?php foreach ($events as $index => $event): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($event['title']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($event['event_date'])); ?></td>
                        <td><?php echo date('H:i', strtotime($event['event_time'])); ?></td>
                        <td><?php echo htmlspecialchars($event['location']); ?></td>
                        <td><?php echo htmlspecialchars($event['event_type']); ?></td>
                        <td><span class="status <?php echo strtolower($event['status']); ?>"><?php echo $event['status']; ?></span></td>
                        <td><?php echo $event['participants_count']; ?></td>
                        <td>
                            <button class="view-event-btn" data-id="<?php echo $event['event_id']; ?>">View</button>
                            <button class="edit-event-btn" data-id="<?php echo $event['event_id']; ?>">Edit</button>
                            <button class="delete-event-btn" data-id="<?php echo $event['event_id']; ?>">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Event Modal -->
<div id="event-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn">&times;</span>
        <h2 id="modal-title">Add New Event</h2>
        <form id="event-form">
            <input type="hidden" id="event-id">
            
            <label for="event-title">Event Title:</label>
            <input type="text" id="event-title" required>
            
            <label for="event-description">Description:</label>
            <textarea id="event-description" rows="3"></textarea>
            
            <label for="event-date">Date:</label>
            <input type="date" id="event-date" required>
            
            <label for="event-time">Time:</label>
            <input type="time" id="event-time" required>
            
            <label for="event-location">Location:</label>
            <input type="text" id="event-location" required>
            
            <!-- Assign Staff Section -->
            <div class="assign-section">
                <label for="assign-staff-input">Assign Staff:</label>
                <div class="autocomplete-container">
                    <input type="text" id="assign-staff-input" placeholder="Type staff name or ID to search...">
                    <div id="staff-suggestions" class="suggestions-dropdown"></div>
                </div>
                <div id="assigned-staff-list" class="assigned-list"></div>
                <div id="staff-error" class="error-message" style="display: none;"></div>
            </div>
            
            <!-- Assign Participants Section -->
            <div class="assign-section">
                <label for="assign-participants-input">Assign Participants:</label>
                <div class="autocomplete-container">
                    <input type="text" id="assign-participants-input" placeholder="Type inmate name or ID to search...">
                    <div id="participants-suggestions" class="suggestions-dropdown"></div>
                </div>
                <div id="assigned-participants-list" class="assigned-list"></div>
                <div id="participants-error" class="error-message" style="display: none;"></div>
            </div>
            
            <label for="event-type">Event Type:</label>
            <select id="event-type" required>
                <option value="">Select Type...</option>
                <option value="Court Hearing">Court Hearing</option>
                <option value="Medical Checkup">Medical Checkup</option>
                <option value="Program">Program</option>
                <option value="Meeting">Meeting</option>
                <option value="Other">Other</option>
            </select>
            
            <label for="event-status">Status:</label>
            <select id="event-status" required>
                <option value="Scheduled">Scheduled</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
                <option value="Postponed">Postponed</option>
            </select>
            
            <label for="participants-count">Participants Count:</label>
            <input type="number" id="participants-count" min="0" value="0">
            
            <label for="resources-required">Resources Required:</label>
            <textarea id="resources-required" rows="2"></textarea>
            
            <label for="security-notes">Security Notes:</label>
            <textarea id="security-notes" rows="2"></textarea>
            
            <button type="submit" id="save-event-btn">Save Event</button>
        </form>
    </div>
</div>

<script src="../Assets/js/EventManagement.js"></script>

