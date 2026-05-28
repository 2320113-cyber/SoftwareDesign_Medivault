<?php
session_start();
require_once __DIR__ . '/config.php';

// If already logged in, go to dashboard
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$staff_id = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = trim($_POST['staff_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($staff_id)) {
        $errors[] = 'Staff ID is required.';
    } elseif (empty($password)) {
        $errors[] = 'Password is required.';
    } else {
        $conn = db_connect();
        
        // Get user from database
        $stmt = $conn->prepare('SELECT id, staff_id, name, password, role FROM users WHERE staff_id = ? LIMIT 1');
        $stmt->bind_param('s', $staff_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Password is correct - create session
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'staff_id' => $user['staff_id'],
                    'name' => $user['name'],
                    'role' => $user['role'],
                ];
                
                // Redirect to dashboard
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Invalid password.';
            }
        } else {
            $errors[] = 'Invalid staff ID or user not found.';
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MediVault Login</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      font-family: Arial, sans-serif;
      background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-container {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      min-height: 100vh;
    }
    .login-card {
      background: white;
      border-radius: 16px;
      box-shadow: 0 4px 24px rgba(0,0,0,0.1);
      padding: 40px 32px;
      width: 100%;
      max-width: 400px;
      text-align: center;
    }
    .login-title {
      color: #2563eb;
      font-size: 2.5rem;
      margin-bottom: 0.5rem;
      font-weight: bold;
    }
    .login-subtitle {
      color: #374151;
      font-size: 1.1rem;
      margin-bottom: 0.5rem;
    }
    .login-school {
      color: #6b7280;
      font-size: 0.95rem;
      margin-bottom: 1.5rem;
    }
    .form-group {
      margin-bottom: 1.5rem;
      text-align: left;
    }
    .form-group label {
      display: block;
      margin-bottom: 0.5rem;
      color: #374151;
      font-weight: 600;
      font-size: 0.95rem;
    }
    .form-group input {
      width: 100%;
      padding: 12px 12px;
      border: 2px solid #d1d5db;
      border-radius: 8px;
      font-size: 1rem;
      background-color: #ffffff;
      color: #1f2937;
      transition: border-color 0.3s, box-shadow 0.3s;
    }
    .form-group input:focus {
      outline: none;
      border-color: #2563eb;
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }
    .form-group input::placeholder {
      color: #9ca3af;
    }
    .login-btn {
      width: 100%;
      padding: 12px;
      background: #2563eb;
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: bold;
      cursor: pointer;
      transition: background 0.2s, transform 0.1s;
      margin-top: 1rem;
    }
    .login-btn:hover {
      background: #1e40af;
      transform: translateY(-2px);
    }
    .login-btn:active {
      transform: translateY(0);
    }
    .form-error {
      background: #fee2e2;
      border: 2px solid #fca5a5;
      color: #991b1b;
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 1rem;
      font-size: 0.95rem;
    }
    .form-success {
      background: #dcfce7;
      border: 2px solid #86efac;
      color: #166534;
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 1rem;
      font-size: 0.95rem;
    }
    .error-item {
      padding: 5px 0;
      list-style: none;
    }
    .login-logo {
      margin-bottom: 15px;
      display: flex;
      justify-content: center;
    }
    .login-logo img {
      height: 130px;
      width: auto;
    }
  </style>
</head>
<body>
  <div class="login-container">
    <div class="login-card">
      <div class="login-logo">
        <img src="logo/medivault logo.png" alt="MediVault Logo">
      </div>
      <h1 class="login-title">MediVault</h1>
      <p class="login-subtitle">Clinical Information System</p>
      <p class="login-school">University of Batangas Lipa</p>
      
      <?php if (!empty($errors)): ?>
        <div class="form-error">
          <?php foreach ($errors as $error): ?>
            <div class="error-item">• <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      
      <form method="POST" action="login.php">
        <div class="form-group">
          <label for="staff_id">Staff ID</label>
          <input type="text" id="staff_id" name="staff_id" value="<?php echo htmlspecialchars($staff_id, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter your Staff ID" required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="login-btn">Sign In</button>
      </form>
    </div>
  </div>
</body>
</html>
