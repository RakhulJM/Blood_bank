<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
    header('Location: donor_login.php'); 
    exit;
}

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');
$message = null;

// Create referrals table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS referrals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    referrer_id INT NOT NULL,
    friend_name VARCHAR(100) NOT NULL,
    friend_email VARCHAR(100) NOT NULL,
    friend_phone VARCHAR(15),
    status ENUM('pending', 'registered', 'donated') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (referrer_id) REFERENCES donors(id)
)");

// Handle friend referral
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $friend_name = trim($_POST['friend_name'] ?? '');
    $friend_email = trim($_POST['friend_email'] ?? '');
    $friend_phone = trim($_POST['friend_phone'] ?? '');
    
    if ($friend_name && $friend_email && filter_var($friend_email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $conn->prepare('INSERT INTO referrals (referrer_id, friend_name, friend_email, friend_phone) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isss', $donor_id, $friend_name, $friend_email, $friend_phone);
        if ($stmt->execute()) {
            $message = 'Friend referral sent successfully!';
        } else {
            $message = 'Failed to send referral.';
        }
        $stmt->close();
    } else {
        $message = 'Please provide valid friend details.';
    }
}

// Get referral statistics
$total_referrals = $conn->query("SELECT COUNT(*) as count FROM referrals WHERE referrer_id = $donor_id")->fetch_assoc()['count'];
$registered_friends = $conn->query("SELECT COUNT(*) as count FROM referrals WHERE referrer_id = $donor_id AND status = 'registered'")->fetch_assoc()['count'];
$donated_friends = $conn->query("SELECT COUNT(*) as count FROM referrals WHERE referrer_id = $donor_id AND status = 'donated'")->fetch_assoc()['count'];

// Get recent referrals
$recent_referrals = $conn->query("SELECT * FROM referrals WHERE referrer_id = $donor_id ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refer Friends - Blood Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #e53935;
            --primary-dark: #c62828;
            --success: #43a047;
            --info: #2196f3;
        }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .navbar { background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .btn-primary { background: linear-gradient(to right, var(--primary), var(--primary-dark)); border: none; }
        .stat-card { text-align: center; padding: 20px; }
        .stat-number { font-size: 2rem; font-weight: bold; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="donor_dashboard.php">
                <i class="fas fa-tint"></i> Blood Bridge
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="donor_dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-share-alt me-2"></i>Refer Friends</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
                        <?php endif; ?>
                        
                        <p class="text-muted">Help us grow our community of lifesavers by referring your friends!</p>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Friend's Name</label>
                                        <input type="text" name="friend_name" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Friend's Email</label>
                                        <input type="email" name="friend_email" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Friend's Phone (Optional)</label>
                                <input type="tel" name="friend_phone" class="form-control">
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Send Referral
                            </button>
                        </form>
                        
                        <hr>
                        
                        <h5>Referral Benefits</h5>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i> Help save more lives</li>
                            <li><i class="fas fa-check text-success me-2"></i> Build a stronger community</li>
                            <li><i class="fas fa-check text-success me-2"></i> Get recognition as a community leader</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-header bg-info text-white">
                        <h5><i class="fas fa-chart-bar me-2"></i>Referral Stats</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="stat-card">
                                    <div class="stat-number text-primary"><?= $total_referrals ?></div>
                                    <div class="text-muted">Total Referrals</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat-card">
                                    <div class="stat-number text-success"><?= $registered_friends ?></div>
                                    <div class="text-muted">Registered</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stat-card">
                                    <div class="stat-number text-warning"><?= $donated_friends ?></div>
                                    <div class="text-muted">Donated</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5><i class="fas fa-users me-2"></i>Recent Referrals</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_referrals->num_rows > 0): ?>
                            <?php while ($ref = $recent_referrals->fetch_assoc()): ?>
                                <div class="border-bottom pb-2 mb-2">
                                    <strong><?= htmlspecialchars($ref['friend_name']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($ref['friend_email']) ?></small><br>
                                    <span class="badge bg-<?= $ref['status'] === 'donated' ? 'success' : ($ref['status'] === 'registered' ? 'info' : 'secondary') ?>">
                                        <?= ucfirst($ref['status']) ?>
                                    </span>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No referrals yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>




