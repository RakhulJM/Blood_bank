<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
	header('Location: hospital_login.php');
	exit;
} 

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Handle new blood request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$blood_group = trim($_POST['blood_group'] ?? '');
	$units = (int)($_POST['units'] ?? 0);
	if ($blood_group !== '' && $units > 0) {
		$ins = $conn->prepare('INSERT INTO requests (donor_id, hospital_id, blood_group, units, status) VALUES (0, ?, ?, ?, "pending")');
		$ins->bind_param('isi', $hospital_id, $blood_group, $units);
		$ins->execute();
		$ins->close();
		header('Location: hospital_dashboard.php'); 
		exit;
	}
}

// Requests list for this hospital with donor name if available
$reqSql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at as created_at,
				CONCAT(d.name) as donor_name
			FROM requests r
			LEFT JOIN donors d ON r.donor_id = d.id
			WHERE r.hospital_id = ?
			ORDER BY r.requested_at DESC";
$reqStmt = $conn->prepare($reqSql);
$reqStmt->bind_param('i', $hospital_id);
$reqStmt->execute();
$result = $reqStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood Bridge - Hospital Dashboard</title>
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

.welcome-card {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  border-radius: 15px;
  padding: 25px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
  margin-bottom: 30px;
  position: relative;
  overflow: hidden;
}

.welcome-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,186.7C384,213,480,235,576,213.3C672,192,768,128,864,128C960,128,1056,192,1152,192C1248,192,1344,128,1392,96L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
  background-size: cover;
  background-position: center bottom;
}

.welcome-content {
  position: relative;
  z-index: 1;
}

.welcome-content h2 {
  font-weight: 700;
  margin-bottom: 10px;
  font-size: 1.8rem;
}

.welcome-content p {
  opacity: 0.9;
  margin-bottom: 15px;
}

