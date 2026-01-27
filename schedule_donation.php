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

// Handle appointment scheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    if ($appointment_date && $appointment_time && $location) {
        // Create appointments table if it doesn't exist
        $conn->query("CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            donor_id INT NOT NULL,
            appointment_date DATE NOT NULL,
            appointment_time TIME NOT NULL,
            location VARCHAR(255) NOT NULL,
            notes TEXT,
            status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (donor_id) REFERENCES donors(id)
        )");
        
        $stmt = $conn->prepare('INSERT INTO appointments (donor_id, appointment_date, appointment_time, location, notes) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('issss', $donor_id, $appointment_date, $appointment_time, $location, $notes);
        if ($stmt->execute()) {
            $message = 'Appointment scheduled successfully!';
        } else {
            $message = 'Failed to schedule appointment.';
        }
        $stmt->close();
    } else {
        $message = 'Please fill in all required fields.';
    }
}

// Ensure appointments table exists before querying (handles first-time visits without POST)
$conn->query("CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    location VARCHAR(255) NOT NULL,
    notes TEXT,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(id)
)");

// Get donor's upcoming appointments
$appointments = $conn->query("SELECT * FROM appointments WHERE donor_id = $donor_id AND appointment_date >= CURDATE() ORDER BY appointment_date, appointment_time");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Donation - Blood Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #e53935;
            --primary-dark: #c62828;
            --light: #f5f5f5;
        }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .navbar { background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .btn-primary { background: linear-gradient(to right, var(--primary), var(--primary-dark)); border: none; }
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
                        <h4><i class="fas fa-calendar-plus me-2"></i>Schedule Blood Donation</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Appointment Date</label>
                                        <input type="date" name="appointment_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Appointment Time</label>
                                        <input type="time" name="appointment_time" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Location</label>
                                <select name="location" class="form-control" required>
                                    <option value="">Select Location</option>
                                    <option value="Main Blood Center">Main Blood Center</option>
                                    <option value="City Hospital">City Hospital</option>
                                    <option value="Community Center">Community Center</option>
                                    <option value="Mobile Unit">Mobile Unit</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes (Optional)</label>
                                <textarea name="notes" class="form-control" rows="3" placeholder="Any special requirements or notes..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calendar-check me-2"></i>Schedule Appointment
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5><i class="fas fa-calendar-alt me-2"></i>Upcoming Appointments</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($appointments->num_rows > 0): ?>
                            <?php while ($apt = $appointments->fetch_assoc()): ?>
                                <div class="border-bottom pb-2 mb-2">
                                    <strong><?= date('M j, Y', strtotime($apt['appointment_date'])) ?></strong><br>
                                    <small class="text-muted"><?= date('g:i A', strtotime($apt['appointment_time'])) ?></small><br>
                                    <small><?= htmlspecialchars($apt['location']) ?></small>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No upcoming appointments</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>




