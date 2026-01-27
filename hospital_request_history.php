<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php'); 
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Fetch all requests for this hospital with donor information
$reqSql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at as created_at,
            CONCAT(d.name) as donor_name, d.phone as donor_phone, d.email as donor_email
        FROM requests r
        LEFT JOIN donors d ON r.donor_id = d.id
        WHERE r.hospital_id = ?
        ORDER BY r.requested_at DESC";
$reqStmt = $conn->prepare($reqSql);
$reqStmt->bind_param('i', $hospital_id);
$reqStmt->execute();
$result = $reqStmt->get_result();

// Get statistics
$total_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'pending'")->fetch_assoc()['count'];
$completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'completed'")->fetch_assoc()['count'];
$cancelled_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'cancelled'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood Bridge - Request History</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #1a237e;
  --primary-dark: #0d1452;
  --secondary: #e53935;
  --light: #f5f5f5;
  --dark: #212121;
  --success: #43a047;
  --warning: #ff9800;
  --info: #2196f3;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Poppins', sans-serif;
  background: #f8f9fa;
  color: var(--dark);
  min-height: 100vh;
}

/* Navbar */
.navbar {
  background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important;
  box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
  padding: 15px 0;
}

.navbar-brand {
  font-weight: 700;
  font-size: 1.5rem;
  display: flex;
  align-items: center;
}

.navbar-brand i {
  margin-right: 10px;
  font-size: 1.3rem;
}

.navbar-nav .nav-link {
  font-weight: 500;
  margin: 0 5px;
  transition: all 0.3s ease;
  border-radius: 5px;
  padding: 8px 15px;
}

.navbar-nav .nav-link:hover {
  background: rgba(255, 255, 255, 0.15);
}

.navbar-nav .nav-link.active {
  background: rgba(255, 255, 255, 0.2);
}

.user-info {
  display: flex;
  align-items: center;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 50px;
  padding: 5px 15px;
}

.user-info i {
  margin-right: 8px;
}

/* Dashboard */
.dashboard {
  padding: 30px 0;
}

.dashboard-header {
  margin-bottom: 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 15px;
}

.dashboard-header h1 {
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 5px;
}

.dashboard-header p {
  color: #6c757d;
  font-size: 1.1rem;
  margin-bottom: 0;
}

/* Stats Cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.stat-card {
  background: white;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
  text-align: center;
  transition: all 0.3s ease;
  border-left: 4px solid var(--primary);
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.stat-card:nth-child(2) {
  border-left-color: var(--warning);
}

.stat-card:nth-child(3) {
  border-left-color: var(--success);
}

.stat-card:nth-child(4) {
  border-left-color: var(--secondary);
}

.stat-icon {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 15px;
  font-size: 1.5rem;
  color: white;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.stat-card:nth-child(2) .stat-icon {
  background: linear-gradient(135deg, var(--warning), #f57c00);
}

.stat-card:nth-child(3) .stat-icon {
  background: linear-gradient(135deg, var(--success), #2e7d32);
}

.stat-card:nth-child(4) .stat-icon {
  background: linear-gradient(135deg, var(--secondary), #c62828);
}

.stat-number {
  font-size: 2rem;
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 5px;
}

.stat-label {
  font-size: 0.9rem;
  color: #6c757d;
  font-weight: 500;
}

/* Requests Table */
.requests-section {
  background: white;
  border-radius: 15px;
  padding: 25px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  margin-bottom: 30px;
}

.section-title {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 20px;
  padding-bottom: 10px;
  border-bottom: 2px solid rgba(0, 0, 0, 0.05);
  display: flex;
  align-items: center;
}

.section-title i {
  margin-right: 10px;
  color: var(--primary);
}

