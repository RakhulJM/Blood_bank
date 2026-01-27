<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
	header('Location: admin_login.php');
	exit;
}

$total_donors = (int)($conn->query('SELECT COUNT(*) AS c FROM donors')->fetch_assoc()['c'] ?? 0);
$total_hospitals = (int)($conn->query('SELECT COUNT(*) AS c FROM hospitals')->fetch_assoc()['c'] ?? 0);
$total_requests = (int)($conn->query('SELECT COUNT(*) AS c FROM requests')->fetch_assoc()['c'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood Bridge - Admin Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #e53935;
  --primary-dark: #c62828; 
  --secondary: #1a237e;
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
}

.dashboard-header h1 {
  font-weight: 700;
  color: var(--dark);
  margin-bottom: 10px;
}

.dashboard-header p {
  color: #6c757d;
  font-size: 1.1rem;
}

/* Stats Cards */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 25px;
  margin-bottom: 40px;
}

.stat-card {
  background: white;
  border-radius: 15px;
  padding: 25px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  border-left: 4px solid var(--primary);
  position: relative;
  overflow: hidden;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.stat-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, rgba(229, 57, 53, 0.03) 0%, rgba(198, 40, 40, 0.03) 100%);
  z-index: 0;
}

.stat-card.donors {
  border-left-color: var(--primary);
}

.stat-card.hospitals {
  border-left-color: var(--info);
}

.stat-card.requests {
  border-left-color: var(--success);
}

