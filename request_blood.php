<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['donor_id'])) {
	header('Location: donor_login.php'); 
	exit;
}

$message = null;

if (isset($_POST['request'])) {
	$donor_id = (int)$_SESSION['donor_id'];
	$hospital_id = (int)($_POST['hospital_id'] ?? 0);
	$blood_group = trim($_POST['blood_group'] ?? '');
	$units = (int)($_POST['units'] ?? 0);

	if ($hospital_id > 0 && $blood_group !== '' && $units > 0) {
		$stmt = $conn->prepare('INSERT INTO requests (donor_id, hospital_id, blood_group, units, status) VALUES (?, ?, ?, ?, "pending")');
		$stmt->bind_param('iisi', $donor_id, $hospital_id, $blood_group, $units);
		if ($stmt->execute()) {
			$message = 'Blood request submitted!';
		} else {
			$message = 'Failed to submit request.';
		}
		$stmt->close();
	} else {
		$message = 'Please fill all fields correctly.';
	}
}

$hospitals = $conn->query('SELECT id, name FROM hospitals ORDER BY name');
?>
<?php if ($message) { echo '<p>'.htmlspecialchars($message).'</p>'; } ?>
<form method="POST">
    Hospital: 
    <select name="hospital_id" required>
        <?php while($h = $hospitals->fetch_assoc()){ ?>
            <option value="<?= (int)$h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
        <?php } ?>
    </select><br>
    Blood Group: <input type="text" name="blood_group" required><br>
    Units: <input type="number" name="units" required><br>
    <input type="submit" name="request" value="Request Blood">
</form>
