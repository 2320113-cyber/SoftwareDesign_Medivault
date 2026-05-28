<?php
require_once __DIR__ . '/auth.php';
ensure_login();
$user = current_user();
$conn = db_connect();
$searchQuery = trim($_GET['q'] ?? '');
$results = [];

if ($searchQuery !== '') {
    $term = '%' . $searchQuery . '%';
    $stmt = $conn->prepare('SELECT patient_id, name, dob, gender, created_at FROM patients WHERE name LIKE ? OR patient_id LIKE ? ORDER BY name ASC LIMIT 25');
    $stmt->bind_param('ss', $term, $term);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
    $stmt->close();
} else {
    $result = $conn->query('SELECT patient_id, name, dob, gender, created_at FROM patients ORDER BY created_at DESC LIMIT 5');
    while ($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient Search - MediVault</title>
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
    <main class="search-main">
      <section class="search-unified">
        <div class="search-container">
          <h2>Find Patient</h2>
          <p>Search for a patient by name or ID number.</p>
          <div class="search-bar-centered">
            <form method="GET" action="patient_search.php">
              <input type="text" name="q" value="<?php echo sanitize($searchQuery); ?>" placeholder="Search patients by name or ID...">
              <button type="submit" class="search-btn">Search</button>
            </form>
          </div>
        </div>
        <h3 class="results-title">Search Results</h3>
        <div class="results-list">
          <?php if (empty($results)): ?>
            <div class="result-card">
              <p>No patients found. Try another search term.</p>
            </div>
          <?php else: ?>
            <?php foreach ($results as $patient): ?>
              <div class="result-card">
                <div class="patient-info">
                  <h3><?php echo sanitize($patient['name']); ?></h3>
                  <p class="patient-id">ID: <?php echo sanitize($patient['patient_id']); ?></p>
                  <p class="patient-status">DOB: <?php echo sanitize($patient['dob']); ?></p>
                </div>
                <a href="patient_profile.php?id=<?php echo urlencode($patient['patient_id']); ?>" class="view-btn">View Profile</a>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