.stat-card-content {
  position: relative;
  z-index: 1;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.stat-info h3 {
  font-size: 0.9rem;
  font-weight: 600;
  color: #6c757d;
  margin-bottom: 5px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-number {
  font-size: 2.5rem;
  font-weight: 700;
  color: var(--dark);
  line-height: 1;
}

.stat-icon {
  width: 70px;
  height: 70px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.8rem;
  color: white;
}

.stat-card.donors .stat-icon {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
}

.stat-card.hospitals .stat-icon {
  background: linear-gradient(135deg, var(--info), #0d47a1);
}

.stat-card.requests .stat-icon {
  background: linear-gradient(135deg, var(--success), #2e7d32);
}

/* Quick Actions */
.quick-actions {
  margin-bottom: 40px;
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

.actions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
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

.action-card:nth-child(4) .action-icon {
  background: linear-gradient(135deg, #ff9800, #f57c00);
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

/* Recent Activity */
.recent-activity {
  background: white;
  border-radius: 15px;
  padding: 25px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  margin-bottom: 40px;
}

.activity-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.activity-item {
  display: flex;
  align-items: center;
  padding: 15px 0;
  border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

.activity-item:last-child {
  border-bottom: none;
}

.activity-icon {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 15px;
  font-size: 1rem;
  color: white;
  background: var(--primary);
}

.activity-info {
  flex: 1;
}

.activity-info h5 {
  font-size: 0.95rem;
  font-weight: 600;
  margin-bottom: 3px;
  color: var(--dark);
}

.activity-info p {
  font-size: 0.85rem;
  color: #6c757d;
  margin-bottom: 0;
}

.activity-time {
  font-size: 0.8rem;
  color: #6c757d;
}

/* Blood Inventory */
.blood-inventory {
  background: white;
  border-radius: 15px;
  padding: 25px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
}

.blood-types {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
  gap: 15px;
}

.blood-type {
  text-align: center;
  padding: 20px 15px;
  border-radius: 10px;
  background: rgba(229, 57, 53, 0.05);
  transition: all 0.3s ease;
}

.blood-type:hover {
  transform: translateY(-3px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.blood-type.positive {
  border-top: 3px solid var(--primary);
}

.blood-type.negative {
  border-top: 3px solid var(--info);
}

.blood-group {
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 10px;
  color: var(--dark);
}

.blood-count {
  font-size: 1.8rem;
  font-weight: 700;
  color: var(--primary);
  margin-bottom: 5px;
}

.blood-label {
  font-size: 0.8rem;
  color: #6c757d;
  text-transform: uppercase;
  letter-spacing: 0.5px;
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
    grid-template-columns: 1fr;
  }
  
  .actions-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .blood-types {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (max-width: 576px) {
  .dashboard-header h1 {
    font-size: 1.8rem;
  }
  
  .actions-grid {
    grid-template-columns: 1fr;
  }
  
  .blood-types {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .navbar-brand span {
    display: none;
  }
}
</style>
</head>
<body>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="#">
      <i class="fas fa-tint"></i>
      <span>Blood Bridge Admin</span>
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
          <a class="nav-link" href="admin_donors.php"><i class="fas fa-users me-1"></i> Donors</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_hospitals.php"><i class="fas fa-hospital me-1"></i> Hospitals</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_requests.php"><i class="fas fa-hand-holding-heart me-1"></i> Requests</a>
        </li>
        <li class="nav-item">
          <div class="user-info">
            <i class="fas fa-user-shield"></i>
            <span>Hello, Admin</span>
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
      <h1>Admin Dashboard</h1>
      <p>Welcome back! Here's an overview of your blood bank management system.</p>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card donors">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Total Donors</h3>
            <div class="stat-number"><?php echo $total_donors; ?></div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-users"></i>
          </div>
        </div>
      </div>
      
      <div class="stat-card hospitals">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Total Hospitals</h3>
            <div class="stat-number"><?php echo $total_hospitals; ?></div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-hospital"></i>
          </div>
        </div>
      </div>
      
      <div class="stat-card requests">
        <div class="stat-card-content">
          <div class="stat-info">
            <h3>Total Requests</h3>
            <div class="stat-number"><?php echo $total_requests; ?></div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-hand-holding-heart"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
      <h3 class="section-title">
        <i class="fas fa-bolt"></i> Quick Actions
      </h3>
      <div class="actions-grid">
        <div class="action-card">
          <div class="action-icon">
            <i class="fas fa-user-plus"></i>
          </div>
          <h4>Add Donor</h4>
          <p>Register new blood donor</p>
        </div>
        
        <div class="action-card">
          <div class="action-icon">
            <i class="fas fa-hospital-user"></i>
          </div>
          <h4>Manage Hospitals</h4>
          <p>View and edit hospitals</p>
        </div>
        
        <div class="action-card">
          <div class="action-icon">
            <i class="fas fa-file-medical"></i>
          </div>
          <h4>Process Requests</h4>
          <p>Handle blood requests</p>
        </div>
        
        <div class="action-card">
          <div class="action-icon">
            <i class="fas fa-chart-bar"></i>
          </div>
          <h4>View Reports</h4>
          <p>Generate analytics</p>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-lg-8">
        <!-- Recent Activity -->
        <div class="recent-activity">
          <h3 class="section-title">
            <i class="fas fa-history"></i> Recent Activity
          </h3>
          <ul class="activity-list">
            <li class="activity-item">
              <div class="activity-icon">
                <i class="fas fa-user-plus"></i>
              </div>
              <div class="activity-info">
                <h5>New Donor Registered</h5>
                <p>John Doe signed up as a blood donor</p>
              </div>
              <div class="activity-time">10 min ago</div>
            </li>
            <li class="activity-item">
              <div class="activity-icon">
                <i class="fas fa-hand-holding-heart"></i>
              </div>
              <div class="activity-info">
                <h5>Blood Request Submitted</h5>
                <p>City Hospital requested 3 units of O+ blood</p>
              </div>
              <div class="activity-time">1 hour ago</div>
            </li>
            <li class="activity-item">
              <div class="activity-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="activity-info">
                <h5>Request Fulfilled</h5>
                <p>Blood request from General Hospital completed</p>
              </div>
              <div class="activity-time">3 hours ago</div>
            </li>
            <li class="activity-item">
              <div class="activity-icon">
                <i class="fas fa-hospital"></i>
              </div>
              <div class="activity-info">
                <h5>New Hospital Joined</h5>
                <p>Medicare Center registered with the system</p>
              </div>
              <div class="activity-time">5 hours ago</div>
            </li>
          </ul>
        </div>
      </div>
      
      <div class="col-lg-4">
        <!-- Blood Inventory -->
        <div class="blood-inventory">
          <h3 class="section-title">
            <i class="fas fa-tint"></i> Blood Inventory
          </h3>
          <div class="blood-types">
            <div class="blood-type positive">
              <div class="blood-group">A+</div>
              <div class="blood-count">42</div>
              <div class="blood-label">Units</div>
            </div>
            <div class="blood-type positive">
              <div class="blood-group">B+</div>
              <div class="blood-count">38</div>
              <div class="blood-label">Units</div>
            </div>
            <div class="blood-type positive">
              <div class="blood-group">O+</div>
              <div class="blood-count">56</div>
              <div class="blood-label">Units</div>
            </div>
            <div class="blood-type positive">
              <div class="blood-group">AB+</div>
              <div class="blood-count">15</div>
              <div class="blood-label">Units</div>
            </div>
            <div class="blood-type negative">
              <div class="blood-group">A-</div>
              <div class="blood-count">12</div>
              <div class="blood-label">Units</div>
            </div>
            <div class="blood-type negative">
              <div class="blood-group">B-</div>
              <div class="blood-count">8</div>
              <div class="blood-label">Units</div>
            </div>
            <div class="blood-type negative">
              <div class="blood-group">O-</div>
              <div class="blood-count">22</div>
              <div class="blood-label">Units</div>
            </div>
            <div class="blood-type negative">
              <div class="blood-group">AB-</div>
              <div class="blood-count">5</div>
              <div class="blood-label">Units</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="footer">
      <p>&copy;  Blood Bridge Blood Bank Management System. All rights reserved.</p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Add some interactive animations
document.addEventListener('DOMContentLoaded', function() {
  // Animate stats counter
  const statNumbers = document.querySelectorAll('.stat-number');
  statNumbers.forEach(stat => {
    const target = parseInt(stat.textContent);
    let current = 0;
    const increment = target / 50;
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        current = target;
        clearInterval(timer);
      }
      stat.textContent = Math.floor(current);
    }, 30);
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
    window.location.href = 'admin_donors.php';
  });
  
  actionCards[1].addEventListener('click', function() {
    window.location.href = 'admin_hospitals.php';
  });
  
  actionCards[2].addEventListener('click', function() {
    window.location.href = 'admin_requests.php';
  });
  
  actionCards[3].addEventListener('click', function() {
    window.location.href = 'view_reports.php';
  });
});
</script>
</body>
</html>