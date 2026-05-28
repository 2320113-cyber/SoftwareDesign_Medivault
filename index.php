<?php
require_once __DIR__ . '/auth.php';
ensure_login();
$user = current_user();
$conn = db_connect();

$countPatients = 0;
$countAppointments = 0;
$dashboardAppointments = [];

$result = $conn->query('SELECT COUNT(*) AS total FROM patients');
if ($result) {
    $countPatients = (int) $result->fetch_assoc()['total'];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM appointments WHERE appointment_time >= NOW()");
if ($result) {
    $countAppointments = (int) $result->fetch_assoc()['total'];
}

$stmt = $conn->prepare("SELECT a.*, p.name AS patient_name FROM appointments a LEFT JOIN patients p ON a.patient_id = p.patient_id ORDER BY a.appointment_time ASC LIMIT 3");
$stmt->execute();
$appointmentsResult = $stmt->get_result();
while ($row = $appointmentsResult->fetch_assoc()) {
    $dashboardAppointments[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MediVault Dashboard</title>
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
      <div>
        <h1>MediVault Virtual</h1>
        <p class="date">Welcome, <?php echo sanitize($user['name']); ?></p>
      </div>
      <div class="notifications">
        <span class="dot"></span>
        <span>Signed in as <?php echo sanitize($user['role']); ?></span>
      </div>
    </header>
    <main>
      <section class="dashboard-header">
        <h2>Dashboard</h2>
        <p>Welcome back! Here's your clinic overview.</p>
      </section>
      <section class="stats-grid">
        <div class="stat-card blue">
          <p>Total Patients</p>
          <h3><?php echo $countPatients; ?></h3>
          <span>Added records in the database</span>
        </div>
        <div class="stat-card green">
          <p>Upcoming Appointments</p>
          <h3><?php echo $countAppointments; ?></h3>
          <span>Scheduled from today onward</span>
        </div>
      </section>
      <section class="appointments">
        <h3>Upcoming Appointments</h3>
        <div class="appointment-cards">
          <?php if (empty($dashboardAppointments)): ?>
            <div class="appointment-card">
              <p>No upcoming appointments yet.</p>
            </div>
          <?php else: ?>
            <?php foreach ($dashboardAppointments as $appointment): ?>
              <div class="appointment-card">
                <div class="time-badge"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></div>
                <div class="appointment-details">
                  <h4><?php echo sanitize($appointment['patient_name'] ?: $appointment['patient_name']); ?></h4>
                  <p class="appointment-type"><?php echo sanitize($appointment['type']); ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
