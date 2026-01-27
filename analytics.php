<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php');
    exit;
}

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Get analytics data
$total_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id")->fetch_assoc()['count'];
$completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'completed'")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND status = 'pending'")->fetch_assoc()['count'];

// Blood group distribution
$blood_group_stats = $conn->query("SELECT blood_group, COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id GROUP BY blood_group ORDER BY count DESC");

// Monthly requests (last 6 months)
$monthly_stats = $conn->query("SELECT DATE_FORMAT(requested_at, '%Y-%m') as month, COUNT(*) as count FROM requests WHERE hospital_id = $hospital_id AND requested_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month");

// Response time analysis
$avg_response_time = $conn->query("SELECT AVG(TIMESTAMPDIFF(HOUR, requested_at, NOW())) as avg_hours FROM requests WHERE hospital_id = $hospital_id AND status = 'completed'")->fetch_assoc()['avg_hours'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Blood Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #1a237e;
            --primary-dark: #0d1452;
            --success: #43a047;
            --warning: #ff9800;
            --info: #2196f3;
        }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .navbar { background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .stat-card { text-align: center; padding: 20px; }
        .stat-number { font-size: 2.5rem; font-weight: bold; }
        .stat-label { color: #6c757d; font-size: 0.9rem; }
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
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-chart-line me-2"></i>Analytics Dashboard - <?= $hospital_name ?></h4>
                    </div>
                    <div class="card-body">
                        <!-- Key Metrics -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number text-primary"><?= $total_requests ?></div>
                                    <div class="stat-label">Total Requests</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number text-success"><?= $completed_requests ?></div>
                                    <div class="stat-label">Completed</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number text-warning"><?= $pending_requests ?></div>
                                    <div class="stat-label">Pending</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number text-info"><?= round($avg_response_time, 1) ?>h</div>
                                    <div class="stat-label">Avg Response Time</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <!-- Blood Group Distribution -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-tint me-2"></i>Blood Group Distribution</h5>
                                    </div>
                                    <div class="card-body">
                                        <canvas id="bloodGroupChart" width="400" height="200"></canvas>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Monthly Trends -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-calendar-alt me-2"></i>Monthly Request Trends</h5>
                                    </div>
                                    <div class="card-body">
                                        <canvas id="monthlyChart" width="400" height="200"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <!-- Blood Group Stats Table -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-table me-2"></i>Blood Group Statistics</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Blood Group</th>
                                                        <th>Requests</th>
                                                        <th>Percentage</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php while ($stat = $blood_group_stats->fetch_assoc()): ?>
                                                        <tr>
                                                            <td><span class="badge bg-danger"><?= htmlspecialchars($stat['blood_group']) ?></span></td>
                                                            <td><?= $stat['count'] ?></td>
                                                            <td><?= $total_requests > 0 ? round(($stat['count'] / $total_requests) * 100, 1) : 0 ?>%</td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Performance Insights -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-lightbulb me-2"></i>Performance Insights</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <strong>Completion Rate:</strong> <?= $total_requests > 0 ? round(($completed_requests / $total_requests) * 100, 1) : 0 ?>%
                                        </div>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-clock me-2"></i>
                                            <strong>Average Response Time:</strong> <?= round($avg_response_time, 1) ?> hours
                                        </div>
                                        <div class="alert alert-success">
                                            <i class="fas fa-check-circle me-2"></i>
                                            <strong>Total Lives Saved:</strong> <?= $completed_requests * 3 ?> (estimated)
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Blood Group Chart
        const bloodGroupCtx = document.getElementById('bloodGroupChart').getContext('2d');
        const bloodGroupData = {
            labels: [<?php 
                $blood_group_stats->data_seek(0);
                $labels = [];
                $data = [];
                while ($stat = $blood_group_stats->fetch_assoc()) {
                    $labels[] = "'" . $stat['blood_group'] . "'";
                    $data[] = $stat['count'];
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                data: [<?= implode(',', $data) ?>],
                backgroundColor: [
                    '#e53935', '#1a237e', '#43a047', '#ff9800',
                    '#9c27b0', '#00bcd4', '#795548', '#607d8b'
                ]
            }]
        };
        new Chart(bloodGroupCtx, {
            type: 'doughnut',
            data: bloodGroupData,
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Monthly Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyData = {
            labels: [<?php 
                $monthly_stats->data_seek(0);
                $months = [];
                $counts = [];
                while ($stat = $monthly_stats->fetch_assoc()) {
                    $months[] = "'" . date('M Y', strtotime($stat['month'] . '-01')) . "'";
                    $counts[] = $stat['count'];
                }
                echo implode(',', $months);
            ?>],
            datasets: [{
                label: 'Requests',
                data: [<?= implode(',', $counts) ?>],
                borderColor: '#1a237e',
                backgroundColor: 'rgba(26, 35, 126, 0.1)',
                tension: 0.4
            }]
        };
        new Chart(monthlyCtx, {
            type: 'line',
            data: monthlyData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>




