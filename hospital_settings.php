<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php'); 
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        
        if (empty($name) || empty($email) || empty($phone)) {
            $error = "Please fill in all required fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } else {
            // Check if email is already taken by another hospital
            $checkEmailSql = "SELECT id FROM hospitals WHERE email = ? AND id != ?";
            $checkEmailStmt = $conn->prepare($checkEmailSql);
            $checkEmailStmt->bind_param('si', $email, $hospital_id);
            $checkEmailStmt->execute();
            $checkEmailResult = $checkEmailStmt->get_result();
            
            if ($checkEmailResult->num_rows > 0) {
                $error = "Email already taken by another hospital.";
            } else {
                $updateSql = "UPDATE hospitals SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->bind_param('ssssi', $name, $email, $phone, $address, $hospital_id);
                
                if ($updateStmt->execute()) {
                    $_SESSION['hospital_name'] = $name;
                    $success = "Profile updated successfully!";
                } else {
                    $error = "Error updating profile: " . $updateStmt->error;
                }
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "Please fill in all password fields.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_password) < 8) {
            $error = "New password must be at least 8 characters long.";
        } else {
            // Get current password
            $getPasswordSql = "SELECT password FROM hospitals WHERE id = ?";
            $getPasswordStmt = $conn->prepare($getPasswordSql);
            $getPasswordStmt->bind_param('i', $hospital_id);
            $getPasswordStmt->execute();
            $passwordResult = $getPasswordStmt->get_result();
            
            if ($passwordResult->num_rows === 1) {
                $hospital = $passwordResult->fetch_assoc();
                
                // Check if current password is correct
                if (password_verify($current_password, $hospital['password'])) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $updatePasswordSql = "UPDATE hospitals SET password = ? WHERE id = ?";
                    $updatePasswordStmt = $conn->prepare($updatePasswordSql);
                    $updatePasswordStmt->bind_param('si', $hashed_password, $hospital_id);
                    
                    if ($updatePasswordStmt->execute()) {
                        $success = "Password changed successfully!";
                    } else {
                        $error = "Error changing password: " . $updatePasswordStmt->error;
                    }
                } else {
                    $error = "Current password is incorrect.";
                }
            }
        }
    }
}

// Get current hospital data
$hospitalSql = "SELECT * FROM hospitals WHERE id = ?";
$hospitalStmt = $conn->prepare($hospitalSql);
$hospitalStmt->bind_param('i', $hospital_id);
$hospitalStmt->execute();
$hospitalResult = $hospitalStmt->get_result();
$hospital = $hospitalResult->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blood Bridge - Hospital Settings</title>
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

/* Settings Cards */
.settings-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 30px;
  margin-bottom: 30px;
}

.settings-card {
  background: white;
  border-radius: 15px;
  padding: 25px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
}

.settings-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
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

.form-control {
  border-radius: 10px;
  padding: 12px 15px;
  border: 2px solid #e0e0e0;
  transition: all 0.3s ease;
  font-size: 1rem;
}

