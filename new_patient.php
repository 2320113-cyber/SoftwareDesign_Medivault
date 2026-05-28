<?php
require_once __DIR__ . '/auth.php';
ensure_login();
$user = current_user();
$errors = [];
$name = '';
$dob = '';
$patient_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $patient_id = trim($_POST['patient_id'] ?? '');

    if ($name === '' || $dob === '' || $patient_id === '') {
        $errors[] = 'Please complete every field before submitting.';
    } elseif (!preg_match('/^[A-Za-z0-9\-\s]+$/', $patient_id)) {
        $errors[] = 'Patient ID can only contain letters, numbers, spaces, and dashes.';
    } else {
        $conn = db_connect();
        $stmt = $conn->prepare('SELECT id FROM patients WHERE patient_id = ? LIMIT 1');
        $stmt->bind_param('s', $patient_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = 'That Patient ID is already registered.';
        } else {
            $stmt->close();
            $stmt = $conn->prepare('INSERT INTO patients (patient_id, name, dob) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $patient_id, $name, $dob);
            if ($stmt->execute()) {
                redirect_with_message('new_patient.php', 'Patient registered successfully.');
            }
            $errors[] = 'Unable to register patient at this time.';
        }
        $stmt->close();
        $conn->close();
    }
}
$flash = flash_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New Patient - MediVault</title>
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
    <main class="new-patient-main">
      <section class="new-patient-form">
        <div class="form-card">
          <div class="form-header">
            <h2>Register New Patient</h2>
            <p>Add a new patient to the MediVault system.</p>
          </div>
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
          <form method="POST" action="new_patient.php">
            <div class="form-group">
              <label for="name">Full Name</label>
              <input type="text" id="name" name="name" value="<?php echo sanitize($name); ?>" placeholder="John Doe" required>
            </div>
            <div class="form-group">
              <label for="dob">Date of Birth</label>
              <input type="date" id="dob" name="dob" value="<?php echo sanitize($dob); ?>" required>
            </div>
            <div class="form-group">
              <label for="patient_id">Patient ID</label>
              <input type="text" id="patient_id" name="patient_id" value="<?php echo sanitize($patient_id); ?>" placeholder="P-0000001" required>
            </div>
            <button type="submit" class="register-btn">Register Patient</button>
          </form>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
