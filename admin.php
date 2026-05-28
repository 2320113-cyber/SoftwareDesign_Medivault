<?php
require_once __DIR__ . '/auth.php';
ensure_login();
if (!is_admin()) {
    redirect_with_message('index.php', 'Access denied. Admin privileges required.', 'error');
}
$user = current_user();
$errors = [];
$staff_id = '';
$name = '';
$role = 'staff';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = trim($_POST['staff_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? 'staff');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($staff_id === '' || $name === '' || $password === '' || $confirm_password === '') {
        $errors[] = 'Please complete every field for the new user.';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    } elseif (!in_array($role, ['admin', 'staff'], true)) {
        $errors[] = 'Invalid role selected.';
    } else {
        $conn = db_connect();
        $stmt = $conn->prepare('SELECT id FROM users WHERE staff_id = ? LIMIT 1');
        $stmt->bind_param('s', $staff_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = 'That staff ID is already registered.';
        } else {
            $stmt->close();
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (staff_id, name, password, role) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $staff_id, $name, $hashedPassword, $role);
            if ($stmt->execute()) {
                redirect_with_message('admin.php', 'New user created successfully.');
            }
            $errors[] = 'Unable to add the new user at this time.';
        }
        $stmt->close();
        $conn->close();
    }
}

$conn = db_connect();
$users = [];
$result = $conn->query('SELECT id, staff_id, name, role, created_at FROM users ORDER BY created_at DESC');
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$conn->close();
$flash = flash_message();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel - MediVault</title>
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
      <section class="admin-panel">
        <h2>Admin Panel</h2>
        <p>Manage staff users and system access.</p>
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
          <form method="POST" action="admin.php" style="display: flex; flex-direction: column; align-items: center; gap: 20px;">
            <div class="form-group" style="width: 100%; max-width: 400px;">
              <label for="staff_id">Staff ID</label>
              <input type="text" id="staff_id" name="staff_id" value="<?php echo sanitize($staff_id); ?>" placeholder="admin" required style="width: 100%;">
            </div>
            <div class="form-group" style="width: 100%; max-width: 400px;">
              <label for="name">Name</label>
              <input type="text" id="name" name="name" value="<?php echo sanitize($name); ?>" placeholder="Jane Doe" required style="width: 100%;">
            </div>
            <div class="form-group" style="width: 100%; max-width: 400px;">
              <label for="role">Role</label>
              <select id="role" name="role" required style="width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 1rem;">
                <option value="staff" <?php echo $role === 'staff' ? 'selected' : ''; ?>>Staff</option>
                <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
              </select>
            </div>
            <div class="form-group" style="width: 100%; max-width: 400px;">
              <label for="password">Password</label>
              <input type="password" id="password" name="password" required style="width: 100%;">
            </div>
            <div class="form-group" style="width: 100%; max-width: 400px;">
              <label for="confirm_password">Confirm Password</label>
              <input type="password" id="confirm_password" name="confirm_password" required style="width: 100%;">
            </div>
            <button type="submit" class="register-btn" style="width: 100%; max-width: 400px;">Create User</button>
          </form>
        </div>
        <section class="appointments">
          <h3>System Users</h3>
          <div class="appointment-cards">
            <?php if (empty($users)): ?>
              <div class="appointment-card">No user accounts have been created yet.</div>
            <?php else: ?>
              <?php foreach ($users as $appUser): ?>
                <div class="appointment-card">
                  <div class="appointment-details">
                    <h4><?php echo sanitize($appUser['name']); ?></h4>
                    <p class="appointment-type">Staff ID: <?php echo sanitize($appUser['staff_id']); ?></p>
                    <span class="appointment-type">Role: <?php echo sanitize($appUser['role']); ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>
      </section>
    </main>
  </div>
</body>
</html>
