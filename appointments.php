<?php
require_once __DIR__ . '/auth.php';
ensure_login();
$user = current_user();
$errors = [];
$patient_id = '';
$appointment_time = '';
$type = '';
$status = 'Scheduled';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = trim($_POST['patient_id'] ?? '');
    $appointment_time = trim($_POST['appointment_time'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $status = trim($_POST['status'] ?? 'Scheduled');

    if ($patient_id === '' || $appointment_time === '' || $type === '') {
        $errors[] = 'Please complete every appointment field.';
    } else {
        $conn = db_connect();
        $stmt = $conn->prepare('SELECT name FROM patients WHERE patient_id = ? LIMIT 1');
        $stmt->bind_param('s', $patient_id);
        $stmt->execute();
        $stmt->bind_result($patientName);
        if ($stmt->fetch()) {
            $stmt->close();
            $stmt = $conn->prepare('INSERT INTO appointments (patient_id, patient_name, appointment_time, type, status) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sssss', $patient_id, $patientName, $appointment_time, $type, $status);
            if ($stmt->execute()) {
                redirect_with_message('appointments.php', 'Appointment scheduled successfully.');
            }
            $errors[] = 'Unable to schedule appointment at this time.';
        } else {
            $errors[] = 'Patient ID not found. Please register the patient first.';
        }
        $stmt->close();
        $conn->close();
    }
}

$conn = db_connect();
$appointmentList = [];
$result = $conn->query('SELECT * FROM appointments ORDER BY appointment_time ASC LIMIT 20');
while ($row = $result->fetch_assoc()) {
    $appointmentList[] = $row;
}
$conn->close();
$flash = flash_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Appointments - MediVault</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="sidebar">
    <h2>MediVault</h2>
    <ul>
      <li><a href="index.php" tabindex="0">Dashboard</a></li>
      <li><a href="patient_search.php" tabindex="0">Find Patient</a></li>
      <li><a href="new_patient.php" tabindex="0">New Patient</a></li>
      <li><a href="appointments.php" tabindex="0">Appointments</a></li>
      <li><a href="admin.php" tabindex="0">Admin</a></li>
      <li><a href="logout.php" tabindex="0">Logout</a></li>
    </ul>
  </div>
  <div class="main-content">
    <header class="navbar">
      <h1>MediVault Virtual</h1>
    </header>
    <main>
      <section class="appointments-page">
        <div class="appointments-header">
          <h2>Appointments</h2>
          <p>Manage and view all appointments.</p>
          <?php if ($flash): ?>
            <div class="form-success"><?php echo sanitize($flash['text']); ?></div>
          <?php endif; ?>
          <?php if (!empty($errors)): ?>
            <div class="form-error">
              <?php foreach ($errors as $error): ?>
                <p><?php echo sanitize($error); ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="form-card" style="max-width: 500px; margin: 30px auto;">
            <form method="POST" action="appointments.php" style="display: flex; flex-direction: column; align-items: center; gap: 20px;">
              <div class="form-group" style="width: 100%; max-width: 400px;">
                <label for="patient_id">Patient ID</label>
                <input type="text" id="patient_id" name="patient_id" value="<?php echo sanitize($patient_id); ?>" placeholder="P-0000001" required style="width: 100%;">
              </div>
              <div class="form-group" style="width: 100%; max-width: 400px;">
                <label for="appointment_time">Appointment Time</label>
                <input type="datetime-local" id="appointment_time" name="appointment_time" value="<?php echo sanitize($appointment_time); ?>" required style="width: 100%;">
              </div>
              <div class="form-group" style="width: 100%; max-width: 400px;">
                <label for="type">Appointment Type</label>
                <input type="text" id="type" name="type" value="<?php echo sanitize($type); ?>" placeholder="Check-up, Consultation, Vaccine..." required style="width: 100%;">
              </div>
              <button type="submit" class="register-btn" style="width: 100%; max-width: 400px;">Schedule Appointment</button>
            </form>
          </div>
        </div>
        <div class="appointments-table-container">
          <table class="appointments-table">
            <thead>
              <tr>
                <th>Time</th>
                <th>Patient</th>
                <th>Type</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($appointmentList)): ?>
                <tr>
                  <td colspan="4">No appointments found yet.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($appointmentList as $appointment): ?>
                  <tr>
                    <td><span class="time-badge"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></span></td>
                    <td><?php echo sanitize($appointment['patient_name']); ?></td>
                    <td><?php echo sanitize($appointment['type']); ?></td>
                    <td><span class="status-badge <?php echo strtolower($appointment['status']); ?>"><?php echo sanitize($appointment['status']); ?></span></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
