<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
    header('Location: donor_login.php');
    exit;
} 

$donor_id = (int)$_SESSION['donor_id'];
$donor_name = htmlspecialchars($_SESSION['donor_name'] ?? 'Donor');

// Create health_reports table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS health_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    report_date DATE NOT NULL,
    blood_pressure VARCHAR(20),
    heart_rate INT,
    hemoglobin_level DECIMAL(4,2),
    weight DECIMAL(5,2),
    temperature DECIMAL(4,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donors(id)
)");

// Get donor's health reports
$reports = $conn->query("SELECT * FROM health_reports WHERE donor_id = $donor_id ORDER BY report_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Report - Blood Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #e53935;
            --primary-dark: #c62828;
            --success: #43a047;
            --warning: #ff9800;
        }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .navbar { background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .health-metric { text-align: center; padding: 20px; }
        .metric-value { font-size: 2rem; font-weight: bold; }
        .metric-label { color: #6c757d; font-size: 0.9rem; }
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
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-file-medical me-2"></i>Health Report - <?= $donor_name ?></h4>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="health-metric">
                                    <div class="metric-value text-primary">Normal</div>
                                    <div class="metric-label">Blood Pressure</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="health-metric">
                                    <div class="metric-value text-success">72</div>
                                    <div class="metric-label">Heart Rate (BPM)</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="health-metric">
                                    <div class="metric-value text-warning">14.2</div>
                                    <div class="metric-label">Hemoglobin (g/dL)</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="health-metric">
                                    <div class="metric-value text-info">70.5</div>
                                    <div class="metric-label">Weight (kg)</div>
                                </div>
                            </div>
                        </div>
                        
                        <h5>Recent Health Reports</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Blood Pressure</th>
                                        <th>Heart Rate</th>
                                        <th>Hemoglobin</th>
                                        <th>Weight</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($reports->num_rows > 0): ?>
                                        <?php while ($report = $reports->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= date('M j, Y', strtotime($report['report_date'])) ?></td>
                                                <td><?= htmlspecialchars($report['blood_pressure'] ?? 'N/A') ?></td>
                                                <td><?= $report['heart_rate'] ?? 'N/A' ?></td>
                                                <td><?= $report['hemoglobin_level'] ?? 'N/A' ?></td>
                                                <td><?= $report['weight'] ?? 'N/A' ?></td>
                                                <td><span class="badge bg-success">Good</span></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No health reports available</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Your health reports are updated after each donation. Contact your healthcare provider for detailed analysis.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>




