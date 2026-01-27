<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php'); 
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Create notifications table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hospital_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hospital_id) REFERENCES hospitals(id)
)");

// Handle notification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_read'])) {
        $notification_id = (int)$_POST['notification_id'];
        $conn->query("UPDATE notifications SET is_read = TRUE WHERE id = $notification_id AND hospital_id = $hospital_id");
    } elseif (isset($_POST['mark_all_read'])) {
        $conn->query("UPDATE notifications SET is_read = TRUE WHERE hospital_id = $hospital_id");
    }
}

// Get notifications for this hospital
$notifications = $conn->query("SELECT * FROM notifications WHERE hospital_id = $hospital_id ORDER BY created_at DESC");

// Get notification counts
$total_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
$unread_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE hospital_id = $hospital_id AND is_read = FALSE")->fetch_assoc()['count'];

// Auto-generate some sample notifications if none exist
if ($total_notifications == 0) {
    $sample_notifications = [
        ['New donor registered in your area', 'A new O+ blood donor has registered in your city and is available for donations.', 'success'],
        ['Blood request completed', 'Your request for 2 units of A+ blood has been fulfilled successfully.', 'success'],
        ['System maintenance scheduled', 'Scheduled maintenance will occur on Sunday from 2-4 AM. Some features may be temporarily unavailable.', 'warning'],
        ['Emergency blood shortage alert', 'There is a critical shortage of B- blood type. Please prioritize B- donors.', 'error']
    ];
    
    foreach ($sample_notifications as $notif) {
        $stmt = $conn->prepare('INSERT INTO notifications (hospital_id, title, message, type) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isss', $hospital_id, $notif[0], $notif[1], $notif[2]);
        $stmt->execute();
        $stmt->close();
    }
    
    // Refresh notifications
    $notifications = $conn->query("SELECT * FROM notifications WHERE hospital_id = $hospital_id ORDER BY created_at DESC");
    $total_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
    $unread_notifications = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE hospital_id = $hospital_id AND is_read = FALSE")->fetch_assoc()['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Blood Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a237e;
            --primary-dark: #0d1452;
            --success: #43a047;
            --warning: #ff9800;
            --error: #e53935;
        }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .navbar { background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .notification-item { border-left: 4px solid #dee2e6; }
        .notification-item.unread { border-left-color: var(--primary); background-color: rgba(26, 35, 126, 0.05); }
        .notification-item.success { border-left-color: var(--success); }
        .notification-item.warning { border-left-color: var(--warning); }
        .notification-item.error { border-left-color: var(--error); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="hospital_dashboard.php">
                <i class="fas fa-hospital"></i> Blood Bridge Hospital
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="hospital_dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4><i class="fas fa-bell me-2"></i>Notifications</h4>
                        <div>
                            <span class="badge bg-light text-dark me-2"><?= $total_notifications ?> Total</span>
                            <span class="badge bg-warning"><?= $unread_notifications ?> Unread</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($unread_notifications > 0): ?>
                            <form method="POST" class="mb-3">
                                <button type="submit" name="mark_all_read" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-check-double me-1"></i>Mark All as Read
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <?php if ($notifications->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while ($notif = $notifications->fetch_assoc()): ?>
                                    <div class="list-group-item notification-item <?= $notif['is_read'] ? '' : 'unread' ?> <?= $notif['type'] ?>">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <h6 class="mb-0">
                                                        <?php if (!$notif['is_read']): ?>
                                                            <span class="badge bg-primary me-2">New</span>
                                                        <?php endif; ?>
                                                        <?= htmlspecialchars($notif['title']) ?>
                                                    </h6>
                                                    <small class="text-muted"><?= date('M j, Y g:i A', strtotime($notif['created_at'])) ?></small>
                                                </div>
                                                <p class="mb-2"><?= htmlspecialchars($notif['message']) ?></p>
                                                <span class="badge bg-<?= $notif['type'] === 'error' ? 'danger' : ($notif['type'] === 'warning' ? 'warning' : ($notif['type'] === 'success' ? 'success' : 'info')) ?>">
                                                    <?= ucfirst($notif['type']) ?>
                                                </span>
                                            </div>
                                            <?php if (!$notif['is_read']): ?>
                                                <form method="POST" class="ms-2">
                                                    <input type="hidden" name="notification_id" value="<?= $notif['id'] ?>">
                                                    <button type="submit" name="mark_read" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-bell-slash fa-3x mb-3"></i>
                                <p>No notifications available</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>




