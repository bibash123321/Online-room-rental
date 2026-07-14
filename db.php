<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'roomio_db';

// Ensure database exists
$temp_conn = new mysqli($host, $user, $pass);
if ($temp_conn->connect_error) {
    die("Connection failed: " . $temp_conn->connect_error);
}
$temp_conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
$temp_conn->close();

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}

// Automatically apply schema updates if missing (to prevent you having to manually drop UI tables)
$check_username = $conn->query("SHOW COLUMNS FROM users LIKE 'username'");
if ($check_username && $check_username->num_rows === 0) {
    // Inject the username column and push 'admin' into the role ENUM
    $conn->query("ALTER TABLE users ADD COLUMN username VARCHAR(50) UNIQUE AFTER full_name");
    
    // Seed existing users with a backup username if transitioning
    $conn->query("UPDATE users SET username = email WHERE username IS NULL");
}

// Ensure role is mapped as generic 'user' not 'seeker'
$conn->query("ALTER TABLE users MODIFY COLUMN role ENUM('user', 'owner', 'admin') NOT NULL DEFAULT 'user'");
$conn->query("UPDATE users SET role = 'user' WHERE role = 'seeker'");

// For bookings, rename seeker_id to user_id if needed
$check_user_id = $conn->query("SHOW COLUMNS FROM bookings LIKE 'seeker_id'");
if ($check_user_id && $check_user_id->num_rows > 0) {
    $conn->query("ALTER TABLE bookings CHANGE seeker_id user_id INT NOT NULL");
}

// Ensure the tables exist initially
$sql = file_get_contents(__DIR__ . '/database.sql');
$conn->multi_query($sql);
while ($conn->more_results() && $conn->next_result()) {;}

// SEEDER LOGIC: Admin User
$check_admin = $conn->query("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
if ($check_admin && $check_admin->num_rows === 0) {
    $pwd = password_hash('admin', PASSWORD_DEFAULT);
    $conn->query("INSERT IGNORE INTO users (id, full_name, username, email, phone, password_hash, role) VALUES 
                  (1000, 'System Admin', 'admin', 'admin@system.com', '9800000000', '$pwd', 'admin')");
}

// SEEDER LOGIC: Dummy Rooms (Only if empty)
$check = $conn->query("SELECT id FROM rooms LIMIT 1");
if ($check && $check->num_rows === 0) {
    // Dummy Owner
    $pwd = password_hash('password123', PASSWORD_DEFAULT);
    $conn->query("INSERT IGNORE INTO users (id, full_name, username, email, phone, password_hash, role) VALUES 
                  (999, 'System Owner', 'owner', 'owner@system.com', '9800000001', '$pwd', 'owner')");
    
    // 6 Rooms
    $seed_sql = "
    INSERT INTO rooms (owner_id, title, location, price, room_type, beds, baths) VALUES 
    (999, 'Cozy Single Room', 'Kathmandu', 8000.00, 'Single Room', 1, 1),
    (999, 'Premium Flat Space', 'Kathmandu', 25000.00, 'Flat / Apartment', 2, 2),
    (999, 'Lakeside Budget Single', 'Pokhara', 6000.00, 'Single Room', 1, 1),
    (999, 'Luxury Lakeview Flat', 'Pokhara', 30000.00, 'Flat / Apartment', 3, 2),
    (999, 'Standard Single Space', 'Butwal', 5000.00, 'Single Room', 1, 1),
    (999, 'Family Apartment', 'Butwal', 15000.00, 'Flat / Apartment', 2, 1);
    ";
    $conn->multi_query($seed_sql);
    while ($conn->more_results() && $conn->next_result()) {;}
}

// Helper
function cleanInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
