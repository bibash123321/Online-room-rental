<?php
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid room.");
}

$room_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Prevent owners/admins from booking
if ($_SESSION['role'] !== 'user') {
    $error = "Only users can book rooms. Please create a user account.";
} else {
    // Check if room exists
    $stmt = $conn->prepare("SELECT title, price, location FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if(!$room) {
        die("Room not found.");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Check if already booked
        $stmt = $conn->prepare("SELECT id FROM bookings WHERE room_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $room_id, $user_id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = "You have already sent a booking request for this room.";
        } else {
            $insert = $conn->prepare("INSERT INTO bookings (room_id, user_id) VALUES (?, ?)");
            $insert->bind_param("ii", $room_id, $user_id);
            if ($insert->execute()) {
                $success = "Booking request sent successfully to the owner!";
            } else {
                $error = "Failed to send booking request.";
            }
            $insert->close();
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Room - Online Room Rental System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="assets/js/tailwind-config.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen p-4 text-gray-800">
    <div class="w-full max-w-lg bg-white border border-gray-200 rounded-lg shadow-sm p-8">
        <a href="index.php" class="inline-block text-sm text-indigo-600 mb-6 font-medium hover:underline">&larr; Back to Rooms</a>
        
        <h1 class="text-2xl font-bold mb-2">Book <?= htmlspecialchars($room['title'] ?? '') ?></h1>
        <p class="text-gray-500 mb-6"><i class="fa-solid fa-location-dot mr-1"></i><?= htmlspecialchars($room['location'] ?? '') ?> • <span class="text-primary font-bold">Rs. <?= htmlspecialchars($room['price'] ?? '') ?></span></p>

        <?php if($success): ?>
            <div class="bg-green-50 text-green-700 p-4 rounded-md font-medium border border-green-200 shadow-sm mb-4">
                <?= $success ?>
            </div>
            <a href="my_bookings.php" class="block w-full text-center bg-gray-100 text-gray-800 font-bold py-3 rounded-md hover:bg-gray-200 transition">Go to My Bookings</a>
        <?php elseif($error): ?>
            <div class="bg-red-50 text-red-700 p-4 rounded-md font-medium border border-red-200 shadow-sm mb-4"><?= $error ?></div>
        <?php else: ?>
            <div class="bg-indigo-50 text-indigo-800 p-4 rounded-md mb-6 text-sm border border-indigo-200">
                You are about to send a booking request as <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>. The owner will be notified of your request.
            </div>
            <form method="POST">
                <button type="submit" class="w-full bg-primary text-white font-bold py-3 rounded-md hover:bg-indigo-700 transition shadow-sm">Confirm Booking Request</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
