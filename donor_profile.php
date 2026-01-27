<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
	header('Location: donor_login.php');
	exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['update_profile'])) {
		$name = trim($_POST['name'] ?? '');
		$email = trim($_POST['email'] ?? '');
		$phone = trim($_POST['phone'] ?? '');
		$city = trim($_POST['city'] ?? '');
		$blood_group = trim($_POST['blood_group'] ?? '');
		if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $phone && $city && $blood_group) {
			$check = $conn->prepare('SELECT id FROM donors WHERE email = ? AND id <> ?');
			$check->bind_param('si', $email, $donor_id);
			$check->execute();
			$exists = $check->get_result()->num_rows > 0;
			$check->close();
			if ($exists) { $error = 'Email already in use by another account.'; }
			else {
				$upd = $conn->prepare('UPDATE donors SET name = ?, blood_group = ?, phone = ?, email = ?, city = ? WHERE id = ?');
				$upd->bind_param('sssssi', $name, $blood_group, $phone, $email, $city, $donor_id);
				if ($upd->execute()) { $_SESSION['donor_name'] = $name; $success = 'Profile updated successfully'; }
				else { $error = 'Error updating profile: ' . $upd->error; }
				$upd->close();
			}
		} else { $error = 'Please fill all fields correctly.'; }
	} elseif (isset($_POST['change_password'])) {
		$current_password = $_POST['current_password'] ?? '';
		$new_password = $_POST['new_password'] ?? '';
		$confirm_password = $_POST['confirm_password'] ?? '';
		if (!$current_password || !$new_password || !$confirm_password) {
			$error = 'Please fill in all password fields.';
		} elseif ($new_password !== $confirm_password) {
			$error = 'New passwords do not match.';
		} elseif (strlen($new_password) < 8) {
			$error = 'New password must be at least 8 characters long.';
		} else {
			$q = $conn->prepare('SELECT password FROM donors WHERE id = ?');
			$q->bind_param('i', $donor_id);
			$q->execute();
			$res = $q->get_result();
			if ($res && $res->num_rows === 1) {
				$row = $res->fetch_assoc();
				if (password_verify($current_password, $row['password'])) {
					$hash = password_hash($new_password, PASSWORD_DEFAULT);
					$upd = $conn->prepare('UPDATE donors SET password = ? WHERE id = ?');
					$upd->bind_param('si', $hash, $donor_id);
					if ($upd->execute()) { $success = 'Password changed successfully'; } else { $error = 'Error changing password: ' . $upd->error; }
					$upd->close();
				} else { $error = 'Current password is incorrect.'; }
			}
		}
	}
}

// Fetch current donor
$q = $conn->prepare('SELECT name, email, phone, city, blood_group FROM donors WHERE id = ?');
$q->bind_param('i', $donor_id);
$q->execute();
$donor = $q->get_result()->fetch_assoc();
$donor_name = htmlspecialchars($donor['name'] ?? 'Donor');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Donor - Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root { --primary:#e53935; --primary-dark:#c62828; --dark:#212121; --success:#43a047; --secondary:#1a237e; }
body{font-family:'Poppins',sans-serif;background:#f8f9fa;color:var(--dark)}
.navbar{background:linear-gradient(to right,var(--primary),var(--primary-dark))!important}
.dashboard{padding:30px 0}
.card{border:none;border-radius:12px;box-shadow:0 5px 20px rgba(0,0,0,.08)}
.section-title{font-weight:600;margin-bottom:15px}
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
        <li class="nav-item"><a class="nav-link" href="donor_donation_history.php">Donation History</a></li>
        <li class="nav-item"><a class="nav-link active" href="#">Profile</a></li>
        <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="dashboard">
  <div class="container">
    <h1 class="h3 mb-3">My Profile</h1>

    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="row g-3">
      <div class="col-lg-7">
        <div class="card p-3">
          <h5 class="section-title"><i class="fas fa-user-edit me-2"></i>Profile Information</h5>
          <form method="post">
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" value="<?php echo htmlspecialchars($donor['name'] ?? ''); ?>" required></div>
              <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($donor['email'] ?? ''); ?>" required></div>
              <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?php echo htmlspecialchars($donor['phone'] ?? ''); ?>" required></div>
              <div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" value="<?php echo htmlspecialchars($donor['city'] ?? ''); ?>" required></div>
              <div class="col-md-6"><label class="form-label">Blood Group</label>
                <select class="form-select" name="blood_group" required>
                  <?php $bg=$donor['blood_group']??''; $opts=['A+','A-','B+','B-','O+','O-','AB+','AB-']; foreach($opts as $o){ $sel=$bg===$o?'selected':''; echo "<option $sel>$o</option>"; } ?>
                </select>
              </div>
            </div>
            <div class="mt-3"><button class="btn btn-primary" name="update_profile" type="submit"><i class="fas fa-save me-2"></i>Save Changes</button></div>
          </form>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card p-3">
          <h5 class="section-title"><i class="fas fa-lock me-2"></i>Change Password</h5>
          <form method="post">
            <div class="mb-2"><label class="form-label">Current Password</label><input type="password" class="form-control" name="current_password" required></div>
            <div class="mb-2"><label class="form-label">New Password</label><input type="password" class="form-control" name="new_password" minlength="8" required></div>
            <div class="mb-2"><label class="form-label">Confirm New Password</label><input type="password" class="form-control" name="confirm_password" minlength="8" required></div>
            <button class="btn btn-danger" name="change_password" type="submit"><i class="fas fa-shield-alt me-2"></i>Update Password</button>
          </form>
        </div>
        <div class="card p-3 mt-3">
          <h5 class="section-title"><i class="fas fa-info-circle me-2"></i>Account Info</h5>
          <div class="row g-2">
            <div class="col-6"><label class="form-label">Name</label><input class="form-control" value="<?php echo $donor_name; ?>" readonly></div>
            <div class="col-6"><label class="form-label">Joined</label><input class="form-control" value="<?php echo date('M j, Y', strtotime($donor['created_at'] ?? 'now')); ?>" readonly></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

