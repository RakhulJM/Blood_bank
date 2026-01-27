<?php
/**
 * Database Setup Script for Blood Bank Management System
 * Run this file once to set up your database
 */

// Database configuration
$servername = "localhost";
$username = "root";
$password = "Rakhul@kongu"; // Change this to your MySQL password
$dbname = "bloodbank";

echo "<h2>Blood Bank Database Setup</h2>";
echo "<p>Setting up database...</p>";

try {
    // Create connection without specifying database first
    $conn = new mysqli($servername, $username, $password);
    
    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    echo "<p>✓ Connected to MySQL server successfully</p>";
    
    // Create database
    $sql = "CREATE DATABASE IF NOT EXISTS $dbname";
    if ($conn->query($sql) === TRUE) {
        echo "<p>✓ Database '$dbname' created successfully or already exists</p>";
    } else {
        echo "<p>✗ Error creating database: " . $conn->error . "</p>";
    }
    
    // Select the database
    $conn->select_db($dbname);
    
    // Read and execute the SQL file
    $sqlFile = 'database_setup.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        
        // Split the SQL into individual statements
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^--/', $statement)) {
                if ($conn->query($statement) === TRUE) {
                    echo "<p>✓ Executed SQL statement successfully</p>";
                } else {
                    echo "<p>✗ Error executing SQL: " . $conn->error . "</p>";
                }
            }
        }
        
        echo "<h3>Database setup completed!</h3>";
        echo "<p><strong>Default Admin Login:</strong></p>";
        echo "<ul>";
        echo "<li>Username: admin</li>";
        echo "<li>Password: admin123</li>";
        echo "<li>Email: admin@bloodbank.com</li>";
        echo "</ul>";
        
        echo "<p><strong>Sample Users Created:</strong></p>";
        echo "<ul>";
        echo "<li>Donors: john@example.com, jane@example.com, mike@example.com (password: password)</li>";
        echo "<li>Hospitals: info@citygeneral.com, contact@metromedical.com, admin@regionalhealth.com (password: password)</li>";
        echo "</ul>";
        
        echo "<p><a href='index.php'>Go to Blood Bank Homepage</a></p>";
        
    } else {
        echo "<p>✗ SQL file 'database_setup.sql' not found!</p>";
    }
    
} catch (Exception $e) {
    echo "<p>✗ Error: " . $e->getMessage() . "</p>";
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 50px auto;
    padding: 20px;
    background-color: #f5f5f5;
}
h2, h3 {
    color: #e53935;
}
p {
    margin: 10px 0;
    padding: 5px;
    background-color: white;
    border-radius: 5px;
}
ul {
    background-color: white;
    padding: 20px;
    border-radius: 5px;
}
a {
    color: #e53935;
    text-decoration: none;
    font-weight: bold;
}
a:hover {
    text-decoration: underline;
}
</style>

