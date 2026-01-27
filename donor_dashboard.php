<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
	header('Location: donor_login.php');
	exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');

// Handle accept/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_action'])) {
    $action = $_POST['request_action'];
    $request_id = (int)($_POST['request_id'] ?? 0);
    if ($request_id > 0 && in_array($action, ['accept', 'reject'], true)) {
        $new_status = $action === 'accept' ? 'completed' : 'cancelled';
        // Allow donor to claim unassigned requests (donor_id = 0) or update their own pending requests
        $upd = $conn->prepare("UPDATE requests SET status = ?, donor_id = ? WHERE id = ? AND status = 'pending' AND (donor_id = 0 OR donor_id = ?)");
        $upd->bind_param('siii', $new_status, $donor_id, $request_id, $donor_id);
        $upd->execute();
        $upd->close();
        header('Location: donor_dashboard.php');
        exit;
    }
}

// Get donor blood group to surface matching unassigned requests
$bgStmt = $conn->prepare('SELECT blood_group FROM donors WHERE id = ?');
$bgStmt->bind_param('i', $donor_id);
$bgStmt->execute();
$bgRes = $bgStmt->get_result();
$donor_bg = $bgRes && $bgRes->num_rows === 1 ? ($bgRes->fetch_assoc()['blood_group'] ?? '') : '';
$bgStmt->close();

// Fetch requests for this donor or unassigned matching blood group, with hospital name if available
$reqSql = "SELECT r.id, r.blood_group, r.units, r.status, r.requested_at as created_at, h.name as hospital_name
            FROM requests r
            LEFT JOIN hospitals h ON r.hospital_id = h.id
            WHERE (r.donor_id = ? OR (r.donor_id = 0 AND r.blood_group = ?))
            ORDER BY r.requested_at DESC";
$reqStmt = $conn->prepare($reqSql);
$reqStmt->bind_param('is', $donor_id, $donor_bg); 
$reqStmt->execute();
$result = $reqStmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood Bridge - Donor Dashboard</title>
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

.donation-stats {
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
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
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
  background: rgba(229, 57, 53, 0.03);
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
  color: var(--primary);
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
  .donation-stats {
    grid-template-columns: 1fr;
  }
  
  .quick-actions {
    grid-template-columns: 1fr;
  }
  
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .section-title {
    flex-direction: column;
    align-items: flex-start;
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
      <i class="fas fa-tint"></i>
      <span>Blood Bridge</span>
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
          <a class="nav-link" href="donor_donation_history.php"><i class="fas fa-history me-1"></i> Donation History</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="donor_profile.php"><i class="fas fa-user me-1"></i> Profile</a>
        </li>
        <li class="nav-item">
          <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span>Hello, <?php echo $donor_name; ?></span>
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
        <h1>Donor Dashboard</h1>
        <p>Manage your blood donation activities and requests</p>
      </div>
    </div>

    <!-- Welcome Card -->
    <div class="welcome-card">
      <div class="welcome-content">
        <h2>Welcome back, <?php echo $donor_name; ?>!</h2>
        <p>Thank you for being a lifesaver. Your donations make a difference in people's lives every day.</p>
        <div class="d-flex flex-wrap gap-2">
          <span class="badge bg-light text-dark"><i class="fas fa-award me-1"></i> Valued Donor</span>
          <span class="badge bg-light text-dark"><i class="fas fa-heart me-1"></i> Life Saver</span>
        </div>
      </div>
    </div>

    <!-- Donation Stats -->
    <div class="donation-stats">
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-hand-holding-heart"></i>
        </div>
        <div class="stat-number">
          <?php 
          $donation_count = $conn->query("SELECT COUNT(*) as count FROM requests WHERE donor_id = $donor_id AND status = 'completed'")->fetch_assoc()['count'];
          echo $donation_count;
          ?>
        </div>
        <div class="stat-label">Total Donations</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-number">
          <?php 
          $pending_count = $conn->query("SELECT COUNT(*) as count FROM requests WHERE donor_id = $donor_id AND status = 'pending'")->fetch_assoc()['count'];
          echo $pending_count;
          ?>
        </div>
        <div class="stat-label">Pending Requests</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon">
          <i class="fas fa-users"></i>
        </div>
        <div class="stat-number">
          <?php 
          $hospitals_count = $conn->query("SELECT COUNT(DISTINCT hospital_id) as count FROM requests WHERE donor_id = $donor_id")->fetch_assoc()['count'];
          echo $hospitals_count;
          ?>
        </div>
        <div class="stat-label">Hospitals Helped</div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
      <div class="action-card">
        <div class="action-icon">
          <i class="fas fa-calendar-plus"></i>
        </div>
        <h4>Schedule Donation</h4>
        <p>Book your next blood donation appointment</p>
      </div>
      
      <div class="action-card">
        <div class="action-icon">
          <i class="fas fa-file-medical"></i>
        </div>
        <h4>Health Report</h4>
        <p>View your latest health screening results</p>
      </div>
      
      <div class="action-card">
        <div class="action-icon">
          <i class="fas fa-share-alt"></i>
        </div>
        <h4>Refer Friends</h4>
        <p>Invite others to join the donation community</p>
      </div>
    </div>

    <!-- Blood Requests -->
    <div class="requests-section">
      <div class="section-title">
        <div>
          <i class="fas fa-list-alt"></i> My Blood Requests
        </div>
        <div class="text-muted" style="font-size: 0.9rem;">
          <i class="fas fa-info-circle me-1"></i> Track your blood donation requests
        </div>
      </div>
      
      <div class="table-container">
        <table class="table">
          <thead>
            <tr>
              <th>Request ID</th>
              <th>Hospital</th>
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
                <td><?php echo $row['hospital_name'] ?? 'N/A'; ?></td>
                <td>
                  <span class="badge bg-danger"><?php echo $row['blood_group']; ?></span>
                </td>
                <td><?php echo $row['units']; ?> unit(s)</td>
                <td><?php echo date('M j, Y', strtotime($row['created_at'] ?? 'now')); ?></td>
                <td>
                  <span class="status-badge <?php echo $status_class; ?>">
                    <?php echo ucfirst($row['status']); ?>
                  </span>
<?php if ($row['status'] === 'pending'): ?>
                  <form method="post" class="d-inline ms-2">
					<input type="hidden" name="request_id" value="<?php echo (int)$row['id']; ?>">
					<button type="submit" name="request_action" value="accept" class="btn btn-sm btn-success">Accept</button>
					<button type="submit" name="request_action" value="reject" class="btn btn-sm btn-danger">Reject</button>
				  </form>
<?php endif; ?>
                </td>
              </tr>
            <?php endwhile; else: ?>
              <tr>
                <td colspan="6">
                  <div class="no-requests">
                    <i class="fas fa-inbox"></i>
                    <h4>No requests yet</h4>
                    <p>You haven't received any blood donation requests yet.</p>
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
      <p>&copy; 2025 Blood Bridge Blood Bank Management System. Thank you for saving lives!</p>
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
    window.location.href = 'schedule_donation.php';
  });
  
  actionCards[1].addEventListener('click', function() {
    window.location.href = 'health_report.php';
  });
  
  actionCards[2].addEventListener('click', function() {
    window.location.href = 'refer_friends.php';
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