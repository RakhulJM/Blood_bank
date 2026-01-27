<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
	header('Location: donor_login.php');
	exit;
} 

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');

$sql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at,
		h.name AS hospital_name
		FROM requests r
		LEFT JOIN hospitals h ON h.id = r.hospital_id
		WHERE r.donor_id = ? AND r.status = 'completed'
		ORDER BY r.requested_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $donor_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Donor - Donation History</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root { --primary:#e53935; --primary-dark:#c62828; --dark:#212121; }
body{font-family:'Poppins',sans-serif;background:#f8f9fa;color:var(--dark)}
.navbar{background:linear-gradient(to right,var(--primary),var(--primary-dark))!important}
.dashboard{padding:30px 0}
.table thead th{background:linear-gradient(to right,var(--primary),var(--primary-dark));color:#fff;border:none}
.badge{font-weight:600}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="donor_dashboard.php"><i class="fas fa-tint me-2"></i>Blood Bridge</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div id="nav" class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="donor_dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link active" href="#">Donation History</a></li>
        <li class="nav-item"><a class="nav-link" href="donor_profile.php">Profile</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="dashboard">
  <div class="container">
    <h1 class="h3 mb-3">Donation History</h1>

    <div class="card p-3">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th><th>Hospital</th><th>Blood</th><th>Units</th><th>Date</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($result && $result->num_rows > 0): while($row = $result->fetch_assoc()): ?>
              <tr>
                <td>#<?php echo (int)$row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['hospital_name'] ?? ''); ?></td>
                <td><span class="badge bg-danger"><?php echo htmlspecialchars($row['blood_group']); ?></span></td>
                <td><?php echo (int)$row['units']; ?></td>
                <td><?php echo date('M j, Y', strtotime($row['requested_at'] ?? 'now')); ?></td>
                <td><span class="badge bg-success">Completed</span></td>
              </tr>
            <?php endwhile; else: ?>
              <tr><td colspan="6" class="text-center text-muted py-4">No completed donations yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