.request-stats {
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
  background: linear-gradient(135deg, var(--info), #0d47a1);
}

.stat-card:nth-child(3) .stat-icon {
  background: linear-gradient(135deg, var(--success), #2e7d32);
}

.stat-card:nth-child(4) .stat-icon {
  background: linear-gradient(135deg, var(--warning), #f57c00);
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

/* New Request Form */
.new-request-section {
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

.form-group {
  margin-bottom: 20px;
}

.form-label {
  font-weight: 600;
  color: var(--dark);
  margin-bottom: 8px;
  display: flex;
  align-items: center;
}

.form-label i {
  margin-right: 8px;
  color: var(--primary);
  width: 20px;
}

.form-control, .form-select {
  border-radius: 10px;
  padding: 12px 15px;
  border: 2px solid #e0e0e0;
  transition: all 0.3s ease;
  font-size: 1rem;
}

.form-control:focus, .form-select:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 0.25rem rgba(26, 35, 126, 0.25);
}

.btn-primary {
  background: linear-gradient(to right, var(--primary), var(--primary-dark));
  border: none;
  border-radius: 10px;
  padding: 12px 30px;
  font-weight: 600;
  font-size: 1rem;
  transition: all 0.3s ease;
  width: 100%;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(26, 35, 126, 0.4);
}

.blood-group-options {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 10px;
  margin-top: 10px;
}

.blood-group-option {
  border: 2px solid #e0e0e0;
  border-radius: 10px;
  padding: 15px 5px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  font-weight: 600;
  background: white;
}

.blood-group-option:hover {
  border-color: var(--primary);
  background: rgba(26, 35, 126, 0.05);
}

.blood-group-option.selected {
  border-color: var(--primary);
  background: var(--primary);
  color: white;
}

/* Requests Table */
.requests-section {
  background: white;
  border-radius: 15px;
  padding: 25px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  margin-bottom: 30px;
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

/* Quick Actions */
.quick-actions {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.action-card {
  background: white;
  border-radius: 12px;
  padding: 25px 20px;
  text-align: center;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  cursor: pointer;
  border: 1px solid rgba(0, 0, 0, 0.05);
}

.action-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
  border-color: var(--primary);
}

.action-icon {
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

.action-card:nth-child(2) .action-icon {
  background: linear-gradient(135deg, var(--info), #0d47a1);
}

.action-card:nth-child(3) .action-icon {
  background: linear-gradient(135deg, var(--success), #2e7d32);
}

.action-card h4 {
  font-size: 1rem;
  font-weight: 600;
  margin-bottom: 5px;
  color: var(--dark);
}

.action-card p {
  font-size: 0.85rem;
  color: #6c757d;
  margin-bottom: 0;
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
  .request-stats {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .quick-actions {
    grid-template-columns: 1fr;
  }
  
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .blood-group-options {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 576px) {
  .dashboard-header h1 {
    font-size: 1.8rem;
  }
  
  .welcome-content h2 {
    font-size: 1.5rem;
  }
  
  .navbar-brand span {
    display: none;
  }
  
  .request-stats {
    grid-template-columns: 1fr;
  }
  
  .blood-group-options {
    grid-template-columns: 1fr;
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
          <a class="nav-link active" href="#"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="hospital_request_history.php"><i class="fas fa-history me-1"></i> Request History</a>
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
        <h1>Hospital Dashboard</h1>
        <p>Manage blood requests and track donor responses</p>
      </div>
    </div>

    <!-- Welcome Card -->
    <div class="welcome-card">
      <div class="welcome-content">
        <h2>Welcome, <?php echo $hospital_name; ?>!</h2>
        <p>Access our network of blood donors to fulfill your blood requirements efficiently.</p>
        <div class="d-flex flex-wrap gap-2">
          <span class="badge bg-light text-dark"><i class="fas fa-shield-alt me-1"></i> Verified Hospital</span>
          <span class="badge bg-light text-dark"><i class="fas fa-bolt me-1"></i> Quick Response</span>
        </div>
      </div>
    </div>

    <!-- Request Stats -->
    <div class="request-stats">
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-hand-holding-heart"></i>
        </div>
        <div class="stat-number">
          <?php 
          $total_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
          echo $total_requests;
          ?>
        </div>
        <div class="stat-label">Total Requests</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-number">
          <?php 
          $pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'pending'")->fetch_assoc()['count'];
          echo $pending_requests;
          ?>
        </div>
        <div class="stat-label">Pending</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-number">
          <?php 
          $completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'completed'")->fetch_assoc()['count'];
          echo $completed_requests;
          ?>
        </div>
        <div class="stat-label">Completed</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-user-friends"></i>
        </div>
        <div class="stat-number">
          <?php 
          $unique_donors = $conn->query("SELECT COUNT(DISTINCT donor_id) as count FROM requests WHERE hospital_id = $hospital_id AND donor_id IS NOT NULL")->fetch_assoc()['count'];
          echo $unique_donors;
          ?>
        </div>
        <div class="stat-label">Donors Helped</div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
      <div class="action-card">
        <div class="action-icon">
          <i class="fas fa-search"></i>
        </div>
        <h4>Find Donors</h4>
        <p>Search for available blood donors</p>
      </div>
      
      <div class="action-card">
        <div class="action-icon">
          <i class="fas fa-chart-line"></i>
        </div>
        <h4>Analytics</h4>
        <p>View request statistics and trends</p>
      </div>
      
      <div class="action-card">
        <div class="action-icon">
          <i class="fas fa-bell"></i>
        </div>
        <h4>Notifications</h4>
        <p>Manage alerts and reminders</p>
      </div>
    </div>

    <!-- New Request Form -->
    <div class="new-request-section">
      <h3 class="section-title">
        <i class="fas fa-plus-circle"></i> Post New Blood Request
      </h3>
      <form method="post" id="requestForm">
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label class="form-label">
                <i class="fas fa-tint"></i> Blood Group
              </label>
              <div class="blood-group-options">
                <div class="blood-group-option" data-value="A+">A+</div>
                <div class="blood-group-option" data-value="A-">A-</div>
                <div class="blood-group-option" data-value="B+">B+</div>
                <div class="blood-group-option" data-value="B-">B-</div>
                <div class="blood-group-option" data-value="O+">O+</div>
                <div class="blood-group-option" data-value="O-">O-</div>
                <div class="blood-group-option" data-value="AB+">AB+</div>
                <div class="blood-group-option" data-value="AB-">AB-</div>
                <div class="blood-group-option" data-value="A1+">A1+</div>
                <div class="blood-group-option" data-value="A2+">A2+</div>
                <div class="blood-group-option" data-value="A1-">A1-</div>
                <div class="blood-group-option" data-value="A2-">A2-</div>
                <div class="blood-group-option" data-value="A1B+">A1B+</div>
                <div class="blood-group-option" data-value="A2B+">A2B+</div>
                <div class="blood-group-option" data-value="A1B-">A1B-</div>
                <div class="blood-group-option" data-value="BOMBAY">BOMBAY BLOOD</div>
              </div>
              <input type="hidden" name="blood_group" id="blood_group" required>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label for="units" class="form-label">
                <i class="fas fa-flask"></i> Units Required
              </label>
              <input type="number" name="units" id="units" class="form-control" placeholder="Enter number of units" min="1" max="10" required>
              <small class="form-text text-muted">Typically 1 unit = 450ml of blood</small>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-paper-plane me-2"></i> Submit Blood Request
        </button>
      </form>
    </div>

    <!-- Blood Requests -->
    <div class="requests-section">
      <div class="section-title">
        <div>
          <i class="fas fa-list-alt"></i> My Blood Requests
        </div>
        <div class="text-muted" style="font-size: 0.9rem;">
          <i class="fas fa-info-circle me-1"></i> Track your blood request status
        </div>
      </div>
      
      <div class="table-container">
        <table class="table">
          <thead>
            <tr>
              <th>Request ID</th>
              <th>Donor</th>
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
                      <?php echo $row['donor_name']; ?>
                    </div>
                  <?php else: ?>
                    <span class="text-muted">Awaiting donor</span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge bg-danger"><?php echo $row['blood_group']; ?></span>
                </td>
                <td><?php echo $row['units']; ?> unit(s)</td>
                <td><?php echo date('M j, Y', strtotime($row['created_at'] ?? 'now')); ?></td>
                <td>
                  <span class="status-badge <?php echo $status_class; ?>">
                    <?php echo ucfirst($row['status']); ?>
                  </span>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr>
                <td colspan="6">
                  <div class="no-requests">
                    <i class="fas fa-inbox"></i>
                    <h4>No requests yet</h4>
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
      <p>&copy;  Blood Bridge Blood Bank Management System. Partnering to save lives.</p>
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

  // Blood group selection
  const bloodGroupOptions = document.querySelectorAll('.blood-group-option');
  const bloodGroupInput = document.getElementById('blood_group');
  
  bloodGroupOptions.forEach(option => {
    option.addEventListener('click', function() {
      bloodGroupOptions.forEach(opt => opt.classList.remove('selected'));
      this.classList.add('selected');
      bloodGroupInput.value = this.getAttribute('data-value');
    });
  });

  // Form validation
  const requestForm = document.getElementById('requestForm');
  requestForm.addEventListener('submit', function(e) {
    if (!bloodGroupInput.value) {
      e.preventDefault();
      alert('Please select a blood group');
      return;
    }
    
    const units = document.getElementById('units').value;
    if (!units || units < 1) {
      e.preventDefault();
      alert('Please enter a valid number of units');
      return;
    }
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Submitting...';
    submitBtn.disabled = true;
  });

  // Add hover effects to action cards
  const actionCards = document.querySelectorAll('.action-card');
  actionCards.forEach(card => {
    card.addEventListener('mouseenter', function() {
      this.style.transform = 'translateY(-5px)';
    });
    
    card.addEventListener('mouseleave', function() {
      this.style.transform = 'translateY(0)';
    });
  });

  // Add click functionality to action cards
  actionCards[0].addEventListener('click', function() {
    window.location.href = 'find_donors.php';
  });
  
  actionCards[1].addEventListener('click', function() {
    window.location.href = 'analytics.php';
  });
  
  actionCards[2].addEventListener('click', function() {
    window.location.href = 'notifications.php';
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