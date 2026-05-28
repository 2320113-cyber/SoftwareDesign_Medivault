<?php
require_once __DIR__ . '/auth.php';
ensure_login();
$user = current_user();
$conn = db_connect();

$patient_id = $_GET['id'] ?? '';
$message = '';
$message_type = '';

if (empty($patient_id)) {
    header('Location: patient_search.php');
    exit;
}

// Handle appointment updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_appointment') {
        $appointment_id = $_POST['appointment_id'] ?? '';
        $appointment_date = $_POST['appointment_date'] ?? '';
        $appointment_time = $_POST['appointment_time'] ?? '';
        $appointment_type = $_POST['appointment_type'] ?? '';
        $appointment_reason = $_POST['appointment_reason'] ?? '';
        
        if (!empty($appointment_id) && !empty($appointment_date) && !empty($appointment_time)) {
            $datetime = $appointment_date . ' ' . $appointment_time;
            $stmt = $conn->prepare('UPDATE appointments SET appointment_time = ?, type = ?, reason = ? WHERE id = ?');
            $stmt->bind_param('sssi', $datetime, $appointment_type, $appointment_reason, $appointment_id);
            
            if ($stmt->execute()) {
                $message = 'Appointment updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error updating appointment: ' . $stmt->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    } elseif ($action === 'add_appointment') {
        $appointment_date = $_POST['new_appointment_date'] ?? '';
        $appointment_time = $_POST['new_appointment_time'] ?? '';
        $appointment_type = $_POST['new_appointment_type'] ?? '';
        $appointment_reason = $_POST['new_appointment_reason'] ?? '';
        $patient_name = $_POST['patient_name'] ?? '';
        
        if (!empty($appointment_date) && !empty($appointment_time)) {
            $datetime = $appointment_date . ' ' . $appointment_time;
            $stmt = $conn->prepare('INSERT INTO appointments (patient_id, patient_name, appointment_time, type, reason, status) VALUES (?, ?, ?, ?, ?, "Scheduled")');
            $stmt->bind_param('sssss', $patient_id, $patient_name, $datetime, $appointment_type, $appointment_reason);
            
            if ($stmt->execute()) {
                $message = 'New appointment scheduled successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error scheduling appointment: ' . $stmt->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}

// Get patient details
$stmt = $conn->prepare('SELECT * FROM patients WHERE patient_id = ?');
$stmt->bind_param('s', $patient_id);
$stmt->execute();
$patient_result = $stmt->get_result();

if ($patient_result->num_rows === 0) {
    header('Location: patient_search.php');
    exit;
}

$patient = $patient_result->fetch_assoc();
$stmt->close();

// Get appointments for this patient
$stmt = $conn->prepare('SELECT * FROM appointments WHERE patient_id = ? ORDER BY appointment_time DESC');
$stmt->bind_param('s', $patient_id);
$stmt->execute();
$appointments_result = $stmt->get_result();
$appointments = [];
while ($row = $appointments_result->fetch_assoc()) {
    $appointments[] = $row;
}
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient Profile - MediVault</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    .profile-container {
      margin: 30px 0;
    }
    .profile-header {
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.05);
      margin-bottom: 30px;
    }
    .profile-info {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
      margin-top: 20px;
    }
    .info-field {
      padding: 15px;
      background: #f9fafb;
      border-radius: 8px;
      border-left: 4px solid #2563eb;
    }
    .info-label {
      font-size: 0.85rem;
      color: #6b7280;
      font-weight: 600;
      text-transform: uppercase;
      margin-bottom: 5px;
    }
    .info-value {
      font-size: 1.1rem;
      color: #1f2937;
      font-weight: 500;
    }
    .appointments-section {
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.05);
      margin-bottom: 30px;
    }
    .appointments-section h3 {
      color: #1f2937;
      margin-bottom: 20px;
      font-size: 1.5rem;
    }
    .appointment-card {
      background: #f9fafb;
      border: 2px solid #e5e7eb;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 15px;
      transition: all 0.3s ease;
    }
    .appointment-card:hover {
      border-color: #2563eb;
      box-shadow: 0 4px 16px rgba(37,99,235,0.1);
    }
    .appointment-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 15px;
    }
    .appointment-date {
      font-size: 1.2rem;
      font-weight: 600;
      color: #2563eb;
    }
    .appointment-type {
      background: #eff6ff;
      color: #2563eb;
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 0.85rem;
      font-weight: 600;
    }
    .appointment-details {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 15px;
      margin-bottom: 15px;
    }
    .detail-item {
      padding: 10px;
      background: white;
      border-radius: 6px;
    }
    .detail-label {
      font-size: 0.8rem;
      color: #6b7280;
      font-weight: 600;
      text-transform: uppercase;
    }
    .detail-value {
      font-size: 1rem;
      color: #1f2937;
      margin-top: 5px;
    }
    .appointment-reason {
      background: white;
      padding: 12px;
      border-radius: 6px;
      margin-bottom: 15px;
      border-left: 3px solid #f59e0b;
    }
    .reason-label {
      font-size: 0.8rem;
      color: #6b7280;
      font-weight: 600;
      text-transform: uppercase;
    }
    .reason-text {
      color: #1f2937;
      margin-top: 5px;
    }
    .edit-form {
      background: white;
      padding: 20px;
      border-radius: 8px;
      margin-top: 15px;
      border: 2px solid #e5e7eb;
    }
    .form-row {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 15px;
      margin-bottom: 15px;
    }
    .form-row.full {
      grid-template-columns: 1fr;
    }
    .form-group {
      display: flex;
      flex-direction: column;
    }
    .form-group label {
      font-size: 0.9rem;
      font-weight: 600;
      margin-bottom: 6px;
      color: #374151;
    }
    .form-group input,
    .form-group textarea {
      padding: 10px 12px;
      border: 1px solid #d1d5db;
      border-radius: 6px;
      font-size: 1rem;
      font-family: Arial, sans-serif;
    }
    .form-group textarea {
      resize: vertical;
      min-height: 80px;
    }
    .form-group input:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #2563eb;
      box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
    }
    .form-actions {
      display: flex;
      gap: 10px;
      margin-top: 15px;
    }
    .btn {
      padding: 10px 20px;
      border: none;
      border-radius: 6px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      font-size: 0.95rem;
    }
    .btn-primary {
      background: #2563eb;
      color: white;
    }
    .btn-primary:hover {
      background: #1e40af;
      transform: translateY(-2px);
    }
    .btn-secondary {
      background: #e5e7eb;
      color: #1f2937;
    }
    .btn-secondary:hover {
      background: #d1d5db;
    }
    .message {
      padding: 15px 20px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-weight: 500;
    }
    .message.success {
      background: #dcfce7;
      border: 2px solid #86efac;
      color: #166534;
    }
    .message.error {
      background: #fee2e2;
      border: 2px solid #fca5a5;
      color: #991b1b;
    }
    .add-appointment-section {
      background: #eff6ff;
      border: 2px dashed #2563eb;
      padding: 30px;
      border-radius: 12px;
      margin-top: 30px;
    }
    .add-appointment-section h3 {
      color: #2563eb;
      margin-bottom: 20px;
    }
    .edit-btn {
      background: #f3f4f6;
      color: #2563eb;
      border: 1px solid #e5e7eb;
      padding: 8px 16px;
      border-radius: 6px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .edit-btn:hover {
      background: #2563eb;
      color: white;
    }
    .hidden-form {
      display: none;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h2>MediVault</h2>
    <ul>
      <li><a href="index.php">Dashboard</a></li>
      <li><a href="patient_search.php">Find Patient</a></li>
      <li><a href="new_patient.php">New Patient</a></li>
      <li><a href="appointments.php">Appointments</a></li>
      <li><a href="admin.php">Admin</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <header class="navbar">
      <h1>Patient Profile</h1>
      <a href="patient_search.php" style="color: #2563eb; text-decoration: none; font-weight: 600;">← Back to Search</a>
    </header>

    <div class="profile-container">
      <?php if (!empty($message)): ?>
        <div class="message <?php echo $message_type; ?>">
          <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php endif; ?>

      <!-- Patient Header -->
      <div class="profile-header">
        <h2 style="color: #1f2937; margin: 0 0 20px 0;"><?php echo htmlspecialchars($patient['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
        <div class="profile-info">
          <div class="info-field">
            <div class="info-label">Patient ID</div>
            <div class="info-value"><?php echo htmlspecialchars($patient['patient_id'], ENT_QUOTES, 'UTF-8'); ?></div>
          </div>
          <div class="info-field">
            <div class="info-label">Date of Birth</div>
            <div class="info-value"><?php echo date('F d, Y', strtotime($patient['dob'])); ?></div>
          </div>
          <div class="info-field">
            <div class="info-label">Gender</div>
            <div class="info-value"><?php echo htmlspecialchars($patient['gender'] ?? 'Not Specified', ENT_QUOTES, 'UTF-8'); ?></div>
          </div>
          <div class="info-field">
            <div class="info-label">Registered Since</div>
            <div class="info-value"><?php echo date('F d, Y', strtotime($patient['created_at'])); ?></div>
          </div>
        </div>
      </div>

      <!-- Appointments Section -->
      <div class="appointments-section">
        <h3>Appointments & Schedule History</h3>
        
        <?php if (count($appointments) > 0): ?>
          <?php foreach ($appointments as $appointment): ?>
            <div class="appointment-card">
              <div class="appointment-header">
                <div>
                  <div class="appointment-date">
                    <?php echo date('F d, Y \a\t g:i A', strtotime($appointment['appointment_time'])); ?>
                  </div>
                </div>
                <div class="appointment-type">
                  <?php echo htmlspecialchars($appointment['type'] ?? 'General', ENT_QUOTES, 'UTF-8'); ?>
                </div>
              </div>

              <div class="appointment-details">
                <div class="detail-item">
                  <div class="detail-label">Status</div>
                  <div class="detail-value">
                    <span style="background: <?php echo $appointment['status'] === 'Completed' ? '#dcfce7' : ($appointment['status'] === 'Cancelled' ? '#fee2e2' : '#eff6ff'); ?>; color: <?php echo $appointment['status'] === 'Completed' ? '#059669' : ($appointment['status'] === 'Cancelled' ? '#991b1b' : '#2563eb'); ?>; padding: 4px 8px; border-radius: 4px; font-size: 0.85rem; font-weight: 600;">
                      <?php echo $appointment['status']; ?>
                    </span>
                  </div>
                </div>
                <div class="detail-item">
                  <div class="detail-label">Created</div>
                  <div class="detail-value"><?php echo date('F d, Y', strtotime($appointment['created_at'])); ?></div>
                </div>
              </div>

              <?php if (!empty($appointment['reason'])): ?>
                <div class="appointment-reason">
                  <div class="reason-label">Reason for Visit</div>
                  <div class="reason-text"><?php echo htmlspecialchars($appointment['reason'], ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
              <?php endif; ?>

              <button class="edit-btn" onclick="toggleForm('form-<?php echo $appointment['id']; ?>')">Edit Appointment</button>

              <!-- Edit Form -->
              <form method="POST" class="edit-form hidden-form" id="form-<?php echo $appointment['id']; ?>">
                <input type="hidden" name="action" value="update_appointment">
                <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">

                <div class="form-row">
                  <div class="form-group">
                    <label for="date-<?php echo $appointment['id']; ?>">Appointment Date</label>
                    <input type="date" id="date-<?php echo $appointment['id']; ?>" name="appointment_date" value="<?php echo date('Y-m-d', strtotime($appointment['appointment_time'])); ?>" required>
                  </div>
                  <div class="form-group">
                    <label for="time-<?php echo $appointment['id']; ?>">Appointment Time</label>
                    <input type="time" id="time-<?php echo $appointment['id']; ?>" name="appointment_time" value="<?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>" required>
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group">
                    <label for="type-<?php echo $appointment['id']; ?>">Type</label>
                    <input type="text" id="type-<?php echo $appointment['id']; ?>" name="appointment_type" value="<?php echo htmlspecialchars($appointment['type'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g., Check-up, Follow-up">
                  </div>
                </div>

                <div class="form-row full">
                  <div class="form-group">
                    <label for="reason-<?php echo $appointment['id']; ?>">Reason for Visit</label>
                    <textarea id="reason-<?php echo $appointment['id']; ?>" name="appointment_reason" placeholder="Enter reason for this appointment"><?php echo htmlspecialchars($appointment['reason'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                  </div>
                </div>

                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                  <button type="button" class="btn btn-secondary" onclick="toggleForm('form-<?php echo $appointment['id']; ?>')">Cancel</button>
                </div>
              </form>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="color: #6b7280; text-align: center; padding: 30px;">No appointments scheduled yet.</p>
        <?php endif; ?>

        <!-- Add New Appointment -->
        <div class="add-appointment-section">
          <h3>Schedule New Appointment</h3>
          <form method="POST">
            <input type="hidden" name="action" value="add_appointment">
            <input type="hidden" name="patient_name" value="<?php echo htmlspecialchars($patient['name'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="form-row">
              <div class="form-group">
                <label for="new_date">Appointment Date</label>
                <input type="date" id="new_date" name="new_appointment_date" required>
              </div>
              <div class="form-group">
                <label for="new_time">Appointment Time</label>
                <input type="time" id="new_time" name="new_appointment_time" required>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="new_type">Type</label>
                <input type="text" id="new_type" name="new_appointment_type" placeholder="e.g., Check-up, Follow-up" required>
              </div>
            </div>

            <div class="form-row full">
              <div class="form-group">
                <label for="new_reason">Reason for Visit</label>
                <textarea id="new_reason" name="new_appointment_reason" placeholder="Enter reason for this appointment"></textarea>
              </div>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Schedule Appointment</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    function toggleForm(formId) {
      const form = document.getElementById(formId);
      form.classList.toggle('hidden-form');
    }
  </script>
</body>
</html>
