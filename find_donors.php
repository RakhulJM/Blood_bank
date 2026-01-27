<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php');
    exit;
} 

$hospital_id = (int)$_SESSION['hospital_id'];
$hospital_name = htmlspecialchars($_SESSION['hospital_name'] ?? 'Hospital');

// Handle donor search
$search_results = [];
$search_performed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $blood_group = trim($_POST['blood_group'] ?? '');
    $city = trim($_POST['city'] ?? '');
    
    $where_conditions = [];
    $params = [];
    $types = '';
    
    if ($blood_group) {
        $where_conditions[] = "blood_group = ?";
        $params[] = $blood_group;
        $types .= 's';
    }
    
    if ($city) {
        $where_conditions[] = "city LIKE ?";
        $params[] = "%$city%";
        $types .= 's';
    }
    
    if (!empty($where_conditions)) {
        $sql = "SELECT id, name, blood_group, phone, email, city FROM donors WHERE " . implode(' AND ', $where_conditions);
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $search_results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $search_performed = true;
    }
}

// Get all unique blood groups and cities for filters
$blood_groups = $conn->query("SELECT DISTINCT blood_group FROM donors WHERE blood_group IS NOT NULL ORDER BY blood_group")->fetch_all(MYSQLI_ASSOC);
$cities = $conn->query("SELECT DISTINCT city FROM donors WHERE city IS NOT NULL AND city != '' ORDER BY city")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Donors - Blood Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a237e;
            --primary-dark: #0d1452;
            --success: #43a047;
        }
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .navbar { background: linear-gradient(to right, var(--primary), var(--primary-dark)) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .btn-primary { background: linear-gradient(to right, var(--primary), var(--primary-dark)); border: none; }
        .donor-card { border-left: 4px solid var(--primary); }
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
                        <h4><i class="fas fa-search me-2"></i>Find Blood Donors</h4>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Blood Group</label>
                                <select name="blood_group" class="form-control">
                                    <option value="">All Blood Groups</option>
                                    <?php foreach ($blood_groups as $bg): ?>
                                        <option value="<?= htmlspecialchars($bg['blood_group']) ?>"><?= htmlspecialchars($bg['blood_group']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">City</label>
                                <select name="city" class="form-control">
                                    <option value="">All Cities</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?= htmlspecialchars($city['city']) ?>"><?= htmlspecialchars($city['city']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" name="search" class="btn btn-primary d-block w-100">
                                    <i class="fas fa-search me-2"></i>Search Donors
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if ($search_performed): ?>
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5><i class="fas fa-users me-2"></i>Search Results (<?= count($search_results) ?> donors found)</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($search_results)): ?>
                                <div class="row">
                                    <?php foreach ($search_results as $donor): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card donor-card">
                                                <div class="card-body">
                                                    <h6 class="card-title">
                                                        <i class="fas fa-user me-2"></i><?= htmlspecialchars($donor['name']) ?>
                                                    </h6>
                                                    <p class="card-text">
                                                        <strong>Blood Group:</strong> 
                                                        <span class="badge bg-danger"><?= htmlspecialchars($donor['blood_group']) ?></span><br>
                                                        <strong>City:</strong> <?= htmlspecialchars($donor['city']) ?><br>
                                                        <strong>Phone:</strong> <?= htmlspecialchars($donor['phone']) ?><br>
                                                        <strong>Email:</strong> <?= htmlspecialchars($donor['email']) ?>
                                                    </p>
                                                    <button class="btn btn-sm btn-primary" onclick="contactDonor(<?= $donor['id'] ?>)">
                                                        <i class="fas fa-phone me-1"></i>Contact
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center text-muted">
                                    <i class="fas fa-search fa-3x mb-3"></i>
                                    <p>No donors found matching your criteria.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function contactDonor(donorId) {
            alert('Contact functionality would be implemented here for donor ID: ' + donorId);
        }
    </script>
</body>
</html>




