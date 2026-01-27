<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php'); 
    exit;
}

// Get comprehensive statistics
$total_donors = $conn->query("SELECT COUNT(*) as count FROM donors")->fetch_assoc()['count'];
$total_hospitals = $conn->query("SELECT COUNT(*) as count FROM hospitals")->fetch_assoc()['count'];
$total_requests = $conn->query("SELECT COUNT(*) as count FROM requests")->fetch_assoc()['count'];
$completed_requests = $conn->query("SELECT COUNT(*) as count FROM requests WHERE status = 'completed'")->fetch_assoc()['count'];

// Blood group distribution
$blood_group_stats = $conn->query("SELECT blood_group, COUNT(*) as count FROM donors GROUP BY blood_group ORDER BY count DESC");

// Monthly statistics
$monthly_stats = $conn->query("SELECT DATE_FORMAT(requested_at, '%Y-%m') as month, COUNT(*) as count FROM requests WHERE requested_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY month ORDER BY month");

// Top hospitals by requests
$top_hospitals = $conn->query("SELECT h.name, COUNT(r.id) as request_count FROM hospitals h LEFT JOIN requests r ON h.id = r.hospital_id GROUP BY h.id ORDER BY request_count DESC LIMIT 5");

// Recent activity
$recent_activity = $conn->query("
    SELECT 'donor' as type, name, NOW() as created_at FROM donors 
    UNION ALL 
    SELECT 'hospital' as type, name, NOW() as created_at FROM hospitals
    ORDER BY created_at DESC LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Reports - Blood Bridge Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #e53935;
            --primary-dark: #c62828;
            --success: #43a047;
            --info: #2196f3;
            --warning: #ff9800;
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
            <a class="navbar-brand" href="admin_dashboard.php">
                <i class="fas fa-tint"></i> Blood Bridge Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="admin_dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-chart-bar me-2"></i>System Reports & Analytics</h4>
                    </div>
                    <div class="card-body">
                        <!-- Key Metrics -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number text-primary"><?= $total_donors ?></div>
                                    <div class="stat-label">Total Donors</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number text-info"><?= $total_hospitals ?></div>
                                    <div class="stat-label">Total Hospitals</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number text-warning"><?= $total_requests ?></div>
                                    <div class="stat-label">Total Requests</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card">
                                    <div class="stat-number text-success"><?= $completed_requests ?></div>
                                    <div class="stat-label">Completed</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <!-- Blood Group Distribution -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-tint me-2"></i>Donor Blood Group Distribution</h5>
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
                            <!-- Top Hospitals -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-hospital me-2"></i>Top Hospitals by Requests</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if ($top_hospitals->num_rows > 0): ?>
                                            <?php while ($hospital = $top_hospitals->fetch_assoc()): ?>
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span><?= htmlspecialchars($hospital['name']) ?></span>
                                                    <span class="badge bg-primary"><?= $hospital['request_count'] ?> requests</span>
                                                </div>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <p class="text-muted">No data available</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Recent Activity -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-history me-2"></i>Recent Activity</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if ($recent_activity->num_rows > 0): ?>
                                            <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-<?= $activity['type'] === 'donor' ? 'user' : 'hospital' ?> me-2 text-<?= $activity['type'] === 'donor' ? 'primary' : 'info' ?>"></i>
                                                    <div>
                                                        <small class="text-muted"><?= ucfirst($activity['type']) ?> registered</small><br>
                                                        <strong><?= htmlspecialchars($activity['name']) ?></strong><br>
                                                        <small class="text-muted"><?= date('M j, Y', strtotime($activity['created_at'])) ?></small>
                                                    </div>
                                                </div>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <p class="text-muted">No recent activity</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- System Performance -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-chart-line me-2"></i>System Performance</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <h4 class="text-success"><?= $total_requests > 0 ? round(($completed_requests / $total_requests) * 100, 1) : 0 ?>%</h4>
                                                    <p class="text-muted">Success Rate</p>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <h4 class="text-info"><?= $completed_requests * 3 ?></h4>
                                                    <p class="text-muted">Lives Saved (Est.)</p>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <h4 class="text-warning"><?= $total_donors > 0 ? round($total_requests / $total_donors, 1) : 0 ?></h4>
                                                    <p class="text-muted">Avg Requests/Donor</p>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="text-center">
                                                    <h4 class="text-primary"><?= $total_hospitals > 0 ? round($total_requests / $total_hospitals, 1) : 0 ?></h4>
                                                    <p class="text-muted">Avg Requests/Hospital</p>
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
                borderColor: '#e53935',
                backgroundColor: 'rgba(229, 57, 53, 0.1)',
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