.table-container {
  overflow-x: auto;
  border-radius: 10px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.table {
  margin-bottom: 0;
  border-collapse: separate;
  border-spacing: 0;
}

.table thead th {
  background: linear-gradient(to right, var(--primary), var(--primary-dark));
  color: white;
  font-weight: 600;
  border: none;
  padding: 15px;
  text-align: center;
}

.table tbody td {
  padding: 15px;
  text-align: center;
  vertical-align: middle;
  border-bottom: 1px solid #e9ecef;
}

.table tbody tr {
  transition: all 0.3s ease;
}

.table tbody tr:hover {
  background: rgba(26, 35, 126, 0.03);
  transform: translateY(-1px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.status-badge {
  padding: 6px 12px;
  border-radius: 50px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-pending {
  background: rgba(255, 152, 0, 0.1);
  color: var(--warning);
  border: 1px solid rgba(255, 152, 0, 0.2);
}

.status-completed {
  background: rgba(67, 160, 71, 0.1);
  color: var(--success);
  border: 1px solid rgba(67, 160, 71, 0.2);
}

.status-cancelled {
  background: rgba(229, 57, 53, 0.1);
  color: var(--secondary);
  border: 1px solid rgba(229, 57, 53, 0.2);
}

.no-requests {
  text-align: center;
  padding: 40px 20px;
  color: #6c757d;
}

.no-requests i {
  font-size: 3rem;
  margin-bottom: 15px;
  color: #dee2e6;
}

.no-requests h4 {
  font-weight: 600;
  margin-bottom: 10px;
  color: #6c757d;
}

/* Footer */
.footer {
  text-align: center;
  padding: 20px 0;
  color: #6c757d;
  font-size: 0.9rem;
  border-top: 1px solid rgba(0, 0, 0, 0.05);
  margin-top: 40px;
}

/* Responsive */
@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (max-width: 576px) {
  .dashboard-header h1 {
    font-size: 1.8rem;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .navbar-brand span {
    display: none;
  }
  
  .table thead th,
  .table tbody td {
    padding: 10px 8px;
    font-size: 0.85rem;
  }
}
</style>
</head>
<body>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="#">
      <i class="fas fa-hospital"></i>
      <span>Blood Bridge Hospital</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="hospital_dashboard.php"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="#"><i class="fas fa-history me-1"></i> Request History</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="hospital_settings.php"><i class="fas fa-cog me-1"></i> Settings</a>
        </li>
        <li class="nav-item">
          <div class="user-info">
            <i class="fas fa-hospital-user"></i>
            <span>Hello, <?php echo $hospital_name; ?></span>
          </div>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Dashboard Content -->
<div class="dashboard">
  <div class="container">
    <!-- Dashboard Header -->
    <div class="dashboard-header">
      <div>
        <h1>Request History</h1>
        <p>Complete history of all your blood requests and their status</p>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-list-alt"></i>
        </div>
        <div class="stat-number"><?php echo $total_requests; ?></div>
        <div class="stat-label">Total Requests</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-number"><?php echo $pending_requests; ?></div>
        <div class="stat-label">Pending</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-number"><?php echo $completed_requests; ?></div>
        <div class="stat-label">Completed</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-number"><?php echo $cancelled_requests; ?></div>
        <div class="stat-label">Cancelled</div>
      </div>
    </div>

    <!-- Blood Requests History -->
    <div class="requests-section">
      <h3 class="section-title">
        <i class="fas fa-history"></i> Complete Request History
      </h3>
      
      <div class="table-container">
        <table class="table">
          <thead>
            <tr>
              <th>Request ID</th>
              <th>Donor</th>
              <th>Contact</th>
              <th>Blood Group</th>
              <th>Units</th>
              <th>Date</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if($result->num_rows > 0): 
              while($row = $result->fetch_assoc()): 
                $status_class = '';
                if($row['status'] == 'completed') $status_class = 'status-completed';
                else if($row['status'] == 'pending') $status_class = 'status-pending';
                else if($row['status'] == 'cancelled') $status_class = 'status-cancelled';
            ?>
              <tr>
                <td><strong>#<?php echo $row['id']; ?></strong></td>
                <td>
                  <?php if($row['donor_name']): ?>
                    <div class="d-flex align-items-center justify-content-center">
                      <i class="fas fa-user me-2 text-primary"></i>
                      <?php echo htmlspecialchars($row['donor_name']); ?>
                    </div>
                  <?php else: ?>
                    <span class="text-muted">Awaiting donor</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if($row['donor_phone']): ?>
                    <small class="text-muted">
                      <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($row['donor_phone']); ?><br>
                      <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($row['donor_email']); ?>
                    </small>
                  <?php else: ?>
                    <span class="text-muted">-</span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge bg-danger"><?php echo $row['blood_group']; ?></span>
                </td>
                <td><?php echo $row['units']; ?> unit(s)</td>
                <td><?php echo date('M j, Y g:i A', strtotime($row['created_at'] ?? 'now')); ?></td>
                <td>
                  <span class="status-badge <?php echo $status_class; ?>">
                    <?php echo ucfirst($row['status']); ?>
                  </span>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr>
                <td colspan="7">
                  <div class="no-requests">
                    <i class="fas fa-inbox"></i>
                    <h4>No requests found</h4>
                    <p>You haven't posted any blood requests yet.</p>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Footer -->
    <div class="footer">
      <p>&copy; 2023 Blood Bridge Blood Bank Management System. Partnering to save lives.</p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Add interactive animations
document.addEventListener('DOMContentLoaded', function() {
  // Animate stats counter
  const statNumbers = document.querySelectorAll('.stat-number');
  statNumbers.forEach(stat => {
    const target = parseInt(stat.textContent);
    let current = 0;
    const increment = target / 30;
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        current = target;
        clearInterval(timer);
      }
      stat.textContent = Math.floor(current);
    }, 50);
  });

  // Add animation to table rows
  const tableRows = document.querySelectorAll('.table tbody tr');
  tableRows.forEach((row, index) => {
    row.style.opacity = '0';
    row.style.transform = 'translateY(10px)';
    
    setTimeout(() => {
      row.style.transition = 'all 0.5s ease';
      row.style.opacity = '1';
      row.style.transform = 'translateY(0)';
    }, index * 100);
  });
});
</script>
</body>
</html>