.form-control:focus {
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

.btn-danger {
  background: linear-gradient(to right, var(--secondary), #c62828);
  border: none;
  border-radius: 10px;
  padding: 12px 30px;
  font-weight: 600;
  font-size: 1rem;
  transition: all 0.3s ease;
  width: 100%;
}

.btn-danger:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 15px rgba(229, 57, 53, 0.4);
}

.alert {
  border-radius: 10px;
  border: none;
  padding: 15px 20px;
  margin-bottom: 20px;
}

.alert-success {
  background: rgba(67, 160, 71, 0.1);
  color: var(--success);
  border-left: 4px solid var(--success);
}

.alert-danger {
  background: rgba(229, 57, 53, 0.1);
  color: var(--secondary);
  border-left: 4px solid var(--secondary);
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
  .settings-grid {
    grid-template-columns: 1fr;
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
          <a class="nav-link" href="hospital_request_history.php"><i class="fas fa-history me-1"></i> Request History</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="#"><i class="fas fa-cog me-1"></i> Settings</a>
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
        <h1>Hospital Settings</h1>
        <p>Manage your hospital profile and account settings</p>
      </div>
    </div>

    <!-- Alerts -->
    <?php if ($success): ?>
      <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
      </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
      <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
      </div>
    <?php endif; ?>

    <!-- Settings Cards -->
    <div class="settings-grid">
      <!-- Profile Settings -->
      <div class="settings-card">
        <h3 class="section-title">
          <i class="fas fa-user-edit"></i> Profile Information
        </h3>
        <form method="post">
          <div class="form-group">
            <label for="name" class="form-label">
              <i class="fas fa-hospital"></i> Hospital Name
            </label>
            <input type="text" name="name" id="name" class="form-control" 
                   value="<?php echo htmlspecialchars($hospital['name'] ?? ''); ?>" required>
          </div>
          
          <div class="form-group">
            <label for="email" class="form-label">
              <i class="fas fa-envelope"></i> Email Address
            </label>
            <input type="email" name="email" id="email" class="form-control" 
                   value="<?php echo htmlspecialchars($hospital['email'] ?? ''); ?>" required>
          </div>
          
          <div class="form-group">
            <label for="phone" class="form-label">
              <i class="fas fa-phone"></i> Phone Number
            </label>
            <input type="tel" name="phone" id="phone" class="form-control" 
                   value="<?php echo htmlspecialchars($hospital['phone'] ?? ''); ?>" required>
          </div>
          
          <div class="form-group">
            <label for="address" class="form-label">
              <i class="fas fa-map-marker-alt"></i> Address
            </label>
            <textarea name="address" id="address" class="form-control" rows="3" 
                      placeholder="Enter hospital address"><?php echo htmlspecialchars($hospital['address'] ?? ''); ?></textarea>
          </div>
          
          <button type="submit" name="update_profile" class="btn btn-primary">
            <i class="fas fa-save me-2"></i> Update Profile
          </button>
        </form>
      </div>

      <!-- Password Settings -->
      <div class="settings-card">
        <h3 class="section-title">
          <i class="fas fa-lock"></i> Change Password
        </h3>
        <form method="post">
          <div class="form-group">
            <label for="current_password" class="form-label">
              <i class="fas fa-key"></i> Current Password
            </label>
            <input type="password" name="current_password" id="current_password" class="form-control" required>
          </div>
          
          <div class="form-group">
            <label for="new_password" class="form-label">
              <i class="fas fa-lock"></i> New Password
            </label>
            <input type="password" name="new_password" id="new_password" class="form-control" 
                   minlength="8" required>
            <small class="form-text text-muted">Password must be at least 8 characters long</small>
          </div>
          
          <div class="form-group">
            <label for="confirm_password" class="form-label">
              <i class="fas fa-lock"></i> Confirm New Password
            </label>
            <input type="password" name="confirm_password" id="confirm_password" class="form-control" 
                   minlength="8" required>
          </div>
          
          <button type="submit" name="change_password" class="btn btn-danger">
            <i class="fas fa-shield-alt me-2"></i> Change Password
          </button>
        </form>
      </div>
    </div>

    <!-- Account Information -->
    <div class="settings-card">
      <h3 class="section-title">
        <i class="fas fa-info-circle"></i> Account Information
      </h3>
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label class="form-label">
              <i class="fas fa-id-card"></i> Hospital ID
            </label>
            <input type="text" class="form-control" value="<?php echo $hospital['id']; ?>" readonly>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="form-label">
              <i class="fas fa-calendar"></i> Registration Date
            </label>
            <input type="text" class="form-control" 
                   value="<?php echo date('M j, Y', strtotime($hospital['created_at'] ?? 'now')); ?>" readonly>
          </div>
        </div>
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
  // Password confirmation validation
  const newPassword = document.getElementById('new_password');
  const confirmPassword = document.getElementById('confirm_password');
  
  function validatePassword() {
    if (newPassword.value !== confirmPassword.value) {
      confirmPassword.setCustomValidity("Passwords don't match");
    } else {
      confirmPassword.setCustomValidity('');
    }
  }
  
  newPassword.addEventListener('change', validatePassword);
  confirmPassword.addEventListener('keyup', validatePassword);
  
  // Form validation
  const forms = document.querySelectorAll('form');
  forms.forEach(form => {
    form.addEventListener('submit', function(e) {
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Processing...';
      submitBtn.disabled = true;
      
      // Re-enable after 3 seconds in case of error
      setTimeout(() => {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
      }, 3000);
    });
  });
});
</script>
</body>
</html>


